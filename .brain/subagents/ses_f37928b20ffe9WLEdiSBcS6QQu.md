# Subagent report `ses_f37928b20ffe9WLEdiSBcS6QQu`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Diagnose browser↔relay WS dial failure (@general subagent)
- started: 2026-09-22T09:23:31Z
- messages: 41
- tokens in/out/reasoning: 224228/27717/3966

---

# Root-cause report: tgweb (`/tg/`) cannot dial the vault relay

## 0. Environment status (finding that blocks live reproduction)

The whole 8765/8766/8767 stack is **currently NOT running on this machine** — `ss` shows no listeners on any of the three ports and no `artisan`/relay process (only unrelated php-fpm/artisan work). So I could not re-run the bridge probe or the vault WS probe live; the diagnosis below rests on the browser console stream you provided, the committed code, and the preserved probe scripts (`/tmp/orch-waveC/ws-vault-probe.php`, `ws-obfuscated2-probe.php`). See §5.

---

## 1. Why the WS dial closes 1006 — `src/Laravel/Console/RelayCommand.php` never wires a default DC

**The 1006 is a deterministic server-side close, not a handshake failure — and it has nothing to do with the ACTIVE account.**

The chain, verified in code:

- The browser's vendored GramJS builds its 64-byte obfuscated2 header in `tgweb/src/lib/gramjs/network/connection/TCPObfuscated.ts:68-70`:
  `random = concat(random.slice(0,56), packetCodec.obfuscateTag, random.slice(60))`.
  `AbridgedPacketCodec.obfuscateTag` is `efefefef` (4 bytes), so bytes **56-60** get the tag and bytes **60-64 stay random**. The **DC-id field (little-endian int16 at decrypted bytes 60-62, `Obfuscated2Codec::parseHeader`, src/Core/MTProto/Transport/Obfuscated2Codec.php:108) is random noise** — the exact case the relay code comments call out ("the vendored Telegram Web client writes no dc id").
- `WebSocketRelayServer::serveOnce` handshakes the WS fine (GramJS offers `binary`, the server echoes it — this already passed in `ws-vault-probe`), reads the header, then `resolveDcId()` at `src/Core/MTProto/Transport/WebSocketRelayServer.php:148-152` requires the header DC ∈ 1..150 **or a `defaultDcId` fallback**.
- `RelayCommand`'s default server factory built the listener with `defaultDcId = null`:
  ```php
  ? new WebSocketRelayServer($host, $port, $resolver, null, $answerer)
  ```
  (`src/Laravel/Console/RelayCommand.php:70-72`, pre-fix). A random int16 ∈ 1..150 only ~150/65536 of the time → the server returns from `serveOnce` **without sending a close frame** → browser reports abnormal closure **1006**, then `[ERROR] WebSocket connection failed attempt: 1` + `Not connected`. Reproducible for every browser attempt.

The existing test suite did not catch it because every test dials with a **synthetic header that writes an explicit DC id** (`RelayCommandTest::syntheticHeader`, `ws-vault-probe.php:115` does `pack('v', 1)`), so the `null` default was never exercised with a real GramJS header.

**What the relay on 8767 actually is:** the vault terminal, correctly wired. `teleframe-app/config/teleframe.php` has no `vault_terminal` block, so `TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY` are load-bearing (`RelayCommand.php:125,129`), `--socket=websocket` attaches `VaultMtprotoAnswerer` (`:127-148`), and the preserved E2E probe got the vault resPQ fingerprint `7cdc937b43f4e7a3` from 8767. The `upstream 149.154.175.53:443` startup line is just the account's `upstream_host` display — **displayed unconditionally, not an indicator of proxy mode** (`RelayCommand.php:163-166`).

**ACTIVE-account guard:** `RelayVaultTerminalFactory::dispatch()` (src/Laravel/Services/RelayVaultTerminalFactory.php:68-70) throws `"no active account — call RelayActiveAccount::switchTo first"` **only on the first RPC dispatch**, not during the DH handshake (`VaultMtprotoAnswerer` serves `req_pq_multi → resPQ` transparently without it). So a missing ACTIVE account does **not** cause the 1006. But `RelayBridgeController` reads `config('teleframe.daemon.accounts')` — `bridge:"seated"` proves only the config, **not** that `relay:active:account` is set. After the 1006 fix, an un-seeded ACTIVE account surfaces as `rpc_error TELEFRAME_RELAY_FAILED` (500) on the first RPC (`VaultMtprotoAnswerer.php:202-214`), which the SPA treats as a failed load. The switch route is behind `auth:sanctum` (`teleframe-app/routes/api.php:26`), hence the bare-curl `"Unauthenticated."`.

## 2. Why the HTTP fallback is `https://127.0.0.1/apiw1`

That's `https://127.0.0.1:443/apiw1` (Chrome hides the default port). Root cause is **stock GramJS dropping the relay port**, not our patch:

- `TelegramClient.connect()` builds both connections from `session.serverAddress` / `session.port` (`TelegramClient.ts:319-332`).
- `_initSession` sets that port with **`this._args.useWSS ? 443 : 80`** (`TelegramClient.ts:366-370`) — i.e. it takes `getDC(...).ipAddress` but **discards the patched port 8767**, substituting 443.
- `HttpStream.getURL` (`tgweb/src/lib/gramjs/extensions/HttpStream.ts:69-79`) first asks `getTelegramWebLiveUrl('http')`, which returns **undefined** because the configured endpoint is `ws://…` (patch `0001` only maps a `ws` scheme to the WS transport); it then falls into the stock `port === 443 → https://ip:443/apiw1` branch.

So the fallback always targets `https://127.0.0.1:443/apiw1` and can never succeed — **the relay exposes no HTTP MTProto leg** (`WebSocketRelayServer`/`VaultMtprotoAnswerer` are WS-only; there is no `/apiw1` handler on 8767). It is downstream noise that only starts after the WS dial fails; once §1 is fixed the fallback never engages.

## 3. SW `assetCache` network error on `/tg/`

Not a server-side regression. `service.worker.ts:77` routes the scope-navigation request (`/tg/`, already slashed — 200, no 301) into `respondWithCacheNetworkFirst`. That fetches `e.request` under a hardcoded **3 s timeout** (`assetCache.ts:10`); if the single-threaded `php artisan serve` is cold, the timeout fires, `remote` is undefined, so it re-fetches via `respondWithCache` (`assetCache.ts:41`) **without** the timeout wrapper — that second `fetch` rejection is uncaught, which is exactly Chrome's "FetchEvent for …/tg/ resulted in a network error response". `ASSET_CACHE_NAME` is unversioned (`tt-assets`) but `activate` clears it + `clients.claim()` (`service.worker.ts:39-49`), so a stale SW only contributes during the control-handover race (old SW still holds the old dist on this first navigation). `index.html` is `Cache-Control: no-store`. Self-heals on the next load; upstream tgweb code, left unpatched.

## 4. Fix applied + gates

**Changed: `src/Laravel/Console/RelayCommand.php`** — thread the account's `dc_id` into the terminal as `defaultDcId` (docs-block + default factory + call site):

```php
$this->serverFactory = $serverFactory ?? static fn (string $host, int $port, callable $resolver, string $socket, ?callable $answerer = null, ?int $defaultDcId = null): RelayServer|WebSocketRelayServer => $socket === 'websocket'
        ? new WebSocketRelayServer($host, $port, $resolver, $defaultDcId, $answerer)
        : new RelayServer($host, $port, $resolver, $defaultDcId);
...
($this->serverFactory)(..., $answerer, $dcId),
```

This is safe: the transport classes already implement the `defaultDcId` fallback (`WebSocketRelayServer.php:56-60`, `RelayServer.php:42-46`); the extra closure arg is ignored by injected 5-arg factories; byte-proxy/answerer paths both benefit.

**Gates (from repo root):**
- `composer verify` → phpunit **1407 tests / 16584 assertions, 21 skipped, OK**; phpstan level 5 **No errors**.
- `bin/standalone-smoke.php` → **exit 0** (incl. `WebSocketRelayServer constructs without dialing`, `RelayFactory::bridgeFor builds a lazy frame-dial bridge`).

Nothing committed. No secrets read or printed. No `@generated` artifacts touched.

## 5. What still needs a human (or explains the current state)

1. **Restart the stack** — it is down from this machine. Re-run exactly the `stack-restart.md` commands: web on 8765, then the relay with `TF_RELAY_PORT=8767 TF_RELAY_VAULT_TERMINAL=1 TF_RELAY_RSA_KEY=/tmp/orch-waveC/vault-relay-key.pem php artisan teleframe:relay --socket=websocket` (the updated RelayCommand is live via vendor symlink).
2. **Seed the ACTIVE account** (now the next blocker after the 1006 fix): `POST /api/register` or `/api/login` for a harness user → Sanctum `token`, then `POST /api/accounts/1/switch` with `Authorization: Bearer <token>` (route expects the DB-backed account id 1 with a session; returns 422 if `tf_accounts` row has none).
3. **Browser** (one-time SW cleanse): DevTools → Application → Service Workers → Unregister + "Clear site data", then hard reload `/tg/`. Expect: WS to `ws://127.0.0.1:8767/apiws` stays open (no 1006/fallback spam), DH seats, and the dashboard's `GET /teleframe/relay/bridge` flips to `dialed:true` on first RPC once the ACTIVE account is set.
4. Optional hardening (not applied): suppress the portless HTTP fallback via a tgweb patch (ws-only endpoint → no `/apiw1` fallback) — requires an operator rebuild; harmless once the WS stays up.
