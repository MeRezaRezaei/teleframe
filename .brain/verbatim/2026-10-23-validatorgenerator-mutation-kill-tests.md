You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/ValidatorGenerator.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/ValidatorGenerator.php.md

DELIVERABLE: tests/Schema/ValidatorGeneratorKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class ValidatorGeneratorKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant.
- Assert the generated code/output through the public generate API: build a tiny TlScheme (see tests/Schema/DtoGeneratorTest.php and tests/Schema/ModelGeneratorTest.php for the fixture pattern) and assert the emitted text/behaviour, or eval-free structural assertions on the returned code.
- Avoid reflection unless there is no public path.

HARD CONSTRAINTS
- Do NOT modify src/ — not even temporarily to check a kill. Do not modify existing tests, phpunit configs, or infection/. Create exactly one new file.
- No new dependencies, no network, no sleep().
- Temp dirs: use MeRezaRezaei\Teleframe\Tests\Support\TempTree and clean up in tearDown.
- Deterministic, order-independent tests.
- Do NOT use markTestSkipped. A genuinely equivalent/unreachable mutant gets a comment naming its id and reason; never fake a test.
- Keep the file readable, under ~500 lines.

VERIFY (paste verbatim in the report):
  cd /home/codeh/Documents/projects/teleframe
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/ValidatorGeneratorKillsTest.php 2>/tmp/lane-validator.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-validator.err` = 0. Red test? fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 68
KILLED_BY_ASSERTION: <count> — name each assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0

FILE: tests/Schema/ValidatorGeneratorKillsTest.php
TESTS: 19 / ASSERTIONS: 25
SURVIVORS_IN_DOSSIER: 68
KILLED_BY_ASSERTION: 60
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: 8
- ea54fa968998ade58f0d4305911e1e9e: isset() stays true when value flipped to false
- 44a0dc31e9e3b35742aa6f800ee8a0db: max() overrides initial -1 for any real key
- 7408a735e1ec2eb3de76fa3d2f2af80a: array_merge(...[]) === [] same result
- 75630f7fa604d0cc6c3601316a95f135: break vs continue identical for single 'sometimes' rule
- 73140004ea02f689ade0250802394733: memoized full set makes early return redundant
- ebd26bf6cedf4fe38f1c1fa31bc5bba8: config has no empty/non-string names, so && never differs
- ec988232db3d0348cf7a9cd1f8afeb74: isset() stays true when value flipped to false
- 7009c28e84f13a61156cd84b456fb965: isset() stays true when value flipped to false
OK_LINE: OK (19 tests, 25 assertions)
STDERR_BYTES: 0
