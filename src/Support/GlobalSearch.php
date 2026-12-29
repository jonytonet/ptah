<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Http\Request;
use Ptah\Crud\CrudRuntimeResolver;
use Ptah\Crud\CrudScreenRegistry;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The search of the top bar (Ctrl+K, 1.73.0): the screens of the menu, which
 * the browser already has, and the records of the registered screens that opt
 * in with `CrudScreen::globalSearch()`.
 *
 * A screen opts in where its locks are declared, never in its config: a
 * Livewire page can lock its rows in the Blade tag, which nothing here can
 * see. Each screen goes through CrudRuntimeResolver, the door of the API:
 * its `authorize`, its read permission, its company and its scope.
 */
final class GlobalSearch
{
    public const MIN_LENGTH = 2;

    public const PER_SCREEN = 5;

    public static function enabled(): bool
    {
        return (bool) config('ptah.forge.global_search', false);
    }

    /** What the layout needs, or null when it is off. */
    public static function url(): ?string
    {
        return self::enabled() && auth()->check() ? route('ptah.search', absolute: false) : null;
    }

    /**
     * @return list<array{screen: string, title: string, url: string, items: list<array{id: mixed, title: string, detail: string, url: string}>}>
     */
    public static function run(Request $request, string $term): array
    {
        $term = mb_substr(trim($term), 0, 100);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        $groups = [];

        foreach (app(CrudScreenRegistry::class)->searchable() as $key => $screen) {
            try {
                $page = trim((string) $screen->searchPage(), '/');

                if (! app(MenuAccess::class)->allowsUrl('/'.$page)) {
                    continue;
                }

                $crud = app(CrudRuntimeResolver::class)->resolve($request, $key);
                $hits = $crud->searchHits($term, self::PER_SCREEN);

                if ($hits !== []) {
                    $groups[] = [
                        'screen' => $key,
                        'title' => $crud->humanTitle(),
                        'url' => url($page),
                        'items' => array_map(static fn (array $hit): array => $hit + ['url' => url($page).'?f[id]='.$hit['id']], $hits),
                    ];
                }
            } catch (HttpExceptionInterface) {
                // Not a screen of this person.
            } catch (Throwable $e) {
                // One broken screen does not take the others with it.
                report($e);
            }
        }

        return $groups;
    }
}
