<?php

declare(strict_types=1);

namespace Ptah\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ptah\Crud\CrudRuntime;
use Ptah\Crud\CrudRuntimeResolver;

/**
 * The headless CRUD API (1.59.0): the BaseCrud over JSON, for a React, Vue
 * or any other client. See Ptah\Crud\CrudRuntime — it is the same engine as
 * the Livewire screen.
 *
 * Every action re-checks the screen's permissions here (403) before the
 * engine checks them again where it always did.
 */
class CrudApiController extends Controller
{
    public function __construct(private readonly CrudRuntimeResolver $resolver) {}

    public function schema(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen);

        return response()->json($crud->schema());
    }

    public function index(Request $request, string $screen): JsonResponse
    {
        // restore: reopen where the user left (saved search, filters, page).
        // remember: save what this request applied, for the next reopening.
        $crud = $this->runtime($request, $screen, restore: $request->boolean('restore'));

        return response()->json(
            $crud->remember($request->boolean('remember'))->applyState($request->query())->listing()
        );
    }

    public function preferences(Request $request, string $screen): JsonResponse
    {
        return response()->json($this->runtime($request, $screen, restore: true)->preferences());
    }

    public function updatePreferences(Request $request, string $screen): JsonResponse
    {
        // restore: the saved search/filters are part of the same record and
        // must survive a change of columns.
        $crud = $this->runtime($request, $screen, restore: true);

        return response()->json($crud->updatePreferences($request->all())->preferences());
    }

    public function saveFilter(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen, restore: true);
        $filters = $request->input('filters', []);

        return response()->json(
            $crud->saveFilter((string) $request->input('name', ''), is_array($filters) ? $filters : [])->preferences()
        );
    }

    public function forgetFilter(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen, restore: true);

        return response()->json($crud->forgetFilter((string) $request->input('name', ''))->preferences());
    }

    public function show(Request $request, string $screen, int $id): JsonResponse
    {
        $crud = $this->runtime($request, $screen);

        $record = $crud->record($id);
        abort_if($record === null, 404);

        return response()->json($record);
    }

    /** The defaults of a new record's form. */
    public function create(Request $request, string $screen): JsonResponse
    {
        return response()->json($this->runtime($request, $screen, 'canCreate')->blank());
    }

    /** A record copied into a new form — nothing is saved. */
    public function duplicate(Request $request, string $screen, int $id): JsonResponse
    {
        $record = $this->runtime($request, $screen, 'canCreate')->duplicate($id);
        abort_if($record === null, 404);

        return response()->json($record);
    }

    /** Options of a searchdropdown field (form) or filter. */
    public function lookup(Request $request, string $screen, string $field): JsonResponse
    {
        $crud = $this->runtime($request, $screen);
        $context = $request->input('context', []);

        return response()->json(['data' => $crud->lookup(
            $field,
            trim((string) $request->input('q', '')),
            is_array($context) ? $context : [],
            $request->boolean('filter'),
        )]);
    }

    public function bulk(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen);
        $ids = $request->input('ids', []);

        $result = $crud->applyState((array) $request->input('state', []))
            ->bulk((string) $request->input('action', ''), is_array($ids) ? $ids : []);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /** The charts over the listing (1.75.1), for the state of the query: asked after the records. */
    public function charts(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen);
        abort_if($crud->listingCharts() === [], 404);

        return response()->json(['data' => $crud->applyState($request->query())->chartsData()]);
    }

    /** 2 to 10 records of the listing side by side (1.73.0): POST {ids, state}. */
    public function compare(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen);
        abort_unless($crud->compareEnabled(), 403, trans('ptah::ui.crud_permission_denied'));

        $ids = $request->input('ids', []);
        $comparison = $crud->applyState((array) $request->input('state', []))->comparison(is_array($ids) ? $ids : []);

        return $comparison === null
            ? response()->json(['message' => trans('ptah::ui.compare_choose', ['min' => $crud::COMPARE_MIN, 'max' => $crud::COMPARE_MAX])], 422)
            : response()->json($comparison);
    }

    public function export(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen, 'canExport');
        $ids = $request->input('ids', []);

        // The listing state decides WHICH rows: the same search and filters.
        $result = $crud->applyState((array) $request->input('state', []))
            ->exportListing((string) $request->input('format', 'excel'), is_array($ids) ? $ids : []);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function store(Request $request, string $screen): JsonResponse
    {
        $crud = $this->runtime($request, $screen, 'canCreate');

        $result = $crud->store($this->data($request), $this->files($request));

        return response()->json($result, $result['ok'] ? 201 : 422);
    }

    public function update(Request $request, string $screen, int $id): JsonResponse
    {
        $crud = $this->runtime($request, $screen, 'canUpdate');

        $base = $request->input('base');
        $base = is_string($base) ? json_decode($base, true) : $base;

        $result = $crud->update($id, $this->data($request), $this->files($request), is_array($base) ? $base : []);

        if ($result === null) {
            // The form was open and the record went away: say it on the form.
            abort_unless(is_array($base) && $base !== [], 404);

            return response()->json([
                'ok' => false, 'id' => null, 'errors' => ['_general' => trans('ptah::ui.crud_record_gone')],
                'messages' => [], 'redirect' => null,
            ], 404);
        }

        return response()->json($result, match (true) {
            $result['ok'] => 200,
            isset($result['conflicts']) => 409,
            default => 422,
        });
    }

    public function destroy(Request $request, string $screen, int $id): JsonResponse
    {
        $crud = $this->runtime($request, $screen, 'canDelete');
        // A record that does not exist (or is out of scope) is a 404, as in
        // show/update — it was a 422 with no message at all (1.67.6).
        abort_unless($crud->exists($id), 404);

        $result = $crud->destroy($id);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function restore(Request $request, string $screen, int $id): JsonResponse
    {
        $crud = $this->runtime($request, $screen, 'canRestore');

        $result = $crud->restore($id);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /** The engine for this screen and request, or the refusal — see CrudRuntimeResolver. */
    private function runtime(Request $request, string $screen, ?string $ability = null, bool $restore = false): CrudRuntime
    {
        return $this->resolver->resolve($request, $screen, $ability, $restore);
    }

    /**
     * The form data: `data` as an object (JSON), or as a JSON string in a
     * multipart request that also carries files.
     *
     * @return array<string, mixed>
     */
    private function data(Request $request): array
    {
        $data = $request->input('data', []);

        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        return is_array($data) ? $data : [];
    }

    /** @return array<array-key, mixed> uploads keyed by field */
    private function files(Request $request): array
    {
        $files = $request->file('files', []);

        return is_array($files) ? $files : [];
    }
}
