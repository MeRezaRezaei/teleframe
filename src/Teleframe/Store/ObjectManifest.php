<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;
use RuntimeException;

/**
 * TStore object descriptor (manifest v2). One per stored object; posted
 * as the pretty-JSON metadata message (MetadataMessage) and persisted
 * as the tf_store_objects truth row.
 *
 * Shape:
 *   {version: 2, name, size, sha256, mode: raw|sealed, mime, salt?
 *    (hex, sealed only), created, chunks: [{n, size, sha256, wire_sha256?}]}
 *
 * chunk.sha256 is the PLAINTEXT content address (dedup + verify); sealed
 * chunks additionally carry wire_sha256 (ciphertext hash) because the
 * sealed document must be named by its ciphertext, never by plaintext
 * (naming a sealed doc by its plaintext hash would leak presence).
 * raw chunks omit wire_sha256 — the doc is named by plaintext hash.
 */
final class ObjectManifest
{
    public const VERSION = 2;

    public const MODE_RAW = 'raw';

    public const MODE_SEALED = 'sealed';

    /** @var list<array{n: int, size: int, sha256: string, wire_sha256?: string}> */
    private array $chunks;

    private function __construct(
        private readonly string $name,
        private readonly int $size,
        private readonly string $sha256,
        private readonly string $mode,
        private readonly string $mime,
        private readonly ?string $saltHex,
        private readonly string $created,
        array $chunks,
    ) {
        $this->chunks = $chunks;
    }

    /**
     * @param  list<array{n: int, size: int, sha256: string, wire_sha256?: string}>  $chunks
     */
    public static function new(
        string $name,
        int $size,
        string $sha256,
        string $mode,
        string $mime,
        ?string $saltHex,
        array $chunks,
    ): self {
        if ($name === '') {
            throw new InvalidArgumentException('object name must be non-empty');
        }
        if (! in_array($mode, [self::MODE_RAW, self::MODE_SEALED], true)) {
            throw new InvalidArgumentException("mode must be raw|sealed, got {$mode}");
        }
        if ($mode === self::MODE_SEALED && ($saltHex === null || $saltHex === '')) {
            throw new InvalidArgumentException('sealed objects require a salt');
        }
        if ($mode === self::MODE_RAW && $saltHex !== null) {
            throw new InvalidArgumentException('raw objects carry no salt');
        }
        self::assertHex64($sha256, 'sha256');

        return new self($name, $size, $sha256, $mode, $mime, $saltHex, gmdate('c'), $chunks);
    }

    /**
     * Parse a decoded JSON payload (as carried by the metadata message
     * or the truth row). Accepts v2 only.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $version = $data['version'] ?? null;
        if ($version !== self::VERSION) {
            throw new RuntimeException('unsupported manifest version');
        }

        $name = $data['name'] ?? null;
        $size = $data['size'] ?? null;
        $sha256 = $data['sha256'] ?? null;
        $mode = $data['mode'] ?? null;
        $mime = $data['mime'] ?? null;
        $salt = $data['salt'] ?? null;
        $created = $data['created'] ?? null;
        $chunks = $data['chunks'] ?? null;

        if (! is_string($name) || $name === '') {
            throw new RuntimeException('manifest name requires a non-empty string');
        }
        if (! is_int($size) || $size < 0) {
            throw new RuntimeException('manifest size requires an int >= 0');
        }
        if (! is_string($sha256) || ! self::isHex64($sha256)) {
            throw new RuntimeException('manifest sha256 requires hex64');
        }
        if (! is_string($mode) || ! in_array($mode, [self::MODE_RAW, self::MODE_SEALED], true)) {
            throw new RuntimeException('manifest mode requires raw|sealed');
        }
        if (! is_string($mime)) {
            throw new RuntimeException('manifest mime requires a string');
        }
        if (! is_string($created)) {
            throw new RuntimeException('manifest created requires a string');
        }
        if (! is_array($chunks)) {
            throw new RuntimeException('manifest chunks requires a list');
        }

        $parsed = [];
        foreach ($chunks as $chunk) {
            if (! is_array($chunk) || ! is_int($chunk['n'] ?? null) || ! is_int($chunk['size'] ?? null)) {
                throw new RuntimeException('manifest chunk requires {n, size}');
            }
            $hash = $chunk['sha256'] ?? null;
            if (! is_string($hash) || ! self::isHex64($hash)) {
                throw new RuntimeException('manifest chunk sha256 requires hex64');
            }
            $wire = $chunk['wire_sha256'] ?? null;
            if ($wire !== null && (! is_string($wire) || ! self::isHex64($wire))) {
                throw new RuntimeException('manifest chunk wire_sha256 requires hex64');
            }
            $parsed[] = $wire === null
                ? ['n' => $chunk['n'], 'size' => $chunk['size'], 'sha256' => $hash]
                : ['n' => $chunk['n'], 'size' => $chunk['size'], 'sha256' => $hash, 'wire_sha256' => $wire];
        }

        if ($mode === self::MODE_SEALED && (! is_string($salt) || $salt === '')) {
            throw new RuntimeException('sealed manifest requires a salt');
        }
        if ($mode === self::MODE_RAW && $salt !== null) {
            throw new RuntimeException('raw manifest carries no salt');
        }

        return new self($name, $size, $sha256, $mode, $mime, is_string($salt) ? $salt : null, $created, $parsed);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function sha256(): string
    {
        return $this->sha256;
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public function mime(): string
    {
        return $this->mime;
    }

    public function saltHex(): ?string
    {
        return $this->saltHex;
    }

    public function created(): string
    {
        return $this->created;
    }

    /**
     * @return list<array{n: int, size: int, sha256: string, wire_sha256?: string}>
     */
    public function chunks(): array
    {
        return $this->chunks;
    }

    public function chunkCount(): int
    {
        return count($this->chunks);
    }

    /**
     * The document name for chunk $n on the wire: sealed chunks are
     * addressed by their ciphertext hash (wire_sha256), raw chunks by
     * their plaintext hash.
     */
    public function chunkDocName(int $n): string
    {
        foreach ($this->chunks as $chunk) {
            if ($chunk['n'] === $n) {
                return isset($chunk['wire_sha256']) ? $chunk['wire_sha256'] : $chunk['sha256'];
            }
        }

        throw new RuntimeException("no chunk {$n} in manifest");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'version' => self::VERSION,
            'name' => $this->name,
            'size' => $this->size,
            'sha256' => $this->sha256,
            'mode' => $this->mode,
            'mime' => $this->mime,
            'created' => $this->created,
            'chunks' => $this->chunks,
        ];

        if ($this->saltHex !== null) {
            $data['salt'] = $this->saltHex;
        }

        return $data;
    }

    private static function assertHex64(string $value, string $field): void
    {
        if (! self::isHex64($value)) {
            throw new InvalidArgumentException("{$field} must be exactly 64 lowercase hex chars");
        }
    }

    private static function isHex64(string $value): bool
    {
        return strlen($value) === 64 && ctype_xdigit($value) && strtolower($value) === $value;
    }
}
