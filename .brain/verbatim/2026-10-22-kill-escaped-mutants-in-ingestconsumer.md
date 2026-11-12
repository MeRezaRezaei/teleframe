You are working in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5.40). Your ONLY job: kill escaped mutants in src/Teleframe/Bus/IngestConsumer.php by strengthening tests/Bus/IngestConsumerTest.php. Do NOT modify src/ files. Do NOT commit. Do NOT touch any other file.

CONTEXT: The repo has a known list of 97 escaped mutants for IngestConsumer.php in infection/bus-infection.log (text log with `N) /path/IngestConsumer.php:LINE [M] MutatorName` headers followed by the mutant diff). Current test file tests/Bus/IngestConsumerTest.php has 48 tests / 228 assertions and passes: `timeout -k 5 180 vendor/bin/phpunit tests/Bus/IngestConsumerTest.php`. Helpers available: tests/Support/ArrayRedis.php (in-memory Redis double with xadd trim, xrange, xdel, warpTime, hgetallCalls, streamEntries), a TestLogger class inside the test file that currently records only debug (you may extend it to record level/message/context).

ESCAPED MUTANTS (line:mutators):
194 Identical x2, LogicalOrAllSubExprNegation, LogicalOrNegation | 327 AssignCoalesce | 361 ArrayItemRemoval, MethodCallRemoval | 376 DecrementInteger, IncrementInteger, Coalesce x2 | 378 NotIdentical | 379 ArrayItemRemoval, MethodCallRemoval | 384 ArrayOneItem | 417 DoWhile | 422 DecrementInteger | 426 Continue_ | 442 ArrayItemRemoval | 447 Increment | 453 GreaterThanOrEqualTo, GreaterThanOrEqualToNegotiation, GreaterThan, GreaterThanNegotiation, LogicalAnd, LogicalAndAllSubExprNegation, LogicalAndNegation | 455 ArrayItemRemoval, MethodCallRemoval | 537 ReturnRemoval | 540 Concat x2, ConcatOperandRemoval x3, ArrayItemRemoval, MethodCallRemoval | 545 ConcatOperandRemoval | 566 ArrayItemRemoval | 628 Identical | 663 ArrayItemRemoval, MethodCallRemoval | 665 Coalesce, CastInt | 666 ArrayItem | 676 ArrayItemRemoval, MethodCallRemoval | 678 ArrayItem | 681 MethodCallRemoval | 682 MethodCallRemoval | 684 ReturnRemoval | 687 MethodCallRemoval | 717 Throw_ | 763 ReturnRemoval | 771 TrueValue | 778 ArrayItemRemoval, MethodCallRemoval | 796 CastInt | 799 MethodCallRemoval | 818 MethodCallRemoval | 847 ReturnRemoval | 884 UnwrapArrayFilter | 929 DecrementInteger, IncrementInteger, Coalesce, CastInt | 930 DecrementInteger, CastInt, IncrementInteger, Coalesce | 934 Coalesce | 937 Coalesce, CastString | 938 Catch_ | 944 ArrayItemRemoval | 998 DecrementInteger, IncrementInteger | 1006 IncrementInteger, LogicalAndNegation, LogicalAndSingleSubExprNegation | 1031 NotIdentical, LogicalAnd x2, LogicalAndAllSubExprNegation, LogicalAndNegation, LogicalAndSingleSubExprNegation x2 | 1058 LogicalAndAllSubExprNegation, LogicalAndSingleSubExprNegation x2 | 1059 IncrementInteger, DecrementInteger, IncrementInteger | 1060 DecrementInteger | 1066 ArrayOneItem | 1078 CastString x2

METHOD: Read the source file around every listed line and the mutant diff in the log (e.g. `grep -A8 "IngestConsumer.php:194" infection/bus-infection.log`). Add focused behavior tests to tests/Bus/IngestConsumerTest.php that would fail if the mutant were applied. Good angles: logger level/message/context assertions (extend TestLogger to record all levels), dead-letter tag and reason strings, hydrate() missing-row RuntimeException message, retryable() reply-class boundaries, identityOf() legacy shapes (account_id/update/ts), pendingTotal()/countSlot() boundaries, normalizeEntries() guard shapes and string casting, replay xadd maxlen/options assertions via `createMock(RedisConnectionContract::class)`, positional xautoclaim reply handling. Line 194 (gethostname false/'') may be unkillable without a source seam: if so, report it, do not modify src.

RULES: run only `timeout -k 5 180 vendor/bin/phpunit tests/Bus/IngestConsumerTest.php` (never the full suite). Every new test must be deterministic and fast. Keep existing style (snake_case test names, plain PHPUnit). Do not add preg_* usage. Do not edit infection configs. Do not commit.

RETURN: (1) list of mutants newly killed with the test name proving each, grouped by line; (2) any mutants you judge unkillable and why; (3) final phpunit output line (tests/assertions); (4) files changed.

Killed mutants (grouped by line):
- 194: unkillable (gethostname() has no seam; cannot force false/'')
- 327: RouteTableSnapshotCostTest::test_claimed_and_fresh_batches_share_one_snapshot
- 361,376,378,379,384: test_reclaim_stale_pending_logs_debug_and_info_with_exact_context
- 417,422,426,442,447,453,455: test_replay_dead_letter_republishes_and_logs_exact_count + test_replay_dead_letter_continues_past_non_retryable_to_replayable
- 537,763,771,778: test_drain_legacy_returns_false_when_no_seam_bound / ..._returns_true_when_seam_succeeds / ..._logs_warning_and_returns_false_on_failure
- 540,545: test_non_v2_entry_logs_warning_with_exact_message_and_context
- 566: test_routed_xadd_passes_maxlen_option_via_consume_once_mock
- 628: test_routed_handler_returning_false_logs_warning
- 663,665,666,676,678,681,682,684,687: test_persistent_failure_logs_warning_then_error_with_exact_messages
- 717: test_hydrate_throws_runtime_exception_with_exact_message_when_no_row
- 796,799: test_strike_increments_and_calls_expire / test_strike_calls_expire_on_redis
- 818: test_clear_strike_deletes_field / test_clear_strike_calls_hdel
- 847: test_retryable_boolean_logic_is_exact / test_retryable_v2_boolean_logic_is_exact
- 884: test_dead_letter_tag_and_reason_strings_are_exact
- 929,930,934,937,938,944: test_identity_of_* 
- 998,1006,1031,1058,1059,1060,1066: test_pending_total_* 
- 1078: test_count_slot_exact_boundaries / test_as_field_map_returns_empty_for_non_array
- normalizeEntries mutants: test_normalize_entries_* 

Final phpunit: Tests: 85, Assertions: 373, PHPUnit Notices: 1
Files changed: tests/Bus/IngestConsumerTest.php
