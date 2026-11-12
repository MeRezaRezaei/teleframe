READ-ONLY ADVERSARIAL AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. No git command that writes (no add/commit/checkout/stash/restore/reset/apply). Allowed: `git show`, `git diff`, `git log`, `grep`, `read`, `ls`, `find`.
2. Do NOT run the full `vendor/bin/phpunit`, do NOT run `composer verify`. The tree is DIRTY (two other agents are working in it) so a test run reports their noise. Reason from source; read test bodies. If you want to check a single test file's logic, read it — don't execute it.
3. EVERY command must be bounded: `timeout -k 5 <seconds>`. Exit 124 is a named reportable failure, not a retry.
4. Never ask a question you can answer by reading code.
5. You MAY spawn your own subagents (depth up to 5) and MUST wait for and collect all of them.

YOUR SLICE: is a capability CLAIMED reachable ACTUALLY reachable, and can it be broken?

Commit 4190089a "feat(notify): the MTProto user-scope sender is now reachable from a config value"
  Background claim: a previous commit shipped `UserScopeTransport` but an adversarial pass found it unreachable in ANY shipped install — `grep -rn "UserScopeTransport" src/` returned exactly one hit (its own `class` line). No provider imported it, no config key selected it, and all three seams were null-by-default with no production implementor: `scopeResolver` (host-only), `peerResolver` (none), `uploader` (none).
  What the commit claims it did:
  - Added `DialogPeerResolver` (resolves a peer through `messages.getDialogs`, same request `UserAccountScope::getDialogs()` already sends, where Telegram actually hands out an `access_hash` which "cannot be invented offline").
  - Added `MtProtoDocumentUploader` mirroring `TelegramVault::uploadBytes()`'s 512 KiB / 10 MB part math.
  - Added `LazyUserScope` so the scope stays lazy (0 resolutions until first send).
  - Config key `teleframe.notify.transport` with values `'bot'` (the SHIPPED DEFAULT, unchanged behaviour) | `'user_scope'` | unknown value THROWS. Plus `teleframe.notify.user_scope.dialog_limit`. Provider seams `teleclient.notify.user_scope`, `...user_scope.peer`, `...user_scope.uploader` all win verbatim and all optional.
  - The test `UserScopeTransportReachabilityTest` claims 11 tests, every one starting from a CONFIG VALUE with no seam bindings and ending on dialled calls: config → container → UserScopeTransport → messages.getDialogs → a peer carrying a real access_hash → messages.sendMessage.
  Inspect with: `git show 4190089a`

VERIFY, adversarially:
1. Does the reachability test genuinely START FROM CONFIG and END ON A REAL CALL? Trace it: does it read the config array/`config('teleframe.notify.transport')`, resolve through the real service provider / container, and end at a real `call()` on a real client? Or does it construct `UserScopeTransport` by hand and inject fakes (which would be a test that proves the class works but not that the WIRING reaches it)? A test that news up the class directly does NOT prove reachability. Be specific with file:line.
2. Verify the DEFAULT is still `bot`. Read `src/Laravel/config/teleframe.php` (or wherever the published config lives) for the actual default value of `teleframe.notify.transport`. If the shipped default is anything other than `bot`, an existing host silently changed behaviour — that is a HIGH finding. Also check `config('teleframe.notify.transport')` handling when the key is ABSENT entirely (a host with an old published config file that predates this key) — does it default to bot or blow up or silently select user_scope?
3. Try to BREAK it, by reading the code paths for each of these and reporting what actually happens (throw / silent no-op / silent wrong behaviour):
   a. an unconfigured transport (e.g. the client is not an MTProto client at all — a Bot API client, or no client bound);
   b. an unknown driver string in `teleframe.notify.transport` — does it really THROW, or does it fall through to a default silently? Find the exact branch;
   c. a scope that RESOLVES but has no session (a `UserAccountScope` whose `getSession()` returns null / throws) — does the lazy wrapper fail open (silently drop the notification) or closed?
   d. an uploader seam that IS bound but THROWS mid-upload — is the exception swallowed? A swallowed failure here means a notification silently vanishes. Trace the catch blocks.
4. Laziness: verify `LazyUserScope` really performs 0 peer resolutions until the first send, and that this is asserted. Also check for a caching bug: does a FAILED resolution get cached, so every later send reuses the failure? That's a real bug class.
5. Check the seams' precedence: if a host binds `teleclient.notify.user_scope` but NOT `.peer`/`.uploader`, do the defaults still get used, or does binding one seam disable the others? Grep the provider and the resolution order.

REPORT FORMAT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (quoted real lines) — what must change.
- One-line verdict: is the commit true to its message, and is the capability GENUINELY reachable in a shipped install?
- For each of the four break attempts (3a-3d) plus laziness and seam precedence: one line, fail-closed or fail-open, with file:line.
- Name the strongest falsification you tried and its outcome. If an area is clean, say so and name what you tried.

I'll start by examining the commit and the surrounding code.

Let me read the key files and dispatch parallel subagents for breadth.

Now the reachability test and the new classes.

Now let me read the remaining new classes and dispatch parallel subagents for independent areas.

Core files read. Now dispatching parallel subagents for independent areas while I verify the most critical seam myself.
