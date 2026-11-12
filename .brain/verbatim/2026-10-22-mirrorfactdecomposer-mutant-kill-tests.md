You are a PHP test-writing lane in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel package).

GOAL: kill the surviving mutants of ONE file: src/Schema/Mirror/MirrorFactDecomposer.php (10 escaped mutants).

INPUT (read fully first): /tmp/mutation-worktree/schema-mirror-2026-10-22/Mirror/MirrorFactDecomposer.php.md — each entry has a line number, mutator name and a unified diff of the mutation.

YOU OWN EXACTLY ONE FILE: tests/Schema/Mirror/MirrorFactDecomposerKillsTest.php (it already exists — extend it, do not replace it wholesale, do not delete existing tests). Do NOT edit any file under src/. Do NOT edit any other test file. Do NOT touch shared helpers; build fixtures inside your file.

HOW TO WORK:
1. Read the survivor markdown and src/Schema/Mirror/MirrorFactDecomposer.php.
2. Read the existing kill test to learn the boot pattern and avoid duplicating existing assertions.
3. For each surviving mutant add the smallest assertion that distinguishes it from the real code. Prefer observable behaviour (decomposed fact rows/columns, thrown exceptions) over reflection.
4. Verify ONLY your file:
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/MirrorFactDecomposerKillsTest.php
   Iterate until green and fast. Do NOT run the whole suite. Do NOT run Infection (a long measurement gate owns the CPU right now).
5. Match existing style (final class, strict_types, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror).

HARD RULES
- No edits under src/. No comments unless the file already uses them for the same purpose.
- Never `git commit`, never `git add`, never `git checkout`, never touch git at all.
- If a survivor is genuinely unkillable without editing src/, skip it and say which and why.

RETURN (final message, concise): test method names added, survivor entries targeted, the final phpunit output line, skipped survivors with reasons, and the absolute path changed.

Added methods: `test_key_missing_clue_includes_cannot_place_suffix`, `test_missing_key_column_does_not_abort_subsequent_columns`, `test_positioned_invalid_list_does_not_abort_subsequent_children`, `test_peer_type_zero_emits_unresolvable_clue`, `test_unresolvable_peer_does_not_write_zero`. Targeted survivors 94, 95, 98, 101, 103.

Skipped: 96 (`keyValue` non-dotted early return is behaviorally equivalent to the fallthrough), 97 (`substr` already returns `string` in PHP 8.3), 99/100 (the `$field === 'peer_id'` branch is never taken — no shipped peer column has that stem), 102 (clue count/text identical under both branches across the paired columns).

Final: `OK (27 tests, 47 assertions)`. Changed: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorFactDecomposerKillsTest.php`.
