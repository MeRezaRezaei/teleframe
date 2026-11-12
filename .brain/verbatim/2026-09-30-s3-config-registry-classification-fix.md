You are an L1 agent owning ONE small, precisely-specified fix: classify 6 config keys that CI rejected as unclassified. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39g2-config-registry
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39g2-config-registry
A parent polls that file to decide whether you are alive. Silent ~15 minutes and the parent cancels you and discards your work. (A previous agent on this exact goal was killed by a parent interruption, so nothing exists yet — start from scratch.)

CHILD LEVEL: L1. One goal, no subagents, no widening.

THE SITUATION: a commit earlier today added an S3 config block (`teleframe.tstore.s3.*`) to `src/Laravel/config/teleframe.php`. This repo has a config-governance gate requiring EVERY declared config key to be classified in a registry with evidence. The six new keys were never registered, so the gate is RED — and it is the ONLY reason the entire CI pipeline is red. This is a genuine regression introduced today, caught by real CI (GitLab pipeline 810). You are fixing it.

THE EXACT CI FAILURE (verbatim, pipeline 810 job verify:8.3, commit 86d7b895):
```
There were 2 failures:

1) MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::test_every_declared_key_is_classified
config key(s) declared but never classified by the dead-config audit:
  teleframe.tstore.s3.bucket
  teleframe.tstore.s3.endpoint
  teleframe.tstore.s3.key
  teleframe.tstore.s3.region
  teleframe.tstore.s3.secret
  teleframe.tstore.s3.use_path_style
Add each to ConfigKeyRegistry::READ / DEAD / READ_BUT_IGNORED /
READ_CONDITIONAL, with the file:line that reads it (or the proof
that nothing does). An unclassified key is how this defect class grows.
/…/tests/Config/DeclaredKeyCoverageTest.php:37

2) …::test_the_registry_still_covers_the_whole_declared_surface
Failed asserting that actual size 168 matches expected size 162.
/…/tests/Config/DeclaredKeyCoverageTest.php:148

FAILURES! Tests: 3789, Assertions: 42303, Failures: 2, Skipped: 62.
```
Both failures share one root cause. Reproduced locally: `timeout -k 5 200 vendor/bin/phpunit tests/Config/` → `Tests: 52, Assertions: 108, Failures: 2`.

WHAT TO DO:
1. Find and READ IN FULL both `ConfigKeyRegistry` (referenced as `ConfigKeyRegistry::classification()`, `::ROW_CONTAINERS`, `::declaredKeys()`, with buckets READ, DEAD, READ_BUT_IGNORED, READ_CONDITIONAL) and `tests/Config/DeclaredKeyCoverageTest.php`. Understand the contract each bucket demands, and find whether any size/count is hard-coded (failure 2 is 168 actual vs 162 expected).
2. Classify each of the six keys in whichever bucket is TRUTHFUL, with the `file:line` that reads it. Do NOT pick a bucket to make the test green — the gate exists because an unclassified key is how a dead-config defect class grows, so a wrong classification is worse than none. Find the real read sites: the `S3GatewayContract` binding in `src/Laravel/Providers/TeleframeServiceProvider.php` (the block around line 676 resolving `teleframe.tstore.s3`), consumed by BOTH `MinioHotCache` and the new `S3DurableVault` backup tier. For each key decide: READ unconditionally, READ conditionally (e.g. only when a driver is selected), or genuinely READ_BUT_IGNORED somewhere. Report the evidence for each choice.
3. If a hard-coded count must change (failure 2), update it to match reality. Never delete or weaken a gate to make it pass.

VERIFY:
 1. `timeout -k 5 200 vendor/bin/phpunit tests/Config/` → fully green, 0 failures. Report the count.
 2. Run it twice to prove determinism.
 3. Regression: `timeout -k 5 400 vendor/bin/phpunit tests/Laravel/Store/ tests/Backup/` must stay green — your registry entries must not misdescribe code those suites exercise.
 4. PROVE the gate was not weakened: remove one of your six new entries, run, see it RED, restore it. Report both outputs.

FILES YOU MAY EDIT: ONLY the file defining `ConfigKeyRegistry` (find it; likely under src/Laravel/ or src/Config/). If a change is legitimately needed in `tests/Config/DeclaredKeyCoverageTest.php` (e.g. a hard-coded count) you MAY edit that too, but say so and justify it. Change NOTHING else — not the S3 gateway, the vault, the config values, or anything under src/Teleframe/.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, one test file 200, two-directory suite 400). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the FULL suite — that is GitLab CI's lane (~6 min there). Bounded targeted runs only.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never touch .env or any credential. Never read or print secret VALUES — only key names if you need to check a variable's existence.
- Never ask a question — find and print the answer. Scratch files only under /tmp.

DELIVERABLE: (a) where ConfigKeyRegistry lives and the contract each bucket requires, (b) the classification chosen for each of the six keys with file:line evidence, (c) any count assertion updated and why that was legitimate, (d) green runs with exit codes plus the regression, (e) red/green proof the gate was not weakened, (f) honest limits.

I'll start with the heartbeat, then read the files.

All six are read at one place. Classifying as READ.

Now update the header note and the count assertion.

Also update the registry's class-level "WHAT CHANGED" note for honesty.

Green. Second run for determinism plus the regression suite.

Now the anti-weakening proof: remove one entry, expect red, restore.

Done. Report:

**(a) Where the registry lives, and the contract per bucket**

`tests/Config/ConfigKeyRegistry.php` — four flat `const` lists, merged by `classification()` into `key => class`:
- `READ` — wired, value reaches behaviour. Guarded by `DeadKeyRegressionTest` only in the sense that a key wrongly parked in DEAD gets caught.
- `DEAD` — declared, documented, read by nothing. **Contract:** its own config comment must carry a dishonest marker (`marksAsDishonest()` — dead/inert/read-but-ignored/read only/conditionally read), enforced by `DeclaredKeyCoverageTest::test_a_dishonest_key_declares_that_it_is`. So DEAD is not free: it forces an honest comment in the config file.
- `READ_BUT_IGNORED` — read, then absorbed by boolean algebra or discarded. Same comment contract; currently empty by design.
- `READ_CONDITIONAL` — the reader only reaches the row when a sibling key is set. Same comment contract.
- `ROW_CONTAINERS` — shapes treated as leaves (`teleframe.app.apps` etc.), not classification.

Failure 2 was a hard-coded count in `DeclaredKeyCoverageTest.php:146-153`, an intentional mass-deletion guard.

**(b) Classification — all six READ**, one shared reader:

`src/Laravel/Providers/TeleframeServiceProvider.php:726` does `$s3 = $config->get('teleframe.tstore.s3');` and `:729-734` index each leaf straight into the `AwsSdkS3Gateway` constructor. That is the (B) parent-block-plus-leaf-index shape `DeadKeyRegressionTest::readersOf()` counts as a reader. Each key reaches behaviour, not just the constructor: `AwsSdkS3Gateway::client()` `:121-130` passes region/endpoint/use_path_style/key/secret to `S3Client`; `get/put/delete/list` `:64-107` all read `$this->config['bucket']`. Consumers: `MinioHotCache` and the new `S3DurableVault`.

Why not the other two: not READ_BUT_IGNORED — no `||`/absorption, the value is forwarded verbatim (the `??` at `:729-734` is a null-default fallback on a missing array index, not absorption of a present value). Not READ_CONDITIONAL — the block is consumed whenever the gateway is resolved, which is a resolution-time posture; the registry's own `teleframe.tstore.amqp.*` rows are read only inside `if ($driver === 'amqp')` and are still READ, so this matches the established precedent.

**(c) Count assertion updated:** `162 → 168` declared, `152 → 158` READ. Legitimate: the declared surface genuinely grew by 6 (the S3 block was added to the config file earlier today); the gate's own docblock records every such prior adjustment. No gate weakened or deleted — both assertions kept, both new values strictly larger.

**(d) Runs**
- `tests/Config/` run 1: `OK (52 tests, 112 assertions)`, exit 0. (Was `Tests: 52, Assertions: 108, Failures: 2`.)
- run 2, identical: `OK (52 tests, 112 assertions)`, exit 0 — deterministic.
- Regression `tests/Laravel/Store/ tests/Backup/`: `Tests: 207, Assertions: 1134, Skipped: 1`, exit 0, 59.8s. (The skip is pre-existing, not caused by these entries.)

**(e) Gate not weakened, proven:** deleted only `teleframe.tstore.s3.region` from `READ` → `Failures! Tests: 52, Assertions: 109, Failures: 2`, exit 1, with both the unclassified-key message *and* the count guard (`157 vs 158`) firing. Restored → green, exit 0.

**(f) Honest limits**
- Files changed: `tests/Config/ConfigKeyRegistry.php` (six READ entries + two docblocks) and `tests/Config/DeclaredKeyCoverageTest.php` (two count literals + docblock). Nothing else. Nothing staged, committed, or pushed.
- I classified from the read sites, not from test expectations — but the six readers all sit in one binding closure, so "all six are READ" is a single-point-of-failure judgment: if a future change moves the S3 block behind a driver gate, these become READ_CONDITIONAL and only a human reviewing the binding will notice. The registry does not mechanically enforce conditionality.
- `tests/Config/` is not the only consumer of the registry; I did not run the full suite or `composer verify` (CI's lane, per instructions), so a failure elsewhere caused by these edits remains possible — though nothing outside these two files was touched.
- Line numbers cited are from the current tree; they are evidence in a comment, not pinned assertions.
