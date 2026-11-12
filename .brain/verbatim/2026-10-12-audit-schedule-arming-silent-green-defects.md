READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library).

ABSOLUTE RULES — violating any of these fails the task:
- Do NOT modify, create, or delete ANY file. Do NOT git add/commit/stash/checkout/reset. Read and grep ONLY.
- Never hand-edit generated artifacts (src/Schema/Generated/**, src/Schema/schema/**, src/*/Methods/Generated/**).
- If you want to run instrumentation, do it ONLY under /tmp.
- Do NOT run the full test suite.

GOAL: hunt for "SILENT GREEN" defects on the schedule-arming surface. Definition: a code path that REPORTS SUCCESS (prints a success line, returns SUCCESS/exit 0, or records a successful arm) while ACTUALLY DOING NOTHING — or while a collaborator is a stub/null substitute that silently no-ops.

A path is only a defect if the failure is SILENT. An UNCONFIGURED posture that is LOUD (throws, or prints "skipped/refused/disabled" naming what to configure) is NOT a defect — it is correct behaviour. Many paths in this repo are already hardened; do not re-report those.

YOUR ASSIGNED SURFACE (do not go outside it):
1. src/Teleframe/Store/Backup/TemporalBackupScheduler.php (find it; it may be in Store/Backup/)
2. src/Teleframe/Store/Backup/BackupScheduleSpec.php
3. src/Laravel/Console/TstoreCommand.php — ONLY the `schedules` action (~line 421), the `schedule` action (~line 648), `armBackupSchedules()` (~line 701), and `work()` (~line 368)
4. src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php
5. src/Laravel/StoreBackupServiceProvider.php — only the parts binding BackupSupport::SCHEDULER_KEY / SCHEDULES_KEY / the watchdog, and how driver 'null' vs 'temporal' is resolved

SPECIFIC THREAD TO PROVE OR DISPROVE (this is the priority):
In src/Laravel/Console/TstoreCommand.php the `armBackupSchedules()` method builds report rows like:
    $rows[] = [ 'schedule' => $id, 'activity' => ..., 'interval_seconds' => ..., 'status' => (string) ($status[$id] ?? 'not reported by the publisher') ];
then unconditionally prints:
    $this->info(count($rows).' backup schedule(s) handed to '.BackupSupport::SCHEDULES_KEY.' — re-running --install refreshes the same ids, it never stacks them.');
and `schedule()` returns self::SUCCESS.

Question A: If `$scheduler->install()` returns an EMPTY array (or omits an id), does the command still print the "N backup schedule(s) handed to ..." success line and exit SUCCESS? Trace whether any guard prevents this.
Question B: What does TemporalBackupScheduler::install() actually return when the bound publisher is NullSchedulePublisher (returns per-id 'skipped (null schedule driver)')? Is the per-row status text LOUD about it (names that nothing was armed), or does the unconditional final "handed to" line launder a no-op into apparent success?
Question C: Can any collaborator of TemporalBackupScheduler::install() (publisher, client, watchdog) be a null/stub that makes install() report success with nothing armed?

Also check whether the `schedules` action and `work()` action print any success/exit-0 line that could be reached without doing real work.

METHOD: read the code. Quote REAL code with REAL line numbers. Do not invent line numbers — re-read the file if unsure. For every claim state VERIFIED (you read the code and can quote it) or UNVERIFIED.

RETURN, concisely:
- A table: each action/method -> LOUD-UNCONFIGURED / SILENT-GREEN / REAL (does real work)
- For each SILENT-GREEN: file:line, the falsifiable one-sentence claim, the exact code quoted as evidence, and the minimal fix.
- Explicitly list what you checked and found to be correctly loud (so it is not re-audited).
Do not pad. If you find nothing silent, say so plainly.

I'll start by locating and reading the assigned files.

## Verdict: **no SILENT-GREEN found on the assigned surface.**

The specific thread is **disproven**. `armBackupSchedules()` and `schedules()` both print a per-row table *unconditionally and before* the summary line, and every in-tree publisher writes its real per-id outcome into that table — including the no-op outcome. The failure is never silent.

---

## Table

| Action / method | File:line | Verdict |
| --- | --- | --- |
| `TemporalBackupScheduler::install()` | `Store/Backup/TemporalBackupScheduler.php:65-68` | REAL — straight pass-through, no swallow |
| `BackupScheduleSpec::installSpec()` | `Store/Backup/BackupScheduleSpec.php:51-65` | REAL (pure data, deterministic ids) |
| `BackupScheduleSpec::watchdogInterval()` | `:71-74` | REAL (pure arithmetic) |
| `BackupScheduleSpec::describe()` | `:81-89` | **LOUD posture, but names a non-existent key** (see finding2) |
| `StoreMaintenanceScheduleSpec::describe()` | `Store/Schedules/StoreMaintenanceScheduleSpec.php:155-166` | LOUD-UNCONFIGURED — names `teleframe.tstore.schedules=temporal` + exact command |
| `NullSchedulePublisher::install()` | `Store/Schedules/NullSchedulePublisher.php:16-24` | LOUD — per-id `'skipped (null schedule driver)'` |
| `NullSchedulePublisher::describe()` | `:62-77` | LOUD — "Nothing is scheduled — no job will fire." |
| `schedules()` no `--install` | `Console/TstoreCommand.php:428-433` | REAL (describe-only, explicitly) |
| `schedules()` cadence guard | `:439-445` | LOUD-UNCONFIGURED → `FAILURE`, non-positive cadence |
| `schedules()` `--install` | `:452-468` | REAL + LOUD per-row (see below) |
| `schedule()` | `:648-689` | REAL + LOUD |
| `armBackupSchedules()` | `:701-726` | REAL + LOUD per-row; missing-seam → `RuntimeException` → `FAILURE` |
| `work()` | `:368-383` | REAL / LOUD-UNCONFIGURED (sync driver → names it + how to fix) |
| `registerWatchdog()` | `Laravel/StoreBackupServiceProvider.php:201-234` | silent `null` on `Throwable` — but every assigned-surface consumer prints loudly |
| `registerSchedules()` driver resolution | `:387-454` | LOUD — unknown driver → `RuntimeException`; `'temporal'` with no client → refuses |
| `registerScheduler()` | `:534-545` | REAL |

---

## Answers to A / B / C

**Question A — empty array / omitted id. VERIFIED: no guard exists, but it cannot be silent.**

`armBackupSchedules()` builds `$rows` from `$this->scheduleSpec()->installSpec()` (line 714), **not** from `$status`. So `count($rows)` is always 2, and the summary at 724-725 always says "2 backup schedule(s) handed to". **That count is spec-derived and does not reflect what was armed.** However, the *same* method prints the table first, and every id absent from `$status` renders the literal string `'not reported by the publisher'` (line 719). An empty return array therefore produces two visible rows saying nothing was reported. The failure is loud; only the *count* is unearned.

The same shape holds for `schedules()` at `:455-466`.

**Question B — NullSchedulePublisher. VERIFIED: LOUD, not laundered.**

`NullSchedulePublisher::install()` returns `['backup-dump' => 'skipped (null schedule driver)', 'backup-watchdog-check' => 'skipped (null schedule driver)']`. `armBackupSchedules()` prints both of those strings in the `status` column at line 722, immediately above the "handed to" line. The no-op is named in the same breath. The docblock claim at `:417-419` ("a visible no-op, never a false success") is accurate.

The one real blemish: the summary says "handed to `teleclient.store.backup.schedules`" when zero were armed. "Handed to" is literally true (the payload was handed to the seam), so this is wording, not a false green.

**Question C — null/stub collaborator. VERIFIED: no.**

- Publisher: `private readonly SchedulePublisher $publisher` — non-nullable, non-nullable-typed (`TemporalBackupScheduler.php:52`). Cannot be null; a bad type is a `TypeError`.
- `SCHEDULER_KEY` → `$app->make(SCHEDULES_KEY)` (`StoreBackupServiceProvider.php:541`), and that key never resolves to null: `'null'` → `NullSchedulePublisher` (loud status), `'temporal'` → `TemporalSchedulePublisher` with a client from `TemporalClientResolver`, which **never returns null** (`TemporalClientResolver.php:98` throws), anything else → `RuntimeException` (`:450-452`).
- `TemporalSchedulePublisher::install()` throws on a null client (`:134-136`) and its one-shot fallback says `"started ONCE, not recurring"` (`:190-192`) — loud, not a success claim.
- Watchdog is **not** a collaborator of `install()`; it is read separately at `:672` and reported loudly.

---

## Findings worth fixing (neither is a SILENT-GREEN)

**1. The summary count is derived from the spec, not the outcome — `src/Laravel/Console/TstoreCommand.php:724` (and `:465`).**

Falsifiable claim: *`teleframe:tstore schedule --install` prints "N schedule(s) handed to …" where N is `count($spec->installSpec())` and is therefore independent of how many were armed — 0 armed still prints "2".*

```php
713:        $rows = [];
714:        foreach ($this->scheduleSpec()->installSpec() as $id => $payload) {
...
724:        $this->info(count($rows).' backup schedule(s) handed to '.BackupSupport::SCHEDULES_KEY
725:            .' — re-running --install refreshes the same ids, it never stacks them.');
```

Not silent (the table above it is honest), so it does not meet the defect bar — but the line reads as a success claim. Minimal fix: count entries whose status is not `'skipped (null schedule driver)'` / `'not reported by the publisher'`, or drop the count: `$this->info('Backup schedule payload handed to '.BackupSupport::SCHEDULES_KEY.'; see the status column above.')`.

**2. `BackupScheduleSpec::describe()` tells the operator to set a key that does not exist — `src/Teleframe/Store/Backup/BackupScheduleSpec.php:86`.**

```php
85:        return "Schedule driver: null. Store backup schedules are off.\n"
86:            .'Set teleclient.store.backup.schedules=temporal (Temporal at '.$dsn
87:            .", namespace default) to enable the daily dump + watchdog no-show check.\n"
```

`teleclient.store.backup.schedules` is the **container** key (`BackupSupport.php:50`), not a config key. The config key actually read is `teleframe.store.backup.schedule.publisher` (`StoreBackupServiceProvider.php:398`), env `TELEFRAME_STORE_BACKUP_SCHEDULES`. Verified: `grep -rn "backup.schedules" src/Laravel/config/` returns no match, and no `get('teleclient.store.backup.schedules')` exists. This text is printed unconditionally by `schedule()` at `:651`, and `NullSchedulePublisher`'s own docblock (`:29-38`) calls that exact failure "the dead-config failure in its worst shape, and it was printed by the very class that means 'off'". It survived the fix in the sibling class. `tests/Store/SchedulePublisherDescriptionTest.php` has **0** occurrences of `BackupScheduleSpec`, so its key-extraction gate does not cover this string; `tests/Store/Backup/BackupScheduleSpecTest.php:75` currently *pins the wrong key*.

Minimal fix: change line 86 to `teleframe.store.backup.schedule.publisher=temporal (plus …schedule.dsn and …schedule.task_queue)`, and update `BackupScheduleSpecTest::test_describe_mentions_null_publisher_and_temporal_switch_path`. Extend `SchedulePublisherDescriptionTest` to cover this describe() too.

---

## Checked and found correctly loud — do not re-audit

- **Missing scheduler seam** → `armBackupSchedules():703-709` throws; caught at `handle():111-115` → `error()` + `FAILURE`.
- **Non-positive cadence** on `schedules --install` → `:440-444` `FAILURE`; `StoreMaintenanceScheduleSpec` ctor also throws (`:103-110`).
- **Wrong container type** on `teleclient.tstore.schedules` → `:424-426` throws.
- **Unknown driver** (`backup`) → `StoreBackupServiceProvider.php:450-452`; **unknown driver** (`tstore`) → `TeleframeServiceProvider.php:832-834`.
- **`'temporal'` with no SDK and no host client** → `TemporalClientResolver.php:98` throws by name; never degrades to null publisher.
- **`TemporalSchedulePublisher` with null client** → `:134-136` throws with `missingClientMessage()`.
- **One-shot client under a cadence** → status literally reads `"started ONCE, not recurring"` (`:190-192`).
- **Watchdog seam absent/unbuildable** → `schedule():673-676` prints "no seam bound … heartbeat is not registered" and `SUCCESS` is honest (nothing was claimed).
- **`work()` on the sync driver** → `:372` "Queue driver is sync — nothing to drain. Use put --queued with the amqp driver."
- **`NullSchedulePublisher::describe()`** → "Nothing is scheduled — no job will fire" plus four driver keys, all verified read by a provider.
- **`schedules()` without `--install`** → describe-only by design, both describe()s printed.
- **`SdkTemporalScheduleClient::createOrUpdateSchedule`** → refuses empty id (`:134`) and non-positive interval (`:141-148`); `exists()` rethrows anything that is not `NOT_FOUND` (`:189`) so a broken install cannot be mistaken for a first create.
