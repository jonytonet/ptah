import { act, cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahCrudFilterPanel } from '../../react/crud/filters';
import { fakeFilters } from './filters.fake';

afterEach(cleanup);

const open = async () => {
    const fake = fakeFilters();
    const crud = await fake.controller();
    const view = render(<PtahCrudFilterPanel crud={crud} locale="pt_BR" />);
    await screen.findByRole('region', { name: 'Filtros' });

    return { fake, crud, view };
};

const block = (container: Element, field: string) => container.querySelector(`[data-ptah-filter-block="${field}"]`) as HTMLElement;

describe('filter blocks of 1.64.2 (React)', () => {
    it('every filter, custom ones included, is a block; an empty one is off and has no clear button', async () => {
        const { view } = await open();
        const fields = Array.from(view.container.querySelectorAll('[data-ptah-filter-block]')).map((el) => el.getAttribute('data-ptah-filter-block'));

        expect(fields).toEqual(['name', 'amount', 'status', 'category_id', 'owner_id', 'created_at', 'region']);
        for (const field of fields) {
            const el = block(view.container, field as string);
            expect(el.classList.contains('pc-fp-block')).toBe(true);
            expect(el.classList.contains('pc-fp-block--on')).toBe(false);
            expect(within(el).queryByRole('button', { name: /^Limpar o filtro/ })).toBeNull();
        }
    });

    it('typing a value lights its block and shows "limpar"', async () => {
        const { view } = await open();

        fireEvent.change(screen.getByLabelText('Nome'), { target: { value: 'al' } });
        await waitFor(() => expect(block(view.container, 'name').classList.contains('pc-fp-block--on')).toBe(true));
        expect(within(block(view.container, 'name')).getByRole('button', { name: 'Limpar o filtro Nome' }).textContent).toBe('limpar');
        expect(block(view.container, 'amount').classList.contains('pc-fp-block--on')).toBe(false);
    });

    it('"limpar" of a between number empties the whole field in one patch', async () => {
        const { fake, crud, view } = await open();

        await act(() => crud.patchList({ filters: { amount: ['100', '500'] }, operators: { amount: 'BETWEEN' } }));
        await waitFor(() => expect(fake.lastList()?.get('filters[amount][0]')).toBe('100'));
        const before = fake.lists().length;

        fireEvent.click(within(block(view.container, 'amount')).getByRole('button', { name: 'Limpar o filtro Valor' }));
        await waitFor(() => expect(block(view.container, 'amount').classList.contains('pc-fp-block--on')).toBe(false));
        await waitFor(() => expect(fake.lists().length).toBe(before + 1));
        expect(fake.lastList()?.has('filters[amount][0]')).toBe(false);
        expect(fake.lastList()?.has('operators[amount]')).toBe(false);
        expect(within(block(view.container, 'amount')).queryByRole('button', { name: /^Limpar/ })).toBeNull();
    });

    it('"limpar" of a date with a range clears both edges and their operators', async () => {
        const { fake, crud, view } = await open();

        await act(() => crud.patchList({ date_ranges: { created_at_start: '2026-02-01', created_at_end: '2026-02-28' }, date_operators: { created_at_start: '>' } }));
        await waitFor(() => expect(block(view.container, 'created_at').classList.contains('pc-fp-block--on')).toBe(true));
        expect(block(view.container, 'created_at').classList.contains('pc-fp-wide')).toBe(true);

        fireEvent.click(within(block(view.container, 'created_at')).getByRole('button', { name: 'Limpar o filtro Criado em' }));
        await waitFor(() => expect(block(view.container, 'created_at').classList.contains('pc-fp-block--on')).toBe(false));
        await waitFor(() => expect(fake.lastList()?.has('date_ranges[created_at_start]')).toBe(false));
        expect(fake.lastList()?.has('date_ranges[created_at_end]')).toBe(false);
        expect(fake.lastList()?.has('date_operators[created_at_start]')).toBe(false);
    });

    it('"limpar" of a searchdropdown clears the value, the label and the dependents', async () => {
        const { fake, crud, view } = await open();

        await act(() => crud.patchList({ filters: { category_id: '1', owner_id: '10' }, operators: { category_id: '=', owner_id: '=' } }));
        await waitFor(() => expect(block(view.container, 'category_id').classList.contains('pc-fp-block--on')).toBe(true));

        fireEvent.click(within(block(view.container, 'category_id')).getByRole('button', { name: 'Limpar o filtro Categoria' }));
        await waitFor(() => expect(block(view.container, 'category_id').classList.contains('pc-fp-block--on')).toBe(false));
        await waitFor(() => expect(fake.lastList()?.has('filters[category_id]')).toBe(false));
        expect(fake.lastList()?.has('filters[owner_id]')).toBe(false);
        expect(fake.lastList()?.has('operators[category_id]')).toBe(false);
        expect(block(view.container, 'owner_id').classList.contains('pc-fp-block--on')).toBe(false);
        expect(fake.calls.some((call) => call.method === 'PUT' && call.path === '/crud/items/filters/labels')).toBe(true);
    });

    it('an IS NULL operator lights the block too', async () => {
        const { crud, view } = await open();

        await act(() => crud.patchList({ operators: { name: 'IS NULL' } }));
        await waitFor(() => expect(block(view.container, 'name').classList.contains('pc-fp-block--on')).toBe(true));
    });
});
