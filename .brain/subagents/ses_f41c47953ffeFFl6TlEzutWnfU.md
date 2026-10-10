# Subagent report `ses_f41c47953ffeFFl6TlEzutWnfU`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f41d0a883ffen5qffhDJWVPN6G`
- title: Read control-layer research subagent results (@explore subagent)
- started: 2026-09-20T09:52:47Z
- messages: 9
- tokens in/out/reasoning: 115190/10367/0

---

All three sessions located and fully extracted (no truncation — largest part is 3.5 KB). Note: the session IDs you gave are prefixes; the full IDs in this DB are suffixed (`ses_f41e30319ffezF5NrSecVBNxrg`, `ses_f41e31e99ffeuI5JHZ8V2JRDaX`, `ses_f41e33adcffeNpUL6QwPqJUwi2`), all parented under the broken main session `ses_f42066417ffeCCWIS4k5rvS4Vt`. I extracted the parts directly rather than dispatching a subagent, since the identical read-only queries were the whole task. Here is the faithful digest, per session.

---

## Session 1 — `ses_f41e30319ffezF5NrSecVBNxrg` — "Map control-layer seams (@general subagent)"

**Task given:** Map what *exists* in teleframe toward a "control layer" sitting between a Telegram Web client and Telegram: multi-account management, per-account sessions, account switching, realtime account presence. This was to feed a Phase-3 spec for telegram-web ("all accounts related to one user, switchable" + controlling data passing through).

**Key root fact established:** `tgweb/` in the repo = vendored `Ajaxy/telegram-tt` (a self-contained browser MTProto client).

**(a) Multi-account machinery inventory (paths):**
- Supervisor `src/Teleframe/Daemon/Daemon.php` (30s ticks, backoff isolation); per-account loop `src/Teleframe/Daemon/AccountWorker.php` with `buildLiveScope()` at **:230** = the canonical account→scope builder (`SessionData::importString`, dc/api creds, `TeleframeClient::user()`); `src/Teleframe/Daemon/AccountPoller.php`; poll driver `src/Laravel/Services/UpdatePollerService.php`.
- Account enumeration: `config('teleframe.daemon.accounts')` map of `{account_id, session_string, …}` consumed at `src/Laravel/Providers/TeleframeServiceProvider.php:185`; plus the DB-backed vault `src/Teleframe/Vault/{Vault,TelegramAccount,TelegramApp,VaultConfig}.php` (encrypted `session`/`bot_token` casts, per-Laravel-User `owner` morph, default selected via `TELEFRAME_DEFAULT_ACCOUNT_ID`). CLI surface: `src/Laravel/Console/Vault*Command.php`.
- Client entry points: `src/Laravel/Services/TeleframeClient.php` — `user()` / `fromSession()` / `bot()` / `botMtproto()`, plus the vault-aware `userFromVault()` and `botFromVault()` (**:280, :302**). `TelegramLoginController.php` writes vault rows after web login.
- **Backup vault is a separate, unrelated channel-storage seam**: `src/Teleframe/Backup/{TelegramVault,InMemoryVault,VaultInterface}.php`, constructed via factory at `TelegramServiceProvider.php:262`.

**(b) Web-client session provisioning — verdict: does NOT exist.** The browser holds its own connection/session (IndexedDB) with api creds baked at build. No endpoint today mints or hands a session string to the browser. The only existing paths are dashboard phone login (`Dashboard/TelegramLoginController.php`) and server-side scopes via `userFromVault()` — i.e., **CLI poll loops only**, nothing for the browser.

**(c) Realtime / control-plane seams (paths):**
- `src/Teleframe/Realtime/{CentrifugoBridge,HttpCentrifugoBridge,ChannelNames}.php` — channels named `account:{id}:updates` and `account:{id}:messages:{chat}`.
- Listener `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php` (UpdateStored event → fan-out), registered only when `teleframe.realtime.url` is set (provider **:402**).
- **No `/accounts/{slug}/live` route and no presence anywhere.**

**(d) Bus:** `src/Teleframe/Bus/{StreamSchema,RouteTable,IngestConsumer}.php` — stream `tg:stream:updates`, consumer group `teleclient`, DL, reload channel; `RouteTable` matches by constructor prefix, not by account — `account_id` is a per-entry field.

**(e) HTTP surface + natural homes:**
- Webmacros: `telegramWebhook` and `telegramWeb` (provider **:374, :382**); `telegramBotApi` lives in `src/Teleframe/BotMap/Http/BotMapController.php:47`.
- Guards/middleware: `src/Teleframe/Identity/Guards/{TgSessionGuard,TgWebAppGuard}.php` + `VerifyMiniAppInitData`.
- Natural host for the new account-switch + session-mint API: the Dashboard route group `src/Teleframe/Dashboard/DashboardRoutes.php` (GET `/teleframe`, `/apps`, `/accounts` index/destroy, `/telegram/{start,verify,password}`) — add classes under `src/Laravel/Http/Controllers/`, reuse `ConcernsScopesVault` + `TelegramLoginController`.
- Data-passing hook points: `Ingest/Events/UpdateStored`, `Handler/Pipeline` + `UpdateDispatcher`, `Bus/RouteTable`.
- Config: `src/Laravel/config/teleframe.php` — sections `vault`, `realtime`, `daemon.accounts`, `dashboard`, `telegram_web`, `bus`, `backup`.

**Stated Phase-3 gaps:** no account-switch route; no per-account browser session minting (would need `TelegramAccount` → `SessionData::exportString` via `userFromVault`); no presence feed — only update fan-out.

---

## Session 2 — `ses_f41e31e99ffeuI5JHZ8V2JRDaX` — "Research MTProxy relay feasibility (@general subagent)"

**Task given:** Evaluate building the interception relay so the package "sits in the middle" between a Telegram Web client (GramJS) and Telegram's DCs — terminate the browser's MTProto transport, re-forward to Telegram via the package's existing client implementation (observe/modify/filter + multi-account routing).

**(a) Transports that exist in the codebase:**
- `src/Core/MTProto/Transport/FrameCodec.php` — **abridged only**: `writeInit` / `sendAbridgedMessage` / `receiveAbridgedMessage` / `wrapAbridgedPayload`, plus a compat 4-byte-LE path (`wrapPayload` / `sendMessage` / `receiveMessage` = intermediate-style). **No full, no padded-intermediate, no obfuscation anywhere.**
- `src/Core/MTProto/Transport/StreamSocket.php` — client dial only (`stream_socket_client`); **no server `listen`/`accept` primitive exists.**
- Vendored GramJS transport layer (`tgweb/src/lib/gramjs/network/connection/`): only `Connection`, `ConnectionTCPAbridged`, `ConnectionTCPObfuscated`, `HttpConnection`. `TCPObfuscated.ts` implements obfuscated2 **abridged without a secret → NOT MTProxy**. `TelegramClient.ts:127` defaults to `ConnectionTCPObfuscated`. **`TCPMTProxy`/`MTProxyIO` are absent from this fork** (they exist in upstream gramjs); no interactive/intermediate here either.

**(b) MTProxy server requirements (what a server must implement):**
- Client sends a 64-byte header; bytes 56–60 = transport tag (`efefefef` abridged, `eeeeeeee` intermediate, `dddddddd` padded-intermediate); bytes 60–62 = **DC id** (signed LE; test DCs +10000, media DCs negative).
- Keys = SHA256(header[8:40] ‖ secret) and SHA256(reversed header[8:40] ‖ secret); IVs = header[40:56] / reversed[40:56]. 17-byte secrets drop the first byte (transport selector, usually `dd`).
- AES-**CTR** stream in both directions. Proxy must validate forbidden prefixes / `0xef` / zero int, read tag + dcId, decrypt traffic.
- Practical relief for this project: the **unmodified tgweb client sends no secret** — keys are the raw header parts (`TCPObfuscated.ts:59-66`) — so a plain obfuscated2 accept works day one.

**(c) Options + effort + recommendation:**
- **(a) External `mtg`** (9seconds/mtg, Go binary): ~0.5–1 day. But it is a Go binary outside the package, transports stay unchanged, **no payload visibility**. Weakest fit for "install in this package."
- **(b) PHP obfuscated2 relay (mtg model):** ~3–4 days. Build `stream_socket_server`, header parse/validate, CTR wrapper (openssl `aes-256-ctr`, extension present), then reuse `FrameCodec::receiveAbridgedMessage` on the decrypted stream and reframe upstream. High reuse; yields DC routing + session observability — **not content-level visibility**.
- **(c2) Full DH MITM:** answering `req_pq`/`req_DH_params` as the DC — **GramJS rejects unknown fingerprints** (`Authenticator.ts:74-85`, throws `SecurityError('could not find a valid key')`), so MITM against the stock client is **impossible**; you would have to patch tgweb's `SERVER_KEYS`. Crypto surface is the largest (RSA keygen + RSA-PAD private decrypt, server-DH `g_a`, per-leg msg_id/seq/salt translation) → **~5–10 days, high risk.**
- **Recommendation:** combine **(b)** for wire interception with a **patched-GramJS WS/HTTP transport into the package** bridging to our `EncryptedConnection`/managed sessions (add **1–2 days**). That is the true "install it in this package and let it connect to our system" path: full observe/modify/filter with multi-account routing at minimal crypto risk.

**(d) Crypto reuse vs build:**
- **Reuse:** `FrameCodec` (client framing); `PacketCodec::encryptPacket/decryptPacket` (both directions); `AesIge` (AES-IGE, packets + DH); `AuthKeyFactory::tmpAesKey/tmpAesIv/serverSalt/KNOWN_DH_PRIME_HEX/rsaPadEncrypt`; `PqFactorizer`; phpseclib BigInteger/`modPow`; encrypted `SessionData`.
- **Must build:** AES-CTR (nowhere in repo); server TCP listener; obfuscated2/secret/dcId header handling; and for the MITM path only: RSA keygen + RSA-PAD *decrypt*, server-side DH role, per-leg translation state.
- **Note:** existing plan doc `docs/superpowers/plans/2026-09-18-telegram-web-client-integration.md` (Phase 2) already endorses the mtg route.

---

## Session 3 — `ses_f41e33adcffeNpUL6QwPqJUwi2` — "Research GramJS DC interception (@general subagent)"

**Task given:** Determine how a *built* telegram-tt (Telegram Web A) client bundle can connect through OUR MTProto endpoint instead of Telegram's real DCs. Context: `tgweb/` is a cloned Ajaxy/telegram-tt repo, with built `dist/` and `node_modules/` present, served at `/tg`.

**(a) Exact patch points for DC override:**
- Single choke point: `getDC()` in **`src/lib/gramjs/Utils.ts:182`** — hardcodes `zws1..5.web.telegram.org:443` via template `` `zws${id}${download?'-1':''}.web.telegram.org` ``.
- Every connect flows through it: `TelegramClient._initSession` (`client/TelegramClient.ts:366`), `_switchDC` (**:529**), `_connectSender` (**:605**, covers file-download `-1` DCs), and session restore `CallbackSession.load` (`sessions/CallbackSession.ts:36`).
- No `src/config/` directory exists; `src/config.ts` only holds `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` (**:41-42**).
- In **dist/**, the baked copy lives in the API worker **`dist/worker-CwTDFnsT.js`** — which also carries `wss://${ip}:${port}/apiws` and HTTPS `/apiw1` long-poll URLs.

**(b) Is runtime config editing of dist/ viable? — No.**
- No config asset ships (no `config.json`; `browserconfig.xml` is favicon-only).
- The minified worker splits hostnames across a template literal — only `zws1`…`zws5` and `.web.telegram.org` appear as separate fragments — so textual replacement is fragile.
- Verdict: **rebuild is required; runtime dist/ patching is not viable.**

**(c) GramJS MTProxy / custom-endpoint support:**
- **MTProxy: not supported.** `TelegramClient.ts:265` literally says "TODO add proxy support"; `proxy: undefined` in InitConnection (**:279**). Transports are only TCPAbridged / TCPObfuscated / Http (`network/connection/index.ts`).
- **Custom DC endpoint: no flag.** But since addresses come solely from `getDC()`, overriding that one function is the whole mechanism — it covers auth, main connection, exported download senders, and test-server mode.

**(d) Recommended interception shape:**
- **Build-time bake**: patch `getDC()` (optionally reading a new `TG_DC_HOST` build env, mirroring `vite.config.ts:184` `setViteEnv`) to return your relay host(s), then rebuild dist.
- The relay must terminate **MTProto-over-WebSocket `wss://…/apiws`** (HTTPS `/apiw1` as fallback) — this is the transport telephone-web uses from the browser, not plain TCP.
- Session authKeys stay keyed by dcId in IndexedDB (`CallbackSession.getSessionData`), so **dcId semantics survive** — multi-account / middle-box works per-dcId.

**(5) Runtime config fetch: none.** The only runtime config mechanism is MTProto `help.getConfig` (`src/api/gramjs/methods/misc.ts:18`, `TelegramClient.ts:347/771`) — used for limits/dcOptions, **never** for the connection host.

---

## Cross-session synthesis

- All three agree: **no browser-session provisioning, no presence feed, no account-switch route exist today** in teleframe; the Dashboard group (with `ConcernsScopesVault` + `TelegramLoginController`) is the natural place to add them.
- The package's own wire layer can only **client-side** abridged/intermediate framing — it has no server listener, no obfuscated2, no AES-CTR.
- Full client-side MITM is ruled out (GramJS rejects unknown auth-key fingerprints; `SecurityError`), so the endorsed shape is a **PHP obfuscated2 relay (mtg model, ~3–4d) + patched GramJS transport bridging into the package (~1–2d)**, with a **build-time `getDC()` patch + `TG_DC_HOST` bake** (worker bundle `dist/worker-CwTDFnsT.js`) for the browser bundle, terminating **wss `apiws`** rather than raw TCP.
- Existing plan doc `docs/superpowers/plans/2026-09-18-telegram-web-client-integration.md` (Phase 2) already endorses the mtg route.

Nothing was modified — all queries were read-only SQLite SELECTs against `/home/me/.local/share/opencode/opencode.db`.
