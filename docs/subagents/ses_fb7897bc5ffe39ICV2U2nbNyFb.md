# Subagent report `ses_fb7897bc5ffe39ICV2U2nbNyFb`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: vs MadelineProto (@general subagent)
- started: 2026-08-28T13:02:01Z
- messages: 13
- tokens in/out/reasoning: 24491/3640/0

---

## Wire audit: teleproto vs MadelineProto

**1. Handshake — AGREES (core), 3 gaps**
- `p_q_inner_data_dc` with `dc`, RSA-PAD recipe, tmp AES key/IV, hash1, g_a range, salt: match Madeline (teleproto AuthKeyFactory.php:124-278 vs AuthKeyHandler.php:158-237). Fingerprint mod-2^63-sign-bit handling is teleproto-only but sound.
- DIFFERS: teleproto treats `dh_gen_retry`/`dh_gen_fail` as fatal (AuthKeyFactory.php:184); Madeline loops on `dh_gen_retry` with `retry_id` and outer reconnect retries (AuthKeyHandler.php:285-413). Rare in practice; Madeline right per docs.
- DIFFERS (minor): no `dh_prime`/`g` primality check (Madeline `Crypt::checkPG` AuthKeyHandler.php:283) — defense-in-depth only, server is trusted-ish.
- Retry: RSA-PAD 16 tries vs Madeline's 10 — fine.

**2. Framing/envelope — AGREES**
- msg_key slice `auth_key[88+x..120+x]`, x=0 out / 8 in: PacketCodec.php:82-125 = ReadLoop.php:199/WriteLoop.php:406. KDF & ≥12-byte padding match.
- msg_id mod 4 + monotonic: EncryptedConnection.php:270-277 ≡ MsgIdHandler.php:74,117. Odd increasing seq_no for content: EncryptedConnection.php:284 ≡ SeqNoHandler.php:36.
- Abridged init `0xef` + len/4 framing: FrameCodec.php:34-63 = AbridgedStream. bad_server_salt resend, naked msg_container hand-parse, transport -404: EncryptedConnection.php:133,211 — correct. No outgoing containers/pipelining (single in-flight) — wire-legal.

**3. Login flows — AGREES structurally**
- QR: export→poll loginTokenSuccess/MigrateTo→importLoginToken on new DC (TeleprotoAuthService.php:207-264) matches Madeline's documented flow.
- SRP checkPassword via account.getPassword + inputCheckPasswordSRP:AuthService.php:113-128 ✓ (matches PasswordCalculator pattern).
- DIFFERS: `sendPhoneCode` doesn't catch PHONE_MIGRATE_X — throws to caller (AuthService.php:60; resolver RpcExceptionResolver.php:85). Madeline auto-migrates. Documented but caller must loop; the service is the login facade, so half a gap.

**4. Missing in teleproto (Madeline has)**
- **BLOCKS long-lived production use:** no ping/keepalive (`ping_delay_disconnect`, PingLoop.php:85) — connection dies ~60s idle; no reconnect/backoff; salt never persisted/refreshed via get_future_salts (salt=0 + bad_server_salt resend each connect works but is fragile).
- **Nice-to-have:** updates.getDifference exists (UpdatePollerService.php:115) ✓; no outgoing gzip (Madeline doesn't gzip outgoing either — non-issue); no dh_gen_retry loop; no DH param checks; no obfuscated transport.

**Verdict:** Wire-critical crypto/framing (handshake bytes, msg_key, msg_id/seq_no, containers, salt) is **correct and production-grade**. For CLI/short jobs teleproto is usable now; for persistent connections it **blocks production** until ping/keepalive + reconnect + salt persistence are added.
