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
    private function __construct(string $data, string $hash, string $secret)
    {
        $this->data = $data;
        $this->hash = $hash;
        $this->secret = $secret;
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
        $credentials = $update['message']['passport_data']['credentials'] ?? null;
        if (is_array($credentials)) {
            return self::fromIntake($credentials);
        }

        if (self::arrayHasCredentialsKeys($update)) {
            return self::fromIntake($update);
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

        return new self($data, $hash, $secret);
    }

    /**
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
    private static function fromIntake(array $credentials): ?self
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

        return new self($data, $hash, $secret);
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
