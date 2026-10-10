# Subagent report `ses_f3c4f0df6ffec9icV3R4jLTZjw`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: EncryptedConnection frame pump path (@general subagent)
- started: 2026-09-21T11:19:08Z
- messages: 17
- tokens in/out/reasoning: 98724/13677/0

---

Written `/tmp/orch-waveC/encripump.md` + status file. No repos modified.

**(A) chain I'd implement:** de-frame WS bytes → `TLDecoder::decodeObject` → `EncryptedConnection::call($method,$params)` → `TLEncoder::encodeObject` → WS-frame reply.

Key findings:
1. `call()` (`:233`) → private `runCall` (`:278`): body built `:280-291`; msgId `:296`/seq `:302`; `PacketCodec::encryptPacket` `:297`; `FrameCodec::sendAbridgedMessage` `:307`; read `receiveDecodedResponse` `:310`; decrypt `:717`; TL `:757`.
2. **No public raw transmit/ingest seam.** Socket is `protected` (`:84`, no getter); `receiveDecodedResponse` is `protected` (`:705`), `runCall` private. Pump seam is `RelayFrameDialBridge::withFramePump`/`pumpFrame` (`:148`/`:161`) giving only the connection object, no byte I/O.
3. `call()` takes only `$constructor,$args` — `callBatch(array $bodies)` (`:395`, `:478`) is the **raw TL body** path (but container-wrapped, needs an inited layer). No key-swap: server can't decrypt client-own-key packets; blind `RelayServer`/`WebSocketRelayServer` just forward to the real DC.
4. **Latent gap:** `bridgeFor()`'s seat is `new EncryptedConnection($session)` with **no socket** (`:222`) → `call()` throws "not connected" (`:235`). Seat `EncryptedConnection::connect()` (`:118`) first.
`TLDecoder::decodeObject` (`TLDecoder.php:21`) and `TLEncoder::encodeObject` (`TLEncoder.php:12`) both confirmed for full TL bytes.
