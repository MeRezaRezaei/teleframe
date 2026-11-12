FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: ingest, supervisor, backfill, daemon, account lifecycle — `src/Teleframe/{Ingest,Supervisor,Backfill,Daemon,AccountLifecycle}/**`.

**BE FAST AND SHALLOW.** At most 2 narrow subagents (e.g. one for backfill durability, one for the ops read model). A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — do not repeat that. Read the code yourself and report within your normal working budget.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`. Do not re-report what `git log --oneline -4` describes.

ALREADY FIXED, do not re-report: the daemon drains per rotation; the consumer group is created; the strikes hash is bounded; MAXLEN is set; reclaim verbs exist; `teleframe:routing` exists; the default session resolver is bound; the consumer name is per-instance; the poller offset can only advance on a real update.

KNOWN CORRECT, do not re-report: the backfill cursor advances only AFTER `$onBatch` returns, so a crash re-fetches rather than skipping. Hot reload's `psubscribe` refuses loudly by design.

**ANSWER THESE FIVE:**
1. **DEAD-LETTER RECOVERABILITY — your key question.** The strike ledger caps at 3 attempts then dead-letters. Is the dead-letter ENTRY itself complete enough to replay, or does it carry only a reason? **Can a dead-lettered update be recovered by an operator AT ALL, and does a command exist that does it?** Give `file:line`.
2. **DOUBLE-WRITE.** Is `UpdateStored` fired EXACTLY ONCE per stored update? Can it double-fire on a redelivery, and does that break non-idempotent listeners (Centrifugo publish, TStore write, Passport link)?
3. **BACKFILL beyond the cursor.** Is the fetch QUEUE durable across a restart, or does an interrupted run lose its queued peers? Is the attempt ledger bounded? Can a throttled peer starve?
4. **OPS READ MODEL.** `src/Teleframe/Supervisor/**` + `OpsReadModel` + `SuperviseCommand`. Does any displayed value compute something WRONG rather than merely unavailable? Unbounded work per page load (HGETALL of a large hash, SCAN over all keys) at real volume?
5. **ACCOUNT LIFECYCLE RACES.** Can an account be double-seated, or seated after removal, in a race? Is the lifecycle event dispatched exactly once? Any class, method, or cursor field nothing reads?

**METHOD:** `graphify query "<question>"` once or twice, then read code directly. Do not do broad sweeps. If a suspicion clears at the call site, SAY SO.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. Session strings and credentials are SECRETS — never print a real value, never read `.env`. **Redis wire keys are FROZEN — never propose renaming**: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`, the reload channel. Read them from `StreamSchema`, never hardcode. Do NOT run the full suite or `composer verify`; never start Redis, docker, or any background process. At most ONE focused test, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never propose editing an `@generated` file. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number 1-5, each with `file:line` and CRITICAL/HIGH/OK. Then one line of NUGGETS. No praise, no narrative.

I'll read the code directly across the five surfaces.

Now I read Q1 (dead-letter), Q2 (double-write) and Q5 (lifecycle) myself.

## 1. DEAD-LETTER RECOVERABILITY — HIGH (method exists, no operator surface)

- **Entry is COMPLETE, not just a reason.** `IngestConsumer::deadLetter()` writes `$fields + $tag` — the full original `{account_id, update, ts}` map plus optional `reason`/`error` (`src/Teleframe/Bus/IngestConsumer.php:554`). Both call sites pass the raw stream field map: poison (`:420`) and cap-reached (`:475`).
- **The method is correct.** `replayDeadLetter()` strips only `reason`/`error` and re-`xadd`s the rest onto the main stream with a fresh id (`:379-387`); poison is correctly left for forensics via `retryable()` (`:375`, `:530`).
- **BUT NO COMMAND CALLS IT.** `replayDeadLetter()` has exactly three references repo-wide: the docblock, the definition, and `tests/Bus/IngestConsumerTest.php:357,376,400`. Zero call sites in `src/Laravel/Console/`, `src/Laravel/Http/`, or any view. **An operator cannot recover a dead-lettered update at all** — the only reachable surface is a count.
- **`teleframe:doctor` reports the count but offers no action** — `src/Laravel/Console/DoctorCommand.php:285-289` prints `FINDING bus XLEN … = N` and stops there.
- **Clearance to report explicitly:** the `$redis->llen(StreamSchema::DL)` at `DoctorCommand.php:285` looks like a list-on-a-stream bug and **clears** — `LaravelRedisAdapter::llen()` TYPE-probes and dispatches `xlen` for a stream (`src/Teleframe/Bus/LaravelRedisAdapter.php:294-302`). Not a finding.
- **Aggravating:** `DL_MAXLEN = 10_000` is an approximate trim (`:89`, `:554`), so under sustained failure the oldest dead letters are silently evicted and become unrecoverable even by hand.

## 2. DOUBLE-WRITE — HIGH (no event-level dedup on the update path)

- **Once per `handleEntry()` — yes.** Exactly one dispatch site per branch, mutually exclusive: `$this->client->ingest()` → `UpdateIngestor::ingest()` (`:448`, dispatch at `src/Teleframe/Ingest/UpdateIngestor.php:191`), or `$this->mirrorIngester` → `RoutingEventGateway::emit()` (`:446`, dispatch at `src/Teleframe/Ingest/RoutingEventGateway.php:63`). No branch fires both.
- **Rows are idempotent; the EVENT is not.** `writeMessage()` uses `updateOrInsert` on `(account_id, id)` (`UpdateIngestor.php:295`), so a redelivery does not duplicate truth.
- **Redelivery is routine and by design.** `consumeOnce()` re-reads its own pending with `'0'` every cycle (`IngestConsumer.php:264-272`) and `XAUTOCLAIM`s at 60s idle (`:326-333`). Crash after commit + dispatch, before `XACK` (ack is last, `:483`) → the entry re-ingests → `UpdateStored` fires a second time for the same row.
- **`RouteIdempotency` does not cover this.** Its own docblock: "Update-kind payloads never touch routes" (`src/Teleframe/Ingest/RouteIdempotency.php:13-16`) — it is method-response-only.
- **Impact is asymmetric, and the sharpest one is Centrifugo.** `UpdateStoredCentrifugoListener` republishes to clients, so a redelivery is a visible duplicate realtime event. TStore (`UpdateStoredTstoreListener.php:42`) and the Passport binding (`src/Teleframe/Identity/Bindings.php:58`) are keyed upserts and self-heal. So: **real, but it corrupts the feed, not the store.**
- Clears at the call site for the *cross-worker* variant — the shared-`ingest-1` double-store described in the class docblock (`:108-132`) is fixed by the per-instance name (`:161-178`), and is in your already-fixed list.

## 3. BACKFILL BEYOND THE CURSOR — MEDIUM (rebuildable, not durable)

- **Queue is memory-only:** `private array $pending` (`src/Teleframe/Backfill/FetchQueue.php:23`); pop `:99`, requeue `:109/:127`, fail-requeue `:162`. **But an interrupted run does not lose queued peers** — clears: every peer is re-pushed from discovery each run (`src/Laravel/Console/BackfillCommand.php:171-175`) and per-peer `offset_id` is written through on every status change (`BackfillCommand.php:265/282/305/329` → `src/Teleframe/Backfill/EloquentCursorStore.php:49`). Resume is durable; the queue is a derived cache.
- **Residual:** with `--no-persist` the offsets die (`BackfillCommand.php:459`), and peers discovered *after* the interruption point are lost for that run only.
- **Attempt ledger bounded — OK.** One in-memory int per peer, dead-lettered and removed at `FetchQueue::MAX_ATTEMPTS` (`FetchQueue.php:20`, `:149-160`); the durable ledger is one row per `(account_id, peer_key)` via `updateOrInsert`, overwritten not appended (`EloquentCursorStore.php:49-58`). No append path exists. Only unbounded dimension is one row per discovered dialog, with no purge (only `last_offset_at_unix` at `:56`).
- **Starvation — MEDIUM, and the real vector is not the loop.** A `dead` peer `continue`s to the next (`BackfillCommand.php:296`) — no starvation there. But on `FLOOD_WAIT` the worker sleeps and retries the same offset (`src/Teleframe/Backfill/BackfillWorker.php:102-116`), burning budget until 5 consecutive failures (`:121-123`); a budget-exhausted peer returns `budget`, and in **default** mode that hits `break` (`BackfillCommand.php:314`), so every remaining peer waits for the next invocation. Clears under `--full` via `requeueBack` moving the deferred peer behind the others (`:324`).

## 4. OPS READ MODEL — CRITICAL (dead-letter read direction is inverted)

- **CRITICAL — `xrange(DL,'-','+',$limit)` returns the OLDEST N, presented as "most recent".** Docblock at `src/Teleframe/Supervisor/OpsReadModel.php:144` claims *"The dead-letter stream's most recent entries"*; `:158` calls `xrange` with `-`→`+`. No `XREVRANGE` exists in `RedisConnectionContract.php:53`. **Does not clear** — `LaravelRedisAdapter.php:129-132` passes `'-' , '+', COUNT n` straight through. An operator triaging a live incident sees the oldest 50 entries while the ones they need are hidden.
- **HIGH — `summary.failing_ingest` / `summary.dead_letters` are `count()` of an already-sliced list** (`OpsSnapshot.php:53-54` over `OpsReadModel.php:140`, limit 50 at `:51`). 500 failing entries reports **50**. `failing_ingest` has no true total anywhere to contradict it — unlike `dead_letter_total`, which is a real `LLEN` (`OpsSnapshot.php:55`).
- **HIGH — `teleframe:supervise --status` always reports `supervised: []`.** The status branch (`:80-82`) returns before `supervise($specs)` is ever called, so `Supervisor::report()` iterates an empty `$this->specs` (`src/Teleframe/Supervisor/Supervisor.php:171`) → `summary.supervised_running: 0`, while `sources.supervisor` still reads `ok` (`OpsReadModel.php:60`). This directly contradicts the command's own docblock claim that CLI and page "can never disagree" (`SuperviseCommand.php:105-108`).
- **MEDIUM — `default => RESTARTING` is unreachable** (`Supervisor.php:182-183`): a dead process always has `backoff > 0` (set at `:278`/`:296`).
- **Unbounded work per page load — OK, cleared.** The only bulk read is `HGETALL` of strikes (`OpsReadModel.php:118`), which is field-deleted on success and on dead-letter and TTL'd (`IngestConsumer.php:520`, `:477`, `:501`). `xrange` is `COUNT 50`; both `llen` are O(1). **No `KEYS`, no `SCAN`, no `HSCAN`, no unbounded `XRANGE`.**
- **Dead code — MEDIUM:** `OpsReadModel::SUPERVISOR_STATE_KEY` (`:39`) is read at `OpsController.php:45` but never bound by the package (`src/Laravel/SupervisorServiceProvider.php:104` says so), and the CLI ignores it — that is the mechanism behind the `--status` bug above. `'failing' => true` (`OpsReadModel.php:130`) is read by nothing; `OpsSnapshot::daemon_rotation` (`:36`) is never overridden, so the displayed rotation is a hardcoded literal.

## 5. ACCOUNT LIFECYCLE RACES — MEDIUM (seating is safe; the event is not)

- **No double-seat. Clears at the call site:** the daemon is single-threaded and `seat()` returns early on an already-seated id, keeping the live connection (`src/Teleframe/Daemon/Daemon.php:129-131`).
- **No seat-after-removal. Clears:** `onLoop` runs only at the top of the rotation (`Daemon.php:179-181`) and the loop iterates an `array_keys()` snapshot (`:187`), so seat/unseat mutations never land mid-rotation; and the reseat re-reads the registry **every rotation**, not only on a reload signal (`src/Laravel/Console/DaemonCommand.php:633-645`, `planReseat` at `:816`). A dropped reload publish (`AccountLifecycleObserver.php:94` swallows it) self-heals on the next rotation.
- **MEDIUM — the lifecycle event is NOT dispatched exactly once.** `AccountLifecycleObserver::updated()` (`:57-60`) routes to `sync(CHANGE_CHANGED)`, and `emit()` (`:117-119`) dispatches **`AccountAdded`** for any non-bot account whose row is updated — not a "changed" event. Any later write to a `tf_accounts` row re-fires `AccountAdded` with `change: 'changed'` in the payload. `CHANGE_CHANGED` has no event class of its own; the three event files carry no changed-variant.
- **LOW — dropped worker is never stopped.** `Daemon::unseat()` (`:144-147`) only unsets; it never calls a stop/close on the worker (`DaemonCommand.php:649`). The socket dies by refcount, not by an explicit close, so an in-flight relay client on that worker is torn down implicitly.
- **Nothing reads:** no class, method, or cursor field in this surface is dead — `seatedIds()`/`lastErrors()` are both consumed by `planReseat` and `OpsReadModel`.

**NUGGETS:** the one-line fixes with the best ratio are `OpsReadModel.php:158` (inverted newest/oldest dead-letter read), a `teleframe:dl:replay` command wrapping the already-correct `IngestConsumer::replayDeadLetter()`, `OpsSnapshot.php:53-54` counting true totals, and `SuperviseCommand.php:80` adopting the specs it just built; Q2's duplicate is real but the asymmetry matters — Centrifugo republish is the only listener that visibly corrupts, and `Daemon` seating is already race-free.
