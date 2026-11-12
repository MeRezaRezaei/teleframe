You are lane `RESIDUE-RECONCILE`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: decide keep-or-revert for the uncommitted residue left by a lane that died mid-audit, with evidence per path.

## L1 CONTRACT
You own a **verdict and any edits that verdict implies**. You must NOT `git commit` (the integrator commits), must NOT touch any migration, must NOT touch the dial pins, must NOT regenerate the relation graph, must NOT edit `tests/MySql/**` beyond reading it, must NOT touch `src/Teleframe/Ingest/UpdateIngestor.php`. You MAY nest L2 subagents.

## THE PATHS IN QUESTION — MEASURED BY ME JUST NOW
`git status --short` shows these MODIFIED-TRACKED paths, all inherited, none authored by this session's lanes:

```
 M src/Schema/Mirror/MirrorTableResolver.php
 M tests/Backfill/CrawlReachesMessageIdOneTest.php
 M tests/Backfill/MultiEndpointHistoryLandsTest.php
 M tests/Ingest/EveryClassifiedEndpointIngestsTest.php
 M tests/MySql/CuratedDialMigratesOnMysqlTest.php
 M tests/Schema/Mirror/FabricatedMediaKeyTest.php
 M tests/Schema/Mirror/RejectedRowCostsOneRowTest.php
```
plus these UNTRACKED additions that belong to the same residue:
```
?? tests/Backfill/CrawlToMessageIdOneCases.php
?? tests/Backfill/MultiEndpointHistoryLandsCases.php
?? tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php
?? tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php
?? tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php
?? tests/MySql/TmpRedProofControlHalfTest.php
?? tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php
?? tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php
```

**A prior lane already wrote a verdict document: `docs/schema/residue-reconcile-verdict.md`. Read it first.** It may be right, partly right, or stale — the tree has moved a great deal since (the dial went 42 → 52, ten FK families landed, and the endpoint fixture backlog closed to 175/175). **Verify its claims; do not inherit them.** A hand-fixed instance proves the sweep was incomplete, never that it was thorough.

**One item needs a specific ruling:** `tests/MySql/TmpRedProofControlHalfTest.php` — a file whose NAME says temporary. A throwaway RED-proof harness should not ship in `tests/`. Give it a verdict: is it a real gate that deserves a proper name, or scratch that should be deleted? **If it is scratch, say so plainly — deleting scratch is not "deleting a test to pass."** If it does encode a real property, say which property and what it should be renamed to.

## THE STEPS
1. **`git diff` each tracked path and understand it.** Do not skim. For each, state in one line what the change does and whether it is load-bearing.
2. **Run the covering suites** and report honestly, including skips as skips:
   - `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Backfill 2>&1 | tail -20`
   - `timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/FabricatedMediaKeyTest.php 2>&1 | tail -15`
   - `timeout -k 5 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/RejectedRowCostsOneRowTest.php 2>&1 | tail -15`
   - `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Ingest/EveryClassifiedEndpointIngestsTest.php 2>&1 | tail -20`
3. **Hand-check the safety-critical property BY HAND.** This residue touches the ingest write path and rejected-row accounting, and it was written by an agent that died — so **no test it wrote has ever proven it.** Pick the two or three claims that matter most and verify them by reading the code, not by trusting a green suite. A green suite is evidence; a hand-check is proof.
4. **Give a keep-or-revert verdict per path, with the evidence for the decision.** For a revert, say exactly what would be lost and why that is acceptable.

## ⛔ RULES THAT ARE NOT NEGOTIABLE
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to make a suite pass.** Deleting genuine SCRATCH is a different act and is allowed — but you must justify that the file is scratch, not that it is inconvenient.
- **NEVER poll a log waiting for a run.** Foreground + bounded `timeout`, read the output once. Exit 124 is a NAMED failure you report, then move on. **The previous wave was stopped by the operator for exactly this** — ten lanes each polling a MySQL log that never arrived.
- **Do not touch MySQL.** No `TELEFRAME_MYSQL=1`, no full-dial MySQL run. That is CI's job on ONE runner. You may READ the MySQL test files and reason about them.
- Every command carries a real timeout. Never an unbounded command.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error (429, dropped stream, timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
- Per path: what the diff does, whether it is load-bearing, your verdict (KEEP / REVERT / SCRATCH-DELETE), and the evidence.
- The suite results, with skips reported as skips.
- Your hand-checks: the claims you verified by reading, and what you found.
- Your ruling on `TmpRedProofControlHalfTest.php`.
- Whether `docs/schema/residue-reconcile-verdict.md` was right, partly right, or stale — and specifically which of its claims did NOT survive verification.
- `git status --short` at the end, so the integrator knows exactly what changed.

I'll start by registering myself and reading the existing verdict document.

Decisive finding already. Now dispatching read-only L2 verifiers in parallel while I run the covering suite.

While the L2 lanes run, my own hand-checks. First: the numbers the residue publishes.

The "RED ON PURPOSE / 171 failures" claim is dead — the gate is green. Collecting my L2 lanes.

Both L2s are in. Now my own hand-checks on the two load-bearing claims.

Both hand-checks confirm. Now the two edits my verdict implies.

All claims measured. Now the two edits my verdict implies.

Now the most dangerous item. Verifying its remaining published numbers first.

Now the dead "RED ON PURPOSE" block — the most dangerous item in the residue.

Now the verdict document — rewriting it as a verified record rather than inheriting it.

The write failed on a truncated string. Rewriting the verdict document completely.

Both L2 lanes collected, both terminal. Report follows.

## Verdict per path

| Path | Diff does | Load-bearing? | Verdict |
|---|---|---|---|
| `src/Schema/Mirror/MirrorTableResolver.php` | Comment correction: empty-base catalog entries 2→1 | No — comment-only, token stream byte-identical to HEAD | **KEEP** |
| `tests/Backfill/CrawlReachesMessageIdOneTest.php` | 701→37 lines; 5 cases moved to a trait | Yes — the seam split | **KEEP** |
| `tests/Backfill/CrawlToMessageIdOneCases.php` | The 5 moved cases, now shared | Yes | **KEEP** |
| `tests/Backfill/MultiEndpointHistoryLandsTest.php` | 669→~30 lines; 4 cases moved | Yes | **KEEP** |
| `tests/Backfill/MultiEndpointHistoryLandsCases.php` | The 4 moved cases | Yes | **KEEP** |
| `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | `use` reorder + 2 comment corrections | No | **KEEP** |
| `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` | 41→42 migration count | No (prose) | **KEEP + CORRECTED** → 52/269/35 |
| `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` | 178→175 + a "RED ON PURPOSE" block | No (prose) — but the block is **harmful** | **KEEP + CORRECTED** |
| `tests/MySql/CuratedDialMigratesOnMysqlTest.php` | Fixes `glob()` on a directory | **YES — real bug fix** | **KEEP** |
| `tests/MySql/TmpRedProofControlHalfTest.php` | — | — | **SCRATCH — DELETE** |
| `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` | The control-half gate | Yes | **KEEP** |
| `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` | MySQL seam for the trait | Yes, but broken (2 of 5) | **KEEP WITH FIX** |
| `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` | MySQL endpoint sweep | Yes, one vacuous loop | **KEEP WITH FIX** |
| 2× `PolymorphicRelations…` | — | — | **Already in HEAD** (888de609), not revertible |

**Nothing reverted.** No assertion weakened, no `markTestSkipped` added, no test deleted to reach green.

## `TmpRedProofControlHalfTest.php` — SCRATCH, DELETE

It is byte-identical to `ForeignKeysAreEnforcedOnMysqlTest.php` **except two lines**. Line 60 is the `finally` restoring the session after the control half: shipping restores `foreign_key_checks = 1`, the Tmp copy restores **`0`** — leaving the session permissive. So its line-76 insert *cannot* raise 1452, `$thrown` stays null, `assertNotNull` at :81 fails. **Red by construction.**

It encodes a real property — *"a negative FK assertion is only evidence if the same session demonstrably accepts an orphan when enforcement is off"* — but that property **already ships** in the sibling at lines 51–95. Keeping it duplicates a passing property under a second class name while being red. Nothing references it; the sibling is referenced 6+ times. Integrator should run `git rm tests/MySql/TmpRedProofControlHalfTest.php` — I could not, `tests/MySql/**` is read-only to me.

## Hand-checks (my own, by reading)

1. **`glob()` bug is real** — ran it: `glob("src/Laravel/Migrations")` returns the directory, `file_get_contents` on it returns `""`, so `$roots` was **empty** and every nested `assertContains` was vacuously green. Highest-value edit in the residue.
2. **Trait extraction is lossless** — hashed all 9 moved bodies from HEAD against the trait: all 9 identical.
3. **`migrationPaths()` is clean** — `array_merge([$dial], $offDial)`, `isInside()` filters both anchors ⇒ `$offDial === []`, no duplicate possible. The FKSQL-F4 bite-probe is defused.
4. **Rejected-row accounting is sound** — `$inserted++` (:719) sits *after* the decline `continue` (:713-717); no `inserted++` outside the `try`.

## The prior verdict doc: **partly right, stale where it counts**

Survived: the 31→29 fix, the `sources.context` fix, the `36`, the "one empty-base entry". Also: **the full `EveryClassifiedEndpoint…` file times out at 900s — exit 124, measured three times. I do not claim it green end to end.** 4 bounded spot-checks pass; the derived completeness gate is green.

Did **not** survive: `42 migrations` (now 52), `270 tables` (269), `36 catalogued` (35), and — worst — **"this gate is RED ON PURPOSE, Failures: 171," which is now false.** The backlog closed in `f7b09284`; `fixtureCoverage()` reads `required 175, present 175, missing 0`. A docblock saying "red on purpose" is a licence to ignore red — the next reader would walk past a genuinely broken ingest. Replaced, with the replacement rule stamped in.

Its method error: every number it got wrong describes **something that moved after it was written**. All are now stamped with the command, not the conclusion.

## Defects found, reported not fixed (out of my mandate)

- **`CrawlToMessageIdOneCases.php:262,486,708-715`** hard-codes `PRAGMA`; MySQL has none. The `fkViolations()` seam the docblock declares at :35 **is never called** — the MySQL override at :90 is dead code. 2 of 5 cases cannot run on MySQL. Real refactor needed.
- **`EveryClassifiedEndpointIngestsOnMysqlTest.php:325`** — `continue` with no `assertNotEmpty($fixtures)`; empty fixtures ⇒ both terminal assertions vacuously green.
- **`src/Schema/Mirror/MirrorFactWriter.php:1371`** — `array_key_exists`, not a non-null test. A PK column **present but null** reaches `upsert()`. The docblock's "never a fabricated key" is true for a *missing* column, **false for a NULL one**. In `src/`, write path — forbidden to me.

## `git status --short` (mine: 2 files edited, 1 doc rewritten, registry line)

```
 M docs/agent-registry.md                    <- my registration line
 M src/Schema/Mirror/MirrorTableResolver.php <- inherited, KEEP
 M tests/Backfill/CrawlReachesMessageIdOneTest.php
 M tests/Backfill/MultiEndpointHistoryLandsTest.php
 M tests/Ingest/EveryClassifiedEndpointIngestsTest.php   <- EDITED by me
 M tests/MySql/CuratedDialMigratesOnMysqlTest.php
 M tests/Schema/Mirror/FabricatedMediaKeyTest.php
 M tests/Schema/Mirror/RejectedRowCostsOneRowTest.php     <- EDITED by me
?? docs/schema/residue-reconcile-verdict.md              <- REWRITTEN by me
?? tests/Backfill/CrawlToMessageIdOneCases.php
?? tests/Backfill/MultiEndpointHistoryLandsCases.php
?? tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php
?? tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php
?? tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php
?? tests/MySql/TmpRedProofControlHalfTest.php   <- DELETE (integrator)
```

(`docs/decisions.md` and `docs/schema/mirror-relation-graph.md` changed under me — sibling lanes committed during my run; not mine.) Migrations, `UpdateIngestor`, dial pins, relation graph: **untouched**, verified by empty `git diff --stat` on those paths. No commit, no `git add`.
