<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use MeRezaRezaei\Teleframe\Passport\MemoryNonceRegistry;
use MeRezaRezaei\Teleframe\Passport\NonceRegistry;
use MeRezaRezaei\Teleframe\Passport\PassportConfig;
use MeRezaRezaei\Teleframe\Passport\PassportLoginService;
use MeRezaRezaei\Teleframe\Passport\PassportSupport;
use RuntimeException;

/**
 * artisan teleframe:passport (design 2026-09-24 §7): the CLI shell over the
 * Telegram Passport login surface. Follows the NotifyCommand ACTIONS/match
 * pattern: unknown action or RuntimeException → error + FAILURE.
 *
 * Actions:
 *   status  — enabled? key path (NEVER the PEM), tenant account, nonce TTL
 *             + store, allowed types, 2FA confirm, and the resolved seams
 *             table
 *   nonce   — issue + ONE-TIME consume probe (offline): --user=ID proves the
 *             replay guard end-to-end through the SAME registry the webhook
 *             uses
 *   flush   — clear("") whole-registry sweep of the nonce registry (the
 *             memory registry is per-process; the PSR-16 prefix sweep is
 *             wave-2 polish)
 *
 * Every seam resolves from the container through the fixed
 * teleclient.passport.* keys (PassportSupport) — the same instances the
 * facade and Teleframe::passport() use.
 */
final class PassportCommand extends Command
{
    private const ACTIONS = ['status', 'nonce', 'flush'];

    protected $signature = 'teleframe:passport
        {action : status|nonce|flush}
        {--user= : nonce: the user id the probe nonce is issued for}';

    protected $description = 'Telegram Passport login: status (config + seams), nonce (issue/consume probe), flush (clear the nonce registry)';

    public function handle(): int
    {
        $action = (string) $this->argument('action');
        if (! in_array($action, self::ACTIONS, true)) {
            $this->error("unknown action \"{$action}\" — expected ".implode('|', self::ACTIONS).'.');

            return self::FAILURE;
        }

        try {
            return match ($action) {
                'status' => $this->status(),
                'nonce' => $this->nonceProbe(),
                'flush' => $this->flush(),
            };
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function status(): int
    {
        /** @var Repository $config */
        $config = $this->getLaravel()->make('config');
        $values = new PassportConfig((array) ($config->get('teleframe.passport') ?? []));

        $this->info('Passport login: '.($values->enabled() ? 'ENABLED' : 'disabled (inert — configure teleframe.passport)'));
        $this->info('private key path: '.($values->privateKeyPath() === '' ? '(not configured)' : $values->privateKeyPath()).' — the PEM itself is never shown');
        $this->info('tenant account id: '.($values->primaryAccountId() === null ? '(unset → Identity primary-account rule)' : (string) $values->primaryAccountId()));
        $this->info('nonce TTL: '.$values->nonceTtl().'s'.($values->nonceStore() === '' ? ' (memory registry)' : ' (PSR-16 store: '.$values->nonceStore().')'));
        $this->info('allowed types: '.implode(', ', $values->allowedTypes()));
        $this->info('user lookup: '.$values->userLookup().' (field: '.$values->userLookupField().')');
        $this->info('2FA confirm: '.($values->requirePasswordConfirmation() ? 'required' : 'off'));
        $this->table(['seam', 'resolved'], $this->seamRows());

        return self::SUCCESS;
    }

    private function nonceProbe(): int
    {
        $userId = (int) $this->option('user');
        if ($userId <= 0) {
            $this->error('nonce needs --user=N (a positive user id). Example: php artisan teleframe:passport nonce --user=7');

            return self::FAILURE;
        }

        $service = $this->service();
        $nonces = $this->nonces();
        $nonce = $service->issueNonce($userId);
        $consumed = $nonces->consume($nonce);
        $replay = $nonces->consume($nonce);

        if ($consumed !== $userId) {
            $this->error('nonce probe FAILED: consumed user '.var_export($consumed, true)." — expected {$userId}.");

            return self::FAILURE;
        }

        if ($replay !== null) {
            $this->error('nonce probe FAILED: the nonce consumed twice (replay guard broken).');

            return self::FAILURE;
        }

        $this->info('nonce probe ok: issued '.$nonce.' for user '.$userId.' — consumed once, replay refused ('.($nonces instanceof MemoryNonceRegistry ? 'memory registry' : 'PSR-16 registry').').');

        return self::SUCCESS;
    }

    private function flush(): int
    {
        $this->nonces()->clear(''); // whole-registry sweep contract (the interface clear() is per-nonce; the PSR-16 prefix sweep is wave-2 polish)

        $this->info('Nonce registry flushed (clear("") sweep — the memory registry is per-process; the PSR-16 prefix sweep is wave-2 polish).');

        return self::SUCCESS;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function seamRows(): array
    {
        $rows = [];
        foreach ([
            PassportSupport::KEY_LOADER_KEY,
            PassportSupport::NONCES_KEY,
            PassportSupport::IDENTITY_KEY,
            PassportSupport::WRITER_KEY,
            PassportSupport::CONFIRMER_KEY,
            PassportSupport::SERVICE_KEY,
        ] as $key) {
            try {
                $seam = $this->getLaravel()->make($key);
                $rows[] = [$key, is_object($seam) ? $seam::class : get_debug_type($seam)];
            } catch (\Throwable $e) {
                $rows[] = [$key, 'ERROR '.$e::class.': '.$e->getMessage()];
            }
        }

        return $rows;
    }

    private function service(): PassportLoginService
    {
        $service = $this->getLaravel()->make(PassportSupport::SERVICE_KEY);
        if (! $service instanceof PassportLoginService) {
            throw new RuntimeException(PassportSupport::SERVICE_KEY.' must bind a '.PassportLoginService::class.'.');
        }

        return $service;
    }

    private function nonces(): NonceRegistry
    {
        $nonces = $this->getLaravel()->make(PassportSupport::NONCES_KEY);
        if (! $nonces instanceof NonceRegistry) {
            throw new RuntimeException(PassportSupport::NONCES_KEY.' must bind a '.NonceRegistry::class.'.');
        }

        return $nonces;
    }
}
