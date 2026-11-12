RESEARCH — write ONE file, stop when done. Be efficient.

TOOL: Firecrawl CLI, authenticated. BOTH `search` and `scrape` WORK.
  firecrawl search "q" -o .firecrawl/s.json --json   → URLs: jq -r '.data.web[].url' .firecrawl/s.json
  firecrawl scrape "<url>" -o .firecrawl/n.md
`.firecrawl/` is gitignored. Do not touch src/, tests/, or other .brain/evidence files. Do not commit.

ALREADY RESEARCHED — read and do NOT duplicate:
  .brain/evidence/2026-10-17-research-testing-discipline.md  (layers L0-L6, seam design, contract testing, doubles, test sizes, rewrite-vs-fix)

YOUR TOPIC — **THE CANONICAL CATALOGUE OF BAD TESTS.** The single most actionable thing missing: a named vocabulary of what a bad test IS, so a reviewer can say "that is smell X" instead of "I don't like it".

FIND AND SCRAPE:
1. **xUnitPatterns / xUnit Test Patterns catalogue** (Gerard Meszaros, "xUnit Test Patterns — Refactoring Test Code"). The full pattern list: Test Spy, Test Stub, Test Double, Mock Object, Fake Object; and the *test* patterns: Recorded Test, Test Data Builder, Expected Exception, Ignore Test, Lazy Test, Self-Shunt, Gold/Snapshot.
2. **"Bad Smells in Tests" — Christian Schenz** (the canonical smell list) and Meszaros's own smell list in the same book. Get the ACTUAL named smells.
3. **The smell catalogue used in practice** — e.g. the xUnit test-patterns.com site (Martin Fowler's bliki site has a Test Smells entry), and any well-known "test code smells" list with named entries.
4. For each smell: the NAME, what it looks like in real code, WHY it is harmful (the failure it causes), and the fix.

DELIVERABLE — `.brain/evidence/2026-10-17-research-test-smells.md`:
1. **THE SMELL TABLE**: smell name | what it looks like in code | the failure it causes | the fix | source URL.
2. Separate the smells into: **smells of the TEST** and **smells of the TEST DOUBLE** and **smells of the FIXTURE/DATA**.
3. A short section on the smells that are MOST dangerous in a package with an external-protocol boundary — justify why.
4. Close with a **reviewer checklist**: the named smells to look for, usable in code review.

RULES: every claim carries a URL you actually scraped. UNSOURCED if you cannot source it. Prefer primary sources (the books' own catalogues, martinfowler.com/bliki). Label blogs.
Reply with only: sources scraped, number of named smells, the 3 most dangerous for our class of software, 3 best URLs.

I'll start by setting the goal, then research efficiently.

Done. `.brain/evidence/2026-10-17-research-test-smells.md` (460 lines). Not committed; `src/`, `tests/`, other evidence files untouched.

**Sources scraped (26 URLs)**
- 21 from `xunitpatterns.com` (the book's own companion site) — `List of All Smells and Causes`, `List of All Pattern Names and Aliases`, `Test Smells`, all 8 pattern-category pages, and **all 15 base smell pages individually** (Symptoms/Impact/Causes/Solution read for each). `firecrawl scrape` failed on this domain (all engines error), so these were fetched with `curl` + HTML→text.
- Google Testing Blog ×2 via `firecrawl scrape`: *Change-Detector Tests Considered Harmful* (2015-01-27), *Tests Too DRY? Make Them DAMP!* (2019-12-03).
- martinfowler.com ×3 via `firecrawl scrape`: `nonDeterminism.html`, `bliki/TestDouble.html`, `articles/mocksArentStubs.html`.

**Named smells: 71 + 3**
Meszaros's own catalogue, verbatim from its footer: **15 base smells** (Code 5 / Behavior 6 / Project 4) + **7 aliases** + **49 named causes** = **74 rows**, plus 3 family headers. On top: Fowler's 4 double types, Google's `Change-Detector Test` and `DRY-in-tests`/DAMP.

**Measured negatives (recorded, not assumed):** Schenz's `schenk.io` is a **squatted parked domain** — no Schenz smell is cited anywhere. **Fowler has no Test Smells bliki entry** (4 probes, 4×404). The famous Google "Test Smells" 12-name list **has no primary source** (2022/06 URL serves the blog home; not in the archive). Six patterns you named — Test Data Builder, Expected Exception, Ignore Test, Lazy Test, Golden Master, Snapshot — are **404 on xunitpatterns.com**, absent from its 288-name catalogue: marked UNSOURCED.

**3 most dangerous for an external-protocol package**
1. **`Overspecified Software` → `Fragile Test`** — here the spec belongs to a third party on *their* release schedule, so `Interface Sensitivity` and `Context Sensitivity` are nearly guaranteed and not fixable by you. Assert the row key / the bytes / the RPC error class; never the internal call sequence.
2. **`Fake Object` drift** — the only smell on the list that is *invisible*. A permissive fake gives a fully green suite proving nothing. A green fast lane with no contract lane is literally `Neverfail Test` → `Production Bugs`.
3. **`Slow Tests`** — ranked third, argued first: it is the upstream of the whole chain `Slow Tests → Infrequently Run Tests → Production Bugs`, and here its causes (`Slow Component Usage`, `Asynchronous Test`) are the default shape of the suite.

**3 best URLs**
1. <http://xunitpatterns.com/List%20of%20All%20Smells%20and%20Causes.html> — the whole vocabulary, one page, 74 rows, smell→cause→pattern cross-referenced.
2. <http://xunitpatterns.com/Test%20Logic%20in%20Production.html> — the only entry that can kill a rocket (Ariane 5), with the exact `Strategy` + `Null Object` fix.
3. <https://testing.googleblog.com/2015/01/testing-on-toilet-change-detector-tests.html> — the one named smell Meszaros's2007 catalogue predates: *"change detectors provide negative value… should be re-written or deleted."*

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254619705
elapsed_seconds: 300
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
