# Subagent report `ses_fb7752dfeffefF02KX2w3hWVYs`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review audit-fix wave (@general subagent)
- started: 2026-08-28T13:24:12Z
- messages: 27
- tokens in/out/reasoning: 74057/18905/0

---

All verification complete. Here is the review.

---

## Task Verdicts

### Task 1 — Ping keepalive + reconnect + salt persistence: **Approved**
Implements the finding faithfully: `ping_delay_disconnect` (golden id `0xf3427b8c` asserted on the wire), idle>45s ping-before-RPC with wire-order proof (KeepaliveTest.php:98), fresh connections never pinged (`idleSeconds()===0.0`), eviction→redial proven by dial-count (KeepaliveTest.php:135-186), salt seeded/persisted through bad_server_salt + bare and containered new_session_created, 5-field export / 4-field legacy import.

**(a) Lazy TL registration** — works and is correct (explicit official ids, idempotent, no collision with SCHEMA/UserScopeSchema — checked), but it is a mild smell: the class's own comment for transients says "ids exist in exactly one place," yet `pong`/`ping_delay_disconnect` now live in `EncryptedConnection::PING_SCHEMA` while `msgs_ack`/`new_session_created` live in `TLRegistry::SCHEMA` — a split catalog. Also `registerPingSchema()` re-parses both lines on every ping. Acceptable as a parallel-wave artifact; needs the follow-up below, not a rework.

**(b) Bare-pong guard (EncryptedConnection.php:206)** — tight enough. It's two-keyed: constructor `pong` **AND** in-flight constructor `ping_delay_disconnect`. No other bare service message is swallowed (all still hit the `unexpected response` throw); a stray pong during a non-ping RPC still throws (correct for a single-in-flight client). Pong-inside-msg_container also reaches the guard via `parseNakedContainer`. Gap: the pong's `ping_id` echo is never validated.

**(c) Salt write-back** — no race in this codebase: single-threaded blocking I/O, one shared `SessionData` reference; `Client::setSession()` closes the old conn before swapping (no stale-writer window); wrong-salt self-heals via bad_server_salt resend. Ownership documented at EncryptedConnection.php:346-356. Residual: persistence to storage only materializes when the app layer re-exports, and LoginCommand.php:176 exports only at login.

**(f) BC** — 4-field import → salt 0 (tested); new 5-field export is still parseable by the *old* importer (it reads parts[0..3] only) — forward compatible. Constructor param appended after `userId`, no positional breakage.

Issues:
- **M** EncryptedConnection.php:124-127,206 — pong accepted without checking `ping_id` echo; `ping()` discards the generated id. Thread it through and `hash_equals` it.
- **M** EncryptedConnection.php:37-40,68-73 — move PING_SCHEMA lines into `TLRegistry::SCHEMA` now that file ownership merged; keep a boot-flag instead of re-parsing per ping.
- **M** SessionData salt is only persisted if callers re-export; long-lived pollers should re-export periodically — worth a doc note (LoginCommand.php:176 is login-only).

### Task 2 — FloodWait-aware polling: **Approved**
**(e)** Clamps verified in source and tests: floor 2 (covers 0/1), cap 3600 (covers exact-3600 and 86400), 429 path same clamp both directions, no-retry-after→2, non-429-with-text→2, generic→2 (UpdatePollerService.php:77-91). Deprecated alias covered by inheritance (Exceptions/FloodWaitException extends Rpc\FloodWaitException — verified). sscanf semantics (suppressed conversions in return value; `is_int($seconds)` on the by-ref out) are correct. Both loops wired (UpdatePollerService.php:152,206), RED-verified wiring with gap measurement.

Issues:
- **I** UpdatePollerService.php:152,206 — a single uninterruptible `sleep(3600)` contradicts the cap's own rationale ("keeps the loop responsive to `stop()`"): worst-case stop latency is 1h regardless of the underlying FLOOD_WAIT. Chunk long waits into short slices checking `$this->running` (keeps all current tests green). Spec-compliant as-is, so not blocking, but cheap and operationally real for prod restarts.
- **M** UpdatePollerService.php:83-88 — 429 detection is message-shape-based on top of code 429; fine today, but if BotClient ever standardizes a `retry_after` field, prefer it over string parsing.

### Task 3 — Spec validation hardening: **Approved**
**(d) Prime verified independently**: I decrypted the official core.telegram.org transcript's `server_DH_params_ok` with the repo's own AES-IGE + tmp-AES keys — the embedded `dh_prime` is **byte-for-byte identical** to `KNOWN_DH_PRIME_HEX`; additionally 2048 bits, and both p and (p−1)/2 pass GMP probable-primality (safe prime). MadelineProto's local Crypt.php does runtime primality checks with no hardcoded constant, so the transcript is the authoritative cross-check. Nonce echoes wired at all three checkpoints with `hash_equals` (AuthKeyFactory.php:196,209,242), inner echo checked *after* tmp-AES decrypt = crypto-authenticated. FakeHandshakeServer does a genuine RSA-PAD unwrap and real DH agreement with both-sides-same-key assertion — the strongest possible offline coverage. SRP checks match TDLib behavior; the u==0 unreachability note is honest. PacketCodec msg_id/dataLen checks active unconditionally; `expectedSessionId` param is BC-safe (trailing optional-nullable, sole call site source-compatible — verified single caller).

Issues:
- **I** (integration, see below) — `expectedSessionId` dormant at the live call site.
- **M** tests/Wire/AuthKeyFactoryOfflineTest.php:117 — transcript assertion checks only a 24-hex prefix; upgrade to `assertSame(KNOWN_DH_PRIME_HEX, bin2hex($innerDh['dh_prime']))` to pin the constant to the transcript permanently (I verified it passes today).
- **M** PacketCodec.php:148-158 — msg_id has an upper bound only (no staleness lower bound); harmless once session-id wiring lands, note only.

## Integration Issues
- **I** EncryptedConnection.php:260 — wire `expectedSessionId: $this->sessionId` into `decryptPacket`. Task 3's deferral was correct under parallel file ownership, but post-merge this is a one-liner that activates the last dormant piece of the audit spec (cross-session replay defense). Do it before or immediately after merging this branch.
- **M** Cross-task consistency: constructor catalog now split across TLRegistry and EncryptedConnection (task-1 artifact); msgs_ack/new_session_created vs pong/ping should be co-located.
- **M** Task-1 salt persistence + task-2 long-lived pollers interact: a poller running for hours carries the salt only in memory; recommend periodic re-export guidance.
- Otherwise clean: no semantic conflicts between tasks; single squashed commit d0c9963 with exactly the 11 expected files, clean tree; test-count progression (155→167→201/2373) consistent across reports; phpstan + live e2e corroborated by controller.

## Assessment: **Approved**
All three tasks implement their findings correctly with strong test evidence; the verified constant, tight pong guard, and sound single-threaded salt ownership clear the specific concerns. File the expectedSessionId wiring (I) and the chunked backoff sleep (I) as immediate follow-ups on this branch's successor.
