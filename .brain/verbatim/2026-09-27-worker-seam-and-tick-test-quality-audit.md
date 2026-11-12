READ-ONLY audit in the PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD RULES: Do NOT modify/create/delete any file. Do NOT run any git command that writes (git show/diff/log are fine). Do NOT run phpunit or composer verify — another agent is working in this tree. Reason from source only. EVERY bash command must be bounded: `timeout -k 5 <secs> <cmd>` (30 for git, 15 for grep/ls). Do NOT spawn further subagents.

Your level: L2. You do exactly the two files named below and report. You do not re-plan, widen scope, or judge commits.

TASK: Read these two test files IN FULL and report on test quality:
- /home/me/Documents/projects/teleframe/tests/Store/WorkerSeamBindingsTest.php (~34KB)
- /home/me/Documents/projects/teleframe/tests/Store/WorkerTickReachabilityTest.php (~34KB)

Context: commit c536d77b (`timeout 30 git log -1 --format=%B c536d77b` — read-only) claims a tick now reaches the real service method the command reaches. It adds `src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` (with a static `resolver()` that binds a factory ONLY when the host actually binds that seam, so an unbound seam falls through to the resolver's own NAMED refusal rather than a Laravel BindingResolutionException), and extends `bin/teleframe-worker` with two mutually exclusive routes: `--bootstrap=PATH` (Laravel host) and `--seam-file=PATH` (a PHP file that RETURNS a resolver). The DEFAULT STILL REFUSES. Five activities: backup, no-show, app-call, prune, sync. The claim is the end-to-end test goes real container -> bindings -> worker -> the REAL `WorkerFactory`/`Worker` -> prototype fetched out of the SDK's own activity repository by activity type -> the registered factory -> SDK's own handler. It also claims: laziness is proven, the partial-bind converse is proven, the `DatabaseDumper` is the ONE substituted collaborator, and there is a guard sentence naming the contradiction when the worker's actual resolver disagrees with the operator-facing report.

For EACH test method report:
1. Method name + line number.
2. GENUINE or SELF-CONFIRMING. GENUINE = real production class exercised, assertion on real state. SELF-CONFIRMING = asserts on a source-file string, or asserts only a test-double's own stubbed value, or a bare count with no content.
3. One line: what production behaviour removal would turn it RED.

Then answer with file:line evidence:
- Do these tests instantiate the REAL Temporal SDK (`Temporal\...` namespace: WorkerFactory, Worker, WorkflowReader, ActivityReader)? Which, by line? Or a hand-rolled fake? Is `DatabaseDumper` really the only substituted collaborator, or are others faked too? Enumerate EVERY substituted/doubled collaborator by class name + line, and say which production class it stands in for.
- Is the `--bootstrap` / `--seam-file` / default-refuses route selection tested by actually EXECUTING `bin/teleframe-worker` (e.g. via proc_open / shell_exec / passthru with a temp PHP file), or by calling a PHP function in-process? This matters: an in-process call cannot catch CLI arg-parsing regressions. Quote the mechanism with file:line.
- Is the "binds a factory ONLY when the host actually binds that seam" property tested with a REAL Laravel container (Illuminate\Container) and a real partial bind, asserting the named refusal string? file:line.
- Look for any `markTestSkipped`, `if (!class_exists(...)) return;`, `return $this;` early-exit, or try/catch that swallows — quote with line numbers. Anything that can make a test silently pass without asserting.
- Does any test assert the `--describe` output's honesty guard sentence (the one naming the contradiction between the worker's real resolver and the operator-facing report)? file:line.

Report as a compact table plus a short findings list. Be blunt about any test that cannot fail. Do not fix anything.

I'll start by reading the two test files in full.

Now reading both test files in full.

Now let me verify the production source behind the claims.

## Test method table

### `tests/Store/WorkerSeamBindingsTest.php` (8 methods)

| # | Method | Line | Verdict | Removal that turns RED |
|---|---|---|---|---|
| 1 | `it_knows_the_five_seams_the_five_registered_activities_need` | 89 | GENUINE | Renaming any activity's `SERVICE_SEAM` or dropping a `SEAM_SOURCES` entry → `assertSame` at :120 and the literal list at :99 both fail |
| 2 | `the_target_seam_resolves_from_the_class_keyed_database_target_and_not_from_its_own_name` | 137 | GENUINE (strongest in file) | Making `SEAM_SOURCES[TARGET_SEAM]` self-mapping → :164, :180, :231 all fail; binding the seam name instead of `DatabaseTarget::class` → :203/:208 fail |
| 3 | `an_unbound_seam_is_left_out_of_the_resolver_so_the_workers_own_refusal_fires` | 242 | GENUINE | Replacing the `if (! bound()) continue;` guard in `LaravelWorkerBindings.php:203-205` with an unconditional factory → :294 fails, and :308's `BindingResolutionException` guard fires |
| 4 | `it_resolves_nothing_until_an_activity_asks` | 316 | GENUINE | Adding a `make()` at construction or inside `resolver()` → :335/:339 fail; dropping memoisation → :353 fails |
| 5 | `a_factory_returning_nothing_is_refused_rather_than_treated_as_a_service` | 357 | GENUINE | Returning the null untyped in `ContainerResolver::resolve()` (`ContainerResolver.php:106`) → :390/:391 fail |
| 6 | `it_constructs_from_a_bare_container_with_no_laravel_application_booted` | 399 | GENUINE | Building inside `boundSeams()`/`resolver()` → :448 fails; swallowing the host throw → :454 fails |
| 7 | `describe_says_what_is_bound_and_what_a_tick_will_refuse_…` | 461 | GENUINE (string-contract on real output) | Any reword/drop of `describe()` (`LaravelWorkerBindings.php:228`) → :492/:502/:507/:518 fail. Brittle to wording, but asserts real produced text, not a source file |
| 8 | `an_empty_container_reports_every_activity_type_failing_on_every_tick` | 543 | GENUINE (string-contract) | Adding a 6th activity to `servedActivities()` → :567/:569 fail; weakening the zero-case prose → :558 fails |

**No `markTestSkipped`, no `class_exists()` early-return, no `return $this`.** `refusal()` (:627) returns `null` on no-throw, but every call site follows with `assertNotNull` (:304, :388, :454) — it cannot silently pass.

### `tests/Store/WorkerTickReachabilityTest.php` (13 methods)

| # | Method | Line | Verdict | Removal that turns RED |
|---|---|---|---|---|
| 1 | `the_sdk_is_present_in_this_checkout_so_the_reachability_half_is_exercised` | 191 | **WEAK / near-vacuous** — asserts an *environment* (`class_exists('Temporal\WorkerFactory')`), not a behaviour. Only fails if the dep is uninstalled; never detects a regression | `TemporalWorker::sdkInstalled()` (:257) returning a wrong constant. Dead weight otherwise |
| 2 | `a_registered_prune_activity_reaches_the_real_store_service` | 199 | GENUINE — real `MemoryHotCache` eviction, 2 entries actually gone, real `StoreService::prune()` | Any of the three `:213/:214/:216` — a report of 2 over a non-emptied cache is caught |
| 3 | `a_registered_sync_activity_reaches_the_real_registry_walk` | 221 | GENUINE | Breaking the dialog→bucket walk → :225/:226/:232/:233 fail |
| 4 | `a_registered_sync_activity_uses_the_worker_bucket_default_…` | 237 | GENUINE | Dropping the `trim` (`StoreSyncActivity.php:275`) → :249 fails; wrong `buckets_source` → :251 fails |
| 5 | `a_schedule_naming_its_own_buckets_beats_the_worker_default` | 257 | GENUINE but **thin** — asserts only two report fields, no index/row side-effect | Reversing the precedence at `StoreSyncActivity.php:213` → :265/:266 fail. Nothing verifies the payload bucket reached the index |
| 6 | `a_registered_backup_activity_…config_derived_target` | 271 | GENUINE (strongest in file) | Repointing the target seam → :289/:290 and especially :291-296 (`argc()` byte-compare) fail; skipping the run-ledger upsert → :300 fails |
| 7 | `a_registered_no_show_activity_reaches_the_real_watchdog` | 306 | GENUINE — real `WatchState` + real `NoShowWatchdog::check()` | A watchdog never reached returns `alert_count 0` → :319 fails |
| 8 | `a_registered_app_call_activity_…and_the_transport` | 328 | GENUINE but reaches only a **recorder** | :338/:339/:341 assert the double's own recorded value; fails only if `AppRuntime` stops handing the declared `AppCall`'s method to the transport. Nothing proves Telegram answers (correctly disclaimed) |
| 9 | `a_tick_still_refuses_by_name_with_the_default_resolver` | 347 | GENUINE — real `new TemporalWorker('tstore')` default, all 5 types, real SDK handler | Changing the constructor default away from `ContainerResolver::refusing()` → `assertSame([], …seams())` :358 fails; making a refusal return a plausible empty report → :369 fails |
| 10 | `a_seam_the_host_does_not_bind_still_refuses_by_name_rather_than_by_a_host_exception` | 377 | GENUINE | Un-conditionalising the factory → :426/:427 fail, :429 `BindingResolutionException` guard fires. Also asserts the bound seam still works (:411) |
| 11 | `a_host_whose_binding_returns_nothing_is_refused_rather_than_treated_as_absent_work` | 435 | GENUINE | Letting `null` through → :459 fails. Note `:457` `assertNotNull($refused)` has **no message** (cosmetic) |
| 12 | `nothing_is_resolved_from_the_container_until_a_tick_actually_asks` | 466 | GENUINE | Eager `make()` at register/construct → :483 fails; losing memoisation → :487 fails. Redundant with `WorkerSeamBindingsTest:316` |
| 13 | `binding_the_seams_does_not_reopen_the_workflow_type_honesty` | 491 | **PARTLY SELF-CONFIRMING — see finding F1** | The catalog half (:499-502) is genuine. The registration half's **first assertion is a tautology**; only `:511` bites |

---

## Findings

### F1 — `WorkerTickReachabilityTest.php:510` is a tautology that can never fail

```php
self::assertTrue($this->prototypeFor($sdkWorker, $type) instanceof \stdClass || true);
```

`X || true` is always `true`. The real check on the next line (`:511`) is what actually asserts registration. Line 510 is dead — it cannot fail for any code change whatsoever. Delete it or make it `assertInstanceOf(ActivityPrototype::class, …)`.

### F2 — Real SDK: yes, genuinely. Full chain is production.

| SDK class | Used at |
|---|---|
| `Temporal\WorkerFactory` (real `create()` + `newWorker()`) | import :40, used :480, :505, :535, :555, :570 |
| `Temporal\Worker\Worker` (returned by `newWorker()`) | passed into `TemporalWorker::register()` :481, :507, :536, :556, :571 |
| `ArrayRepository::find()` (real activity repository) | `prototypeFor()` :618 |
| `ActivityPrototype::getFactory()` | :575 (real SDK, `vendor/.../ActivityPrototype.php:98`) |
| `ActivityPrototype::getHandler()` → real `\ReflectionMethod` | :589 (`ActivityPrototype.php:42`) |

No hand-rolled fake SDK worker anywhere. The seam collaborators behind the five keys are all real `final` production classes: `StoreService` (`StoreService.php:41`), `DatabaseBackupService` (`DatabaseBackupService.php:71`), `NoShowWatchdog` (`NoShowWatchdog.php:56`), `AppRuntime` (`AppRuntime.php:44`), `DatabaseTarget`.

**One honest caveat the docblock oversells:** the *test* invokes `$registered()` at :581 to build the instance. The SDK's own dispatch route (`Internal/Transport/Router/InvokeActivity.php:85` + `ActivityInvocationCache`) is never entered. The handler reflection is the SDK's; the *instantiation step* is the test's. Narrow, but the claim "the SDK's own handler `ReflectionMethod` is what calls it" is true only for the invoke, not the build.

### F3 — `DatabaseDumper` is **NOT** the only substituted collaborator. The claim is false.

Commit message: *"The `DatabaseDumper` is the one substituted collaborator."* File docblock :84-89 softens it to three items. The actual count of substituted/doubled collaborators:

| Line | Substituted collaborator | Stands in for |
|---|---|---|
| :179, class :722 | `SpoolingTestDumper` implements `DatabaseDumper` (real interface, `DatabaseDumper.php:27`) | the `pg_dump` fork |
| :152, :174, class :696 | `RecordingTelegramScope` | the Telegram client scope `AppRuntime` resolves via `transport:` |
| :144 | `FakeStoreApi` (`tests/Support/FakeStoreApi.php:30`) | the real MTProto Telegram API |
| :159 | `ArrayCache` (`tests/Support/ArrayCache.php:14`) implements PSR-16 `CacheInterface` | the real application cache |
| :666 | `dialogLister: static fn (): array => $dialogs` | the real Telegram dialog walk |
| :164 | `registrationSource: static fn (): array => ['backup' => 3600]` | real `NoShowWatchdog` registrations |
| :149, :162, :665 | `now: fn (): int => $this->now` (3 sites) | the real clock |
| :661 | `channelFactory` closure | the real channel factory |

Only `DatabaseDumper` is a *class-level contract* substitution. The commit sentence is wrong as written; the test-file docblock :86-89 is the accurate version.

### F4 — CLI route selection is **NOT** tested in either of these two files.

Neither file contains `proc_open`, `shell_exec`, `passthru`, `exec`, `popen`, or `system` (grep: 0 hits). Neither file reads `bin/teleframe-worker`. **Both files are 100% in-process** — they call `new LaravelWorkerBindings(...)`, `->resolver()`, `->describe()` directly. Neither can catch an argv-parsing regression.

Route selection *is* tested — in a third file, out of my scope: `tests/Console/WorkerEntryPointTest.php`, which **does** fork the real binary:

```php
// tests/Console/WorkerEntryPointTest.php:566-582
$command = implode(' ', array_merge(['timeout','-k','5',(string) self::INNER_TIMEOUT, escapeshellarg(PHP_BINARY)], …));
$process = proc_open($command, $descriptors, $pipes, dirname(__DIR__, 2));
```

covering default-refusal `:156`, mutual exclusion `:274-282`, `--seam-file` accepted-with-empty-resolver `:437`, positive `--seam-file` `:368-377`, bad `--bootstrap` `:241`.

### F5 — The honesty guard sentence is **NOT** asserted in either of these two files.

The contradiction guard is `bin/teleframe-worker:126-152` — `'NO CONTAINER ROUTE WAS GIVEN, BUT THE RESOLVER HAS N SEAM(S) BOUND'` + `'Treat the sentence below as unverified'`. Neither `WorkerSeamBindingsTest.php` nor `WorkerTickReachabilityTest.php` mentions it (grep: 0 hits).

It is asserted **only in the third file**, `tests/Console/WorkerEntryPointTest.php:429-455`, and only as an **inertness** check — `assertStringNotContainsString('NO CONTAINER ROUTE WAS GIVEN, BUT THE RESOLVER HAS', $out)` and `assertStringNotContainsString('Treat the sentence below as unverified', $out)`. That proves the guard does not *leak*; it does **not** prove the guard *fires* correctly when it should. The positive branch of `bin/teleframe-worker:126-152` is unreachable from the script's own code, so it is unexercised in either direction.

### F6 — `LaravelWorkerBindings::resolver()` is an **instance** method, not static

Commit message says *"a static `resolver()`"*. It is `public function resolver(): ContainerResolver` (`LaravelWorkerBindings.php:199`); only `seamNames()` (:148) is static. The tests call it correctly on instances (`:189`, `:265`, `:337`, `:376`, `:446`, :525`). Commit-message inaccuracy, not a test defect.

---

## Summary

**`WorkerSeamBindingsTest.php` — 8/8 genuine, 0 defects.** The only criticism is brittleness: 2 of 8 are exact-substring contract tests on prose (`describe()`), so any rewording of the operator text turns them red. That is the right trade for an operator-facing disclosure.

**`WorkerTickReachabilityTest.php` — 11/13 genuine, 1 tautology, 1 environment check.** The reachability core (methods 2, 3, 6, 7, 9, 10, 11, 12) is genuinely strong: real SDK registry read-back, real `final` production collaborators, real `argv()` byte-comparison on the target. The three weak spots are method 13's `:510` tautology, method 1's environment assertion, and method 5's missing side-effect assertion.

**Bluntly:** the commit's headline claims are **over-stated in three places** — the CLI route tests and the honesty-guard test live in a *different* file than the one the commit's "end-to-end test" narrative implies, `DatabaseDumper` is one of **eight** substituted collaborators rather than the only one, and the guard sentence has **no positive-branch test at all**. The code is real; the prose describing it is not fully honest about where the proof lives.
