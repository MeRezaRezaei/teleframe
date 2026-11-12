READ-ONLY audit of the hot-cache layer in PHP package /home/me/Documents/projects/teleframe. Work dir: that repo.

SCOPE (read these, do not sweep the repo):
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Cache/MemoryHotCache.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Cache/HotCacheContract.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Cache/NullHotCache.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Cache/EvictionPolicy.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php (grep for cache, hotCache, put, get, fetch, miss, negative, invalidate, evict)
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Index/MemoryStoreIndex.php and Index/EloquentStoreIndex.php (grep for cache/invalidate)

ANSWER, each claim with file:line:
1. CACHE KEY: find every cache-key construction. Does the key include something that ACTUALLY VARIES (object id / etag / generation / size / seal nonce / bucket) so two distinct objects cannot collide? Or is it a constant / a low-entropy prefix? Give the exact key format and where it is built (file:line). Can two different objects produce the same key?
2. HIT TRUST: on a cache HIT, is sha256 of the cached bytes re-verified against the manifest/index, or is the entry returned as-is? file:line. If a poisoned/stale entry is inserted (via a bug or a shared cache), can a caller read the WRONG bytes and believe them correct? Name the exact call site.
3. NEGATIVE CACHE: is there a "not found" cached? If yes file:line — can it serve "not found" for an object that LATER appears (i.e. permanently mask a newly-created object)? Is there any invalidation/TTL on that negative entry?
4. Write-through or write-behind: is the cache populated on WRITE and on READ, or only one? Is it invalidated on overwrite/delete/prune? Any path that mutates an object without invalidating its cached entry (stale-serve correctness bug)? file:line.
5. Is the cache process-local (in-memory, per-worker) or shared? Consequence for multi-worker/multi-daemon consistency.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write, edit, create, delete any file. No git add/commit/push/checkout/stash. Do not touch AGENTS.md.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX — do not propose regex fixes there.
- Session strings/passphrases/key material are SECRETS: never print a real value, never read .env, never write a passphrase anywhere.
- Do NOT run the full test suite or `composer verify`. Do not start S3, any background process, socket, or network call.
- EVERY command must have a real timeout, e.g. `timeout -k 5 30 grep ...`.
- Never ask a question — decide and report.

If a suspicion clears at the call site, SAY SO explicitly (a false positive avoided is a result).

REPORT FORMAT: numbered 1-5, each bullet `file:line` + verdict OK/HIGH/CRITICAL. Then one line: NUGGETS. No praise, no narrative. Be terse.

I'll read the scoped files.

Now StoreService and the indexes.

## 1. CACHE KEY
- `src/Teleframe/Store/Cache/MemoryHotCache.php:143-146` — key = `"{bucket}/{objectSha}/{chunkN}"`; MinIO twin `src/Laravel/Store/MinioHotCache.php:198-201` identical.
- `objectSha` is supplied from `StoreService.php:1500` (`$manifest->sha256()`, whole-object content hash). Not constant, not low-entropy. **OK** — two distinct objects collide only if byte-identical content, in which case serving the shared entry is correct.
- Absent from key: `accountId`, peer, mode, salt. Benign — content-addressed, cached value is plaintext and identical for identical content. **OK** (cleared: no cross-account poisoning, because bytes are content-determined).

## 2. HIT TRUST
- `src/Teleframe/Store/StoreService.php:1506` — every hit re-hashes: `hash('sha256',$cached) === $chunk['sha256']`, else falls through to Telegram. Whole-object check at `:256` + `:260` → `assertAssembledHash` `:1733-1746`. **OK** — a poisoned/stale entry is silently discarded, never served; the exact call site is `:1506` returning `:1507`.
- Only gap: a poisoned entry is dropped *silently* (no log, no counter) and costs a full remote refetch each call. **LOW** (observability, not correctness).
- Sealed plaintext gate `:1504-1505` with `allowCachedPlaintext` default `false` (`src/Laravel/Providers/TeleframeServiceProvider.php:794`). **OK**.

## 3. NEGATIVE CACHE
- None. `exists()` `:272-279` and `manifestSourceFor()` `:1637-1657` never cache a "not found"; a miss throws `:1650` and is re-resolved next call. `cacheManifestRow` `:1209` caches positive rows only. **OK** — no permanent masking of a later-created object.
- Related-but-distinct: a present local row permanently wins over a newer remote manifest (`:1630-1645`) by design; that is the index, not the hot cache.

## 4. WRITE-THROUGH / INVALIDATION
- **Read-fill only.** `uploadInline` `:1333-1385` uploads and upserts the index at `:1382` but never calls `cache->put`; `put()` `:129-185` likewise. **OK** for correctness, wasteful: first read after any write re-downloads every chunk.
- Delete invalidates: `:374` `cache->forget($bucket, $manifest->sha256())`. Prefix sweep `MemoryHotCache.php:86-91`. **OK**.
- Overwrite (same name, new content) computes a **new** sha → new key; old entry is orphaned but never served. No stale-serve path exists. Budget leak only, cleared by byte-budget eviction. **LOW**.
- TTL is **not enforced on read**: `get()` `:38-49` has no age check; `EvictionPolicy.php:34` TTL branch runs only inside `evict()`, and `collectEvictable()` `:140` deliberately passes `ttl=0`. So `cache_ttl_seconds` is not a read-path bound — entries serve until `prune()` (`:1059-1062`, callers `src/Laravel/Console/TstoreCommand.php:361`, `src/Teleframe/Store/Schedules/Worker/StorePruneActivity.php:102`). **HIGH** (spec deviation; not a correctness bug since content-addressed).
- `put()` throws on oversize entry `:54-58` — an oversized chunk makes the read path throw `InvalidArgumentException`, not degrade to a miss, contradicting the contract's "failure-tolerant = miss" (`HotCacheContract.php:11-13`). **HIGH**.

## 5. SHARED OR PROCESS-LOCAL
- `MemoryHotCache` is process-local, per PHP worker (in-heap `$entries` `:25`). Not shared.
- **HIGH**: bound with `bind()`, not `singleton()`, at `src/Laravel/Providers/TeleframeServiceProvider.php:657` → a fresh empty cache per resolve, so the tier is effectively a no-op inside a long-lived worker. Should be `singleton()`.
- Multi-worker/multi-daemon: each worker keeps its own heap and its own `maxBytes` budget → aggregate memory = workers × 64 MiB default, and `stats()` `:109-117` reports per-process only. The MinIO tier is the only shared one, and its `evict()` (list-then-delete, no lock) races across daemons: concurrent sweeps can both select the same keys and double-count `bytes`, over-evicting. **HIGH** for MinIO under multi-daemon; **MEDIUM** for memory tier.

**NUGGETS:** keys are content-addressed (collision-free) and every hit is re-hashed (poison-proof) — the two headline risks are clean; the real defects are a non-singleton cache binding, TTL never enforced on read, oversized-put throwing instead of degrading to a miss, and read-only fill.
