You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/TlParser.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/TlParser.php.md

DELIVERABLE: tests/Schema/TlParserKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class TlParserKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant.
- Assert parse results (ctor names, ids, param types, flags, layer fences, error messages) through the public API. The parser is pure: feed literal `.tl` text, inspect the returned TlScheme/TlConstructor objects. Read src/Schema/Generator/TlParser.php and the DTOs under src/Schema/Generator/Model/ first.
- No regex-based assertions on error text; assert exact strings or substrings via assertStringContainsString.
- Avoid reflection unless there is no public path.

HARD CONSTRAINTS
- Do NOT modify src/ — not even temporarily to check a kill. Do not modify existing tests, phpunit configs, or infection/. Create exactly one new file.
- No new dependencies, no network, no sleep(), no temp dirs needed.
- Deterministic, order-independent tests.
- Do NOT use markTestSkipped. A genuinely equivalent/unreachable mutant gets a comment naming its id and reason; never fake a test.
- Keep the file readable, under ~500 lines.

VERIFY (paste verbatim in the report):
  cd /home/codeh/Documents/projects/teleframe
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TlParserKillsTest.php 2>/tmp/lane-tlparser.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-tlparser.err` = 0. Red test? fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 64
KILLED_BY_ASSERTION: <count> — name each assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0

FILE: tests/Schema/TlParserKillsTest.php
TESTS: 38 / ASSERTIONS: 48
SURVIVORS_IN_DOSSIER: 64
KILLED_BY_ASSERTION: 47 — parseFile/parseString default layer (746-749), trim (750), marker logic (751,752), line numbers (757-759), layerFromComment trim/continue/substr (760-764), no-layer default (765,766), strict default (767), missing ';' (768), lhs trim (769), rhs trim (771), bad param tokens (773,777,780,781), generic filler (774,775,778,779,782), id/crc migration (783,784), hash-without-hex (785), ctor name letter (790,791), result type (792,794,795,796), generic arg (797-809 incl. 800,802), layer break (761), lowercase-only name (a99a9af), layer scan (992a0d1)
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: 17 (753,754,755,756,769,770,772,786,787,788,789,793,9e66fee,ba446af,d30f65f,4eb8042,1909e97,64646ad)
OK_LINE: OK (38 tests, 48 assertions)
STDERR_BYTES: 0
