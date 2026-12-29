<?php

declare(strict_types=1);

namespace Ptah\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ptah\Support\GlobalSearch;

/** The records of the search of the top bar (1.73.0). */
class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(GlobalSearch::enabled(), 404);
        $term = $request->query('q');

        return response()->json(['data' => GlobalSearch::run($request, is_string($term) ? $term : '')]);
    }
}
