<?php

declare(strict_types=1);

namespace Ptah\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Ptah\Generators\BindingGenerator;
use Ptah\Generators\Contracts\GeneratorInterface;
use Ptah\Generators\ControllerApiGenerator;
use Ptah\Generators\ControllerGenerator;
use Ptah\Generators\CrudConfigGenerator;
use Ptah\Generators\DtoGenerator;
use Ptah\Generators\FactoryGenerator;
use Ptah\Generators\GeneratorResult;
use Ptah\Generators\MigrationGenerator;
use Ptah\Generators\ModelGenerator;
use Ptah\Generators\RepositoryGenerator;
use Ptah\Generators\RepositoryInterfaceGenerator;
use Ptah\Generators\RequestGenerator;
use Ptah\Generators\ResourceGenerator;
use Ptah\Generators\RouteGenerator;
use Ptah\Generators\ServiceGenerator;
use Ptah\Generators\ViewGenerator;
use Ptah\Support\EntityContext;
use Ptah\Support\FieldDefinition;
use Ptah\Support\MenuIconMapper;
use Ptah\Support\MenuRegistryWriter;
use Ptah\Support\MigrationTimestamp;
use Ptah\Support\SchemaInspector;

/**
 * Main Ptah command — generates the complete structure for an entity.
 *
 * Usage:
 *   php artisan ptah:forge Product
 *   php artisan ptah:forge Product/ProductStock
 *   php artisan ptah:forge Product/ProductStock --table=product_stocks
 *   php artisan ptah:forge Product --fields="name:string,price:decimal(10,2):nullable,status:enum(active|inactive)"
 *   php artisan ptah:forge Product/ProductStock --fields="product_id:unsignedBigInteger,quantity:decimal(12,3)"
 *   php artisan ptah:forge Product --api
 *   php artisan ptah:forge Product --no-soft-deletes
 *   php artisan ptah:forge Product --force
 *
 * Architecture (SOLID):
 *  - Single Responsibility : each Generator handles one single artefact
 *  - Open/Closed           : new generators can be added without changing this command
 *  - Liskov Substitution   : all generators implement GeneratorInterface
 *  - Interface Segregation : GeneratorInterface is minimal (generate + shouldRun)
 *  - Dependency Inversion  : Filesystem and SchemaInspector are injected via constructor
 */
class ScaffoldCommand extends Command
{
    protected $signature = 'ptah:forge
        {entity                  : Entity name in PascalCase, with optional subfolder (e.g.: Product, Product/ProductStock)}
        {--table=                : Table name in the database (default: plural snake_case of the entity)}
        {--fields=               : Field definitions: "name:string,price:decimal(10,2):nullable" (bare "decimal" silently becomes decimal(10,2); always state (p,s)) }
        {--db                    : Read fields directly from the database table}
        {--api                   : Also generate the API structure in addition to web (API Controller, API Requests, Swagger and API Routes)}
        {--api-only              : Generate ONLY the API structure, without web views (legacy behaviour of --api)}
        {--no-soft-deletes       : Do not add SoftDeletes to the model}
        {--no-menu               : Do not add entry to MenuRegistry (skip automatic menu generation)}
        {--factory               : Also generate a model factory and a demo seeder from the field types}
        {--force                 : Overwrite existing files without confirmation}';

    protected $description = 'Forge — generates the complete structure for an entity (Model, Migration, DTO, Repository, Service, Controller, Requests, Resource, Views, Routes).';

    public function __construct(
        protected Filesystem $files,
        protected SchemaInspector $inspector,
        protected MenuRegistryWriter $menuWriter,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        // ── Validate entity syntax before touching any file ─────────────────────
        $rawEntity = (string) $this->argument('entity');

        if (! $this->validateEntitySyntax($rawEntity)) {
            return self::FAILURE;
        }

        // ── Subfolder support: accepts Product/ProductStock or Product\ProductStock ──
        $parts = array_values(array_filter(
            array_map('trim', preg_split('/[\\\\\\/]/', $rawEntity))
        ));
        $entity = Str::studly((string) array_pop($parts));
        $subFolder = implode('/', array_map(fn (string $p) => Str::studly($p), $parts)); // e.g.: 'Product'

        $entityLower = $this->toSnakeWithAcronyms($entity);
        $entityPlural = Str::plural($entityLower);
        $entityPluralStudly = Str::studly($entityPlural);
        $table = $this->option('table') ?: $entityPlural;
        $withViews = ! $this->option('api-only'); // false only with --api-only
        $withApi = $this->option('api') || $this->option('api-only');
        // ptah.crud.soft_deletes (1.50.0, never read before) is the default;
        // --no-soft-deletes still turns it off for one entity.
        $withSoftDeletes = ! $this->option('no-soft-deletes') && (bool) config('ptah.crud.soft_deletes', true);
        $force = (bool) $this->option('force');

        // ── Confirm destructive overwrite ───────────────────────────────
        // Without --force, existing files are skipped (never overwritten). With
        // --force they are overwritten in place; require an explicit confirmation
        // in interactive sessions so generated work isn't lost by accident.
        if ($force && $this->input->isInteractive()) {
            $this->components->warn('--force will OVERWRITE existing files for this entity (no backup).');
            if (! $this->confirm('Continue?', false)) {
                $this->components->warn('Aborted.');

                return self::FAILURE;
            }
        }

        // ── Resolve fields ──────────────────────────────────────────────
        try {
            $fields = $this->resolveFields($table);
        } catch (\InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        // ── Build context (immutable, passed to all generators) ─────────
        $context = new EntityContext(
            entity: $entity,
            entityLower: $entityLower,
            entityPlural: $entityPlural,
            entityPluralStudly: $entityPluralStudly,
            table: $table,
            rootNamespace: $this->laravel->getNamespace(),
            timestamp: MigrationTimestamp::next(),
            withViews: $withViews,
            withSoftDeletes: $withSoftDeletes,
            force: $force,
            fields: $fields,
            subFolder: $subFolder,
            withApi: $withApi,
            withFactory: (bool) $this->option('factory'),
        );

        // ── Header ──────────────────────────────────────────────────────
        $this->newLine();
        $displayName = $subFolder ? "{$subFolder}/{$entity}" : $entity;
        $this->components->info("Ptah Forge — Generating: <fg=yellow>{$displayName}</>");
        $modeLabel = match (true) {
            $withViews && $withApi => 'Web + API',
            $withApi => 'API only',
            default => 'Web',
        };
        $this->line("  <fg=gray>Table: {$table} | Fields: ".count($fields).
            " | Mode: {$modeLabel}</>");
        $this->newLine();

        if ($withApi) {
            $this->prepareApi();
        }

        // ── Run generators ───────────────────────────────────────────────
        $results = $this->runGenerators($context);

        // ── Summary table ────────────────────────────────────────────────
        $this->printSummary($results);

        // ── Post-generation hints ────────────────────────────────────────
        $this->printNextSteps($context);

        $hasError = collect($results)->some(fn (GeneratorResult $r) => $r->isError());
        // ── Auto-register menu entry ─────────────────────────────────────────
        if (! $hasError && ! $this->option('no-menu') && $withViews) {
            $this->registerMenuEntry($entity, $subFolder, $entityLower);
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The generated API needs routes/api.php with Sanctum, and the base classes of
     * the api module. A new application has neither, and its API would answer 500.
     */
    protected function prepareApi(): void
    {
        // Both run composer, which a test suite must not do.
        if ($this->laravel->runningUnitTests()) {
            return;
        }

        if (! file_exists(base_path('routes/api.php'))) {
            $this->components->info('First API of this application: running install:api (Sanctum and routes/api.php).');
            $this->call('install:api', ['--without-migration-prompt' => true]);
        }

        if (! file_exists(app_path('Http/Controllers/API/BaseApiController.php'))) {
            $this->components->info('Enabling the api module of ptah.');
            $this->call('ptah:module', ['module' => 'api']);
        }
    }

    // ── Entity syntax validation ────────────────────────────────────────────────

    /**
     * Validates that the entity argument contains no option tokens glued to it.
     *
     * Common mistake: ptah:forge Clients/Client-fields="name:string"
     * instead of:     ptah:forge Clients/Client --fields="name:string"
     *
     * Each segment (split by / or \) must be a plain PascalCase identifier.
     * Returns false and prints a clear error message when it fails.
     */
    /**
     * Converts a PascalCase entity name to snake_case while treating contiguous
     * uppercase sequences (acronyms) as a single word.
     *
     * Examples:
     *   POSSale      → pos_sale       (not p_o_s_sale)
     *   NFItem       → nf_item
     *   PDVSale      → pdv_sale
     *   Product       → product
     *   ProductStock  → product_stock
     *   BusinessPartner → business_partner
     */
    private function toSnakeWithAcronyms(string $value): string
    {
        // 1. Split an uppercase run from the start of a following CamelCase word
        //    e.g. POSSale → POS_Sale,  NFItem → NF_Item
        $value = (string) preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $value);
        // 2. Standard CamelCase split
        //    e.g. Product_Stock → Product_Stock (already correct)
        $value = (string) preg_replace('/([a-z\d])([A-Z])/', '$1_$2', $value);

        return strtolower($value);
    }

    private function validateEntitySyntax(string $rawEntity): bool
    {
        $segments = array_values(array_filter(
            array_map('trim', preg_split('/[\\\\\/]/', $rawEntity))
        ));

        foreach ($segments as $segment) {
            if (! preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $segment)) {
                $this->newLine();
                $this->components->error(
                    "Invalid 'entity' argument: <fg=yellow>{$rawEntity}</>\n".
                    "  Each segment must be a plain PascalCase name (letters and digits only).\n".
                    "  It looks like an option was written without a space.\n".
                    '  Example: <fg=green>php artisan ptah:forge Clients/Client --fields="..."</>'
                );

                return false;
            }
        }

        return true;
    }
    // ── Orchestration ──────────────────────────────────────────────────────

    /**
     * Instantiates and runs all generators in the correct order.
     *
     * @return GeneratorResult[]
     */
    private function runGenerators(EntityContext $context): array
    {
        /** @var GeneratorInterface[] $generators */
        $generators = $this->buildGenerators();

        $results = [];

        foreach ($generators as $generator) {
            if (! $generator->shouldRun($context)) {
                continue;
            }

            // Special generators that produce multiple artefacts
            if ($generator instanceof RequestGenerator) {
                if ($context->withViews) {
                    // Web: Store + Update
                    $results[] = $generator->generateStore($context);
                    $results[] = $generator->generateUpdate($context);
                }
                if ($context->withApi) {
                    // API: Create + Update
                    $results[] = $generator->generateCreateApi($context);
                    $results[] = $generator->generateUpdateApi($context);
                }

                continue;
            }

            if ($generator instanceof RouteGenerator) {
                if ($context->withViews) {
                    $results[] = $generator->generateWebRoute($context);
                }
                if ($context->withApi) {
                    $results[] = $generator->generateApiRoute($context);
                }

                continue;
            }

            if ($generator instanceof FactoryGenerator) {
                $results[] = $generator->generate($context);
                $results[] = $generator->generateSeeder($context);

                continue;
            }

            if ($generator instanceof ViewGenerator) {
                $results[] = $generator->generateView($context, 'index');

                continue;
            }

            $results[] = $generator->generate($context);
        }

        return $results;
    }

    /**
     * Returns all available generators.
     * To add a new generator, simply include it here (OCP).
     *
     * @return GeneratorInterface[]
     */
    private function buildGenerators(): array
    {
        return [
            new ModelGenerator($this->files),
            new MigrationGenerator($this->files),
            new BindingGenerator($this->files),
            new DtoGenerator($this->files),
            new RepositoryInterfaceGenerator($this->files),
            new RepositoryGenerator($this->files),
            new ServiceGenerator($this->files),
            new ControllerGenerator($this->files),
            new ControllerApiGenerator($this->files),
            new RequestGenerator($this->files),
            new ResourceGenerator($this->files),
            new CrudConfigGenerator($this->files),
            new ViewGenerator($this->files),
            new RouteGenerator($this->files),
            new FactoryGenerator($this->files),
        ];
    }

    // ── Field resolution ───────────────────────────────────────────────────

    /**
     * Resolves fields from the provided options.
     *
     * Priority: --db > --fields > none (no fields defined)
     *
     * @return FieldDefinition[]
     */
    private function resolveFields(string $table): array
    {
        if ($this->option('db')) {
            $fields = $this->inspector->fromDatabase($table);

            if (empty($fields)) {
                $this->components->warn("Table [{$table}] not found or has no columns. No fields will be pre-filled.");
            } else {
                $this->components->info(count($fields)." field(s) read from table [{$table}].");
            }

            return $fields;
        }

        if ($fieldsOption = $this->option('fields')) {
            return $this->inspector->fromString($fieldsOption);
        }

        return [];
    }

    // ── Output ─────────────────────────────────────────────────────────────

    /**
     * Displays the results summary table.
     *
     * @param  GeneratorResult[]  $results
     */
    private function printSummary(array $results): void
    {
        $rows = array_map(fn (GeneratorResult $r) => [
            $r->label,
            $r->formattedStatus(),
        ], $results);

        $this->table(['Artifact', 'Status'], $rows);
        $this->newLine();

        $done = count(array_filter($results, fn ($r) => $r->isDone()));
        $skipped = count(array_filter($results, fn ($r) => $r->isSkipped()));
        $errors = count(array_filter($results, fn ($r) => $r->isError()));

        $this->line(
            "  <fg=green>{$done} created</> · ".
            "<fg=yellow>{$skipped} skipped</> · ".
            "<fg=red>{$errors} error(s)</>"
        );

        if ($errors > 0) {
            $this->newLine();
            foreach (array_filter($results, fn ($r) => $r->isError()) as $r) {
                $this->components->error("{$r->label}: {$r->message}");
            }
        }
    }

    /**
     * Says, per foreign key, whether the related model's import was resolved.
     *
     * The point is that whoever ran the command — very often an agent — learns
     * what is left to do from three lines of output, instead of opening every
     * generated model to look for TODOs. Before, every import was a TODO and
     * nothing said so.
     */
    private function printRelationshipImports(EntityContext $context): void
    {
        $imports = $context->relationshipImports();

        if ($imports === []) {
            return;
        }

        $this->line('  <fg=yellow>Relationship imports:</>');

        foreach ($imports as $i) {
            $this->line(match ($i['status']) {
                'resolved', 'package' => "     <fg=green>✔</> {$i['field']} → {$i['fqcn']}",
                'same_namespace' => "     <fg=green>✔</> {$i['field']} → {$i['fqcn']} <fg=gray>(same namespace, no use needed)</>",
                'ambiguous' => "     <fg=yellow>⚠</> {$i['field']} → {$i['model']} is ambiguous: ".implode(', ', $i['candidates']).' — fix the TODO in the model',
                default => "     <fg=yellow>⚠</> {$i['field']} → {$i['model']} not found in app/Models yet — generate it, then fix the TODO in the model",
            });
        }

        $this->newLine();
    }

    /**
     * Displays suggested next steps after generation.
     */
    private function printNextSteps(EntityContext $context): void
    {
        $ns = rtrim($context->rootNamespace, '\\');

        $this->newLine();
        $this->line('  <fg=blue;options=bold>Next steps:</> ');
        $this->newLine();

        $this->line('  <fg=green>✔ Binding automatically registered in AppServiceProvider.</>');
        $this->newLine();

        $this->printRelationshipImports($context);

        $this->line('  <fg=yellow>1. Run the migration:</>');
        $this->line('     <fg=gray>php artisan migrate</>');
        $this->newLine();

        if (! empty($context->fields)) {
            $this->line('  <fg=yellow>2. Review the validation rules in the generated Requests.</>');
            $this->newLine();
        }

        if ($context->withViews) {
            $this->line("  <fg=yellow>Access:</> <fg=gray>/{$context->entityLower}</>");
            $this->newLine();
            $stack = (string) config('ptah.stack', 'livewire');
            $engine = $stack === 'livewire'
                ? 'The screen uses Livewire BaseCrud.'
                : 'The screen uses the '.ucfirst($stack).' <PtahCrud> over the headless API (registered in routes/ptah-screens.php; run npm run build or npm run dev).';
            $this->line("  <fg=blue>→ {$engine} Configuration saved in <fg=gray>crud_configs</> and can be adjusted directly in the database.</>");
        } else {
            $this->line("  <fg=yellow>API Endpoint:</> <fg=gray>/api/{$context->entityPlural}</>");
        }

        $this->newLine();
    }

    /**
     * Registers the entity in MenuRegistry.php for automatic menu generation.
     * Called after successful scaffolding if --no-menu flag is not present.
     *
     * @param  string  $entity  Entity name (ex: VaccinationType)
     * @param  string  $subFolder  Module path (ex: Health)
     * @param  string  $entityLower  URL slug (ex: vaccination_type)
     */
    private function registerMenuEntry(string $entity, string $subFolder, string $entityLower): void
    {
        $registryPath = database_path('seeders/MenuRegistry.php');

        if (! file_exists($registryPath)) {
            $this->components->warn('MenuRegistry.php not found — run ptah:install to create it.');

            return;
        }

        $url = '/'.$entityLower;

        try {
            if (empty($subFolder)) {
                // No module prefix → add as flat root link
                $added = $this->menuWriter->addFlatEntry(
                    entity: $entity,
                    url: $url,
                    registryPath: $registryPath
                );
                $linkLabel = MenuIconMapper::translateEntity($entity);

                if ($added) {
                    $this->newLine();
                    $this->components->info("Menu entry added (flat): <fg=cyan>{$linkLabel}</> (<fg=gray>{$url}</>)");
                    $this->line('  <fg=blue>→ Sync menu: <fg=gray>php artisan ptah:menu-sync</>');
                }
            } else {
                // Has module prefix → add under group
                $added = $this->menuWriter->addEntry(
                    module: $subFolder,
                    entity: $entity,
                    url: $url,
                    registryPath: $registryPath
                );

                if ($added) {
                    $groupLabel = MenuIconMapper::getGroupLabel($subFolder);
                    $linkLabel = MenuIconMapper::translateEntity($entity);

                    $this->newLine();
                    $this->components->info("Menu entry added: <fg=yellow>{$groupLabel}</> → <fg=cyan>{$linkLabel}</> (<fg=gray>{$url}</>)");
                    $this->line('  <fg=blue>→ Sync menu: <fg=gray>php artisan ptah:menu-sync</>');
                }
            }
        } catch (\Exception $e) {
            $this->components->warn("Could not register menu entry: {$e->getMessage()}");
        }
    }
}
