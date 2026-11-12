Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/WireSchemaCoverageKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/WireSchemaCoverage.php by writing kill tests for escaped mutants.

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/WireSchemaCoverage.php.md — 45 escaped mutants. Also read the real source /home/codeh/Documents/projects/teleframe/src/Schema/WireSchemaCoverage.php and any existing test that already touches it (grep -rl WireSchemaCoverage tests/) so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- If a test needs a scratch directory, use tests/Support/TempTree.php (make($tag) returns a dir; cleanup() in tearDown/finally). Never leak sys_get_temp_dir() trees — a leaked tree multiplied by mutant count killed a previous gate run at 61 GB.
- No inline code comments. A single file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Keep it fast: no real network, no DB, no sleeps.

VERIFY (mandatory, paste the output verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/WireSchemaCoverageKillsTest.php 2>/tmp/lane-wire.err; echo "rc=$?"; stat -c%s /tmp/lane-wire.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (recommended, one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/wire-inf/infection.json5, set logs paths under /tmp/wire-inf/, set "phpUnit": {"configDir": "/tmp/wire-inf"}, and put a phpunit.xml there whose testsuite contains only /home/codeh/Documents/projects/teleframe/tests/Schema/WireSchemaCoverageKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/wire-inf/infection.json5 --threads=2 --filter=WireSchemaCoverage.php
Read summary.json. If it exceeds 900s, abandon and report the phpunit result only — do not re-run.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary numbers if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + one-line reason
5) `git status --porcelain` shows ONLY your one new test file from your work

File created: tests/Schema/WireSchemaCoverageKillsTest.php (16 tests, 17 assertions).

`OK (16 tests, 17 assertions)`, rc=0, stderr 0 bytes.

Scoped mutation: 120 total, 99 killed, 21 escaped (all 21 equivalent — coalesce fallbacks, early-return rebuilds, isset-based values, comment-filtered parsing, trimmed inputs, hash-before-space, layer max/substr).

git status shows my new file plus pre-existing untracked kill-test files from other lanes (untouched).
