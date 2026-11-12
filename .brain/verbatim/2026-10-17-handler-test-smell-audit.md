AUDIT — READ ONLY, produce ONE report file, change NO source and NO tests. Repo: /home/codeh/Documents/projects/teleframe

CONTEXT: Measured assertion density is 1.7–3.5 assertions per test method across areas. `tests/Handler` is the WEAKEST at 1.7 assertions/test. The industry rule (researched this session, stored in `docs/standards/testing-method.md` §9) is that a test must be a sentence-named, one-behaviour test whose assertion CARRIES THE DIAGNOSIS — it must localize a defect, not merely detect it.

YOUR SCOPE: audit `tests/Handler/` only.

READ FIRST:
- `docs/standards/testing-method.md` §§8, 9, 10.2 (the smell vocabulary, the test craft rules, the density argument)

THEN audit every test file in `tests/Handler/` against these named criteria:
1. `Assertion Roulette` — many independent assertions in one test, so a failure names only the first.
2. `Obscure Test` — the name does not say what behaviour is under test.
3. `Change-Detector Test` — asserts output equals input unchanged, proving nothing.
4. `Neverfail Test` — an assertion that cannot fail (e.g. comparing a value to itself, or to something the test just computed with the same code path).
5. `Conditional Test Logic` — assertion inside a branch/loop whose outcome depends on data.
6. `Eager Test` — one test asserting several distinct behaviours.

The single most valuable thing you can find: a **Neverfail Test** — an assertion that uses the SAME production primitive on both sides, so it cannot detect a bug in that primitive. That is precisely how the UTF-16 rtrim defect stayed green. Look hard for that class.

OUTPUT — write `.brain/evidence/2026-10-17-audit-handler-tests.md`:
- A table: file | test method | smell (from the six above) | why | severity.
- The measured assertion density for `tests/Handler`, stated as a fraction.
- A ranked list of the 10 worst tests, with the specific smell and a one-line suggested fix for each.
- An explicit statement of how many Neverfail-Tests you found, with file:line for each.

DO NOT modify any file except that one report. DO NOT COMMIT.

REPORT BACK: density fraction, count of Neverfail Tests found, the 3 worst offenders with file:line, and total smells catalogued.

I'll start by reading the standards doc, then audit the test files.

Now reading every test file in `tests/Handler/`.

Now verifying the Neverfail candidates against the production primitives.

Now the measured density — counting assertions and test methods precisely.

Regex bug — `$this->assert*` was skipped. Recounting.

Line numbers must come from the original file, not the comment-stripped copy. Recomputing.

Verifying the two highest-value Neverfail claims empirically before writing.

Report written to `.brain/evidence/2026-10-17-audit-handler-tests.md`. No source or test touched, no commit (the `.brain/agent-registry.md` rows are the parent orchestrator's dispatch gate, not mine — left untouched).

**Measured density: 382 assertions / 185 test methods = 2.07** — *not* the 1.7 recorded at `testing-method.md:315`. That premise does not reproduce, and `tests/Handler` is not the weakest area (`Keyboard/CallbackDataTest.php` is 1.19, `HandlerMatcherTest.php` 1.17). The real defect is the shape, not the number: 2.07 is reached by many narrow assertions (51 methods carry ≥3, worst is 9), which is §9 rule 1 inverted — the failure names only the first.

**Neverfail Tests: 10 assertions across 9 methods** — every one is §10.1's oracle violation (expected value produced by the primitive under test), verified against production source, not inferred.

**3 worst:**
1. `tests/Handler/FakeRunningModeTest.php:117` — asserts `dispatched`, which `FakeDispatcher.php:55` increments *before* `return $next()` at `:56`, i.e. upstream of handler resolution. The arrange step also shadows the real `DiHandler:139` with an anonymous class, so that class is dead code. "DI resolution happens" observes nothing.
2. `tests/Handler/TeleframeFacadeTest.php:137` — `assertSame($registry->count(), $teleframe->count())`; both sides are `HandlerRegistry::count()` on a fresh empty singleton, so it evaluates `0 === 0`.
3. `tests/Handler/UpdateValueObjectsTest.php:49` — `assertSame($a->updateId(), $b->updateId())`; both call `Update::updateId()`. An `updateId()` ignoring `$ts`/`$accountId` stays green — this is the exact primitive the shipped UTF-16 rtrim defect travelled through.

**Total smells catalogued: 55** (+40 repetitive family) — Neverfail 10, Assertion Roulette 11, Eager 9, Conditional Test Logic 9, Obscure 8, Change-Detector 8; 4 critical, 19 high.

Two files are already the counter-model and should not be touched: `UpdateDispatcherEventIdentityTest.php` and `EchoEliminatorEventPathTest.php` (both-directions + literal oracles), and `DispatcherTest.php:323-332` names its own tautological predecessor.
