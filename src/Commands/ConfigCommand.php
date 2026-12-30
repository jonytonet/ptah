<?php

namespace Ptah\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Ptah\Commands\Config\Formatters\TableFormatter;
use Ptah\Commands\Config\ModelIntrospector;
use Ptah\Commands\Config\Parsers\ActionParser;
use Ptah\Commands\Config\Parsers\ColumnParser;
use Ptah\Commands\Config\Parsers\FilterParser;
use Ptah\Commands\Config\Parsers\GeneralParser;
use Ptah\Commands\Config\Parsers\JoinParser;
use Ptah\Commands\Config\Parsers\StyleParser;
use Ptah\Commands\Config\Wizards\ActionWizard;
use Ptah\Commands\Config\Wizards\ColumnWizard;
use Ptah\Commands\Config\Wizards\FilterWizard;
use Ptah\Commands\Config\Wizards\GeneralWizard;
use Ptah\Commands\Config\Wizards\JoinWizard;
use Ptah\Commands\Config\Wizards\StyleWizard;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Services\Validation\ConfigSchemaValidator;
use Ptah\Services\Validation\Formatters\CliErrorFormatter;
use Ptah\Support\FilterRule;
use Ptah\Support\ListingCharts;
use Ptah\Support\ListingTabs;
use Ptah\Support\ModelKey;
use Ptah\Support\SelectOptions;

class ConfigCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ptah:config {model : The model class name (e.g., App\Models\Product)}
                            {--column=* : Add/update column configuration: field:type:modifier:option=value}
                            {--action=* : Add custom action: name:type:value:icon=icon:color=color}
                            {--filter=* : Add custom filter: field:type:operator:label=Label}
                            {--style=* : Add style rule: field:operator:value:css}
                            {--join=* : Add table join: type:table:on:select=field1,field2}
                            {--tab=* : Add/replace a tab over the listing: key:label=Label:color=danger:where=field = value;other IN a,b}
                            {--chart=* : Add/replace a chart over the listing: key:type=breakdown:label=Label:group_by=field, or key:type=trend:aggregate=sum:field=total:group=month:days=365}
                            {--set=* : Set general config: key=value}
                            {--permission=* : Set permission: action=permission}
                            {--list : List current configuration}
                            {--reset : Reset configuration to defaults}
                            {--import= : Import configuration from JSON file}
                            {--export= : Export configuration to JSON file}
                            {--non-interactive : Skip wizard questions, use only provided options}
                            {--route= : Route path to scope this config (empty = global/default)}
                            {--force : No effect (kept so existing scripts do not break)}
                            {--dry-run : Show what would be changed without saving}
                            {--only=* : Process only these sections, comma-separated or repeated (columns,actions,filters,styles,joins,tabs,charts,general,permissions)}
                            {--skip=* : Skip these sections, comma-separated or repeated}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configure CRUD settings for a model via CLI';

    protected ModelIntrospector $introspector;

    protected ColumnParser $columnParser;

    protected ActionParser $actionParser;

    protected FilterParser $filterParser;

    protected StyleParser $styleParser;

    protected JoinParser $joinParser;

    protected GeneralParser $generalParser;

    protected ConfigSchemaValidator $validator;

    protected CliErrorFormatter $errorFormatter;

    protected array $config = [];

    public function __construct()
    {
        parent::__construct();
        $this->introspector = new ModelIntrospector;
        $this->columnParser = new ColumnParser;
        $this->actionParser = new ActionParser;
        $this->filterParser = new FilterParser;
        $this->styleParser = new StyleParser;
        $this->joinParser = new JoinParser;
        $this->generalParser = new GeneralParser;
        $this->validator = new ConfigSchemaValidator;
        $this->errorFormatter = new CliErrorFormatter;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $modelArg = (string) $this->argument('model');

        // Accept the FQCN ("App\Models\Catalog\Product") OR the runtime key
        // ("Catalog/Product"); resolve to the concrete class either way.
        $modelClass = $this->introspector->resolveClass($modelArg);

        if (! $modelClass) {
            $this->error("Model '{$modelArg}' not found or is not a valid Eloquent model.");

            return 1;
        }

        // Always persist/read under the CANONICAL key the runtime looks up — so
        // `ptah:config "App\Models\X"` no longer writes an orphan row the BaseCrud
        // (invoked with "X") never reads.
        $modelKey = ModelKey::canonical($modelClass);

        if ($this->option('force')) {
            $this->components->warn('--force has no effect: the command always merges into the existing config, and --reset always asks.');
        }

        try {
            $this->getSectionsToProcess();
        } catch (\InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return 1;
        }

        // Handle special actions
        if ($this->option('list')) {
            return $this->listConfiguration($modelKey);
        }

        if ($this->option('reset')) {
            return $this->resetConfiguration($modelKey);
        }

        if ($import = $this->option('import')) {
            return $this->importConfiguration($modelKey, $import);
        }

        if ($export = $this->option('export')) {
            return $this->exportConfiguration($modelKey, $export);
        }

        $route = (string) ($this->option('route') ?? '');

        // Load existing configuration
        $this->config = $this->loadConfiguration($modelKey, $route);

        // Determine mode: interactive or declarative
        $hasOptions = $this->option('column')
            || $this->option('action')
            || $this->option('filter')
            || $this->option('style')
            || $this->option('join')
            || $this->option('tab')
            || $this->option('chart')
            || $this->option('set')
            || $this->option('permission');

        if ($this->option('non-interactive') || $hasOptions) {
            // Declarative mode
            $this->info("Processing declarative configuration for {$modelClass}...");
            try {
                $this->processDeclarativeMode($modelClass);
            } catch (\InvalidArgumentException $e) {
                // A parser refusing an option (1.50.0: e.g. --join where=): stop
                // before saving anything, with the parser's own message.
                $this->components->error($e->getMessage());

                return 1;
            }
        } else {
            // Interactive mode
            $this->info("Starting interactive configuration wizard for {$modelClass}...");
            $this->processInteractiveMode($modelClass);
        }

        // Save if not dry-run
        if (! $this->option('dry-run')) {
            if (! $this->saveConfiguration($modelKey, $this->config, $route)) {
                return 1;
            }
            $this->info('✓ Configuration saved successfully!');
        } else {
            $this->warn('Dry-run mode: No changes were saved.');
        }

        return 0;
    }

    /**
     * Adds a column, or merges into the one already configured for that field.
     *
     * Both call sites used to `$this->config['cols'][] = $parsed` — a blind
     * append. Re-running `ptah:config --column="status:select:…"` on a model
     * whose config already had a `status` column therefore produced TWO entries
     * for the same field, and the command still reported success. The listing
     * then rendered the column twice, and which definition won depended on
     * iteration order.
     *
     * Merging (rather than replacing) keeps the keys this invocation did not
     * mention — a label set through the visual editor survives a CLI call that
     * only changes the type. Keys the new definition does set always win.
     *
     * @param  array<string, mixed>  $column
     * @return string 'added' or 'updated', for the caller to report
     */
    /**
     * Say something when a `--column=` option is not one the DSL knows.
     *
     * It used to be written to the config verbatim and read by nobody, and the
     * command reported success — which is how `sortable=true`,
     * `searchable=true` and `badgeMap=` survived in documented examples for
     * releases. The definition is still applied exactly as before; the only
     * change is that the CLI now says which key it did not recognise.
     *
     * @param  array<string, mixed>  $column
     */
    protected function warnUnknownColumnOptions(array $column): void
    {
        $unknown = $column[ColumnParser::UNKNOWN_KEYS] ?? [];

        if (! is_array($unknown) || $unknown === []) {
            return;
        }

        $field = $column['colsNomeFisico'] ?? '?';

        foreach ($unknown as $key) {
            $suggestion = ColumnParser::suggestionFor((string) $key);

            $this->warn(sprintf(
                "  unknown option '%s' on column '%s' — it is stored but nothing reads it%s",
                $key,
                $field,
                $suggestion === null ? '' : "; did you mean `{$suggestion}`?"
            ));
        }
    }

    /**
     * A row action is a COLUMN of type `action` — that is where the table
     * (`_row-action`) and the visual editor read it. This command used to
     * append it to a top-level `actions` section nothing reads: "Actions: 1",
     * "saved successfully", and no button on the screen. Same shape the editor
     * writes (CrudConfig::addAction), upserted by label so a re-run replaces
     * instead of duplicating.
     *
     * @param  array<string, mixed>  $action  ActionParser or ActionWizard output
     */
    protected function upsertAction(array $action): string
    {
        $column = ActionParser::asColumn($action);
        $label = $column['colsNomeLogico'];

        foreach ($this->config['cols'] ?? [] as $i => $existing) {
            if (($existing['colsTipo'] ?? '') === 'action' && ($existing['colsNomeLogico'] ?? '') === $label) {
                $this->config['cols'][$i] = $column;

                return 'updated';
            }
        }

        $this->config['cols'][] = $column;

        return 'added';
    }

    /**
     * `totalizer=sum` on a column (1.50.0). It wrote totalizadorType /
     * totalizadorEnabled INTO the column, and the runtime reads only the
     * screen-level `totalizadores.columns` — the total never appeared. Now it
     * upserts `{field, aggregate}` there and turns `totalizadores.enabled` on.
     * Format and label have no runtime: the footer formats with the column's
     * own renderer.
     */
    protected function moveTotalizerToScreen(array $column): array
    {
        $field = (string) ($column['colsNomeFisico'] ?? '');
        $aggregate = $column['totalizadorType'] ?? null;

        foreach (['totalizadorFormat', 'totalizadorLabel'] as $inert) {
            if (array_key_exists($inert, $column)) {
                $this->warn("  column '{$field}': {$inert} has no effect — the total uses the column's own renderer. Ignored.");
            }
        }

        if (is_string($aggregate) && $aggregate !== '' && $field !== '') {
            $columns = array_values(array_filter(
                (array) ($this->config['totalizadores']['columns'] ?? []),
                fn ($c) => ($c['field'] ?? null) !== $field
            ));
            $columns[] = ['field' => $field, 'aggregate' => strtolower($aggregate)];
            $this->config['totalizadores']['enabled'] = true;
            $this->config['totalizadores']['columns'] = $columns;
        }

        foreach (['totalizadorType', 'totalizadorEnabled', 'totalizadorFormat', 'totalizadorLabel'] as $key) {
            unset($column[$key]);
        }

        return $column;
    }

    protected function upsertColumn(array $column): string
    {
        $explicit = $column[ColumnParser::EXPLICIT_KEYS] ?? null;
        unset($column[ColumnParser::EXPLICIT_KEYS]);

        $this->warnUnknownColumnOptions($column);
        unset($column[ColumnParser::UNKNOWN_KEYS]);

        $column = $this->moveTotalizerToScreen($column);

        $field = $column['colsNomeFisico'] ?? null;

        if ($field === null) {
            $this->config['cols'][] = $column;

            return 'added';
        }

        // The order goes with the options: the one of the previous options would
        // sort the new ones, and a json column alone does not keep any.
        if (! empty($column['colsSelect']) && ! isset($column['colsSelectOrder'])) {
            $column['colsSelectOrder'] = array_values(SelectOptions::normalize($column['colsSelect']));

            if ($explicit !== null) {
                $explicit[] = 'colsSelectOrder';
            }
        }

        foreach ($this->config['cols'] ?? [] as $i => $existing) {
            if (($existing['colsNomeFisico'] ?? null) !== $field) {
                continue;
            }

            // An action is a column of field `id`: `--column=id:…` is not about it.
            if (($existing['colsTipo'] ?? '') === 'action' && ($column['colsTipo'] ?? '') !== 'action') {
                continue;
            }

            // Merge only what the definition actually said. Merging everything
            // let the parser's own DEFAULTS win — most visibly the humanised
            // label, which overwrote whatever the user had set in the visual
            // editor. The interactive wizard supplies no such list, so it
            // merges in full, which is correct there: every value it wrote was
            // answered by the user.
            $incoming = $explicit === null
                ? $column
                : array_intersect_key($column, array_flip($explicit));

            $this->config['cols'][$i] = array_merge($existing, $incoming);

            return 'updated';
        }

        $this->config['cols'][] = $column;

        return 'added';
    }

    /**
     * Process declarative mode using command options
     */
    protected function processDeclarativeMode(string $modelClass): void
    {
        $sections = $this->getSectionsToProcess();

        // Process columns
        if (in_array('columns', $sections) && $this->option('column')) {
            $this->info('Processing columns...');
            foreach ($this->option('column') as $columnConfig) {
                $parsed = $this->parseColumnOption($columnConfig);
                $outcome = $this->upsertColumn($parsed);
                $this->line("  <fg=green>{$outcome}</> column '{$parsed['colsNomeFisico']}'");
            }
        }

        // Process actions
        if (in_array('actions', $sections) && $this->option('action')) {
            $this->info('Processing actions...');
            foreach ($this->option('action') as $actionConfig) {
                $parsed = $this->parseActionOption($actionConfig);
                $this->line('  <fg=green>'.$this->upsertAction($parsed)."</> action '{$parsed['colsNomeLogico']}'");
            }
        }

        // Process filters
        if (in_array('filters', $sections) && $this->option('filter')) {
            $this->info('Processing filters...');
            foreach ($this->option('filter') as $filterConfig) {
                // Falha alto: um operador posicional sumia em silencio e o
                // filtro virava igualdade sem ninguem saber.
                $discarded = FilterParser::discardedTokens($filterConfig);
                if ($discarded !== []) {
                    $this->warn("  --filter \"{$filterConfig}\": ignored ".implode(', ', array_map(fn ($t) => "\"{$t}\"", $discarded))
                        .' — after field:type only key=value is read (operator=LIKE, label=…). See: php artisan ptah:docs filter');
                }

                $parsed = $this->parseFilterOption($filterConfig);
                // FilterRule::SECTION, not 'filters': the runtime reads
                // `customFilters` (FilterService::processCustomFilters via
                // HasCrudQuery) and never looks at `filters`, so every filter
                // this command ever wrote was inert. See FilterRule.
                $this->config[FilterRule::SECTION][] = $parsed;
            }
        }

        // Process styles
        if (in_array('styles', $sections) && $this->option('style')) {
            $this->info('Processing styles...');
            foreach ($this->option('style') as $styleConfig) {
                $parsed = $this->parseStyleOption($styleConfig);
                $this->config['contitionStyles'][] = $parsed;
            }
        }

        // Process joins
        if (in_array('joins', $sections) && $this->option('join')) {
            $this->info('Processing joins...');
            foreach ($this->option('join') as $joinConfig) {
                $parsed = $this->parseJoinOption($joinConfig);
                $this->config['joins'][] = $parsed;
            }
        }

        // Process tabs: the same key again replaces the tab
        if (in_array('tabs', $sections) && $this->option('tab')) {
            $this->info('Processing tabs...');
            foreach ($this->option('tab') as $line) {
                $tab = ListingTabs::fromLine($line);
                if (($problem = ListingTabs::problem($tab)) !== null) {
                    throw new \InvalidArgumentException("--tab \"{$line}\": {$problem}.");
                }
                $tabs = array_column(is_array($this->config['tabs'] ?? null) ? $this->config['tabs'] : [], null, 'key');
                $tabs[$tab['key']] = $tab;
                $this->config['tabs'] = array_values($tabs);
            }
        }

        // Process charts: the same key again replaces the chart
        if (in_array('charts', $sections) && $this->option('chart')) {
            $this->info('Processing charts...');
            foreach ($this->option('chart') as $line) {
                $chart = ListingCharts::fromLine($line);
                if (($problem = ListingCharts::problem($chart)) !== null) {
                    throw new \InvalidArgumentException("--chart \"{$line}\": {$problem}.");
                }
                $charts = array_column(is_array($this->config['charts'] ?? null) ? $this->config['charts'] : [], null, 'key');
                $charts[$chart['key']] = $chart;
                $this->config['charts'] = array_values($charts);
            }
        }

        // Process general settings
        if (in_array('general', $sections) && $this->option('set')) {
            $this->info('Processing general settings...');
            foreach ($this->option('set') as $setting) {
                [$key, $value] = explode('=', $setting, 2);
                $target = GeneralParser::targetKey($key);

                if ($target === null) {
                    $this->warn("  --set \"{$key}\": not read by BaseCrud (no per-screen cache or pagination switch) — ignored.");

                    continue;
                }

                if ($target !== $key) {
                    $this->line("  <fg=gray>--set {$key} → {$target}</>");
                }

                data_set($this->config, $target, GeneralParser::isListKey($target) ? GeneralParser::splitList($value) : $this->castValue($value));
            }
        }

        // Process permissions
        if (in_array('permissions', $sections) && $this->option('permission')) {
            $this->info('Processing permissions...');
            foreach ($this->option('permission') as $permission) {
                [$action, $perm] = explode('=', $permission, 2);
                // Pelo castValue, como o --set nove linhas acima. Sem isto o
                // valor era gravado como STRING, e as quatro chaves booleanas
                // (showCreateButton, showEditButton, showDeleteButton,
                // showTrashButton) ficavam inalcancaveis pela CLI: `(bool)
                // "false"` em PHP e true, e string nao vazia e verdadeira num
                // `&&`. O comando dizia "Configuration saved" e o botao
                // continuava na tela.
                //
                // As outras cinco chaves deste mesmo bloco guardam nome de gate
                // — string — e funcionavam pela mesma linha quebrada. Uma flag
                // que funciona em cinco de nove casos parece uma flag que
                // funciona, e foi assim que isso passou. castValue devolve
                // intacto tudo que nao e true/false/null/numerico, entao as
                // cinco nao mudam de comportamento.
                $this->config['permissions'][$action] = $this->castValue($perm);
            }
        }

        $this->displayConfigSummary();
    }

    /**
     * Process interactive mode with wizards
     */
    protected function processInteractiveMode(string $modelClass): void
    {
        $sections = $this->getSectionsToProcess();

        $this->info("Starting configuration wizard for {$modelClass}");
        $this->newLine();

        // Configure columns
        if (in_array('columns', $sections)) {
            $this->info('📋 Column Configuration');
            $columnWizard = new ColumnWizard($this, $this->introspector);

            while ($this->confirm('Configure a column?', true)) {
                $column = $columnWizard->run($modelClass);

                // Sem interacao (-n) confirm() devolve o padrao (true) e o
                // assistente devolve null (nome do campo vazio): o laco nunca acabava.
                if ($column === null && ! $this->input->isInteractive()) {
                    break;
                }

                if ($column) {
                    $outcome = $this->upsertColumn($column);
                    $this->info("✓ Column '{$column['colsNomeFisico']}' {$outcome}.");
                }
            }
        }

        // Configure actions
        if (in_array('actions', $sections) && $this->confirm('Configure custom actions?', false)) {
            $this->newLine();
            $this->info('⚡ Action Configuration');
            $actionWizard = new ActionWizard($this);

            while ($this->confirm('Add an action?', true)) {
                $action = $actionWizard->run();

                if ($action) {
                    $this->upsertAction($action);
                    $this->info("✓ Action '{$action['actionName']}' added.");
                }
            }
        }

        // Configure filters
        if (in_array('filters', $sections) && $this->confirm('Configure custom filters?', false)) {
            $this->newLine();
            $this->info('🔍 Filter Configuration');
            $filterWizard = new FilterWizard($this);

            while ($this->confirm('Add a filter?', true)) {
                $filter = $filterWizard->run();

                if ($filter) {
                    // The wizard's own vocabulary (colsFilterField/…) is not
                    // what the runtime reads — normalise before storing, and
                    // report the canonical field name rather than a key that
                    // may not survive normalisation.
                    $normalized = FilterRule::normalize($filter);

                    if ($normalized === null) {
                        $this->warn('Filter skipped: no field name given.');

                        continue;
                    }

                    $this->config[FilterRule::SECTION][] = $normalized;
                    $this->info("✓ Filter '{$normalized['field']}' added.");
                }
            }
        }

        // Configure styles
        if (in_array('styles', $sections) && $this->confirm('Configure conditional styles?', false)) {
            $this->newLine();
            $this->info('🎨 Style Configuration');
            $styleWizard = new StyleWizard($this);

            while ($this->confirm('Add a style rule?', true)) {
                $style = $styleWizard->run();

                if ($style) {
                    $this->config['contitionStyles'][] = $style;
                    $this->info('✓ Style rule added.');
                }
            }
        }

        // Configure joins
        if (in_array('joins', $sections) && $this->confirm('Configure table JOINs?', false)) {
            $this->newLine();
            $this->info('🔗 JOIN Configuration');
            $joinWizard = new JoinWizard($this);

            while ($this->confirm('Add a JOIN?', true)) {
                $join = $joinWizard->run();

                if ($join) {
                    $this->config['joins'][] = $join;
                    $this->info("✓ JOIN with '{$join['table']}' added.");
                }
            }
        }

        // Configure general settings
        if (in_array('general', $sections) && $this->confirm('Configure general settings?', true)) {
            $this->newLine();
            $generalWizard = new GeneralWizard($this);
            $generalSettings = $generalWizard->runGeneralSettings($this->config);
            foreach ($generalSettings as $path => $value) {
                data_set($this->config, $path, $value);
            }
            $this->info('✓ General settings configured.');
        }

        // Configure permissions
        if (in_array('permissions', $sections) && $this->confirm('Configure permissions?', false)) {
            $this->newLine();
            $generalWizard = new GeneralWizard($this);
            // Mescla: o assistente devolve so o que foi respondido, e trocar a
            // secao inteira apagava permissionIdentifier e os show*Button.
            $existing = (array) ($this->config['permissions'] ?? []);
            $this->config['permissions'] = array_merge($existing, $generalWizard->runPermissions($existing));
            $this->info('✓ Permissions configured.');
        }

        $this->displayConfigSummary();
    }

    /**
     * Parse column option
     */
    protected function parseColumnOption(string $config): array
    {
        return $this->columnParser->parse($config);
    }

    /**
     * Parse action option
     */
    protected function parseActionOption(string $config): array
    {
        return $this->actionParser->parse($config);
    }

    /**
     * Parse filter option
     */
    protected function parseFilterOption(string $config): array
    {
        return $this->filterParser->parse($config);
    }

    /**
     * Parse style option
     */
    protected function parseStyleOption(string $config): array
    {
        return $this->styleParser->parse($config);
    }

    /**
     * Parse join option
     */
    protected function parseJoinOption(string $config): array
    {
        return $this->joinParser->parse($config);
    }

    /**
     * Get sections to process based on --only and --skip options
     */
    protected function getSectionsToProcess(): array
    {
        $all = ['columns', 'actions', 'filters', 'styles', 'joins', 'tabs', 'charts', 'general', 'permissions'];

        // 1.50.0: `--only=columns,actions` was one value, 'columns,actions',
        // that matched no section — nothing was processed and the command still
        // said "saved successfully". Split on commas, and refuse an unknown name.
        $split = function (array $values) use ($all): array {
            $names = [];
            foreach ($values as $value) {
                foreach (explode(',', (string) $value) as $name) {
                    if (($name = trim($name)) !== '') {
                        $names[] = $name;
                    }
                }
            }
            $unknown = array_diff($names, $all);
            if ($unknown !== []) {
                throw new \InvalidArgumentException('Unknown section(s): '.implode(', ', $unknown).'. Valid: '.implode(', ', $all).'.');
            }

            return $names;
        };

        if ($only = $this->option('only')) {
            return array_values(array_intersect($all, $split($only)));
        }

        if ($skip = $this->option('skip')) {
            return array_values(array_diff($all, $split($skip)));
        }

        return $all;
    }

    /**
     * Load existing configuration from database
     */
    protected function loadConfiguration(string $modelClass, string $route = ''): array
    {
        $config = DB::table('crud_configs')
            ->where('model', $modelClass)
            ->where('route', $route)
            ->first();

        if (! $config) {
            // Fallback to global when a route-specific one doesn't exist yet
            $config = DB::table('crud_configs')
                ->where('model', $modelClass)
                ->where('route', '')
                ->first();
        }

        if ($config) {
            return json_decode($config->config, true);
        }

        return $this->getDefaultConfiguration($modelClass);
    }

    /**
     * Get default configuration
     *
     * No 'styles' and no 'filters' key on purpose. Both used to be seeded empty
     * here, and nothing reads either at render time — getRowStyle() reads 'contitionStyles'. A key
     * that exists only so ptah:config:doctor can migrate it later is an
     * invitation: whoever opens the JSON (person or agent) writes rules into
     * 'styles', because that is where the name makes sense, and those rules
     * silently never apply. The doctor still migrates rows that already carry
     * it; new configs simply never grow one.
     */
    protected function getDefaultConfiguration(string $modelClass): array
    {
        return [
            'cols' => [],
            'joins' => [],
            'permissions' => [],
        ];
    }

    /**
     * Save configuration to database
     */
    /**
     * False when the config fails validation (the error is printed). It used
     * to `exit(1)`, which ends the whole PHP process: fine from a shell, fatal
     * from `Artisan::call()` — ptah:blueprint, a queued job, a test runner all
     * died with it, silently and with nothing saved.
     */
    protected function saveConfiguration(string $modelClass, array $config, string $route = ''): bool
    {
        try {
            // Validate configuration before saving
            $this->validator->validate($config, $modelClass);

            DB::table('crud_configs')->updateOrInsert(
                ['model' => $modelClass, 'route' => $route],
                [
                    'config' => json_encode($config),
                    'updated_at' => now(),
                ]
            );

            // Clear cache
            $cacheKey = $route !== ''
                ? 'ptah.crud.'.str_replace(['/', '\\'], '.', $modelClass).".{$route}"
                : 'ptah.crud.'.str_replace(['/', '\\'], '.', $modelClass);
            cache()->forget($cacheKey);

            return true;
        } catch (ConfigValidationException $e) {
            $this->newLine();
            $this->line($this->errorFormatter->format($e));
            $this->newLine();

            return false;
        }
    }

    /**
     * List current configuration
     */
    protected function listConfiguration(string $modelClass): int
    {
        $route = (string) ($this->option('route') ?? '');
        $config = $this->loadConfiguration($modelClass, $route);

        $formatter = new TableFormatter($this->output);
        $formatter->format($config, $modelClass);

        return 0;
    }

    /**
     * Reset configuration
     */
    protected function resetConfiguration(string $modelClass): int
    {
        $route = (string) ($this->option('route') ?? '');
        $scope = $route !== '' ? "route '{$route}'" : 'global config';

        if (! $this->confirm("Are you sure you want to reset configuration for {$modelClass} ({$scope})?")) {
            $this->info('Reset cancelled.');

            return 0;
        }

        DB::table('crud_configs')
            ->where('model', $modelClass)
            ->where('route', $route)
            ->delete();

        $cacheKey = $route !== ''
            ? 'ptah.crud.'.str_replace(['/', '\\'], '.', $modelClass).".{$route}"
            : 'ptah.crud.'.str_replace(['/', '\\'], '.', $modelClass);
        cache()->forget($cacheKey);

        $this->info('✓ Configuration reset successfully!');

        return 0;
    }

    /**
     * Import configuration from file
     */
    protected function importConfiguration(string $modelClass, string $file): int
    {
        if (! file_exists($file)) {
            $this->error("File not found: {$file}");

            return 1;
        }

        $config = json_decode(file_get_contents($file), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON file: '.json_last_error_msg());

            return 1;
        }

        if (! is_array($config)) {
            $this->error('The file does not hold a configuration object.');

            return 1;
        }

        $route = (string) ($this->option('route') ?? '');

        // Um arquivo do `ptah:config:export-all` vem num envelope
        // {model, route, config}. Gravado como estava, a config ficava sem
        // `cols` nem `permissions` no nivel certo, e o comando dizia "imported
        // successfully" (1.46.3).
        if (isset($config['config']) && is_array($config['config']) && (isset($config['model']) || array_key_exists('route', $config)) && ! isset($config['cols'])) {
            if (isset($config['model']) && ModelKey::canonical((string) $config['model']) !== ModelKey::canonical($modelClass)) {
                $this->error("This export is for {$config['model']}, not {$modelClass}. Use ptah:config:import-all, or the right model.");

                return 1;
            }
            if ($route === '' && is_string($config['route'] ?? null)) {
                $route = $config['route'];
            }
            $config = $config['config'];
        }

        if (! isset($config['cols'])) {
            $this->warn('This configuration has no "cols": the screen will show no columns.');
        }
        if (! $this->saveConfiguration($modelClass, $config, $route)) {
            return 1;
        }
        $this->info("✓ Configuration imported successfully from {$file}");

        return 0;
    }

    /**
     * Export configuration to file
     */
    protected function exportConfiguration(string $modelClass, string $file): int
    {
        $route = (string) ($this->option('route') ?? '');
        $config = $this->loadConfiguration($modelClass, $route);

        file_put_contents($file, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("✓ Configuration exported successfully to {$file}");

        return 0;
    }

    /**
     * Display configuration summary
     */
    protected function displayConfigSummary(): void
    {
        $this->newLine();
        $this->info('Configuration Summary:');
        $this->line('- Columns: '.count($this->config['cols'] ?? []));
        $this->line('- Actions: '.count(array_filter($this->config['cols'] ?? [], fn ($c) => ($c['colsTipo'] ?? '') === 'action')));
        $this->line('- Filters: '.count($this->config[FilterRule::SECTION] ?? []));
        $this->line('- Styles: '.count($this->config['contitionStyles'] ?? []));
        $this->line('- Joins: '.count($this->config['joins'] ?? []));
        if (! empty($this->config['tabs'])) {
            $this->line('- Tabs: '.count($this->config['tabs']));
        }
        if (! empty($this->config['charts'])) {
            $this->line('- Charts: '.count($this->config['charts']));
        }
        $this->newLine();
    }

    /**
     * Cast string value to appropriate type
     */
    protected function castValue(string $value): mixed
    {
        if ($value === 'true') {
            return true;
        }
        if ($value === 'false') {
            return false;
        }
        if ($value === 'null') {
            return null;
        }
        if (is_numeric($value)) {
            return $value + 0;
        }

        return $value;
    }
}
