DIAGNOSE + FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive file: `tests/Schema/FidelityAuditIsCurrentTest.php`. Touch NOTHING else.

CI went red with a failure nobody predicted:

```
1) …FidelityAuditIsCurrentTest
Failed asserting that null is of type array.
tests/Schema/FidelityAuditIsCurrentTest.php:990
  called from :858
  called from :665

Root cause, from the CI log immediately above it:
Fatal error: Uncaught PDOException: could not find driver
in /__w/teleframe/teleframe/bin/audit-fidelity.php:382
Stack trace:
#0 bin/audit-fidelity.php(382): PDO->__construct('mysql:host=127....', 'teleframe_track', …)
#1 bin/audit-fidelity.php(1032): bootDialect('mysql')
```

So: the `regen-gates.yml` job runs this test, that job has NO `pdo_mysql` and no MySQL service, the auditor subprocess fatals on the missing driver, and the test ends up asserting against `null`.

THE FAILURE MODE THIS IS, precisely, and it matters more than a normal red test: a gate that DEGRADES TO A NO-OP while appearing to run. Read `tests/Schema/FidelityAuditIsCurrentTest.php` around lines 655-680 first — there is already an early return there:

```php
if ($fresh === null) {
    $this->driftIsOwnedByAGate($engine);
    return;
}
```

which is why some paths survive and this one does not. The documented limit in that file says this shard has no MySQL and no pdo_mysql.

TASKS — in this order:

1. REPRODUCE the null locally. `timeout -k 5 600 vendor/bin/phpunit --no-coverage --filter test_the_committed_report tests/Schema/FidelityAuditIsCurrentTest.php 2>&1 | tail -30`. If the filter matches nothing, run the whole file bounded. Establish WHICH test produces "null is of type array" and confirm it is the missing-driver path.

2. DIAGNOSE before fixing. State precisely: which assertion receives null, which variable is null, and why the existing `$fresh === null` early-return did not catch this one. Do not guess — read the code.

3. DECIDE the right shape and record the reasoning. Two honest options:
   (a) The driver check is a HARD precondition: if `pdo_mysql` is absent, skip the test with an explicit `markTestSkipped` naming the missing driver — a skip that says WHY, which is honest and is what the rest of this repo does.
   (b) The test must FAIL when it cannot measure, because a skipped fidelity gate is indistinguishable from a green one.
   Pick ONE, say which and why in one line, and implement it. Note the repo precedent: `RunsMysqlMigrations.php:147-164` returns `true` on `TELEFRAME_MYSQL=1` *before opening a socket* specifically so a forced run raises the real error instead of skipping — that is the philosophy, and it argues for (b) under a force flag with (a) as the unforced default. Reconcile that with whatever you choose.

4. Do NOT weaken any existing assertion to make it pass. The existing non-vacuity assertions at ~:223, :482, :594, :636 and the D-024 regression gate at :278 are load-bearing; if your fix would touch one, STOP and report instead.

5. Verify, quoting real output:
   - timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/FidelityAuditIsCurrentTest.php 2>&1 | tail -25
   - php -r 'print_r(PDO::getAvailableDrivers());'   (report whether mysql is present here)
   - timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress tests/Schema/FidelityAuditIsCurrentTest.php

HARD RULES: Do NOT edit bin/audit-fidelity.php — a sibling concern, and that file is the subject of a separate plan. One test class per file; edit in place. Never hand-edit @generated artifacts. Do NOT touch src/**, composer.json, ci/**, or any other test file. Every command needs `timeout -k 5 <secs>`. Do NOT commit.

Return: which test and which assertion (file:line), the option you chose and why (1 line), and per-command exit code + last 3 lines.

I'll start by reading the test file to understand the structure.

Reproduced byte-for-byte. Now the fix.

Now the constants:

Now the new regression test, placed after the drift test:

Now `auditOn` and the two helpers:

Two findings: phpstan bans `preg_*` repo-wide, and three files outside my lane were already dirty. Fixing the first:

## Which test, which assertion

`test_the_committed_report_is_the_tool_output_and_has_not_drifted` — `self::assertIsArray($decoded)` at `tests/Schema/FidelityAuditIsCurrentTest.php:990` (in `decode()`), called from `:858` (`auditOn()`), called from `:665`.

**Why the `$fresh === null` early return did not catch it:** the null was never produced. `auditOn()` classified "engine unreachable" by `trim($stdout) === ''` at `:840` — and on the runner that is false, because PHP prints an uncaught fatal to **STDOUT** under `display_errors`. The missing-driver fatal produced 409 bytes of stack trace on the pipe the test reads as its report, so the connection-level branch was skipped, `json_decode()` was handed a stack trace, and `$decoded` was `null`. Reproduced locally with a driverless ini (`PHP_INI_SCAN_DIR` without `20-pdo_mysql.ini` + `display_errors=1`): byte-identical trace `990 ← 858 ← 665`.

## Option chosen

**(b), with the repo's force-flag escalation** — never `markTestSkipped`, because `driftIsOwnedByAGate()` already returns a *verdict* for an unreachable engine and a skip would delete the named-CI-owner assertion that guards against a rotting gate; `TELEFRAME_MYSQL=1` escalates to a hard failure instead of delegating, matching `RunsMysqlMigrations::mysqlTrackEnabled()` returning `true` before it opens a socket.

Changed only in the one file: `classifyRun()` classifies by **diagnostics** (`could not find driver|PDOException|Connection refused|getaddrinfo|Access denied`, both streams, zero-regex via `str_contains`) instead of by absence of output; a run that already started emitting JSON is never filed as unreachable. Added `test_a_missing_pdo_driver_is_an_unreachable_engine_and_not_a_broken_tool` pinning all six classifications. No existing assertion touched.

## Commands

| command | exit | last 3 lines |
|---|---|---|
| `phpunit --filter test_the_committed_report` (pre-fix, driverless emu) | 1 | `Failed asserting that null is of type array.` / `:990` / `:858` `:665` |
| same, post-fix (driverless emu) | 0 | `......... 1 / 1 (100%)` / `Time: 00:11.077` / `OK (1 test, 12 assertions)` |
| same + `TELEFRAME_MYSQL=1` (forced) | 1 | `TELEFRAME_MYSQL=1 forces this lane to measure mysql, and it cannot: … exit=255. output: Fatal error: Uncaught PDOException: could not find driver` |
| `phpunit tests/Schema/FidelityAuditIsCurrentTest.php` | 0 | `......... 9 / 9 (100%)` / `Time: 02:49.791, Memory: 32.50 MB` / `OK (9 tests, 204 assertions)` |
| same, driverless emulated (the CI shape) | 0 | `......... 9 / 9 (100%)` / `Time: 00:39.619` / `OK (9 tests, 168 assertions)` |
| `phpstan analyse --level=5 …FidelityAuditIsCurrentTest.php` | 0 | `Note: Using configuration file …/phpstan.neon.dist.` / `[OK] No errors` |
| `php -r 'print_r(PDO::getAvailableDrivers());'` | 0 | `mysql`, `pgsql`, `sqlite` — **mysql IS present here**; the failure only reproduces with `pdo_mysql` removed |

phpstan was red once on my first draft (`preg_match()` is banned repo-wide, not just in `src/`); fixed with literal `str_contains` matching.

⚠️ Three files **outside my lane** were already dirty when I started (mtimes 14:54–14:56, before my first write at 15:05): `docs/schema/mirror-relation-graph.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`. Not touched by me, not committed — a parallel lane's work is sitting in the shared worktree. Nothing committed.
