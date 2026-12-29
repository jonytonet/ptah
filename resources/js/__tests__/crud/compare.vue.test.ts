import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/vue';
import { afterEach, describe, expect, it } from 'vitest';
import PtahCrud from '../../vue/PtahCrud.vue';
import { fakeApi } from '../fake-api';

const mount = async (compare = true) => {
    const fake = fakeApi([], [], compare);
    render(PtahCrud, { props: { screen: 'items', api: fake.api, locale: 'en', toastMs: 0 } });
    await screen.findByText('Gama');

    return fake;
};
const pick = async (...ids: number[]) => {
    for (const id of ids) {
        await fireEvent.click(screen.getByRole('checkbox', { name: `Select row ${id}` }));
    }
};
const button = () => screen.getByRole<HTMLButtonElement>('button', { name: 'Compare' });
const lines = (dialog: HTMLElement) => within(dialog).queryAllByRole('rowheader').map((cell) => cell.textContent);

afterEach(cleanup);

describe('Compare the selected records (Vue)', () => {
    it('needs two records', async () => {
        await mount();
        await pick(1);
        expect(button().disabled).toBe(true);
        expect(button().title).toBe('Select 2 to 10 records of the list to compare.');
        await pick(3);
        await waitFor(() => expect(button().disabled).toBe(false));
    });

    it('shows a line per field, with a search and only the differences', async () => {
        const { calls } = await mount();
        await pick(3, 1);
        await fireEvent.click(button());

        const dialog = await screen.findByRole('dialog', { name: 'Compare records' });
        await waitFor(() => expect(lines(dialog)).toEqual(['NomeDifferent', 'Situação']));
        expect((calls.find((call) => call.url.endsWith('/compare'))?.body as { ids: string[] }).ids).toEqual(['3', '1']);
        expect(within(dialog).getAllByRole('columnheader').map((cell) => cell.textContent)).toEqual(['Field', '#3', '#1']);
        expect(within(dialog).getByText('Gama').tagName).toBe('B');

        await fireEvent.click(within(dialog).getByRole('checkbox', { name: 'Only differences' }));
        await waitFor(() => expect(lines(dialog)).toEqual(['NomeDifferent']));
        await fireEvent.update(within(dialog).getByRole('searchbox', { name: 'Search a field' }), 'situacao');
        await waitFor(() => expect(within(dialog).getByText('No field to show.')).toBeTruthy());
        await fireEvent.click(within(dialog).getByRole('checkbox', { name: 'Only differences' }));
        await waitFor(() => expect(lines(dialog)).toEqual(['Situação']));

        await fireEvent.click(within(dialog).getAllByRole('button', { name: 'Close' })[0]);
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(button()).toBeTruthy();
    });

    it('a screen without it has no button', async () => {
        await mount(false);
        await pick(1, 3);
        await screen.findByText('2 selected');
        expect(screen.queryByRole('button', { name: 'Compare' })).toBeNull();
    });
});
