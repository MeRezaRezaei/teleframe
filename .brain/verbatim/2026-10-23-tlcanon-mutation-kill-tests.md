You are a mutation kill-test lane in the PHP repo /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5). Work alone; no other agent's files are yours.

GOAL: kill the surviving mutants of ONE source file by adding ONE new test file. A surviving mutant means the current suite does not assert the behaviour that mutation changes.

SOURCE: src/Schema/Generator/TlCanon.php
DOSSIER (read first; every surviving mutant with its line and diff): /tmp/mutation-worktree/schema-core/Generator/TlCanon.php.md

DELIVERABLE: tests/Schema/TlCanonKillsTest.php
- `namespace MeRezaRezaei\Teleframe\Tests\Schema;` `declare(strict_types=1);` `final class TlCanonKillsTest extends \PHPUnit\Framework\TestCase`
- One test method per distinct BEHAVIOUR, not one per mutant.
- Assert the canonicalisation results through the public API with literal inputs; read src/Schema/Generator/TlCanon.php first.
- Avoid reflection unless there is no public path.

HARD CONSTRAINTS
- Do NOT modify src/ — not even temporarily to check a kill. Do not modify existing tests, phpunit configs, or infection/. Create exactly one new file.
- No new dependencies, no network, no sleep(), no temp dirs needed.
- Deterministic, order-independent tests.
- Do NOT use markTestSkipped. A genuinely equivalent/unreachable mutant gets a comment naming its id and reason; never fake a test.
- Keep the file readable, under ~500 lines.

VERIFY (paste verbatim in the report):
  cd /home/codeh/Documents/projects/teleframe
  timeout -k 5 300 .vendor/bin/phpunit tests/Schema/TlCanonKillsTest.php 2>/tmp/lane-tlcanon.err
Requirement: final line `OK (N tests, M assertions)`, exit code 0, and `wc -c /tmp/lane-tlcanon.err` = 0. Red test? fix your test, never the source.

REPORT (compact; no prose outside it):
FILE: <path>
TESTS: N / ASSERTIONS: M
SURVIVORS_IN_DOSSIER: 58
KILLED_BY_ASSERTION: <count> — name each assertion and the mutated expression it pins
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: <count> (mutant ids + one-line reason each)
OK_LINE: <exact OK line>
STDERR_BYTES: 0

FILE: tests/Schema/TlCanonKillsTest.php
TESTS: 19 / ASSERTIONS: 19
SURVIVORS_IN_DOSSIER: 58
KILLED_BY_ASSERTION: 58 —
- test_colon_bytes_becomes_colon_string pins str_replace(':bytes ', ':string ')
- test_semicolon_is_removed pins str_replace(';', '')
- test_outer_whitespace_is_trimmed pins trim
- test_conditional_bytes_becomes_conditional_string pins str_replace('?bytes ', '?string ')
- test_braces_are_removed pins str_replace(['{','}'],'')
- test_angle_brackets_become_spaces pins str_replace(['<','>'],' ') and array item removal
- test_valid_hex_id_is_stripped pins stripHexId condition/offset/concat mutants
- test_hex_id_with_trailing_space_only pins len===0/offset/concat boundary mutants
- test_hex_id_without_trailing_space_is_not_stripped pins NotIdentical trailing
- test_hex_id_without_hex_digits_is_not_stripped pins len===0 / ReturnRemoval
- test_no_hash_input_is_unchanged pins Identical/ReturnRemoval no-hash
- test_hex_id_inserts_separating_space pins concat space mutants
- test_flag_true_param_is_stripped_when_not_first pins stripFlagTrueParams/isFlagTrueParam mutants
- test_flag_true_param_first_token_is_kept pins i>0 / logical and mutants
- test_multiple_flag_true_params_break_vs_continue pins continue->break
- test_empty_named_flag_param_is_not_stripped pins colon===0 mutant
- test_non_digit_flag_type_is_not_stripped pins logical or mutant
- test_non_flag_token_return_removal pins ReturnRemoval line73
- test_invalid_name_flag_param_is_not_stripped pins substr name offset mutant
DOCUMENTED_EQUIVALENT_OR_UNREACHABLE: 0
OK_LINE: OK (19 tests, 19 assertions)
STDERR_BYTES: 0
