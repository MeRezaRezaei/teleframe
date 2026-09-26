# Subagent report `ses_fb7e66fbeffeXLjU63kJhgzpMW`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review T2 (spec+quality) (@general subagent)
- started: 2026-08-28T11:20:30Z
- messages: 6
- tokens in/out/reasoning: 19204/13781/0

---

### Spec Compliance

| Brief requirement | Verdict |
|---|---|
| Files: modify TLRegistry/TLEncoder/TLDecoder; append to TLRegistryTest | ✅ exactly those 4 files |
| Step 1: test appended verbatim (incl. `assertSame($sig, …)` cache check) | ✅ diff hunk matches brief byte-for-byte |
| Step 2: red run first | ✅ report shows `Call to undefined method TLRegistry::signatureOf()` |
| `TLRegistry::signatureOf` per brief (boot + `?? throw`) | ✅ TLRegistry.php:241-245, verbatim |
| `register()` stores parse-once `$parsed[$name]`; id via `hasExplicitId ? parsed->id : crc32Canonical($line)` | ✅ TLRegistry.php:145-153; crc still over the raw line as passed, so id-less lines keep crc ids |
| TLEncoder::encodeObject iterates cached `fields` with `flagWord`/`bit` | ✅ three-pass structure, skip/bit-clear/missing-field semantics and error texts preserved (bit renders decimal either way) |
| TLDecoder::decodeObject drops the conditional `preg_match` walk | ✅ TLDecoder.php:45-61 |
| `fieldsOf` = BC wrapper → `[name, type]` via parser, conditionals re-rendered `flagWord.N?Type` | ✅ TLEncoder.php:80-90; matches Step 3's exact wording; grep confirms zero remaining src/ callers (BC-only) |
| Delete `:Vector` normalization + `#`-strip regexes | ✅ |
| Step 4 gates | ✅ reported 122/122, phpstan [OK], e2e 5/5, + 714-line old-vs-new parity harness (0 mismatches); zero `preg_` in src/ independently verified by my grep |
| Binding: existing tests unmodified | ✅ verified in diff: `tests/` = 10 insertions, 0 deletions, append-only |

**Ruling on the sanctioned deviation (degraded wrappers WITH field lists): correct and required.** `TLCodecTest::testInvokeWithLayerNestsQuery` (L129-144) asserts the nested `query` id at wire offset 8 — i.e. `layer:int` bytes at 4-8 — and `testFlagsSetEncodesAndDecodesPresentOptional` (L146-180) encodes/decodes `initConnection` asserting the `proxy` id at offset 44 and `params` absent; both lines go through the codecs, as does `initConnection` in `EncryptedConnection`. Empty degraded fields would have made `encodeObject` emit a bare 4-byte id → wire bytes change, unmodifiable tests fail. The degraded token walk provably reproduces the regex-era `fieldsOf` output for these lines (`X:Type` skipped, `!X` kept as a plain type hitting the `encodeValue`/`decodeValue` default nested-object branch, conditionals decomposed); the harness confirms 0/714 including both wrappers. The binding byte-identical constraint outranks the carry-forward's "empty fields" suggestion; the implementer surfaced the conflict with evidence rather than following it blindly.

### Strengths
- Byte-safety is proven both structurally (token-walk equivalence in `parseGenericWrapper`) and empirically (side-by-side old-class harness over all 714 registered lines, wrappers included).
- `parseStrictly` (TLRegistry.php:156-169) rethrows with the full line text and chains the parser exception — loud boot failure on malformed generated lines, parser itself untouched (frozen carry-forward honored).
- Encoder error-message texts interpolated identically; id computation preserved exactly (crc over raw line).
- Honest, evidence-backed report: deviations called out with test line numbers, harness kept outside the repo, nothing committed.

### Issues
- **Critical:** none.
- **Important:** none.
- **Minor:**
  1. TLRegistry.php:145 — `str_contains($line, 'X:Type')` is a substring discriminator; a hypothetical future strict-parseable line containing that substring inside a token (e.g. `maxX:Type`) would silently take the degraded path. Unreachable for the 714 known lines (harness proves none misroute); matching on the wrapper constructor names would be tighter.
  2. TLRegistry.php:192-194 — `(int) strpos($line, '=')` casts `false`→0, so a wrapper-flagged line lacking `=` would build a garbage returnType/body silently rather than throw; likewise the `#id` tail isn't capped at the old regex's `{1,8}` hex digits. Both unreachable for the two known wrapper lines (neither carries `#id`); old code never validated here either. Cosmetic duplicate `explode(' ', $line, 2)[0]` at :194.
  3. `register()` now throws `InvalidArgumentException` on malformed lines where the old regex silently crc'd garbage — an intentional, plan-sanctioned hardening delta on invalid input only; noting for the record, not a defect.

### Assessment
**Task quality: Approved** — every brief requirement is met (Step-3 text verbatim), tests are provably append-only, zero `preg_` remains in src/ (independently verified), and the one deviation is not just justified but mandatory for byte-identical wire behavior, with 714-line parity evidence behind it. The minors are unreachable-robustness nits suitable for a G3 cleanup note, not blockers.
