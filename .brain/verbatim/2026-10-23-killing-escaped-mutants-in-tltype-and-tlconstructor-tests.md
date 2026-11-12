Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY TWO files: tests/Schema/TlTypeKillsTest.php and tests/Schema/TlConstructorKillsTest.php (both namespace MeRezaRezaei\Teleframe\Tests\Schema, final classes extending PHPUnit\Framework\TestCase).

TASK: kill the escaped mutants of src/Schema/Generator/Model/TlType.php (1) and src/Schema/Generator/Model/TlConstructor.php (3).

INPUT DOSSIERS: /tmp/mutation-worktree/schema-core/Generator/Model/TlType.php.md and /tmp/mutation-worktree/schema-core/Generator/Model/TlConstructor.php.md. Read both real sources plus grep -rl 'TlType\|TlConstructor' tests/ for existing coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Fast: no network, no DB, no sleeps.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TlTypeKillsTest.php tests/Schema/TlConstructorKillsTest.php 2>/tmp/lane-tlmodel.err; echo "rc=$?"; stat -c%s /tmp/lane-tlmodel.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/tlmodel-inf/infection.json5, logs under /tmp/tlmodel-inf/, "phpUnit": {"configDir": "/tmp/tlmodel-inf"}, phpunit.xml there listing both your test files. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/infection --configuration=/tmp/tlmodel-inf/infection.json5 --threads=2 --filter=Model/Tl
Read summary.json. If >600s, abandon and report phpunit only.

REPORT BACK:
1) files created + test/assertion counts
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your two new test files from your work

Files: tests/Schema/TlTypeKillsTest.php (2 tests, 4 assertions), tests/Schema/TlConstructorKillsTest.php (3 tests, 8 assertions).

`OK (5 tests, 12 assertions)`, rc=0, stderr 0 bytes.

Scoped mutation: 119 total, 48 killed, 72 escaped; TlType 1 escaped (CastInt, equivalent), TlConstructor 2 escaped (2 CastInt, equivalent). ArrayOneItem killed.

Surviving escaped: 3 CastInt mutants — EQUIVALENT (strrpos returns int under str_contains guard, cast is no-op).

git status shows my 2 new files plus 14 pre-existing untracked *KillsTest.php files I did not touch.
