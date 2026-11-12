READ-ONLY verification pass. Repo: /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b. Report findings; change NOTHING.

## HARD CONTRACTS (absolute)
1. Do NOT modify, create, or delete ANY file. No git write commands (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This repo's standing rule: long test runs go to GitLab CI, and ANOTHER AGENT IS WORKING IN THIS TREE RIGHT NOW, so a local full run would report THEIR in-flight changes, not the code under review. Reason from source code. You MAY read test files, and MAY run a SINGLE targeted test file only if fast and read-only, e.g. `timeout -k 5 120 vendor/bin/phpunit tests/Store/TelegramStoreChannelWireKeyTest.php`. Say explicitly if you skip it. NOTE: running that test file is a READ operation for review purposes but it may pick up the other agent's in-flight edits — if the tree is dirty in that path, say so and rely on source reading instead.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this same contract verbatim. If a slice is independent, dispatch it rather than doing it serially.

## TOOLING
- GitLab remote is `gitlab`. For CI: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Pipeline #265 ran at HEAD and its two `verify` jobs FAILED, so CI is NOT a green signal here — do not assume tests pass.
- A knowledge graph exists at `graphify-out/`. You may run `graphify query "<question>"` for a scoped subgraph instead of blind grepping.

## YOUR SLICE: commit 442be577 "fix(store): the store channel's two core paths threw on every single call"
Files: `src/Teleframe/Store/TelegramStoreChannel.php`, `tests/Store/TelegramStoreChannelWireKeyTest.php` (696 new lines), plus edits to `tests/Support/FakeStoreApi.php`, `tests/Store/ColdCopyConfigWiringTest.php`, `tests/Store/ColdCopyPublishDeleteTest.php`, `tests/Store/StoreServiceReclaimTest.php`, `tests/Store/StoreServiceReferenceTest.php`, `tests/Store/TelegramStoreChannelReferenceTest.php`.

Claim under review: the store channel sent (a) `total_parts` on every `putChunk` (the same defect as sibling commit cab000e9), and (b) `document` + `force_file` where `inputMediaDocument` declares `id:InputDocument`; AND that the VALUE TYPE was ALSO wrong — an `inputDocumentFileLocation` where a plain `inputDocument` is required — so a rename-only fix would have encoded cleanly yet been REJECTED by the server.

Verify:

(a) ARE BOTH KEY DEFECTS AND THE VALUE-TYPE DEFECT REAL per the schema declarations? Quote real file:line for each declaration. Check ALL FOUR claimed citations, correcting any that do not exist:
  - `inputMediaDocument#a8763ab5 flags:# spoiler:flags.2?true id:InputDocument` at `src/Schema/schema/sources/api.tl:37` and `api_full.tl:37` and the live runtime registry
  - `inputDocument` at `api.tl:547`
  - `inputDocumentFileLocation` at `api.tl:64`
  - `upload.saveBigFilePart#de7b673d` declares `file_total_parts` at `api.tl:2758`, `api_full.tl:2699`, `src/Core/MTProto/TL/TLRegistry.php:135`
  Read the PRE-fix version of the source with `git show 442be577^:src/Teleframe/Store/TelegramStoreChannel.php` to confirm the old keys/values were really what the commit says. Also verify the commit's causal story: is `force_file` really `inputMediaUploadedDocument` flags.4 (the shape the adjacent `sendDocument` at :336 uses), i.e. a copy-paste from the uploaded-document shape? And is the by-reference path really the one that was broken? Note the commit says the broken lines were at 451-455 pre-fix — confirm the method and path.

(b) DOES THE NEW TEST DISTINGUISH THE VALUE TYPE (`inputDocument` vs `inputDocumentFileLocation`), or does it only check key strings? THIS IS THE CRITICAL QUESTION. The commit claims "the value-type half is its own falsification test: the suite proves a rename-only fix would have passed." Verify that claim by reading the test. If the test only asserts key names, then it would NOT have caught the value-type bug, and you should say that plainly as a finding. If it DOES assert the value type (e.g. by round-tripping through the real `TLEncoder` and checking the decoded constructor, or by asserting the constructor id / value explicitly), then confirm that with file:line. Also judge whether the test's structure is "encode BEFORE you audit" or is literal-vs-literal (which only proves the test agrees with itself).

(c) IS THE REMAINING LIMIT STATED FOR AN OPERATOR? The commit reports-but-does-not-fix: `MediaReference::fromIndexRow` accepts any `media_type` from the DB and `tf_store_media.media_type` is a free-form `string(32)`, so a `photo` row would publish as `inputMediaDocument` and be rejected; nothing writes `photo` today so it is a latent trap. Verify that claim against the code and the migration. Then check whether that limit is stated where an OPERATOR would read it (docblock on the class/method, CHANGELOG, or a file under `docs/`) — not only in the git commit message. Check whether the repo has a CHANGELOG at all.

## ALSO
- Verify the claim that the two OTHER `total_parts` keys in the file are legitimate (internal hand-off params via `ResilientCall` / `dispatchResilient`, read back positionally, never encoded) and that renaming them would have broken the hand-off. Trace `ResilientCall::__invoke`.
- Check `tests/Support/FakeStoreApi.php` was made tolerant BOTH ways (not switched to the new shape) and that this does not weaken any other test's assertions.
- Sanity-check the other 5 edited test files: do the edits just follow the key rename, or do any of them weaken an assertion (e.g. a test relaxed to stop asserting the key at all)?

## REPORT BACK (terse, this structure)
Start with `VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED` for the commit as a whole, then bullet evidence with `file:line` for EVERY claim. Where something does not hold, state plainly what must change (the fix) and name the severity (LOW/MEDIUM/HIGH). Where something holds, say it in one line and move on.
Be specific and proportionate: a MEDIUM finding must be a real inconsistency, not a stylistic preference. A pass that invents problems is as useless as one that misses them — do not manufacture findings, and do not soften a real one.
End with `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by orienting on the commit and schema, then fan out independent slices in parallel.

Tree is dirty in `AGENTS.md` + `tests/Standalone/PlainPhpLoadTest.php` (not in `src/Teleframe/Store` or `tests/Store`). Dispatching 4 independent read-only slices in parallel.
