You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/ModelGenerator.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/ModelGenerator.php.md

DELIVERABLE: tests/Schema/ModelGeneratorKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class ModelGeneratorKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant.
- Assert emitted model source through the public generate API. tests/Schema/ModelGeneratorTest.php already exists: read it first and follow its fixture pattern (tiny TlScheme, generated string assertions). Do not duplicate its coverage — target the dossier's mutants.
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
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/ModelGeneratorKillsTest.php 2>/tmp/lane-modelgen.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-modelgen.err` = 0. Red test? fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 65
KILLED_BY_ASSERTION: <count> — name each assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0
