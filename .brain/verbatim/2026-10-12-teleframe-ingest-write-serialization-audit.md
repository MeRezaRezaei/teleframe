READ-ONLY INVESTIGATION. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package, branch main). Do NOT modify, create, or delete ANY file. Do NOT run git add/commit/stash/checkout/restore. Bound every command with `timeout -k 5 <secs> <cmd>` (use 15-60s).

QUESTION: Does the write path that calls `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor::ingest()` / `::ingestBatch()` SERIALISE writes per account, or can two updates for the SAME account_id be in flight concurrently (interleaved) in different processes/connections?

Specifically find and report, with file:line citations and short verbatim quotes:

1. Every call site of `->ingest(`, `->ingestBatch(`, `->ingestResponse(` on an UpdateIngestor instance (search src/, and note tests/ separately). Who constructs the ingestor? Is it a singleton/bound in the service provider, or constructed per call?

2. For each production call site, is there any per-account mutual exclusion? Look for: Laravel queue job `ShouldBeUnique`/`ShouldBeUniqueUntilProcessing`, `WithoutOverlapping` middleware with a per-account key, `Cache::lock`, `->block(`/`sharedLock`, database row locks (`lockForUpdate`), `SELECT ... FOR UPDATE`, mutex/advisory locks, `flock`, or a per-account worker/daemon loop that processes one account at a time to completion.

3. Inspect `src/Teleframe/Daemon/`, `src/Teleframe/Backfill/`, and `src/Laravel/Console/` (the `teleframe:ingest`, `teleframe:daemon`, `teleframe:backfill` commands) — is the per-account loop single-threaded and sequential? Is there any concurrent multi-process multi-account fan-out (e.g. `Bus::batch`, `dispatch()` to a `queue` connection, `ProcessPool`, a supervisor running N workers) where two workers could handle the SAME account at once?

4. State a clear VERDICT: (a) writes for one account are strictly serialised by construction; or (b) they are NOT, and say exactly what would have to hold for a read-then-write max(seq)+1 allocation to be unsafe.

5. Report what DB drivers/backends are supported and configured (check config/teleframe.php, composer.json, phpunit.xml) — sqlite, mysql, postgres? This matters because advisory/row locking support differs.

Report ONLY findings with citations and your verdict. Be concise and factual; quote the decisive lines verbatim. Do not propose a fix.

I'll investigate this systematically.

Now let me check the console commands and DB config.

Important: `IdentityLock` has **zero production call sites**. Let me confirm and check a few last items.

I have everything needed. Here are the findings.

---

# Findings

## 1. Call sites of `ingest()` / `ingestBatch()` / `ingestResponse()` on an `UpdateIngestor`

**Construction — singleton, container-bound:**

`src/Laravel/Providers/TeleframeServiceProvider.php:120`
```php
$this->app->singleton(UpdateIngestor::class, static fn ($app): UpdateIngestor => new UpdateIngestor(
    events: $app->make(Dispatcher::class),
));
```
Also `$this->app->singleton(Teleclient::class);` (line 123) — `Teleclient` takes the ingestor via constructor promotion (`src/Teleframe/Teleclient.php:26`).

**Production call sites:**

| Site | Call | Path |
|---|---|---|
| `src/Teleframe/Teleframe.php:71` | `$this->container->get(UpdateIngestor::class)->ingest($update, $accountId)` | facade (public API) |
| `src/Teleframe/Teleframe.php:82` | `…->ingestResponse(...)` | facade |
| `src/Teleframe/Teleclient.php:42` | `$this->ingestor->ingest($update, $accountId)` | bus consumer path |
| `src/Teleframe/Teleclient.php:59` | `$this->ingestor->ingestResponse(...)` | |
| `src/Teleframe/Bus/IngestConsumer.php:525` | `$root = $this->client->ingest($entry['update'], $entry['account_id']);` | **bus drain loop** |
| `src/Teleframe/Bus/IngestConsumer.php:524` | `($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);` | mirror branch (when `MirrorIngesterFactory` is bound) |
| `src/Laravel/Providers/TeleframeServiceProvider.php:333` | `$ingestor->ingest([…messages.messages…], $accountId)` | **backfill batch writer** (`BackfillCommand::INGESTER_KEY` default binding) |
| `src/Laravel/MirrorIngesterFactory.php:153` | `$ingester->ingest($db, $accountId, $payload, …)` | `MirrorResultIngester::ingest` — a **different class**, not `UpdateIngestor` |
| `src/Laravel/MirrorIngesterFactory.php:238` | same, result route | same — different class |

Note: `src/Laravel/MirrorIngesterFactory.php:153,238` are `MirrorResultIngester::ingest()`, **not** `UpdateIngestor`. The `UpdateIngestor` is constructed fresh in `Teleclient`, but the container binding is a singleton per-process.

**`ingestBatch()` has no production call site at all** — only `tests/` (188 call-site matches across 48 test files).

## 2. Per-account mutual exclusion on the production write paths

**None. There is no per-account lock anywhere in the ingest path.** Exhaustive grep for every mechanism you listed across `src/` and `tests/`:

```
src/Laravel/Http/Controllers/Dashboard/PassportController.php:285:  $lock = Cache::lock(
src/Laravel/Http/Controllers/Dashboard/PassportController.php:289:  $result = $lock->block(self::LOCK_WAIT_SECONDS, $run);
src/Teleframe/Ingest/IdentityLock.php:51:  $connection->select('select pg_advisory_xact_lock(hashtext(?))', [$key]);
```

- **Zero** `ShouldBeUnique`, `ShouldBeUniqueUntilProcessing`, `WithoutOverlapping`, `lockForUpdate`, `sharedLock`, `GET_LOCK`, `flock`, `Bus::batch`, `pcntl_fork`, `ProcessPool`, queue `dispatch()`. No queue jobs exist at all in this package.
- The only `Cache::lock` is in `PassportController` (OAuth link flow) — unrelated to ingest.
- `IdentityLock` is the **only** cross-worker lock primitive, and it is **never called from production code** — grep across the whole repo finds it only in its own file, `bin/standalone-smoke.php:538` (`class_exists`), and `tests/Ingest/IdentityLockTest.php`. It is dead code in the shipped path.
- Even if wired, it would not serialise per account: it locks per `(account, identity)` anchor key, only on `pgsql` — `src/Teleframe/Ingest/IdentityLock.php:48`: `if ($connection->getDriverName() === 'pgsql') {`.
- The only mutual exclusion present is **transaction-scoped, not process-scoped**: `UpdateIngestor.php:443` `DB::transaction(fn (): ?Model => $this->ingestImpl(...))` and `:461` for `ingestBatch`. Each call is atomic, but concurrent callers on separate connections are not excluded from each other.

## 3. Daemon / Backfill / Console — single-threaded per process, but not per account across processes

**`Daemon`** (`src/Teleframe/Daemon/Daemon.php`) is single-threaded, round-robin, one account at a time: `Daemon.php:186` — `$account['worker']->run($this->tickStop(...))` inside a plain `foreach (array_keys($this->accounts) as $accountId)`. No event loop, no forking (`:11` — "ported … onto sync PHP — no event loop, no redis").

**`IngestCommand`** (`src/Laravel/Console/IngestCommand.php`) — plain `while (! $this->shouldStop) { $batch = $consumer->consumeOnce(); }` (line 97-98). One process, sequential batches.

**`BackfillCommand`** (`src/Laravel/Console/BackfillCommand.php:178 handle()`) — single `--account=<id>` per invocation (`$accountId = (int) $this->option('account')`, line 180), sequential `while` over `FetchQueue` (line 778). No fan-out.

**`DaemonCommand`** — in default mode it *also* drains the bus on every rotation: `DaemonCommand.php:544` `$this->drainBusOnce();` inside `$daemon->onLoop(...)`.

**Where concurrency comes from — the multi-process seams:**

1. **Two concurrent bus consumers is the designed-in default.** `ProcessCatalog::SHIPPED` (`src/Teleframe/Supervisor/ProcessCatalog.php:33-37`) supervises `'daemon' => ['teleframe:daemon']` **and** `'ingest' => ['teleframe:ingest']`, and `src/Laravel/config/teleframe.php:377` defaults `'TELEFRAME_SUPERVISOR_PROCESSES', 'daemon,ingest'`. Both processes build their **own** `IngestConsumer` (`DaemonCommand.php:304` and `:876`), each with a **distinct** per-process consumer name (`IngestConsumer::defaultConsumerName()`, `:160` → `host-pid-counter`). They read the **same** stream group `teleclient` (`StreamSchema.php:22`). Redis `XREADGROUP` distributes entries across consumers — so entry for account 7 can go to the daemon process while entry for account 7 #2 goes to the ingest process, **concurrently, in different DB connections**.
2. **`XAUTOCLAIM` steals in-flight work across consumers.** `IngestConsumer.php:74` `private const RECLAIM_IDLE_MS = 60_000;` and `:337-347` — `xautoclaim(STREAM, GROUP, $this->consumerName, self::RECLAIM_IDLE_MS, '0-0', self::BATCH)`. A worker merely *slow* on one account has its un-acked entries pulled by the other worker and **reprocessed while the first is still writing**.
3. **Docs explicitly bless multiple workers.** `docs/bus.md:146` — the daemon "drains the bus on every rotation in its default mode". `docs/scaling.md:201` — "Concurrent accounts | One process each"; `:210` — "**Fan out processes when** you are … volume-bound across accounts (add workers). Fan-out remains the multi-account answer."
4. **Backfill vs live ingest overlap.** A `teleframe:backfill --account=7` run writes `messages.messages` for account 7 through the same singleton ingestor while `teleframe:ingest`/daemon writes account 7 updates — different processes, different connections, no lock.
5. **The facade path is per-request.** `Teleframe::ingest()` resolves the container singleton; under php-fpm/phpunit-parallel each request is its own process, so two concurrent HTTP requests ingesting account 7 run concurrently.

## 4. VERDICT

**(b) Writes for one account are NOT serialised by construction.**

Two updates for the same `account_id` can be in flight concurrently, in different processes, on different DB connections. Nothing in `src/` acquires a per-account lock. Serialisation is *emergent and accidental*, not enforced:

- It holds **only** if a deployment runs exactly **one** consumer process (either `teleframe:ingest` alone, or `teleframe:daemon` alone **without** `--ingest-only`/`drainBusOnce` overlap) **and** no `teleframe:backfill` for that account runs at the same time **and** no host calls `Teleframe::ingest()` from HTTP.
- The **shipped default config violates this**: `TELEFRAME_SUPERVISOR_PROCESSES` defaults to `'daemon,ingest'` (`config/teleframe.php:377`), which starts two consumers on the same group.

For a read-then-write `max(seq)+1` allocation to be unsafe, ALL of the following must hold: (i) two writers for the same `account_id` in different processes/connections; (ii) the allocation is a non-atomic read of `max(seq)` followed by an insert of `seq+1`; (iii) no DB unique constraint covers `(account_id, seq)` to make the duplicate raise. Regarding (iii) — **this codebase does not currently do such an allocation at all.** `UpdateIngestor.php:1054` reads `seq` from the wire: `$seq = (int) ($payload['seq'] ?? 0);`. Grep for `max(seq)`, `->max(`, `MAX(seq`, `nextSeq`, `seq + 1` finds nothing in the ingest path. The `tf_updates` primary key `(account_id, seq, position)` (`src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:45`) is a backstop that would raise on a colliding allocation rather than silently duplicate — but it does not prevent the lost-update window, and `writeUpdate` uses `updateOrInsert` (`UpdateIngestor.php:830`) followed by `deleteUpdateChildren($key)` (`:834`), which is a destructive-then-rewrite pattern on the same key.

## 5. Supported / configured DB backends

| Backend | Status | Evidence |
|---|---|---|
| **sqlite** | default test track (`tests/Ingest/IngestTestCase.php:12` — "sqlite :memory: + migrated P1 truth"); supported in schema generation (`MirrorShape.php:88`, `MirrorRelationPlan.php:495`) | single-writer; **no advisory locks, no row locks** |
| **PostgreSQL** | the documented production target (`docs/index.md:7` — "tenant-scoped Ingest into Postgres"); CI runs `vendor/bin/phpunit tests/Pg` on `postgres:17` | only backend with usable `pg_advisory_xact_lock` |
| **MySQL** | supported, default-SKIP CI track, `TELEFRAME_MYSQL=1`, CI runs `tests/MySql` on `mysql:8.4` (`phpunit.xml.dist:40-46`, `tests/MySql/MySqlTestCase.php:94,146` `'driver' => 'mysql'`) | **no advisory locks** |

`composer.json` requires `laravel/framework: ^13.0` and `ext-pdo` but declares **no** `ext-pdo_pgsql` / `ext-pdo_mysql` — the driver is whatever the host app configures. `IdentityLock` self-documents the gap at `src/Teleframe/Ingest/IdentityLock.php:29-32`:

> "sqlite (single-writer) and mysql (no advisory locks) are a documented no-op: callers there rely on the anchor discriminator updates and content aggregation for eventual convergence."

**Consequence:** any cross-process serialisation mechanism relying on `pg_advisory_xact_lock` would be a **no-op on sqlite and MySQL** — 2 of the 3 supported backends.
