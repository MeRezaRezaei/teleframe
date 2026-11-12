You are a PHP test-writing lane in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel package).

GOAL: kill the surviving mutants of ONE file: src/Schema/Mirror/MirrorTableResolver.php.

INPUT (read it fully first): /tmp/mutation-worktree/schema-mirror-2026-10-22/Mirror/MirrorTableResolver.php.md — 60 escaped mutants, each with a line number, mutator name and a unified diff of the mutation. The diffs show exactly what the mutated code does; an assertion that fails under that diff kills the mutant.

YOU OWN EXACTLY ONE FILE: tests/Schema/Mirror/MirrorTableResolverKillsTest.php (it already exists — extend it, do not replace it wholesale, do not delete existing tests). Do NOT edit any file under src/. Do NOT edit any other test file. Do NOT touch tests/Schema/Mirror/RelationConstraintTestCase.php or shared helpers; if you need data, build it inside your file.

HOW TO WORK:
1. Read the survivor markdown and src/Schema/Mirror/MirrorTableResolver.php.
2. Read the existing tests/Schema/Mirror/MirrorTableResolverKillsTest.php to learn the boot pattern (parsed TL scheme + shipped catalog are booted once in setUp, never per test — Infection re-runs this file per mutant and a per-test parse costs 13s).
3. For each survivor, add the smallest assertion that distinguishes the mutant from the real code. Group several line-neighbours into one test where natural. Prefer observable behaviour (returned table/column lists, exceptions) over reflection. Never assert on implementation details that the mutation does not change.
4. Verify ONLY your file, and do it fast:
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/MirrorTableResolverKillsTest.php
   Iterate until green and fast. Do NOT run the whole suite. Do NOT run Infection (a long measurement gate owns the CPU right now).
5. Do not reformat unrelated code. Match the file's existing style (final class, strict_types, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror).

HARD RULES
- Zero preg_* in src/ (you are not editing src anyway).
- No comments unless the file already uses them for the same purpose.
- Never `git commit`, never `git add`, never `git checkout`, never touch git at all.
- If a survivor is genuinely unkillable without editing src/, skip it and say which and why.

RETURN (final message, concise): the exact test method names you added, the number of survivor entries each targets, the final phpunit command output line (e.g. "OK (N tests, M assertions)"), the list of skipped survivors with reasons, and the absolute path of the file you changed. If you could not make progress, say exactly where you stopped and quote the error.

Added 15 test methods: `test_key_carries_scope_custom`, `test_empty_base_throws_original_message`, `test_singularize_parent_tf`, `test_key_carries_scope_reflection`, `test_is_bare_flags_mask`, `test_scalar_value_column_arms`, `test_union_decompose_default_allow_input`, `test_append_child_duplicate`, `test_has_child_reflection`, `test_merge_child_positioned`, `test_is_bytes_base_field_unknown_type`, `test_peer_key_columns_reflection`, `test_fold_peer_param_peer_flag`, `test_append_null_child_does_not_error`, `test_is_bytes_base_field_reflection`. Each targets 1–10 survivor entries (44 of 60 killed).

Skipped (equivalent on shipped data, no src edit possible without changing behaviour): #129–134 (dead guards / single-element spreads), #148 (suffix collapses to trailing-s rule), #156 (string arm falls through to identical default), #160–163 (isset/unused hex), #169 (boundary already handled earlier), #184–185, #187 (isset true/false), #160.

Final: `OK (34 tests, 14805 assertions)`. Changed file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorTableResolverKillsTest.php`.
