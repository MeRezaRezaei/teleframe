READ-ONLY ADVERSARIAL AUDIT. Repo: /home/me/Documents/projects/teleframe, branch main. ABSOLUTE CONSTRAINTS: (1) Do NOT modify, create or delete ANY file. No git command that writes. Allowed: `git show`, `git diff`, `git log`, grep, read, ls, find. (2) Do NOT run the full `vendor/bin/phpunit`, no `composer verify` — the tree is DIRTY (two other agents are working) so a suite run reports their noise. Reason from source and TEST BODIES; you may read test files but do not execute the suite. (3) EVERY command bounded with `timeout -k 5 <seconds> <cmd>`. Exit 124 is a named reportable failure. (4) Never ask a question you can answer by reading code.

YOUR SLICE: TEST QUALITY. Do the tests actually pin the behaviour they claim, or do they assert on a summary/verdict object without ever exercising the real path?

Read these test files in full, plus the production classes they exercise:
- tests/Store/StoreMaintenanceWorkerActivityTest.php
- tests/Store/TemporalWorkerRegistrationTest.php
- tests/Store/WorkerSeamBindingsTest.php
- tests/Store/WorkerTickReachabilityTest.php
- tests/Store/ScheduleWorkerCoverageTest.php
- tests/Store/StoreMaintenanceScheduleSpecTest.php
- tests/Laravel/TstoreScheduleArmingTest.php
- tests/Store/SchedulePublisherDescriptionTest.php
- tests/Console/WorkerEntryPointTest.php
- tests/Standalone/PlainPhpLoadTest.php
- tests/Teleframe/StoreVaultDaemonCoverageTest.php
- tests/Store/StoreScheduleUpsertDouble.php
- tests/Store/Backup/TstoreBackupCommandTest.php

And the production code: src/Teleframe/Store/Schedules/Worker/*.php, src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php, src/Laravel/Console/TstoreCommand.php.

For EACH of these claimed behaviours, decide: is there a test that would FAIL if the behaviour regressed? Name the test method and quote the assertion. If NO test would fail, say "UNTESTED" and name exactly what regression would slip through.

CLAIMED BEHAVIOURS TO AUDIT:
1. `--buckets` precedence is exactly: schedule payload > `--buckets` CLI > command default. Which test method pins each of the THREE cases? Does any test pin the case "payload names an EMPTY list, and it still wins over a non-empty --buckets"? (That is the subtle one.) Does any test pin the case where the payload has `buckets => null`? Does a test pin that `buckets_source` can never be a value outside the three declared constants?
2. `buckets_source` is reported on EVERY tick. Which test method asserts it, and against what activity? Is the OTHER activity (`StorePruneActivity::prune()`, which returns only `['evicted' => ...]`) covered by any test that would notice a missing/inconsistent `buckets_source`? Is there a declared enum/const list of legal `buckets_source` values, and does any test enumerate it against the actual emitted values?
3. `WorkflowTypeCatalog::ACKNOWLEDGED_UNSERVED` empty + constructor map keeps the KNOWN-GAP branch reachable. Is the KNOWN-GAP branch covered by a test that constructs the catalog with a NON-EMPTY `$unserved`? Quote the test. Is there a test that asserts the shipped const is empty?
4. The "every type the tree produces is served with nothing acknowledged" test. READ IT CAREFULLY. Does it actually read producer source files, or does it compare two hand-maintained lists? If it compares lists, describe precisely the edit that would slip through (a new producer arming a brand-new type string) and name which tests, if any, would fail.
5. `WorkerTickReachabilityTest` — does it really reach the real SDK `Worker`/`WorkerFactory` and the real service method, or does it stop at a double? Does it exercise a real container -> LaravelWorkerBindings -> worker -> activity -> StoreService chain, and is the assertion on the real evicted count / walked count? Would it fail if `StoreSyncActivity` stopped calling `StoreService::syncRegistry()` and called something else?
6. `TstoreScheduleArmingTest` — does it prove an ARMED SCHEDULE (server-side), or does it use `StoreScheduleUpsertDouble` throughout? If the double is the only thing ever exercised, is there ANY test that proves `SdkTemporalScheduleClient::createOrUpdateSchedule()` is actually reachable and would create a real schedule? Quote.
7. `SchedulePublisherDescriptionTest` — does it machine-check that every named driver key has a real reader AND is paired with the arming command? Would it fail if a driver key were named but its `--install` command were deleted from the text? (Commit 0a68041d claims exactly this.)
8. `PlainPhpLoadTest` / `bin/standalone-smoke.php` — do they pin the DETERMINISTIC schedule ids of `StoreMaintenanceScheduleSpec`? Quote the assertion. Would a non-deterministic id (so re-arming STACKS a second schedule) fail a test?

ALSO: grep the whole tests/ tree for any test that mentions `buckets_source`, `defaultBuckets`, `SOURCE_SCHEDULE`, `SOURCE_WORKER_DEFAULT`, `SOURCE_COMMAND_DEFAULT`, `ACKNOWLEDGED`, `known gap`, `KNOWN GAP` and report every hit with file:line. I want the total coverage picture, not a sample.

REPORT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — quoted evidence — what must change.
- A coverage table: claimed behaviour -> test method (file:line) -> would it fail on regression? yes/no/partly.
- List every claimed behaviour that is UNTESTED.
- Strongest falsification you attempted (e.g. "I checked whether mutating X would fail any test" — you may READ tests to answer, do NOT edit production or test files) + outcome.
- Clean areas: say so and name what you tried.

Return this as your final message. Do not modify anything.

I'll start by reading the test files and production code in parallel.

Now let me read the production code and key test files.
