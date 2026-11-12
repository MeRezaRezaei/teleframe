You are a focused-test lane in the teleframe repository at /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12, Laravel 13).

GOAL: write ONE new PHPUnit test file that EXECUTES and ASSERTS the contract of exactly one source class, so the mutation gate can measure that class at all.

YOUR SOURCE (read it, do not modify it):
  src/Schema/Mirror/EndpointCoverage.php
  class: MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage

YOUR TEST FILE TO CREATE (this exact path, and no other file):
  tests/Schema/Mirror/EndpointCoverageFocusedTest.php

HOW THE FILE MUST LOOK (match the conventions of tests/Schema/Mirror/CluedFactIsObservableTest.php and tests/Schema/NamingTest.php):
  <?php
  declare(strict_types=1);
  namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;
  use PHPUnit\Framework\TestCase;
  use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
  final class EndpointCoverageFocusedTest extends TestCase { ... }
  Test method names read as sentences about behaviour (test_it_..., test_the_...). Every test ends in a concrete assertion on a real value.

HARD CONSTRAINTS:
- The test file MUST run standalone and FAST: `cd /home/codeh/Documents/projects/teleframe && vendor/bin/phpunit tests/Schema/Mirror/EndpointCoverageFocusedTest.php` — it must pass, and every test must finish well under one second.
- NO database, NO migrations, NO network, NO orchestra/testbench boot. Plain PHPUnit\Framework\TestCase only. If the class needs collaborators, construct them plainly with real values (read the source to see what it needs).
- `preg_*()` is BANNED anywhere in this repo — do not use it in the test.
- You own EXACTLY ONE file (the test above). Do not modify, create, delete or `git add` anything else. Never edit phpunit XML files. Never commit.
- The test must actually EXECUTE lines of EndpointCoverage.php (the gate measures a file only when a test runs its code) — assert real return values or real thrown exceptions, not merely that the class exists.

WHAT TO REPORT BACK (this exact structure):
1. The absolute path of the test file you created.
2. The number of tests and the assertion count.
3. The verbatim output of the passing PHPUnit run (the last lines).
4. The verbatim output of `cd /home/codeh/Documents/projects/teleframe && git status --porcelain` — it must show ONLY `?? tests/Schema/Mirror/EndpointCoverageFocusedTest.php` and nothing else.
5. One sentence naming the behaviour of EndpointCoverage that your test pins down.
If you cannot make a test pass, report exactly why — do not weaken the assertions into trivialities.

1. /home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/EndpointCoverageFocusedTest.php
2. 13 tests, 2842 assertions
3. 
```
.............                                                     13 / 13 (100%)

Time: 00:00.063, Memory: 38.50 MB

OK (13 tests, 2842 assertions)
```
4. `?? tests/Schema/Mirror/EndpointCoverageFocusedTest.php`
5. It pins that EndpointCoverage::classify partitions all 175 `update*` constructors into six closed kinds with measured counts.
