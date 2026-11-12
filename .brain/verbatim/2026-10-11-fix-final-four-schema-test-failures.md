You are a CHILD AGENT at level L1. You OWN exactly ONE goal: make the last four red test classes pass, properly. You may nest subagents (L2/L3), one per class, encouraged. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## These four are the last ones standing
A full-suite run at HEAD showed 7 errors / 37 failures. Nine were fixed today and are pushed. `CrossAccountQueryTest`, `BackfillCommandCluePersistenceTest` and `ValueClueReachesOperatorOutputTest` are green. **These four remain**, and a prior lane diagnosed all four WITHOUT fixing them, explicitly because every candidate fix was a catalog change, a regeneration it was told not to touch, or an assertion weakening. The catalog and resolver are now repaired and committed, so those blockers are gone:

```
1. tests/Schema/ChatAccessHashChildPlacesRowTest.php
2. tests/Schema/EndpointCoverageDocIsCurrentTest.php
3. tests/Schema/EveryUpdateEndpointIsClassifiedTest.php
4. tests/Schema/RegenerationGoldenTest.php
```

### 1. `ChatAccessHashChildPlacesRowTest`
`tf_chats.ctors` is `[chatEmpty, chat, chatForbidden]`; `channel`/`channelForbidden` live on `tf_channels` (that split was made deliberately and is now pinned by a ctor-exclusivity gate). Decomposing a **channel** payload against `tf_chats` therefore yields 0 rows. A new `MirrorNestedSourceWalker::tableFor()` routes by each item's own ctor, and `tf_channels` gained its real base columns (`title`, `access_hash`, `date` + 28 bools). Re-point the test at the tables that genuinely hold the channel, and keep a negative assertion that the chat does NOT carry `access_hash` — that asymmetry is the point.

### 2. `EndpointCoverageDocIsCurrentTest`
A **stale generated doc**: it says `root-fact | 0` where fresh classification says 11. This is pre-existing committed drift. Regenerate the doc with its generator — do not edit the test and do not hand-edit the doc.

### 3. `EveryUpdateEndpointIsClassifiedTest`
`EndpointCoverage.php:273-302` assigns `rpc-result` / `update-carrier` **before** the root-fact branch, and 7 catalog-declared `update*` ctors are names, not `Update` results. A deliberate product decision dated 2026-10-05 is colliding with an assertion that predates it. Decide which is right by reading the TL and the decision record, then make them agree. If the product decision is correct, the TEST is stale and its expectation must be corrected with the reasoning recorded. If the product decision is wrong, fix the product. **Do not simply delete the assertion** — find out what it was protecting.

### 4. `RegenerationGoldenTest`
Regeneration determinism / committed manifest. Prove determinism FIRST (run generation twice, show byte-identical output), and only then update the pin. If the manifest is still moving because a concurrent lane is mid-edit, say so rather than pinning a moving value.

## Rules — these matter more than making the tests green
- **Never weaken, skip, or delete an assertion to get green.** When an assertion's premise is disproven, replace its fixture with a true one and record why in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- Every count you change must be re-MEASURED on the target engine and annotated with what moved and why. Never bump silently, never loosen a count into a range.
- Regenerate generated artifacts only with their generator: `php bin/regenerate`, `php bin/generate-mirror-shape.php`, `php bin/generate-relation-graph.php`, `php bin/audit-fidelity.php` (writes `docs/schema/fidelity-audit.md`), and the endpoint-coverage generator. Never hand-edit a generated artifact.
- **PROVE each repair.** Show the class failing before and passing after, and prove the gate still catches the defect class it exists for (break the invariant in a scratch copy under `/tmp`, show the failure, restore). Report both halves. Note that two earlier control attempts in this session were silently no-ops — if your edit prints "changed: False", your control proved nothing and must be redone.
- Record a real defect you find rather than papering over it.

## Hard verification, backgrounded to `/tmp/*.log` and polled (Schema/Mirror alone takes ~8-21 min; exit 124 is a NAMED failure, never a pass)
- verbatim results for each of the four classes
- `php bin/audit-fidelity.php --engine=mysql --no-write` → `COPYING-GAP=0`, `UNEXPLAINED=0`, exit 0
- `php bin/audit-fidelity.php --no-write` (SQLite) → same
- `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` → baseline `OK (79 tests, 2413 assertions)`
- `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` → baseline `OK (16 tests, 175 assertions)`
- `vendor/bin/phpunit tests/Schema/Mirror` → baseline `OK (212 tests, 2821 assertions)`
- `php bin/generate-mirror-shape.php --check` → 0; `php bin/scan-credentials.php` → 0; `php bin/verify-shard-partition.php` → 0
- **Then run the FULL `vendor/bin/phpunit`** (4612 tests, ~90 min, background it) and report the verbatim summary. That is the number that matters.

## Hard constraints
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
- If MySQL is needed use a PER-LANE database name (`TELEFRAME_MYSQL_DATABASE=…`); shared names let concurrent runs destroy each other's database, which has already happened here.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely; an external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Per class: root cause, what you changed, verbatim before/after.
2. **Both halves of a negative control per repaired class.**
3. Every count re-measured, with the old and new value and what moved.
4. The FULL suite's verbatim summary.
5. All gate verdicts and exit codes.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself in the brain registry, then investigate all four failures.

Registered. Now let me get the baseline state of the four classes and start investigation.

Baseline captured. Let me start the long determinism proof in background while I investigate.

Now let me investigate #3 (the classification collision) and the catalog state in parallel.

Determinism proven — all three runs identical. Let me confirm the diffs.

Determinism proven: A == B == committed. Only the pin is stale. Let me establish what moved, and kick off the long gates.

Determinism proven and the manifest moved via the catalog commit. Now regenerating the endpoint-coverage doc.

Determinism proven (A==B==committed), doc regenerated. Starting long gates in background now.

Now let me verify the write path for those two tables before deciding #3.

Let me verify a potential real defect: whether `tf_chats_access_hash` is now unreachable.

Let me measure whether the difference tables genuinely store rows — the crux of #3.

Decisive measurement. Let me examine the classification code closely.

Critical finding on #3. Let me verify what consumes the `tables` field and check gate progress.

Let me examine the `tables` field semantics — this determines whether the product or the test is wrong.

I have the full picture. Let me verify the key claim for #3 — that `tables` under-reports coverage.

Let me check the consumer of `tables` before deciding the fix.

I have the full analysis. Let me verify the orphan-table defect I'm seeing, then make edits.

Confirmed a real defect. Let me check for concurrent-lane collisions before deciding scope.

Gates are progressing, no concurrent edits to my files. Now let me delegate the two independent repairs to parallel subagents while I handle #3 (the judgement call) myself.

Now let me handle #3 myself — the judgement call. First, measuring the precise ripple.

I have the full analysis for #3. Let me verify no concurrent lane is touching the files I'd need.

I have the complete analysis. Let me verify the decisive fact for #3 — whether these ctors genuinely place rows.

I have the complete analysis for #3. Let me check gate progress, then make the edit.

Now let me make the #3 decision. The evidence is decisive.

I now have the decisive evidence for #3. Let me make the correction.

Now let me update the non-vacuity comment, which is stale, and add a positive control that the correction didn't hollow out the test.

Now let me add a positive control so the correction can't be hollowed out later, then run it.

That edit was unintended — restoring it.

Now let me update the class docblock's stale count and run the class.

#3 is green. Now the negative control — proving the corrected assertion still catches under-reporting.

Now a genuine negative control on the real assertion — proving it's the assertion doing the work.

Both scratch copies differ (control is not a no-op). Now the real proof — a scratch catalog where a declared ctor IS under-reported.

The corrected assertion may be structurally unfalsifiable. Let me check that honestly.

The control revealed something important: my corrected assertion is structurally unfalsifiable today. Let me prove that honestly with a real control.

Aliasing is fighting me. Let me use a cleaner approach — a real scratch copy of the whole package tree.

Negative control proven decisive. Let me check gates and subagents.

MySQL matches baseline exactly. Pg has 16 errors — let me diagnose (likely a per-lane DB name issue).

My fault — the Pg database name isn't auto-created. Let me create it and rerun.

Let me collect the two subagents while Pg reruns.

Both subagents delivered. Let me verify their work independently rather than trusting the reports.

Both subagents' claims verified. Now running all four classes together.

All four green. Let me check the remaining gates and start the full suite.

Pg matches baseline exactly. Schema/Mirror still running. Let me run the remaining fast gates now.

Schema/Mirror matches baseline exactly. Now launching the full suite (~90 min).

Full suite running. Meanwhile, let me independently verify the subagent's negative controls rather than trusting the reports.

My control was a tautology — it perturbed the constant feeding both payload and assertion. Let me build the correct control.

Control fires precisely. Now the negative half — proving it isn't vacuous.

Both controls fire precisely. Let me verify the doc is still current and check suite progress.

Let me check a documentation defect I noticed in the regenerated doc while the suite runs.

Confirmed a second real defect. Let me record findings in the registry while the suite runs.
