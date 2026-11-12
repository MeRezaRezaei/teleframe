You are doing a READ-ONLY verification pass in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`, HEAD = c536d77b. Report findings; change nothing. THIS IS THE SECURITY-CRITICAL SLICE — be rigorous and adversarial.

## HARD CONTRACTS (you inherit these absolutely)
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This project's standing rule is that long test runs go to GitLab CI, and another agent is working in this tree right now, so a local full run would report THEIR in-flight changes rather than the code under review. Reason from source code. You MAY read test files, and MAY run a single targeted test file only if it is fast and read-only; say explicitly if you skip.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this same contract verbatim. THIS SLICE HAS SEVERAL INDEPENDENT SUB-SLICES (the four clauses; the untested reason; the three unreported attack paths) — you should dispatch them as parallel siblings rather than grinding them serially.

## TOOLING
- GitLab remote is `gitlab`. For CI: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Pipeline #265 ran at HEAD and both `verify` jobs FAILED — do not assume green.
- A knowledge graph exists at `graphify-out/`; `graphify query "<question>"` gives a scoped subgraph instead of blind grepping.

## YOUR SLICE: commit `eb623778` "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it"
The prior proof was **reference-shaped** rather than **content-shaped**. The settled trust model is a FOUR-CLAUSE CONJUNCTION, all of which must hold for a reclaim to be accepted:
- **C1** the caller names `(bucket, msg_id)`;
- **C2** the RESOLVED row must be addressable;
- **C3** the authority must be re-consulted THIS CALL rather than served from cache;
- **C4** the bytes at the path must hash to the bytes the remote holds.
Files: `src/Teleframe/Store/StoreService.php` (490 lines changed), `src/Teleframe/Store/ReclaimOutcome.php`, `src/Teleframe/Store/ReferencePolicy.php`, `src/Teleframe/Store/RemoteTierContract.php`, `src/Teleframe/Store/TelegramTier.php`, and tests `tests/Store/ReclaimDurabilityAttackTest.php` (970 new lines), `tests/Store/StoreServiceReclaimTest.php`, `tests/Store/ColdCopyReclaimTest.php`, `tests/Store/ColdCopyConfigWiringTest.php`.

### Part A — verify each clause GENUINELY holds in the implementation
For EACH of C1, C2, C3, C4 independently: trace the real code path in `StoreService.php` and say whether the clause is actually enforced, with `file:line`. Pay special attention to C3 (re-consult, not cache): is the authority call actually made on every reclaim, and is any cache short-circuit still able to serve a prior answer? And C4 (content hash): is the hash actually computed over the file bytes at the path and compared to what the REMOTE reports (not merely to a locally stored digest)?

### Part B — is `REASON_CONTENT_CHANGED` tested, or untested-but-claimed?
Determine whether any test actually drives the code into the `REASON_CONTENT_CHANGED` outcome and asserts it. If the reason constant is declared but unreachable, or reachable but never asserted by a test, say so PLAINLY — an untested path presented as covered is a real finding. Quote `file:line` for the declaration and for (the absence of) any assertion.

### Part C — the UNREPORTED attack paths (check these; they were NOT reported in the commit)
1. **A row for a DIFFERENT BUCKET** — caller says bucket A, the resolved/stored row belongs to bucket B. Is this caught, and by which clause (C1 or C2)? Trace it.
2. **A SECOND reclaim racing the FIRST** — two concurrent reclaims of the same object. What happens: double-delete, a torn state, or a correct refusal? Is there any lock/compare-and-swap, and is the window real?
3. **A DELETER THAT REPORTS SUCCESS WITHOUT UNLINKING** — the deleter returns "done" but the file is still there. Does the code verify the unlink actually happened (e.g. `file_exists` / stat after delete) or does it TRUST the deleter's return value? This is the classic silent-failure trust bug; check the deleter interface (`RemoteTierContract`, `TelegramTier`) and the service's handling.

## REPORT BACK (this exact structure, terse)
`eb623778: VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED`, then:
- a four-row table: clause C1..C4, each marked enforced / partially enforced / NOT enforced, with `file:line` and one line of reasoning;
- Part B verdict on `REASON_CONTENT_CHANGED`;
- Part C: one short block per unreported path, saying whether it is caught, by what, and with `file:line` — and if it is NOT caught, state plainly what must change and rate the severity (be honest: a real gap in a security proof is HIGH).

Where something holds, one line and move on. Be specific and proportionate. Do not manufacture findings; do not soften real ones.

End with: `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by orienting on the commit and the real code, then fan out the independent sub-slices as parallel siblings.

CI failure context established: both `verify` jobs failed on an **unrelated** test (`PlainPhpLoadTest::test_the_temporal_worker_constructs...` workflow-type list drift) plus a 300s composer process-timeout on 8.3 — no Store/reclaim test failed. Also confirmed: all 5 slice source files are **unchanged between `eb623778` and HEAD**, so the code in the tree *is* the code under review.

Dispatching the four independent sub-slices as parallel siblings now, and taking Part A myself.
