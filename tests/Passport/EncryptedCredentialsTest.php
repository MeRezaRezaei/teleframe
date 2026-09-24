<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use MeRezaRezaei\Teleframe\Passport\EncryptedCredentials;
use MeRezaRezaei\Teleframe\Passport\PassportLoginException;
use PHPUnit\Framework\TestCase;

/**
 * EncryptedCredentialsTest — the G1 intake contract (design §2/§9, spec
 * §5): `fromUpdate` extracts the Bot API `message.passport_data.credentials`
 * shape AND the MTProto `SecureCredentialsEncrypted` root shape, and is
 * QUIET (null) on missing/empty fields — a non-passport webhook must never
 * throw. `fromArray` is the loud round-trip side of `toArray()`.
 */
final class EncryptedCredentialsTest extends TestCase
{
    public function test_from_update_bot_api_message_passport_data_shape(): void
    {
        $credentials = EncryptedCredentials::fromUpdate([
            'update_id' => 1,
            'message' => [
                'from' => ['id' => 42],
                'passport_data' => [
                    'credentials' => [
                        'data' => 'dGhlLWRhdGE=',
                        'hash' => 'dGhlLWhhc2g=',
                        'secret' => 'dGhlLXNlY3JldA==',
                    ],
                ],
            ],
        ]);

        self::assertNotNull($credentials);
        self::assertSame('dGhlLWRhdGE=', $credentials->data);
        self::assertSame('dGhlLWhhc2g=', $credentials->hash);
        self::assertSame('dGhlLXNlY3JldA==', $credentials->secret);
    }

    public function test_from_update_mtproto_secure_credentials_encrypted_root_shape(): void
    {
        $credentials = EncryptedCredentials::fromUpdate([
            '_' => 'secureCredentialsEncrypted',
            'data' => 'cm9vdC1kYXRh',
            'hash' => 'cm9vdC1oYXNo',
            'secret' => 'cm9vdC1zZWNyZXQ=',
        ]);

        self::assertNotNull($credentials);
        self::assertSame('cm9vdC1kYXRh', $credentials->data);
        self::assertSame('cm9vdC1oYXNo', $credentials->hash);
        self::assertSame('cm9vdC1zZWNyZXQ=', $credentials->secret);
    }

    public function test_from_update_returns_null_when_update_carries_no_credentials(): void
    {
        self::assertNull(EncryptedCredentials::fromUpdate([]));
        self::assertNull(EncryptedCredentials::fromUpdate(['update_id' => 1]));
        self::assertNull(EncryptedCredentials::fromUpdate([
            'message' => ['from' => ['id' => 1], 'text' => 'hello'],
        ]));
        self::assertNull(EncryptedCredentials::fromUpdate([
            'message' => ['passport_data' => []],
        ]));
        // A message with a partial root data/hash/secret (missing one key) is
        // NOT a well-formed credentials array → null (G1 quiet contract).
        self::assertNull(EncryptedCredentials::fromUpdate([
            'data' => 'only-data',
            'hash' => 'no-secret',
        ]));
    }

    public function test_from_update_is_quiet_on_empty_required_fields(): void
    {
        self::assertNull(EncryptedCredentials::fromUpdate([
            'message' => ['passport_data' => ['credentials' => ['data' => '', 'hash' => 'x', 'secret' => 'y']]],
        ]));
        self::assertNull(EncryptedCredentials::fromUpdate([
            'message' => ['passport_data' => ['credentials' => ['data' => 'x', 'hash' => 42, 'secret' => 'y']]],
        ]));
    }

    public function test_from_array_is_loud_on_malformed_credentials(): void
    {
        $this->expectException(PassportLoginException::class);
        $this->expectExceptionMessage('Malformed passport credentials');

        EncryptedCredentials::fromArray(['data' => 'x', 'hash' => 'y']);
    }

    public function test_from_array_rejects_empty_and_non_string_fields(): void
    {
        foreach ([
            ['data' => '', 'hash' => 'y', 'secret' => 'z'],
            ['data' => 'x', 'hash' => '', 'secret' => 'z'],
            ['data' => 'x', 'hash' => 'y', 'secret' => ''],
            ['data' => 1, 'hash' => 'y', 'secret' => 'z'],
            [],
        ] as $malformed) {
            try {
                EncryptedCredentials::fromArray($malformed);
                self::fail('fromArray must throw on: '.json_encode($malformed, JSON_THROW_ON_ERROR));
            } catch (PassportLoginException $e) {
                self::assertStringContainsString('Malformed passport credentials', $e->getMessage());
            }
        }
    }

    public function test_to_array_round_trips_exactly(): void
    {
        $credentials = EncryptedCredentials::fromArray([
            'data' => 'dGhlLWRhdGE=',
            'hash' => 'dGhlLWhhc2g=',
            'secret' => 'dGhlLXNlY3JldA==',
        ]);

        self::assertSame([
            'data' => 'dGhlLWRhdGE=',
            'hash' => 'dGhlLWhhc2g=',
            'secret' => 'dGhlLXNlY3JldA==',
        ], $credentials->toArray());
    }
}
