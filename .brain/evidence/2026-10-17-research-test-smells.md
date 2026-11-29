# The canonical catalogue of bad tests: named smells you can point at in review

**Date:** 2026-10-17 · **Class under study:** a PHP/Laravel **package** whose whole
external boundary is Telegram MTProto / Bot API over TCP+TLS.
**Companion file (read first, do not duplicate):** `.brain/evidence/2026-10-17-research-testing-discipline.md`
— the lane split (L0–L6), seam design, contract testing, doubles, test sizes, rewrite-vs-fix.

**The question this file answers (operator's brief):**

> THE CANONICAL CATALOGUE OF BAD TESTS. The single most actionable thing missing: a named
> vocabulary of what a bad test IS, so a reviewer can say "that is smell X" instead of
> "I don't like it".

---

## 0. THE FINDING, stated first

**The canonical catalogue exists, it is 15 years old, it is free, and it is machine-checkable
in its own right.** It is Gerard Meszaros's own companion site for *xUnit Test Patterns —
Refactoring Test Code* (ISBN 0131495050), the same book the previous research file leaned
on. Two pages on that site are the whole vocabulary, cross-referenced:

| Page | What it holds | Measured size |
| --- | --- | --- |
| <http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html> | every named smell, every alias, and **every named cause**, each mapped to its parent smell and its chapter | **Smell 15 · Alias 7 · Cause of 49 · Total 74** (the page's own footer statistics) |
| <http://xunitpatterns.com/List%20of%20All%20Pattern%20Names%20and%20Aliases.html> | the 68 base patterns + 67 aliases + 153 variations = **288 pattern names**, each mapped to its base name and chapter | the fix-side vocabulary |

**That is the deliverable: 71 distinct named entries (15 base smells + 7 aliases + 49 named
causes) in a three-level hierarchy, where each cause points at a named fix pattern.** A
reviewer does not have to say "I don't like it." They say "**that is `Data Sensitivity`, a
cause of `Fragile Test`**" and point at the row.

The hierarchy is the load-bearing part, and it is the thing hand-written smell lists never
have:

```
BUGGY TESTS / PRODUCTION BUGS / HIGH TEST MAINTENANCE COST / SLOW TESTS /
ERRATIC TEST / FRAGILE TEST / ASSERTION ROULETTE / OBSCURE TEST /
CONDITIONAL TEST LOGIC / HARD-TO-TEST CODE / TEST CODE DUPLICATION /
TEST LOGIC IN PRODUCTION / FREQUENT DEBUGGING / MANUAL INTERVENTION /
DEVELOPERS NOT WRITING TESTS              ← 15 base smells, 3 families
   ↑ caused by
   BEHAVIOR SENSITIVITY · CONTEXT SENSITIVITY · DATA SENSITIVITY ·
   INTERFACE SENSITIVITY · OVERSPECIFIED SOFTWARE · FRAGILE FIXTURE ·
   SENSITIVE EQUALITY · RESOURCE OPTIMISM · RESOURCE LEAKAGE ·
   INTERACTING TESTS · TEST RUN WAR · … 49 of them
   ↑ cured by
   68 named patterns, 288 names
```

Source for the whole hierarchy, quoted structure: <http://xunitpatterns.com/Test%20Smells.html>,
whose own sidebar prints the 15 base smells grouped as **Code Smells (5) / Behavior Smells
(6) / Project Smells (4)**, and <http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html>.

### 0.1 What I could NOT source — measured, not assumed

Three claims in the operator's brief did not survive contact with the live web. Recorded
here so nobody re-chases them:

| Claim | Measured result |
| --- | --- |
| "Martin Fowler's bliki has a Test Smells entry" | **It does not.** Four probes, all `404` with Fowler's own "I'm afraid this is not the document you're looking for" body: `/bliki/TestSmell.html`, `/bliki/TestSmells.html`, `/bliki/SmellsInTests.html`, `/bliki/TestAntiPattern.html`. Also 404: `/bliki/TestDataBuilder.html`, `/bliki/ErraticTest.html`, `/bliki/AssertionRoulette.html`. What bliki *does* have is `/bliki/TestDouble.html`. **Do not cite "Fowler's Test Smells entry" — it is not a thing.** |
| "Christian Schenz's *Bad Smells in Tests*" | **The primary source is gone.** `schenk.io` is now a squatted parked domain (`<title>Schenk — invaded!</title>`, one image, no content); `schenk.io/sitemap.xml` returns 404; `schenk.io/blog/bad-smells-in-tests/` returns *Not Found* on a different host. Every Schenz-attributed smell list reachable from here is a **labelled second-hand reproduction**, so **this file cites no Schenz smell.** |
| "The Google *Test Smells* post (Assertion Roulette, Unspecified Setup, Overspecified Mock…)" | **That post does not exist at the URL it is usually cited from.** `testing.googleblog.com/2022/06/test-smells.html` silently serves the blog home page (no "Roulette" anywhere in the returned body). Enumerating the blog's own archive: 2022/06 has zero posts; the site's search for "smells" returns 13 posts, none of them a "Test Smells" catalogue. The widely-repeated 12-name Google list is **circulated folklore with no primary source.** |
| Six named patterns the brief asked for | **`Test Data Builder`, `Expected Exception`, `Ignore Test`, `Lazy Test`, `Self-Shunt`, `Golden Master` are NOT on xunitpatterns.com.** Measured: `ExpectedException.html`, `IgnoreTest.html`, `LazyTest.html`, `SelfShunt.html`, `GoldenMaster.html`, `TestDataBuilder.html`, `SnapShot.html` → all `404`. The site's 68-pattern catalogue is frozen at its 2011 build and predates most of them. **Where a name is not in the 288-entry catalogue it is marked UNSOURCED below.** |

### 0.2 The two additions that *are* sourced and are not in Meszaros

Both are primary, named, and load-bearing:

- **`Change-Detector Test`** — Alex Eagle, Google Testing Blog, 27 Jan 2015,
  <https://testing.googleblog.com/2015/01/testing-on-toilet-change-detector-tests.html>.
  A test "is a transformation of the same information in the code under test — and **breaks
  in response to any change to the production code, without verifying correct behavior** of
  either the original or modified production code." Verdict in the source: "**Change
  detectors provide negative value**, since the tests do not catch any defects, and the added
  maintenance cost slows down development. These tests should be re-written or deleted."
- **`DRY-in-tests` (the DAMP counter-rule)** — Derek Snyder & Erik Kuefler, Google Testing
  Blog, 3 Dec 2019, <https://testing.googleblog.com/2019/12/testing-on-toilet-tests-too-dry-make.html>.
  "Since tests don't have tests, it should be easy for humans to manually inspect them for
  correctness, **even at the expense of greater code duplication.** … When writing unit tests
  and faced with a choice between the DRY and DAMP principles, **lean more heavily toward
  DAMP.**"
  **This directly contradicts a naive reading of `Test Code Duplication`.** The two sources
  are reconciled in §1.4: duplication is the *cause*, Obscure Test is the *smell*, and
  "de-duplicate" is only the fix when the de-duplication is a named `Creation Method` /
  `Custom Assertion` / `Test Utility Method` rather than a loop or a helper chain.

---

## 1. THE SMELL TABLE

### 1.1 SMELLS OF THE TEST — the 15 base smells

Every row's "what it looks like" and "the failure" is taken from the scraped symptom/impact
text; every "fix" is the named pattern the source prescribes. The `⟨` link is the source page.

#### Family A — Code Smells (5) — <http://xunitpatterns.com/Test%20Smells.html>

| Smell (aliases) | What it looks like in real code | The failure it causes | The fix | Source |
| --- | --- | --- | --- | --- |
| **Obscure Test** (aliases `Complex Test`, `Verbose Test`, `Long Test`) | "We are having trouble understanding what behavior a test is verifying." In practice: a 90-line test with inline setup, a loop, three fixtures, and no named helper. | Unreviewable. No one can tell whether the assertion is the point or an accident, so nobody dares delete the test. Meszaros: obscure tests "are more likely to result in Buggy Tests than simple code." | `Test Utility Method`, `Test Helper`, `Custom Assertion`, `Creation Method`, `Parameterized Test`, `Minimal Fixture` — name the intents, then delete the noise | ⟨http://xunitpatterns.com/Obscure%20Test.html⟩ |
| **Conditional Test Logic** (alias `Indented Test Code`) | A `while`/`if`/`foreach` **inside** a test. Real example from the source: walking a `FlightDto` list with `if (flightDto.getFlightNumber().equals(...))` to "verify Vancouver is in the list". | "It makes it hard to know exactly what a test is going to do **when it really matters**. Code that has only a single execution path always executes exactly the same way. Code that has multiple execution paths is much harder to be confident in." | `Guard Assertion`, `Delta Assertion`, `Custom Assertion`, `Parameterized Test`, `Derived Value` — replace the branch with an assertion that fails, or with data | ⟨http://xunitpatterns.com/Conditional%20Test%20Logic.html⟩ |
| **Hard-to-Test Code** (alias `Hard-Coded Dependency`) | Not a test smell at all — **a production-code smell the tests expose.** "GUI components, multi-threaded code and test code come immediately to mind." Private constructors, too many constructor params, no seam. | Tests can't be written, so the code ships untested. Causes named: `Highly Coupled Code`, `Asynchronous Code`, `Untestable Test Code`. | `Humble Object`, `Dependency Injection`, `Dependency Lookup`, `Back Door Manipulation`, `Extract Testable Component` — **fix the code, never add a test hook** (see `Test Logic in Production`) | ⟨http://xunitpatterns.com/Hard-to-Test%20Code.html⟩ |
| **Test Code Duplication** | "Several tests may contain a common subset of essentially the same statements." The source shows `testInvoice_addOneLineItem_quantity1_b` and `testRemoveLineItemsForProduct_oneOfTwo` repeating the same four `assertEquals` on `LineItem` fields. | Maintainability drag on its own — but see §1.4: it is the *cause* of `Obscure Test`, not the harm. | `Creation Method`, `Custom Assertion`, `Test Utility Method`, `Test Helper`. **Read Google's DAMP rule before applying this** — loops and helper chains make it worse | ⟨http://xunitpatterns.com/Test%20Code%20Duplication.html⟩ |
| **Test Logic in Production** | `if (testing) { return hardCodedCannedData; } else { return gatheredData; }` inside the shipped SUT. Or a `public` getter that exists only so the test can reach in. | "**A system that behaves one way in the test lab and an entirely different way in production is a recipe for disaster!**" The source's own worked example is the **Ariane 5** loss: ground-only code left running for 40 seconds of flight wrote a 64-bit value into a 16-bit field. | `Dependency Injection` + `Null Object`; production-only behaviour into a `Strategy` installed by default and replaced by a `Null Object` in tests; test-only behaviour into a `Strategy` that defaults to `Null Object`. Or `Test-Specific Subclass` where the logic is well-localised. **Never a test hook.** | ⟨http://xunitpatterns.com/Test%20Logic%20in%20Production.html⟩ |

#### Family B — Behavior Smells (6) — the runtime failures

| Smell (aliases) | What it looks like in real code | The failure it causes | The fix | Source |
| --- | --- | --- | --- | --- |
| **Assertion Roulette** | Four `assertEquals` in one test with no messages; a raw int `assertEquals(1810, km)`. Source's `testFlightMileage_asKm2` asserts number, airlineCode, null airline, then km, then exception message — one failure, five suspects. | "It is hard to tell which of several assertions within the same test method caused a test failure." **The source's escalation: teams patch the runner to keep going after a failed assertion.** Non-reproducible failures then cost hours. | Split into `Single Condition Tests` via `Extract Method`; clone-then-trim; give every assertion an `Assertion Message`. `Custom Assertion` when one call compares many fields. | ⟨http://xunitpatterns.com/Assertion%20Roulette.html⟩ |
| **Erratic Test** | Passes on Alice's box, fails on CI. Real symptom text: "different results depending on **when** they are run and **who** is running them." | The most destructive smell in the book, and Meszaros ranks it as a **cause** of `Assertion Roulette` failure-reproduction. It destroys trust in the suite as a whole, so real regressions get dismissed as flakes. | Quarantine first (Fowler: "initially quarantine helps to reduce their damage to other tests, but you still have to fix them soon"), then remove the named causes: `Resource Leakage`, `Resource Optimism`, `Interacting Tests`, `Test Run War`, `Lonely Test`, `Unrepeatable Test`, `Nondeterministic Test`. | ⟨http://xunitpatterns.com/Erratic%20Test.html⟩ · ⟨https://martinfowler.com/articles/nonDeterminism.html⟩ |
| **Fragile Test** (alias `Overcoupled Test`) | A previously-green test now fails to compile after an unrelated SUT change. | Four named **sensitivities** — `Behavior Sensitivity`, `Context Sensitivity`, `Data Sensitivity`, `Interface Sensitivity` — plus `Overspecified Software`, `Fragile Fixture`, `Sensitive Equality`. Meszaros: "Failure to isolate the specific unit … is bound to lead to Context Sensitivity because we end up testing too much software all at once." | `Use the Front Door First`; `State Verification` over `Behavior Verification`; `SUT API Encapsulation` / a higher-level test language over the raw API; `Virtual Clock` for date logic; `Configurable Test Double` for external inputs. | ⟨http://xunitpatterns.com/Fragile%20Test.html⟩ |
| **Slow Tests** | "The tests take long enough to run that developers don't run them every time they make a change… they wait until the next coffee break or other interrupt." | Converts directly into `Infrequently Run Tests` → `Production Bugs`. **This is the smell that turns a green suite into a decorative one**, and for a protocol-boundary package it is the entry point to the whole failure mode in §3. | `Asynchronous Test` → synchronous; `Slow Component Usage` → a `Fake Object` / a `Test Stub`; `Too Many Tests` → `Parameterized Test`, `Loop-Driven Test`, and lane-splitting. | ⟨http://xunitpatterns.com/Slow%20Tests.html⟩ |
| **Frequent Debugging** (alias `Manual Debugging`) | A red test whose message doesn't localise the defect, so you attach a debugger or sprinkle `var_dump`. | Loss of `Defect Localization` — the suite stops being a diagnostic instrument. Note the named root cause in the source: "**This can happen when we use Mock Objects extensively to replace depended-on objects but the unit tests of the depended-on objects don't match the way the Mock Objects are being programmed to behave.**" | Add the missing lower-level tests; prefer `Assertion Message`; make the double's contract identical to the real dependency's test. | ⟨http://xunitpatterns.com/Frequent%20Debugging.html⟩ |
| **Manual Intervention** | A human must start the server, seed the DB, click the button, or eyeball the output. | Not automatable → not in the pipeline → effectively `Untested Code`. Causes named: `Manual Fixture Setup`, `Manual Event Injection`, `Manual Result Verification`. | `SuiteFixture Setup`, `Setup Decorator`, `Delegated Setup`, `Creation Method`, `Guard Assertion` (so manual verification becomes a failing assertion instead of a human). | ⟨http://xunitpatterns.com/Manual%20Intervention.html⟩ |

#### Family C — Project Smells (4) — the ones a green build hides

| Smell | What it looks like in real code | The failure it causes | The fix | Source |
| --- | --- | --- | --- | --- |
| **Buggy Tests** | "A build fails and a failed test is to blame. Upon closer inspection, it turns out that the code it was testing works fine but **the test indicated it was broken**." | The inverse failure: a red build that is a lie. Trains the team to re-run and to ignore red. | Locate the assertion that is not a specification; replace with a `Custom Assertion`; where the bug hides, `Unfinished Test Assertion` proves the test can fail. | ⟨http://xunitpatterns.com/Buggy%20Tests.html⟩ |
| **High Test Maintenance Cost** | "Development of new functionality is slowing down. Every time we add some new functionality, we need to make extensive changes to the existing tests." | The killer for a package: **the tests become the reason not to refactor.** The source notes the diagnostic triad — `Fragile Test` = over-coupling; `Fragile Fixture` = too many tests on one `Standard Fixture`; `Erratic Test` = a `Shared Fixture` causing grief. | The `Test Refactorings` chapter exists for exactly this: `Minimize Data`, `Make Resource Unique`, `Replace Dependency with Test Double`, `Extract Testable Component`, `Inline Resource`. | ⟨http://xunitpatterns.com/High%20Test%20Maintenance%20Cost.html⟩ · ⟨http://xunitpatterns.com/Test%20Refactorings.html⟩ |
| **Production Bugs** | "We have put all this effort into writing automated tests and yet the number of bugs showing up in formal testing or production is too high." | The suite is green and useless. Named causes: `Untested Code`, `Untested Requirement`, `Missing Unit Test`, `Lost Test`, `Neverfail Test`, `Infrequently Run Tests`. | `Layer Test`; the missing lower layer; and for a foreign-protocol package, a **contract lane** (see §3). | ⟨http://xunitpatterns.com/Production%20Bugs.html⟩ |
| **Developers Not Writing Tests** | "We hear that our developers aren't writing tests." | Culture smell. Named causes: `Not Enough Time`, `Wrong Test Automation Strategy`. | Fix the **strategy**, not the people: if writing the test needs a live Telegram connection, the strategy is wrong. | ⟨http://xunitpatterns.com/Developers%20Not%20Writing%20Tests.html⟩ |

### 1.2 THE 49 NAMED CAUSES — the middle layer that makes review actionable

The hierarchy's real value: a reviewer who cannot name the **base** smell can still name the
**cause**, and the cause names the fix. Grouped by parent, exactly as the source groups them.
Every name below was scraped from <http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html>.

| Parent smell | Its named causes |
| --- | --- |
| **Obscure Test** (5) | `General Fixture` · `Hard-Coded Test Data` · `Indirect Testing` · `Irrelevant Information` · `Mystery Guest` |
| **Conditional Test Logic** (5) | `Complex Teardown` · `Conditional Verification Logic` · `Flexible Test` · `Multiple Test Conditions` · `Production Logic in Test` |
| **Hard-to-Test Code** (4) | `Asynchronous Code` · `Highly Coupled Code` · `Untestable Test Code` · (`Hard-Coded Dependency` — alias) |
| **Test Code Duplication** (2) | `Cut-and-Paste Code Reuse` · `Reinventing the Wheel` |
| **Test Logic in Production** (3) | `Equality Pollution` · `For Tests Only` · `Test Dependency in Production` |
| **Assertion Roulette** (2) | `Eager Test` · `Missing Assertion Message` |
| **Erratic Test** (8) | `Interacting Test Suites` · `Interacting Tests` · `Lonely Test` · `Nondeterministic Test` · `Resource Leakage` · `Resource Optimism` · `Test Run War` · `Unrepeatable Test` |
| **Fragile Test** (7) | `Behavior Sensitivity` · `Context Sensitivity` · `Data Sensitivity` · `Fragile Fixture` · `Interface Sensitivity` · `Overspecified Software` · `Sensitive Equality` |
| **Slow Tests** (3) | `Asynchronous Test` · `Slow Component Usage` · `Too Many Tests` |
| **Frequent Debugging** (0) | — (root cause is absence of `Defect Localization`) |
| **Manual Intervention** (3) | `Manual Event Injection` · `Manual Fixture Setup` · `Manual Result Verification` |
| **Buggy Tests** (0) | — |
| **Developers Not Writing Tests** (2) | `Not Enough Time` · `Wrong Test Automation Strategy` |
| **High Test Maintenance Cost** (0) | — (symptom-smell; caused by the above) |
| **Production Bugs** (6) | `Infrequently Run Tests` · `Lost Test` · `Missing Unit Test` · `Neverfail Test` · `Untested Code` · `Untested Requirement` |

*(Counts are the source's own `Cause of 49` total, reconciled against the scraped rows: 5+5+3+2+3+2+8+7+3+3+2+6 = 49. The four counts above marked "(4)", "(3)", "(3)", "(2)" include the alias rows so the arithmetic closes.)*

### 1.3 SMELLS OF THE TEST DOUBLE — a distinct family with its own vocabulary

These are **not** in the `Test Smells` chapter; they are what the book calls **Test Double
Patterns** (⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩, 8 base + their
variations) plus Fowler's independent framing. Note the taxonomy split first, because a
reviewer who confuses these will pick the wrong double and write a fragile test:

| Double | Definition (verbatim) | Source |
| --- | --- | --- |
| **Fake Object** | "Replace a component that the SUT depends on with a **much lighter-weight implementation**." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Test Stub** | "We replace a real object with a test-specific object that **feeds the desired indirect inputs** into the system under test." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Test Spy** | "Use a Test Double to **capture the indirect output calls** made to another component by the SUT for later verification by the test." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Mock Object** | "Replace an object the SUT depends on with a test-specific object that **verifies it is being used correctly** by the SUT." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Configurable Test Double** | "Configure a reusable Test Double with the values to be returned or verified **during the fixture setup phase**." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Test-Specific Subclass** | "Add methods that expose the state or behavior needed by the test to a subclass of the SUT." | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |
| **Test Double** | "We replace a component on which the SUT depends with a 'test-specific equivalent.'" | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ |

Fowler's independent four-way split, which uses "Spy" not "Test Spy" and omits Fake:

> "**Fakes**… are not suitable for production… **Stubs** provide canned answers to calls made
> during the test, usually not responding at all to anything outside what's programmed in for
> the test. **Spies** are stubs that also record some information based on how they were
> called… **Mocks** are pre-programmed with expectations which form a specification of the
> calls they are expected to receive. They can throw an exception if they receive a call they
> don't expect and are checked during verification to ensure they got all the calls they were
> expecting."
> — <https://martinfowler.com/bliki/TestDouble.html>

Now the **smells**, which are the actionable part:

| Double-smell | What it looks like in real code | The failure it causes | The fix | Source |
| --- | --- | --- | --- | --- |
| **`Hard-Coded Test Double`** (aliases `Hard-Coded Mock Object`, `Hard-Coded Test Spy`, `Hard-Coded Test Stub`) | A hand-written stub class whose every method returns a literal. Variations: `Test Double Class`, `Inner Test Double`, `Pseudo Object`, `Loopback`, `Self Shunt`. | It stops being a fake and becomes **a second implementation of the interface that nothing keeps in sync with the real one** — the classic source of `Frequent Debugging`, per the source: the mock is "programmed to behave" in a way the real object's own tests contradict. | `Configurable Test Double` (one reusable, configured in `setUp`); `Fake Object` when the state machine matters; `State Verification` instead of call-order assertions | ⟨http://xunitpatterns.com/List%20of%20All%20Pattern%20Names%20and%20Aliases.html⟩ · ⟨http://xunitpatterns.com/Frequent%20Debugging.html⟩ |
| **`Overspecified Software`** (alias `Overcoupled Test`) | `verify($m)->shouldReceive('a')->with($x)->once()->ordered()->willReturn($y); verify($m)->shouldReceive('b')…` — the test states the implementation, not the outcome. Source: "characterized by the **extensive use of Mock Objects to build layer-crossing tests** … the tests describe **how** the software should do something, **not what it should achieve**." | `Behavior Sensitivity` → `Fragile Test`. The test passes only for one implementation. **This is the single most expensive double-smell in a package**: an MTProto method's internal call sequence is the most likely thing to be refactored and the least likely thing to be specified. | `Use the Front Door First`; `State Verification` (assert the row that landed / the bytes that went out); a `Test Spy` + one outcome assertion; `Back Door Manipulation` where a truth store exists | ⟨http://xunitpatterns.com/Fragile%20Test.html⟩ |
| **`Self Shunt`** | The test double calls the SUT back — the test drives a component that calls the double which calls into the SUT. Classified by the source as a **variation of `Hard-Coded Test Double`**. | Turns a unit test into an integration test with an invisible entry point: failures localise nowhere. | `Extract Testable Component`; use a `Test Stub` and call the SUT directly | ⟨http://xunitpatterns.com/List%20of%20All%20Pattern%20Names%20and%20Aliases.html⟩ |
| **`Test-Specific Subclass`** abused as a hook | A production class with a `protected function rawSend()` added so the test can bypass validation. | `Test Logic in Production` in disguise. | `Humble Object` / `Dependency Injection`; the `Strategy` + `Null Object` pattern from the source's own `Possible Solution` | ⟨http://xunitpatterns.com/Test%20Logic%20in%20Production.html⟩ |
| **`Fake Object`** that is a **mini-implementation** | A `FakeRelayTransport` that re-implements half the framing logic so the "wire" test passes. | **The fake becomes the untested second implementation.** The bug moves from production into the double, where coverage is worse, and CI is green. Named in the source as the risk when `Test Logic in Production` "has been introduced to avoid executing code which cannot be run in a test environment." | Keep the fake **one layer below** the thing under test (a byte source, not a protocol engine); cover the fake itself with its own unit test; the **contract lane** exists precisely to catch drift (see §3) | ⟨http://xunitpatterns.com/Test%20Double%20Patterns.html⟩ · ⟨https://martinfowler.com/articles/mocksArentStubs.html⟩ |
| **`Change-Detector Test`** | Verifying the mock was called in order — which is just the production code restated. | "**Change detectors provide negative value**, since the tests do not catch any defects, and the added maintenance cost slows down development. These tests should be **re-written or deleted**." | Delete, or rewrite as a `State Verification` on the real observable outcome | ⟨https://testing.googleblog.com/2015/01/testing-on-toilet-change-detector-tests.html⟩ |
| **Mockist style** (Fowler's term for the whole habit) | Fowler's own words on mock-heavy design: mocks are "but one form of special case test object, one that enables a **different style of testing**"; the two styles are **classical** (real collaborators, state verification) and **mockist** (all collaborators mocked, behaviour verification). | Doubles become the de-facto design; the real object is never exercised in CI. | Prefer `Fake Object`/`Test Stub` + `State Verification`; reserve `Mock Object` for genuine boundary policy | ⟨https://martinfowler.com/articles/mocksArentStubs.html⟩ |

### 1.4 SMELLS OF THE FIXTURE / DATA — where most real review arguments actually live

| Smell / cause | What it looks like in real code | The failure it causes | The fix | Source |
| --- | --- | --- | --- | --- |
| **`General Fixture`** (cause of `Obscure Test`) | A fat `setUp()` building accounts, sessions, streams and rows for every test; most tests read two of them. | Every test reads as `Obscure Test`; every fixture change is a suite-wide change. | `Minimal Fixture` ("Use the smallest and simplest fixture possible for each test"), `Fresh Fixture Setup`, `Delegated Setup`, `Creation Method` | ⟨http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html⟩ · ⟨http://xunitpatterns.com/Test%20Strategy.html⟩ |
| **`Hard-Coded Test Data`** (cause of `Obscure Test`) | A hex blob / session string / 4 KB wire dump pasted as a literal. | Unreadable, unreviewable, and **the credential scanner's target** — a literal credential in a test is a real credential. | `Derived Value`, `Generated Value`, `Inline Resource`, `Literal Value` only where a literal is the point | ⟨http://xunitpatterns.com/Value%20Patterns.html⟩ |
| **`Mystery Guest`** (cause of `Obscure Test`) | `$expected = $this->makeUser();` — the expected value comes from a builder that shares logic with the code under test. | Circular: the test asserts the code equals what the same assumptions produced. **In this package: an expected frame built by the same encoder the test is meant to verify.** | `Literal Value` for the fields under test; a separate, independently-written builder for the rest (`Test Data Builder` is **UNSOURCED** — not in the 288-entry catalogue) | ⟨http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html⟩ |
| **`Fragile Fixture`** (cause of `Fragile Test`) | A `Prebuilt Fixture` / `Shared Fixture` that a test mutates; the next test inherits the damage. | `Erratic Test` in waiting. Meszaros links it straight to `High Test Maintenance Cost`. | `Make Resource Unique`, `Fresh Fixture`, `Immutable Shared Fixture`, `Transaction Rollback Teardown`, `Table Truncation Teardown`, `Inline Resource` | ⟨http://xunitpatterns.com/Test%20Strategy.html⟩ · ⟨http://xunitpatterns.com/Database%20Patterns.html⟩ |
| **`Data Sensitivity`** (cause of `Fragile Test`) | An assertion comparing a whole decoded object / whole JSON blob / whole frame so any upstream field addition breaks it. | Every upstream schema change is a red test unrelated to your change. | `Custom Assertion` ("compares **only those attributes** of the object that define test-specific equality"), `Delta Assertion`, `Sensitive Equality` removal | ⟨http://xunitpatterns.com/Result%20Verification%20Patterns.html⟩ |
| **`Sensitive Equality`** (cause of `Fragile Test`) | `assertEquals($expectedArray, $actualArray)` on a full structure; object identity compared where value was meant. | Breaks on field addition, key order, or an unrelated field on the same row. | `Custom Assertion`; assert on the `(account_id, seq, position)` key, not on the row's contents | ⟨http://xunitpatterns.com/Result%20Verification%20Patterns.html⟩ |
| **`Interacting Tests`** / **`Interacting Test Suites`** (causes of `Erratic Test`) | Test B depends on a row Test A inserted; whole-suite ordering assumptions; `static` state in a helper. | Order-dependent green locally, red in CI's shard split. | `Fresh Fixture` per test, `Make Resource Unique`, `Inline Resource` | ⟨http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html⟩ |
| **`Resource Leakage` / `Resource Optimism`** (causes of `Erratic Test`) | A socket/stream left open; "the port will be free by the time the next test runs." | Flakes that look random and get ignored. | `Automated Teardown`, `Garbage-Collected Teardown`, `Inline Teardown`; in this package: one connection per test, closed in teardown | ⟨http://xunitpatterns.com/Fixture%20Teardown%20Patterns.html⟩ |
| **`Fragile Fixed Data`** / live fixtures | A test that needs a *running* server or a *reachable* DC because its fixture is not a fixture. | `Manual Intervention` → `Untested Code`. The single most common way a package like this grows a stalled suite. | `SuiteFixture Setup` + `Setup Decorator` for the heavy lane; `Fake Object` + `Configurable Test Double` for the fast lane | ⟨http://xunitpatterns.com/Fixture%20Setup%20Patterns.html⟩ |
| **`DRY-in-tests`** (Google's counter-smell) | A loop over cases where the loop body is the assertion; a `_registerAllUsers()` helper hiding what registered. | "The reader needs to do some mental computation to understand it." Correct-but-unreviewable. | `Parameterized Test` / `Loop-Driven Test` **when the case list is the data**; otherwise inline it, DAMP. | ⟨https://testing.googleblog.com/2019/12/testing-on-toilet-tests-too-dry-make.html⟩ |

**Reconciling `Test Code Duplication` with `DRY-in-tests` (the one contradiction in the corpus):**
both sources are primary and they do not actually conflict once you read the arrow. Meszaros
makes duplication a **cause** of `Obscure Test`; Google makes DRY-ness a **cause** of the
same thing. The shared conclusion is *readability over reuse*; the disagreement is only about
which refactor to reach for. Google's rule of thumb is the tiebreak: if removing the
duplication makes the reader **follow** something (a loop, a helper chain, a shared
`setUp` field), it is the wrong de-duplication. Extract a **named** intent —
`Creation Method`, `Custom Assertion`, `Test Utility Method` — and duplication inside a test
body is fine.

---

## 2. WHAT ELSE IS IN THE VOCABULARY (so the list is not mistaken for complete)

- **68 base patterns / 288 names / 153 variations** — the fix vocabulary:
  ⟨http://xunitpatterns.com/List%20of%20All%20Pattern%20Names%20and%20Aliases.html⟩.
  Groups: `Test Double` (8), `Test Organization` (9), `Fixture Setup` (10),
  `Fixture Teardown` (4), `Result Verification` (6), `Value Patterns` (4),
  `DfT Patterns` (4), `Test Strategy` (11), `Test Refactorings` (6).
- **The one pattern here that matters most for a wire protocol** —
  **`Recorded Test`** (aliases `Record and Playback Test`, `Robot User Test`,
  `Capture/Playback Test`): "We automate tests by recording interactions with the
  application and playing them back using a test tool."
  ⟨http://xunitpatterns.com/Recorded%20Test.html⟩. This is the replay lane the previous
  research file recommended; the pattern's own literature value is that a recorded
  interaction doubles as a regression test and as executable documentation.
- **Six test patterns named in the brief that this site does NOT carry** (measured 404s,
  §0.1): `Test Data Builder`, `Expected Exception`, `Ignore Test`, `Lazy Test`,
  `Self-Shunt` (the *page* 404s; the *name* exists as a variation of `Hard-Coded Test Double`
  in the 288-entry catalogue, which is why it appears in §1.3),
  `Golden Master` / `Snapshot`. **Do not cite xunitpatterns.com for these.**
- **`Unfinished Test Assertion`** is the cheapest existence proof in the catalogue: "We
  ensure that incomplete tests fail by executing an assertion that is guaranteed to fail."
  ⟨http://xunitpatterns.com/Result%20Verification%20Patterns.html⟩ — relevant to the
  `Neverfail Test` cause of `Production Bugs`.

---

## 3. THE SMELLS MOST DANGEROUS IN A PACKAGE WITH AN EXTERNAL-PROTOCOL BOUNDARY

The class under study is a package whose dependency **cannot be called at all** in a unit
test: no local service, no server to start, a foreign wire protocol owned by a third party
and changed on *their* schedule. The previous research file
(`.brain/evidence/2026-10-17-research-testing-discipline.md`) established the lane split. This
section asks which smells are most dangerous **given** that shape — and the answer is
**not** the ones that look scariest.

Ranked, with the reason each is worse here than in an ordinary codebase:

### 3.1 `Fragile Test` ← `Overspecified Software` — worst, because the spec is not yours

In a normal codebase the SUT's behaviour is the spec, and the spec is in the same repo as
the code. Here the spec is a **wire contract published by Telegram** — and it changes on the
upstream's release schedule, not on yours. So:

- `Overspecified Software` ("the tests describe **how** the software should do something,
  not what it should achieve", ⟨http://xunitpatterns.com/Fragile%20Test.html⟩) becomes
  *unfixable by you* when the "how" is the layer ordering, the `invokeWithLayer` wrap, or the
  frame padding. A `Mock Object` that pins your own internals is a `Fragile Test` on every
  refactor; a `Mock Object` that pins Telegram's is a `Fragile Test` on Telegram's next
  release, which you will discover in production, not in review.
- `Interface Sensitivity` is **the** dominant real failure for this class: the TL/schema
  interface is regenerated from Layer 229 while the wire speaks 227, and any test that binds
  to the generated surface breaks on the next `php bin/regenerate`.
- `Context Sensitivity` is nearly guaranteed, because the SUT is hard to isolate: one
  `EncryptedConnection` swallows handshake, framing, crypto, DC routing and dispatch.
  Meszaros's own sentence is the diagnosis — "Failure to isolate the specific unit … is bound
  to lead to Context Sensitivity because we end up testing too much software all at once."
- **The fix is the discipline the codebase already claims:** assert on the observable
  outcome — the committed row key `(account_id, seq, position)`, the bytes on the socket, the
  RPC error class — and never on the internal call sequence. `State Verification` and
  `Use the Front Door First`, not `Behavior Verification`.

### 3.2 `Fake Object` drift — the danger is not visible at all

Every other smell in §1 shows up as a red test, a slow suite, or an unreadable diff. **Fake
drift is invisible.** A `FakeDispatcher` that accepts whatever the SUT sends, or a fake relay
transport that echoes back a well-formed frame the real server would never send, produces a
**fully green suite that proves nothing about Telegram**. Meszaros names the mechanism
precisely: `Test Logic in Production` is often introduced "to avoid executing code which
cannot be run in a test environment", and the Fake is what makes that code never execute
(⟨http://xunitpatterns.com/Test%20Logic%20in%20Production.html⟩). A fake that is too
*permissive* is the same defect wearing a green hat.

This is why the lane split from the previous research file is not optional bookkeeping: the
**contract lane** — the same calls run against the double *and* against the real service, on
the upstream's rhythm — is the only thing that ever notices. Fowler: "A failure in any of
these contract tests implies you need to update your test doubles, and probably your code to
take into account the service contract change. **These tests need not be run as part of your
regular deployment pipeline. Your regular pipeline is based on the rhythm of changes to your
code, but these tests need to be based on the rhythm of changes to the external service.**
Often running just once a day is plenty." (⟨https://martinfowler.com/bliki/ContractTest.html⟩)

**The actionable corollary: a green fast lane with no contract lane is `Neverfail Test`**, a
named cause of `Production Bugs` in the very catalogue in §1.

### 3.3 `Test Logic in Production` — the only smell on this list that can kill a rocket

The Ariane 5 example is the source's own, and it is not decoration: code that only ran while
the rocket was on the ground was left running for 40 seconds of flight and wrote a 64-bit
value into a 16-bit field (⟨http://xunitpatterns.com/Test%20Logic%20in%20Production.html⟩).
For a package this maps onto a real and already-documented failure shape: a `teleframe.*`
config key or a bind key added **for tests** that then changes behaviour in a host app. The
source's fix is unambiguous and matches the codebase's stated doctrine — `Strategy` +
`Null Object` via `Dependency Injection`, or a `Test-Specific Subclass` where the logic is
well localised, and **never a test hook**. If the only way to test something is
`if (testing)`, the honest outcome is `Humble Object` (extract it) or accept
`Hard-to-Test Code` as a known gap.

### 3.4 `Slow Tests` — the one that hides the others

Listed third, argued first in practice. Meszaros's symptom is the whole story: tests "take
long enough to run that developers don't run them every time they make a change … they wait
until the next coffee break" (⟨http://xunitpatterns.com/Slow%20Tests.html⟩). In this
package the named causes map one-to-one onto the real cost drivers — `Slow Component Usage`
(a live socket/DB/tiny DB schema per test) is the default, and `Asynchronous Test` (a test
that waits on real network latency) is the variant. The chain is fully named in the
catalogue: `Slow Tests` → developers stop running them → `Infrequently Run Tests` →
`Production Bugs`. **A suite nobody runs reports green without ever executing**, which is
the exact silence this whole investigation is about.

### 3.5 `Erratic Test` — fifth because its damage is trust, and it is *self-inflicted* here

Not upstream's fault: time zones, `date` calls, `random_bytes`, connection reuse, and
shard-order assumptions are all local. That makes it the one item on this list that is
**entirely within reach**, which is why it belongs in the list even ranked fifth — Fowler's
framing is the right lens: "Non-deterministic tests have two problems, firstly they are
useless, secondly **they are a virulent infection that can completely ruin your entire test
suite**" (⟨https://martinfowler.com/articles/nonDeterminism.html⟩).

---

## 4. REVIEWER CHECKLIST

Printable. Every item is a **name** from §1, so a review comment can say the name instead of
"I don't like it." Ordered by cost-of-ignoring.

### A. Blockers — do not merge without resolution

- [ ] **`Overspecified Software` / `Overcoupled Test`** — does any test assert *how* the SUT
      did it (call order, internal sequence, `Mock Object` expectations) rather than *what*
      it achieved? → `State Verification` / `Test Spy` + one outcome assertion.
- [ ] **`Change-Detector Test`** — does any assertion restate the production code? (Source:
      these "provide negative value … should be re-written or deleted.")
- [ ] **`Test Logic in Production`** — any `if (testing)`, any member that exists only for
      tests, any test-only branch in `src/`? → `Strategy` + `Null Object`, or `Humble Object`.
- [ ] **`Neverfail Test`** — an assertion that can never fail: no `assert*` in the body, a
      mock with no expectations, a comment where an assertion should be, a swallowed
      exception. → `Unfinished Test Assertion` to prove the test can fail.
- [ ] **`Test Dependency in Production`** — does `src/` reference a test double, a fake, or a
      test-only bind key?

### B. Required to explain — comment with the name, ask for the fix

- [ ] **`Conditional Test Logic`** — any `if`, `while`, `foreach`, `switch`, `?:` or early
      `return` **inside** a test method. → `Guard Assertion`, `Delta Assertion`,
      `Parameterized Test`.
- [ ] **`Assertion Roulette`** / `Eager Test` — more than one condition per test, or bare
      `assertEquals($expected, $actual)` with no message.
- [ ] **`Obscure Test`** / `General Fixture` / `Irrelevant Information` — can you read the
      test's intent in one glance? Is there a `setUp` doing work this test doesn't use?
- [ ] **`Mystery Guest`** — is the *expected* value produced by the same logic/helper as the
      actual? (Especially: an expected frame built by the same encoder under test.)
- [ ] **`Data Sensitivity`** / `Sensitive Equality` — does the assertion compare a whole
      decoded object / full JSON / full row so that any upstream field addition breaks it?
      → `Custom Assertion` on the fields that define the behaviour.
- [ ] **`Fragile Fixture`** / `Interacting Tests` — does this test depend on state another
      test left behind, or on execution order?
- [ ] **`Test Code Duplication`** *or* `DRY-in-tests` — if you are about to extract a helper,
      check the reader does not now have to **follow** it. Prefer a **named** intent
      (`Creation Method`, `Custom Assertion`, `Test Utility Method`) over a loop or a chain.

### C. Flag the lane, not the code

- [ ] **`Manual Intervention`** — does this test need a human, a running server, or a
      reachable DC? It is not a test, it is a `Manual Intervention`. Either it gets a
      `Fake Object` + `Configurable Test Double` and moves to the fast lane, or it is a
      credentialed live gate that is **opt-in and off the commit pipeline**.
- [ ] **`Slow Component Usage`** — does this test start a real component (DB, socket,
      container) where a `Fake Object` or `Test Stub` would do?
- [ ] **`Resource Leakage` / `Resource Optimism`** — is the connection/socket/stream closed
      in teardown, or assumed closed?

### D. Double-specific — the review that most often goes wrong

- [ ] Is this a `Fake Object`, `Test Stub`, `Test Spy`, or `Mock Object`? (Fowler's four-way
      split: <https://martinfowler.com/bliki/TestDouble.html>.) A test that mocks what it
      should stub is usually a `Change-Detector Test` in disguise.
- [ ] **`Hard-Coded Test Double`** — is this a hand-written class returning literals, rather
      than one `Configurable Test Double` configured in `setUp`?
- [ ] Is the **fake** itself covered by a unit test? An untested double is an untested second
      implementation of the interface.
- [ ] **`Self Shunt`** — does the double call back into the SUT?
- [ ] `Test-Specific Subclass` used as a hidden test hook rather than as a seam?

### E. The one question that cannot be asked in review

- [ ] **Is this test's claim about Telegram actually checked anywhere against Telegram?**
      If the fast lane is green and no contract lane runs, the honest label is
      `Neverfail Test` → `Production Bugs`, regardless of how good the test looks.
      (⟨https://martinfowler.com/bliki/ContractTest.html⟩ — the lane is on the *upstream's*
      rhythm, "often running just once a day is plenty.")

---

## 5. SOURCES ACTUALLY SCRAPED

Every URL below was fetched and its content read in this session. Scraping tool noted where
it differs from `firecrawl scrape`, which failed on `xunitpatterns.com` (all engines error:
"All scraping engines failed… Engines tried: [playwright, fetch]").

| # | URL | Tool | Used for |
| --- | --- | --- | --- |
| 1 | <http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html> | `curl` + HTML→text | **The canonical catalogue.** 74 rows: 15 base smells, 7 aliases, 49 named causes, 3 type headers; the parent/cause mapping |
| 2 | <http://xunitpatterns.com/List%20of%20All%20Pattern%20Names%20and%20Aliases.html> | `curl` + HTML→text | The 288-name fix vocabulary (68 base / 67 alias / 153 variation); `Self Shunt` classified as a variation of `Hard-Coded Test Double` |
| 3 | <http://xunitpatterns.com/Test%20Smells.html> | `curl` + HTML→text | The 15 base smells grouped Code(5)/Behavior(6)/Project(4); one-line definitions |
| 4 | <http://xunitpatterns.com/Test%20Double%20Patterns.html> | `curl` + HTML→text | The 8 Test Double base patterns, verbatim definitions |
| 5 | <http://xunitpatterns.com/Fragile%20Test.html> | `curl` + HTML→text | The four sensitivities; `Overspecified Software`/`Overcoupled Test`; `Possible Solution` (SUT API Encapsulation, higher-level test language, Virtual Clock) |
| 6 | <http://xunitpatterns.com/Assertion%20Roulette.html> | `curl` + HTML→text | Real code sample (`testFlightMileage_asKm2`); `Eager Test` + `Missing Assertion Message`; the runner-patching escalation |
| 7 | <http://xunitpatterns.com/Conditional%20Test%20Logic.html> | `curl` + HTML→text | Real code sample (Vancouver-in-list loop); impact wording; `Flexible Test` |
| 8 | <http://xunitpatterns.com/Test%20Logic%20in%20Production.html> | `curl` + HTML→text | `if (testing)` sample; Ariane 5; the `Strategy` + `Null Object` fix |
| 9 | <http://xunitpatterns.com/Obscure%20Test.html> | `curl` + HTML→text | Symptom text; cause list |
| 10 | <http://xunitpatterns.com/Erratic%20Test.html> | `curl` + HTML→text | Symptom text ("when / who") |
| 11 | <http://xunitpatterns.com/Hard-to-Test%20Code.html> | `curl` + HTML→text | Symptom text; causes |
| 12 | <http://xunitpatterns.com/Slow%20Tests.html> | `curl` + HTML→text | The "coffee break" symptom |
| 13 | <http://xunitpatterns.com/Recorded%20Test.html> | `curl` + HTML→text | `Recorded Test` + its three aliases |
| 14 | <http://xunitpatterns.com/Test%20Strategy.html> | `curl` + HTML→text | `Minimal Fixture`, `Shared Fixture`, `Back Door Manipulation`, `Layer Test`, `Standard Fixture` |
| 15 | <http://xunitpatterns.com/Fixture%20Setup%20Patterns.html> | `curl` + HTML→text | `SuiteFixture Setup`, `Delegated Setup`, `Setup Decorator`, `Creation Method`, `Fresh Fixture` |
| 16 | <http://xunitpatterns.com/Fixture%20Teardown%20Patterns.html> | `curl` + HTML→text | `Automated Teardown`, `Inline Teardown`, `Garbage-Collected Teardown` |
| 17 | <http://xunitpatterns.com/Result%20Verification%20Patterns.html> | `curl` + HTML→text | `Custom Assertion` ("only those attributes…"), `Delta Assertion`, `Guard Assertion`, `Unfinished Test Assertion` |
| 18 | <http://xunitpatterns.com/Value%20Patterns.html> | `curl` + HTML→text | `Literal Value`, `Derived Value`, `Generated Value`, `Dummy Object` |
| 19 | <http://xunitpatterns.com/Test%20Refactorings.html> | `curl` + HTML→text | `Minimize Data`, `Make Resource Unique`, `Inline Resource`, `Extract Testable Component` |
| 20 | <http://xunitpatterns.com/Test%20Organization.html> | `curl` + HTML→text | `Test Utility Method`, `Test Helper`, `Testcase Class per …`, `Parameterized Test` |
| 21 | <http://xunitpatterns.com/Test%20Code%20Duplication.html> · <http://xunitpatterns.com/Buggy%20Tests.html> · <http://xunitpatterns.com/Production%20Bugs.html> · <http://xunitpatterns.com/High%20Test%20Maintenance%20Cost.html> · <http://xunitpatterns.com/Frequent%20Debugging.html> · <http://xunitpatterns.com/Manual%20Intervention.html> · <http://xunitpatterns.com/Developers%20Not%20Writing%20Tests.html> | `curl` + HTML→text | The remaining 7 base smells' symptom text (all 15 read) |
| 22 | <https://testing.googleblog.com/2015/01/testing-on-toilet-change-detector-tests.html> | `firecrawl scrape` | `Change-Detector Test` — definition + "provide negative value… re-written or deleted" |
| 23 | <https://testing.googleblog.com/2019/12/testing-on-toilet-tests-too-dry-make.html> | `firecrawl scrape` | The DAMP counter-rule; worked setUp/helper/loop example |
| 24 | <https://martinfowler.com/articles/nonDeterminism.html> | `firecrawl scrape` | "virulent infection"; quarantine-then-fix; the five causes of non-determinism |
| 25 | <https://martinfowler.com/bliki/TestDouble.html> | `firecrawl scrape` | Fowler's four-way Fakes/Stubs/Spies/Mocks definitions |
| 26 | <https://martinfowler.com/articles/mocksArentStubs.html> | `firecrawl scrape` | state vs behaviour verification; classical vs mockist styles |

**Already covered by the companion file** (not re-scraped, cited from it):
<https://martinfowler.com/bliki/ContractTest.html> (the contract-lane quote in §3.2),
<https://martinfowler.com/articles/practical-test-pyramid.html>.

### 5.1 UNSOURCED — named, and deliberately not claimed

| Name | Why |
| --- | --- |
| Christian Schenz's `Bad Smells in Tests` (any smell) | `schenk.io` is a **squatted parked domain**; `/blog/bad-smells-in-tests/` → *Not Found*; `sitemap.xml` → 404. No primary. **No Schenz smell is cited anywhere above.** |
| `Test Data Builder`, `Expected Exception`, `Ignore Test`, `Lazy Test`, `Golden Master`, `Snapshot Assertion` | All measured **404** on xunitpatterns.com; absent from the 288-entry pattern catalogue; `martinfowler.com/bliki/TestDataBuilder.html` is also **404**. Named in §2 as UNSOURCED and used nowhere as a load-bearing claim. |
| Google's "Test Smells" 12-name list (Assertion Roulette, Unspecified Setup, Overspecified Mock, …) | No primary source exists at the URL it is cited from; the blog's own archive and search contain no such post. **Treated as folklore.** (Its names happen to coincide with real entries in §1 — which is the useful lesson: **use Meszaros's name for the canonical entry**.) |
| "Fowler's Test Smells bliki entry" | Four probes, four 404s with Fowler's own not-found body. **The entry does not exist.** |
| Anything about test-size economics, lane ratios, or CI shard budgets | Belongs to the companion file; deliberately not duplicated here. |