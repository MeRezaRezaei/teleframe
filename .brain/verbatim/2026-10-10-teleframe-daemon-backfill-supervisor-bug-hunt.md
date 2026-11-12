L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Only read. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s for reads); exit 124 is a named failure to report, not a silent retry.

YOUR SUBSYSTEM: long-running processes — `src/Teleframe/Daemon/`, `src/Teleframe/Backfill/`, `src/Teleframe/Supervisor/` (or equivalent), the `teleframe:daemon`, `teleframe:backfill`, `teleframe:supervise` console commands under `src/Laravel/Console/`, `ProcessCatalog`, and `src/Laravel/SupervisorServiceProvider.php`.

HUNT FOR REAL DEFECTS, in priority order:
1. Supervision: the supervisor claims to poll liveness every 5 seconds, restart with exponential backoff to `max_backoff_seconds`, and `max_restarts=0` meaning unlimited (`docs/scaling.md`). Find: a process that dies BEFORE the first poll and is counted wrong; a backoff calculation that overflows or never resets after a long healthy run; verify an unknown process name fails loudly with exit 1 (a supervisor that supervises nothing looks healthy).
2. Signal handling: SIGTERM/Ctrl-C killing children without orphaning them (claimed). Find any path that can leave an orphaned child holding a Telegram session.
3. Backfill correctness: `BackfillWorker` is quota-sliced — `PAGE_SIZE=100`, request budget halved via `intdiv($budget,2)` reserving >=50% headroom, `MAX_ATTEMPTS=5`, flood cap 3600s. Hunt: a retry counter that resets on success (infinite loop); a cursor that advances past a message it failed to fetch (silent history data loss); the rewind-guard keeping the MINIMUM offset (`EloquentCursorStore.php:38-42`) going backwards forever; integer overflow on `intdiv($budget,2)` when budget is 1 (floors to 0 and stalls forever).
4. Session/concurrency: the docs claim "the same auth key may be used from multiple session_ids" and "a session string is a value, not a lock". Verify no code path assumes exclusivity. Find any two processes that could write the same account's cursor row concurrently without a lock.
5. Backpressure/cancellation: any way a daemon loop spins at 100% CPU (no sleep, no backoff) when the server is unreachable or a stream is empty.
6. Resource leaks in loops: unclosed cursors/sockets/files accumulated per iteration.
7. Zero-regex violations: `preg_*()` in `src/Teleframe/**` is FORBIDDEN. Report ANY occurrence with file:line.

METHOD: for each candidate construct a concrete failure scenario with real values. Report only reachable defects. Try to REFUTE each suspicion by reading further; report as SUSPECTED with confidence + refutation attempt.

You MAY nest subagents (children are L3, depth cap 5) — split Daemon vs Backfill vs Supervisor. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by mapping the subsystem, then fan out nested lanes (L3) per area. First a quick orientation read.

Three L3 lanes running. While they work, I'll do my own cross-cutting checks (zero-regex sweep, docs claims) — disjoint from their file scopes.

Zero-regex clean in my scope (only comments referencing it). Now the claims doc and provider.

Provider + config wiring look coherent. Now collecting the three lanes.

Lane 1 still running. Re-arming the wait (must not end turn with running tasks).

All three lanes alive and progressing. Continuing to collect.

Backfill lane returned with substantial findings. Collecting the other two.

Verifying the CRITICAL claim's command side myself.

Finding #1 independently confirmed: `onBatch` is `void` and never throws; `BackfillWorker.php:147` advances the offset unconditionally. Continuing collection.

That lane is doing exactly the right thing — hitting a contradiction between structural reading and empirical run, and chasing it.

Two lanes in. Verifying the daemon lane's CRITICAL claim myself while the supervisor lane finishes.

Independently confirmed: single production construction site (`DaemonCommand.php:476`) passes no resume state, and `PtsWatermark` has no daemon caller. Collecting the last lane.

This independently confirms the daemon lane's finding #6: line 290 resets `backoff` but never `restarts`, and `restarts[$name]` has no reset site anywhere. Both lanes converged on the same defect.

All three lanes collected. Let me resolve the one disagreement between lanes on the orphaning finding (both filed it, severities differ) and the duplicated #6.

All three lanes collected and cross-verified. Both the orphaning finding and the `ext-pcntl` gap are independently confirmed; `ext-pcntl` is absent from `require` and `suggest`.

---

# LONG-RUNNING-PROCESSES BUG HUNT — FINDINGS

Scope: `Daemon/`, `Backfill/`, `Supervisor/`, the 3 console commands, `ProcessCatalog`, `SupervisorServiceProvider`. Work split across 3 L3 lanes (Supervisor / Backfill / Daemon+concurrency); every CRITICAL/HIGH claim below I re-verified myself in the source. No command hit exit 124.

## CRITICAL

**1. Backfill cursor advances past a page that was fetched but never persisted — silent, permanent history loss.**
`src/Laravel/Console/BackfillCommand.php:749-762` + `src/Teleframe/Backfill/BackfillWorker.php:143-147`.
`onBatch` is typed `callable(list): void` and the command's closure only appends to `$ingestFailures` — it never throws and never signals failure back. The default ingester returns `stored=0` instead of rethrowing. Control returns to `BackfillWorker.php:144-147`, which advances by the **full page** and the command persists that offset. I confirmed the exact code: `$onBatch($page); $messages += count($page); $lastId = $page[count($page)-1]['id']; $offsetId = $lastId;`.
*Trigger:* account 7, peer `chat`, budget 25 (→12 requests). Page ids 900..889 fetched; `ingest()` throws `QueryException` (exactly the old-schema failure the command's own header documents at `:47-49`); writer returns `stored=0`; offset set to 889 and persisted with `status=active`; run prints `ingest: 1 batch(es) were NOT stored` and exits FAILURE. Operator fixes the schema and re-runs: resumes at 889. **Messages 890–900 are never requested again, and the run now exits 0 with no indication they are missing.** The rewind-guard cannot recover them — `EloquentCursorStore.php:43-47` keeps `min()`, and a later run from 889 writes 889 or lower, never re-requesting upward. No test asserts the persisted `offset_id` after a refused batch.
*Confidence HIGH.* Refutation attempt: searched for hold-back/rollback/`break` on ingest failure — `$ingestFailures` is checked only at `:881`, after the loop and after every `upsertCursor`. Recovery requires `--restart`, which is itself broken (finding 2).

**2. Daemon discards the difference cursor on every 30-second tick — a repeating blind window per account.**
`src/Teleframe/Daemon/AccountWorker.php:110`, `:116-120`, `:131`.
`run()` seeds each poll from `$this->resumeState` (line 110), but builds a **new `AccountPoller` every while-iteration** (line 116) and seeds it only `if ($state !== null)` (lines 118-120). In production `resumeState` is **always null**: I verified `rg "new AccountWorker" src/` has exactly one hit — `DaemonCommand.php:476` — which passes only `$config`, so the `?array $resumeState = null` default stands. I also confirmed `rg resumeState|lastSequenceState src/` shows the only producer is `tests/Daemon/AccountWorkerTest.php:64`, and `lastState` (line 131) is read only by `DaemonCommand.php:244` for a print line. `PtsWatermark` exists for exactly this ("so the poller can resume across restarts", `PtsWatermark.php:12`) but is wired only to `IngestGateCommand.php:94/241/254`.
So each tick enters `pollUser()` with `sequenceState === null` → `gapPending = true` → `bootstrapFromGetState()` adopts the server's *current* pts/date/qts/seq and requests `getDifference` from there.
*Trigger:* `TICK_SECONDS = 30`. An update lands at second 29 of tick N; tick N's `onLoop` rotation runs (`Daemon.php:179-181` → `DaemonCommand.php:542-545`); tick N+1 calls `getState`, gets a pts already including that update, `getDifference` returns empty. **The update is gone.** With N seated accounts the blind window is ~(N-1)×30s per account per cycle. Secondary: `bootstrapFromGetState` sets `gapPending`, so every account emits a **false `TelegramResynced`** twice a minute — actively concealing the loss.
*Confidence HIGH.* Refutation attempted: (a) `lastState` isn't fed back and `resumeState` is `readonly` so it can't be; (b) the worker object is held across rotations (`Daemon.php:192`) but the poller inside it is not; (c) `PtsWatermark::put()` has no daemon caller. Docs conflict with `AccountWorker.php:42-44` ("survives every restart… so the host app can persist it").

**3. Supervisor's `restart_count` never resets after a healthy run — backoff and restart budget ratchet forever.**
`src/Teleframe/Supervisor/Supervisor.php:290` (with `:314-315`, `:329`).
`start()` resets **only** `backoff[$name]=0` on a successful spawn; it never resets `restarts[$name]`. I confirmed by grep that `restarts[$name]` has **no reset site anywhere** — only init (`:92`) and whole-object teardown (`:259`). `ProcessSpec::backoffFor` has no decay term, only `min($maxBackoff, delay)`.
*Trigger (executed with real values, restart_delay=5/max_backoff=300):* five crashes each separated by 10h healthy → backoff 5→10→20→40→80s; by incident 7 pinned at the 300s ceiling **forever**. A daemon that ran cleanly for months sits dead 5 minutes on its next transient fault. Worse, `isExhausted()` (`:329`) tests the same cumulative counter: with `max_restarts=3`, three isolated crashes over 90 days leave the daemon **permanently EXHAUSTED** even though each crash was followed by a month of `status=running`.
*Confidence HIGH.* Refutation attempted: `tests/Supervisor/SupervisorTest.php:82` only exercises back-to-back crashes within one backoff window, so it can never observe the missing reset. Shipped default `max_restarts=0` short-circuits, so the *default* is safe — hence HIGH not CRITICAL for the exhaustion half.

## HIGH

**4. One corrupt session blob kills the whole daemon (blast radius = all accounts).**
`src/Laravel/Providers/TeleframeServiceProvider.php:249,255` → `DaemonCommand.php:356` → `:641` → `:544` → `Daemon.php:180`. The shipped `SESSION_RESOLVER_KEY` default wraps only the DB query in try/catch (`:235-243`); the two decoding lines (`$account->getAttribute('session')`, `SessionData::importString`) are outside it. `SessionData::importString` throws on non-base64/truncated. Nothing between there and `Daemon::run()` catches — `Daemon::run()`'s per-account `try` (`:200-209`) does **not** cover `onLoop` (`:180`).
*Trigger:* one `tf_accounts` row with a bad `session` blob (rotated `TF_VAULT_KEY`) → uncaught throw → the process aborts with **all N accounts gone**. Under `teleframe:supervise` this is a restart loop. *Confidence HIGH.* Refuted the obvious escapes: none of the ~11 `catch(Throwable)` blocks in `DaemonCommand.php` sit on the `resolveAccounts()` path.

**5. `intdiv($budget,2)` at budget=1 → 0, and the command dead-letters every peer as `stalled-no-progress`.**
`src/Teleframe/Backfill/FetchQueue.php:44` + `BackfillCommand.php:704`, `:845-863`. `quotaSlice(1,1) = intdiv(intdiv(1,2),1) = 0` → `while ($requests < 0)` never entered → 0 requests, `messages=0`, offset unchanged → stall guard fires → `status=dead, reason=stalled-no-progress` for **every** peer. Budget is floored at 1, never rejected (`max(1, ...)` at `:704`).
*Trigger:* `teleframe:backfill --account=X --full --budget=1` over103 dialogs → all 103 rows terminal; every later run (even `--budget=25`) is filtered at `:665` and exits "nothing to crawl" — **zero requests ever spent**, unrecoverable without `--restart`. *Confidence HIGH.* Refutation: I initially expected an infinite loop and was wrong — there is no spin, it's one clean pass per peer; the harm is that it's *terminal and silent*. Note `intdiv` is safe from integer overflow (PHP is 64-bit); the real bug is the floor-to-zero, not overflow.

**6. No lock/CAS on the backfill cursor row — `offset_id`, `attempts`, `status` are all last-writer-wins.**
`src/Teleframe/Backfill/EloquentCursorStore.php:33,49-58`. Read-modify-write with no transaction, no `lockForUpdate`, no compare-and-swap. I confirmed the DDL has `unique(['account_id','peer_key'])` but no version column to CAS on. The `min()` guard protects `offset_id` from increasing but is computed from a **stale read**, so it doesn't prevent backward motion: A and B both read 1000; B writes `min(1000,500)=500`; A writes `min(1000,900)=900` — **overwriting B's deeper progress, regressing 500→900**. `attempts`/`status`/`reason` have **no guard at all**: a worker finishing a peer (`status=complete`) can be clobbered by a stale-seeded peer writing `status=active`, or a dead-letter (`attempts=5,status=dead`) erased to `attempts=0,active` — a permanently failing peer retried indefinitely.
*Trigger:* two operators (or cron + manual) run `--full` on the same account. *Confidence HIGH* on mechanism, MEDIUM on likelihood (nothing prevents two instances; `--restart` encourages re-running).

**7. `--restart` is silently discarded by the `min()` rewind guard for active cursors.**
`BackfillCommand.php:655-660` vs `EloquentCursorStore.php:43-47`. `forget()` is scoped to `$terminal` = `complete|dead` rows only; an `active` row (what every budget stop and `--full` requeue writes) is never forgotten, and `$cursors=[]` at `:700` clears only the in-memory map. `--restart` then crawls from 0 and writes `offset_id=1000`, but `min(stored=500, incoming=1000) = 500` — **the restart is discarded on the very first write**. *Confidence HIGH.* Refutation: `forget()` has no other caller; the `$stored===0` bypass doesn't apply (stored=500).

**8. `teleframe:supervise` orphans every child (holding Telegram sessions) when `ext-pcntl` is absent.**
`src/Laravel/Console/SuperviseCommand.php:282`; `SystemProcessSpawner.php:202`. `installSignalHandlers()` returns early without pcntl, so `shouldStop` is never set; PHP's default SIGTERM disposition kills the process **without running `__destruct`**, so both destructor backstops (`Supervisor.php:275`, `SystemProcessSpawner.php:202`) never fire. I confirmed `ext-pcntl` is **absent from `composer.json` require AND suggest**.
*Trigger (executed):* supervisor SIGTERM with a live child → **ORPHAN CONFIRMED, child alive, reparented to PID 1, exit 143**. Two consumers then fight over `tg:stream:updates` — the exact scenario `SystemProcessSpawner.php:191-197` warns about. The daemon lane independently reproduced the same orphan with a real PID/PPID table. *Confidence HIGH* on mechanism, MEDIUM on reachability (pcntl near-universal on Linux CLI PHP; the exposure is Windows/custom builds). Note `SystemProcessSpawner.php:193` documents this honestly but `docs/scaling.md:42` states the guarantee with **no caveat** — a doc/code contradiction.

## MEDIUM

**9. Empty seated set collapses the daemon rotation to a 1 Hz I/O loop.** `Daemon.php:217-218`, `:297-310` + `DaemonCommand.php:542-545`. Boot returns early for an empty roster (`:174-176`), but at runtime `sleepToEarliestCooldown([])` leaves `$earliest=PHP_INT_MAX` → `sleep(1)` per iteration, each running a full `SELECT * FROM tf_accounts` + Redis `XREADGROUP`/`XPENDING`/`XAUTOCLAIM` drain. All accounts disabled at runtime → 86,400 SELECTs/day, no exit, no warning. *Refutation:* this is **not** a CPU spin (the body is `sleep(1)`, CPU idle, SIGTERM responsive within 1s) — it's unbounded 1 Hz I/O against two services. MEDIUM.

**10. `--ingest-only` calls `consumeOnce()` unguarded — one Redis error kills the ingest worker.** `DaemonCommand.php:896-907`. The default path wraps the identical drain in `drainBusOnce()` (`:280-291`) with the correct rationale, but `--ingest-only` has no guard. `consumeOnce()` calls `xreadgroup` directly with no internal catch. Redis failover → uncaught → exit → under `supervise` (maxRestarts=0) an unbounded restart loop. *Confidence HIGH.* Refutation: read the whole enclosing `handle()` — unguarded end to end.

**11. `--once` and `--poll-only` on `teleframe:daemon` are completely inert.** `DaemonCommand.php:122-125,164-169`. `$once` is consumed only by `runIngestLoop()`, reachable only when `--ingest-only` is *also* passed; `--poll-only` is **never read anywhere** (`rg poll-only\|pollOnly\|poll_only src/ tests/` → only the signature). `Daemon::run()` (`:217`) then loops until signal. *Trigger:* `--once` runs forever (documented as one-shot for cron at `docs/usage/integration.md:885`); `--poll-only` runs full default mode including bus drain, so running it on both hosts gives two competing consumers. Contrast the sibling `teleframe:supervise --once`, which **is** wired (`SuperviseCommand.php:108`) — the pattern is known, just absent here. *Confidence HIGH.*

**12. `FetchQueue`'s cross-run 5-attempt ledger is unreachable dead code; a peer dies after one bad run.** `BackfillCommand.php:803-818` + `EloquentCursorStore.php:91`. On `dead` the command writes `status=STATUS_DEAD` immediately regardless of restored attempts; `terminalPeers()` then reports it and `:665` filters it before `seed()` is ever reached. So `FetchQueue::seed()`'s `attempts >= MAX_ATTEMPTS` arm (`:81-90`) — whose docblock describes the cross-run ledger — can never fire from this command. A peer that hits a 30-min outage during one `--full` run is written `attempts=1, status=dead` and **never retried**, even by a later healthy run. `docs/bus.md:258`'s "dead-letters after 5" is not the shipped behavior. *Confidence HIGH* on reachability (write-site trace exhaustive), MEDIUM severity.

**13. Interruptible-sleep is inert; discovery uses a raw blocking `sleep()`.** `BackfillWorker.php:98` defaults `$shouldStop` to constant-false; the command calls `process()` with four args (`:746-764`), never a fifth — so `reason:'stopped'` is unreachable and a flood sleep is uninterruptible. Worse, `fetchDialogsPage` uses raw `sleep($wait)` at `:1259`, retried up to 5× — **up to 4 hours of uninterruptible sleep** that consumes none of the request budget. The worker's own docblock (`:70-71`) is falsified. *Confidence HIGH.*

**14. `--status` reports `status:"restarting"` for a process that was never started.** `Supervisor.php:197-203` + `SuperviseCommand.php:90-94`. The `--status` branch only calls `register()`, so `handles[$name]` is null and `match(true)` falls to `default => RESTARTING`. Executed output: `{"status":"restarting","pid":null,"restarts":0,...}` — self-evidently wrong to an operator. *Confidence HIGH* that output is wrong, LOW impact.

**15. `SystemProcessSpawner::$processes` grows unbounded.** `:43,77,232-244`. `spawn()` always appends; `reap()` nulls the resource but **never unsets the key**. With shipped `max_restarts=0`, the map is monotonic (~1 row per backoff period, ≤288/day). No fd leak (resource count stays at 1, verified over 30 cycles) — pure bookkeeping growth. *Confidence HIGH* leak, MEDIUM severity.

## LOW

**16. `MAX_ATTEMPTS=5` duplicated as two independent constants** (`BackfillWorker.php:33`, `FetchQueue.php:20`) that govern different lifetimes and can silently diverge. No behavioral defect today.

**17. `PAGE_SIZE=100` is never reached under defaults** (`--budget=25` → limit 12; only reaches 100 at `--budget>=200`). A ceiling, not the page size. Correctly documented at `BackfillWorker.php:64`.

**18. A negative session-resolver answer is memoized for process lifetime.** `DaemonCommand.php:358` caches `null` results too, so a vault row created after the first rotation never activates until restart. MEDIUM in reachability (narrow window), but the warn line looks identical to genuine misconfiguration.

**19. `updates.differenceTooLong` re-requests with zero sleep and no progress check** (`UpdatePollerService.php:338-341`), unlike every sibling branch; its handler can move the cursor backwards. Needs a DC that misbehaves specifically — LOW confidence on trigger, and it's RPC-rate not CPU spin.

---

## RULES OUT (checked and found correct)

- **Zero-regex: CLEAN.** `rg "preg_" src/Teleframe/` → 3 hits, **all inside comments** (`WarmLedger.php:171`, `MessageSearchIndexer.php:92`, `PeerTarget.php:32`). No `preg_*()` call anywhere under `src/Teleframe/**`. (Confirmed independently by my own sweep and all 3 lanes.)
- **Process dying before first poll: CORRECT.** Executed against real spawner with instantly-dying children: exit 42 → recorded, exit 127 → recorded, exit-after-0.4s → recorded. No miscount, no missed death, no false-healthy.
- **Backoff overflow/wrap: CORRECT.** `ProcessSpec.php:83` clamps exponent at `min(20, n-1)` (multiplier ≤ 2^20) and `min($maxBackoff, delay)` caps it; PHP is 64-bit. Probed `PHP_INT_MAX` inputs → saturates at ceiling, no wrap, no float.
- **`max_restarts=0` = unlimited: CORRECT.** `Supervisor.php:329` short-circuits on `maxRestarts > 0`.
- **Unknown process name → exit 1: CORRECT.** `SuperviseCommand.php:61-68` returns FAILURE; tested for both `--process` and config list.
- **Normal-path orphan protection: CORRECT and deliberately built.** SIGINT+SIGTERM → `shouldStop` → loop exits → `stop()` → `kill()` = SIGTERM, 5s grace, SIGKILL, `reap()`, plus two destructor backstops. (Findings 2 and 8 are the specific exceptions.)
- **Supervisor busy-spin / fd leak: CORRECT.** Unconditional `sleep($tickSeconds)` every tick; `reap()` keeps resource count at 1 over 30 cycles.
- **No account-level `lockForUpdate`/lease — confirmed ABSENT, and it's the documented design.** No row locks anywhere in `src/`. Two daemons over one registry will both poll every account (per `scaling.md:62-66`), but the *cursor* race is in backfill (finding 6), not the daemon.
- **"A session string is a value, not a lock": VERIFIED TRUE.** `rg "already in use|exclusive|lease|advisory"` in app code → zero hits; no single-flight guard on a session key anywhere.
- **Daemon lost-update on a cursor row: N/A** — the daemon writes no cursor row (state is process-local; finding 2 is the *cause* of that).
- **Daemon rotation busy-spin on removal/unreachable: CORRECT** — bounded by `sleepToEarliestCooldown`'s 1s chunks; CPU idle, SIGTERM responsive. (Finding 9 is I/O volume, not spin.)
- **Backfill busy-spin / empty queue / flood-cap: CORRECT.** Empty queue exits cleanly; unreachable server bounded by `failStreak >= MAX_ATTEMPTS`; flood cap 3600s enforced in both paths (`min($e->seconds, floodCapSeconds)`), pinned by `BackfillWorkerTest.php:59-80`. The zero-budget case is a clean pass, not a spin (finding 5).
- **Attempt counter reset-on-success causing infinite loop: REFUTED.** Resets only on success; every loop exit consumes budget.
- **Backfill resource leaks per iteration: NONE.** No sockets/files/cursors opened in-loop; `->get()` materializes and releases.

**Cross-lane corroboration:** findings 2 (daemon) and 3 (supervisor) were found independently by different lanes and I re-verified both myself. Findings 4 and 8 were each independently reproduced by two lanes — the orphan test even captured a live orphaned PID reparented to init. The supervisor lane discarded three of its own harness runs after they gave false results (bad clock capture, masked reaping, fake clock) and re-ran them; only conclusions reproduced under real process execution are reported.

**Highest-value next steps (not my call to make, per doctrine):** finding 1 (silent permanent history loss) and finding 2 (silent update loss every 30s) are data-integrity defects that no test currently covers; finding 8 should at minimum get the doc caveat at `docs/scaling.md:42` and an `ext-pcntl` entry in `suggest`.
