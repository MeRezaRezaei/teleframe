READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5); they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is ONE commit plus a deliberate break-it exercise.

=== COMMIT 4190089a ===
`feat(notify): the MTProto user-scope sender is now reachable from a config value`

CLAIM: a previous commit shipped `UserScopeTransport` and an adversarial re-score found it UNREACHABLE IN ANY SHIPPED INSTALL: `grep -rn "UserScopeTransport" src/` returned exactly one hit, its own `class` line. No provider imported it, no config key selected it, and all three seams it needed were null-by-default with no production implementor anywhere — `scopeResolver` was host-only, `peerResolver` had no resolver, `uploader` had no uploader. "A class existed, a contract existed, tests constructed it against a fake, and the capability was not there."

The fix (option A, make it reachable):
 - `DialogPeerResolver` resolves a peer through `messages.getDialogs` — the same request `UserAccountScope::getDialogs()` already sends, and where Telegram actually hands out an `access_hash`, which cannot be invented offline.
 - `MtProtoDocumentUploader` mirrors `TelegramVault::uploadBytes()`'s proven 512 KiB / 10 MB part math.
 - `LazyUserScope` keeps the scope lazy: 0 resolutions until the first send.
 - Config: `teleframe.notify.transport` — `'bot'` (the SHIPPED DEFAULT, unchanged behaviour) | `'user_scope'` | unknown value THROWS — plus `teleframe.notify.user_scope.dialog_limit`. Provider seams `teleclient.notify.user_scope`, `...user_scope.peer` and `...user_scope.uploader` all win verbatim and are all optional.
 - Tests: `UserScopeTransportReachabilityTest` (11 tests), every one starting from a CONFIG VALUE with no seam bindings and ending on dialled calls: config -> container -> UserScopeTransport -> `messages.getDialogs` -> a peer carrying a real `access_hash` -> `messages.sendMessage`. Plus 16 edge tests in `PeerResolverSeamTest` covering `@username`, supergroup->`inputPeerChannel`, basic group->`inputPeerChat` with no invented hash, unknown-chat refusal, and laziness.

WHAT TO VERIFY:

1. IS THE REACHABILITY CLAIM TRUE NOW? Read the diff (`timeout 30 git show 4190089a`). Then confirm in the CURRENT source:
 - `grep -rn "UserScopeTransport" src/` now returns MORE than just the class line — identify every production reference.
 - `src/Laravel/NotifyServiceProvider.php` really calls `registerTransport($config)` and really reads `teleframe.notify.transport`.
 - The three seams are really optional and really win verbatim.
 - The config file `src/Laravel/config/notify.php` really declares the key and the DEFAULT really is `'bot'` — i.e. unchanged shipped behaviour. Check whether the default is a literal `'bot'` or whether it could be influenced by an env var that ships set to something else. This matters: the claim "the default is still bot" is only as strong as the default's provenance.
 - Trace the wiring end to end: from the config value, through the container, to the transport actually being selected at send time. Is there any step where the config says `user_scope` but something silently falls back to bot? That would be a fail-open.

2. THE THREE BREAK-IT EXERCISES you were explicitly asked to perform. These are adversarial attempts to break the reachability work. For each, read the relevant source and state what ACTUALLY happens, with file:line — not what the tests claim:
   E1. AN UNKNOWN TRANSPORT VALUE. The claim is it throws. Verify by reading the dispatch in NotifyServiceProvider (or wherever the selection happens): is there a real `throw` on an unrecognised value, or a silent `else`/fallthrough to bot? Is the error a NAMED exception with the offending value in the message (so an operator can diagnose), or a generic failure? What is the exact exception class and message?
   E2. A SCOPE THAT RESOLVES BUT HAS NO SESSION. The config selects `user_scope`, the scope resolver is bound and returns a scope object, but that scope has no usable session / no auth key. Trace what happens at send time. Does it throw a named error, or does it silently drop the notification, or return a false success? Check `LazyUserScope` specifically — laziness means the scope resolves on FIRST SEND, so a broken scope fails late, at the moment of sending, not at boot. Is that late failure VISIBLE (thrown/returned) or swallowed?
   E3. AN UPLOADER SEAM BOUND BUT THROWING. A host binds `teleclient.notify.user_scope.uploader` to an implementation that throws (or returns a failure shape). Does the send path propagate that failure to the caller, or catch it, log it, and report success? Look for a try/catch around the uploader invocation. This is a fail-open candidate: a notification that never reached Telegram but reported success.

3. IS THE TEST ABLE TO FAIL? Read tests/Notify/{UserScopeTransportReachabilityTest,PeerResolverSeamTest,ScopeSeamTest}.php. Verify the claimed counts (11 tests, 16 edge tests) by counting. For the key claim — that the tests start from a CONFIG VALUE with no seam bindings and end on dialled calls — check whether the test really goes through the config->container path or whether it constructs `UserScopeTransport` directly (which would be the same self-confirming trap the other commits were fixing: a test that proves the class works, not that it is REACHABLE). The commit claims removing `registerTransport($config)` takes the suite to 9 errors + 2 failures. Verify that the tests would genuinely depend on the provider's registration, by checking whether they resolve the transport FROM THE CONTAINER rather than instantiating it. Also check: do the tests cover the three break-it cases in (2)? If the unknown-transport throw is untested, that is a finding.

4. IS THE REMAINING LIMIT STATED WHERE AN OPERATOR WOULD READ IT? The claim is `user_scope` is opt-in and the default stays `bot`. Is that stated in docs/ and/or CHANGELOG.md and/or the config file's own comments, where a host operator choosing a transport would read it? Is the fact that the three seams are host-supplied (i.e. a host with `user_scope` and no seams gets a working-but-degraded path, or an error) documented?

REPORT BACK in exactly this structure:
- VERDICT: VERIFIED / PARTLY VERIFIED / NOT VERIFIED
- Claim 1 (now reachable from config; default still bot): holds/does not hold — file:line, including the default's provenance
- Claim 2 test able to fail: holds/does not hold — do the tests go through the CONTAINER or instantiate directly? file:line, and the test counts you actually counted
- E1 unknown transport value: what actually happens, exception class + message, file:line
- E2 scope resolves but no session: what actually happens, file:line, fail-open or not
- E3 uploader seam throws: what actually happens, file:line, fail-open or not
- Claim 3 (limit documented where an operator reads it): file:line
- What must change (if anything), precisely, with file:line

Be specific and proportionate. A MEDIUM finding must be a real inconsistency, not a stylistic preference. If a claim holds, say so briefly in one line and move on — a pass that invents problems is as useless as one that misses them. Reason from source; do not run the test suite.

I'll start by reading the commit diff and probing the current source.

Two `registerTransport` methods exist (NotifyServiceProvider and an unrelated AppServiceProvider one) — I'll verify they're distinct bindings. Dispatching the independent slices in parallel while I take the provider/wiring/E1 slice.

My slice is traced end-to-end. Collecting the parallel slices.

The docs slice's child was canceled. Re-dispatching it at full width; meanwhile I verify the highest-stakes fact myself — the default's provenance.

My slice is complete. Collecting the subagents.
