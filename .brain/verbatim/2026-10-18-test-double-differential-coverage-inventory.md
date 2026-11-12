In the PHP repo /home/codeh/Documents/projects/teleframe, find test doubles (fakes, in-memory implementations, stubs) that many test files trust, and report which ones have NO differential test. Do not commit or push. Do not modify any existing file.

# WHAT A DIFFERENTIAL LANE IS, and why

This repo's standard `docs/standards/testing-method.md` names layer **L5** — "same calls against the double AND the real thing, proving the double has not drifted" — as **this repository's gap**, and says mutation testing cannot find this class of bug.

A shipped defect (NEW-1) discarded 499 of every 500 messages behind a green suite because a test double fed a shape production never emits. Three lanes have already been built and each found something:
- `tests/Handler/CacheDifferentialTest.php` — found a real shipped defect
- `tests/Handler/FakeDispatcherShapeDifferentialTest.php` — found a structural testability gap
- `tests/Backup/VaultDifferentialTest.php` — confirmed agreement

# YOUR TASK — INVENTORY ONLY

1. Find every test double in the repo. Look for: classes in `src/**` implementing a `*Interface`, and classes named `Fake*`, `*Double*`, `InMemory*`, `Array*`, `Stub*`, `*TestCase` helpers, plus anything in `tests/Support/`, `src/Teleframe/Testing/`.

2. For EACH double, determine:
   - its FQCN and file path
   - **which interface it implements**, if any
   - **which OTHER implementation(s) of that same interface exist** — this is the differential partner. If there is no second implementation, say so explicitly; that is itself a finding.
   - **how many test files reference it** (`grep -rl <ClassName> tests/`)

3. For each double, determine whether a DIFFERENTIAL TEST already exists: a test that runs the same operations through the double AND through its partner and asserts they agree. Note which of the three lanes above cover which doubles.

4. **Rank the uncovered doubles by (test files depending on them) x (divergence risk)**, and name the top 3 with the specific reason each is risky.

# ALREADY COVERED — do not re-report these
- `InMemoryCache` vs `FilesystemCache` (covered by CacheDifferentialTest)
- `FakeDispatcher` bus shape (covered by FakeDispatcherShapeDifferentialTest)
- `InMemoryVault` vs `TelegramVault` (covered by VaultDifferentialTest)
- the Redis adapter (covered by existing tests/Bus/RedisDoubleDifferentialTest.php)

# HARD CONSTRAINTS
- NEVER run `vendor/bin/phpunit` with no path argument. Never run tests/Ingest, tests/MySql, tests/Pg, tests/Schema wholesale.
- Every command needs `timeout -k 5 <secs>`.
- Do NOT write or edit any file. This is inventory only. If you want to probe behaviour, use `php -r` in /tmp.
- If something is genuinely uncertain, say "uncertain" rather than guessing.

# REPORT
A table: double → FQCN → interface → partner implementation → test files depending on it → differential exists? → risk reason.
Then the top 3 ranked, each with a concrete one-line reason.
Then anything that made you stop short, named precisely.

Evidence only. Every count must be a number you actually saw in command output.

I'll start by exploring the repo structure and finding all test doubles.

Now the inventory. Let me sweep for doubles systematically.

Now let me count dependents per double.

No files were created or modified — all commands were reads. The working tree was already dirty at session start (57 entries, including the four differential lanes); nothing in it is mine.

# Test-double inventory — Teleframe

**Method.** Enumerated every `*Interface` in `src/` (30 hand-written; the ~600 `Tl*AbstractData` are generated schema data, not seams), built an implementor map for each, then swept `src/**` and `tests/**` for double-shaped names plus every `class … implements|extends` inside `tests/`. Differential existence was decided by locating files that reference **both** sides of a pair, then reading the candidate's assertions to see whether it compares them or asserts each side independently.

**Differential lanes that actually exist — 4, plus one that is not one:**

| Lane | Covers |
|---|---|
| `tests/Handler/CacheDifferentialTest.php` | `InMemoryCache` ↔ `FilesystemCache` |
| `tests/Handler/FakeDispatcherShapeDifferentialTest.php` | `FakeDispatcher` fixture shape ↔ `IngestConsumer` |
| `tests/Backup/VaultDifferentialTest.php` | `InMemoryVault` ↔ `TelegramVault` |
| `tests/Bus/RedisDoubleDifferentialTest.php` | `ArrayRedis` ↔ `LaravelRedisAdapter` |
| `tests/Bus/SinkCommitOrderDifferentialTest.php` | **not a double-vs-real lane** — asserts `RedisStreamSink`'s two-phase ordering against injected recorders. Found it; excluded it from the coverage set. |

Nothing else in `tests/` carries the word "differential" (grep across 4,564 test files returned only cross-references between these five).

---

## The table

`deps` = number of test files naming the class, **definition file excluded**.

### A. Pure test doubles (`tests/`)

| Double | FQCN | Interface | Partner impl. | deps | Differential? | Risk |
|---|---|---|---|---|---|---|
| `FakeUserScope` | `Tests\Support\FakeUserScope` | *extends* `Core\Services\UserAccountScope` (abstract, 0 abstract methods) | real `UserAccountScope` + `MTProtoClient` | **25** | **NO** | Fabricates a wrapper shape — see #2 |
| `FakeStoreApi` | `Tests\Support\FakeStoreApi` | **none** | `TelegramStoreChannel::scopeApi()` callable map | **23** | **NO** | No interface at all — see #3 |
| `ArrayCache` | `Tests\Support\ArrayCache` | `Psr\SimpleCache\CacheInterface` | `InMemoryCache`, `FilesystemCache` | **19** | **NO** | Ignores TTL — see #1 |
| `ArrayLogger` | `Tests\Support\ArrayLogger` | `Psr\Log\AbstractLogger` | any real PSR-3 / `NullLogger` | **18** | **NO** | Trivial 1-method body; low real risk |
| `ArrayContainer` | `Tests\Support\ArrayContainer` | `Psr\Container\ContainerInterface` | `Illuminate\Container\Container` | **17** | **NO** | `ServiceNotFound` ≠ Laravel's `BindingResolutionException` |
| `FakeBotClient` | `Tests\Notify\FakeBotClient` | *extends* `Bot\Services\BotClient` | `BotClient` | **10** | **NO** | Backs the Telegram Bot API; docblock records a real defect here already |
| `RecordingQueue` | `Tests\Notify\RecordingQueue` | `Notify\NotificationQueueContract` | `LaravelQueueNotificationQueue`, `AmqpNotificationQueue`, `SyncNotificationQueue` | **7** | **NO** | 3 real impls, no lane |
| `FakeVaultApi` | `Tests\Support\FakeVaultApi` | **none** | `TelegramVault` api map (8 `API_KEYS`) | **6** | **partial / uncertain** | Used *as* `TelegramVault`'s api inside `VaultDifferentialTest`, so `InMemoryVault`↔`TelegramVault` is proven **over** this double — but the double itself is never compared to real Telegram |
| `RecordingBotClient` | `Tests\BotMap\Support\RecordingBotClient` | *extends* `BotClient` | `BotClient` | **4** | **NO** | Scripted canned envelopes; no real-response cassette |
| `FakeS3Gateway` | `Tests\Laravel\Store\FakeS3Gateway` | `Laravel\Store\S3GatewayContract` | `AwsSdkS3Gateway` | **4** | **NO** | Owns its interface (low per doc), but shapes are hand-written |
| `SleepRecorder` | `Tests\Support\SleepRecorder` | none | real `sleep()` | **4** | **NO** | Clock only; doc rates this "the pattern to copy" |
| `StoreScheduleUpsertDouble` | `Tests\Store\StoreScheduleUpsertDouble` | `Store\Schedules\RecurringScheduleClient` | `SdkTemporalScheduleClient` | **3** | **NO** | Temporal contract |
| `FakeProcessSpawner` | `Tests\Support\FakeProcessSpawner` | `Supervisor\ProcessSpawnerContract` | `SystemProcessSpawner` | **2** | **NO** | Doc rates LOW |
| `FakeAtomicCacheStore` | `Tests\Passport\FakeAtomicCacheStore` | `Passport\AtomicCacheStore` | `RedisAtomicCacheStore`, `CacheNonceRegistry` | **2** | **NO** | Atomicity is the whole point; `getAndDelete` semantics |
| `ScriptedFetch` | `Tests\Support\ScriptedFetch` | **none** (callable) | `UserAccountScope::getHistory()` / `messages.getHistory` | **2** | **NO** | Doc rates **HIGH** — backs Telegram, not us |
| `RecordingConnection` | `Tests\Support\RecordingConnection` | *extends* Illuminate `Connection` | real Redis conn | **1** | **NO** | Redis-only |
| `TtlArrayCache` | `Tests\Handler\ReplayDedupTest.php:148` | `CacheInterface` | `InMemoryCache` | **0** (file-local) | **NO** | 4th PSR-16 double, written to escape #1 |
| `FakeQueueManager` / `FakeNotifyQueue` / `FakeNotifyJob` | `Tests\Notify\*` | `QueueFactory` / `Queue` / `Job` | real Laravel queue | **2** each | **NO** | Laravel-internal |

### B. In-memory implementations that **ship as production defaults** (`src/`) — trusted by tests *and* by the running app

| Double | FQCN | Interface | Partner impl. | deps | Differential? | Shipped as default at |
|---|---|---|---|---|---|---|
| `MemoryHotCache` | `Store\Cache\MemoryHotCache` | `Store\Cache\HotCacheContract` | `Laravel\Store\MinioHotCache`, `NullHotCache` | **26** | **NO** | `TeleframeServiceProvider.php:744` (default `cache=memory`) |
| `SyncUploadQueue` | `Store\Queue\SyncUploadQueue` | `Store\Queue\UploadQueueContract` | `AmqpUploadQueue` | **26** | **NO** | `TeleframeServiceProvider.php:785` |
| `MemoryStoreIndex` | `Store\Index\MemoryStoreIndex` | `Store\Index\StoreIndexContract` | `EloquentStoreIndex` | **25** | **NO** | `TeleframeServiceProvider.php:735`, chosen by a **`Schema::hasTable()` branch** — production silently gets Memory if `tf_store_buckets` is absent |
| `NullSchedulePublisher` | `Store\Schedules\NullSchedulePublisher` | `Store\Schedules\SchedulePublisher` | `TemporalSchedulePublisher`, `SdkTemporalScheduleClient` | **20** | **NO** | bound in **4** providers (`TeleframeServiceProvider:826`, `StoreBackupServiceProvider:494`, `NotifyServiceProvider:224`, `AppServiceProvider:239`) |
| `MemoryBindingWriter` | `Passport\MemoryBindingWriter` | `Passport\BindingWriter` + `PassportProvenanceRecorder` | `EloquentBindingWriter` | **14** | **NO** | — |
| `MemoryNonceRegistry` | `Passport\MemoryNonceRegistry` | `Passport\NonceRegistry` | `CacheNonceRegistry` | **13** | **NO** | — |
| `MemoryCursorStore` | `Backfill\MemoryCursorStore` | `Backfill\CursorStoreContract` | `EloquentCursorStore` | **8** | **NO** | `BackfillCommand.php:1543` |
| `MemoryPassportWire` | `Passport\MemoryPassportWire` | `Passport\PassportWireContract` | `UserScopePassportWire` (**1** test file) | **8** | **NO** | — |
| `MemoryPendingLoginRegistry` | `Passport\MemoryPendingLoginRegistry` | `Passport\PendingLoginRegistry` | `CachePendingLoginRegistry` | **8** | **NO** | — |
| `MemoryBackupRunIndex` | `Store\Backup\MemoryBackupRunIndex` | `Store\Backup\BackupRunIndexContract` | `EloquentBackupRunIndex` — **0 test files** | **7** | **NO** | `StoreBackupServiceProvider.php:183` |
| `SyncNotificationQueue` | `Notify\SyncNotificationQueue` | `Notify\NotificationQueueContract` | `LaravelQueueNotificationQueue`, `AmqpNotificationQueue` | **7** | **NO** | — |
| `NullHotCache` | `Store\Cache\NullHotCache` | `Store\Cache\HotCacheContract` | `MemoryHotCache`, `MinioHotCache` | **1** | **NO** | unconfigured-cache fallback |
| `InMemoryCache` / `InMemoryVault` / `FakeDispatcher` / `ArrayRedis` | — | — | — | 22 / 15 / 8 / 35 | **YES** | (the four existing lanes) |

**Doubles with no second implementation of their interface at all** — findings in their own right:
- `FakeStoreApi` and `FakeVaultApi` and `ScriptedFetch` implement **nothing**. They are `array<string, callable>` bags fed to a constructor that checks only `array_key_exists` over its `API_KEYS` (`TelegramStoreChannel.php:72-83`, guard at `:125`; `TelegramVault.php:120`, guard at `:178`). Key *names* are policed; **every signature and return shape is unconstrained**.
- `ArrayContainer`'s `get()` throws `ServiceNotFound`; Laravel's throws `BindingResolutionException`. No partner behaviour is asserted anywhere.

---

## Top 3 — uncovered, ranked by (dependents × divergence risk)

### 1. `ArrayCache` — 19 test files
It accepts a TTL and throws it away: `tests/Support/ArrayCache.php:24-29` is `set(string $key, mixed $value, null|int|DateInterval $ttl = null)` with the `$ttl` parameter never read; there is no `deadline` map and no `forgetIfLapsed` — the two helpers `InMemoryCache` has (`diff` of method names: `ArrayCache` has `all`, `InMemoryCache` has `deadline` + `forgetIfLapsed`; 89 lines vs 143). **The repo has already been bitten by this exact class of bug and knows it:** `CacheDifferentialTest` found that `InMemoryCache` and `FilesystemCache` disagree on the TTL boundary (`<=` vs `<`, plus opposite readings of TTL `0`), and `tests/Handler/ReplayDedupTest.php:145-146` says in shipped source — *"the in-memory defaults ignore TTL, so expiry is proven explicitly here"* — and writes a **fourth** PSR-16 cache (`TtlArrayCache`, line 148) to escape it. So four PSR-16 doubles exist, three disagree on TTL, and only two are in the lane.

### 2. `FakeUserScope` — 25 test files
It extends the real `UserAccountScope` and overrides exactly one method, `call()`, returning `['_' => 'rpc_result', 'method' => $method, 'params' => $params]` for **every method that is not `updates.getDifference`**. Production `UserAccountScope::call()` (`src/Core/Services/UserAccountScope.php:62-70`) returns `$this->mtproto->call()`'s decoded result verbatim — an `rpc_result` wrapper is a shape it never emits. This is the literal NEW-1 mechanism named in `docs/standards/testing-method.md:18-19` ("a test double fed a shape production never emits"), reproduced in a double that **25 files** trust, spanning `Console/`, `Notify/`, `Store/`, `Backup/`, `Passport/`, `Auth/`, `Daemon/`. Extending the real class gives it *zero* differential power, because every divergent method is the one that was overridden.

### 3. `FakeStoreApi` — 23 test files
No interface. It supplies the 10-key `$api` callable map for `TelegramStoreChannel` in place of `scopeApi()` (`src/Teleframe/Store/TelegramStoreChannel.php:297`), and the only mechanical coupling is `array_key_exists` over the constant. Any change to a real callable's arity or return shape — `findChannel` returning `?array{id, access_hash}` vs a bare int, `historyPage`'s page direction, `searchMessages`' row shape — is invisible, and it backs Telegram itself, which `testing-method.md:113` rates **HIGH** divergence risk. 23 files across `Store/`, `Schema/`, `Laravel/Console/`, `Console/`.

**Runners-up on raw count, ranked below because I found no concrete divergence mechanism for them** — but they are the highest-dependency uncovered cluster and should not be lost: `MemoryHotCache` (26, *shipped default*, partner `MinioHotCache` has only 3 test files), `SyncUploadQueue` (26, *shipped default* — every one of its 26 dependents proves the **synchronous** path, so none of them says anything about the amqp path an operator configures), `MemoryStoreIndex` (25, default selected by a schema-existence branch, so the failure mode is *silent*), `NullSchedulePublisher` (20, bound in 4 providers; 8 test files name both it and `TemporalSchedulePublisher` but each asserts its own branch, never agreement).

---

## What made me stop short — named precisely

1. **Nothing was executed.** "No differential lane exists" is established by static search plus reading candidate files, not by running a suite. I verified the four plausible near-misses by reading them: `tests/Laravel/Store/MinioHotCacheTest.php:13` names `MemoryHotCache` **in a comment only**; `tests/Store/Cache/MemoryHotCacheTest.php:206` constructs `NullHotCache` for a separate null-object test, not a comparison; `tests/Laravel/BackupQueueDriverTest.php` pins each driver's own branch by design (its own header says so); `tests/Notify/QueueRetryContractTest.php:77-85` asserts Laravel-queue values and cross-checks two constants, not two behaviours. A lane expressed without naming both classes (e.g. through a factory list) would not have been caught by my grep. **Uncertain.**
2. **I did not classify all 54 `src/` files that `implements` something.** I filtered by double-shaped naming plus provider bindings. Doubles named without such words, if any exist, are outside this report.
3. **~90 test-file-local doubles** (`MysqlFaultInjectingConnection`, `HeldBackupLockConnection`, `ScriptedConnection extends EncryptedConnection` at `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php:618`, the `*Connection extends PhpRedisConnection` family, the `*Vault implements VaultInterface` family in `tests/Backup/`) are **excluded from the ranking by construction**: each has 1 dependent, so no cross-file blast radius. That is a choice, not a proof — several are wire-level (`ScriptedConnection`, `HeldBackupLockConnection`) and deserve their own assessment.
4. **"Divergence risk" is reasoned from structure, not measured.** Per `testing-method.md:10`, neither coverage nor mutation score can create the missing assertion; I did not run Infection, so I cannot say how many of these divergences a given assertion would actually catch.
5. **`FakeVaultApi` is genuinely uncertain** and I did not resolve it: `VaultDifferentialTest` drives `TelegramVault` *through* it, so the vault's two implementations are compared — but the two things being compared are both double-backed at the bottom edge. Under the standard's own R3 wording ("running the same interaction against the double **and** against the real thing and comparing") it is uncovered. Flagged rather than claimed either way.
6. **`docs/standards/testing-method.md` §3 lists 7 doubles; I found 13 more shared ones it does not list** (`ArrayCache`, `ArrayContainer`, `ArrayLogger`, `FakeStoreApi` and the whole `Memory*`/`Sync*` shipped-default cluster). Whether that is doc drift or deliberate scope is not something reading can settle.
7. **`RecordingConnection`'s `deps` = 1 and `FakeS3Gateway`'s = 4** are the lowest-confidence counts in the table: short class names can collide across `src/` and `tests/`, and I relied on `grep -rl` rather than resolving imports per file. The four top-3 counts (25 / 23 / 19 / 26) I confirmed by listing the files.

<goal_continuation>
<progress_budget>
turns_remaining: 199
tokens_remaining: 3870992
cost_remaining_usd: 50.00
elapsed_seconds: 212
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
