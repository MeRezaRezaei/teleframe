You are a LEVEL 2 (L2) read-only audit subagent. L2 OWES: exactly the narrow audit described below, returning a findings list. L2 MUST NOT: re-plan, widen scope, edit any file, apply fixes, run the full test suite, spawn further subagents, or touch files outside the ones named.

REPO: /home/me/Documents/projects/teleframe (PHP/Laravel package "teleframe"). READ-ONLY AUDIT. You produce a report; you change nothing.

YOUR SLICE — the 5 console commands (all in src/Laravel/Console/):
  1. DaemonCommand.php        (teleframe:daemon)
  2. IngestCommand.php        (teleframe:ingest)
  3. IngestGateCommand.php    (teleframe:ingest:gate)
  4. PollCommand.php          (teleframe:poll)
  5. TstoreCommand.php        (teleframe:tstore)

ALREADY-FIXED — do NOT report these as findings (they were fixed in recent commits):
  - ingest consumer-group handling
  - daemon bus draining / per-account error handling
  - poll terminal 401 handling
  - unconfigured webhook returns 503

WHAT COUNTS AS A FINDING (in priority order):
  1. "REPORTS SUCCESS BUT DID NOTHING" — the command exits 0 and prints a success-sounding line while performing no work, silently no-oping, or swallowing the failure that made it a no-op.
  2. REGISTRATION DRIFT — a `$signature` in your slice that is not registered by any provider `$this->commands([...])` list, or a registered name with no matching signature. (Report raw facts only; another slice is doing the full bidirectional table.)
  3. WRONG EXIT CODES — return/success/failure codes inverted, or a caught exception still exiting 0.
  4. IDEMPOTENCE — a second identical run breaks, duplicates, or corrupts state.
  5. BLOCKING — an unbounded `sleep`/poll loop, a synchronous network call, or a stream read that can hang the terminal with no timeout and no signal handling.
  6. MISLEADING OUTPUT — output that does not match what actually happened (e.g. "connected" on a failed dial, wrong counts, silent truncation of a large result set, progress bar that lies).
  7. TIME BOMBS — `now()`/`today()`/`Carbon::now()`/date math compared against a hardcoded date, or a time-dependent branch that only works in a window. (There was a backup-related one already fixed; look for equivalents in YOUR slice.)
  8. SIGNAL HANDLING — SIGINT/SIGTERM ignored so Ctrl-C leaves locks, temp files, or half-written state.
  9. FAKE-GREEN TESTS — a test in tests/ that asserts a command "works" without actually exercising the code path it claims to cover.

METHOD (follow this order):
  1. Run `cd /home/me/Documents/projects/teleframe` and, for each of your 5 commands, run a focused knowledge-graph query, e.g.:
     `timeout -k 5 60 graphify query "how is the teleframe:daemon command registered, wired and tested?"`
     Use graphify-out/graph.json. These queries are read-only. If graphify is unavailable or returns nothing, say so and fall back to grep/read — do not stall.
  2. Read each command file fully. Then grep for its registration in providers.
  3. Locate and read the corresponding tests (tests/ mirrors src by coverage area, flat under tests/; Daemon/Bus suites also sit under tests/Teleframe/).
  4. Prefer a real `grep -n` proof over recollection. Never invent a line number.

CONSTRAINTS:
  - EVERY shell command must be wrapped in a real timeout: `timeout -k 5 <seconds> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable named failure, not something to retry silently.
  - Do NOT read `.env` or any file that may contain session strings/credentials. Never echo a credential.
  - Do NOT run the console commands themselves, no servers, no Docker, no background processes, no long-running daemons.
  - Do NOT run the full test suite or `composer verify`. If and only if a single test file is clearly relevant you may run `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
  - Do NOT use git write commands (no add/commit/push/checkout/stash). Other agents are actively editing `AGENTS.md`, `docs/verbatim-goals.md`, and `tests/Bot/BotClientEmptyBodyTest.php` — do not touch those three files.
  - `src/Teleframe/**` and `src/Core/**` are strictly ZERO-REGEX (`preg_*` is banned). A finding about a regex in those paths is only valid if one exists there.

OUTPUT FORMAT — return exactly this, terse, no praise, no narrative:
For each finding:
  SEVERITY: CRITICAL | HIGH | MEDIUM | LOW
  FILE:LINE: <path>:<line>
  CATEGORY: <one of the 9 categories above>
  EVIDENCE: <exact quoted line(s) from the file, verbatim, with line numbers>
  TRIGGER: <the exact condition/args/state that makes it fire>
  SEEN: <what the operator actually observes — the literal output/exit code>
  IMPACT: <one line>
  MINIMAL FIX: <one line>

Then a final section:
  NOT-FINDINGS: <anything you checked that looked like a candidate but is correct, one clause each>
  RAN: <every command you ran, one per line, with its timeout>

If you find nothing, say "NO FINDINGS" for that command rather than inventing something. An empty finding list is a valid, useful answer.

I'll start with the graphify queries and reading the command files.

All 5 registered. Now reading the command files.

Audit complete. Findings below.

---

SEVERITY: CRITICAL
FILE:LINE: src/Laravel/Console/DaemonCommand.php:164
CATEGORY: BLOCKING
EVIDENCE:
```
164:        $once = $this->option('once');
165:        $ingestOnly = $this->option('ingest-only');
166:
167:        if ($ingestOnly) {
168:            return $this->runIngestLoop($once);
169:        }
```
```
122:    protected $signature = 'teleframe:daemon
123:        {--once : Run one supervision cycle per account and exit}
```
TRIGGER: `php artisan teleframe:daemon --once` in default (non-`--ingest-only`) mode. `$once` is read at 164 and consumed only inside `runIngestLoop()`, reachable only under `--ingest-only`. `Daemon::run()` (src/Teleframe/Daemon/Daemon.php:168) has no once/bounded path — `while (! $this->shouldStop)` at :178 is unbounded.
SEEN: "Starting Teleframe daemon with N account(s)... Ctrl+C to stop gracefully." then an infinite poll/drain loop. The process never exits. Only a signal stops it. Exit code never produced.
IMPACT: The documented bounded mode for cron/supervisor is an unbounded foreground process; a systemd `Type=oneshot` unit or a CI step running it hangs forever.
MINIMAL FIX: Pass `$once` into `buildDaemon()`/`Daemon::run()` and break the rotation after one pass when set, or `return $this->runOnce($validAccounts)` before entering `$daemon->run()`.

SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/DaemonCommand.php:125
CATEGORY: MISLEADING OUTPUT
EVIDENCE:
```
125:        {--poll-only : Skip ingest, run only the polling supervisor}';
```
TRIGGER: `php artisan teleframe:daemon --poll-only`. `grep -rn 'poll-only' src/` returns only line 125 — the flag is never read by any code. Default mode is entered instead, and its `onLoop` hook still calls `drainBusOnce()` (src/Laravel/Console/DaemonCommand.php:542-545).
SEEN: Operator running `--poll-only` to isolate the poll side on a second host (exactly the recipe at docs/usage/integration.md:967) gets the full default mode, including the Redis bus drain, with no warning. `[bus] drained N entries` interleaves into a process meant to poll only.
IMPACT: Two hosts on the split deployment both drain the same consumer group, and the documented "skip ingest" separation silently does not exist.
MINIMAL FIX: Either read `--poll-only` and skip `drainBusOnce()` in the `onLoop` closure, or delete the option and the doc lines that advertise it.

SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/DaemonCommand.php:149
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
149:        if ($accounts === []) {
150:            $this->components->error('No daemon accounts configured. Add entries to config("teleframe.daemon.accounts").');
...
156:            return self::FAILURE;
157:        }
...
167:        if ($ingestOnly) {
168:            return $this->runIngestLoop($once);
169:        }
```
TRIGGER: `php artisan teleframe:daemon --ingest-only` on a host with no `teleframe.daemon.accounts` seed and no enabled `tf_accounts` rows. The account gate at 149 runs *before* the `--ingest-only` branch, but the ingest loop consumes `tg:stream:updates` and never touches an account.
SEEN: "No daemon accounts configured. Add entries to config(...)" + example config block + exit 1. The bus is never drained even though the stream has pending entries.
IMPACT: An ingest-only deployment refuses to start for a condition irrelevant to its job; the operator is sent to configure MTProto accounts to drain a Redis stream.
MINIMAL FIX: Move the `--ingest-only` dispatch above the `$accounts === []` gate.

SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/IngestGateCommand.php:93
CATEGORY: IDEMPOTENCE
EVIDENCE:
```
93:        if (! $this->option('only')) {
94:            $watermark->put($accountId, $report['state']);
95:        }
...
117:        if ($report['fkClues'] !== []) {
118:            $this->error('Schema integrity NOT reached — FK failures are clues to the wrong ingest path.');
119:
120:            return self::FAILURE;
121:        }
```
TRIGGER: A chunk whose mirror write produced FK clues, run without `--only`. `PtsWatermark::put()` (src/Teleframe/Ingest/PtsWatermark.php:50) writes the new `pts`/`qts`/`seq` into `tg:pts:{id}` and refreshes the TTL, unconditionally, 24 lines before the verdict that the write was wrong.
SEEN: Table shows non-zero `fk clues`, each printed as `FK clue: …`, then "Schema integrity NOT reached …", exit 1. The watermark has already advanced.
IMPACT: The next gate/daemon run resumes *after* the failed chunk, so the rows that failed FK are never re-fetched or re-written — permanent silent data loss on exactly the run whose purpose was to prove schema correctness.
MINIMAL FIX: Move the `$watermark->put()` block below the `fkClues` check, persisting only when the verdict is success.

SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/PollCommand.php:37
CATEGORY: SIGNAL HANDLING
EVIDENCE:
```
37:        if (function_exists('pcntl_signal')) {
38:            pcntl_signal(SIGINT, function () use ($poller) {
39:                $poller->stop();
40:            });
41:        }
```
TRIGGER: Ctrl-C in a terminal running `teleframe:poll` on a default PHP build (pcntl present, `pcntl_async_signals()` false since PHP 7.1). No `pcntl_async_signals(true)` and no `pcntl_signal_dispatch()` anywhere in the poll path — `grep -rn 'pcntl_async_signals\|pcntl_signal_dispatch' src/` shows this file has neither, while the sibling commands do (IngestCommand.php:95, DaemonCommand.php:212, SuperviseCommand.php:273, RelayCommand.php:267).
SEEN: The handler is installed but never invoked, so SIGINT is swallowed — the process neither exits nor stops. The banner at :26 ("Ctrl+C to stop") is false. Operator must SIGKILL.
IMPACT: A poller that cannot be stopped with Ctrl-C; under a supervisor that sends SIGINT for a stop, the process hangs until SIGKILL and no clean-shutdown path ever runs.
MINIMAL FIX: Call `pcntl_async_signals(true)` before `pcntl_signal`, and add a SIGTERM handler alongside SIGINT.

SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/TstoreCommand.php:280
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
277:        $bytes = $this->storeService()->get($bucket, $name, $this->passphrase());
278:        $out = (string) ($this->option('out') ?? '');
279:        if ($out !== '') {
280:            file_put_contents($out, $bytes);
281:            $this->info("Wrote {$bucket}/{$name} to {$out} (".strlen($bytes).' bytes).');
282:
283:            return self::SUCCESS;
284:        }
```
TRIGGER: `teleframe:tstore get <bucket> <name> --out=/path/that/is/not/writable` (bad directory, permissions, read-only mount, full disk). `file_put_contents()` returns `false` on failure; the return value is discarded.
SEEN: "Wrote media-pool/clip.bin to /nope/clip.bin (240000 bytes)." and exit 0, with only a PHP warning on stderr. No file exists. A `get --out` used as a restore step reports success while restoring nothing.
IMPACT: Silent failed restore/extract in a script that checks `$?`; the operator believes the object was written.
MINIMAL FIX: `if (file_put_contents($out, $bytes) === false) { $this->error(...); return self::FAILURE; }`.

SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/TstoreCommand.php:603
CATEGORY: MISLEADING OUTPUT
EVIDENCE:
```
596:        $target = $registry->byBucket($bucket);
597:        if ($target === null) {
598:            return true; // owned bucket, not a configured target row
599:        }
600:
601:        // PeerMembership post-rights ruling (channel→owned→true; group →
602:        // permissive true) — the probe point for a future scope seam.
603:        return true;
```
TRIGGER: Any `teleframe:tstore backup --prune=N` run. `mayPruneTarget()` can only ever return `true`; the `throw new BackupException(...)` at :545-548 inside `pruneRuns()` is unreachable.
SEEN: `--prune` deletes Telegram messages with no post-rights check, reporting "Pruned N run(s) — kept the newest M in …." and exit 0. A `deleteMessages` call on a non-admin target fails later at the wire, mid-loop, after some runs were already deleted.
IMPACT: The documented §6 post-rights guard is dead code; retention runs unguarded and can fail partway through the delete set.
MINIMAL FIX: Either wire the real rights probe into `mayPruneTarget()` or delete the unreachable throw and the docblock claim that it exists.

SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/TstoreCommand.php:464
CATEGORY: MISLEADING OUTPUT
EVIDENCE:
```
464:        $this->info(count($rows).' schedule(s) handed to '.self::SCHEDULES_KEY
465:            .' — re-running --install refreshes the same ids, it never stacks them.');
```
TRIGGER: `teleframe:tstore schedules --install` against the shipped default, where `NullSchedulePublisher::install()` (src/Teleframe/Store/Schedules/NullSchedulePublisher.php:20) returns `'skipped (null schedule driver)'` for every id. Same shape at :706 for `schedule --install`.
SEEN: A table whose every status row reads `skipped (null schedule driver)`, immediately followed by "2 schedule(s) handed to teleclient.tstore.schedules — re-running --install refreshes the same ids", exit 0.
IMPACT: The file's own docblock (:415-418) promises "arming with the null driver is a visible no-op, never a false success"; the summary line is exactly the false success it claims to avoid. An operator scanning the tail of the output concludes schedules are armed.
MINIMAL FIX: When every status starts with `skipped`, print "nothing armed" and return `self::FAILURE` (or at least state that N schedules were skipped).

SEVERITY: LOW
FILE:LINE: src/Laravel/Console/TstoreCommand.php:286
CATEGORY: MISLEADING OUTPUT
EVIDENCE:
```
286:        $this->line($bytes);
```
TRIGGER: `teleframe:tstore get <bucket> <name>` with no `--out` on an object whose plaintext contains `<fg=…>`, `<error>`, NUL bytes, or is megabytes (the test at tests/Laravel/Console/TstoreCommandTest.php:70 uses 240 000 ASCII bytes, so the case is untested).
SEEN: Symfony console formatting interprets the payload as style tags; binary content is mangled or dropped, and the full object is dumped to the terminal with no size warning and no `--out` hint.
IMPACT: A `get` piped into another tool produces corrupted bytes while exiting 0; a large object floods the scrollback.
MINIMAL FIX: Require `--out` for non-UTF-8/large payloads, or at minimum warn above a size threshold and direct the operator to `--out`.

SEVERITY: LOW
FILE:LINE: src/Laravel/Console/TstoreCommand.php:501
CATEGORY: WRONG EXIT CODES
EVIDENCE:
```
490:        $report = $this->backupService()->backup(
491:            $target,
492:            (bool) $this->option('queued'),
493:        );
...
508:        $prune = (string) $this->option('prune');
509:        if ($prune !== '') {
510:            if (! ctype_digit($prune)) {
511:                $this->error('--prune must be a non-negative integer (number of newest runs to keep).');
512:
513:                return self::FAILURE;
514:            }
```
TRIGGER: `teleframe:tstore backup --prune=abc`. The dump and upload run at :490 *before* the argument is validated at :510.
SEEN: "Backup stored: … → teleframe-backup (N bytes, M chunks, sealed)." then "--prune must be a non-negative integer" and exit 1 — a real backup exists, and the exit code says the command failed.
IMPACT: A script that retries on non-zero re-runs a full DB dump + upload per attempt, and an operator reads a successful backup as failed.
MINIMAL FIX: Validate `--prune` before calling `backup()`.

SEVERITY: LOW
FILE:LINE: src/Laravel/Console/PollCommand.php:24
CATEGORY: FAKE-GREEN TESTS
EVIDENCE:
```
17:    protected $signature = 'teleframe:poll
```
`tests/Laravel/Console/ConsoleCommandsCoverageTest.php:73` is the only test touching this class:
```
75:        $command = new class extends PollCommand
```
TRIGGER: Any regression in `handle()` — the un-dispatched signal handler above, a wrong exit code, a broken `TF::bot()` resolution.
SEEN: The suite is green; nothing has ever executed `PollCommand::handle()`.
IMPACT: `teleframe:poll` is the one command in this slice with zero coverage of its actual control flow, which is why the signal defect survived.
MINIMAL FIX: Add a test that runs `artisan teleframe:poll` with a bot double asserting the SIGINT handler is actually armed (`pcntl_async_signals` enabled) and that a terminal error exits non-zero.

---

NOT-FINDINGS:
- All 5 signatures are registered: `TeleframeServiceProvider.php:831,840,841,844,846` list `PollCommand`, `IngestCommand`, `IngestGateCommand`, `DaemonCommand`, `TstoreCommand`; no orphan in either direction within this slice.
- `TstoreCommand::backup()` / `schedule()` missing-seam handling is correct — `armBackupSchedules()` throws a `RuntimeException` (:686) that `handle()`'s catch (:110) turns into `FAILURE`; not a silent success.
- `TstoreCommand::work()` sync-driver no-op is honest, not a false success: it prints "Queue driver is sync — nothing to drain." and returns SUCCESS deliberately (guarded by `test_work_on_sync_driver_reports_nothing_to_drain`).
- `TstoreCommand::publish()` genuinely fails loud on an unindexed row — the `RuntimeException` path is covered by the `handle()` catch, not swallowed.
- `IngestGateCommand` argument validation (`account <= 0` → FAILURE) and the `try/catch` around `$sync->sync()` (:85-91) are correct; no exception escapes to exit 0.
- `IngestCommand` consumer-group handling, `DaemonCommand` bus draining / per-account errors, and `PollCommand` terminal-401 handling are the already-fixed items and were not re-reported.
- No time bombs: `grep -n 'now()\|today()\|Carbon\|time()\|date('` over all 5 files returns one hit, `gmdate('c', $lastSeen)` at TstoreCommand.php:665, formatting a supplied epoch — no comparison against a hardcoded date.
- `IngestCommand`'s idle `usleep(100000)` (:73) and `runIngestLoop`'s (:901) are bounded 100 ms and both loops are stop-checked at the top with `pcntl_async_signals(true)` armed — not unbounded blocking.
- Zero-regex rule holds: no `preg_*` in any of the 5 files (and none in `src/Teleframe/**` or `src/Core/**` were touched by this slice).

RAN:
- `timeout -k 5 30 ls src/Laravel/Console/` (repo root)
- `timeout -k 5 20 ls graphify-out/graph.json`
- `timeout -k 5 60 graphify query "how is the teleframe:daemon command registered, wired and tested?"`
- `timeout -k 5 60 graphify query "how are teleframe:ingest, teleframe:ingest:gate, teleframe:poll, teleframe:tstore tested?"`
- `timeout -k 5 20 wc -l src/Laravel/Console/{Daemon,Ingest,IngestGate,Poll,Tstore}Command.php`
- `timeout -k 5 20 grep -n 'signature' src/Laravel/Console/{…}Command.php`
- `timeout -k 5 20 grep -rn 'DaemonCommand|IngestGateCommand|TstoreCommand|IngestCommand|PollCommand' src/`
- `timeout -k 5 20 cat -n src/Laravel/Console/PollCommand.php` (read tool)
- `timeout -k 5 20 cat -n src/Laravel/Console/IngestCommand.php` (read tool)
- `timeout -k 5 20 cat -n src/Laravel/Console/IngestGateCommand.php` (read tool)
- `timeout -k 5 20 cat -n src/Laravel/Console/TstoreCommand.php` (read tool)
- `timeout -k 5 20 cat -n src/Teleframe/Store/Schedules/NullSchedulePublisher.php`
- `timeout -k 5 20 grep -n 'function install' -A 25 src/Teleframe/Store/Backup/TemporalBackupScheduler.php`
- `timeout -k 5 20 grep -n 'sleep|usleep|pcntl|stream_get_contents|fread|while' src/Laravel/Console/{…}Command.php`
- `timeout -k 5 20 grep -rn 'pcntl_signal_dispatch|pcntl_async_signals' src/ bin/`
- `timeout -k 5 20 grep -n 'ext-pcntl|pcntl' composer.json`
- `timeout -k 5 20 cat -n src/Laravel/Services/UpdatePollerService.php`
- `timeout -k 5 20 awk` over DaemonCommand.php ranges 100-230, 145-175, 230-440, 436-560, 550-700, 838-849, 880-945, and single-line proofs at 122/125/159/162/164/167/168/171/217
- `timeout -k 5 20 grep -n 'function ensureGroup' -A 30 src/Teleframe/Bus/IngestConsumer.php`
- `timeout -k 5 20 grep -n 'function consumeOnce' -A 45 src/Teleframe/Bus/IngestConsumer.php`
- `timeout -k 5 20 ls tests/Console tests/Laravel/Console tests/Daemon tests/Teleframe`
- `timeout -k 5 30 grep -rln 'teleframe:ingest|teleframe:poll|teleframe:daemon|teleframe:tstore|IngestGateCommand|PollCommand|TstoreCommand|IngestCommand|DaemonCommand' tests/`
- `timeout -k 5 20 cat -n tests/Console/IngestCommandTest.php`
- `timeout -k 5 20 grep -n 'PollCommand|poll|Daemon|Ingest|Tstore' tests/Laravel/Console/ConsoleCommandsCoverageTest.php`
- `timeout -k 5 20 grep -n 'class BackupException' -A 5 src/Teleframe/Store/Backup/BackupException.php`
- `timeout -k 5 20 grep -rn '"--once"' tests/Daemon tests/Control tests/Laravel/Console/ConsoleCommandsCoverageTest.php`
- `timeout -k 5 20 grep -rn 'teleframe:daemon' tests/`
- `timeout -k 5 20 find tests -name '*Daemon*'`
- `timeout -k 5 20 find tests inspection-snapshot -name 'DaemonLiveReseatTest.php'`
- `timeout -k 5 20 cat -n tests/Daemon/DaemonTest.php` (head -140)
- `timeout -k 5 20 cat -n tests/Control/DaemonLiveReseatTest.php` (head -140)
- `timeout -k 5 20 awk` over tests/Ingest/IngestGateCommandTest.php 85-145
- `timeout -k 5 20 grep -n 'watermark|only|fkClues|assertExitCode' tests/Ingest/IngestGateCommandTest.php`
- `timeout -k 5 20 grep -n 'class TelegramException' -A 3 src/Core/Exceptions/TelegramException.php`
- `timeout -k 5 20 grep -n 'function psubscribe' -A 30 src/Teleframe/Bus/LaravelRedisAdapter.php`
- `timeout -k 5 20 grep -n 'SCHEDULER_KEY' src/Teleframe/Store/Backup/BackupSupport.php src/Laravel/StoreBackupServiceProvider.php`
- `timeout -k 5 20 awk` over src/Laravel/StoreBackupServiceProvider.php 528-560
- `timeout -k 5 20 awk` over src/Teleframe/Daemon/Daemon.php 160-230
- `timeout -k 5 20 grep -n 'clues|fkClues|rows|inserted|state' src/Teleframe/Ingest/MirrorChunkSync.php`
- `timeout -k 5 20 grep -n 'function put' -A 15 src/Teleframe/Ingest/PtsWatermark.php`
- `timeout -k 5 20 grep -n 'function test_|get|--out|put' tests/Laravel/Console/TstoreCommandTest.php`
- `timeout -k 5 20 grep -n 'install|skipped|assertExitCode|handed' tests/Laravel/TstoreScheduleArmingTest.php`
- `timeout -k 5 20 grep -n 'prune|queued|backup(' tests/Store/Backup/TstoreBackupCommandTest.php`
- `timeout -k 5 20 awk` over docs/usage/integration.md 880-890, 950-975
- `timeout -k 5 20 grep -rn 'poll-only' src/ tests/ docs/ bin/`
- `timeout -k 5 20 grep -n 'now()|today()|Carbon|time()|date(' src/Laravel/Console/{…}Command.php`

No test file was executed and no file was modified.
