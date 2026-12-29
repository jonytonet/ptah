<?php

declare(strict_types=1);

namespace Ptah\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Ptah\Support\Impersonation;
use RuntimeException;

/**
 * Enter as another user, and go back (1.74.0) — the same two addresses for
 * the Livewire form and for the React and Vue stacks (JSON).
 */
class ImpersonationController extends Controller
{
    public function start(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless(Impersonation::enabled(), 404);
        abort_unless(Impersonation::allowed(), 403, trans('ptah::ui.permission_denied'));

        [$id, $reason] = array_map(fn (string $key): string => is_scalar($value = $request->input($key)) ? trim((string) $value) : '', ['user_id', 'reason']);

        $user = Impersonation::find($id);
        abort_if($user === null, 404);

        if ($reason === '' || mb_strlen($reason) > Impersonation::REASON_MAX) {
            return $this->refused($request, trans('ptah::ui.impersonate_reason_required', ['max' => Impersonation::REASON_MAX]));
        }

        try {
            Impersonation::start($user, $reason);
        } catch (RuntimeException $e) {
            return $this->refused($request, $e->getMessage());
        }

        return $this->go($request, (string) config('ptah.auth.home', '/dashboard'));
    }

    public function stop(Request $request): JsonResponse|RedirectResponse
    {
        $home = (string) config('ptah.auth.home', '/dashboard');
        if (! Impersonation::stop()) {
            return $this->go($request, Route::has('ptah.auth.login') ? route('ptah.auth.login', absolute: false) : '/');
        }

        return $this->go($request, ptah_is_master() && Route::has('ptah.acl.users') ? route('ptah.acl.users', absolute: false) : $home);
    }

    private function go(Request $request, string $url): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['ok' => true, 'redirect' => $url]) : redirect()->to($url);
    }

    private function refused(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message, 'errors' => ['reason' => [$message]]], 422)
            : back()->withErrors(['reason' => $message]);
    }
}
