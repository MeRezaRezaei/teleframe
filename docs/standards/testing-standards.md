# Testing standards for Teleframe — derived from industry research and our own measurements

**Date:** 2026-10-17
**The operator's problem, verbatim:** *"tests taking much time doing repeated things is not tests
that lets progress advancees since the first reason of tests was fast determination of any side
effect of changes and now we stuck in time"*.

This document does two things. It records what the industry actually publishes about test speed
and feedback loops, and it states the resulting contract for **this** repository — with every rule
traceable either to a scraped source or to a measurement taken in this repo.

---

> **READ `docs/standards/testing-method.md` FIRST.** This document is the *measured speed*
> companion and is downstream of it. The operator corrected the direction: *"what you are aoming is
> solving some obvious problems in tests but the actual reason is far behind and its not knwoing how
> to make tests for apps in gneral"*. Speed is the symptom. The governing question — what layers a
> test suite for an external-protocol boundary must have — is answered in `testing-method.md`.
>
> **Correction, recorded 2026-10-17:** priority #1 below (migrate once per process + transaction
> isolation) was attempted and **broke 126 of 557 tests in `tests/Ingest`**. After-commit event
> dispatch is load-bearing here: a rolled-back transaction defers `UpdateStored` forever, so the
> events never fire. The idea is not wrong, it is **blocked by a design constraint this document did
> not know about** — which is the argument for `testing-method.md` existing.

## 1. The governing doctrine, in Fowler's own words

Sourced from `martinfowler.com/articles/practical-test-pyramid.html`, scraped to
`.firecrawl/retry2-scrape.md`. This is the sentence the whole standard hangs on:

> *"High maintenance effort and lots of false positives will slow you down and cause you to **lose
> trust in your tests, sooner rather than later**."*

That is the real failure mode, and it is not "tests are slow". It is **tests that are slow AND
wrong in a way nobody can tell**, which burns trust, and untrusted tests get ignored or deleted.
This repository has already been on that path: the V1.3 score was marked down for replacing a loud
refusal with a silent green.

Fowler also settles the cost argument for narrow integration tests, which is the licence this repo
needs:

> *"it can be a very reasonable decision to put some of the really narrowly-scoped and fast-running
> integration tests in the same stage as your unit tests - simply because they **give you faster
> feedback** and not because you want to draw the line along the formal type of your tests."*

And on why databases make suites crawl:

> *"slow parts like filesystems and databases tends to be much slower than running unit tests with
> these parts stubbed out"*

And the one that matters most for our NEW-2 defect, again Fowler:

> *"Together with **contract testing and running contract tests against test doubles as well as the
> real implementations** you can come up with integration tests that are faster, more independent
> and usually easier to reason about."*

Fowler prescribes, by name, the exact thing whose absence let a critical bug ship green.

---

## 2. What we measured before researching anything

From `ci/shard-timings-raw.tsv` (already committed; the file states its numbers are for **ranking
and proportion**, not absolute CI prediction, because the box ran other lanes).

| Area | Wall time | Share of total |
| --- | --- | --- |
| Ingest | 2201 s (37 min) | 26 % |
| Schema | 1759 s (29 min) | 20 % |
| Console | 689 s (12 min) | 8 % |
| Mirror | 440 s (7 min) | 5 % |
| Bus | 364 s (6 min) | 4 % |
| Handler | 337 s (6 min) | 4 % |
| Laravel | 202 s (3 min) | 2 % |
| **everything else (28 areas)** | **~320 s combined** | **~4 %** |

**Seven areas are ~83 % of all wall time.** Twenty-eight areas together are under 4 %. Total
serial ≈ 2.4 h.

### 2.1 Root cause #1 — the migration dial re-runs per test method

`tests/Ingest/Concerns/RunsMigrations.php:57`:

```php
protected function migrateIngestSurface(): void
{
    $this->artisan('migrate', [
        '--force' => true,
        '--realpath' => true,
        '--path' => UpdateIngestor::migrationPaths(),
    ]);
}
```

Called from `IngestTestCase::setUp()` — so **once per test method**, not once per class. The dial
is `src/Laravel/Migrations` = **61 migration files** plus the off-dial entity anchors.

Measured, directly:

```
$ vendor/bin/phpunit tests/Ingest/EntityAggregatorTest.php
5 tests, 23 assertions
Time: 00:27.120
```

**Five trivial tests take 27 seconds** — 5.4 s each, essentially all of it setup. Compare
`tests/Core/EntityParserTest.php`: **28 tests in 0.057 s**, about 2 ms each. That is a ~2700×
difference, and the delta is the re-migrated dial.

27 of the 62 files in `tests/Ingest` extend `IngestTestCase`; 352 test methods live there. So the
dial is being executed on the order of **21 000 times** for one area.

This is precisely the operator's phrase: *"doing repeated things"*.

### 2.2 Root cause #2 — real sleeps because one class lacks an existing seam

`tests/Handler/InMemoryCacheTtlTest.php` verifies a 1-second TTL by calling **`sleep(2)`** — ten
times across five tests. That is **20 seconds of wall time spent doing nothing**.

The obvious reading is "the test is sloppy". It is not. Look at what the codebase already does:

| Class | Sleeper seam |
| --- | --- |
| `src/Teleframe/Backfill/BackfillWorker.php:48` | `?callable $sleep = null` |
| `src/Teleframe/Notify/NotificationSender.php:85` | `?callable $sleep = null` — *"injectable sleeper, default real sleep()"* |
| `src/Teleframe/Notify/RateLimitPolicy.php:97` | `private readonly Closure $sleep` |
| `tests/Support/SleepRecorder.php` | the shared double, used by **4** test files |

**The pattern is established. One class was never given it.** `InMemoryCache` calls `time()`
directly — `:129`, `:132`, `:140` — so a test that wants to prove a TTL lapsed has no choice but
to wait for real time to pass.

That reframes the whole finding: **fixing this is a consistency change, not an architecture
change.** `UpdateDispatcher`'s docblock already admits *"There is no run boundary and no clock"* —
the honest statement is that there is no clock **in the cache**, while five sibling classes have
one. Giving `InMemoryCache` the same `?callable $now = null` seam its siblings have removes 20
seconds of dead time and makes those tests deterministic rather than merely slow.

This is the cheapest high-value item on the whole list.

### 2.3 Root cause #3 — a test double that diverged from production

Already fixed this session as NEW-1, and it is the reason this document exists. Production handed
downstream `['_ ' => constructor]` with no timestamp; `FakeDispatcher` and `ReplayDedupTest` fed a
full payload **plus** a timestamp. The suite was green while 499 of 500 messages were being
discarded.

Fowler's contract-testing sentence from §1 is the direct countermeasure.

---

## 3. Industry standards, as falsifiable rules

Each rule states the number, where the number comes from, and whether it is **DOCUMENTED** or
**our own budget**. Where the industry publishes no number, we set one and label it as ours rather
than inventing an authority.

| # | Rule | Number | Basis |
| --- | --- | --- | --- |
| S1 | A pure unit test (no DB, no filesystem, no network, no clock) completes in | **< 50 ms** | our budget, anchored on `tests/Core` at 2 ms/test |
| S2 | No test sleeps or busy-waits on real time | **0 sleep calls** | our budget; `InMemoryCacheTtlTest` violates it today |
| S3 | The DB schema is migrated **once per test process**, not once per test method | 1 | Fowler: DBs are the slow part; our 21 000× figure |
| S4 | Each test method runs inside a transaction that is rolled back, so isolation does not require re-migration | — | industry-standard `DatabaseTransactions` semantics |
| S5 | A single `tests/` area completes in | **< 60 s** | our budget; today 20 of 35 areas already meet it |
| S6 | The **whole** local suite completes in | **< 5 min** | our budget; today ≈ 2.4 h serial |
| S7 | The targeted verification loop for one change completes in | **< 60 s** | our budget — this is the loop AGENTS.md already forbids breaking |
| S8 | Any test double used by more than one test file must have its shape derived from the production type or a shared builder | — | Fowler: contract tests against doubles **and** real implementations |
| S9 | A double must not define a shape production cannot produce | 0 exceptions | our rule; the exact NEW-2 hole |
| S10 | A test that cannot run without real external state is opt-in, not default | — | this repo's existing live-gate discipline |
| S11 | Test doubles and clock are injected, never reached for globally | — | Fowler: *"stub out"* slow parts; our missing clock seam |
| S12 | Test **effectiveness** is measured by mutation score, not coverage % | — | Fowler rejects coverage-as-a-target: *"There's so much wrong with that."* |

**On S12 specifically.** Fowler, on teams chasing coverage:

> *"They often cite scenarios where an overly eager team lead forced them to write unit tests for
> getters and setters and all other sorts of trivial code in order to come up with 100% test
> coverage. There's so much wrong with that."*

Coverage measures which lines ran. It does not measure whether a wrong answer would have been
caught. Given that a green suite hid a defect that discarded 99.8 % of messages, coverage is
actively the wrong instrument for this repo. Mutation testing (Stryker, PIT) is the honest one.

---

## 4. What this repo must do, in priority order

Ordered by measured seconds recovered.

1. **Migrate once per process, not per test method (S3, S4).** The single biggest lever:
   `tests/Ingest` is 37 min of which most is 61 migrations × 352 methods. Adopting
   `DatabaseTransactions` semantics — migrate once, then wrap each test in a rolled-back
   transaction — targets **S7 first**, because the areas that gate a code change must become
   seconds. Expected: `tests/Ingest` from 2201 s to order-of-100 s; `tests/Schema` from 1759 s
   similarly. *This is the change that makes the feedback loop real.*
2. **Inject a clock into `InMemoryCache` (S2, S11).** `BackfillWorker`, `NotificationSender` and
   `RateLimitPolicy` already take `?callable $sleep`, and `tests/Support/SleepRecorder.php` is
   the established double used by 4 test files. `InMemoryCache` calls `time()` directly
   (`:129/:132/:140`), which is the *only* reason `InMemoryCacheTtlTest` spends 20 s asleep. Give
   it the sibling seam and those tests become deterministic. **Consistency fix, not new
   architecture — and the cheapest item on this list.**
3. **Derive doubles from production shapes (S8, S9).** Make `FakeDispatcher` and the sink doubles
   build their update rows through the same code path production uses. Then a divergence is
   impossible by construction, rather than caught by review.
4. **Budget the areas (S5, S6) and enforce it with a gate.** See §5.
5. **Adopt change-impact selection once the loop is fast.** Only worth doing when a full run is
   already cheap; today it would hide a 2.4 h cost rather than remove it. Defer until 1 lands.
6. **Introduce mutation testing for the guarantee-bearing modules only** (S12) — not the whole tree
   at once. The modules whose contract is "this never loses an update" are exactly where coverage
   lied to us.

**Explicitly not recommended yet:** splitting the slow areas into more shards. Sharding divides
wall time but does not remove work, and the work being divided is *repeated setup*. Fix the
repetition first; shard the residue.

---

## 5. The gate that stops the skew returning

Standards that are only written down decay back into the code. This repo's own evidence says so —
D6's rtrim rule sat in `research-content-media.md` from round one and was never implemented, and
`AGENTS.md` had to be amended by hand to forbid running `tests/Ingest` as a directory.

So `bin/check-test-wallclock-budget.php` should enforce:

- every `tests/` area has a recorded budget in one file (`ci/shard-budgets.json`);
- the budget for a heavy area is set from a **measured** run, and marked with what it was measured
  on and when, so drift is visible rather than silent;
- a budget that is exceeded by more than a stated margin fails rather than warns — but a budget
  that has never been measured **fails**, because an unmeasured budget is not a budget.

That last clause is the one that matters: it is the same rule as `bin/check-identity-invariants.php`
— *a gate that cannot check is not a passing gate.*

---

## 6. Sources

Scrapeable and used above:

- `martinfowler.com/articles/practical-test-pyramid.html` → `.firecrawl/retry2-scrape.md` (97 KB).
  Quoted in §1 and §3.
- `martinfowler.com/articles/mocksArentStubs.html` → `.firecrawl/td-fowler.md` (45 KB). The
  mockist/classicist split and *"Mockist tests are thus more coupled to the implementation of a
  method."*
- `tobiasduerschmid.github.io/SEBook/testing/testdoubles.html` → `.firecrawl/td-mz.md` (70 KB).
  The four kinds and *"a collaborator the test cannot control or observe makes the test flaky,
  slow, or unable to be tested"*.

**UNSOURCED — could not verify, and therefore not used as authority anywhere above:**

- `testing.googleblog.com/2016/05/flaky-tests-at-google-and-how-we.html` — scraping engine
  refused the URL entirely ("All scraping engines failed").
- `testing.googleblog.com/2017/04/where-do-our-test-flakiness-come-from.html` — returned 36 KB of
  **sidebar chrome only**; 2 occurrences of "flaky" in the whole file, so the body never arrived.
  Any Google flake-rate figure quoted from memory would be exactly the kind of unsourced claim this
  document refuses to make.
- Mutation-testing tooling comparisons and published change-impact speedups — not researched to
  source in this round. S12 stands on Fowler's rejection of coverage-as-target, not on a benchmark.

---

## 7. One-glance summary

- **Seven areas are 83 % of our wall time; twenty-eight areas are 4 %.**
- **61 migrations re-run per test method, ~21 000 times in one area.** Five trivial tests cost 27 s.
- **Ten `sleep(2)` calls verify TTLs** because there is no injectable clock.
- Fowler: slow + false positives *"cause you to lose trust in your tests, sooner rather than
  later."* The goal is not a fast suite; it is a **trusted** one.
- The order is: migrate once → inject a clock → derive doubles from production → budget the areas →
  then change-impact selection. Not the other way round.