<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

use Illuminate\Database\Eloquent\Model;

/**
 * Field-mode identity resolver: match a verified passport `email`/`phone`
 * secure_value against the host's users table.
 *
 * This is the second mode `IdentityResolver` documents (design §11 / gap Q1)
 * and the reason `teleframe.passport.user_lookup=field` used to throw
 * "needs FieldIdentityResolver (wave 2)". The seam existed; the
 * implementation did not — so the option was advertised in shipped config and
 * unreachable in code. That is the same class of defect as the config
 * publishing bug: a documented option that does not work.
 *
 * WHY THIS IS THE DEFAULT-FREE MODE. `SessionIdentityResolver` binds a login to
 * a web session that was already authenticated. This one binds it to a CLAIM
 * inside a decrypted Telegram payload — so the host MUST have verified that
 * claim before trusting it (an email confirmation, a phone OTP). `passport.require_verified`
 * is the switch that says so, and the provider only builds this resolver when
 * that is on. This class does not re-verify anything: it is handed a decrypted,
 * Telegram-validated payload and does one lookup.
 *
 * SECURITY, and the reason the lookup is deliberately narrow:
 *  - Only the two types the design names are matchable (`email`, `phone`);
 *    anything else resolves to null so the service throws LOUD, rather than
 *    matching on a field nobody intended to be an identity key.
 *  - A payload carrying BOTH is a mismatch signal, not a convenience: it is
 *    refused rather than preferring one, because a payload that disagrees with
 *    itself is evidence of a problem, not of a user.
 *  - The user class must exist and extend Model (class_exists +
 *    is_subclass_of), so a typo'd class name resolves to null instead of
 *    fataling on an unknown symbol — the same plain-PHP guard the session
 *    resolver uses.
 *  - The value is compared by the host's own column and nothing is persisted
 *    here; the payload remains evidence for the login, never storage.
 *
 * Plain-PHP rule: no container, facade, or config() calls. The query seam is a
 * closure injected by the provider, so this class stays constructible with no
 * container booted (the standalone-smoke gate).
 *
 * Zero-regex: string/type functions only.
 */
final class FieldIdentityResolver implements IdentityResolver
{
    /** The only matchable types; a payload with any other type resolves null. */
    public const MATCHABLE = ['email', 'phone'];

    /**
     * @param  class-string<Model>|string  $userClass  the host's User model class
     * @param  string  $emailColumn  users-table column compared against `email`
     * @param  string  $phoneColumn  users-table column compared against `phone`
     * @param  (callable(string $column, string $value): ?Model)|null  $finder  injected
     *                                                                          lookup seam; defaults to an Eloquent where()->first() so a host can
     *                                                                          override the query without this class learning about a container
     */
    public function __construct(
        private readonly string $userClass = '',
        private readonly string $emailColumn = 'email',
        private readonly string $phoneColumn = 'phone',
        private $finder = null,
    ) {}

    public function resolve(PassportPayload $payload, ?int $sessionUserId): ?Model
    {
        // Read BOTH surfaces, and require them to AGREE.
        //
        // plainValue() is Telegram's vetted secure_data list (hasType() and it
        // mean the same thing); toArray() additionally exposes the top-level
        // plain scalars. An earlier attempt widened plainValue() itself to fall
        // through to those scalars — that was a security regression and is
        // reverted at the source, because it let an identity lookup match on a
        // field Telegram never listed. Here the decision is explicit instead:
        // the vetted value wins when present, and when only the plain scalar
        // exists the host has already acknowledged via require_verified that it
        // verifies that claim itself. When the two DISAGREE, neither is
        // trusted.
        $vettedEmail = $payload->plainValue('email');
        $vettedPhone = $payload->plainValue('phone');
        $row = $payload->toArray();
        $plainEmail = is_string($row['email'] ?? null) && $row['email'] !== '' ? $row['email'] : null;
        $plainPhone = is_string($row['phone'] ?? null) && $row['phone'] !== '' ? $row['phone'] : null;

        $email = $vettedEmail ?? $plainEmail;
        $phone = $vettedPhone ?? $plainPhone;

        // Vetted and plain present but different: the payload contradicts
        // itself, so no value is trustworthy here.
        if ($vettedEmail !== null && $plainEmail !== null && $vettedEmail !== $plainEmail) {
            return null;
        }

        if ($vettedPhone !== null && $plainPhone !== null && $vettedPhone !== $plainPhone) {
            return null;
        }

        // A payload that carries both is self-inconsistent. Refuse it rather
        // than picking a winner: the caller throws loud, which is the correct
        // outcome for evidence that disagrees with itself.
        if ($email !== null && $phone !== null) {
            return null;
        }

        if ($email !== null) {
            return $this->find($this->emailColumn, $email);
        }

        if ($phone !== null) {
            return $this->find($this->phoneColumn, $phone);
        }

        return null; // neither field present → unresolved → the service throws loud
    }

    /**
     * One lookup against the host's user table, via the injected seam when
     * present and via a guarded Eloquent static otherwise.
     */
    private function find(string $column, string $value): ?Model
    {
        if ($this->finder !== null) {
            $user = ($this->finder)($column, $value);

            return $user instanceof Model ? $user : null;
        }

        if ($this->userClass === '' || ! class_exists($this->userClass) || ! is_subclass_of($this->userClass, Model::class)) {
            return null;
        }

        /** @var class-string<Model> $userClass */
        $userClass = $this->userClass;

        $user = $userClass::query()->where($column, $value)->first();

        return $user instanceof Model ? $user : null;
    }
}
