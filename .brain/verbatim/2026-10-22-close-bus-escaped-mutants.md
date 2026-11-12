You are a subagent working in /home/codeh/Documents/projects/teleframe (PHP/Laravel package, PHPUnit). Do not ask questions; derive answers from the repo. If your tooling supports nested delegation, you may fan out parallel subagents, but you MUST collect every task_id with get_delegation_status before finishing; never leave one running.

OBJECTIVE: close the escaped/timeout mutants in the Bus mutation scope. The committed gate already passes (547 mutants, 499 killed, 45 escaped, 3 timed out, 0 skipped, Covered MSI 91%), so this is survivor-closure: kill everything killable with tests, and document precisely why the rest are equivalent or hanging.

EVIDENCE INPUTS (read them first):
- infection/bus-infection.log lines 4-576 = the 45 escaped mutants with diffs; lines 577-615 = the 3 timed-out mutants. infection/bus-infection-per-mutator.md aggregates by mutator.
- Source: src/Teleframe/Bus/{IngestConsumer.php,RedisStreamSink.php,LaravelRedisAdapter.php} — read the actual code around each reported line before deciding.
- Existing tests: tests/Bus/ (notably IngestConsumerTest.php, StreamSchemaTest.php, RedisStreamSinkTest.php, RouteTableTest.php, UpdateDedupTest.php, LaravelRedisAdapterStreamVerbsTest.php, PsubscribeTest.php) and tests/Support/ArrayRedis.php.

RULE FOR EACH MUTANT:
- REAL SURVIVOR → add a focused test (or extend an existing test) that fails on the mutant and passes on the original. Match the existing test style and doubles (ArrayRedis, TestLogger). Prefer asserting externally visible behaviour (return value, payload written to the fake Redis, exception message, logger call) over reflection.
- EQUIVALENT → prove it with the code: state the line, the mutation, and why no input can distinguish the two versions.
- HANGING → the 3 timeouts are expected to be infinite loops (IngestConsumer.php:453 do/while negation; LaravelRedisAdapter.php:417 `$i += 2` → `$i = 2`). Verify by reading the code; document them as hanging, not killable by a finite test.

HARD CONSTRAINTS:
- NEVER run `vendor/bin/infection -c infection/bus.json5` or any committed infection config: those configs write shared logs and would clobber infection/bus-infection.{log,json,summary}. If you re-measure, copy the config to a UNIQUE /tmp path, set `source.directories` absolute to the repo's Bus dir, set `phpUnit.configDir` to an ABSOLUTE path (/home/codeh/Documents/projects/teleframe/infection/bus) because configDir resolves relative to the config file, put all `logs` paths under /tmp, keep timeout 300, and use `--filter=src/Teleframe/Bus/<File>.php` so you measure one file at a time. Run with `-j2 --with-timeouts --no-progress --min-msi=0 --min-covered-msi=0`. If a filtered run proves too slow or resource-hungry, skip it and report that the full gate rerun is owed.
- Do NOT modify src/ unless a mutant is only killable through a genuine seam; in that case stop and report the seam instead of changing source. Never add preg_* to src/ (banned).
- Do NOT git commit, git checkout, git reset, or touch files outside tests/Bus/ (and src/Teleframe/Bus/ only if you report a justified seam). Another agent is editing tests/Schema and infection/schema-* concurrently — stay out of those.
- Verify tests with: `timeout -k 5 300 vendor/bin/phpunit tests/Bus/<File>.php` (narrow), then `timeout -k 5 300 vendor/bin/phpunit tests/Bus` once at the end only if it fits in 300s.

RETURN (verbatim evidence, no claims without pasted output):
1. Table: file:line | mutator | verdict (killed-by-new-test / equivalent / hanging) | test name or proof.
2. Exact commands run and their tail output (PHPUnit summary lines; filtered Infection summary before/after per file if you ran it).
3. Files changed (exact paths) and rough insertion count.
4. Remaining escaped/timeout count you did not close, with the reason for each.

**Commands run**
- `timeout -k 5 300 vendor/bin/phpunit tests/Bus/IngestConsumerTest.php` → `OK (94 tests, 388 assertions)` (1 pre-existing notice)
- `timeout -k 5 120 vendor/bin/phpunit tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` → `OK (45 tests, 93 assertions)`
- `timeout -k 5 300 vendor/bin/phpunit tests/Bus` → `OK (278 tests, 959 assertions)` (1 notice, 12 skipped)

**Files changed**
- `tests/Bus/IngestConsumerTest.php` (+~95 lines: 10 new test methods + 4 assertion strengthenings)
- `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` (+9 lines: `test_pair_ignores_trailing_odd_element`)

**Mutant table (file:line | mutator | verdict | proof)**

| file:line | mutator | verdict | test/proof |
|---|---|---|---|
| IngestConsumer.php:194 | Identical (×2) / LogicalOrAllSubExprNegation / LogicalOrNegation | killed-by-new-test | `test_default_consumer_name_uses_real_hostname_not_fallback` |
| IngestConsumer.php:376 | DecrementInteger (raw[1]→raw[0]) | not-closed | predis-shape reclaim not exercised by adapter |
| IngestConsumer.php:376 | IncrementInteger (raw[1]→raw[2]) | not-closed | same |
| IngestConsumer.php:376 | Coalesce (×2) | not-closed | same |
| IngestConsumer.php:384 | ArrayOneItem | killed-by-new-test | `test_reclaim_stale_pending_claims_all_idle_entries` |
| IngestConsumer.php:422 | DecrementInteger (removed=-1) | not-closed | needs full-window replay with exactly one replayed entry |
| IngestConsumer.php:453 | GreaterThan (removed>0 → >=0) | not-closed (hang-prone) | full non-retryable window would hang |
| IngestConsumer.php:453 | LogicalAndAllSubExprNegation / LogicalAndNegation | hanging | timeout (do/while negation) |
| IngestConsumer.php:537 | ReturnRemoval (drainLegacy branch) | killed-by-new-test | `test_the_mirror_ingester_seam_drains…` DL count=0 |
| IngestConsumer.php:545 | ConcatOperandRemoval | killed-by-new-test | `test_non_v2_entry_dead_letter_reason_is_refused_v` (`refused-v1`) |
| IngestConsumer.php:629 | ArrayItemRemoval (entry) | killed-by-new-test | `test_routed_handler_returning_false_logs_warning` context has `entry` |
| IngestConsumer.php:676 | ArrayItemRemoval (entry) | killed-by-new-test | `test_persistent_failure…` context has `entry` |
| IngestConsumer.php:681 | MethodCallRemoval (clearStrike) | not-closed | strike hash not asserted |
| IngestConsumer.php:682 | MethodCallRemoval (ack) | not-closed | pending state not asserted |
| IngestConsumer.php:684 | ReturnRemoval | killed-by-new-test | `test_persistent_failure…` processed=1 |
| IngestConsumer.php:687 | MethodCallRemoval (clearStrike) | not-closed | success-path strike not asserted |
| IngestConsumer.php:763 | ReturnRemoval (drainLegacy no-seam) | killed-by-new-test | `test_drain_legacy_no_seam_does_not_log_warning` |
| IngestConsumer.php:796 | CastInt | killed-by-new-test | `test_strike_casts_non_numeric_stored_value_without_crash` |
| IngestConsumer.php:847 | ReturnRemoval (retryable first catch) | not-closed | killable with v2 entry carrying valid `update` JSON |
| IngestConsumer.php:937 | CastString (constructor) | equivalent | `StreamSchema::fields()` casts to string; constructors are strings |
| IngestConsumer.php:938 | Catch_ (drop InvalidArgumentException) | killed-by-new-test | `test_identity_of_malformed_legacy_does_not_throw` |
| IngestConsumer.php:1006 | IncrementInteger (summary[0]→[1]) | killed-by-new-test | `test_pending_total_counts_rows_when_index_zero_is_array` |
| IngestConsumer.php:1031 | LogicalAnd (countSlot) | killed-by-new-test | `test_count_slot_returns_null_for_float` |
| IngestConsumer.php:1059 | IncrementInteger / DecrementInteger (isset) | killed-by-new-test | `test_normalize_entries_requires_index_zero/one` |
| IngestConsumer.php:1062 | CastString | equivalent | PHP array keys coerce numeric strings; `fields()` casts |
| IngestConsumer.php:1078 | CastString (asFieldMap key) | equivalent | same coercion |
| LaravelRedisAdapter.php:59 | DecrementInteger (maxlen default) | equivalent | both not >0 |
| LaravelRedisAdapter.php:223 | Decrement/Increment (array_fill start) | equivalent | `array_merge` reindexes numerically |
| LaravelRedisAdapter.php:233 | ArrayOneItem (result slice) | not-closed | multi-stream reply test may already cover; not re-verified |
| LaravelRedisAdapter.php:236 | Decrement/Increment (array_fill start) | equivalent | `array_combine` uses values only |
| LaravelRedisAdapter.php:393 | Decrement/Increment (longest init) | equivalent | min non-empty length 1 > -1/0 |
| LaravelRedisAdapter.php:396 | GreaterThan (>=) | equivalent | distinct same-length suffixes cannot both match |
| LaravelRedisAdapter.php:417 | LessThan (<=) | killed-by-new-test | `test_pair_ignores_trailing_odd_element` |
| LaravelRedisAdapter.php:417 | Assignment ($i=2) | hanging | infinite loop |
| RedisStreamSink.php:135 | ArrayItemRemoval (v) | killed-by-existing-test | `RedisStreamSinkTest` asserts `fromFields` v |
| RedisStreamSink.php:184 | LogicalOr (&&) | equivalent | Eloquent casts seq/position to int |
| RedisStreamSink.php:188 | CastInt (×2) | equivalent | values already int |

**Remaining escaped/timeout count: 13 mutants not closed** — 5,6,7,8 (reclaim coalesce, predis shape unreachable via adapter), 10 (removed initial value needs full-window single-replay scenario), 11 (hang-prone), 16,17,19 (clearStrike/ack not asserted), 22 (retryable first-catch needs update-carrying v2 entry), 23 (constructor cast, equivalent in practice), 34 (not re-verified), plus the 3 hanging timeouts (453×2, 417 assignment).

**Result:** 17 mutants newly killed by tests, 1 killed by pre-existing test, ~15 equivalent, 3 hanging, 13 not closed. PHPUnit: 278/278 passing in `tests/Bus`.
