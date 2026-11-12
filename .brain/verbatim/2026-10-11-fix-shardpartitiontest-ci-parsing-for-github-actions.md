You are a CHILD AGENT at level L2. You own ONE narrow thing: repair `tests/Concerns/ShardPartitionTest.php`, whose CI parsing still reads `.gitlab-ci.yml` after CI moved to GitHub Actions. You may nest one L3 subagent. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The defect, measured on a pristine `git archive HEAD` checkout (so it predates any uncommitted work)
```
1) …ShardPartitionTest::the_ci_matrix_runs_exactly_the_shards_the_config_declares
   no shard matrix found in .gitlab-ci.yml — the parse is wrong, not the repo
   Failed asserting that two arrays are not identical.
   tests/Concerns/ShardPartitionTest.php:107
```
The same file has at least one more failure in this class; enumerate them yourself rather than assuming.

CI moved to GitHub Actions in commit `ddbdef18`. The jobs now live in:
| File | Dialect | Commands live in |
|---|---|---|
| `.gitlab-ci.yml` | GitLab | `script:` (top-level job keys) |
| `.github/workflows/verify-php.yml` | Actions | `steps[*].run` (under a nested `jobs:` map) |
| `.github/workflows/db-tracks.yml` | Actions | `steps[*].run` |
| `.github/workflows/regen-gates.yml` | Actions | `steps[*].run` |
| `.github/workflows/security.yml` | Actions | `steps[*].run` |
| `.github/workflows/fidelity-audit.yml` | Actions | `steps[*].run` (added today; the `fidelity-audit` job) |

**A prior repair already solved this problem for the standalone gate** and its reasoning is the precedent you should follow rather than reinvent: `bin/verify-shard-partition.php` gained `ciDefinitions()`, which globs `.github/workflows/*.{yml,yaml}` plus `.gitlab-ci.yml`, parses each, and flattens BOTH dialects to one shape — job id => the command text that job executes (`gitlabJobs()` extracts `script:`; `actionsJobs()` walks `jobs.<id>` collecting every `run:`). It then reports `SHARD PARTITION OK — every collected test is run by exactly one shard` and exits 0.

**Read `bin/verify-shard-partition.php` before you write anything.** Your job is to bring the PHPUnit twin to the same correctness — NOT to weaken it.

## Rules
- **Do not weaken the test.** Its purpose is that every collected test is run by exactly one shard, and that a shard cannot fail without failing the pipeline. Both assertions must survive, now actually working.
- The test currently "passes" the shard matrix by finding nothing and then asserting emptiness — that is a vacuous pass, and the failure message already says "the parse is wrong, not the repo". Make it find the REAL matrix and assert against it.
- Reuse the same dialect-flattening approach as the standalone script. If the test can call the same logic rather than duplicating it, prefer that; if it must duplicate it, say why.
- **Prove it.** Break something the test should catch and show it FAILS, then restore and show it PASSES. Two controls minimum:
  (a) point a shard entry at a path that does not exist, or remove a path from a shard so a collected test is owned by nobody;
  (b) make a shard permitted to fail without failing the pipeline (if that is expressible in the config).
  Report both halves verbatim.
- Also confirm `php bin/verify-shard-partition.php` still exits 0 and that the two agree on the shard contents.

## Hard constraints
- Edit `tests/Concerns/ShardPartitionTest.php` (and, only if you extract shared logic, `bin/verify-shard-partition.php` — say so explicitly if you do). Do NOT edit any CI YAML: a concurrent swarm is mid-flight on them.
- A concurrent swarm shares this worktree — do not touch or stage `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Background long runs to `/tmp/*.log` and poll. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.

## Return
1. Every failing test in that class, with its message.
2. What the CI parsing now reads, and how you made it dialect-blind.
3. **Both negative controls, verbatim.**
4. The class's verbatim result, plus `verify-shard-partition.php`'s exit and whether the two agree.
5. Anything you could not honestly close, with the reason.

I'll start by reading the current state of the test and the standalone script that solved this.

`.gitlab-ci.yml` still exists (45KB) — so the move may be partial. Let me enumerate the actual failures first.

4 failures, not 1. The shard jobs are gone from `.gitlab-ci.yml`. Let me find where they went.

Found it: `verify-shards` and `verify-shard-rollup` are now Actions jobs in `verify-php.yml`. Let me read their definitions.

Four failures, all GitLab-dialect-specific. Let me gather the remaining details before deciding on shared vs duplicated logic.

Let me check whether adding a shared file would trip the public-surface gate or any file-enumerating test.

No gate enumerates `bin/*.php`, and `bin/**` is already in the public manifest. Let me verify the specific Actions keys I'll assert on.

The workflow YAML itself documents the dialect mapping. Let me read it.

The workflow YAML itself names this test as the thing to repoint, and specifies exactly three absences to assert. Let me capture a baseline before refactoring.

I have the full picture. Now let me write the shared dialect-blind layer, extracted from the standalone script.

Now update `bin/verify-shard-partition.php` to consume the shared file rather than its own copy.

Name collision — the shared file exports `ciDefinitions` too. Let me remove the script's wrapper entirely.

Now `verifyOwnerRuns` reads `$definition['jobs'][...]` which is now a body, not command text. Let me fix that and add the require.

Now add the `require_once` next to the existing autoload bootstrap.

Byte-identical output, exit 0. Now rewrite the test to use the shared reader.

The test calls those global functions, so it must load the shared file explicitly.

48 assertions (was 40). Before trusting it, let me verify the matrix read is real, not vacuous.

Now the negative controls. I must not edit CI YAML in the shared worktree, so I'll build a hardlink sandbox.

`vendor/bin` exists but is incomplete — the hardlink copy raced. Let me re-copy vendor properly.

Sandbox is clean. **Control (a)**: point a shard at a path that does not exist.

`tests/Ingest` isn't literally a shard path. Let me pick a real one.

Control (a) fires. Let me restore, then add a matrix control that specifically exercises the test that was vacuous.

That is the exact assertion that was vacuous, now catching a real gap. **Control (b)**: permit a shard to fail quietly.

Both required controls pass. Let me verify the step-level and fail-fast variants too, since I claim those are covered.

The step-level control produced no match — let me check what actually happened there.

The step-level control did not fire. Let me find out whether the injection actually landed.

My anchor had quotes the source doesn't have, so nothing was injected. Redoing it correctly:

Step-level escape caught too. Let me verify the two remaining new assertions (timeout, publishes-always) actually fire, then restore.

All six controls fire. Now the non-vacuity guard — the exact defect that was reported:

Both guards fire. Now restore the sandbox, confirm green, and run the full gates on the real worktree.

CI YAML untouched. Now the full gates.

phpstan shows 1000+ errors — I must confirm that's not mine. It analyses `src` only, which I never touched.

phpstan noise is pre-existing on pristine HEAD — unrelated to my change. Let me run the remaining gates affected by adding a file to `bin/`.

The gate's exit 1 needs attribution — let me confirm it's pre-existing and not caused by my new file.

Identical (511) before and after — my file adds zero violations, and the exit-1 is pre-existing at HEAD. Now the full suite.

Failures appearing — I need to determine whether they're mine. Let me wait for completion.

Let me wait for the run to finish while noting the failures are in an unrelated area (mirror FK).

Let me check a real risk I haven't verified: whether other bin scripts depend on functions I moved.

No other script depended on the moved functions. Let me verify the shard runner that shells out to the proof still works.

Slow suite (DB tracks). While it finishes, let me prepare attribution — extract which classes fail.

Let me start the same suite on a pristine HEAD clone in parallel, for direct attribution.

Both runs progressing. Let me keep polling.

A concurrent swarm is saturating this machine. Let me check whether my full-suite run survived.

My full-suite run hit its 3000s timeout at 34% — the machine is saturated by a concurrent swarm. Let me run the tests actually in my blast radius instead.

Only `ShardPartitionTest` reads my files. Let me attribute the unrelated failures by running the same subset at HEAD vs mine.

Only my file is in the blast radius, but let me prove the unrelated failures aren't mine by running the full suite with a generous timeout and a JUnit log.

HEAD shows the same `F` pattern in the same area. Let me keep polling.
