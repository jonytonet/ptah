<?php

declare(strict_types=1);

namespace Ptah\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Ptah\Support\Impersonation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses a route while somebody is inside another person's account. Registered
 * as 'ptah.own-account', for the application's own sensitive pages (API
 * tokens, signatures, payments). ptah's profile is locked already.
 */
class PtahOwnAccount
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (Impersonation::active()) {
            $message = trans('ptah::ui.impersonate_locked');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'error' => 'impersonating'], Response::HTTP_FORBIDDEN);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
