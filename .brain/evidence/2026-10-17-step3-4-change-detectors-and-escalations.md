# Steps 3 and 4 — change-detectors and the escalation — Teleframe

Run 2026-10-17. Consequence of `brain-test-smells` steps 0→2, which are recorded in
`2026-10-17-step0-kill-the-lies.md` and the step-2 commit.

The operator authorised a full test rewrite "if the audit proves it necessary". **This
is the audit result on those two steps, and it says a rewrite is not warranted.**

## Step 3 — change-detectors: LOW risk, and that is a real result

**Corpus position.** A Change-Detector Test breaks in response to any production
change *without verifying correct behaviour of either the original or the modified
code*. Recognition test: **a correct and an incorrect program are equally likely to
pass it.** Dispositions are *re-written* or *deleted* — **maintaining one is the one
option the corpus does not offer.** So this step needed care: the disposition is
destructive, and a wrong reading would have deleted good tests.

**Measured.** 2 test methods suite-wide assert on interactions, and neither has zero
result assertions. The single interaction-heavy candidate is
`tests/Laravel/Http/Dashboard/TelegramLoginFlowTest::test_unique_label_deduplication`
(3 interaction / 2 result).

**Corroborated against the repo's actual mocking vocabulary** — done because a narrow
count has misled this session three times already:

| pattern | uses in tests/ |
|---|---|
| `shouldReceive` | 6 |
| `createMock` | 2 |
| `Mockery::mock` | 1 |
| `->once()` | 3 |
| `shouldHaveReceived` | 0 |
| `getMockBuilder` | 0 |
| `spy(` | 0 |

Mockery is a declared dependency and is used, but barely. The suite's isolation comes
from **12 hand-written fakes that record state**, and tests assert *outcomes against
the recorded state* rather than calls made.

**Verdict: low risk. Do not spend the remaining budget here.** The one known offender
from the earlier Handler audit — `FakeRunningModeTest.php:117` asserting a flag the
fake increments *upstream* of the behaviour it claims to verify — was already
remediated in the step-0 wave.

## Step 4 — the escalations: CLEAN

These are the findings a reviewer cannot repair inside a test file, so they were the
highest-value thing left to check.

**Test Logic in Production — NONE.**
No `if (testing)`, `isTest`, `underTest`, `TEST_MODE`, `FTO_`, `#ifdef TESTING`,
`@codeCoverageIgnore`, `forTest`, `testOnly` anywhere in `src/`.

This is a genuinely good property for this codebase, and it is *not* accidental: the
repo guards a production enumerator with a discriminator test
(`tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php` reports
`guard=exists+subclass_of(...) DISCRIMINATING files=250 admitted=246 rejected=4`),
i.e. production code written defensively for correctness — **without** a test-only
branch. Those are different disciplines and only one of them is usually present.

**Equality Pollution — NONE.** No `equals()`, `compareTo()` or `__toString()` in
`src/` written to satisfy a test.

**Hard-to-Test Code — effectively none.** All of `src/` contains **two** mutable
static properties:

- `src/Teleframe/Bus/IngestConsumer.php:153` — `private static int $instanceCounter`
- `src/Teleframe/Handler/HandlerRegistry.php:24` — `private static ?self $instance`

The second is the singleton behind the order-dependent test closed in step 1. It has
a `reset()` test seam and 12 call sites already use it. The first is an int counter.
Neither is a service locator or a global registry in the smell sense.

## What this means for the rewrite question

The operator's standing authorisation was: audit, and rewrite **if the audit proves it
necessary**. The audit found, across steps 0–4:

| what | count | state |
|---|---|---|
| padded assertions (`addToAssertionCount`, `assertTrue(true)`) | 20 | **0** |
| assertion-free tests | 3 real (1 false-positive scan) | **0** |
| order-dependent tests | 1 | **fixed** |
| Production Logic in Test | 1 (digest recomputed from the SUT's own formula) | **fixed** |
| Change-Detector Tests | 1 candidate | low risk, not worth the destructive disposition |
| Test Logic in Production | 0 | — |
| Equality Pollution | 0 | — |

**Nothing here justifies a rewrite.** A rewrite would discard the one asset this suite
demonstrably has — outcome-oriented assertions over recorded fakes — to fix a class of
defect that measures in the low tens, all now closed. That is the trade the corpus
warns about when it says *High Test Maintenance Cost "will only get worse ... when we
have twice as many tests."*

The honest remaining risk is **not** in any of these five steps. It is that **no
mutation score has ever been measured for this repo**, which is `brain-test-proof`'s
question, and the CI gate that would run one has never been green. Steps 0–4 say the
suite is well-shaped; they cannot say how much of the production code it actually
covers.

## NOT IN CORPUS

Recorded so these findings are not attributed to pattern names the corpus cannot
support: **Test Data Builder**, **Lazy Test**, **Self Shunt**, **Divergent Change**,
**Long Setup**, **Uncommunicative Name** and **Silent Fallback** are all named with
dead captures. Where a step-2/3/4 judgement needed one of those, it was argued from
the behaviour under its real name. `xunitpatterns.com` is unreachable by both fetch
engines, which is why the catalogue came from its archive.