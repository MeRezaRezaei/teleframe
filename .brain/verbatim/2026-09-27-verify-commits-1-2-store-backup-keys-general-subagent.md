You are doing a READ-ONLY verification pass in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`, HEAD = c536d77b. Report findings; change nothing.

## HARD CONTRACTS (you inherit these absolutely)
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This project's standing rule is that long test runs go to GitLab CI, and another agent is working in this tree right now, so a local full run would report THEIR in-flight changes rather than the code under review. Reason from source code. You MAY read test files, and MAY run a single targeted test file only if it is fast and read-only (`timeout -k 5 120 vendor/bin/phpunit tests/Store/FooTest.php`); say explicitly if you skip.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this same contract verbatim. If a slice is independent, dispatch it rather than doing it serially.

## TOOLING
- GitLab remote is `gitlab` (https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe). For CI job results use: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Pipeline #265 ran at HEAD and its two `verify` jobs FAILED, so CI is NOT a green signal here — do not assume tests pass.
- A knowledge graph exists at `graphify-out/`. You may run `graphify query "<question>"` for a scoped subgraph instead of blind grepping.

## YOUR SLICE: two commits about Telegram wire-schema key names
### Commit 1 — `cab000e9` "fix(backup): every backup over 10 MB threw, on a key the schema does not declare"
Claim to verify: the backup uploader sent `total_parts` where the schema declares `file_total_parts`, and therefore **every backup over 10 MB threw**.
Files: `src/Teleframe/Backup/TelegramVault.php`, `tests/Backup/TelegramVaultUploadKeyTest.php`.
Verify three things: (a) is the claim TRUE of the code — did the old key really mismatch the declared schema, and really only bite above the 10 MB chunking threshold (i.e. is the "over 10 MB" scoping correct, or does it also affect smaller backups)? (b) IS THE TEST ABLE TO FAIL — would it have failed before the fix, and does it actually assert the wire/schema key rather than just a params-array field name? (c) Is the remaining limit (whatever genuinely still isn't fixed) stated where an operator would read it (docblock, CHANGELOG, docs/)?
Confirm the schema side yourself: find where `file_total_parts` is declared (likely `src/Schema/schema/methods-mtproto.json` and/or a wire mirror under `src/Core/`) and quote file:line. Distinguish "the method declaration" from "the bare-function/simplified-TL form" if the repo has both, since Telegram's real API has both.

### Commit 2 — `442be577` "fix(store): the store channel's two core paths threw on every single call"
Claim to verify: the store channel sent (a) `total_parts` on every `putChunk` (same defect as commit 1), and (b) `document` + `force_file` where `inputMediaDocument` declares `id:InputDocument`; AND that the VALUE type was ALSO wrong — `inputDocumentFileLocation` where plain `inputDocument` is required — so a rename-only fix would have encoded cleanly yet been REJECTED by the server.
Files: `src/Teleframe/Store/TelegramStoreChannel.php`, `tests/Store/TelegramStoreChannelWireKeyTest.php` (696 new lines), plus edits to `tests/Support/FakeStoreApi.php` and several other tests/Store files.
Verify: (a) are BOTH key defects and the value-type defect real per the schema declarations (quote file:line for each declaration); (b) does the new test distinguish the value TYPE (`inputDocument` vs `inputDocumentFileLocation`) or does it only check key strings — a test asserting only key names would NOT have caught the value-type bug, and you should say so plainly; (c) is the remaining limit stated for an operator?

## REPORT BACK (this exact structure, terse)
For EACH of the two commits: `VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED`, then bullet evidence with `file:line` for every claim. Where something does not hold, state plainly what must change (the fix), and name the severity. Where something holds, say it in one line and move on. Be specific and proportionate: a MEDIUM finding must be a real inconsistency, not a stylistic preference. A pass that invents problems is as useless as one that misses them — so do not manufacture findings, and do not soften a real one.

End with: `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by confirming the repo state and the two commits, then fan out parallel subagents for the two independent slices.

Both commits are at HEAD. Dispatching two parallel verification subagents, and doing the shared schema side myself.

CI is red on both verify jobs. Let me check whether those failures touch these two slices.
