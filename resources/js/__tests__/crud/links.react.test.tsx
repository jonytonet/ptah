import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { FormState } from '../../core/controller';
import { readonlyText } from '../../core/crud/form';
import { controlOf } from '../../core/form';
import { words } from '../../core/i18n';
import { linkItems } from '../../core/links';
import type { Field } from '../../core/types';
import { PtahLinks } from '../../react/crud/links';

const t = words('en');
const tags = [
    { value: 1, label: 'Blue' },
    { value: 2, label: 'Green', labelTwo: 'g2' },
    { value: 3, label: 'Red' },
];
afterEach(cleanup);

describe('Several related records', () => {
    it('reads what the server sends, and shows the names when the field is read-only', () => {
        expect(linkItems([{ value: 3, label: 'Red' }, 4, null, { label: 'x' }])).toEqual([{ value: '3', label: 'Red' }, { value: '4', label: '4' }]);
        const field = { field: 'tags', label: 'Tags', type: 'manytomany', options: null } as unknown as Field;
        const form = (value: unknown) => ({ data: { tags: value }, labels: {}, errors: {} }) as unknown as FormState;
        expect([readonlyText(field, form([{ value: '1', label: 'Blue' }, { value: '3', label: 'Red' }]), t), readonlyText(field, form([]), t), controlOf(field)]).toEqual(['Blue, Red', '—', 'links']);
    });

    it('adds from the search and removes with the button or Backspace (React)', async () => {
        const sent = vi.fn();
        const typed = vi.fn();
        const search = vi.fn(async (query: string) => tags.filter((tag) => tag.label.toLowerCase().includes(query)));
        const Host = () => {
            const [value, setValue] = useState<unknown>([{ value: '1', label: 'Blue' }]);

            return (
                <form onChange={typed}>
                    <label htmlFor="tags">Tags</label>
                    <PtahLinks id="tags" value={value} t={t} describedBy="e" search={search} onValue={(next) => { sent(next); setValue(next); }} />
                </form>
            );
        };
        render(<Host />);
        const input = screen.getByRole('combobox', { name: 'Tags' }) as HTMLInputElement;

        fireEvent.focus(input);
        // What is already chosen is not offered again.
        await waitFor(() => expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['Greeng2', 'Red']));
        fireEvent.keyDown(input, { key: 'ArrowDown' });
        expect(input.getAttribute('aria-activedescendant')).toBe('tags-opt-0');
        fireEvent.keyDown(input, { key: 'Enter' });
        expect(sent).toHaveBeenLastCalledWith([{ value: '1', label: 'Blue' }, { value: '2', label: 'Green' }]);
        expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['Red']);

        fireEvent.change(input, { target: { value: 're' } });
        await waitFor(() => expect(search).toHaveBeenLastCalledWith('re'));
        fireEvent.keyDown(input, { key: 'Backspace' });
        expect(sent).toHaveBeenCalledTimes(1);
        await waitFor(() => fireEvent.click(screen.getByRole('option', { name: 'Red' })));
        expect(input.value).toBe('');
        expect(typed).not.toHaveBeenCalled();

        fireEvent.click(screen.getByRole('button', { name: 'Remove Blue' }));
        fireEvent.keyDown(input, { key: 'Backspace' });
        expect(sent).toHaveBeenLastCalledWith([{ value: '2', label: 'Green' }]);
        fireEvent.keyDown(input, { key: 'Escape' });
        expect(screen.queryByRole('listbox')).toBeNull();
    });
});
