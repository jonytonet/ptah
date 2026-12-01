import { afterEach, describe, expect, it, vi } from 'vitest';
import {
    addFolder,
    childrenOf,
    cycleFolder,
    deleteFolder,
    dropIndex,
    emptyLayer,
    isEmptyLayer,
    layerFromFavorites,
    linksOf,
    normalizeLayer,
    renameFolder,
    reposition,
    reslot,
    resolveFavorites,
    ROOT,
    sourceOf,
    starredKeys,
    startHold,
    toggleFavorite,
    withChildren,
} from '../../core/menu-personal';
import type { PersonalLayer } from '../../core/types';
import { PersonalMenuEditor } from '../../core/menu-personal-editor';
import { PtahApi } from '../../core/api';
import { clientes, itens, personalMenu } from '../menu-personal.fake';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

const layer = (parts: Partial<PersonalLayer> = {}): PersonalLayer => ({ ...emptyLayer(), ...parts });
const menu = personalMenu();

describe('the layer', () => {
    it('reads what PHP sends: an empty map comes as a list', () => {
        const read = normalizeLayer({ order: [], favorites: ['l:m1', 5], folders: { p1: { name: 'A', items: ['m3', null] }, bad: 7 } });

        expect(read).toEqual({ order: {}, favorites: ['l:m1'], folders: { p1: { name: 'A', items: ['m3'] } } });
        expect(isEmptyLayer(normalizeLayer([]))).toBe(true);
        expect(isEmptyLayer(read)).toBe(false);
    });

    it('rebuilds the layer from favorites the server resolved', () => {
        const rebuilt = layerFromFavorites([
            { type: 'link', key: 'm1', node: itens },
            { type: 'folder', key: 'p1', name: 'Compras', items: [clientes] },
        ]);

        expect(rebuilt).toEqual({ order: {}, favorites: ['l:m1', 'f:p1'], folders: { p1: { name: 'Compras', items: ['m3'] } } });
    });

    it('finds the links of the tree: no groups, no switched-off items', () => {
        const tree = [...menu.data, { label: 'Off', url: '/off', is_active: false, ptah_key: 'm9', children: [] }];

        expect([...linksOf(tree).keys()]).toEqual(['m1', 'm3', 'm4']);
    });

    it('takes the links a favorite points at from the tree, and from what the server resolved', () => {
        const extra = { label: 'Fora', url: '/fora', ptah_key: 'm7', children: [] };
        const source = sourceOf({ ...menu, personal: { enabled: true, url: '/p', favorites: [{ type: 'link', key: 'm7', node: extra }], layer: null } });

        expect(source.layer.favorites).toEqual(['l:m7']);
        expect(resolveFavorites(source.layer, source.links).map((favorite) => favorite.key)).toEqual(['m7']);
    });

    it('resolves favorites in order and leaves out what no longer exists', () => {
        const links = linksOf(menu.data);
        const resolved = resolveFavorites(layer({ favorites: ['f:p1', 'l:gone', 'l:m1', 'f:none'], folders: { p1: { name: 'P', items: ['m3', 'gone'] } } }), links);

        expect(resolved.map((favorite) => `${favorite.type}:${favorite.key}`)).toEqual(['folder:p1', 'link:m1']);
        expect(resolved[0].type === 'folder' && resolved[0].items.map((node) => node.label)).toEqual(['Clientes']);
    });
});

describe('starring and folders', () => {
    it('stars to the end of the favorites, and un-starring also leaves the folders', () => {
        const starred = toggleFavorite(toggleFavorite(layer(), 'm1'), 'm3');
        expect(starred.favorites).toEqual(['l:m1', 'l:m3']);

        const inFolder = layer({ favorites: ['f:p1'], folders: { p1: { name: 'P', items: ['m3'] } } });
        expect([...starredKeys(inFolder)]).toEqual(['m3']);
        expect(toggleFavorite(inFolder, 'm3').folders.p1.items).toEqual([]);
        expect(toggleFavorite(starred, 'm1').favorites).toEqual(['l:m3']);
    });

    it('creates folders named p<n>, reusing the free numbers, up to twelve', () => {
        const one = addFolder(layer(), 'Nova pasta');
        const two = addFolder(one.layer, 'Nova pasta');
        expect([one.id, two.id]).toEqual(['p1', 'p2']);
        expect(two.layer.favorites).toEqual(['f:p1', 'f:p2']);
        expect(two.layer.folders.p1).toEqual({ name: 'Nova pasta', items: [] });

        const reused = addFolder(deleteFolder(two.layer, 'p1'), 'X');
        expect(reused.id).toBe('p1');

        let full = layer();
        for (let i = 0; i < 12; i++) {
            full = addFolder(full, 'x').layer;
        }
        expect(addFolder(full, 'x')).toEqual({ layer: full, id: null });
    });

    it('renames with at most 40 characters, and a blank name keeps the old one', () => {
        const start = addFolder(layer(), 'Nova pasta').layer;

        expect(renameFolder(start, 'p1', '  Compras  ').folders.p1.name).toBe('Compras');
        expect(renameFolder(start, 'p1', 'x'.repeat(60)).folders.p1.name).toHaveLength(40);
        expect(renameFolder(start, 'p1', '   ')).toBe(start);
        expect(renameFolder(start, 'nope', 'A')).toBe(start);
    });

    it('deleting a folder puts its links loose at its place', () => {
        const start = layer({ favorites: ['l:m1', 'f:p1', 'l:m4'], folders: { p1: { name: 'P', items: ['m3', 'm5'] } } });

        expect(deleteFolder(start, 'p1')).toEqual({ order: {}, favorites: ['l:m1', 'l:m3', 'l:m5', 'l:m4'], folders: {} });
    });

    it('the folder button cycles loose → folder 1 → folder 2 → loose', () => {
        let state = layer({ favorites: ['f:p1', 'f:p2', 'l:m1'], folders: { p1: { name: 'A', items: [] }, p2: { name: 'B', items: [] } } });

        state = cycleFolder(state, 'm1');
        expect(state.favorites).toEqual(['f:p1', 'f:p2']);
        expect(state.folders.p1.items).toEqual(['m1']);

        state = cycleFolder(state, 'm1');
        expect(state.folders.p1.items).toEqual([]);
        expect(state.folders.p2.items).toEqual(['m1']);

        state = cycleFolder(state, 'm1');
        expect(state.folders.p2.items).toEqual([]);
        expect(state.favorites).toEqual(['f:p1', 'f:p2', 'l:m1']);
    });

    it('the folder button does nothing without folders or for a link not starred', () => {
        const noFolders = layer({ favorites: ['l:m1'] });
        const noStar = layer({ favorites: ['f:p1'], folders: { p1: { name: 'A', items: [] } } });

        expect(cycleFolder(noFolders, 'm1')).toBe(noFolders);
        expect(cycleFolder(noStar, 'm1')).toBe(noStar);
    });
});

describe('moving among siblings', () => {
    it('repositions inside the list and clamps at its ends', () => {
        expect(reposition(['a', 'b', 'c'], 'a', 1)).toEqual(['b', 'a', 'c']);
        expect(reposition(['a', 'b', 'c'], 'c', 0)).toEqual(['c', 'a', 'b']);
        expect(reposition(['a', 'b', 'c'], 'a', -1)).toBeNull();
        expect(reposition(['a', 'b', 'c'], 'c', 9)).toBeNull();
        expect(reposition(['a', 'b', 'c'], 'x', 1)).toBeNull();
    });

    it('reorders what is shown into the slots shown items held', () => {
        const all = ['a', 'off', 'b', 'c'];

        expect(reslot(all, (item) => item !== 'off', (item) => item, ['c', 'a', 'b'])).toEqual(['c', 'off', 'a', 'b']);
    });

    it('the drop position is how many other rows are above the pointer', () => {
        expect(dropIndex([10, 30, 50], 5)).toBe(0);
        expect(dropIndex([10, 30, 50], 35)).toBe(2);
        expect(dropIndex([10, 30, 50], 99)).toBe(3);
    });

    it('swaps the children of one parent and leaves the rest of the tree alone', () => {
        const children = childrenOf(menu.data, 'm2') ?? [];
        const next = withChildren(menu.data, 'm2', [...children].reverse());

        expect((childrenOf(next, 'm2') ?? []).map((item) => item.label)).toEqual(['Fornecedores', 'Clientes']);
        expect(next[0]).toBe(menu.data[0]);
        expect(withChildren(menu.data, ROOT, [itens])).toEqual([itens]);
        expect(childrenOf(menu.data, 'zz')).toBeNull();
    });
});

describe('the long press', () => {
    const origin = { x: 10, y: 10 };
    const pointer = (type: string, x = 10, y = 10) => window.dispatchEvent(Object.assign(new Event(type), { clientX: x, clientY: y }));

    it('fires after 500 ms and reports it on release', () => {
        vi.useFakeTimers();
        const fire = vi.fn();
        const end = vi.fn();
        startHold(origin, fire, end);

        vi.advanceTimersByTime(499);
        expect(fire).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(fire).toHaveBeenCalledTimes(1);

        pointer('pointerup');
        expect(end).toHaveBeenCalledWith(true);
    });

    it('is a normal click when released early', () => {
        vi.useFakeTimers();
        const fire = vi.fn();
        const end = vi.fn();
        startHold(origin, fire, end);

        vi.advanceTimersByTime(200);
        pointer('pointerup');
        vi.advanceTimersByTime(1000);

        expect(fire).not.toHaveBeenCalled();
        expect(end).toHaveBeenCalledWith(false);
    });

    it('is cancelled when the pointer moves more than 6px, but not by a tremor', () => {
        vi.useFakeTimers();
        const fire = vi.fn();
        const end = vi.fn();
        startHold(origin, fire, end);

        pointer('pointermove', 14, 12);
        expect(end).not.toHaveBeenCalled();
        pointer('pointermove', 10, 17);
        expect(end).toHaveBeenCalledWith(false);
        vi.advanceTimersByTime(1000);
        expect(fire).not.toHaveBeenCalled();
    });

    it('can be dropped by its owner, and ends once', () => {
        vi.useFakeTimers();
        const end = vi.fn();
        const drop = startHold(origin, vi.fn(), end);

        drop();
        drop();
        pointer('pointerup');

        expect(end).toHaveBeenCalledTimes(1);
    });
});

describe('the editor', () => {
    const answer = (body: unknown) => new Response(JSON.stringify({ data: body }), { status: 200, headers: { 'Content-Type': 'application/json' } });

    /** An editor over the fixture menu whose saves are `saves`. */
    const make = (save: (body: Record<string, unknown>) => Response | Promise<Response> = (body) => answer(body), refetch = vi.fn(async () => sourceOf(personalMenu()))) => {
        const bodies: Record<string, unknown>[] = [];
        const client = new PtahApi({
            fetch: (async (_url: RequestInfo | URL, init?: RequestInit) => {
                const body = JSON.parse(String(init?.body)) as Record<string, unknown>;
                bodies.push(body);

                return save(body);
            }) as typeof fetch,
        });
        const editor = new PersonalMenuEditor({ client, url: '/ptah/menu/personal', source: sourceOf(personalMenu()), refetch });

        return { editor, bodies, refetch };
    };

    it('applies a change at once and saves it 400 ms after the last one, once', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.toggleFavorite('m1');
        vi.advanceTimersByTime(300);
        editor.toggleFavorite('m3');
        expect(editor.getView().favorites.map((favorite) => favorite.key)).toEqual(['m1', 'm3']);

        vi.advanceTimersByTime(399);
        expect(bodies).toHaveLength(0);
        await vi.advanceTimersByTimeAsync(1);

        expect(bodies).toEqual([{ order: {}, favorites: ['l:m1', 'l:m3'], folders: {} }]);
        expect(editor.getView().message).toBe('saved');
    });

    it('moves a child among its siblings and sends the full order of its parent', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.move('m2', 'm3', 1);
        await vi.advanceTimersByTimeAsync(400);

        expect((childrenOf(editor.getView().tree, 'm2') ?? []).map((item) => item.ptah_key)).toEqual(['m4', 'm3']);
        expect(bodies[0].order).toEqual({ m2: ['m4', 'm3'] });
        expect(editor.getView().focus).toBe('m2|m3');
        expect(editor.takeFocus()).toBe('m2|m3');
        expect(editor.getView().focus).toBeNull();
    });

    it('moves top-level rows, favorites and a folder`s links among their own siblings', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.moveTo(ROOT, 'm1', 1);
        expect(editor.getView().tree.map((item) => item.ptah_key)).toEqual(['m2', 'm1']);

        editor.toggleFavorite('m1');
        editor.toggleFavorite('m3');
        editor.moveTo('@fav', 'l:m3', 0);
        expect(editor.getView().layer.favorites).toEqual(['l:m3', 'l:m1']);

        editor.addFolder('Compras');
        editor.cycleFolder('m1');
        editor.cycleFolder('m3');
        editor.moveTo('@f:p1', 'm1', 1);
        await vi.advanceTimersByTimeAsync(400);

        expect(bodies.at(-1)).toMatchObject({ order: { _root: ['m2', 'm1'] }, favorites: ['f:p1'], folders: { p1: { name: 'Compras', items: ['m3', 'm1'] } } });
    });

    it('a move that changes nothing sends nothing', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.move(ROOT, 'm1', -1);
        editor.moveTo(ROOT, 'zz', 0);
        await vi.advanceTimersByTimeAsync(1000);

        expect(bodies).toHaveLength(0);
    });

    it('a new folder is being edited until it is renamed', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.addFolder('Nova pasta');
        expect(editor.getView().editing).toBe('p1');
        editor.renameFolder('p1', ' Compras ');
        expect(editor.getView().editing).toBeNull();
        await vi.advanceTimersByTimeAsync(400);

        expect(bodies[0]).toEqual({ order: {}, favorites: ['f:p1'], folders: { p1: { name: 'Compras', items: [] } } });
    });

    it('keeps the local state when the save fails, and sends it all with the next change', async () => {
        vi.useFakeTimers();
        let fail = true;
        const { editor, bodies } = make((body) => (fail ? new Response(JSON.stringify({ message: 'x' }), { status: 500 }) : answer(body)));

        editor.toggleFavorite('m1');
        await vi.advanceTimersByTimeAsync(400);
        expect(editor.getView().message).toBe('failed');
        expect(editor.getView().favorites).toHaveLength(1);

        fail = false;
        editor.toggleFavorite('m3');
        await vi.advanceTimersByTimeAsync(400);

        expect(bodies.at(-1)?.favorites).toEqual(['l:m1', 'l:m3']);
        expect(editor.getView().message).toBe('saved');
    });

    it('takes the layer the server answers as the truth, unless a newer change is on its way', async () => {
        vi.useFakeTimers();
        const { editor } = make(() => answer({ order: [], favorites: ['l:m4'], folders: [] }));

        editor.toggleFavorite('m1');
        await vi.advanceTimersByTimeAsync(400);
        expect(editor.getView().layer.favorites).toEqual(['l:m4']);

        let release: (response: Response) => void = () => undefined;
        const slow = make(() => new Promise<Response>((resolve) => (release = resolve)));
        slow.editor.toggleFavorite('m1');
        await vi.advanceTimersByTimeAsync(400);
        slow.editor.toggleFavorite('m3');
        release(answer({ order: [], favorites: ['l:m1'], folders: [] }));
        await vi.advanceTimersByTimeAsync(0);

        expect(slow.editor.getView().layer.favorites).toEqual(['l:m1', 'l:m3']);
    });

    it('restoring sends {} at once, drops what is waiting, and shows the menu fetched again', async () => {
        vi.useFakeTimers();
        const { editor, bodies, refetch } = make();

        editor.toggleFavorite('m1');
        editor.moveTo(ROOT, 'm1', 1);
        const done = editor.restore();
        expect(editor.getView().favorites).toEqual([]);
        await done;
        await vi.advanceTimersByTimeAsync(1000);

        expect(bodies).toEqual([{}]);
        expect(refetch).toHaveBeenCalledTimes(1);
        expect(editor.getView().tree.map((item) => item.ptah_key)).toEqual(['m1', 'm2']);
        expect(editor.getView().message).toBe('saved');
    });

    it('flush saves what is waiting without waiting', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();

        editor.toggleFavorite('m1');
        editor.flush();
        await vi.advanceTimersByTimeAsync(0);

        expect(bodies).toHaveLength(1);
        await vi.advanceTimersByTimeAsync(1000);
        expect(bodies).toHaveLength(1);
    });

    it('drags a row by its grip among the rows of its own list', async () => {
        vi.useFakeTimers();
        const { editor, bodies } = make();
        const scope = document.createElement('div');
        scope.dataset.pmScope = '';
        const rows = ['m3', 'm4'].map((entry, index) => {
            const row = document.createElement('div');
            row.dataset.pmList = 'm2';
            row.dataset.pmEntry = entry;
            row.getBoundingClientRect = () => ({ top: index * 40, height: 40 }) as DOMRect;
            scope.appendChild(row);

            return row;
        });
        document.body.appendChild(scope);

        editor.startDrag(new Event('pointerdown', { cancelable: true }) as PointerEvent, rows[0]);
        expect(editor.getView().dragging).toBe('m2|m3');

        window.dispatchEvent(Object.assign(new Event('pointermove'), { clientY: 75 }));
        window.dispatchEvent(new Event('pointerup'));
        await vi.advanceTimersByTimeAsync(400);

        expect(editor.getView().dragging).toBeNull();
        expect(bodies[0].order).toEqual({ m2: ['m4', 'm3'] });
        scope.remove();
    });
});
