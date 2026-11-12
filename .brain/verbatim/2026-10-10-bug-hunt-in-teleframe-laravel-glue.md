You are an L3 read-only bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a FAILURE):
- NEVER edit, create, stage, commit, revert, stash, or checkout ANY file. Read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER read `.env` contents.
- Bot tokens and session strings are CREDENTIALS: never print a real one. Redact any credential-looking literal in your report.
- Bound EVERY command with a timeout: `timeout -k 5 <secs> <cmd>` — use 10-40s for reads. Exit code 124 is a NAMED FAILURE to report, never a silent retry.
- Work in /home/me/Documents/projects/teleframe.

YOUR SLUG (three areas, all Laravel glue):

AREA A — src/Laravel/Providers/TeleframeServiceProvider.php (container wiring, claimed to be "delegate-container wiring only")
Read it in full. Hunt for:
1. A SINGLETON binding that captures REQUEST-SCOPED or ACCOUNT/TENANT-SCOPED state — e.g. a resolved account/scope/binding object captured at first resolution and reused across accounts or across requests. In a multi-account relay/ingest system this is a cross-tenant leak. Look for `singleton()` where `scoped()` or `bind()` is needed, and for a closure that resolves a tenant once and closes over it.
2. A CIRCULAR resolution — two bindings each eagerly resolving the other, or a binding resolved inside a binding's factory.
3. A BINDING RESOLVED EAGERLY at boot that should be lazy (resolved in `boot()`/`register()` rather than on demand) — meaning it opens a socket, a DB connection, or reads a value that may not exist at boot.
4. A CONFIG KEY READ AT BOOT that should be read PER-REQUEST — so changing config at runtime silently has no effect. Find `config('...')` called inside `register()`/`boot()` or captured in a closure/constant at registration time.
5. Also: a service provider method that registers routes/middleware/views more than once, or an override that silently replaces rather than extends.

AREA B — src/Laravel/Http/ (Controllers + Middleware), with emphasis on `tg.miniapp`
Key files: Http/Middleware/VerifyMiniAppInitData.php, Http/Middleware/RequireTelegramUserSession.php, Http/Middleware/ScopeTelegramReadOnly.php, Http/Controllers/TelegramWebController.php, Http/Controllers/TelegramWebhookController.php, Http/Controllers/Dashboard/*.php (esp. RelayTicketController, TelegramLoginController, AccountsController, AppsController, PassportController, RelayPresenceController, RelaySwitchController), Http/Controllers/Dashboard/DashboardRoutes.php.
Hunt for:
- AN AUTH CHECK THAT CAN BE BYPASSED: a middleware or guard that returns early / allows through when a header, cookie, query param, or session value is absent, empty, or equal to a falsy sentinel. A check like `if ($user) { authorize }` with no else. A route registered outside the middleware group. A controller action that assumes auth but is reachable directly.
- INIT-DATA VALIDATION MISSING, WEAK, OR NOT CONSTANT-TIME: Telegram WebApp `initData` is validated by HMAC-SHA256 over a data-check-string with a secret key derived as HMAC_SHA256(bot_token, "WebAppData") keyed by the literal "WebAppData". Verify in VerifyMiniAppInitData.php: is the HMAC actually computed and compared? Is `hash_equals` used (constant-time) or `==`/`===`/`strcmp`? Is the derived secret key correct? Is the auth_date checked for freshness/expiry at all (replay window)? Is the parsed user JSON trusted? Is the signature verified BEFORE or AFTER the payload is used/trusted? Report a missing signature verification as CRITICAL.
- `tg.miniapp` middleware: can it be skipped? Does it run on the routes that need it? Note `preg_*()` IS allowed in src/Laravel/*, so regex there is not a finding.
- Look for credential leaks in this area too: a token/session string placed into a URL query string, a log line, an exception message, or an API response body.

AREA C — src/Teleframe/Stage/ (stage-state registry + middleware)
Files: StageRegistry.php, StageValidator.php, StageState.php, StageFormRequest.php, StageMiddleware.php, StageSet.php, Exceptions/StageFlowException.php, Exceptions/StageValidationException.php.
Hunt for:
- A STATE MACHINE THAT CAN GET STUCK IN A TERMINAL STATE WITH NO RECOVERY — a terminal state (completed/failed/cancelled) from which no transition is allowed, and a real sequence that lands there with no way forward (e.g. a failure state that no retry transition leaves; a validation error that permanently blocks).
- A MIDDLEWARE THAT RUNS ON A STAGE IT SHOULD SKIP — e.g. StageMiddleware applying validation to a terminal/finished stage, or applying to a stage that a flow legitimately bypasses, causing a spurious failure/loop.
- CONCURRENT REQUESTS SHARING MUTABLE STAGE STATE — a static property, a mutable singleton, or an in-memory registry entry mutated without a lock, so two concurrent requests corrupt each other's stage state. Also check whether stage state is persisted or in-process (in-process + multi-worker = inconsistent state across workers).
- Note `preg_*()` is FORBIDDEN in src/Teleframe/** — report any occurrence with file:line as a finding.

METHOD — this is the part that matters:
- For every candidate, build a CONCRETE failure scenario (exact request/sequence/config that triggers it).
- Then TRY TO REFUTE it by reading further: is it guarded upstream by a middleware or route group? Is the input validated elsewhere? Is the state actually persisted? Is the path reachable?
- Report as CONFIRMED only if you could not refute it; otherwise report as SUSPECTED with your confidence and the exact refutation attempt.
- NEVER invent a defect. "Looks odd but is guarded" belongs in RULES OUT.

BOUNDARIES: other agents cover src/Laravel/Console/, src/Teleframe/Vault/, and src/Bot/+BotMap/Identity/Notify. Cross-boundary sightings go in one line under "CROSS-BOUNDARY NOTES".

RETURN FORMAT — a numbered findings list. Each finding:
- SEVERITY (critical/high/medium/low) and CONFIDENCE (confirmed/suspected)
- `file:line`
- ONE-SENTENCE defect
- CONCRETE TRIGGER
- REFUTATION ATTEMPT
- A short REAL QUOTE of the offending code (redact credentials)

Then "RULES OUT" listing what you checked and found CORRECT, specific enough that the parent knows the ground was covered.

Be rigorous and honest. Fewer, real findings beat many speculative ones.

I'll start by reading the key files across all three areas.

## FINDINGS

---

### 1. SEVERITY: high · CONFIDENCE: confirmed · `src/Teleframe/Stage/StageMiddleware.php:77-82`

The "flow is complete" check runs **before** the constructor match at line 88, so a completed-but-unsubmitted stage state swallows **every** update for that account — any constructor, any chat — instead of passing through to `$next($update)`.

**CONCRETE TRIGGER:** flow completes its last field → `advance()` sets `currentStage = null` (StageState.php:284) → `submitFlow` returns early **without** calling `finish()` (see #2) → the state stays in cache with `currentStage === null` and full data. The user's *next* message, whatever it is, hits `pendingField(null, $data)` → `complete: true` → `submitFlow` again → error message again → `return null`. The frame never reaches any user handler, and no input can ever clear it. The shipped test `test_completed_flow_with_invalid_form_request_sends_submit_error_keeps_state` (tests/Stage/StageMiddlewareTest.php:203) asserts `assertTrue($this->state->has('100'))` with the message *"Please start over."* — but no code path implements "start over".

**REFUTATION ATTEMPT:** looked for (a) a cancel/reset transition — none exists in `StageMiddleware`; (b) any caller of `StageState::finish()` outside `src/Teleframe/Stage/` — `grep -rn "StageState\|->finish(" src/ | grep -v Stage/` returns nothing; (c) whether a later matching constructor re-enters capture — impossible, line 78 returns before line 88. Not refuted.

```php
$pending = $set->pendingField((string) $state['currentStage'], $state['data']);
if ($pending['complete']) {
    $this->submitFlow($update, $set, $state);
    return null;          // <-- consumed, BEFORE the expectsFor match at line 88
}
```

---

### 2. SEVERITY: high · CONFIDENCE: confirmed · `src/Teleframe/Stage/StageMiddleware.php:164-180`

A completed flow has **no recovery transition** from any failing submit leg — the terminal state persists forever, and two of the three failure legs throw out of the dispatcher, contradicting the class's own contract.

**CONCRETE TRIGGER (three variants, all reachable):**
- **FormRequest rejects** (line 166-170): `stageErrors()` non-empty → `send()` → `return` with state kept. See #1 for the permanent loop.
- **Unwired resolver** (line 192-196): a set with `->submit(uri, FormRequest::class)` but no `$resolver` → `throw new StageFlowException`. The state is left complete, so *every* subsequent update for that account throws again out of `__invoke`, breaking the host's whole update pipeline for that account.
- **Submit closure throws** (line 158): `($submit)($data)` throws → `finish()` at line 159 is never reached → same permanent repeat.

**REFUTATION ATTEMPT:** checked whether the class docblock's promise is honoured — line 36 states *"Failures are message plans ({text, entities}), never exceptions to the dispatcher"*, which `dispatchFormRequest` violates directly. Checked for a global exception boundary in `UpdateDispatcher` — none in this path; `__invoke`'s `finally` only restores the container flags, it does not catch. Not refuted.

```php
if ($set->hasSubmit()) {
    $errors = StageFormRequest::stageErrors($set->submitFormRequest(), $data);
    if ($errors !== []) { $this->send($set->submitErrorTemplate()); return; }  // state kept, complete
    $this->dispatchFormRequest($set, $data);   // throws StageFlowException when $resolver === null
```

---

### 3. SEVERITY: medium · CONFIDENCE: confirmed · `src/Teleframe/Stage/StageState.php:273-290`

`advance()` and `touch()` are unsynchronised read-modify-write on a shared PSR-16 key — two concurrent updates for the same account silently lose one field's value.

**CONCRETE TRIGGER:** account `100` is in a two-field stage. Telegram delivers the two answers ~simultaneously (two workers / two bus consumers / Octane concurrency). Worker A does `current()` → `{data:{}}`; worker B does `current()` → `{data:{}}`; A saves `{email}`, B saves `{bio}`. The final state has one of the two fields and `currentStage` still points at the stage, so the flow silently re-prompts for the lost field — or, worse, if the lost field was the final one, `pendingField` reports `complete` with incomplete data.

**REFUTATION ATTEMPT:** confirmed the store is persisted (PSR-16), so this is *not* the multi-worker-inconsistency bug — it is a genuine lost-update. Checked for a lock/CAS/`Cache::lock` anywhere in `Stage/`: none (`grep -rn "lock\|Lock" src/Teleframe/Stage/` → nothing). `StageValidator` is stateless and does not help. Not refuted.

```php
$state = $this->current($accountId) ?? $this->blank();
foreach ($values as $key => $value) { $state['data'][$key] = $value; }
...
$this->save($accountId, $state);   // full-state overwrite, no lock
```

Secondary on the same line: `$this->current($accountId) ?? $this->blank()` with `blank()`'s default `stageSet = ''` means calling `advance()` with no active flow **creates** a state that `has()` then reports as an active flow forever (never deleted). Low impact, same root.

---

### 4. SEVERITY: low · CONFIDENCE: confirmed · `src/Teleframe/Stage/StageRegistry.php:32-35`

The registry's documented contract contradicts `StageMiddleware`: the docblock says a completed flow with no submit closure and no submit route *"keeps state (retryable)"*, but the code calls `finish()`.

**CONCRETE TRIGGER:** a host registers a set with neither a `$submit` closure nor `->submit(...)`. The flow's captured data is discarded at `StageMiddleware.php:179` even though the error message (`stages.invalid_submit`) implies the user should retry — the retry is impossible because the state is gone.

**REFUTATION ATTEMPT:** the test `test_completed_flow_without_submit_and_resolver_sends_error_and_finishes` (tests/Stage/StageMiddlewareTest.php:231) asserts `assertFalse($this->state->has('100'))`, so code + test agree and only the docblock is stale. Reporting as a documentation defect, not a behavioural one.

```php
 * With both absent a completed flow sends the set's submitError template and
 * keeps state (retryable).
...
$this->send($set->submitErrorTemplate());
$this->state->finish($account);   // state is NOT kept
```

---

### 5. SEVERITY: medium · CONFIDENCE: suspected · `src/Teleframe/Identity/Guards/TgWebAppGuard.php:131-136`

The guard picks **which binding to authenticate** from an *unsigned* request parameter, while the Telegram id it binds comes from the HMAC-verified payload. An operator who binds one Telegram user to more than one Laravel account lets that Telegram user choose its asserted identity by flipping `?account_id=`.

**CONCRETE TRIGGER:** `tl_user_bindings` has rows `(tg_id=42, account_id=1 → Admin\Admins\User#1)` and `(tg_id=42, account_id=2 → App\Models\User#7)`. A holder of the Mini App for tg_id=42 sends valid signed init-data plus `?account_id=2` and the guard returns User#7 — an identity not signed for by Telegram, chosen by the caller.

**REFUTATION ATTEMPT:** verified `TlUserBinding::bindingFor()` (line 174-186) filters on the *signed* `tl_user_id` as well, so an attacker cannot obtain a binding for a *different* Telegram user — the blast radius is bounded to "pick among your own bindings". Also verified the freshness gate is applied twice (lines 121 and again inside `validateInitData`). Marked suspected because exploitability depends entirely on a multi-binding deployment, which is a legitimate configuration. **This file is another lane's area (Identity); reporting because the consumption site is the `tg.miniapp` auth path.** Refutation is on record; I could not eliminate it from here.

```php
$accountOverride = $this->request->input('account_id');   // NOT covered by the initData HMAC
$binding = TlUserBinding::bindingFor((int) $tgId, $accountId);
```

---

### 6. SEVERITY: low · CONFIDENCE: suspected · `src/Laravel/Providers/TeleframeServiceProvider.php:118`

`AccountContext` is a process `singleton` holding the mutable "current account id" with an **unscoped** `set(int)` that has no `finally` restore (unlike `for()`, which does). Under a long-lived worker (Octane/Swoole/RoadRunner — explicitly acknowledged as supported at `ScopeTelegramReadOnly.php:113-118`), account A's `set()` leaks into the next request.

**CONCRETE TRIGGER:** a host binds its own route that calls `AccountContext::set($a)` to route a request. Next request on the same worker, for account B, reads `AccountContext::current()` → `$a`; `AccountScope` (src/Schema/Eloquent/AccountScope.php:20) then applies the wrong tenancy.

**REFUTATION ATTEMPT:** `grep -rn "AccountContext::set\|AccountContext::for" src/` returns **zero callers** — and `PinsDeclaredForeignKeyLegs.php:53-54` explicitly documents this ("have **zero callers in `src/`**"). So no in-package path triggers it today. Downgraded to low/suspected on that basis; it is a latent hazard for host code, not a live defect.

```php
$this->app->singleton(AccountContext::class, static fn (): AccountContext => new AccountContext);
```

---

### 7. SEVERITY: low · CONFIDENCE: confirmed · `src/Laravel/Providers/TeleframeServiceProvider.php:640-698`

The `$channels` memo is process-scoped and closes over the *first* resolved account scope; a later change to `teleframe.tstore.account_id` is silently ignored because the memo short-circuits before the config is re-read.

**CONCRETE TRIGGER:** bucket `"media"` is first used with `account_id=5`. Config is then changed to `account_id=9` (or the active relay account is switched). `puts('media', …)` returns the memoised `TelegramStoreChannel` still bound to account 5's `UserAccountScope` — writes land on the previous account's channel, and the `account_id <= 0` refusal at line 649 is never re-evaluated.

**REFUTATION ATTEMPT:** the memo is deliberate and documented (lines 626-639), and `teleframe:tstore` is a CLI command where a runtime account switch does not occur in normal operation — so blast radius is narrow. Reported as low rather than medium for that reason. Note the *config repository itself is not* stale-captured (`$config` is the live `Config\Repository`; `use ($config)` re-reads at call time) — only this explicit memo is.

```php
if (isset($channels[$bucket])) { return $channels[$bucket]; }   // short-circuits before account_id re-read
```

---

## RULES OUT (checked, found correct)

**Area A — `TeleframeServiceProvider.php`**
- **HMAC/secret-capture in singletons:** every `singleton()` factory resolves its collaborators *inside* the closure (`$app->make(...)`), not at registration time. `$config` is captured by `use ($config)` but it is the live `Config\Repository` singleton, so every `$config->get()` reads current values — hunt item 4 (stale config) does not apply to the tstore/backup/queue/schedules bindings.
- **Circular resolution:** traced `RelayVaultTerminalFactory` → `RelayFactory` → `RelaySessionResolver`, and `RelayVaultTerminalFactory` → `RelayActiveAccount` → (`CacheInterface`, `RelayFactory`). No binding resolves another that resolves back. `TstoreCommand::SERVICE_KEY` → `CHANNEL_FACTORY_KEY`/`INDEX_KEY`/`HOT_CACHE_KEY`/`QUEUE_KEY` are all one-directional `bind`s.
- **Eager boot resolution:** no `->make()` of a teleframe binding at register/boot time except `app('config')` and `app('events')`. `Schema::hasTable('tf_store_buckets')` (line 701) *is* a DB query, but it sits inside a `bind()` (not `singleton()`, not called in boot) so it only fires on first resolution of `TstoreCommand::INDEX_KEY`.
- **Double registration of routes/middleware/views:** `aliasMiddleware` is idempotent; `DashboardRoutes::register()` is guarded by `self::$registered` (line 41/49-52); `Router::macro()` in this framework version overwrites silently rather than throwing (verified `vendor/.../Macroable.php:31-34`), so a double `boot()` is harmless.
- **`ReadOnlyScope` process singleton** (`src/Laravel/Services/ReadOnlyScope.php`): audited for cross-request bleed. It is a refcount, `ScopeTelegramReadOnly` records ownership on `$request->attributes` (`FRAME_ATTRIBUTE`) rather than the instance, and `terminate()` returns early unless *this* request opened the frame (lines 146-156) — so a concurrent request's frame cannot be closed early. Over-restriction (stuck read-only) is the only failure mode and is fail-safe.
- `RelayReadOnlyGrants` / `RelayActiveAccount` singletons are keyed by granted identity / tenant scope, not by request.

**Area B — `src/Laravel/Http/`**
- **`VerifyMiniAppInitData` (all six questions):** HMAC **is** computed and compared with `hash_equals` (line 87); secret key is `hash_hmac('sha256', $botToken, 'WebAppData', true)` (line 84) — the correct keyed direction; the data-check-string is `ksort`ed and `\n`-joined (lines 75-81); **`auth_date` freshness IS checked** (`isFreshEnough`, line 108) and it runs **after** `hash_equals`, never before; absent/unparseable `auth_date` fails **closed** (line 135-140); future `auth_date` beyond a 60 s skew tolerance fails closed (line 147). No missing-signature path.
- **`tg.miniapp` skippability:** opt-in by design (host attaches it); `tg.miniapp` is correctly *not* on `Route::telegramWeb()`, which instead carries `tg.auth` + `tg.readonly` (line 983). `tg.auth` fails **closed** — a resolver that throws is a deny, not an allow (`RequireTelegramUserSession.php:76-78`). An unauthenticated request to `/tg` cannot reach `TelegramWebController`.
- **Tenant scoping:** `ConcernsScopesVault` degrades to `whereKey(0)` (zero rows) when `$request->user()` is null — never to an unscoped query — and both controllers *and* the query use it (`RelayTicketController:50`, `RelayPresenceController:131/155`, `RelaySwitchController:40`, `AccountsController:78/97`, `AppsController:152/194`). Cross-tenant `{id}` access404s.
- **Anonymously-registered routes:** only `passport/login/start` + `login/callback` sit outside `auth`, and they are gated three ways — capability flag (`anonymous_login`, default false), session-fingerprint binding (refuses a request with no started session, `PassportController:557-576`), refusal of an already-authenticated browser, and `throttle:N,1` on the group. The fingerprint is a digest; the raw session id is never returned or logged.
- **`TelegramWebhookController`:** uses `hash_equals` on the secret (line 235); when no secret is set it returns **503** unless the host explicitly set `webhook_require_secret=false`, and it logs at `error` level in that case — fail-closed default.
- **`TelegramWebController` path traversal:** `..` rejected on the decoded segment (line 80), then `realpath()` + `str_starts_with($resolved, $distPath)` where `$distPath` is itself a `realpath()` (line 86) — the prefix check is sound; `tgweb-patches` / service-worker served `no-store` (line 181-183).
- **Credential leaks:** `AccountsController::payload()` returns only `has_session: bool` — never the session string; `AppsController::mask()` shows only 4+4 of `api_hash`; the parked login state is `Crypt::encryptString`'d at rest (line 264) and holds `api_hash` only inside that ciphertext; `ExceptionRedactor` is applied to every caller-visible TelegramException message; no token/session appears in any URL, log line, or response body in this directory.
- Minor, not reported as findings: `loginStart` puts the flow token in a `callback_url` query string (PassportController:424) and `verify`/`password` accept a `login_id` UUID without re-checking it against the requesting user — both are single-use/high-entropy bearer capabilities over an `auth`-guarded group, and the flow token is session-bound.

**Area C — `src/Teleframe/Stage/`**
- **`preg_*()` in `src/Teleframe/**`:** `grep -rn "preg_" src/Teleframe/Stage/` → **zero hits**. Pattern matching in `StageRegistry::patternMatches` is `str_ends_with`/`str_starts_with`/`str_contains`/`sscanf`.
- **Statics:** `grep -rn "static \$\|static ::" src/Teleframe/Stage/` → **zero hits**. No static mutable registry state.
- **Persistence:** `StageState` is plain arrays behind a PSR-16 `CacheInterface` (`StageState.php:241`), so state is *not* in-process and does not diverge across workers — the concurrency defect is #3 (lost update), not divergence.
- **Container flag hygiene:** `enterStageFlow`/`leaveStageFlow` push and pop a stack and are wrapped in `try/finally` (lines 64/66/111-113), so the `FLAG` binding and the flagged `TelegramContext` are restored on every path including exceptions, and correctly deleted when this middleware was the one that raised them.
- **`StageSet::pendingField` fall-through:** line 448 is unreachable — `finalStep()` falls back to the last declared stage, so the walk always hits `isFinal()` and returns `complete: true`. `compile()` also rejects empty/stage-less sets.
- **`StageFormRequest`:** validates against the *same* `rules()` as the web leg; the `is_subclass_of` guard (line 32) means an arbitrary class cannot be instantiated through it.
- **Cross-account key collision:** `StageMiddleware.php:62` casts `$update->accountId` to string, and `Update::$accountId` is a non-nullable `int` (src/Teleframe/Handler/Update.php:22), so the documented `''` "anonymous" key is only reachable for account id `0` — not a shared-state hazard.

## CROSS-BOUNDARY NOTES
- `src/Teleframe/Identity/Guards/TgWebAppGuard.php:131` takes the binding-selection `account_id` from unsigned request input (finding #5); the query it feeds is in `Identity/TlUserBinding.php`, another lane's area.
- `src/Laravel/Providers/TeleframeServiceProvider.php` binds `RelaySessionRegistry` implicitly (auto-resolution) — the `PresenceFeed` factory at line 606-609 throws a bare `RuntimeException` if it is ever absent, which `RelayPresenceController::presenceFeed()` (line 176) does **not** catch (it catches only `BindingResolutionException`) → a 500 rather than the intended silent degrade. No caller in `src/` omits the binding today; noted for the Control/Relay lane.

**Commands run:** all reads, `find`/`wc -l`/`grep -n`/`cat -n`/`sed -n`, all bounded with `timeout -k 5` (10-30 s). No edits, no writes, no migrations, no `artisan`, no DB access, no `.env` read. No command exited 124.
