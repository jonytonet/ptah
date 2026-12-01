/**
 * The organize mode of the personal menu (1.65.0): drag, keyboard moves,
 * starring, folders and the debounced save. Loaded with a dynamic `import()`
 * the first time the mode starts, so the resting sidebar does not carry it.
 *
 * One editor serves React and Vue: it holds the tree and the layer, applies
 * every change at once (optimistic), saves it `SAVE_MS` after the last one,
 * and tells its listeners the new view. The pure rules are `menu-personal.ts`.
 */
import type { PtahApi } from './api';
import { visible } from './layout';
import {
    addFolder,
    childrenOf,
    cycleFolder,
    deleteFolder,
    dropIndex,
    emptyLayer,
    entryOf,
    FAVORITES,
    keyOf,
    normalizeLayer,
    renameFolder,
    reposition,
    reslot,
    resolveFavorites,
    SAVE_MS,
    starredKeys,
    toggleFavorite,
    withChildren,
} from './menu-personal';
import type { PersonalSource } from './menu-personal';
import type { MenuItem, PersonalFavorite, PersonalLayer } from './types';

export interface PersonalView {
    tree: MenuItem[];
    layer: PersonalLayer;
    favorites: PersonalFavorite[];
    /** The keys of the links starred. */
    starred: Set<string>;
    /** The folder whose name field opens focused and selected. */
    editing: string | null;
    /** The row being dragged (`list|entry`). */
    dragging: string | null;
    message: 'saved' | 'failed' | null;
    /** A row to give focus back to after a keyboard move (`list|entry`); read once with `takeFocus`. */
    focus: string | null;
}

export interface EditorOptions {
    client: PtahApi;
    /** `personal.url`. */
    url: string;
    source: PersonalSource;
    /** The menu again, after "restore default". */
    refetch: () => Promise<PersonalSource>;
    delay?: number;
}

type Listener = (view: PersonalView) => void;

export class PersonalMenuEditor {
    private tree: MenuItem[];
    private layer: PersonalLayer;
    private links: Map<string, MenuItem>;
    private editing: string | null = null;
    private dragging: string | null = null;
    private message: PersonalView['message'] = null;
    private focus: string | null = null;
    private view: PersonalView;
    private readonly listeners = new Set<Listener>();
    private timer: ReturnType<typeof setTimeout> | undefined;
    private version = 0;
    private dirty = false;
    private stopDrag: (() => void) | null = null;

    constructor(private readonly options: EditorOptions) {
        this.tree = options.source.tree;
        this.layer = options.source.layer;
        this.links = options.source.links;
        this.view = this.build();
    }

    getView(): PersonalView {
        return this.view;
    }

    subscribe(listener: Listener): () => void {
        this.listeners.add(listener);

        return () => {
            this.listeners.delete(listener);
        };
    }

    // ── What the user does ──────────────────────────────────────────────────

    toggleFavorite(key: string): void {
        this.change({ layer: toggleFavorite(this.layer, key) });
    }

    /** A folder named `name`; its name field opens focused. */
    addFolder(name: string): void {
        const added = addFolder(this.layer, name);
        if (added.id !== null) {
            this.editing = added.id;
            this.change({ layer: added.layer });
        }
    }

    renameFolder(id: string, name: string): void {
        if (this.editing === id) {
            this.editing = null;
        }
        const layer = renameFolder(this.layer, id, name);
        if (layer === this.layer) {
            this.emit();
        } else {
            this.change({ layer });
        }
    }

    deleteFolder(id: string): void {
        this.change({ layer: deleteFolder(this.layer, id) });
    }

    /** loose → folder 1 → folder 2 → … → loose. */
    cycleFolder(key: string): void {
        this.change({ layer: cycleFolder(this.layer, key) });
    }

    /** Alt+Arrow: one place up (`-1`) or down (`1`) among the siblings. */
    move(list: string, entry: string, delta: number): void {
        const from = this.idsOf(list).indexOf(entry);
        if (from >= 0) {
            this.moveTo(list, entry, from + delta, true);
        }
    }

    /** Takes a row to a position among its siblings (the same list only). */
    moveTo(list: string, entry: string, to: number, keepFocus = false): void {
        const order = reposition(this.idsOf(list), entry, to);
        if (!order) {
            return;
        }
        if (keepFocus) {
            this.focus = `${list}|${entry}`;
        }
        this.reorder(list, order);
    }

    /** Drags a row by its grip: only among the rows of its own list. */
    startDrag(event: PointerEvent, row: HTMLElement): void {
        const list = row.dataset.pmList;
        const entry = row.dataset.pmEntry;
        if (!list || !entry) {
            return;
        }
        const scope = row.closest<HTMLElement>('[data-pm-scope]') ?? document.body;
        event.preventDefault();
        this.stopDrag?.();
        this.dragging = `${list}|${entry}`;
        this.emit();

        const onMove = (move: PointerEvent): void => {
            const others = Array.from(scope.querySelectorAll<HTMLElement>('[data-pm-list]')).filter((other) => other.dataset.pmList === list && other.dataset.pmEntry !== entry);
            const middles = others.map((other) => {
                const box = other.getBoundingClientRect();

                return box.top + box.height / 2;
            });
            this.moveTo(list, entry, dropIndex(middles, move.clientY));
        };
        const stop = (): void => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', stop);
            window.removeEventListener('pointercancel', stop);
            this.stopDrag = null;
            this.dragging = null;
            this.emit();
        };
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', stop);
        window.addEventListener('pointercancel', stop);
        this.stopDrag = stop;
    }

    /** "Restore default": the layer goes (the favorites at once), the saved answer is `{}`, the menu is fetched again. */
    async restore(): Promise<void> {
        clearTimeout(this.timer);
        this.timer = undefined;
        this.dirty = false;
        this.version++;
        this.layer = emptyLayer();
        this.editing = null;
        this.emit();

        try {
            await this.options.client.savePersonalMenu(this.options.url, {});
            this.replace(await this.options.refetch());
            this.message = 'saved';
        } catch {
            this.message = 'failed';
        }
        this.emit();
    }

    /** The mode ends: what waits for its debounce is saved now. */
    flush(): void {
        if (this.timer !== undefined) {
            clearTimeout(this.timer);
            void this.save();
        }
    }

    /** The row to refocus after a keyboard move, once. */
    takeFocus(): string | null {
        const focus = this.focus;
        this.focus = null;
        this.view = { ...this.view, focus: null };

        return focus;
    }

    dispose(): void {
        this.flush();
        this.stopDrag?.();
        this.listeners.clear();
    }

    // ── Inside ──────────────────────────────────────────────────────────────

    private replace(source: PersonalSource): void {
        this.tree = source.tree;
        this.layer = source.layer;
        this.links = source.links;
    }

    /** The ids of the rows shown in a list, in order. */
    private idsOf(list: string): string[] {
        if (list === FAVORITES) {
            return resolveFavorites(this.layer, this.links).map(entryOf);
        }
        if (list.startsWith('@f:')) {
            return (this.layer.folders[list.slice(3)]?.items ?? []).filter((key) => this.links.has(key));
        }

        return visible(childrenOf(this.tree, list) ?? []).map(keyOf);
    }

    /** Puts a list in a new order; a tree list also records the full order of its parent. */
    private reorder(list: string, order: string[]): void {
        const shown = new Set(order);

        if (list === FAVORITES) {
            const layer = { ...this.layer, favorites: reslot(this.layer.favorites, (entry) => shown.has(entry), (entry) => entry, order) };
            this.change({ layer });
        } else if (list.startsWith('@f:')) {
            const id = list.slice(3);
            const folder = this.layer.folders[id];
            const items = reslot(folder.items, (key) => shown.has(key), (key) => key, order);
            this.change({ layer: { ...this.layer, folders: { ...this.layer.folders, [id]: { ...folder, items } } } });
        } else {
            const children = reslot(childrenOf(this.tree, list) ?? [], (item) => shown.has(keyOf(item)), keyOf, order);
            const layer = { ...this.layer, order: { ...this.layer.order, [list]: children.map(keyOf) } };
            this.change({ tree: withChildren(this.tree, list, children), layer });
        }
    }

    private change(next: { tree?: MenuItem[]; layer: PersonalLayer }): void {
        if (next.tree) {
            this.tree = next.tree;
        }
        this.layer = next.layer;
        this.version++;
        this.dirty = true;
        this.message = null;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => void this.save(), this.options.delay ?? SAVE_MS);
        this.emit();
    }

    private async save(): Promise<void> {
        this.timer = undefined;
        if (!this.dirty) {
            return;
        }
        this.dirty = false;
        const sent = this.version;

        try {
            const saved = normalizeLayer(await this.options.client.savePersonalMenu(this.options.url, this.layer));
            // A change made meanwhile has its own save coming: the truth is the last one's.
            if (sent === this.version) {
                this.layer = saved;
                this.message = 'saved';
            }
        } catch {
            // The local state stays; the next change sends it all again.
            this.message = 'failed';
        }
        this.emit();
    }

    private build(): PersonalView {
        return {
            tree: this.tree,
            layer: this.layer,
            favorites: resolveFavorites(this.layer, this.links),
            starred: starredKeys(this.layer),
            editing: this.editing,
            dragging: this.dragging,
            message: this.message,
            focus: this.focus,
        };
    }

    private emit(): void {
        this.view = this.build();
        this.listeners.forEach((listener) => listener(this.view));
    }
}
