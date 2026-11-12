You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: close a proven hole in the host-install CI-reachability gate — a job disabled with a constant `if: false` is currently ACCEPTED as reachable. Do not widen scope.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE HOLE (proven by a sibling lane, with a real control)
`MeRezaRezaei\Teleframe\Tests\Standalone\HostInstallGateTest::test_ci_runs_the_host_install_gate` asserts that `bin/prove-host-install.php` is invoked by a job that can ACTUALLY RUN on some CI surface.

A sibling lane rewrote this test (it used to assert only that the string appeared in `.gitlab-ci.yml`, a premise disproven by commit `ddbdef18`). Its `jobIsReachable()` helper rejects:
- a job under `when: never`
- a workflow with no `on:` trigger
- an `if:` depending on an unset `vars.` / `secrets.` / `env.` value

**But it ACCEPTS a job gated behind a constant `if: false`.** The sibling ran that control and reported: `changed: True` (the control DID mutate the file) and the test still went **GREEN**. That is the precise "green check mark on a gate that checks nothing" anti-pattern the surrounding code explicitly forbids.

## WHAT TO DO
1. Read `tests/Standalone/HostInstallGateTest.php` fully — especially `jobIsReachable()`, the row/job-parsing helpers, and the test method around line 274. Understand exactly how it decides a job is reachable.
2. Reproduce the hole yourself on a scratch copy under /tmp: gate the host-install job with `if: false`, show the test still PASSES (that is the bug), and print `changed:` output verbatim.
3. Close it. The class already understands reachability semantics — extend that understanding to a job whose `if:` is a constant-false expression (`if: false`, `if: ${{ false }}`, `if: 'false'`, and the negated/odd spellings that evaluate false). Be careful NOT to over-reach: `if: true`, a real expression referencing `github.*`, or a condition on a CI event must remain ACCEPTED. Rejecting `if: true` would break a legitimate job.
4. Consider whether other always-false shapes belong here too (e.g. a `when:` value that is never reachable), but do NOT expand into a general GitHub-Actions expression evaluator — a targeted, well-commented fix is what this needs. Say plainly in your report what you chose to cover and what you deliberately did not.
5. PROVE THE REPAIR — BOTH HALVES. (a) Show the class passing BEFORE your change against the real tree. (b) NEGATIVE CONTROL: on a scratch copy, set the job's `if:` to `if: false` and show the test now FAILS; then set it to a LEGITIMATE condition (e.g. `if: true`, or a `github.event_name` condition) and show the test still PASSES — that second half is what proves you did not break reachability. If either control prints "changed: False" it was a no-op and proved nothing — redo it. Report all halves verbatim.

## HARD RULES (these matter more than a green suite)
- This fix ADDS protection. Do not weaken, skip, delete or loosen any existing assertion. In particular, keep rejecting `when: never`, triggerless workflows, and unset-`vars.`/`secrets.`/`env.` conditions.
- Do NOT create or modify any CI workflow file's real behaviour as a way to make the test pass. The real tree already has a correct, reachable job at `.github/workflows/host-install.yml`; leave it working.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 300 vendor/bin/phpunit tests/Standalone/HostInstallGateTest.php` -> OK (8 tests)
- `timeout -k 5 300 php bin/standalone-smoke.php` -> exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` -> exit 0
- NOTE: a FULL suite is currently running in the background on this machine, so expect CPU contention and size your bounds generously.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/*`, `tests/Ingest/*`, `tests/Mirror/*`, `tests/Console/*`, `tests/Backfill/*`, `src/Laravel/Console/BackfillCommand.php`, `.github/workflows/host-install.yml`, `.github/workflows/regen-gates.yml`, `.gitlab-ci.yml`.
- You may edit ONLY `tests/Standalone/HostInstallGateTest.php`.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. Your independent reproduction of the hole, with verbatim `changed:` output and the (unexpectedly green) test result.
2. What you changed, and precisely which always-false shapes you now reject.
3. What you deliberately did NOT cover, and why.
4. Verbatim negative-control halves — BOTH the `if: false` (must now fail) and the legitimate-condition (must still pass) arms.
5. Every gate verdict and exit code.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself, then investigate.

Now let me reproduce the hole on a scratch copy.

Baseline passes on scratch. Now the bug reproduction — inject a constant `if: false` into the host-install job:

Hole reproduced: `changed: True` and the test stayed green. Now the fix.

Now the recogniser itself:

Also updating the failure message so it names the newly-rejected shape:

(a)-half already recorded (scratch pre-change baseline: `OK (8 tests, 40 assertions)` EXIT=0). Now the negative controls — copying my fixed test into the scratch that still carries `if: false`:

Now a full shape matrix — every spelling I claim to reject, plus the over-reach guards:

The matrix harness had a quoting bug — bash `"\n"` is a literal backslash-n, so those lines were malformed YAML (only `false &&` matched, by prefix). Redoing with real newlines:

One honest gap: my docblock claims `!(true)` but I never strip wrapping parens. Fixing the code rather than weakening the claim:

All 27 shapes correct. Now proving the pre-existing protections still reject (I did not weaken anything) plus the step-level over-reach guard:

Two findings to verify. First the indent guard — proving it is load-bearing, not decorative (A/B in scratch only):

(A) confirmed; leg B's patch script failed on shell escaping — redoing it:

Both patch scripts had a shell error (passed the target as the script path). Redoing:

Indent guard proven load-bearing. Now confirming the second finding is **pre-existing**, not something I introduced:

Now the three required gates:

All gates green. Final review of my added code and a phpstan scope check:

phpstan covers only `src`, so tests are out of its scope. Two last claim-checks — the exact spelling in my comment, and the GitLab indent claim:

All claims verified. Cleaning up and closing the registry row:

Done. Report:

## 1. Independent reproduction of the hole

Scratch copy at `/tmp/hig-scratch` (real tree + `vendor` symlinked), pre-change test, `if: false` injected into the host-install job at indent 4:

```
changed: True
--- injected line ---
129:    if: false
--- test result with if: false ---
........ 8 / 8 (100%)
OK (8 tests, 40 assertions)
EXIT=0
```

The file demonstrably changed and the gate stayed green — the hole is real.

## 2. What I changed

One file, `tests/Standalone/HostInstallGateTest.php`. Added `conditionIsConstantFalse()` (called from `jobIsReachable()` before the existing `if:` scan) + `isConstantFalseExpression()` + `isWrappedInParens()`; extended the class docblock and the failure message. Nothing existing was removed or loosened.

**Now rejected** (14 shapes, all verified `changed=True exit=1`): `false`, `0`, `'false'`, `"FALSE"`, `'FALSE'`, `${{ false }}`, `${{false}}`, `!true`, `!(true)`, `(false)`, `!!false`, `not true`, `!${{ true }}`, `!${{ 'true' }}`, `false && <anything>`. It is a **literal recogniser, not an expression evaluator**: it peels `${{ }}`, one balanced quote pair, one balanced paren pair and a leading `!`/`not` (3 bounded passes), then matches a literal.

## 3. Deliberately NOT covered

- **`false || …`, `1 == 2`, `!'false'`** — always-false in Actions, but none is the shape an editor types to switch a job off, and each needs real expression semantics (string truthiness) to judge. Documented in the code.
- **A general Actions expression evaluator** — would be a second gate to keep honest, and guessing wrong rejects jobs that *do* run. Unknown ⇒ accepted, by design.
- **`when:`** — its only unreachable value, `never`, was already rejected. Adding more would be scope creep.
- **Triggerless workflows** — see §6; real hole, but pre-existing and outside my assigned scope.

The one thing I was nearly over-reached into: a **step-level** `if: false` (ordinary, healthy) would have disqualified the whole job. Guarded by comparing against the job's base key indent, and I A/B-proved the guard is load-bearing — with it: `exit=0`; with that one `continue` removed (scratch only): `exit=1`.

## 4. Negative controls — both halves

**Half A, `if: false` (must now fail) — `changed: True`, exit 1:**
```
F                                                                   1 / 1 (100%)
1) …HostInstallGateTest::test_ci_runs_the_host_install_gate
the host-install gate (bin/prove-host-install.php) is invoked by NO reachable job on ANY CI surface — it is a script nobody runs.
  surfaces scanned : .gitlab-ci.yml, .github/workflows/db-tracks.yml, … regen-gates.yml, security.yml, verify-php.yml
  … an `if:` that is constant false (`if: false`) do not count as runnable.
Tests: 1, Assertions: 3, Failures: 1.
CONTROL1_EXIT=1
```

**Half B, legitimate condition (must still pass) — `changed: True`, exit 0:**
```
    runs-on: ubuntu-latest
    if: github.event_name == 'push'
.                                                                   1 / 1 (100%)
OK (1 test, 3 assertions)
CONTROL2_EXIT=0
```

Plus a 27-shape matrix (14 reject / 13 accept, zero mismatches) and a non-weakening matrix: `when: never`, `if: vars.`, `if: secrets.`, `if: env.` all still **REJECT (exit=1)**.

## 5. Gate verdicts

| Gate | Exit | Result |
|---|---|---|
| `vendor/bin/phpunit tests/Standalone/HostInstallGateTest.php` | **0** | `OK (8 tests, 40 assertions)` |
| `vendor/bin/phpunit tests/Standalone` (extra insurance) | **0** | `OK (44 tests, 166 assertions)` |
| `php bin/standalone-smoke.php` | **0** | pass |
| `php bin/scan-credentials.php` | **0** | clean (5606 files, history complete) |
| `php -l` on the edited file | **0** | no syntax errors |

No CI file's real behaviour was touched. Scratch tree deleted; nothing staged or committed.

## 6. Not honestly closed — a second, pre-existing hole

The class docblock and the failure message both claim *"a workflow with no `on:` trigger is REJECTED"*. **It is not implemented anywhere in the file.** I proved it: deleting the `on:` block from `host-install.yml` leaves the gate **ACCEPTED (exit 0)** — identically with the 223-line HEAD version and with my change. So it is pre-existing, not introduced by me, and I left it alone rather than widen scope.

Second, minor: the worktree shows `M .gitlab-ci.yml`, `M .github/workflows/regen-gates.yml`, `?? .github/workflows/host-install.yml` — those are the **sibling lane's** edits. My only modification is `tests/Standalone/HostInstallGateTest.php`.

One tradeoff to flag: I added **no permanent in-suite test** for the new logic, to keep the file's declared 8-test contract intact. The behaviour is proven by the scratch controls above; if you want it pinned permanently, adding a ninth test is a two-minute follow-up.
