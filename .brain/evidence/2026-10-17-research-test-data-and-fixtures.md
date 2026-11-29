# Test data, fixtures, and the techniques that scale

**Date:** 2026-10-17
**Scope:** the *mechanics* of test data — strategy trade-offs, snapshot/approval testing,
record-replay cassettes, table-driven tests, and fixture scoping. Companion to
`.brain/evidence/2026-10-17-research-testing-discipline.md` (layers L0–L6, seams, contract
testing, test sizes). That document mentions cassettes only in passing; this one goes deep on
the three mechanical techniques.

**Why this repo needs it.** 4,564 test methods across 37 areas. `tests/Ingest` re-runs a
112-file migration dial **per test method** (2,201 s). Twelve hand-written doubles; `ArrayRedis`
is trusted by 35 test files and has never been compared against real Redis. Fixtures are the
reason the suite is slow *and* the reason a critical defect hid.

**Source discipline.** Every claim below carries a URL that was actually scraped with the
Firecrawl CLI during this session. Anything without a URL is marked UNSOURCED. Vendor tool docs
(ApprovalTests, WireMock, PHPUnit, Jest, pytest, Laravel, vcrpy, VCR) are primary. Blog-tier and
conference-tier sources are labelled. Where a page exists but is documentation-navigation-only
through the scraper, that is stated rather than papered over.

---

## 1. TEST DATA STRATEGY TABLE

Coupling = how many tests break when the data changes. Speed = cost to materialise. Isolation =
whether two tests can coexist without ordering dependence.

| Strategy | Coupling | Speed | Isolation | When to use | Source |
|---|---|---|---|---|---|
| **Hand-written literal per test** | none — zero shared surface | fastest (nothing to build) | perfect | One-off leaf assertions; a single scalar; a codec round-trip with fixed input bytes. The correct default for the majority of assertions. | https://laravel.com/docs/11.x/eloquent-factories — factory docs exist precisely because "instead of manually specifying the value of each column" is the thing you stop doing at scale, not at 3 tests |
| **Test-data builder / fluent object mother** (build an object graph in code, mutate named fields, `build()`) | low — each test owns its own instance; no shared registry | fast (pure in-memory) | perfect | Complex graphs with many valid shapes. The builder is *the* per-test isolation mechanism: no fixture is ever mutated because none is ever shared. | https://martinfowler.com/bliki/TestDouble.html — Meszaros taxonomy this pattern belongs to; https://xunitpatterns.com/TestDataBuilder.html **UNAVAILABLE**: `xunitpatterns.com` blocks automated retrieval (Firecrawl: all engines failed). Cited as the canonical pattern name, not as scraped evidence. |
| **Factory (Laravel) / Object Mother (classic)** | medium — a factory `definition()` is global; changing it moves every consumer | fast per call; the cost is paid once in setup | perfect per call, *shared by definition* | Generating valid-but-irrelevant rows (a user, an account) where the test cares about one field. Named **states** let a test opt into a variant without a bespoke builder. | https://laravel.com/docs/11.x/eloquent-factories — `definition()` is a single global default; variants are added with `state(fn (array $attributes) => [...])` (e.g. `unverified()`) |
| **Seeder (Laravel), run in `setUp` / per-process** | **high** — every test sees the same rows, so any test that mutates them poisons every other | paid once per run if scoped to the process; paid per test if called per test | **broken unless read-only** | Immutable reference data (statuses, enums, feature-flag catalogues). Anything a test can write must not come from here. | https://laravel.com/docs/11.x/database-testing — `$this->seed()` runs inside the test, or a `$seed` property on the base test class seeds *before each test that uses the trait*; the parallel hook variant seeds **once per process** via `ParallelTesting::setUpTestDatabase()` |
| **Global mutable fixture / `setUp` rows shared by a class** | **high** — this is the defect class | cheap to write, expensive to debug | **broken** | Effectively never. Every sibling test becomes order-dependent. | https://docs.phpunit.de/en/10.5/annotations.html — the `setup → exercise → verify → teardown` four-phase structure is per-test-method, and the manual treats setup as belonging to *that* test, not to the class |
| **Migrate-from-scratch per test method** | none (fresh every time) | **catastrophic** — the dominant cost when schema is large | perfect | Almost never. If the schema is up to date, migrating is pure waste. | https://laravel.com/docs/11.x/database-testing — `RefreshDatabase` "does not migrate your database if your schema is up to date. Instead, it will only execute the test within a database transaction"; `DatabaseMigrations` / `DatabaseTruncation` are "significantly slower than the `RefreshDatabase` trait" |
| **Higher-scoped fixture (class/module/session)** | medium — shared by all tests in the scope | good — one construction amortised over N tests | **broken if mutable; fine if read-only** | Expensive read-only resources: a connection, a container, a migrated-once schema. | https://docs.pytest.org/en/stable/how-to/fixtures.html — `scope` may be `function`, `class`, `module`, `package` or `session`; `function` is the default |
| **Recorded fixture / cassette (record-replay)** | **zero once recorded** — the file is immutable input to the test | fastest possible after first run | perfect (deterministic, offline) | Third-party behaviour you cannot own or call: a third-party HTTP API, a wire protocol you must interoperate with. | https://vcrpy.readthedocs.io/en/latest/index.html — offline, "completely deterministic tests, increased test execution speed" |
| **Snapshot / approved artifact (golden file)** | **high by design** — the approved file is a hard-coded expectation of the whole output | slow to write, fast to run | perfect | Serialised output, rendered structure, generated schema — where the expected value is too large to write as an assertion and is *not* prose. | https://approvaltests.com/ — "taking a snapshot of the results, and confirming that they have not changed"; https://jestjs.io/docs/snapshot-testing |

**The trade-off in one sentence.** Every step up the "shared" axis buys setup speed and sells
isolation; every step *down* the "recorded" axis buys determinism and sells coverage-of-change.
This repo is currently paying the setup-speed end (shared `ArrayRedis`, per-method migrate)
without getting the isolation that was supposed to pay for it.

**Why shared mutable fixtures are poison — the mechanism, not the slogan.** A test that mutates a
shared fixture makes itself order-dependent, and order-dependent suites fail *non-reproducibly*
and *far from the cause*. The scope ladder makes this worse at higher scopes because pytest
caches exactly one instance per scope: "Pytest only caches one instance of a fixture at a time,
which means that when using a parametrized fixture, pytest may invoke a fixture more than once
in the given scope" (https://docs.pytest.org/en/stable/how-to/fixtures.html). Higher scope buys
you one instance and hands you the responsibility of proving nothing else touched it.

**Shared vs per-test is decided by who owns the data.** If a test writes it, it must build it. The
seeding mechanism is for rows that are *definitionally* read-only inside the test transaction —
Laravel's `$seed` runs after the trait's transaction opens (https://laravel.com/docs/11.x/database-testing),
and the parallel hook seeds the freshly created per-process database once
(https://laravel.com/docs/11.x/testing).

---

## 2. SNAPSHOT / APPROVAL / GOLDEN-MASTER TESTING

### Where it comes from

Approval Tests reframes an assertion: instead of `assert(a == b)` you write `verify(a)` — "a
different way to do assertions in tests" (https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md).
Mechanically: the test produces a **received** file, compares it byte-for-byte to an
**approved** file, and passes only on a perfect match; a mismatch opens a **reporter** that
renders the textual/visual diff and fails the test
(https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md).
The commercial claim is speed of feedback: "it shortens feedback loops, saving developers time by
only highlighting what has been altered rather than requiring them to parse through their entire
output"
(same source). Jest's `toMatchSnapshot()` is the same mechanism with the approved file living in
a `__snapshots__` directory alongside the test
(https://jestjs.io/docs/snapshot-testing). PHP has first-class ports — `Approvals::verify($person)`
in the PHP distribution
(https://github.com/approvals/approvaltests.php), and the ecosystem framing is "Unit testing
asserts can be difficult to use. Approval tests simplify this by taking a snapshot of the
results, and confirming that they have not changed… For example, you can say,
`Approvals.verify(person)`" (https://approvaltests.com/).

### When it earns its place

Snapshot testing is right when the expected value is **large, deterministic, machine-generated, and
reviewable as a diff** — and wrong when it is *prose*, or when a human's eye is the only thing that
can judge the diff.

**Earns its place (sourced):**
- **Serialisation and codecs.** Any wire format whose bytes are the contract. TL codec round-trips,
  protobuf/msgpack encoders, JSON schema emission.
- **Generated code and generated schema.** Jest's own repository snapshots the output of Jest, of
  its assertion library, and of its CLI, and the docs treat "testing the output of Jest itself" as
  the canonical case (https://jestjs.io/docs/snapshot-testing).
- **Rendering structure that is not visual.** Jest is explicit that snapshots "can capture any
  serializable value and should be used anytime the goal is testing whether the output is
  correct" (https://jestjs.io/docs/snapshot-testing), while *separately* noting that snapshot
  testing and visual regression testing "are two distinct ways of testing UIs" — snapshots
  serialise to text and diff with an algorithm, visual-regression tools screenshot and compare
  pixels (https://jestjs.io/docs/snapshot-testing).
- **Anything whose output nobody wants to hand-write an assertion for**, where a human reviewing a
  diff is *better* at spotting the one changed line than reading 400 assertEquals.

**Does not earn its place:** assertions about intent rather than output. A snapshot of behaviour
replaces "did the code call the right thing" with "did the output change at all" — a much weaker
claim. Fowler's distinction is the one to hold onto: state verification ("we determine whether the
exercised method worked correctly by examining the state of the SUT and its collaborators after the
method was exercised") versus behavior verification, where "Mocks use **behavior verification**, where
we instead check to see the order made the correct calls on the warehouse"
(https://martinfowler.com/articles/mocksArentStubs.html). A snapshot is state verification over the
whole observable output; a snapshot cannot tell you *which* collaborator was wrong.

### The famous failure mode: the snapshot gets approved blindly, so it proves nothing

This is not hypothetical — it is the single most-cited objection to the technique, and every major
tool has a counter-measure *because the failure mode is real*.

The mechanics: the approved file is updated by copying the received file over it. Step 3 of the
official how-to: "Once the test results in a favorable outcome, the approved file should be updated
to reflect these changes. This is typically done by copying the received file to the approved
file" (https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md).
A workflow that can approve 40 snapshots in one keystroke will, under time pressure, approve 40
snapshots *including the one that changed because of the bug you just introduced*. A rubber-stamped
snapshot is worse than no test: it produces green and the assertion is "the output equals whatever
it produced last time, possibly including today's bug."

**The counter-measures, each with its source:**

1. **Fix before you regenerate — stated explicitly by the tool.** "If we had any additional failing
   snapshot tests due to an unintentional bug, we would need to fix the bug before re-generating
   snapshots to avoid recording snapshots of the buggy behavior"
   (https://jestjs.io/docs/snapshot-testing). The order is *cause → fix → then re-record*, never
   *re-record → investigate*.
2. **One-at-a-time review, not one-at-a-time keystroke.** Interactive Snapshot Mode "will step you
   through the failed snapshots one test at a time and give you the opportunity to review the failed
   output" (https://jestjs.io/docs/snapshot-testing). ApprovalTests' reporters exist for the same
   reason: on failure "a reporter tool will highlight the mismatch and the test fails. This creates
   a visual, textual representation of what has changed"
   (https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md),
   and the reporter is where Scripting / Rendering / Executing happen —
   `ClipboardReporter` generates a script to approve the failing tests, explicitly for the case
   "when a single change affects numerous tests"
   (https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/benefits_of_different_reporters.md).
   ⚠️ That batching feature is *also* the rubber-stamp gun; a team policy must forbid batching
   approvals without reading each diff.
3. **CI must not be able to create a snapshot.** `--ci`: "When this option is provided, Jest will
   assume it is running in a CI environment. This changes the behavior when a new snapshot is
   encountered. Instead of the regular behavior of storing a new snapshot automatically, it will
   fail the test and require Jest to be run with `--updateSnapshot`"
   (https://jestjs.io/docs/cli). So a snapshot that appears in a commit the first time CI sees it
   is impossible — the file can only exist if a human ran the regeneration locally. And `-u` /
   `--updateSnapshot` is described as "re-record **every** snapshot that fails during this test run"
   (https://jestjs.io/docs/cli), which is why it is a local-only verb.
4. **Serialisers decide what a human is asked to read.** The escape hatch from noise is
   `snapshotSerializer` / "snapshot serializer" (https://jestjs.io/docs/snapshot-testing) — a
   serialiser that emits stable, minimal, human-meaningful text turns a 4,000-line diff into a
   12-line one. A snapshot whose diff nobody can review is a snapshot that *will* be rubber-stamped.
5. **Snapshots must not be the only test.** Jest is explicit that snapshots "should be used anytime
   the goal is testing whether the output is correct"
   (https://jestjs.io/docs/snapshot-testing) — a goal, not a substitute for behavioural assertions.

---

## 3. RECORD/REPLAY FIXTURES (VCR-STYLE)

### The mechanism

VCR.py "simplifies and speeds up tests that make HTTP requests. The first time you run code that is
inside a VCR.py context manager or decorated function, VCR.py records all HTTP interactions that
take place through the libraries it supports and serializes and writes them to a flat file (in yaml
format by default). This flat file is called a cassette. When the relevant piece of the code is
executed again, VCR.py will read the serialized requests and responses from the aforementioned
cassette file, and intercept any HTTP requests that it recognizes from the original test run and
return the responses that corresponded to those requests" (https://vcrpy.readthedocs.io/en/latest/index.html).
Three named benefits: "the ability to work offline", "completely deterministic tests", "increased
test execution speed" (same source). It is a port of Ruby's VCR (https://vcrpy.readthedocs.io/en/latest/index.html).

The recorded file is **not** an opaque blob: "The recorded requests and responses are stored on disk
in a serialization format of your choice … and can easily be inspected and edited" (https://github.com/vcr/vcr).
That property — human-editable, diffable, reviewable in a PR — is what makes a cassette a
*review artefact* rather than a binary fixture.

**Request matching is the correctness seam.** Default identical-request criteria are
`['method', 'scheme', 'host', 'port', 'path', 'query']`, configurable via `match_on`, with
available matchers including `uri`, `raw_body` (the entire request body as-is), and header matchers
(https://vcrpy.readthedocs.io/en/latest/configuration.html). Match on too little and you replay the
wrong response; match on too much (e.g. a nonce-bearing `raw_body`) and nothing ever matches and the
suite starts recording on every run.

**Isolation between tests is by cassette, not by reset.** "The same request can receive different
responses in different tests — just use different cassettes"
(https://github.com/vcr/vcr). That is the record/replay answer to "shared mutable fixture": each test
owns an immutable file, so there is nothing to share and nothing to leak.

### The cassette lifecycle, including EXPIRY

This is the part that decides whether recorded fixtures are honest or merely stale. Six stages:

**Stage 1 — MISS. CI fails; a developer may record.** The record-mode split is the foundation.
Jest's equivalent is the right model: in CI, a new snapshot "will fail the test and require Jest to
be run with `--updateSnapshot`" (https://jestjs.io/docs/cli). VCR's own documented modes follow the
same shape (`once` / `new_episodes` / `none` / `all`) and are the configuration surface where
"record on miss" vs "hard fail on miss" is chosen per environment.

**Stage 2 — RECORD against a live peer.** The recording is only as good as the peer. WireMock's
equivalent surface is the "record spec", which lets you constrain what is captured at record time:
`onlyRequestsMatching`, `onlyRequestIds`, `allowNonProxied`, `captureHeader`, `extractBinaryBodiesOver`,
`extractTextBodiesOver`, `makeStubsPersistent`, `ignoreRepeatRequests`, `transformers`
(https://wiremock.org/docs/record-playback/). Note `persist`: "By default generated stubs will be
set to persistent, meaning that they will be saved to the file system … and will survive calls to
reset mappings to default" — i.e. *a cassette's persistence is a policy decision, not a default you
inherit* (https://wiremock.org/docs/record-playback/).

**Stage 3 — COMMIT as a reviewable diff.** Because the file is inspectable text
(https://github.com/vcr/vcr), a cassette change appears in the diff. The discipline: **a cassette
that changes without an intended behaviour change is a failing review.**

**Stage 4 — EXPIRE on a clock.** The upstream answer is stated twice, in two languages:
- Ruby VCR, as a headline feature: "**Optionally re-records cassettes on a configurable regular
  interval to keep them fresh and current.**" (https://github.com/vcr/vcr)
- vcrpy, as the manual procedure: "If the server you are testing against ever changes its API, all
  you need to do is delete your existing cassette files, and run your tests again. VCR.py will detect
  the absence of a cassette file and once again record all HTTP interactions, which will update them
  to correspond to the new API." (https://vcrpy.readthedocs.io/en/latest/index.html)

  That manual procedure is the *floor*. The automated interval is the *discipline*: expiry is a
  scheduled job with an owner and a maximum age, not something a human remembers during an incident.

**Stage 5 — RE-RECORD and re-review.** Re-recording is Stage 1–3 again. The non-negotiable: the
re-recorded cassette diff is reviewed with the same care as a code diff. A re-record that quietly
changes a status code is the cassette equivalent of a rubber-stamped snapshot.

**Stage 6 — QUARANTINE what must never be recorded.** Ruby's VCR has a hard default worth copying:
"**Disables all HTTP requests that you don't explicitly allow.**" (https://github.com/vcr/vcr) — the
network is closed by default, so an un-allowlisted call fails loudly instead of silently hitting the
live peer and returning data the suite never recorded.

### Redaction of secrets — applied at WRITE time, never after

A cassette is a file that gets committed. So redaction is a write-time transform, not a cleanup pass.

| Mechanism | What it does | Source |
|---|---|---|
| `filter_headers` | filter specified headers out of recorded requests | https://vcrpy.readthedocs.io/en/latest/advanced.html |
| `filter_query_parameters` | filter specified query parameters | https://vcrpy.readthedocs.io/en/latest/advanced.html |
| `before_record_request` | arbitrary callback to manipulate the request before it enters the cassette, **or return `None` to ignore it entirely** — e.g. never record requests to `/login` | https://vcrpy.readthedocs.io/en/latest/advanced.html |
| `before_record_response` | same on the response side: "mutate the response, or return `None` … For example to hide sensitive data from the response body" | https://vcrpy.readthedocs.io/en/latest/advanced.html |
| response-body filtering | VCR (Ruby) lists "Supports filtering sensitive data from the response body" as a feature | https://github.com/vcr/vcr |
| determinism | `ignoreRepeatRequests` and repeat-handling controls keep an unstable field from leaking a value into the recorded file | https://wiremock.org/docs/record-playback/ |

⛔ **The rule that matters:** redaction runs at record time, inside the recorder. If a credential is
ever written to disk un-redacted, "delete the file" is not a remedy — it is in git history, and this
repo's own hard rule is that `php bin/scan-credentials.php` scans **git history from every ref**
(AGENTS.md, Hard rules). A redacted cassette is a *property of the recorder*, never a property of a
reviewer's diligence.

---

## 4. PARAMETERIZED / TABLE-DRIVEN TESTING AT SCALE

The mechanism: one test method, N rows of input, generated as N distinct test cases. PHPUnit wires
it with `@dataProvider` naming "a static method" that supplies the rows
(https://docs.phpunit.de/en/10.5/annotations.html), or the attribute form
`#[DataProvider('additionProvider')]` (https://docs.phpunit.de/en/10.5/attributes.html), or inline
`@testWith` to define the data set without a separate method
(https://docs.phpunit.de/en/10.5/annotations.html). In pytest the analogue is
`@pytest.mark.parametrize`; the scope docs warn that a parametrized fixture interacts badly with
fixture caching (https://docs.pytest.org/en/stable/how-to/fixtures.html).

**The failure-message quality problem.** A data provider makes a test *index*, and index names are
opaque. The failure says "data set #3" or "with data set '4'" and the reader has to go find row 4
in a table to learn what row 4 *is*. At 3 rows that is friction; at 400 rows, across a sharded CI
run, it is the reason nobody debugs the suite. Worse, the reader can no longer tell whether the
failure is a real regression or one row of a malformed table.

**The fix is a name on every row, and the tools support it directly.** PHPUnit's `@testdox`
replaces the generated description with a readable one, and — the key capability — it composes with
data providers: "When using the `@testdox` annotation at method level with a `@dataProvider` you may
use the method parameters as placeholders in your alternative description. **`$_dataName` is
available in addition to use the actual name of the current data.** That would be `data set 1` up to
4 in below example" — e.g. `@testdox Adding $a to $b results in $expected`
(https://docs.phpunit.de/en/10.5/annotations.html). The documentation also flags the one historical
landmine: "Prior to PHPUnit 7.0 (due to a bug in the annotation parsing), using the `@testdox`
annotation also activated the behaviour of the `@test` annotation"
(https://docs.phpunit.de/en/10.5/annotations.html) — a warning about `@testdox` at method level,
not about the placeholder mechanism.

Corollaries for scaling a table suite:

- **Key the rows, don't index them.** Named/associative keys become the case name; the provider's own
  array key is what a human reads. The value is that a failing row's identity survives refactors of
  the surrounding table (UNSOURCED — the placeholder mechanism is sourced above, the keying advice
  is the standard use of it).
- **Assert the table's shape once.** A table with a duplicated or missing case still passes if every
  case that *is* there passes. A cheap separate assertion on `count()` / key uniqueness turns a
  silent coverage hole into a red test (UNSOURCED — standard defensive practice).
- **Never put shared state in a table.** A provider returns data; if a row is mutated by the test,
  the next row (or the next test reading the same provider) sees it. This is the fixture-scope
  problem wearing a data-provider costume (UNSOURCED — application of
  https://docs.pytest.org/en/stable/how-to/fixtures.html scope semantics to provider output).

---

## 5. FIXTURE SCOPE & CLEANUP

### The scope ladder

Each rung is one step further from the test. Speed rises; the blast radius of a leak rises faster.

| Rung | Lifetime | Cost amortised over | Leak blast radius | Source |
|---|---|---|---|---|
| **`function` / per-method** | destroyed at end of the test | 1 test | 1 test | https://docs.pytest.org/en/stable/how-to/fixtures.html — "`function`: the default scope, the fixture is destroyed at the end of the test"; JUnit Jupiter's default `PER_METHOD` is "analogous to all previous versions of JUnit" (https://docs.junit.org/6.1.3/writing-tests/test-instance-lifecycle.html) |
| **`class` / `PER_CLASS`** | one instance per test class | all methods in the class | **every method in the class** | https://docs.junit.org/6.1.3/writing-tests/test-instance-lifecycle.html — "if your test methods rely on state stored in instance variables, you may need to reset that state in `@BeforeEach` or `@AfterEach`"; https://docs.pytest.org/en/stable/how-to/fixtures.html (`class` scope) |
| **`module` / package** | one instance per module | the file | the whole file | https://docs.pytest.org/en/stable/how-to/fixtures.html — the motivating example is a network resource: "Fixtures requiring network access depend on connectivity and are usually time-expensive to create" |
| **`session` / run** | one instance for the whole run | everything | **the whole run** | https://docs.pytest.org/en/stable/how-to/fixtures.html — `scope="session"` |
| **process (parallel run)** | one per parallel process token | that process's tests | that process's tests | https://laravel.com/docs/11.x/testing — parallel runs get per-process test databases suffixed with a process token (`your_db_test_1`, `your_db_test_2`), and `ParallelTesting::setUpProcess/setUpTestCase/tearDownTestCase/tearDownProcess` are the hooks |

### Why shared state leaks

Four distinct mechanisms, all sourced:

1. **Order dependence at higher scope.** `PER_CLASS` gives one instance to N methods, so any state
   an earlier method leaves in an instance variable is visible to a later one; the docs say so
   outright — reset it in `@BeforeEach`/`@AfterEach`
   (https://docs.junit.org/6.1.3/writing-tests/test-instance-lifecycle.html).
2. **One instance per scope, cache and all.** "Fixtures are created when first requested by a test,
   and are destroyed based on their `scope`" (https://docs.pytest.org/en/stable/how-to/fixtures.html)
   — and: "Pytest only caches one instance of a fixture at a time, which means that when using a
   parametrized fixture, pytest may invoke a fixture more than once in the given scope"
   (same). A parametrized fixture at class/module scope is invoked more than once; a fixture that
   mutates on first call therefore has a state machine nobody designed.
3. **Cleanup that runs in reverse — and only for what yielded.** "Any teardown code for that fixture
   is placed *after* the `yield`* … Once the test is finished, pytest will go back down the list of
   fixtures, but in the *reverse order*, taking each one that yielded, and running the code inside it
   that was *after* the `yield` statement"
   (https://docs.pytest.org/en/stable/how-to/fixtures.html). Cleanup correctness is therefore
   *order-dependent*; a fixture that assumes its dependency is still alive is relying on a
   documented reversal, not on luck.
4. **Transactions that quietly commit.** Inside Laravel's test transaction you must "be careful to
   avoid statements that cause implicit commits … These statements will cause the database engine to
   indirectly commit the entire transaction, leaving Laravel unaware of the database's transaction
   level" — the cited example is creating a database table
   (https://laravel.com/docs/11.x/database). A migration run *inside* a test transaction therefore
   does not roll back, and the next test inherits the damage. This is the specific mechanism by
   which a fixture can leak **schema**, not just rows.

### The discipline of asserting isolation

Isolation is not a property you review; it is a property you assert. Four techniques:

1. **Randomised order as a continuous leak detector.** If the runner can shuffle, any order
   dependence becomes a red build instead of a bug report (UNSOURCED — standard technique; the
   per-process database splitting in https://laravel.com/docs/11.x/testing is the infrastructure that
   makes it possible in parallel mode).
2. **A doubled-run test: same test, fresh fixture, twice.** The cheapest direct assertion of
   isolation — if a test only passes when it is second, it is not isolated (UNSOURCED).
3. **Scope assertions belong in the test, not in a review comment.** Assert the fixture's identity:
   that a class-scoped resource is the *same instance* across two methods (the intended, documented
   behaviour, per https://docs.pytest.org/en/stable/how-to/fixtures.html) and that a
   function-scoped one is *not* (same). A test that asserts "my fixture is the documented one" is
   itself a scope regression test.
4. **A leaked-state canary.** Put an assertion at the top of the test — a marker object must be
   absent, a counter must be zero, the table must be empty — so a leak fails the *next* test rather
   than silently corrupting results (UNSOURCED — application of the implicit-commit failure mode in
   https://laravel.com/docs/11.x/database to arbitrary fixture state).

---

## 6. WORKED RECOMMENDATION FOR THIS REPO

### (a) The per-test migration dial — `tests/Ingest`, 112 files, 2,201 s

**Diagnosis.** The cost is not the test body; it is re-materialising an already-current schema once
per test method. Laravel documents the fix and the speed claim in one page:
`RefreshDatabase` "**does not migrate your database if your schema is up to date. Instead, it will
only execute the test within a database transaction**", and `DatabaseMigrations` /
`DatabaseTruncation` are "**significantly slower than the `RefreshDatabase` trait**"
(https://laravel.com/docs/11.x/database-testing). The repo is paying the documented-slower path.

**Source-backed technique.**
1. Replace the per-test migrate with the transaction-based trait
   (https://laravel.com/docs/11.x/database-testing). `DatabaseTruncation` is the correct fallback for
   the minority of tests that need schema changes inside a test — it is still cheaper than a full
   migrate, and it is the *documented* escape hatch rather than a custom one.
2. Verify the transaction actually rolls back. Per
   https://laravel.com/docs/11.x/database, statements that cause **implicit commits** (creating a
   table is the named example) make Laravel "unaware of the database's transaction level" — so a
   test that runs DDL leaks schema to its neighbours. Any `tests/Ingest` case that creates tables
   must be classified explicitly as truncation-scoped, not quietly left in the transaction.
3. Then parallelise. Per https://laravel.com/docs/11.x/testing, parallel runs already get
   per-process test databases (`your_db_test_1`, `your_db_test_2`) and per-process hooks
   (`ParallelTesting::setUpProcess/setUpTestCase/tearDownTestCase/tearDownProcess`) — and seeding
   belongs in `setUpTestDatabase`, i.e. **once per process**, not per test. Per
   https://docs.pytest.org/en/stable/how-to/fixtures.html, that is the `session` rung of the scope
   ladder applied to a resource that is genuinely immutable during the run.
4. Keep the per-test migration available for the *one* place it is earned: the migration test
   itself. One class, not 2,201s of the suite.

### (b) The unverified `ArrayRedis` double — trusted by 35 test files, never compared to real Redis

**Diagnosis, using the sourced taxonomy.** Fowler, relaying Meszaros: "**Fake** objects actually have
working implementations, but usually take some shortcut which makes them not suitable for
production", alongside Dummy / Stub / Spy / Mock
(https://martinfowler.com/bliki/TestDouble.html). `ArrayRedis` is a **Fake**. The defining property
of a Fake is that it is a *plausible but divergent* implementation — and the divergence is exactly
what 35 test files have been unable to detect, because no test in the repo has ever run the same
assertions against both. PHPUnit's own docs carry the related warning shape: `final`, `private` and
`static` methods "cannot be doubled. They are ignored by PHPUnit's test double functionality and
retain their original behavior" (https://docs.phpunit.de/en/10.5/test-doubles.html) — an interface
that grows a method the double does not implement diverges *silently*, which is the general failure
mode for every hand-written double.

**Source-backed technique — this is what the differential lane must assert:**
1. **One contract, two runtimes.** Build the shared behavioural contract once, and run it against
   both the fake and the real service. The contract must be **state verification**: assert on the
   resulting state, not on call counts. Fowler's distinction is explicit — state verification
   "determines whether the exercised method worked correctly by examining the state of the SUT and
   its collaborators", whereas behavior verification "check[s] to see the order made the correct
   calls on the warehouse" (https://martinfowler.com/articles/mocksArentStubs.html). A contract
   expressed as call counts would re-encode the fake's own assumptions; a contract expressed as
   resulting state is what real Redis is being asked to satisfy.
2. **Enumerate the surface the 35 files actually use, and fail on drift.** The contract's method list
   is derived from real usage, not from the interface — then a method the fake lacks is a red test
   at contract-build time, not a production incident. Same principle as WireMock's record spec,
   which is used to constrain *at record time* what is captured
   (https://wiremock.org/docs/record-playback/): constrain the fixture's authority explicitly.
3. **Gate the real-service lane exactly the way the repo already gates Postgres and MySQL.** The
   repo's convention is environment-gated tracks (`TELEFRAME_PG=1`, `TELEFRAME_MYSQL=1`,
   AGENTS.md). The fake-vs-real lane is the same shape: default-off, opt-in, never in the per-change
   path. A default-off differential lane is still a *differential* lane — it is run on a schedule
   and its result is recorded, so a divergence is found by the schedule rather than by a user.
4. **When the fake and the real thing genuinely differ, the fake must fail loudly for the diverging
   operation** — not silently return an approximation. The `before_record_request`-style discipline
   (return `None` / ignore rather than record a half-truth,
   https://vcrpy.readthedocs.io/en/latest/advanced.html) is the transferable idea: an unsupported
   operation should be an explicit "not supported by the fake", never a plausible wrong answer.

### (c) Cassettes for the Telegram protocol responses

**Honest finding first — this is not an HTTP problem, so VCR does not apply as-is.** VCR's
interception works by hooking *HTTP client libraries*: "records all HTTP interactions that take
place **through the libraries it supports**" (https://vcrpy.readthedocs.io/en/latest/index.html).
This repo's wire is raw TCP MTProto (`Client`, `Connection/EncryptedConnection`,
`Transport/`, `FrameCodec`, per AGENTS.md's single-package layout). There is no HTTP client to
intercept, so the transferable technique is not VCR-the-library — it is **record/replay of wire
traffic into inspectable stubs**, which is precisely what WireMock's two modes are for: "Two
approaches are available: Recording or snapshotting… WireMock supports … recording HTTP traffic
proxied to another destination" (https://github.com/wiremock/wiremock), and snapshotting "is
effectively 'recording after the fact' … allows you to convert requests already received into stub
mappings" (https://wiremock.org/docs/record-playback/).

**The adaptation, with each piece sourced:**
1. **Record at the transport boundary, not at a client library.** Capture the raw response frames
   (and the request frames needed to key them) into text-serialised fixture files — the property that
   makes this worth doing is that the files are "stored on disk in a serialization format of your
   choice … and can easily be inspected and edited" (https://github.com/vcr/vcr). A binary blob
   would be worthless as a review artefact; a hex/text frame dump is a diff.
2. **Matching is the seam; pick it deliberately.** Match on the request frame's method/constructor +
   the account/DC context, and only add body matching if the peer varies the response per body
   (the `match_on` family — `method`, `uri`, `path`, `query`, `raw_body` — is at
   https://vcrpy.readthedocs.io/en/latest/configuration.html). Record on too little and the wrong
   response replays; too much and nothing matches and the suite re-records forever.
3. **Per-scenario fixtures, never a shared one.** "The same request can receive different responses
   in different tests — just use different cassettes" (https://github.com/vcr/vcr). Scenario-per-file
   is what makes the protocol tests order-independent.
4. **Expiry is mandatory here, not optional.** Telegram's schema and MTProto layer move; a cassette
   from an old layer replays frames the current codec would never produce, and the test goes green
   against a protocol the code no longer speaks. Apply the two upstream disciplines directly: the
   automated form — Ruby VCR "optionally re-records cassettes on a configurable regular interval to
   keep them fresh and current" (https://github.com/vcr/vcr) — and the floor, which is vcrpy's manual
   rule: "all you need to do is delete your existing cassette files, and run your tests again"
   (https://vcrpy.readthedocs.io/en/latest/index.html). Give every cassette a recorded-at stamp and
   a max age; expiry is a scheduled re-record, not a memory.
5. **Record-mode split: CI hard-fails on a miss.** Model it on Jest's `--ci` — a newly encountered
   snapshot "will fail the test and require Jest to be run with `--updateSnapshot`"
   (https://jestjs.io/docs/cli). A protocol cassette may never be created by CI; only a human
   records, and the recorded diff is reviewed.
6. ⛔ **Redaction is not optional and not a review step — the credential guard decides.** Session
   strings are credentials in this repo (AGENTS.md, Hard rules), `scan-credentials.php` scans
   "git history from every ref", and this repo's rules state plainly: "**Never add an entry to
   silence a new finding**" and live gates are opt-in but the guard is not. A recorded auth key or
   session string in a committed cassette is a permanent, repo-wide credential leak. Apply the
   redaction transforms at write time, inside the recorder — `filter_headers`,
   `filter_query_parameters`, `before_record_request` / `before_record_response`, the last two
   taking a callback that "manipulate[s] the HTTP request before adding it to the cassette, or
   return `None` to ignore it entirely" and "mutate[s] the response, or return `None`"
   (https://vcrpy.readthedocs.io/en/latest/advanced.html), plus VCR Ruby's response-body filtering
   (https://github.com/vcr/vcr). Ruby's hard default is the shape to copy: "Disables all HTTP
   requests that you don't explicitly allow" (https://github.com/vcr/vcr) — for MTProto, the
   equivalent is that the recorder is the *only* way a test obtains peer frames.
7. **Where a cassette is the wrong tool.** For anything where this repo *owns* the codec on both
   ends, a table-driven round-trip over hand-built bytes beats a recording: it is deterministic with
   no expiry to manage, and its "expected" side is a diff a human can actually audit. Cassettes earn
   their place only where the peer is outside the repo.

### (d) Snapshot testing for this repo — the narrow, defensible use

Snapshot/approval testing earns exactly three places here, all of them machine-generated output
whose expected value nobody should hand-write:
1. **TL codec / schema serialisation round-trips** — bytes are the contract, and Jest's own
   canonical use is "testing the output of … its assertion library" i.e. serialised output
   (https://jestjs.io/docs/snapshot-testing). ApprovalTests' framing applies directly: instead of
   hand-writing an assertion for a complex structure, `verify($decoded)`
   (https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md).
2. **Generated artifacts** — `src/Schema/Generated/**`, the migrations dial, the curated methods
   output (all marked `@generated` per AGENTS.md). Jest uses the same technique on Jest's own output
   (https://jestjs.io/docs/snapshot-testing).
3. **Rendered views** — structurally, not pixel-wise; Jest is explicit that snapshots and visual
   regression "are two distinct ways of testing UIs" (https://jestjs.io/docs/snapshot-testing).

⛔ And the rule that makes it honest: **CI must not be able to create a snapshot**
(https://jestjs.io/docs/cli `--ci`), regeneration is a local verb that "re-records **every**
snapshot that fails during this test run" (same), and — the one a team actually breaks — the
order is *fix the bug, then re-record*: "we would need to fix the bug before re-generating snapshots
to avoid recording snapshots of the buggy behavior" (https://jestjs.io/docs/snapshot-testing).
ApprovalTests' batch-approval scripting exists for "when a single change affects numerous tests"
(https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/benefits_of_different_reporters.md)
— which is precisely the situation where rubber-stamping happens, so a team policy must forbid it
unless each diff is read.

---

## 7. RULES FOR TEST DATA A TEAM CAN BE AUDITED AGAINST

Each rule is checkable by a gate or by reading one file. Sources are attached; a rule with no
attached source is marked as repo policy.

**A. Ownership and scope**
1. **If a test writes it, the test builds it.** No shared mutable fixture crosses a test boundary.
   (https://docs.pytest.org/en/stable/how-to/fixtures.html — `function` scope, destroyed at end of test.)
2. **Default scope is the narrowest one that is not slower.** Anything wider must name the expensive
   resource it amortises. (https://docs.pytest.org/en/stable/how-to/fixtures.html.)
3. **A wider scope requires an explicit in-test assertion** that the fixture is the documented one,
   and a reset when it is per-class. (https://docs.junit.org/6.1.3/writing-tests/test-instance-lifecycle.html — reset state in `@BeforeEach`/`@AfterEach`.)
4. **Seeders hold only data no test may write.** Seeding runs per-process or per-test-database, never
   per-test, for the shared case. (https://laravel.com/docs/11.x/database-testing; https://laravel.com/docs/11.x/testing — `ParallelTesting::setUpTestDatabase`.)
5. **No test may depend on schema it changed inside a transaction** — DDL causes implicit commits and
   breaks the rollback contract silently. (https://laravel.com/docs/11.x/database.)

**B. Databases**
6. **Never migrate a schema that is already up to date inside a test.** The transaction trait exists
   for exactly this and is documented as significantly faster than the migrating one.
   (https://laravel.com/docs/11.x/database-testing.)
7. **Parallel runs get per-process state, keyed by the process token.** (https://laravel.com/docs/11.x/testing.)

**C. Recorded fixtures (cassettes)**
8. **CI hard-fails on a cassette miss.** Only a human may record. (https://jestjs.io/docs/cli — `--ci`.)
9. **Every cassette carries a recorded-at stamp and a maximum age; expiry is a scheduled re-record.**
   (https://github.com/vcr/vcr — re-record on a configurable interval; https://vcrpy.readthedocs.io/en/latest/index.html — delete and re-record.)
10. **A cassette diff is reviewed like a code diff.** Re-recording changes behaviour, and an
    unreviewed re-record is the rubber stamp. (https://github.com/vcr/vcr — cassettes are inspectable and editable precisely so they can be reviewed.)
11. **Secrets are redacted at write time, by the recorder, with an allowlist.** Not in review, not in a
    cleanup pass. The network is closed by default: only explicitly allowed interactions are recorded.
    (https://vcrpy.readthedocs.io/en/latest/advanced.html — `filter_headers`, `filter_query_parameters`, `before_record_request`/`_response`; https://github.com/vcr/vcr — "Disables all HTTP requests that you don't explicitly allow".)
12. **Recording constraints are declared, not inherited** — what gets captured is a record spec.
    (https://wiremock.org/docs/record-playback/.)

**D. Test doubles**
13. **Every hand-written double is classified** as Dummy / Fake / Stub / Spy / Mock, and the
    classification is written where the double lives. (https://martinfowler.com/bliki/TestDouble.html.)
14. **Every Fake has a contract executed against the real thing**, environment-gated like the
    Postgres and MySQL tracks already are. A Fake nobody has compared to the real thing is an
    assumption wearing a class name. (https://martinfowler.com/bliki/TestDouble.html — Fakes are the divergent kind; repo convention, AGENTS.md.)
15. **Doubles are verified on state, not on interaction counts.** (https://martinfowler.com/articles/mocksArentStubs.html — state vs behaviour verification.)
16. **An operation a double does not implement raises "unsupported", never a plausible wrong answer.**
    (https://docs.phpunit.de/en/10.5/test-doubles.html — undoubled `final`/`private`/`static` members silently retain real behaviour; the general form is silent divergence.)

**E. Snapshots / approved files**
17. **A snapshot is not created by CI.** (https://jestjs.io/docs/cli — `--ci`.)
18. **Fix, then re-record.** Never re-record first and investigate after.
    (https://jestjs.io/docs/snapshot-testing.)
19. **Regeneration is one file at a time**, or every diff in the batch is read before approval.
    (https://jestjs.io/docs/snapshot-testing — Interactive Snapshot Mode; https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/benefits_of_different_reporters.md — batch scripting is for exactly the case where this is skipped.)
20. **A serialiser exists if a human cannot read the diff.** A snapshot nobody can review will be
    rubber-stamped. (https://jestjs.io/docs/snapshot-testing — snapshot serializers.)

**F. Table-driven tests**
21. **Every row has a name that appears in the failure output** (`$_dataName` / key / `ids`).
    (https://docs.phpunit.de/en/10.5/annotations.html — `@testdox` + `@dataProvider` + `$_dataName`.)
22. **The table's shape is asserted once** — count and key uniqueness — so a malformed table fails
    loudly. (UNSOURCED — repo policy.)
23. **A provider returns immutable data.** No row may be mutated by the test.
    (UNSOURCED — repo policy, application of fixture-scope semantics to provider output.)

**G. Isolation**
24. **Test order is randomised by the runner**, so any order dependence is a build failure rather
    than a bug report. (UNSOURCED — repo policy; per-process database isolation at https://laravel.com/docs/11.x/testing is what makes it possible in parallel mode.)
25. **Each test asserts its starting state** — a leak fails the *next* test loudly, never silently.
    (UNSOURCED — repo policy.)
26. **No cleanup path may depend on teardown ordering** that is not documented by the framework.
    (https://docs.pytest.org/en/stable/how-to/fixtures.html — `yield`-fixture teardown runs in reverse order.)

---

## Appendix — URLs scraped for this document

Primary tool documentation actually retrieved:

- https://martinfowler.com/bliki/TestDouble.html — Dummy / Fake / Stub / Spy / Mock taxonomy
- https://martinfowler.com/articles/mocksArentStubs.html — state vs behaviour verification
- https://martinfowler.com/testing/ — Fowler testing index
- https://jestjs.io/docs/snapshot-testing — when snapshots apply, `-u`, interactive mode, serialisers, the "fix before re-generating" warning
- https://jestjs.io/docs/cli — `--ci`, `-u` / `--updateSnapshot`
- https://approvaltests.com/ — ApprovalTests positioning, language ports incl. PHP
- https://github.com/approvals/approvaltests.php — PHP flavour
- https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/what_are_approvals.md — the approved/received/reporter mechanism
- https://raw.githubusercontent.com/approvals/ApprovalTests.Documentation/main/explanations/benefits_of_different_reporters.md — reporters, batch-approval scripting
- https://vcrpy.readthedocs.io/en/latest/index.html — cassette definition, three benefits, delete-to-re-record
- https://vcrpy.readthedocs.io/en/latest/configuration.html — `match_on` family
- https://vcrpy.readthedocs.io/en/latest/advanced.html — `filter_headers`, `filter_query_parameters`, `before_record_request`/`_response`
- https://github.com/vcr/vcr — re-record on interval, disabled-by-default network, inspectable/editable storage, response-body filtering, per-test cassettes
- https://github.com/kiwicom/pytest-recording — pytest fixtures over VCR.py
- https://wiremock.org/docs/record-playback/ — recording vs snapshotting, record spec, `persist`
- https://github.com/wiremock/wiremock — record/playback of stubs
- https://docs.pytest.org/en/stable/how-to/fixtures.html — scope ladder, one-instance-per-scope cache, `yield` reverse-order teardown
- https://docs.phpunit.de/en/10.5/annotations.html — `@dataProvider`, `@testWith`, `@testdox` + `$_dataName`
- https://docs.phpunit.de/en/10.5/attributes.html — `#[DataProvider('…')]`
- https://docs.phpunit.de/en/10.5/configuration.html — configuration reference
- https://docs.phpunit.de/en/10.5/test-doubles.html — Meszaros definitions, undoubled `final`/`private`/`static`
- https://laravel.com/docs/11.x/database-testing — `RefreshDatabase` vs `DatabaseMigrations`/`DatabaseTruncation`, `$seed`
- https://laravel.com/docs/11.x/database — transactions, implicit commits
- https://laravel.com/docs/11.x/testing — parallel testing, process tokens, `ParallelTesting` hooks
- https://laravel.com/docs/11.x/eloquent-factories — `definition()`, factory states
- https://docs.junit.org/6.1.3/writing-tests/test-instance-lifecycle.html — `PER_METHOD` default, `PER_CLASS` reset requirement

Attempted and **not** retrievable (stated, not silently dropped):

- `https://xunitpatterns.com/TestDataBuilder.html` and `…/ObjectMother.html` — blocks automated
  retrieval; Firecrawl reported all engines failed. The Test Data Builder / Object Mother pattern
  names are therefore used as vocabulary only, with no scraped evidence attached.
- `https://porndrivendevelopment.com` — DNS does not resolve. No claim in this document rests on it.
- `https://martinfowler.com/bliki/TestData.html`, `…/TestDataBuilder.html`, `…/EraseMess.html` —
  return a 404 page through the scraper. The Test Double vocabulary was obtained from
  `…/bliki/TestDouble.html`, which resolves.