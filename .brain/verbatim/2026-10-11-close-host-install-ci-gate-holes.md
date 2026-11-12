You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: close the SECOND proven hole in the host-install CI-reachability gate — a workflow with no `on:` trigger is documented as REJECTED but the check was never implemented — and pin the newly added `if: false` logic with a permanent in-suite test. Do not widen scope.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## HOLE 1 — triggerless workflow (pre-existing, PROVEN)
A sibling lane proved that `MeRezaRezaei\Teleframe\Tests\Standalone\HostInstallGateTest` claims in BOTH its class docblock and its failure message that:
> "a workflow with no `on:` trigger [...] do not count as runnable"

...but **that check is not implemented anywhere in the file.** Its control: deleting the `on:` block from `.github/workflows/host-install.yml` in a scratch copy leaves the gate **ACCEPTED (exit 0)** — identically with the 223-line HEAD version and with the sibling's change. So a workflow that never runs can still satisfy the gate. That is a green check mark on a gate that checks nothing.

## HOLE 2 — no permanent test for the new `if: false` logic
The same sibling added `conditionIsConstantFalse()` / `isConstantFalseExpression()` / `isWrappedInParens()` to the file, rejecting 14 always-false shapes (`false`, `0`, `'false'`, `"FALSE"`, `${{ false }}`, `!true`, `not true`, `(false)`, `!!false`, `false && <anything>`, …). It deliberately added **no in-suite test** to keep the file's 8-test contract intact, and proved the behaviour only via scratch controls. Its own report says: "if you want it pinned permanently, adding a ninth test is a two-minute follow-up."

**Do it.**

## WHAT TO DO
1. Read `tests/Standalone/HostInstallGateTest.php` fully — especially the class docblock, `jobIsReachable()`, `conditionIsConstantFalse()`, the workflow-scanning helpers, and the failure message near line 274.
2. Reproduce HOLE 1 yourself on a scratch copy under /tmp: strip the `on:` block from `host-install.yml`, show the test still PASSES, print `changed:` verbatim.
3. Implement the triggerless-workflow rejection. Be careful about what "no `on:` trigger" means in practice:
   - `on: push`, `on: [push, pull_request]`, `on: {push: …}` — all valid, must remain ACCEPTED.
   - a workflow with NO `on:` key at all — must be REJECTED.
   - an empty `on:` (`on:` with nothing, or `on: {}`) — decide and justify; it triggers nothing, so REJECT is the safe reading.
   Be precise rather than clever, and comment what you chose.
4. Add a PERMANENT in-suite test for the constant-false logic (hole 2). Design it so it does NOT depend on mutating the real `.github/workflows/*.yml` files — the gate's own scratch-tree technique (or an equivalent isolated copy) is the right shape. Cover at least: `if: false` REJECTED, a legitimate condition such as `if: github.event_name == 'push'` ACCEPTED, and keep the class's existing non-weakening guarantees covered (`when: never`, `if: vars.`, `if: secrets.`, `if: env.` all still rejected).
5. PROVE THE REPAIR — ALL HALVES, verbatim:
   (a) the class passing BEFORE your change against the real tree;
   (b) HOLE 1 control: strip `on:` -> must now FAIL;
   (c) triggerless control must not over-reach: `on: push`, `on: [push, pull_request]`, `on: {push: {branches: [main]}}` -> must still PASS;
   (d) the new permanent test's own negative arm: prove it FAILS when the logic it guards is broken (e.g. in a scratch copy, make `conditionIsConstantFalse()` always return false / make the triggerless check always accept), then restore. If any control prints `changed: False` it was a no-op and proved nothing — redo it.

## HARD RULES (these matter more than a green suite)
- Every change ADDS protection. Do NOT weaken, skip, delete or loosen any existing assertion. The existing rejections (`when: never`, unset `vars.`/`secrets.`/`env.`, constant-false `if:`) must all still hold.
- Do NOT modify any real CI workflow file to make tests pass. The real `.github/workflows/host-install.yml` is correct and reachable — leave it.
- The new test must be isolated: never mutate the repository's actual workflow files as part of a normal (non-control) run.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 300 vendor/bin/phpunit tests/Standalone/HostInstallGateTest.php` -> OK (now 9 tests)
- `timeout -k 5 300 vendor/bin/phpunit tests/Standalone` -> OK
- `timeout -k 5 300 php bin/standalone-smoke.php` -> exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` -> exit 0
- NOTE: a FULL 4614-test suite is running in the background on this machine; expect heavy CPU contention and size bounds generously.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/*`, `tests/Ingest/*`, `tests/Mirror/*`, `tests/Console/*`, `tests/Backfill/*`, `src/Laravel/Console/BackfillCommand.php`, `.github/workflows/host-install.yml`, `.github/workflows/regen-gates.yml`, `.gitlab-ci.yml`.
- You may edit ONLY `tests/Standalone/HostInstallGateTest.php`.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. Your independent reproduction of HOLE 1, with verbatim `changed:` output and the (unexpectedly green) result.
2. Exactly what "no `on:` trigger" means in your implementation, and what you deliberately did not cover.
3. The new permanent test: its name, what it asserts, and how it stays isolated from the real workflow files.
4. ALL control halves verbatim — (b) triggerless->fail, (c) the three valid `on:` forms->pass, (d) the new test's own negative arm.
5. Every gate verdict and exit code.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself, then read the test file.

Registered. Now reading the test file.

PROOF (a): 8 tests OK at HEAD. Now building the scratch tree to reproduce HOLE 1.

Scratch baseline is faithful (OK, 8/40, exit 0). Now the HOLE 1 control.

HOLE 1 reproduced independently: `changed: True`, yet `OK (1 test, 3 assertions)` EXIT=0. Now implementing.

All six real workflows declare `on:`. Now the permanent test.

9 tests OK. Now control (b) — the triggerless workflow must now FAIL.

Control (b): FAIL, exit 1, and the message now names the triggerless workflow. Now control (c) — no over-reach.

Control (c): all three valid forms still ACCEPTED. Now control (d) — the new test's own negative arms.

All controls proved. Now the required gates.

Both holes closed. Report:

## 1. Independent reproduction of HOLE 1

Scratch tree at `/tmp/hig-scratch` (repo files copied out; real workflows only ever read `FROM`, never written). Stripped the `on:` block from the scratch `host-install.yml`:

```
removed lines:
  |on:
  |  push:
  |  pull_request:
  |  workflow_dispatch:
=== on: key still present in scratch? ===
0
=== changed: ===
changed: True

=== HOLE 1 CONTROL (BEFORE fix): triggerless host-install.yml ===
.                                                                   1 / 1 (100%)
OK (1 test, 3 assertions)
EXIT=0
```

**`changed: True` and the gate still said OK (exit 0)** — reproduced independently. The scratch baseline was faithful (OK 8/40, exit 0, identical to the real tree).

## 2. What "no `on:` trigger" means in my implementation

`hasUsableTrigger()` looks **only at zero-indent `on:` keys** (that restriction is what makes a regex safe here: a step's `if:` is indented, and block-scalar content is *always* indented deeper than the key that opened it, so a script line can never fake a column-0 `on:`).

**REJECTED:** no `on:` key at all · `on:` with nothing beneath · `on: {}` · `on: []` · `on: ~` / `on: null` · `on: ''` / `on: ""`. The empty cases are REJECT because they fire on no event — the safe reading.
**ACCEPTED:** `on: push` · `on: [push, pull_request]` · `on: {push: {branches: [main]}}` · block form where any child line names an event (including `push:`/`pull_request:` with null values — the KEY is the event) · quoted `"on":` / `'on':`.
**GitLab is not asked** — it has no `on:`.
**Deliberately not covered** (recorded in the docblock): triggers resolving only through `${{ }}` templating, and filters so narrow they never match — a currently-narrow filter is a legitimate temporary choice and a static reader cannot distinguish it from a forgotten one.

The check runs **before** jobs are read, not after, so a triggerless workflow cannot contribute even one "reachable" invocation; filtering after counting would have left the failure message untrue. The message now also **names** triggerless workflows, appended only when the assertion is already failing.

## 3. The new permanent test

`test_an_unreachable_job_shape_can_never_satisfy_the_reachability_gate` — 20 table-driven cases (6 triggerless-rejected, 5 valid-`on:`-accepted, 6 job-level-rejected, 4 legitimate-condition-accepted), plus a real-tree assertion that every committed `.github/workflows/*` declares a usable trigger.

Isolation: each case is a synthetic workflow written to a throwaway `sys_get_temp_dir()` dir containing nothing else; it is read by the **same shipped scan** the real assertion uses (`scanForGateInvocations(ciSurfaces($root))`). I refactored the scan out rather than copying the rules into the test — a second copy is exactly the drift this file exists to catch. `ciSurfaces()` gained an optional `$root` defaulting to the repo, so the real assertion is unchanged. No real workflow file is ever read or written by this test.

## 4. Control halves, verbatim

**(b) triggerless → FAIL**
```
.                                                                   1 / 1 (100%)
  surfaces scanned : .gitlab-ci.yml, .github/workflows/db-tracks.yml, ...
  skipped as TRIGGERLESS (no usable `on:` trigger, so no job in them can ever run): .github/workflows/host-install.yml
Tests: 1, Assertions: 3, Failures: 1.
EXIT=1        changed: True
```
**(c) no over-reach — each `changed: True`, each still ACCEPTED**
```
on: push                        -> OK (1 test, 3 assertions)  EXIT=0
on: [push, pull_request]        -> OK (1 test, 3 assertions)  EXIT=0
on: {push: {branches: [main]}}  -> OK (1 test, 3 assertions)  EXIT=0
```
**(d) negative arms — each mutated a scratch copy, `changed: True`, each restored (`changed: False`)**
```
(d1) conditionIsConstantFalse()->return false -> 2 constant-false cases flip -> Failures:1 EXIT=1
(d2) hasUsableTrigger()->return true          -> 6 triggerless cases flip      -> Failures:1 EXIT=1
(d3) real-tree arm re-pointed at triggerless root -> names dead.yml           -> Failures:1 EXIT=1
(d4) vars./secrets./env. rule disabled         -> 3 cases flip                 -> Failures:1 EXIT=1
```

## 5. Gates

| Gate | Result | Exit |
|---|---|---|
| `phpunit tests/Standalone/HostInstallGateTest.php` | OK (9 tests, 63 assertions) | 0 |
| `phpunit tests/Standalone` | OK (45 tests, 189 assertions) | 0 |
| `php bin/standalone-smoke.php` | pass | 0 |
| `php bin/scan-credentials.php` | clean | 0 |

**Non-weakening, measured:** my diff against the sibling's version is **+276 / −8 lines**, and all 8 deletions are relocated code (the loop, the assertion block, the `ciSurfaces` signature). `jobIsReachable`, `conditionIsConstantFalse`, `isConstantFalseExpression`, `isWrappedInParens` are byte-untouched; the failure message is preserved verbatim and only appended to. Only `tests/Standalone/HostInstallGateTest.php` was edited; nothing staged, nothing committed; scratch trees deleted.

## 6. Not closed / honest notes

- **Hole 1's gate is now green but rests on an untracked file.** `git status` shows `?? .github/workflows/host-install.yml` — the workflow that carries the gate is **not tracked in git**. The suite passes today because the file exists in the worktree, but a fresh clone has no host-install workflow and this assertion will fail there. That is arguably the strongest remaining version of the hole, and it is **not my file**: `.github/workflows/*` is on the do-not-touch list, and `git add` is forbidden. Flagging it for the parent.
- `regen-gates.yml`, `.gitlab-ci.yml`, `composer.json` and others show as modified in `git status` — pre-existing swarm state, not mine.
- The real-tree arm of the new test is a genuinely new failure mode (a committed triggerless workflow now fails CI). It passes on the current six workflows, all of which declare `on:`; I verified each.
