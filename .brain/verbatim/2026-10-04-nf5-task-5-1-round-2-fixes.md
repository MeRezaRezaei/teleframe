You are an IMPLEMENTER for FIX ROUND 2/5 on Task 5.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `844c95d9`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 660 tests / 20634 assertions / 0 errors; phpstan level 5 clean.

Round 1 closed all seven findings. Two Minor residuals remain and BOTH are the failure class this plan exists to eliminate — a claim the code does not support. Small round.

## Minor 1 — a tautological assertion presented as a cross-check

`tests/Schema/RelationGraphIsCurrentTest.php:222-233`. `$declaredByNonMirror` is accumulated in a THIRD pass over the *same* `$reflection['foreignKeys']` that produced `$allConstraints` and `$mirrorConstraints`. So:

```php
self::assertSame($declaredByNonMirror, $allConstraints - $mirrorConstraints, ...);
```

is an identity by construction and **can never fail**. The comment claims it proves "neither number is a transcription of the other" — it proves nothing.

An assertion that cannot fail is worse than no assertion: it inflates the count and reads as protection. Delete it, or replace it with one that can actually fail.

If you replace it, the replacement must be load-bearing. The useful property here is that `$allConstraints` and `$mirrorConstraints` are counted from the SAME reflection but must not double-count a constraint that appears in more than one table's row — i.e. the `tf_channel_participants` case, which carries 2 constraints and is the one place `fk 54` and `constraints 55` legitimately differ. An assertion that pins that difference is real; one that restates the subtraction is not.

## Minor 2 — §8's method sentence is now literally false

`docs/schema/model-relation-gap.md:478` still reads "Appended rather than edited in place" — but the round-1 diff made two IN-PLACE edits to that file (the §5c heading at `:394` and item 2 at `:402-403`).

The PURPOSE survives: both edits were line-count-neutral, so `model-relation-gap.md:251-253`, `:461-465` and `docs/schema/model-build-order.md:339` all still resolve. But the sentence now contradicts the diff two lines below it, in a document whose whole argument is that it is careful about its own claims.

Fix it to say what is actually true: the dated correction blocks were APPENDED (preserving line numbers for inbound citations), while two later edits were made IN PLACE and were deliberately line-count-neutral for the same reason. State both.

## Constraints

- **Keep every edit line-count-neutral.** External citations resolve into both files: into the spec at `:56 :134 :146 :172 :384`, and into `model-relation-gap.md` at `:251-253`, `:461-465`, plus `docs/schema/model-build-order.md:339`. Verify after each edit that those targets are unchanged — several rounds of this plan were spent on citations an edit silently shifted.
- **Never weaken an assertion.** Minor 1 asks you to DELETE a no-op or REPLACE it with a real one; either is fine, but do not leave a tautology standing while calling it a cross-check. Report the before/after assertion count.
- **Every number you publish must be one you measured.** You have two independent mechanisms available and that discipline is why this task's numbers were right.
- **No `access_hash` VALUE, session value, or DB password.** `access_hash` as a column name is fine.
- Dial ratchet: you add no migration, so both pins stay 34 with 34 files.
- Nothing under `src/` — the zero-regex rule there must stay untouched.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `844c95d9` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.** Operator-only, never automated.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Schema/RelationGraphIsCurrentTest.php`
- **prove your Minor 1 replacement bites**: break the thing it is supposed to catch (e.g. make the constraint grouping count a multi-constraint table's rows twice) and confirm the suite goes RED, then restore. Report the output. If you deleted the tautology instead, say so and prove the remaining assertions in that test still bite under mutation B (per-column FK rows) — the reviewer will check that.
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`
- `timeout -k 5 120 php bin/generate-relation-graph.php --check` — must still be byte-identical

APPEND a "Round 2 fix" section to the SAME report: per item, what changed with file:line, the covering test, the command, its output, and the before/after assertion count.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-item addressed, and the Minor 1 RED proof (or the deletion proof). Under 12 lines.

I'll start by reading the two target locations.

Now let me measure the actual constraint shape before writing any assertion.

Minor 2 done: 533 lines, cited targets unchanged. Now Minor 1 — adding the raw-row tally to `reflection()` first.

Now replacing the tautology with two assertions that can fail.

Baseline green (6 tests, 16 assertions; was 15). Now the RED proofs — **mutation A**, isolating assertion 1: duplicate a row into the group's column list.

Assertion 1 fires: **raw 130, accounted 260**. Reverting and running **mutation B** (per-column FK rows):

Restored green. Now the full gate set.

Diff confined to docs + tests; 34 migrations / 34 files, pins unchanged. Committing and appending the report section.

Verifying the line numbers I just published are accurate before committing the report.

Correcting the line numbers I published in the report:

**Status: DONE — both Minors closed, tree clean.**

**Commit:** `54949882` (on `844c95d9`, not amended). Report section appended to the same file — note `.superpowers/` is gitignored, so it lives on disk only, not in the commit.

**Tests:** 660 tests / 20635 assertions / 0 errors (was 20634, +1); Schema file 6 tests / 16 assertions (was 15); phpstan L5 `[OK] No errors`; standalone-smoke exit 0; `generate-relation-graph.php --check` exit 0 byte-identical.

**Minor 1 — addressed by REPLACE, not delete.** Deleted the identity at `:219-234`; added `reflection()`'s `foreignKeyRows` — the raw `PRAGMA` row tally captured **before** grouping (`:447-452`) — and two assertions that can fail: `:229-248` (every raw row accounted exactly once; a double-count moves the accounted figure and leaves the raw one alone) and `:261-271` (pins the `constraints 55` vs `fk 54` difference, `fkLinks` coming from the independent `derivedRelations()`). Assertion count 15 → 16 in-file, 20634 → 20635 suite-wide.

**Minor 1 RED proof — mutation A (isolating), reverted.** Duplicating a row into a group's column list *without* changing the group count: `Tests: 6, Assertions: 13, Failures: 3`, new assertion reporting **`raw 130, accounted 260`** (both measured). The `54`/`55` headline assertions stayed green — only the new one caught it. **Mutation B** (one group per PRAGMA row) also went RED, but by the *round-1* headline assertion, since a method stops at its first failure; reported as such, not credited to the new code. `grep -c MUTATION` → 0.

**Minor 2 — addressed.** `model-relation-gap.md:478-479` now states both facts: correction blocks APPENDED, and the two in-place edits (§5c + item 2) deliberately line-count-neutral for the same reason. File is 533 lines before and after; `:251-253`, `:461-465`, `model-build-order.md:339` re-read and byte-identical. No repo doc cites a line number inside the test file, so the test restructure shifts nothing resolvable. Nothing under `src/` (diff count 0); 34 migrations / 34 pin.
