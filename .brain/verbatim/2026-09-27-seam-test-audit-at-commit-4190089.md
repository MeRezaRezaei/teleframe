You are an L1 sub-agent owning ONE narrow slice of a read-only source audit. You may spawn up to 3 L2 sub-agents if you find genuinely independent sub-slices; if you do, each child's prompt MUST state its level (L2), that it must do exactly the narrow thing asked and must NOT widen scope or re-plan, and MUST repeat the READ-ONLY / TIMEOUT / NEVER-ASK contract below verbatim. Overall nesting depth must stay ≤ 5.

## Repo
/home/me/Documents/projects/teleframe (git repo, branch main). Audit target commit: 4190089a4c98efa86d201ac9da29345a17ebfc2d ("feat(notify): the MTProto user-scope sender is now reachable from a config value").

## READ-ONLY CONTRACT (absolute)
- READ only. Do NOT edit, create, delete, move, or write ANY file. Do NOT write to docs/, .brain/, or anywhere else.
- Do NOT run any git command that mutates state: no `checkout`, `switch`, `restore`, `stash`, `reset`, `add`, `commit`, `clean`, `rebase`, `merge`, `pull`, `push`, `apply`.
- Do NOT run the test suite or any project command: no `vendor/bin/phpunit`, no `composer verify`, no `php artisan`, no `php bin/*`. Source-reasoning only — do NOT execute tests.
- You share one worktree with other agents. Leave it exactly as you found it.

## TIMEOUT CONTRACT (absolute)
Every single shell command must be bounded: prefix it with `timeout -k 5 <secs> <cmd>` sized to the real expected duration. Exit 124 is a named failure you report, never a silent retry loop.

## NEVER-ASK CONTRACT (absolute)
No human is in your loop. Never ask a question. If ambiguous, decide, state the assumption, continue.

## YOUR SLICE — the seam tests and their fake
Read these files (first confirm the working tree matches the target commit: `timeout -k 5 30 git rev-parse HEAD` and `timeout -k 5 30 git diff --name-only 4190089a -- tests/Notify/ src/Laravel/NotifyServiceProvider.php`; if a path differs, read it with `timeout -k 5 30 git show 4190089a:<path>`):

1. /home/me/Documents/projects/teleframe/tests/Notify/PeerResolverSeamTest.php — the commit message claims **16 peer-resolver seam tests**. Verify the real count (test methods + data-provider rows) and whether 16 is accurate.
2. /home/me/Documents/projects/teleframe/tests/Notify/ScopeSeamTest.php
3. /home/me/Documents/projects/teleframe/tests/Notify/FakeScopeDialer.php
4. Also list what else is in /home/me/Documents/projects/teleframe/tests/Notify/ (a plain `ls`, no more) so the report knows the full neighbourhood of the new tests.

Deliver, with VERBATIM `file:line` quotes (copy the exact source line text after the line number) for every claim:
1. **Test inventory** for each test file: every test method name in file order with its starting line, plus data-provider methods and the exact number of rows each yields, and the total case count. Say plainly whether the "16" claim holds.
2. **Do these seam tests depend on `NotifyServiceProvider::registerTransport($config)`?** For each test file, state whether the tests exercise the provider's transport registration at all, or whether they bypass it entirely by binding/injecting the seams (`teleclient.notify.user_scope`, `teleclient.notify.user_scope.peer`, `teleclient.notify.user_scope.uploader`) directly into the container. Quote the decisive setup line(s). This is the decisive finding: if the seam tests bypass the provider, then they are NOT evidence that the config→transport wiring is reachable.
3. **What they actually cover**: what `ScopeSeamTest` asserts about scope binding and send behaviour; what `PeerResolverSeamTest` asserts about the peer resolver. Quote the key assertions with `file:line`.
4. **`FakeScopeDialer`**: what it fakes, what it records, and whether it lets a test assert laziness (i.e. that no dial happens until the first send) or that a dial failure surfaces. Quote the decisive lines. Note any test that uses it to prove a failure propagates.
5. **Shared base class**: which test-case base class(es) do these files extend, and where does it live? Does the base load the REAL shipped config (`src/Laravel/config/notify.php`) or a stub array? Quote the setup.

## OUTPUT FORMAT (markdown, no preamble)
1. `## Inventory` — table: file / method / line / provider rows / total.
2. `## Provider dependence` — table: file / bypasses provider? / evidence quote.
3. `## Coverage` — bullets with quotes.
4. `## FakeScopeDialer` — what it proves, with quotes.
5. `## Test base class` — real config vs stub, with quotes.
6. `## Assumptions` — decisions you made yourself.
Substantive inconsistencies only. No style opinions.
