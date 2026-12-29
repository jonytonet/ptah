import { defineComponent, h, nextTick, ref, type PropType } from 'vue';
import { fillWord } from '../../core/crud/form';
import type { Words } from '../../core/i18n';
import { REPEATER_ICONS, blankRow, cellText, isOn, moveRow, removeRow, repeaterRows, setCell, type RepeaterRow } from '../../core/repeater';
import type { Repeater } from '../../core/types';

const glyph = (name: keyof typeof REPEATER_ICONS) =>
    h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, h('path', { d: REPEATER_ICONS[name] }));

/** The lines of a list (`repeater`): add, remove, and reorder. */
export const PtahRepeater = defineComponent({
    name: 'PtahRepeater',
    props: {
        id: { type: String, required: true },
        /** The id of the visible name of the field. */
        labelledBy: { type: String, required: true },
        repeater: { type: Object as PropType<Repeater>, required: true },
        value: { type: Array as PropType<RepeaterRow[] | null>, default: null },
        invalid: { type: Boolean, default: false },
        describedBy: { type: String as PropType<string | undefined>, default: undefined },
        t: { type: Object as PropType<Words>, required: true },
    },
    emits: { value: (_rows: RepeaterRow[]) => true },
    setup(props, { emit }) {
        const lines = ref<HTMLElement | null>(null);
        const add = ref<HTMLButtonElement | null>(null);
        const button = (label: string, name: keyof typeof REPEATER_ICONS, disabled: boolean, onClick: () => void) =>
            h('button', { type: 'button', class: 'pc-rich-btn', title: label, 'aria-label': label, disabled, onClick }, glyph(name));

        return () => {
            const { t, repeater } = props;
            const rows = repeaterRows(props.value);
            const send = (next: RepeaterRow[]) => emit('value', next);

            return h('div', { id: props.id, role: 'group', 'aria-labelledby': props.labelledBy, 'aria-describedby': props.describedBy, class: ['pc-rep', props.invalid && 'pc-rep--error'] }, [
                h(
                    'div',
                    { class: 'pc-rep-lines', ref: lines },
                    rows.map((row, at) => {
                        const named = (text: string) => fillWord(text, { line: String(at + 1) });

                        return h('div', { class: 'pc-rep-line', key: at }, [
                            h('span', { class: 'pc-rep-n', 'aria-hidden': 'true' }, at + 1),
                            h(
                                'div',
                                { class: 'pc-rep-cells' },
                                repeater.fields.map((field) => {
                                    const set = (next: unknown) => send(setCell(rows, at, field.name, next));
                                    const cell = row[field.name];
                                    const typed = (event: Event) => set((event.target as HTMLInputElement).value);
                                    const required = field.required || undefined;

                                    return h('label', { key: field.name, class: ['pc-rep-cell', field.type === 'boolean' && 'pc-rep-cell--check'] }, [
                                        h('span', [field.label, field.required ? h('span', { class: 'pc-required', 'aria-hidden': 'true' }, ' *') : null]),
                                        field.type === 'boolean'
                                            ? h('input', { type: 'checkbox', checked: isOn(cell), onChange: (event: Event) => set((event.target as HTMLInputElement).checked) })
                                            : field.type === 'select'
                                              ? h('select', { class: 'pc-input', value: cellText(cell), 'aria-required': required, onChange: typed }, [
                                                    h('option', { value: '' }),
                                                    ...(field.options ?? []).map((option) => h('option', { key: option.value, value: option.value }, option.label)),
                                                ])
                                              : h('input', { class: 'pc-input', type: field.type, step: field.type === 'number' ? 'any' : undefined, value: cellText(cell), 'aria-required': required, onInput: typed }),
                                    ]);
                                }),
                            ),
                            h('div', { class: 'pc-rep-tools' }, [
                                button(named(t.repeaterUp), 'up', at === 0, () => send(moveRow(rows, at, -1))),
                                button(named(t.repeaterDown), 'down', at === rows.length - 1, () => send(moveRow(rows, at, 1))),
                                button(named(t.repeaterRemove), 'remove', false, () => {
                                    send(removeRow(rows, at));
                                    void nextTick(() => add.value?.focus());
                                }),
                            ]),
                        ]);
                    }),
                ),
                rows.length === 0 ? h('p', { class: 'pc-rep-none' }, t.repeaterNone) : null,
                h(
                    'button',
                    {
                        type: 'button',
                        ref: add,
                        class: 'pc-rep-add',
                        'data-ptah-repeater-add': props.id,
                        disabled: rows.length >= repeater.max,
                        onClick: () => {
                            send([...rows, blankRow(repeater.fields)]);
                            void nextTick(() => lines.value?.lastElementChild?.querySelector<HTMLElement>('input, select')?.focus());
                        },
                    },
                    [glyph('add'), ` ${t.repeaterAdd}`],
                ),
            ]);
        };
    },
});
