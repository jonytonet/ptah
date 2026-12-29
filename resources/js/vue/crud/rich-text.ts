import { defineComponent, h, onBeforeUnmount, onMounted, ref, watch, type PropType } from 'vue';
import { fillWord } from '../../core/crud/form';
import type { Words } from '../../core/i18n';
import { RICH_TOOLS, pasteRich, readyRich, richState, richValue, runRich, showRich, type RichState, type RichTool } from '../../core/rich-text';

/** The editor of a formatted text (`richtext`): bold, headings, lists, links. */
export const PtahRichText = defineComponent({
    name: 'PtahRichText',
    props: {
        id: { type: String, required: true },
        /** The visible name of the field. */
        label: { type: String, required: true },
        value: { type: String, default: '' },
        placeholder: { type: String as PropType<string | undefined>, default: undefined },
        required: { type: Boolean, default: false },
        invalid: { type: Boolean, default: false },
        describedBy: { type: String as PropType<string | undefined>, default: undefined },
        t: { type: Object as PropType<Words>, required: true },
    },
    emits: { value: (_html: string) => true },
    setup(props, { emit }) {
        const area = ref<HTMLElement | null>(null);
        const on = ref<RichState>({});
        const follow = () => {
            const now = area.value && richState(area.value);
            if (now) {
                on.value = now;
            }
        };
        const show = () => {
            if (area.value) {
                showRich(area.value, props.value);
            }
        };
        const typed = () => {
            if (area.value) {
                emit('value', richValue(area.value));
                follow();
            }
        };
        const run = (tool: RichTool) => {
            if (area.value) {
                runRich(area.value, tool, on.value, props.t);
                typed();
            }
        };

        onMounted(() => {
            show();
            document.addEventListener('selectionchange', follow);
        });
        onBeforeUnmount(() => document.removeEventListener('selectionchange', follow));
        watch(() => props.value, show);

        return () =>
            h('div', { class: ['pc-rich', props.invalid && 'pc-rich--error'] }, [
                h(
                    'div',
                    { class: 'pc-rich-bar', role: 'group', 'aria-label': fillWord(props.t.richToolbar, { field: props.label }) },
                    RICH_TOOLS.map((tool) =>
                        h(
                            'button',
                            {
                                key: tool.name,
                                type: 'button',
                                class: 'pc-rich-btn',
                                title: props.t[tool.word] as string,
                                'aria-label': props.t[tool.word] as string,
                                'aria-pressed': tool.name === 'clear' ? undefined : Boolean(on.value[tool.name]),
                                'data-ptah-rich': tool.name,
                                onMousedown: (event: MouseEvent) => event.preventDefault(),
                                onClick: () => run(tool.name),
                            },
                            h(
                                'svg',
                                { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' },
                                h('path', { d: tool.path }),
                            ),
                        ),
                    ),
                ),
                h('div', {
                    ref: area,
                    id: props.id,
                    class: 'pc-rich-area pc-rich-text',
                    contenteditable: 'true',
                    role: 'textbox',
                    tabindex: 0,
                    'aria-multiline': 'true',
                    'aria-label': props.label,
                    'aria-required': props.required || undefined,
                    'aria-invalid': props.invalid || undefined,
                    'aria-describedby': props.describedBy,
                    'data-placeholder': props.placeholder,
                    onFocus: readyRich,
                    onInput: typed,
                    onPaste: pasteRich,
                }),
            ]);
    },
});
