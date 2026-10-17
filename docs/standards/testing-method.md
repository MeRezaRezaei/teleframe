# Testing discipline for Teleframe — how to test an app whose boundary is someone else's protocol

**Date:** 2026-10-17
**Status:** the standard. Supersedes the direction of `testing-standards.md`, which remains valid as
the *measured speed* companion but is not the governing document.

## Why this document exists — the wrong turn, recorded

The operator: *"what you are aoming is solving some obvious problems in tests but the actual reason is
far behind and its not knwoing how to make tests for apps in gneral"*.

Speed was the symptom. The gap underneath is that **nobody has ever stated what a test in this
repository is for**, so tests accreted around whatever was convenient at the time.

The cost of not knowing is measurable, and it is not abstract. This session:

- **NEW-1** shipped a defect that discarded **499 of every 500** messages, behind a green suite. The
  cause was a test double that fed a shape production never emits — `ReplayDedupTest` and
  `FakeDispatcher` supplied a full payload and a `ts`; production supplied `['_ ' => constructor]`
  and no `ts`. The double and the real path disagreed, and nothing was able to notice.
- Attempting the obvious speed fix (migrate once per process + transaction isolation) broke
  **126 of 557** tests in `tests/Ingest`. Not because the idea was bad — because **after-commit
  event dispatch is load-bearing in this codebase** and a rolled-back transaction silently defers
  `UpdateStored` forever. A tester who did not know that would never have attempted it safely.

Both are the same failure: **a test suite with no stated model of what it covers.** A layer is only a
layer if it is *mechanically policed*, not merely conventional.

---

## 1. The layered scheme

Seven layers. Each states what it proves, what it **cannot** prove, and what it costs.

| Layer | Proves | Cannot prove | Cost | Mechanically policed? |
|---|---|---|---|---|
| **L0** byte/codec conformance + property/metamorphic invariants | framing, lengths, offsets, sign/width, decoder rejects malformed input | anything about wiring | ms | yes — no I/O allowed |
| **L1** pure unit above the seam | sequence arithmetic, retry/backoff policy, FloodWait accounting, quota, routing, entity offsets, config resolution | that any of it reaches a real transport | ms | yes — no I/O allowed |
| **L2** real client driven against a **fake transport** (sociable) | that the real client is correctly *wired* to the boundary | that the fake matches reality | 100 ms–s | yes — no network |
| **L3** recorded frame cassettes | that a **real** response shape is decoded correctly | behaviour under a shape never recorded | s | yes — files on disk |
| **L4** provider-driven schema conformance vs the pinned `.tl`/schema | that our method/type surface matches upstream | semantics of any single call | s | yes — offline, no credentials |
| **L5** **differential contract lane** — same calls against the double **and** the real thing | **that the double has not drifted** | anything about a changed upstream we did not re-run | minutes | **NO — this is our gap** |
| **L6** a handful of live journeys | real auth keys, real `file_id` lifetimes, real DC migration | reproducibility | minutes | credential-gated, off the commit pipeline |

### The rule that makes it a scheme and not a list

From the research, Google's Test Sizes framing:

> Your regular pipeline is based on **the rhythm of changes to your code**, but these tests need to
> be based on **the rhythm of changes to the external service**.

**R1 — The commit pipeline never touches the network.** Enforced *mechanically by the runner*, not by
convention. L0–L4 are network-free. L5 runs on a separate, slower, credential-gated lane.

**R2 — A separate contract lane exists and runs on the upstream's rhythm (~daily), not the commit
rhythm.** Without it, **nothing anywhere detects that the fakes are fiction.**

Measured against this repo, precisely: `tests/Bus/BusProductionDrainTest.php:106` does
`Redis::swap(new BusFakeRedisManager($this->redis))` — with the comment *"Without this the drain
would attempt a live TCP connect and be swallowed."* And `tests/Bus/LaravelRedisAdapterTest.php`
*is* live-Redis coverage for the real adapter, skipped when no server answers.

So we are not short of live-Redis coverage **of one implementation in isolation**. What does not
exist anywhere is a test that runs the **same operation against both and compares the results** —
three files reference both `ArrayRedis` and `LaravelRedisAdapter`, but in separate tests serving
separate purposes. R2 was unmet in the form that matters, and that is precisely why NEW-1 could
hide: a double can be wrong in every direction at once and no assertion notices.

**L5 now exists for Redis** — `tests/Bus/RedisDoubleDifferentialTest.php`, six interactions run
against both implementations and compared. On this host it **skips by name** with
`NOAUTH Authentication required.`, which is the same skip the pre-existing live suite already
produces, so the lane is credential-gated rather than broken and will run wherever a usable Redis
exists. Skipping loudly is deliberate: a lane that quietly never ran would be the same fiction it
exists to catch.

---

## 2. The bug-class → catcher table

Adapted from the research. Use it when asking "which layer would have caught this?" — and the answer
is frequently a layer we do not have.

| Bug class | Primary catcher | We have it? |
| --- | --- | --- |
| Length/offset/framing arithmetic | **L0** | partially — D6 lived here |
| Sign/width wraparound | **L0** | partly (32-bit ids) |
| pts/qts, cursor, DC-migration state machine | L1/L2/L3 | L1 yes, L3 no |
| Handler/routing/dispatcher logic | **L1** | yes |
| Policy wrong (FloodWait/quota/retry) | **L1** | yes |
| **Not wired to the boundary at all** | **L2** | yes |
| Unmodelled real response shape | **L3** | **no** |
| Method/type drift vs upstream schema | **L4** | yes (`SchemaDiffer`) |
| **The fake diverged from the real API** | **L5** | **NO — this is NEW-1's hiding place** |
| **Upstream changed without notice** | **L5** | **NO** |
| Real auth-key/session/`file_id` lifetime | **L6** | gated, opt-in |
| Wrong error code → wrong recovery | L1/L2 | partly |

Two rows are empty and they are the two that cost us.

---

## 3. The honest-double rule

**R3 — An honest double is defined by behavioural equivalence *verified differentially*, not by
documentation.** No comment saying "this mirrors production" is evidence. The only thing that counts
is running the same interaction against the double and against the real thing and comparing.

Concretely, for each double we own, classify by who owns the real thing:

| Double | Backs | Divergence risk | Required verification |
|---|---|---|---|
| `ArrayRedis` | **Redis (not ours)** | **HIGH** | differential lane vs real Redis |
| `ScriptedFetch` | HTTP/Telegram (not ours) | **HIGH** | cassettes from real responses |
| `FakeStoreApi` | our interface | LOW | test it against the real implementation |
| `FakeVaultApi` | our interface | LOW | test it against the real implementation |
| `FakeUserScope` | our `UserAccountScope` | LOW | already `extends` it — good |
| `SleepRecorder` | clock | none | already used by 4 files — the pattern to copy |
| `FakeProcessSpawner` | our contract | LOW | test against the real spawner |

**R4 — A double standing in for something we DO own must itself be covered by a test that runs it
against the real implementation.** That is cheap and it is currently missing for `ArrayRedis`'s
sibling adapters. Fowler's prescription is explicit: run contract tests *"against test doubles as
well as the real implementations"*.

**R5 — No double may define a shape production cannot produce.** Enforceable: build the double's
fixtures through the same factory production uses. A divergence then becomes impossible by
construction rather than caught by review. This is what would have prevented NEW-1.

---

## 4. Where the seam belongs

**R6 — The seam goes between our logic and the transport, never inside the codec.**

From Cockburn's hexagonal architecture (the source the research cites for seam placement): the port
is defined by what our side needs, and the adapter is the only thing that knows Telegram exists.
Concretely, in this repo the seam already exists and is named: `RedisConnectionContract`,
`UpdateSinkInterface`, `ProcessSpawnerContract`, the `BackfillCommand::INGESTER_KEY` /
`CURSOR_STORE_KEY` / `BACKFILL_SCOPE_KEY` bind keys, which `AGENTS.md` freezes as public API.

Cockburn's build order is the discipline worth copying:

> harness + mock → domain logic → adapter with fake adapter → adapter with real adapter

We are at step 3 for most modules and **never reach step 4** except behind credential gates. Step 4
is where drift is detected.

**R7 — Write the test that fails against the real thing before believing the one that passes against
the fake.** If a module has no L5 coverage, its L2 tests prove only self-consistency.

---

## 5. The falsifiable checklist

Audit-able. Each is a yes/no question about any module in `src/`.

1. Does this module have an L1 test that needs no I/O? (pure logic)
2. Does it have an L2 test that drives the **real** class against the fake transport, proving wiring
   rather than self-consistency?
3. For every double it uses: does that double get tested against the real implementation?
4. Does any test here consume a **recorded real response** rather than a hand-written array?
5. Is the module covered by the offline schema-drift gate?
6. Does it have an opt-in live test, even if never run locally?
7. **Is anything in this module verified differentially against the real dependency?** If no, that is
   a recorded, accepted gap — not an unstated assumption.
8. Would a defect in this module be caught by an existing layer, and which one?

Question 8 is the one to ask when writing a test. If the answer is "none", the test you are about to
write is in the wrong layer.

---

## 6. Rewrite or fix?

**R9 — Do not rewrite the suite; fix the layer that is missing.** The research is explicit that
rewriting tests while the product is still moving destroys the only record of what was believed true.

Our position: the product is still moving, so a rewrite is wrong. What is needed instead is
**targeted layer construction** — for each empty row in §2, add that layer for the modules that
matter, and leave the 4564 existing tests as the L1/L2 base they mostly are.

The rewrite question becomes live only when a module's layer coverage is wrong *in kind*, not merely
absent.

---

## 7. Ordering, given what we know

1. **L5 exists at all**, for one dependency (`ArrayRedis` vs real Redis). It is the cheapest change
   that closes the row that hid NEW-1, and it needs no credentials for Redis.
2. **R5** — build double fixtures through the production factory, so drift is impossible by
   construction.
3. **L3 cassettes** for the Telegram responses we most mishandle (entities, `file_id`, FloodWait).
4. **R1 enforced mechanically** — a runner rule that fails the commit lane if a network call appears.
5. Only then revisit speed. The speed work in `testing-standards.md` is not wasted — it is simply
   **downstream** of this document.

### 7.1 The speed block is RESOLVED — and it was never really blocked

An earlier revision recorded priority #1 of `testing-standards.md` as *blocked* by after-commit
`UpdateStored` dispatch: transaction-scoped isolation rolled back rows whose events had already
fired, breaking 126 of 557 Ingest tests. The block was a **wrong search, not a real constraint** —
Laravel ships the answer, and its own documentation states it
([laravel.com/docs/11.x/database-testing](https://laravel.com/docs/11.x/database-testing)):

| trait | mechanism | cost |
| --- | --- | --- |
| `RefreshDatabase` | one transaction per test; **does not migrate if the schema is up to date** | fast, **but events that dispatch `afterCommit` are rolled back with the row** |
| `DatabaseMigrations` | migrate down + up per test | *"significantly slower"* |
| `DatabaseTruncation` | migrate once, **truncate between tests** | isolation by deletion, **no enclosing transaction** — after-commit events fire and persist |

`DatabaseTruncation` is the isolation model that satisfies both constraints at once. **The lesson is
not the trait, it is the rule: a blocked item must be re-searched against the framework's own
vocabulary before it is recorded as blocked.** Three failed searches would have gone looking.

## 8. The smell vocabulary — name it or you cannot review it

`docs/standards/` previously had no word for "this is a bad test", so review was taste. The
canonical vocabulary is Meszaros's, on the book's own companion site: **15 base smells (Code 5,
Behavior 6, Project 4) + 7 aliases + 49 named causes = 74 rows**
([xunitpatterns.com](http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html)).

### 8.1 The three that are dangerous here, and why

1. **`Overspecified Software` → `Fragile Test`.** Here the specification belongs to a third party on
   *their* release schedule, so `Interface Sensitivity` and `Context Sensitivity` are near-guaranteed
   and are **not fixable on our side**. Assert the committed row key, the bytes, the RPC error class —
   never the internal call sequence.
2. **`Fake Object` drift — the only smell that is invisible.** A permissive fake yields a fully green
   suite proving nothing. A green fast lane with no contract lane *is* `Neverfail Test` →
   `Production Bugs`. This is why §3's honest-double rule and the L5 differential lane are one
   mechanism, not two.
3. **`Slow Tests` — upstream of everything.** Meszaros's chain is `Slow Tests → Infrequently Run
   Tests → Production Bugs`. Its causes here (`Slow Component Usage`, `Asynchronous Test`) are the
   *default shape* of this suite, not an accident of it. The operator's instinct that repeated slow
   tests do not let progress advance is this chain, named.

Plus one Meszaros's 2007 catalogue predates, from Google
([Change-Detector Tests Considered Harmful](https://testing.googleblog.com/2015/01/testing-on-toilet-change-detector-tests.html)):
a change-detector test *"provide[s] negative value… should be re-written or deleted."* Asserting only
that output equals the input unchanged proves nothing and pins the implementation.

### 8.2 Myths this sweep killed — recorded so nobody re-cites them

| claim | verdict |
| --- | --- |
| "Christian Schenz's test-smell list" | **no primary source** — `schenk.io` is a squatted parked domain; no such list is cited anywhere |
| "Fowler's Test Smells entry" | **does not exist** — 4 probes, 4× 404 on martinfowler.com |
| "Google's 12-name Test Smells list" | **no primary source**; the URL now serves the blog home |
| Test Data Builder / Expected Exception / Ignore Test / Lazy Test / Golden Master / Snapshot | **404 on xunitpatterns.com**, absent from its 288-name catalogue → UNSOURCED |

## 9. The craft of one test

Template
([PHPUnit 13.4](https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html), AssertJ soft
assertions, Gherkin
[Background](https://cucumber.io/docs/gherkin/reference/)):

```php
public function it_switches_the_active_account_to_the_target(): void
{
    // Arrange — fresh, minimal, ONLY what the assertion depends on
    $manager = $this->fake();
    $target  = Account::factory()->make(['id' => 7]);

    // Act — exactly one act; a second act is a second test
    $active = $manager->switchTo($target);

    // Assert — the outcome as a whole, so the failure carries the diagnosis
    $this->assertSame(
        ['account_id' => 7, 'switched_at' => $active->switchedAt],
        $active->toArray()
    );
}
```

Three rules that most improve a weak test:

1. **The name is a sentence, and the assertion carries the diagnosis.** PHPUnit: *"assert the data
   structure as a whole using a single assertion… shows all values that differ, not just the first
   one."* A red test must **localize** a defect, not merely detect it.
2. **One act per test — split on structure, not on assertion count.** PHPUnit: *"Do not use a data
   provider when: the cases require different assertions or a different structure."* Nobody credible
   says "one assertion"; everyone says **one behaviour**. (Meszaros, `Assertion Roulette`.)
3. **Arrange only what the assertion depends on.** Pass only attributes that *affect the outcome* —
   if deleting one leaves the test green, it was never part of the behaviour being tested.

## 10. What actually proves the tests work

Coverage is not evidence of testing. Three disciplines do real work, and **one of them would not
have caught our shipped rtrim defect** — which is the point of knowing them.

| discipline | verdict for the rtrim defect (`messageEntityPre` length included trailing whitespace) |
| --- | --- |
| **Mutation testing** (Infection, the PHP tool) | **NO, not on its own.** A `FunctionCallRemoval` mutant on `rtrim(...)` *is* the buggy code and is very likely generated — but it **survives** unless the suite already asserts on trailing whitespace. Mutation testing audits assertion *strength*; it cannot create the missing assertion. |
| **Property-based testing** (Hypothesis) | **YES**, and with shrinking it hands you the counterexample. The property: for all generated text and all entities produced from it, `rtrim(substr_utf16(text, e.offset, e.length)) === substr_utf16(text, e.offset, e.length)` — no produced entity's slice ends in whitespace. |
| **TDD** | **Not after the fact.** Beck's discipline constrains the *order of writing*; it cannot repair a suite that already shipped green. |

### 10.1 The oracle rule — why our own defect was possible

The property above is only worth writing if its oracle is **independent**. Beck's named mistake is
*copying computed values*: when a test recomputes an expected result with the same production
primitive it is checking, a bug in that primitive passes silently. That is exactly how a UTF-16
offset defect hides.

- the generator must yield **trailing whitespace** *and* **astral-plane characters**, because that is
  the code-point vs code-unit trap that UTF-16 arithmetic actually fails on;
- the oracle must be a **structurally different computation**, not merely a different function name.

> #### ⛔ CORRECTION (measured 2026-10-17) — the obvious oracle is broken
>
> An earlier revision of this section prescribed `mb_strlen($s, 'UTF-16')`. **It does not convert.**
> It reinterprets the *same UTF-8 bytes* as UTF-16 and returns `ceil(strlen / 2)`:
>
> ```php
> mb_strlen('abc',           'UTF-16') === 2   // must be 3
> mb_strlen('hi 👍 there', 'UTF-16') === 7   // must be 11
> mb_substr('hi 👍 there', 0, 7, 'UTF-16')  → "hi " + U+FFFD
> ```
>
> `UTF-16LE` / `UTF-16BE` misbehave identically. An oracle built on it **launders a broken parser
> into green** — a worse outcome than the tautology it replaced. The working oracle walks code
> points via `mb_str_split` / `mb_ord` and applies the UTF-16 width rule **by hand**, which is
> structurally unlike production's `mb_convert_encoding` + `strlen()/2`. It is pinned against
> hand-computed ground truth so it cannot rot back into a copy of the code under test.
>
> **The rule this earns: `INDEPENDENT` means structurally independent. Two different function names
> over the same computation is the tautology wearing a disguise.** The proof is mutation: with
> `getUtf16Length()` deliberately mutated to count UTF-8 bytes, the new test failed 4 of 6 while the
> pre-existing suite stayed **3/3 green**. Independence is a property you demonstrate, not one you
> assert.

### 10.2 Defensible vs indefensible metrics

Line coverage is a bad target (Marick, *How to Misuse Code Coverage*; PIT: *"coverage does **not**
check that your tests are able to **detect faults**"*). Defensible: **mutation score** (assertion
strength), **branch coverage**, and **assertion density** — used as a *smell trigger*, never as a
target.

> #### ⛔ CORRECTION (measured 2026-10-17) — the density number was sampled, not measured
>
> An earlier revision recorded `tests/Handler` at **1.7** assertions per test method and named it the
> weakest area. **That number does not reproduce.** A full audit of all 185 methods measured
> **2.07** (382 assertions / 185 methods), and the weakest files are elsewhere:
> `Keyboard/CallbackDataTest.php` at 1.19 and `HandlerMatcherTest.php` at 1.17. The claim came from a
> four-files-per-area spot check — a sample presented as a measurement, which is precisely the
> `Neverfail Test` shape this document warns about, applied to a *number*.
>
> The real finding is the **shape**, not the count: 2.07 is reached by many narrow assertions — 51
> methods carry three or more, the worst carries nine — which is §9 rule 1 **inverted**, because a
> failure then names only the first of them. The same audit found **10 `Neverfail Test` assertions
> across 9 methods**, every one an oracle violation. Full table:
> `.brain/evidence/2026-10-17-audit-handler-tests.md`.

## 11. Recorded fixtures are a cache, never a truth

Applies to cassettes, golden files and snapshots alike.

1. **A cassette is a cache of a third party's behaviour.** vcrpy's own remedy for "the API changed"
   is *delete the file and re-record* — never patch the fixture by hand.
2. **Expiry is a scheduled job with an owner and a max age, not a memory.** Ruby VCR re-records *"on
   a configurable regular interval to keep them fresh and current."*
3. **Split record mode by environment.** A developer may record on miss; **CI must hard-fail on
   miss** (Jest `--ci` refuses to store a new snapshot).
4. **A re-recorded cassette diff is reviewed like a code diff.** An unreviewed re-record is a rubber
   stamp — the snapshot failure mode.
5. **Redact at write time, inside the recorder** (`filter_headers`, `before_record_request`
   returning `None` to skip), and close the network by default. Once a credential reaches disk it is
   in git history, which `bin/scan-credentials.php` scans from every ref.

## 12. Ordering, revised by the findings

1. **`DatabaseTruncation` swap** in `tests/Ingest` — removes the dominant cost in a 4,564-method
   suite, and is *already solved* (§7.1).
2. **The independent-oracle property for the entity codec** (§10) — cheap, and it is the one that
   would have caught a shipped defect.
3. **L5 differential** — `ArrayRedis` vs real Redis already exists; extend to the other doubles that
   tests trust.
4. **The 10 `Neverfail Test` assertions** catalogued in
   `.brain/evidence/2026-10-17-audit-handler-tests.md` — each compares a value against itself
   through the same call, e.g. `assertSame($a->updateId(), $b->updateId())`, which stays green even
   if `updateId()` ignores `$ts`. Three are named in that report with `file:line`; the worst is
   `tests/Handler/FakeRunningModeTest.php:117`, which asserts a flag the fake increments *upstream*
   of the behaviour it claims to verify.
5. **L3 cassettes** for entities, `file_id`, FloodWait — with §11's expiry discipline from day one.

---

## 13. Sources

Round two — industry detail (91 URLs scraped across four lanes; full corpora, with dead ends and
measured negatives recorded, in `.brain/evidence/`):

- `2026-10-17-research-test-smells.md` — Meszaros' 74-row smell catalogue; the three dangerous here;
  four killed myths.
- `2026-10-17-research-test-craft.md` — AAA/GWT, naming, builders, assertion ladders, data providers.
- `2026-10-17-research-tdd-and-effectiveness.md` — TDD depth, Infection/PIT/Stryker, Hypothesis,
  the coverage critique; the "would it have caught it" table.
- `2026-10-17-research-test-data-and-fixtures.md` — data strategy table, snapshot rubber-stamping,
  cassette lifecycle, `DatabaseTruncation`.

Round one:

- `martinfowler.com/bliki/ContractTest.html` — the core finding, aimed at exactly this pathology.
- `docs.pact.io/getting_started/what_is_pact_good_for` — consumer-driven contracts, **and the
  explicit exclusion list** proving they do *not* apply to a public unowned API like Telegram's. That
  exclusion is why this repo needs a *differential* lane rather than Pact.
- `alistair.cockburn.us/hexagonal-architecture` — seam placement and the four-step build order.
- `martinfowler.com/articles/practical-test-pyramid.html` — cost framing; *"test for observable
  behaviour instead"*.
- `testing.googleblog.com/2010/12/test-sizes` — Test Sizes: layers exist to be *policed*.
- `martinfowler.com/bliki/LegacySeam.html` — seam cost, and when not to add one.
- Full corpus with dead ends recorded: `.brain/evidence/2026-10-17-research-testing-discipline.md`
  (19 sources, 47 KB).