<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * PassportSupport — the plain-PHP bind-key anchor for the passport login
 * module (design §1/§2/G2, AppSupport/BackupSupport precedent). Holds the
 * fixed `teleclient.passport.*` container seams so the Laravel facade, the
 * provider and the CLI command all resolve the same keys without the core
 * module depending on a service provider or an artisan Command class.
 *
 * Keys are opaque wire names (AGENTS.md: fixed `teleclient.*` convention,
 * never renamed): the service key is the facade accessor, the keys seam is
 * the PEM-path key loader, the nonces seam is the one-time issue/consume
 * registry (PSR-16 | Memory), the identity seam resolves the Laravel user,
 * the writer seam is the ONE Eloquent binding touchpoint, and the confirmer
 * seam is the optional SRP/2FA chain (default-off).
 *
 * Credentials ruling (design §3/§11): these keys never carry session
 * strings, PEM bodies or tokens — secrets resolve at call time, in-call.
 */
final class PassportSupport
{
    /** Container seam: PassportLoginService (facade accessor; built by the provider). */
    public const SERVICE_KEY = 'teleclient.passport.service';

    /** Container seam: PassportKeyLoader (PEM path → key string, 0600-checked). */
    public const KEY_LOADER_KEY = 'teleclient.passport.keys';

    /** Container seam: NonceRegistry (one-time issue/consume, TTL). */
    public const NONCES_KEY = 'teleclient.passport.nonces';

    /** Container seam: IdentityResolver (decrypted payload → Laravel User). */
    public const IDENTITY_KEY = 'teleclient.passport.identity';

    /** Container seam: BindingWriter (the ONE Eloquent touchpoint). */
    public const WRITER_KEY = 'teleclient.passport.writer';

    /** Container seam: PasswordConfirmer (optional SRP/2FA confirm, default-off). */
    public const CONFIRMER_KEY = 'teleclient.passport.confirmer';
}
