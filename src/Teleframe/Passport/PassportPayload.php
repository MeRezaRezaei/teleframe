<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * PassportPayload — the decrypted passport credentials result {secureData,
 * nonce, plainPhone?, plainEmail?} (design §2/G3). The constructor maps the
 * shipped `PassportDecryptor::decryptCredentials()` return array directly:
 * its `secure_data` table, the top-level `nonce`, and the optional top-level
 * `phone`/`email` plain fields.
 *
 * NONCE PRESENCE IS ENFORCED at construction: a decrypted payload without a
 * nonce is a protocol violation — loud PassportLoginException, never a
 * silent drop (design §2 "nonce presence enforced at construction", §3).
 *
 * All reads are array/string-typed — zero-regex.
 */
final class PassportPayload
{
    /** @var array<string, string> type => plain value key (shipped secure-data shape) */
    private const PLAIN_KEYS = [
        'personal_details' => 'first_name',
        'email' => 'address',
        'phone' => 'phone_number',
    ];

    /** @var array<string, mixed> */
    private readonly array $secureData;

    private readonly string $nonce;

    private readonly ?string $plainPhone;

    private readonly ?string $plainEmail;

    /**
     * @param  array<string, mixed>  $decrypted  PassportDecryptor::decryptCredentials() output
     */
    public function __construct(array $decrypted)
    {
        $nonce = $decrypted['nonce'] ?? null;
        if (! is_string($nonce) || $nonce === '') {
            throw new PassportLoginException(
                'Decrypted passport credentials carry no nonce: the payload is refused.'
            );
        }

        $secureData = $decrypted['secure_data'] ?? [];
        $this->secureData = is_array($secureData) ? $secureData : [];
        $this->nonce = $nonce;
        $this->plainPhone = isset($decrypted['phone']) && is_string($decrypted['phone'])
            ? $decrypted['phone']
            : null;
        $this->plainEmail = isset($decrypted['email']) && is_string($decrypted['email'])
            ? $decrypted['email']
            : null;
    }

    /** The host-issued nonce tying this response to the initiating session. */
    public function nonce(): string
    {
        return $this->nonce;
    }

    /** Whether the decrypted secure_data carries the given SecureValueType. */
    public function hasType(string $type): bool
    {
        return isset($this->secureData[$type]);
    }

    /**
     * The type's plain (decrypted-readable) scalar value per the shipped
     * secure-data shape — personal_details.first_name, email.address,
     * phone.phone_number — or the entry itself when it is already a plain
     * string. Null when the type or its plain field is absent.
     */
    public function plainValue(string $type): ?string
    {
        // Only the secure_data entries. NOT the top-level plain scalars:
        // hasType()/plainValue() mean "Telegram listed this in the payload's
        // vetted secure_data", and the two are deliberately different surfaces
        // (toArray() is the raw decrypted shape, scalars included). Letting
        // plainValue() fall through to the scalars would let an identity
        // lookup match on a field that was never in the vetted list - an
        // earlier attempt at exactly that was reverted as a security
        // regression. A resolver that wants the plain form must say so.
        $entry = $this->secureData[$type] ?? null;
        if ($entry === null) {
            return null;
        }
        if (is_string($entry) && $entry !== '') {
            return $entry;
        }
        if (! is_array($entry)) {
            return null;
        }

        $key = self::PLAIN_KEYS[$type] ?? null;
        if ($key === null) {
            return null;
        }
        $value = $entry[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array{secure_data: array<string, mixed>, nonce: string, phone: ?string, email: ?string}
     */
    public function toArray(): array
    {
        return [
            'secure_data' => $this->secureData,
            'nonce' => $this->nonce,
            'phone' => $this->plainPhone,
            'email' => $this->plainEmail,
        ];
    }
}
