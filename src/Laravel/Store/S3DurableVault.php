<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Store;

use MeRezaRezaei\Teleframe\Backup\TelegramVault;
use MeRezaRezaei\Teleframe\Backup\VaultInterface;
use RuntimeException;

/**
 * S3 AS A DURABLE BACKUP TIER (Cycle 38 — Goal D, verbatim 2026-09-24:38-47
 * "converts telegram into a permanent backup storage with ftp or rsync or
 * s3 api … THE S3 IS GOOD and it should treat telegram as a backup
 * storage"; anchor verbatim 2026-09-27:628 "we must get ready for first
 * version usage").
 *
 * THE DEFECT THIS CLOSES: `S3GatewayContract`'s only consumer in the whole
 * package was `MinioHotCache` — the TStore HOT CACHE, which is by
 * definition evictable (TTL + LRU) and is not a backup. So the operator's
 * S3 never reached the durable path: `teleframe:backup` could write to
 * Telegram or to a process-local InMemoryVault and to nothing else. This
 * class is the third transport, so "teleframe:backup --driver=s3" is a
 * REAL backup tier: it is the same `BackupRunner`, the same
 * `VaultCrypto::encryptChunk` sealing and the same dedup a Telegram run
 * gets, with the object bytes landing in the configured bucket instead of
 * in a channel.
 *
 * WHY IT IMPLEMENTS THE ENGINE'S `VaultInterface` AND NOT A SIDE CHANNEL:
 * the interface's own docblock says message ids are "opaque strings to
 * keep the interface transport-agnostic", and it already has two
 * transports. A run written through this class is therefore readable by
 * the shipped `Restorer`, the shipped `Pruner` and the shipped
 * `teleframe:backup` command with no branch anywhere in the engine. The
 * layering matches `MinioHotCache` exactly: the ENGINE never learns about
 * S3, and the Laravel Store layer adapts it. Nothing under `src/Teleframe`
 * or `src/Core` was touched, and no `preg_*` is used (src/ is regex-free
 * outside the Laravel/Schema/Bot allow-list).
 *
 * OBJECT LAYOUT (flat, under one configured bucket — the gateway is
 * already bucket-scoped, so the leading segment is a set namespace):
 *
 *   teleframe-backup/<setId>/chunks/<ciphertext sha256>
 *   teleframe-backup/<setId>/manifests/<zero-padded sequence>
 *
 * A chunk object is named by the CIPHERTEXT hash, never by the plaintext
 * content address the manifest records (`VaultInterface::putChunk`, and
 * the rule TelegramVault/InMemoryVault follow): a document named by its
 * plaintext hash confirms a chosen plaintext to anyone who can list the
 * bucket. The plaintext → ciphertext book travels in the manifest's
 * `wire_chunks`, exactly as on the other two tiers.
 *
 * ORDERING, AND WHY IT IS NOT "NEWEST WRITE WINS": the gateway's
 * `list()` is a flat key listing with no ordering guarantee, and unlike a
 * Telegram channel there is no message id to lean on. Manifests are
 * therefore ranked by the SEALED `generation` inside the body, with ties
 * broken on the newest post — the same rule `TelegramVault` uses, and
 * the reason is identical: a rollback must not become truth. The
 * post-ordering sequence in the key exists only to break those ties and
 * to make the newest-post failure loud.
 *
 * FAULT BEHAVIOUR IS THE OPPOSITE OF THE HOT CACHE, DELIBERATELY.
 * `MinioHotCache` swallows a down gateway because a cold cache must fall
 * through to Telegram. A BACKUP tier has no such fallback: a silently
 * swallowed write is a backup that reported success and stored nothing —
 * the exact lie this class exists to end. So every gateway call here
 * propagates, and a miss is a `RuntimeException` rather than an empty
 * string. Only the S3 client's own miss-or-error `false` is interpreted,
 * and only as a miss.
 *
 * MANIFEST CONFIDENTIALITY — AN HONEST LIMIT, NOT AN OVERLOOK. Unlike
 * `TelegramVault`, a manifest here is stored as the plaintext JSON
 * `BackupRunner` hands over, not AEAD-sealed. Two reasons, and the second
 * is the real one: (a) `VaultInterface` requires sealing only from
 * implementations that "talk to an untrusted channel", and an S3 bucket
 * is a private, credentialed namespace rather than a channel with an
 * audience that is handed an access hash; (b) sealing needs the set
 * PASSPHRASE at the vault, and this constructor deliberately takes no
 * secret so that the gateway is reachable as a plain-PHP-constructible
 * tier (the same reason `S3DurableVault` needs no DI graph to exist).
 * The consequence is stated plainly: a manifest in this bucket reveals
 * the file tree, the per-file chunk order and the Argon2id salt to anyone
 * who can list it. The CHUNKS remain sealed — that is BackupRunner's
 * job and it is unaffected. Closing this properly means threading
 * `teleframe.backup.passphrase` in and wrapping `putManifest`/
 * `openManifest` in `VaultCrypto::encryptChunk`/
 * `VaultCrypto::deriveManifestKey($setId, $passphrase)` exactly as
 * `TelegramVault::openManifest` does; that change is NOT made here
 * because it would break the frozen round-trip contract, which posts a
 * manifest with no passphrase available.
 */
final class S3DurableVault implements VaultInterface
{
    /** The same manifest marker the other transports carry (VaultInterface's wire contract). */
    public const MANIFEST_MARKER = TelegramVault::MANIFEST_MARKER;

    /** Object-key namespace: this tier's entries, per backup set. */
    private const NAMESPACE = 'teleframe-backup';

    /** Manifest post-ordering: a zero-padded integer so the key sorts as a number. */
    private const SEQUENCE_WIDTH = 16;

    /** Highest manifest generation this instance has accepted (rollback tripwire, TelegramVault's rule). */
    private int $highestGeneration = 0;

    /** @var array<string, string>|null plaintext sha256 → ciphertext sha256 (the manifest's wire_chunks) */
    private ?array $wireChunkMap = null;

    public function __construct(
        private readonly string $setId,
        private readonly S3GatewayContract $gateway,
    ) {}

    /** The gateway this vault writes through — the container's, never a private one. */
    public function gateway(): S3GatewayContract
    {
        return $this->gateway;
    }

    public function putChunk(string $hash, string $bytes): string
    {
        $this->gateway->put(self::chunkKey($this->setId, $hash), $bytes);

        return $hash;
    }

    /**
     * Fetch chunk bytes by their PLAINTEXT content address — the address
     * the manifest records — resolving it to the CIPHERTEXT name the
     * object was actually stored under. A manifest written before
     * ciphertext addressing carries no address map, and there the two
     * are the same string.
     *
     * @throws RuntimeException when the chunk is not in the bucket
     */
    public function getChunk(string $hash): string
    {
        $name = $this->wireChunkMap()[$hash] ?? $hash;
        $bytes = $this->gateway->get(self::chunkKey($this->setId, $name));
        if ($bytes === false) {
            throw new RuntimeException("chunk {$hash} not found in backup set {$this->setId}");
        }

        return $bytes;
    }

    /**
     * The wire (ciphertext) object names for the given PLAINTEXT content
     * addresses, in the same order. Duck-typed by `Pruner` (the same
     * method TelegramVault and InMemoryVault expose) so the chunk GC
     * keeps objects by the name they actually have in the bucket —
     * without it every live chunk would look like an orphan.
     *
     * @param  list<mixed>  $plainHashes
     * @return list<string>
     */
    public function wireNamesFor(array $plainHashes): array
    {
        $map = $this->wireChunkMap();

        $names = [];
        foreach ($plainHashes as $hash) {
            if (is_string($hash)) {
                $names[] = $map[$hash] ?? $hash;
            }
        }

        return $names;
    }

    public function putManifest(string $json): string
    {
        $sequence = $this->nextManifestSequence();
        $this->gateway->put(self::manifestKey($this->setId, $sequence), $json);
        $this->wireChunkMap = null; // the next manifest rewrites the address book

        return (string) $sequence;
    }

    /**
     * THE MANIFEST WITH THE HIGHEST GENERATION WINS — not the newest
     * object write, and not the highest key suffix. `VaultInterface`
     * requires exactly this, and on this tier it is load-bearing: the
     * gateway lists flat keys with no recency signal, so an
     * implementation that trusted the listing would let a rollback (or a
     * re-upload of an older manifest) become the truth.
     *
     * A generation this instance has already accepted and now sees lower
     * is refused outright — `TelegramVault`'s tripwire, kept so the two
     * tiers cannot disagree about what "latest" means.
     *
     * @return array<string, mixed>|null
     *
     * @throws RuntimeException on a generation rollback, or an unreadable NEWEST manifest post
     */
    public function getLatestManifest(): ?array
    {
        $unreadable = [];
        $read = $this->readManifests($unreadable);

        $best = $read[0]['data'] ?? null;
        if ($best === null) {
            return null;
        }

        $bestGeneration = $read[0]['generation'];
        if ($bestGeneration < $this->highestGeneration) {
            throw new RuntimeException(
                "manifest generation rollback refused for set {$this->setId}: the bucket's highest-generation manifest is "
                ."generation {$bestGeneration} but generation {$this->highestGeneration} was already accepted",
            );
        }
        $this->highestGeneration = $bestGeneration;

        $this->wireChunkMap = self::invertWireChunks($best['wire_chunks'] ?? null);

        return $best;
    }

    /**
     * THE BACKUP HISTORY, newest GENERATION first (VaultInterface).
     *
     * The bucket listing is a COMPLETE inventory (there is no search
     * index to lag, unlike a Telegram channel), so the same single walk
     * builds the present-object set the `restorable` check compares
     * against — one listing, not one per generation.
     *
     * @param  list<int>|null  $unreadableIds
     * @param-out list<int>  $unreadableIds
     * @return list<array{generation: int, created: string, files: int, chunks: int, bytes: int, restorable: bool, missing_chunks: int}>
     */
    public function listManifests(int $limit = 10, ?array &$unreadableIds = null): array
    {
        $limit = max(1, $limit);

        $present = [];
        foreach ($this->gateway->list() as $object) {
            $key = $object['key'];
            if (! self::isChunkKey($key, $this->setId)) {
                continue;
            }
            $present[self::bareName($key)] = true;
        }

        $unreadable = [];
        $read = $this->readManifests($unreadable);
        $unreadableIds = $unreadable;

        $rows = [];
        foreach ($read as $manifest) {
            $rows[] = self::historyRow($manifest['data'], $present);
            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Vault entries by name prefix; an EMPTY prefix lists everything
     * (the prune GC walk). A chunk entry's name is its bare CIPHERTEXT
     * hash — `Pruner::isChunkName` matches on exactly 64 lowercase hex
     * chars, so a namespace-prefixed key would make every chunk
     * structurally invisible to the GC. A manifest entry's name is
     * deliberately NOT chunk-shaped, so the GC leaves the index alone.
     *
     * @return list<array<string, mixed>>
     */
    public function findMessagesByName(string $namePrefix): array
    {
        $entries = [];
        foreach ($this->gateway->list() as $object) {
            $key = $object['key'];
            if (! str_starts_with($key, self::prefixFor($this->setId))) {
                continue;
            }

            $name = self::isChunkKey($key, $this->setId)
                ? self::bareName($key)
                : 'm'.self::bareName($key);
            if (! str_starts_with($name, $namePrefix)) {
                continue;
            }

            $entries[] = ['id' => $name, 'name' => $name];
        }

        return $entries;
    }

    /**
     * Delete the object stored under $name (normally a bare ciphertext
     * chunk hash, as handed back by findMessagesByName). Idempotent: an
     * absent name is a no-op, so repeated prunes are safe.
     */
    public function delete(string $name): void
    {
        $this->gateway->delete(self::chunkKey($this->setId, $name));
    }

    /**
     * THE ONE place manifests are read: fetch every manifest object for
     * this set and rank them by the SEALED generation. Ties break on the
     * NEWEST post (highest sequence), which is the only recency signal
     * this transport has.
     *
     * An unreadable post (not JSON) is SKIPPED and its sequence collected
     * into $unreadableIds, with ONE exception: the newest post, which
     * fails loud. That post IS the current state, so an unreadable one is
     * a real fault and must not be papered over by promoting an older
     * generation to "latest".
     *
     * @param  list<int>  $unreadableIds
     * @return list<array{data: array<string, mixed>, generation: int, sequence: int}> newest generation first
     */
    private function readManifests(array &$unreadableIds): array
    {
        $sequences = [];
        $newest = 0;
        foreach ($this->gateway->list() as $object) {
            $key = $object['key'];
            if (! self::isManifestKey($key, $this->setId)) {
                continue;
            }
            $sequence = self::sequenceOf($key);
            if ($sequence === null) {
                continue;
            }
            $sequences[] = $sequence;
            $newest = max($newest, $sequence);
        }

        $unreadableIds = [];
        $read = [];
        foreach ($sequences as $sequence) {
            $bytes = $this->gateway->get(self::manifestKey($this->setId, $sequence));
            if ($bytes === false) {
                continue; // listed but unreadable: nothing to present, nothing to report as content
            }

            $decoded = json_decode($bytes, true);
            if (! is_array($decoded)) {
                if ($sequence === $newest) {
                    throw new RuntimeException('latest manifest payload is not valid JSON');
                }
                $unreadableIds[] = $sequence;

                continue;
            }

            $read[] = [
                'data' => $decoded,
                'generation' => self::generationOf($decoded),
                'sequence' => $sequence,
            ];
        }

        usort($read, static function (array $a, array $b): int {
            return $b['generation'] <=> $a['generation'] ?: $b['sequence'] <=> $a['sequence'];
        });

        return $read;
    }

    /**
     * One history row: the generation's OWN counts plus whether it can
     * still be restored — `TelegramVault::historyRow`'s rule verbatim,
     * including the "a manifest naming no chunks is not restorable" guard,
     * so `teleframe:backup history` reads identically on either tier.
     *
     * @param  array<string, mixed>  $manifest
     * @param  array<string, true>  $present
     * @return array{generation: int, created: string, files: int, chunks: int, bytes: int, restorable: bool, missing_chunks: int}
     */
    private static function historyRow(array $manifest, array $present): array
    {
        $files = $manifest['files'] ?? [];
        $files = is_array($files) ? array_values(array_filter($files, 'is_array')) : [];

        $bytes = 0;
        foreach ($files as $file) {
            $bytes += is_int($file['size'] ?? null) ? $file['size'] : 0;
        }

        $hashes = $manifest['chunk_hashes'] ?? [];
        $hashes = is_array($hashes) ? array_values(array_filter($hashes, 'is_string')) : [];

        $wireNames = self::invertWireChunks($manifest['wire_chunks'] ?? null);

        $missing = 0;
        foreach ($hashes as $hash) {
            if (! isset($present[$wireNames[$hash] ?? $hash])) {
                $missing++;
            }
        }

        $declared = count($hashes) > 0;

        return [
            'generation' => self::generationOf($manifest),
            'created' => is_string($manifest['created'] ?? null) ? $manifest['created'] : 'unknown',
            'files' => count($files),
            'chunks' => count($hashes),
            'bytes' => $bytes,
            'restorable' => $declared && $missing === 0,
            'missing_chunks' => $missing,
        ];
    }

    /** A manifest's monotonic generation; a manifest without one is generation 0. */
    private static function generationOf(array $manifest): int
    {
        return is_int($manifest['generation'] ?? null) ? $manifest['generation'] : 0;
    }

    /**
     * @param  mixed  $wire  raw manifest data; only string→string pairs trusted
     * @return array<string, string> plaintext address → ciphertext name
     */
    private static function invertWireChunks(mixed $wire): array
    {
        if (! is_array($wire)) {
            return [];
        }

        $inverted = [];
        foreach ($wire as $wireHash => $plainHash) {
            if (is_string($wireHash) && is_string($plainHash)) {
                $inverted[$plainHash] = $wireHash;
            }
        }

        return $inverted;
    }

    /**
     * The (cached) plaintext → ciphertext address book of the latest
     * manifest, read the way a reader would. Only string→string pairs are
     * trusted; a mislabelled object still fails its own hash on decrypt.
     *
     * @return array<string, string>
     */
    private function wireChunkMap(): array
    {
        if ($this->wireChunkMap === null) {
            $this->getLatestManifest();
            $this->wireChunkMap ??= [];
        }

        return $this->wireChunkMap;
    }

    /** One past the highest manifest sequence already in the bucket. */
    private function nextManifestSequence(): int
    {
        $highest = 0;
        foreach ($this->gateway->list() as $object) {
            $key = $object['key'];
            if (! self::isManifestKey($key, $this->setId)) {
                continue;
            }
            $sequence = self::sequenceOf($key);
            if ($sequence !== null) {
                $highest = max($highest, $sequence);
            }
        }

        return $highest + 1;
    }

    private static function prefixFor(string $setId): string
    {
        return self::NAMESPACE.'/'.$setId.'/';
    }

    private static function chunkKey(string $setId, string $hash): string
    {
        return self::prefixFor($setId).'chunks/'.$hash;
    }

    private static function manifestKey(string $setId, int $sequence): string
    {
        return self::prefixFor($setId).'manifests/'.self::padSequence($sequence);
    }

    private static function padSequence(int $sequence): string
    {
        return str_pad((string) $sequence, self::SEQUENCE_WIDTH, '0', STR_PAD_LEFT);
    }

    private static function sequenceOf(string $key): ?int
    {
        $bare = self::bareName($key);
        if ($bare === '' || strspn($bare, '0123456789') !== strlen($bare)) {
            return null;
        }

        return (int) $bare;
    }

    /** The last path segment of a key — the chunk hash or the padded sequence. */
    private static function bareName(string $key): string
    {
        $cut = strrpos($key, '/');

        return $cut === false ? $key : substr($key, $cut + 1);
    }

    private static function isChunkKey(string $key, string $setId): bool
    {
        return str_starts_with($key, self::prefixFor($setId).'chunks/');
    }

    private static function isManifestKey(string $key, string $setId): bool
    {
        return str_starts_with($key, self::prefixFor($setId).'manifests/');
    }
}
