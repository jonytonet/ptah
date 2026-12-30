<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Ptah\Commands\Config\ModelIntrospector;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Models\PageObject;
use Ptah\Models\UserRole;
use Ptah\Services\Crud\CrudConfigService;
use Ptah\Services\Notification\CrudNotificationDispatcher;
use Ptah\Services\Permission\ColumnPermissionService;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\ActionVisibility;
use Ptah\Support\BroadcastListener;
use Ptah\Support\CrudScreenRoute;
use Ptah\Support\ListingCharts;
use Ptah\Support\ListingTabs;
use Ptah\Support\Scalar;
use Ptah\Support\SelectOptions;
use Ptah\Traits\SendsCrudNotifications;

/**
 * BaseCrud configuration component.
 *
 * Allows visually managing:
 *  - Columns (order, type, helpers, totalisers)
 *  - Row actions (link / livewire / javascript)
 *  - Custom filters (whereHas, aggregates)
 *  - Conditional row styles
 *  - General settings (link, cache, export, UI)
 *  - Permissions and button visibility
 *
 * Usage: @livewire('ptah-crud-config', ['model' => $model])
 */
class CrudConfig extends Component
{
    // ── Identification ────────────────────────────────────────────────────────────

    public string $model = '';

    // request()->path() no mount, read-only na view — e #[Locked] para que
    // fique assim: ela decide PARA QUAL rota a config e gravada.
    #[Locked]
    public string $configRoute = '';

    public bool $showModal = false;

    /** Inert "preview the form" overlay (visual only — no actions, no data). */
    public bool $showPreview = false;

    // ── Columns ──────────────────────────────────────────────────────────────

    /** All columns (including actions) */
    public array $formEditFields = [];

    /** Field being added/edited */
    public array $formDataField = [];

    /** Index being edited (-1 = new) */
    public int $editingFieldIndex = -1;

    // ── Row actions ────────────────────────────────────────────────────────────

    public array $formDataAction = [];

    public int $editingActionIndex = -1;

    // ── Custom filters ────────────────────────────────────────────────────────────

    public array $customFilters = [];

    public array $formDataFilter = [];
    // ── Configured JOINs ─────────────────────────────────────────────

    public array $joins = []; // saved joins

    public array $formDataJoin = []; // form for new join being filled

    public int $editingJoinIndex = -1; // index being edited (-1 = new)
    // ── Conditional styles ──────────────────────────────────────────────────

    public array $conditionStyles = [];

    public array $formDataStyle = [];

    // ── General ────────────────────────────────────────────────────────────

    public string $displayName = '';  // name displayed in modal and toolbar

    public string $displayNameSingular = '';  // one record, in the modal title

    public string $displayNameGender = 'm';  // m | f — "Novo" / "Nova"

    // ── Features (1.38.0): import, history, attachments, kanban, calendar ──
    // Were reachable only through `ptah:config --set`; a user of the visual
    // editor could not find them at all.

    public bool $featureImport = false;

    public string $featureImportMode = 'create';

    public string $featureImportKey = '';

    public bool $featureHistory = true;

    /** Form draft kept in the browser (formDraft.enabled) — opt-in. */
    public bool $featureFormDraft = false;

    /** Two people editing the same record (conflictCheck.enabled). */
    public bool $featureConflictCheck = true;

    /** Comparing the selected records (compare.enabled). */
    public bool $featureCompare = false;

    public bool $featureAttachments = true;

    public string $kanbanField = '';

    public string $calendarStart = '';

    public string $calendarEnd = '';

    public string $configLinkLinha = '';

    /** The title of the link filters banner (1.71.0); empty: the default. */
    public string $urlFiltersTitle = '';

    /** Tabs over the listing (1.73.0), one per line — see ListingTabs::fromLine(). */
    public string $tabsText = '';

    /** Charts over the listing (1.75.1), one per line — see ListingCharts::fromLine(). */
    public string $chartsText = '';

    public string $tableClass = '';

    public string $theadClass = '';

    public bool $cacheEnabled = true;

    public int $cacheTtl = 300;

    public int $exportAsyncThreshold = 1000;

    public int $exportMaxRows = 10000;

    public string $exportOrientation = 'landscape';

    public bool $uiCompactMode = false;

    public bool $uiStickyHeader = true;

    /** Botao "copiar" ao parar o mouse numa celula (1.46.0). */
    public bool $uiCopyCell = true;

    // ── Broadcast (Echo listener) ────────────────────────────────────

    public bool $broadcastEnabled = false;

    public string $broadcastChannel = ''; // empty = auto-generated

    public string $broadcastEvent = ''; // empty = auto-generated

    public string $broadcastType = 'public'; // public | private | presence

    public bool $broadcastPerCompany = false;

    // ── CRUD notifications (config-driven, see CrudNotificationDispatcher) ──

    public array $notificationRules = []; // saved rules

    public array $formDataNotification = []; // form for the rule being filled

    public int $editingNotificationIndex = -1; // index being edited (-1 = new)

    // ── GroupBy ────────────────────────────────────────────────────────
    public string $groupBy = ''; // field name for GROUP BY, empty = disabled

    // ── Group break (quebra: headers + per-group subtotals) ────────────
    public string $groupBreak = ''; // field name, empty = disabled

    public string $groupBreakPeriod = ''; // '', day, month, year — a date break by period (1.55.0)

    // ── Master/Detail (nested CRUD per row) ────────────────────────────
    public string $detailModel = '';

    public string $detailForeignKey = '';

    public string $detailTitle = '';

    // ── Lifecycle Hooks (inline sandboxed expression or @Class reference) ───────
    public string $hookBeforeCreate = '';  // runs before INSERT

    public string $hookAfterCreate = '';  // runs after INSERT

    public string $hookBeforeUpdate = '';  // runs before UPDATE

    public string $hookAfterUpdate = '';  // runs after UPDATE

    public string $hookBeforeDelete = '';  // runs before DELETE — a failure refuses it

    public string $hookAfterDelete = '';  // runs after DELETE (1.55.0)

    // ── Permissions ─────────────────────────────────────────────────────────────

    public string $permissionCreate = '';

    public string $permissionEdit = '';

    public string $permissionDelete = '';

    public string $permissionExport = '';

    public string $permissionRestore = '';

    public bool $showCreateButton = true;

    public bool $showEditButton = true;

    public bool $showDeleteButton = true;

    public bool $showTrashButton = true;

    public string $permissionIdentifier = '';

    // ── Service ───────────────────────────────────────────────────────────────────

    protected CrudConfigService $configService;

    public function boot(CrudConfigService $configService): void
    {
        $this->configService = $configService;
    }

    // ── Lifecycle ────────────────────────────────────────────────────────────

    public function mount(string $model, ?string $configRoute = null): void
    {
        $this->model = $model;
        // The BaseCrud hands its own screen (1.58.0): mounted inside a Livewire
        // update, request()->path() was the endpoint and the editor saved the
        // config under it.
        $this->configRoute = CrudScreenRoute::given($configRoute) ?? CrudScreenRoute::current();
        $this->loadFromDb();
    }

    public function render(): View
    {
        return view('ptah::livewire.base-crud.crud-config');
    }

    // ── Modal ────────────────────────────────────────────────────────────────

    /**
     * Recarrega config do DB e reseta formulários sem abrir o modal.
     * Usado internamente por openModal().
     */
    public function prepareModal(): void
    {
        $this->loadFromDb();
        $this->formDataField = [];
        $this->formDataAction = [];
        $this->formDataFilter = [];
        $this->formDataStyle = [];
        $this->formDataJoin = [];
        $this->formDataNotification = [];
        $this->editingFieldIndex = -1;
        $this->editingActionIndex = -1;
        $this->editingJoinIndex = -1;
        $this->editingNotificationIndex = -1;
    }

    /**
     * Abre o modal: recarrega config e exibe.
     * Chamado via: wire:click="openModal"
     * (Usar wire:click em vez de @click="$wire." evita problemas de escopo
     * com componentes Livewire aninhados em @teleport.)
     */
    public function openModal(): void
    {
        // Re-check authorization on the server — this component is reachable by
        // name regardless of whether the toolbar rendered its trigger.
        if (! ptah_can_manage_config()) {
            return;
        }

        $this->prepareModal();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->formDataField = [];
        $this->formDataAction = [];
        $this->formDataFilter = [];
        $this->formDataStyle = [];
        $this->formDataJoin = [];
        $this->formDataNotification = [];
        $this->editingFieldIndex = -1;
        $this->editingActionIndex = -1;
        $this->editingJoinIndex = -1;
        $this->editingNotificationIndex = -1;
    }

    // ── Form preview (inert) ──────────────────────────────────────────────

    /**
     * Opens an inert preview of the create/edit form built from the columns
     * currently being configured (unsaved `formEditFields`). Visual only —
     * no data binding, no validation, no actions.
     */
    public function previewForm(): void
    {
        if (! ptah_can_manage_config()) {
            return;
        }

        $this->showPreview = true;
    }

    public function closePreview(): void
    {
        $this->showPreview = false;
    }

    /**
     * Savable columns of the in-progress config, in order — the fields the real
     * create/edit form would render. Drives the preview overlay.
     *
     * @return array<int, array<string, mixed>>
     */
    public function previewFormCols(): array
    {
        $cols = array_values(array_filter(
            $this->formEditFields,
            fn ($c) => in_array($c['colsGravar'] ?? false, [true, 'S', 1, '1'], true)
                && ($c['colsTipo'] ?? '') !== 'action'
        ));

        // colsSelect is held as an editable string ("label;value;;…") in the edit
        // state; the preview renders real <option>s, so normalise to the array
        // form here (on the returned copy — the edit state stays a string).
        foreach ($cols as &$col) {
            if (($col['colsTipo'] ?? '') === 'select' && is_string($col['colsSelect'] ?? null)) {
                $col['colsSelect'] = $this->parseColsSelect($col['colsSelect']);
            }
        }

        return $cols;
    }

    // ── Column permissions ────────────────────────────────────────────────

    /**
     * Options for the `colsPermission` select in the column editor: every
     * active `PageObject` on an active `PtahPage` — the same activity rule
     * `PermissionService::buildMasterPermissionMap()` applies, so an
     * inactive/deactivated object is never offered as a gating target a
     * grant could never reach.
     *
     * The option `value` is normally the bare `obj_key`. When the SAME
     * `obj_key` is registered on more than one page (see
     * `ConfigDoctorCommand`'s "obj_key collision" check), the bare form is
     * ambiguous — every colliding option instead uses the QUALIFIED form
     * `{page.slug}::{obj_key}` so each one resolves to exactly one grant.
     *
     * Empty (module off, or no PageObject registered) → the caller renders
     * only the "None" option, matching the default-public behaviour of a
     * column with no tag.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function availablePermissionKeys(): array
    {
        if (! config('ptah.modules.permissions')) {
            return [];
        }

        $objects = PageObject::query()
            ->active()
            ->whereHas('page', fn ($q) => $q->where('is_active', true))
            ->with('page:id,slug')
            ->orderBy('obj_key')
            ->get();

        $collidingKeys = $objects
            ->groupBy('obj_key')
            ->filter(fn ($group) => $group->pluck('page.slug')->filter()->unique()->count() > 1)
            ->keys();

        return $objects
            ->map(function (PageObject $object) use ($collidingKeys) {
                $pageSlug = $object->page->slug ?? '';
                $value = $collidingKeys->contains($object->obj_key)
                    ? $pageSlug.PermissionService::KEY_QUALIFIER.$object->obj_key
                    : $object->obj_key;

                return [
                    'value' => $value,
                    'label' => "{$object->obj_key} — {$object->obj_label} ({$pageSlug})",
                ];
            })
            ->values()
            ->all();
    }

    // ── Load config ──────────────────────────────────────────────────────

    protected function loadFromDb(): void
    {
        $record = $this->configService->find($this->model, $this->configRoute);
        if (! $record) {
            return;
        }

        $cfg = $record->config;

        // Cols — converts colsSelect array → string for editing
        $cols = $cfg['cols'] ?? [];
        foreach ($cols as &$col) {
            if (isset($col['colsSelect']) && is_array($col['colsSelect'])) {
                $parts = [];
                // In the saved order (colsSelectOrder), not the json column's (1.69.3).
                foreach (SelectOptions::ordered($col) as $k => $v) {
                    $parts[] = $k.';'.$v;
                }
                $col['colsSelect'] = implode(';;', $parts);
            }
        }
        unset($col);

        // Totalizer sub-tab (1.50.0): what the footer reads is the screen-level
        // `totalizadores.columns`. The tab wrote per-column keys nothing read —
        // so show the truth, and let the save below write it back there.
        $totals = [];
        foreach ((array) ($cfg['totalizadores']['columns'] ?? []) as $tot) {
            if (is_array($tot) && ! empty($tot['field'])) {
                $totals[(string) $tot['field']] = (string) ($tot['aggregate'] ?? 'sum');
            }
        }
        foreach ($cols as &$col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            unset($col['totalizadorFormat'], $col['totalizadorLabel']);
            $col['totalizadorEnabled'] = array_key_exists($field, $totals);
            $col['totalizadorType'] = $totals[$field] ?? 'sum';
        }
        unset($col);

        $this->formEditFields = array_values($cols);

        // Filters and styles
        $this->customFilters = $cfg['customFilters'] ?? [];
        $this->conditionStyles = $cfg['contitionStyles'] ?? [];

        // JOINs
        $this->joins = $cfg['joins'] ?? [];

        // CRUD notifications
        $this->notificationRules = $cfg['notifications']['rules'] ?? [];

        // General
        $this->displayName = $cfg['displayName'] ?? '';
        $this->displayNameSingular = (string) ($cfg['displayNameSingular'] ?? '');
        $this->displayNameGender = ($cfg['displayNameGender'] ?? 'm') === 'f' ? 'f' : 'm';
        $this->featureImport = ! empty($cfg['importConfig']['enabled']);
        $this->featureImportMode = ($cfg['importConfig']['mode'] ?? 'create') === 'upsert' ? 'upsert' : 'create';
        $this->featureImportKey = (string) ($cfg['importConfig']['key'] ?? '');
        $this->featureHistory = ($cfg['history']['enabled'] ?? true) !== false;
        $this->featureFormDraft = ($cfg['formDraft']['enabled'] ?? (bool) config('ptah.crud.form_draft', false)) === true;
        $this->featureConflictCheck = (bool) ($cfg['conflictCheck']['enabled'] ?? config('ptah.crud.conflict_check', true));
        $this->featureCompare = (bool) ($cfg['compare']['enabled'] ?? config('ptah.crud.compare', false));
        $this->featureAttachments = ($cfg['attachments']['enabled'] ?? true) !== false;
        $this->kanbanField = (string) ($cfg['kanbanConfig']['field'] ?? '');
        $this->calendarStart = (string) ($cfg['calendarConfig']['start'] ?? '');
        $this->calendarEnd = (string) ($cfg['calendarConfig']['end'] ?? '');
        $this->configLinkLinha = $cfg['configLinkLinha'] ?? '';
        $this->tabsText = ListingTabs::toText($cfg['tabs'] ?? null);
        $this->chartsText = ListingCharts::toText($cfg['charts'] ?? null);
        $this->urlFiltersTitle = is_string($cfg['urlFiltersTitle'] ?? null) ? $cfg['urlFiltersTitle'] : '';
        $this->tableClass = $cfg['tableClass'] ?? '';
        $this->theadClass = $cfg['theadClass'] ?? '';

        $cache = $cfg['cacheStrategy'] ?? [];
        $this->cacheEnabled = (bool) ($cache['enabled'] ?? true);
        $this->cacheTtl = (int) ($cache['ttl'] ?? 300);

        $export = $cfg['exportConfig'] ?? [];
        $this->exportAsyncThreshold = (int) ($export['asyncThreshold'] ?? 1000);
        $this->exportMaxRows = (int) ($export['maxRows'] ?? 10000);
        $this->exportOrientation = $export['orientation'] ?? 'landscape';

        $ui = $cfg['uiPreferences'] ?? [];
        $this->uiCompactMode = (bool) ($ui['compactMode'] ?? false);
        $this->uiStickyHeader = (bool) ($ui['stickyHeader'] ?? true);
        $this->uiCopyCell = (bool) ($ui['copyCell'] ?? true);

        // Broadcast
        $bc = $cfg['broadcast'] ?? [];
        $this->broadcastEnabled = (bool) ($bc['enabled'] ?? false);
        $this->broadcastChannel = $bc['channel'] ?? '';
        $this->broadcastEvent = $bc['event'] ?? '';
        // Quem liga agora comeca no privado; quem ja tinha ligado mantem o que tinha.
        $this->broadcastType = ! empty($bc['enabled']) ? BroadcastListener::type($bc) : 'private';
        $this->broadcastPerCompany = ! empty($bc['perCompany']);

        // GroupBy
        $this->groupBy = $cfg['groupBy'] ?? '';

        // Group break
        $this->groupBreak = $cfg['groupBreak'] ?? '';
        $this->groupBreakPeriod = in_array($cfg['groupBreakPeriod'] ?? '', ['day', 'month', 'year'], true) ? $cfg['groupBreakPeriod'] : '';

        // Master/Detail (UI edits the first entry; extra entries survive in JSON)
        $detail = $cfg['masterDetail'][0] ?? [];
        $this->detailModel = $detail['model'] ?? '';
        $this->detailForeignKey = $detail['foreignKey'] ?? '';
        $this->detailTitle = $detail['title'] ?? '';

        // Lifecycle Hooks
        $hooks = $cfg['lifecycleHooks'] ?? [];
        $this->hookBeforeCreate = self::hookText($hooks['beforeCreate'] ?? '');
        $this->hookAfterCreate = self::hookText($hooks['afterCreate'] ?? '');
        $this->hookBeforeUpdate = self::hookText($hooks['beforeUpdate'] ?? '');
        $this->hookAfterUpdate = self::hookText($hooks['afterUpdate'] ?? '');
        $this->hookBeforeDelete = self::hookText($hooks['beforeDelete'] ?? '');
        $this->hookAfterDelete = self::hookText($hooks['afterDelete'] ?? '');

        // Permissions
        $perms = $cfg['permissions'] ?? [];
        $this->permissionCreate = $perms['create'] ?? '';
        $this->permissionEdit = $perms['edit'] ?? '';
        $this->permissionDelete = $perms['delete'] ?? '';
        $this->permissionExport = $perms['export'] ?? '';
        $this->permissionRestore = $perms['restore'] ?? '';
        $this->showCreateButton = (bool) ($perms['showCreateButton'] ?? true);
        $this->showEditButton = (bool) ($perms['showEditButton'] ?? true);
        $this->showDeleteButton = (bool) ($perms['showDeleteButton'] ?? true);
        $this->showTrashButton = (bool) ($perms['showTrashButton'] ?? true);
        $this->permissionIdentifier = $perms['permissionIdentifier'] ?? $perms['identifier'] ?? $this->getDefaultPermissionIdentifier();
    }

    // ── Colunas — CRUD ───────────────────────────────────────────────────────

    public function addField(): void
    {
        if (empty($this->formDataField['colsNomeFisico'])) {
            return;
        }

        $defaults = [
            'colsTipo' => 'text',
            'colsGravar' => true,
            'colsRequired' => false,
            'colsAlign' => 'text-start',
            'colsIsFilterable' => true,
            'colsFilterMultiple' => false,
            'colsNomeLogico' => ucfirst($this->formDataField['colsNomeFisico']),
            // Renderer DSL
            'colsRenderer' => '',
            'colsRendererBadges' => [],
            'colsRendererCurrency' => 'BRL',
            'colsRendererCents' => false,
            'colsRendererDecimals' => 2,
            'colsRendererMaxChars' => 50,
            'colsRendererLinkTemplate' => '',
            'colsRendererLinkLabel' => '',
            'colsRendererLinkNewTab' => false,
            'colsRendererBoolTrue' => __('ptah::ui.bool_yes'),
            'colsRendererBoolFalse' => __('ptah::ui.bool_no'),
            'colsRendererImageWidth' => 40,
            // Mask and cleanup
            'colsMask' => '',
            'colsMaskTransform' => '',
            // Nested relation (dot notation)
            'colsRelacaoNested' => '',
            'colsRelacaoLink' => '',
            'colsRepeater' => '',
            'colsPivotTable' => '',
            'colsPivotForeign' => '',
            'colsPivotRelated' => '',
            // Validations
            'colsValidations' => [],
            // SearchDropdown
            'colsSDTipo' => 'model',
            'colsSDInitWithData' => true,
            // Cell style
            'colsCellStyle' => '',
            'colsCellClass' => '',
            'colsCellIcon' => '',
            'colsMinWidth' => '',
        ];

        $merged = array_merge($defaults, $this->formDataField);
        $merged = $this->resolveJoinDefaults($merged);

        $this->formEditFields[] = $merged;
        $this->formDataField = [];
    }

    public function editField(int $index): void
    {
        if (! isset($this->formEditFields[$index])) {
            return;
        }

        $this->editingFieldIndex = $index;
        $this->formDataField = $this->formEditFields[$index];
    }

    public function updateField(): void
    {
        if ($this->editingFieldIndex < 0 || ! isset($this->formEditFields[$this->editingFieldIndex])) {
            return;
        }

        $this->formEditFields[$this->editingFieldIndex] = $this->resolveJoinDefaults($this->formDataField);
        $this->formDataField = [];
        $this->editingFieldIndex = -1;
    }

    /**
     * Resolves automatic defaults for columns sourced from JOINs.
     *
     * Rules applied:
     *  1. If colsNomeFisico matches the alias of a JOIN select
     *     → colsGravar = false (never writes external table column)
     *     → colsSource  = "table.column" (qualified for use in WHERE)
     *
     *  2. If colsSource uses Eloquent 2-part notation ("relation.column") and
     *     there is a JOIN for that table, converts to qualified SQL.
     *     e.g.: "product.name"  →  "products.name"
     *
     *  3. If colsSource uses chained Eloquent notation of 3+ parts
     *     ("a.b.column"), extracts the last two segments and resolves via JOIN.
     *     e.g.: "product_supplier.product.name" → "products.name",
     *         colsNomeFisico corrected to alias (e.g. "product_name"),
     *         colsGravar = false.
     */
    protected function resolveJoinDefaults(array $fieldData): array
    {
        if (empty($this->joins)) {
            return $fieldData;
        }

        $nomeFisico = $fieldData['colsNomeFisico'] ?? '';
        $source = $fieldData['colsSource'] ?? '';

        // Build map: alias → ['table' => ..., 'column' => ...]
        // Build reverse map: "table.column" → alias
        $aliasMap = [];  // alias → ['table', 'column']
        $qualifiedMap = []; // "table.col" → alias
        foreach ($this->joins as $join) {
            foreach ($join['select'] ?? [] as $sel) {
                $alias = trim($sel['alias'] ?? '');
                $col = trim($sel['column'] ?? '');
                if ($alias && $col) {
                    $aliasMap[$alias] = ['table' => $join['table'] ?? '', 'column' => $col];
                    $qualifiedMap[$col] = $alias;
                }
            }
        }

        // Rule 3 — chained notation of 3+ parts: "a.b.column"
        // Runs before the others to normalise $source and $nomeFisico
        if (! empty($source) && substr_count($source, '.') >= 2) {
            $segments = explode('.', $source);
            $lastCol = array_pop($segments);                 // "name"
            $lastRel = array_pop($segments);                 // "product"

            // Resolves the table of the last relation (singular → plural and vice-versa)
            $resolved = null;
            foreach ($this->joins as $join) {
                $table = $join['table'] ?? '';
                if ($table === $lastRel || self::sameWordSingularOrPlural($table, $lastRel)) {
                    $resolved = $table;
                    break;
                }
            }

            if ($resolved) {
                $qualifiedCol = "{$resolved}.{$lastCol}";
                $fieldData['colsSource'] = $qualifiedCol;
                $fieldData['colsGravar'] = false;
                // Correct colsNomeFisico to alias if it exists in the map
                if (isset($qualifiedMap[$qualifiedCol])) {
                    $fieldData['colsNomeFisico'] = $qualifiedMap[$qualifiedCol];
                }
                // Update source to the normalised version
                $source = $qualifiedCol;
                $nomeFisico = $fieldData['colsNomeFisico'];
            }
        }

        // Rule 1 — colsNomeFisico matches JOIN alias
        if (isset($aliasMap[$nomeFisico])) {
            $fieldData['colsGravar'] = false;
            // Fill colsSource only if not set or incorrect
            if (empty($source) || ! str_contains($source, '.')) {
                $fieldData['colsSource'] = $aliasMap[$nomeFisico]['column'];
            }
        }

        // Rule 2 — correct Eloquent 2-part notation "relation.column" → "table.column"
        if (! empty($source) && substr_count($source, '.') === 1) {
            [$relation, $col] = explode('.', $source, 2);
            foreach ($this->joins as $join) {
                $table = $join['table'] ?? '';
                if ($table === $relation) {
                    break; // already correct — it is table.column
                }
                if (self::sameWordSingularOrPlural($table, $relation)) {
                    $fieldData['colsSource'] = "{$table}.{$col}";
                    $fieldData['colsGravar'] = false;
                    break;
                }
            }
        }

        return $fieldData;
    }

    /**
     * A tabela e a relacao sao a mesma palavra, uma no singular e a outra no
     * plural? As regras antigas ("s" no fim) mais as do Laravel, que cobrem
     * "category" <-> "categories" e "address" <-> "addresses".
     */
    private static function sameWordSingularOrPlural(string $table, string $relation): bool
    {
        return $table === $relation.'s'
            || rtrim($table, 's') === $relation
            || $table === Str::plural($relation)
            || Str::singular($table) === $relation;
    }

    public function cancelEditField(): void
    {
        $this->formDataField = [];
        $this->editingFieldIndex = -1;
    }

    public function removeField(int $index): void
    {
        array_splice($this->formEditFields, $index, 1);
        $this->formEditFields = array_values($this->formEditFields);
    }

    public function moveFieldUp(int $index): void
    {
        if ($index <= 0 || ! isset($this->formEditFields[$index])) {
            return;
        }

        [$this->formEditFields[$index - 1], $this->formEditFields[$index]] =
            [$this->formEditFields[$index], $this->formEditFields[$index - 1]];

        $this->formEditFields = array_values($this->formEditFields);
    }

    public function moveFieldDown(int $index): void
    {
        $last = count($this->formEditFields) - 1;

        if ($index >= $last || ! isset($this->formEditFields[$index])) {
            return;
        }

        [$this->formEditFields[$index], $this->formEditFields[$index + 1]] =
            [$this->formEditFields[$index + 1], $this->formEditFields[$index]];

        $this->formEditFields = array_values($this->formEditFields);
    }

    /**
     * Reorders columns from an index array received from SortableJS.
     * Called via wire:sortable or via JS: $wire.reorderFields(newOrderArray)
     *
     * @param  array  $order  Array of indices in the new order — e.g.: [2, 0, 1, 3]
     */
    public function reorderFields(array $order): void
    {
        $reordered = [];

        foreach ($order as $index) {
            $idx = (int) $index;
            if (isset($this->formEditFields[$idx])) {
                $reordered[] = $this->formEditFields[$idx];
            }
        }

        // Ensures items not present in the new array (for safety) are kept
        if (count($reordered) === count($this->formEditFields)) {
            $this->formEditFields = $reordered;

            return;
        }

        // The list that is dragged does not show the row actions (they have
        // their own tab), so its order never names them: the data columns take
        // the new order and each action stays in the slot it had. Before, a
        // screen with one action could not have its columns reordered at all.
        $isAction = fn (array $field): bool => ($field['colsTipo'] ?? '') === 'action';
        $columns = array_values(array_filter($this->formEditFields, fn (array $field) => ! $isAction($field)));
        $dragged = array_values(array_filter($reordered, fn (array $field) => ! $isAction($field)));

        if (count($dragged) !== count($columns) || count($dragged) !== count($reordered) || count(array_unique(array_map('intval', $order))) !== count($order)) {
            return;
        }

        $next = 0;
        $this->formEditFields = array_map(function (array $field) use ($isAction, $dragged, &$next) {
            return $isAction($field) ? $field : $dragged[$next++];
        }, array_values($this->formEditFields));
    }

    // ── Actions — CRUD ─────────────────────────────────────────────────────────

    public function addAction(): void
    {
        if (empty($this->formDataAction['colsNomeLogico'])) {
            return;
        }

        // Remove empty fields so that defaults are not overwritten
        $data = array_filter($this->formDataAction, fn ($v) => $v !== '' && $v !== null);

        // actionVisibleWhen (1.70.0): the edit state is `_visibleRules` (one row
        // per rule, list values typed as "a, b") or `_visibleClass` ("@App\X").
        $when = $this->visibleWhenFromEditor();
        unset($data['_visibleRules'], $data['_visibleClass'], $data['_visibleOriginal'], $data['actionVisibleWhen']);
        if ($when !== null) {
            $data['actionVisibleWhen'] = $when;
        }
        if (($data['actionWhenHidden'] ?? 'hide') !== 'disable') {
            unset($data['actionWhenHidden'], $data['actionDisabledReason']);
        }

        $merged = array_merge([
            'actionType' => 'link',
            'actionValue' => '',
            'actionIcon' => 'bx bx-link',
            'actionColor' => 'primary',
            'actionPermission' => '',
        ], $data, [
            'colsNomeFisico' => 'id',
            'colsTipo' => 'action',
            'colsGravar' => false,
            'colsRequired' => false,
            'colsIsFilterable' => false,
        ]);

        if ($this->editingActionIndex >= 0 && isset($this->formEditFields[$this->editingActionIndex])) {
            $this->formEditFields[$this->editingActionIndex] = $merged;
        } else {
            $this->formEditFields[] = $merged;
        }

        $this->formDataAction = [];
        $this->editingActionIndex = -1;
    }

    public function editAction(int $index): void
    {
        if (! isset($this->formEditFields[$index]) || ($this->formEditFields[$index]['colsTipo'] ?? '') !== 'action') {
            return;
        }

        $this->formDataAction = $this->formEditFields[$index];
        $this->editingActionIndex = $index;

        // actionVisibleWhen → the editor's rows (1.70.0).
        $when = $this->formDataAction['actionVisibleWhen'] ?? null;
        $this->formDataAction['_visibleOriginal'] = $when;
        $this->formDataAction['_visibleClass'] = is_string($when) ? $when : '';
        $this->formDataAction['_visibleRules'] = [];
        if (is_array($when)) {
            foreach (array_is_list($when) ? $when : [$when] as $rule) {
                if (! is_array($rule)) {
                    continue;
                }
                $value = $rule['value'] ?? '';
                $this->formDataAction['_visibleRules'][] = [
                    'field' => (string) ($rule['field'] ?? ''),
                    'condition' => (string) ($rule['condition'] ?? '=='),
                    'value' => is_array($value) ? implode(', ', array_map(fn ($v) => Scalar::text($v), $value)) : Scalar::text($value),
                ];
            }
        }
    }

    /** A rule row for `actionVisibleWhen` in the action form (1.70.0). */
    public function addVisibleRule(): void
    {
        $this->formDataAction['_visibleRules'][] = ['field' => '', 'condition' => '==', 'value' => ''];
    }

    public function removeVisibleRule(int $index): void
    {
        $rules = $this->formDataAction['_visibleRules'] ?? [];
        array_splice($rules, $index, 1);
        $this->formDataAction['_visibleRules'] = array_values($rules);
    }

    /**
     * The `actionVisibleWhen` the form describes: the class when given, else
     * the complete rule rows (an `in`/`not in` value becomes a list); null
     * when there is nothing to save.
     *
     * @return string|list<array{field: string, condition: string, value: mixed}>|null
     */
    private function visibleWhenFromEditor(): string|array|null
    {
        // The React/Vue editor (and the admin API) writes `actionVisibleWhen`
        // itself: when it differs from what the action opened with, or there
        // are no editor rows, that value wins.
        $direct = $this->formDataAction['actionVisibleWhen'] ?? null;
        $edited = $direct !== ($this->formDataAction['_visibleOriginal'] ?? null);
        $hasRows = array_key_exists('_visibleRules', $this->formDataAction) || array_key_exists('_visibleClass', $this->formDataAction);
        if ($edited || ! $hasRows) {
            return self::cleanVisibleWhen($direct);
        }

        $class = trim((string) ($this->formDataAction['_visibleClass'] ?? ''));
        if ($class !== '') {
            return '@'.ltrim($class, '@');
        }

        $rules = [];
        foreach ((array) ($this->formDataAction['_visibleRules'] ?? []) as $row) {
            $field = trim((string) ($row['field'] ?? ''));
            $condition = (string) ($row['condition'] ?? '==');
            if ($field === '' || ! in_array($condition, ActionVisibility::CONDITIONS, true)) {
                continue;
            }
            $value = (string) ($row['value'] ?? '');
            $rules[] = [
                'field' => $field,
                'condition' => $condition,
                'value' => in_array($condition, ['in', 'not in'], true)
                    ? array_values(array_filter(array_map('trim', explode(',', $value)), fn ($v) => $v !== ''))
                    : $value,
            ];
        }

        return $rules === [] ? null : $rules;
    }

    /**
     * An `actionVisibleWhen` as a client sent it: "@Class", or the rules with
     * a field and a known condition ("a, b" in a list one becomes a list).
     *
     * @return string|list<array{field: string, condition: string, value: mixed}>|null
     */
    private static function cleanVisibleWhen(mixed $when): string|array|null
    {
        if (is_string($when)) {
            $when = trim($when);

            return $when === '' ? null : '@'.ltrim($when, '@');
        }
        if (! is_array($when) || $when === []) {
            return null;
        }

        $rules = [];
        foreach (array_is_list($when) ? $when : [$when] as $rule) {
            $field = is_array($rule) ? trim((string) ($rule['field'] ?? '')) : '';
            $condition = is_array($rule) ? (string) ($rule['condition'] ?? '==') : '';
            if ($field === '' || ! in_array($condition, ActionVisibility::CONDITIONS, true)) {
                continue;
            }
            $value = $rule['value'] ?? '';
            if (in_array($condition, ['in', 'not in'], true)) {
                $value = array_values(array_filter(
                    array_map(fn ($v) => trim(is_scalar($v) ? (string) $v : ''), is_array($value) ? $value : explode(',', (string) $value)),
                    fn ($v) => $v !== ''
                ));
            }
            $rules[] = ['field' => $field, 'condition' => $condition, 'value' => $value];
        }

        return $rules === [] ? null : $rules;
    }

    public function cancelEditAction(): void
    {
        $this->formDataAction = [];
        $this->editingActionIndex = -1;
    }

    public function removeAction(int $index): void
    {
        array_splice($this->formEditFields, $index, 1);
        $this->formEditFields = array_values($this->formEditFields);

        if ($this->editingActionIndex === $index) {
            $this->formDataAction = [];
            $this->editingActionIndex = -1;
        }
    }
    // ── JOINs ───────────────────────────────────────────────────────────────

    public function addJoin(): void
    {
        $table = trim($this->formDataJoin['table'] ?? '');

        if (! $table) {
            return;
        }

        // Guard: detect duplicate table
        if ($this->editingJoinIndex < 0) {
            $existingTables = array_column($this->joins, 'table');
            if (in_array($table, $existingTables)) {
                session()->flash('joinError', __('ptah::ui.cfg_join_exists', ['table' => $table]));

                return;
            }
        }

        // Normaliza o array de colunas select (remove entradas vazias)
        $selectRaw = $this->formDataJoin['selectRaw'] ?? '';
        $selectCols = [];
        foreach (explode("\n", $selectRaw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // format: "table.column:alias" or "table.column" (alias = last segment)
            if (str_contains($line, ':')) {
                [$col, $alias] = array_map('trim', explode(':', $line, 2));
            } else {
                $col = $line;
                $alias = str_replace('.', '_', $line);
            }
            if ($col) {
                $selectCols[] = ['column' => $col, 'alias' => $alias];
            }
        }

        $entry = [
            'type' => $this->formDataJoin['type'] ?? 'left',
            'table' => $table,
            'first' => trim($this->formDataJoin['first'] ?? ''),
            'second' => trim($this->formDataJoin['second'] ?? ''),
            'distinct' => (bool) ($this->formDataJoin['distinct'] ?? false),
            'select' => $selectCols,
        ];

        if ($this->editingJoinIndex >= 0 && isset($this->joins[$this->editingJoinIndex])) {
            $this->joins[$this->editingJoinIndex] = $entry;
        } else {
            $this->joins[] = $entry;
        }

        $this->formDataJoin = [];
        $this->editingJoinIndex = -1;
    }

    public function editJoin(int $index): void
    {
        if (! isset($this->joins[$index])) {
            return;
        }

        $join = $this->joins[$index];

        // Rebuild selectRaw from columns array
        $lines = [];
        foreach ($join['select'] ?? [] as $sel) {
            $lines[] = ($sel['column'] ?? '').':'.($sel['alias'] ?? '');
        }

        $this->editingJoinIndex = $index;
        $this->formDataJoin = [
            'type' => $join['type'] ?? 'left',
            'table' => $join['table'] ?? '',
            'first' => $join['first'] ?? '',
            'second' => $join['second'] ?? '',
            'distinct' => $join['distinct'] ?? false,
            'selectRaw' => implode("\n", $lines),
        ];
    }

    public function cancelEditJoin(): void
    {
        $this->formDataJoin = [];
        $this->editingJoinIndex = -1;
    }

    public function removeJoin(int $index): void
    {
        array_splice($this->joins, $index, 1);
        $this->joins = array_values($this->joins);

        if ($this->editingJoinIndex === $index) {
            $this->formDataJoin = [];
            $this->editingJoinIndex = -1;
        }
    }
    // ── CRUD notifications ───────────────────────────────────────────────────

    public function addNotificationRule(): void
    {
        $event = trim($this->formDataNotification['event'] ?? '');
        $title = trim($this->formDataNotification['title'] ?? '');

        if (! $event || ! $title) {
            return;
        }

        $entry = [
            'event' => $event,
            'audience' => $this->formDataNotification['audience'] ?? 'user',
            'audienceValue' => trim($this->formDataNotification['audienceValue'] ?? ''),
            'title' => $title,
            'body' => trim($this->formDataNotification['body'] ?? ''),
            'url' => trim($this->formDataNotification['url'] ?? ''),
            'type' => $this->formDataNotification['type'] ?? 'info',
            'category' => trim($this->formDataNotification['category'] ?? ''),
            'icon' => trim($this->formDataNotification['icon'] ?? ''),
            'actionLabel' => trim($this->formDataNotification['actionLabel'] ?? ''),
            'notifySelf' => (bool) ($this->formDataNotification['notifySelf'] ?? false),
        ];

        if ($this->editingNotificationIndex >= 0 && isset($this->notificationRules[$this->editingNotificationIndex])) {
            $this->notificationRules[$this->editingNotificationIndex] = $entry;
        } else {
            $this->notificationRules[] = $entry;
        }

        $this->formDataNotification = [];
        $this->editingNotificationIndex = -1;
    }

    public function editNotificationRule(int $index): void
    {
        if (! isset($this->notificationRules[$index])) {
            return;
        }

        $this->editingNotificationIndex = $index;
        $this->formDataNotification = $this->notificationRules[$index];
    }

    public function cancelEditNotificationRule(): void
    {
        $this->formDataNotification = [];
        $this->editingNotificationIndex = -1;
    }

    public function removeNotificationRule(int $index): void
    {
        array_splice($this->notificationRules, $index, 1);
        $this->notificationRules = array_values($this->notificationRules);

        if ($this->editingNotificationIndex === $index) {
            $this->formDataNotification = [];
            $this->editingNotificationIndex = -1;
        }
    }

    /**
     * Placeholder columns (`%column%`) the notification templates may
     * reference: savable columns without a `colsPermission` restriction, plus
     * the model's primary key (always readable — mirrors the exact allowlist
     * rule {@see CrudNotificationDispatcher::resolveTemplate()}
     * applies at dispatch time, so what the editor offers here is always safe
     * to use).
     *
     * @return array<int, string>
     */
    public function notificationPlaceholderOptions(): array
    {
        $columns = [];

        foreach ($this->formEditFields as $field) {
            $name = $field['colsNomeFisico'] ?? '';

            if ($name === '' || ($field['colsTipo'] ?? '') === 'action') {
                continue;
            }

            if (! empty($field[ColumnPermissionService::TAG])) {
                continue;
            }

            $columns[] = $name;
        }

        $primaryKey = $this->modelPrimaryKey();

        // Offer the primary key so `/orders/%id%` is possible even when the key
        // is not a configured column — unless the config restricts that very
        // column. Adding it unconditionally offered a placeholder the runtime
        // would (now) strip, i.e. the editor would advertise a leak it cannot
        // deliver; before the runtime fix it WAS the leak (review finding).
        $primaryKeyRestricted = $primaryKey !== null && collect($this->formEditFields)
            ->contains(fn ($field) => is_array($field)
                && ($field['colsNomeFisico'] ?? '') === $primaryKey
                && ! empty($field[ColumnPermissionService::TAG]));

        if ($primaryKey !== null && ! $primaryKeyRestricted && ! in_array($primaryKey, $columns, true)) {
            $columns[] = $primaryKey;
        }

        return array_values(array_unique($columns));
    }

    /**
     * True when the model does NOT use {@see SendsCrudNotifications} — shown
     * as a warning next to the rules list so a dev configuring rules for a
     * model that will never fire them notices immediately, instead of
     * silently getting zero notifications at runtime.
     */
    public function notificationTraitMissing(): bool
    {
        $class = app(ModelIntrospector::class)->resolveClass($this->model);

        if ($class === null) {
            return false;
        }

        return ! in_array(SendsCrudNotifications::class, class_uses_recursive($class), true);
    }

    /**
     * Estimated recipient count for the audience currently being edited —
     * a single COUNT query per audience type, purely informational (the
     * runtime dispatcher resolves the real recipients on its own).
     */
    public function notificationAudienceCount(): int
    {
        $audience = $this->formDataNotification['audience'] ?? '';
        $value = trim((string) ($this->formDataNotification['audienceValue'] ?? ''));

        try {
            return match ($audience) {
                'user' => $value !== '' ? 1 : 0,
                'role' => $value === '' ? 0 : $this->countActiveRoleUsers($value),
                'staff' => $this->countActiveRoleUsers(null),
                default => 0,
            };
        } catch (\Throwable) {
            return 0;
        }
    }

    private function countActiveRoleUsers(?string $roleName): int
    {
        if (! Schema::hasTable('ptah_user_roles') || ! Schema::hasTable('ptah_roles')) {
            return 0;
        }

        return UserRole::query()
            ->active()
            ->whereHas('role', function ($query) use ($roleName) {
                $query->where('is_active', true);

                if ($roleName !== null) {
                    $query->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($roleName))]);
                }
            })
            ->distinct()
            ->count('user_id');
    }

    private function modelPrimaryKey(): ?string
    {
        $class = app(ModelIntrospector::class)->resolveClass($this->model);

        if ($class === null) {
            return null;
        }

        try {
            return (new $class)->getKeyName();
        } catch (\Throwable) {
            return null;
        }
    }
    // ── Filtros personalizados — CRUD ─────────────────────────────────────────

    public function addCustomFilter(): void
    {
        if (empty($this->formDataFilter['field'])) {
            return;
        }

        $this->customFilters[] = $this->formDataFilter;
        $this->formDataFilter = [];
    }

    public function removeCustomFilter(int $index): void
    {
        array_splice($this->customFilters, $index, 1);
    }

    // ── Estilos condicionais — CRUD ───────────────────────────────────────────

    public function addConditionStyle(): void
    {
        if (empty($this->formDataStyle['field'])) {
            return;
        }

        $this->conditionStyles[] = $this->formDataStyle;
        $this->formDataStyle = [];
    }

    public function removeConditionStyle(int $index): void
    {
        array_splice($this->conditionStyles, $index, 1);
    }

    // ── Salvar ───────────────────────────────────────────────────────────────

    public function save(): void
    {
        // Authorization gate — this is the security boundary. The component is
        // reachable by name, so persistence must be denied here regardless of
        // whether the trigger UI was ever rendered.
        if (! ptah_can_manage_config()) {
            return;
        }

        $record = $this->configService->find($this->model, $this->configRoute);
        $existing = $record ? ($record->config ?? []) : [];

        try {
            $this->configService->save($this->model, $this->buildConfigArray($existing), $this->configRoute);
        } catch (ConfigValidationException $e) {
            $this->refused($e);

            return;
        }

        $this->showModal = false;
        $this->dispatch('ptah:crud-config-updated');

        session()->flash('crud-success', __('ptah::ui.cfg_saved_success'));
    }

    /**
     * A hook declaration as the editor's text field can hold it.
     *
     * The declaration is normally a string. It may also arrive as the object
     * form `{"handler": "…", "critical": true}` — tolerated by
     * `HasCrudForm::hookHandler()` — and assigning an array to a
     * `public string` property is a TypeError that takes the whole config
     * modal down before it renders. Whoever declares criticality in the object
     * form should know the editor keeps only the handler on save;
     * `lifecycleHooksCritical` is the form that round-trips.
     */
    private static function hookText(mixed $declaration): string
    {
        if (is_array($declaration)) {
            $declaration = $declaration['handler'] ?? $declaration['code'] ?? '';
        }

        return is_string($declaration) ? $declaration : '';
    }

    /**
     * The tabs and the charts, only when there is something to write: a text nobody touched
     * keeps what is stored, whatever the text cannot say of it.
     *
     * @param  array<string, mixed>  $existing
     * @return array{tabs?: array<mixed>, charts?: array<mixed>}
     */
    private function tabsForDb(array $existing): array
    {
        return (trim($this->tabsText) === trim(ListingTabs::toText($existing['tabs'] ?? null)) ? [] : ['tabs' => ListingTabs::fromText($this->tabsText)])
            + (trim($this->chartsText) === trim(ListingCharts::toText($existing['charts'] ?? null)) ? [] : ['charts' => ListingCharts::fromText($this->chartsText)]);
    }

    /** What the validator refused, told on the open editor. */
    protected function refused(ConfigValidationException $e): void
    {
        $this->dispatch('ptah-toast', title: $e->getMessage(), color: 'danger');
    }

    protected function buildConfigArray(array $existing = []): array
    {
        return array_merge($existing, [
            'displayName' => $this->displayName,
            'displayNameSingular' => trim($this->displayNameSingular) !== '' ? trim($this->displayNameSingular) : null,
            'displayNameGender' => $this->displayNameGender === 'f' ? 'f' : 'm',
            'importConfig' => array_merge($existing['importConfig'] ?? [], [
                'enabled' => $this->featureImport,
                'mode' => $this->featureImportMode === 'upsert' ? 'upsert' : 'create',
                'key' => $this->featureImportKey !== '' ? $this->featureImportKey : null,
            ]),
            'history' => ['enabled' => $this->featureHistory],
            // Merge: `exclude` e `ttlDays` vem da CLI e nao tem campo aqui.
            // Uma tela sem a chave segue o padrao do host (ptah.crud.form_draft):
            // salvar no editor so grava `enabled` quando a tela ja tinha a
            // chave ou quando a caixa difere do padrao — senao abrir e salvar
            // congelaria o padrao de hoje na tela.
            'formDraft' => (array_key_exists('enabled', (array) ($existing['formDraft'] ?? []))
                    || $this->featureFormDraft !== (bool) config('ptah.crud.form_draft', false))
                ? array_merge((array) ($existing['formDraft'] ?? []), ['enabled' => $this->featureFormDraft])
                : ((array) ($existing['formDraft'] ?? []) ?: null),
            // Same rule as formDraft: a screen that does not say follows the host.
            'conflictCheck' => (array_key_exists('enabled', (array) ($existing['conflictCheck'] ?? []))
                    || $this->featureConflictCheck !== (bool) config('ptah.crud.conflict_check', true))
                ? ['enabled' => $this->featureConflictCheck]
                : null,
            'compare' => (array_key_exists('enabled', (array) ($existing['compare'] ?? []))
                    || $this->featureCompare !== (bool) config('ptah.crud.compare', false))
                ? ['enabled' => $this->featureCompare]
                : null,
            'attachments' => ['enabled' => $this->featureAttachments],
            'kanbanConfig' => $this->kanbanField !== '' ? array_merge($existing['kanbanConfig'] ?? [], ['field' => $this->kanbanField]) : null,
            'calendarConfig' => $this->calendarStart !== ''
                ? array_merge($existing['calendarConfig'] ?? [], ['start' => $this->calendarStart, 'end' => $this->calendarEnd !== '' ? $this->calendarEnd : null])
                : null,
            'crud' => $existing['crud'] ?? $this->model,
            'configLinkLinha' => $this->configLinkLinha,
            'urlFiltersTitle' => trim($this->urlFiltersTitle) !== '' ? trim($this->urlFiltersTitle) : null,
            ...$this->tabsForDb($existing),
            'tableClass' => $this->tableClass,
            'theadClass' => $this->theadClass,
            'cols' => $this->formatFieldsForDb(),
            'totalizadores' => $this->buildTotalizadores($existing['totalizadores'] ?? []),
            'customFilters' => array_values($this->customFilters),
            'contitionStyles' => array_values($this->conditionStyles),
            'joins' => array_values($this->joins),
            // Merge, nao substituicao: `permissions.history`, `.attachments`,
            // `.import` e as gates gravadas pela CLI nao tem campo no editor, e
            // salvar a tela as apagava em silencio.
            // (`identifier` e a chave legada da 1.6: o editor a migra para
            // `permissionIdentifier` e ela nao pode sobreviver ao merge.)
            'permissions' => array_merge(array_diff_key($existing['permissions'] ?? [], ['identifier' => true]), [
                'create' => $this->permissionCreate ?: null,
                'edit' => $this->permissionEdit ?: null,
                'delete' => $this->permissionDelete ?: null,
                'export' => $this->permissionExport ?: null,
                'restore' => $this->permissionRestore ?: null,
                'showCreateButton' => $this->showCreateButton,
                'showEditButton' => $this->showEditButton,
                'showDeleteButton' => $this->showDeleteButton,
                'showTrashButton' => $this->showTrashButton,
                'permissionIdentifier' => $this->permissionIdentifier ?: $this->getDefaultPermissionIdentifier(),
            ]),
            'cacheStrategy' => [
                'enabled' => $this->cacheEnabled,
                'ttl' => $this->cacheTtl,
                'tags' => $existing['cacheStrategy']['tags'] ?? [],
            ],
            'exportConfig' => array_merge($existing['exportConfig'] ?? [], [
                'enabled' => true,
                'asyncThreshold' => $this->exportAsyncThreshold,
                'maxRows' => $this->exportMaxRows,
                'orientation' => $this->exportOrientation,
                'formats' => ['excel', 'pdf'],
                'chunkSize' => 500,
                'notificationChannel' => 'database',
                // Fase 3 — "grande volume": no UI toggle yet, so just carry the
                // existing value forward (default off — opt-in only).
                'asyncExport' => array_merge(
                    ['enabled' => false, 'excel' => true, 'pdf' => false],
                    $existing['exportConfig']['asyncExport'] ?? []
                ),
            ]),
            'uiPreferences' => array_merge($existing['uiPreferences'] ?? [], [
                'compactMode' => $this->uiCompactMode,
                'stickyHeader' => $this->uiStickyHeader,
                'copyCell' => $this->uiCopyCell,
                'highlightOnHover' => $existing['uiPreferences']['highlightOnHover'] ?? true,
            ]),
            'broadcast' => [
                'enabled' => $this->broadcastEnabled,
                'channel' => $this->broadcastChannel ?: null,
                'event' => $this->broadcastEvent ?: null,
                'type' => array_key_exists($this->broadcastType, BroadcastListener::TYPES) ? $this->broadcastType : 'public',
                'perCompany' => $this->broadcastPerCompany,
            ],
            'groupBy' => $this->groupBy ?: null,
            'groupBreak' => $this->groupBreak ?: null,
            'groupBreakPeriod' => in_array($this->groupBreakPeriod, ['day', 'month', 'year'], true) ? $this->groupBreakPeriod : null,
            'masterDetail' => ($this->detailModel && $this->detailForeignKey)
                ? array_replace(
                    $existing['masterDetail'] ?? [],
                    [0 => [
                        'model' => $this->detailModel,
                        'foreignKey' => $this->detailForeignKey,
                        'title' => $this->detailTitle ?: null,
                    ]],
                )
                : null,
            'lifecycleHooks' => [
                'beforeCreate' => $this->hookBeforeCreate ?: null,
                'afterCreate' => $this->hookAfterCreate ?: null,
                'beforeUpdate' => $this->hookBeforeUpdate ?: null,
                'afterUpdate' => $this->hookAfterUpdate ?: null,
                'beforeDelete' => $this->hookBeforeDelete ?: null,
                'afterDelete' => $this->hookAfterDelete ?: null,
            ],
            'notifications' => [
                'rules' => array_values($this->notificationRules),
            ],
        ]);
    }

    /**
     * `totalizadores` from the Totalizer sub-tab (1.50.0) — see the load side.
     * A total configured outside the editor on a field it does not list (CLI,
     * JSON import) is kept.
     *
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    protected function buildTotalizadores(array $existing): array
    {
        $editorFields = [];
        $columns = [];
        foreach ($this->formEditFields as $field) {
            $name = (string) ($field['colsNomeFisico'] ?? '');
            if ($name === '') {
                continue;
            }
            $editorFields[$name] = true;
            if (! empty($field['totalizadorEnabled'])) {
                $columns[] = ['field' => $name, 'aggregate' => strtolower((string) ($field['totalizadorType'] ?? 'sum'))];
            }
        }
        foreach ((array) ($existing['columns'] ?? []) as $tot) {
            if (is_array($tot) && ! empty($tot['field']) && ! isset($editorFields[(string) $tot['field']])) {
                $columns[] = $tot;
            }
        }

        return array_merge($existing, ['enabled' => $columns !== [], 'columns' => $columns]);
    }

    protected function formatFieldsForDb(): array
    {
        $fields = $this->formEditFields;

        foreach ($fields as &$field) {
            // Per-column totalizer keys are editor state only (1.50.0): the
            // runtime reads `totalizadores.columns`, built by buildTotalizadores().
            unset($field['totalizadorEnabled'], $field['totalizadorType'], $field['totalizadorFormat'], $field['totalizadorLabel']);

            // Converts colsSelect string "k;v;;k2;v2" → associative array
            if (
                isset($field['colsSelect'])
                && is_string($field['colsSelect'])
                && ($field['colsTipo'] ?? '') === 'select'
            ) {
                $field['colsSelect'] = $this->parseColsSelect($field['colsSelect']);
                // The json column re-orders a map's keys (MySQL, PostgreSQL's
                // jsonb): the order the person chose goes alongside (1.69.3).
                $field['colsSelectOrder'] = array_values(array_map(fn ($v) => Scalar::text($v), $field['colsSelect']));
            }

            // Second trap for an empty `colsPermission` tag — the first is
            // ColumnPermissionService::extractKey() treating a blank string
            // as "public" at read time. Dropping it here too keeps a saved
            // config from carrying a meaningless empty key around forever.
            if (
                array_key_exists(ColumnPermissionService::TAG, $field)
                && is_string($field[ColumnPermissionService::TAG])
                && trim($field[ColumnPermissionService::TAG]) === ''
            ) {
                unset($field[ColumnPermissionService::TAG]);
            }

            if (in_array($field['colsTipo'] ?? '', ['searchdropdown', 'manytomany'], true)) {
                $field = $this->normalizeSdField($field);
            }
        }

        return $fields;
    }

    /**
     * Rewrites legacy SearchDropdown editor keys (colsSDMode/colsSDValueField/
     * colsSDLabelField/colsSDOrderBy) to the canonical ones the runtime
     * (HasCrudSearchDropdown::sdSettings()) reads, and composes colsSDModel
     * from colsSDService + colsSDServiceMethod when in service mode (the UI
     * never binds colsSDModel directly for that mode). Legacy keys are left
     * in place — sdSettings() already falls back to reading them — so this
     * is purely additive, never destructive of existing data.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    protected function normalizeSdField(array $field): array
    {
        if (
            empty($field['colsSDTipo'])
            && ! empty($field['colsSDMode'])
            && in_array($field['colsSDMode'], ['model', 'service'], true)
        ) {
            $field['colsSDTipo'] = $field['colsSDMode'];
        }

        if (empty($field['colsSDValor']) && ! empty($field['colsSDValueField'])) {
            $field['colsSDValor'] = $field['colsSDValueField'];
        }

        if (empty($field['colsSDLabel']) && ! empty($field['colsSDLabelField'])) {
            $field['colsSDLabel'] = $field['colsSDLabelField'];
        }

        if (empty($field['colsSDOrder']) && ! empty($field['colsSDOrderBy'])) {
            $field['colsSDOrder'] = $field['colsSDOrderBy'];
        }

        if (
            ($field['colsSDTipo'] ?? '') === 'service'
            && ! empty($field['colsSDService'])
            && ! empty($field['colsSDServiceMethod'])
        ) {
            $field['colsSDModel'] = rtrim((string) $field['colsSDService'], '\\/').'\\'.$field['colsSDServiceMethod'];
        }

        return $field;
    }

    /**
     * Parses the editable colsSelect string "label;value;;label2;value2" back
     * into the associative array [label => value] used everywhere else.
     * Shared by the save path and the form preview so the two never diverge.
     *
     * @return array<string, string>
     */
    protected function parseColsSelect(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        $map = [];
        foreach (explode(';;', $raw) as $pair) {
            $parts = explode(';', $pair, 2);
            if (count($parts) === 2 && $parts[0] !== '') {
                $map[$parts[0]] = $parts[1];
            }
        }

        return $map;
    }

    protected function getDefaultPermissionIdentifier(): string
    {
        // e.g.: 'Purchase/Order/SalesOrders' → 'pageSalesOrders'
        return 'page'.class_basename(str_replace('/', '\\', $this->model));
    }
}
