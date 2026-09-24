<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use MeRezaRezaei\Teleframe\Handler\InMemoryCache;
use MeRezaRezaei\Teleframe\Laravel\Console\TstoreCommand;
use MeRezaRezaei\Teleframe\Notify\NoShowWatchdog;
use MeRezaRezaei\Teleframe\Notify\WatchState;
use MeRezaRezaei\Teleframe\Store\Backup\BackupException;
use MeRezaRezaei\Teleframe\Store\Backup\BackupRunIndexContract;
use MeRezaRezaei\Teleframe\Store\Backup\BackupSupport;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseBackupService;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseDumper;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseTarget;
use MeRezaRezaei\Teleframe\Store\Backup\DumpResult;
use MeRezaRezaei\Teleframe\Store\Backup\DumpWorkspace;
use MeRezaRezaei\Teleframe\Store\Backup\EloquentBackupRunIndex;
use MeRezaRezaei\Teleframe\Store\Backup\MemoryBackupRunIndex;
use MeRezaRezaei\Teleframe\Store\Backup\MysqlDumper;
use MeRezaRezaei\Teleframe\Store\Backup\PostgresDumper;
use MeRezaRezaei\Teleframe\Store\ChannelRegistry;
use MeRezaRezaei\Teleframe\Store\Schedules\NullSchedulePublisher;
use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;
use MeRezaRezaei\Teleframe\Store\StoreService;
use Psr\SimpleCache\CacheInterface;
use RuntimeException;
use Throwable;

/**
 * StoreBackupServiceProvider — self-contained wiring for the store backup
 * core (design §2/§5/§7): config merge (teleframe.store.backup.*, its own
 * config file), the five fixed `teleclient.store.backup.*` seams, the
 * boot-time backup-heartbeat watchdog registration, and the `backup` /
 * `schedule` actions on teleframe:tstore. Registered via composer.json
 * extra.laravel.providers — deliberately NOT hooked into
 * TeleframeServiceProvider (parallel-session ownership, never-commit).
 *
 * The service is constructible even unconfigured: the dumper seam binds a
 * dumper that THROWS loud at dump() time when no database driver is
 * configured (no silent no-op), the run ledger falls back to memory, the
 * watchdog stays null-safe, schedules default to null — so `schedule`
 * scaffolding and `backup() -> BackupException` work before any real
 * credentials exist (TStore posture).
 */
final class StoreBackupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/store-backup.php', 'teleframe.store.backup');

        /** @var Repository $config */
        $config = $this->app->make('config');

        $this->registerDumper($config);
        $this->registerRunIndex();
        $this->registerWatchdog();
        $this->registerSchedules();
        $this->registerService($config);
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/config/store-backup.php' => config_path('teleframe-store-backup.php'),
        ], 'teleframe-store-backup-config');

        $this->commands([
            TstoreCommand::class,
        ]);

        $this->registerBackupWatchdog();
    }

    /**
     * teleclient.store.backup.dumper — the DatabaseDumper for the
     * configured driver. RULING: driver '' (or unknown) binds a tiny
     * dumper that throws BackupException at dump() time — the service
     * still constructs (schedule status, ledger) and backup() fails loud,
     * never a silent no-op.
     */
    private function registerDumper(Repository $config): void
    {
        $this->app->bind(BackupSupport::DUMPER_KEY, static function () use ($config): DatabaseDumper {
            $driver = (string) ($config->get('teleframe.store.backup.database.driver') ?? '');

            if ($driver === 'mysql') {
                return new MysqlDumper;
            }

            if ($driver === 'pgsql') {
                return new PostgresDumper;
            }

            return new class implements DatabaseDumper
            {
                public function dump(DatabaseTarget $target, DumpWorkspace $workspace): DumpResult
                {
                    throw new BackupException(
                        'no database driver configured — set teleframe.store.backup.database.driver to mysql|pgsql '
                        .'(or env TELEFRAME_STORE_BACKUP_DB_DRIVER) before running a backup.',
                    );
                }
            };
        });
    }

    /**
     * teleclient.store.backup.index — the BackupRunIndexContract behind
     * the run ledger. Deferred closure: the table probe runs at resolve
     * time, so a boot without the migrated tf_store_backup_runs table (or
     * without any DB seam) falls back to the memory index, never fatals.
     */
    private function registerRunIndex(): void
    {
        $this->app->bind(BackupSupport::INDEX_KEY, static function (): BackupRunIndexContract {
            try {
                if (class_exists('Illuminate\Support\Facades\Schema') && Schema::hasTable('tf_store_backup_runs')) {
                    return new EloquentBackupRunIndex;
                }
            } catch (Throwable) {
                // No DB seam / probe failed — memory ledger, never fatal.
            }

            return new MemoryBackupRunIndex;
        });
    }

    /**
     * teleclient.store.backup.watchdog — ?NoShowWatchdog (heartbeat on the
     * 'backup' topic after every successful dump; a null watchdog = no-op,
     * unconfigured-safe). Built from WatchState over a shared PSR-16 store:
     * the container's CacheInterface binding when present, else a fresh
     * InMemoryCache. Wrapped null-safe — absent Notify classes resolve to
     * null, never fatal.
     */
    private function registerWatchdog(): void
    {
        $this->app->singleton(BackupSupport::WATCHDOG_KEY, static function ($app): ?NoShowWatchdog {
            try {
                $cache = $app->bound(CacheInterface::class)
                    ? $app->make(CacheInterface::class)
                    : new InMemoryCache;

                return new NoShowWatchdog(new WatchState($cache, 'teleframe.notify.watch.'));
            } catch (Throwable) {
                return null;
            }
        });
    }

    /**
     * teleclient.store.backup.schedules — SchedulePublisher seam, null by
     * default (design §5): the one-line cron posture. Hosts rebind a real
     * publisher (Temporal adapter is wave 2).
     */
    private function registerSchedules(): void
    {
        $this->app->singleton(BackupSupport::SCHEDULES_KEY, static fn (): SchedulePublisher => new NullSchedulePublisher);
    }

    /**
     * teleclient.store.backup.service — the DatabaseBackupService
     * orchestrator, built from the four seams above + the tstore store
     * seam + config (accountId, bucket, passphrase). The config-built
     * default DatabaseTarget (teleframe.store.backup.database.*) is bound
     * under its own class name: the core stays config-free (B3 RULING:
     * backup(null) throws — "the Laravel provider builds the default
     * target from config and hands it in"), so the CLI command resolves
     * the same target to pass into backup().
     */
    private function registerService(Repository $config): void
    {
        $this->app->bind(DatabaseTarget::class, static function () use ($config): DatabaseTarget {
            $dbConfig = (array) ($config->get('teleframe.store.backup.database') ?? []);

            return new DatabaseTarget(
                driver: (string) ($dbConfig['driver'] ?? ''),
                database: (string) ($dbConfig['database'] ?? ''),
                host: (string) ($dbConfig['host'] ?? '127.0.0.1'),
                port: (int) ($dbConfig['port'] ?? 0),
                user: (string) ($dbConfig['user'] ?? ''),
                socket: (string) ($dbConfig['socket'] ?? ''),
                tables: isset($dbConfig['tables']) && is_array($dbConfig['tables']) ? $dbConfig['tables'] : null,
            );
        });

        $this->app->singleton(BackupSupport::SERVICE_KEY, static function ($app) use ($config): DatabaseBackupService {
            $store = $app->make(TstoreCommand::SERVICE_KEY);
            if (! $store instanceof StoreService) {
                throw new RuntimeException(TstoreCommand::SERVICE_KEY.' must bind a StoreService — the store backup service builds on the tstore seam.');
            }

            $targetConfig = (array) ($config->get('teleframe.store.backup.target') ?? []);

            $accountId = (int) ($targetConfig['account_id'] ?? 0);
            if ($accountId <= 0) {
                $accountId = (int) ($config->get('teleframe.tstore.account_id') ?? 0);
            }

            $bucket = ChannelRegistry::PREFIX_BACKUP.(string) ($targetConfig['bucket'] ?? 'default');

            return new DatabaseBackupService(
                accountId: $accountId,
                dumper: $app->make(BackupSupport::DUMPER_KEY),
                store: $store,
                runs: $app->make(BackupSupport::INDEX_KEY),
                watchdog: $app->make(BackupSupport::WATCHDOG_KEY),
                passphrase: (string) ($targetConfig['passphrase'] ?? ''),
                bucket: $bucket,
            );
        });
    }

    /**
     * Boot-time heartbeat registration (design §5): with
     * teleframe.store.backup.schedule.enabled, register the 'backup'
     * topic on the watchdog seam so a missed dump raises `backup.missing`
     * through the shipped Notify path. A null watchdog = skip
     * (unconfigured-safe). expect-every = interval ×
     * watchdog_expect_multiplier, floor 3600 s (fresh-install grace).
     */
    private function registerBackupWatchdog(): void
    {
        /** @var Repository $config */
        $config = $this->app->make('config');

        if (! (bool) ($config->get('teleframe.store.backup.schedule.enabled') ?? $config->get('teleframe.store.backup.enabled') ?? false)) {
            return;
        }

        $watchdog = $this->app->make(BackupSupport::WATCHDOG_KEY);
        if (! $watchdog instanceof NoShowWatchdog) {
            return;
        }

        $interval = (int) ($config->get('teleframe.store.backup.schedule.interval_seconds') ?? 86400);
        $multiplier = (int) ($config->get('teleframe.store.backup.schedule.watchdog_expect_multiplier') ?? 2);

        $expectEvery = max(3600, $interval * max(1, $multiplier));
        $watchdog->register('backup', $expectEvery);
    }
}
