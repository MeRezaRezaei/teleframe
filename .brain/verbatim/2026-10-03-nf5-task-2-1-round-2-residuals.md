You are an IMPLEMENTER for FIX ROUND 2/5 on Task 2.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `77387935`, working tree CLEAN, gate green (614 tests / 20154 assertions / 0 errors).

The re-review closed 6 of 7 findings with no Critical or Important. Three residuals remain, and all three are the SAME theme: a comment or a test docblock asserting something untrue about the code. In this codebase that is a correctness defect, not a style nit — a comment carrying a wrong number is the exact failure class that let this project's integrity gate print "Integrity OK" while rows were vanishing. Fix all three.

Read your report for context: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md

## Residual 1 — Minor 7, PARTIAL: a comment asserts Task 2.1 declared a scope it did NOT

In `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, the call-site comment (around the region you edited last round) still asserts **"Task 2.1 declared the scope"**. That is FALSE. The declaration was reverted in round 1 as a proven regression, and nothing is currently exempted. Fix the claim so it says what is actually true: the scope is NOT declared, the entry is exempt because its children's columns and PKs are Task 2.2's to land atomically, and this entry is named so the divergence is visible rather than silent.

Also in that file: `:212` now reads "the exempted table" (singular) while the set is EMPTY (zero entries). Align the wording to zero, or phrase it so it stays correct whether the set is empty or not — the constant is designed to be repopulated by Task 2.2, so prefer wording that does not go stale.

## Residual 2 — the stars test contradicts its OWN blast-radius measurement

`tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php`:
- `STAR_CHILD_TABLES` is documented as "The four child tables" but holds FIVE entries.
- `tf_stars_subscriptions_pricing` is not a child at all — it is a base field (`['pricing','FK→StarsSubscriptionPricing']`). The real `children` list is FOUR: `chat_invite_hash`, `title`, `photo`, `invoice_slug`.
- So the measured blast radius is FIVE TABLES, and the docblock/report claim "four children × two columns" is wrong.
- Consequently the RED control's per-child loop checks `pricing, chat_invite_hash, title, photo` and OMITS `invoice_slug`, which does emit both clues.

The primary gate (`unmappedClues === []`) still covers `invoice_slug`, so this is an under-assertion in the control rather than a protection hole — but a control that under-asserts while its own docblock overstates is worse than no control. Fix: derive the five tables from the catalog rather than transcribing them, correct the counts in the docblock, and include `invoice_slug` in the control's loop so the control asserts the FULL measured blast radius.

Prefer deriving over hand-copying: if the catalog's children/base-field list can be read at test time, do that, so the test cannot rot when the catalog changes.

## Residual 3 — the count BASIS is ambiguous across the same file

The class docblock says "2 of 36" (JSON basis: 36 entries, 2 peer-scoped) while the new pin in the same file measures THREE entries on a LOADED basis (37 loaded entries, because `tf_messages_service` is derived at load). A reader cannot tell which basis either number uses. State the basis explicitly next to each number.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never weaken or delete an assertion to get green. Never skip.
- A measurement stated in a comment must be one you actually measured in this task — not one you were told. If you cannot verify a number, re-measure it or remove it.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Never print a session value, `access_hash`, or DB password.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `77387935` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (Task 3.1) or `tests/Store/**` (Task 2.2).

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php tests/Schema/MirrorScopedKeyDeclarationTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 614 tests, 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND a "Round 2 fix" section to the SAME report: per residual, what changed with file:line, how you re-measured each number, the covering test, the command, its output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-residual addressed/open. Under 12 lines.

I'll start by reading the report and the three files.

Now the stars test and the declaration test:

Now let me measure the actual catalog state.

Measured: 5 child tables (10 clues), `pricing` comes from a **base** field, not `children[]`. Now the edits — Residual 1:

Now Residual 2 — the stars test. Replacing the transcribed constant with a derived set:

Now the control's loop — it must cover the full measured set including `invoice_slug`:

Now Residual 3 — the ambiguous count basis:

Leaving that pre-existing claim alone. Now running the required suites:

Now appending the report section:

**Status: DONE** — commit `b768b050` (new commit on `77387935`, no amend; 3 test files, no `src/**`, no migration, both dial pins 34 / 34 files).

Tests: `tests/Schema/StarSubscription…` + `MirrorResolverKeyMatchesShippedDdl` + `MirrorScopedKeyDeclaration` = **25 tests / 83 assertions OK**; `tests/Schema tests/Mirror` = 335 / 22999 OK; `tests/Console tests/Ingest tests/Schema` = **614 tests, 20158 assertions, 0 errors** (1 pre-existing skip); phpstan `[OK] No errors`.

Residuals — all three **addressed**, none open:
1. **ADDRESSED** — `MirrorResolverKeyMatchesShippedDdlTest.php:220-227`: the "Task 2.1 declared the scope" claim was false; now states the set is EMPTY, the children's columns/PKs are Task 2.2's to land atomically with the parent, and the entry is named so the divergence stays visible. Singular "the exempted table" removed; wording holds empty or repopulated.
2. **ADDRESSED** — `StarSubscriptionKeyingLeavesNoModellingGapTest.php`: re-measured **5** tables (4 `children[]` + base field `pricing`, `FK→` shape, decomposed by `resolveTable()` on shape) and **10** clues, two per table. Transcribed `STAR_CHILD_TABLES` replaced by derived `blastRadiusTables()` (:96-133); control's loop now covers `invoice_slug` (:245-295) plus a new `2 × count(blast) === count(clues)` assertion (:289). Docblocks corrected to the measured five.
3. **ADDRESSED** — `MirrorScopedKeyDeclarationTest.php:54-72`: both counts re-measured and each now names its basis — **2 of 36** (JSON file) vs **3 of 37** (loaded; `tf_messages_service` derived at load); the pin's own docblock (:362-370) states its basis too.

Report: Round 2 section appended to `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md` (that path is gitignored, so it is not in the commit).
