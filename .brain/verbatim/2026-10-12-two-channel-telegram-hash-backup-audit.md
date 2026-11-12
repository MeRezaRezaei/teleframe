READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library). ABSOLUTE RULES: do NOT modify/create/delete any file, do NOT git add/commit/stash/checkout. Read and grep only. Instrument only in /tmp. Never hand-edit generated artifacts.

TASK: audit the "hash backup" half of a capability. The operator's requirement (.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md lines 49-60) is: "keep the hash Telegram gives for media in a PRIVATE channel, post by hash in a PUBLIC channel, so hot and cold data stay intact" (an onion-routing / two-channel split of a Telegram file reference so one channel holds the file bytes and another holds the file_hash identifier).

Answer these questions with file:line evidence and quoted code:
1. Is this two-channel hash design ACTUALLY IMPLEMENTED anywhere, or is it absent/dead config? Search src/ for anything pairing a "file_hash"/"hash" reference with two distinct peers/channels (look in src/Teleframe/Store/, src/Teleframe/Backup/, onion/Relay classes, PeerTargetRegistry, any config under src/Laravel/config/). Report the concrete classes that implement it, or report honestly that it does not exist.
2. In the closest thing that DOES exist (the store/vault + restore path in src/Teleframe/Store/): when restoring by a Telegram document reference, is the hash VERIFIED against the bytes/content, or is it TRUSTED as a caller claim? Find the verifier (e.g. src/Teleframe/Backup/Verifier.php, content_sha256 usage) and quote the exact lines showing whether a mismatch is detected and what happens on mismatch (fail closed or fail open).
3. Does anything ever compare a caller-supplied hash against a stored/computed hash, and what is the failure mode when they differ? Quote the code.

METHOD: grep -rn for "file_hash", "fileHash", "file_unique_id", "sha256", "content_sha256", "onion", "private", "public" in src/. Read the relevant files fully.

RULES: zero regex in src/Teleframe/* and src/Core/* is a project rule (preg_* banned) — if you see preg_* there, that is a bonus finding. A claim you did not verify by reading code is NOT a finding — clearly separate VERIFIED from UNVERIFIED. Never invent a line number; quote real code.

RETURN: (1) yes/no on whether the two-channel hash flow is implemented, with evidence; (2) whether hash is verified or trusted, with quoted lines; (3) the failure mode on mismatch; (4) anything UNDETERMINED. Be concise and factual.

I'll start by exploring the repo structure and running the specified greps.

Let me read the verbatim requirement and the key store/backup files.

## Audit: "hash backup" (two-channel hash) capability — teleframe

**Method note:** every claim below was read in the file cited. Nothing is inferred from names/comments alone.

---

### 1. Is the two-channel hash design implemented? — **YES, as `publishByReference` + the `tf_store_media` hash index. Not as a `file_hash` field, and not with any private/public enforcement.**

VERIFIED chain:

- **The hash index table** — `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:52-70`: `tf_store_media` keyed `(account_id, bucket, msg_id)` holding `doc_id`, `access_hash`, `file_reference`, `content_sha256` (nullable).
- **The "hash" value object** — `src/Teleframe/Store/MediaReference.php:10-16` states the design intent verbatim: *"A file that already lives in Telegram is addressable by (id, access_hash, file_reference) alone — no download, no re-upload… This is what lets the hash row in tf_store_media stand in for the bytes: 'we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel'."*
- **The two-channel hop** — `src/Teleframe/Store/StoreService.php:488-509` `publishByReference(bucket, msgId, targetPeer)`: source bucket (bytes channel) → target peer (public channel), with the docblock quoting *"for posting them in our public channel we just pass the hash telegram gives"*.
- **Wire path** — `MediaReference::toInputMedia()` (`MediaReference.php:154-165`) → `TelegramStoreChannel::sendReference()` (`TelegramStoreChannel.php:463-483`), which sends `inputMediaDocument/inputDocument` so Telegram copies server-side; only `channel_id > 0` is validated (`465-467`).
- **Freeing the hot side** — `StoreService::reclaimLocal()` (`659-924`) and `ReferencePolicy` (`77-82`, `COLD_REMOTE_AUTHORITATIVE`).
- **Reachable from a terminal** — `src/Laravel/Console/TstoreCommand.php:180-235`, `TStore::publishByReference` facade (`src/Laravel/Facades/TStore.php:88`).
- **"Data channel" kind exists** — `ChannelRegistry::KIND_DATA` (`src/Teleframe/Store/ChannelRegistry.php:41`, prefix `teleframe-data:` at `:47`), consumed by `indexDataChannel()` (`StoreService.php:433-462`).

**No `file_hash` is used anywhere in `Store/` or `Backup/`.** VERIFIED: `grep -rn "file_hash\|fileHash"` across `src/` matches only `src/Schema/Generated/**` and `src/Schema/schema/sources/*.tl|json` (Passport `SecureFile` / `upload.fileCdnRedirect` / `fileHash` constructor). The "hash" this feature means is the Telegram **reference triple**, not a Telegram `file_hash`.

**What is NOT implemented (VERIFIED absences):**
- No *private vs public* distinction anywhere. There is no second channel identity, no privacy flag, no config key for a destination channel: `src/Laravel/config/teleframe.php:622` has only `'peer_target' => env('TELEFRAME_TSTORE_PEER_TARGET')` (one destination per bucket, for *uploads*), and `publish` takes the destination peer as **CLI JSON input** (`TstoreCommand.php:199-219`). `PeerTarget`/`PeerTargetRegistry` (`src/Teleframe/Store/Backup/PeerTarget.php`, `PeerTargetRegistry.php:41`) are upload-destination and seal-policy objects — one target per bucket row, not a byte-channel + hash-channel pair.
- `onion` in `src/` is unrelated: `Handler\Pipeline` (middleware onion, `Pipeline.php:8`) and `Control\RelayPipeline` (`:8`).

**Bonus (zero-regex rule):** 3 `preg_` hits in `src/Teleframe/` + `src/Core/` — `Ingest/MessageSearchIndexer.php:92`, `Store/Backup/PeerTarget.php:32`, `Warm/WarmLedger.php:171`. All three are **comments**. **No violation.**

---

### 2. On restore-by-reference, is the hash verified or trusted? — **TRUSTED. Zero content verification on the reference path.**

`StoreService.php:494-508` is the whole path: look up row by `msg_id` → `MediaReference::fromIndexRow($row)` → `sendReference()`. The only checks are structural, in `MediaReference::build()` (`MediaReference.php:169-176`):

```php
$id = is_numeric($docId) ? (int) $docId : 0;
if ($id <= 0) { throw new InvalidArgumentException('media reference needs a positive doc_id'); }
$reference = is_string($fileReference) ? $fileReference : '';
if ($reference === '') { throw new InvalidArgumentException('media reference needs a non-empty file_reference'); }
```

No hash is computed, compared, or even read on this path. Verification is **delegated to Telegram's server** (it rejects an unusable `file_reference`/`access_hash`). A row naming a *different but valid* document publishes that document.

**Same in the Backup vault restore path — `src/Teleframe/Backup/Restorer.php:55-78`:**

```php
foreach ($entry['chunks'] as $hash) {
    if (! is_string($hash)) { throw new RuntimeException('manifest is malformed: chunk hash must be a string'); }
    $parts[] = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));
}
$content = Chunker::reassemble($parts);
...
if (file_put_contents($destination, $content) === false) { throw new RuntimeException(...); }
```

The manifest's hash is used **only as a lookup key**; the reassembled bytes are **never** compared to it, and no whole-file hash exists in this manifest shape. `Chunker::reassemble()` is `implode('', $chunks)` (`Chunker.php:39-42`). Integrity here rests solely on the per-chunk secretstream AEAD in `VaultCrypto::decryptChunk` (`VaultCrypto.php:140-165`). VERIFIED consequence: byte corruption is caught, but **swapping a valid chunk ciphertext under another chunk's name restores silently wrong content** — the hash that would have caught it is never consulted.

By contrast, the **object** path *does* verify, and fails closed:
- `StoreService.php:1522-1524` — `if (hash('sha256', $wire) !== $chunk['sha256']) { throw new RuntimeException("chunk {$chunk['n']} sha256 mismatch"); }`
- `StoreService.php:1734-1747` `assertAssembledHash()` — size + whole-object `hash_equals`, throws.
- `Verifier.php:63` (`hash_equals($expectedWire, hash('sha256', $bytes))` → `corrupt++`) and `Verifier.php:121` (`hash('sha256', $plaintext) === $hash` → else `corrupt++`).

---

### 3. Does anything compare a caller-supplied hash to a stored/computed one? — **YES, in `reclaimLocal`, and it fails closed at every branch.**

`StoreService.php:828-890`:

```php
$asserted = self::contentHash($expect['content_sha256'] ?? null);
$declared = self::contentHash($row['content_sha256'] ?? null);
if ($asserted !== null && $declared !== null && ! hash_equals($declared, $asserted)) {
    return new ReclaimOutcome(ReclaimOutcome::REFUSED, ReclaimOutcome::REASON_BINDING_CONFLICT);
}
...
if ($contentHash !== null && $declared !== null && ! hash_equals($contentHash, $declared)) {
    return new ReclaimOutcome(ReclaimOutcome::REFUSED, ReclaimOutcome::REASON_CONTENT_MISMATCH);
}
if ($contentHash !== null && $asserted !== null && ! hash_equals($contentHash, $asserted)) {
    return new ReclaimOutcome(ReclaimOutcome::REFUSED, ReclaimOutcome::REASON_BINDING_CONFLICT);
}

$expected = $contentHash ?? $declared ?? $asserted;
if ($expected === null) {
    return new ReclaimOutcome(ReclaimOutcome::REFUSED, ReclaimOutcome::REASON_NO_CONTENT_PROOF);
}

$actual = self::hashLocalFile($path);
if ($actual === null) { return ... REASON_CONTENT_UNREADABLE; }
if (! hash_equals($expected, $actual)) {
    return new ReclaimOutcome(ReclaimOutcome::REFUSED, ReclaimOutcome::REASON_CONTENT_MISMATCH);
}
```

`$contentHash` is **computed from a fresh Telegram download**, not trusted — `TelegramTier.php:198-209`:
```php
$bytes = $channel->fetchDocument($found['message']);
if ($bytes === '') { return null; }
return ['row' => self::mediaRowFromDocument($document), 'content_sha256' => hash('sha256', $bytes)];
```
Plus a pre-delete re-read (TOCTOU narrowing), `StoreService.php:906-912` → `REASON_CONTENT_CHANGED` on drift.

**Failure mode on mismatch: always `ReclaimOutcome::REFUSED`, never a fallback and never a delete.** A malformed/absent hash is normalized to `null` and treated as *missing*, never coerced (`StoreService.php:1192-1204`).

---

### 4. UNDETERMINED

- Whether the *operator's* "private channel" and "public channel" are meant to be **distinct** peers. The code supports any source bucket → any target peer but never models the pair, so I cannot verify intent is met, only that the capability exists.
- Whether `indexDataChannel()`'s `content_sha256 = null` (`StoreService.php:455`) is accepted as final or a gap — the code states the design rationale (`ReferencePolicy.php:106-131`) but I did not verify against a later plan or the operator.
- `tstore.bucket_prefix` is **documented dead config** by the repo itself (`src/Laravel/config/teleframe.php:610-620`), so no env var changes channel classification. Not part of the hash flow, noted for completeness.
- No live/DB verification performed (read-only audit; no tests run).
