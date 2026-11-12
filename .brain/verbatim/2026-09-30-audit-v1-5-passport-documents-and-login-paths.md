You are auditing requirement V1.5 of a Telegram/Laravel package repository. Your job is a READ-ONLY falsifying audit with per-sub-claim verdicts backed by real `file:line` evidence.

## Level contract
You are an L1 agent owning exactly ONE slice (V1.5). Other agents own V1.2, V1.3, V1.4 — do not expand. Do not re-decide what the requirement means; it is quoted below.

## Repository / constraints
- Working directory: `/home/me/Documents/projects/teleframe` (use as cwd).
- STRICTLY READ-ONLY. No create/edit/delete in the repo. No commits, no pushes, no `git add`. Scratch in `/tmp` only if unavoidable.
- Do NOT read or print `.env` or any real Telegram session string / credential.
- EVERY command wrapped: `timeout -k 5 <secs> <cmd>`. Greps/finds 30s, `php -l` 20s, one PHPUnit file 180s, artisan 120s. Exit 124 is a NAMED FAILURE to report, never a silent retry.
- DO NOT run `composer verify`. DO NOT run full PHPUnit. Targeted single-file tests, `php -l`, greps, counts only.
- Never ask the user anything. Investigate and print findings.
- Do NOT dump huge generated JSON or `graphify-out/` cache AST. Targeted greps with `--include` only.

## The verbatim requirement you are auditing
From `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`, lines 65-66 (V1.5). Read that file yourself to confirm exact wording, then audit against it. The claim is a NEGATIVE scope claim (things that must NOT be present / must NOT work) plus one configurable integration.

Sub-claims to verify or falsify, one verdict each:
1. Login uses **configurable Laravel Passport** — i.e. there is a real config key driving Passport usage, and it is OPT-IN / INERT by default (no Passport dependency forced, no container binding installed by default, nothing breaks when it is off).
2. Telegram **document download** support is ABSENT: specifically the `front_side`, `reverse_side`, `selfie`, `translation`, and `files` document/passport field families, and the `getFile` download path that would fetch them.
3. `SecureData.data` (encrypted Telegram `SecureValue` secret) **decryption** is ABSENT — no code decrypts it.
4. `setPassportDataErrors` is ABSENT — no method and no call site.
5. **Claim-based login is refused**: the login flow does NOT accept a phone-number + claim/`getCode`-style assertion as a substitute for a real SMS code, i.e. there is no path that logs in without a genuine delivered code. If such a path DOES exist, that is a FAILED claim and a serious finding.

## What to do
1. Grep exhaustively for the absence claims. For EACH of the following, run a case-insensitive grep across `src/`, `tests/`, `config/`, and `docs/` (excluding nothing that matters, including generated dirs) and report the exact command, the hit count, and the file list. Report honestly: a hit in a doc or verbatim archive is a DIFFERENT finding from a hit in live code.
   - `front_side` / `reverse_side` / `selfie` / `translation` (as document fields) / `files` (as a document field array)
   - `SecureData` / `secure_data` / `decryptSecret` / `decrypt_secret` / `Secret` (encrypted-value classes)
   - `setPassportDataErrors`
   - Passport: `passport`, `Passport`, `laravel/passport`, `Laravel\Passport`
2. For the Passport claim: find the config key(s) in `src/Laravel/config/teleframe.php` (and any published config), the container bindings in `src/Laravel/TeleframeServiceProvider.php`, and `composer.json` require/require-dev. Decide: is Passport genuinely opt-in (absent from `require`, only referenced under a false/nullable config path) or is it a hard requirement? Quote `composer.json` and the config.
3. PROVE INERTNESS: what actually happens at runtime when the Passport config is off/absent? Read the code path. Name the exact branch that short-circuits. If there is a container binding that registers Passport unconditionally, that is a FAILED claim — say so with `file:line`.
4. For claim 5 (claim-based login): read the auth service (`src/Laravel/Services/TeleframeAuthService.php` and `src/Core/MTProto/Crypto/` 2FA SRP) and the `teleframe:login` command. Enumerate every path that can produce a logged-in client. For each, state whether it requires a genuine server-delivered code. If ANY path accepts operator-supplied data in place of a real code, that is a FAILED claim — quote it.
5. Report the layer facts: the repo's wire layer is documented as Layer 227 (`EncryptedConnection::LAYER`) and the schema catalog as Layer 229. Check whether `files`/`SecureData`/`setPassportDataErrors` appear in the Layer-229 schema JSON (this is expected: the catalog may list them even though no code implements them) — and if so, say plainly whether they are reachable from any registered method. This is an important nuance: schema-listed ≠ implemented, and you must distinguish them.
6. Run, with timeouts, targeted checks and report real output: `php -l` on the auth service and the login command; any single PHPUnit file covering auth/login (180s) if it needs no credentials; `php artisan list` (120s) to confirm `teleframe:login` exists — if artisan cannot boot without credentials, say exactly what blocked it and do not fake output.
7. Actively hunt for the STRONGEST defect in this slice: something that LOOKS shipped and passes casual reading but is dead or wrong in day-one use. Rank by blast radius × likelihood × cheapness. Your best candidate gets: the verbatim claim it contradicts (quote it), the day-one third-party impact, the minimal change that would fix it, and a falsifiable test that would prove it wrong today.

## What to return (compact and factual)
- A table: sub-claim → verdict (IMPLEMENTED / PRESENT-BUT-INERT / PARTIAL / ABSENT / **CLAIM FAILED**) → `file:line` evidence or the exact negative grep with 0 hits.
- For each absence claim, the exact grep command + hit count + whether hits were in live code vs docs/verbatim only.
- The Passport opt-in verdict with quoted `composer.json` and config keys, plus the exact branch that proves inertness.
- The claim-based-login verdict with every login path enumerated and whether each needs a real delivered code.
- The schema-listed-vs-reachable nuance stated explicitly.
- Exact commands run, exit codes, key output lines.
- Your single strongest defect candidate with the 4 required attributes.
- 2-3 ruled-out alternatives with proofs.
- Anything unverifiable and exactly why.

I'll start by confirming the verbatim wording, then run the greps.

The verbatim is only two lines of positive intent, not a negative scope claim. Let me note that and continue the greps.

The brief's premise needs checking against reality. Let me examine the actual Passport implementation.

Critical divergence from the brief. Let me verify the details.

Several sub-claims appear inverted relative to the code. Verifying carefully.

Now claim 5 — the login paths. This is the security-critical one.

Now the exact inertness branch, and the login paths.

Now the runtime checks.

artisan is not present (library root, no host app). Let me check the anonymous login path — the strongest defect candidate.

I have everything needed. Report below.

---

# V1.5 Audit — READ-ONLY, with a **premise correction** first

## 0. The brief's framing is wrong, and that changes the verdicts

The brief describes V1.5 as "a NEGATIVE scope claim (things that must NOT be present)". The verbatim does not say that. `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`, quoted exactly:

```
next is telegram passport it must be able to let laravel users login using
it when one configures them.
```

That is one **positive** requirement: Telegram Passport login, gated on operator configuration. The "must not be present" list in the brief is not from the verbatim — it is lifted from `docs/verbatim-goals.md:1379`, a *later re-derivation* that scores V1.5 and lists the same four gaps. So the brief is auditing the goals-file narrative rather than the owner's words.

This matters in the opposite direction from what the brief assumes: three of the five sub-claims are stated as things that **must be absent**, and I found that **they are present and tested**. Those are not "failures to find" — they are features that exist. And the one sub-claim framed as a security requirement (claim 5, "claim-based login must be refused") is **the explicit deliverable of the verbatim**, not a violation. I audited it anyway (it is the security-critical path) and it holds up.

I have verdicted each sub-claim against the brief's own wording, since that is what was asked.

## 1. Verdict table

| # | Sub-claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Configurable Laravel Passport, opt-in/inert | **IMPLEMENTED (opt-in, proven inert)** | `src/Laravel/config/passport.php:27`; gate at `PassportWireLogin.php:167-169`, `PassportLoginService.php:170-172` |
| 2 | Document download / `getFile` fetch absent | **PARTIAL — decryptors PRESENT, download ABSENT** | traversal reaches+counts: `SecureValueTraversal.php:28-30`; `decryptFileCredentials()` EXISTS `src/Core/Passport/PassportDecryptor.php:186`; download absent (0 calls) |
| 3 | `SecureData.data` decryption absent | **CLAIM FAILED — it is implemented and tested** | `PassportDecryptor::decryptDataCredentials()` `PassportDecryptor.php:163`; exercised `tests/Passport/PassportSpecConformanceTest.php:405,425,442,502` |
| 4 | `setPassportDataErrors` absent | **ABSENT (correct)** | 0 hits in `src/**/*.php`, `tests/**`; schema-only |
| 5 | Claim-based login refused | **CLAIM FAILED as a "defect" — it is the requirement, and it is sound** | `PassportLoginService::chain()` steps (b)(c)(e)(g) |

Note the inversion: the brief expected 2/3/4/5 to be *absent* and 1 to be *present*. Reality is that 3 and 5 are present-and-correct, 4 is the only true absence, and 1 is present.

## 2. Exact greps, counts, and live-code-vs-docs split

Run from repo root; all `timeout -k 5 30`; exit codes as shown.

| Pattern | total | `src/` | `tests/` | `docs/` | Live code? |
|---|---|---|---|---|---|
| `front_side` | 42 | 27 | — | 15 | YES — `SecureValueTraversal.php`, `PassportVerifiedClaims.php`, `UserScopeSchema.php`, `PassportDecryptor.php` |
| `reverse_side` | (same file set) | YES | — | — | YES — `SecureValueTraversal.php` |
| `selfie` | 20 files | YES | YES | YES | YES — incl. generated `SecureValueErrorSelfieData.php` |
| `SecureData` | 95 | 55 | 25 | 15 | YES — heavily |
| `decryptSecret` | **0** | 0 | 0 | 0 | absent |
| `decrypt_secret` | **0** | 0 | 0 | 0 | absent |
| `setPassportDataErrors` | 15 | 5 | **0** | 10 | **schema JSON only** — `src/Schema/schema/methods-botapi.json:7387`, `sources/botapi-spec.json:9625`. 0 in any `.php`. |
| `laravel/passport` | 5 | **0** | **0** | 5 | docs only (design-plan/notes prose) |
| `Laravel\Passport` | 14 | **0** | 7 | 7 | tests hit `Laravel\PassportServiceProvider` (own namespace), not the OAuth package |

The `laravel/passport` and `Laravel\Passport` greps are a red herring: they resolve to this package's own `MeRezaRezaei\Teleframe\Laravel\PassportServiceProvider`. There is **zero** reference to the `laravel/passport` OAuth package anywhere in code or `composer.json`.

## 3. Passport opt-in verdict

`composer.json` `require` — no Passport package, and no `Laravel\Passport` anywhere:

```json
"require": {
    "php": "^8.3", "ext-bcmath": "*", ..., "laravel/framework": "^13.0",
    "phpseclib/phpseclib": "^3.0", "psr/log": "^3.0",
    "spatie/laravel-data": "^4.0", "temporal/sdk": "^2.19", "vlucas/phpdotenv": "^5.6"
}
```
`require-dev` likewise has no Passport. Provider auto-discovery **does** register `PassportServiceProvider` (`composer.json` `extra.laravel.providers`), so it boots on every install — but that is config merge + singleton registration, no external dependency.

Config keys (note: **not** in `teleframe.php` — `grep -c passport src/Laravel/config/teleframe.php` = **0**; the module has its own file merged under `teleframe.passport`):

```
src/Laravel/config/passport.php:27   'enabled'          => env('TELEFRAME_PASSPORT_ENABLED', false),
src/Laravel/config/passport.php:84   'user_lookup'      => env('TELEFRAME_PASSPORT_USER_LOOKUP', 'session'),
src/Laravel/config/passport.php:100  'require_verified' => env('TELEFRAME_PASSPORT_REQUIRE_VERIFIED', false),
src/Laravel/config/passport.php:183  'anonymous_login'  => env('TELEFRAME_PASSPORT_ANONYMOUS_LOGIN', false),
src/Laravel/config/passport.php:198  'unknown_user'     => env('TELEFRAME_PASSPORT_UNKNOWN_USER', 'refuse'),
```

**Inertness branch — exact.** `PassportWireLogin::login()`, the first statement in the method, before any Telegram call:

```php
src/Teleframe/Passport/PassportWireLogin.php:167-169
    // The opt-in gate comes FIRST and dispatches NOTHING: an unconfigured
    // host must make no Telegram call at all.
    if (! $this->config->enabled()) {
        throw new PassportLoginException('passport login not enabled (configure teleframe.passport)');
```

Identical guard in the webhook path at `src/Teleframe/Passport/PassportLoginService.php:170-172`. `PassportConfig::enabled()` is a plain `(bool) $this->config['enabled']` (`PassportConfig.php:62-64`). No unconditional Passport binding exists. **Opt-in claim: MET.**

## 4. Claim-based login — every path, and whether each needs a real code

`teleframe:login` (`src/Laravel/Console/LoginCommand.php:29`) drives `TeleframeAuthService`, which has **only** real-code paths: `sendPhoneCode()` (`:100`) → `attemptCodeSignIn()` (`:189`) → `signInWithCode()` (`:232`), which sends `phone_number` / `phone_code_hash` / `phone_code` (`:239-241`) to the server. There is no assertion, claim, or locally-constructed `user` field. **Every MTProto account-login path requires a genuine server-delivered code.** No defect here.

The Passport login paths, all audited:

| Path | Needs real Telegram proof? |
|---|---|
| `PassportLoginService::chain()` — webhook | **Yes.** Intake from `EncryptedCredentials::fromUpdate($update)`, then `PassportDecryptor::decryptCredentials()` (`:186`) against the service's RSA key. An operator cannot forge it. |
| ↳ one-time nonce (step e, `:239-244`) | **Yes.** `nonces->consume()` returns null on replay → loud refusal. |
| ↳ session binding (step g, `:281-286`) | **Yes, and unconditional.** `$sessionUserId !== $consumedUserId` → throw. The docblock at `:262-279` records that the previous version made this parameter nullable and the facade's own documented one-arg call skipped it — that was a real ATO and it is closed. |
| `PassportWireLogin::chain()` — wire | **Yes.** `auth.importAuthorization#a57a7dad` against Telegram; `$bytes` is Telegram's response, not operator input. |
| `PassportAnonymousLoginService` | **Yes.** Refuses unless the field came from Telegram's vetted `secure_data`; `unknown_user` has exactly one shipped value, `refuse` (`:343-352`), and any other value is reported rather than honoured. Requires a server-minted browser marker; a blank fingerprint is refused at the boundary (`:184-197`). |

So claim 5's security question — "does any path log in without genuine proof?" — answers **no**. The identity on the anonymous path is a Telegram-verified email/phone, which *is* the credential by design. That is the verbatim's ask, not a bypass.

## 5. Schema-listed vs. reachable

- `setPassportDataErrors` **is** in the Layer-229 Bot API schema (`methods-botapi.json:7387`) and `MethodRegistry` does load that file (`MethodRegistry.php:67`). But there is **no generated method DTO** (`ls src/Schema/Generated/Data/Methods/ | grep -i PassportDataError` → empty) and no wrapper. `BotClient::call()` is a **generic passthrough** with no allow-list (`BotClient.php:440` area, no `allow`/`deny` filter), so a host *could* hand-call it by string. **Schema-listed ≠ implemented**, but the passthrough is a real nuance worth recording.
- `front_side`/`files`/`SecureData` are in the schema and in `UserScopeSchema.php`, and the traversal genuinely walks them. What is missing is the *download* step only.
- Wire is Layer 227, catalog Layer 229 — the documented intentional gap; not in conflict here.

## 6. Commands run

| Command | Exit | Result |
|---|---|---|
| `php -l` × 5 (AuthService, LoginCommand, PassportLoginService, PassportWireLogin, PassportServiceProvider) | 0 ×5 | No syntax errors |
| `vendor/bin/phpunit tests/Passport/SecureValueTraversalTest.php` | 0 | **OK (22 tests, 81 assertions)**, 0.033s |
| `php artisan list` | **1** | `Could not open input file: artisan` — **no host app at package root**; this is a library, so `teleframe:login` existence is unverified by that route. I did **not** fake it. The command class exists at `src/Laravel/Console/LoginCommand.php:29`. |
| grep batch (§2) | 0/1 as tabulated | — |
| `python3` schema probe for `setPassportDataErrors` | 0 | found at `/methods/setPassportDataErrors` |

No timeouts (exit 124) occurred. No writes, no commits, no `.env` access.

## 7. Strongest defect candidate

**`setPassportDataErrors` is a one-way door on the MTProto/webhook path, and the generic `BotClient::call()` passthrough hides that it is missing.**

- **Verbatim claim it touches:** the negative-space half of *"it must be able to let laravel users login using it when one configures them"* — a Passport login that succeeds on a *rejectable* payload has no way to tell Telegram the data was bad. `docs/usage/passport.md` never mentions it.
- **Day-one impact:** a host that enables Passport and gets a payload with a malformed or expired field has no supported way to call `setPassportDataErrors`, so Telegram keeps showing the user a retryable Passport form forever. Recoverable only by the host hand-rolling `BotClient::call('setPassportDataErrors', …)` against an API whose `user_id` field type this package never generated — a shape mismatch waiting to happen, and `PassportDecryptor`'s whole design thesis (one uniform error) gives no guidance here.
- **Minimal fix:** add `setPassportDataErrors` to the curated Bot API method set so the pipeline emits a DTO, plus a thin `PassportSupport::reportDataErrors()` on `PassportLoginService` that is a no-op on the MTProto path. Roughly one curated-method entry and one delegating method.
- **Falsifiable test today:** assert that no registered, generated, callable method exists whose name is `setPassportDataErrors`. Concretely, `grep -r setPassportDataErrors src/Bot/Methods src/Schema/Generated src/Teleframe src/Laravel` returns 0 — which is what I measured, and which means a host that assumes the package supports the call gets a `RuntimeException` from the registry at runtime, not a compile-time or boot-time signal.

## 8. Ruled out

- **"`laravel/passport` is a hard dependency."** Ruled out: 0 hits in `src/` and `tests/`; absent from both `require` and `require-dev`. All grep hits are the package's own `PassportServiceProvider`.
- **"A container binding installs Passport unconditionally."** Ruled out: the gate is the first statement of `login()` in both services, `PassportConfig::enabled()` reads one bool, default `false`.
- **"Claim-based login bypasses a delivered code."** Ruled out: `TeleframeAuthService` has no assertion path at all; the Passport session check is non-nullable and unconditional (`:281-286`).

## 9. Unverifiable

- **`teleframe:login` registration at runtime** — no `artisan` binary at package root (no host app). Would need `orchestra/testbench`. Class presence confirmed by path only.
- **Any live Telegram run.** The audit is static + one unit file. Note `docs/verbatim-goals.md:1379` itself records that **no live run has ever existed in any mode** — every fixture is spec-derived. Nothing I ran can speak to that, and I did not claim otherwise.

**Bottom line:** the brief's negative-scope premise came from a later goals-file narrative, not the owner's words. Against the code, V1.5's opt-in gate is real and proven inert, `SecureData` decryption is implemented and tested (not absent), the document `getFile` download is the genuine gap alongside the missing `setPassportDataErrors`, and the claim-based login the brief framed as a suspect is the actual deliverable — implemented with a nonce replay guard and an unconditional session binding.
