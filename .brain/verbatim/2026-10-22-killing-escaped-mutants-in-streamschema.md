You are working in /home/codeh/Documents/projects/teleframe (PHP 8.3, PHPUnit 12.5.40). Your ONLY job: kill escaped mutants in src/Teleframe/Bus/StreamSchema.php by strengthening tests/Bus/StreamSchemaTest.php. Do NOT modify src/ files. Do NOT commit. Do NOT touch any other file.

MUTANTS (17 escaped), from infection/bus-infection.log (`N) /path/StreamSchema.php:LINE [M] MutatorName` headers + diffs; inspect with `grep -A8 "StreamSchema.php:113" infection/bus-infection.log`):
113 Concat, ConcatOperandRemoval | 122 BitwiseOr | 177 DecrementInteger, IncrementInteger | 221 DecrementInteger, IncrementInteger | 231 ArrayItemRemoval, Foreach_ | 245 CastInt | 247 CastInt | 306 ConcatOperandRemoval, Concat x2, ConcatOperandRemoval | 317 ArrayItemRemoval | 331 CastString

METHOD: Read src/Teleframe/Bus/StreamSchema.php around each line and the diffs. Add focused tests to tests/Bus/StreamSchemaTest.php that fail under each mutant. Angles: VERSION vs VERSION_PAYLOAD bit-or encoding, versionOf() absence/presence and exact int casts, keyLabel() formatting/leftover field exclusion, fromFields()/canonicalise() map shape and array-item handling, decodeLegacy() guard messages and casts, seq/position sentinels (-1) and legacy detection. Run only `timeout -k 5 120 vendor/bin/phpunit tests/Bus/StreamSchemaTest.php`. Keep style, snake_case test names, no preg_*. Report any truly equivalent/unreachable mutant instead of chasing it. Do not edit infection configs. Do not commit.

RETURN: (1) mutants killed per line with proving test names; (2) judged-unreachable mutants + why; (3) final phpunit output; (4) files changed.

(1) Killed mutants (line → test):
- 113 Concat/ConcatOperandRemoval → test_encode_refusal_message_is_exact
- 122 BitwiseOr → test_encode_does_not_escape_slashes
- 177 Decrement/IncrementInteger → test_decode_refuses_entry_at_depth_boundary_original_allows / test_decode_rejects_payload_one_level_too_deep
- 221 Decrement/IncrementInteger → test_decode_legacy_refuses_entry_at_depth_boundary_original_allows / test_decode_legacy_rejects_payload_one_level_too_deep
- 231 ArrayItemRemoval/Foreach_ → test_decode_legacy_requires_account_id_update_and_ts
- 245/247 CastInt → test_decode_legacy_casts_account_id_and_ts_to_int
- 306 Concat/ConcatOperandRemoval (×4) → test_canonicalise_refusal_message_is_exact
- 317 ArrayItemRemoval → test_canonicalise_requires_account_id
- 331 CastString → test_canonicalise_casts_constructor_to_string

(2) Unreachable/equivalent: none — all 17 escaped mutants killed (infection now reports 62/62 killed).

(3) Final phpunit:
```
PHPUnit 12.5.40 ... OK (47 tests, 139 assertions) Time: 00:00.012, Memory: 34.50 MB
```

(4) Files changed: tests/Bus/StreamSchemaTest.php only.
