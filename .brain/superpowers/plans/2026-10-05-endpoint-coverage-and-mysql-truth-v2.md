# Endpoint Coverage & the MySQL Truth Track — Plan v2 (status update)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every one of the 178 `update*` endpoints provably insertable into a fully foreign-keyed relational database, proven on a real MySQL/InnoDB engine rather than SQLite.

**Status of v1:** Phases 0, 1, 2 and 5 are **LANDED**. Phase 3 is **partially landed** (the SQLite lane exists; the fixture backlog and the MySQL lane are open). Phase 4 is **in flight** (1 of 10 FK families landed, 7 dispatched, 3 not yet dispatched, `tf_peers` not started).

**v1 this supersedes:** `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`
**Work-list it defers to:** `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` (the measured 129-relation / 22-family dispatch list)
**Spec:** `docs/verbatim-goals.md` Cycle 45 · `docs/decisions.md` D-005, D-007/D-009, D-010, D-012, D-013, D-014, D-017
**Measured at:** HEAD `cda787a9`, branch `main`, 2026-10-05.

---

## Measured baseline — 2026-10-05, HEAD `cda787a9`

Every figure below was produced by the command printed beside it. **Do not trust this table without re-running Task 0.1** — the tree moves.

```bash
git log --oneline -12
```

| measure | value | command |
|---|---:|---|
| curated dial migrations on disk | **42** | `ls -1 src/Laravel/Migrations/*.php \| wc -l` |
| dial pin `CURATED_DIAL_COUNT` | **42** | `tests/Schema/MySqlDialPortabilityTest.php:297` |
| dial pin `assertLessThanOrEqual` | **42** | `tests/Schema/ShipDialGoldenTest.php:280` |
| `update*` constructors in layer-227 TL | **178** | `grep -cE "^update[A-Za-z0-9_.]*" schema/sources/TL_telegram_v227.tl` |
| classified endpoint universe | **175** | `EndpointCoverage::classify()` (D-016: 3 declared APIs absent from v227) |
| endpoint fixture group files landed | **0 of 9** | `ls -1 tests/Ingest/Concerns/EndpointFixtures/` → only `Loader.php` |
| endpoints without a fixture | **171** | `phpunit --filter test_every_classified_endpoint_reaches_the_fact_log` |
| FK families landed | **1 of 10** | `ls -1 src/Laravel/Migrations/2026_10_04_0008*.php` → only `000800` |
| single-parent relations in the anti-rot gate | **129** → **128** after the `MirrorRelationPlan` leg fix | work-list; re-measured by lane `MRP-VERIFY` |
| MySQL server | **8.4.11**, answering on `127.0.0.1:3306` | `mysql -h 127.0.0.1 -u teleframe_track -p… -e "SELECT VERSION();"` |
| `pdo_mysql` loaded | yes | `php -r 'print_r(PDO::getAvailableDrivers());'` |
| scratch grants | `CREATE, DROP ON *.*` + `ALL ON teleframe_mysql_track.*` | `sudo mysql -e "SHOW GRANTS FOR 'teleframe_track'@'127.0.0.1';"` |
| `mysql` in CI | **24 lines** (the Phase 1.3 job landed) | `grep -c mysql .gitlab-ci.yml` |
| `tests/MySql/` suite | 5 files | `ls -1 tests/MySql/` |
| uncommitted residue | 12 paths, all `php -l` clean | `git status --short` + `php -l` |

### What v1 got done

| phase | tasks | state | evidence |
|---|---|---|---|
| **Phase 0** | 0.1 measure · 0.2 land tenant FKs · 0.3 repair fixtures | ✅ **DONE** | `7dd07b4a` (265 tenant FKs), `1ef3e254` (graph regen), pins at 42 |
| **Phase 1** | 1.1 `RunsMysqlMigrations` · 1.2 `MySqlTestCase` · 1.3 CI `mysql-tests` job | ✅ **DONE** | `d1b6a674`; `tests/MySql/MysqlTrackIsReachableTest.php` → `OK (1 test, 3 assertions)`; `.gitlab-ci.yml` has `mysql-tests` |
| **Phase 2** | 2.1 `EndpointCoverage` + generator + 2 gates | ✅ **DONE** | `EndpointCoverage`, `bin/generate-endpoint-coverage.php`, `docs/schema/endpoint-coverage.md`, `EveryUpdateEndpointIsClassifiedTest`, `EndpointCoverageDocIsCurrentTest` |
| **Phase 3** | 3.1 SQLite lane | 🟡 **PARTIAL** | `2a9792e8` landed the worked example + provider over 175. **Backlog: 0 of 9 fixture group files exist; 171 endpoints lack a fixture.** |
| **Phase 3** | 3.2 MySQL insertability lane | 🔴 **NOT STARTED** | `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` does not exist |
| **Phase 4** | 4.1 `MirrorRelationPlan` + anti-rot gate | ✅ **DONE** (gate red on purpose) | `6ce4c95f` |
| **Phase 4** | 4.2 single-parent constraints, 10 families | 🟡 **1 landed, 7 in flight, 3 unassigned** | `9d67f8ba` (tf_messages: 38 discovered, 1 refused, 37 constrained); graph `1ef3e254` moved constraints 313 → 349 |
| **Phase 4** | 4.3 `tf_peers` polymorphic registry | 🔴 **NOT STARTED** | no `2026_10_04_001000_*` on disk |
| **Phase 5** | 5.1 convergence · 5.2 crawl to id 1 · 5.3 multi-endpoint landing | ✅ **DONE** | `41819231` (MySQL case un-skipped), `93b3e062`, `f08151bf` |

### The two defects that blocked every MySQL lane

Both were measured, not guessed. **Defect B is already repaired; defect A is in flight.**

**(A) `UpdateIngestor::migrationPaths()` applies two migrations twice — OPEN.**
```php
// src/Teleframe/Ingest/UpdateIngestor.php:227
return array_merge(
    [dirname(__DIR__, 2).'/Laravel/Migrations'],   // the DIRECTORY (42 files)
    self::entityMigrationPaths(),                 // TWO FILES INSIDE THAT DIRECTORY
);
```
`entityMigrationPaths()` (line 213) returns `2026_09_14_200030_create_tf_updates_tables.php` and `2026_09_14_200031_create_tf_channel_participants_tables.php`, and **both already live inside the directory the first element names** (verified with `ls`). A consumer that iterates the returned list and globs each entry therefore applies those two **twice** → MySQL `1050 Table already exists`. SQLite absorbs the duplicate silently, which is why it went unnoticed.
**Fix location:** `migrationPaths()` must de-duplicate and sort by filename. It must NOT change *which* migrations run — the Postgres track consumes the same method.

**(B) Scratch grant scoped to one database — REPAIRED, keep it that way.**
The earlier `1142 ALTER command denied` came from a grant scoped to `teleframe_mysql_track` only, while `dropAndCreateMysqlDatabase()` needs `CREATE`/`DROP` on the named database. `GRANT CREATE, DROP ON *.*` is now present, so a per-lane `TELEFRAME_MYSQL_DATABASE` works. **Do not narrow this grant** — every per-lane MySQL test depends on it.

### Dispatch reliability — a measured, repeated finding

This is the one thing v1 did not account for, and it changes how the remaining work must be run.

| wave | lanes dispatched | lanes that produced a file on disk | note |
|---|---:|---:|---|
| 2026-10-05 (previous session) | 10 FK-family + 9 fixture + 1 harness | **0** | all died at *first response*: 0 messages, no registry row |
| 2026-10-05 (this session) | 9 | in flight | 8 of 9 wrote their registry row; **1 (`FK-F8`, session 79) had 0 messages and no registry row** |

The failure signature is consistent and narrow: **a lane that produces no registry row and no messages never starts work.** `get_delegation_status` still reports `status: running` for those — that field is **not** evidence of life. `get_session_info(...)->Messages` **is**.

**Consequence for the remaining work — this is a change of method, not a restriction:**
1. Every lane's **first action** is its registry row. Check it within one minute of dispatch.
2. A lane with **no registry row** is dead-silent — re-dispatch that one slice only.
3. A lane **with** a registry row is alive and must be **collected, never cancelled**, however long it is quiet.
4. A lane counts as done only when a **file exists on disk**. A completion report without one is not evidence.
5. An external error (429, dropped stream, timeout) is **never** a stop condition — retry the same call about every 10 seconds.

---

## Global Constraints

These bind every task. They are carried forward from v1 unchanged.

- **Never hand-write a table shape, a join column list, or a constructor list into a test or a gate.** Every shape comes from executing the shipped migration (`MySqlTestCase::migratedConnection()`, `ShippedStoreSchema::capsuleFor()`), from `MirrorCatalog` loaded against the committed TL, or from `TlParser::parseFile()`. A second copy of the DDL drifts.
- **A gate must prove it can fail.** Every negative assertion ships with a control half — the same operation run through a path where the constraint is absent, required to behave differently. `RelationConstraintsAreEnforcedTest` models this.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **TDD, and the RED step is not optional.** Confirm the test fails for the RIGHT reason before implementing. A test that was supposed to be red and came back green guards nothing — find out why.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock (D-013).
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. `tests/` may use regex.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags. **Exit 124 is a named failure you report**, never a silent retry.
- **Long runs belong in GitLab CI** via `glab` (host `gitlab.pubg-sell.ir`), not a blocking terminal. Report `CI running (run N) — watcher pending`; never claim a pipeline is green without having observed it. `tests/Ingest` alone exceeded a 1500s bound.
- **Dial pins move together.** `CURATED_DIAL_COUNT` (`tests/Schema/MySqlDialPortabilityTest.php:297`) and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php:280`. Both are **42**. Adding or removing a migration moves BOTH, with the reason in EACH test's own comment. Never delete a pin.
- **A new `tests/` directory MUST be registered in `phpunit.xml.dist`** or `tests/Concerns/TestSuiteRegistrationTest.php` fails. (`tests/MySql` is registered.)
- **A fix to an already-shipped migration lands in a NEW file.** Check `git cat-file -e <tag>:<path>` first.
- **Never regenerate a generated file from a dirty tree** (D-012). `docs/schema/mirror-relation-graph.md` is generated by `php bin/generate-relation-graph.php` and gated by `tests/Schema/RelationGraphIsCurrentTest.php`. Migration committed FIRST, then regenerate, then commit the graph.
- **Stage explicit paths. NEVER `git add -A`.** One mistake already swept a live lane's in-flight work into another's commit on this branch.
- **A hand-fixed instance proves the sweep was INCOMPLETE** (D-010), never that it was thorough.
- **Never print a session value, an `access_hash` VALUE, an API hash, or a real DB password.** The MySQL scratch password is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php` (`TrackLocal!2026`) and `.brain/decisions/D-014-mysql-track-scratch-password.md`; never replace it with a real credential, and never read `.env`.
- **Operator-only, never from an automated agent:** contacting Telegram, reading `.env`, and `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Live evidence comes from `/tmp/nf5-discover.log`.
- **Never `commit -a`, never force-push, never rebase a shared branch.** Lanes share the worktree.

### Parallelism map — who owns which file

This is the collision analysis, and it must be done **before** dispatch.

| lane | owns (exclusive) | depends on |
|---|---|---|
| `MYSQL-HARNESS` | `src/Teleframe/Ingest/UpdateIngestor.php`, `tests/Concerns/RunsMysqlMigrations.php` | — (blocks every MySQL half) |
| `MRP-VERIFY` | `src/Schema/Mirror/MirrorRelationPlan.php`, `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` | — (families 6/10 depend on its result) |
| `FK-F1` … `FK-F9` | one migration stem each + `tests/Schema/Mirror/Tf*Family*Test.php` + `tests/MySql/Tf*Family*Test.php` | `MYSQL-HARNESS` for the MySQL half only |
| `RESIDUE-RECONCILE` | `src/Schema/Mirror/{MirrorFactWriter,MirrorTableResolver}.php`, `tests/Backfill/**`, `tests/Schema/Mirror/{FabricatedMediaKeyTest,RejectedRowCostsOneRowTest}.php`, `tests/MySql/Backfill*.php` | — |
| `TF-PEERS` | `2026_10_04_001000_*`, `tests/Schema/Mirror/Polymorphic*.php`, `tests/MySql/Polymorphic*.php` | — |
| `FIXTURE-<letter>` | `tests/Ingest/Concerns/EndpointFixtures/Group*.php` — **one file per lane** | `Loader.php` (landed) |
| **the integrator** | `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `docs/schema/mirror-relation-graph.md`, every `git commit` | all migration lanes committed |

**HELD BY THE INTEGRATOR — no lane may touch these:** both dial pins, and the generated relation graph. Lanes produce migrations and tests; the integrator moves the pins, commits, and regenerates the graph from the clean tree.

---

# Remaining work

Ordered by dependency, then by blast radius × likelihood × cheapness.

## Task 0.1 — Re-measure, because the tree moved

**Files:** none. **Produces:** the numbers every task below is sized against.

- [ ] **Step 1:** `git status --short && git log --oneline -3`
- [ ] **Step 2:** Confirm the pins still agree with the dial:
```bash
ls -1 src/Laravel/Migrations/*.php | wc -l
grep -n "CURATED_DIAL_COUNT = " tests/Schema/MySqlDialPortabilityTest.php
grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php
```
All three must agree. If they do not, a migration landed without its pin — **fix the pin before anything else.**
- [ ] **Step 3:** Re-derive the FK-able relation set and record it:
```bash
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u > /tmp/relations-now.txt
wc -l /tmp/relations-now.txt
```
Background it if it exceeds 120s. **The expected figure is 128** — 129 minus the `tf_messages_reply_markup_rows_buttons` false positive the leg fix removes. If it is not 128, the leg fix is wrong; report it, do not adjust the expectation.
- [ ] **Step 4:** Record all three numbers in `docs/agent-registry.md`.

## Task 0.2 — Close the MySQL harness (defect A)

**Files:** Modify `src/Teleframe/Ingest/UpdateIngestor.php` · `tests/Concerns/RunsMysqlMigrations.php` · Test `tests/MySql/CuratedDialMigratesOnMysqlTest.php`
**In flight as:** lane `MYSQL-HARNESS`. **Interfaces:** produces a `migrationPaths()` that returns each migration file exactly once, sorted.

- [ ] **Step 1:** Reproduce and capture the exact error:
```bash
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php 2>&1 | tail -40
```
Background it (`nohup … > /tmp/mysqlharness.log 2>&1 &`) if it exceeds 120s. Expect `1050 Table already exists`.
- [ ] **Step 2:** De-duplicate in `migrationPaths()` — same set, stable order, each file once. Keep `entityMigrationPaths()` (other callers use it).
- [ ] **Step 3:** Assert the set is unchanged: all **42** files still present.
- [ ] **Step 4:** **PROVE IT BITES** — re-introduce the duplication, confirm the dial test goes red with `1050`, restore, confirm green. Report both.
- [ ] **Step 5:** Whole track green: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -40`
- [ ] **Step 6:** Postgres lane unaffected (same method): `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20` — report ran-vs-skipped honestly.
- [ ] **Step 7:** Per-lane database still works (proves the grant stays wide):
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe \
  timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php 2>&1 | tail -20
```

**Exit criterion:** the whole `tests/MySql` suite is green on real 8.4.11, and it provably fails when the defect is reintroduced.

## Task 0.3 — Land the leg-derivation fix

**Files:** `src/Schema/Mirror/MirrorRelationPlan.php` (modified, uncommitted) · `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` (new, untracked) · `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` (read only — do NOT edit its expectations)
**In flight as:** lane `MRP-VERIFY`. Both files pass `php -l`; the code is syntax-valid but **unverified**.

**The defect:** `tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows` is refused *deliberately* by `2026_10_04_000800`, and correctly — `2026_09_14_299999` already ships `tf_reply_markup_buttons_row_fk`, whose own comment says the button's `position` "must never be joined here". `MirrorRelationPlan` picks the button's index *within* the row instead of the row it hangs under, so the anti-rot gate reports a relation as missing that is already correctly constrained. **A false positive is worse than silence, because it teaches you to ignore the gate.**

- [ ] **Step 1:** Read the diff: `git diff src/Schema/Mirror/MirrorRelationPlan.php`
- [ ] **Step 2:** `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php 2>&1 | tail -20` — confirm the count yourself; do not report the registry's "4 tests / 151 assertions".
- [ ] **Step 3:** Re-prove the control: back the file up, revert to HEAD, confirm the test goes red naming `tf_messages_reply_markup_rows_buttons`, restore, confirm green.
- [ ] **Step 4:** **The before/after relation diff** — the step the dead lane never finished. Produce `/tmp/relations-before.txt` and `/tmp/relations-after.txt` and report:
  - the relations that **disappeared** (must be exactly the false positive), and
  - **any relation that APPEARED** — that is a REGRESSION. The fix must not invent obligations. If one appeared, the fix is wrong; report it rather than shipping it.
- [ ] **Step 5:** Wider check: `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema 2>&1 | tail -25`. Baseline was 353 tests / 1 failure (the deliberately-red gate).

## Task 1 — Phase 4.2: the 9 remaining FK families

**Files:** one migration per family under `src/Laravel/Migrations/2026_10_04_0008{10..90}_*.php` · one SQLite gate + one MySQL gate per family
**Template (read first):** `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` and `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php`.
**Full dispatch detail:** `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

The families and their migration stems:

| # | parent | relations | stem | state |
|---|---|---:|---|---|
| 1 | `tf_stars_transactions` | 21 | `000810` | in flight |
| 2 | `tf_users` | 19 | `000820` | in flight |
| 3 | `tf_channels` | 18 | `000830` | in flight |
| 4 | `tf_saved_star_gifts` + `_gift` | 16 | `000840` | in flight |
| 5 | `tf_bot_*` (5 parents) | 19 | `000850` | in flight |
| 6 | `tf_channel_participants` + `_updates` | 9 | `000860` | **not dispatched** |
| 7 | `tf_dialog_filters` + `_title` | 7 | `000870` | **not dispatched** |
| 8 | `tf_chats` | 5 | `000880` | in flight |
| 9 | `tf_stars_subscriptions` | 5 | `000890` | in flight |
| 10 | `tf_update_differences` + `tf_updates_pts` + misc | 9 | `000900` | **not dispatched** |

**The four rules that decide whether a family can land:**

1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so the join columns and the on-delete rule stay derived from one place. **Verify the helper list by reading the migrations that call it — not by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, leave it out, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half.** `TfMessagesFamilyForeignKeyTest` is the template.
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

**Per family:**

- [ ] **Step 1:** Derive your own relation list from the gate (do not copy the count above — the leg fix moves it):
```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ <parent>"
```
If it differs from the table, **use yours and say so** (D-010).
- [ ] **Step 2:** Write the SQLite gate. RED first.
- [ ] **Step 3:** Write the migration through the family's helper.
- [ ] **Step 4:** SQLite gate green.
- [ ] **Step 5:** **PROVE IT BITES** — move the migration out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green.
- [ ] **Step 6:** **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY).
```bash
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/<Family>FkOnMysqlTest.php 2>&1 | tail -30
```
It must show a valid child row **lands**, an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE), and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. A family whose MySQL half is missing is NOT done.
- [ ] **Step 7:** Report the anti-rot-gate delta.

**Family-specific hazards:**
- **Family 4** — verify the `tf_saved_star_gifts_message` and `…_from_id` legs resolve to the gift's **own** primary key from the executed schema, not merely a column of the same name. A same-named column is not the same thing.
- **Family 5** — two join shapes: `(account_id, id)` for the `tf_bot_*` parents, `(account_id, bot_id)` for the two `tf_attach_menu_bots_*`. Route each through the helper that matches it; if none covers `bot_id`, leave those two out with a reason.
- **Families 6 and 10** — **dispatch only after Task 0.3 lands.** Both key on `position`, which is exactly where the leg derivation is most likely to be wrong, and family 10 is the most heterogeneous (five different join shapes: `(account_id, position)`, `(account_id, seq, position)`, `(account_id, link)`, `(account_id, saved_reaction_tag_id)`, `(account_id, id)`). Split it further if the helpers do not unify.
- **Family 7** — a **two-level chain**: `tf_dialog_filters_title_entities` is a grandchild, so the parent's constraint must exist first or the leg set is ambiguous.

## Task 2 — Integrator: pins, commits, graph

**Files:** `tests/Schema/MySqlDialPortabilityTest.php` · `tests/Schema/ShipDialGoldenTest.php` · `docs/schema/mirror-relation-graph.md` · every migration commit
**This is the only task that commits.**

- [ ] **Step 1:** Confirm every migration lane has finished and its files exist **on disk**. A completion report without a file is not evidence.
- [ ] **Step 2:** `php -l` every new migration.
- [ ] **Step 3:** Stage **explicit paths** for each landed family — migration + SQLite gate + MySQL gate. Never `git add -A`.
- [ ] **Step 4:** Commit per family, with the reason for the pin move in the **message** (the pins are moved in Task 2 Step 5; note the target figure).
- [ ] **Step 5:** Move **both** pins to the measured count, with the reason written into **each** test's own comment:
```bash
ls -1 src/Laravel/Migrations/*.php | wc -l    # the true figure; 42 + families landed
```
Expected **51** if all 9 remaining families land (42 + 9). **Never delete a pin.**
- [ ] **Step 6:** **Regenerate the graph from a CLEAN tree** (D-012) — this is why the migrations were committed first:
```bash
git status --short          # must show NO dirty migration
timeout -k 5 300 php bin/generate-relation-graph.php
git diff --stat -- docs/schema/mirror-relation-graph.md
```
- [ ] **Step 7:** **Reconcile the numbers.** The FK-bearing table count must rise by roughly the number of tables constrained, and the "soft link" count must fall by the same. `9d67f8ba` moved constraints 313 → 349 for the `tf_messages` family. If the regenerated numbers do not move that way, a constraint did not apply — **find out why before committing a graph that contradicts the schema.**
- [ ] **Step 8:** Commit the graph, then the pins.
- [ ] **Step 9:** Confirm the anti-rot gate went green:
```bash
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -25
```
It goes green when the last family lands. **Any relation still listed must be one with a recorded mechanical reason**, not one nobody looked at.
- [ ] **Step 10:** `git status --short` must be clean of migrations before the next graph regeneration.

## Task 3 — Phase 3.1: the endpoint fixture backlog

**Files:** `tests/Ingest/Concerns/EndpointFixtures/Group*.php` — **one file per lane** · aggregator `tests/Ingest/Concerns/HasEndpointFixtures.php` + `tests/Ingest/Concerns/EndpointFixtures/Loader.php` (landed) · gate `tests/Ingest/EveryEndpointHasAFixtureTest.php` (**not yet written**)

**Measured backlog: 0 of 9 group files exist; 171 of 175 endpoints have no fixture.** This is the project's real state made countable — the backlog is the deliverable, not a failure.

**The contract is already published** in `tests/Ingest/Concerns/EndpointFixtures/Loader.php`. **Read it in full before writing.** It specifies: one `final class Group*.php` per file, class name = file basename, namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`, exposing exactly:

```php
public static function letters(): array;   // list<string>, UPPERCASE, non-empty
public static function payloads(): array;  // ctor => decoded payload, shaped as the wire decodes it
```

**Ownership is derived by a LETTER RULE, never a transcribed list.** The letter is **the character at index 6** (the first after `update`), uppercased. It is total over the universe — `updates.state` and `updates.difference*` both yield `S`. A first-letter rule does NOT work: all 175 constructors begin with `update`.

**The measured letter table (sums to 175) — divide these between lanes:**

| letter | ctors | letter | ctors | letter | ctors |
|---|---:|---|---:|---|---:|
| A | 3 | L | 3 | R | 15 |
| B | 21 | M | 8 | S | 33 |
| C | 21 | N | 10 | T | 2 |
| D | 13 | P | 17 | U | 6 |
| E | 6 | Q | 2 | W | 4 |
| F | 2 | G | 7 | I | 1 |
| J | 1 | | | | |

**⚠ Re-derive every count; never trust this table.** A previous dispatch produced counts that did not reconcile (`updateJumpToDate`/`updateLoginToken` do not exist in v227; `updateGroupCall*` is 7 not 6). `S` at 33 is large enough to split across two lanes by index parity — both declare `S`, but their payload sets must be **disjoint** (the loader treats a duplicate ctor from two groups as a hard failure).

Payload shape convention: `_` set on **every** constructor node, vectors as lists, peers as objects (`peerChannel#channel_id`), set-flag booleans as **explicit** keys. A fixture built from a convenient shape proves nothing about the shape that arrives.

- [ ] **Step 1:** Write your `Group*.php` with `letters()` and `payloads()`.
- [ ] **Step 2:** `php -l` it.
- [ ] **Step 3:** Confirm every ctor you provide has its index-6 letter in your own `letters()` — **provided-but-not-owned is a hard failure**.
- [ ] **Step 4:** No credentials: synthetic values only.
- [ ] **Step 5:** Report which letters and how many ctors you provided, and which of your owned ctors you did **not** — that gap is the remaining backlog, named.

## Task 4 — Phase 3.2: the MySQL insertability lane

**Files:** Create `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` (does not exist yet)
**Consumes:** `MySqlTestCase::migratedMysqlConnection()` · `HasEndpointFixtures`

A SQLite insert proves the row satisfies a schema whose foreign keys are enforced by a pragma. It does **not** prove MySQL accepts it. **A green SQLite lane with a red lane here is the most informative signal this project can produce**, because it localises the fault to the engine rather than to the mirror.

- [ ] **Step 1:** Write the RED test. Same fixtures as the SQLite lane, run on real 8.4.
- [ ] **Step 2:** Read the message text **back** after insert, do not trust the insert — a non-strict mode would silently shorten it, and SQLite cannot express that failure:
```php
$text = $db->table('tf_messages')
    ->where('account_id', $accountId)
    ->where('id', self::ENDPOINT_MESSAGE_ID)
    ->value('message');
self::assertSame(self::ENDPOINT_MESSAGE_TEXT, $text, 'the text did not survive the round-trip');
```
- [ ] **Step 3:** A fabricated tenant must raise **1452** — the operator's "if a foreign key fails it hits things all" requirement, made executable per endpoint. If it lands, the tenant FK does not exist on the target engine.
- [ ] **Step 4:** Prove the refusal half is not vacuous — the same orphan with `SET SESSION foreign_key_checks = 0` **must land**.

## Task 5 — Reconcile the uncommitted residue

**Files:** `src/Schema/Mirror/MirrorFactWriter.php` · `src/Schema/Mirror/MirrorTableResolver.php` · `tests/Backfill/**` (incl. `CrawlToMessageIdOneCases.php`, `MultiEndpointHistoryLandsCases.php`) · `tests/Schema/Mirror/FabricatedMediaKeyTest.php` · `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` · `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php`

12 paths, all `php -l` clean, inherited from a lane that died mid-audit. **UNVERIFIED — do not trust, do not commit as-is.**

- [ ] **Step 1:** `git diff` each path and understand it.
- [ ] **Step 2:** Run the covering suites: `tests/Backfill`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php`.
- [ ] **Step 3:** Run the MySQL half: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php`
- [ ] **Step 4:** **Hand-check the safety-critical property BY HAND.** A dead lane wrote no tests, so nothing has proven it. These paths touch the ingest write path and rejected-row accounting.
- [ ] **Step 5:** Decide keep-or-revert per path, with the evidence for the decision.

## Task 6 — Phase 4.3: `tf_peers`, the polymorphic registry

**Files:** Create `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php` · `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php` · `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php`

The work-list measured **71 tables** carrying a `{base}_type` + `{base}_id` pair. One FK cannot branch on a type int, so a registry both arms point at is the structural fix.

**This is the task most likely to be wrong if attempted as one pass.** 71 tables need BOTH a registry row written by the ingest path AND the FK. **A registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data**, the opposite of "insert without error".

- [ ] **Step 1:** **Prove the registry is populated BEFORE constraining anything against it.** Ingest a fixture carrying several peer shapes, read the registry back, expect one row per distinct `(peer_type, peer_id)`. **If the count is zero, stop** — the registry is empty and an FK against it would reject every real insert.
- [ ] **Step 2:** Add the FKs one family at a time, each with a green ingest test first.
- [ ] **Step 3:** Keep every still-unrouted relation's excuse current in `MirrorRelationPlan`. The anti-rot gate asserts the excuse **exists**; it does not assert it is still **true** — so re-run the population count each time.

## Task 7 — CI: prove the whole thing on both engines

- [ ] **Step 1:** Run the full local suite bounded: `timeout -k 10 1200 vendor/bin/phpunit --no-coverage 2>&1 | tail -40` (background it — `tests/Ingest` exceeded 1500s standalone).
- [ ] **Step 2:** The Postgres track: `TELEFRAME_PG=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20`
- [ ] **Step 3:** The MySQL track: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -20`
- [ ] **Step 4:** The credential guard: `timeout -k 5 120 php bin/scan-credentials.php` — exit 0 required.
- [ ] **Step 5:** **Push and report `CI running (run N) — watcher pending`. Do not wait on it and do not report it green.** The named owner of a red `mysql-tests` is the self-healing CI agent; the named owner of a red card is the human, in `agent:review`.

---

## Completion criteria for v2

The plan is done when **all** of these hold, each with the command that proves it:

1. `ls -1 src/Laravel/Migrations/*.php | wc -l` agrees with **both** dial pins.
2. `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` is **green** — every FK-able relation carries a real constraint, and every remaining exception names a mechanical reason.
3. `docs/schema/mirror-relation-graph.md` is regenerated from a **clean** tree and its FK-bearing count rose by the number of tables constrained.
4. `TELEFRAME_MYSQL=1 … tests/MySql` is green on real 8.4.11, **refuses to skip when forced**, reads back its own enforcement state, and every FK family has its MySQL half with the **1452 + control-half** pair.
5. Every one of the 178 `update*` constructors has a kind; every `unmodelled` one names the missing artifact in checkable terms.
6. Every classified endpoint either has a fixture that lands, or is named in the backlog — never silently absent.
7. The full suite is green on **SQLite, MySQL and Postgres**, and CI is running behind the push.

---

## What this plan deliberately does NOT do

- **It does not invent fixtures for the 171 endpoints that lack one** to make a suite green. That backlog is the project's real state; the gate makes it countable. Manufacturing payloads would produce a green suite describing a mirror nobody built.
- **It does not widen a primary key to fit a constraint.** That produces children resolving to no parent — a new inconsistency. Each such case is its own task with its own RED.
- **It does not promote `log-only` or `unmodelled` to `root-fact`** to improve the counts. The counts are the deliverable.
- **It does not re-do the two `tf_message_actions` defects** Cycle 45 listed as the next goal — both are already fixed (`9f23260b`, and the peer-scoped PK at `2026_09_29_000100:210`).
- **It does not narrow the MySQL scratch grant** back to a single database, and it does not put a real credential anywhere.
- **It does not contact Telegram, read `.env`, or run the operator-only commands.**

---

## Self-review

**1. Spec coverage.** Every operator obligation maps to landed or remaining work: endpoints **listed** (Phase 2 ✅), updates **insertable** (Phase 3 — SQLite ✅, MySQL = Task 4), tests **related so a shape can be derived** (✅ — both lanes are driven from `EndpointCoverage::classify()`, never a transcribed list), DB **fully FK-integrated** (Phase 4 — 1 of 10 families landed, Task 1), FK failure proven on **MySQL** (Phase 1 ✅ + per-family Task 1 Step 6).

**2. Placeholder scan.** No TBD, no "add appropriate error handling", no "similar to Task N". Every remaining task carries the exact command and the exact rule. The one thing left deliberately incomplete is the **171-endpoint fixture backlog**, and it says so three times rather than being papered over.

**3. Type consistency.** `EndpointCoverage::classify()` is the single factory returning the object; `endpoints()` and `counts()` are instance methods on it — every call site unwraps with `->endpoints()`. `RunsMysqlMigrations` supplies `mysqlConnectionConfig()`, `mysqlLifecyclePdo()`, `mysqlTrackEnabled()`, `dropAndCreateMysqlDatabase()`; `MySqlTestCase` supplies `migratedMysqlConnection()`. `HasEndpointFixtures` supplies `endpointFixtures()`, `classifiedEndpoints()`, `insertableEndpoints()`, `endpointFixtureAccount()`, `ENDPOINT_MESSAGE_ID`, `ENDPOINT_MESSAGE_TEXT`. `MirrorRelationPlan::fromConnection()` supplies `singleParent()`, `polymorphic()`, `unconstrained()`, `counts()`. `Loader` requires exactly `letters()` and `payloads()`. No consumer names a method its producer does not define.

**4. Numbers.** Every figure carries its command: 178 (grep on the TL), 175 (`EndpointCoverage::classify()`), 42 (migration count + both pins), 8.4.11 (`SELECT VERSION()`), 129 → 128 (work-list, then re-measured), 171 (the provider run), 313 → 349 (`9d67f8ba`'s graph regen).

**5. The one thing this revision got wrong on the first pass.** v1's baseline table reported `tests/Ingest` as "293 tests, 2 errors, 11 failures" — arithmetic, not measurement, and it marked the figure as such. It also carried a stale 129 single-parent count into Phase 4 sizing. Both are corrected here: the relation count is re-derived in Task 0.1 Step 3 against the **128** the leg fix produces, and every per-family count is re-derived per lane rather than trusted from a table.