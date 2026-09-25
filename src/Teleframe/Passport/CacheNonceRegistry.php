<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

use Psr\SimpleCache\CacheInterface;

/**
 * CacheNonceRegistry (design §2/§9/§11, spec §5 G4): PSR-16-backed
 * NonceRegistry riding the package's established cache seam
 * (Psr\SimpleCache\CacheInterface — the same seam Teleframe::send() and
 * the handler middleware require). Plain-PHP hosts inject InMemoryCache;
 * Laravel hosts bind a durable (redis-backed) store so issued nonces
 * survive the process between the web session that issued them and the
 * webhook that consumes them.
 *
 * Keys are opaque wire names under the constructable prefix
 * (`$keyPrefix.$nonce`) — never renamed. issue() stores the userId with
 * a TTL entry (the store owns expiry, so an expired consume reads the
 * key as absent → null).
 *
 * consume() ATOMICITY (W-11 pattern): the one-time guard is
 * get → delete → return. The delete ALWAYS runs, so a consumed (or
 * unknown) nonce can never be replayed — a replayed webhook hits unknown
 * → null → the orchestrator throws loud (design §11). RESIDUAL RACE: PSR-16
 * exposes no atomic get-and-delete primitive, so TWO CONCURRENT consumes of
 * the same nonce can both observe the userId before either delete lands
 * (queue redelivery double-login). PSR-16 alone cannot close that TOCTOU
 * window — the atomic fix needs a Redis-backed store (single GETDEL / a Lua
 * script, as RelayTicketBroker does for relay tickets); this registry only
 * ever sees CacheInterface and stays plain-PHP constructible, so on PSR-16
 * the window is documented, honest best-effort — never silent.
 *
 * Zero regex — keys are string concatenation only.
 */
final class CacheNonceRegistry implements NonceRegistry
{
    /**
     * @param  CacheInterface  $store  the PSR-16 store (durable in hosts)
     * @param  int  $ttl  nonce lifetime in seconds (teleframe.passport.nonce_ttl)
     * @param  string  $keyPrefix  key namespace, e.g. 'teleframe.passport.nonce.'
     */
    public function __construct(
        private readonly CacheInterface $store,
        private readonly int $ttl,
        private readonly string $keyPrefix,
    ) {}

    public function issue(int $userId): string
    {
        $nonce = bin2hex(random_bytes(16));
        $this->store->set($this->key($nonce), $userId, $this->ttl);

        return $nonce;
    }

    public function consume(string $nonce): ?int
    {
        $key = $this->key($nonce);
        // One-time: read, then ALWAYS delete — a consumed OR unknown nonce
        // must never be replayable. PSR-16 has no atomic get+delete, so two
        // racing consumes can both observe this value (documented residual
        // window in the class docblock); a Redis-backed store closes it with
        // a single GETDEL / Lua script.
        $userId = $this->store->get($key);
        $this->store->delete($key); // gone before any return

        return is_int($userId) ? $userId : null;
    }

    public function clear(string $nonce): void
    {
        $this->store->delete($this->key($nonce));
    }

    private function key(string $nonce): string
    {
        return $this->keyPrefix.$nonce;
    }
}
