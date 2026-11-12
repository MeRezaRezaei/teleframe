READ-ONLY audit in the PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD RULES: Do NOT modify/create/delete any file. Do NOT run any git command that writes (git show/diff/log/grep are fine). Do NOT run phpunit, composer verify, or `php bin/standalone-smoke.php` — another agent is working in this tree and smoke is slow. Reason from source only. EVERY bash command must be bounded: `timeout -k 5 <secs> <cmd>` (30 for git, 20 for grep). Do NOT spawn further subagents.

Your level: L2. You do exactly the two scope items below and report. Do not widen scope.

=== SCOPE 1: are the remaining limits documented WHERE AN OPERATOR WOULD READ THEM? ===

The known limits of the schedule/worker cluster are:
(a) the SDK (`temporal/sdk`) is require-DEV only — the worker refuses BY NAME when it is absent;
(b) the default posture is REFUSING: `bin/teleframe-worker` with no `--bootstrap`/`--seam-file` binds no container, so every tick fails with a named refusal;
(c) two tstore jobs were DELIBERATELY not invented: `STRIKES_KEY` (self-expiring on every write, so a periodic prune would delete nothing) and the media index (live-indexed by the listener, takes a bucket argument, not expressible as one schedule without inventing bucket discovery);
(d) arming is opt-in behind `--install`; there is NO live Temporal server and NO live Telegram run proven — registration is proven against the real SDK readers, not a real dispatch;
(e) `WorkflowTypeCatalog` historically had an `ACKNOWLEDGED_UNSERVED` list (now empty) whose mechanism must stay reachable/testable;
(f) `NullSchedulePublisher` no longer withholds the tstore and notify schedule keys.

Search and report where each of (a)-(f) is stated, with file:line:
- in SOURCE DOCBLOCKS (src/Teleframe/Store/Schedules/**, src/Teleframe/Store/Schedules/Worker/**, bin/teleframe-worker, src/Laravel/Console/TstoreCommand.php, src/Laravel/Console/NotifyCommand.php, src/Laravel/Providers/StoreBackupServiceProvider.php, src/Teleframe/Store/Schedules/NullSchedulePublisher.php)
- in `docs/` (especially docs/store.md, and any docs/schedules*.md, docs/worker*.md, docs/handlers.md) — say explicitly if a doc does NOT exist
- in `CHANGELOG.md` — quote the relevant entries with line numbers
- also check `docs/superpowers/plans/` and `docs/superpowers/specs/` for a schedule/worker spec or plan and whether its stop-condition/limits section is current or now contradicts the code

Report a coverage matrix: limit -> (source docblock file:line | docs file:line | CHANGELOG line) | MISSING. Be precise about which are genuinely absent. A limit documented ONLY in a commit message counts as MISSING (commit messages are not in the working tree).

=== SCOPE 2: the disclosed duplication between bin/standalone-smoke.php and tests/Standalone/PlainPhpLoadTest.php ===

Commit 89262667 (`timeout 30 git log -1 --format=%B 89262667`) discloses that these two files DUPLICATE the served workflow-type list, that they have drifted TWICE (detected only by red CI), that the author tried a local guard and removed it because the guard poisoned itself (a string scan matched container seam keys like `teleclient.app.*`; narrowing the filter made the filter's own comparison strings become literals in the scanned file), and that the commit instead changed the smoke check from `count($types) === 6` to an EXACT named list.

Verify and report:
1. Read the served-type expectation in BOTH files. Give file:line for each. Do they currently list the SAME types? Name all six types as written in each file, side by side, and flag any difference (missing, extra, renamed, different string).
2. Cross-check both lists against the ACTUAL production set: what workflow types does the tree really serve? See src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php and src/Teleframe/Store/Schedules/Worker/TemporalWorker.php, and grep the whole of src/ for the literal workflow-type strings being armed (e.g. `grep -rn "teleframe:tstore\|teleframe:notify\|teleclient.notify" src/`). Report any type the tree produces that neither file lists, and any type either file lists that the tree does not produce.
3. Assess the author's reasoning about the self-poisoning guard: is it sound? Consider whether a robust alternative exists that does NOT self-poison — e.g. reading the real production constant/class (`WorkflowTypeCatalog::…` or a public method that returns the served type list) via reflection or plain `require`+call, and comparing array identity, rather than scanning for string literals. State whether such an alternative is feasible WITHOUT hand-duplicating the list (i.e. does the production code expose the served list programmatically? name the method/constant and file:line). If it does, that is a concrete finding: the "no guard possible" conclusion would be weaker than stated. Be fair — the author was fixing a real problem — but say plainly if a clean guard is available.
4. Rate the CURRENT state: consistent, or drifted. If consistent, this is at most LOW/informational.

Do not fix anything. Report findings with file:line.

I'll start with a broad reconnaissance, then dig into both scope items.

## Objective
- Conduct a read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Report operator-facing documentation coverage for six schedule/worker limits, then verify the disclosed duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final report requires precise `file:line` references, a limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and current consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` says the two expectation files have drifted twice, a local self-poisoning literal-scan guard was removed, and the smoke assertion now uses an exact named list rather than `count($types) === 6`.
- Must assess whether `WorkflowTypeCatalog` exposes the served list programmatically, making a non-self-poisoning guard feasible.

## Work State
### Completed
- Ran `timeout -k 5 30 git log -1 --format=%B 89262667` and obtained the disclosed duplication rationale.
- Confirmed from the commit message that:
  - `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php` duplicate the served workflow-type list.
  - The lists have drifted twice, detected by red CI.
  - A string-scanning guard matched unrelated container seam keys and later matched its own comparison literals.
  - The author intentionally retained duplication.
  - The smoke expectation changed from a count to six explicitly named types.
- Began broad filename reconnaissance with a bounded grep for schedule/tstore/workflow references.

### Active
- No line-level source, documentation, changelog, plan, or specification findings have yet been collected.
- The exact six workflow-type strings have not yet been extracted and compared.
- The actual production workflow set and any programmatic served-list API remain to be verified.

### Blocked
- (none)

## Next Move
1. Inspect the specified source docblocks, `docs/`, `CHANGELOG.md`, and `docs/superpowers/{plans,specs}/` with bounded, line-numbered reads/searches; build the `(a)`–`(f)` coverage matrix and identify stale or contradictory stop conditions.
2. Read both expectation files plus `WorkflowTypeCatalog.php` and `TemporalWorker.php`, grep all of `src/` for armed workflow literals, compare the lists, and assess the production-backed guard alternative.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type expectation.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of the served-type expectation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: catalog and potentially reusable served-list API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow registration/arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule and worker source docblocks.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap/seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: tstore schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: notify schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: all operator documentation to search, including `schedules*.md`, `worker*.md`, and `handlers.md`.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant entries requiring quoted line references.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and current limits.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the audit. First, re-reading the full commit message and the two expectation files side by side.

## Objective
- Conduct a read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and verify duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final report needs precise `file:line` references, a limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` discloses that the expectation files drifted twice, CI detected both instances, and a literal-scanning guard was removed because container seam keys and the guard’s own literals made it self-poisoning.
- The smoke expectation intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Assess whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without scanning source literals.

## Work State
### Completed
- Re-ran `timeout -k 5 30 git log -1 --format=%B 89262667` and captured the full disclosed duplication rationale.
- Confirmed the smoke gate and PHPUnit mirror historically drifted twice and were detected only by failing CI.
- Confirmed the removed local guard could report false green because its extraction stopped matching; the author chose readable duplicate assertions over it.
- Began line-numbered inspection of `bin/standalone-smoke.php`; observed worker construction and SDK-absent refusal checks around lines 669–705, but output was truncated before the exact type-list assertion.

### Active
- Extracting the exact six served workflow types and five activities from both expectation files.
- Locating the six `(a)`–`(f)` schedule/worker limits and auditing their operator-facing documentation.
- Verifying actual production workflow literals and whether `WorkflowTypeCatalog` can provide a programmatic served-list API.
- Preparing the final side-by-side comparison and current consistency rating.

### Blocked
- (none)

## Next Move
1. Read the relevant sections of `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`; build the six-limit coverage matrix with exact `file:line` references.
2. Read both expectation files plus `WorkflowTypeCatalog.php` and `TemporalWorker.php`; compare exact lists and assess a non-self-poisoning guard.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: catalog and potential reusable served-list API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow registration and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule and worker source docblocks.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: tstore schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: notify schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding and publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: operator documentation, including schedule, worker, and handler docs.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final report requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` says the expectation files drifted twice; CI detected both instances. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Assess whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without scanning source literals.
- Current checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` (`docs(goals): re-score Version One, and two scores went DOWN`).
- Worktree was already dirty with `M AGENTS.md` and `M src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`; preserve these changes.

## Work State
### Completed
- Verified the expected standalone and worker source files exist.
- Re-ran `timeout -k 5 30 git log -1 --format=%B 89262667` and captured the full duplication rationale.
- Confirmed the smoke gate and PHPUnit mirror historically drifted twice and were detected only by failing CI.
- Confirmed the removed local guard could report false green when extraction stopped matching; readable duplicate assertions were retained instead.
- Began line-numbered inspection of `bin/standalone-smoke.php`; worker construction and SDK-absent refusal checks appear around lines 669–705.
- Verified current branch, commit, and pre-existing worktree modifications without altering them.

### Active
- Extracting the exact six served workflow types and five activities from both expectation files.
- Locating the six `(a)`–`(f)` schedule/worker limits and auditing operator-facing documentation.
- Verifying production workflow literals and whether `WorkflowTypeCatalog` provides a reusable programmatic served-list API.
- Preparing the final side-by-side comparison and current consistency rating.

### Blocked
- (none)

## Next Move
1. Read the relevant sections of `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`; build the six-limit coverage matrix with exact `file:line` references.
2. Read both expectation files plus `WorkflowTypeCatalog.php` and `TemporalWorker.php`; compare exact lists and assess a non-self-poisoning production-backed guard.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: catalog and potential reusable served-list API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow registration and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule and worker source docblocks.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding and publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: operator documentation, including schedule, worker, and handler docs.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final report requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` says the expectation files drifted twice; CI detected both instances. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Assess whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without scanning source literals.
- Current checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` (`docs(goals): re-score Version One, and two scores went DOWN`).
- Current worktree is dirty with `M AGENTS.md` and `M docs/user-client.md`; preserve these changes.

## Work State
### Completed
- Verified the expected standalone and worker source files exist.
- Re-ran `timeout -k 5 30 git log -1 --format=%B 89262667` and captured the full duplication rationale.
- Confirmed the smoke gate and PHPUnit mirror historically drifted twice and were detected only by failing CI.
- Confirmed the removed local guard could report false green when extraction stopped matching; readable duplicate assertions were retained instead.
- Located smoke worker construction and SDK-absent refusal checks in `bin/standalone-smoke.php:669-705`.
- Located the served-workflow comparison logic and related five-activity count assertion in `bin/standalone-smoke.php:709-743`.
- Located service-seam checks in `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Verified all worker implementation and catalog files are present under `src/Teleframe/Store/Schedules/Worker/`.
- Verified current branch and worktree state without modifying files.

### Active
- Extracting the exact six served workflow types and five activities from both expectation files.
- Locating the six `(a)`–`(f)` schedule/worker limits and auditing operator-facing documentation.
- Verifying production workflow literals and whether `WorkflowTypeCatalog` provides a reusable programmatic served-list API.
- Preparing the final side-by-side comparison and current consistency rating.

### Blocked
- (none)

## Next Move
1. Read the relevant sections of `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`; build the six-limit coverage matrix with exact `file:line` references.
2. Read both expectation files plus `WorkflowTypeCatalog.php` and `TemporalWorker.php`; compare exact lists and assess a non-self-poisoning production-backed guard.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: catalog and potential reusable served-list API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow registration and arming behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule and worker source docblocks.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding and publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: operator documentation, including schedule, worker, and handler docs.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final report requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` says the expectation files drifted twice; CI detected both instances. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Assess whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without scanning source literals.
- Checkout: `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` (`docs(goals): re-score Version One, and two scores went DOWN`).
- Worktree is dirty with `M AGENTS.md` and `M docs/user-client.md`; preserve these changes.

## Work State
### Completed
- Verified expected standalone and worker source files exist.
- Re-ran `timeout -k 5 30 git log -1 --format=%B 89262667` and captured the full duplication rationale.
- Confirmed the smoke gate and PHPUnit mirror historically drifted twice and were detected only by failing CI.
- Confirmed the removed literal-scanning guard could report false green when extraction stopped matching; readable duplicate assertions were retained.
- Located smoke worker construction and SDK-absent refusal checks in `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and the five-activity count assertion in `bin/standalone-smoke.php:709-743`.
- Located service-seam checks in `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Verified all worker implementation and catalog files exist under `src/Teleframe/Store/Schedules/Worker/`.
- Read the opening of `WorkflowTypeCatalog.php`; it identifies itself as the single registry for worker-servable workflow strings and documents six served types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- Confirmed `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- Confirmed `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, making catalog/worker registration agreement operationally significant.

### Active
- Extracting the exact five activities from both expectation files and `TemporalWorker.php`.
- Inspecting the complete `WorkflowTypeCatalog` API to determine whether it exposes a reusable served-list method rather than only constants.
- Locating the six `(a)`–`(f)` schedule/worker limits and auditing operator-facing documentation.
- Comparing exact workflow and activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Preparing the final side-by-side comparison and current consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references and determine whether a production-backed guard can reuse the catalog API.
2. Read relevant sections of `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`; build the six-limit coverage matrix and identify explicit `MISSING` findings.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of served-type and activity expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule and worker source docblocks.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding and publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound bash commands with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final output requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected drifts in the expectation files; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Worktree is dirty with `M AGENTS.md` and `M docs/user-client.md`; preserve both changes.
- The catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, so catalog/worker registration agreement is operationally significant.

## Work State
### Completed
- Verified the expected standalone and worker source files exist.
- Verified line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Listed `src/Teleframe/Store/Schedules/` and confirmed the schedule classes and all worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; it identifies itself as the single registry for worker-servable workflow strings and documents the six types above.
- Confirmed the historical smoke/PHPUnit drift and the rationale for removing the literal-scanning guard.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and the five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- No files were changed during the audit.

### Active
- Inspect the complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare the exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php` with bounded commands; capture exact line references, activity names, workflow names, and catalog methods.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then build the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits and duplication between `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Per the user's latest directive, proceed with the next steps autonomously where they are clear; only ask for clarification if scope becomes genuinely ambiguous.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound bash commands with `timeout -k 5 <secs> <cmd>`: 30 seconds for git, 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final output requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected drifts in the expectation files; its literal-scanning guard was removed because container-seam keys and the guard's own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Worktree is dirty with `M AGENTS.md` and `M docs/user-client.md`; preserve both changes.
- The catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, so catalog/worker registration agreement is operationally significant.

## Work State
### Completed
- Verified the expected standalone and worker source files exist.
- Verified line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Listed `src/Teleframe/Store/Schedules/` and confirmed the schedule classes and all worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; it identifies itself as the single registry for worker-servable workflow strings and documents the six types above.
- Confirmed the historical smoke/PHPUnit drift and the rationale for removing the literal-scanning guard.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and the five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- No files were changed during the audit.

### Active
- Inspect the complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare the exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none — the next steps are clear, so the audit continues without asking the user)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php` with bounded commands; capture exact line references, activity names, workflow names, and catalog methods.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then build the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: pre-existing uncommitted modification; do not alter.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on branch `main`.
- Assess operator documentation for six schedule/worker limits, compare duplicated standalone expectations, and proceed autonomously where the next step is clear.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands include `git show`, `git diff`, `git log`, and `git grep`.
- Bound commands with `timeout -k 5 <secs> <cmd>`: 30 seconds for git and 20 seconds for grep.
- Do not spawn subagents or widen beyond the two requested scope items.
- Ask for clarification only if the scope becomes genuinely ambiguous.
- Final output requires precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Preserve the pre-existing dirty files `AGENTS.md` and `docs/user-client.md`.
- The catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, so agreement with catalog and worker registration is operationally significant.

## Work State
### Completed
- Verified the expected standalone and worker source files exist.
- Verified line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Listed `src/Teleframe/Store/Schedules/` and confirmed the schedule classes and worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; it identifies itself as the single registry for worker-servable workflow strings and documents the six types.
- Confirmed the historical smoke/PHPUnit drift and the rationale for removing the literal-scanning guard.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and the five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed there is no blocker and that the audit can continue without clarification.
- No files were changed during the audit.

### Active
- Inspect the complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare the exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references, catalog methods, activity names, and workflow names.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare operator documentation for six schedule/worker limits with duplicated standalone expectations, then provide precise file/line findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Ask for clarification only if the scope becomes genuinely ambiguous.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The catalog currently documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- Latest status reports ` M AGENTS.md`; preserve it. An earlier audit also noted `docs/user-client.md` as pre-existing; verify before any operation and do not alter it.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.

## Work State
### Completed
- Confirmed the expected standalone and worker source files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and current HEAD.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; it identifies itself as the single registry for worker-servable workflow strings and documents the six types.
- Confirmed the historical smoke/PHPUnit drift and rationale for removing the literal-scanning guard.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and the five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed no blocker exists and that the audit can continue without clarification.
- No files were changed during the audit.

### Active
- Inspect complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references, catalog methods, activity names, and workflow names.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.
- `/home/me/Documents/projects/teleframe/docs/user-client.md`: previously noted pre-existing modification; verify status and do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare operator documentation for six schedule/worker limits with duplicated standalone expectations, then report precise `file:line` findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Ask for clarification only if the scope becomes genuinely ambiguous.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- Latest `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` note is not present in the latest status.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.

## Work State
### Completed
- Confirmed current HEAD and working-tree state with bounded read-only commands.
- Confirmed expected source and expectation files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and historical smoke/PHPUnit drift rationale.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:8-34` identifies it as the single registry for worker-servable workflow strings and documents the six types.
- Confirmed schedule-client significance: `SdkTemporalScheduleClient` uses `StartWorkflowAction::new($type)` with raw strings.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed no blocker exists and no files were changed during the audit.

### Active
- Inspect complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references, catalog methods, activity names, and workflow names.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare six operator-documented schedule/worker limits against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`, then report precise `file:line` findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Ask for clarification only if the scope becomes genuinely ambiguous.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with `StartWorkflowAction::new($type)` using raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` is an intentional second spelling/alias of `teleclient.notify.check-no-show`.
- Latest `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` note is absent from the latest status.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.

## Work State
### Completed
- Confirmed current HEAD and working-tree state with bounded read-only commands.
- Confirmed expected source and expectation files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and historical smoke/PHPUnit drift rationale.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read the opening of `WorkflowTypeCatalog.php`; `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:8-34` identifies it as the single registry for worker-servable workflow strings and documents all six types; the class begins at line 61.
- Searched workflow catalog usages and confirmed:
  - `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` imports and instantiates `WorkflowTypeCatalog`.
  - `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
  - `src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php:41` registers `WorkflowTypeCatalog::TSTORE_PRUNE`.
  - `src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php:45` registers `WorkflowTypeCatalog::TSTORE_SYNC`.
  - `src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php:35` registers `WorkflowTypeCatalog::CHECK_NO_SHOW`.
  - `src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php:46` registers `WorkflowTypeCatalog::STORE_BACKUP`.
- Confirmed `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed no blocker exists and no files were changed during the audit.

### Active
- Inspect complete APIs and registrations in `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from both expectation files and the production worker.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read the remaining sections of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php`, and `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references, catalog methods, activity names, and workflow names.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance spec, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare six operator-documented schedule/worker limits against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`, then report precise `file:line` findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Ask for clarification only if scope becomes genuinely ambiguous.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with `StartWorkflowAction::new($type)` using raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The authoritative catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases the same work as `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule while no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Latest `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.

## Work State
### Completed
- Confirmed current HEAD and working-tree state with bounded read-only commands.
- Confirmed relevant source and expectation files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and historical smoke/PHPUnit drift rationale.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:8-34`; it identifies the catalog as the single registry for worker-servable workflow strings and documents all six types. The class begins at line 61.
- Issued full-file reads for `WorkflowTypeCatalog.php` and `TemporalWorker.php`; displayed results were truncated, so targeted ranges still need extraction where exact APIs and registrations matter.
- Confirmed `TemporalWorker.php:11-35` describes the actual worker that makes scheduled workflow strings executable and points to `WorkflowTypeCatalog` as authoritative.
- Searched workflow catalog usages and confirmed:
  - `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` imports and instantiates `WorkflowTypeCatalog`.
  - `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
  - `src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php:41` registers `WorkflowTypeCatalog::TSTORE_PRUNE`.
  - `src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php:45` registers `WorkflowTypeCatalog::TSTORE_SYNC`.
  - `src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php:35` registers `WorkflowTypeCatalog::CHECK_NO_SHOW`.
  - `src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php:46` registers `WorkflowTypeCatalog::STORE_BACKUP`.
- Confirmed `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed no blocker exists and no files were changed during the audit.

### Active
- Extract exact catalog methods, constants, workflow names, activity names, and registration lines from targeted ranges of `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in production, standalone smoke, and PHPUnit expectations.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read targeted ranges of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the relevant portions of `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references and list values.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only, L2-scoped audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare six operator-documented schedule/worker limits against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`, then report precise `file:line` findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with `StartWorkflowAction::new($type)` using raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The authoritative catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule while no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Latest `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No new user feedback was present.

## Work State
### Completed
- Confirmed current HEAD and working-tree state with bounded read-only commands.
- Confirmed relevant source and expectation files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and historical smoke/PHPUnit drift rationale.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:8-34`; it identifies the catalog as the single registry for worker-servable workflow strings and documents all six types. The class begins at line 61.
- Issued full-file reads for `WorkflowTypeCatalog.php` and `TemporalWorker.php`; displayed results were truncated, so targeted extraction remains necessary.
- Read `bin/standalone-smoke.php:650-1049`; the displayed result was truncated, but the worker seam begins at line 668.
- Confirmed `TemporalWorker.php:11-35` describes the worker that makes scheduled workflow strings executable and points to `WorkflowTypeCatalog` as authoritative.
- Searched workflow catalog usages and confirmed:
  - `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` imports and instantiates `WorkflowTypeCatalog`.
  - `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
  - `src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php:41` registers `WorkflowTypeCatalog::TSTORE_PRUNE`.
  - `src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php:45` registers `WorkflowTypeCatalog::TSTORE_SYNC`.
  - `src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php:35` registers `WorkflowTypeCatalog::CHECK_NO_SHOW`.
  - `src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php:46` registers `WorkflowTypeCatalog::STORE_BACKUP`.
- Confirmed `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Confirmed no blocker exists and no files were changed during the audit.

### Active
- Extract exact catalog methods, constants, workflow names, activity names, and registration lines from targeted ranges of `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in production, standalone smoke, and PHPUnit expectations.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read targeted ranges of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the relevant portions of `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references and list values.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only L2 audit of `/home/me/Documents/projects/teleframe` on `main`.
- Compare six operator-documented schedule/worker limits with `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`, then report precise `file:line` findings and a consistency rating.

## Important Details
- Do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed read-only git commands: `git show`, `git diff`, `git log`, and `git grep`.
- Bound git commands with `timeout -k 5 30`; bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final output must include precise `file:line` references, a six-limit coverage matrix, explicit missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.
- Commit-message-only documentation counts as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts; its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit type names; duplication remains.
- Determine whether `WorkflowTypeCatalog` exposes the served list programmatically, enabling a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` arms schedules with `StartWorkflowAction::new($type)` using raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- The authoritative catalog documents six served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule while no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Latest `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No new user feedback was present.

## Work State
### Completed
- Confirmed current HEAD and working-tree state with bounded read-only commands.
- Confirmed relevant source and expectation files exist.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Verified recent repository history and historical smoke/PHPUnit drift rationale.
- Listed `src/Teleframe/Store/Schedules/` and confirmed schedule classes plus worker implementation/catalog files.
- Read `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:1-140`; the returned output was truncated near line 34.
- Confirmed `WorkflowTypeCatalog.php:8-34` identifies the catalog as the single registry for worker-servable workflow strings and documents all six types; the class begins at line 61.
- Issued full-file reads for `WorkflowTypeCatalog.php` and `TemporalWorker.php`; displayed results were truncated.
- Confirmed `TemporalWorker.php:11-35` describes the worker that makes scheduled workflow strings executable and points to `WorkflowTypeCatalog` as authoritative.
- Read `bin/standalone-smoke.php:650-1049`; the displayed result was truncated, but the worker seam begins at line 668.
- Searched workflow catalog usages and confirmed:
  - `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` imports and instantiates `WorkflowTypeCatalog`.
  - `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
  - `src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php:41` registers `WorkflowTypeCatalog::TSTORE_PRUNE`.
  - `src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php:45` registers `WorkflowTypeCatalog::TSTORE_SYNC`.
  - `src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php:35` registers `WorkflowTypeCatalog::CHECK_NO_SHOW`.
  - `src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php:46` registers `WorkflowTypeCatalog::STORE_BACKUP`.
- Confirmed `SdkTemporalScheduleClient` arms schedules with raw workflow-type strings.
- Located smoke worker construction and SDK-absent refusal checks at `bin/standalone-smoke.php:669-705`.
- Located served-workflow comparison logic and five-activity count assertion at `bin/standalone-smoke.php:709-743`.
- Located service-seam checks at `bin/standalone-smoke.php:766`, `819`, `876`, and `1011`.
- Read `tests/Standalone/PlainPhpLoadTest.php:1-200`; output was truncated after the initial imports, so its worker/workflow expectation range remains to be extracted.
- Confirmed no blocker exists and no files were changed during the audit.

### Active
- Extract exact catalog methods, constants, workflow names, activity names, and registration lines from targeted ranges of `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Locate and audit the six `(a)`–`(f)` schedule/worker limits across operator-facing documentation.
- Compare exact workflow/activity lists in production, standalone smoke, and PHPUnit expectations.
- Determine whether a reusable production-backed catalog API can replace duplicated source expectations.
- Prepare the six-limit coverage matrix, missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read targeted ranges of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the worker expectation range in `tests/Standalone/PlainPhpLoadTest.php`; capture exact line references and list values.
2. Search `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/` for the six limits, then produce the coverage matrix and final consistency assessment.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: smoke served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit mirror of standalone expectations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow/activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: relevant historical entries.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the L2 read-only audit. Batching the targeted source reads and the documentation search in parallel.

## Objective
- Complete the read-only L2 audit of `/home/me/Documents/projects/teleframe`: compare the six operator-documented schedule/worker limits with `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Report exact `file:line` evidence, a six-limit coverage matrix, missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.

## Important Details
- Read-only audit: do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed git commands: `git show`, `git diff`, `git log`, and `git grep`, bounded with `timeout -k 5 30`.
- Bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Final documentation must distinguish current operator docs from commit-message-only documentation; commit messages alone count as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit workflow names; duplication remains.
- Determine whether `WorkflowTypeCatalog` provides a reusable served-type API that can support a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` calls `StartWorkflowAction::new($type)` with raw workflow-type strings, making catalog, worker, and schedule-client agreement operationally significant.
- Authoritative served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule although no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No new user feedback was present.

## Work State
### Completed
- Confirmed HEAD, working-tree state, relevant files, line counts, and recent schedule/worker history using bounded read-only commands.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Read or targeted-read:
  - `WorkflowTypeCatalog.php:1-348`
  - `TemporalWorker.php:1-552`
  - `bin/standalone-smoke.php:655-1024`
  - `tests/Standalone/PlainPhpLoadTest.php:1-200`
- Tool output for the large reads was truncated, so narrower range extraction remains necessary.
- Confirmed `WorkflowTypeCatalog.php:8-34` describes the catalog as the single registry for worker-servable workflow strings and documents the shipped type sources.
- Confirmed `TemporalWorker.php:11-35` describes the worker as the implementation of scheduled workflow strings and points to `WorkflowTypeCatalog` as authoritative.
- Located standalone worker expectations:
  - Worker construction and SDK-absent named-refusal checks: `bin/standalone-smoke.php:668-705`
  - Served workflow and activity comparison logic: `bin/standalone-smoke.php:709-743`
  - Service-seam checks: `bin/standalone-smoke.php:766`, `819`, `876`, `1011`
- Confirmed production workflow registrations:
  - `StorePruneWorkflow.php:41` → `WorkflowTypeCatalog::TSTORE_PRUNE`
  - `StoreSyncWorkflow.php:45` → `WorkflowTypeCatalog::TSTORE_SYNC`
  - `CheckNoShowWorkflow.php:35` → `WorkflowTypeCatalog::CHECK_NO_SHOW`
  - `StoreBackupWorkflow.php:46` → `WorkflowTypeCatalog::STORE_BACKUP`
- Confirmed `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
- Confirmed `SdkTemporalScheduleClient` arms schedules using raw workflow-type strings.
- Started the operator-documentation search across `docs/*.md`; the broad pattern returned 100 matches.
- Located primary schedule-driver and installation prose in `docs/store.md:64-75`.
- Confirmed no files were changed during the audit.

### Active
- Extract exact constants, catalog methods, workflow names, activity names, and registration lines using narrow ranges from `WorkflowTypeCatalog.php` and `TemporalWorker.php`.
- Extract the exact five activities and six workflow types from `bin/standalone-smoke.php:660-1020` and the worker expectation range in `tests/Standalone/PlainPhpLoadTest.php`.
- Locate the six `(a)`–`(f)` schedule/worker limits in `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`.
- Compare production, standalone-smoke, and PHPUnit workflow/activity lists.
- Determine whether the catalog API can eliminate duplicated source-literal expectations.
- Prepare the six-limit matrix, explicit missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Perform narrow reads of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the relevant `tests/Standalone/PlainPhpLoadTest.php` range; separately search the named documentation paths for the six `(a)`–`(f)` limits.
2. Produce the final evidence-based matrix, missing-documentation findings, workflow/activity comparison, catalog-reuse assessment, and consistency rating.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: standalone served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit expectations mirroring the standalone checks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: authoritative served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow and activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php`: backup workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php`: notify workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php`: prune workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php`: sync workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`: catalog disclosure and schedule installation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: historical entries; alone insufficient for documentation coverage.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of `/home/me/Documents/projects/teleframe`, comparing six operator-documented schedule/worker limits against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Deliver exact `file:line` evidence, a six-limit matrix, missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.

## Important Details
- Read-only audit: do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed git commands: `git show`, `git diff`, `git log`, and `git grep`, bounded with `timeout -k 5 30`.
- Bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Distinguish current operator docs from commit-message-only documentation; commit messages alone count as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit workflow names; duplication remains.
- Determine whether `WorkflowTypeCatalog` supplies a reusable served-type API suitable for a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` calls `StartWorkflowAction::new($type)` with raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- Authoritative served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule although no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Checkout is `main` at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No files have been changed by the audit.

## Work State
### Completed
- Confirmed HEAD, working-tree state, relevant files, line counts, and recent schedule/worker history using bounded read-only commands.
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Read or targeted-read:
  - `WorkflowTypeCatalog.php:1-348`
  - `TemporalWorker.php:1-552`
  - `bin/standalone-smoke.php:655-1024`
  - `tests/Standalone/PlainPhpLoadTest.php:1-200`
- Large-read output was truncated, so narrower range extraction remains necessary.
- Confirmed `WorkflowTypeCatalog.php:8-34` describes the catalog as the single registry for worker-servable workflow strings and documents shipped type sources.
- Confirmed `TemporalWorker.php:11-35` describes the worker as the implementation of scheduled workflow strings and points to `WorkflowTypeCatalog` as authoritative.
- Extracted catalog symbols:
  - `WorkflowTypeCatalog.php:67` — `APP_CALL_PREFIX = 'telegram.app.run-call'`
  - `WorkflowTypeCatalog.php:70` — `STORE_BACKUP = 'teleframe:tstore backup'`
  - `WorkflowTypeCatalog.php:73` — `CHECK_NO_SHOW = 'teleclient.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:86` — `TSTORE_PRUNE = 'teleframe:tstore prune'`
  - `WorkflowTypeCatalog.php:96` — `TSTORE_SYNC = 'teleframe:tstore sync'`
  - `WorkflowTypeCatalog.php:121` — `CHECK_NO_SHOW_ALIAS = 'teleframe.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:137` — `SEPARATOR = ' '`
  - `WorkflowTypeCatalog.php:169` — empty `ACKNOWLEDGED_UNSERVED`
  - `WorkflowTypeCatalog.php:199` — `acknowledgedUnservedReason()`
  - `WorkflowTypeCatalog.php:246` — `parseAppCall()`
  - `WorkflowTypeCatalog.php:276` — `serves()`
  - `WorkflowTypeCatalog.php:299` — `disclosure()`
  - `WorkflowTypeCatalog.php:308` — `verdict()`
- Located `TemporalWorker.php` catalog usage:
  - `:164` — `WorkflowTypeCatalog::fixedTypes()`
  - `:166` — iterates `WorkflowTypeCatalog::typeAliases()`
  - `:211` — `WorkflowTypeCatalog::appCallType($app, $call)`
  - `:394` — adds app-call workflow prototype
  - `:414-415` — iterates aliases and adds each workflow
- Located standalone worker expectations:
  - Worker construction and SDK-absent named-refusal checks: `bin/standalone-smoke.php:668-705`
  - Served workflow and activity comparison logic: `bin/standalone-smoke.php:709-743`
  - Service-seam checks: `bin/standalone-smoke.php:766`, `:819`, `:876`, `:1011`
- Confirmed production workflow registrations:
  - `StorePruneWorkflow.php:41` → `WorkflowTypeCatalog::TSTORE_PRUNE`
  - `StoreSyncWorkflow.php:45` → `WorkflowTypeCatalog::TSTORE_SYNC`
  - `CheckNoShowWorkflow.php:35` → `WorkflowTypeCatalog::CHECK_NO_SHOW`
  - `StoreBackupWorkflow.php:46` → `WorkflowTypeCatalog::STORE_BACKUP`
- Confirmed `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
- Confirmed `SdkTemporalScheduleClient` arms schedules using raw workflow-type strings.
- Started operator-documentation search across `docs/*.md`; the broad pattern returned 100 matches.
- Located primary schedule-driver and installation prose in `docs/store.md:64-75`.

### Active
- Extract exact five activities and six workflow types from `bin/standalone-smoke.php:660-1020`.
- Extract the corresponding worker expectation range from `tests/Standalone/PlainPhpLoadTest.php`.
- Locate the six `(a)`–`(f)` schedule/worker limits in `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`.
- Compare production, standalone-smoke, and PHPUnit workflow/activity lists.
- Assess whether `WorkflowTypeCatalog::serves()` and related APIs can replace duplicated source-literal expectations.
- Prepare the six-limit matrix, explicit missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Perform bounded narrow reads of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the relevant `tests/Standalone/PlainPhpLoadTest.php` range.
2. Search the named documentation paths for limits `(a)`–`(f)`, then produce the final evidence-based matrix, missing-documentation findings, workflow/activity comparison, catalog-reuse assessment, and consistency rating.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: standalone served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit expectations mirroring the standalone checks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: authoritative served-workflow registry and potential reusable API.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow and activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php`: backup workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php`: notify workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php`: prune workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php`: sync workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`: catalog disclosure and schedule installation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: historical entries; alone insufficient for documentation coverage.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of `/home/me/Documents/projects/teleframe`, comparing six operator-documented schedule/worker limits against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Deliver exact `file:line` evidence, a six-limit matrix, missing-documentation findings, side-by-side workflow-type lists, and a consistency rating.

## Important Details
- Read-only audit: do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed git commands: `git show`, `git diff`, `git log`, and `git grep`, bounded with `timeout -k 5 30`.
- Bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Distinguish current operator docs from commit-message-only documentation; commit messages alone count as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` intentionally changed from `count($types) === 6` to six explicit workflow names; duplication remains.
- Determine whether `WorkflowTypeCatalog` supplies a reusable served-type API suitable for a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` calls `StartWorkflowAction::new($type)` with raw workflow-type strings, so catalog, worker, and schedule-client agreement is operationally significant.
- Authoritative served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule although no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Current checkout is `main` at `7df504d7`; this supersedes the earlier `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` HEAD.
- `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No files have been changed by the audit.

## Work State
### Completed
- Reconfirmed current HEAD and working-tree state:
  - `7df504d7 ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`
  - `16bcc62e docs(goals): re-score Version One, and two scores went DOWN`
  - `89262667 test(schedules): the smoke gate and its phpunit mirror disagreed, twice`
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Read or targeted-read:
  - `WorkflowTypeCatalog.php:1-348`
  - `TemporalWorker.php:1-552`
  - `bin/standalone-smoke.php:655-1024`
  - `tests/Standalone/PlainPhpLoadTest.php:1-200`
- The latest full `WorkflowTypeCatalog.php` output was truncated, so narrower range extraction remains necessary.
- Confirmed `WorkflowTypeCatalog.php:8-34` describes the catalog as the single registry for worker-servable workflow strings and documents shipped type sources.
- Confirmed `TemporalWorker.php:11-35` describes the worker as the implementation of scheduled workflow strings and points to `WorkflowTypeCatalog` as authoritative.
- Extracted catalog symbols:
  - `WorkflowTypeCatalog.php:67` — `APP_CALL_PREFIX = 'telegram.app.run-call'`
  - `WorkflowTypeCatalog.php:70` — `STORE_BACKUP = 'teleframe:tstore backup'`
  - `WorkflowTypeCatalog.php:73` — `CHECK_NO_SHOW = 'teleclient.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:86` — `TSTORE_PRUNE = 'teleframe:tstore prune'`
  - `WorkflowTypeCatalog.php:96` — `TSTORE_SYNC = 'teleframe:tstore sync'`
  - `WorkflowTypeCatalog.php:121` — `CHECK_NO_SHOW_ALIAS = 'teleframe.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:137` — `SEPARATOR = ' '`
  - `WorkflowTypeCatalog.php:169` — empty `ACKNOWLEDGED_UNSERVED`
  - `WorkflowTypeCatalog.php:199` — `acknowledgedUnservedReason()`
  - `WorkflowTypeCatalog.php:246` — `parseAppCall()`
  - `WorkflowTypeCatalog.php:276` — `serves()`
  - `WorkflowTypeCatalog.php:299` — `disclosure()`
  - `WorkflowTypeCatalog.php:308` — `verdict()`
- Located `TemporalWorker.php` catalog usage:
  - `:164` — `WorkflowTypeCatalog::fixedTypes()`
  - `:166` — iterates `WorkflowTypeCatalog::typeAliases()`
  - `:211` — `WorkflowTypeCatalog::appCallType($app, $call)`
  - `:394` — adds app-call workflow prototype
  - `:414-415` — iterates aliases and adds each workflow
- Located standalone worker expectations:
  - Worker construction and SDK-absent named-refusal checks: `bin/standalone-smoke.php:668-705`
  - Served workflow and activity comparison logic: `bin/standalone-smoke.php:709-743`
  - Service-seam checks: `bin/standalone-smoke.php:766`, `:819`, `:876`, `:1011`
- Confirmed production workflow registrations:
  - `StorePruneWorkflow.php:41` → `WorkflowTypeCatalog::TSTORE_PRUNE`
  - `StoreSyncWorkflow.php:45` → `WorkflowTypeCatalog::TSTORE_SYNC`
  - `CheckNoShowWorkflow.php:35` → `WorkflowTypeCatalog::CHECK_NO_SHOW`
  - `StoreBackupWorkflow.php:46` → `WorkflowTypeCatalog::STORE_BACKUP`
- Confirmed `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
- Confirmed `SdkTemporalScheduleClient` arms schedules using raw workflow-type strings.
- Located primary schedule-driver and installation prose in `docs/store.md:64-75`.
- Started operator-documentation search across `docs/*.md`; the broad pattern returned 100 matches.

### Active
- Extract exact five activities and six workflow types from `bin/standalone-smoke.php:660-1020`.
- Extract the corresponding worker expectation range from `tests/Standalone/PlainPhpLoadTest.php`.
- Locate the six `(a)`–`(f)` schedule/worker limits in `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`.
- Compare production, standalone-smoke, and PHPUnit workflow/activity lists.
- Assess whether `WorkflowTypeCatalog::serves()` and related APIs can replace duplicated source-literal expectations.
- Prepare the six-limit matrix, explicit missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Perform bounded narrow reads of `WorkflowTypeCatalog.php`, `TemporalWorker.php`, `bin/standalone-smoke.php:660-1020`, and the relevant `tests/Standalone/PlainPhpLoadTest.php` range.
2. Search the named documentation paths for limits `(a)`–`(f)`, then produce the final evidence-based matrix, missing-documentation findings, workflow/activity comparison, catalog-reuse assessment, and consistency rating.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: standalone served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit expectations mirroring the standalone checks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: authoritative served-workflow registry and reusable APIs.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow and activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php`: backup workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php`: notify workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php`: prune workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php`: sync workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`: catalog disclosure and schedule installation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: historical entries; alone insufficient for documentation coverage.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of `/home/me/Documents/projects/teleframe`, comparing six schedule/worker limits `(a)`–`(f)` with `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Deliver exact `file:line` evidence, a six-limit matrix, missing-documentation findings, side-by-side workflow-type lists, catalog-reuse assessment, and consistency rating.

## Important Details
- Read-only audit: do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed git commands: `git show`, `git diff`, `git log`, and `git grep`, bounded with `timeout -k 5 30`.
- Bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Distinguish current operator documentation from commit-message-only documentation; commit messages alone count as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` changed from `count($types) === 6` to six explicit workflow names; duplication remains.
- Determine whether `WorkflowTypeCatalog` provides a reusable served-type API suitable for a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` passes raw workflow-type strings to `StartWorkflowAction::new($type)`, making catalog, worker, and schedule-client agreement operationally significant.
- Authoritative served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule although no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Current checkout is `main` at `7df504d7`, superseding the earlier `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` HEAD.
- `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No files have been changed by the audit.
- The exact wording of limits `(a)`–`(f)` has not yet been recovered from the prior audit context.

## Work State
### Completed
- Reconfirmed current HEAD and working-tree state:
  - `7df504d7 ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`
  - `16bcc62e docs(goals): re-score Version One, and two scores went DOWN`
  - `89262667 test(schedules): the smoke gate and its phpunit mirror disagreed, twice`
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Read or targeted-read:
  - `WorkflowTypeCatalog.php:1-348`
  - `TemporalWorker.php:1-552`
  - `bin/standalone-smoke.php:640-1039` attempt, with output truncated
  - `bin/standalone-smoke.php:655-1024`
  - `tests/Standalone/PlainPhpLoadTest.php:1-200`
- Confirmed `WorkflowTypeCatalog.php:8-34` describes the catalog as the single registry for worker-servable workflow strings and documents shipped type sources.
- Confirmed `TemporalWorker.php:11-35` describes the worker as the implementation of scheduled workflow strings and points to `WorkflowTypeCatalog` as authoritative.
- Extracted catalog symbols:
  - `WorkflowTypeCatalog.php:67` — `APP_CALL_PREFIX = 'telegram.app.run-call'`
  - `WorkflowTypeCatalog.php:70` — `STORE_BACKUP = 'teleframe:tstore backup'`
  - `WorkflowTypeCatalog.php:73` — `CHECK_NO_SHOW = 'teleclient.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:86` — `TSTORE_PRUNE = 'teleframe:tstore prune'`
  - `WorkflowTypeCatalog.php:96` — `TSTORE_SYNC = 'teleframe:tstore sync'`
  - `WorkflowTypeCatalog.php:121` — `CHECK_NO_SHOW_ALIAS = 'teleframe.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:137` — `SEPARATOR = ' '`
  - `WorkflowTypeCatalog.php:169` — empty `ACKNOWLEDGED_UNSERVED`
  - `WorkflowTypeCatalog.php:199` — `acknowledgedUnservedReason()`
  - `WorkflowTypeCatalog.php:246` — `parseAppCall()`
  - `WorkflowTypeCatalog.php:276` — `serves()`
  - `WorkflowTypeCatalog.php:299` — `disclosure()`
  - `WorkflowTypeCatalog.php:308` — `verdict()`
- Located `TemporalWorker.php` catalog usage:
  - `:164` — `WorkflowTypeCatalog::fixedTypes()`
  - `:166` — iterates `WorkflowTypeCatalog::typeAliases()`
  - `:211` — `WorkflowTypeCatalog::appCallType($app, $call)`
  - `:394` — adds app-call workflow prototype
  - `:414-415` — iterates aliases and adds each workflow
- Located standalone worker expectations:
  - Worker construction and SDK-absent named-refusal checks: `bin/standalone-smoke.php:668-705`
  - Served workflow and activity comparison logic: `bin/standalone-smoke.php:709-743`
  - Service-seam checks: `bin/standalone-smoke.php:766`, `:819`, `:876`, `:1011`
- Confirmed production workflow registrations:
  - `StorePruneWorkflow.php:41` → `WorkflowTypeCatalog::TSTORE_PRUNE`
  - `StoreSyncWorkflow.php:45` → `WorkflowTypeCatalog::TSTORE_SYNC`
  - `CheckNoShowWorkflow.php:35` → `WorkflowTypeCatalog::CHECK_NO_SHOW`
  - `StoreBackupWorkflow.php:46` → `WorkflowTypeCatalog::STORE_BACKUP`
- Confirmed `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
- Confirmed `SdkTemporalScheduleClient` arms schedules using raw workflow-type strings.
- Located primary schedule-driver and installation prose in `docs/store.md:64-75`.
- Started operator-documentation search across `docs/*.md`; the broad pattern returned 100 matches.

### Active
- Extract exact five activities and six workflow types from `bin/standalone-smoke.php:660-1024`.
- Extract the corresponding worker expectation range from `tests/Standalone/PlainPhpLoadTest.php`.
- Locate the exact six limits `(a)`–`(f)` in `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`.
- Compare production, standalone-smoke, and PHPUnit workflow/activity lists.
- Assess whether `WorkflowTypeCatalog::serves()`, `fixedTypes()`, `typeAliases()`, and related APIs can replace duplicated source-literal expectations.
- Prepare the six-limit matrix, explicit missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Perform targeted reads of `WorkflowTypeCatalog.php:60-330`, `TemporalWorker.php:150-430`, `bin/standalone-smoke.php:668-1024`, and `tests/Standalone/PlainPhpLoadTest.php:200-735` to avoid output truncation.
2. Run bounded documentation searches for limits `(a)`–`(f)`, then produce the final evidence-based matrix, missing-documentation findings, workflow/activity comparison, catalog-reuse assessment, and consistency rating.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: standalone served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit expectations mirroring the standalone checks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: authoritative served-workflow registry and reusable APIs.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow and activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php`: backup workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php`: notify workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php`: prune workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php`: sync workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`: catalog disclosure and schedule installation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: historical entries; alone insufficient for documentation coverage.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the audit — resuming the targeted reads.

## Objective
- Complete the read-only L2 audit of `/home/me/Documents/projects/teleframe`, comparing six operator-documented schedule/worker limits `(a)`–`(f)` against `bin/standalone-smoke.php` and `tests/Standalone/PlainPhpLoadTest.php`.
- Deliver exact `file:line` evidence, a six-limit matrix, missing-documentation findings, side-by-side workflow/activity lists, catalog-reuse assessment, and consistency rating.

## Important Details
- Read-only audit: do not modify, create, or delete files.
- Do not run `phpunit`, `composer verify`, or `php bin/standalone-smoke.php`; reason from source only.
- Allowed git commands: `git show`, `git diff`, `git log`, and `git grep`, bounded with `timeout -k 5 30`.
- Bound grep commands with `timeout -k 5 20`.
- Do not spawn subagents or widen beyond the two requested scope items.
- Distinguish current operator documentation from commit-message-only documentation; commit messages alone count as `MISSING`.
- Commit `89262667` records two CI-detected expectation drifts. Its literal-scanning guard was removed because container-seam keys and the guard’s own literals made it self-poisoning.
- `bin/standalone-smoke.php` changed from `count($types) === 6` to six explicit workflow names; duplication remains.
- Determine whether `WorkflowTypeCatalog` provides a reusable served-type API suitable for a production-backed guard without source-literal scanning.
- `SdkTemporalScheduleClient` passes raw workflow-type strings to `StartWorkflowAction::new($type)`, making catalog, worker, and schedule-client agreement operationally significant.
- Authoritative served workflow types:
  - `telegram.app.run-call {app} {call}`
  - `teleframe:tstore backup`
  - `teleclient.notify.check-no-show`
  - `teleframe.notify.check-no-show`
  - `teleframe:tstore prune`
  - `teleframe:tstore sync`
- `teleframe.notify.check-no-show` intentionally aliases `teleclient.notify.check-no-show`.
- Before commit `729452d1`, an unbound Temporal driver failed loudly; afterward it could falsely report an armed schedule although no worker implemented the resulting type. `TemporalWorker` and `WorkflowTypeCatalog::disclosure()` are intended to remove that false-success state.
- Current checkout is `main` at `7df504d7`, superseding the earlier `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` HEAD.
- `git status --short` reports only ` M AGENTS.md`; preserve it. The earlier `docs/user-client.md` change is absent.
- No files have been changed by the audit.
- Prefer the `read` tool with bounded offsets for targeted source; recent reads were truncated because their requested ranges remained too large.
- The exact wording of limits `(a)`–`(f)` has not yet been recovered.

## Work State
### Completed
- Reconfirmed current HEAD and working-tree state:
  - `7df504d7 ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`
  - `16bcc62e docs(goals): re-score Version One, and two scores went DOWN`
  - `89262667 test(schedules): the smoke gate and its phpunit mirror disagreed, twice`
- Confirmed line counts:
  - `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` — 348 lines
  - `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` — 552 lines
  - `bin/standalone-smoke.php` — 1678 lines
  - `tests/Standalone/PlainPhpLoadTest.php` — 735 lines
- Read or targeted-read:
  - `WorkflowTypeCatalog.php:1-348`
  - `TemporalWorker.php:1-552`
  - `bin/standalone-smoke.php:640-1039` attempt, with output truncated
  - `bin/standalone-smoke.php:655-1024`
  - `tests/Standalone/PlainPhpLoadTest.php:1-200`
- Re-read `WorkflowTypeCatalog.php:55-334`; output reconfirmed early constants but truncated near line 96.
- Re-read `bin/standalone-smoke.php:655-834`; output reconfirmed the Temporal-worker gate but truncated near line 684.
- Confirmed `WorkflowTypeCatalog.php:8-34` describes the catalog as the single registry for worker-servable workflow strings and documents shipped type sources.
- Confirmed `TemporalWorker.php:11-35` describes the worker as the implementation of scheduled workflow strings and points to `WorkflowTypeCatalog` as authoritative.
- Extracted catalog symbols:
  - `WorkflowTypeCatalog.php:67` — `APP_CALL_PREFIX = 'telegram.app.run-call'`
  - `WorkflowTypeCatalog.php:70` — `STORE_BACKUP = 'teleframe:tstore backup'`
  - `WorkflowTypeCatalog.php:73` — `CHECK_NO_SHOW = 'teleclient.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:86` — `TSTORE_PRUNE = 'teleframe:tstore prune'`
  - `WorkflowTypeCatalog.php:96` — `TSTORE_SYNC = 'teleframe:tstore sync'`
  - `WorkflowTypeCatalog.php:121` — `CHECK_NO_SHOW_ALIAS = 'teleframe.notify.check-no-show'`
  - `WorkflowTypeCatalog.php:137` — `SEPARATOR = ' '`
  - `WorkflowTypeCatalog.php:169` — empty `ACKNOWLEDGED_UNSERVED`
  - `WorkflowTypeCatalog.php:199` — `acknowledgedUnservedReason()`
  - `WorkflowTypeCatalog.php:246` — `parseAppCall()`
  - `WorkflowTypeCatalog.php:276` — `serves()`
  - `WorkflowTypeCatalog.php:299` — `disclosure()`
  - `WorkflowTypeCatalog.php:308` — `verdict()`
- Located `TemporalWorker.php` catalog usage:
  - `:164` — `WorkflowTypeCatalog::fixedTypes()`
  - `:166` — iterates `WorkflowTypeCatalog::typeAliases()`
  - `:211` — `WorkflowTypeCatalog::appCallType($app, $call)`
  - `:394` — adds app-call workflow prototype
  - `:414-415` — iterates aliases and adds each workflow
- Located standalone worker expectations:
  - Worker construction and SDK-absent named-refusal checks: `bin/standalone-smoke.php:668-705`
  - Served workflow and activity comparison logic: `bin/standalone-smoke.php:709-743`
  - Service-seam checks: `bin/standalone-smoke.php:766`, `:819`, `:876`, `:1011`
- Confirmed production workflow registrations:
  - `StorePruneWorkflow.php:41` → `WorkflowTypeCatalog::TSTORE_PRUNE`
  - `StoreSyncWorkflow.php:45` → `WorkflowTypeCatalog::TSTORE_SYNC`
  - `CheckNoShowWorkflow.php:35` → `WorkflowTypeCatalog::CHECK_NO_SHOW`
  - `StoreBackupWorkflow.php:46` → `WorkflowTypeCatalog::STORE_BACKUP`
- Confirmed `TemporalSchedulePublisher.php:209` reports `WorkflowTypeCatalog::fixedTypes()`.
- Confirmed `SdkTemporalScheduleClient` arms schedules using raw workflow-type strings.
- Located primary schedule-driver and installation prose in `docs/store.md:64-75`.
- Started operator-documentation search across `docs/*.md`; the broad pattern returned 100 matches.

### Active
- Extract exact five activities and six workflow types from `bin/standalone-smoke.php:668-1024` using smaller ranges.
- Extract the corresponding worker expectation range from `tests/Standalone/PlainPhpLoadTest.php:200-735`.
- Locate the exact six limits `(a)`–`(f)` in `docs/`, `CHANGELOG.md`, `docs/superpowers/plans/`, and `docs/superpowers/specs/`.
- Compare production, standalone-smoke, and PHPUnit workflow/activity lists.
- Assess whether `WorkflowTypeCatalog::serves()`, `fixedTypes()`, `typeAliases()`, and related APIs can replace duplicated source-literal expectations.
- Prepare the six-limit matrix, explicit missing-documentation findings, side-by-side lists, and consistency rating.

### Blocked
- (none)

## Next Move
1. Read smaller bounded ranges: `WorkflowTypeCatalog.php:160-330`, `TemporalWorker.php:150-430`, `bin/standalone-smoke.php:668-760`, `bin/standalone-smoke.php:760-1024`, and `tests/Standalone/PlainPhpLoadTest.php:200-735`.
2. Run bounded searches for limits `(a)`–`(f)`, then produce the final evidence-based matrix, missing-documentation findings, workflow/activity comparison, catalog-reuse assessment, and consistency rating.

## Relevant Files
- `/home/me/Documents/projects/teleframe/bin/standalone-smoke.php`: standalone served-type, activity, worker, and service-seam expectations.
- `/home/me/Documents/projects/teleframe/tests/Standalone/PlainPhpLoadTest.php`: PHPUnit expectations mirroring the standalone checks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php`: authoritative served-workflow registry and reusable APIs.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`: actual workflow and activity registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php`: backup workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/CheckNoShowWorkflow.php`: notify workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StorePruneWorkflow.php`: prune workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/Worker/StoreSyncWorkflow.php`: sync workflow registration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`: catalog disclosure and schedule installation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/`: schedule clients, publishers, resolver, maintenance specs, and worker sources.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: worker bootstrap and seam-file refusal behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/TstoreCommand.php`: `tstore` schedule/job documentation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/NotifyCommand.php`: `notify` schedule/job documentation and workflow literal.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/StoreBackupServiceProvider.php`: schedule binding/publication documentation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php`: null-publisher behavior.
- `/home/me/Documents/projects/teleframe/docs/store.md`: primary operator documentation.
- `/home/me/Documents/projects/teleframe/docs/`: schedule, worker, and handler documentation.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: historical entries; alone insufficient for documentation coverage.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/`: schedule/worker plans and stop conditions.
- `/home/me/Documents/projects/teleframe/docs/superpowers/specs/`: schedule/worker specifications and stated limits.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing uncommitted modification; do not alter.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
