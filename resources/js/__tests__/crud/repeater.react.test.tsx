import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { FormState } from '../../core/controller';
import { readonlyText } from '../../core/crud/form';
import { controlOf } from '../../core/form';
import { words } from '../../core/i18n';
import type { RepeaterRow } from '../../core/repeater';
import type { Field } from '../../core/types';
import { PtahRepeater } from '../../react/crud/repeater';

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

const t = words('en');
afterEach(cleanup);

describe('Lists inside a record', () => {
    it('shows the lines as text when the field is read-only', () => {
        const field = { field: 'parts', label: 'Parts', type: 'repeater', repeater, options: null } as unknown as Field;
        const form = (parts: unknown) => ({ data: { parts }, labels: {}, errors: {} }) as unknown as FormState;
        expect(readonlyText(field, form([{ product: 'A', qty: 1.5, unit: 'box', day: '2026-01-31', ok: true }, { product: 'B', ok: false }]), t)).toBe('A, 1.5, Box, 31/01/2026, Checked\nB');
        expect(readonlyText(field, form(null), t)).toBe('—');
        expect([controlOf(field), controlOf({ type: 'repeater', options: null })]).toEqual(['repeater', 'input']);
    });

    it('adds, fills, reorders, and removes lines (React)', async () => {
        const sent = vi.fn();
        const Host = () => {
            const [rows, setRows] = useState<RepeaterRow[] | null>(null);

            return (
                <>
                    <span id="l">Parts</span>
                    <PtahRepeater id="parts" labelledBy="l" repeater={repeater} value={rows} invalid describedBy="e" t={t} onValue={(next) => { sent(next); setRows(next); }} />
                </>
            );
        };
        render(<Host />);

        expect(screen.getByText('No lines yet.')).toBeTruthy();
        expect(screen.getByRole('group', { name: 'Parts' }).getAttribute('aria-describedby')).toBe('e');
        await fireEvent.click(screen.getByRole('button', { name: 'Add line' }));
        await waitFor(() => expect(document.activeElement).toBe(screen.getByLabelText(/Product/)));
        await fireEvent.change(screen.getByLabelText(/Product/), { target: { value: 'Cable' } });
        await fireEvent.change(screen.getByLabelText('Quantity'), { target: { value: '1.5' } });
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
