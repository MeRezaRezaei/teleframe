<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Backup;

use RuntimeException;

/**
 * In-memory VaultInterface fake (ships as a tool per plan Phase 4): a
 * flat message stack — chunk documents named by hash (latest write wins
 * per hash) plus manifest text messages whose top is the latest —
 * mirroring what a channel-backed vault returns. Message ids are
 * synthetic incrementing strings. findMessagesByName('') lists the
 * whole stack and delete() drops every exact-name entry, so the prune
 * GC exercises the same walk a Telegram vault performs.
 */
final class InMemoryVault implements VaultInterface
{
    /** @var list<array{id: int, name: string, is_manifest: bool}> message stack, oldest first */
    private array $messages = [];

    /** @var array<string, string> chunk name → ciphertext bytes (latest write wins) */
    private array $chunks = [];

    /** @var array<string, string> plaintext sha256 → the chunk name it is stored under */
    private array $wireChunkMap = [];

    private int $nextMsgId = 1;

    public function putChunk(string $hash, string $bytes): string
    {
        $this->messages[] = ['id' => $this->nextMsgId, 'name' => $hash, 'is_manifest' => false];
        $this->chunks[$hash] = $bytes;

        return (string) $this->nextMsgId++;
    }

    /**
     * Accept the manifest's ciphertext → plaintext address book, exactly as
     * the transport-backed vaults read it out of their own manifest. Called
     * by putManifest() so a later getChunk($plaintextHash) resolves the way
     * it does on a real vault (a document is named by its CIPHERTEXT hash,
     * never by the plaintext address the manifest lists).
     *
     * @param  array<string, mixed>  $manifest
     */
    public function putChunkAddresses(array $manifest): void
    {
        $wire = $manifest['wire_chunks'] ?? null;
        if (! is_array($wire)) {
            return;
        }

        foreach ($wire as $wireHash => $plainHash) {
            if (is_string($wireHash) && is_string($plainHash)) {
                $this->wireChunkMap[$plainHash] = $wireHash;
            }
        }
    }

    /**
     * The wire (ciphertext) document names for the given PLAINTEXT content
     * addresses — the Pruner duck-type (TelegramVault has the same). The
     * address book is refreshed from the latest manifest first, exactly as
     * a reader would; with no manifest there is no book and the plaintext
     * addresses are returned unchanged, which is correct for a vault whose
     * chunks were stored under those names.
     *
     * @param  list<mixed>  $plainHashes
     * @return list<string>
     */
    public function wireNamesFor(array $plainHashes): array
    {
        $this->getLatestManifest();

        $names = [];
        foreach ($plainHashes as $hash) {
            if (is_string($hash)) {
                $names[] = $this->wireChunkMap[$hash] ?? $hash;
            }
        }

        return $names;
    }

    public function getChunk(string $hash): string
    {
        $name = $this->wireChunkMap[$hash] ?? $hash;
        if (! array_key_exists($name, $this->chunks)) {
            throw new RuntimeException("chunk {$hash} not stored in this vault");
        }

        return $this->chunks[$name];
    }

    public function putManifest(string $json): string
    {
        $this->messages[] = ['id' => $this->nextMsgId, 'name' => 'TBMANIFEST1:'.$json, 'is_manifest' => true];

        return (string) $this->nextMsgId++;
    }

    public function getLatestManifest(): ?array
    {
        $latestJson = null;
        $latest = null;
        $latestGeneration = -1;
        $latestId = 0;
        foreach ($this->messages as $message) {
            if (! $message['is_manifest']) {
                continue;
            }
            $decoded = json_decode(substr($message['name'], strlen('TBMANIFEST1:')), true);
            if (! is_array($decoded)) {
                continue;
            }
            // Highest generation wins (TelegramVault's rule); the newest post breaks ties.
            $generation = is_int($decoded['generation'] ?? null) ? $decoded['generation'] : 0;
            if ($generation > $latestGeneration || ($generation === $latestGeneration && $message['id'] > $latestId)) {
                $latestJson = $message['name'];
                $latest = $decoded;
                $latestGeneration = $generation;
                $latestId = $message['id'];
            }
        }
        if ($latestJson === null) {
            return null;
        }

        $this->putChunkAddresses($latest);

        return $latest;
    }

    public function findMessagesByName(string $namePrefix): array
    {
        $entries = [];
        foreach ($this->messages as $message) {
            if (str_starts_with($message['name'], $namePrefix)) {
                $entries[] = ['id' => (string) $message['id'], 'name' => $message['name']];
            }
        }

        return $entries;
    }

    public function delete(string $name): void
    {
        $this->messages = array_values(array_filter(
            $this->messages,
            static fn (array $message): bool => $message['name'] !== $name,
        ));
        unset($this->chunks[$name]);
    }
}
