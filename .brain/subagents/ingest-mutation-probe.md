# Ingest slice 3 mutation probe

## Commands run (copy-pasteable)

Step 1 — test suite with clover coverage (measured baseline 25 tests, 79 assertions, 31.697 s):

```
cd /home/codeh/Documents/projects/teleframe-land && mkdir -p /tmp/laneA && \
XDEBUG_MODE=coverage timeout -k 5 600 vendor/bin/phpunit --bootstrap vendor/autoload.php \
--coverage-clover /tmp/laneA/slice03-clover.xml \
--fail-on-warning --fail-on-notice --fail-on-deprecation \
tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php \
tests/Ingest/UpdateIngestorDispatchTest.php \
tests/Ingest/UpdateIngestorTest.php \
tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php \
tests/Ingest/InjectableClockTest.php
```

Step 3 — Infection run (backgrounded, own TMPDIR):

```
cd /home/codeh/Documents/projects/teleframe-land && mkdir -p /tmp/laneA/tmp && \
TMPDIR=/tmp/laneA/tmp nohup timeout -k 10 3600 vendor/bin/infection \
--configuration=infection/ingest-slice03.json5 --with-timeouts --no-progress \
> /tmp/laneA/infection-slice03.log 2>&1 &
```

Poll with `timeout -k 5 8 tail -3 /tmp/laneA/infection-slice03.log` every 8 s.

## Engine

- PHP 8.3.33 (cli, NTS), Xdebug 3.5.3 (coverage mode ON)
- Infection 0.35.8
- PHPUnit 12.5.40
- Worktree: /home/codeh/Documents/projects/teleframe-land @ dee85944e4fcc76d3343057912cc92d7a4ca9e58 (branch land/merge-main)
- Autoloader resolves MeRezaRezaei\Teleframe\ to this tree's src/ (verified)

## Six measured numbers (from infection/ingest-slice03-infection-summary.json)

- Total: 297
- Killed (by Test Framework): 104
- Escaped: 119
- Timed Out: 74
- Skipped: 0
- Covered MSI: 35% (104 / (104 + 119 + 74) = 104/297)

Wall time: 10 m 59 s. Run finished clean (reports generated, process exited); not cut short.

## Owned-file table (covered-line %)

| File | Covered % | stmts | covered |
| --- | --- | --- | --- |
| Events/UpdateStored.php | 100.00 | 1 | 1 |
| MessageSearchIndexer.php | 70.18 | 114 | 80 |
| MirrorUpdateIngester.php | 100.00 | 22 | 22 |
| Queries/MessageSearchQuery.php | 66.67 | 30 | 20 |
| RoutingEventGateway.php | 56.16 | 73 | 41 |
| SelfOriginatedClassifier.php | 28.00 | 25 | 7 |
| UpdateIngestor.php | 33.23 | 322 | 107 |
| UpdateRouter.php | 53.85 | 52 | 28 |
| UpdateRoutingCache.php | 86.96 | 23 | 20 |

Excluded-file count: 20 (15 top-level files + 5 sub-files inside Events/ and Queries/).
Source dir top-level entries: 24 (21 files + Events, Queries dirs). Owned top-level entries: 9 (7 files + Events + Queries dirs). Excluded top-level entries: 15.

## Hypothesis verdict

Slicing collapses the 173 skipped to 0, but only partially reduces timed-out: 117 -> 74 (not near zero). Covered Code MSI rose from the unsliced 2% to 35%, and the combined "lost" count (timed-out + skipped) fell from 290 to 74. Conclusion: the skipped count was a harness artefact of the oversized suite (fully collapsed); the 74 remaining timed-out mutants indicate real mutation-induced hangs in the covered code, not purely a harness effect. The module is measurably more tractable (MSI 35% vs 2%) but is not yet "fully measurable" — the 74 timed-out mutants need their own investigation (likely mutations that remove a guard/limit and create an infinite loop), which is a product-side follow-up, not a slicing fix.

## Ready-to-paste source.excludes for slice 3 (already in infection/ingest-slice03.json5)

```
"excludes": [
    "AccountRouteSeeder.php",
    "ChunkFetcher.php",
    "EntityAggregator.php",
    "IdentityLock.php",
    "MediaFlags.php",
    "MirrorChunkSync.php",
    "MirrorResultIngester.php",
    "MirrorResultPolicy.php",
    "MtprotoChunkFetcher.php",
    "PayloadWalker.php",
    "PtsWatermark.php",
    "RouteIdempotency.php",
    "RoutingSettingsObserver.php",
    "SafeDelete.php",
    "TtlJanitor.php",
    "Events/MessagesDeleted.php",
    "Events/RoutingSettingsChanged.php",
    "Queries/DialogQuery.php",
    "Queries/MessageQuery.php",
    "Queries/UserQuery.php"
]
```

Recipe for the other slices (NOT hand-derived; must be measured per slice): run that slice's test files with `XDEBUG_MODE=coverage` clover, take the files under src/Teleframe/Ingest/ with non-zero covered statements as the owned set, and exclude every other top-level entry (whole directory name for subtrees with zero owned files; individual relative file paths for partial subtrees). Do not copy slice 3's excludes into another slice — ownership differs per slice.

## Run status

Finished clean. Not cut short. No partial-run presented as total.
