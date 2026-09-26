# Subagent report `ses_fba8565a4ffe8xL5qRqmEsu4ey`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review Tasks 1+2 (spec+quality) (@general subagent)
- started: 2026-08-27T23:07:37Z
- messages: 6
- tokens in/out/reasoning: 12423/14374/0

---

### Spec Compliance
- ✅ Spec compliant. All 8 hunks present, one per brief-listed file: `src/MTProto/Transport/StreamSocket.php`, `src/MTProto/Transport/FrameCodec.php`, `tests/Wire/StreamSocketTest.php`, `tests/Wire/FrameCodecTest.php`.
- Task 1 interfaces: `createConnection` signature unchanged (StreamSocket.php:25-30, `$proxy` retained unused at :28); `write` (StreamSocket.php:62-73), `read` (:75-82), `readExact` (:84-91) — verbatim per brief.
- Task 1 proxy cleanup: inert `http`-context block deleted exactly as specified (diff −94..−99, review file lines 94-99); `@todo proxy tunneling is not implemented yet; connection is direct` added verbatim (StreamSocket.php:23).
- Task 2 interfaces: `writeInit` single `0xef` (FrameCodec.php:17-20), `wrapPayload` 4-byte LE via `pack('V')` (:22-25), `sendMessage` (:27-30), `receiveMessage` rejects `$len < 1 || $len > 2MB` (:32-39, `MAX_FRAME` at :15) — verbatim per brief.
- Constraint: `declare(strict_types=1)` present in FrameCodec.php:3, StreamSocketTest.php:3, FrameCodecTest.php:3 (diff), and StreamSocket.php:3 (verified outside diff — hunk starts at line 13, so the declare was not visible; one focused read confirmed it).
- Constraint: no network beyond loopback — both tests bind `tcp://127.0.0.1:0` only (StreamSocketTest.php:15, FrameCodecTest.php:23).
- Deviation judged: **16→17 fread fix is correct.** `strlen("hello-frame-bytes")` = 17; the brief's server echoed only 16 bytes while asserting `readExact($client, 17)`, so the 17th byte never returns, the client blocks to its 5s timeout, and `read()` throws — the brief's test can never pass as written. Changing the server-side read to 17 (StreamSocketTest.php:25) is the unique minimal fix preserving the assertion's intent; alternatives (shrink payload or assert 16) change what is tested. Empirical verification in the report is consistent with this reading.
- Commit messages match the briefs' Step 5 verbatim (`80751a0`, `ace807c`).
- ⚠️ Cannot verify from diff: "existing 36 tests stay green" and the RED-state TDD claims are runtime assertions. Mitigating structural check I ran: grep of `tests/` shows no pre-existing test references `proxy` or `createConnection` (only the two new tests do), so the proxy-block removal cannot break an existing proxy assertion; `phpunit.xml.dist:9` sweeps all of `tests`, making the report's 36+4=40 claim consistent.

### Strengths
- Real-behavior tests throughout: genuine loopback TCP sockets via `stream_socket_server`/`stream_socket_accept`, no mocks (StreamSocketTest.php:15-18, FrameCodecTest.php:23-26); EOF test uses a real closed socket pair (StreamSocketTest.php:39-41).
- Full-write loop in `write` handles partial writes correctly, throws with the failing offset (StreamSocket.php:66-68); `readExact` accumulation loop is correct (:84-91).
- Round-trip test exercises the whole path — init byte, framed send, server-side decode, framed echo, `receiveMessage` (FrameCodecTest.php:20-37) — and the server side itself uses `readExact`, cross-checking Task 1's primitive from the consumer side.
- Exact-scope discipline: 4 files, no extras, no scope creep; all socket resources closed in tests; implementer caught and correctly diagnosed a genuine brief defect instead of silently weakening the assertion.

### Issues
#### Critical (Must Fix)
- None.

#### Important (Should Fix)
- None.

#### Minor (Nice to Have)
- Invalid-frame-length rejection is untested: `receiveMessage`'s guard (FrameCodec.php:35-37) has no test sending `len = 0` or `> 2MB`, though the review rubric names it an expected edge case. Coverage level is exactly what the brief prescribed (two tests per file), so this is a plan-bound coverage gap, not an implementer error.
- Echo test theoretical flakiness: `fread($accepted, 17)` (StreamSocketTest.php:25) returns on first available bytes, so under adverse scheduling the echo could be short and the client would hang 5s then fail. The robust shape is the server-side `readExact` the Task 2 test itself uses (FrameCodecTest.php:33-34). Shape inherited from the brief's snippet.
- `read` conflates read-timeout with EOF — both surface as `'StreamSocket: EOF while reading'` (StreamSocket.php:79-81). Brief-verbatim design; implementer already flagged it for the handshake task. Keep on the radar.
- Asymmetric frame bound: `wrapPayload` doesn't validate payload ≤ `MAX_FRAME` (FrameCodec.php:22-25) while the receiver enforces it — a sender can build a frame its own receiver rejects. Brief specifies receive-side rejection only.
- Style nit: `\RuntimeException` fully-qualified in StreamSocket.php:68,80 despite `use RuntimeException;` at :7 — brief-verbatim inconsistency.

### Assessment
**Task quality:** Approved
**Reasoning:** Verbatim implementation of both briefs with exactly one deviation, a correctly-diagnosed off-by-one brief defect fixed minimally and documented; all binding constraints verified (one via a named focused check for the out-of-hunk `strict_types`). Remaining issues are plan-inherited minors.
