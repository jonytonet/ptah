<?php

declare(strict_types=1);

namespace Ptah\Commands;

use Illuminate\Console\Command;
use Ptah\Services\Notification\NotificationService;

/**
 * NotificationPruneCommand — deletes notifications past the retention window,
 * through {@see NotificationService::purgeRead()}: READ ones (counted from
 * `read_at`) and DISMISSED ones (from `dismissed_at`). Unread, non-dismissed
 * notifications are never touched. Meant to run on a schedule (e.g. daily).
 *
 * ⚠ DESTRUTIVO — rows are deleted for good (no SoftDeletes on the model).
 *
 * Uso:
 *   php artisan ptah:notification-prune             # config('ptah.notifications.retention_days', 30)
 *   php artisan ptah:notification-prune --days=14
 *   php artisan ptah:notification-prune --dry-run   # count only, no deletion
 *   php artisan ptah:notification-prune --chunk=500
 */
class NotificationPruneCommand extends Command
{
    protected $signature = 'ptah:notification-prune
        {--days= : Retention window in days. Defaults to config(ptah.notifications.retention_days, 30)}
        {--chunk=1000 : Number of rows deleted per batch}
        {--dry-run : Only count the rows that would be deleted, without deleting them}';

    protected $description = 'Delete read or dismissed ptah_notifications rows older than the retention window (DESTRUCTIVE)';

    public function handle(NotificationService $notifications): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null
            ? (int) $daysOption
            : (int) config('ptah.notifications.retention_days', 30);

        if ($days < 1) {
            $this->components->error("--days must be >= 1 (got: {$days}) — refused, so the whole table is not wiped by accident.");

            return self::FAILURE;
        }

        if (! $notifications->tableExists()) {
            $this->components->warn('Notifications are off or the ptah_notifications table does not exist — nothing to prune.');

            return self::SUCCESS;
        }

        $chunk = max(1, (int) $this->option('chunk'));

        if ($this->option('dry-run')) {
            $count = $notifications->purgeRead($days, $chunk, true);
            $this->components->info("Dry-run: {$count} notification(s) read or dismissed more than {$days} day(s) ago would be deleted (nothing was deleted).");

            return self::SUCCESS;
        }

        $deleted = $notifications->purgeRead($days, $chunk);

        $this->components->info($deleted === 0
            ? "No notification read or dismissed more than {$days} day(s) ago — nothing to delete."
            : "Deleted {$deleted} notification(s) read or dismissed more than {$days} day(s) ago.");

        return self::SUCCESS;
    }
}
