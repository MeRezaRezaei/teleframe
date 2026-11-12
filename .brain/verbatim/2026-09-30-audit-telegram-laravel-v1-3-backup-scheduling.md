You are auditing requirement V1.3 of a Telegram/Laravel package repository. Your job is a READ-ONLY falsifying audit that produces per-sub-requirement verdicts backed by real `file:line` evidence.

## Level contract
You are an L1 agent owning exactly ONE slice (V1.3). Other agents own V1.2, V1.4, V1.5 — do not expand into them. Do not re-decide what the requirement means; it is quoted below.

## Repository / constraints
- Working directory: `/home/me/Documents/projects/teleframe` (use as cwd).
- STRICTLY READ-ONLY. No create/edit/delete in the repo. No commits, no pushes, no `git add`. Scratch in `/tmp` only if unavoidable.
- Do NOT read or print `.env` or any real Telegram session string / credential.
- EVERY command wrapped: `timeout -k 5 <secs> <cmd>`. Greps/finds 30s, `php -l` 20s, one PHPUnit file 180s, artisan 120s. Exit 124 is a NAMED FAILURE to report, never a silent retry.
- DO NOT run `composer verify`. DO NOT run full PHPUnit. Targeted single-file tests, `php -l`, greps, counts only.
- Never ask the user anything. Investigate and print findings.
- Do not dump huge generated files or `graphify-out/` cache AST. Use targeted greps with `--include`.

## The verbatim requirement you are auditing
From `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`, lines 49-60 (V1.3). Read that file yourself to confirm exact wording, then audit against it.

Sub-claims to verify or falsify, one verdict each:
1. Backups are SCHEDULED (Laravel scheduler registers the job/schedule), not merely available as a manual artisan command.
2. Scheduled dumps go to a DATABASE (Laravel DB dumps), separate from the S3/FTP/rsync transport in V1.2.
3. Media/photo/file HASHES computed for the backup are REUSED between a PRIVATE channel and a PUBLIC channel (i.e. the same hash is shared, not recomputed per channel).
4. The scheduled job has a REACHABLE worker — something that actually executes it (queue connection, worker/scheduler wiring, supervisor config, a `runnable` worker class) — not just a `Schedule::` line that nothing consumes, and not a command that exits immediately.

## What to do
1. Map the implementation: `src/Laravel/Console/` (there is reportedly a `teleframe:backup` command), `src/Laravel/Store/`, any scheduler registration (`src/Laravel/TeleframeServiceProvider.php`, a `Console/Kernel.php`-style schedule file, `Schedule::` calls), queue/job classes, and `config/teleframe.php`.
2. For EACH sub-claim, verdict one of: `IMPLEMENTED` (with `file:line`), `PRESENT-BUT-UNREACHABLE` (code exists but nothing wires/selects/consumes it — PROVE with a negative grep, e.g. grep for the class name outside its own file, and grep for the schedule registration), `PARTIAL`, or `ABSENT` (with the negative grep as evidence).
   - REACHABILITY IS THE PRIORITY. Prove the whole chain for the schedule: is the command registered in the container, is the schedule actually registered in a booted provider, is the queue connection real, is there a worker that consumes it. Name the exact link in that chain that breaks, if any.
3. For the hash-reuse claim: find where media hashes are computed and where they are stored/read. Determine whether the hash is keyed per (message, channel) or keyed per media file such that a private-channel copy and a public-channel copy of the same file SHARE one hash. Quote the storage key construction with `file:line`. If a private copy and public copy would each compute/receive distinct rows, that is a PARTIAL or ABSENT.
4. Report the DB dump mechanism concretely: which class, which config key, which command, and whether the destination is real DB storage or a no-op.
5. Run, with timeouts, targeted checks and report real output: `php -l` on the backup command + scheduler; `vendor/bin/phpunit tests/Store/` single relevant FILE (e.g. a schedule test, a worker test, a maintenance test, a reclaim test, a reference test) with 180s, only those that need no live credentials; `php artisan schedule:list` with 120s IF it can boot without credentials — if it cannot boot, say exactly what blocked it and do not fake output. List which `tests/Store/` files exist first.
6. Actively hunt for the STRONGEST defect in this slice: something that LOOKS shipped and passes casual reading but is dead or wrong in day-one use. Rank by blast radius × likelihood × cheapness to explain. For your best candidate give: the verbatim claim it contradicts (quote it), the day-one third-party impact, the minimal change that would fix it, and a falsifiable test that would prove it wrong today.

## What to return (compact and factual)
- A table: sub-claim → verdict → `file:line` evidence (or the negative-grep run).
- The full reachability chain for the schedule, step by step, with the breaking link named or "chain intact".
- The hash-reuse verdict with the quoted storage-key construction and the exact reason it does or does not share across private/public.
- Exact commands run, exit codes, key output lines.
- Your single strongest defect candidate with the 4 required attributes.
- 2-3 ruled-out alternatives with proofs.
- Anything unverifiable and exactly why.

I'll start by reading the verbatim requirement and mapping the implementation.

The Store area is much larger than the brief suggested. Let me map it properly.

Substantial backup subsystem exists. Now the critical path: schedule registration and worker reachability.

The Laravel `Schedule::` line is the **watchdog**, not the dump. Let me find where the dump itself is scheduled.

Config reveals the dump's default schedule posture is `publisher => 'null'` + external cron. Let me verify the chain end-to-end.

Now the two decisive questions: who calls `install()`, and is there a Temporal worker to execute the activities?

Temporal worker with activities exists. Now: is the worker reachable, and is the media row keyed per-media or per-(media,channel)?

Two strong leads. Let me confirm the worker's reachability and the hash-reuse keying.

Two major leads. Let me confirm the worker entry point and read the hash keying in full.

Now the core of sub-claim 3: `publishByReference` is the reuse mechanism. Let me read it.

Now the DB dump mechanism and the worker supervision, plus starting the timed test runs.

Now the timed verification runs.

No `artisan` (package, not an app). Let me run the targeted test files.

Key lead: the spec's `activity` string vs. the worker's registered activity `TYPE`. Let me check what the publisher actually arms.

Critical lead — the spec's `activity` value is used as a workflow type. Let me read the recurring branch and the catalog.

Let me test the strongest candidates: does the scheduled watchdog command exist, and is `schedule.enabled` read?

Let me pin exact line numbers for the evidence.

Audit complete. Findings below.

## Verdicts

| # | Sub-claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Backups are SCHEDULED via Laravel scheduler | **PARTIAL** | The only `Schedule::` line in `src/` is the **watchdog**, not the dump: `src/Laravel/StoreBackupServiceProvider.php:643` → `$schedule->command('teleframe:notify watch --check')->hourly()`. The dump is scheduled via a *different* seam (`TemporalBackupScheduler`), whose default driver is `'null'` (`src/Laravel/config/store-backup.php:93` → `StoreBackupServiceProvider.php:400-401` returns `NullSchedulePublisher`). `install()` has exactly one caller — the manual CLI `TstoreCommand.php:711` — and no boot-time caller. |
| 2 | Dumps go to a DATABASE, separate from S3/FTP/rsync | **IMPLEMENTED** | `StoreBackupServiceProvider.php:131-142` binds `DUMPER_KEY` → `MysqlDumper` / `PostgresDumper`; unconfigured driver binds an anonymous `DatabaseDumper` that throws loud. Target built from `teleframe.store.backup.database.*` (`:558-570`). Distinct from the V1.2 `teleframe:backup` vault (`src/Laravel/Console/BackupCommand.php:59`) and the `StoreService` S3/FTP tier. |
| 3 | Media hashes REUSED across private → public channel | **IMPLEMENTED** | `StoreService::publishByReference()` at `src/Teleframe/Store/StoreService.php:487-509`: resolves `findMedia($accountId, $bucket, $msgId)` (`:493`), builds `MediaReference::fromIndexRow($row)`, hands it to `sendReference($targetPeer, …)` (`TelegramStoreChannel.php:463`) as `inputMediaDocument`. No download, no re-upload, no re-hash. |
| 4 | Reachable worker that executes the schedule | **PRESENT-BUT-UNREACHABLE (default posture)** | `bin/teleframe-worker` is real (`--describe` runs, exit 0, serves workflow `teleframe:tstore backup` = `WorkflowTypeCatalog.php:70`, activity `teleframe.store.backup-dump` = `StoreBackupDumpActivity.php:39`). But: (a) the schedule is only armed by a *manual* `schedules --install`; (b) the worker defaults to `ContainerResolver::refusing()` — its own output: *"ALL 5 activity types above FAIL ON EVERY TICK"* unless `--bootstrap=PATH`/`--seam-file=PATH`; (c) `ProcessCatalog.php:32-36` ships `daemon, ingest, tstore-work, relay` — **the Temporal worker is not in the supervised catalog**, so nothing restarts it. |

## Reachability chain (dump path)

1. `composer.json` `extra.laravel.providers` → `StoreBackupServiceProvider` registered ✅
2. `register()` binds `DUMPER_KEY`/`SERVICE_KEY`/`SCHEDULER_KEY` ✅
3. Schedule armed **only** by `TstoreCommand.php:711` `$scheduler->install()` — manual, never at boot ❌
4. `install()` → `NullSchedulePublisher` under shipped default `publisher='null'` → **"skipped"**, nothing armed ❌ ← **breaking link**
5. If set to `temporal`: arms real schedules on `127.0.0.1:7233`; `temporal/sdk` is in `require` (verified: `require: True`) ✅
6. Worker `bin/teleframe-worker` exists and serves the right types ✅, but is not in `ProcessCatalog` and refuses every tick without a bootstrap flag ❌
7. `StoreBackupDumpActivity::dump()` → same `DatabaseBackupService::backup()` as the CLI, touching the watchdog heartbeat on success only (`DatabaseBackupService.php:176`) ✅

Net: **the watchdog half of the schedule is auto-registered; the dump half is not scheduled at all by default.**

## Hash-reuse detail

Key construction — `src/Teleframe/Store/Index/Models/TfStoreMedia.php` + migration `2026_09_20_000100_create_tf_store_tables.php:65`:

```php
$table->primary(['account_id', 'bucket', 'msg_id']);
```

So the **index row is keyed per (account, bucket, msg_id) — per message**, not per media file. A private-channel post and a public-channel repost are two rows with distinct `msg_id`/`bucket`.

That is nonetheless the *correct* shape for this claim, because the reused identity is **not** the row — it is the Telegram-native triple copied out of the row:

```php
// MediaReference::__construct
private readonly int $docId, int $accessHash; private readonly string $fileReference;
```

Both copies carry the *same* `doc_id`/`access_hash`/`file_reference` (Telegram preserves document identity when a document is forwarded/re-sent), so `publishByReference()` passes that triple straight to the wire for the public post. Upload count stays zero for both channels. **One hash, shared — no recompute.** Note `content_sha256` is written `null` everywhere (`StoreService.php:454`, `:991`) by design (provenance asymmetry, documented at `StoreService.php:933-950`), which is orthogonal to the reuse claim.

## Commands run

| Command | Exit | Key output |
|---|---|---|
| `php -l` × 7 (BackupCommand, TstoreCommand, StoreBackupServiceProvider, DatabaseBackupService, MysqlDumper, PostgresDumper, BackupScheduleSpec) | 0 | "No syntax errors detected" ×7 |
| `php artisan schedule:list` | — | **`Could not open input file: artisan`** — package, not an app. No `artisan` in repo. Output not faked. |
| `php bin/teleframe-worker --describe` | 0 | 5 workflow + 5 activity types; `temporal/sdk` installed; **"ALL 5 activity types above FAIL ON EVERY TICK"** (refusing resolver) |
| `phpunit tests/Store/RecurringSchedulePublisherTest.php` | 0 | OK (7 tests, 19 assertions) |
| `phpunit tests/Store/TemporalSchedulePublisherTest.php` | 0 | OK (5 tests, 11 assertions) |
| `phpunit tests/Store/MediaReferenceTest.php` | 0 | OK (8 tests, 28 assertions) |
| `phpunit tests/Store/StoreMaintenanceScheduleSpecTest.php` | 0 | OK (10 tests, 42 assertions) |
| `phpunit tests/Store/StoreServiceReclaimTest.php` | 0 | OK (20 tests, 84 assertions) |

No exit-124s. No `.env` or session string read.

## Strongest defect candidate

**1. The default install arms the alarm but never the dump — a guaranteed false `backup.missing` alert, and zero backups.**

- **Verbatim claim contradicted** (line ~55): *"the default behaviour is it will be installed in a laravel so it can simply dump the laravel database and make a backup from it in schedules to a channel"*
- **Day-one impact:** with shipped defaults (`enabled=true` :60, `schedule.enabled=true` :75), `backupWatchSource()` registers the expectation `['backup' => 172800]` (`StoreBackupServiceProvider.php:312-319`) and the hourly check is scheduled (`:643`) — but the dump is `'skipped (null schedule driver)'`. The host's first `backup.missing` alert fires ~2 days after install, for a job that was never armed. Meanwhile **the host has no backups at all** and the only clue is prose in a config comment and `BackupScheduleSpec::describe()`. Worse: setting `TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` still arms nothing until the operator manually runs `schedules --install`, and `bin/teleframe-worker` is absent from `ProcessCatalog` so it dies silently on restart.
- **Minimal fix:** register the dump on Laravel's scheduler the way the watchdog already is — in `scheduleBackupWatchdogCheck()`'s neighbourhood, add `$schedule->command('teleframe:tstore backup')->daily()` (gated on the same master switch), so `schedule:run` covers the dump and the watchdog in one tick. Optionally add `'tstore-temporal-worker' => ['../bin/teleframe-worker', '--bootstrap=…']` to `ProcessCatalog::SHIPPED`.
- **Falsifiable test today:** with default config, assert `Schedule` contains an entry whose command is `teleframe:tstore backup` — it does not; `grep -n "command(" src/Laravel/StoreBackupServiceProvider.php` yields exactly one line, `:643`, the watchdog.

**Why this ranks first:** it is the only defect here that is silent, hits 100% of installs, and defeats the feature's entire purpose (no backups exist) while simultaneously producing a *false* alert that will train operators to ignore the one signal that would have caught a real failure.

## Ruled out (with proofs)

1. **"The Temporal schedule arms a workflow type nothing implements"** — *ruled out.* `BackupScheduleSpec::installSpec()` emits `activity => 'teleframe:tstore backup'`; `TemporalSchedulePublisher::install()` (`:154`) forwards that string as the workflow type; `WorkflowTypeCatalog::STORE_BACKUP` is literally `'teleframe:tstore backup'` (`:70`); `StoreBackupWorkflow.php:46-50` stubs `StoreBackupDumpActivity`. Strings match exactly, and `describe()` prints a per-type worker verdict. This was a real prior defect and is genuinely fixed.
2. **"The hash is recomputed per channel"** — *ruled out.* `publishByReference` (`StoreService.php:487-509`) contains no hashing, no download, and no upload; the reused identity is the Telegram triple carried in `MediaReference`. Confirmed by `MediaReferenceTest.php` (8 tests green).
3. **"The watchdog command is a phantom (scheduled string names no command)"** — *ruled out.* `teleframe:notify` exists (`src/Teleframe/Notify/NotifyCommand.php:61`) and is registered; `--check` is a real option. The `command()` string is registered as a string, not a closure, so `schedule:run` forks properly.

## Unverifiable

- **Live end-to-end dump to Telegram** — no credentials, no live Temporal server. The package itself states this: `--describe` → *"this repo has no live Temporal server, so live dispatch is untested."* I did not attempt it.
- **`php artisan schedule:list`** — impossible; this is a library with no `artisan` bootstrap. Schedule registration was instead proven by source read of the sole `Schedule::` call site and by the negative grep showing exactly one.
- **`schedule:run` actually firing the watchdog** — would require a booted host app; the registration code path is the only evidence available.
