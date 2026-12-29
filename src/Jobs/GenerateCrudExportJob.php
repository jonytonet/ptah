<?php

declare(strict_types=1);

namespace Ptah\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Ptah\Contracts\PdfRenderer;
use Ptah\Exceptions\PdfDriverUnavailableException;
use Ptah\Exports\CrudExport;
use Ptah\Models\Export;
use Ptah\Services\Export\ExportAuthorizer;
use Ptah\Services\Permission\ColumnPermissionService;
use Ptah\Support\CrudJoins;
use Ptah\Support\ExportCell;
use Ptah\Support\ExportIds;
use Ptah\Support\Pdf\PdfDocumentSpec;
use Ptah\Support\PdfExportLayout;

/**
 * Generates the file for a queued BaseCrud export (Fase 3 — "grande volume").
 *
 * HasCrudExport::queueExport() already resolved the filtered/sorted ids via
 * the SAME buildBaseQuery()/applyGroupingAndSort() the listing uses and
 * stored them, together with the RESOLVED model FQCN (never a client-writable
 * raw value — see queueExport()), in Export::$payload. This job NEVER
 * rebuilds the listing query; it only re-fetches those exact ids. Before
 * touching the query or writing anything, it re-runs the same allowlist +
 * permission gate the synchronous download() enforces (ExportAuthorizer) — a
 * stale/forged/tampered Export row must never reach file generation.
 */
class GenerateCrudExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * At most 2 attempts — a failed export (bad write, disk error) is rarely
     * transient enough to benefit from more retries, and letting large-file
     * jobs retry indefinitely would defeat the point of "grande volume".
     */
    public int $tries = 2;

    /**
     * Generous ceiling for large exports. Requires the worker's queue driver
     * to support timeouts (e.g. the pcntl extension) — harmless otherwise.
     */
    public int $timeout = 600;

    public function __construct(public int $exportId) {}

    public function backoff(): int
    {
        return 30;
    }

    public function handle(): void
    {
        $export = Export::find($this->exportId);

        if (! $export || ($export->expires_at && $export->expires_at->isPast())) {
            return;
        }

        $payload = $export->payload;
        $modelClass = (string) ($payload['model'] ?? '');

        // The payload always stores the RESOLVED FQCN (queueExport()), so no
        // namespace-guessing is needed here — just confirm it is still a real,
        // loadable Eloquent model (code can change between queueing and the
        // worker picking the job up).
        if ($modelClass === '' || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            $this->markFailed($export, (string) __('ptah::ui.export_failed_model', ['model' => $modelClass]));

            return;
        }

        // Defence in depth: same allowlist + ptah_can('read') gate as
        // ExportController::download() — never generate a file for a model
        // that is not (or no longer) an authorised Ptah CRUD.
        //
        // A worker has no request/session: auth()->id() and the active-company
        // session key are both empty here, so the gate must be told explicitly
        // WHO owns this export (and in which company) rather than defaulting to
        // an ambient context that will never exist in a queue worker. Without
        // this, every queued export would be denied regardless of the owner's
        // actual permissions — see GenerateCrudExportJobTest.
        $reason = (new ExportAuthorizer)->reasonDenied($modelClass, $export->user_id, $export->company_id);

        if ($reason !== null) {
            $this->markFailed($export, $reason);

            return;
        }

        // Re-authorize the column list at file-generation time — never trust
        // the permission baked into $payload['columns'] at queueExport()
        // time: a grant revoked between dispatch() and the worker actually
        // picking this job up must still exclude the column (authorization
        // is never frozen — see ColumnPermissionService::filterExportColumns()).
        $columns = app(ColumnPermissionService::class)->filterExportColumns(
            $payload['columns'] ?? [],
            $export->user_id,
            $export->company_id,
        );

        // Fail-closed: an empty column list must never reach CrudExport/the
        // PDF view, both of which treat "no columns configured" as "export
        // every attribute" (see CrudExport::headings()/map() and
        // exports/pdf.blade.php) — exactly what an owner denied on every
        // column would otherwise still get.
        if ($columns === []) {
            $this->markFailed($export, (string) __('ptah::ui.export_failed_no_columns'));

            return;
        }

        $export->status = 'processing';
        $export->save();

        $modelInstance = new $modelClass;
        $pk = $modelInstance->getKeyName();
        $ids = $payload['ids'] ?? [];
        $format = (string) ($payload['format'] ?? 'excel');

        $query = $modelClass::query();
        CrudJoins::apply($query, $modelInstance, (array) ($payload['joins'] ?? []));
        ExportIds::constrain($query, $modelInstance->getTable().'.'.$pk, $ids);
        $query->with(ExportCell::relations($columns, $modelInstance));

        // Same order as ExportController::download(): the listing's, carried
        // by the ids (1.67.7); without ids, the primary sort.
        if (! ExportCell::orderByIds($query, $modelInstance->getTable().'.'.$pk, $ids)) {
            $order = (string) ($payload['order'] ?? $pk);
            $direction = strtoupper((string) ($payload['direction'] ?? 'DESC')) === 'ASC' ? 'asc' : 'desc';
            if (Schema::hasColumn($modelInstance->getTable(), $order)) {
                $query->orderBy($modelInstance->getTable().'.'.$order, $direction);
            }
        }

        $rows = (clone $query)->reorder()->count();

        $disk = (string) config('ptah.export.disk', 'local');
        $basePath = trim((string) config('ptah.export.path', 'ptah-exports'), '/');
        // O id do export no nome: com so model + segundo, dois exports da mesma
        // tela no mesmo segundo gravavam o MESMO arquivo, e o dono de um baixava
        // os dados do outro (o gate confere o registro, nao o arquivo) —
        // auditoria de 28/09/2026, 1.41.7. O sufixo aleatorio fecha o palpite.
        $fileName = Str::slug(class_basename($modelClass)).'-'.$export->getKey().'-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(8));
        $extension = $format === 'pdf' ? 'pdf' : 'xlsx';
        $path = $basePath.'/'.$fileName.'.'.$extension;

        if ($format === 'pdf') {
            try {
                $renderer = app(PdfRenderer::class);
            } catch (PdfDriverUnavailableException $e) {
                $this->markFailed($export, $e->getMessage());

                return;
            }

            $renderer->store($query, $path, $disk, new PdfDocumentSpec(
                $columns,
                trim((string) ($payload['title'] ?? '')) ?: class_basename($modelClass),
                PdfExportLayout::orientation($payload['orientation'] ?? null, count($columns)),
            ));
        } else {
            Excel::store(new CrudExport($query, $columns), $path, $disk);
        }

        $export->status = 'done';
        $export->file_disk = $disk;
        $export->file_path = $path;
        $export->rows = $rows;
        $export->expires_at = now()->addHours((int) config('ptah.export.ttl_hours', 48));
        $export->save();
    }

    /**
     * Called by the queue worker once the job has exhausted its retries.
     */
    public function failed(\Throwable $e): void
    {
        $export = Export::find($this->exportId);

        if ($export) {
            // O erro aparece para o dono do export: SQL/valores de um erro de banco so em debug.
            $this->markFailed(
                $export,
                $e instanceof \PDOException && ! config('app.debug') ? trans('ptah::ui.export_error_generic') : $e->getMessage()
            );
        }
    }

    private function markFailed(Export $export, string $message): void
    {
        $export->status = 'failed';
        $export->error = $message;
        $export->save();
    }
}
