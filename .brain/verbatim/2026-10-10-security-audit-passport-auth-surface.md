READ-ONLY SECURITY AUDIT of one file in a PHP repo. ABSOLUTE RULES: NEVER edit/create/write/append/truncate/move/rename/stage/commit/revert/stash/checkout ANY file. NEVER run migrations, NEVER run `php artisan *`, NEVER run `composer install/update`, NEVER run vendor/bin/phpunit. NEVER write to any database. NEVER make network requests. NEVER read or print `.env` contents or any real credential/session string (you may read config KEYS and env var NAMES, never values). Wrap EVERY command in `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a NAMED FAILURE you report, never retry silently. Do not touch .git except read-only git (git status/log/grep are fine). ~25 other agent lanes are editing this repo concurrently, so the working tree is dirty and changing under you — that is expected, not an error.

REPO ROOT: /home/me/Documents/projects/teleframe

YOUR SLICE: the Passport surface.
Read IN FULL:
- src/Laravel/Http/Controllers/Dashboard/PassportController.php (807 lines)
- src/Teleframe/Passport/ (all files, especially PassportConfig.php and any verifier/validator)
- src/Core/Passport/ (all files)
- src/Laravel/Http/Controllers/Dashboard/Concerns/ConcernsScopesVault.php (context)
- the routes that wire it: src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php lines 110-190 (the `passport`, `passport/start`, `passport/callback` routes are in the `web`+`auth`+`tg.readonly` group; `passport/login/start` and `passport/login/callback` are in a SEPARATE group with ONLY `['web', 'throttle:N,1']` and NO `auth` guard).

QUESTIONS TO ANSWER WITH EXACT QUOTED CODE AND file:line:
1. Enumerate EVERY public method on PassportController and say which are routed and which are NOT routed (an unrouted public method is still attack surface if reachable, but say so explicitly).
2. `passport/login/start` and `passport/login/callback` are OUTSIDE the `auth` guard — they are the anonymous entry point that can create a logged-in user. For EACH:
   - Is the `teleframe.passport.anonymous_login` capability checked BEFORE any state is minted or consumed? Quote the check and its position relative to the first side effect.
   - Is the one-time nonce single-use? Where is it stored, what TTL, is consumption atomic (GETDEL-style) or read-then-delete? Is it compared with `hash_equals`?
   - Is the nonce BOUND to the session that started the trip (the docblock claims a session fingerprint binding)? Quote the binding code and prove it is actually enforced on the callback, or show it is not.
   - Can the callback be CSRF'd? These routes are in the `web` group so Laravel's VerifyCsrfToken applies — confirm whether a GET is allowed on the callback (a GET in the `web` group still gets CSRF-checked in modern Laravel, but a top-level GET navigation is exempted by the `except` list only if configured — say what you can actually prove from the code, do not speculate about host config).
   - Does the callback validate the Telegram Passport payload cryptographically (HMAC per Telegram's Passport spec, including the `hash` field over the sorted data-check-string)? Quote it. Is the comparison `hash_equals`? Is `auth_date` freshness enforced, and with what max age? Can a forged/expired payload authenticate?
   - Does the callback allow the CALLER to choose which user gets logged in (e.g. an attacker-supplied email/id mapping to an arbitrary local account, or account creation with attacker-chosen fields)? Trace exactly how the local user row is resolved or created. This is the highest-value question — an account-takeover or arbitrary-account-creation bug here is Critical.
   - Is there a mass-assignment risk: are attacker-controlled Passport fields written onto a user model without a whitelist/fillable guard?
3. Do the AUTHENTICATED passport routes (`passport`, `passport/start`, `passport/callback`) leak anything sensitive (raw credentials, decrypted payload echo, session strings, api_id/api_hash in full)?
4. Is any secret (bot token, api_hash, session string, encryption key) ever placed in a response body, a log line, or an exception message on these paths? Quote the exact lines.

METHOD — REFUTE AGGRESSIVELY. The codebase is better than average and prior waves verified other surfaces as sound. For every candidate vulnerability, actively try to REFUTE it: is the input actually attacker-controlled? Is there a guard earlier in the chain? Is it only reachable by someone already fully authenticated (then it is NOT a vuln — say so)? DISCARD anything you cannot make concrete with a NAMED attacker-controlled input and an EXACT path from input to sink. NO generic checklist items. NO "consider adding rate limiting" unless you name the exact endpoint, the exact request shape, and the concrete resource exhausted.

DELIVERABLE (terse, no padding):
1. Numbered findings. Each: SEVERITY (Critical/High/Medium/Low/Not-a-bug), file:line, exact QUOTED code, the NAMED attacker-controlled input, the exact path from input to sink, CONFIDENCE, and an explicit REFUTATION ATTEMPT (what you checked that could have killed it and why it survived).
2. If a category has no real finding, say "no real finding" — do not pad.

I'll start by reading the files in my slice.

Critical lead found. Let me verify the key loader and the authenticated chain.

Strong lead. Let me verify the claim path end-to-end.

Critical lead. Let me verify the provider wiring and confirm the claim path.

Critical lead confirmed. Let me verify the remaining pieces.

Let me verify the config defaults and nonce registry atomicity.

Let me exhaustively verify no guard exists on the element list, and check the atomic store.

Verification complete. Writing up.

---

# Passport Surface — Security Audit

**Scope:** `PassportController.php`, `src/Teleframe/Passport/` (47 files), `src/Core/Passport/PassportDecryptor.php`, `DashboardRoutes.php:110-190`.

---

## Finding 1 — CRITICAL: Anonymous login callback authenticates on an **unauthenticated, attacker-forged** §6 claim. Full account takeover of any user whose email/phone is known.

**File:line:** `src/Laravel/Http/Controllers/Dashboard/PassportController.php:697-756` → `:500-508` → `PassportAnonymousLoginService.php:294-333` → `PassportVerifiedClaims.php:148-192` → `PassportServiceProvider.php:446-476`

### The named attacker-controlled inputs

Everything on the anonymous callback POST body:

| Input | Where read | Attacker control |
|---|---|---|
| `data`, `hash`, `secret` | `PassportController.php:650-652` | full |
| `email` / `phone_number` (top-level) | `PassportController.php:745,750` | **full — never authenticated** |
| `passport_data.data[]` element list | `PassportController.php:702` | **full — forwarded verbatim** |
| `from_id` | `PassportController.php:488` | full |

### Path from input to sink

**Step 1 — the controller manufactures a "Telegram-verified" element from a bare request scalar.** `PassportController.php:741-756`:

```php
private function claimElements(Request $request, array $source): array
{
    $elements = [];
    $email = $this->plainClaim($source['email'] ?? $request->input('email'));
    if ($email !== null) {
        $elements[] = ['type' => 'email', 'email' => $email];
    }
    $phone = $this->plainClaim($source['phone_number'] ?? $request->input('phone_number'));
    if ($phone !== null) {
        $elements[] = ['type' => 'phone_number', 'phone_number' => $phone];
    }
    return $elements;
}
```

A plain top-level `email=victim@example.com` becomes `['type'=>'email','email'=>'victim@example.com']`. No `data`, no `hash`, no `secret` on the element — the shape §6 says Telegram sends. No signature. The attacker also may instead supply a full forged `passport_data.data[]` array, forwarded verbatim by `elements()` at `:716-730`.

**Step 2 — that array is forwarded into the credential envelope unchanged** (`PassportController.php:697-708`):

```php
$elements = $this->elements($source['data'] ?? $request->input('data'));
if ($elements === []) {
    $elements = $this->claimElements($request, $source);
}
return ['data' => $elements, 'credentials' => $data];
```

**Step 3 — the §6 reader trusts it as Telegram-vetted.** `PassportVerifiedClaims.php:167-176`:

```php
if ($type === self::EMAIL_TYPE) {
    $value = self::readableString($element['email'] ?? null);
```

Only `type` and `email` are read. **No element-level `data`/`hash`/`secret` is required, checked, or decrypted anywhere in the module.** I grepped all47 files in `src/Teleframe/Passport/` — the element list is consumed in exactly one place, `fromPassportData()`, and only these two fields.

**Step 4 — the claim selects the user row** (`PassportAnonymousLoginService.php:331-333`):

```php
[$column, $value] = $this->verifiedIdentityField($payload);
$user = $this->find($column, $value);
```

→ `:457-474`: `$userClass::query()->where($column, $value)->first()`.

**Step 5 — a real session is created for that user** (`PassportServiceProvider.php:446-463`):

```php
if ($user instanceof Authenticatable) {
    $guard->login($user);
}
...
$session->regenerate();
```

### Why the "cryptographic validation" does not save it

`PassportDecryptor::decryptAesPayload()` is correct — `hash_equals` at `PassportDecryptor.php:263`, RSA-OAEP only at `:235`, raw-input hash. **But it only proves the attacker knows the plaintext they chose.** It is not a signature and it is not a Telegram authentication.

The attacker needs no Telegram interaction at all. `loginStart` hands them the bot's **RSA public key** to an anonymous caller (`PassportController.php:416`):

```php
'public_key' => $config->publicKey(),
```

RSA-OAEP *encryption* uses the public key. The attacker:
1. `POST passport/login/start` → receives `flow`, `nonce`, `public_key`.
2. Picks any `secret`, encrypts it to `public_key` with `OPENSSL_PKCS1_OAEP_PADDING` → `secret`.
3. Builds `{"secure_data":{},"nonce":"<their nonce>"}`, pads per §3.4, derives key/iv from `SHA512(secret‖hash)`, AES-256-CBC → `data`.
4. Computes `hash = base64(SHA256(padded))` — the exact value `PassportDecryptor.php:263` checks.
5. `POST passport/login/callback` with `flow`, the three ciphertexts, `from_id=1`, and `email=victim@example.com`.

The decryptor passes, because every check is self-consistent by construction. The nonce check at `PassportAnonymousLoginService.php:307` passes — it is *their* nonce. The flow token is *their* token, and the session fingerprint is *their* fingerprint, so checks (b) and (c) at `:265` and `:279` — both genuinely sound — pass too. Then `verifiedIdentityField()` returns `['email', 'victim@example.com']` and the victim is logged in.

### REFUTATION ATTEMPTS — four, all failed

1. **"Is the claim really unbound from the ciphertext?"** Failed to save it. Grepped every `src/Teleframe/Passport/*.php` for `EncryptedPassportElement` / element `data` reads. `PassportDecryptor::decryptDataCredentials()` (`:163`) exists and would decrypt an element's blob, but **nothing calls it on this path** — only `decryptCredentials()` is invoked (`:294`). The `Credentials` blob is `{secure_data, nonce}` per §5 and structurally carries no email to cross-check against.
2. **"Does the authenticated path have a guard the anonymous one lacks?"** The guard exists — and it is exactly the one the anonymous path omits. `FieldIdentityResolver::confirm()` at `FieldIdentityResolver.php:161`:
   ```php
   return (int) $key === $sessionUserId ? $user : null;
   ```
   The anonymous service has **no equivalent**. Its own docblock at `:73` states the governing rule — *"A CLAIM MAY CONFIRM THE BOUND USER; IT MAY NEVER SELECT ONE"* — and `:466` (`'an unmatched verified field creates nothing'`) shows the authors understood the danger. They then wrote `verifiedIdentityField()` to **select** a user from an unbound claim. The rule is documented, not enforced.
3. **"Does the `both email and phone` refusal at `:419` help?"** No — the attacker sends one field. The check refuses ambiguity, not forgery.
4. **"Is the capability gate a mitigation?"** No. `anonymous_login` defaults to `false` (`passport.php:183`), so this is opt-in — **but the entire advertised purpose of the flag** (`PassportConfig.php:174-178`: *"a visitor with a Telegram-verified email or phone that already matches a row in your users table can obtain a Laravel session, without a password"*) **is precisely to authenticate on that claim.** Enabling it as documented hands over every account in the users table whose email or phone the attacker can guess or enumerate. `unknown_user => 'refuse'` (`:198`) does not mitigate: the attacker's forged email *matches* a row, so it never reaches the refuse branch at `:345`.
5. **"Is `require_verified` a mitigation?"** No — `assertVerificationSatisfied()` is only called from `PassportLoginService::chain()` (`:223`), **never from the anonymous chain.** Even if it were, it tests `$payload->claims()->types() !== []` (`:382`) — the attacker supplies that claim themselves.

**CONFIDENCE: High.** Fully traced from HTTP body to `Auth::guard()->login()`; every intermediate check enumerated and shown self-satisfiable. Exploitation requires only `anonymous_login=true` plus knowledge of a victim's email or phone — no Telegram account, no interaction with the bot.

---

## Q1 — Public methods on `PassportController`

All five are routed; **no unrouted public methods** (so no unrouted attack surface).

| Method | Line | Route | Guard |
|---|---|---|---|
| `show` | 131 | `GET passport` (`DashboardRoutes.php:116`) | `web`+`auth`+`tg.readonly` |
| `start` | 149 | `GET,POST passport/start` (`:117`) | `web`+`auth`+`tg.readonly` |
| `callback` | 222 | `GET,POST passport/callback` (`:118`) | `web`+`auth`+`tg.readonly` |
| `loginStart` | 361 | `GET,POST passport/login/start` (`:182`) | **`web` + `throttle:N,1` only** |
| `loginCallback` | 437 | `GET,POST passport/login/callback` (`:184`) | **`web` + `throttle:N,1` only** |

---

## Q2 — Anonymous pair, per-route

**Capability check position.** Both correct and correctly ordered.

- `loginStart`: `:365` (`enabled`) → `:369` (`anonymousLoginEnabled`) → `:376` (session fingerprint) → `:391` (already-authenticated) → **`:398` `$passport->start(...)` — first side effect.** Capability precedes all minting. Re-verified independently inside the service at `PassportAnonymousLoginService.php:173` and `:177`.
- `loginCallback`: `:441` capability → `:452` fingerprint → `:464` authenticated → `:472` flow token → `:480` credentials → `:488` sender → **`:508` `$passport->login(...)` — first side effect.** Independently re-verified at `PassportAnonymousLoginService.php:256`.

**Nonce single-use.** Both registries are correct.

- Marker: `CachePendingLoginRegistry.php:63` `$token = bin2hex(random_bytes(16))`, TTL from `nonce_ttl` (default 900s, `passport.php:43`), stored as `['sf'=>sha256(sessionId), 'nd'=>sha256(nonce)]` (`:68-72`) — never the raw nonce or session id.
- Atomicity: `:83-90` branches on `$store instanceof AtomicCacheStore` → `getAndDelete()` (one GETDEL) vs. `readThenDelete()` (`:116-122`). Redis gets `RedisAtomicCacheStore` via `supports()` (`PassportServiceProvider.php:363`). Delete runs unconditionally before any return, so an expired/spent token cannot be resurrected. `require_atomic_nonce` makes a non-atomic store a loud bind-time refusal (`:368`).
- Comparison: `SessionFingerprint::matches()` (`:71-78`) uses `hash_equals`, and short-circuits on blank. `SessionFingerprint::of()` (`:47`) throws on a blank session id rather than digesting `''` to a shared constant. Marker-nonce comparison at `PassportAnonymousLoginService.php:307` also goes through `matches()`.

**Session binding — proven enforced.** The docblock claim holds.

Written: `PassportController.php:557-577` (`sessionFingerprint()` → `SessionFingerprint::of($id)`), recorded at `CachePendingLoginRegistry.php:70`.
Checked: `PassportAnonymousLoginService.php:279`:
```php
if (! SessionFingerprint::matches($binding->sessionFingerprint(), $sessionFingerprint)) {
    throw new PassportLoginException(
        'passport login flow was issued to a different browser session than the one presenting it'
    );
}
```
Non-nullable `string` on both sides (`:227`) with no default, so the check cannot be omitted at a call site. **However: the binding authenticates the *browser*, not the *identity*.** It is correctly built and correctly placed — it just protects against the wrong threat here. See Finding 1.

**CSRF.** Provable from code only, without host config: the routes are in the `web` group (`DashboardRoutes.php:173`), so Laravel's `VerifyCsrfToken` applies; and `passport/login/callback` accepts **GET** (`:184`, `match(['get','post'],...)`). Laravel's CSRF middleware skips read verbs (`isReading()` covers GET/HEAD/OPTIONS) — this is framework behaviour, not repo code, so I mark it framework-derived rather than code-proven. **Exploitability: not a bug.** Every GET-reachable step still requires the presenter's own session fingerprint to match the marker (`PassportAnonymousLoginService.php:279`), so a cross-site GET can only log the *victim* into the *attacker's* account — login-CSRF, strictly worse for the attacker than simply logging in directly. No state is created for the attacker.

**Cryptographic validation of the payload.** Present and correct for what it covers — `PassportDecryptor.php:231-267`: RSA-**OAEP only**, key/iv from `SHA512(secret‖hash)` raw (`:240-242`), `OPENSSL_ZERO_PADDING` (`:251`), `hash_equals(hash('sha256',$padded,true), $rawHash)` at **`:263`**, padding stripped strictly with a 32–255 bound (`:317-347`), single indistinguishable error (`:102`). Strict base64 (`:127-132`) and per-field size caps (`EncryptedCredentials.php:376-383`).

But it authenticates nothing: it proves the sender knows a chosen plaintext. **This is not Telegram's Passport `hash`-over-sorted-data-check-string HMAC — that field does not exist in this protocol; `hash` here is the SHA-256 of the AES input.** No `auth_date` field exists in Passport credentials, so there is no freshness timestamp to enforce and no max age; freshness rests entirely on the nonce TTL (900s), which is sound. Combined with Finding 1: a forged payload **does** authenticate.

**User resolution / account creation.** Traced in Finding 1. No account creation (`PassportAnonymousLoginService.php:345`, `unknown_user=refuse` is the only implemented policy and any other value is refused loudly). The flaw is not creation — it is **selection**.

**Mass assignment.** No finding. `EloquentBindingWriter` is the only touchpoint and is reached via `bind($tgId, $accountId, $user)`; the anonymous path writes only to the tg-identity binding, never `$user->fill($attackerArray)`. No attacker-controlled array is ever mass-assigned.

---

## Q3 — Authenticated routes (`passport`, `passport/start`, `passport/callback`): no sensitive leak. **No real finding.**

- `start()` (`:188-209`) returns `nonce`, `bot_id`, `bot_username`, `scope`, and `request.public_key` — all intended to travel to Telegram by design. `private_key_path` is never read here; the PEM materializes only in `PassportKeyLoader::key()` and never leaves it.
- `callback()` (`:327-332`) returns `tg_user_id`, `account_id`, `fields_verified` (type names only) — no decrypted values, no session strings.
- `show()` (`:135-141`) returns the user's own email/id to that same user, behind `auth`.
- Identity on this path is bound by `PassportLoginService::chain()` step (g) (`:247-251`) and, in field mode, by `FieldIdentityResolver::confirm()` (`:161`). A forged §6 claim **cannot** select a different user here — it can only confirm the already-bound session user. The authenticated path is not affected by Finding 1.

## Q4 — Secrets in responses, logs, or exception messages: **no real finding.**

- **Logging:** `PassportLoginService.php:460-463` and `PassportAnonymousLoginService.php:525-528` log `[$e::class, $method]` plus elapsed ms only — no payload, key, nonce, token, or field value.
- **Exceptions:** all refusals name *types and method names*. `PassportDecryptor.php:102` is a single constant `DECRYPT_ERROR` for every failure path — a sound padding-oracle defence. The §6 refusal at `PassportAnonymousLoginService.php:438-449` deliberately uses `strayClaimTypes()` (names only) and says so explicitly: *"TYPE NAMES ONLY, never the values, which are personal data and must not reach a log, a response body or a referrer."*
- **Lock key:** `PassportController.php:286` uses `hash('sha256', $data['data'])` — a digest, not the payload.

---

## Summary

| # | Severity | Subject |
|---|---|---|
| 1 | **Critical** | Anonymous callback authenticates on an unauthenticated, attacker-forgeable §6 claim → account takeover. Requires `anonymous_login=true` (opt-in, default off). No Telegram interaction needed — the bot's RSA public key is served to anonymous callers at `PassportController.php:416`. |

Everything else in the module held up under refutation. The nonce registries, the session-fingerprint binding, the padding-oracle hardening, the refusal taxonomy, and the authenticated chain are all sound — the code is unusually careful and its comments about prior takeovers are accurate. The defect is a single missing link: **the anonymous path is the one place a claim selects an account instead of confirming one, and the §6 claim it selects on has no element-level signature check binding it to the encrypted credentials.**
