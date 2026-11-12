READ-ONLY verification sub-task in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`. You inherit this contract ABSOLUTELY:

1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run composer/phpunit.
2. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
3. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
4. Do NOT run the full test suite.

YOUR TASK — verify claim (d): the REMAINING LIMIT of this commit is stated in a place an OPERATOR would actually read, and check the config-key classification requirement.

PART 1 — the limit stated where an operator reads it.

The commit `4190089a` states this honest limit in its message: "nothing here has run against live Telegram. Every fixture is a captured reply SHAPE; ... The resolver only reaches a chat already in the account's dialog list — it deliberately does not dial `contacts.resolveUsername`, and an unresolvable chat throws naming the chat and the two fixes. An `access_hash` that goes stale surfaces as a Telegram-side `PEER_ID_INVALID`, never a misdelivery." It also found (out of slice, NOT fixed) that `TelegramVault::uploadBytes()` sends `total_parts` on `upload.saveBigFilePart` but the schema declares `file_total_parts`.

For each of those FOUR limits, find where — if anywhere — it is stated OUTSIDE the git commit message, in a place an operator would read:
   a. The config file docblock: `src/Laravel/config/notify.php` — check whether the `transport` key's docblock carries (i) the not-proven-against-live-Telegram caveat and (ii) the "only reaches a chat already in the account's dialog list / does not dial contacts.resolveUsername" limitation. Quote `file:line`.
   b. Is there a CHANGELOG in the repo? `ls`, glob for CHANGELOG*, and check whether this commit appears in it (`git show 4190089a --stat` already showed 9 files, none a CHANGELOG — confirm).
   c. `docs/` — does any doc describe the notify transport choice or the new config key? Search `docs/` for `notify`, `transport`, `user_scope`, `TELEFRAME_NOTIFY_TRANSPORT`. Quote any hit with `file:line`, and state plainly if the key is documented NOWHERE in docs/.
   d. The `TelegramVault` `total_parts` vs `file_total_parts` wire bug: is it recorded ANYWHERE a maintainer would find it — a TODO, an issue ref, a comment in `src/Teleframe/Backup/`, docs/, or a frictions/ledger file? Search the tree. If it exists ONLY in a git commit message, say so plainly. Note: the commit explicitly declined to fix it as out-of-slice.
   e. Is the live-Telegram caveat ALSO surfaced to a runtime operator — e.g. in `teleframe:doctor` output, a health check, or a console command? Search `src/Laravel/Console/` for anything notify-transport related. Quote or state "not present".

Rank the documentation gap LOW/MEDIUM/HIGH: the config docblock already carrying it would be sufficient; a limit living only in a commit message is at most MEDIUM.

PART 2 — config key classification in the registry.

Sibling commit `a94f90c7` "fix(config): two keys were declared, read, and unclassified" touched `tests/Config/ConfigKeyRegistry.php` and `tests/Config/DeclaredKeyCoverageTest.php`. Read BOTH files. Then determine whether the NEW config keys introduced by `4190089a` are properly CLASSIFIED there:
   - The new keys are: `teleframe.notify.transport` and `teleframe.notify.user_scope.dialog_limit` (env: `TELEFRAME_NOTIFY_TRANSPORT`, `TELEFRAME_NOTIFY_USER_SCOPE_DIALOG_LIMIT`).
   - Does `ConfigKeyRegistry.php` contain entries for them? Quote `file:line`.
   - What does `DeclaredKeyCoverageTest.php` actually assert? Does it FAIL on an unclassified declared key, or is it advisory/permissive? Quote the assertion with `file:line` — this is the crux: if the test only warns, a missing entry is not a hard failure.
   - Run the read-only check: `git grep -n "user_scope\|NOTIFY_TRANSPORT\|NOTIFY_USER_SCOPE" 4190089a -- tests/Config/` to see whether this commit touched the registry at all (the diffstat said it did NOT — only 9 files, none under tests/Config). Confirm and report.
   - Does the coverage test enumerate config keys from a fixture list or by scanning the real config files? If by scanning real files, then a new key WOULD be caught and the absence of registry entries would be a test FAILURE — which would matter. Determine which, definitively, with `file:line`.
   - Finally, check whether CI pipeline 265's failing `verify` job could plausibly be failing because of this: `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"` to list jobs, and if there is a trace endpoint, fetch it for the failing `verify` jobs to see the actual failure. Do NOT try to fix anything.

REPORT BACK terse: bullet evidence with `file:line` for every claim, then a one-line verdict per part (LIMIT DOCUMENTED / LIMIT ONLY IN COMMIT MESSAGE; KEYS CLASSIFIED / KEYS UNCLASSIFIED-but-test-advisory / KEYS MISSING-and-test-would-fail), plus findings ranked LOW/MEDIUM/HIGH. Do not pad. Do not manufacture findings; do not soften real ones.

I'll start with parallel reconnaissance across all five documentation locations plus the config registry files.

Key finding already: `CHANGELOG.md` exists (57 KB, modified 12:04; the commit is 12:36). Now checking whether it covers this commit.

Config docblock carries the caveats. Now reading the two registry files, the spec doc, and checking CI.
