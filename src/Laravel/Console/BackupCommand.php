<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Backup\BackupRunner;
use MeRezaRezaei\Teleframe\Backup\Pruner;
use MeRezaRezaei\Teleframe\Backup\Restorer;
use MeRezaRezaei\Teleframe\Backup\Verifier;
use MeRezaRezaei\Teleframe\Backup\VaultInterface;
use RuntimeException;

/**
 * artisan teleframe:backup (plan Phase 4, Task 4): the CLI shell
 * over BackupRunner / Restorer / Verifier for one configured backup set
 * (config teleframe.backup.sets.<set>).
 *
 * Vault transport is a container seam mirroring BackfillCommand:
 * VAULT_FACTORY_KEY binds callable(string $setId): VaultInterface. The
 * provider default honours teleframe.backup.driver — 'memory'
 * (offline default; a per-set shared InMemoryVault, so run→restore works
 * inside one process but nothing is stored) or 'telegram', which resolves
 * a real scope through the P3 SCOPE_RESOLVER_KEY seam (the shared
 * daemon.accounts registry via AccountWorker::buildLiveScope) and builds
 * a TelegramVault over it.
 *
 * The passphrase is NEVER an argument. A shell argument lands in the shell
 * history and in `ps` for every user on the box, and it is the key to every
 * sealed object in the set. It is read, in order, from
 * TELEFRAME_BACKUP_PASSPHRASE (the cron path), --passphrase-file=PATH, or a
 * hidden STDIN prompt — the same shape teleframe:passport import uses for an
 * exported authorization. Nothing echoes it, and the prompt is hidden.
 */
final class BackupCommand extends Command
{
    /** Container seam: callable(string $setId): VaultInterface (provider binds the driver-aware default). */
    public const VAULT_FACTORY_KEY = 'teleclient.backup.vault-factory';

    private const ACTIONS = ['run', 'restore', 'verify', 'status', 'prune'];

    protected $signature = 'teleframe:backup
        {action : run|restore|verify|status|prune}
        {--set=default : Backup set id (key under teleframe.backup.sets)}
        {--passphrase-file= : Read the vault passphrase from this file (never an argument — argv is visible in `ps` and shell history)}
        {--target= : Restore target directory (restore action)}
        {--sample=5 : Chunk sample size for verify}';

    protected $description = 'Encrypted Telegram-channel backup vault: run, restore, verify or show status of a backup set';

    protected $aliases = [];

    public function handle(): int
    {
        $action = (string) $this->argument('action');

        if (!in_array($action, self::ACTIONS, true)) {
            $this->error(sprintf('unknown action "%s" — expected run|restore|verify|status|prune.', $action));

            return self::FAILURE;
        }

        $setId = (string) $this->option('set');

        /** @var array<string, mixed>|null $setConfig */
        $setConfig = $this->getLaravel()->make('config')->get('teleframe.backup.sets.' . $setId);

        if (!is_array($setConfig)) {
            $this->error(sprintf('unknown backup set "%s" — configure teleframe.backup.sets.%s.', $setId, $setId));

            return self::FAILURE;
        }

        try {
            return match ($action) {
                'run' => $this->runAction($setId, $setConfig),
                'restore' => $this->restoreAction($setId),
                'verify' => $this->verifyAction($setId),
                'prune' => $this->pruneAction($setId),
                default => $this->statusAction($setId),
            };
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /** @param array<string, mixed> $setConfig */
    private function runAction(string $setId, array $setConfig): int
    {
        $stats = BackupRunner::run(
            $setConfig + [
                'set' => $setId,
                'chunk_size' => (int) $this->getLaravel()->make('config')->get('teleframe.backup.chunk_size', 4194304),
            ],
            $this->vault($setId),
            $this->passphrase('run'),
        );

        $this->info(sprintf(
            'backup set=%s {uploaded:%d, skipped:%d, files:%d, bytes:%d}',
            $setId,
            $stats['uploaded'],
            $stats['skipped'],
            $stats['files'],
            $stats['bytes'],
        ));

        return self::SUCCESS;
    }

    private function restoreAction(string $setId): int
    {
        $target = (string) ($this->option('target') ?? '');

        if ($target === '') {
            $this->error('restore needs --target=<directory>.');

            return self::FAILURE;
        }

        $stats = Restorer::restore($this->vault($setId), $this->passphrase('restore'), $target);

        $this->info(sprintf('restored set=%s {files:%d, bytes:%d} -> %s', $setId, $stats['files'], $stats['bytes'], $target));

        return self::SUCCESS;
    }

    private function verifyAction(string $setId): int
    {
        $vault = $this->vault($setId);
        $sample = max(1, (int) $this->option('sample'));

        $passphrase = $this->passphraseIfGiven() ?? '';

        if ($passphrase !== '') {
            $result = Verifier::verifyWithKey($vault, $passphrase, $sample);
            $this->line(sprintf(
                'verify set=%s {checked:%d, ok:%d, missing:%d, corrupt:%d}',
                $setId,
                $result['checked'],
                $result['ok'],
                $result['missing'],
                $result['corrupt'],
            ));

            return $result['missing'] > 0 || $result['corrupt'] > 0 ? self::FAILURE : self::SUCCESS;
        }

        $result = Verifier::verify($vault, $sample);
        $this->line(sprintf(
            'verify set=%s {checked:%d, ok:%d, missing:%d}',
            $setId,
            $result['checked'],
            $result['ok'],
            $result['missing'],
        ));

        return $result['missing'] > 0 || $result['ok'] < $result['checked'] ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Chunk GC (night W1-3, P4-carried M): the latest manifest's
     * chunk_hashes is the keep-set; every other chunk-shaped vault entry
     * (files deleted between runs) is deleted. Keyless — chunk names are
     * plaintext hashes — so it is cron-safe like plain verify.
     */
    private function pruneAction(string $setId): int
    {
        $vault = $this->vault($setId);
        $manifest = $vault->getLatestManifest();

        if ($manifest === null) {
            $this->error('prune needs a manifest first (run).');

            return self::FAILURE;
        }

        $keepHashes = $manifest['chunk_hashes'] ?? [];
        $keepHashes = is_array($keepHashes) ? array_values(array_filter($keepHashes, 'is_string')) : [];

        $stats = Pruner::prune($vault, $keepHashes);

        $this->line(sprintf('prune set=%s {scanned:%d, pruned:%d}', $setId, $stats['scanned'], $stats['pruned']));

        return self::SUCCESS;
    }

    private function statusAction(string $setId): int
    {
        $manifest = $this->vault($setId)->getLatestManifest();

        if ($manifest === null) {
            $this->line(sprintf('status set=%s: no manifest yet (run first)', $setId));

            return self::SUCCESS;
        }

        $entries = $manifest['files'] ?? null;
        $entries = is_array($entries) ? $entries : [];

        $bytes = 0;
        foreach ($entries as $entry) {
            $bytes += is_array($entry) && is_int($entry['size'] ?? null) ? $entry['size'] : 0;
        }

        $chunks = $manifest['chunk_hashes'] ?? [];
        $chunks = is_array($chunks) ? count($chunks) : 0;

        $created = is_string($manifest['created'] ?? null) ? (string) $manifest['created'] : 'unknown';

        $this->line(sprintf(
            'status set=%s {files:%d, bytes:%d, chunks:%d, created:%s}',
            $setId,
            count($entries),
            $bytes,
            $chunks,
            $created,
        ));

        return self::SUCCESS;
    }

    private function vault(string $setId): VaultInterface
    {
        $factory = $this->getLaravel()->make(self::VAULT_FACTORY_KEY);

        if (!is_callable($factory) || is_string($factory)) {
            throw new RuntimeException(self::VAULT_FACTORY_KEY . ' must bind a callable(string): VaultInterface');
        }

        return $factory($setId);
    }

    /**
     * The vault passphrase, from TELEFRAME_BACKUP_PASSPHRASE (cron), a
     * --passphrase-file, or a HIDDEN STDIN prompt — never from argv.
     * Returns null when the caller is non-interactive and nothing is
     * configured, so `verify` can still run its keyless pass.
     */
    private function passphraseIfGiven(): ?string
    {
        $fromEnv = (string) (getenv('TELEFRAME_BACKUP_PASSPHRASE') ?: '');
        if ($fromEnv !== '') {
            return $fromEnv;
        }

        $file = (string) ($this->option('passphrase-file') ?? '');
        if ($file !== '') {
            $contents = @file_get_contents($file);
            if ($contents === false) {
                throw new RuntimeException('cannot read --passphrase-file (unreadable path).');
            }

            return rtrim($contents, "\r\n");
        }

        // A human at a real terminal gets a hidden prompt; a cron job, a pipe
        // or a test run must NEVER block on one.
        if ($this->input->isInteractive() && $this->hasTerminal()) {
            $typed = (string) $this->secret('vault passphrase');
            if ($typed !== '') {
                return $typed;
            }
        }

        return null;
    }

    /** Whether a real terminal is attached to STDIN. */
    private function hasTerminal(): bool
    {
        if (PHP_SAPI !== 'cli' || ! defined('STDIN')) {
            return false;
        }

        return @stream_isatty(STDIN);
    }

    /** The passphrase for an action that cannot run without one. */
    private function passphrase(string $action): string
    {
        $passphrase = $this->passphraseIfGiven();

        if ($passphrase === null || $passphrase === '') {
            throw new RuntimeException(
                "{$action} needs the vault passphrase: set TELEFRAME_BACKUP_PASSPHRASE, pass --passphrase-file=PATH, "
                .'or type it at the hidden prompt. It is never accepted as an argument — argv is world-readable in `ps`.'
            );
        }

        return $passphrase;
    }
}
