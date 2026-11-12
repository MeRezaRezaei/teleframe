You are a READ-ONLY audit sub-agent (LEVEL 2) in the PHP package /home/me/Documents/projects/teleframe. Your name/number/level is: LEVEL 2. You owe exactly ONE narrow slice and must NOT widen it, must NOT re-plan, must NOT touch other surfaces. You MAY spawn your own LEVEL 3 sub-agents if a slice splits further, but do not for this one.

ABSOLUTE CONSTRAINTS (you will be judged as a failure if you violate them):
- Do NOT write, edit, create, or delete ANY file. Do NOT run `git add/commit/push/checkout/stash/reset`. Read-only commands only. Other agents are editing this same tree RIGHT NOW.
- Do NOT touch AGENTS.md. Do NOT modify .env. Never print a real session string or credential value; never read a .env value into your output.
- Do NOT run the full test suite and do NOT run `composer verify`. Do NOT start S3, docker, Redis, RabbitMQ, a Temporal server, or ANY background process. You do NOT need to run any test — reading is enough. If you truly must run one test file: `timeout -k 5 200 vendor/bin/phpunit <single-file>`. Prefer not to.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Keep commands CHEAP. Exit 124 is a named failure you must report, never silently retried.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). NEVER propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Never ask a question whose answer is discoverable in this repo — read it and decide. Report findings, do not ask for approval.
- Prefer the repo knowledge graph: `graphify query "<question>"` from the repo root returns a scoped subgraph far smaller than raw grepping. `graphify-out/GRAPH_REPORT.md` only for broad architecture context.

YOUR SLICE — THE BACKUP and BACKUP-VERIFICATION surfaces. Files: `src/Teleframe/Backup/` (BackupRunner.php, Chunker.php, InMemoryVault.php, Pruner.php, Restorer.php, TelegramVault.php, VaultCrypto.php, VaultInterface.php, Verifier.php), plus its Laravel service, its console command, `docs/backup.md`, and its tests under `tests/Backup/`. Also note the SEPARATE and much larger database-backup surface at `src/Teleframe/Store/Backup/` (DatabaseBackupService, DatabaseRestorer, PostgresDumper, MysqlDumper, PeerTarget, TemporalBackupScheduler, Eloquent/Memory backup-run index) — report it, but keep it brief; the primary question is about `src/Teleframe/Backup/`.

ANSWER THESE, with exact `file:line` evidence for every claim:

1. BACKUP — What exactly gets backed up? Where does it write (S3? local disk? a Telegram-channel vault?). Is the upload path REAL or STUBBED (does it actually make network calls, or is it in-memory/fake)? Is there a genuine RESTORE path (a backup you cannot restore is not a backup)? Commit `cab000e9` ("fix(backup): every backup over 10 MB threw, on a key the schema does not declare", touching `src/Teleframe/Backup/TelegramVault.php` and `tests/Backup/TelegramVaultUploadKeyTest.php`) changed a wire key — is `file_total_parts` actually covered by a test? Read `tests/Backup/TelegramVaultUploadKeyTest.php` and judge whether it is REAL coverage or a test that passes without the real dependency.

2. BACKUP CHECKING / VERIFICATION — Is there any "check my backup" capability? Verify a stored object exists; verify its size or checksum; list backups with age; detect a backup that STOPPED RUNNING. Search for `verify`, `checksum`, `prune`, `listBackups`, `retention`, `stale`, `age`. Read `src/Teleframe/Backup/Verifier.php` and `Pruner.php` in full. Is `Verifier` actually wired into anything reachable by a first-time user (a console command? a health check? a scheduled task?), or is it orphaned/unreferenced? Is there any staleness/heartbeat detection ("the last backup was 9 days ago" / "backups stopped running")? If there is NO verification path at all, say so PLAINLY — that is the most dangerous gap for a first release. Confirm whether `Verifier` is called from real code by grepping for its class name and method names across `src/` and `tests/`.

3. USER-VISIBLE FAILURE (this is required for every finding): for each failure mode you find, state precisely what a FIRST-TIME USER of the host Laravel app actually OBSERVES — silence (nothing at all), an exception, or a log line. Trace the actual code path, don't guess. If a `NullLogger` is the default (AGENTS.md says the provider resolves to NullLogger and the engine is byte-for-byte silent by default), then say explicitly that the failure is SILENT and name the file:line proving it.

ALREADY-FIXED, DO NOT RE-REPORT (a separate audit covered these, fixes are already in the tree): the store AMQP queue acking in a `finally` and unlinking the source file on failure; the notify AMQP path having no reconnect; the notify AMQP path having no credential guard / shipping guest-guest defaults; the notify `auto` driver preferring Laravel's queue over a configured broker; the Temporal SDK being in require-dev and /bin excluded from dist; the worker hardcoding its task queue with no env fallback. SKIP all of these entirely.

RETURN a compact structured report with these four headings, and nothing else (no praise, no tree summary, no preamble):
- `WORKS`: genuinely functional, each with file:line.
- `DANGEROUS`: ways a first deployment silently loses data. RANKED by blast radius. Each entry: file:line, the user-visible symptom (silent / exception / log line), and the MINIMAL concrete fix.
- `MISSING`: what a real first release needs that does not exist.
- `TESTS`: which findings have ZERO coverage, and which have LOADLESS coverage (passes without the real dependency — e.g. behind a skipped branch, an in-memory double, or a fake transport). Give the test file path and the test method name where you can.
Be terse and specific. Every claim needs a file:line.

I'll start by mapping the surface.

Reading the primary surface files.

Now checking whether `Verifier` is wired anywhere, plus the console/service surface.

`Verifier` is wired into `BackupCommand`. Reading the full command (the entire user-visible surface) plus the runner.

Now the driver default and the provider's vault factory binding — the crux of whether the upload path is real.

The factory key appears nowhere as a binding. Verifying.

Good — the binding exists. Reading the full factory block.

Now the `cab000e9` commit and the `file_total_parts` coverage question.

Now the decisive read: is that test real coverage or does it pass without the real encoder?

Now: staleness/heartbeat detection, scheduling, and the restore path.

Now the Restorer and the runner's failure/logging behavior.

Now the runner's per-file error handling — the silent-data-loss candidate.

This is the key region — reading the file-walk and per-file handling.

Checking command registration and whether `doctor` covers backups.

Checking whether the real Telegram transport is ever exercised — `LiveVaultSmokeTest`.

Confirming the NullLogger default (for the silence claims) and the real-network proof.

Last: the brief `Store/Backup` (database) surface.

One last check: coverage of the Redis-unavailable prune branch.

## WORKS

- **Vault is a REAL Telegram channel vault, not S3/local, and it makes real MTProto calls.** `TeleframeServiceProvider.php:437` builds `TelegramVault::forScope(...)`; the API map calls real scope methods — `createChannel` (`:163`), `sendMedia` (`:175`), `sendMessage` (`:189`), `deleteMessages` (`:194`). Not a stub.
- **Durable driver is the default; the volatile one is refused.** `teleframe.php:442` defaults `driver` to `telegram`. `BackupCommand.php:161-170` throws on an `InMemoryVault` unless `allow_volatile_vault` is acknowledged, and prints a loud warning when it is (`:172-175`). This kills the "green backup that stored nothing" failure.
- **Manifest is written LAST, so a failed run cannot destroy the previous good manifest.** Upload loop `:182-213`, `putManifest` only at `:226`. Previous generation survives; orphaned chunks are later GC'd by the prune.
- **Unreadable files and missing paths abort loudly rather than being silently skipped.** `BackupRunner.php:185` (`unreadable file`), `:539` (`backup set path not found`). A partial backup cannot report success.
- **Restore is genuine and hardened.** `Restorer.php:20-81` fetches/decrypts/reassembles and writes real files, `0600` (`:74`); path-traversal rejection `:87-99`; symlink write-through guard `:109-128` before any `mkdir`.
- **`Verifier` is NOT orphaned — it is wired.** `BackupCommand.php:203` (`verifyWithKey`) and `:216` (keyless), both reachable via `teleframe:backup verify`.
- **`file_total_parts` has REAL coverage, not a tautology.** `TelegramVaultUploadKeyTest.php:170-172` round-trips params through the real `TLEncoder`/`TLDecoder` against the real `TLRegistry` (`:51`), and `:218-226` is a genuine falsification test that the old key throws. This is honest coverage of the actual `cab000e9` failure mode.
- **Chunks are named by ciphertext, never plaintext.** `VaultInterface.php:19-23`, `BackupRunner.php:204-207`; the manifest carries the address book (`:223`).
- **Manifest index is sealed under the passphrase, not the channel `access_hash`.** `TeleframeServiceProvider.php:425-436` — correct, since the access hash is not a secret.
- **Empty `paths` refuses rather than reporting a no-op success.** `teleframe.php:449-456` + `BackupCommand.php:138-144` naming the exact config key.

## DANGEROUS

1. **No staleness detection anywhere — "backups stopped running" is undetectable. (highest blast radius)**
   `statusAction` prints `created` (`BackupCommand.php:276`) but never compares it to now, and returns `SUCCESS` unconditionally (`:287`; also `:262` when no manifest exists at all). No `Schedule::` registration exists for `teleframe:backup` anywhere in the provider. `DoctorCommand.php` has zero `backup` references.
   *User-visible symptom:* **SILENT.** Not an exception, and not even a log line — there is no code that evaluates age, so the `NullLogger` default (`TeleframeServiceProvider.php:139`) is not even reached. A cron that has been failing, or a session that died, produces nothing for months.
   *Minimal fix:* in `statusAction`, compare `strtotime($created)` against a config `max_age_hours` and return `self::FAILURE` when exceeded; register a daily `Schedule::command('teleframe:backup verify')` plus an age check inside the `runningInConsole()` block at `TeleframeServiceProvider.php:805-836`.

2. **Prune's Redis-unavailable degradation is a silent data-loss race.**
   `Pruner.php:59-61` proceeds WITHOUT the lock when Redis is unreachable — exactly the race the lock exists to prevent (recorded in `docs/verbatim.md:19783`). The only warning is `BackupRunner.php:303` → emitted at `:430-432` **only if a logger is pinned**; the provider binds `NullLogger` by default (`TeleframeServiceProvider.php:139`).
   *User-visible symptom:* **SILENT.** No exception; `pruneAction` prints a normal success line `prune set=… {scanned:N, pruned:M}` (`BackupCommand.php:250-252`). Consequence: chunks of an in-flight backup are deleted, the next manifest references them, and restore of that set fails — with no hint why.
   *Minimal fix:* one line in `pruneAction` — when the set lock reports `unavailable`, print via the console (which needs no logger): `$this->warn('prune ran WITHOUT the lock (Redis unavailable) — an in-flight backup may now reference deleted chunks');`. The command already does exactly this for the volatile vault at `:172-175`.

3. **Keyless `verify` discards the `corrupt` counter.**
   `Verifier.php:78` returns `corrupt`, but the keyless branch prints only `checked/ok/missing` (`BackupCommand.php:216-223`); only the keyed branch prints it (`:204-211`).
   *User-visible symptom:* not silent loss — the exit code is still correct (`ok < checked ⇒ FAILURE`, `:225`), so monitoring is safe — but an operator debugging a red verify sees `ok:3 missing:0` and is given no reason. Diagnosability gap, ranked last.
   *Minimal fix:* add `corrupt:%d` to the keyless `sprintf` at `:217-223`.

## MISSING

- **No backup history or age listing.** `VaultInterface.php:57` exposes only `getLatestManifest()`; there is no `listManifests`. An operator cannot see how many generations exist, whether pruning is eating them, or how old the oldest surviving backup is.
- **No heartbeat / staleness signal** (see DANGEROUS 1) — no metric, no alert, no exit code.
- **No scheduling.** `teleframe:backup run` must be wired to cron by hand; nothing in the package does it.
- **No failure alerting on the file-backup surface.** Nothing in `src/Teleframe/Backup/` references an alerter; only the separate `src/Teleframe/Store/Backup/` has alert seams (`StoreBackupServiceProvider.php:183`).
- **No end-to-end proof that a real restore works.** The only test touching a real channel is skipped by default (see TESTS).
- **`teleframe:doctor` has no backup health check** — a first-time user has one obvious place to look and it says nothing.

## TESTS

- **`file_total_parts` — REAL coverage (the strongest test in this surface).** `tests/Backup/TelegramVaultUploadKeyTest.php::test_part_count_reaches_the_wire_at_its_declared_position` (`:161`) encodes through the real `TLEncoder:170` and decodes at `:172`; `::test_uploader_sends_only_keys_the_registry_declares` (`:138`) checks both directions against `TLRegistry` read at runtime (`:51`); `::test_the_old_total_parts_key_is_rejected_by_the_real_encoder` (`:218`) is a true falsification. The transport is `FakeUserScope` (`:67`), but the bug was encoder/registry-level, so this is genuine, not loadless.
- **Real Telegram transport — LOADLESS in the default suite.** `tests/Backup/LiveVaultSmokeTest.php:50-56` calls `markTestSkipped` unless `TELECLIENT_LIVE=1` plus a real `TELEGRAM_USER_SESSION`. Channel find-or-create, the upload part loop, `messages.sendMedia`, `messages.search` and the `upload.getFile` download loop are therefore **never exercised in CI**. Every other test in `tests/Backup/` runs on `InMemoryVault` or `FakeUserScope`.
- **Prune lock-degradation — ZERO operator-visible coverage.** `tests/Backup/BackupRunnerTest.php:232` covers the *runner's* degradation with an injected mock logger (`:238` asserts `warning`), which proves the PSR-3 call fires but nothing proves any operator is ever told. `Pruner.php:59-61` — the prune-side degradation, the one that can delete a live backup's chunks — has no test asserting a user-visible signal.
- **Staleness/age — ZERO coverage**, because the capability does not exist (DANGEROUS 1).
- **`corrupt` in keyless verify output — ZERO coverage**; `tests/Backup/VerifierTest.php` asserts the `corrupt` counter on the `Verifier` return value, but nothing asserts the console actually prints it (DANGEROUS 3).
- **Brief note on `src/Teleframe/Store/Backup/` (the separate
