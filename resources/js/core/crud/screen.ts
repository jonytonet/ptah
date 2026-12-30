/**
 * The BaseCrud screen itself — toolbar, table, row buttons, pagination, bulk
 * bar, shortcuts — as base-crud.blade.php and its partials draw it. Framework-
 * free: the words (the lang file's, `ptah::ui.*`) and the measuring of the
 * toolbar labels; the markup is in react/PtahCrud.tsx and vue/PtahCrud.vue.
 */

import { hasChartFilters } from './charts';
import type { ListState, Permissions, Row, RowAction } from '../types';

const en = {
    newButton: 'New', // btn_new
    searchPlaceholder: 'Search...', // search_placeholder
    filters: 'Filters', // btn_filters
    trash: 'Trash', // btn_trash
    back: 'Back', // btn_back
    viewTrash: 'View deleted', // btn_view_trash
    viewActive: 'View active', // btn_view_active
    export: 'Export', // btn_export
    print: 'Print', // btn_print
    exportAsync: 'Export in background', // btn_export_async
    exportLimit: 'Limit', // export_limit_badge
    columns: 'Columns', // btn_columns
    more: 'More actions', // toolbar_more
    moreHide: 'Fewer actions', // toolbar_more_hide
    tabAll: 'All', // tab_all
    tabsLabel: 'Views of the list', // tabs_label
    charts: 'Charts', // charts
    chartsNumbers: 'See numbers', // charts_numbers
    chartsBars: 'See charts', // charts_bars
    chartsEmpty: 'No records', // charts_empty
    chartsClear: 'Remove the filter :label', // charts_clear
    refresh: 'Refresh', // btn_refresh
    clearFilters: 'Clear filters', // btn_clear_filters
    perPageLabel: 'Rows per page', // per_page_label
    perPageSuffix: '/ page', // per_page_suffix
    edit: 'Edit', // btn_edit_title
    duplicate: 'Duplicate record', // btn_duplicate_title
    delete: 'Delete', // btn_delete_title
    restore: 'Restore', // btn_restore_title
    actions: 'Actions', // col_actions
    action: 'Action', // col_default_action
    selectAll: 'Select all rows', // bulk_select_all
    selectRow: 'Select row :id', // bulk_select_row
    sortBy: 'Sort by :column', // sort_by_column
    dragColumn: 'Drag to reorder', // col_drag_title
    emptyTitle: 'No records found', // empty_title
    emptySubtitle: 'Adjust filters or add a new item', // empty_subtitle
    emptyFilteredTitle: 'No results found', // empty_filtered_title
    emptyFilteredSubtitle: 'Try adjusting or clearing your active filters', // empty_filtered_subtitle
    pagination: 'Showing :first–:last of :total records', // pagination
    goTo: 'Go to:', // pagination_goto
    previous: '← Previous', // pagination_previous
    next: 'Next →', // pagination_next
    previousPage: 'Previous page', // pagination_previous_page
    nextPage: 'Next page', // pagination_next_page
    currentPage: 'Current page', // pagination_current_page
    pageOf: 'Page :current of :last', // pagination_page_of
    paginationNav: 'Pagination', // pagination_nav_label
    nSelected: ':n selected', // bulk_n_selected
    bulkDelete: 'Delete selected', // bulk_delete_btn
    bulkForceDelete: 'Empty trash', // bulk_force_delete_btn
    bulkRestore: 'Restore selected', // bulk_restore_btn
    bulkCancel: 'Cancel selection', // bulk_cancel
    compare: 'Compare', // compare
    compareTitle: 'Compare records', // compare_title
    compareChoose: 'Select :min to :max records of the list to compare.', // compare_choose
    compareSearch: 'Search a field', // compare_search
    compareOnlyDiff: 'Only differences', // compare_only_diff
    compareField: 'Field', // compare_field
    compareNone: 'No field to show.', // compare_none
    compareDiffers: 'Different', // compare_differs
    bulkDeleteConfirm: 'Delete :n selected record(s)? This action cannot be undone.', // bulk_delete_confirm
    bulkDeleteConfirmUndoable: 'Delete :n selected record(s)? They go to the deleted list and can be restored from “View deleted”.', // bulk_delete_confirm_undoable
    bulkForceConfirm: 'Permanently remove :n record(s)? This action is irreversible.', // bulk_force_delete_confirm
    bulkIrreversible: 'This action cannot be undone.', // bulk_force_irreversible
    bulkActionConfirm: 'Apply to the :n selected record(s)?', // bulk_action_confirm
    cancel: 'Cancel', // btn_cancel
    deleteButton: 'Delete', // btn_delete
    confirm: 'Confirm',
    close: 'Close', // modal_close
    subtotal: 'Subtotal (:n records)', // break_subtotal
    sum: 'Sum', // export_sum
    avg: 'Average', // export_avg
    count: 'Count', // export_count
    min: 'Minimum', // export_min
    max: 'Maximum', // export_max
    shortcutsTitle: 'Keyboard shortcuts', // shortcuts_title
    shortcutsSearch: 'Focus search', // shortcuts_search
    shortcutsNew: 'New record', // shortcuts_new
    shortcutsFilters: 'Toggle the filter panel', // shortcuts_filters
    shortcutsView: 'Switch table / cards', // shortcuts_view_mode
    shortcutsRefresh: 'Reload the listing', // shortcuts_refresh
    shortcutsRowActions: 'Show / hide the row actions', // shortcuts_row_actions
    rowActions: 'Row actions', // row_actions
    rowActionsHide: 'Hide the row actions', // row_actions_hide
    rowActionsShow: 'Show the row actions', // row_actions_show
    rowActionsMore: 'More actions', // row_actions_more
    shortcutsSidebar: 'Collapse / expand the menu', // shortcuts_sidebar
    shortcutsHelp: 'Show this list', // shortcuts_help
};

export type ScreenWords = typeof en;

const ptBR: ScreenWords = {
    newButton: 'Novo',
    searchPlaceholder: 'Buscar...',
    filters: 'Filtros',
    trash: 'Lixeira',
    back: 'Voltar',
    viewTrash: 'Ver excluídos',
    viewActive: 'Ver ativos',
    export: 'Exportar',
    print: 'Imprimir',
    exportAsync: 'Exportar em segundo plano',
    exportLimit: 'Limite',
    columns: 'Colunas',
    more: 'Mais ações',
    moreHide: 'Menos ações',
    tabAll: 'Todos',
    tabsLabel: 'Visões da lista',
    charts: 'Gráficos',
    chartsNumbers: 'Ver números',
    chartsBars: 'Ver gráficos',
    chartsEmpty: 'Nenhum registro',
    chartsClear: 'Tirar o filtro :label',
    refresh: 'Atualizar',
    clearFilters: 'Limpar filtros',
    perPageLabel: 'Linhas por página',
    perPageSuffix: '/ pág.',
    edit: 'Editar',
    duplicate: 'Duplicar registro',
    delete: 'Excluir',
    restore: 'Restaurar',
    actions: 'Ações',
    action: 'Ação',
    selectAll: 'Selecionar todas as linhas',
    selectRow: 'Selecionar linha :id',
    sortBy: 'Ordenar por :column',
    dragColumn: 'Arrastar para reordenar',
    emptyTitle: 'Nenhum registro encontrado',
    emptySubtitle: 'Ajuste os filtros ou adicione um novo item',
    emptyFilteredTitle: 'Nenhum resultado encontrado',
    emptyFilteredSubtitle: 'Tente ajustar ou limpar os filtros ativos',
    pagination: 'Exibindo :first–:last de :total registros',
    goTo: 'Ir para:',
    previous: '← Anterior',
    next: 'Próxima →',
    previousPage: 'Página anterior',
    nextPage: 'Próxima página',
    currentPage: 'Página atual',
    pageOf: 'Página :current de :last',
    paginationNav: 'Paginação',
    nSelected: ':n selecionado(s)',
    bulkDelete: 'Excluir selecionados',
    bulkForceDelete: 'Limpar lixeira',
    bulkRestore: 'Restaurar selecionados',
    bulkCancel: 'Cancelar seleção',
    compare: 'Comparar',
    compareTitle: 'Comparar registros',
    compareChoose: 'Selecione de :min a :max registros da lista para comparar.',
    compareSearch: 'Buscar um campo',
    compareOnlyDiff: 'Só as diferenças',
    compareField: 'Campo',
    compareNone: 'Nenhum campo para mostrar.',
    compareDiffers: 'Diferente',
    bulkDeleteConfirm: 'Excluir :n registro(s) selecionado(s)? Esta ação não pode ser desfeita.',
    bulkDeleteConfirmUndoable: 'Excluir :n registro(s) selecionado(s)? Eles vão para os excluídos e podem ser restaurados em “Ver excluídos”.',
    bulkForceConfirm: 'Remover permanentemente :n registro(s)? Esta ação é irreversível.',
    bulkIrreversible: 'Esta ação não pode ser desfeita.',
    bulkActionConfirm: 'Aplicar aos :n registro(s) selecionado(s)?',
    cancel: 'Cancelar',
    deleteButton: 'Excluir',
    confirm: 'Confirmar',
    close: 'Fechar',
    subtotal: 'Subtotal (:n registros)',
    sum: 'Soma',
    avg: 'Média',
    count: 'Contagem',
    min: 'Mínimo',
    max: 'Máximo',
    shortcutsTitle: 'Atalhos de teclado',
    shortcutsSearch: 'Focar a busca',
    shortcutsNew: 'Novo registro',
    shortcutsFilters: 'Abrir/fechar filtros',
    shortcutsView: 'Alternar tabela / cards',
    shortcutsRefresh: 'Recarregar a listagem',
    shortcutsRowActions: 'Mostrar / ocultar as ações das linhas',
    rowActions: 'Ações das linhas',
    rowActionsHide: 'Ocultar as ações das linhas',
    rowActionsShow: 'Mostrar as ações das linhas',
    rowActionsMore: 'Mais ações',
    shortcutsSidebar: 'Recolher / expandir o menu',
    shortcutsHelp: 'Mostrar esta lista',
};

const dictionaries: Record<string, ScreenWords> = { en, pt: ptBR };

/** The words of the screen for a locale (`pt_BR`, `pt-BR`, `en`…); English when unknown. */
export function screenWords(locale?: string | null): ScreenWords {
    const lang = (locale ?? (typeof document !== 'undefined' ? document.documentElement.lang : '') ?? '').toLowerCase().slice(0, 2);

    return dictionaries[lang] ?? en;
}

/** `:name` placeholders, the longest first (`:n` must not eat `:name`). */
export function fillWords(template: string, params: Record<string, string | number>): string {
    return Object.keys(params)
        .sort((a, b) => b.length - a.length)
        .reduce((text, key) => text.split(`:${key}`).join(String(params[key])), template);
}

/** The label of a total's aggregate (`sum` → "Soma"). */
export function aggregateLabel(t: ScreenWords, aggregate: string): string {
    return ({ sum: t.sum, avg: t.avg, count: t.count, min: t.min, max: t.max } as Record<string, string>)[aggregate] ?? aggregate;
}

/** The per-page choices of the toolbar select ([10, 15, 25, 50, 100], plus the current one). */
export function perPageChoices(current: number): number[] {
    return [...new Set([10, 15, 25, 50, 100, current])].sort((a, b) => a - b);
}

/** The pages to draw, with `'…'` gaps, as Laravel's paginator `$elements` (window of 3 around the current page). */
export function pageElements(page: number, last: number): (number | '…')[] {
    if (last <= 1) {
        return [1];
    }
    if (last <= 13) {
        return Array.from({ length: last }, (_, i) => i + 1);
    }
    const around = 3;
    if (page <= around * 2) {
        return [...Array.from({ length: around * 2 + 2 }, (_, i) => i + 1), '…', last - 1, last];
    }
    if (page > last - around * 2) {
        return [1, 2, '…', ...Array.from({ length: around * 2 + 2 }, (_, i) => last - around * 2 - 1 + i)];
    }

    return [1, 2, '…', ...Array.from({ length: around * 2 + 1 }, (_, i) => page - around + i), '…', last - 1, last];
}

// ── What the screen shows, from the state ───────────────────────────────────

type ListLike = Pick<ListState, 'search' | 'filters' | 'date_ranges' | 'quick_date' | 'trashed' | 'charts'>;

const filled = (value: unknown) => value !== null && value !== undefined && value !== '' && !(Array.isArray(value) && value.length === 0);

/** The count on the Filters button: filters + date ranges + the quick date, as the Blade's `$activeFilterCount`. */
export function activeFilterCount(list: ListLike): number {
    return Object.values(list.filters ?? {}).filter(filled).length + Object.values(list.date_ranges ?? {}).filter(filled).length + (list.quick_date ? 1 : 0);
}

/** A filtered listing (the empty state offers to clear): search, filters, date ranges or quick date. */
export function isFiltered(list: ListLike): boolean {
    return list.search !== '' || activeFilterCount(list) > 0 || hasChartFilters(list);
}

/** The toolbar's ✕ "Clear filters": a search, a filter, or the trash on. */
export function toolbarClearable(list: ListLike): boolean {
    return list.search !== '' || Object.values(list.filters ?? {}).some(filled) || hasChartFilters(list) || list.trashed;
}

/** The sticky actions column: edit, delete, or duplicate outside the trash. */
export function showsRowButtons(permissions: Pick<Permissions, 'canUpdate' | 'canDelete' | 'canCreate'>, trashed: boolean): boolean {
    return permissions.canUpdate || permissions.canDelete || (permissions.canCreate && !trashed);
}

/** 1.64.0: more icon buttons than this in one row put the custom actions behind "⋯". */
export const ROW_ACTIONS_INLINE_MAX = 4;

/** `PTAH_CRUD_ROW_ACTIONS`: undefined counts as the default, `merged`. */
export function rowActionsMerged(features: { rowActionsMerged?: boolean } | undefined): boolean {
    return features?.rowActionsMerged !== false;
}

/** The default buttons of one row: edit, duplicate, delete / restore (what RowButtons draws). */
export function defaultButtonCount(permissions: Pick<Permissions, 'canUpdate' | 'canDelete' | 'canCreate' | 'canRestore'>, trashed: boolean, row: Pick<Row, 'trashed'>): number {
    const edit = permissions.canUpdate && !trashed ? 1 : 0;
    const duplicate = permissions.canCreate && !trashed ? 1 : 0;
    const last = trashed && row.trashed ? permissions.canRestore : permissions.canDelete;

    return edit + duplicate + (last ? 1 : 0);
}

/** The fixed actions column exists for the row buttons, or (merged) for a custom action on the page. */
export function hasActionsColumn(merged: boolean, rowButtons: boolean, rows: Pick<Row, 'actions'>[]): boolean {
    return rowButtons || (merged && rows.some((row) => row.actions.length > 0));
}

/** The custom actions of a row go into one "⋯" menu: too many buttons, or one without an icon. Defaults never do. */
export function rowActionsOverflow(customs: Pick<RowAction, 'icon'>[], defaults: number): boolean {
    return customs.length > 0 && (customs.length + defaults > ROW_ACTIONS_INLINE_MAX || customs.some((action) => !action.icon));
}

/** The item a key moves to inside the "⋯" menu (arrows wrap, Home, End), or null when the key is not a movement. */
export function nextMenuIndex(key: string, index: number, count: number): number | null {
    if (count === 0) {
        return null;
    }
    if (key === 'ArrowDown') {
        return (index + 1) % count;
    }
    if (key === 'ArrowUp') {
        return (index - 1 + count) % count;
    }

    return key === 'Home' ? 0 : key === 'End' ? count - 1 : null;
}

/** The configured `action` columns of the page, by label, in order: one table column each. */
export function actionColumns(rows: Pick<Row, 'actions'>[]): string[] {
    const labels: string[] = [];
    for (const row of rows) {
        for (const action of row.actions) {
            if (!labels.includes(action.label)) {
                labels.push(action.label);
            }
        }
    }

    return labels;
}

/** `background:#fee;color:red` → a style object (camelCase keys; custom properties kept). */
export function rowStyle(style: string | null | undefined): Record<string, string> | undefined {
    if (!style) {
        return undefined;
    }
    const out: Record<string, string> = {};
    for (const rule of style.split(';')) {
        const [name, ...rest] = rule.split(':');
        if (name && rest.length) {
            const key = name.trim();
            out[key.startsWith('--') ? key : key.replace(/-([a-z])/g, (_, letter: string) => letter.toUpperCase())] = rest.join(':').trim();
        }
    }

    // A conditional style that paints the row (`background-color:#fef3c7`) and
    // says nothing of the text (1.67.7): in dark mode the light text of the
    // theme sat on the light row at 1.3:1. The text follows the row's colour.
    //
    // 1.68.0: the fixed actions cell follows the painted row (it kept the
    // theme's surface), the native checkboxes take the row's scheme (black boxes
    // on a light row in dark mode), and a hex badge picks its ink for the row.
    // RowStyle::readable() (PHP, Blade) appends the same declarations.
    const background = out.backgroundColor ?? out.background;
    const lum = background ? luminance(background) : null;
    if (background && lum !== null) {
        const light = lum > 0.4;
        if (!out.color) {
            out.color = light ? '#1e293b' : '#f8fafc';
        }
        out.colorScheme = light ? 'light' : 'dark';
        out['--pc-sticky-bg'] = background;
        out['--pc-sticky-hover'] = background;
        out['--pc-hexbadge-ink'] = light ? '#000' : '#fff';
        // 1.68.0: the row's readable ink (the rule's own text colour, or the
        // one chosen above) for the action icons of the row — the theme's
        // accent, danger and muted colours sat at 1.1–1.6:1 on a light row in
        // dark mode. ptah-ui.css: `[style*='--pc-row-ink'] .pc-act`.
        out['--pc-row-ink'] = out.color;
    }

    return out;
}

/** Relative luminance (WCAG) of a `#rgb`, `#rrggbb` or `rgb()` colour; null for anything else. */
export function luminance(color: string): number | null {
    let rgb: number[] | null = null;
    const hex = color.trim().match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (hex) {
        const h = hex[1].length === 3 ? hex[1].split('').map((c) => c + c).join('') : hex[1];
        rgb = [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
    } else {
        const fn = color.trim().match(/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i);
        if (fn) {
            rgb = [fn[1], fn[2], fn[3]].map(Number);
        }
    }
    if (!rgb) {
        return null;
    }
    const [r, g, b] = rgb.map((v) => {
        const c = v / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

// ── Collapsible toolbar labels ──────────────────────────────────────────────

/** True when a visible child of `el` sits on another line (centres compared, ±2px). */
function wrapped(el: Element | null): boolean {
    if (!el) {
        return false;
    }
    const kids = Array.from(el.children).filter((kid) => (kid as HTMLElement).offsetParent !== null) as HTMLElement[];
    if (kids.length < 2) {
        return false;
    }
    const center = (kid: HTMLElement) => kid.offsetTop + kid.offsetHeight / 2;
    const first = center(kids[0]);

    return kids.some((kid) => Math.abs(center(kid) - first) > 2);
}

/**
 * The labels of the toolbar buttons show whenever they fit and collapse to
 * icons only when the row would wrap — measured, not a breakpoint (it
 * depends on the container, the density and the translated words), as the
 * Blade's x-data does: turn the labels on, and off again if the row or its
 * actions group wrapped. Re-measured on width changes and when the fonts
 * load. Returns the cleanup.
 */
export function watchToolbarLabels(row: HTMLElement, labelsClass = 'pc-tb-row--labels', actionsSelector = '.pc-tb-actions'): () => void {
    let lastWidth = -1;
    let frame = 0;
    const measure = () => {
        row.classList.add(labelsClass);
        if (wrapped(row) || wrapped(row.querySelector(actionsSelector))) {
            row.classList.remove(labelsClass);
        }
    };
    measure();
    if (typeof document !== 'undefined' && document.fonts?.ready) {
        void document.fonts.ready.then(measure);
    }
    if (typeof ResizeObserver === 'undefined') {
        return () => undefined;
    }
    const observer = new ResizeObserver((entries) => {
        const width = Math.round(entries[0]?.contentRect.width ?? 0);
        if (width === lastWidth) {
            return;
        }
        lastWidth = width;
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(measure);
    });
    observer.observe(row);

    return () => {
        observer.disconnect();
        cancelAnimationFrame(frame);
    };
}

/** The toolbar measures again (a control appeared or went away). */
export function remeasureToolbar(row: HTMLElement | null, labelsClass = 'pc-tb-row--labels', actionsSelector = '.pc-tb-actions'): void {
    if (!row) {
        return;
    }
    row.classList.add(labelsClass);
    if (wrapped(row) || wrapped(row.querySelector(actionsSelector))) {
        row.classList.remove(labelsClass);
    }
}

// ── Keyboard shortcuts (base-crud.blade.php `_hotkeys`) ─────────────────────

export type ShortcutAction = 'help' | 'filters' | 'view' | 'refresh' | 'search' | 'new' | 'actions';

/** Some dialog of the page is open (any visible `[aria-modal=true]`). */
export function anyDialogOpen(): boolean {
    return Array.from(document.querySelectorAll('[aria-modal="true"]')).some((el) =>
        typeof (el as HTMLElement).checkVisibility === 'function' ? (el as HTMLElement).checkVisibility() : el.getClientRects().length > 0,
    );
}

/** The shortcut a key press asks for, or null: `?` `f` `v` `r` `/` `n` `a`, never while typing or with a dialog open. */
export function shortcutOf(event: KeyboardEvent, canCreate: boolean): ShortcutAction | null {
    const target = event.target as HTMLElement | null;
    if (target?.closest?.('input, textarea, select, [contenteditable]') || target?.isContentEditable) {
        return null;
    }
    if (event.ctrlKey || event.metaKey || event.altKey) {
        return null;
    }
    // `a` folds the row actions (1.64.0). Letters in either case: with Caps Lock
    // on, `f`, `v` and `r` did nothing.
    const map: Record<string, ShortcutAction> = { '?': 'help', f: 'filters', v: 'view', r: 'refresh', '/': 'search', a: 'actions' };
    const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
    const action = map[key] ?? (canCreate && key === 'n' ? 'new' : null);
    if (!action || anyDialogOpen()) {
        return null;
    }

    return action;
}
