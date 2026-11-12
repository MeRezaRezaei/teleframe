You are an IMPLEMENTER for Task 1.1 of the NF5 mirror-correctness plan, in the repo /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel 11 / PHPUnit 12).

READ FIRST — this is your requirements, with the exact values to use verbatim:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.1-brief.md

WHERE THIS FITS: the Telegram mirror silently discarded 99% of fetched history because `$first ??= $this->writeMessage(...)` short-circuits the CALL as well as the assignment. The code fix is already in the tree. Your task writes ONLY the regression test that makes it impossible to regress. You change no production file except the temporary Step-4 experiment, which you MUST revert.

CRITICAL — the brief's example signature is WRONG for this repo. I measured it:
- The real class is `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor` (NOT `...\Teleframe\Teleframe\Ingest\...`).
- The real signature at src/Teleframe/Ingest/UpdateIngestor.php:242 is `public function ingest(array $payload, int $accountId): ?Model` — TWO args, no ConnectionInterface. MirrorIngesterFactory uses a DIFFERENT class for the mirror path (`MeRezaRezaei\Teleframe\Ingest\MirrorUpdateIngester`, whose `ingest($db, $accountId, $payload, $tfName, $closure)` takes 5 args).
- Therefore: the `messages.messages` envelope path you must test is whichever entry point actually reaches `writeEnvelope()`. READ the file and find it. Use the real signature. The plan explicitly says the assertion is what must not change, not the sketch.
- `ShippedStoreSchema::capsuleFor(string ...$migrations)` DOES exist (tests/Store/ShippedStoreSchema.php) and is the right harness — it executes shipped migrations against in-memory sqlite. It does NOT enable `PRAGMA foreign_keys` (sqlite defaults off), which matters only if your test depends on FK enforcement; this test does not.

REQUIRED DISCIPLINE (from the plan's Global Constraints):
- TDD: write the test, run it, confirm it FAILS, then do Step 4 (temporarily restore the defect and prove the test still fails — a test that passes with the bug present guards nothing), restore, confirm it PASSES. Report all three run outputs.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — the seconds go IMMEDIATELY after `-k 5`, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Getting this wrong makes timeout consume the phpunit flag (exit 125).
- Zero regex in `src/` — not needed for this test, but do not add any.
- NEVER run `git add -A`. Another agent is working in this same tree concurrently on a different set of files. Stage ONLY `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php` (and whatever src file you temporarily edited, if any remains changed — it must not).
- Commit with the message the brief gives.
- Never print a session string, access_hash, or DB password anywhere.

YOU MUST NOT DISPATCH ANY SUBAGENT. Not a helper, not a reviewer. Review arrives from the controller after your report.

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.1-report.md
It must contain: the exact entry point and signature you found, the RED output, the Step-4 defect-restored RED output, the GREEN output, the command run for each, and any deviation from the brief with its reason.

RETURN ONLY: status (DONE / DONE_WITH_CONCERNS / NEEDS_CONTEXT / BLOCKED), the commit sha, a one-line test summary, and any concerns. Keep the return under 15 lines.

I'll start by reading the brief and the relevant source files.

RED confirmed with exactly the predicted `[101]`-only diff. Restoring the fix:

Now the report:

**Status:** DONE
**Commit:** `da3a1f00d953fa12d35a3f121756766f4e2f3e1f`

**Test:** `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php` — 5 distinct message ids in one `messages.messages` envelope through `UpdateIngestor::ingest($payload, 42)`, asserting `assertSame([101..105], $stored)` on `tf_messages`. GREEN with fix, RED (`[101]` only) with defect restored, GREEN again; `tests/Ingest` 262 passed / 1 pre-existing opt-in live skip; pint passed. `src/` restored byte-for-byte.

**Deviations:** correct namespace `...\Teleframe\Ingest\UpdateIngestor`; 2-arg `ingest()` (no connection — it uses the `DB` facade), so the test extends the repo's own `IngestTestCase` (testbench + shipped migrations) instead of `ShippedStoreSchema::capsuleFor`, which supplies no facade application and swaps the process-global container; brief Steps 3+4 collapsed into one RED since the fix was already committed. All recorded with reasons in the report.

**Concerns:** `MirrorUpdateIngester` (the `MirrorIngesterFactory` mirror path) is a different class and is **not** covered by this gate — out of Task 1.1's scope, but worth its own test if it shares the short-circuit shape. Full `composer verify` left to CI per doctrine.
