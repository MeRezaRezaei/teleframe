Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/RequestGeneratorKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/RequestGenerator.php by writing kill tests for escaped mutants.

INPUT DOSSIER (per-mutant diffs, already extracted): /tmp/mutation-worktree/schema-core/Generator/RequestGenerator.php.md — 55 escaped mutants. Also read the real source /home/codeh/Documents/projects/teleframe/src/Schema/Generator/RequestGenerator.php and the existing tests/Schema/RequestGeneratorTest.php so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- If a test needs a scratch directory, use tests/Support/TempTree.php (make($tag) returns a dir; cleanup() in tearDown/finally). Never leak sys_get_temp_dir() trees — a leaked tree multiplied by mutant count killed a previous gate run at 61 GB.
- No inline code comments. A single file-level docblock MAY list genuinely equivalent mutants, one line each with the reason (e.g. "line 88: redundant guard, X implies Y").
- Keep it fast: no real network, no DB, no sleeps.

VERIFY (mandatory, paste the output verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/RequestGeneratorKillsTest.php 2>/tmp/lane-reqgen.err; echo "rc=$?"; stat -c%s /tmp/lane-reqgen.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (recommended, one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/reqgen-inf/infection.json5, set logs paths under /tmp/reqgen-inf/, set "phpUnit": {"configDir": "/tmp/reqgen-inf"}, and put a phpunit.xml there whose testsuite contains only /home/codeh/Documents/projects/teleframe/tests/Schema/RequestGeneratorKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/reqgen-inf/infection.json5 --threads=2 --filter=Generator/RequestGenerator.php
Then read the summary.json total/killed/escaped. If it exceeds 900s, abandon the check and report the phpunit result only — do not run it again.

REPORT BACK (exactly this shape):
1) file created + test/assertion count
2) the verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary numbers if you ran it (total/killed/escaped)
4) escaped mutants still surviving, each with verdict: KILLABLE-BUT-NOT-DONE or EQUIVALENT + one-line reason
5) confirmation: `git status --porcelain` shows ONLY your one new test file from your work

1) `tests/Schema/RequestGeneratorKillsTest.php` created — 19 tests, 23 assertions.

2) `OK (19 tests, 23 assertions)`, rc=0, stderr 0 bytes.

3) Scoped mutation: total=76, killed=71, escaped=5.

4) Escaped (all equivalent):
- line 45 TrueValue: `$kinds` value never read; `isset` on keys only.
- line 108 ReturnRemoval: memoized recompute yields identical set.
- line 131 LogicalOr: curated file contains only non-empty strings, guard never differs.
- line 134 TrueValue: value never read.
- line 135 TrueValue: value never read.

5) `git status --porcelain` shows our new file plus pre-existing untracked `*KillsTest.php` files we did not touch.
