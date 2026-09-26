<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel;

use MeRezaRezaei\Teleframe\Laravel\StoreBackupServiceProvider;
use MeRezaRezaei\Teleframe\Store\Backup\BackupSupport;
use MeRezaRezaei\Teleframe\Store\Schedules\NullSchedulePublisher;
use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;
use MeRezaRezaei\Teleframe\Store\Schedules\TemporalSchedulePublisher;
use Orchestra\Testbench\TestCase;
use RuntimeException;

/**
 * Cycle 19: the backup schedule publisher is actually built from config.
 *
 * The config key shipped from the beginning — documented as "'null' (off) or
 * 'temporal'" — and was read by NOTHING, while the provider hardcoded
 * NullSchedulePublisher. So install() could only ever answer "skipped (null
 * schedule driver)" and the recurring database dump never fired itself, no
 * matter what the host configured. The user asked, verbatim, for a Laravel
 * install that "can simply dump the laravel database and make a backup from it
 * in schedules" (2026-09-24:45-48).
 *
 * These tests are the difference between a documented key and a working one.
 */
final class BackupSchedulePublisherTest extends TestCase
{
    protected function getPackageProviders(mixed $app): array
    {
        return [StoreBackupServiceProvider::class];
    }

    private function resolve(): SchedulePublisher
    {
        return $this->app->make(BackupSupport::SCHEDULES_KEY);
    }

    public function test_the_default_driver_still_produces_the_null_publisher(): void
    {
        // The shipped default must not change behaviour for an existing host.
        self::assertInstanceOf(NullSchedulePublisher::class, $this->resolve());
    }

    public function test_temporal_now_actually_builds_the_temporal_publisher(): void
    {
        $this->app['config']->set('teleframe.store.backup.schedule.publisher', 'temporal');
        $this->app['config']->set('teleframe.store.backup.schedule.dsn', '10.0.0.5:7233');
        $this->app->forgetInstance(BackupSupport::SCHEDULES_KEY);

        $publisher = $this->resolve();

        self::assertInstanceOf(TemporalSchedulePublisher::class, $publisher);
        self::assertSame(
            '10.0.0.5:7233',
            $publisher->dsn(),
            'the configured DSN must be the one the publisher uses - this is the key that was read by nothing',
        );
    }

    public function test_an_unknown_driver_fails_loudly_instead_of_disabling_the_backup(): void
    {
        $this->app['config']->set('teleframe.store.backup.schedule.publisher', 'carrier-pigeon');
        $this->app->forgetInstance(BackupSupport::SCHEDULES_KEY);

        // Silently falling back to 'null' would leave the host believing its
        // backup schedule is armed while nothing fires. For a backup, a loud
        // refusal is the only safe failure.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('expected null|temporal');

        $this->resolve();
    }

    public function test_constructing_the_publisher_never_dials_temporal(): void
    {
        // Binding must not connect: the standalone-smoke gate constructs every
        // module with no container booted, and a boot-time dial would also
        // mean this package opens a queue connection during a Laravel boot.
        $publisher = new TemporalSchedulePublisher('127.0.0.1:7233');

        self::assertSame('127.0.0.1:7233', $publisher->dsn());
    }
}
