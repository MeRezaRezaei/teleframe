You are an L2 audit subagent in the PHP package /home/me/Documents/projects/teleframe. You do EXACTLY the narrow thing asked. Do NOT re-plan, do NOT widen scope, do NOT spawn further agents, do NOT fix anything.

HARD CONSTRAINTS (absolute):
- **READ-ONLY.** Do NOT write, edit, create or delete any file. Do NOT run `git add`/`commit`/`push`/`checkout`/`stash`/`reset`. Other agents are editing this tree concurrently.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` is banned, phpstan-enforced). NEVER propose a regex there.
- Session strings, `access_hash`, encryption keys, decrypted KYC values and credentials are SECRETS. Never print a real value, never read a `.env` value, never propose committing one. Refer to them by variable name only.
- Every command MUST carry a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure to report, not a retry.
- Do NOT run the full test suite, do NOT run `composer verify`. At most ONE focused test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never start a server, docker, or any background process.
- Never ask a question whose answer is discoverable in this repo — read and decide.

YOUR SLICE — **who is allowed to assert a user's identity-verification status.** This is the highest-weight question in the audit: `passport_verified_at` is a fact about a real person, and a user who can assert their own is a full identity-verification bypass.

Read these IN FULL:
- /home/me/Documents/projects/teleframe/src/Teleframe/Identity/TlUserBinding.php  (note `recordPassportProvenance()` at line 112 — you already know it stamps `passport_verified_at => now()` at line 123)
- /home/me/Documents/projects/teleframe/src/Teleframe/Identity/Bindings.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/EloquentBindingWriter.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/MemoryBindingWriter.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/BindingWriter.php  (the contract)
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/PassportProvenanceRecorder.php
- /home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php

Then PROVE, by grep across `src/`, `tests/`, `bin/`, `config/`, and any `.blade.php`:
(a) EVERY writer of the verified flag. Run `grep -rn "passport_verified_at\|recordPassportProvenance\|passportFieldsVerified\|passport_fields" src/ tests/ bin/`. For each hit decide: is it reachable from a path where the value came from the USER (an HTTP request field, a request payload, a claim the client asserted) rather than from a completed server-side MTProto verification?
(b) **MASS ASSIGNMENT.** `passport_verified_at` and `passport_fields` are in `TlUserBinding::$fillable` (lines 50-51). Search the whole repo for any `create(`, `update(`, `fill(`, `forceFill(`, `firstOrCreate(`, `updateOrCreate(` or `->attributes` write on `TlUserBinding` or on a query builder for the `tl_user_bindings` table, and for any Eloquent `$guarded = []` or a host-reachable route/controller/model that mass-assigns a binding from request input. If ANY path lets a request body, a webhook, or an ingest-derived (i.e. Telegram-asserted, not Telegram-verified) value set `passport_verified_at`, that is CRITICAL. State the exact call chain.
(c) **CAN THE USER ASSERT THEIR OWN STATUS?** Trace `require_verified` (grep for it) from the public API / facade / controller all the way to the DB read. Is the gate reading `passport_verified_at` or `passportFieldsVerified()`? Can a user influence either before their own verification completes? Is the gate checked BEFORE the identity is confirmed, or after?
(d) **FUTURE / NON-MONOTONIC TIME.** `passport_verified_at` is stamped with `now()`. Verify no path can set it to a caller-supplied timestamp or a future time, and that no comparison gates on it incorrectly (timezone, null handling, `<` vs `>`, `isPast()` on a null, comparing a Carbon to a string). Grep every READ of the column and check each comparison. Name the line for each.
(e) **STALENESS / RE-VERIFICATION.** Is there any expiry, TTL or freshness check on `passport_verified_at`? If a user's Telegram Passport credential is later REVOKED or changed upstream, does the package ever notice, or is the stamp permanent? Is that a design decision recorded anywhere, or an omission?
(f) **TENANT SCOPING.** `TlUserBinding::bindingFor()` defaults to a primary account and `resolveAccountId()` falls back to `min(account_id)`. Can a verification recorded under tenant A be read as a verification for the same `tl_user_id` under tenant B? Trace it.
(g) **EMPTY-LIST SEMANTICS.** `recordPassportProvenance([])` still sets `passport_verified_at = now()` while writing `passport_fields = null`. So "verified, but with zero verified field types" is a representable state. Is any consumer treating a non-null `passport_verified_at` as "this user is verified" without also checking the field list? Grep every consumer of the column and say which ones ignore `passport_fields`.
(h) **CROSS-ACCOUNT ESCALATION.** `EloquentBindingWriter` — does it scope its write to the account, or could a login for account A stamp a binding row that a later read attributes to account B?
(i) DEAD CODE in your slice: a method, a column, or a config key nothing reads. Prove with `grep -rn` across `src/`, `tests/`, `bin/` and give the call count.

METHOD: prefer `graphify query "<question>"` (repo has graphify-out/) for a scoped subgraph, then confirm with `grep -rn` and `read`. PROVE every finding by finding the actual call site, or prove the code unreferenced. Do not speculate about code you did not read.

RETURN (terse, no praise, no summary of what is fine):
- `CRITICAL` — security hole or a silent wrong identity decision. For each: `file:line`, the exact mechanism, what the user/operator observes, and the minimal fix.
- `HIGH` — needed before an internet-facing deploy.
- `MEDIUM`
- `DEAD`
- `FAKE-GREEN`
- `NUGGETS` — three one-liners.
Rank by blast radius x likelihood, security first. If you find nothing critical, say so plainly. Do not manufacture findings. Every finding needs a `file:line`.

I'll start by reading the files in my slice.
