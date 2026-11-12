L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **security remediation**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, section "LANE: Passport auth re-derivation (cea66b62)" (SEC-C1..C4, M1, M2, L1-L4) and section "LANE 7: Bot/Vault/Console (b6fc2012)" (C1, H5). The headline CRITICAL: when `TELEFRAME_PASSPORT_ENABLED=true` AND `TELEFRAME_PASSPORT_ANONYMOUS_LOGIN=true` (BOTH default false), an attacker logs in as ANY USER by forging the Passport element hash — the module never verifies `EncryptedPassportElement.hash` (which Telegram specifies as `sha256(bot_id + type + value + bot_token)`) and never receives the bot token at all (`grep "bot_token|element_hash"` over `src/Teleframe/Passport/` + `src/Core/Passport/` returns NO MATCH). The only integrity check is `PassportDecryptor.php:263`, a hash over the ATTACKER'S OWN plaintext. Verified chain: `GET /teleframe/passport/login/start` (anonymous, returns `public_key` + `nonce`) → encrypt a payload to the PUBLIC key → `POST .../login/callback` with the victim's email as a plaintext §6 element → `Auth::guard()->login($user)` at `PassportServiceProvider.php:454`. Also: `/ops` (`OpsController.php:29` takes no `Request`, so it cannot scope) leaks cross-tenant error detail to any logged-in user; `telegram/start` has no throttle and burns the shared `api_id`; the bot token sits in the URL PATH (`BotClient.php:49`) though the reachability triage found the leak mechanism does NOT survive Laravel.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB or open a network connection. NEVER read `.env` or print a real credential or session string. READ-ONLY. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. This cluster has ONE finding that is architectural, so your most valuable output is separating "fix" from "remove" from "document".

For each finding: (1) 2+ concrete options incl. status quo AND an explicit REMOVE-OF-FEATURE option where one exists; (2) feasibility VERIFIED against the code — quote the lines; (3) cost — files/lines, data/config migration, coordinated deploy, what breaks half-done; (4) what it makes WORSE (in particular: does removing a feature break a documented public contract?); (5) recommendation + early signal that proves it wrong; (6) interactions.

SPECIFIC QUESTIONS YOU MUST ANSWER WITH EVIDENCE:
- **SEC-C1 is the big one.** Enumerate the options honestly:
  (a) VERIFY each element's `hash` against the bot token — this requires the module to RECEIVE the bot token, which it currently never does. Where would that come from? Trace how `PassportKeyLoader` gets the RSA private key (`src/Teleframe/Passport/`) and ask whether the same loader could supply the token without widening the trust boundary. What is the blast radius of a host that has a Passport key but no bot token (Bot API Passport REQUIRES a bot — verify from the module's own validation)?
  (b) REMOVE the anonymous-login path entirely (`anonymous_login` flag) and keep only the verified webhook path. What breaks? Is the webhook path the documented primary flow? Check `docs/` for what the feature is FOR.
  (c) Keep the feature but require the caller to supply the bot token per-flow.
  (d) Document the trust model and make the flag name say what it is (`anonymous_login` currently reads as a feature toggle, not "unauthenticated identity assertion").
  For each: what is the SECURITY improvement, and what is the FUNCTIONAL regression for a host that legitimately uses it?
  Also answer: is there an option that keeps the feature AND is safe, or is the honest answer "this feature is unsound as specified and must either gain the bot token or go"?
- **`public_key` served to anonymous callers** — the triage says standalone this is NOT a vulnerability (it IS a public key) and its significance is only as the enabler for C1. Confirm or refute that reasoning: does the repo's `ExceptionRedactor` class (which exists but is NOT invoked on this path) change the calculus? What is the cheapest correct fix if C1 is fixed — does `public_key` still need to be anonymous?
- **Bot token in URL path.** The triage found `BotClient.php:54` uses `retry(..., throw:false)` and never calls `->throw()`, so HTTP status errors raise nothing and a real `ConnectException`'s message does NOT carry the token. Confirm. If the token is unreachable in practice, is the finding still worth fixing (defence in depth), and what is the one-line change that removes it from the URL entirely (header auth? `?token=`?) — verify Telegram's Bot API accepts an alternative.
- **`/ops` scoping.** `OpsController::show()` takes no `Request` so it CANNOT scope, while 9 sibling controllers use `ConcernsScopesVault`. Price: adding the scope (is `OpsReadModel` able to take an account id? does the UI need a cross-account view?) vs removing the endpoint vs leaving it and documenting that it is an operator-only surface.
- **Prioritise by exploitability**, not by severity label: which of these requires the host to opt in, and which is live on a default install? The triage found only `/ops` is default-reachable (authenticated).

RETURN: an options brief per finding, PLUS a one-paragraph recommendation on the Passport feature specifically that states plainly whether the honest answer is "fix", "remove", or "gate harder". Mark UNVERIFIED claims explicitly. Do not soften the CRITICAL — but do not overstate reachability either.

I'll start by reading the evidence ledger sections I own.

I have everything. Writing the brief.

---

# OPTIONS BRIEF — Security remediation cluster
**Lane:** read-only, L2. Nothing was edited, staged, or executed against a DB/network. All claims below are quoted from files in `/home/me/Documents/projects/teleframe`. Claims I could not verify are marked **UNVERIFIED**.

---

## 0. REACHABILITY FIRST (this reorders the whole cluster)

| Finding | Default install? | Opt-in required | Attacker precondition |
|---|---|---|---|
| **SEC-C1** Passport anon login | **NO** — inert | `TELEFRAME_PASSPORT_ENABLED=true` **AND** `TELEFRAME_PASSPORT_ANONYMOUS_LOGIN=true` | none (anonymous) |
| **SEC-M1** `/ops` unscoped | **YES** — live | none | any authenticated dashboard user |
| **SEC-M2** `telegram/start` unthrottled | **YES** — live | none | any authenticated dashboard user |
| **SEC-C4** `public_key` anonymous | n/a (inert alone) | same2 flags | none |
| **Bot token in URL** | no | a configured bot | none (but leak unreachable — §4) |
| **SEC-L1..L4** | no | same 2 flags | none |

**Verified:** `PassportAnonymousLoginService.php:256-260` — `if (! $this->config->enabled() || ! $this->config->anonymousLoginEnabled()) { throw ... }`; `PassportConfig.php:394` `'enabled' => false`, `:418` `'anonymous_login' => false`. **On a default install the CRITICAL is not reachable.** It is CRITICAL-**WHEN-ENABLED**, and that qualifier must survive into any report.

**One correction to the triage that changes the ranking:** `TelegramLoginController::start()` already scopes the credential it burns — `TelegramLoginController.php:55`: `$app = $this->scopedApps($request)->whereKey((int) $data['app_id'])->first()`, then `:69-74` `sendPhoneCode($phone, (int) $app->api_id, (int) $app->api_hash, ...)`. So SEC-M2 burns **the caller's own vault app credential**, not a cross-tenant shared one. The triage's "burns the shared `api_id`" is true only in the degenerate single-app case. Downgrade to LOW-MEDIUM is right; "shared" is not.

---

## 1. SEC-C1 — the architectural finding

### The chain, re-verified end to end

1. **Anonymous public key.** `DashboardRoutes.php:173-176` — `$middleware = ['web']; if ($limit > 0) { $middleware[] = 'throttle:'.$limit.',1'; }`, no `auth`. `PassportController.php:416` returns `'public_key' => $config->publicKey()`.
2. **Forgery is computable.** The only integrity check is `PassportDecryptor.php:263` — `hash_equals(hash('sha256', $padded, true), $rawHash)`, a hash over the attacker's **own** AES input. Anyone with the public key can produce a self-consistent `data`/`hash`/`secret` triple.
3. **Identity comes from attacker plaintext.** `PassportVerifiedClaims.php:167-171`:
   ```php
   if ($type === self::EMAIL_TYPE) {
       $value = self::readableString($element['email'] ?? null);
   ```
   No `hash` field is read. **Verified:** `grep -rn "bot_token\|element_hash" src/Teleframe/Passport/ src/Core/Passport/` → **NO MATCH**. The element `hash` field is read nowhere in the module.
4. **The claim selects the row.** `PassportAnonymousLoginService.php:333` `$user = $this->find($column, $value);` → `:472` `$userClass::query()->where($column, $value)->first();`.
5. **`require_verified` is decorative.** Read at `:446` — it only **appends a sentence to an error message**: `' — teleframe.passport.require_verified is enabled and is honoured here too'`. The docblock claim at `:83-91` ("VERIFICATION IS UNCONDITIONAL ON THIS PATH… a vetted field is the price of admission") is **false as written**: nothing cryptographic vouches the field.
6. **Session ride.** `PassportServiceProvider.php:452-455` — `$guard->login($user)` + `$session->regenerate()`.

### Two facts I found that the triage did not record, and that change the option set

**(A) The webhook path has a real trust anchor — so option (b) is stronger than it looks.**
`TelegramWebhookController.php:30-34` verifies `X-Telegram-Bot-Api-Secret-Token` with `hash_equals`, and `:35-53` **fails closed with 503 when no secret is configured**, unless the host explicitly sets `webhook_require_secret=false` (`src/Laravel/config/teleframe.php:77`, default `true`). So the *attach* path's Telegram-vouchedness rests on a real authenticated channel, not on element hashes. The anonymous path has no equivalent — `passport/login/callback` accepts a body from anyone who has the public key.

**(B) The module does NOT require a bot.** `botId()` / `botUsername()` (`PassportConfig.php:251-260`) are read **only** to build the JSON response (`PassportController.php:407-408`, `:418-420`). There is no validation that `bot_id != 0` or `bot_username != ''` anywhere in the passport chain. With `bot_username === ''` the response's `telegram_url` is `null` (`:418-420`) — a host with a Passport RSA key and **no bot at all** still serves a live login endpoint. **Blast radius of "Passport key but no bot token": total, and it costs the attacker nothing.** The feature is exploitable in a configuration where it is *useless but running*.

### Options

#### Option 0 — STATUS QUO. Leave both flags false.
- **Security:** unchanged. Fine only if nobody ever sets the flag.
- **Functional regression:** none.
- **What makes it worse:** nothing ships. But nothing also *prevents* the flag; the failure is one `.env` line away and no gate fires.
- **Cost:** zero.
- **Honest verdict:** not acceptable as a *resolution*; acceptable as the shipped posture.

#### Option A — VERIFY each element `hash` against the bot token. *(the "fix" option)*
- **Where does the token come from?** It does **not** need a new trust boundary. The repo **already has precedent**: `VerifyMiniAppInitData.php:27-32` reads
  ```php
  $botToken = config('teleframe.bot_token') ?? config('teleframe.default_bot_token') ?? …;
  ```
  purely to compute a Telegram HMAC, and fails 500 when absent. `TelegramWebhookController.php:65` reads the same key. So `config('teleframe.bot_token')` is an **established, non-secret-at-rest-by-this-repo, single-host** accessor. `PassportKeyLoader` is the wrong place to look — it is deliberately a **path-only** holder (`PassportKeyLoader.php:10-13`, `:45-48` "the configured PEM path (never the key material)"), so it cannot and should not grow a second credential. The token must arrive as its own config key, resolved by `PassportConfig`, mirroring `VerifyMiniAppInitData`.
- **Formula — PARTIALLY UNVERIFIED.** The brief states `sha256(bot_id + type + value + bot_token)`. I could not verify that formula: **the repo's own vendored Bot API spec does not contain it.** `src/Schema/schema/sources/botapi-spec.json:28933-28939` describes `EncryptedPassportElement.hash` only as *"Base64-encoded element hash for using in PassportElementErrorUnspecified"* — no construction. `docs/reference/telegram-passport-official.md` (397 lines) documents `SHA256(credentials)`, `SHA512(secret+hash)`, `SHA256(data)` and `SHA256(file_content)` but **never the element-level hash and never a bot token**. The repo also ships **no per-element `secret` field** — the `EncryptedPassportElement` field list is `type, data, phone_number, email, files, front_side, reverse_side, selfie, translation, hash` (spec lines 28862-28939), with no `secret`. **Before implementing, the exact byte layout (order, separators, base64-vs-hex, element `secret` presence for `email`/`phone_number` types) must be re-derived from `core.telegram.org/bots/api-passport`.** I did not fetch it (no network in this lane).
- **Security improvement:** **eliminates the forgery**. This is the only option that does.
- **Functional regression:** a host that legitimately uses it **keeps the feature intact** *provided* it runs a bot and sets the token. A host with an MTProto/userbot + Passport key and no bot token **loses the path entirely** (see the fail-closed design below). Real risk: the token lives in `TELEGRAM_BOT_TOKEN` in env for most hosts, so `bin/scan-credentials.php` may flag it — needs a scan run.
- **Cost:** ~40-70 lines in `PassportConfig` (a `botToken()` accessor + a `0 = fail closed` rule), a `PassportElementHasher` class (~80-120 lines, zero-regex per `src/Teleframe/` rules), wiring into `PassportVerifiedClaims::fromPassportData()` (which currently takes only `$passportData` — it will need the token, so its **signature changes**, touching `EncryptedCredentials`, `UserScopePassportWire`, and every test fixture builder), a new `teleframe.passport.bot_token` key **which must be added to `tests/Config/ConfigKeyRegistry.php`** (the registry pins every key — verified `:144-162`), and a coordinated deploy because a host that upgrades without setting the key loses a working login.
- **What breaks half-done:** shipping the hasher but not the key → **worse than today**, because every login fails with an opaque refusal. The key and the hasher must land in one change. This is the single biggest risk in the whole cluster.
- **Recommendation:** **this is the only option that keeps the feature and is safe. Ship it fail-closed**: `bot_token` empty ⇒ the anonymous login `chain()` throws at the gate, before `pending->consume()`, mirroring `:256-260`.
- **Early signal that proves it wrong:** any real Telegram `PassportData` whose recomputed element hash does not match under the implemented formula. That is a **one-request** test and it must be run against captured live traffic *before* the hasher lands — not after.

#### Option B — REMOVE the anonymous-login path. Keep only the verified webhook path.
- **Is the webhook path the documented primary flow?** **Yes, unambiguously.** `docs/telegram-passport.md:142-153` §3.3: *"The three routes above are ATTACH… by construction there is no anonymous visitor anywhere in that flow… `TELEFRAME_PASSPORT_ENABLED` therefore gives you verified Telegram identity + a binding row on your existing user."* And `docs/usage/passport.md:16-21` frames anonymous login as *"the other half"* — a second, separate, off-by-default capability.
- **Security improvement:** the forged-claim channel ceases to exist. There is no unauthenticated route in the passport surface at all (`DashboardRoutes.php:116-118` stay inside the `auth` group).
- **Functional regression:** **total for any host that uses it.** That host loses Telegram-Passport-as-a-login-method entirely and must re-architect: the user authenticates by session first, then attaches Passport as an identity/verification step. For a product whose login *is* Passport, this is a product redesign, not a patch.
- **Does it break a documented public contract?** **YES — this is the only option in the cluster that does.** `docs/usage/passport.md:277` and `docs/telegram-passport.md:157-175` document `anonymous_login` in a **user-facing config table** with a route table naming both routes. Removing it breaks a published contract for anyone who built against it. It is a semver-major event.
- **Cost:** delete `PassportAnonymousLoginService.php` (531 lines), the anonymous route pair (`DashboardRoutes.php:163-186`), the `anonymous_login` config key + `PassportConfig::anonymousLoginEnabled()` + its default, and **`tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php` (40 `anonymous` references) + `tests/Passport/PassportAnonymousLoginServiceTest.php` +11 refs in `tests/Passport/PassportIdentityIntakeTest.php`** — roughly 70+ test assertions deleted. Plus `ConfigKeyRegistry`, plus both docs, plus a CHANGELOG major.
- **What makes it worse:** if `ConfigKeyRegistry` is edited before the class deletion, or vice versa, you get a half-removed feature that no longer refuses but no longer resolves.
- **Early signal that proves it wrong:** any host in the field relying on it — which is **UNVERIFIABLE from this repo**; there is no usage telemetry here.

#### Option C — Keep the feature, require the caller to supply the bot token per-flow.
- **Security:** equivalent to A **if** the caller is trusted; **strictly worse than A** if not, because a per-flow caller-supplied token is an attacker-controlled input again — that is literally the vulnerability restated.
- **Honest verdict: reject.** It re-introduces C1 with extra steps. Listed only because the brief asked for it.
- One salvageable variant: **the host supplies the token via an injected resolver closure** (`PassportAnonymousLoginService` already takes a `$finder` closure at `:457`, so DI seams are idiomatic here). That is A with indirection, not C.

#### Option D — Document the trust model; rename the flag.
- **Security improvement:** **zero.** It does not stop a single forged login. It is honest, but it is not a mitigation.
- **Real, non-zero value:** it converts an invisible footgun into a visible one. Today `anonymous_login` reads as a feature toggle; it is in fact *"assert a Telegram-verified identity from an unauthenticated caller, trusting the caller's envelope."* A rename is a **~1-line config change + 2 doc tables + registry entry**, and it is the correct **fallback if A is not shipped**.
- **Cost:** ~10 lines.
- **Early signal it is wrong:** nobody reads it. A renamed flag does not stop an operator who set the old one.

---

### The decisive asymmetry

Options A and D are compatible and should ship **together**: A removes the hole, D makes the *remaining* capability's real cost legible. Option B is correct **only** if the maintainer concludes A cannot be delivered safely (i.e. the hash formula cannot be re-derived and pinned) — and B is the more honest failure mode, because A's half-done state is worse than B.

**Cost of doing nothing (status quo):** the CRITICAL stays CRITICAL for anyone who enables it. There is no compensating control anywhere — I checked: no `require_verified` gate (`:446`, cosmetic), no rate limit that prevents one attempt (the throttle is `10/min/IP` and **one attempt is all it takes**), no IP allow-list, no `webhook_require_secret` equivalent on this path.

---

## 2. SEC-C4 — `public_key` served to anonymous callers

**Confirm the triage reasoning: yes.** A public key is public by definition; `PassportConfig.php:367-373` says so in its own docblock. **It is not an independent vulnerability and should not be reported as one.** It is the *step-2 enabler* for C1 and belongs in the C1 narrative, not as a separate finding.

**Does `ExceptionRedactor` change the calculus? No — and the question is a red herring.** `ExceptionRedactor` is an exception-message scrubber for the Notify/Telegram-chat reporting path (`ExceptionRedactor.php:8-9`, "the security surface of exception reporting"). It has no bearing on whether a hash is verified. Its **absence** on the passport path is **also not a defect**: the passport module's refusal messages are value-free by construction — `verifiedIdentityField()` names claim **types** only (`:437` "TYPE NAMES ONLY, never the values"), and I found **no path in this repo that routes a `PassportLoginException` into `ExceptionReporter`** (`ExceptionReporter` is reached only from `TelegramLoginController.php:180-184`). Marked **UNVERIFIED** for host applications that wire their own reporter.

**Cheapest correct fix once C1 is fixed — does `public_key` still need to be anonymous?** **No.** If the attacker gains nothing from the public key (because the envelope is bound by the element hash), the endpoint's remaining purpose is to hand an honest browser the handshake. Then the correct hardening is to require `bot_id != 0 && bot_username != ''` at the gate — which makes the handshake *usable* rather than a null-URL stub — and to keep the route anonymous, because **an anonymous route serving a public key is not a finding.** Cost: ~5 lines. Do not "fix" C4 by adding `auth` to the route: that would break the feature's only purpose without adding a control.

---

## 3. SEC-M1 — `/ops` unscoped cross-tenant leak

**Re-verified.** `DashboardRoutes.php:103` is inside the `web`+`auth`+`tg.readonly` group (`:65-68`). `OpsController.php:29` — `public function show(): JsonResponse` — **takes no `Request`**, so it *structurally cannot* scope, while nine siblings use `ConcernsScopesVault` (`:24-43`, owner-morph on `owner_type`/`owner_id`).

**Default-reachable and authenticated — the only finding in this cluster that is live out of the box.** Leaked content is bounded: `OpsReadModel.php:203-207` returns only `id`, `reason`, `error`, `account_id`, `ts` — **no stack traces, no message bodies.** MEDIUM is correct; the triage's correction from "anonymous" is right.

**Options:**

| | Option | Security gain | Cost | Makes worse? |
|---|---|---|---|---|
| **0** | **STATUS QUO** — document as operator-only | none | ~5 lines doc | no, but the doc is invisible to a logged-in non-operator |
| **1** | **SCOPE** by account, in the controller | full | **Not cheap — see below** | possible: breaks the UI |
| **2** | **REMOVE** the endpoint | full | small code, **large functional loss** | see below |
| **3** | **GATE** behind an operator-only middleware | full for the stated threat | ~20 lines | a host with no operator role loses the page |

**Option 1 feasibility — the honest answer is that `OpsReadModel` is only partly scopable.** Constructed at `OpsReadModel.php:48-52` as `__construct(?RedisConnectionContract $redis, ?Closure $supervised, int $limit = 50)` — **no account id parameter exists, and adding one is a signature change to a `final` class with a container seam (`REDIS_KEY`, `SUPERVISOR_STATE_KEY`) that `OpsController.php:39-52` and the CLI `teleframe:supervise --status` both construct.** Per source:
- `deadLetters()` **can** be filtered — it already carries `account_id` (`:204`). Cheapest: filter in the controller after `snapshot()`. ~10 lines, no signature change.
- `failingIngest()` **cannot** — it returns `entry_id`/`attempts` with **no account_id** (`:158-162`), and `STRIKES_KEY` is a flat hash keyed by entry id. Scoping it needs a **key-format change to the writer in `IngestConsumer`**, i.e. a data migration of live strike state. **This is the real cost, and it is why "just scope /ops" is not a 10-line job.**
- `backlog` (`:96-99`) and `failingTotal()` are **global counters** with no account dimension at all.
- `supervised` rows are an opaque host closure (`:210-221`) — scoping them is the host's problem.

**Does the UI need a cross-account view?** `/ops` is described as *"the Horizon-style failed-jobs view the package's own supervisor feeds"* (`DashboardRoutes.php:100-102`). **UNVERIFIED** whether any shipped Blade view consumes it — I did not enumerate `src/Laravel/resources/views`. **This must be checked before choosing between 1 and 3**; it is the single fact that decides the option.

**Recommendation:** **Option 3 (gate) now, Option 1 (scope `deadLetters`) next, and treat `failingIngest`/`backlog` scoping as a separate goal.** Option 3 is ~20 lines, ships in one change, closes the stated cross-tenant leak for any host that has more than one tenant class, and does not require a Redis key migration. **Option 2 (remove) is the wrong call** — it is the only other contract break here: `docs/` describes `/ops` as a shipped operator surface and the CLI `--status` shares the read model, so removal is a functional regression with no compensating security gain over gating.

**Early signal that proves Option 3 wrong:** a host whose dashboard users are all operators across all tenants — then there is no cross-tenant boundary to draw and the endpoint was never the problem. Check `ConcernsScopesVault`'s presence on the other nine controllers first: if those hosts are single-tenant, this whole finding is theoretical.

---

## 4. Bot token in the URL path

**Triage CONFIRMED, both halves.**

1. `src/Bot/Services/BotClient.php:49` — `$url = self::API_BASE_URL . $this->botToken . '/' . $method;` with `API_BASE_URL = 'https://api.telegram.org/bot'` (`:22`). The token is in the **path**.
2. `:54` — `$request = $request->retry($this->retries, 100, throw: false);`, and `grep -rn '\->throw(' src/Bot/ src/Teleframe/BotMap/` → **NO MATCH**. Status is then checked by hand at `:95-98`, which throws `TelegramException("Telegram Bot API [{$errorCode}]: {$description}")` — **`$description` comes from the JSON body, not the URL.** So no `RequestException` carrying the URL is ever raised, and a `ConnectException`'s message is a driver string. **The token does not reach an exception message.** Note this is partly *because* `throw:false` + no `->throw()` — i.e. the leak mechanism's absence is a side effect of a missing error-handling idiom, not of a deliberate redaction. Anyone adding `->throw()` re-opens it.

**Is it still worth fixing?** **Yes, as defence in depth — but at LOW, not MEDIUM.** Two residual channels survive even though exceptions don't: (a) any reverse proxy / CDN / APM that logs request URIs — a very common default; (b) Laravel's `RequestException` path reopens the moment anyone adds `->throw()`. Neither is reachable *today* in this repo. **Do not let the LOW label become an argument to skip it** — the fix is genuinely one line.

**The one-line change.** Telegram's Bot API accepts the token as a **query parameter** — `https://api.telegram.org/{method}?bot_token={token}` — which is documented alongside the path form and is the standard alternative. That is a one-line change to `:49` (build `self::API_BASE_URL . $method` plus `'bot_token='` in the query of `post()`). **Header auth (`Authorization: Bearer <token>`) — UNVERIFIED.** I did not fetch the Bot API docs in this lane (no network) and will not assert it is accepted; the query-parameter form is the one I would stand behind.

**Cost / what it makes worse:** ~1 line, plus a fake-HTTP test asserting the URL shape (`tests/` has BotClient coverage). **Risk:** anything in the host that pattern-matches `api.telegram.org/bot<token>/` — a webhook-registration helper, a proxy allowlist, a log scrubber — breaks silently. Grep first.

---

## 5. SEC-L1..L4 — four LOWs, one brief| ID | Finding (verified line) | Options | Recommendation |
|---|---|---|---|
| **L1** | Flow token in a URL — `PassportController.php:424` `'callback_url' => route(…).'?flow='.$ticket->token()` | (a) move to a POST body; (b) keep + rely on the session binding at `:452` | **Keep (b).** The session-fingerprint binding at `:279-283` already makes a leaked token worthless to a different browser, which the code says in as many words (`:272-278`). Moving it is churn. Fix only if (a) is free. |
| **L2** | Throttle silently disabled by config — `DashboardRoutes.php:174` `if ($limit > 0)` + `PassportConfig.php:221` `return $limit < 0 ? 0 : $limit;` | (a) reject negative at boot; (b) log at `warning` on resolve; (c) status quo | **(b)** — ~5 lines, in `PassportConfig::loginRateLimit()`. A negative value on an unauthenticated auth endpoint should be *visible*. Not (a): it breaks a host's boot over a typo. |
| **L3** | No `auth_date`/freshness — the callback has no equivalent of `VerifyMiniAppInitData.php:135-140` | (a) add an `auth_date` freshness check; (b) shorten `nonce_ttl` from 900s | **(b) now, (a) if reachable.** L3 is only meaningful *if* a captured envelope is worth replaying — and under Option A it is not, because a replayed envelope still needs a valid element hash. **Fixing L3 before C1 is security theatre: it narrows a 15-minute window on an attack that needs zero windows.** |
| **L4** | `MAX_ELEMENTS=32` only on the controller path (`PassportController.php:124`, applied at `:724`); `EncryptedCredentials::fromUpdate()` reads `$passportData['data']` **before** that bound | (a) move the bound into `EncryptedCredentials`; (b) status quo | **(a)**, ~3 lines. It is a one-way move that closes the direct-service-caller hole permanently. Do it whenever the passport module is next touched. |

---

## 6. Recommendation on the Passport feature (SEC-C1) — the honest answer

**The honest answer is FIX, not remove and not "gate harder" — but the fix is a real feature addition, not a patch, and the current code is unsound as specified.** The module reads a value it calls "Telegram-verified" and treats it as an authentication factor, while the *only* thing tying that value to Telegram is a hash the caller supplied and recomputed over their own plaintext; the module never sees the credential (`sha256(bot_id + type + value + bot_token)`) that would make the word "verified" true. That is a correctness bug in a security primitive, not a hardening opportunity, and no amount of rate-limiting, session binding, or documentation changes it. The fix is available without widening the trust boundary: `config('teleframe.bot_token')` is already read by `VerifyMiniAppInitData.php:27` for exactly this class of check, and the module already holds `bot_id` — so add the token as its own config key, verify every `email`/`phone_number` element's `hash` **fail-closed** (empty token ⇒ the anonymous gate throws, before `pending->consume()`), and land it **in one change with the key**, because a hasher shipped without a key is strictly worse than the status quo. **Remove is the honest fallback, not the primary answer** — the feature is documented as the login path for a real class of host (`docs/usage/passport.md:16-21`, `docs/telegram-passport.md:142-175`) and removing it is a semver-major that breaks a published contract; it becomes correct only if the element-hash formula cannot be re-derived and pinned against live Telegram traffic, which is a fact I could **not** establish in this lane. **Gate harder is not available as a solution** — `anonymous_login` is already off by default and already double-gated (`PassportAnonymousLoginService.php:256-260`), and one successful forgery needs exactly one request inside a 10/min budget. **And note the priority inversion this brief produces:** C1 is CRITICAL but opt-in; `/ops` is MEDIUM and live on every default install behind one authenticated login. Sequence accordingly: `/ops` gate first, Passport fix second, the LOWs with the fix, bot-token-in-URL whenever someone next touches `BotClient`.

**Marked UNVERIFIED, and each one gates the recommendation:** (1) the exact element-hash byte layout — the repo's vendored spec and its own normative reference document **do not contain it**, and `EncryptedPassportElement` has **no `secret` field** in the shipped spec, so the formula must be re-derived from `core.telegram.org/bots/api-passport` before any code is written; (2) whether `Authorization: Bearer` is accepted by the Bot API — use the query-parameter form instead, which I can stand behind; (3) whether a shipped Blade view consumes `/ops` — this decides scope-vs-gate; (4) whether any host application routes `PassportLoginException` into `ExceptionReporter`; (5) whether any host outside this repo has `anonymous_login` enabled.
