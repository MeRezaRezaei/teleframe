<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\Passport;

use RuntimeException;

/**
 * Telegram Passport Decryption Helper.
 * Decrypts end-to-end encrypted Telegram Passport identity credentials and documents.
 */
class PassportDecryptor
{
    /**
     * THE single failure message for every decryption failure path.
     *
     * ONE message on purpose (padding-oracle hardening): RSA-OAEP failure,
     * AES-padding failure and the integrity-hash mismatch are
     * indistinguishable to a caller, so an attacker probing the endpoint can
     * never use the error text as an oracle to tell which step failed.
     */
    public const DECRYPT_ERROR = 'Failed to decrypt Passport credentials.';

    /**
     * Decrypts Telegram Passport credentials received by a bot.
     *
     * @param  string  $encryptedData  Base64-encoded encrypted data from Telegram
     * @param  string  $encryptedSecret  Base64-encoded secret encrypted with bot's RSA public key
     * @param  string  $privateKeyPem  Bot's RSA private key in PEM format
     * @param  string  $hash  SHA-256 hash provided by Telegram for data integrity check
     * @return array<string, mixed> Decrypted JSON passport credentials
     */
    public static function decryptCredentials(
        string $encryptedData,
        string $encryptedSecret,
        string $privateKeyPem,
        string $hash
    ): array {
        $rawEncryptedData = base64_decode($encryptedData, true);
        $rawEncryptedSecret = base64_decode($encryptedSecret, true);

        if ($rawEncryptedData === false || $rawEncryptedSecret === false) {
            throw new RuntimeException('Invalid base64 passport payload.');
        }

        // 1. Decrypt the secret using the Bot's RSA Private Key — OAEP ONLY.
        //    Telegram always seals the secret with RSA-OAEP; the former
        //    PKCS#1 v1.5 fallback is gone (it let callers distinguish padding
        //    modes — a bleed oracle — and downgraded probes to a weaker pad).
        $decryptedSecret = '';
        $success = openssl_private_decrypt(
            $rawEncryptedSecret,
            $decryptedSecret,
            $privateKeyPem,
            OPENSSL_PKCS1_OAEP_PADDING
        );

        if (! $success || $decryptedSecret === '') {
            throw new RuntimeException(self::DECRYPT_ERROR);
        }

        // 2. The integrity hash must strict-decode to exactly 32 raw bytes
        //    (a SHA-256). A `false` from base64_decode would previously
        //    coerce to "" and silently derail the KDF.
        $rawHash = base64_decode($hash, true);
        if ($rawHash === false || strlen($rawHash) !== 32) {
            throw new RuntimeException(self::DECRYPT_ERROR);
        }

        // 3. Derive AES Key and IV from the decrypted secret and payload hash
        //    key = SHA512(secret + hash)[0..32], iv = SHA512(secret + hash)[32..48]
        $secretHash = hash('sha512', $decryptedSecret.$rawHash, true);
        $aesKey = substr($secretHash, 0, 32);
        $aesIv = substr($secretHash, 32, 16);

        // 4. Decrypt data using AES-256-CBC
        $decryptedData = openssl_decrypt(
            $rawEncryptedData,
            'aes-256-cbc',
            $aesKey,
            OPENSSL_RAW_DATA,
            $aesIv
        );

        if ($decryptedData === false) {
            throw new RuntimeException(self::DECRYPT_ERROR);
        }

        // 5. Verify data integrity against hash (constant-time — never weakened)
        $calculatedHash = hash('sha256', $decryptedData, true);
        if (! hash_equals($calculatedHash, $rawHash)) {
            throw new RuntimeException(self::DECRYPT_ERROR);
        }

        return json_decode($decryptedData, true) ?: [];
    }
}
