You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: finish and STRENGTHEN the reclaim regression test so it actually proves the production code path, instead of proving nothing. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the two files below.

=== GOAL: a real regression guard for the reclaim hash-comparison fix ===

=== CRITICAL CONTEXT: what exists and why it is not good enough ===
There is an UNCOMMITTED new test file in the working tree: `tests/Store/ReclaimUnreachableChecksTest.php` (174 lines), written by an earlier agent and currently UNVERIFIED. Read it in full before doing anything.

The honest problem: it is largely TAUTOLOGICAL. Several of its cases merely instantiate the `ReclaimOutcome` value object, or call `hash_equals()` directly, and assert the result — which proves that PHP's `hash_equals` works, NOT that the production code in `StoreService` uses it correctly. A regression guard that cannot fail when the production code regresses is WORSE than no test, because it manufactures false confidence. Your job is to make these assertions actually traverse production code.

There is also an UNCOMMITTED production change you MUST preserve and cover, never revert: `src/Teleframe/Store/StoreService.php` had a tautological reclaim comparison. The old code computed `$expected = $contentHash ?? $declared ?? $asserted` and then evaluated `if ($contentHash !== null && !hash_equals($contentHash, $expected))` — which, whenever `contentHash` was non-null, compared `$contentHash` against ITSELF and could never be false, so the guard was DEAD and fail-open. It has been replaced with two reachable checks inserted BEFORE the `$expected` line: remote `contentHash` vs locally DECLARED hash returns `ReclaimOutcome::REASON_CONTENT_MISMATCH`, and remote `contentHash` vs locally ASSERTED hash returns `ReclaimOutcome::REASON_BINDING_CONFLICT`.

You own EXACTLY these two files and may write in NO other file:
- `tests/Store/ReclaimUnreachableChecksTest.php`
- `tests/Store/ReclaimDurabilityAttackTest.php`

NOT YOURS: every file under `src/` INCLUDING `src/Teleframe/Store/StoreService.php`, which another agent is editing RIGHT NOW for RabbitMQ durability (it is making the upload handler ack on success and moving an `@unlink` out of a `finally` block). You may READ it, never write it. Also not yours: `AGENTS.md`, `docs/**`, `composer.json`, `config/**`, and every other test file.

=== WHAT "ACTUALLY PROVING IT" MEANS HERE ===
Read `tests/Store/ReclaimDurabilityAttackTest.php` FIRST and IN FULL — it already contains a working harness with fakes for the store's remote, its registry, and its bindings, and it is green today with 22 tests and 118 assertions. That harness is what lets you reach the real `StoreService` code path. REUSE it; do not build a second one, and do not invent new fake types if the existing ones can express your cases.

Your rewrite must satisfy ALL of these:
1. At least one test that calls the REAL `StoreService` reclaim path and asserts that a remote `contentHash` disagreeing with the locally DECLARED hash produces `REASON_CONTENT_MISMATCH` — i.e. the guard actually FIRES. If you cannot make it fire without editing `StoreService`, STOP and report that as a blocker with the exact reason. Do NOT weaken the assertion to make it pass.
2. At least one test doing the same for the ASSERTED/binding path, asserting `REASON_BINDING_CONFLICT`.
3. A test that FAILS if someone reinstates the old tautological expression. This is the point of the whole exercise. Verify this claim HONESTLY: temporarily reintroduce the old `$expected = $contentHash ?? $declared ?? $asserted` form in a scratch COPY of the logic (NOT in `src/`), or otherwise demonstrate that your assertions would catch it, and report how you proved it. If you cannot demonstrate it, your test does not meet the bar — say so.
4. Keep or improve the existing 22-test durability suite's coverage. Do NOT delete a passing test to make your file green. If a test in `ReclaimDurabilityAttackTest.php` is itself tautological, TIGHTEN it and say so.
5. Remove any case in `ReclaimUnreachableChecksTest.php` that only asserts a value object or a raw `hash_equals()` call, unless you can restate it so it traverses production code. Every surviving test must contain a line that would fail if `StoreService` regressed.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` passes on both test files.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Store/ReclaimUnreachableChecksTest.php tests/Store/ReclaimDurabilityAttackTest.php` green — and you report the FULL summary line (tests, assertions, failures, errors, deprecations, notices). An earlier run emitted a notice and a deprecation; if yours still does, fix the CAUSE rather than suppressing it, and report what it was.
3. Do NOT invent a phpstan step — this repo analyses `src` only, not `tests/`. State that the suite is test-only.
4. Report the falsification evidence for requirement 3 explicitly, in one or two lines, showing what fails when the old expression returns.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. Your test file mirrors the src conventions it exercises.
- Session strings and credentials are SECRETS. These tests must pass with ZERO real credentials — use the existing fakes and synthetic hashes. Never read a `.env` value. Never print a real session string.
- NEVER run the full test suite or `composer verify` in your terminal. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the two named files, always behind a timeout.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, `config/**`, or any file under `src/` — including `StoreService.php`, owned by another agent right now.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide.
- Do NOT weaken an assertion to obtain green. A red test that honestly reports an unfixed bug is a BETTER outcome than a green test that proves nothing — say so plainly if that is what you hit.

=== REPORT BACK (terse) ===
1. The final summary line from PHPUnit. 2. The list of tests you kept, deleted, or tightened, and why. 3. Your falsification evidence for requirement 3. 4. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading both test files and the production code.
