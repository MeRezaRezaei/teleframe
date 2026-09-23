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

## Cycles 3-5 status (2026-09-22)

The company-account lane (Cycle 4) and its numbered execution list (Cycle 5)
were audited as of 2026-09-22. Shipped: the singleton-handler constraint, the
programmatic observe/ignore surface, the account/bot lifecycle hot events +
`tf_accounts` registry, and the Redis-two reload seam (unit-proven). The
Cycle-3 browser-render E2E is **server-proven** but the human-in-the-browser
render/switch check remains open; two Cycle-4/5 gaps are honest and
deliberately un-blocked: the daemon live re-seat (a documented `@todo`) and a
LIVE (not unit) Redis-two reload proof. `docs/verbatim.md`'s 2026-09-22 index
row (1 session · 2 entries) is consistent and was left untouched — Cycles 3-5
added no new verbatim entries.

- **Browser-render E2E (Cycle 3): server-proven; browser render still open.**
  `docs/evidence/2026-09-22-cycle3-e2e.md` (operator-restarted stack):
  `/tg` → 200 on 8765 with the vault RSA + `ws://127.0.0.1:8767/apiws` baked
  into the served body (dist worker `worker-DkRy9E7g.js`); bridge API →
  `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`;
  8767 vault-terminal answered a genuine engine-built obfuscated2 client with
  `resPQ 0x05162463` carrying fingerprint `7cdc937b43f4e7a3` (exit 0).
  Remaining (only provable in a browser, not via curl): `/tg` renders a real
  vault account's chats with NO stock QR/phone login, and
  `POST accounts/{id}/switch` re-seats the terminal (generation bump) with the
  switch menu following. Optional live-gated `VaultTerminalLiveTest` (skips by
  default) exists.
- **Singleton + observe/ignore + account lifecycle: shipped.** The
  singleton-handler constraint is met — `HandlerRegistry::instance()` is the
  one table per process, the Laravel binding delegates, and late
  `on()`/`onMessage()` registrations are hot (dispatch reads the table live).
  `Teleframe::observe()` / `ignore()` (§6) + `tests/Handler/ObserveApiTest.php`
  (7 tests). Account lifecycle shipped: `tf_accounts` registry + `TfAccount`
  model (+ migration `2026_09_22_000100_create_tf_accounts_table.php`,
  `session_ref` opaque — never a session string) + `AccountLifecycleObserver`
  dispatching `AccountAdded` / `AccountRemoved` / `BotAdded` and publishing the
  best-effort `tg:bus:reload` kind `'accounts'` payload (wired model-side via
  `booted()`, no provider registration). Seam tests:
  `tests/Control/AccountLifecycleObserverTest.php`,
  `tests/Laravel/Models/TfAccountTest.php`. Gates green (composer verify 1367,
  smoke exit 0).
- **Redis-two reload: seam-proven (unit); live harness available.** The
  "two redis" hot-reload layer from the 2026-09-14 verbatim is tracked:
  `UpdateRouter` answers cache-first from `tg:routing:rules:{account}` (DB
  source-of-truth fallback); `RoutingSettingsObserver` refreshes the cache,
  dispatches `RoutingSettingsChanged`, and publishes kind `'routing'` on
  `tg:bus:reload`; `RoutingEventGateway` emits `UpdateStored` only for
  `act_on` peers. The daemon ingest seam (`MirrorIngesterFactory`) is proven to
  answer from that cache and to flip on `refresh()` with zero restart —
  `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php` (2 tests / 11
  assertions, ArrayRedis double). A LIVE operator-level proof (Cycle-5 item 3:
  toggle a peer `store_only`↔`act_on` and watch the event stream switch) IS
  exercised: `tests/Ingest/HotReloadLiveTest.php` (live-gated,
  `TF_REDIS_TWO_LIVE=1`) + the plain-PHP harness
  `bin/live-hot-reload-proof.php` both PASS 15 assertions against real Redis —
  seed `act_on` → observer refreshes `tg:routing:rules:999999001` → flip row
  to `store_only` → the SAME built router instance answers store_only with
  zero restart; dedicated hash cleaned post-run (see
  `docs/evidence/2026-09-22-redis-two-live-proof.md`).
- **Daemon re-seat: DONE — Cycle-5 item 1 shipped.** `Daemon` now holds a
  MUTABLE seat set keyed by `account_id` (`src/Teleframe/Daemon/Daemon.php`):
  `seat()` (no-op on re-seat = no reconnect), `unseat()`, `seatedIds()`,
  `onLoop()` rotation-top handler. `DaemonCommand` owns `buildDaemon`,
  `workerFactory → seatWorker`, `armReloadWatch()`/`noteReloadPayload()`
  (kind `'accounts'`, `JSON_THROW_ON_ERROR`), and `reseatAccounts()` — per
  rotation the registry (`tf_accounts` enabled rows, config-seed fallback) is
  diffed via the pure `planReseat` and workers are seated/stopped WITHOUT
  restart. The `WORKER_FACTORY_KEY` (`teleclient.daemon.worker-factory`)
  container seam stays fixed (hard rule). `tests/Control/DaemonLiveReseatTest.php`
  6 tests cover the loop (registry add+remove → seat/stop, stable account kept
  exactly once), reload payload filtering, unmigrated-registry → config seed.
Remaining `@todo`: `session_ref → SessionData` resolver (never a session
   string) — registry rows without seed credentials are warned + skipped until
   it lands.
- **Daemon auto-registration + resolver: DONE (2026-09-23).** The `@todo`
  above is resolved. `DaemonCommand::resolveAccounts` now dials registry-only
  rows through the `SESSION_RESOLVER_KEY` seam (`session_ref → SessionData`,
  memoized per ref/process — never a session string); fresh seats fire
  `AccountAdded`/`BotAdded`, unseats `AccountRemoved` (guarded — a failing
  listener never kills the loop). New `ROUTE_SEEDER_KEY` seam, default
  `AccountRouteSeeder`, pre-seeds the catch-all (0,0) `store_only` rule +
  Redis-2 refresh on seat and forgets the hot cache on unseat;
  `UpdateRouter::mode()` falls back to that account-wide rule (exact-peer
  first, no-rule → store_only; `explicitMode()` untouched). Proof:
  `tests/Control/DaemonAutoRegistrationTest.php` (2 tests) —
  discovery seat/unseat diff, resolver answer, `AccountAdded`/`BotAdded` fire
  with kind/label, seeded DB row + `routing` reload, `mode()` answering, cache
  forgotten on removal, boot-seated accounts untouched. Gates: `tests/Control/`
  15/95 OK, phpstan 0, smoke 0.

## Cycles 4/6 completion status (2026-09-23)

- **Cycle 6 — Laravel-session read-only scoping: DONE.** Enforcement at the
  HOST boundary, not in client internals: `Laravel\Services\ReadOnlyVaultDispatch`
  (invokable `(string,array):array`) wraps the inner closure of
  `RelayVaultTerminalFactory::dispatch()` when a `ReadOnlyScope` is injected;
  scope consulted per RPC; refusal = `rpc_error` 400 `READONLY_SCOPE_FORBIDDEN`.
  Allow-list is zero-regex exact/prefix (`help.*`, `updates.*`, `contacts.get*`,
  `channels.get*`, `photos.get*`, `auth.export*` + exact reads); anything not
  listed is refused; `contacts.*` narrowed to read shapes. Flag path:
  `tg.readonly` middleware (`telegramWeb` macro + `DashboardRoutes` control
  group) → `ReadOnlyScope::begin()` frame on the shared singleton (guard via
  injected auth callable, never a concrete user model) → seam consults per RPC;
  `terminate()` closes the frame; no frame = zero-cost pass-through (standalone
  unchanged). Proof: `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php`
  (10 tests / 29 assertions). Docs `docs/handlers.md` §8. Gates: phpunit OK,
  phpstan 0, smoke 0.
- **Independent double check (2026-09-23): ledger accurate.** An adversarial
  goal-verify-style subagent re-checked every new claim in the tree (seam
  presence, rpc_error shape, zero-regex, no `@generated` edits, no `tgweb/dist`
  rebuild, no new credentials) and re-ran the gates: phpunit
  `OK (12 tests, 57 assertions)`, `composer stan` `[OK] No errors`,
  `php bin/standalone-smoke.php` exit 0 (incl. 3 new ReadOnly checks). Verdict:
  no discrepancies.
- **Loop status: stop condition reached.** Three consecutive goal-extraction
  rounds (2026-09-23) returned no new verbatim goal (287 entries scanned); the
  verbatim-vs-reality double check passed. No Cycle 7 proposed. Open tracked
  items are unchanged and explicit: Cycle 3 `/tg` browser-VISIBLE render +
  `accounts/{id}/switch` re-seat (human-in-browser step; wire + server side
  fully proven), Cycle 4 main-goal operator-level live toggle proof (the
  underlying live Redis-two proof PASSed — Cycle-5 item 3).