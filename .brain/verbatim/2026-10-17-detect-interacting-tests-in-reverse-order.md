STEP 1 of brain-test-smells: detect Interacting Tests by running the suite in REVERSE ORDER. Repo: /home/codeh/Documents/projects/teleframe

WHY THIS EXISTS: the corpus names reverse-order execution as ITS OWN detection for Interacting Tests, and says doing it regularly PREVENTS them. We already have one confirmed instance: tests/Schema/Mirror/HorizontalEntityRelationsTest renamed tf_dialogs.peer_id as a control and never renamed it back, so every later test in that class died with "no column named peer_id" — it passed under --filter and failed in any directory run. That is the exact smell. There are almost certainly more.

YOUR SCOPE — run these areas in reverse order and find order-dependent tests:
  tests/Bus  tests/Handler  tests/Stage  tests/Identity  tests/Realtime  tests/Teleframe/Realtime  tests/Store  tests/Message  tests/Backup  tests/Daemon
(SKIP tests/Schema, tests/Ingest, tests/Core — owned by other lanes and slow.)

METHOD, in order:
1. Establish the BASELINE: run each area normally, record pass/fail counts. An area that is already red is not an order finding — report it separately.
2. Run each area in REVERSE ORDER and compare. Use `--order-by=reverse` if the installed PHPUnit supports it; CHECK FIRST with `vendor/bin/phpunit --help | grep -i order` and report which flags actually exist rather than assuming. If reverse ordering is unavailable, say so plainly and use `--filter` on the smallest file pair to isolate instead. Do NOT invent a flag.
3. For every test that passes in normal order and fails in reverse, or vice versa: name it with file::method, and identify WHAT state leaked. The corpus's classification, in this order:
   - fails to compile after a SUT change -> Interface Sensitivity
   - backing out the latest change makes it green -> Behavior Sensitivity
   - it is fixture data -> Data Sensitivity
   - otherwise -> Context Sensitivity
   The corpus rates its own heuristic at roughly nine times in ten, so state the classification as a hypothesis, not a verdict.

DELIVERABLE: write `.brain/evidence/2026-10-17-step1-interacting-tests.md`
- table: area | baseline result | reverse result | order-dependent test (file::method) | leaked state | classification (hypothesis)
- an explicit count of areas checked and areas skipped, and why
- for each order-dependent test: the MINIMAL reproduction (the exact phpunit command that shows it alone) and the state that leaked

CRITICAL RULES:
- Do NOT fix anything. This is a detection lane. Report; do not edit tests or src.
- Report honestly if an area is green in both orders — that is a real and useful result, not a failure.
- Never run the full suite; never `composer verify`. Every command gets `timeout -k 5`.
- `--repeat` is NOT a valid PHPUnit option in this repo (verified). Do not use it.

REPORT BACK: areas checked, order-dependent tests found with file::method, which area surprised you, and any area already red before any reordering.

I'll start by checking the environment and PHPUnit's available flags.

Both `--order-by=reverse` and `--reverse-order` exist. Setting the goal and loading the skill stack now.

Now surveying the in-scope areas.

/tmp isn't writable here. Finding a writable scratch dir.

All 10 baselines green. Now the reverse-order runs.

First order-dependent test found in tests/Handler. Continuing with the rest.

All 10 areas run in both orders. Now a per-test diff from the JUnit logs to catch anything the console tail hid.

Exactly one order-dependent test. Now identifying the leaked state.

Isolating the reproduction and tracing the leak.

Case F contradicts case D — I need the real execution order before drawing any conclusion.

TestDox ordering is ambiguous here. Getting authoritative execution order from the JUnit timestamps.

Now definitive: `test_constructor_routing_and_priority_via_facade` runs first and leaks into `test_on_message...`. Reading the mechanism.

Root cause is in the provider. Confirming the static and scoping its blast radius.

Now isolating which specific method leaks, using reverse to force each candidate to run first.

Two independent leakers confirmed. Testing whether this is broader than reverse order.

3 of 5 random seeds fail — the dependence is real, not reverse-specific. Recording skip reasons for honesty.

Classification reasoning is settled. Checking evidence-file conventions before writing.

Now writing the evidence file.

Verifying my citations and one arithmetic claim before finalizing.

Correcting three citation/arithmetic details in the file.

Verifying the one claim I made without testing, then confirming the repo is otherwise untouched.

My `--order-by=defects` claim was wrong — it ran green. Correcting the file.

**Areas checked: 10 of 13.** All ten baselines were green before any reordering, so **no area was already red**. Nine areas were identical in both orders.

**Order-dependent tests found: exactly one.**

`MeRezaRezaei\Teleframe\Tests\Handler\TeleframeFacadeTest::test_on_message_runs_the_real_pipeline_through_run`

- Red: `vendor/bin/phpunit tests/Handler/TeleframeFacadeTest.php --order-by=reverse` — expected `[5]`, got `[]` at line 95
- Green alone: same file `--filter test_on_message_runs_the_real_pipeline_through_run`

**Leaked state:** a `HandlerRegistry` populated by earlier test methods in the same process. It is a process-wide **static** (`HandlerRegistry::$instance`, line 24/37), the container binds that static (provider line 126), matching is **first-match-wins** (`HandlerMatcher.php:23-26`), and the class never calls the `reset()` seam that already exists at `HandlerRegistry.php:41`. Two independent leakers confirmed individually: `test_send_writes_the_registry_the_echo_eliminator_consumes` and `test_constructor_routing_and_priority_via_facade`.

**The part that surprised me — and it is worse than "reverse order breaks it":** 3 of 5 random seeds fail (unseeded: FAIL, FAIL, OK). The green baseline is not a property of the test, it is a property of PHPUnit's default declaration order. The test passes today by luck. It is also the *only* in-scope test of 19 registry-touching files that resolves the registry through the container — every other builds its own `new HandlerRegistry`, which is a mechanism-level explanation of why there is exactly one finding rather than a correlation.

**Two things I got wrong and corrected in the file, both recorded rather than deleted:** `--testdox` prints sorted, not execution order, so it briefly made reverse look like a no-op (JUnit `time` attributes settled it); and my claim that `--order-by=defects` would also reorder it measured **green** — retracted.

Classification: **Context Sensitivity (hypothesis)**, reached by elimination, with the caveat that the corpus's four buckets are built for *erratic* tests and this one is deterministic given an order, so a reviewer could defensibly call it plain Shared Fixture with no Sensitivity label.

Honest limit worth your attention: **`tests/Schema` was skipped — the area holding the known `HorizontalEntityRelationsTest` instance.** So this lane's one finding is not a claim about the areas that matter most, and each area ran in its own process, so a cross-area leak on that same process-static registry would be invisible to this design.

Evidence at `.brain/evidence/2026-10-17-step1-interacting-tests.md`. Nothing fixed; `git status` shows only that one new file.
