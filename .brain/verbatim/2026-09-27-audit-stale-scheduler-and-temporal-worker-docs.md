READ-ONLY documentation accuracy audit in the PHP repo at /home/me/Documents/projects/teleframe (branch main). Another agent is working in this tree right now.

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, `grep`, file reads are fine. No `git add/commit/checkout/stash`.
- Do NOT run the test suite, `vendor/bin/phpunit`, or `composer verify`. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git checkout`/`restore`/`stash` any file — another agent's in-flight work is in the tree.

YOUR SLICE: STALE SCHEDULER / ARMING / TEMPORAL WORKER PROSE. Your level: L2 — do exactly this sweep, nothing else. Do not re-plan, do not widen scope, do not spawn further subagents.

BACKGROUND: A commit 8e6b8c9e ("feat(schedules): three schedule seams could select a driver and none of them armed") made schedule publishing actually ARM jobs (previously describe-only). Its message says a docs/store.md sentence — "It builds a describable publisher, not an armed job. Nothing calls install() on this seam." — became false. A follow-up a1d66042 claims to fix "four more statements" in docs/store.md and docs/usage/integration.md. Then 2350ff61 added a Temporal worker (bin/teleframe-worker, src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php, src/Teleframe/Store/Schedules/Worker/*), 9c44f927 made it serve tstore maintenance jobs, and c536d77b made a tick reach the real service method. A worker also now exists that did not before.

TASK: Find STATEMENTS IN PROSE (docs/**/*.md, CHANGELOG.md, README.md, AGENTS.md, and DOCBLOCKS in src/) that the current code now falsifies, regarding: schedules being "describe-only" / "not armed" / "nothing calls install()" / "no worker" / "no runtime" / "descriptor only"; OR conversely prose that OVERSTATES the worker's coverage (e.g. claiming the worker serves store sync/prune when the code does not, or claiming a workflow type the code does not serve).

Read the CURRENT code to establish truth first: `git show --stat 8e6b8c9e a1d66042 2350ff61 9c44f927 c536d77b`, then read the current files src/Teleframe/Store/Schedules/*.php, src/Teleframe/Store/Schedules/Worker/*.php, bin/teleframe-worker, src/Laravel/Console/TstoreCommand.php, and the current docs/store.md + docs/usage/integration.md + CHANGELOG.md.

Check specifically:
1. Is the a1d66042 "four more statements" fix actually in place? Verify each claimed-fixed sentence is now consistent with code, and confirm no NEW false statement was introduced by the rewrite.
2. Any REMAINING prose describing schedules as describe-only / un-armed / no worker / no install() / "descriptor"/"declares intent" only.
3. Any prose OVERSTATING worker coverage: what workflow types does the worker actually serve (read WorkflowTypeCatalog + TemporalWorker + bin/teleframe-worker)? Does the doc/CHANGELOG claim more, less, or the same? Note any `--buckets` flag rule prose and check it against the code.
4. Any doc claiming a schedule is "opt-in via cron"/"operator must wire cron" that contradicts an armed Temporal workflow.

A finding must be a REAL inconsistency: a doc claiming a number, a capability, a guarantee, or a default that the code contradicts. A wording nit or a missing-but-obvious detail is NOT a finding. Do not manufacture findings. If the docs are accurate, say so briefly.

REPORT BACK a list of findings, each with:
- file:line
- the quoted statement verbatim from the file
- what in the code falsifies it, with the contradicting code file:line
- severity: HIGH (doc tells an operator to do the wrong thing / states a guarantee or capability that does not exist) / MEDIUM (real factual inconsistency: a number, capability, guarantee or default the code contradicts) / LOW (informational)
- what must change

Then a short "WHAT I CHECKED AND FOUND CLEAN" section listing the areas you swept that were accurate, so coverage is auditable. Be specific and proportionate.

I'll start by establishing truth from the commits and current code.

## Objective
- Conduct a read-only L2 accuracy audit of stale scheduler/arming/Temporal-worker prose in `/home/me/Documents/projects/teleframe` on branch `main`.
- Report only real code/prose contradictions, with exact quotes, code evidence, severity, and required changes.

## Important Details
- Do not modify, create, or delete files; another agent is actively working in the tree.
- Allowed git commands include read-only commands such as `git show`, `git diff`, and `git log`; never run `git add`, `git commit`, `git checkout`, `git restore`, or `git stash`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`.
- Do not widen scope, re-plan broadly, or spawn subagents.
- Audit prose in `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, have no `install()` caller, no worker, or no runtime.
- Also find false claims of worker coverage, unsupported workflow types, and inaccurate `--buckets` behavior.
- Establish truth from commits `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`, then current code.
- Specifically verify every sentence claimed fixed by `a1d66042`, and whether its rewrite introduced new falsehoods.
- Check whether “opt-in via cron” or “operator must wire cron” contradicts the armed Temporal workflow.
- Do not report wording nits or merely missing obvious detail.
- Findings require `file:line`, verbatim statement, contradicting `code file:line`, severity, and what must change.
- Severity definitions: HIGH = operator guidance/guarantee/capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Include a specific “WHAT I CHECKED AND FOUND CLEAN” section.

## Work State
### Completed
- Inspected the commit message/stat output for `8e6b8c9e`; it states all three schedule seams were previously describe-only and explicit `--install` arming was added.
- Inspected the commit message/stat output for `a1d66042`; it claims four stale statements in `docs/store.md` and `docs/usage/integration.md` were rewritten around explicit schedule installation.
- No files were changed.

### Active
- Establishing current code truth for arming and Temporal worker behavior before evaluating prose.
- Current worker coverage, `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, and remaining stale claims are not yet fully inspected.

### Blocked
- (none)

## Next Move
1. Run bounded read-only `git show --stat` inspection for `2350ff61`, `9c44f927`, and `c536d77b`.
2. Read current scheduler/worker code and target prose with line numbers, then verify `a1d66042`, search remaining stale/overstated claims, and produce the requested findings plus clean-coverage report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule driver and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: workflow catalog and worker runtime, including `WorkflowTypeCatalog` and `TemporalWorker`.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: executable worker entry point and argument handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: tstore maintenance schedule commands and installation flow.
- `/home/me/Documents/projects/teleframe/docs/store.md`: stale arming claims and follow-up rewrites.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/src/`: docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 accuracy audit of scheduler/arming/Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Report only substantive code/prose contradictions, with exact quotes, evidence, severity, and required changes.

## Important Details
- Do not modify, create, or delete files; another agent is actively working in the tree.
- Allowed git commands are read-only (`git show`, `git diff`, `git log`); never run `git add`, `git commit`, `git checkout`, `git restore`, or `git stash`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`.
- Do not widen scope, broadly re-plan, or spawn subagents.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker, or lack runtime.
- Find false worker-coverage claims, unsupported workflow types, and inaccurate `--buckets` behavior.
- Establish truth from commits `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`, then current code.
- Verify every sentence claimed fixed by `a1d66042` and whether its rewrite introduced new falsehoods.
- Check whether “opt-in via cron” or “operator must wire cron” contradicts the armed Temporal workflow.
- Do not report wording nits or merely missing obvious detail.
- Findings require `file:line`, verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance/guarantee/capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Include a specific “WHAT I CHECKED AND FOUND CLEAN” section.

## Work State
### Completed
- Inspected commit `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected commit `a1d66042`: it claimed to rewrite four stale statements in `docs/store.md` and `docs/usage/integration.md` around explicit schedule installation.
- Inspected commit `2350ff61`: added `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, honest worker disclosure, and initially acknowledged unserved workflow types.
- Inspected commit `9c44f927`: added `StorePruneActivity` and `StoreSyncActivity`; claimed `ACKNOWLEDGED_UNSERVED` became empty while retaining stronger gap detection.
- Inspected commit `c536d77b`: added explicit `--bootstrap=PATH` and `--seam-file=PATH` host routes, retained named default refusal, added binding validation, and bound the scheduled backup target to the same `DatabaseTarget::class` target used by manual dumps.
- No files were changed.

### Active
- Reading current scheduler/worker source and target prose with line numbers to verify commit claims against the present tree.
- Verifying `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, and current prose claims.
- Evaluating the `a1d66042` rewrites and searching for remaining stale or overstated claims.

### Blocked
- (none)

## Next Move
1. Read the current schedule, worker, activity, binding, and target documentation/source with numbered lines.
2. Verify the `a1d66042` statements, search remaining stale/overstated claims, and produce findings plus the required clean-coverage section.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule driver and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: `WorkflowTypeCatalog`, `TemporalWorker`, workflow/activity coverage, and runtime behavior.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/src/`: docblock and implementation audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only L2 accuracy audit of scheduler/arming/Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Verify current code and documentation, then report only substantive contradictions with exact evidence, severity, and required changes.

## Important Details
- Treat `AGENTS.md` and `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` as existing working-tree modifications by another agent; do not alter them.
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Use only read-only git commands: `git show`, `git diff`, and `git log`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every shell command with `timeout -k 5 <secs> <cmd>`.
- Do not widen scope, re-plan broadly, or spawn subagents.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker, or lack runtime.
- Check false worker-coverage claims, unsupported workflow types, inaccurate `--buckets` behavior, and whether “opt-in via cron” or “operator must wire cron” contradicts the armed Temporal workflow.
- Establish truth from commits `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`, then compare with current code.
- Verify every sentence claimed fixed by `a1d66042` and whether its rewrite introduced new falsehoods.
- Findings require `file:line`, a verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance/guarantee/capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Include a specific “WHAT I CHECKED AND FOUND CLEAN” section; omit wording nits and merely missing obvious detail.

## Work State
### Completed
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected `a1d66042`: reviewed its rewrite of four stale statements in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`: verified the added `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection was retained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH` routes, named-default refusal, binding validation, and scheduled backup use of the same `DatabaseTarget::class` target as manual dumps.
- Confirmed the current branch is `main`; latest observed log includes `16bcc62e`, `89262667`, `c536d77b`, `442be577`, `d88e970c`, `a94f90c7`, `cab000e9`, and `4190089a`.
- Listed the current `src/Teleframe/Store/Schedules/**/*.php` files; no files were changed by the audit.

### Active
- Read current scheduler, worker, activity, binding, command, and target files with line numbers.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, and current schedule/worker prose.
- Search remaining documentation and docblocks for stale, overstated, or newly introduced claims.
- Prepare the final findings and “WHAT I CHECKED AND FOUND CLEAN” section.

### Blocked
- (none)

## Next Move
1. Read the relevant current source and prose files with numbered lines, including schedule installation, worker registration, workflow/activity bindings, and `--buckets` handling.
2. Compare claims against code and commit history, classify only substantive issues, and produce the evidence-based audit report without modifying files or running tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule driver, explicit installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: `WorkflowTypeCatalog`, `TemporalWorker`, workflow/activity coverage, bindings, and runtime behavior.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional prose audit target and existing working-tree modification.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and existing working-tree modification.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll read the relevant source and prose files to complete the accuracy audit.

## Objective
- Complete the read-only L2 accuracy audit of scheduler/arming/Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Compare current code and documentation against relevant history, then report only substantive contradictions with exact evidence, severity, and required changes.

## Important Details
- Treat `AGENTS.md` and `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` as existing working-tree modifications by another agent; do not alter them.
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Use only read-only git commands: `git show`, `git diff`, and `git log`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every shell command with `timeout -k 5 <secs> <cmd>`.
- Do not widen scope, re-plan broadly, or spawn subagents.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker, or lack runtime.
- Check false worker-coverage claims, unsupported workflow types, inaccurate `--buckets` behavior, and whether “opt-in via cron” or “operator must wire cron” contradicts the armed Temporal workflow.
- Establish truth from commits `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`, then compare with current code.
- Verify every sentence claimed fixed by `a1d66042` and whether its rewrite introduced new falsehoods.
- Findings require `file:line`, a verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance/guarantee/capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Include a specific “WHAT I CHECKED AND FOUND CLEAN” section; omit wording nits and merely missing obvious detail.

## Work State
### Completed
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected `a1d66042`: reviewed its rewrite of four stale statements in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`: verified the added `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection was retained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH` routes, named-default refusal, binding validation, and scheduled backup use of the same `DatabaseTarget::class` target as manual dumps.
- Confirmed the current branch is `main`; latest observed log includes `16bcc62e`, `89262667`, `c536d77b`, `442be577`, `d88e970c`, `a94f90c7`, `cab000e9`, and `4190089a`.
- Located the current schedule implementation and worker classes under `src/Teleframe/Store/Schedules/**/*.php`, including `StoreMaintenanceScheduleSpec.php`, schedule clients/publishers, `WorkflowTypeCatalog.php`, and workflow/activity classes.
- Confirmed `/home/me/Documents/projects/teleframe/bin/teleframe-worker` exists.
- No files were changed by the audit.

### Active
- Read current scheduler, worker, activity, binding, command, and target files with numbered lines.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, and current schedule/worker prose.
- Search remaining documentation and docblocks for stale, overstated, or newly introduced claims.
- Prepare the final findings and “WHAT I CHECKED AND FOUND CLEAN” section.

### Blocked
- (none)

## Next Move
1. Read the relevant current source and prose files with numbered lines, including schedule installation, worker registration, workflow/activity bindings, and `--buckets` handling.
2. Compare claims against code and commit history, classify only substantive issues, and produce the evidence-based audit report without modifying files or running tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, explicit installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and existing working-tree modification.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: `WorkflowTypeCatalog`, `TemporalWorker`, workflow/activity coverage, bindings, and runtime behavior.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional prose audit target and existing working-tree modification.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I have clear next steps — continuing the read-only audit. Starting with the current code truth.

## Objective
- Complete the read-only L2 audit of scheduler, arming, and Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Compare current source and documentation with relevant history, reporting only substantive contradictions with exact evidence, severity, and required changes.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter `AGENTS.md`, `StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`; latest `git status --short` reports `M AGENTS.md` and `M src/Laravel/config/notify.php`.
- Use only read-only git commands: `git show`, `git diff`, and `git log`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker/runtime, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Establish historical truth from `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; verify every sentence changed by `a1d66042` for newly introduced falsehoods.
- Findings require `file:line`, a verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Final report must include “WHAT I CHECKED AND FOUND CLEAN”; omit wording nits and merely omitted detail.

## Work State
### Completed
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected `a1d66042` and identified its rewrite of four stale statements in `docs/store.md` and `docs/usage/integration.md`; full sentence-level validation remains pending.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup use of the same `DatabaseTarget::class` target as manual dumps.
- Reconfirmed branch `main`; HEAD is `16bcc62e`, followed by `89262667` and `c536d77b`.
- Located current schedule and worker files under `src/Teleframe/Store/Schedules/`, including `StoreMaintenanceScheduleSpec.php`, `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `LaravelWorkerBindings.php`, and concrete backup/sync/prune/check-no-show/app-call workflows and activities.
- Confirmed `/home/me/Documents/projects/teleframe/bin/teleframe-worker` exists.
- Searched documentation for `buckets`; current hits include the backup/store gap analysis, Telegram store design, and claims about `TstoreCommand` actions and bucket registry behavior. No conclusion has yet been recorded.
- No files were changed by the audit.

### Active
- Read current scheduler, worker, activity, binding, command, and target files with numbered lines.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, schedule installation, and worker/runtime prose against code.
- Search remaining documentation and docblocks for stale, unsupported, or newly introduced claims.
- Classify only substantive contradictions and prepare the evidence-based report with the required clean section.

### Blocked
- (none)

## Next Move
1. Read the relevant current source and prose with numbered lines, including schedule installation, worker registration, workflow/activity bindings, and `--buckets` handling.
2. Compare claims against code and commit history, then produce the final audit report without modifying files or running tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, explicit installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup and registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: concrete backup, sync, prune, check-no-show, and app-call workflow/activity implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: currently modified working-tree file; do not alter.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional audit target and modified working-tree file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of scheduler, arming, and Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Compare current source and documentation with relevant history, reporting only substantive contradictions with exact evidence, severity, and required changes.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter `AGENTS.md`, `StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`; the latest `git status --short` shows only `M AGENTS.md`.
- Use only read-only git commands: `git show`, `git diff`, and `git log`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker/runtime, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Establish historical truth from `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; verify every sentence changed by `a1d66042` for newly introduced falsehoods.
- Findings require `file:line`, a verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Final report must include “WHAT I CHECKED AND FOUND CLEAN”; omit wording nits and merely omitted detail.

## Work State
### Completed
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected `a1d66042` and identified its rewrite of four stale statements in `docs/store.md` and `docs/usage/integration.md`; full sentence-level validation remains pending.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup use of the same `DatabaseTarget::class` target as manual dumps.
- Reconfirmed branch `main`; HEAD is `16bcc62e`, followed by `89262667`, `c536d77b`, `442be577`, `d88e970c`.
- Located current schedule and worker files under `src/Teleframe/Store/Schedules/`, including `StoreMaintenanceScheduleSpec.php`, `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `LaravelWorkerBindings.php`, and concrete backup/sync/prune/check-no-show/app-call workflows and activities.
- Confirmed `/home/me/Documents/projects/teleframe/bin/teleframe-worker` exists.
- Searched documentation for `buckets`; hits include the backup/store gap analysis, Telegram store design, and claims about `TstoreCommand` actions and bucket-registry behavior. No conclusion is recorded yet.
- No files were changed by the audit.

### Active
- Read current scheduler, worker, activity, binding, command, and target files with numbered lines.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, schedule installation, and worker/runtime prose against code.
- Finish sentence-level validation of the four claims rewritten by `a1d66042`.
- Search remaining documentation and docblocks for stale, unsupported, or newly introduced claims.
- Classify only substantive contradictions and prepare the evidence-based report with the required clean section.

### Blocked
- (none)

## Next Move
1. Read relevant current source and prose with numbered lines, including schedule installation, worker registration, workflow/activity bindings, and `--buckets` handling.
2. Compare claims against code and commit history, then produce the final audit report without modifying files or running tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, explicit installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup and registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: concrete backup, sync, prune, check-no-show, and app-call workflow/activity implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: do not alter.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional audit target and modified working-tree file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of scheduler, arming, and Temporal-worker prose in `/home/me/Documents/projects/teleframe` on `main`.
- Compare current source and documentation with relevant history, reporting only substantive contradictions with exact evidence, severity, and required changes.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter `AGENTS.md`, `StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`; latest `git status --short` shows only `M AGENTS.md`.
- Use only read-only git commands: `git show`, `git diff`, and `git log`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers, lack a worker/runtime, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Establish historical truth from `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; verify every sentence changed by `a1d66042` for newly introduced falsehoods.
- Findings require `file:line`, a verbatim statement, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Final report must include “WHAT I CHECKED AND FOUND CLEAN”; omit wording nits and merely omitted detail.

## Work State
### Completed
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Inspected `a1d66042` and identified its rewrite of four stale statements in `docs/store.md` and `docs/usage/integration.md`; full sentence-level validation remains pending.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, real workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup use of the same `DatabaseTarget::class` target as manual dumps.
- Reconfirmed branch `main`; HEAD is `16bcc62e`, followed by `89262667`, `c536d77b`, `442be577`, `d88e970c`, and `a94f90c7`.
- Reconfirmed only `AGENTS.md` is modified in the working tree.
- Located current schedule files, including `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Located current worker files, including `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, and concrete backup/sync/prune/check-no-show/app-call workflows and activities.
- Confirmed `/home/me/Documents/projects/teleframe/bin/teleframe-worker` exists.
- Searched documentation for `buckets`; hits include the backup/store gap analysis, Telegram store design, and claims about `TstoreCommand` actions and bucket-registry behavior. No conclusion is recorded yet.
- No files were changed by the audit.

### Active
- Read current scheduler, worker, activity, binding, command, and target files with numbered lines.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--buckets`, schedule installation, and worker/runtime prose against code.
- Finish sentence-level validation of the four claims rewritten by `a1d66042`.
- Search remaining documentation and docblocks for stale, unsupported, or newly introduced claims.
- Classify only substantive contradictions and prepare the evidence-based report with the required clean section.

### Blocked
- (none)

## Next Move
1. Read relevant current source and prose with numbered lines, including schedule installation, worker registration, workflow/activity bindings, and `--buckets` handling.
2. Compare claims against code and commit history, then produce the final audit report without modifying files or running tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, explicit installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup and registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: concrete backup, sync, prune, check-no-show, and app-call workflow/activity implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance schedule commands, `--buckets`, installation flow, and manual backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: additional audit target and modified working-tree file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only audit of scheduler, arming, Temporal-worker, workflow/activity, and `--buckets` prose in `/home/me/Documents/projects/teleframe`.
- Report only substantive source/history contradictions with exact evidence, severity, required changes, and a checked-clean section.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter `AGENTS.md`, `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`.
- Working tree has only `M AGENTS.md`; this predates the audit and must remain untouched.
- Use read-only git commands; bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Historical truth must be grounded in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Findings require `file:line`, verbatim prose, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Final report must include `WHAT I CHECKED AND FOUND CLEAN`; omit wording nits and merely omitted detail.
- Planned orchestration: six independent read-only audit subagents covering scheduler, worker runtime, documentation slices, and history. Poll one or two delegation IDs at a time with roughly 50000–55000 ms waits because polling six or more may time out.

## Work State
### Completed
- Confirmed branch `main`; HEAD is `16bcc62e`.
- Confirmed recent history: `89262667`, `c536d77b`, `442be577`, `d88e970c`, `a94f90c7`, `cab000e9`, `4190089a`.
- Confirmed only `AGENTS.md` is modified.
- Inspected `8e6b8c9e`: all three schedule seams were describe-only; explicit `--install` arming was added.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`; sentence-level source validation remains pending.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Located current schedule files: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Located current worker files: `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, and concrete backup, sync, prune, check-no-show, and app-call workflows/activities.
- Confirmed `/home/me/Documents/projects/teleframe/bin/teleframe-worker` exists.
- Found `--buckets` documentation hits in the backup/store gap analysis and Telegram store design; no conclusion recorded.
- No audit files were changed.

### Active
- Read current scheduler, worker, binding, command, activity, and target files with numbered lines.
- Verify schedule `install()` behavior, explicit arming, cron requirements, worker registration, supported workflows, and `ACKNOWLEDGED_UNSERVED` handling.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` against prose.
- Validate `--buckets`, bucket-registry behavior, and `TstoreCommand` action claims.
- Finish sentence-level validation of the four statements changed by `a1d66042`.
- Search remaining documentation and source docblocks for substantive stale or unsupported claims.
- Prepare the final evidence-based report with the required clean section.

### Blocked
- (none)

## Next Move
1. Dispatch or continue the six narrow, read-only audit slices and collect all results without modifying files.
2. Verify reported contradictions against numbered source/history evidence, then produce the final audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup and registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming and worker prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only audit of scheduler arming, Temporal worker/runtime support, workflows/activities, and `--buckets` prose in `/home/me/Documents/projects/teleframe`.
- Report substantive contradictions with exact evidence, severity, required changes, and `WHAT I CHECKED AND FOUND CLEAN`.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter the pre-existing modification to `AGENTS.md`, `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`.
- Working tree contains only ` M AGENTS.md`; leave it untouched.
- Use read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding requires documentation `file:line`, verbatim prose, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Omit wording nits and merely omitted detail.
- Planned orchestration uses six independent read-only audit slices. If delegated, poll one or two IDs at a time with roughly 50000–55000 ms waits.

## Work State
### Completed
- Confirmed branch `main`, HEAD `16bcc62e`, and recent commits `89262667`, `c536d77b`, and `442be577`.
- Reconfirmed the only working-tree change is ` M AGENTS.md`.
- Confirmed `bin/teleframe-worker` exists.
- Located current schedule classes: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Located worker classes: `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, and concrete backup, sync, prune, check-no-show, and app-call workflows/activities.
- Inspected `8e6b8c9e`: all three schedule seams were describe-only before explicit `--install` arming was added.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Located current `--buckets` references in `docs/store.md`, `docs/usage/store-backup.md`, `src/Laravel/Console/TstoreCommand.php`, `StoreSyncWorkflow.php`, `TemporalWorker.php`, and `StoreSyncActivity.php`; no final conclusion recorded.
- No audit files were changed.

### Active
- Read current scheduler, worker, binding, command, activity, and target files with numbered lines.
- Verify schedule `install()` behavior, explicit arming, cron requirements, worker registration, supported workflows, and `ACKNOWLEDGED_UNSERVED` handling.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` against prose.
- Validate `--buckets`, bucket-registry behavior, and `TstoreCommand` action claims.
- Finish sentence-level validation of the four statements changed by `a1d66042`.
- Search remaining documentation and source docblocks for substantive stale or unsupported claims.
- Collect any delegated audit results, verify all evidence, and prepare the final report.

### Blocked
- (none)

## Next Move
1. Dispatch or continue the six narrow, read-only audit slices and gather source/history evidence.
2. Verify contradictions against numbered current and historical sources, then produce the final report with the required clean section.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue the read-only audit. Reading the schedule and worker sources first.

## Objective
- Complete a read-only audit of scheduler arming, Temporal worker/runtime support, workflows/activities, and `--buckets` prose in `/home/me/Documents/projects/teleframe`.
- Report substantive contradictions with exact evidence, severity, required changes, and `WHAT I CHECKED AND FOUND CLEAN`.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Do not alter the pre-existing modification to `AGENTS.md`, `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`, or `src/Laravel/config/notify.php`.
- Working tree contains only ` M AGENTS.md`; leave it untouched.
- Use read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding requires documentation `file:line`, verbatim prose, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Omit wording nits and merely omitted detail.
- Planned orchestration uses six independent read-only audit slices. If delegated, poll one or two IDs at a time with roughly 50000–55000 ms waits.

## Work State
### Completed
- Confirmed branch `main`, HEAD `16bcc62e`, and recent commits `16bcc62e`, `89262667`, `c536d77b`, `442be577`, `d88e970c`, and `a94f90c7`.
- Reconfirmed the only working-tree change is ` M AGENTS.md`.
- Located current schedule classes: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Located worker classes: `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, and concrete backup, sync, prune, check-no-show, and app-call workflows/activities.
- Confirmed `bin/teleframe-worker` exists.
- Inspected `8e6b8c9e`: all three schedule seams were describe-only before explicit `--install` arming was added.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`: verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`: verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`: verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Located current `--buckets` references in `docs/store.md`, `docs/usage/store-backup.md`, `src/Laravel/Console/TstoreCommand.php`, `StoreSyncWorkflow.php`, `TemporalWorker.php`, and `StoreSyncActivity.php`; no final conclusion recorded.
- No audit files were changed.

### Active
- Read current scheduler, worker, binding, command, activity, and target files with numbered lines.
- Verify schedule `install()` behavior, explicit arming, cron requirements, worker registration, supported workflows, and `ACKNOWLEDGED_UNSERVED` handling.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `--bootstrap`, `--seam-file`, `--task-queue`, `--app`, and `--call` against prose.
- Validate `--buckets`, bucket-registry behavior, and `TstoreCommand` action claims.
- Finish sentence-level validation of the four statements changed by `a1d66042`.
- Search remaining documentation and source docblocks for substantive stale or unsupported claims.
- Collect any delegated audit results, verify all evidence, and prepare the final report.

### Blocked
- (none)

## Next Move
1. Dispatch or continue the six narrow, read-only audit slices and gather current source/history evidence.
2. Verify contradictions against numbered current and historical sources, then produce the final report with the required clean section.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit. Reading current source with numbered lines.

## Objective
- Complete the read-only audit of scheduler arming, Temporal worker/runtime support, workflows/activities, and `--buckets` prose, then report substantive contradictions with exact evidence, severity, required changes, and a `WHAT I CHECKED AND FOUND CLEAN` section.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Leave pre-existing changes in `AGENTS.md`, `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`, and `src/Laravel/config/notify.php` untouched; the previously confirmed working-tree change is ` M AGENTS.md`.
- Use only read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding must include documentation `file:line`, verbatim prose, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Omit wording nits and merely omitted detail.
- Six independent read-only audit slices are planned; if delegated, poll one or two IDs at a time with roughly 50000–55000 ms waits.
- Treat current docblock statements as audit leads until implementation and history are verified.

## Work State
### Completed
- Confirmed branch `main`, HEAD `16bcc62e`, and recent commits `16bcc62e`, `89262667`, `c536d77b`, `442be577`, `d88e970c`, and `a94f90c7`.
- Reconfirmed that the only working-tree change is ` M AGENTS.md`.
- Located current schedule classes: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalClientClient.php` if present, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Located worker classes: `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, and concrete backup, sync, prune, check-no-show, and app-call workflows/activities.
- Confirmed `bin/teleframe-worker` exists.
- Inspected `8e6b8c9e`; all three schedule seams were describe-only before explicit `--install` arming was added.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`; verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`; verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`; verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Began numbered-line reads of:
  - `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`
  - `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`
- Visible docblocks identify claims to verify: tstore recurring prune/sync jobs, worker registration through `WorkflowTypeCatalog`, four workflow-type producers, and Temporal client/provider payload-contract fixes.
- No audit files were changed.

### Active
- Verify schedule `install()` behavior, explicit arming, recurring versus one-shot behavior, driver wiring, client resolution, and whether any external cron guidance is stale.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `LaravelWorkerBindings`, `ACKNOWLEDGED_UNSERVED`, and all registered workflow/activity types against prose.
- Verify `--bootstrap=PATH`, `--seam-file=PATH`, `--task-queue`, `--app`, `--call`, and binding-validation claims.
- Validate `--buckets`, bucket-registry behavior, and `TstoreCommand` action claims.
- Finish sentence-level validation of the four statements changed by `a1d66042`.
- Continue searching documentation and source docblocks for substantive stale or unsupported claims.
- Collect and verify any delegated audit-slice results.

### Blocked
- (none)

## Next Move
1. Continue targeted, line-numbered reads of the command, worker-binding, workflow/activity, target-resolution, and schedule-client files.
2. Cross-check each documentation claim against current code and the specified historical commits, then assemble the final findings report and `WHAT I CHECKED AND FOUND CLEAN` section.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and tstore payload claims; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog and producer mappings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, disclosure, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only audit of scheduler arming, Temporal worker/runtime support, workflows/activities, and `--buckets` prose.
- Report substantive contradictions with exact evidence, severity, required changes, and a `WHAT I CHECKED AND FOUND CLEAN` section.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Leave `AGENTS.md` untouched; it is the only current working-tree modification. If changes appear in `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` or `src/Laravel/config/notify.php`, leave them untouched.
- Use only read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding must include documentation `file:line`, verbatim prose, contradicting `code file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational.
- Omit wording nits and merely omitted detail.
- Six independent audit slices are planned. Parallel-shaped work must be dispatched as nested L1 subagents; L0 orchestrates rather than executing the audit. Subagents may nest no deeper than depth 5 and must use no mutations, command timeouts, resolvable-question doctrine, and exact `file:line` citations.
- If delegated, poll one or two IDs at a time with roughly 50000–55000 ms waits.
- Treat current docblock statements as audit leads until implementation and history are verified.

## Work State
### Completed
- HEAD advanced to `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`); recent history now includes `7df504d7`, `16bcc62e`, and `89262667`.
- Reconfirmed that the only working-tree change is ` M AGENTS.md`.
- Refreshed the schedule inventory: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Refreshed the worker inventory: `TemporalWorker.php`, `WorkflowTypeCatalog.php`, `LaravelWorkerBindings.php`, `ContainerResolver.php`, `StoreSyncActivity.php`, `StoreSyncWorkflow.php`, `StoreBackupDumpActivity.php`, `StoreBackupWorkflow.php`, `CheckNoShowActivity.php`, `CheckNoShowWorkflow.php`, `RunAppCallActivity.php`, and `StorePruneActivity.php`.
- Confirmed `bin/teleframe-worker` exists.
- Inspected `8e6b8c9e`; all three schedule seams were describe-only before explicit `--install` arming was added.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`; verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`; verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`; verified explicit `--bootstrap=PATH` and `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Began numbered-line reads of `StoreMaintenanceScheduleSpec.php`, `TemporalWorker.php`, `WorkflowTypeCatalog.php`, and `TemporalSchedulePublisher.php`.
- No audit files were changed and no delegated audit results were collected.

### Active
- Verify schedule `install()` behavior, explicit arming, recurring versus one-shot behavior, driver wiring, client resolution, and whether external-cron guidance is stale.
- Verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `LaravelWorkerBindings`, `ACKNOWLEDGED_UNSERVED`, and every registered workflow/activity type against prose.
- Verify `--bootstrap=PATH`, `--seam-file=PATH`, `--task-queue`, `--app`, `--call`, and binding-validation claims.
- Validate `--buckets`, bucket-registry behavior, and `TstoreCommand` action claims.
- Finish sentence-level validation of the four statements changed by `a1d66042`.
- Continue searching documentation and source docblocks for substantive stale or unsupported claims.
- Prepare six parallel audit-slice delegations and collect their cited results.

### Blocked
- (none)

## Next Move
1. Dispatch the six read-only audit slices together as parallel L1 subagents, with exact scopes, history requirements, command timeouts, and citation/report-format requirements.
2. Poll returned IDs one or two at a time, cross-check their evidence with targeted line-numbered source/history reads, and assemble the final findings plus `WHAT I CHECKED AND FOUND CLEAN`.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, arming, and client-resolution behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and tstore payload claims; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow-type catalog and producer mappings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, disclosure, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I have clear next steps and the doctrine requires parallel dispatch. Let me quickly ground the file inventory and git state so my six subagent prompts reference real paths, then fan out.

## Objective
- Complete a read-only audit of schedule arming, Temporal worker/runtime support, workflows/activities, `TstoreCommand`, and `--buckets` prose.
- Report only substantive contradictions with exact evidence, severity, required changes, and `WHAT I CHECKED AND FOUND CLEAN`.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Leave `AGENTS.md` untouched; it is the only current working-tree modification. Also leave untouched any unexpected changes in `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` or `src/Laravel/config/notify.php`.
- Use read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding must include documentation `file:line`, verbatim prose, contradicting code `file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational. Omit wording nits and omitted details.
- Six independent read-only audit slices are required. Dispatch them together as nested L1 subagents; the L0 orchestrator coordinates rather than executes the audit.
- Use `codeg-mcp_delegate_to_agent`; poll one or two returned IDs at a time with roughly 50000–55000 ms waits using `codeg-mcp_get_delegation_status`.
- Subagents must be read-only, use command timeouts, resolve all answerable questions themselves, remain within depth 5, avoid widening scope, and provide exact `file:line` citations.
- Treat current docblock statements as audit leads until implementation and history are verified.

## Work State
### Completed
- Confirmed HEAD is `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`).
- Confirmed `git status --short` reports only ` M AGENTS.md`.
- Confirmed all named commits exist:
  - `8e6b8c9e` — schedule seams selected a driver but did not arm.
  - `a1d66042` — four documentation statements became false after arming.
  - `2350ff61` — worker and honest verdict for armed schedules.
  - `9c44f927` — maintenance jobs served and empty unserved list strengthened.
  - `c536d77b` — scheduled tick reaches the same service method as the command.
- Confirmed `bin/teleframe-worker` and the primary documentation/spec files exist.
- Refreshed schedule inventory: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Refreshed worker inventory: `AppRunCallWorkflow.php`, `CheckNoShowActivity.php`, `CheckNoShowWorkflow.php`, `ContainerResolver.php`, `LaravelWorkerBindings.php`, `RunAppCallActivity.php`, `StoreBackupDumpActivity.php`, `StoreBackupWorkflow.php`, `StorePruneActivity.php`, `StorePruneWorkflow.php`, `StoreSyncActivity.php`, `StoreSyncWorkflow.php`, `TemporalWorker.php`, and `WorkflowTypeCatalog.php`.
- Inspected `8e6b8c9e`; all three schedule seams were describe-only before explicit `--install` arming.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`; verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`; verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`; verified `--bootstrap=PATH`, `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Began numbered-line reads of `StoreMaintenanceScheduleSpec.php`, `TemporalWorker.php`, `WorkflowTypeCatalog.php`, and `TemporalSchedulePublisher.php`.
- Finalized the six-slice decomposition; no delegation has yet been dispatched and no delegated results have been collected.
- No files were changed by the audit.

### Active
- Slice 1: verify schedule `install()` behavior, explicit arming, recurring versus one-shot behavior, driver wiring, client resolution, and stale external-cron guidance.
- Slice 2: verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `LaravelWorkerBindings`, `ACKNOWLEDGED_UNSERVED`, registered workflow/activity types, and worker CLI-option claims.
- Slice 3: verify each concrete workflow/activity implementation and binding in `src/Teleframe/Store/Schedules/Worker/*.php`.
- Slice 4: verify `TstoreCommand` claims, including `--buckets`, bucket-registry behavior, installation flow, `--bootstrap=PATH`, `--seam-file=PATH`, `--task-queue`, `--app`, `--call`, binding validation, and backup target resolution.
- Slice 5: perform sentence-level history validation of the four statements changed by `a1d66042` and confirm relevant claims from the other named commits.
- Slice 6: perform a residual whole-tree sweep of `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for the prohibited claim categories outside the core files owned by the deep slices.
- After delegation, cross-check agent evidence with targeted line-numbered source and history reads, then assemble final findings and `WHAT I CHECKED AND FOUND CLEAN`.

### Blocked
- (none)

## Next Move
1. Dispatch all six read-only audit slices together as parallel L1 subagents using `codeg-mcp_delegate_to_agent`, with self-contained scopes, exact file paths, history requirements, command-timeout rules, and citation/report-format requirements.
2. Poll returned IDs one or two at a time, cross-check substantive findings against current source and git history, and produce the final audit without modifying the worktree.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, arming, and client resolution.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and tstore payload claims; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow types and producer mappings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, disclosure, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only audit of schedule arming, Temporal worker/runtime support, workflows/activities, `TstoreCommand`, and `--buckets` prose.
- Report only substantive contradictions with exact evidence, severity, required changes, and `WHAT I CHECKED AND FOUND CLEAN`.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Leave `AGENTS.md` untouched; it is the only current working-tree modification.
- Leave unexpected changes in `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` or `src/Laravel/config/notify.php` untouched.
- Use read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding must include documentation `file:line`, verbatim prose, contradicting code `file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational. Omit wording nits and omitted details.
- Six independent read-only audit slices are required. Dispatch all six together as nested L1 subagents; the L0 orchestrator coordinates rather than executes the audit.
- Use `codeg-mcp_delegate_to_agent`; poll one or two returned IDs at a time with roughly 50000–55000 ms waits using `codeg-mcp_get_delegation_status`.
- Subagents must be read-only, use command timeouts, resolve all answerable questions themselves, remain within depth 5, avoid widening scope, and provide exact `file:line` citations.
- Treat current docblock statements as audit leads until implementation and history are verified.

## Work State
### Completed
- Confirmed HEAD is `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`).
- Confirmed `git status --short` reports only ` M AGENTS.md`.
- Confirmed all named commits exist:
  - `8e6b8c9e` — schedule seams selected a driver but did not arm.
  - `a1d66042` — four documentation statements became false after arming.
  - `2350ff61` — worker and honest verdict for armed schedules.
  - `9c44f927` — maintenance jobs served and empty unserved list strengthened.
  - `c536d77b` — scheduled tick reaches the same service method as the command.
- Confirmed `bin/teleframe-worker` exists.
- Refreshed schedule inventory: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Refreshed worker inventory: `AppRunCallWorkflow.php`, `CheckNoShowActivity.php`, `CheckNoShowWorkflow.php`, `ContainerResolver.php`, `LaravelWorkerBindings.php`, `RunAppCallActivity.php`, `StoreBackupDumpActivity.php`, `StoreBackupWorkflow.php`, `StorePruneActivity.php`, `StorePruneWorkflow.php`, `StoreSyncActivity.php`, `StoreSyncWorkflow.php`, `TemporalWorker.php`, and `WorkflowTypeCatalog.php`.
- Inspected `8e6b8c9e`; all three schedule seams were describe-only before explicit `--install` arming.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`; verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`; verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`; verified `--bootstrap=PATH`, `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Began numbered-line reads of `StoreMaintenanceScheduleSpec.php`, `TemporalWorker.php`, `WorkflowTypeCatalog.php`, and `TemporalSchedulePublisher.php`.
- Finalized the six-slice decomposition. No delegation has yet been dispatched and no delegated results have been collected.
- No files were changed by the audit.

### Active
- Slice 1: verify schedule `install()` behavior, explicit arming, recurring versus one-shot behavior, driver wiring, client resolution, and stale external-cron guidance.
- Slice 2: verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `LaravelWorkerBindings`, `ACKNOWLEDGED_UNSERVED`, registered workflow/activity types, and worker CLI-option claims.
- Slice 3: verify each concrete workflow/activity implementation and binding in `src/Teleframe/Store/Schedules/Worker/*.php`.
- Slice 4: verify `TstoreCommand` claims, including `--buckets`, bucket-registry behavior, installation flow, `--bootstrap=PATH`, `--seam-file=PATH`, `--task-queue`, `--app`, `--call`, binding validation, and backup target resolution.
- Slice 5: perform sentence-level history validation of the four statements changed by `a1d66042` and confirm relevant claims from the other named commits.
- Slice 6: perform a residual whole-tree sweep of `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for the prohibited claim categories outside the core files owned by the deep slices.
- After delegation, cross-check agent evidence with targeted line-numbered source and history reads, then assemble final findings and `WHAT I CHECKED AND FOUND CLEAN`.

### Blocked
- (none)

## Next Move
1. Dispatch all six read-only audit slices together with `codeg-mcp_delegate_to_agent`, using self-contained scopes, exact paths, history requirements, timeout rules, and citation/report-format requirements.
2. Poll returned IDs one or two at a time, cross-check substantive findings against current source and git history, and produce the final audit without modifying the worktree.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, arming, and client resolution.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and tstore payload claims; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow types and producer mappings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, disclosure, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only audit of schedule arming, Temporal worker/runtime support, workflows/activities, `TstoreCommand`, and `--buckets` prose.
- Report only substantive contradictions with exact evidence, severity, required changes, and `WHAT I CHECKED AND FOUND CLEAN`.

## Important Details
- Do not create, modify, delete, stage, commit, checkout, restore, or stash files.
- Leave `AGENTS.md` untouched; it is the only current working-tree modification.
- Leave `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` and `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php` untouched.
- Use read-only git commands and bound shell commands with `timeout -k 5 <secs> <cmd>`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source and history.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for claims that schedules are describe-only, un-armed, descriptor-only, lack `install()` callers or runtime workers, overstate worker coverage, name unsupported workflows, misdescribe `--buckets`, or require external cron despite armed Temporal workflows.
- Ground historical claims in `8e6b8c9e`, `a1d66042`, `2350ff61`, `9c44f927`, and `c536d77b`; validate every sentence changed by `a1d66042`.
- Each finding must include documentation `file:line`, verbatim prose, contradicting code `file:line`, severity, and required change.
- Severity: HIGH = operator guidance, guarantee, or capability failure; MEDIUM = concrete factual contradiction; LOW = informational. Omit wording nits and omitted details.
- Six independent read-only audit slices are required. Dispatch all six together as nested L1 subagents; the L0 orchestrator coordinates rather than executes the audit.
- Use `codeg-mcp_delegate_to_agent`; poll one or two returned IDs at a time with roughly 50000–55000 ms waits using `codeg-mcp_get_delegation_status`.
- Subagents must be read-only, use command timeouts, resolve all answerable questions themselves, remain within depth 5, avoid widening scope, and provide exact `file:line` citations.
- Treat current docblock statements as audit leads until implementation and history are verified.

## Work State
### Completed
- Reconfirmed HEAD is `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`).
- Reconfirmed `git status --short` reports only ` M AGENTS.md`.
- Confirmed all named commits exist:
  - `8e6b8c9e` — schedule seams selected a driver but did not arm.
  - `a1d66042` — four documentation statements became false after arming.
  - `2350ff61` — worker and honest verdict for armed schedules.
  - `9c44f927` — maintenance jobs served and empty unserved list strengthened.
  - `c536d77b` — scheduled tick reaches the same service method as the command.
- Confirmed `bin/teleframe-worker` and `src/Laravel/Console/TstoreCommand.php` exist.
- Refreshed schedule inventory: `NullSchedulePublisher.php`, `RecurringScheduleClient.php`, `SchedulePublisher.php`, `SdkTemporalScheduleClient.php`, `StoreMaintenanceScheduleSpec.php`, `TemporalClientResolver.php`, `TemporalScheduleClient.php`, and `TemporalSchedulePublisher.php`.
- Refreshed worker inventory: `AppRunCallWorkflow.php`, `CheckNoShowActivity.php`, `CheckNoShowWorkflow.php`, `ContainerResolver.php`, `LaravelWorkerBindings.php`, `RunAppCallActivity.php`, `StoreBackupDumpActivity.php`, `StoreBackupWorkflow.php`, `StorePruneActivity.php`, `StorePruneWorkflow.php`, `StoreSyncActivity.php`, `StoreSyncWorkflow.php`, `TemporalWorker.php`, and `WorkflowTypeCatalog.php`.
- Inspected `8e6b8c9e`; all three schedule seams were describe-only before explicit `--install` arming.
- Identified four stale statements rewritten by `a1d66042` in `docs/store.md` and `docs/usage/integration.md`.
- Inspected `2350ff61`; verified `bin/teleframe-worker`, `TemporalWorker`, concrete workflow/activity classes, worker disclosure, and initial unserved-workflow handling.
- Inspected `9c44f927`; verified `StorePruneActivity` and `StoreSyncActivity`; `ACKNOWLEDGED_UNSERVED` became empty while stronger gap detection remained.
- Inspected `c536d77b`; verified `--bootstrap=PATH`, `--seam-file=PATH`, named-default refusal, binding validation, and scheduled backup using the same `DatabaseTarget::class` target as manual dumps.
- Began numbered-line reads of `StoreMaintenanceScheduleSpec.php`, `TemporalWorker.php`, `WorkflowTypeCatalog.php`, and `TemporalSchedulePublisher.php`.
- Finalized the six-slice decomposition. No delegation has yet been dispatched and no delegated results have been collected.
- No files were changed by the audit.

### Active
- Slice 1: verify schedule `install()` behavior, explicit arming, recurring versus one-shot behavior, driver wiring, client resolution, and stale external-cron guidance.
- Slice 2: verify `WorkflowTypeCatalog`, `TemporalWorker`, `bin/teleframe-worker`, `LaravelWorkerBindings`, `ACKNOWLEDGED_UNSERVED`, registered workflow/activity types, and worker CLI-option claims.
- Slice 3: verify each concrete workflow/activity implementation and binding in `src/Teleframe/Store/Schedules/Worker/*.php`.
- Slice 4: verify `TstoreCommand` claims, including `--buckets`, bucket-registry behavior, installation flow, `--bootstrap=PATH`, `--seam-file=PATH`, `--task-queue`, `--app`, `--call`, binding validation, and backup target resolution.
- Slice 5: perform sentence-level history validation of the four statements changed by `a1d66042` and confirm relevant claims from the other named commits.
- Slice 6: perform a residual whole-tree sweep of `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and `src/` docblocks for the prohibited claim categories outside the core files owned by the deep slices.
- After delegation, cross-check agent evidence with targeted line-numbered source and history reads, then assemble final findings and `WHAT I CHECKED AND FOUND CLEAN`.

### Blocked
- (none)

## Next Move
1. Dispatch all six read-only audit slices together with `codeg-mcp_delegate_to_agent`, using self-contained scopes, exact paths, history requirements, timeout rules, and citation/report-format requirements.
2. Poll returned IDs one or two at a time, cross-check substantive findings against current source and git history, and produce the final audit without modifying the worktree.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/*.php`: schedule drivers, installation, arming, and client resolution.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: current schedule specification and tstore payload claims; do not modify.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: supported workflow types and producer mappings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: worker setup, registration, disclosure, and CLI options.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`: workflow/activity bindings.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/*.php`: backup, sync, prune, check-no-show, and app-call implementations.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker entry point and command-line handling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: maintenance commands, `--buckets`, installation flow, and backup target resolution.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: audit scope; do not modify.
- `/home/me/Documents/projects/teleframe/docs/store.md`: schedule arming, worker, and `--buckets` prose.
- `/home/me/Documents/projects/teleframe/docs/usage/integration.md`: operator integration and schedule-installation guidance.
- `/home/me/Documents/projects/teleframe/docs/usage/store-backup.md`: scheduled backup and `--buckets` examples.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`: bucket-registry and CLI-action claims.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/2026-09-20-telegram-store-design.md`: bucket/channel-registry design claims.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: schedule arming and worker-coverage claims.
- `/home/me/Documents/projects/teleframe/README.md`: additional prose audit target.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: audit target and pre-existing modified file; do not alter.
- `/home/me/Documents/projects/teleframe/src/`: implementation and docblock audit scope.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
