<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Ptah\Jobs\GenerateCrudExportJob;
use Ptah\Models\Export;
use Ptah\Services\Permission\ColumnPermissionService;
use Ptah\Support\ExportCell;
use Ptah\Support\ExportOwner;
use Ptah\Support\Pdf\PdfDriver;
use Ptah\Support\ServerOnly;

/**
 * Handles synchronous and asynchronous data export.
 */
trait HasCrudExport
{
    // ── Export ─────────────────────────────────────────────────────────────────

    /**
     * Exports the CURRENT filtered listing. Like the print screen, the component
     * builds the query via the shared buildBaseQuery()/applyGroupingAndSort() — so
     * the export honours the exact same search / filters / company scope as the
     * table — collects the ordered ids up to exportConfig.maxRows, and hands a
     * short-lived, user-scoped token to the download controller (which resolves the
     * model server-side and generates the file). The client never names a model or
     * reapplies filters, which is what closed the old ?model=User hole and the
     * "export ignores filters" drift.
     */
    public function export(string $format = 'excel'): void
    {
        $exportConfig = $this->crudConfig['exportConfig'] ?? [];

        if (empty($exportConfig['enabled'])) {
            return;
        }

        // Read gate (see HasCrudForm::authorizeCrudAction / BaseCrud::render()):
        // export reads the exact same rows the listing shows — gating render()
        // alone would still let this action hand out every row while read=false.
        if (! $this->authorizeCrudAction('read') || ! $this->crudConfigAllows('export')) {
            return;
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        [$query, $joinedTables] = $this->buildBaseQuery($modelInstance);
        $this->applyGroupingAndSort($query, $modelInstance, $joinedTables);

        // exportConfig.asyncThreshold (1.50.0 — written by the editor, read by
        // nothing): above it, the export goes to the queue on its own. Only
        // when a real queue exists — queueExport() falls back to this method
        // without one, which would loop.
        $threshold = (int) ($exportConfig['asyncThreshold'] ?? 0);
        if ($threshold > 0 && $this->asyncFormatAllowed($format) && $this->hasRealExportQueue()
            && (clone $query)->toBase()->getCountForPagination() > $threshold) {
            $this->queueExport($format);

            return;
        }

        $maxRows = (int) ($exportConfig['maxRows'] ?? 5000);
        $pk = $modelInstance->getKeyName();

        // pluck on the RESULT collection (not the query) so a group-by/join SELECT
        // is not overwritten; the maxRows cap bounds the fetch (same as print).
        $ids = $query->limit($maxRows)->get()->pluck($pk)->all();

        $this->dispatchExportDownload($ids, $format);
        $this->exportStatus = '';
        $this->showExportMenu = false;
    }

    /**
     * Exports only the selected rows (bulk export) through the same token flow.
     *
     * selectedRows is a client-writable property (row checkboxes), so it is
     * intersected with buildBaseQuery() — the same company/locked-filter/
     * search/filter scope the listing itself uses — before being handed to the
     * export token. Without this, a forged selectedRows could export ids
     * belonging to another company or outside a master/detail lock (IDOR),
     * even though the listing that produced the checkboxes was correctly
     * scoped.
     */
    public function bulkExport(string $format = 'excel'): void
    {
        if (empty($this->selectedRows)) {
            return;
        }

        // Read gate — see export() above.
        if (! $this->authorizeCrudAction('read') || ! $this->crudConfigAllows('export')) {
            return;
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        [$query, $joinedTables] = $this->buildBaseQuery($modelInstance);
        // The selection leaves in the listing's order (1.67.7), and its key is
        // qualified: with a JOIN a bare `id` is ambiguous.
        $this->applyGroupingAndSort($query, $modelInstance, $joinedTables);
        $pk = $modelInstance->getKeyName();
        // O mesmo teto do export normal: `selectedRows` e do cliente, e toda a
        // tabela selecionada gerava um PDF sincrono sem limite (1.41.11).
        $maxRows = (int) (($this->crudConfig['exportConfig'] ?? [])['maxRows'] ?? 5000);
        $ids = $query->whereIn($modelInstance->getTable().'.'.$pk, $this->selectedRows)->limit(max(1, $maxRows))->get()->pluck($pk)->all();

        if (empty($ids)) {
            return;
        }

        $this->dispatchExportDownload($ids, $format);
    }

    /**
     * Caches a user-scoped export payload (model + ordered ids + visible columns
     * + sort) under a one-time token and tells the browser to open the download.
     *
     * @param  array<int, int|string>  $ids
     */
    protected function dispatchExportDownload(array $ids, string $format): void
    {
        $payload = [
            'version' => 1,
            'userId' => Auth::id(),
            // O guard do dono: user_id sozinho confundia identidades de guards
            // diferentes com o mesmo id (1.41.10).
            'guard' => ExportOwner::guard(),
            'model' => $this->model,
            'ids' => array_values($ids),
            'columns' => $this->getVisibleColumnsForExport(),
            'order' => $this->sort,
            'direction' => $this->direction,
            'format' => $format,
            'orientation' => $this->crudConfig['exportConfig']['orientation'] ?? null,
            // The screen's JOINs (1.50.0): without them every joined column
            // left the file empty.
            'joins' => $this->crudConfig['joins'] ?? [],
            // The PDF title is the screen's name, and its totals come from the
            // screen's config (its route's, not the model's first row) (1.67.7).
            'title' => $this->exportTitle(),
            'configRoute' => $this->configRoute,
        ];

        $token = (string) Str::uuid();
        Cache::put('ptah:export:'.$token, $payload, now()->addMinutes(10));

        $this->showExportMenu = false;
        $this->dispatch('ptah:export-download', url: route('ptah.export.download', ['token' => $token]));
    }

    // ── Async export (Fase 3 — "grande volume") ──────────────────────────────

    /**
     * Queues the CURRENT filtered listing for background generation instead of
     * building the file inline. The component still resolves the filtered/
     * sorted ids via buildBaseQuery()/applyGroupingAndSort() — the same source
     * of truth as the synchronous export — and only hands them, already
     * resolved, to GenerateCrudExportJob; the job never rebuilds the query.
     *
     * Opt-in per CRUD (exportConfig.asyncExport.enabled, default false) and
     * degrades to the synchronous export when there is no real queue backend
     * or the ptah_exports table has not been migrated yet, so a misconfigured
     * install never leaves the user with a request that is queued but never
     * processed.
     */
    /**
     * May this format go to the queue (1.50.0)? `asyncExport.enabled`, then
     * per format: `excel` defaults on, `pdf` off — `asyncExport.excel/pdf`
     * were written and never read; only Excel was ever offered.
     */
    protected function asyncFormatAllowed(string $format): bool
    {
        $async = $this->crudConfig['exportConfig']['asyncExport'] ?? [];

        if (empty($async['enabled'])) {
            return false;
        }

        return match ($format) {
            'excel' => ($async['excel'] ?? true) !== false,
            'pdf' => ! empty($async['pdf']),
            default => false,
        };
    }

    protected function hasRealExportQueue(): bool
    {
        return config('queue.default') !== 'sync' && Schema::hasTable('ptah_exports');
    }

    public function queueExport(string $format = 'excel'): void
    {
        $exportConfig = $this->crudConfig['exportConfig'] ?? [];

        if (empty($exportConfig['enabled']) || ! $this->asyncFormatAllowed($format)) {
            return;
        }

        // Read gate — see export() above.
        if (! $this->authorizeCrudAction('read') || ! $this->crudConfigAllows('export')) {
            return;
        }

        if (! $this->hasRealExportQueue()) {
            $this->export($format);
            $this->dispatch('ptah-toast', title: trans('ptah::ui.export_degraded_toast'), color: 'warn');

            return;
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        [$query, $joinedTables] = $this->buildBaseQuery($modelInstance);
        $this->applyGroupingAndSort($query, $modelInstance, $joinedTables);

        $pk = $modelInstance->getKeyName();

        // The dompdf PDF stays bounded by exportConfig.maxRows (it builds the
        // whole document in memory). Excel and the FPDF PDF honour
        // ptah.export.async_max_rows (0 = no limit): the job streams the rows,
        // so a thousand-page file is the point of the queue. The synchronous
        // export keeps exportConfig.maxRows either way (request time).
        $maxRows = $format === 'pdf' && PdfDriver::name() === PdfDriver::DOMPDF
            ? (int) ($exportConfig['maxRows'] ?? 5000)
            : (int) config('ptah.export.async_max_rows', 0);

        if ($maxRows > 0) {
            $query->limit($maxRows);
        }

        // Select just the PK — no need to hydrate full Eloquent models (with
        // every visible column, casts, mutators…) just to collect ids. This is
        // exactly the "large volume" case the sync export's ->get() would
        // strain on. Safe with group-by/joins too: Eloquent's pluck() only
        // overrides the SELECT when the query has none yet — an existing
        // custom select (groupBy's aliased id, a join's extra columns) is left
        // alone and its already-selected pk column is simply extracted.
        $ids = $query->pluck($pk)->all();

        // The model that ACTUALLY produced these ids — resolved server-side via
        // buildBaseQuery()/resolveEloquentModel(), never the raw, client-
        // writable $this->model. Storing $this->model directly here would let
        // a forged request record ids from one model while naming a different
        // one for the job to query — a cross-model data leak. get_class() also
        // gives GenerateCrudExportJob a concrete, directly loadable FQCN with
        // no namespace-guessing needed.
        $resolvedModelClass = get_class($modelInstance);

        $exportRecord = Export::create([
            'user_id' => Auth::id(),
            'company_id' => $this->companyFilter,
            'model' => $resolvedModelClass,
            'route' => request()->path(),
            'format' => $format,
            'status' => 'queued',
            'payload' => $this->buildExportPayload($ids, $format, $resolvedModelClass),
        ]);

        GenerateCrudExportJob::dispatch($exportRecord->id);

        $this->showExportMenu = false;
        $this->dispatch('ptah-toast', title: trans('ptah::ui.export_queued_toast'), color: 'success');
    }

    /**
     * Builds the snapshot GenerateCrudExportJob consumes to generate the file
     * from an already-filtered/sorted set of ids. Same shape as
     * dispatchExportDownload()'s payload, plus route/companyId — the job has
     * no live component/session to fall back on, so both travel explicitly.
     *
     * $modelClass MUST be the resolved model (get_class($this->resolveEloquentModel()))
     * that produced $ids — never the raw $this->model — see queueExport().
     *
     * @param  array<int, int|string>  $ids
     * @return array{version: int, userId: int|null, model: string, route: string, companyId: int|null, ids: array<int, int|string>, columns: array<int, array{field: string, label: string, type: string}>, order: string, direction: string, format: string}
     */
    #[ServerOnly]
    public function buildExportPayload(array $ids, string $format, string $modelClass): array
    {
        return [
            'version' => 1,
            'userId' => Auth::id(),
            // O guard do dono: user_id sozinho confundia identidades de guards
            // diferentes com o mesmo id (1.41.10).
            'guard' => ExportOwner::guard(),
            'model' => $modelClass,
            'route' => request()->path(),
            'companyId' => $this->companyFilter ?: null,
            'ids' => array_values($ids),
            'columns' => $this->getVisibleColumnsForExport(),
            'order' => $this->sort,
            'direction' => $this->direction,
            'format' => $format,
            'orientation' => $this->crudConfig['exportConfig']['orientation'] ?? null,
            // The screen's JOINs (1.50.0): without them every joined column
            // left the file empty.
            'joins' => $this->crudConfig['joins'] ?? [],
            // The PDF title is the screen's name, and its totals come from the
            // screen's config (its route's, not the model's first row) (1.67.7).
            'title' => $this->exportTitle(),
            'configRoute' => $this->configRoute,
        ];
    }

    // ── Print screen ─────────────────────────────────────────────────────────

    /**
     * Builds a print-ready snapshot of the CURRENT filtered listing (all rows up
     * to exportConfig.maxRows, no pagination), renders every cell with the same
     * formatCell() the table uses, computes totals, caches the payload under a
     * short-lived token and tells the browser to open the print window.
     *
     * The query is built by the shared buildBaseQuery()/applyGroupingAndSort(),
     * so the printout reflects exactly the same filters/search/company scope as
     * the listing — the controller only displays the cached payload.
     */
    public function printView(): void
    {
        $exportConfig = $this->crudConfig['exportConfig'] ?? [];

        // Same gate as export — the print button lives in the export menu.
        if (empty($exportConfig['enabled'])) {
            return;
        }

        // Read gate — see export() above.
        if (! $this->authorizeCrudAction('read') || ! $this->crudConfigAllows('export')) {
            return;
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        [$query, $joinedTables] = $this->buildBaseQuery($modelInstance);
        $this->applyGroupingAndSort($query, $modelInstance, $joinedTables);

        $maxRows = (int) ($exportConfig['maxRows'] ?? 5000);

        // Fetch one extra row to detect truncation without a separate count()
        // (count() is unreliable with GROUP BY).
        $records = $query->limit($maxRows + 1)->get();
        $truncated = $records->count() > $maxRows;
        if ($truncated) {
            $records = $records->take($maxRows);
        }

        // Visible, non-action columns (same set the table shows).
        $columns = [];
        foreach ($this->getVisibleColumns() as $col) {
            if (($col['colsTipo'] ?? '') === 'action') {
                continue;
            }
            $columns[] = $col;
        }

        // Totals keyed by physical column name (respect the active filters).
        // Called as a method (not the computed property) to recompute against the
        // current filter state without relying on Livewire's per-request cache.
        $totals = $this->totalizadoresItems();

        // Pre-render rows: each cell as the same HTML the listing produces.
        $renderedRows = [];
        foreach ($records as $row) {
            $cells = [];
            foreach ($columns as $col) {
                $cells[] = $this->formatCell($col, $row);
            }
            $renderedRows[] = [
                'cells' => $cells,
                'style' => $this->getRowStyle($row),
            ];
        }

        // Column descriptors + formatted total under each column.
        $columnDescriptors = [];
        foreach ($columns as $col) {
            $field = $col['colsNomeFisico'] ?? '';
            // Todos os totais do campo (soma E media): com mais de um, cada
            // valor leva o nome do que ele e — como no rodape da tela.
            $here = array_values(array_filter($totals, fn (array $t) => $t['field'] === $field && $t['value'] !== null));
            $parts = array_map(fn (array $t) => (count($here) > 1 ? trans('ptah::ui.export_'.$t['aggregate']).' ' : '')
                .$this->formatTotalForColumn($col, $t['value'], $t['aggregate']), $here);
            $columnDescriptors[] = [
                'label' => $col['colsNomeLogico'] ?? $field,
                'field' => $field,
                'align' => $col['colsAlign'] ?? 'text-start',
                'total' => $parts !== [] ? implode(' · ', $parts) : null,
            ];
        }

        $payload = [
            'version' => 1,
            'userId' => Auth::id(),
            // O guard do dono: user_id sozinho confundia identidades de guards
            // diferentes com o mesmo id (1.41.10).
            'guard' => ExportOwner::guard(),
            'model' => $this->model,
            'title' => $this->crudConfig['displayName']
                ?? $this->crudConfig['crud']
                ?? class_basename(str_replace('/', '\\', $this->model)),
            'columns' => $columnDescriptors,
            'rows' => $renderedRows,
            'filters' => $this->buildPrintFilterSummary(),
            'totalRecords' => $records->count(),
            'truncated' => $truncated,
            'maxRows' => $maxRows,
            'generatedAt' => now()->format('d/m/Y H:i:s'),
        ];

        $token = (string) Str::uuid();
        Cache::put('ptah:print:'.$token, $payload, now()->addMinutes(10));

        $this->showExportMenu = false;

        // The browser opens the print route in a new tab (see base-crud view).
        $this->dispatch('ptah:open-print', url: route('ptah.print', ['token' => $token]));
    }

    /**
     * Human-readable summary of the active filters, for the print header.
     *
     * @return array<int, array{label: string, value: string}>
     */
    protected function buildPrintFilterSummary(): array
    {
        $summary = [];

        if ($this->search !== '') {
            $summary[] = ['label' => trans('ptah::ui.search_placeholder'), 'value' => $this->search];
        }

        // textFilter already holds the active filter badges ([{label, value}]).
        foreach ($this->textFilter as $badge) {
            $summary[] = [
                'label' => (string) ($badge['label'] ?? ''),
                'value' => (string) ($badge['value'] ?? ''),
            ];
        }

        return $summary;
    }

    /**
     * Formats a totalizador value the same way the listing footer does:
     * currency renderers/helpers → "R$ 1.234,56", numeric otherwise.
     */
    protected function formatTotalForColumn(array $col, mixed $value, string $aggregate = 'sum'): string
    {
        if ($value === null) {
            return '';
        }

        // Uma contagem nunca e dinheiro, mesmo sob a coluna de valor.
        $isCurrency = $aggregate !== 'count' && (($col['colsHelper'] ?? '') === 'currencyFormat'
            || ($col['colsRenderer'] ?? '') === 'money');

        if ($isCurrency) {
            return trans('ptah::ui.currency_prefix')
                .number_format(
                    (float) $value,
                    2,
                    trans('ptah::ui.number_dec_point'),
                    trans('ptah::ui.number_thousands'),
                );
        }

        if (is_numeric($value)) {
            $decimals = ((float) $value == (int) $value) ? 0 : 2;

            return number_format(
                (float) $value,
                $decimals,
                trans('ptah::ui.number_dec_point'),
                trans('ptah::ui.number_thousands'),
            );
        }

        return (string) $value;
    }

    /**
     * Retorna apenas as colunas visíveis (não-action) para exportação
     *
     * Carries the column's `colsPermission` key forward as `permission` (only
     * when non-empty) so the token/queued payload can be RE-authorized at
     * file-generation time (ColumnPermissionService::filterExportColumns(),
     * called from ExportController::download() and
     * GenerateCrudExportJob::handle()) instead of trusting a gate applied only
     * once, here, at dispatch time. Absent key = public column — unchanged
     * for every screen with no `colsPermission` tag anywhere.
     */
    /** The screen's name for the file: `displayName`, else the model's base name. */
    protected function exportTitle(): string
    {
        $name = trim((string) ($this->crudConfig['displayName'] ?? ''));

        return $name !== '' ? $name : class_basename(str_replace('/', '\\', (string) $this->model));
    }

    protected function getVisibleColumnsForExport(): array
    {
        $visibleCols = $this->getVisibleColumns();

        $exportColumns = [];

        foreach ($visibleCols as $col) {
            $tipo = $col['colsTipo'] ?? '';

            // Ignorar colunas de ação — e de senha: o export levaria o hash (1.48.0)
            if ($tipo === 'action' || $tipo === 'password') {
                continue;
            }

            // The relation path and the select options: the file shows what
            // the cell shows, not the stored id/value (1.67.7).
            $exportColumn = [
                'field' => $col['colsNomeFisico'] ?? '',
                'label' => $col['colsNomeLogico'] ?? '',
                'type' => $tipo,
            ] + ExportCell::describe($col);

            // A money column kept in cents leaves in currency units (1.57.0).
            if (($col['colsRenderer'] ?? '') === 'money' && $this->ptahBool($col['colsRendererCents'] ?? false)) {
                $exportColumn['cents'] = true;
            }

            $permission = $col[ColumnPermissionService::TAG] ?? null;
            if (is_string($permission) && trim($permission) !== '') {
                $exportColumn['permission'] = trim($permission);
            }

            $exportColumns[] = $exportColumn;
        }

        return $exportColumns;
    }
}
