/** Search everything (Ctrl+K): the button of the top bar and its dialog. Mirrors react/search.tsx. */
import { computed, defineComponent, h, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import type { PropType } from 'vue';
import type { MenuLink, PtahApi, Words } from '../core';
import { trapFocus } from '../core/focus';
import { isSearchShortcut, recordSearch, SEARCH_MIN, searchSections } from '../core/global-search';
import type { RecordSearch, SearchLine } from '../core/global-search';

export const PtahSearch = defineComponent({
    name: 'PtahSearch',
    props: {
        api: { type: Object as PropType<PtahApi>, required: true as const },
        /** `search.url` of the menu. */
        url: { type: String, required: true as const },
        links: { type: Array as PropType<MenuLink[]>, required: true as const },
        t: { type: Object as PropType<Words>, required: true as const },
        onFollow: { type: Function as PropType<(url: string, target?: string) => void>, required: true as const },
    },
    setup(props) {
        const open = ref(false);
        // The query and what it found stay for the next time it opens.
        const query = ref('');
        const found = shallowRef<RecordSearch>({ groups: [], status: 'idle' });
        const active = ref(0);
        const panel = ref<HTMLElement | null>(null);
        const input = ref<HTMLInputElement | null>(null);
        const search = recordSearch(props.api, props.url, (state) => (found.value = state));

        const onShortcut = (event: KeyboardEvent) => {
            if (isSearchShortcut(event)) {
                event.preventDefault();
                open.value = !open.value;
            }
        };
        let release: (() => void) | null = null;
        const free = () => {
            release?.();
            release = null;
        };
        watch(open, async (value) => {
            if (!value) {
                free();

                return;
            }
            await nextTick();
            if (panel.value) {
                release = trapFocus(panel.value);
                input.value?.focus();
                input.value?.select();
            }
        });
        onMounted(() => document.addEventListener('keydown', onShortcut));
        onBeforeUnmount(() => {
            document.removeEventListener('keydown', onShortcut);
            search.stop();
            free();
        });

        const sections = computed(() => searchSections(props.links, query.value, found.value.groups, props.t.searchScreens));
        const lines = computed(() => sections.value.flatMap((section) => section.lines));
        const at = computed(() => Math.min(active.value, Math.max(lines.value.length - 1, 0)));
        const close = () => (open.value = false);
        const go = (line: SearchLine | undefined) => {
            if (!line) {
                return;
            }
            close();
            if (line.record) {
                window.location.assign(line.url);
            } else {
                props.onFollow(line.url, line.target);
            }
        };
        const move = (step: number) => {
            const count = lines.value.length;
            if (count > 0) {
                active.value = (at.value + step + count) % count;
                document.getElementById(`pl-search-${active.value}`)?.scrollIntoView?.({ block: 'nearest' });
            }
        };
        const onKeydown = (event: KeyboardEvent) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                move(event.key === 'ArrowDown' ? 1 : -1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                go(lines.value[at.value]);
            }
        };

        const line = (item: SearchLine) =>
            h(
                'a',
                {
                    key: item.at,
                    id: `pl-search-${item.at}`,
                    class: 'pl-search-line',
                    role: 'option',
                    tabindex: -1,
                    'aria-selected': item.at === at.value,
                    href: item.url,
                    onMousemove: () => (active.value = item.at),
                    onClick: (event: MouseEvent) => {
                        if (!event.ctrlKey && !event.metaKey && !event.shiftKey) {
                            event.preventDefault();
                            go(item);
                        }
                    },
                },
                [h('span', { class: 'pl-search-title' }, item.title), item.detail !== '' ? h('span', { class: 'pl-search-detail' }, item.detail) : null],
            );

        const note = () => {
            const { t } = props;
            const { status } = found.value;
            if (status === 'loading') {
                return h('span', t.searchLoading);
            }
            if (status === 'failed') {
                return h('span', { class: 'pl-search-failed' }, t.searchFailed);
            }

            return lines.value.length === 0 ? h('span', [...query.value.trim()].length < SEARCH_MIN ? t.searchHint : t.searchNone) : null;
        };

        const dialog = () => {
            const { t } = props;

            return h(
                'div',
                {
                    class: 'pl-search',
                    onMousedown: (event: MouseEvent) => event.target === event.currentTarget && close(),
                    onKeydown: (event: KeyboardEvent) => {
                        if (event.key === 'Escape') {
                            event.stopPropagation();
                            close();
                        }
                    },
                },
                [
                    h('div', { ref: panel, class: 'pl-search-panel', role: 'dialog', 'aria-modal': 'true', 'aria-label': t.searchOpen }, [
                        h('div', { class: 'pl-search-field' }, [
                            h('i', { class: 'bx bx-search', 'aria-hidden': 'true' }),
                            h('input', {
                                ref: input,
                                type: 'text',
                                autocomplete: 'off',
                                spellcheck: false,
                                role: 'combobox',
                                'aria-autocomplete': 'list',
                                'aria-controls': 'pl-search-list',
                                'aria-expanded': lines.value.length > 0,
                                'aria-activedescendant': lines.value.length > 0 ? `pl-search-${at.value}` : undefined,
                                'aria-label': t.searchPlaceholder,
                                placeholder: t.searchPlaceholder,
                                value: query.value,
                                onInput: (event: Event) => {
                                    query.value = (event.target as HTMLInputElement).value;
                                    active.value = 0;
                                    search.type(query.value);
                                },
                                onKeydown,
                            }),
                            h('button', { type: 'button', class: 'pl-search-close', 'aria-label': t.close, onClick: close }, [h('i', { class: 'bx bx-x', 'aria-hidden': 'true' })]),
                        ]),
                        lines.value.length > 0
                            ? h(
                                  'div',
                                  { id: 'pl-search-list', class: 'pl-search-list', role: 'listbox', 'aria-label': t.searchOpen },
                                  sections.value.map((section, index) =>
                                      h('div', { key: index, role: 'group', 'aria-label': section.title }, [h('p', { class: 'pl-search-head', 'aria-hidden': 'true' }, section.title), ...section.lines.map(line)]),
                                  ),
                              )
                            : null,
                        h('p', { class: 'pl-search-note', role: 'status' }, [note()]),
                    ]),
                ],
            );
        };

        return () => [
            h(
                'button',
                {
                    type: 'button',
                    class: 'pl-icon-btn pl-search-btn',
                    'aria-label': props.t.searchOpen,
                    title: `${props.t.searchOpen} (Ctrl+K)`,
                    'aria-keyshortcuts': 'Control+K Meta+K',
                    onClick: () => (open.value = true),
                },
                [h('i', { class: 'bx bx-search', 'aria-hidden': 'true' }), h('kbd', { class: 'pl-search-kbd', 'aria-hidden': 'true' }, 'Ctrl K')],
            ),
            open.value ? dialog() : null,
        ];
    },
});
