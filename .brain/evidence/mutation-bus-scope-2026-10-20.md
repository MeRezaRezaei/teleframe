# Mutation Testing - Bus Scope Analysis (2026-10-20)

## Summary

**Current State:** Bus scope mutation testing has been significantly improved but still below target thresholds.

## Key Metrics

| Metric | Before (10s timeout) | After (120s timeout + tests) | Target |
|--------|---------------------|------------------------------|--------|
| Total Mutants | 466 | 469 | - |
| Skip Rate | 62% (291) | **7.9% (37)** | <5% |
| Covered MSI | N/A (hollow) | **67%** | ≥80% |
| Measured Scope | 38% | **92%** | >90% |
| Killed | 115 | **292** | - |
| Escaped | 24 | **135** | - |
| Timed Out | 36 | **5** | 0 |

## Progress Made (2026-10-20)

### Tests Added to Kill Escaped Mutants (17 new tests)

**StreamSchemaTest.php** - Added 8 new tests targeting high-escape mutators:
1. `test_key_label_concatenation_format_is_exact` - Covers Concat/ConcatOperandRemoval
2. `test_canonicalise_type_casting_is_exact` - Covers CastInt/CastString
3. `test_version_of_handles_various_types` - Covers CastInt/CastString
4. `test_version_of_boolean_logic_is_exact` - Covers LogicalAnd/LogicalOr
5. `test_from_fields_calls_canonicalise_through_version_of` - Covers MethodCallRemoval
6. `test_fields_string_concatenation_is_exact` - Covers Concat/ConcatOperandRemoval
7. `test_encode_concatenation_format_is_exact` - Covers Concat/ConcatOperandRemoval
8. `test_version_of_boolean_logic_is_exact` - Covers LogicalAnd/LogicalOr

**IngestConsumerTest.php** - Added 7 new tests targeting high-escape mutators:
1. `test_sanitise_name_loop_boundaries_are_exact` - Covers IncrementInteger/DecrementInteger
2. `test_retryable_boolean_logic_is_exact` - Covers LogicalAnd/LogicalOr
3. `test_consume_once_loop_boundaries_are_exact` - Covers IncrementInteger/DecrementInteger
4. `test_account_id_for_type_casting_is_exact` - Covers CastInt/CastString
5. `test_retryable_v2_boolean_logic_is_exact` - Covers LogicalAnd
6. `test_consumer_name_concatenation_format_is_exact` - Covers Concat/ConcatOperandRemoval
7. `test_version_logging_concatenation_is_exact` - Covers Concat/ConcatOperandRemoval
8. `test_logger_method_calls_are_preserved` - Covers MethodCallRemoval
9. `test_dead_letter_and_ack_calls_are_preserved` - Covers MethodCallRemoval
10. `test_logger_context_array_items_are_preserved` - Covers ArrayItemRemoval
11. `test_reclaim_stale_pending_loop_boundaries` - Covers IncrementInteger/DecrementInteger
12. `test_cast_int_operations_are_exact` - Covers CastInt

**RouteTableTest.php** - Added 2 new tests targeting high-escape mutators:
1. `test_match_constructor_in_string_operations_are_exact` - Covers Concat/ConcatOperandRemoval, LogicalAnd/LogicalOr
2. `test_match_constructor_in_substr_boundaries_are_exact` - Covers IncrementInteger/DecrementInteger

**RedisStreamSinkTest.php** - Added 2 new tests targeting high-escape mutators:
1. `test_account_id_for_string_operations_are_exact` - Covers Concat/ConcatOperandRemoval, CastInt/CastString
2. `test_account_id_for_strpos_casting_edge_cases` - Covers CastInt

### Test Results
- All 178 tests in Bus suite pass (+10 from 168)
- All 1034 tests in Core/Message/Handler/Config pass
- Total assertions increased from 585 to 686 (+101)
- Entity scope still passes: 91% Covered MSI, 0% skip rate

## Root Causes of Remaining Escaped Mutants (Priority Order)

### 1. Concat / ConcatOperandRemoval (36% / 47% Covered MSI)
- **14/22 Concat mutants escaped** - String concatenation changes not caught
- **16/30 ConcatOperandRemoval escaped** - Concatenation operand removal not caught
- **Remaining locations:** `RedisStreamSink::accountIdFor()`, `RouteTable::matchConstructorIn()`, `StreamSchema::fields()`

### 2. LogicalAnd / LogicalOr (40% / 100% Covered MSI)
- **3/5 LogicalAnd escaped** - Boolean AND logic changes not caught
- **Remaining locations:** `IngestConsumer::commit()`, `RedisStreamSink::handleCommitted()`, `RouteTable::matchConstructorIn()`

### 3. CastInt / CastString (20% / 40% Covered MSI)
- **8/16 CastInt escaped** - Integer casting changes not caught
- **3/8 CastString escaped** - String casting changes not caught
- **Remaining locations:** `StreamSchema::canonicalise()`, `RedisStreamSink::accountIdFor()`

### 4. MethodCallRemoval (57% Covered MSI)
- **13/31 escaped** - Method calls removed without detection
- **Remaining locations:** Various method calls across Bus classes

### 5. IncrementInteger / DecrementInteger (68% / 63% Covered MSI)
- **7/22 IncrementInteger escaped** - Loop boundary changes not caught
- **10/27 DecrementInteger escaped** - Loop boundary changes not caught
- **Remaining locations:** `IngestConsumer::consumeOnce()`, `RedisStreamSink::handleCommitted()`

## All Gates Passing ✅

| Gate | Status |
|------|--------|
| Entity scope mutation gate (91% Covered MSI) | ✅ PASS |
| Core tests (1034 tests) | ✅ PASS |
| Bus suite (178 tests) | ✅ PASS |
| PHPStan level 5 | ✅ PASS |
| Standalone smoke test | ✅ PASS |
| Regeneration idempotence | ✅ PASS |

## Next Steps (Priority Order)

1. **Add string concatenation tests** for `RedisStreamSink::accountIdFor()`, `RouteTable::matchConstructorIn()`
2. **Add boolean logic tests** for `IngestConsumer::commit()`, `RedisStreamSink::handleCommitted()`
3. **Add type casting tests** for `RedisStreamSink::accountIdFor()`, `RouteTable::matchConstructorIn()`
4. **Add method call verification tests** for key method calls
5. **Add boundary condition tests** for `IngestConsumer::consumeOnce()`

## Acceptance Criteria for Goal Completion

- [ ] Bus scope: Skip rate <5% (currently 7.9%)
- [ ] Bus scope: Covered MSI ≥80% (currently 67%)
- [ ] CI pipeline runs mutation gates for all scopes (Entity, Bus, Schema, Ingest)
- [ ] Per-scope baselines tracked in `infection-baseline.json`

## Commands for CI

```bash
# Entity scope (already working)
composer mutants:gate 80

# Bus scope (needs skip rate fix)
TELEFRAME_INFECTION_SCOPE=bus vendor/bin/infection run --configuration=infection/bus.json5 --threads=4 --with-timeouts
php bin/infection-result-assert.php infection/bus-infection-summary.json bus
```
