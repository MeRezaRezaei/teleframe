<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use MeRezaRezaei\Teleframe\Control\RelayContext;
use MeRezaRezaei\Teleframe\Control\RelayTerminal;
use Psr\SimpleCache\CacheInterface;

/**
 * Active-account registry for the control layer ("sit in the middle").
 *
 * Renders ONE vault account ACTIVE for the relay: switchTo() persists the
 * account's opaque context under the fixed key `relay:active:account`
 * (value {account_id, dc_id, label, switched_at}) and returns a fresh
 * RelayTerminal for exactly that account via RelayFactory::terminalFor() —
 * fully lazy, never reading the vault session string, never resolving a
 * client, never dialing a socket (the encrypted connection opens only on
 * the first outbound dispatch). current() reads the persisted context so a
 * shared relay / dashboard shell knows whose terminal is bound.
 *
 * Alongside the context, switchTo() bumps a monotonic generation under the
 * fixed key `relay:active:generation` (starts at 1 on the first switch).
 * Long-lived consumers (VaultMtprotoAnswerer's dispatch factory) compare
 * currentGeneration() on every RPC to detect that the ACTIVE account
 * changed and re-seat their cached scope without reading the vault.
 *
 * The session string itself is a credential and never enters this class or
 * the cache: only the immutable RelayContext fields are persisted.
 */
final class RelayActiveAccount
{
    private const KEY = 'relay:active:account';

    private const GENERATION_KEY = 'relay:active:generation';

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly RelayFactory $factory,
    ) {}

    public function switchTo(RelayContext $ctx): RelayTerminal
    {
        $this->cache->set(
            self::KEY,
            json_encode([
                'account_id' => $ctx->accountId,
                'dc_id' => $ctx->dcId,
                'label' => $ctx->label,
                'switched_at' => time(),
            ], JSON_THROW_ON_ERROR),
        );

        $this->cache->set(self::GENERATION_KEY, $this->currentGeneration() + 1);

        return $this->factory->terminalFor($ctx);
    }

    /**
     * The monotonic switch generation: 0 when nothing has been switched,
     * then 1, 2, ... after each switchTo(). Consumers re-seat their cached
     * scope whenever this value changes.
     */
    public function currentGeneration(): int
    {
        $raw = $this->cache->get(self::GENERATION_KEY);

        if (is_int($raw)) {
            return $raw >= 0 ? $raw : 0;
        }

        if (! is_string($raw) || $raw === '') {
            return 0;
        }

        $generation = filter_var($raw, FILTER_VALIDATE_INT);

        return $generation === false || $generation < 0 ? 0 : $generation;
    }

    /** The currently active account context, or null when none is switched. */
    public function current(): ?RelayContext
    {
        $raw = $this->cache->get(self::KEY);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (! is_array($payload)) {
            return null;
        }

        $accountId = $payload['account_id'] ?? null;
        $dcId = $payload['dc_id'] ?? null;
        $label = $payload['label'] ?? null;
        if (! is_int($accountId) || ! is_int($dcId) || ! is_string($label)) {
            return null;
        }

        return new RelayContext(accountId: $accountId, dcId: $dcId, label: $label);
    }
}
