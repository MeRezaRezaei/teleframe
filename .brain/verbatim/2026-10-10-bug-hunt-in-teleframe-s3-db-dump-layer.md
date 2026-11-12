You are an L3 read-only bug-hunt subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these is a total failure:
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. READ ONLY.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to a database, NEVER write to S3. NEVER write to Telegram.
- NEVER read `.env` contents and NEVER print any real access key, secret key, or passphrase. Redact literals.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure you must report.
- Use Read / Grep / Glob tools rather than cat/grep/sed where possible.

YOUR SLICE (only these files, plus whatever they call into):
- src/Laravel/Store/S3DurableVault.php (663), MinioHotCache.php (221), AwsSdkS3Gateway.php (134)
- src/Laravel/Store/EvictionPolicy.php (if present — glob for it)
- src/Teleframe/Store/Backup/PostgresDumper.php (320), MysqlDumper.php (315), DatabaseTarget.php (150), DatabaseRestorer.php (400), DumpWorkspace.php (139), DatabaseBackupService.php
- src/Laravel/config/teleframe.php around lines 570-600 (hot cache TTL 600s, LRU 64 MiB defaults)
- src/Teleframe/Store/Cache/MemoryHotCache.php (for comparison of cache semantics)

HUNT FOR REAL DEFECTS, priority order:
1. DUMP CORRECTNESS — A FAILED DUMP CAPTURED AS SUCCESS IS THE HIGHEST-VALUE FINDING HERE. PostgresDumper.php lines ~11-14 mention a seekable tempfile. Trace the exact flow: does the code check the DUMPER'S EXIT CODE after the process runs? Is a non-zero exit detected, and what happens to the partial output file — is it uploaded to durable storage as if it were a complete dump? Find the precise place where a dump would be sealed/uploaded without an exit-code check, or where the check happens but the error is swallowed. Also check MysqlDumper.php for the same.
2. COMMAND INJECTION. DatabaseTarget.php / PostgresDumper.php / MysqlDumper.php: the dump filename/target appears config-provided or otherwise externally influenced. Is it ever passed through a shell (escapeshellarg / escapeshellcmd) or interpolated into a shell string? Find any unsanitised interpolation into a command line, and any config path that reaches it.
3. PARTIAL DUMP. If the process is killed mid-write (timeout, OOM, disk full), does the code detect the short/partial file — e.g. via the reported byte count, a marker, a re-read length check — or does it upload a truncated dump as complete?
4. S3 HOT CACHE. TTL 600s, LRU 64 MiB. Hunt for: (a) a cache STAMPEDE — N concurrent misses on the same key each issuing a full re-fetch with no single-flight/in-flight dedup; (b) a THUNDERING HERD when an entry expires or is evicted under load; (c) a SIGNED-URL whose expiry LONGER than the cache TTL, so a cached entry holds an expired URL; or conversely a URL that expires BEFORE the cache entry does (a cached dead link — this is the classic bug, check it explicitly by comparing the presign expiry against the cache TTL in config and code); (d) an eviction that unlinks a temp file while another reader still holds it.
5. RESTORE. DatabaseRestorer.php: does it restore into a live connection destructively (DROP before the dump is known good)? Does it verify the dump BEFORE destroying the target? Is there a window where a failed restore leaves an empty database?

METHOD — this matters as much as the findings:
- For every candidate defect, write a CONCRETE failure scenario with REAL values (real method names, real field names, real line numbers).
- Then actively try to REFUTE it by reading further. Many candidates die here. A survivor is a FINDING; a refuted one goes in RULES OUT with the guard that killed it.
- NEVER invent a defect. Uncertain candidates go out as SUSPECTED with explicit confidence and what you could not rule out.

RETURN FORMAT — a numbered list. For each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect, concrete trigger, confidence + what you refuted. Quote real code (short excerpts). Then "RULES OUT". A short honest list beats a long speculative one.

I'll start by reading the files in my slice.

Now the S3/cache files, plus a quick empirical check on `fwrite` short-write semantics.

Let me empirically test the dumper's `feof` drain logic, and check the hot-cache consumers for single-flight.

This looks significant — verifying the shared-bucket assumption precisely.

No files in the repo were touched. Scratch PHP went to `/tmp/codeg-acp` only. Report follows.

---

# FINDINGS

### 1. CRITICAL — `MinioHotCache::evict()` deletes durable **backup** objects from the shared S3 bucket

**`src/Laravel/Store/MinioHotCache.php:97-123`** (with `src/Laravel/Store/MinioHotCache.php:208-211`)

The hot-cache tier and the durable backup tier are bound to the **same `S3GatewayContract`, same bucket** — the config says so explicitly (`src/Laravel/config/teleframe.php:560-564`: *"They drive TWO consumers… the tstore hot cache **AND** the durable backup tier… the same gateway serves both"*), and the code confirms it:

- `src/Laravel/Providers/TeleframeServiceProvider.php:462-464` → `new S3DurableVault($setId, $app->make(S3GatewayContract::class), $passphrase)`
- `src/Laravel/Providers/TeleframeServiceProvider.php:717` → `new MinioHotCache($gateway, $ttl, $maxBytes)` — the identical binding, bucket `teleframe.tstore.s3.bucket` = `teleframe-tstore`.

`evict()` classifies an object as a cache entry purely by *suffix*:

```php
// MinioHotCache.php:208private static function isDataKey(string $key): bool
{
    return ! str_ends_with($key, '.meta');
}
```

Durable objects are `teleframe-backup/<setId>/chunks/<ciphertext-sha256>` and `teleframe-backup/<setId>/manifests/0000000000000001` (`S3DurableVault.php:616-629`). **Neither ends in `.meta`, so every backup chunk and every manifest is enumerated as a hot-cache entry.**

The TTL branch cannot save them: `readMeta()` on a chunk with no sidecar returns `['atime' => $now, 'ctime' => $now]` (`MinioHotCache.php:166-172`), so `ctime` is always fresh. So they survive `EvictionPolicy` line 34 and land in `$live`, with their real bytes added to `$bytes`.

The budget branch then eats them (`EvictionPolicy.php:43-53`): once the bucket total exceeds `maxBytes`, it sorts ascending by `atime` and deletes until back under budget. Backup objects carry `atime = now` (indistinguishable ties), so they are evicted once the genuine hot-cache entries are gone — and `drop()` calls `gateway->delete()` on them (`MinioHotCache.php:188-196`).

**Trigger:** `TELEFRAME_TSTORE_CACHE=minio` + `TELEFRAME_BACKUP_DRIVER=s3` + any `teleframe:tstore prune` (`TstoreCommand.php:360-362` → `StoreService::prune()` → `StoreService.php:1061` `$this->cache->evict()`) or the maintenance sweep. `cache_max_bytes` defaults to `67108864` (`teleframe.php:585`) and the backup chunk size is 4 MiB (`teleframe.php:465`, `TELEFRAME_BACKUP_CHUNK_SIZE`) — **the threshold is crossed at ~16 chunks.**

**Confidence: HIGH.** The only step I could not execute is a live `evict()` against a real bucket (no S3 access, and I am read-only) — the classification, budget and delete path is entirely static and unambiguous. Secondary damage: the byte-budget branch also evicts the *manifest* objects, and `findMessagesByName` documents that the chunk GC deliberately leaves manifests alone (`S3DurableVault.php:344-348`), so nothing ever reclaims the space.

---

### 2. HIGH — A "successful" dump is never checked for content: exit 0 with an empty/garbage spool is uploaded and recorded `status: ok`

**`src/Teleframe/Store/Backup/PostgresDumper.php:91-106`, `src/Teleframe/Store/Backup/DatabaseBackupService.php:122-167`**

The exit-code gate exists and works (see RULES OUT #1). The defect is what sits *behind* it: success is defined **solely** as `$exit === 0`. `DumpResult` carries `$bytes` (`PostgresDumper.php:99`), and nothing ever reads it:

```php
// DatabaseBackupService.php:128 — uploads $dumpResult->path unconditionally
$put = $this->store->put($this->bucket(), $objectName, $dumpResult->path, ...);
// ...then:
'status' => $report->queued ? 'queued' : 'ok',   // :165
$this->watchdog?->touch('backup');               // :176```

**Concrete trigger (argument injection from unvalidated config):** `StoreBackupServiceProvider.php:562-570` passes `database` through with no validation, and `DatabaseTarget::pgsqlArgc()` puts it in argv positionally with no leading-dash guard (`DatabaseTarget.php:140-143`):

```php
if ($this->database !== '') { $args[] = $this->database; }
```

A `teleframe.store.backup.database.database` value of `--help` (or any leading-dash token) makes `pg_dump` print its usage text to **stdout** — which the dumper faithfully pipes into the spool file (`PostgresDumper.php:181`), exits **0**, and the run ledger records as a healthy backup. The `tables` whitelist has the same shape: `--table=` is built by raw concatenation at `DatabaseTarget.php:145`.

**Trigger 2 (independently reachable, same outcome):** a `tables` whitelist naming a table that does not exist. `pg_dump` warns on stderr and exits **0** with a header-only dump. The dump is uploaded, the row says `ok`, and `watchdog->touch('backup')` fires — so the no-show watchdog reports the backup chain healthy while every subsequent dump contains no data.

**Confidence: HIGH** for the missing-content-assertion defect (it is unambiguously absent from the entire chain — I read `PostgresDumper`, `MysqlDumper`, `DatabaseBackupService`, `DumpResult`). **MEDIUM** on the specific `pg_dump` exit-0-for-unmatched-`-t` claim: I could not run `pg_dump` against a live server to confirm the exit code, so treat that particular vector as unverified. The leading-dash vector needs no server and is provable from the argv shape alone.

---

### 3. HIGH — The `memory` hot-cache tier is per-request under php-fpm, so the 64 MiB / 600 s budget never retains anything

**`src/Laravel/Providers/TeleframeServiceProvider.php:706` + `src/Laravel/config/teleframe.php:584-585`**

```php
$this->app->bind(TstoreCommand::HOT_CACHE_KEY, static function ($app) use ($config): HotCacheContract {
    ...
    if ($cache === 'memory') { return new MemoryHotCache(ttlSeconds: $ttl, maxBytes: $maxBytes); }
```

`bind()`, not `singleton()`. `StoreService` is a `singleton()` (`TeleframeServiceProvider.php:837`) that consumes it once at `:854`. Under the default php-fpm SAPI Laravel rebuilds the container per request, so **each request gets a brand-new, empty `MemoryHotCache`**. `TTL600` and `LRU 67108864` are configured and enforced, against a map that starts empty every time. Hit rate is structurally zero; every chunk read is a full Telegram round-trip.

The `minio` tier (`MinioHotCache`) is unaffected — it is backed by S3, so it does persist. The defect is specific to the `memory` default.

**Confidence: HIGH** on the binding scope (mechanically verifiable). **Explicitly qualified:** under a long-running SAPI (Octane, `teleframe:tstore work`, a queue daemon) the container and the singleton persist, so the cache *does* work there. This is a SAPI-dependent finding, not an unconditional one.

---

### 4. HIGH — No single-flight on the cache-miss path: N concurrent readers of one chunk each re-fetch the whole object

**`src/Teleframe/Store/StoreService.php:1498-1542`**

```php
$cached = $this->cache->get($bucket, $sha, $chunk['n']);          // :1501
if ($serveCache && hash('sha256', $cached) === $chunk['sha256']) { return $cached; }
$entries = ...->findMessagesByName($docName, 1);                  // :1513
$wire = (string) ($entries[0]['fetch'] ?? '')();                  // :1518
...
$this->cache->put($bucket, $sha, $chunk['n'], $plain);           // :1540
```

There is no in-flight dedup, no lock, and no reservation between the miss and the fill — `rg` for `lock` across `StoreService.php` returns only docblock prose, no lock primitive. I confirmed the two entry points (`:255` and `:1037`) call `fetchChunkPlain()` directly with no outer serialization.

**Trigger:** after `prune`/eviction, or on first access to a large object, N workers reading chunk `k` of the same object all miss together and each issues a full Telegram `findMessagesByName` + fetch + AEAD unseal. For a sealed object that is N× the decrypt work and N× the Telegram rate-limit consumption. Because the misses are triggered by eviction, this is self-amplifying: eviction causes the herd, and the herd's `put()` calls refill the cache the sweep just drained.

Aggravated for `minio`: every one of those misses also triggers `MinioHotCache::get()` → `writeMeta()` → an **S3 PUT on the read path** (`MinioHotCache.php:53`, `:147-154`).

**Confidence: HIGH** on the absence of dedup. I could not quantify the herd size — that needs a live concurrent workload.

---

### 5. MEDIUM — A transient S3 error during manifest slot claim silently leaks orphan manifests, and every later read fetches all of them

**`src/Laravel/Store/S3DurableVault.php:226-260`**

```php
$this->gateway->put($key, $stored);                       // :244
if ($this->gateway->get($key) === $stored) { ... return; } // :249
// else: loop to the NEXT sequence, leaving $stored orphaned at $key
```

If the read-back returns `false` (see finding #6 — the gateway collapses transport errors to `false`), this is read as "a concurrent writer beat me", so the loop takes the *next* sequence. **Our bytes stay at the abandoned slot.** After five such transients the method throws — but the orphans are already written.

Nothing reclaims them: `findMessagesByName()` deliberately leaves manifests out of the chunk GC (`S3DurableVault.php:344-348`), and `readManifests()` (`S3DurableVault.php:401-451`) lists **and `get()`s every manifest object on every call** to `getLatestManifest()`. So orphan count grows monotonically and read latency grows linearly with it.

**Confidence: HIGH** on the code path. The trigger requires S3 read flakiness, which I could not reproduce (no S3 access).

---

### 6. MEDIUM — `AwsSdkS3Gateway::get()` collapses every transport failure into "not found"

**`src/Laravel/Store/AwsSdkS3Gateway.php:61-75`**

```php
} catch (\Throwable) {
    return false;
}
```

A 500, a timeout, a DNS failure and a genuine miss are indistinguishable. Downstream this produces two **actively wrong diagnoses**:

- `S3DurableVault.php:178-180` → `"chunk {$hash} not found in backup set {$this->setId}"` for what is a network blip. The operator goes looking for a deleted backup.
- `S3DurableVault.php:256-259` → `"every candidate sequence was taken by a concurrent writer"` when the real cause is a flaky gateway. This is the message that sends someone hunting phantom writers (and, per finding #5, it is the message that accompanies the orphan leak).

The asymmetry is stark: `put()` and `delete()` propagate (`:77-92`) while `get()` swallows everything. `list()` propagates. Note `S3DurableVault`'s own docblock states the intent — *"a silently swallowed write is a backup that reported success and stored nothing"* (`:76-79`) — the read side was never held to the same rule.

**Confidence: HIGH** (pure code reading).

---

### 7. MEDIUM — No wall-clock deadline on the child-process loops in either dumper or the restorer

**`src/Teleframe/Store/Backup/PostgresDumper.php:175-205`**, **`MysqlDumper.php:170-200`**, **`DatabaseRestorer.php:191-239`**

```php
while (! $stdoutDone || ! $stderrDone) {
    ... fread ... fread ...
    if (! $stdoutDone || ! $stderrDone) { usleep(1000); }
}
```

No elapsed-time check anywhere, and no `proc_terminate()` on a deadline — `abortProc()` (`:217`) is only reached on a spool-write failure. A `pg_dump` that stalls (unreachable host, half-open TCP to a remote PG, a server that accepts and then stops reading) leaves this loop spinning **forever**, burning ~2000 `fread` syscalls per second on one core. There is no timeout wrapper in `DatabaseBackupService::backup()` either.

Consequence: the worker never returns, the spool file stays open and unlinked-never, and the watchdog is never touched — so the failure surfaces only as the *indirect* no-show alert, with the real cause (a hung child) absent from the log. The spool sweep is also unimplemented — `DatabaseBackupService.php:62-64` states *"a failed run owns no worker, so no tfbk-* file leaks (design §11 sweep is wave 3)"*, so a killed run leaks its spool too.

**Confidence: HIGH** on the absence of a deadline. The exact stall conditions I could not exercise.

---

### 8. MEDIUM — `MinioHotCache` has no put-time budget enforcement and never reclaims orphaned `.meta` objects

**`src/Laravel/Store/MinioHotCache.php:58-69` vs `src/Teleframe/Store/Cache/MemoryHotCache.php:51-68`**

`MemoryHotCache` is the class both docblocks name as the reference implementation, and it enforces the budget on every `put()`:

```php
// MemoryHotCache.php:67
$this->enforceBudget();
```

`MinioHotCache::put()` writes the object and returns. `maxBytes` is applied *only* by the explicit `evict()` sweep (`MinioHotCache.php:117`). If the sweep is not scheduled, the bucket grows without bound. `MemoryHotCache` additionally **rejects** an oversize entry loudly (`:54-58`); `MinioHotCache::put()` swallows the write in `catch (\Throwable)` (`:66-68`) — but note that swallow is only correct because MinIO accepts arbitrary sizes, so the entry is genuinely oversized and will never be served within budget. This is an asymmetry with the stated reference implementation, not a crash.

Second half of the same finding: `evict()` skips meta keys entirely (`if (! self::isDataKey($object['key'])) continue;` at `:102`), and `stats()` skips them too (`:132`). A `.meta` whose data object was removed out-of-band — an S3 lifecycle rule, or the finding #1 deletions — is never reclaimed, and the byte budget is blind to it.

**Confidence: HIGH.**

---

### 9. LOW — `DatabaseRestorer` performs no verification before feeding SQL to a live client, and is not wired into production

**`src/Teleframe/Store/Backup/DatabaseRestorer.php:79-148`**

It opens the source, fans it into `psql`/`mysql` over stdin, and checks the exit code (`:128`). It performs **no** pre-flight validation of the dump — no sha256 against the manifest, no syntax probe, no dry-run. Since `pg_dump --format=plain` emits `DROP TABLE` statements inline, a restore of a truncated object drops the target's tables and then applies only the surviving prefix, with no pre-check and no rollback.

**Two things I refuted about the severity of this, both of which matter:**

- The restorer itself never issues a `DROP` — it pipes bytes and lets the dump's own contents decide. The destructiveness is inherited from the dump format, not introduced here.
- `rg` for `DatabaseRestorer` across `src/` returns **only the class itself and one passing comment** (`PeerTargetRegistry.php:55`). There is no production caller, no console command, no provider binding. This is currently unwired shipped API, so the blast radius today is zero.

Given it is unwired and the guard's absence is a deliberate design choice ("mirroring the dumper's process seam"), I am reporting this as LOW — but it should be treated as a **required precondition before this class is ever wired**: a caller must verify the object's sha256 against the manifest before the first byte reaches the client. `S3DurableVault` already computes exactly such a value (`historyRow()` at `:463-496` exposes `restorable` / `missing_chunks`).

**Confidence: HIGH** on the absence of verification and the absence of a caller.

---

### 10. LOW — `MinioHotCache::get()` performs an S3 **write** on every cache read

**`src/Laravel/Store/MinioHotCache.php:53`** → `writeMeta()` → `:150` `$this->gateway->put(self::metaKey($key), ...)`.

A read costs1 GET + 1 PUT. On the hot path this inverts the usual cost ratio and burns MinIO write throughput; combined with finding #4 (stampede), a cold-cache herd produces2×N writes. Best-effort and non-fatal (`:151-153`), and correctness is unaffected because a failed atime update only ages the entry.

**Confidence: HIGH** on the mechanism; the operational cost is workload-dependent and I did not measure it.

---

# RULES OUT

1. **Failed dump captured as a successful dump via the exit code — REFUTED.** `PostgresDumper.php:88-95` and `MysqlDumper.php:83-90` both read `(int) $result['exit']` and `throw new BackupException(...)` on non-zero. `DatabaseBackupService.php:179-192` catches, calls `$workspace->release(false)` (unlinking the partial spool), logs, and **rethrows** — the `put()` at `:128` is never reached, and the watchdog at `:176` is never touched. The guard that killed it: the non-zero check precedes `new DumpResult(...)` in both dumpers, and `DatabaseBackupService` has no `catch` that returns normally.

2. **Shell command injection via the dump filename/target — REFUTED.** `proc_open` receives an **array** argv, not a string: `PostgresDumper.php:159`, `MysqlDumper.php:154`, `DatabaseRestorer.php:169`. PHP execs the array form directly with no `/bin/sh`, so shell metacharacters in `--host=`, `database`, or `tables` are inert. (Argument injection via a leading dash is a *different* bug and is finding #2.) The credentials posture is also sound: `MYSQL_PWD`/`PGPASSWORD` are read via `getenv` and merged into the child env only (`PostgresDumper.php:82`, `MysqlDumper.php:77`), never into `argv` and never into `DatabaseTarget` — which has no password field at all (`DatabaseTarget.php:38-46`).

3. **Signed-URL expiry outliving (or under outliving) the cache TTL — REFUTED, structurally impossible.** `rg -n "presign|temporaryUrl|createPresigned|signed.?url"` across `src/` returns **zero hits in the Store layer**. No URL is ever generated or cached. `AwsSdkS3Gateway` is a server-side SDK client (`:61-109`) whose `get()` returns bytes; the hot cache stores ciphertext/plaintext bytes under content-addressed keys (`MinioHotCache.php:198-201`), never a URL. The 600 s TTL / 64 MiB budget are therefore never in conflict with a URL lifetime.

4. **`evict()` dropping the final pipe chunk via `feof()` — REFUTED empirically.** This was my strongest candidate for "truncated dump uploaded as complete", since `DatabaseRestorer.php:186-190` explicitly documents the hazard (*"feof() is NEVER consulted on the non-blocking pipes: PHP can report EOF after an empty non-blocking read"*) while `PostgresDumper.php:178` and `MysqlDumper.php:173` both do consult it. I replicated the dumper's drain loop byte-for-byte against `head -c N` across **8 sizes spanning the 64 KiB `STREAM_CHUNK` boundary** (100, 65535, 65536, 65537, 131072, 200000, 262144, 500000): **0 mismatches, 0 bytes dropped on EOF, exit 0 every time, loop always terminated.** The asymmetry between the dumper and the restorer is real but, on this PHP build, not exploitable.

5. **Partial write silently truncating the spool — REFUTED.** `PostgresDumper.php:181` checks `fwrite(...) === false`, which would miss a short non-false return. I tested the actual failure path with `ulimit -f` at 20/40/60: PHP receives **SIGXFSZ and dies** (`File size limit exceeded (core dumped)`) rather than returning a short count. The process dies *before* the upload, so no truncated object is published. I could not construct a non-fatal short write on a regular blocking file.

6. **Eviction unlinking a temp file while a reader still holds it — REFUTED on three independent grounds.** (a) For `minio`, `drop()` is an S3 `deleteObject` (`:191`), which is atomic; a reader with an in-flight GET is unaffected. (b) `MemoryHotCache` is a per-process array — `get()` reads `$entry['bytes']` synchronously (`:48`) with no cross-process shared state to race. (c) Even if a partial entry *were* served, `StoreService.php:1506` re-verifies `hash('sha256', $cached) === $chunk['sha256']` before use and falls through to a re-fetch on mismatch.

7. **TTL not enforced on read (`MinioHotCache::get()` ignores the 600 s TTL) — REFUTED as a defect.** `MemoryHotCache::get()` behaves identically (`:38-49` does not consult `ctime` either), and this is documented as deliberate: *"expiry is the explicit evict() sweep's job, so a put never silently ages entries out from under a caller that is still filling them in"* (`MemoryHotCache.php:126-129`). Not an inconsistency between tiers — a shared, intentional policy. The real budget defect is finding #8.

8. **`DatabaseRestorer` issuing a `DROP` before verifying the dump — REFUTED as stated.** It contains no `DROP`, no `TRUNCATE`, and no `psql --clean`/`mysql --force` flag; `clientArgc()` (`:283-321`) emits only connection options. It pipes bytes and lets the dump's contents speak. The residual risk (no pre-restore verification of a truncated object) is reported separately as finding #9, scoped down by the fact that the class has no production caller.
