<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Ptah\Models\PermissionAudit;
use Ptah\Services\Company\CompanyService;
use RuntimeException;

/**
 * Enter as another user (1.74.0) — to see what a person sees, and help them.
 *
 * Off by default (`ptah.impersonation.enabled`). A MASTER may start it, or
 * whoever was granted `read` on the object `ptah.impersonate`. Never as a
 * MASTER, never as oneself, never from inside another impersonation, and only
 * as a user the Users screen may show (`user_query_scope`). It asks for a
 * reason; start and end go to the permission audit, whatever
 * `ptah.permissions.audit` says, and the record history keeps both people.
 *
 * The session is the only state: who is really there, and what of theirs
 * comes back at the end.
 */
final class Impersonation
{
    public const SESSION = 'ptah.impersonation';

    public const PERMISSION = 'ptah.impersonate';

    /** The key of the second person in the `changes` of a record history entry: [id, name]. */
    public const HISTORY_KEY = '@by';

    public const REASON_MAX = 500;

    public static function enabled(): bool
    {
        return (bool) config('ptah.impersonation.enabled', false)
            && (bool) config('ptah.modules.permissions', false)
            // The user then comes from the application's own session key, which ptah does not write.
            && blank(config('ptah.permissions.user_session_key'))
            && self::guard() instanceof SessionGuard;
    }

    /**
     * Who is really there, while somebody is inside another account.
     *
     * @return array{id: int|string, name: string, guard: string, user_id: int|string, user_name: string, company: mixed}|null
     */
    public static function current(): ?array
    {
        if (! app()->bound('session')) {
            return null;
        }

        $state = Session::get(self::SESSION);

        // Only while the session still belongs to the account that was entered.
        return is_array($state) && isset($state['id'], $state['user_id'], $state['guard'])
            && (string) Auth::guard($state['guard'])->id() === (string) $state['user_id'] ? $state : null;
    }

    public static function active(): bool
    {
        return self::current() !== null;
    }

    /** Whether the signed-in user may enter as somebody else. */
    public static function allowed(): bool
    {
        return self::enabled() && ! self::active() && Auth::check()
            && (ptah_is_master() || ptah_can(self::PERMISSION, 'read'));
    }

    /** Whether they may enter as this user (the button of the Users screen). */
    public static function allowedFor(Model $user): bool
    {
        return self::allowed() && (string) $user->getKey() !== (string) Auth::id() && ! ptah_is_master($user->getKey());
    }

    /**
     * Enters. The caller has checked allowed(); a user that may not be entered
     * throws with the sentence for the screen.
     */
    public static function start(Model&Authenticatable $user, string $reason): void
    {
        if (! self::allowedFor($user)) {
            self::audit('impersonate_start', $user, $reason, 'denied');

            throw new RuntimeException(trans('ptah::ui.impersonate_refused'));
        }

        $guard = self::guard();
        $me = $guard->user();
        $companyKey = self::companyKey();

        self::audit('impersonate_start', $user, $reason, 'granted');

        $state = [
            'id' => $guard->id(),
            'name' => (string) ($me->name ?? ''),
            'guard' => Auth::getDefaultDriver(),
            'user_id' => $user->getAuthIdentifier(),
            'user_name' => (string) ($user->getAttribute('name') ?? ''),
            'company' => Session::get($companyKey),
        ];

        self::switchTo($guard, $user, null);
        Session::put(self::SESSION, $state);

        // As in the sign-in: without a company, the roles of one do not count, and the first screen may answer 403.
        app(CompanyService::class)->initSession();
    }

    /**
     * Goes back. True when the first account is signed in again; false when it
     * no longer exists, and nobody is.
     */
    public static function stop(): bool
    {
        $state = self::current();
        if ($state === null) {
            return Auth::check();
        }

        /** @var SessionGuard $guard enabled() accepts no other. */
        $guard = Auth::guard($state['guard']);
        self::end($state);

        $me = $guard->getProvider()->retrieveById($state['id']);
        if ($me === null) {
            self::logout($guard);
            Session::invalidate();
            Session::regenerateToken();

            return false;
        }

        self::switchTo($guard, $me, $state['company'] ?? null);

        return true;
    }

    /**
     * Signs out. Inside another account only of this browser: the full one
     * changes the remember token, and the person entered would have to sign in
     * again on every device of theirs.
     */
    public static function logout(StatefulGuard $guard): void
    {
        if ($guard instanceof SessionGuard && (self::active() || $guard->guest())) {
            $guard->logoutCurrentDevice();

            return;
        }

        $guard->logout();
    }

    /** Closes the audit when the person signs out from inside the other account. */
    public static function signedOut(): void
    {
        $state = app()->bound('session') ? Session::get(self::SESSION) : null;
        if (is_array($state) && isset($state['id'], $state['user_id'])) {
            self::end($state);
        }
    }

    /**
     * The user the Users screen may show, by id — null outside its scope.
     */
    public static function find(int|string $id): (Model&Authenticatable)|null
    {
        $users = self::users();
        // PostgreSQL refuses a text in a bigint column: such an id is nobody.
        if ($users === null || ($users->getModel()->getKeyType() === 'int' && ! preg_match('/^\d{1,18}$/', (string) $id))) {
            return null;
        }
        $user = $users->find($id);

        return $user instanceof Authenticatable ? $user : null;
    }

    /** Where the two forms post to. */
    public static function url(string $action): ?string
    {
        $name = $action === 'stop' ? 'ptah.impersonation.stop' : 'ptah.impersonation.start';

        return Route::has($name) ? route($name, absolute: false) : null;
    }

    private static function guard(): mixed
    {
        return Auth::guard();
    }

    private static function companyKey(): string
    {
        return (string) config('ptah.permissions.company_session_key', 'ptah_company_id');
    }

    private static function users(): ?Builder
    {
        $model = config('ptah.permissions.user_model', 'App\\Models\\User');
        if (! is_string($model) || ! class_exists($model)) {
            return null;
        }

        $query = $model::query();
        $scope = config('ptah.permissions.user_query_scope');
        if (is_string($scope) && class_exists($scope)) {
            $query->withGlobalScope('ptah_user_scope', new $scope);
        }

        return $query;
    }

    /**
     * Signs another user into the session without the `Login` event: it is not
     * a sign-in of that person ("last login" and the like must not change).
     */
    private static function switchTo(SessionGuard $guard, Authenticatable $user, mixed $company): void
    {
        $driver = Auth::getDefaultDriver();

        // AuthenticateSession signs out when the hash is of somebody else's password; without it, it stores a new one.
        Session::forget([self::SESSION, self::companyKey(), 'password_hash_'.$driver, 'auth.password_confirmed_at', 'url.intended']);
        if ($company !== null) {
            Session::put(self::companyKey(), $company);
        }

        Session::put($guard->getName(), $user->getAuthIdentifier());
        // A new id for the session, and a new token: what was open before does not act for the other person.
        Session::migrate(true);
        Session::regenerateToken();
        $guard->setUser($user);
    }

    /** @param  array<string, mixed>  $state */
    private static function end(array $state): void
    {
        self::write('impersonate_stop', $state['id'], $state['user_id'], (string) ($state['user_name'] ?? ''), null, 'granted');
        Session::forget(self::SESSION);
    }

    private static function audit(string $action, Model $user, string $reason, string $result): void
    {
        self::write($action, Auth::id(), $user->getKey(), (string) ($user->getAttribute('name') ?? ''), $reason, $result);
    }

    /** Not optional: without this row nobody may enter, so a failure goes up. */
    private static function write(string $action, mixed $by, mixed $userId, string $userName, ?string $reason, string $result): void
    {
        PermissionAudit::create([
            'user_id' => $by,
            'company_id' => ptah_company_id() ?: null,
            'resource_key' => self::PERMISSION,
            'action' => $action,
            'result' => $result,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'context' => array_filter(['user_id' => $userId, 'user_name' => $userName, 'reason' => $reason], fn (mixed $value): bool => $value !== null),
        ]);
    }

    /** What the audit screen says about one of these entries: "Maria (#5): the reason". */
    public static function describe(PermissionAudit $row): ?string
    {
        $context = $row->getAttribute('context');
        if ($row->getAttribute('resource_key') !== self::PERMISSION || ! is_array($context) || ! isset($context['user_id'])) {
            return null;
        }

        $name = trim(($context['user_name'] ?? '').' (#'.$context['user_id'].')');

        return isset($context['reason']) ? $name.': '.$context['reason'] : $name;
    }
}
