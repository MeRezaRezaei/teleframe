# Subagent report `ses_fb7861557ffejdo77SndtwnSX3`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Fix: spec validation (@general subagent)
- started: 2026-08-28T13:05:44Z
- messages: 49
- tokens in/out/reasoning: 76875/56666/0

---

Done. All 4 audit findings fixed via TDD (25 new tests, RED→GREEN), touching only the 5 allowed files:

1. **dh_prime/g**: `AuthKeyFactory::KNOWN_DH_PRIME_HEX` — extracted and verified from the official transcript (canonical TDLib/Madeline constant); `assertKnownDhParams()` wired before `g_a` check. Transcript byte-vector tests green.
2. **Nonce echoes**: `assertNonceEcho()` (hash_equals) wired into `server_DH_params_ok` (pre-decrypt), `server_DH_inner_data`, and `dh_gen_ok`; plus existing `new_nonce_hash1` check.
3. **decryptPacket**: BC-safe `?int $expectedSessionId = null`, msg_id positive & `< now+300s`, `data_len > 0 && <= strlen−32` — all `RuntimeException` with precise messages.
4. **PasswordCalculator**: `assertSrpScalarsValid()` rejects `B >= p`, `B % p == 0`, `u == 0` (retry guidance in message).

Test highlight: full offline handshake simulation (`FakeHandshakeServer`) — real RSA-PAD unwrap, tmp-AES, DH agreement with a locally generated keypair; happy path proves both sides derive the identical auth key, tamper switches drive every negative path.

Gates: **201/201 green** (155 baseline + 25 mine + 21 parallel), **phpstan [OK]**, zero `preg_`, strict_types. Not committed.

Deferred: wiring `expectedSessionId` into `EncryptedConnection` (owned by task 1; param is BC-null so hardening is usable now). Report: `.superpowers/audit-fixes/task-3-report.md` (also notes a benign big/little-endian quirk in `fingerprintOf()`).
