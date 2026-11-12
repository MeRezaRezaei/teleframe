You are an L2 audit agent in the PHP package /home/me/Documents/projects/teleframe. READ-ONLY: do not write/edit any file, no git add/commit/checkout/stash. Another agent is editing the tree. NEVER print a real secret value, never cat .env. Every command gets `timeout -k 5 N`. Do NOT run the full test suite or composer verify. Do not start servers.

YOU ARE LEVEL L2. Do exactly the narrow thing asked. Do not re-plan, do not widen scope, do not spawn further subagents.

SUB-SURFACE: the VERIFIED FACT — `passport_verified_at` and everything that writes or gates on it. Read in full:
- src/Teleframe/Passport/PassportValueValidator.php
- src/Teleframe/Passport/PassportVerifiedClaims.php
- src/Teleframe/Passport/PassportProvenanceRecorder.php
- src/Teleframe/Identity/TlUserBinding.php
- src/Teleframe/Identity/Bindings.php
- src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php
- and grep the WHOLE tree (src/ AND tests/ AND bin/ AND docs/) for the migration columns: passport_fields, passport_verified_at, passport_provenance, passport_agreement, verified_at.

TESTS to read: tests/Passport/PassportRequireVerifiedTest.php, tests/Passport/PassportProvenanceTest.php, tests/Passport/PassportValueValidatorTest.php, tests/Passport/PassportIdentityIntakeTest.php

QUESTIONS TO ANSWER (security weighted highest):
1. EVERY WRITER of `passport_verified_at`: grep exhaustively (assign, `->update(`, fillable, `$guarded`, mass assignment, raw DB statements, `forceFill`, `setAttribute`, casts, model `creating`/`saving` events). List each with file:line. Can it be set by anything OTHER than a successful server-side verification call? Is the column mass-assignable (fillable) so a host app or a request payload could set it? Is there any path where a user-supplied value reaches it?
2. FUTURE TIME: what timestamp is written — server `now()` or something derived from Telegram/user data? Can it be a future or zero/epoch time? Grep for the exact expression.
3. COMPARISON: everywhere `passport_verified_at` gates access (requireVerified / isVerified / scope / middleware / query where), check: null handling (null == verified?), comparison operator (<= vs <), and TIMEZONE. Is the stored value a Carbon in app TZ while the comparison uses a string or UTC? Would a host app in a non-UTC timezone get a wrong answer? Show file:line for each comparison site.
4. Is `passport_fields` (the stored encrypted blob) ever written before verification, or mutable after? Is it ever read/parsed without going through the decryptor + validator path (grep for direct field access bypassing PassportValueValidator)?
5. The validator: is it a TOTAL function — does it reject unknown/unexpected secure-value types, missing fields, empty arrays, and wrong types, or does it only spot-check? Can a partially-populated secure value pass as verified? Show the branch structure.
6. Provenance: what is recorded, and can it be forged or overwritten by a later import? Is it scoped per-account or global?
7. DEAD: any column, cast, config key, or method in this area with zero readers (grep to prove). Any TODO/stub/catch(\Throwable)/empty return.

Note: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned) — never propose regex there. `src/Laravel/**` may use regex.

Return a TERSE structured report: `CRITICAL` (file:line, what happens, what the user observes, minimal concrete fix), `FRICTION`, `DEAD` (with proof of zero callers), `FAKE-GREEN`. Every finding proven by an actual call site or zero-caller grep. No praise, no file-tree summary. If nothing critical, say so plainly.

I'll start by reading the required files and grepping exhaustively.

## Report — `passport_verified_at` write/gate surface

### 1. WRITERS (exhaustive)

| # | file:line | how |
|---|---|---|
| W1 | `src/Teleframe/Identity/TlUserBinding.php:121-124` | the **only** real DB write: `forceFill(['passport_fields'=>…, 'passport_verified_at'=>now()])->save()` |
| W2 | `src/Teleframe/Identity/Bindings.php:135` | calls W1 (`recordPassportLogin`) |
| W3 | `src/Teleframe/Passport/EloquentBindingWriter.php:54-56,74-81` | default closure → W2, wrapped in `catch (\Throwable){}` |
| W4 | `src/Teleframe/Passport/MemoryBindingWriter.php:47-59` | in-memory only, no DB |
| W5 | `src/Teleframe/Passport/PassportLoginService.php:301` → `414-421` | call site, `instanceof PassportProvenanceRecorder` |
| W6 | `src/Teleframe/Passport/PassportAnonymousLoginService.php:374` → `480-486` | call site, same shape |

No raw SQL, no `setAttribute`, no `creating`/`saving` hook, no `update()`, no `fill()` anywhere in-package on this column (only `forceFill`, used at `TlUserBinding.php:89,121,216`).

### CRITICAL

**C1 — both columns are mass-assignable: a host `fill()/update()/create($request->all())` can set `passport_verified_at` to any value, including a future or epoch time.**
`src/Teleframe/Identity/TlUserBinding.php:44-52` — `passport_fields` and `passport_verified_at` are in `$fillable`; there is **no `$guarded`** anywhere in the class, so `fillable` *is* the only allow-list and it admits the security columns. The class docblock (`:100-107`) claims "this is the one place the string reaches a column … an accidental value cannot survive" — that guarantee holds only for `recordPassportProvenance()`, not for the model.
User observes: a `passport_verified_at` that is not `now()`, or types the validator/allow-list would have dropped, and a null-handling audit that reports a forged answer as Telegram-verified.
Minimal fix: delete `passport_fields` and `passport_verified_at` from `$fillable` (lines 50-51). Proven: all three in-model writes (`:89, :121, :216`) already use `forceFill`, so nothing in-package breaks; `ensureBinding` (`create()`, `:206-212`) passes a literal array that never names them.

**C2 — the column is stamped on logins that verified nothing.**
`src/Teleframe/Passport/PassportLoginService.php:301` (and `PassportAnonymousLoginService.php:374`) runs `recordProvenance(..., $this->fieldsVerified($payload))` **unconditionally**, after the `require_verified` check at `:223`, which is a no-op unless the host sets `teleframe.passport.require_verified=true` (default `false` — `src/Laravel/config/passport.php:93`) AND the seam is a `FieldIdentityResolver` (`:374-376`). Combined with `PassportValueValidator::validate()` iterating only over *present* `secure_data` keys (`PassportValueValidator.php:54`), a payload with an empty/absent `secure_data` validates vacuously and a default-config **session-mode** login — which by design never looks at a claim — still writes `passport_verified_at = now()` with `passport_fields = null`.
User observes: `passport_verified_at IS NOT NULL` answers "ran a passport login", not "Telegram verified something"; the migration comment (`2026_09_26_000100_…php:39`) and `TlUserBinding.php:97` both sell it as the "never logged in via Telegram" discriminator, so a host audit over-reports verified users by exactly the default flow.
Minimal fix: guard the two call sites — `if ($types = $this->fieldsVerified($payload)) !== []` before `recordProvenance` (or keep stamping but leave `passport_verified_at` null when the list is empty, i.e. split the "completed" fact from the "verified" fact).

### 2. FUTURE TIME
In-package the only expression is `now()` at `src/Teleframe/Identity/TlUserBinding.php:123` — server clock, never Telegram- or user-derived. No future/epoch is reachable from the login chain. A future or `1970-01-01` value is reachable **only** through C1 (mass assignment).

### 3. COMPARISON / GATE SITES
**There are none.** Proof: `grep -rn "passport_verified_at" src/ tests/ bin/ docs/` returns hits only in `TlUserBinding.php` (docblock, `fillable:51`, `casts:60`, the write at `:123`), the migration, two schema-golden test comments, and two verbatim transcripts. No `isVerified()`, no `scope`, no middleware, no `where`, no `<=`/`<` comparison, no string-vs-Carbon comparison anywhere. So there is no null/operator/timezone bug *today* — and equally no reader that would notice a forged or skewed value.

### 4. `passport_fields`
It is **not** an encrypted blob — it is the comma-joined type-name allow-list (`TlUserBinding.php:112-127`). Written only at `:122`, always after the login chain reached step (j), never before verification, and overwritten (not appended) on each later login by design (`Bindings.php:109-111`). Its only reader is `passportFieldsVerified()` (`:135`), which does no decryptor/validator work because there is nothing to decrypt — no bypass path exists.

### 5. VALIDATOR TOTALITY (`PassportValueValidator::validate`, `:52-80`)
Not total. Branch structure: `foreach (verifiedSecureDataTypes() as $type)` →
(a) `! in_array($type, SECURE_DATA_TYPES)` → throw (`:56-65`);
(b) `! in_array($type, $allowedTypes)` → throw (`:67-71`);
(c) `REQUIRED_FIELDS[$type] ?? null` and `plainValue($type) === null` → throw (`:73-78`).
Gaps: **zero present types ⇒ the loop body never executes ⇒ `validate()` returns clean** (`:54`); `REQUIRED_FIELDS` (`:38-40`) covers **only** `personal_details` ⇒ the other ten §5 types (`passport`, `driver_license`, `address`, …) pass with any value including `[]`/a scalar/garbage; `plainValue` (`:146-166`) silently returns null for a nested/absent `PLAIN_KEYS` entry, so a present-but-unreadable `personal_details` is caught only because it is the one required-field type. So yes — **a partially-populated secure value passes as verified**, and an empty one passes as *not present at all*, which is what makes C2 possible. No test covers the empty-`secure_data` case (`tests/Passport/PassportValueValidatorTest.php:41-146` covers empty nonce, bad type, disallowed type, empty allow-list, missing `first_name` — never "nothing in `secure_data`").

### 6. PROVENANCE
Recorded: the three type names, filtered to `['personal_details','email','phone']` at the write path (`TlUserBinding.php:115-119`, mirrored in `MemoryBindingWriter.php:50`), plus `now()`. Values never reach it. **Per-account**, not global: keyed on the binding's own `(tl_user_id, account_id)` — `MemoryBindingWriter.php:58` (`$tgId.':'.($accountId ?? 'null')`), DB side via `Bindings.php:129` → `TlUserBinding::bindingFor()`. Two tenants never share a record (`PassportProvenanceTest.php:315-326`).
Forge/overwrite: overwrite by a later login is intentional and documented (`Bindings.php:109-111`) — it is a *last login* record, not an audit trail, so a host wanting "was ever verified" loses history on the next login. Forgery: not from request data in-package, but trivially via C1. One extra: `Bindings.php:131-133` **creates** a binding row if none exists, so provenance can land on a row that was never bound to a user — a stamp that `bind()` never touched.

### FAKE-GREEN

**F1 — the entire real write path has never been executed by a test.** `grep -rn "recordPassportLogin\|recordPassportProvenance" tests/` returns **zero** call sites: `tests/Passport/PassportProvenanceTest.php:225-229, 285-289` inject a fake `provenance:` closure, and `:342-344` ("the default closure must be wired") asserts only `assertInstanceOf(PassportProvenanceRecorder::class, …)` — an interface check, not a write. So `Bindings::recordPassportLogin` → `TlUserBinding::recordPassportProvenance` → the two columns, and the `timestamp` column itself, are unexercised: the C1 fillable hole, the C2 vacuous-stamp, and any MySQL/PG type behaviour are all invisible to a green suite.

### FRICTION

- `EloquentBindingWriter.php:76-80`: `catch (\Throwable)` is **completely silent and unlogged**. A permanently failing provenance (migration never run, column dropped) leaves `passport_verified_at` NULL while the login succeeded — indistinguishable from "never authenticated via Telegram", which is the exact audit question the column exists to answer, and there is no signal to debug from.
- `Bindings.php:131-133` auto-`ensureBinding()`: provenance can create an unbound row (no `user_type`/`user_id`), so `passport_verified_at` no longer implies a successful `bind()`.
- Timezone: `now()` (app-TZ Carbon, `TlUserBinding.php:123`) is written into a MySQL `TIMESTAMP` column (`2026_09_26_000100_…php:84`), which MySQL converts on write using the *session* time_zone while Laravel writes the wall-clock string — a non-UTC host stores the wrong instant, and the column is 1970-2038 on MySQL. `casts` at `:60` is `datetime`. Untested in both directions because of F1.
- Dashboard does not surface the stored provenance: `src/Laravel/Http/Controllers/Dashboard/PassportController.php:331,522` echo `LoginResult::fieldsVerified` (the live response), not the persisted row — an auditor reading the dashboard sees the current login, never the recorded one.

### DEAD (zero callers, proven)

- `TlUserBinding::passportFieldsVerified()` — `src/Teleframe/Identity/TlUserBinding.php:135`. `grep -rn "passportFieldsVerified" src/ tests/ bin/ docs/` → the definition only. The sole reader of `passport_fields` in the entire tree; the write at `:122` has no consumer, and the identity-intake / require-verified / value-validator / provenance tests never call it.
- The `passport_agreement` column named in the brief does not exist: `grep -rn "passport_agreement" src/ tests/ bin/ docs/` → 0 hits. Not a gap in the migration, just absent from the design.
- `passport_verified_at` as a *fact* is unread: no `isVerified()`, no scope, no middleware, no query predicate (see §3) — written, cast, documented, and never consulted by the package.
- No `TODO`/stub/empty-return found in this sub-surface; the only swallow is the deliberate `catch (\Throwable)` at `EloquentBindingWriter.php:78` (flagged above as FRICTION, not DEAD).
