READ-ONLY SUB-TASK. Repo: /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b. PHP.

HARD CONTRACT (inherit absolutely, obey verbatim):
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Reason from source code. You MAY read test files. You MAY run a single targeted test file only if it is fast and read-only (and you must say explicitly if you run one).
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a reportable failure, never a silent retry loop.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-pieces; they inherit this contract verbatim.
Report findings; change nothing.

YOUR QUESTION: In the store index layer, is the media-row lookup for a reclaim ACTUALLY keyed on the bucket, and does the returned row carry its own bucket field?

The call site is src/Teleframe/Store/StoreService.php:717:
    $row = $this->index->findMedia($this->accountId, $bucket, $msgId);

Answer these precisely, each with file:line evidence:
1. Find the type/interface of `$this->index` in StoreService.php (the constructor around line 60-100 names it; likely `StoreIndexContract` or similar). Give the exact FQCN and file path.
2. Read the declaration of `findMedia` in that contract. What are its exact parameter names and types? Is the bucket parameter USED in the key, or is it accepted and ignored?
3. Find EVERY implementation of that interface/contract in the repo (search src/ and tests/ for `implements StoreIndexContract` or the interface name, and for `function findMedia`). For EACH implementation, quote the body of findMedia. State for each: does the WHERE/key include the bucket column? Does it filter by account id? Does it filter by msg_id? Is the bucket parameter used at all in any way?
4. Find the real table/row shape for the media index. Look for the migration or model for the media table (likely `tf_store_media` or similar — grep the migrations under src/Laravel/Migrations/ and src/Schema/Generated/ for the real table name). List its ACTUAL columns. I need the REAL column names, not guesses: is there a `bucket` column? a `channel_id` column? an `account_id` column? a `msg_id` column? Quote the migration up()/Schema::create call.
5. Does the row array returned by findMedia (the shape consumed at StoreService.php:750-770, i.e. keys `file_reference`, `doc_id`, `access_hash`, `content_sha256`) include a `bucket` key? Look at the projection/select in the implementation(s) from step 3 and at any hydration code. This is CRITICAL: I need to know whether a caller-supplied bucket COULD be compared against a row field named `bucket`, because if the row has no such field, no such comparison could exist.
6. Report any place ANYWHERE in src/ where a row's own bucket/channel field is compared against a caller-supplied bucket (e.g. `!==` or `!=` or `!== $bucket` involving a row field). Grep for patterns. State plainly if none exists.

OUTPUT (terse, exact structure):
- INTERFACE: <FQCN> at file:line
- findMedia SIGNATURE: file:line + the signature
- IMPLEMENTATIONS: one entry per implementation: file:line, is bucket in the key? yes/no, quoted body
- TABLE COLUMNS: real table name + full column list, with the migration file:line
- ROW HAS bucket KEY?: yes/no + evidence (the projection)
- ROW-BUCKET vs CALLER-BUCKET COMPARISON ANYWHERE: file:line, or plainly "NONE"
- CHECKS SKIPPED: anything you could not verify and why.
