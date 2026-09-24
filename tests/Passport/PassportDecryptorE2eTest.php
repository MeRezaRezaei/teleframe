<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use MeRezaRezaei\Teleframe\Core\Passport\PassportDecryptor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * PassportDecryptorE2eTest — the REAL crypto round-trip (design §8): a
 * throwaway RSA keypair is generated at test time (openssl, nothing
 * committed), a fixture passport payload is sealed into the Telegram
 * credential envelope (RSA-OAEP secret + AES-256-CBC data + SHA-256 hash —
 * exactly the envelope PassportDecryptor::decryptCredentials consumes),
 * and the decrypt asserts the exact payload comes back. Tampered hash and
 * bad base64 fail loud (the G1 intake contract) — the shipped
 * PassportDecryptor is consumed UNCHANGED, never modified.
 */
final class PassportDecryptorE2eTest extends TestCase
{
    private string $privatePem = '';

    private string $publicPem = '';

    protected function setUp(): void
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        self::assertNotFalse($key, 'openssl_pkey_new failed');

        $export = openssl_pkey_export($key, $privatePem);
        self::assertTrue($export);

        $details = openssl_pkey_get_details($key);
        self::assertIsArray($details);

        $this->privatePem = $privatePem;
        $this->publicPem = $details['key'];
    }

    /**
     * Seal a plain payload array into the Telegram credential envelope:
     * data = base64(AES-256-CBC(json)), key/iv = SHA512(secret+hash),
     * secret = base64(RSA-OAEP(secret)) under the given public PEM,
     * hash = base64(SHA256(json)).
     *
     * @param  array<string, mixed>  $payload
     * @return array{data: string, secret: string, hash: string}
     */
    private function seal(array $payload): array
    {
        $json = (string) json_encode($payload, JSON_THROW_ON_ERROR);
        $rawHash = hash('sha256', $json, true);
        $rawSecret = random_bytes(32);

        $derived = hash('sha512', $rawSecret.$rawHash, true);
        $aesKey = substr($derived, 0, 32);
        $aesIv = substr($derived, 32, 16);

        $data = openssl_encrypt($json, 'aes-256-cbc', $aesKey, OPENSSL_RAW_DATA, $aesIv);
        self::assertNotFalse($data);

        $sealedSecret = '';
        $ok = openssl_public_encrypt($rawSecret, $sealedSecret, $this->publicPem, OPENSSL_PKCS1_OAEP_PADDING);
        self::assertTrue($ok);

        return [
            'data' => base64_encode($data),
            'secret' => base64_encode($sealedSecret),
            'hash' => base64_encode($rawHash),
        ];
    }

    public function test_decrypt_returns_the_exact_sealed_payload(): void
    {
        $payload = [
            'secure_data' => [
                'personal_details' => ['first_name' => 'Ada', 'last_name' => 'Lovelace'],
                'email' => ['address' => 'ada@example.com'],
            ],
            'nonce' => 'aabbccddeeff00112233445566778899',
            'phone' => '+15551234567',
        ];
        $envelope = $this->seal($payload);

        $decrypted = PassportDecryptor::decryptCredentials(
            $envelope['data'],
            $envelope['secret'],
            $this->privatePem,
            $envelope['hash'],
        );

        self::assertSame($payload, $decrypted);
    }

    public function test_round_trip_survives_utf8_and_nested_secure_data(): void
    {
        $payload = [
            'secure_data' => [
                'personal_details' => [
                    'first_name' => 'Zoë Müller',
                    'middle_name' => 'José',
                    'last_name' => 'Šćepanović',
                ],
                'phone' => ['phone_number' => '+49 30 1234567'],
            ],
            'nonce' => 'abcdef0123456789',
        ];

        $envelope = $this->seal($payload);
        $decrypted = PassportDecryptor::decryptCredentials(
            $envelope['data'],
            $envelope['secret'],
            $this->privatePem,
            $envelope['hash'],
        );

        self::assertSame($payload, $decrypted);
    }

    public function test_tampered_hash_throws(): void
    {
        $payload = [
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
            'nonce' => 'deadbeef',
        ];
        $envelope = $this->seal($payload);
        $tamperedHash = str_starts_with($envelope['hash'], 'A')
            ? 'B'.substr($envelope['hash'], 1)
            : 'A'.substr($envelope['hash'], 1);

        // A tampered hash disturbs the AES key/iv derivation AND the final
        // hash_equals check — the loud refusal is the G1 contract. Which of
        // the decryptor's RuntimeException messages fires is padding-dependent
        // (the AES failure when the wrong-key decrypt hits invalid PKCS7
        // padding, or the hash-mismatch when garbage happens to decrypt clean);
        // both are loud refusals.
        try {
            PassportDecryptor::decryptCredentials(
                $envelope['data'],
                $envelope['secret'],
                $this->privatePem,
                $tamperedHash,
            );
            self::fail('a tampered hash must be refused loud');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('Passport', $e->getMessage());
        }
    }

    public function test_bad_base64_data_throws(): void
    {
        $envelope = $this->seal(['secure_data' => [], 'nonce' => 'x']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid base64');

        PassportDecryptor::decryptCredentials(
            '!!! not base64 !!!',
            $envelope['secret'],
            $this->privatePem,
            $envelope['hash'],
        );
    }

    public function test_bad_base64_secret_throws(): void
    {
        $envelope = $this->seal(['secure_data' => [], 'nonce' => 'x']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid base64');

        PassportDecryptor::decryptCredentials(
            $envelope['data'],
            '@@@ not base64 @@@',
            $this->privatePem,
            $envelope['hash'],
        );
    }

    public function test_wrong_private_key_throws(): void
    {
        $envelope = $this->seal([
            'secure_data' => ['email' => ['address' => 'ada@example.com']],
            'nonce' => 'wrong-key',
        ]);

        // A second keypair — decrypting with the wrong private key must fail
        // loud (the RW-refusal is the contract; which decryptor step fires
        // the RuntimeException is padding-dependent), never return a payload.
        $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($other);
        $exported = openssl_pkey_export($other, $otherPem);
        self::assertTrue($exported);

        try {
            PassportDecryptor::decryptCredentials(
                $envelope['data'],
                $envelope['secret'],
                $otherPem,
                $envelope['hash'],
            );
            self::fail('the wrong private key must be refused loud');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('Passport', $e->getMessage());
        }
    }

    public function test_empty_payload_json_decrypts_to_empty_array(): void
    {
        $payload = [
            'secure_data' => [],
            'nonce' => 'x',
        ];
        $envelope = $this->seal($payload);

        $decrypted = PassportDecryptor::decryptCredentials(
            $envelope['data'],
            $envelope['secret'],
            $this->privatePem,
            $envelope['hash'],
        );

        self::assertSame($payload, $decrypted);
    }
}
