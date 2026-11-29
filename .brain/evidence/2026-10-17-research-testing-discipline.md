# How to test a package whose boundary is someone else's protocol

**Date:** 2026-10-17 · **Class under study:** `merezarezaei/teleframe` — a PHP/Laravel **package** (library/SDK)
whose entire external boundary is Telegram MTProto / Bot API over TCP+TLS.

**The question that produced this file (operator's correction, verbatim):**

> its not knwoing how to make tests for apps in gneral ... what you should do is solving the silent
> problem and then if needed write the full tests again or fix the current ones

So: *speed is the symptom, the cause is upstream.* The symptom is a suite that stalls and therefore never
runs. The cause is that the usual single-lane answer ("write tests for the app") does not exist for a package
whose dependency **cannot be called at all** in a unit test. There is no local MySQL to spin up. There is no
"service" to start. The dependency is a foreign wire protocol run by someone else, on someone else's schedule.

---

## 0. THE FINDING, stated first

The literature's answer is **not** "write a different kind of test". It is **split the suite into lanes that run
on different rhythms**, and give each lane exactly one job:

| Lane | Rhythm | Dependency called? |
| --- | --- | --- |
| The code lanes (unit / codec / fake-transport / replay) | every commit, seconds–minutes, zero credentials | **No** |
| The **contract lane** — same calls, run against the double *and* against the real service | **once a day, separately** | Yes, opt-in, with credentials |

The single most load-bearing sentence found in this research is Fowler's, on the exact pathology:

> "A good way to deal with this is to continue to run your own tests against the double, but **in addition to
> periodically run a separate set of contract tests**. These check that all the calls against your test doubles
> return the same results as a call to the external service would. A failure in any of these contract tests
> implies you need to update your test doubles, and probably your code to take into account the service
> contract change. **These tests need not be run as part of your regular deployment pipeline. Your regular
> pipeline is based on the rhythm of changes to your code, but these tests need to be based on the rhythm of
> changes to the external service.** Often running just once a day is plenty."
> — <https://martinfowler.com/bliki/ContractTest.html> (12 January 2011)

**The silent problem is the missing lane, not the missing tests.** A suite that "is slow" for a package like this
is usually a suite that has collapsed both lanes into one: the fast lane is contaminated by the network, and the
slow lane is missing entirely, so nothing anywhere actually proves the fake is still true. Split the lanes first.
Only then decide, per lane, whether the fix is to repair existing tests or write new ones.

Two second-order findings that shape everything below:

1. **Consumer-driven contracts (Pact) do not apply here, and their own docs say so.** Pact's stated precondition is
   "You (or your team/organisation/partner organisation) **control the development of both** the consumer and the
   provider"; its stated anti-applications are "Testing APIs where the consumers cannot be individually identified
   (eg. public APIs)" and "Testing APIs where the team maintaining the other side of the integration will not also
   be using Pact". Robinson's own paper bounds the pattern to "an environment in which providers can exert some
   influence over how consumers establish contracts with them". Telegram is none of these. What survives is
   **provider-driven** contract testing and Fowler's periodic differential lane. See §4 and §5.
2. **The pyramid is a cost argument, not a headcount argument.** "Stick to the pyramid shape to come up with a
   healthy, fast and maintainable test suite: Write *lots* of small and fast *unit tests*. Write *some* more
   coarse-grained tests and *very few* high-level tests" — <https://martinfowler.com/articles/practical-test-pyramid.html>.
   Its unit is *feedback time*. If a lane cannot be made cheap it is not allowed to sit in the commit pipeline; it
   moves down-market to the daily lane, where its cost is budgeted against the upstream's change rate.

---

## 1. THE DISCIPLINE — a layered scheme for a package on an external-protocol boundary

Every layer below is defined by the same five questions, because a layer that cannot answer "what does it *not*
prove" is not a layer, it is a wish.

### L0 — Byte/codec conformance + property-based & metamorphic invariants

- **Proves:** the TL tokenizer/encoder/decoder round-trips; padding/length-prefix framing is correct; a decoder never
  reads past a buffer; `msg_id`/length arithmetic is right; signed/unsigned int widths do not wrap. This is the
  layer where **auth keys, message framing and entity offsets** are decided.
- **Cannot prove:** anything about Telegram's willingness to accept the bytes.
- **How it is built:** write the *property*, not the example — "encode(decode(b)) === b for all b a serializer
  accepts", "no decode throws for a truncated prefix of a valid message", "reordering batch items does not change
  per-item msg_id determinism". Property-based testing exists precisely for this: "you write tests which should pass
  for **all inputs in whatever range you describe**, and let Hypothesis randomly choose which of those inputs to
  check — including edge cases you might not have thought about" —
  <https://hypothesis.readthedocs.io/en/latest/>. Where correctness is a *sequence* rather than a *value* (pts/qts,
  DC migration, offset cursors), stateful testing is the right instrument: "Hypothesis instead tries to generate not
  just data but **entire tests**. You specify a number of primitive actions that can be combined together, and then
  Hypothesis will try to find **sequences of those actions that result in a failure**" —
  <https://hypothesis.readthedocs.io/en/latest/stateful.html>. Where there is no oracle at all but an invariant
  exists, use metamorphic relations: "Metamorphic testing is designed to handle **unclear or missing test oracles**.
  Metamorphic relations rely on transformations over source test cases and exploit invariants" —
  <https://arxiv.org/abs/2407.18756>.
- **Cost:** milliseconds to seconds. No credentials, no containers, no network. Cheapest lane in the repo.
- **Bug class it catches that nothing else does:** off-by-one in a length prefix, a sign-extension bug, a decoder
  that silently accepts malformed input, a msg_id collision in a batch. These are invisible to any test that
  asserts on a *decoded* value, because the decoder and the assertion share the same wrong assumption.

### L1 — Pure unit ("small") — logic strictly above the seam

- **Proves:** the behaviour that does not require the boundary at all — sequence-number arithmetic, retry/backoff
  policy, FloodWait accounting, quota policy, routing-rule matching, entity-offset bookkeeping, config resolution.
- **Cannot prove:** that any of it was wired to a real transport; that the arguments it builds survive the wire.
- **How it is built:** Fowler's own framing — "your unit tests make sure that a certain unit (*your subject under
  test*) of your codebase works as intended… they should ensure that all your non-trivial code paths are tested
  (including happy path and edge cases). At the same time they shouldn't be tied to your implementation too closely.
  … **Test for observable behaviour instead**" — <https://martinfowler.com/articles/practical-test-pyramid.html>.
  Keyed in on public interface only.
- **Cost:** thousands of tests "within a few minutes on a decent machine" — same source.
- **Bug class:** ordinary logic defects — off-by-one in a cursor, wrong precedence in a filter, a policy inverted.

### L2 — Seam-level: the real client driven against a **fake transport** (sociable)

- **Proves:** the wiring between layers — that the object under test actually calls the port, encodes correctly,
  consumes replies, and reacts to protocol errors (`DcMigrationException`, auth-key invalid, FloodWait). This is
  the layer where "the parser is right but nothing ever calls it" dies.
- **Cannot prove:** that the fake's replies resemble Telegram's. See §5 — this is precisely the honesty problem.
- **How it is built:** one interface at the transport seam, injected; a fake implementing it that emits recorded
  frames. Cockburn's ordering is explicit and it is the right order here: build "1. with a FIT test harness driving
  the application and using the mock (in-memory) database substituting for the real database; 2. Adding a GUI to
  the application, still running off the mock database; 3. In integration testing… driving the application against a
  real database containing test data; 4. In real use" — <https://alistair.cockburn.us/hexagonal-architecture/>.
- **Cost:** seconds. Deterministic; same guarantees VCR claims for replay — "the test will continue to pass, even if
  you are offline, or iana.org goes down for maintenance" — <https://vcrpy.readthedocs.io/en/latest/index.html>.
- **Bug class:** integration defects at the boundary that unit tests structurally cannot see; missing wiring;
  wrong exception mapped to wrong recovery path.

### L3 — Recorded-fixture conformance ("cassettes")

- **Proves:** the library still handles **byte sequences Telegram actually emitted**, including the ones nobody
  thought to write a fake for. This is the layer that catches real-world response shapes, error text and field
  orderings.
- **Cannot prove:** that today's Telegram does not emit something new. A cassette is a snapshot of a past.
- **How it is built:** record once, replay forever; VCR's contract — "The first time you run code that is inside a
  VCR.py context manager… VCR.py records all HTTP interactions… This flat file is called a cassette. When the
  relevant piece of the code is executed again, VCR.py will read the serialized requests and responses… and
  intercept any HTTP requests that it recognizes" — <https://vcrpy.readthedocs.io/en/latest/index.html>. For
  MTProto the cassette unit is the **frame**, not the HTTP request: record the transport's byte stream.
- **Cost:** fast and deterministic; disk + the discipline of not letting them rot.
- **Bug class:** "Telegram sent a shape we never modelled" — the class that hand-written fakes structurally
  cannot catch, because you only ever hand-write the shape you already knew about.

### L4 — Provider-driven **schema** conformance (our code vs *their published schema*)

- **Proves:** that our method registry, codec and generated models agree with the upstream **specification
  artifact** — the `.tl` sources. This is *not* Pact's consumer-driven variety; it is exactly what Pact calls
  provider contract testing: "a technique for ensuring **a provider's actual behaviour conforms to its documented
  contract** (for example, an OpenAPI document). This type of contract testing helps avoid integration failures by
  ensuring the provider code and documentation are in sync with each other." — <https://docs.pact.io/>. Against a
  foreign API this is the highest-value *offline* proof available, because the schema is a real artifact that
  changes on a published cadence. It also carries the honest limit Pact states for that variety: "On its own,
  however, it does not provide any test based assurance that the consumers are calling the provider in the correct
  manner, or that the provider can meet all its consumers' expectations, and hence, **it is not as effective in
  preventing integration bugs**" — same source.
- **Cannot prove:** that the published schema matches the deployed servers. Schemas drift from implementations.
- **How it is built:** diff the pinned upstream schema against the local registry on every build; fail on drift;
  regenerate; assert idempotence.
- **Cost:** seconds. No credentials.
- **Bug class:** method/type drift between the catalog and the wire — the "we support a method that no longer
  exists / we are missing one that does" class. Caught offline, without asking anyone's permission.

### L5 — **The contract lane: differential verification, double vs real** (opt-in, credentials)

- **Proves:** that the doubles are still true. Fowler's bliki is the whole discipline and it is aimed at exactly our
  situation — "One of the most common cases of using a TestDouble is when you are communicating with an external
  service. Typically such services are being maintained by a different team, they may be subject to slow, and
  unreliable networks, and maybe unreliable themselves. That's why a test double is handy, **it stops your own tests
  from being slow and unreliable. But testing against a double always raises the question of whether the double is
  indeed an accurate representation of the external service, and what happens if the external service changes its
  contract?**" — <https://martinfowler.com/bliki/ContractTest.html>.
- **Cannot prove:** that the contract did not change between yesterday's run and today's. It is a sampled canary,
  not a guarantee.
- **How it is built:** the *same* interaction code, run twice — once against the recorded/faked boundary, once
  against the real wire — comparing results. Pact names the mechanism: "check that **all the calls to your test
  doubles return the same results** as a call to the real application would" — <https://docs.pact.io/>; Fowler
  phrases it identically against an external service. For a third-party API there is no mock-provider broker to
  stand in, so this is a **scheduled, credential-gated job on its own cadence**, not a PR gate. Telegram-specific
  rules: use a dedicated test account, never a user's session string, and treat rate limits as expected output.
- **Cost:** minutes, non-deterministic, needs secrets. **Therefore: not in the commit pipeline.**
- **Bug class:** every "the fake drifted" bug, plus upstream API changes, plus revoked assumptions.

### L6 — Live end-to-end (a handful of journeys)

- **Proves:** that the whole thing works for a real user against a real server — the only layer that answers
  "does it work *for them*".
- **Cannot prove:** anything about the 99% of paths it does not walk.
- **How it is built:** very few, chosen as *core journeys*: "Think about the high-value interactions users will
  have with your application… As long as this journey still works you shouldn't be in too much trouble… Everything
  more than that will likely be more painful than helpful." — <https://martinfowler.com/articles/practical-test-pyramid.html>.
  It also warns of the cost honestly: "They are notoriously flaky and often fail for unexpected and unforeseeable
  reasons. Quite often their failure is a false positive." Same source.
- **Cost:** highest, flakiest, slowest.
- **Bug class:** everything that only exists once the pieces are assembled; auth-key lifecycle; DC migration under
  real load; media/`file_id` lifetime.

### The cost argument, stated as an allocation rule

The pyramid's shape is a *budget*, and for this repo the budget is the commit pipeline. Key points with sources:

- E2E "require a lot of maintenance and run pretty slowly… **Due to their high maintenance cost you should aim to
  reduce the number of end-to-end tests to a bare minimum**" and "High maintenance effort and lots of false positives
  will slow you down and cause you to **lose trust in your tests**" —
  <https://martinfowler.com/articles/practical-test-pyramid.html>. Losing trust is the terminal failure; a lane that
  cries wolf is worse than a missing lane.
- A test layer is only a *layer* if it is **mechanically policed**, not merely conventional. Google's Test Sizes
  post makes the constraints an enforced table — Small: *Network access: No, File system access: No, Multiple
  threads: No, Sleep statements: No, Time limit: 60 seconds*; Medium: *localhost only, 300 s*; Large: *Yes, Yes, 900+* —
  and states the reason: "The major advantage that these test definitions have is that **it's possible to get the
  tests to police these limits**… it's a breeze to collect all the tests of a particular size into a test suite" —
  <https://testing.googleblog.com/2010/12/test-sizes.html>. Add isolation: tests "can be run in any order (they
  frequently are!)… which means that tests need high isolation — **you can't rely on some other test leaving data
  behind**". Same source.
- **Do not blast the upstream.** "If there's no way to run a third-party service locally you should opt for running a
  dedicated test instance and point at this test instance when running your integration tests. **Avoid integrating
  with the real production system in your automated tests. Blasting thousands of test requests against a production
  system is a surefire way to get people angry** because you're cluttering their logs (in the best case) or even
  DoS'ing their service (in the worst case)" — <https://martinfowler.com/articles/practical-test-pyramid.html>.

### Which layer catches which bug class — the audit table

| Bug class | L0 codec | L1 unit | L2 fake-transport | L3 cassettes | L4 schema | L5 contract lane | L6 e2e |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Length/offset/framing arithmetic | **●** | ◐ | ◐ | | | | |
| Sign/width wraparound | **●** | ◐ | | | | | |
| pts/qts, cursor, DC-migration state machine | **●** | ● | ● | ◐ | | ◐ | ◐ |
| Handler/routing/dispatcher logic | | **●** | ● | ◐ | | | ◐ |
| Policy wrong (FloodWait/quota/retry) | | **●** | ● | ◐ | | | ◐ |
| Not wired to the boundary at all | | ○ | **●** | ◐ | | | ● |
| Unmodelled real response shape | | | ○ | **●** | | ◐ | ◐ |
| Method/type drift vs upstream schema | | | | | **●** | ◐ | |
| **The fake diverged from the real API** | | | | ○ | ○ | **●** | ◐ |
| Upstream changed without notice | | | | ○ | ◐ | **●** | ◐ |
| auth-key / session / `file_id` real lifetime | | | ○ | ◐ | | ◐ | **●** |
| Wrong error code mapped to wrong recovery | | | ● | ● | ◐ | ◐ | ◐ |

**●** = primary catcher · **◐** = contributes · **○** = cannot see it. The two rows in bold under L5 are the reason the
lane exists: **nothing else in the repository can detect that the test doubles have become fiction.**

---

## 2. FALSIFIABLE RULES — the auditable checklist

Each rule is written so that a reviewer can point at a file and say pass/fail. `→` gives the reason and the source.

**R1 — Layer membership is declared, and layers are enforced by the runner, not by convention.**
Every test declares its size/layer, and the suite mechanically refuses network access, filesystem access, sleep and
multi-threading in the fast layers.
→ A layer boundary that is only conventional drifts on the first hotfix. Google's table exists to be *policed*:
<https://testing.googleblog.com/2010/12/test-sizes.html>.

**R2 — The commit pipeline never touches the network.**
Falsifier: run the fast suite with networking denied; it must still be green.
→ Test doubles exist precisely to keep tests fast and reliable when the external service is slow, unreliable and
maintained by another team: <https://martinfowler.com/bliki/ContractTest.html>.

**R3 — A separate contract lane exists, is credential-gated, opt-in, and runs on the *upstream's* rhythm (daily),
not on the commit rhythm.**
Falsifier: point to the job that compares double-vs-real. If there is none, the whole suite is unverified.
→ "These tests need not be run as part of your regular deployment pipeline. Your regular pipeline is based on the
rhythm of changes to your code, but these tests need to be based on the rhythm of changes to the external service.
Often running just once a day is plenty." <https://martinfowler.com/bliki/ContractTest.html>

**R4 — Every fake is required to pass the same assertions as the real thing, in the contract lane.**
Falsifier: the contract lane reuses the *same* interaction code against both the double and the live boundary.
→ "check that all the calls to your test doubles return the same results as a call to the real application would"
— <https://docs.pact.io/>; identical wording against an external service at
<https://martinfowler.com/bliki/ContractTest.html>.

**R5 — A fake is a specification, so it is reviewed as one, and a fake's expectations may not exceed the
verified contract.**
Falsifier: a test asserts an interaction the real API was never observed to perform.
→ Fowler on mocks: "Mocks are pre-programmed with expectations which **form a specification of the calls they are
expected to receive**" — <https://martinfowler.com/bliki/TestDouble.html>. A mock's expectation is a claim about the
outside world; unsourced claims are how doubles become fiction.

**R6 — Recorded fixtures are recorded, never hand-authored, and are re-recordable on demand.**
Falsifier: a "recorded" response that a human typed.
→ VCR's cassette discipline, including the intended remedy when upstream changes: "If the server you are testing
against ever changes its API, all you need to do is delete your existing cassette files, and run your tests again"
— <https://vcrpy.readthedocs.io/en/latest/index.html>.

**R7 — Fixture expiry is a mode, not a hope.**
Falsifier: the harness supports a "re-record everything" mode and a "make no live calls at all" mode.
→ VCR ships exactly these: `all` — "Never replay previously recorded interactions. This can be temporarily used to
force VCR to re-record a cassette (**i.e. to ensure the responses are not out of date**)"; `none` — "Cause an error
to be raised for any new requests… **guarantees that no new HTTP requests will be made**" —
<https://vcrpy.readthedocs.io/en/latest/usage.html>.

**R8 — The protocol/schema version the library asserts against is pinned in one place and drift fails the build.**
→ Robinson's contract model requires contracts to be "stable and immutable for a bounded period" and uses
"some form of versioning to differentiate differently bounded instances of the contract" —
<https://martinfowler.com/articles/consumerDrivenContracts.html>. Rolling, date-named versions plus automatic
per-caller pinning is how the best-run public API of this shape manages it: "At Stripe, we implement versioning with
rolling versions that are named with the date they're released… **The first time a user makes an API request, their
account is automatically pinned to the most recent version available**, and from then on, every API call they make is
assigned that version implicitly" — <https://stripe.com/blog/api-versioning>.

**R9 — Every codec/parser carries at least one property test, and every sequence-numbered state machine carries
one state-machine/property test.**
Falsifier: a TL encode/decode pair or a pts/qts/DC-migration path with only hand-picked examples.
→ Properties are for "all inputs in whatever range you describe… including edge cases you might not have thought
about" (<https://hypothesis.readthedocs.io/en/latest/>); sequences need generated *tests*, not just data: "Hypothesis
instead tries to generate not just data but entire tests… will try to find sequences of those actions that result in a
failure" (<https://hypothesis.readthedocs.io/en/latest/stateful.html>). Metamorphic relations cover the no-oracle case
(<https://arxiv.org/abs/2407.18756>).

**R10 — Where no oracle exists, name the invariant explicitly.**
→ "Metamorphic testing is designed to handle unclear or missing test oracles. Metamorphic relations rely on
transformations over source test cases and **exploit invariants**" — <https://arxiv.org/abs/2407.18756>. The evidence
that this finds real defects is not theoretical: one in-use application "uncovered **8 issues not known before**"
and mutation testing showed "**65.9%** of the bugs were caught through the relations" —
<https://arxiv.org/abs/1907.06632>.

**R11 — The end-to-end lane is small, named by journey, and capped.**
Falsifier: more than a handful of e2e tests, or e2e tests that duplicate assertions already made lower down.
→ "you should aim to reduce the number of end-to-end tests to a bare minimum… There's no need to repeat these tests on
a higher level" — <https://martinfowler.com/articles/practical-test-pyramid.html>.

**R12 — No automated test ever targets a shared production upstream.**
→ "Avoid integrating with the real production system in your automated tests" —
<https://martinfowler.com/articles/practical-test-pyramid.html>. For a Telegram client: a dedicated test account, and
rate limits treated as expected output rather than failures.

**R13 — The public seam is an interface at the transport boundary, and it is the *only* injection point that
production code knows about.**
Falsifier: any production class that reaches for a socket, a stream resource or a static singleton *below* the port.
→ Cockburn: "the application is blissfully ignorant of the nature of the things on the other side of the adapters";
the "functional specification of the application… is made against the inner hexagon's interface and not against any
one of the external technologies" — <https://alistair.cockburn.us/hexagonal-architecture/>.

**R14 — Tests assert observable behaviour, not internal structure.**
→ "Tests that are too close to the production code quickly become annoying. As soon as you refactor your production
code… your unit tests will break. This way you lose one big benefit of unit tests: **acting as a safety net for code
changes**" — <https://martinfowler.com/articles/practical-test-pyramid.html>.

**R15 — Tests are order-independent and leave no residue.**
→ "tests can be run in any order (they frequently are!)… tests need high isolation — you can't rely on some other
test leaving data behind" — <https://testing.googleblog.com/2010/12/test-sizes.html>.

**R16 — Consumer-driven Pact contracts are not used against Telegram, and the repo says so in writing.**
→ Pact's own applicability list excludes exactly this case: "Testing APIs where the team maintaining the other side of
the integration will not also be using Pact", "Testing APIs where the consumers cannot be individually identified
(eg. public APIs)" — <https://docs.pact.io/getting_started/what_is_pact_good_for>; and Robinson bounds the pattern to
providers who "can exert some influence over how consumers establish contracts with them" —
<https://martinfowler.com/articles/consumerDrivenContracts.html>.

**R17 — The suite is not rewritten while the product is still moving.**
→ See §6. Rewrite risks are enumerated at <https://en.wikipedia.org/wiki/Rewrite_(programming)> (secondary source,
labeled) and the incremental alternative is documented there.

---

## 3. THE SEAM QUESTION, ANSWERED PROPERLY

**Where the seam belongs.** At the **transport**, once, and only once — below framing/crypto if the frames are what
you want to record, above framing if you want to record decoded objects. Not at "the Telegram client", not at
"the network", not per-method.

The reason is that Cockburn's rule is about *what the specification is written against*: "The functional
specification of the application, perhaps in use cases, is made against the inner hexagon's interface and not
against any one of the external technologies that might be used"
(<https://alistair.cockburn.us/hexagonal-architecture/>). A seam at "the Telegram client" leaves the auth-key
handshake, the DC migration, the `msg_id`/length framing and the pts/qts update loop *outside* the seam — i.e. outside
anything a test can reach. Those are precisely the parts this package exists to get right. A seam at "the socket" is
too low if it hides framing, because then the recorded cassette is an opaque blob and no assertion can be made
about it.

**So the correct seam for this package is: the interface a connected transport exposes to the client layer** —
send a frame, receive a frame, receive a transport-level signal (`DcMigrationException`, `FloodWait`,
auth-key-invalid). Everything above is ordinary code and falls out as L1. The transport itself is tested at L0
(codec/properties) and L3 (recorded frames). The live boundary is reached only by L5/L6.

**Two extra properties of a good seam, both sourced.**

- **A seam is also a probe and a migration handle.** "the most valuable use of seams is that they allow us to
  migrate behavior away from the legacy… A seam might redirect high-value customers to a different shipping
  calculator. Effective legacy displacement is founded on introducing seams into the legacy system, and using them
  to gradually move behavior into a more modern environment." And: "Much of my design advice is about building
  software with appropriately placed seams… **If we write our software with testing in mind, we tend to get a good
  set of seams**" — <https://martinfowler.com/bliki/LegacySeam.html>. For this repo the concrete payoff is
  multi-account: the same port that a fake satisfies in tests is the one a real `EncryptedConnection` satisfies in
  production, and the one an obfuscated2 transport satisfies later.
- **Multiple adapters per port are the design, not a workaround.** "There will typically be multiple adapters for any
  one port, for various technologies that may plug into that port… a mock (in-memory) database, a real database"
(<https://alistair.cockburn.us/hexagonal-architecture/>). Three real adapters already exist in this repo: the
encrypted TCP connection, the obfuscated2 server, and the fake transport dispatcher.

**What it costs to get the seam wrong** — measured, not rhetorical:

| Misplacement | Cost |
| --- | --- |
| Seam above the framing/crypto layer | The whole value of the package becomes untestable; tests degenerate into "did the mock get called" — Fowler's own warning about mocks: their expectations "form a specification" (<https://martinfowler.com/bliki/TestDouble.html>) that specifies nothing real. |
| Seam below framing (a raw socket) | Assertions can only be made on bytes; a recorded cassette is unreviewable; every test becomes a hex-dump comparison. |
| No seam at all | The suite can only be end-to-end, which "require[s] a lot of maintenance and run[s] pretty slowly… notoriously flaky" — <https://martinfowler.com/articles/practical-test-pyramid.html>. **This is the silent problem.** |
| Seam per method (one interface per RPC) | Interface explosion; the shape of the double stops resembling the wire, so drift becomes invisible. |

---

## 4. HONESTY RULES FOR DOUBLES — keeping a fake true to an API you do not control

**H1 — The definition of an honest double is behavioural equivalence, verified differentially.** Not "the fake is
documented". The test is: run the same calls against the double and against the real service, compare. Pact states the
criterion as the definition of contract testing: "check that all the calls to your test doubles return the same
results as a call to the real application would" (<https://docs.pact.io/>). Fowler applies it verbatim to an
*external* service, and adds the consequence: "A failure in any of these contract tests implies you need to update
your test doubles, **and probably your code** to take into account the service contract change"
(<https://martinfowler.com/bliki/ContractTest.html>).

**H2 — A failing contract test is evidence against the double *and* the code. Never fix it by editing the double.**
Falsifier: a diff in the fake that is not accompanied by either (a) a re-record of the cassette or (b) a code change.
→ The failure is the *signal*. Editing the fake to match the new reality is correct and must be accompanied by a
re-record; editing the fake to make the test pass is the failure mode this rule exists to catch
(<https://martinfowler.com/bliki/ContractTest.html>).

**H3 — Prefer recorded over hand-written, always.** The hand-written fake only knows what you already knew; the
recorded cassette knows what the server actually said. Both are legitimate layers (L2 vs L3), but a hand-written
fake may never be the *only* witness for a response shape.
→ <https://vcrpy.readthedocs.io/en/latest/index.html>; and the deliberate separation Fowler prescribes between
"your own tests against the double" and "a separate set of contract tests".

**H4 — Fixtures carry provenance and an expiry.** Every cassette records the upstream version/layer it came from and
the date; the harness can re-record all of them in one command.
→ R8's pinned-version discipline (<https://stripe.com/blog/api-versioning>, <https://martinfowler.com/articles/consumerDrivenContracts.html>)
combined with VCR's `all` mode, documented as being for exactly this: "to ensure the responses are not out of date"
(<https://vcrpy.readthedocs.io/en/latest/usage.html>).

**H5 — Never let the live lane rely on state set up by a previous live call.**
→ Pact, on public APIs specifically: "the only way to set up the right provider state is to use the very API that
you're actually testing, which will make the tests slower and more brittle… **We strongly recommend you do not try
to rely on state set up by previous interactions, as this will inevitably lead to flakey tests** with dependencies
that are hard to reason about." <https://docs.pact.io/getting_started/what_is_pact_good_for>. The constructive
version is already in Pact's model: model each interaction independently and declare preconditions as *provider
states* — "Instead of writing a test that says 'create user 123, then log in', you would write two separate
interactions — one that says 'create user 123', and one with provider state 'user 123 exists' that says 'log in as
user 123'" (<https://docs.pact.io/getting_started/how_pact_works>). A Telegram client has an exact analogue: create
the auth key in one interaction, use it in another, never chain them.

**H6 — A contract lane that is red is a report, not a flake to be retried.** It means the doubles are stale. The
correct output is "the world changed", not "rerun".
→ "High maintenance effort and lots of false positives will slow you down and cause you to lose trust in your tests"
(<https://martinfowler.com/articles/practical-test-pyramid.html>) — the lane that lies is the lane that gets
switched off.

**H7 — Consumer-driven contracts are the wrong tool for this boundary; do not install Pact to fix this.**
Pact's own list of what it is *not* good for includes this case verbatim, and it says why provider verification
becomes slow and brittle for public APIs. Robinson's own applicability statement is the same limit.
→ <https://docs.pact.io/getting_started/what_is_pact_good_for> and
<https://martinfowler.com/articles/consumerDrivenContracts.html>. What *is* worth keeping from the Pact model is
(a) the equivalence definition of a contract, (b) the independent-interaction/provider-state discipline, and (c) the
**provider-driven** variety, which applies directly to our `.tl` schema-vs-implementation check.

---

## 5. TESTING WHAT YOU DO NOT OWN — the upstream changes anyway

The whole problem is asymmetric authority: the contract is "Closed and Complete, Single, **Authoritative**" for the
provider, while your side of it is "Open and Incomplete, Multiple, **Non-authoritative**" — the pattern's
application section limits it to environments where "providers can exert some influence over how consumers establish
contracts with them" (<https://martinfowler.com/articles/consumerDrivenContracts.html>). Against Telegram you have
no influence, so the discipline is **detection, not prevention**:

1. **Pin.** One place declares the upstream version/layer the package asserts against; drift fails the build (R8).
2. **Diff the published artifact offline** (L4) — the schema *is* an artifact that moves on a published cadence, so
   it is the one upstream artifact you can test against without anyone's permission.
3. **Re-record on demand, as a supported operation** (H4, R7).
4. **Canary daily** (L5): the differential lane is the only thing that detects *silent* divergence — upstream
   changing behaviour while the schema stays the same. Its cadence is the upstream's change rate, not ours
   (<https://martinfowler.com/bliki/ContractTest.html>).
5. **Never load provider state through the provider's own API in the automated lane** (H5).
6. **Bound the blast radius**: a dedicated test account, secrets never in the repo, rate limits as expected output
   (R12). The upstream is a shared production system; the same argument that forbids production integration in
   automated tests applies verbatim (<https://martinfowler.com/articles/practical-test-pyramid.html>).

---

## 6. REWRITE-OR-FIX — the discipline, and the specific danger

**The rule: split by lane before deciding. The repair/rewrite decision is per-lane, and it is a different decision
for each lane.** Rewriting a fast, well-understood unit suite is a pure loss. Rewriting a suite that has never
proved anything about the boundary is how you discover — late — that you also lost the only description you had of
the wire.

**Never rewrite a working lane to make it "properly layered".** A green lane has already paid for itself; Fowler's
cost argument is about *feedback*, and a refactor of green tests buys no feedback:
<https://martinfowler.com/articles/practical-test-pyramid.html>.

**Never rewrite across a moving product.** The recorded risk of rewriting: "While developers may initially welcome
the chance to correct historical design mistakes, a rewrite also **discards those parts of the design that work as
required**. A rewrite commits the development team to deliver not just new features, but all those that exist in
the previous code, while potentially **introducing new bugs or regressions of previously fixed bugs**"; and "a rewrite
also interferes with the tracking of unfixed bugs in the old version" — <https://en.wikipedia.org/wiki/Rewrite_(programming)>
*secondary source, used here because the primary (Brooks-era) texts are not reliably scrapeable; the cited
historical case is Netscape/Gecko, where the replacement engine "had developed independently of Navigator and did not
integrate readily with Navigator's code", breaking existing features and delaying release while a competitor
improved incrementally.* For a package on a foreign protocol this is worse than the generic case: the "historical
design decisions" you would discard are *reverse-engineered protocol facts* — entity offsets, layer quirks,
msg_id rules — and they are the knowledge that is not written down anywhere else. Discarding them and re-deriving
them by hand is how a package silently loses correctness.

**The sanctioned alternative is incremental replacement, not total rewrite:** "The incremental rewrite is an
alternative approach, in which developers gradually replace the existing code with calls into a new implementation,
expanding that implementation until it fully replaces the old one. This approach avoids a broad loss of functionality
during the rewrite" — same source. Fowler's framing of the same idea in this codebase's own vocabulary: seams are
how you "migrate behavior away from the legacy… Effective legacy displacement is founded on introducing seams into
the legacy system, and using them to gradually move behavior into a more modern environment" —
<https://martinfowler.com/bliki/LegacySeam.html>.

**Decision rule, in order:**

1. **Is the lane's *purpose* intact?** If the lane exists, tests something it was built to test, and is merely
   awkward → **fix**. Awkwardness is not a defect; cost is the only budget that matters.
2. **Does the lane prove anything?** If a lane's tests pass while the boundary could be entirely fictional, the lane
   is not broken — it is *absent*. Build the missing lane; do not rewrite this one.
3. **Is the lane's premise stale?** If it asserts behaviour the upstream no longer has, that is **not** a rewrite
   trigger either — that is the contract lane's job, and the correct action is to re-record/update, not to rewrite.
4. **Rewrite only when** the tests are coupled to internal structure (R14) *and* the coupling has already cost real
   time, *and* the product is not mid-flight. The last clause is the one teams skip, and it is the one the sources
   warn about.

---

## 7. SOURCE LEDGER — every URL in this file was scraped in this session

| Source | Type | What it is relied on for |
| --- | --- | --- |
| <https://martinfowler.com/bliki/ContractTest.html> | primary (Fowler, 2011) | **The core finding.** External service + test double; periodic differential contract tests; separate rhythm, ~daily; failure ⇒ update doubles *and code*. |
| <https://martinfowler.com/articles/practical-test-pyramid.html> | primary (Köhlboeck/Vancea/Zienkiewicz on martinfowler.com) | Pyramid shape as a cost/budget argument; narrow vs broad integration; contract tests against doubles *and* real; no production integration in automated tests; e2e flaky/expensive/bare minimum; test observable behaviour. |
| <https://martinfowler.com/articles/consumerDrivenContracts.html> | primary (Robinson + Fowler, 2006) | Provider / consumer / consumer-driven contract taxonomy; bounded stability + versioning; **applicability limit**: providers must be able to influence consumers. |
| <https://martinfowler.com/articles/microservices.html> | primary (Fowler & Lewis) | CDC in the build for fast feedback; Tolerant Reader as the complementary strategy for decoupling. |
| <https://docs.pact.io/> | primary (official docs) | Contract testing definition; smoke-alarm analogy; **the double↔real equivalence criterion**; provider-driven contract testing definition *and its stated limit*. |
| <https://docs.pact.io/getting_started/how_pact_works> | primary (official docs) | Pact file generation; provider verification mechanism; provider states; independent interactions (no chained state). |
| <https://docs.pact.io/getting_started/what_is_pact_good_for> | primary (official docs) | **The exclusion list** — public APIs, unidentifiable consumers, uncontrolled data; why public-API provider verification is slow/brittle/flaky. |
| <https://alistair.cockburn.us/hexagonal-architecture/> | primary (Cockburn, HaT tech report 2005.02) | Ports/adapters; application ignorant of outside; spec written against the inner interface; the 4-step build order (harness+mock → GUI+mock → real integration → real use); multiple adapters per port. |
| <https://martinfowler.com/bliki/LegacySeam.html> | primary (Fowler) | Seams as enabling points, probes and migration handles; "write software with testing in mind → good seams". |
| <https://martinfowler.com/bliki/TestDouble.html> | primary (Fowler, on Meszaros's vocabulary) | Dummy/Fake/Stub/Spy/Mock definitions; **"mocks … form a specification of the calls they are expected to receive"**. |
| <https://testing.googleblog.com/2010/12/test-sizes.html> | primary (Google Testing Blog) | Small/Medium/Large table (network access no/localhost/yes; 60/300/900+s); limits must be *policed*; order-independence and isolation. |
| <https://vcrpy.readthedocs.io/en/latest/index.html> | primary (official tool docs) | Cassette record/replay; deterministic offline; the delete-and-re-record remedy when the server's API changes. |
| <https://vcrpy.readthedocs.io/en/latest/usage.html> | primary (official tool docs) | Record modes `once`/`new_episodes`/`none`/`all`; `all` = "ensure the responses are not out of date"; `none` = "guarantees that no new HTTP requests will be made". |
| <https://stripe.com/blog/api-versioning> | primary (vendor engineering blog — Stripe, 2017-08-05) | Rolling date-named versions; first request pins the caller; ~100 backwards-incompatible upgrades without breaking callers. |
| <https://hypothesis.readthedocs.io/en/latest/> | primary (official tool docs) | Property-based definition: all inputs in a described range, edge cases you did not think of. |
| <https://hypothesis.readthedocs.io/en/latest/stateful.html> | primary (official tool docs) | Stateful testing generates *tests*, not just data — finds failing action sequences. |
| <https://arxiv.org/abs/2407.18756> | primary (arXiv abstract) | Metamorphic testing for missing/unclear oracles; relations exploit invariants. |
| <https://arxiv.org/abs/1907.06632> | primary (arXiv abstract) | Empirical: relations uncovered 8 previously unknown issues; caught 65.9% of injected bugs. |
| <https://en.wikipedia.org/wiki/Rewrite_(programming)> | **secondary** — labeled | Rewrite risks (discarding what works, regressions of fixed bugs, loss of bug tracking); Netscape/Gecko; incremental rewrite / strangler alternative. |

### Dead ends — recorded, because a failed lookup is a finding

- `https://martinfowler.com/articles/contractTest.html` — **404, retired.** The content that this URL is famous for
  now lives at <https://martinfowler.com/bliki/ContractTest.html>, which is what this file cites.
- `https://martinfowler.com/articles/mocksArntStubs.html` — **404** (Fowler & Foord "Mocks Aren't Stubs"). The
  canonical claim this file needed survives in <https://martinfowler.com/bliki/TestDouble.html> and is cited from there.
- `https://testing.googleblog.com/2012/07/stability-first.html`, `.../2015/05/stability-second.html`,
  `.../2014/04/fixing-broken-tests.html`, `.../2017/04/where-do-our-unit-tests-live.html` — scrape returned
  navigation chrome only, no article body (also with `?m=1`). Google's "Stability First" is the obvious candidate for
  §6's rewrite-vs-fix discipline and is therefore **UNSOURCED here**; it is not cited and should not be quoted from
  this file. §6 rests on the rewrite-risk sources listed above instead.
- `https://meszaros.github.io/xunitpatterns/` — 404. Meszaros's own catalog is reached through
  `http://xunitpatterns.com/Test%20Double.html`, linked from <https://martinfowler.com/bliki/TestDouble.html>.
- `https://github.com/google/fakes`, `https://raw.githubusercontent.com/google/fakes/main/README.md` — scrape returned
  GitHub chrome / empty. Google's fake-implementation guidance is therefore **UNSOURCED** in this file.
- `https://www.joelonsoftware.com/2000/04/06/strategic-vs-tactical/` — scrape failed twice, no file produced.
- `https://martinfowler.com/bliki/BigBallOfMud.html`, `.../articles/isHighQualitySoftwareWorthTheCost.html`,
  `.../bliki/MockObject.html` — all 404.
- `https://www.cis.upenn.edu/~bcpierce/courses/552-2008/resources/metamorphic.pdf` (Pierce & Hamlet) — 404. The
  metamorphic-testing claim is therefore sourced to arXiv abstracts only.
- Firecrawl `search` worked for 3 queries and then began returning `No results found` for the rest of the session.
  All findings above come from direct scrapes of known primary URLs, not from search summaries.