You are an L3 READ-ONLY bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a mission failure):
- NEVER edit, create, delete, stage, commit, revert, stash, or checkout ANY file. Read only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. NEVER open a Telegram connection.
- Session strings are CREDENTIALS: never print one, never read or cat `.env` contents.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report.
- Do NOT boot the app, do NOT hit the HTTP routes, do NOT curl a running server. Static reading + targeted greps only.

YOUR SLICE — the HTTP/authz surface:
- src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php (focus lines ~60-90, the accounts presence/switch routes and their middleware groups)
- src/Laravel/Http/Controllers/Dashboard/RelayPresenceController.php
- src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php
- The middleware they depend on: find and read RequireTelegramUserSession, ScopeTelegramReadOnly, and the tg.miniapp middleware (search src/Laravel/Http/Middleware/ and src/Laravel/TeleframeServiceProvider.php and any middleware aliases).
- src/Teleframe/Control/RelayPresenceController/RelaySwitchController usage — i.e. how the controllers reach Control\ classes.
- src/Teleframe/Control/RelayAccountsCatalog.php and src/Teleframe/Realtime/ (PresenceFeed, CentrifugoBridge, ChannelNames, HttpCentrifugoBridge) — the presence feed channel `account:{id}:updates`.

HUNT FOR REAL, REACHABLE DEFECTS in this priority order:
1. MISSING AUTHORIZATION / IDOR: can account B's route act on account A? The route is accounts/{id}/presence and accounts/{id}/switch. Trace exactly how the route's {id} is matched against the authenticated user's own accounts. Is the ownership check enforced, and is it enforced BEFORE any side effect? Report the exact line where the check happens or is missing.
2. MISSING MIDDLEWARE: is CSRF / web middleware / auth middleware actually applied to these routes? Read the route group definition, not just the individual route line. A POST route outside the `web` group has no CSRF; an API route outside auth has no user.
3. VALIDATION / UNBOUNDED CAST: an `{id}` cast without validation (e.g. `(int)`, `findOrFail($id)`, `Account::find($id)` with no existence check, a negative or huge id, a non-numeric id), missing validation of any body field, and any request field used in a query without binding.
4. CSRF: whether a state-changing POST (switch) is CSRF-protected in the actual group it sits in.
5. PRESENCE FEED: `account:{id}:updates` via CentrifugoBridge — a channel name built from unsanitised input (id injection into the channel string, e.g. containing ':' or '*' which are Centrifugo channel wildcards), a MISSING TENANT CHECK on subscribe (can a user subscribe to another tenant's account channel and receive its presence feed?), or a subscription token that OUTLIVES the session/authorization it was minted for (no expiry, not tied to the user).
6. ZERO-REGEX VIOLATION: `preg_*()` is FORBIDDEN in src/Teleframe/**. Report ANY occurrence with file:line. (Note: src/Laravel/* IS allowed regex — only flag src/Teleframe/**.)

METHOD: for each candidate, build a CONCRETE failure scenario (a specific attacker/user request → specific unauthorized outcome). Try hard to REFUTE each suspicion by reading further (e.g. the middleware DOES check, the group DOES have auth) and say what you read that refutes it. Report only reachable defects; anything unproven goes in a separate SUSPECTED section with confidence + the refutation attempt.

RETURN a numbered findings list. For each: SEVERITY (critical/high/med/low), `file:line`, one-sentence defect, concrete trigger, confidence (high/med/low) + what you tried to refute it. Then a "RULES OUT" section listing what you checked and found correct. Quote real code lines (short) as evidence. NEVER invent a defect — if you find nothing in a category, say so.

I'll start by reading the core files in my slice.

Both controllers use `ConcernsScopesVault`. That's the authz seam — let me read it plus the middleware.

Tenant scoping looks sound. Now the middleware.

Now the presence feed chain — the highest-value target (channel name injection, tenant check, token expiry).

Zero-regex is clean in `src/Teleframe/**`. Now checking whether any subscription-token/tenant authorization exists at all.

Now the Control-layer classes the controllers reach.

`RelayAccountsCatalog`'s resolver is injected — I need to check whether it's tenant-scoped at the binding site.

`RelayAccountsCatalog` is never bound or used — no leak path. Let me check `TgController` (the switch-menu consumer of presence).

Now verifying the fail-open direction of the read-only scope — this determines whether a non-default guard is a real escalation.

`shouldUse` in Laravel's `Authenticate` would refute the guard-mismatch theory. Verifying against the installed vendor.

Verifying `whereNumber` semantics and whether any subscription-authorization guidance exists for the channels.

I have enough to report. Here are my findings for the HTTP/authz slice.

---

# FINDINGS — HTTP/authz surface (presence/switch routes + presence feed)

## Finding 1 — No tenant authorization exists on the presence-feed channels; the requirement is undocumented

**SEVERITY: medium** (defense-in-depth gap; exploitability is host-Centrifugo-config dependent)
**Confidence: medium** — the code fact is *high* (no subscribe authz exists anywhere in `src/`); the exploit is *unproven* because the enforcement point lives in the host's Centrifugo config, which is not in this repo.

`file:line`: `src/Teleframe/Realtime/ChannelNames.php:23`, `src/Teleframe/Realtime/PresenceFeed.php:52`, `src/Teleframe/Laravel/Realtime/UpdateStoredCentrifugoListener.php:46,51`

The channel name carries **no tenant component** and the account id is a small sequential integer:

```php
return sprintf('account:%d:updates', $accountId);
```

`PresenceFeed::announce()` publishes tenant data onto it after the ownership check, and `UpdateStoredCentrifugoListener` publishes every ingested update onto the same account channel plus a per-chat channel. Nothing in the package restricts **who may subscribe**: `CentrifugoBridge` is publish-only (`src/Teleframe/Realtime/CentrifugoBridge.php:18` — `publish(string $channel, array $payload)`), `HttpCentrifugoBridge` just wraps `phpcent\Client::publish`, and a grep for Centrifugo across `src/` returns only publisher/listener/binding sites — **no connect endpoint, no token minting, no subscription ACL, anywhere**.

**Concrete trigger:** tenant B's authenticated dashboard user opens a browser websocket to the host's Centrifugo and subscribes to `account:1:updates` (and `account:1:messages:<chatId>`). If the host has not independently restricted subscribe (Centrifugo default client-side subscribe is permissive unless a proxy/JWT channel restriction is configured), tenant B receives tenant A's live ingest stream and presence transitions (`relay_id`, `online`, `last_seen_at`) — ids are enumerable.

**What I tried to refute it:** I looked for a subscribe-side control and found none — the config ships only publish credentials (`src/Laravel/config/teleframe.php:154-158`: `url`/`apikey`/`secret`), and `docs/usage/integration.md:255` describes `secret` as *"Only needed if Centrifugo verifies JWT signatures on publish"* — **publish only**. A docs grep for `subscription|connect token|JWT` across `docs/` returns zero hits tied to Centrifugo. So the mitigation is real but lives entirely outside this package, and nothing here tells a host it is required.

---

# SUSPECTED (investigated, not proven)

## S1 — Guard mismatch between the route's guard and the scoping guard — **REFUTED**

The package documents `Teleframe::routes(middleware: ['auth:sanctum'])` (`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:26`, `src/Laravel/config/teleframe.php:189`). `ConcernsScopesVault` and `ScopeTelegramReadOnly` both read the **default** guard (`$request->user()` / `Auth::check()`, no guard argument). I expected a non-default guard to desync the two — `auth:sanctum` passes, `Auth::check()` reads the session guard → `false` → **read-only frame never opens** → full write access to the vault terminal (`ReadOnlyVaultDispatch::mustRefuse()` at `src/Laravel/Services/ReadOnlyVaultDispatch.php:189-199` returns false when the scope is not read-only). That would be a real privilege escalation against the stated read-only posture.

**Refutation:** Laravel's `Authenticate::authenticate()` calls `shouldUse($guard)` on success, making the authenticating guard the request's default:

```php
foreach ($guards as $guard) {
    if ($this->auth->guard($guard)->check()) {
        return $this->auth->shouldUse($guard);
    }
}
```

(`vendor/laravel/framework/src/Illuminate/Auth/Middleware/Authenticate.php:81-85`). Group order is `web` → `auth` → `tg.readonly` (`DashboardRoutes.php:65-68` appends `tg.readonly` after the host stack), so both `Auth::check()` and `$request->user()` resolve the guard that actually authenticated. **No defect.**

## S2 — `RelayAccountsCatalog` unscoped resolver — **REFUTED**

Its injected `resolve` callable maps live account ids to `{label, dc_id}` and is **not** tenant-scoped by construction, which would leak other tenants' labels if fed a global registry. It is also **never bound and never used** — `rg RelayAccountsCatalog src/` returns only its own definition; no service-provider binding, no controller caller. `TgController` uses `scopedAccounts()` directly instead (`src/Laravel/Http/Controllers/Dashboard/TgController.php:120`). **Unreachable.**

## S3 — `'anonymous'` shared scope key in `RelaySwitchController::scopeId()` — **REFUTED**

`src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php:84` returns the shared literal `'anonymous'` when `$request->user()` is null, which would collapse all unauthenticated callers onto one `relay:active:account:anonymous` key. **Unreachable:** line 40-44 returns 404 before `switchFor()` is ever called, and with a null user `scopedAccounts()` returns `whereKey(0)` — zero rows. Also independently hardened by `RelayActiveAccount::sanitizeScope()` (`:222`).

---

# RULES OUT (checked and correct)

**1. IDOR on `accounts/{id}/presence` and `accounts/{id}/switch` — CORRECT.** Ownership is enforced by a scoped query, and **before every side effect**, in both controllers and both methods:

- `RelayPresenceController.php:45` (show) / `:69` (touch) — `$this->scopedAccounts($request)->whereKey($id)->first()` then `if ($account === null) return 404` at `:47`/`:71`. Only then `$registry->touch/start` (`:76-80`) and `announce()` (`:52`/`:82`).
- `RelaySwitchController.php:40-44` — same scoped lookup + 404, before the session check (`:46`) and before `$switcher->switchFor(...)` (`:50`).
- The scope itself, `ConcernsScopesVault.php:41`: `->where('owner_type', $user::class)->where('owner_id', (int) $user->getKey())` — both the class and the id, so `User#1` cannot reach `Admin#1`'s rows. Unauthenticated degrades to `whereKey(0)` (`:42`) — zero rows, never a leak.
- Covered by tests: `tests/Laravel/Http/Dashboard/RelayPresenceTest.php:50` `test_presence_is_tenant_scoped`, `RelaySwitchTest.php:65,105`.

**2. Missing middleware — CORRECT.** The routes sit in a **group**, not bare (`DashboardRoutes.php:58-68`), carrying `config('teleframe.dashboard.middleware')` defaulting to `['web','auth']` (`src/Laravel/config/teleframe.php:191-194`) plus `tg.readonly`. The `relay/redeem` POST (`:84`) is inside this same authenticated group, not the anonymous one. The only routes outside the guard are the anonymous passport pair, which are deliberately isolated in their own group (`:163-187`) and gated by a capability flag.

**3. Unbounded / unvalidated cast — CORRECT.** Every `{id}` carries `->whereNumber('id')` (`DashboardRoutes.php:87,88,93`), which resolves to `[0-9]+` (`vendor/.../CreatesRegularExpressionRouteConstraints.php` → `assignExpressionToParameters($parameters, '[0-9]+')`), so negative and non-numeric ids never match the route (404 at the router). Surviving values are `int`-typed method parameters (`RelayPresenceController.php:43,67`; `RelaySwitchController.php:38`) and go through `->whereKey($id)->first()` with an explicit null check — **no `findOrFail`, no `Account::find($id)`, no raw interpolation.** `id=0` is harmless (no such row). Both methods read **no request body at all** — no `$request->input(...)` anywhere in either controller, so there is no unbound field in a query. `dc_id` is a non-null `int`-cast column (`src/Teleframe/Vault/TelegramAccount.php:103`), so the `(int)` cast in `RelaySwitchController.php:54` cannot produce a bogus DC id.

**4. CSRF on the state-changing `switch` POST — CORRECT.** `POST accounts/{id}/switch` (`:93`) is inside the group whose default stack begins with `web`, which carries Laravel's `VerifyCsrfToken`. (A host overriding to a token stack knowingly trades session CSRF for token auth — documented and intentional.)

**5. Channel-name injection — CORRECT.** Both channel builders format with `%d` against an `int` parameter (`ChannelNames.php:23,29`), so `:` / `*` wildcards cannot enter a channel name. The id reaching them is `(int) $account->getKey()` taken from the **ownership-verified** row, never from raw request input.

**6. Zero-regex rule — CLEAN.** `rg "preg_[a-z_]+\(" src/Teleframe/` returns **no matches**. (`RelaySessionRegistry` documents this and builds keys by concatenation only — `src/Teleframe/Control/RelaySessionRegistry.php:31,145-148`.)

**7. Credential leakage in the responses — CORRECT.** `AccountsController::payload()` (`:51-66`, consumed by the `/tg` switch menu at `TgController.php:127`) emits only `'has_session' => bool` — never the session string. `RelaySwitchController` returns only `account_id`/`live_endpoint`; `RelayPresenceController::show()` returns `account_id`/`online`/`live_endpoint`; `PresenceFeed`'s payload carries only `account_id`/`online`/`relay_id`/`last_seen_at`/`ts`.

**8. Global presence registry — CORRECT.** `RelaySessionRegistry` is keyed by account id with **no tenant component** (a global map), but every read (`status()`) and write (`touch`/`start`) in the request path occurs strictly after the ownership 404, so it is never queried for another tenant's id.

**9. Middleware behavior itself — CORRECT.** `RequireTelegramUserSession` fails **closed** (a throwing resolver → `catch (Throwable) { return false; }` at `:76-78`). `ScopeTelegramReadOnly` correctly attributes the frame to the *request* rather than the middleware instance (`:60`, `:70`) so a long-lived worker cannot leak another request's frame counter. Neither alias is on the dashboard group, but the host's `auth` covers it, and the anonymous fallback yields zero rows.

**Net:** no reachable defect in categories 1-4 or 6. One medium finding (Finding 1), whose fix is host-side Centrifugo channel restriction plus a doc line stating it is required — the code cannot enforce it, and I found no indication it is currently enforced.
