<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Core\MTProto\Transport;

use MeRezaRezaei\Teleframe\Core\MTProto\Transport\Obfuscated2Cipher;
use MeRezaRezaei\Teleframe\Core\MTProto\Transport\Obfuscated2Codec;
use MeRezaRezaei\Teleframe\Core\MTProto\Transport\Obfuscated2Exception;
use PHPUnit\Framework\TestCase;

/**
 * Pure obfuscated2 transport codec: header parse/validate per the contract in
 * Obfuscated2Codec, and the per-direction AES-256-CTR cipher with a monotonic
 * counter. Zero-regex, string functions only; no sockets, no network.
 */
final class Obfuscated2CodecTest extends TestCase
{
    private const NONCE = "\x01\x02\x03\x04\x05\x06\x07\x08\x09\x0A\x0B\x0C\x0D\x0E\x0F\x10"
        ."\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x20";

    private const IV = "\x21\x22\x23\x24\x25\x26\x27\x28\x29\x2A\x2B\x2C\x2D\x2E\x2F\x30";

    public function test_parse_header_returns_dc_id_and_key_material_per_protocol(): void
    {
        foreach ([
            ['intermediate', "\xEF\xEF\xEF\xEF", "\xEF"],
            ['abridged', "\xEE\xEE\xEE\xEE", "\xEE"],
            ['secure-intermediate', "\xDD\xDD\xDD\xDD", "\xDD"],
        ] as [$protocol, $tag, $protocolByte]) {
            $header = $this->syntheticHeader(5, $protocol);

            self::assertSame($tag, substr($header, 0, 4), "{$protocol} header tag");
            self::assertSame($protocolByte, $header[56], "{$protocol} protocol byte");

            $parsed = Obfuscated2Codec::parseHeader($header);

            self::assertSame(5, $parsed['dc_id'], "{$protocol} dc id");
            self::assertSame($protocol, $parsed['protocol'], "{$protocol} protocol name");
            self::assertSame(hash('sha256', $this->safeSubstr($header, 8, 32), true), $parsed['decryptKey']);
            self::assertSame(hash('sha256', strrev($this->safeSubstr($header, 8, 32)), true), $parsed['encryptKey']);
            self::assertSame($this->safeSubstr($header, 40, 16), $parsed['decryptIv']);
            self::assertSame(strrev($this->safeSubstr($header, 40, 16)), $parsed['encryptIv']);
        }
    }

    public function test_wrong_first_byte_is_rejected(): void
    {
        $header = $this->syntheticHeader(1, 'intermediate');
        $header[0] = "\x00";

        self::expectException(Obfuscated2Exception::class);

        Obfuscated2Codec::parseHeader($header);
    }

    public function test_tag_mismatch_with_protocol_byte_is_rejected(): void
    {
        // Intermediate tag (0xEFEFEFEF) but an abridged protocol byte (0xEE) — the
        // tag and the protocol byte at offset 56 must agree.
        $header = $this->syntheticHeader(2, 'intermediate');
        $header[56] = "\xEE";

        self::expectException(Obfuscated2Exception::class);

        Obfuscated2Codec::parseHeader($header);
    }

    public function test_too_short_header_is_rejected(): void
    {
        self::expectException(Obfuscated2Exception::class);
        self::expectExceptionMessage('64 bytes');

        Obfuscated2Codec::parseHeader(substr($this->syntheticHeader(3, 'abridged'), 0, 63));
    }

    public function test_cipher_roundtrip_reverse_direction_keys_recovers_original(): void
    {
        // The peer that derives its keys from the MIRROR header uses its
        // encrypt pair == our decrypt pair, so encrypting with fromClient=true
        // and then xcrypt()ing the result on the reversed-direction keys
        // (fromClient=false over the mirror header) must restore the payload.
        $header = $this->syntheticHeader(4, 'intermediate');
        $mirror = $this->syntheticHeader(4, 'intermediate', strrev(self::NONCE), strrev(self::IV));

        $cipher = Obfuscated2Cipher::fromHeader($header);
        $reverse = Obfuscated2Cipher::fromHeader($mirror);

        $payload = str_repeat("\xAB\xCD\xEF\x11\x22\x33\x44\x55", 10); // 80 bytes, 5 AES blocks

        $encrypted = $cipher->xcrypt($payload, true);
        self::assertNotSame($payload, $encrypted, 'obfuscation must change the payload');

        self::assertSame($payload, $reverse->xcrypt($encrypted, false));
    }

    public function test_cipher_keystream_is_monotonic_across_chunk_boundaries(): void
    {
        // Two xcrypt calls on one instance must continue the stream, not
        // restart it: a 96-byte (6-block) payload split in half and decrypted
        // in one shot by a fresh instance yields the original only if the
        // counter advanced between the calls.
        $header = $this->syntheticHeader(5, 'secure-intermediate');
        $cipher = Obfuscated2Cipher::fromHeader($header);
        $verifier = Obfuscated2Cipher::fromHeader($header);

        $payload = str_repeat("\x12\x34\x56\x78\x9A\xBC\xDE\xF0", 12); // 96 bytes
        $half = strlen($payload) >> 1;

        $wire = $cipher->xcrypt(substr($payload, 0, $half), true)
            .$cipher->xcrypt(substr($payload, $half), true);

        self::assertNotSame($payload, $wire);
        self::assertSame($payload, $verifier->xcrypt($wire, true), 'keystream must stay monotonic across calls');
    }

    /**
     * Builds a syntactically valid 64-byte obfuscated2 header per the codec
     * contract: tag + protocol byte agree, dc id in byte 60.
     */
    private function syntheticHeader(int $dcId, string $protocol, ?string $nonce = null, ?string $iv = null): string
    {
        $tag = match ($protocol) {
            'intermediate' => "\xEF\xEF\xEF\xEF",
            'abridged' => "\xEE\xEE\xEE\xEE",
            'secure-intermediate' => "\xDD\xDD\xDD\xDD",
            default => throw new \InvalidArgumentException("unknown protocol {$protocol}"),
        };
        $protocolByte = match ($protocol) {
            'intermediate' => "\xEF",
            'abridged' => "\xEE",
            'secure-intermediate' => "\xDD",
            default => throw new \InvalidArgumentException("unknown protocol {$protocol}"),
        };

        $header = $tag
            .str_repeat("\x00", 52)   // bytes 4..55
            .$protocolByte             // byte 56
            .str_repeat("\x00", 3)     // bytes 57..59
            .chr($dcId)                // byte 60
            .str_repeat("\x00", 3);    // bytes 61..63

        $header = substr_replace($header, $nonce ?? self::NONCE, 8, 32);
        $header = substr_replace($header, $iv ?? self::IV, 40, 16);

        return $header;
    }

    private function safeSubstr(string $bytes, int $offset, int $length): string
    {
        return substr($bytes, $offset, $length);
    }
}
