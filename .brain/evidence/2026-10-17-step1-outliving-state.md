# STEP 1 of brain-test-smells — state that OUTLIVES its test

**Date:** 2026-10-17
**Lane:** static analysis of `src/` and `tests/` in `teleframe`, by reading code. Read-only.
**Question:** which state survives its test — statics, singletons, registries, shared fixtures —
and what would a later test in the same process see?

**The rule under test:** *"Anything that outlives the test — static variables, singletons,
registries — is the shared-fixture smell in disguise, in the SUT and in the test framework."*

---

## 0. The confirmed instance this lane started from

`tests/Schema/Mirror/HorizontalEntityRelationsTest.php:327,346` — a test that renamed
`tf_dialogs.peer_id` to `peer_id_renamed` and never renamed it back.

**It is already fixed.** Commit `9d8282c7` ("fix: stale relation gate + a test control that
outlived its test") wrapped the rename in `try { … } finally { … }` at lines 326–349, with the
reasoning in the comment at 320–325. Verified by reading the fixed code, not the commit message:

```php
try {
    Schema::table('tf_dialogs', fn ($t) => $t->renameColumn('peer_id', 'peer_id_renamed'));
    …
} finally {
    Schema::table('tf_dialogs', fn ($t) => $t->renameColumn('peer_id_renamed', 'peer_id'));
}
```

So the yield from *that exact file* is zero. Everything below was found by looking for the
**shape** (a mutation with no restore) elsewhere, not by looking for that file.

---

## 1. Ranked findings — most dangerous first

Severity scale: **run** = every later test in the process; **area** = the whole suite/track;
**class** = this test class only.

| # | Site | State held / mutated | Set-up-only? | Blast radius — what a later test sees | Minimal fix shape | Severity |
|---|---|---|---|---|---|---|
| **1** | `tests/Handler/TeleframeFacadeTest.php` — `setUp()` at :46 has **no** `HandlerRegistry::reset()`, and there is **no `tearDown()` at all**. Four methods register into the shared table: `onMessage` (:78), `on('updateNewMessage')`+`onMessage` (:89–96), `onMessage` (:104), and `app->make(HandlerRegistry::class)` (:127). | `HandlerRegistry::$instance` — a **process-global** `?self` singleton (`src/Teleframe/Handler/HandlerRegistry.php:24`), reached because `TeleframeServiceProvider.php:126` binds `HandlerRegistry::class` as a container singleton delegating to `HandlerRegistry::instance()`. | **YES — set-up-only.** State set in test bodies, never cleared. | **Reproduced: 4 handlers.** A later test in the same process that resolves the table through the container or `instance()` sees 4 stale closures and runs them on every dispatched update. | One line in `setUp()` **and** `tearDown()`: `HandlerRegistry::reset();` — the pattern already used by 12 sibling files (`tests/App/AppRuntimeTest.php:36,42`). | **run** |
| **2** | `tests/Core/Wire/TLRegistryTest.php:94` (`test_only#1cb5c415 …`), `:137` (`trapCond#5a5a5a5c …`), and `tests/Core/Wire/TLCodecTest.php:168` (`inputClientProxyForTest … = InputClientProxy`) — `TLRegistry::register()` called with **no reset anywhere**, and the class has **no reset seam to call**. | `TLRegistry::$ids`, `$names`, `$signatures`, `$parsed` — four `protected static` arrays (`src/Core/MTProto/TL/TLRegistry.php:35-46`). `register()` writes all four at :512–515. | **YES — set-up-only.** | **Reproduced: `test_only` and `trapCond` present in the global registry** for the rest of the process. *Measured blast radius today: nil* — I checked, and all three land in previously-empty slots (see §3). But `register()` has **no collision guard**: it overwrites four statics silently. A future test registering a *real* constructor name corrupts the wire registry for every later test with no error. | Add a `TLRegistry::forget(string $name): void` seam (deletes the four statics, mirroring `UploadJob::forgetSourceRoots()`), and call it in `tearDown()` of both files. | **run** (state), **nil** (measured effect) |
| **3** | `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php:510` adds `fk_f7_control_depth2_shape`, dropped at **:520**; `:543` adds `fk_f7_depth1_shape_now_accepted`, dropped at **:586**. Between each ADD and its DROP sit bare `self::assertSame()` calls (:514, :549, :579). **No `try`/`finally` anywhere in either half.** | The **shipped MySQL schema** of `tf_dialogs_colours` and `tf_dialogs_colours_filter`, on a real MySQL 8.4 database that outlives the phpunit process (`MySqlTestCase.php:84` `private static ?Connection $processMigrated`). | **YES — set-up-only.** | A failed assertion leaves a foreign key installed on the shared database. Bounded-but-real: the harness's `resetMysqlData()` → `dropForeignKeysTheDialDidNotInstall()` (`tests/Concerns/RunsMysqlMigrations.php:463`) drops *extra* FKs at the **next test's `setUp()`**, and `prepareMysqlSchemaForTest()` (:644) rebuilds on a digest mismatch. So it self-heals **for FKs only** — the harness docblock at :438-441 states outright it does *not* undo a created TABLE or a changed COLUMN, and the fingerprint would not catch it either. | `try { … } finally { $db->statement('ALTER TABLE … DROP FOREIGN KEY …'); }` around each half — the pattern the **same file already uses** for `SET SESSION foreign_key_checks` at :746-751, and that `EveryClassifiedEndpointIngestsOnMysqlTest.php` uses for every CREATE/DROP and for `SET SESSION sql_mode` (:1230-1240). | **area** (MySQL track + the on-disk DB, across runs) |
| **4** | `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php:250` — `UploadJob::allowSourceRoot(realpath(sys_get_temp_dir()))`. Its `setUp()` (:97) and `tearDown()` (:130) purge AMQP queues but **never call `forgetSourceRoots()`**. | `UploadJob::$roots` — a process-global source-root **allow-list** (`src/Teleframe/Store/Queue/UploadJob.php:45`), a security boundary for `tstore.upload`. | **YES — set-up-only.** | **Measured blast radius: nil.** `sourceRoots()` (:74) returns `[realpath(sys_get_temp_dir())]` when the list is empty, so registering `sys_get_temp_dir()` explicitly grants nothing new. `tests/Store/Queue/UploadJobTest.php:26,35` resets in both setUp and tearDown, so it is immune — but only because it defends itself. | `UploadJob::forgetSourceRoots();` in both `setUp()` and `tearDown()` of `AmqpUploadQueueDurabilityTest`. | **class** (state), **nil** (effect) |
| **5** | `tests/Identity/Channels/TelegramChannelTest.php:189` and `:226` — `putenv('TELEGRAM_BOT_TOKEN')` (the PHP *unset* form: no `=`). No `tearDown` in the file. | The process environment. | **YES — set-up-only.** | If the operator's shell exported `TELEGRAM_BOT_TOKEN`, this test removes it **permanently** for the rest of the process and never restores it. Direction is safe (clears a credential), which is why severity is low — but the asymmetry is the smell. | Snapshot with `getenv()` and restore in `tearDown()`, as `tests/Live/LiveGateContractTest.php:82-96` does for 20 env sites. | **run** (env only) |
| **6** | `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:235` and `:280` — `ALTER TABLE … ALTER COLUMN "id" TYPE varchar(255)`, never restored to `bigint`. | Real Postgres column type, in a **per-test disposable schema** (`$this->schema = 'tf_retype_'.substr(sha1(self::class.microtime(true)),0,12)`, created in `setUp()` :107, `DROP SCHEMA … CASCADE` in `tearDown()` :137). | Set-up-only, but **scoped** — the schema dies with the test. | Contained: nothing later can see it. Downgraded from a leak to a non-finding. **One residual:** if `setUp()` throws *after* `CREATE SCHEMA` (e.g. `migrateDial()` failing), PHPUnit does not call `tearDown()`, and an orphan schema with a `microtime`-derived random name accumulates in the test database forever. Database bloat, not test interference. | `setUpAfterClass`/`tearDownAfterClass` schema sweep, or derive the schema name deterministically from the class so a stale run is reusable and droppable (the pattern `RunsPostgresMigrations::pgSchemaName()` already uses). | **none** (test interference), **low** (hygiene) |

### The amplifier — not a leak, but the reason a future leak here would be a whole-area leak

`tests/Ingest/Concerns/RunsMigrations.php` — the trait behind `IngestTestCase`, which
`tests/Handler/TeleframeFacadeTest.php` and the bulk of `tests/Ingest` extend — uses
`Illuminate\Foundation\Testing\DatabaseTruncation`: **migrate once per process, TRUNCATE between
tests, enclose nothing in a transaction** (its own docblock, :19-30, explains why a transaction
is wrong here: `UpdateStored` is `ShouldDispatchAfterCommit`, and that attempt broke 126 of 557
tests). The migrated `:memory:` PDO is cached in `private static ?array $migratedIngestDatabase`
(:56) and shared by every class using the trait.

**Therefore: any DDL executed inside a `tests/Ingest` test is un-undoable for the entire process.**
Truncation wipes rows, not schema. Today no `tests/Ingest` test mutates a shipped table —
`tests/Ingest/UpdateStoredDefersListenersUntilCommitTest.php:59` creates its own
`update_stored_probe`, but on its **own** `:memory:` connection from its own `setUp()`, not the
shared one — so this is a **loaded gun with the safety still on**, not a live leak. It is the
highest-leverage thing to guard, because it is the one place where the next schema leak becomes a
557-test leak rather than a class leak.

---

## 2. Inspected vs. real leaks — the honest count

This number is **not** exhaustive, and the gap is named rather than hidden.

| Bucket | Count | What it means |
|---|---|---|
| **State-holding sites inspected** | **191** | 35 static properties / `static $` declarations in `src/` (18 files); 18 singleton-accessor call sites in `src/` (5 distinct mechanisms); 62 static properties in `tests/` (48 files); 13 **runtime** DDL mutation sites in `tests/`; 58 env-mutation sites in `tests/` (15 files); 5 harness traits that own global state. |
| **Confirmed leaks — reproduced with a control** | **2** | #1 `TeleframeFacadeTest` (4 handlers), #2 `TLRegistryTest`/`TLCodecTest` (`test_only`, `trapCond`). Both shown by differential run: probe **alone** passes, probe **after** the file fails. Commands in §4. |
| **Confirmed leak — read-verified, effect measured as nil** | **1** | #4 `AmqpUploadQueueDurabilityTest` (`UploadJob::$roots`). |
| **Suspected leak — shape confirmed by reading, blast radius NOT demonstrated** | **1** | #3 `TfDialogFiltersFamilyFkOnMysqlTest` (two FKs). Needs a live MySQL 8.4; not run here. |
| **Set-up-only but scoped — inspected and cleared** | **~24** | §3. Includes the already-fixed `HorizontalEntityRelationsTest` and several that *looked* identical to the confirmed instance. |
| **Could not classify** | **4** | §5, named individually. |

**191 inspected, 2 reproduced leaks + 1 read-verified + 1 suspected.** Roughly **2% of inspected
sites are real leaks**, which is itself the finding: this codebase is *unusually* disciplined about
test-harness state. Eight of the nine `tests/App` and `tests/Handler` files that touch a shared
singleton reset it in **both** `setUp()` and `tearDown()`, and three files carry docblocks naming
this exact leak class before writing the fix (`tests/Laravel/BackupQueueDriverTest.php:53-57`,
`tests/Laravel/Http/Dashboard/TestCase.php:15`, `tests/Core/Wire/TLRegistryTest.php:151-154`).

---

## 3. The negative results — candidates that looked like the leak and are not

These are the ones a grep-shaped sweep would have reported as violations. Each was **read** and
cleared. They are listed because "inspected and cleared" is evidence, and because three of them
are the *identical shape* as the confirmed instance.

| Site | Why it looked like a leak | Why it is not |
|---|---|---|
| `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:235,280` | `ALTER TABLE … TYPE varchar(255)` on a **shipped** column, never restored — textually identical to the confirmed instance. | Per-test disposable schema, `CREATE SCHEMA` in `setUp()` (:107), `DROP SCHEMA … CASCADE` in `tearDown()` (:137). Dies with the test. |
| `tests/Schema/AccountIsolationTest.php:55,62` · `AccountScopeFailOpenProofTest.php:78` · `tests/Schema/PeerResolutionTest.php:90,97,104,111` | `Schema::create(...)` in `setUp()`, never dropped. | Each has a `tearDown()` with `Schema::dropIfExists(...)` — and each runs on `sqlite :memory:`, which dies with the connection anyway. |
| `tests/Console/IngestGateCommandClueAccountingTest.php:289-292` | Drops and recreates the **shipped** `tf_message_search` at its pre-`token` shape, never restored. The most alarming string in the sweep. | `sqlite :memory:` with a fresh Testbench app per test method (:57-64). Contained. |
| `tests/Schema/MySqlDialPortabilityTest.php:584,592,608` | `Schema::create('tf_contaminated', …)`, `Schema::table('tf_explicit', …)`. | Inside a **heredoc string** (`contaminatedDial()`, :575) that is scanned as migration source. Never executed. **False positive.** |
| `tests/Laravel/Http/TelegramWebControllerTest.php:117` · `TelegramWebVersionOneBlockedTest.php:139` | `$_SERVER['REQUEST_URI']`. | In a **comment** explaining raw-dispatch. No `$_SERVER` write in either file. **False positive.** |
| `tests/Core/Wire/TLRegistryTest.php:158-163` | `register('initConnection api_id:int = X')` replaces a real wrapper; `register($real)` restores it at :163. | Restored — and explicitly commented as deliberate ("a leaked toy makes a later encodability probe report a wrapper as host-dialable"). The `:172` sibling looks riskier because it *throws*, but `register()` writes its four statics only at :512-515, **after** `parseStrictly()` at :510 — so a throwing register writes nothing. Verified by reading the order. |
| `tests/Store/ShippedStoreSchema.php:107-109` | `Container::setInstance($app)` + `Facade::setFacadeApplication($app)` + `Facade::clearResolvedInstances()`, **never restored**, called from ~40 test files across `tests/{Ingest,Mirror,Schema,Store,Console,Laravel}`. The largest unrestored global mutation in the repo. | **Probe run: no residue.** `Application::registerBaseBindings()` calls `static::setInstance($this)` (`vendor/laravel/framework/src/Illuminate/Foundation/Application.php:289`) and Testbench's `resolveApplicationFacades()` re-sets the facade root (`vendor/orchestra/testbench-core/src/Concerns/CreatesApplication.php:357-358`) — **both per test**. Re-established before every test body. Latent trap, not a live leak. My first probe for this one **failed its own control** (`config` is unbound in a plain PHPUnit test either way) and was discarded; the rewritten probe discriminates on `db.schema` and also showed clean. |
| `tests/Backfill/{MultiEndpointHistoryLands,CrawlToMessageIdOne}Cases.php` | Trait swaps the global container and caches the Capsule in a `static`, restored only in `tearDownAfterClass` — class granularity, not method. | `seedSurface()` (:694-700) **deletes every row from every table** on each `db()` call, and `tearDownAfterClass` restores the container. |
| `tests/MySql/MySqlTestCase.php:84` `private static ?Connection $processMigrated` | A static connection held for the whole process — the textbook singleton smell. | Deliberate, measured (the dial costs 100+ s), and **fingerprint-guarded**: `tearDown()` discards it whenever the dial fingerprint no longer matches (:98-102). The docblock states the lifetime instead of leaving it to chance. |
| `tests/Ingest/IdentityLockTest.php:26-28` | `IdentityLock::$depth` is a process-global depth map; `tearDown` releases twice. | Releases exactly match the maximum depth used (:65 acquires twice). Also worth knowing: **`IdentityLock` has zero callers in `src/`** — it is a dead seam today, which caps its severity at zero. |
| `tests/Live/LiveGateContractTest.php` | **20** `putenv()` sites including `putenv('TELEGRAM_USER_SESSION='.base64_encode('2:not-a-real-auth-key:7:0:0'))`. | Snapshots and unsets in `setUp()` (:86-87), restores in `tearDown()` (:92). |
| `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` | Four `CREATE TABLE` + `SET SESSION sql_mode` changes on a persistent DB. | Every one in a `try { } finally { DROP … }`; the sql_mode restore even **asserts the restore succeeded inside the `finally`** (:1230-1237). This file is the model. |
| `tests/Laravel/Http/Dashboard/*` + `tests/Laravel/TgViewTest.php` | ~80 `DashboardRoutes::register()` calls; `private static bool $registered` is a process-global one-shot guard. | Every caller extends `tests/Laravel/Http/Dashboard/TestCase.php`, whose `setUp()` (:50) **and** `tearDown()` (:55) both call `DashboardRoutes::reset()`. |
| `src/Teleframe/Ingest/UpdateIngestor.php:398` `$frame` | Ambient static frame identity that feeds **fact-key derivation**. | `withinFrame()` (:418-428) restores in a `finally`. |
| `src/Teleframe/Backup/BackupRunner.php:134,137` | Public static setters pinning a Redis client and a logger, process-wide. | Every caller restores: `tests/Laravel/Console/ConsoleCommandsCoverageTest.php:470` in a `finally`; the four `tests/Backup/*` files reset to `null` in `setUp()`. |
| `src/Schema/Eloquent/AccountContext.php` | Container singleton holding `current` + a nesting `stack`. | `for()` restores in a `finally` (:52); both of its test classes call `AccountContext::reset()` in `setUp()` **and** `tearDown()`. |
| `src/Teleframe/Store/Queue/AmqpExtension.php:57` `$declared` | A static that **fakes whether ext-amqp is installed** — a test double as production state. | `tests/Laravel/BackupQueueDriverTest.php:57-69` resets in `setUp()` **and** `tearDown()`, with a docblock naming the exact hazard: *"one test's `declare()` would silently disable the refusal for every test that runs after it in the same process."* |
| `tests/Bus/{ProducerPublishesOnlyAfterRowCommits,PublishFailureLeavesTheCommittedRowIntact}Test.php` | Real **file-backed** sqlite — survives the connection. | Path keyed by `getmypid()`, `@unlink` in **both** `setUp()` (:116) and `tearDown()` (:135). |
| `tests/Credentials/RepositoryGuardTest.php:45` · `tests/Schema/FidelityAuditIsCurrentTest.php:172` | `private static array $runs` accumulating, never cleared. | Keyed memoisation of a deterministic subprocess invocation. Pure cache; identical input, identical output. |
| `tests/App/AppHotReloadReseatTest.php:58` · `AppReachabilityInDaemonProcessTest.php:35` | `public static array $fired` accumulating across tests. | Cleared in `setUp()` (:68, :86). |
| `src/Teleframe/Handler/HandlerRegistry.php` + `src/Core/MTProto/TL/TLRegistry.php` + `src/Laravel/.../DashboardRoutes.php` + `src/Teleframe/Store/Queue/UploadJob.php` | Process-global mutable state in the SUT. | All four expose an explicit test seam: `reset()`, `UploadJob::forgetSourceRoots()`. `TLRegistry` is the **exception** — see #2. |

---

## 4. Minimal reproduction — the top 3

Each probe is a **read-only** file written outside the repository, run as the *second* argument
so PHPUnit executes it after the named test file. The control run is what makes each a
demonstration rather than an assertion.

### #1 — `tests/Handler/TeleframeFacadeTest.php` (highest-rated)

Probe: read `HandlerRegistry::instance()->count()` — the same read
`tests/App/AppReachabilityUnconfiguredBootTest.php:49` makes when it asserts the count is `0`.

```bash
mkdir -p /tmp/tfprobe
cat > /tmp/tfprobe/LeakProbeTest.php <<'PHP'
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Tests\LeakProbe;
use MeRezaRezaei\Teleframe\Handler\HandlerRegistry;
use PHPUnit\Framework\TestCase;
final class LeakProbeTest extends TestCase
{
    public function test_the_shared_handler_table_is_empty(): void
    {
        $count = HandlerRegistry::instance()->count();
        fwrite(STDERR, "\n>>> LEAKPROBE: {$count} handler(s)\n");
        self::assertSame(0, $count, 'a prior test file leaked into the process-global table');
    }
}
PHP

# control — alone: 0 handlers, OK
timeout -k 5 200 vendor/bin/phpunit /tmp/tfprobe/LeakProbeTest.php --no-coverage

# demonstration — after TeleframeFacadeTest: 4 handlers, FAILS
timeout -k 5 400 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php /tmp/tfprobe/LeakProbeTest.php --no-coverage
```

**Measured, this run:**

```
control:      >>> LEAKPROBE: 0 handler(s)          OK (1 test, 1 assertion)
after leak:   >>> LEAKPROBE: 4 handler(s)          FAILURES! (6 tests, 11 assertions)
              Failed asserting that 4 is identical to 0.
```

4 = 1 (`onMessage` at :78) + 2 (`on` + `onMessage` at :89-96) + 1 (`onMessage` at :104), which is
exactly what reading the four test bodies predicts.

### #2 — `tests/Core/Wire/TLRegistryTest.php` + `TLCodecTest.php`

Probe: `TLRegistry::id()` must throw for the test-authored constructor names.

```bash
cat > /tmp/tfprobe/TlRegistryProbeTest.php <<'PHP'
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Tests\LeakProbe;
use MeRezaRezaei\Teleframe\Core\MTProto\TL\TLRegistry;
use PHPUnit\Framework\TestCase;
final class TlRegistryProbeTest extends TestCase
{
    public function test_no_test_authored_constructor_is_registered(): void
    {
        $leaked = [];
        foreach (['test_only', 'trapCond'] as $n) {
            try { TLRegistry::id($n); $leaked[] = $n; } catch (\InvalidArgumentException) {}
        }
        self::assertSame([], $leaked, 'a prior test file mutated the global TL registry');
    }
}
PHP

timeout -k 5 120 vendor/bin/phpunit /tmp/tfprobe/TlRegistryProbeTest.php --no-coverage   # control: OK
timeout -k 5 200 vendor/bin/phpunit tests/Core/Wire/TLRegistryTest.php /tmp/tfprobe/TlRegistryProbeTest.php --no-coverage
```

**Measured, this run:** control `leaked=` → OK. After: `['test_only', 'trapCond']` → FAILS.

The **effect** of this leak is nil today, and that was measured rather than assumed:

```
BEFORE: id(test_only) = UNREGISTERED     AFTER: id(test_only)  = 0x1CB5C415
BEFORE: id(trapCond)  = UNREGISTERED     AFTER: id(trapCond)   = 0x5A5A5A5C
       nameOf(0x1CB5C415) = NULL                nameOf(0x1CB5C415) = 'test_only'
```

All three register into previously-empty slots; nothing is clobbered. Note `nameOf(0x1CB5C415)` is
`NULL` even before the mutation — `TLRegistry::VECTOR` is a constant and `vector` is not a
registered constructor name, so there is no vector entry to overwrite. The hazard is prospective:
`register()` has no collision check, so the first test to register a *real* name corrupts the
registry for the whole process with no error raised.

### #3 — `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php` (needs a live MySQL; NOT run here)

The probe is a raw SQL check that the two probe constraints are absent, run in the same process
as the test class:

```bash
# requires TELEFRAME_MYSQL=1 and TELEFRAME_MYSQL_* pointing at mysql:8.4
mysql -h "$TELEFRAME_MYSQL_HOST" -u "$TELEFRAME_MYSQL_USERNAME" -p"$TELEFRAME_MYSQL_PASSWORD" \
  "$TELEFRAME_MYSQL_DATABASE" -e \
  "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_NAME IN ('fk_f7_control_depth2_shape','fk_f7_depth1_shape_now_accepted');"

# to force the leak: break an assertion between the ADD and the DROP, then re-run
timeout -k 5 600 vendor/bin/phpunit tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php --no-coverage
```

After a **green** run the query returns nothing, because `resetMysqlData()` cleaned up. After a
run in which the assertion at `:514` or `:549` or `:579` fails, the constraint is still there.
**This is the exact shape of the confirmed `HorizontalEntityRelationsTest` instance — same
file-level fix, `try`/`finally` — and it was not applied here.** I did not execute it: the MySQL
lane is opt-in and gated behind a live `mysql:8.4`, and the standing rule for this repo is that
the full/heavy tracks belong to CI.

---

## 5. Could not classify — 4, named

1. **Whether any of the ~40 `capsuleFor()` callers reads the global container after its own call,
   inside the same test method.** `capsuleFor()` installs a bare container holding only `db` and
   `db.schema`; a `config()` / `app()` / `Cache::` / `Event::` call in that window would resolve
   against it. Testbench repairs the state between tests, so this is a **within-method** hazard
   only. I read the probe's premise and the restore path, and read ~6 of the 40 call sites' bodies;
   I did not audit all 40. Several files' docblocks already warn about exactly this
   (`tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`, `tests/Console/MirrorResultSyncPlacesRowTest.php`).
2. **The MySQL track beyond the FK-add sites.** `tests/MySql/` is ~41 test methods against a real,
   process-persistent, cross-process database. I read every `ALTER`/`CREATE`/`DROP`/`SET SESSION`
   site and classified those; I did not verify the *row* fixtures each leaves behind, which
   `resetMysqlData()`'s blanket `DELETE FROM` does handle. Requires `TELEFRAME_MYSQL=1`.
3. **The Postgres track beyond `SavedStarGiftsKeyRetypeOnPgTest`.** The other four files
   (`DeferredFkTest`, `FullMirrorPgTest`, `StoreTfTablesPgTest`, `PgTestCase`) share a **per-class**
   disposable schema — so any DDL in any of them leaks to the rest of that class. Requires
   `TELEFRAME_PG=1`.
4. **`tests/Live/` and `tests/Credentials/` subprocess side effects.** Their `static $runs` memos
   are keyed and pure as far as I read, but I did not verify that the spawned processes have no
   external effect (temp files, git operations, network).

---

## 6. What I would fix, in order

1. `tests/Handler/TeleframeFacadeTest.php` — add `HandlerRegistry::reset();` to `setUp()` and a
   `tearDown()` that does the same. Two lines; the pattern is already in 12 sibling files. **The
   only reproduced leak with a non-zero blast radius.**
2. `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php` — wrap each ADD/DROP half in
   `try`/`finally`, as the same file already does for `SET SESSION foreign_key_checks`.
3. `src/Core/MTProto/TL/TLRegistry.php` — add a `forget(string $name): void` seam so the three
   registrations have somewhere to be undone, and consider making `register()` refuse to overwrite
   an existing constructor without an explicit `replace()` flag.
4. `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` — `UploadJob::forgetSourceRoots();` in
   setUp and tearDown. Nil effect today; removes a trap next to a security boundary.
5. **Guard the amplifier.** `tests/Ingest/Concerns/RunsMigrations.php` truncates but never undoes
   DDL, so the next schema mutation under `tests/Ingest` becomes a 557-test leak. A one-line
   `tearDown()` guard that drops any non-dial table created during a test would close it.

---

## 7. Method, and the limit of this lane

Static analysis by reading code — no suite was run, and no file in the repository was modified.
Six targeted runs were used, each a single test file or a single probe, all under `timeout -k 5`,
none heavier than 7 s: the three repro/control pairs in §4, one `HandlerRegistryTest.php`
harness check, and one discarded probe whose control failed.

The limit, stated plainly: **this lane finds leaks by shape, not by consequence.** Two findings
are reproduced with controls; the rest are read-verified and, where the effect was checkable
without a heavy track, measured (`TLRegistry` — empty slots, nothing clobbered; `UploadJob` —
nil, because the registered root is already the default). The three findings rated highest for
*potential* damage (#3 and the `tests/Ingest` amplifier) are exactly the ones that need a live
MySQL 8.4 or Postgres 17 to close, and CI owns those. A finding here marked "nil effect" is
"no effect I could measure without a live server", not "no effect".
