Repo: /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5, Infection 0.35.8). Read-only on src/. You own EXACTLY ONE file: tests/Schema/FactoryGeneratorKillsTest.php (create it, namespace MeRezaRezaei\Teleframe\Tests\Schema, final class extending PHPUnit\Framework\TestCase).

TASK: raise mutation coverage of src/Schema/Generator/FactoryGenerator.php by writing kill tests for escaped mutants.

INPUT DOSSIER: /tmp/mutation-worktree/schema-core/Generator/FactoryGenerator.php.md — 43 escaped mutants. Also read /home/codeh/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php and existing tests that touch it (grep -rl FactoryGenerator tests/) so you do not duplicate coverage.

HARD CONSTRAINTS:
- Do NOT edit src/, do NOT edit infection/schema-core/phpunit.xml, do NOT run git commands, do NOT touch any other test file.
- Do NOT use markTestSkipped / markTestIncomplete / expectNotToPerformAssertions to dodge a mutant.
- Scratch dirs: tests/Support/TempTree.php (make($tag), cleanup() in tearDown/finally). Never leak sys_get_temp_dir() trees — a leaked tree multiplied by mutant count killed a previous gate run at 61 GB.
- No inline code comments. A file-level docblock MAY list genuinely equivalent mutants, one line each with the reason.
- Keep it fast: no real network, no DB, no sleeps. Generator output should be asserted as strings.

VERIFY (mandatory, paste verbatim):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 .vendor/bin/phpunit tests/Schema/FactoryGeneratorKillsTest.php 2>/tmp/lane-factory.err; echo "rc=$?"; stat -c%s /tmp/lane-factory.err
Expect OK (N tests, M assertions), rc=0, stderr 0 bytes.

OPTIONAL scoped mutation check (one run only): copy /home/codeh/Documents/projects/teleframe/infection/schema-core.json5 to /tmp/factory-inf/infection.json5, logs under /tmp/factory-inf/, "phpUnit": {"configDir": "/tmp/factory-inf"}, phpunit.xml there listing only /home/codeh/Documents/projects/teleframe/tests/Schema/FactoryGeneratorKillsTest.php. Run:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/infection --configuration=/tmp/factory-inf/infection.json5 --threads=2 --filter=Generator/FactoryGenerator.php
Read summary.json. If >900s, abandon and report phpunit only.

REPORT BACK:
1) file created + test/assertion count
2) verbatim `OK (...)` line, rc, stderr byte count
3) scoped summary if run (total/killed/escaped)
4) surviving escaped mutants with verdict KILLABLE-BUT-NOT-DONE or EQUIVALENT + reason
5) `git status --porcelain` shows ONLY your one new test file from your work

1) `tests/Schema/FactoryGeneratorKillsTest.php` created — 22 tests, 24 assertions.
2) `OK (22 tests, 24 assertions)`, rc=0, stderr 0 bytes.
3) Scoped mutation: total 124, killed 119, escaped 5.
4) Surviving escaped mutants (all EQUIVALENT): line 28 `LogicalOr` (Vector t / empty-ctor skip is observationally identical); line 37 `TrueValue` (stored bool never read); line 48 `FunctionCallRemoval` `ksort($domainTypes)` (files re-sorted at line 98); line 85 `UnwrapArrayValues` (CodeWriter iterates values); line 97 `MethodCallRemoval` `Naming::assertUnique` (no duplicate domains possible).
5) `git status --porcelain` has no tracked changes; only untracked `tests/Schema/FactoryGeneratorKillsTest.php` from this work (plus pre-existing untracked kill-test files).
