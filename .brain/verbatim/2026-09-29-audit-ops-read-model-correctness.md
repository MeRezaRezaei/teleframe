READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (PHP). Do NOT write/edit any file. Do NOT git add/commit/checkout/stash. Do NOT read .env. Do NOT run the test suite or `composer verify`. Do NOT start redis/docker/background processes. Every command MUST be wrapped: `timeout -k 5 <secs> <cmd>` (use 20-30s for reads/greps). If a command exits 124, report it as a named failure and move on.

Child level: L2. You do EXACTLY the narrow thing asked. Do not re-plan, do not widen scope, do not spawn other agents.

TASK — audit ONLY the ops read model, in these files:
- src/Teleframe/Supervisor/OpsReadModel.php
- src/Teleframe/Supervisor/OpsSnapshot.php
- src/Teleframe/Supervisor/Supervisor.php
- src/Teleframe/Supervisor/ProcessCatalog.php
- src/Teleframe/Supervisor/ProcessSpec.php
- src/Teleframe/Supervisor/ProcessState.php
- src/Teleframe/Supervisor/SystemProcessSpawner.php
- src/Laravel/Console/SuperviseCommand.php
- src/Laravel/Http/Controllers/Dashboard/OpsController.php
(src/Teleframe/** is STRICTLY ZERO-REGEX — never propose regex there. Redis wire keys are FROZEN: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`; read them from src/Teleframe/Bus/StreamSchema, never hardcode, never propose renaming. Never propose editing an @generated file.)

ANSWER THESE EXACTLY:
1. Does any DISPLAYED value compute something WRONG (a wrong number, a wrong status, a miscounted/derived field that does not match its source) rather than merely being unavailable? Walk each field OpsSnapshot exposes back to where it is computed. Cite file:line per claim.
2. Unbounded work per page load: any HGETALL of a large/unbounded hash, KEYS, or SCAN over all keys? Cite file:line and name the command. Consider real volume (hundreds of accounts, large strike/dead-letter hashes).
3. Is anything read that nothing writes, or written that nothing reads — a dead field, dead method, or dead constant on the ops surface? Cite file:line and say which side is dead.

KNOWN CORRECT / ALREADY FIXED, DO NOT REPORT: the daemon drains per rotation; the consumer group is created; the strikes hash is bounded; MAXLEN is set; reclaim verbs exist; `teleframe:routing` exists; the default session resolver is bound; the consumer name is per-instance. Do not re-report any of these.

OUTPUT FORMAT (terse, no praise, no narrative): numbered 1-3, each one to four lines, each claim carrying `file:line` and a severity tag CRITICAL/HIGH/MEDIUM/OK. If a suspicion clears at the call site, say so explicitly in one line ("clears at file:line because ..."). End with a single NUGGETS line. If the code is correct on a point, say OK — do not invent problems.

I'll audit those files read-only.

**1. Wrongly-computed displayed values**
- CRITICAL — `src/Teleframe/Supervisor/OpsReadModel.php:158` `xrange(DL,'-','+',$limit)` returns the **oldest** N stream entries, but the docblock at `:144` (and the page) presents them as "most recent dead letters"; no `XREVRANGE` exists in `src/Teleframe/Bus/RedisConnectionContract.php:53`. An operator reading the page sees stale entries while recent ones are hidden. Does **not** clear at the call site — the adapter passes `'-' , '+', COUNT n` straight through (`src/Teleframe/Bus/LaravelRedisAdapter.php:129-132`).
- HIGH — `src/Teleframe/Supervisor/OpsSnapshot.php:53-54` `summary.failing_ingest` / `summary.dead_letters` are `count()` of the **already `array_slice`d** list (`src/Teleframe/Supervisor/OpsReadModel.php:140`, limit 50 at `:51`). With 500 failing entries it reports 50 — a wrong number, and `failing_ingest` has no true total to contradict it, unlike `dead_letter_total` (which is a real `LLEN`, `OpsSnapshot.php:55`).
- HIGH — `src/Laravel/Console/SuperviseCommand.php:113-116`: `--status` injects `$supervisor->report()` from a Supervisor that was **never adopted** (`SuperviseCommand.php:78`, status branch at `:80-82` precedes `supervise()`), and `Supervisor::report()` iterates only `$this->specs` (`src/Teleframe/Supervisor/Supervisor.php:171`). So `supervised: []` and `summary.supervised_running: 0` are always displayed while `sources.supervisor` still says `ok` (`OpsReadModel.php:60`) — and this directly contradicts the command's own docblock claim that CLI and page "can never disagree" (`SuperviseCommand.php:105-108`).
- MEDIUM — `src/Teleframe/Supervisor/Supervisor.php:182-183`: a dead process always has `backoff > 0` (set at `:296` / `:278`), so the `default => RESTARTING` arm is effectively unreachable; `backoffSeconds`/`nextAttemptAt` are also forced to `0` while running (`:188-189`) rather than showing the configured ladder.
- OK — `account_id`/`ts` (OpsReadModel.php:166-167) do match the writer (`src/Teleframe/Bus/StreamSchema.php:88,99-101`); `attempts` (OpsReadModel.php:122) matches the consumer's own tally (`src/Teleframe/Bus/IngestConsumer.php:498`); `countRunning` (OpsSnapshot.php:62-71) reads `$row['status']`, correct for the `toArray()`-shaped rows both call sites supply (`SuperviseCommand.php:114`, `OpsController.php:48`).

**2. Unbounded per-page-load work**
- OK — the only bulk read is `HGETALL StreamSchema::STRIKES_KEY` at `src/Teleframe/Supervisor/OpsReadModel.php:118`; the hash is field-deleted on every success and on dead-letter (`src/Teleframe/Bus/IngestConsumer.php:520,477`) and carries a whole-key TTL (`:501`), so it stays bounded — clears at `src/Teleframe/Bus/IngestConsumer.php:520`.
- OK — `xrange` at `OpsReadModel.php:158` is `COUNT 50`, and the two `llen` at `OpsReadModel.php:84-85` are O(1). No `KEYS`, no `SCAN`, no `HSCAN`, no unbounded `XRANGE` anywhere in the nine audited files.

**3. Dead reads / dead writes / dead constants**
- MEDIUM — `OpsReadModel::SUPERVISOR_STATE_KEY` (`src/Teleframe/Supervisor/OpsReadModel.php:39`) is read only at `src/Laravel/Http/Controllers/Dashboard/OpsController.php:45` and is never bound by the package (`src/Laravel/SupervisorServiceProvider.php:104` says so explicitly); the CLI **ignores it** and substitutes its own always-empty report (`src/Laravel/Console/SuperviseCommand.php:111-117`). The write side is dead in the CLI path — a host that binds the seam still gets `supervised: []` from `--status`.
- LOW — `'failing' => true` at `src/Teleframe/Supervisor/OpsReadModel.php:130` is a constant that nothing reads (it is already guaranteed by the filter at `:123`); `OpsSnapshot::daemonRotation` (`src/Teleframe/Supervisor/OpsSnapshot.php:36`) is never overridden by any caller in `src/`, so `daemon_rotation` is a hardcoded literal.
- OK — `Supervisor::state()` (`src/Teleframe/Supervisor/Supervisor.php:196`), `ProcessCatalog::has()` (`:64`) and `ProcessState::toArray()` (`:37`) are all consumed (tests/CLI/JSON); no dead method among the spawner, spec or catalog.

NUGGETS: fix the DL read direction first (oldest-vs-newest, OpsReadModel.php:158), then make `summary.*` counts true totals instead of `count()` of a sliced list (OpsSnapshot.php:53-54), and make `--status` adopt the specs it just built (or read `SUPERVISOR_STATE_KEY`) so `supervised` is not structurally always empty.
