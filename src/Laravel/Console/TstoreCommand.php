<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Notify\NoShowWatchdog;
use MeRezaRezaei\Teleframe\Store\Backup\BackupException;
use MeRezaRezaei\Teleframe\Store\Backup\BackupRunIndexContract;
use MeRezaRezaei\Teleframe\Store\Backup\BackupScheduleSpec;
use MeRezaRezaei\Teleframe\Store\Backup\BackupSupport;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseBackupService;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseTarget;
use MeRezaRezaei\Teleframe\Store\Backup\TemporalBackupScheduler;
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

    private const ACTIONS = ['buckets', 'sync', 'put', 'get', 'ls', 'index', 'verify', 'prune', 'work', 'schedules', 'backup', 'schedule', 'publish'];

    protected $signature = 'teleframe:tstore
        {action : buckets|sync|put|get|ls|index|verify|prune|work|schedules|backup|schedule|publish}
        {bucket? : Bucket name (put/get/ls/index/verify/publish)}
        {name? : Object name (put/get/verify) — for publish, the SOURCE message id}
        {source? : Source path for put — for publish, the destination inputPeer as JSON}
        {--mode=raw : raw|sealed}
        {--passphrase-file= : Read the object passphrase from a file (0600) — or env TELEGRAM_TSTORE_PASSPHRASE}
        {--ask-passphrase : Prompt for the object passphrase on a hidden TTY prompt}
        {--mime=application/octet-stream : MIME for put}
        {--queued : Dispatch through the async queue instead of inline}
        {--buckets= : Comma-separated buckets for sync}
        {--max=1 : Job count for work}
        {--out= : Write get output to a file instead of stdout}
        {--caption= : Caption for publish}
        {--peer= : Destination inputPeer as JSON — an alternative to the source argument}
        {--prune= : backup — keep the newest N runs in the bucket, delete the rest (0 = delete all)}';

    protected $description = 'Telegram-backed encrypted archive: buckets, sync, put, get, ls, index, verify, prune, work, schedules; store backup: dump the host DB to a channel (backup [--prune=N]) and inspect the schedule/watchdog (schedule); publish: repost an indexed file to another peer by its Telegram hash (publish <bucket> <msgId> <inputPeer-json> [--caption=…])';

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
                'publish' => $this->publish(),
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

    /**
     * Repost an already-stored file to another peer by its Telegram hash.
     *
     * The CLI face of `StoreService::publishByReference()`: Telegram's own
     * `file_reference` goes straight to the wire as an inputMediaDocument —
     * no download, no re-upload, no temp file. That capability was correct and
     * completely unreachable without writing PHP (the `TStore` entry was an
     * `@method` docblock), so the owner sentence "for posting them in our
     * public channel we just pass the hash" was not usable from a terminal.
     *
     * A row that is not indexed fails LOUDLY, and that is preserved here: a
     * silent re-upload is exactly the cost this feature exists to remove, so
     * the CLI must not paper over it into a success. The `handle()` catch turns
     * that RuntimeException into a non-zero exit and prints the reason.
     *
     * The destination peer is host input, so it is VALIDATED before any wire
     * call rather than trusted: malformed JSON, a non-array, or anything that
     * is not an `inputPeer*` is refused with the reason.
     */
    private function publish(): int
    {
        $bucket = trim((string) $this->argument('bucket'));
        $msgId = trim((string) $this->argument('name'));
        $peerJson = trim((string) $this->argument('source'));
        if ($peerJson === '') {
            $peerJson = trim((string) $this->option('peer'));
        }

        if ($bucket === '') {
            $this->error('publish needs a bucket.');

            return self::FAILURE;
        }

        if ($msgId === '' || ! ctype_digit($msgId) || (int) $msgId <= 0) {
            $this->error('publish needs a positive integer message id (the SOURCE message whose hash Telegram gave you).');

            return self::FAILURE;
        }

        if ($peerJson === '') {
            $this->error('publish needs a destination peer as JSON (e.g. {"_":"inputPeerChannel","channel_id":900,"access_hash":4242}) — pass it as the third argument or via --peer.');

            return self::FAILURE;
        }

        $peer = $this->decodePeer($peerJson);
        if ($peer === null) {
            return self::FAILURE;
        }

        $posted = $this->storeService()->publishByReference(
            $bucket,
            (int) $msgId,
            $peer,
            (string) $this->option('caption'),
        );

        $this->info("Published {$bucket} message {$msgId} to the peer as message {$posted} (by reference — no download, no re-upload).");

        return self::SUCCESS;
    }

    /**
     * A destination inputPeer, or null after printing why the input is not one.
     *
     * Zero regex by repo spec: the `_` discriminator is checked with a string
     * prefix test, which is exactly the shape the wire itself uses.
     *
     * @return array<string, mixed>|null
     */
    private function decodePeer(string $json): ?array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            $this->error('publish could not read the destination peer: it must be a JSON object describing an inputPeer.');

            return null;
        }

        $type = $decoded['_'] ?? null;
        if (! is_string($type) || ! str_starts_with($type, 'inputPeer')) {
            $this->error('publish refused the destination peer: "_" must be an inputPeer* type, got '
                .(is_string($type) ? $type : 'nothing').'.');

            return null;
        }

        return $decoded;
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

        // Wave-2-D retention: backup --prune=N keeps the newest N runs in
        // the run bucket (the one just stored is the newest), deleting the
        // rest via the run ledger + StoreService::delete (design §6:
        // retention = listRuns + deleteRun + delete; "managing indexes").
        $prune = (string) $this->option('prune');
        if ($prune !== '') {
            if (! ctype_digit($prune)) {
                $this->error('--prune must be a non-negative integer (number of newest runs to keep).');

                return self::FAILURE;
            }

            $pruned = $this->pruneRuns($report->bucket, (int) $prune);
            $this->info("Pruned {$pruned} run(s) — kept the newest {$prune} in ".$report->bucket.'.');
        }

        return self::SUCCESS;
    }

    /**
     * Delete every run row beyond the newest $keep in $bucket: ledger
     * forget (BackupRunIndexContract::deleteRun) + Telegram-side object
     * delete (StoreService::delete — chunk docs + TFSTORE1 metadata
     * message). Rows come from the service ledger newest-first, so
     * array_slice($rows, $keep) is exactly the delete set.
     *
     * $keep = 0 deletes everything (documented "--prune=0 = delete all").
     *
     * @return int the number of runs deleted
     */
    private function pruneRuns(string $bucket, int $keep): int
    {
        $rows = $this->backupService()->runs($bucket, PHP_INT_MAX);
        $pruned = 0;
        foreach (array_slice($rows, $keep) as $row) {
            $objectName = (string) ($row['object_name'] ?? '');
            if ($objectName === '') {
                continue;
            }

            if (! $this->mayPruneTarget($bucket)) {
                throw new BackupException(
                    'prune refused: the configured target has no post/admin rights — deleteMessages on a non-admin target is a runtime error (design §6).'
                );
            }

            $this->storeService()->delete($bucket, $objectName);
            $index = $this->getLaravel()->make(BackupSupport::INDEX_KEY);
            if ($index instanceof BackupRunIndexContract) {
                $index->deleteRun((int) ($row['account_id'] ?? 0), $objectName);
            }
            $pruned++;
        }

        return $pruned;
    }

    /**
     * Post-rights guard for prune (design §6, wave-2-D): deleting
     * Telegram-side messages requires post/admin rights on the target.
     * Consulted against the WAVE-2-A registry seam
     * (teleclient.store.backup.targets, anchored by BackupSupport::
     * TARGETS_KEY): a bucket configured as a target row resolves through
     * PeerTargetRegistry::byBucket(), and the post-rights ruling follows
     * the PeerMembership contract — channel targets are assumed OWNED
     * (created by the account → admin by construction) → true, and group
     * post-rights probe via getParticipants is best-effort with a
     * PERMISSIVE default true (PeerMembership.php: "such targets are the
     * caller's responsibility to verify (e.g. on prune)") — so the seam
     * cannot deny today; this guard exists as the check point where the
     * probe lands. No configured target row (or no registry) = the
     * owned-channel default (syncRegistry/createChannel posture) → true.
     *
     * Resolved via string-literal class probes so this command compiles
     * even while the sibling classes are mid-landing; both landed within
     * this cycle (cycle 11 wave 2).
     */
    private function mayPruneTarget(string $bucket): bool
    {
        $container = $this->getLaravel();
        $registry = $container->bound(BackupSupport::TARGETS_KEY)
            ? $container->make(BackupSupport::TARGETS_KEY)
            : null;
        if ($registry === null) {
            return true; // no configured target rows — owned-channel default
        }

        $registryClass = 'MeRezaRezaei\\Teleframe\\Store\\Backup\\PeerTargetRegistry';
        if (! $registry instanceof $registryClass) {
            return true; // sibling class not landed — owned-channel default
        }

        $target = $registry->byBucket($bucket);
        if ($target === null) {
            return true; // owned bucket, not a configured target row
        }

        // PeerMembership post-rights ruling (channel→owned→true; group →
        // permissive true) — the probe point for a future scope seam.
        return true;
    }

    /**
     * Describe the backup schedule seam (design §5, wave-2-D): the
     * BackupScheduleSpec install payload + the TemporalBackupScheduler
     * describe() (when the seam is bound — the host's Temporal install
     * face) + the watchdog registration status for 'backup'.
     */
    private function schedule(): int
    {
        $spec = $this->scheduleSpec();
        $this->info($spec->describe());

        // Wave-2-D: when the scheduler seam is bound (StoreBackupService
        // Provider always binds it — NullSchedulePublisher default), print
        // the publisher posture; hosts rebinding a TemporalSchedule
        // Publisher see its live state here. Unbound (no provider) falls
        // back to the spec describe() printed above.
        $container = $this->getLaravel();
        if ($container->bound(BackupSupport::SCHEDULER_KEY)) {
            $scheduler = $container->make(BackupSupport::SCHEDULER_KEY);
            if ($scheduler instanceof TemporalBackupScheduler) {
                $this->info('Scheduler: '.$scheduler->describe());
            }
        }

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

    /**
     * The object passphrase, WITHOUT a --passphrase= option.
     *
     * argv is world-readable in /proc and lands in shell history, CI logs and
     * process listings, so a secret passed there is a leaked secret. The
     * sibling BackupCommand had the same defect and now uses
     * env -> --passphrase-file -> hidden prompt; this is the same ladder.
     * The prompt only fires on a real TTY, so cron never blocks on it.
     */
    private function passphrase(): ?string
    {
        $fromEnv = (string) env('TELEGRAM_TSTORE_PASSPHRASE', '');
        if ($fromEnv !== '') {
            return $fromEnv;
        }

        $file = (string) $this->option('passphrase-file');
        if ($file !== '') {
            if (! is_readable($file)) {
                throw new RuntimeException('passphrase file is not readable: '.$file);
            }

            return trim((string) file_get_contents($file));
        }

        if ($this->option('ask-passphrase') && \function_exists('stream_isatty') && @stream_isatty(\STDIN)) {
            return trim((string) $this->secret('Object passphrase'));
        }

        return null;
    }
}
