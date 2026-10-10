# Relay `defaultDcId` fix — browser↔relay WS dial (2026-09-22)

## Symptom (user's Chrome console, after page-load + CSP fixes landed)

The `/tg/` SPA booted, but the relay dial failed every attempt:

```
PromisedWebSockets.ts:129 Socket 127.0.0.1 closed. Code: 1006, reason: , was clean: false
[ERROR] - [WebSocket connection failed attempt: 1]
MTProtoSender.ts:405 Error: Not connected
[WARN] - [Using fallback connection]
HttpStream.ts:105 Fetch failed loading: POST "https://127.0.0.1/apiw1"   (x5, retry loop)
```

Plus a service-worker `assetCache.ts` network error fetching `http://127.0.0.1:8765/tg/`.

## Root cause

`RelayCommand` built the WebSocket listener with `defaultDcId = null`:

```php
? new WebSocketRelayServer($host, $port, $resolver, null, $answerer)
```

The vendored GramJS writes a **random** 16-bit dc-id into its obfuscated2
header (decrypted bytes 60-62; only the 4-byte abridged tag at 56-60 is fixed).
`WebSocketRelayServer::resolveDcId()` requires a header dc ∈ 1..150 **or** a
`defaultDcId` fallback. With `null`, the random value almost never lands in
1..150 → `serveOnce()` returns without sending a close frame → the browser
reports abnormal closure **1006**.

The existing tests/probes never caught it because they all dial with a
synthetic header that writes an explicit `pack('v', 1)` dc-id.

The HTTP fallback `https://127.0.0.1:443/apiw1` is **downstream noise**: stock
GramJS `TelegramClient._initSession` discards the patched relay port and
hardcodes `443` (or `80`), and `HttpStream.getURL` gets `undefined` from
`getTelegramWebLiveUrl('http')` (the endpoint is `ws://`), falling into the
stock `https://<ip>:<port>/apiw1` branch. The relay exposes no HTTP MTProto
leg. It only engaged because the WS dial failed; once that is fixed it never
runs.

The SW `assetCache` error is a first-navigation race (3s timeout then an
uncaught second fetch) under single-threaded `php artisan serve`; self-heals
on the next load.

## Fix

`src/Laravel/Console/RelayCommand.php` — thread the account's `dc_id` into the
terminal as `defaultDcId` (docs-block + default factory signature + call site):

```php
$this->serverFactory = $serverFactory ?? static fn (string $host, int $port, callable $resolver, string $socket, ?callable $answerer = null, ?int $defaultDcId = null): RelayServer|WebSocketRelayServer => $socket === 'websocket'
    ? new WebSocketRelayServer($host, $port, $resolver, $defaultDcId, $answerer)
    : new RelayServer($host, $port, $resolver, $defaultDcId);
...
($this->serverFactory)(..., $answerer, $dcId),
```

Safe: the transport classes already implement the `defaultDcId` fallback
(`WebSocketRelayServer.php:56-60`, `RelayServer.php:42-46`); injected
5-arg factories simply ignore the extra arg; byte-proxy and answerer paths
both benefit.

## Gates (from repo root, agent-run)

- `composer verify` → phpunit **1407 tests / 16584 assertions, 21 skipped, OK**;
  phpstan level 5 **No errors**.
- `bin/standalone-smoke.php` → **exit 0**.

## Live state after restart + seeding

- Web 8765 (`php artisan serve`) and relay 8767
  (`TF_RELAY_PORT=8767 TF_RELAY_VAULT_TERMINAL=1
  TF_RELAY_RSA_KEY=/tmp/orch-waveC/vault-relay-key.pem
  php artisan teleframe:relay --socket=websocket`) both running.
- New relay log: `account 1 .. dc1 websocket listener 127.0.0.1:8767
  upstream 149.154.175.53:443` + `INFO Relay terminal listening`. The
  `upstream` line is unconditional display of the account's upstream host,
  not a proxy-mode indicator.
- `GET /teleframe/relay/bridge` → `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`.
- Vault WS probe vs the live 8767: **PASS** — handshake OK, resPQ marker
  `0x05162463`, vault RSA fingerprint `7cdc937b43f4e7a3` present.
- **Decisive test (real GramJS header shape):** a probe variant with
  `"\xef\xef\xef\xef".random_bytes(4)` at bytes 56-64 (random 16-bit dc-id,
  the vendored tgweb client's actual header) answered the same resPQ with the
  vault fingerprint — **PASS exit 0**. The `defaultDcId` fallback now covers
  the browser's real header, not just the synthetic `dc=1` probe.
  (Caveat: the relay serves one client at a time; a started-but-unfinished
  probe blocks the accept loop until timeout, so probe back-to-back runs must
  allow each to finish.)
- ACTIVE account seeded: `RelayActiveAccount::switchTo(account_id 1, dc 1,
  'ana')` → generation 1 (`{"gen":1,"cur":1}`). The switch route
  `POST /api/accounts/{id}/switch` is Sanctum-auth'd and tenant-scoped
  (owner morph), so the harness user's own token must own the
  `telegram_accounts` row (id 1 owned by harness user id 1).

## What the user must do in the browser (once)

DevTools → Application → Service Workers → **Unregister** the `/tg/` SW, then
**Clear site data**, then hard-reload `http://127.0.0.1:8765/tg/`.

Expect: WS to `ws://127.0.0.1:8767/apiws` stays open (no 1006, no `/apiw1`
fallback spam), DH seats, `bridge` flips `dialed:true` on the first RPC, and
the vault account's chats render.