<?php

namespace Ptah\Commands\Config\Wizards;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Ptah\Commands\Config\ModelIntrospector;
use Ptah\Enums\CrudConfigEnums;

class ColumnWizard
{
    protected Command $command;

    protected ModelIntrospector $introspector;

    public function __construct(Command $command, ModelIntrospector $introspector)
    {
        $this->command = $command;
        $this->introspector = $introspector;
    }

    /**
     * Run interactive wizard to configure a column
     */
    public function run(string $modelClass, ?array $existingColumn = null): ?array
    {
        $this->command->info('=== Column Configuration Wizard ===');
        $this->command->newLine();

        // Step 1: Basic Information
        $column = $this->askBasicInfo($existingColumn);

        if (! $column) {
            return null; // User cancelled
        }

        // A select is refused without options, and nothing asked for them.
        if ($column['colsTipo'] === 'select') {
            $column['colsSelect'] = $this->askSelectOptions();
        }

        // Step 2: Renderer Configuration
        if ($this->command->confirm('Configure renderer options?', true)) {
            $column = array_merge($column, $this->askRendererOptions($column));
        }

        // Step 3: Mask Configuration
        if (in_array($column['colsTipo'], ['text', 'number']) && $this->command->confirm('Configure input mask?', false)) {
            $column = array_merge($column, $this->askMaskOptions());
        }

        // Step 4: Validation
        if ($this->command->confirm('Add validation rules?', true)) {
            $column = array_merge($column, $this->askValidationRules($column));
        }

        // Step 5: Relation Configuration (if foreign key or searchdropdown)
        if ($column['colsTipo'] === 'searchdropdown' || $this->introspector->isForeignKey($column['colsNomeFisico'])) {
            if ($this->command->confirm('Configure relation?', true)) {
                $column = array_merge($column, $this->askRelationOptions($column));
            }
        }

        // Step 6: SearchDropdown Configuration
        if ($column['colsTipo'] === 'searchdropdown') {
            $column = array_merge($column, $this->askSearchDropdownOptions());
        }

        // Step 7: Totalizer Configuration
        if (in_array($column['colsTipo'], ['number']) && $this->command->confirm('Add to totalizer?', false)) {
            $column = array_merge($column, $this->askTotalizerOptions());
        }

        // Preview
        $this->previewColumn($column);

        if (! $this->command->confirm('Save this column configuration?', true)) {
            return $this->run($modelClass, $column); // Restart wizard
        }

        return $column;
    }

    /**
     * Ask basic column information
     */
    protected function askBasicInfo(?array $existing = null): ?array
    {
        $field = $this->command->ask('Field name (physical column)', $existing['colsNomeFisico'] ?? null);

        if (! $field) {
            $this->command->warn('Field name is required.');

            return null;
        }

        $label = $this->command->ask('Label (display name)', $existing['colsNomeLogico'] ?? $this->generateLabel($field));

        $type = $this->command->choice(
            'Column type',
            CrudConfigEnums::COLUMN_TYPES,
            $existing['colsTipo'] ?? 0
        );

        $align = $this->command->choice(
            'Text alignment',
            CrudConfigEnums::ALIGNMENTS,
            $existing['colsAlign'] ?? 'text-start'
        );

        // Gravava `colsWidth`, que NADA le: a tabela renderiza
        // `colsMinWidth` (_table.blade.php:198) e o CLI mapeia `min_width=`
        // para ela. A largura respondida aqui era descartada em silencio —
        // mesma familia da opcao inventada que o `--column=` agora denuncia.
        // O valor legado continua sendo lido como default da pergunta, para
        // nao sumir da tela de quem ja respondeu.
        $width = $this->command->ask(
            'Column min-width (e.g., 120px, 20%, blank for none)',
            $existing['colsMinWidth'] ?? $existing['colsWidth'] ?? ''
        );
        $placeholder = $this->command->ask('Placeholder text', $existing['colsPlaceholder'] ?? '');
        $helpText = $this->command->ask('Help text', $existing['colsHelpText'] ?? '');
        $defaultValue = $this->command->ask('Default value', $existing['colsDefaultValue'] ?? '');

        return [
            'colsNomeFisico' => $field,
            'colsNomeLogico' => $label,
            'colsTipo' => $type,
            'colsAlign' => $align,
            // `auto` era o default antigo da pergunta e nao significa nada como
            // min-width, entao vira vazio em vez de virar `min-width: auto`.
            'colsMinWidth' => in_array(strtolower(trim((string) $width)), ['', 'auto'], true) ? '' : $width,
            'colsPlaceholder' => $placeholder,
            'colsHelpText' => $helpText,
            'colsDefaultValue' => $defaultValue,
            'colsGravar' => $this->command->confirm('Save to database?', $existing['colsGravar'] ?? true),
            'colsRequired' => $this->command->confirm('Required field?', $existing['colsRequired'] ?? false),
            'colsIsFilterable' => $this->command->confirm('Filterable?', $existing['colsIsFilterable'] ?? true),
            'colsVisibleList' => $this->command->confirm('Visible in list?', $existing['colsVisibleList'] ?? true),
            'colsEditableForm' => $this->command->confirm('Editable in form?', $existing['colsEditableForm'] ?? true),
        ];
    }

    /**
     * Ask the options of a select
     *
     * @return array<string, string> label => value
     */
    protected function askSelectOptions(): array
    {
        $this->command->info('Enter the options:');
        $options = [];

        while ($this->command->confirm('Add option?', true)) {
            $value = (string) $this->command->ask('Value');

            if ($value === '') {
                break;
            }

            $options[(string) $this->command->ask('Label', ucfirst($value))] = $value;
        }

        return $options;
    }

    /**
     * Ask renderer options
     */
    protected function askRendererOptions(array $column): array
    {
        $renderer = $this->command->choice(
            'Renderer type',
            CrudConfigEnums::RENDERERS,
            $column['colsRenderer'] ?? 'text'
        );

        $config = ['colsRenderer' => $renderer];

        // Renderer-specific options
        match ($renderer) {
            'badge', 'pill' => $config = array_merge($config, $this->askBadgeOptions()),
            'money' => $config = array_merge($config, $this->askMoneyOptions()),
            'number' => $config = array_merge($config, $this->askNumberOptions()),
            'link' => $config = array_merge($config, $this->askLinkOptions()),
            'image' => $config = array_merge($config, $this->askImageOptions()),
            'truncate' => $config['colsRendererMaxChars'] = (int) $this->command->ask('Max characters', 50),
            'date' => $config['colsRendererFormat'] = $this->command->ask('Date format', 'd/m/Y'),
            'datetime' => $config['colsRendererFormat'] = $this->command->ask('Datetime format', 'd/m/Y H:i:s'),
            default => null,
        };

        return $config;
    }

    /**
     * Ask badge/pill color configuration
     */
    protected function askBadgeOptions(): array
    {
        $this->command->info('Configure badge colors for each value:');
        $badges = [];

        while ($this->command->confirm('Add badge color mapping?', true)) {
            $value = (string) $this->command->ask('Value');

            if ($value === '') {
                break;
            }

            // A list of {value, color, label}, which is what the renderer reads:
            // the value => color map it used to write was never drawn.
            $badges[] = [
                'value' => $value,
                'color' => $this->command->choice('Color', CrudConfigEnums::BADGE_COLORS, 0),
                'label' => $this->command->ask('Label', Str::title($value)),
            ];
        }

        return ['colsRendererBadges' => $badges];
    }

    /**
     * Ask money renderer options
     */
    protected function askMoneyOptions(): array
    {
        return [
            'colsRendererCurrency' => $this->command->choice('Currency', CrudConfigEnums::CURRENCIES, 'BRL'),
            'colsRendererDecimals' => (int) $this->command->ask('Decimal places', 2),
        ];
    }

    /**
     * Ask number renderer options
     */
    protected function askNumberOptions(): array
    {
        // 1.50.1: no prefix/suffix questions — the `number` renderer never had them.
        return [
            'colsRendererDecimals' => (int) $this->command->ask('Decimal places', 0),
        ];
    }

    /**
     * Ask link renderer options
     */
    protected function askLinkOptions(): array
    {
        // 1.50.1: the keys the `link` renderer reads (it wrote colsRendererLink /
        // colsRendererTarget, which nothing read).
        return [
            'colsRendererLinkTemplate' => $this->command->ask('Link URL pattern (use %value% or %field% for field values)'),
            'colsRendererLinkNewTab' => $this->command->confirm('Open in a new tab?', false),
        ];
    }

    /**
     * Ask image renderer options
     */
    protected function askImageOptions(): array
    {
        return [
            'colsRendererImageWidth' => $this->command->ask('Image width', '50px'),
            'colsRendererImageHeight' => $this->command->ask('Image height', 'auto'),
        ];
    }

    /**
     * Ask mask options
     */
    protected function askMaskOptions(): array
    {
        $mask = $this->command->choice('Input mask', array_merge(['none'], CrudConfigEnums::MASKS), 'none');

        if ($mask === 'none') {
            return [];
        }

        $config = ['colsMask' => $mask];

        if (str_contains($mask, 'money')) {
            // Sem pergunta de casas decimais: quem define as casas e a mascara
            // registrada (PtahMask); a resposta era gravada e descartada.
            $config['colsMaskTransform'] = $this->command->choice(
                'Transform on save',
                CrudConfigEnums::MASK_TRANSFORMS,
                'money_to_float'
            );
        }

        return $config;
    }

    /**
     * Ask validation rules
     */
    protected function askValidationRules(array $column): array
    {
        $rules = [];

        $this->command->info('Select validation rules:');

        foreach (CrudConfigEnums::COMMON_VALIDATIONS as $key => $description) {
            if ($this->command->confirm("  {$description}?", false)) {
                $rules[] = $key;
            }
        }

        // Custom rules — ptah's FormValidatorService rules, not Laravel's
        // (required is colsRequired; min/max are numeric, minLength/maxLength size).
        if ($this->command->confirm('Add custom validation rules?', false)) {
            $custom = (string) $this->command->ask('Rules separated by | (e.g. minLength:3|unique:products,sku)');
            $rules = array_merge($rules, explode('|', $custom));
        }

        // 1.50.1: colsValidations (plural) is what the form reads; it wrote the
        // singular, plus a custom message nothing read.
        return [
            'colsValidations' => array_values(array_unique(array_filter(array_map('trim', $rules), fn ($r) => $r !== ''))),
        ];
    }

    /**
     * Ask relation options
     */
    protected function askRelationOptions(array $column): array
    {
        $relationName = $this->command->ask(
            'Relation name',
            $this->introspector->suggestRelationName($column['colsNomeFisico'])
        );

        // 1.50.1: the keys the listing reads — the Eloquent relation and the
        // column shown from it. The table/join-column answers had no reader.
        return [
            'colsRelacao' => $relationName,
            'colsRelacaoExibe' => $this->command->ask('Display column of the related model', 'name'),
        ];
    }

    /**
     * Ask SearchDropdown options.
     *
     * Writes the CANONICAL keys HasCrudSearchDropdown::sdSettings() reads
     * directly (colsSDModel/colsSDLabel/colsSDValor/colsSDOrder/colsSDLimit/
     * colsSDInitWithData) — the previous version of this wizard wrote a
     * dialect (colsSdTable/colsSdSelectColumn/colsSdValueColumn/
     * colsSdFilterWhere/colsSdOrderBy/colsSdLimit) that nothing read at the
     * time. Since v1.21, sdSettings() DOES resolve those keys as the legacy
     * CLI-wizard fallback — configs written by the old wizard now work; the
     * canonical keys are still what new writes should produce.
     *
     * "WHERE filter" is now asked in colsSDFilters' own safe JSON shape
     * (a list of {"field","value","op"?} objects) instead of a raw SQL
     * fragment — a free-form WHERE string has no safe translation into the
     * [column, operator, value] triples sdSettings() validates against
     * SqlIdentifier, and accepting one here would reopen exactly the
     * SQL-injection surface that guard exists to close.
     */
    protected function askSearchDropdownOptions(): array
    {
        return [
            'colsSDModel' => $this->command->ask('Search table/model'),
            'colsSDLabel' => $this->command->ask('Display column', 'name'),
            'colsSDValor' => $this->command->ask('Value column', 'id'),
            'colsSDFilters' => $this->command->ask(
                'Static filters as JSON (optional, e.g. [{"field":"active","value":"S"}])',
                ''
            ),
            'colsSDOrder' => $this->command->ask('ORDER BY', 'name ASC'),
            'colsSDLimit' => (int) $this->command->ask('Search result limit', 20),
            'colsSDInitWithData' => $this->command->confirm(
                'Load the list before typing (start with the list loaded)?',
                true
            ),
        ];
    }

    /**
     * Ask totalizer options
     */
    protected function askTotalizerOptions(): array
    {
        // 1.50.1: only the aggregate — ConfigCommand moves it into
        // `totalizadores.columns`, which is what the footer reads. The format
        // questions had no effect: the total uses the column's own renderer.
        return [
            'totalizadorType' => $this->command->choice('Totalizer function', CrudConfigEnums::TOTALIZER_TYPES, 'sum'),
        ];
    }

    /**
     * Preview column configuration
     */
    protected function previewColumn(array $column): void
    {
        $this->command->newLine();
        $this->command->info('=== Column Preview ===');
        $this->command->table(
            ['Property', 'Value'],
            collect($column)->map(fn ($value, $key) => [
                $key,
                is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? 'true' : 'false') : $value),
            ])->toArray()
        );
        $this->command->newLine();
    }

    /**
     * Generate label from field name
     */
    protected function generateLabel(string $field): string
    {
        return ucwords(str_replace('_', ' ', $field));
    }
}
