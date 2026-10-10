# Subagent report `ses_f41e31e99ffeuI5JHZ8V2JRDaX`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f42066417ffeCCWIS4k5rvS4Vt`
- title: Research MTProxy relay feasibility (@general subagent)
- started: 2026-09-20T09:19:18Z
- messages: 21
- tokens in/out/reasoning: 56632/14228/0

---

READ-ONLY research complete. Summary:

## (a) Transports in our codebase
- `src/Core/MTProto/Transport/FrameCodec.php` — **abridged only** (`writeInit`/`sendAbridgedMessage`/`receiveAbridgedMessage`/`wrapAbridgedPayload`) plus a compat 4-byte-LE path (`wrapPayload`/`sendMessage`/`receiveMessage` = intermediate-style). **No full, no padded-intermediate, no obfuscation.**
- `src/Core/MTProto/Transport/StreamSocket.php` — client dial only (`stream_socket_client`); **no server `listen`/`accept` primitive exists.**
- Vendored GramJS (`tgweb/src/lib/gramjs/network/connection/`) — only `Connection`, `ConnectionTCPAbridged`, `ConnectionTCPObfuscated` (TCPObfuscated.ts: obfuscated2 **abridged, no secret → NOT MTProxy**), `HttpConnection`. `TelegramClient.ts:127` defaults to `ConnectionTCPObfuscated`. **`TCPMTProxy`/`MTProxyIO` absent in this fork** (upstream gramjs has them); no interactive/intermediate here either.

## (b) MTProxy server requirements
Client sends 64-byte header: bytes 56–60 = transport tag (`efefefef`=abridged, `eeeeeeee`=intermediate, `dddddddd`=padded-intermediate), bytes 60–62 = **DC id** (signed LE; tests +10000, media negative). Keys = SHA256(header[8:40]‖secret) / SHA256(reversed[8:40]‖secret), IVs = header[40:56]/reversed[40:56]; 17-byte secrets drop first byte (transport selector, usually `dd`). AES-**CTR** stream both directions. Proxy validates forbidden prefixes/`0xef`/zero int, reads tag+dcId, decrypts traffic. Note: for *our* unmodified tgweb client there's **no secret** → keys are raw header parts (TCPObfuscated.ts:59-66) — so a plain obfuscated2 accept works day one.

## (c) Options + recommendation
- **(a) external mtg**: ~0.5–1d, but a Go binary outside the package; transports unchanged; **no payload visibility**. Weakest fit.
- **(b) PHP obfuscated2 relay (mtg model)**: ~3–4d — `stream_socket_server`, header parse/validate, CTR wrapper (openssl `aes-256-ctr`, ext present), then `FrameCodec::receiveAbridgedMessage` on the decrypted stream and reframe upstream. Reuse is high; gives DC routing + session observability, **not content**.
- **(c2) full DH MITM**: answer `req_pq`/`req_DH_params` as the DC — **GramJS rejects unknown fingerprints** (`Authenticator.ts:74-85`, `SecurityError('could not find a valid key')`), so stock-client MITM is **impossible**; we'd patch tgweb's `SERVER_KEYS`. Crypto is the largest (RSA keygen + RSA-PAD private decrypt, server-DH `g_a`, per-leg msg_id/seq/salt translation) → ~5–10d, high risk.
- **Recommendation**: combine **(b)** for wire interception + a **patched-GramJS WS/HTTP transport into the package bridging to our `EncryptedConnection`/managed sessions (add 1–2d)** — the true “install in this package, connect to our system” path, full observe/modify/filter with multi-account routing, minimal crypto risk.

## (d) Crypto reuse vs build
**Reuse:** `FrameCodec` (client framing), `PacketCodec::encryptPacket/decryptPacket` (both directions), `AesIge` (AES-IGE, packets + DH), `AuthKeyFactory::tmpAesKey/tmpAesIv/serverSalt/KNOWN_DH_PRIME_HEX/rsaPadEncrypt`, `PqFactorizer`, phpseclib BigInteger/`modPow`, encrypted `SessionData`.
**Build:** AES-**CTR** (nowhere in repo), server TCP listener, obfuscated2/secret/dcId header handling, and for MITM: RSA keygen + RSA-PAD *decrypt*, server-side DH role, per-leg translation state.

Existing plan doc `docs/superpowers/plans/2026-09-18-telegram-web-client-integration.md` (Phase 2) already endorses the mtg route.
