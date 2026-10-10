# Subagent report `ses_f5717208bffeIJyNUoqSJOidMw`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: Implement StreamSocket proxy tunneling (@general subagent)
- started: 2026-09-16T06:30:28Z
- messages: 39
- tokens in/out/reasoning: 187575/69990/0

---

Committed as `f64b3da2`. Report below.

## What changed per file

**`src/Core/MTProto/Transport/StreamSocket.php`** (+362 −19)
- `createConnection()` now branches: `$proxy === null` keeps the original direct-connect block **verbatim** (same `tcp://`, same context, same error message — Pint only normalized `!$socket`/`(int)$timeout` whitespace on lines inside that block). Otherwise it dials `connectViaProxy()`.
- `connectViaProxy()`: validates `type` (defaults `socks5`, accepts `http`/`https`/`socks5`, **anything else throws** `RuntimeException` before dialing) and requires `host`+`port`; dials the proxy with **plain `tcp://`**; dispatches the handshake; honors the new optional `bool $tls = false` param.
- `httpTunnel()`: sends `CONNECT host:port HTTP/1.1\r\nHost: ...\r\n[Proxy-Authorization: Basic <b64>\r\n]\r\n`, reads response head until `\r\n\r\n` (string funcs only — `str_starts_with`/`strpos`/`substr`, zero regex), accepts `HTTP/1.1 200`/`HTTP/1.0 200`, else `RuntimeException` citing the status line (covers 407/502/401/etc).
- `socks5Tunnel()`: RFC 1928 — greeting `\x05\x01\x00` (no creds) or `\x05\x01\x02` + RFC 1929 `\x01|ULEN|UNAME|PLEN|PASSWD` sub-negotiation (creds), then CONNECT request and success-reply check (`\x05\x00`), consuming BND.ADDR/BND.PORT to keep the tunneled stream aligned. Rejections produce typed messages (no-acceptable-method, declined method, credentials rejected, connect failures mapped to RFC reply meanings).
- **TLS ordering** (#4): TLS, when `$tls` is set, is applied with `stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)` on the *tunneled* stream (its own context already carries the same `verify_peer=>false` ssl options used to dial) — never on the proxy hop, which stays `tcp://`.
- Removed the `@todo`; documented `http`/`https`/`socks5`, `https`≡`http` (CONNECT over plain TCP), defaults, and that unknown types throw.
- `@todo` link: `src/Core/MTProto/Transport/StreamSocket.php:9` (class docblock is now accurate — no `@todo` remains).

**`tests/Core/Wire/StreamSocketTest.php`** (+325): the 2 original tests kept green + 14 new proxy tests (list below) using a spawn/drain helper (`startFakeProxy`/`stopFakeProxy` via `proc_open` + `PHP_BINARY`, an established convention in `RegenerationGoldenTest`, `StageStateTest`).

**`tests/Core/Wire/fixtures/proxy_tunnel_server.php`** (new, +214): fake proxy + echo target, roles `http`, `http-auth`, `http-407`, `http-502`, `socks5`, `socks5-auth`, `socks5-auth-reject`, `socks5-method-deny`.

## Verification evidence

```
php -l            No syntax errors detected on all 3 files
-- phpunit tests/Core/Wire/ --
OK (156 tests, 595 assertions)        Time: 00:02.448
-- phpunit tests/Core/ --
OK (205 tests, 2420 assertions)       Time: 00:03.592
-- phpstan analyse --no-progress --
 [OK] No errors      (level 5, src only — no new errors)
```

## How the fake-server tests work

A standalone fixture script is spawned per test. It binds `tcp://127.0.0.1:0` and prints `P_READY {"port":N}`, then completes the scripted handshake with the real `StreamSocket` client over loopback (RFC 1928 greeting, or CONNECT + `Proxy-Authorization` check, or 407/502), logs what it observed as `P_TUNNEL {json}`, and for success roles does one echo round-trip (`P_ECHO`, then the test reads the same bytes back via `readExact`). Tests assert exit code 0, the observed handshake bytes (CONNECT line, ATYP=01 vs 03, addr/port, exact Basic header), and the echoed payload. Failure roles reply and let the client's exception surface. No internet, no real Telegram — full suite ~2.5s.

Tests added: direct-loopback regression (existing), HTTP CONNECT echo, HTTP Basic auth header, HTTP 407 → throw, HTTP 502 → throw, SOCKS5 no-auth (IPv4 ATYP 01), SOCKS5 domain-method (`teleframe.invalid` → ATYP 03), SOCKS5 creds sub-negotiation, SOCKS5 creds rejected → throw, SOCKS5 method-deny → throw, unknown type → throw, missing host/port → throw, proxy connect refused → throw, TLS-upgrade-over-tunnel fails without a TLS server → throw.

## Rulings

- **Domain resolution:** a host that is already a valid IPv4 is sent as ATYP 0x01; otherwise `gethostbyname()` is tried and its IPv4 sent if valid; otherwise ATYP 0x03 (domain) lets the proxy resolve (RFC 2606 reserved `.invalid` keeps the test hermetic — confirmed `gethostbyname` fails in ~19 ms with no external traffic).
- **Error message shapes:** all prefixed `StreamSocket:`; HTTP rejects carry the proxy's status line (`HTTP/1.1 407 Proxy Authentication Required`), SOCKS5 maps RFC 1928 reply codes to words (`connection refused`, etc.).
- **`https` type** is an alias for `http` (plain-TCP CONNECT), per the task; TLS of the payload is governed by the explicit `$tls` flag, which only applies to the proxy path.
- **Hot path:** untouched — the `$proxy === null` branch is the original code, just wrapped in an `if`.
