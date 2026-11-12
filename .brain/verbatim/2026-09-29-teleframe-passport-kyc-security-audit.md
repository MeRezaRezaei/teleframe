FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: Passport/KYC, `src/Teleframe/Passport/**` + the Passport provider and HTTP controllers.

**BE FAST AND SHALLOW.** At most 2 narrow subagents. A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — do not repeat that. Read the code yourself and report within your normal working budget.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`. Do not re-report what `git log --oneline -4` describes.

KNOWN: `SecureValueTraversal.php:33` says in its own words it "does NOT decrypt anything"; there is no `getFile` and no `setPassportDataErrors` (0 hits).

**ANSWER THESE FIVE, each with `file:line`:**
1. **The one that matters most:** grep EVERY writer of `passport_verified_at` and of the verified flag. Can a user assert their own verification status? List every writer and classify each as server-only, user-reachable, or unauthenticated.
2. Is `passport_verified_at` compared correctly everywhere it gates access — timezone, null handling, future timestamps?
3. Commit `2aecbc80` fixed a denial-enabling agreement comparison. Is it now correct AND total? What happens with an EMPTY agreement version list, or a user submitting an UNKNOWN version — is consent granted by default or refused?
4. Can a completed verification be REPLAYED for a different account? Is the claim bound to the account and the bot? Is the pending-login registry TTL'd, single-use, and invalidated on use?
5. Can the state machine be advanced twice? Any method, field, config key, or status constant nothing reads (`grep` for callers)?

**METHOD:** `graphify query "<question>"` once or twice, then read code directly. Do not do broad sweeps. If a suspicion clears at the call site, SAY SO.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. Session strings, `access_hash`, encryption keys, bot tokens are SECRETS — never print a real value, never read `.env`. Do NOT run the full suite or `composer verify`; never start a server, docker, or background process. At most ONE focused test, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number your answers 1-5, each with `file:line` and a CRITICAL/HIGH/OK severity. Then one line of NUGGETS. No praise, no narrative.

I'll start by locating the Passport surface.

## 1. Writers of `passport_verified_at` / the verified flag — **HIGH (latent), not exploitable in-package**

Complete writer set (no other hits repo-wide):

| Writer | Location | Class |
|---|---|---|
| `recordPassportProvenance()` (the only place the value reaches the column) | `src/Teleframe/Identity/TlUserBinding.php:112-125` (`forceFill`, `now()`, type allow-list) | **server-only** |
| `Bindings::recordPassportLogin()` (only production caller) | `src/Teleframe/Identity/Bindings.php:121-135` | server-only |
| `EloquentBindingWriter::recordProvenance()` → `Bindings` | `src/Teleframe/Passport/EloquentBindingWriter.php:54-56, 74-81` | server-only, swallows `Throwable` |
| authenticated chain, **after** nonce consume + session bind + `require_verified` | `src/Teleframe/Passport/PassportLoginService.php:301` | server-only |
| anonymous chain, after marker consume + fingerprint + nonce-digest | `src/Teleframe/Passport/PassportAnonymousLoginService.php:374` | server-only |
| `MemoryBindingWriter::recordProvenance()` | `src/Teleframe/Passport/MemoryBindingWriter.php:47-60` | test/fake only |
| column creation, nullable, no default | `src/Laravel/Migrations/2026_09_26_000100_…php:84` | schema |

**No user-reachable or unauthenticated writer exists in this package.** Every HTTP path reaches the column only through a fully completed chain, and the `auth`-guarded routes (`DashboardRoutes.php:111-113`) plus the capability-gated anonymous pair (`:158-180`, `PassportController.php:368, 440`) never pass user data to it. The controller forwards `from_id`/credentials verbatim and owns no field decision.

The one real defect: `passport_verified_at` and `passport_fields` are in `$fillable` (`TlUserBinding.php:51`). No package code mass-assigns a binding, so this is not a live hole — but any host doing `TlUserBinding::create($request->all())` (admin CRUD, generic importer) can self-assert verification. Both columns are provenance, never user input → they belong in `$guarded` or out of `$fillable` entirely. Suspected self-assertion **clears at the call site**; the fillable entry is the residue.

## 2. `passport_verified_at` gating — **OK (it gates nothing)**

Zero readers outside the model and the migration. `grep -rn "passport_verified_at|passport_fields|passportFieldsVerified" src` outside `TlUserBinding.php` and the migration returns **no hits** — including `src/Teleframe/Identity/Guards/*` (no `passport` reference at all). So there is no comparison, no timezone handling, no null branch, no future-timestamp check **because no access decision reads it**. The column is a write-only audit stamp by design (`TlUserBinding.php:96-98`).

Two gotchas for any host that later gates on it: the cast is `datetime` (`TlUserBinding.php:60`) while the column is a `timestamp` (migration:84) — session-timezone drift, not UTC, is the comparison hazard; and there is no skew guard, so a future-dated row from clock skew reads as "verified". Cheap fix, not a live bug.

## 3. Agreement comparison (`2aecbc80`) — **OK, correct and total**

The rule is `SecureValueTraversal::agreeing()` at `src/Teleframe/Passport/SecureValueTraversal.php:526-539` with `comparable()` at `:547-562`.

- **Empty list** → `$values[0] ?? null` → `return null` at `:529-531`. No claim, so the field-mode login takes the loud `require_verified` refusal (`PassportLoginService.php:387-397`). **Consent is refused, never granted.**
- **Unknown version/constructor** → not an agreement question: the type gate fails **closed** since the commit (positively one of the two §7 types, leaf one of the two §6 leaves). An unnamed node yields no claim, and `:341-346` (`visitPlainData`) returns before reading anything.
- **Disagreement** → `null` (`:533-535`), claim dropped, login refused. Total: every list is checked, no early return before the loop.
- Normalization is domain-only (`strtolower` + one trailing dot stripped), local part byte-exact, phone byte-exact — an appended leaf can neither choose (first value returned unchanged) nor deny via respelling. The residual it *can* cause is inert.
- The scope envelope version is request-side and constant (`PassportConfig.php:339` returns `['v' => 1, …]`); **nothing user-supplied carries a version**, so "unknown version submitted" is not expressible here. There is no agreement-**version** list anywhere in the module.

## 4. Replay / binding — **OK**

- Nonce: single-use. `CacheNonceRegistry.php:74-88` — `getAndDelete` on an `AtomicCacheStore` (one indivisible GET+DEL), otherwise `readThenDelete` which deletes unconditionally (`:99-105`); expiry is the store's and is never refreshed. TTL set at issue, `:69`.
- Pending-login registry: **TTL'd** (`:68-72`, one write carrying both bindings and the TTL), **single-use** (`consume()` at `:77-104` deletes before the answer is known; blank token refused at `:79`), **invalidated on use** even on the non-atomic path, and `isAtomic()` (`:56-59`) names the residual overlap window out loud. 128-bit `random_bytes` token; the store holds only SHA-256 digests of the session id and the nonce (`:70`) — no usable session or nonce in a store dump.
- **Session binding is unconditional.** `PassportLoginService.php:248` (`$sessionUserId !== $consumedUserId` → throw, no null escape hatch) and the anonymous analogues `PassportAnonymousLoginService.php:241` (fingerprint) and `:307` (nonce digest vs. the marker's digest). A blank fingerprint is refused at the boundary, `PassportAnonymousLoginService.php:195-199`.
- **Bot binding: suspicion clears.** The credential is `hash`-checked and RSA-OAEP-decrypted against the configured key pair (`PassportLoginService.php:186-192`), so a verification is cryptographically bound to the bot whose public key was sent in `requestPassport`; a blob minted for another bot's key cannot decrypt.
- **Account: not bound, and it does not need to be.** `accountId` is the config constant `primaryAccountId()` (`PassportLoginService.php:293`, `PassportAnonymousLoginService.php:368`), not request- or claim-derived, so there is no second account for a completed verification to be replayed *onto*. Note for multi-tenant hosts: the tenant is in neither the marker nor the nonce, so a flow must not be allowed to straddle a `primary_account_id` change — in practice the value is process-level config, so the window is nil.

## 5. Double-advance and dead surface — **LOW**

Double-advance is not expressible: the nonce is consumed once (`PassportLoginService.php:205`), the pending marker once (`PassportAnonymousLoginService.php:227`), both under a `Cache::lock` on the credential hash with a non-retry path on lock failure (`PassportController.php:281-306`), and an already-authenticated browser is refused on both ends (`PassportController.php:388, 465`; `PassportAnonymousLoginService.php:318-323`) so a live session can never be replaced by a claim.

Dead surface found by grepping callers — one real item:
- **`user_lookup_field` is decorative.** `PassportServiceProvider.php:211` reads it into `$field` and never passes it on; `FieldIdentityResolver` is constructed with `email_column`/`phone_column` only (`:212-213`), and its only lookups are `FieldIdentityResolver.php:132, 136`. A host setting `user_lookup_field=phone` gets `email_column`-based matching and no warning. The accessor survives only as console display (`PassportCommand.php:95`).
- Everything else checks out as live: every other `teleframe.passport.*` key has a reader, `bot_id` is read at `PassportController.php:180, 192, 407, 411`, `success_redirect` at `:321, 513`, and an unknown `user_lookup` value throws rather than defaulting (`PassportServiceProvider.php:234-236`).

NUGGETS: no user-reachable writer of the verification stamp (the one defect is `$fillable` at `TlUserBinding.php:51`); the stamp is read by nothing, so it gates nothing; the agreement rule refuses on empty and on unknown rather than defaulting to consent, and the bot binding is genuinely cryptographic; single-use markers and nonces hold; `user_lookup_field` is a dead config key that silently does nothing.
