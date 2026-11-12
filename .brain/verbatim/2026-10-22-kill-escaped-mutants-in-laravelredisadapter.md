You are working in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5.40). Your ONLY job: kill escaped mutants in src/Teleframe/Bus/LaravelRedisAdapter.php by strengthening tests/Bus/LaravelRedisAdapterStreamVerbsTest.php and/or tests/Bus/LaravelRedisAdapterTest.php (both are yours; no other agent touches them). Do NOT modify src/ files. Do NOT commit. Do NOT touch any other file.

MUTANTS (41 escaped), from infection/bus-infection.log (`N) /path/LaravelRedisAdapter.php:LINE [M] MutatorName` + diff; inspect with `grep -A8 "LaravelRedisAdapter.php:59" infection/bus-infection.log`):
59 CastInt, DecrementInteger | 139 UnwrapArrayValues | 217 DecrementInteger, IncrementInteger | 236 DecrementInteger, IncrementInteger | 246 ArrayOneItem | 253 Ternary | 257 CastInt, Ternary | 282 Concat, ConcatOperandRemoval x2 | 331 Concat x3, ConcatOperandRemoval x6 | 393 DecrementInteger, IncrementInteger | 395 Foreach_ | 396 NotIdentical, LogicalAnd x2, GreaterThan, GreaterThanNegotiation, LogicalAndSingleSubExprNegation, LogicalAndAllSubExprNegation, LogicalAndNegation | 402 Ternary

IMPORTANT: tests/Bus/LaravelRedisAdapterStreamVerbsTest.php was just extended with xadd/xreadgroup/xack/message tests (48 tests/103 assertions incl. PsubscribeTest) — many of these 41 may already be dead. First read the test file and the source, then add only the missing assertions. Fake Predis/PhpRedis connection doubles already exist in that test file. Angles: int casts of ids/offsets, array_values on stream lists, ternary fallbacks for absent options, exact logical stream-key concatenations and unprefixed names, per-stream min-id keying in phpredis xreadgroup, foreach over empty stream maps, reply-order/name-matching logic, xack id spreading. Run only `timeout -k 5 120 vendor/bin/phpunit tests/Bus/LaravelRedisAdapterStreamVerbsTest.php tests/Bus/LaravelRedisAdapterTest.php`. Keep style, snake_case names, no preg_*. Report true equivalents. Do not edit infection configs. Do not commit.

RETURN: (1) mutants killed per line with proving test names; (2) judged-unreachable/equivalent + why; (3) final phpunit output; (4) files changed.

(1) Killed:
- 59 CastInt — `test_xadd_maxlen_accepts_a_numeric_string_and_keeps_it_an_int` (+ wire tests)
- 139 UnwrapArrayValues — `test_xpending_reindexes_a_non_contiguous_reply` (new)
- 217 DecrementInteger/IncrementInteger — `test_xreadgroup_with_no_streams_asks_for_zero`
- 246 ArrayOneItem — `test_xreadgroup_phpredis_preserves_every_stream_in_a_multi_stream_reply` (new)
- 253 Ternary — `test_xack_predis_spreads_the_ids`, `test_xack_phpredis_passes_the_ids_as_one_array_argument`
- 257 CastInt/Ternary — `test_xack_casts_a_string_reply_to_int`
- 282 Concat/ConcatOperandRemoval — `test_subscribe_refusal_message_is_pinned_verbatim`
- 331 Concat/ConcatOperandRemoval — `PsubscribeTest::test_the_refusal_message_is_pinned_verbatim`
- 395 Foreach_ — prefixed/no-match/blank logical-name tests
- 396 (all except GreaterThan) — `test_xreadgroup_maps_a_prefixed_reply_to_the_longest_requested_name`, `...keeps_a_physical_name_that_matches_no_requested_name`, `...ignores_a_blank_requested_name_when_matching`
- 402 Ternary — same logical-name tests

(2) Equivalent/unreachable:
- 59 DecrementInteger (default -1 vs 0 both fail `> 0`)
- 236 Decrement/Increment (array_fill start index ignored by array_combine)
- 393 Decrement/Increment (init only matters before any non-empty candidate; all lengths ≥1)
- 396 GreaterThan (equal-length suffixes are identical, so `>` vs `>=` indistinguishable)

(3) Final phpunit:
```
Tests: 50, Assertions: 92, Skipped: 6
OK (but some tests were skipped!)
```

(4) Files changed: `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` (+29 lines, 2 new tests). No src changes, no commit.
