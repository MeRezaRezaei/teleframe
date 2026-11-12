You are an L2 read-only audit agent. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package).

SCOPE (only this): Mini App auth.
Files: src/Laravel/Http/Middleware/VerifyMiniAppInitData.php, src/Laravel/Http/Middleware/RequireTelegramUserSession.php, src/Laravel/Http/Middleware/ScopeTelegramReadOnly.php, any Mini App controllers, src/Laravel/TeleframeServiceProvider.php (only its miniapp/middleware/route parts), src/Laravel/config/teleframe.php (only miniapp-related keys), src/Laravel/Stubs/miniapp/**, src/Laravel/Stubs/* stub publishing, and the tests that cover them (grep tests/ for miniapp / MiniApp / initData / InitData).

QUESTION: what would make Mini App auth silently fail, half-work, or be wrong for a FIRST REAL HOST APPLICATION?

Hunt specifically:
- Mini App `initData` is CLIENT input. Is the HMAC hash recomputed SERVER-SIDE with the bot token? Show the exact code path and the exact secret key used (never print a real token; just name the config key).
- Is `auth_date` checked for freshness (replay window)? Is there ANY config key for it, and is that key read by anything?
- How is the query string parsed? If the query string contains a DUPLICATE `hash` key (e.g. `hash=good&hash=evil`), which occurrence wins — the one the verifier reads vs the one the app trusts? Look at parse_str / $_GET / explode / custom parsing. This is the highest-value check.
- Are all fields used for the data-check-string escaped/decoded consistently (decodeURIComponent vs raw, '+' vs space)? A mismatch between what the client sends and what the server hashes = every login fails or, worse, is bypassable.
- Is the middleware REGISTERED by the provider? grep for the class name as a string. If registered under a name that a host must opt into, is that documented?
- Does the middleware FAIL LOUDLY when the bot token is missing/empty, or does it default to "allow"?
- Any stub-shaped method pretending to work, TODO, empty return, swallowed \Throwable / catch-all in this surface.
- Any test that passes with a fake and proves nothing about the real hash computation.

METHOD: prefer `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 graphify query "..."` for a scoped subgraph; confirm every claim with grep/read. PROVE each finding by quoting the actual line(s) (file:line). For unreachability, find the actual call sites or state plainly that you found none.

HARD CONSTRAINTS: READ-ONLY. Do not write, edit, or create any file. Do not git add/commit/push/checkout/stash. Other agents are editing this tree right now. Every command MUST have a timeout (`timeout -k 5 N ...`). Never run the full test suite or `composer verify`; if you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never start a server/docker/background process. NEVER print a real session string, bot token, hash value, or .env value; describe the shape only. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned there (phpstan enforces it); `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex. Never propose regex in src/Teleframe/** or src/Core/**. Never ask a question whose answer is in the repo — read and decide.

ALREADY FIXED — do not re-report: temporal/sdk require+worker in dist tarball; TELEFRAME_TEMPORAL_TASK_QUEUE knob; RabbitMQ upload DLQ; notify AMQP reconnect/guest-guest/auto; daemon Redis bus drain + consumer group; Redis xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; teleframe:routing sole write path; revoked auth key terminal + revoked_at; MediaReference media_type MediaType enum; TLRegistry::register canonicalises before crc32.

RETURN (terse markdown, no praise, no file-tree summary): sections CRITICAL / FRICTION / DEAD / FAKE-GREEN. Each finding: `file:line` — what happens — what a host observes — minimal concrete fix. Ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If you find nothing critical in your scope, say so plainly — do not manufacture findings. Every claim must cite file:line and, for unreachability, the absence of call sites.

I'll start by reading the actual surface.

## CRITICAL

**1. `tg.miniapp` has NO replay window — stolen initData is a permanent login.**
`VerifyMiniAppInitData::validateInitData()` (`src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:49-96`) verifies HMAC and nothing else. `auth_date` is parsed nowhere in this file. The config key exists (`src/Laravel/config/teleframe.php:91` `teleframe.identity.miniapp_auth_max_age`, default 1800) and its **only** reader is `TgWebAppGuard::isFreshEnough()` (`src/Teleframe/Identity/Guards/TgWebAppGuard.php:147-155` via `src/Teleframe/Identity/IdentityConfig.php:49-54`). The middleware is registered as `tg.miniapp` (`src/Laravel/Providers/TeleframeServiceProvider.php:874`) and is what the docs tell a first host to copy verbatim (`docs/miniapp.md:152-155`, and the shipped Vue example posts to that route: `src/Laravel/Stubs/miniapp/resources/js/examples/miniapp.vue:69-74`).
- Host observes: a captured `X-Telegram-Init-Data` header (proxy log, browser history, Referer, a shared device) authenticates forever, with no error and no log line.
- Fix: in `handle()` after line 36, reject when `auth_date` is absent or `time() - authDate > IdentityConfig::miniappAuthMaxAge()` — reuse the guard's parser rather than adding a third one.

**2. Valid-HMAC init-data with no `user` is accepted as a 200 with a junk `telegram_user`.**
`VerifyMiniAppInitData.php:91-95`: if `user` is absent it `return $params;` — a flat `array<string,string>` — and `handle()` stores it as the verified user at `:41` and calls `$next()`. Meanwhile the documented host code is `$tgUser = $request->attributes->get('telegram_user'); ... (int) $tgUser['id']` (`docs/miniapp.md:156-158`).
- Host observes: 200 OK, `$tgUser['id']` undefined → PHP warning, `id` cast to 0, `authenticated` reported true/false inconsistently. This is the "half-works" failure: the request is past the auth gate with no identity.
- Same method, inverse symptom: `:92` `json_decode(...) ?: null` turns a *valid* hash with a `user` value the server cannot decode into `null` → `403 'Invalid Telegram HMAC signature'` (`:38`), so the operator debugs an HMAC problem that does not exist.
- Fix: `if (!isset($params['user'])) { return null; }` before the return, and distinguish "signature invalid" from "no telegram user in initData" in the `handle()` branch at `:37-39`.

## FRICTION

**3. Duplicate-`hash` question — answered, and it is NOT a bypass.** `VerifyMiniAppInitData.php:51-68` splits on `&` and assigns `$hash = $value` on every `hash` occurrence, so the **last** wins; the same last-wins rule applies to every other key, and those keys are the ones covered by the HMAC (`:77-85`). Appending or prepending anything changes the data-check-string, so `hash=good&hash=evil` is verified against `evil` and the `good` value is never trusted by this code. `parse_str`/`$_GET` are not used. Two real caveats: (a) the shipped `tg-webapp` guard parses `auth_date` with a **different** rule — `TgWebAppGuard.php:159-166` returns on the **first** occurrence — so two parsers of the same blob disagree by design, hash-bound so not exploitable, but a second parser is a second bug surface; (b) if a host forwards initData as a query param, PHP collapses duplicates *before* the middleware sees them, so the middleware's own last-wins rule is only reachable via the header. Fix: make `authDate()` reuse the middleware's parse, and reject a blob containing a duplicate `hash`.

**4. Escaping is consistent, with one edge.** Both parsers use `urldecode()` on key and value (`VerifyMiniAppInitData.php:60-61`, `TgWebAppGuard.php:162`), which collapses `%20` and `+` to a space — matching `rawurlencode` output from the stub and Telegram's own encoding, so there is no `+`/space mismatch that would break every login. `explode('=', $pair, 2)` at `:59` handles `=` inside values. Residual: `urldecode` is not RFC3986-strict, so a value containing a bare `%` survives undecoded and is hashed as-is — same on both sides, so it is self-consistent, but it is why the HMAC is the only integrity source.

**5. One global bot token; the repo is multi-bot.** `VerifyMiniAppInitData.php:27-31` and `IdentityConfig::botToken()` (`src/Teleframe/Identity/IdentityConfig.php:62-70`) read only `teleframe.bot_token` / `telegram.bot_token` (+2 aliases). The package ships a bot registry and vault with per-bot credentials (`src/Teleframe/Vault/TelegramApp.php`, `src/Teleframe/Mirror/Models/TfBotApp.php`).
- Host observes: Mini App attached to bot B, primary token belongs to bot A → every login 403s, with no hint that the token is the wrong one.
- Fix: accept a per-request token resolver (the guard already has `$explicitBotToken` at `TgWebAppGuard.php:41`); the middleware has no such seam.

**6. `env()` as the 5th token fallback is config-cache hostile.** `VerifyMiniAppInitData.php:31`. With `php artisan config:cache` the `.env` is not loaded, so this arm is silently `null`. Low impact only because it is last, but it is also the arm `tests/MiniApp/MiniAppGuardIntegrationTest.php:33` actually exercises. Fix: drop the arm, or resolve through `IdentityConfig::botToken()` so both paths share one implementation.

**7. No `signature` (Ed25519) validation.** Neither `VerifyMiniAppInitData.php` nor `TgWebAppGuard.php` reads Telegram's `signature` field, so Telegram 8.0+ third-party validation is unavailable. Not an HMAC bypass, but a first host following current Telegram docs will send `signature` and get it silently ignored.

## DEAD

Nothing dead in this surface. `teleframe.identity.miniapp_auth_max_age` is genuinely read (`IdentityConfig.php:49-54`); `tg.miniapp` / `tg.readonly` / `tg.auth` are all registered (`TeleframeServiceProvider.php:874`, `:883`, `:892`) and the aliases are documented (`docs/usage/integration.md:166-168`). Note the shipped `telegramWeb` route macro carries only `['tg.auth','tg.readonly']` (`:911-916`) — `tg.miniapp` is never auto-attached, so a host must opt in by name; that is documented.

## FAKE-GREEN

**8. The only test of the HMAC core mirrors the implementation.** `tests/Laravel/MiniAppValidatorTest.php:36-37` computes `hash_hmac('sha256',$botToken,'WebAppData',true)` and the check string with the same three lines as `VerifyMiniAppInitData.php:77-85`. A key-order, argument-order or algorithm error passes identically on both sides — the test proves self-consistency, not correctness against Telegram.

**9. `VerifyMiniAppInitData::handle()` is never executed by any test.** grep over `tests/` shows only two `new VerifyMiniAppInitData()` calls (`MiniAppValidatorTest.php:41,54`), both straight to `validateInitData()`. So the token fallback chain, the 401/403/500 bodies, and the `telegram_user` attribute at `:41` are all unexercised — including finding #2 above, which no test could have caught.

**10. The integration test uses a config key the published config does not define.** `tests/MiniApp/MiniAppGuardIntegrationTest.php:33` sets `config(['telegram.bot_token' => …])`, the 3rd arm of the chain, while the shipped config defines only `teleframe.bot_token` (`src/Laravel/config/teleframe.php:57`). The key a real host actually sets is never exercised end-to-end. Likewise `tests/MiniApp/StubPresenceTest.php:37-38` only asserts `assertFileExists` and `StubPresenceTest`/`BladeHostTest` assert on Blade source text — no JS ever runs, so the `X-Telegram-Init-Data` header the example app sends (`:69`) is unproven.
