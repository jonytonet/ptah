/** A panel for Vue: the cards that a plugin of the server fills, such as the health of the application. */
import { computed, defineComponent, h, ref, watch } from 'vue';
import type { PropType, VNode } from 'vue';
import { PtahApi } from '../core';
import { startPolling } from '../core/admin/shell';
import { fetchPanel, historyStart, historyText, localTime, markText, panelWords, runPanel, splitCards, timeAgo } from '../core/panel';
import type { PanelCard, PanelView } from '../core/panel';
import { ForgeAlert, ForgeButton } from './forge';
import { icon } from './icons';

const TONE_ICON: Record<string, string> = { success: 'check', danger: 'warning', warn: 'warning' };

function drawCard(card: PanelCard, locale: string | undefined, large: boolean): VNode {
    const t = panelWords(locale);
    const marks = card.history ?? [];

    return h('article', { key: card.key, class: large ? 'pn-card pn-card--large' : 'pn-card', 'data-tone': card.tone }, [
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
                      { class: 'pn-marks', role: 'img', 'aria-label': historyText(marks, locale) },
                      marks.map((mark) => h('span', { key: mark.from, class: 'pn-mark', 'data-tone': mark.tone, title: markText(mark, locale) })),
                  ),
                  h('div', { class: 'pn-axis', 'aria-hidden': 'true' }, [h('span', historyStart(marks, locale)), h('span', t.now)]),
              ])
            : null,
    ]);
}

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
                urgent.length > 0 ? h('div', { class: 'pn-urgent' }, urgent.map((card) => drawCard(card, props.locale, true))) : null,
                others.length > 0 ? h('div', { class: 'pn-grid' }, others.map((card) => drawCard(card, props.locale, false))) : null,
                now.cards.length === 0 ? h('p', { class: 'pn-text' }, t.value.empty) : null,
            ]);
        };
    },
});
