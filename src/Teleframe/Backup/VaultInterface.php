<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Backup;

/**
 * Content-addressed chunk + manifest storage behind a backup set
 * (plan Phase 4): BackupRunner uploads encrypted chunks keyed by their
 * hash and finishes with a manifest; Restorer reads the LATEST manifest
 * back and fetches the chunks it references. Message ids are opaque
 * strings to keep the interface transport-agnostic.
 */
interface VaultInterface
{
    /**
     * Store encrypted chunk bytes under their CIPHERTEXT hash.
     *
     * The name on the wire is never the plaintext content address: a
     * document named by its plaintext hash confirms a chosen plaintext to
     * anyone who can list the channel, at public chunk boundaries. The
     * ciphertext → plaintext mapping lives inside the sealed manifest
     * (BackupRunner's `wire_chunks`).
     *
     * @return string message id of the stored chunk document
     */
    public function putChunk(string $hash, string $bytes): string;

    /**
     * Fetch chunk bytes by their PLAINTEXT content address — the address
     * the manifest records — resolving it to the ciphertext name the
     * document was actually stored under. A manifest written before the
     * ciphertext-addressing change carries no address map, and there the
     * two are the same string.
     *
     * @throws \RuntimeException when the chunk is not in the vault
     */
    public function getChunk(string $hash): string;

    /**
     * Post a manifest JSON document; manifests form an ordered stack.
     * Implementations that talk to an untrusted channel MUST authenticate
     * the manifest with a secret the channel audience does not hold — the
     * manifest carries the file tree, the chunk order and the KDF salt.
     *
     * @return string message id of the manifest message
     */
    public function putManifest(string $json): string;

    /**
     * Decoded most-recent manifest. "Most recent" means highest
     * `generation` (monotonic, inside the sealed body), not highest
     * message id, so a rollback cannot become truth.
     *
     * @return array<string, mixed>|null null when no manifest was posted yet
     */
    public function getLatestManifest(): ?array;

    /**
     * List vault entries whose name starts with $namePrefix; an EMPTY
     * prefix lists everything in the vault (the prune GC walks that —
     * chunk GC needs a full inventory, and the vault API has no other
     * list-all surface). TelegramVault backs this with messages.search,
     * whose empty q returns every message per the Telegram docs, merged
     * with a realtime getHistory top-up (the channel text index lags).
     *
     * @return list<array<string, mixed>> entries carrying at least string
     *                                    id (opaque) and string name; the
     *                                    name is the chunk hash for chunk
     *                                    documents and the message text for
     *                                    manifest posts
     */
    public function findMessagesByName(string $namePrefix): array;

    /**
     * Delete the entry (chunk document) stored under $name. Idempotent:
     * an absent name is a no-op, so repeated prunes are safe.
     */
    public function delete(string $name): void;
}
