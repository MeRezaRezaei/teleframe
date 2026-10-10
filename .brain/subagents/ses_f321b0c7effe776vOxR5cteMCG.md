# Subagent report `ses_f321b0c7effe776vOxR5cteMCG`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: R2 inspector: MTProto security (@general subagent)
- started: 2026-09-23T10:52:08Z
- messages: 15
- tokens in/out/reasoning: 73280/12708/33

---

Wrote `.ledger/round2/02-mtproto-security.md`.

Counts: **0 CRITICAL · 0 HIGH · 2 MEDIUM · 6 LOW · 1 INFO**

- MEDIUM: ServerDhHandshake uses a **fixed 21-bit pq** (101·65537) — factor proof is a sham, spec violation on every handshake.
- MEDIUM: `Obfuscated2Codec::parseHeader` documents first-byte/`0xef`/zero-window checks but **enforces none** of them.
- LOW: server_nonce length never validated client-side; PacketCodec lacks message_id monotonicity (replay staleness); HTTP CONNECT proxy head read is unbounded; SRP missing S==0 abort; exponent bounds not spec-conformant (recommended `2^2048..2^(2048+63)`).

Cleans: hash_equals everywhere (no `==` on digests), no IV reuse in AES-IGE, TLS verified-on tunneled stream only, proxy creds never logged, 12–1024B random padding, key material never in logs/exceptions (NullLogger default).
