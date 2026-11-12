You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/SchemaRegenerator.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/SchemaRegenerator.php.md

DELIVERABLE: tests/Schema/SchemaRegeneratorKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class SchemaRegeneratorKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant.
- Assert observable behaviour through the public API (regenerate/shipNamespaces/loadScheme/mirrorShapePath/force). Avoid reflection unless there is no public path.
- Style reference: tests/Schema/SchemaRegeneratorTest.php (read it first — it already covers the happy paths and shows the temp-dir pattern).

HARD CONSTRAINTS
- Do NOT modify src/ — not even temporarily to check a kill. Do not modify existing tests, phpunit configs, or infection/. Create exactly one new file.
- No new dependencies, no network, no sleep().
- Temp dirs: use MeRezaRezaei\Teleframe\Tests\Support\TempTree and clean up in tearDown. Each full regeneration writes ~17 MB; a leak filled the gate filesystem and killed a run.
- Deterministic, order-independent tests.
- Do NOT use markTestSkipped. A genuinely equivalent/unreachable mutant gets a comment naming its id and reason; never fake a test.
- Keep the file readable, under ~500 lines.

VERIFY (paste verbatim in the report):
  cd /home/codeh/Documents/projects/teleframe
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/SchemaRegeneratorKillsTest.php 2>/tmp/lane-regenerator.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-regenerator.err` = 0. Red test? fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 81
KILLED_BY_ASSERTION: <count> — name each assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0

FILE: tests/Schema/SchemaRegeneratorKillsTest.php
TESTS: 20 / ASSERTIONS: 29
SURVIVORS_IN_DOSSIER: 81
KILLED_BY_ASSERTION: 45 — force default true; loadScheme coalesce; missing-mirror-shape message order; zero-tables message; on-disk-greater-emitted message (incl. +/-); in-layer FK message/counts; gate missing/string-zero constructors; gate division; gate 30% message; manifest fk_count 0; manifest sources basename; manifest crc_mismatches non-empty; trailing newline; wipe removes migrations dir; wipe preserves unlisted root file; ship namespaces/left; tdl inclusion; simple-shape regeneration success
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: 36 (527,528,534,535,539,540,544,545,549,550,551,554,555,556,558,559,560,561,562,563,564,565,566,570,571,572,595,596,597,598,599,600,601,602,604,605 — glob already sorted / empty ship input / ??0 makes defaults unreachable / umask & no observable change / exact-boundary unreachable)
OK_LINE: OK (20 tests, 29 assertions)
STDERR_BYTES: 0
