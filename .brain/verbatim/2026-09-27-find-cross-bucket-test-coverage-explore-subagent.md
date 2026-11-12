READ-ONLY SUB-TASK. Repo: /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b. PHP/Laravel.

HARD CONTRACT (inherit absolutely, obey verbatim):
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Reason from source code. You MAY read test files. You MAY run a single targeted test file only if it is fast and read-only (and you must say explicitly if you run one).
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a reportable failure, never a silent retry loop.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-pieces; they inherit this contract verbatim.
Report findings; change nothing.

YOUR QUESTION: Does any test in tests/Store/ cover the CROSS-BUCKET case for reclaimLocal — i.e. a caller supplying a bucket that does not match the bucket of the row that gets resolved/loaded?

Background on the code under review: src/Teleframe/Store/StoreService.php:651 `reclaimLocal(string $disk, string $path, array $expect = [], ?ReferencePolicy $policy = null, ?callable $unlink = null, bool $dryRun = false)`. It reads `$bucket = trim((string)($expect['bucket'] ?? ''))` and `$msgId = (int)($expect['msg_id'] ?? 0)` at lines 708-709, then resolves the row at line 717 with `$this->index->findMedia($this->accountId, $bucket, $msgId)`. Rejection reason tokens live in src/Teleframe/Store/ReclaimOutcome.php (REASON_* constants).

Files known to be relevant: tests/Store/ReclaimDurabilityAttackTest.php, tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php — but search the WHOLE tests/ tree, not just tests/Store/.

Do this:
1. List every test file that calls `reclaimLocal` (grep the whole tests/ tree). Give file:line for each call site, and note what `$expect` array each one supplies.
2. For each test file, find the fake/stub index implementation used (the thing that receives findMedia) and report EXACTLY how it resolves rows: does it match on bucket? Give the fake's findMedia body with file:line. I need to know whether a test COULD even express a cross-bucket mismatch given the fake's behaviour.
3. Search for any test that supplies a mismatched/foreign/other/attacker bucket, or one whose name/assertion mentions bucket mismatch, cross-bucket, wrong bucket, foreign bucket, other bucket, bucket drift, or tenant. Also search for tests asserting any bucket-related refusal reason token. Report file:line + the test name + a short quote of the assertion.
4. Report the FULL LIST of ReclaimOutcome::REASON_* tokens that any test in the whole tests/ tree asserts the use of, with file:line. This tells me which refusals are actually covered and, by omission, which are not.
5. Specifically confirm: is there a test where the caller's `$expect['bucket']` is NOT the bucket under which the resolved row was stored, and the test asserts a refusal? Or is it that no test does this because the lookup key makes it unrepresentable? Give the evidence either way.
6. Also check git history for whether such a test was ever present and removed: `timeout -k 5 30 git log --oneline -20 -- tests/Store/ReclaimDurabilityAttackTest.php` and a `git log -S` search for a cross-bucket style test name. Report what you find, and do NOT modify anything.

OUTPUT (terse, exact structure):
- TESTS CALLING reclaimLocal: file:line list
- FAKE INDEX RESOLUTION: file:line + does it match on bucket? yes/no + quoted body
- CROSS-BUCKET TEST: file:line + test name + quoted assertion, or plainly "NONE"
- REASON TOKENS COVERED: which REASON_* constants are asserted somewhere, file:line
- REASON TOKENS NOT COVERED: which REASON_* constants are asserted NOWHERE in tests/
- HISTORY: what git history showed (or "nothing relevant")
- CHECKS SKIPPED: anything you could not verify and why.
