<?php

declare(strict_types=1);

namespace Ptah\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Ptah\Support\UserIdentity;

/**
 * Point an existing `user_preferences.user_id` at the identity the host
 * configured.
 *
 * ── Why this is a command and not a migration ────────────────────────────
 *
 * The obvious vehicle for "fix an existing database" is an upgrade migration,
 * and it is the wrong one here. `PtahServiceProvider` calls
 * `loadMigrationsFrom()`, so a migration the package ships is AUTO-DISCOVERED:
 * it runs on the consumer's next `php artisan migrate`, executed for their own
 * unrelated reasons, in whatever environment that happens to be. Schema
 * arriving that way is a side effect, not a decision — which is the rule
 * `SchemaIsFrozenTest` exists to keep, and it caught this.
 *
 * It matters more than usual here, because this operation can legitimately
 * REFUSE: a database with preferences whose user no longer exists must be
 * looked at by a person. As a migration, that refusal would fail somebody's
 * deploy, for a change they never asked for. As a command, it is run when the
 * operator is ready and reading the output.
 *
 * ── What it will not do ──────────────────────────────────────────────────
 *
 * It deletes nothing. Orphan rows stop the run with a count, because the
 * package cannot know whether they belong to an identity the host abandoned
 * but still means to restore. And it leaves the column TYPE alone: moving a
 * populated `bigint` to `uuid` is a data migration, not a schema tweak, and
 * doing it unattended would be worse than the defect.
 *
 * Uso:
 *   php artisan ptah:preferences:realign --dry-run
 *   php artisan ptah:preferences:realign
 */
class PreferencesRealignCommand extends Command
{
    protected $signature = 'ptah:preferences:realign
        {--dry-run : Show what would change and exit}
        {--force : Skip the confirmation prompt (for deploy scripts)}';

    protected $description = 'Realign user_preferences.user_id to the configured identity table';

    public function handle(): int
    {
        if (! Schema::hasTable('user_preferences')) {
            $this->components->error('The user_preferences table does not exist — run `php artisan migrate` first.');

            return self::FAILURE;
        }

        $identity = UserIdentity::resolve();
        $current = self::currentTarget();
        $wanted = $identity->shouldConstrain() ? $identity->table : null;

        $this->components->twoColumnDetail('Identidade configurada', $identity->table.'.'.$identity->keyName);
        $this->components->twoColumnDetail('Current FK', $current ?? '<none>');
        $this->components->twoColumnDetail('Wanted FK', $wanted === null ? '<none>' : $wanted.'.'.$identity->keyName);

        if ($current === $wanted) {
            $this->components->info('Nothing to do: the foreign key already points to the right place.');

            return self::SUCCESS;
        }

        if ($wanted !== null) {
            $orphans = $this->orphanCount($identity);

            $this->components->twoColumnDetail('Preferences without a matching user', (string) $orphans);

            if ($orphans > 0) {
                $this->components->error(
                    "There are {$orphans} preference(s) whose user_id does not exist in [{$identity->table}]. ".
                    'Review and clean them by hand before realigning — this command deletes no data.'
                );
                $this->line('  Para inspecionar:');
                $this->line("  select * from user_preferences p where p.user_id not in (select {$identity->keyName} from {$identity->table});");

                return self::FAILURE;
            }
        }

        if ($this->option('dry-run')) {
            $this->components->info('Dry-run: nothing was changed.');

            return self::SUCCESS;
        }

        // Operação de esquema em tabela de produção: confirmada por uma pessoa,
        // salvo quando um script de deploy assume a decisão com --force.
        if (! $this->option('force') && ! $this->confirmToProceed($current, $wanted)) {
            $this->components->warn('Cancelado.');

            return self::FAILURE;
        }

        if ($current !== null) {
            Schema::table('user_preferences', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }

        if ($wanted !== null) {
            Schema::table('user_preferences', function (Blueprint $table) use ($identity) {
                $table->foreign('user_id')
                    ->references($identity->keyName)
                    ->on($identity->table)
                    ->cascadeOnDelete();
            });
        }

        $this->components->info('Foreign key realigned.');

        return self::SUCCESS;
    }

    /**
     * The table `user_id` currently points at, or null when unconstrained.
     *
     * `Schema::getForeignKeys()` is native since Laravel 11 — no Doctrine.
     */
    public static function currentTarget(): ?string
    {
        foreach (Schema::getForeignKeys('user_preferences') as $key) {
            if (in_array('user_id', $key['columns'], true)) {
                return $key['foreign_table'];
            }
        }

        return null;
    }

    private function orphanCount(UserIdentity $identity): int
    {
        return DB::table('user_preferences')
            ->whereNotIn('user_id', DB::table($identity->table)->select($identity->keyName))
            ->count();
    }

    private function confirmToProceed(?string $current, ?string $wanted): bool
    {
        $this->newLine();
        $this->warn('  CONFIRMATION — schema change in user_preferences');
        $this->line('  operation ..... '.($current === null ? 'create' : ($wanted === null ? 'drop' : 'replace')).' the foreign key of user_id');
        $this->line('  environment ... '.app()->environment());
        $this->line('  connection .... '.config('database.default'));
        $this->line('  reversible .... yes (run it again with the previous configuration)');
        $this->line('  data .......... no row is deleted');
        $this->newLine();

        return $this->confirm('Continue?', false);
    }
}
