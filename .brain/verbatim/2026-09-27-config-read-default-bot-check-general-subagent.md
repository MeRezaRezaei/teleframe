READ-ONLY verification sub-task in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`. You inherit this contract ABSOLUTELY:

1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run composer/phpunit.
2. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
3. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
4. Do NOT run the full test suite. Reason from source code.

YOUR TASK — verify claim (b): the NEW config value `teleframe.notify.transport` is GENUINELY READ by the provider, and the DEFAULT is still `bot`. This repo has a documented history of "declared, read, and unclassified"/"declared-and-ignored" config-key bugs, so a declared-but-ignored key is exactly the bug class to hunt.

Do ALL of this:

1. Read the full current `src/Laravel/NotifyServiceProvider.php` (this commit added 157 lines to it). Find the branch that reads the transport config value. Quote it with exact `file:line` numbers. Identify:
   - the exact config path read (e.g. `$config->get('teleframe.notify.transport')`)
   - the default fallback in code
   - how the three branches behave: 'bot', 'user_scope', and unknown-value
   - the seam keys read: `teleclient.notify.user_scope`, `...user_scope.peer`, `...user_scope.uploader` — confirm each is OPTIONAL (i.e. absence does not throw) and confirm each is read via a `$app->bound(...)` style check rather than an unconditional resolve.

2. Confirm the config is actually MERGED into the `teleframe` config namespace. Find where `src/Laravel/config/notify.php` gets merged (look for `mergeConfigFrom` in NotifyServiceProvider.php, and check `src/Laravel/config/teleframe.php` if it exists for a `notify` sub-key). If notify.php is merged at `teleframe.notify` and the provider reads `teleframe.notify.transport`, they match. Quote `file:line` for the merge AND the read. A mismatch would be a HIGH finding (key read but never populated).

3. VERIFY IT IS ACTUALLY CONSULTED, not declared-and-ignored. Prove the value flows:
   - the config read feeds a real construction path (quote the branch body)
   - a *different* value changes the constructed object. Identify the class/interface the two branches produce and confirm they differ.
   - Trace: does `UserScopeTransport` (src/Teleframe/Notify/UserScopeTransport.php) actually get constructed inside that branch, and does `LazyUserScope` actually wrap it? Quote `file:line`.

4. Confirm the DEFAULT is still `bot`: quote `src/Laravel/config/notify.php:69` (or wherever `transport` is) and the env var name + default. Then prove the `bot` branch is the one that runs when the value is the default. Also confirm NO OTHER file overrides the default (search the whole tree for `notify.transport` and `TELEFRAME_NOTIFY_TRANSPORT` with `git grep -n` and report every hit — if a test or a published config or the facade hardcodes it, that matters).

5. Check whether `notify.php` is published to hosts. Look at the provider's `publishes()` call — can a host's own published `config/notify.php` (or `config/teleframe.php`) SHADOW or clobber the new keys, i.e. would an existing install that already published config keep a stale file with no `transport` key and therefore get the provider's in-code default? Determine what the in-code default is when the config key is MISSING ENTIRELY (this is the real-world upgrade path and is the thing most likely to be wrong). Quote `file:line`. This is important: check whether `$config->get('teleframe.notify.transport', 'bot')` has an explicit default, or a bare `get()` that would return null and hit the "unknown value throws" branch.

REPORT BACK terse: bullet evidence with `file:line` for every claim, then a one-line verdict: GENUINELY READ + DEFAULT STILL BOT / PARTLY / NOT, plus any findings ranked LOW/MEDIUM/HIGH. Do not pad. Do not manufacture findings; do not soften real ones.

I'll verify this claim by reading the actual source.
