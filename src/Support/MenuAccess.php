<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Ptah\Http\Middleware\PtahMaster;
use Ptah\Http\Middleware\PtahPermission;
use Ptah\Models\CrudConfig;
use Ptah\Services\Permission\PermissionService;
use Throwable;

/**
 * Hides from the navigation menu what the signed-in user cannot open (1.67.0).
 *
 * The menu used to show every item and let the screen answer 403. The filter
 * runs on the tree AFTER it is built (MenuResolver::tree()), per user — the
 * cached tree of the `menus` table stays shared and is never filtered before
 * it is cached, so one user's menu cannot leak into another's.
 *
 * Which permission guards the screen behind a link is read from where the
 * screen is actually enforced, in this order of authority:
 *
 *   1. an explicit `permission` key on the item (`'key'` or `'key,action'`,
 *      the parameters of `ptah.can`) — it wins over everything below;
 *   2. the route the link's URL resolves to, through the router: a
 *      `ptah.can:key,action` middleware (the action defaults to `read`) and
 *      `ptah.master` are the very locks that answer 403;
 *   3. the CrudConfig whose `route` is the link's path: its
 *      `permissions.permissionIdentifier` is what the BaseCrud screen checks
 *      with `read` before it draws anything.
 *
 * A link with none of the three is left alone: unknown is not forbidden. So
 * is an external URL, a `#`, and a guest. A group is dropped when it lost
 * every child to the filter, never for being empty to begin with.
 *
 * Active only where the screens themselves enforce permissions
 * (CrudPermission::active(): the `ptah` driver with the permissions module on,
 * or the `gate` driver). A MASTER sees everything under the `ptah` driver.
 * Any failure while deciding leaves the menu whole (and reports it): a
 * navigation that breaks the page is worse than a link that answers 403.
 *
 * Bound as a scoped singleton: the lookups that do not depend on the user
 * (route, CrudConfig) are made once per request.
 */
final class MenuAccess
{
    /** @var array<string, array{master: bool, must: list<array{0: string, 1: string}>, screens: list<string>}|null> */
    private array $requirements = [];

    /** @var array<string, list<string>> CrudConfig route => its permissionIdentifier values */
    private array $screens = [];

    /**
     * @param  array<int, array<string, mixed>>  $tree
     * @return array<int, array<string, mixed>>
     */
    public function filter(array $tree): array
    {
        try {
            if (! $this->enforced()) {
                return $tree;
            }

            $this->loadScreens($tree);

            return $this->prune($tree);
        } catch (Throwable $e) {
            report($e);

            return $tree;
        }
    }

    /**
     * Whether the signed-in user may open the screen behind this URL (the
     * `colsRelacaoLink` of a column, 1.73.0): the same answer the menu gives.
     */
    public function allowsUrl(string $url): bool
    {
        return $this->filter([['url' => $url]]) !== [];
    }

    private function enforced(): bool
    {
        if (! CrudPermission::active() || ! auth()->check()) {
            return false;
        }

        // Under the ACL driver MASTER passes every check: nothing to hide.
        return ! (CrudPermission::driver() === CrudPermission::PTAH && $this->permissions()->isMaster());
    }

    /**
     * @param  array<int, mixed>  $nodes
     * @return array<int, mixed>
     */
    private function prune(array $nodes): array
    {
        $out = [];

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                $out[] = $node;

                continue;
            }

            $explicit = $this->explicit($node);
            if ($explicit !== null && ! $this->can($explicit[0], $explicit[1])) {
                continue;
            }

            $children = $node['children'] ?? null;

            if (is_array($children) && $children !== []) {
                $kept = $this->prune($children);
                if ($kept === []) {
                    continue;
                }
                $node['children'] = $kept;
            } elseif ($explicit === null && ! $this->urlAllowed($node)) {
                continue;
            }

            $out[] = $node;
        }

        return $out;
    }

    /**
     * The item's own `permission` key: `[key, action]`, or null when it has none.
     *
     * @param  array<string, mixed>  $node
     * @return array{0: string, 1: string}|null
     */
    private function explicit(array $node): ?array
    {
        $raw = $node['permission'] ?? null;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $parts = array_map('trim', explode(',', $raw));

        return [$parts[0], ($parts[1] ?? '') !== '' ? $parts[1] : 'read'];
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function urlAllowed(array $node): bool
    {
        $url = trim((string) ($node['url'] ?? ''));
        $need = $url === '' || $url === '#' ? null : $this->requirementsFor($url);

        if ($need === null) {
            return true;
        }

        if ($need['master'] && ! $this->permissions()->isMaster()) {
            return false;
        }

        foreach ($need['must'] as [$key, $action]) {
            if (! $this->permissions()->checkQuietly(null, $key, $action)) {
                return false;
            }
        }

        // A page with several screens answers 403 as soon as one refuses, but
        // a CrudConfig row may be left over from a screen no longer on the
        // page: hide it only when the user cannot read ANY of them.
        if ($need['screens'] !== []) {
            foreach ($need['screens'] as $key) {
                if ($this->can($key, 'read')) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    /**
     * What the URL's screen demands, or null when nothing is known about it.
     *
     * @return array{master: bool, must: list<array{0: string, 1: string}>, screens: list<string>}|null
     */
    private function requirementsFor(string $url): ?array
    {
        if (! array_key_exists($url, $this->requirements)) {
            $this->requirements[$url] = $this->resolve($url);
        }

        return $this->requirements[$url];
    }

    /**
     * @return array{master: bool, must: list<array{0: string, 1: string}>, screens: list<string>}|null
     */
    private function resolve(string $url): ?array
    {
        $path = $this->localPath($url);
        if ($path === null) {
            return null;
        }

        $master = false;
        $must = [];

        // ptah.can / ptah.master are ptah's ACL locks: they only mean something
        // with the permissions module on.
        if (config('ptah.modules.permissions')) {
            foreach ($this->routeMiddleware($path) as $middleware) {
                [$name, $params] = array_pad(explode(':', $middleware, 2), 2, '');

                if ($name === 'ptah.master' || $name === PtahMaster::class) {
                    $master = true;
                } elseif (($name === 'ptah.can' || $name === PtahPermission::class) && trim($params) !== '') {
                    $parts = array_map('trim', explode(',', $params));
                    $must[] = [$parts[0], ($parts[1] ?? '') !== '' ? $parts[1] : 'read'];
                }
            }
        }

        $screens = $this->screens[trim($path, '/')] ?? [];

        if (! $master && $must === [] && $screens === []) {
            return null;
        }

        return ['master' => $master, 'must' => $must, 'screens' => $screens];
    }

    /**
     * The path of a URL that points at this application, or null for an
     * external one (another host, `mailto:`, `tel:`…), which is never hidden.
     */
    private function localPath(string $url): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || (isset($parts['scheme']) && ! isset($parts['host']))) {
            return null;
        }

        if (isset($parts['host']) && strcasecmp($parts['host'], request()->getHost()) !== 0) {
            return null;
        }

        return $parts['path'] ?? '/';
    }

    /**
     * The middleware of the route a GET to this path reaches (no route, no
     * middleware: the link stays).
     *
     * @return list<string>
     */
    private function routeMiddleware(string $path): array
    {
        try {
            $route = app('router')->getRoutes()->match(
                Request::create(request()->getSchemeAndHttpHost().'/'.ltrim($path, '/'), 'GET')
            );
        } catch (Throwable) {
            return [];
        }

        return array_values(array_filter($route->gatherMiddleware(), 'is_string'));
    }

    /**
     * One query for every link of the tree: the CrudConfig rows whose `route`
     * is the path of a link, and the `permissionIdentifier` each declares.
     *
     * @param  array<int, mixed>  $nodes
     */
    private function loadScreens(array $nodes): void
    {
        $paths = [];
        $this->collectPaths($nodes, $paths);
        $paths = array_values(array_filter(array_unique($paths), fn (string $p): bool => ! array_key_exists($p, $this->screens)));

        if ($paths === []) {
            return;
        }

        foreach ($paths as $path) {
            $this->screens[$path] = [];
        }

        foreach (CrudConfig::query()->whereIn('route', $paths)->get(['route', 'config']) as $row) {
            $key = $row->config['permissions']['permissionIdentifier'] ?? null;
            $route = (string) $row->route;

            if (is_string($key) && $key !== '' && ! in_array($key, $this->screens[$route], true)) {
                $this->screens[$route][] = $key;
            }
        }
    }

    /**
     * @param  array<int, mixed>  $nodes
     * @param  list<string>  $paths
     */
    private function collectPaths(array $nodes, array &$paths): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if (is_array($node['children'] ?? null) && $node['children'] !== []) {
                $this->collectPaths($node['children'], $paths);

                continue;
            }

            $url = trim((string) ($node['url'] ?? ''));
            $path = $url === '' || $url === '#' || $this->explicit($node) !== null ? null : $this->localPath($url);

            if ($path !== null && trim($path, '/') !== '') {
                $paths[] = trim($path, '/');
            }
        }
    }

    /**
     * The screen's own check: ptah's ACL, or the Gate (CrudPermission), the
     * same one BaseCrud answers its 403 with. Without audit side effects.
     */
    private function can(string $key, string $action): bool
    {
        if (CrudPermission::driver() === CrudPermission::GATE) {
            return CrudPermission::allows($key, $action);
        }

        return $this->permissions()->checkQuietly(null, $key, $action);
    }

    private function permissions(): PermissionService
    {
        return app(PermissionService::class);
    }
}
