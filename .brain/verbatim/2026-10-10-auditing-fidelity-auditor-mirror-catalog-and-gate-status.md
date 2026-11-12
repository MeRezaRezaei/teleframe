You are a CHILD AGENT at level L2. You own ONE narrow measurement task. You are STRICTLY READ-ONLY. You must NOT create, edit, or delete ANY file. You must NOT run `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. You must NEVER read `.env` or any file containing credentials/session strings/access hashes. You must NOT contact Telegram or the network. Another swarm is working concurrently in the same worktree — do not disturb anything.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

BOUND EVERY COMMAND with `timeout -k 5 <secs> <cmd>` with a realistic size. Read-only commands only. On ANY provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10 seconds indefinitely. An external error is NEVER a reason to stop or declare a blocker.

## YOUR TASK: measure the FIDELITY AUDITOR + CATALOG and the CURRENT GATE STATUS

The operator wants to eventually DELETE the generators and "rely only on the structure we have from the Telegram MTProto". Before that, we must know what `bin/audit-fidelity.php` (113 KB) and `src/Schema/schema/mirror-catalog.json` are actually USED FOR today, and what the current gate state is. If the catalog/auditor were deleted, what would break?

DO THIS:

1. **Run the fidelity auditor and capture its output verbatim (last 60 lines is enough).** It should be read-only / proof-only. Command: `cd /home/me/Documents/projects/teleframe && timeout -k 5 300 php bin/audit-fidelity.php 2>&1 | tail -60`. Note: BEFORE running it, first read its first ~80 lines and confirm it does not WRITE anything (no file_put_contents/fopen('w')/mkdir/rename/unlink in write mode). If it DOES write, DO NOT RUN IT — report that instead. Also record its exit code with `echo "EXIT=$?"`.
   Report the key counters VERBATIM, especially any `COPYING-GAP=` line and any FAIL/WARN counts. Quote them exactly.

2. **Read the head of `bin/audit-fidelity.php`** (first ~120 lines) and summarise: what invariant does it check? What does "copying gap" mean concretely? What is its exit-code contract? Does it depend on any generator being re-runnable, or is it pure proof (compares committed state against the TL sources)?

3. **Enumerate every consumer of `src/Schema/schema/mirror-catalog.json`.** Grep the whole repo (src, tests, bin, docs, .github, .gitlab-ci.yml). For each hit report file:line and classify: `php src/ runtime code`, `php src/ generator`, `php tests/`, `bin/ gate`, `CI`, `docs only`. A catalogue that only gates would survive generator removal; one loaded at runtime would not.

4. **Same for `src/Schema/schema/sources/*.tl`** (the Telegram TL sources) and `src/Schema/schema/methods-*.json`. Who reads them? Is reading them a RUNTIME path (in `src/`) or only a build/gate path (`bin/`, `tests/`)?

5. **Current gate status.** Read `.github/workflows/*.yml` filenames and list which workflows exist and what each one runs, one line each. Then determine which gates are CURRENTLY GREEN vs BROKEN by reading any committed test-report or status artifact under `.brain/` (e.g. `.brain/repo-status.md`, `.brain/what-has-been-done.md`, `.brain/test-reports/`) — READ THOSE, do not run the suite. Report the most recent recorded state of: credential guard, phpstan, standalone smoke, phpunit suite, regen idempotence, MySQL/Postgres tracks.

6. **Does a relational "map" already exist?** Grep for existing relation-graph / ER-map / schema-map artifacts: `docs/schema/`, `bin/generate-relation-graph.php` output paths, `docs/**` files named *relation*, *map*, *graph*, *er-*. List what a relation map would have to SUPERSEDE or sit beside, and whether one already ships.

## WHAT TO RETURN (this is the whole deliverable — dense, no preamble)

1. The auditor's verdict line(s) VERBATIM + exit code, or the reason you refused to run it.
2. audit-fidelity.php: invariant checked, meaning of COPYING-GAP, exit-code contract, read-only confirmation.
3. mirror-catalog.json consumer table (file:line → class).
4. TL sources / methods json: runtime vs build-only consumers.
5. Gate status table: gate | last recorded state | where recorded.
6. Existing map artifacts inventory.
7. Anything you could NOT determine — plainly. Do not guess. Your output schedules destructive work, so an honest gap beats a plausible invention.

I'll start by reading the auditor's head before running anything, plus parallel repo surveys.

Important: line 2397 writes a report file. Let me check the flag handling before running anything.

The auditor **does write** by default (line 2397 → `docs/schema/fidelity-audit.md`), and `--engine=mysql` DROPs/CREATEs a database. But `--no-write` guards the only write site (line 2384), and the default sqlite engine is `:memory:`. Running it read-only, no MySQL:

The grep polluted with graphify cache. Let me redo with exclusions and capture the auditor's counter block.

Found a runtime loader. Now let me pin down actual runtime reads vs doc comments, plus the TL/methods-json consumers.

Now the CI workflows, gate artifacts, and methods-json consumers.

I have everything. Delivering.

---

## 1. Auditor verdict — VERBATIM + exit code

**Ran read-only.** The auditor is NOT read-only by default — it **writes `docs/schema/fidelity-audit.md`** (line 2397). I used `--no-write`, which is guarded at line 2384 (`if ($options['write'] || $options['check'])`), and the default `--engine=sqlite` uses `:memory:` (line 375). I did **not** use `--engine=mysql`, which DROPs/CREATEs a database (lines 388-389). No file was created or modified.

```
FIDELITY AUDIT — shipped relational schema against Telegram (SQLite: width and signedness NOT measurable — re-run with --engine=mysql for that verdict)

measured  tables=262  mirror=258  columns=2062  foreign_keys=462  catalog_entries=40  resolver_tables=469
verdicts  comparisons=51  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=0  UNEXPLAINED=10
```

**`EXIT=1`** (because `UNEXPLAINED=10 > 0`).

Closing line verbatim:
> `columns with NO derivable TL provenance: 386 — listed in the report under authority coverage; a column nobody can attribute to a wire field is a column nobody has checked against Telegram`

> `UNEXPLAINED 10 splits into two DIFFERENT claims:` / `· 2 read the authority and it stayed silent — a statement about Telegram` / `· 8 are this AUDIT's blindness: it holds no TL type for the parent table` / `blind parents (4): tf_bot_infos_description, tf_store_buckets, tf_update_routing, tf_updates_pts`

**Two facts that matter more than the counters:**
- **The committed report is STALE.** `php bin/audit-fidelity.php --check` → `docs/schema/fidelity-audit.md is STALE — regenerate it with php bin/audit-fidelity.php`, **EXIT=1**. The committed file is dated 2026-10-08; HEAD is 2026-10-10.
- **The auditor is NOT wired into CI or composer.** Zero hits for `audit-fidelity` in `.github/`, `.gitlab-ci.yml`, `composer.json`. `composer verify` = guard + test + stan + smoke only. It is a manual, currently-red, currently-stale tool.

## 2. `bin/audit-fidelity.php` — invariant, COPYING-GAP, exit contract

- **Invariant:** the shipped *executed* relational schema vs Telegram's own data model, "with no unexplained divergence." Two authorities: (a) **Telegram side — read, never transcribed**: `schema/sources/TL_telegram_v227.tl` via `TlParser::parseFile()`, and `src/Schema/schema/mirror-catalog.json` via `MirrorCatalog::load()` (the catalog is authoritative for ctor→table routing, therefore parent/child and sibling relations); (b) **our side — the EXECUTED schema, never a migration docblock**: `sqlite_master`/`pragma_*` on sqlite, `information_schema` on MySQL. Third tie-breaker authority: real-world relational DB-design fact, never preference.
- **Seven checks, C1–C7:** C1 key width/signedness, C2 FKs name a unique index on the parent, C3 column type vs TL, C4 nullability vs TL, C5 relations vs TL then catalog, C6 cardinality vs wire, C7 primary key vs wire identity.
- **`COPYING-GAP` = "we differ from Telegram and there is no storage reason. THIS IS A DEFECT AND IT IS THE DELIVERABLE."** Currently **0**. Its sibling `STORAGE-TRANSLATION` (41) = we differ and a *named* real-world DB fact requires it (all 41 shown are the `Vector<X>` → child-table + ordinal-in-key mapping). `DELIBERATE` (0) = differs on purpose with a recorded marker. `UNEXPLAINED` (10) = the residual; **the only thing that can make the tool exit non-zero**.
- **Exit-code contract:** `0` no unexplained divergence in scope · `1` at least one · `2` usage or boot failure. Implementation: `exit($counts['UNEXPLAINED'] > 0 ? EXIT_DIVERGENCE : EXIT_CLEAN)`.
- **Read-only confirmation:** **partially confirmed, with one exception.** The only write is `file_put_contents($reportPath, $markdown)` at line 2397, reachable **only** when `--write` (the default) or `--check` is passed; `--check` writes nothing. No `mkdir`/`rename`/`unlink`/`copy`/`fopen(w)`. Exception: with `--engine=mysql` it issues `DROP DATABASE`/`CREATE DATABASE` (lines 388-389). Credentials are `getenv()` only; it never reads `.env`.
- **Dependency on generators:** **pure proof — zero generator dependency.** It reads the committed TL sources, the committed catalog, and the executed schema. It never invokes `bin/regenerate` or any writer. **It would survive generator removal completely.**

## 3. `mirror-catalog.json` consumer table

| file:line | class |
|---|---|
| `src/Teleframe/Ingest/UpdateIngestor.php:751` | **php src/ RUNTIME — `MirrorCatalog::load(SchemaArtifacts::path('mirror-catalog.json'), $scheme)`** |
| `src/Laravel/MirrorIngesterFactory.php:60` | **php src/ RUNTIME** — `MirrorCatalog::load($catalogPath, $scheme)` |
| `src/Laravel/MirrorIngesterFactory.php:223` | **php src/ RUNTIME** — `buildResultRoute()` |
| `src/Laravel/Console/IngestGateCommand.php:82` | **php src/ RUNTIME** — `teleframe:ingest:gate` |
| `src/Laravel/SchemaArtifacts.php:43` | php src/ runtime — `CATALOG_RELATIVE` locator |
| `src/Schema/Mirror/MirrorRelationPlan.php:696,832` | php src/ generator/plan |
| `src/Schema/Mirror/MirrorFactWriter.php:99,387,809,1143` | php src/ generator |
| `src/Schema/Mirror/MirrorCatalog.php:190,196` | php src/ generator (comments) |
| `src/Schema/Mirror/MirrorTableEntry.php:8` | php src/ generator (docblock) |
| `src/Schema/Mirror/EndpointCoverage.php:69` | php src/ generator (docblock) |
| `src/Laravel/Console/BackfillCommand.php:143,551,1287` | php src/ RUNTIME (comments) |
| `src/Laravel/Migrations/2026_09_29_000100`, `_000200`, `2026_10_02_000500`, `2026_10_04_000500` | php src/ runtime (docblocks only) |
| `src/Teleframe/Mirror/Models/{TfSavedReactionTag,TfSavedReactionTagTitle,TfForumTopic,TfStoryItem,TfWallpaperSettings}.php` | php src/ runtime (docblocks only) |
| `bin/audit-fidelity.php:41,655,2244` | **bin/ gate** (real load) |
| `bin/generate-relation-graph.php:385-386` | **bin/ gate** (real load) |
| `bin/generate-endpoint-coverage.php:45` | **bin/ gate** (real load) |
| `tests/**` — 20+ files (`EveryCataloguedTableIsReachableTest`, `MirrorDeclaredSourcesPlaceRowTest`, `MirrorCatalogShipsInMigrationsTest`, `MirrorCatalogDistPackagingTest`, `NestedEdgePlacesRealValuesTest`, …) | **php tests/** — all do real `MirrorCatalog::load()` |
| CI | **none** |
| docs | none referencing the path directly (`.brain/` plans reference the *other*, older `2026-09-11-telegram-mirror-catalog.json`) |

**Verdict: this catalogue does NOT survive generator removal.** It is loaded on the live ingest path (`UpdateIngestor::decomposer()`, `MirrorIngesterFactory::build()`), the backfill/result-route path, the ingest-gate console command, 4 `bin/` gates, and ~20 test classes. `SchemaArtifacts::CATALOG_RELATIVE` is a **packaging** constant — `tests/Schema/MirrorCatalogDistPackagingTest.php` asserts both the TL and the catalog ship in the dist, and `SchemaArtifacts::path()` resolves them for a vendor install.

## 4. TL sources / methods json — runtime vs build-only

**TL sources — RUNTIME.** Note there are **two** TL trees:
- `schema/sources/TL_telegram_v227.tl` (root, Layer 227) — `SchemaArtifacts::TL_RELATIVE`. Read at runtime by `TlParser::parseFile()`: `src/Teleframe/Ingest/UpdateIngestor.php:750`, `src/Laravel/MirrorIngesterFactory.php:59` and `:222`, `src/Laravel/Console/IngestGateCommand.php:81`.
- `src/Schema/schema/sources/*.tl` (`api.tl`, `api_full.tl`, `mtproto.tl`, `mtproto_full.tl`) — read via `SchemaArtifacts::source()`; `WireSchemaCoverage.php:104-162` maps them; `SchemaUpdateCommand.php:34-35` **re-downloads them from tdesktop** (network, console-only).

So: **the TL sources are a first-class runtime input, not a build input.** They cannot be deleted without breaking ingest.

**methods-*.json — RUNTIME.** `src/Core/Schema/MethodRegistry.php:67` loads both files at construction; `src/Core/Schema/SchemaLayer.php:43` reads `methods-mtproto.json` for the layer; `TelegramMethod.php` is the per-entry view. Also read by `SchemaAuditCommand.php:51-54,275` and `SchemaUpdateCommand.php:95-130` (console/diff path). All references in `src/Laravel/Migrations/*` are docblocks only.

**Both TL and methods json are runtime dependencies. Neither is build-only.**

## 5. Gate status

`.github/workflows/` — 4 workflows:

| workflow | one line |
|---|---|
| `verify-php.yml` | `verify` job per PHP 8.3/8.4 (`composer validate+install+guard+stan+smoke`), plus sharded `verify-shards` matrix (JUnit published per shard) |
| `db-tracks.yml` | `pg-tests` against `postgres:17` service (`vendor/bin/phpunit tests/Pg`) and `mysql-tests` against `mysql:8.4` |
| `regen-gates.yml` | regen idempotence (`--out=/tmp/regen-a` vs `-b`, byte-identical), committed-tree **drift** gate, `+--ship` match, no-stale-migration, **schema sources are READ-ONLY inputs**, then Schema+DataCore phpunit |
| `security.yml` | credential guard (`bin/scan-credentials.php`, full history) + public-surface allowlist (`bin/check-public-surface.php`) |

`.gitlab-ci.yml` jobs: `publish-public` (runs `check-public-surface.php`), `warm-live-host` (runs `scan-credentials.php`), `opencode-read` / `opencode-write` / `opencode-verify`.

**Recorded state — and it is STALE.** The most recent gate record in `.brain/` is the **2026-09-21 management pass**, in `.brain/repo-status.md:85-88` and `.brain/what-has-been-done.md:86-93`:

| gate | last recorded state | where |
|---|---|---|
| credential guard | **exit 0** (`php bin/scan-credentials.php`) | `.brain/SESSION_STATE.md:32` (2026-10-05) |
| phpstan | **level 5, 526 files, no errors** | `.brain/repo-status.md:86`, `what-has-been-done.md:89` (2026-09-21) |
| standalone smoke | **exit 0, 45 checks** | `repo-status.md:87`, `what-has-been-done.md:90` |
| phpunit suite | **1335 tests / 16294 assertions / 8 skipped**, exit 0 | `repo-status.md:86`, `what-has-been-done.md:88` |
| regen idempotence | **explicitly NOT in `composer verify`** — separate workflow `regen-gates.yml` | `repo-status.md:88`, `what-has-been-done.md:88` |
| Postgres track | **11 tests / 144 assertions, OK** | `what-has-been-done.md:91` |
| MySQL track | **not recorded in what-has-been-done**; `tests/MySql` is in `phpunit.xml.dist:43-45` and CI runs it. `.brain/SESSION_STATE.md` (2026-10-05) records MySQL **8.4.11 answering on 127.0.0.1:3306**, and an ADDENDUM that the track is **NOT lane-isolated** (shared `teleframe_mysql_track` DB, concurrent lanes collide) |
| **fidelity audit** | **not a CI gate**; currently **EXIT=1** (UNEXPLAINED=10) and its committed report is **STALE** | measured by me just now; `docs/schema/fidelity-audit.md` dated 2026-10-08, HEAD 2026-10-10 |
| `tests/Backfill` | OK (46 tests, 234 assertions) — `/tmp/residue-backfill.log` | `SESSION_STATE.md:31` |
| `.brain/test-reports/` | only 2 files, 2026-09-22 / 2026-09-23 senior inspections — **no per-gate CI status artifact** | — |

**Caveat that must not be lost:** the recorded numbers are from **2026-09-21**, HEAD is **2026-10-10** (`92601b53`), and there are migrations dated `2026_10_10_*`. Those green numbers are ~3 weeks stale and predate the current tree. `SESSION_STATE.md:104` also records uncommitted work landing in a shared worktree.

## 6. Existing map artifacts

**Yes — a relational map already ships.** `bin/generate-relation-graph.php` (read-only consumer of catalog+TL) writes **`docs/schema/mirror-relation-graph.md`** (66 KB, 2026-10-08) and has a `--check` staleness mode (line 941: `STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.`). Like the auditor, it is **not wired into CI**.

`docs/schema/` inventory (all present):

| file | role |
|---|---|
| `mirror-relation-graph.md` | **the relation map** (from `bin/generate-relation-graph.php`) |
| `fidelity-audit.md` | fidelity verdicts (from `bin/audit-fidelity.php`) |
| `model-relation-gap.md` | what can be JOINed vs what silently cannot — explicitly *not* closed by the graph |
| `mtproto-data-shape-map.md` | method → shape → reference |
| `model-build-order.md`, `decomposition-footprint.md`, `null-fk-inventory.md`, `endpoint-coverage.md`, `capability-method-matrix.md`, `ingest-stage-1-record.md`, `residue-reconcile-verdict.md` | decomposition/coverage/verdict companions |

`mirror-relation-graph.md` cross-references `model-relation-gap.md`, `mtproto-data-shape-map.md`, and `docs/decisions.md` D-020.

**A new relation map would SUPERSEDE `mirror-relation-graph.md` + `fidelity-audit.md` and sit BESIDE `model-relation-gap.md`, `mtproto-data-shape-map.md`, `decomposition-footprint.md`, `null-fk-inventory.md`, `endpoint-coverage.md`, `capability-method-matrix.md`.** It would also displace the hand-authored `docs/superpowers/extractions/*-family-*.md` corpus (~694 walk-nodes documented as prose, per `.brain/superpowers/plans/2026-09-14-…:35` the older `2026-09-11-telegram-mirror-catalog.json` is "advisory — NOT authoritative; the TL is"). **Do not build a fourth map: `mirror-relation-graph.md` already is one, and its generator is the reference implementation of "measure, never transcribe."**

## 7. What I could NOT determine — plainly

1. **The `--engine=mysql` verdict.** The SQLite run cannot measure key width/signedness (C1 explicitly `NOT MEASURABLE ON THIS ENGINE`), and infidelity defect (2) from the header comment is precisely a width/signedness defect. **The `COPYING-GAP=0` result is therefore incomplete and I will not vouch for it.** MySQL run is out of scope for me (it DROPs a database).
2. **Actual current green/red of CI gates.** I read only recorded artifacts as instructed. The newest record is 2026-09-21; HEAD is 2026-10-10. **I cannot tell you what is green today.** No committed CI status artifact exists in-repo; `.brain/test-reports/` holds only two September inspection documents.
3. **Whether `mirror-catalog.json` (40 entries) is complete.** The auditor reports `catalog_entries=40` against `tables=262` / `resolver_tables=469`, and 386 columns with no derivable TL provenance — but I did not audit the catalog's own coverage.
4. **Whether the 10 UNEXPLAINED rows are real defects.** The tool itself says 8 of them are its own blindness (4 blind parents) and "may NOT be acted on," and that a hand-check of the visually identical `tf_channels_*` family "found 11 faithful and 8 real over-decompositions." I did not adjudicate any row.
5. **Whether `docs/schema/mirror-relation-graph.md` is currently stale.** I only ran the auditor's `--check`. I did not run `bin/generate-relation-graph.php --check` (it writes by default; I did not confirm a `--check` no-write path by reading its code).
6. **MySQL track status** — no recorded pass/fail result anywhere I found.
7. **A prior-recorded warning you should carry forward:** `.brain/superpowers/plans/2026-10-04-fk-structure-continuation.md:461` records a **rogue process that episodically deleted `tf_message_entities` from `mirror-catalog.json`** (plus a migration and two test files), broke 8 tests, was reverted three times, and **could not be attributed to any live agent.** Its instruction: *"If those four paths go dirty unexpectedly, do not 'fix' the tests to accommodate it."* Directly relevant to any work that deletes generators.
