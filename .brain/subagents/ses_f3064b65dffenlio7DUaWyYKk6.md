# Subagent report `ses_f3064b65dffenlio7DUaWyYKk6`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30653669ffeqcjClj3wQqu15d`
- title: Read relay-config patches (@explore subagent)
- started: 2026-09-23T18:50:55Z
- messages: 4
- tokens in/out/reasoning: 5929/2216/0

---

## Findings

**0003 — relay-config channel** (channel = the `initApi` worker message):
- **Message shape** (`types.ts` hunk): third arg of `initApi`, typed `RelayConfig = { webLiveEndpoint?, serverKey?, ticketUrl?, bearer? }`.
- **Collector** (`connector.ts`): `collectRelayConfig()` reads globals `TELEGRAM_WEB_LIVE_ENDPOINT / _RELAY_SERVER_KEY / _RELAY_TICKET_URL / _RELAY_BEARER`; `initApi` sends `args: [initialArgs, savedLocalDb, collectRelayConfig()]`.
- **Consumer hook**: `worker.ts` `case 'initApi'` — `const relay = args[2]; ... Object.assign(globalThis, relayGlobals)` before `initApi(...)`, so dial-time reads of the globals work inside the worker.
- **"At dial time"**: not a per-dial fetch; config is collected/forwarded once at init, then consumed lazily at dial — `RSA.ts` `RelayAwareServerKeys` calls `ensureRelayKey()` (via `getRelayServerKey()`) on *every* Map access (`has`/`get`/iterators) so an RSA fingerprint lookup during the handshake finds the relay key; WS dial reads `getTelegramWebLiveUrl('ws')` (from 0001). Trigger is worker `initApi`, not `getDcConfig`/`invokeWithLayer`.

**0004 — ticket seam**:
- **Mint** (`Utils.ts`): `obtainRelayTicket(): Promise<string|undefined>` does `fetch(ticketUrl, { method: 'POST', ..., credentials: 'same-origin' })` (optional `Authorization: Bearer`), returns `body.ticket`; `getRelayTicketUrl()` reads global `TELEGRAM_WEB_RELAY_TICKET_URL` → `POST /teleframe/accounts/{id}/ticket`.
- **Injection** (`PromisedWebSockets.ts`): `getWebSocketLink` made `async`; when a liveUrl exists: `const ticket = await obtainRelayTicket(); return ticket ? \`${liveUrl}${liveUrl.includes('?') ? '&' : '?'}ticket=${encodeURIComponent(ticket)}\` : liveUrl;` and `connect` awaited it. Ticket rides the WS URL and is redeemed once per WS upgrade by the relay.

**0001/0002 names**: 0001 = getdc-host-override (`@types/global.d.ts`, `Utils.ts`, `HttpStream.ts`, `PromisedWebSockets.ts`, `vite.config.ts`); 0002 = relay-server-key (`@types/global.d.ts`, `crypto/RSA.ts`, `vite.config.ts`).

## Leaf summary

`tgweb-patches/0003-relay-config-channel.patch`: relay config rides the `initApi` worker message as third arg — `RelayConfig = { webLiveEndpoint?, serverKey?, ticketUrl?, bearer? }` (`.../worker/types.ts`); collected by `collectRelayConfig()` in `connector.ts` (`args: [initialArgs, savedLocalDb, collectRelayConfig()]`); consumed in `worker.ts` `case 'initApi'`: `const relay = args[2]` → `Object.assign(globalThis, relayGlobals)`; dial-time use via `RSA.ts` `RelayAwareServerKeys` (`ensureRelayKey()` before every access). 0004: `Utils.ts` adds `obtainRelayTicket()` (POST ticket URL, `credentials: 'same-origin'`, returns `body.ticket`) read by async `getWebSocketLink()` in `PromisedWebSockets.ts`: appends `ticket=${encodeURIComponent(ticket)}` to the WS URL at `connect()`. Nothing modified.
