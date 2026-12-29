/**
 * The selected records side by side (_modal-compare.blade.php), opened by
 * "Compare" in the bulk bar. Mirrors react/crud/compare.tsx.
 */
import { defineComponent, h, onBeforeUnmount, ref, shallowRef } from 'vue';
import type { PropType } from 'vue';
import type { Comparison, CrudController } from '../../core';
import { COMPARE_MAX, COMPARE_MIN, comparedFields } from '../../core/crud/compare';
import { modalButton } from '../../core/crud/form';
import { failureText, recordsWords } from '../../core/crud/records';
import { fillWords } from '../../core/crud/screen';
import type { ScreenWords } from '../../core/crud/screen';
import { ApiError } from '../../core/api';
import { PtahCrudModal, PtahModalAlert } from './modal';

export const PtahCrudCompare = defineComponent({
    name: 'PtahCrudCompare',
    props: {
        crud: { type: Object as PropType<CrudController>, required: true as const },
        w: { type: Object as PropType<ScreenWords>, required: true as const },
        locale: { type: String, default: undefined },
    },
    emits: ['close'],
    setup(props, { emit }) {
        const comparison = shallowRef<Comparison | null>(null);
        const error = ref<string | null>(null);
        const query = ref('');
        const different = ref(false);
        let alive = true;
        onBeforeUnmount(() => (alive = false));

        // What is selected when it opens.
        const { selection, list } = props.crud.getState();
        props.crud.api
            .compare(props.crud.screen, selection, list)
            .then((answer) => alive && (comparison.value = answer))
            .catch((reason) => {
                if (alive) {
                    const refused = reason instanceof ApiError && reason.status === 422;
                    error.value = refused ? fillWords(props.w.compareChoose, { min: COMPARE_MIN, max: COMPARE_MAX }) : failureText(reason, recordsWords(props.locale));
                }
            });

        const close = () => emit('close');

        const body = () => {
            const { w } = props;
            if (error.value) {
                return h(PtahModalAlert, null, () => error.value);
            }
            if (comparison.value === null) {
                return h('div', { class: 'pc-fm-loading', role: 'status', 'aria-live': 'polite' }, [h('span', { class: 'pc-fm-spin', 'aria-hidden': 'true' }), ` ${recordsWords(props.locale).loading}`]);
            }
            const fields = comparedFields(comparison.value, query.value, different.value);

            return [
                h('div', { class: 'pc-cmp-bar' }, [
                    h('input', {
                        type: 'search',
                        class: 'pc-cmp-search',
                        placeholder: w.compareSearch,
                        'aria-label': w.compareSearch,
                        value: query.value,
                        onInput: (event: Event) => (query.value = (event.target as HTMLInputElement).value),
                    }),
                    h('label', { class: 'pc-cmp-only' }, [
                        h('input', { type: 'checkbox', checked: different.value, onChange: (event: Event) => (different.value = (event.target as HTMLInputElement).checked) }),
                        w.compareOnlyDiff,
                    ]),
                ]),
                h('div', { class: 'pc-cmp-wrap', tabindex: 0, role: 'region', 'aria-label': w.compareTitle }, [
                    h('table', { class: 'pc-cmp' }, [
                        h('thead', [h('tr', [h('th', { scope: 'col' }, w.compareField), ...comparison.value.records.map((record) => h('th', { key: record.id, scope: 'col' }, `#${record.id}`))])]),
                        h(
                            'tbody',
                            fields.map((field) =>
                                h('tr', { key: field.field, class: field.same ? undefined : 'pc-cmp-diff' }, [
                                    h('th', { scope: 'row' }, [
                                        field.label,
                                        ...(field.same ? [] : [h('span', { class: 'pc-cmp-dot', 'aria-hidden': 'true' }), h('span', { class: 'pc-sr-only' }, w.compareDiffers)]),
                                    ]),
                                    ...field.cells.map((html, index) => h('td', { key: index, innerHTML: html })),
                                ]),
                            ),
                        ),
                    ]),
                    fields.length === 0 ? h('p', { class: 'pc-cmp-none' }, w.compareNone) : null,
                ]),
            ];
        };

        return () =>
            h(
                PtahCrudModal,
                { title: props.w.compareTitle, size: (comparison.value?.records.length ?? 0) > 3 ? 'full' : '2xl', closeLabel: props.w.close, onClose: close },
                { default: body, footer: () => h('button', { type: 'button', class: modalButton('flat'), onClick: close }, props.w.close) },
            );
    },
});
