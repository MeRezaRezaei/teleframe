# Subagent report `ses_fba496b17ffeYNTU8YPncxMSUv`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review Tasks 6+7 (spec+quality) (@general subagent)
- started: 2026-08-28T00:13:08Z
- messages: 6
- tokens in/out/reasoning: 27993/34586/0

---

### Spec Compliance

**Verdict: Approved with pre-Task-11 preconditions (one "Needs fixes" item — see Important #2).**

| File | Brief | Status |
|---|---|---|
| `src/MTProto/Connection/PlainConnection.php` | Task 7 | ✓ Matches brief verbatim (public `$socket`, ctor-injectable socket, `connect()` writes init via `FrameCodec::writeInit`) |
| `tests/Wire/PlainConnectionTest.php` | Task 7 | ✓ Sanctioned socket-pair variant (brief note, line 52) + loopback init-byte test + idempotent-close test; `strict_types` ✓, loopback/socket-pair only ✓ |
| `src/MTProto/Crypto/AuthKeyFactory.php` | Task 6 | ✓ With documented, transcript-verified deviations (below) |
| `src/MTProto/resources/telegram_public_key.pub` | Task 6 Step 0 | ✓ Sanctioned deviation: gramjs-sourced, 2 PKCS#1 PEM blocks |
| `tests/Wire/AuthKeyFactoryOfflineTest.php` | Task 6 | ✓ All 3 mandated tests present, two upgraded to transcript vectors |

- **Sanctioned corrections applied**: `dh_gen_ok` (AuthKeyFactory.php:270, registry TLRegistry.php:44 ✓), `encrypted_answer` (:233, TLRegistry.php:40 ✓), string-typed fields ✓, `new_nonce` = 32 random bytes (:161, `int256` in registry ✓), placeholder `hash_equals` removed ✓, `SessionData` named args match real constructor ✓ (verified against src/MTProto/SessionData.php:15-21).
- **Deviation 1 (key bundling) — verified self-consistent.** PEM decode: 2×270-byte PKCS#1 DER (2048-bit, e=0x010001); key 1 modulus starts `e8bb3305c0b52c6cf2afdf76` — the current production Telegram key (gramjs), *not* the `c150…` historical docs key the review package expected. The discrepancy is immaterial because the fingerprint chain self-verifies: the test pins `85fd64de851d9dd0` (AuthKeyFactoryOfflineTest.php:449), which I independently confirmed equals signed int64 `-3414540481677951611` (a long-known Telegram fingerprint, LE byte order) — a pinned SHA1-over-TL(n)||TL(e) match is a de facto key-identity proof. Deriving from TL strings, not DER, is correct per `rsa_public_key n:string e:string`.
- **Deviation 2 (newNonceHash1) — verified pinned.** Test pins `aa404b58df404d8f363772b14ce5a56f` against the transcript's published new_nonce/auth_key (AuthKeyFactoryOfflineTest.php:410-422); impl matches the official aux-hash recipe (:115-116). ⚠️ constant provenance (transcript page) trusted, not recomputable from diff alone.
- **Deviation 3 (SHA1 tmp AES keys + hash-prefixed decode) — recipe verified in code (:228-231, :293-303) but see Important #2.**
- **Deviation 4 (socket-pair test)** — sanctioned, genuinely deadlock-free, and stronger than the brief's test (verifies the framed request round-trips). ✓
- No extra/missing files; `declare(strict_types=1)` in all 5; all cross-task symbols (`packString`, `factorize`, `AesIge::encrypt/decrypt`, `FrameCodec::*`, `StreamSocket::createConnection`) exist in the tree.

### Strengths
- The implementer correctly rejected four genuinely wrong brief recipes (DER fingerprint, full-key SHA1 hash1, SHA256 AES keys, missing SHA1 prefixes) and each rejection is backed by a pinned official vector, not opinion — the fingerprint arithmetic (0x85→0x05 masking, wire-value echo with `pack('P')` sign-bit-tolerant compare at :179-188) shows real understanding of the 63/64-bit fingerprint pitfall.
- `generate()` details beyond the brief: g_a range check per docs "IMPORTANT" (:248-250), SHA1-prefix *verification* not just skipping (:300), full-random 192-byte padding with `>192` guard, typed `RSA\PublicKey` guard.
- Honest self-review: the report proactively flags the envelope gap and RSA-PKCS1 as Task 11 risks instead of hiding them; internal evidence cross-checks (constructor `ba0d89b5` = LE of `#b5890dba`; p×q ≈ published pq; server_time plausibly recent) all hold.

### Issues

#### Critical (Must Fix)
None.

#### Important (Should Fix)
1. **No plain-message envelope — committed code cannot interoperate (plan-mandated, self-flagged).** `PlainConnection::request()` (PlainConnection.php:52-56) sends bare TL bodies; every real DC requires `auth_key_id(8)=0 || message_id(8) || message_length(4) || body` even for unencrypted messages. As committed, `generate()`'s three requests (AuthKeyFactory.php:164, 218, 267) would be dropped by a real server (first 8 bytes misread as nonzero auth_key_id) and the client blocks until timeout. **Judgment: defer to Task 11 is acceptable only as the first, offline step** — the transcript publishes exact request bytes including the envelope, so the fix is byte-exact testable offline *before* any live attempt; discovering it live would burn the expensive oracle on a known defect. Must not survive past Task 11's first commit.
2. **Load-bearing transcript evidence is uncommitted (this is the "Needs fixes" item).** No committed test decrypts the transcript's `encrypted_answer`, decodes hash-prefixed `server_DH_inner_data`, or exercises `generate()` happy-path — the AES tmp-key recipe (:228-231) and `decodeHashPrefixed` (:293-303) are verified only by a report-described, non-committed dry-run. These vectors are public constants and fully deterministic; committing them (~30 lines) is what converts "trust the report" into "trust the suite". This review was explicitly asked to verify such a test exists — it does not.
3. **RSA PKCS#1 v1.5 without `data_with_hash` (plan-mandated).** Current docs specify RSA_PAD for `encrypted_data`; official clients send it (:193-209 sends raw PKCS1, 1.0-style). Correctly flagged as first suspect; switching to RSA-PAD (incl. byte-reversal + SHA1-suffix construction) must be resolved before the live run since it cannot be transcript-verified (server private key unknowable) — live is the legitimate oracle for it.

#### Minor (Nice to Have)
4. `server_DH_params_ok` and `dh_gen_ok` responses: `nonce`/`server_nonce` echoes unchecked (resPQ's is checked, :167). AuthKeyFactory.php:221, :270.
5. `dh_prime` not validated against the known 2048-bit safe prime (standard client hardening). AuthKeyFactory.php:245.
6. `fingerprintOf()` int cast breaks on 32-bit PHP and drops the sign bit (documented; compare path is byte-wise anyway). AuthKeyFactory.php:151-156.
7. `testCloseIsIdempotent`: `expectOutputString('')` placed *after* the closes it purports to guard — asserts nothing. tests/Wire/PlainConnectionTest.php:71.

### Assessment
**Task quality:** Needs fixes
**Reasoning:** Spec compliance is exact (all sanctioned corrections applied, deviations transcript-pinned and internally consistent), and the envelope gap is a defensible, tracked, plan-mandated defer — but the decryption-recipe evidence existing only in an uncommitted dry-run leaves the suite's core crypto claim unverified, and committing those deterministic transcript vectors is cheap and load-bearing for Task 11. Fix Important #2 (and decide #1/#3 as Task 11 entry conditions) and this is fully approvable.
