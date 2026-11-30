import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { screenWords } from '../../core/crud/screen';
import { NO_FEATURES } from '../../core/types';
import PtahCrud from '../../vue/PtahCrud.vue';
import { fakeApi } from '../fake-api';
import { one, readOnly, three, withSchema } from './row-actions.fake';

afterEach(cleanup);

const w = screenWords('pt_BR');

async function mount(actions = one, props: Record<string, unknown> = {}) {
    const fake = fakeApi(actions);
    render(PtahCrud, { props: { screen: 'items', api: fake.api, locale: 'pt_BR', toastMs: 0, ...props } });
    await screen.findByText('Gama');

    return fake;
}

const firstRow = () => screen.getAllByRole('row')[1]!;
const lastCell = (row: HTMLElement) => row.querySelector('td.pc-sticky') as HTMLElement;
const headFold = () => screen.getByRole('button', { name: w.rowActions });
const puts = (calls: { method: string; url: string; body: unknown }[]) => calls.filter((call) => call.method === 'PUT' && call.url.endsWith('/preferences'));

describe('row actions in the fixed column (Vue, 1.64.0)', () => {
    it('merged: the custom action sits in the fixed cell, before edit, with no middle column', async () => {
        await mount();

        expect(screen.queryByRole('columnheader', { name: 'Imprimir' })).toBeNull();
        const cell = lastCell(firstRow());
        const names = within(cell)
            .getAllByRole('button')
            .map((button) => button.getAttribute('aria-label'));
        expect(names).toEqual(['Imprimir', w.edit, w.duplicate, w.delete]);
        expect(cell.querySelector('.pc-row-sep')).not.toBeNull();
        expect(cell.querySelector('i[aria-hidden="true"]')).not.toBeNull();
        // One cell per column of the header.
        expect(firstRow().querySelectorAll('td').length).toBe(screen.getAllByRole('columnheader').length);
    });

    it('columns mode keeps the middle columns', async () => {
        await withSchema({ features: { ...NO_FEATURES, rowActionsMerged: false } }, async () => {
            await mount();

            expect(screen.getByRole('columnheader', { name: 'Imprimir' })).toBeTruthy();
            expect(within(lastCell(firstRow())).queryByRole('button', { name: 'Imprimir' })).toBeNull();
            expect(within(firstRow()).getByRole('button', { name: 'Imprimir' })).toBeTruthy();
            expect(lastCell(firstRow()).querySelector('.pc-row-sep')).toBeNull();
        });
    });

    it('overflow: 3 customs + 3 defaults go behind one menu button; Esc closes it and returns the focus; an item runs', async () => {
        const onAction = vi.fn();
        await mount(three, { onAction });
        const cell = lastCell(firstRow());

        expect(within(cell).queryByRole('button', { name: 'Imprimir' })).toBeNull();
        const more = within(cell).getByRole('button', { name: w.rowActionsMore });
        expect(more.getAttribute('aria-haspopup')).toBe('menu');
        expect(more.getAttribute('aria-expanded')).toBe('false');

        await fireEvent.click(more);
        const items = within(cell).getAllByRole('menuitem');
        expect(items.map((item) => item.textContent?.trim())).toEqual(['Imprimir', 'Enviar', 'Arquivar']);
        expect(more.getAttribute('aria-expanded')).toBe('true');
        expect(more.getAttribute('aria-controls')).toBe(within(cell).getByRole('menu').id);
        await waitFor(() => expect(document.activeElement).toBe(items[0]));

        await fireEvent.keyDown(items[0]!, { key: 'ArrowDown' });
        expect(document.activeElement).toBe(items[1]);
        await fireEvent.keyDown(items[1]!, { key: 'End' });
        expect(document.activeElement).toBe(items[2]);
        await fireEvent.keyDown(items[2]!, { key: 'Home' });
        expect(document.activeElement).toBe(items[0]);

        await fireEvent.keyDown(items[0]!, { key: 'Escape' });
        await waitFor(() => expect(within(cell).queryByRole('menu')).toBeNull());
        expect(document.activeElement).toBe(more);

        await fireEvent.click(more);
        await fireEvent.click(within(cell).getAllByRole('menuitem')[1]!);
        await waitFor(() => expect(within(cell).queryByRole('menu')).toBeNull());
        expect(onAction).toHaveBeenCalledTimes(1);
        expect(onAction.mock.calls[0]![0]).toBe('enviar');
    });

    it('overflow: a click outside closes the menu; a custom action without icon asks for the menu too', async () => {
        await mount([{ label: 'Texto', type: 'action', value: 'texto', icon: null, color: 'primary', confirm: null }]);
        const cell = lastCell(firstRow());
        const more = within(cell).getByRole('button', { name: w.rowActionsMore });

        await fireEvent.click(more);
        expect(within(cell).getByRole('menu')).toBeTruthy();
        await fireEvent.mouseDown(document.body);
        await waitFor(() => expect(within(cell).queryByRole('menu')).toBeNull());
    });

    it('a read-only user with a custom action still gets the column', async () => {
        await withSchema({ permissions: readOnly }, async () => {
            await mount();
            const cell = lastCell(firstRow());

            expect(cell).not.toBeNull();
            expect(within(cell).getAllByRole('button').map((button) => button.getAttribute('aria-label'))).toEqual(['Imprimir']);
            expect(cell.querySelector('.pc-row-sep')).toBeNull();
        });
    });

    it('no custom action and no permission: no column at all', async () => {
        await withSchema({ permissions: readOnly }, async () => {
            await mount([]);

            expect(document.querySelector('th.pc-sticky')).toBeNull();
        });
    });

    it('folds the column: the header button keeps its place, the cells lose their buttons, the choice is saved', async () => {
        const { calls } = await mount();
        const fold = headFold();
        expect(fold.getAttribute('aria-expanded')).toBe('true');
        expect(fold.getAttribute('title')).toBe(`${w.rowActionsHide} (a)`);

        await fireEvent.click(fold);
        await waitFor(() => expect(headFold().getAttribute('aria-expanded')).toBe('false'));
        expect(puts(calls)[0]?.body).toMatchObject({ actions_collapsed: true });
        expect(headFold()).toBe(fold);
        expect(fold.getAttribute('title')).toBe(`${w.rowActionsShow} (a)`);

        const cell = lastCell(firstRow());
        expect(cell.getAttribute('aria-hidden')).toBe('true');
        expect(cell.classList.contains('pc-sticky--folded')).toBe(true);
        expect(within(firstRow()).queryAllByRole('button')).toHaveLength(0);
    });

    it('the a key toggles it; typing in a field does not', async () => {
        const { calls } = await mount();

        await fireEvent.keyDown(screen.getByRole('searchbox'), { key: 'a' });
        expect(puts(calls)).toHaveLength(0);

        await fireEvent.keyDown(document.body, { key: 'a' });
        await waitFor(() => expect(headFold().getAttribute('aria-expanded')).toBe('false'));
        await fireEvent.keyDown(document.body, { key: 'A' });
        await waitFor(() => expect(headFold().getAttribute('aria-expanded')).toBe('true'));
        expect(puts(calls).map((call) => (call.body as { actions_collapsed: boolean }).actions_collapsed)).toEqual([true, false]);
    });

    it('lists the shortcut in the help dialog', async () => {
        await mount();
        await fireEvent.keyDown(document.body, { key: '?' });

        expect(await screen.findByText(w.shortcutsRowActions)).toBeTruthy();
    });

    it('the a key does nothing when there is no column', async () => {
        await withSchema({ permissions: readOnly }, async () => {
            const { calls } = await mount([]);
            await fireEvent.keyDown(document.body, { key: 'a' });

            expect(puts(calls)).toHaveLength(0);
        });
    });
});
