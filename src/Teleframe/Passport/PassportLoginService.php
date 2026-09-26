<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

use Illuminate\Database\Eloquent\Model;
use MeRezaRezaei\Teleframe\Core\Passport\PassportDecryptor;
use Psr\Log\LoggerInterface;

/**
 * PassportLoginService — THE orchestrator (design §4 G4): webhook update →
 * decrypt (shipped PassportDecryptor, untouched) → validate → nonce verify
 * → identity resolve → bind (reused Identity row) → host callback. Every
 * seam is constructor-injected; zero container/facade/config() calls inside
 * — plain-PHP constructible (the standalone-smoke gate).
 *
 * POSTURE (design §1/§4/§11): inert when unconfigured — enabled=false makes
 * login() throw loud on first real use, never silent-drop. Every failure is
 * PSR-3 logged at error level (method names + ms only, NEVER payloads, keys
 * or passwords) and ALWAYS rethrown — logging never swallows, the host owns
 * retry/policy (AGENTS.md).
 *
 * The onLogin hook is the auth ride (Cycle-8b): this class NEVER calls
 * Auth::login or writes sessions; it invokes the injected closure (default:
 * the provider's host-auth ride) so "the package never stops users" stays
 * literally true. Plain-PHP hosts pass their own hook or null.
 */
final class PassportLoginService
{
    /**
     * @param  PassportConfig  $config  the teleframe.passport values (inert by default)
     * @param  PassportKeyLoader  $keys  PEM path → key — the ONLY key materialization point
     * @param  NonceRegistry  $nonces  one-time issue/consume replay guard (Memory | PSR-16)
     * @param  IdentityResolver  $identity  decrypted payload + consumed userId → Laravel user
     * @param  BindingWriter  $writer  the ONE Eloquent touchpoint (default EloquentBindingWriter)
     * @param  PasswordConfirmer|null  $confirmer  optional SRP 2FA confirm (G5, default-off)
     * @param  LoggerInterface|null  $logger  PSR-3, silent when unset (NullLogger posture)
     * @param  \Closure(Model): void|null  $onLogin  host hook — the auth ride (never Auth::login here)
     */
    public function __construct(
        private readonly PassportConfig $config,
        private readonly PassportKeyLoader $keys,
        private readonly NonceRegistry $nonces,
        private readonly IdentityResolver $identity,
        private readonly BindingWriter $writer,
        private readonly ?PasswordConfirmer $confirmer = null,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?\Closure $onLogin = null,
    ) {}

    /**
     * Run the full §4 chain on a webhook update. The update array and any
     * derived key material live only inside this call — never in logs,
     * config or state.
     *
     * @param  array<string, mixed>  $update  the webhook payload (Bot API
     *                                        message.passport_data.credentials
     *                                        or MTProto SecureCredentialsEncrypted)
     * @param  int  $sessionUserId  the id of the session PRESENTING this
     *                              update. REQUIRED and non-nullable on
     *                              purpose: it is the one half of the binding
     *                              check that makes a spent nonce worthless to
     *                              anyone else, and a nullable parameter whose
     *                              null silently skips that check is exactly
     *                              the account-takeover hole this signature
     *                              exists to close (see chain() step (g)).
     *                              A host with no proven session must NOT call
     *                              this method at all.
     *
     * @throws PassportLoginException on every refusal in the chain —
     *                                not enabled, malformed credentials,
     *                                decryption/hash failure, refused type,
     *                                unknown/expired nonce (replay), unbound
     *                                session, unresolved identity, missing 2FA
     *                                password, missing sender id, or a
     *                                failing binding.
     */
    public function login(array $update, int $sessionUserId): LoginResult
    {
        $start = hrtime(true);

        try {
            return $this->chain($update, $sessionUserId);
        } catch (PassportLoginException $e) {
            $this->logFailure('login', $e, $start);
            throw $e; // already a passport-domain failure — never double-wrap
        } catch (\Throwable $e) {
            $this->logFailure('login', $e, $start);
            throw new PassportLoginException($e->getMessage(), $e);
        }
    }

    /**
     * Webhook-intake convenience: silent null when the update carries NO
     * passport credentials at all (neither message.passport_data.credentials
     * nor root data/hash/secret) — the bus/router path for non-passport
     * updates. An update that DOES carry credentials is routed to login()
     * and stays loud (malformed payloads are never silently dropped; G1).
     *
     * The second parameter is nullable ONLY so the bus/router convenience
     * above stays usable: an update with no credentials in it returns null
     * without ever asking who is presenting it. An update that DOES carry
     * credentials and arrives with no bound session is REFUSED LOUD — it is
     * never handed to login(), which cannot be reached unbound at all.
     *
     * @param  array<string, mixed>  $update
     * @param  int|null  $sessionUserId  the session presenting the update, as
     *                                   in login(); null is allowed here and
     *                                   refused there.
     *
     * @throws PassportLoginException
     */
    public function handleUpdate(array $update, ?int $sessionUserId = null): ?LoginResult
    {
        $messageHasCredentials = isset($update['message']['passport_data']['credentials'])
            && is_array($update['message']['passport_data']['credentials']);
        $rootHasCredentials = array_key_exists('data', $update)
            && array_key_exists('hash', $update)
            && array_key_exists('secret', $update);

        if (! $messageHasCredentials && ! $rootHasCredentials) {
            return null;
        }

        if ($sessionUserId === null) {
            throw new PassportLoginException(
                'passport login refused: the update carries credentials but no session is bound to it, '
                .'so the login cannot prove the presenter is the session the nonce was issued to. '
                .'Call handleUpdate($update, $sessionUserId) with the authenticated user id.'
            );
        }

        return $this->login($update, $sessionUserId);
    }

    /**
     * Issue a fresh one-time nonce bound to $userId (the host starts the
     * login from an identified web session; the nonce travels to Telegram
     * inside the passport request, OUT of the package). The decrypted
     * response must return this exact nonce or consume() refuses.
     */
    public function issueNonce(int $userId): string
    {
        return $this->nonces->issue($userId);
    }

    /** The composed service itself — the facade/CLI identity probe. */
    public function service(): self
    {
        return $this;
    }

    /**
     * The §4 chain, step by step. Every step is loud on refusal; nothing is
     * silent except handleUpdate()'s no-credentials gate.
     *
     * @param  array<string, mixed>  $update
     * @param  int  $sessionUserId  the session presenting the update — always
     *                              an int here, never null (login() is
     *                              non-nullable and handleUpdate() refuses a
     *                              null before it gets this far).
     *
     * @throws PassportLoginException
     */
    private function chain(array $update, int $sessionUserId): LoginResult
    {
        // (a) opt-in gate — inert by default, loud on first real use.
        if (! $this->config->enabled()) {
            throw new PassportLoginException('passport login not enabled (configure teleframe.passport)');
        }

        // (b) intake — Bot API message.passport_data.credentials OR an
        //     MTProto SecureCredentialsEncrypted array; null → loud.
        $credentials = EncryptedCredentials::fromUpdate($update);
        if ($credentials === null) {
            throw new PassportLoginException(
                'update carries no passport credentials (message.passport_data.credentials or root data/hash/secret)'
            );
        }

        // (c) decrypt — the SHIPPED PassportDecryptor, consumed unchanged.
        //     RSA-OAEP secret → SHA512(secret+hash) key/iv → AES-256-CBC →
        //     hash_equals. Nonce presence is ENFORCED at construction.
        $decrypted = PassportDecryptor::decryptCredentials(
            $credentials->data,
            $credentials->secret,
            $this->keys->key(),
            $credentials->hash,
        );
        $payload = new PassportPayload($decrypted);

        // (d) allowed-types + required-field rules (zero-regex allow-list).
        (new PassportValueValidator)->validate($payload, $this->config->allowedTypes());

        // (e) ONE-TIME consume — the replay guard (design §11): a replayed
        //     webhook (queue redelivery) hits an unknown nonce here and is
        //     refused loud — never a second login.
        $consumedUserId = $this->nonces->consume($payload->nonce());
        if ($consumedUserId === null) {
            throw new PassportLoginException(
                'unknown or expired passport nonce: the response cannot be replayed'
            );
        }

        // (f) verification gate — the `require_verified` toggle MEANS
        //     something here, not only at provider-registration time. A
        //     claim-based identity is refused BEFORE the user table is
        //     touched when the host demands proof and the payload does not
        //     carry it, so an unverified claim never reaches a query.
        //     Session mode (the default) is structurally exempt: it binds to
        //     an already-authenticated session via the consumed nonce, not to
        //     any claim in the payload, so the default flow is untouched.
        $this->assertVerificationSatisfied($payload);

        // (g) identity — the consumed nonce's userId ties the response to
        //     the web session that started the login; a non-Model resolution
        //     is refused loud, never a silent drop.
        //
        //     BIND THE SESSION, DO NOT JUST RECORD IT. The nonce alone is not
        //     proof of who is presenting it: it travels through Telegram and
        //     can appear in a URL, a referrer log or a proxy log on the way.
        //     Without this check any authenticated user who learns another
        //     user's nonce can spend it, and the host-auth ride then logs
        //     THAT user into THEIR browser — full account takeover. Identity
        //     comes from the nonce, so the session that presents it has to
        //     be the session the nonce was issued to.
        //
        //     UNCONDITIONAL. There is no "both sides known" escape hatch: the
        //     previous version of this check was
        //     `if ($sessionUserId !== null && $sessionUserId !== ...)` behind
        //     a `?int $sessionUserId = null` parameter, and the public entry
        //     point defaulted it to null — so the ONE call a host could copy
        //     from the facade docblock (`Passport::login($update)`) skipped
        //     the check entirely and was the attack, not a bypass of it.
        //     login() is now non-nullable and handleUpdate() refuses a null
        //     before reaching here, so an unbound login cannot be expressed.
        if ($sessionUserId !== $consumedUserId) {
            throw new PassportLoginException(
                'passport nonce was issued to a different session than the one presenting it'
            );
        }

        $user = $this->identity->resolve($payload, $consumedUserId);
        if (! $user instanceof Model) {
            throw new PassportLoginException(
                'passport login unresolved: no Laravel user for the consumed session (configure the identity seam)'
            );
        }

        // (h) optional SRP 2FA re-confirm (G5, default-off): the update's
        //     `password` field + the injected confirmer seam; a missing
        //     password or a missing seam is loud, never a skip.
        if ($this->config->requirePasswordConfirmation()) {
            $password = (string) ($update['password'] ?? '');
            if ($password === '') {
                throw new PassportLoginException(
                    'passport login requires the 2FA password (teleframe.passport.require_password_confirmation is enabled)'
                );
            }

            $confirmer = $this->confirmer;
            if ($confirmer === null) {
                throw new PassportLoginException(
                    'passport login requires a '.PasswordConfirmer::class
                    .' seam when require_password_confirmation is enabled — bind teleclient.passport.confirmer'
                );
            }

            $confirmer->confirm($password);
        }

        // (i) tg identity — message.from.id ONLY (passport is user-only;
        //     sender_chat is refused). Digit strings are accepted, 0 refused.
        $tgId = $this->resolveSenderTgId($update);
        if ($tgId <= 0) {
            throw new PassportLoginException(
                'passport login requires the sender telegram user id (message.from.id) — sender_chat is refused; passport is user-only'
            );
        }

        $accountId = $this->config->primaryAccountId();
        $binding = $this->writer->bind($tgId, $accountId, $user);

        // (j) provenance — "which of my users authenticated via Telegram, and
        //     with what proof?" Until this existed a passport login left the
        //     users row byte-identical to a password login. TYPES only, never
        //     values: a verified email written to a column would copy personal
        //     data into a table nobody was expecting it in.
        $this->recordProvenance($tgId, $accountId, $this->fieldsVerified($payload));

        // (k) host hook — the auth ride (Cycle-8b): the package never calls
        //     Auth::login; the injected hook owns the session. Null = the
        //     host does its own thing (plain-PHP hosts).
        $onLogin = $this->onLogin;
        if ($onLogin !== null) {
            $onLogin($user);
        }

        // (l) ONE login outcome.
        return new LoginResult(
            tgUserId: $tgId,
            accountId: $accountId,
            user: $user,
            binding: $binding,
            fieldsVerified: $this->fieldsVerified($payload),
        );
    }

    /**
     * The `require_verified` gate, checked on the LOGIN path.
     *
     * THE EXACT REFUSAL CONDITION — all three must hold:
     *   1. `teleframe.passport.require_verified` is true (the host demands
     *      proof; the shipped default is false, so this is inert by default);
     *   2. the identity seam is a CLAIM-MATCHING one, i.e. a
     *      `FieldIdentityResolver`, which cross-checks the login by matching
     *      a payload field against the users table; and
     *   3. the payload carries an identity field (email/phone) that is NOT in
     *      Telegram's vetted `secure_data` list — i.e. only as a bare
     *      top-level plain scalar.
     *
     * Why (2) matters and is not paranoia: session mode, the default, derives
     * the identity from the consumed nonce's userId — an already
     * authenticated web session — and never looks at a claim. Field mode is
     * now a CROSS-CHECK on that same session-bound user (it may confirm the
     * bound user, never select one), so a host that set require_verified is
     * saying it will not accept even that cross-check on a field Telegram
     * never vouched for. Refusing session mode for carrying an unvetted field
     * would break a flow that never depended on one.
     * Why (3) is the honest test of "unverified": `PassportPayload::plainValue`
     * reads ONLY the vetted `secure_data` entries by design (widening it to
     * fall through to the top-level scalars was reverted upstream as a
     * security regression), so `plainValue() === null` alongside a present
     * top-level scalar is exactly the shape `FieldIdentityResolver` falls back
     * to — the unverified path. A payload that lists the type in `secure_data`
     * is verified and is never refused here.
     *
     * Note the deliberate asymmetry with the provider-time guard, which is
     * left untouched: that one refuses to BUILD a field resolver without
     * require_verified, while this one enforces what the flag says at login
     * time. A host that sets require_verified=true and verifies the claim
     * itself (confirmation mail, phone OTP) is unaffected — it only has to
     * carry the type in the payload's vetted list.
     *
     * @throws PassportLoginException when the host demands proof and the
     *                                identity rests on an unverified field
     */
    private function assertVerificationSatisfied(PassportPayload $payload): void
    {
        if (! $this->config->requireVerified()) {
            return;
        }

        if (! $this->identity instanceof FieldIdentityResolver) {
            return; // session mode (or a session-shaped custom seam): no claim involved
        }

        $unverified = $this->unverifiedIdentityFields($payload);
        if ($unverified === []) {
            return;
        }

        throw new PassportLoginException(
            'passport login refused: teleframe.passport.require_verified is enabled and the '
            .'login carries an unverified field ('.implode(', ', $unverified).'). Telegram did not '
            .'list it in the payload secure_data, so it is a bare claim; verify it out of band or keep '
            .'teleframe.passport.user_lookup=session.'
        );
    }

    /**
     * The identity fields (email/phone) the payload carries as bare top-level
     * plain scalars WITHOUT listing the type in its vetted `secure_data` — the
     * unverified claims, by type name only. Zero-regex: array key lookups.
     *
     * @return list<string>
     */
    private function unverifiedIdentityFields(PassportPayload $payload): array
    {
        $row = $payload->toArray();
        $unverified = [];

        foreach (['email', 'phone'] as $type) {
            $scalar = $row[$type] ?? null;
            if (! is_string($scalar) || $scalar === '') {
                continue;
            }

            if ($payload->plainValue($type) === null) {
                $unverified[] = $type;
            }
        }

        return $unverified;
    }

    /**
     * Record the login's authentication provenance on the binding, TYPES ONLY.
     *
     * Delegates to the writer when it implements `PassportProvenanceRecorder`
     * (the shipped Eloquent + memory writers do). A host that injected its own
     * `BindingWriter` predating this seam simply does not record — checked
     * with `instanceof`, never an interface-method call, so adding provenance
     * is NOT a breaking change for an existing host implementation and a
     * missing recorder is never fatal.
     *
     * @param  list<string>  $fieldsVerified  SecureValueType NAMES, never values
     */
    private function recordProvenance(int $tgId, ?int $accountId, array $fieldsVerified): void
    {
        $writer = $this->writer;

        if ($writer instanceof PassportProvenanceRecorder) {
            $writer->recordProvenance($tgId, $accountId, $fieldsVerified);
        }
    }

    /**
     * The sender's stable telegram bigint from message.from.id — an int or a
     * digit string, never 0. Zero regex: the digit-string check is a plain
     * ltrim() only.
     *
     * @param  array<string, mixed>  $update
     */
    private function resolveSenderTgId(array $update): int
    {
        $from = $update['message']['from'] ?? null;
        $id = is_array($from) ? ($from['id'] ?? null) : null;

        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && $id !== '' && ltrim($id, '0123456789') === '') {
            return (int) $id;
        }

        return 0;
    }

    /**
     * The verified secure_data types as a plain list — evidence, not stored.
     *
     * @return list<string>
     */
    private function fieldsVerified(PassportPayload $payload): array
    {
        $fields = [];
        foreach (array_keys($payload->toArray()['secure_data']) as $key) {
            $fields[] = $key;
        }

        return $fields;
    }

    /**
     * PSR-3 error with method names + ms ONLY — never payloads, keys,
     * passwords or nonces (AGENTS.md credentials rule, design §11).
     */
    private function logFailure(string $method, \Throwable $e, int $startNanos): void
    {
        if ($this->logger === null) {
            return;
        }

        $this->logger->error(
            'PassportLoginService::'.$method.' failed after '
            .((int) round((hrtime(true) - $startNanos) / 1e6)).' ms',
            ['exception' => $e::class, 'method' => $method],
        );
    }
}
