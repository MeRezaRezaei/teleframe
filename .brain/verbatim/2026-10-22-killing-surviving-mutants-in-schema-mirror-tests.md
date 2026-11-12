You are a PHP test-writing lane in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel package).

GOAL: kill the surviving mutants of TWO files, in this priority order:
1. src/Schema/Mirror/PinsDeclaredForeignKeyLegs.php — 28 escaped mutants
2. src/Schema/Mirror/MirrorRelationPlan.php — 25 escaped mutants

INPUT (read fully first):
- /tmp/mutation-worktree/schema-mirror-2026-10-22/Eloquent/PinsDeclaredForeignKeyLegs.php.md
- /tmp/mutation-worktree/schema-mirror-2026-10-22/Mirror/MirrorRelationPlan.php.md
Each entry has a line number, mutator name and a unified diff of the mutation.

YOU OWN EXACTLY TWO FILES: tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php and tests/Schema/Mirror/MirrorRelationPlanKillsTest.php (both already exist — extend them, do not replace wholesale, do not delete existing tests). Do NOT edit any file under src/. Do NOT edit any other test file. Do NOT touch shared helpers; build fixtures inside your own files.

HOW TO WORK:
1. Read both survivor markdowns and both source files.
2. Read both existing kill tests to learn the boot pattern and avoid duplicating existing assertions.
3. For each surviving mutant add the smallest assertion that distinguishes it from the real code. Prefer observable behaviour (relation plans, pinned legs/columns, thrown exceptions) over reflection.
4. Verify ONLY your files, one at a time:
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/MirrorRelationPlanKillsTest.php
   Iterate until both are green and fast. Do NOT run the whole suite. Do NOT run Infection (a long measurement gate owns the CPU right now).
5. Match existing style (final class, strict_types, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror).

HARD RULES
- Zero preg_* in src/ (you are not editing src anyway).
- No comments unless the file already uses them for the same purpose.
- Never `git commit`, never `git add`, never `git checkout`, never touch git at all.
- If a survivor is genuinely unkillable without editing src/, skip it and say which and why.

RETURN (final message, concise): per file, the test method names added, survivor entries targeted, the final phpunit output line, skipped survivors with reasons, and the absolute paths changed. If you could not make progress, say exactly where you stopped and quote the error.

Added tests:

Pins (`tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php`): `test_declared_key_legs_memo_is_reused` (survivor 1), `test_constraints_flag_is_reused` (survivor 2), `test_cache_key_contains_all_components` (survivors 4–15). Final: `OK (8 tests, 20 assertions)`.

Mirror (`tests/Schema/Mirror/MirrorRelationPlanKillsTest.php`): `test_resolved_catalog_is_reused` (123), `test_passed_catalog_is_respected` (104), `test_nested_source_declaring_finds_declared_source` (122), `test_nested_source_declaring_null_catalog_returns_null` (121), `test_discriminator_prefers_longest_base` (126, 127), `test_discriminator_requires_matching_id` (128), `test_legs_onto_child_has_no_duplicates` (125). Final: `OK (23 tests, 1022 assertions)`.

Skipped (unkillable on shipped data): Pins 3 (coalesce read always `[]`, recomputation identical), 16 (array identity not observable; `===` compares values), 17/18/19/20 (no multi-FK or bare-not-last cases), 21–27 (tenant fallback never reached), 28 (already killed by `test_no_constraints_disables_pinning`). Mirror 105 (no empty-PK parents except ingest_clues), 106 (keys don't affect output), 107/108 (empty `via`), 109/110 (empty reachability), 111–114 (`ksort` on already-sorted list), 115/116/120 (DB already returns strings), 117 (no multiple primary indexes), 118 (`i=1` candidate `tf` is never a table), 119 (no candidate where longest fails but shorter covers), 124 (would require deleting a committed file).

Changed: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php`, `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorRelationPlanKillsTest.php`. src untouched.
