<?php

declare(strict_types=1);

namespace Ptah\Commands\Config;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Ptah\Commands\Config\Parsers\ActionParser;
use Ptah\Commands\Config\Parsers\GeneralParser;
use Ptah\Contracts\BulkActionHandler;
use Ptah\Contracts\SearchDropdownSource;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Models\CrudConfig;
use Ptah\Models\PageObject;
use Ptah\Models\Role;
use Ptah\Models\UserRole;
use Ptah\Services\Crud\FormValidatorService;
use Ptah\Services\Permission\PermissionService;
use Ptah\Services\Validation\ConfigSchemaValidator;
use Ptah\Support\ColumnKeys;
use Ptah\Support\CrudHookTarget;
use Ptah\Support\FilterRule;
use Ptah\Support\ListingCharts;
use Ptah\Support\ListingTabs;
use Ptah\Support\ModelKey;
use Ptah\Support\SearchDropdownMask;
use Ptah\Support\SelectOptions;
use Ptah\Support\SqlIdentifier;
use Ptah\Support\StyleRule;
use Ptah\Traits\SendsCrudNotifications;
use Throwable;

/**
 * Audits every row in `crud_configs` and surfaces the silent-failure classes the
 * per-model tooling can't see. With --file / --config (1.52.0) it audits one
 * config that is not saved yet, through the same checks:
 *
 *   - orphan keys      → a model stored under a non-canonical key (e.g. the FQCN
 *                        "App\Models\X") that the runtime (which reads "X") never
 *                        finds. `--fix` rewrites them to the canonical key.
 *   - unresolved model → the key maps to no Eloquent class.
 *   - malformed config → fails ConfigSchemaValidator.
 *   - empty screen     → no columns (the listing would render blank).
 *   - unknown key      → a `cols*` key ptah does not read, or a colsHelper
 *                        that is not a formatting helper (1.47.0).
 *   - legacy RBAC key  → permissions.identifier is set but permissions.permissionIdentifier
 *                        (the key the runtime actually reads) is empty — the screen is
 *                        silently ungated. `--fix` migrates the value.
 *   - legacy styles key → the flat 'styles' key some now-corrected callers used to
 *                        write; the runtime only reads 'contitionStyles'/'conditionStyles',
 *                        so any rule stored there silently never applies. `--fix`
 *                        normalises each item and folds it into 'contitionStyles'.
 *   - unrenderable select → a column (or custom filter) whose 'colsSelect' is a
 *                        STRING instead of the label => value map both the modal
 *                        form and the filter panel read. `ptah:config --column=`
 *                        wrote the raw definition there until 1.30.2, so the
 *                        select rendered a single option labelled '0' whose value
 *                        was the whole unparsed string. `--fix` normalises it.
 *   - filter options key → a custom filter carrying its options under 'options',
 *                        the key `--filter=` used to write; the panel reads
 *                        'colsSelect', so the select rendered empty. `--fix`
 *                        migrates the value.
 *   - unusable row style → a 'contitionStyles' item that StyleRule::normalize()
 *                        rejects (empty field/style, unrecognised condition) — it
 *                        will never apply at render time. Warning only.
 *   - route ambiguity  → a model with both a global and a route-specific config
 *                        (the fallback is active — easy to mistake for a dup).
 *   - permissionIdentifier collision → two crud_configs for DIFFERENT models
 *                        share the same permissions.permissionIdentifier. Permission
 *                        resolution is global by that identifier, so granting access
 *                        to one model's screen grants it to the other's too.
 *   - obj_key collision → two ptah_page_objects on DIFFERENT pages share the same
 *                        obj_key. Resolution is global by obj_key too
 *                        (PermissionService::buildPermissionMap), same cross-grant risk.
 *   - unknown column permission key → a `colsPermission` tag (see
 *                        ColumnPermissionService::TAG) names no registered
 *                        PageObject (bare, or decomposed when qualified) — the
 *                        column silently becomes invisible to everyone but
 *                        MASTER. Warning only, never an error.
 *   - searchdropdown surface → per `searchdropdown` column, all warning-only:
 *                        (a) non-numeric/`< 1` colsSDLimit; (b) colsSDMask*
 *                        outside the built-ins (SearchDropdownMask::builtins());
 *                        (c) legacy dialect key present without its canonical
 *                        counterpart (colsSDMode/colsSDValueField/
 *                        colsSDLabelField/colsSDOrderBy) — `--fix` copies the
 *                        legacy value into the canonical key (idempotent,
 *                        never deletes the legacy one); (d) colsSDFilters that
 *                        isn't valid JSON/array; (e) a colsSDArraySearch
 *                        column SqlIdentifier::isSafe() rejects; (f) colsSDMode
 *                        outside model|service; (g) a service-mode
 *                        colsSDService class outside
 *                        config('ptah.crud.sd_service_namespaces') — purely
 *                        diagnostic, not enforced at request time; (h) a
 *                        service-mode class that does not implement
 *                        SearchDropdownSource — an ERROR since 1.49.0, the
 *                        dropdown returns nothing.
 *   - notification delivery → per config with `notifications.rules`, all
 *                        warning-only: (a) the model lacks the
 *                        SendsCrudNotifications trait, so no rule can ever
 *                        fire; (b) an audience naming a role/user that does
 *                        not exist, or left empty; (c) the queue connection is
 *                        not `sync`, which means delivery only happens while a
 *                        worker is running — the silent-nothing this check
 *                        exists to make visible.
 *   - MASTER scoped by company_id → a `ptah_user_roles` binding for a MASTER
 *                        role that still carries a `company_id`. Security
 *                        alert (not a config problem): `PermissionService::
 *                        queryIsMaster()` resolves MASTER globally regardless
 *                        of `company_id`, so the binding is not actually
 *                        scoped to that company — whoever created it believes
 *                        it is. Warning-only (does not change how MASTER
 *                        resolves); guarded against the permissions module
 *                        being uninstalled.
 *
 * Both collision checks are diagnostic only — they do not change how permissions
 * resolve, they only surface the pre-existing global-key sharing risk.
 *
 * Exit code is non-zero when any ERROR is found (CI-friendly).
 */
class ConfigDoctorCommand extends Command
{
    protected $signature = 'ptah:config:doctor
        {--fix : Rewrite non-canonical model keys (FQCN → the runtime key)}
        {--file= : Audit this JSON config file instead of the database (nothing is saved)}
        {--config= : Audit this inline JSON config instead of the database (nothing is saved)}
        {--model= : Model of the --file/--config config (taken from an export envelope when omitted)}
        {--route= : Route of the --file/--config config}';

    protected $description = 'Audit crud_configs for orphan keys, malformed configs and route ambiguity';

    public function handle(ConfigSchemaValidator $validator, ModelIntrospector $introspector): int
    {
        // 1.52.0: --file / --config audit a config BEFORE it is saved (an agent
        // or the VS Code extension validating a JSON), through the very same
        // checks below — one in-memory row, never persisted.
        $candidate = $this->candidateRow($introspector);
        if ($candidate === false) {
            return self::FAILURE;
        }
        $auditingCandidate = $candidate !== null;
        if ($auditingCandidate && $this->option('fix')) {
            $this->error('--fix rewrites stored configs; it does not apply to --file/--config.');

            return self::FAILURE;
        }

        $rows = $auditingCandidate ? collect([$candidate]) : CrudConfig::query()->get();

        if ($rows->isEmpty()) {
            $this->info('No crud_configs found — nothing to check.');

            return self::SUCCESS;
        }

        $errors = 0;
        $warnings = 0;
        $fixed = 0;

        /** @var array<string, string[]> $routesByModel */
        $routesByModel = [];

        // Collected during the main loop below, checked once at the end.
        /** @var array<string, array<string, true>> $modelsByPermissionIdentifier */
        $modelsByPermissionIdentifier = [];

        // Set by check 9 when ANY config carries notification rules — the queue
        // note at the end is emitted once, not once per screen.
        $anyNotificationRule = false;

        foreach ($rows as $row) {
            $model = (string) $row->model;
            $canonical = ModelKey::canonical($model);
            $route = (string) ($row->route ?? '');
            $config = $row->config ?? [];
            $label = $canonical.($route !== '' ? " @{$route}" : '');

            $routesByModel[$canonical][] = $route;

            // 1. Orphan key (non-canonical) — the runtime never reads this row.
            if ($model !== $canonical) {
                if ($this->option('fix')) {
                    $conflict = CrudConfig::query()
                        ->where('model', $canonical)
                        ->where('route', $route)
                        ->where('id', '!=', $row->id)
                        ->exists();

                    if ($conflict) {
                        $this->line("🔴 <fg=red>conflict</> [{$label}]: canonical key already exists — not rewritten");
                        $errors++;
                    } else {
                        $row->update(['model' => $canonical]);
                        $this->line("🔧 <fg=green>fixed</> key: '{$model}' → '{$canonical}'");
                        $fixed++;
                        $model = $canonical;
                    }
                } else {
                    $this->line("🔴 <fg=red>orphan key</> [{$label}]: stored as '{$model}' but the runtime reads '{$canonical}' — run with --fix");
                    $errors++;
                }
            }

            // 2. Unresolved model.
            if ($introspector->resolveClass($canonical) === null) {
                $this->line("🟡 <fg=yellow>unresolved model</> [{$label}]: no Eloquent class resolves from '{$canonical}'");
                $warnings++;
            }

            // 3. Malformed config.
            try {
                $validator->validate($config, $canonical);
            } catch (ConfigValidationException $e) {
                $this->line("🔴 <fg=red>malformed</> [{$label}]: {$e->getMessage()}");
                $errors++;
            }

            // 4. Empty screen.
            if (empty($config['cols'] ?? [])) {
                $this->line("🟡 <fg=yellow>no columns</> [{$label}]: the listing would render empty");
                $warnings++;
            }

            // 4b. Column keys nothing reads (1.47.0). A `cols*` key outside
            //     ColumnKeys::KNOWN is ignored by the runtime without a word —
            //     a typo, or a key the docs once promised. Keys without the
            //     `cols` prefix are left alone: a host may keep its own and
            //     read them in a hook.
            foreach ((array) ($config['cols'] ?? []) as $col) {
                if (! is_array($col)) {
                    continue;
                }
                $field = (string) ($col['colsNomeFisico'] ?? '?');
                foreach (array_keys($col) as $key) {
                    if (is_string($key) && str_starts_with($key, 'cols') && ! ColumnKeys::isKnown($key)) {
                        $hint = ColumnKeys::closest($key);
                        $this->line("🟡 <fg=yellow>unknown column key</> [{$label}] {$field}.{$key}: not read by ptah".($hint ? " — did you mean {$hint}?" : ''));
                        $warnings++;
                    }
                }
                // 1.50.0: a `unique:` rule whose model/table does not exist is
                // not enforced (FormValidatorService logs it at save time).
                foreach ((array) ($col['colsValidations'] ?? []) as $rule) {
                    if (is_string($rule) && str_starts_with($rule, 'unique:')) {
                        $target = trim(explode(',', substr($rule, 7))[0]);
                        if (FormValidatorService::uniqueQuery($target) === null) {
                            $this->line("🟡 <fg=yellow>unique rule not enforced</> [{$label}] {$field}: '{$rule}' — no model or table '{$target}'; duplicates are accepted");
                            $warnings++;
                        }
                    }
                }

                $helper = $col['colsHelper'] ?? null;
                if (is_string($helper) && $helper !== '' && ! in_array($helper, ColumnKeys::HELPERS, true)) {
                    $this->line("🟡 <fg=yellow>unknown colsHelper</> [{$label}] {$field}: '{$helper}' is not a formatting helper (".implode(', ', ColumnKeys::HELPERS).') — help text below the field is colsHelpText');
                    $warnings++;
                }
            }

            // 4d. 1.50.0: a class-based hook outside ptah.crud.hook_namespaces is
            //     refused at save time — the exception is logged and swallowed,
            //     so the save goes on WITHOUT the hook.
            foreach ((array) ($config['lifecycleHooks'] ?? []) as $hookName => $declaration) {
                $code = is_array($declaration) ? ($declaration['handler'] ?? $declaration['code'] ?? null) : $declaration;
                if (! is_string($code) || ! str_starts_with(trim($code), '@')) {
                    continue;
                }
                $target = CrudHookTarget::resolve($code, (string) $hookName);
                if (! $target['permitted']) {
                    $this->line("🔴 <fg=red>hook outside hook_namespaces</> [{$label}] {$hookName}: '{$target['class']}' is not under ".implode(', ', $target['allowed']).' — it never runs. Move it, or add its namespace to ptah.crud.hook_namespaces');
                    $errors++;
                }
            }

            // 4c. 1.49.0: a bulk action's handler must implement
            //     BulkActionHandler — the runtime no longer calls the method
            //     named after `@`, so any other class is never called.
            foreach ((array) ($config['bulkActions'] ?? []) as $ba) {
                $method = is_array($ba) ? (string) ($ba['method'] ?? '') : '';
                if (! str_contains($method, '@')) {
                    continue;
                }
                $handler = explode('@', $method, 2)[0];
                if (! is_a($handler, BulkActionHandler::class, true)) {
                    $this->line("🔴 <fg=red>bulk action without BulkActionHandler</> [{$label}] '".($ba['action'] ?? '?')."': '{$handler}' does not implement ".BulkActionHandler::class.' — since 1.49.0 the action does not run. Implement handleBulkAction(array $ids, string $model, string $key)');
                    $errors++;
                }
            }

            // 4d. A tab with anything wrong is left out of the screen whole.
            foreach (is_array($config['tabs'] ?? null) ? $config['tabs'] : [] as $tab) {
                if (($problem = ListingTabs::problem($tab)) !== null) {
                    $key = is_array($tab) && is_string($tab['key'] ?? null) ? $tab['key'] : '?';
                    $this->line("🔴 <fg=red>tab not shown</> [{$label}] '{$key}': {$problem}");
                    $errors++;
                }
            }

            // 4e. So is a chart.
            foreach (is_array($config['charts'] ?? null) ? $config['charts'] : [] as $chart) {
                if (($problem = ListingCharts::problem($chart)) !== null) {
                    $key = is_array($chart) && is_string($chart['key'] ?? null) ? $chart['key'] : '?';
                    $this->line("🔴 <fg=red>chart not shown</> [{$label}] '{$key}': {$problem}");
                    $errors++;
                }
            }

            // 5. Legacy RBAC key — written to 'identifier', but the runtime reads
            //    'permissionIdentifier' (HasCrudForm::authorizeCrudAction / BaseCrud::
            //    getEffectivePermissions / ExportController). Fail-open: the screen
            //    silently runs without a gate.
            $perms = $config['permissions'] ?? [];
            if (! empty($perms['identifier']) && empty($perms['permissionIdentifier'])) {
                if ($this->option('fix')) {
                    $config['permissions']['permissionIdentifier'] = $perms['identifier'];
                    unset($config['permissions']['identifier']);
                    $row->update(['config' => $config]);
                    $this->line("🔧 <fg=green>fixed</> RBAC key [{$label}]: 'identifier' → 'permissionIdentifier'");
                    $fixed++;
                } else {
                    $this->line("🔴 <fg=red>legacy RBAC key</> [{$label}]: the RBAC key is saved in 'identifier' (legacy); the runtime reads 'permissionIdentifier' — this screen is NOT gated. Run --fix");
                    $errors++;
                }
            }

            // 5b. Select options stored in a shape nothing can render.
            //
            //     colsSelect must be a label => value MAP: both the modal form
            //     and the filter panel build their <option> list from
            //     array_keys()/array_values() of it. `ptah:config --column=`
            //     stored the raw definition string there, and collect() on a
            //     scalar yields [0 => "…"] — one option, labelled '0', whose
            //     value was the entire unparsed string.
            //
            //     A custom filter has the same problem one key over: `--filter=`
            //     wrote its options under 'options', which the panel never reads.
            $selectFixes = [];

            foreach ($config['cols'] ?? [] as $i => $col) {
                if (($col['colsTipo'] ?? '') !== 'select') {
                    continue;
                }

                $raw = $col['colsSelect'] ?? null;

                if ($raw === null || $raw === '' || $raw === []) {
                    continue;
                }

                $normalized = SelectOptions::normalize($raw);

                if ($normalized !== $raw && $normalized !== []) {
                    $selectFixes[] = ['cols', $i, 'colsSelect', $normalized, $col['colsNomeFisico'] ?? '?'];
                }
            }

            foreach ($config['customFilters'] ?? [] as $i => $cf) {
                $field = $cf['field'] ?? '?';
                $current = $cf['colsSelect'] ?? null;
                $legacy = $cf['options'] ?? null;

                // The legacy key wins only when the canonical one is absent: a
                // config already migrated must not be overwritten by a stale
                // leftover.
                $raw = ($current === null || $current === '' || $current === []) ? $legacy : $current;

                if ($raw === null || $raw === '' || $raw === []) {
                    continue;
                }

                $normalized = SelectOptions::normalize($raw);

                if ($normalized !== [] && ($normalized !== $current || $legacy !== null)) {
                    $selectFixes[] = ['customFilters', $i, 'colsSelect', $normalized, $field];
                }
            }

            if ($selectFixes !== []) {
                if ($this->option('fix')) {
                    foreach ($selectFixes as [$section, $i, $key, $value, $field]) {
                        $config[$section][$i][$key] = $value;
                        unset($config[$section][$i]['options']);
                        $this->line("🔧 <fg=green>fixed</> select options [{$label}] {$section}.{$field}: ".count($value).' option(s) normalized');
                    }
                    $row->update(['config' => $config]);
                    $fixed += count($selectFixes);
                } else {
                    foreach ($selectFixes as [$section, $i, $key, $value, $field]) {
                        $this->line("🔴 <fg=red>unrenderable select</> [{$label}] {$section}.{$field}: the options are not in the label => value map the view reads — the select renders empty or with an option '0'. Run --fix");
                    }
                    $errors += count($selectFixes);
                }
            }

            // 5b. Legacy 'styles' key — the flat key some now-corrected callers
            //     used to write to. The runtime only ever reads 'contitionStyles'
            //     (or its correctly-spelled read alias 'conditionStyles'), so any
            //     rule stored under 'styles' silently never applies. --fix
            //     normalises each item (StyleRule::normalize()) and folds the
            //     usable ones into 'contitionStyles', then drops 'styles'.
            $legacyStyles = $config['styles'] ?? [];
            if (! empty($legacyStyles)) {
                if ($this->option('fix')) {
                    $migrated = array_values(array_filter(array_map(
                        static fn (array $style): ?array => StyleRule::normalize($style),
                        $legacyStyles
                    )));

                    $config['contitionStyles'] = array_merge($config['contitionStyles'] ?? [], $migrated);
                    unset($config['styles']);
                    $row->update(['config' => $config]);
                    $this->line("🔧 <fg=green>fixed</> legacy styles key [{$label}]: 'styles' → 'contitionStyles' (".count($migrated).' rule(s) migrated)');
                    $fixed++;
                } else {
                    $this->line("🔴 <fg=red>legacy styles key</> [{$label}]: the key 'styles' is saved (legacy); the runtime reads 'contitionStyles' — these style rules are NOT applied. Run --fix");
                    $errors++;
                }
            }

            // 5b'. Dead 'actions' section — where `ptah:config --action` wrote
            //      until 1.36.0. The table reads row actions as columns of type
            //      `action` inside 'cols', so these buttons never appeared.
            //      --fix moves each one into 'cols' in the editor's shape.
            $deadActions = array_values(array_filter((array) ($config['actions'] ?? []), 'is_array'));
            if (array_key_exists('actions', $config)) {
                if ($deadActions === []) {
                    if ($this->option('fix')) {
                        unset($config['actions']);
                        $row->update(['config' => $config]);
                    }
                } elseif ($this->option('fix')) {
                    $labels = array_column(array_filter($config['cols'] ?? [], fn ($c) => ($c['colsTipo'] ?? '') === 'action'), 'colsNomeLogico');

                    foreach ($deadActions as $action) {
                        $column = ActionParser::asColumn($action);
                        if (! in_array($column['colsNomeLogico'], $labels, true)) {
                            $config['cols'][] = $column;
                        }
                    }

                    unset($config['actions']);
                    $row->update(['config' => $config]);
                    $this->line("🔧 <fg=green>fixed</> dead actions section [{$label}]: ".count($deadActions)." action(s) moved into 'cols'");
                    $fixed++;
                } else {
                    $this->line("🔴 <fg=red>dead actions section</> [{$label}]: ".count($deadActions)." action(s) in 'actions' (saved by an old ptah:config --action); the table reads actions as 'action' columns in 'cols' — the buttons do NOT show. Run --fix");
                    $errors++;
                }
            }

            // 5b''. Top-level --set keys the runtime never read (itemsPerPage,
            //       exportEnabled → their real paths; cache/pagination → dropped).
            $legacySet = array_values(array_filter(
                array_merge(array_keys(GeneralParser::ALIASES), GeneralParser::UNREAD),
                fn (string $k) => array_key_exists($k, $config)
            ));
            if ($legacySet !== []) {
                if ($this->option('fix')) {
                    foreach ($legacySet as $key) {
                        $target = GeneralParser::targetKey($key);
                        if ($target !== null && data_get($config, $target) === null) {
                            data_set($config, $target, $config[$key]);
                        }
                        unset($config[$key]);
                    }
                    $row->update(['config' => $config]);
                    $this->line("🔧 <fg=green>fixed</> legacy settings [{$label}]: ".implode(', ', $legacySet));
                    $fixed++;
                } else {
                    $this->line("🟡 <fg=yellow>legacy settings</> [{$label}]: ".implode(', ', $legacySet).' at the top of the config — the runtime does not read it (itemsPerPage → uiPreferences.perPage, exportEnabled → exportConfig.enabled; cache/pagination do not exist). Run --fix');
                    $warnings++;
                }
            }

            // 5c. Unusable row style — a 'contitionStyles' item that
            //     StyleRule::normalize() rejects (empty field/style, or an
            //     unrecognised condition) never applies at render time.
            //     Diagnostic only — not an error, since it does not make the
            //     screen unusable, only that one styling rule.
            foreach (($config['contitionStyles'] ?? []) as $styleIndex => $style) {
                if (StyleRule::normalize($style) === null) {
                    $this->line("🟡 <fg=yellow>unusable row style</> [{$label}] index {$styleIndex}: the rule in 'contitionStyles' does not normalize (empty field/style or unknown condition) — it will never apply");
                    $warnings++;
                }
            }

            // 5d. Unknown column permission key — a `colsPermission` tag (see
            //     ColumnPermissionService::TAG) that names no registered
            //     PageObject at all (bare, or — when qualified — its
            //     decomposed page/section) can never be granted to anyone but
            //     MASTER: the column is invisible for every other user, and
            //     nothing else surfaces this typo (the gate fails closed
            //     silently, by design). Diagnostic only — a column simply not
            //     yet wired to a real object is a normal work-in-progress
            //     state, not a broken config.
            foreach (($config['cols'] ?? []) as $colIndex => $col) {
                $permissionKey = trim((string) ($col['colsPermission'] ?? ''));
                if ($permissionKey === '') {
                    continue;
                }

                if (! $this->permissionKeyExists($permissionKey)) {
                    $field = (string) ($col['colsNomeFisico'] ?? $colIndex);
                    $this->line("🟡 <fg=yellow>unknown column permission key</> [{$label}] column '{$field}': '{$permissionKey}' matches no registered ptah_page_objects — the column is invisible to everyone but MASTER until the key is registered");
                    $warnings++;
                }
            }

            // 5e. SearchDropdown surface — every check here is a warning, never
            //     an error: none of these make the column unusable (sdSettings()
            //     already has safe defaults/fallbacks for all of them), they
            //     only surface a config that likely doesn't do what its author
            //     intended.
            $sdConfigChanged = false;
            foreach (($config['cols'] ?? []) as $colIndex => $col) {
                if (($col['colsTipo'] ?? '') !== 'searchdropdown') {
                    continue;
                }

                $field = (string) ($col['colsNomeFisico'] ?? $colIndex);

                // (a) colsSDLimit non-numeric or < 1 — sdSettings() casts it to
                //     int regardless, silently turning a typo into 0 or worse.
                if (array_key_exists('colsSDLimit', $col) && (! is_numeric($col['colsSDLimit']) || (int) $col['colsSDLimit'] < 1)) {
                    $this->line("🟡 <fg=yellow>searchdropdown: invalid colsSDLimit</> [{$label}] column '{$field}': '{$col['colsSDLimit']}' is not an integer >= 1 — sdSettings() will use the result of the (int) cast");
                    $warnings++;
                }

                // (b) colsSDMask* outside the built-ins — silently rendered raw.
                foreach (['colsSDMaskOne', 'colsSDMaskTwo', 'colsSDMaskThree'] as $maskKey) {
                    $mask = $col[$maskKey] ?? null;
                    if ($mask !== null && $mask !== 'defaultMask' && ! in_array($mask, SearchDropdownMask::builtins(), true)) {
                        $this->line("🟡 <fg=yellow>searchdropdown: unknown mask</> [{$label}] column '{$field}': {$maskKey}='{$mask}' is not a native mask (".implode(', ', SearchDropdownMask::builtins()).') — the value will show raw');
                        $warnings++;
                    }
                }

                // (c) Legacy dialect key present without its canonical
                //     counterpart. sdSettings() already reads the legacy key as
                //     a fallback, so this never breaks the column — --fix just
                //     normalises it (idempotent: a second run finds nothing
                //     left to do, since the canonical key now exists).
                $legacyToCanonical = [
                    'colsSDMode' => 'colsSDTipo',
                    'colsSDValueField' => 'colsSDValor',
                    'colsSDLabelField' => 'colsSDLabel',
                    'colsSDOrderBy' => 'colsSDOrder',
                ];
                foreach ($legacyToCanonical as $legacyKey => $canonicalKey) {
                    if (! array_key_exists($legacyKey, $col) || array_key_exists($canonicalKey, $col)) {
                        continue;
                    }

                    // colsSDMode only aliases colsSDTipo when it holds a
                    // recognised value — 'both' (an earlier doc's mistake)
                    // must never be promoted to colsSDTipo.
                    if ($legacyKey === 'colsSDMode' && ! in_array($col[$legacyKey], ['model', 'service'], true)) {
                        continue;
                    }

                    if ($this->option('fix')) {
                        $config['cols'][$colIndex][$canonicalKey] = $col[$legacyKey];
                        $sdConfigChanged = true;
                        $this->line("🔧 <fg=green>fixed</> searchdropdown legacy key [{$label}] column '{$field}': '{$legacyKey}' → '{$canonicalKey}'");
                        $fixed++;
                    } else {
                        $this->line("🟡 <fg=yellow>searchdropdown: legacy dialect key</> [{$label}] column '{$field}': '{$legacyKey}' saved without the canonical key '{$canonicalKey}' — sdSettings() already reads the legacy one as a fallback, but run --fix to normalize it");
                        $warnings++;
                    }
                }

                // (d) Malformed colsSDFilters — not valid JSON/array, so
                //     sdNormalizeFilters() silently discards it (empty filter set).
                if (array_key_exists('colsSDFilters', $col) && ! $this->sdFiltersLookValid($col['colsSDFilters'])) {
                    $this->line("🟡 <fg=yellow>searchdropdown: malformed colsSDFilters</> [{$label}] column '{$field}': neither valid JSON nor an array of filters — it will be ignored at runtime");
                    $warnings++;
                }

                // (e) arraySearch column rejected by SqlIdentifier — never
                //     reaches the query, silently.
                $arraySearchRaw = $col['colsSDArraySearch'] ?? null;
                if ($arraySearchRaw !== null) {
                    $arrayCols = is_array($arraySearchRaw) ? $arraySearchRaw : explode(',', (string) $arraySearchRaw);
                    foreach ($arrayCols as $arrayCol) {
                        $arrayCol = trim((string) $arrayCol);
                        if ($arrayCol !== '' && ! SqlIdentifier::isSafe($arrayCol)) {
                            $this->line("🟡 <fg=yellow>searchdropdown: unsafe arraySearch column</> [{$label}] column '{$field}': '{$arrayCol}' rejected by SqlIdentifier — it will never be searched");
                            $warnings++;
                        }
                    }
                }

                // (f) colsSDMode outside model|service — never aliases colsSDTipo.
                if (array_key_exists('colsSDMode', $col) && ! in_array($col['colsSDMode'], ['model', 'service'], true)) {
                    $this->line("🟡 <fg=yellow>searchdropdown: invalid colsSDMode</> [{$label}] column '{$field}': '{$col['colsSDMode']}' is neither 'model' nor 'service' — it is not used as an alias of colsSDTipo (default 'model' applied)");
                    $warnings++;
                }

                // (g) Service-mode class outside the configured namespaces.
                //     Diagnostic only — see config('ptah.crud.sd_service_namespaces').
                $sdTipo = $col['colsSDTipo']
                    ?? (in_array($col['colsSDMode'] ?? null, ['model', 'service'], true) ? $col['colsSDMode'] : 'model');

                if ($sdTipo === 'service' && ! empty($col['colsSDService'])) {
                    $allowedNamespaces = (array) config('ptah.crud.sd_service_namespaces', []);
                    $serviceClass = (string) $col['colsSDService'];
                    $inNamespace = false;

                    foreach ($allowedNamespaces as $namespace) {
                        $prefix = rtrim((string) $namespace, '\\').'\\';
                        if ($serviceClass === $namespace || str_starts_with($serviceClass, $prefix)) {
                            $inNamespace = true;
                            break;
                        }
                    }

                    if (! $inNamespace && $allowedNamespaces !== []) {
                        $this->line("🟡 <fg=yellow>searchdropdown: service outside sd_service_namespaces</> [{$label}] column '{$field}': '{$serviceClass}' outside ".implode(', ', $allowedNamespaces)." — today this is only a diagnosis (config('ptah.crud.sd_service_namespaces'))");
                        $warnings++;
                    }
                }

                // (h) 1.49.0: a service-mode class must implement
                //     SearchDropdownSource — the runtime no longer calls a method
                //     named by the config, so any other class returns nothing.
                if ($sdTipo === 'service') {
                    $sdClass = self::sdServiceClass($col);
                    if ($sdClass !== null && ! is_a($sdClass, SearchDropdownSource::class, true)) {
                        $this->line("🔴 <fg=red>searchdropdown: service without SearchDropdownSource</> [{$label}] column '{$field}': '{$sdClass}' does not implement ".SearchDropdownSource::class.' — since 1.49.0 the dropdown returns nothing. Implement searchDropdown(string $query, string $key)');
                        $errors++;
                    }
                }
            }

            if ($sdConfigChanged) {
                $row->update(['config' => $config]);
            }

            // 8b. Legacy `filters` section — written by ptah:config before
            //     1.28.0, read by NO runtime code (the runtime reads
            //     `customFilters` via FilterService::processCustomFilters), so
            //     every filter stored there is inert. --fix normalises each
            //     entry through FilterRule and folds the usable ones into
            //     `customFilters`, then drops the legacy key. Same shape as the
            //     `styles` -> `contitionStyles` migration above.
            $legacyFilters = $config[FilterRule::LEGACY_SECTION] ?? [];
            if (! empty($legacyFilters) && is_array($legacyFilters)) {
                if ($this->option('fix')) {
                    $migrated = array_values(array_filter(array_map(
                        static fn ($filter): ?array => is_array($filter) ? FilterRule::normalize($filter) : null,
                        $legacyFilters
                    )));

                    $config[FilterRule::SECTION] = array_merge($config[FilterRule::SECTION] ?? [], $migrated);
                    unset($config[FilterRule::LEGACY_SECTION]);
                    $row->update(['config' => $config]);
                    $this->line("🔧 <fg=green>fixed</> legacy filters key [{$label}]: 'filters' → 'customFilters' (".count($migrated).' filter(s) migrated)');
                    $fixed++;
                } else {
                    $this->line("🔴 <fg=red>legacy filters key</> [{$label}]: the key 'filters' is saved (legacy); the runtime reads 'customFilters' — these filters are NOT applied. Run --fix");
                    $errors++;
                }
            }

            // 9. Notification delivery. Rules configured here are inert unless
            //    the model carries the trait, and the audience has to resolve to
            //    somebody. Every branch is warning-only: a rule that delivers to
            //    nobody is a misconfiguration, not a broken config file.
            $notificationRules = $config['notifications']['rules'] ?? [];

            if (is_array($notificationRules) && $notificationRules !== []) {
                $anyNotificationRule = true;

                $modelClass = $introspector->resolveClass($canonical);

                // The trait is what hooks the Eloquent events. Without it the
                // rules sit in the JSON looking correct and nothing ever fires —
                // the exact silent-nothing this check exists for.
                if ($modelClass !== null && ! in_array(SendsCrudNotifications::class, class_uses_recursive($modelClass), true)) {
                    $this->line("🟡 <fg=yellow>notifications: model without the trait</> [{$label}]: ".count($notificationRules)." rule(s) configured but {$modelClass} does not use SendsCrudNotifications — no rule can ever fire");
                    $warnings++;
                }

                foreach ($notificationRules as $index => $rule) {
                    if (! is_array($rule)) {
                        $this->line("🟡 <fg=yellow>notifications: malformed rule</> [{$label}] #{$index}: not an object — the runtime skips it");
                        $warnings++;

                        continue;
                    }

                    $audience = (string) ($rule['audience'] ?? '');
                    $audienceValue = trim((string) ($rule['audienceValue'] ?? ''));

                    if (in_array($audience, ['user', 'role'], true) && $audienceValue === '') {
                        $this->line("🟡 <fg=yellow>notifications: audience without a value</> [{$label}] #{$index}: audience '{$audience}' needs a ".($audience === 'user' ? 'user id' : 'role name').' — the rule delivers to nobody');
                        $warnings++;

                        continue;
                    }

                    // Past the guard above, $audienceValue is non-empty for role/user.
                    if ($audience === 'role' && $this->rolesAreQueryable()) {
                        // Same identity rule as ptah_has_role: case-insensitive,
                        // trimmed, NO slug — separators are not an equivalence
                        // class here (see the wave-5 decision).
                        $exists = Role::query()
                            ->get(['name'])
                            ->contains(fn (Role $role) => mb_strtolower(trim((string) $role->name)) === mb_strtolower($audienceValue));

                        if (! $exists) {
                            $this->line("🟡 <fg=yellow>notifications: unknown role</> [{$label}] #{$index}: no role named '{$audienceValue}' — the rule delivers to nobody");
                            $warnings++;
                        }
                    }

                    if ($audience === 'user' && ! $this->userExists($audienceValue)) {
                        $this->line("🟡 <fg=yellow>notifications: unknown user</> [{$label}] #{$index}: no user with id '{$audienceValue}' — the rule delivers to nobody");
                        $warnings++;
                    }

                    if (trim((string) ($rule['title'] ?? '')) === '') {
                        $this->line("🟡 <fg=yellow>notifications: empty title</> [{$label}] #{$index}: the runtime drops a rule whose resolved title is empty");
                        $warnings++;
                    }
                }
            }

            // Collected for check 6b below (after --fix, $config already reflects
            // the migrated key). Same identifier on a DIFFERENT model is a
            // cross-grant risk — resolution is global by permissionIdentifier.
            $permissionIdentifier = (string) ($config['permissions']['permissionIdentifier'] ?? '');
            if ($permissionIdentifier !== '') {
                $modelsByPermissionIdentifier[$permissionIdentifier][$canonical] = true;
            }
        }

        // 6. Route ambiguity (global + route-specific for the same model).
        foreach ($routesByModel as $canonical => $routes) {
            $hasGlobal = in_array('', $routes, true);
            $specific = array_values(array_filter($routes, fn (string $r) => $r !== ''));

            if ($hasGlobal && $specific !== []) {
                $this->line("ℹ️  <fg=cyan>route fallback</> [{$canonical}]: the global config applies to routes without a config of their own; ".count($specific).' route-specific ('.implode(', ', $specific).') override(s) the global one only on its own route(s)');
            }
        }

        // 7. permissionIdentifier collision across DIFFERENT models. Resolution
        //    (HasCrudForm::authorizeCrudAction / BaseCrud::getEffectivePermissions /
        //    ExportController) is global by this identifier — sharing it grants
        //    cross-model access without anyone intending it. Diagnostic only: does
        //    not change how permissions resolve.
        foreach ($modelsByPermissionIdentifier as $identifier => $models) {
            $modelNames = array_keys($models);

            if (count($modelNames) > 1) {
                $this->line("🟡 <fg=yellow>permissionIdentifier collision</> '{$identifier}': shared by the models ".implode(', ', $modelNames).' — permissions resolve globally by this identifier (cross-grant between screens)');
                $warnings++;
            }
        }

        // 8. obj_key collision across DIFFERENT pages. The BARE map
        //    (PermissionService::buildPermissionMap) is still global by
        //    obj_key — granting access to one object grants it to the other
        //    too — but each grant can now be disambiguated by calling
        //    ptah_can()/check() with the QUALIFIED key ("{page.slug}::{obj_key}",
        //    or "{page.slug}::{section}::{obj_key}" if the same page also
        //    repeats the key across sections) instead of the bare obj_key.
        //    Diagnostic only — does not change how the bare map resolves.
        $objectsByKey = $auditingCandidate ? collect() : PageObject::query()->with('page:id,slug')->get()->groupBy('obj_key');

        foreach ($objectsByKey as $key => $objects) {
            $pageSlugs = $objects->pluck('page.slug')->filter()->unique()->values();

            if ($pageSlugs->count() > 1) {
                $qualifiedForms = $pageSlugs->map(fn ($slug) => "{$slug}::{$key}")->implode(', ');
                $this->line("🟡 <fg=yellow>obj_key collision</> '{$key}': shared by the pages ".implode(', ', $pageSlugs->all())." — the bare map resolves globally by obj_key (cross-grant between pages); use the qualified key to disambiguate: {$qualifiedForms}");
                $warnings++;
            }
        }

        // 10. MASTER role scoped by company_id — PermissionService::queryIsMaster()
        //     resolves MASTER globally and never looks at the binding's
        //     company_id (see that method's docblock), so a company_id here
        //     scopes nothing; it only misleads whoever created the binding
        //     into believing access is limited to that company. Security
        //     alert, not a config defect — does not change how MASTER
        //     resolves. Guarded against the permissions module being
        //     uninstalled (same pattern as rolesAreQueryable()).
        // Only when roles are per company (1.57.0): with
        // ptah.permissions.multi_company off no binding's company_id scopes
        // anything — MASTER included — so there is nothing to be misled about.
        if (! $auditingCandidate && config('ptah.permissions.multi_company', true) && $this->rolesAreQueryable()) {
            try {
                $scopedMasterBindings = UserRole::query()
                    ->whereNotNull('company_id')
                    ->whereHas('role', fn ($q) => $q->where('is_master', true))
                    ->with('role:id,name')
                    ->get();
            } catch (Throwable) {
                $scopedMasterBindings = collect();
            }

            foreach ($scopedMasterBindings as $binding) {
                $this->line("🔴 <fg=red>SECURITY ALERT — MASTER scoped by company_id</> user_id={$binding->user_id} role='{$binding->role?->name}' company_id={$binding->company_id}: MASTER is global (PermissionService::queryIsMaster() ignores company_id) — this binding does NOT restrict access to that company, although it looks like it does");
                $warnings++;
            }
        }

        // 9b. The queue note, emitted once. Delivery is a queued job on purpose
        //     (a notification must never slow down or break the save), but on any
        //     driver other than `sync` that means NOTHING is delivered while no
        //     worker runs — the job just sits in the queue looking like the
        //     feature is broken. We cannot detect a running worker reliably, so
        //     the honest move is to state the condition.
        if ($anyNotificationRule) {
            // 1.50.1: the connection the dispatcher actually uses —
            // ptah.notifications.queue_connection wins over queue.default (with
            // 'sync' there is no worker to wait for, and it still warned).
            $connection = (string) (config('ptah.notifications.queue_connection') ?: config('queue.default'));

            if ($connection !== 'sync') {
                $this->line("ℹ️  <fg=cyan>notifications: queue</> connection '{$connection}' — CRUD notifications are queued jobs, so they are only delivered while a worker is running (`php artisan queue:work`). Nothing is lost meanwhile: the job waits in the queue.");
            }
        }

        $this->newLine();
        $summary = "Checked {$rows->count()} config(s): {$errors} error(s), {$warnings} warning(s)";
        if ($this->option('fix')) {
            $summary .= ", {$fixed} fixed";
        }
        $errors > 0 ? $this->error($summary) : $this->info($summary);

        if ($auditingCandidate && $errors + $warnings > 0) {
            $this->line('Where a finding says "--fix": that rewrites SAVED configs only — fix this JSON by hand, or import it and run ptah:config:doctor --fix.');
        }

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The config given by --file / --config as an unsaved row, null when
     * neither was given (audit the database), false after printing an error.
     *
     * Accepts the bare config and the {model, route, config} envelope that
     * ptah:config:export-all writes.
     */
    protected function candidateRow(ModelIntrospector $introspector): CrudConfig|false|null
    {
        $file = $this->option('file');
        $inline = $this->option('config');

        if (($file === null || $file === '') && ($inline === null || $inline === '')) {
            return null;
        }

        if ($file !== null && $file !== '') {
            if (! is_file((string) $file)) {
                $this->error("File not found: {$file}");

                return false;
            }
            $inline = (string) file_get_contents((string) $file);
        }

        $decoded = json_decode((string) $inline, true);
        if (! is_array($decoded)) {
            $this->error('Invalid JSON: '.(json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : 'not a configuration object'));

            return false;
        }

        $model = (string) ($this->option('model') ?? '');
        $route = (string) ($this->option('route') ?? '');

        if (isset($decoded['config']) && is_array($decoded['config']) && ! isset($decoded['cols'])) {
            $model = $model !== '' ? $model : (string) ($decoded['model'] ?? '');
            $route = $route !== '' ? $route : (string) ($decoded['route'] ?? '');
            $decoded = $decoded['config'];
        }

        if ($model === '') {
            $this->error('Which model is this config for? Pass --model (an export envelope carries it).');

            return false;
        }

        $class = $introspector->resolveClass($model);

        $row = new CrudConfig;
        $row->forceFill([
            'model' => ModelKey::canonical($class ?? $model),
            'route' => $route,
            'config' => $decoded,
        ]);

        return $row;
    }

    /**
     * Whether the roles table can be queried at all. The permissions module is
     * optional, so a host can have notification rules naming a role while the
     * table does not exist — that is not a finding, it is an uninstalled
     * module, and querying it would throw.
     */
    protected function rolesAreQueryable(): bool
    {
        try {
            return Schema::hasTable((new Role)->getTable());
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Whether $id names an existing user, via the configured user model. Returns
     * true (i.e. "no finding") whenever the question cannot be answered — an
     * unresolvable user model or an unreadable table must not be reported as a
     * broken rule.
     */
    protected function userExists(string $id): bool
    {
        if (! ctype_digit($id)) {
            return false;
        }

        /** @var class-string<Model>|mixed $userModel */
        $userModel = config('ptah.permissions.user_model', 'App\Models\User');

        if (! is_string($userModel) || ! class_exists($userModel)) {
            return true;
        }

        try {
            return $userModel::query()->whereKey((int) $id)->exists();
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Resolves whether $key names a registered `PageObject` — bare, or, when
     * it contains `PermissionService::KEY_QUALIFIER`, decomposed into
     * page/section. Mirrors `PermissionService::decomposeQualifiedKey()`'s
     * literal-first order (duplicated here — pure string parsing for a
     * diagnostic, not an authorization decision): a bare `obj_key` that
     * happens to contain `::` is checked as-is FIRST, so it is never wrongly
     * decomposed into a page/section that doesn't exist.
     */
    protected function permissionKeyExists(string $key): bool
    {
        if (PageObject::query()->where('obj_key', $key)->exists()) {
            return true;
        }

        if (! str_contains($key, PermissionService::KEY_QUALIFIER)) {
            return false;
        }

        $parts = explode(PermissionService::KEY_QUALIFIER, $key);

        if (count($parts) >= 3) {
            $bareObjKey = implode(PermissionService::KEY_QUALIFIER, array_slice($parts, 2));
            $pageSlug = $parts[0];
            $section = $parts[1];
        } else {
            $bareObjKey = $parts[1];
            $pageSlug = $parts[0];
            $section = null;
        }

        return PageObject::query()
            ->where('obj_key', $bareObjKey)
            ->when($section !== null, fn ($q) => $q->where('section', $section))
            ->whereHas('page', fn ($q) => $q->where('slug', $pageSlug))
            ->exists();
    }

    /**
     * Structural-only validity check for colsSDFilters (check 5e-d) — a
     * string must decode as valid JSON into an array; anything already an
     * array is accepted as-is. Does NOT validate individual filter items
     * (unsafe columns/operators are silently dropped at runtime by
     * HasCrudSearchDropdown::sdNormalizeFilters() — that degrades safely, so
     * it is not itself an error condition worth flagging here).
     */
    /** The class a service-mode column resolves to, as the runtime does; null if none. */
    private static function sdServiceClass(array $col): ?string
    {
        $target = (string) ($col['colsSDModel'] ?? $col['colsSdTable'] ?? '');
        if ($target === '' && ! empty($col['colsSDService']) && ! empty($col['colsSDServiceMethod'])) {
            $target = rtrim((string) $col['colsSDService'], '\\/').'\\'.$col['colsSDServiceMethod'];
        }
        if (! str_contains($target, '\\')) {
            return null;
        }

        $parts = explode('\\', $target);
        array_pop($parts);
        $class = implode('\\', $parts);

        return class_exists($class) ? $class : 'App\\Services\\'.$class;
    }

    protected function sdFiltersLookValid(mixed $raw): bool
    {
        if ($raw === null || $raw === '') {
            return true;
        }

        if (is_array($raw)) {
            return true;
        }

        if (! is_string($raw)) {
            return false;
        }

        json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE;
    }
}
