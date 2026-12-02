<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Ptah\Commands\PreferencesRealignCommand;
use Ptah\PtahServiceProvider;
use Ptah\Support\Pdf\PdfDriver;

/**
 * What a `composer update` of ptah leaves for THIS host to do.
 *
 * The CHANGELOG says what changed in the package; it cannot say which of
 * those changes needs a hand in a given project — that depends on what the
 * host published and configured. Each check here reads the host's own state:
 *
 *  - config/ptah.php published → `mergeConfigFrom` is shallow, so a nested key
 *    added by a newer version never reaches the host; and keys the package no
 *    longer reads sit there looking meaningful;
 *  - views published to resources/views/vendor/ptah → they shadow the
 *    package's, fixes included (1.34.8's URL sanitizing in the sidebar is
 *    invisible to a host with an old copy);
 *  - stubs published to stubs/ptah → ptah:forge keeps generating the old code;
 *  - the user_preferences FK vs the configured identity (1.34.6);
 *  - migrations of the package not yet run;
 *  - the structure editor, closed by default since 1.34.8;
 *  - the PDF driver, fpdf by default since 1.66.0: a published
 *    exports/pdf.blade.php is no longer read, and an app that calls dompdf
 *    itself relies on a package ptah will stop requiring;
 *  - in Bootstrap mode, a published ptah.css older than the installed package.
 *
 * Findings are `level` warn (needs an action) or info, with the action.
 */
final class UpgradeInspector
{
    private const MAX_LISTED = 15;

    /**
     * @return list<array{check: string, level: 'warn'|'info', message: string, action: string}>
     */
    public static function inspect(string $packageRoot): array
    {
        return [
            ...self::config($packageRoot),
            ...self::views($packageRoot),
            ...self::stubs($packageRoot),
            ...self::preferencesForeignKey(),
            ...self::pendingMigrations(),
            ...self::structureEditor(),
            ...self::boost(),
            ...self::composerConstraint(),
            ...self::pdfDriver(),
            ...self::stylesheet(),
            ...self::bootstrapViews(),
        ];
    }

    /**
     * 1.66.0: the PDF export is drawn by setasign/fpdf by default. Two things a
     * host may have built on the old driver (dompdf):
     *
     *  - a customised exports/pdf.blade.php — only the dompdf driver reads it;
     *  - its own code calling dompdf (`Barryvdh\DomPDF`, the `Pdf` facade) while
     *    its composer.json does not declare barryvdh/laravel-dompdf: it works
     *    today because ptah requires it, and will stop when ptah no longer does.
     *
     * @return list<array<string, string>>
     */
    public static function pdfDriver(): array
    {
        $out = [];

        $view = resource_path('views/vendor/ptah/exports/pdf.blade.php');
        if (is_file($view) && PdfDriver::name() === PdfDriver::FPDF) {
            $out[] = [
                'check' => 'pdf',
                'level' => 'warn',
                'message' => 'resources/views/vendor/ptah/exports/pdf.blade.php is published, but the PDF export now uses the fpdf driver (default since 1.66.0), which does not read it: the customisation is ignored',
                'action' => 'set PTAH_PDF_DRIVER=dompdf in .env to keep the view (dompdf is deprecated and will be removed in a future version), or delete the file and use the built-in FPDF layout',
            ];
        }

        $composer = base_path('composer.json');
        $json = is_file($composer) ? json_decode((string) file_get_contents($composer), true) : null;
        $declared = is_array($json) && (isset($json['require']['barryvdh/laravel-dompdf']) || isset($json['require-dev']['barryvdh/laravel-dompdf']));

        if (is_array($json) && ! $declared && is_dir(app_path())) {
            $users = array_values(array_filter(
                self::files(app_path(), '.php'),
                fn (string $file): bool => preg_match('/Barryvdh\\\\DomPDF|\b(?:PDF|Pdf)::(?:loadView|loadHTML|loadFile)\b/', (string) file_get_contents(app_path($file))) === 1,
            ));

            if ($users !== []) {
                $out[] = [
                    'check' => 'pdf',
                    'level' => 'warn',
                    'message' => 'The app uses dompdf directly ('.self::list($users).') but composer.json does not declare barryvdh/laravel-dompdf: it only works because ptah requires it, and ptah will stop requiring it',
                    'action' => 'composer require barryvdh/laravel-dompdf:^3.0 in the app, before updating to the ptah version that drops it',
                ];
            }
        }

        return $out;
    }

    /**
     * Bootstrap mode: views the host owns that predate it. Components published
     * to resources/views/vendor/ptah/components lack the scope markers (they
     * shadow the package's); `ptah:forge` screens generated before the switch
     * have a page header outside ptah's scope (in dark its title is #212529 on
     * the dark canvas); a published translation that carries markup can use a
     * class ptah.css was never compiled with.
     *
     * @return list<array<string, string>>
     */
    public static function bootstrapViews(): array
    {
        if (! CssFramework::isBootstrap()) {
            return [];
        }

        $findings = [];

        $components = resource_path('views/vendor/ptah/components');
        $stale = is_dir($components)
            ? array_values(array_filter(self::files($components, '.blade.php'), fn (string $f): bool => ! str_contains((string) file_get_contents($components.'/'.$f), 'CssFramework')))
            : [];
        if ($stale !== []) {
            $findings[] = [
                'check' => 'stylesheet',
                'level' => 'warn',
                'message' => 'Published components without the Bootstrap-mode scope markers (they shadow the package\'s): '.self::list($stale),
                'action' => 'delete them from resources/views/vendor/ptah/components, or re-apply your changes over the current ones (vendor:publish --tag=ptah-views-components --force)',
            ];
        }

        $views = (string) config('ptah.paths.views', resource_path('views'));
        $headers = is_dir($views)
            ? array_values(array_filter(self::files($views, '.blade.php'), function (string $f) use ($views): bool {
                $content = (string) file_get_contents($views.'/'.$f);

                return ! str_starts_with($f, 'vendor/') && str_contains($content, 'ptah-page-title') && ! str_contains($content, CssFramework::SCOPE_ATTRIBUTE);
            }))
            : [];
        if ($headers !== []) {
            $findings[] = [
                'check' => 'stylesheet',
                'level' => 'warn',
                'message' => 'Screens generated before Bootstrap mode, page header outside ptah\'s scope (unstyled; its title is unreadable in dark): '.self::list($headers),
                'action' => 'add data-ptah-scope to the header <div> of each, or regenerate it (ptah:forge … --force)',
            ];
        }

        $dist = (string) @file_get_contents(CssFramework::distPath());
        $missing = [];
        foreach (glob(lang_path('vendor/ptah/*/ui.php')) ?: [] as $file) {
            preg_match_all('/class=\\\\?["\']([^"\'\\\\]+)/', (string) file_get_contents($file), $m);
            foreach (preg_split('/\s+/', implode(' ', $m[1])) ?: [] as $class) {
                $escaped = (string) preg_replace('/[^A-Za-z0-9_-]/', '\\\\$0', $class);
                if ($class !== '' && preg_match('/\.'.preg_quote($escaped, '/').'(?![\w-])/', $dist) !== 1) {
                    $missing[] = $class;
                }
            }
        }
        if ($missing !== []) {
            $findings[] = [
                'check' => 'stylesheet',
                'level' => 'warn',
                'message' => 'Published translations (lang/vendor/ptah) use classes ptah.css does not have: '.self::list(array_values(array_unique($missing))),
                'action' => 'use in the published line the classes of the package\'s own line, or style that text with a --ptah-* token',
            ];
        }

        return $findings;
    }

    /**
     * Bootstrap mode (ptah.css.framework): public/vendor/ptah/ptah.css is a
     * COPY of the package's stylesheet, and `composer update` does not refresh
     * it — a view of the new version with a class the old copy lacks renders
     * unstyled. The copy's header carries the hash of its build.
     *
     * @return list<array<string, string>>
     */
    public static function stylesheet(): array
    {
        if (! CssFramework::isBootstrap()) {
            return [];
        }

        $published = public_path(CssFramework::PUBLIC_PATH);
        $head = is_file($published) ? (string) file_get_contents($published, false, null, 0, 1024) : null;

        $dist = CssFramework::distHash();

        if ($head !== null && $dist !== '' && CssFramework::publishedHash() === $dist) {
            return [];
        }

        return [[
            'check' => 'stylesheet',
            'level' => 'warn',
            'message' => $head === null
                ? 'PTAH_CSS=bootstrap, but public/'.CssFramework::PUBLIC_PATH.' does not exist: ptah\'s screens render unstyled'
                : 'public/'.CssFramework::PUBLIC_PATH.' is not the stylesheet of the installed ptah: screens of this version can render unstyled',
            'action' => 'php artisan vendor:publish --tag=ptah-assets --force',
        ]];
    }

    /**
     * `"jonytonet/ptah": "1.58.6"` — an exact version. `composer update
     * jonytonet/ptah` then runs clean and stays where it is, with no word
     * about it (seen in a production host going to 1.59.0).
     *
     * @return list<array<string, string>>
     */
    public static function composerConstraint(): array
    {
        $file = base_path('composer.json');
        $json = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($json)) {
            return [];
        }

        $constraint = $json['require'][BoostPackages::PACKAGE] ?? $json['require-dev'][BoostPackages::PACKAGE] ?? null;

        if (! is_string($constraint) || preg_match('/^=?\s*v?\d+(\.\d+){1,3}(-[A-Za-z0-9.]+)?$/', trim($constraint)) !== 1) {
            return [];
        }

        $caret = preg_match('/^(\d+)\.(\d+)/', ltrim(PtahVersion::current(), 'v'), $m) === 1 ? "^{$m[1]}.{$m[2]}" : '^1.0';

        return [[
            'check' => 'composer',
            'level' => 'info',
            'message' => 'composer.json pins '.BoostPackages::PACKAGE.' to the exact version "'.$constraint.'": composer update '.BoostPackages::PACKAGE.' will not move it, and says nothing',
            'action' => 'composer require '.BoostPackages::PACKAGE.':'.$caret.' (follows new releases of this major), or edit the version by hand at each upgrade',
        ]];
    }

    /**
     * Laravel Boost installed, but its boost.json does not list ptah — so
     * `boost:install` (always, without interaction) leaves ptah's guidelines
     * and skills out (1.53.0).
     *
     * @return list<array<string, string>>
     */
    public static function boost(): array
    {
        if (BoostPackages::includesPtah() !== false) {
            return [];
        }

        return [[
            'check' => 'boost',
            'level' => 'warn',
            'message' => 'boost.json does not list '.BoostPackages::PACKAGE.' in "packages": boost:install leaves ptah\'s guidelines and skills out (always, when run without interaction)',
            'action' => 'add "'.BoostPackages::PACKAGE.'" to "packages" in boost.json, then run php artisan boost:install',
        ]];
    }

    /**
     * @return list<array<string, string>>
     */
    /** A nested key the provider fills itself (PtahServiceProvider::FILLED_NESTED_CONFIG): never missing. */
    private static function filledByProvider(string $path): bool
    {
        [$block, $key] = array_pad(explode('.', $path, 2), 2, '');

        return in_array($key, PtahServiceProvider::FILLED_NESTED_CONFIG[$block] ?? [], true);
    }

    public static function config(string $packageRoot): array
    {
        $published = config_path('ptah.php');

        if (! is_file($published)) {
            return [];
        }

        $defaults = require $packageRoot.'/config/ptah.php';
        $host = require $published;

        if (! is_array($defaults) || ! is_array($host)) {
            return [];
        }

        $out = [];
        $missing = array_values(array_filter(
            self::leafPaths($defaults),
            // Chave de primeiro nivel ausente o merge raso ainda preenche; o
            // problema e so o que fica ANINHADO.
            fn (string $path) => str_contains($path, '.') && ! Arr::has($host, $path) && self::parentExists($host, $path)
                && ! self::filledByProvider($path)
        ));

        if ($missing !== []) {
            $out[] = [
                'check' => 'config',
                'level' => 'warn',
                'message' => count($missing).' key(s) of the current version are missing from your config/ptah.php (mergeConfigFrom is shallow — they are NOT defaulted): '.self::list($missing),
                'action' => 'copy them from vendor/jonytonet/ptah/config/ptah.php into config/ptah.php',
            ];
        }

        // "Nao lida" so o que nem o config do pacote NEM o codigo dele consulta:
        // `auth.route_prefix` nao estava no config e era lida em routes/, e
        // quem seguiu o conselho de remover moveu o login (achado #6).
        $readByCode = self::pathsReadByCode($packageRoot);
        $dead = array_values(array_filter(
            self::leafPaths($host),
            fn (string $path) => ! Arr::has($defaults, $path) && self::isClosedSection($defaults, $path) && ! self::isRead($path, $readByCode)
        ));

        if ($dead !== []) {
            $out[] = [
                'check' => 'config',
                'level' => 'info',
                'message' => count($dead).' key(s) in config/ptah.php are not read by this version: '.self::list($dead),
                'action' => 'remove them — they look meaningful and do nothing',
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, string>>
     */
    public static function views(string $packageRoot): array
    {
        $dir = resource_path('views/vendor/ptah');

        if (! is_dir($dir)) {
            return [];
        }

        $identical = $differs = $dead = $intentional = $stale = [];
        $declared = self::declaredOverrides();

        foreach (self::files($dir, '.blade.php') as $relative) {
            $package = $packageRoot.'/resources/views/'.$relative;
            $marked = self::markedOverride(self::normalized($dir.'/'.$relative));

            // Override de proposito (o dashboard real do app, por exemplo): fica
            // como informacao, senao o resumo nunca fica verde (achado #7).
            if (array_key_exists($relative, $declared) || $marked !== false) {
                // 1.55.0: reviewed against the package view whose hash it
                // records — silent while that view is unchanged, a warning
                // once it changes. Without a hash: information, with the hash
                // to record.
                $reviewed = $declared[$relative] ?? null;
                if ($reviewed === null && is_string($marked)) {
                    $reviewed = $marked;
                }
                $current = is_file($package) ? self::viewHash($package) : null;

                $state = match (true) {
                    $reviewed === null || $current === null => 'unreviewed',
                    $reviewed === $current => 'current',
                    default => 'stale',
                };

                if ($state === 'stale') {
                    $stale[] = "{$relative} (now {$current})";
                } elseif ($state === 'unreviewed') {
                    $intentional[] = $current !== null ? "{$relative} (hash {$current})" : $relative;
                }

                continue;
            }

            if (! is_file($package)) {
                $dead[] = $relative;
            } elseif (self::normalized($dir.'/'.$relative) === self::normalized($package)) {
                $identical[] = $relative;
            } else {
                $differs[] = $relative;
            }
        }

        $out = [];

        if ($differs !== []) {
            $out[] = ['check' => 'views', 'level' => 'warn', 'message' => count($differs).' published view(s) differ from this version and shadow its changes (fixes included): '.self::list($differs), 'action' => 'diff each against vendor/jonytonet/ptah/resources/views and re-apply your edit on the new version'];
        }
        if ($identical !== []) {
            $out[] = ['check' => 'views', 'level' => 'info', 'message' => count($identical).' published view(s) are identical to the package — they only freeze future updates: '.self::list($identical), 'action' => 'delete them from resources/views/vendor/ptah'];
        }
        if ($dead !== []) {
            $out[] = ['check' => 'views', 'level' => 'info', 'message' => count($dead).' published view(s) no longer exist in the package: '.self::list($dead), 'action' => 'delete them'];
        }
        if ($stale !== []) {
            $out[] = ['check' => 'views', 'level' => 'warn', 'message' => count($stale).' reviewed override(s) whose package view changed since: '.self::list($stale), 'action' => 'diff against vendor/jonytonet/ptah/resources/views, re-apply your edit, then record the new hash (ptah:intentional-override:<hash> in the file, or in ptah.intentional_overrides)'];
        }
        if ($intentional !== []) {
            $out[] = ['check' => 'views', 'level' => 'info', 'message' => count($intentional).' intentional override(s), not checked: '.self::list($intentional), 'action' => 'record the hash once reviewed — {{-- ptah:intentional-override:<hash> --}} in the file, or \'path\' => \'<hash>\' in ptah.intentional_overrides — and this note stays silent until the package view changes'];
        }

        return $out;
    }

    /**
     * @return list<array<string, string>>
     */
    public static function stubs(string $packageRoot): array
    {
        $dir = base_path('stubs/ptah');

        if (! is_dir($dir)) {
            return [];
        }

        $differs = [];
        foreach (self::files($dir, '.stub') as $relative) {
            $package = $packageRoot.'/src/Stubs/'.$relative;
            if (is_file($package) && self::normalized($dir.'/'.$relative) !== self::normalized($package)) {
                $differs[] = $relative;
            }
        }

        return $differs === [] ? [] : [[
            'check' => 'stubs',
            'level' => 'warn',
            'message' => count($differs).' published stub(s) differ from this version — ptah:forge keeps generating the old code: '.self::list($differs),
            'action' => 'diff against vendor/jonytonet/ptah/src/Stubs, or delete stubs/ptah/<file> to use the package\'s',
        ]];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function preferencesForeignKey(): array
    {
        try {
            if (! Schema::hasTable('user_preferences')) {
                return [];
            }

            $identity = UserIdentity::resolve();
            $wanted = $identity->shouldConstrain() ? $identity->table : null;
            $current = PreferencesRealignCommand::currentTarget();
        } catch (\Throwable) {
            return [];
        }

        if ($current === $wanted) {
            return [];
        }

        return [[
            'check' => 'preferences',
            'level' => 'warn',
            'message' => 'user_preferences.user_id points at '.($current ?? 'nothing').', the configured identity is '.($wanted ?? 'unconstrained').' — saving preferences can fail on the FK',
            'action' => 'php artisan ptah:preferences:realign --dry-run, then without --dry-run',
        ]];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');

            if (! $migrator->repositoryExists()) {
                return [];
            }

            $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
            $pending = array_values(array_diff(array_keys($files), $migrator->getRepository()->getRan()));
        } catch (\Throwable) {
            return [];
        }

        return $pending === [] ? [] : [[
            'check' => 'migrations',
            'level' => 'warn',
            'message' => count($pending).' migration(s) not run: '.self::list($pending),
            'action' => 'php artisan migrate (back up production first)',
        ]];
    }

    /**
     * @return list<array<string, string>>
     */
    public static function structureEditor(): array
    {
        $modules = (array) config('ptah.modules', []);

        if (config('ptah.structure_editor') || (empty($modules['menu']) && empty($modules['company']))) {
            return [];
        }

        return [[
            'check' => 'structure_editor',
            'level' => 'info',
            'message' => 'the menu/company screens (/ptah-menu, /ptah-companies) are closed: PTAH_STRUCTURE_EDITOR is off (default since 1.34.8)',
            'action' => 'set PTAH_STRUCTURE_EDITOR=true only where administrators edit the menu or companies from the UI',
        ]];
    }

    // ── helpers ───────────────────────────────────────────────────────────

    /**
     * Every `ptah.*` path the package's own code passes to config().
     *
     * @return list<string>
     */
    private static function pathsReadByCode(string $packageRoot): array
    {
        $paths = [];

        foreach (['src', 'routes', 'resources/views'] as $dir) {
            if (! is_dir($packageRoot.'/'.$dir)) {
                continue;
            }

            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($packageRoot.'/'.$dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile() && $file->getExtension() === 'php'
                    && preg_match_all('/config\(\s*[\'"]ptah\.([A-Za-z0-9_.]+)[\'"]/', (string) file_get_contents($file->getPathname()), $m) > 0) {
                    array_push($paths, ...$m[1]);
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * A path is read when the code reads it, or reads a section containing it.
     *
     * @param  list<string>  $readByCode
     */
    private static function isRead(string $path, array $readByCode): bool
    {
        foreach ($readByCode as $read) {
            if ($path === $read || str_starts_with($path, $read.'.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dotted paths of the leaves of an ASSOCIATIVE tree. A list, or an empty
     * array, is a value (a user-filled map), not a section to descend into.
     *
     * @return list<string>
     */
    private static function leafPaths(array $tree, string $prefix = ''): array
    {
        $out = [];

        foreach ($tree as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value) && $value !== [] && ! array_is_list($value)) {
                array_push($out, ...self::leafPaths($value, $path));
            } else {
                $out[] = $path;
            }
        }

        return $out;
    }

    /**
     * A key missing under a section the host deleted entirely is ONE finding
     * (the section), not twenty; report only where the parent survives.
     */
    private static function parentExists(array $host, string $path): bool
    {
        $parent = substr($path, 0, (int) strrpos($path, '.'));

        return ! str_contains($path, '.') || Arr::has($host, $parent);
    }

    /**
     * A host key is "dead" only under a section the package fully defines —
     * never inside a map the host is meant to fill.
     */
    private static function isClosedSection(array $defaults, string $path): bool
    {
        if (! str_contains($path, '.')) {
            return true;
        }

        $parent = Arr::get($defaults, substr($path, 0, (int) strrpos($path, '.')));

        return is_array($parent) && $parent !== [] && ! array_is_list($parent);
    }

    /**
     * @return list<string>
     */
    private static function files(string $dir, string $suffix): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        $base = rtrim(str_replace('\\', '/', $dir), '/').'/';

        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if ($file->isFile() && str_ends_with($path, $suffix)) {
                $out[] = substr($path, strlen($base));
            }
        }

        sort($out);

        return $out;
    }

    /**
     * `ptah.intentional_overrides`: a list of paths, or path => reviewed hash.
     *
     * @return array<string, string|null>
     */
    private static function declaredOverrides(): array
    {
        $out = [];
        /** @var array<int|string, mixed> $overrides the host's value — the package default is [] */
        $overrides = (array) config('ptah.intentional_overrides', []);
        foreach ($overrides as $key => $value) {
            [$path, $hash] = is_int($key) ? [(string) $value, null] : [(string) $key, is_string($value) && $value !== '' ? $value : null];
            $out[ltrim(str_replace('\\', '/', $path), '/')] = $hash;
        }

        return $out;
    }

    /**
     * The file's `ptah:intentional-override` marker: false without one, true
     * with no hash, the hash when it carries one (`…-override:ab12cd34ef56`).
     */
    private static function markedOverride(string $contents): bool|string
    {
        if (! str_contains($contents, 'ptah:intentional-override')) {
            return false;
        }

        return preg_match('/ptah:intentional-override:([0-9a-f]{12})\b/', $contents, $m) === 1 ? $m[1] : true;
    }

    /** Short hash of a package view, line endings normalized. */
    public static function viewHash(string $path): string
    {
        return substr(sha1(self::normalized($path)), 0, 12);
    }

    private static function normalized(string $path): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($path));
    }

    /**
     * @param  list<string>  $items
     */
    private static function list(array $items): string
    {
        $shown = array_slice($items, 0, self::MAX_LISTED);

        return implode(', ', $shown).(count($items) > self::MAX_LISTED ? ' … (+'.(count($items) - self::MAX_LISTED).')' : '');
    }
}
