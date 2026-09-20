<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One-time relay tickets for the control layer ("sit in the middle").
 *
 * A vault account's session string is a credential and must never leave the
 * server. The web client does not need it: it needs a short-lived proof that
 * it may drive THAT account through our relay. This broker mints an opaque,
 * single-use ticket bound to an account id, and redeems it exactly once
 * before it expires.
 *
 * Storage is the host's cache (same transport as the dashboard login flow).
 * The ticket value itself is a 256-bit random string — nothing is
 * derivable from it, and the mapping ticket → account dies with the TTL.
 */
final class RelayTicketBroker
{
    private const CACHE_PREFIX = 'telegram_relay_ticket:';

    private readonly Repository $cache;

    public function __construct(?Repository $cache = null)
    {
        $this->cache = $cache ?? Cache::store();
    }

    /**
     * Mint a short-lived single-use ticket for the given account.
     *
     * @return array{ticket: string, account_id: int, expires_at: string}
     */
    public function mint(int $accountId): array
    {
        $ticket = (string) Str::uuid().'.'.bin2hex(random_bytes(32));
        $ttlSeconds = max(60, (int) config('teleframe.telegram_web.ticket_ttl_minutes', 10) * 60);
        $expiresAt = now()->addSeconds($ttlSeconds);

        $this->cache->put(
            self::CACHE_PREFIX.$ticket,
            json_encode(['account_id' => $accountId, 'consumed' => false], JSON_THROW_ON_ERROR),
            $expiresAt,
        );

        return [
            'ticket' => $ticket,
            'account_id' => $accountId,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Redeem a ticket exactly once. Returns the bound account id, or null
     * when the ticket is unknown, expired, or already consumed.
     */
    public function redeem(string $ticket): ?int
    {
        if ($ticket === '') {
            return null;
        }

        $key = self::CACHE_PREFIX.$ticket;
        $raw = $this->cache->get($key);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $payload = json_decode($raw, true);
        $accountId = is_array($payload) && isset($payload['account_id'])
            ? (int) $payload['account_id']
            : null;
        if ($accountId === null || $accountId < 1) {
            return null;
        }

        // Single-use: delete first; a concurrent redeem must lose the race.
        $this->cache->forget($key);

        return $accountId;
    }
}
