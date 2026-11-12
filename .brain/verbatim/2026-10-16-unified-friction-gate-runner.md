In /home/codeh/Documents/projects/teleframe, build ONE command that runs every friction gate this repo already has, so finding friction stops being manual labour.

THE PROBLEM YOU ARE SOLVING (measured, do not re-litigate): `composer verify` runs only 4 things — scan-credentials, the full phpunit suite, phpstan, standalone-smoke. It does NOT run bin/verify-shard-partition.php, bin/check-public-surface.php, bin/audit-fidelity.php, bin/reap-orphan-tests.php, bin/ci-definitions.php's consumers, or the regeneration-idempotence gate — which AGENTS.md itself admits is "not currently invoked by any workflow". The gates that find frictions exist but are not assembled, so the operator finds friction by hand.

DELIVERABLE: a new `bin/friction-gate.php`. Requirements:
1. No arguments = the FAST tier only (must finish in well under 2 minutes; every check in it must be seconds-scale). `--tier=full` adds the affordable slow checks. `--list` prints the inventory without running. `--selftest` proves the runner's own reporting works.
2. It DISCOVERS its checks, never hardcodes a list that can rot — model it on bin/ci-definitions.php, which already solves exactly this problem for CI dialects. A check that silently stops running is worse than no check: fail loudly if a definition cannot be read.
3. Each check carries a one-line `why` string saying what frictiction class it catches.
4. Output is a compact table (name, tier, exit code, seconds) then a RANKED list of failures, worst first. Exit 1 if any check fails, 0 if all pass. A timeout on a check is reported as a distinct TIMEOUT outcome, never as a pass.
5. Include these existing gates in the appropriate tier: bin/standalone-smoke.php, bin/scan-credentials.php, bin/verify-shard-partition.php, bin/check-public-surface.php, bin/reap-orphan-tests.php, and the regeneration idempotence check from AGENTS.md (`php bin/regenerate --out=/tmp/regen-a && php bin/regenerate --out=/tmp/regen-b && diff -r`). Put the idempotence one in the `full` tier because it is slow, but it MUST be in the inventory.
6. Every check you invoke must carry a timeout — use PHP's own bounded process execution or exec with a timeout. Never let one hung gate hang the runner.

Constraints: zero regex under src/ and src/Core/ — but bin/ and src/Laravel/, src/Schema/, src/Bot/ are allowed, so keep this file free of src/ edits entirely. Plain PHP, no new dependencies. Do not commit.

PROOF, not assertion: run the runner and paste its real output for the fast tier. Then prove it can go red — `--selftest` must show at least one check reported as failing on a deliberately broken input, or you construct that demonstration explicitly and paste it. A runner nobody saw fail is not evidence.

Write .brain/evidence/2026-10-15-friction-gate-runner.md with the design, the inventory table, the fast-tier output, and the red demonstration. Reply with only: the fast-tier wall-clock time, the number of checks in each tier, the fast tier's exit code, and the one line proving it can go red.

I'll start by probing the repo to understand what exists.

Now I'll write the runner.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400 canceled the child; bin/friction-gate.php is written, finish the measurement, the red demonstration and the evidence file.

Now the catalogue fixes and the orphaned-claim reclassification.

The self-test caught a real defect in my own runner (exit 127 reported as FAIL, not "never ran"). Fixing:
