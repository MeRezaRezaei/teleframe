Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/SchemaArtifactsKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/SchemaArtifacts.php (13 escaped mutants).

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/SchemaArtifacts.php.md. Also read /home/codeh/Documents/projects/teleframe/src/Schema/SchemaArtifacts.php and grep -rl 'SchemaArtifacts' tests/ for existing coverage so you do not duplicate it.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- Scratch dirs: tests/Support/TempTree.php (make($tag), cleanup() in tearDown/finally). Never leak temp trees.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Fast: no network, no DB, no sleeps.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/SchemaArtifactsKillsTest.php 2>/tmp/lane-artifacts.err; echo "rc=$?"; stat -c%s /tmp/lane-artifacts.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/artifacts-inf/infection.json5, logs under /tmp/artifacts-inf/, "phpUnit": {"configDir": "/tmp/artifacts-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/SchemaArtifactsKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/artifacts-inf/infection.json5 --threads=2 --filter=SchemaArtifacts.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

1) Created `tests/Schema/SchemaArtifactsKillsTest.php` — 6 tests, 7 assertions.
2) `OK (6 tests, 7 assertions)`, rc=0, stderr 0 bytes.
3) Scoped infection: 36 total, 33 killed, 3 escaped (all equivalent).
4) Surviving escaped mutants: repo-branch UnwrapRtrim, repo-branch UnwrapLtrim, vendor-branch UnwrapLtrim — all equivalent (rtrim/ltrim are no-ops on the values those branches actually receive).
5) `git status --porcelain` shows only pre-existing untracked `*KillsTest.php` files plus the new `tests/Schema/SchemaArtifactsKillsTest.php` from this work.
