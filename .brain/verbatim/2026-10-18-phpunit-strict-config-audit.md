You are auditing a PHP test suite at /home/codeh/Documents/projects/teleframe (Laravel + raw MTProto Telegram client). Work ONLY inside that directory. Do NOT push to any remote. Do NOT commit. Never use `git stash` or `git checkout --`. Any scratch script goes in /tmp.

# WHY YOU EXIST

A previous session turned on three PHPUnit settings:
```
failOnWarning="true"  failOnNotice="true"  failOnDeprecation="true"
```
in `phpunit.xml.dist`. The reason: with them off, a mutation that made production code read an out-of-bounds array key emitted a PHP warning, PHPUnit printed "OK, but there were issues!", and **exited 0**. That is a gate that fails open, which is worse than no gate.

Nine test areas were checked and were clean. The REST OF THE SUITE WAS NEVER CHECKED. Your job is to find out whether that switch turns anything red that is currently green-but-broken.

# HARD CONSTRAINTS — violating these blocks other work on this machine

- **NEVER run `vendor/bin/phpunit` with no path argument.** The full suite is not runnable here and blocks the machine for 15+ minutes. Always name a path.
- **NEVER run these directories wholesale — they are slow:** `tests/Ingest`, `tests/MySql`, `tests/Pg`, `tests/Schema`.
- Every command must be wrapped: `timeout -k 5 <secs> <cmd>`. Size the seconds generously for heavy dirs.
- Exit 124 (timeout) is a legitimate RESULT to report. It is not a pass and not a failure to hide — report it as "unobserved".
- Do not modify anything in `src/`. You are auditing, not fixing.

# TASK

Step 1 — enumerate every test file or directory under `tests/` that has NOT been checked yet. Already verified clean: Core, Message, Handler, Bot, Config, Identity, Stage, Passport, Vault, Store, Bus.

Step 2 — run each remaining area under the NOW-STRICTER config, with `--display-warnings --display-notices --display-deprecations` so you see the detail rather than just the exit code. For the slow dirs (`Schema`, `Ingest`, `MySql`, `Pg`), run individual test FILES, one at a time, and report which files you could not reach within your time budget.

Step 3 — for every failure, warning, notice or deprecation found, classify it:
  (a) a genuine defect in `src/` — say which file, and what the symptom is;
  (b) a defect in the TEST itself (sloppy test code, deprecated API usage in a test) — say which test file;
  (c) environmental (missing extension, unreachable service, unset env var) — say exactly what is missing;
  (d) the area needs env flags and silently self-skips — name the flag.
  If the cause is genuinely ambiguous from the output, say "unclassified" and paste the exact message. Do NOT guess a cause you have not read.

Step 4 — count the self-skipped tests per area. This repo has known skips (Redis `NOAUTH`, S3, Pg/MySQL env gates). Report the counts and whether each skip is loud (reported) or silent (hidden behind a green exit code). A skip hidden behind a green build is itself a finding.

# WHAT TO REPORT BACK (this exact structure)

- A table: area → result (green / red / timeout-unobserved) → exact counts (tests, assertions, failures, warnings, notices, deprecations, skipped)
- For each non-green item: the exact PHPUnit output line, the classification (a/b/c/d or "unclassified"), and the file:line if it is in src/
- The full list of areas you could NOT reach, with the reason (timeout, env, etc.)
- The self-skip count per area, and which are silent
- Your single most important finding, and the evidence for it
- Anything that made you stop short, named precisely

Evidence over prose. Never report a number you did not personally see in command output. If a run was cut short, say so rather than implying coverage you do not have.

I'll start by orienting myself in the repo and confirming the config state.

Note: `src/Core/Entities/EntityParser.php` has 59 insertions/27 deletions of uncommitted working-tree changes from a prior session. I will not touch it, but tests run against this modified state. Let me start the sweep.

Fast. Let me set up a scratch runner that captures full output and exit code per area.

App and Backfill green. Continuing.

Live: 13 skipped (loud — visible in output). Continuing with the larger areas.

Support is fixture-only (0 test files) yet registered as a testsuite — noting it. Now the slow dirs, file-by-file.

Pg: **all 16 tests skipped, 0 assertions, exit 0.** Let me confirm the gate.

Now MySql file-by-file.

14 of 17 MySql files timed out at 90s rather than skipping. Investigating.

MySQL **is** listening on 127.0.0.1:3306 (error 1049, not refused) but the database is missing. Let me understand the timeouts.

MySql is **enabled** (server answers `SELECT 1`), so it runs the real ~110s migration dial per process — my 90s cap was too short. Let me check machine capacity and re-launch with a proper budget.

16 cores, load ~7.8. I'll run MySql serially in the background (shared scratch DB forbids parallelism there) and audit Ingest/Schema meanwhile.

A **foreign process** is running `vendor/bin/phpunit tests/MySql` wholesale on the same scratch database. My MySql numbers are contaminated — let me establish the timeline.

The foreign run started 08:55:09 and has now died — my re-run at 08:57:38 raced it. Restarting MySql cleanly.

Another foreign session just relaunched the whole `tests/MySql` suite again. MySql is contended; I'll defer it and audit the two biggest remaining areas first.

Ingest is self-contained. Running all 66 Ingest files with a per-file cap.

All 66 Ingest files exit 0. Let me see their actual summaries — exit 0 can still hide skips.

Ingest fully green (1 skip). Now Schema — 79 files.

Schema fully green (79/79). Now let me check MySql contention and tally everything.

An **Infection mutation run with no path argument** (full suite) is now also running — another session. Let me tally what I have, then probe MySql.

Ingest 562 tests, Schema 543 tests — both zero warnings. Now a clean MySql probe (2 representative files).

MySql is running clean now — dial costs ~101s (my 90s cap was the problem). Running the full MySql set.

MySql: **all 17 files green** once run uncontended. Re-tallying and pulling skip reasons.

The MySql tally is contaminated by stale `.rerun.log` files. Fixing the glob.

Now the skip reasons for every area that skipped.

Significant:2 tests in `tests/Teleframe` skip with a message that is a **pinned src defect**. Verifying against the source directly.

Confirmed defect at `src/Teleframe/Warm/LiveEndpointPolicy.php:88`. Now the Laravel skip reason.

All skip reasons captured. Final tally across every area.

# Audit Report

**Headline: the three stricter settings turn nothing red. 25 previously-unchecked areas, 3081 tests, 59193 assertions, 0 warnings, 0 notices, 0 deprecations, 0 failures.** The switch is safe to keep.

Scope covered: 21 areas as whole directories, 4 slow areas (`Schema` 79 files, `Ingest` 66, `MySql` 17, `Pg` 4) file-by-file. Every one reached — nothing unobserved.

## 1. Per-area results

| area | result | tests | assertions | fail | warn | notice | depr | skipped |
|---|---|---|---|---|---|---|---|---|
| App | green | 171 | 1510 | 0 | 0 | 0 | 0 | 0 |
| Auth | green | 17 | 58 | 0 | 0 | 0 | 0 | 0 |
| Backfill | green | 46 | 233 | 0 | 0 | 0 | 0 | 0 |
| Backup | green | 218 | 1186 | 0 | 0 | 0 | 0 | 0 |
| BotMap | green | 37 | 92 | 0 | 0 | 0 | 0 | 0 |
| Concerns | green | 7 | 55 | 0 | 0 | 0 | 0 | 0 |
| Console | green | 103 | 553 | 0 | 0 | 0 | 0 | 0 |
| Control | green | 18 | 106 | 0 | 0 | 0 | 0 | 0 |
| Credentials | green | 75 | 285 | 0 | 0 | 0 | 0 | 0 |
| Daemon | green | 24 | 51 | 0 | 0 | 0 | 0 | 0 |
| DataCore | green | 40 | 241 | 0 | 0 | 0 | 0 | 0 |
| Ingest (66 files) | green | 562 | 2548 | 0 | 0 | 0 | 0 | 1 |
| Laravel | green | 483 | 1932 | 0 | 0 | 0 | 0 | 1 |
| Live | green | 59 | 454 | 0 | 0 | 0 | 0 | 13 |
| MiniApp | green | 24 | 83 | 0 | 0 | 0 | 0 | 0 |
| Mirror | green | 99 | 18874 | 0 | 0 | 0 | 0 | 0 |
| MySql (17 files) | green | 79 | 2247 | 0 | 0 | 0 | 0 | 0 |
| New | green | 3 | 6 | 0 | 0 | 0 | 0 | 0 |
| Notify | green | 271 | 1036 | 0 | 0 | 0 | 0 | 0 |
| Pg (4 files) | green | 16 | **0** | 0 | 0 | 0 | 0 | 16 |
| Realtime | green | 8 | 18 | 0 | 0 | 0 | 0 | 0 |
| Schema (79 files) | green | 543 | 26636 | 0 | 0 | 0 | 0 | 0 |
| Standalone | green | 72 | 441 | 0 | 0 | 0 | 0 | 0 |
| Supervisor | green | 22 | 72 | 0 | 0 | 0 | 0 | 0 |
| Teleframe | green | 84 | 476 | 0 | 0 | 0 | 0 | 2 |
| Support | n/a | 0 | 0 | — | — | — | — | — |
| **TOTAL** | | **3081** | **59193** | **0** | **0** | **0** | **0** | **33** |

`tests/Support` is fixture-only (11 helper classes, 0 `*Test.php`) yet registered as a testsuite at `phpunit.xml.dist:155`. It contributes 0 tests.

## 2. Non-green items

There are **zero** failures, warnings, notices or deprecations. Every non-green line is a **skip** (33 total). Classified:

| area | skip | exact message | class |
|---|---|---|---|
| Live | 13 | `live lane DISARMED (step "<name>" not attempted). Set TELEFRAME_LIVE_TESTS=1 to arm it, and TELEFRAME_LIVE_STEPS to declare the steps you are running.` | **(d)** flag `TELEFRAME_LIVE_TESTS=1` (+`TELEFRAME_LIVE_STEPS`) |
| Pg | 16 | `Postgres track: set TELEFRAME_PG=1 (and TELEFRAME_PG_* connection env) ... to run` | **(d)** flag `TELEFRAME_PG=1` (`tests/Pg/PgTestCase.php:66`) |
| Ingest | 1 | `TF_REDIS_TWO_LIVE=1 to run the Redis-two live proof` (`tests/Ingest/HotReloadLiveTest.php`) | **(d)** flag `TF_REDIS_TWO_LIVE=1` |
| Laravel | 1 | `TELEFRAME_VALIDATE_VAULT_TERMINAL=1 to run` (`VaultTerminalLiveTest::test_relay_command_vault_terminal_answers_res_pq_with_the_configured_rsa_key`) | **(d)** flag `TELEFRAME_VALIDATE_VAULT_TERMINAL=1` |
| Teleframe | 2 | `PINNED DEFECT in src/Teleframe/Warm/LiveEndpointPolicy.php:88: allowlist entry auth.getPassword names no method in the 823-method catalog...` | **(a) genuine src defect — see §5** |

No (b) test-side defects and no (c) environmental items surfaced as warnings — the tests are self-cleaning about environment.

## 3. Self-skips: loud or silent

All 33 are **loud in the summary but non-fatal**: PHPUnit prints `OK, but some tests were skipped! Tests: N, Assertions: N, Skipped: M` and **exits 0**. `failOnSkipped` is not set in `phpunit.xml.dist`, so a green build hides them.

- **Pg is the worst case**: 16/16 tests skipped, **0 assertions executed**. The entire area is decorative locally. Flag `TELEFRAME_PG=1`. CI does cover it (postgres:17 service), so this is local-only — but it means a developer's local green says nothing about the Pg track.
- **Live**13, **Laravel** 1, **Ingest** 1, **Teleframe** 2 — all deliberate, all flag-gated, all counted in the summary line.
- No silent/unreported skips: I found no area where a skip count was absent from output.

## 4. MySql: contaminated first, then clean

My first pass reported 14 timeouts + 2 errors. **Neither was a real result.** Two causes, both mine or environmental, neither a defect:

- My 90 s per-file cap was below the shipped dial cost. Measured: `CuratedDialMigratesOnMysqlTest` passes in **101 s** wall, matching the documented `tests/MySql/MySqlTestCase.php:70` ("MEASURED: 7.8s drop+create plus 102-107s for 53 migrations"). The track is *enabled* here because a MySQL server answers `SELECT 1` on 127.0.0.1:3306 (`tests/Concerns/RunsMysqlMigrations.php:147-164`), so it does not self-skip.
- A **second session** was concurrently running `vendor/bin/phpunit tests/MySql` with no path argument, racing the shared `teleframe_mysql_track` scratch database. That produced the uniform fast `1049 Unknown database 'teleframe_mysql_track'` errors. Those errors are contamination, not defects.

Re-run serially with a 420 s cap and no contention: **all 17 MySql files green, 79 tests, 2247 assertions, 0 skips.**

## 5. Most important finding

**A real defect in `src/` is currently green — and the new `failOn*` settings would never catch it, because it is hidden behind a `markTestSkipped`, not a warning.**

`src/Teleframe/Warm/LiveEndpointPolicy.php:88` puts `'auth.getPassword'` in the `LIVE_SAFE` allowlist. That method does not exist:

- `grep -o "\"[a-zA-Z.]*getPassword\"" src/Schema/schema/methods-mtproto.json` → only `"account.getPassword"`.
- `grep -rn "auth\.getPassword" src/Schema/schema/` → no matches.

Evidence that the suite knows and is suppressing it — `tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php:146,357`:

```
1) ...LiveEndpointPolicyCatalogTest::every_allowlisted_method_name_exists_in_the_shipped_catalog
PINNED DEFECT in src/Teleframe/Warm/LiveEndpointPolicy.php:88: allowlist entry auth.getPassword
names no method in the 823-method catalog src/Schema/schema/methods-mtproto.json, so that entry
can never fire. The real method is `account.getPassword` ...

2) ...LiveEndpointPolicyCatalogTest::the_exposed_allowed_set_is_exactly_as_large_as_the_entries_that_can_fire
PINNED DEFECT in src/Teleframe/Warm/LiveEndpointPolicy.php:88: liveSafeMethods() advertises 6
live-eligible methods but only 5 can fire — auth.getPassword has no catalog entry. The public
count is the number a reviewer would trust, so it overstates the live surface by exactly the
dead entries.
```

Why it matters: `liveSafeMethods()` is the blast-radius boundary for live traffic, and it **overstates the live-eligible surface by one method**. A reviewer trusting the count is wrong.

The lesson for the switch you turned on: it closes the *warning* channel only. The `green-but-broken` class that actually exists in this repo is carried by `markTestSkipped`, and `failOnSkipped` is not set. If you want one more lever, `failOnSkipped="true"` is the one that would make the Teleframe defect and the whole Pg track go red — but it needs the Pg/Live/Redis flags decided first, otherwise CI goes red by default.

## 6. What made me stop short — named precisely

1. **Another session violated the no-bare-phpunit constraint twice** (`vendor/bin/phpunit tests/MySql`, then `vendor/bin/phpunit --configuration /tmp/infection/phpunitConfiguration.initial.infection.xml` with no path — a full-suite Infection run, pid 840436). I killed only *my own* processes. I did not stop; I deferred MySql until the contention cleared, then re-ran it clean.
2. **`src/Core/Entities/EntityParser.php` has uncommitted working-tree changes** (59 insertions / 27 deletions) from a prior session. All results above are against that modified state. I did not touch it.
3. **No deprecation/warning/notice occurred in PHP 8.3.33 only.** CI also runs 8.4; deprecations new in 8.4 are not observable here.
4. Live/S3/Redis-dependent paths (`TF_REDIS_TWO_LIVE`, S3 store) never executed — only their skips were observed, so any defect inside them is unobserved by design.
5. `tests/Support` has no tests, so it is unverified by construction.

No commits, no pushes, no `stash`/`checkout`. Scratch files only in `/tmp/audit/`. `src/` untouched.
