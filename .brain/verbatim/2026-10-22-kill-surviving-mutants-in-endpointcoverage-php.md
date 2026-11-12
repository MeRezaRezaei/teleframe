You are a PHP test-writing lane in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel package).

GOAL: kill the surviving mutants of ONE file: src/Schema/Mirror/EndpointCoverage.php (13 escaped mutants).

INPUT (read fully first): /tmp/mutation-worktree/schema-mirror-2026-10-22/Mirror/EndpointCoverage.php.md — each entry has a line number, mutator name and a unified diff of the mutation.

YOU OWN EXACTLY ONE FILE: tests/Schema/Mirror/EndpointCoverageKillsTest.php (it already exists — extend it, do not replace it wholesale, do not delete existing tests). Do NOT edit any file under src/. Do NOT edit any other test file. Do NOT touch shared helpers; build fixtures inside your file.

HOW TO WORK:
1. Read the survivor markdown and src/Schema/Mirror/EndpointCoverage.php.
2. Read the existing tests/Schema/Mirror/EndpointCoverageKillsTest.php and EndpointCoverageFocusedTest.php to learn what is already covered — do not duplicate.
3. For each surviving mutant add the smallest assertion that distinguishes it from the real code. Prefer observable behaviour (coverage verdicts, lists, exceptions) over reflection.
4. Verify ONLY your file:
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/EndpointCoverageKillsTest.php
   Iterate until green and fast. Do NOT run the whole suite. Do NOT run Infection (a long measurement gate owns the CPU right now).
5. Match existing style (final class, strict_types, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror).

HARD RULES
- No edits under src/. No comments unless the file already uses them for the same purpose.
- Never `git commit`, never `git add`, never `git checkout`, never touch git at all.
- If a survivor is genuinely unkillable without editing src/, skip it and say which and why.

RETURN (final message, concise): test method names added, survivor entries targeted, the final phpunit output line, skipped survivors with reasons, and the absolute path changed.

Added 8 test methods: `test_root_fact_loop_continues_past_non_update_ctor`, `test_nested_source_loop_runs`, `test_nested_source_skips_only_missing_carried_types`, `test_nested_source_inner_loop_runs`, `test_nested_source_inner_loop_continues_past_non_update_ctor`, `test_carried_update_fields_keeps_all_fields`, `test_unique_removes_duplicate_tables`, `test_unique_reindexes_tables`.

Targeted survivors: 30, 31, 32, 33, 36, 38, 39, 40.

Skipped: 28, 29, 34 (CastString on already-string keys/values — no observable difference), 35 (collects non-update ctor names into `nestedSource`, but only update-prefixed names are ever consulted), 37 (params with baseType `Update` are always `vector` or `ref` kind, so the mutant condition is equivalent).

Final: `OK (27 tests, 917 assertions)`.

Changed: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/EndpointCoverageKillsTest.php`
