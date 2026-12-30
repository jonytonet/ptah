/** A panel for Vue: the cards that a plugin of the server fills, such as the health of the application. */
import { computed, defineComponent, h, ref, watch } from 'vue';
import type { PropType, VNode } from 'vue';
import { PtahApi } from '../core';
import { startPolling } from '../core/admin/shell';
import { eventText, fetchPanel, fetchPanelCard, historyStart, historyText, localTime, markReason, markText, panelWords, runPanel, runPanelCard, splitCards, timeAgo } from '../core/panel';
import type { PanelCard, PanelDetail, PanelView } from '../core/panel';
import { ForgeAlert, ForgeButton, ForgeModal } from './forge';
import { icon } from './icons';

const TONE_ICON: Record<string, string> = { success: 'check', danger: 'warning', warn: 'warning' };

function drawCard(card: PanelCard, locale: string | undefined, large: boolean, onOpen?: () => void): VNode {
    const t = panelWords(locale);
    const marks = card.history ?? [];

    return h('article', { key: card.key, class: ['pn-card', { 'pn-card--large': large, 'pn-card--open': onOpen }], 'data-tone': card.tone }, [
        h('header', { class: 'pn-card-head' }, [
            card.icon ? h('span', { class: 'pn-icon', 'aria-hidden': 'true' }, [h('i', { class: card.icon })]) : null,
            h('h3', { class: 'pn-label' }, card.label),
            h('span', { class: 'pn-state' }, [TONE_ICON[card.tone] ? icon(TONE_ICON[card.tone], 16) : null, h('span', { class: large ? undefined : 'pc-sr-only' }, t.tones[card.tone])]),
        ]),
        h('p', { class: 'pn-value' }, card.value),
        card.text ? h('p', { class: 'pn-text' }, card.text) : null,
        large && card.since ? h('p', { class: 'pn-text pn-since', title: localTime(card.since, locale) }, t.since.replace(':when', timeAgo(card.since, locale))) : null,
        marks.length > 0
            ? h('div', { class: 'pn-history' }, [
                  h(
                      'div',
                      { class: 'pn-marks', role: 'img', 'aria-label': historyText(marks, locale), onClick: onOpen },
                      marks.map((mark) => h('span', { key: mark.from, class: 'pn-mark', 'data-tone': mark.tone, title: markText(mark, locale) })),
                  ),
                  h('div', { class: 'pn-axis', 'aria-hidden': 'true' }, [h('span', historyStart(marks, locale)), h('span', t.now)]),
              ])
            : null,
        onOpen
            ? h('button', { type: 'button', class: 'pn-open', 'aria-label': `${card.label}: ${large ? t.openProblem : t.open}`, onClick: onOpen }, [large ? t.openProblem : t.open, icon('chevron-right', 14)])
            : null,
    ]);
}

const code = (text?: string) => (text ? h('code', { class: 'pn-code' }, text) : null);
const section = (title: string, ...content: (VNode | null)[]) => h('section', { key: title }, [h('h3', { class: 'pn-subtitle' }, title), ...content]);

/** The reason of a card, what to do, and its history, on the side of the screen. */
const CardDetail = defineComponent({
    name: 'PtahPanelCard',
    props: {
        client: { type: Object as PropType<PtahApi>, required: true },
        screen: { type: String, required: true },
        card: { type: Object as PropType<PanelCard>, required: true },
        version: { type: String as PropType<string | null>, default: null },
        locale: { type: String, default: undefined },
    },
    emits: ['close', 'run'],
    setup(props, { emit }) {
        const t = computed(() => panelWords(props.locale));
        const detail = ref<PanelDetail | null>(null);
        const error = ref('');
        const running = ref(false);
        const picked = ref<string | null>(null);
        let last = 0;

        // Only the last answer counts.
        const read = async (call: () => Promise<PanelDetail>, message: string) => {
            const turn = ++last;
            try {
                const found = await call();
                if (turn === last) {
                    detail.value = found;
                    error.value = '';
                }

                return true;
            } catch {
                if (turn === last) {
                    error.value = message;
                }

                return false;
            }
        };
        const load = () => read(() => fetchPanelCard(props.client, props.screen, props.card.key), t.value.cardError);
        const run = async () => {
            running.value = true;
            if (await read(() => runPanelCard(props.client, props.screen, props.card.key), t.value.actionFailed)) {
                emit('run');
            }
            running.value = false;
        };
        watch([() => props.card.key, () => props.version], load, { immediate: true });

        return () => {
            const words = t.value;
            const { locale } = props;
            const found = detail.value;
            const now = found?.card ?? props.card;
            const bad = now.tone === 'danger' || now.tone === 'warn';
            const events = found?.events ?? [];
            const current = bad ? events.find((event) => !event.to) : undefined;
            const marks = now.history ?? [];
            const mark = marks.find((one) => one.from === picked.value);

            return h(
                ForgeModal,
                { modelValue: true, title: now.label, size: 'side', 'onUpdate:modelValue': () => emit('close') },
                {
                    default: () =>
                        h('div', { class: 'pn-detail' }, [
                            h('div', { class: 'pn-reason', 'data-tone': now.tone }, [
                                h('p', { class: 'pn-reason-text' }, now.text || now.value),
                                h('p', { class: 'pn-text' }, words.tones[now.tone] + (bad && now.since ? ` · ${words.since.replace(':when', timeAgo(now.since, locale))} (${localTime(now.since, locale)})` : '')),
                                code(current?.detail),
                            ]),
                            error.value
                                ? h(ForgeAlert, { color: 'danger' }, { default: () => [error.value, ' ', h('button', { type: 'button', class: 'pn-retry', onClick: () => void load() }, words.retry)] })
                                : null,
                            !found && !error.value ? h('p', { class: 'pn-text', role: 'status' }, words.loading) : null,
                            ...(found?.lists ?? []).map((list) =>
                                section(
                                    list.title,
                                    h(
                                        'ul',
                                        { class: 'pn-list' },
                                        list.items.map((item, index) =>
                                            h('li', { key: index }, [h('p', { class: 'pn-line' }, [h('strong', item.title), item.at ? h('span', localTime(item.at, locale)) : null]), code(item.detail)]),
                                        ),
                                    ),
                                ),
                            ),
                            found?.help ? section(bad ? words.solve : words.prevent, h('p', { class: 'pn-help' }, found.help)) : null,
                            marks.length > 0
                                ? section(
                                      words.day,
                                      h(
                                          'div',
                                          { class: 'pn-marks pn-marks--pick', role: 'group', 'aria-label': historyText(marks, locale) },
                                          marks.map((one) =>
                                              h('button', {
                                                  key: one.from,
                                                  type: 'button',
                                                  class: 'pn-mark',
                                                  'data-tone': one.tone,
                                                  title: markText(one, locale),
                                                  'aria-label': markText(one, locale),
                                                  'aria-pressed': one.from === picked.value,
                                                  onClick: () => (picked.value = one.from),
                                              }),
                                          ),
                                      ),
                                      h('div', { class: 'pn-axis', 'aria-hidden': 'true' }, [h('span', historyStart(marks, locale)), h('span', words.now)]),
                                      h('p', { class: 'pn-picked', role: 'status' }, mark ? markReason(mark, events, locale) : words.pick),
                                  )
                                : null,
                            found
                                ? section(
                                      words.events.replace(':days', String(found.days)),
                                      events.length === 0 ? h('p', { class: 'pn-text' }, words.noEvents) : null,
                                      h(
                                          'ul',
                                          { class: 'pn-list' },
                                          events.map((event) => h('li', { key: event.from }, [h('p', { class: 'pn-line' }, [h('strong', event.text)]), h('p', { class: 'pn-text' }, eventText(event, locale)), code(event.detail)])),
                                      ),
                                  )
                                : null,
                            found?.runs ? h('div', [h(ForgeButton, { flat: true, loading: running.value, onClick: () => void run() }, { default: () => words.runCard })]) : null,
                        ]),
                },
            );
        };
    },
});

export const PtahPanel = defineComponent({
    name: 'PtahPanel',
    props: {
        /** The key of the screen. */
        screen: { type: String, required: true },
        api: { type: Object as PropType<PtahApi>, default: undefined },
        locale: { type: String, default: undefined },
        /** Milliseconds between two reads; null turns it off. Defaults to what the server says. */
        pollInterval: { type: null as unknown as PropType<number | null | undefined>, default: undefined },
    },
    setup(props) {
        const client = props.api ?? new PtahApi();
        const t = computed(() => panelWords(props.locale));
        const view = ref<PanelView | null>(null);
        const error = ref('');
        const running = ref(false);
        const opened = ref<string | null>(null);

        const load = async () => {
            try {
                view.value = await fetchPanel(client, props.screen);
                error.value = '';
            } catch {
                error.value = t.value.error;
            }
        };
        const run = async () => {
            running.value = true;
            try {
                view.value = await runPanel(client, props.screen);
                error.value = '';
            } catch {
                error.value = t.value.actionFailed;
            } finally {
                running.value = false;
            }
        };

        watch(() => props.screen, load, { immediate: true });
        watch(
            [() => (props.pollInterval !== undefined ? props.pollInterval : (view.value?.poll_ms ?? null)), running],
            ([interval, busy], _old, onCleanup) => {
                if (!busy) {
                    onCleanup(startPolling(() => void load(), interval));
                }
            },
            { immediate: true },
        );

        return () => {
            const alert = error.value
                ? h(ForgeAlert, { color: 'danger' }, { default: () => [error.value, ' ', h('button', { type: 'button', class: 'pn-retry', onClick: () => void load() }, t.value.retry)] })
                : null;
            const now = view.value;

            if (!now) {
                return (
                    alert ??
                    h(
                        'div',
                        { class: 'pf pn-grid pc-skeleton', role: 'status', 'aria-busy': 'true' },
                        [0, 1, 2, 3].map((index) =>
                            h('div', { key: index, class: 'pn-card pc-skeleton-card', 'aria-hidden': 'true' }, [
                                h('span', { class: 'pc-skeleton-bar', style: { width: '40%' } }),
                                h('span', { class: 'pc-skeleton-bar pc-skeleton-bar--tall', style: { width: '65%' } }),
                            ]),
                        ),
                    )
                );
            }

            const { urgent, others } = splitCards(now.cards);
            const card = now.cards.find((one) => one.key === opened.value);
            const draw = (one: PanelCard, large: boolean) => drawCard(one, props.locale, large, now.details ? () => (opened.value = one.key) : undefined);

            return h('div', { class: 'pf pn' }, [
                alert,
                h('section', { class: 'pn-hero', 'data-tone': now.tone }, [
                    h('span', { class: 'pn-hero-icon', 'aria-hidden': 'true' }, [icon(TONE_ICON[now.tone] ?? 'check', 28)]),
                    h('div', { class: 'pn-hero-text' }, [
                        h('h2', { class: 'pn-title', role: 'status' }, now.title),
                        h(
                            'p',
                            { class: 'pn-text', title: now.checked_at ? localTime(now.checked_at, props.locale) : undefined },
                            now.checked_at ? t.value.checked.replace(':when', timeAgo(now.checked_at, props.locale)) : t.value.never,
                        ),
                    ]),
                    now.action ? h(ForgeButton, { loading: running.value, onClick: () => void run() }, { default: () => now.action }) : null,
                ]),
                urgent.length > 0 ? h('div', { class: 'pn-urgent' }, urgent.map((one) => draw(one, true))) : null,
                others.length > 0 ? h('div', { class: 'pn-grid' }, others.map((one) => draw(one, false))) : null,
                now.cards.length === 0 ? h('p', { class: 'pn-text' }, t.value.empty) : null,
                card
                    ? h(CardDetail, { key: card.key, client, screen: props.screen, card, version: now.checked_at, locale: props.locale, onClose: () => (opened.value = null), onRun: () => void load() })
                    : null,
            ]);
        };
    },
});
