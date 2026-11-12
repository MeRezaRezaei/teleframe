You are an L1 agent owning ONE small, precisely-specified fix: classify 6 config keys that CI rejected as unclassified. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39g-config-registry
As your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39g-config-registry
A parent polls that file to decide whether you are alive. Silent ~15 minutes and the parent cancels you and discards your work.

CHILD LEVEL: L1. One goal, no subagents, no widening.

THE SITUATION: a commit earlier today added an S3 config block (`teleframe.tstore.s3.*`) to `src/Laravel/config/teleframe.php`. This repo has a config-governance gate that requires EVERY declared config key to be classified in a registry, with evidence. The six new keys were never registered, so the gate is RED — and it is the only reason the whole CI pipeline is red. This is a genuine regression I introduced, caught by real CI, and you are fixing it.

THE EXACT CI FAILURE (verbatim from GitLab pipeline 810, job verify:8.3, on commit 86d7b895):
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
Both failures are the SAME root cause and both should be fixed by one change. Reproduced locally: `vendor/bin/phpunit tests/Config/` → `Tests: 52, Assertions: 108, Failures: 2`.

WHAT TO DO:
1. Find `ConfigKeyRegistry` (the test references it as `ConfigKeyRegistry::classification()`, `::ROW_CONTAINERS`, `::declaredKeys()`, with buckets `READ`, `DEAD`, `READ_BUT_IGNORED`, `READ_CONDITIONAL`). READ THE CLASS IN FULL and read `tests/Config/DeclaredKeyCoverageTest.php` in full to understand the contract exactly — especially what evidence each bucket demands and whether a size/count assertion is hard-coded anywhere (failure 2 is a count mismatch: 168 actual vs 162 expected).
2. Classify each of the six keys in whichever bucket is TRUTHFUL, with the `file:line` that reads it. Do NOT guess the bucket to make the test green — the point of this gate is that an unclassified key is how a dead-config defect class grows, so a wrong classification is worse than none. Determine the truth for each key by actually finding the read sites:
   - `teleframe.tstore.s3.endpoint` / `.region` / `.bucket` / `.use_path_style` / `.key` / `.secret` are read by the `S3GatewayContract` binding in `src/Laravel/Providers/TeleframeServiceProvider.php` (the block around line 676 that resolves `teleframe.tstore.s3`), and the binding is consumed by BOTH `MinioHotCache` and the new `S3DurableVault` backup tier.
   - Establish for yourself whether each is READ unconditionally, READ conditionally (e.g. only when a driver is selected), or genuinely READ_BUT_IGNORED anywhere. Report what you find and why you chose each bucket.
3. If the count assertion (failure 2) is a hard-coded number anywhere, update it to match reality rather than deleting the assertion. Never delete or weaken a gate to make it pass.

VERIFY:
 1. `timeout -k 5 200 vendor/bin/phpunit tests/Config/` → must be fully green, 0 failures. Report the count.
 2. Run it a second time to be sure it is deterministic.
 3. Regression: `timeout -k 5 400 vendor/bin/phpunit tests/Laravel/Store/ tests/Backup/` (the S3 tier's own suites) must stay green — your registry entries must not misdescribe code those tests exercise.
 4. PROVE you did not weaken the gate: show that the registry change is additive and that the test would still fail if you deleted one of your six new entries (revert one entry, run, see it red, restore). Report both outputs.

FILES YOU MAY EDIT: ONLY the file that defines `ConfigKeyRegistry` (find it — it may live under src/Laravel/ or src/Config/). If it turns out the fix also legitimately requires a change in `tests/Config/DeclaredKeyCoverageTest.php` (for example a hard-coded count), you MAY edit that too, but say so explicitly and justify it. Change NOTHING else — do not touch the S3 gateway, the vault, the config file's values, or anything under src/Teleframe/.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, one test file 200, a two-directory suite 400). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the FULL phpunit suite — that belongs to GitLab CI and takes ~6 minutes there. Bounded targeted runs only.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never touch .env or a real Telegram session string.
- Never ask a question — find and print the answer. Scratch files only under /tmp.

DELIVERABLE, in full: (a) where ConfigKeyRegistry lives and the contract each bucket requires, (b) the exact classification you chose for each of the six keys with the file:line evidence that justifies it, (c) any count/assertion you had to update and why it was legitimate, (d) the green runs with exit codes plus the regression, (e) the red/green proof that the gate was not weakened, (f) honest limits.

I'll start with the heartbeat, then investigate.

Heartbeat works. Now finding the registry.

Contract understood. Now the truth: where are the s3 keys actually read?
