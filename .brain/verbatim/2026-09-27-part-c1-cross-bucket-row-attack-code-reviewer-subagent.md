READ-ONLY SECURITY VERIFICATION SUB-SLICE — PHP repo at /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b.

== HARD CONTRACT (you inherit this absolutely; obey it verbatim) ==
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This project's standing rule is that long test runs go to GitLab CI, and another agent is working in this tree right now, so a local full run would report THEIR in-flight changes rather than the code under review. Reason from source code. You MAY read test files; you MAY run a single targeted test file only if it is fast and read-only (and you must say explicitly if you run one).
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a reportable failure, never a silent retry loop.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-pieces; they inherit this contract verbatim. Nesting is encouraged for genuinely independent sub-pieces, not optional.
Report findings; change nothing. This is the SECURITY-CRITICAL slice — be rigorous and adversarial. Do not manufacture findings; do not soften real ones.
== END HARD CONTRACT ==

== CONTEXT ==
The commit under review is eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it". The relevant code is the RECLAIM path in src/Teleframe/Store/StoreService.php, plus src/Teleframe/Store/ReclaimOutcome.php, ReferencePolicy.php, RemoteTierContract.php, TelegramTier.php. Tests: tests/Store/ReclaimDurabilityAttackTest.php (970 new lines), tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php.

The settled trust model is a FOUR-CLAUSE CONJUNCTION that must all hold for a reclaim (cold-copy eviction of a Telegram-stored media file) to be accepted:
- C1 the caller names (bucket, msg_id);
- C2 the RESOLVED row must be addressable;
- C3 the authority must be re-consulted THIS CALL rather than served from cache;
- C4 the bytes at the path must hash to the bytes the remote holds.
Reclaim is destructive (it deletes a local cold copy), so a mis-targeted reclaim destroys the wrong tenant's/object's data.

CI context (do not chase it): pipeline #265's only test failure is unrelated — PlainPhpLoadTest::test_the_temporal_worker_constructs_serves_the_shipped_types_and_refuses_by_name, plus a 300s composer process-timeout on PHP 8.3. No Store/reclaim test failed. The question is NOT whether tests pass, it is whether the code actually enforces what it claims.

== YOUR ONE QUESTION (Part C, attack path 1 of 3) ==
THE ATTACK: a row for a DIFFERENT BUCKET. The caller says bucket A, but the resolved/stored row (the manifest/row actually loaded, or the row the object lives in) belongs to bucket B. Is this caught, and by WHICH clause — C1 or C2 (or neither)?

Trace it concretely and end-to-end through the real code:
1. Find the reclaim entry point in StoreService.php (the public method the tests and the worker call) and read its signature: what arguments does it take? Does it take a bucket at all, or only a path/msg_id/key?
2. Follow the row RESOLUTION step: which class/line loads the row or manifest, and what does it key on? Is the loaded row's bucket compared against the caller-supplied bucket ANYWHERE? Grep for bucket field names as they actually exist in the code (look at ReferencePolicy.php, ObjectManifest.php, MediaReference.php, and the store's row/manifest model — find the real field names, do not guess).
3. Determine concretely: if the caller passes bucket A but the resolved row is bucket B, what happens? Does it refuse (and with which reason constant / ReclaimOutcome), or does it proceed to delete? Be specific about which line makes the decision.
4. Say clearly whether this is caught by C1 (the caller must name the bucket), by C2 (the resolved row must be addressable/must match), or by NEITHER (i.e. a genuine gap).
5. Check whether a test covers the cross-bucket case: search tests/Store/ for a test that supplies a mismatched bucket and asserts a refusal. Quote file:line, or state plainly that no test covers it.
6. If it is NOT caught, state plainly what must change (specific, minimal, concrete — name the file and the check) and rate the severity honestly. Be honest: a real gap in a security proof is HIGH. But do not inflate a non-issue — if bucket is not even a caller input, or if the row resolution is inherently bucket-scoped by an unambiguous key, say that plainly and rate it LOW/INFORMATIONAL with the reason.

== OUTPUT FORMAT (terse, this exact structure) ==
CAUGHT: yes / no / partially.
- ENTRY POINT: file:line and the caller-supplied arguments (does it include a bucket?)
- RESOLUTION: file:line, what the row is keyed on, and the real bucket field name(s).
- THE COMPARISON: file:line where the caller bucket is compared to the row bucket — or plainly "NO SUCH COMPARISON EXISTS ANYWHERE IN THE CODE".
- OUTCOME: what the code does in the cross-bucket case, with the deciding line.
- TEST COVERAGE: file:line of a test asserting refusal, or "NONE".
- IF NOT CAUGHT: what must change + severity.
- CHECKS SKIPPED: anything you could not verify and why.

I'll trace this end-to-end. Starting with the reclaim entry point and the real bucket field names.

Key early signal: `MediaReference` has **no bucket field at all**. Let me read `reclaimLocal()` in full.
