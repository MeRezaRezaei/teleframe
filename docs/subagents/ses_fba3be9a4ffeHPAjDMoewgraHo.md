# Subagent report `ses_fba3be9a4ffeHPAjDMoewgraHo`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Re-review T6+7 fix round 1 (@general subagent)
- started: 2026-08-28T00:27:53Z
- messages: 7
- tokens in/out/reasoning: 19020/9484/0

---

### Finding Verdicts

- **Important 1: No plain-message envelope** — ADDRESSED. `buildPlainEnvelope()` (src/MTProto/Connection/PlainConnection.php:42) emits `pack('P',0) . pack('P',$msgId) . pack('V',len) . $payload` and rejects non-positive msg ids; `request()` genuinely routes through it — sends `buildPlainEnvelope($payload, PacketCodec::generateMessageId())` and unwraps via `parsePlainEnvelope()` (PlainConnection.php:83-85), verified end-to-end by the rewritten socket-pair test. Parser (PlainConnection.php:56-76) checks ≥20-byte header, 8-zero auth_key_id, positive msg_id, `1 <= length <= 2 MiB`, and body==declared — with committed rejection tests for non-zero key id, truncated body, and 3 MiB oversize. Byte-exact transcript test (`testBuildPlainEnvelopeMatchesOfficialTranscriptRequest`) injects the sample's msg_id `0x6A4670610004F478` via unpack and asserts the full 40-byte hex including `f18e7ebe` (req_pq_multi#be7e8ef1), length `14000000`, and the transcript nonce — wire format, LE packing, and byte order all check out.

- **Important 2: Transcript evidence uncommitted** — ADDRESSED. `testTmpAesKeysAndAnswerDecryptMatchOfficialTranscript` (tests/Wire/AuthKeyFactoryOfflineTest.php:265) derives key/iv from the published nonces, pins the exact published hex digests, then decrypts the 592-byte `encrypted_answer` with the repo's `AesIge` and asserts the decoded `server_DH_inner_data` fields (g=3, 256-byte dh_prime/g_a with pinned prefixes, server_time=1783001185). `decodeHashPrefixed` is public, now throws on SHA1 mismatch (src/MTProto/Crypto/AuthKeyFactory.php:237-247), and `testDecodeHashPrefixedRejectsCorruptedHash` proves accept-valid/reject-corrupted. Recipes extracted into `tmpAesKey`/`tmpAesIv` (AuthKeyFactory.php:216, 225) used by `generate()` — no test-only duplication. Focused run confirms: 13 tests, 36 assertions, matching the report's claim exactly.

- **Minor 3 (folded): `testCloseIsIdempotent` asserted nothing** — ADDRESSED. Now asserts `is_resource($conn->socket) === false` after the first close, registers `expectOutputString('')` *before* the second close (warnings leak into output and fail), and counts the non-throwing second close (tests/Wire/PlainConnectionTest.php:119-130 of the diff).

### New Breakage in the Fix Diff

None. Checked specifically: msg_id parity correct (PacketCodec.php:33 masks `& 0xFFFFFFFC` → client ids ≡ 0 mod 4; the transcript's injected id 0x6A4670610004F478 ≡ 0 mod 4 too); time-based ids monotonic under normal progression; `pack('P', ...)` safe for the value range (< 2^63); parser bounds robust (short frame, wrong key id, absurd length all throw before any allocation from declared length); test-count math checks out (67 + 5 new = 72; assertions 284 + 19 = 303).

### Out-of-Scope Observations

- Response msg_id parity (server replies should be ≡ 1 mod 4) is not validated — the finding only required auth_key_id/length checks; worth folding into Task 11 hardening.
- `PacketCodec::generateMessageId()` is monotonic only to microtime resolution — two handshake requests within the same microsecond would reuse an id. Pre-existing code (Task 5), not introduced here.
- No dedicated test for the <20-byte header rejection branch (the truncation test uses a 21-byte frame); the branch exists and is trivial.

### Verdict

**Fix round:** All findings addressed, no new Critical/Important breakage.
