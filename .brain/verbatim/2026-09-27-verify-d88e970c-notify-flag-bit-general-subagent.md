You are doing a READ-ONLY verification pass in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`, HEAD = c536d77b. Report findings; change nothing.

## HARD CONTRACTS (you inherit these absolutely)
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. This project's standing rule is that long test runs go to GitLab CI, and another agent is working in this tree right now, so a local full run would report THEIR in-flight changes rather than the code under review. Reason from source code. You MAY read test files, and MAY run a single targeted test file only if it is fast and read-only; say explicitly if you skip.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
5. You MAY spawn your own parallel subagents (depth <= 5) for independent sub-slices, and they inherit this same contract verbatim.

## TOOLING
- GitLab remote is `gitlab`. For CI: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Pipeline #265 ran at HEAD and both `verify` jobs FAILED — do not assume green.
- A knowledge graph exists at `graphify-out/`; `graphify query "<question>"` gives a scoped subgraph instead of blind grepping.

## YOUR SLICE: commit `d88e970c` "fix(notify): forum-topic notifications were landing in General, silently"
Claim to verify: `messages.sendMessage` was being sent with the key `reply_to_msg_id` where the schema declares `reply_to:flags.0?InputReplyTo`; the key was therefore **silently dropped with flags=0 and no exception**, so forum-topic notifications landed in the General topic.
Files: `src/Teleframe/Notify/UserScopeTransport.php` (the fix), `tests/Notify/UserScopeTopicWireTest.php` (406 new lines), plus small edits to `tests/Notify/UserScopeSenderTest.php` and `tests/Notify/UserScopeTransportReachabilityTest.php`.

**THE SPECIFIC QUESTION YOU MUST ANSWER (this is the crux of the task):** does any test prove the FLAG BIT is actually set **on the wire** (i.e. that the serialised bytes carry `flags` with bit 0 set, and an `InputReplyTo` value), or do the tests only assert that a field NAME is present in a params ARRAY? A test that only checks the params array cannot distinguish a correctly-set flag bit from a dropped key, which is precisely the failure mode being fixed. Look hard at what the test actually asserts: does it encode through the real TL codec, or does it inspect an array? Does it assert the `flags` integer value explicitly, or merely that `reply_to`/`reply_to_msg_id` appears somewhere? Trace the fix in `UserScopeTransport.php` to see how the key is now set and whether the codec applies `flags.0?`.

Also verify: (a) is the "silently dropped, no exception" claim TRUE of the pre-fix code — i.e. does this repo's encoder actually ignore unknown params keys rather than throwing? Prove it from the codec source (`src/Core/MTProto/TL/` or similar) with file:line. (b) is the defect scope correctly described (are there OTHER methods in the codebase that still send `reply_to_msg_id` or similar non-declared keys on this path?). (c) is the remaining limit stated where an operator would read it?

## REPORT BACK (this exact structure, terse)
`d88e970c: VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED`, then bullet evidence with `file:line` for every claim. Give a clear, unambiguous direct answer to the crux question (flag bit proven on the wire, vs field name only in a params array). Where something does not hold, state plainly what must change. Where it holds, one line and move on. Be specific and proportionate — a MEDIUM finding must be a real inconsistency, not a stylistic preference. Do not manufacture findings; do not soften real ones.

End with: `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by orienting on the commit and the files in question.

Let me read the crux directly while fanning out independent sub-slices.

Now the crux — the new test file, read in full myself.

The test reads stronger than the claim requires — but I need to verify the codec and the surrounding facts. Fanning out independent slices in parallel.
