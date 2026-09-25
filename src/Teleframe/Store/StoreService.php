<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;
use LogicException;
use MeRezaRezaei\Teleframe\Backup\VaultCrypto;
use MeRezaRezaei\Teleframe\Store\Cache\HotCacheContract;
use MeRezaRezaei\Teleframe\Store\Index\StoreIndexContract;
use MeRezaRezaei\Teleframe\Store\Queue\UploadJob;
use MeRezaRezaei\Teleframe\Store\Queue\UploadQueueContract;
use RuntimeException;

/**
 * TStore orchestrator (plan W6, verbatim S2-S11): the account-scoped
 * fan-in that puts objects onto Telegram, fetches them back, and keeps
 * the tf_store_* truth tables + hot cache coherent. One instance = one
 * account; every port is injected, so the same class runs against a live
 * scope (Laravel wiring, W7), the standalone smoke, and offline tests
 * (fakes for every port).
 *
 * Memory discipline: put() streams a chunk through its 512 KiB parts
 * (never a full chunk in RAM; sealed chunks are sealed part-by-part and
 * the wire is regenerated deterministically for upload). get() buffers
 * chunk-at-a-time (the channel's fetch contract) and holds the whole
 * object only because the facade returns a string — the streaming read
 * face belongs to the facade wave.
 */
final class StoreService
{
    /** @var callable(string): TelegramStoreChannel */
    private $channelFactory;

    /** @var callable(): string */
    private $saltProvider;

    /** @var callable(string, string): string passphrase + saltHex => 32-byte raw key */
    private $keyDeriver;

    /** @var callable(): int */
    private $now;

    /** @var callable(): list<array{id: int, access_hash: int, title: string}>|null */
    private $dialogLister;

    /**
     * @param  callable(string): TelegramStoreChannel  $channelFactory  bucket => channel
     * @param  callable(string): string|null  $saltProvider  raw 16-byte salt (default random_bytes)
     * @param  callable(string, string): string|null  $keyDeriver  passphrase + saltHex => 32-byte key (default VaultCrypto Argon2id)
     * @param  callable(): int|null  $now  unix clock (default time)
     * @param  callable(): list<array{id: int, access_hash: int, title: string}>|null  $dialogLister  all dialogs (syncRegistry; W7 wires the real getDialogs walk)
     */
    public function __construct(
        private readonly int $accountId,
        callable $channelFactory,
        private readonly StoreIndexContract $index,
        private readonly HotCacheContract $cache,
        private readonly UploadQueueContract $queue,
        private readonly bool $allowCachedPlaintext = false,
        private readonly bool $premium = false,
        ?callable $saltProvider = null,
        ?callable $keyDeriver = null,
        ?callable $now = null,
        ?callable $dialogLister = null,
    ) {
        $this->channelFactory = $channelFactory;
        $this->saltProvider = $saltProvider ?? static fn (): string => random_bytes(16);
        $this->keyDeriver = $keyDeriver ?? static fn (string $passphrase, string $saltHex): string => VaultCrypto::deriveKey(
            $passphrase,
            hex2bin($saltHex),
        );
        $this->now = $now ?? static fn (): int => time();
        $this->dialogLister = $dialogLister;
    }

    /**
     * Store an object. $source is a local path, raw bytes, or a seekable
     * stream. Sealed mode requires a passphrase (per-object salt, key via
     * the injected deriver — Argon2id by default).
     *
     * $queued hands the upload to the queue when it is async (RabbitMQ);
     * the sync driver runs the upload inline regardless. A queued put
     * requires a re-readable source: paths pass through, bytes/streams are
     * materialized to a temp file the worker owns (unlinked after use).
     *
     * Returns ['queued' => true, 'job' => jobId] when dispatched, or
     * ['queued' => false, 'object' => row, 'manifest' => manifestArray]
     * when uploaded inline.
     *
     * @param  resource|string  $source
     * @return array{queued: bool, job?: string, object?: array<string, mixed>, manifest?: array<string, mixed>}
     */
    public function put(
        string $bucket,
        string $name,
        $source,
        string $mode = ObjectManifest::MODE_RAW,
        ?string $passphrase = null,
        string $mime = 'application/octet-stream',
        bool $queued = false,
    ): array {
        if ($name === '') {
            throw new InvalidArgumentException('object name must be non-empty');
        }
        if (! in_array($mode, [ObjectManifest::MODE_RAW, ObjectManifest::MODE_SEALED], true)) {
            throw new InvalidArgumentException("mode must be raw|sealed, got {$mode}");
        }
        if ($mode === ObjectManifest::MODE_SEALED && ($passphrase === null || $passphrase === '')) {
            throw new InvalidArgumentException('sealed objects require a passphrase');
        }

        [$handle, $size] = $this->resolveSource($source);
        $closeHandle = ! is_resource($source); // caller-owned streams stay open

        try {
            if ($queued && $this->queue->isAsync()) {
                $job = $this->buildJob($bucket, $name, $mode, $passphrase, $source, $size);

                try {
                    $jobId = $this->queue->enqueue($job->toArray());
                } catch (\Throwable $e) {
                    // The worker never receives this job: drop the temp file
                    // the source was materialized into (never a caller-supplied
                    // path), then rethrow — cleanup never swallows.
                    $this->discardJobSource($job, $source);
                    throw $e;
                }

                return ['queued' => true, 'job' => $jobId];
            }

            $result = $this->uploadInline($bucket, $name, $mode, $passphrase, $mime, $size, $handle);

            return ['queued' => false, 'object' => $result['object'], 'manifest' => $result['manifest']];
        } finally {
            if ($closeHandle) {
                fclose($handle);
            }
        }
    }

    /**
     * Replay one queued upload job (worker path; the temp file the job
     * points at is unlinked after a successful upload).
     *
     * @return array<string, mixed>
     */
    public function putFromJob(array $payload): array
    {
        $job = UploadJob::fromArray($payload);
        if (! is_file($job->sourcePath)) {
            throw new RuntimeException('upload job source is not a readable file: '.$job->sourcePath);
        }

        $handle = fopen($job->sourcePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('cannot open upload job source: '.$job->sourcePath);
        }
        try {
            $result = $this->uploadInline(
                $job->bucket,
                $job->name,
                $job->mode,
                $job->passphrase,
                'application/octet-stream',
                $job->size,
                $handle,
            );
        } finally {
            fclose($handle);
            @unlink($job->sourcePath);
        }

        return $result['object'];
    }

    /**
     * Fetch an object back as bytes. Raw mode verifies each chunk against
     * the manifest's plaintext sha256; sealed mode verifies the wire
     * (ciphertext) sha256, decrypts part-by-part, and verifies the
     * plaintext sha256 too. Cached plaintext chunks are served when the
     * object is raw, or when allowCachedPlaintext is on, or when a
     * passphrase is supplied (sealed). Cache misses fall through to the
     * channel, verify, and populate.
     *
     * @throws RuntimeException when the object is missing or any verification fails
     */
    public function get(string $bucket, string $name, ?string $passphrase = null): string
    {
        $manifest = $this->manifestFor($bucket, $name);
        $key = $this->keyFor($manifest, $passphrase);

        $plain = '';
        foreach ($manifest->chunks() as $chunk) {
            $plain .= $this->fetchChunkPlain($bucket, $manifest, $chunk, $key);
        }

        return $plain;
    }

    public function exists(string $bucket, string $name): bool
    {
        return $this->index->findObject($this->accountId, $bucket, $name) !== null;
    }

    /** Registered buckets for this account (registry truth rows). */
    public function buckets(): array
    {
        return $this->index->listBuckets($this->accountId);
    }

    /** Objects in one bucket (truth rows, newest first). */
    public function objects(string $bucket): array
    {
        return $this->index->listObjects($this->accountId, $bucket);
    }

    /** Object size in bytes, or null when the object is unknown. */
    public function size(string $bucket, string $name): ?int
    {
        $row = $this->index->findObject($this->accountId, $bucket, $name);
        if ($row === null) {
            return null;
        }

        return (int) ($row['size'] ?? 0);
    }

    /**
     * Delete an object from Telegram and the truth tables: removes every
     * chunk document + the TFSTORE1 metadata message, drops the index row
     * and all cached chunks. Idempotent (missing messages delete nothing).
     */
    public function delete(string $bucket, string $name): void
    {
        $row = $this->index->findObject($this->accountId, $bucket, $name);
        if ($row === null) {
            return;
        }
        $manifest = ObjectManifest::fromArray($row['metadata']);
        $channel = ($this->channelFactory)($bucket);

        $ids = [];
        $ids = array_merge($ids, $this->messageIdsFor($channel, MetadataMessage::MARKER.' '.$name));
        foreach ($manifest->chunks() as $chunk) {
            $ids = array_merge($ids, $this->messageIdsFor($channel, $manifest->chunkDocName($chunk['n'])));
        }
        $channel->deleteMessages(array_values(array_unique($ids)));

        $this->cache->forget($bucket, $manifest->sha256());
        $this->index->deleteObject($this->accountId, $bucket, $name);
    }

    /**
     * Walk ALL dialogs (injected lister, W7 wires the scope's getDialogs
     * full-cursor pagination), classify titles into store/data/backup
     * buckets, upsert the tf_store_buckets truth rows, and ensure each
     * store-kind bucket carries its TFREGISTRY1 message.
     *
     * @param  list<string>  $configuredBuckets  bucket names this install manages
     * @return array{walked: int, upserted: int}
     */
    public function syncRegistry(array $configuredBuckets): array
    {
        if ($this->dialogLister === null) {
            throw new LogicException('syncRegistry requires a dialog lister (wire the scope getDialogs walk in W7)');
        }

        $dialogs = ($this->dialogLister)();
        $walked = count($dialogs);
        $upserted = 0;
        $seen = [];

        foreach ($dialogs as $dialog) {
            $title = (string) $dialog['title'];
            $classified = ChannelRegistry::classifyTitle($title);
            if ($classified === null) {
                continue;
            }
            $seen[$classified['bucket']] = true;
            $this->upsertBucketRow($classified['bucket'], $classified['kind'], (int) $dialog['id'], (int) $dialog['access_hash']);
            $upserted++;
            if ($classified['kind'] === ChannelRegistry::KIND_STORE) {
                ($this->channelFactory)($classified['bucket'])->ensureRegistry();
            }
        }

        foreach ($configuredBuckets as $bucket) {
            if (isset($seen[$bucket])) {
                continue;
            }
            $channel = ($this->channelFactory)($bucket);
            $peer = $channel->inputPeer();
            $this->upsertBucketRow($bucket, ChannelRegistry::KIND_STORE, (int) $peer['channel_id'], (int) $peer['access_hash']);
            $channel->ensureRegistry();
            $upserted++;
        }

        return ['walked' => $walked, 'upserted' => $upserted];
    }

    /**
     * Walk one DATA channel's full history and index every document into
     * tf_store_media (S3): Telegram-native doc identity + sizes/mime, with
     * the content hash left lazy. Returns the number of media rows
     * upserted.
     */
    public function indexDataChannel(string $dataBucket): int
    {
        $channel = ($this->channelFactory)($dataBucket);
        $channel->inputPeer();

        $count = 0;
        foreach ($channel->listAllRows() as $row) {
            $document = $row['media']['document'] ?? null;
            if (! is_array($document) || ($document['_'] ?? '') !== 'document') {
                continue;
            }
            $msgId = (int) ($row['id'] ?? 0);
            if ($msgId <= 0) {
                continue;
            }
            $this->index->upsertMedia($this->accountId, $dataBucket, $msgId, [
                'media_type' => 'document',
                'doc_id' => (int) ($document['id'] ?? 0),
                'access_hash' => (int) ($document['access_hash'] ?? 0),
                'file_reference' => (string) ($document['file_reference'] ?? ''),
                'size' => (int) ($document['size'] ?? 0),
                'mime' => (string) ($document['mime_type'] ?? 'application/octet-stream'),
                'content_sha256' => null,
                'indexed_at_unix' => ($this->now)(),
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * S11 handler helper: index ONE live update's media into tf_store_media
     * (the TFSTORE1/registry slices reuse this): when the update carries a
     * message with a document and the message's peer is one of this account's
     * indexed DATA channels, upsert the media row with Telegram-native
     * identity + sizes (content hash stays lazy). No-op for updates that are
     * not document messages or whose peer is not a declared data channel.
     *
     * @param  array<string, mixed>  $update  raw TL update array (bus shape)
     * @return array{indexed: bool, bucket?: string, msg_id?: int, reason: string}
     */
    public function archiveMessageMedia(array $update): array
    {
        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return ['indexed' => false, 'reason' => 'no message in update'];
        }

        $document = $message['media']['document'] ?? null;
        if (! is_array($document) || ($document['_'] ?? '') !== 'document') {
            return ['indexed' => false, 'reason' => 'message carries no document media'];
        }

        $peer = $message['peer_id'] ?? $message['to_id'] ?? null;
        $channelId = is_array($peer) ? (int) ($peer['channel_id'] ?? 0) : 0;
        if ($channelId <= 0) {
            return ['indexed' => false, 'reason' => 'message has no channel peer'];
        }

        $bucket = $this->dataBucketForChannel($channelId);
        if ($bucket === null) {
            return ['indexed' => false, 'reason' => "channel {$channelId} is not a declared data channel"];
        }

        $msgId = (int) ($message['id'] ?? 0);
        if ($msgId <= 0) {
            return ['indexed' => false, 'reason' => 'message has no id'];
        }

        $this->index->upsertMedia($this->accountId, $bucket, $msgId, [
            'media_type' => 'document',
            'doc_id' => (int) ($document['id'] ?? 0),
            'access_hash' => (int) ($document['access_hash'] ?? 0),
            'file_reference' => (string) ($document['file_reference'] ?? ''),
            'size' => (int) ($document['size'] ?? 0),
            'mime' => (string) ($document['mime_type'] ?? 'application/octet-stream'),
            'content_sha256' => null,
            'indexed_at_unix' => ($this->now)(),
        ]);

        return ['indexed' => true, 'bucket' => $bucket, 'msg_id' => $msgId, 'reason' => 'media indexed'];
    }

    /** Find the first data-kind bucket whose truth-row channel_id matches. */
    private function dataBucketForChannel(int $channelId): ?string
    {
        foreach ($this->index->listBuckets($this->accountId, ChannelRegistry::KIND_DATA) as $row) {
            if ((int) ($row['channel_id'] ?? 0) === $channelId) {
                return (string) $row['bucket'];
            }
        }

        return null;
    }

    /**
     * Re-download every chunk and verify the manifest invariants: raw
     * chunks must match plaintext sha256; sealed chunks must match both
     * wire and plaintext sha256.
     *
     * @return array{ok: bool, chunks: int, errors: list<string>}
     */
    public function verify(string $bucket, string $name, ?string $passphrase = null): array
    {
        $manifest = $this->manifestFor($bucket, $name);
        $key = $this->keyFor($manifest, $passphrase);
        $errors = [];

        foreach ($manifest->chunks() as $chunk) {
            try {
                $this->fetchChunkPlain($bucket, $manifest, $chunk, $key);
            } catch (RuntimeException $e) {
                $errors[] = 'chunk '.$chunk['n'].': '.$e->getMessage();
            }
        }

        return ['ok' => $errors === [], 'chunks' => $manifest->chunkCount(), 'errors' => $errors];
    }

    /** Evict cold chunks from the hot cache. Returns the evicted count. */
    public function prune(): int
    {
        return $this->cache->evict();
    }

    // ── internals ──────────────────────────────────────────────────────

    /**
     * @param  resource|string  $source
     * @return array{0: resource, 1: int} seekable handle + byte size
     */
    private function resolveSource($source): array
    {
        if (is_resource($source)) {
            $stat = fstat($source);
            if ($stat === false) {
                throw new InvalidArgumentException('cannot stat source stream');
            }

            return [$source, (int) $stat['size']];
        }

        if (! is_string($source)) {
            throw new InvalidArgumentException('source must be a path, bytes, or a stream');
        }

        if (is_file($source)) {
            $handle = fopen($source, 'rb');
            if ($handle === false) {
                throw new RuntimeException('cannot open source path: '.$source);
            }

            return [$handle, filesize($source)];
        }

        $handle = fopen('php://temp', 'w+b');
        fwrite($handle, $source);
        rewind($handle);

        return [$handle, strlen($source)];
    }

    private function buildJob(string $bucket, string $name, string $mode, ?string $passphrase, $source, int $size): UploadJob
    {
        if (is_string($source) && is_file($source)) {
            return new UploadJob($this->accountId, $bucket, $name, $mode, $source, $size, passphrase: $passphrase);
        }

        return new UploadJob($this->accountId, $bucket, $name, $mode, $this->materializeSource($source), $size, passphrase: $passphrase);
    }

    /**
     * A job the worker will never run (enqueue failed) must not leak its
     * temp file. Caller-supplied source paths pass through untouched — only
     * the files this service materialized for bytes/stream sources are
     * unlinked.
     *
     * @param  resource|string  $source
     */
    private function discardJobSource(UploadJob $job, $source): void
    {
        if (is_string($source) && is_file($source)) {
            return;
        }

        @unlink($job->sourcePath);
    }

    /**
     * Materialize a bytes/stream source to a temp file the queue worker
     * owns (unlinked after use). Never leaves a half-written file behind:
     * any creation/copy/write failure cleans the temp file up and throws.
     *
     * @param  resource|string  $source
     */
    private function materializeSource($source): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tfstore-');
        if ($path === false) {
            throw new RuntimeException('cannot create upload job temp file');
        }

        $handle = @fopen($path, 'w+b');
        if ($handle === false) {
            @unlink($path);
            throw new RuntimeException('cannot open upload job temp file: '.$path);
        }

        try {
            if (is_resource($source)) {
                $copied = stream_copy_to_stream($source, $handle);
                if ($copied === false) {
                    throw new RuntimeException('cannot copy upload job source to temp file: '.$path);
                }
            } else {
                $bytes = (string) $source;
                if (fwrite($handle, $bytes) !== strlen($bytes)) {
                    throw new RuntimeException('cannot write upload job temp file: '.$path);
                }
            }
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($path);

            throw $e;
        }
        fclose($handle);

        return $path;
    }

    /**
     * Inline upload of a seekable source. Returns the object row + the
     * manifest array. Assumes the handle is positioned at the start.
     *
     * @param  resource  $handle
     * @return array{object: array<string, mixed>, manifest: array<string, mixed>}
     */
    private function uploadInline(string $bucket, string $name, string $mode, ?string $passphrase, string $mime, int $size, $handle): array
    {
        $channel = ($this->channelFactory)($bucket);
        $peer = $channel->inputPeer();
        $this->upsertBucketRow($bucket, ChannelRegistry::KIND_STORE, (int) $peer['channel_id'], (int) $peer['access_hash']);
        $channel->ensureRegistry();

        $saltHex = null;
        $key = null;
        if ($mode === ObjectManifest::MODE_SEALED) {
            $saltHex = bin2hex(($this->saltProvider)());
            $key = ($this->keyDeriver)($passphrase, $saltHex);
        }

        $chunks = [];
        $wholeCtx = hash_init('sha256');
        foreach (ChunkPlanner::planChunks($size, $this->premium) as $chunk) {
            $chunkRow = $this->uploadOneChunk($channel, $handle, $chunk, $mode, $key, $wholeCtx);
            $chunks[] = $chunkRow;
        }

        $manifest = ObjectManifest::new(
            $name,
            $size,
            hash_final($wholeCtx),
            $mode,
            $mime,
            $saltHex,
            $chunks,
        );
        $channel->putMessage(MetadataMessage::render($manifest));

        $now = ($this->now)();
        $object = [
            'mode' => $mode,
            'size' => $size,
            'chunks' => $chunks,
            'metadata' => $manifest->toArray(),
            'created_at_unix' => $now,
            'updated_at_unix' => $now,
        ];
        $this->index->upsertObject($this->accountId, $bucket, $name, $object);

        return ['object' => $object, 'manifest' => $manifest->toArray()];
    }

    /**
     * Upload one planned chunk. Raw: hash pass (plaintext sha256, doc
     * named by it), then raw part upload. Sealed: build the wire ONCE
     * (header + sealed parts) on a spool stream, hash that exact wire for
     * the doc name, and upload from the spool. A re-seal cannot work:
     * the secretstream header is random per init_push, so a second seal
     * would not reproduce the hashed wire.
     *
     * @param  resource  $handle
     * @param  array{n: int, offset: int, size: int}  $chunk
     * @param  mixed  $wholeCtx  \HashContext for the whole-object plaintext hash
     * @return array{n: int, size: int, sha256: string, wire_sha256?: string}
     */
    private function uploadOneChunk(TelegramStoreChannel $channel, $handle, array $chunk, string $mode, ?string $key, $wholeCtx): array
    {
        if ($mode === ObjectManifest::MODE_RAW) {
            $sha = $this->rawChunkSha($handle, $chunk, $wholeCtx);
            $channel->putChunk($sha, $chunk['size'], $handle, $chunk['offset']);

            return ['n' => $chunk['n'], 'size' => $chunk['size'], 'sha256' => $sha];
        }

        [$wire, $wireSha, $plainSha] = $this->sealChunk($handle, $chunk, $key, $wholeCtx);
        $wireSize = (int) (fstat($wire)['size'] ?? 0);
        $channel->putChunk($wireSha, $wireSize, $wire);
        unset($wire);

        return ['n' => $chunk['n'], 'size' => $chunk['size'], 'sha256' => $plainSha, 'wire_sha256' => $wireSha];
    }

    /**
     * Raw chunk hash pass: stream the chunk parts into the chunk sha256
     * AND the whole-object context (no crypto, disk/I-O only).
     *
     * @param  resource  $handle
     * @param  array{n: int, offset: int, size: int}  $chunk
     * @param  mixed  $wholeCtx
     */
    private function rawChunkSha($handle, array $chunk, $wholeCtx): string
    {
        $ctx = hash_init('sha256');
        $matrix = ['n' => 0, 'offset' => $chunk['offset'], 'size' => $chunk['size']];
        foreach (ChunkPlanner::planParts($chunk['size']) as $part) {
            $plain = ChunkPlanner::readPart($handle, $matrix, $part);
            hash_update($ctx, $plain);
            hash_update($wholeCtx, $plain);
        }

        return hash_final($ctx);
    }

    /**
     * Seal one chunk into a spool stream in a single pass: header(24) ||
     * push(part0) || ... || push(last, FINAL). The caller uploads the spool
     * verbatim, so the ciphertext hash describes the uploaded bytes exactly.
     * Plaintext flows into the chunk ctx + the whole-object ctx.
     *
     * Returns [spoolStream, wireSha256, plainSha256]. The stream is
     * rewound and positioned for upload.
     *
     * @param  resource  $handle
     * @param  array{n: int, offset: int, size: int}  $chunk
     * @param  mixed  $wholeCtx
     * @return array{0: resource, 1: string, 2: string}
     */
    private function sealChunk($handle, array $chunk, string $key, $wholeCtx): array
    {
        $sealer = new StreamSealer;
        $spool = fopen('php://temp', 'w+b');
        if ($spool === false) {
            throw new RuntimeException('cannot open sealed wire spool');
        }

        $header = $sealer->startSeal($key);
        fwrite($spool, $header);

        $wireCtx = hash_init('sha256');
        $plainCtx = hash_init('sha256');
        hash_update($wireCtx, $header);

        $matrix = ['n' => 0, 'offset' => $chunk['offset'], 'size' => $chunk['size']];
        $parts = ChunkPlanner::planParts($chunk['size']);
        $lastIndex = count($parts) - 1;

        foreach ($parts as $index => $part) {
            $plain = ChunkPlanner::readPart($handle, $matrix, $part);
            hash_update($plainCtx, $plain);
            hash_update($wholeCtx, $plain);
            $wire = $sealer->push($key, $plain, $index === $lastIndex);
            hash_update($wireCtx, $wire);
            fwrite($spool, $wire);
        }
        rewind($spool);

        return [$spool, hash_final($wireCtx), hash_final($plainCtx)];
    }

    /**
     * Resolve a chunk to its plaintext: hot cache, else channel fetch +
     * (for sealed) verify wire sha, decrypt, verify plaintext sha. Cache
     * hits are always verified against the manifest before use.
     *
     * @param  array{n: int, size: int, sha256: string, wire_sha256?: string}  $chunk
     * @return string the chunk's plaintext bytes
     */
    private function fetchChunkPlain(string $bucket, ObjectManifest $manifest, array $chunk, ?string $key): string
    {
        $sha = $manifest->sha256();
        $cached = $this->cache->get($bucket, $sha, $chunk['n']);

        $sealed = $manifest->mode() === ObjectManifest::MODE_SEALED;
        $serveCache = $cached !== false
            && (! $sealed || $this->allowCachedPlaintext || $key !== null);
        if ($serveCache && hash('sha256', $cached) === $chunk['sha256']) {
            return $cached;
        }

        $channel = ($this->channelFactory)($bucket);
        $docName = $manifest->chunkDocName($chunk['n']);
        $entries = $channel->findMessagesByName($docName, 1);
        if ($entries === []) {
            throw new RuntimeException("chunk document not found: {$docName}");
        }
        $wire = (string) ($entries[0]['fetch'] ?? '')();

        if (! $sealed) {
            if (hash('sha256', $wire) !== $chunk['sha256']) {
                throw new RuntimeException("chunk {$chunk['n']} sha256 mismatch");
            }
            $this->cache->put($bucket, $sha, $chunk['n'], $wire);

            return $wire;
        }

        if ($key === null) {
            throw new RuntimeException('sealed object requires a passphrase');
        }
        if (hash('sha256', $wire) !== ($chunk['wire_sha256'] ?? '')) {
            throw new RuntimeException("sealed chunk {$chunk['n']} wire sha256 mismatch");
        }

        $plain = $this->unsealChunk($key, $wire, $chunk['size']);
        if (hash('sha256', $plain) !== $chunk['sha256']) {
            throw new RuntimeException("sealed chunk {$chunk['n']} plaintext sha256 mismatch");
        }
        $this->cache->put($bucket, $sha, $chunk['n'], $plain);

        return $plain;
    }

    /**
     * Unseal one chunk's wire: slice it back at the exact part boundaries
     * (24 B header || push(part0) || push(part1) ... || push(last, FINAL),
     * each push = plaintext + ABYTES) and pull part-by-part.
     */
    private function unsealChunk(string $key, string $wire, int $chunkSize): string
    {
        $sealer = new StreamSealer;
        $headerBytes = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
        $abytes = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;

        $parts = ChunkPlanner::planParts($chunkSize);
        $lastIndex = count($parts) - 1;
        $offset = $headerBytes;
        $plain = '';

        foreach ($parts as $index => $part) {
            $sliceLen = $part['size'] + $abytes;
            $slice = $index === 0
                ? substr($wire, 0, $headerBytes + $sliceLen)
                : substr($wire, $offset, $sliceLen);
            $plain .= $sealer->pull($key, $slice, $index === $lastIndex);
            $offset += $sliceLen;
        }

        if (! $sealer->pulled()) {
            throw new RuntimeException('sealed chunk stream was not finalized');
        }

        return $plain;
    }

    /**
     * The object's manifest: truth table first, channel TFSTORE1 message
     * fallback (fresh-login rediscovery; the row is re-upserted).
     */
    private function manifestFor(string $bucket, string $name): ObjectManifest
    {
        $row = $this->index->findObject($this->accountId, $bucket, $name);
        if ($row !== null) {
            return ObjectManifest::fromArray($row['metadata']);
        }

        $channel = ($this->channelFactory)($bucket);
        $entries = $channel->findMessagesByName(MetadataMessage::MARKER.' '.$name, 1);
        if ($entries === []) {
            throw new RuntimeException("object not found: {$bucket}/{$name}");
        }
        $text = (string) ($entries[0]['fetch'] ?? '')();
        $manifest = MetadataMessage::parse($text);
        if ($manifest === null) {
            throw new RuntimeException("first candidate for {$bucket}/{$name} is not a TFSTORE1 message");
        }

        $this->index->upsertObject($this->accountId, $bucket, $name, [
            'mode' => $manifest->mode(),
            'size' => $manifest->size(),
            'chunks' => $manifest->chunks(),
            'metadata' => $manifest->toArray(),
            'created_at_unix' => ($this->now)(),
            'updated_at_unix' => ($this->now)(),
        ]);

        return $manifest;
    }

    private function keyFor(ObjectManifest $manifest, ?string $passphrase): ?string
    {
        if ($manifest->mode() === ObjectManifest::MODE_RAW) {
            return null;
        }
        if ($passphrase === null || $passphrase === '') {
            return null;
        }

        return ($this->keyDeriver)($passphrase, $manifest->saltHex() ?? '');
    }

    private function upsertBucketRow(string $bucket, string $kind, int $channelId, int $accessHash): void
    {
        $this->index->upsertBucket($this->accountId, $bucket, [
            'kind' => $kind,
            'channel_id' => $channelId,
            'access_hash' => $accessHash,
            'created_at_unix' => ($this->now)(),
        ]);
    }

    /** @return list<int> */
    private function messageIdsFor(TelegramStoreChannel $channel, string $prefix): array
    {
        $ids = [];
        foreach ($channel->findMessagesByName($prefix, 100) as $entry) {
            $id = (int) ($entry['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
