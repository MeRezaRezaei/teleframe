You are an IMPLEMENTER for FIX ROUND 2/5 on Task 1.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is 68e3df3b, working tree CLEAN, tree green (595 tests / 20086 assertions, phpstan level 5 clean).

Round 1 landed as two commits: 714bfff1 (original) -> 77e28292 (Lane A) -> 68e3df3b (Lane B). A scoped re-review found 9 of 10 findings ADDRESSED. Three items remain open. They are small and localized — do NOT re-litigate anything already fixed.

Read the implementer report for context on the existing code:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md

## Open item 1 — A3 is only PARTIAL: a third carrier of the wrong measurement survives
The migration docblock and `tests/Schema/MySqlDialPortabilityTest.php` were corrected from "discarded by four layers" to TWO layers, but a THIRD carrier was missed: **`tests/Schema/ShipDialGoldenTest.php:120-121`** still reads "discarded by four layers on the way to the console". It pre-existed at 714bfff1, but Lane B edited that same file in this fix range, so it was inside the blast radius. The correct measurement is TWO discard sites: `MirrorIngesterFactory::build()`'s `ingest()` call, and `ingestNestedSources()`. Correct it and make the three carriers agree.

## Open item 2 — Important: an existing docblock was orphaned in BackfillCommand.php
At base, the "WHY IT IS SAFE TO BE AWAITED HERE / IT IS OPT-IN BY CONSTRUCTION" block sat directly above `mirrorAccountProfile()`. Round 1 inserted the new `recordClues` docblock + method between that block and its function, so `mirrorAccountProfile` (now `BackfillCommand.php:989`) now has NO docblock and its rationale floats above an unrelated method as a second consecutive comment. No behaviour change — but this is precisely the re-parenting-of-a-comment class this round exists to repair, and IDE/psalm will now attribute that rationale to `recordClues`. Fix: move the block back above `mirrorAccountProfile()`.

## Open item 3 — B6 is unpinned: `UpdateIngestor::writeChildrenFromCatalog` drops `valueClues`
Round 1 fixed the code (`UpdateIngestor.php:484` now has a third loop forwarding `valueClues`), but nothing PINS it. Suite-green is not coverage: it proves the loop breaks nothing, which is a different statement from "the loop forwards the bucket". B6 is the same shape as the defect it repairs — a bucket silently dropped at one hop — and this round's own B5 ruling is that *documented, unpinned forwarding claims are how this bug class recurs*.

Pin it with ONE fault-injecting child-row case: add it to the existing `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` harness, which already drives `writeChildrenFromCatalog` through the mirror seam. The test must fail if the `valueClues` forwarding is deleted — so it must assert on a chunk that produces a `valueClue` (a value that does not fit its column) and observe that bucket being forwarded, not merely that nothing broke.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 600 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never weaken an assertion.
- Comment density with a CORRECT measurement is a requirement — that is exactly why item 1 is open.
- Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` or `declaredParentTypesFor()`. A HIGH-severity defect was found there (it returns zero facts for `updateNewMessage`/`updateEditMessage` wrappers, and on the default daemon binding there is no second writer to recover the row). It is deliberately deferred to Task 3.1, which owns that file. Do not fix it here and do not write a test asserting the broken behaviour as if it were correct.
- Stage explicit paths; NEVER `git add -A`. New commit on top of 68e3df3b — do not amend.
- Do NOT touch Telegram, read .env, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

## Tests you must run and report

- `timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php`
- `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema`
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND to the SAME report file under a clear "Round 2 fix" heading:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
Per item: what changed with file:line, the covering test, the exact command, its output. For item 3, prove the new test goes RED if you delete the forwarding — state how you verified that.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-item addressed/open. Under 15 lines.

I'll start by reading the report and the relevant files.

Now the fixes. Item 2 — re-parent the orphaned docblock tail:

Item 1 — the third carrier of the wrong measurement:

Now item 3 — the test. Let me check how the two corrected carriers read and confirm the third now agrees:

Now writing the test:

Now the imports, constants and the capturing logger:

Now append the capturing logger class at end of file:

RED confirmed. Restoring:

Now the required gates:

Now append the report:

**Status: DONE** — commit `3ed4dc5d` on top of `68e3df3b`, tree clean.

Tests: `IngestGateCommandClueAccountingTest` OK (5/28); `MirrorBusLedgerSurvivesRollbackTest` OK (3/17); `tests/Console tests/Ingest tests/Schema` OK, 596 tests / 20093 assertions, 1 pre-existing skip; phpstan level 5 `[OK] No errors`.

- **Item 1 — ADDRESSED.** `tests/Schema/ShipDialGoldenTest.php:119-131` now reads TWO layers, names both discard sites, and states why the count is carried in three carriers. All three carriers agree (migration docblock, `MySqlDialPortabilityTest`, `ShipDialGoldenTest`); no stale "four layers" remains (the four *forwarding* layers in `MirrorFactWriter.php:333` is a different, correct claim).
- **Item 2 — ADDRESSED.** `src/Laravel/Console/BackfillCommand.php`: `mirrorAccountProfile()`'s whole docblock (head **and** the `WHY IT IS SAFE…` tail) moved back to `:955-986`, directly above the method at `:987`; `recordClues` at `:969` is now parented by its own docblock. Comment re-parenting only.
- **Item 3 — ADDRESSED.** New `test_a_value_fault_on_a_child_row_is_forwarded_and_not_dropped` in `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php:220-278`, driving `UpdateIngestor::ingest()` with a `tf_messages_from_rank` child row that the database genuinely refuses (real insert, real failure, MySQL 1364 rewritten at the connection boundary). **RED proof:** I deleted only the `foreach ($written['valueClues'] …)` loop at `UpdateIngestor.php:484-486` and re-ran → `Tests: 3, Assertions: 14, Failures: 1`, "Failed asserting that actual size 0 matches expected size 1" at `:255`; the fault-injection and parent-row preconditions still held, proving the test measures *forwarding*, not "nothing broke". Loop restored from a pre-deletion copy — `git diff --stat src/Teleframe/Ingest/UpdateIngestor.php` is empty, no production file changed.

`MirrorNestedSourceWalker` / `declaredParentTypesFor()` untouched; no Telegram, no `.env`, no `backfill`/`migrate:fresh`/`regenerate`. Report appended to `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md` under "Round 2 fix" (that path is gitignored, as in prior rounds — the commit carries the three code paths only).
