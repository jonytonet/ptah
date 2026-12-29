import { computed, defineComponent, h, onBeforeUnmount, ref, watch, type PropType } from 'vue';
import { isFailedLookup } from '../../core/controller';
import { fillWord, optionLines } from '../../core/crud/form';
import { debounce } from '../../core/form';
import type { Words } from '../../core/i18n';
import { addLink, dropLink, linkOptions, type LinkItem } from '../../core/links';
import type { LookupItem } from '../../core/types';
import { useFloating } from '../float';

/** Several related records (`manytomany`): a chip for each one, and a search to add more. */
export const PtahLinks = defineComponent({
    name: 'PtahLinks',
    props: {
        id: { type: String, required: true },
        value: { type: Array as PropType<LinkItem[]>, required: true },
        disabled: { type: Boolean, default: false },
        required: { type: Boolean, default: false },
        invalid: { type: Boolean, default: false },
        describedBy: { type: String as PropType<string | undefined>, default: undefined },
        placeholder: { type: String as PropType<string | undefined>, default: undefined },
        /** The options open above the field. */
        opensUp: { type: Boolean, default: false },
        t: { type: Object as PropType<Words>, required: true },
        search: { type: Function as PropType<(query: string) => Promise<LookupItem[]>>, required: true },
    },
    emits: { value: (_items: LinkItem[]) => true },
    setup(props, { emit }) {
        const query = ref('');
        const found = ref<LookupItem[] | null>(null);
        const active = ref(-1);
        const loading = ref(false);
        const failed = ref(false);
        const root = ref<HTMLElement | null>(null);
        const list = ref<HTMLElement | null>(null);
        const input = ref<HTMLInputElement | null>(null);
        const open = () => found.value !== null;
        useFloating(root, list, open, () => props.opensUp);
        const options = computed(() => linkOptions(props.value, found.value ?? []));
        let seq = 0;

        const fetchNow = (text: string) => {
            const mine = ++seq;
            loading.value = true;
            found.value ??= [];
            void props.search(text).then((answer) => {
                if (mine === seq) {
                    failed.value = isFailedLookup(answer);
                    found.value = answer;
                    active.value = -1;
                    loading.value = false;
                }
            });
        };
        const run = debounce(fetchNow, 250);
        const close = () => {
            run.cancel();
            seq++;
            found.value = null;
            loading.value = false;
            active.value = -1;
        };
        onBeforeUnmount(() => run.cancel());
        // Locked (the parent was cleared), or an error under the field: the list closes.
        watch(
            () => props.disabled || props.invalid,
            (stop) => {
                if (stop) {
                    close();
                }
            },
        );

        const pick = (option: LookupItem) => {
            emit('value', addLink(props.value, option));
            active.value = -1;
            if (query.value !== '') {
                query.value = '';
                fetchNow('');
            }
            input.value?.focus();
        };
        const drop = (at: number) => {
            emit('value', dropLink(props.value, at));
            input.value?.focus();
        };
        const optionId = (index: number) => `${props.id}-opt-${index}`;
        const moveTo = (next: number) => {
            active.value = next;
            document.getElementById(optionId(next))?.scrollIntoView?.({ block: 'nearest' });
        };
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (open()) {
                    moveTo(Math.min(options.value.length - 1, active.value + 1));
                } else {
                    fetchNow(query.value);
                }
            } else if (event.key === 'ArrowUp' && open()) {
                event.preventDefault();
                moveTo(Math.max(0, active.value - 1));
            } else if (event.key === 'Enter') {
                // Enter here chooses; it never sends the form.
                event.preventDefault();
                if (open() && !loading.value && options.value[active.value]) {
                    pick(options.value[active.value]);
                }
            } else if (event.key === 'Backspace' && query.value === '' && props.value.length > 0) {
                drop(props.value.length - 1);
            } else if (event.key === 'Escape' && open()) {
                event.stopPropagation();
                close();
            }
        };

        return () => {
            const { t, id } = props;

            return h(
                'div',
                {
                    class: 'pc-combo',
                    ref: root,
                    onFocusout: (event: FocusEvent) => {
                        if (!root.value?.contains(event.relatedTarget as Node | null)) {
                            close();
                            query.value = '';
                        }
                    },
                },
                [
                    h('div', { class: ['pc-links', { 'pc-links--error': props.invalid }], onClick: (event: MouseEvent) => event.target === event.currentTarget && input.value?.focus() }, [
                        ...props.value.map((item, at) => {
                            const name = fillWord(t.linksRemove, { name: item.label });

                            return h('span', { class: 'pc-chip', key: item.value }, [h('span', { class: 'pc-links-name' }, item.label), h('button', { type: 'button', title: name, 'aria-label': name, onClick: () => drop(at) }, '×')]);
                        }),
                        h('input', {
                            ref: input,
                            key: 'input',
                            id,
                            type: 'text',
                            role: 'combobox',
                            'aria-expanded': open(),
                            'aria-controls': `${id}-list`,
                            'aria-autocomplete': 'list',
                            'aria-activedescendant': open() && active.value >= 0 ? optionId(active.value) : undefined,
                            'aria-invalid': props.invalid || undefined,
                            'aria-required': props.required || undefined,
                            'aria-describedby': props.describedBy,
                            autocomplete: 'off',
                            placeholder: props.placeholder ?? t.typeToSearch,
                            disabled: props.disabled,
                            value: query.value,
                            onFocus: () => !open() && run(query.value),
                            onInput: (event: Event) => {
                                // A search is not a change of the record: the form stays as it was.
                                event.stopPropagation();
                                query.value = (event.target as HTMLInputElement).value;
                                run(query.value);
                            },
                            onKeydown: onKey,
                        }),
                    ]),
                    open()
                        ? h('ul', { ref: list, class: ['pc-combo-list', { 'pc-combo-list--up': props.opensUp }], id: `${id}-list`, role: 'listbox', 'aria-multiselectable': 'true', 'aria-busy': loading.value || undefined }, [
                              loading.value
                                  ? h('li', { class: 'pc-combo-note', role: 'status' }, t.lookupLoading)
                                  : failed.value
                                    ? h('li', { class: 'pc-combo-note pc-combo-note--error', role: 'alert' }, t.lookupFailed)
                                    : options.value.length === 0
                                      ? h('li', { class: 'pc-combo-note' }, t.noResults)
                                      : null,
                              ...(loading.value ? [] : options.value).map((option, index) =>
                                  h(
                                      'li',
                                      {
                                          key: String(option.value),
                                          id: optionId(index),
                                          role: 'option',
                                          'aria-selected': index === active.value,
                                          class: 'pc-combo-item',
                                          onMousemove: () => (active.value = index),
                                          onMousedown: (event: Event) => event.preventDefault(),
                                          onClick: () => pick(option),
                                      },
                                      [String(option.label), ...optionLines(option).map((line, n) => h('span', { key: n, class: 'pc-combo-line' }, line))],
                                  ),
                              ),
                          ])
                        : null,
                ],
            );
        };
    },
});
