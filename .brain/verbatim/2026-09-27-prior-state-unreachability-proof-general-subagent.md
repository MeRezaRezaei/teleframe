READ-ONLY verification sub-task in the PHP repo at /home/me/Documents/projects/teleframe, branch `main`. You inherit this contract ABSOLUTELY:

1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run composer/phpunit/composer verify.
2. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable failure, never a silent retry.
3. Never ask a question you can answer yourself by reading code, docs, or git history. Decide and state your reasoning.
4. Do NOT run the full test suite. Reason from source code. Do not modify anything.

YOUR TASK — verify claim (a): the MTProto user-scope notify sender (`UserScopeTransport`, in src/Teleframe/Notify/) was genuinely UNREACHABLE in any shipped install at the PARENT commit of `4190089a`. An overstatement of "unreachable" is itself a finding.

Do ALL of this:

1. `git show 4190089a^:src/Laravel/NotifyServiceProvider.php` — read the WHOLE parent version. Confirm whether ANY branch, env read, config read, `class_exists` check, `app->bind`, `singleton`, or conditional selected or even mentioned `UserScopeTransport` (or the class it implements, `NotificationTransportContract`, or any string like 'user_scope'). Report exact line numbers if found.

2. Prove the "unreachable" claim exhaustively at the parent commit. Use `git grep <pattern> 4190089a^ -- src/` for each of these and report the FULL hit list (or "zero hits") for each:
   - `UserScopeTransport`
   - `user_scope`
   - `USER_SCOPE`
   - `NotificationTransportContract`
   - `ScopeResolver`
   - `PeerResolver`
   - `DocumentUploader`
   Be precise: which files hit, which lines, and whether each hit is a *declaration* only or a *production wiring* (import/bind/branch that actually constructs and uses it).

3. Check for an OBSCURE reachability path a commit message might have missed. Specifically inspect the parent commit for:
   - Any `app->bind`/`singleton`/`when`/`resolving`/`extend` whose factory references the transport class or its contract.
   - Any config file at the parent (`git show 4190089a^:src/Laravel/config/notify.php` — note: verify whether this file EXISTED at the parent, e.g. `git cat-file -e 4190089a^:src/Laravel/config/notify.php && echo EXISTS || echo MISSING`) that has any key/env var that could select the user-scope path.
   - Any other provider in `src/Laravel/*ServiceProvider.php` at the parent that references the transport, its contract, or the string 'user_scope' / 'mtproto'.
   - `src/Teleframe/Notify/` directory listing at the parent: `git ls-tree -r --name-only 4190089a^ -- src/Teleframe/Notify/`.
   - Whether `LazyUserScope`, `DialogPeerResolver`, `MtProtoDocumentUploader` existed at the parent (they were added by this commit — verify: `git cat-file -e 4190089a^:src/Teleframe/Notify/LazyUserScope.php` etc).

4. Conclude: was it TRULY unreachable (zero production wiring path), or is there any however-obscure env/config/host-code path? If you find ANY path, that is a MEDIUM/HIGH finding — quote it with `file:line`.

5. Also sanity-check the commit message's own factual claim: it says "207 insertions, 0 deletions" in the body, but the actual diffstat is "9 files changed, 1881 insertions". Report the actual numbers and whether the commit-message body understates its own diffstat. Also confirm the commit is pure-addition (no deletions) and that no EXISTING file was modified except NotifyServiceProvider.php (which it says gained 157 lines) — run `git show 4190089a --numstat`.

REPORT BACK terse: bullet evidence with `file:line` or `git show` anchors for every claim, then a one-line verdict: TRULY UNREACHABLE / PARTIALLY REACHABLE / REACHABLE, plus any findings ranked. Do not pad. Do not manufacture findings.

I'll verify this systematically with read-only git commands.
