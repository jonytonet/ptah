/** The contract of the ptah headless CRUD API (docs/HeadlessApi.md). */

export interface Option {
    label: string;
    value: string;
}

export interface Column {
    field: string;
    label: string;
    type: string;
    renderer: string | null;
    align: string | null;
    /** The column to order by, or null when this column is not sortable. */
    sortBy: string | null;
}

export interface Field {
    field: string;
    label: string;
    type: string;
    required: boolean;
    readonly: boolean;
    options: Option[] | null;
    mask: string | null;
    maskPatterns: string[] | null;
    placeholder: string | null;
    help: string | null;
    /** The form section this field opens or belongs to (`colsFormBlock`). */
    block?: string | null;
    /** The `accept` of an image field (`colsUploadAllowedTypes`). */
    accept?: string | null;
    /** A searchdropdown's own settings; null for any other field. */
    lookup?: LookupSettings | null;
    /** A registered mask's hints: its placeholder, keyboard and longest shape. */
    maskPlaceholder?: string | null;
    inputMode?: string | null;
    maxLength?: number | null;
    /** An emptied field saves null: the money input stays empty instead of R$ 0,00 (1.59.2). */
    emptyNull?: boolean;
    /** The fields of each line of a `repeater` (ptah 1.73.0). */
    repeater?: Repeater;
}

export interface RepeaterField {
    name: string;
    label: string;
    type: 'text' | 'number' | 'date' | 'boolean' | 'select' | string;
    required: boolean;
    options: Option[] | null;
}

export interface Repeater {
    fields: RepeaterField[];
    min: number;
    max: number;
}

export interface LookupSettings {
    /** `colsSDPlaceholder`; null: "Search <label>…". */
    placeholder: string | null;
    /** Where the options open: under the field, or above it. */
    startList: 'top' | 'bottom' | string;
    /** The field this one depends on (a cascade): locked while it is empty. */
    dependsOn: string | null;
    dependsOnLabel: string | null;
}

export interface FilterDef {
    field: string;
    label: string;
    type: string;
    options: Option[] | null;
}

export interface Permissions {
    canRead: boolean;
    canCreate: boolean;
    canUpdate: boolean;
    canDelete: boolean;
    canRestore: boolean;
    canExport: boolean;
}

export interface BulkAction {
    action: string;
    label: string;
    icon: string | null;
    confirm: string | boolean | null;
}

export interface Preferences {
    columns: Record<string, boolean>;
    column_order: string[];
    column_widths: Record<string, number>;
    view_mode: string;
    view_density: string;
    saved_filters: Record<string, Record<string, unknown>>;
    search_history: string[];
    /** The fixed actions column folded to a strip (1.64.0). */
    actions_collapsed?: boolean;
    /** The charts over the listing are hidden on this screen. */
    charts_hidden?: boolean;
}

export interface Schema {
    title: string;
    titleSingular: string;
    key: string;
    columns: Column[];
    form: Field[];
    filters: FilterDef[];
    permissions: Permissions;
    bulkActions: BulkAction[];
    selectable: boolean;
    export: { enabled: boolean; formats: string[] };
    trash: boolean;
    defaults: { sort: string; direction: string; per_page: number };
    preferences: Preferences;
    /** What else this screen has on, for this user. */
    features: Features;
    /** Tabs over the listing (`tabs` in the config); servers and screens without them omit it. */
    tabs?: ListingTab[];
    /** Charts over the listing (`charts` in the config); servers and screens without them omit it. */
    charts?: Pick<ListingChart, 'key' | 'type' | 'style' | 'label'>[];
    /** The websocket listener of the screen, when its config has `broadcast` on. */
    broadcast?: import('./realtime').BroadcastSpec | null;
}

export interface ListingTab {
    key: string;
    label: string;
    icon: string | null;
    color: string | null;
}

/** The answer of `POST /crud/{screen}/compare`: a line per field, a cell per record. */
export interface Comparison {
    records: { id: RowId }[];
    fields: ComparisonField[];
}

export interface ComparisonField {
    field: string;
    label: string;
    /** Every record shows the same. */
    same: boolean;
    /** HTML from the server, as in the cells of the listing. */
    cells: string[];
}

export interface Features {
    history: boolean;
    attachments: boolean;
    /** May add and remove attachments (reading them is `attachments`). */
    attachmentsWrite: boolean;
    import: boolean;
    kanban: boolean;
    calendar: boolean;
    formDraft: boolean;
    masterDetail: boolean;
    quickDates: boolean;
    advancedSearch: boolean;
    /**
     * `ptah.crud.responsive_cards`: view mode `auto` turns into cards on a
     * narrow screen. Off, `auto` stays a table (as the Livewire screen).
     */
    responsiveCards: boolean;
    /** The copy / filter buttons over a cell (`uiPreferences.copyCell`). */
    copyCell: boolean;
    /** Delete goes to the deleted list and the toast offers Undo (1.61.0). */
    undoDelete?: boolean;
    /** `ptah.crud.filter_panel` = 'modal': the filters open in a dialog (1.62.0). */
    filterModal?: boolean;
    /** The selected records can be compared side by side (`compare` in the config); servers without it omit it. */
    compare?: boolean;
    /** PTAH_CRUD_ROW_ACTIONS (1.64.0): the custom actions go in the fixed actions column (default). */
    rowActionsMerged?: boolean;
}

export const NO_FEATURES: Features = {
    history: false,
    attachments: false,
    attachmentsWrite: false,
    import: false,
    kanban: false,
    calendar: false,
    formDraft: false,
    masterDetail: false,
    quickDates: false,
    advancedSearch: false,
    // Not a feature but a layout switch: the server's default.
    responsiveCards: true,
    copyCell: true,
};

export interface Cell {
    value: string | number | boolean | null;
    /** What the Livewire screen shows for this cell — rendered and escaped by the server. */
    html: string;
}

export interface RowAction {
    label: string;
    type: 'link' | 'action' | 'javascript' | string;
    value: string;
    icon: string | null;
    color: string;
    confirm: string | null;
    /** The server says the row does not allow it now (`actionWhenHidden: disable`); older servers omit it. */
    disabled?: boolean;
    /** Why it is disabled (`actionDisabledReason`), shown as the title. */
    reason?: string | null;
}

export type RowId = number | string;

export interface Row {
    id: RowId;
    cells: Record<string, Cell>;
    style: string | null;
    actions: RowAction[];
    /** Where a click on the row goes (`configLinkLinha`), already checked by the server; null: none. */
    link?: string | null;
    trashed: boolean;
}

export interface ListState {
    page: number;
    per_page: number;
    sort: string;
    direction: string;
    search: string;
    filters: Record<string, unknown>;
    operators: Record<string, string>;
    date_ranges: Record<string, string>;
    date_operators: Record<string, string>;
    quick_date: string;
    trashed: boolean;
    /** The key of the active tab, empty for "All"; only on a screen with tabs. */
    tab?: string;
    /** What each chart filters by, by its key; only on a screen with charts. */
    charts?: Record<string, string>;
}

/** A bar of a chart over the listing: a day, week, or month, or a group. */
export interface ChartPoint {
    label: string;
    value: number;
    display: string;
    /** What a click sends in `state.charts`; null or absent: the bar is no filter. */
    filter?: string | null;
    date?: string;
    count?: number;
    /** The bar of all the groups that did not fit. */
    others?: boolean;
}

/** A chart over the listing, as `GET /crud/{screen}/charts` answers it. */
export interface ListingChart {
    key: string;
    type: 'trend' | 'breakdown';
    /** `line` and `area` of a trend, `donut` of a breakdown. Without it, bars. */
    style?: 'bar' | 'line' | 'area' | 'donut';
    label: string;
    color?: string;
    error?: string | null;
    total?: number;
    display_total?: string;
    max?: number;
    group?: string;
    points?: ChartPoint[];
    items?: ChartPoint[];
    /** What it filters by now. Its own bars do not follow it, so that another can be chosen. */
    selected?: { value: string; label: string } | null;
}

export interface Meta {
    page: number;
    per_page: number;
    total: number;
    last_page: number;
    sort: string;
    direction: string;
    search: string;
    trashed: boolean;
}

export interface Total {
    field: string;
    aggregate: string;
    value: number | string | null;
    /** The total as the Livewire footer prints it (money in its currency…). */
    text?: string | null;
}

/** One group break of the page (`groupBreak`): header before `start`, subtotal after its last row. */
export interface GroupBreak {
    start: number;
    count: number;
    label: string;
    /** The group's header, HTML already escaped by the server. */
    title: string;
    subtotals: Record<string, string>;
}

export interface Message {
    text: string;
    level: string;
    /** The record a "deleted" message can bring back (a soft delete). */
    undo?: RowId | null;
}

export interface Listing {
    data: Row[];
    meta: Meta;
    state: ListState;
    totals: Total[];
    breaks?: GroupBreak[];
    /** How many records each tab lists; "All" is the empty key. */
    tabCounts?: Record<string, number>;
    messages: Message[];
}

export interface FormPayload {
    data: Record<string, unknown>;
    labels: Record<string, string>;
    /** The modal title ("Nova conta", "Editar conta") and subtitle, from the server. */
    title?: string;
    subtitle?: string;
    /** URLs of the stored images, by field. */
    previews?: Record<string, string>;
    /** A fingerprint per field of what the form opened with: goes back on save. */
    base?: Record<string, string>;
}

/** A field two people changed: the save stopped, and the person chooses. */
export interface FieldConflict {
    field: string;
    label: string;
    /** The two values as text. */
    theirs: string;
    mine: string;
    /** The stored value, as the input takes it. */
    value: unknown;
    base: string;
}

/** A field only the other person changed: the form takes it. */
export interface MergedField {
    field: string;
    label: string;
    value: unknown;
    /** The label of a searchdropdown value. */
    text: string | null;
    base: string;
}

export interface SaveResult {
    ok: boolean;
    id: RowId | null;
    errors: Record<string, string>;
    messages: Message[];
    /** Where an after-save hook sends the user. */
    redirect?: string | null;
    /** Two people edited the record (409): what each field needs. */
    conflicts?: FieldConflict[];
    merged?: MergedField[];
}

export interface ActionResult {
    ok: boolean;
    messages: Message[];
    remaining?: string[];
    url?: string | null;
}

export interface LookupItem {
    value: string | number;
    label: string;
    /** The second and third lines of an option (`colsSDLabelTwo`/`Three`). */
    labelTwo?: string;
    labelThree?: string;
    [key: string]: unknown;
}

export interface MenuItem {
    id?: number | string | null;
    label: string;
    text?: string;
    url?: string;
    icon?: string;
    type?: string;
    target?: string;
    match?: string;
    /** False for an item switched off in the menu admin. */
    is_active?: boolean | number;
    children?: MenuItem[];
    /** The handle of this node in the personal layer (`GET /menu` stamps every node). */
    ptah_key?: string;
}

/** A personal folder of the favorites: a name and the keys of its links. */
export interface PersonalFolder {
    name: string;
    items: string[];
}

/**
 * The user's own layer over the shared menu (1.65.0): `order` maps a parent's
 * key (`_root` is the top level) to the keys of its children; `favorites` is
 * `l:<key>` or `f:<folder>`, in order.
 */
export interface PersonalLayer {
    order: Record<string, string[]>;
    favorites: string[];
    folders: Record<string, PersonalFolder>;
}

export type PersonalFavorite = { type: 'link'; key: string; node: MenuItem } | { type: 'folder'; key: string; name: string; items: MenuItem[] };

export interface PersonalMenuInfo {
    enabled: boolean;
    /** Where the layer is saved (`PUT`, a web route). */
    url: string | null;
    favorites: PersonalFavorite[];
    layer: PersonalLayer | null;
}

/** A link of the menu with the trail that leads to it — what the "jump to a screen" search runs over. */
export interface MenuLink {
    label: string;
    url: string;
    icon: string;
    target: string;
    breadcrumb: string[];
    path: string;
    /** Label and trail, lower case and without accents. */
    search: string;
}

export interface Shell {
    data: MenuItem[];
    flat: MenuLink[];
    /** Whether the sidebar offers the search. */
    jump: boolean;
    brand: { name: string; logo: string | null; logo_dark: string | null };
    /** The user's own order and favorites; absent from an older server. */
    personal?: PersonalMenuInfo;
    /** What the top bar offers this user (the rules of the Livewire navbar). */
    shell: ShellExtras;
    /** Search everything (Ctrl+K); absent when it is off, and from an older server. */
    search?: { url: string };
}

/** The records one screen answers to the search of the top bar. */
export interface SearchGroup {
    screen: string;
    title: string;
    url: string;
    items: { id: RowId; title: string; detail: string; url: string }[];
}

export interface ShellExtras {
    company_switcher: boolean;
    notifications: boolean;
    /** The navbar's plain bell (no notifications module, `ptah.navbar.notifications` unset). */
    static_bell?: boolean;
    /** The floating AI assistant (ai_agent module). */
    ai_chat?: boolean;
    /** The administration links this user may open. */
    admin: { label: string; url: string; icon: string }[];
}

export interface Me {
    user: { id: RowId; name: string; email: string; photo_url?: string | null } | null;
    company_id: number | null;
    locale: string;
    screens: string[];
    /** Somebody is inside this account (1.74.0): who, and where the way back posts to. */
    impersonation?: { by: string; url: string };
}

// ── Auth (ptah's auth module) ───────────────────────────────────────────────

export interface AuthConfig {
    app: string;
    /** The brand logo above the card (ptah.brand), and its dark variant. */
    logo?: string | null;
    logo_dark?: string | null;
    locale: string;
    remember_me: boolean;
    home: string;
    urls: { login: string | null; forgot: string | null; two_factor: string | null };
    signed_in: boolean;
    two_factor_pending: boolean;
    /** How the waiting sign-in confirms (1.64.0): 'email' sends the code at sign-in; null when none waits. */
    two_factor_method?: 'email' | 'totp' | null;
    /** The sign-in's own notice, handed once: the code was sent (ok) or could not be. */
    two_factor_notice?: { ok: boolean; text: string } | null;
    status: string | null;
}

/** The answer of an auth action. `errors` are per field (a 422 of the validator or of the page). */
export interface AuthResult {
    ok: boolean;
    error?: string | null;
    errors?: Record<string, string>;
    message?: string | null;
    redirect?: string | null;
    two_factor?: boolean;
    messages?: Message[];
    profile?: Profile;
    secret?: string | null;
    qr?: string | null;
    recovery_codes?: string[];
    sessions?: SessionInfo[];
}

export interface Appearance {
    light: string;
    dark: string;
    accent: string;
    text: string;
    density: string;
    fontsize: string;
    mode: string | null;
    choices: Record<'light' | 'dark' | 'accent' | 'text' | 'density' | 'fontsize', string[]>;
    /** Each option's name, and `_axis` with each axis' title (ptah::ui.profile_appearance_*). */
    labels?: Record<string, Record<string, string>>;
    /** The colour dot of each accent option. */
    swatches?: Record<string, string>;
}

export interface Profile {
    name: string;
    email: string;
    photo_url: string | null;
    two_factor: { available: boolean; enabled: boolean; type: string };
    sessions_available: boolean;
    appearance: Appearance;
}

export interface SessionInfo {
    id: string;
    ip_address: string;
    browser: string;
    platform: string;
    last_activity_human: string;
    is_current: boolean;
}

// ── Dashboard ───────────────────────────────────────────────────────────────

/** GET /dashboard: the widgets, or (none configured) what the four default cards show. */
export interface DashboardPage {
    data: Widget[];
    fallback: { app: string; environment: string; laravel: string } | null;
}

/** A widget of config/ptah-dashboard.php, already computed by the server. */
export interface Widget {
    type: 'stat' | 'trend' | 'breakdown' | 'latest' | string;
    label: string;
    color: string;
    link: string | null;
    /** Why this widget could not be computed, when it could not. */
    error: string | null;
    value?: string | number;
    display_total?: string;
    max?: number;
    points?: { label: string; value: number; display: string }[];
    items?: { label: string; value: number; display: string; others?: boolean }[];
    rows?: (string | number | null)[][];
}
