# Foreign-Key Structure Continuation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Land the tenant foreign keys on all 265 `tf_*` tables, then the 119 single-parent constraints, then the gate that stops a new child table being added soft — and record what remains unenforceable.

**Architecture:** The `tf_*` mirror is 266 tables in three populations. 42–45 are roots (correct without a constraint). The tenant FK work now gives every `account_id`-bearing table a real CASCADE constraint to `telegram_accounts(user_id)`. That leaves the intra-mirror relations: 119 with one concrete parent (a real FK works today) and 52 polymorphic (one FK cannot branch on a type int). This plan finishes the 119, adds a gate so the gap cannot reopen, and gives the 52 a single `tf_peers` registry to point at.

**Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL 8.4/InnoDB (prod), SQLite (tests), Doctrine DBAL via the Laravel Schema Builder.

**Spec:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` — the argument, the measured classification, the tenant-identity blocker.
**Decision record:** `docs/decisions.md` — D-001…D-013. **D-005** is the tenant-FK design; D-007/D-009 the column contract; D-010, D-011, D-012, D-013 the process findings. Read D-005 and D-010 before Task 1.

**This plan supersedes Tasks 3–5 of the spec.** Where the two disagree, this plan wins — it is written against measured reality the spec did not have.

---

## Global Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. `src/Laravel/Migrations/**` is allow-listed but prefer `str_contains`.
- **TDD, and the RED step is not optional.** Run the failing test and confirm it fails for the RIGHT reason before implementing.
- **Never hand-write a join column list into a migration.** Every constraint goes through the family's existing shared Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so join columns and the on-delete rule stay derived from one place.
- **Never add a FOREIGN KEY without a test that fails when the constraint is removed.** A constraint nobody tests is decoration. Prove the bite.
- **Never widen or narrow a primary key to make a constraint fit.** If the parent key does not uniquely identify the parent, that is a keying bug and belongs in its own task. STOP and report it.
- **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Any test depending on enforcement MUST use `RelationConstraintTestCase::enforcingConnection()`, which turns the pragma on and asserts it took effect.
- **Never weaken an assertion.** Correct the FIXTURE and keep or raise assertion strength. Never `markTestSkipped` to get green. Never delete a test to pass.
- **A comment carrying a wrong number is a defect.** Every number must be measured in the task that publishes it, with the command that produced it.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.** `MirrorFactWriter.php`, `MirrorTableResolver.php` and `MirrorCatalog.php` have all drifted repeatedly; each drift was caught by hand and cost a lane.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags.
- **Dial ratchet:** both pins guard the curated-migration count. They are currently **41** with **41 files** on disk. Every new migration moves BOTH together, with the reason in EACH test's own comment. Never delete a pin.
- **Never touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. Measure from the generated graph and sqlite fixtures; use a **scratch MySQL database you create and drop** when the target engine's behaviour matters.
- **Regenerate a generated file from a CLEAN tree, never a dirty one** (D-012). A graph generated while uncommitted migrations sit on disk encodes work that is not in history.
- **Stage explicit paths. NEVER `git add -A`.** An earlier orchestrator mistake swept unrelated files into a commit and a lane had to salvage it.
- **A hand-fixed instance is evidence the sweep was INCOMPLETE, never that it was thorough** (D-010). When you fix one item by hand, the remaining items are still unmeasured — measure them.

---

## Where the work actually stands

Measured, not assumed. Read this before Task 1.

| piece | state | evidence |
|---|---|---|
| mirror-writer-integrity (the spec's BLOCKED-BY plan) | **done** | `35ed3d90`, `737d095d`, `7c8498c5` |
| FK enforcement harness | **done** | `11c3dc72`, `7a59376f` |
| tenant decision (D-005) | **done** | `00ada55` |
| `telegram_accounts.user_id` unsigned + `UNIQUE` | **done** | `33d16b65`, `30fe5671` |
| six wrong FKs retargeted `→ user_id` | **done** | `983e473b` |
| fixtures needing a parent row | **done** | `73e56eff` |
| D-006 `inserted` counts statements | **done** | `5c02b9e0` |
| D-007 column contract + all 50 divergences | **done, gate GREEN** | `41d2beca`, `0aeeafc6`, `df2333e9`, `e3b601ea` |
| **265 tenant FKs** | **WRITTEN, UNCOMMITTED, 18 fixtures red** | see Task 1 |
| 119 single-parent FKs | **not started** | Task 2 |
| anti-rot gate | **not started** | Task 3 |
| `tf_peers` registry (52 polymorphic) | **not started** | Task 4 |

### The uncommitted work you are inheriting

`git status` at the time of writing shows five dirty paths, all from one lane that was still running:

```
 M docs/agent-registry.md
 M tests/Schema/MySqlDialPortabilityTest.php
 M tests/Schema/ShipDialGoldenTest.php
?? src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
?? tests/Schema/Mirror/TenantAccountForeignKeyTest.php
```

The migration is **complete and MySQL-verified**: 265 constraints, 265 tables, all CASCADE, all `account_id → telegram_accounts.user_id`, zero strays; a valid row lands; a fabricated tenant is refused with `ERROR 1452` naming the constraint; `ON DELETE CASCADE` takes 1 row to 0; `down()` removes exactly its own 259 and leaves the six `…_tenant_fk` constraints from `…_000200` intact. Its 8 tests are green in isolation. **What is NOT done is the 18 fixture repairs**, so the full suite is red.

**Do not start Task 2 until Task 1 lands this.** A half-landed tenant FK makes every later measurement ambiguous.

---

## File Structure

| Path | Responsibility | Task |
|---|---|---|
| `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` | the 265 tenant FKs — **already written, uncommitted** | 1 |
| `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` | its 8 tests — **already written, uncommitted** | 1 |
| six test files with tenant-42 fixtures | **already written, uncommitted, not reviewed** | 1 |
| `src/Schema/Mirror/MirrorRelationPlan.php` | **create.** Derives the FK-able relation set from the executed DDL. Never a transcribed list. | 2 |
| `src/Laravel/Migrations/2026_10_04_0008{00..90}_*.php` | one migration per family group | 2 |
| `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` | **create.** The anti-rot gate. | 3 |
| `bin/generate-relation-graph.php` | emits the unconstrained set the gate reads | 3 |
| `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php` | the polymorphic registry | 4 |
| `docs/schema/mirror-relation-graph.md` | generated. Never hand-edited. | 1, 2, 3, 4 |

---

## Phase 0 — land what is already written

### Task 1: Commit the 265 tenant FKs and repair the 18 fixtures

**Files:**
- Add: `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` (already on disk)
- Add: `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` (already on disk)
- Add: the six fixture files listed in Step 3 (already on disk, uncommitted)
- Modify: `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` (pins, already at 41)
- Regenerate: `docs/schema/mirror-relation-graph.md`

**Interfaces:**
- Consumes: `RelationConstraintTestCase::enforcingConnection(string ...$migrations): \Illuminate\Database\Connection` (from `tests/Schema/Mirror/RelationConstraintTestCase.php`).
- Produces: `telegram_accounts.user_id` as the FK target for every `tf_*` table; Task 2's constraints sit on top of this and must not contradict it.

**The 18 failures are a FIXTURE gap, not a regression.** The prior lane proved this by construction: with its migration removed the same tests pass (`OK (3 tests, 17 assertions)`), and with it present they fail. The cause: those suites set `foreign_key_constraints => true` and `UpdateIngestor::migrationPaths()` (`src/Teleframe/Ingest/UpdateIngestor.php:227`) globs the whole migrations directory — so the new constraint applies, and their fixtures write `account_id => 42` with **no parent `telegram_accounts` row**. The constraint is correct. The fixture is wrong.

- [ ] **Step 1: Confirm the starting state — do not trust this document**

```bash
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest 2>&1 | grep -E "^[0-9]+\) |^Tests: " | head -25
```

Expected: **18 failures**, all `FOREIGN KEY constraint failed` on a `tf_*` insert, plus 0 errors. If you see a DIFFERENT number, stop and report it — the tree may have moved since this plan was written.

- [ ] **Step 2: Verify the migration is what it claims before you commit it**

```bash
timeout -k 5 30 grep -nE "const CONSTRAINT_SUFFIX|private function tenantTables" \
  src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/TenantAccountForeignKeyTest.php 2>&1 | tail -4
```

Expected: `private const CONSTRAINT_SUFFIX = '_acc_tenant_fk';`, a `tenantTables()` that **discovers at run time** (never a transcribed list), and `OK (8 tests, ...)`. The suffix matters: it is 14 chars, so the longest name is 63 — measured against MySQL's **64-character identifier limit** (`ERROR 1059` at 65), and deliberately distinct from `…_000200`'s `_tenant_fk` so `down()` cannot drop a constraint it does not own.

- [ ] **Step 3: Repair each fixture — create the parent row, do not weaken the constraint**

For each of the six failing files, the fix is the same shape and follows the precedent in `73e56eff`: the fixture must insert a `telegram_accounts` row **whose `user_id` equals the tenant key the fixture writes**, and the child's `account_id` must name that `user_id` — not the vault row `id`.

```php
// BEFORE — a tenant with no parent. The constraint refuses this, correctly.
DB::table('tf_updates')->insert([
    'account_id' => 42,
    'position'   => 0,
    'constructor' => 'updateNewMessage',
]);

// AFTER — the parent row exists, keyed on the TENANT id.
DB::table('telegram_accounts')->insert([
    'id'        => 1,
    'user_id'   => 42,          // the tenant key the child names
    'app_id'    => 1,
    'type'      => 'user',
    'label'     => 'fixture-tenant-42',
    'dc_id'     => 2,
    'created_at' => '2026-01-01 00:00:00',
]);
DB::table('tf_updates')->insert([
    'account_id' => 42,          // matches telegram_accounts.user_id
    'position'   => 0,
    'constructor' => 'updateNewMessage',
]);
```

Note the two ids are **deliberately different numbers** (`id = 1`, `user_id = 42`). Giving both the same number would satisfy either target and pin nothing — the fixture could not tell the retargeted constraint from the one it replaced. That discrimination is the point; `73e56eff` states it on the fixture it fixed.

Then re-run the failing file alone:

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorUpdateIngesterTest.php 2>&1 | tail -4
```

Expected: `OK`. Repeat for each of the six. **Fix the fixture, never the constraint** — and never `markTestSkipped`.

- [ ] **Step 4: Prove the fixture still bites**

A fixture that passes with or without the constraint guards nothing. Temporarily move the migration aside and confirm the repaired fixture still fails:

```bash
mv src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php /tmp/fk700.hold
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorUpdateIngesterTest.php 2>&1 | grep -E "^Tests: |^OK"
mv /tmp/fk700.hold src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
```

Expected with the migration absent: the row is **admitted** (`OK`) — that is the control proving the constraint was what refused it. Then restore and confirm green again.

- [ ] **Step 5: Confirm the pins and the count agree**

```bash
timeout -k 5 30 grep -n "CURATED_DIAL_COUNT = " tests/Schema/MySqlDialPortabilityTest.php
timeout -k 5 30 grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php | head -2
timeout -k 5 30 ls src/Laravel/Migrations/*.php | wc -l
```

Expected: **41**, **41**, **41**. The prior lane moved both from 40 to 41 with the reason in each test's own comment. If any disagrees, that is a finding — report it, do not make them agree by editing a number.

- [ ] **Step 6: Regenerate the relation graph from the CLEAN tree**

Commit first, then regenerate — D-012 exists because a graph generated in a dirty tree encodes uncommitted work.

```bash
git add src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php \
        tests/Schema/Mirror/TenantAccountForeignKeyTest.php \
        tests/Schema/MySqlDialPortabilityTest.php \
        tests/Schema/ShipDialGoldenTest.php \
        docs/agent-registry.md \
        <the six fixture files>
git status --short          # confirm ONLY these paths are staged
git commit -m "..."
```

Then, on the now-clean tree:

```bash
timeout -k 5 120 php bin/generate-relation-graph.php
timeout -k 5 120 php bin/generate-relation-graph.php --check
git diff docs/schema/mirror-relation-graph.md
```

Expected: `soft 171 → 0`, because every `account_id`-bearing table now has a real FK edge; `fk` rises by 265; and the remaining roots are **exactly the tables with no `account_id`**. If `soft` does not reach 0, the constraints are not being declared the way the graph reads them — find out why before committing.

Commit the regenerated graph separately, stating the before/after numbers you measured.

- [ ] **Step 7: Run the full gates — quote real summary lines**

```bash
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
timeout -k 5 120 php bin/standalone-smoke.php
timeout -k 5 180 php bin/scan-credentials.php
```

Expected: **0 failures, 0 errors** in both suites; phpstan `[OK] No errors`; smoke exit 0; credential guard `PASS`. Two skips are pre-existing opt-in live gates.

- [ ] **Step 8: Commit**

Two commits: the migration + tests + fixtures, then the regenerated graph. Each message states the measured defect and what would falsify the claim.

---

## Phase 1 — the 119 single-parent constraints

### Task 2: `MirrorRelationPlan` and one migration per family

**Files:**
- Create: `src/Schema/Mirror/MirrorRelationPlan.php`
- Create: `src/Laravel/Migrations/2026_10_04_0008{00..90}_*.php` — one per family group, not one giant migration, so an FK failure is attributable to a small set
- Modify: both dial pins
- Regenerate: `docs/schema/mirror-relation-graph.md`
- Test: a negative test per family extending `RelationConstraintTestCase`

**Interfaces:**
- Consumes: `MirrorRelationPlan::singleParentRelations(): array` — `['child' => ['table'=>string,'parent'=>string,'join'=>list<string>,'onDelete'=>string], …]`, derived from the executed DDL.
- Consumes: `RelationConstraintTestCase::enforcingConnection(string ...$migrations): \Illuminate\Database\Connection`
- Produces: `MirrorRelationPlan::singleParentRelationsWithoutConstraint(): array` — consumed by Task 3's gate.

- [ ] **Step 1: Write the failing test for the first family**

```php
public function test_a_users_child_rejects_an_orphan_row(): void
{
    $db = $this->enforcingConnection(
        __DIR__ . '/../../../src/Laravel/Migrations/2026_10_04_000800_add_user_family_constraints.php',
    );
    // A parent row MUST exist, or the tenant FK refuses the row first and the
    // test proves nothing about the parent link. Name the tenant the parent
    // row carries.
    $this->expectException(\Illuminate\Database\QueryException::class);
    $db->table('tf_users_bots')->insert([
        'account_id' => 1,
        'user_id'    => 4242,      // no tf_users row with this id
        'constructor' => 'botInfo',
    ]);
}
```

- [ ] **Step 2: Run it to confirm it FAILS**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror
```

Expected: FAIL — the orphan is accepted, because no constraint exists.

- [ ] **Step 3: Build `MirrorRelationPlan` by discovery, not transcription**

Read the generated graph's per-table rows (`## The full graph, one row per table`) and emit only rows where `link` is `soft`, the parent is a concrete `tf_*` table, and the polymorphic flag is `no`. Group by family. **Re-derive at run time from the graph** rather than embedding a literal list, and assert the returned count against the graph's own numbers.

**This is D-010 made mechanical.** A hand-fixed instance is evidence the sweep was incomplete; a transcribed list is the same defect wearing a different hat.

- [ ] **Step 4: Verify each parent's join columns are covered by a UNIQUE index — before writing any migration**

For every entry, check the parent declares a UNIQUE index matching the join columns **exactly**. The keys were widened earlier on this branch — `(account_id, id)` became `(account_id, peer_type, peer_id, id)` — and **that widening is what makes most of these constraints expressible at all**.

**If a parent's key does not uniquely identify it, STOP and report it.** That is a keying bug, and the rule is never widen a key to make a constraint fit.

- [ ] **Step 5: Emit one migration per family through the existing helper**

```php
Schema::table($child, function (Blueprint $table) use ($join, $parent) {
    $table->foreign($join)
        ->references($join)
        ->on($parent)
        ->cascadeOnDelete();
});
```

`$join` is read from `MirrorRelationPlan`, never typed by hand.

**On-delete must match the family.** The measured profile (D-004) is **53 CASCADE + 1 RESTRICT = 54** on `tf_*`. The single `SET NULL` is on `telegram_accounts(app_id) → telegram_apps` — an **app** table, not a mirror table. Do not treat it as a mirror precedent; the spec's "53 CASCADE + 1 RESTRICT + 1 SET NULL" sums to 55 and conflates two scopes.

**Insert order is already correct** — `MirrorFactWriter` orders parent-before-child, which was a prerequisite for FK and holds.

- [ ] **Step 6: Add one negative test per family, then prove one bites**

Each uses `enforcingConnection()`. Then, for at least one, drop the constraint and watch the test go red, then restore.

- [ ] **Step 7: Move BOTH pins by the number of migrations added**

Reason in EACH test's own comment. Verify `ls src/Laravel/Migrations/*.php | wc -l` matches.

- [ ] **Step 8: Run the gates, regenerate the graph, and commit**

```bash
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
timeout -k 5 120 php bin/standalone-smoke.php
timeout -k 5 120 php bin/generate-relation-graph.php --check
```

`fk` should rise toward 320 and `soft` should already be 0 from Task 1 — if `soft` is not 0, Task 1 did not land and this measurement is meaningless. Commit the regenerated graph.

**Operational note worth carrying into your justification:** adding FKs to a populated InnoDB table rebuilds it. On a `tf_messages` heading for 165M rows that is hours plus shadow-copy disk. The tables are nearly empty right now. Doing this before the full history fill is the cheapest window that will ever exist; afterwards it is an online-DDL problem.

---

## Phase 2 — the gate that stops it reopening

### Task 3: `EveryFkableRelationHasAConstraintTest`

**Files:**
- Create: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php`
- Modify: `bin/generate-relation-graph.php` (emit the unconstrained set)

**Interfaces:**
- Consumes: `MirrorRelationPlan::singleParentRelationsWithoutConstraint(): array` from Task 2.
- Produces: the gate that makes Task 2 permanent.

- [ ] **Step 1: Write the test**

```php
public function test_no_fkable_relation_is_left_unconstrained(): void
{
    $unconstrained = MirrorRelationPlan::singleParentRelationsWithoutConstraint();
    self::assertSame([], $unconstrained,
        "these relations have a single concrete parent and could carry a FOREIGN KEY, "
        ."but declare none:\n ".implode("\n ", $unconstrained)
        ."\n\nA soft link is joinable by convention only. Nothing stops an orphan landing.",
    );
}
```

- [ ] **Step 2: Run it — expecting it to FAIL is the point**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php
```

If it **PASSES**, Task 2 is genuinely complete. If it **FAILS**, the listed tables are the ones Task 2 missed — fix them, not the test.

- [ ] **Step 3: Prove the gate bites**

Add a throwaway child table with a single parent and no constraint to a scratch copy of a migration, run the gate, confirm it appears in the failure list, discard the scratch. **A gate never seen to fail is not known to work** — and a gate deleted to get green is worse than a red one.

- [ ] **Step 4: Regenerate the graph and commit**

```bash
timeout -k 5 120 php bin/generate-relation-graph.php
timeout -k 5 120 php bin/generate-relation-graph.php --check
```

Expected: `fk` holds near 320, `soft` stays 0. Commit the regenerated graph with the numbers you measured.

---

## Phase 3 — what a constraint cannot express

### Task 4: `tf_peers`, one registry for the 52 polymorphic links

**Files:**
- Create: `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php`
- Modify: `src/Schema/schema/mirror-catalog.json` (the `tf_peers` entry)
- Modify: `src/Schema/Mirror/MirrorFactWriter.php` (populate the registry when a peer is resolved)
- Modify: both dial pins
- Test: a registry test extending `RelationConstraintTestCase`

**Interfaces:**
- Consumes: Tasks 1–3.
- Produces: `tf_peers(account_id, peer_type, peer_id)` with that triple as its primary key.

- [ ] **Step 1: Write the failing test**

```php
public function test_a_polymorphic_child_rejects_a_peer_that_was_never_resolved(): void
{
    $db = $this->enforcingConnection(
        __DIR__ . '/../../../src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php',
    );
    // tf_messages_fwd_from carries a peer_type/peer_id pair. The pair alone
    // names no single parent table, so it cannot carry a direct foreign key.
    // It CAN carry one to the registry.
    $this->expectException(\Illuminate\Database\QueryException::class);
    $db->table('tf_messages_fwd_from')->insert([
        'account_id' => 1,
        'peer_type'  => 2,
        'peer_id'    => 900,
        'id'         => 5,
        'from_id'    => 7,
        'from_name'  => 'x',
    ]);
}
```

- [ ] **Step 2: Run it to confirm it FAILS**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror
```

- [ ] **Step 3: Create the registry and wire it**

`tf_peers(account_id, peer_type, peer_id)` with that triple as PK, plus `foreign('account_id') → telegram_accounts(user_id)` — which now exists from Task 1.

Populate it in `MirrorFactWriter` whenever a peer is resolved. **This is a byproduct of work the mirror already does**, not a new subsystem: `tf_dialogs` already stores the resolved `peer_type`/`peer_id` per dialog. Then add the 52 child constraints to the registry, discovered through `MirrorRelationPlan` exactly as Task 2 discovered the 119.

- [ ] **Step 4: State the limit honestly, in the graph and in the catalog**

A registry constraint proves the **peer was resolved**. It does **not** prove the peer exists in `tf_users` rather than `tf_channels`. Say so, in those words, in both places. **An FK that looks stronger than it is the defect class this whole plan exists to remove.**

- [ ] **Step 5: Move both pins, run the gates, regenerate, commit**

---

## Self-Review

**1. Spec coverage.** Spec Phase 0 (tenant identity) → **already done**, closed in Task 1 and by `33d16b65`/`983e473b`. Phase 1 (the 119) → Task 2. Phase 2 (the 52) → Task 4. Phase 3 (verify the 42 roots) → folded into Task 2's discovery assertion and Task 3's gate, since a root has no parent to constrain and the gate only asserts on single-parent links. Phase 4 (anti-rot) → Task 3. No gap.

**2. Placeholder scan.** Task 1 Step 3 gives literal before/after PHP for the fixture shape rather than "add a parent row". Task 2 Step 3 is deliberately an instruction to *measure* rather than a transcribed list — that is the D-010 lesson, not a placeholder, and it names the exact graph section to read and the exact assertion to add. Task 2 Step 4's "STOP and report it" is an honesty gate with a named trigger. No "TBD", no "similar to Task N", no "add appropriate error handling".

**3. Type consistency.** `RelationConstraintTestCase::enforcingConnection(string ...$migrations): \Illuminate\Database\Connection` is used with the same signature in Tasks 1, 2, 3 and 4. `MirrorRelationPlan::singleParentRelations()` is introduced in Task 2 Step 3 and `singleParentRelationsWithoutConstraint()` in the Task 2 Interfaces block, consumed by Task 3 Step 1. The `tf_peers` triple is written identically in Task 4's migration, its test and its catalog entry. The constraint suffix `_acc_tenant_fk` is the one Task 1 Step 2 verifies and the one `down()` owns.

**4. What this plan deliberately does not do.** It does not verify `MirrorFactWriter fkClues` / `PeerShapeTool`, named in the spec as the intended substitute for missing foreign keys — those remain **unverified**, and the plan says so rather than implying otherwise. It does not address criterion D: no automated agent runs a backfill. And it does not resolve the two open items listed under "Reported, do not fix" below.

---

## Reported, do not fix

Carried forward deliberately. Each is a real finding that belongs to a separate task, and **none is a reason to delay Phase 1**.

1. **Models are behind the DDL.** `TfTodoListTitle::$fillable` still reads `['account_id','todo_list_id','title']`, and the `$casts` of `TfMessageReplies`, `TfSavedStarGiftGift` and `TfStarsTransactionStargift` do not mention the columns added in `df2333e9`. Harmless today because the mirror writes through `MirrorFactWriter`'s raw inserts, not Eloquent mass-assignment. It becomes a bug the moment anything writes those models.
2. **`tf_todo_lists_list` has the same `title`-instead-of-`text` shape** as the `tf_todo_lists_title` column that `df2333e9` addressed. Left alone because the gate pins the old name in `DDL_ONLY_COLUMNS`.
3. **`SchemaRegenerator::APP_OWNED_MIGRATIONS`** deliberately does not list the new `2026_10_04_*` migrations. Since `bin/regenerate` no longer produces migrations, every `tf_*` domain migration already falls into the "unrecognized hand-authored, warn and leave" arm — so the new files behave identically to the existing 41. Adding them would be inconsistent, not safer.
4. **`2026_09_14_200030_create_tf_updates_tables.php`'s `down()`** drops `tf_update_state` and the routing/child tables but not `tf_update_differences`, `tf_channel_participants` or `tf_channel_updates`. Confirm whether each is dropped by its own owner migration. Unverified.

## Environment hazards to carry into the next chat

- **`/tmp` reached 100% inode exhaustion** (1,048,576/1,048,576) partway through, and **deleted committed files from the worktree three separate times**. It is now ~45%. Keep scratch inside one directory, delete what you create, and if a tracked file vanishes, restore it and say so. This is the single most destructive thing that happened today.
- **A rogue process** episodically deleted `tf_message_entities` from `mirror-catalog.json`, the gap-tables migration, and then two test files to match. It broke 8 tests and was reverted three times. It could not be attributed to any live agent. **If those four paths go dirty unexpectedly, do not "fix" the tests to accommodate it** — that attempt produced a gate asserting 37 roots when the catalog had 36. Revert and report.
- **`git commit -a` was used by the orchestrator in error** and swept five unreviewed files into a commit. The commit message was materially false about its contents and had to be amended. Stage explicit paths, always.
- Long suites now take **4–9 minutes** with 265 constraints in place, not 60 seconds. Size timeouts accordingly; several runs hit the 120s default and had to be re-run.