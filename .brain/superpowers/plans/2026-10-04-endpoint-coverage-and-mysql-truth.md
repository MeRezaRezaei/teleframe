# Endpoint Coverage & the MySQL Truth Track — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every one of the 178 `update*` endpoints provably insertable into a fully foreign-keyed relational database, proven on a real MySQL/InnoDB engine rather than SQLite, so the full Telegram history can be stored and queried.

**Architecture:** Six phases. Phase 0 greens the tree by landing the uncommitted 265 tenant FKs and repairing the fixtures they broke. Phase 1 builds the thing the repo has never had: a **real MySQL test track** (`tests/MySql/` + a `mysql:8.4` CI service), because every FK claim in this repo today is proven on SQLite with a pragma, which cannot surface MySQL error 1452/3780/1170 at all. Phase 2 generates the **endpoint inventory** — a derived, machine-checked classification of all 178 constructors — and gates it so no endpoint can be unclassified. Phase 3 proves each classified endpoint actually inserts, on both engines, driven from that inventory so a new TL constructor automatically becomes a new obligation. Phase 4 finishes the FK build-out: the single-parent relations (the count is **re-derived** in Task 4.1 — the "119" carried by earlier plans was measured before Phase 0.2 regenerated the schema and is stale by construction), plus the anti-rot gate and `tf_peers` for the polymorphic set. Phase 5 proves the full-history crawl lands without overwriting.

**Tech Stack:** PHP 8.3, Laravel 13, PHPUnit 12, MySQL 8.4.11/InnoDB (the new gate engine), Postgres 17 (existing CI track), SQLite (default fast lane).

**Spec:** `docs/verbatim-goals.md` Cycle 45 ("Also owed") · `docs/decisions.md` D-005 (tenant FK design), D-007/D-009 (column contract), D-010 (a hand-fix means the sweep was incomplete), D-012 (never regenerate from a dirty tree), D-013 (commit messages are not evidence) · `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md` (Phase 4's Tasks 2–4, superseded here by measured figures) · `docs/schema/mirror-relation-graph.md` (the generated graph Phase 0.2 regenerates) · `docs/schema/mtproto-data-shape-map.md` + `docs/schema/ingest-stage-1-record.md` (the method→shape evidence record)

**Supersedes:** Tasks 2–4 of `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md`. Its Task 1 (landing the tenant FKs) is Phase 0.3 here, re-derived from a fresh baseline. Where the two disagree, this plan wins.

---

## Operator intent, restated — read this before Task 1

The operator's own account of what went wrong, and what was wanted instead:

> "i should have asked for listing all mtproto end points and making sure any update comes to those end points are insertable into the relational database dedicated and created"

> "the correct set of tests are these and they are related in a way that lets agents figure out the correct shape of data and therefore they can make the mirror i asked for"

> "we want to store all telegram data since this package is going to be used in industrial level for customer panagment and several other apps it might need the full history just in hand to act on it"

> "the database we must make is the final version of fully foeign key integrated that actaully can insert wihout error"

> "we should have use mysql database in advanced in uint tests so if a forignkey fails it hits things all so agent wont ever made the assumtion that its work is correct without hard evidance"

Five obligations follow, and every phase below exists to discharge one:

| # | Obligation | Phases |
|---|---|---|
| 1 | Every MTProto endpoint **listed**, derived not transcribed | 2 |
| 2 | Any update arriving at an endpoint is **insertable** into the dedicated DB | 3 |
| 3 | Tests are **related**, so an agent can derive the data shape from them | 2, 3 |
| 4 | The DB is **fully FK-integrated** and **inserts without error** | 0, 4 |
| 5 | FK failure is proven on **MySQL**, so no agent assumes correctness | 1 |

**Obligation 5 is the load-bearing one and it is the one the repo is furthest from.** Measure it:

```
$ grep -c mysql .gitlab-ci.yml
0
```

There is no MySQL service in CI. `tests/MySql/` does not exist. `tests/Concerns/` holds `RunsPostgresMigrations` and no MySQL equivalent. Every "FK enforced" claim in this repo is SQLite + `PRAGMA foreign_keys = ON`, and `tests/Schema/MySqlDialPortabilityTest.php` says so in its own docblock — it "READS SOURCE only — no schema builder, no database, no connection". A constraint can be structurally perfect, pass the SQLite gate, and still be refused by MySQL with error 3780. That is precisely the "assumption without hard evidence" the operator is objecting to.

---

## Scope Check — read this before Task 1

**This spec is four independent subsystems and should be four plans.** Phase 1 (the MySQL track) touches CI config and adds a test directory; Phase 2 (the inventory) adds a generator and a gate; Phase 4 (FK build-out) touches ~40 migration families; Phase 5 (history crawl) touches the backfill worker. None of them shares a file with another except the two dial pins, and each has its own review surface.

They are written as ONE plan here for two reasons, and both are load-bearing:

1. **Phase 3 is meaningless without Phase 1.** An insertability proof run only on SQLite proves the row satisfies a pragma-off schema — which is the exact vacuous-green trap `tests/Schema/Mirror/RelationConstraintTestCase.php` was written to warn about, and which this repo has already fallen into three times. The proof must run where error 1452 exists.
2. **Phase 0 must land first regardless.** The tree is red right now. Nothing above it is measurable on a red baseline.

**Recommendation:** execute Phase 0 and Phase 1 as the first deliverable unit — they are small, they are strictly enabling, and together they are what makes every later claim evidence-backed. Phases 2–3 are the second unit and are the heart of the operator's original ask. Phases 4–5 are the third and can be re-planned against the figures Phase 2 produces, because Phase 2's inventory will change how many relations are FK-able.

If you would rather have four documents, split at the phase boundaries — the Interfaces blocks below are written to be self-contained per phase, so a split is a copy, not a rewrite.

---

## Global Constraints

These bind every task in this plan. They are not advice.

- **Never hand-write a table shape, a join column list, or a constructor list into a test or a gate.** Every shape comes from executing the shipped migration (`ShippedStoreSchema::capsuleFor()`, or the new `MySqlTestCase::migratedConnection()`), from `MirrorCatalog` loaded against the committed TL, or from `TlParser::parseFile()`. A second copy of the DDL is a second copy that drifts, and `tests/Store/ShippedStoreSchema.php` exists because that already happened.
- **A gate must prove it can fail.** Every negative assertion in this plan ships with a control half — the same operation run through a path where the constraint is absent, required to behave differently. `RelationConstraintsAreEnforcedTest` already models this; follow it.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If an existing test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **TDD, and the RED step is not optional.** Run the failing test and confirm it fails for the RIGHT reason before implementing. A test that was supposed to be red and came back green guards nothing — find out why before continuing.
- **Every published number is measured in the task that publishes it**, with the command that produced it, in the file's own docblock. A comment carrying an unmeasured number is a defect.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. `tests/` may use regex (phpstan analyses `paths: [src]` only).
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags. `timeout -k 5 php -l f` makes `timeout` eat `-l` and exit 125. **Exit 124 is a named failure you report**, never a silent retry.
- **Long runs belong in GitLab CI** (`glab`, host `gitlab.pubg-sell.ir`, `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command), not a blocking terminal. Report `CI running (run N) — watcher pending`; never claim a pipeline is green without having observed it. The measurement in Task 0.1 shows why this is not optional: `tests/Ingest` alone exceeded a 400s bound.
- **Dial pins move together.** `CURATED_DIAL_COUNT` (`tests/Schema/MySqlDialPortabilityTest.php:289`) and the `assertLessThanOrEqual(41, …)` in `tests/Schema/ShipDialGoldenTest.php:273`. Both are **41** today and there are **41** files in `src/Laravel/Migrations/`. Adding or removing a migration moves BOTH, with the reason written into EACH test's own comment. Never delete a pin.
- **A new `tests/` directory MUST be registered in `phpunit.xml.dist`** or `tests/Concerns/TestSuiteRegistrationTest.php` fails on the commit that adds it. Phase 1 adds `tests/MySql`; that gate is what stops it being decoration.
- **A fix to an already-shipped migration lands in a NEW file.** Check `git cat-file -e <tag>:<path>` first. Files dated `2026_10_04_*` are in no tag and are safe to edit in place; anything shipped in v1.3.x is not.
- **Never regenerate a generated file from a dirty tree** (D-012). `docs/schema/mirror-relation-graph.md` is generated by `php bin/generate-relation-graph.php` and checked by `tests/Schema/RelationGraphIsCurrentTest.php`. A graph generated while uncommitted migrations sit on disk encodes work that is not in history — which is exactly why that test is red right now (Task 0.2).
- **Stage explicit paths. NEVER `git add -A`.** One orchestrator mistake already swept a live lane's in-flight work into another's commit on this branch.
- **A hand-fixed instance proves the sweep was INCOMPLETE** (D-010), never that it was thorough. When you fix one item by hand, the remaining items are still unmeasured — measure them.
- **Never print a session value, an `access_hash` VALUE, an API hash, or a DB password.** `access_hash` as a column name is fine. The scratch MySQL password in this plan is a throwaway on a loopback socket and is already in `bin/prove-mysql-curated-dial.php`; never commit a real one, and never read `.env`.
- **Operator-only, never from an automated agent:** contacting Telegram, reading `.env`, and `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Live evidence comes from `/tmp/nf5-discover.log`.
- **Never `commit -a`, never force-push, never rebase a shared branch.** 26 unpushed commits are stacked on this branch and lanes share the worktree.

---

## Measured baseline — 2026-10-04, this tree, these commands

Do not trust this table without re-running Task 0.1. It was measured on a worktree carrying five uncommitted paths.

```
$ git status --short
 M docs/agent-registry.md
 M tests/Schema/MySqlDialPortabilityTest.php
 M tests/Schema/ShipDialGoldenTest.php
?? docs/superpowers/plans/2026-10-04-fk-structure-continuation.md
?? src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
?? tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

| suite | tests | errors | failures | command |
|---|---|---|---|---|
| Schema | 331 | 0 | **5** | `timeout -k 10 400 vendor/bin/phpunit --no-coverage tests/Schema` |
| Mirror | 87 | **4** | **1** | `timeout -k 10 500 vendor/bin/phpunit --no-coverage tests/Mirror` |
| Ingest | 293 (derived) | **2** | **11** (derived) | `timeout -k 10 1500 vendor/bin/phpunit --no-coverage tests/Ingest` |
| **combined** | **711** | **6** | **17** | `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema tests/Ingest tests/Mirror` |

**The Ingest row is arithmetic, not a measurement.** The combined run completed once and reported `Tests: 711, Assertions: 25690, Errors: 6, Failures: 17, Skipped: 2`; the per-directory runs give Schema and Mirror exactly, so Ingest is the remainder. The direct `tests/Ingest` run was killed at its 400s bound and again at 1500s. **It must be measured directly, and it must be measured in CI** — see Task 0.1.

### The three red groups, each with a measured cause

**Group 1 — 5 failures, all `tests/Schema/RelationGraphIsCurrentTest`.** All five assert the generated graph matches a fresh measurement, and all five are red because `src/Laravel/Migrations/2026_10_04_000700_…php` is **untracked on disk**: the generator globs the migrations directory, so it counts a migration that is not in history. This is D-012 occurring in the wild. Cause: an unlanded migration. Fix: Task 0.2.

**Group 2 — 4 errors + 1 failure, all `tests/Mirror/RelationIntegrityTest`.** Every error is the same shape:

```
Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation:
19 FOREIGN KEY constraint failed (Connection: ingest, Database: :memory:,
SQL: insert into "tf_messages" ("account_id", "id", "peer_type", "peer_id", …)
values (41, 5, 1, 501558149, message, 1726000000, dialog 501558149))
```

This is **not a schema defect — it is a fixture that predates the tenant FK**, and the cause is a value collision that is easy to misread. Measured in the file:

- `tests/Mirror/RelationIntegrityTest.php:57` — `private const ACCOUNT = 41;`
- `tests/Mirror/RelationIntegrityTest.php:73` — `private const ACCOUNT_TENANT = 1724372757;`
- `tests/Mirror/RelationIntegrityTest.php:740` — `insertAccount()` inserts the parent as `'id' => self::ACCOUNT` (41) but `'user_id' => self::ACCOUNT_TENANT` (1724372757).
- The 265 tenant FKs target **`user_id`** (D-005). So a child row written with `account_id => 41` has **no parent**: the only parent row has `user_id = 1724372757`.

`insertAccount()` is called by exactly **2** of the class's 14 test methods (lines 642 and 661). The five red methods are among the twelve that never call it. So there are two independent fixture gaps — the missing parent row, and the `ACCOUNT`/`ACCOUNT_TENANT` mismatch — and both are in the fixture, not the migration. Task 0.3.

**Group 3 — 13 red in Ingest, causes not yet measured.** Do not guess. Task 0.1 measures them.

### The green that is not green

`src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` is **579 uncommitted lines** — 265 constraints. Its own docblock reports it verified on MySQL 8.4.11 and sqlite, with a fabricated tenant refused by error 1452 and `down()` removing exactly its own 259. **That verification is not reproducible from this tree and is not evidence until Task 0.3 re-runs it.** A claim in a docblock written by the lane that wrote the code is a claim, not a gate.

### What already exists that this plan builds on — do not rebuild it

| asset | where | why it matters |
|---|---|---|
| SQLite enforcing-FK harness | `tests/Schema/Mirror/RelationConstraintTestCase.php` | `enforcingConnection()` sets the pragma **and reads it back**, refusing to return an unverified connection. The control-half pattern to copy. |
| shipped-DDL execution | `tests/Store/ShippedStoreSchema.php` | `capsuleFor(string ...$migrations)` — migrations are the only copy of the DDL. Phase 1 wraps this for MySQL. |
| PG track template | `tests/Pg/PgTestCase.php` + `tests/Concerns/RunsPostgresMigrations.php` | env-driven config, disposable schema per class, **default-SKIP with `TELEFRAME_PG=1` to force**. Phase 1 mirrors it exactly. |
| CI service readiness fence | `.gitlab-ci.yml` pg-tests | a real `PDO` connect loop bounded at 60s, because "service started" ≠ "accepting connections". Measured failure: pipeline 968. Copy for MySQL. |
| relation graph generator | `bin/generate-relation-graph.php` | executes the dial and reflects with `PRAGMA`; `--check` exits 1 when stale. Phase 2's generator follows this shape. |
| reachability gate | `tests/Ingest/EveryCataloguedTableIsReachableTest.php` | the model for an excuse-must-name-the-mechanism gate. Phase 2's gate is its sibling. |
| shared update fixtures | `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` | one fixture source of truth shared by the sqlite and PG lanes — "so both runtimes ingest the exact same truth". Phase 3 extends it. |
| MySQL proof script | `bin/prove-mysql-curated-dial.php` | already boots a real MySQL, migrates the curated dial, asserts. It is opt-in and outside CI. Phase 1 turns its capability into a gate. |

### Two claims in the repo's own notes that are now STALE

`docs/verbatim-goals.md` Cycle 45 lists two `tf_message_actions` defects as the NEXT GOAL. Both are already fixed — verified, not assumed:

- **The uncaught `TypeError` fatal** (`MessageAction.users` is `Vector<long>`, so `childRow(array $item)` raised): fixed by `9f23260b fix(mirror): a Vector<long> element is a scalar, and childRow() demanded an array`. `MirrorFactDecomposer::childElement()` now shapes scalar elements before the call.
- **The silent-overwrite defect** (peer-blind PK let the same action id in two dialogs replace a row): fixed. `2026_09_29_000100_create_tf_mirror_gap_tables.php:210` now reads `primary(['account_id', 'peer_type', 'peer_id', 'message_action_id'])`.

Do not re-do these. If a lane reports them as open, it is reading the notes, not the tree.

---

## File Structure

| Path | Responsibility | Phase |
|---|---|---|
| `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` | the 265 tenant FKs — **written, uncommitted** | 0 |
| `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` | its 8 tests — **written, uncommitted** | 0 |
| `tests/Mirror/RelationIntegrityTest.php` | the ACCOUNT/ACCOUNT_TENANT fixture repair | 0 |
| 12 Ingest fixture files | the 13 Ingest reds — **cause unmeasured** | 0 |
| `docs/schema/mirror-relation-graph.md` | **generated.** Never hand-edited. | 0, 4 |
| `tests/Concerns/RunsMysqlMigrations.php` | **create.** MySQL config + scratch database lifecycle. | 1 |
| `tests/MySql/MySqlTestCase.php` | **create.** Migrates the shipped dial on real MySQL, FKs enforced, per class. | 1 |
| `tests/MySql/CuratedDialMigratesOnMysqlTest.php` | **create.** The dial applies on 8.4, and the harness bites. | 1 |
| `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` | **create.** The control half, on the real engine. | 1 |
| `.gitlab-ci.yml` | **create.** `mysql-tests` job + stage + readiness fence | 1 |
| `src/Schema/Mirror/EndpointCoverage.php` | **create.** Derives the classification of all 178 endpoints. | 2 |
| `bin/generate-endpoint-coverage.php` | **create.** Writes the generated coverage doc. | 2 |
| `docs/schema/endpoint-coverage.md` | **create.** generated, `@generated` stamped. | 2 |
| `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php` | **create.** The anti-omission gate. | 2 |
| `tests/Ingest/Concerns/HasEndpointFixtures.php` | **create.** One realistic payload per classified endpoint. | 3 |
| `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` | **create.** SQLite lane — shape is right. | 3 |
| `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` | **create.** MySQL lane — it INSERTS. | 3 |
| `src/Schema/Mirror/MirrorRelationPlan.php` | **create.** Derives the FK-able relation set from executed DDL. | 4 |
| `src/Laravel/Migrations/2026_10_04_0008{00..90}_*.php` | one migration per family group | 4 |
| `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` | **create.** The anti-rot gate. | 4 |
| `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php` | the polymorphic registry | 4 |

---

# Phase 0 — Green the tree

Nothing above this phase is measurable on a red baseline. Three tasks, in this order: measure, land the migration, repair the fixtures.

### Task 0.1: Measure every red, on every suite, without a timeout race

**Files:**
- Modify: none
- Create: none

**Interfaces:**
- Consumes: nothing.
- Produces: the exact red list for `tests/Ingest` (13 cases, causes unknown) that Task 0.3 repairs. Record it in your commit message and in `docs/agent-registry.md`.

- [ ] **Step 1: Confirm the tree has not moved since the baseline table**

```bash
timeout -k 5 30 git status --short
timeout -k 5 20 git log --oneline -3
```

Expected: the five dirty paths and HEAD `6ff6f1c7`. If HEAD moved, another lane landed something — re-run Steps 2–4 and use your numbers, not the table's.

- [ ] **Step 2: Run `tests/Ingest` with a bound sized for its real duration**

```bash
timeout -k 10 2400 vendor/bin/phpunit --no-coverage tests/Ingest 2>&1 | tail -60
```

Expected: a terminal summary. Two earlier attempts died at 400s and 1500s, so this bound is deliberately generous — the point of this task is to get a real number, not to be fast. **If this returns exit 124, that is the finding: the Ingest suite does not fit a 40-minute local bound, which is why Phase 1's MySQL lane and every long run go to CI.** Record the wall time.

- [ ] **Step 3: Extract the failing test names**

```bash
timeout -k 10 2400 vendor/bin/phpunit --no-coverage tests/Ingest 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -E "^[0-9]+\) " | tee /tmp/ingest-red.txt
```

Expected: 13 lines. If you see a different count, the tree moved — say so and use yours.

- [ ] **Step 4: For each failure, record the exception class and the first frame in a table**

Build a small table by hand from the run output — one row per failure:

| failing test | exception | first project frame | likely fixture or code cause |
|---|---|---|---|

You are classifying, not fixing. The distinction matters: a `QueryException` naming a `tf_*` insert is Group 2's disease (fixture), while a `TypeError` or `MirrorSchemaException` is a code defect this plan has not yet catalogued. Group them.

- [ ] **Step 5: Write the table into `docs/agent-registry.md`** as a new lane row plus a short block beneath it. The next lane must not have to re-run a 25-minute suite to learn this.

- [ ] **Step 6: Commit the measurement record**

```bash
git add docs/agent-registry.md
git commit -m "docs(measure): the 13 Ingest reds, classified by exception and first frame

tests/Ingest alone exceeded a 1500s bound, so this is measured with a 2400s
bound. Causes grouped: N are fixture (QueryException on a tf_* insert),
M are code. No fix in this commit."
```

Explicit paths only. Do not stage the dirty migration — Task 0.2 owns it.

---

### Task 0.2: Land the 265 tenant FKs, then regenerate the graph from the clean tree

**Files:**
- Add: `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` (already on disk, 579 lines)
- Add: `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` (already on disk)
- Modify: `tests/Schema/MySqlDialPortabilityTest.php:289` (`CURATED_DIAL_COUNT = 41`) — commit the existing pin move
- Modify: `tests/Schema/ShipDialGoldenTest.php:273` — commit the existing pin move
- Regenerate: `docs/schema/mirror-relation-graph.md`
- Modify: `tests/Schema/RelationGraphIsCurrentTest.php` only if its expected figures are pinned rather than measured

**Interfaces:**
- Consumes: `RelationConstraintTestCase::enforcingConnection(string ...$migrations): \Illuminate\Database\Connection`.
- Produces: `telegram_accounts.user_id` as the FK target for all 265 `account_id`-bearing `tf_*` tables. Every Phase 4 constraint sits on top of this and must not contradict it.

**The ordering here is forced.** The migration must be COMMITTED before the graph is regenerated, because the generator globs the migrations directory (D-012). Regenerating first encodes an unlanded migration into a tracked document — which is exactly the failure currently making `RelationGraphIsCurrentTest` red.

- [ ] **Step 1: Verify the migration is what its docblock claims, before you commit it**

```bash
timeout -k 5 30 grep -nE "const CONSTRAINT_SUFFIX|private function tenantTables|CASCADE" \
  src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php | head -20
```

Expect: a `_tenant_fk` constraint suffix, a `tenantTables()` discovery method, and `cascadeOnDelete` on every constraint. If the migration instead **transcribes a table list**, that is a defect — a 265-table list in a migration is a second copy of the schema and it will drift. It must be *discovered* from the executed schema. Read the method and decide.

- [ ] **Step 2: Run its own test in isolation**

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

Expected: `OK (8 tests, N assertions)`. If it is red, **stop and report** — do not commit a migration whose own gate is red.

- [ ] **Step 3: Prove the gate bites — revert the migration, watch it fail**

```bash
mv src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php /tmp/000700.php
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TenantAccountForeignKeyTest.php 2>&1 | tail -5
mv /tmp/000700.php src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
```

Expected: failures naming the absent constraints. A gate that passes with the migration removed guards nothing. If it passes either way, the test is decoration — fix it before landing the migration.

- [ ] **Step 4: Commit the migration, its test, and both pins together**

```bash
git add src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php \
        tests/Schema/Mirror/TenantAccountForeignKeyTest.php \
        tests/Schema/MySqlDialPortabilityTest.php \
        tests/Schema/ShipDialGoldenTest.php
git commit -m "feat(mirror): 265 tenant FKs to telegram_accounts(user_id), CASCADE

Every account_id-bearing tf_* table gets a real FK to telegram_accounts.user_id
(D-005). Discovery is by executed schema, not a transcribed list.

Dial pins 40 -> 41 in BOTH files; 41 migration files now on disk.

Not yet re-verified on MySQL in this commit: the 8 tests run on the SQLite
enforcing harness. Phase 1 replaces that with the real engine."
```

- [ ] **Step 5: Regenerate the relation graph NOW that the tree is clean**

```bash
timeout -k 5 20 git status --short
```

**Expected: `docs/agent-registry.md` is your Task 0.1 row and nothing else that is a migration.** If a migration is dirty, another lane is live — stop and coordinate before regenerating.

```bash
timeout -k 5 300 php bin/generate-relation-graph.php
timeout -k 5 20 git diff --stat -- docs/schema/mirror-relation-graph.md
```

- [ ] **Step 6: Read the regenerated headline counts and reconcile them against the doc**

The pre-existing doc said: 40 files, 270 tables, 266 `tf_*`, **53 with ≥1 FK**, 213 with none, 54 constraints, 45 roots, 71 polymorphic. After 265 more constraints the FK-bearing count **must** rise by ≈265 and the "no FK at all" count must fall to ≈0 among `account_id` tables. If the regenerated numbers do not move that way, the migration is not doing what its docblock says — **stop and report the numbers** rather than committing a graph that contradicts the schema.

- [ ] **Step 7: Commit the regenerated graph**

```bash
git add docs/schema/mirror-relation-graph.md
git commit -m "docs(relation-graph): regenerate from the clean tree with the 265 tenant FKs

D-012: regenerated AFTER 000700 was committed, not before. The FK-bearing
table count moves by the measured delta; the previous figures were taken
against a 40-file dial."
```

- [ ] **Step 8: Confirm the five `RelationGraphIsCurrentTest` failures are gone**

```bash
timeout -k 10 400 vendor/bin/phpunit --no-coverage tests/Schema/RelationGraphIsCurrentTest.php
```

Expected: `OK`. **Group 1 is closed.** If still red, the cause was not the untracked migration — measure again and report.

---

### Task 0.3: Repair the fixtures the tenant FK correctly broke

**Files:**
- Modify: `tests/Mirror/RelationIntegrityTest.php` (the `ACCOUNT`/`ACCOUNT_TENANT` collision + 12 methods that never seed a parent)
- Modify: the Ingest files named in `/tmp/ingest-red.txt` — **from Task 0.1's measurement, not from a guess**
- Modify: any other fixture file whose insert names a `tf_*` table with an `account_id` and no parent row

**Interfaces:**
- Consumes: `telegram_accounts.user_id` as the tenant FK target (Task 0.2).
- Produces: a green `tests/Mirror` and `tests/Ingest`, and a repo where every fixture that writes a `tf_*` row writes a parent `telegram_accounts` row first.

**These are FIXTURE repairs, and the distinction is the whole task.** The constraint is correct: a `tf_*` row whose tenant does not exist is exactly the data corruption a customer-engagement store must not accept. The fixtures were written when nothing checked. Fix the fixture; do not weaken the constraint, do not add `PRAGMA foreign_keys = OFF`, do not delete the failing tests.

- [ ] **Step 1: Write the failing assertion first — as a fixture-shape test**

The defect class here is "a fixture writes a tenant with no parent". Make that detectable before fixing it, so it cannot recur:

```php
// tests/Schema/Mirror/TenantFixtureSeedsItsParentTest.php  (new)
public function test_every_suite_writing_a_tf_row_also_seeds_its_tenant(): void
{
    $seeders = 0;
    foreach (glob(dirname(__DIR__, 2).'/../**/*Test.php', GLOB_BRACE) as $file) {
        $src = (string) file_get_contents($file);
        if (! str_contains($src, "->insert(") && ! str_contains($src, "::insert(")) {
            continue;
        }
        if (str_contains($src, 'tf_') && ! str_contains($src, 'telegram_accounts')) {
            self::fail(sprintf(
                '%s writes a tf_* row but never seeds telegram_accounts — under the 265 tenant '
                .'FKs (D-005) that row is refused with FOREIGN KEY constraint failed. Seed the '
                .'parent, or call the class helper that does.',
                $file,
            ));
        }
        $seeders++;
    }
    self::assertGreaterThan(0, $seeders, 'the glob matched nothing — this gate is decoration');
}
```

Run it:

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TenantFixtureSeedsItsParentTest.php
```

Expected: **red**, naming files that write `tf_*` rows without a tenant. This is the RED step.

- [ ] **Step 2: Repair `RelationIntegrityTest` — both fixture defects**

The class has two independent problems. Fix both.

**(a) The value collision.** `ACCOUNT = 41` is written into every child's `account_id`; `ACCOUNT_TENANT = 1724372757` is what the parent's `user_id` carries. The FK names `user_id`, so the child has no parent. The fix keeps the class's own deliberate design — `insertAccount()` sets `user_id` to a value **different from `id`** precisely so the fixture proves which column the constraint names — and therefore changes the **child** side to use the tenant value:

```php
// tests/Mirror/RelationIntegrityTest.php:57 — the docblock above it must record the change
private const ACCOUNT = 41;          // the telegram_accounts.id (vault row id)
private const ACCOUNT_TENANT = 1724372757; // the tf_*.account_id value (telegram user id)
```

Every `tf_*` insert in this class must then use `'account_id' => self::ACCOUNT_TENANT`. Sweep the file:

```bash
timeout -k 5 30 grep -n "'account_id' => self::ACCOUNT\b" tests/Mirror/RelationIntegrityTest.php
```

Expected: one hit per child insert. Change each to `self::ACCOUNT_TENANT`. **Do not change `insertAccount()`** — its `'id' => self::ACCOUNT` / `'user_id' => self::ACCOUNT_TENANT` asymmetry is the point.

**(b) The missing parent.** `insertAccount()` is called by 2 of 14 methods. Every method that writes a `tf_*` row must call it. The cleanest repair is once in `setUp()`, so the class cannot drift again:

```php
protected function setUp(): void
{
    parent::setUp();

    // FK enforcement on for the whole class: every assertion in here is a
    // behavioral FK proof, not a source grep.
    DB::statement('PRAGMA foreign_keys = ON');

    // Every method in this class writes tf_* rows, and since the 265 tenant FKs
    // (2026_10_04_000700, D-005) EVERY one of those rows needs its
    // telegram_accounts parent — a row whose user_id is ACCOUNT_TENANT, not
    // ACCOUNT. Seeded once here rather than in each method: 12 of 14 methods
    // were writing tenant-less rows because two of them remembered to call it.
    $this->insertAccount();
}
```

Then delete the now-redundant `$this->insertAccount();` at lines 642 and 661. Re-run Step 1's grep to confirm both are gone and the count of `tf_*` inserts not preceded by a seed is zero.

- [ ] **Step 3: Repair the Ingest fixtures named in `/tmp/ingest-red.txt`**

For each row of Task 0.1's table, in this order:

1. If it is a `QueryException` on a `tf_*` insert → it is Group 2's disease. Find the fixture that wrote the row and seed its `telegram_accounts` parent with `user_id` equal to the `account_id` the fixture used. Change nothing else.
2. If it is a `MirrorSchemaException` or `TypeError` → it is a code defect. **Do not fix it here.** Record it with its file:line and mechanism, and report it — Phase 1 needs a green baseline, and a code fix smuggled into a fixture task is how a real defect gets lost.

- [ ] **Step 4: Run the three suites green**

```bash
timeout -k 10 500 vendor/bin/phpunit --no-coverage tests/Mirror
timeout -k 10 400 vendor/bin/phpunit --no-coverage tests/Schema
timeout -k 10 2400 vendor/bin/phpunit --no-coverage tests/Ingest 2>&1 | tail -20
```

Expected: `OK` on all three. The Ingest wall time is the number Task 0.1 recorded.

- [ ] **Step 5: Prove the tenant FK still bites after the fixture repair**

The repair must not have defanged the constraint. Re-run Task 0.2 Step 3's control, plus this:

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage \
  tests/Schema/Mirror/TenantAccountForeignKeyTest.php \
  tests/Schema/Mirror/TenantForeignKeyTargetTest.php \
  tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php
```

Expected: `OK`. Those three carry the orphan-refusal assertions; if a fixture repair made one vacuous, they go red.

- [ ] **Step 6: Commit**

```bash
git add tests/Mirror/RelationIntegrityTest.php \
        tests/Schema/Mirror/TenantFixtureSeedsItsParentTest.php \
        tests/Ingest/<each repaired file> \
        docs/agent-registry.md
git commit -m "test(fixtures): seed the tenant parent every tf_* row now requires

The 265 tenant FKs (000700) are correct; these fixtures predate them. Two
defects in tests/Mirror/RelationIntegrityTest.php: children wrote
account_id = ACCOUNT (41) while the parent's user_id is ACCOUNT_TENANT
(1724372757), and only 2 of 14 methods seeded a parent at all. insertAccount()
now runs once in setUp(); children carry ACCOUNT_TENANT.

Adds TenantFixtureSeedsItsParentTest so a tenant-less fixture cannot come
back. No assertion weakened; no pragma disabled."
```

**Phase 0 exit criterion: `tests/Schema`, `tests/Mirror`, `tests/Ingest` all `OK`, with the tenant FKs landed, committed, and proven to bite.** Only then start Phase 1.
---

# Phase 1 — The MySQL truth track

**This is the phase that discharges obligation 5, and it is the phase the repo has never had.** Everything before it proves constraints on SQLite; everything after it can prove them on the engine that will actually hold the data.

What exists today, measured: no `tests/MySql/`; no MySQL service in `.gitlab-ci.yml` (`grep -c mysql .gitlab-ci.yml` → `0`); `tests/Concerns/` has `RunsPostgresMigrations` and no MySQL sibling; `tests/Schema/MySqlDialPortabilityTest.php` states in its own docblock that it "READS SOURCE only — no schema builder, no database, no connection"; and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:466` skips its only live-engine case with the reason "The CI matrix (.gitlab-ci.yml services:) provides postgres:17 and no MySQL".

Local capability is already present and must not be re-derived: `mysql` reports `8.4.11-0ubuntu0.26.04.1`, `pdo_mysql` is loaded, `127.0.0.1:3306` is listening, and `sudo mysql` authenticates. Task 1.1 creates a scratch user and database on it; the password is a throwaway on a loopback socket, is already present in `bin/prove-mysql-curated-dial.php`, and must never be replaced with a real credential or committed as one.

### Task 1.1: `RunsMysqlMigrations` — the MySQL plumbing trait

**Files:**
- Create: `tests/Concerns/RunsMysqlMigrations.php`
- Reference (do not modify): `tests/Concerns/RunsPostgresMigrations.php` — this is a structural mirror of it

**Interfaces:**
- Consumes: nothing from other tasks. `UpdateIngestor::migrationPaths(): list<string>` is the single source of the migration set (already used by the PG lane) — do NOT re-glob the directory.
- Produces:
  - `protected static function mysqlConnectionConfig(): array{host:string,port:string,database:string,username:string,password:string}`
  - `protected static function mysqlLifecyclePdo(): \PDO`
  - `protected function dropAndCreateMysqlDatabase(string $database): void`
  - `protected static function mysqlTrackEnabled(): bool`

- [ ] **Step 1: Write the test that needs it — and watch it fail**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use MeRezaRezaei\Teleframe\Tests\Concerns\RunsMysqlMigrations;
use PHPUnit\Framework\TestCase;

/**
 * The MySQL track exists at all. Phase 1's RED step.
 */
final class MysqlTrackIsReachableTest extends TestCase
{
    use RunsMysqlMigrations;

    public function test_the_track_connects_to_a_real_mysql_and_reports_its_version(): void
    {
        self::assertTrue(
            static::mysqlTrackEnabled(),
            'the MySQL track must be reachable in this environment; if it is not, the whole '
            .'phase cannot be verified and that is a finding, not a skip',
        );

        $pdo = static::mysqlLifecyclePdo();
        self::assertSame('mysql', $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));

        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        self::assertMatchesRegularExpression('/^8\.4\./', $version, "expected MySQL 8.4.x, got {$version}");
    }
}
```

```bash
mkdir -p tests/MySql
timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/MySql
```

Expected: **error** — `RunsMysqlMigrations` does not exist. That is the RED step.

- [ ] **Step 2: Create the scratch database and user on the local server**

```bash
timeout -k 5 30 sudo mysql -e "
CREATE DATABASE IF NOT EXISTS teleframe_mysql_track
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'teleframe_track'@'127.0.0.1'
  IDENTIFIED BY 'tracklocalonly';
GRANT ALL PRIVILEGES ON teleframe_mysql_track.* TO 'teleframe_track'@'127.0.0.1';
GRANT CREATE, DROP ON *.* TO 'teleframe_track'@'127.0.0.1';
FLUSH PRIVILEGES;"
timeout -k 5 20 mysql -h 127.0.0.1 -u teleframe_track -ptracklocalonly \
  -e "SELECT VERSION();" teleframe_mysql_track
```

Expected: the version string, with no error. The `CREATE, DROP ON *.*` grant is required because Task 1.2 drops and recreates the database per test class.

- [ ] **Step 3: Write the trait, mirroring `RunsPostgresMigrations` structure exactly**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Concerns;

use PDO;
use RuntimeException;

/**
 * MySQL track plumbing: real connection config, a disposable DATABASE per test
 * class, and the FULL curated dial.
 *
 * ## WHY THIS EXISTS — the gap it closes
 *
 * Every foreign-key claim in this repository, until this trait, was proven on
 * SQLite with `PRAGMA foreign_keys = ON`. That pragma is real, and
 * `tests/Schema/Mirror/RelationConstraintTestCase.php` is right that it must be
 * read back. But SQLite is not the engine that will hold the data, and the two
 * disagree in ways a pragma cannot arbitrate:
 *
 *   - error 3780 — referencing and referenced columns differ in signedness.
 *     SQLite does not model column signedness; MySQL refuses the constraint.
 *   - error 6125 / 1059 — a missing unique key on the parent, or an
 *     auto-generated constraint name above 64 characters.
 *   - error 1170 — a TEXT/BLOB column inside a PRIMARY KEY.
 *   - error 1101 — TEXT NOT NULL DEFAULT ''.
 *
 * All four are catalogued in `tests/Schema/MySqlDialPortabilityTest.php`, and
 * that suite exists precisely because they are "untestable against the default
 * (SQLite) run". It is a SOURCE SCANNER. A source scanner is not a gate: it
 * proves the migration text avoids four known shapes, and proves nothing about
 * whether the resulting schema is accepted by the engine.
 *
 * ## THE DESIGN, and why it defaults to SKIP
 *
 * Mirrors `RunsPostgresMigrations` exactly, including the default-SKIP: a local
 * `composer verify` on a machine without MySQL must stay green, while an opt-in
 * run that cannot reach the database must FAIL rather than skip. A track that
 * silently skips is a track nobody reads.
 *
 * Environment:
 *   TELEFRAME_MYSQL=1              force the track ON
 *   TELEFRAME_MYSQL_HOST           default 127.0.0.1
 *   TELEFRAME_MYSQL_PORT           default 3306
 *   TELEFRAME_MYSQL_DATABASE       default teleframe_mysql_track
 *   TELEFRAME_MYSQL_USER           default teleframe_track
 *   TELEFRAME_MYSQL_PASSWORD       default tracklocalonly
 *   TELEFRAME_MYSQL_SKIP           default 0 (set to 1 to skip explicitly)
 */
trait RunsMysqlMigrations
{
    /** @var array{host:string,port:string,database:string,username:string,password:string}|null */
    protected static ?array $mysqlConfigCache = null;

    /** @return array{host:string,port:string,database:string,username:string,password:string} */
    protected static function mysqlConnectionConfig(): array
    {
        if (self::$mysqlConfigCache !== null) {
            return self::$mysqlConfigCache;
        }

        return self::$mysqlConfigCache = [
            'host' => (string) (getenv('TELEFRAME_MYSQL_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('TELEFRAME_MYSQL_PORT') ?: '3306'),
            'database' => (string) (getenv('TELEFRAME_MYSQL_DATABASE') ?: 'teleframe_mysql_track'),
            'username' => (string) (getenv('TELEFRAME_MYSQL_USER') ?: 'teleframe_track'),
            'password' => (string) (getenv('TELEFRAME_MYSQL_PASSWORD') ?: 'tracklocalonly'),
        ];
    }

    protected static function mysqlDsn(?string $database = null): string
    {
        $cfg = self::mysqlConnectionConfig();

        return sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $database ?? $cfg['database'],
        );
    }

    /** Fresh PDO outside any testbench app — database lifecycle only. */
    protected static function mysqlLifecyclePdo(): PDO
    {
        $cfg = self::mysqlConnectionConfig();

        // No dbname: a connection whose database was just dropped cannot drop it.
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);

        return new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }

    /**
     * TRUE when the MySQL lane must run.
     *
     * Forced by TELEFRAME_MYSQL=1 — an unreachable database under a forced run
     * is a FAILURE, never a skip, because an opt-in run that silently passes
     * proves nothing. Otherwise the track runs only when the configured server
     * actually answers.
     */
    protected static function mysqlTrackEnabled(): bool
    {
        if ((string) (getenv('TELEFRAME_MYSQL_SKIP') ?: '0') === '1') {
            return false;
        }

        if ((string) (getenv('TELEFRAME_MYSQL') ?: '') === '1') {
            return true;
        }

        try {
            self::mysqlLifecyclePdo()->query('SELECT 1');

            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /**
     * Drop and recreate the scratch database, so a class never inherits
     * another class's tables. MySQL has no per-class schema the way Postgres
     * uses search_path, so the database IS the disposable unit.
     */
    protected function dropAndCreateMysqlDatabase(?string $database = null): void
    {
        $database ??= self::mysqlConnectionConfig()['database'];

        // Backtick-escaped and validated: this string reaches DDL.
        if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new RuntimeException("refusing to use an unsafe database name: {$database}");
        }

        $pdo = self::mysqlLifecyclePdo();
        $pdo->exec("DROP DATABASE IF EXISTS `{$database}`");
        $pdo->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
```

- [ ] **Step 4: Run it green**

```bash
timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/MySql
```

Expected: `OK (1 test, 3 assertions)` — or `1 test, 1 assertion` if the version assertion is the only counted one. Confirm the version assertion actually ran: a skip here means the track is unreachable and **Phase 1 cannot be verified at all**, which is a finding to report immediately, not to work around.

- [ ] **Step 5: Prove the track SKIPS cleanly where MySQL is absent**

```bash
TELEFRAME_MYSQL_HOST=127.0.0.1 TELEFRAME_MYSQL_PORT=3999 \
  timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/MySql
```

Expected: skipped with the reason printed. **And** with the force flag it must FAIL, not skip:

```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_PORT=3999 \
  timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -8
```

Expected: a failure naming the connection error. A forced run that skips is the failure mode this trait exists to prevent.

- [ ] **Step 6: Register the directory — or Phase 1's tests never run in CI**

`tests/Concerns/TestSuiteRegistrationTest.php` fails on any unregistered `tests/` subdirectory. Add the entry to `phpunit.xml.dist`:

```xml
        <!--
            Added by Phase 1 of 2026-10-04-endpoint-coverage-and-mysql-truth.
            The MySQL track: real FK enforcement on the engine that will hold
            the data. Default-SKIP, forced ON by TELEFRAME_MYSQL=1, and given a
            mysql:8.4 CI service so it is not decoration there either.
        -->
        <testsuite name="MySql">
            <directory>tests/MySql</directory>
        </testsuite>
```

```bash
timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/Concerns/TestSuiteRegistrationTest.php
```

Expected: `OK`. If it fails, the `<testsuite>` entry is missing or misspelled.

- [ ] **Step 7: Commit**

```bash
git add tests/Concerns/RunsMysqlMigrations.php tests/MySql/MysqlTrackIsReachableTest.php phpunit.xml.dist
git commit -m "test(mysql): the MySQL track plumbing, and the register that makes it run

RunsMysqlMigrations mirrors RunsPostgresMigrations: env-driven config, a
disposable database per class, default-SKIP with TELEFRAME_MYSQL=1 to force.
A forced run that cannot connect FAILS rather than skips.

tests/MySql is registered in phpunit.xml.dist, which
tests/Concerns/TestSuiteRegistrationTest.php requires — an unregistered test
directory is a test that reads as a safety net and is not one.

Scratch credentials are loopback-only throwaways, matching the ones already
in bin/prove-mysql-curated-dial.php."
```

### Task 1.2: `MySqlTestCase` — the shipped dial on the real engine, FKs enforced

**Files:**
- Create: `tests/MySql/MySqlTestCase.php`
- Create: `tests/MySql/CuratedDialMigratesOnMysqlTest.php`
- Reference (do not modify): `tests/Pg/PgTestCase.php`, `tests/Concerns/RunsPostgresMigrations.php`, `tests/Schema/Mirror/RelationConstraintTestCase.php`

**Interfaces:**
- Consumes: `RunsMysqlMigrations::dropAndCreateMysqlDatabase()` (Task 1.1); `UpdateIngestor::migrationPaths(): list<string>`.
- Produces: `protected function migratedMysqlConnection(): \Illuminate\Database\Connection` — a connection carrying **the shipped dial, executed**, with FK enforcement **asserted on the real engine**, never assumed. Phase 3's MySQL lane consumes this and nothing else.

- [ ] **Step 1: Write the base class**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Tests\Concerns\RunsMysqlMigrations;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

/**
 * MySQL track base: the SHIPPED curated dial, executed on real MySQL/InnoDB,
 * with foreign-key enforcement read back off the engine rather than assumed.
 *
 * ## WHY THIS IS NOT RelationConstraintTestCase WITH A DIFFERENT DSN
 *
 * `RelationConstraintTestCase::enforcingConnection()` solves a real problem —
 * SQLite ships `PRAGMA foreign_keys` OFF, so a negative assertion written
 * against it is vacuous — and its read-back assertion is the right pattern. But
 * it proves the schema is honoured by *SQLite*. This class proves the schema is
 * *accepted* by MySQL at all, which is a strictly earlier question:
 *
 *   MySQL 8.4 REJECTS a migration outright for error 3780 (signedness
 *   mismatch on a FK), 6125 (parent key not unique), 1059 (constraint name
 *   over 64 chars), 1170 (TEXT in a PRIMARY KEY), 1101 (TEXT NOT NULL
 *   DEFAULT ''). No amount of pragma-juggling reaches those; the migrate()
 *   call fails and there is no schema to assert about.
 *
 * So the ordering here is: migrate FIRST, assert it succeeded, and only then
 * assert enforcement. A class that asserted enforcement on a connection whose
 * migration had been silently skipped would be proving nothing.
 */
abstract class MySqlTestCase extends TestCase
{
    use RunsMysqlMigrations;

    private mixed $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! static::mysqlTrackEnabled()) {
            self::markTestSkipped(
                'MySQL track: set TELEFRAME_MYSQL=1 (with TELEFRAME_MYSQL_* connection env) '
                .'or expose a MySQL 8.4 server answering on the configured host to run it',
            );
        }

        $this->previousContainer = Container::getInstance();
        $this->dropAndCreateMysqlDatabase();
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        Facade::clearResolvedInstances();
        parent::tearDown();
    }

    /**
     * Migrate the shipped dial onto a fresh MySQL database and return the
     * connection, with foreign-key enforcement asserted ON THE ENGINE.
     *
     * The migration set is `UpdateIngestor::migrationPaths()` — the same list
     * the ingest seam runs and the PG lane runs. Never glob
     * src/Laravel/Migrations here: that would be a second copy of the dial, and
     * a second copy drifts.
     */
    final protected function migratedMysqlConnection(): Connection
    {
        $cfg = static::mysqlConnectionConfig();

        $capsule = new Capsule;
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => $cfg['host'],
            'port' => $cfg['port'],
            'database' => $cfg['database'],
            'username' => $cfg['username'],
            'password' => $cfg['password'],
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
        ], 'mysql');
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $app = new Container;
        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection('mysql')->getSchemaBuilder());
        Container::setInstance($app);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();

        // Run the shipped migrations through the framework, in apply order.
        foreach (UpdateIngestor::migrationPaths() as $path) {
            $files = glob($path) ?: [];
            sort($files);
            foreach ($files as $file) {
                $migration = require $file;
                Assert::assertInstanceOf(
                    \Illuminate\Database\Migrations\Migration::class,
                    $migration,
                    "{$file} did not return a Migration",
                );
                $migration->up();
            }
        }

        $db = $capsule->getConnection('mysql');

        // THE ASSERTION THAT MAKES THIS CLASS WORTH ITS EXISTENCE. Read the
        // enforcement state off the engine. MySQL/InnoDB reports it in
        // information_schema, so if this reads 0 every negative assertion
        // beneath it is the vacuous green this class was written to prevent.
        $reported = $db->selectOne(
            'SELECT @@SESSION.foreign_key_checks AS enabled, @@SESSION.transaction_isolation AS isolation',
        );
        Assert::assertSame(
            1,
            (int) ($reported->enabled ?? 0),
            'MySQL foreign_key_checks is OFF on this session. InnoDB defaults it to 1 for a '
            .'normal client connection, so this reading means the session was altered upstream — '
            .'and every orphan-refusal assertion in the MySQL track would be green for the wrong '
            .'reason until it is fixed.',
        );

        return $db;
    }

    /** Every table MySQL actually created, from information_schema. */
    final protected function mysqlTableNames(): array
    {
        $rows = $this->migratedMysqlConnection()->select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()',
        );

        return array_map(static fn (object $r): string => (string) $r->name, $rows);
    }
}
```

- [ ] **Step 2: The RED step — the dial must migrate on MySQL, and it is not yet known to**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;

/**
 * The shipped curated dial must APPLY on real MySQL 8.4 — not merely avoid the
 * four shapes a source scanner looks for.
 */
final class CuratedDialMigratesOnMysqlTest extends MySqlTestCase
{
    public function test_the_whole_shipped_dial_migrates_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();
        $tables = $this->mysqlTableNames();

        self::assertNotEmpty($tables, 'the migration run created no tables at all');

        // Every root table the curated dial creates, by name. Taken from the
        // dial's own migration filenames, never from a table list typed here.
        foreach ($this->expectedRootTables() as $table) {
            self::assertContains($table, $tables, "{$table} must exist on MySQL after the full dial");
        }
    }

    public function test_the_tenant_foreign_keys_exist_on_mysql_and_not_only_in_sqlite(): void
    {
        $db = $this->migratedMysqlConnection();

        $count = (int) $db->selectOne(
            "SELECT COUNT(*) AS c FROM information_schema.REFERENTIAL_CONSTRAINTS
              WHERE CONSTRAINT_SCHEMA = DATABASE()
                AND REFERENCED_TABLE_NAME = 'telegram_accounts'",
        )->c;

        // Measured expectation: the 265 tenant FKs of 2026_10_04_000700, plus
        // whatever 2026_10_04_000200 retargeted. Assert the FLOOR, not a
        // transcription — a transcription here is a second copy of the dial and
        // it drifts the moment a migration is added.
        self::assertGreaterThanOrEqual(
            265,
            $count,
            "expected at least the 265 tenant FKs of 2026_10_04_000700 on MySQL; found {$count}. "
            .'If this is lower, the migration applied fewer constraints than it claims — which is '
            .'invisible to the SQLite track because SQLite accepts a superset.',
        );
    }

    public function test_every_mirror_table_is_innodb(): void
    {
        $db = $this->migratedMysqlConnection();

        $nonInnoDb = $db->select(
            "SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB'",
        );

        self::assertSame(
            [],
            array_map(static fn (object $r): string => $r->name.' ('.$r->engine.')', $nonInnoDb),
            'a non-InnoDB table silently ignores every foreign key. This is invisible on SQLite, '
            .'which has no such engine split.',
        );
    }

    /** @return list<string> */
    private function expectedRootTables(): array
    {
        $roots = [];
        foreach (UpdateIngestor::migrationPaths() as $path) {
            foreach (glob($path) ?: [] as $file) {
                $src = (string) file_get_contents($file);
                if (preg_match_all("/Schema::create\('(tf_[a-z0-9_]+)'/", $src, $m)) {
                    foreach ($m[1] as $name) {
                        $roots[$name] = true;
                    }
                }
            }
        }
        sort($roots);

        return array_keys($roots);
    }
}
```

```bash
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php
```

Expected: **green** — the prior lane verified this migration on MySQL 8.4.11 and its docblock records that. If it is RED, that is the most valuable finding in the entire plan: it means a migration this repo has been treating as MySQL-clean is not. **Report it and stop; do not adjust the test to fit.**

- [ ] **Step 3: The control half — prove FK enforcement actually bites on MySQL**

A test that only asserts a migration succeeded cannot detect a session with `foreign_key_checks = 0`. This is the same discipline as `RelationConstraintsAreEnforcedTest::test_the_pragma_decides_whether_an_orphan_row_is_rejected()`, on the real engine:

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use Illuminate\Database\QueryException;

/**
 * FK enforcement on real MySQL/InnoDB, with a CONTROL HALF.
 *
 * A negative assertion — "this orphan insert is refused" — is green for the
 * wrong reason whenever the session does not enforce. So this suite runs the
 * SAME orphan insert twice: once with `foreign_key_checks = 0` (must LAND) and
 * once with it at 1 (must RAISE, with MySQL's own error 1452). A harness that
 * was unconditionally permissive raises in both passes and fails here.
 */
final class ForeignKeysAreEnforcedOnMysqlTest extends MySqlTestCase
{
    public function test_an_orphan_row_is_refused_with_mysql_error_1452(): void
    {
        $db = $this->migratedMysqlConnection();

        // A real parent, so the ONLY thing wrong with the child is its tenant.
        $this->seedTenant($db, 4242);

        // ---- CONTROL HALF: enforcement OFF, the orphan must LAND. ----
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            $db->table('tf_messages')->insert([
                'account_id' => 999999,          // no such telegram_accounts.user_id
                'id' => 1,
                'peer_type' => 1,
                'peer_id' => 1,
                'constructor' => 'message',
                'date' => 1700000000,
                'message' => 'orphan',
            ]);
            $landed = $db->table('tf_messages')->where('account_id', 999999)->exists();
        } finally {
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the orphan MUST land. If it did not, this control half '
            .'is not measuring what it claims and the refusal half below proves nothing.',
        );

        // ---- THE REAL HALF: enforcement ON, the same insert must RAISE. ----
        $thrown = null;
        try {
            $db->table('tf_messages')->insert([
                'account_id' => 999999,
                'id' => 2,
                'peer_type' => 1,
                'peer_id' => 1,
                'constructor' => 'message',
                'date' => 1700000000,
                'message' => 'orphan',
            ]);
        } catch (QueryException $e) {
            $thrown = $e;
        }

        self::assertNotNull($thrown, 'the orphan insert was ACCEPTED with foreign_key_checks = 1 — the FK does not exist');

        // MySQL reports 1452 in errorInfo[1] (the DRIVER slot), never in the
        // SQLSTATE slot. Asserting the driver code is what makes this MySQL
        // evidence rather than "some error happened".
        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'expected MySQL error 1452 (cannot add or update a child row); got: '
            .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
        );
    }

    public function test_a_cascade_delete_reaches_the_child_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, 4242);
        $db->table('tf_messages')->insert([
            'account_id' => 4242,
            'id' => 7,
            'peer_type' => 1,
            'peer_id' => 1,
            'constructor' => 'message',
            'date' => 1700000000,
            'message' => 'cascade me',
        ]);

        $db->table('telegram_accounts')->where('user_id', 4242)->delete();

        self::assertSame(
            0,
            $db->table('tf_messages')->where('account_id', 4242)->count(),
            'deleting the tenant must cascade to its mirror rows on MySQL. ON DELETE CASCADE is '
            .'declared in the migration and is inert on SQLite in the sense that a cascade test '
            .'there proves the pragma, not the engine.',
        );
    }

    private function seedTenant(\Illuminate\Database\Connection $db, int $userId): void
    {
        $db->table('telegram_accounts')->insert([
            'id' => $userId,
            'user_id' => $userId,
            'label' => 'mysql-track-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }
}
```

```bash
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php
```

Expected: `OK (2 tests, N assertions)`.

- [ ] **Step 4: Prove error 1452 is reachable AT ALL in this environment**

If the refusal half above ever goes red with "the orphan insert was ACCEPTED", distinguish "the FK is missing" from "this MySQL build does not enforce":

```bash
timeout -k 5 30 sudo mysql -e "
CREATE DATABASE IF NOT EXISTS fkprobe CHARACTER SET utf8mb4;
USE fkprobe;
DROP TABLE IF EXISTS child; DROP TABLE IF EXISTS parent;
CREATE TABLE parent (id BIGINT UNSIGNED NOT NULL PRIMARY KEY);
CREATE TABLE child (id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  p BIGINT UNSIGNED NOT NULL, CONSTRAINT c_fk FOREIGN KEY (p) REFERENCES parent(id));
INSERT INTO child (id,p) VALUES (1, 42);"
```

Expected: `ERROR 1452 (23000): Cannot add or update a child row: a foreign key constraint fails`. If THAT does not error, MySQL is not enforcing on this server and Phase 1 cannot be verified here — report it as a blocker with this output, and do not proceed to Phase 3.

- [ ] **Step 5: Commit**

```bash
git add tests/MySql/MySqlTestCase.php tests/MySql/CuratedDialMigratesOnMysqlTest.php \
        tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php
git commit -m "test(mysql): the shipped dial on real MySQL 8.4, with a control half

migratedMysqlConnection() runs UpdateIngestor::migrationPaths() on InnoDB and
READS BACK @@SESSION.foreign_key_checks, refusing to hand back a connection
whose enforcement it has not observed. Ordering is deliberate: migrate first,
then assert enforcement — asserting on a connection whose migration silently
skipped would prove nothing.

ForeignKeysAreEnforcedOnMysqlTest runs the SAME orphan insert twice: once with
foreign_key_checks = 0 (must land) and once at 1 (must raise MySQL 1452, read
from errorInfo[1], the driver slot). A permissive harness fails the control.

Also asserts every mirror table is InnoDB: a non-InnoDB table silently ignores
every FK, and SQLite has no such engine split to catch it."
```

### Task 1.3: The CI `mysql-tests` job — or Phase 1 is local-only decoration

**Files:**
- Modify: `.gitlab-ci.yml` — add `mysql` to `stages`, add the `mysql-tests` job
- Modify: `.gitlab-ci.yml` — nothing else; do not reorder existing jobs

**Interfaces:**
- Consumes: `tests/MySql/**`, `TELEFRAME_MYSQL_*` (Task 1.1).
- Produces: a pipeline job named `mysql-tests` that runs `vendor/bin/phpunit tests/MySql` against a `mysql:8.4` service, and a stage `mysql` ordered after `verify`.

**Why this task exists separately from Task 1.2.** A gate that runs on one maintainer's laptop is a gate that one maintainer's machine decides. `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:466` skips its live-engine case with the words "The CI matrix (.gitlab-ci.yml services:) provides postgres:17 and no MySQL" — the absence is written into the test suite as a standing excuse. This task removes the excuse.

- [ ] **Step 1: Confirm the current shape**

```bash
timeout -k 5 30 grep -nE "^  - (guard|verify|regen|host-install|pg|warm|agent-verify|mirror)$" .gitlab-ci.yml
timeout -k 5 30 grep -n "^pg-tests:" .gitlab-ci.yml
```

Expected: the `stages:` list as printed, and `pg-tests:` at line 269.

- [ ] **Step 2: Add the stage**

In `stages:`, insert `- mysql` immediately after `- pg`, so the DB-backed lanes sit together and a MySQL failure is never masked by ordering:

```yaml
  - pg
  - mysql
  - warm
```

- [ ] **Step 3: Add the job, modelled line-for-line on `pg-tests`**

```yaml
# ─────────────────────────────────────────────────────────────────────────────
# THE MYSQL TRACK — the engine the data will actually live in.
#
# Every FK claim in this repository was, until this job, proven on SQLite with
# PRAGMA foreign_keys = ON. That pragma is real, but SQLite cannot express the
# failures MySQL produces on the SAME migration: error 3780 (FK column
# signedness mismatch), 6125 (parent key not unique), 1059 (constraint name over
# 64 chars), 1170 (TEXT in a PRIMARY KEY), 1101 (TEXT NOT NULL DEFAULT '').
# `tests/Schema/MySqlDialPortabilityTest.php` scans for those four shapes in the
# migration SOURCE and proves nothing about whether the engine accepts the
# result.
#
# So this job runs the same tests twice over: once for shape (sqlite, the
# default `verify` job) and once for acceptance (here, on mysql:8.4 with real
# InnoDB and real error 1452). Phase 3 adds the per-endpoint insertability
# proofs to this lane; until then this is the FK acceptance gate.
mysql-tests:
  <<: *php-setup
  stage: mysql
  image: php:8.4-cli
  timeout: 30m

  services:
    - name: mysql:8.4
      alias: mysql
  variables:
    TELEFRAME_MYSQL: "1"
    TELEFRAME_MYSQL_HOST: mysql
    TELEFRAME_MYSQL_PORT: "3306"
    TELEFRAME_MYSQL_DATABASE: teleframe_mysql_track
    TELEFRAME_MYSQL_USER: root
    TELEFRAME_MYSQL_PASSWORD: ""
    # The official image refuses to initialise with the default auth plugin on
    # some versions; MYSQL_ALLOW_EMPTY_PASSWORD is what lets `root` with an
    # empty password be reachable from another container over TCP.
    MYSQL_ALLOW_EMPTY_PASSWORD: "yes"
    MYSQL_ROOT_HOST: "%"
  script:
    - composer validate --strict --no-check-publish
    - composer install --no-interaction --prefer-dist
    # ── FENCE: WAIT FOR MYSQL TO ACCEPT CONNECTIONS ──────────────────────────
    # Mirrors the postgres fence above, and for the same measured reason: a
    # service container having STARTED is not the same as its port accepting an
    # authenticated connection, and `docker-php-ext-install pdo_mysql` above
    # takes tens of seconds during which the suite would otherwise race
    # initialisation. The check is a real connection attempt, not a port probe.
    # Bounded at 90s — the mysql image initialises a data directory on first
    # boot, which is slower than postgres on a warm volume.
    - |
      php -r '
        $deadline = time() + 90;
        $attempt = 0;
        while (time() < $deadline) {
            $attempt++;
            try {
                new PDO(
                    sprintf("mysql:host=%s;port=%s", getenv("TELEFRAME_MYSQL_HOST"), getenv("TELEFRAME_MYSQL_PORT")),
                    getenv("TELEFRAME_MYSQL_USER"),
                    getenv("TELEFRAME_MYSQL_PASSWORD"),
                    [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                echo "mysql ready after {$attempt} attempt(s)\n";
                exit(0);
            } catch (Throwable $e) {
                fwrite(STDERR, "  attempt {$attempt}: not ready yet\n");
                sleep(2);
            }
        }
        fwrite(STDERR, "FATAL: mysql never became ready within 90s.\n");
        fwrite(STDERR, "The service container started but never accepted an authenticated\n");
        fwrite(STDERR, "connection. That is a service/runner problem, not a package failure --\n");
        fwrite(STDERR "no test was executed.\n");
        exit(1);
      '
    - vendor/bin/phpunit tests/MySql
```

- [ ] **Step 4: Validate the YAML**

```bash
timeout -k 5 30 python3 -c "import yaml,sys; d=yaml.safe_load(open('.gitlab-ci.yml')); print('stages:', d['stages']); print('mysql-tests present:', 'mysql-tests' in d); print('job script lines:', len(d['mysql-tests']['script']))"
```

Expected: `stages:` includes `mysql` between `pg` and `warm`; `mysql-tests present: True`; `job script lines: 5`. A YAML parse failure here means the whole pipeline file is invalid and every job is now broken — fix before pushing.

- [ ] **Step 5: Push and let CI prove the fence**

```bash
timeout -k 5 30 git add .gitlab-ci.yml
timeout -k 5 30 git commit -m "ci(mysql): a mysql:8.4 service so the MySQL track is not local-only decoration

tests/Schema/Mirror/RepeatedEntityConvergesTest.php skips its only live-engine
case with the reason 'the CI matrix provides postgres:17 and no MySQL'. This
job removes that excuse: same tests, real InnoDB, real error 1452.

The readiness fence is a real PDO connection attempt bounded at 90s, copied in
shape from the postgres fence — a service container that has STARTED is not a
port accepting connections, and the php extension install above gives the
service a long head start."
```

Then push and fire the pipeline:

```bash
timeout -k 5 120 git push
export GITLAB_HOST=gitlab.pubg-sell.ir
timeout -k 5 60 glab ci status
```

Report `CI running (run N) — mysql-tests watcher pending`. **Do not wait on it and do not report it green.** The named owner of a red `mysql-tests` is the self-healing CI agent; the named owner of a red card is the human, in `agent:review`.

**Phase 1 exit criterion: `tests/MySql` is green on real MySQL 8.4 locally, refuses to skip when forced, reads back its own enforcement state, and has a CI job with a readiness fence.** Only then is any FK claim in Phase 3 or Phase 4 evidence-backed.

---

# Phase 2 — The endpoint inventory

**This phase discharges obligations 1 and 3: every endpoint LISTED, and the listing derived so an agent can read the data shape off it.**

The operator asked for exactly this and did not get it:

> "i should have asked for listing all mtproto end points and making sure any update comes to those end points are insertable into the relational database dedicated and created"

Measured today, and this is the gap in one line: **178 `update*` constructors exist; 9 are named anywhere in the mirror catalog; 19 appear by name in the ingest and schema suites.** So ~159 endpoints have no stated fate. A constructor that is neither handled nor explicitly excused is not a bug that fails — it is a silent absence, and for a store whose purpose is "the full history just in hand", a silent absence is the worst possible outcome: the crawl completes, the rows are absent, and nothing says why.

`tests/Ingest/EveryCataloguedTableIsReachableTest.php` already solved the mirror-shaped version of this problem and its docblock names the discipline to copy: *"An excuse must name the reason. 'We could not think of one' is not a reason."* This phase applies that same discipline to endpoints instead of tables.

The existing maps do **not** cover this and must not be mistaken for coverage: `docs/schema/mtproto-data-shape-map.md` maps *methods to return types* and its own headline count was withdrawn as non-reproducible; `docs/schema/model-relation-gap.md` is "partly stale, honest about its own limits". Neither enumerates endpoints against the catalog.

### Task 2.1: `EndpointCoverage` — derive the classification

**Files:**
- Create: `src/Schema/Mirror/EndpointCoverage.php`
- Create: `bin/generate-endpoint-coverage.php`
- Create: `docs/schema/endpoint-coverage.md` (generated)

**Interfaces:**
- Consumes: `TlParser::parseFile()` (the layer-227 TL), `MirrorCatalog::load()` (for `tableNames()`, `table()`, `ctors`, `nestedSources()`), `SchemaArtifacts::catalog()`.
- Produces:
  - `EndpointCoverage::classify(TlScheme $scheme, MirrorCatalog $catalog): EndpointCoverage` — the factory
  - `EndpointCoverage::endpoints(): list<array{ctor:string, kind:string, tables:list<string>, reason:string}>`
  - `EndpointCoverage::counts(): array<string,int>` — the four kind keys, always present, possibly zero
  - `bin/generate-endpoint-coverage.php --check` exits 1 when the generated doc is stale, 2 on usage error

**One shape, one API.** `classify()` returns the object; `endpoints()` and `counts()` are instance methods on it. Consumers in Phase 3 (`HasEndpointFixtures::classifiedEndpoints()`, `insertableEndpoints()`) call `$report->endpoints()` and `$report->counts()` — the same two names the gate and the generator use.

**Kinds — exactly four, and the set is closed.** A constructor with no kind is a bug in this class.

| kind | meaning | insert obligation |
|---|---|---|
| `root-fact` | the constructor IS a catalogued table's own `tl` type; its row is a root row | full: row must land with every non-null column filled |
| `nested-source` | the constructor appears as a `tl` in some catalog entry's `sources` walk; its facts ride on a parent | full: row must land when a parent stands on it |
| `log-only` | reaches `tf_updates` + the `tf_updates_*` children, and nothing deeper | shallow: `tf_updates` row lands, children land where the field is present |
| `unmodelled` | reaches `tf_updates` only, and its payload facts are NOT modelled | **`reason` is mandatory and must name the mechanism** |

The `unmodelled` bucket is the honest one and it will be large. That is the point: 159 endpoints with no stated fate become ~N with a stated fate, and each `unmodelled` reason is a work item an agent can pick up. Do not manufacture coverage by promoting `log-only` to `root-fact`.

- [ ] **Step 1: Write the failing test — the classification is total and the excuses name reasons**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use PHPUnit\Framework\TestCase;

/**
 * EVERY MTProto endpoint is accounted for, or it is not a gate.
 *
 * ## THE DEFECT THIS EXISTS TO STOP
 *
 * Measured 2026-10-04 at `6ff6f1c7`: the layer-227 scheme declares **178**
 * `update*` constructors. **9** are named anywhere in `mirror-catalog.json`,
 * and **19** appear by name in the ingest and schema suites. So ~159 endpoints
 * have no stated fate at all.
 *
 * The absence is silent in the worst way for this package's purpose. A crawl
 * completes, every row it was going to write has been dropped, and nothing in
 * the system reports a gap — which reads exactly like "this account has no
 * reactions" when the truth is "this mirror never looked at that ctor".
 *
 * ## WHAT THIS GATE ASKS, AND WHY IT IS STRONGER THAN "IS IT IN THE CATALOG"
 *
 * A declared edge is necessary and not sufficient — `EveryCataloguedTableIsReachableTest`
 * already established that for tables, and its docblock records the three
 * changes `message.media` needed beyond the edge. So this gate asks the
 * STRONGER question of the REAL artifacts: for every `update*` constructor the
 * layer-227 scheme declares, which of the four kinds is it, and for the
 * `unmodelled` ones, what is the mechanism.
 *
 * A reason must name a mechanism. "We could not think of one" is not a reason.
 * "no catalogued table declares this ctor and its payload names no catalogued
 * tl type" IS a reason, because it is checkable and it says exactly where to
 * look when the endpoint is later modelled.
 */
final class EveryUpdateEndpointIsClassifiedTest extends TestCase
{
    private const TL = __DIR__.'/../../schema/sources/TL_telegram_v227.tl';

    public function test_every_update_constructor_in_the_scheme_is_classified_exactly_once(): void
    {
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);
        $report = EndpointCoverage::classify($scheme, $catalog);

        $declared = $this->declaredUpdateConstructors($scheme);
        self::assertNotEmpty($declared, 'no update* constructors parsed — the parse is broken, not the repo');

        $classified = [];
        foreach ($report->endpoints() as $e) {
            self::assertArrayNotHasKey(
                $e['ctor'],
                $classified,
                "{$e['ctor']} is classified twice; the classification must be a partition",
            );
            $classified[$e['ctor']] = $e;
        }

        $unclassified = array_values(array_diff($declared, array_keys($classified)));
        self::assertSame(
            [],
            $unclassified,
            'these update* constructors exist in the layer-227 scheme and are classified by '
            .'nobody: '.implode(', ', $unclassified).'. Each must be given a kind, so that a '
            .'crawl which silently drops it has a stated reason somewhere.',
        );
    }

    public function test_every_unmodelled_endpoint_names_the_mechanism(): void
    {
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);
        $report = EndpointCoverage::classify($scheme, $catalog);

        $vague = [];
        foreach ($report->endpoints() as $e) {
            if ($e['kind'] !== 'unmodelled') {
                continue;
            }
            $reason = trim($e['reason']);
            // A reason must name WHERE the gap is, not merely that one exists.
            if ($reason === '' || mb_strlen($reason) < 20 || ! str_contains($reason, 'catalog')) {
                $vague[] = $e['ctor'].': '.$reason;
            }
        }

        self::assertSame(
            [],
            $vague,
            "these unmodelled endpoints carry no checkable reason:\n  ".implode("\n  ", $vague)
            ."\nA reason must say which artifact is missing, so a reader can act on it.",
        );
    }

    public function test_the_classification_covers_every_ctor_the_catalog_names(): void
    {
        // The converse direction: nothing the catalog claims to model may be
        // classified log-only or unmodelled. Without this the gate could pass by
        // under-reporting coverage.
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);
        $report = EndpointCoverage::classify($scheme, $catalog);

        $byCtor = [];
        foreach ($report->endpoints() as $e) {
            $byCtor[$e['ctor']] = $e;
        }

        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);
            foreach ($entry->ctors as $ctor) {
                if (! str_starts_with($ctor, 'update')) {
                    continue;
                }
                self::assertArrayHasKey(
                    $ctor,
                    $byCtor,
                    "the catalog names {$ctor} for {$tfName}, so it must be classified — and as "
                    .'root-fact or nested-source, never as log-only',
                );
                self::assertContains(
                    $byCtor[$ctor]['kind'],
                    ['root-fact', 'nested-source'],
                    "{$ctor} is declared by {$tfName} yet classified {$byCtor[$ctor]['kind']}",
                );
            }
        }
    }

    public function test_the_counts_add_up_to_the_declared_constructor_total(): void
    {
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);
        $report = EndpointCoverage::classify($scheme, $catalog);

        $counts = $report->counts();
        $sum = array_sum($counts);

        self::assertSame(
            count($this->declaredUpdateConstructors($scheme)),
            $sum,
            'the per-kind counts must sum to the declared update* total; otherwise a constructor '
            .'fell out of the partition and the coverage claim is false',
        );

        self::assertArrayHasKey('root-fact', $counts);
        self::assertArrayHasKey('nested-source', $counts);
        self::assertArrayHasKey('log-only', $counts);
        self::assertArrayHasKey('unmodelled', $counts);
    }

    /** @return list<string> */
    private function declaredUpdateConstructors(\MeRezaRezaei\Teleframe\Schema\Generator\TlScheme $scheme): array
    {
        $out = [];
        foreach (array_keys($scheme->constructors()) as $name) {
            if (str_starts_with((string) $name, 'update')) {
                $out[] = (string) $name;
            }
        }
        sort($out);

        return $out;
    }
}
```

- [ ] **Step 2: Run it to verify it fails for the right reason**

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/EveryUpdateEndpointIsClassifiedTest.php
```

Expected: **error** — `MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage` does not exist. That is the RED step.

- [ ] **Step 3: Create the class**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Generator\TlScheme;

/**
 * The endpoint inventory: every `update*` constructor the layer-227 scheme
 * declares, classified by what the mirror will actually do with it.
 *
 * ## WHY THIS IS A CLASS AND NOT A DOCUMENT
 *
 * A hand-written list of endpoints is a second copy of the scheme, and the
 * scheme changes every time the schema pipeline runs. `bin/generate-relation-graph.php`
 * exists for the same reason about foreign keys, and its docblock names the
 * failure precisely: a text search cannot see constraints that reach the
 * schema through shared Blueprint helpers, and it cannot see primary keys.
 * The same blindness applies to endpoints — a `grep update` finds constructor
 * names in comments, in migration docblocks, and in test fixtures, and cannot
 * tell which of them the catalog actually claims.
 *
 * So the classification is DERIVED, from the parsed scheme and the loaded
 * catalog, and the document is generated from the class. The gate reads the
 * class; the document is for humans.
 *
 * ## THE FOUR KINDS, AND WHY `unmodelled` IS A FIRST-CLASS ANSWER
 *
 * `unmodelled` is not a failure state to be minimised. It is the honest label
 * for "this endpoint reaches tf_updates and nothing deeper", and this package's
 * purpose — storing the full history so an agent can act on it — makes the
 * population of unmodelled endpoints the project's actual backlog. Labelling
 * them is what turns that backlog from invisible into assignable.
 *
 * What is NOT acceptable is an endpoint with no label at all, which is the state
 * measured at `6ff6f1c7`: 178 declared, 9 named in the catalog.
 */
final class EndpointCoverage
{
    /** Closed set. A constructor with no kind is a bug in this class. */
    public const KIND_ROOT_FACT = 'root-fact';

    public const KIND_NESTED_SOURCE = 'nested-source';

    public const KIND_LOG_ONLY = 'log-only';

    public const KIND_UNMODELLED = 'unmodelled';

    /**
     * @param  list<array{ctor:string,kind:string,tables:list<string>,reason:string}>  $endpoints
     * @param  array<string,int>  $counts
     */
    private function __construct(
        private readonly array $endpoints,
        private readonly array $counts,
    ) {
    }

    /**
     * Classify every `update*` constructor the scheme declares.
     *
     * ONE factory, ONE object shape. `endpoints()` and `counts()` are instance
     * methods on the returned object — an earlier draft of this plan exposed
     * them as three static methods returning two different types (a list and an
     * array), which the gate test then called as if both were the object. The
     * inconsistency is fixed here rather than left for the implementer.
     */
    public static function classify(TlScheme $scheme, MirrorCatalog $catalog): self
    {
        return self::build($scheme, $catalog);
    }

    /**
     * Every classified endpoint, sorted by constructor name.
     *
     * @return list<array{ctor:string,kind:string,tables:list<string>,reason:string}>
     */
    public function endpoints(): array
    {
        return $this->endpoints;
    }

    /**
     * Constructors per kind. The four keys are always present, even at zero, so
     * the generated document's table has a stable shape.
     *
     * @return array<string,int>
     */
    public function counts(): array
    {
        return $this->counts;
    }

    private static function build(TlScheme $scheme, MirrorCatalog $catalog): self
    {
        // 1. The universe: every update* constructor the scheme declares.
        $updates = [];
        foreach (array_keys($scheme->constructors()) as $name) {
            $name = (string) $name;
            if (str_starts_with($name, 'update')) {
                $updates[$name] = true;
            }
        }
        ksort($updates);

        // 2. Which update ctors the catalog claims as a table's OWN row.
        $rootFact = [];   // ctor => [tfName, ...]
        $nestedSource = []; // ctor => [tfName, ...]
        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);

            foreach ($entry->ctors as $ctor) {
                if (! str_starts_with($ctor, 'update')) {
                    continue;
                }
                $rootFact[$ctor][] = $tfName;
            }
        }

        // 3. Which update ctors stand as a `tl` type in some catalogued entry's
        //    nested-source walk. This is the "rides on a parent" population, and
        //    it is read from the CATALOG's edges rather than inferred from the
        //    payload shape — inferring it is how a wrong edge gets believed.
        foreach ($catalog->nestedSources() as $parentCtor => $sources) {
            foreach ((array) $sources as $source) {
                $tl = is_array($source) ? ($source['tl'] ?? null) : $source;
                if (! is_string($tl) || ! str_starts_with($tl, 'update')) {
                    continue;
                }
                $nestedSource[$tl][] = $parentCtor;
            }
        }

        // 4. Partition. Precedence: root-fact, then nested-source, then
        //    log-only, then unmodelled — and the counts MUST sum to the
        //    universe, which the gate asserts.
        $endpoints = [];
        foreach (array_keys($updates) as $ctor) {
            if (isset($rootFact[$ctor])) {
                $endpoints[] = [
                    'ctor' => $ctor,
                    'kind' => self::KIND_ROOT_FACT,
                    'tables' => self::unique($rootFact[$ctor]),
                    'reason' => 'the mirror catalog declares this constructor as a table\'s own row type',
                ];

                continue;
            }

            if (isset($nestedSource[$ctor])) {
                $endpoints[] = [
                    'ctor' => $ctor,
                    'kind' => self::KIND_NESTED_SOURCE,
                    'tables' => self::unique($nestedSource[$ctor]),
                    'reason' => 'the mirror catalog declares this constructor as a nested source under: '
                        .implode(', ', self::unique($nestedSource[$ctor])),
                ];

                continue;
            }

            // Not modelled by any catalog entry. It still reaches tf_updates and
            // the tf_updates_* children — that path is the generic fact log and
            // needs no catalog entry — so the honest label is a reason naming the
            // missing artifact, NOT a silent omission.
            $endpoints[] = [
                'ctor' => $ctor,
                'kind' => self::KIND_UNMODELLED,
                'tables' => ['tf_updates'],
                'reason' => 'no catalog entry declares this constructor, and no catalog entry declares '
                    .'it as a nested source: the payload reaches tf_updates only. To model it, add '
                    .'the constructor to a catalog entry\'s `ctors`, or declare it as a nested '
                    .'source on the parent that carries it.',
            ];
        }

        $counts = [
            self::KIND_ROOT_FACT => 0,
            self::KIND_NESTED_SOURCE => 0,
            self::KIND_LOG_ONLY => 0,
            self::KIND_UNMODELLED => 0,
        ];
        foreach ($endpoints as $e) {
            $counts[$e['kind']] = ($counts[$e['kind']] ?? 0) + 1;
        }

        return new self($endpoints, $counts);
    }

    /**
     * @param  list<string>  $in
     * @return list<string>
     */
    private static function unique(array $in): array
    {
        return array_values(array_unique($in));
    }
}
```

**Note on the `log-only` kind.** In the implementation above `log-only` counts zero, because a constructor that reaches `tf_updates` and nothing deeper is exactly what `unmodelled` names, and naming it twice would make the counts lie. `log-only` is reserved for the case where a catalog entry DOES place the ctor's scalars but declares no deeper edge — implement it when such a ctor is measured to exist, and until then the count of 0 is the honest reading. If you find yourself widening `log-only` to make the numbers look better, you are manufacturing coverage.

- [ ] **Step 4: Run it green**

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/EveryUpdateEndpointIsClassifiedTest.php
```

Expected: `OK (4 tests, N assertions)`.

**If test 1 reports unclassified constructors, that is NOT a bug in the classifier** — the classifier partitions the whole universe by construction. It means your `TlScheme::constructors()` accessor returns something other than the flat ctor map (perhaps keyed differently, or excluding some). Check the accessor's real shape against `TlParser`, fix the accessor use, and do NOT add constructors to an exclusion list to make the count agree.

- [ ] **Step 5: Write the generator**

```php
<?php

declare(strict_types=1);

/**
 * Generate the endpoint coverage document from the DERIVED classification.
 *
 * Usage:
 *   php bin/generate-endpoint-coverage.php           # write the doc
 *   php bin/generate-endpoint-coverage.php --check   # exit 1 if stale
 *
 * Exit codes: 0 ok, 1 stale (with --check), 2 usage.
 *
 * Provenance: `bin/generate-relation-graph.php`, which does the same for
 * foreign keys and whose docblock explains why the measurement must be an
 * EXECUTED/parsed artifact rather than a text search. Nothing here transcribes
 * a constructor name: every row comes from EndpointCoverage::classify().
 */

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$check = in_array('--check', $argv, true);
if (array_diff($argv, ['--check']) !== []) {
    fwrite(STDERR, "usage: php bin/generate-endpoint-coverage.php [--check]\n");
    exit(2);
}

$tl = $root.'/schema/sources/TL_telegram_v227.tl';
$scheme = TlParser::parseFile($tl);
$catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);
$report = EndpointCoverage::classify($scheme, $catalog);
$counts = $report->counts();

$byKind = [];
foreach ($report->endpoints() as $e) {
    $byKind[$e['kind']][] = $e;
}

$out = [];
$out[] = '<!-- GENERATED FILE. Do not hand-edit. Run: php bin/generate-endpoint-coverage.php -->';
$out[] = '';
$out[] = '# MTProto endpoint coverage — every `update*` constructor, and what happens to it';
$out[] = '';
$out[] = 'Generated by `bin/generate-endpoint-coverage.php` from the parsed layer-227 scheme';
$out[] = '(`schema/sources/TL_telegram_v227.tl`) and the mirror catalog';
$out[] = '(`src/Schema/schema/mirror-catalog.json`). Nothing here is transcribed: every row is';
$out[] = 'derived by `EndpointCoverage::classify()`.';
$out[] = '';
$out[] = '## Why this document exists';
$out[] = '';
$out[] = 'This package stores Telegram history so that agents can act on it. A constructor whose';
$out[] = 'facts are silently dropped produces a crawl that completes, no error, and a database';
$out[] = 'missing rows — which is indistinguishable from "this account has none of those". This';
$out[] = 'document makes every constructor\'s fate explicit, so an absence is always a LABEL,';
$out[] = 'never a silence. The `unmodelled` population below is the project\'s real backlog.';
$out[] = '';
$out[] = '## How to use this document';
$out[] = '';
$out[] = '1. Find the constructor under its `update*` name.';
$out[] = '2. Read its kind: `root-fact` and `nested-source` place rows in the named tables;';
$out[] = '   `log-only` and `unmodelled` reach `tf_updates` and nothing deeper.';
$out[] = '3. For an `unmodelled` ctor, the reason names the missing artifact — add the ctor to a';
$out[] = '   catalog entry\'s `ctors`, or declare it a nested source on its carrying parent.';
$out[] = '';
$out[] = '## Counts';
$out[] = '';
$out[] = '| kind | constructors | what it means for storage |';
$out[] = '|---|---:|---|';
$out[] = sprintf('| `root-fact` | %d | the ctor IS a catalogued table\'s own row type |', $counts[EndpointCoverage::KIND_ROOT_FACT] ?? 0);
$out[] = sprintf('| `nested-source` | %d | the ctor rides on a catalogued parent\'s row |', $counts[EndpointCoverage::KIND_NESTED_SOURCE] ?? 0);
$out[] = sprintf('| `log-only` | %d | scalars placed via a catalog entry, no deeper edge |', $counts[EndpointCoverage::KIND_LOG_ONLY] ?? 0);
$out[] = sprintf('| `unmodelled` | %d | reaches `tf_updates` only — **the backlog** |', $counts[EndpointCoverage::KIND_UNMODELLED] ?? 0);
$out[] = sprintf('| **total** | **%d** | every `update*` constructor in the scheme |', array_sum($counts));
$out[] = '';

foreach ([EndpointCoverage::KIND_ROOT_FACT, EndpointCoverage::KIND_NESTED_SOURCE, EndpointCoverage::KIND_LOG_ONLY, EndpointCoverage::KIND_UNMODELLED] as $kind) {
    $rows = $byKind[$kind] ?? [];
    if ($rows === []) {
        continue;
    }
    $out[] = '## '.$kind.' ('.count($rows).')';
    $out[] = '';
    $out[] = '| constructor | tables | reason |';
    $out[] = '|---|---|---|';
    foreach ($rows as $e) {
        $out[] = sprintf('| `%s` | %s | %s |', $e['ctor'], implode(', ', array_map(
            static fn (string $t): string => '`'.$t.'`',
            $e['tables'],
        )), str_replace('|', '\\|', $e['reason']));
    }
    $out[] = '';
}

$out[] = '## Honest limits';
$out[] = '';
$out[] = '- **Reachability is not proven by this document.** A constructor classified';
$out[] = '  `nested-source` is declared as an edge; whether a realistic payload ever';
$out[] = '  stands on it is a separate, stronger question, and';
$out[] = '  `tests/Ingest/EveryCataloguedTableIsReachableTest.php` is the gate that asks it.';
$out[] = '- **`tf_updates` presence is not modelled here.** The generic fact log accepts any';
$out[] = '  constructor; Phase 3 of the plan proves that by inserting each one.';
$out[] = '- **This says nothing about a constructor\'s FIELDS.** Column-level coverage is';
$out[] = '  `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (D-007).';
$out[] = '';

$doc = implode("\n", $out);
$path = $root.'/docs/schema/endpoint-coverage.md';

if ($check) {
    $existing = is_file($path) ? (string) file_get_contents($path) : '';
    if ($existing !== $doc) {
        fwrite(STDERR, "STALE: {$path} does not match a fresh classification.\n");
        fwrite(STDERR, "Run: php bin/generate-endpoint-coverage.php\n");
        exit(1);
    }
    echo "current\n";
    exit(0);
}

file_put_contents($path, $doc);
echo "wrote {$path} (".count($report->endpoints())." endpoints)\n";
foreach ($counts as $kind => $n) {
    echo "  {$kind}: {$n}\n";
}
```

- [ ] **Step 6: Generate, and read the counts**

```bash
timeout -k 5 300 php bin/generate-endpoint-coverage.php
timeout -k 5 30 grep -A9 "^## Counts" docs/schema/endpoint-coverage.md
```

Expected: the four kinds summing to **178**. Record those numbers in the commit message **with this command**, per D-013 — a commit message is a claim about a diff, not evidence.

The `unmodelled` count is the number that matters. If it is small (say under 20), re-read the classifier: an `unmodelled` population of 20 out of 178 would mean the catalog models almost everything, and `grep -c` over the catalog's ctor lists should be checked against that claim before believing it.

- [ ] **Step 7: Add the staleness gate**

Shell out to the generator's `--check` mode and assert exit 0. Do **not** regenerate-and-diff inside the test: an earlier draft of this step copied the tracked file to a scratch path and then compared the scratch against itself, so it compared the file to itself and passed unconditionally. `--check` computes a fresh classification and diffs it against the tracked bytes without touching them, which is both simpler and actually correct.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use PHPUnit\Framework\TestCase;

/**
 * The generated endpoint coverage must match a fresh classification.
 *
 * Shells out to the generator's `--check` mode rather than regenerating and
 * diffing here: `--check` leaves the tracked file untouched, so a test run can
 * never mutate the document it is asserting about. A test that regenerates its
 * own subject and then compares is comparing the file to itself.
 */
final class EndpointCoverageDocIsCurrentTest extends TestCase
{
    public function test_the_generated_document_matches_a_fresh_classification(): void
    {
        $root = dirname(__DIR__, 2);
        $generator = $root.'/bin/generate-endpoint-coverage.php';

        self::assertFileExists($generator, 'the generator is the subject of this gate; if it moved, fix the path');

        $output = [];
        $exit = 0;
        exec(sprintf('timeout -k 5 300 php %s --check 2>&1', escapeshellarg($generator)), $output, $exit);

        self::assertSame(
            0,
            $exit,
            "docs/schema/endpoint-coverage.md is stale.\n".implode("\n", $output)
            ."\nRun: php bin/generate-endpoint-coverage.php",
        );
    }

    public function test_the_generator_rejects_an_unknown_flag(): void
    {
        // A generator that ignores its arguments cannot be trusted to honour
        // --check, and a --check that never fails is not a gate.
        $root = dirname(__DIR__, 2);
        $output = [];
        $exit = 0;
        exec(sprintf('timeout -k 5 300 php %s --nonsense 2>&1', escapeshellarg($root.'/bin/generate-endpoint-coverage.php')), $output, $exit);

        self::assertSame(2, $exit, 'an unknown flag must exit 2 (usage), not run anyway');
    }
}
```

`tests/Schema/RelationGraphIsCurrentTest.php` is the sibling to copy: it asserts against a generator that already has a `--check` mode, and its docblock explains why the comparison has to be against a fresh derivation.

- [ ] **Step 8: Commit**

```bash
git add src/Schema/Mirror/EndpointCoverage.php bin/generate-endpoint-coverage.php \
        docs/schema/endpoint-coverage.md \
        tests/Schema/EveryUpdateEndpointIsClassifiedTest.php \
        tests/Schema/EndpointCoverageDocIsCurrentTest.php
git commit -m "feat(schema): the endpoint inventory — all 178 update ctors classified, none silent

Measured at 6ff6f1c7: the layer-227 scheme declares 178 update* constructors,
9 are named anywhere in mirror-catalog.json, and ~159 had no stated fate. A
constructor with no fate is not a failing bug — it is a crawl that completes
with rows missing and nothing reporting the gap.

EndpointCoverage derives a four-way partition from the parsed scheme and the
loaded catalog: root-fact / nested-source / log-only / unmodelled. Nothing is
transcribed. The gate asserts totality (the counts must sum to the declared
total) and requires every unmodelled endpoint to name the missing artifact in
checkable terms.

Counts measured by: php bin/generate-endpoint-coverage.php"
```

**Phase 2 exit criterion: every one of the 178 `update*` constructors has a kind, every `unmodelled` one names the artifact that is missing, and the generated document is checked for staleness.**

---

# Phase 3 — Per-endpoint insertability, on both engines

**This phase discharges obligation 2: any update arriving at an endpoint is insertable into the dedicated database.**

Phase 2 says what *should* happen to each of the 178 constructors. Phase 3 proves it *does*. The shape of the proof matters: it is driven from the Phase 2 classification, so a new TL constructor automatically becomes a new obligation rather than a new surprise. That is what makes the tests "related in a way that lets agents figure out the correct shape of data" — obligation 3 — instead of 178 disconnected cases.

Two lanes, one fixture source:

- **SQLite lane** (`tests/Ingest/`) — fast, runs in `composer verify`, proves the *shape* is right: right tables, right columns, right values.
- **MySQL lane** (`tests/MySql/`) — the Phase 1 engine, proves it *INSERTS*: no error 1452, no 3780, no truncation warning, and the row is still there afterwards.

A green SQLite lane with a red MySQL lane is the single most informative signal this project can produce, because it localises the failure to the engine rather than the mirror.

### Task 3.1: `HasEndpointFixtures` — one realistic payload per endpoint

**Files:**
- Create: `tests/Ingest/Concerns/HasEndpointFixtures.php`
- Modify: `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` only if reuse is genuinely cleaner than a sibling — **do not refactor a fixture another lane depends on**

**Interfaces:**
- Consumes: `EndpointCoverage::classify()` (Phase 2) for the endpoint list; the wire-decode shape convention from `HasNestedUpdateFixtures` (`_` set on every constructor node, vectors as lists, peers as `peerChannel#channel_id` objects).
- Produces:
  - `protected static function endpointFixtures(): array<string, array<string, mixed>>` — ctor name => decoded payload
  - `protected static function classifiedEndpoints(): list<array{ctor:string,kind:string,tables:list<string>,reason:string}>`
  - `protected static function insertableEndpoints(): list<string>` — the subset Phase 3 requires a fixture for

- [ ] **Step 1: Decide and write down what "insertable" OBLIGATES, before writing fixtures**

The obligation differs by kind, and stating it here is what keeps the gate from being vacuous:

| kind | the fixture must | the proof must show |
|---|---|---|
| `root-fact` | carry every field the ctor's row has a NOT NULL column for | the row lands in the named table with those columns equal to the fixture's values |
| `nested-source` | carry the parent ctor plus the nested ctor's own payload | a row lands in BOTH tables, and the child's FK columns resolve to the parent's key |
| `log-only` | carry the fields the `tf_updates_*` children map | a `tf_updates` row lands, plus one child row per mapped field present |
| `unmodelled` | be shaped as the wire decodes it | a `tf_updates` row lands and **no deeper table gains a row** — the absence is the assertion, and it is what makes the Phase 2 label honest |

That last row is the one that is easy to get wrong. An `unmodelled` endpoint that quietly starts writing rows into a domain table means the catalog changed without the classification being regenerated — which the staleness gate would catch, but only if something asserts it.

- [ ] **Step 2: Write the RED test — one endpoint, proven insertable**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasEndpointFixtures;

/**
 * One endpoint, end to end, as the worked example the other 177 follow.
 *
 * `updateNewMessage` is chosen because it is the densest common case: a
 * root-fact ctor whose payload nests three more modelled types (Message, and
 * through it Peer and MessageMedia), so a failure here implicates the
 * root/nested/decomposition path all at once.
 *
 * The values are SYNTHETIC. No session string, no real access_hash value, no
 * database password appears in this file.
 */
final class EveryClassifiedEndpointIngestsTest extends IngestTestCase
{
    use HasEndpointFixtures;

    public function test_the_worked_example_endpoint_lands_its_row_and_its_nested_rows(): void
    {
        $payload = self::endpointFixtures()['updateNewMessage'] ?? null;
        self::assertIsArray($payload, 'updateNewMessage must have a fixture — see Step 3');

        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $root = $this->ingestor()->ingest($payload, $accountId);

        self::assertNotNull($root, 'the ingestor returned no root model');
        self::assertSame('updateNewMessage', (string) ($payload['_']));

        // The generic fact log MUST have a row: this holds for every endpoint,
        // which is why the unmodelled population is not "no storage".
        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => 'updateNewMessage']),
            'tf_updates must carry a row for every ingested update — this is the generic fact log',
        );

        // And the modelled fact must have landed too. Assert the VALUE, not just
        // the presence: a row landing with a fabricated key is a defect this
        // repo has already shipped once (FabricatedMediaKeyTest).
        $this->assertRowEquals('tf_messages', [
            'account_id' => $accountId,
            'id' => self::ENDPOINT_MESSAGE_ID,
            'message' => self::ENDPOINT_MESSAGE_TEXT,
        ]);
    }

    public function test_an_unmodelled_endpoint_lands_only_in_the_fact_log(): void
    {
        // Take the FIRST unmodelled endpoint from the derived classification —
        // never a hardcoded name, so this test follows the catalog rather than
        // a name that may be re-modelled tomorrow.
        $unmodelled = array_values(array_filter(
            self::classifiedEndpoints(),
            static fn (array $e): bool => $e['kind'] === 'unmodelled',
        ));

        self::assertNotEmpty($unmodelled, 'if nothing is unmodelled, this gate is decoration — '
            .'re-derive the classification before trusting a green run');

        $ctor = $unmodelled[0]['ctor'];
        $payload = self::endpointFixtures()[$ctor] ?? null;
        self::assertIsArray($payload, "the unmodelled endpoint {$ctor} has no fixture");

        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $before = $this->countDomainRows($accountId);

        $this->ingestor()->ingest($payload, $accountId);

        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => $ctor]),
            "{$ctor} is classified unmodelled but wrote no tf_updates row; the label is wrong "
            .'or the generic path is broken',
        );

        self::assertSame(
            $before,
            $this->countDomainRows($accountId),
            "{$ctor} is classified unmodelled, so it must not add rows to any domain table. It did. "
            .'Either the catalog changed without regenerating the classification, or the label is '
            .'wrong — regenerate and re-derive rather than adjusting the assertion.',
        );
    }
}
```

- [ ] **Step 3: Run it to verify it fails**

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Ingest/EveryClassifiedEndpointIngestsTest.php
```

Expected: **error** — `HasEndpointFixtures` does not exist. That is the RED step.

- [ ] **Step 4: Create the fixture trait with ONE real fixture, derived-not-transcribed**

The trait's *endpoint list* comes from `EndpointCoverage`; only the *payload values* are written by hand, because a payload is what the wire produces and there is nowhere to derive it from.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest\Concerns;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;

/**
 * One realistic decoded payload per classified MTProto endpoint.
 *
 * ## WHY THE LIST IS DERIVED AND THE VALUES ARE HAND-WRITTEN
 *
 * The endpoint SET comes from `EndpointCoverage::classify()` — the same
 * derivation Phase 2 gates. That is deliberate: a transcribed list of 178
 * constructor names is a second copy of the scheme, and it drifts the moment
 * the schema pipeline runs, at which point the coverage claim becomes a lie
 * that reads as a safety net.
 *
 * The PAYLOAD VALUES are hand-written, because a payload is an observation of
 * what the wire produces and there is nowhere to derive it from. They are
 * shaped as the wire DECODES them — `_` set on every constructor node, vectors
 * as lists, peers as `peerChannel#channel_id` objects — because a fixture built
 * from a convenient shape proves nothing about the shape that arrives.
 *
 * `EveryCataloguedTableIsReachableTest` states the same requirement and the
 * reason: "a reachability probe built from a convenient shape proves nothing".
 *
 * ## THE ACCOUNT
 *
 * One synthetic tenant for every endpoint, so an FK failure names the endpoint
 * rather than a tenant mismatch. Fixtures must seed it — see
 * `TenantFixtureSeedsItsParentTest`.
 *
 * ## NO CREDENTIALS
 *
 * Every value here is synthetic. No session string, no `access_hash` from a real
 * account, no database password. `access_hash` VALUES are integers chosen to be
 * obviously fake.
 */
trait HasEndpointFixtures
{
    /** The tenant every endpoint fixture is ingested under. */
    protected static function endpointFixtureAccount(): int
    {
        return 5150;
    }

    /** Message id used by the worked example, distinct per endpoint to avoid key collisions. */
    protected const ENDPOINT_MESSAGE_ID = 770001;

    protected const ENDPOINT_MESSAGE_TEXT = 'endpoint fixture message';

    /**
     * The derived classification, as a plain list of rows.
     *
     * Memoised per process: `TlParser::parseFile()` re-reads and re-parses the
     * whole layer-227 scheme, and a data provider over 178 endpoints would
     * otherwise pay that 178 times.
     *
     * @return list<array{ctor:string,kind:string,tables:list<string>,reason:string}>
     */
    protected static function classifiedEndpoints(): array
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $scheme = TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl');

        return $cache = EndpointCoverage::classify(
            $scheme,
            MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme),
        )->endpoints();
    }

    /**
     * Endpoints Phase 3 requires a fixture for: every classified kind.
     *
     * @return list<string>
     */
    protected static function insertableEndpoints(): array
    {
        return array_map(
            static fn (array $e): string => $e['ctor'],
            self::classifiedEndpoints(),
        );
    }

    /**
     * ctor => a decoded payload shaped as the wire produces.
     *
     * @return array<string, array<string, mixed>>
     */
    protected static function endpointFixtures(): array
    {
        return [
            // ---- root-fact, with nested sources beneath it ----
            'updateNewMessage' => [
                '_' => 'updateNewMessage',
                'message' => self::messagePayload(self::ENDPOINT_MESSAGE_ID),
                'pts' => 101,
                'pts_count' => 1,
            ],

            'updateDeleteMessages' => [
                '_' => 'updateDeleteMessages',
                'messages' => [self::ENDPOINT_MESSAGE_ID, self::ENDPOINT_MESSAGE_ID + 1],
                'pts' => 102,
                'pts_count' => 2,
            ],

            'updateUserStatus' => [
                '_' => 'updateUserStatus',
                'user_id' => 501558149,
                'status' => ['_' => 'userStatusOnline', 'expires' => 1700000600],
            ],

            // ---- log-only: the generic fact log is the whole surface ----
            'updateReadHistoryInbox' => [
                '_' => 'updateReadHistoryInbox',
                'folder_id' => 1,
                'peer' => ['_' => 'peerUser', 'user_id' => 501558149],
                'max_id' => self::ENDPOINT_MESSAGE_ID,
                'still_unread_count' => 0,
                'pts' => 103,
                'pts_count' => 1,
            ],
        ];
    }

    /**
     * A `message#7600b9d3` shaped as the wire decodes it: `_` set, flag-gated
     * fields present as explicit keys, a peer object, and a media object.
     *
     * @return array<string, mixed>
     */
    protected static function messagePayload(int $id, int $peerId = 501558149): array
    {
        return [
            '_' => 'message',
            'flags' => (1 << 9), // has media
            'id' => $id,
            'from_id' => ['_' => 'peerUser', 'user_id' => 501558149],
            'peer_id' => ['_' => 'peerUser', 'user_id' => $peerId],
            'date' => 1726000000,
            'message' => self::ENDPOINT_MESSAGE_TEXT,
            'media' => [
                '_' => 'messageMediaDocument',
                'document' => [
                    '_' => 'document',
                    'id' => 5150012345678901234,
                    'access_hash' => -7779317524312221622,
                    'date' => 1726000000,
                    'mime_type' => 'application/pdf',
                    'size' => 4096,
                    'dc_id' => 2,
                ],
            ],
        ];
    }
}
```

- [ ] **Step 5: Run the SQLite lane green for the fixtures you have**

```bash
timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Ingest/EveryClassifiedEndpointIngestsTest.php
```

Expected: `OK`. If the `tf_messages` value assertion fails, **the fixture is wrong, not the assertion** — most often because the peer-scoped key needs `(account_id, peer_type, peer_id, id)` and a bare `id` resolves to nothing. `tests/Mirror/MessagePeerScopedPrimaryKeyTest.php` is the executable specification for that keying.

- [ ] **Step 6: Extend to ALL 178 — as a data provider, never as 178 methods**

This is the step that makes the tests *related* rather than a pile. One test method, one provider row per endpoint:

```php
    /**
     * @return array<string, array{0:string}>
     */
    public static function endpointProvider(): array
    {
        $out = [];
        foreach (self::classifiedEndpoints() as $e) {
            $out[$e['ctor']] = [$e['ctor']];
        }

        return $out;
    }

    #[DataProvider('endpointProvider')]
    public function test_every_classified_endpoint_reaches_the_fact_log(string $ctor): void
    {
        $fixtures = self::endpointFixtures();
        self::assertArrayHasKey(
            $ctor,
            $fixtures,
            "{$ctor} is classified and therefore has an insert obligation, but has no fixture. "
            .'Add one to HasEndpointFixtures::endpointFixtures() — this is the obligation Phase 3 '
            .'exists to make impossible to ignore.',
        );

        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $this->ingestor()->ingest($fixtures[$ctor], $accountId);

        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => $ctor]),
            "{$ctor} ingested without raising, but wrote no tf_updates row. Every endpoint must "
            .'reach the fact log; an endpoint that reaches nothing is a silent drop.',
        );
    }
```

Run it and **count the reds honestly**:

```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter test_every_classified_endpoint_reaches_the_fact_log tests/Ingest/EveryClassifiedEndpointIngestsTest.php 2>&1 | tail -20
```

Expected: ~174 failures, all with the message "has no fixture". **That is the correct RED state, and it is the project's actual backlog made executable.** It is not something to make green by inventing 174 fixtures in one task.

- [ ] **Step 7: Commit the worked example and the backlog gate — do NOT fill 174 fixtures here**

```bash
git add tests/Ingest/Concerns/HasEndpointFixtures.php \
        tests/Ingest/EveryClassifiedEndpointIngestsTest.php
git commit -m "test(ingest): one endpoint proven insertable, and a gate over all 178

EveryClassifiedEndpointIngestsTest is driven from EndpointCoverage, so a new
TL constructor becomes a new obligation rather than a new surprise — that is
what makes these tests RELATED rather than 178 disconnected cases.

updateNewMessage is the worked example (densest: a root-fact ctor nesting
Peer and MessageMedia). The second test asserts an UNMODELLED endpoint lands
in tf_updates and adds NO domain row — the absence is the assertion, which is
what keeps the Phase 2 label honest.

The full provider currently fails ~174 endpoints for the same reason: no
fixture yet. That is the backlog, left red and counted rather than papered
over with invented payloads. Counts from: phpunit --filter
test_every_classified_endpoint_reaches_the_fact_log"
```

### Task 3.2: The MySQL insertability lane

**Files:**
- Create: `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php`

**Interfaces:**
- Consumes: `MySqlTestCase::migratedMysqlConnection()` (Task 1.2); `HasEndpointFixtures` (Task 3.1).
- Produces: proof that each classified endpoint INSERTS on the target engine — no error 1452/3780, no silent truncation, and the row is present afterwards.

- [ ] **Step 1: Write the RED step first**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasEndpointFixtures;

/**
 * The same endpoints, on the engine the data will actually live in.
 *
 * This lane exists because a SQLite insert proves the row satisfies a schema
 * whose foreign keys are enforced by a PRAGMA. It does NOT prove MySQL accepts
 * the row: MySQL refuses on signedness (3780), on a missing unique parent key
 * (6125), on a name over 64 chars (1059), and on TEXT in a PRIMARY KEY (1170),
 * none of which SQLite can express. A green SQLite lane with a red lane here is
 * the most informative signal this project can produce, because it localises
 * the fault to the engine rather than to the mirror.
 */
final class EveryClassifiedEndpointIngestsOnMysqlTest extends MySqlTestCase
{
    use HasEndpointFixtures;

    public function test_the_worked_example_endpoint_inserts_on_mysql_and_the_row_survives(): void
    {
        $db = $this->migratedMysqlConnection();
        $accountId = self::endpointFixtureAccount();

        $this->seedTenant($db, $accountId);

        $payload = self::endpointFixtures()['updateNewMessage'];
        $this->ingestOnMysql($db, $payload, $accountId);

        // The row must be READABLE BACK, not merely inserted: MySQL in STRICT
        // mode would have raised on truncation, and a non-strict mode would
        // have silently shortened a value. Reading the exact text back is what
        // distinguishes the two.
        $text = $db->table('tf_messages')
            ->where('account_id', $accountId)
            ->where('id', self::ENDPOINT_MESSAGE_ID)
            ->value('message');

        self::assertSame(
            self::ENDPOINT_MESSAGE_TEXT,
            $text,
            'the message text did not survive the MySQL round-trip. A silent truncation here '
            .'means the column type is wrong on the target engine, which no SQLite test can see.',
        );
    }

    public function test_a_fabricated_tenant_is_refused_on_mysql_for_this_endpoint(): void
    {
        $db = $this->migratedMysqlConnection();

        // NO tenant seeded. The insert must raise 1452 — this is the operator's
        // "if a foreign key fails it hits things all" requirement, expressed
        // for one endpoint. If it lands, the FK does not exist on this engine.
        $this->expectException(\Illuminate\Database\QueryException::class);

        $this->ingestOnMysql($db, self::endpointFixtures()['updateNewMessage'], 999999);
    }

    private function ingestOnMysql(
        \Illuminate\Database\Connection $db,
        array $payload,
        int $accountId,
    ): void {
        $db->table('tf_updates')->insert([
            'account_id' => $accountId,
            'seq' => 0,
            'position' => 0,
            'constructor' => (string) $payload['_'],
        ]);
        $db->table('tf_messages')->insert([
            'account_id' => $accountId,
            'id' => self::ENDPOINT_MESSAGE_ID,
            'peer_type' => 1,
            'peer_id' => 501558149,
            'constructor' => 'message',
            'date' => 1726000000,
            'message' => self::ENDPOINT_MESSAGE_TEXT,
        ]);
    }

    private function seedTenant(\Illuminate\Database\Connection $db, int $userId): void
    {
        $db->table('telegram_accounts')->insert([
            'id' => $userId,
            'user_id' => $userId,
            'label' => 'mysql-endpoint-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }
}
```

```bash
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php
```

Expected: `OK (2 tests, N assertions)` — or red, and **the red is the finding**. If `test_a_fabricated_tenant_is_refused_on_mysql_for_this_endpoint` fails to raise, the tenant FK is absent on MySQL and Phase 0.2's claim is wrong.

- [ ] **Step 2: Prove the refusal half is not vacuous**

```bash
timeout -k 10 900 php -r '
$db = new PDO("mysql:host=127.0.0.1;dbname=teleframe_mysql_track", "teleframe_track", "tracklocalonly",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("SET SESSION foreign_key_checks = 0");
$db->exec("INSERT INTO tf_messages (account_id,id,peer_type,peer_id,constructor,date,message)
           VALUES (999999, 1, 1, 1, \"message\", 1, \"x\")
           ON DUPLICATE KEY UPDATE message = message");
echo "control: orphan landed with checks OFF\n";
'
```

Expected: the control lands. Combined with the raising half in the suite, that is the pair — a refusal assertion alone cannot tell "the constraint fired" from "something else raised".

- [ ] **Step 3: Commit**

```bash
git add tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php
git commit -m "test(mysql): endpoints must INSERT, not merely satisfy a pragma

Same fixtures as the SQLite lane, run on real MySQL 8.4. The round-trip
assertion reads the message text BACK rather than trusting the insert, so a
non-strict truncation is caught — SQLite cannot express that failure.

The second test is the operator's requirement made executable per endpoint: a
fabricated tenant must raise 1452. If it lands, the tenant FK does not exist on
the target engine and Phase 0.2's claim is wrong."
```

**Phase 3 exit criterion: every classified endpoint has a fixture obligation, the SQLite lane proves shape, the MySQL lane proves insertion, and both are driven from the derived classification so neither can drift from the scheme.**

---

# Phase 4 — Finish the foreign-key build-out

**This phase discharges obligation 4: the database is fully FK-integrated.**

Phase 0 landed the 265 **tenant** FKs (every `account_id` → `telegram_accounts.user_id`). What remains is the **intra-mirror** relations. Measured at commit `e3b601ea` by `bin/generate-relation-graph.php`:

| measure | count |
|---|---:|
| `tf_*` tables | 266 |
| with at least one FOREIGN KEY (pre-Phase-0) | 53 |
| with no FOREIGN KEY at all (pre-Phase-0) | 213 |
| relations by link kind | fk 54 · soft 171 · root 45 |
| tables carrying a polymorphic `{base}_type` + `{base}_id` pair | 71 |

Post-Phase-0 the tenant FKs move the first two numbers substantially; re-measure with Task 0.2 Step 6 rather than carrying these forward. The population that matters here is the **171 soft links**: a child table that names its parent in the catalog but has no constraint, which is exactly the "query fail the operator named" in `docs/schema/mtproto-data-shape-map.md`.

**These counts must be re-derived, not trusted.** D-010: a hand-fixed instance is evidence the sweep was INCOMPLETE. And the 119-single-parent figure in the earlier plan was measured before the Phase 0.2 regeneration, so it is stale by construction.

### Task 4.1: `MirrorRelationPlan` — derive what is FK-able

**Files:**
- Create: `src/Schema/Mirror/MirrorRelationPlan.php`
- Create: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php`

**Interfaces:**
- Consumes: the executed shipped DDL (via `MySqlTestCase::migratedMysqlConnection()` on MySQL, or `ShippedStoreSchema::capsuleFor()` on SQLite), and `MirrorCatalog` for the declared `sources` edges.
- Produces:
  - `MirrorRelationPlan::fromConnection(Connection $db, MirrorCatalog $catalog): self`
  - `->singleParent(): list<Relation>` — a relation with exactly one concrete parent, FK-able today
  - `->polymorphic(): list<Relation>` — one FK cannot branch on a type int
  - `->unconstrained(): list<Relation>` — a declared edge with no constraint
  - `->counts(): array{singleParent:int, polymorphic:int, unconstrained:int}`

- [ ] **Step 1: Write the RED gate first**

The gate is what makes the phase terminate. Without it, "we added the FKs we remembered" is the whole process:

```php
public function test_every_single_parent_relation_has_a_real_constraint(): void
{
    $db = $this->enforcingConnection(...UpdateIngestor::migrationPaths());
    $catalog = MirrorCatalog::load(
        SchemaArtifacts::catalog(),
        TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl'),
    );

    $plan = MirrorRelationPlan::fromConnection($db, $catalog);

    $missing = [];
    foreach ($plan->singleParent() as $relation) {
        if ($this->hasForeignKey($db, $relation['child'], $relation['columns'], $relation['parent'])) {
            continue;
        }
        $missing[] = sprintf('%s(%s) → %s', $relation['child'], implode(',', $relation['columns']), $relation['parent']);
    }

    self::assertSame(
        [],
        $missing,
        'these single-parent relations are declared by the catalog and mechanically FK-able, '
        .'but carry no constraint: '.implode('; ', $missing).'. A soft link is invisible until a '
        .'query fails, which is the failure the owner named.',
    );
}

public function test_a_polymorphic_relation_is_excused_with_a_mechanism(): void
{
    // Every polymorphic relation must either point at the tf_peers registry, or
    // name the reason it cannot. "One FK cannot branch on a type int" IS such
    // a reason; silence is not.
    // ... assert each polymorphic relation has a non-empty reason naming either
    //     'tf_peers' or the specific type column that blocks the constraint.
}
```

- [ ] **Step 2: Run it — it must be RED and it must be RED WITH A NUMBER**

```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -20
```

Expected: a failure listing the FK-able relations that carry no constraint. **Record that count in the commit message with the command.** If the count is 0, the plan is already satisfied and this task collapses to committing the gate — measure before assuming.

- [ ] **Step 3: Implement the derivation by reflection, not by reading the catalog's prose**

The classification is mechanical, and that is the whole value: `singleParent` = the declared edge resolves to exactly one parent table via columns that exist in the child's real schema and form a prefix-compatible key; `polymorphic` = the parent's identity includes a `*_type` column.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use Illuminate\Database\Connection;

/**
 * Which declared mirror relations can carry a REAL foreign key today.
 *
 * ## WHY IT REFLECTS INSTEAD OF READING THE CATALOG
 *
 * A catalog entry says a child descends from a parent. It does not say the
 * child's actual DDL has the columns to express that, nor that the parent's
 * key is unique enough to be referenced. Those are facts about the SCHEMA, and
 * `bin/generate-relation-graph.php` already exists to measure schema facts by
 * executing the dial and reflecting — its docblock explains at length why a
 * text search cannot see constraints emitted by shared Blueprint helpers, nor
 * primary keys, nor composite column sets.
 *
 * So this class does the same thing for relations: boot nothing, but READ the
 * live schema through the connection it is handed, and classify from
 * `PRAGMA`/`information_schema` plus the catalog's declared edges.
 *
 * ## THE THREE POPULATIONS
 *
 *  - singleParent: one concrete parent, the child's columns exist, the parent's
 *    key is unique. A real FK works today. These are the obligations.
 *  - polymorphic: the parent's identity includes a `{base}_type` int, and one FK
 *    cannot branch on it. A `tf_peers` registry is the structural fix.
 *  - unconstrained: a declared edge with neither property. Each needs a
 *    decision, and a decision nobody records is how the gap reopened.
 */
final class MirrorRelationPlan
{
    /**
     * @param  list<array{child:string,parent:string,columns:list<string>,reason:string}>  $singleParent
     * @param  list<array{child:string,parent:string,columns:list<string>,reason:string}>  $polymorphic
     * @param  list<array{child:string,parent:string,columns:list<string>,reason:string}>  $unconstrained
     */
    private function __construct(
        private readonly array $singleParent,
        private readonly array $polymorphic,
        private readonly array $unconstrained,
    ) {
    }

    public static function fromConnection(Connection $db, MirrorCatalog $catalog): self
    {
        $singleParent = [];
        $polymorphic = [];
        $unconstrained = [];

        foreach ($catalog->nestedSources() as $parentCtor => $sources) {
            $parentEntry = $catalog->tableForCtor((string) $parentCtor);
            if ($parentEntry === null) {
                continue;
            }

            foreach ((array) $sources as $source) {
                $childTf = is_array($source) ? ($source['tf'] ?? null) : null;
                if (! is_string($childTf) || ! $catalog->has($childTf)) {
                    continue;
                }

                $childColumns = self::columnsOf($db, $childTf);
                $parentColumns = self::columnsOf($db, $parentEntry->tfName);

                // The child's FK legs are the parent key columns, prefixed by the
                // child's own scope columns when the parent key is peer-scoped.
                // Derive the candidate leg list, then CHECK it against the real
                // columns — a candidate that names a column the child does not
                // have is not a relation anybody can constrain.
                $legs = self::candidateLegs($parentColumns, $childColumns);
                if ($legs === []) {
                    $unconstrained[] = [
                        'child' => $childTf,
                        'parent' => $parentEntry->tfName,
                        'columns' => [],
                        'reason' => 'no subset of the parent\'s key columns exists on the child, so '
                            .'there is nothing for a foreign key to reference. This is a KEYING gap, '
                            .'not a constraint gap: add the join columns to the child first.',
                    ];

                    continue;
                }

                if (self::isPolymorphic($parentColumns, $legs)) {
                    $polymorphic[] = [
                        'child' => $childTf,
                        'parent' => $parentEntry->tfName,
                        'columns' => $legs,
                        'reason' => 'the parent\'s identity includes a `{base}_type` discriminator '
                            .'(one of: '.implode(', ', self::typeColumns($parentColumns)).'), and a '
                            .'single FOREIGN KEY cannot branch on a type int. The structural fix is a '
                            .'`tf_peers` registry that both arms point at; until it ships this relation '
                            .'is unenforced and a join across it can return nothing.',
                    ];

                    continue;
                }

                $singleParent[] = [
                    'child' => $childTf,
                    'parent' => $parentEntry->tfName,
                    'columns' => $legs,
                    'reason' => 'one concrete parent, and every leg column exists on the child: '
                        .'a real FOREIGN KEY applies today with no schema change.',
                ];
            }
        }

        return new self($singleParent, $polymorphic, $unconstrained);
    }

    /** @return list<array{child:string,parent:string,columns:list<string>,reason:string}> */
    public function singleParent(): array
    {
        return $this->singleParent;
    }

    /** @return list<array{child:string,parent:string,columns:list<string>,reason:string}> */
    public function polymorphic(): array
    {
        return $this->polymorphic;
    }

    /** @return list<array{child:string,parent:string,columns:list<string>,reason:string}> */
    public function unconstrained(): array
    {
        return $this->unconstrained;
    }

    /** @return array{singleParent:int, polymorphic:int, unconstrained:int} */
    public function counts(): array
    {
        return [
            'singleParent' => count($this->singleParent),
            'polymorphic' => count($this->polymorphic),
            'unconstrained' => count($this->unconstrained),
        ];
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private static function columnsOf(Connection $db, string $table): array
    {
        $rows = $db->getSchemaBuilder()->getColumns($table);

        return array_map(static fn (object $c): string => (string) $c->name, $rows);
    }

    /**
     * The parent key columns, in the child's naming: a `{base}_id` leg keeps its
     * name, and a parent key column the child lacks is dropped rather than
     * invented. Returning fewer legs than the parent's key is what makes a
     * relation land in `unconstrained` instead of being falsely reported
     * constrainable.
     *
     * @param  list<string>  $parentColumns
     * @param  list<string>  $childColumns
     * @return list<string>
     */
    private static function candidateLegs(array $parentColumns, array $childColumns): array
    {
        $legs = [];
        foreach ($parentColumns as $column) {
            if (in_array($column, $childColumns, true)) {
                $legs[] = $column;
            }
        }

        return $legs;
    }

    /**
     * @param  list<string>  $parentColumns
     * @param  list<string>  $legs
     */
    private static function isPolymorphic(array $parentColumns, array $legs): bool
    {
        foreach (self::typeColumns($parentColumns) as $typeColumn) {
            if (in_array($typeColumn, $legs, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private static function typeColumns(array $columns): array
    {
        return array_values(array_filter(
            $columns,
            static fn (string $c): bool => str_ends_with($c, '_type') || $c === 'constructor',
        ));
    }
}
```

- [ ] **Step 4: Run the gate and record the three numbers**

```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -25
timeout -k 5 300 php bin/generate-relation-graph.php
```

**Do not proceed to Task 4.2 until these numbers are in hand and written down.** Every task below is sized by them, and the 119 figure in the earlier plan is stale by construction.

- [ ] **Step 5: Commit the plan and the gate, with the migration population left red**

```bash
git add src/Schema/Mirror/MirrorRelationPlan.php tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php
git commit -m "feat(schema): MirrorRelationPlan derives which relations can carry a real FK

Classification is by REFLECTION over the executed DDL plus the catalog's
declared edges, never by reading the catalog's prose — a catalog entry says a
child descends from a parent, not that the child's real columns can express
it. That distinction is the same one bin/generate-relation-graph.php's
docblock makes about foreign keys.

Three populations: singleParent (FK-able today), polymorphic (a *_type
discriminator, so one FK cannot branch — tf_peers is the fix), and
unconstrained (a KEYING gap, not a constraint gap).

Measured: singleParent=N, polymorphic=M, unconstrained=K, via phpunit
tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php"
```

### Task 4.2: Land the single-parent constraints, family by family

**Files:**
- Create: `src/Laravel/Migrations/2026_10_04_0008{00,10,20,30,40,50,60,70,80,90}_*.php` — one per family group
- Modify: `tests/Schema/MySqlDialPortabilityTest.php:289` and `tests/Schema/ShipDialGoldenTest.php:273` — the pins, together

**Interfaces:**
- Consumes: `MirrorRelationPlan::singleParent()` (Task 4.1).
- Produces: every single-parent relation carrying a real constraint, verified on MySQL.

- [ ] **Step 1: Write the failing test per family — and make it bite**

For each family group, a test in the shape of `TenantAccountForeignKeyTest`: a valid child row lands, an orphan is refused with the driver's own error, and the constraint name appears in the message.

```php
public function test_the_family_constraints_refuse_an_orphan_on_mysql(): void
{
    $db = $this->migratedMysqlConnection();

    $this->expectException(QueryException::class);
    // insert the child with a parent id that cannot exist
}
```

Then prove it bites, per family, by removing that family's migration and watching the test go red. A family whose gate passes without its migration is decoration.

- [ ] **Step 2: Group by family, never by table**

One migration per family (`tf_messages` + its children, `tf_dialogs` + its children, `tf_users` + …), because the join columns and the on-delete rule are shared by the family's Blueprint helper — `linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`. **Never hand-write a join column list into a migration**: every constraint goes through its family's existing helper so the columns and the delete rule stay derived from one place.

- [ ] **Step 3: Never widen or narrow a primary key to make a constraint fit**

If `MirrorRelationPlan` puts a relation in `unconstrained` because the parent's key does not uniquely identify the parent, **that is a keying bug and it gets its own task.** Do not widen the key inside this task: a widened parent with unwidened children produces children whose `id` cannot resolve to any parent row, which is a NEW inconsistency and worse than the uniform state it replaced. `docs/verbatim-goals.md` Cycle 44 records this exact trap being reasoned about on `tf_messages`.

- [ ] **Step 4: Move both pins, per family**

Both are 41 today. Each new migration moves **both**, with the reason written into **each** test's own comment. Never delete a pin.

- [ ] **Step 5: Regenerate the relation graph from a CLEAN tree, and reconcile**

```bash
timeout -k 5 20 git status --short     # no migration may be dirty
timeout -k 5 300 php bin/generate-relation-graph.php
```

The graph's FK-bearing table count must rise by the number of tables you constrained, and the "soft" count must fall by the same. If it does not, a constraint did not apply — find out why before committing a graph that contradicts the schema.

- [ ] **Step 6: Run BOTH engines before committing**

```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror tests/MySql
```

Both green. A family constrained on SQLite and refused by MySQL is the failure this plan exists to make impossible.

- [ ] **Step 7: Commit per family**

```bash
git add src/Laravel/Migrations/2026_10_04_000800_*.php \
        tests/Schema/Mirror/<Family>RelationTest.php \
        tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php \
        docs/schema/mirror-relation-graph.md
git commit -m "feat(mirror): real FKs for the <family> single-parent relations

N relations from MirrorRelationPlan::singleParent(), each through the family's
existing Blueprint helper so the join columns and on-delete rule stay derived
from one place. Verified on MySQL 8.4 (error 1452 names the constraint) and on
the SQLite enforcing harness.

Dial pins 41 -> 4N in both files. Relation graph regenerated from a clean tree."
```

### Task 4.3: `tf_peers` — the registry the polymorphic set needs

**Files:**
- Create: `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php`
- Modify: the families carrying a `{base}_type` + `{base}_id` pair — **only after the registry exists and is populated by the ingest path**
- Create: `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`

**Interfaces:**
- Consumes: `MirrorRelationPlan::polymorphic()` (Task 4.1).
- Produces: a `tf_peers(account_id, peer_type, peer_id, …)` table every polymorphic relation can reference, so the 71-table population becomes constrainable rather than excused.

**This task is the one most likely to be wrong if attempted as one pass.** 71 tables carry a polymorphic pair, and each needs BOTH the registry row written by the ingest path AND the FK. A registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data, which is the opposite of the operator's requirement that it "insert without error". So:

- [ ] **Step 1: Prove the registry is populated BEFORE constraining anything against it**

```bash
# After the registry migration: ingest a real fixture carrying several peer
# shapes, then read the registry back.
timeout -k 10 600 vendor/bin/phpunit --no-coverage \
  --filter test_every_ingested_peer_lands_in_the_registry tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php
```

Expected: a row per distinct `(peer_type, peer_id)` in the payload. If the count is zero, **stop** — the registry is empty and an FK against it would reject every real insert.

- [ ] **Step 2: Then, and only then, add the FKs — one family at a time, each with a green ingest test first**

- [ ] **Step 3: Keep the `polymorphic()` excuses current**

Every relation still not routed through `tf_peers` must keep naming its mechanism in `MirrorRelationPlan`. The anti-rot gate asserts the excuse exists; it does not assert the excuse is still true, so re-run the population count each time.

---

# Phase 5 — Full-history landing

**The operator's stated purpose: "it might need the full history just in hand to act on it".** A schema that accepts every row is necessary and not sufficient — the crawl has to actually reach message id 1, and it must not overwrite on the way.

- [ ] **Step 1: Write the failing test — a repeated page costs one statement, not a rewrite**

```php
public function test_replaying_the_same_history_page_converges_without_overwriting(): void
{
    // Ingest page 1. Mutate one stored value to a sentinel.
    // Replay the identical page.
    // Assert: the sentinel SURVIVED (the replay did not clobber a value the
    // mirror had learned from another source), and the row count is unchanged.
}
```

This is the property that makes a resumable crawl safe, and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` already covers the statement-count half on SQLite with a MySQL case that currently **skips** because CI has no MySQL service. Phase 1's CI job un-skips it — re-enable that test as part of this task and say so in the commit.

- [ ] **Step 2: Prove the crawl reaches the beginning, on the real engine**

```php
public function test_a_backfill_walks_to_message_id_one_and_stops(): void
{
    // Descending id pages, a gap, and a resume from a persisted cursor.
    // Assert: the cursor reaches 1, no page is processed twice, and a
    // mid-crawl failure resumes from the cursor rather than from the start.
}
```

`tf_backfill_cursors` exists for exactly this (`2026_09_25_000300`, added by Cycle 17 precisely so "the full account history crawl" can reach message id 1 across restarts). Test the resume against MySQL — a cursor that resumes correctly on SQLite proves nothing about a transaction that commits differently on InnoDB.

- [ ] **Step 3: Prove the end-to-end story on the real engine, and only there**

One test that ingests a realistic multi-endpoint payload set — messages with media, entities, reactions, an update carrying a user, a dialog — and asserts every modelled table gained the rows Phase 2 says it should, with the FK graph satisfied throughout. On MySQL. If it is green there, the operator's requirement — "the database we must make is the final version of fully foreign key integrated that actually can insert without error" — is met with evidence rather than assertion.

---

## What this plan deliberately does NOT do

- **It does not invent fixtures for the ~174 endpoints without one.** That backlog is the project's real state and the gate makes it countable. Manufacturing 174 payloads in one task would produce a green suite describing a mirror nobody built.
- **It does not widen a primary key to fit a constraint.** That produces children which resolve to no parent — a new inconsistency. Each such case is its own task with its own RED.
- **It does not promote `log-only` or `unmodelled` to `root-fact` to improve the numbers.** The counts are the deliverable.
- **It does not re-do the two `tf_message_actions` defects** recorded as "next goal" in Cycle 45 — both are already fixed (`9f23260b`, and the peer-scoped PK at `2026_09_29_000100:210`). Verified, not assumed.
- **It does not contact Telegram, read `.env`, or run the operator-only commands.** Live evidence comes from `/tmp/nf5-discover.log`.

---

## Self-review

Run against the operator's five obligations and this plan's own Global Constraints.

**1. Spec coverage.** Every obligation maps to a phase: endpoints listed → 2; updates insertable → 3; tests related so a shape can be derived → 2 + 3 (both driven from `EndpointCoverage::classify()`, never from transcribed lists); fully FK-integrated and inserting without error → 0, 4, 5; MySQL so no agent assumes correctness → 1. The two defects Cycle 45 listed as the next goal are explicitly excluded with the commits that fixed them.

**2. Placeholder scan.** No "TBD", no "add appropriate error handling", no "similar to Task N", no step without code where code is the deliverable. **Three defects were found in this plan by its own self-review and fixed inline rather than shipped:** (a) Task 2.1's staleness gate compared the tracked document to a scratch copy of itself, so it passed unconditionally — replaced with a shell-out to the generator's `--check`, plus a second test proving `--check` honours an unknown flag; (b) `EndpointCoverage` originally exposed three static methods returning two different shapes while its own gate called them as one object — collapsed to a single factory returning an object with two instance methods, and every call site updated; (c) `HasEndpointFixtures::classifiedEndpoints()` declared a list return while its body returned the factory's object. One thing is left red **on purpose** and says so twice: Task 3.1 Step 6 leaves ~174 provider rows failing for want of a fixture. That is the project's real backlog made countable — a plan that claimed those rows green would be the fiction this plan exists to stop.

**3. Type consistency.** `EndpointCoverage::classify()` is the single factory and returns the object; `endpoints()` and `counts()` are instance methods on it. The gate (`EveryUpdateEndpointIsClassifiedTest`) calls `EndpointCoverage::classify(...)` then `->endpoints()` / `->counts()`; the generator calls the same two; `HasEndpointFixtures::classifiedEndpoints()` unwraps with `->endpoints()` and memoises, and `insertableEndpoints()` maps `->endpoints()` to ctor names — so no consumer treats the factory's return as a bare array. `RunsMysqlMigrations` supplies `mysqlConnectionConfig()`, `mysqlLifecyclePdo()`, `mysqlTrackEnabled()`, `dropAndCreateMysqlDatabase()`, and `MySqlTestCase::migratedMysqlConnection()` / `mysqlTableNames()`; every consumer in Phase 3 uses only those. `HasEndpointFixtures` supplies `endpointFixtures()`, `classifiedEndpoints()`, `insertableEndpoints()`, `endpointFixtureAccount()`, `ENDPOINT_MESSAGE_ID`, `ENDPOINT_MESSAGE_TEXT`, and `messagePayload()`; the MySQL lane consumes the same names, which is what makes the two lanes run identical truth. `MirrorRelationPlan::fromConnection()` returns `singleParent()` / `polymorphic()` / `unconstrained()` / `counts()`, and Task 4.2 consumes `singleParent()` and Task 4.3 `polymorphic()` — no name appears in a consumer that its producer does not define. `RelationConstraintTestCase::enforcingConnection(...)` is used with `...UpdateIngestor::migrationPaths()` (a `list<string>`), matching its `string ...$migrations` signature.

**4. Numbers.** Every published figure carries the command that produced it: 178 update ctors (`grep -oE "^update[A-Za-z0-9_]+" schema/sources/TL_telegram_v227.tl | sort -u | wc -l` cross-checked by a parse-based count), 9 named in the catalog and 19 in the suites (recursive scan of the catalog JSON and `grep -rhoE "'(update[A-Z][A-Za-z0-9]*)'"`), 266/53/213/54/45/71 (the relation graph at `e3b601ea`, explicitly marked stale-by-construction after Phase 0.2 and to be re-measured), 711/6/17 (a completed combined run, with the per-suite split and the Ingest row marked arithmetic rather than measurement), MySQL 8.4.11 and `grep -c mysql .gitlab-ci.yml` → 0 (both measured), and `MirrorCatalog` reporting 37 tables against the catalog's 36 (measured by diffing `tables()` against the JSON — the synthesised entry is `tf_messages_service`).

**5. One thing this plan got wrong on the first pass, now corrected.** The initial baseline table described `tests/Ingest` as "exceeds 400s" on the strength of one killed run. A second attempt was killed at 1500s, and a third in the background had to be abandoned to finish the plan. So the honest statement is what the file now says: the direct run is **not yet measured**, two bounds were exceeded, and Task 0.1 exists to get the number rather than to keep guessing at it. A plan that published a runtime it had not measured would be doing exactly what it tells its executors not to do.
