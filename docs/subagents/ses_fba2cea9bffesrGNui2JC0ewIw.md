# Subagent report `ses_fba2cea9bffesrGNui2JC0ewIw`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review Task 8 (spec+quality) (@general subagent)
- started: 2026-08-28T00:44:16Z
- messages: 7
- tokens in/out/reasoning: 19512/8700/0

---

**Verdict: Approved** — spec-compliant against the sanctioned corrections, constraint-clean, with real-crypto tests that genuinely pin the risky behaviors.

### Spec Compliance

**`src/MTProto/Connection/EncryptedConnection.php` (create)** — compliant.
- `declare(strict_types=1)` present (line 2); namespace clean.
- `connect(SessionData, string, int=443, float=10.0): static` via `StreamSocket::createConnection` + `FrameCodec::writeInit` (lines 49–54).
- `call(string, array): array` (line 97): first-call-only invokeWithLayer wrap (correction #3 — manual `id || layer || initConnection` at `buildFirstQueryBody`, lines 64–70, since `X:Type` bypasses encodeObject); `inited` latch set before send so the bad_server_salt retry reuses the same wrapped body (line 116) — correct, re-wrapping would be a protocol error.
- Correction #1: `unwrapResultIfGzipped(array)` operates on the decoded `['_' => 'gzip_packed', 'packed_data' => ...]`, `gzdecode` + `TLDecoder::decodeObject` re-decode (lines 79–90).
- Correction #4: `nextMessageId()` = `((int)((microtime+delta)*2**32) & ~3) | 1` with `+4` collision bump (lines 184–191) — strictly increasing *and* ≡1 mod 4 by construction (stronger than the brief's bare `| 1`); injected via the new PacketCodec param (line 126). Verified empirically strict across two encrypts in the same test (test lines 132–136).
- Correction #5: `apiId` via constructor, no `env()`, no `apiIdFromSession()` hack (line 47; brief's Step-3 cleanup applied).
- Correction #6: `seq_no` 0 with scope comment (line 125); single in-flight.
- Correction #7: rpc_error → `TelegramException(error_message, error_code)` (lines 145–150).
- Correction #8: transient skip peeks raw constructor ids (lines 169–171); loop `0..=MAX(3)` → skips exactly 3 consecutive, throws on a 4th (lines 164–177). **Peek-by-id is sound**: I independently computed `crc32('msgs_ack msg_ids:Vector long = MsgsAck') = 62d6b459` and `crc32('new_session_created ... = NewSession') = 9ec20908` — both match the official ids; and since the constructors are absent from TLRegistry, `TLDecoder` would throw before any name check, so id-peeking is the only detection possible without touching the registry (which the file constraint forbids).
- `close(): void` idempotent (lines 198–203); `lastSessionData(): SessionData` (lines 193–196) — returns session unchanged, which is compliant with the brief's "if any": `SessionData` has no salt field, and adding one is outside the sanctioned file list. Deferral to Task 9 is the correct move under constraints.

**`tests/Wire/EncryptedConnectionTest.php` (create)** — compliant, 12 tests, no network (unix socketpair only).
- The round-trip test (lines 81–109) is **real, not mocked**: `stream_socket_pair` + real `PacketCodec::encryptPacket` both directions + real `FrameCodec` framing/wrapping; the fake server pre-seeds an encrypted `toServer: false` response (lines 291–301), and the client's actual transmitted request is decrypted back (lines 306–313) and inspected.
- Golden byte-exact: `pack('V', 0xda9b0d0d)` at offset 0, layer 227 at offset 4 (lines 40–41), asserted both on the static body *and* on the decrypted live-path request (lines 97–99).
- bad_server_salt genuinely re-sends: first request salt 0, retry salt `0xCAFEBABE`, ids strictly increasing and ≡1 mod 4 (lines 132–136).
- Transient behaviors pinned on both boundary sides: 2 transients skipped (lines 186–205), 4 → RuntimeException containing "transient" (lines 207–228).

**`src/MTProto/Crypto/PacketCodec.php` (modify)** — exactly the sanctioned change: trailing optional `?int $messageId = null` (line 46) + `$messageId ?? generateMessageId(...)` coalesce (line 58) + doc line. Behavior identical when null; no pre-existing code touched.

**No extra files, no missing behavior.** ⚠️ Suite green (84/84) taken on controller's rerun, not re-verified here. The LSP phantom-namespace diagnostics fired again during this review; files on disk grepped clean this session (0 hits, namespaces correct) — stale index, not corruption.

### Strengths
- Real-crypto offline harness: the socketpair pattern with pre-seeded encrypted responses avoids single-threaded deadlock while exercising the full encrypt→frame→decrypt→handle path with zero mocks.
- Golden assertions applied twice (static body and live decrypted request) — catches framing regressions, not just builder regressions.
- `nextMessageId()` is mathematically airtight (`& ~3 | 1` + `+4` bump) — better than the plan's literal spec.
- Full structural decode of the wrapper (test lines 44–52) pins nested initConnection fields including `flags === 0`, closing the loop on the omitted-flags deviation.
- Honest report: every deviation maps to a sanctioned correction, and concerns (salt persistence, session_id validation, registry gap) are self-flagged accurately.

### Issues
#### Critical (Must Fix)
None.

#### Important (Should Fix)
None.

#### Minor (Nice to Have)
1. **gzdecode-failure branch untested** — `EncryptedConnection.php:84-86` throws on inflation failure but no test feeds corrupt `packed_data` through it; relatedly, a missing `packed_data` key would TypeError under strict types (decoder-guaranteed today, but the guard is asymmetric with the `_` check).
2. **Transient-id circularity** — test constants (test lines 20–21) duplicate the impl literals, so the tests can't catch a wrong id; I verified both CRC32s independently here, but future registry registration should dedupe (impl already flags this).
3. **No socket cleanup on exception paths** — `call()`/`receiveDecodedResponse()` throw without closing (lines 137–150, 177); no `__destruct`. Caller discipline only; tests do close in catch blocks.
4. **Response envelope unvalidated** — `session_id`/`server_salt`/`message_id` of responses never checked (`receiveDecodedResponse`, lines 162–178); acceptable for the offline/test stage, harden for live traffic (self-flagged in report concern #3).

### Assessment
**Task quality:** Approved
**Reasoning:** All eight sanctioned corrections implemented faithfully within the three-file constraint; the riskiest claims (real-crypto round-trip, golden bytes, salt retry re-send, monotonic msg_id, sound transient ids) were each verified directly against the diff or by independent computation, and the remaining findings are minor hardening notes already routed to later tasks.
