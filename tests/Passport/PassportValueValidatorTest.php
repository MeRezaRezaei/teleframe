<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use MeRezaRezaei\Teleframe\Passport\PassportLoginException;
use MeRezaRezaei\Teleframe\Passport\PassportPayload;
use MeRezaRezaei\Teleframe\Passport\PassportValueValidator;
use PHPUnit\Framework\TestCase;

/**
 * PassportValueValidatorTest — the G3 validation rules (design §2/§3): the
 * host's allowed-types allow-list, the required per-SecureValueType plain
 * fields (personal_details.first_name, email.address, phone.phone_number),
 * and plain phone/email extraction — all zero-regex. Nonce presence is
 * enforced at PassportPayload CONSTRUCTION: a decrypted payload without a
 * nonce is a protocol violation, loud, never a silent drop.
 */
final class PassportValueValidatorTest extends TestCase
{
    public function test_payload_without_nonce_throws_at_construction(): void
    {
        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('no nonce');

        new PassportPayload([
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
        ]);
    }

    public function test_payload_with_empty_nonce_throws_at_construction(): void
    {
        $this->expectException(PassportLoginException::class);

        new PassportPayload(['secure_data' => [], 'nonce' => '']);
    }

    public function test_validate_passes_all_three_allowed_types(): void
    {
        $payload = new PassportPayload([
            'secure_data' => [
                'personal_details' => ['first_name' => 'Ada', 'last_name' => 'Lovelace'],
                'email' => ['address' => 'ada@example.com'],
                'phone' => ['phone_number' => '+15551234567'],
            ],
            'nonce' => 'abc123',
        ]);

        (new PassportValueValidator)->validate($payload, ['personal_details', 'email', 'phone']);

        $this->addToAssertionCount(1); // reached validate() without throwing
    }

    public function test_validate_refuses_a_type_not_in_the_allow_list(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['bank_statement' => ['file' => []]],
            'nonce' => 'abc123',
        ]);

        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('"bank_statement" is not allowed by the host');

        (new PassportValueValidator)->validate($payload, ['personal_details', 'email', 'phone']);
    }

    public function test_validate_refuses_all_types_when_the_allow_list_is_empty(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
            'nonce' => 'abc123',
        ]);

        $this->expectException(PassportLoginException::class);

        (new PassportValueValidator)->validate($payload, []);
    }

    public function test_validate_requires_first_name_for_personal_details(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['personal_details' => ['last_name' => 'Lovelace']],
            'nonce' => 'abc123',
        ]);

        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('missing its required field "first_name"');

        (new PassportValueValidator)->validate($payload, ['personal_details']);
    }

    public function test_validate_requires_address_for_email(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['email' => ['type' => 'email']],
            'nonce' => 'abc123',
        ]);

        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('missing its required field "address"');

        (new PassportValueValidator)->validate($payload, ['email']);
    }

    public function test_validate_requires_phone_number_for_phone(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['phone' => ['country_code' => '+1']],
            'nonce' => 'abc123',
        ]);

        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('missing its required field "phone_number"');

        (new PassportValueValidator)->validate($payload, ['phone']);
    }

    public function test_plain_field_extracts_the_shipped_plain_value_keys(): void
    {
        $validator = new PassportValueValidator;
        $payload = new PassportPayload([
            'secure_data' => [
                'personal_details' => ['first_name' => 'Ada', 'last_name' => 'Lovelace'],
                'email' => ['address' => 'ada@example.com'],
                'phone' => ['phone_number' => '+15551234567'],
            ],
            'nonce' => 'abc123',
        ]);

        self::assertSame('Ada', $validator->plainField($payload, 'personal_details'));
        self::assertSame('ada@example.com', $validator->plainField($payload, 'email'));
        self::assertSame('+15551234567', $validator->plainField($payload, 'phone'));
    }

    public function test_plain_field_returns_null_for_absent_type_or_field(): void
    {
        $validator = new PassportValueValidator;
        $payload = new PassportPayload([
            'secure_data' => [
                'personal_details' => ['first_name' => 'Ada'],
                'email' => ['address' => ''],
            ],
            'nonce' => 'abc123',
        ]);

        self::assertNull($validator->plainField($payload, 'bank_statement')); // unknown type
        self::assertNull($validator->plainField($payload, 'address'));        // not a type
        self::assertNull($validator->plainField($payload, 'email'));          // empty field
    }

    public function test_payload_reads_non_nonce_and_plain_scalars(): void
    {
        $payload = new PassportPayload([
            'secure_data' => [
                'personal_details' => ['first_name' => 'Ada'],
                // a SecureValueType whose entry is already a plain string rides through
                'email' => 'ada@example.com',
            ],
            'nonce' => 'nonce-123',
            'phone' => '+15551234567',
            'email' => 'top@example.com',
        ]);

        self::assertSame('nonce-123', $payload->nonce());
        self::assertTrue($payload->hasType('personal_details'));
        self::assertTrue($payload->hasType('email'));
        self::assertFalse($payload->hasType('phone'));
        self::assertSame('Ada', $payload->plainValue('personal_details'));
        self::assertSame('ada@example.com', $payload->plainValue('email'));
        $row = $payload->toArray();
        self::assertSame('+15551234567', $row['phone']);
        self::assertSame('top@example.com', $row['email']);
        self::assertNull($payload->plainValue('phone'));
    }

    public function test_payload_to_array_shape(): void
    {
        $payload = new PassportPayload([
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
            'nonce' => 'n-1',
        ]);

        self::assertSame([
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
            'nonce' => 'n-1',
            'phone' => null,
            'email' => null,
        ], $payload->toArray());
    }
}
