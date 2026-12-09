import { describe, expect, it } from 'vitest';
import { readValue, tidyActionForm, visibleWhenOf, visibleWhenValue, writeValue } from '../../core/admin/crud-config';

describe('row action visibility keys of the config editor', () => {
    it('reads a rule list or a class, tolerating a missing or odd value', () => {
        expect(visibleWhenOf(undefined)).toEqual({ rules: [], klass: '' });
        expect(visibleWhenOf('@App\\Rules\\Ok')).toEqual({ rules: [], klass: '@App\\Rules\\Ok' });
        expect(visibleWhenOf([{ field: 'status', condition: 'in', value: ['a', 'b'] }, { field: 'n', value: 3 }, null])).toEqual({
            rules: [
                { field: 'status', condition: 'in', value: ['a', 'b'] },
                { field: 'n', condition: '==', value: '3' },
                { field: '', condition: '==', value: '' },
            ],
            klass: '',
        });
        // A list condition with a text value (an older document) becomes a list.
        expect(visibleWhenOf([{ field: 'k', condition: 'not in', value: 'x, y' }]).rules[0]?.value).toEqual(['x', 'y']);
    });

    it('stores the class over the rules, the rules when there is no class, nothing when empty', () => {
        const rules = [{ field: 'a', condition: '==', value: '1' }];
        expect(visibleWhenValue(rules, '@X')).toBe('@X');
        expect(visibleWhenValue(rules, '  ')).toEqual(rules);
        expect(visibleWhenValue([], '')).toBeUndefined();
    });

    it('does not write the keys when empty or default, and drops the reason when hiding', () => {
        const base = { colsNomeLogico: 'X' };
        expect(Object.keys(writeValue(base, 'actionVisibleWhen', undefined))).toEqual(['colsNomeLogico']);
        expect(writeValue(base, 'actionWhenHidden', 'disable')).toEqual({ colsNomeLogico: 'X', actionWhenHidden: 'disable' });
        const disabled = writeValue(writeValue(base, 'actionWhenHidden', 'disable'), 'actionDisabledReason', 'Why');
        expect(writeValue(disabled, 'actionWhenHidden', 'hide')).toEqual(base);
        expect(writeValue(disabled, 'actionDisabledReason', '')).toEqual({ colsNomeLogico: 'X', actionWhenHidden: 'disable' });
        expect(readValue(base, 'actionWhenHidden')).toBe('hide');
        expect(readValue(disabled, 'actionWhenHidden')).toBe('disable');
    });

    it('tidies the sub-form on the way out: no rule without a field, no empty list entry', () => {
        expect(
            tidyActionForm({
                colsNomeLogico: 'X',
                actionVisibleWhen: [
                    { field: ' ', condition: '==', value: '1' },
                    { field: ' kind ', condition: 'in', value: ['a', '', 'b'] },
                ],
            }),
        ).toEqual({ colsNomeLogico: 'X', actionVisibleWhen: [{ field: 'kind', condition: 'in', value: ['a', 'b'] }] });
        expect(tidyActionForm({ actionVisibleWhen: [{ field: '', condition: '==', value: '' }] })).toEqual({});
        const withClass = { actionVisibleWhen: '@X' };
        expect(tidyActionForm(withClass)).toBe(withClass);
    });
});
