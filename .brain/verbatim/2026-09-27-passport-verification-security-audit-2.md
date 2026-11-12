You are an L2 audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. You MAY spawn your own L3 subagents for independent sub-pieces, in parallel, one message. Depth ceiling is 5.

SURFACE YOU OWN: WHO CAN ASSERT VERIFICATION STATUS, and how `passport_verified_at` is written and read. Files:
- src/Teleframe/Identity/TlUserBinding.php
- src/Teleframe/Identity/Bindings.php
- src/Teleframe/Passport/PassportVerifiedClaims.php
- src/Teleframe/Passport/PassportProvenanceRecorder.php
- src/Teleframe/Passport/PassportSupport.php
- src/Teleframe/Passport/PendingLoginBinding.php, PendingLoginRegistry.php, PendingLoginTicket.php
- src/Teleframe/Passport/PassportProfile.php, PassportProfileFetcher.php
- src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php and any OTHER migration defining `passport_fields` / `passport_verified_at` (grep src/Laravel/Migrations/ for them — they may predate this file)
- every reader of `passport_verified_at` / `passport_fields` / a `requireVerified` / `require_verified` style guard, including src/Teleframe/Handler/**, src/Teleframe/Stage/**, src/Laravel/Http/**, the schema/catalog files that list it
- tests: tests/Passport/PassportProvenanceTest.php, tests/Passport/PassportRequireVerifiedTest.php, tests/Passport/PassportIdentityIntakeTest.php, tests/Passport/PassportSessionBindingTest.php, tests/Passport/PendingLoginRegistryTest.php, tests/Passport/PassportProfileFetcherTest.php

THIS IS AN IDENTITY-VERIFICATION SUBSYSTEM. `passport_verified_at` is a FACT ABOUT A REAL PERSON. Weight security findings above everything else. This is your single most important question: **can a user assert their own verification status?**

ALREADY FIXED — DO NOT RE-REPORT (commit 2aecbc80): the MTProto claim channel was unreachable; the type gate failed OPEN; the agreement comparison was denial-enabling; the credential predicate was wrong in both directions. Do not report those five.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do NOT git add/commit/push/checkout/stash.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — never propose regex there. src/Laravel/** may use regex.
- Session strings, access_hash, encryption keys and credentials are SECRETS: never print a real value, never read a value out of a .env file, never propose committing one. Refer to them by name only.
- Do NOT run the full suite or `composer verify`. Do not start a server, docker, or any background process. One focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout, sized to its real expected duration. Exit 124 is a named failure to report, never a silent retry.
- Prefer `graphify query "<question>"` for a scoped subgraph when graphify-out/ exists, then confirm with grep/read.

METHOD: the decisive technique is to ENUMERATE EVERY WRITER of the verified flag and the verified_at column and read each one. Start with a grep for every write of `passport_verified_at`, `verified_at`, `->verified`, `markVerified`, `setVerified`, `require_verified` across the whole repo including tests, and for every mass-assignment path (Eloquent `$fillable`, `$guarded`, `fill(`, `update([`, `->forceFill`, `create([`, a controller binding a request array straight onto the model). A verified flag reachable by mass assignment from an HTTP request is a CRITICAL.

WHAT TO HUNT (this is your surface):
1. EVERY WRITER of the verified flag. For each, classify: is it server-side-only after a real MTProto `inputSecureValue` round trip, or can it be reached from a user-supplied payload, a request parameter, an event, a queue message, a CLI flag, or mass assignment? Prove with the call chain.
2. `passport_verified_at` VALUES. Can it be a FUTURE timestamp? Can it be set from a client-supplied value, or from a Telegram-supplied `date` field that the user controls? What timezone is it stored and read in, and is every comparison timezone-correct and null-safe? Is `now()` called in the right timezone? Is a null verified_at distinguished from a zero/epoch value at every gate?
3. GATING CORRECTNESS. Every place that reads the verified flag to make an access decision: is the comparison `!== null` vs `=== null` vs truthiness correct? A gate that treats 0 or '' as verified, or that uses `if ($binding->passport_verified_at)` (which is falsy for a zero value), is a CRITICAL. Is the guard applied on EVERY path that needs it (route middleware, handler gate, stage gate, service method) or only one? Is a gate registered but never actually attached to a route/middleware — i.e. a gate that cannot fire?
4. RE-GRANT / DOWNGRADE. Once a user is verified, can an incoming credential-bearing update (or a refusal, or a user deletion) CLEAR the verified flag or the stored passport fields? Is there a path where a legitimate user's verification is silently wiped by an unrelated update, or conversely a path where a revoked verification is never cleared?
5. PROVENANCE. PassportProvenanceRecorder: what does it record, and is the record consulted anywhere to decide trust? If it is write-only (a log nobody reads), say so and check whether it is a security control in disguise.
6. PENDING LOGIN / TICKET. PendingLoginRegistry + PendingLoginTicket: is a ticket single-use (a state machine advanceable twice)? Can a ticket be bound to a different user id than the one it was issued to? What is the TTL and is expiry enforced? Is expiry compared correctly (seconds vs milliseconds, UTC vs local)?
7. IDENTITY RESOLUTION. SessionIdentityResolver / IdentityResolver / FieldIdentityResolver: which one decides whose passport a payload belongs to, and can the payload itself influence that decision?
8. DEAD: a method, field, migration column, config key, or status constant in your files that nothing reads. `grep` for callers and prove unreferenced. A migration column nothing reads is DEAD.
9. Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods.
10. FAKE-GREEN: a test that sets the verified flag directly on the model (bypassing the real intake path) and therefore proves the GATE works but not that the flag is only set by a real verification. Say exactly which test proves what and which proves nothing.

PROVE every finding by locating the actual call sites, or prove the code unreferenced. A finding without a call site is not a finding.

REPORT BACK (terse, no praise, no filler). For each finding give: severity (CRITICAL = security hole or silent wrong identity decision; HIGH = before an internet-facing deploy; MEDIUM; DEAD; FAKE-GREEN), `file:line`, the exact mechanism in one or two sentences, what the operator/user observes, and the minimal fix. Then a NUGGETS section of three one-liners. If you find nothing critical, say so plainly — do not manufacture findings.
