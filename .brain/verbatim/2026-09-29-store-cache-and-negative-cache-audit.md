READ-ONLY AUDIT. You must make ZERO file edits, ZERO git index/history operations, ZERO fixes. You only read, search, and reason. If you are tempted to fix something, write it in your report instead.

CHILD LEVEL: L2. You own EXACTLY ONE audit domain and nothing else. You MUST NOT re-plan, MUST NOT widen into neighbouring domains, and MUST NOT spawn any subagents. Your output is a findings report, not code.

REPO: /home/me/Documents/projects/teleframe (git branch main, read-only).
SCOPE: src/Teleframe/Store/** , depth <= 5 hops. Related tests under tests/Store/, tests/Laravel/Store/, and any Redis-cache usage the Store calls into.
Tools preference: use `graphify query "<question>"` (binary at /home/me/.local/bin/graphify, graph in graphify-out/) BEFORE deep manual reading. Then read the actual source to confirm.

YOUR DOMAIN: CACHE + POISON / NEGATIVE CACHE RISK
Audit for, with concrete proof:
1. Cache key construction: does every input that changes the output go into the key? Look for missing components (account id, tenant id, chat id, message id, file/size/type, content hash, method/version, quality/size variant, presence flag, api credentials, region/DC, language, encryption version). Two different logical objects colliding on one key is the worst finding in this domain.
2. Cache trust: is anything read from cache and used WITHOUT verifying it (no signature/mac/hash check, no namespace or ownership check)? Can a poisoned or cross-tenant value be served?
3. Negative caching: is a failure/empty/miss/not-found/exception outcome cached? For how long? Can a transient failure or a permission denial get pinned as a legitimate empty result, so later correct reads never happen?
4. TTL / expiry: missing TTL (forever), TTL that ignores content volatility, TTL refreshed on read (sliding), TTL not refreshed on write (stale-forever), or non-monotonic expiry.
5. Stampede: N concurrent misses all doing the expensive work with no lock/single-flight/coalescing.
6. Cache correctness across a write: is the cache invalidated or updated on write/delete? Is invalidation best-effort (swallowed exception) so stale data survives silently?
7. Inconsistency: some paths read through the cache and some bypass it, producing divergent answers for the same logical request.

HARD CONSTRAINTS
- ZERO regex rule: `preg_*()` and regex are BANNED in `src/Teleframe/**` and `src/Core/**`. Any fix you propose must not use regex. string functions / sscanf / TL tokenizer are the allowed idiom.
- Never read, print, or reference real secrets, `.env`, keys, passphrases, or session strings. Tests you propose must use dummy values.
- Never propose editing `@generated` files.
- Every command you run MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration (e.g. `timeout -k 5 30 git status`). Exit 124 is a named failure, report it, do not silently retry in a loop.
- Do NOT run the full test suite, do NOT run `composer verify`. You may run AT MOST ONE focused test file: `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`. No sockets, no network, no Telegram/S3 calls, no background processes.

OUTPUT FORMAT — report exactly these sections and nothing else:
## CRITICAL
## MEMORY
## HIGH
## TOY-SIZED-ONLY      (findings that are real but only matter for objects/inputs no real system produces)
## FALSE POSITIVES AVOIDED   (things that LOOK like bugs on first read but are actually correct — with why)
## DEAD                (dead code, unreachable branches, unused public methods, callers that no longer exist)
## NUGGETS             (genuinely good, non-obvious design or test ideas worth keeping)

For EVERY finding under CRITICAL / MEMORY / HIGH you MUST give:
- `file:line` for the exact line(s) (read the file, do not guess)
- the mechanism, in plain terms
- a CONCRETE triggering input/state that exercises it
- why existing tests do not catch it (or that no test exists)
- rank it by blast radius x likelihood x cheapness
- a fix proposal in prose (NO code edits, NO regex)

If you find nothing in a section, write "none found" under that heading. Do not pad sections. Evidence over speculation: if you cannot cite a line, it does not go in CRITICAL/MEMORY/HIGH.
## NUGGETS

I'll start with graphify, then read the source.

Evidence gathered; I ran live probes (no files edited).

## CRITICAL

**1. A read of any object larger than `cache_max_bytes` throws — the object becomes unreadable. Default config makes this fire for every object over 64 MiB.**

- `src/Teleframe/Store/Cache/MemoryHotCache.php:54-58` — `put()` throws `InvalidArgumentException` when `strlen($bytes) > $this->maxBytes`.
- `src/Teleframe/Store/StoreService.php:1524` and `:1540` — `fetchChunkPlain()` calls `$this->cache->put(...)` **unguarded**, on both the raw and the sealed branch, after the bytes were already fetched and verified.
- `src/Laravel/Providers/TeleframeServiceProvider.php:660` and `src/Laravel/config/teleframe.php:537` — shipped default `cache_max_bytes` = `67108864` (64 MiB), and `cache` default is `memory` (`:536`), i.e. `MemoryHotCache`, the throwing tier.
- Chunk cap is 1.953 GiB free / 3.906 GiB premium (`src/Teleframe/Store/ChunkPlanner.php:52-55`), so a single chunk can be up to ~2 GiB — an order of magnitude above the default budget.

Mechanism: the cache is a *best-effort* tier everywhere else in this class (every Minio failure is swallowed and read as a miss), but `MemoryHotCache::put()` is the one place it throws, and the caller does not treat it as optional. So a cache-capacity condition is promoted into a data-availability failure of the object store itself.

Concrete trigger (reproduced live, no files written):
```
MemoryHotCache(ttlSeconds: 600, maxBytes: 67108864)   // the shipped defaults
put a 100 MiB object, then get() it
=> GET THREW: InvalidArgumentException: hot cache entry 104857600 bytes exceeds the 67108864 byte budget
```
`teleframe:tstore get media-pool/big.bin` on any install that never raised `TELEFRAME_TSTORE_CACHE_MAX_BYTES` fails this way for every object > 64 MiB — precisely the large files the module exists to hold.

Why tests miss it: every Store test constructs the cache with a budget far above its fixture size (`tests/Store/StoreServiceTest.php:47` — `maxBytes: 4 MiB` against byte-string fixtures; `tests/Store/ColdCopyReadTest.php:75` likewise). The largest fixture in the suite is 500 KB (`StoreServiceTest.php:228`). `MemoryHotCacheTest.php:168` *does* assert the throw, but only at the cache unit level, with no test asserting that `StoreService::get()` survives it.

Rank: blast radius = the entire read path for large objects; likelihood = certain on the default config; cheapness = high (a try/catch, or a skip-put when the entry cannot fit).

Fix proposal (prose): `fetchChunkPlain()` should treat an oversized cache entry exactly like a down gateway — attempt the put inside a guard that swallows a cache-capacity rejection (and only that), since the bytes are already in hand and verified. Alternatively `MemoryHotCache::put()` could decline (return without storing) rather than throw, keeping loud rejection for direct unit callers. Either way, add a `StoreService` test that puts an object larger than the cache budget and asserts `get()` still returns the exact bytes.

## MEMORY

**2. Shipped `cache_ttl_seconds` is not enforced on the read path — entries live until an explicit sweep, and a read slides them forward forever.**

- `src/Teleframe/Store/Cache/MemoryHotCache.php:38-49` — `get()` returns the entry with no `ctime + ttl` comparison; it only refreshes `atime` (`:46`).
- `src/Laravel/Store/MinioHotCache.php:40-56` — same shape: `get()` never compares `ctime` to the TTL; it just re-stamps the sidecar.
- `src/Teleframe/Store/Cache/MemoryHotCache.php:126-141` — the docblock is explicit that put-time budget enforcement passes `ttlSeconds: 0` "so a put never silently ages entries out"; expiry is delegated entirely to `evict()`.
- Expiry therefore only happens in `evict()`, reached only via `StoreService::prune()` (`:1059-1062`) ← `teleframe:tstore prune` ← the `tstore-hot-cache-prune` schedule, whose publisher default is `null` (`src/Laravel/config/teleframe.php:~582`, `tstore.schedules` default `null`).

Reproduced live: a `MemoryHotCache(ttlSeconds: 10)` entry read at t+5000 (5× the TTL) is still returned, and `stats()` still counts it. The atime refresh means the LRU arm of `EvictionPolicy` (`src/Teleframe/Store/Cache/EvictionPolicy.php:43-52`) can never retire a hot entry either.

Trigger: a default install with `tstore.schedules = null` (the default) never expires a single cache byte; the only bound is `cache_max_bytes`, and for the Minio tier the sidecar `atime` is rewritten on every read (`:53`) so the same holds there.

Why tests miss it: `MemoryHotCacheTest.php:113` and `:127` test TTL expiry through `evict()` directly, and `StoreServiceTest.php:216` drives expiry through `prune()`. No test asserts that a read alone respects the TTL — because it does not.

Rank: blast radius = unbounded cache growth on the default config, plus a config key that reads as an expiry guarantee and is not one; likelihood = certain; cheapness = high.

Fix proposal: either check `ctime + ttl` inside `get()` in both tiers (an expired read is a miss, and `EvictionPolicy` stays the sweep's job for byte pressure), or rename/re-document the key as a sweep-interval hint and make the shipped prune schedule non-null by default. Not both — the current state promises one and implements the other.

## HIGH

**3. A cold-posture remote manifest is written into the truth tables permanently and thereafter treated as trusted local truth — including manifests authored by a stranger who can post in the bucket channel.**

- `src/Teleframe/Store/StoreService.php:1209-1220` — `cacheManifestRow()` upserts the remote manifest into `tf_store_objects` with **no TTL, no provenance marker, and no invalidation** other than an explicit `delete()` (`:375`).
- Called from `:1086` (`remoteManifestFor()`, behind `exists()`/`size()`) and from `manifestSourceFor()` at `:1650-1653`.
- `src/Teleframe/Store/StoreService.php:1637-1645` — the trust docblock states the ordering rule: "A local row is not attacker-writable; a TFSTORE1 message in a bucket other people can post in IS. So a row that is present stays authoritative." After one cold read, an attacker-authored row *is* a local row, and the asymmetry the comment relies on is gone permanently.
- Raw manifests carry no MAC by design (`:1690-1694`, and the `assertAssembledHash` comment at `:237-242`), so the whole-object sha256 is self-declared by whoever wrote the message.

Trigger: under `reference_policy = cold-remote-authoritative`, an outsider who can post in the `teleframe-store:<bucket>` channel plants a `TFSTORE1 media-pool/report.pdf` manifest plus a matching document. One `exists()`/`get()`/`size()` on the host caches that row. From then on the host serves the attacker's bytes for that name indefinitely, with no re-consult of the wire, and the row is indistinguishable from a locally uploaded one.

Why tests miss it: `tests/Store/ColdCopyReadTest.php` and friends exercise the *benign* cold path (a manifest this test itself wrote). No test writes a manifest from a simulated foreign post and then asserts a second read is re-validated. Note the module already solved exactly this asymmetry for `tf_store_media` (see the deliberate `content_sha256: null` at `:991` and the reasoning at `:933-951`) — the object table never got the equivalent treatment.

Rank: blast radius = content substitution on a named object, permanent, and it silently disarms an explicitly documented trust boundary; likelihood = requires a shared/foreign-postable bucket channel, which `assertTargetSealPolicy` (`:1587`) shows is a supported deployment; cheapness = medium (a provenance column plus a revalidation interval, or refusing to write rows that carry no MAC into the truth table).

Fix proposal: stamp remotely-resolved object rows with a resolver marker and a resolution timestamp (the media table's `indexed_at_unix` at `:1137` is the existing idiom), and have `manifestSourceFor()` re-consult the tier when the row it is about to trust carries that marker and is older than a configured freshness window. At minimum the trust comment at `:1637-1645` must stop claiming local rows are unconditionally non-attacker-writable, because after this cache write they are not.

**4. No single-flight on the chunk read path — N concurrent misses all perform the expensive Telegram fetch and the expensive cache write.**

- `src/Teleframe/Store/StoreService.php:1498-1543` — `fetchChunkPlain()` does `cache->get()` → (miss) → `findMessagesByName` → `fetch` → verify → `cache->put()`, with no in-process memo, no lock, no coalescing.
- The Minio tier makes this cross-process: `src/Laravel/Providers/TeleframeServiceProvider.php:675-683` points every worker at one bucket `teleframe-tstore`, and each miss costs a `getObject` + a `putObject` for the sidecar (`MinioHotCache.php:45`, `:53`).

Trigger: a `tstore get` of a cold multi-chunk object from N workers (or N concurrent HTTP requests through the same process). All N miss, all N download the full object, all N verify, all N `put`.

Why tests miss it: `tests/Store/StoreServiceTest.php` is single-threaded by construction; no test measures fetch counts under concurrency.

Rank: blast radius = Telegram bandwidth/rate-limit and gateway write amplification; likelihood = high on any multi-worker host; cheapness = medium.

Fix proposal: a per-`StoreService` in-process memo of `bucket/sha/n → verified plaintext` (bounded by a small count or the cache budget) so a burst inside one process collapses to one fetch; cross-process coalescing would need a lock key at the gateway level, which the `HotCacheContract` does not currently expose.

## TOY-SIZED-ONLY

- **Cache key omits `accountId`** — `MemoryHotCache.php:143-146` and `MinioHotCache.php:198-201` build `bucket/objectSha/chunkN`. With one shared MinIO bucket and one channel-title-derived bucket namespace (`ChannelRegistry::PREFIX_STORE`, `src/Teleframe/Store/ChannelRegistry.php:39`), two accounts using the same bucket name and the same content map to one key. Because the key is content-addressed the bytes are identical, so nothing leaks; the only effect is mutual eviction. It becomes a real finding only if the cache is ever used for anything not content-addressed.
- **`HotCacheContract::touch()` has no production caller.** `MemoryHotCache.php:70`, `MinioHotCache.php:71`. Only tests call it (`tests/Store/Cache/MemoryHotCacheTest.php:69`). Dead-ish public surface.
- **`NullHotCache` is unreachable in production** — `src/Teleframe/Store/Cache/NullHotCache.php:12`. The provider builds `memory`/`minio` and throws otherwise (`TeleframeServiceProvider.php:663-673`); nothing binds the null object. Its docblock ("the default binding when `tstore.cache` is unconfigured", `:8-10`) contradicts the code, which defaults to `memory`.

## FALSE POSITIVES AVOIDED

- **Sealed plaintext in the cache is a cross-tenant leak — it is not, and the gate is real.** `StoreService.php:1504-1505` refuses to serve a cached sealed chunk unless `allowCachedPlaintext` is on or a key was derived from a passphrase; the provider hardwires `allowCachedPlaintext: false` (`:794`). The cache key is the *plaintext* whole-object sha256, so two accounts with identical content share an entry — but the bytes are the same bytes they already legitimately hold.
- **`MinioHotCache`'s blanket `catch (\Throwable)` is correct, not swallowed invalidation.** Every swallow (`:46`, `:66`, `:92`, `:113`, `:137`, `:151`, `:193`) is on a path whose contract is explicitly "a down gateway reads as a cold miss" (`:19-21`, `S3GatewayContract.php:15-17`). A delete that fails to reach the gateway leaves a cached chunk behind, but the chunk is content-addressed and re-verified against the manifest on the next read (`StoreService.php:1506`), so a surviving entry is a performance fact, never stale data.
- **`MemoryHotCache::forget()`'s prefix scan is not an over-deletion.** `:86-91` matches `bucket/sha/`, and a sha256 is fixed-length hex, so no shorter sha can be a prefix-extension of another within the same bucket.
- **`EvictionPolicy`'s `now >= ctime + ttl` is not off-by-one-wrong.** `:34` is inclusive at the boundary and the policy is a pure function with its own tests (`tests/Store/Cache/EvictionPolicyTest.php`).
- **`atime` refresh on read is not a sliding TTL by itself** — TTL is measured from `ctime`, which `put()` (`:65`) and `MinioHotCache::put()` (`:65`) reset, and which `writeMeta` preserves (`:150`). The sliding-expiry problem is finding #2's *absence* of a TTL check, not a sliding `ctime`.

## DEAD

- `HotCacheContract::touch()` / `MemoryHotCache::touch()` / `MinioHotCache::touch()` — no production caller (see TOY-SIZED-ONLY).
- `NullHotCache` — never bound; the provider's unknown-driver branch throws instead.
- `NullHotCache`'s and `HotCacheContract`'s docblock claim it is the unconfigured default; `src/Laravel/config/teleframe.php:536` and `TeleframeServiceProvider.php:662-663` default to `memory`.

## NUGGETS

- **The content-addressed key is a genuinely good design and I tried hard to break it.** `bucket/sha256/n` means a poisoned or cross-account entry cannot make `get()` return wrong bytes: `StoreService.php:1506` re-hashes every cache hit against the manifest's chunk sha, and `:260` re-hashes the assembled whole against the object sha. Cache poisoning degrades performance, never correctness. Worth stating in the contract docblock so a future key change does not quietly remove the guarantee.
- **`MinioHotCache`'s metadata-free gateway seam is well handled.** Splitting `{atime, ctime}` into a `.meta` sidecar (`:203-206`) keeps `S3GatewayContract` at four trivial methods, and the `isDataKey` filter (`:208-211`) means the sweep never counts its own sidecars. The `readMeta` "missing or corrupt sidecar ⇒ treat as fresh" fallback (`:166-180`) is the right bias: a lost sidecar ages an entry out early rather than evicting live data.
- **The put-time/TTL split is a considered decision, not an oversight** (`MemoryHotCache.php:126-129`) — worth preserving in any fix for finding #2; the reasoning about not aging entries out from under a caller mid-fill is sound.
- **The `allowCachedPlaintext` gate is the cleanest piece of cache-trust design in the module** and deserves a test that names the threat it prevents: "a sealed chunk is never served from cache without a key derived from a passphrase." No such test exists today.
