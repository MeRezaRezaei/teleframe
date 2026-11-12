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
The commit under review is eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it" in src/Teleframe/Store/StoreService.php (the reclaim path). Files: src/Teleframe/Store/StoreService.php, ReclaimOutcome.php, ReferencePolicy.php, RemoteTierContract.php, TelegramTier.php, and tests/Store/ReclaimDurabilityAttackTest.php (970 new lines), tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php.

The settled trust model is a FOUR-CLAUSE CONJUNCTION that must all hold for a reclaim to be accepted:
- C1 the caller names (bucket, msg_id);
- C2 the RESOLVED row must be addressable;
- C3 the authority must be re-consulted THIS CALL rather than served from cache;
- C4 the bytes at the path must hash to the bytes the remote holds.

C4's whole point is that content is verified by hashing the file's actual bytes and comparing against what the REMOTE reports. When that comparison fails, a reason constant `REASON_CONTENT_CHANGED` appears to exist (verify the exact name in ReclaimOutcome.php).

CI context (so you do not chase it): pipeline #265's only test failure is unrelated — MeRezaRezaei\Teleframe\Tests\Standalone\PlainPhpLoadTest::test_the_temporal_worker_constructs_serves_the_shipped_types_and_refuses_by_name (workflow-type list drift) plus a 300s composer process-timeout on PHP 8.3. No Store/reclaim test failed. So the question is NOT "do the tests pass", it is "do the tests actually PROVE what they claim".

== YOUR ONE QUESTION (Part B) ==
Is `REASON_CONTENT_CHANGED` genuinely TESTED, or is it untested-but-claimed?

Determine ALL THREE of these and say which is true:
(a) Where is the constant declared? Give `file:line`.
(b) Is it REACHABLE in production code — i.e. trace the real code path in StoreService.php and find the line that actually RETURNS/EMITS that reason. Give `file:line`. If it is declared but never produced by any code path, say so plainly and rate it.
(c) Does ANY test actually DRIVE the code into that outcome and ASSERT the reason? Search exhaustively across tests/ (especially tests/Store/ReclaimDurabilityAttackTest.php, tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php and anywhere else) for the constant name, for near-miss spellings (REASON_CONTENT, CONTENT_CHANGED, contentChanged, 'content changed', etc.), and for any test that mutates file bytes / forces a hash mismatch and then asserts on the resulting reason. Use `timeout -k 5 30 git grep -n ... eb623778` and plain grep/rg over the tests tree. Quote `file:line` for the declaration and for the (absence of) any assertion.

Be precise about the difference between:
 - asserted in a test (test reaches the branch and checks the reason value),
 - merely mentioned in a comment / docblock / test-name string,
 - and reachable-but-never-exercised.

== OUTPUT FORMAT (terse, this exact structure) ==
VERDICT: one line — one of TESTED / REACHABLE-BUT-UNTESTED / UNREACHABLE-AND-UNTESTED (say which combination if more than one applies, e.g. "declared, reachable at file:line, but zero tests assert it").

Then:
- DECLARATION: file:line
- REACHABLE AT: file:line (or "no code path produces it")
- ASSERTED BY: file:line of each asserting test, or "NONE — no test in the repo asserts this reason" plus the grep evidence (the search terms you ran and that they returned nothing).
- SEVERITY: if untested, state the risk concretely — what defect could ship undetected — and rate it (HIGH if this is the sole guard for a security-relevant property; MEDIUM/LOW otherwise). Be honest, do not inflate, do not soften.
- CHECKS SKIPPED: anything you could not verify and why.

I'll start by locating the commit and the files in question.

Found both anchors. Now let me read the code path and search tests exhaustively.

Now the critical part — the emission requires a TOCTOU race between two hash reads. Let me check `hashLocalFile` and search tests exhaustively.

Zero test hits. Now the decisive question: can a test even *reach* that branch? Let me read `hashLocalFile` and spawn parallel verification.
