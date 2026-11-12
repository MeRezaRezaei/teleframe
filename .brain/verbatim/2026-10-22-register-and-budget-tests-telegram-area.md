You are a sub-agent lane in /home/codeh/Documents/projects/teleframe-leak-repair (branch fix/public-history-instrument-and-repair, worktree). DO NOT push/commit. Every command carries `timeout -k 5 <secs>`. Fix-up contract: state the existing RED from CI (already pasted below) before fixing, then prove GREEN locally.

CI RED (run 39745162377, tip 4da370573, both matrix legs, verbatim):
- "FAIL  area \"Telegram\" has NO budget — a suite that is not budgeted is a suite nobody decided was acceptable" (gate: composer test-budget / bin/check-test-wallclock-budget.php; "areas on disk: 38   budgets declared: 37").
- shard-5: "these test directories exist but no <testsuite> registers them, so composer verify ne[ver runs them]" → Failed asserting [] == ['tests/Telegram'] (test MeRezaRezaei\Teleframe\Tests\Concerns\TestSuiteRegistrationTest::every_test_director[y_is_registered], tests/Concerns/TestSuiteRegistrationTest.php:63).

Task: register + budget the tests/Telegram area (7 files under tests/Telegram/MultiSession/: BusinessConnectionHandlerTest, ChannelEventDispatcherTest, LoopDetectorTest, ProgramVersionManagerCycle18IntegrationTest, ProgramVersionManagerIntegrationTest, ProgramVersionManagerSimpleTest, SessionRouterIntegrationTest — Cycle 17/18 leftover, commit 7c3db72e lineage).
1. Read phpunit.xml.dist testsuites (they exist per-area: Core, Bot, Laravel, ..., Teleframe at ~:109, Teleframe->Control->Store->Vault->Mirror->New). Add `<testsuite name="Telegram">` following the exact pattern of lines 109-124 (read them first to copy directory-glob syntax) placed after the Teleframe suite. Do NOT touch other suites.
2. Read bin/check-test-wallclock-budget.php fully (esp. lines 86-230) to see the accepted budget entry schema (kind measured/hand-declared/assumed?, source, measured_at, over_target) and where it reads ci/shard-timings-raw.tsv. Then MEASURE the area locally: `timeout -k 5 300 php -d zend_extension=zend_test.so -d ... -d memory_limit=1G vendor/bin/phpunit tests/Telegram --no-progress` — record WALL time (use `time -p` or /usr/bin/time). If any file hangs, note it. NO full-suite runs, NO other directories.
3. Add ONE area entry "Telegram" to ci/shard-budgets.json there in the `areas` map, syntactically identical to neighbors; kind/source/measured_at must truthfully describe how you measured (e.g. kind "measured", source "local vendor/bin/phpunit tests/Telegram on 2026-10-22", measured_at "2026-10-22"). If the gate REQUIRES tsv provenance, read its rules and satisfy the cheapest honest alternative it accepts (e.g. add the number to ci/shard-timings-raw.tsv with the same schema rows as siblings — read 3 sibling rows first and copy format exactly).
4. The verify-php.yml shards run EXPLICIT directory lists (its phpunit invocation in the CI log was "phpunit tests/Concerns tests/Control tests/Core tests/Handler tests/Identity tests/Inge…"). Find where those shard lists live (.github/workflows/verify-php.yml and/or bin/run-phpunit-shard.php / a config) and add tests/Telegram to exactly ONE shard whose current sibling content is fastest (compare via ci/shard-budgets.json seconds) so the suite is actually RUN and the rollup's "shards ran vs suite" comparison stays satisfied.
5. Prove GREEN: run `timeout -k 5 60 php bin/check-test-wallclock-budget.php` (or `composer test-budget` with timeout 120) and `timeout -k 5 120 vendor/bin/phpunit tests/Concerns/TestSuiteRegistrationTest.php`. Paste both outputs.

Constraints: only the files named above (+ shard/budget config if it lives elsewhere — report the path); never vendor/ never composer.lock; never modify src/. Return COMPLETE with diffs and pasted green outputs. Nested subagents allowed if collected via get_delegation_status before finishing.

COMPLETE.

Changes:
- phpunit.xml.dist: added `<testsuite name="Telegram">` after Teleframe suite.
- ci/shard-budgets.json: added Telegram entry (1.245s, measured, 2026-10-22).
- ci/shard-timings-raw.tsv: added Telegram row (1.245053873, exit 0).
- ci/phpunit-shards.json: added tests/Telegram to shard-6.

GREEN:
- `php bin/check-test-wallclock-budget.php`: "areas on disk: 38 budgets declared: 38 measured: 28 unmeasured: 0 RESULT: PASS"
- `vendor/bin/phpunit tests/Concerns/TestSuiteRegistrationTest.php`: "OK (2 tests, 7 assertions)"
- `bin/verify-shard-partition.php`: "SHARD PARTITION OK"
