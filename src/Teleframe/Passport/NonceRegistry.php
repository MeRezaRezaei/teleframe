<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * NonceRegistry (design §2/§4/§9/§11, spec §5 G4): the replay-guard
 * lifecycle tying a Telegram Passport response to the web session that
 * started it. The host calls issue() when it asks the bot for passport
 * data (the nonce goes into the passport request, out of the package);
 * the login chain calls consume() with the nonce decrypted from the
 * webhook payload.
 *
 * REPLAY-GUARD CONTRACT (design §11): consume() is ONE-TIME and TTL'd —
 * a consume removes the nonce before returning, so a replayed webhook
 * (queue redelivery) hits an unknown nonce on its second delivery and
 * consume() returns null. The orchestrator turns that null into a loud
 * PassportLoginException ("unknown nonce") — never a second login, never
 * a silent drop. The host re-issues a fresh nonce for a new attempt.
 *
 * Implementations: MemoryNonceRegistry (array, borrowed time seam — tests
 * / plain-PHP / unconfigured) and CacheNonceRegistry (PSR-16 backed, the
 * shipped cache seam). Keys are opaque nonce strings: never renamed.
 */
interface NonceRegistry
{
    /**
     * Issue a fresh one-time nonce bound to $userId and return it.
     */
    public function issue(int $userId): string;

    /**
     * One-time consume: remove the nonce, honour its TTL, and return the
     * userId it was issued for — or null when the nonce is unknown,
     * already consumed, or expired.
     */
    public function consume(string $nonce): ?int;

    /**
     * Forget a nonce without consuming it (flush / host-cancelled login).
     */
    public function clear(string $nonce): void;
}
