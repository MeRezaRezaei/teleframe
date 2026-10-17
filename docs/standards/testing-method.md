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
   **downstream** of this document, and its own priority #1 (transaction isolation) is *blocked* by
   after-commit event dispatch until someone decides how those two coexist.

---

## 8. Sources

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