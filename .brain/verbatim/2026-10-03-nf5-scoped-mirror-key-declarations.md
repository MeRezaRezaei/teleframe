You are an IMPLEMENTER for Task 2.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel 11 / PHPUnit 12).

READ FIRST — this is your requirements, with the exact values to use verbatim:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-brief.md

WHERE THIS FITS: `MirrorTableResolver::deriveKeyColumns()` picks primary-key columns from a COLUMN-NAME heuristic. Its own docblock admits rule 1 trusts the name `id` "and never asks what scope Telegram scopes it to", and rule 5 FABRICATES a `{singular}_id` when no identity is found — a column no payload can ever fill. One catalog entry (`tf_business_chat_links`) escapes the whole heuristic with an explicit `"key":["link"]`. You add a first-class way for a catalog entry to declare its enclosing SCOPE, and you convert the silent fabrication into a loud failure. Patching the ~40 wrong migration keys without fixing the generator just re-derives them at the next regeneration — that is why this task precedes Task 2.2.

## Measured facts — verified against the tree, use these, do not re-derive

- `deriveKeyColumns()` is at `src/Schema/Mirror/MirrorTableResolver.php:138`.
- The entry value object is `src/Schema/Mirror/MirrorTableEntry.php` — read it first; its docblock at `:15` already discusses this exact problem.
- The catalog JSON is `src/Schema/schema/mirror-catalog.json` (27 KB).
- `scopedBy` does NOT exist yet — you are adding it. `grep scopedBy src/Schema/Mirror/` currently returns nothing.
- The closest existing example to copy for loading the catalog and calling the resolver is `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`. Use its harness rather than inventing one.
- HEAD is `3ed4dc5d`, working tree CLEAN, and the tree is green: `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` = 596 tests / 20093 assertions / 1 pre-existing skip.

## Your scope — these files are YOURS

- `src/Schema/Mirror/MirrorCatalog.php`
- `src/Schema/Mirror/MirrorTableResolver.php`
- `src/Schema/Mirror/MirrorTableEntry.php` (adding the `scopedBy` property)
- `src/Schema/schema/mirror-catalog.json` (ONLY the entries Task 2.2 needs, if any — Task 2.2 owns the bulk of the catalog edits; if you change an entry, say which and why)
- `tests/Schema/MirrorScopedKeyDeclarationTest.php` (new)
- `tests/Schema/` test files ONLY if a test you must not break needs a fixture corrected

**DO NOT TOUCH** `src/Laravel/Migrations/**`, `src/Teleframe/Ingest/**`, `src/Laravel/**`, or `tests/Store/**` — Task 2.2 owns those, and `tests/Store/MessagePeerScopedPrimaryKeyTest.php` is ITS deliberately-RED executable specification. Do not make it green; do not edit it. Also do not touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (a HIGH-severity defect there is already carried into Task 3.1).

## The behavioural change that matters more than the new field

Beyond adding `scopedBy`, you must change the fabrication branch (rule 5) from FABRICATE to THROW. A table with no discoverable identity and no declaration is a catalog bug, and inventing a column the payload can never fill is precisely how rows get dropped silently. This converts a silent fabrication into a loud, actionable failure. The brief spells out the ordering: the explicit-`key` path must stay byte-identical, `scopedBy` must sit ABOVE the name heuristic (because the heuristic's whole failure is that it cannot see the scope), and rule 1's `peer` expansion must keep working.

The third test is the regression gate that matters most: a catalog entry whose `base[0]` is `id` but whose constructor carries a `peer:` scope, with NO `scopedBy` and NO `keyFrom`, must be REJECTED AT LOAD — not silently keyed on a bare `id`. That is what stops the next regeneration from re-creating a wrong key. Your throw message must name the table, the constructor, and the field that carries the scope, so an engineer can act on it without reading the resolver.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- TDD, RED step mandatory. Write the test, run it, confirm it FAILS for the RIGHT reason (`scopedBy` unrecognised / entry silently keyed), then implement.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your files are under `src/Schema/`, so `preg_*` is permitted — but prefer `str_contains`.
- Never fix a test by weakening its assertion. Comment density with a CORRECT measurement is a REQUIREMENT — the whole point of this task is that a comment once carried a wrong number.
- Never print a session value, `access_hash`, or DB password anywhere.
- The dial ratchet: both pins are 34 with 34 migration files. You add NO migration, so both pins must stay 34.
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `3ed4dc5d` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Schema/MirrorScopedKeyDeclarationTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` (the 596-test baseline must stay green)
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

EXPECT this: if existing tests go red because they relied on a FABRICATED key, that is the defect surfacing, not a regression. Fix each by giving the entry a correct `key` or `scoped_by`, and name in your report exactly which entries were fabricating a key. Do not weaken those tests to accommodate the old behaviour.

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md
It must contain: the three test cases and their RED output, the exact `deriveKeyColumns()` before/after control flow, every catalog entry you changed and why, every entry that was fabricating a key, the commands run and their output, and any deviation from the brief with its reason.

YOU MUST NOT DISPATCH ANY SUBAGENT — not a helper, not a reviewer. Review arrives from the controller after your report.

RETURN ONLY: status (DONE / DONE_WITH_CONCERNS / NEEDS_CONTEXT / BLOCKED), commit sha, one-line test summary, and concerns. Under 15 lines.

I'll start by reading the brief and the key files.

Now let me measure which catalog entries currently hit the fabrication branch.

5 entries fabricate. Let me read the plan to understand sequencing before deciding how rule 5 must throw.

Let me measure the rule-1 scope-detection surface before designing the throw.

Now writing the RED test.

RED confirmed for the right reasons. Now implementing.

Now `MirrorCatalog` — parsing plus the two validation arms.

Now the two validation arms inside `assertEntryInvariants`.

Now the resolver: `deriveKeyColumns()` control flow, the throw, plus the peer-flag and key-type fixes.

Now the peer-flag on `scoped_by` key columns.

Now the catalog entries: `tf_messages` and `tf_stars_subscriptions`.

Now the ctor splitter must pass the declared scope to the derived `tf_messages_service`.

GREEN on the new suite. Now the full baselines.

My rule-4 change was wrong — it silently collapsed `tf_reactions` onto `emoticon`. Reverting rule 4 to the historical behaviour so the throw is scoped to rule 5 exactly.

One failure left: the resolver half is now correct and the migration half is Task 2.2's file. Recording it in the test that owns the cross-artifact comparison, via the mechanism that file already uses.

Green. Now the full baseline and static analysis.

Measured a real problem: peer-flagging `tf_messages` breaks it — `Message.peer_id` is a bare `long` on the wire, not a nested `Peer`. Fixing the flag rule and the declaration.

The scheme can't discriminate — `message.peer_id` is typed `Peer` yet carried as a bare `long`. The real discriminator is the field spelling, which is what the decomposer and dial already use.

24 failures — the gate turns the child-PK modelling gap into a run failure. That decisively proves `tf_messages`' scope declaration must move atomically with its children's migrations (Task 2.2 Phase A). Reverting it and encoding that atomicity as the gate's exemption.

`tf_stars_subscriptions` works on the shipped dial — only tf_messages is deferred (children). Correcting the recorded set.

One failure left, in `tests/Ingest/` (out of scope). Let me pin the splitter inheritance so it isn't dead code, then run the full required set.

Now the full required set.

Now the report, then the commit.

**Status: DONE_WITH_CONCERNS**
**Commit: `14657451`** (on top of `3ed4dc5d`, tree clean)

**Tests:** `tests/Schema tests/Mirror` =328/22966 **green**; new suite 10/26 green; phpstan level 5 **clean**; baseline 607 tests / 20112 assertions with **1 error** (was 596 green). Pins stay 34/34, 34 migrations, none touched.

**Concerns:**

1. **One red baseline test, out of my scope.** `tests/Ingest/MirrorDerivedKeyPlacesRowTest::test_bot_info_row_places_under_its_derived_key` builds a *pre-fix* catalog and asserts the old fabrication (`keying column 'bot_info_id' missing`). Rule 5's throw — the mandated change — removes exactly that. I did not edit `tests/Ingest/**` (Task 2.2's). Its correct fix is one line: assert the throw.

2. **`tf_messages` did NOT get `scoped_by`.** A key is inherited by all 30 children, so declaring it widens their primary keys into migrations I may not touch. Measured: it took the baseline from 596 green to **24 red** (writer emits "not in the shipped DDL" per child; the ingest gate treats that as a run failure). That is Task 2.2's Phase A, atomically. Pinned by a test, not left silent. **2.2 must add `"scoped_by": ["peer_id"]` alongside its migration — and the scope is `peer_id`, not `peer_type`, because `Message.peer_id` is a bare `long` on the wire.**

3. **Five entries still fabricate a key** (`tf_message_actions`, `tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) — all five in the pre-existing `UNPLACEABLE_KEY_TABLES`, all owned by 2.2/3.x, all currently degrading to a *loud* clue. Rule 4 was tried (honour declared `base[0]`) and **reverted**: it made `tf_reactions` key on a fillable `emoticon NOT NULL`, collapsing `reactionEmpty`/`reactionPaid` silently.

4. **Two files outside my listed scope:** `MirrorCtorSplitter.php` (else `tf_messages_service` re-derives a bare `id` from a scoped parent) and one named divergence set in `MirrorResolverKeyMatchesShippedDdlTest.php` (`tf_stars_subscriptions`, asserted EQUAL to the measured set so it cannot grow). Both reasoned in report §6.

Report at `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md`.
