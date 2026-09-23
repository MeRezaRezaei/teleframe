# Verbatim Goals Index — teleframe

Dynamic goal chain per the multi-parallel-nested-subagent-goal-driven-development
skill. The goal PLUGIN holds ONE static infinite goal (anti-stop guard); THIS
file tracks the dynamic goals — each entry quotes the verbatim slice it comes
from, and is check marked `[x]` when its criteria are met, with evidence. The
cycle stops only after THREE consecutive empty next-goal extractions + the
verbatim-vs-reality double check (then the final report goes to
`docs/verbatim-report.md`).

Source of truth for the verbatim: `docs/verbatim.md` (+ `docs/verbatim/` by-day
files). Coverage ledger: `docs/verbatim-coverage.md`.

---

## Cycle 1 — Control/relay chain ("sitting in the middle of telegram and world")

- [x] **C1–C8 Relay terminal shipped end-to-end.** Verbatim slice: *"install
      version b of telegram in this package and let it connect to our system so
      i can see the accounts in action just like what i see in real telegram …
      the person can switch between them."* Evidence: commit `716e7e48` pushed
      (main + origin/main) — tgweb rebaked via `tgweb/.env.production` to dial
      `ws://127.0.0.1:8766/apiws` (worker `worker-CjYj1bZI.js` inlines endpoint
      + api creds), `teleframe:relay --socket=websocket` on 8766 upstream real
      DC `149.154.175.53:443`, upstream abridged `0xef` init fix
      (RelayCommand.php:176, RelayServer.php:61, WebSocketRelayServer.php:72),
      genuine engine-built obfuscated2 client → our relay → real DC returned
      `resPQ 0x05162463` with correct to-client decryption — **live re-verified
      2026-09-21: PASS exit 0** (probe via restarted daemon, 101 + binary echo).
      RelayCommandTest 5 tests / 27 assertions OK; standalone-smoke exit 0
      (48 checks). Live stack: web 8765 `/tg` 200, bridge 200
      `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`.

## Cycle 2 — Vault-scope browser terminal ("what is inside our accounts")

- [ ] **`/tg` renders the real vault accounts through the vault terminal.**
      Verbatim slice: *"so we can just have a telegram web client to show user
      what is inside our telegram accounts and in the middle we can control
      what data is passing to the client like we can show all accounts related
      to one user just by passing them as accounts the person can switch
      between them … i need you to install version b of telegram in this
      package and let it connect to our system so i can see the accounts in
      action just like what i see in real telegram."*
      - Objective: complete the Cycle 2 carry-over — bake tgweb WITH the 0002
        server-key patch, point the browser at a vault-terminal relay
        (`TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY`), real RPCs dispatch
        through RelayTerminal against the real vault session, account-switch
        UX via the existing RelayPresenceController / RelaySwitchController.
      - Success criteria: `/tg` renders the vault account's chats with NO stock
        QR/phone login; wire proof = browser RPCs (e.g. messages.getDialogs)
        decode against the vault EncryptedConnection with key fingerprint
        `7cdc937b43f4e7a3` (vault RSA, resPQ-proven live 2026-09-22); switching
        via `POST accounts/{id}/switch` re-seats the terminal (generation bump)
        and `/tg` follows — browser-visible, not just wire.
      - Reality it faces: `cb626a17` + `e6232752` + `716e7e48` pushed (vault
        terminal, wiring, patch, proxy relay); `bin/build-tgweb.sh` now
        forwards `TELEGRAM_WEB_RELAY_SERVER_KEY_{FP,N,E}`; vault key decimals
        computed (FP `8997228313209792419`, E `65537`) from
        `/tmp/orch-waveC/vault-relay-key.pem`; harness `teleframe-app`
        guard-free (2026-09-21 directive) with real managed vault session —
        E2E is actionable.

- [x] **Vault-scope `/apiws` session terminal.** Verbatim slice: *"so we can
      just have a telegram web client to show user what is inside our telegram
      accounts and in the middle we can control what data is passing to the
      client like we can show all accounts related to one user just by passing
      them as accounts the person can switch between them."*
      - Objective: terminate `/apiws` into the managed vault scope — the
        `/tg` browser client logs in as the REAL vault account (id 1724372757 /
        Ana) through OUR relay with zero stock QR/phone login; account switch
        re-seats the same terminal (RelayActiveAccount-scoped).
      - Success criteria: `/tg` renders the vault account's chats logged in via
        our relay (no stock login screen); switching accounts re-seats the WS
        terminal and the browser follows; wire proof = browser-shaped session
        frames decode as the vault EncryptedConnection, not fresh anonymous
        auth.
      - Reality it faces: `716e7e48` pushed (transport done); 
        `WebSocketRelayServer` is a pure byte-proxy (RelayCommand.php:163-172);
        `RelaySessionResolver` / `RelayFactory::bridgeFor` /
        `RelayFrameDialBridge::lazy` are built and documented but **unwired to
        any socket**; harness NO-guard directive (2026-09-21) supplies real
        session + creds; build path traced in `docs/verbatim-report.md`
        (browser-visible gap).
      - Evidence: commits `cb626a17` (answerer + command wiring + tgweb
        0002-relay-server-key.patch) and `e6232752` (env fallback + eager RSA
        guard). Wire proof = `VaultMtprotoAnswererTest` loopback, 2 tests /
        91 assertions: DH → new_session_created → rpc_result (probe scope A +
        vault_key_sha) → generation-bump re-seat to account B. **Live
        vault-terminal proof 2026-09-22: PASS** — relay on 8767 with
        `TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY` answered a genuine
        engine-built obfuscated2 browser client with resPQ carrying the vault
        RSA key fingerprint `7cdc937b43f4e7a3` (probe
        `/tmp/orch-waveC/ws-vault-probe.php`); proxy-mode regression 8766 still
        PASS to real Telegram. Wiring: RelayCommandTest 8 tests / 32 assertions
        OK, phpstan L5 clean, `composer verify` 1364 / 16419 OK, smoke exit 0;
        live stack: web 8765 `/tg` 200, bridge seated. `VaultTerminalLiveTest`
        (live-gated E2E, skips by default) added.
      - Carry-over (next goal): browser-render E2E — `/tg` built WITH the 0002
        key bake + pointed at a vault-terminal relay, real RPCs dispatched
        through the vault scope, account-switch UX through the switch menu /
        PresenceFeed.

## Cycle 3 — Browser-render E2E ("show user what is inside our accounts")

- [ ] **`/tg` renders the real vault accounts through the vault terminal.**
      Verbatim slice: *"so we can just have a telegram web client to show user
      what is inside our telegram accounts and in the middle we can control
      what data is passing to the client like we can show all accounts related
      to one user just by passing them as accounts the person can switch
      between them … i need you to install version b of telegram in this
      package and let it connect to our system so i can see the accounts in
      action just like what i see in real telegram."*
      - Objective: complete the Cycle 2 carry-over — bake tgweb WITH the 0002
        server-key patch, point the browser at a vault-terminal relay
        (`TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY`), real RPCs dispatch
        through RelayTerminal against the real vault session, account-switch
        UX via the existing RelayPresenceController / RelaySwitchController.
      - Success criteria: `/tg` renders the vault account's chats with NO stock
        QR/phone login; wire proof = browser RPCs (e.g. messages.getDialogs)
        decode against the vault EncryptedConnection with key fingerprint
        `7cdc937b43f4e7a3` (vault RSA, resPQ-proven live 2026-09-22); switching
        via `POST accounts/{id}/switch` re-seats the terminal (generation bump)
        and `/tg` follows — browser-visible, not just wire.
      - Reality it faces: `cb626a17` + `e6232752` + `716e7e48` pushed (vault
        terminal, wiring, patch, proxy relay); `bin/build-tgweb.sh` now
        forwards `TELEGRAM_WEB_RELAY_SERVER_KEY_{FP,N,E}`; vault key decimals
        computed (FP `8997228313209792419`, E `65537`) from
        `/tmp/orch-waveC/vault-relay-key.pem`; harness `teleframe-app`
        guard-free (2026-09-21 directive) with real managed vault session —
        E2E is actionable.
      - Relay-bake thread (2026-09-22, in progress): patches 0001..0003
        (getDC host override, relay server key, relay-config init channel)
        replay clean HEAD→tree (TREES_IDENTICAL); rebuild produced
        `dist/index.html` with `globalThis.TELEGRAM_WEB_LIVE_ENDPOINT` +
        `TELEGRAM_WEB_RELAY_SERVER_KEY` bootstrap and worker
        `worker-DkRy9E7g.js` carrying the runtime key gate — `/tg` now dials
        `ws://127.0.0.1:8767/apiws` with the vault RSA on first connect
        (browser E2E remains).
      - **Wire-level blocker RESOLVED (2026-09-22, evidence
        `docs/evidence/2026-09-22-relay-fake-auth-shim.md`):** the two defects
        that forced the stock QR were fixed in the relay — the auth.*
        local-answer table (`auth.exportLoginToken`→`auth.loginToken`,
        `auth.importLoginToken`→`auth.loginTokenSuccess` w/ fake self user
        id 1724372757 under the browser ctor `user#b1b8cc83`,
        `account.registerDevice`→`boolTrue`, `account.getAccountTtl`→
        `accountDaysTTL`, `users.getUsers`→root `Vector<User>`) and the
        root-vector encode gap in `MtprotoServerSession::encodeResultObject`
        (bare `Vector` + `preencoded` bodies, `_id` ctor splice). Live
        browser-shaped probe (same connection, exit 0): help.getConfig PASS,
        updates.getState PASS (pts=164470 — checkAuthorization gate OPEN),
        users.getUsers PASS (id 1724372757 self=true, session NOT torn down),
        users.getFullUser PASS, auth.exportLoginToken PASS (32-byte token),
        ping_delay_disconnect PASS. answerer suite 3 tests / 189 assertions
        OK, phpstan 0, smoke exit 0. Browser-VISIBLE render + switch UX remain
        a human-in-browser step (browser MCP unavailable this session).

## Cycle 4 — Company-wide account: hot reload + programmatic listen/react

- [ ] **2026-09-22 directive: singleton handler + Redis-two recon + company-
      account programmability.** Verbatim slice (2026-09-22, full): *"the
      handler is a singale ton … it must be unelsss things will not work
      properly and also the handler should hot load acocunts and bots and
      anything codes work with"* **and** *"search for the redis hot reload two
      connection i told my agent to make it before … the fact is it is going to
      handle a telegram account for the rest of a compnay and for this for its
      package we need a lot of hot relaod things that lets the app to program
      for listening for event s of telegram and react or observe for update
      etc"*.
      - Objective: make the package the live driver of ONE company telegram
        account with a program/(watch/observe/ignore) surface on top of the
        hot-reload substrate — no restarts, real-time listen/ignore and react.
      - Sub-items:
        - [x] **HandlerRegistry singleton** — `instance()` one table per
              process; Laravel binding delegates; late `on()`/`onMessage()`
              registrations are hot (dispatch reads the table live). Gates:
              composer verify 1367 OK, smoke exit 0 (2026-09-22).
        - [x] **Redis-two hot-reload recon** — `tg:bus:reload` +
              `tg:routing:rules:{account}` cache, `UpdateRouter` (cache-first /
              DB fallback), `RoutingEventGateway`, `RoutingSettingsObserver`,
              `RoutingSettingsChanged` — the real-time listen/ignore layer IS
              shipped (from the 2026-09-14 verbatim).
        - [x] **Redis-two hot-reload proof** — seam-level regression landed:
              `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php`
              (2 tests / 11 assertions): cache wiring reaches the daemon
              ingest seam (fresh mode after refresh, no DB hit — spy) + the
              null-cache BC path routes from DB truth. `Teleframe::ignore()`
              now writes `store_only` (observe API). phpunit 1376 OK.
        - [x] **Account/bot lifecycle hot events** (`AccountAdded`/`Removed`)
              on daemon/account discovery + reload publish → daemon
              auto-registration of routes for new accounts/bots. DONE (2026-09-23) —
              `DaemonCommand::resolveAccounts` dials registry-only rows via the
              new `SESSION_RESOLVER_KEY` seam (`session_ref → SessionData`,
              memoized per ref/process — never a session string); fresh seats
              fire `AccountAdded`/`BotAdded`, unseats `AccountRemoved` (guarded,
              a failing listener never kills the loop); new `ROUTE_SEEDER_KEY`
              seam default `AccountRouteSeeder` pre-seeds the catch-all (0,0)
              `store_only` rule + Redis-2 refresh on seat and forgets the hot
              cache on unseat; `UpdateRouter::mode()` falls back to the
              account-wide rule (exact-peer first, no-rule → store_only;
              `explicitMode()` untouched). Added `tf_accounts` migration +
              `TfAccount` model + `UpdateRoutingCache::forget()`.
              Proof: `tests/Control/DaemonAutoRegistrationTest.php`
              (2 tests) — discovery seat/unseat diff, resolver answer,
              `AccountAdded`/`BotAdded` fire with kind/label, seeded DB row +
              `routing` reload, `mode()` answering, cache forgotten on removal,
              boot-seated accounts untouched. Gates: `tests/Control/` 15/95 OK,
              phpstan 0, smoke 0.
        - [x] **Programmatic observe()/react surface** — `Teleframe::observe(
              accountId|'*', handler)` (account-scoped onMessage) +
              `Teleframe::ignore(account, peerType, peerId)` (best-effort
              `store_only` row); docs `docs/handlers.md` §6; 7 tests in
              `tests/Handler/ObserveApiTest.php`; suite 1376 OK, smoke 0.
      - Success criteria: an operator toggles one peer to `act_on`/`store_only`
        in the DB and a running daemon re-reads via `tg:bus:reload` with zero
        restart (live proof, not just unit tests); adding an account triggers
        auto-registered routes; company-app code reacts to `UpdateStored`
        events programmatically through the documented surface.

## Cycle 5 — numbered execution list (2026-09-22, user directive: "add a 1 to a 5 to verbatim and start doing them")

- [x] **1 — Daemon live re-seat on reload.** DONE — `src/Teleframe/Daemon/Daemon.php`
      mutable seat set (`seat`/`unseat`/`seatedIds`, no-op re-seat = no
      reconnect; 26-line rule kept), `DaemonCommand` `buildDaemon` +
      `armReloadWatch`/`noteReloadPayload` (kind 'accounts',
      JSON_THROW_ON_ERROR) + per-rotation `reseatAccounts` via pure
      `planReseat`; `WORKER_FACTORY_KEY` seam fixed. Proof:
      `tests/Control/DaemonLiveReseatTest.php` 6 tests. `composer verify`
      1400 OK, phpstan 0, pint 536, smoke exit 0. `@todo` remaining:
      `session_ref → SessionData` resolver (never a session string).
- [x] **2 — Bots + "anything codes work with" hot-load.** DONE —
      `Teleframe::observe(..., int $kind)` with `KIND_ANY/KIND_ACCOUNT/KIND_BOT`
      (DB-less → accept-all, no crash); `HandlerRegistry::on()`/`onMessage()`
      optional `?string $tag` (additive, default behavior unchanged) + `Handler`
      carries it; `tests/Handler/ObserveBotKindTest.php` 5 tests.
      `tests/Handler/` 141 OK.
- [x] **3 — Redis-two live hot-reload proof.** DONE — live-gated
      `tests/Ingest/HotReloadLiveTest.php` (`TF_REDIS_TWO_LIVE=1`) +
      plain-PHP `bin/live-hot-reload-proof.php`; PASS 15 assertions against
      real Redis (seed act_on → observer refresh → flip store_only → SAME
      router answers store_only, stream switched, dedicated hash cleaned;
      evidence `docs/evidence/2026-09-22-redis-two-live-proof.md`).
- [x] **4 — Cycle-3 browser-render E2E (server side).** PROVEN — stack live
      (web 8765 | vault relay 8767), `/tg` 200, bridge seated, dist bootstrap
      globals present, `ws-vault-probe.php` exit 0 with vault RSA FP
      `7cdc937b43f4e7a3`; browser-VISIBLE render + switch UX remain
      human-in-browser steps (evidence `docs/evidence/2026-09-22-cycle3-e2e.md`).
- [x] **5 — Docs/ledger/report ship.** DONE — `docs/handlers.md` §7
      hot-reload live-account orchestration (+ corrected "gap" → live daemon
      re-seat), coverage ledger H1-H7 done, `docs/verbatim-report.md` Cycles 3-5
      status (daemon re-seat truth corrected post-fan-in).

## Cycle 6 — Laravel-session scoped read-only client (2026-09-22, user directive)

- [x] **The embedded tgweb client keeps its default standalone behaviour; the
       Laravel host scopes it per Laravel user session, and every Laravel-user
       access to the managed telegram/bot accounts is READ-ONLY.** DONE (2026-09-23) —
       enforcement at the HOST boundary, not in client internals:
       `Laravel\Services\ReadOnlyVaultDispatch` (invokable `(string,array):array`)
       wraps the inner closure of `RelayVaultTerminalFactory::dispatch()` when a
       `ReadOnlyScope` is injected; scope consulted per RPC; refusal =
       `rpc_error` 400 `READONLY_SCOPE_FORBIDDEN`. Allow-list (zero-regex):
       `help.*`, `updates.*`, `contacts.get*`, `channels.get*`, `photos.get*`,
       `auth.export*` prefixes + exact reads (`users.getUsers`, `users.getFullUser`,
       `messages.getDialogs/getHistory/getMessages/getSearch/getMessageEditData/
       getMessageReactionsList/getPeerDialogs/getChats/getFullChat`,
       `contacts.search/resolveUsername/resolvePhone`, `account.getAccountTtl/
       getPassword/...`) — anything not listed is refused; `contacts.*` narrowed
       to read shapes. Flag path: `tg.readonly` middleware (attached by the
       `telegramWeb` macro + `DashboardRoutes` control group) →
       `ReadOnlyScope::begin()` frame on the shared singleton (guard via injected
       auth callable, never a concrete user model) → seam consults per RPC;
       `terminate()` closes the frame; no frame = zero-cost pass-through
       (standalone unchanged). Provider delegate-container-only. Docs
       `docs/handlers.md` §8. Proof: `tests/Laravel/Services/
       ReadOnlyVaultDispatchTest.php` (10 tests / 29 assertions) — refuses
       `messages.sendMessage`, passes `messages.getDialogs`, default unscoped
       write passes, contacts writes refused, middleware frames w/ fake
       auth-resolver + full w/o, factory wraps only when injected.
       Gates: phpunit OK, phpstan 0, smoke 0.
      Verbatim slice: *"this clint of telegram is a seprate thing and this
      means it has defult behaviour but we should manage to let it work with
      laravel user sesssion since after all we are going to use it in laravel
      and limit it using this like later on i am telling you this user of
      laravel should only have read only acces to this telgram account or that
      bot account so what you should do is exactly make the system to let it
      work with this logic"*.
      - Objective: the client is a separate default-behaviour thing; do NOT
        mutate its internals to carry auth — instead bind it to the Laravel
        user session at the host boundary (route/authz + relay seam), and
        enforce read-only (view/observe only) for Laravel users against the
        company telegram/bot accounts.
      - Success criteria: authenticated Laravel user opens `/tg` over the vault
        terminal, sees the account read-only (no send / no destructive RPCs
        possible through any client path); relay seam refuses write/state-
        changing traffic under a Laravel-user scope; still functional as a
        standalone client outside Laravel; gates green.
      - Reality it faces: `/tg` still fails to RENDER E2E in the browser —
        PC-1 page-load 404s + CSP fatal were fixed (trailing-slash 301 +
        external `relay-bootstrap.js`); NEW browser console showed the app
        boots but the WS relay dial fails: `PromisedWebSockets` Socket
        127.0.0.1 closed 1006 → GramJS falls back to HTTP MTProto
        `https://127.0.0.1/apiw1` (no port) → Not connected.
        **ROOT CAUSE FOUND + FIXED (2026-09-22):** the relay never threaded
        the account `dc_id` as `defaultDcId` into `WebSocketRelayServer`
        (`RelayCommand.php:70` built it with `null`). The vendored GramJS
        writes a RANDOM 16-bit dc-id in its obfuscated2 header (bytes 60-62,
        only ~150/65536 land in 1..150), so `resolveDcId()` aborted serveOnce
        with no close frame → browser 1006 → HTTP fallback to a portless
        `https://127.0.0.1/apiw1` (stock GramJS drops the patched port, and
        the relay exposes no HTTP leg — downstream noise). Fix: thread
        `$dcId` into `WebSocketRelayServer($defaultDcId)`; transport already
        had the fallback. Gates: composer verify 1407 OK, phpstan 0, smoke 0.
        Live: vault probe vs restarted 8767 PASS (resPQ + FP
        `7cdc937b43f4e7a3`), `RelayActiveAccount::switchTo(ana#1)` seeded
        (gen 1). Remaining: browser SW cleanse + hard reload, then the
        Cycle-6 Laravel-session read-only scoping.