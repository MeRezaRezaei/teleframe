# Subagent report `ses_f40d28797ffe9j8Boh6D6GRJGQ`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f40d9eebfffe2iyDnPlBuBPo8b`
- title: Audit Laravel glue+gates (@explore subagent)
- started: 2026-09-20T14:17:03Z
- messages: 115
- tokens in/out/reasoning: 207337/50189/0

---

All areas examined. Compiling the final audit report.

---

# Teleframe Audit — Laravel Glue / Console / App-Readiness

Worktree: `/home/me/Documents/projects/teleframe-audit` @ `1b21b016` (READ-ONLY; nothing modified)

## 1. Config/env drift

**Env vars read in `src/` but NOT declared in `src/Laravel/config/teleframe.php`** (all read via `getenv()`/`configOrEnv`, so they silently no-op in Laravel hosts that don't hand-publish them):

| Env var / config key | Read at | Note |
|---|---|---|
| `TELEFRAME_PRIMARY_ACCOUNT_ID` / `teleframe.primary_account_id` | `src/Teleframe/Identity/IdentityConfig.php:27` | undeclared key |
| `TELEFRAME_IDENTITY_DEFAULT_SENDER` / `teleframe.identity.default_sender` | `IdentityConfig.php:40` | undeclared |
| `TELEFRAME_MINIAPP_AUTH_MAX_AGE` / `teleframe.identity.miniapp_auth_max_age` | `IdentityConfig.php:51` | undeclared (default 1800) |
| `TELEFRAME_BOTMAP_SECRET` / `teleframe.botmap.secret` | `src/Teleframe/BotMap/Http/BotMapController.php:106,115` | undeclared |
| `TELEFRAME_BACKUP_PASSPHRASE` | `src/Laravel/Console/BackupCommand.php:134,246` | undeclared (CLI-only, arguably fine) |

**Declared but dead / drifted:**
- `telegram_web.prefix` (`TELEGRAM_WEB_PREFIX`, config:166) — never read; the `Route::telegramWeb` macro hard-defaults `'tg'` (`TeleframeServiceProvider.php:382`). Dead key.
- `telegram_web.api_id` / `telegram_web.api_hash` (config:163-164) — never read anywhere in src (the bundle bakes its own at build time). Dead keys.
- `TELEFRAME_BACKUP_PATHS` — mentioned only inside a comment (config:236); not actually wired.
- `TELEGRAM_SESSION_{id}` pattern (config:208) — example only; host-authored config.

**NEW keys from `1b21b016` — OK:** `telegram_web.live_endpoint` (`TELEGRAM_WEB_LIVE_ENDPOINT`) and `telegram_web.ticket_ttl_minutes` (`TELEGRAM_RELAY_TICKET_TTL_MINUTES`) are both declared (config:170-172) and consumed (`RelayPresenceController.php:45`, `AccountsController.php:29`, `RelayTicketController.php:77`, `RelayTicketBroker.php:43`). ✅
- Minor: presence TTL (300s) in `RelaySessionRegistry` is hard-coded, not configurable; ticket TTL lives under `telegram_web.*` rather than a `relay.*` block (naming smell only).

**`examples/.env.example`** is missing ~19 documented env vars (`TELEFRAME_DEFAULT_ACCOUNT_ID`, all `TELEFRAME_WEB_*`, `TELEFRAME_RELAY_TICKET_TTL_MINUTES`, `TELEFRAME_DASHBOARD_PREFIX`, `TELEFRAME_CENTRIFUGO_*`, `TELEFRAME_BACKUP_*`, `TELEFRAME_REDIS`, `TELEFRAME_SCHEMA_SOURCES`, `TELEFRAME_SHIP_NAMESPACES`, `TELEFRAME_BACKFILL_BUDGET`, plus all identity keys above).

## 2. Console command registration: COMPLETE

15 command classes exist in `src/Laravel/Console/`; all 15 registered in the provider (`TeleframeServiceProvider.php:347-363`): login, poll, doctor, schema-audit, schema-update, regenerate, ingest, **ingest:gate**, backfill, backup, **daemon**, **vault-add-app/add-account/list/use-default**. No orphans, no unregistered new commands. (AGENTS.md's Console row lists only 9 — doc lag, not a code gap.)

## 3. Dashboard/HTTP surface — sane overall, two notes

- **Auth:** group middleware default `['web','auth']` (`DashboardRoutes.php:47-52`), overridable per the Horizon pattern. Tenant scoping via `ConcernsScopesVault` (owner morph; unauthenticated → `whereKey(0)` = zero rows) is applied on apps/accounts/ticket-mint/presence. ✅
- **No route accepts a session string in a payload.** `TelegramLoginController` parks the half-login session **encrypted** (`Crypt::encryptString`, :224) in cache; responses expose `has_session` bool only (`AccountsController.php:63`); ticket mint returns an opaque ticket, never the vault session. `AppsController` masks `api_hash` (:96-104).
- **Note A (design tension):** `POST relay/redeem` (`RelayTicketController.php:54`) docblock says the ticket itself is the authorization ("deliberately NOT tenant-scoped... Wave-B relay consumes tickets server-side"), but the route still sits inside the `web`+`auth` group — an unauthenticated machine relay cannot redeem without the host weakening middleware for the whole group. Stricter-than-documented, not a hole.
- **Note B (minor):** `VerifyMiniAppInitData.php:31` falls back to raw `env('TELEGRAM_BOT_TOKEN')` — config-cache-hostile (returns null once cached). 5th-choice fallback, so low impact.
- `RelayPresenceController`/`RelayTicketController` rely on container auto-resolution (no explicit provider bindings for `RelaySessionRegistry`/`RelayTicketBroker`). Works — `Psr\SimpleCache\CacheInterface` resolves via Laravel's `cache.store` core alias — but presence rides the host's default cache store (redis in prod, array in tests).

## 4. PSR-3 deep-wire: PARTIALLY WIRED — claims in HANDOFF.md/commits overstate

Resolution chain itself is correct: host binding → `teleframe.logging.logger` FQCN → `NullLogger` (`TeleframeServiceProvider.php:87-101`), propagated `TeleframeClient` → `MTProtoClient` (:154) → `EncryptedConnection`/`StreamSocket` on the main paths. But the SA11/SA12/SA13 "deep-wire" parameters are **not passed at their production call sites**:

| Gap | Evidence |
|---|---|
| `Client::ensureAuthKey()` drops the logger into the plain handshake | `src/Core/MTProto/Client.php:385` — `PlainConnection::connect($host, $port)` (no `logger:`), `:387` — `AuthKeyFactory::generate($plain, $this->session->dcId)` (no logger). SA12/SA13 seams exist but are exercised by **zero** production callers. |
| FrameCodec logger never passed by EncryptedConnection | `EncryptedConnection.php:307,429,524,713` — `FrameCodec::sendAbridgedMessage($this->socket, $packet)` / `receiveAbridgedMessage($this->socket)` without `$this->logger`. Same in `PlainConnection.php:60,129,143` and `Client.php:433` (`FrameCodec::writeInit($socket)`). SA11 is dead code in production. |
| Proxy path drops logger even when given one | `StreamSocket.php:90` — `return self::connectViaProxy($host, $port, $proxy, $options, $timeout, $tls);` — the `?LoggerInterface $logger` param of `connectViaProxy` (:110) is never forwarded from `createConnection`, so SOCKS5/HTTP tunnel events are always silent. |

HANDOFF.md:141 ("All deep MTProto transport internals are now wired") and AGENTS.md's "next extension point" framing are both inaccurate — the accurate state is: **constructor-level seam on Client/EncryptedConnection/PlainConnection/StreamSocket-direct is wired; FrameCodec/AuthKeyFactory/PlainConnection-from-Client/proxy-tunnel paths lose the logger at call sites.**

## 5. bin/ scripts + patches: VALID

- `bin/build-tgweb.sh` — exists, executable, sane (fails loudly without API creds, `git apply --check` before each patch). ✅
- `bin/regenerate` — valid PHP, boots autoloader + minimal container. ✅
- `bin/standalone-smoke.php` — syntax OK, **ran it: exit 0**. ✅ (Note: does not yet cover the new Control/Relay classes.)
- `bin/generate-skill-files.php` — valid; `src/Schema/config/curated-methods.json` exists; 30 generated skill files present. ✅
- `bin/teleframe` — its `login`/`doctor` targets (`examples/live-login.php`, `examples/live-doctor.php`) exist. ✅
- `tgweb-patches/0001-getdc-host-override.patch` — coherent, matches README description (5 files, gated override, stock default untouched). README is honest that patch 0002 does not exist and Wave C (relay terminus) is not landed. ✅
- Nit: `TelegramWebController.php:72` 404 text says "run tgweb/build.sh" — actual entry point is `bin/build-tgweb.sh`.

## 6. Secret-leak scan: CLEAN

- `.gitignore` covers `/tgweb/`, `composer.lock`, `.env` (verified untracked; the on-disk `composer.lock`/`.phpunit.result.cache` in the worktree are untracked build artifacts). ✅
- No committed session strings: test fixtures use dummies (`'sess-main'`, `'my-session-string'`); `examples/.env.example` values are empty; live scripts (`bin/test-me.php` etc.) read from env only. ✅
- Only identifying trivia: Telegram user id `501558149` appears in docs/config comments as the example `account_id` — not a credential, but it looks like the owner's real id.

## 7. Migration/model mismatches: one latent pair

- Vault tables (`telegram_apps`, `telegram_accounts` + `user_id` drift ALTER + owner index) match `TelegramApp`/`TelegramAccount` models exactly. `tg_update_routing` matches `UpdateRoutingRule`. ✅
- **`TlStory` → `tf_stories` and `TlWallpaper` → `tf_wallpapers` have NO shipped migration** (src/Schema/Generated/Models vs the 22-file curated dial; `ddlStories`/`ddlWallpapers` exist in `MigrationGenerator.php:305-342` but the `2026_09_14_*` dial never emitted them — `TtlJanitor.php:26` confirms the purge was deliberate). No src code references these models outside generated factories, so it's latent — but instantiating either model on a default install throws "table not found".

## 8. README/doc drift

- **`TP::` facade used 12× in `docs/quickstart.md` (+ scaling.md, bot-client.md)** — the actual facades are `TF::`/`Teleframe::` (composer aliases + `src/Laravel/Facades/`). Every quickstart snippet is copy-paste-broken as written.
- README:47 and AGENTS.md reference a top-level `generated/` directory — it does not exist (actual: `src/Schema/Generated/`).
- `docs/index.md:1` title is "Teleproto Docs" — stale package name.
- AGENTS.md says `composer verify` includes "regeneration idempotence" — `composer.json` verify = `@test + @stan` only (idempotence rides inside the phpunit golden tests; CI runs `composer verify`, which is consistent).
- Dashboard, control layer (tickets/presence), and Telegram Web client have **zero presence** in README/docs index — documented only in `docs/superpowers/plans/`.
- Quick-start commands themselves (`composer require`, `php artisan teleframe:*`, `./bin/teleframe login|doctor`) all exist. ✅

## Overall app-readiness blockers

1. **PSR-3 deep-wire call-site gaps** (`Client.php:385,387,433`; `StreamSocket.php:90`; `EncryptedConnection.php:307,429,524,713`) — the advertised SA11/12/13 seams are unreachable in production; fix by forwarding `$this->logger` (and forwarding `$logger` into `connectViaProxy`).
2. **Docs copy-paste breakage**: `TP::` → `TF::` across quickstart/scaling/bot-client (user-facing quick-start is the repo's front door).
3. **Undeclared config keys** for identity/botmap (+ missing `.env.example` entries) — hosts following config-first (config:cache) cannot discover or set them.
4. **`tf_stories`/`tf_wallpapers` orphan models** — either drop the models from the shipped dial or ship the migrations.
5. Minor: dead `telegram_web.prefix`/`api_id`/`api_hash` config keys; `relay/redeem` behind `web,auth` vs its ticket-is-auth design; presence/ticket services rely on auto-resolution + default cache store; `standalone-smoke` doesn't cover new Control modules.

No security blockers found: no session-string routes, no committed credentials, tenant scoping and masking are correct throughout the dashboard surface.
