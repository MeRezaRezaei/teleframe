READ-ONLY analysis task in the PHP repo at /home/me/Documents/projects/teleframe. You inherit these HARD RULES:
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no checkout, apply, stash, commit). `git show`/`git diff`/`git log`/grep/file reads are fine.
- Do NOT run the test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in that tree right now.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents (depth limit 5); they inherit these rules.

GOAL: audit ONE test file, /home/me/Documents/projects/teleframe/tests/Store/TelegramStoreChannelWireKeyTest.php (696 lines, added by commit 442be577), and answer precisely, with file:line evidence for every statement.

Background facts already independently established (do not re-derive, but you may spot-check):
- `TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates TLRegistry's DECLARED fields for the constructor, looks each up BY NAME in the caller's $args, throws `RuntimeException("TLEncoder: missing field '<name>' for <ctor>")` if a non-flag declared field is absent, and silently IGNORES any key the constructor does not declare. So an undeclared key is dropped and a missing declared field throws.
- Runtime registry (verified): `inputMediaDocument#a8763ab5` declares fields in order: `flags:#`, `spoiler` (flags.2), `id:InputDocument` (NON-FLAG, position 2), `video_cover` (flags.3), `video_timestamp` (flags.4), `ttl_seconds` (flags.0), `query` (flags.1). It does NOT declare `document` or `force_file`.
- `inputMediaDocument`'s `id` is typed `InputDocument`; `inputDocument#1abfb575` = {id:long, access_hash:long, file_reference:bytes} and IS a valid InputDocument. `inputDocumentFileLocation#bad07584` = {id, access_hash, file_reference, thumb_size} and is an InputFileLocation (belongs to upload.getFile), NOT an InputDocument.
- The current production code src/Teleframe/Store/TelegramStoreChannel.php:466-489 sends `'_' => 'inputMediaDocument'`, `'id' => ['_' => 'inputDocument', 'id' =>, 'access_hash' =>, 'file_reference' =>]`.
- The pre-fix code sent `'_' => 'inputMediaDocument', 'document' => <an inputDocumentFileLocation array>, 'force_file' => true`.

QUESTIONS TO ANSWER:

Q1 — GENUINE OR SELF-CONFIRMING? For EACH test method in the file, classify it: does it read expectations out of TLRegistry at runtime and/or round-trip through the real TLEncoder/TLDecoder (GENUINE), or is it a literal-vs-literal string/source-text assertion (SELF-CONFIRMING)? Give a per-test-method table with name, line number, and classification. Be honest about any test that is literal-vs-literal or that greps the source file's text.

Q2 — THE CRITICAL ONE: FALSIFICATION OF A RENAME-ONLY FIX. The commit claims: "a rename-only fix (renaming `document`->`id` but KEEPING the inputDocumentFileLocation value, and dropping/keeping force_file) would ENCODE CLEANLY and would still be rejected by the server... the suite proves a rename-only fix would have passed [is falsified]". Determine, test method by test method: would a hypothetical variant of the production code that sends `'_' => 'inputMediaDocument', 'id' => ['_' => 'inputDocumentFileLocation', 'id' => .., 'access_hash' => .., 'file_reference' => .., 'thumb_size' => ..]` (i.e. the KEY fixed, the VALUE still the wrong constructor) be CAUGHT by this test file? Name the exact test method + line + the exact assertion that would fail, or state plainly that NO test catches it.

Q3 — THE REGISTRY-PIN TEST. Identify any test that pins TLRegistry's field names/types against the vendored `.tl` (likely src/Schema/schema/sources/api.tl). For such a test: would it still be GREEN under a rename-only fix? (It compares the REGISTRY to the spec, not the caller, so reasoning is required — state it.) Also: does any test assert the VALUE's `_` constructor is `inputDocument` (not `inputDocumentFileLocation`)?

Q4 — W2 coverage. Confirm whether the file genuinely covers the `upload.saveBigFilePart` / `file_total_parts` defect (i.e. drives the real channel and inspects the real `uploadPart` api closure's wire array, or the real encoder). Give lines.

Q5 — HONEST WEAKNESSES. List any place where the test would pass even though the production code is wrong (a blind spot), or where a test is tautological. Be specific with lines. Do not invent problems; if there are none, say so.

Report format: a compact per-question answer with file:line for every claim. No file writes. Do not run the test suite.

I'll start by reading the test file and the production code.

All premises verified by direct inspection. Registry dump (`TLRegistry::signatureOf`, run read-only): `inputMediaDocument` = `flags, spoiler(2), id, video_cover(3), video_timestamp(4), ttl_seconds(0), query(1)`; `upload.saveBigFilePart` = `file_id, file_part, file_total_parts, bytes`; `InputDocument` union members in `api.tl` = `{inputDocumentEmpty, inputDocument}`. The test's own `specFieldNames` parser, run standalone, reproduces the registry's field-name list **exactly** for all 8 constructors.

## Q1 — Per-test classification

| Test method | Line | Class |
|---|---|---|
| `test_registry_matches_the_vendored_spec_for_every_constructed_type` | 380 | **GENUINE** (registry `declaredFields` 71-79 vs. `api.tl` parsed by `specFieldNames` 90-119 — two independent sources). But it never touches the caller. |
| `test_the_two_fixed_declarations_are_what_the_spec_says` | 406 | **GENUINE but spec-only**: 408-422 read `api.tl`; 427-432 read `TLRegistry`'s `flagWord` for `id`. Nothing about production code. |
| `test_every_constructed_payload_encodes_through_the_real_encoder` | 439 | **GENUINE, strongest**: drives the real channel (`driveChannel` 246-295 → real `scopeApi`), reads `TLRegistry` (446), runs real `TLEncoder`/`TLDecoder` (453), plus undeclared-key audit 458-468 and order proof 470-488. |
| `test_part_count_reaches_the_wire_at_its_declared_key_on_every_part` | 512 | **GENUINE**: real drive, real encoder round-trip at 534. |
| `test_reference_publish_sends_a_declared_input_document` | 552 | **GENUINE**: real drive (555-559), registry (562), spec union (573), real encoder (590). The one that tests the *value type*. |
| `test_the_internal_resilient_part_key_is_distinct_from_the_declared_one` | 603 | **SELF-CONFIRMING / SOURCE-TEXT**: 613-620 `file_get_contents(TelegramStoreChannel.php)` + `assertStringContainsString("'file_total_parts' => \$totalParts,")`. Registry assertions at 607-608 are registry-vs-itself (tautological). The three textual assertions are a *duplicate* of what test 4 already proves behaviourally. |
| `test_the_old_total_parts_shape_is_rejected_by_the_real_encoder` | 629 | Real encoder, **hardcoded literal input** (631). Proves the encoder rejects the old shape; proves nothing about what production sends. |
| `test_the_old_document_force_file_shape_is_rejected_by_the_real_encoder` | 644 | Same: literal (646-656) → real encoder (661). |
| `test_renaming_the_key_alone_would_encode_and_still_be_wrong` | 671 | Real encoder (686) + spec union (690-694) on a **hypothetical literal**. Never executes production code. |

**Docblock overstatement:** lines 36-40 claim "Every expectation below is read out of `TLRegistry` at runtime and the params are round-tripped through the real `TLEncoder`/`TLDecoder`." True for 1-5; false for 6 (source grep, 613-620); only half-true for 7-9 (real encoder, but the params are literals, not the channel's).

## Q2 — Rename-only variant: CAUGHT, twice — one deliberate, one accidental

Variant: `'id' => ['_' => 'inputDocumentFileLocation', 'id', 'access_hash', 'file_reference', 'thumb_size']`, `force_file` dropped.

- **T1 (380) — GREEN.** Registry and `api.tl` are untouched by a caller rename.
- **T2 (406) — GREEN.** Spec-only assertions.
- **T3 (439) — RED, but *incidentally*.** `capturedConstructions` 337-338 records `['sendReference document'] => [(string) $media['id']['_'], ...]` = `inputDocumentFileLocation`, which **collides** with the two `upload.getFile` location sites (357-360) already in `$seen`. Distinct constructors drop 8 → 7, so **`self::assertCount(8, $seen, ...)` at line 505 fails**. Note the deliberate union check is *not* in this test: the `sendReference document` site declares `thumb_size`, which `inputDocumentFileLocation` does declare, so the undeclared-key audit (462-467) and the round-trip at 453 both pass.
- **T4 (512) — GREEN** (part count, unrelated).
- **T5 (552) — RED, deliberately, at line 574.** `specUnionMembers('InputDocument')` = `{inputDocumentEmpty, inputDocument}` (verified) does not contain `inputDocumentFileLocation`, so `self::assertContains((string) $media['id']['_'], $members, ...)` (574-579) fails. This is the intended catch.
- **T6 (603) — GREEN.** Source-text only, and the three `total_parts` strings it greps live in `putChunk`/`dispatchResilient`/`uploadPart`, untouched by a `sendReference` rename.
- **T7 (629), T8 (644), T9 (671) — GREEN.** All three use hardcoded literals; production code is never executed.

**If the variant also KEEPS `force_file`:** additionally T5 line 567 (`assertContains($key, $declared)` over `array_keys($media)`) and T3 line 462 both fail on the undeclared `force_file`.

**Consequence for the commit's claim.** The claim "the suite proves a rename-only fix would have passed [is falsified]" is **true only of the union check**. A rename-only fix would *not* have passed this file overall — `assertCount(8, $seen)` at 505 catches it too. The framing is defensible for T5 but overstated for "the suite"; and the T5 catch is a single `assertContains` on a 2-member set.

## Q3 — The registry-pin test

- **Test:** `test_registry_matches_the_vendored_spec_for_every_constructed_type` (380-400), backed by `specFieldNames` (90-119) reading `src/Schema/schema/sources/api.tl`, plus `test_the_two_fixed_declarations_are_what_the_spec_says` (406-433).
- **Under a rename-only fix: GREEN, and it must be.** It compares `TLRegistry` (loaded from `src/Schema`) against the vendored `.tl`. A caller rename touches only `TelegramStoreChannel.php:484-489`. Verified: registry names == spec names for all 8 constructors.
- **Does any test in this file assert the value's `_` is exactly `inputDocument`? NO.** T5 574 asserts *membership* in `{inputDocumentEmpty, inputDocument}`. `inputDocumentEmpty` would clear 574; it is stopped only incidentally, by 582-588 (it declares no fields) and 591-593 (`$decoded['id']['id'] === 777`).
- **Elsewhere in the suite: YES** — `tests/Store/TelegramStoreChannelReferenceTest.php:73`, `assertSame('inputDocument', $send['media']['id']['_'])`. But that test runs on `FakeStoreApi` (an injected map), not the real `scopeApi`, so it is a *literal-vs-value* assertion on a fake, independent of the encoder.

## Q4 — W2 coverage: genuine

`test_part_count_reaches_the_wire_at_its_declared_key_on_every_part` (512-541) does drive the real path end to end:
- 253-254: `putChunkBytes` with `PART_SIZE + 1` bytes → 2 parts; asserted at 524.
- The channel's real `ResilientCall` → `dispatchResilient` (`src/Teleframe/Store/TelegramStoreChannel.php:724-730`) → the **real** `scopeApi` `uploadPart` closure (`src/.../TelegramStoreChannel.php:326-349`, which is where `'file_total_parts' => $totalParts` lives at 347), reached via `TelegramStoreChannel::scopeApi($scope)` at test line 249 — the production map, not a hand-built imitation.
- 517-521: the recorded `upload.saveBigFilePart` params *are* the real wire array.
- 527 reads the count key positionally out of the registry (`$declared[2]` = `file_total_parts`), 534 runs the **real encoder/decoder**, 535 checks the true value 2, 539 asserts `total_parts` never reaches the wire.

Corroborated by T7 (629-637) and T6 (603-621).

## Q5 — Honest weaknesses

1. **The registry-pin test pins NAMES, not TYPES.** `declaredFields` (74-79) and `specFieldNames` (106-113) both collect only `$field['name']`; `grep 'field\[.type.\]'` over the file returns **nothing**. A registry that declared `id:InputFileLocation` would pass T1 and T2. T5's union is hardcoded to the literal `'InputDocument'` at 573 rather than read from the registry's declared type for `id`. This is the sharpest blind spot.
2. **T6 (603-621) is source-text.** `assertStringContainsString("'file_total_parts' => \$totalParts,", $source)` (620) is a duplicate of T4's behavioural proof, and is satisfied by text that may be dead code. It also breaks on any harmless refactor of the closure.
3. **Vestigial/dead coverage code.** Line 497's `$expected === 'read peer' && $site === 'read peer'` can never be true — `'read peer'` is not a key of `constructions()` (57-67). Conversely the `'caller peer'` site (345-347) is produced but never *required* by the coverage loop (494-503), which iterates only `constructions()`.
4. **`T9` (671-695) is the file's only demonstration of the trap, and it exercises no production code.** If `specUnionMembers('InputDocument')` ever returned an empty list (schema rename, line-wrapping), `assertNotContains` at 690 passes **vacuously** — a false green in the falsification itself.
5. **`specFieldNames` re-reads all of `api.tl` on every call** (92) — 9× in T1, 4× in T2, uncached. Performance nit only, no correctness impact.
6. **No false-green found in T3/T4/T5 for the *fixed* code** — I found no place where the current production shape would let a wrong implementation through other than items 1 and the `inputDocumentEmpty` case above.
