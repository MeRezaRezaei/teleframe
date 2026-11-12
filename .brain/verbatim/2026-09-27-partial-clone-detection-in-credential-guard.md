Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it, especially the `bin/scan-credentials.php` paragraph (it documents the guard's exit codes) and the credential rules. Never print, echo, log, or commit a credential value.

## Context: you are continuing a security fix, not starting one
Two commits just landed, and your slice is the one thing they deliberately did NOT do:
- `164883cb` — `.gitlab-ci.yml` got `GIT_DEPTH: "0"`, because a depth-20 clone meant the guard scanned a truncated object set while printing `history depth all reachable from all`. Pipeline #206's credential-guard job was GREEN while a live Telegram session sat 84 commits back.
- `d8afe6cd` — the guard itself now has a three-state object-set verdict: COMPLETE (with a commit count), TRUNCATED (with the boundary commit), UNKNOWN (no git at all), exiting `3 = scan incomplete`. Proven on real repositories: a `--depth 20` clone reports TRUNCATED and exits 3 with 0 receipts; the SAME clone after `git fetch --unshallow` reports COMPLETE 478/478 and exits 0 with both.

Read both with `git show` before you start, and read the current state of `bin/scan-credentials.php` and `tests/Credentials/TruncatedObjectSetTest.php`.

## YOUR SLICE: the truncation the guard still cannot see — a PARTIAL clone
You own EXACTLY: `bin/scan-credentials.php`, `tests/Credentials/` (existing files are yours to edit), ONE new date-prefixed file in `docs/superpowers/specs/`.
DO NOT touch `.gitlab-ci.yml`, `src/`, `composer.json`, `docs/`, `CHANGELOG.md`, or any other test directory. DO NOT `git add -A`. DO NOT commit. DO NOT push. You MAY run `php bin/scan-credentials.php` freely and make real clones under `/tmp/codeg-acp/...` (pre-approved) — and you MUST delete any temp clone afterwards, because a shallow/partial clone of this remote carries the receipted exposure blobs. That is not paranoia; the previous agent did exactly that and said so.

## The gap
`d8afe6cd` detects a SHALLOW clone via `.git/shallow` and `--is-shallow-repository`. A **partial** clone is a different truncation: `git clone --filter=blob:none` (also `--filter=tree:0`, `--sparse`, or `--no-checkout` in some configurations) fetches all commits but LAZILY fetches blobs. A guard that walks history and reads blob contents will either:
- silently read a blob that happens to be fetched (fine), or
- **fail to read one and conclude there is nothing there** — which is the dangerous case: a missing object reported as an absence of a finding.

The previous agent could not construct such a clone under the suite's `GIT_CONFIG_GLOBAL=/dev/null` isolation and named it as a follow-up rather than shipping it untested. Your job is to find out whether it is constructible, and then either close the hole or prove it does not exist — with evidence, in both directions.

## The goal
1. **Establish the facts.** Can a partial clone of this remote be made? What does `git rev-list --all --objects` report? What does a blob read do when the object is a promisor? Reproduce the exact failure mode you are defending against, or prove it cannot occur here — and say which, with the commands.
2. **Detect it, using the guard's existing three-state pattern.** A repository with a promisor/partial config (`extensions.partialClone` in `.git/config`, or `remote.*.promisor`) is TRUNCATED in the same sense a shallow one is: not every object the scan needs is present. It must produce the same INCOMPLETE verdict, the same exit `3`, and the same refusal to print `clean`/`PASS with`. Reuse the state machine `d8afe6cd` built; do not add a parallel one.
3. **A finding must still exit 1** even when the object set is partial. That rule exists because the old ordering turned "shallow clone containing a live credential" into "exit 3, nothing found" — the worst possible inversion. Do not regress it.
4. **Never report coverage you do not have**, in every branch. The coverage lines must carry the real state, and a number where one is computable.
5. **Test it in real repositories**, following the pattern already in `tests/Credentials/TruncatedObjectSetTest.php` and its `shallowClone()` helper — which deliberately THROWS if the clone it made is not actually shallow, so a silently-ignored clone flag cannot build a broken control. That helper is the pattern to copy: a test that cannot tell a broken setup from a passing one is worthless.
6. **Keep the two-receipt ratchet untouched.** `tests/Credentials/RepositoryGuardTest.php` asserts two receipted exposures print on every run. `.gitlab-ci.yml` now fetches full history so it passes on its merits. If your change makes its environment assumptions wrong, fix the ENVIRONMENT or report it — never the assertion.

## Definition of done (run these, report the output)
1. `php -l bin/scan-credentials.php` clean.
2. `php bin/scan-credentials.php` on the full local clone → exit 0, clean, coverage line TRUE, both receipts printed.
3. A partial clone (or a proven-impossible report with the commands that prove it) → the correct verdict, with the output pasted.
4. `vendor/bin/phpunit tests/Credentials/` green.
5. `vendor/bin/phpstan analyse --level=5 bin/scan-credentials.php` → `[OK] No errors` (note that `bin/` is outside phpstan's configured `paths: [src]`, so analyse it explicitly).
6. **Falsify**: neuter your new detection and show the partial clone returns to claiming full coverage. Paste both. Also show the full clone is NOT over-triggered.
7. Confirm every temp clone is deleted (`ls /tmp/codeg-acp/` and state it).

If partial clones turn out to be impossible to construct in this environment AND you cannot prove the hole is closed by construction, say exactly that — an honest "not proven, here is what would be needed" is far more useful here than a confident green.

Report concisely: the facts you established, the change, the exit-code behaviour in each state, both clone outputs, the falsification result, and what remains unproven.

I'll start by reading the required context.

Now let me establish the facts. Can a partial clone be constructed at all?

A partial clone **is** constructible. Now the critical question — what does a blob read do when the promisor object is absent?

**The failure mode is real and reproducible.** Now — what does the guard actually *do* with it?

**The hole is proven, in exactly the dangerous shape.** Let me nail the exact mechanics before writing the fix.

The failure mode is **proven and dangerous**: same repo, three object sets — full → exit 1 FAIL; partial+live remote → exit 1 FAIL; **partial+dead remote → exit 0 "clean", while printing "object set COMPLETE — not shallow"**. Let me find the right measurement primitive.

The failure mode is **proven**. Now let me verify the remaining primitives before writing the fix.

The failure mode is **proven and dangerous**. Now let me verify the measurement primitives I intend to use.

Now the precise mechanics of the guard's own read path:

Facts established. Two independent defects found. Let me verify the exact enumeration behaviour I need for the fix.

A `tree:0` clone enumerates **0** objects — worth checking whether that's a silent-empty failure.

Now let me verify the exact measurement primitive I'll build on — `cat-file`'s own verdict per object.

Important — the "ALIVE" batch-check likely lazy-fetched and *repaired* the object set. Let me verify that cleanly.

Facts are complete. Let me measure the cost of the primitive I intend to use, on the real repo.

Facts are complete and the hole is proven. Let me pin down the last implementation details.

Facts are essentially complete. Let me pin the last two mechanics before writing code.

Facts are nearly complete. Two last mechanics to pin down before I write code.

I have the facts. The hole is **real and dangerous**. Let me record them, then implement.

Now the implementation. First the header documentation:

Now the core detection. First, let the `$git` helper carry an env so a measurement can disable lazy fetching:

Now the detection itself, appended to the existing `1a. TRUNCATION` block:

Now the reporting. Let me wire the partial verdict into the existing branch chain:

Now the `unknown` and `complete` branches:

Now the `unknown` branch must also catch "the measurement could not run":

Now let me verify against the real repo and my probe clones:

Full clone: exit 0, clean, both receipts, not over-triggered. Now the partial clones:

Two defects in my own output: `remote.origin` should read `origin`, and — critically — `history depth all reachable from all` is still printed. Fixing:

The depth line still claims `all reachable` in the partial case. Let me apply the partial verdict uniformly across all branches:

Now the summary line still says `object set COMPLETE` alongside `PARTIAL as well` — contradictory. Fixing the complete branch:

Correct: `object set PARTIAL`, depth line `TRUNCATED`, finding still exits 1. Now the critical case — the dead remote that previously produced a false `clean`:

**The false `clean` is closed**: exit 0 → exit 3, with the measured number. Let me verify the whole matrix and the "fetched partial clone" case.

A fully-materialized partial clone is correctly **not** over-triggered — the verdict keys on the measurement, not the config. Now the `tree:0` and shallow+partial combination:

Bug: in the shallow+partial case the depth line lost the partial clause — my override runs *before* the branch chain. Let me check and fix the ordering:

Confirmed — the override at line 866 runs before the branches reassign `$historyDepth`. Moving it after:

G's object set was repaired by my earlier guard run (lazy fetch during the scan). Re-testing with a fresh clone:

Both truncations named, both reasons accumulated. Now let me add the test helper that cannot be silently ignored:

Now the test suite:

I need a `config()` helper, and my `full clone` test has leftover garbage. Let me fix both:

13/17 pass. Four are my test's assertions being wrong about the real output, not the guard. Fixing them:

Actually the "PARTIAL as well" hedge is bad guard wording, not a bad assertion. Let me fix the guard:

Now the "not shallow" branches must not prefix a TRUNCATED verdict with a neutral clause:

Now fix the `--max-total-bytes=1` test (guard requires ≥ 1, and 1 breaks it differently):

My probe used a wrong script path. Fixing:

Found it: my assertion had the numbers transposed (`%d of %d` — absent is first, total second). And the `min=4000` test was wrong-headed. Fixing both:

The helper correctly caught that a checked-out partial clone fetched everything. I need a repo where history blobs genuinely stay absent after checkout:

That's the shape I need: `--no-checkout` plus restoring one path leaves history partial while the working tree holds the finding. Let me add that as a helper:

`fetch-pack` won't serve blobs by sha. A plain `git fetch` from the source does:

All 17 pass. Now the full credentials suite, to confirm I didn't regress the existing detection or the two-receipt ratchet:

69/69 green — the two-receipt ratchet and the shallow detection both still pass. Now phpstan and the falsification:

Two real findings from phpstan — the second says a check is dead. Let me look:

phpstan is right — both are genuinely dead. Fixing:

`[OK] No errors`. Now the falsification — neuter the detection and confirm the incident returns:

**Falsification confirmed**: neutered → `clean`, exit 0, "object set COMPLETE" over 7 missing objects. Intact → exit 3. Now the over-trigger check:

No over-trigger. (The file/commit counts drift because other agents are committing in this shared worktree.) Now the spec:

Now the full gate. Let me run the complete definition-of-done:

Exit 0, clean, both receipts, coverage line TRUE. Now the credential guard gate and cleanup:

Exactly my four files, nothing else touched. Now gate 3 (partial clone output) and gate 7 (cleanup):

Both clone outputs pasted above. Now gate 7 — deleting every temp clone:

Let me first fix a leak I introduced: `partialClone` throws *after* creating the clone but before registering it for cleanup.

Clean run, zero leaks. Now let me delete all my temp clones:

All 128 sandbox clones and every probe dir deleted. Only unrelated files remain. Final verification that the tree is clean and the guard still passes:

## The hole was real. Partial clones are constructible, and the guard answered `clean` over one.

**The facts**

A partial clone **is** constructible. The previous agent's blocker was one missing key on the *source*: `uploadpack.allowFilter true` (git 2.19+). Without it git prints `filtering not recognized by server, ignoring` and hands back a **complete** clone wearing a promisor config — a control masquerading as a test subject. That's the finding that unblocked everything.

A partial clone is **not** shallow and says so: `--is-shallow-repository` → `false`, so d8afe6cd's check passed it. It is *worse* than shallow: `rev-list --objects` on an absent object **exits 128** when shallow but **exits 0 and silently omits** it when partial. And `git cat-file` **silently repairs the object set** as a side effect of reading — measured: `BEFORE any read: missing=7` → one `cat-file --batch-check` → `AFTER: missing=0`. So whether the guard "sees" a blob depended on whether the network was up.

The incident, reproduced on the real guard at `d8afe6cd`, one source/three object sets:

| object set | exit | output |
|---|---|---|
| full clone | **1** | `FAIL … history@leak.txt: 400 chars` |
| partial, remote reachable | **1** | `FAIL` (git fetched the blob) |
| **partial, remote unreachable** | **0** | `credential-guard: clean`, `object set COMPLETE — not shallow`, `history depth all reachable from all` |

**The change** — measured, not inferred. `GIT_NO_LAZY_FETCH=1 git rev-list --objects --missing=print`; the `?` count is a checkable number. Reused d8afe6cd's state machine and `$markIncomplete` accumulator rather than adding a parallel one. `absent>0` → exit 3, no `clean`/`PASS with`; unmeasurable → routed to the existing UNKNOWN branch, never COMPLETE; a shallow+partial clone names both. `FAIL(1) > INCOMPLETE(3) > 0` untouched.

**Gates** — all seven: `php -l` clean · real clone exit 0, both receipts, coverage TRUE · both clone outputs pasted above · `tests/Credentials/` **69 tests / 253 assertions green** (was 52; ratchet unmodified) · phpstan L5 `[OK] No errors` · **falsified**: `if (false)` over the measurement branch on the same clone → `clean`, exit 0, "object set COMPLETE" — the incident verbatim; intact → exit 3 · full clone shows **0** partial/truncated lines.

**Two notes on my own work.** phpstan caught two dead checks in my first draft (a redundant `?? 0`, a `=== null` the branch above had already excluded) — removed, not suppressed. And my first `partialClone` leaked its clone on the throw path; fixed, and a 17-test run now leaves 0 sandboxes.

**Unproven / limits, in the spec:** the count is a *lower* bound — a `tree:0` clone can't enumerate blobs beneath its absent trees, so `N of M` understates the damage. A promisor clone with all objects present deliberately exits 0 (disclosed, not fatal) — a gate that cried wolf on `--filter` would be switched off. Silent corruption that leaves an object readable is out of scope for object counting. A reachable promisor remote can still make the scan slow — cost, not correctness.

All 128 sandbox clones and every probe dir deleted; `ls /tmp/codeg-acp/564978-1603b697/` now shows only unrelated files. `git status` shows exactly my four files; nothing committed, nothing pushed.
