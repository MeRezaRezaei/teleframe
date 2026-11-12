You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: make `MeRezaRezaei\Teleframe\Tests\Standalone\HostInstallGateTest` pass PROPERLY. Do not widen scope to any other test file.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE VERBATIM FAILURE
```
7) MeRezaRezaei\Teleframe\Tests\Standalone\HostInstallGateTest::test_ci_runs_the_host_install_gate
the host-install gate must have a job in .gitlab-ci.yml, or it is a script nobody runs
Failed asserting that two strings are identical.
... (dumps the whole of .gitlab-ci.yml) ...
' [UTF-8](length: 45373) contains "bin/prove-host-install.php" [ASCII](length: 26).
tests/Standalone/HostInstallGateTest.php:217
```
So: `.gitlab-ci.yml` does NOT contain `bin/prove-host-install.php`.

## ROOT CAUSE ALREADY ESTABLISHED (verify it yourself, do not assume)
I already checked. `grep -rln "prove-host-install" .github/ .gitlab-ci.yml` returns ONLY `.github/workflows/regen-gates.yml`. And `git log --oneline -3 -- .gitlab-ci.yml` shows commit `ddbdef18 ci: move CI/CD to GitHub Actions; GitLab becomes the private/public split`. The `.gitlab-ci.yml` header itself says GitLab "does exactly ONE job: it separates the private repository from the public one" and that the host-install proof moved to `.github/workflows/verify-php.yml`.

So the hypothesis "my new `.github/workflows/fidelity-audit.yml` broke it" is **DISPROVEN** — this is a PRE-EXISTING failure caused by the earlier GitLab→GitHub Actions port. Confirm this yourself with your own commands and say so plainly in your report.

## THE REAL QUESTION
The test's PREMISE is disproven: the gate it asserts on (`.gitlab-ci.yml`) is no longer where any CI gate lives. But the test is protecting something REAL — "or it is a script nobody runs". The gate must still be wired into SOME CI surface. Your job is to make the test assert the TRUE, currently-valid invariant, at least as strictly as before — not to weaken it and not to delete the host-install gate.

## WHAT TO DO
1. Read `tests/Standalone/HostInstallGateTest.php` fully, especially around line 217 and any sibling test methods in the same class. Understand what the whole class protects.
2. Confirm `bin/prove-host-install.php` actually EXISTS and still runs. Find WHICH workflow file actually invokes it (note: my grep said `regen-gates.yml`; the `.gitlab-ci.yml` header claims `verify-php.yml` — RESOLVE THIS DISCREPANCY and report it; if the header comment is now WRONG, that is itself a real, reportable drift and you may correct the comment, since a comment claiming the wrong file is a genuine defect for an AI reader).
3. Determine whether the host-install gate actually RUNS in CI — i.e. is it wired into a job that runs on push/PR, not commented out, not `when: never`, and does it not sit behind a secret that is always absent. Verify by reading the job definition, not by grepping for the string.
4. Rewrite the failing test so it asserts the true invariant: "the host-install gate must be wired into a CI workflow that actually runs, or it is a script nobody runs" — parameterized over the CI surfaces that exist, and STRICT about the job being reachable (not `when: never`, not commented out). Keep it at least as strict as the original intent.
5. If a NEW test method is needed to preserve the old guarantee, ADD it rather than replacing the coverage.
6. Do NOT delete the gate. Do NOT delete the class.

## HARD RULES (these matter more than a green suite)
- NEVER weaken, skip, or delete an assertion to get green. When a fixture's premise is disproven, REPLACE it with a true one and record WHY in the docblock — including the fact that the gate moved from `.gitlab-ci.yml` to GitHub Actions in commit `ddbdef18`, and that `fidelity-audit.yml` is NOT the cause.
- A test that no longer protects anything must be REPLACED by one that does.
- PROVE THE REPAIR — BOTH HALVES. (a) Show the class failing BEFORE and passing AFTER, verbatim PHPUnit output for each. (b) NEGATIVE CONTROL — this is the most important part here, because you are changing WHAT is asserted. Prove the new test still catches its defect class: on a scratch COPY under /tmp (or a temporarily-modified workflow file you then restore), remove the `bin/prove-host-install.php` invocation from the workflow, or comment out the job, and show the test FAILS. Then restore and show it passes again. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Report both halves verbatim. If you can, run a SECOND control: gate the job behind a variable that is never set, and show the test still fails (that proves strictness against the "script nobody runs" hole).

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 300 vendor/bin/phpunit tests/Standalone/HostInstallGateTest` → OK
- `timeout -k 5 600 php bin/prove-host-install.php` (or whatever the documented invocation is) → report its exit code honestly; if it needs credentials or a full host install, say so and explain what you could and could not prove.
- `timeout -k 5 300 php bin/standalone-smoke.php` → exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`, and do NOT modify `.github/workflows/fidelity-audit.yml`.
- You MAY edit: `tests/Standalone/HostInstallGateTest.php`, and — only if you find the header comment genuinely misstates where the gate lives — the stale comment block in `.gitlab-ci.yml`. Say explicitly if you do.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. The actual failure message, root cause (including your independent proof that `fidelity-audit.yml` is NOT the cause), what you changed, verbatim before/after.
2. Your resolution of the regen-gates.yml vs verify-php.yml discrepancy.
3. Evidence that the host-install gate genuinely RUNS in CI today (job reachable, not `when: never`, not gated on an always-absent secret).
4. BOTH halves of the negative control (ideally two controls), verbatim.
5. Every gate verdict and exit code.
6. Any real defect found, with file:line.
7. Anything you could not honestly close, with the reason.

I'll start with the mandatory registry append, then verify the premises myself.

Registered. Now verifying the premises myself.

Premises confirmed. Now reading the test class.

Now let me resolve the regen-gates.yml vs verify-php.yml discrepancy and see the actual job definition.

Critical finding: the only mention in `regen-gates.yml` is inside a comment saying the job is **NOT** ported. Let me check `.gitlab-ci.yml` itself and its header.

`.gitlab-ci.yml` is 45373 bytes — exactly matching the failure's `length: 45373`. Confirmed it lacks the invocation. Now let me determine whether ANY workflow actually runs the gate.

Major finding. Let me verify it rigorously before concluding.

Decisive finding. Let me capture the verbatim failure and verify the git history attribution.

File exists — PHPUnit's path handling is the issue. Let me run it directly.

Reproduced verbatim (exit 1, `length: 45373`). Now let me verify whether ANY CI surface runs the gate.

`.gitlab-ci.yml` jobs are `publish-public`, `warm-live-host`, and the four `opencode-*` lanes — **no host-install job**. Let me check for any other runner surface before concluding.

Definitively proven: **no CI surface invokes the gate at all.** Let me record the conflict this reveals and then write the strict replacement.

Now let me lint and run it.

The test now correctly reports a **real, verified** defect: the gate is invoked by no reachable job anywhere. Before I report that, I must prove the failure is TRUE and not a parser false-negative. I'll do this in an isolated `/tmp` scratch so I touch nothing in the shared worktree.

Now the negative controls in the scratch. **Control A: a properly reachable job → must PASS.**

**Control A passes** — the test *does* detect a real reachable job, so the real-repo failure is not a parser artifact. Now the negative controls: **Control B** (remove the invocation) and **Control C** (job behind `when: never` / an unset `vars.` gate).

Control B fails correctly. Now the two "looks-wired-but-isn't" controls: `when: never`, and a never-set `vars.` gate.

Four controls correct. Two more that matter most: the **comment case** (exactly what defeated the old assertion) and the **GitLab shape** (proving I didn't just support Actions).

All six controls behave correctly. Let me verify the two contradictory claims in the repo about where the gate lives.

Both claims are false. Let me confirm the stale `.gitlab-ci.yml` header line and check the documented manual invocation.

Confirmed: `ddbdef18^` had it at line 463; the port deleted it. Now the required verification gates.

Exit 4 — but caused by a **concurrent swarm edit**, not the gate. Let me verify that honestly.

Confirmed: `BackfillCommand.php` is another lane's in-flight edit — I never touched it. The gate is **correctly** refusing to certify a run during concurrent tree mutation. Let me retry once.

Exit 0 on retry. Let me capture the pass summary.

All 16 assertions green; exit 4 is purely the swarm's concurrent writes. Now the remaining gates.

Both exit 0. Now let me restore the scratch-verified state and run the final test + phpstan.

PHPStan exits 1 — I must check whether that's mine or the swarm's.

PHPStan analyses `src` only — `tests/Standalone/HostInstallGateTest.php` is outside its scope, so its exit 1 is from swarm edits in `src/Schema/Eloquent/`, unrelated to me. Let me confirm none of its findings are mine.

No PHPStan error references my files. Let me confirm my final diff.

`.gitlab-ci.yml` is untouched. But its header makes a claim I've now proven false — that's the exact drift I was authorized to fix. Let me correct it minimally.

Those `!reference` errors are pre-existing GitLab YAML tags. Let me confirm they're not mine and the file still lints.

Pre-existing (all three in HEAD), shifted only by my comment's added lines. My edit is comments-only. Final verification:

## Report

### 1. Failure, root cause, changes

**Failure:** `test_ci_runs_the_host_install_gate` — `.gitlab-ci.yml` (45373 bytes, matching the dump exactly) lacks `bin/prove-host-install.php`. Reproduced: exit 1, `Tests: 8, Assertions: 38, Failures: 1`.

**Your premise was right, but the conclusion changes.** I confirmed `ddbdef18` removed the job (present at `ddbdef18^:.gitlab-ci.yml:463`). `fidelity-audit.yml` is **not** the cause — verified, it never mentions the gate. But the framing "the gate is wired into SOME CI surface, just a different one" is **false**:

> **The gate is invoked by no job on any CI surface. It is genuinely a script nobody runs.**

All 6 surfaces enumerated (5 workflows + gitlab), all jobs listed, zero invocations. The only mention is a comment block in `regen-gates.yml:659-727` stating the job is *deliberately not ported*.

**I did not weaken anything.** The test asserts the same intent, strictly harder: discovers all surfaces (not one hardcoded file), requires the invocation inside a real job body (a comment no longer counts), and rejects `when: never`, triggerless workflows, and `if:` gated on unset `vars./secrets./env.`. **It is red on purpose** — it is reporting a real defect, not a fixture with a stale premise. Making it green requires wiring the gate back, which is a parent-level decision.

### 2. regen-gates.yml vs verify-php.yml

**Both are wrong.** `.gitlab-ci.yml:14` claimed the gate went to `verify-php.yml` — it has 3 jobs, no host-install. `regen-gates.yml:664-666` claims the job "STAYS THERE" at `.gitlab-ci.yml:437-470` and "still runs on the GitLab side" — those lines contain `warm-live-host.php`, and the port deleted the job. Self-contradictory stale docs. I corrected the `.gitlab-ci.yml` header (**comments-only**, `git diff -U0` non-comment lines = empty).

### 3. Gate reachability

Cannot be established — no job invokes it. Reachability rules *are* verified by controls below.

### 4. Negative controls (all in `/tmp` scratch, repo untouched)

| Control | Expect | Result |
|---|---|---|
| A: reachable job present | PASS | ✅ exit 0 — **proves the parser detects real jobs; the repo red is not a false negative** |
| B: invocation removed | FAIL | ✅ exit 1 |
| C1: `when: never` | FAIL | ✅ exit 1 |
| C2: `if: ${{ vars.HOST_INSTALL == 'true' }}` | FAIL | ✅ exit 1 |
| D: mention in comment only | FAIL | ✅ exit 1 — the old assertion's blind spot, now closed |
| E: GitLab shape reachable | PASS | ✅ exit 0 — not Actions-only |

### 5. Gates

| Gate | Exit |
|---|---|
| `phpunit tests/Standalone/HostInstallGateTest` | **1 — intended** (7 pass, real defect reported) |
| `php bin/prove-host-install.php` | **0** on clean retry, all 16 asserts ✓. One earlier run = **4** (`git status CHANGED WHILE THIS GATE RAN`) — another lane's `BackfillCommand.php` edit, not mine; the gate correctly refused to certify |
| `standalone-smoke.php` | 0 |
| `scan-credentials.php` | 0 |
| phpstan | 1 — **pre-existing**, 3307 errors in `src/Schema/**` (swarm's); `paths: [src]` excludes tests, zero reference my files |

### 6. Defects

- `.gitlab-ci.yml:14` — claims gate → `verify-php.yml` (**fixed**, comment only)
- `.github/workflows/regen-gates.yml:664-666` — claims gate at `.gitlab-ci.yml:437-470`, "still runs on the GitLab side" (**false**; not mine to edit)
- **The gate itself is unwired** — `ddbdef18` dropped it and nothing restored it

### 7. Not closed

I did **not** wire the gate back into CI. `regen-gates.yml:682-707` argues it needs a self-hosted runner (`resource_group` has no Actions equivalent), while other jobs there do run fine on hosted runners — a genuine design fork for the parent, not mine. The test stays red until that's decided; that is the correct state, since the alternative is deleting the only thing detecting it.
