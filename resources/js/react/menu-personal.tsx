import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import type { KeyboardEvent, PointerEvent as ReactPointerEvent, ReactNode } from 'react';
import type { PtahApi } from '../core/api';
import type { Words } from '../core/i18n';
import { fillWords, resolveFavorites, sourceOf, starredKeys, startHold } from '../core/menu-personal';
import type { PersonalMenuEditor, PersonalView } from '../core/menu-personal-editor';
import type { MenuItem, PersonalFavorite, Shell } from '../core/types';
import { Icon } from './icons';

/** What the rows of the sidebar need to draw and run the personal menu. */
export interface PersonalCtx {
    organizing: boolean;
    /** A long press on a row enters the organize mode. */
    canHold: boolean;
    t: Words;
    starred: ReadonlySet<string>;
    hasFolders: boolean;
    /** The row being held (`list|entry`): a bar fills under it. */
    pressing: string | null;
    dragging: string | null;
    /** The folder whose name field opens focused. */
    editing: string | null;
    /** Runs a change on the editor, loaded by then or as soon as it is. */
    act: (run: (editor: PersonalMenuEditor) => void) => void;
    press: (event: ReactPointerEvent, id: string) => void;
}

export interface PersonalMenu {
    enabled: boolean;
    organizing: boolean;
    /** The menu in the user's order (as they edit it, while organizing). */
    tree: MenuItem[];
    favorites: PersonalFavorite[];
    message: PersonalView['message'];
    ctx: PersonalCtx | undefined;
    begin: () => void;
    finish: () => void;
    restore: () => void;
}

/**
 * The personal menu of a sidebar: the tree and favorites to draw, the
 * organize mode (a long press, or the footer button) and the editor, which is
 * loaded the first time the mode starts.
 */
export function usePersonalMenu(shell: Shell, client: PtahApi, setShell: (shell: Shell) => void, t: Words, iconOnly: boolean): PersonalMenu {
    const url = shell.personal?.enabled ? shell.personal.url : null;
    const enabled = Boolean(url);
    const source = useMemo(() => sourceOf(shell), [shell]);
    const [organizing, setOrganizing] = useState(false);
    const [view, setView] = useState<PersonalView | null>(null);
    const [pressing, setPressing] = useState<string | null>(null);
    const editor = useRef<PersonalMenuEditor | null>(null);
    const loading = useRef<Promise<PersonalMenuEditor | null> | null>(null);
    const latest = useRef({ source, url, client, setShell, enabled, iconOnly });
    latest.current = { source, url, client, setShell, enabled, iconOnly };

    const load = useCallback((): Promise<PersonalMenuEditor | null> => {
        loading.current ??= import('../core/menu-personal-editor')
            .then(({ PersonalMenuEditor: Editor }) => {
                const now = latest.current;
                const created = new Editor({
                    client: now.client,
                    url: now.url ?? '',
                    source: now.source,
                    refetch: async () => {
                        const next = await now.client.shell();
                        now.setShell(next);

                        return sourceOf(next);
                    },
                });
                created.subscribe(setView);
                editor.current = created;
                setView(created.getView());

                return created;
            })
            .catch(() => {
                loading.current = null;
                setOrganizing(false);

                return null;
            });

        return loading.current;
    }, []);

    const act = useCallback(
        (run: (editor: PersonalMenuEditor) => void) => {
            if (editor.current) {
                run(editor.current);
            } else {
                void load().then((loaded) => loaded && run(loaded));
            }
        },
        [load],
    );

    const begin = useCallback(() => {
        if (latest.current.enabled && !latest.current.iconOnly) {
            setOrganizing(true);
            void load();
        }
    }, [load]);

    const finish = useCallback(() => {
        setOrganizing(false);
        editor.current?.flush();
    }, []);

    const press = useCallback(
        (event: ReactPointerEvent, id: string) => {
            if (event.button !== 0) {
                return;
            }
            setPressing(id);
            startHold({ x: event.clientX, y: event.clientY }, begin, () => setPressing(null));
        },
        [begin],
    );

    // Esc ends the mode (a folder's name field takes it for itself).
    useEffect(() => {
        if (!organizing) {
            return;
        }
        const onKey = (event: globalThis.KeyboardEvent) => {
            if (event.key === 'Escape' && !(event.target as Element | null)?.classList?.contains('pc-mp-name')) {
                finish();
            }
        };
        document.addEventListener('keydown', onKey);

        return () => document.removeEventListener('keydown', onKey);
    }, [organizing, finish]);

    // A keyboard move takes the row to another place in the DOM: give it back its focus.
    useEffect(() => {
        if (view?.focus && editor.current) {
            const id = editor.current.takeFocus();
            const row = Array.from(document.querySelectorAll<HTMLElement>('[data-pm-id]')).find((element) => element.dataset.pmId === id);
            row?.querySelector<HTMLElement>('.pl-item')?.focus();
        }
    }, [view]);

    useEffect(
        () => () => {
            editor.current?.dispose();
        },
        [],
    );

    const favorites = useMemo(() => view?.favorites ?? resolveFavorites(source.layer, source.links), [view, source]);
    const starred = useMemo(() => view?.starred ?? starredKeys(source.layer), [view, source]);
    const hasFolders = favorites.some((favorite) => favorite.type === 'folder');

    const ctx = useMemo<PersonalCtx | undefined>(
        () =>
            enabled
                ? { organizing, canHold: !organizing && !iconOnly, t, starred, hasFolders, pressing, dragging: view?.dragging ?? null, editing: view?.editing ?? null, act, press }
                : undefined,
        [enabled, organizing, iconOnly, t, starred, hasFolders, pressing, view, act, press],
    );

    return {
        enabled,
        organizing,
        tree: view?.tree ?? shell.data,
        favorites,
        message: view?.message ?? null,
        ctx,
        begin,
        finish,
        restore: () => act((loaded) => void loaded.restore()),
    };
}

// ── What a row draws while organizing ───────────────────────────────────────

/** The top of the sidebar while organizing: what this is, "restore default", "done", and how the last save went. */
export function OrganizeBar({ menu, t }: { menu: PersonalMenu; t: Words }) {
    return (
        <div className="pc-mp-bar">
            <div role="status" className="pc-mp-bar-head">
                <span className="pc-mp-bar-title">{t.personalOrganizing}</span>
                <span className="pc-mp-bar-actions">
                    <button type="button" className="pc-mp-bar-btn" onClick={menu.restore}>
                        {t.personalRestore}
                    </button>
                    <button type="button" className="pc-mp-bar-btn pc-mp-bar-btn--done" onClick={menu.finish}>
                        {t.personalDone}
                    </button>
                </span>
            </div>
            <p className="pc-mp-hint">{t.personalHint}</p>
            {menu.message === 'failed' && (
                <p className="pc-mp-msg pc-mp-msg--failed" role="alert">
                    {t.personalFailed}
                </p>
            )}
            {menu.message === 'saved' && (
                <p className="pc-mp-msg" role="status">
                    {t.personalSaved}
                </p>
            )}
        </div>
    );
}

/** A row in organize mode: the grip, the row itself, and its buttons. Alt+Up/Down moves it among its siblings. */
export function OrganizeRow({ ctx, list, entry, label, after, children }: { ctx: PersonalCtx; list: string; entry: string; label: string; after?: ReactNode; children: ReactNode }) {
    const id = `${list}|${entry}`;
    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
            event.preventDefault();
            ctx.act((editor) => editor.move(list, entry, event.key === 'ArrowUp' ? -1 : 1));
        }
    };

    return (
        <div className={`pc-mp-row${ctx.dragging === id ? ' pc-mp-row--drag' : ''}`} data-pm-id={id} data-pm-list={list} data-pm-entry={entry} onKeyDown={onKeyDown}>
            {/* Out of the tab order: the keyboard moves the row itself (Alt + arrows). */}
            <button
                type="button"
                tabIndex={-1}
                className="pc-mp-btn pc-mp-grip"
                aria-label={fillWords(ctx.t.personalDrag, { label })}
                onPointerDown={(event) => {
                    const row = event.currentTarget.closest<HTMLElement>('[data-pm-list]');
                    const native = event.nativeEvent;
                    if (row) {
                        ctx.act((editor) => editor.startDrag(native, row));
                    }
                }}
            >
                <Icon name="grip" size={16} />
            </button>
            {children}
            {after}
        </div>
    );
}

/** The star of a link, and (on a favorite, when there are folders) the button that cycles its folder. */
export function LinkTools({ ctx, linkKey, label, favorite }: { ctx: PersonalCtx; linkKey: string; label: string; favorite: boolean }) {
    const starred = ctx.starred.has(linkKey);

    return (
        <>
            <button
                type="button"
                className={`pc-mp-btn pc-mp-star${starred ? ' is-on' : ''}`}
                aria-pressed={starred}
                aria-label={fillWords(starred ? ctx.t.personalUnpin : ctx.t.personalPin, { label })}
                onClick={() => ctx.act((editor) => editor.toggleFavorite(linkKey))}
            >
                <Icon name="star" size={16} />
            </button>
            {favorite && ctx.hasFolders && (
                <button type="button" className="pc-mp-btn" aria-label={fillWords(ctx.t.personalMoveFolder, { label })} onClick={() => ctx.act((editor) => editor.cycleFolder(linkKey))}>
                    <Icon name="folder" size={16} />
                </button>
            )}
        </>
    );
}

/** A folder's delete button (its links go back loose). */
export function DeleteFolder({ ctx, id, name }: { ctx: PersonalCtx; id: string; name: string }) {
    return (
        <button type="button" className="pc-mp-btn" aria-label={fillWords(ctx.t.personalDeleteFolder, { name })} onClick={() => ctx.act((editor) => editor.deleteFolder(id))}>
            <Icon name="x" size={16} />
        </button>
    );
}

/** A folder's name: Enter or leaving the field commits it. A new folder opens with it focused and selected. */
export function FolderName({ ctx, id, name }: { ctx: PersonalCtx; id: string; name: string }) {
    const field = useRef<HTMLInputElement>(null);
    const editing = ctx.editing === id;

    useEffect(() => {
        if (editing) {
            field.current?.focus();
            field.current?.select();
        }
    }, [editing]);

    return (
        <input
            ref={field}
            key={name}
            type="text"
            className="pc-mp-name"
            aria-label={ctx.t.personalFolderName}
            defaultValue={name}
            maxLength={40}
            onBlur={(event) => {
                const value = event.target.value;
                if (value.trim() === '') {
                    event.target.value = name;
                }
                ctx.act((editor) => editor.renameFolder(id, value));
            }}
            onKeyDown={(event) => {
                if (event.key === 'Enter' || event.key === 'Escape') {
                    event.preventDefault();
                    event.currentTarget.blur();
                }
            }}
        />
    );
}
