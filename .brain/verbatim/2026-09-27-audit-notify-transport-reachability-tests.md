You are an L1 sub-agent owning ONE narrow slice of a read-only source audit. You may spawn up to 3 L2 sub-agents if you find genuinely independent sub-slices; if you do, each child's prompt MUST state its level (L2), that it must do exactly the narrow thing asked and must NOT widen scope or re-plan, and MUST repeat the READ-ONLY / TIMEOUT / NEVER-ASK contract below verbatim. Overall nesting depth must stay ≤ 5.

## Repo
/home/me/Documents/projects/teleframe (git repo, branch main). Audit target commit: 4190089a4c98efa86d201ac9da29345a17ebfc2d ("feat(notify): the MTProto user-scope sender is now reachable from a config value").

## READ-ONLY CONTRACT (absolute)
- READ only. Do NOT edit, create, delete, move, or write ANY file. Do NOT write to docs/, .brain/, or anywhere else.
- Do NOT run any git command that mutates state: no `checkout`, `switch`, `restore`, `stash`, `reset`, `add`, `commit`, `clean`, `rebase`, `merge`, `pull`, `push`, `apply`.
- Do NOT run the test suite or any project command: no `vendor/bin/phpunit`, no `composer verify`, no `php artisan`, no `php bin/*`. This audit is source-reasoning only — you must NOT execute tests, even a single one.
- You share one worktree with other agents. Leave it exactly as you found it.

## TIMEOUT CONTRACT (absolute)
Every single shell command must be bounded: prefix it with `timeout -k 5 <secs> <cmd>` sized to the real expected duration (e.g. `timeout -k 5 30 git show ...`, `timeout -k 5 20 grep -rn ...`). Exit 124 is a named failure you report, never a silent retry loop.

## NEVER-ASK CONTRACT (absolute)
No human is in your loop. Never ask a question. If ambiguous, decide, state the assumption in your report, and continue.

## YOUR SLICE — the reachability test file
Target file: /home/me/Documents/projects/teleframe/tests/Notify/UserScopeTransportReachabilityTest.php
First confirm the working tree matches the target commit for this path: `timeout -k 5 30 git rev-parse HEAD` and `timeout -k 5 30 git diff --name-only 4190089a -- tests/Notify/UserScopeTransportReachabilityTest.php`; if it differs, read the content with `timeout -k 5 30 git show 4190089a:tests/Notify/UserScopeTransportReachabilityTest.php`.

The commit message CLAIMS this file contains **11 tests, each starting from config with no seam bindings**. Your job is to establish the truth from source, and to decide the central question:

**DOES EACH TEST GENUINELY DEPEND ON `NotifyServiceProvider::registerTransport($config)` HAVING RUN — i.e. would it actually fail (error or failed assertion) if that container wiring were removed?**

Deliver:
1. **Exact test inventory.** Every `public function test*` / `#[Test]` method name, in file order, with its starting line number. Count data-provider methods and count the exact number of data rows each yields (enumerate the rows). State the resulting TOTAL number of test cases PHPUnit would run, and whether that total is really 11. If it is not 11, say so plainly and explain the discrepancy.
2. **Per-test transport acquisition.** For EACH test: does it obtain the transport from the container / provider (`app(...)`, `resolve(...)`, the `TF`/`Teleframe` facade, a booted `NotifyServiceProvider`, `Notification::send`, or similar), or does it construct/inject the transport or its collaborators directly and never touch the provider? Give the `file:line` verbatim quote of the decisive line in each test. Then classify each test as: DEPENDENT ON PROVIDER WIRING / INDEPENDENT OF IT / PARTIALLY (say exactly which half).
3. **Failure-mode prediction.** For each DEPENDENT test, predict whether removing the registration would produce a PHP ERROR (e.g. unresolvable binding / `BindingResolutionException` / null property) or a FAILED ASSERTION (e.g. an assertion on the thrown exception, or on a default that is no longer right). Give the `file:line` of the assertion that would fail, or the exact resolution site that would error. This is what lets the report judge a claim of "9 errors + 2 failures".
4. **Real config repository vs stub.** Show the setUp/beforeEach and the base class: does the test load the REAL shipped config (e.g. `src/Laravel/config/notify.php` via the config repository / `mergeConfigFrom`) or a hand-rolled array stub? Quote the setup lines with `file:line`, name the base test case class and its file, and state which of the two it is. If the test overrides `teleframe.notify.transport` itself, quote that too.
5. **Adversarial coverage.** For each of the three, say PRESENT (with test name + `file:line` quote of the assertion) or ABSENT, and if absent say what the test does instead:
   (a) an UNKNOWN / unsupported `teleframe.notify.transport` value — is there a test asserting a throw, and does it assert the exception class/message?
   (b) an UNUSABLE scope / auth key — a scope whose auth key cannot be used (e.g. dial fails, `getSession()` throws, or the scope is not a user scope). Is there a test for it, and does it assert the error surfaces?
   (c) a THROWING / FAILING uploader (or peer resolver) — a test double that throws. Is there a test proving the failure propagates rather than being swallowed, and does it also prove laziness (nothing constructed until first send)?
6. **Laziness assertion.** Is the "LazyUserScope stays lazy until first send" claim actually asserted by a test here? Quote the assertion (`file:line`) or state it is unasserted.

## OUTPUT FORMAT (markdown, no preamble)
1. `## Test inventory` — table: # / method name / line / data rows.
2. `## Transport acquisition per test` — table: method / line / mechanism (quote) / classification.
3. `## Predicted failure modes` — table: method / error-or-failure / evidence `file:line`.
4. `## Config source` — real vs stub, with quotes.
5. `## Adversarial coverage` — (a)/(b)/(c) verdict each with quotes.
6. `## Laziness` — asserted or not, with quotes.
7. `## Assumptions` — decisions you made yourself.
Substantive inconsistencies only. No style opinions.
