READ-ONLY verification pass. Repo: /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b. Report findings; change NOTHING.

## HARD CONTRACTS (absolute)
1. Do NOT modify, create, or delete ANY file. No git write commands (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This repo's standing rule: long test runs go to GitLab CI, and ANOTHER AGENT IS WORKING IN THIS TREE RIGHT NOW, so a local full run would report THEIR in-flight changes, not the code under review. Reason from source code. You MAY read test files, and MAY run a SINGLE targeted test file only if fast and read-only, e.g. `timeout -k 5 120 vendor/bin/phpunit tests/Backup/TelegramVaultUploadKeyTest.php`. Say explicitly if you skip it. NOTE: running that test file is a READ operation for review purposes but it may pick up the other agent's in-flight edits — if the tree is dirty in that path, say so and rely on source reading instead.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this same contract verbatim. If a slice is independent, dispatch it rather than doing it serially.

## TOOLING
- GitLab remote is `gitlab`. For CI: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Pipeline #265 ran at HEAD and its two `verify` jobs FAILED, so CI is NOT a green signal here — do not assume tests pass.
- A knowledge graph exists at `graphify-out/`. You may run `graphify query "<question>"` for a scoped subgraph instead of blind grepping.

## YOUR SLICE: commit cab000e9 "fix(backup): every backup over 10 MB threw, on a key the schema does not declare"
Files: `src/Teleframe/Backup/TelegramVault.php`, `tests/Backup/TelegramVaultUploadKeyTest.php` (238 new lines).

Claim under review: the backup uploader sent `total_parts` where the schema declares `file_total_parts`, and therefore **every backup over 10 MB threw**.

Verify these THREE things:

(a) IS THE CLAIM TRUE OF THE CODE? Did the old key really mismatch the declared schema, and does it really ONLY bite above the 10 MB chunking threshold — i.e. is the "over 10 MB" scoping correct, or does it also affect smaller backups? Read the pre-fix version (`git show cab000e9^:src/Teleframe/Backup/TelegramVault.php`) and the post-fix version. Find the actual chunk-size threshold constant/value in the code and quote it. Prove the key is set ONLY on the chunked branch. If a sub-10MB backup would also have thrown, or if the threshold means something different from 10 MB, say so plainly.

(b) IS THE TEST ABLE TO FAIL? Would it have failed before the fix? Does it actually assert the WIRE/SCHEMA key rather than just a params-array field name? The commit claims the test reads `TLRegistry` at RUNTIME and round-trips through the real `TLEncoder`/`TLDecoder` — verify that claim by reading the test. A test that only compares two literals proves nothing; a test that encodes real wire bytes is strong. Judge which one this actually is. If you can, falsify: does the test genuinely fail against the pre-fix code shape?

(c) IS THE REMAINING LIMIT STATED where an operator would read it? The commit's own message says "nothing here has run against live Telegram". Check whether that limit is ALSO stated in a docblock on the method/class, a CHANGELOG, or a file under `docs/` — not only in the git commit message (a commit message is not an operator-facing surface unless the repo surfaces it). Check the repo for a CHANGELOG file at all.

## SCHEMA SIDE — confirm it yourself
Find where `file_total_parts` is declared. The commit claims four sources:
- `src/Schema/schema/sources/api.tl:2758`
- `src/Schema/schema/sources/api_full.tl:2699`
- `src/Core/MTProto/TL/TLRegistry.php:135`
- `src/Schema/schema/methods-mtproto.json:33140`
Verify each and quote real file:line. Distinguish "the method declaration" (e.g. `upload.saveBigFilePart` in the methods catalog / method-form TL) from "the bare-function/simplified-TL form" if the repo has both, since Telegram's real API has both — say which one each citation is, and whether the bare-function form also uses `file_total_parts` (if the bare form used a different name, the bug's severity would depend on which form is actually encoded — check which form the runtime registry/encoder actually uses).
Also verify the claim that `TLEncoder::encodeObject()` iterates the registry's fields and looks each up BY NAME, so an undeclared key is silently dropped and the declared field is then reported missing. Quote the encoder code. Also check whether the encoder type-checks constructor args (the claim in the sibling commit is that it does NOT type-check a bare union) — relevant to how a wrong key behaves.

## REPORT BACK (terse, this structure)
Start with `VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED` for the commit as a whole, then bullet evidence with `file:line` for EVERY claim. Where something does not hold, state plainly what must change (the fix) and name the severity (LOW/MEDIUM/HIGH). Where something holds, say it in one line and move on.
Be specific and proportionate: a MEDIUM finding must be a real inconsistency, not a stylistic preference. A pass that invents problems is as useless as one that misses them — do not manufacture findings, and do not soften a real one.
End with `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by orienting on the commit and the files involved.

Tree is dirty in `AGENTS.md` and `tests/Standalone/PlainPhpLoadTest.php` (another agent's in-flight work) — not in my slice paths. Dispatching two independent sub-slices while I do (a) and (b) myself.

Now I'll do (a) and (b) myself.
