# Verbatim Goals Report — teleframe

Extracted-vs-completed ledger for the verbatim-goal chain (per
`docs/verbatim/*.md`, `docs/verbatim-coverage.md`, and the goal-swap rule
"when one goal is done you should not stop it … only change the goal and
continue"). Sources are byte-preserved in `docs/verbatim/`; this file is the
pull-out on completion status and gaps.

## Repo management / consolidation pass (2026-09-21)

Verbatim anchor (docs/verbatim.md, `## Session: repo-management-consolidation`):
“we had several crash in serveral session working in diffrent things and i need
the full repo to bbe mamanged again and makes it sstatus and path clear pllus
soting repoot on what has been done all merged to main”.

| # | Chunk | Status |
|---|---|---|
| M1 | Audit the full repo — branches, worktrees, dangling crash-stash commits — for lost work | done ✓ — 26 branches, all fully merged into `main` (0 ahead); 24 archived as `archive/2026-09-21/*` tags; 20 worktrees removed; 11 dangling WIP/stash commits forensically audited → **zero lost work** (all byte-identical to main or superseded intermediates) |
| M2 | All merged to main **and** published | done ✓ — `main` pushed to `origin/main` (was 3 commits ahead); archive tags pushed |
| M3 | Status + path made clear | done ✓ — `docs/repo-status.md` (repo shape, pre-cleanup inventory, undo/restore recipe, path map, status, path forward, hygiene rules) |
| M4 | Sorted report on what has been done | done ✓ — `docs/what-has-been-done.md` (done by layer incl. C1–C8 + S1–S11 tables, done by timeline, verification evidence, honest gaps, next steps); `verbatim-report.md` refreshed; stale claims corrected in `AGENTS.md` (artifact paths `src/Schema/…`, proxy tunneling implemented, deep MTProto PSR-3 wired) |
| M5 | Repo health gate | done ✓ — `composer verify` re-run 2026-09-21: **1335 tests / 16294 assertions / 8 skipped, PHPStan level 5 clean** |

## Control layer ("sit in the middle") — relay seam

Verbatim anchors: 2026-09-17 ("install version b of telegram in this package
and let it connect to our system so i can see the accounts in action just like
what i see in real telegram … the person can switch between them … just by
sitting in between") and 2026-09-20 tail ("the fact is we are sittign in the
middle of telegram an dowrld …").

| # | Chunk | Status |
|---|---|---|
| C1 | Obfuscated2 relay transport terminal (`RelayServer`, `RelayListener`/`RelayCommand`) | done ✓ `c8fd1d38` |
| C2 | Observe/modify/filter onion + per-account lazy `AccountRelay` (`RelayFilter`/`RelayPipeline`) | done ✓ |
| C3 | Update-stream bridge (bus → INBOUND relay message; `AccountUpdateStream`) | done ✓ |
| C4 | Wave-C shape #2 — client-in terminus (`RelayTerminal` + `RelayFrameDialBridge`) | done ✓ `8c9f1a6e` |
| C5 | Multi-account = swap the scope resolver behind the ticket (`RelayFactory::terminalFor` shares one lazy resolver) | done ✓ `8c9f1a6e` |
| C6 | Client-in harness connective (`RelayPresenceController`, tgweb getDC hook, bridgeFor lazy seam) | done ✓ `531c6a23` / `8c9f1a6e` + Wave E |
| C7 | Wave D — live bake + second tgweb patch (needs `TELEGRAM_API_ID`/`HASH` build env) | **pending — live-gated, opt-in** |
| C8 | Wave E — presence-switch UX | done ✓ (this wave) |

## Storage directive (2026-09-20, ~14:30 UTC)

Verbatim anchor: "a thing i forgot … archive view of snapshot-06-09 … store it
somewhere that i can retrive it later … made in the telegram app …".

| # | Chunk | Status |
|---|---|---|
| S1–S11 | Backup→Store archiving, per-file seal, media hash index, channel registry, MinIO hot cache, `TStore` facade, 4 GiB chunk manager, upload queue, Temporal schedules, single-shot substrate | done ✓ W1–W9 |

## Completed (Wave E detail)

- Presence feed plumbing: `Realtime\PresenceFeed` reads `RelaySessionRegistry`
  and publishes the account's online/offline state onto its Centrifugo
  `account:{id}:updates` channel via the injected `CentrifugoBridge`; the
  dashboard presence endpoints fan their status out through it. Bound in the
  service provider only when `teleframe.realtime.url` is configured (absent
  host = silent, byte-for-byte).
- Account-switch UX: `POST accounts/{id}/switch` → `RelaySwitchController`
  renders the tenant-scoped vault account ACTIVE via `Laravel\Services\RelayActiveAccount`
  (opaque `relay:active:account` PSR-16 key, never a session string) and
  returns a fresh `RelayFactory::terminalFor()` terminal — fully lazy, no
  vault read, no client build, no dial. Switch menu data via
  `Control\RelayAccountsCatalog` (live sessions + identity, no session strings).
- Client-in connective (same wave): `RelayFrameDialBridge::lazy()` + 
  `RelayFactory::bridgeFor()` — a bridge surfaces an `EncryptedConnection`
  lazily seated on the SAME scope the onion/terminal resolve; the ctor-seated
  pair is only the fixture/test shape. `swapScopeResolver()` re-seats a bridge
  on another account on next use.

## Gaps / not done (honest)

- **C7 Wave D is DONE (2026-09-21) — live, never faked.** Operator directive
  ("harness app usable, NO guard") + harness `.env` credentials enabled the
  real-harness bake:
  - Anonymous dial OK: `teleframe:doctor --dc=2` → handshake + `getNearestDc`
    149.154.167.51:443, "This DC 2, nearest DC 2", exit 0.
  - Authorized dial OK (twice): `users.getFullUser` w/ `inputUserSelf` from
    the vault session returns the account's own identity — **id 1724372757,
    first_name Ana, username @ShareYourLinkManager, phone 18283950161,
    self:1** — via the seed path (`TF_SEED_ACCOUNT_SESSION`) and the daemon
    path (`base64_decode(TELEGRAM_SESSION_1)`, exactly as
    `config/teleframe.php` consumes it). Layer-227 wire → real Telegram DC,
    live authorized RPC.
  - Production relay seam exercised: `RelaySessionResolver` (constructor
    callables, no Laravel) → `RelayFactory::forAccount` →
    `AccountRelay::scope` → `RelayFrameDialBridge::lazy` → `lease()` dc=1 /
    userId=1724372757, `surface()` a real `EncryptedConnection`. Driving the
    scoped client produces the OUTBOUND relay envelope (request shape) — the
    "sit in the middle" transport-terminal dispatch, exactly per design.
  - Harness HTTP seams: `GET /teleframe/relay/bridge` → 200
    `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`
    (lazy seat, no session strings leak); `GET /tg` → 200 telegram-tt HTML
    5890 B; `GET /tg/assets/index-DrltBYKl.js` → 200 real Vite bundle;
    `tgweb/dist` integrity 30/30 referenced assets present (787 892 B), no
    broken refs, build 2026-09-18 16:54:53 +0200.
- **REAL ACCOUNT ACTION (2026-09-21, visible end-to-end).** The vault account
  acted in real Telegram through the engine, and its action is verifiable by
  read-back:
  - `messages.sendMessage` to `inputPeerSelf` (Saved Messages) over the live
    Layer-227 wire via `TeleframeClient::fromSession` + `mtproto->live()`:
    **message_id=101074, peer=self, elapsed=406ms, exit 0**.
  - `messages.getHistory` read-back (same live session) shows the account's
    real Saved Messages, **#1 id=101074 `message | ping`** — OUR message, top
    of the real Telegram chat, before the account's own prior messages.
    This is the verbatim "accounts in action just like what i see in real
    telegram" at the message level: the engine sent AND the engine read a real
    Telegram message from a real managed-vault account.
  - Plain-PHP chain (no Laravel boot): `EnvFile::read` → `fromSession($session,
    $apiId, $apiHash)` → `$scope->mtproto->live()` → `sendMessage` /
    `call('messages.getHistory', …)` — the `->live()` flag is load-bearing
    (`TeleframeClient::user()` omits it).
- **BROWSER-VISIBLE GAP (honest, 2026-09-21): the /tg web client does NOT yet
  log into the vault session as-shipped.** Root cause, traced with file:line:
  (1) the served `tgweb/dist` bundle is **stock telegram-tt** — `getDC`/
  `getWebSocketLink` patches (tgweb-patches) are NOT baked; it dials
  `wss://zwsN.web.telegram.org` and asks for its own QR/phone login;
  (2) `/apiws` is a **pure obfuscated2 byte-proxy** (`teleframe:relay
  --socket=websocket` → `WebSocketRelayServer`, `RelayCommand.php:163-172`) —
  it does NOT terminate into the vault scope; `RelaySessionResolver` +
  `RelayFactory::bridgeFor` (the REAL vault-scope seam) are unwired to any
  socket. **Build path to close it:** rebake tgweb with
  `TELEGRAM_WEB_LIVE_ENDPOINT='wss://127.0.0.1:8765/apiws'`, then implement a
  `/apiws`-server that pumps WS binary frames into
  `RelayFrameDialBridge::lazy(fn() => bridgeFor(RelayContext(1,1))->scope())`.
  Until that lands, the browser client is stock (login screen), and no
  encoder/terminal fakes this — the gap is real and documented.
- **RELAY TERMINAL SHIPPED END-TO-END (2026-09-21): a browser-shaped client now
  carries real MTProto through OUR relay to real Telegram.** Sequence of
  verified, never-faked proof steps:
  1. **Rebake baked OUR endpoint.** `tgweb/.env.production`
     (`TELEGRAM_WEB_LIVE_ENDPOINT=ws://127.0.0.1:8766/apiws`, api_id 2421776 +
     hash 32 chars) → `npm run build:production` → dist worker
     `worker-CjYj1bZI.js` now inlines the getDC/getWebSocketLink override
     (`globalThis.TELEGRAM_WEB_LIVE_ENDPOINT` runtime override, else the baked
     endpoint) and the api creds; the public `zwsN.web.telegram.org` table
     remains only as a fallback branch. `bin/build-tgweb.sh` fixed: it ran
     `npm run build` (no such script — vite uses `build:production`); the
     `.env.production` FILES are read by `loadEnv` (the earlier
     process.env-only rebake baked nothing).
  2. **The relay daemon speaks the browser leg.** `teleframe:relay
     --socket=websocket` (`WebSocketRelayServer`, ports from
     `config: teleframe.relay.accounts`, upstream = real DC IP
     `149.154.175.53:443`) shows `account 1 .. dc1 websocket listener
     127.0.0.1:8766 upstream 149.154.175.53:443`. RFC6455 opening verified:
     `HTTP/1.1 101 Switching Protocols` + `Sec-WebSocket-Protocol: binary`
     echo (browser clients hard-require the echo).
  3. **Genuine obfuscated2 client through the relay → resPQ from the real DC
     (exit 0).** A client built with the engine's own `Obfuscated2Cipher`
     (valid 64-byte header, abridged tag, dc=1), CMS frame, engine-built
     `ReqPqMulti` envelope (`PacketCodec::generateMessageId` +
     `FrameCodec::wrapAbridgedPayload` + `TLEncoder`) was pumped through
     `ws://127.0.0.1:8766/apiws`; the relay terminated the obfuscation,
     forwarded plain abridged upstream, and Telegram's `resPQ`
     (constructor 0x05162463) came back and decrypted correctly on the
     to-client side. Before the fix, the relay forwarded the decrypted frame
     WITHOUT the abridged init byte and upstream returned nothing (the plain
     transport needs a lone `0xef`, `FrameCodec::writeInit` parity); the
     upstream resolver in `RelayCommand` (+ the default resolvers in
     `RelayServer`/`WebSocketRelayServer`) now writes `\xef` on connect —
     proven against 149.154.175.53 AND 149.154.167.51 (both answered
     `resPQ 0x05162463` plain, engine-framed).
  4. **Honest remaining browser leg:** the re-baked client still uses STOCK
     telegram-tt auth — after connecting through OUR relay it asks the human
     for QR/phone login (session injection is the documented future
     vault-scope terminal). So "the account renders in the browser" is one
     human QR scan away on a REAL path we now own: dial → OUR 8766 terminal →
     real DC handshake — not stock zws anymore.
- Proxy tunneling for `StreamSocket` is **implemented** (SOCKS5 + HTTP CONNECT,
  09-16/18; the old "inert @todo" line was stale — corrected 2026-09-21).
- Deep MTProto transport internals are **PSR-3 wired** (09-16): `Client`,
  `EncryptedConnection`/`PlainConnection`, `StreamSocket`, `FrameCodec`,
  `AuthKeyFactory` accept an optional `LoggerInterface` (former "next extension
  point" line was stale — corrected 2026-09-21).

## Verification evidence

- `composer verify` green on this wave: **1335 tests / 16294 assertions /
  8 skipped**; PHPStan level 5 **526 files, no errors**; regeneration
  idempotence passes.
- `php bin/standalone-smoke.php` exit 0, **45 checks** incl.
  `RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving
  the vault` and `RelayFrameDialBridge constructs + seats a pump without
  dialing`.