Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/TlParamKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/Model/TlParam.php by writing kill tests for escaped mutants.

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/Generator/Model/TlParam.php.md — 37 escaped mutants. Also read /home/codeh/Documents/projects/teleframe/src/Schema/Generator/Model/TlParam.php and existing tests that touch it (grep -rl 'TlParam' tests/) so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- Scratch dirs: tests/Support/TempTree.php (make($tag), cleanup() in tearDown/finally) if needed. Never leak temp trees.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Keep it fast: no real network, no DB, no sleeps.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TlParamKillsTest.php 2>/tmp/lane-tlparam.err; echo "rc=$?"; stat -c%s /tmp/lane-tlparam.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/tlparam-inf/infection.json5, logs under /tmp/tlparam-inf/, "phpUnit": {"configDir": "/tmp/tlparam-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/TlParamKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/tlparam-inf/infection.json5 --threads=2 --filter=Model/TlParam.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

Created tests/Schema/TlParamKillsTest.php (29 tests, 56 assertions). phpunit OK (29 tests, 56 assertions), rc=0, stderr 0 bytes. Scoped infection: 158 total, 153 killed, 5 escaped (4 equivalent: q>=0 boundary, stripped colon checks). git status shows TlParamKillsTest.php plus pre-existing untracked *KillsTest.php files.
