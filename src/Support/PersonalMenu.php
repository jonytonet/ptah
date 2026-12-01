<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Support\Facades\Cache;
use Ptah\Models\UserPreference;
use Throwable;

/**
 * Each user's own order of the menu (1.65.0): a layer over the menu everyone
 * sees, saved in user_preferences under `menu.personal`.
 *
 * The layer never copies the menu. It holds only what differs from it:
 *
 *   order      parent key => the keys of its children, in the person's order
 *              ('_root' for the top level). Siblings only: an item never
 *              leaves its group.
 *   favorites  'l:<key>' (a link) or 'f:<folder>' (a personal folder), in order.
 *   folders    folder id => {name, items: [link keys]}.
 *
 * Applying it never adds anything: a key the menu no longer has (removed,
 * switched off, not shown to this user) is dropped, and what the menu gained
 * since the person saved comes after their order, where it was by default.
 */
final class PersonalMenu
{
    public const PREFERENCE = 'menu.personal';

    public const ROOT = '_root';

    private const MAX_FAVORITES = 40;

    private const MAX_FOLDERS = 12;

    private const MAX_FOLDER_NAME = 40;

    /** @var array<string, array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}> */
    private static array $loaded = [];

    public static function enabled(): bool
    {
        return (bool) config('ptah.menu.personal', false) && PtahGuard::id() !== null;
    }

    /**
     * The key that names a node in the layer: its database id, else its url,
     * else (a group from the config driver) its label.
     *
     * @param  array<string, mixed>  $node
     */
    public static function key(array $node): string
    {
        if (isset($node['id']) && (is_int($node['id']) || (is_string($node['id']) && $node['id'] !== ''))) {
            return 'm'.$node['id'];
        }
        $url = trim((string) ($node['url'] ?? ''));
        if ($url !== '' && $url !== '#') {
            return 'u:'.$url;
        }

        return 'g:'.trim((string) ($node['label'] ?? $node['text'] ?? ''));
    }

    /**
     * The signed-in user's layer, read once per request and cached per user.
     *
     * @return array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}
     */
    public static function layer(): array
    {
        $id = PtahGuard::id();
        if ($id === null) {
            return self::empty();
        }
        $cacheKey = self::cacheKey($id);

        return self::$loaded[$cacheKey] ??= self::shape(Cache::remember($cacheKey, 3600, static function () use ($id): array {
            try {
                $raw = UserPreference::get($id, self::PREFERENCE, []);
            } catch (Throwable) {
                // No user_preferences table yet: the default menu.
                return [];
            }

            return is_array($raw) ? $raw : [];
        }));
    }

    /**
     * Saves the layer the client sent, checked against the menu this user sees.
     * An empty layer removes the preference (back to the default menu).
     *
     * @param  array<array-key, mixed>  $raw
     * @param  array<int, array<string, mixed>>  $tree
     * @return array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}
     */
    public static function save(array $raw, array $tree): array
    {
        $id = PtahGuard::id();
        $layer = self::sanitize($raw, $tree);
        if ($id === null) {
            return $layer;
        }

        if (self::isEmpty($layer)) {
            UserPreference::remove($id, self::PREFERENCE);
        } else {
            UserPreference::set($id, self::PREFERENCE, $layer, 'menu');
        }
        Cache::forget(self::cacheKey($id));
        unset(self::$loaded[self::cacheKey($id)]);

        return $layer;
    }

    /**
     * The tree in this user's order, and their favorites resolved to nodes.
     *
     * @param  array<int, array<string, mixed>>  $tree
     * @param  array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}|null  $layer
     * @return array{tree: array<int, array<string, mixed>>, favorites: list<array<string, mixed>>}
     */
    public static function apply(array $tree, ?array $layer = null): array
    {
        $layer ??= self::layer();
        $tree = self::keyed($tree);
        if (self::isEmpty($layer)) {
            return ['tree' => $tree, 'favorites' => []];
        }

        $tree = self::reorder($tree, self::ROOT, $layer['order']);
        $links = self::links($tree);

        $favorites = [];
        foreach ($layer['favorites'] as $entry) {
            if (str_starts_with($entry, 'l:')) {
                $node = $links[substr($entry, 2)] ?? null;
                if ($node !== null) {
                    $favorites[] = ['type' => 'link', 'key' => $node['ptah_key'], 'node' => $node];
                }

                continue;
            }
            $fid = substr($entry, 2);
            $folder = $layer['folders'][$fid] ?? null;
            if ($folder === null) {
                continue;
            }
            $favorites[] = [
                'type' => 'folder',
                'key' => $fid,
                'name' => $folder['name'],
                'items' => array_values(array_filter(array_map(static fn (string $k) => $links[$k] ?? null, $folder['items']))),
            ];
        }

        return ['tree' => $tree, 'favorites' => $favorites];
    }

    /**
     * @param  array<array-key, mixed>  $raw
     * @param  array<int, array<string, mixed>>  $tree
     * @return array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}
     */
    public static function sanitize(array $raw, array $tree): array
    {
        $tree = self::keyed($tree);
        $siblings = [];
        self::siblings($tree, self::ROOT, $siblings);
        $links = self::links($tree);

        $order = [];
        foreach ((array) ($raw['order'] ?? []) as $parent => $keys) {
            if (! is_string($parent) || ! isset($siblings[$parent]) || ! is_array($keys)) {
                continue;
            }
            $keep = array_values(array_unique(array_filter($keys, static fn ($k) => is_string($k) && in_array($k, $siblings[$parent], true))));
            // The default order saves nothing.
            if ($keep !== [] && $keep !== array_slice($siblings[$parent], 0, count($keep))) {
                $order[$parent] = $keep;
            }
        }

        $folders = [];
        foreach ((array) ($raw['folders'] ?? []) as $fid => $folder) {
            if (count($folders) >= self::MAX_FOLDERS || ! is_string($fid) || ! preg_match('/^[A-Za-z0-9_-]{1,24}$/', $fid) || ! is_array($folder)) {
                continue;
            }
            $name = trim(strip_tags((string) ($folder['name'] ?? '')));
            $name = mb_substr($name !== '' ? $name : 'Pasta', 0, self::MAX_FOLDER_NAME);
            $items = array_values(array_unique(array_filter((array) ($folder['items'] ?? []), static fn ($k) => is_string($k) && isset($links[$k]))));
            $folders[$fid] = ['name' => $name, 'items' => array_slice($items, 0, self::MAX_FAVORITES)];
        }

        $favorites = [];
        $inFolders = array_merge([], ...array_map(static fn (array $f) => $f['items'], array_values($folders)));
        foreach ((array) ($raw['favorites'] ?? []) as $entry) {
            if (! is_string($entry) || count($favorites) >= self::MAX_FAVORITES + self::MAX_FOLDERS) {
                continue;
            }
            $ok = (str_starts_with($entry, 'l:') && isset($links[substr($entry, 2)]) && ! in_array(substr($entry, 2), $inFolders, true))
                || (str_starts_with($entry, 'f:') && isset($folders[substr($entry, 2)]));
            if ($ok && ! in_array($entry, $favorites, true)) {
                $favorites[] = $entry;
            }
        }
        // A folder that is not listed is not shown: keep only the listed ones.
        $folders = array_filter($folders, static fn (string $fid) => in_array('f:'.$fid, $favorites, true), ARRAY_FILTER_USE_KEY);

        return ['order' => $order, 'favorites' => $favorites, 'folders' => $folders];
    }

    /**
     * @param  array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}  $layer
     */
    public static function isEmpty(array $layer): bool
    {
        return $layer['order'] === [] && $layer['favorites'] === [] && $layer['folders'] === [];
    }

    /** Forgets what this request read (tests switch users within one process). */
    public static function flush(): void
    {
        self::$loaded = [];
    }

    /**
     * @return array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}
     */
    private static function empty(): array
    {
        return ['order' => [], 'favorites' => [], 'folders' => []];
    }

    /**
     * What came out of the database, in the layer's shape (it was sanitized on save).
     *
     * @param  array<array-key, mixed>  $raw
     * @return array{order: array<string, list<string>>, favorites: list<string>, folders: array<string, array{name: string, items: list<string>}>}
     */
    private static function shape(array $raw): array
    {
        $order = [];
        foreach ((array) ($raw['order'] ?? []) as $p => $keys) {
            if (is_string($p) && is_array($keys)) {
                $order[$p] = array_values(array_filter($keys, 'is_string'));
            }
        }
        $folders = [];
        foreach ((array) ($raw['folders'] ?? []) as $fid => $f) {
            if (is_string($fid) && is_array($f)) {
                $folders[$fid] = ['name' => (string) ($f['name'] ?? ''), 'items' => array_values(array_filter((array) ($f['items'] ?? []), 'is_string'))];
            }
        }

        return [
            'order' => $order,
            'favorites' => array_values(array_filter((array) ($raw['favorites'] ?? []), 'is_string')),
            'folders' => $folders,
        ];
    }

    private static function cacheKey(int|string $id): string
    {
        return 'ptah_menu_personal_'.$id;
    }

    /**
     * Stamps every node with its key (`ptah_key`), the handle the client sends back.
     *
     * @param  array<array-key, mixed>  $nodes  from config or the database — checked here
     * @return array<int, array<string, mixed>>
     */
    private static function keyed(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $node['ptah_key'] = self::key($node);
            $node['children'] = self::keyed(is_array($node['children'] ?? null) ? $node['children'] : []);
            $out[] = $node;
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, list<string>>  $order
     * @return array<int, array<string, mixed>>
     */
    private static function reorder(array $nodes, string $parent, array $order): array
    {
        foreach ($nodes as $i => $node) {
            if (($node['children'] ?? []) !== []) {
                $nodes[$i]['children'] = self::reorder($node['children'], (string) $node['ptah_key'], $order);
            }
        }
        $mine = $order[$parent] ?? [];
        if ($mine === []) {
            return $nodes;
        }
        $rank = array_flip($mine);
        $byKey = [];
        foreach ($nodes as $pos => $node) {
            $byKey[] = [$rank[$node['ptah_key']] ?? (count($mine) + $pos), $pos, $node];
        }
        usort($byKey, static fn (array $a, array $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_map(static fn (array $t) => $t[2], $byKey);
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, list<string>>  $out
     */
    private static function siblings(array $nodes, string $parent, array &$out): void
    {
        $out[$parent] = array_values(array_map(static fn (array $n) => (string) $n['ptah_key'], $nodes));
        foreach ($nodes as $node) {
            if (($node['children'] ?? []) !== []) {
                self::siblings($node['children'], (string) $node['ptah_key'], $out);
            }
        }
    }

    /**
     * Every link (a node with a url and no children), by key, switched-off ones left out.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, array<string, mixed>>
     */
    public static function links(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $node) {
            if (array_key_exists('is_active', $node) && ! $node['is_active']) {
                continue;
            }
            if (($node['children'] ?? []) !== []) {
                $out += self::links($node['children']);

                continue;
            }
            $url = trim((string) ($node['url'] ?? ''));
            if ($url !== '' && $url !== '#') {
                $out[(string) $node['ptah_key']] = $node;
            }
        }

        return $out;
    }
}
