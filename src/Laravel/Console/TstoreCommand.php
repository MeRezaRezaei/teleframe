<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Notify\NoShowWatchdog;
use MeRezaRezaei\Teleframe\Store\Backup\BackupScheduleSpec;
use MeRezaRezaei\Teleframe\Store\Backup\BackupSupport;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseBackupService;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseTarget;
use MeRezaRezaei\Teleframe\Store\StoreService;
use RuntimeException;

/**
 * artisan teleframe:tstore (verbatim S1–S11, plan W7): the CLI shell over
 * StoreService — buckets (list registry), sync (walk dialogs + upsert
 * buckets), put/get, ls, index (S3 media walk of a data channel), verify,
 * prune (hot-cache sweep), work (drain the async upload queue), schedules
 * (probe/install Temporal schedules).
 *
 * Every dependency comes from the container through the six public bind
 * keys below (mirrors BackfillCommand/BackupCommand seams). The provider
 * default resolves from teleframe.tstore config; hosts rebind any key.
 *
 * `backup` and `schedule` (design 2026-09-24 §7) are the store-backup
 * face: `backup` runs one DB dump → sealed put → run-ledger row →
 * heartbeat (seams under BackupSupport from StoreBackupServiceProvider);
 * `schedule` describes the BackupScheduleSpec install payload and the
 * watchdog registration status for the 'backup' topic.
 */
final class TstoreCommand extends Command
{
    /** Container seam: callable(string $bucket): TelegramStoreChannel */
    public const CHANNEL_FACTORY_KEY = 'teleclient.tstore.channel-factory';

    /** Container seam: StoreIndexContract */
    public const INDEX_KEY = 'teleclient.tstore.index';

    /** Container seam: HotCacheContract */
    public const HOT_CACHE_KEY = 'teleclient.tstore.hot-cache';

    /** Container seam: UploadQueueContract */
    public const QUEUE_KEY = 'teleclient.tstore.queue';

    /** Container seam: SchedulePublisher */
    public const SCHEDULES_KEY = 'teleclient.tstore.schedules';

    /** Container seam: StoreService (built from the four seams above) */
    public const SERVICE_KEY = 'teleclient.tstore.service';

    private const ACTIONS = ['buckets', 'sync', 'put', 'get', 'ls', 'index', 'verify', 'prune', 'work', 'schedules', 'backup', 'schedule'];

    protected $signature = 'teleframe:tstore
        {action : buckets|sync|put|get|ls|index|verify|prune|work|schedules|backup|schedule}
        {bucket? : Bucket name (put/get/ls/index/verify)}
        {name? : Object name (put/get/verify)}
        {source? : Source path for put}
        {--mode=raw : raw|sealed}
        {--passphrase= : Object passphrase (sealed put/get/verify) — or env TELEGRAM_TSTORE_PASSPHRASE}
        {--mime=application/octet-stream : MIME for put}
        {--queued : Dispatch through the async queue instead of inline}
        {--buckets= : Comma-separated buckets for sync}
        {--max=1 : Job count for work}
        {--out= : Write get output to a file instead of stdout}';

    protected $description = 'Telegram-backed encrypted archive: buckets, sync, put, get, ls, index, verify, prune, work, schedules; store backup: dump the host DB to a channel (backup) and inspect the schedule/watchdog (schedule)';

    protected $aliases = [];

    public function handle(): int
    {
        $action = (string) $this->argument('action');
        if (! in_array($action, self::ACTIONS, true)) {
            $this->error("unknown action \"{$action}\" — expected ".implode('|', self::ACTIONS).'.');

            return self::FAILURE;
        }

        try {
            return match ($action) {
                'buckets' => $this->buckets(),
                'sync' => $this->sync(),
                'put' => $this->put(),
                'get' => $this->get(),
                'ls' => $this->ls(),
                'index' => $this->index(),
                'verify' => $this->verify(),
                'prune' => $this->prune(),
                'work' => $this->work(),
                'schedules' => $this->schedules(),
                'backup' => $this->backup(),
                'schedule' => $this->schedule(),
            };
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function buckets(): int
    {
        $rows = $this->storeService()->buckets();
        if ($rows === []) {
            $this->info('No buckets registered yet (run teleframe:tstore sync).');

            return self::SUCCESS;
        }

        $this->table(['bucket', 'kind', 'channel_id'], array_map(
            static fn (array $row): array => [$row['bucket'], $row['kind'], $row['channel_id']],
            $rows,
        ));

        return self::SUCCESS;
    }

    private function sync(): int
    {
        $list = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('buckets')))));
        $report = $this->storeService()->syncRegistry($list);
        $this->info("Registry sync: walked {$report['walked']} dialogs, upserted {$report['upserted']} buckets.");

        return self::SUCCESS;
    }

    private function put(): int
    {
        $bucket = (string) $this->argument('bucket');
        $name = (string) $this->argument('name');
        $source = (string) $this->argument('source');
        if ($bucket === '' || $name === '' || $source === '') {
            $this->error('put needs bucket, name and a source path.');

            return self::FAILURE;
        }

        $result = $this->storeService()->put(
            $bucket,
            $name,
            $source,
            (string) $this->option('mode'),
            $this->passphrase(),
            (string) $this->option('mime'),
            (bool) $this->option('queued'),
        );

        if ($result['queued']) {
            $this->info("Queued upload job {$result['job']} for {$bucket}/{$name}.");

            return self::SUCCESS;
        }

        $this->info("Uploaded {$bucket}/{$name} (".$result['object']['size'].' bytes, '
            .$result['manifest']['mode'].', '.count($result['manifest']['chunks']).' chunks).');

        return self::SUCCESS;
    }

    private function get(): int
    {
        $bucket = (string) $this->argument('bucket');
        $name = (string) $this->argument('name');
        if ($bucket === '' || $name === '') {
            $this->error('get needs bucket and name.');

            return self::FAILURE;
        }

        $bytes = $this->storeService()->get($bucket, $name, $this->passphrase());
        $out = (string) ($this->option('out') ?? '');
        if ($out !== '') {
            file_put_contents($out, $bytes);
            $this->info("Wrote {$bucket}/{$name} to {$out} (".strlen($bytes).' bytes).');

            return self::SUCCESS;
        }

        $this->line($bytes);

        return self::SUCCESS;
    }

    private function ls(): int
    {
        $bucket = (string) $this->argument('bucket');
        if ($bucket === '') {
            $this->error('ls needs a bucket.');

            return self::FAILURE;
        }

        $rows = $this->storeService()->objects($bucket);
        if ($rows === []) {
            $this->info("No objects in {$bucket}.");

            return self::SUCCESS;
        }

        $this->table(['name', 'mode', 'size', 'sha256'], array_map(
            static fn (array $row): array => [
                $row['name'],
                $row['mode'],
                $row['size'],
                substr((string) (($row['chunks'][0]['sha256'] ?? $row['metadata']['sha256'] ?? '')), 0, 16).'…',
            ],
            $rows,
        ));

        return self::SUCCESS;
    }

    private function index(): int
    {
        $bucket = (string) $this->argument('bucket');
        if ($bucket === '') {
            $this->error('index needs a data bucket.');

            return self::FAILURE;
        }

        $count = $this->storeService()->indexDataChannel($bucket);
        $this->info("Indexed {$count} media rows from {$bucket}.");

        return self::SUCCESS;
    }

    private function verify(): int
    {
        $bucket = (string) $this->argument('bucket');
        $name = (string) $this->argument('name');
        if ($bucket === '' || $name === '') {
            $this->error('verify needs bucket and name.');

            return self::FAILURE;
        }

        $report = $this->storeService()->verify($bucket, $name, $this->passphrase());
        if ($report['ok'] === true) {
            $this->info("{$bucket}/{$name} verifies OK (".$report['chunks'].' chunks).');

            return self::SUCCESS;
        }

        foreach ($report['errors'] as $error) {
            $this->error($error);
        }

        return self::FAILURE;
    }

    private function prune(): int
    {
        $evicted = $this->storeService()->prune();
        $this->info("Hot-cache sweep evicted {$evicted} chunk(s).");

        return self::SUCCESS;
    }

    private function work(): int
    {
        $queue = $this->getLaravel()->make(self::QUEUE_KEY);
        if (! $queue->isAsync()) {
            $this->info('Queue driver is sync — nothing to drain. Use put --queued with the amqp driver.');

            return self::SUCCESS;
        }

        $service = $this->storeService();
        $max = max(1, (int) $this->option('max'));
        $handled = $queue->consume(static fn (array $payload): mixed => $service->putFromJob($payload), $max);
        $this->info("Drained {$handled} upload job(s).");

        return self::SUCCESS;
    }

    private function schedules(): int
    {
        $publisher = $this->getLaravel()->make(self::SCHEDULES_KEY);
        $this->info($publisher->describe());

        return self::SUCCESS;
    }

    /**
     * One store-backup run (design 2026-09-24 §4): DB dump → sealed put
     * into the configured teleframe-backup: bucket → run-ledger row →
     * heartbeat. `--queued` hands the upload to the async queue when the
     * host runs one (sync driver runs inline regardless).
     *
     * The target is the config-built default (teleframe.store.backup.
     * database.*) that StoreBackupServiceProvider binds under
     * DatabaseTarget::class — the core never fabricates one config-free
     * (B3 RULING: backup(null) throws), so the CLI resolves it here.
     */
    private function backup(): int
    {
        // The config-built default target (teleframe.store.backup.
        // database.*) that StoreBackupServiceProvider binds under
        // DatabaseTarget::class. Without the provider the container throws
        // (BindingResolutionException — a RuntimeException, loud through
        // handle()) — the core never fabricates a target config-free.
        $target = $this->getLaravel()->make(DatabaseTarget::class);

        $report = $this->backupService()->backup(
            $target,
            (bool) $this->option('queued'),
        );

        $rows = [];
        foreach ($report->toArray() as $key => $value) {
            $rows[] = [$key, is_scalar($value) ? (string) $value : json_encode($value, JSON_THROW_ON_ERROR)];
        }

        $this->table(['key', 'value'], $rows);
        $this->info('Backup stored: '.$report->name.' → '.$report->bucket
            .' ('.$report->bytes.' bytes, '.$report->chunks.' chunks, '.$report->mode.($report->queued ? ', queued' : '').').');

        return self::SUCCESS;
    }

    /**
     * Describe the backup schedule seam (design §5): the BackupScheduleSpec
     * install payload + the watchdog registration status for 'backup'.
     */
    private function schedule(): int
    {
        $spec = $this->scheduleSpec();
        $this->info($spec->describe());

        $watchdog = $this->getLaravel()->make(BackupSupport::WATCHDOG_KEY);
        if (! $watchdog instanceof NoShowWatchdog) {
            $this->info('Watchdog: no seam bound ('.BackupSupport::WATCHDOG_KEY.') — the "backup" heartbeat is not registered.');

            return self::SUCCESS;
        }

        if ($watchdog->isRegistered('backup')) {
            $expectEvery = $watchdog->registrations()['backup']['expected_every'];
            $lastSeen = $watchdog->lastSeen('backup');
            $this->info('Watchdog: "backup" registered (expectEverySeconds '.$expectEvery.', lastSeen '
                .($lastSeen === null ? 'never (grace period)' : gmdate('c', $lastSeen)).').');
        } else {
            $this->info('Watchdog: "backup" is NOT registered (set teleframe.store.backup.schedule.enabled).');
        }

        return self::SUCCESS;
    }

    private function backupService(): DatabaseBackupService
    {
        $service = $this->getLaravel()->make(BackupSupport::SERVICE_KEY);
        if (! $service instanceof DatabaseBackupService) {
            throw new RuntimeException(BackupSupport::SERVICE_KEY.' must bind a '.DatabaseBackupService::class.'.');
        }

        return $service;
    }

    /**
     * The BackupScheduleSpec for the current interval — built directly from
     * teleframe.store.backup.schedule.interval_seconds (the core service
     * has no schedule() accessor: BackupScheduleSpec is a plain-PHP
     * config→install-payload builder, design §5).
     */
    private function scheduleSpec(): BackupScheduleSpec
    {
        $interval = (int) ($this->getLaravel()->make('config')->get('teleframe.store.backup.schedule.interval_seconds') ?? 86400);

        return new BackupScheduleSpec($interval);
    }

    private function storeService(): StoreService
    {
        $service = $this->getLaravel()->make(self::SERVICE_KEY);
        if (! $service instanceof StoreService) {
            throw new RuntimeException(self::SERVICE_KEY.' must bind a StoreService.');
        }

        return $service;
    }

    private function passphrase(): ?string
    {
        $passphrase = (string) $this->option('passphrase');

        return $passphrase !== '' ? $passphrase : null;
    }
}
