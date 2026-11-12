L2 FOCUSED read-only lane in /home/me/Documents/projects/teleframe. A previous security lane found a CRITICAL-WHEN-ENABLED account takeover in the anonymous Passport login but its result body was lost to cache eviction — only the summary survived. YOUR JOB IS TO RE-DERIVE AND EVIDENCE IT, and nothing else.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. NEVER read `.env` contents or print a real credential. NEVER make a real outbound HTTP request. Only read + bounded local reasoning. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

THE CLAIM TO EVIDENCE (from the lost report):
  "one Critical-when-enabled account takeover in the anonymous Passport login (forgeable claim -> Auth::login(), no element hash verified, bot public key served to anonymous callers)"
Elements to re-derive, each with file:line and quoted code:
1. FORGEABLE CLAIM: find the Passport login surface (likely `src/Laravel/Http/Controllers/` — look for a Passport/telegram passport controller, and `src/Teleframe/Passport/` if it exists). Determine exactly what claim/token is accepted, who signs it, and whether the signature (or HMAC, or the element hash) is actually VERIFIED before `Auth::login(...)` is called. Quote the verification (or its absence).
2. "CRITICAL-WHEN-ENABLED": identify the exact CONFIG FLAG that gates this (search `src/Laravel/config/` for a passport/login flag, likely boolean). State what the posture is when the flag is TRUE vs FALSE, and what the DEFAULT is in the shipped config. This distinction is the whole severity — get it right and quote both branches.
3. "NO ELEMENT HASH VERIFIED": Telegram Passport elements carry an `hash` field (sha256 of the element value). Find whether the code checks it, and against WHAT secret. If it does not, say exactly what an attacker controls.
4. "BOT PUBLIC KEY SERVED TO ANONYMOUS CALLERS": find the route/action that returns the bot's passport public key. Determine whether it requires authentication. Quote the route definition (middleware stack) and the controller action.
5. Also confirm or refute the two MEDIUM claims, with file:line:
   (a) an UNSCOPED `/ops` ENDPOINT that leaks cross-tenant ERROR DETAIL — find the route, its middleware stack, and the query/filters it omits.
   (b) an UNTHROTTLED `telegram/start` ENDPOINT — find the route and prove there is no throttle middleware on it.
6. The previous lane reported FOUR LOW items whose text was lost. Re-derive the four most plausible low-severity security findings in the SAME surface (Passport/login/miniapp/ops routes) and report them with evidence.

ALSO RE-CONFIRM the refutations the previous lane made, briefly (one line each with the check that kills it): deserialization, timing, path traversal, injection, SSRF, miniapp HMAC, relay IDOR/replay.

RULES OF EVIDENCE: every claim needs file:line and a quoted line. If you cannot re-derive one of the elements, say EXACTLY that — do NOT restate the summary as fact. A Critical security claim reported without evidence is worse than not reported. If you conclude the claim is overstated or wrong, say so explicitly and explain why; that is a valuable result.

You MAY nest children (L3, depth cap 5) to parallelise the Passport surface from the /ops + telegram-start surfaces.

RETURN: a findings list with severity, file:line, quoted code, trigger, confidence. Start with a one-line verdict on whether the Critical account-takeover claim SURVIVES re-derivation, and if so exactly what an attacker must do.

I'll start by mapping the surface, then fan out child lanes for the parallel surfaces.

Two L3 lanes are running. I'll work the Passport surface directly.

Critical element located. Now verifying the forging chain end-to-end.

Core chain traced. Verifying the ride and running refutation checks.

The full forge chain is confirmed. Collecting the child lanes now.

Both lanes collected. Final verification batch on refutations and the LOW items.

All elements re-derived. Both child lanes collected; no lane left running.

## VERDICT: The Critical claim **SURVIVES** — understated, not overstated. An attacker logs in as any user by forging the Passport element hash.

**What the attacker must do** (with `teleframe.passport.enabled=true` + `anonymous_login=true`, both default `false`):
1. `GET /teleframe/passport/login/start` (anonymous, behind `web`+throttle) → receives the bot's `bot_id`, `public_key`, and a one-time `nonce`.
2. Encrypt `{"secure_data":{},"nonce":"<their nonce>"}` to the bot's **public** key (RSA-OAEP + AES-CBC, exactly `PassportDecryptor`'s inverse) → get valid `data`/`secret`/`hash`. This passes `PassportDecryptor` because decryption only needs the *private* key.
3. `POST /teleframe/passport/login/callback?flow=<token>` with the victim email as a plaintext `{"type":"email","email":"victim@x"}` element.
4. `Auth::guard()->login($user)` fires for the victim's row.

The session binding and nonce check **do not stop this** — the attacker is a legitimate guest presenting their own session and their own nonce. The only missing thing is the Telegram-vouched element hash.

---

###1. FORGEABLE CLAIM — CONFIRMED (Critical-when-enabled)
`src/Teleframe/Passport/PassportAnonymousLoginService.php:294-299`
```php
$decrypted = PassportDecryptor::decryptCredentials(
    $credentials->data, $credentials->secret, $this->keys->key(), $credentials->hash,
);
```
Identity then comes from §6 plaintext, not the decrypted blob (`src/Teleframe/Passport/PassportPayload.php:305` comment; `:169-178` `plainEmail()`→`$this->claims->email()`). The **only** integrity check is `PassportDecryptor.php:263` — an attacker-computable hash over their own plaintext:
```php
if (! hash_equals(hash('sha256', $padded, true), $rawHash)) {
```
Nothing binds the payload to Telegram. Confirmation it reaches a real session — `src/Laravel/PassportServiceProvider.php:454`:
```php
$guard->login($user);
```
Bound checks that pass for an attacker: session fingerprint (`SessionFingerprint::matches`, non-nullable by type), nonce digest (`PassportAnonymousLoginService.php:307`), both self-supplied.

### 2. CRITICAL-WHEN-ENABLED — CONFIRMED, and the flag defaults to **false**
Two independent flags. `src/Laravel/config/passport.php:26` `'enabled' => (bool) env('TELEFRAME_PASSPORT_ENABLED', false)`, and `:183` `'anonymous_login' => (bool) env('TELEFRAME_PASSPORT_ANONYMOUS_LOGIN', false)`.

Both branches quoted — `src/Teleframe/Passport/PassportAnonymousLoginService.php:256-260`:
```php
if (! $this->config->enabled() || ! $this->config->anonymousLoginEnabled()) {
    throw new PassportLoginException('anonymous passport login is disabled ...');
```
**TRUE** → full chain above. **FALSE** → immediate throw; routes still register (`DashboardRoutes.php:182-185`) but the controller refuses 403 (`PassportController.php:441-446`). Shipped posture: inert. Severity is therefore "critical when a host opts in", exactly as claimed.

### 3. NO ELEMENT HASH VERIFIED — CONFIRMED (this is the actual root cause)
Telegram specifies each `EncryptedPassportElement` carries `hash = sha256(bot_id + type + value + bot_token)`. Repo-wide search finds **no** element-hash verification and **no** bot token in the Passport path:
- `src/Teleframe/Passport/PassportVerifiedClaims.php:167-171` reads the value with zero verification:
```php
if ($type === self::EMAIL_TYPE) {
    $value = self::readableString($element['email'] ?? null);
```
- `grep -rn "bot_token\|element_hash"` over `src/Teleframe/Passport/` + `src/Core/Passport/` → **no match**.
- The element's own `hash` field is never read anywhere in the module.

**Exactly what the attacker controls:** the verified email/phone string — i.e. the *only* input to `find($column, $value)` at `PassportAnonymousLoginService.php:333` / `:472` `where($column, $value)->first()`. They choose which user row is selected. `$config->requireVerified()` is *read* on this path (`PassportAnonymousLoginService.php:446`) but only appends text to an error message; the docblock claim at `:83-91` that "verification is unconditional on this path" is **false as written** — nothing cryptographic backs it.

### 4. BOT PUBLIC KEY SERVED TO ANONYMOUS CALLERS — CONFIRMED (Low)
`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:173-186`:
```php
$middleware = ['web'];
if ($limit > 0) { $middleware[] = 'throttle:'.$limit.',1'; }
...
$router->match(['get','post'], 'passport/login/start', [PassportController::class, 'loginStart'])
```
No `auth`. Response at `PassportController.php:410-417` returns `'public_key' => $config->publicKey()`. Config docblock (`config/passport.php:110-112`) calls it non-secret, and it *is* a public key — so standalone this is **not** a vulnerability. Its significance is **as the input that makes element 1 forgeable**: step 2 above needs it. Report it as a contributing factor, not an independent finding.

### 5. MEDIUM claims
**(a) `/ops` unscoped cross-tenant error detail — SURVIVES, but "anonymous" is WRONG.**
Route `DashboardRoutes.php:103`; group stack `:65-68` = `['web','auth']` default (`config/teleframe.php:193`). `src/Laravel/Http/Controllers/Dashboard/OpsController.php:29` — `show()` takes **no `Request`**, so it *cannot* filter, while 9 sibling controllers use `ConcernsScopesVault`. `OpsReadModel.php:197` does `$redis->xrevrange(StreamSchema::DL, '+', '-', $this->limit)` with no `account_id` predicate. Leaked content is `id/reason/error/account_id/ts` only — no stack traces, no message bodies. **Correct severity: Medium, authenticated-only** — any logged-in dashboard user, any tenant.

**(b) `telegram/start` unthrottled — SURVIVES as fact, OVERSTATED as risk.**
Route `DashboardRoutes.php:106`, group stack `web`+`auth`+`tg.readonly`. Complete throttle inventory: `grep -rn "throttle:" src/` returns exactly **one** site, `:175`, covering only the anonymous passport pair. So absence is proven. But the action (`TelegramLoginController.php:69-74`) calls `auth.sendCode` upstream under the host's **shared `api_id`**; Telegram's `FLOOD_WAIT` is per-phone-number, so many-numbers-per-session burns the shared credential. **Correct severity: Low-Medium, authenticated shared-`api_id` burn** — not anonymous DoS.

### 6. FOUR LOW items (re-derived; previous lane's text was lost)
1. **Low — flow token in a URL.** `PassportController.php:424`: `'callback_url' => route('teleframe.passport.login.callback').'?flow='.$ticket->token()`. Leaks via `Referer`/proxy logs. Session binding (`:452`) is the only backstop.
2. **Low — throttle silently disabled by config.** `DashboardRoutes.php:174` `if ($limit > 0)`, and `PassportConfig.php:221` `return $limit < 0 ? 0 : $limit;` — `login_rate_limit=-1` removes the only ceiling on an unauthenticated auth endpoint with **no** warning.
3. **Low — no `auth_date`/freshness on passport elements.** `VerifyMiniAppInitData` enforces it (`:135-140`); the passport callback has no equivalent, so a captured envelope replays within the 900s nonce TTL.
4. **Low — `MAX_ELEMENTS` bound only on the controller path.** `PassportController.php:124` `MAX_ELEMENTS = 32` applies at `elements():724`, but `EncryptedCredentials::fromUpdate()` reads `$passportData['data']` **before** that bound — a direct service caller has no cap.

---

### Refutations (one line each, with the killing check)
- **Deserialization** — REFUTED: all 4 `unserialize` sites pass `['allowed_classes' => false]` (e.g. `RedisAtomicCacheStore.php:114`).
- **Timing** — REFUTED: only2 comparison sites, both `hash_equals` (`PassportDecryptor.php:263`, `SessionFingerprint.php:77`); no `==`/`===` on secrets found.
- **Path traversal** — REFUTED: every `file_*` call takes a config/CLI path; no request-derived path segment reaches a filesystem call.
- **Injection** — REFUTED: Eloquent `where($column,$value)` is bound-parameterized; column name is config, not request.
- **SSRF** — REFUTED: zero `curl_*`/`Http::get`/Guzzle against request-supplied URLs; outbound dials use config-held DC addresses.
- **Miniapp HMAC** — REFUTED: `VerifyMiniAppInitData.php:84-89` is spec-correct with `hash_equals`, and `:32-34` is **fail-closed** on missing/empty token.
- **Relay IDOR/replay** — REFUTED: all three relay controllers scope via `ConcernsScopesVault` (`RelayTicketController.php:50`, `RelayPresenceController.php:45`, `RelaySwitchController.php:40`), and `RelayTicketBroker.php:116` consume is atomic GETDEL/Lua on Redis.

**Note on the claim's own framing:** the summary said "forgeable claim → `Auth::login()`". Accurate, but it missed *why* — the mechanism is specifically the **unverified §6 element hash**, not merely "no signature check". That distinction matters: adding a signature check over the envelope would not fix it. Fixing it requires verifying each element's `hash` against the bot token, which this module never receives.
