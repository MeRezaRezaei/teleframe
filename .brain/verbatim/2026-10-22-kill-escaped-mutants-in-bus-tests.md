You are working in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5.40). Your ONLY job: kill escaped mutants in src/Teleframe/Bus/RedisStreamSink.php, src/Teleframe/Bus/RouteTable.php and src/Teleframe/Bus/UpdateDedup.php by strengthening their tests (tests/Bus/RedisStreamSinkTest.php, tests/Bus/RouteTableTest.php, tests/Bus/UpdateDedupTest.php). Do NOT modify src/ files. Do NOT commit. Do NOT touch any other file.

MUTANTS (8 total), from infection/bus-infection.log (`N) /path/FILE:LINE [M] MutatorName` + diff; inspect with `grep -A8 "RedisStreamSink.php:127" infection/bus-infection.log`):
RedisStreamSink.php: 127 CastString | 135 ArrayItemRemoval | 142 GreaterThan | 184 LogicalOr | 188 CastInt x2
RouteTable.php: 76 PublicVisibility
UpdateDedup.php: 42 MethodCallRemoval

METHOD: Read each source file around the lines and the mutant diffs. Add focused tests that fail under each mutant. Angles: maxlen default vs int/string cast (RedisStreamSink::DEFAULT_MAXLEN), payload field removal, trim-threshold GreaterThan boundary, logical-or fallbacks, cast of reply ids; RouteTable visibility/null-safety behavior (PublicVisibility mutant usually needs a reflection/behavior test of a public method); UpdateDedup method-call removal (dedup still correct when optional call is skipped vs not). Run only: `timeout -k 5 120 vendor/bin/phpunit tests/Bus/RedisStreamSinkTest.php tests/Bus/RouteTableTest.php tests/Bus/UpdateDedupTest.php`. Keep style, snake_case names, no preg_*. Report true equivalents. Do not edit infection configs. Do not commit.

RETURN: (1) mutants killed per file:line with proving test names; (2) judged-unreachable/equivalent + why; (3) final phpunit output; (4) files changed.

Mutants killed:
- RedisStreamSink.php:127 CastString — `test_handle_committed_casts_non_string_constructor_to_string`
- RedisStreamSink.php:142 GreaterThan — `test_maxlen_zero_omits_the_maxlen_option`
- RouteTable.php:76 PublicVisibility — `test_match_in_is_publicly_callable`
- UpdateDedup.php:42 MethodCallRemoval — `test_mark_sets_a_ttl_on_the_dedup_key`

Judged equivalent/unreachable:
- RedisStreamSink.php:135 ArrayItemRemoval — `StreamSchema::fields()` forces `v` to `VERSION`, so removing the input key changes nothing observable.
- RedisStreamSink.php:184 LogicalOr — both `seq`/`position` are always numeric by the time `commit()` reaches the check, so OR vs AND never differs.
- RedisStreamSink.php:188 CastInt (×2) — `StreamSchema::fields()` re-casts to int, and attributes are already ints/numeric strings, so removing one cast changes nothing.

Final phpunit: `OK (29 tests, 101 assertions)`, 0.028s.

Files changed: `tests/Bus/RedisStreamSinkTest.php`, `tests/Bus/RouteTableTest.php`, `tests/Bus/UpdateDedupTest.php`.
