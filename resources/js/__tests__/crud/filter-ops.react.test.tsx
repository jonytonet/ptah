import { act, cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahCrudFilterBadges, PtahCrudFilterPanel } from '../../react/crud/filters';
import { fakeFilters } from './filters.fake';

afterEach(cleanup);

const open = async (options: Parameters<typeof fakeFilters>[0] = {}) => {
    const fake = fakeFilters(options);
    const crud = await fake.controller();
    render(<PtahCrudFilterPanel crud={crud} locale="pt_BR" />);
    await screen.findByRole('region', { name: 'Filtros' });

    return { fake, crud };
};

describe('filter operators of 1.64.1 (React)', () => {
    it('text offers "não inicia com" / "não termina com" and sends them as operators', async () => {
        const { fake } = await open();
        const select = screen.getByRole('combobox', { name: 'Nome — Operador' }) as HTMLSelectElement;
        const labels = Array.from(select.options).map((option) => option.textContent);

        expect(labels).toContain('não inicia com');
        expect(labels).toContain('não termina com');
        fireEvent.change(select, { target: { value: 'NOT_LIKE_START' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[name]')).toBe('NOT_LIKE_START'));
        fireEvent.change(select, { target: { value: 'NOT_LIKE_END' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[name]')).toBe('NOT_LIKE_END'));
    });

    it('a single select has "é" / "não é" before the value and sends "!="; a custom one has none', async () => {
        const { fake } = await open();
        const operator = screen.getByRole('combobox', { name: 'Situação — Operador' }) as HTMLSelectElement;

        expect(Array.from(operator.options).map((option) => option.textContent)).toEqual(['é', 'não é']);
        fireEvent.change(operator, { target: { value: '!=' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[status]')).toBe('!='));
        fireEvent.change(screen.getByLabelText('Situação'), { target: { value: 'active' } });
        await waitFor(() => expect(fake.lastList()?.get('filters[status]')).toBe('active'));
        expect(fake.lastList()?.get('operators[status]')).toBe('!=');
    });

    it('a multiple select keeps its toggles and gets the operator', async () => {
        const { fake } = await open({ multiple: ['status'] });
        const group = screen.getByRole('group', { name: 'Situação' });

        fireEvent.change(within(group).getByRole('combobox', { name: 'Situação — Operador' }), { target: { value: '!=' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[status]')).toBe('!='));
        fireEvent.click(within(group).getByRole('button', { name: 'Ativo' }));
        await waitFor(() => expect(fake.lastList()?.get('filters[status][0]')).toBe('active'));
        expect(fake.lastList()?.get('operators[status]')).toBe('!=');
    });

    it('number "entre" draws two inputs, sends the pair, and going back sends a scalar', async () => {
        const { fake } = await open();
        const operator = screen.getByRole('combobox', { name: 'Valor — Operador' }) as HTMLSelectElement;

        expect(within(operator).getByRole('option', { name: 'entre' })).toBeTruthy();
        fireEvent.change(screen.getByLabelText('Valor'), { target: { value: '100' } });
        await waitFor(() => expect(fake.lastList()?.get('filters[amount]')).toBe('100'));

        // Scalar to pair: [v, ''].
        fireEvent.change(operator, { target: { value: 'BETWEEN' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[amount]')).toBe('BETWEEN'));
        expect(fake.lastList()?.get('filters[amount][0]')).toBe('100');
        expect(fake.lastList()?.get('filters[amount][1]')).toBe('');
        const from = (await screen.findByLabelText('Valor — de')) as HTMLInputElement;
        const to = screen.getByLabelText('Valor — até') as HTMLInputElement;
        expect(from.value).toBe('100');
        expect(to.getAttribute('placeholder')).toBe('até');

        fireEvent.change(to, { target: { value: '500' } });
        await waitFor(() => expect(fake.lastList()?.get('filters[amount][1]')).toBe('500'));
        expect(fake.lastList()?.get('filters[amount][0]')).toBe('100');

        // Pair to scalar: the "from" side.
        fireEvent.change(operator, { target: { value: '=' } });
        await waitFor(() => expect(fake.lastList()?.get('filters[amount]')).toBe('100'));
        expect(fake.lastList()?.get('filters[amount][1]')).toBeNull();
        expect(((await screen.findByLabelText('Valor')) as HTMLInputElement).value).toBe('100');
    });

    it('"entre" with both sides empty filters nothing', async () => {
        const { fake } = await open();

        fireEvent.change(screen.getByRole('combobox', { name: 'Valor — Operador' }), { target: { value: 'BETWEEN' } });
        const from = await screen.findByLabelText('Valor — de');
        fireEvent.change(from, { target: { value: '7' } });
        await waitFor(() => expect(fake.lastList()?.get('filters[amount][0]')).toBe('7'));
        fireEvent.change(from, { target: { value: '' } });
        await waitFor(() => expect(fake.lastList()?.has('filters[amount][0]')).toBe(false));
    });

    it('the chips of an "entre" filter read "100 – 500", "≥ 100" or "≤ 500"', async () => {
        const fake = fakeFilters();
        const crud = await fake.controller();
        await crud.patchList({ filters: { amount: ['100', '500'] }, operators: { amount: 'BETWEEN' } });
        render(<PtahCrudFilterBadges crud={crud} locale="pt_BR" />);

        expect(await screen.findByText('100 – 500')).toBeTruthy();
        await act(() => crud.patchList({ filters: { amount: ['100', ''] } }));
        expect(await screen.findByText('≥ 100')).toBeTruthy();
        await act(() => crud.patchList({ filters: { amount: ['', '500'] } }));
        expect(await screen.findByText('≤ 500')).toBeTruthy();
    });

    it('a date filter can ask for empty / filled, and then the dates are disabled', async () => {
        const { fake } = await open();
        const fill = screen.getByLabelText('Preenchimento') as HTMLSelectElement;

        expect(Array.from(fill.options).map((option) => option.textContent)).toEqual(['qualquer', 'é vazio / sem valor', 'tem valor']);
        fireEvent.change(fill, { target: { value: 'IS NULL' } });
        await waitFor(() => expect(fake.lastList()?.get('operators[created_at]')).toBe('IS NULL'));
        expect((screen.getByLabelText('Criado em — De') as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByLabelText('Criado em — Até') as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByLabelText('Criado em — De — Operador') as HTMLSelectElement).disabled).toBe(true);

        fireEvent.change(fill, { target: { value: '' } });
        await waitFor(() => expect(fake.lastList()?.has('operators[created_at]')).toBe(false));
        expect((screen.getByLabelText('Criado em — De') as HTMLInputElement).disabled).toBe(false);
    });
});
