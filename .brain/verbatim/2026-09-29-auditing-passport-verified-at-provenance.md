You are an L2 READ-ONLY auditor in the PHP package /home/me/Documents/projects/teleframe. Repo root: /home/me/Documents/projects/teleframe.

CHILD LEVEL: L2. You do EXACTLY the narrow slice below. You must NOT re-plan, must NOT widen scope, must NOT spawn further subagents, must NOT fix anything.

HARD RULES (absolute):
- READ-ONLY. Do NOT write/edit/create any file. Do NOT git add/commit/push/checkout/stash.
- Never print a real secret value, never read a .env value, never cat a session string / access_hash / encryption key / bot token. Refer to them by name only.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. `src/Laravel/**` may use regex.
- Never run the full suite or `composer verify`. Never start a server/docker/background process. Every command gets a real timeout: `timeout -k 5 <secs> <cmd>`. One focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.

CONTEXT ALREADY ESTABLISHED (do not re-report): commits 39d723b2, f8be6b9e, ae74ba3a, 75cf39d5, 9b249916, e524b950, 53f6cc59, 50807758, d461bf71, f5a1db08, and 2aecbc80 (five Passport fixes: SenderUserId for MTProto `message.from_id`; type gate fail-closed; agreement comparison normalisation; credential predicate requires constructor; absent `values` = NO CLAIM). Do not re-report those.

**THIS IS THE MOST IMPORTANT SLICE OF THE WHOLE AUDIT.** The question you own: *can a user assert their own verification status?*

YOUR SLICE — **the verified flag and its provenance**:
- src/Teleframe/Identity/TlUserBinding.php (esp. recordPassportProvenance ~line 114-125, passportFieldsVerified ~line 133+, and the whole $fillable / $casts block)
- src/Teleframe/Passport/PassportProvenanceRecorder.php
- src/Teleframe/Passport/BindingWriter.php, EloquentBindingWriter.php, MemoryBindingWriter.php
- src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php
- every reader/gater of `passport_verified_at` and `passport_fields` (grep the WHOLE repo: src/, tests/, config, docs/)

ANSWER THESE, each with file:line and the real call site (grep every caller; prove dead code by proving zero callers):
1. **Grep EVERY writer of `passport_verified_at` and `passport_fields`** — not just recordPassportProvenance. Consider: `$fillable` mass-assignment, `forceFill`, `update()`, `fill()`, `upsert()`, `Model::create`, a controller taking request input, an Eloquent `setAttribute`, the migration itself, a raw DB write, a `->update([...])` anywhere. Is `passport_verified_at` in `$fillable`? If yes, a mass-assign from a controller could stamp it. Prove it either way with the actual array contents and line numbers.
2. What is the ONLY call chain that reaches recordPassportProvenance, and does every step of it require a genuinely successful server-side verification? Trace from the MTProto claim / login service down. Can the chain be short-circuited — e.g. does a memory/fake BindingWriter get used in a production binding, or is there a path where a partially-decrypted payload (refusal, partial claims) still stamps verified_at?
3. `passport_verified_at` is a fact about a PERSON. Can it be a FUTURE time, or come from a client-supplied timestamp rather than server `now()`? Check every assignment.
4. Every place that GATES access on `passport_verified_at`: is the comparison correct — null handling (null == verified?), timezone (stored UTC vs local), string vs Carbon comparison, falsy-vs-null (`if ($binding->passport_verified_at)` vs `!== null`), a `?:` that treats a Carbon as truthy regardless. A host gating a PAID feature on this column needs it trustworthy. List every gate with file:line and the exact expression.
5. `passport_fields` is a comma-joined string in a 255-char column. Is the read side (`passportFieldsVerified`) correct for: NULL, empty string, whitespace, a single value, values with spaces, duplicate/garbage entries? Does any caller `explode`/`in_array` it unsafely? Can a stored value be injected through it?
6. Is `passport_fields` ever able to contain VALUES (personal data) rather than type NAMES, by any path? The docblock promises NAMES ONLY.
7. Is the migration column nullable/defaulted such that an EXISTING binding row silently reads as "verified"? Check the default and the backfill.
8. DEAD: is `recordPassportProvenance`, `passportFieldsVerified`, `PassportProvenanceRecorder`, or any status constant/config key read by nobody?

OUTPUT (terse, no praise): `CRITICAL` (security hole or silent wrong identity decision: file:line, exact mechanism, what the user observes, minimal fix) / `HIGH` / `MEDIUM` / `DEAD` (with proof) / `FAKE-GREEN` / `NUGGETS`. Security first, ranked by blast radius x likelihood. If you find nothing critical, say so plainly — do not manufacture findings. Every finding names a file:line.

I'll start by reading the core files in my slice.

Key structure read. Now the call chains and every writer/gater.

Now the two login services that reach `recordProvenance`.

This is the critical section — the exact order of operations in `chain()`. Let me read lines 160-330 verbatim.

Both chains stamp at step (j) *before* `$onLogin`. Now — what does `fieldsVerified` actually return, and is a refusal/partial payload able to reach (j)?
