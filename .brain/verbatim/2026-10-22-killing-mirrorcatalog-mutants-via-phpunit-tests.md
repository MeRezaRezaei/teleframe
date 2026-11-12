You are a PHP test-writing lane in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel package).

GOAL: kill the surviving mutants of ONE file: src/Schema/Mirror/MirrorCatalog.php.

INPUT (read it fully first): /tmp/mutation-worktree/schema-mirror-2026-10-22/Mirror/MirrorCatalog.php.md — 53 escaped mutants, each with a line number, mutator name and a unified diff of the mutation. The diffs show exactly what the mutated code does; an assertion that fails under that diff kills the mutant.

YOU OWN EXACTLY ONE FILE: tests/Schema/Mirror/MirrorCatalogKillsTest.php (it already exists — extend it, do not replace it wholesale, do not delete existing tests). Do NOT edit any file under src/. Do NOT edit any other test file. Do NOT touch shared helpers; build any fixture inside your file.

HOW TO WORK:
1. Read the survivor markdown and src/Schema/Mirror/MirrorCatalog.php.
2. Read the existing tests/Schema/Mirror/MirrorCatalogKillsTest.php to learn the boot pattern and what is already killed — do not duplicate an existing assertion.
3. For each surviving mutant, add the smallest assertion that distinguishes it from the real code. Prefer observable behaviour (loaded table names, column specs, thrown exceptions, returned arrays) over reflection. Catalog fixtures are in src/Schema/schema/*.json and TL sources; use SchemaArtifacts::catalog() and TlParser the way the existing test does.
4. Verify ONLY your file:
   cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/Mirror/MirrorCatalogKillsTest.php
   Iterate until green and fast. Do NOT run the whole suite. Do NOT run Infection (a long measurement gate owns the CPU right now).
5. Match existing style (final class, strict_types, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror).

HARD RULES
- Zero preg_* in src/ (you are not editing src anyway).
- No comments unless the file already uses them for the same purpose.
- Never `git commit`, never `git add`, never `git checkout`, never touch git at all.
- If a survivor is genuinely unkillable without editing src/, skip it and say which and why.

RETURN (final message, concise): test method names added, survivor entries each targets, the final phpunit output line, skipped survivors with reasons, and the absolute path of the file you changed. If you could not make progress, say exactly where you stopped and quote the error.

Added 20 methods covering survivors 41–45, 48–50, 54–57–60, 61–67, 69–78, 80–90; survivors 46–47, 68, 79, 91–93 skipped (pathologically deep JSON; boolean return value never observed; no observable difference; constructor names globally unique). Final: `OK (63 tests, 70 assertions)`. Changed: /home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCatalogKillsTest.php.
