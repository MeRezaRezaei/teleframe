<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * PassportValueValidator — per-SecureValueType required-field rules + the
 * host's type allow-list (design §2/G3). `validate()` refuses a payload
 * that carries a type the host did not allow, or that misses a required
 * plain field for a present type — both loud PassportLoginException, never
 * a silent drop. `plainField()` is the validator-side read of a type's
 * plain value key (personal_details.first_name, email.address,
 * phone.phone_number) per the shipped secure-data shape.
 *
 * ZERO regex: str_* / array funcs only (phpstan spaze governs).
 */
final class PassportValueValidator
{
    /** @var array<string, string> SecureValueType => required plain field */
    private const REQUIRED_FIELDS = [
        'personal_details' => 'first_name',
        'email' => 'address',
        'phone' => 'phone_number',
    ];

    /**
     * Validate a decrypted payload against the host's allowed-type list.
     * Throws PassportLoginException when:
     *  - the payload carries a type not in $allowedTypes (refused); or
     *  - a present type with a required plain field is missing that field.
     *
     * @param  array<int, string>  $allowedTypes
     */
    public function validate(PassportPayload $payload, array $allowedTypes): void
    {
        foreach (array_keys($payload->toArray()['secure_data']) as $type) {
            if (! in_array($type, $allowedTypes, true)) {
                throw new PassportLoginException(
                    sprintf('Telegram Passport type "%s" is not allowed by the host.', $type)
                );
            }

            $required = self::REQUIRED_FIELDS[$type] ?? null;
            if ($required !== null && $payload->plainValue($type) === null) {
                throw new PassportLoginException(
                    sprintf('Telegram Passport type "%s" is missing its required field "%s".', $type, $required)
                );
            }
        }
    }

    /**
     * The type's plain value key per the shipped secure-data shape
     * (personal_details.first_name, email.address, phone.phone_number).
     * Null when the type or its plain field is absent.
     */
    public function plainField(PassportPayload $payload, string $type): ?string
    {
        return $payload->plainValue($type);
    }
}
