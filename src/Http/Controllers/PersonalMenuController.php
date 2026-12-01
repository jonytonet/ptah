<?php

declare(strict_types=1);

namespace Ptah\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ptah\Support\MenuResolver;
use Ptah\Support\PersonalMenu;

/**
 * Saves the signed-in user's own menu (1.65.0): the order, the favorites and
 * the folders, checked against the menu they see. The same route for the
 * Livewire sidebar and the React and Vue layouts.
 */
class PersonalMenuController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        abort_unless(PersonalMenu::enabled(), 404);

        $layer = PersonalMenu::save((array) $request->json()->all(), MenuResolver::tree());

        return response()->json(['data' => $layer]);
    }
}
