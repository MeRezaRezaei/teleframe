L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **the store / object-tier / backup cluster**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, section "LANE 4: Store/Backup/S3 (5240eba8)" (all 16 findings) and "LANE: media/store + miniapp + passport-crypto (e7126fc9)" (findings 1-8). Headline: `StoreService.php:1518` and `TelegramTier.php:273` call `$entries[0]['fetch']()` with ZERO args while the only producer `TelegramStoreChannel.php:964` declares one required arg — object read is 100% broken and `ArgumentCountError` escapes every `catch (RuntimeException)`. Also: `MinioHotCache::isDataKey()` classifies by SUFFIX only so `teleframe:tstore prune` sweeps DURABLE BACKUP chunks/manifests; `delete()` takes every id a prefix search returns with no `str_starts_with` guard; `Pruner` keep-set is the latest manifest's chunks only; the backup lock TTL (4h) is shorter than the work it guards (4GiB premium); restore performs no hash verification.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB or open a network connection. NEVER read `.env` or print a real credential. READ-ONLY. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. For each finding: (1) 2+ concrete options including status quo; (2) feasibility VERIFIED against the actual code — quote the line that proves the API/behaviour exists; (3) cost — files/lines, data migration needed?, coordinated deploy needed?, what breaks half-done; (4) what it makes WORSE; (5) recommendation + the early signal that proves it wrong; (6) interactions.

SPECIFIC QUESTIONS YOU MUST ANSWER:
- **S1 (fetch arity).** Enumerate every producer and consumer of the `fetch` closure key across the WHOLE repo (grep for `'fetch' =>`). Then price each fix: (a) drop the unused `string $fetchName` param from the producer; (b) pass an argument at the two zero-arg call sites; (c) make the param optional `fn (string $fetchName = '')`. Which is correct given `TelegramVault.php:228` ALREADY passes an argument? Is the parameter vestigial — i.e. does ANY producer use it, or is the body `self::downloadDocument($scope,$message)` in all cases? **Note the test-double implication**: `tests/Support/FakeStoreApi.php:386` declares `fn (): string` while `tests/Support/FakeVaultApi.php:202` declares `function (string $name)` — the two fakes DISAGREE with each other. Which fix makes both fakes valid? That is the strongest criterion; justify it.
- **S2 (backup chunks swept as cache).** Options: prefix-based classification instead of suffix; separate cache and durable namespaces/buckets; explicit key manifest. Price each against the constraint that `S3DurableVault` and `MinioHotCache` currently SHARE one gateway and one bucket (`TeleframeServiceProvider.php:462` and `:717`). What is the migration cost of splitting them — existing objects under `teleframe-backup/...` in the same bucket? Is there a config that already supports a separate bucket?
- **Prune destroys older generations.** Is there an existing `--dry-run` or retention setting? What is the least-cost way to make prune non-destructive by default while keeping the current behaviour available? Price: adding a retention count vs a dry-run default vs refcounting chunks.
- **Backup lock TTL vs work.** Is there a lock-refresh mechanism already in the repo (the lock is `SET NX EX` + Lua compare-and-delete at `BackupRunner.php:58-66`)? What is the minimal change — a periodic refresh, or sizing the TTL to the chunk ceiling? Which is safer if the process is killed mid-refresh?
- **Restore hash verification.** `Restorer.php:61` decrypts without a sha256 check; `Verifier` hashes but is never on the restore path. What is the correct place for the check, and what is the blast radius of ADDING it (it will start failing restores that currently "succeed" — how many of those are latent mislabels vs real corruption)?
- **S8b (`delete()` over-deletion).** The mechanism is a SERVER-SIDE substring match (`UserAccountScope.php:201-203` uses `messages.search`), not a LIKE. Price: a local `str_starts_with` filter (cheap, but the data has already been listed — does the extra listing cost matter?) vs a server-side narrowing. Which is correct?

RETURN: an options brief per finding in the format above, plus a recommended sequence with the ordering constraints (what must ship together). Mark UNVERIFIED claims explicitly.

I'll start by reading the evidence ledger sections I'm assigned, then verify each claim against the actual code.

Now let me verify each claim against the actual code. Starting with S1 (fetch arity).

Let me do a final verification batch on the restore-hash blast radius and the fixture population.

All claims verified against source. Here is the options brief.

---

# OPTIONS BRIEF — Store / Object-tier / Backup cluster
**Lane L2, read-only. Nothing written, staged, or executed against a DB or network.**

---

## 0. VERIFICATION LEDGER — what I confirmed, refined, and refuted

| Ledger claim | Verdict | Evidence |
|---|---|---|
| `StoreService.php:1518`, `TelegramTier.php:273` call `$entries[0]['fetch']()` with zero args | **CONFIRMED, EXACT** | `src/Teleframe/Store/StoreService.php:1518`, `src/Teleframe/Store/TelegramTier.php:273` |
| Only producer declares one required arg | **CONFIRMED, and there are THREE producers in two subsystems** | `TelegramStoreChannel.php:964` (Store), `TelegramVault.php:833` + `:866` (Backup) |
| Param is vestigial | **CONFIRMED for the Store producer; FALSE for the Backup producer** — see §1 | all three bodies read `=> self::downloadDocument($scope, $message)`; `FakeVaultApi.php:202` genuinely *uses* `$name` |
| `ArgumentCountError` escapes `catch (RuntimeException)` | **CONFIRMED by execution** — `ArgumentCountError <- TypeError <- Error`; `is_a(...,'RuntimeException',true) === false` | probe run; `StoreService.php:1039` is the bypassed catch |
| Two fakes disagree | **CONFIRMED** — `FakeStoreApi.php:386` `fn (): string` vs `FakeVaultApi.php:202` `function (string $name)` | each mirrors *its own* subsystem's call convention; they are not two wrongs, they are two rights |
| `MinioHotCache::isDataKey()` classifies by suffix only | **CONFIRMED** — `! str_ends_with($key,'.meta')` at `:208-211`; every 4-segment backup key passes | `S3DurableVault::NAMESPACE = 'teleframe-backup'` (`:118`), `chunkKey` = `teleframe-backup/<set>/chunks/<sha>` (`:622-624`) |
| Cache and durable vault share one gateway **and** one bucket | **CONFIRMED** — `bind()`-bound single closure reading only `teleframe.tstore.s3` (`:726-747`); consumed at `:462` (durable) and `:717` (cache) | `config/teleframe.php:571-583`, docblock `:560-564` |
| Separate-bucket config already exists | **REFUTED — it does not exist.** One `s3` block, one `bucket` key | grep for `backup.*s3` → 0 config hits |
| `forget()` has no `str_starts_with` guard | **REFUTED for `forget()`** — `:88` DOES guard `str_starts_with($object['key'], $prefix)`. Only `evict()` `:102` and `stats()` `:131` are exposed | `MinioHotCache.php:87-92` |
| Prune keep-set = latest manifest only; no `--dry-run`, no retention | **CONFIRMED** | `Pruner.php:88,135-150`; `TstoreCommand.php:76` `--prune=N` is a *different* feature (backup runs in a bucket) |
| Lock is `SET NX EX` + Lua compare-and-delete, TTL 4h | **CONFIRMED** — `LOCK_TTL_SECONDS = 14400` (`BackupRunner.php:58`), `SET … EX … NX` (`:313-318`), Lua CAS release (`:350`) |
| A lock-refresh mechanism exists | **REFUTED — none exists.** Zero hits for `EXPIRE`/`expire(`/`pexpire` in `src/Teleframe/Backup/*.php` | grep |
| "4h < 4GiB premium" | **REFUTED AS FRAMED.** `ChunkPlanner::PREMIUM_CAP` (4194304000, `ChunkPlanner.php:55`) is the **TStore** document cap — a different module. The real arithmetic is chunks × per-chunk round-trip (see §4) |
| `Restorer.php:61` decrypts with no sha256 check | **CONFIRMED**, and **the expected digest is already in scope for free** | `$hash` at `:59` is the plaintext content address, written by `BackupRunner.php:196` |
| `delete()` over-deletes via `messages.search` | **CONFIRMED** — `messageIdsFor` `StoreService.php:1766-1776` takes every `id > 0`, no guard; `UserAccountScope.php:201-215` is `messages.search` with `q` = substring | |
| `M15` "hot cache `bind()` vs `singleton()` rebuilds per request" | **REFUTED.** `HOT_CACHE_KEY` is `bind()` at `:706` but resolved **once** inside `SERVICE_KEY` which is `singleton()` at `:837`. The `bind` changes nothing; under php-fpm the in-heap cache is per-request by nature, under Octane the singleton makes it shared. Not a defect | provider `:706`, `:837`, `:854` |

---

## 1. S1 — `fetch` closure arity

### Producers and consumers (whole repo, `grep -rn "'fetch'"` — exhaustive)

**Producers (4):**

| # | Site | Signature | Body uses `$fetchName`? |
|---|---|---|---|
| P1 | `src/Teleframe/Store/TelegramStoreChannel.php:964` | `fn (string $fetchName): string` | **NO** — `self::downloadDocument($scope, $message)` |
| P2 | `src/Teleframe/Backup/TelegramVault.php:833` | `fn (string $fetchName): string` | **NO** |
| P3 | `src/Teleframe/Backup/TelegramVault.php:866` | `fn (string $fetchName): string` | **NO** |
| P4a | `tests/Support/FakeStoreApi.php:386` | `fn (): string` | n/a — **Store subsystem** |
| P4b | `tests/Support/FakeVaultApi.php:202` | `function (string $name)` | **YES** — `$this->documents[$name]` |

**Consumers (4):**

| # | Site | Args | Subsystem | Fake covering it |
|---|---|---|---|---|
| C1 | `src/Teleframe/Store/StoreService.php:1518` | **0** | Store | `FakeStoreApi` (0-arg) ✅ |
| C2 | `src/Teleframe/Store/TelegramTier.php:273` | **0** | Store | `FakeStoreApi` (0-arg) ✅ |
| C3 | `src/Teleframe/Backup/TelegramVault.php:228` | **1** (`$wire`) | Backup | `FakeVaultApi` (1-arg) ✅ |
| C4 | `tests/Store/TelegramStoreChannelWireKeyTest.php:288` | **1** | Store (real producer) | — |

**The decisive structural fact: the two subsystems are disjoint.** `TelegramStoreChannel` produces Store entries; `TelegramVault` produces Backup entries. They never cross. P4a mirrors C1/C2; P4b mirrors C3. **Each fake is correct for its own subsystem.** The bug is that **P1 declares a one-required-arg signature while its two real callers pass zero** — and P4a, matching those two broken callers, bakes the bug into the only fixture that exercises the Store path.

### The three fixes priced

**(a) Drop `string $fetchName` from P1 only.** 1 line.
- P1 → `fn (): string => self::downloadDocument($scope, $message)`. Signature now matches C1, C2, and P4a.
- C4 passes 1 arg to a 0-arg closure — **verified legal in PHP** (probe: `f0 with 1 arg: string(4) "zero"`). Extra args to a userland closure are silently tolerated. C4 keeps passing.
- P2/P3/C3/P4b **untouched** — the Backup side is already self-consistent, and `FakeVaultApi` genuinely needs `$name`.
- Feasibility proof: the body at `TelegramStoreChannel.php:964` is `self::downloadDocument($scope, $message)` — `$fetchName` appears nowhere in the arrow function.

**(b) Pass an argument at C1 and C2.**
- C1 has `$docName` in scope (`StoreService.php:1512`) → pass `$docName`.
- C2 is `entryText(?array $entry)` with only `$entry`; it would need `throw` when `'name'` is absent, or pass `''`. That adds a failure mode to a function whose whole job is "read the manifest text".
- P4a still declares `fn (): string` and would keep passing (extra args legal) — so it stops mirroring production permanently.
- Propagates a meaningless argument through the call graph to satisfy a signature that promises a contract the body does not honour.

**(c) Make it optional: `fn (string $fetchName = '')` on P1.**
- 1 line, and C1/C2/C4 all keep compiling untouched.
- **But it does not fix anything** — it converts a loud `ArgumentCountError` into a silently-ignored parameter, keeps the docblock lie at `TelegramStoreChannel.php:511` (`"Entries are {id, name, fetch(name)}"`), and leaves P4a's arity permanently divergent from production. It is the fix that makes the next arity bug invisible.

### Which fix makes **both** fakes valid — the strongest criterion

Only **(a), scoped to P1**. Under (a): P1/P4a/C1/C2/C4 are all mutually consistent, and P2/P3/C3/P4b remain mutually consistent. Every one of the six sites is simultaneously valid, with **zero changes to either fake and zero changes to any caller**. Under (b) and (c), `FakeStoreApi`'s arity permanently diverges from production, which is the exact defect class that let C1 ship green.

### Cost| | (a) | (b) | (c) |
|---|---|---|---|
| Files | 1 src + 2 docblock | 2 src + 1 fake-alignment note | 1 src |
| Lines | ~3 | ~6 | ~1 |
| Data migration | none | none | none |
| Coordinated deploy | **no** | no | no |
| Breaks half-done? | No — a partial (a) that also touched P2/P3 would break `FakeVaultApi` (it needs `$name`) | Yes — fixing C1 and not C2 leaves one live crash | No, but leaves the invariant unenforced |

**What it makes worse:** nothing measurable. The one real cost is that `TelegramStoreChannelWireKeyTest.php:288` will keep passing 1 arg against a 0-arg closure, which is legal but is now a misleading test. Retarget it to 0 args in the same change.

**Recommendation:** **(a), scoped to `TelegramStoreChannel.php:964` alone. Do not touch `TelegramVault.php:833/866`.** Ship with it a *test that pins the production arity*, because the fake is what failed here — e.g. in `tests/Store/TelegramStoreChannelTest.php`, build a real `TelegramStoreChannel` over `FakeStoreApi`, call `findMessagesByName('x')`, and assert `(new ReflectionFunction($entry['fetch']))->getNumberOfRequiredParameters() === 0`. Without that, the next arity change re-bakes the bug.

**Early signal that proves it wrong:** the reflection assertion returns 1 (you edited the wrong producer), **or** any `tests/Backup/*` test starts throwing `ArgumentCountError` (you over-applied and touched `TelegramVault`).

**Interactions:** this is the unblocker for §3's `M16` sub-item (the `fetchChunkPlain` limit-1 shadowing — a manifest message can win `$entries[0]` because it is newest). Fixing arity makes `StoreService::get()`/`verify()`/`TelegramTier` actually execute, at which point that shadowing becomes the next crash. They are sequential, not parallel: **arity first, shadowing second.**

---

## 2. S2 — Durable backup chunks swept as the hot cache

**Precondition (both must be configured simultaneously):** `teleframe.tstore.cache=minio` **and** `teleframe.backup.driver=s3`.

Key shapes on the wire:
- cache data: `"{$bucket}/{$objectSha}/{$chunkN}"` — 3 segments, last segment all digits (`MinioHotCache.php:198-201`)
- cache sidecar: same + `.meta` (`:203-206`)
- durable chunk: `"teleframe-backup/{$setId}/chunks/{$sha}"` — 4 segments (`S3DurableVault.php:622-624`)
- durable manifest: `"teleframe-backup/{$setId}/manifests/{str_pad(seq,16)}"` (`:626-629`)

`isDataKey()` = `! str_ends_with($key, '.meta')` → **true for every durable key**.

Aggravating factor, confirmed: `readMeta()` `:166-172` returns `['atime'=>now,'ctime'=>now]` for a chunkless key, and `EvictionPolicy::select()` `:43-53` sorts `usort($live, atime asc)` — so durable objects carry `atime=now`, sort **last**, and are evicted only after all real cache is gone.

### Options

**(a) Structural predicate on the cache key shape.** Replace `isDataKey()` with: last path segment is all digits (`strspn(bare,'0123456789')===strlen(bare)`), optionally *and* `substr_count($key,'/')===2`. One predicate excludes `.meta`, all 4-segment backup keys, and any future non-cache key.
- **Feasibility:** the shape is produced in one place (`:198-201`) and is a closed form.
- **Cost:** 1 method body + 1 constant. **No data migration** — existing cache objects still satisfy the rule. **No coordinated deploy.**
- **Worse:** this is *inference from a shape*, not namespacing. If the cache key layout ever gains a segment, the predicate must change in lockstep or it silently stops matching — which fails *safe* (cache becomes unevictable) but wastes the budget. It also gives zero protection if a bucket name is ever chosen to collide with a durable prefix.

**(b) Prefix namespacing by construction.** `dataKey()` returns `"teleframe-cache/{$bucket}/{$objectSha}/{$chunkN}"`; `isDataKey()` becomes `str_starts_with($key, self::CACHE_PREFIX)`. Also update `forget()`'s prefix at `:87`.
- **Feasibility:** `dataKey()` at `:198-201` is a single `return` statement; `metaKey()` derives from it; `forget()`'s prefix at `:87` is the only other construction site.
- **Cost:** 2 method bodies + 1 constant. **No data migration is required** — pre-existing cache objects simply stop being recognised and become orphans. That is *free*, because a cache is by definition reconstructible (it refills from Telegram, `StoreService.php:1518`). **No coordinated deploy.**
- **Worse:** an unbounded, never-garbage-collected orphan population persists in the bucket until the operator prunes manually. Also it widens every cache key by 16 bytes of storage per chunk.

**(c) Separate namespace — a second bucket / second gateway.** Requires a new config key, a second `S3GatewayContract` binding, a provider change, and a **real object migration**: everything under `teleframe-backup/**` in the current bucket must be copied to the new bucket, with a failure mode where a half-migrated set has chunks in one bucket and manifests in another — which silently breaks `S3DurableVault`'s atomic read (`readManifests` at `:401-451`).
- **Verified:** there is **no existing separate-bucket config**. `teleframe.tstore.s3` (`config/teleframe.php:571-583`) is the single block, its docblock at `:560-564` explicitly states it drives both consumers, and `S3GatewayContract` is `bind()`-bound to one closure reading only that block (`:726-747`).
- **Cost:** ~1 new config block + 1 new binding + provider branch + docs + a migration script + a coordinated deploy where both buckets must be reachable. **Highest cost by a wide margin.**

### Recommendation

**(b), with (a) as the immediate stop-gap if a prefix change is deemed too invasive for a hotfix.**

Reasoning: (b) is *namespacing by construction* rather than inference from a shape. It is 2 lines, needs no migration (cache orphans are harmless and self-evicting only if you also keep the shape check — see below), and it cannot silently regress when a key layout changes. (c) is the only one that removes the blast radius at the infrastructure level, and it is not worth its migration risk while (b) is available.

**Do (b) *and* keep (a)'s shape check as the inner test** (`prefix matches && last segment is all digits`) — belt and braces costs one `&&`.

**Early signal that proves it wrong:** run `teleframe:tstore prune`, then list the bucket and confirm the object count under `teleframe-backup/**` is **unchanged**, and that `MinioHotCache::stats()['bytes'] <= teleframe.tstore.cache_max_bytes` (67108864, `config:584`) *after* the sweep. Before the fix, stats exceeds the budget by the size of the backup set.

**Interactions:**
- **§3 (prune)**: today the *only* thing reclaiming durable space is this defect. Fixing it makes durable storage grow monotonically, which raises the value of §3's retention work and makes the §4 lock-TTL bug more expensive to trigger by accident. **§2 and §4 should ship together.**
- **M13 is unaffected**: the durable GC excludes manifests by name shape (`S3DurableVault.php:361-368` gives manifest entries a `'m'`-prefixed name, so `Pruner::isChunkName` at `:174-178` never matches them). Orphaned *manifest objects* are never reclaimed by either mechanism.

---

## 3. Prune destroys older generations (M9)

**Verified:** `Pruner::pruneReportingLock()` `:88` builds the keep-set from `$keepHashes` = the caller's latest-manifest `chunk_hashes`, mapped to wire names by `keepSetFor()` `:135-150`. Everything chunk-shaped outside it is deleted `:96-106`. No refcount, no retention, no dry-run. `BackupCommand.php:265` calls it with **no** set id; `:284` prints `prune set=%s {scanned:%d, pruned:%d}` and returns success with no warning about generations destroyed. The mechanism *is* documented — `BackupCommand.php:387` and the warning text at `:455-456` ("Only the newest generation is kept by a prune") — but only on the `status --list` path, never on the prune path.

### Options

**(a) Retention count — keep the last N generations' chunks.**
Requires reading *older* manifests' `chunk_hashes`. `TelegramVault::listManifests()` `:328-355` and `S3DurableVault::listManifests()` `:315-341` return **summary rows**, not manifest data — so this needs a **new `VaultInterface` method** (`manifestByGeneration()` or similar), implemented on `TelegramVault`, `InMemoryVault`, `S3DurableVault`, **plus every test fake**.
- **Cost:** 1 interface method + 3 production impls + 3+ fakes + `Pruner` keep-set union + `BackupCommand` option. **This IS a coordinated deploy** — the interface widens, so partial application breaks every implementor at once.
- Data migration: none (reading history, not writing it).

**(b) Dry-run / force-gate.**
`Pruner::pruneReportingLock(..., bool $execute = true)`; when `$execute` is false, skip `$vault->delete()` and count into a `prunable` stat instead. Add `--dry-run` and `--force` to `BackupCommand`. Add a loud warning line when `pruned > 0`, reusing the exact wording already written at `:455-456`.
- **Feasibility:** the loop body `:96-106` is a 10-line foreach with a single `$vault->delete($name)` call to gate.
- **Cost:** ~15 lines total. **No interface change. No data migration. No coordinated deploy.**
- **Worse:** a dry-run by *default* changes the operator's workflow — anyone with a working `prune` cron suddenly gets a no-op. That is the safe direction but it is a silent behaviour change for an unattended job.

**(c) Refcount chunks across every manifest.**
Same interface problem as (a), plus an O(generations × chunks) walk. Strictly more expensive than (a) for the same outcome, and (a)'s retention count gives the operator the actual control they want.

### Recommendation

**Ship (b) now — it is strictly additive, cannot destroy anything that was not already destroyed, and is ~15 lines with no interface change. Defer (a).**

Concretely: `--dry-run` reporting what *would* be pruned; and a `--force` requirement when `pruned > 0`, so an unattended cron that suddenly starts deleting generations fails loudly instead of succeeding quietly. That is the minimum that converts a silent, irreversible, undocumented loss into a loud, deliberate one.

(a) is the real fix but it is a coordinated deploy across 6+ implementors and must not be attempted as a patch on top of a hotfix.

**Early signal that proves it wrong:** `teleframe:backup prune --dry-run` on a set with ≥2 generations prints `would-prune:N` with N > 0. If it prints 0 on a set where `status --list` shows two generations with *different* chunk counts, the keep-set is already broader than the ledger claims.

**Interactions:** (b) is the safety floor that makes §4's lock fix non-catastrophic. Together: `--force` bounds the blast radius of a lost lock to "the operator explicitly asked". **Ship (b) before or with the §4 refresh.**

---

## 4. Backup lock TTL vs. the work it guards

**Verified:** `LOCK_TTL_SECONDS = 14400` (`BackupRunner.php:58`); acquire `SET key token NX EX 14400` (`:313-318`); release Lua compare-and-delete (`:350`); **no refresh anywhere** (zero `EXPIRE`/`expire(`/`pexpire` hits in `src/Teleframe/Backup/*.php`). `setLockConnection()` at `:361` is an existing injection seam — a fake Redis is already available (`tests/Backup/LockRedisConnection.php`).

**The correct arithmetic (the brief's "4GiB premium" framing is wrong):** `BackupRunner` uploads **one Telegram message per chunk**, and `teleframe.backup.chunk_size` defaults to `4194304` (4 MiB, `config:466`). A 4 GiB source therefore produces **1024 sequential `sendDocument` round-trips**. At a modest 3 s each → ~51 min. At 15 s each (a slow link, a rate-limit backoff) → **~4.3 h, which exceeds the TTL.** The failure mode is specific and severe: a backup's chunks are content-addressed and uploaded *before* the manifest is written at the end, so mid-flight chunks are **orphans by definition** — they are not in the previous manifest, therefore not in prune's keep-set, therefore deletable. The lock is the *only* thing preventing a concurrent prune from destroying an in-flight backup.

### Options

**(a) Periodic refresh with compare-and-refresh Lua.**
`if redis.call('GET',KEYS[1])==ARGV[1] then return redis.call('EXPIRE',KEYS[1],ARGV[2]) end return 0`, driven from `BackupRunner::run()`'s per-chunk loop every `TTL/3`.
- **Killed mid-refresh:** the refresh is a single atomic Lua script. It either executed (TTL extended) or did not (TTL continues from the last success). There is **no window in which the lock is lost or stolen** — strictly better than a read-then-write.
- **The part that is easy to get wrong:** the return value must be checked. A `0` return means the lock expired and someone else holds it — **the runner must abort**, not continue. A refresh loop that ignores its own return value converts a lost lock into a silent double-run.
- **Cost:**1 Lua constant + ~10 lines in the chunk loop + an abort path. Existing seam (`setLockConnection`) already supports a test.

**(b) Size the TTL to the worst case.**
There is **no ceiling** on a backup set's size, so you can only pick a TTL large enough for a normal run. This trades directly against the property documented at `:57` — *"a holder that dies without releasing wedges the set for at most this long"* — and against the crash-wedge recovery that `Prune` depends on. Insufficient alone.

**(c) Both: refresh + raise the floor.**
Refresh at `TTL/3` **and** raise the floor to, say, 24 h, so a process killed mid-refresh still leaves a generous recovery window.

### Recommendation

**(a) as the mechanism, plus a modest TTL floor raise as (c).** Refresh is what actually closes the window; the floor raise is what makes the crash-wedge tolerable while a refresh is in flight.

**Which is safer if the process is killed mid-refresh — (a) or (b)?** **(a), unambiguously.** Lua compare-and-refresh is atomic: a kill leaves the TTL at whatever the last *successful* refresh set it to, and never removes or reassigns a lock. Under (b) the kill behaviour is fine too, but (b) provides no protection at all during the run — the TTL is a fixed countdown that a sufficiently long run outlives regardless of how it dies.

**What it makes worse:** a refresh loop adds a Redis round-trip to the backup hot path, and introduces a "lost the lock" abort path. A spurious abort (a Redis blip during refresh) kills a backup that was making fine progress. That abort is *safe* — chunks are content-addressed and `BackupRunner` dedups via `$known[$hash]` (`:192-196`), so the next run re-uploads nothing — but it is noisy and it converts a transient dependency blip into a failed run. Refresh failure should warn and continue, not abort; only an explicit `0` (lock demonstrably gone) should abort.

**Early signal that proves it wrong:** expose the live TTL of `tg:backup:lock:<set>` in `teleframe:backup status`. If TTL is already deep into its countdown shortly after acquisition, or if a refresh returns `0` on a run that should still hold it, the mechanism is not firing.

**Interactions:** ships with §3 (b) — a lost lock then requires `--force` to become destructive. **§3 and §4 should be one change.** Also gates §2: once §2 stops the cross-tier sweep, a lost lock no longer gets an accidental second helping hand from the cache eviction path.

---

## 5. Restore hash verification (H4)

**Verified, and the good news is structural:** `Restorer.php:57-62` iterates `$entry['chunks']` — and each element **is** the plaintext sha256 content address, because `Chunker.php:30` emits `['hash' => hash('sha256', $block), …]` and `BackupRunner.php:196` does `$fileChunks[] = $hash`. The loop already holds both the plaintext **and** its expected digest in the same variable pair. **The check costs one `hash_equals` per chunk and requires no manifest format change and no data migration.**

`$entry['size']` (`BackupRunner.php:212`) is likewise present and likewise unused by `Restorer`.

The AEAD already catches substitution/truncation (`VaultCrypto.php:166-168`, `TAG_FINAL`), so ciphertext tampering is *not* what the new check adds. What it adds is **label** verification — it catches the case where `wire_chunks` maps a plaintext address to the *wrong ciphertext document* (`BackupRunner.php:207`), or where a manifest's `files[].chunks[]` names the wrong content. That case decrypts cleanly today and prints **SUCCESS** with the wrong bytes on disk. `TelegramVault.php:531-533`'s docblock — *"a mislabelled document still fails its hash"* — is **currently false on the restore path**; it is only true of `Verifier`.

### Where the check goes

`Restorer.php:57-63`, inside the chunk loop, immediately after `decryptChunk`:

```
per chunk:  hash_equals($hash, hash('sha256', $plain))  → throw
per file:   strlen($content) === $entry['size']         → throw   (after Chunker::reassemble)
```

### Blast radius — the question asked**I enumerated every `Restorer::restore` call site in the repo (14 sites across `tests/Backup/` and `tests/Laravel/Store/`). Every single one either runs the real `BackupRunner::run()` or uses `BackupW26Test::seedVault()`, which computes `$hash = hash('sha256', $content)` at line 254.** The one synthetic-hash fixture in the suite — `BackupW26Test.php:77`, `'a'.str_repeat('0',63)` — belongs to a manifest-*sealing* test that never restores. `RestorerTest.php:85`'s `'probe-N'` hashes belong to an `InMemoryVault` tamper test, not a restore path.

> **Test blast radius: ZERO. No fixture must change.**

**Production blast radius — the honest answer is UNVERIFIED.** The population that would newly fail is manifests whose chunk labels disagree with the bytes `getChunk` returns. A self-produced manifest is always self-consistent (the runner hashes the bytes it split in the same breath), so a healthy set will not newly fail. The realistic members of the newly-failing population are (i) a `wire_chunks` mapping written wrong, (ii) a hand-repaired or hand-edited manifest, (iii) a manifest produced by a different writer version. **I cannot quantify how many real deployments are in that population** — and the ledger's characterisation ("latent mislabels vs real corruption") cannot be resolved from source alone.

### What it makes worse — and this is the real cost

**A restore that currently completes on a partially-repaired vault will now stop at the first bad chunk, leaving the target directory PARTIALLY written.** Today it writes everything and reports success. `Restorer::restore()` writes files one at a time (`:71`), so a failure at file *N* leaves files 1…N-1 on disk — indistinguishable from a complete restore to an operator who does not check the returned `{files, bytes}` count against the manifest. That is arguably *worse* than the current wrong-bytes behaviour, because a partial restore is harder to notice.

Mitigation, if it matters: write to a temp name and `rename()` per file so the final tree is all-or-nothing per file, or restore to a staging directory and move on full success. That is a second, independent change — do not bundle it.

### Recommendation

**Ship the check.** One comparison per chunk, zero migration, zero fixture churn, and it makes a currently-false docblock true. But **gate it on a pre-flight sweep**: run `teleframe:backup verify` **with a passphrase** (`Verifier::verifyWithKey`, which already does exactly this comparison at `:121`) across every existing backup set, `--sample=all`, **before** shipping. That converts the UNVERIFIED blast radius into a number and tells you whether you are about to break a real restore.

**Early signal that proves it wrong:** `verifyWithKey --sample=all` returns non-zero `corrupt` on any healthy set you did not expect to be corrupt. That means a mislabel class exists in the wild and the restore check will start failing restores that "used to work" — in which case the incident, not the check, is what needs fixing, and the check should ship **after** the affected sets are repaired, not instead of it.

**Interactions:** none. This is the most independent fix in the cluster and can ship in parallel with everything else.

---

## 6. S8b — `delete()` over-deletion

**Verified mechanism.** `StoreService::delete()` `:368-371` collects ids via `messageIdsFor($channel, $prefix, $peer)`. `messageIdsFor` `:1766-1776` takes **every** entry with `id > 0` and no filter. `findMessagesByNameIn` `:905-910` → `UserAccountScope::searchMessages` `:201-215` → **`messages.search` with `'q' => $query`, `filter => inputMessagesFilterEmpty`** — a server-side substring/token match, not a LIKE on an exact name.

Over-deletion is **structural, not incidental.** `MetadataMessage::render()` `:54` emits `self::MARKER.' '.$manifest->name()` = `"TFSTORE1: foo"`. Deleting object `foo` searches the literal string `"TFSTORE1: foo"`, which is a **substring of `"TFSTORE1: foo-bar"`**. So `delete('foo')` can delete `foo-bar`'s metadata message.

The **chunk loop is low-risk**: `chunkDocName()` `:271-281` returns a full 64-hex digest, effectively collision-proof as a substring needle.

The **precedent is in the same class**: `TelegramStoreChannel::ensureRegistry()` `:501` does `if (str_starts_with($name, ChannelRegistry::MARKER))`. This is a known pattern `delete()` omits — a gap, not policy.

Also relevant: `messageName()` `:980-1005` returns the **document filename** for media documents and the **full message text** for text messages. So for a metadata message, `$entry['name']` **is** the complete `"TFSTORE1: foo\n\`\`\`json\n…"` text — which means `MetadataMessage::nameFromText($entry['name'])` works directly on it, for free.

### Options

**(a) Local filter in `messageIdsFor` using the already-fetched rows.**
- Metadata entries: `MetadataMessage::nameFromText($entry['name']) === $wantedName`.
- Chunk entries: `$entry['name'] === $docName` (exact equality).
- **Does the extra listing cost matter? No — and the framing inverts the concern.** The rows are **already fetched**: `findMessagesByNameIn` has already round-tripped to Telegram and materialised up to 100 entries before `messageIdsFor` sees them. Filtering locally costs **zero additional I/O**. The real cost of this shape is the *opposite*: `limit=100` means a bucket with >100 substring matches causes **under**-deletion — real matches beyond the first 100 are never returned. That is a separate latent bug, unaddressed by any option here.

**(b) Server-side narrowing.**
**This option does not exist.** `messages.search` exposes no prefix operator; it is substring/token matching. There is no server-side query that expresses "starts with". Pricing it as a genuine alternative is a false choice.

**(b′) The only server-side-*exact* route: stop searching.** Use `TelegramStoreChannel::listAllEntries()` `:537-545`, which walks `getHistory` uncapped and returns `{id, name}` from real rows — exact names, no search, no substring. Cost: a full channel walk per `delete()` (up to `LIST_HARD_CAP` 10000 messages, `TelegramVault.php:57`). That is not a "narrowing", it is a categorically more expensive mechanism, and it also removes the 100-row under-deletion bug.

### Recommendation

**(a).** It is correct, free (zero extra I/O), ~6 lines, no interface change, no migration, no coordinated deploy, and it makes `delete()` use the same predicate the rest of the class already uses.

**Note the honest scope:** (a) fixes *over*-deletion completely and leaves *under*-deletion (the `limit=100` truncation) untouched. That is the right trade — over-deletion is irreversible data loss, under-deletion leaves a stale message that `sync` will reconcile.

**Early signal that proves it wrong:** a bucket containing objects `foo` and `foo-bar`; `delete('foo')` currently deletes two messages. After (a) it deletes one. If it still deletes two, `MetadataMessage::nameFromText()` is not returning the parsed name for the entry shape `messageIdsFor` receives — check that `$entry['name']` is the full text (verified: `messageName()` returns `$text` for non-media rows).

**Interactions:** none. Independent and shippable in parallel.

---

## 7. Remaining lane findings — compact options

| ID | Options | Recommendation | Cost / signal |
|---|---|---|---|
| **H3** `$highestGeneration` process-local (`TelegramVault.php:70`, checked `:301-306`) | (a) persist the high-water mark durably (a PSR-16 key, alongside `RelayActiveAccount`); (b) derive the max generation from the full manifest history at construction; (c) status quo | **(b)** — the manifest history is already walked uncapped by `listManifests()` `:328-355`; seeding `$highestGeneration` from it costs ~5 lines and no new persistence. (a) adds a second source of truth that can disagree with the channel. | Low. Signal: delete gen41 via `deleteMessages`, restart the process, then `backup run` — expect two manifests numbered 41. Interacts with §4 (both are "the vault's state is only as good as its last read"). |
| **H5** `PostgresDumper.php:99` success == `$exit===0`; `DumpResult::$bytes` never read; `DatabaseTarget.php:140-143` un-dashed `database` in argv | (a) require non-zero `bytes` AND exit 0; (b) parse `pg_dump` stderr for errors; (c) status quo | **(a)** — `$bytes` is already computed and already in the result type; the check is one condition. Note (b) alone is unreliable (pg_dump writes benign notices to stderr). | Low. Signal: `pg_dump -t nonexistent` returns exit 0 with a header-only dump — the ledger's own repro. The argv issue is *not* shell injection (`proc_open` gets an argv array at `:159`); the guard is argument-shape hardening only. |
| **H6** `MemoryHotCache::put` throws >`maxBytes` (`MemoryHotCache.php:51-58`); `StoreService.php:1524,1540` unguarded; docs claim cache failures are soft | (a) make the cache tier swallow-and-log, matching `docs/store.md:209`; (b) clamp instead of throw; (c) status quo | **(a)** — it makes the code match the documented contract rather than editing the docs. (b) silently stores a truncated cache entry, which is worse. | Low. Signal: `put()` a 100 MB object with the default 67108864 budget, then `get()` it — returns `false` and the read path re-fetches a permanently-unfetchable object. |
| **H7** `putFromJob()` never compares `$job->accountId` to `$this->accountId` (`StoreService.php:186-226`) | (a) reject mismatched account ids; (b) re-stamp from the job; (c) status quo | **(a)** — the payload's account id is as trustworthy as the queue's publisher; the sync path is safe *by construction* only because there is no second publisher. | Low. Signal: two hosts sharing `tstore.upload`; B's bytes land in A's index. |
| **H8a** no in-flight dedup on cache miss (`StoreService.php:1498-1542`); minio tier adds an S3 PUT to the read path | (a) per-(bucket,sha,chunk) single-flight lock; (b) negative-cache stampede breaker; (c) status quo | Defer. **(a)** is correct but the lock scope interacts with §1 — get the arity fixed first so the read path is reachable, then measure the herd before optimising it. | Medium. Signal: N concurrent `get()`s for one uncached chunk produce N Telegram downloads. |
| **M10** `MODE_SEALED, queued:true` → `fromArray()` throws at `:188` **before** the unlink at `:223` ⇒ plaintext spool leaked 3×, then DLQ | (a) unlink in a `finally`; (b) validate before enqueue | **(a)** — move the `@unlink` into a `finally` so the spool is destroyed on any terminal outcome. Ordering (validate-then-enqueue) is better still but changes when the caller learns the payload was rejected. | Low. Signal: a sealed queued upload to an unsealed target, then count the surviving spool files. |
| **M11** chunks→manifest→upsert has no transaction (`StoreService.php:1350-1384`); `putChunk()` never dedups | (a) upsert the index row **before** posting the manifest, and repair on next `verify`; (b) idempotent chunk put keyed by content address | **(a)** — the index row is cheap and idempotent; posting it first means a crash leaves an over-claim rather than an unbacked claim. Note `retainLocal()` default already makes a missing row fail *closed*. | Medium. Signal: kill between `:1380` and `:1382`, then `exists()` returns false for an object that is genuinely on the channel. |
| **M12** `AwsSdkS3Gateway.php:61-75` `catch(\Throwable){return false;}` collapses every transport failure into "not found" | (a) catch only the not-found condition; (b) status quo | **(a)** — it contradicts the class's own docblock `:76-79`. Use the gateway surface's own not-found signal rather than a blanket catch. | Low, but **cross-cutting**: it is the reason `S3DurableVault.php:178` says "chunk not found" and `:256` says "sequence taken by concurrent writer" for what may be a timeout. |
| **M13** transient read error orphans a manifest and takes the next sequence; `getLatestManifest()` fetches **every** manifest on **every** call (`:401-451`) | (a) index manifests by generation in the object listing, fetching only bodies as needed; (b) status quo | **(a)** — the `list()` already returns every key; the bodies are the expensive part. | Medium. Signal: `getLatestManifest()` latency grows linearly with orphaned manifests. |
| **M14** dumper/restorer spin loop with no deadline and no `proc_terminate` (`PostgresDumper.php:175-205`, `MysqlDumper.php:170-200`, `DatabaseRestorer.php:191-239`) | (a) wall-clock deadline + `proc_terminate` on expiry; (b) status quo | **(a)** — a stalled child holding the watchdog untouchable is worse than a failed dump. | Low. Signal: a pg_dump against a black-holed socket spins forever with no watchdog touch. Interacts with H5: a deadline converts a silent hang into the failed-dump signal H5 must handle. |
| **M15** hot-cache `bind()` vs `singleton()` | — | **REFUTED.** Resolved once inside the `singleton()` at `:837`; the `bind()` at `:706` is inert. The real (documented) property is that an in-process cache is per-request under php-fpm — correct behaviour, wrong finding. **Do not "fix".** | — |
| **M16** sub-items | `listManifests()` bypasses the tripwire → seed `highestGeneration` from it (same fix as H3). `Pruner::setIdOf` swallows the rollback → return the manifest's set or rethrow. `fetchChunkPlain` limit-1 shadowing → select by exact `name` match, not `$entries[0]`; **must ship after §1.** `AmqpUploadQueue.php:107-113` returns the account id as the job id → use a per-job id. `putFromJob()` trusts payload `size` → `filesize()` cross-check. `TelegramTier.php:209` computes a hash that `:1131-1139` discards → either use it or delete it (docs/store.md:129-131 says it should be used). | Sequence strictly: **H3/M16-tripwire → §1 → M16-shadowing.** | The shadowing item is **the next crash after §1** and is invisible until then. |
| **Wave4 H2** stream length never compared (`StoreService.php:1306-1308`) while the bytes path checks (` :1232-1234`) | (a) compare `stream_copy_to_stream()` result to `fstat()['size']`; (b) status quo | **(a)** — the asymmetry is explicit in the source. Low impact: `ChunkPlanner::readPart()` `:145` checks `fseek`, so pipes fail loudly. | Low. Signal: a seekable resource reporting `fstat()['size'] === 0` while yielding bytes → a self-consistent size-0 manifest and `SUCCESS`. |
| **Wave4 H3** `UploadJob::$chunkShas` declared (`:59`), never populated, never read | (a) populate it and verify on the worker; (b) delete the field | **(a)** — the field is the control that was *meant* to catch Wave4 H3's silent truncation. Deleting it removes the only trace that the gap was known. | Low. Signal: a temp file longer than `$job->size` uploads only the first N bytes and `verify()` still returns `ok=true`. |
| **Wave4 M4** `fetchDocument()` unbounded buffer (`TelegramStoreChannel.php:667-684`) | (a) ceiling from `$document['size']`; (b) status quo | **(a)**. Note the ledger's own refutation: truncation is **not** exploitable (every consumer fails closed — per-chunk sha256, `assertAssembledHash()` `:1741`, `reclaimLocal` `:884`). This is a memory bound, not a correctness fix. | Low. |
| **Wave4 M5** `StorageMedia::readFromDisk()` no bytes-written check (`:36-62`) | (a) count and compare | **(a)** — but note **zero call sites repo-wide**. Latent trap for the next caller, not a live defect. | Trivial. |
| **Wave4 M6** presence-listener clobbers a full-identity `tf_store_media` row (`UpdateStoredTstoreListener.php:90-99`) | (a) zero-identity guard in `EloquentStoreIndex::upsertMedia` (`:115`) — never write `doc_id=>0` over an existing positive id; (b) listener checks for an existing row; (c) status quo | **(a)** — the guard belongs at the writer, so *every* future zero-identity writer is covered, not just this listener. The lane's own rank puts this second overall. | Low. Signal: after a full `cacheMediaRow` write (which costs a full document download), any later `UpdateStored` destroys the identity and the content proof silently. |
| **Wave4 M7** listener admits `messageMediaWebPage` then writes `media_type => Document` (`UpdateStoredTstoreListener.php:81,91`) | (a) screen on `MediaType::isWireType()` | **(a)** — matches the screen every other caller already performs. Safe direction: every consumer already refuses `doc_id=0`. | Trivial. |
| **Wave4 M8** BotMap controller has no auth middleware, one shared secret | Out of cluster (identity/botmap, not store). | Flag to the identity lane. The shared-secret model is documented and deliberate; the finding is about *scope*, not replay. | — |

---

## 8. RECOMMENDED SEQUENCE — and what must ship together

```
WAVE A — independent, no ordering constraints. Dispatch in parallel.
────────────────────────────────────────────────────────────────  A1  §1  S1 arity           1 line   (TelegramStoreChannel.php:964) + arity test
  A2  §6  S8b delete() filter ~6 lines (messageIdsFor + nameFromText equality)
  A3  §5  restore hash check  ~3 lines (Restorer.php:57-63)   ← but see the pre-flight gate below
  A4  §7  H5, H6, H7, H10, M12, M14  (small, local, no shared surface)

 A3 GATE: run `teleframe:backup verify` WITH a passphrase, --sample=all,
 across every existing set, BEFORE shipping. If corrupt > 0,
           repair those sets first. This converts the UNVERIFIED blast
           radius into a number.

WAVE B — one coordinated change. §3 and §4 MUST ship together.
──────────────────────────────────────────────────────────────────────────
  B1  §3(b) prune --dry-run / --force + the generations-destroyed warning
  B2  §4(a) lock refresh (compare-and-refresh Lua, TTL/3) + floor raise
      Rationale: a lost lock is only survivable once prune is gated.
      Either alone leaves a bad day.

WAVE C — depends on A1. The arity fix makes the read path reachable for the first time, which un-blocks M16's shadowing item.
──────────────────────────────────────────────────────────────────────────
  C1  H3 seed $highestGeneration from the manifest history C2  M16  select the chunk entry by exact name match, not $entries[0]
 ← THE NEXT CRASH AFTER A1. Invisible until A1 lands.

WAVE D — infrastructure. Expensive; do not start until A and B are proven.
──────────────────────────────────────────────────────────────────────────
  D1  §2(b) prefix namespacing for the cache tier  (+ (a) shape check)
  D2  M11, M13, M15(defer/H8a after measurement)
  D3  §2(c) separate bucket — ONLY if (b) proves insufficient
```

**Hard ordering constraints, stated as constraints:**

1. **A1 before C2.** `fetchChunkPlain`'s `$entries[0]` shadowing cannot be observed while every call throws `ArgumentCountError`. Fixing C2 first is a fix to dead code.
2. **B1 and B2 together.** A lock refresh without a prune gate halves the failure window and leaves a cron free to exploit it. A prune gate without a refresh leaves the operator gating on a lock that is not actually held.
3. **A1 must NOT be over-applied to `TelegramVault.php:833/866`.** Doing so breaks `FakeVaultApi::entryOf` `:202`, which genuinely uses `$name` to index `$this->documents`. The single most likely way to turn a one-line fix into a broken change.
4. **A3 is gated, not blocked** — the pre-flight sweep is a *sequencing* requirement inside A3, not a dependency on another change.
5. **D1 after B.** Once the cache tier stops sweeping durable chunks, durable storage grows monotonically. Retention (§3b) must be live before that growth becomes visible.

---

## 9. UNVERIFIED — claims I could not settle from source

1. **How many real deployments carry a mislabelled chunk in a manifest.** This is the entire blast radius of §5 and it is not derivable from the repo. Only `verifyWithKey --sample=all` against live sets answers it. **This is the recommended pre-flight gate.**
2. **Whether a real-world backup set actually exceeds 4 h.** The mechanism is proven (`14400` vs. chunks × round-trip); the *frequency* depends entirely on set size and link latency, neither of which is knowable here. The `4 GiB premium` figure cited in the brief belongs to `ChunkPlanner` (TStore), not to `BackupRunner` — **that framing should be corrected before it reaches a plan.**
3. **Whether `messages.search` over Telegram's actual backend does strict substring matching, token matching, or something fuzzier.** The over-deletion in §6 is proven from `MetadataMessage::render()` `:54` alone — the rendered prefix `"TFSTORE1: foo"` is a literal substring of `"TFSTORE1: foo-bar"`, so *any* substring-matching backend over-deletes. But the exact *breadth* of over-deletion depends on the backend and is not determinable here.
4. **Whether `MinioHotCache`'s chunkless-sidecar fallback (`:166-172`) is already producing immortal entries in production.** The code path is confirmed; whether any deployed bucket has sidecar-less keys is not.
5. **`MemoryHotCache`'s `maxBytes` semantics under `enforceBudget()`** — whether an oversize `put` that throws is retried by any caller, or silently lost. The throw is confirmed; the retry behaviour was not traced.
6. **`H8a`'s actual herd size.** The missing dedup is confirmed; how many concurrent workers actually collide depends on deployment fan-out. Measure before building the lock.
