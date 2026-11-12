L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB or network. NEVER read `.env` contents or print a real credential/session string. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: SECURITY, tree-wide. Report only REAL reachable issues with a concrete attacker-controlled input — no generic checklist items.

HUNT:
1. Secret leakage: find every place a session string, bot token, `access_hash`, vault passphrase, or `TF_VAULT_KEY` could reach a log line, an exception message, a stack trace, a PSR-16 cache key, a URL query string, a file path, or a CLI `--verbose` output. The repo has a credential guard (`php bin/scan-credentials.php`) — that scans the TREE, not runtime output, so runtime leakage is invisible to it. Quote the code.
2. Deserialization: grep `unserialize(`, `json_decode` into objects, `eval`, `create_function`, `call_user_func` with a variable, `preg_replace` with the `/e` modifier, `extract()` on untrusted input, `include`/`require` with a variable path. Prior wave noted `FilesystemCache` uses `unserialize()` on a cache file — is that file attacker-writable? What class does it allow?
3. Path traversal / arbitrary file write: every place a filename, key, bucket name or peer name from Telegram (ATTACKER-CONTROLLED — a malicious peer can name a sticker set, a dialog, a file) reaches a filesystem path. Prior waves found `assertSafeRelativePath`/`assertWriteTargetSafe` on the backup restore path and confirmed them sound — so check the OTHER paths: media download, store chunk paths, cache file paths, export/log/temp files.
4. Injection: `proc_open`/`exec`/`shell_exec`/`system`/`popen` and `DB::raw()` with interpolation. Prior wave confirmed the dumpers use an argv ARRAY (safe) — find any OTHER shell or raw-SQL call that builds a string from config, input or a Telegram-controlled value. Note `DB::raw` with user input is SQL injection.
5. AuthN/AuthZ on every HTTP route: read `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` and `src/Laravel/Http/Middleware/` in full and produce a table of EVERY route: method, path, middleware stack, what it mutates, and whether ownership is checked. Prior waves verified the relay presence/switch routes are sound (scoped by owner_type/owner_id) — verify INDEPENDENTLY and cover the routes they did NOT (the miniapp, the webapp assets, the diagnostics/doctor, any webhook route). Find any route with no auth, or an IDOR, or a CSRF gap (a state-changing route outside the `web` group).
6. Webhook route: `Route::telegramWebhook` macro. Find: missing signature verification, missing replay protection (a replayed webhook), missing body-size limit, and whether a forged webhook can write arbitrary rows into the mirror.
7. Miniapp: `tg.miniapp` middleware + the miniapp stub. Is Telegram WebApp `initData` HMAC actually verified? Is it constant-time (`hash_equals`)? What happens on a missing header? Prior waves did NOT cover this — treat it as unexamined.
8. Timing attacks: any `==`/`===` on a secret, a MAC, or a hash instead of `hash_equals`.
9. SSRF: any outbound URL built from config or from Telegram data (a `photo` URL, a `file_reference`, a CDN endpoint). A malicious peer cannot set arbitrary URLs, but check if config or a method argument can.
10. Rate limiting / abuse: any endpoint an authenticated user can hammer (an export, a reindex, a prune, a backup restore) with no throttle.

METHOD: for each finding name the ATTACKER-CONTROLLED input and the exact path from input to sink. REFUTE aggressively — a prior wave's IDOR/CSRF checks were sound, so the codebase is better than average here; do not manufacture findings.

You MAY nest children (L3, depth cap 5) — split secrets+deserialization | routes+authz+miniapp | traversal+injection. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, attacker-controlled input, sink, confidence+refutation) PLUS the complete route table. Then "RULES OUT".

I'll start by orienting in the repo, then fan out nested read-only lanes per Law 1.

Found a hot lead already (`MessageCompiler` extract+include). Fanning out three L3 lanes while I dig into the top candidates myself.

Clean exception hygiene. Let me collect the lanes.

Lane A returned. Verifying its top finding myself while collecting the others.

Finding confirmed independently. Waiting on the routes lane.

While that lane finishes, I'll independently verify the webhook replay question myself — it was flagged as under-covered.

Good — the validator sits on the operator's send path, not the ingest path, so those interpolations aren't attacker-controlled. Checking the routes lane.

Finding 1 is Critical — I must verify it independently before reporting it.

The crux is `verifiedIdentityField` — does it enforce crypto verification before selecting? Let me read it.

Verified independently. Reporting.

---

# SECURITY HUNT — teleframe, tree-wide (read-only)

**Method:** L2 lane + 3 nested L3 lanes (secrets/deser/timing · routes/authz/miniapp · traversal/injection/SSRF/rate). I re-derived every headline finding myself. All work read-only; no file touched, no `artisan`, no DB, no network. **Zero exit-124s.**

## FINDINGS

### 1. CRITICAL — Anonymous Passport login authenticates on a forgeable claim → full account takeover
`src/Laravel/Http/Controllers/Dashboard/PassportController.php:741-748` → `PassportVerifiedClaims.php:167-176` → `PassportAnonymousLoginService.php:425-426, 457-474` → `Auth::login()`

```php
// PassportController::claimElements() — attacker POST body → "verified" claim
$email = $this->plainClaim($source['email'] ?? $request->input('email'));
if ($email !== null) {
    $elements[] = ['type' => 'email', 'email' => $email];
}
```
`passportData()` forwards this verbatim as `data[]`. `fromPassportData()` reads **only** `type` + `email` — **no element `hash`/`data`/`secret` is ever verified**. `verifiedIdentityField()` then does `$this->config->emailColumn() => $email` and `find()` runs `$userClass::query()->where($column,$value)->first()`.

**Attacker input:** `email`/`phone_number` on the POST body of `<prefix>/passport/login/callback` (route 21: `web` + `throttle:10,1`, **no `auth`**).

**Path:** body → `claimElements()` → `PassportData.data` → `PassportPayload->plainEmail()` → `verifiedIdentityField()` → `find()` → `Auth::guard()->login($user)`.

**Why the crypto doesn't save it (verified myself):** `PassportDecryptor.php:263` uses `hash_equals` correctly — but it only proves the sender knows a plaintext **they chose**. It is not a signature. The bot's RSA **public** key is handed to anonymous callers at `PassportController.php:416` (`'public_key' => $config->publicKey()`). Attacker self-encrypts, self-hashes, every check is self-consistent.

**Gates that do NOT stop it:** (a) `decryptDataCredentials()` exists but is never called here — §5 `Credentials` carries no email to cross-check; (b) `unknown_user=refuse` doesn't fire because the forged email *matches* a row; (c) `require_verified` is only called from `PassportLoginService::chain()`, never the anonymous chain, and merely tests that claims are non-empty — which the attacker supplies; (d) the flow-token + session-fingerprint + nonce binding all bind to the attacker's **own** flow, which they legitimately start.

**The class docblock names the violated rule itself:** *"A CLAIM MAY CONFIRM THE BOUND USER; IT MAY NEVER SELECT ONE"* — the authenticated path honours this via `FieldIdentityResolver::confirm()`; the anonymous path selects.

**Requires:** `teleframe.passport.anonymous_login = true`. **Default `false`** (`PassportConfig.php:189`) — so this is Critical-when-enabled, not Critical-by-default. **Confidence: High** (I re-read `:405-420`, `:690-760`, `PassportVerifiedClaims:150-190`, `verifiedIdentityField` and `find` directly.)

### 2. MEDIUM — `GET <prefix>/ops` is the only dashboard route with no tenant scoping → cross-tenant leak
`src/Laravel/Http/Controllers/Dashboard/OpsController.php:29-32` — no `ConcernsScopesVault`, unlike every sibling.
```
ingest failure → $e->getMessage()  (IngestConsumer.php:498, a QueryException: SQL + bound values)
  → Redis tg:stream:dead-letter → OpsReadModel.php:200-207 → OpsSnapshot → JSON response
```
Exposes `dead_letters[].account_id` and `dead_letters[].error` to **any** authenticated host user across all tenants. No `ExceptionRedactor` on this path (it exists but is used only in `TelegramLoginController.php:184`).
**Refutation that caps it at Medium:** the projection returns only `id/reason/error/account_id/ts` — the raw `update` blob is **not** projected, so message payloads don't leak. **Confidence: Medium-High.**

### 3. MEDIUM — Unthrottled `POST <prefix>/telegram/start` → SMS-bomb arbitrary numbers + burns the shared Telegram rate budget
`DashboardRoutes.php:106` in the plain `['web','auth','tg.readonly']` group. `TelegramLoginController.php:69` → `sendPhoneCode()` performs a full lazy MTProto handshake + `auth.sendCode` **per request**, service re-instantiated per request so no counter carries.
**Input:** `phone` (`string|min:8|max:20`, arbitrary) + own `app_id`.
**Resource:** unlimited auth-codes to an attacker-chosen number, and repeated calls drive the app's `api_id` credentials toward flood-wait — degrading the **victim's own** account. Confirmed the package throttles only the anonymous passport pair (`:175`); the in-service `$resends` counter governs `resendCode()`, not `sendCode`. Confidence High on mechanism, Medium on impact (single-tenant self-hosted ⇒ caller is the operator).

### 4. LOW — `POST <prefix>/telegram/verify|verify` never checks the caller owns `login_id`
`TelegramLoginController.php:105-118, 146-156` — `$state['user_id']` is written at `:83` and used at `:226` to set `owner_id`, but `$request->user()` is never compared (contrast `start()` at `:60-63`).
**Bounded honestly:** the account created is owned by the **victim** and the response carries no session string, so **no credential is gained** — this is unauthorized *finalization* of a victim's login, exploitable only if a `login_id` leaks (referrer/proxy log/history).

### 5. LOW — `POST <prefix>/apps` leaks cross-tenant label existence via a global uniqueness check
`AppsController.php:52-54` — `TelegramApp::query()->where('label',…)` bypasses `scopedApps()`; the index is globally unique (`create_telegram_apps_table.php:22`). Enables cross-tenant label enumeration + squatting. Oracle, not disclosure, behind `auth`.

### 6. LOW — `access_hash` not in `$hidden` on store-index models
`src/Teleframe/Store/Index/Models/TfStoreMedia.php:46`, `TfStoreBucket.php:46` — unlike the vault models, which correctly hide (`TelegramAccount.php:93`). **Refutation:** these classes appear only in `belongsTo`/`hasMany` definitions, never in a controller, resource, or log context — **no in-repo sink exists**. Defense-in-depth only.

### 7. LOW / INFO — hygiene
- Relay ticket used verbatim as a PSR-16 **cache key** (`RelayTicketBroker.php:82`). 256-bit entropy, short TTL, atomic single-use GETDEL — reading the keyspace already presupposes Redis compromise.
- Webhook has no body-size guard at code level (bounded upstream by `post_max_size`, and the reachable attacker already holds the secret).

---

## COMPLETE ROUTE TABLE

Group A middleware `['web','auth','tg.readonly']` (`DashboardRoutes.php:58-68`); Group B `['web','throttle:N,1]` N=10. **Both registered only if the host calls `DashboardRoutes::register()`** — not automatic. `web` ⇒ CSRF applies.

| # | Method | Path | Middleware | Auth | Mutates | Ownership checked | IDOR | CSRF |
|---|---|---|---|---|---|---|---|---|
| 1 | GET | `<p>/` | web,auth,tg.readonly | session | read shell | n/a | none | n/a |
| 2 | GET | `<p>/apps` | ″ | session | read | ✅ | none | n/a |
| 3 | POST | `<p>/apps` | ″ | session | **insert** | ✅ on insert | none | ✅ |
| 4 | DELETE | `<p>/apps/{id}` | ″ | session | **delete** | ✅ before delete | none | ✅ |
| 5 | GET | `<p>/accounts` | ″ | session | read | ✅ | none | n/a |
| 6 | DELETE | `<p>/accounts/{id}` | ″ | session | **delete** | ✅ before delete | none | ✅ |
| 7 | POST | `<p>/accounts/{id}/ticket` | ″ | session | **write** cache | ✅ before mint | none | ✅ |
| 8 | POST | `<p>/relay/redeem` | ″ | session | **consume** ticket | ❌ by design — ticket *is* the authz | none (256-bit) | ✅ |
| 9 | GET | `<p>/accounts/{id}/presence` | ″ | session | read + announce | ✅ **in SQL** | none | n/a |
| 10 | POST | `<p>/accounts/{id}/presence/touch` | ″ | session | **write** PSR-16 | ✅ **in SQL** | none | ✅ |
| 11 | POST | `<p>/accounts/{id}/switch` | ″ | session | **write** `relay:active:*` | ✅ **in SQL** + scope ns | none | ✅ |
| 12 | GET | `<p>/tg` | ″ | session | read | ✅ | none | n/a |
| 13 | GET | `<p>/ops` | ″ | session | read Redis | ❌ **NOT scoped** | **cross-tenant (F2)** | n/a |
| 14 | POST | `<p>/telegram/start` | ″ | session | **write** cache + outbound RPC | ✅ app-scoped; **no throttle** | none (F3) | ✅ |
| 15 | POST | `<p>/telegram/verify` | ″ | session | RPC + cache del | ⚠️ **no owner check (F4)** | Low | ✅ |
| 16 | POST | `<p>/telegram/password` | ″ | session | RPC + cache del | ⚠️ same | Low | ✅ |
| 17 | GET | `<p>/passport` | ″ | session | read | ✅ | none | n/a |
| 18 | GET\|POST | `<p>/passport/start` | ″ | session | **write** nonce | ✅ | none | ✅ on POST |
| 19 | GET\|POST | `<p>/passport/callback` | ″ | session | **write** binding | ✅ `confirm()` | none | ✅ on POST |
| 20 | GET\|POST | `<p>/passport/login/start` | web,throttle:10,1 **no auth** | session fingerprint | **write** marker+nonce | n/a anonymous | — | ✅ |
| 21 | GET\|POST | `<p>/passport/login/callback` | ″ | session fingerprint | **`Auth::login()`** | ❌ **selects by forgeable claim — F1** | — | ✅ |
| 22 | POST | `telegram/webhook` | **none** | header secret, `hash_equals`, 503 if unset | dispatches event; **zero listeners ⇒ inert** | n/a | none | n/a stateless |
| 23 | GET | `/tg/{path?}` | `tg.auth`,`tg.readonly` | `Auth::check()`, **fails closed** | reads `tgweb/dist` only | n/a | none | n/a |
| 24 | — | `tg.miniapp` | *alias only, zero routes* | initData HMAC | — | — | — | — |

**Dead controller actions: none.** `tg.miniapp` is a documented host-facing primitive attached to **zero** package routes.

---

## RULED OUT (with the check that killed it)

**Prior-wave claims, independently re-derived and CONFIRMED SOUND:**
- **Relay presence/switch IDOR** — ownership is enforced **inside the SQL query** (`scopedAccounts()->whereKey($id)`), not check-then-mutate, so the TOCTOU class is *structurally absent*, not merely unobserved. Switch additionally namespaces the write key by `User::class#id`.
- **Relay ticket replay** — 256-bit (`Str::uuid().bin2hex(random_bytes(32))`), single **atomic** Lua GETDEL, server-side TTL ≥60s.
- **`assertSafeRelativePath`/`assertWriteTargetSafe`** — sound; their caller applies them before any write.

**Deserialization — all four named sites sound:** `FilesystemCache:189` uses `allowed_classes:false` (yields `__PHP_Incomplete_Class`, no `__wakeup`; `set()` refuses objects outright at `:67`), key is always40-hex `sha1`, dir is 0755 under `vendor/`. `RedisAtomicCacheStore:114` same, plus an `is_int` gate at `CacheNonceRegistry:87`. `LaravelQueueNotificationQueue:196` is a strict single-class allow-list with downstream type checks. **`MessageCompiler:176-180` `extract`+`include` is NOT an LFI** — `assertTemplateName()` rejects `/`, `\`, `..` prefix, so traversal is structurally impossible; `EXTR_SKIP` correctly refuses to overwrite `$data`/`$path`. Every `eval` hit is Redis Lua, not PHP.

**Timing:** every one of the 8 known `hash_equals` sites verified correct-order, and `RelayServer:174` operands are fixed-length. Found 6 *additional* correct sites not on the list (`BotMapController:71`, `CallbackData:99`, `WarmLedger:96/121`, `SessionFingerprint:77`, `TgSessionGuard`, `TeleframeServiceProvider:1113` — which deliberately interpolates *neither* secret). No length-precheck precedes any `hash_equals`.

**Miniapp (previously unexamined) — sound, fail-closed:** correct `WebAppData` key derivation; `hash_equals`; freshness enforced **after** the MAC; missing `auth_date` → **false** (fail closed, not open); missing header → 401, bad HMAC → 403; middleware sets only a request attribute and **never calls `Auth::login()`**, so it cannot mint a session.

**Webhook:** secret checked `hash_equals` **before** any parsing; unset ⇒ **503 fail-closed**. I confirmed independently that **no listener is registered for `TelegramUpdateReceived` anywhere in `src/`**, and **no `update_id` column exists in any migration** — so there is **no edge from the webhook to any INSERT**, and the replay concern is moot in-package. (Note: a *host* app following `docs/bot-client.md` registers its own listener and would inherit the exposure.)

**Injection:** `ProcessSpec::$command` is `readonly array` under `strict_types` — a string is impossible, so `proc_open` never hits shell; the three dumpers pass argv arrays. Only interpolated `DB::raw` in `src/` is `MessagesUnion` from `private const` literals; all other raws use bound placeholders. **No SSRF: there is no HTTP client in the runtime path at all** — all Telegram transfer is raw MTProto over TCP, so there is no CDN URL to poison.

**Path traversal:** Telegram `file_name`/`thumb`/sticker names reach only the Telegram API or DB columns — never a local path. `UploadJob::confine()` does `realpath` + containment before any open. `/tg` has both a `..` reject and a `realpath` prefix check.

**Secrets:** `SessionData` throws only constant strings, so `DoctorCommand:101` cannot leak a session. `LoginCommand`'s full-session print is behind explicit `--show-session` (default truncates to `substr(0,24).'…'.substr(-12)`). No `var_dump`/`dd`/`ray` in `src/`. Zero `{!!` in any Blade; `/tg` renders user- and Telegram-controlled labels/titles via `{{ }}`.

**No unbounded expensive HTTP endpoint:** all heavy operations (`backfill`, `poll`, `backup`, `reindex`, `relay`, `daemon`) are artisan CLI-only under an operator shell — not findings.

The audit is complete — the report above stands as the deliverable (no active goal to mark complete).

**Bottom line:** one Critical-when-enabled account takeover in the anonymous Passport login (forgeable claim → `Auth::login()`, no element hash verified, bot public key served to anonymous callers), two Medium (unscoped `/ops` cross-tenant error leak, unthrottled `telegram/start`), four Low. Everything else in the brief — deserialization, timing, traversal, injection, SSRF, the miniapp HMAC, and the relay IDOR/replay claims — was refuted as sound, with the specific check that killed it recorded. Strictly read-only throughout.
