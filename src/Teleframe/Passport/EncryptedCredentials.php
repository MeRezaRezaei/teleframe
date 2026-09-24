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
 * → null): the webhook intake must not throw on non-passport updates.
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
            return self::fromArrayQuiet($credentials);
        }

        if (self::arrayHasCredentialsKeys($update)) {
            return self::fromArrayQuiet($update);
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
     * @param  array<string, mixed>  $credentials
     */
    private static function fromArrayQuiet(array $credentials): ?self
    {
        $data = $credentials['data'] ?? null;
        $hash = $credentials['hash'] ?? null;
        $secret = $credentials['secret'] ?? null;

        if (! is_string($data) || $data === ''
            || ! is_string($hash) || $hash === ''
            || ! is_string($secret) || $secret === '') {
            return null;
        }

        return new self($data, $hash, $secret);
    }
}
