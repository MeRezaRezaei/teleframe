S6 — give the DB dump a package-owned trigger, and stop the watchdog dying with what it watches. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Laravel/config/store-backup.php`, `src/Teleframe/Notify/NoShowWatchdog.php`, `src/Laravel/Providers/StoreBackupServiceProvider.php`, `src/Laravel/Providers/TeleframeServiceProvider.php` (ONLY the schedule-registration block ~lines 918-940), `src/Teleframe/Supervisor/ProcessCatalog.php` (ONLY if adding `backup` to the supervised set), and NEW test files you add. Other lanes own `DaemonCommand.php`, `IngestConsumer.php`, `docs/schema/capability-method-matrix.md`, `bin/prove-host-install.php`. Do NOT commit.

**READ FIRST:** `.brain/plans/2026-10-13-v2-end-to-end.md` sections F7, F8 and S6, and the operator's own words: *"so it can simply dump the laravel database and make a backup from it **in schedules**"* and *"it can notify **if something did not come into a log channel** as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time."*

**FRICTION 1 (F7) — the DB dump has no package-owned trigger, and its own watchdog flags it missing.**
- `src/Laravel/config/store-backup.php:93` defaults `publisher` to **`'null'`**.
- The only Laravel-registered schedule is the *file-path* vault: `TeleframeServiceProvider.php:932-935` → `->command('teleframe:backup run --set=default')->dailyAt('03:17')`, gated on `teleframe.backup.scheduled` **default false**.
- `ProcessCatalog.php:33-36` supervises `daemon/ingest/tstore-work/relay` — **`backup` is absent**.
- So `config/store-backup.php:77-78` names the posture as *"the one-line cron posture"*, the host writes cron by hand, and meanwhile the watchdog (`:61-76`) is armed and **reports that run missing**.

The operator named the action — *"make a backup from it in schedules"* — and it is the only capability with **no package-owned trigger**. **Fix:** register the dump in the package's own scheduler alongside the file vault, so a host runs ONE package-owned command and writes no cron. Keep it off by default like its sibling ONLY if you can show that defaulting it on cannot double-fire against a host's existing cron — if you cannot, say so and leave the flag, but the package must then own the registration either way.

**FRICTION 2 (F8) — the absence detector alerts over the queue it is watching.**
`src/Teleframe/Notify/NoShowWatchdog.php:236` `emit()` routes the alert to `{topic}.missing` via `enqueue` — **the same queue and transport as the heartbeat it monitors**. So when a queue or transport failure *is* the cause of the silence — exactly the operator's scenario — **the alert is lost too**, falling back to a local PSR-3 line nobody outside the host can see.

**Fix:** the watchdog needs a path that cannot itself be the cause. Add an out-of-band transport — a local append-only file plus the PSR-3 line — and make the Telegram alert an *enhancement* of that rather than its only path. **A watchdog whose alert rides the failing channel is a comment, not a watchdog.** Decide the ordering: the durable record must be written FIRST and unconditionally, then the Telegram alert is best-effort on top.

**HARD RULES**
- Zero regex in `src/Teleframe/**` and `src/Core/**` — `preg_*` is a phpstan error there. (`NoShowWatchdog.php` is in `src/Teleframe/Notify/` so this binds you.)
- `markTestSkipped` BANNED. No assertion weakened. No test deleted.
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default.
- Never run the full suite. `tests/Notify` and `tests/Store` are known-fast directories; `tests/Ingest` is NOT — run single files.
- `php -l` and `vendor/bin/pint --test` on everything you touch.
- **Prove each new gate can fail.** Reintroduce the defect and show the test goes red, then restore. A gate never observed failing is not a gate.

**RETURN:** (1) what you changed, by file:line; (2) the F7 trigger design — what a host now runs instead of cron, and what you did about the double-fire risk; (3) the F8 design — the ordering of durable-record-then-alert, and why the alert can no longer die with its subject; (4) for EACH new gate, the pasted red output when you broke it and the green after restore; (5) honest blast radius — what you ran, what you did not, and anything you found that contradicts the plan.

I'll start by reading the plan and the files I own.

Now implementing F8 — the durable out-of-band sink.

Now the watchdog itself:

Now the config file — the two new keys:

Now the provider — F8 wiring and the F7 trigger:

Now add the two new provider methods:

Now the F7 package-owned trigger registration:

The dead-config audit caught the new keys exactly as designed. Registering them:

Green. Now the F7 gates:

Now the F8 gates — durable-record ordering and survival:

Let me rewrite the test file cleanly with a proper named double:

All gates are green. Now the mandatory step — **proving each gate can fail**. I'll break each defect in turn:

GATE 7's break was inadequate (the token appears twice in the comment). Strengthening it:

Now the F8 gates:

WIRE-GATE 2 exposed a real gap in my own gate — tightening it:

One design cleanup — the record's schema shouldn't carry duplicated keys:

S6 is done, not committed.

## 1. What changed, by file:line

**F7 — package-owned trigger**
| File:line | Change |
|---|---|
| `src/Laravel/config/store-backup.php:98-129` | New `schedule.package_schedule` block: `enabled` (default **false**) + `daily_at` (default `'03:47'`), with the double-fire ruling in the comment |
| `src/Laravel/StoreBackupServiceProvider.php:130` | `boot()` calls `scheduleBackupDump()` beside the existing watchdog check |
| `…:730-759` | `scheduleBackupDump()` — registers `teleframe:tstore backup` → `dailyAt($at)->withoutOverlapping()->onOneServer()` |
| `…:772-795` | `dailyAtOrThrow()` — zero-regex `H:i` validation, throws by name |
| `…:88-96` | `DEFAULT_DUMP_TIME = '03:47'` (off the file-vault sibling's `03:17`) |

**F8 — out-of-band alert**
| File:line | Change |
|---|---|
| `src/Teleframe/Notify/WatchAlertSinkContract.php` *(new, 44)* | The durable-record seam |
| `src/Teleframe/Notify/FileWatchAlertSink.php` *(new, 114)* | Append-only JSONL: `FILE_APPEND\|LOCK_EX`, dir 0700, file 0600, fixed top-level schema, lazy create (no boot-time I/O) |
| `src/Teleframe/Notify/NoShowWatchdog.php:88-99` | New optional `alertSink` ctor param (6th, all callers use named args) |
| `…:251-305` | `emit()` — durable record **first**, then PSR-3, then enqueue |
| `…:307-333` | `recordDurably()` — own try/catch, logs and continues |
| `StoreBackupServiceProvider.php:241`, `262-284` | Wires `FileWatchAlertSink` from `watchdog.alert_log` |
| `store-backup.php:154-169` | New `watchdog.alert_log` key (`''` → `storage/teleframe/watchdog-alerts.jsonl`) |

**Tests (new):** `tests/Config/BackupDumpPackageScheduleTest.php` (11), `tests/Notify/WatchdogDurableAlertTest.php` (13), `tests/Config/WatchdogDurableAlertWiringTest.php` (4).
**Tests (edited, outside my list — deliberate, see §5):** `tests/Config/ConfigKeyRegistry.php`, `tests/Config/DeclaredKeyCoverageTest.php` — the dead-config audit rejected my three new keys as UNCLASSIFIED and would not go green until registered.

**`ProcessCatalog.php`: not touched, on purpose.** Its docblock defines the catalog as commands that *run forever in the foreground*. `teleframe:tstore backup` is a one-shot that exits; under `maxRestarts=0` supervision it would exit-and-restart forever. A scheduled one-shot and a supervised worker are different mechanisms, and the schedule is now the package-owned answer.

## 2. F7 trigger design

**What a host runs instead of cron:** `php artisan schedule:run` — which it already needs, because this same provider registers the hourly `teleframe:notify watch --check`. One crontab line, owned by the package, carrying both the no-show check and the dump. A host sets `TELEFRAME_STORE_BACKUP_PACKAGE_SCHEDULE_ENABLED=true` and **deletes its cron line**.

**Double-fire: I could not prove defaulting it on is safe, so it stays off — and I say so in the config, not just in a comment to you.** The two triggers cannot observe each other: the shipped posture *is* a crontab line, cron is invisible to the Laravel scheduler, and no config key can report it. So the package cannot know. I mitigated what it can (`withoutOverlapping()` + `onOneServer()` — a second scheduler or a second app server cannot double it) and left the cron-vs-scheduler collision as an explicit operator instruction. GATE 3 mechanically pins the default-off; the comment's ruling is itself gated (GATE 7).

Two deliberate non-decisions: the trigger is **not** gated on the master `enabled` switch, because that switch is documented and test-pinned as governing the watchdog only — gating the dump on it would silently convert a watchdog switch into a backup kill switch (GATE 4). And `daily_at` is validated *outside* the scheduling try/catch: a misspelled time throws at console boot by name rather than registering at a time nobody asked for (GATE 5/6).

## 3. F8 design

Order in `emit()` is the contract:

1. **Durable record — first, unconditional, before any queue or network call.** The sink is the dumbest durable thing available on purpose: a local file, no cache, no queue, no database, no network, no container. Its failure domain cannot be the queue failure being reported.
2. **PSR-3** at alert level, unchanged.
3. **Telegram `{topic}.missing` enqueue** — now an *enhancement*, allowed to fail.

The alert can no longer die with its subject because step 1 happens before step 3 is even attempted, and is not conditional on a queue existing. The existing loudness contract is **kept**: a failing enqueue still logs and rethrows (the caller owns recovery) — that throw now costs the operator the retry, never the evidence.

The mirror decision matters as much: a failing **sink** is logged and swallowed, never rethrown. Rethrowing there would skip step 3 and turn a full disk into "no alert at all" — strictly worse than what this fix prevents.

## 4. Every gate, proven red then green

Each break was applied with a scripted one-line edit, the named test run, then restored. Script: `/tmp/opencode/prove-gates.py`.

| Gate | Break | Result |
|---|---|---|
| F7-1 registers the dump | wrong command registered | **RED** `Tests: 11, Failures: 3` → `EXIT 1` → green after restore |
| F7-2 cadence = configured time | hardcoded `dailyAt('00:00')` | **RED** `got "0 0 * * *"` contains `" 4 * *"` → green |
| F7-3 default ships off | default flipped `true` | **RED** `Failed asserting that true is false` → green |
| F7-4 master ≠ dump gate | added `\|\| ! masterEnabled` | **RED** `actual size 0 matches expected size 1` → green |
| F7-5 bad time named | validation moved inside catch | **RED** `Failures: 6` ("exception … is not thrown") → green |
| F7-6 range check | range dropped | **RED** `Failures: 2` (`99:99`, `03:99`) → green |
| F7-7 ruling in comment | `DOUBLE-FIRE`→`NOTE` | **RED** `contains "DOUBLE-FIRE"` → green |
| F7-7b names `schedule:run` | →`crontab` | **RED** `contains "schedule:run"` → green |
| F7-7c block identity | heading renamed | **RED** → green *(added this assertion after 7c first came back GREEN)* |
| F8-1 record before notify | record moved after enqueue | **RED** `the alert log was EMPTY at the moment the notification was handed to the queue` → green |
| F8-2 survives queue failure | sink never attached | **RED** `Failures: 2`, `actual size 0 matches expected size 1` → green |
| F8-3 broken sink ≠ no alert | rethrow added to sink catch | **RED** `RuntimeException: the disk is full` `Errors: 1` `EXIT 2` → green |
| F8-4 append-only | dropped `FILE_APPEND` | **RED** `two findings must be two lines` → green |
| F8-5 blank path refused | guard removed | **RED** `exception … is not thrown` → green |
| F8-6 zero regex | `preg_match` introduced | **RED** `does not contain "preg_"` → green |
| WIRE-1 sink wired in the host | `alertSink:` dropped | **RED** `wrote NO durable record to the configured path` → green |
| WIRE-2 default path non-blank/under storage | storage branch forced off | **RED** `'/tmp/…' starts with '…/storage'` → green *(tightened after this first came back GREEN — the temp fallback shares the filename, so the old suffix check could not see it)* |

**Two of my own gates initially did not bite** (F7-7c, WIRE-2). I tightened the assertions rather than reporting them green; both now bite. A gate I have not seen fail is not a gate.

Pre-existing gate, also proven: removing my `ConfigKeyRegistry` entries makes `DeclaredKeyCoverageTest` red twice (`unclassified … watchdog.alert_log`, `actual size 161 matches expected size 162`) — the audit was right to block me.

## 5. Blast radius — ran / did not run

**Ran** (`timeout -k 5` on all): `tests/Config tests/Notify tests/Store/Backup` → **431 tests, 1542 assertions, OK**; `tests/Laravel/TstoreScheduleArmingTest.php` → OK; `tests/Store/WorkerTickReachabilityTest.php`, `TemporalWorkerRegistrationTest.php`, `TemporalSchedulePublisherTest.php` → OK. phpstan level 5 on `src/Teleframe/Notify` + `src/Laravel/StoreBackupServiceProvider.php` → **no errors**. `pint --test` on all 10 touched files → **passed**. `php -l` clean. `php bin/standalone-smoke.php` → **exit 0**. `php bin/scan-credentials.php` → **exit 0**.

**Did not run:** the full suite (forbidden, and it would have been wasteful anyway), `tests/Ingest`, `tests/MySql`, `tests/Pg`, `tests/Schema`, the regeneration idempotence gate (no generated artifacts touched), and CI.

**Found, contradicts or complicates the plan:**

- **`src/Teleframe` is NOT phpstan-green right now** — 2 errors in `src/Teleframe/Bus/IngestConsumer.php:658-659` (`is_int()` with string / `is_string()` with string). Another lane's in-flight edit; not mine, not touched.
- **`pint --test src/Teleframe/Notify` fails on two files I never touched** (`NotificationSender.php`, `RateLimitPolicy.php`: `unary_operator_spaces`, `not_operator_with_successor_space`, `phpdoc_align`). Pre-existing debt; I left it alone.
- **I edited two files outside my ownership list** — `tests/Config/ConfigKeyRegistry.php` and `tests/Config/DeclaredKeyCoverageTest.php` (counts169→172 / 159→162, plus dated notes). Mandatory, not optional: `DeclaredKeyCoverageTest` fails on any unclassified key, so my three new config keys made the suite red until they were registered. Flagging it because it was not in my brief.
- **One gap I could not close from inside my lane:** `src/Teleframe/Notify/NotifyCommand.php:291` (`buildWatchdog()`, reached only when nothing binds `FacadeSupport::WATCHDOG_KEY`) constructs a `NoShowWatchdog` with no sink. That path is the bare-console/no-provider fallback, not a Laravel host with the package installed, so the shipped host wiring always has the sink — but the fallback watchdog has no durable record. `NotifyCommand.php` is not mine; the one-line fix is a `FileWatchAlertSink` in that constructor.
- `tests/Config/BackupMasterSwitchTest::test_the_hourly_no_show_check_is_not_registered_when_the_master_switch_is_off` asserts the registered set is empty when master is off. It stays green because the new trigger defaults off and, when on, does not consult the master switch — GATE 4 is what makes that safe rather than lucky.
- No commit made, as instructed.
