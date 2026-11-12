READ-ONLY SECURITY VERIFICATION SUB-SLICE. You inherit this contract absolutely, obey it verbatim:

== HARD CONTRACT ==
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Reason from source code. You MAY read test files. You MAY run a single targeted test file ONLY if it is fast and read-only, and you MUST say explicitly if you run one.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a reportable failure, never a silent retry loop.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-pieces; they inherit this contract verbatim.
Report findings; change NOTHING.

== REPO ==
PHP repo at /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b.

== CONTEXT ==
The method under review is `reclaimLocal()` in src/Teleframe/Store/StoreService.php (around lines 651-900). It is a destructive cold-copy eviction: it deletes a local copy of a media object after a FOUR-CLAUSE CONJUNCTION proof (C1 caller names bucket+msg_id; C2 resolved row addressable; C3 authority re-consulted this call not cache; C4 bytes at path hash to remote bytes). Relevant outcome tokens live in src/Teleframe/Store/ReclaimOutcome.php (note REASON_ALREADY_GONE = 'already-gone' at line 52, REASON_DELETED = 'deleted' at line 64, REASON_CONTENT_CHANGED = 'content-changed-before-delete' at line 86).

== YOUR ONE QUESTION ==
TEST COVERAGE FOR CONCURRENCY: does ANY test drive TWO reclaims of the same object — interleaved fakes, a re-entrant deleter, or a second call after the first — and assert the outcome?

Investigate rigorously:
1. List the test files: tests/Store/ReclaimDurabilityAttackTest.php (970 new lines), tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php. Also grep all of tests/ for reclaimLocal.
2. Enumerate EVERY test method name in those files with file:line, grouped by which trust clause (C1/C2/C3/C4) or which ReclaimOutcome reason token it asserts.
3. Search specifically for concurrency-shaped tests. Grep across tests/Store/ for: already, gone, twice, second, again, repeat, twice, reentrant, re-entrant, reenter, nested, concurrent, race, interleav, idempoten, dedupe, double, both, sequential, two calls, same path. Then READ the matching tests and determine honestly whether any of them actually:
   (a) calls reclaimLocal() twice on the SAME object and asserts both outcomes,
   (b) makes the deleter callable re-enter reclaimLocal (re-entrancy),
   (c) deletes the file out from under the reclaim between the hash and the delete (simulating a racing deleter),
   (d) swaps the file content mid-call to trigger REASON_CONTENT_CHANGED.
4. Specifically: is there a test asserting what happens when the file is ALREADY GONE at reclaim time? Which test, file:line, and what reason token does it assert? Is there a test asserting what happens when the file is deleted by someone else AFTER the hash but BEFORE the deleter (the TOCTOU/race window)? Quote it or state plainly it does not exist.
5. Also read the test HELPERS/fakes used (the fake unlink/deleter, the fake remote tier, the fake row resolver) and report file:line + what they record. Do any of them record a call COUNT that would let a test assert double-invocation? Do any of them simulate concurrency at all (e.g. a callback fired mid-call)?

OUTPUT (terse, this exact structure):
- TEST FILES + LINE COUNTS: as found.
- TEST METHOD INDEX: every test method as file:line, grouped by clause/reason asserted.
- TWO-CALLS-SAME-OBJECT TEST: file:line + what it asserts, or plainly "NONE".
- RE-ENTRANT DELETER TEST: file:line + what it asserts, or plainly "NONE".
- TOCTOU / DELETE-BETWEEN-HASH-AND-DELETE TEST: file:line + what it asserts, or plainly "NONE".
- ALREADY-GONE TEST: file:line + reason token asserted, or plainly "NONE".
- FAKE DELETER / CALL-COUNT CAPABILITY: file:line + what it records; can a test detect double-invocation?
- ANY CONCURRENCY SIMULATION ANYWHERE IN tests/Store/: yes/no + file:line, or plainly "NONE".
- CHECKS SKIPPED: anything you could not verify and why.

Cite file:line for every claim. Do not manufacture findings; do not soften real ones.
