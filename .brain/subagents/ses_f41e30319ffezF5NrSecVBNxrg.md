# Subagent report `ses_f41e30319ffezF5NrSecVBNxrg`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f42066417ffeCCWIS4k5rvS4Vt`
- title: Map control-layer seams (@general subagent)
- started: 2026-09-20T09:19:25Z
- messages: 12
- tokens in/out/reasoning: 60076/6092/0

---

Root confirmed: `tgweb/` = vendored `Ajaxy/telegram-tt` (self-contained browser MTProto client). Summary below.

---

## Teleframe → "control layer" inventory

**(a) Multi-account machinery**
- Supervisor: `src/Teleframe/Daemon/Daemon.php` (30s ticks, backoff isolation); per-account loop `src/Teleframe/Daemon/AccountWorker.php` (`buildLiveScope()` :230 = the canonical account→scope builder: `SessionData::importString`, dc/api creds, `TeleframeClient::user()`); `AccountPoller.php`; driver `src/Laravel/Services/UpdatePollerService.php`.
- Enumeration: `config('teleframe.daemon.accounts')` ({account_id, session_string,...}) consumed at `src/Laravel/Providers/TeleframeServiceProvider.php:185`; plus DB vault `src/Teleframe/Vault/{Vault,TelegramAccount,TelegramApp,VaultConfig}.php` (encrypted `session`/`bot_token` casts, per-Laravel-User `owner` morph, default via `TELEFRAME_DEFAULT_ACCOUNT_ID`). CLIs `src/Laravel/Console/Vault*Command.php`.
- Client entry points: `src/Laravel/Services/TeleframeClient.php` — `user()`/`fromSession()`/`bot()`/`botMtproto()`, and vault-aware `userFromVault()`/`botFromVault()` (:280,:302). `TelegramLoginController.php` writes vault rows after web login.
- Backup vault is a *separate* channel-storage seam: `src/Teleframe/Backup/{TelegramVault,InMemoryVault,VaultInterface}.php`, factory `TelegramServiceProvider.php:262`.

**(b) Web-client session provisioning — does NOT exist.** `tgweb/` is vendored telegram-tt: browser holds its own connection/session (IndexedDB), api creds baked at build. No endpoint mints or hands a session string to the browser today; only dashboard phone login (`Dashboard/TelegramLoginController.php`) and server-side scopes via `userFromVault()`.

**(c) Realtime seams** — `src/Teleframe/Realtime/{CentrifugoBridge,HttpCentrifugoBridge,ChannelNames}.php` (channels `account:{id}:updates`, `account:{id}:messages:{chat}`); listener `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php` (UpdateStored→fan-out, registered iff `teleframe.realtime.url`, provider :402). **No `/accounts/{slug}/live` route, no presence anywhere.**

**(d) Bus** — `src/Teleframe/Bus/{StreamSchema,RouteTable,IngestConsumer}.php`: `tg:stream:updates`/group `teleclient`/DL/reload; RouteTable matches by constructor prefix (not account — `account_id` is a per-entry field).

**(e) HTTP + natural homes** — Macros: `telegramWebhook`, `telegramWeb` (provider :374,:382), `telegramBotApi` (`src/Teleframe/BotMap/Http/BotMapController.php:47`). Guards/middleware: `src/Teleframe/Identity/Guards/{TgSessionGuard,TgWebAppGuard}.php`, `VerifyMiniAppInitData`. Dashboard group `Dashboard/DashboardRoutes.php` (GET `/teleframe`, `/apps`, `/accounts` index/destroy, `/telegram/{start,verify,password}`) is the natural host for account-switch + session-mint APIs (add under `src/Laravel/Http/Controllers/`, reuse `ConcernsScopesVault` + `TelegramLoginController`). Data-passing hooks: `Ingest/Events/UpdateStored`, `Handler/Pipeline`+`UpdateDispatcher`, `Bus/RouteTable`.
- Config: `src/Laravel/config/teleframe.php` — `vault`, `realtime`, `daemon.accounts`, `dashboard`, `telegram_web`, `bus`, `backup`.

**Gaps for Phase 3:** no account-switch route, no per-account browser session minting (needs `TelegramAccount`→`SessionData::exportString` via `userFromVault`), no presence feed (only update fan-out).
