Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: the worker registers five activities and can run NONE of them
You own EXACTLY: `bin/teleframe-worker`, `src/Teleframe/Store/Schedules/Worker/` (all of it), `src/Laravel/Console/` (ONLY if you add a command, and only a new file), and test files under `tests/Store/` and `tests/Console/`.
DO NOT touch `src/Teleframe/Notify/`, `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/config/notify.php`, `src/Teleframe/Store/` outside `Schedules/`, `src/Laravel/Providers/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`. (Another agent is live in `src/Teleframe/Notify/` and `src/Laravel/config/notify.php` right now.)

## The gap, established by the agent that shipped the previous slice
`bin/teleframe-worker` constructs `new TemporalWorker($taskQueue, $pairs)`, which gets the default `ContainerResolver::refusing()`. So every activity tick fails with *"needs the `teleclient.tstore.service` seam and nothing is bound to it"*.

**This is PRE-EXISTING and identical for all five activities.** The seams the registered activities need are:
- `teleclient.store.backup.service` → `StoreBackupDumpActivity`
- `teleclient.notify.watchdog` → `CheckNoShowActivity`
- `teleclient.app.service` → `RunAppCallActivity`
- `teleclient.tstore.service` → `StorePruneActivity`, `StoreSyncActivity`

None is bound. So `2350ff61` and `9c44f927` made the worker real in the sense that matters for honesty — every armed schedule now says whether a worker serves it, and the tree's own types are served — **and it still cannot execute a single tick.** The recurring job is no longer a fiction and cannot fire.

## The goal
1. **Bind the seams so a tick can actually run.** The worker is a `bin/` script, not an artisan command, precisely so no provider edit was needed. Decide how it reaches the container, and be honest about the choice:
   - bootstrapping the host's Laravel app is the natural route (there is a `Tests\Schema\TestCase` Testbench pattern and a `host-install` CI job that builds a real `laravel/laravel` host — look at both before choosing);
   - or a `--seam`/`--container` flag letting a host pass its own factory explicitly, with the refusing resolver staying the default so an unbound worker still fails LOUDLY by name.
   Whatever you pick: **the default must keep refusing**, because a worker that silently did nothing would be precisely the false success this project has spent a cycle removing.
2. **A `--buckets` equivalent.** `StoreSyncActivity` reads `payload['buckets']`, but the entry point has no way to set a payload for a scheduled tick, so a scheduled sweep cannot name buckets. The previous agent flagged this and left it. Either give the entry point the option, or make the absence of buckets a clearly stated default rather than a silent one.
3. **Do not weaken the honesty machinery.** `WorkflowTypeCatalog` has just been made deliberately stronger: `ACKNOWLEDGED_UNSERVED` is empty, gaps are recorded through a constructor `$unserved` map, and two tests assert every type the tree produces is served. Your change must not reopen that. If a type genuinely cannot be served once the seams are bound, record it through the constructor map with a reason — do not delete a test.
4. **Keep every property.** `temporal/sdk` stays require-DEV, reachable only behind `class_exists` guards; no SDK class in any signature; nothing dials or resolves at construction; `php bin/standalone-smoke.php` must still exit 0 with no container; the refusing default must still refuse by name.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. SHORT focused suites green: `vendor/bin/phpunit tests/Store/ tests/Console/` (allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/Schedules/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Store/Schedules/` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. `pint --test` clean on your files.
7. **Prove a tick can now reach a collaborator, end to end, without a live Temporal server or live Telegram.** A test that constructs the worker with a bound container and drives one activity's handler against a fake must exist — that test is the thing that does not exist today. And the converse: with the DEFAULT resolver, a tick must still refuse by name. Both are required; the second is the one that protects the honesty property.
8. **Falsify, and report counts**: unbind the container and confirm the reachability test fails; swap back to the refusing default and confirm the refusal test fires.

## Honest limits to record
No live Temporal server and no live Telegram run exist in this repo. A test can prove a tick REACHES a collaborator and that the collaborator is the real service method; it cannot prove Temporal dispatches the tick, and it cannot prove a real message was sent. Say so in the tool's own output and in your report — the same discipline the previous two slices used, and the reason their disclosures are trustworthy.

Report concisely: how the worker reaches the container, the default that keeps refusing, the `--buckets` decision, what the end-to-end tick test actually reaches, falsification counts, gate output, and every limit.

I'll start by reading AGENTS.md and the current state of the code I own.

Let me read the Worker module and the key seams.

Now the five activities and the spec producer.

Let me research the binding surfaces in parallel while I read the test conventions.

Four of five seams are bound in providers; the fifth (`backup.target`, singular) is bound nowhere. Let me verify that and read the remaining pieces.

Baseline: 562 tests green. Now let me check the smoke gate's contract before fixing the API.

Contract is fixed. Dispatching the implementation wave — three disjoint file sets, one message.

All three landed. Let me review what they actually wrote before writing the tests.

Now the highest-stakes piece, which I keep myself: the reachability test. Let me see how the existing suite retrieves registered activities from the real SDK.

All five collaborators can be the real classes. Let me check the AppRuntime test conventions and the support doubles.

Now the reachability test — the artefact that does not exist today.

Now let me fix the mistakes in my test.

Now the `assertInstanceOf($type, ...)` bug — a type string is not a class name.

13 tests, 143 assertions, all five activities reaching real collaborators. Now the two remaining test files — dispatched in parallel while I do the falsification.

Both agents surfaced real defects in my own file. Let me fix them rather than paper over them.

Now the caller must pass `null` when no route was given, and the throw-branch should name the expected class.

The corrected behaviour invalidates one assertion in the entry-point test — it was asserting the defect. Let me update it.

Exactly the flip the agent predicted. The test was asserting the gap; now it should assert the fix.

Now the falsification: does each claim actually fail when I break it?

**Falsification 4 failed — that is a real hole in my own work.** The no-route prose is hardcoded, so it would print "binds no factory for any seam" even if a seam *were* bound. Let me fix that.

Now a test that would have caught it — asserting the no-route report tracks the resolver's actual state.

Now re-run falsification 4 — the same break that slipped through before.

Falsification 4 now catches it. Running the full gate set.

The worker can now run a tick. Nothing committed, nothing pushed.

## How the worker reaches the container

`bin/teleframe-worker` gained two **explicit, mutually exclusive** routes. New class `LaravelWorkerBindings` reads a host container and produces the `ContainerResolver`.

- `--bootstrap=PATH` — a real Laravel host, mirroring this repo's own precedent at `bin/prove-host-install.php:407-412`: `require` its `bootstrap/app.php`, `$app->make(Kernel::class)->bootstrap()`, and `$app` *is* the container.
- `--seam-file=PATH` — a non-Laravel host whose PHP file **returns** a `ContainerResolver`.

**No auto-discovery.** Nothing boots a host app unless asked.

Four of the five seams were already bound by this package's own providers; nothing handed them to the worker. The fifth, `teleclient.store.backup.target`, is bound by **no** provider — its source is the class-keyed `DatabaseTarget::class` (`StoreBackupServiceProvider.php:558`), which is exactly what `TstoreCommand.php:488` resolves for the manual dump. A scheduled dump and a manual dump now reach the same target. `SEAM_SOURCES` keys the shared tstore seam off `StorePruneActivity::SERVICE_SEAM`; both consts are the identical string, so the map is five entries, not six.

## The default that keeps refusing

`ContainerResolver::refusing()`, unchanged. And the load-bearing detail: `LaravelWorkerBindings::resolver()` binds a factory **only when the host actually binds that seam**. An unbound seam gets no factory, so the tick falls through to `ContainerResolver`'s *own* named refusal — not a Laravel `BindingResolutionException` about a binding the operator never wrote.

## `--buckets`

A schedule's payload is fixed server-side at arm time and no argument rides a tick, so the worker is the only place a list can enter. Three-way precedence, and **every tick reports which one** via `buckets_source` — because two of the three produce the same empty list, and an empty `requested_buckets` on a job whose whole output is a count is unreadable:

1. `schedule` — the payload named it; wins always, even when empty ("register nothing extra")
2. `worker-default` — the `--buckets` list
3. `command-default` — neither; the command's own empty default

`$defaultBuckets` is TemporalWorker's **sixth** parameter, after `$sdkProbe`, because `bin/standalone-smoke.php:686` (not my file) passes five positional args.

## What the end-to-end tick test actually reaches

`tests/Store/WorkerTickReachabilityTest.php` walks the whole path: real container → `LaravelWorkerBindings` → `TemporalWorker` → **real** `WorkerFactory`/`Worker` → the prototype fetched **out of the SDK's own activity repository by its activity type** → the factory *this package* registered → **the SDK's own handler `ReflectionMethod`**. All five collaborators are the **real final classes** over this repo's in-memory ports. Verified: real cache eviction (2 evicted, cache empty, command's `prune()` then finds 0), real dialog walk + bucket rows, real backup report + `pg_dump` argv from the config-derived target, real watchdog alert read through the real `WatchState`, real `AppRuntime` dispatching the catalogued `getMe`. Plus the converse for all five, the partial-bind converse, a null-returning binding, laziness, and the catalog.

## Falsification counts

| # | Break | Result |
|---|---|---|
| 1 | unbind the tstore seam | **5 of 13 fail** |
| 2 | binder back to refusing | **10 of 13 fail** |
| 3 | unbound seam → `null` (silent no-op) | **2 fail**; control green (1 test, 31 assertions) |
| 4 | entry point default silently binds a seam | **0 fail — a real hole in my own work** |

#4 was the point of doing this honestly. The no-route disclosure branched on `$route === null` alone, so it printed *"binds no factory for any seam"* over whatever resolver the worker actually held — a future one-line default edit would have made the operator-facing report state the opposite of the worker's behaviour while every test stayed green. Fixed: the branch now checks the resolver and reports truthfully, with a guard sentence naming the contradiction. Re-run: **2 of 9 fail.** A test named `the_no_route_disclosure_is_conditional_on_the_resolver_really_being_empty` now carries the record.

Two more defects the sub-agents found and I fixed: a `--seam-file` returning an empty resolver reported "NO CONTAINER WAS GIVEN" (false — the route *was* accepted); the throw-branch refusal never named the expected class.

## Gates

1. `php -l` — clean, 7 files
2. `vendor/bin/phpunit tests/Store/ tests/Console/` — **601 tests, 2536 assertions, OK** (1 pre-existing skip; baseline 562, +39 new)
3. `phpstan --level=5 src/Teleframe/Store/Schedules/` — **\[OK\] No errors** (22 files)
4. `grep -rn 'preg_' src/Teleframe/Store/Schedules/` — **no hits** (exit 1)
5. `php bin/standalone-smoke.php` — **exit 0**
6. `pint --test` — **passed**
7. The six `WorkflowTypeCatalog` / SDK-absent honesty tests — 6 tests, 39 assertions, green. No test deleted, no gap recorded, no producer added.
8. I did **not** run the full `phpunit` or `composer verify`; those are CI-lane. Not committed, not pushed.

## Honest limits

**No live Temporal server and no live Telegram run exist in this repo.** The tests prove a tick, taken from the real SDK's registry by the real activity type name, **reaches the real service method the command reaches**. They do not prove a server dispatches the tick, and they do not prove a message was sent. The `DatabaseDumper` interface is the one substituted collaborator — it spools real bytes through the real `DumpWorkspace` and returns a real `DumpResult`, so everything after the dump is production code, but it does not fork `pg_dump`. The `--describe` banner and `LaravelWorkerBindings::describe()` both state these limits in their own output.

One gap for a later cycle: the polling banner's "NO SEAM IS BOUND" sentence is unproven by any test, because reaching it requires a server this repo doesn't have. It's recorded in the test file as an explicit limit rather than left looking covered.
