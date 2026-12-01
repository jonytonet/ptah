import { computed, nextTick, onBeforeUnmount, ref, shallowRef, toRaw, watch } from 'vue';
import type { Ref } from 'vue';
import type { PtahApi } from '../core/api';
import type { Words } from '../core/i18n';
import { emptyLayer, resolveFavorites, sourceOf, starredKeys, startHold } from '../core/menu-personal';
import type { PersonalMenuEditor, PersonalView } from '../core/menu-personal-editor';
import type { Shell } from '../core/types';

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
    press: (event: PointerEvent, id: string) => void;
}

/**
 * The personal menu of a sidebar: the tree and favorites to draw, the
 * organize mode (a long press, or the footer button) and the editor, which is
 * loaded the first time the mode starts.
 */
export function usePersonalMenu(shell: Ref<Shell | null>, client: PtahApi, setShell: (shell: Shell) => void, t: Ref<Words>, iconOnly: Ref<boolean>) {
    const url = computed(() => (shell.value?.personal?.enabled ? shell.value.personal.url : null));
    const enabled = computed(() => Boolean(url.value));
    const source = computed(() => (shell.value ? sourceOf(toRaw(shell.value)) : null));
    const organizing = ref(false);
    const view = shallowRef<PersonalView | null>(null);
    const pressing = ref<string | null>(null);
    let editor: PersonalMenuEditor | null = null;
    let loading: Promise<PersonalMenuEditor | null> | null = null;

    const load = (): Promise<PersonalMenuEditor | null> => {
        loading ??= import('../core/menu-personal-editor')
            .then(({ PersonalMenuEditor: Editor }) => {
                const created = new Editor({
                    client,
                    url: url.value ?? '',
                    source: source.value ?? { tree: [], layer: emptyLayer(), links: new Map() },
                    refetch: async () => {
                        const next = await client.shell();
                        setShell(next);

                        return sourceOf(next);
                    },
                });
                created.subscribe((next) => {
                    view.value = next;
                });
                editor = created;
                view.value = created.getView();

                return created;
            })
            .catch(() => {
                loading = null;
                organizing.value = false;

                return null;
            });

        return loading;
    };

    const act = (run: (editor: PersonalMenuEditor) => void): void => {
        if (editor) {
            run(editor);
        } else {
            void load().then((loaded) => loaded && run(loaded));
        }
    };

    const begin = (): void => {
        if (enabled.value && !iconOnly.value) {
            organizing.value = true;
            void load();
        }
    };

    const finish = (): void => {
        organizing.value = false;
        editor?.flush();
    };

    const press = (event: PointerEvent, id: string): void => {
        if (event.button !== 0) {
            return;
        }
        pressing.value = id;
        startHold({ x: event.clientX, y: event.clientY }, begin, () => {
            pressing.value = null;
        });
    };

    // Esc ends the mode (a folder's name field takes it for itself).
    const onKey = (event: KeyboardEvent): void => {
        if (event.key === 'Escape' && !(event.target as Element | null)?.classList?.contains('pc-mp-name')) {
            finish();
        }
    };
    watch(organizing, (on) => {
        if (on) {
            document.addEventListener('keydown', onKey);
        } else {
            document.removeEventListener('keydown', onKey);
        }
    });

    // A keyboard move takes the row to another place in the DOM: give it back its focus.
    watch(view, async (next) => {
        if (next?.focus && editor) {
            await nextTick();
            const id = editor.takeFocus();
            const row = Array.from(document.querySelectorAll<HTMLElement>('[data-pm-id]')).find((element) => element.dataset.pmId === id);
            row?.querySelector<HTMLElement>('.pl-item')?.focus();
        }
    });

    onBeforeUnmount(() => {
        document.removeEventListener('keydown', onKey);
        editor?.dispose();
    });

    const favorites = computed(() => view.value?.favorites ?? (source.value ? resolveFavorites(source.value.layer, source.value.links) : []));
    const tree = computed(() => view.value?.tree ?? shell.value?.data ?? []);
    const starred = computed(() => view.value?.starred ?? (source.value ? starredKeys(source.value.layer) : new Set<string>()));

    const ctx = computed<PersonalCtx | undefined>(() =>
        enabled.value
            ? {
                  organizing: organizing.value,
                  canHold: !organizing.value && !iconOnly.value,
                  t: t.value,
                  starred: starred.value,
                  hasFolders: favorites.value.some((favorite) => favorite.type === 'folder'),
                  pressing: pressing.value,
                  dragging: view.value?.dragging ?? null,
                  editing: view.value?.editing ?? null,
                  act,
                  press,
              }
            : undefined,
    );

    return {
        enabled,
        organizing,
        tree,
        favorites,
        message: computed(() => view.value?.message ?? null),
        ctx,
        begin,
        finish,
        restore: () => act((loaded) => void loaded.restore()),
    };
}
