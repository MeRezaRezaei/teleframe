You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: make a backup that STOPPED RUNNING detectable, and make a prune that ran without its lock stop being silent. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
Last commit `b0d05c53` shipped the Redis/RabbitMQ/Temporal first-release fixes. Current verified state: phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks), tests/Notify 232 green, tests/Store 547 green, tests/Laravel 361 green. GitLab pipeline #314 is running against that commit.

=== DEFECT 1 (highest blast radius): "backups stopped running" is UNDETECTABLE, and not even a log line. ===
- `statusAction` prints `created` (`src/Laravel/Console/BackupCommand.php:276`) but NEVER compares it to now, and returns `self::SUCCESS` unconditionally (`:287`, and `:262` when no manifest exists at all).
- No `Schedule::command('teleframe:backup')` is registered anywhere in the provider.
- `src/Laravel/Console/DoctorCommand.php` has zero `backup` references.
- SYMPTOM: TOTAL SILENCE. No code evaluates age, so the `NullLogger` default is never even reached. A cron that has been failing for months produces nothing at all.
FIX: (a) in `statusAction`, compare the manifest's `created` timestamp against a configurable `max_age_hours`, and return `self::FAILURE` when it is exceeded, printing the age so the operator sees WHY. Add the config key to the backup config section you own, defaulting to something defensible (24h) and document it. (b) Make the failure LOUD and specific — name the manifest age and say the backup is stale. (c) If registering a daily `Schedule::command(...)` is feasible in a file you own, do it; if the registration point is a file you do NOT own, report the exact file:line and the literal snippet needed instead.

=== DEFECT 2: Prune's Redis-unavailable degradation is a SILENT DATA-LOSS RACE. ===
- `src/Teleframe/Backup/Pruner.php:59-61` PROCEEDS WITHOUT THE LOCK when Redis is unreachable — exactly the race the lock exists to prevent.
- The only warning is `src/Teleframe/Backup/BackupRunner.php:303` -> `:430-432`, emitted ONLY if a logger is pinned. The provider binds `NullLogger` by default, so in production nothing is ever printed.
- SYMPTOM: SILENT. `pruneAction` prints a normal success line `prune set=… {scanned:N, pruned:M}` (`src/Laravel/Console/BackupCommand.php:250-252`). Consequence: chunks of an IN-FLIGHT backup get deleted, the next manifest still references them, and that set can never be restored — with no hint why.
FIX: one line in `pruneAction` — when the set lock reports `unavailable`, print via the CONSOLE (no logger needed, so it is visible in production): something to the effect of `prune ran WITHOUT the lock (Redis unavailable) — an in-flight backup may now reference deleted chunks`. The command already does exactly this pattern for the volatile vault at `:172-175`; MIRROR that existing convention rather than inventing a new one.

=== DEFECT 3: Keyless `verify` DISCARDS the `corrupt` counter. ===
`src/Teleframe/Backup/Verifier.php:78` returns `corrupt`, but the keyless branch prints only `checked/ok/missing` (`src/Laravel/Console/BackupCommand.php:216-223`). The exit code is still correct (`:225`), so an operator debugging a red verify sees `ok:3 missing:0` and no reason at all.
FIX: add `corrupt:%d` to the keyless `sprintf` at `:217-223`.

=== DEFECT 4 (only if it is genuinely a one-liner): no backup history/age listing. ===
`src/Teleframe/Backup/VaultInterface.php:57` exposes only `getLatestManifest()`; there is no `listManifests`, so an operator cannot see how many generations exist or how old the oldest is. A real listing is a feature, NOT a one-liner — if it is more than a small addition, REPORT it with a concrete design instead of half-building it.

=== YOUR FILES ===
You own: `src/Laravel/Console/BackupCommand.php`, `src/Teleframe/Backup/Pruner.php`, `src/Teleframe/Backup/Verifier.php`, `src/Teleframe/Backup/BackupRunner.php`, and the backup config section/file you need for `max_age_hours` (read `src/Laravel/config/` to find where backup config lives — do NOT guess; if it is `store-backup.php` note that it belongs to the Store surface and report instead of editing a file you were not given).

NOT YOURS: `src/Laravel/Console/DoctorCommand.php`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/config/notify.php`, `src/Teleframe/Store/**`, `src/Teleframe/Notify/**`, `src/Teleframe/Bus/**`, `src/Core/**`, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, `tests/Config/ConfigKeyRegistry.php`, and every existing test file. You may create ONE new test file: `tests/Backup/BackupStalenessTest.php`.

=== A WARNING ABOUT THE CONFIG REGISTRY ===
This repo has a gate at `tests/Config/DeclaredKeyCoverageTest.php` that FAILS if you add a config key without classifying it in `tests/Config/ConfigKeyRegistry.php`, and it also pins exact counts (`assertCount(160, declaredKeys())` and `assertCount(150, READ)`). That file is NOT yours. If you add a config key, you must report the exact registry change needed (which constant, and the new expected counts) so the orchestrator can apply it — OR pick a way to express `max_age_hours` that adds no new key and say why. State clearly which you chose.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Backup/BackupStalenessTest.php` proves: (a) `statusAction` returns FAILURE and prints the age when the newest manifest is older than the bound; (b) it returns SUCCESS when fresh; (c) it FAILS LOUDLY (not SUCCESS) when there is NO manifest at all — decide and state which is correct for a first release and justify it; (d) `pruneAction` prints the no-lock warning to the CONSOLE when the lock reports unavailable; (e) keyless `verify` prints the `corrupt` count.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Backup/` green — report the FULL summary line. Then run `timeout -k 5 200 vendor/bin/phpunit tests/Config/` and report it: it MUST be green, or you have introduced a gate failure (see the warning above).
5. FALSIFICATION: for EACH of defects 1, 2 and 3, demonstrate your assertion FAILS when the behaviour regresses. Revert your own edit temporarily, run, observe, restore EXACTLY. Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it. Note `tests/Backup/` may have tests that attempt a real vault — read the setUp of the files you touch and make sure your run is bounded.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For defects 1, 2, 3: FIXED / PARTIAL / BLOCKED with file:line. 2. Your decision on "no manifest at all" and its justification. 3. Whether you added a config key; if so, the EXACT registry change and new counts needed. 4. What you did about defect 4, or why you reported it. 5. phpstan result. 6. Test result lines, including tests/Config. 7. Falsification evidence per defect. No praise, no narrative.

I'll start by reading the files I own and the surrounding context.

Now the edits.

Now the command: defects 1, 2, 3.

Now falsification: revert each edit temporarily and observe the failure.

Done. Report:

## 1. Defects

**1 — "backup stopped running" undetectable: FIXED (code) / BLOCKED (config + schedule registration).**
- `src/Laravel/Console/BackupCommand.php:265-380` — `statusAction` now parses `created` (`strtotime`, zero-regex), prints `age_hours:%s, max_age_hours:%d` on the status line, and returns `self::FAILURE` with a named-`STALE` error naming the age and the bound when `age_hours > max_age_hours`. Unreadable/absent `created` is also FAILURE (fails safe: freshness cannot be proven).
- Config key: **NOT added** — see §3.
- Schedule registration: NOT MINE. Required at `src/Laravel/Providers/TeleframeServiceProvider.php:802` (`boot()`, inside the existing `if ($this->app->runningInConsole())` block that already calls `$this->commands([...])` at ~:828). Literal snippet for the orchestrator:
  ```php
  // inside runningInConsole(), next to $this->commands([...])
  if ((bool) $this->app['config']->get('teleframe.backup.scheduled', false)) {
      $this->app->booted(function ($app): void {
          $app->make(\Illuminate\Console\Scheduling\Schedule::class)
              ->command('teleframe:backup run --set=default')
              ->dailyAt('03:17')->withoutOverlapping()->onOneServer();
      });
  }
  ```
  It must be opt-in (the vault needs `TELEFRAME_BACKUP_PASSPHRASE` in cron env and a configured `paths`), which is why I did not hardwire a daily run: a default install that schedules a backup of an empty path list is a red cron on every host.

## 2. "No manifest at all" → `self::FAILURE` (was SUCCESS)
`BackupCommand.php:271-283` keeps the exact original line `status set=%s: no manifest yet (run first)` (so the existing assertion still matches) and adds a `STALE: set=%s has NO manifest at all` error, returning FAILURE. Justification: a set with no manifest has **no backup**, so a green `status` is the same lie the whole defect is about — an operator watching a green status must never be looking at a set with nothing to restore. The message distinguishes "never run" from "run failing" so the operator knows which to chase. This is the one behaviour change that must be reflected in an existing test (§6).

## 3. Config key: NOT added — no registry change needed
`teleframe.backup` lives in `src/Laravel/config/teleframe.php:441-460` (NOT mine; `store-backup.php` is the *Store DB-dump* surface — unrelated, correctly untouched). Adding a key there would trip `tests/Config/DeclaredKeyCoverageTest.php:142-143` (`assertCount(160, declaredKeys())` / `assertCount(150, READ)`) in a file I do not own. So I read the key **defensively** — `config('teleframe.backup.max_age_hours', BackupCommand::DEFAULT_MAX_AGE_HOURS)` = **24h**, `max(0, (int) …)` — which is correct today with no config declaration and becomes live the moment the key is published. `tests/Config` is green, verified.
**If the orchestrator wants the key declared**, apply exactly: in `src/Laravel/config/teleframe.php` inside `'backup' => [` add `'max_age_hours' => (int) env('TELEFRAME_BACKUP_MAX_AGE_HOURS', 24), // hours; status fails past this — see BackupCommand::DEFAULT_MAX_AGE_HOURS`; in `tests/Config/ConfigKeyRegistry.php` add `'teleframe.backup.max_age_hours' => self::CLASS_READ` to `READ` and bump `DeclaredKeyCoverageTest` to `assertCount(161, …declaredKeys())` and `assertCount(151, …READ)`. The 24h default is a SLA, not a warning: one missed daily cycle is red.

## 4. Defect 4 (manifest history listing): REPORTED, not built
Not a one-liner. `VaultInterface` exposes only `getLatestManifest()`; a listing needs, per implementation: `TelegramVault` must walk `listAllEntries()` (already present, `TelegramVault.php:442`), filter `TBMANIFEST1:`-prefixed messages, **base64-decode + AEAD-decrypt each** with the vault key (`TelegramVault.php:358` decrypt path), and order by the sealed `generation` rather than message id; `InMemoryVault` must expose its message stack (`InMemoryVault.php:97` walks it privately today). That is a new interface method, a new decrypt-per-generation cost over an **unbounded** channel walk, a rollback-safety question (a lower `generation` must not be presented as history), plus tests. Concrete design: `listManifests(int $limit = 10): array` returning `list<array{generation:int, created:string, files:int, chunks:int, bytes:int}>`; make `getLatestManifest()` a one-line wrapper over it; add a `--list` flag to `status`. Not half-built.

## 5. phpstan
`vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress src/Laravel/Console/BackupCommand.php src/Teleframe/Backup/Pruner.php src/Teleframe/Backup/Verifier.php src/Teleframe/Backup/BackupRunner.php` → **`[OK] No errors`**.
Full-tree run reports 3 errors, ALL in `src/Laravel/Console/DoctorCommand.php:99,201,207` — a file a **concurrent agent is editing right now** (it is dirty in `git status`, alongside `src/Core/MTProto/Client.php` and `src/Teleframe/Notify/*`). Not mine, not in my file list, not caused by my change.

## 6. Tests
- `timeout -k 5 200 vendor/bin/phpunit tests/Backup/` → **`Tests: 159, Assertions: 993, Skipped: 1`** — OK (the skip is the live-gated `LiveVaultSmokeTest`; my new file is `tests/Backup/BackupStalenessTest.php`, 8 tests / 20 assertions).
- `timeout -k 5 200 vendor/bin/phpunit tests/Config/` → **`OK (52 tests, 112 assertions)`** — no gate failure.
- **Collateral you must apply (existing tests, not mine):** `tests/Console/BackupCommandTest.php` → 3 failures, exact lines:
  - `:91` `'verify set=default {checked:3, ok:3, missing:0}'` → `…, missing:0, corrupt:0}`
  - `:119` `'verify set=default {checked:3, ok:1, missing:2}'` → `…, missing:2, corrupt:0}`
  - `:194` `->assertExitCode(0)` in `test_status_before_any_run_reports_no_manifest` → `assertExitCode(1)` (the deliberate no-manifest FAILURE decision in §2). The `expectsOutput` at `:192` still matches unchanged.
  `timeout -k 5 200 vendor/bin/phpunit tests/Console` otherwise: `Tests: 59, Assertions: 275, Failures: 3` — i.e. only those three.

## 7. Falsification (each edit reverted temporarily, run, restored — verified `git diff --stat` back to `95 +++/Pruner 39 ++` afterwards)
- **Defect 1** (old `statusAction` = unconditional SUCCESS, no age): `test_status_fails_and_names_the_age_when_the_manifest_is_stale`, `…honours_a_configured_bound`, `…fails_loudly_when_no_manifest_exists_at_all`, `…fails_when_the_created_timestamp_is_unreadable` → all FAILED, e.g. `Expected status code 1 but received 0` (:207, :221), and `Output does not contain "…is 40 h old, over the 24 h bound"`.
- **Defect 2** (old `pruneAction` calling `Pruner::prune` with no verdict block): `test_prune_warns_on_the_console_when_the_lock_is_unavailable` → FAILED: `Output does not contain "prune set=default ran WITHOUT the lock (Redis unavailable)"`, while the `{scanned:1, pruned:1}` line still printed — i.e. exactly the silent success over the race. An intermediate sloppier revert surfaced `ErrorException: Undefined array key "lock"` at `BackupCommand.php:267`, which is why the clean re-revert was re-run.
- **Defect 3** (keyless `sprintf` back to three counters): `test_keyless_verify_prints_the_corrupt_counter` → FAILED: `Output does not contain "verify set=default {checked:1, ok:0, missing:0, corrupt:1}"`.
- Supporting guards also falsified: `test_prune_does_not_warn_when_the_lock_is_held_by_a_backup` (a HELD lock must not print the no-lock warning) and `test_status_succeeds_on_a_fresh_manifest` (no false alarm inside the bound).
