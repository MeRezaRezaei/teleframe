# Subagent report `ses_fb7898e1bffekTIegkqpdT1eAA`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: crypto vs official (@general subagent)
- started: 2026-08-28T13:01:57Z
- messages: 3
- tokens in/out/reasoning: 11061/4283/0

---

Audit complete (no web fetch needed; spec recalled + code comments cite core.telegram.org). File:line refs below.

1. **AuthKeyFactory** — MATCHES: tmp AES key/IV (206-219), new_nonce_hash1 = SHA1(nn‖01‖aux)[last16] (43-47), salt (33-36), g_a range (162), RSA-PAD: pad→192, reverse, +SHA256(temp_key‖data), IGE zero-IV, key=SHA256(aes)⊕temp_key, raw RSA retry <n (252-278) — all per protocols#rsa-pad.
   DEVIATES (omissions): no dh_prime safe-prime/g∈{2..7} validation (spec step "Client is expected to check") — AuthKeyFactory.php:158-160, sev **medium**; nonce/server_nonce echo of server_DH_params_ok & dh_gen_ok unchecked (141-143, 184) — spec requires validation, sev **medium**.
2. **PacketCodec** — MATCHES: msg_key = middle 16B SHA256(key[88+x:120+x]‖data) (83,125); KDF sha256_a/b slicing (152-161); x=0/8 (82,116); auth_key_id (18-21); padding ≥12 (74-79).
   DEVIATES: decrypt never checks session_id, msg_id parity/monotonicity, or dataLen bounds (substr truncates silently) (130-136) — spec-mandated recipient checks omitted, sev medium. generateMessageId always ≡0 mod 4 while content messages need ≡1 mod 4 (33, caller must pass $messageId) — low.
3. **AesIge** — MATCHES: textbook IGE c_i=E(p_i⊕c_{i-1})⊕p_{i-1} both directions (36-47, 70-81).
4. **PqFactorizer + RsaPad** — MATCHES: Floyd-cycle Pollard rho, returns [p,q] sorted (22-44); RSA-PAD as above.
5. **FrameCodec** — MATCHES: abridged 0xef init, len/4 byte, 0x7f+3B-LE escape (34-63). Doc bug only: intermediate init is 0xeeeeeee, not 0xef (line 18); wrapPayload intermediate path never sends init — low.
6. **PasswordCalculator** — MATCHES api/srp exactly: x (37-40), k=SHA256(p‖g) (43), u, S=(B−k·g^x)^(a+ux), K, M1 (69-79). OMITTED: B mod p ≠ 0 / u ≠ 0 validation (TDLib checks) — low/medium.

**Verdict:** no wire-correctness risk — all crypto recipes match the official spec (and the sample transcript). Residual risk is validation omission (dh_prime, nonce echoes, incoming packet sanity), exploitable only by a malicious/compromised server, not interoperability failures.
