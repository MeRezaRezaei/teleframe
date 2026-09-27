<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * EncryptedCredentials — immutable intake DTO for the bot-received passport
 * credentials (design §2/G1, §9 constructor sketch). One shape feeds the
 * shipped `PassportDecryptor::decryptCredentials(data, secret, pem, hash)`:
 * all three fields are base64 strings, carried as-is.
 *
 * Accepted update shapes (G1 contract):
 *  - Bot API `message.passport_data.credentials` {data, hash, secret};
 *  - MTProto `SecureCredentialsEncrypted` array {data, hash, secret}
 *    (optionally under the '_' wire constructor name).
 *
 * AND THE VERIFIED CLAIMS BESIDE THEM. This is the intake half of the
 * re-plumb: a Bot API `PassportData` object carries the Telegram-verified
 * email and phone as PLAINTEXT on the `EncryptedPassportElement` entries in
 * `PassportData.data[]` (an element typed `email` / `phone_number`; see
 * `docs/reference/telegram-passport-official.md` §6), and the previous
 * intake threw them away — it read only `credentials` and the services then
 * went looking for those values INSIDE the encrypted blob, at three
 * coordinates the specification does not define. They are captured here, in
 * the one class whose job is "what did this update actually carry", and handed
 * on as a `PassportVerifiedClaims` so no downstream class has to re-derive
 * where a verified value lives.
 *
 * The MTProto shape has its own §6 channel, and it is the one §6 names for it:
 * the verified email/phone arrive on the `values: Vector<SecureValue>` SIBLING
 * of the `SecureCredentialsEncrypted`, as `plain_data`
 * (`securePlainEmail`/`securePlainPhone`), and `SecureValueTraversal` walks the
 * whole §7 `SecureValue` field list to reach them. So the intake reads them
 * from there and the field-mode login on an MTProto-shaped response resolves
 * exactly as it does on a Bot API one.
 *
 * The coordinate is the SPEC's: §1 says the MTProto result arrives as
 * `updateNewMessage` → `messageService` → `messageActionSecureValuesSentMe`
 * (api.tl:167, `values:Vector<SecureValue> credentials:SecureCredentialsEncrypted`),
 * and the pinned fixture is a real `MessageActionSecureValuesSentMeData`. Only
 * that action yields claims. A `values` list sitting BESIDE the credentials at
 * the root of the update is a coordinate Telegram never writes, so it is still
 * not read — the same polarity the `PassportData` test holds.
 *
 * A shape that yields no claim still yields `PassportVerifiedClaims::none()`,
 * and a field-mode login on it is refused loudly rather than resolved from a
 * value nobody vouched for.
 *
 * `fromUpdate()` is quiet on malformed input (missing/empty required field
 * → null): the webhook intake must not throw on non-passport updates, and
 * an update whose well-formed fields EXCEED the per-field size caps is
 * refused LOUD (unbounded attacker input is never buffered).
 * `fromArray()` is the loud round-trip side of `toArray()`.
 */
final class EncryptedCredentials
{
    /** @var non-empty-string */
    public readonly string $data;

    /** @var non-empty-string */
    public readonly string $hash;

    /** @var non-empty-string */
    public readonly string $secret;

    /** §6 — the verified email/phone the update carried in plaintext. */
    public readonly PassportVerifiedClaims $claims;

    /**
     * api.tl:167 — `messageActionSecureValuesSentMe#1b287353 values:Vector<SecureValue>
     * credentials:SecureCredentialsEncrypted = MessageAction`. The one action
     * whose `values` carry the §6 `plain_data` claims.
     */
    private const ACTION_SENT_ME = 'messageActionSecureValuesSentMe';

    /**
     * Per-field intake size caps on the base64 string lengths. Telegram's
     * real envelope is far smaller (data ~KB, RSA-2048 secret 344 chars,
     * SHA-256 hash 44 chars), so these only ever trip on abusive input.
     */
    private const DATA_MAX_BYTES = 65536;

    private const SECRET_MAX_BYTES = 8192;

    private const HASH_MAX_BYTES = 64;

    private const SIZE_LIMIT_ERROR = 'Passport credentials exceed the per-field size limits (data 65536 / secret 8192 / hash 64 bytes max).';

    /**
     * @param  non-empty-string  $data  base64-encrypted credentials payload
     * @param  non-empty-string  $hash  base64 SHA-256 integrity hash
     * @param  non-empty-string  $secret  base64 secret (encrypted with bot RSA key)
     */
    private function __construct(
        string $data,
        string $hash,
        string $secret,
        PassportVerifiedClaims $claims,
    ) {
        $this->data = $data;
        $this->hash = $hash;
        $this->secret = $secret;
        $this->claims = $claims;
    }

    /**
     * Whether this update carries passport credentials AT ALL — the three
     * documented coordinates: the Bot API `message.passport_data.credentials`,
     * the MTProto `messageActionSecureValuesSentMe` action, and a
     * `SecureCredentialsEncrypted` handed over on its own.
     *
     * QUIET and un-throwing (it is a routing question, not an intake: no size
     * caps are applied and nothing is validated), so a bus or router can ask
     * it before deciding this update is its business. `PassportLoginService::
     * handleUpdate()` asks exactly this, and the answer decides whether an
     * update with NO bound session is refused loudly or quietly ignored —
     * which is a security difference, not a convenience one, so the coordinate
     * list lives here and nowhere else.
     *
     * @param  array<string, mixed>  $update
     */
    public static function updateCarriesCredentials(array $update): bool
    {
        if (is_array($update['message']['passport_data']['credentials'] ?? null)) {
            return true;
        }

        if (self::sentValuesAction($update) !== null) {
            return true;
        }

        return self::arrayHasCredentialsKeys($update);
    }

    /**
     * Extract credentials from a webhook update — Bot API
     * `message.passport_data.credentials` OR an MTProto
     * `SecureCredentialsEncrypted` array. Null when the update carries no
     * well-formed credentials (G1 contract: missing/empty → null).
     *
     * @param  array<string, mixed>  $update
     */
    public static function fromUpdate(array $update): ?self
    {
        // Bot API. The claims are read from the SAME `PassportData` object the
        // credentials came out of (§6), never from inside the blob.
        $passportData = $update['message']['passport_data'] ?? null;
        if (is_array($passportData)) {
            $credentials = $passportData['credentials'] ?? null;
            if (is_array($credentials)) {
                return self::fromIntake($credentials, PassportVerifiedClaims::fromPassportData($passportData));
            }
        }

        // MTProto `messageActionSecureValuesSentMe` — the §1 coordinate. Its
        // `values` sibling is the §6 claim channel, and `credentials` is the
        // same envelope the two branches above carry.
        $action = self::sentValuesAction($update);
        if ($action !== null) {
            return self::fromIntake(
                $action['credentials'],
                PassportVerifiedClaims::fromSecureValues($action['values'] ?? null),
            );
        }

        // MTProto `SecureCredentialsEncrypted` handed over on its own — a
        // host-adapted form with no action around it, so it carries no
        // `values` sibling and therefore no claim.
        if (self::arrayHasCredentialsKeys($update)) {
            return self::fromIntake($update, PassportVerifiedClaims::none());
        }

        return null;
    }

    /**
     * The `messageActionSecureValuesSentMe` payload `{values, credentials}` if
     * this update carries one, else null.
     *
     * Two ways in, and all of them are stated rather than guessed:
     *  - the §1 chain itself — `messageService.action` (this package's
     *    generated `MessageServiceData::$action` coordinate) and the TL field
     *    name for the same thing, `message_service.action`;
     *  - the action handed over directly as `$update['action']`, which is what
     *    a host that unwrapped the update before intake passes.
     *
     * An action is accepted only when it is THIS constructor (by `_`), or when
     * it carries no constructor at all and has both documented fields. Any
     * other `MessageAction` — and any object that merely happens to own a
     * `values` list — is not a passport response.
     *
     * @param  array<string, mixed>  $update
     * @return array{values?: mixed, credentials: array<string, mixed>}|null
     */
    private static function sentValuesAction(array $update): ?array
    {
        $candidates = [
            $update['messageService']['action'] ?? null,
            $update['message_service']['action'] ?? null,
            $update['action'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (! is_array($candidate)) {
                continue;
            }

            $constructor = $candidate['_'] ?? null;
            if ($constructor !== null && $constructor !== self::ACTION_SENT_ME) {
                continue;
            }

            if (! isset($candidate['credentials']) || ! is_array($candidate['credentials'])) {
                continue;
            }

            if (! array_key_exists('values', $candidate)) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Loud intake: throws PassportLoginException on malformed credentials.
     *
     * @param  array<string, mixed>  $credentials  {data, hash, secret}
     */
    public static function fromArray(array $credentials): self
    {
        $data = $credentials['data'] ?? null;
        $hash = $credentials['hash'] ?? null;
        $secret = $credentials['secret'] ?? null;

        if (! is_string($data) || $data === ''
            || ! is_string($hash) || $hash === ''
            || ! is_string($secret) || $secret === '') {
            throw new PassportLoginException(
                'Malformed passport credentials: data/hash/secret must be non-empty strings.'
            );
        }

        self::assertWithinSizeLimits($data, $hash, $secret);

        return new self($data, $hash, $secret, PassportVerifiedClaims::none());
    }

    /**
     * The three encrypted fields ONLY. The verified claims are deliberately
     * absent: they are plaintext, they are personal data, and a round-trip
     * that reintroduced them would be a second place they are copied around.
     *
     * @return array{data: string, hash: string, secret: string}
     */
    public function toArray(): array
    {
        return [
            'data' => $this->data,
            'hash' => $this->hash,
            'secret' => $this->secret,
        ];
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private static function arrayHasCredentialsKeys(array $credentials): bool
    {
        return array_key_exists('data', $credentials)
            && array_key_exists('hash', $credentials)
            && array_key_exists('secret', $credentials);
    }

    /**
     * The shared intake used by `fromUpdate()`: quiet (null) on
     * missing/empty/non-string fields — the G1 non-passport contract — and
     * LOUD PassportLoginException when well-formed fields exceed the
     * per-field size caps (oversized input is refused at intake, never
     * buffered downstream).
     *
     * @param  array<string, mixed>  $credentials
     */
    private static function fromIntake(array $credentials, PassportVerifiedClaims $claims): ?self
    {
        $data = $credentials['data'] ?? null;
        $hash = $credentials['hash'] ?? null;
        $secret = $credentials['secret'] ?? null;

        if (! is_string($data) || $data === ''
            || ! is_string($hash) || $hash === ''
            || ! is_string($secret) || $secret === '') {
            return null;
        }

        self::assertWithinSizeLimits($data, $hash, $secret);

        return new self($data, $hash, $secret, $claims);
    }

    /**
     * @param  non-empty-string  $data
     * @param  non-empty-string  $hash
     * @param  non-empty-string  $secret
     */
    private static function assertWithinSizeLimits(string $data, string $hash, string $secret): void
    {
        if (strlen($data) > self::DATA_MAX_BYTES
            || strlen($hash) > self::HASH_MAX_BYTES
            || strlen($secret) > self::SECRET_MAX_BYTES) {
            throw new PassportLoginException(self::SIZE_LIMIT_ERROR);
        }
    }
}
