<?php

declare(strict_types=1);

namespace Ptah\Services\Validation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Ptah\Enums\CrudConfigEnums;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Support\FilterRule;
use Ptah\Support\ListingCharts;
use Ptah\Support\ListingTabs;
use Ptah\Support\ManyToMany;
use Ptah\Support\Repeater;
use Ptah\Support\SqlIdentifier;
use Ptah\Support\StyleRule;

/**
 * Validator for CRUD configuration arrays.
 *
 * Validates BaseCrud JSON configurations before they are persisted to the database.
 * Ensures that all required fields are present, types are correct, and dependencies are met.
 */
class ConfigSchemaValidator
{
    /**
     * Validate a complete CRUD configuration.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws ConfigValidationException
     */
    public function validate(array $config, string $model): void
    {
        // Validate columns section
        if (isset($config['cols']) && is_array($config['cols'])) {
            $this->validateColumns($config['cols'], $model);
        }

        // Validate actions section
        if (isset($config['actions']) && is_array($config['actions'])) {
            $this->validateActions($config['actions']);
        }

        // Validate filters section
        // `customFilters` is the section the runtime reads
        // (FilterService::processCustomFilters). Validated through the single
        // normaliser so the CLI, the interactive wizard and the visual editor
        // are held to the same contract — see FilterRule.
        if (isset($config[FilterRule::SECTION]) && is_array($config[FilterRule::SECTION])) {
            $this->validateCustomFilters($config[FilterRule::SECTION]);
        }

        // The legacy `filters` section is deliberately NOT validated. It is an
        // orphan (no runtime code reads it) AND its old rules required
        // `colsNomeFisico`, a key the command that wrote the section never
        // produced — it wrote `field`. So validating it only ever reported
        // "malformed" against configs the package itself had created, on top of
        // the separate doctor error that already tells the user to migrate.
        // Same treatment `contitionStyles`/`styles` got in 1.24.0.

        // Validate styles section
        if (isset($config['styles']) && is_array($config['styles'])) {
            $this->validateStyles($config['styles']);
        }

        // Validate joins section
        if (isset($config['joins']) && is_array($config['joins'])) {
            $this->validateJoins($config['joins']);
        }

        $keys = [];
        foreach (is_array($config['tabs'] ?? null) ? array_values($config['tabs']) : [] as $index => $tab) {
            $problem = ListingTabs::problem($tab) ?? (in_array($tab['key'], $keys, true) ? 'another tab has the same key' : null);
            if ($problem !== null) {
                throw ConfigValidationException::invalidTab($index + 1, is_array($tab) && is_string($tab['key'] ?? null) ? $tab['key'] : '', $problem)
                    ->withJsonPath("\$.tabs[{$index}]");
            }
            $keys[] = $tab['key'];
        }

        $keys = [];
        foreach (is_array($config['charts'] ?? null) ? array_values($config['charts']) : [] as $index => $chart) {
            $problem = ListingCharts::problem($chart) ?? (in_array($chart['key'], $keys, true) ? 'another chart has the same key' : null);
            if ($problem !== null) {
                throw ConfigValidationException::invalidChart($index + 1, is_array($chart) && is_string($chart['key'] ?? null) ? $chart['key'] : '', $problem)
                    ->withJsonPath("\$.charts[{$index}]");
            }
            $keys[] = $chart['key'];
        }

        // Validate general settings
        if (isset($config['general']) && is_array($config['general'])) {
            $this->validateGeneralSettings($config['general']);
        }

        // Validate export configuration (additive, non-breaking: an absent
        // section is valid — older configs never had one).
        if (isset($config['exportConfig']) && is_array($config['exportConfig'])) {
            $this->validateExportConfig($config['exportConfig'], $model);
        }
    }

    /**
     * Validate columns configuration.
     *
     * @param  array<int, array<string, mixed>>  $columns
     *
     * @throws ConfigValidationException
     */
    protected function validateColumns(array $columns, string $model): void
    {
        foreach ($columns as $index => $column) {
            // Uma acao de linha E uma coluna `action` em `cols` — e onde a
            // tabela e o editor visual a leem. O validador so a aceitava na
            // secao `actions`, que nada le; aqui ela era recusada como "tipo
            // de coluna invalido", e qualquer save validado (ptah:config,
            // ptah:field) falhava numa tela que tivesse um botao.
            if (($column['colsTipo'] ?? '') === 'action') {
                try {
                    $this->validateActions([$index => $column]);
                } catch (ConfigValidationException $e) {
                    throw $e->withJsonPath("$.cols[{$index}]")->withModel($model);
                }

                continue;
            }

            $this->validateColumn($column, $index, $model);
        }
    }

    /**
     * Validate a single column configuration.
     *
     * @param  array<string, mixed>  $column
     *
     * @throws ConfigValidationException
     */
    protected function validateColumn(array $column, int $index, string $model): void
    {
        // Validate required field: colsNomeFisico
        if (empty($column['colsNomeFisico'])) {
            throw ConfigValidationException::missingRequiredField('colsNomeFisico', 'cols')
                ->withJsonPath("$.cols[{$index}].colsNomeFisico")
                ->withModel($model);
        }

        // Validate colsTipo if present. `''` (empty string) means "no type set"
        // at runtime — the editor's addField() defaults new columns to it — so
        // isset() alone (true for '') would wrongly reject it.
        if (($column['colsTipo'] ?? '') !== '') {
            if (! in_array($column['colsTipo'], CrudConfigEnums::COLUMN_TYPES, true)) {
                throw ConfigValidationException::invalidColumnType(
                    $column['colsNomeFisico'],
                    $column['colsTipo'],
                    CrudConfigEnums::COLUMN_TYPES,
                    'cols'
                )->withJsonPath("$.cols[{$index}].colsTipo")
                    ->withModel($model);
            }

            // Validate type-specific requirements
            $this->validateColumnTypeRequirements($column, $index, $model);
        }

        // Validate renderer if present. `''` is the editor's "Nenhum" option and
        // already means "no renderer" at runtime (see applyCellRenderer()) —
        // isset() alone would reject it just like colsTipo above.
        if (($column['colsRenderer'] ?? '') !== '') {
            $this->validateRenderer($column, $index, $model);
        }

        // Validate mask if present
        if (isset($column['colsMask'])) {
            if (! is_string($column['colsMask'])) {
                throw ConfigValidationException::invalidType(
                    'colsMask',
                    $column['colsMask'],
                    'string',
                    'cols'
                )->withJsonPath("$.cols[{$index}].colsMask")
                    ->withModel($model)
                    ->withSuggestion('Use a single mask value like "money" or "cpf", not an array');
            }
        }
    }

    /**
     * Validate column type-specific requirements.
     *
     * @param  array<string, mixed>  $column
     *
     * @throws ConfigValidationException
     */
    protected function validateColumnTypeRequirements(array $column, int $index, string $model): void
    {
        $type = $column['colsTipo'];
        $field = $column['colsNomeFisico'];

        // Select type requires colsSelect
        if ($type === 'select' && empty($column['colsSelect'])) {
            throw ConfigValidationException::missingDependency(
                $field,
                'colsSelect',
                'cols'
            )->withJsonPath("$.cols[{$index}].colsSelect")
                ->withModel($model);
        }

        // A repeater requires its fields
        if ($type === 'repeater') {
            ['fields' => $fields, 'problem' => $problem] = Repeater::parse($column['colsRepeater'] ?? null);
            if ($problem !== null || $fields === []) {
                throw ($problem !== null ? ConfigValidationException::invalidRepeater($field, $problem) : ConfigValidationException::missingDependency($field, 'colsRepeater', 'cols'))
                    ->withJsonPath("$.cols[{$index}].colsRepeater")
                    ->withModel($model);
            }
        }

        // Many-to-many requires the pivot table and the related model, or a
        // belongsToMany relation with the name of the field
        if ($type === 'manytomany') {
            $needs = [...ManyToMany::PIVOT_KEYS, 'colsSDModel'];
            $given = array_filter($needs, static fn (string $key): bool => $key === 'colsSDModel'
                ? is_string($column[$key] ?? null) && trim($column[$key]) !== ''
                : is_string($column[$key] ?? null) && SqlIdentifier::isSafe(trim($column[$key])));
            $class = str_replace('/', '\\', $model);
            $class = class_exists($class) ? $class : 'App\\Models\\'.$class;
            $relation = array_intersect(ManyToMany::PIVOT_KEYS, $given) === [] && is_a($class, Model::class, true) && ManyToMany::declares(new $class, (string) $field);
            $missing = array_values(array_diff($needs, $given));
            if ($missing !== [] && ! $relation) {
                throw ConfigValidationException::missingDependency($field, $missing[0], 'cols')
                    ->withJsonPath("$.cols[{$index}].{$missing[0]}")
                    ->withModel($model);
            }
        }

        // SearchDropdown requires colsSDModel or colsSDService
        if ($type === 'searchdropdown') {
            if (empty($column['colsSDModel']) && empty($column['colsSDService'])) {
                throw ConfigValidationException::missingDependency(
                    $field,
                    'colsSDModel or colsSDService',
                    'cols'
                )->withJsonPath("$.cols[{$index}]")
                    ->withModel($model);
            }
        }

        // Relation type requires colsRelation
        if ($type === 'relation' && empty($column['colsRelation'])) {
            throw ConfigValidationException::missingDependency(
                $field,
                'colsRelation',
                'cols'
            )->withJsonPath("$.cols[{$index}].colsRelation")
                ->withModel($model);
        }
    }

    /**
     * Validate renderer configuration.
     *
     * @param  array<string, mixed>  $column
     *
     * @throws ConfigValidationException
     */
    protected function validateRenderer(array $column, int $index, string $model): void
    {
        $renderer = $column['colsRenderer'];

        if (! in_array($renderer, CrudConfigEnums::RENDERERS, true)) {
            throw ConfigValidationException::invalidColumnType(
                $column['colsNomeFisico'],
                $renderer,
                CrudConfigEnums::RENDERERS,
                'cols',
                'renderer'
            )->withJsonPath("$.cols[{$index}].colsRenderer")
                ->withModel($model);
        }

        // Badge/pill requires colsRendererBadges
        if (in_array($renderer, ['badge', 'pill'], true) && empty($column['colsRendererBadges'])) {
            throw ConfigValidationException::invalidRendererConfig(
                $renderer,
                'colsRendererBadges'
            )->withJsonPath("$.cols[{$index}].colsRendererBadges")
                ->withModel($model);
        }
    }

    /**
     * Validate actions configuration.
     *
     * @param  array<int, array<string, mixed>>  $actions
     *
     * @throws ConfigValidationException
     */
    protected function validateActions(array $actions): void
    {
        foreach ($actions as $index => $action) {
            // Validate required field: colsNomeLogico
            if (empty($action['colsNomeLogico'])) {
                throw ConfigValidationException::missingRequiredField('colsNomeLogico', 'actions')
                    ->withJsonPath("$.actions[{$index}].colsNomeLogico");
            }

            // Validate action type (must match the types actually executed by
            // the table renderer — see resources/views/livewire/base-crud/partials/_table.blade.php)
            if (isset($action['actionType'])) {
                if (! in_array($action['actionType'], CrudConfigEnums::ACTION_TYPES, true)) {
                    throw ConfigValidationException::invalidColumnType(
                        $action['colsNomeLogico'],
                        $action['actionType'],
                        CrudConfigEnums::ACTION_TYPES,
                        'actions'
                    )->withJsonPath("$.actions[{$index}].actionType");
                }
            }
        }
    }

    /**
     * Validate filters configuration.
     *
     * @param  array<int, array<string, mixed>>  $filters
     *
     * @throws ConfigValidationException
     */
    /**
     * Validates the section the runtime actually reads. The only hard
     * requirement is a field name, because that is the only thing
     * `FilterService::processCustomFilters()` cannot default — rejecting more
     * than this would refuse configs the runtime handles fine.
     *
     * @param  array<int, array<string, mixed>>  $filters
     *
     * @throws ConfigValidationException
     */
    protected function validateCustomFilters(array $filters): void
    {
        foreach ($filters as $index => $filter) {
            if (FilterRule::normalize($filter) === null) {
                throw ConfigValidationException::missingRequiredField(
                    'field',
                    'customFilters'
                )->withJsonPath("$.customFilters[{$index}].field");
            }
        }
    }

    protected function validateFilters(array $filters): void
    {
        foreach ($filters as $index => $filter) {
            // Validate required field: colsNomeFisico
            if (empty($filter['colsNomeFisico'])) {
                throw ConfigValidationException::missingRequiredField('colsNomeFisico', 'filters')
                    ->withJsonPath("$.filters[{$index}].colsNomeFisico");
            }

            // Validate filter type
            if (isset($filter['colsTipo'])) {
                $validTypes = ['boolean', 'select', 'numeric', 'date', 'text'];
                if (! in_array($filter['colsTipo'], $validTypes, true)) {
                    throw ConfigValidationException::invalidColumnType(
                        $filter['colsNomeFisico'],
                        $filter['colsTipo'],
                        $validTypes,
                        'filters'
                    )->withJsonPath("$.filters[{$index}].colsTipo");
                }
            }

            // Validate operator
            if (isset($filter['colsOperator'])) {
                $validOperators = ['eq', 'ne', 'lt', 'gt', 'lte', 'gte', 'like', 'in'];
                if (! in_array($filter['colsOperator'], $validOperators, true)) {
                    throw ConfigValidationException::invalidColumnType(
                        $filter['colsNomeFisico'],
                        $filter['colsOperator'],
                        $validOperators,
                        'filters'
                    )->withJsonPath("$.filters[{$index}].colsOperator");
                }
            }
        }
    }

    /**
     * Validate styles configuration.
     *
     * Accepts BOTH shapes a style rule can arrive in — canonical
     * (field/condition/value/style) and the schema-legacy one
     * (colsNomeFisico/colsOperator/colsValue/colsCss) — via the single
     * normaliser StyleRule::normalize() also used at render time
     * (HasCrudRenderers::getRowStyle()) and by the CLI (StyleParser). This
     * validates the `styles` section only; `contitionStyles` (the key the
     * runtime actually reads) is deliberately left unvalidated here —
     * enforcing this schema on it would break saves from existing editor
     * screens that already persist rules in either shape.
     *
     * @param  array<int, array<string, mixed>>  $styles
     *
     * @throws ConfigValidationException
     */
    protected function validateStyles(array $styles): void
    {
        foreach ($styles as $index => $style) {
            if (StyleRule::normalize($style) === null) {
                $field = (string) ($style['field'] ?? $style['colsNomeFisico'] ?? '');
                $condition = $style['condition'] ?? $style['colsOperator'] ?? null;

                throw ConfigValidationException::invalidColumnType(
                    $field,
                    $condition,
                    StyleRule::CONDITIONS,
                    'styles',
                    'style condition'
                )->withJsonPath("$.styles[{$index}]");
            }
        }
    }

    /**
     * Validate joins configuration.
     *
     * @param  array<int, array<string, mixed>>  $joins
     *
     * @throws ConfigValidationException
     */
    protected function validateJoins(array $joins): void
    {
        $usedTables = [];

        foreach ($joins as $index => $join) {
            // O editor (CrudConfig::addJoin) grava e o runtime
            // (HasCrudQuery::applyJoins) lê 'type'/'table'/'first'/'second' —
            // NÃO 'colsTipo'/'colsTable'/'colsOn'. Uma config antiga pode trazer
            // a forma legada; ela nunca é lida pelo runtime, então é aceita de
            // forma permissiva (sem exigir first/second) só para não quebrar
            // configs existentes.
            $usingLegacyForm = ! isset($join['table']) && isset($join['colsTable']);
            $table = $join['table'] ?? $join['colsTable'] ?? null;
            $type = $join['type'] ?? $join['colsTipo'] ?? null;

            if (empty($table)) {
                throw ConfigValidationException::missingRequiredField('table', 'joins')
                    ->withJsonPath("$.joins[{$index}].table");
            }

            // first/second (a forma do runtime) só são exigidos quando a config
            // não está na forma legada — que não tem correspondência granular.
            if (! $usingLegacyForm) {
                if (empty($join['first'])) {
                    throw ConfigValidationException::missingRequiredField('first', 'joins')
                        ->withJsonPath("$.joins[{$index}].first");
                }

                if (empty($join['second'])) {
                    throw ConfigValidationException::missingRequiredField('second', 'joins')
                        ->withJsonPath("$.joins[{$index}].second");
                }
            }

            // Validate JOIN type — 'type' tem default 'left' em applyJoins(), então
            // só validamos o enum quando o valor está presente.
            if ($type !== null) {
                $validTypes = ['inner', 'left', 'right'];
                if (! in_array(strtolower((string) $type), $validTypes, true)) {
                    throw ConfigValidationException::invalidColumnType(
                        'JOIN',
                        $type,
                        $validTypes,
                        'joins'
                    )->withJsonPath("$.joins[{$index}].type");
                }
            }

            // Check for duplicate tables
            if (in_array($table, $usedTables, true)) {
                throw ConfigValidationException::duplicateConfiguration(
                    'table',
                    $table,
                    'joins'
                )->withJsonPath("$.joins[{$index}].table")
                    ->withSuggestion("Table '{$table}' is already used in another JOIN");
            }

            $usedTables[] = $table;

            // Validate that table exists
            if (! Schema::hasTable($table)) {
                throw ConfigValidationException::invalidJoin(
                    $table,
                    'Table does not exist in database'
                )->withJsonPath("$.joins[{$index}].table");
            }
        }
    }

    /**
     * Validate export configuration (synchronous export + Fase 3 async export).
     *
     * The section itself is optional (checked by the caller); here every KEY
     * inside it is also optional — only type/enum checks when present, so an
     * older config (or one that only sets a couple of keys) stays valid.
     * Unknown keys are ignored (forward-compatible, never rejected).
     *
     * @param  array<string, mixed>  $exportConfig
     *
     * @throws ConfigValidationException
     */
    protected function validateExportConfig(array $exportConfig, string $model): void
    {
        if (isset($exportConfig['enabled']) && ! is_bool($exportConfig['enabled'])) {
            throw ConfigValidationException::invalidType('enabled', $exportConfig['enabled'], 'boolean', 'exportConfig')
                ->withModel($model);
        }

        if (isset($exportConfig['maxRows'])) {
            if (! is_int($exportConfig['maxRows']) || $exportConfig['maxRows'] <= 0) {
                throw ConfigValidationException::invalidType('maxRows', $exportConfig['maxRows'], 'positive integer', 'exportConfig')
                    ->withModel($model)
                    ->withSuggestion('Use a positive integer, e.g. 5000');
            }
        }

        if (isset($exportConfig['formats'])) {
            $validFormats = ['excel', 'pdf'];

            if (! is_array($exportConfig['formats'])) {
                throw ConfigValidationException::invalidType('formats', $exportConfig['formats'], 'array', 'exportConfig')
                    ->withModel($model);
            }

            foreach ($exportConfig['formats'] as $format) {
                if (! in_array($format, $validFormats, true)) {
                    throw ConfigValidationException::invalidColumnType('formats', $format, $validFormats, 'exportConfig')
                        ->withModel($model);
                }
            }
        }

        if (isset($exportConfig['asyncExport'])) {
            if (! is_array($exportConfig['asyncExport'])) {
                throw ConfigValidationException::invalidType('asyncExport', $exportConfig['asyncExport'], 'array', 'exportConfig')
                    ->withModel($model);
            }

            foreach (['enabled', 'excel', 'pdf'] as $flag) {
                if (isset($exportConfig['asyncExport'][$flag]) && ! is_bool($exportConfig['asyncExport'][$flag])) {
                    throw ConfigValidationException::invalidType(
                        "asyncExport.{$flag}",
                        $exportConfig['asyncExport'][$flag],
                        'boolean',
                        'exportConfig'
                    )->withModel($model);
                }
            }
        }
    }

    /**
     * Validate general settings.
     *
     * @param  array<string, mixed>  $settings
     *
     * @throws ConfigValidationException
     */
    protected function validateGeneralSettings(array $settings): void
    {
        // Validate itemsPerPage
        if (isset($settings['itemsPerPage'])) {
            if (! is_int($settings['itemsPerPage']) || $settings['itemsPerPage'] < 1) {
                throw ConfigValidationException::invalidType(
                    'itemsPerPage',
                    $settings['itemsPerPage'],
                    'positive integer',
                    'general'
                )->withSuggestion('Use a value between 5 and 100');
            }
        }

        // Validate cacheTime
        if (isset($settings['cacheTime'])) {
            if (! is_int($settings['cacheTime']) || $settings['cacheTime'] < 0) {
                throw ConfigValidationException::invalidType(
                    'cacheTime',
                    $settings['cacheTime'],
                    'non-negative integer',
                    'general'
                )->withSuggestion('Use seconds (e.g., 300 for 5 minutes)');
            }
        }

        // Validate boolean settings
        $booleanSettings = ['cacheEnabled', 'paginationEnabled', 'exportEnabled', 'broadcastEnabled'];
        foreach ($booleanSettings as $setting) {
            if (isset($settings[$setting]) && ! is_bool($settings[$setting])) {
                throw ConfigValidationException::invalidType(
                    $setting,
                    $settings[$setting],
                    'boolean',
                    'general'
                );
            }
        }
    }
}
