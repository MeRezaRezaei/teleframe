# CI shard partition rot — 642 tests unsharded, repaired (2026-10-23)

## The defect, measured

`php bin/verify-shard-partition.php` at `dfd7d35e`:

```
FAIL  DROPPED: no shard runs MeRezaRezaei\Teleframe\Tests\Schema\ValidatorGeneratorKillsTest::test_curated_both_sections_emit_both
... (642 lines)
SHARD PARTITION BROKEN — 642 problem(s). A shard that silently loses tests is worse
than a slow job, because a slow job is obviously slow.
rc=1
```

All 642 are in `tests/Schema`, and all of them belong to the **41 test files
created by the mutation kill campaigns** (`*KillsTest.php`, `*FocusedTest.php`):
`TeleframeSchemeLoaderKillsTest` 64, `MirrorCatalogKillsTest` 63,
`HorizontalEntityRelationsKillsTest` 43, `TlParserKillsTest` 39, and 37 more
files. `ci/phpunit-shards.json` enumerates individual paths (176 of them, 8
shards) and was never updated when those files landed.

**Blast radius.** `bin/run-phpunit-shard.php:88-111` proves the partition before
running any shard and exits `FATAL: the shard partition is BROKEN, so this shard
is not a gate.` — so the whole sharded PHPUnit job would fail at the proof step.
That is loud rather than silent, and it is still CI-red at HEAD: every kill test
committed in `e3527e27` and `efe84791` was invisible to the suite. The failure
stayed invisible only because GitHub CI has not run — GitLab's `publish-public`
mirror has been returning HTTP 502 since this work started.

**Why it rotted.** The gate that catches this (`verify-shard-partition.php`,
wired into `bin/friction-gate.php:732`) is enforced in CI, and CI was dark. No
local step required the list to be updated when a test file was created.

## The repair

1. Measured the whole missing set in one run — `/tmp/measure-shard.xml`, the 41
   files collected exactly as `phpunit.xml.dist` collects them:

   ```
   Time: 00:32.256, Memory: 115.00 MB
   OK (642 tests, 21164 assertions)
   ```

   32.3 s for all 642 tests means the total added wall time is ~4 s per shard if
   spread evenly — negligible against `ci/shard-budgets.json`.

2. Appended the 41 files to the eight shards in a deterministic round-robin
   (sorted by path), one file per `<shard>` slot, so no shard absorbs a
   disproportionate share and no file is listed twice.

3. Re-ran the gate:

   ```
   SHARD PARTITION OK — every collected test is run by exactly one shard

     shard-1                        257 tests
     shard-2                        394 tests
     shard-3                       1390 tests
     shard-4                        529 tests
     shard-5                       1261 tests
     shard-6                        406 tests
     shard-7                       1417 tests
     shard-8                        688 tests
   rc=0
   ```

   Red (642 problems, rc=1) then green (rc=0) on the same command — the gate was
   observed failing before it was observed passing.

4. `php bin/friction-gate.php` (fast tier): `10 ran, 0 failed, 10 ci-tier
   check(s) in the inventory and not run here.` rc=0. The same tier reported one
   failed check before the repair.

## Files

- `ci/phpunit-shards.json` — 41 paths added across shard-1..shard-8.
- No source or test file changed; no test was dropped, renamed or rewritten.

## Not done here

- `ci/shard-budgets.json` / `ci/shard-timings-raw.tsv` were **not** re-measured:
  the added 32.3 s is spread across eight shards, and AGENTS.md forbids running
  the full suite locally. The budget rows remain statements about the 2026-10-17
  tree, as their own `_revalidation` note already says.
- Running an individual shard end to end (`bin/run-phpunit-shard.php shard-N`)
  is CI's job; the partition proof plus the all-41-files suite run above are the
  local evidence.
