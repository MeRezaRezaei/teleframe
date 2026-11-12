You are an L2 READ-ONLY audit subagent in the PHP package /home/me/Documents/projects/teleframe. You are LEVEL 2. You do exactly the narrow thing asked: you must NOT spawn further subagents, must NOT re-plan, must NOT widen scope beyond the surface below, and must NOT edit any file. Other agents are editing the tree concurrently — do NOT run git add/commit/checkout/stash/push.

YOUR EXCLUSIVE SURFACE: Mini App init-data authentication and the Mini App client stub. That is:
- `src/Laravel/Http/Middleware/VerifyMiniAppInitData.php`
- `src/Teleframe/Identity/Guards/TgWebAppGuard.php` and `src/Teleframe/Identity/IdentityConfig.php`
- `src/Laravel/Stubs/miniapp/**` (package.json, vite.config.js, resources/views/telegram/app.blade.php, resources/js/telegram-web-app.js, resources/js/examples/miniapp.vue, resources/css/telegram-theme.css)
- any test under `tests/` that covers VerifyMiniAppInitData or TgWebAppGuard.

HARD CONSTRAINTS (absolute):
- EVERY bash command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a named failure you report, never a silent retry.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan enforces it). `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` MAY use regex. Never propose adding regex in `src/Teleframe/**` or `src/Core/**` — if a fix needs matching there, it must use string functions (explode/strpos/substr) instead.
- SECRETS: session strings, bot tokens, `hash` values and API credentials are SECRETS. NEVER print a real secret value, never read a `.env` value into your report, never propose committing one. Telegram Mini App `initData` is a CLIENT-supplied value: DESCRIBE it in your report, never reproduce a real one.
- NEVER run the full test suite or `composer verify`. Never start a server, docker, or any background process. A single focused test is allowed as: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer static reading + grep.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.

PREFER graphify: from the repo root run `graphify query "<question>"` (scoped subgraph, much smaller than grepping). Use grep/glob to confirm. For anything that looks like a defect, PROVE it by finding the actual call sites — a docblock is not proof.

WHAT TO HUNT — the defect class that cost this project most today: WIRED, DECLARED, DOCUMENTED, AND INERT. For Mini App auth specifically, the security questions are the whole point:
- Is the `hash` RECOMPUTED server-side from the bot token, or is the client-supplied `hash` merely read and trusted? A guard that reads `initData`'s `hash` field and compares nothing, or compares it to itself, is CRITICAL.
- Is the `auth_date` checked for FRESHNESS (a replay window)? Without it, a captured initData string is a permanent bearer credential. Report the actual window if one exists.
- Is the query string parsed SAFELY for the hash check — specifically, does the data_check_string drop the `hash` field and sort remaining pairs by key per Telegram's spec, and is the bot token kept OUT of the sorted string but used as the HMAC key?
- Is the signature algorithm the correct one (HMAC-SHA256 with the secret key derived as HMAC-SHA256(key="WebAppData", msg=bot_token))? Report if the derivation is wrong or if `sha256_hmac` is used with a wrong key/msg order.
- Is the middleware's FAILURE behaviour correct: does it reject with 401/403 by name, or silently fall through / redirect / continue unauthenticated? A middleware that returns `$next($request)` on an invalid hash is CRITICAL.
- Is the middleware REGISTERED and APPLIED anywhere, or is it a class nothing ever uses (dead)? Is it in a middleware group/alias, or only referenced by a docblock? Prove it.
- Does the `tg.miniapp` middleware alias actually exist in a registered middleware group in the service provider, and does the alias name in the docs match the name registered?
- Is the init-data validity result CACHED in a way that skips re-verification, or trusted from a cookie/session that a client can set?
- The stub (`src/Laravel/Stubs/miniapp`): does the shipped Vue/JS example actually read the initData and POST it where the server expects, or is it a placeholder that never sends anything? Are its npm deps / build config internally consistent (e.g. does it import a package it does not declare, or a devDependency it needs at build time)?

ALREADY FIXED — do NOT re-report any of this: temporal/sdk is a real `require`; one `TELEFRAME_TEMPORAL_TASK_QUEUE` knob drives both arm and serve; the RabbitMQ upload path no longer acks-and-deletes on failure; the notify AMQP path reconnects and refuses stock guest/guest remotely; the daemon drains the Redis bus and creates its consumer group; the Redis adapter has xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; `teleframe:routing` is the only routing write path; a revoked auth key is terminal and recorded as `revoked_at` with a `TelegramSessionRevoked` event; `MediaReference::$media_type` is a `MediaType` enum; `TLRegistry::register()` canonicalises a schema line before crc32.

REPORT FORMAT — terse, structured, no praise, no file-tree summary, ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT:
- `CRITICAL`: silent wrong behaviour or a security hole a first host would hit. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time or a support ticket. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods. `file:line` + proof it is unreferenced.
- `FAKE-GREEN`: tests that pass without the real dependency.
- `NUGGETS`: three one-line notes worth keeping.
If you find nothing critical, say so plainly — do NOT manufacture findings. A short honest report is better than a padded one. Return the report as your final message.

I'll start by reading the surface files.

## Report — Mini App init-data auth + miniapp stub

Crypto core is **correct**: `VerifyMiniAppInitData::validateInitData()` drops `hash`, `ksort`s the rest, joins with `\n`, derives the secret as `hash_hmac('sha256', $botToken, 'WebAppData', true)` (data=token, key=`WebAppData` — correct order per spec), HMACs the data_check_string with that key, and compares with `hash_equals`. The token is never in the sorted string. No regex, so the zero-regex rule holds.

### CRITICAL

**1. `tg.miniapp` — the only self-registered Mini App auth surface — has NO replay window. A captured initData is a permanent bearer credential.**
`src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:20-44` (and `validateInitData` returns at `:49-96` with no `auth_date` logic anywhere).
The freshness gate lives **only** in the guard (`src/Teleframe/Identity/Guards/TgWebAppGuard.php:121,147-155`, 1800s default, and it rejects a *missing* `auth_date`). The middleware never calls it, even though `TgWebAppGuard:116` reuses the middleware's core — the freshness is bolted onto the consumer, not the source.
What a first host observes: `docs/quickstart.md:88-90` publishes exactly `Route::get('/miniapp/me', fn ($r) => ['hello' => $r->attributes->get('telegram_user')['first_name']])->middleware('tg.miniapp')` as the recommended Mini App backend. Any initData string ever logged by a proxy, a CDN, a referrer header or a browser-history sync authenticates **forever**; there is no expiry to notice and no symptom.
Minimal fix (string funcs only, no regex needed): in `handle()`, after `$validatedUser` is non-null, walk the pairs for `auth_date`, and `return response()->json(['error' => 'Stale Telegram initData'], 403);` when it is absent, non-digit, or `time() - $authDate > IdentityConfig::miniappAuthMaxAge()`. That makes the alias and the guard agree — which is what `IdentityConfig.php:57-60` already claims they do ("word for word").

### FRICTION

**2. The shipped example button calls an endpoint no doc registers.**
`src/Laravel/Stubs/miniapp/resources/js/examples/miniapp.vue` → `fetch('/api/telegram/me', …)`. The docs' own sample routes are `/telegram/me` (`docs/miniapp.md:157`) and `/miniapp/me` (`docs/quickstart.md:88`). Host publishes the stub, `npm run build`, opens the page in a real Mini App, clicks the only button → 404 (or a Laravel HTML error page, since the stub sends `Accept: application/json` but the 404 is HTML). Fix: either change the SFC to a documented path, or add a `routes/api.php` snippet for `/api/telegram/me` in `docs/miniapp.md` §5 — the SFC is the thing every host actually runs.

**3. The example's on-screen text asserts a `tg-webapp` guard that no host has registered.**
`miniapp.vue:13-15` ("Authenticated as the bound Laravel user via the `tg-webapp` guard") and `app.blade.php:118-119` ("authenticates against your `auth:tg-webapp` routes"). There is **no `Auth::extend` / custom guard driver anywhere in `src/`** (grepped: zero hits outside the docblock) — the guard is host-wired by hand, which `docs/identity.md:143-155` states correctly. A host that trusts the stub's wording and puts `->middleware('auth:tg-webapp')` on the route gets `Auth driver [tg-webapp] for guard [] is not defined.` Fix: make the SFC text say what it does (sends initData; the host route decides), or register the driver in `TeleframeServiceProvider` behind a config flag so the shipped claim is true.

**4. The bot-token chain is single-token only; a non-default bot's Mini App is 403.**
`VerifyMiniAppInitData.php:27-31` and `IdentityConfig.php:64-69` both resolve only `teleframe.bot_token` (config default = `env('TELEGRAM_BOT_TOKEN')`, `src/Laravel/config/teleframe.php:57`). In a multi-account host whose Mini App belongs to a bot that is not the default sender, both the middleware and the guard reject valid initData with a bare 403 and no hint about which token was tried. Fix: fall back to the account's own token when the request carries `account_id` (the vault already resolves per-account tokens) before the default chain.

**5. `env()` as the last rung of the token chain is inert under `config:cache`.**
`VerifyMiniAppInitData.php:31`. `config('teleframe.bot_token')` already resolves at cache time, so this rung only fires on a misconfigured host — and then returns null even when `TELEGRAM_BOT_TOKEN` *is* exported, yielding the misleading `500 'Bot token not configured on server'` (`IdentityConfig.php:88` correctly uses `getenv()`). Fix: `getenv('TELEGRAM_BOT_TOKEN')`.

**6. `telegram_user` can be a flat param map with no `id`.**
`VerifyMiniAppInitData.php:91-95`: when initData carries no `user` key, the raw `$params` array is returned and set as `telegram_user`. `docs/miniapp.md:159` then does `(int) $tgUser['id']` → PHP warning + `0`, and `Bindings::findTF(0)` → null. Fix: return `null` from `handle()` (403) when the decoded payload has no `user`, instead of passing a shape-mismatched array downstream.

### DEAD

- `src/Teleframe/Identity/Guards/TgWebAppGuard.php:41` — `?string $explicitBotToken = null`. No in-tree caller ever passes a non-null token; the only documented wiring (`docs/identity.md:148`, `docs/miniapp.md:176`) is `new TgWebAppGuard($app['request'])`, and the sole in-tree construction is `TgWebAppGuardTest`/`MiniAppGuardIntegrationTest`. The multi-bot path in finding 4 has no seam to hang off until this is exposed (e.g. a `botToken()` resolver callable).
- `VerifyMiniAppInitData.php:95` — the flat-`$params` return branch is unreachable from any caller that reads `['id']` (and no test covers it).

### FAKE-GREEN

- `tests/Laravel/MiniAppValidatorTest.php:41,54` calls `validateInitData()` **directly** — `handle()` is never invoked, so the 401 / 403 / 500 branches, the `telegram_user` attribute write, and the *absence* of the freshness check (finding 1) are entirely unasserted. A green suite here proves the HMAC, not the middleware.
- `tests/MiniApp/StubPresenceTest.php` is pure `assertStringContainsString` on file text. It would still pass if the SFC fetched a dead URL or if the blade loaded no bridge at all. Docs say so honestly (`docs/miniapp.md:198`) — but note the suite cannot fail on any *behavioural* stub regression.
- `tests/MiniApp/MiniAppGuardIntegrationTest.php:99-104` constructs `new TgWebAppGuard($request)` directly. No test goes through `Auth::guard('tg-webapp')`, so finding 3 (unregistered driver) is invisible to CI by construction.

### NUGGETS

- `TgWebAppGuard::isFreshEnough` (`:154`) has no lower bound — an `auth_date` in the future passes forever; harmless while only Telegram signs, but it is not a real window until it is `abs <= maxAge`.
- The stub is internally consistent: `package.json` declares `vue` + `vite` as peers and `@vitejs/plugin-vue` as a dev dep, exactly what `vite.config.js` imports; the bridge is dependency-free and genuinely sends `X-Telegram-Init-Data` on the fetch — no undeclared import anywhere.
- The blade bootstrap reads `window.Telegram.WebApp.initData` and stashes it in `window.__teleframeInitData`, from which the bridge falls back — so the SFC's `telegramWebApp()` at module-eval time is correct only because the bridge is loaded first as a separate `<script type="module">`; reordering those two tags in a host override silently yields `initData: null` and an unauthenticated fetch.
