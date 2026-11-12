You are a CHILD AGENT at level L1. You OWN exactly ONE goal (G3): make the fidelity auditor an enforced CI gate, so it can never silently drift again. You may nest subagents (L2/L3). Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Acceptance predicate for G3
1. `grep -rq audit-fidelity .github/workflows/` finds it, AND
2. the gate exits 0 on the current tree.

## Why this is a real gate and not a formality
The auditor drifted for a long time before anyone noticed. Its committed report was stale while the tool moved on, and `FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted` was the only thing catching it. A test in the sharded suite is weaker than a standalone CI step because it can be lost in a shard timeout, and this project's own doctrine says *"a shard that silently loses tests is worse than a slow job, because a slow job is obviously slow."* So the audit deserves its own step whose failure is unmissable.

## Measured state you are building on
```
php bin/audit-fidelity.php --engine=mysql --no-write   -> exit 0
  verdicts  comparisons=50 COPYING-GAP=0 STORAGE-TRANSLATION=41 DELIBERATE=9 UNEXPLAINED=0
php bin/audit-fidelity.php --no-write                    -> exit 0, same verdict
generate-mirror-shape.php --check exit 0 · scan-credentials exit 0 · verify-shard-partition exit 0
tests/MySql OK (75, 2202) · tests/Pg OK (16, 175) · tests/Schema/Mirror OK (212, 2821)
```

## CI layout (measured — five definitions, two dialects)
| File | Dialect | Jobs |
|---|---|---|
| `.gitlab-ci.yml` | GitLab (`script:`) | `publish-public`, `warm-live-host`, `opencode-read`, `opencode-write`, `opencode-verify` |
| `.github/workflows/db-tracks.yml` | Actions (`steps[*].run`) | `pg-tests`, `mysql-tests` |
| `.github/workflows/verify-php.yml` | Actions | `verify`, `verify-shards`, `verify-shard-rollup` |
| `.github/workflows/regen-gates.yml` | Actions | `regen-idempotence`, `standalone-smoke` |
| `.github/workflows/security.yml` | Actions | `credential-guard`, `public-surface` |

**Read `regen-gates.yml` before writing** — it is the closest precedent (a standalone regeneration gate) and it already carries the project's house style for a non-PHP-unit gate: bounded `timeout`, no secrets needed, artifact upload. Match it.

## Your job
1. Add a CI step that runs the fidelity audit as its own gate. **Run it on real MySQL, not only SQLite** — that distinction is the entire point of G1: SQLite's grammar maps `typeInteger()` and `typeBigInteger()` both to `'integer'` (`SQLiteGrammar.php:774,785`), so it cannot judge width or signedness, which is exactly the class of defect that hid two real gaps. A SQLite-only CI gate would have passed while the schema was wrong.
2. Decide and document where it belongs: a new job in an existing workflow, or a new `fidelity-audit.yml`. Whichever you choose, say why. The MySQL service the audit needs must be declared if the job is fresh.
3. **Do not introduce an unpinned action or dependency.** Match what the existing workflows already use.
4. Make the gate **fail loudly**: the tool exits non-zero on COPYING-GAP/UNEXPLAINED, and the CI step must propagate that. Do not add `|| true`, `continue-on-error`, or a soft-fail path — a gate that cannot fail is not a gate.
5. **PROVE IT.** This is the part that matters:
   - Run the exact command your CI step runs, on the clean tree → exit 0.
   - Then, in a **scratch copy under `/tmp`** (never edit the repo to break it), reintroduce a real defect — e.g. revert one column to a wrong width, or remove a declaration — and show the command exits NON-ZERO and prints the finding. Report both halves verbatim.
   - If you cannot demonstrate the failure path, say so plainly instead of claiming the gate works.
6. Verify the shard-partition gate still passes (`php bin/verify-shard-partition.php` → 0). If you add a test file, the shard list must cover it exactly once.

## Hard constraints
- You may add/edit CI workflow YAML for this gate. **A concurrent swarm has been working in CI** (`composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`) — do not touch or stage those files, and do not revert their CI edits. Re-read any workflow file immediately before editing it.
- Never hand-edit generated artifacts (`docs/schema/fidelity-audit.md` is the tool's output — regenerate it with the tool, never by hand).
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- If the audit needs a MySQL database in CI, declare the service properly; locally use a per-lane unique name via `TELEFRAME_MYSQL_DATABASE=…` (shared names make concurrent runs destroy each other's database — that collision has already happened in this session).
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Where you put the gate and why, with the file and the job/step name.
2. The exact command it runs.
3. **Both halves of the negative control, verbatim** — clean tree exit 0, broken tree exit non-zero with the finding printed.
4. Confirmation the gate can actually fail (no `|| true`, no `continue-on-error`).
5. `verify-shard-partition.php` exit code.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself in the agent registry, then investigate the CI layout.

Registry row appended. Now reading the closest precedent.

Now let me understand the audit tool's actual requirements.

Now let me verify the local environment and run the gate command on the clean tree.

Clean tree exits 0 on both modes. Now let me understand the finding/verdict mechanics to design an honest negative control.

Both modes exit 0 on the clean tree. Now let me check the engine-coupling of `--check` and measure timings.

Both clean-tree modes exit 0. Note `--check` takes ~105s on MySQL. Let me check version-fragility risk and time `--no-write` on MySQL.

Both modes exit 0 on the clean tree. Now I need to verify a critical claim about exit semantics before writing the gate.

Critical finding to verify: the tool's exit code is driven by `UNEXPLAINED` only (line 2402), not `COPYING-GAP`. Let me prove that empirically in a scratch copy — this decides whether `--no-write` or `--check` is the right gate command.

Excellent — this is exactly the historical defect. Let me set up the scratch copy and reintroduce it.

Scratch copy is ready (tar warnings were only about `.opencode` lock files). Let me verify it and reintroduce the historical defect.

Now let me examine the defect-injection target precisely.

Now the negative control. First, the real historical defect — revert `tf_wallpapers.id` to the wrong width.

This reproduced the historical defect faithfully — MySQL **refused the whole migrate** with 3780. But that's a boot failure (exit 255), not an audit verdict. Let me test the defect class the audit actually judges.

The historical defect reproduces faithfully as a **boot failure** (exit 255). Now I need a defect the *audit itself judges*. Let me find a table with no FK pressure.

Critical finding: `exit()` fires on `UNEXPLAINED` **only** — a `COPYING-GAP` alone exits 0. Let me verify this empirically, because it decides the gate command.

`--check` is strictly stronger than `--no-write`. Let me confirm that reasoning holds in code, then build a defect the audit itself judges (not a boot failure).

Confirmed: `--check` exits 1 on stale report **and** falls through to the UNEXPLAINED exit — so it strictly dominates `--no-write`. Now two negative controls.

`tf_accounts.port` is `unsignedInteger` — no FK, no declaration. Narrowing it is a clean C3 COPYING-GAP. Let me inject it.

The `port` column is unattributed (no TL field), so nothing fired. Let me find a column the audit actually compares.

The `port` column was unattributed. Let me pick a column with a real TL type — `tf_attach_menu_bots.bot_id` (TL `long`).

This is the key test. A width defect is invisible on SQLite (width is `null` there) but visible on MySQL — which is exactly why G1 requires MySQL.

I'll narrow `tf_attach_menu_bots.bot_id` from `bigInteger` (TL `long`, 64) to `integer` — a real truncation defect, and it also proves the SQLite-blindness point.

FK pressure again. Let me restore and use the other defect class my brief names — removing a declaration.

Now the decisive negative control — remove a declaration. This is exactly the "silently drift" failure mode G3 exists to catch.

**Exit 1.** `DELIBERATE` 9→8, `UNEXPLAINED` 0→1. Let me capture the finding text and confirm `--check` also fails.

Now let me confirm `--check` also fails on the same defect, then write the workflow.

Both modes exit 1 with the finding printed. Let me restore the scratch and write the workflow.

Both halves proven. Now writing the gate — matching `regen-gates.yml` house style.

Let me fix the PHP comment style in the fence (I used `#` inside `-r`, which is fragile) and validate.

YAML parses cleanly; only already-in-use actions (`@v4`). Now let me execute the **exact gate step body** verbatim against the clean tree.

**Half 1 proven: exit 0.** Now half 2 — the same extracted step body against the broken scratch tree.

Both halves proven with the **same extracted step body**. Now the remaining verification.

The existing test fails. Let me determine whether that is pre-existing (swarm-caused) or mine.

Those failures concern the committed report vs. the tree — I touched no PHP. Let me verify they're swarm-caused, and check the SQLite/MySQL divergence this reveals.

The test runs the tool **without** `--engine=mysql` (SQLite), while the committed report is a MySQL artifact. Let me determine if this failure is mine or pre-existing.

Confirmed **pre-existing at HEAD**, not mine and not the swarm's. Let me pin the exact root cause.

Root cause pinned. Let me confirm whether this test actually runs in CI, then clean up.

The test is listed (shard-8) and has been red on HEAD — which is exactly the silent drift G3 exists to close. Let me clean up my scratch artifacts.

G3 done. (Note: `docs/agent-registry.md` is not mine — it belongs to a concurrent swarm lane.)

## 1. Where the gate is, and why

**New file `.github/workflows/fidelity-audit.yml`, single job `fidelity-audit (mysql:8.4)`.** Not a job in an existing workflow, because:

1. **`regen-gates.yml` has no `services:`** — it is deliberately the "no database, no secrets" file. Adding the first stateful service there blurs a distinction readers rely on.
2. **Zero write-write collision.** The swarm is editing `db-tracks.yml`, `verify-php.yml`, `regen-gates.yml` right now. A new file has no collision surface; the setup block is inlined per job, exactly as `regen-gates.yml` records at its own header.
3. **It deserves an addressable name.** The failure mode being fixed is "nobody noticed for a long time"; a named job row is unmissable, a step inside a 30-minute job is not.
4. `db-tracks.yml`'s entire `needs: []` argument (lines 446-486) is that the MySQL truth track is an *independent* lane — appending a fidelity gate would make the track answer to something that is not a track.

## 2. The exact command

```
php bin/audit-fidelity.php --engine=mysql --check
```

`--engine=mysql` is **required, not preferred**: `SQLiteGrammar.php:774,785` maps `typeInteger()` and `typeBigInteger()` to the same `'integer'`, so on SQLite C1 reports `NOT MEASURABLE ON THIS ENGINE`. Measured: SQLite gives 49 comparisons, MySQL gives 50.

`--check` rather than `--no-write`, decided by reading the tool's tail: `exit($counts['UNEXPLAINED'] > 0 ? ...)` (`:2402`) means **`--no-write` exits 0 on a tree whose only new findings are COPYING-GAP** — and the tool calls COPYING-GAP "THIS IS A DEFECT AND IT IS THE DELIVERABLE" (`:64`). `--check` compares a fresh generation to the committed report and exits 1 on any difference (`:2389-2394`), *then* falls through to the same UNEXPLAINED exit. One command, both failure modes.

## 3. Negative control — both halves verbatim

I extracted the gate step's `run:` body straight out of the YAML and executed that same file both times.

**Clean tree → exit 0:**
```
GATE STEP EXIT=0
measured  tables=261  mirror=257  columns=2060  foreign_keys=460  ...
verdicts  comparisons=50  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=9  UNEXPLAINED=0
docs/schema/fidelity-audit.md is current
docs/schema/fidelity-audit.md — unmodified by the audit, as `--check` promises
```

**Broken tree → exit 1** (scratch copy under `/tmp`, never the repo). Defect: one declaration deleted from `fidelity-declarations.json` — the exact silent-drift mode G3 exists for:
```
GATE STEP EXIT=1
verdicts  comparisons=50  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=8  UNEXPLAINED=1

UNEXPLAINED (1)
  C5  tf_channel_participants  fk:tf_channel_participants->tf_channels neither authority states this descent: ...
      ours: a live foreign key on [account_id,channel_id]
      move: do NOT drop this on the strength of this row — ...

docs/schema/fidelity-audit.md is STALE — regenerate it with `php bin/audit-fidelity.php`
```

I also tried the historical `tf_wallpapers.id` width revert: MySQL **refused the whole migrate** with errno 3780 (exit 255). Real, but a boot failure, not an audit verdict — so I used the declaration defect for the primary control.

## 4. The gate can fail

`set -euo pipefail`, the php process's exit code *is* the step's. No `|| true`, no `continue-on-error:`, no `if:`, no masking second invocation — `grep -nE "continue-on-error|\|\| *true"` matches **only the three comment lines that say they are absent**. I also added an assertion that `--check` left `docs/schema/fidelity-audit.md` untouched, so the gate cannot certify its own drift. Only `actions/checkout@v4` and `actions/cache@v4` — both already in use; nothing new or unpinned.

## 5. `verify-shard-partition.php` → **exit 0** (I added no test file).

## 6. What I could not honestly close

**`tests/Schema/FidelityAuditIsCurrentTest.php` is RED on `HEAD`, before any of my work or the swarm's.** I proved this on a pristine `git archive HEAD` checkout with neither my file nor the swarm's. Root cause, measured:

- The test runs the tool with `--format=json --no-write` and **no `--engine=mysql`** → SQLite: `comparisons=49, DELIBERATE=8`
- The committed report is a **MySQL** artifact (`| engine | mysql |`, line 29) → `comparisons=50, DELIBERATE=9`

So the test structurally cannot pass on the current tree, and the assertion your brief calls "the only thing catching the drift" has not been catching it — it is the drift, live. It is in shard-8, so CI should already be red there. My gate does not touch this test and does not make it worse; the correct fix is to make the test pass `--engine=mysql` (it is in `ci/phpunit-shards.json`, so the partition stays exact either way). I left it alone deliberately: it is not in my file's write scope, and the swarm is mid-flight on `tests/`. **This needs an owner.**

Also worth flagging: `timeout-minutes: 15` is derived from the measured 101-105s gate runtime plus setup, not inherited from db-tracks' 30m — that number is sized for a 1925s PHPUnit track this job does not run. Not committed, not pushed, per instructions.
