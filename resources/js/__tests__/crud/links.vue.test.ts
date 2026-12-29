import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { words } from '../../core/i18n';
import type { LinkItem } from '../../core/links';
import { PtahLinks } from '../../vue/crud/links';

const tags = [
    { value: 1, label: 'Blue' },
    { value: 2, label: 'Green', labelTwo: 'g2' },
    { value: 3, label: 'Red' },
];
afterEach(cleanup);

describe('Several related records (Vue)', () => {
    it('adds from the search and removes with the button or Backspace', async () => {
        const sent = vi.fn();
        const typed = vi.fn();
        const search = vi.fn(async (query: string) => tags.filter((tag) => tag.label.toLowerCase().includes(query)));
        render(
            defineComponent(() => {
                const value = ref<LinkItem[]>([{ value: '1', label: 'Blue' }]);

                return () =>
                    h('form', { onInput: typed }, [
                        h('label', { for: 'tags' }, 'Tags'),
                        h(PtahLinks, { id: 'tags', value: value.value, t: words('en'), describedBy: 'e', search, onValue: (next: LinkItem[]) => { sent(next); value.value = next; } }),
                    ]);
            }),
        );
        const input = screen.getByRole('combobox', { name: 'Tags' }) as HTMLInputElement;

        await fireEvent.focus(input);
        // What is already chosen is not offered again.
        await waitFor(() => expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['Greeng2', 'Red']));
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        expect(input.getAttribute('aria-activedescendant')).toBe('tags-opt-0');
        await fireEvent.keyDown(input, { key: 'Enter' });
        expect(sent).toHaveBeenLastCalledWith([{ value: '1', label: 'Blue' }, { value: '2', label: 'Green' }]);
        expect(screen.getAllByRole('option').map((option) => option.textContent)).toEqual(['Red']);

        await fireEvent.update(input, 're');
        await waitFor(() => expect(search).toHaveBeenLastCalledWith('re'));
        await fireEvent.keyDown(input, { key: 'Backspace' });
        expect(sent).toHaveBeenCalledTimes(1);
        await waitFor(() => fireEvent.click(screen.getByRole('option', { name: 'Red' })));
        expect(input.value).toBe('');
        expect(typed).not.toHaveBeenCalled();

        await fireEvent.click(screen.getByRole('button', { name: 'Remove Blue' }));
        await fireEvent.keyDown(input, { key: 'Backspace' });
        expect(sent).toHaveBeenLastCalledWith([{ value: '2', label: 'Green' }]);
        await fireEvent.keyDown(input, { key: 'Escape' });
        expect(screen.queryByRole('listbox')).toBeNull();
    });
});
