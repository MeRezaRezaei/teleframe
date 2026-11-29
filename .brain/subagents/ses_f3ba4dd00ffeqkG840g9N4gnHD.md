# Subagent report `ses_f3ba4dd00ffeqkG840g9N4gnHD`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Audit WS relay server path (@general subagent)
- started: 2026-09-21T14:25:02Z
- messages: 11
- tokens in/out/reasoning: 28302/2928/0

---

## LIFECYCLE (`WebSocketRelayServer` unless noted)

- **Accept** — `WebSocketRelayServer::serveOnce()` (server:101), `listen()`:82, `acceptLoop()`:160; raw-TCP twin `RelayServer::serveOnce()`:88.
- **Handshake** — `parseHandshake` → 101 + `Sec-WebSocket-Protocol binary` echo: `WebSocketRepoServer`::serveOnce:113-117 via `readHandshakeRequest` (177) and `WebSocketFrameCodec::handshakeResponse`.
- **Read** — header pump accumulating 64 bytes (124-130) via `readClientPump` (202) + `drainFrames` (220; ping/pong 231, close 236, binary/continuation 240).
- **Decrypt** — header `Obfuscated2Codec::parseHeader` (133) tail-xcrypt at offset 56; payload `$cipher->xcrypt($payloads, true)` at **WSRelay 299/346**, `fromParsedHeader` seeds keystream at 64 (Obfuscated2Cipher.php:56). Raw TCP: RelayServer.php:110-115.
- **Upstream dial** — resolver writes abridged init `"\xef"` **WSRelay:71-72**, RelayCommand:176; `pump` loop `stream_select` 1s (WSRelay:290-366; RelayServer::pump:168).
- **Reply** — upstream plaintext `xcrypt($data,false)` → re-framed binary message (WSRelay:359; RelayServer:220-222).

## PROXY_SHAPE
Pure byte-proxy — decrypts, forwards plain, re-encrypts replies; **never inspects payload content**; RF6455 + framing only.

## CONFIG (`teleframe-app/config/teleframe.php:39-50`)
```php
'relay' => [
    'enabled' => true,
    'listen_host' => '127.0.0.1',
    'accounts' => [
        [
            'account_id' => (int) env('TF_RELAY_ACCOUNT_ID', 1),
            'dc_id' => (int) env('TF_RELAY_DC_ID', 1),
            'port' => (int) env('TF_RELAY_PORT', 8766),
            'upstream_host' => '149.154.175.53',
        ],
    ],
],
```
Keys: `teleframe.relay.enabled/listen_host/accounts[].{account_id,dc_id,port,upstream_host,upstream_port}` + `upstream_host/upstream_port/port_base` (RelayCommand.php:91-101).

## VAULT_TERMINUS_EXISTS
**Yes, unwired.** `RelayFactory::bridgeFor()` (RelayFactory.php:69) → `RelayFrameDialBridge::lazy()` (RelayFrameDialBridge.php:91) seats a vault `SessionData` on a lazily-dialed `EncryptedConnection`; `pumpFrame()` (161)/`surface()` (135) exist but **no socket feeds them** (docs/verbatim-goals.md:52-53 "unwired"). `RelayTerminal` (Control/RelayTerminal.php:31) does OUTBOUND `client->call()` dispatch (119), not socket termination.

## RELAY_CONTEXT
`src/Teleframe/Control/RelayContext.php:15-20` — `__construct(public readonly int $accountId, public readonly int $dcId, public readonly string $label, public readonly ?string $liveEndpoint = null)`.

## OBFUSCATED2_DETAILS
Obfuscated2Codec.php:14-35 (spec refs: TDesktop/MTProxy/GramJS). Header 64B: [0-7] random (≠0xef, first rule); [8-56] key material; [56-60] protocol tag (EFEFEFEF/EEEEEEEE/DDDDDDDD); [60-62] DC int16 LE; [62-64] pad — tail 56-64 encrypted at keystream offset 56. Keys: decrypt=header[8:40]/[40:56]; encrypt=reverse(header[8:56]) split. AES-256-CTR, counter = iv + (offset>>4), skip offset&15 (Obfuscated2Cipher.php:98-112).

## HOOK_POINT
**WSRelay:299/346** — the `$cipher->xcrypt($payloads, true)` call where client plaintext is produced; replace the upstream `fwrite` with `RelayFrameDialBridge`-terminated `EncryptedConnection` for the account resolved from the header DC id, and route upstream reads (352-359) with its replies. Reason: that is the exact decrypt boundary — the only place both the plaintext stream and the lucky scope exist; the eager `.` is 146 (`serveOnce` resolver seams) which already routes per-DC before `pump`.
