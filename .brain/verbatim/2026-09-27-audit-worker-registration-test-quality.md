READ-ONLY audit in the PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD RULES: Do NOT modify/create/delete any file. Do NOT run any git command that writes (git show/diff/log/grep are fine). Do NOT run phpunit or composer verify — another agent is working in this tree. Reason from source only. EVERY bash command must be bounded: `timeout -k 5 <secs> <cmd>` (use 30 for git, 15 for grep/ls). Do NOT spawn further subagents.

Your level: L2. You do exactly the two files named below and report. You do not re-plan, widen scope, or judge commits.

TASK: Read these two test files IN FULL and report on their test quality:
- /home/me/Documents/projects/teleframe/tests/Store/TemporalWorkerRegistrationTest.php (~28KB)
- /home/me/Documents/projects/teleframe/tests/Store/ScheduleWorkerCoverageTest.php (~8KB)

Context: commit 2350ff61 (`git log -1 --format=%B 2350ff61` — run that, it is read-only) claims a worker was added: `bin/teleframe-worker`, `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` registers FOUR workflow types, `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php` lists them, and `TemporalSchedulePublisher::install()`/`describe()` emit a `worker: NOT SERVED ...` disclosure clause plus a `KNOWN GAP:` clause. It claims the registration was "verified against the REAL SDK's own WorkflowReader/ActivityReader on a real Worker" and that the absent-SDK path is proven refusing through an injectable availability probe.

For EACH test method in those two files report:
1. Method name + line number.
2. GENUINE or SELF-CONFIRMING. GENUINE = a real production class is instantiated/exercised and the assertion is on real state (real SDK objects, real return values, real thrown exception). SELF-CONFIRMING = asserts on a source-file string (e.g. reads TemporalWorker.php as text and greps it), or asserts only on a test-double's own stubbed value, or is a bare count with no content (the project explicitly rejected `count($types) === 6` in favour of naming the exact list).
3. One line: what production behaviour it would catch being removed/broken, i.e. would it go RED if that behaviour were deleted?

Then answer these specific questions with file:line evidence:
- Does TemporalWorkerRegistrationTest actually instantiate the real Temporal SDK classes (namespace `Temporal\...`)? Which ones, by line? Or does it stand in a fake SDK via an injectable availability probe / fake readers? Is the "real SDK readers on a real Worker" claim supported by a test, or is the real SDK only reached in the live-gate/optional test? Check for any `markTestSkipped` / `TELEFRAME_` env-guard / `if (!class_exists(...)) return;` early-exit patterns and quote them with line numbers — an early-exit that silently returns makes a test self-confirming.
- Is the NOT SERVED / KNOWN GAP disclosure tested by asserting on the real return value of `TemporalSchedulePublisher::install()` or `describe()` (genuine), or by asserting on a source string (self-confirming)?
- Does ScheduleWorkerCoverageTest enumerate producers by READING SOURCE (e.g. globbing src/ files and parsing for workflow type string literals)? If so, is that a genuine guard or a self-confirming one? Quote the mechanism with file:line.
- Count the test methods and assertions per file (read the file; do not execute it).

Report as a compact table plus a short findings list. Be blunt about any test that cannot fail. Do not fix anything.

I'll read both test files in full and inspect the production classes they reference.

Now let me verify the production classes these tests claim to exercise.

Now the publisher, the commit message, and skip/env-guard patterns.

Now checking for skip/env-guard patterns and the real SDK's reader classes.

## Audit: `tests/Store/TemporalWorkerRegistrationTest.php` (647 lines) + `ScheduleWorkerCoverageTest.php` (180 lines)

**No test in either file reads a production source file as a string and greps it.** Both files are unusually clean on that axis — the only `file_get_contents` is the producer *enumerator* (L507), and its assertion lands on a real `WorkflowTypeCatalog::serves()` return value.

### File 1 — TemporalWorkerRegistrationTest.php

| # | Method (line) | Verdict | Would go RED if behaviour deleted? |
|---|---|---|---|
| 1 | `the_sdk_is_present_in_this_checkout_so_the_registration_half_is_exercised` (L48) | GENUINE | YES — real `TemporalWorker::sdkInstalled()` (L54). Also a *vacuity guard*: pins that the other 23 tests really hit the SDK. |
| 2 | `it_registers_the_workflow_type_the_backup_spec_emits` (L57) | GENUINE | YES — real SDK registry key `teleframe:tstore backup`. |
| 3 | `it_registers_the_workflow_type_the_notify_command_emits` (L66) | GENUINE | YES — real key `teleclient.notify.check-no-show`. |
| 4 | `it_registers_one_app_call_type_per_declared_pair` (L75) | GENUINE | YES — two real SDK prototypes under exact per-pair names. L85's `assertCount(7,…)` is count-only *but* the 7 are all named across L62/L71/L83/L84/L350/L352. |
| 5 | `it_registers_no_app_call_type_when_none_is_declared` (L88) | GENUINE | YES — L97 forbids a wildcard app-call family; a wildcard `register` would go red. |
| 6 | `the_app_call_type_it_registers_is_byte_identical_to_the_one_app_call_spec_emits` (L100) | GENUINE — **best test in the file** | YES — real `AppDefinition::define()` → real `AppCallSpec::installSpec()` (AppCallSpec.php:56) output vs real SDK registry. Cannot drift. |
| 7 | `the_catalog_serves_exactly_the_types_the_tree_produces` (L118) | GENUINE (mildly overnamed) | YES for what it asserts. Name says "exactly" but it only asserts *positives*; exhaustiveness is test #8. |
| 8 | `the_catalog_does_not_claim_a_type_no_producer_emits` (L135) | GENUINE | YES — real `serves()` returning false on 6 concrete strings. |
| 9 | `it_registers_every_activity_type_the_workflows_stub` (L150) | GENUINE | YES — real `getActivities()` keys, which the SDK's `ActivityReader` derives from `#[ActivityMethod(name: self::TYPE)]` (ActivityReader.php:169). |
| 10 | `served_types_and_the_registry_agree` (L166) | GENUINE | YES — real SDK registry keys vs real `servedTypes()`, `assertSame` on the whole list. |
| 11 | `it_refuses_a_client_where_a_worker_is_required` (L181) | GENUINE | YES — real `method_exists` guard throws real `RuntimeException` (TemporalWorker.php:302). |
| 12 | `with_the_sdk_absent_it_refuses_by_name_and_registers_nothing` (L202) | GENUINE (absence is *faked*) | YES — real thrown exception. `explodingWorker()` (L609) throws `\LogicException` if any `register*` is called, so guard-after-registration fails. But the "SDK absent" state comes from the injected probe, not from the environment. |
| 13 | `run_also_refuses_before_touching_the_sdk` (L232) | GENUINE, one dead assertion | YES — removing the guard reaches `newWorker()` → `\LogicException`, which is **not** caught by `catch (\RuntimeException)` (siblings, not parent/child) → test errors. **L259 `assertStringNotContainsString('SDK factory was reached', $refused)` is unreachable dead code** — `$refused` can never hold that string. |
| 14 | `describe_says_the_sdk_state_and_never_claims_a_tick_fires` (L263) | GENUINE | YES — real `describe()` return, real `sdkAvailable()` branch. |
| 15 | `describe_says_plainly_when_no_app_call_is_declared` (L275) | GENUINE | YES — real `describe()` on `$appCalls === []`. |
| 16 | `describe_says_loudly_when_the_sdk_is_absent` (L286) | GENUINE | YES — real `describe()` on the false-probe branch. |
| 17 | `it_constructs_with_no_container_and_resolves_nothing` (L295) | GENUINE | YES — real `taskQueue()` + real `resolver()->seams()`. |
| 18 | `a_container_free_activity_refuses_by_name_instead_of_pretending_to_work` (L307) | GENUINE | YES — real `StoreBackupDumpActivity::dump([])` throws naming `teleclient.store.backup.service`. |
| 19 | `the_app_call_activity_refuses_a_tick_that_names_no_call` (L321) | GENUINE | YES — real guard at `RunAppCallActivity.php:67`. |
| 20 | `it_serves_both_spellings_of_the_no_show_type` (L334) | GENUINE | YES — real SDK registry holds both spellings; the alias goes through the SDK's real `WorkflowPrototype` + real `ArrayRepository::add`, and `EntityNameValidator::validateWorkflow()` runs in its ctor. |
| 21 | `every_schedule_type_the_tree_produces_is_served_or_acknowledged_as_a_known_gap` (L364) | GENUINE guard, **source-driven discovery** | YES — a new producer type flows from real source into real `serves()`. |
| 22 | `the_acknowledged_gap_mechanism_still_works_although_the_list_is_now_empty` (L401) | GENUINE | YES — real `verdict()` on a real constructor-injected `$unserved`. Keeps the empty-list branch alive. |
| 23 | `a_recorded_gap_can_never_promote_a_type_to_served` (L438) | GENUINE | YES — real `serves()` ordering. |
| 24 | `every_type_the_tree_produces_is_now_served_with_nothing_acknowledged` (L462) | GENUINE | YES — same enumerator with the escape hatch removed. |

**Counts (read, not executed): 24 methods, ~79 assertions.** Asserting lines: 1,1,1,3,2,1,5,6,5,1,3,4,3,4,3,2,2,2,2,4,1,6,5,12 — the last two are foreach-multiplied over the 6 enumerated producer types (AppCallSpec probe, backup ×2, maintenance ×2, notify ×1).

### File 2 — ScheduleWorkerCoverageTest.php

| # | Method (line) | Verdict | Would go RED if behaviour deleted? |
|---|---|---|---|
| 1 | `arming_a_type_the_package_does_not_serve_says_so_loudly` (L39) | GENUINE | YES — real `install()` return (TemporalSchedulePublisher.php:139-147). |
| 2 | `describe_reports_the_uncovered_type_after_install` (L66) | GENUINE | YES — real `describe()` (workerCoverage, L273-289). |
| 3 | `a_served_type_is_reported_as_served_and_not_as_not_served` (L85) | GENUINE | YES — blocks "fix by alarming about everything". |
| 4 | `the_one_shot_path_also_discloses_worker_coverage` (L101) | GENUINE | YES — the one-shot branch (L162-164). |
| 5 | `describe_before_install_still_says_nothing_is_armed` (L117) | GENUINE | YES — `armedStatus()` L236. |
| 6 | `the_standing_worker_sentence_names_the_entry_point_and_the_queue` (L129) | GENUINE | YES — `workerFooter()` L206. |

**Counts: 6 methods, 17 assertions** (5,2,2,1,3,4). The injected clients (L149/L170) are transport doubles only — no assertion touches their return values; the disclosure text comes from the real `WorkflowTypeCatalog`.

---

### Your specific questions

**1. Does it instantiate the real `Temporal\...` SDK? YES — and it is a real test, not a live-gate.**
- `use Temporal\WorkerFactory;` — L23.
- `WorkerFactory::create()` + `->newWorker('tstore')` → real `Temporal\Worker\Worker` at **L573-574** and **L590-591**.
- Read-back is the real SDK repository: `getWorkflows()` → `ArrayIterator($this->entries)` keyed by prototype ID (`vendor/temporal/sdk/src/Internal/Repository/ArrayRepository.php:47-50`).
- The fixed types go through `Worker::registerWorkflowTypes` → **`WorkflowReader::fromClass()`** (`Worker.php:73`), i.e. names come from the `#[WorkflowMethod(name: WorkflowTypeCatalog::…)]` attributes (`CheckNoShowWorkflow.php:35`, `StoreBackupWorkflow.php:46`, `StorePruneWorkflow.php:41`, `StoreSyncWorkflow.php:45`) — not from strings the test repeats.
- Activities go through the real **`ActivityReader`** (`ActivityReader.php:169`, name from `#[ActivityMethod(name: self::TYPE)]`).
- **No skip/env-guard/early-exit exists.** `grep -nE "markTestSkipped|TELEFRAME_|_ENV|class_exists|env\(|getenv|@requires|markTestIncomplete"` over both files returns exactly **one** hit — `ScheduleWorkerCoverageTest.php:23`, which is a *docblock sentence* quoting the config key, not a guard. There is no `if (!class_exists(...)) return;`. There is no live-gate/opt-in variant; the real SDK is reached unconditionally.
- **Caveat on the absent-SDK claim:** `with_the_sdk_absent…` (L202) and `run_also_refuses…` (L232) fake absence via `sdkProbe: static fn (): bool => false`. The assertions are on real thrown exceptions from real production code, so both *can* fail — but they prove the guard **branch**, not that a genuinely SDK-less host refuses. `sdkInstalled()`'s real `class_exists` path is covered only by the *positive* assertion at L54.

**2. NOT SERVED / KNOWN GAP: genuine — on real return values, not source strings.**
`ScheduleWorkerCoverageTest` asserts on the real `install()` array and real `describe()` string for all four NOT-SERVED/SERVED tests (L55-63, L81-82, L97-98, L114). No `file_get_contents`, no `assertStringContainsString` against a source file.
**But:** `KNOWN GAP:` is **never** tested through the publisher. `ACKNOWLEDGED_UNSERVED` is now `[]` (WorkflowTypeCatalog.php:169), so `TemporalSchedulePublisher` *cannot* emit a `KNOWN GAP:` clause in production. The only `KNOWN GAP` assertion is on a directly-constructed catalog with an injected gap (L425). The commit's claim that `install()`/`describe()` "emit a `KNOWN GAP:` clause" is true of the code and unreachable via the publisher — the branch survives only through the test-only constructor seam.

**3. `ScheduleWorkerCoverageTest` does NOT read source.** It has no `file_get_contents` at all; all six methods drive the real publisher.
The source-reading enumerator is in **file 1** (`producedScheduleTypes()`, L491-520): `file_get_contents` on 4 hard-coded producer paths (L494-499), then `activityLiteralsIn()` (L532-558) splits each `'activity' =>` line and takes the text between the first pair of single quotes — no regex.
**Verdict: a genuine guard, with a bounded scope.** The discovery is source-driven but the *assertion* (L391, L473/L475) is on a real `serves()`/`acknowledgedUnservedReason()` return, so a new unserved producer type goes RED. L505 `assertFileExists` catches a renamed/deleted producer. **Escape hatches:** a fifth producer in a *new file* is not scanned (hard-coded list), and a producer that assigns the type to a variable first (`'activity' => $type`) is skipped by the `'`-quote requirement. The commit's "pin against a FIFTH producer" only holds for a fifth producer added *to those four files* in that literal shape.

**4. Counts** — File 1: 24 methods / ~79 assertions. File 2: 6 methods / 17 assertions.

### Blunt findings
1. **`TemporalWorkerRegistrationTest.php:259` is dead code** — `assertStringNotContainsString('SDK factory was reached', $refused)` cannot fail. The sentinel `LogicException` from L250 is not a `RuntimeException`, so the `catch` at L253 never binds it; the guard-removed case errors out at the catch boundary, and `$refused` is always a `RuntimeException` message.
2. **Zero tests fail vacuously.** No skips, no env guards, no early returns, and L48-55 explicitly pins SDK presence so the other 23 cannot quietly degrade into stub-land. This is the correct pattern and it is rare.
3. **`KNOWN GAP:` is production-unreachable** and only provable through a test-only constructor argument. The commit message's framing ("`install()`/`describe()` … emit a `KNOWN GAP:` clause") overstates the tested surface.
4. **The "pin against a fifth producer" is soft-scoped** — 4 hard-coded filenames + one literal shape (L494-499, L537).
5. **Commit says "registers FOUR workflow types"; the code registers 4 classes + 1 alias + N app-call prototypes** (`registerWorkflowTypes` at TemporalWorker.php:314-319 plus `registerAliases` L405 and `registerAppCallTypes` L377). The test file itself says "five fixed types (one of them an alias)" (L85) — the commit prose is the imprecise part, the code is right.
6. **`bin/teleframe-worker` behaviour is untested by these two files** — they only assert it as a *string* (L228, L139). The file exists (24 KB, executable); its `--describe`/`--app`/`--call` paths are covered elsewhere (`tests/Console/WorkerEntryPointTest.php`, `bin/standalone-smoke.php:668-743`), not here.

Nothing fixed. No files modified.
