<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

use Illuminate\Database\Eloquent\Model;

/**
 * Decrypted passport payload + consumed-nonce session userId → the Laravel User model.
 *
 * The identity seam (design §2/§4 — data / rules layer, right of the
 * orchestrator): `PassportLoginService` asks ONE question and this interface
 * answers it, so the orchestrator stays Eloquent-free and plain-PHP
 * constructible (the standalone-smoke gate). Null = unresolved → the service
 * throws `PassportLoginException` loud, never silent-drop.
 *
 * TWO modes (design §11 / gap Q1):
 * - session (default): the nonce was issued for a known userId at request
 *   time, so the payload is tied to that web session — `SessionIdentityResolver`
 *   resolves the user by that id with a plain class/key lookup. No PII
 *   matching, fully offline-testable.
 * - field (wave 2): a verified `email`/`phone` secure_value is matched
 *   against the users table via an injectable query seam —
 *   `FieldIdentityResolver`. NOT written in this wave.
 *
 * Plain-PHP contract: no container, facade, or config() calls in
 * implementations (the session default is a bare Eloquent static lookup);
 * the payload is evidence for the login, never stored.
 */
interface IdentityResolver
{
    /**
     * Resolve the Laravel User for a passport login attempt, or null when
     * unresolved (the service then throws).
     *
     * @param  PassportPayload  $payload  Decrypted, nonce-presence-enforced payload.
     * @param  int|null  $sessionUserId  The userId the consumed nonce was issued
     *                                   for — null in the session mode when the
     *                                   nonce registry returns no owner.
     */
    public function resolve(PassportPayload $payload, ?int $sessionUserId): ?Model;
}
