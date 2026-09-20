# Control Layer — "sit in the middle"

**Date:** 2026-09-20
**Status:** IN PROGRESS — Waves A + B landed; transports deferred (next window)

## Goal (verbatim)

From `docs/verbatim/2026-09-17-update-state-backfill-full-history.md` (the
user's raw words):

> install version b of telegram in this packae and let it connect to our
> system so i can see the accounts in action just like what i see in real
> teelgram ... in the middle we can control what data is passing to the
> client like we can show all acounts related to one user just by passing
> them as accounts the peroson can switch between them or we can modify the
> struccture of folders and chats a lot mre just by sitting in between

Phase 1 (serve telegram-tt / Web A at `/tg`) shipped 2026-09-20
(`e89b459d`). This doc covers Phases 2–3 of the original
`2026-09-18-telegram-web-client-integration.md` plan, re-scoped by the
2026-09-20 research wave.

## Research rulings (2026-09-20, absorbed from ses_f42066417's wave)

- Client-side MITM **impossible**: GramJS rejects unknown auth-key
  fingerprints (`SecurityError('could not find a valid key')`); patching
  `SERVER_KEYS` in a vendored fork would be required.
- The vendored GramJS fork has **no MTProxy transport** and
  `TelegramClient.ts:265` says "TODO add proxy support" — the original
  Phase-2 plan (external `mtg` + secret) needs client transport patching
  regardless.
- Stock tgweb client sends **no secret** → a plain obfuscated2 relay
  ("accept" mode) works day one; secret mode (17-byte `dd`-prefixed) only
  for patched clients.
- Endorsed shape: **build-time `getDC()` patch + `TG_DC_HOST` bake**
  (`src/lib/gramjs/Utils.ts:182` is the single choke point) + a patched
  transport bridging into the package (`EncryptedConnection` + managed
  vault session) — full observe/modify/filter + multi-account routing at
  minimal crypto risk. The relay must terminate **MTProto-over-WebSocket
  `wss://…/apiws`** (HTTPS `/apiw1` fallback) — the browser does not speak
  plain TCP.
- Server-side gaps confirmed by seam mapping: no account-switch route, no
  browser session provisioning, no presence feed. Natural home: the
  Dashboard route group (already has `ConcernsScopesVault` +
  `TelegramLoginController`).

## Landed

### Wave A — account control surface (`a1033bf1`)

- `POST /teleframe/accounts/{id}/ticket` — mint a short-lived opaque
  single-use ticket bound to one tenant-scoped vault account. **The session
  string never leaves the server.**
- `POST /teleframe/relay/redeem` — consume a ticket exactly once; returns
  account id + dc id (the ticket itself is the authorization; the Wave-C
  relay redeems server-side).
- `src/Laravel/Services/RelayTicketBroker.php` — PSR-16 cache-backed broker
  (same transport as the dashboard login flow); 256-bit random ticket value.
- `telegram_web.live_endpoint` + `ticket_ttl_minutes` config; the accounts
  index advertises `live_endpoint` only when configured.
- Tests: `tests/Laravel/Http/Dashboard/RelayTicketApiTest.php` (8).

### Wave B — the middle seam (`622ae6a6`)

- `src/Teleframe/Control/RelayMessage.php` — one value object for both
  directions (`outbound`/`inbound`), `withMethod`/`withParams` rewrite,
  `replace` short-circuit.
- `src/Teleframe/Control/RelayFilter.php` — filter interface (Nutgram-style
  onion, mirroring the Handler Pipeline).
- `src/Teleframe/Control/RelayPipeline.php` — the 26-line fold.
- `src/Teleframe/Control/AccountRelay.php` — plain-PHP-constructible relay:
  `RelayContext` + lazy `scopeResolver` (never dialed at construction) +
  `send(RelayMessage, ?terminal)` where the transport injects the terminal
  that execs against `scope()`. Filters snoop / rewrite / drop.
- `src/Teleframe/Control/RelayContext.php` — account id, dc id, label,
  endpoint; no session string.
- Tests: `tests/Teleframe/Control/AccountRelayTest.php` (5).

Gates after each wave: full phpunit green (1203 tests after Wave A, +5
Control after Wave B), phpstan L5 clean, `bin/standalone-smoke.php` exit 0.

## Remaining (next waves)

- **Wave C — relay transport (the big one):** PHP endpoint terminating the
  patched client's connection. Two viable shapes per research:
  1. obfuscated2 relay: `stream_socket_server` + AES-CTR
     (`aes-256-ctr`, openssl present) + obfuscated2 header parse/validate
     (64-byte header; tag `efefefef`/`eeeeeeee`/`dddddddd`; dcId at
     bytes 60–62; keys = SHA256(header[8:40] ‖ secret) / reversed; IVs
     header[40:56]) + reuse `FrameCodec::receiveAbridgedMessage`/`PacketCodec`
     upstream (~3–4d).
  2. patched-GramJS WS/HTTP transport bridging directly into
     `EncryptedConnection` with a managed vault session (~1–2d) — the true
     "connect to our system" path; multi-account switching = swap the
     scope resolver behind the ticket.
- **Wave D — client patch + bake:** `getDC()` override + transport patch in
  `tgweb/`, rebuild dist with `TG_DC_HOST` (worker bundle
  `dist/worker-*.js` carries the baked hosts; runtime dist patching is not
  viable). Requires `TELEGRAM_API_ID`/`HASH` build env.
- **Wave E — presence/switch UX:** `/accounts/{slug}/live` presence feed on
  the existing Centrifugo bridge (`account:{id}:updates` channels); account
  switch in the dashboard shell.

## Constraints

- Zero regex in `src/Core` + `src/Teleframe/Handler` only; `src/Teleframe/Control`
  follows the same zero-regex discipline.
- Session strings + tickets are credentials: never committed, never logged,
  never in JSON payloads (Wave A tests assert this).
- `tgweb/` stays gitignored; tracked artifacts are `bin/build-tgweb.sh` +
  patch files only.
- Layer 227 wire vs 229 schema gap stays intentional.