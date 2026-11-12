L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database, NEVER write to Telegram. Only read. Session strings and vault passphrases are CREDENTIALS: never print a real one, never read `.env` contents. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: durable storage and backups — `src/Teleframe/Store/` (StoreService, ChunkPlanner, Index/EloquentStoreIndex, Queue/AmqpUploadQueue), `src/Teleframe/Backup/` (TelegramVault, BackupRunner, Pruner), `src/Laravel/Store/` (S3DurableVault, MinioHotCache, AwsSdkS3Gateway, EvictionPolicy), `src/Teleframe/Store/Backup/` (PostgresDumper, MysqlDumper, DatabaseTarget).

HUNT FOR REAL DEFECTS, in priority order:
1. Backup/restore correctness — highest stakes, because a bad restore silently loses data:
   - Chunk content-addressing: is the chunk NAME derived from the content hash, and is the hash VERIFIED on read? Find any path that reads a chunk without verifying it.
   - Manifest authentication: docs say manifest auth comes from the set passphrase, never the channel access hash (`TelegramVault.php:36-40`). Check whether an attacker-controlled manifest could decrypt attacker-controlled chunks or force a downgrade.
   - The documented hazard: "a generation whose chunks a prune deleted CANNOT be restored" (`BackupCommand.php:387`). Find the exact window where pruning a newer generation can destroy the only copy of an older one, and whether it is guarded.
   - Rollback tripwire: monotonic `generation` in the manifest (`TelegramVault.php:41,281`). Find any path accepting a manifest with a LOWER generation (rollback/replay attack).
   - Partial restore: if a restore dies halfway, what state is left — a half-populated vault that later looks complete?
2. Store index consistency: bytes live in Telegram channels, the index lives in Postgres. `StoreService::archiveMessageMedia()` deliberately writes `content_sha256 => null` (`StoreService.php:990`) because it has not seen the bytes. Find every divergence where the index claims presence of bytes that do not exist, or vice versa, and whether reads fail loudly or return garbage.
3. Upload queue: `AmqpUploadQueue::MAX_ATTEMPTS` then a dead-letter queue. Find a partial upload (object written, registry row not) and how it is reconciled; a temp file unlinked on failure leaving orphans; verify `docs/store.md:60`'s claim that files are unlinked only after successful upload.
4. S3: hot cache TTL 600s and LRU 64 MiB defaults (`src/Laravel/config/teleframe.php:584-585`). Find a cache stampede, a thundering-herd re-fetch, or a signed-URL expiry that outlives the cache entry.
5. Dump/restore: `pg_dump`/`mysqldump` into a seekable tempfile (`PostgresDumper.php:11-14`) — find a missing exit-code check (a FAILED dump captured as success), a command-injection surface from a config-provided filename, or a partially written dump uploaded as if complete.
6. Concurrency: two concurrent backups or restores of the same bucket, and the chunk GC (`Pruner`) racing an in-flight upload.

METHOD: for each candidate a concrete failure scenario with real values. Report only reachable defects; try to REFUTE each by reading further, and report as SUSPECTED with confidence + what you refuted.

You MAY nest subagents (children are L3, depth cap 5) — split Store vs Backup vs S3/dump. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by orienting myself in the repo and mapping the subsystem files, then fan out to parallel read-only lanes.

Three lanes dispatched. While they run, I'll independently verify the highest-stakes claims myself so I can cross-check their reports.

All three lanes are collected. Now I'll independently verify the top-severity claims before reporting.

All three lanes collected and I independently verified every top-severity claim against the source. Two are confirmed real crash/corruption bugs that the test suite structurally cannot see.

# FINDINGS — durable storage & backups

## 1. CRITICAL — every production document fetch dies with `ArgumentCountError`: the `fetch` closure is called with zero args
`src/Teleframe/Store/StoreService.php:1518` and `src/Teleframe/Store/TelegramTier.php:273`

```php
$wire = (string) ($entries[0]['fetch'] ?? '')();   // zero args
```
The only producer of that entry key declares **one required parameter**:
```php
// TelegramStoreChannel.php:964 (also TelegramVault.php:833, :866)
'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
```
`$this->channelFactory` is typed `callable(string): TelegramStoreChannel` (`StoreService.php:63`), so `findMessagesByName` at `:1513` always yields that one-arg closure. Calling it with none is `ArgumentCountError` — an `Error`, not caught by `verify()`'s `catch (RuntimeException)` at `:1040`.

**Trigger:** `TStore::get($bucket,'q3.zip')`, `verify()`, or `TelegramTier::listObjects()` against a real account — after the search RPC already succeeded. **Verified:** grep confirms all 4 `'fetch' =>` producers take `string $fetchName`, and the only correct caller is `TelegramVault.php:228` `($entry['fetch'])($wire)`.

**Why the suite is green:** `tests/Support/FakeStoreApi.php:386` declares `'fetch' => fn (): string => …` — the opposite arity. Every test exercises a shape production never produces.

**Confidence: HIGH.** Refutation attempted: checked `scopeApi`, `rowsToEntries`, `searchEntries`, `historyEntries`, `TelegramTier::entryText` — nothing adapts the arity.

## 2. CRITICAL — `MinioHotCache::evict()` deletes durable **backup** chunks and manifests from the shared S3 bucket
`src/Laravel/Store/MinioHotCache.php:97-123`, `:208-211`; `drop()` `:188-196`

```php
private static function isDataKey(string $key): bool
{ return ! str_ends_with($key, '.meta'); }
```
Entries are classified as cache data by **suffix alone**. Durable backup keys are `teleframe-backup/<set>/chunks/<sha>` and `…/manifests/<seq>` (`S3DurableVault.php:622-629`) — neither ends in `.meta`, so every one is enumerated. Both consumers share one gateway and one bucket (verified: `TeleframeServiceProvider.php:462` and `:717` both `$app->make(S3GatewayContract::class)`; `teleframe.php:559-564` documents "the same gateway serves both").

The TTL branch cannot save them: `readMeta()` returns `['atime'=>$now,'ctime'=>$now]` for a chunk with no sidecar (`:166-172`, verified), so `ctime` is always fresh. They land in `$live` and their bytes count toward the budget. `EvictionPolicy.php:43-53` then sorts ascending by `atime` and deletes until under budget — backup entries carry `atime=now`, so they go **last**, and once genuine cache entries are gone the sweep eats live backups.

**Trigger:** `teleframe:tstore prune` (`TstoreCommand.php:360` → `StoreService::prune()` → `evict()`). `cache_max_bytes` = 67108864, `chunk_size` = 4194304 (`teleframe.php:465,585`) — a 64 MiB bucket of 4 MiB backup chunks is *entirely over budget with zero cache entries present*. Secondary: the chunk GC deliberately excludes manifests (`S3DurableVault.php:344-348`), so nothing reclaims the space.

**Confidence: HIGH.** Could not execute a live `evict()`; classification → budget → delete path is static and unambiguous.

## 3. HIGH — rollback tripwire is process-local only; cross-process rollback is undetectable
`src/Teleframe/Backup/TelegramVault.php:70`, check at `:301-306`
```php
private int $highestGeneration = 0;   // never persisted anywhere
```
**Trigger:** gen 41 posted. An attacker with channel-post rights calls `messages.deleteMessages` on it (the exact primitive `TelegramVault::delete()` already uses, `:643`). Next night's `teleframe:backup restore` builds a **fresh** vault (`BackupCommand.php` → `forScope`), so `highestGeneration=0`; `readManifests` returns gen 40, and `40 < 0` is false → **accepted**. The stale pre-attack snapshot restores as truth, contradicting the class's own docblock at `:40-41`.

Aggravating: `BackupRunner::nextGeneration()` (`:461-466`) then derives `40+1 = 41` — two genuinely different manifests both labelled gen 41. `S3DurableVault.php:132-133` has the identical in-memory pattern.

**Confidence: HIGH.** Refutation: grepped all of `src/` for a persisted high-water mark — none. Could not rule out a host-level store outside `src/`.

## 4. HIGH — restore performs no hash verification; the code's own docblock claims it does
`src/Teleframe/Backup/Restorer.php:61`; false claim at `TelegramVault.php:532-534`
```php
$parts[] = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));  // no sha256 check
```
versus *"a mislabelled document still fails its hash."* Only `Verifier` hashes, and it is never on the restore path (`BackupCommand.php:204` calls `Restorer::restore` directly). **Trigger:** a chunk whose content doesn't match its declared address is written to disk, counted in `files`/`bytes`, and the command prints `SUCCESS`.

**Severity honestly bounded:** not remotely exploitable without the passphrase — ciphertext substitution and truncation both fail the XChaCha20-Poly1305 `TAG_FINAL` check (`VaultCrypto.php:166-168`; the part loop's early `break` at `TelegramVault.php:946` is covered too). What survives: a *manifest author* mislabeling, which restores wrong-but-decryptable content silently. Defence-in-depth gap on the path whose output is trusted.

## 5. HIGH — a "successful" dump is never content-checked; exit 0 + empty spool uploads as `status: ok`
`src/Teleframe/Store/Backup/PostgresDumper.php:99`, `DatabaseBackupService.php:128,165,176`
Success is defined **solely** as `$exit === 0`; `DumpResult::$bytes` is computed and never read. Trigger: a `tables` whitelist naming a nonexistent table — `pg_dump` warns on stderr, exits 0, emits a header-only dump, which is uploaded and recorded `'status' => 'ok'` with `watchdog->touch('backup')` fired, so the no-show watchdog reports the chain healthy while every subsequent dump is empty. Same shape via a leading-dash `database` value (`DatabaseTarget.php:140-143` puts it in argv with no dash guard) — `--help` prints usage to stdout, which the dumper faithfully spools.

**Confidence HIGH** for the missing content assertion; **MEDIUM** on the `pg_dump`-exits-0-for-unmatched-`-t` claim specifically (could not run against a live server). Note this is *argument injection, not shell injection* — `proc_open` receives an argv array (`PostgresDumper.php:159`), so metacharacters are inert.

## 6. HIGH — objects larger than `cache_max_bytes` are permanently unreadable; the cache failure is **not** soft
`src/Teleframe/Store/StoreService.php:1524,1540`; thrower `src/Teleframe/Store/Cache/MemoryHotCache.php:51-58`
```php
if ($size > $this->maxBytes) { throw new InvalidArgumentException(...); }
```
Neither `put()` call site is guarded. An object above67108864 B uploads fine and can never be read back. **Doc contradiction verified false:** `docs/store.md:209` claims "Cache failures are soft — never throw-through to the caller", and `:44-46` claims the same; there is no `try/catch`.

## 7. HIGH — `putFromJob()` ignores the job's `account_id`: account B's payload executes against account A
`src/Teleframe/Store/StoreService.php:186-226`, `src/Laravel/Console/TstoreCommand.php:379`
`$service` is one account-scoped instance (from `TELEFRAME_TSTORE_ACCOUNT`); `putFromJob()` reads bucket/name/mode/path/size and **never compares `$job->accountId` to `$this->accountId`**. Two hosts sharing `tstore.upload` — the entire point of the AMQP driver — cross-contaminate: B's bytes land in A's channel under A's index. Safe on the sync path by construction, which is why only the broker path is affected.

## 8. HIGH — chunk GC races: no single-flight on cache miss, and `delete()` trusts search results match its prefix
- `StoreService.php:1498-1542`: no in-flight dedup or lock between miss and fill. N workers reading chunk `k` each issue a full Telegram fetch + AEAD unseal. Self-amplifying, since eviction triggers the herd whose `put()` refills what the sweep drained. Aggravated for `minio`: each miss also does an S3 PUT on the read path (`MinioHotCache.php:53`).
- `StoreService.php:1766-1776`: `delete()` collects **every** id `findMessagesByNameIn` returns with no `str_starts_with($entry['name'], $prefix)` guard — the same check exists one method away in `ensureRegistry()` (`TelegramStoreChannel.php:501`), showing it's a gap not a policy. `delete('q3')` revokes `q3.zip`'s message on Telegram's substring search while its index row survives, so `exists()` returns true and `get()` fails.

## 9. MEDIUM-HIGH — prune irreversibly destroys all older generations, and reports success
`src/Teleframe/Backup/Pruner.php:88,100-105`; caller `BackupCommand.php:284`
Keep-set is the **latest manifest's `chunk_hashes` only** — no refcount, no retention floor, no dry-run. **Exact window:** gen N → delete `secret.env` → gen N+1 (no longer references its chunks) → `teleframe:backup prune` → gen N permanently unrestorable.

The hazard *is* honestly documented (`BackupCommand.php:387`), so the mechanism is by design. The defect is the silence at the point of irreversible destruction:
```php
$this->line(sprintf('prune set=%s {scanned:%d, pruned:%d}', ...));  return self::SUCCESS;
```
No count of generations destroyed. The only signal (`status --list` → `restorable=NO`) comes from a *different* command after the damage.

## 10. MEDIUM — `put(..., MODE_SEALED, queued: true)` is accepted, always dead-letters 3×, leaks the temp file every time
`StoreService.php:144-167,188,223`; `UploadJob.php:137-143`
`put()` validates sealed⇒passphrase then queues. `toArray()` sets `has_passphrase => true`; the worker's `fromArray()` throws **unconditionally** for sealed+passphrase — at `:188`, *before* the `@unlink` at `:223`. So the plaintext spool is never unlinked, three times over. `put()` returns `['queued'=>true,'job'=>'42']` — a success — then 3 broker round-trips and a DLQ entry.

`docs/store.md:60-67`'s "unlinked only after a successful upload" is *literally true* but frames an unconditional leak as a diagnostic signal.

## 11. MEDIUM — upload is not atomic with the index write; orphaned Telegram objects, permanently
`StoreService.php:1350-1384` — chunks → manifest → `upsertObject`, no transaction, no compensation. Failure at `:1382` (DB down) leaves chunks **and** a valid manifest in Telegram with no index row; under the shipped `ReferencePolicy::retainLocal()` default, `exists()` returns false (`StoreService.php:274-278` never touches the wire) while the bytes are there. `syncRegistry()` walks dialogs/buckets only; there is no object-refill command. Failure between chunks and manifest re-posts under identical content-derived names but **new message ids** — `putChunk()` (`TelegramStoreChannel.php:400`) never de-duplicates, so N attempts leave N copies.

## 12. MEDIUM — `AwsSdkS3Gateway::get()` collapses every transport failure into "not found"
`src/Laravel/Store/AwsSdkS3Gateway.php:61-75` — `catch (\Throwable) { return false; }`. A 500, timeout or DNS failure is indistinguishable from a miss, yielding two actively wrong diagnoses: `S3DurableVault.php:178` "chunk not found" for a network blip, and `:256` "every candidate sequence was taken by a concurrent writer" for a flaky gateway. Asymmetric: `put()`, `delete()` and `list()` all propagate. `S3DurableVault`'s own docblock (`:76-79`) states the intent — *"a silently swallowed write is a backup that reported success and stored nothing"* — the read side was never held to it. Compounds finding 13.

## 13. MEDIUM — a transient S3 read error leaks orphan manifests, and every later read fetches all of them
`src/Laravel/Store/S3DurableVault.php:226-260` — on read-back `false` the code concludes "a concurrent writer beat me" and takes the next sequence, leaving its bytes orphaned. Nothing reclaims them (chunk GC excludes manifests), and `readManifests()` (`:401-451`) **gets every manifest object on every call** to `getLatestManifest()` — read latency grows linearly with the orphan count.

## 14. MEDIUM — no wall-clock deadline on the dumper/restorer child-process loops
`PostgresDumper.php:175-205`, `MysqlDumper.php:170-200`, `DatabaseRestorer.php:191-239`
```php
while (! $stdoutDone || ! $stderrDone) { ...fread...; usleep(1000); }
```
No elapsed check, no `proc_terminate()` on a deadline (`abortProc()` at `:217` is only reached on a spool-write failure). A `pg_dump` that stalls spins forever at ~2000 `fread`/s; the watchdog is never touched, so it surfaces only as an indirect no-show alert. The spool sweep is explicitly unimplemented (`DatabaseBackupService.php:62-64`).

## 15. MEDIUM — `memory` hot cache is `bind()`, not `singleton()`:64 MiB / 600 s budget retains nothing under php-fpm
`TeleframeServiceProvider.php:706` vs `:837`. `StoreService` is a singleton that consumes it once; under the default SAPI the container rebuilds per request, so each request gets an empty `MemoryHotCache`. Hit rate structurally zero. SAPI-dependent — works under Octane/daemons; `minio` tier unaffected.

## 16. LOW/MEDIUM — five secondary items
- `listManifests()` (`TelegramVault.php:328-355`) bypasses the tripwire entirely and never updates the high-water mark, so `status --list` prints a rolled-back generation as current while `restore` on the same vault would throw. Status and restore disagree.
- `Pruner::setIdOf()` (`:161-171`) swallows the rollback exception and falls back to lock key `''` — a **different** key than the in-flight runner holds, losing mutual exclusion. Refuted for the CLI path (`BackupCommand.php:254` calls `getLatestManifest()` first, so it returns FAILURE before reaching the Pruner); survives only for direct programmatic callers.
- `delete()` over-deletion (see finding 8), and `fetchChunkPlain` limit-1 shadowing: the chunk's hex also appears inside the manifest's pretty-printed JSON (`MetadataMessage.php:47-56`), which is posted *after* the chunks, so on newest-first search `$entries[0]` can be the manifest. Currently masked by finding 1 — fix 1 alone and this becomes the next crash.
- `AmqpUploadQueue::enqueue()` (`AmqpUploadQueue.php:107-113`) returns the account id as the job id; every job on an account collides.
- `putFromJob()` trusts the payload's `size` with no `filesize()` cross-check — a source that *grew* is silently truncated to the original size, and every hash is computed over the truncated prefix, so all checks pass.
- `TelegramTier.php:209` computes the verified content hash, then `cacheMediaRow()` (`:1131-1139`) discards it by writing a row with no `content_sha256` key — contradicting `docs/store.md:129-131`.

---

# RULES OUT

**Refuted (attacked hard, held up):**
- **Manifest KDF downgrade** — solid. `openManifest()` AEAD-verifies *before* `json_decode` (`TelegramVault.php:514-527`). Opslimit/memlimit/algorithm are hardcoded constants, never manifest-read (`VaultCrypto.php:63-70`); salt validated to exactly 16 bytes; the manifest KDF salt is a fixed public constant (`:44`). No downgrade vector exists.
- **The H5 unkeyed-access-hash auth** is genuinely fixed — `manifestKey()` (`:717-727`) throws on a null passphrase; `channelId()` refuses `access_hash === 0`. The `TelegramVault.php:36-40` doc claim matches the code.
- **Ciphertext substitution/truncation** — fails `TAG_FINAL` (`VaultCrypto.php:166-168`). This is what caps finding 4's severity.
- **Shell command injection in dumpers** — `proc_open` gets an **argv array** (`PostgresDumper.php:159`), no `/bin/sh`. Credentials go through child env (`PGPASSWORD`/`MYSQL_PWD`), never argv; `DatabaseTarget` has no password field.
- **Signed-URL-vs-TTL expiry** — structurally impossible. Zero hits for `presign|temporaryUrl|createPresigned` in the Store layer; the gateway is server-side SDK returning bytes, and the cache stores bytes, never a URL.
- **Failed dump via exit code** — both dumpers throw on non-zero *before* constructing `DumpResult`, and `DatabaseBackupService` rethrows after releasing the spool, so the upload is never reached.
- **Chunk truncation via `feof()`** — the dumper's drain loop was replicated across 8 sizes spanning the 64 KiB `STREAM_CHUNK` boundary: 0 mismatches, 0 dropped bytes, exit 0 every time.
- **Short-write spool truncation** — under `ulimit -f`, PHP receives SIGXFSZ and dies *before* upload rather than returning a short count.
- **Stale `content_sha256 => null` authorising a deletion** — `reclaimLocal` (`:658-923`) falls to `REASON_NO_CONTENT_PROOF` (`:864-874`); `publishByReference` never returns bytes.
- **Empty-keep-set mass wipe** — `pruneAction` refuses with no manifest (`BackupCommand.php:256-260`).
- **Backup/prune lock coverage** — shared key prefix, compare-and-delete release, Redis-unavailable degradation surfaced to console rather than swallowed.
- **Path traversal on restore** — `assertSafeRelativePath` + `assertWriteTargetSafe` walk every component with `is_link` *before* any `mkdir`.
- **Chunk names are content-derived and verified on read** — `uploadOneChunk` hashes before naming; `fetchChunkPlain` verifies wire-then-plaintext; `get()` runs `assertAssembledHash()`.
- **Sealed plaintext leak via cache** — `assertManifestAuthenticated()` throws first on both `get()` and `verify()`.
- **`DatabaseRestorer` issuing DROP** — it contains none; it pipes bytes and lets the dump speak. It has **no production caller** (grep: class + one comment), so blast radius today is zero — but a sha256 pre-check is a required precondition before it is ever wired.

**Not executed (read-only, no credentials):** no live `evict()`, no live `pg_dump` exit-code check, no concurrent-load measurement, and Telegram `messages.search` substring/ordering semantics (`findMessagesByName` limit-1 shadowing, `delete()` over-deletion) rest on the codebase's own documented reliance on substring search, not on a live query.
