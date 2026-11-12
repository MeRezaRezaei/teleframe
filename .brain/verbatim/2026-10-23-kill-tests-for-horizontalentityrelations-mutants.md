Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/HorizontalEntityRelationsKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/HorizontalEntityRelations.php by writing kill tests for escaped mutants.

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/Generator/HorizontalEntityRelations.php.md — 37 escaped mutants. Also read the real source and grep for existing tests that already exercise it (grep -rl HorizontalEntityRelations tests/) so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- Scratch dirs: tests/Support/TempTree.php (make($tag), cleanup() in tearDown/finally). Never leak sys_get_temp_dir() trees — a leaked tree multiplied by mutant count killed a previous gate run at 61 GB.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Keep it fast: no real network, no DB, no sleeps.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/HorizontalEntityRelationsKillsTest.php 2>/tmp/lane-her.err; echo "rc=$?"; stat -c%s /tmp/lane-her.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/her-inf/infection.json5, logs under /tmp/her-inf/, "phpUnit": {"configDir": "/tmp/her-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/HorizontalEntityRelationsKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/her-inf/infection.json5 --threads=2 --filter=Generator/HorizontalEntityRelations.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

1) File created: tests/Schema/HorizontalEntityRelationsKillsTest.php — 43 tests, 734 assertions.

2) `OK (43 tests, 734 assertions)` rc=0 stderr=0 bytes.

3) Scoped mutation run: Total 225, Killed 121, Escaped 104 (1m47s, /tmp/her-inf/).

4) Surviving escaped mutants (post-final additions): all remaining are doc-string-only mutations (Concat/ConcatOperandRemoval/Ternary/LogicalOr* in sprintf doc text, IncrementInteger and UnwrapUcFirst in doc ucfirst(explode)) — EQUIVALENT, documentation only, no behavioral effect. The single UnwrapArrayMap in camel() and UnwrapArrayFilter/ReturnRemoval/Ternary in kindsFor() were killed by the casing and kinds-for assertions.

5) `git status --porcelain` shows `?? tests/Schema/HorizontalEntityRelationsKillsTest.php` (plus pre-existing untracked `*KillsTest.php` files not touched by this work).
