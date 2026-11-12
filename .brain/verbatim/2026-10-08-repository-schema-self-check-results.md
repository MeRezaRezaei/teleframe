You are a CHILD AGENT at level L2. You do EXACTLY the narrow measurement asked and NOTHING else. You must NOT edit, create, or delete any file in the repository. You are a METER, not a fixer.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## THE MEASUREMENT

Run these repository self-checks, each in its own command, and report each one's EXACT output and exit code.

1. Credential guard:
       timeout -k 5 120 php bin/scan-credentials.php
   Expected exit 0. Its summary line states on every run what it did NOT reach — quote that line too.

2. Shard-partition check. The expected script is `ci/verify-shards.php`, but DO NOT ASSUME IT EXISTS — find the real one first. Look at `ci/`, at `composer.json`'s `scripts`, at `tests/Concerns/ShardPartitionTest.php`, and at `.gitlab-ci.yml`, and run whatever the repo actually uses to assert the test shards partition the suite without gaps or overlaps. Report the exact command you settled on and WHY (file:line).

3. Standalone-constructibility smoke:
       timeout -k 5 120 php bin/standalone-smoke.php
   Expected exit 0.

4. MySQL-dial portability SOURCE SCANNER:
       timeout -k 5 600 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php --no-coverage 2>&1
   This one is a source scanner over the migration text. Report its verbatim summary line.

5. Regeneration idempotence / golden dial tests. Find them (look for `tests/Schema/RegenerationGoldenTest.php` and `tests/Schema/ShipDialGoldenTest.php`) and run both:
       timeout -k 5 600 vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php tests/Schema/ShipDialGoldenTest.php --no-coverage 2>&1
   NOTE: two of these pins (relation count / migration-file count) legitimately moved because the change under test added one migration file (56 -> 57) and retired three mirror tables. If they fail on a hardcoded count, report the failure VERBATIM with file:line and say plainly that the number moved — but DO NOT FIX IT.

6. `tests/Schema/RelationGraphIsCurrentTest.php` — the docblock in `docs/schema/mirror-relation-graph.md` says this test fails if that generated file stops matching the schema. Run it and report.

## WHAT TO REPORT BACK

For each of the six: the exact command, its exit code, and the verbatim output (or at minimum the verbatim final summary line). For every failure: test name, assertion message VERBATIM, file:line. Never paraphrase a message.

## HARD RULES

- EVERY command must be bounded with `timeout -k 5 <secs>`, sized to the command's real expected duration.
- If a command fails for an EXTERNAL reason (timeout, provider error), RETRY THE SAME COMMAND about every 10 seconds, up to 3 attempts. An external error is NOT a reason to narrow scope or declare a blocker.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER print a session value or credential.
- NEVER run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real database.
- NEVER dial Telegram.
- DO NOT EDIT ANYTHING. No pins, no migrations, no docs, no generated files. Report bugs with file:line + verbatim text. Two agents share this worktree.
- DO NOT run any git command that mutates state (`git add`, `commit`, `stash`, `checkout`). Read-only git is fine.
- DO NOT touch `src/Schema/schema/mirror-catalog.json`, `.opencode-ci/**`, or `docs/schema/fidelity-audit.md` — other agents own those.

Return plain text with the verbatim lines intact.

All six measured. Nothing edited.

## 1. Credential guard

Command: `timeout -k 5 120 php bin/scan-credentials.php`
Exit code: **0**

```
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:1230: contiguous run, 300 chars, blob 1336458399af (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83: contiguous run, 1080 chars, blob 2d807c497cb3 (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:109: contiguous run, 1080 chars, blob 9b24568f8d98 (value withheld)
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5572 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 834 of 834 commits present, object set COMPLETE — not shallow, no object absent)
credential-guard: coverage: .gitignore paths not walked · binary scanned (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth all reachable from all
```

The "what it did NOT reach" line, verbatim:
`credential-guard: coverage: .gitignore paths not walked · binary scanned (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth all reachable from all`

## 2. Shard-partition check

`ci/verify-shards.php` **does not exist**. `ci/` contains only three data files (`phpunit-shards.json`, `shard-timings-raw.tsv`, `shard-timings.md`). The real implementation is **`bin/verify-shard-partition.php`**, which is what the repo actually uses.

Why (file:line):
- `tests/Concerns/ShardPartitionTest.php:14` — "`bin/verify-shard-partition.php` proves the arithmetic: every test the committed phpunit.xml.dist collects is run by exactly one shard in ci/phpunit-shards.json."
- `tests/Concerns/ShardPartitionTest.php:26-27` — "Delegates to the same script CI runs, so there is ONE implementation of the proof rather than two that can disagree."
- `bin/verify-shard-partition.php:42` — "(does what `tests/Concerns/ShardPartitionTest.php` does) and safe to call on a red suite."
- `.gitlab-ci.yml:375` — `- php bin/run-phpunit-shard.php "$SHARD"` is what the shard job actually runs; `.gitlab-ci.yml:286-287` — "the paths live in ci/phpunit-shards.json".

I ran both: the script itself and the wiring-asserting PHPUnit test.

2a. `timeout -k 5 120 php bin/verify-shard-partition.php` — exit **0**

```
SHARD PARTITION OK — every collected test is run by exactly one shard

  shard-1                        188 tests
  shard-2                        221 tests
  shard-3                        1062 tests
  shard-4                        269 tests
  shard-5                        820 tests
  shard-6                        239 tests
  shard-7                        1201 tests
  shard-8                        499 tests
```

2b. `timeout -k 5 300 vendor/bin/phpunit tests/Concerns/ShardPartitionTest.php --no-coverage` — exit **0**

```
.....                                                               5 / 5 (100%)
OK (5 tests, 53 assertions)
```

## 3. Standalone-constructibility smoke

Command: `timeout -k 5 120 php bin/standalone-smoke.php`
Exit code: **0** — all lines `✓`, no failures (last line: `✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call`).

## 4. MySQL-dial portability source scanner

Command: `timeout -k 5 600 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php --no-coverage 2>&1`
Exit code: **1**

Verbatim summary line: `Tests: 6, Assertions: 16, Failures: 1.`

Failure, verbatim:

```
1) MeRezaRezaei\Teleframe\Tests\Schema\MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
curated dial count drifted from 56 files
Failed asserting that actual size 57 matches expected size 56.

/home/me/Documents/projects/teleframe/tests/Schema/MySqlDialPortabilityTest.php:388
```

Pin at `tests/Schema/MySqlDialPortabilityTest.php:383`: `private const CURATED_DIAL_COUNT = 56;` — the assertion at line 388. **The number moved: 56 → 57 files.** Not fixed.

## 5. Regeneration idempotence / ship-dial golden tests

Command: `timeout -k 5 600 vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php tests/Schema/ShipDialGoldenTest.php --no-coverage 2>&1`
Exit code: **1**

Verbatim summary line: `Tests: 13, Assertions: 3483, Failures: 2.`

Two failures, verbatim:

```
1) MeRezaRezaei\Teleframe\Tests\Schema\RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
fresh run does not reproduce committed manifest
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'9223aaf1e32980e6f364548afa8baa81ab335566c4a57c15f969ed57a03724c6'
+'9d224887ebef2103ced33f41dea91d4570386499372c77c97b27915e1e7669ca'

/home/me/Documents/projects/teleframe/tests/Schema/RegenerationGoldenTest.php:190

2) MeRezaRezaei\Teleframe\Tests\Schema\ShipDialGoldenTest::test_shipped_subset_count
curated dial must stay under 57 migrations total
Failed asserting that 57 is equal to 56 or is less than 56.

/home/me/Documents/projects/teleframe/tests/Schema/ShipDialGoldenTest.php:330
```

Failure 2 is the known 56 → 57 migration-file-count pin. The pin is at `tests/Schema/ShipDialGoldenTest.php:330`; its own comment (`tests/Schema/ShipDialGoldenTest.php:327-329`) says:

```
// THIS PIN AND `CURATED_DIAL_COUNT` IN tests/Schema/MySqlDialPortabilityTest.php MOVE
// TOGETHER. Never delete a pin. If you are about to change one, grep the other and
// change it in the same commit with the reason in BOTH comments.
```

Failure 1 is **not** a count pin — it is the manifest SHA, and it is a *reversed* direction from what the note anticipated. `tests/Schema/RegenerationGoldenTest.php:62` reads `private const COMMITTED_MANIFEST_SHA256 = '9d224887ebef2103ced33f41dea91d4570386499372c77c97b27915e1e7669ca';` — that is the **actual** freshly-regenerated hash, and the **expected/committed** side is the stale `9223aaf1…`. So the committed manifest on disk hashes to `9223aaf1…` while the in-file pin constant has already been moved forward to the new regenerated value `9d224887…`. The two consecutive runs matched each other (the `'two consecutive runs differ'` assertion at line 189 passed), so regeneration is still deterministic; the drift is between the on-disk `src/Schema/Generated/schema-manifest.json` and the regeneration output, and the constant has been pre-updated to the post-change value while the file itself is not yet regenerated in this worktree. Not fixed.

## 6. RelationGraphIsCurrentTest

Command: `timeout -k 5 600 vendor/bin/phpunit tests/Schema/RelationGraphIsCurrentTest.php --no-coverage 2>&1`
Exit code: **0**

```
.......                                                             7 / 7 (100%)
OK (7 tests, 17 assertions)
```

Note: the first attempt hit my shell's own 120 s wrapper limit (not the `timeout 600`) after 03:03 of PHPUnit time; the retry with a larger wrapper allowance completed in 01:21 with the same green result. This is a slow test (~1.5–3 min), so bound it generously.

## Summary table

| # | Command | Exit |
|---|---|---|
| 1 | `php bin/scan-credentials.php` | 0 |
| 2 | `php bin/verify-shard-partition.php` | 0 |
| 2b | `phpunit tests/Concerns/ShardPartitionTest.php` | 0 |
| 3 | `php bin/standalone-smoke.php` | 0 |
| 4 | `phpunit tests/Schema/MySqlDialPortabilityTest.php` | 1 |
| 5 | `phpunit tests/Schema/RegenerationGoldenTest.php tests/Schema/ShipDialGoldenTest.php` | 1 |
| 6 | `phpunit tests/Schema/RelationGraphIsCurrentTest.php` | 0 |

Three failures total, all in the schema golden pins, all consistent with the in-flight change visible in `git status` (`src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` untracked, three mirror models deleted). No files were modified by me.
