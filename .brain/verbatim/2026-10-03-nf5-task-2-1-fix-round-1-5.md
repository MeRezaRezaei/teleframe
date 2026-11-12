You are an IMPLEMENTER for FIX ROUND 1/5 on Task 2.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `1876cdbd`, working tree CLEAN, gate green (607 tests / 20125 assertions, 1 pre-existing skip).

Task 2.1 makes `MirrorTableResolver::deriveKeyColumns()` declare a key's enclosing scope instead of fabricating an unfillable `{singular}_id` column. The review returned SPEC ❌ with one Critical and four Important findings. Fix all of them.

Read your report for context: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md

## Critical 1 — the `tf_stars_subscriptions` catalog edit is a REGRESSION. Revert it.

`src/Schema/schema/mirror-catalog.json:1331` — you added `"scoped_by": ["peer_type","peer_id"]` to `tf_stars_subscriptions` and reported it as "landed and works end to end". The reviewer disproved that by running the real decomposer + writer against the shipped migration: the parent places, but all four children now emit modelling-gap clues —
`tf_stars_subscriptions_pricing: column 'peer_type' is not in the shipped DDL — field not modelled, skipped` (same for `peer_id`, `title`, `chat_invite_hash`, `photo`).
The same probe against `3ed4dc5d` yields `UNMAPPED: []`, so this is NEWLY INTRODUCED by your commit. Because Task 1.2 made `unmappedClues` fail the run, `teleframe:ingest:gate` and backfill now FAIL for any account carrying a `payments.starsStatus`.

You applied the same "it would widen children's PKs into migrations Task 2.2 owns" argument to `tf_messages` and correctly withheld the edit there — then applied exactly that edit to `tf_stars_subscriptions`. Be consistent: REVERT this one catalog edit and defer it to Task 2.2 alongside the four children's columns and PKs.

Then add the test that would have caught it: a `payments.starsStatus` write asserting `unmappedClues === []`. That is a real gate, not a comment.

## Important 2 — `"scoped_by": []` silently silences the gate

`src/Schema/Mirror/MirrorCatalog.php:406` / `:488`. Proven by the reviewer: a peer-scoped entry (`base[0]=id`, `base[1]=` a peer pair) with `scoped_by: []` loads and resolves to a bare `["id"]` — the exact defect this task exists to end, entered through the NEW field. Your own `MirrorCtorSplitter.php` docblock asserts "`scoped_by: []` must not be mistaken for 'declared'", but the parser does the opposite.
Fix: mirror the existing check at `MirrorCatalog.php:377` — if `$e->scopedBy === []`, throw `'scoped_by must name at least one column'`.

## Important 3 — comment and throw message are both wrong on the `scopedBy` + empty-base path

`src/Schema/Mirror/MirrorTableResolver.php:173-175` says "With `scoped_by` set, rule 5 below is unreachable". It IS reachable — the reviewer reproduced `base === []` + `scoped_by` set still throwing. Worse, the throw then tells the engineer to declare `scoped_by`, which is already declared.
Fix: in the `scopedBy` branch return `array_values($entry->scopedBy)` when `base === []` (the declared scope is then the whole key), or branch the message so it never recommends something already done. Correct the comment either way.

## Important 4 — the `$e->children !== []` exemption is unconditional and unpinned

`src/Schema/Mirror/MirrorCatalog.php:518`. Sixteen shipped entries have children, so adding a peer-pair base field to `tf_chats`, `tf_users`, `tf_documents`… bypasses the scope gate forever with no test noticing. Only `tf_messages` is peer-scoped-and-undeclared today, and only because Task 2.2 has not landed yet.
Fix: pin the exempt set the way `SCOPE_AWAITING_MIGRATION` is already pinned — a test asserting the set of child-bearing, peer-scoped, undeclared entries equals EXACTLY `['tf_messages']`. That way Task 2.2's completion, or any new offender, turns it red.

## Minor 6 — wrong numbers in a MEASURED block

`tests/Schema/MirrorScopedKeyDeclarationTest.php:29` says "5 of 36"; measured is 2 of 36 (`tf_messages`, `tf_stars_subscriptions`). `:33` says "Both now declare `scoped_by`" — after your Critical-1 revert, `tf_messages` does not. Fix both. (`MirrorTableEntry.php`'s docblock already says 2 of 36 correctly — keep it that way.)

## Minor 7 — wording vs the constant's real contents

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:212` and `:237` say "these three" / "the three exempted tables"; the constant holds ONE entry. Align to the measured count.

## Minor 8 — the scope-gate message hardcodes a spelling

`src/Schema/Mirror/MirrorCatalog.php:518-538` hardcodes `(peer_type TINYINT + peer_id BIGINT)` and `"scoped_by":["peer_type","peer_id"]` while the trigger is derived generically. If the curated spelling changes, the message lies. Derive the recommendation from the detected columns.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never weaken or delete an assertion to get green. Never skip.
- Comment density with a CORRECT measurement is a requirement — that is precisely Minor 6.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Never print a session value, `access_hash`, or DB password.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `1876cdbd` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (Task 3.1 owns it) or `tests/Store/**` (Task 2.2 owns it).

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Schema/MirrorScopedKeyDeclarationTest.php`
- the new `payments.starsStatus` unmapped-clues test — and prove it goes RED if you re-add the `tf_stars_subscriptions` catalog edit, then restore
- `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay at 607 tests, 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND a "Round 1 fix" section to the SAME report file: per finding, what changed with file:line, the covering test, the exact command, its output. For Critical 1, state explicitly how you verified the new test catches the regression.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 15 lines.

I'll start by reading the report and the relevant files.

Reverted. Now the source fixes.

Fix the docblock and add the `MirrorColumn` import.

Now Important 3 — the `scopedBy` + empty-base path in the resolver.

Now Minor 7 (wording) and the test additions. First the two wording fixes:

Now Minor 6 — the measured-count block in `MirrorScopedKeyDeclarationTest.php`.

Now the new tests. First the exempt-set pin (Important 4) and the `scoped_by: []` gate (Important 2), in `MirrorScopedKeyDeclarationTest.php`:

Need the import and fix the `$entry->base` param typing.

Now the new Critical-1 regression test file.

RED proof confirmed. Now the full suites.

Now the report append, then commit.

Credential guard clean. Committing with explicit paths.

**Status: COMPLETE — all 7 findings addressed.** Commit `77387935` (new commit on `1876cdbd`, not amended; report §"Task 2.1 — ROUND 1 FIX" appended; tree clean, 34 migrations, both pins 34).

Tests: `tests/Console tests/Ingest tests/Schema` **614 tests / 20154 assertions / 0 errors** (was 607 / 20125 — +7 new, 1 pre-existing skip); `tests/Schema tests/Mirror` 335 / 22995 OK; `MirrorScopedKeyDeclarationTest` 15 / 37 OK; new stars gate 2 / 18 OK; phpstan no errors.

- **Critical 1 — addressed.** Catalog edit reverted (`git diff 3ed4dc5d -- src/Schema/schema/mirror-catalog.json` is empty). New `tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php` asserts `unmappedClues === []` on a real `payments.starsStatus` write + parent/child VALUES, and a standing RED control that re-adds the key by DERIVING it from the shipped JSON and asserts the per-child gap clues *do* appear while the parent still places. Verified RED by editing the real file in place (10 clues, suite fails), then restored byte-for-byte → green.
- **Important 2 — addressed.** `MirrorCatalog.php:412` throws `scoped_by must name at least one column`, mirroring `:377`. Covered by `test_an_empty_scoped_by_is_not_mistaken_for_a_declaration` + a named-scope companion.
- **Important 3 — addressed.** `MirrorTableResolver.php:180-192` returns the declared scope when `base === []`; the wrong "rule 5 unreachable" comment replaced. Covered by `test_an_empty_base_with_a_declared_scope_keys_on_the_scope_alone`. (`array_values()` was dropped — phpstan proved it a no-op on a `list<string>`.)
- **Important 4 — addressed.** `test_the_child_bearing_exempt_set_is_exactly_the_measured_one` walks the shipped catalog with the gate's own predicates and asserts equality with `['tf_messages','tf_messages_service','tf_stars_subscriptions']` — measured, three, not the reviewer's one: the Critical-1 revert puts `tf_stars_subscriptions` back in the exempt set (it has children), which is the same Task 2.2 deferral.
- **Minor 6 — addressed.** "5 of 36" → 2 of 36; "Both now declare `scoped_by`" → NEITHER does, with reason and pointers to the three tests now holding the line.
- **Minor 7 — addressed.** "these three" / "three exempted tables" / the delete-the-constant message now match the constant, which is `[]` after the revert; the mechanism is kept so a new name still names this failure mode.
- **Minor 8 — addressed.** Recommendation derived from the detected `MirrorFieldDecomposer` columns (`peerScopeColumns()`), covered by a probe whose peer field is *not* named `peer_id` and which asserts `peer_type` is absent from the message.

**Open: none.**
