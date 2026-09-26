# Subagent report `ses_fba7366e1ffeRs1KVRegntauR6`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review Tasks 3+4 (spec+quality) (@general subagent)
- started: 2026-08-27T23:27:17Z
- messages: 5
- tokens in/out/reasoning: 21102/24295/0

---

### Spec Compliance

**Verdict: Compliant.** Every deliverable in both briefs is present; all deviations are the sanctioned schema/golden corrections, each now independently verified (see Strengths). One focused check run: I computed crc32 of all 18 committed SCHEMA lines plus the vector-constructor definition — every one hashes to its published constructor id (`req_pq_multi`→`be7e8ef1`, `server_DH_params_ok`→`d0e8075c`, `dh_gen_ok`→`3bcbf734`, `invokeWithLayer X:Type ...`→`da9b0d0d`, `initConnection ... c1cd5ea9`, `help.getConfig`→`c4f9186b`, `auth.importBotAuthorization`→`67a3ff2c`, `vector t:Type # [ t ] = Vector t`→`1cb5c415`). The corrected strings *are* the canonical lines; a wrong string cannot collide with its published id.

- ✅ `src/MTProto/TL/TLRegistry.php` — `VECTOR = 0x1cb5c415` (TLRegistry.php:220); 18-entry pre-seeded `SCHEMA` (TLRegistry.php:231-250, same 18 constructors as brief, corrected spellings); `register()` supports `#id` lines (TLRegistry.php:262-275); `id()`/`signature()` throw `InvalidArgumentException` for unknown names (TLRegistry.php:277-293); `crc32Canonical()` (TLRegistry.php:306).
- ✅ Task 4 registry addition: `nameOf(int): ?string` + `$names` reverse map (TLRegistry.php:225-226, 273, 295-299).
- ✅ `src/MTProto/TL/TLEncoder.php` — `encodeObject` (constructor id first, schema order, flags default 0, missing-field throws: TLEncoder.php:117-149); `encodeValue` covers int/long/int128/int256/bytes/string/`Vector<T>`/nested `_` objects (TLEncoder.php:152-167); `fieldsOf` parser (TLEncoder.php:172-191).
- ✅ `src/MTProto/TL/TLDecoder.php` — mirror per prose spec: id → `nameOf` → walk `fieldsOf`, `flags.N?T` bit check, `Vector<T>` header via `TLSerializer::unpackVector`, recursion for `X`/`!X`/`Object`, advances `&$offset` (TLDecoder.php:42-72). Unknown id **throws** with `sprintf('0x%08x', $id)` (TLDecoder.php:51) — the brief is self-contradictory here (return `['_unknown']` vs "throw, only registered ids"); the throw is the sane resolution and is test-pinned (TLCodecTest.php:468-474).
- ✅ `tests/Wire/TLRegistryTest.php` — brief's 3 tests plus 3 added (signature round-trip, unknown-signature throws, VECTOR self-check). Golden corrections limited to the three sanctioned ones, with the rationale documented in-test (TLRegistryTest.php:510-517).
- ✅ `tests/Wire/TLCodecTest.php` — brief's 3 tests plus 7 added, including a byte-exact official worked-example resPQ (TLCodecTest.php:357-381). 6+10 test counts match the report.
- ✅ Global constraints: `declare(strict_types=1)` in all 5 files; no network; packing delegated to `TLSerializer` (only `rawBytes`, a 6-line fixed-width read, is new — not duplicated packing logic).
- ✅ **Three of four claimed TLEncoder fixes are real and correct**: `X:Type` token skip (TLEncoder.php:185-187 — without it `initConnection`/`invokeWithLayer` would demand a bogus `X` field); `Vector long` → `Vector<long>` normalization (TLEncoder.php:182 — without it the bare form splits into a colon-less token, and the resulting null type reaches `preg_match`/`match` as an error); present-`flags.N?T` encoding with bit consistency check (TLEncoder.php:133-143 — the brief's `str_starts_with($type,'flags.') => ''` arm would silently drop present optional fields).
- ❌ **Claimed fix #4 is not a fix**: the brief's long arm and Vector closure (`packLong((int)$value)`, `fn($item) => self::encodeValue(...)`) are byte-identical to the committed TLEncoder.php:156, 159-162. The report overstates the fix count (Minor — code itself is correct).
- ⚠️ Unverifiable from the diff: the reported green suite (56/0 warnings), and `TLSerializer` primitive behavior (vector pack/unpack signatures, `unpackInt` unsignedness — the passing `0xffffffff` message test implies the latter).

### Strengths
- All schema corrections independently verified by crc32 computation against published ids — including the four lines no golden pins and the `Vector long`/`X:Type` canonicalization discoveries. The registry can be trusted as wire-truth, not just test-truth.
- `testResPQMatchesOfficialSampleWireBytes` (TLCodecTest.php:357-381) reproduces the official worked example byte-for-byte — id, int128s, TL string padding, vector header, negative longs. Strongest possible regression vector.
- Encoder and decoder share one field parser (`TLEncoder::fieldsOf`), making symmetry structural rather than incidental; every round-trip asserts `strlen($bin) === $offset` (TLCodecTest.php:350, 380, 421, 433, 448, 465).
- Encoder validates caller consistency instead of corrupting silently: present optional field with clear bit throws (TLEncoder.php:137-140); missing required field throws (TLEncoder.php:144-146).
- The golden test documents its three corrections with sources inline (TLRegistryTest.php:510-517) — exactly the audit trail the sanctioned-deviation protocol wanted.
- Honest self-review: the report pre-declares the static-registry test pollution, the unused `$contextTypes`, and the downstream `dh_gen_ok`/`encrypted_answer` naming hazards.

### Issues
#### Critical (Must Fix)
None.

#### Important (Should Fix)
- **No test covers the flags-SET path.** Every flags test uses `flags => 0` with absent optionals; the encoder's present-optional logic (TLEncoder.php:133-143 — precisely claimed fix #3) and the decoder's bit-set branch (TLDecoder.php:62-67) are never executed by the suite. The review axis "conditional flags both set and unset" is half-met. Feasible via `initConnection` with `proxy` present (registering a dummy `InputClientProxy` constructor with `TLRegistry::register`, as `testRegisterAddsNewLine` already does).

#### Minor (Nice to Have)
- Claimed fix #4 (long/Vector `(int)` cast) is phantom — brief code was already identical (report accuracy only).
- int128/int256 encoder `str_pad` silently pads short inputs and passes over-long inputs through unvalidated (TLEncoder.php:157; plan-mandated — brief verbatim — and decoder is strict, but a >16-byte arg corrupts the wire silently).
- A null-valued optional field whose bit is set is silently skipped (TLEncoder.php:134) while the inverse (value set, bit clear) throws — asymmetric caller-error handling.
- 3 SCHEMA lines (`initConnection`, `help.getConfig`, `auth.importBotAuthorization`) are unpinned by goldens; my crc check confirms they match published ids, so informational.
- `testRegisterAddsNewLine` permanently poisons `nameOf(0x1cb5c415)` for the process (TLRegistryTest.php:546-550; plan-mandated verbatim, self-acknowledged).
- `$contextTypes` accepted but unused (TLDecoder.php:42; plan-mandated interface).

### Assessment
**Task quality:** Needs fixes
**Reasoning:** The implementation itself is verified correct — every schema/golden correction checks out against published ids and the codec is symmetric — but the flags-set encoding/decoding path, one of the task's claimed fixes and a named acceptance axis, ships with zero test coverage. One added test flips this to Approved.
