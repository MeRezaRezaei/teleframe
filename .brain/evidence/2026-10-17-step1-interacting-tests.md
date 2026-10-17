# Step 1 — Interacting Tests, detected by reverse-order execution

Run 2026-10-17, against `brain-test-smells` §2 step 1 ("Make failures
reproducible"). The corpus names running the suite in reverse order as *its own*
detection for Interacting Tests and says doing it regularly prevents them. This
lane runs it.

**This is a detection lane. Nothing was fixed. No file under `tests/` or `src/`
was edited.** `git status --porcelain` is empty at the time of writing; the only
artifact this lane produces is this file.

## Flags: what actually exists

Checked before running anything, as instructed — no flag was assumed:

```
$ vendor/bin/phpunit --help | grep -i order
  --order-by <order>    Run tests in order: default|defects|depends|duration|no-depends|random|reverse|size
  --resolve-dependencies / --ignore-dependencies / --random-order
  --random-order-seed <N>     Use the specified random seed when running tests in random order
  --reverse-order       Alias for "--order-by reverse"
```

**`--order-by=reverse` exists.** PHPUnit 12.5.35 on PHP 8.3.33. So does
`--order-by=random` with `--random-order-seed`, which turned out to matter (§4).
`--repeat` was not used — it is not a valid option here.

## Method actually used

Per-test outcomes were captured as JUnit XML for both orders and diffed
mechanically, rather than read off the console progress dots — a console `tail`
hides everything except the last few failures, and a test that is *skipped* in one
order but *passes* in the other is an order finding too, so it had to be part of
the comparison:

```bash
timeout -k 5 600 vendor/bin/phpunit tests/<Area> --log-junit /…/<Area>-base.xml
timeout -k 5 600 vendor/bin/phpunit tests/<Area> --order-by=reverse --log-junit /…/<Area>-rev.xml
```

Then a per-`testcase` diff over `class::name`, comparing state
(`passed`/`failed`/`skipped`) and reporting any test present in one run but not
the other. **1 per-test outcome diff across all 10 areas.** Scratch JUnit logs
live outside the repo (`/home/codeh/tmp/tf-rev/`) — `/tmp` is not writable on
this host.

## The table

| area | baseline result | reverse result | order-dependent test (file::method) | leaked state | classification (hypothesis) |
| --- | --- | --- | --- | --- | --- |
| tests/Bus | OK — 150 tests, 486 assertions, **12 skipped** | OK — 150 tests, 486 assertions, 12 skipped | none | — | — |
| tests/Handler | **OK — 186 tests, 392 assertions** | **FAIL — 186 tests, 391 assertions, 1 failure** | `MeRezaRezaei\Teleframe\Tests\Handler\TeleframeFacadeTest::test_on_message_runs_the_real_pipeline_through_run` | a `HandlerRegistry` populated by a **previous test method in the same process** — process-static, never reset between methods | **Context Sensitivity** (see §3) |
| tests/Stage | OK — 53 tests, 165 assertions | OK — 53 tests, 165 assertions | none | — | — |
| tests/Identity | OK — 78 tests, 152 assertions | OK — 78 tests, 152 assertions | none | — | — |
| tests/Realtime | OK — 8 tests, 18 assertions | OK — 8 tests, 18 assertions | none | — | — |
| tests/Teleframe/Realtime | OK — 4 tests, 23 assertions | OK — 4 tests, 23 assertions | none | — | — |
| tests/Store | OK — 584 tests, 2837 assertions, **5 skipped** | OK — 584 tests, 2837 assertions, 5 skipped | none | — | — |
| tests/Message | OK — 55 tests, 127 assertions | OK — 55 tests, 127 assertions | none | — | — |
| tests/Backup | OK — 212 tests, 1180 assertions | OK — 212 tests, 1180 assertions | none | — | — |
| tests/Daemon | OK — 24 tests, 51 assertions | OK — 24 tests, 51 assertions | none | — | — |

**No area was already red.** Every baseline was green before any reordering, so
there is no pre-existing failure to report separately. The two areas with skips
(`tests/Bus` 12, `tests/Store` 5) were skipped identically in *both* orders and
are not order findings: `tests/Bus` skips are live-Redis round-trips (they need
a real Redis) and `tests/Store` skips are live round-trips and throwing-handler
job paths. Both areas are gated on an external service being absent.

### Areas checked and areas skipped

- **Checked: 10** — `tests/Bus`, `tests/Handler`, `tests/Stage`,
  `tests/Identity`, `tests/Realtime`, `tests/Teleframe/Realtime`, `tests/Store`,
  `tests/Message`, `tests/Backup`, `tests/Daemon`. Each ran twice (normal +
  reverse), 1 354 test executions per order — 2 708 in total.
- **Skipped: 3** — `tests/Schema`, `tests/Ingest`, `tests/Core`. Skipped
  because they are owned by other lanes and are the slow ones (`AGENTS.md` names
  them explicitly as not-fast). `tests/Schema` is where the one already-known
  instance of this smell lives
  (`tests/Schema/Mirror/HorizontalEntityRelationsTest` renaming `tf_dialogs.peer_id`
  and never renaming it back), so **this lane's negative result says nothing
  about it** — that area was not re-run.
- Also not in scope and not run: every other `tests/` directory
  (`Laravel`, `Console`, `App`, `Vault`, `Mirror`, `Control`, `Bot`, …).

## The finding, in detail

### Minimal reproduction

Shows the failure — the whole file, reverse order:

```bash
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=reverse
# Tests: 5, Assertions: 9, Failures: 1
# Failed asserting that two arrays are identical at TeleframeFacadeTest.php:95
# -Array &0 [ 0 => 5, ]      (expected)
# +Array &0 []               (actual)
```

Shows the same test passing alone — the Lonely Test half of the pair:

```bash
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php \
  --filter test_on_message_runs_the_real_pipeline_through_run
# OK (1 test, 2 assertions)
```

Whole file, normal order, green — which is why nobody has noticed:

```bash
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php
# OK (5 tests, 10 assertions)
```

### The two methods that leak, isolated one at a time

The victim is not poisoned by the run as a whole; each leaker was confirmed on
its own by forcing it to run *first* (`--order-by=reverse` on a two-method filter
puts the later-declared method first):

```bash
# Leaker 1 — verified
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=reverse \
  --filter '/(test_send_writes_the_registry_the_echo_eliminator_consumes|test_on_message_runs_the_real_pipeline_through_run)/'
# FAILURES! Tests: 2, Assertions: 2, Failures: 1

# Leaker 2 — verified
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=reverse \
  --filter '/(test_constructor_routing_and_priority_via_facade|test_on_message_runs_the_real_pipeline_through_run)/'
# FAILURES! Tests: 2, Assertions: 2, Failures: 1

# NOT a leaker — registers nothing, passes when run first
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=reverse \
  --filter '/(test_one_hop_call_forwards_to_the_owning_module|test_on_message_runs_the_real_pipeline_through_run)/'
# OK (2 tests, 4 assertions)
```

**A measurement caveat worth recording, because I got it wrong first.** PHPUnit's
`--testdox` output is printed **sorted, not in execution order**, so it showed the
same order for both runs and appeared to say the reverse run had no effect. The
authoritative execution order came from JUnit `time` attributes — and it is
reassuring for the diagnosis: the first test in a pair absorbs ~7.0 s of
migration cost while the second takes ~0.01 s, so `time` makes the order
unambiguous:

```
D default : t=7.235861  test_on_message_runs_the_real_pipeline_through_run  -> passed
            t=0.009593  test_constructor_routing_and_priority_via_facade   -> passed
F reverse : t=7.062908  test_constructor_routing_and_priority_via_facade   -> passed
            t=0.010573  test_on_message_runs_the_real_pipeline_through_run -> FAILED
```

## What state leaked

Not the database, and not fixture data. The database is fine — `IngestTestCase`
truncates via `parent::setUp()` before every method
(`tests/Ingest/IngestTestCase.php:38-48`). What survives is the **handler registry**, and it survives because it is a
**process-wide static**, not a container instance:

| what | where | why it survives a test method |
| --- | --- | --- |
| `HandlerRegistry::$instance` is `private static ?self` | `src/Teleframe/Handler/HandlerRegistry.php:24,37` | one instance **per PHP process**; testbench rebuilds the app, not statics |
| the container binds that static | `src/Laravel/Providers/TeleframeServiceProvider.php:126` — `$this->app->singleton(HandlerRegistry::class, static fn (): HandlerRegistry => HandlerRegistry::instance());` | every `$app->make(HandlerRegistry::class)` hands back the same process-static object |
| matching is **first-match-wins** | `src/Teleframe/Handler/HandlerMatcher.php:23-26` — `foreach … return new HandlerMatch(…)` on the first hit | only ONE handler is dispatched per update; the rest never run |
| `all()` sorts priority **descending** | `src/Teleframe/Handler/HandlerRegistry.php:93` — `usort(… $b->priority <=> $a->priority)` | an earlier test's higher-priority handler outranks the victim's own |
| **a reset seam already exists and this test never calls it** | `src/Teleframe/Handler/HandlerRegistry.php:41` — `/** Test seam: drop the shared instance … */ public static function reset(): void` | the fix for this is already in the codebase |

The chain, concretely. `TeleframeFacadeTest::setUp()` resolves the facade off the
container (`tests/Handler/TeleframeFacadeTest.php:50`), so the test registers into
the process-static table. In reverse order:

- **Leaker 1** — `test_send_writes_the_registry_the_echo_eliminator_consumes:120`
  calls `onMessage(fn)` and leaves a **catch-all** in the table.
- **Leaker 2** — `test_constructor_routing_and_priority_via_facade:103-108`
  calls `on('updateNewMessage', fn, 5)` and `onMessage(fn, 1)`, leaving an
  **exact-match `updateNewMessage` handler at priority 5** plus a catch-all.
- **Victim** — `test_on_message_runs_the_real_pipeline_through_run:91-95` registers
  its own `onMessage` catch-all and dispatches
  `['_ ' => 'updateNewMessage', 'message' => 'hi']`. The leaked handlers are
  earlier in the table and outrank it, first-match-wins dispatches to one of
  **them**, and the victim's closure never runs — so `$seen` is `[]` instead of
  `[5]`.

The assertion at `:96` (`assertCount(1, $results)`) is never reached, so whether
the result count is also wrong is **untested and unknown** — flagged, not claimed.

### Why only this one test, out of a directory that clearly has the pattern

19 in-scope test files touch `HandlerRegistry` / `HandlerMatcher` /
`UpdateDispatcher` / `onMessage` without calling `reset()` — so "no reset" alone
does not explain being the single victim. The differentiator is *how the registry
is obtained*:

```bash
$ for f in <the 19>; do grep -c "new HandlerRegistry" "$f"; done
tests/Handler/DispatcherTest.php            new_ctor=1
tests/Handler/HandlerMatcherTest.php        new_ctor=4
tests/Handler/EchoEliminatorTest.php        new_ctor=1
tests/Handler/SubscriptionsTest.php         new_ctor=1
tests/Stage/PrecedenceTest.php              new_ctor=2
tests/Handler/ValidatedUpdateTest.php       new_ctor=1
tests/Bus/BusEntryIdentityIsDistinctTest.php new_ctor=1
tests/Handler/TeleframeFacadeTest.php       new_ctor=0   ← the only one via the container
```

Every other one builds its **own** registry, so it neither leaks nor can be
poisoned. `tests/Handler/TeleframeFacadeTest.php` is the only in-scope test that
reaches the process-static instance, and the only one that goes through the
container without calling the `reset()` seam. That is a complete, mechanism-level
explanation of the single finding rather than a correlation.

## This is not a reverse-order-only artefact

Reverse order found it. **Random order confirms it is order-dependence, not an
artefact of how "reverse" happens to work.** Five seeds, same file:

```
seed=1  OK (5 tests, 10 assertions)
seed=2  OK (5 tests, 10 assertions)
seed=3  FAILURES! Tests: 5, Assertions: 9, Failures: 1
seed=4  FAILURES! Tests: 5, Assertions: 9, Failures: 1
seed=5  FAILURES! Tests: 5, Assertions: 9, Failures: 1
```

**3 of 5 seeds red**, and unseeded random reproduced it twice in three runs
(`FAIL`, `FAIL`, `OK`). The green baseline is not a property of the test; it is a
property of the declaration order PHPUnit happens to use by default. The test
passes today by luck. The corpus's standing point is that depending on execution
order is never correct *however convenient it looks* — most xUnit frameworks make
no ordering guarantee at all.

**One claim I had to retract.** This file first asserted that
`--order-by=defects` "would reorder it too". Measured:

```bash
timeout -k 5 300 vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=defects
# OK (5 tests, 10 assertions)
```

Green. With no recorded defects the defects ordering falls back to default order,
so on a clean cache it is indistinguishable from the baseline. Recorded rather
than quietly deleted, because it is the same lesson as the `--testdox` ordering
mistake above: a plausible claim about a flag is worth less than the 7 seconds it
takes to run the flag.

## Classification — stated as a hypothesis, per the corpus's own caveat

The corpus rates this four-way heuristic at roughly nine times in ten and labels
it Caveat Emptor, so this is a hypothesis, not a verdict. Applying its order:

1. **Fails to compile after a SUT change → Interface Sensitivity.** No. The test
   compiles and runs; the assertion at `:95` executes and fails on a value.
   Ruled out.
2. **Backing out the latest change makes it green → Behavior Sensitivity.** No.
   Nothing was changed to make it pass, and it *is* green — by declaration order.
   Its greenness is a function of what ran before it, not of any recent change.
   Ruled out.
3. **It is fixture data → Data Sensitivity.** No. The leaked state is not data
   from a CSV, a DB row, or an Object Mother; the database is truncated before
   every method, so fixture data demonstrably does not survive. Ruled out — and
   ruled out by measurement, not by assumption, which is the part worth having.
4. **Otherwise → Context Sensitivity.** **This is the hypothesis.** The test's
   outcome is decided by ambient process context — what other test methods put in
   a process-wide static — rather than by anything the test itself sets up.

The corpus independently names this exact shape elsewhere in the same step:
"anything that outlives the test — static variables, singletons, registries — is
the shared-fixture smell in disguise." A `static` + `first-match-wins` table is
that, and the corpus's own ladder for it is Fresh Fixture → Immutable Shared
Fixture → Lazy Setup, with the repository's `HandlerRegistry::reset()` sitting
unused on the shelf as the concrete fresh-fixture seam.

**Where this classification is weaker than it looks.** The corpus's four buckets
were written for *Erratic* tests — ones that fail for no reproducible reason.
This one is deterministic given an order, so it sits awkwardly in a taxonomy
built for flakiness. "Context Sensitivity" is the residual bucket here, reached
by elimination rather than by positive fit, and a reviewer could defensibly call
the whole thing an Interacting Test / Shared Fixture finding with no Sensitivity
label at all. The mechanism above does not depend on which label is chosen.

## Honest limits of this lane

- **Three areas were not checked** (`tests/Schema`, `tests/Ingest`,
  `tests/Core`), and `tests/Schema` is where the known instance of this smell
  lives. So this lane has produced **one** finding, not "one finding in the
  areas that matter" — the areas that matter most were skipped.
- **Per-area, not per-suite.** Each area was run as its own process. A leak that
  crosses area boundaries (`tests/Bus` polluting `tests/Handler`) would not show
  up here, and one is plausible: `HandlerRegistry` is process-static, and
  `tests/Bus/BusEntryIdentityIsDistinctTest.php` does use it. A single-process
  run of several areas together would be the check this design cannot do.
- **Green in both orders is not a clean bill of health.** It means these ten areas
  have no order dependence *of the kind reverse order exposes at method
  granularity within one area*. A leak that is masked because a victim's own
  handler happens to sort first would survive both runs — as
  `test_on_message_…` itself demonstrates, in the direction that stays green.
- **No gate was broken on purpose.** The corpus says a gate never observed
  failing is not a gate; that applies here too, so the flip is shown in both
  directions — red under `--order-by=reverse`, green alone, green in default
  order, red on 3 of 5 random seeds — rather than asserted from reading code.
- **Nothing was fixed.** No `tests/` file and no `src/` file was modified. The
  three-line candidate fix (call the existing `HandlerRegistry::reset()` in this
  class's `setUp`/`tearDown`) is deliberately *not* applied; that is the next
  lane's decision, not this one's.