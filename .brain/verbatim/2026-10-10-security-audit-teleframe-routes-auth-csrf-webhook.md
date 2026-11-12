READ-ONLY SECURITY AUDIT — teleframe PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

HARD ABSOLUTE RULES (violating any is a critical failure):
- NEVER edit, create, write, append, truncate, move, rename, stage, commit, revert, stash or checkout ANY file. Read-only means read-only.
- NEVER run migrations, NEVER run `php artisan *`, NEVER run `composer install/update`, NEVER run vendor/bin/phpunit.
- NEVER write to any database. NEVER make network requests.
- NEVER read or print `.env` contents or any real credential/session string. You may read config keys and env var NAMES, never values.
- Wrap EVERY command in a timeout: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a NAMED FAILURE you must report, not retry silently.
- Do not touch .git; read-only git (`git status`, `git log`, `git grep`) is fine.

YOUR SLICE: HTTP ROUTES, AUTHN/AUTHZ (IDOR), CSRF, WEBHOOK, MINIAPP.

A) THE COMPLETE ROUTE TABLE — this is a REQUIRED DELIVERABLE, not optional. Read in FULL:
  - src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php
  - every controller in src/Laravel/Http/Controllers/Dashboard/ (AccountsController, AppsController, DashboardController, OpsController, PassportController, RelayPresenceController, RelaySwitchController, RelayTicketController, TelegramLoginController, TgController, Concerns/ConcernsScopesVault.php)
  - src/Laravel/Http/Controllers/TelegramWebController.php and TelegramWebhookController.php
  - every file in src/Laravel/Http/Middleware/ (RequireTelegramUserSession, ScopeTelegramReadOnly, VerifyMiniAppInitData) IN FULL
  - the service provider's route/middleware registration: src/Laravel/Providers/TeleframeServiceProvider.php (find where middleware aliases, route groups, and the `Route::telegramWebhook` macro are registered)
Produce a table with ONE ROW PER ROUTE: HTTP method | full path (with the prefix the group adds) | middleware stack in order | auth mechanism (session / signed / token / none) | what it MUTATES (read-only vs write, and which table/model/redis key) | is OWNERSHIP checked (owner_type/owner_id or equivalent) | IDOR risk verdict | CSRF exposure verdict (is it inside the `web` group with CSRF, or a stateless/API group without?).
Be EXHAUSTIVE: if a route exists in any controller's `__invoke`/action and is wired in DashboardRoutes.php, it gets a row. If a controller method exists but is NOT routed, say so explicitly (dead controller action = attack surface question).

B) PRIOR-WAVE CLAIMS TO VERIFY INDEPENDENTLY (do not trust them — re-derive yourself):
  - The relay presence/switch routes (`GET/POST accounts/{id}/presence`, `POST accounts/{id}/switch`) were claimed sound because scoped by owner_type/owner_id. Re-derive: read RelayPresenceController, RelaySwitchController, RelayActiveAccount, RelayAccountsCatalog. Is `{id}` bound to the authenticated user, or can user A pass user B's account id? Does the check happen BEFORE the mutation, or after? Is there a TOCTOU?
  - Also check RelayTicketController + src/Laravel/Services/RelayTicketBroker.php: a ticket broker is a classic auth-bypass + replay surface. Is the ticket single-use? Is it bound to a user? Is it compared with hash_equals? Can a ticket be replayed to get another user's vault session? Is there a TTL and is it enforced server-side or only client-side?

C) ROUTES THE PRIOR WAVES DID **NOT** COVER — treat as UNEXAMINED:
  - The MINIAPP: `tg.miniapp` middleware (VerifyMiniAppInitData) + the miniapp stub (look in src/Laravel/Stubs/ and src/Laravel/resources/views/). Questions: Is Telegram WebApp `initData` HMAC actually verified end-to-end? Is the `WebAppData` secret-key derivation correct? Is the comparison `hash_equals`? What EXACTLY happens on a MISSING header — fail open or fail closed? Is `auth_date` freshness actually ENFORCED (is there a max-age)? Can a payload parameter be injected that shifts the data-check-string? Is the query-string re-parse of initData canonical/sorted correctly (duplicate keys, array params like `user`)? Does the middleware set an authenticated identity that downstream routes TRUST, and can that identity be spoofed?
  - The webapp assets / TgController / DashboardController: any route with NO auth? Any route serving a file by path from the request?
  - Diagnostics / doctor / OpsController: does an ops or doctor route leak secrets, internal state, stack traces, env values, or allow a destructive action? Is it authenticated? Is it rate-limited?
  - PassportController + src/Teleframe/Passport/ + src/Core/Passport/: what does it expose, is it authenticated, is it an IDOR?
  - TelegramLoginController: is the login code / password compared in constant time, is there a brute-force throttle, does it leak whether a phone number exists?
  - AppsController / AccountsController: any route mutating a vault record, adding an app, adding an account — authenticated? owner-scoped? CSRF?

D) THE WEBHOOK ROUTE. Find the `Route::telegramWebhook` macro definition and the controller it points at (src/Laravel/Http/Controllers/TelegramWebhookController.php). Answer with quotes:
  - Is the shared-secret verification present on EVERY invocation, before any parsing/mutation?
  - Is the comparison constant-time (`hash_equals`)? Is the secret optional (i.e. if the env var is unset, does it accept anything)?
  - REPLAY PROTECTION: is there any nonce, timestamp, update_id dedup, or sequence check? If an attacker captures ONE valid webhook body, can they replay it to write duplicate/arbitrary rows into the mirror? Trace what the webhook writes (which models/tables).
  - BODY SIZE LIMIT: is there any max size guard before parsing?
  - Can a FORGED webhook (with the secret, or without it) write arbitrary rows — arbitrary chat_id, arbitrary message text, arbitrary file_reference — i.e. does it trust the body as Telegram data with no schema validation?

E) CSRF: identify every state-changing route (POST/PUT/PATCH/DELETE) and state whether it is inside Laravel's `web` middleware group (which carries VerifyCsrfToken) or outside it. A state-changing route outside the `web` group with session-cookie auth and NO CSRF token = CSRF finding. Also check whether the CSRF middleware is EXCLUDED for any prefix, and whether any route authenticates by cookie alone.

METHOD — REFUTE AGGRESSIVELY. The codebase is better than average: prior waves already verified the relay presence/switch scoping as sound. So for every candidate, actively try to REFUTE it before reporting: is the input actually attacker-controlled? Is there a guard earlier in the chain? Is the "vulnerability" only reachable by someone who is already a fully authenticated admin (in which case it is NOT a vuln — say so)? DISCARD anything you cannot make concrete with a named attacker-controlled input and an exact path from input to sink. NO generic checklist items. NO "consider adding rate limiting" unless you name the exact endpoint, the exact request shape an authenticated attacker can hammer, and the concrete resource it exhausts.

RETURN FORMAT:
1. Numbered findings. Each: SEVERITY (Critical/High/Medium/Low/Not-a-bug), file:line, exact QUOTED code, the named ATTACKER-CONTROLLED INPUT, the exact path from input to sink, CONFIDENCE, and an explicit REFUTATION ATTEMPT (what you checked that could have killed it and why it survived).
2. THE COMPLETE ROUTE TABLE (markdown, one row per route, all the columns from A).
3. "RULED OUT" — what you checked and cleared, one line each.
Be terse. If a category has no real finding, say "no real finding" — do not pad.

I'll start by mapping the repository structure and reading the routing files.

Now the service provider (route/macro registration) and all middleware.

Now dispatching parallel subagents for the two largest unexplored areas while I continue the route/CSRF analysis.

Verifying the Critical passport claim independently before I report it.

Critical finding independently confirmed. Now collecting the webhook/TgXSS slice.

Still tracing the webhook dedup path. Continuing to wait.

Key independent finding: `TelegramUpdateReceived` has **no** package-registered listener. Let me confirm the webhook's default sink is inert.

This is decisive: the webhook's default sink is an event with no package listener. Now collecting the subagent's independent trace.

Both subagents returned. Verifying my own `/ops` finding before writing up.

All three slices complete. Here is the audit.

---

# 1. FINDINGS

## Finding 1 — CRITICAL — Anonymous Passport login authenticates on an unauthenticated, forgeable claim → account takeover

`src/Laravel/Http/Controllers/Dashboard/PassportController.php:741-756`
```php
$email = $this->plainClaim($source['email'] ?? $request->input('email'));
if ($email !== null) {
    $elements[] = ['type' => 'email', 'email' => $email];
}
$phone = $this->plainClaim($source['phone_number'] ?? $request->input('phone_number'));
if ($phone !== null) {
    $elements[] = ['type' => 'phone_number', 'phone_number' => $phone];
}
```
Forwarded verbatim at `:697-708`, consumed as *verified* at `PassportVerifiedClaims.php:167-176` (reads only `type` + `email`; **no element-level `data`/`hash`/`secret` is ever checked**), then **selects** the user row at `PassportAnonymousLoginService.php:331-333` → `:457-474` (`$userClass::query()->where($column,$value)->first()`), then `Auth::guard()->login($user)` at `PassportServiceProvider.php:446-463`.

- **Attacker-controlled input:** top-level `email` / `phone_number` on the POST body of `GET|POST <prefix>/passport/login/callback`; plus `passport_data.data[]` (forwarded verbatim, `elements()` at `:716-730`).
- **Path:** body → `claimElements()` → `passportData()['data']` → `PassportVerifiedClaims::fromPassportData()` → `verifiedIdentityField()` → `find()` → `login()`.
- **Why the crypto doesn't save it:** `PassportDecryptor` is correct (`hash_equals` at `:263`, RSA-OAEP only) but it only proves the sender knows a plaintext **they chose** — it is not a signature. The bot's RSA **public** key is served to anonymous callers at `PassportController.php:416` (`'public_key' => $config->publicKey()`), so an attacker self-encrypts, self-hashes, and every check is self-consistent.
- **Requires:** `teleframe.passport.anonymous_login = true` (default **false**, `config/teleframe.php` / `PassportConfig.php:174-178`). No Telegram account or bot interaction needed.
- **REFUTATION ATTEMPT — four, all failed:** (a) Is the claim bound to the ciphertext? No — `decryptDataCredentials()` exists but is **never called on this path**; the §5 `Credentials` blob structurally carries no email to cross-check. (b) Does the authenticated path have a guard this lacks? Yes — `FieldIdentityResolver::confirm()` at `:161` (`return (int)$key === $sessionUserId ? $user : null`), which *confirms* rather than *selects*. The anonymous service's own docblock at `:73` states the rule it violates: *"A CLAIM MAY CONFIRM THE BOUND USER; IT MAY NEVER SELECT ONE"*. (c) Does `unknown_user => 'refuse'` help? No — the forged email **matches** a row, so it never reaches the refuse branch at `:345`. (d) Does `require_verified` help? It is only called from `PassportLoginService::chain()` (`:223`), never from the anonymous chain; and it merely tests `$payload->claims()->types() !== []`, which the attacker supplies.
- **CONFIDENCE: High.** I independently re-read `:694-760` and `:405-420` and confirmed the claimElements wrap, the verbatim forwarding, and the public-key disclosure.

## Finding 2 — MEDIUM — `GET <prefix>/ops` is the only dashboard route with **no tenant scoping**: cross-tenant leak of account ids and unredacted ingest error text

`src/Laravel/Http/Controllers/Dashboard/OpsController.php:29-32` (no `ConcernsScopesVault`, unlike every other vault route in `DashboardRoutes.php`):
```php
public function show(): JsonResponse
{
    return new JsonResponse($this->readModel()->snapshot()->toArray());
}
```
Output shape, `src/Teleframe/Supervisor/OpsSnapshot.php:62-66`: `'dead_letters' => $this->deadLetters`. Projection, `OpsReadModel.php:200-207`: `'account_id' => (int) ($fields['account_id'] ?? 0), 'error' => (string) ($fields['error'] ?? '')`. Population, `src/Teleframe/Bus/IngestConsumer.php:498`:
```php
$this->deadLetter($fields, 'ingest-failed', $e->getMessage());
```
`$e` is `\Throwable` from the mirror-ingest `try` block (`:463-478`), so `QueryException` messages carrying SQL + bound values (i.e. peer Telegram message text) are stored raw. **No `ExceptionRedactor` on this path** (it exists and is used only in `TelegramLoginController.php:184`).

- **Attacker-controlled input:** the response body of `GET <prefix>/ops`, specifically `dead_letters[].account_id` and `dead_letters[].error`.
- **Sink:** the JSON response, straight to the caller.
- **Path:** ingest failure → `$e->getMessage()` → Redis `tg:stream:dead-letter` → `OpsReadModel::deadLetters()` → `OpsSnapshot::toArray()` → `OpsController::show()`.
- **REFUTATION ATTEMPT:** I tried to kill it three ways. (a) *Is the raw `update` blob projected?* No — I read the projection at `OpsReadModel.php:200-207`; only `id/reason/error/account_id/ts` are returned, so **full message payloads are not leaked** — that materially caps severity. (b) *Is it admin-only?* No — the guard is plain `['web','auth','tg.readonly']` (`DashboardRoutes.php:65-68`); any logged-in host user reaches it. (c) *Is it empty in practice?* No — the DL stream exists precisely because ingest failures occur. It survived as Medium, not High, because (a) holds.
- **CONFIDENCE: Medium-High.** Severity depends on the host being multi-tenant — which is the model's explicit design (`owner_type`/`owner_id` scoping on every sibling route).

## Finding 3 — LOW — `POST <prefix>/apps` leaks cross-tenant app-label existence via a *global* uniqueness check

`src/Laravel/Http/Controllers/Dashboard/AppsController.php:52-54`:
```php
if (TelegramApp::query()->where('label', $data['label'])->exists()) {
    return response()->json(['message' => 'An app with that label already exists.'], 422);
}
```
- **Attacker-controlled input:** `label` on the POST body.
- **Path:** `label` → unscoped `TelegramApp::query()->where('label',...)` → 422/201 discriminator.
- **Effect:** any authenticated user can enumerate whether *another tenant* registered a given label, and can squat a label to block a legitimate tenant (the DB index is global: `2026_09_09_000200_create_telegram_apps_table.php:22` `$table->string('label',255)->unique()`).
- **REFUTATION ATTEMPT:** I checked whether the scoping concern runs first — it does not; this query bypasses `scopedApps()` entirely. The comment justifies it as a necessity, and it is one — but the *error message* need not be the global answer. It survives as Low: oracle, not disclosure, and behind `auth`.
- **CONFIDENCE: High** (mechanism), **Low** (impact).

## Finding 4 — LOW — `POST <prefix>/telegram/verify` and `/password` never check that the caller owns `login_id`

`src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:105-118` and `:146-156`:
```php
$state = $this->getState((string) $data['login_id']);
if ($state === null) {
    return response()->json(['message' => 'Login session expired. Start again.'], 410);
}
$scope = $this->scope($state);
```
`$state['user_id']` is written at `:83` and used at `:226` to set `owner_id`, but `$request->user()` is **never compared** to it on `verify`/`password` (contrast `start()` at `:60-63`, which does check).

- **Attacker-controlled input:** `login_id` (POST body) — a UUIDv4 held by the victim's browser.
- **Path:** `login_id` → `Cache::get('telegram_login:'.$id)` → `scope($state)` → `finalize()` → `TelegramAccount::save()` with `owner_id = $state['user_id']`.
- **Honest impact bound:** the created account is owned by the **victim**, and the response is `AccountsController::payload()`, which carries **no session string** (`AccountsController.php:55-65`). So the attacker gains no credential. The demonstrable effect is premature/unauthorized finalization of a victim's login.
- **REFUTATION ATTEMPT:** I looked for privilege escalation and found none — the ownership written is the victim's, and no secret is returned. It survives only as a missing-authorization-check / integrity issue, hence Low, and only if a `login_id` leaks (browser history, proxy log, referrer).
- **CONFIDENCE: High** (mechanism), **Low** (impact).

## Finding 5 — LOW — No rate limit on `POST <prefix>/telegram/start`, which drives an outbound Telegram RPC and unbounded cache writes

`DashboardRoutes.php:106` registers it in the plain `['web','auth','tg.readonly']` group; `DashboardRoutes.php:173-176` shows throttling is applied *only* to the anonymous passport pair. `TelegramLoginController::start()` calls `$auth->sendPhoneCode(...)` (`:69`) and then `putState()` (`:96`) → `Cache::put(..., now()->addMinutes(15))` (`:262-266`), storing an encrypted session export per call.
- **Named shape:** `POST <prefix>/telegram/start {"app_id":<own app>,"phone":"+1000000000N"}` repeated.
- **Resource exhausted:** the host cache (one encrypted session blob per call, 15-min TTL) and Telegram's per-`api_id` flood limit, which degrades the *victim's own* app credentials.
- **REFUTATION ATTEMPT:** I checked whether `auth` gates it — it does, so this is **not** an unauthenticated flood; and Telegram itself returns `FLOOD_WAIT`, which is surfaced as a 422. Not Critical. Reporting because the shape and resource are nameable, which the brief requires.

## Finding 6 — INFO — Webhook has no body-size guard (code level)

`src/Laravel/Providers/TeleframeServiceProvider.php:963-964`:
```php
$router->macro('telegramWebhook', function (string $uri = 'telegram/webhook') use ($router) {
    return $router->post($uri, TelegramWebhookController::class);
});
```
No middleware, and `$request->json()->all()` (`TelegramWebhookController.php:61`) parses unbounded. **REFUTATION:** bounded upstream by PHP `post_max_size`, and the reachable attacker already holds the shared secret. Defence-in-depth only — not a real vulnerability.

---

# 2. THE COMPLETE ROUTE TABLE

**Group A** — prefix `config('teleframe.dashboard.prefix')` (default `teleframe`), middleware `['web','auth','tg.readonly']` (`DashboardRoutes.php:58-68`). **Registered only if the host calls `Teleframe::routes()` / `DashboardRoutes::register()`** — not automatic. `web` ⇒ Laravel's `VerifyCsrfToken` applies.

**Group B** — same prefix, middleware `['web','throttle:N,1']`, `N = teleframe.passport.login_rate_limit` (default 10) (`DashboardRoutes.php:173-186`).

**Macros** — host-mounted only, never auto-registered.

| # | Method | Full path | Middleware (order) | Auth mechanism | Mutates | Ownership checked | IDOR | CSRF |
|---|---|---|---|---|---|---|---|---|
| 1 | GET | `<prefix>/` | `web`,`auth`,`tg.readonly` | session | read (Blade shell) | n/a | none | GET — n/a |
| 2 | GET | `<prefix>/apps` | `web`,`auth`,`tg.readonly` | session | read `telegram_apps` | ✅ `owner_type`+`owner_id` (`ConcernsScopesVault:24`) | none | GET — n/a |
| 3 | **POST** | `<prefix>/apps` | `web`,`auth`,`tg.readonly` | session | **WRITE** `telegram_apps` (insert) | ✅ on insert (`:60-61`) | none | **protected** (`web`) |
| 4 | **DELETE** | `<prefix>/apps/{id}` `whereNumber` | `web`,`auth`,`tg.readonly` | session | **DELETE** `telegram_apps` | ✅ `scopedApps()->whereKey()` **before** delete (`:69`) | none | **protected** (`web`) |
| 5 | GET | `<prefix>/accounts` | `web`,`auth`,`tg.readonly` | session | read `telegram_accounts` | ✅ | none | GET — n/a |
| 6 | **DELETE** | `<prefix>/accounts/{id}` `whereNumber` | `web`,`auth`,`tg.readonly` | session | **DELETE** `telegram_accounts` | ✅ before delete (`:39`) | none | **protected** |
| 7 | **POST** | `<prefix>/accounts/{id}/ticket` | `web`,`auth`,`tg.readonly` | session | **WRITE** cache `telegram_relay_ticket:*` | ✅ before mint (`:50`) | none | **protected** |
| 8 | **POST** | `<prefix>/relay/redeem` | `web`,`auth`,`tg.readonly` | session | **DELETE** cache key (single-use consume) | ❌ deliberately not tenant-scoped — ticket *is* the authz (`:71-90`) | none (256-bit random ticket) | **protected** |
| 9 | GET | `<prefix>/accounts/{id}/presence` | `web`,`auth`,`tg.readonly` | session | read registry + `account:{id}:updates` announce | ✅ before announce (`:45`) | none | GET — n/a |
| 10 | **POST** | `<prefix>/accounts/{id}/presence/touch` | `web`,`auth`,`tg.readonly` | session | **WRITE** PSR-16 relay session | ✅ before mutate (`:69`) | none | **protected** |
| 11 | **POST** | `<prefix>/accounts/{id}/switch` | `web`,`auth`,`tg.readonly` | session | **WRITE** `relay:active:account:<scope>` | ✅ before switch (`:40`); scope = `User::class#id` (`:80-85`) | none | **protected** |
| 12 | GET | `<prefix>/tg` | `web`,`auth`,`tg.readonly` | session | read `telegram_accounts` + mirror chats | ✅ `scopedAccounts()` + `forAccount()` | none | GET — n/a |
| 13 | GET | `<prefix>/ops` | `web`,`auth`,`tg.readonly` | session | read Redis strikes/DL/backlog | ❌ **NOT tenant-scoped** | **cross-tenant** (Finding 2) | GET — n/a |
| 14 | **POST** | `<prefix>/telegram/start` | `web`,`auth`,`tg.readonly` | session | **WRITE** cache `telegram_login:*`; outbound `auth.sendCode` | ✅ app owner-scoped (`:55`); no throttle | none (rate limit — Finding 5) | **protected** |
| 15 | **POST** | `<prefix>/telegram/verify` | `web`,`auth`,`tg.readonly` | session | Telegram RPC + cache delete | ⚠️ `login_id` **not owner-checked** (Finding 4) | Low | **protected** |
| 16 | **POST** | `<prefix>/telegram/password` | `web`,`auth`,`tg.readonly` | session | Telegram RPC + cache delete | ⚠️ same as #15 | Low | **protected** |
| 17 | GET | `<prefix>/passport` | `web`,`auth`,`tg.readonly` | session | read own claims | ✅ session-bound | none | GET — n/a |
| 18 | GET\|POST | `<prefix>/passport/start` | `web`,`auth`,`tg.readonly` | session | **WRITE** cache nonce marker | ✅ session-bound | none | GET exempt by framework; POST protected |
| 19 | GET\|POST | `<prefix>/passport/callback` | `web`,`auth`,`tg.readonly` | session | **WRITE** identity binding | ✅ `FieldIdentityResolver::confirm()` | none | GET exempt by framework |
| 20 | GET\|POST | `<prefix>/passport/login/start` | `web`,`throttle:N,1` — **no `auth`** | session-fingerprint only | **WRITE** cache marker + nonce | n/a (anonymous by design) | — | **protected** |
| 21 | GET\|POST | `<prefix>/passport/login/callback` | `web`,`throttle:N,1` — **no `auth`** | session-fingerprint only | **`Auth::login()`** | ❌ **selects user by unauthenticated claim** — **Finding 1** | — | **protected** |
| 22 | POST | `<uri>` (default `telegram/webhook`) | **none** | header `X-Telegram-Bot-Api-Secret-Token`, `hash_equals`, 503 if unset | dispatches `TelegramUpdateReceived` — **zero package listeners ⇒ inert** | n/a | none | n/a (stateless, no cookie auth) |
| 23 | GET | `/tg/{path?}` (`where path=.*`) | `tg.auth`,`tg.readonly` + host's | `Auth::check()`, fails **closed** on throw | reads `tgweb/dist` only; `realpath` + `..` guard | n/a | none | GET — n/a |
| 24 | — | `tg.miniapp` | *alias only* | initData HMAC | — | — | — | — |

**`tg.miniapp` is registered as a middleware alias (`TeleframeServiceProvider.php:942`) and is attached to ZERO package-owned routes.** It is a documented host-facing primitive only.

**Dead controller actions: none.** Every public method on every dashboard controller is routed.

---

# 3. RULED OUT

- **MiniApp `initData` HMAC** — `VerifyMiniAppInitData.php:84` `hash_hmac('sha256',$botToken,'WebAppData',true)` matches Telegram's spec (key/message order correct); `:87` `hash_equals`; canonical `ksort` + `"\n"` join, `hash` excluded (`:63-68`).
- **MiniApp freshness** — `:108-110` enforces `auth_date` max-age **after** `hash_equals` (correct order); `:135-140` fails **closed** on missing/unparseable `auth_date`; default 1800s (`:174`); 60s future-skew tolerance (`:151`).
- **MiniApp fail-open** — missing header ⇒ `401` (`:24`); missing bot token ⇒ `500` (`:33`); bad HMAC ⇒ `403` (`:38`). No fail-open path.
- **MiniApp identity spoofing** — middleware sets only `$request->attributes->set('telegram_user', …)` (`:41`); it calls **no** `Auth::login()`, so it cannot mint a session.
- **MiniApp data-check-string injection** — a duplicate `user=` key is last-write-wins, but the HMAC is computed over the *same* reconstructed map, so it cannot be forged without the bot token.
- **`GET accounts/{id}/presence` + `/switch` IDOR** (prior-wave claim) — **independently re-derived and confirmed sound.** `scopedAccounts()` filters `owner_type`+`owner_id` from `$request->user()` *in the same query* as `whereKey($id)` (`RelayPresenceController.php:45`, `RelaySwitchController.php:40`), and `whereKey(0)` yields zero rows when unauthenticated (`ConcernsScopesVault.php:42`) — so the ownership predicate is evaluated **in SQL, atomically with the lookup**. **No TOCTOU**: there is no read-then-write window; the mutation consumes the already-scoped model. Switch additionally namespaces the write key by `User::class#id` (`RelaySwitchController.php:50,80-85`).
- **Relay ticket replay** — `RelayTicketBroker.php:78` mints `Str::uuid().bin2hex(random_bytes(32))` (256-bit); consumption is a **single atomic** `GET`+`DEL` Lua script (`:40-46`, `:205-211`); TTL is server-side `Cache::put(..., $expiresAt)` (`:82-91`), min 60s; the fallback path is explicitly documented as best-effort. Ticket cannot be replayed.
- **Webhook secret verification** — `TelegramWebhookController.php:30-34`, `hash_equals`, checked **before** any parsing; unconfigured secret ⇒ **503 fail-closed** (`:49-53`), not accept-anything.
- **Webhook → DB write / replay / forgery** — the controller's only sink is `TelegramUpdateReceived::dispatch()` (`:69`), and I independently confirmed **no listener is registered for that event anywhere in `src/`** (provider registers only `UpdateStored` ×3 and `TelegramSessionRevoked` at `:995,1001,1009,1021`). No `update_id` column exists in any migration. **There is no edge from the webhook to any INSERT.**
- **Stored XSS in `/tg`** — zero `{!!` in any Blade file; `tg.blade.php:71` renders the user-controlled account `label` via `{{ }}`; `:159`/`:168` render Telegram-controlled chat titles and message previews via `{{ }}`; `live_endpoint` is rendered as text (`:120`), never in `href`/`src`/`fetch()`.
- **Credential exposure in `/tg`** — `has_session` is a boolean only (`AccountsController.php:63`); the payload array contains no `session`/`api_hash`/`auth_key` key.
- **CSRF** — the package ships **no** CSRF exclusion and **no** `withoutMiddleware` anywhere. Every state-changing route (#3,4,6,7,8,10,11,14,15,16,18,19,20,21) is inside the `web` group. The only middleware-free route (#22) is stateless and authenticated by header — not cookie auth.
- **Passport nonce/session binding** — marker is `bin2hex(random_bytes(16))` with TTL; stored as SHA-256 digests, never raw; consumed via `getAndDelete()` on atomic stores; compared with `hash_equals` via `SessionFingerprint::matches()`; the fingerprint check is enforced at `PassportAnonymousLoginService.php:279` with non-nullable types so it cannot be omitted.
- **Passport mass assignment / secret leakage** — no `$user->fill($attackerArray)` anywhere; logs record only `[$e::class, $method]` + elapsed ms; all decrypt failures collapse to one constant `DECRYPT_ERROR` (sound padding-oracle defence); refusal messages carry **type names only**.
- **`/tg` path traversal** — `..` rejected (`TelegramWebController.php:80`) **and** `realpath` + prefix check on `$distPath` (`:84-86`).
- **`tg.auth` fail-open** — `RequireTelegramUserSession.php:76-78` catches `Throwable` and returns `false` (deny).

---

### Note on prior-wave claims I was asked to re-derive
Both relay claims verified sound, and I found the reasoning to be *stronger* than stated: ownership is enforced **inside the SQL query**, not as a separate check-then-mutate step, so the TOCTOU class of bug is structurally absent rather than merely absent by inspection. The genuine gap in the dashboard is the one route — `/ops` — that opted out of tenant scoping entirely (Finding 2).
