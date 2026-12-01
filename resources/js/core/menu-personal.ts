/**
 * The personal menu (1.65.0), without a framework: each signed-in user orders
 * their own sidebar, as a layer over the menu everyone shares. Everything here
 * is a pure function over the layer (what `PUT personal.url` saves) and the
 * tree (what `GET /menu` answers, already in the user's order) — the React and
 * the Vue sidebars only draw. The organize mode itself (drag, keys, save) is
 * `menu-personal-editor.ts`, loaded when the mode starts.
 */
import { fillWords } from './crud/screen';
import type { MenuItem, PersonalFavorite, PersonalLayer, PersonalMenuInfo } from './types';

export { fillWords };

/** The parent key of the top level. */
export const ROOT = '_root';
/** The list of the favorites root; a folder's list is `folderList(id)`. A tree list is its parent's key. */
export const FAVORITES = '@fav';
export const folderList = (id: string): string => `@f:${id}`;

/** A row held this long enters the organize mode. */
export const HOLD_MS = 500;
/** …unless the pointer moves more than this (px) meanwhile. */
export const HOLD_SLOP = 6;
/** A change is saved this long after the last one. */
export const SAVE_MS = 400;
/** The server keeps at most this many folders, and cuts a name at this length. */
export const MAX_FOLDERS = 12;
export const MAX_FOLDER_NAME = 40;

// ── The layer ───────────────────────────────────────────────────────────────

export function emptyLayer(): PersonalLayer {
    return { order: {}, favorites: [], folders: {} };
}

export function isEmptyLayer(layer: PersonalLayer): boolean {
    return Object.keys(layer.order).length === 0 && layer.favorites.length === 0 && Object.keys(layer.folders).length === 0;
}

function cloneLayer(layer: PersonalLayer): PersonalLayer {
    return {
        order: Object.fromEntries(Object.entries(layer.order).map(([parent, keys]) => [parent, [...keys]])),
        favorites: [...layer.favorites],
        folders: Object.fromEntries(Object.entries(layer.folders).map(([id, folder]) => [id, { name: folder.name, items: [...folder.items] }])),
    };
}

const isRecord = (value: unknown): value is Record<string, unknown> => value !== null && typeof value === 'object' && !Array.isArray(value);
const strings = (value: unknown): string[] => (Array.isArray(value) ? value.filter((item): item is string => typeof item === 'string') : []);

/** What the server answers, in the layer's shape (PHP sends an empty map as `[]`). */
export function normalizeLayer(raw: unknown): PersonalLayer {
    const value = isRecord(raw) ? raw : {};
    const layer = emptyLayer();

    if (isRecord(value.order)) {
        for (const [parent, keys] of Object.entries(value.order)) {
            layer.order[parent] = strings(keys);
        }
    }
    layer.favorites = strings(value.favorites);
    if (isRecord(value.folders)) {
        for (const [id, folder] of Object.entries(value.folders)) {
            if (isRecord(folder)) {
                layer.folders[id] = { name: typeof folder.name === 'string' ? folder.name : '', items: strings(folder.items) };
            }
        }
    }

    return layer;
}

/** The layer the favorites the server resolved came from (when it did not send the layer itself). */
export function layerFromFavorites(favorites: PersonalFavorite[]): PersonalLayer {
    const layer = emptyLayer();

    for (const favorite of favorites) {
        if (favorite.type === 'link') {
            layer.favorites.push(`l:${favorite.key}`);
        } else {
            layer.favorites.push(`f:${favorite.key}`);
            layer.folders[favorite.key] = { name: favorite.name, items: favorite.items.map(keyOf).filter(Boolean) };
        }
    }

    return layer;
}

// ── The tree ────────────────────────────────────────────────────────────────

export const keyOf = (item: MenuItem): string => item.ptah_key ?? '';

/** Every link of the menu (a node with a url and no children) by key, switched-off ones left out: what a favorite can point at. */
export function linksOf(tree: MenuItem[], into: Map<string, MenuItem> = new Map()): Map<string, MenuItem> {
    for (const item of tree) {
        if (item.is_active === false || item.is_active === 0) {
            continue;
        }
        if ((item.children ?? []).length > 0) {
            linksOf(item.children ?? [], into);
        } else if (keyOf(item) !== '' && item.url && item.url !== '#') {
            into.set(keyOf(item), item);
        }
    }

    return into;
}

/** The children of a parent (`ROOT` is the tree itself); null when there is no such parent. */
export function childrenOf(tree: MenuItem[], parent: string): MenuItem[] | null {
    if (parent === ROOT) {
        return tree;
    }
    for (const item of tree) {
        const found = keyOf(item) === parent ? (item.children ?? []) : childrenOf(item.children ?? [], parent);
        if (found) {
            return found;
        }
    }

    return null;
}

/** The tree with one parent's children replaced (nothing else is copied). */
export function withChildren(tree: MenuItem[], parent: string, children: MenuItem[]): MenuItem[] {
    if (parent === ROOT) {
        return children;
    }

    return tree.map((item) => {
        if (keyOf(item) === parent) {
            return { ...item, children };
        }
        const inside = item.children ?? [];

        return inside.length > 0 ? { ...item, children: withChildren(inside, parent, children) } : item;
    });
}

// ── Where the user's menu comes from ────────────────────────────────────────

export interface PersonalSource {
    tree: MenuItem[];
    layer: PersonalLayer;
    /** Where a favorite can point: the links of the tree, and the nodes the server resolved. */
    links: Map<string, MenuItem>;
}

/** The tree, the layer and the links out of the answer of `GET /menu`. */
export function sourceOf(shell: { data: MenuItem[]; personal?: PersonalMenuInfo }): PersonalSource {
    const info = shell.personal;
    const links = linksOf(shell.data);

    for (const favorite of info?.favorites ?? []) {
        for (const node of favorite.type === 'link' ? [favorite.node] : favorite.items) {
            if (!links.has(keyOf(node)) && keyOf(node) !== '') {
                links.set(keyOf(node), node);
            }
        }
    }

    return { tree: shell.data, layer: info?.layer ? normalizeLayer(info.layer) : layerFromFavorites(info?.favorites ?? []), links };
}

/** The favorites of a layer as the sidebar draws them (what no longer exists is left out). */
export function resolveFavorites(layer: PersonalLayer, links: Map<string, MenuItem>): PersonalFavorite[] {
    const out: PersonalFavorite[] = [];

    for (const entry of layer.favorites) {
        if (entry.startsWith('l:')) {
            const node = links.get(entry.slice(2));
            if (node) {
                out.push({ type: 'link', key: entry.slice(2), node });
            }
        } else {
            const id = entry.slice(2);
            const folder = layer.folders[id];
            if (folder) {
                out.push({ type: 'folder', key: id, name: folder.name, items: folder.items.map((key) => links.get(key)).filter((node): node is MenuItem => Boolean(node)) });
            }
        }
    }

    return out;
}

/** The layer's entry of a resolved favorite. */
export const entryOf = (favorite: PersonalFavorite): string => `${favorite.type === 'link' ? 'l' : 'f'}:${favorite.key}`;

/** The keys of the links starred: loose in the favorites or inside a folder. */
export function starredKeys(layer: PersonalLayer): Set<string> {
    const keys = new Set<string>();
    for (const entry of layer.favorites) {
        if (entry.startsWith('l:')) {
            keys.add(entry.slice(2));
        }
    }
    for (const folder of Object.values(layer.folders)) {
        folder.items.forEach((key) => keys.add(key));
    }

    return keys;
}

// ── Starring, folders ───────────────────────────────────────────────────────

/** Starring adds the link to the end of the favorites; un-starring takes it off the favorites and out of any folder. */
export function toggleFavorite(layer: PersonalLayer, key: string): PersonalLayer {
    const next = cloneLayer(layer);

    if (starredKeys(layer).has(key)) {
        next.favorites = next.favorites.filter((entry) => entry !== `l:${key}`);
        for (const folder of Object.values(next.folders)) {
            folder.items = folder.items.filter((item) => item !== key);
        }
    } else {
        next.favorites.push(`l:${key}`);
    }

    return next;
}

/** A new folder at the end of the favorites; `id` is null when there are too many already. */
export function addFolder(layer: PersonalLayer, name: string): { layer: PersonalLayer; id: string | null } {
    if (Object.keys(layer.folders).length >= MAX_FOLDERS) {
        return { layer, id: null };
    }
    const next = cloneLayer(layer);
    let number = 1;
    while (`p${number}` in next.folders) {
        number++;
    }
    const id = `p${number}`;
    next.folders[id] = { name: cutName(name) || name, items: [] };
    next.favorites.push(`f:${id}`);

    return { layer: next, id };
}

const cutName = (name: string): string => Array.from(name.trim()).slice(0, MAX_FOLDER_NAME).join('');

/** A blank name keeps the one the folder had. */
export function renameFolder(layer: PersonalLayer, id: string, name: string): PersonalLayer {
    const folder = layer.folders[id];
    const cut = cutName(name);
    if (!folder || cut === '' || cut === folder.name) {
        return layer;
    }
    const next = cloneLayer(layer);
    next.folders[id].name = cut;

    return next;
}

/** Its links go back loose into the favorites, at the folder's place. */
export function deleteFolder(layer: PersonalLayer, id: string): PersonalLayer {
    const folder = layer.folders[id];
    if (!folder) {
        return layer;
    }
    const next = cloneLayer(layer);
    const at = next.favorites.indexOf(`f:${id}`);
    const back = folder.items.map((key) => `l:${key}`);
    if (at < 0) {
        next.favorites.push(...back);
    } else {
        next.favorites.splice(at, 1, ...back);
    }
    delete next.folders[id];

    return next;
}

/** A favorite link's folder button: loose → folder 1 → folder 2 → … → loose. */
export function cycleFolder(layer: PersonalLayer, key: string): PersonalLayer {
    const ids = layer.favorites.filter((entry) => entry.startsWith('f:') && layer.folders[entry.slice(2)]).map((entry) => entry.slice(2));
    if (ids.length === 0 || !starredKeys(layer).has(key)) {
        return layer;
    }
    const next = cloneLayer(layer);
    const current = ids.find((id) => next.folders[id].items.includes(key)) ?? null;

    if (current) {
        next.folders[current].items = next.folders[current].items.filter((item) => item !== key);
    } else {
        next.favorites = next.favorites.filter((entry) => entry !== `l:${key}`);
    }
    const target = current === null ? ids[0] : (ids[ids.indexOf(current) + 1] ?? null);
    if (target) {
        next.folders[target].items.push(key);
    } else {
        next.favorites.push(`l:${key}`);
    }

    return next;
}

// ── Moving among siblings ───────────────────────────────────────────────────

/** `ids` with `id` taken to position `to` (among the others); null when it is already there or unknown. */
export function reposition(ids: string[], id: string, to: number): string[] | null {
    const from = ids.indexOf(id);
    const target = Math.max(0, Math.min(to, ids.length - 1));
    if (from < 0 || from === target) {
        return null;
    }
    const next = ids.filter((item) => item !== id);
    next.splice(target, 0, id);

    return next;
}

/**
 * `all` with the items that are shown reordered to `order`, each into a slot a
 * shown item held: what is not shown (switched off, gone) stays where it was.
 */
export function reslot<T>(all: T[], isShown: (item: T) => boolean, idOf: (item: T) => string, order: string[]): T[] {
    const byId = new Map(all.filter(isShown).map((item) => [idOf(item), item]));
    const queue = order.map((id) => byId.get(id)).filter((item): item is T => item !== undefined);

    return all.map((item) => (isShown(item) ? (queue.shift() as T) : item));
}

/** The position a dragged row takes: how many of the other rows have their middle above the pointer. */
export function dropIndex(middles: number[], y: number): number {
    return middles.filter((middle) => middle < y).length;
}

// ── The long press ──────────────────────────────────────────────────────────

/**
 * Starts the hold of a press: `onFire` runs when it lasts `ms`; `onEnd(fired)`
 * runs once when the pointer is released, is cancelled, or moves more than
 * `slop` px (then `fired` is false and the press is a normal click). Returns
 * a function that drops the hold.
 */
export function startHold(origin: { x: number; y: number }, onFire: () => void, onEnd: (fired: boolean) => void, ms = HOLD_MS, slop = HOLD_SLOP): () => void {
    let fired = false;
    let over = false;
    const finish = (): void => {
        if (over) {
            return;
        }
        over = true;
        clearTimeout(timer);
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        onEnd(fired);
    };
    const onMove = (event: PointerEvent): void => {
        if (Math.hypot(event.clientX - origin.x, event.clientY - origin.y) > slop) {
            finish();
        }
    };
    const onUp = (): void => finish();
    const timer = setTimeout(() => {
        fired = true;
        onFire();
    }, ms);

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);

    return finish;
}
