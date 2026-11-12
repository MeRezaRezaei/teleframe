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

== YOUR ONE QUESTION ==
THE DELETER: in the RECLAIM path of src/Teleframe/Store/StoreService.php (method `reclaimLocal`, around lines 651-900), the final act is invoking a deleter callable (`$unlink`) after a content-hash re-verification. I need to know EXACTLY what that deleter does in production, and whether IT has any concurrency safety of its own.

Investigate rigorously:
1. Find the deleter/unlink implementation(s). Look at src/Teleframe/Store/TelegramTier.php, src/Teleframe/Store/Queue/**, src/Teleframe/Store/Schedules/**, and anywhere a `unlink` callable is constructed or passed to reclaimLocal. Grep for: unlink, delete, dropLocal, drop_local, removeLocal, free, evict, retire, purge, prune.
2. For EACH deleter found, quote the exact code with file:line. Answer precisely:
   - Does it call PHP `unlink()` directly, or something else (rename-then-delete, move to trash, queue a job, batch)?
   - Does it CHECK existence first (file_exists / is_file / is_readable)? If the file is already gone, what does it do — return true, return false, throw?
   - Is it ATOMIC in any sense — a rename() into a staging path (atomic on same filesystem), or a plain unlink() which is not atomic w.r.t. a concurrent writer?
   - Does it re-verify a hash or size at delete time (a final TOCTOU check), or does it trust the caller's earlier verification?
   - Is it idempotent (safe to call twice on the same path)?
   - Does it swallow errors (catch, ignore, best-effort) or propagate them?
3. Determine which deleter is the PRODUCTION one (the one the scheduler/queue actually passes to reclaimLocal) versus test/fake ones. Prove it by tracing the call site that constructs it.
4. Consider the specific race: caller A and caller B both pass all four trust clauses (C1 caller names bucket+msg_id; C2 resolved row addressable; C3 authority re-consulted this call; C4 bytes at path hash to remote bytes) for the SAME object, then BOTH invoke the deleter on the same path. Given the production deleter's actual code, what happens? Double-unlink error? One gets true one gets false? Both get true? A data-loss or corruption risk?

OUTPUT (terse, this exact structure):
- DELETERS FOUND: each one as file:line + one-line description, marking which is PRODUCTION.
- PRODUCTION DELETER BODY: quoted code with file:line.
- EXISTENCE CHECK: yes/no + file:line + behaviour when already gone.
- ATOMICITY: rename-vs-unlink, file:line. Atomic? yes/no/partial.
- FINAL RE-VERIFICATION: does the deleter itself re-hash/re-check? file:line.
- IDEMPOTENT: yes/no + reasoning + file:line.
- ERROR HANDLING: swallow or propagate, file:line.
- TWO-CALLERS-BOTH-DELETE OUTCOME: what concretely happens, with the deciding file:line.
- CHECKS SKIPPED: anything you could not verify and why.

Be adversarial and precise. Do not manufacture findings; do not soften real ones. Cite file:line for every claim.
