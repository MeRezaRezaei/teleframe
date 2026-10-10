# Control Layer — "sit in the middle"

**Date:** 2026-09-20
**Status:** IN PROGRESS — Waves A + B + Wave 1 landed at `1b21b016`; Wave 2 (relay terminal + listener + config + tests) landed at `c8fd1d38`; Wave C shape #2 (WebSocket `/apiws` terminal for browser clients) landed at `f4d4ff9a` (`WebSocketFrameCodec`, `WebSocketRelayServer`, `teleframe:relay --socket=websocket`); the client-in bridging seam (Wave-C-shape-#2 observe/modify/filter path) landed 2026-09-21 (`RelayTerminal`, `RelayFrameDialBridge`, `RelayFactory::terminalFor`); Wave E (presence feed + account switch) landed 2026-09-21 (`PresenceFeed`, `RelayAccountsCatalog`, `RelayActiveAccount`, `RelaySwitchController`); patched-GramJS transport patch + Wave D deferred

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

### Wave 1 — obfuscated2 relay transport + presence (`1b21b016`)

Delivered the obfuscated2 transport the plan called out (Wave C shape #1) and
the presence/moderation surface.

- `src/Core/MTProto/Transport/Obfuscated2Codec.php` +
  `Obfuscated2Cipher.php` + `Obfuscated2Exception.php` + `RelayServer.php` —
  MTProxy-style 64-byte header parse/validate (unknown-tag →
  `Obfuscated2Exception`), no-secret AES-256-CTR key derivation, single
  connection `stream_select` pump, dcId-routed upstream
  (`tcp://dc{dcId}.telegram.org:443`), invalid-header/interrupted clients
  exit silently (catch → close sockets, never crash the accept loop).
  Loopback-tested only (no live wire).
- `src/Laravel/Services/RelayScope.php` + `RelaySessionResolver.php` +
  `RelayFactory.php` — vault session → `TeleframeClient::user` scope; context
  fixed at build time, scope is a **lazy closure** (constructing never reads
  the vault, never builds a client, never dials); session strings never
  logged/returned.
- `src/Teleframe/Control/RelaySession.php` + `RelaySessionRegistry.php` —
  PSR-16-backed presence registry, key `relay:session:{accountId}`, **TTL
  300s** by default, refreshed on each heartbeat.
- `src/Laravel/Http/Controllers/Dashboard/RelayPresenceController.php` +
  routes in `DashboardRoutes.php` — `GET accounts/{id}/presence` and
  `POST accounts/{id}/presence/touch` (heartbeat).
- `src/Teleframe/Control/AccountUpdateStream.php` — bus update → INBOUND
  `RelayMessage` → filters → publisher; `start`/`next`/`stop` + registry
  hooks; fakes-only tests.
- `tgweb-patches/0001-getdc-host-override.patch` + `bin/build-tgweb.sh` —
  `getTelegramWebLiveEndpoint()`/`getTelegramWebLiveUrl()` added beside
  `getDisplayName` (`src/lib/gramjs/Utils.ts` choke point): runtime
  `window.TELEGRAM_WEB_LIVE_ENDPOINT` wins, else build-time bake via
  `TELEGRAM_WEB_LIVE_ENDPOINT`/`TG_DC_HOST` envs; **unset → stock Telegram
  endpoints, byte-identical default**.
- **Wave-2 design decision (recorded, not coded):** the relay JSON transport
  is **NOT patched**. `tgweb-patches/README.md` documents it as design only —
  patching would invent a wire format no client-addressable endpoint speaks;
  revisit after the transport terminal (Wave-C shape #2) exists.
- Tests: six new files (`Obfuscated2CodecTest`, `RelayServerTest`,
  `RelayPresenceTest`, `RelayFactoryTest`, `RelaySessionResolverTest`,
  `AccountUpdateStreamTest`) — 31 tests, 117 assertions on the wave-1 track,
  verified at `1b21b016`; commit suite-level gates: 37 tests/134 assertions,
  phpstan 0, smoke exit 0.

Gates after each wave: full phpunit green (1203 tests after Wave A, +5
Control after Wave B), phpstan L5 clean, `bin/standalone-smoke.php` exit 0.

## Remaining (next waves)

- **Wave C shape #2 — client-in terminal landed (`f4d4ff9a`).** The browser
  cannot dial raw TCP: the vendored GramJS client dials `wss://…/apiws`
  (RFC6455) and runs the SAME obfuscated2 transport inside binary WS
  messages (`PromisedWebSockets` concatenates frames into one byte stream —
  verified against the vendored `TCPObfuscated.ts` + `PromisedWebSockets.ts`).
  Landed:
  - `src/Core/MTProto/Transport/WebSocketFrameCodec.php` — server-side
    RFC6455: handshake parse + accept-key, frame build (unmasked server
    frames), masked client-frame decode, extended lengths, incomplete-frame
    boundary (callers loop-read), ping/pong/close surfaced to the caller.
    Zero regex, per src/Core discipline. RFC6455 §1.3 accept-vector tested.
  - `src/Core/MTProto/Transport/WebSocketRelayServer.php` — same shape as
    `RelayServer` (listenHost/port/resolver/defaultDcId; silent; invalid
    clients dropped): WS handshake → obfuscated2 header over the WS byte
    stream → dcId route (default-DC fallback for the tgweb no-dc-id header)
    → byte-stream pump (client frames decrypt → upstream; upstream encrypt →
    re-frame as binary WS messages; ping→pong).
  - `src/Teleframe/Daemon/RelayListener.php` widened to accept either
    terminal; `teleframe:relay --socket=websocket` selects the WS terminal
    per-account.
  - Tests: `WebSocketFrameCodecTest` (10) + `WebSocketRelayServerTest` (3,
    forked-child loopback, GramJS-shaped header over masked WS frames,
    default-dc routing, bad-handshake drop) + WS case in `RelayCommandTest`
    (real command layer end-to-end).
  - Still deferred from Wave C shape #2: the patched-GramJS transport patch
    + dist rebuild (`apiw1` HTTP fallback, the `HttpStream` transport in
    GramJS, is NOT yet served).
- **Wave C shape #2 bridging seam (observe/modify/filter path) — LANDED 2026-09-21**
  (committed with the WebSocket `/apiws` wave-4a gate). The `--socket=websocket`
  terminal above is the relay ("accept") path — it terminates obfuscated2 +
  routes on dcId like the raw-TCP terminal. The TRUE "connect to our system"
  client-in seam joins the patched client's transport directly into a managed
  vault session:
  - `src/Teleframe/Control/RelayTerminal.php` — the `RelayPipeline` transport
    terminal: OUTBOUND `RelayMessage`s dispatch against the bound account
    client (via `RelayScope::client`, whose `call(string, array)` surface
    matches `UserAccountScope`), and the RPC reply returns as the produced
    INBOUND `RelayMessage`. Scope resolves lazily once on the FIRST outbound
    (`resolved()`), never at construction; INBOUND passes straight through
    (it belongs to `AccountUpdateStream`'s leg, running the identical onion).
  - `src/Core/MTProto/Transport/RelayFrameDialBridge.php` — the frame-dial
    seam for the patched client: seats the managed vault `SessionData` behind
    a lazily-dialed `EncryptedConnection` (`surface()`), injects a
    `withFramePump()` callable that pushes inbound frames into the connection,
    and `swapScopeResolver()` is the multi-account switch point — swap the
    resolver behind the ticket, never rebuild the bridge.
  - `src/Laravel/Services/RelayFactory::terminalFor()` — production wiring:
    an `AccountRelay` and the `RelayTerminal` for the SAME account share the
    exact lazy scope resolver (`RelaySessionResolver`), so the filter onion
    and the transport terminal always operate on one vault account.
  - Tests: `RelayTerminalTest` (10), `RelayFrameDialBridgeTest` (1),
    3 new `RelayFactoryTest` cases; `bin/standalone-smoke.php` gained
    RelayTerminal + RelayFrameDialBridge checks (plain-PHP constructible).
    **Coverage-gap fix:** `tests/Teleframe/` was missing from
    `phpunit.xml.dist` — Control-seam tests were never gated. Added the
    `Teleframe` suite; full `composer verify` now runs 1310 tests / 16199
    assertions (phpstan L5 clean; smoke exit 0). Stale scratch
    `phpunit.verify.xml` (excluded a then-WIP bridge test) removed.
- **Wave D — client-in bridging seam + bake:**
  `tgweb-patches/0001-getdc-host-override.patch` + `build-tgweb.sh` shipped
  the `getDC()`/endpoint hook + bake path. The server-side client-in bridge
  is LANDED (2026-09-21, `8c9f1a6e` + `RelayFactory::bridgeFor()`):
  `RelayFactory::bridgeFor($ctx)` returns a `RelayFrameDialBridge` whose
  `surface()` is an `EncryptedConnection` lazily seated (via
  `RelayFrameDialBridge::lazy()`) on the SAME vault account scope
  `forAccount()`/`terminalFor()` resolve — building it never reads the vault,
  decodes a session string, or dials; `swapScopeResolver()` re-seats the same
  bridge on another account behind the ticket. tgweb-patches README's stale
  "Wave C terminus NOT landed" ruling refreshed to reflect the landed seam;
  the JSON-wire 0002 design stays permanently shelved (no invented formats).
  Remaining is ONLY the actual dist rebuild (bake), which is a live opt-in
  gate requiring real `TELEGRAM_API_ID`/`HASH` build env + harness
  verification — never faked, never part of CI.
  The harness app (`teleframe-app`, a real Laravel install consuming this
  engine via path-repo) gained the client-in seam 2026-09-21:
  `GET /teleframe/relay/bridge` → `RelayBridgeController` builds
  `RelayFrameDialBridge::lazy()` per config daemon account and returns
  `{ok, account_id, dc_id, bridge:'seated', dialed:false}` — identity-only,
  no session decode, zero dialing, proven by `RelayBridgeTest` (Feature).
  The LIVE dial proof (a baked tgweb client actually connecting through the
  relay) is an explicit user-opt-in step against the real harness; it is
  never faked and never part of CI.
- **Wave E — presence/switch UX (LANDED 2026-09-21):** the presence feed
  plumbing + account switch landed:
  - `PresenceFeed` (`src/Teleframe/Realtime/`) — deterministic, at-most-once
    announce: EVERY announce() publishes the registry's current status
    (`online=false` when no session) onto `account:{id}:updates`; failures
    are logged + dropped, never thrown (mirrors
    `UpdateStoredCentrifugoListener`). Plain PHP, injected bridge + registry,
    no credentials in the payload.
  - `RelayPresenceController` fans every `show`/`touch` out through the feed,
    resolved from the container ONLY when the realtime bridge is bound (hosts
    without one stay silent). Not a method dependency — Laravel treats a
    class-typed parameter with a default value as never-resolve, so the
    optional feed is pulled from the container in the method body.
  - `RelayAccountsCatalog` (`src/Teleframe/Control/`) — "which of MY relayed
    accounts are live right now and what are they": registry `active()` +
    injected label/dc resolver (Eloquent row, cache, ...); entries carry no
    session strings; plain PHP.
  - `RelayActiveAccount` (`src/Laravel/Services/`) — renders ONE vault account
    ACTIVE for the relay: `switchTo()` persists the opaque context under the
    fixed key `relay:active:account` (never the session string) and returns a
    fresh fully-lazy `RelayTerminal` (`RelayFactory::terminalFor()`, no dial);
    `current()` reads the persisted context back.
  - `RelaySwitchController` (`POST accounts/{id}/switch`, route
    `teleframe.accounts.switch`) — tenant-scoped exactly like the ticket
    seam: 404 foreign/unknown account, 401 unauth, 422 sessionless.
    Multi-account switching = swap the scope resolver behind the ticket.
  - Gates: full `composer verify` runs 1335 tests / 16294 assertions (phpstan
    L5 clean; smoke exit 0).

## Constraints

- Zero regex in `src/Core` + `src/Teleframe/Handler` only; `src/Teleframe/Control`
  follows the same zero-regex discipline.
- Session strings + tickets are credentials: never committed, never logged,
  never in JSON payloads (Wave A tests assert this).
- `tgweb/` stays gitignored; tracked artifacts are `bin/build-tgweb.sh` +
  patch files only.
- Layer 227 wire vs 229 schema gap stays intentional.
## Consumer / harness app — pinned so no agent ever forgets it (added 2026-09-21)

The relay's true "connect-to-our-system" client-in lives in a **separate harness
Laravel app** (NOT in this repo): `/home/me/Documents/projects/teleframe-app`.

- It is a git Laravel install consuming teleframe via **composer path-repo**
  (`"url": "/home/me/Documents/projects/teleframe"`) — wired live to this engine.
- Its `config/teleframe.php` documents the **managed-vault session** contract
  (`telegram_accounts` daemon rows resolved at runtime from `.env` session
  strings) — exactly the seam Wave C shape #2 bridges the patched client INTO.
- `.env` (with real `TELEGRAM_API_ID/HASH` + session strings) is **gitignored** —
  verified presence-only, never committed. The user states they already loaded a
  real Telegram session into it.
- GATE-REALITY: TELEGRAM_API_ID/HASH are present in the harness `.env` but NOT
  exported in the shell here, and no on-disk `.session`/`auth_key` file was found
  during recovery. So: the harness is DIALABLE via the harness app as the
  terminal, but nothing has been *dialed-without-verification* — never claim a
  live session without first dialing it against the real harness.
- SEQUENCE (next Wave C shape #2): bridge the patched client's WS/HTTP transport
  (in the harness app's Route/web seam) directly into `EncryptedConnection` with
  the managed vault session held by the harness; multi-account switching = swap
  the scope resolver behind the RelayScope ticket (the `RelayScope`/
  `RelayScopeResolver` seam this repo already ships).
