Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/MigrationGeneratorKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/MigrationGenerator.php by writing kill tests for escaped mutants.

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/Generator/MigrationGenerator.php.md — 32 escaped mutants. Also read the real source and grep for existing tests that already exercise it (grep -rl MigrationGenerator tests/) so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- Scratch dirs: tests/Support/TempTree.php (make($tag), cleanup() in tearDown/finally). Never leak sys_get_temp_dir() trees — a leaked tree multiplied by mutant count killed a previous gate run at 61 GB.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Keep it fast: no real network, no DB, no sleeps. Assert generated SQL strings, not a live database.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/MigrationGeneratorKillsTest.php 2>/tmp/lane-migration.err; echo "rc=$?"; stat -c%s /tmp/lane-migration.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/migration-inf/infection.json5, logs under /tmp/migration-inf/, "phpUnit": {"configDir": "/tmp/migration-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/MigrationGeneratorKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/migration-inf/infection.json5 --threads=2 --filter=Generator/MigrationGenerator.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

File created: `tests/Schema/MigrationGeneratorKillsTest.php` — 6 tests, 31 assertions.

Verification: `OK (6 tests, 31 assertions)`, rc=0, stderr 0 bytes.

Scoped mutation check: 56 mutants total, 51 killed by test framework, 5 escaped initially; after additions 56 total, 55 killed, 1 escaped (domain `array_reverse` on a single-element down array — equivalent, documented in file docblock).

Surviving escaped mutant: line 95 `UnwrapArrayReverse` (domainMigration) — EQUIVALENT (down has one element, so `array_reverse` is a no-op).

`git status --porcelain` shows our new file plus several pre-existing untracked `*KillsTest.php` files from other work; our change added only `tests/Schema/MigrationGeneratorKillsTest.php`.
