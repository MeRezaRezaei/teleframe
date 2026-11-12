You are an L3 read-only bug-hunt subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these is a total failure:
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. READ ONLY.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to a database. NEVER write to Telegram.
- NEVER read `.env` contents and NEVER print any real session string, access hash, or vault passphrase. Quote code with the literal replaced by `<redacted>` if it would reveal a real value.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure you must report.
- Use Read / Grep / Glob tools rather than cat/grep/sed where possible.

YOUR SLICE (only these files, plus whatever they call into):
- src/Teleframe/Backup/TelegramVault.php  (953 lines) — HIGHEST STAKES
- src/Teleframe/Backup/VaultCrypto.php, src/Teleframe/Backup/VaultInterface.php
- src/Teleframe/Backup/BackupRunner.php (578), src/Teleframe/Backup/Restorer.php, src/Teleframe/Backup/Pruner.php
- src/Teleframe/Backup/Verifier.php, src/Teleframe/Backup/InMemoryVault.php
- src/Laravel/Console/BackupCommand.php (the docs cite it around line 387)

HUNT FOR REAL DEFECTS, priority order:
1. CHUNK CONTENT-ADDRESSING. Is the chunk NAME derived from the content hash? Is the hash VERIFIED on read? Find ANY path that reads a chunk back without verifying its hash against the name/manifest. An unverified read means a corrupted or tampered chunk is restored as if valid — silent data loss.
2. MANIFEST AUTHENTICATION. The docs claim manifest auth comes from the SET PASSPHRASE, never the channel access hash (see TelegramVault.php around lines 36-40). Verify that claim against the actual key-derivation code. Then attack it: could an attacker-controlled manifest decrypt attacker-controlled chunks? Could an attacker force a DOWNGRADE (e.g. force a weaker KDF iteration count, weaker cipher, or strip a MAC field via an unauthenticated parameter that is trusted before verification)? Look hard at whether any length/iteration/count field is read from the manifest BEFORE the MAC is verified.
3. THE DOCUMENTED PRUNE HAZARD. `BackupCommand.php` around line 387 documents: "a generation whose chunks a prune deleted CANNOT be restored". Find the EXACT window where pruning a NEWER generation can destroy the ONLY copy of an OLDER one, and determine whether that window is guarded (e.g. refcounting, a retention floor, a generation-count check) or UNGUARDED. Quote the code that decides which generations a prune keeps.
4. ROLLBACK TRIPWIRE. There is supposed to be a monotonic `generation` in the manifest (TelegramVault.php around lines 41 and 281). Find EVERY path that accepts a manifest, and determine whether any of them accepts a manifest whose generation is LOWER than the currently stored one (a rollback/replay attack that could restore a stale, pre-attack snapshot). Is the comparison done before or after MAC verification?
5. PARTIAL RESTORE. If a restore dies halfway through, what state is left behind — a half-populated vault that a later run mistakes for a COMPLETE one? Look at Restorer.php for any "finalize"/"commit"/marker step and whether its absence is detectable.

METHOD — this matters as much as the findings:
- For every candidate defect, write a CONCRETE failure scenario with REAL values (real method names, real field names, real line numbers).
- Then actively try to REFUTE it by reading further (the callers, the guards, the writer side). Many candidates die here. A survivor is a FINDING; a refuted one goes in RULES OUT with the guard that killed it.
- NEVER invent a defect. Uncertain candidates go out as SUSPECTED with explicit confidence and a statement of what you could not rule out.

RETURN FORMAT — a numbered list. For each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect statement, concrete trigger, confidence + what you refuted. Quote real code (short excerpts). Then "RULES OUT". A short honest list beats a long speculative one.

I'll start by reading the core vault files to understand the architecture.

Now the runner, restorer, pruner, verifier.

Now let me verify my key hypotheses with targeted greps.

Let me verify the strongest candidates — checking the S3 tier for contrast, and whether any caller compensates.

Verification complete. Here are my findings.

---

# FINDINGS

## 1. HIGH — Rollback tripwire is process-local only; it cannot detect a cross-process rollback
`src/Teleframe/Backup/TelegramVault.php:70`, check at `:301-306`

**Defect:** `highestGeneration` is an in-memory instance field initialised to `0` and never persisted anywhere, so the rollback tripwire only fires *within one process lifetime* — while the real replay threat is cross-process.

```php
// TelegramVault.php:69-70
/** Highest manifest generation this instance has accepted (rollback tripwire). */
private int $highestGeneration = 0;
```

**Concrete trigger:** gen 41 posted. Attacker with channel-post rights calls `messages.deleteMessages` on the gen-41 post (the exact primitive `TelegramVault::delete()` already uses, `TelegramVault.php:643-655`). Next night the cron runs `teleframe:backup restore`. `BackupCommand::vault()` builds a **fresh** `TelegramVault` (provider `:497` → `forScope`), so `highestGeneration` is `0` again. `readManifests` returns gen 40 as `$read[0]`; `40 < 0` is false → **accepted**. The stale pre-attack snapshot restores as truth, contradicting the class's own claim at `TelegramVault.php:40-41` ("a rollback to an older (or forged, empty) manifest is refused instead of becoming truth").

Aggravating: `BackupRunner::nextGeneration()` (`BackupRunner.php:461-466`) then derives `40+1 = 41`, so the set **reuses generation numbers** — two genuinely different manifests both labelled gen 41.

**Confidence: HIGH.** Refutation attempted: grepped all of `src/` for a persisted high-water mark — none exists outside the two vault classes, both of which use the identical in-memory pattern (`S3DurableVault.php:132-133`). What I could *not* rule out: whether some host-level mechanism (a Redis key, a file) records it outside `src/`. I found no such caller.

## 2. HIGH — Restore performs no hash verification; the code's own docblock claims it does
`src/Teleframe/Backup/Restorer.php:61`; false claim at `src/Teleframe/Backup/TelegramVault.php:532-534`

**Defect:** the restore path never compares `sha256(plaintext)` against the manifest's declared chunk address, and never checks the written byte count against the manifest's `files[].size`. Only `Verifier` hashes — and it is never called from the restore path.

```php
// Restorer.php:57-63
foreach ($entry['chunks'] as $hash) {
    if (! is_string($hash)) { throw ... }
    $parts[] = VaultCrypto::decryptChunk($key, $vault->getChunk($hash)); // no sha256 check
}
$content = Chunker::reassemble($parts);
```

versus the claim:

```php
// TelegramVault.php:532-534
 * a hostile manifest can mislabel a document but it cannot forge the AEAD that
 * carries the map, and a mislabelled document still fails its hash.
```

**Concrete trigger:** `BackupCommand.php:204` calls `Restorer::restore(...)` directly. A chunk whose content does not match its declared address is written to disk and counted in `$stats['files']` / `$stats['bytes']`, and the command prints `restored set=… {files:N, bytes:B}` and returns `SUCCESS`. Any consumer of a restored credential/session dump has no signal.

**Honest limit on severity:** I tried hard to weaponise this and it is **not** remotely exploitable by a channel member who lacks the passphrase — ciphertext substitution fails the XChaCha20-Poly1305 check in `decryptChunk` (`VaultCrypto.php:150-168`), and truncation of `downloadDocument`'s part loop (`TelegramVault.php:934-949`, which breaks early on a short read) also fails the `TAG_FINAL` check. I could not rule out a *manifest-author* mislabeling (a passphrase holder declaring hash `H_x` for wire name `W1`), which restores wrong-but-decryptable content silently. So this is a **defence-in-depth + integrity-assertion gap on the one path whose output is trusted**, not a break of confidentiality.

## 3. MEDIUM-HIGH — Prune irreversibly destroys all older generations and reports success
`src/Teleframe/Backup/Pruner.php:88`, `:100-105`; caller `src/Laravel/Console/BackupCommand.php:262-284`

**Defect:** the keep-set is built from the **latest manifest's `chunk_hashes` only**. No refcount, no retention floor, no generation-count check, no dry-run. The deciding code:

```php
// Pruner.php:88
$keep = self::keepSetFor($vault, $keepHashes);   // = latest manifest's chunk_hashes, mapped to wire names
...
// Pruner.php:100-105
if (! is_string($name) || ! self::isChunkName($name) || isset($keep[$name])) { continue; }
$vault->delete($name);
$pruned++;
```

**Exact unguarded window:** backup → gen N. Operator deletes `secret.env`. backup → gen N+1 (its `chunk_hashes` no longer contains `secret.env`'s chunks). `teleframe:backup prune` → those chunk documents are deleted. Gen N is now permanently unrestorable.

**The real defect is the silence, not the mechanism** — the hazard is honestly documented (`BackupCommand.php:387`, `:456`: *"Only the newest generation is kept by a prune"*), but `pruneAction` prints only:

```php
// BackupCommand.php:284
$this->line(sprintf('prune set=%s {scanned:%d, pruned:%d}', $setId, $prune['scanned'], $prune['pruned']));
return self::SUCCESS;
```

No warning, no generation count destroyed, no count of older generations made unrestorable. The operator gets one signal (`status --list` → `restorable=NO`) *after* the damage, and only if they run a different command.

**Confidence: HIGH** for the mechanism (unambiguous from the code); **MEDIUM** for severity, since it is documented behaviour rather than an oversight — the defect is the missing operator signal at the point of irreversible destruction.

## 4. LOW — `listManifests()` bypasses the tripwire and never updates the high-water mark
`src/Teleframe/Backup/TelegramVault.php:328-355`

`listManifests()` calls `readManifests()` (`:343`) directly and never touches `highestGeneration`. So `teleframe:backup status --list` will happily print a rolled-back generation as the newest row with `restorable=yes`, while `restore` on the same vault would have thrown. Status and restore disagree about which manifest is current.

**Confidence: HIGH** (direct read); impact is diagnostic-only.

## 5. LOW — `Pruner::setIdOf()` swallows the rollback exception and falls back to a different lock key
`src/Teleframe/Backup/Pruner.php:161-171`

```php
} catch (Throwable) {
    return '';      // lock key becomes tg:backup:lock: , NOT tg:backup:lock:<setId>
}
```

If `getLatestManifest()` throws the generation-rollback `RuntimeException`, the set id resolves to `''`, so `acquireSetLock('')` takes a **different key** than the in-flight `BackupRunner` holds — mutual exclusion is silently lost, and the prune proceeds to delete.

**Confidence: MEDIUM (SUSPECTED).** Refutation found: the CLI path is protected — `pruneAction` calls `getLatestManifest()` at `BackupCommand.php:254` *before* `Pruner::pruneReportingLock` at `:265`, so the exception propagates to `handle()`'s catch and returns `FAILURE` without ever reaching `Pruner`. What I could not rule out: any direct programmatic caller of the public `Pruner::prune()` / `pruneReportingLock()` that has not already called `getLatestManifest()`.

---

# RULES OUT

**Manifest authentication / KDF downgrade (priority #2) — REFUTED, this is solid.** I attacked it directly and it holds:
- `openManifest()` (`TelegramVault.php:514-527`) AEAD-verifies via `VaultCrypto::decryptChunk` **before** `json_decode`. Nothing from an unauthenticated manifest is parsed first. An attacker-controlled manifest cannot decrypt attacker-controlled chunks.
- **No manifest-driven KDF weakening exists.** Opslimit, memlimit and algorithm are hardcoded constants in `deriveKey` (`VaultCrypto.php:63-70`), never read from the manifest. The set salt is validated to exactly 32 hex chars / 16 bytes before use (`Restorer.php:28-34`, and `deriveKey` re-checks `strlen($salt) !== 16` at `:57-61`). The manifest KDF salt is a **fixed public constant** (`VaultCrypto.php:44`), so there is no salt-substitution vector either.
- The documented claim at `TelegramVault.php:36-40` that manifest auth comes from the passphrase, never the channel access hash, **matches the code**: `manifestKey()` (`:717-727`) throws on a null/empty passphrase and derives via `deriveManifestKey($setId, $passphrase)`. The H5 downgrade described in the docblock (the unkeyed `sodium_crypto_generichash` over the access hash) is genuinely fixed, and `channelId()` (`:677-685`) refuses to address a channel resolving to `access_hash === 0`.

**Channel-substitution / truncation of chunk ciphertext — REFUTED.** `decryptChunk` enforces the `TAG_FINAL` check (`VaultCrypto.php:166-168`), so any truncation (including the early `break` on a short read in the `upload.getFile` loop, `TelegramVault.php:946`) or substitution by a channel member without the passphrase throws loudly. This is what caps finding #2's severity.

**Empty-keep-set mass wipe in prune — REFUTED.** `pruneAction` refuses at `BackupCommand.php:256-260` when there is no manifest, and a manifest with `chunk_hashes === []` is one that also declares no files, so deleting everything is consistent.

**Rollback guard on the `prune` CLI path — REFUTED** (see finding #5's refutation above).

**Content-addressing derivation — CORRECT as documented.** `BackupRunner.php:204-206` seals first, then names the document by `hash('sha256', $cipher)`; the plaintext address never reaches the wire, and `wire_chunks` is carried forward (`:174`, `:476-491`) so deduped chunks keep their wire name.

**Lock coverage between backup and prune — CORRECT.** `BackupRunner::LOCK_KEY_PREFIX` (`:55`) is shared with `Pruner::pruneReportingLock` (`:80`), the release is compare-and-delete (`:61-66`, `:342-359`), and the Redis-unavailable degradation is surfaced to the console rather than swallowed (`BackupCommand.php:277-282`). The documented degradation is honest.

**Path traversal / symlink write-through on restore — CORRECT.** `assertSafeRelativePath` (`Restorer.php:87-99`) rejects absolute paths, NUL and `..`; `assertWriteTargetSafe` (`:109-128`) walks every component with `is_link` **before** any `mkdir`.

---

**Commands run:** all bounded with `timeout -k 5` (20-25s), grep/read only. No file was modified, no migration or `artisan teleframe:*` command was run, no `.env` was read, and no secret or session value appears above.
