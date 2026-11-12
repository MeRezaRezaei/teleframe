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
The commit under review is eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it". Relevant code: the RECLAIM path in src/Teleframe/Store/StoreService.php, the deleter interface in src/Teleframe/Store/RemoteTierContract.php, and its implementation in src/Teleframe/Store/TelegramTier.php, plus ReclaimOutcome.php and ReferencePolicy.php. Tests: tests/Store/ReclaimDurabilityAttackTest.php (970 new lines), tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php.

The settled trust model is a FOUR-CLAUSE CONJUNCTION that must all hold for a reclaim (destructive cold-copy eviction: it deletes a local copy of a media object) to be accepted:
- C1 the caller names (bucket, msg_id);
- C2 the RESOLVED row must be addressable;
- C3 the authority must be re-consulted THIS CALL rather than served from cache;
- C4 the bytes at the path must hash to the bytes the remote holds.

The spirit of the commit is precisely: do not TRUST a component's report that something is fine — PROVE it. The previous bug was that reclaim proved a DOCUMENT was addressable rather than that the BYTES were at the path.

CI context (do not chase it): pipeline #265's only test failure is unrelated — PlainPhpLoadTest::test_the_temporal_worker_constructs_serves_the_shipped_types_and_refuses_by_name, plus a 300s composer process-timeout on PHP 8.3. No Store/reclaim test failed. The question is NOT whether tests pass, it is whether the code actually enforces what it claims.

== YOUR ONE QUESTION (Part C, attack path 3 of 3) ==
THE ATTACK: A DELETER THAT REPORTS SUCCESS WITHOUT UNLINKING. The deleter returns "done" / a success return value, but the file is still physically there on disk. Does the code VERIFY the unlink actually happened (e.g. file_exists / is_file / stat / clearstatcache / a re-read after delete), or does it TRUST the deleter's return value?

This is the classic silent-failure trust bug, and it is the direct negation of the commit's own stated principle. Investigate rigorously:
1. Read the deleter contract in RemoteTierContract.php: what is the exact method name and its exact declared return type / contract? Is the return a bool, a void, an object, an enum? Can it express "I claim success"? Quote the signature with file:line.
2. Read the real implementation in TelegramTier.php for that same method: does IT verify the unlink (does it check file_exists/is_file/clearstatcache after unlink, and what does it do if the file survives)? Quote file:line. If TelegramTier itself verifies, note that — but that is the PRODUCER verifying, which is not the same as the CONSUMER verifying, and you must assess the CONSUMER.
3. THE CRITICAL PART: read the consumer — StoreService.php's reclaim method. After it invokes the deleter, what does it do? Specifically: does it re-check the filesystem, or does it map the deleter's return value straight into a ReclaimOutcome success reason? Quote the exact lines. This is the decisive evidence — the consumer is what determines whether a lying deleter (or a partially-failing one) is caught.
4. Determine the CONSEQUENCE concretely, in this codebase's own terms: if the delete silently fails and the code records success, what state does the system believe? Does the row/manifest get marked reclaimed/evicted/removed? Is the local copy then orphaned-but-marked-cold, or re-deleted forever, or leaked? Trace the post-deleter bookkeeping steps with file:line and describe the resulting inconsistent state precisely.
5. Check whether any test covers a LYING deleter: search tests/Store/ for a test double / fake deleter that returns success WITHOUT actually removing the file, and asserts the service notices. Quote file:line, or state plainly that no such test exists. Distinguish carefully between a test that fakes a FAILING deleter (returns false/throws) and a test that fakes a LYING-SUCCESSFUL deleter (returns success, file survives) — only the latter tests this bug, and they are not the same.
6. If the code TRUSTS the deleter, state plainly what must change (specific, minimal, concrete — name the file, the exact check to add, and where) and rate the severity honestly. A real gap in a security/durability proof is HIGH. But be proportionate: if the deleter is an in-process local unlink where such a failure is not realistically reachable, or if the consequence is benign/idempotent, say so and rate it accordingly with the reason. Do not manufacture a finding; do not soften a real one.

== OUTPUT FORMAT (terse, this exact structure) ==
CAUGHT: yes / no / partially.
- DELETER CONTRACT: method name + declared return type, file:line.
- PRODUCER BEHAVIOUR: does TelegramTier itself verify the unlink? file:line.
- CONSUMER BEHAVIOUR (decisive): what StoreService does with the deleter's return value, file:line. Explicitly state whether any post-delete filesystem re-check exists, and if not say "NO POST-DELETE RE-CHECK EXISTS".
- RESULTING STATE if the delete silently fails: the concrete inconsistent state, with the bookkeeping file:line.
- TEST COVERAGE: a LYING-SUCCESSFUL deleter test at file:line, or "NONE — only failing-deleter tests exist" (distinguish the two).
- IF NOT CAUGHT: what must change + severity.
- CHECKS SKIPPED: anything you could not verify and why.

I'll start by locating the exact files and reading the relevant code.
