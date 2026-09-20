<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\MTProto\Transport;

/**
 * The obfuscated2 (MTProxy-style) transport codec — the transport-level side
 * of the control layer's relay terminal for NATIVE/desktop clients that can
 * speak raw TCP (browser clients cannot; they use /apiws, see the plans).
 *
 * Wire shape (no secret): a client opens a TCP connection and sends exactly
 * 64 header bytes:
 *
 *   - bytes 0-3   big-endian tag: 0xEEEEEEEE=abridged, 0xEFEFEFEF=intermediate,
 *                 0xDDDDDDDD=secure-intermediate
 *   - bytes 8-40  32 random bytes the keys are derived from
 *   - bytes 40-56 the 16-byte IV
 *   - byte 56     protocol byte: 0xEE=abridged, 0xEF=intermediate, 0xDD=secure
 *   - byte 60     DC id (bytes 61-63 are the padding the client chose)
 *
 * Key/IV derivation (no secret — the "accept" mode; THESE ARE CONTRACTS):
 *   decrypt_key = SHA256(header[8:40])       encrypt_key = SHA256(reverse(header[8:40]))
 *   decrypt_iv  = header[40:56]              encrypt_iv  = reverse(header[40:56])
 *
 * AES-256-CTR, counter starts at zero and advances monotonically per
 * direction for the whole TCP connection. Straightforward string functions
 * only — zero regex, per the src/Core discipline.
 */
class Obfuscated2Codec
{
    public const HEADER_SIZE = 64;

    public const PROTOCOL_ABRIDGED = 'abridged';

    public const PROTOCOL_INTERMEDIATE = 'intermediate';

    public const PROTOCOL_SECURE_INTERMEDIATE = 'secure-intermediate';

    /** @var array<string, string> tag (bytes 0-3) per protocol, big-endian */
    private const TAGS = [
        self::PROTOCOL_ABRIDGED => "\xEE\xEE\xEE\xEE",
        self::PROTOCOL_INTERMEDIATE => "\xEF\xEF\xEF\xEF",
        self::PROTOCOL_SECURE_INTERMEDIATE => "\xDD\xDD\xDD\xDD",
    ];

    /** @var array<string, string> protocol byte at offset 56 per protocol */
    private const PROTOCOL_BYTES = [
        self::PROTOCOL_ABRIDGED => "\xEE",
        self::PROTOCOL_INTERMEDIATE => "\xEF",
        self::PROTOCOL_SECURE_INTERMEDIATE => "\xDD",
    ];

    /**
     * Parses and validates a raw obfuscated2 connection header.
     *
     * @return array{
     *     dc_id: int,
     *     protocol: string,
     *     decryptKey: string,
     *     encryptKey: string,
     *     decryptIv: string,
     *     encryptIv: string,
     * }
     *
     * @throws Obfuscated2Exception on wrong length, unknown tag, or a tag that
     *                              contradicts the protocol byte at offset 56
     */
    public static function parseHeader(string $header): array
    {
        if (strlen($header) !== self::HEADER_SIZE) {
            throw new Obfuscated2Exception(
                'Obfuscated2Codec: header must be exactly '.self::HEADER_SIZE.' bytes, got '.strlen($header)
            );
        }

        $tag = substr($header, 0, 4);
        $protocol = array_search($tag, self::TAGS, true);
        if ($protocol === false) {
            throw new Obfuscated2Exception(
                'Obfuscated2Codec: invalid obfuscated2 magic — unknown tag 0x'.bin2hex($tag)
            );
        }

        $protocolByte = $header[56];
        if ($protocolByte !== self::PROTOCOL_BYTES[$protocol]) {
            throw new Obfuscated2Exception(
                'Obfuscated2Codec: tag 0x'.bin2hex($tag).' contradicts protocol byte 0x'.bin2hex($protocolByte)
            );
        }

        $random = substr($header, 8, 32);

        return [
            'dc_id' => ord($header[60]),
            'protocol' => $protocol,
            'decryptKey' => hash('sha256', $random, true),
            'encryptKey' => hash('sha256', strrev($random), true),
            'decryptIv' => substr($header, 40, 16),
            'encryptIv' => strrev(substr($header, 40, 16)),
        ];
    }
}
