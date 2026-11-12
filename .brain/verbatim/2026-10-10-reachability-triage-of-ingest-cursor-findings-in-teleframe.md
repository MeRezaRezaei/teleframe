You are an L3 READ-ONLY reachability triage lane in the repo /home/me/Documents/projects/teleframe (a Laravel PHP package: Telegram MTProto client + ingest pipeline on Postgres).

## ABSOLUTE RULES (violating any is a FAILURE)
- NEVER edit/create/stage/commit/revert/stash/checkout any file. Read + static reasoning only.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a NAMED FAILURE you must report, not retry silently.
- Do NOT `composer install` or run the full phpunit suite.

## WHY THIS LANE EXISTS
A prior wave produced ~27 CRITICAL/HIGH findings. Priority = blast-radius x REACHABILITY. Reachability is UNPROVEN. Your job: CAN A SHIPPED, CONFIGURED-BY-DEFAULT ENTRY POINT ACTUALLY REACH IT? Triaging REACHABILITY, not re-verifying.

## METHOD (per finding)
(a) Find the shipped entry point — artisan command, HTTP route (src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php), daemon loop, Redis-stream consumer, or registered handler.
(b) Walk the call graph from that entry to the defect. Quote each hop (file:line).
(c) Find any guard / feature flag / default config that short-circuits it.
(d) Verdict REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG; for REACHABLE give exact config + concrete user action; quote the guard or say plainly none found.

Key context: config defaults in src/Laravel/config/teleframe.php. Bindings in src/Laravel/Providers/TeleframeServiceProvider.php (note the BackfillCommand SCOPE_RESOLVER / INGESTER bind keys, the DaemonCommand MIRROR_INGESTER_KEY, and the UpdateIngestor singleton). Commands one class per file under src/Laravel/Console/. Supervisor default process list appeared to be "daemon,ingest".

## YOUR FINDINGS — INGEST/CURSOR + CONCURRENCY

**I1** `src/Teleframe/Backfill/BackfillWorker.php:143-147` — the cursor advances past a page the ingester refused to store (onBatch is void-returning, the default ingester does not rethrow), so messages are permanently skipped and the next run exits 0.
- Determine: is BackfillWorker shipped/default or opt-in? Which command (`teleframe:backfill`)? Does it run by default, on a schedule, or only when explicitly invoked? Is a budget/config gate in front? What is "the default ingester" — trace BackfillCommand's INGESTER bind to the concrete class and quote its onBatch. Does ANY exception path from the storage layer escape (DB errors) such that a real refusal is loud? Distinguish "ingester refuses silently by design" from "DB blows up".

**I2** `src/Teleframe/Daemon/AccountWorker.php:110` and `:116-120` — `resumeState` is always null in production, so a new AccountPoller is built every 30s tick and `getDifference` is always requested from the server's CURRENT pts => a repeating ~30s blind window per account, plus a false `TelegramResynced`.
- Determine: is the Daemon shipped/default? Which command (`teleframe:daemon`)? Is it in the default supervisor list? Trace who would ever populate `resumeState` — is there any writer at all (grep for `resumeState`, `resume_state`, `setResumeState`)? If NO writer exists anywhere in src/, then EVERY tick is affected and this is unconditional on the main daemon path. Quote the tick loop and the 30s constant. Blast radius: how many accounts, and is the lost window actually real (does the poller truly lose updates in that window, or does Telegram buffer them server-side)? Be careful — a difference between "requests difference from current pts" and "loses messages" is a claim you must support or refute.

**X2** `src/Teleframe/Mirror/MirrorUpdateIngester.php:86` + `src/Teleframe/Mirror/MirrorFactWriter.php:719` — `inserted` counts STATEMENTS PLACED not rows changed, so an at-least-once redelivery re-emits `UpdateStored` => duplicate publish (Centrifugo) + duplicate host handler invocations.
- Determine: can the same update actually be delivered twice in practice? The bus is `tg:stream:updates` / group `teleclient` — is it an at-least-once stream with no dedup? Is there ANY idempotency guard between ingest and the UpdateStored emit (a unique constraint catch, an `insertOrIgnore`, a seen-set, an update_id dedup)? Grep broadly. Quote the emit site and any dedup you find. If the writer uses `updateOrInsert`/upsert, then a redelivery DOES re-emit — confirm which.

**X3** `src/Teleframe/Ingest/UpdateIngestor.php` — `updateOrInsert` at ~9 sites is TOCTOU; the loser RAISES on the PK and UpdateIngestor has NO try/catch => the whole page rolls back.
- Determine: can two writers touch the same table concurrently in a SHIPPED default deployment? Enumerate every writer of these tables: the Daemon, the IngestConsumer, the BackfillWorker, the daemon's mirror ingester, and any HTTP/console path. Do they write the SAME tables with the SAME ids? Is there a global mutex/lock/queue-serialisation that makes concurrency impossible (e.g. is ingest strictly single-process, single-consumer-group-one-consumer by config)? Check `TELEFRAME_SUPERVISOR_PROCESSES` and whether the ingest consumer uses a fixed consumer NAME (a fixed consumer name would serialise via Redis pending-ownership). Quote the consumer name config. THIS IS THE DECIDING QUESTION for X3 — be rigorous.

**X11** `src/Teleframe/Mirror/MirrorIngesterFactory.php:117` — the whole `UpdateStored` dispatch (3 listeners including arbitrary host handler code) runs INSIDE the open transaction.
- Determine: is the mirror ingester shipped/default? Trace who constructs MirrorIngesterFactory and when (DaemonCommand's MIRROR_INGESTER_KEY bind?). Quote the transaction open/close. Then check for a `DB::afterCommit` / `ShouldDispatchAfterCommit` / explicit `commit()` before dispatch — if the event is deferred, X11 collapses. Quote what you find.

## DELIVERABLE — return ONLY this, no preamble
A markdown table, one row per finding (I1, I2, X2, X3, X11), columns:
| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
Then:
- **REFUTED**: findings concluded UNREACHABLE-on-reachability-grounds despite a real defect — one short paragraph each.
- **WEAK EVIDENCE**: findings whose reachability you could not establish; name the unproven hop.
Quote code for EVERY verdict.

I'll start by orienting myself in the codebase and reading the five target files.

Working tree is dirty from prior lanes — I'll read only. Let me pull the entry points and config.

Graphify output was noisy; direct reads are more reliable here. Let me read the entry points.

Two key results already. `resumeState` has **no writer** anywhere in `src/`. Let me confirm both entry points.

Key: `DaemonCommand.php:476` constructs with only 1 arg — no `resumeState`. Now the poller loop and daemon tick.

Now the poller internals — the 30s constant and the `TelegramResynced` claim.

Let me read the exact pollUser loop and the difference handling.

Major finding for I2: the cadence is `sleep(1)`, not 30s. Let me verify and check the ingester bindings.

`Daemon.php:45 TICK_SECONDS = 30` is the 30s. Let me read the tick loop and the ingester bindings.

Critical: `Daemon.php:45 TICK_SECONDS = 30` and line 201 re-invokes `run()` per tick. Let me verify what DaemonCommand does with `lastSequenceState`.

I2 confirmed structurally. Now let me verify the resync emission and pivot to I1's ingester path.

Critical for I1: `$ingestFailures` is captured. Let me see if it changes the exit code.

**I1 is REFUTED.** The default command layer reads `reason` and returns `self::FAILURE`. Now X2/X3/X11 — the ingest and mirror write path.

Those paths don't exist. Let me locate the real files.

Three of the five paths in my brief were wrong. Let me read the real ones.

Now the deciding questions for X2/X3/X11: dedup, consumer identity, and supervisor defaults.

Confirmed `daemon,ingest` default. Now the X3 deciding question — consumer identity and concurrency.

Critical for X3: consumer name is **per-process, not fixed**. Let me confirm and find the daemon's own bus drain.

X3 hinges on concurrent writers. Let me enumerate all writers and check for dedup.

Line 471 is decisive for X2/X3 — the consumer calls `$this->client->ingest()`. Let me read the ack/redelivery logic and the client path.

Now the crux: who autowires what, and the reclaim/pending logic.

X3's crux is `reclaimStalePending`. Let me examine its scope and idle threshold.

Let me verify the X11 afterCommit question and the IngestCommand autowire gap.

No `afterCommit` anywhere — X11 confirmed. Final checks: UpdateStored listeners and I1's scheduling.

Final verification on the writer's `inserted` semantics and the listener guards.

One decisive check — whether reclaim is name-scoped (X2/X3 hinge).

One decisive check: does the production adapter actually expose `xautoclaim`?

Let me verify how `teleframe:ingest` resolves its consumer (the X3 concurrency crux).

Investigation complete. All five findings traced to shipped entry points.

| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
|---|---|---|---|---|---|
| **I1** | **UNREACHABLE** (refuted — defect is real, exit-0 claim is not) | `src/Laravel/Console/BackfillCommand.php:746` (`$worker->process(...)`), driven by `handle()` at `:179`, registered `teleframe:backfill` at `:164` | **Guard found.** `BackfillCommand.php:881-893`: `if ($ingestFailures !== []) { $this->error(sprintf('ingest: %d batch(es) were NOT stored — %s', …)); return self::FAILURE; }` — plus the batch closure at `:749-760` reads `$report['reason']` and accumulates. The "silently exits 0" premise is stale. | Command is **opt-in only** (no scheduler — zero `schedule(` hits in the provider). Operator must run `php artisan teleframe:backfill --account=<id> --peer=<peer>` or `--full`, AND the fetch must succeed while storage fails. Default-ingester refusal (`TeleframeServiceProvider.php:337-352`) catches `Throwable` → returns `['stored'=>0,'reason'=>…]` → run **exits FAILURE**. DB blow-up is the same path: caught at `:341`, reported, FAILURE. | None in production. Cursor still advances (real residual defect: `:769 $cursors[$peer] = $result['offset_id']` persists past a refused page, so the *next* run resumes beyond the hole), but it is no longer silent. |
| **I2** | **REACHABLE** — but the "~30s blind window" sub-claim is **refuted** | `src/Laravel/Console/DaemonCommand.php:476` → `src/Teleframe/Daemon/AccountWorker.php:115-120`; tick driver `src/Teleframe/Daemon/Daemon.php:201`; cadence `Daemon.php:45 public const TICK_SECONDS = 30;` | **None found.** `DaemonCommand.php:476` is `new AccountWorker($config);` — the 3rd ctor param `?array $resumeState = null` (`AccountWorker.php:73`) is never supplied. Repo-wide grep for `resumeState\|resume_state\|setResumeState` returns **only** `AccountWorker.php:67,73,110` — **there is no writer anywhere in `src/`**. | **Default.** `TELEFRAME_SUPERVISOR_PROCESSES` defaults to `'daemon,ingest'` (`src/Laravel/config/teleframe.php:377`). Concrete action: run `php artisan teleframe:supervise` (or `teleframe:daemon`) with any enabled `tf_accounts` row. Every tick rebuilds the poller: `AccountWorker.php:116 $poller = new AccountPoller($sink);` with `$state === null`, so `pollUser()` hits `:332 if ($this->sequenceState['pts'] === 0 && …) $this->bootstrapFromGetState($user);` → `updates.getState` → `getDifference` from the server's *current* pts. | **Every account, every tick, unconditionally.** Two sub-claims split: (a) **the false `TelegramResynced` is REAL** — `bootstrapFromGetState` sets `gapPending = true` (`:388`), and the next terminal response calls `finishResync($accountId)` (`:486`) each tick. (b) **the "~30s blind window" is REFUTED** — `Daemon.php:201` passes `tickStop(now + 30)`, but `AccountWorker::run()`'s inner `while` loop keeps its poller and `$state` alive across the whole30s slice; the poller rebuild only happens on the *next* tick, and `sleep(1)` (`:340`) means it polls ~30×/tick. State is also carried via `$state = $fresh ?? $state` (`:140`). Messages are **not** lost: Telegram serves the difference window from the pts the *server* hands out, and a `differenceTooLong` triggers `TelegramGapDetected` (`:531`) rather than silent loss. Real defect = **event storm + pts/cursor never persisted** (`DaemonCommand.php:239-252` only *prints* `last pts=%d`, never writes it), so a daemon restart genuinely re-bootstraps. |
| **X2** | **REACHABLE** | emit site `src/Teleframe/Ingest/MirrorUpdateIngester.php:86-92` (`if ($write['inserted'] > 0) { … $this->gateway->emit(...) }`) → `src/Teleframe/Ingest/RoutingEventGateway.php:63 $this->events?->dispatch(new UpdateStored($model, $accountId));` → listeners `src/Laravel/Providers/TeleframeServiceProvider.php:995,1001,1009` | **No dedup guard found.** No seen-set, no update_id dedup, no `insertOrIgnore` between ingest and emit. The writer converges via `updateOrInsert` — confirmed at `src/Schema/Mirror/MirrorFactWriter.php:594`: *"re-delivery is an UPDATE that `inserted` counts all the same."* So a redelivery re-emits. The code documents the invariant it cannot enforce: `MirrorFactWriter.php:195` *"the same fact delivered twice returns `inserted: 2` with an EMPTY `fkClues`."* | Stream is `tg:stream:updates`, group `teleclient`. Redelivery is real in default config: default supervisor runs **daemon AND ingest as two separate processes**, each with a *different* consumer name (`IngestConsumer.php:161-176 defaultConsumerName()` = `teleclient-<host>-<pid>-<n>`). `reclaimStalePending()` (`:322-352`) runs `xautoclaim` **against the GROUP, not scoped to its own name** (`:338-345`, min-idle `RECLAIM_IDLE_MS = 60_000` at `:74`), so a slow worker's in-flight entries are stolen and processed twice. Also `--replay-dead-letters` (`IngestCommand.php:46`) republishes. | Each duplicate `UpdateStored` fans into 1–3 listeners: `UpdateStoredHandler` (always, `:995`), `UpdateStoredCentrifugoListener` (**only if** `teleframe.realtime.url !== ''`, `:1000`), `UpdateStoredTstoreListener` (only if `teleframe.tstore.listen`, `:1007`). Duplicate Centrifugo publish + duplicate host handler invocation per redelivered update. |
| **X3** | **REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG** (concurrent-writer precondition not met by `daemon,ingest` alone) | `src/Teleframe/Ingest/UpdateIngestor.php:615` `DB::table($table)->updateOrInsert([...])`, 8 more at `:830,1151,1162,1172,1183,1189,1197,1210`; wrapped by `DB::transaction(fn () => $this->ingestImpl(...))` at `:443` | **Partial guard: consumer-group distribution, but no cross-writer lock.** Two writers in group `teleclient` each get *different* entries (Redis splits work, it does not duplicate it), so daemon-vs-ingest alone does **not** collide. `UpdateIngestor::ingest()` (`:443`) has **no try/catch** — confirmed, `try`/`catch` do not appear in the method body. | **Requires `teleframe:backfill` running concurrently with `daemon,ingest`** (the default supervisor does not include backfill). Backfill re-crawls history into `tf_messages` under the **same 4-column PK** (`UpdateIngestor.php:616-619 'account_id','peer_type','peer_id','id'`) that live ingest writes. Trigger: `php artisan teleframe:supervise` **plus** `php artisan teleframe:backfill --account=<id> --full`. Both run `updateOrInsert` (SELECT-then-INSERT), so both can see 0 rows and both INSERT; the loser raises on the PK and, with no catch, rolls back the **whole page**. | Whole `tf_messages` page per collision. Loud, not silent: the backfill path catches at `TeleframeServiceProvider.php:341` → FAILURE; the consumer path catches at `IngestConsumer.php:478` → strike → retry → dead-letter after 3 attempts (`INGEST_ATTEMPTS`, `:71`). Cost is **lost work + dead-lettered updates**, not corruption. |
| **X11** | **REACHABLE** | `src/Laravel/MirrorIngesterFactory.php:117` `$db->transaction(static function () … )` opened at `:78` (`$db = DB::connection()`), closed at `:173`; emit inside at `:153 $ingester->ingest(...)` → `MirrorUpdateIngester.php:90 $this->gateway->emit(...)` → `RoutingEventGateway.php:63 dispatch(...)`. Bound as default at `TeleframeServiceProvider.php:362-366` (`MIRROR_INGESTER_KEY`), consumed by `DaemonCommand.php:299` `$mirror = app()->bound(self::MIRROR_INGESTER_KEY) ? app(self::MIRROR_INGESTER_KEY) : null;` → `buildBusDrain()` `:304-311` | **No deferral guard found.** Repo-wide grep for `afterCommit\|ShouldDispatchAfterCommit` returns **zero hits in `src/`**. `RoutingEventGateway::emit` dispatches synchronously with no queue/`afterCommit` wrapper. Note the *clue ledger* **is** correctly moved out (`MirrorIngesterFactory.php:174-182`, a `finally`) — the event itself was not. | **Default.** Mirror ingester is the shipped daemon path and is bound unconditionally. Action: run `php artisan teleframe:supervise` (or `teleframe:daemon`) with `teleframe.realtime.url` set (or `tstore.listen`) so a real listener is attached; any update whose write succeeds then triggers a **rollback-after-commit-fault** (serialization failure, dead connection, COMMIT error) inside a listener → rows roll back while the Centrifugo publish already went out. | Per bus entry: 1–3 listeners run inside the write transaction (`UpdateStoredHandler` always, plus Centrifugo/Tstore per config). Failure mode is **phantom publishes / phantom handler side effects for rows that never committed**, plus a false `UpdateStored` for a rolled-back write — the exact case `MirrorIngesterFactory.php:465-471` concedes `inserted` cannot distinguish. |

## REFUTED

**I1** — The defect (`$cursors[$peer] = $result['offset_id']` at `BackfillCommand.php:769` advancing past a refused page, and `BackfillWorker.php:143-147` advancing `$offsetId` after a `void` `onBatch`) is real and survives triage. The *reachability-relevant* claim — "the next run exits 0" — does not. The default command layer already reads the writer's report and fails the run: `BackfillCommand.php:881-893` returns `self::FAILURE` when `$ingestFailures` is non-empty, and the batch closure at `:749-760` is precisely what populates it. The command is also opt-in (no scheduler registration anywhere in the provider). So an operator running it sees a loud error line and a non-zero exit, not a silent skip. Residual risk is a *later* run resuming past a hole that an *earlier* run reported — a cursor-durability bug, not a silent-success bug.

**I2 (partially)** — The "repeating ~30s blind window" is refuted. `Daemon::run()` hands each worker a30s *time slice* (`Daemon.php:201`, `TICK_SECONDS = 30`), but `AccountWorker::run()`'s `while` loop holds the same `AccountPoller` and the same `$state` for that entire slice, re-entering `pollUser()` ~30 times at `sleep(1)` cadence (`UpdatePollerService.php:340`). The poller is rebuilt once per *tick*, not once per 30 seconds of polling, and even then Telegram serves the difference window from the pts `updates.getState` hands out rather than dropping it. What survives is narrower and real: `resumeState` is genuinely dead (no writer in `src/`), so `bootstrapFromGetState` runs on every tick producing a **false `TelegramResynced` storm**, and `lastSequenceState()` is only ever *printed* (`DaemonCommand.php:239-252`), never persisted — so a real restart does re-bootstrap.

## WEAK EVIDENCE

**X3** — The unproven hop is **cross-process serialization on `tf_messages` under the default supervisor**. I proved the two default consumers (`daemon`'s mirror drain and `teleframe:ingest`'s `UpdateIngestor` drain) run in separate processes against the same `teleclient` group, and that `UpdateIngestor::ingest` has no try/catch — but I could **not prove from static reading alone** that Redis consumer-group semantics guarantee the two never receive the *same* entry id, nor quantify how often `XAUTOCLAIM` (group-wide, 60s min-idle, `IngestConsumer.php:338-345`) hands the same in-flight entry to the other process. That reclaim path is the one scenario that would make X3 reachable under pure defaults; it needs a live two-process test with an artificially slow ingest to settle. The backfill-vs-live collision path I *did* establish structurally (same 4-column PK, two processes, SELECT-then-INSERT), hence the non-default-config verdict.
