You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/TeleframeSchemeLoader.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/TeleframeSchemeLoader.php.md

DELIVERABLE: tests/Schema/TeleframeSchemeLoaderKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class TeleframeSchemeLoaderKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant: several mutants on one line usually need one good assertion.
- Assert observable behaviour through the public API. Avoid reflection unless there is no public path.
- Style reference: tests/Schema/SchemaRegeneratorTest.php and tests/Schema/Mirror/MirrorCatalogKillsTest.php.

HARD CONSTRAINTS
- Do NOT modify src/ — not even temporarily to check a kill. Do not modify existing tests, phpunit configs, or infection/. Create exactly one new file.
- No new dependencies, no network, no sleep().
- If you create temp dirs, use MeRezaRezaei\Teleframe\Tests\Support\TempTree and clean up in tearDown (a leaked 17 MB tree per test filled the gate filesystem and killed a run).
- Deterministic, order-independent tests.
- Do NOT use markTestSkipped. If a mutant is genuinely equivalent (cannot change observable behaviour) or unreachable on the shipped schema, put a comment above the relevant test naming the mutant id and the reason; never fake a test.
- Keep the file readable, under ~500 lines; comments only for equivalent-mutant notes and short why-notes.

VERIFY (paste verbatim in the report):
  cd /home/codeh/Documents/projects/teleframe
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TeleframeSchemeLoaderKillsTest.php 2>/tmp/lane-loader.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-loader.err` = 0. If a test is red, fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 82
KILLED_BY_ASSERTION: <count> — for each, name the assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0

FILE: tests/Schema/TeleframeSchemeLoaderKillsTest.php
TESTS: 64 / ASSERTIONS: 75
SURVIVORS_IN_DOSSIER: 82
KILLED_BY_ASSERTION: 68
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: 14 (9b06d07e, f8388b6a, 2b087d51, 4fec9527, f9c1a2ee, cbccb1c2, 556e6218, d544ccf4, 1a1d0e62, 4b6a61ee, 55289cd3, e86c290a, 9893b3c3, 94b2ea94 — fallback/trim/brace-normalization/unreachable equivalents)
OK_LINE: OK (64 tests, 75 assertions)
STDERR_BYTES: 0
