<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudAttachments;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudBoards;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudBulkActions;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudCharts;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudColumns;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudCompare;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudConflicts;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudDeletion;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudExport;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudFilters;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudForm;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudFormDraft;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudGlobalSearch;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudHistory;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudImport;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudLifecycle;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudLinks;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudPreferences;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudQuery;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudRenderers;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudSearchDropdown;
use Ptah\Livewire\BaseCrud\Concerns\HasCrudTabs;
use Ptah\Models\CrudConfig as CrudConfigModel;
use Ptah\Models\PageObject;
use Ptah\Services\Cache\CacheService;
use Ptah\Services\Crud\CrudConfigService;
use Ptah\Services\Crud\FilterService;
use Ptah\Services\Crud\FormValidatorService;
use Ptah\Services\Permission\ColumnPermissionService;
use Ptah\Support\BroadcastListener;
use Ptah\Support\CrudPermission;
use Ptah\Support\GroupSubtotal;
use Ptah\Support\ServerOnly;

/**
 * Livewire BaseCrud component.
 *
 * Renders a full listing screen with:
 *  - Dynamic table with sort, filters, pagination
 *  - Create / edit modal
 *  - Soft delete / restore
 *  - Export (sync / async)
 *  - Per-user preferences (V2)
 *  - Conditional row styles
 *  - Cell formatting helpers
 *  - SearchDropdown for fields with colsSDModel
 *  - CustomFilters with whereHas
 *
 * Usage:
 *
 *   @livewire('ptah-base-crud', ['model' => 'Product'])
 */
class BaseCrud extends Component
{
    // Files attached to a record (Ptah\Traits\HasAttachments)
    use HasCrudAttachments;

    // Kanban and calendar views of the same listing
    use HasCrudBoards;

    // Bulk actions (select-all, bulk-delete, custom actions)
    use HasCrudBulkActions;

    // Charts over the listing
    use HasCrudCharts;

    // Column visibility and ordering
    use HasCrudColumns;
    use HasCrudCompare;

    // Two people editing the same record
    use HasCrudConflicts;

    // Delete / restore / soft-delete
    use HasCrudDeletion;

    // Export (sync / async)
    use HasCrudExport;

    // Sort, search, date quick-filters, advanced search, named filters
    use HasCrudFilters;

    // Create / edit modal and cell helpers
    use HasCrudForm;
    use HasCrudFormDraft;

    // Record history (Ptah\Traits\RecordsHistory) in the edit modal
    use HasCrudGlobalSearch;
    use HasCrudHistory;

    // Spreadsheet import (upload → map → preview → import)
    use HasCrudImport;

    // Lifecycle, configuration reload
    use HasCrudLifecycle;

    // Many-to-many columns (tags of a product)
    use HasCrudLinks;

    // User preferences (save / load / defaults)
    use HasCrudPreferences;

    // Data querying, filtering, totals
    use HasCrudQuery;

    // Cell renderers, row styles, helper formatters
    use HasCrudRenderers;

    // SearchDropdown (inline + filter-panel)
    use HasCrudSearchDropdown;

    // Tabs with a count over the listing
    use HasCrudTabs;
    use WithFileUploads;
    use WithPagination;

    // ── Configuration ──────────────────────────────────────────────────────────

    /**
     * Model identifier (e.g. "Product", "Purchase/Order/PurchaseOrders").
     *
     * #[Locked]: only ever assigned server-side, once, in mount() (a
     * constructor param — never re-assigned afterwards). A client-writable
     * $model would let a forged request point resolveEloquentModel() (and
     * everything derived from it — queries, exports, permission checks) at an
     * unrelated model while the rest of the component's state stays put.
     * Locked only blocks client-side updates; mount() is unaffected.
     */
    #[Locked]
    public string $model = '';

    /** Route path captured from request (e.g. 'categories') — used to load screen-specific config */
    /**
     * Which screen's config `boot()` loads, on every request.
     *
     * #[Locked]: assigned once in `mount()` from the current route and never
     * from the client. Writable, it let a user of `/pedidos` point it at
     * `admin/pedidos` and receive that screen's columns, actions and export —
     * or at a route with no config of its own and fall back to the global one,
     * dropping a `permissionIdentifier` that only the screen config carried.
     */
    #[Locked]
    public string $configRoute = '';

    /**
     * Full CrudConfig configuration array — governs cols, rows, totals, print,
     * export, hooks, bulkActions and permissions.
     *
     * #[Locked]: only ever assigned server-side, in boot()/mount() and in
     * reloadCrudConfig() (the #[On('ptah:crud-config-updated')] handler fired
     * by the CrudConfig editor), always reading from CrudConfigService/DB —
     * never from the client payload. No view writes to it via wire:model/$set/
     * $wire (grep confirms it is read-only from Blade). A client-writable
     * crudConfig would let a forged request override every permission check,
     * export limit and hook derived from it. Locked only blocks client-side
     * updates; the editor→event→reload flow (server-side) is unaffected.
     */
    #[Locked]
    public array $crudConfig = [];

    // ── Table state ───────────────────────────────────────────────────────────

    public string $sort = 'id';

    public string $direction = 'DESC';

    public int $perPage = 25;

    public string $search = '';

    public bool $showTrashed = false;

    public int $trashedCount = 0;

    // ── External whereHas ─────────────────────────────────────────────────────

    /**
     * Pre-filter the CRUD by a parent relation.
     *
     * #[Locked], and it has to be: the name is handed to `whereHas()`, and
     * Laravel resolves a relation by CALLING it — `$model->{$relation}()`, with
     * no validation. Before this was locked, one forged Livewire request with
     * `whereHasFilter = 'truncate'` from any user with read access ran
     * `TRUNCATE` on the CRUD's table (`Model::__call` forwards the unknown name
     * to the query builder). An empty value also dropped the host's pre-filter
     * outright. Both are assigned once, in `mount()`, from the host's own
     * arguments — never from the client — and the name is checked against the
     * model's real relations there (see Ptah\Support\RelationPath).
     */
    /**
     * Fields the HOST put into `$filters` through `initialFilter` at mount.
     *
     * A filter on a column outside the config is refused when it comes from
     * the client — see `fieldIsFilterable()` — but `initialFilter` is the
     * host's own code and may legitimately name one. Recording which fields it
     * named, #[Locked], is what lets the rule tell the two apart without
     * silently dropping a filter a host already relies on.
     *
     * @var list<string>
     */
    #[Locked]
    public array $hostFilterFields = [];

    #[Locked]
    public string $whereHasFilter = '';

    #[Locked]
    public array $whereHasCondition = [];

    // ── Column visibility ─────────────────────────────────────────────────────

    /** Map [fieldName => bool] of visible columns */
    public array $formDataColumns = [];

    public int $hiddenColumnsCount = 0;

    /**
     * `colsNomeFisico` of every column the current user may not READ (see
     * ColumnPermissionService), computed by HasCrudLifecycle::applyColumnPermissions()
     * every time $crudConfig is (re)loaded. Deliberately NOT public: unlike
     * `crudConfig`, this never needs a client-visible payload, and a plain
     * `protected` property is not serialised to/from the browser at all
     * (stronger than #[Locked], which only blocks client WRITES) — boot()
     * recomputes it every request regardless.
     *
     * @var string[]
     */
    protected array $deniedColumns = [];

    // ── Active filter badge summary ───────────────────────────────────────────

    /** Active filter badges: [{label, value}] */
    public array $textFilter = [];

    // ── Bulk actions ──────────────────────────────────────────────────────────

    /**
     * NOT #[Locked]: the row checkboxes write to it via wire:model.live
     * (_table.blade.php / _cards.blade.php) — locking it would break selection.
     * The IDOR/authorization guard instead lives in HasCrudBulkActions, which
     * intersects these ids with scopedQuery()/buildBaseQuery() before any
     * write or export, so a forged id here can never reach another
     * company/master-detail scope.
     */
    public array $selectedRows = [];

    public bool $selectAll = false;

    public bool $bulkActionInProgress = false;

    public bool $showBulkActions = false;

    // ── Quick date filter ─────────────────────────────────────────────────────

    /** 'today'|'week'|'month'|'quarter'|'year'|'' */
    public string $quickDateFilter = '';

    /** Date column used by the quick date filter */
    public string $quickDateColumn = '';

    // ── Advanced search ───────────────────────────────────────────────────────

    public bool $advancedSearchActive = false;

    public array $advancedSearchFields = [];

    public array $searchHistory = [];

    // ── Multi-tenant ──────────────────────────────────────────────────────────

    /**
     * Active company ID (0 = no filter).
     *
     * #[Locked]: only ever assigned server-side, once, in mount() (a
     * constructor param, defaulting to ptah_company_id() from the session —
     * never re-assigned afterwards). Switching company is a full-page reload
     * (CompanySwitcher::switchTo() — grep confirms no wire:model/$set/$wire.
     * assignment targets this property anywhere), so there is no legitimate
     * client-side setter to preserve. A client-writable companyFilter would
     * let a forged request scope the listing — and this property's export —
     * to a company the user was never granted. Locked only blocks client-side
     * updates; mount() is unaffected.
     */
    #[Locked]
    public int $companyFilter = 0;

    // ── Filters ───────────────────────────────────────────────────────────────

    /** Filter form values (field => value) */
    public array $filters = [];

    /** Per-field operators (field => '='|'LIKE'|'>'|'>='|'<'|'<=') */
    public array $filterOperators = [];

    /** Date range filters (field_start / field_end) */
    public array $dateRanges = [];

    /** Operators for date ranges (field_start/field_end => '='|'>='|'<='|'>'|'<') */
    public array $dateRangeOperators = [];

    /** Named saved filters */
    public array $savedFilters = [];

    /**
     * Filters captured from the URL query string (?f[field]=value). Override
     * saved preferences while active but are never persisted. Keyed by field:
     * [field => ['op' => string, 'val' => mixed]].
     *
     * #[Locked]: captureUrlFilters() is the ONLY legitimate writer and it only
     * runs server-side (mount()), reading from request()->query() — never from
     * the client payload. Without this, any subsequent Livewire request could
     * rewrite this property directly (e.g. ->set('urlFilters', [...])) and
     * apply an arbitrary field/operator that never went through the whitelist,
     * defeating captureUrlFilters() entirely. Locked only blocks client-side
     * updates — server-side assignments (captureUrlFilters()/clearUrlFilters()/
     * the precedence resets in HasCrudFilters) are unaffected.
     */
    #[Locked]
    public array $urlFilters = [];

    /** @var string|null Name of filter currently being saved */
    public ?string $savingFilterName = null;

    public bool $showFilters = false;

    // ── Create / edit modal ───────────────────────────────────────────────────

    public array $formData = [];

    public array $imageUploads = [];

    public ?int $editingId = null;

    public bool $showModal = false;

    public bool $creating = false;

    public int $formInstanceKey = 0;

    /** Form validation errors */
    public array $formErrors = [];

    // ── Deletion ──────────────────────────────────────────────────────────────

    public bool $showDeleteConfirm = false;

    public ?int $deletingId = null;

    // ── Lifecycle: clear bulk selection on page change ────────────────────────

    public function updatingPage(): void
    {
        $this->selectedRows = [];
        $this->selectAll = false;
    }

    // ── SearchDropdown ────────────────────────────────────────────────────────

    /** Search term per searchdropdown field: [fieldName => query] */
    public array $sdSearches = [];

    /** Results per field: [fieldName => [{value, label}]] */
    public array $sdResults = [];

    /** Displayed labels per form field: [fieldName => label] */
    public array $sdLabels = [];

    /** Displayed labels per filter SD field: [fieldName => label] */
    public array $sdFilterLabels = [];

    // ── Master / Detail ───────────────────────────────────────────────────────

    /** Row IDs currently expanded to show their detail grids */
    public array $expandedRows = [];

    /**
     * Filters enforced on every query and untouchable from the UI — used by
     * nested detail grids (child rows locked to the parent's FK).
     * [column => value]
     *
     * #[Locked]: only ever assigned server-side, once, in mount() (a
     * constructor param — see HasCrudLifecycle::mount()). No view writes to it
     * via wire:model/$set/$wire (grep confirms it is read-only from Blade), so
     * there is no legitimate client-side setter to preserve. A client-writable
     * lockedFilters would let a forged request escape the master/detail lock
     * it exists to enforce. Locked only blocks client-side updates; mount() is
     * unaffected.
     */
    #[Locked]
    public array $lockedFilters = [];

    /**
     * The host's query scope (1.58.0): a class implementing
     * Ptah\Contracts\CrudQueryScope, applied wherever lockedFilters is. Set
     * only in mount() and #[Locked] for the same reason as lockedFilters.
     */
    #[Locked]
    public string $scope = '';

    /** @var array<string, mixed> handed to the scope; #[Locked] like it. */
    #[Locked]
    public array $scopeParams = [];

    public function toggleDetail(int $id): void
    {
        if (in_array($id, $this->expandedRows, true)) {
            $this->expandedRows = array_values(array_diff($this->expandedRows, [$id]));
        } else {
            $this->expandedRows[] = $id;
        }
    }

    // ── Preferences ───────────────────────────────────────────────────────────

    public array $columnOrder = [];

    public array $columnWidths = [];

    public string $viewDensity = 'global'; // global (segue o perfil) | compact | comfortable | spacious

    /** The fixed actions column folded to a strip (1.64.0) — per user and screen. */
    public bool $actionsCollapsed = false;

    /**
     * 'auto' | 'table' | 'cards'.
     *
     * 'auto' is the default and means "follow the viewport": the table on wide
     * screens, cards on narrow ones. It exists because this property is a
     * PERSISTED per-user preference while the layout question is per-DEVICE —
     * writing 'cards' because someone opened the screen on a phone would hand
     * their desktop session a card grid the next morning. With 'auto' the
     * decision is made by CSS at render time and nothing device-specific is
     * ever stored; 'table'/'cards' are explicit pins that hold on every
     * viewport.
     */
    public string $viewMode = 'auto';

    // ── Export ────────────────────────────────────────────────────────────────

    public bool $showExportMenu = false;

    public string $exportStatus = '';

    // ── Services (injected via boot) ──────────────────────────────────────────

    protected CrudConfigService $configService;

    protected FilterService $filterService;

    protected CacheService $cacheService;

    protected FormValidatorService $formValidator;

    protected ColumnPermissionService $columnPermissionService;

    /** Resolved Eloquent model instance */
    protected ?Model $eloquentModel = null;

    // ── Listeners (Echo / Broadcast) ──────────────────────────────────────────

    public function getListeners(): array
    {
        $base = ['refreshData' => '$refresh'];

        // Publico, privado ou presence, e opcionalmente por empresa — ver
        // BroadcastListener. Antes so existia o `echo:` publico.
        $listener = BroadcastListener::key((array) ($this->crudConfig['broadcast'] ?? []), $this->model, $this->companyFilter);
        if ($listener !== null) {
            $base[$listener] = 'handleBaseCrudUpdate';
        }

        return $base;
    }

    /**
     * Called via Echo/broadcast when the Observer fires the event.
     * Livewire automatically re-executes the #[Computed] rows() on re-render.
     */
    public function handleBaseCrudUpdate(): void
    {
        // Silent refresh — no extra visual feedback
        $this->chartsRevision++;
    }

    // ── Render ────────────────────────────────────────────────────────────────

    /**
     * The screen's title as the USER reads it — the modal's "Novo {title}".
     *
     * The modal used $crudTitle, which falls back to `crud`, the model PATH:
     * "Novo Clients/Pet" (achado #8). And an empty displayName ('' — what the
     * editor saves for a blank field) passed `??` and showed nothing.
     * $crudTitle itself stays as it is: it is also a DOM id and a JS argument.
     * Order: displayNameSingular / displayName, the page object's label, the
     * model's short name in words.
     */
    #[ServerOnly]
    public function humanTitle(bool $singular = false): string
    {
        $cfg = $this->crudConfig;

        foreach ($singular ? ['displayNameSingular', 'displayName'] : ['displayName'] as $key) {
            if (is_string($cfg[$key] ?? null) && trim($cfg[$key]) !== '') {
                return trim($cfg[$key]);
            }
        }

        // O rotulo da chave so nomeia a tela quando a chave e SO dela: uma chave
        // de area (`financeiro`, `clientes`) e compartilhada por varias telas e
        // leva o rotulo de quem a registrou primeiro — "Novo Clients/Client" na
        // tela de Pets (achado #13 do PetPlace). Rotulo com "/" e caminho de
        // model, nunca nome.
        $objKey = $cfg['permissions']['permissionIdentifier'] ?? null;
        if (is_string($objKey) && $objKey !== '' && config('ptah.modules.permissions')) {
            try {
                $label = trim((string) PageObject::query()->where('obj_key', $objKey)->value('obj_label'));
                if ($label !== '' && ! str_contains($label, '/') && $this->permissionKeyIsExclusive($objKey)) {
                    return $label;
                }
            } catch (\Throwable) {
                // Sem as tabelas do modulo, cai no nome do model.
            }
        }

        return Str::headline(class_basename(str_replace('/', '\\', (string) ($cfg['crud'] ?? $this->model))));
    }

    /**
     * Whether exactly one screen config uses this permission key.
     */
    private function permissionKeyIsExclusive(string $objKey): bool
    {
        $screens = 0;

        foreach (CrudConfigModel::query()->pluck('config') as $config) {
            $config = is_array($config) ? $config : (array) json_decode((string) $config, true);
            if (($config['permissions']['permissionIdentifier'] ?? null) === $objKey && ++$screens > 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * "Novo"/"Nova" by `displayNameGender` — pt_BR needs the article to agree
     * with the noun ("Nova conta bancaria").
     */
    #[ServerOnly]
    public function modalNewPrefix(): string
    {
        return ($this->crudConfig['displayNameGender'] ?? 'm') === 'f'
            ? __('ptah::ui.modal_new_prefix_f')
            : __('ptah::ui.modal_new_prefix');
    }

    public function render()
    {
        $effectivePerms = $this->getEffectivePermissions();

        // Read gate: `read` is the whole screen's permission, not a single
        // button — when it is denied, the listing must not disclose any data
        // at all. Fail-closed, aborting 403 the same way PtahPermission (the
        // route middleware) does for every other read entry point, instead of
        // silently rendering an empty table (which would still leak the
        // screen's existence/shape via headers, filters and totals).
        abort_unless($effectivePerms['canRead'], 403, trans('ptah::ui.permission_denied'));

        // Computed property — memoized per request, so reusing it below (for the
        // export-limit badge) does not trigger a second query.
        $rows = $this->rows;

        // A page past the last one — the saved page of a company with fewer
        // rows now, rows deleted, a narrower filter — shows the last page
        // instead of an empty list (1.56.0).
        if ($rows->isEmpty() && $rows->currentPage() > 1 && $rows->lastPage() < $rows->currentPage()) {
            $this->setPage($rows->lastPage());
            unset($this->rows);
            $rows = $this->rows;
        }

        // groupBy makes total() imprecise (it counts groups, not raw rows), so the
        // badge is only meaningful for the plain (non-grouped) listing.
        $hasGroupBy = ! empty($this->crudConfig['groupBy']);
        $maxExportRows = (int) ($this->crudConfig['exportConfig']['maxRows'] ?? 5000);

        return view('ptah::livewire.base-crud.base-crud', [
            'rows' => $rows,
            'visibleCols' => $this->getVisibleColumns(),
            'formCols' => $this->getFormViewCols(),
            'permissions' => $this->crudConfig['permissions'] ?? [],
            'effectivePerms' => $effectivePerms,
            // Only the actions this user may run (1.55.0) — same shape as the
            // raw config it replaced, so a host view reading it still works.
            'bulkActions' => $this->availableBulkActions(),
            'compareEnabled' => $this->compareEnabled(),
            'canSelectRows' => $this->canSelectRows($effectivePerms),
            'listingTabs' => $this->listingTabs(),
            'tabCounts' => $this->tabCounts(),
            'listingCharts' => $listingCharts = $this->listingCharts(),
            'chartsSignature' => $listingCharts === [] || $this->chartsHidden ? '' : $this->chartsSignature(),
            'exportCfg' => $this->crudConfig['exportConfig'] ?? [],
            // Uma consulta por total: os itens (todos, para o rodape) e o mapa
            // por campo (subtotal da quebra, views do host) saem da mesma lista.
            'totItems' => $totItems = $this->totalizadoresItems(),
            'totData' => self::totalsByField($totItems),
            'totAggs' => GroupSubtotal::aggregates($totItems),
            'crudTitle' => $this->crudConfig['displayName']
                                    ?? $this->crudConfig['crud']
                                    ?? class_basename(str_replace('/', '\\', $this->model)),
            // Texto para o usuario (o $crudTitle acima tambem vira id/chave de JS).
            'crudTitleSingular' => $this->humanTitle(singular: true),
            'hasActiveFilters' => ! empty($this->textFilter)
                                    || $this->search !== ''
                                    || $this->quickDateFilter !== ''
                                    || $this->chartFilters !== [],
            'exportOverLimit' => ! $hasGroupBy && $rows->total() > $maxExportRows,
        ]);
    }

    /**
     * Computes effective permission booleans combining:
     *   1. show*Button flags (CrudConfig)
     *   2. Laravel Gate checks (permissions['create'/'edit'/'delete'])
     *   3. Ptah RBAC checks via ptah_can() (when module is active + permissionIdentifier configured)
     *
     * Cached per render to avoid redundant ptah_can() calls.
     *
     * `permissionIdentifier` may itself be a QUALIFIED key
     * (`page::obj_key` / `page::section::obj_key`, see
     * `PermissionService::KEY_QUALIFIER`) — it passes through unchanged.
     *
     * `canRead` has no `show*Button`/Gate counterpart — unlike create/update/
     * delete, "read" is not a single button, it is whether the screen may
     * exist at all — so it is `ptahCheck('read')` alone. `can_read` defaults
     * to `true` in both the schema (`ptah_role_permissions.can_read`) and
     * `RoleService::bindPageObject()`'s defaults, so an existing grant never
     * silently starts denying reads; only a host that explicitly unchecked
     * `read` sees this take effect. render() enforces it (aborts 403) before
     * any query runs.
     */
    protected function getEffectivePermissions(): array
    {
        $p = $this->crudConfig['permissions'] ?? [];
        $key = $p['permissionIdentifier'] ?? null;

        // Only enforce ptah checks when module is active, a key is configured and user is authenticated
        // ptah's ACL, or Laravel's Gate (ptah.permissions.driver, 1.56.0).
        $ptahActive = CrudPermission::active() && $key && Auth::check();

        $ptahCheck = function (string $action) use ($ptahActive, $key): bool {
            if (! $ptahActive) {
                return true;
            }

            return CrudPermission::allows($key, $action);
        };

        // A parte declarada na config (flags + Gate) vem de crudConfigAllows(),
        // a MESMA funcao que as acoes chamam — antes as duas liam a config por
        // caminhos diferentes e so a interface a respeitava.
        return [
            'canRead' => $ptahCheck('read'),
            'canCreate' => $this->crudConfigAllows('create') && $ptahCheck('create'),
            'canUpdate' => $this->crudConfigAllows('update') && $ptahCheck('update'),
            'canDelete' => $this->crudConfigAllows('delete') && $ptahCheck('delete'),
            'canRestore' => $this->crudConfigAllows('restore') && $ptahCheck('update'),
            'canExport' => $this->crudConfigAllows('export') && $ptahCheck('read'),
        ];
    }
}
