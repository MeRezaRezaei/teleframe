RESEARCH — write ONE file, stop when done. Be efficient with turns.

TOOL: Firecrawl CLI, authenticated, BOTH `search` and `scrape` are WORKING.
  firecrawl search "q" -o .firecrawl/s.json --json    → URLs: jq -r '.data.web[].url' .firecrawl/s.json
  firecrawl scrape "<url>" -o .firecrawl/name.md
`.firecrawl/` is gitignored. Do not touch src/, tests/, or other `.brain/evidence/` files. Do not commit.

THE REAL QUESTION (the operator corrected a wrong turn — speed is the SYMPTOM, this is the CAUSE):

"its not knwoing how to make tests for apps in gneral ... what you should do is solving the silent
problem and then if needed write the full tests again or fix the current ones"

CONTEXT — the class of software, because the discipline differs by class. This is a PHP/Laravel
PACKAGE (library/SDK), not an application. Its entire boundary is an EXTERNAL NETWORK PROTOCOL
(Telegram MTProto/Bot API over TCP/HTTP). Consequences that make it a hard case:
- The real dependency cannot be called in a unit test at all.
- The package's whole value is correctness at that boundary: auth keys, DC migration, pts/qts
  sequence numbers, gap repair, FloodWait, rate limits, file_id lifetimes, entity offsets.
- Much of the domain is untestable offline by construction: sockets, TLS, real Telegram responses.
- It ships to OTHER developers, so "does it work for them" is the real question, not "does it work here".

RESEARCH — how one tests an app/package whose boundary is an external protocol:
1. **TESTING PYRAMID AS A COST ARGUMENT.** The canonical trade-off between fast/unit and
   slow/e2e, what each catches, and what each is CHEAP to run. Why the pyramid is about COST, not count.
2. **CONTRACT TESTING as the discipline for an external boundary.** Consumer-driven vs
   provider-driven; Pact and its model ("provider verification"); what a contract actually proves.
   This is the heart of it — find how contract testing is meant to be used for a third-party API.
3. **SEAM DESIGN — making an untestable boundary testable.** Dependency injection, ports and
   adapters (Hexagonal), the "wrap the third-party call in an interface" discipline. What the cost is
   and where the seam should sit.
4. **TEST DOUBLES for an external protocol.** What industry says about faking a network client:
   recorded/replay fixtures, VCR-style record-replay, canned responses, in-memory fakes. How
   practitioners keep such a fake HONEST as the real API evolves.
5. **THE TEST-DOUBLE-IS-A-SECOND-SPECIFICATION PROBLEM.** A fake that diverges from the real
   dependency is worse than no fake. Find published disciplines: contract tests run against BOTH the
   double and the real implementation; differential testing; conformance suites.
6. **TESTING WHAT YOU DO NOT OWN — the upstream changes anyway.** How teams test against a third-party
   API that can change without notice: pinned versions, contract tests in CI against the live API,
   canaries, recorded fixtures with an expiry.
7. **SEEDED/METAMORPHIC AND PROPERTY-BASED TESTING** for parsers and codecs — the stateful parts.
   Why example-based tests under-cover a parser, and what property-based testing adds.
8. **WHEN TO WRITE A NEW SUITE VS FIX THE OLD ONE.** Any published discipline on rewriting a
   test suite — and the specific danger of rewriting while the product is still moving.

DELIVERABLE — `.brain/evidence/2026-10-17-research-testing-discipline.md`:
1. **THE DISCIPLINE, as a layered scheme for a package with an external-protocol boundary.** For each
   layer: what it proves | what it cannot prove | how it is built | what it costs | source URL.
   Be concrete about which layer catches which CLASS of bug.
2. **FALSIFIABLE RULES** — the checklist a team can be audited against. Each with a reason and a
   source. These will become the repo's actual standard.
3. **The seam question answered properly**: where the seam belongs in a package whose boundary is
   someone else's protocol, and what it costs to get wrong.
4. **Honesty rules for doubles**: how a fake is kept true to an API you do not control.
5. **Rewrite-or-fix guidance**, with sources.

RULES: every non-obvious claim needs a real URL you actually scraped. UNSOURCED if you cannot source
it. Prefer primary sources (Fowler, Pact docs, Meszaros, published talks, official tool docs); label
blogs. Write ONLY your one evidence file. Do not commit.
Reply with only: sources scraped, the layered scheme in <=10 lines, the 3 most important rules, 3 best URLs.

I'll start by checking the evidence directory and running the first batch of searches.

All sources gathered. Writing the evidence file.

**Sources scraped (19 usable):** martinfowler.com bliki/ContractTest, practical-test-pyramid, articles/consumerDrivenContracts, articles/microservices, bliki/LegacySeam, bliki/TestDouble; docs.pact.io (index, how_pact_works, what_is_pact_good_for); alistair.cockburn.us/hexagonal-architecture; testing.googleblog.com/2010/12/test-sizes; vcrpy readthedocs (index, usage); stripe.com/blog/api-versioning; hypothesis readthedocs (root, stateful); arXiv 2407.18756 + 1907.06632; Wikipedia Rewrite (labeled secondary). Dead ends recorded in §7 (mocksArntStubs 404, Google "Stability First" chrome-only, meszaros 404, GitHub chrome-only).

**Layered scheme:** L0 codec property/metamorphic tests (bytes only, ms) · L1 pure unit above the seam · L2 real client vs fake transport (sociable) · L3 recorded frame cassettes · L4 provider-driven schema conformance vs pinned `.tl` (offline, no credentials) · L5 **differential contract lane: same calls against double AND real, opt-in, daily** · L6 a handful of live journeys. L0–L3 are policed network-free; L5–L6 are credential-gated off the commit pipeline. Bug-class audit table maps each class to its primary catcher.

**Three most important rules:**
- **R3** — a separate contract lane must exist and run on the *upstream's* rhythm (~daily), not the commit rhythm. "Your regular pipeline is based on the rhythm of changes to your code, but these tests need to be based on the rhythm of changes to the external service." Without it, nothing anywhere detects that the fakes are fiction.
- **R4/H1** — an honest double is defined by *behavioural equivalence verified differentially*, not documentation: the same interaction code run against both, compared. This is the only layer that catches double-drift.
- **R2/R1** — the commit pipeline must never touch the network, enforced mechanically by the runner (Google's Test Sizes table exists to be *policed*, not merely conventional). Speed is the symptom; a contaminated fast lane is the cause.

**Three best URLs:**
1. https://martinfowler.com/bliki/ContractTest.html — the core finding, verbatim, aimed at exactly this pathology.
2. https://docs.pact.io/getting_started/what_is_pact_good_for — Pact's own exclusion list proving consumer-driven contracts do *not* apply to a public unowned API, and why.
3. https://alistair.cockburn.us/hexagonal-architecture — where the seam belongs and the 4-step build order (harness+mock → … → real).
