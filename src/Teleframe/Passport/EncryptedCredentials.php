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
 * The MTProto shape has no claims here by design: those arrive on a
 * `values: Vector<SecureValue>` sibling as `plain_data`
 * (`securePlainEmail`/`securePlainPhone`, §6), which is part of the
 * `SecureValue` surface this package documents as absent. An MTProto-shaped
 * response therefore yields `PassportVerifiedClaims::none()` and any identity
 * claim is refused rather than sourced from a location Telegram did not use.
 * See `PassportVerifiedClaims` for the full statement of that decision.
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

        // MTProto `SecureCredentialsEncrypted` — no plaintext claims on this
        // surface (see the class docblock).
        if (self::arrayHasCredentialsKeys($update)) {
            return self::fromIntake($update, PassportVerifiedClaims::none());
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
