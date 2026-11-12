You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450. The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.3's CURRENT honest score.

## Your capability: V1.3 — Laravel DB auto-dump + hash backup
Operator's requirement (from `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-60`): scheduled dump of the Laravel database to a channel, AND the "pure" kind: keep the hash Telegram gives for media in a PRIVATE channel, post by hash in a PUBLIC channel, so hot and cold data stay intact.
Ledger claim (scored 91 -> 90 on 2026-09-27, Cycle 25 — the score went DOWN):
- The recorded blocker "the recurring schedule is not armed" was closed by `729452d1`, but in doing so replaced a LOUD honest RuntimeException with a SILENT green: there was no worker, no workflow class, no activity class anywhere (grep WorkerFactory/@WorkflowInterface/@ActivityInterface src/ = zero files), so every armed schedule started a workflow type nothing implemented.
- `2350ff61` ships the worker, `8e6b8c9e` discovered the tstore seam had never armed at all, `9c44f927` serves the two maintenance workflows, `c536d77b` makes a tick reach the real service method the artisan command reaches (real container, real SDK registry, real ReflectionMethod, real cache eviction).
- Residual: no live Temporal server and no live Telegram run exist in this repo. Tests prove a tick reaches the real service method; they do NOT prove a server dispatches it. `DatabaseDumper` is the one substituted collaborator — real bytes through the real `DumpWorkspace`, but it does NOT fork `pg_dump`. The default dumper stays 'null', so a package install CANNOT start dumping a production database.

Relevant code: the Temporal worker/workflow/activity classes (`grep -rln "WorkerFactory\|@WorkflowInterface\|@ActivityInterface" src/`), `DatabaseDumper`, `DumpWorkspace`, `src/Laravel/Console/` backup/dump commands, the tstore arming seam, config keys under `teleframe`.

## What to do
1. VERIFY each ledger claim above against CURRENT code. State VERIFIED-STILL-CLOSED / REGRESSED / CHANGED with file:line evidence.
2. HUNT for NEW defects, in particular:
   - The silent-green class: is there ANY schedule/command that reports success or arms cleanly while doing nothing? (The ledger says one was already found; look for others of the same shape.)
   - Does `DatabaseDumper` really produce a restorable dump? If it is a stub/substitute, is that LOUD (documented + surfaced to the host) or SILENT (looks like a real dump)? This matters a lot: a host that believes it has DB backups and does not is a data-loss lie.
   - Is the default 'null' dumper surfaced to the host, or does it fail silently?
   - The hash-based two-channel design: is the private-channel-holds-hash / public-channel-posts-by-hash flow actually implemented, or only one half? Is the hash verified on restore, or is the hash trusted as a caller claim?
   - Are all migration `down()` paths genuinely reversible? (A prior cycle found five that were not.)
   - Reachability: does every backup/dump class have a real shipped binding?
3. For each defect: severity (data-loss / silent-wrong / unreachable / cosmetic), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
4. Score V1.3 CURRENTLY 0-100 with reasoning. If lower than 90, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- MySQL is the integrity gate engine: SQLite cannot raise 1406/1265/3780/6125/1059/1170, so a sqlite-green run does NOT prove a type-width claim. Say so wherever your proof is sqlite-only.
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.

## Return
(1) Table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) each NEW defect with severity + file:line + minimal fix; (3) CURRENT score out of 100 with reasoning; (4) anything UNDETERMINED. Quote real code, never invent a line number.

I'll start by orienting in the repo and reading the ledger claims.

Note: the tree is dirty, including V1.3 files. I'll audit current state read-only and flag that.

Now reading the core V1.3 code in parallel.

Postgres/Mysql dumpers now exist — that may CHANGE a ledger claim. Reading them.

Real dumpers now exist. Checking the binding seam and the default 'null' dumper.

Key finding forming: real dumpers now exist. Fanning out the three parallel hunts while I read the dumpers myself.

Three lanes running. Meanwhile I verify the dumpers and the default-driver path myself.

The worker's entry point is `php bin/teleframe-worker` — checking it ships.

Important: config comment claims `driver: ''` = "read the host DB config at run time". Verifying whether any code does that.

Collecting the three parallel audit lanes.

Strong finding to verify myself: the backup run ledger records `sha256`, and `DatabaseRestorer` showed no sha256 reference at all.

While that runs, verifying the reachability of every backup/dump class myself.

Confirmed: `DatabaseRestorer` has zero production references. Verifying no facade/command wires it.

Verifying the ledger's key claim `c536d77b` (tick reaches the real service method) by running the named test.

While waiting, I'll independently verify the most consequential claim: does a `pg_dump` failure ever produce a successful backup report?

Testing a data-loss-shaped hypothesis directly: does a **zero-byte** dump (exit 0, no output) produce a successful backup + heartbeat?

Confirmed the dumper accepts a 0-byte spool. Now proving the full chain — does an empty dump still upload and touch the watchdog heartbeat?

Now let me verify the end-to-end chain claim precisely, then collect the remaining lanes.

While those finish, I'll check whether an empty dump still touches the watchdog (the data-loss chain).

StoreService is final/typed so it can't be faked — but code reading already establishes there's no bytes guard between `dump()` and `put()`. Collecting the remaining lanes.

Both remaining lanes are wrapping up. Let me verify the mysql dump's empty-output behavior in production mode while waiting.

While the silent-green lane finishes, I'll independently verify its highest-value target: does the doctor command report health truthfully for an unconfigured backup?

The `'null'` in the current code is the *schedule publisher* driver, not the dumper — the ledger conflated two keys. Collecting the last lane.

Verifying the top new defect myself before reporting it.

Confirmed the command's own contract claims the opposite of its behavior. Verifying with a probe.

One final verification of the restore-trust claim, since it is data-loss-shaped.

All three lanes collected and every headline claim independently re-verified by reading the code.

# V1.3 Re-Score — CURRENT

## (1) Ledger claims → verdict

| Ledger claim (2026-09-27) | Verdict | Evidence |
|---|---|---|
| `729452d1` closed "schedule not armed" but left a silent green (no worker/workflow/activity anywhere) | **SUPERSEDED — genuinely closed** | Worker class set now exists: `TemporalWorker.php:89`, `#[WorkflowInterface]` on `StoreBackupWorkflow.php:34` / `StorePruneWorkflow` / `StoreSyncWorkflow` / `CheckNoShowWorkflow` / `AppRunCallWorkflow`, `#[ActivityInterface]` on the five activities. `WorkflowTypeCatalog::serves()` (`:288`) + `ACKNOWLEDGED_UNSERVED = []` (`:186`) — the unserved list is **empty**, and the disclosure branch (`:310-320`) says `NOT SERVED … every tick will fail` for strangers. Not a silent green. |
| `2350ff61` ships the worker | **VERIFIED-STILL-CLOSED** | `bin/teleframe-worker` **exists on disk**; `TemporalWorker::ENTRY_POINT = 'php bin/teleframe-worker'` (`:96`) resolves. `TemporalWorker::sdkMissingMessage()` (`:543`) refuses by name when the SDK is absent. |
| `8e6b8c9e` tstore seam had never armed | **VERIFIED-STILL-CLOSED** | `TstoreCommand::armBackupSchedules()` (`src/Laravel/Console/TstoreCommand.php:698`) throws loudly when the seam is unbound; `NullSchedulePublisher::install()` returns `'skipped (null schedule driver)'` per schedule and `describe()` (`:63`) prints "Nothing is scheduled — no job will fire." |
| `9c44f927` serves the two maintenance workflows | **VERIFIED-STILL-CLOSED** | `StorePruneWorkflow`, `StoreSyncWorkflow` registered; `TSTORE_PRUNE`/`TSTORE_SYNC` in `fixedTypes()` (`:245`). |
| `c536d77b` a tick reaches the real service method | **VERIFIED-STILL-CLOSED** | `StoreBackupDumpActivity::dump()` resolves `SERVICE_SEAM`/`TARGET_SEAM` through the container and calls the same `DatabaseBackupService::backup()` the CLI reaches. `tests/Store/WorkerTickReachabilityTest.php` + `TemporalWorkerRegistrationTest.php` → I ran both: **OK (37 tests, 230 assertions)**. |
| *"no live Temporal server and no live Telegram run exist"* | **VERIFIED-STILL-TRUE** | `TemporalWorker::describe()` (`:525-528`) prints "this repo has no live Temporal server, so live dispatch is untested" — honest, self-disclosed. |
| **"`DatabaseDumper` does NOT fork `pg_dump`; default dumper stays `'null'`, so a package install CANNOT start dumping"** | **CHANGED — this residual is CLOSED** | `PostgresDumper` (320 lines) and `MysqlDumper` (315 lines) both fork the real binary via `proc_open` (`PostgresDumper.php:159`, `MysqlDumper.php:154`), with correct argv (`--format=plain`, `--single-transaction --quick --no-tablespaces`, `DatabaseTarget::argc():55`) and env-at-run credentials (`PGPASSWORD`/`MYSQL_PWD`, never argv). **The ledger conflated two config keys**: the shipped `'null'` default is the *schedule publisher* (`StoreBackupServiceProvider.php:398`), not the dumper. The dumper key defaults to `''`, which binds a dumper that **throws `BackupException` naming the key** (`:144-150`). So: real dump exists, default posture is **LOUD**, not silent. This residual no longer costs points — it is an honest default requiring one config key, which is correct posture. |

**Net: the ledger was wrong about its own residual in the *package's favour*, and the recorded blocker is fully closed.** The score did not go up because a genuinely new defect surfaced (D1 below) and because the hash half is thinner than the DB-dump half.

## (2) New defects

**D1 — `teleframe:backup run` exits 0 on a zero-file backup, and permanently greens `status`. Severity: DATA-LOSS (silent-wrong).**
`src/Laravel/Console/BackupCommand.php:136-144` prints the stats and returns `self::SUCCESS` unconditionally. `BackupRunner::collectFiles()` (`:737`) returns `[]` for an existing-but-empty directory (or when `excludes` match everything) without throwing — the only guard, `assertPathsConfigured()` (`BackupCommand.php:155`), checks the `paths` **list** is non-empty, never the **collected count**. The manifest is still written (`:313`) with `generation` advanced by `nextGeneration()` and `created => gmdate('c')`.
*Falsifiable claim:* a set pointing at an empty dir returns exit 0 with `files:0 bytes:0` and writes a real manifest generation; `status` then computes `age_hours=0` against `max_age_hours` and returns SUCCESS forever. This **contradicts the command's own docblock at `BackupCommand.php:167`** — *"A backup that captures no files is not a backup, so this refuses rather than reporting success."* I confirmed `collectFiles()` returns `[]` without throwing.
*Minimal fix:* in `BackupRunner::run()`, after `collectFiles()`, throw when the collected array is empty, naming the paths and excludes — one guard, reusing the message already written at `:167`.

**D2 — A zero-byte dump is accepted as a successful backup; nothing guards bytes between `dump()` and `put()`. Severity: DATA-LOSS (silent-wrong).**
Proven by execution, not inference: with an injected runner returning `exit: 0` and no output, `MysqlDumper::dump()` **returns normally** — `dump() RETURNED, exit=0 bytes=0`, file size on disk `0`. `PostgresDumper::dump()` (`:88-99`) and `MysqlDumper` throw only on **non-zero exit**; there is no `bytes > 0` check anywhere on the path, and `DatabaseBackupService::backup()` (`:117-136`) goes straight from `$dumpResult` to `$this->store->put(...)` with no size assertion, then touches the watchdog heartbeat (`:170`) — so a missing backup would **not** be detected by the no-show watchdog either. A real-but-empty dump (misconfigured `tables` whitelist, `pg_dump` against an empty schema with no matching objects) yields exactly this.
*Minimal fix:* in both dumpers, after building `DumpResult`, throw `BackupException` when `spoolBytes() === 0`; and/or make `DatabaseBackupService` refuse a zero-byte `put()` result before `upsertRun()`/`touch()`.

**D3 — `DatabaseRestorer` has no shipped binding: the restore half of a backup capability is unreachable. Severity: UNREACHABLE.**
`grep -rn "DatabaseRestorer" src/` outside its own file returns **only three comment references** (`PeerTargetRegistry.php:55`, `RestoreResult.php:8,24`). No provider binding, no facade method, no artisan action. The operator gets a dump path they can run and a restore path they cannot reach.
*Minimal fix:* add a `restore` action to `TstoreCommand` (it already has the bucket/msg-id resolution for `publish`) resolving the object through `StoreService` and handing the stream to `DatabaseRestorer`.

**D4 — The restore path trusts the manifest hash as a lookup key and never verifies content. Severity: DATA-LOSS (silent-wrong).**
`src/Teleframe/Backup/Restorer.php:55-63`: `foreach ($entry['chunks'] as $hash) { ... $vault->getChunk($hash); }` then `Chunker::reassemble($parts)` and a direct `file_put_contents`. **No hash is ever computed or compared.** Integrity rests solely on the per-chunk AEAD, which catches corruption but **not** a valid chunk ciphertext stored under another chunk's name — that restores silently wrong content. Contrast `StoreService.php:1522-1524` and `Verifier.php:63,121`, which *do* `hash_equals` and fail closed, and `reclaimLocal()` (`StoreService.php:828-890`) which fails closed on every branch. So the module verifies rigorously on the delete path and on the object path, and not at all on the restore path.
*Minimal fix:* hash the reassembled content per entry and `hash_equals` against a whole-file hash carried in the manifest, throwing before `file_put_contents`.

**D5 — The two-channel hash design is only one half-configurable; there is no private/public pair in config. Severity: COSMETIC-to-SILENT-WRONG (documentation).**
The capability genuinely exists — `StoreService::publishByReference()` (`:488-509`) forwards a `MediaReference` (id/access_hash/file_reference) to a destination peer with **no download and no re-upload**, exactly "post by hash". It is reachable from a terminal (`TstoreCommand::publish`, `:196-238`). But **no config key models a private byte-channel plus a public hash-channel pair**: `teleframe.php:622` declares a single `TELEFRAME_TSTORE_PEER_TARGET`, and `publish` takes its destination as **CLI JSON on the command line**. Note also that `file_hash` appears nowhere outside generated schema — "the hash" here is the Telegram *reference triple*, which is the right primitive, not the CDN hash.
*Minimal fix:* declare an optional `teleframe.store.backup.hash_targets` row pair (bytes bucket + public peer) so the two-channel shape is configuration, not a hand-typed JSON argument.

**D6 — `BackupScheduleSpec::describe()` names a container key as if it were a config key. Severity: COSMETIC (dead-config text).**
`BackupScheduleSpec.php:86` instructs `Set teleclient.store.backup.schedules=temporal`. The provider actually reads `teleframe.store.backup.schedule.publisher` (`StoreBackupServiceProvider.php:398`), and `grep -rn "backup.schedules" src/Laravel/config/` returns nothing. An operator can follow that line to the letter and get nothing — the exact "dead-config failure in its worst shape" that `NullSchedulePublisher`'s own docblock (`:29-38`) was written to kill. It survived in the sibling class.
*Minimal fix:* change the string to `teleframe.store.backup.schedule.publisher=temporal`.

**Migrations: the five-not-reversible class is CLOSED for V1.3.** All six backup/store migrations are reversible (`2026_09_24_000100` `down():49-52`; `2026_09_20_000100` drops child-first at `:73-78`; `2026_09_24_000101` guarded `dropColumn('peer_type')` at `:36-43`). Three still-irreversible migrations remain, all in the `fold_*` data-collapse family (`2026_10_05_000100`, `2026_10_08_000100`, `2026_10_10_000100`): `up()` drops the child table, `down()` re-creates it **empty** — `restoreChildRows` count is `0` in all three, while the fourth sibling `2026_10_11_000100` proves the fix. **Out of V1.3's scope** but a real data-loss-on-rollback defect; minimal fix is to port `restoreChildRows()` from the working sibling.

## (3) Current score

## **88 / 100** — down 2 from the ledger's 90

**What earns the points (VERIFIED):** the recorded blocker is fully closed and closed *properly* — a real worker, real workflow/activity classes, a catalog whose unserved list is empty, a `bin/teleframe-worker` entry point that exists, an arming seam that refuses loudly when unbound, and a tick that provably reaches the same `DatabaseBackupService::backup()` the CLI reaches (37/37 green). The dumper residual the ledger recorded as "cannot start dumping" is **wrong in the package's favour**: real `pg_dump`/`mysqldump` forking shipped, with correct argv and ps-safe env-only credentials. DB-dump half: strong.

**Why it is not 90+:**
- **D1 + D2 are the real cost.** Both are silent-green on the exact property the operator asked for — *"make a backup from it in schedules"*. A backup that captures nothing, or a dump of zero bytes, returns exit 0, writes a manifest, and **touches the watchdog heartbeat** — so the one mechanism designed to notice a missing backup is itself silenced by the failure. A host that believes it has DB backups and does not is precisely the data-loss lie the audit brief names, and it is a *new* class, not the one the ledger already found.
- **D3** leaves restore unreachable, so half of "auto-dump + hash backup" cannot be exercised in a shipped install.
- **D4** is the one place in an otherwise rigorous integrity story where content is trusted rather than verified.
- **No live Temporal server, no live Telegram run, no live DB dump run.** The tests prove a tick reaches the real service method; they do not prove a server dispatches it or that a `pg_dump` against a real database produces a restorable file. This is honestly disclosed in the code, and it is the residual the ledger already named — it still caps the score.
- **D5**: the hash half is a genuine capability but is only half-modelled as configuration.

**Delta note:** the ledger's 90 was arguably slightly generous because its stated blocker was factually wrong in the *unfavourable* direction ("does not fork pg_dump" — it does), and its recorded residual misdescribed the default as a silent `'null'` dumper when it is a loud `BackupException`. Correcting the record upward and finding D1/D2/D3/D4 nets out at 88.

**Suggested re-score after fixes:** D1 and D2 are each a one-guard change and would move this to ~93; D3 and D4 to ~96; a single live Temporal tick and one real `pg_dump`→restore round-trip would be required for anything in the high 90s, and no code change closes that.

## (4) UNDETERMINED

- **Whether the operator's "private channel" and "public channel" must be *distinct configured peers*.** The code supports any source bucket → any target peer, but never models the pair (D5). I verified the capability exists, not that the intent is satisfied.
- **Whether a real `pg_dump`/`mysqldump` against a live database produces a restorable file through this pipeline.** The dumpers' process plumbing is read-verified and their offline tests pass (94/94 in `tests/Store/Backup/`), but no live database run exists here. The end-to-end `DatabaseBackupService` chain could not be executed under probe because `StoreService` is `final` and concretely typed — the no-bytes-guard finding (D2) rests on code reading plus a proven zero-byte `DumpResult`, which I consider solid, but the full upload of an empty dump is read-inferred rather than executed.
- **`indexDataChannel()` writing `content_sha256 = null`** (`StoreService.php:455`) — accepted by design per `ReferencePolicy.php:106-131`, but I did not check whether a later plan treats it as a gap.
- **The dirty working tree.** The audit ran against uncommitted changes to V1.3 files (`BackupCommand.php`, `StoreBackupServiceProvider.php`, `TelegramVault.php`, `Pruner.php`, `VaultInterface.php`, `InMemoryVault.php`, `config/teleframe.php`, plus backup tests). I made no modifications. If those in-flight edits change the backup path, this score should be re-taken on a clean tree.
- **MySQL-as-integrity-gate:** not applicable to this capability's defects — D1–D4 are control-flow and arithmetic, provable without a MySQL engine. I did not rely on any sqlite-green run for a type-width claim.
