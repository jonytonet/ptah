import { cleanup, fireEvent, render, screen, within } from '@testing-library/vue';
import { nextTick } from 'vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import PtahLayout from '../../vue/PtahLayout.vue';
import { boot, clientes, fornecedores, itens, personalApi, personalMenu } from '../menu-personal.fake';

afterEach(() => {
    cleanup();
    vi.useRealTimers();
});

const mount = (menu = personalMenu(), props: Record<string, unknown> = {}, options: { failSave?: boolean } = {}) => {
    const fake = personalApi(menu, options);
    render(PtahLayout, { props: { api: fake.api, locale: 'pt_BR', path: '/x', boot: boot(menu), ...props }, slots: { default: '<p>conteúdo</p>' } });

    return fake;
};

/** The editor is a chunk loaded when the mode starts: let it arrive. */
const settle = async () => {
    await import('../../core/menu-personal-editor');
    await new Promise((resolve) => setTimeout(resolve, 0));
    await nextTick();
};

/** The "Organizar menu" button sits behind the arrow of the break above Sair. */
const more = () => screen.getByRole('button', { name: 'Mais opções do menu' });

const organize = async () => {
    if (more().getAttribute('aria-expanded') === 'false') {
        await fireEvent.click(more());
    }
    await fireEvent.click(screen.getByRole('button', { name: 'Organizar menu' }));
    await settle();
};

/** Moves the clock, and lets what the timers started finish. */
const wait = async (ms: number) => {
    await vi.advanceTimersByTimeAsync(ms);
    await nextTick();
};

const grips = () => screen.queryAllByRole('button', { name: /^Arrastar / });
const favorites = () => screen.getByRole('region', { name: 'Favoritos' });

describe('the personal menu at rest (Vue)', () => {
    it('draws the favorites from personal.favorites, and a favorite link navigates', async () => {
        const go = vi.fn();
        mount(
            personalMenu({
                layer: null,
                favorites: [
                    { type: 'link', key: 'm3', node: clientes },
                    { type: 'folder', key: 'p1', name: 'Compras', items: [fornecedores] },
                ],
            }),
            { onNavigate: go },
        );

        const section = favorites();
        await fireEvent.click(within(section).getByRole('link', { name: 'Clientes' }));
        expect(go).toHaveBeenCalledWith('/clientes');

        // The folder is a collapsible group of links.
        expect(within(section).queryByRole('link', { name: 'Fornecedores' })).toBeNull();
        await fireEvent.click(within(section).getByRole('button', { name: 'Compras' }));
        expect(within(section).getByRole('link', { name: 'Fornecedores' })).toBeTruthy();
        // No grips, stars or bar at rest.
        expect(grips()).toHaveLength(0);
        expect(screen.queryByRole('status')).toBeNull();
        // The item stays in its own group too.
        await fireEvent.click(screen.getByRole('button', { name: 'Cadastros' }));
        expect(screen.getAllByRole('link', { name: 'Clientes' })).toHaveLength(2);
    });

    it('draws no Favoritos section without favorites', () => {
        mount();

        expect(screen.queryByRole('region', { name: 'Favoritos' })).toBeNull();
    });

    it('is off when personal.enabled is false: no button, and a long press does nothing', async () => {
        vi.useFakeTimers();
        mount(personalMenu({ enabled: false }));

        expect(screen.queryByRole('button', { name: 'Mais opções do menu' })).toBeNull();
        await fireEvent.pointerDown(screen.getByRole('link', { name: 'Itens' }), { button: 0, clientX: 5, clientY: 5 });
        await wait(700);

        expect(grips()).toHaveLength(0);
        expect(screen.queryByText('Organizando o seu menu')).toBeNull();
    });
});

describe('the long press (Vue)', () => {
    it('holding a row for 500 ms enters the mode and the release does not navigate', async () => {
        vi.useFakeTimers();
        const go = vi.fn();
        mount(personalMenu(), { onNavigate: go });

        await fireEvent.pointerDown(screen.getByRole('link', { name: 'Itens' }), { button: 0, clientX: 5, clientY: 5 });
        expect(screen.getByRole('link', { name: 'Itens' }).className).toContain('pc-mp-pressing');
        await wait(500);
        expect(screen.getByText('Organizando o seu menu')).toBeTruthy();
        const again = screen.getByRole('link', { name: 'Itens' });
        await fireEvent.pointerUp(again, { button: 0 });
        await fireEvent.click(again);

        expect(go).not.toHaveBeenCalled();
        expect(again.className).not.toContain('pc-mp-pressing');
    });

    it('a release before 500 ms, or a move past 6px, is a normal click', async () => {
        vi.useFakeTimers();
        const go = vi.fn();
        mount(personalMenu(), { onNavigate: go });
        const link = screen.getByRole('link', { name: 'Itens' });

        await fireEvent.pointerDown(link, { button: 0, clientX: 5, clientY: 5 });
        await wait(300);
        await fireEvent.pointerUp(link, { button: 0 });
        await fireEvent.click(link);
        expect(go).toHaveBeenCalledWith('/items');

        await fireEvent.pointerDown(link, { button: 0, clientX: 5, clientY: 5 });
        await fireEvent.pointerMove(window, { clientX: 5, clientY: 20 });
        await wait(700);

        expect(screen.queryByText('Organizando o seu menu')).toBeNull();
    });

    it('stops the native context menu of a row (a long press on touch)', () => {
        mount();

        const event = new MouseEvent('contextmenu', { bubbles: true, cancelable: true });
        screen.getByRole('link', { name: 'Itens' }).dispatchEvent(event);

        expect(event.defaultPrevented).toBe(true);
    });

    it('the break and the footer button are not drawn on the rail, and a long press there does nothing', async () => {
        vi.useFakeTimers();
        localStorage.setItem('ptah_sidebar_collapsed', 'true');
        mount();

        expect(screen.queryByRole('button', { name: 'Mais opções do menu' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'Organizar menu' })).toBeNull();
        await fireEvent.pointerDown(screen.getByRole('link', { name: 'Itens' }), { button: 0, clientX: 5, clientY: 5 });
        await wait(700);

        expect(screen.queryByText('Organizando o seu menu')).toBeNull();
        localStorage.clear();
    });

    it('"Organizar menu" is behind the arrow of the break, closed by default', async () => {
        mount();

        expect(screen.queryByRole('button', { name: 'Organizar menu' })).toBeNull();
        expect(more().getAttribute('aria-expanded')).toBe('false');
        expect(more().getAttribute('aria-controls')).toBe('pc-mp-more');

        await fireEvent.click(more());
        expect(more().getAttribute('aria-expanded')).toBe('true');
        expect(screen.getByRole('button', { name: 'Organizar menu' })).toBeTruthy();

        await fireEvent.click(more());
        expect(more().getAttribute('aria-expanded')).toBe('false');
        expect(screen.queryByRole('button', { name: 'Organizar menu' })).toBeNull();
    });

    it('the button stays while organizing, even with the arrow closed', async () => {
        mount();
        await organize();
        await fireEvent.click(more());

        expect(screen.getByRole('button', { name: 'Organizar menu' })).toBeTruthy();
        expect(more().getAttribute('aria-expanded')).toBe('true');
    });
});

describe('the organize mode (Vue)', () => {
    it('the footer button enters it: the bar, grips and stars show, and links do not navigate', async () => {
        const go = vi.fn();
        mount(personalMenu(), { onNavigate: go });
        await organize();

        expect(screen.getByRole('status').textContent).toContain('Organizando o seu menu');
        expect(screen.getByRole('button', { name: 'Restaurar padrão' })).toBeTruthy();
        // Every group is open; each row has a grip; each link a star.
        expect(grips().map((grip) => grip.getAttribute('aria-label'))).toEqual(['Arrastar Itens', 'Arrastar Cadastros', 'Arrastar Clientes', 'Arrastar Fornecedores']);
        expect(screen.getAllByRole('button', { name: /^Fixar em Favoritos/ })).toHaveLength(3);
        expect(screen.getByRole('region', { name: 'Favoritos' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('link', { name: 'Clientes' }));
        expect(go).not.toHaveBeenCalled();
    });

    it('starring adds the link to Favoritos at once and saves after the debounce', async () => {
        const fake = mount();
        await organize();
        vi.useFakeTimers();

        await fireEvent.click(screen.getByRole('button', { name: 'Fixar em Favoritos: Itens' }));
        expect(within(favorites()).getByRole('link', { name: 'Itens' })).toBeTruthy();
        expect(screen.getAllByRole('button', { name: 'Tirar de Favoritos: Itens' })).toHaveLength(2);

        await wait(399);
        expect(fake.puts).toHaveLength(0);
        await wait(1);
        expect(fake.puts).toEqual([{ order: {}, favorites: ['l:m1'], folders: {} }]);

        await fireEvent.click(within(favorites()).getByRole('button', { name: 'Tirar de Favoritos: Itens' }));
        await wait(400);
        expect(fake.puts.at(-1)?.favorites).toEqual([]);
    });

    it('Alt+ArrowDown on a group child moves it one place among its siblings', async () => {
        const fake = mount();
        await organize();
        vi.useFakeTimers();

        await fireEvent.keyDown(screen.getByRole('link', { name: 'Clientes' }), { key: 'ArrowDown', altKey: true });
        const names = screen.getAllByRole('link').map((item) => item.textContent);
        expect(names.indexOf('Fornecedores')).toBeLessThan(names.indexOf('Clientes'));

        await wait(400);
        expect(fake.puts[0].order).toEqual({ m2: ['m4', 'm3'] });

        // At the end of its list it stays.
        await fireEvent.keyDown(screen.getByRole('link', { name: 'Clientes' }), { key: 'ArrowDown', altKey: true });
        await wait(1000);
        expect(fake.puts).toHaveLength(1);
    });

    it('moves a top-level row, and never out of its list', async () => {
        const fake = mount();
        await organize();
        vi.useFakeTimers();

        await fireEvent.keyDown(screen.getByRole('link', { name: 'Itens' }), { key: 'ArrowDown', altKey: true });
        await wait(400);

        expect(fake.puts[0].order).toEqual({ _root: ['m2', 'm1'] });
    });

    it('"+ Pasta" creates a folder with its name open, rename commits, the folder button files a favorite in it', async () => {
        const fake = mount();
        await organize();
        vi.useFakeTimers();

        await fireEvent.click(screen.getByRole('button', { name: '+ Pasta' }));
        const field = screen.getByRole('textbox', { name: 'Nome da pasta' }) as HTMLInputElement;
        expect(field.value).toBe('Nova pasta');
        expect(document.activeElement).toBe(field);

        await fireEvent.update(field, 'Compras');
        await fireEvent.keyDown(field, { key: 'Enter' });
        await wait(0);
        expect((screen.getByRole('textbox', { name: 'Nome da pasta' }) as HTMLInputElement).value).toBe('Compras');
        expect(screen.getByText('Pasta vazia')).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Fixar em Favoritos: Itens' }));
        await fireEvent.click(within(favorites()).getByRole('button', { name: 'Mover Itens para outra pasta' }));
        await wait(400);

        expect(fake.puts.at(-1)).toEqual({ order: {}, favorites: ['f:p1'], folders: { p1: { name: 'Compras', items: ['m1'] } } });
        // The folder button cycles on: folder → loose.
        await fireEvent.click(within(favorites()).getByRole('button', { name: 'Mover Itens para outra pasta' }));
        await wait(400);
        expect(fake.puts.at(-1)).toMatchObject({ favorites: ['f:p1', 'l:m1'], folders: { p1: { items: [] } } });
    });

    it('a folder is deleted by its X and its links go back loose', async () => {
        const fake = mount(personalMenu({ layer: { order: {}, favorites: ['f:p1'], folders: { p1: { name: 'Compras', items: ['m3'] } } } }));
        await organize();
        vi.useFakeTimers();

        await fireEvent.click(screen.getByRole('button', { name: 'Apagar a pasta Compras' }));
        await wait(400);

        expect(fake.puts[0]).toEqual({ order: {}, favorites: ['l:m3'], folders: {} });
    });

    it('"Restaurar padrão" sends {} at once and fetches the menu again', async () => {
        const fake = mount(personalMenu({ layer: { order: {}, favorites: ['l:m1'], folders: {} }, favorites: [{ type: 'link', key: 'm1', node: itens }] }));
        await organize();
        const before = fake.gets.length;

        await fireEvent.click(screen.getByRole('button', { name: 'Restaurar padrão' }));
        await settle();

        expect(fake.puts).toEqual([{}]);
        expect(fake.gets.length).toBe(before + 1);
    });

    it('Esc and "Concluir" leave the mode, saving what waits', async () => {
        const fake = mount();
        await organize();
        vi.useFakeTimers();

        await fireEvent.click(screen.getByRole('button', { name: 'Fixar em Favoritos: Itens' }));
        await fireEvent.keyDown(document, { key: 'Escape' });
        expect(grips()).toHaveLength(0);
        await wait(0);
        expect(fake.puts).toHaveLength(1);

        vi.useRealTimers();
        await organize();
        await fireEvent.click(screen.getByRole('button', { name: 'Concluir' }));
        expect(grips()).toHaveLength(0);
    });

    it('shows the failure and keeps what was changed', async () => {
        mount(personalMenu(), {}, { failSave: true });
        await organize();
        vi.useFakeTimers();

        await fireEvent.click(screen.getByRole('button', { name: 'Fixar em Favoritos: Itens' }));
        await wait(400);

        expect(screen.getByRole('alert').textContent).toBe('Não foi possível salvar o menu. Tente de novo.');
        expect(within(favorites()).getByRole('link', { name: 'Itens' })).toBeTruthy();
    });
});
