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

## YOUR SLICE: commit `4190089a` "feat(notify): the MTProto user-scope sender is now reachable from a config value"
Claim to verify: the MTProto user-scope notify sender was previously **unreachable in any shipped install**; it is now reachable from a config value **with the default still `bot`**.
Files: `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/config/notify.php` (new config file), `src/Teleframe/Notify/DialogPeerResolver.php`, `src/Teleframe/Notify/LazyUserScope.php`, `src/Teleframe/Notify/MtProtoDocumentUploader.php`, and tests `tests/Notify/UserScopeTransportReachabilityTest.php`, `tests/Notify/ScopeSeamTest.php`, `tests/Notify/PeerResolverSeamTest.php`, `tests/Notify/FakeScopeDialer.php`.

Verify:
(a) Was it genuinely UNREACHABLE before? Prove the prior state from the parent commit (`git show 4190089a^:src/Laravel/NotifyServiceProvider.php` and the like) — was there any env/config path, however obscure, that selected the MTProto user-scope sender? An overstatement of "unreachable" is a finding.
(b) Is the new config value genuinely read, and is the DEFAULT still `bot`? Quote the config file default (`file:line`) and the branch in the provider that reads it. Confirm the value is actually consulted (not declared-and-ignored — note this repo has a history of exactly that class of bug).
(c) Is the TEST able to fail? Would `UserScopeTransportReachabilityTest` have failed before the fix, and does it prove reachability through the real container/provider rather than by instantiating classes directly? A test that constructs the class itself proves nothing about install reachability.
(d) Is the remaining limit stated where an operator would read it (config docblock, CHANGELOG, docs/)?
Also relevant context: a sibling commit `a94f90c7` "fix(config): two keys were declared, read, and unclassified" touched `tests/Config/ConfigKeyRegistry.php` and `tests/Config/DeclaredKeyCoverageTest.php`. Check whether the NEW config keys introduced by `4190089a` are properly CLASSIFIED in that registry (i.e. no new unclassified config key was added by this commit). Quote `file:line`.

## REPORT BACK (this exact structure, terse)
`4190089a: VERIFIED` / `PARTLY VERIFIED` / `NOT VERIFIED`, then bullet evidence with `file:line` for every claim. Where something does not hold, state plainly what must change. Where it holds, one line and move on. Be specific and proportionate — a MEDIUM finding must be a real inconsistency, not a stylistic preference. Do not manufacture findings; do not soften real ones.

End with: `CHECKS SKIPPED:` listing anything you could not verify and why.

I'll start by examining the commit and its parent state.

Now let me fan out the independent sub-slices in parallel while I do my own grounding checks.
