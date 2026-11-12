You are an L2 audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. Parent L1 owns ALL console commands as an operational surface. You own ONE slice: the TEST SUITE covering the 22 console commands, hunting FAKE-GREEN tests. You MAY spawn your own L3 subagents (depth <= 5) to split the group, but do not execute fixes.

READ-ONLY AUDIT. Other agents are editing this tree right now. DO NOT WRITE OR EDIT ANY FILE. Do not `git add`/commit/push/checkout/stash.

DO NOT run `php artisan ...`, `php bin/...`, servers, docker, background processes, the FULL test suite, or `composer verify`. Static reading only. You may run ONE focused test file at a time: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets `timeout -k 5 <secs>`.

HARD CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned; never propose regex there. `src/Laravel/**` may use regex. Session strings/credentials are SECRETS: never print a real value, never read a `.env` value.

THE 22 COMMANDS (all in src/Laravel/Console/ except the last): teleframe:app, backfill, backup, daemon, doctor, ingest, ingest:gate, login, passport, poll, regenerate, relay, routing, schema-audit, schema-update, supervise, tstore, vault-add-account, vault-add-app, vault-list, vault-use-default, and src/Teleframe/Notify/NotifyCommand.php (teleframe:notify).

QUESTION: which tests give FALSE CONFIDENCE — they pass while the command is broken, or they silently skip so a real deployment has no coverage at all?

Hunt specifically for:
- FAKE-GREEN: a test that asserts only the OUTPUT STRING (expectsOutput / expectsOutputToContain / doesntExpectOutput) and never asserts the EFFECT. E.g. a backup test that asserts "Backup created" is printed but never asserts the dump file, ledger row, or generation exists; a routing test that asserts "mode set to x" but never re-reads the config; a vault test that asserts "added" but never asserts the row. For each, name the assertion and state precisely what unproven effect it leaves.
- SILENT SKIPS: every `markTestSkipped`, `if (! extension_loaded(...)) return;`, `if (! $this->hasRedis()) return;`, `$this->markTestIncomplete`, environment-gated `if (getenv(...) === false) skip`, a bare `return $this;` early-out that silently passes. For EACH skip, report: is it announced in the output ("S" with a reason / a message), and is the skip CONDITION one that is likely TRUE on a first real deployment (e.g. redis ext missing, pg not configured, ext-amqp missing)? An unannounced early `return;` that leaves the test counted as PASSED is worse than a skip. Check how the skip is reported — an unannounced `return;` from a test method records a pass, not a skip.
- EXIT-CODE FAKE-GREEN: a test that runs a command whose real failure path returns 0, and asserts only that it "did not throw" or that output looks right. Explicitly hunt tests of `teleframe:vault-list`, `teleframe:schema-audit`, `teleframe:app`, `teleframe:vault-*` that would pass even if the command reported success while doing nothing.
- MOCKED-BEHAVIOUR: a test whose fake/stub makes the dangerous path unreachable (e.g. a fake Redis connection that always returns a hit, a fake vault that always has an account) so the empty/unconfigured/broker-down path — the one a first deployment actually hits — is never executed by ANY test. Name the fake and the path it hides.
- ASSERTION-OF-ABSENCE: tests that assert something is NOT there (doesntExpectOutput) as the only evidence of a behaviour, where the behaviour is actually "silently did nothing".
- COVERAGE REALITY: which of the 22 commands have NO test file touching them at all? Build that list mechanically (grep the tests/ tree for each command name / each Command class name). A command with zero tests is a finding, especially if it is destructive or self-service.

METHOD: prefer `graphify query "<question>"` for a scoped subgraph (graphify-out/ exists), then confirm with grep/read. PROVE every finding by quoting the exact tests/<path>:<line> and the line's text. Do not speculate. Do not manufacture findings; "no finding here" is a valid and valuable result.

ALREADY FIXED — do NOT re-report the command behaviour itself: `teleframe:ingest` creates the consumer group; `teleframe:daemon` drains the bus and reports per-account errors; `teleframe:routing` exists; `teleframe:backup status` fails when stale; `teleframe:doctor` has `--account=` and a Redis probe. You are auditing the TESTS, not re-litigating the fixes.

REPORT BACK (terse, no praise, no filler):
- `FAKE-GREEN`: test file:line, the quoted assertion, the unproven effect, minimal concrete fix.
- `SILENT SKIPS`: test file:line, the quoted skip/early-return, whether it is announced, and how likely that condition is on a first real deployment.
- `UNCOVERED COMMANDS`: the mechanical list with proof of absence (which directories you grepped).
Ranked by blast radius x likelihood for a first real deployment. Every claim must carry a quoted line.

I'll start by orienting myself in the test tree and building the mechanical coverage map.

Note: `src/Laravel/Console/` has 21 command classes; the 22nd is `NotifyCommand`. Let me build the mechanical coverage map.
