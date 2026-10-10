# Subagent report `ses_f3c4f4d20ffen2c95183ekYMmH`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: WS relay transport contract (@general subagent)
- started: 2026-09-21T11:18:52Z
- messages: 16
- tokens in/out/reasoning: 109089/11300/0

---

Wire contract pinned (no repos modified), written to `/tmp/orch-waveC/wscontract.md`, status appended. Key findings:

1. **Handshake**: `GET wss://host/apiws`, client offers `Sec-WebSocket-Protocol: binary` (PromisedWebSockets.ts:96); server must answer 101 + `Sec-WebSocket-Accept` (RFC6455 sha1+GUID) and **echo `binary`** (WebSocketFrameCodec.php:136-148 — browsers fail without the echo).
2. **Framing**: WS frames are a byte-stream carrier (frame boundaries carry no meaning; server concatenates payloads, WebSocketRelayServer.php:214-243). First bytes = exactly a **64-byte obfuscated2 header** (any split across frames): abridged tag `EF EF EF EF` at decrypted bytes 56-60, **no DC id** (left random → server `defaultDcId` fallback), AES-256-CTR keys from header[8:56] reversed (Obfuscated2Codec.php:69-121, TCPObfuscated.ts:39-79). After that every MTProto packet is abridged-framed (`varint(len/4)` prefix, TCPAbridged.ts:27-63) and CTR-XORed at keystream offset 64.
3. **First request**: fresh browser sends `ReqPqMulti` as a **plain** message (20-byte header: 8×0 auth_key_id + msg_id + len4) and completes the full DH handshake plaintext (MTProtoSender.ts:596-599, MTProtoPlainSender.ts:43-52, Authenticator.ts:50); after that, encrypted `auth_key_id(8)+msg_key(16)+IGE(server_salt+session+msg_id+seq_no+len+body+padding)` (MTProtoState.ts:332-389), then `help.GetConfig` + `PingDelayDisconnect` keepalive.
4. **Upstream dial seam**: `WebSocketRelayServer.php:134` (`$upstreamResolver($dcId, $parsed['protocol'])`); the only other sites to swap for the vault EncryptedConnection are the two `writeAll` pump hops at `:340` (decrypt+send) and `:353` (encrypt+reframe).
