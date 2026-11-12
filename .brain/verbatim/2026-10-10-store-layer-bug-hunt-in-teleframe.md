You are an L3 read-only bug-hunt subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these is a total failure:
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. READ ONLY.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to a database. NEVER write to Telegram.
- NEVER read `.env` contents and NEVER print any session string, access hash, or vault passphrase. If you encounter one in code, refer to it as `<redacted>` and quote only the surrounding logic.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure you must report.
- Use Read / Grep / Glob tools rather than cat/grep/sed where possible.

YOUR SLICE (only these files, plus whatever they call into):
- src/Teleframe/Store/StoreService.php  (1778 lines)
- src/Teleframe/Store/ChunkPlanner.php
- src/Teleframe/Store/Index/EloquentStoreIndex.php, src/Teleframe/Store/Index/MemoryStoreIndex.php
- src/Teleframe/Store/Queue/AmqpUploadQueue.php, src/Teleframe/Store/Queue/UploadJob.php
- src/Teleframe/Store/ObjectManifest.php, src/Teleframe/Store/ManifestMac.php
- src/Teleframe/Store/MediaReference.php, src/Teleframe/Store/TelegramStoreChannel.php
- src/Teleframe/Store/Cache/MemoryHotCache.php
- docs/store.md (read it — it makes claims you must verify against code)

HUNT FOR REAL DEFECTS, priority order:
1. STORE INDEX CONSISTENCY. Bytes live in Telegram channels; the index lives in Postgres. `StoreService::archiveMessageMedia()` deliberately writes `content_sha256 => null` (around StoreService.php:990) because it has not seen the bytes. Find every divergence where the index claims presence of bytes that do not exist, or vice versa — and crucially, whether reads then FAIL LOUDLY or silently return garbage/truncated content to the caller. A `content_sha256 => null` row that later gets served without re-verification is the shape I care about most.
2. CHUNKING / CONTENT-ADDRESSING. In ChunkPlanner + whatever writes/reads chunks: is the chunk NAME derived from the content hash? Is the hash VERIFIED on read? Find any read path that trusts a name without verifying the bytes.
3. UPLOAD QUEUE. `AmqpUploadQueue::MAX_ATTEMPTS` then a dead-letter queue. Find: (a) a partial upload where the Telegram object was written but the registry/index row was not, and how/whether that is reconciled or orphaned forever; (b) a temp file that is unlinked on failure leaving orphans, or conversely NOT unlinked on success; (c) VERIFY docs/store.md around line 60's claim that files are unlinked only AFTER successful upload — read the actual code and say whether the doc is true, false, or only true on the happy path.
4. RETRY / IDEMPOTENCY. Does a retried upload re-derive the same chunk name (idempotent) or allocate a new one (duplicates on every retry)? Does a retried job double-count bytes or corrupt a counter?
5. CONCURRENCY. Two workers on the same upload/message id; counter increments that are read-modify-write and therefore lossy.

METHOD — this matters as much as the findings:
- For every candidate defect, write a CONCRETE failure scenario with REAL values (real method names, real field names, real line numbers).
- Then actively try to REFUTE it by reading further (callers, guards, the index write path, the queue consumer). Many candidates die here. A candidate that survives refutation is a FINDING. A candidate you refuted goes in your RULES OUT section, with the guard you found that kills it.
- NEVER invent a defect. If you are not sure, report it as SUSPECTED with an explicit confidence (high/medium/low) and state exactly what you refuted and what you could not rule out.

Known context: `src/Teleframe/Store/StoreService.php` is 1778 lines and may itself contain a defect where a chunk is uploaded but the index write is skipped or is non-transactional.

RETURN FORMAT — a numbered list. For each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect statement, concrete trigger scenario, confidence + what you refuted. Quote real code (short excerpts). Then a "RULES OUT" section listing what you checked and found correct. Do not pad; a short honest list beats a long speculative one.

I'll start by reading the slice files, starting with the largest and the doc.

Read the full slice plus the call paths they reach. Findings below; nothing was executed against a broker, a database, or Telegram.

---

## 1. CRITICAL — every production document fetch throws `ArgumentCountError`: the `fetch` closure is invoked with zero args

**`src/Teleframe/Store/StoreService.php:1518`** (and **`src/Teleframe/Store/TelegramTier.php:273`**)

```php
$wire = (string) ($entries[0]['fetch'] ?? '')();          // StoreService.php:1518return (string) ($entry['fetch'])();                      // TelegramTier.php:273
```

The entry shape those calls assume comes from **`src/Teleframe/Store/TelegramStoreChannel.php:964`** (the only `rowsToEntries` producer, used by `scopeApi`'s `searchMessages`/`historyPage`):

```php
'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
```

That closure has **one required parameter**. Calling it with none is an `ArgumentCountError` (an `Error`, not `Exception` — `verify()`'s `catch (RuntimeException $e)` at StoreService.php:1040 does not catch it).

- **Trigger:** `TStore::get($bucket,'q3.zip')` against a real account. `get()` → `fetchChunkPlain()` → `findMessagesByNameIn()` → real `searchEntries()` → `fetch()` → **boom**, after the search RPC already succeeded. Same for `verify()` and for `TelegramTier::listObjects()` (which calls `entryText()` per manifest — so even *listing* a bucket remotely dies).
- **Why it survived the suite:** the offline fake declares the *other* arity — `tests/Support/FakeStoreApi.php:386`: `'fetch' => fn (): string => …`. Every green test exercises a closure the production map never produces.
- **Corroborating evidence that `fetch` is meant to take a name:** `src/Teleframe/Backup/TelegramVault.php:228` calls the identical closure shape correctly: `($entry['fetch'])($wire)`.
- **Confidence: high.** Nothing between the two sites adapts the arity; I checked `scopeApi`, `rowsToEntries`, `searchEntries`, `historyEntries` and `TelegramTier::entryText`.
- **Secondary:** the `?? ''` fallback at 1518 would be a fatal "value not callable" if any api map ever omits `fetch` — same line, opposite failure.

---

## 2. HIGH — any object larger than `cache_max_bytes` is permanently unreadable; the cache failure is *not* soft

**`src/Teleframe/Store/StoreService.php:1524`** and **`:1540`** call `$this->cache->put(...)` with **no guard**, and **`MemoryHotCache.php:51-58`** throws:

```php
if ($size > $this->maxBytes) {
    throw new InvalidArgumentException("hot cache entry {$size} bytes exceeds the {$this->maxBytes} byte budget");
}
```

- **Trigger:** `TELEFRAME_TSTORE_CACHE_MAX_BYTES` defaults to **67108864** (`src/Laravel/config/teleframe.php:585`). `ChunkPlanner::planChunks()` makes one chunk-document of up to `FREE_CAP` (2097 152 000 B), and `fetchChunkPlain` fetches that **whole document** into `$wire`. So `put(bucket,'big.iso', <100 MB file>)` → `get(bucket,'big.iso')` → verified 100 MB bytes in hand → `cache->put()` → `InvalidArgumentException` out of `get()`. The object uploads fine and can never be read back.
- **Doc contradiction (verified false):** `docs/store.md:209` states "Cache failures are **soft** — never throw-through to the caller", and `docs/store.md:44-46` "fails soft — a cache miss or MinIO outage falls through to the Telegram fetch, never breaks the API". There is no `try/catch` around either `put()` call site.
- **Confidence: high** for the code path and the config default. **What I could not rule out:** a host-side wrapper around `HotCacheContract` that swallows it — I found none in `src/`, and `MemoryHotCache` is the documented default.

---

## 3. HIGH — `delete()` trusts that search results match the prefix it asked for; over-deletes other objects' messages

**`src/Teleframe/Store/StoreService.php:1766-1776`**

```php
foreach ($channel->findMessagesByNameIn($peer, $prefix, 100) as $entry) {
    $id = (int) ($entry['id'] ?? 0);
    if ($id > 0) { $ids[] = $id; }
}
```

There is **no `str_starts_with($entry['name'], $prefix)` guard** — every id the search returns is deleted (`delete()` at StoreService.php:368-372). The same class *does* perform that check one method away (`ensureRegistry()`, `TelegramStoreChannel.php:501-506`), which is what shows the omission is a gap, not a policy.

- **Trigger A (object names):** store `q3` and `q3.zip`. The query is `"TFSTORE1: q3"` (`MetadataMessage::MARKER.' '.$name`, StoreService.php:368). Telegram's `messages.search` is a substring match, so `TFSTORE1: q3.zip`'s message matches too. `delete('q3')` revokes **q3.zip's metadata message**. `q3.zip`'s index row survives, so `exists()` still returns `true` while `get('q3.zip')` now fails.
- **Trigger B (chunk names):** chunk lookup at StoreService.php:369-370 uses the 64-hex content hash. Two objects with identical content produce identical chunk doc names; a re-run backup or a user uploading the same file twice makes that routine. Deleting either object revokes the *other's* chunk documents.
- **Confidence: medium-high.** The missing filter is a fact in the code; the exposure depends on Telegram's search semantics (substring, matches message text and captions — which is also how this codebase already relies on it, see `findMessagesByName`'s docblock "name/query prefix"). I could not query a live account. Both trigger paths fail **loudly** afterwards (`fetchChunkPlain` throws "chunk document not found"), so this is destruction + stale index, not silent garbage.

---

## 4. HIGH — a chunk fetch resolves to the metadata message, not the chunk (latent behind #1)

**`src/Teleframe/Store/StoreService.php:1511-1518`** — chunk lookup is `findMessagesByNameIn($peer, $docName, 1)`, limit **1**, taking `$entries[0]`.

The query is the chunk's 64-hex content hash. That same hex appears **inside the TFSTORE1 manifest message's own text**, because `MetadataMessage::render()` (`MetadataMessage.php:47-56`) pretty-prints the whole manifest, chunks included:

```php
return self::MARKER.' '.$manifest->name()."\n". self::FENCE."\n".$json."\n".self::FENCE_END;
```

`uploadInline()` posts the manifest **after** the chunks (StoreService.php:1350-1371), so on a newest-first search the manifest is the newest message matching that hex — and `limit=1` returns it. `$entries[0]` is then the manifest row, whose `fetch` calls `downloadDocument()` → `RuntimeException('message carries no downloadable document')`.

- **Why tests don't see it:** the fake stores a text message's searchable name as `self::firstLine($text)` (`tests/Support/FakeStoreApi.php:301`) — `"TFSTORE1: q3.zip"`, with no JSON. Production's `messageName()` (TelegramStoreChannel.php:998-1000) returns the **full text**. The fake models the wrong searchable surface.
- **Confidence: medium.** The shadowing is structural and provable from the code; the only unverified input is Telegram's result ordering/limit behaviour.
- **Ordering note:** this is currently *masked* by finding #1 — fix #1 alone and this becomes the next crash on `get()`.

---

## 5. HIGH — `putFromJob()` ignores the job's `account_id`: a payload for account B is executed against account A

**`src/Teleframe/Store/StoreService.php:186-226`** and **`src/Laravel/Console/TstoreCommand.php:379`**

```php
$queue->consume(static fn (array $payload): mixed => $service->putFromJob($payload), $max);
```

`$service` is one account-scoped `StoreService` (from `TELEFRAME_TSTORE_ACCOUNT`). `putFromJob()` reads `$job->bucket`, `$job->name`, `$job->mode`, `$job->sourcePath`, `$job->size` — and **never compares `$job->accountId` to `$this->accountId`**. Nothing else in the file consults it either (`UploadJob::fromArray()` only type-checks it).

- **Trigger:** two hosts/accounts sharing `tstore.upload` (the whole point of the AMQP driver). A job enqueued by account 9 is consumed by the account-5 worker: the bytes are uploaded into **account 5's** bucket channel, and the object row is written to **account 5's** index under account 9's bucket/name. Account 9 gets nothing; account 5 gets a row it did not write.
- **Confidence: high** on the code. The SyncUploadQueue path is safe by construction (same process, same service), which is why this is AMQP-only — and the AMQP path is the one the driver exists for.

---

## 6. MEDIUM — upload is not atomic with the index write; a failure between them orphans Telegram objects permanently

**`src/Teleframe/Store/StoreService.php:1350-1384`**

Chunks → `putMessage(manifest)` (1371) → `upsertObject` (1382), with no transaction and no compensation.

- **Failure after the chunks, before the manifest:** every chunk document is in the channel with no manifest. Retrying re-posts them under the *same content-derived names* (raw) but as **new message ids** — so N attempts leave N copies. `putChunk()` (TelegramStoreChannel.php:400-429) never de-duplicates.
- **Failure at1382** (DB down, deadlock): chunks **and** a valid manifest are in Telegram, no index row. Under the shipped default (`ReferencePolicy::retainLocal()`) `exists()` returns `false` (StoreService.php:274-278 — `remoteManifestFor()` returns null without touching the wire) while the bytes are there. Nothing in the package reconciles this: `syncRegistry()` only walks dialogs/buckets, and there is no object-refill command. It is orphaned forever.
- **Confidence: high.** I looked for a sweeper (`StorePruneActivity` is cache eviction only — `prune()` → `$cache->evict()`, StoreService.php:1059-1062) and found none.

---

## 7. MEDIUM — `put(..., MODE_SEALED, queued: true)` is accepted, then guaranteed to dead-letter 3×, and leaks its temp file every time

**`src/Teleframe/Store/StoreService.php:144-167`**, **`UploadJob.php:105` / `:137-143`**, **`StoreService.php:223`**

`put()` validates that sealed ⇒ passphrase, then hands the job to an async queue. `toArray()` sets `has_passphrase => true`; on the worker `UploadJob::fromArray()` throws unconditionally:

```php
if ($mode === 'sealed' && self::declaresPassphrase($payload)) {
    throw new InvalidArgumentException('sealed upload jobs cannot ride the queue: …');
}
```

That throw happens at `StoreService.php:188`, i.e. **before** the `@unlink($job->sourcePath)` at 223. So for a bytes/stream source (materialized by `materializeSource()`, line 1290) the temp file is **never** unlinked, while `consume()` requeues twice and then dead-letters.

- **Trigger:** `TStore::put($b,'secret.bin',$bytes, ObjectManifest::MODE_SEALED, 'pw', queued: true)`. Returns `['queued'=>true,'job'=>'42']` — a success — then 3 broker round-trips, a DLQ entry, and a permanent copy of the plaintext in `sys_get_temp_dir()`. There is no up-front refusal in `put()`.
- **Doc status:** `docs/store.md:60-67`'s "temp file is unlinked only after a successful upload" is **literally true** — but for this path the job can never succeed, so the doc's "If you find temp files accumulating, you have a genuinely failing upload path" frames an unconditional leak as a diagnostic signal.
- **Confidence: high.**

---

## 8. LOW — `enqueue()` returns the account id as the "job id"

**`src/Teleframe/Store/AmqpUploadQueue.php:107-113`**

```php
return (string) ($payload['account_id'] ?? '');
```

`put()` surfaces it as `['queued' => true, 'job' => $jobId]`. Every job on an account returns the same id, so a caller cannot correlate, cancel, or deduplicate a queued upload. (`SyncUploadQueue.php:27` does the same but says so in a comment — "sync path identifies by account/target" — which is defensible inline and not defensible across a broker.)

## 9. LOW — `putFromJob()` trusts the payload's `size` against the file, so a changed source is silently truncated

**`src/Teleframe/Store/StoreService.php:204-212`** passes `$job->size` (from the payload) while `$handle` is the on-disk file, with no `filesize()` cross-check. If the source shrank, `ChunkPlanner::readPart()` throws (loud, correct). If it **grew**, the object is silently truncated to the original size: the chunk hash, the whole-object hash and `assertAssembledHash()` (1733-1746) are all computed over the truncated prefix, so every check passes and the caller gets a valid-looking short object. Contrast `resolveSource()` (1226-1255), which always stats.

## 10. LOW — `docs/store.md:129-131` describes a content-hash fill that no code performs

The doc says content `sha256` "stays lazily `null` until bytes are pulled through the cache". No writer ever writes a non-null `content_sha256`: `TelegramTier::durableMediaFor()` **computes** it (`TelegramTier.php:209`, `hash('sha256',$bytes)`) and `StoreService::cacheMediaRow()` (1131-1139) then writes `$live['row']`, which is `mediaRowFromDocument()` (TelegramTier.php:307-317) — a row with **no `content_sha256` key** at all. The expensive verified hash is discarded, and the next reclaim pays the full download again. The consequence (`drop-local-after-index` refusing everything) *is* honestly documented at `ReferencePolicy.php:123-130`, so this is a doc/code divergence on the mechanism, not a hidden safety hole.

---

## RULES OUT

- **Chunk names are content-derived and verified on every read.** `uploadOneChunk` (1400-1415) hashes before naming (`rawChunkSha`), and `fetchChunkPlain` (1500-1542) verifies wire-then-plaintext sha for raw and sealed, then `get()` runs `assertAssembledHash()` over the reassembly. A source file swapped between the hash pass and the upload pass yields a *loud* `chunk N sha256 mismatch`, not silent corruption.
- **A stale/edited `content_sha256 => null` media row cannot authorise a deletion.** `reclaimLocal` (658-923) checks `(a)` identity, `(b)` addressability, `(c)` remote freshness under the cold posture, and `(d)` content; `$expected = $contentHash ?? $declared ?? $asserted` is null for such rows → `REASON_NO_CONTENT_PROOF` (864-874). I specifically looked for a path that serves bytes off a `null`-hash row without re-verification and found none — `publishByReference` (487-508) re-publishes by reference only, never returning bytes.
- **Cache hits are verified before serving.** `MemoryHotCache::get` returns `string|false`, and `fetchChunkPlain:1506` re-hashes the cached bytes against the manifest's per-chunk expectation before use.
- **`allowCachedPlaintext` cannot leak a sealed object without a passphrase** — `assertManifestAuthenticated()` (1713-1724) throws first on a sealed manifest with a null key, on both `get()` and `verify()`.
- **No byte/counter corruption is possible.** The store tables (`2026_09_20_000100_create_tf_store_tables.php`) carry no counters, and no code path does read-modify-write on a shared numeric column.
- **Requeued uploads are name-idempotent for raw mode** — the chunk name is re-derived from the content hash, so a retry does not allocate a new name (it does duplicate the *message*; see #6).
- **Dead-letter durability and unlink-on-success are as documented.** `dispose()` (153-178) makes the disposition durable before the ack and rethrows rather than acking a lost job; `@unlink` happens only after `uploadInline()` returns (`StoreService.php:223`); `materializeSource` cleans up on write failure (1315-1320) and `discardJobSource` cleans up on enqueue failure (1274-1281). The one hole is #7.
- **`UploadJob::fromArray()` confines the path before any open/unlink**, `realpath`-containment against registered roots (`UploadJob.php:176-196`), and refuses sealed payloads loudly — no passphrase on the wire, no arbitrary-path read.
- **Manifest parsing is strict**: `ObjectManifest::fromArray` validates hex64 sha/wire/mac, requires contiguous `n` from 0 (`assertChunkOrder`, called at 200), and rejects reordering — which is the one corruption per-chunk checks would otherwise accept.
- **`EloquentStoreIndex` vs `MemoryStoreIndex` divergence on partial upserts is fail-closed**: Eloquent leaves absent columns intact, Memory drops them; every reader uses `?? null`, so `content_sha256` reads as null either way.

**Caveats on method:** no command touched the broker, a database, or Telegram; all conclusions are from reading. I did not modify any file. Confidence labels above reflect what refutation I could and could not perform; #4 and #3 rest on `messages.search` substring/ordering semantics that I could not exercise against a live account.
