RESEARCH — write ONE file, stop when done. Be efficient.

TOOL: Firecrawl CLI, authenticated. BOTH `search` and `scrape` WORK.
  firecrawl search "q" -o .firecrawl/s.json --json   → URLs: jq -r '.data.web[].url' .firecrawl/s.json
  firecrawl scrape "<url>" -o .firecrawl/n.md
`.firecrawl/` is gitignored. Do not touch src/, tests/, or other .brain/evidence files. Do not commit.

ALREADY RESEARCHED — do NOT duplicate: .brain/evidence/2026-10-17-research-testing-discipline.md (layers, seams, contract testing). That file mentions property-based and mutation testing only briefly — YOUR job is the DEPTH.

YOUR TOPIC — **HOW PROVING WORK GETS DONE: TDD, mutation testing, property-based testing.** Three disciplines that answer "how do I know my tests actually test anything?"

FIND AND SCRAPE:
1. **TDD IN DEPTH** — Beck's red-green-refactor as the actual discipline (not the slogan); outside-in vs inside-out TDD (Dan North's "outside in, inside out"); TDD as a DESIGN tool rather than a coverage tool; what TDD does to a hard-to-test codebase. Also the honest criticisms: when TDD is a poor fit, and the "TDD as dogma" failure.
2. **MUTATION TESTING IN DEPTH** — what it measures that coverage cannot; the tools (Stryker for JS/TS, PIT for Java, Infection for PHP — THIS ONE MATTERS, we are PHP); mutation score operators; the mutation score THRESHOLD industry uses; the real cost; the argument about which mutants to ignore (equivalent mutants); whether anyone actually enforces it in CI.
3. **PROPERTY-BASED / METAMORPHIC TESTING IN DEPTH** — Hypothesis and its model (generate, run, SHRINK on failure); generators; stateful property testing; what SHRINKING gives you that example tests do not; where properties are discoverable for PARSERS and CODECS specifically — which is exactly what a Telegram binary protocol codec is.
4. **COVERAGE, CRITIQUED** — the actual arguments that line coverage is a bad target; what metrics are defensible (mutation score, assertion density, branch coverage, "test-to-code ratio") and what evidence exists for each.

CRITICAL CONTEXT for relevance: this repo is a PHP/Laravel package whose core is a BINARY PROTOCOL CODEC (MTProto framing, entity offsets in UTF-16 code units, length prefixes). We shipped a real defect here: an entity length included trailing whitespace, violating Telegram's documented rtrim rule, while the suite stayed green. Ask of each discipline: **would this have caught it?**

DELIVERABLE — `.brain/evidence/2026-10-17-research-tdd-and-effectiveness.md`:
1. **TDD** — the actual mechanics, the two schools, what it does to design, and when it does not apply.
2. **MUTATION TESTING** — tools table (with Infection named for PHP), operators, thresholds, cost, CI enforcement reality.
3. **PROPERTY-BASED TESTING** — the model, shrinking, and a worked example of what PROPERTY to state about a UTF-16-offset entity codec that an example test would miss.
4. **THE COVERAGE CRITIQUE** — the defensible metrics and the evidence for each.
5. A table: **for each discipline, would it have caught the rtrim defect? and would it have caught a doubled-delivery defect?**
6. Close with **the effectiveness discipline a team should actually adopt**, in order.

RULES: every claim carries a URL you actually scraped. UNSOURCED otherwise. Prefer primary sources (books' own sites, tool docs, published talks). Label blogs.
Reply with only: sources scraped, whether mutation testing would have caught the rtrim defect, the single best property to state for a UTF-16 codec, 3 best URLs.

I'll start by probing the environment and setting up the workspace.

Auth confirmed. Let me check the prior research file for non-duplication and search in parallel.

Prior file covers layers/seams only — my four topics are unclaimed. Batching searches:

Search is flaky; going direct to primary sources. Scraping in parallel:

Scrapes landed. Now depth-scraping specific doc pages, plus grabbing the repo's rtrim defect context:

Found the actual defect site. Let me read it plus my key sources:

Fowler's mutation article is a **404 — I won't cite it**. Filling the remaining gaps:

Strong material. Final gaps — shrinking mechanics, real cost, assertion-metric evidence:

Two dead ends recorded. Final round — shrinking mechanics and CI reality:

I have enough sourced material. Let me grab the one remaining primary quote on shrinking, then write.

I have everything I need. The Hypothesis docs explicitly recommend **round-trip properties** — exactly our codec case. Writing the deliverable now.

Verifying the file and confirming I didn't touch anything forbidden:

`agent-registry.md` shows modified but I never wrote to it — checking it's pre-existing:

Pre-existing change from an earlier agent (09:45Z registry row), not mine — leaving it. Final integrity check: every ledger URL must map to a file I actually scraped:

Filename-matching false negatives (trailing slashes/case). Verifying each has real scraped content:

All verified: 26 live sources, 6 correctly recorded as dead ends (§8). `.firecrawl/` is gitignored; no commit made.

**Sources scraped:** 26 live (Kent Beck's *Canon TDD*; Dan North's outsidein.dev ×3; Telegram `api/entities`; Infection ×3 incl. operator tables + CLI/MSI; PIT ×3; Stryker ×4; Hypothesis ×5 incl. glossary/introduction/domain/stateful/replaying; Fowler TestCoverage + AssertionFreeTesting; Marick *How to Misuse Code Coverage*). 6 dead ends recorded in §8 — including three 404s (`fowler.com/articles/mutationTesting.html`, `hypothesis.works/articles/example-based-testing/`, `fowler.com/articles/is-tdd-dead.html`), two Dan North blog stubs, and four `search` calls returning "No results found."

**Would mutation testing have caught the rtrim defect?** **Not on its own.** A `FunctionCallRemoval` mutant on `rtrim(...)` *is* the buggy code and is very likely generated — but it survives unless the suite already asserts on trailing-whitespace input. Mutation testing audits assertion strength; it cannot create the missing assertion. That verdict is why §6 orders properties above it.

**Best property for the UTF-16 codec:**
> For all generated `text` and all entities produced from it: `rtrim(substr_utf16(text, e.offset, e.length)) === substr_utf16(text, e.offset, e.length)` — no produced entity's slice ends in whitespace.

Strongest only if paired with an **independent** oracle (`mb_strlen(..., 'UTF-16')`, not the production `getUtf16Length()`) — Beck's "copying computed values" mistake is exactly what let the bug through. Generator must yield trailing whitespace **and** astral-plane chars (the code-point vs code-unit trap).

**3 best URLs:**
1. `https://core.telegram.org/api/entities` — the two-sided rtrim rule, verbatim
2. `https://pitest.org/` — "coverage does **not** check that your tests are able to **detect faults**"
3. `https://newsletter.kentbeck.com/p/canon-tdd` — the real five steps and the three named mistakes
