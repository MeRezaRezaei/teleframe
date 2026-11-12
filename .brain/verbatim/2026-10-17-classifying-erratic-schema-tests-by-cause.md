STEP 1 of brain-test-smells: classify Erratic Tests by CAUSE, on tests/Schema. Repo: /home/codeh/Documents/projects/teleframe

WHY THIS AREA: `timeout -k 5 900 vendor/bin/phpunit tests/Schema` returned exit 124 (timed out at 900s, ~46% complete, 252/543). Until a test passes and fails DETERMINISTICALLY, no other fix can be verified — you cannot tell "my fix worked" from "it was flaky that run". So this lane establishes reproducibility before anything is optimised. Speed is NOT the target; determinism is.

SCOPE: tests/Schema only, plus whatever it needs to read. Do NOT edit tests or src — this is a classification lane. You MAY write one report file.

METHOD, in this order:
1. Establish whether the timeout is REAL and REPRODUCIBLE. Run it once more with a larger budget (exit 124 is a named failure, not a result — report it). If it completes, record the wall time.
2. Bisect by SUBDIRECTORY, not by file: run `tests/Schema` children one at a time with a per-run timeout sized to each, and report which child dominates. We know `tests/Schema/Mirror` alone exceeded 900s in a prior run, and `tests/Schema/Mirror/HorizontalEntityRelationsTest.php` completes in ~22s.
3. For each area that times out, determine whether it is (a) simply SLOW-and-deterministic, or (b) genuinely ERRATIC. The corpus's classification order — use it and state it as a hypothesis, not a verdict:
   - fails to compile -> Interface Sensitivity
   - backing out the latest change makes it green -> Behavior Sensitivity
   - it is fixture data -> Data Sensitivity
   - passed until the clock or an external system changed -> Context Sensitivity
   - degrades progressively as more tests run -> Resource Leakage (set the pool to 1 and see if it fails SOONER)
4. Test the Resource Leakage hypothesis explicitly where you suspect it: does the area get SLOWER as more of it runs? Run a large subset, then a smaller one, and compare wall time per test. Progressive degradation is the signature.
5. `preg_*()` is BANNED in src/Core, src/Teleframe and src/Schema is allowed but prefer none — do not introduce regex anywhere.

DELIVERABLE — `.brain/evidence/2026-10-17-step1-erratic-classification.md`:
- table: subdirectory | wall time | tests | exit | verdict (slow-deterministic / erratic / unknown) | classification hypothesis | evidence
- an explicit statement of what you could NOT determine and why
- the ranked list of the 3 subdirectories that would repay attention first, with the measured numbers behind the ranking

CRITICAL RULES:
- Never run the full suite. Never `composer verify`. `timeout -k 5` sized to each command; report exit 124 honestly rather than substituting a full-suite run.
- Wall times measured under load are not comparable to idle ones. Say which machine state each number came from.
- Do NOT fix anything. Classify and report; the fix is a later lane.

REPORT BACK: is the tests/Schema timeout reproducible, which subdirectory dominates with its measured wall time, whether Resource Leakage is confirmed or ruled out, and what you could not determine.

I'll start by orienting myself in the repo and establishing the baseline structure.

Load average is 5.07 on 16 cores — the machine is **not idle**, and that directly affects wall-time comparability. Let me set the goal first, then check for competing lanes.

**Important:** another lane is concurrently running phpunit (`Bus Handler Identity Realtime`, 600s each, writing to `~/tmp/tf-rev/`). That is the load source. Let me check whether Schema tests share a database with it.

Mechanism found: `RunsMigrations::truncateDatabaseTables()` runs `migrate:fresh` per test **class** (trait statics are per-class). Let me confirm the Mirror base class, then start the reproducibility run.

Background run started. Note `RelationConstraintTestCase` uses `ShippedStoreSchema::capsuleFor()` on a plain PHPUnit TestCase — let me read that, it's the likely cost centre.

`capsuleFor()` builds a fresh in-memory SQLite and runs the full DDL **on every call, with no cache**. Let me map the callers and check whether the container/facade restore is universal.

Run is progressing. Blocking wait rather than polling:

46% — and the prior run also reported **252/543 (46%)** at the 900s cutoff. Same position. Let me keep waiting.
