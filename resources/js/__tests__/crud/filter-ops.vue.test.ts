import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/vue';
import { afterEach, describe, expect, it } from 'vitest';
import { PtahCrudFilterBadges, PtahCrudFilterPanel } from '../../vue/crud/filters';
import { fakeFilters } from './filters.fake';

afterEach(cleanup);

const open = async (options: Parameters<typeof fakeFilters>[0] = {}) => {
    const fake = fakeFilters(options);
    const crud = await fake.controller();
    render(PtahCrudFilterPanel, { props: { crud, locale: 'pt_BR' } });
    await screen.findByRole('region', { name: 'Filtros' });

    return { fake, crud };
};

describe('filter operators of 1.64.1 (Vue)', () => {
    it('text offers "não inicia com" / "não termina com" and sends them as operators', async () => {
        const { fake } = await open();
        const select = screen.getByRole('combobox', { name: 'Nome — Operador' }) as HTMLSelectElement;
        const labels = Array.from(select.options).map((option) => option.textContent);

        expect(labels).toContain('não inicia com');
        expect(labels).toContain('não termina com');
        await fireEvent.update(select, 'NOT_LIKE_START');
        await waitFor(() => expect(fake.lastList()?.get('operators[name]')).toBe('NOT_LIKE_START'));
        await fireEvent.update(select, 'NOT_LIKE_END');
        await waitFor(() => expect(fake.lastList()?.get('operators[name]')).toBe('NOT_LIKE_END'));
    });

    it('a single select has "é" / "não é" before the value and sends "!="', async () => {
        const { fake } = await open();
        const operator = screen.getByRole('combobox', { name: 'Situação — Operador' }) as HTMLSelectElement;

        expect(Array.from(operator.options).map((option) => option.textContent)).toEqual(['é', 'não é']);
        await fireEvent.update(operator, '!=');
        await waitFor(() => expect(fake.lastList()?.get('operators[status]')).toBe('!='));
        await fireEvent.update(screen.getByLabelText('Situação'), 'active');
        await waitFor(() => expect(fake.lastList()?.get('filters[status]')).toBe('active'));
        expect(fake.lastList()?.get('operators[status]')).toBe('!=');
    });

    it('a multiple select keeps its toggles and gets the operator', async () => {
        const { fake } = await open({ multiple: ['status'] });
        const group = screen.getByRole('group', { name: 'Situação' });

        await fireEvent.update(within(group).getByRole('combobox', { name: 'Situação — Operador' }), '!=');
        await waitFor(() => expect(fake.lastList()?.get('operators[status]')).toBe('!='));
        await fireEvent.click(within(group).getByRole('button', { name: 'Ativo' }));
        await waitFor(() => expect(fake.lastList()?.get('filters[status][0]')).toBe('active'));
        expect(fake.lastList()?.get('operators[status]')).toBe('!=');
    });

    it('number "entre" draws two inputs, sends the pair, and going back sends a scalar', async () => {
        const { fake } = await open();
        const operator = screen.getByRole('combobox', { name: 'Valor — Operador' }) as HTMLSelectElement;

        expect(within(operator).getByRole('option', { name: 'entre' })).toBeTruthy();
        await fireEvent.update(screen.getByLabelText('Valor'), '100');
        await waitFor(() => expect(fake.lastList()?.get('filters[amount]')).toBe('100'));

        // Scalar to pair: [v, ''].
        await fireEvent.update(operator, 'BETWEEN');
        await waitFor(() => expect(fake.lastList()?.get('operators[amount]')).toBe('BETWEEN'));
        expect(fake.lastList()?.get('filters[amount][0]')).toBe('100');
        expect(fake.lastList()?.get('filters[amount][1]')).toBe('');
        const from = (await screen.findByLabelText('Valor — de')) as HTMLInputElement;
        const to = screen.getByLabelText('Valor — até') as HTMLInputElement;
        await waitFor(() => expect(from.value).toBe('100'));
        expect(to.getAttribute('placeholder')).toBe('até');

        await fireEvent.update(to, '500');
        await waitFor(() => expect(fake.lastList()?.get('filters[amount][1]')).toBe('500'));
        expect(fake.lastList()?.get('filters[amount][0]')).toBe('100');

        // Pair to scalar: the "from" side.
        await fireEvent.update(operator, '=');
        await waitFor(() => expect(fake.lastList()?.get('filters[amount]')).toBe('100'));
        expect(fake.lastList()?.get('filters[amount][1]')).toBeNull();
        expect(((await screen.findByLabelText('Valor')) as HTMLInputElement).value).toBe('100');
    });

    it('"entre" with both sides empty filters nothing', async () => {
        const { fake } = await open();

        await fireEvent.update(screen.getByRole('combobox', { name: 'Valor — Operador' }), 'BETWEEN');
        const from = await screen.findByLabelText('Valor — de');
        await fireEvent.update(from, '7');
        await waitFor(() => expect(fake.lastList()?.get('filters[amount][0]')).toBe('7'));
        await fireEvent.update(from, '');
        await waitFor(() => expect(fake.lastList()?.has('filters[amount][0]')).toBe(false));
    });

    it('the chips of an "entre" filter read "100 – 500", "≥ 100" or "≤ 500"', async () => {
        const fake = fakeFilters();
        const crud = await fake.controller();
        await crud.patchList({ filters: { amount: ['100', '500'] }, operators: { amount: 'BETWEEN' } });
        render(PtahCrudFilterBadges, { props: { crud, locale: 'pt_BR' } });

        expect(await screen.findByText('100 – 500')).toBeTruthy();
        await crud.patchList({ filters: { amount: ['100', ''] } });
        expect(await screen.findByText('≥ 100')).toBeTruthy();
        await crud.patchList({ filters: { amount: ['', '500'] } });
        expect(await screen.findByText('≤ 500')).toBeTruthy();
    });

    it('a date filter can ask for empty / filled, and then the dates are disabled', async () => {
        const { fake } = await open();
        const fill = screen.getByLabelText('Preenchimento') as HTMLSelectElement;

        expect(Array.from(fill.options).map((option) => option.textContent)).toEqual(['qualquer', 'é vazio / sem valor', 'tem valor']);
        await fireEvent.update(fill, 'IS NULL');
        await waitFor(() => expect(fake.lastList()?.get('operators[created_at]')).toBe('IS NULL'));
        expect((screen.getByLabelText('Criado em — De') as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByLabelText('Criado em — Até') as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByLabelText('Criado em — De — Operador') as HTMLSelectElement).disabled).toBe(true);

        await fireEvent.update(fill, '');
        await waitFor(() => expect(fake.lastList()?.has('operators[created_at]')).toBe(false));
        expect((screen.getByLabelText('Criado em — De') as HTMLInputElement).disabled).toBe(false);
    });
});
