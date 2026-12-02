<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Notification;

use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\Notification;
use Ptah\Services\Notification\NotificationService;

/**
 * `ptah:notification-prune` — retention of ptah_notifications. DESTRUCTIVE by
 * nature; these tests only run against the disposable in-memory sqlite database.
 */
class NotificationPruneCommandTest extends NotificationTestCase
{
    private function make(string $key, ?int $readDaysAgo = null, ?int $dismissedDaysAgo = null): Notification
    {
        $notification = $this->app->make(NotificationService::class)->push(1, ['title' => $key, 'dedupe_key' => $key]);
        $notification->forceFill([
            'read_at' => $readDaysAgo === null ? null : now()->subDays($readDaysAgo),
            'dismissed_at' => $dismissedDaysAgo === null ? null : now()->subDays($dismissedDaysAgo),
        ])->save();

        return $notification;
    }

    #[Test]
    public function it_deletes_read_and_dismissed_rows_past_the_window_and_keeps_the_rest(): void
    {
        $read = $this->make('read', 40);
        $dismissed = $this->make('dismissed', null, 40);
        $recent = $this->make('recent', 5);
        $unread = $this->make('unread');

        $this->artisan('ptah:notification-prune', ['--days' => 30])
            ->expectsOutputToContain('Deleted 2')
            ->assertExitCode(0);

        $this->assertNull($read->fresh());
        $this->assertNull($dismissed->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertNotNull($unread->fresh());
    }

    #[Test]
    public function dry_run_counts_but_deletes_nothing(): void
    {
        $this->make('a', 40);
        $this->make('b', null, 40);

        $this->artisan('ptah:notification-prune', ['--days' => 30, '--dry-run' => true])
            ->expectsOutputToContain('Dry-run: 2')
            ->assertExitCode(0);

        $this->assertSame(2, Notification::query()->count());
    }

    #[Test]
    public function days_below_one_is_refused(): void
    {
        $this->make('a', 400);

        $this->artisan('ptah:notification-prune', ['--days' => 0])->assertExitCode(1);
        $this->artisan('ptah:notification-prune', ['--days' => -3])->assertExitCode(1);

        $this->assertSame(1, Notification::query()->count());
    }

    #[Test]
    public function the_days_default_comes_from_the_retention_config(): void
    {
        config(['ptah.notifications.retention_days' => 5]);
        $old = $this->make('old', 10);
        $recent = $this->make('recent', 1);

        $this->artisan('ptah:notification-prune')->assertExitCode(0);

        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
    }

    #[Test]
    public function chunk_of_one_still_deletes_every_matching_row(): void
    {
        $this->make('a', 40);
        $this->make('b', 40);
        $this->make('c', null, 40);

        $this->artisan('ptah:notification-prune', ['--days' => 30, '--chunk' => 1])->assertExitCode(0);

        $this->assertSame(0, Notification::query()->count());
    }

    #[Test]
    public function with_the_module_off_it_warns_and_does_nothing(): void
    {
        config(['ptah.notifications.enabled' => false]);
        NotificationService::forgetTableExistsCache();

        $this->artisan('ptah:notification-prune', ['--days' => 30])
            ->expectsOutputToContain('nothing to prune')
            ->assertExitCode(0);
    }
}
