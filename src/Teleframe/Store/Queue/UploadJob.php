<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Queue;

use InvalidArgumentException;

/**
 * UploadJob (verbatim S9): the JSON payload a queue carries for one store
 * put. Carries everything the worker needs to replay the upload without
 * the caller's process: bucket + object name, mode (sealed|raw), the
 * local source (absolute path, pre-read tempfile) the worker pulls bytes
 * from, the chunk plan sha256s to verify against, and the metadata
 * message to post afterwards. Rendered/parsed as plain JSON — no regex
 * anywhere near this surface.
 */
final class UploadJob
{
    /**
     * @param  list<string>  $chunkShas  per-chunk sha256 (wire order) to verify against
     */
    public function __construct(
        public readonly int $accountId,
        public readonly string $bucket,
        public readonly string $name,
        public readonly string $mode, // sealed|raw
        public readonly string $sourcePath,
        public readonly int $size,
        public readonly array $chunkShas = [],
        public readonly ?string $passphrase = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'account_id' => $this->accountId,
            'bucket' => $this->bucket,
            'name' => $this->name,
            'mode' => $this->mode,
            'source_path' => $this->sourcePath,
            'size' => $this->size,
            'chunk_shas' => $this->chunkShas,
            'passphrase' => $this->passphrase,
        ];
    }

    public static function fromArray(array $payload): self
    {
        $accountId = $payload['account_id'] ?? null;
        $bucket = $payload['bucket'] ?? null;
        $name = $payload['name'] ?? null;
        $mode = $payload['mode'] ?? null;
        $sourcePath = $payload['source_path'] ?? null;
        $size = $payload['size'] ?? null;
        if (! is_int($accountId)
            || ! is_string($bucket)
            || ! is_string($name)
            || ! in_array($mode, ['sealed', 'raw'], true)
            || ! is_string($sourcePath)
            || ! is_int($size)
        ) {
            throw new InvalidArgumentException('upload job payload is missing required fields');
        }

        $chunkShas = $payload['chunk_shas'] ?? [];
        $chunkShas = is_array($chunkShas) ? array_values(array_map('strval', $chunkShas)) : [];

        return new self(
            $accountId,
            $bucket,
            $name,
            $mode,
            $sourcePath,
            $size,
            $chunkShas,
            isset($payload['passphrase']) && is_string($payload['passphrase']) ? $payload['passphrase'] : null,
        );
    }
}
