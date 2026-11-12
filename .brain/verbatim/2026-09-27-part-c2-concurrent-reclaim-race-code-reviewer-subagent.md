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
The commit under review is eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it". Relevant code: the RECLAIM path in src/Teleframe/Store/StoreService.php, plus src/Teleframe/Store/ReclaimOutcome.php, ReferencePolicy.php, RemoteTierContract.php, TelegramTier.php, and the deleter implementation in TelegramTier.php. Tests: tests/Store/ReclaimDurabilityAttackTest.php (970 new lines), tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php.

The settled trust model is a FOUR-CLAUSE CONJUNCTION that must all hold for a reclaim (destructive cold-copy eviction: it deletes a local copy of a media object) to be accepted:
- C1 the caller names (bucket, msg_id);
- C2 the RESOLVED row must be addressable;
- C3 the authority must be re-consulted THIS CALL rather than served from cache;
- C4 the bytes at the path must hash to the bytes the remote holds.

CI context (do not chase it): pipeline #265's only test failure is unrelated — PlainPhpLoadTest::test_the_temporal_worker_constructs_serves_the_shipped_types_and_refuses_by_name, plus a 300s composer process-timeout on PHP 8.3. No Store/reclaim test failed. The question is NOT whether tests pass, it is whether the code actually enforces what it claims.

== YOUR ONE QUESTION (Part C, attack path 2 of 3) ==
THE ATTACK: a SECOND reclaim racing the FIRST. Two concurrent reclaims of the same object. What actually happens — double-delete, a torn/inconsistent state, or a correct refusal?

Investigate rigorously:
1. Find the reclaim entry point in StoreService.php and read the ENTIRE method body, line by line. Enumerate every step in order with file:line, from argument intake through row resolution, authority re-consult, content hash, deleter invocation, outcome recording. A "torn state" analysis requires this exact ordered list — do not guess it.
2. Answer precisely: is there ANY lock, mutex, compare-and-swap, optimistic-concurrency check, idempotency guard, or atomic state transition protecting the reclaim? Grep for real mechanism names in the code: lock, mutex, flock, semaphore, CAS, compare-and-swap, atomic, transact, forUpdate, lockForUpdate, advisory, idempoten, dedupe, inFlight, already, busy, reentran, in_progress, claim, lease, guard. State plainly which of these exist IN THE RECLAIM PATH and which do not, with file:line, and say explicitly if the answer is "none".
3. Identify the REAL race window: which lines are the read-decide-act sequence, and specifically could two callers both pass C1-C4 and both then invoke the deleter for the same object? If the second one finds the file already gone, what does the code do — does it treat "already gone" as success, as failure, or as a different outcome reason? Quote the deciding line and the ReclaimOutcome reason used.
4. Assess idempotency: is a second reclaim of an already-reclaimed object SAFE (no corruption, no double-free, no wrong target) even without a lock? Say precisely why, with file:line. If it is safe-by-construction, that is a legitimate finding and rate it accordingly — do not manufacture a race that the code genuinely makes impossible.
5. Check whether any test covers concurrency: search tests/Store/ for a test that drives two reclaims (interleaved fakes, re-entrant deleter, second call after first) and asserts the outcome. Quote file:line or state plainly that no test covers it.
6. If there is a real gap, state plainly what must change (specific, minimal, concrete — name the file and the mechanism) and rate the severity honestly. A real gap in a security/durability proof is HIGH. But do not inflate: if the operation is idempotent and the window is harmless, say so and rate it LOW/INFORMATIONAL with the reason.

== OUTPUT FORMAT (terse, this exact structure) ==
CAUGHT / HANDLED: yes / no / partially (say what actually happens in the race).
- ORDERED STEP LIST: the reclaim method's steps as file:line, in execution order.
- CONCURRENCY MECHANISM: which of lock/mutex/flock/CAS/atomic/idempotency-guard exist in the reclaim path (file:line each) — or plainly "NONE EXISTS".
- THE RACE WINDOW: file:line of the read-decide-act sequence; can two callers both pass C1-C4 and both delete?
- SECOND-CALL BEHAVIOUR: what happens when the file is already gone — success, failure, or which reason constant; deciding file:line.
- IDEMPOTENCY ASSESSMENT: is a repeat reclaim safe without a lock? file:line reasoning.
- TEST COVERAGE: file:line, or "NONE".
- IF REAL GAP: what must change + severity.
- CHECKS SKIPPED: anything you could not verify and why.

I'll start by locating the reclaim path and reading the code rigorously.
