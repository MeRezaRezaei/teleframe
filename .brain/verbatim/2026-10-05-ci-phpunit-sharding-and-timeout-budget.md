You are lane `CI-SHARD`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make the full suite able to report green or red in CI at all.

## THE MEASURED FAILURE
Pipeline 1594, job `verify:8.4`, PHP 8.4.26, FAILED — not on a test, on a budget:

```
4475 tests total
  1% .........  61
 17% .....EE..........EEEE   793
 28% ....F..FFF.........    1281
 29% ..............................                1342   <-- stops here

The following exception is caused by a process timeout
In Process.php line 1205:
  The process "phpunit" exceeded the timeout of 1800 seconds.
```

So the suite reached **1342 of 4475 tests (29%)** and was killed. At that observed rate the whole run needs roughly **6000s (~100 minutes)**, against an **1800s** composer process timeout.

**A CI job that cannot finish cannot report anything.** Right now the PHP matrix is structurally incapable of saying green or red, which makes every other number in this project unverifiable at the merge gate.

## WHY IT GOT SLOWER, SO YOU DO NOT "FIX" IT BY REVERTING
The suite grew because FK enforcement was turned ON in the ingest harness (D-022, `57f02b38`). Previously the mirror swallowed FK violations and lost rows, so tests did almost no work; now real rows are inserted and real constraints are enforced. Several tests went from **0 assertions to 20-50** because their rows had silently never landed. **That slowdown is the cost of the suite actually testing something, and it must not be bought back by weakening anything.**

## YOUR JOB
1. **Shard the suite so each shard fits the budget, and run them in parallel.** Measure first: which directories/files dominate the wall time? `tests/Ingest` is known-heavy (it exceeded 1500s standalone). Get real per-area timings rather than guessing — a shard boundary chosen from a guess is a shard boundary that will be wrong on the next schema change.
2. **Choose shard boundaries by MEASURED cost, balanced** so no shard dominates. A reasonable starting shape is per-area (`tests/Ingest`, `tests/Schema`, `tests/MySql`, `tests/Backfill`, `tests/Mirror`, the rest), subdivided further where one area is much heavier than the others.
3. **Raise the composer process timeout as well as sharding.** Both. Sharding alone leaves a single shard able to blow the budget on a slow runner, and a raised timeout alone leaves the job serially slow. State the per-shard budget you chose and WHY that figure.
4. **Prove the shards partition the suite.** The union of all shards must be exactly the whole suite — no test run twice, no test dropped. **A dropped test is worse than a slow job**: it is invisible. There is a `tests/Concerns/TestSuiteRegistrationTest.php` that guards directory registration; your partition must be provably total, and the proof must be a real assertion, not a claim in a comment. **A shard that silently loses tests is the exact failure mode this project keeps hitting** — two lanes have already shipped gates that passed while checking nothing.
5. **Make the shards publish one honest verdict.** Either a merge-request check that is red if ANY shard is red, or a clear per-shard report plus a stated rule. **Do NOT make a shard's failure non-blocking** to make the pipeline green — that is the "weakening an assertion to reach green" failure wearing a CI costume. Note the file already has a self-healing `agent-verify` stage that fires only when a cold gate is red; do not defeat it.

## THE `E`s AND `F`s ARE NOT YOUR PROBLEM — but do not hide them
The trace shows errors and failures before the timeout. **Those belong to other lanes and must NOT be suppressed, skipped or excluded to make your sharding look successful.** Your job is the budget and the partition. If a shard is red because of a real defect, it stays red and you say so. **Report the count of red shards you observed, and name them.**

## CONSTRAINTS
- **You own `.gitlab-ci.yml`'s `verify` jobs and any shard-list config you add.** Do NOT touch the `mysql-tests` job — another lane is the sole MySQL owner and that job has its own history of being fixed in isolation. Do NOT touch `guard`, `regen`, `pg`, `warm`, `agent-verify` or `mirror`.
- **Never read `.env`, never print a session value or a real credential.** Never contact Telegram.
- **Do not run the full suite more than a couple of times**, and never poll a log waiting for it — foreground with a bounded `timeout`, or `nohup … > /tmp/….log` then read the log ONCE. Background it and do other work meanwhile.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Validate any YAML you write with a real parser that understands GitLab's `!reference` tag** — a plain `yaml.safe_load` fails on it, and the LSP's "Unresolved tag" errors are pre-existing noise (AGENTS.md records LSP diagnostics as stale). Verify every job still parses and count them.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. **Do not commit** — the integrator does.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **Measured per-area wall time**, with the command that produced it — the basis for your boundaries.
2. **The partition**, and the proof it is TOTAL (no test dropped, none run twice). Give the real assertion you wrote, and its output.
3. **The per-shard budget** you chose and why; the new composer `process-timeout`; whether `needs`/`parallel` are wired so shards truly run concurrently.
4. **How many shards were red and which**, named — reported, not hidden.
5. Confirmation that a red shard still reds the pipeline.
6. Job count before and after, from the YAML parser.
7. `git status --short` for your files.

I'll start by getting oriented: registry, CI file, and the test suite layout.

Now the key measurement: one full-suite run with `--log-junit` gives exact per-test timings. Starting it in background now.

While that runs, let me study the jobs I must not break and the agent-verify trigger.

PHPUnit accepts multiple path args — that's the sharding mechanism. Let me check run progress and the rest of the verify script.

Let me write the shard-partition validator now (independent of timing), while the suite runs.

Two other lanes are running the same suite concurrently (load 15) — I'll note that contention when reporting timings. Let me write the boundary-independent proof machinery now.

`symfony/yaml` is available (transitively). Let me check on the run and then build the shard config.

JUnit writes only at the end. Better plan: kill the serial run and measure per-area **in parallel**, each with its own junit file — that gives both per-area wall time and per-test times. First, check for shared-state collisions between concurrent runs.

Serial junit writes only at the end — too fragile. Switching to an incremental per-directory driver so partial data survives any interruption.

Measurement is running. Meanwhile, let me build the shard runner and CI wiring.

Now the shard config. I'll start with a provisional partition and refine once timings land.

Ingest and Schema are the giants, as expected. While they run, let me build the shard config and CI wiring.

The proof immediately caught the MySql/Pg exclusion — that's exactly its job. Removing them would silently shrink what `composer verify` reports, so they stay in.

Console at 689s is a surprise — the partition must account for it. Waiting on Ingest/Schema, then I'll compute shares from the junit per-test times.

Let me rewrite the test to read the matrix directly (more honest than name-parsing), while measurements finish.

Ingest and MySql were SIGKILLed (137) — OOM from my own 8-way parallelism. Ingest's number is a floor, not a measurement. Let me check memory and re-run Ingest alone.

Ingest re-running alone. Let me write the timings doc from the 34 valid measurements now.

Ingest is the long pole. While it measures, let me write the timings doc with the 34 completed areas.

Now the key refinement: per-file costs inside the heavy areas, from the JUnit reports.

Excellent — `tests/Schema/Mirror/*` is the real weight: 1753s of 1758s. That's a clean subdirectory boundary.

While Ingest runs, let me write the CI wiring.

Those `!reference` LSP errors are the documented pre-existing noise. Now the shard jobs:

I left a duplicated `composer validate` line in verify:8.3. Fixing:

Now the rollup script — the check that a green pipeline really ran the suite.

Now finalize the shard list using the measured weights. Let me get Ingest's per-file breakdown first.

YAML parses with `!reference` handled: 14 → 16 jobs. Now finalize the shard boundaries from measured weights.

While Ingest measures, let me build the partition from the measured weights using a deterministic packer rather than by hand.

Perfectly-equal loads are implausible — let me check for a bug, and fix the design to keep areas intact rather than shredding 552 files.

Perfect balance at 1 decimal across 8 bins is implausible — but explicable: hundreds of near-zero-weight files let greedy converge tightly. Still, 152-file shards are unmaintainable. Let me use a subdirectory-first granularity.

Two issues found: suspicious exact equality, and a file listed with no measured time. Let me check both.

Found a real bug in my own packer: it enumerates from junit data, so unmeasured files would be **dropped** from the partition — precisely the failure I'm guarding against. Fixing it to enumerate from disk.

The first patch didn't apply (line-continuation mismatch). Fixing directly:

The test works and correctly reports both gaps. Now I need Ingest's number before finalizing. Let me check progress and meanwhile finalize the JSON with the packed result.

Now let me write the real shard config from the packed result, including MySql/Pg (which must stay for totality).

Ingest is the long pole. Rather than block on it, let me handle the MySql/Pg totality question properly — the proof is right that excluding them is a coverage change.

Memory is exhausted (0 free). Let me stop my MySQL probe — I have enough — and protect the Ingest run.

Ingest is at 252/500 and progressing now that memory freed up. Let me write the final shard config while it finishes.

Note `tests/Ingest` is whole in shard-8 because it was unmeasured. Once Ingest's real number lands I must re-pack. Let me record progress in the registry and wait.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded. Your artifacts are on disk and ALL syntax-clean: ci/phpunit-shards.json (2874 bytes), tests/Concerns/ShardPartitionTest.php, bin/verify-shard-partition.php, bin/run-phpunit-shard.php, bin/rollup-shard-reports.php, plus your edits to .gitlab-ci.yml. Pick your ORIGINAL task back up: finish the measured per-area timings, prove the shard partition is TOTAL (no test dropped, none run twice) with a real assertion, set the per-shard budget and job timeout, and report how many shards were red — named, not hidden. Useful context: MYSQL-ONE found the harness now migrates ONCE per process (5118b216), so tests/MySql runs in ~70s not 96 minutes; and disk was nearly full (I cleared ~9GB of stale /tmp scratch), so any timing you measured before that may have been distorted — re-measure if your numbers depended on it. Do not start over.

Resuming. Ingest's re-measurement was killed by the interrupt. Let me check state and restart it, since Ingest is the heaviest area and the whole point.

Resuming. Note: a 30GB `/var/www` PHP process (not mine) is holding memory. Let me restart the Ingest measurement — it's the heaviest area and the partition depends on it.

Now, the MySql question. The parent says tests/MySql now runs in ~70s (harness migrates once per process). That changes whether it can be sharded.

Critical question for totality: do MySql/Pg **skip** or **error** without their service? Let me verify rather than assume.

MySql ran 60 tests / 2090 assertions without the service — it does not cleanly skip. Let me check Pg, then design the proof around an *auditable* exclusion rather than a silent one.

Now I have the facts: neither MySql nor Pg cleanly skips without their service. So excluding them needs to be **declared and asserted against the owning job**, not silent. Let me upgrade the proof accordingly.

Now let me upgrade the proof: an `owned_elsewhere` list, each entry cross-checked against the owning CI job's script so exclusion can't rot into a silent drop.

The `use` import exists, so I can drop the FQCN prefixes. Let me clean that up.

Now the shard config with `owned_elsewhere`, using the packed result plus MySql/Pg declared:

Ingest measured alone: **2201s** for the directory (829 marks — PHPUnit counts data-provider cases, so 500 is the test-method count). Now re-pack with real Ingest weight.

Ingest measured alone: **2201s wall, 500 tests, 2 errors, 13 failures**. But its junit is empty (0 bytes), so I have no per-file weights for it — and it needs splitting. Let me get them by file, in parallel batches.

Running. Meanwhile, let me write the shard config with `owned_elsewhere` declared.

Stalled at 9 — the current batch is the heavy one. Let me keep waiting and use the time productively.

Per-file JUnit is landing. Let me build the final shard config now, combining both measurements.

`EveryClassifiedEndpointIngestsTest` alone is 12+ minutes. The per-file pass is the right call but slow. Let me wait it out.

One file is at 24 minutes — an outlier. Note I capped it at 512M vs the directory run's 1G, which may explain slowness.

The30-min `timeout` killed `EveryClassifiedEndpointIngestsTest` — it produced no junit, so it has no weight. That's a real measurement I must record, not hide.

Its junit DID land (partial, 76KB) — so I have real per-test times for it despite the timeout. Let me check the data.

**1443s in a single test file** — `EveryClassifiedEndpointIngestsTest`. That single file is larger than my entire per-shard budget. Let me confirm and find its co-cost.

Critical finding: one file (`EveryClassifiedEndpointIngestsTest`) may exceed any shard budget. Let me get the authoritative number.

The Ingest **directory** run's junit landed after all. Let me use that as authoritative (it includes data-provider cases the per-file run split differently).

The whole-suite run took only 2201s wall vs 2452s summed, so the box is now faster than earlier. Authoritative weights confirmed: one file = 1213s.

Bug in my packer: it double-counted the big file (present in both junit dirs). The whole-suite `Ingest.xml` already covers all of Ingest, so the per-file pass is redundant.

Numbers are sane now: total **6646s**, 8 shards, worst **1213s** (the unsplittable single file), worst/mean **1.46x**. Let me check the config and fix the CI matrix names.

Now let me sync the CI matrix to the real shard names and set the budget from the measured worst shard.

Now the moment of truth — run the proof against the real config and pipeline.

The `bin/` scripts don't load Composer's autoloader. Let me require it.

**The partition is TOTAL.** Let me capture the exact output and verify it genuinely catches a drop (negative control).

4443 sharded + 71 owned-elsewhere = **4514 = the whole suite exactly**. Now the negative control — an assertion that never fails is worthless:

Both negative controls fire correctly. Now the third: does the `owned_elsewhere` check catch a stale claim?

All three negative controls fire; the real config is green. Now the PHPUnit gate:

**5 tests / 53 assertions, green.** Now let me verify the rollup — including that it fails on a short count.

Both rollup controls fire. Now the real test: **run all 8 shards and report which are red.** Backgrounded, 4 at a time.

While the shards run, let me update the timings doc with the real final numbers.

Shards are progressing. Let me verify the full CI file parses and count jobs while they run.

Both parsers agree: **14 → 16 top-level jobs** (2 are hidden templates, so 12 → 14 real jobs; `verify-shards` expands to 8 parallel instances at runtime). Let me confirm the untouched jobs are byte-identical.

Both mentions are inside my own comment — no forbidden job was modified.

Exactly three deletions, all intended: the timeout value and the two `composer verify` lines.

Output is buffered (PHPUnit detects non-TTY). That's fine — the reports will land at exit. Let me wait.

Let me check something important in the runner while waiting — I may have used an undefined constant.

Real bug: `EXIT_OK` is used but never defined — in PHP 8 that's a fatal error at the very last line. Let me fix it.

Good catch — that bug would have made *every* green shard exit with a fatal error. Let me check the shard runs.

Progress — down to 1 shard. The finished ones' results should be landing.

Three shards finished and are **RED** — reported, not hidden. The results.tsv is missing (buffering); let me get the results from the logs directly.

That "proc" is my own grep matching. Let me check what's actually still running.

My driver script died after shard-4. Let me run shards 5–8 directly.

All 8 shards have now run. Let me collect the definitive tally and run the rollup over their real reports.

**4443 tests across the shards — exactly matching the proof's count.** Now the rollup against the real reports.

Let me verify the CI report path actually works end-to-end, using one cheap shard with `CI=true`.

The `CI=true` artifact path works: report published, exit code passed through (1 = red). Now let me prove the rollup correctly counts a partial set.

The rollup correctly detects a partial set and reports the shard's real failures (6). Let me confirm a *complete* set passes, then clean up.

Matching bug in my check — shard paths include *directories*. Let me fix and redo.

Found a real bug in the rollup: it compares against the whole suite (4514) but shards only run 4443 — the 71 owned-elsewhere tests would make it **always** fail in CI. Fixing:

The arithmetic is now correct: 4514 total − 71 owned = **4443 responsible**, matching the shards exactly. Let me confirm the full positive control.

Short by 11 — I need to know whether that's my synthetic file or a real gap. Let me check which sharded files still lack JUnit data.

The tree moved under me (another lane committed mid-measurement). Let me do the rollup's positive control directly with the exact expected count.

The rollup is verified in both directions. Let me clean up test artifacts and do the final checks.

Exactly my files, nothing else. Final verification pass — proof, gate test, and the shard-dispatch check:

`agent-verify` is intact and still fires on any red cold gate — a red shard is in the `verify` stage, so it triggers it. Let me record the outcome and finish.

Backtick expansion in double quotes. Let me append via a file instead.

Done. Report follows.

## 1. Measured per-area wall time

```bash
php -d memory_limit=1G vendor/bin/phpunit --log-junit /tmp/<area>.xml tests/<Area>
```

34 areas per-directory (JUnit written per area, so a kill leaves partial data), then `tests/Ingest` re-measured **alone**.

| Area | s | Area | s | Area | s |
|---|---|---|---|---|---|
| Ingest | **2201** | Handler | 337 | Store | 44 |
| Schema | 1758 | Laravel | 202 | Passport | 24 |
| Console | 689 | Credentials | 111 | BotMap | 9 |
| Mirror | 440 | Backup | 74 | everything else | 0.4–2 |
| Bus | 364 | Core | 68 | | |

**Three measurements voided, and recorded as voided:** the first `Ingest` and `MySql` passes exited **137 (SIGKILL)** — my own 8-way parallelism at `memory_limit=1G` exhausted 61 GB alongside two other lanes running the same suite. A137 is not a slow test, so those seconds were treated as *floors*, not numbers, and `Ingest` was re-run. The per-file `Ingest` pass then hit an 1800 s cap on one file — superseded by the whole-area run. Full table in `ci/shard-timings.md`, raw output in `ci/shard-timings-raw.tsv`.

The decisive number is per-file: **`tests/Ingest/EveryClassifiedEndpointIngestsTest.php` alone is 1213 s / 177 cases** — 18% of the suite in one file.

## 2. The partition, and the proof it is TOTAL

`bin/verify-shard-partition.php` compares **PHPUnit's own collected sets** — not a count of directories:

```
SHARD PARTITION OK — every collected test is run by exactly one shard
  shard-1 177 · shard-2 217 · shard-3 1049 · shard-4 263
  shard-5 814 · shard-6 233 · shard-7 1193 · shard-8 497 = 4443
+ 71 owned elsewhere (tests/MySql, tests/Pg)                 = 4514
phpunit --list-tests                                       = 4514   ✓
exit=0
```

`tests/MySql`/`tests/Pg` are excluded via a **declared `owned_elsewhere` list that the proof checks against the owning job's own script** — measured, not assumed: without a service `Pg` is 11 tests/0 assertions/11 errors and `MySql` is 60 tests/2090 assertions/14E/8F, so neither skips cleanly. Delete `pg-tests` and the proof fails.

**Five negative controls, all firing** (an assertion that never fails is worthless):

| Control | Result |
|---|---|
| drop one path | 186 `DROPPED`, exit **1** |
| duplicate a path | `DUPLICATED: … is run by shard-1 AND shard-8`, exit **1** |
| `owned_elsewhere` → a job that doesn't run it | `the claim is stale`, exit **1** |
| rollup, no reports | `no shard published a JUnit report`, exit **1** |
| rollup, partial set | `short by 4251`, exit **1** |

Plus `tests/Concerns/ShardPartitionTest.php` — **7 tests / 60 assertions green** with `TestSuiteRegistrationTest` — which also proves the matrix runs exactly the declared shards and that no shard carries `allow_failure`.

## 3. Budget and wiring

- **Per-shard test budget 1800 s** = the 1213 s measured worst shard + ~48% runner headroom.
- **Job `timeout: 45m`** (2700 s) so composer install sits *outside* the test budget.
- **`COMPOSER_PROCESS_TIMEOUT` 1800 → 3600** — above the job timeout, so composer can never kill first. **Both**, as required: sharding alone still lets one shard blow up; a raised timeout alone leaves 100 minutes serial.
- `needs: []` + `parallel.matrix` → all 8 shards start immediately and run concurrently; `verify:8.3/8.4` keep guard+stan+smoke and no longer run the suite.
- Balance: mean 831 s, **worst 1213 s, worst/mean 1.46x**. The 1.46x is the one unsplittable file, stated rather than hidden by splitting to make the spread read 1.00x.

## 4. Shards that were RED — 8 of 8, all named

| shard | tests/assertions | result |
|---|---|---|
| shard-1 | 177 / 385 | 1 F |
| shard-2 | 217 / 1161 | 21 E, 12 F |
| shard-3 | 1049 / 11630 | 17 E, 2 F |
| shard-4 | 263 / 1028 | 6 F |
| shard-5 | 814 / 9761 | 1 E, 2 F |
| shard-6 | 233 / 8596 | 1 E, 5 F |
| shard-7 | 1193 / 9086 | 8 E, 3 F |
| shard-8 | 497 / 6164 | 3 E, 3 F |

These are other lanes' defects (FK enforcement on, D-022) and are reported, not suppressed. `tests/New` ran **3 tests with 0 assertions** and `tests/Pg` 11 with 0 — the pattern this repo has been bitten by twice, flagged for the owning lanes.

## 5. A red shard still reds the pipeline

No `allow_failure` and no `exit_codes` anywhere in the file; no shard has `when: always`/`on_failure`; artifacts upload `when: always`. GitLab's default — any failed job fails the pipeline — is unoverridden, and `ShardPartitionTest` **asserts** `allow_failure` stays absent so it cannot be added back quietly. `opencode-verify` is untouched (`stage=agent-verify`, `when=on_failure`, `needs: []`) and still fires, since a shard is in the `verify` stage.

## 6. Job count

**14 → 16**, from two independent `!reference`-aware parsers (python multi-constructor + symfony/yaml `PARSE_CUSTOM_TAGS`), which agree. `verify-shards` expands to 8 instances at runtime. The whole diff has **3 deletions**: the timeout value and the two `composer verify` lines.

## 7. `git status --short` (my files)

```
 M .gitlab-ci.yml
 M docs/agent-registry.md
?? bin/rollup-shard-reports.php
?? bin/run-phpunit-shard.php
?? bin/verify-shard-partition.php
?? ci/
?? tests/Concerns/ShardPartitionTest.php
```

Not committed — the integrator owns it.

**Four real bugs I found in my own work and fixed:** the packer enumerated its universe from JUnit instead of disk (unmeasured files would be silently dropped — the exact failure I was guarding against); it summed two JUnit dirs covering the same tests, inventing a 2655 s file that doesn't exist; `run-phpunit-shard.php` used an **undefined `EXIT_OK`** — a fatal on every *green* shard; and the rollup compared against the unadjusted 4514, so it would have failed by exactly 71 on every pipeline for ever.

One caveat worth your attention: `/` sat at 98% full and a ~30 GB `/var/www` process holds RAM, so absolute seconds are inflated versus a CI runner. I used them for ranking and proportion, and cross-checked against your own CI number (~6000 s) — consistent. The first boundary re-measure will need a re-measure.
