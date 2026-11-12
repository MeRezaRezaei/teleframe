READ-ONLY security re-derivation lane. Repo: /home/me/Documents/projects/teleframe. You are at LEVEL L3 (nested narrow operations agent). You OWES: re-derive TWO claims — (a) an UNTHROTTLED `telegram/start` ENDPOINT, and (b) the security posture of the MINIAPP HMAC verification middleware. You MUST NOT: edit/create/stage/commit/revert/stash/checkout any file, run migrations, run `php artisan teleframe:*`, write to any DB, read `.env` contents, print any real credential, make any real outbound HTTP request, or re-plan/widen scope beyond these two claims. If a command could hang, bound it: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit code 124 is a named failure you must report. On ANY error (429, timeout, network), retry the SAME command ~10s later; never exit early.

PART A — `telegram/start` throttle:
1. Locate the route definition for the Telegram auth start endpoint (likely `telegram/start`, maybe a `Route::telegramWebhook` macro or a named route in `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` or a routes file). Quote the exact route line with file:line INCLUDING the full middleware stack.
2. Prove (or refute) there is NO throttle middleware on it. Search the whole repo for `throttle`, `RateLimiter`, `ThrottleRequests`, `->middleware(` and report every throttle application site with file:line, so the absence is evidenced by the complete inventory, not by assertion.
3. Note what the endpoint actually DOES (does it hit Telegram upstream? create DB state?) — this determines whether unthrottled is a DoS/amplification risk or a benign read. Quote the controller action.
4. Severity: be precise. Is the auth layer (Telegram itself) a rate limiter? Say what the residual risk is.

PART B — miniapp HMAC:
1. Read `src/Laravel/Http/Middleware/VerifyMiniAppInitData.php` fully. Quote the lines computing the HMAC and the lines comparing it (hash_equals? constant-time? loose ==?).
2. Determine: is the secret read from config/env? Is a MISSING or EMPTY secret a FAIL-CLOSED or FAIL-OPEN (skip verification)? Quote both branches explicitly.
3. Also check `src/Laravel/config/teleframe.php` for the miniapp secret key and its shipped DEFAULT value (is it null? empty string? a literal placeholder?). Quote it. Do NOT read `.env` contents.
4. Determine whether the hash comparison is case-normalized (Telegram docs use base64url data_check_string + HMAC-SHA256) and whether that's done correctly.

RULES OF EVIDENCE: every claim needs `file:line` and a QUOTED line of code. If you cannot prove something, say EXACTLY "COULD NOT RE-DERIVE" and say what you looked at. Do NOT restate a summary as fact. Overstated/wrong claims are a valued result — say so explicitly.

RETURN (concise): a findings list. For each: severity, file:line, quoted code (short), trigger, confidence. Then one line each for: does "unthrottled telegram/start" SURVIVE, and is the miniapp HMAC verification correct and fail-closed.

I'll re-derive both claims read-only. Starting with route and throttle inventory searches in parallel.

Interesting — there IS a throttle helper. Let me read the routes file fully.

`telegram/start` sits in the `['web','auth']` group. Now the controller + PART B.

Confirmed: `telegram/start` is registered in exactly ONE place, and the ONLY `throttle:` application in the whole repo is the passport anonymous login. Let me verify the config's miniapp section and default `bot_token`, and confirm there's no throttle macro applied elsewhere (e.g. global middleware in the service provider).

Both claims re-derived. Evidence below.

---

## PART A — `telegram/start` throttle

**A1. Route line + middleware stack — REFUTES the "unreachable/public" framing**

`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:106`
```php
$router->post('telegram/start', [TelegramLoginController::class, 'start'])->name('teleframe.telegram.start');
```
It carries **no route-local middleware**. It inherits its group middleware from `DashboardRoutes.php:65-68`:
```php
'middleware' => array_values(array_unique([
    ...($middleware ?? Arr::wrap($cfg['middleware'] ?? ['web', 'auth'])),
    'tg.readonly',
])),
```
Shipped default, `src/Laravel/config/teleframe.php:193`: `'middleware' => ['web', 'auth'],`

**So the effective stack is `web`, `auth`, `tg.readonly` — the endpoint is NOT anonymous.** Test corroborates: `tests/Laravel/Http/Dashboard/TelegramLoginFlowTest.php:59` uses `->actingAs($user)->postJson('/teleframe/telegram/start', ...)`.

**A2. Complete throttle inventory — absence is evidenced, not asserted**

Every `throttle` *application site* in `src/` is exactly one:
- `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:175` — `$middleware[] = 'throttle:'.$limit.',1';`

and it applies **only** to the anonymous passport pair (`:182-185`, `passport/login/start` + `login/callback`), inside `registerAnonymousPassportRoutes()` (`:163`). `grep -rn "throttle:" src/` returns that line plus a docblock at `:151`. No `RateLimiter::for`, no `ThrottleRequests` registration, no global throttle, none in `TeleframeServiceProvider.php`.

**CONFIRMED: `telegram/start` has no throttle.** But note the irony — the package's own docblock at `:151-152` states the exact principle the login routes violate: *"an unauthenticated authentication endpoint is a credential-guessing surface, so it ships throttled."* The code applies that principle to passport login and not to the MTProto login.

**A3. What the action does — NOT a benign read**

`TelegramLoginController.php:69-74`:
```php
$result = $auth->sendPhoneCode(
    $phone,
    (int) $app->api_id,
    (string) $app->api_hash,
    $dcId,
);
```
Per request it: opens an outbound MTProto connection to Telegram, calls `auth.sendCode` upstream, and writes an encrypted blob to cache (`:96` → `putState` → `:262` `Cache::put`). It also runs `uniqueLabel()` (`:291`) which loops `SELECT` queries — not reached on the start path. So: **upstream Telegram call + per-request cache write**, on every call.

**A4. Severity: LOW–MEDIUM, and the sharp edge is the shared `api_id`**

Telegram itself is a rate limiter (`FLOOD_WAIT`, `PHONE_CODE_EMPTY` on repeat). That bounds the *per-phone-number* attack, and it is a real control — it is why this is not HIGH. The residual risk the auth layer does **not** cover:

- The flood limit attaches to the **phone number**, while the cost lands on the **operator's shared `api_id`/`api_hash`** taken from the vault row (`:71-72`). A single authenticated session (or one buggy dashboard loop) sending codes to many *different* numbers never trips a per-number limit, and Telegram's response to that pattern is rate-limiting or **banning the api_id** — a shared-credential availability event affecting every account on that app, not just the caller.
- No in-app ceiling, so the request rate is bounded only by PHP worker concurrency. Each request is a full TCP+MTProto handshake — cheap to request, expensive to serve.

Net: **not an unauthenticated DoS; an authenticated credential-abuse / shared-api_id-burn risk.** Worth a throttle; not an emergency.

**Adjacent finding (same route group, same file:107):** `telegram/verify` takes `'code' => ['required','string','max:12']` (`:109`) and calls `signInWithCode` (`:120`) with **no attempt counter** against the parked state — the state is only invalidated at `finalize` (`:236`). That is the actual credential-guessing surface in this flow, and it is the one with no cap. Flagging as adjacent, not as part of claim (a).

---

## PART B — miniapp HMAC

**B1. HMAC computation and comparison — correct, constant-time**

`VerifyMiniAppInitData.php:84-89`:
```php
$secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
$calculatedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

if (!hash_equals($calculatedHash, $hash)) {
    return null;
}
```
`hash_equals` — constant-time, correct. Secret key derivation matches Telegram's spec (`HMAC_SHA256(<bot_token>, "WebAppData")` with the constant as key; note arg order in `hash_hmac(algo, data, key)` is right: data=`$botToken`, key=`WebAppData`). Comparison is **case-sensitive**, which is correct — Telegram emits lowercase hex.

**B2. Missing/empty secret → FAIL-CLOSED** ✔

`:32-34`:
```php
if (!$botToken) {
    return response()->json(['error' => 'Bot token not configured on server'], 500);
}
```
Loose falsy check, so `null`, `''`, and `'0'` all refuse. Missing `initData` also refuses (`:23-25`, 401). Freshness is enforced **after** signature verification (`:108`, with the rationale at `:106`) and **fails closed on absent `auth_date`** (`:135-140`, `return false`). The comment at `:137` explicitly says the fail-open variant "made the guard's copy necessary" — the historical fail-open was fixed here.

**B3. Config default — no shipped secret, no placeholder**

`src/Laravel/config/teleframe.php:57`:
```php
'bot_token' => env('TELEGRAM_BOT_TOKEN'),
```
Default is `null` (env unset). There is **no separate "miniapp secret" key** — the miniapp HMAC key is derived from the bot token, which is correct per Telegram's scheme. Freshness window at `:110`: `'miniapp_auth_max_age' => (int) env('TELEFRAME_MINIAPP_AUTH_MAX_AGE', 1800),`. No `.env` read.

**B4. Case/encoding normalization — correct**

`:51-81` splits on `&`, `urldecode`s both sides (`:60-61`), drops `hash` (`:63-64`), `ksort` (`:75`), rejoins `k=v` with `\n` (`:79-81`). That matches Telegram's documented `data_check_string`. Two sub-points worth stating precisely:
- `urldecode` (not `rawurldecode`) is the **correct** choice here — Telegram percent-encodes and does not use `+`-for-space.
- `ksort($params)` uses default `SORT_REGULAR`. Safe in practice because Telegram's keys are non-numeric (`auth_date`, `query_id`, `user`, …); a purely numeric key would sort numerically rather than lexicographically. Theoretical only, not exploitable.

Also fail-closed on degradation: a duplicate key collapses via `$params[$key] = $value` (`:66`) so the rebuilt string diverges from Telegram's and the HMAC fails. And `hash === null || empty($params)` refuses (`:70-72`).

One minor non-security note: `:31` calls `env('TELEGRAM_BOT_TOKEN')` outside config, which returns `null` under `config:cache`. The four `config()` lookups ahead of it (`:27-30`) are what actually carry a cached-config deployment, so this is a redundancy, not a break.

---

## Findings

| # | Severity | Location | Finding | Trigger | Confidence |
|---|---|---|---|---|---|
| A1 | INFO | `DashboardRoutes.php:106`, `:65-68`, `config/teleframe.php:193` | `telegram/start` has **no** route-local middleware; inherits `web`+`auth`+`tg.readonly` — **not** an anonymous endpoint | any request | **HIGH** |
| A2 | LOW–MED | `DashboardRoutes.php:106` | No throttle on `telegram/start`; sole `throttle:` site in repo (`:175`) covers only anonymous passport login | authenticated dashboard user loops the call | **HIGH** (absence proven by full inventory) |
| A3 | LOW–MED | `TelegramLoginController.php:69-74` | Each call = outbound MTProto connect + `auth.sendCode` + cache write; flood limit is per-phone, cost lands on shared `api_id` | authenticated abuse or buggy loop | **HIGH** |
| A4 | MED | `TelegramLoginController.php:107-125` (adjacent) | `telegram/verify` has no attempt cap; state survives until `finalize` (`:236`) | authenticated, valid `login_id` | **HIGH** |
| B1 | NONE | `VerifyMiniAppInitData.php:84-89` | HMAC derivation spec-correct; `hash_equals` constant-time; case-sensitive | — | **HIGH** |
| B2 | NONE | `VerifyMiniAppInitData.php:32-34`, `:23-25`, `:135-140` | **Fail-closed** on missing/empty token, missing initData, and missing `auth_date` | misconfiguration | **HIGH** |
| B3 | NONE | `config/teleframe.php:57` | Default `null`, no literal placeholder, no separate miniapp key (derived from bot token, per spec) | fresh install | **HIGH** |
| B4 | LOW | `VerifyMiniAppInitData.php:75` | `ksort` default `SORT_REGULAR`; only divergent for all-numeric keys, which Telegram does not emit | — | **MEDIUM** (theoretical) |

**COULD NOT RE-DERIVE:** whether a *specific host deployment* adds its own throttle — that lives in the consuming app's `Kernel.php`/route registration, outside this repo. Package-side answer is definitive.

---

## Verdict lines

- **"unthrottled telegram/start" — SURVIVES as a literal fact, but the finding as usually stated is OVERSTATED.** It is unthrottled, yes; it is *not* anonymous, and the residual risk is an authenticated shared-`api_id` burn / flood-ban, not an unauthenticated DoS. Rate it LOW–MEDIUM and fix the description, or the fix will be aimed at the wrong threat.
- **Miniapp HMAC: CORRECT and FAIL-CLOSED.** Spec-conformant derivation, `hash_equals`, freshness enforced post-verification, and a hard refusal on missing or empty secret. No defect found.
