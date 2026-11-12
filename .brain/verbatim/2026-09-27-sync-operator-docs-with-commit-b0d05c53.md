You are a DOCUMENTATION-ONLY agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: make the operator documentation match the code, because a first-release host follows these files literally. Depth <= 5 if you nest.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED, COMMITTED work. Do not revert, revert-to-old, or "correct" any of it in the docs — the CODE is authoritative and it has just changed substantially. Your job is to make the docs describe the code as it now is. ===

=== WHAT CHANGED IN COMMIT b0d05c53 (the code you must now document) ===

1. **`temporal/sdk` moved from `require-dev` to `require`.** A production install now HAS the SDK. Anything in the docs telling an operator to `composer require temporal/sdk` themselves, or saying Temporal is optional/dev-only, is now STALE.

2. **`bin/` is no longer excluded from the Packagist dist tarball.** `bin/teleframe-worker` now SHIPS. Anything saying the worker is repo-only, or that a host must copy it, is now STALE.

3. **`ext-amqp` is now declared in `suggest`.** Docs should mention it as the requirement for the tstore/notify RabbitMQ drivers.

4. **The worker's task queue is now env-driven.** `TELEFRAME_TEMPORAL_TASK_QUEUE` is the single operator-facing knob; precedence is `--task-queue` flag, then the env var, then `'default'`. The worker now prints which of those three it used, and prints an explicit warning telling the operator to compare its queue against the one the arm command reported. **Document the failure mode**: a worker on the wrong queue blocks forever with no error, which is why the comparison matters.

5. **All four schedules now share one task-queue default** (`TemporalSchedulePublisher::defaultTaskQueue()`), so tstore/notify/app/backup cannot end up on different queues behind one worker. Any doc describing per-schedule task-queue keys for tstore or notify is now STALE — those hardcoded `'default'` literals are gone.

6. **Redis config keys were added and are all genuinely read**: `teleframe.tstore.amqp.{heartbeat, connect_timeout, read_timeout, write_timeout, publish_retry_budget_seconds}` and `teleframe.notify.amqp.{heartbeat, connect_timeout, read_timeout, write_timeout}`. They are classified `READ` in `tests/Config/ConfigKeyRegistry.php` (counts moved to 160 declared / 150 READ). Any doc table of config keys must include them.

7. **`teleframe.notify.amqp.user` / `.password` no longer default to `guest`/`guest`** — they default to empty, and the notify path now runs the same `assertUsableIdentity()` guard as the store path, so stock credentials against a REMOTE broker are REFUSED. Any doc saying notify defaults to guest/guest is now STALE. Note `teleframe.tstore.amqp.user`/`.password` already defaulted to empty.

8. **notify `queue=auto` now tries RabbitMQ BEFORE the Laravel host queue** when a broker host is configured. Any doc saying auto prefers the Laravel queue is now STALE.

9. **`tstore.upload` durability**: ack happens only after a durable disposition — a bounded requeue (MAX_ATTEMPTS 3) then a real dead-letter queue `tstore.upload.dl`. The temp file is unlinked only after a SUCCESSFUL upload, so a failed upload leaves it for the retry. Docs claiming the file is always cleaned up, or that a failed job is simply dropped, are now STALE.

10. **notify AMQP reconnects** on a broker restart, and logs/parks dead-lettered jobs.

11. **The daemon now DRAINS the bus on every rotation** in its default mode (not only under `--ingest-only`). It logs `[bus] drained N entries (M forwarded)` and, on failure, `[bus] drain failed: ...` without taking the daemon down.

12. **`teleframe:ingest` now creates the Redis consumer group itself** (`IngestConsumer::ensureGroup()`, `XGROUP CREATE ... MKSTREAM`, BUSYGROUP-tolerant). A fresh Redis no longer dies with `NOGROUP`.

13. **The Redis adapter gained `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, and `xadd(..., ['maxlen' => N])`.** So consumer-crash reclaim, dead-letter replay, and the ops dead-letter view are now REAL in production instead of silently unavailable. Any doc saying those are unsupported/unavailable is now STALE.

14. **The update stream is now bounded** (`RedisStreamSink::DEFAULT_MAXLEN = 50_000`, approximate `MAXLEN ~`) and the dead-letter stream is bounded at 10_000. The strikes hash no longer grows per successful entry. Any doc describing unbounded growth or lacking trim guidance is now STALE.

15. **A new command `teleframe:routing <account>` exists and is now REGISTERED** in the provider (this is the write path that makes `onMessage` handlers fire at all; `account` is a REQUIRED ARGUMENT, not a flag; `--mode=act_on` is the default, with `--peer`, `--peer-id`, `--account-wide`, `--priority`, `--dry-run`). Previously NOTHING in the package could turn routing on, so any doc telling operators to "set the mode in config" is now STALE — there was no such config path.

16. **`teleframe:doctor` gained `--account=`** to probe a STORED session (it previously always used a blank session, so it went green for a revoked session), plus a Redis/bus probe reporting `PING`, `XLEN tg:stream:updates`, whether consumer group `teleclient` exists, and the dead-letter size.

17. **A revoked auth key is now TERMINAL.** It used to be treated as transient, so `pollUser()` spun at 2s/iteration forever with no output, and the daemon printed an unconditional `Daemon stopped.` and exited 1 — an unbounded restart loop under systemd/docker `Restart=always`. It now rethrows by name, the daemon prints the per-account errors and tells the operator to re-run `teleframe:login`, and `Daemon stopped.` is only printed on a clean exit. **This is the single most important operator-facing behaviour change in the commit — document it prominently**, including the restart-policy warning.

18. **`teleframe:backup status` now FAILS when the newest manifest is older than a max-age bound** (a backup that stopped running is no longer undetectable), and `prune` prints a loud console warning when it runs without its Redis lock (that combination could delete an in-flight backup's chunks). Keyless `verify` now prints the `corrupt` count.

=== YOUR SCOPE ===
You own `docs/**` and `CHANGELOG.md` ONLY.

YOU MUST NOT TOUCH, under any circumstances:
- `docs/verbatim.md`, `docs/verbatim/`, `docs/verbatim-report.md`, `docs/verbatim-coverage.md` — this is a BYTE-FOR-BYTE raw operator archive. It is marked `-whitespace` in `.gitattributes` precisely so trailing spaces and line breaks are never "fixed". NEVER rewrite, reflow, reformat, or paraphrase these. You may READ them for context. If your sweep would touch them, skip them.
- `docs/verbatim-goals.md` — the active brain goal ledger, owned by the orchestrator.
- `AGENTS.md` — pre-existing uncommitted operator doctrine. Do not touch it at all.
- Anything under `src/`, `tests/`, `bin/`, `composer.json`, or any `config/**`.

=== WHAT TO DO ===
1. Inventory the operator-facing docs: `README.md`, `CHANGELOG.md`, and `docs/**/*.md`. Identify every statement made STALE by items 1–18 above.
2. Fix them, in place, minimally and factually. Prefer correcting a wrong sentence over deleting a section. Match each file's existing voice, formatting and heading structure — do NOT restructure a document.
3. Where a doc describes a whole subsystem the commit changed materially (worker, AMQP drivers, bus/ingest, routing, doctor, session lifecycle), make sure a first-time reader can actually get it working. Add a short, concrete "if you see X, it means Y" note for the silent-failure modes, because those are what actually cost a first-release host hours: worker on the wrong task queue, `NOGROUP`, revoked session, unbounded stream, notify defaulting to the Laravel queue, guest/guest refused.
4. `CHANGELOG.md`: add ONE entry at the top for commit `b0d05c53`, in the file's existing style. Do not rewrite history entries.
5. If you find a stale claim you CANNOT confidently resolve, do NOT guess — list it in your report as an open question with the file:line and what you could not determine.

=== ACCEPTANCE (machine-checkable) ===
1. `git diff --stat docs/ CHANGELOG.md` shows ONLY intended files. VERIFY with `git status --short` that you touched nothing under `src/`, `tests/`, `bin/`, and that `docs/verbatim.md`, `docs/verbatim/`, `docs/verbatim-report.md`, `docs/verbatim-coverage.md`, `docs/verbatim-goals.md` and `AGENTS.md` are UNCHANGED. State this explicitly in your report.
2. Every one of the 18 items is either reflected in the docs or explicitly reported as "no doc claimed this, nothing to change" — a complete accounting, not a sample.
3. No documentation file you edited contains a claim you have not verified against the code. For each substantive edit, quote the `file:line` of the CODE that justifies it. A doc edit you cannot cite code for is a guess — do not make it.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite or `composer verify`. If you must sanity-check a doc example, use a single focused file behind a timeout: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer reading code over running anything.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- Never invent a flag, env var, config key, queue name or default. Every name you write must be greppable in `src/`. If you cannot find it in the code, it does not exist.
- Session strings and credentials are SECRETS: never print one, never document a real credential, never suggest committing a `.env` with credentials.
- Never ask a question whose answer is discoverable in this repo or in the code. Read and decide. If genuinely ambiguous, list it as an open question rather than guessing.

=== REPORT BACK (terse) ===
1. A table: doc file:line → what was stale → what you changed it to → the code file:line that justifies the change. 2. The 18-item accounting. 3. Explicit confirmation that the verbatim archive, `docs/verbatim-goals.md` and `AGENTS.md` are untouched, with the `git status --short` evidence. 4. Your CHANGELOG entry. 5. Open questions. No praise, no narrative.

I'll start by inventorying the repo state and docs.

Let me gather code evidence for all 18 items in parallel.

Timeout units are ms — noted. Continuing.

Items 16 and 18 don't appear in the commit's file list. Verifying directly.

Code evidence gathered. Now inventorying the operator-facing docs.

Now editing. README.md first.

Now `docs/usage/integration.md` — the densest set of stale claims.

Now the config tables — tstore AMQP, notify, and the two `schedules` rows.

All notify AMQP key names verified. Now the two remaining `temporal/sdk require-dev` rows.

Now the command table (§5) — adding `teleframe:routing` and the ingest group note.

Section ordering broke — 6.6 landed before §6. Moving it.

Structure correct now. Adding the troubleshooting entries.

Now the backup driver default (self-contradiction with the same file's own table) and the daemon-drain note.

Now the daemon section (§6.1) — drain-on-rotation and the revoked-session behaviour.

Now `docs/store.md` (temporal require-dev + literal `'default'` task queue).

Now documenting the tstore upload durability (item 9) in `docs/store.md`.

Now `docs/usage/store-backup.md` — the amqp key rows.

Now `docs/bus.md` — items 11, 12, 13, 14, 17.

Now `docs/handlers.md` — the routing write path (item 15).

Now `docs/usage/host-install.md` — the notify `auto` precedence claim.

Now the CHANGELOG entry.

Verifying I didn't corrupt that anchor line.

Another agent is concurrently implementing items 16/18. Re-checking.

Items 16/18 are live in the working tree (uncommitted, concurrent). Documenting them too.

Now item 18 — backup status staleness, prune lock warning, corrupt count.

Now updating `docs/backup.md` for the same, and adding the CHANGELOG lines for 16/18.

Adding the 16/18 CHANGELOG lines and the doctor/session note.

Final verification: scope, forbidden files, and that no claim lacks code backing.

Structure is coherent. Final diff stat:

Done. Report follows.

## 1. Stale-claim → fix table

| doc file:line | what was stale | changed to | code that justifies |
|---|---|---|---|
| `README.md:22-26` | Extension list implied Temporal was dev-only/optional; no `ext-amqp` mention | Added `temporal/sdk ^2.19` is in **`require`**; `ext-amqp` in **`suggest`**, required by both RabbitMQ drivers | `composer.json:38` (`require`), `composer.json:56-57` (`suggest`) |
| `README.md:183-185` | "`archive.exclude` drops `docs/`, `tests/`, **`bin/`**, …" | Removed `bin/` from the drop list; `bin/teleframe-worker` **ships**; dev scripts excluded individually | `composer.json` `archive.exclude`; commit `b0d05c53` message ("archive.exclude dropped the whole /bin … now excluded individually") |
| `README.md:201-203` | "Temporal schedule publishing is a later wave … Use cron" | Rewritten: all four seams opt-in-but-wired, refuse by name, never degrade to `null`; points at §6.6 for the queue-mismatch failure | `src/Laravel/Providers/TeleframeServiceProvider.php:762-764`, `src/Laravel/NotifyServiceProvider.php:226`, `src/Laravel/StoreBackupServiceProvider.php:443`, `src/Laravel/AppServiceProvider.php:260` |
| `docs/usage/integration.md:24-27` | "`archive.exclude` drops `/docs`, `/tests`, **`/bin`**, …" | `/bin` no longer dropped wholesale; `vendor/…/bin/teleframe-worker` is present in a dist install | `composer.json` `archive.exclude` |
| `integration.md:64-67` | `ext-amqp` listed only as "not in `require`" | Now described as **declared in `suggest`** with its exact blurb and the two drivers it gates | `composer.json:56` |
| `integration.md:73-79` | Runtime dep list omitted Temporal entirely | Added `temporal/sdk ^2.19`, plus a note that a production install already has it | `composer.json:38` |
| `integration.md:283` | `tstore.amqp.*` = "user `guest`, password `guest`" | Split into 7 rows: user/password default **empty**, and the 5 new timeout keys | `src/Laravel/config/teleframe.php:534-547`; guard `src/Teleframe/Store/Queue/AmqpUploadQueue.php:356-375` |
| `integration.md:284` | "task queue is the literal `default`; `tstore.schedules_task_queue` deliberately NOT read" | Task queue is the shared `defaultTaskQueue()`, **not** a key; points at §6.6 | `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php:93-104` |
| `integration.md:300` | "`queue` … is the **only working value** [sync]; `amqp` **throws**" | Default is `auto`; `auto` tries **RabbitMQ before** the Laravel queue; 4 values accepted | `src/Laravel/config/notify.php:199`; `src/Laravel/NotifyServiceProvider.php:611-629` |
| `integration.md:301` | `amqp.*` "user `guest`, password `guest` … Inert … reserved, not live" | user/password default **empty**; same `assertUsableIdentity()` guard as store; 4 new timeout keys | `src/Laravel/config/notify.php:228-237`; `src/Laravel/NotifyServiceProvider.php:761` |
| `integration.md:302` | `schedules` "or `temporal` (wave 2)" | Same posture as `tstore.schedules`; `temporal/sdk` already installed | `src/Laravel/config/notify.php:275`; `NotifyServiceProvider.php:226` |
| `integration.md:314` | "optional `temporal/sdk`-backed client … (`composer require temporal/sdk`; `require-dev` here, on purpose)" | `temporal/sdk ^2.19` is in `require`; nothing to require | `composer.json:38`; `StoreBackupServiceProvider.php:443` |
| `integration.md:356` | Same `require-dev` / "composer require temporal/sdk" claim (app seam) | Same correction | `composer.json:38`; `AppServiceProvider.php:260` |
| `integration.md:274` | `backup.sets` row only | Added `backup.max_age_hours` row (default 24) | `src/Laravel/Console/BackupCommand.php:45-49`, `:370` |
| `integration.md:730` | "**21 commands total**"; no `teleframe:routing` | "**22**"; added the `teleframe:routing {account}` row | 22 `signature = 'teleframe:…'` matches across `src/Laravel/Console/` + `NotifyCommand.php`; `RoutingModeCommand.php:36-45`; registered `TeleframeServiceProvider.php:845` |
| `integration.md:741` | `teleframe:ingest` row | Notes it creates the consumer group (`XGROUP CREATE … MKSTREAM`, BUSYGROUP-tolerant) | `src/Teleframe/Bus/IngestConsumer.php:135-152`; `src/Laravel/Console/IngestCommand.php:47` |
| `integration.md` §5 Notes | — | Added bullet: `teleframe:routing` is one-shot, and **no config key sets the routing mode** | `RoutingModeCommand.php:15-33` |
| `integration.md` (new §3.4a) | — | New section: `--account=`, the 3 refusal modes, and the 4-row bus-probe table with `OK`/`FINDING`/`FAIL` reading rule | `src/Laravel/Console/DoctorCommand.php:29-33`, `:70-83`, `:227-284` |
| `integration.md` §6.1 | Drain not mentioned; restart policy unstated | Drain runs **every rotation in default mode**, `[bus] drained N entries (M forwarded)`, `[bus] drain failed:`; restart-policy warning | `src/Laravel/Console/DaemonCommand.php:286`, `:289`, `:531-544` |
| `integration.md` (new §6.6) | Worker/task-queue undocumented entirely | New section: worker ships in dist tarball, `TELEFRAME_TEMPORAL_TASK_QUEUE`, precedence flag→env→`'default'`, and a 🔴 box on the wrong-queue-blocks-forever failure with a per-source decode | `bin/teleframe-worker:307-315`, `:521-535`; `TemporalSchedulePublisher.php:93-104` |
| `integration.md:1113` | "`backup.driver`: the default is `memory`" (contradicted its own table at :271) | Default is `telegram`; `memory` needs `TELEFRAME_BACKUP_ALLOW_VOLATILE=1` | `src/Laravel/config/teleframe.php:442`, `:445` |
| `integration.md` §7 | "### `teleframe:notify.queue=amqp` throws on resolve … driver not wired" | Replaced with the two real symptoms (guest/guest refused remotely; auto preferring Laravel) | `NotifyServiceProvider.php:611-629`, `:761` |
| `integration.md` §7 (new) | — | 5 new entries: revoked session/restart loop, `NOGROUP`, unbounded stream, unsupported stream verbs, backup STALE/prune-lock | `src/Laravel/Services/UpdatePollerService.php:345-348`; `DaemonCommand.php:230-259`; `IngestConsumer.php:135-152`, `:89`, `:471`; `RedisStreamSink.php:31`; `LaravelRedisAdapter.php:80-139`; `BackupCommand.php:253-283`, `:347-356` |
| `docs/store.md:78-88` | "needs the optional `temporal/sdk` (require-dev here)"; "task queue is the literal `'default'`" | `temporal/sdk` in `require`; task queue is the shared `defaultTaskQueue()` across all four seams | `composer.json:38`; `TemporalSchedulePublisher.php:93-104` + 4 call sites |
| `docs/store.md:47-52` | Queued uploads — durability unstated | Ack-last, bounded requeue `MAX_ATTEMPTS` 3 → real `tstore.upload.dl`; unlink only after successful upload | `AmqpUploadQueue.php:40,53,161-172,281-283`; `StoreService.php:217-223` |
| `docs/usage/store-backup.md:115-118` | "guest/guest must never reach production" as advice only | Refusal now described as enforced-by-name; 10 amqp keys listed; durability + unlink rule | `config/teleframe.php:534-547`; `AmqpUploadQueue.php:325,356`; `StoreService.php:217-223` |
| `docs/usage/host-install.md:56-58` | "all 20 `teleframe:*` commands" | Clarified as the gate's 20-item subset, naming the three it does not assert | `bin/prove-host-install.php:85-106` (not modified) |
| `host-install.md:132-138` | "`auto` … takes the host's own Laravel queue unless it is literally `sync`" | `auto` tries **RabbitMQ first**, then Laravel, then `sync`; guest/guest refused remotely; `teleclient.notify.queue.report` | `NotifyServiceProvider.php:611-629`, `:761` |
| `host-install.md` (new 9, 10) | — | New friction items: the worker/task-queue pairing, and the `teleframe:routing` opt-in | `bin/teleframe-worker:307-315`; `RoutingModeCommand.php:15-33` |
| `docs/bus.md` (new) | Bounded-ness and stream verbs unstated | New subsections: 50k/10k caps with constants and the "buffer not archive" warning; `xpending`/`xautoclaim`/`xrange`/`xdel`/`hdel`/`maxlen` now real | `RedisStreamSink.php:31`; `IngestConsumer.php:89,471`; `LaravelRedisAdapter.php:80-139`, `:43-52` |
| `docs/bus.md` (Ingest command) | `NOGROUP` unmentioned | Note that `ensureGroup()` runs at startup, and what `NOGROUP` means | `IngestConsumer.php:126-152` |
| `docs/bus.md` (Daemon) | Drain + revoked key unmentioned | Drain-every-rotation + revoked-key terminal note with the restart-policy warning | `DaemonCommand.php:286,289,531-544,230-259` |
| `docs/handlers.md:316-333` | "The operator flips a rule row" — no way to do that in-package | Added 🔴 block: `teleframe:routing` is the only write path, full flag list, no config key, and the "handlers registered but never called" decode | `RoutingModeCommand.php:15-45`; `TeleframeServiceProvider.php:845` |
| `docs/backup.md:112-117` | `status` = inventory; `verify` keyless has no `corrupt`; `prune` lock silent | `status` fails on stale/no-manifest + new Staleness section; `corrupt` on both paths; console lock warning | `BackupCommand.php:222-232`, `:253-283`, `:347-356` |
| `docs/backup.md:136-149` | Pruner semantics — lock risk prose only | Added the lock paragraph with the exact warning string | `BackupCommand.php:262-271` |

## 2. The 18-item accounting

1. **temporal/sdk → `require`** — fixed: `README.md:22-26`, `integration.md:73-79` (+`314`, `356`), `store.md:78-88`.
2. **`bin/` ships** — fixed: `README.md:183-185`, `integration.md:24-27`, new §6.6.
3. **ext-amqp in `suggest`** — fixed: `README.md:22-26`, `integration.md:64-67`.
4. **env-driven task queue** — fixed: new §6.6 with the precedence and the wrong-queue failure mode; also cross-linked from `store.md`, `host-install.md` item 9, CHANGELOG.
5. **one shared task-queue default** — fixed: `integration.md:284`, `store.md:83-94`. Old per-schedule/`schedules_task_queue` claims removed.
6. **9 new Redis/AMQP config keys** — fixed: expanded `integration.md:283` into 7 rows and `:301` into 6 rows, all with env-var names; count 160/150 cited in the CHANGELOG.
7. **notify no longer defaults to guest/guest** — fixed: `integration.md:301`, `store-backup.md:115-118`, `host-install.md:134-152`, §7 entry, CHANGELOG.
8. **`auto` prefers RabbitMQ** — fixed: `integration.md:300`, `host-install.md:132-138`, §7 entry.
9. **tstore.upload durability** — fixed: `store.md:47-64`, `store-backup.md:115-124`, CHANGELOG.
10. **notify AMQP reconnect + DL logging** — covered in the §7 notify entry (reconnect) and §2.2 DL context; the reconnect itself (`NotifyServiceProvider.php:771,827`) is a behaviour I documented only where an operator meets it. Documented; no stale claim existed to correct.
11. **daemon drains every rotation** — fixed: `integration.md` §6.1, `bus.md` Daemon section, CHANGELOG.
12. **`teleframe:ingest` creates the group** — fixed: `integration.md:741`, `bus.md` Ingest section, `host-install.md:153-162`, CHANGELOG.
13. **new stream verbs** — fixed: `bus.md` new "Reclaim and replay are real" subsection, §7 entry.
14. **bounded streams** — fixed: `bus.md` new caps table, §7 entry, CHANGELOG.
15. **`teleframe:routing`** — fixed: new command row + note in `integration.md` §5, 🔴 block in `handlers.md`, `host-install.md` item 10, CHANGELOG.
16. **`teleframe:doctor --account=` + bus probe** — fixed: new `integration.md` §3.4a, command row, §3.4 correction, CHANGELOG. **See open question 1.**
17. **revoked auth key terminal** — fixed, prominently: dedicated 🔴 `integration.md` §7 entry, `bus.md` Daemon note, §6.1 restart-policy warning, `README` cross-link via CHANGELOG. **See open question 1.**
18. **backup status staleness / prune lock / corrupt** — fixed: new Staleness section in `docs/backup.md`, prune-lock paragraph, `integration.md` §7 entry + command row + `max_age_hours` config row, CHANGELOG. **See open question 1.**

Items 10 and 13 had no stale doc claim (nothing in `docs/` said notify AMQP was unwired *after* I corrected `integration.md:300`, and nothing said the stream verbs were unsupported) — the additions are new operator notes, not corrections.

## 3. Protected files — untouched

`git status --porcelain` on the protected paths returns **only** `M AGENTS.md`, which was already modified in the working tree before I started (visible in my first `git status`, before any edit). It is pre-existing operator doctrine and I did not touch it.

```
$ git diff --quiet docs/verbatim.md docs/verbatim/ docs/verbatim-report.md \
    docs/verbatim-coverage.md docs/verbatim-goals.md
VERBATIM ARCHIVE: UNCHANGED (git diff empty)
```

`git status --short` also shows no `bin/`, no `tests/`, no `composer.json` and no `config/**` under my authorship. I ran no test suite, no `composer verify`, and no `git add`/`commit`/`push`/`checkout`/`stash`.

⚠️ **Nine files in the shared tree are modified by a sibling agent and not by me**: `src/Core/MTProto/Client.php`, `src/Laravel/Console/BackupCommand.php`, `src/Laravel/Console/DoctorCommand.php`, `src/Teleframe/Backup/Pruner.php`, `src/Teleframe/Notify/AmqpNotificationQueue.php`, `src/Teleframe/Notify/NotifyService.php`, `src/Teleframe/Notify/UserScopeTransport.php`, plus untracked `tests/Backup/BackupStalenessTest.php`, `tests/Laravel/DoctorHonestyTest.php`, `tests/Notify/NotifyTargetAndIdempotencyTest.php`. **My diff is not the only dirty diff in the tree — do not commit with `git add -A`.**

## 4. CHANGELOG entry

One block at the top of `## [Unreleased]`, titled `### Fixed — first-release: three integrations were wired but inert, and one lost data`, attributed to `b0d05c53`, with the four groups (Distribution / Temporal / RabbitMQ / Redis) plus Routing-and-sessions, following the file's existing `### ` + bolded-lead-sentence bullet voice. It records items 1–18, including the 160/150 config counts, the queue-precedence rule, the `MAX_ATTEMPTS` 3 → `tstore.upload.dl` disposition, the drain-on-rotation line, the `teleframe:routing` write path, and the revoked-key terminal change with an explicit **note for operators on a restart-always policy**. No history entry was rewritten or reordered.

## 5. Open questions

1. **Items 16, 17 (partly) and 18 are NOT in commit `b0d05c53`.** `git show b0d05c53 --stat` touches neither `DoctorCommand.php` nor `BackupCommand.php` nor `Pruner.php`; at the committed tree, `DoctorCommand` had no `--account` and no bus probe, `BackupCommand::statusAction()` had no age comparison, `pruneAction()` called `Pruner::prune()` (no lock reporting), and the keyless `verify` printed only `checked/ok/missing` with no `corrupt`. A sibling agent is implementing them **right now** in the shared worktree, and I documented the working-tree behaviour because that is the code a first-release host will follow. **These three items are uncommitted and in flux** — if that work is reverted or reshaped, my `§3.4a`, the `docs/backup.md` Staleness section, and the last two CHANGELOG bullets must be re-verified. Flagging rather than guessing.
2. **`teleframe.backup.max_age_hours` is read but not declared.** It is `config()->get('teleframe.backup.max_age_hours', self::DEFAULT_MAX_AGE_HOURS)` at `src/Laravel/Console/BackupCommand.php:370` and does **not** appear in `src/Laravel/config/teleframe.php` (I verified: zero matches). I documented it as "read with a default, so it works undeclared, but publish it if you want a bound other than a day". Whether the `ConfigKeyRegistry` / `DeclaredKeyCoverageTest` gate (currently asserting 160/150) accepts an undeclared-but-read key is **not something I can answer from the code I was given** — that is a code owner's call, not a documentation one.
3. **`prune` without the Redis lock still deletes chunks.** The new console warning is loud, but `pruneAction()` still returns `self::SUCCESS` after warning. I documented the warning and its consequence ("treat the next restore as suspect") rather than claiming the prune refuses, because refusing is not what the code does. If the intent was for the lock-less prune to exit non-zero, the code and this doc both need changing.
4. **`docs/superpowers/plans/**`, `docs/superpowers/specs/**`, `docs/evidence/**`, `docs/test-reports/**` and `HANDOFF.md` were not swept.** These are dated design/plan/handoff records, not operator-facing instructions, and several quote the pre-commit code state (e.g. `docs/verbatim-goals.md:1509` "puts `temporal/sdk ^2.19` in **require-dev**"). Rewriting dated history would falsify the record, and `docs/verbatim-goals.md` is outside my scope by instruction. If you want the plans/evidence swept as period-correct historical records *with* a correction banner, say so and I will do it as a separate labelled pass.
5. **`bin/prove-host-install.php` still asserts a 20-command list that omits `teleframe:routing`, `teleframe:notify` and `teleframe:tstore`.** I did not modify `bin/` and instead documented the gap at `docs/usage/host-install.md:56-58`. If the gate is meant to cover the new command, that is a `bin/` change for its owner.
