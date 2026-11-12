You are lane `FIX-AGGREGATOR`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| FIX-AGGREGATOR | L1 | the derived loader over the 9 fixture group files + the completeness gate | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/Concerns/EndpointFixtures/** + tests/Ingest/EveryEndpointHasAFixtureTest.php | <UTC timestamp> | running |`

## THE GOAL
Phase 3 Task 3.1 of the plan requires ONE realistic decoded payload per classified MTProto endpoint. `tests/Ingest/Concerns/HasEndpointFixtures.php` currently holds **4** payloads out of **175** classified endpoints, and its docblock says the other ~171 are deliberately absent so the backlog is executable. **Your job is the AGGREGATOR: the derived loader that merges the 9 concurrent group files, and the gate that makes the completeness measurable.**

**Nine sibling lanes (`TEST-FIX-*`) are writing those group files RIGHT NOW**, one per letter group, into `tests/Ingest/Concerns/EndpointFixtures/`. You do not write payloads. You build the loader and the gate.

## THE CONTRACT YOU MUST PUBLISH (the group lanes are coding against it)
Each group file lives in its own namespace and exposes ONE static method. Read `tests/Ingest/Concerns/EndpointFixtures/` — it may already be empty or may already contain in-flight files from the sibling lanes. Inspect what is actually there and match it; if it is empty, define:
- Namespace: `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`
- One class per group, e.g. `GroupAB`, `GroupC`, `GroupDE`, `GroupFGHIJL`, `GroupMN`, `GroupPRQ`, `GroupSeven`, `GroupEight`, `GroupTUW`
- ONE method: `public static function payloads(): array` returning `array<string, array<string, mixed>>` — ctor name => decoded payload.
- Each group file must **declare which ctors it owns** in a way the aggregator can verify. Prefer deriving ownership from `EndpointCoverage::classify()` plus the group's letter rule, over trusting a hand-written list — a transcribed list of 175 ctor names is a second copy of the scheme, and it drifts the moment the schema pipeline runs, at which point the coverage claim becomes a lie that still reads as a safety net.

**Because the sibling lanes write against this contract and you are defining it, DEFINE IT EARLY AND WRITE IT DOWN** — put the contract in `HasEndpointFixtures`'s docblock and in your report, so the integrator can reconcile any lane that guessed differently. If a group file appears with a different shape, do NOT rewrite another lane's file: report the mismatch precisely (file, what it exposes, what you expected).

## WHAT TO BUILD
1. **A derived loader in `tests/Ingest/Concerns/EndpointFixtures/`** (one aggregator class, e.g. `Loader.php`) that:
   - discovers the group files **from disk** (`glob` for `Group*.php`), requires them, and merges their `payloads()` — so a group lane landing later is picked up with no edit here;
   - **detects DUPLICATE ctor keys across groups** and fails loudly, because two groups claiming one ctor means one of them is wrong and a silent last-wins merge would hide it;
   - asserts every group's file actually declared the ctors it claims.
2. **Rewire `HasEndpointFixtures::endpointFixtures()`** to return the merged result, keeping its existing public contract intact: `endpointFixtures()`, `classifiedEndpoints()`, `insertableEndpoints()`, `endpointFixtureAccount()`, `ENDPOINT_MESSAGE_ID`, `ENDPOINT_MESSAGE_TEXT`, `ENDPOINT_PEER_ID`, `ENDPOINT_USER_ID`, `messagePayload()`. **Nine other lanes and both MySQL/ingest tests consume these exact names — do not rename or remove any of them.**
   - **The four existing payloads (`updateNewMessage`, `updateDeleteMessages`, `updateUserStatus`, `updateReadHistoryInbox`) MUST survive the rewire.** A test that was supposed to be green and comes back red because a refactor dropped the worked example is a regression, and `EveryClassifiedEndpointIngestsTest` depends on them. If a sibling group file also provides one of those four, that is a duplicate — report it, do not silently let it overwrite the worked example.
3. **`tests/Ingest/EveryEndpointHasAFixtureTest.php`** — the gate. For every classified endpoint: if a fixture exists, assert the payload is shaped as the wire decodes it (`_` set and equal to the ctor name, and the ctor name is one the scheme declares). For every classified endpoint with NO fixture, **the test must NAME IT in the failure message** — that is the whole design: "an excuse must name the reason; 'we could not think of one' is not a reason", the same discipline `tests/Ingest/EveryCataloguedTableIsReachableTest.php` established for tables.
   - **CRITICAL: this gate must be RED right now** for the not-yet-landed groups, and that is CORRECT and EXPECTED. Do not weaken it to reach green, do not skip the missing ones, do not delete the test. Report the honest count of covered vs missing. Nine lanes are filling it concurrently, so your final count is a snapshot, not a verdict — say so.
   - **The gate must be able to FAIL.** Add a self-check: if the glob matched zero group files, `self::fail('the glob matched nothing — this gate is decoration')`. A gate that passes because it matched nothing guards nothing.

## TDD
Write `EveryEndpointHasAFixtureTest.php` FIRST and confirm it is **red** for the right reason (naming missing endpoints) before you build the loader. A test that was supposed to be red and came back green guards nothing — find out why before continuing. Then build the loader and re-run.

## CONCURRENCY WARNINGS — THIS IS THE HARD PART
- The nine `TEST-FIX-*` lanes are writing INTO `HasEndpointFixtures.php`'s directory while you edit the parent file. **`HasEndpointFixtures.php` is yours alone, but the directory is shared.** Re-read `HasEndpointFixtures.php` immediately before you edit it, and check `git diff` for changes that appeared while you worked. If another lane has modified it, do NOT clobber it — report the conflict precisely and make a minimal surgical change.
- **Do NOT touch any `Group*.php` file.** They are not yours.
- Do NOT touch `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` (a landed lane owns it), `src/Schema/Mirror/EndpointCoverage.php` (read-only), `docs/schema/endpoint-coverage.md` (generated), `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012), `src/Laravel/Migrations/**`, `tests/MySql/**`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`.
- **Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean`** — twenty lanes share this worktree.

## VERIFY
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Ingest/EveryEndpointHasAFixtureTest.php
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Ingest/EveryClassifiedEndpointIngestsTest.php
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Concerns/TestSuiteRegistrationTest.php
```
All three commands carry their own bound. Report each verbatim. **Expect the first to be RED with a named list — that is the correct state, not a failure of your work.**

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex.**
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- D-013: every number you publish carries the command that produced it.

## REPORT BACK (paste real output)
- **The exact contract you published**, verbatim, so the integrator can reconcile sibling lanes that guessed differently.
- What was already on disk in `EndpointFixtures/` when you started.
- Every file you created or edited (exact paths).
- RED before / GREEN after for the gate, verbatim.
- **The honest covered-vs-missing count**, with the command, labelled explicitly as a snapshot taken while nine lanes are still landing.
- Whether the four worked-example payloads survived the rewire, and how you proved it.
- The duplicate-detection output (if any duplicates existed).
- Any conflict with a concurrent lane, and exactly how you avoided clobbering it.
- Anything that contradicts this task description — say so plainly.

I'll start with the registration row, then survey the actual disk state.

Registered. Now reading the parent file and the coverage API I must derive from.

Key finding already: **all 175 ctor names begin with `u`** (`update…`), so a first-letter rule cannot partition them — the rule must key on the letter *after* the `update` prefix. Let me measure the real distribution and read the consumers.

All 175 ctors begin with `update`, so ownership must key on **character index 6** (the letter after the prefix) — total, with no boundary exceptions. Verifying the harness wiring before I write anything.

Important structural fact confirmed: **all 175 ctors begin with `update`**, so a first-letter partition is degenerate — ownership must key on **character index 6** (the letter after the prefix), which is total and needs no boundary exceptions. Checking the scheme API I need for shape validation:

Structure confirmed. Writing the gate test **first** (TDD), with a minimal Loader skeleton so I can observe red for the right reason:

The docblock self-terminated: the inner `/** … */` inside my code fence closed the outer comment. Fixing:
