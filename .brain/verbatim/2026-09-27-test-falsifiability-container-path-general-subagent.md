READ-ONLY verification sub-task in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`. You inherit this contract ABSOLUTELY:

1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run composer, and do NOT run the full phpunit suite.
2. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
3. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.

YOUR TASK — verify claim (c): the new test `tests/Notify/UserScopeTransportReachabilityTest.php` is ABLE TO FAIL, and proves reachability THROUGH THE REAL CONTAINER/PROVIDER rather than by instantiating classes directly. A test that constructs the class itself proves nothing about install reachability.

Do ALL of this:

1. Read `tests/Notify/UserScopeTransportReachabilityTest.php` in full (362 lines). For EACH test method, report:
   - the test name
   - does it start from a CONFIG VALUE (e.g. `config(['teleframe.notify.transport' => 'user_scope'])` or equivalent) or does it construct `new UserScopeTransport(...)` / `new LazyUserScope(...)` directly?
   - what does it assert at the end (dialled calls? peer with access_hash? reply_to_msg_id?)
   Classify each test as CONFIG-PATH or DIRECT-CONSTRUCT.

2. Determine HOW the container is built in these tests. Quote `file:line` for:
   - how the Laravel container/app instance is created
   - whether `NotifyServiceProvider` is actually REGISTERED (`$app->register(...)` or via a testbench/TestCase base)
   - whether the config file is actually LOADED (so the key has its real default), or whether the test hand-injects config
   - whether the config is loaded from the real `src/Laravel/config/notify.php` or from a test fixture/array

3. THE KEY QUESTION — would the test have failed BEFORE the fix? Reason it through, do not guess:
   - At commit `4190089a^`, `src/Laravel/NotifyServiceProvider.php` had no `registerTransport($config)` call and no `transport` config key. Verify with `git show 4190089a^:src/Laravel/NotifyServiceProvider.php` (grep it for `transport`, `UserScopeTransport`, `user_scope`).
   - Also verify `src/Laravel/config/notify.php` at the parent: `git cat-file -e 4190089a^:src/Laravel/config/notify.php && echo EXISTS || echo MISSING` and if it exists, `git show 4190089a^:src/Laravel/config/notify.php | grep -n "transport"`.
   - Therefore: with the provider's `registerTransport` removed, would resolving `NotificationTransportContract` from the container fail? Is the CONTRACT binding itself a product of this commit (i.e. did the test depend on a binding that only exists because of this commit)? If the contract was already bound at the parent to something else, the "9 errors + 2 failures" claim in the commit message needs checking.
   - Distinguish tests that would fail for the RIGHT reason (missing wiring) from tests that would fail for an INCIDENTAL reason (e.g. missing class, syntax error, wrong fixture).

4. Look for ways the test could be VACUOUS or self-fulfilling:
   - Does any test assert only that no exception was thrown, without asserting the dialled methods?
   - Is any assertion wrapped in a try/catch that swallows failure, or a `markTestSkipped` that could silently skip?
   - Do the fake/double classes (`tests/Notify/FakeScopeDialer.php`, and whatever fake dialer/transport the test uses) record calls, and are those records actually asserted? Quote the assertion lines.
   - Does the test read the transport out of the container by the CONTRACT interface name, or by the concrete class name (concrete = weaker proof of reachability)?

5. Also briefly read `tests/Notify/ScopeSeamTest.php` and `tests/Notify/PeerResolverSeamTest.php`: for each, state whether it is a CONFIG-PATH test or a DIRECT-CONSTRUCT test, and whether it proves install reachability or only proves the class behaves correctly when hand-fed collaborators. One line each is enough.

REPORT BACK terse: bullet evidence with `file:line` for every claim, then a one-line verdict: FALSIFIABLE + CONTAINER-PROVEN / FALSIFIABLE-BUT-DIRECT-ONLY / NOT FALSIFIABLE, plus any findings ranked LOW/MEDIUM/HIGH. Do not pad. Do not manufacture findings; do not soften real ones.

I'll start by reading the test file and the provider in parallel.
