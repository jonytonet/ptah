import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { words } from '../../core/i18n';
import type { RepeaterRow } from '../../core/repeater';
import { PtahRepeater } from '../../vue/crud/repeater';

const repeater = {
    fields: [
        { name: 'product', label: 'Product', type: 'text', required: true, options: null },
        { name: 'qty', label: 'Quantity', type: 'number', required: false, options: null },
        { name: 'unit', label: 'Unit', type: 'select', required: false, options: [{ label: 'Box', value: 'box' }] },
        { name: 'day', label: 'Day', type: 'date', required: false, options: null },
        { name: 'ok', label: 'Checked', type: 'boolean', required: false, options: null },
    ],
    min: 0,
    max: 3,
};

afterEach(cleanup);

describe('Lists inside a record (Vue)', () => {
    it('adds, fills, reorders, and removes lines', async () => {
        const sent = vi.fn();
        render(
            defineComponent(() => {
                const rows = ref<RepeaterRow[] | null>(null);

                return () => [
                    h('span', { id: 'l' }, 'Parts'),
                    h(PtahRepeater, { id: 'parts', labelledBy: 'l', repeater, value: rows.value, invalid: true, describedBy: 'e', t: words('en'), onValue: (next: RepeaterRow[]) => { sent(next); rows.value = next; } }),
                ];
            }),
        );

        expect(screen.getByText('No lines yet.')).toBeTruthy();
        expect(screen.getByRole('group', { name: 'Parts' }).getAttribute('aria-describedby')).toBe('e');
        await fireEvent.click(screen.getByRole('button', { name: 'Add line' }));
        await waitFor(() => expect(document.activeElement).toBe(screen.getByLabelText(/Product/)));
        await fireEvent.input(screen.getByLabelText(/Product/), { target: { value: 'Cable' } });
        await fireEvent.input(screen.getByLabelText('Quantity'), { target: { value: '1.5' } });
        await fireEvent.change(screen.getByLabelText('Unit'), { target: { value: 'box' } });
        await fireEvent.click(screen.getByLabelText('Checked'));
        expect(sent).toHaveBeenLastCalledWith([{ product: 'Cable', qty: '1.5', unit: 'box', day: '', ok: true }]);

        await fireEvent.click(screen.getByRole('button', { name: 'Add line' }));
        expect((screen.getByRole('button', { name: 'Move line 1 up' }) as HTMLButtonElement).disabled).toBe(true);
        await fireEvent.click(screen.getByRole('button', { name: 'Move line 2 up' }));
        expect((sent.mock.lastCall as unknown[][])[0].map((row) => (row as { product: string }).product)).toEqual(['', 'Cable']);
        await fireEvent.click(screen.getByRole('button', { name: 'Remove line 1' }));
        expect((screen.getByLabelText(/Product/) as HTMLInputElement).value).toBe('Cable');
        await waitFor(() => expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Add line' })));
        await fireEvent.click(screen.getByRole('button', { name: 'Add line' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Add line' }));
        expect((screen.getByRole('button', { name: 'Add line' }) as HTMLButtonElement).disabled).toBe(true);
    });
});
