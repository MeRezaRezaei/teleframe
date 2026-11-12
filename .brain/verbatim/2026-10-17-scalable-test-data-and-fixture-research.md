RESEARCH — write ONE file, stop when done. Be efficient.

TOOL: Firecrawl CLI, authenticated. BOTH `search` and `scrape` WORK.
  firecrawl search "q" -o .firecrawl/s.json --json   → URLs: jq -r '.data.web[].url' .firecrawl/s.json
  firecrawl scrape "<url>" -o .firecrawl/n.md
`.firecrawl/` is gitignored. Do not touch src/, tests/, or other .brain/evidence files. Do not commit.

ALREADY RESEARCHED — do NOT duplicate: .brain/evidence/2026-10-17-research-testing-discipline.md (layers L0-L6, seams, contract testing, test sizes). It mentions cassettes only in passing — YOUR job is the DEPTH on the three mechanical techniques below.

YOUR TOPIC — **THE MECHANICS OF MANAGING AND MAINTAINING TEST DATA, AND THE TECHNIQUES THAT SCALE.**

FIND AND SCRAPE:
1. **TEST DATA as the hard problem** — why test data is usually the thing that makes suites slow, coupled and unmaintainable. Shared mutable fixtures and why they are poison; per-test builders vs global setup vs factories vs seeds. The trade-off table.
2. **SNAPSHOT / APPROVAL / GOLDEN-MASTER TESTING** — where it comes from, the tools (Jest snapshots, Approval Tests, ApprovalTests.php, golden files), when it is the RIGHT tool (serialization, codecs, rendering, schema output), and its famous failure mode: the snapshot gets approved blindly, so it proves nothing. How teams prevent rubber-stamping.
3. **RECORD/REPLAY (VCR-style) FIXTURES for HTTP APIs** — how VCR/Python's vcrpy/Burp-style record-replay works; the cassette lifecycle; **cassette expiry and re-recording** — the discipline that makes recorded fixtures honest rather than stale; and redaction of secrets in cassettes.
4. **PARAMETERIZED AND TABLE-DRIVEN testing at scale** — data providers, `@dataProvider` style, and the failure-message quality problem (which makes table tests hard to debug and how to solve it, e.g. naming each case).
5. **TEST FIXTURE SCOPE & CLEANUP** — function vs class vs module vs session scope; why shared state leaks; and the discipline of asserting isolation.

CRITICAL CONTEXT: this repo runs 4,564 test methods across 37 areas. `tests/Ingest` alone re-runs a 112-file migration dial per test METHOD (2,201s). Tests own 12 hand-written doubles, one of which (`ArrayRedis`) is trusted by 35 test files and has never been compared against real Redis. We just built the first differential lane. Fixtures are the reason the suite is slow AND the reason a critical defect hid.

DELIVERABLE — `.brain/evidence/2026-10-17-research-test-data-and-fixtures.md`:
1. **TEST DATA STRATEGY TABLE**: strategy | coupling | speed | isolation | when to use | source URL.
2. **SNAPSHOT TESTING** — when it earns its place, the rubber-stamp failure mode, and the disciplines that prevent it.
3. **RECORD/REPLAY** — the cassette lifecycle including EXPIRY and re-recording as an operational routine, plus secret redaction.
4. **SCOPING AND CLEANUP** — the scope ladder and the isolation-assertion discipline.
5. **A WORKED RECOMMENDATION** for this repo: what to do about (a) the per-test migration, (b) the unverified `ArrayRedis` double, (c) cassettes for the Telegram protocol responses. Each with the source-backed technique that solves it.
6. Close with **the rules for test data a team can be audited against**.

RULES: every claim carries a URL you actually scraped. UNSOURCED otherwise. Prefer primary sources (tool docs, published talks, martinfowler.com). Label blogs.
Reply with only: sources scraped, the cassette-expiry discipline in <=5 lines, the one highest-leverage fixture recommendation for this repo, 3 best URLs.

I'll start by checking the Firecrawl CLI and running the first searches in parallel.

Firecrawl is authenticated. Now let me run parallel searches across all five topics.

Search returned generic results. Going directly to primary sources — batching scrapes.

Fowler's `/bliki/` URLs 404'd. Verifying and batching the real primary sources.

GitHub HTML is chrome-wrapped. Fetching raw READMEs and Laravel API docs.

xunitpatterns blocks automation; porndrivendevelopment.com is dead. Substituting working primary sources.

All sources scraped. Writing the deliverable.

**Sources scraped (27 URLs, all retrieved with content):** martinfowler.com/bliki/TestDouble.html · martinfowler.com/articles/mocksArentStubs.html · martinfowler.com/testing/ · jestjs.io/docs/snapshot-testing · jestjs.io/docs/cli · approvaltests.com · github.com/approvals/approvaltests.php · ApprovalTests.Documentation `what_are_approvals` + `benefits_of_different_reporters` · vcrpy index + configuration + advanced · github.com/vcr/vcr · github.com/kiwicom/pytest-recording · wiremock.org/docs/record-playback/ · github.com/wiremock/wiremock · docs.pytest.org fixtures · docs.phpunit.de annotations/attributes/configuration/test-doubles · laravel.com database-testing/database/testing/eloquent-factories · docs.junit.org test-instance-lifecycle. Unavailable and stated as such: xunitpatterns.com (blocks scrapers), porndrivendevelopment.com (NXDOMAIN), martinfowler.com/bliki/TestData.html + EraseMess.html (404).

**Cassette-expiry discipline:** (1) A cassette is a cache of a third party's behaviour, never a source of truth — vcrpy's own remedy for "the API changed" is *delete the file and re-record*. (2) Automate it: Ruby VCR re-records "on a configurable regular interval to keep them fresh and current" — expiry is a scheduled job with an owner and a max age, not a memory. (3) Split record mode by environment: a developer may record on miss, CI must hard-fail on miss (Jest `--ci` refuses to store a new snapshot). (4) A re-recorded cassette diff is reviewed like a code diff; an unreviewed re-record is a rubber stamp. (5) Redact at write time inside the recorder (`filter_headers`, `filter_query_parameters`, `before_record_request`/`_response` returning `None` to skip) and close the network by default — once a credential hits disk it is in git history, which `scan-credentials.php` scans from every ref.

**Highest-leverage fixture recommendation:** (a), the per-test migration dial. `tests/Ingest` pays 2,201s to re-materialise a 112-file schema that is already up to date, and Laravel's own docs state the transaction trait "does not migrate your database if your schema is up to date" while `DatabaseMigrations`/`DatabaseTruncation` are "significantly slower". One trait swap removes the dominant cost in the whole4,564-method suite, and the parallel-run per-process databases are already available. (b) is the correctness mirror and must follow, but it is a build, not a swap.

**3 best URLs:**
1. https://vcrpy.readthedocs.io/en/latest/advanced.html — the redaction surface (`filter_headers`, `filter_query_parameters`, `before_record_request`/`_response`, `None` to ignore)
2. https://laravel.com/docs/11.x/database-testing — `RefreshDatabase` vs `DatabaseMigrations`, the speed statement, and `$seed`
3. https://jestjs.io/docs/snapshot-testing — when snapshots apply, plus the explicit "fix the bug before re-generating snapshots to avoid recording snapshots of the buggy behavior"
