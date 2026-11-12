You are child level **L2** in the repo `/home/me/Documents/projects/teleframe` (branch `main`). You are the SOLE owner of your slice. Do exactly this task; do not widen scope. You MAY NOT spawn further subagents (you are at L2).

# GOAL
I am about to remove the mirror table `tf_saved_star_gifts_gift_num` (and its FK `tf_saved_star_gifts_gift_num_ssg_parent_fk`) and replace it with a plain INTEGER column `gift_num` on the parent fact table `tf_saved_star_gifts`. I own the catalog, the new migration, and the final gates.

**Your job is a COMPLETE, CLASSIFIED INVENTORY of every artifact in the repo that names this table or depends on its existence.** Read-only. **Do NOT edit any file in the repo.**

The previous attempt at this change used three parallel lanes, collided on shared files, and the integrator had to revert a half-applied 23KB migration that turned MySQL red. So this inventory must be exhaustive and must classify who owns each edit — that classification is the whole point of your report.

# ESTABLISHED FACTS (sanity-check, don't re-derive from scratch)
- The table is created by `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` (~line 501, and listed in a drop-order array ~line 132).
- The FK to it is added by `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php` (derived/discovered at runtime, not hand-listed).
- The tenant FK is added by `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`.
- `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` (~line 145) lists it in a 16-table list.
- `src/Schema/schema/mirror-shape.json` contains `"tf_saved_star_gifts_gift_num"` (~line 13484) with columns `account_id`, `id`, `gift_num` and two FKs.
- Hand-written models: `src/Teleframe/Mirror/Models/TfSavedStarGiftGiftNum.php`, `src/Schema/Generated/Models/TfSavedStarGiftsGiftNum.php`.
- Known test references: `tests/Mirror/StarsBusinessMirrorTest.php:65`, `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:81`, `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:146`, `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:70`.

# WHAT TO DELIVER

**A. Exhaustive reference list.** Sweep for the table name, the camel/singular model names, the constraint name suffix, and the `gift_num` column name, across `src/`, `tests/`, `docs/`, `bin/`, `.github/`, and any CI config. Use `git grep` so you cover tracked files, and also check untracked-but-present files. For EACH hit give: file path, line number, and the surrounding line's intent in one clause.

Pay special attention to HARDCODED COUNTS and BOUNDS that will change when one table and one FK disappear. Grep for patterns like `16`, `15`, `17`, `265`, `271`, `340`, `2043`, and for phrases like "sixteen", "sixteen relations", "a BOUND rather than an exact". Report every place a literal count could break, with the line and the current number.

**B. Ownership classification.** For each artifact, classify it as exactly one of:
   - **GENERATED** — produced by a generator, must be regenerated not hand-edited. Identify the exact command that regenerates it (look at `bin/generate-mirror-shape.php`, `bin/regenerate`, `src/Schema/SchemaArtifacts.php`, and `composer.json` scripts). For `src/Schema/schema/mirror-shape.json` say exactly what command writes it and whether it needs both MySQL and SQLite booted (read its docblock — it says).
   - **HAND-EDIT** — a source file or test a human must change deliberately.
   - **LEAVE** — a comment or doc that merely mentions it and is fine to leave, but say whether leaving it would become a lie.
   Be precise: for `src/Schema/Generated/Models/` say whether that directory is generated from `mirror-shape.json` and by what.

**C. The stale-comment list.** `2026_10_04_000840` has an extensive docblock that asserts "MEASURED 16 single-parent relations in this family" and explains the family sizing. After my change that number becomes 15 and the docblock's central narrative changes. Tell me exactly which lines of that docblock become factually wrong, and whether `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php` ASSERTS that 16 (quote the assertion with line numbers). This is important — I need to know if a test will fail on the count.

**D. Does anything VALIDATE the mirror-shape artifact against the migrations?** Find the staleness gate (I believe `tests/Schema/ModelGeneratorTest.php` re-executes the dial on SQLite and re-derives coverage/relation counts). Report exactly what it asserts and what command runs it, so I can predict the failure mode after I change the DDL.

# CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED failure you report, not a silent retry loop.
- **NEVER run** `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or `bin/generate-mirror-shape.php` WITHOUT `--check`. Do NOT run `composer verify`, the full `tests/MySql`, or the full `tests/Pg` — I own those gates.
- **Do NOT run the full `tests/Ingest` directory** — `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` takes ~21 minutes. If you must run an Ingest test, target ONE file with `--filter` behind a generous timeout.
- Never read `.env`. Never print a credential.
- Do NOT `git commit`, `git add`, or `git stash`.
- Leave the repo tree exactly as you found it (`git status --short` must match when you finish).

# REPORT BACK
Sections A, B, C, D as above, compact and cited. Prioritise completeness of the reference list and correctness of the count assertions over prose. Do not paste whole files.

I'll start the inventory sweep. Let me first register and check the tree state.

Baseline recorded. Now sweeping for the model names, constraint names, and `gift_num` column.

No subagents — I'll do this directly. Now the hardcoded-count hunt and the key files.

Now reading the critical files. Let me pull the docblock of `000840` and the test assertions.

Now the test assertions — this is section C's crux.

Now section D — what actually writes `mirror-shape.json` and what validates it.

Let me finish with the remaining specifics: the catalog, CI config, the retype list, and the 16-table list.

Key find: `mirror-catalog.json` already lists `gift_num` as `INTEGER NOT NULL`. Let me confirm which table that belongs to.

Important finding: `mirror-catalog.json` declares `gift_num` as a **scalar child** of `tf_saved_star_gifts` — the change makes the catalog *correct*. Let me confirm the catalog's provenance and the relation-count figures.

Two more: the assertions wrapping those table lists, and whether the lists are exact-set.

Let me verify the parent table's current column shape and confirm the tree is unchanged.

Tree matches baseline exactly; `git diff --stat` empty. No files edited. Report below.

---

# INVENTORY — `tf_saved_star_gifts_gift_num`

**L2 slice, read-only. Tree unchanged: `git status --short` identical to baseline, `git diff --stat` empty.** No subagents spawned. All commands bounded by `timeout -k 5`. No gate run (yours).

## A. EXHAUSTIVE REFERENCE LIST

### A1. DDL / migrations (HAND-EDIT candidates)

| # | File:line | Intent |
|---|---|---|
| 1 | `src/Laravel/Migrations/2026_09_14_200040_...php:132` | entry in a drop-order/table-list const — **removes the table from the shipped create set** |
| 2 | `src/Laravel/Migrations/2026_09_14_200040_...php:501-505` | `Schema::create('tf_saved_star_gifts_gift_num')` + `integer('gift_num')` + `primary(['account_id','id'])` — **the table itself** |
| 3 | `2026_10_04_000600_...:145` | 16th entry of `private const TABLES` (the retype list) — **delete the entry** |
| 4 | `2026_10_04_000840_...:20` | docblock: "plus one second-level child (`…_gift_num`) hanging off the gift" |
| 5 | `2026_10_04_000840_...:34-37` | docblock: "one (`tf_saved_star_gifts_gift_num`) hangs under `tf_saved_star_gifts_gift`" |
| 6 | `2026_10_04_000840_...:202-204` | docblock on `FAMILY_PREFIX`: the prefix is what pulls the gift's child into the family |
| 7 | `2026_10_04_000700_...` | tenant FK — **no literal name**; discovered at runtime. Needs no edit, but its *discovered count* changes (see A4) |

**Note on #2:** the parent `tf_saved_star_gifts` is created at `200040:358` with columns `account_id,id,date,name_hidden,unsaved,refunded,can_upgrade,pinned_to_top,upgrade_separate` — **no `gift_num`**. Your new migration must add it.

### A2. Model layer| # | File:line | Intent | Owner |
|---|---|---|---|
| 8 | `src/Schema/Generated/Models/TfSavedStarGiftsGiftNum.php` (whole file; `:3` `GENERATED — do not edit; run artisan teleframe:regenerate`, `:22` class, `:26` `$table`, `:53` cast, `:56` FK doc) | the generated model | **GENERATED** |
| 9 | `src/Schema/Generated/Models/TfSavedStarGiftsGift.php:111-114` | `hasMany(TfSavedStarGiftsGiftNum::class, 'id', 'id')` — **the inverse relation that disappears** | **GENERATED** |
| 10 | `src/Teleframe/Mirror/Models/TfSavedStarGiftGiftNum.php` (whole file, 32 lines) | hand-written child model; `belongsTo(TfSavedStarGift::class)` | **HAND-EDIT → delete file** |
| 11 | `src/Teleframe/Mirror/Models/TfSavedStarGift.php:118` | `hasOne(TfSavedStarGiftGiftNum::class, 'id', 'id')` — **the forward relation** | **HAND-EDIT** |
| 12 | `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:293` | docblock: names `tf_saved_star_gifts_gift_num` as one of the four two-hop-shortcut families, in the `MEASURED: 10 … 340 relations` note | **LEAVE (becomes a lie)** — see A5 |

### A3. Schema artifacts

| # | File:line | Intent |
|---|---|---|
| 13 | `src/Schema/schema/mirror-shape.json:13484` | the table node — `:13498` `gift_num` column, `:13511` `…_acc_tenant_fk`, `:13522` `…_ssg_parent_fk` || 14 | `src/Schema/schema/mirror-catalog.json:1354-1356` | **`["gift_num", "INTEGER NOT NULL"]` already declared as a scalar `children` entry of `tf_saved_star_gifts`** |

**#14 is the headline finding: the catalog already declares `gift_num` as a scalar column on the parent. Your change makes the DDL agree with the catalog — the catalog needs NO edit.** (Its 15 `children` entries currently produce 16 tables because one is `gift → StarGift`, a union, which must stay a table.) Read by `MirrorCatalog::load()` in `bin/audit-fidelity.php:655` and `bin/generate-relation-graph.php:386`; consumed for child-table naming by `MirrorFactWriter.php:99,1143`.

### A4. Hardcoded counts and bounds — every site that can break

| Site | Current | Effect |
|---|---|---|
| `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:154` | `MEASURED_RELATIONS = 16` | **HARD FAIL → 15.** Asserted at `:453-461` via `assertCount` |
| same file `:156` | `MEASURED_CONSTRAINED = 16` | **HARD FAIL → 15.** Asserted at `:464-471` |
| same file `:143`, `:145` | docblock `→ 16`, "15 of the 16 hang under…" | becomes14 of 15 |
| `2026_10_04_000840_...:22,31,132,176,179,180,190` | "MEASURED 16", "→ 16", "all 16 relations", "sixteen children's `id`", "all sixteen children read identically — 0 of 16", "these 16 are the same shape" | see Section C |
| `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:86` | `MAX_TWO_HOP_SHORTCUTS = 10` | **BOUND, not exact** — asserted `<=` at `:234-236`. Removing one family makes the real count 9; still passes. **Docblock `:81` becomes a lie.** |
| `src/Schema/Generated/Models/*.php` on disk | **265 files** | asserted equal to `count($shape['tables'])` at `tests/Schema/RegenerateModelCoverageGateTest.php:166` (glob) and `ModelGeneratorTest.php:274-278`. Both move 265→264 automatically **iff** you regenerate both the artifact and the model tree. |
| `src/Laravel/Migrations/2026_10_04_000600_...` `TABLES` | 16 entries | not count-asserted; each surviving entry is checked individually |
| `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:169` | `test_all_sixteen_key_columns_are_bigint_on_postgres` | **method name is a lie; assertion is NOT a count.** It iterates `TABLES`, **skips `null`** (folded-away table) at `:176-178`, asserts `assertGreaterThan(0, $checked)` at `:187`. So it PASSES after you delete the entry — only the name becomes stale. |
| `tests/Mirror/StarsBusinessMirrorTest.php:65` | entry in `STARS_BUSINESS_TABLES` | **HARD FAIL** — `:147-150` `assertTrue(Schema::hasTable($table))`. Also `:154-162` (`test_nf5_schema_clean`) iterates the list asserting no `json`/`blob` and `nullable === false` — note your new `gift_num` column must be **NOT NULL** or that loop fails, but only if you add the parent to the list (it is, at `:50`). |
| `2026_10_04_000700_...:65` | "tf_* tables in total … 265" | discovered at runtime; comment only |
| `src/Schema/Mirror/MirrorShape.php:20`; `docs/schema/*`; `bin/*.php` docblocks | `265`, `269`, `340`, `476`, `2043` | **all prose/comments.** Verified: `git grep` for `assertSame(26x|27x|assertCount(26x|27x` returns **zero** test hits. `EveryForeignKeyIsReachableThroughARelationTest.php:467` explicitly says the counts are "asserted as a RANGE … not that the number 476 is eternal". `ModelGeneratorTest` asserts only `> 0` for `tables`/`columns`/`foreign_keys` (`:256-258`). |

### A5. Tests referencing the table by name

- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:146` — docblock naming the one relation hanging under the gift. Test itself is count-driven, not name-driven.
- `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php` — pins `CHILD = 'tf_saved_star_gifts_message'` (`:77`), **not** `gift_num`. Unaffected; it is the target-engine gate for `000840`.
- `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php:108,197,227` — asserts `[]`, `[]`, and `0` (unconstrained). Removing a fully-constrained relation keeps all three green.

### A6. Docs — LEAVE candidates`docs/schema/fidelity-audit.md:67,239` · `docs/schema/mirror-relation-graph.md:653,782` · `docs/plans/2026-10-06-d031-scalar-keys.md:14,34` · `docs/superpowers/extractions/2026-09-12-family-stars.md:208` · `docs/superpowers/specs/2026-09-11-...-nf5-design.md:786` · `docs/agent-registry.md:739,752` · `docs/decisions.md:572,608`

## B. OWNERSHIP CLASSIFICATION

**GENERATED — regenerate, never hand-edit (3 commands, run in this order):**

1. `src/Schema/schema/mirror-shape.json` — written **only** by `php bin/generate-mirror-shape.php`. Docblock `:19-27`: **it boots BOTH engines** (SQLite *and* MySQL 8.4), asserts their constraint sets agree leg-for-leg, and **refuses to write** if they disagree (exit 2). So your run needs a live MySQL. `--check` exits 1 if stale (safe to run read-only). Provenance string is stamped at `:2`.
2. `src/Schema/Generated/Models/**` — generated **from `mirror-shape.json`** by `ModelGenerator` via `SchemaRegenerator`. Commit it in the same step: `RegenerateModelCoverageGateTest.php:166` asserts `count(glob(Generated/Models/*.php)) === counts['models']` — the artifact and the tree must move together or that gate goes red.
3. `docs/schema/mirror-relation-graph.md` — `php bin/generate-relation-graph.php` (`bin/generate-relation-graph.php:933`, has a staleness mode at `:941`).
4. `docs/schema/fidelity-audit.md` — `php bin/audit-fidelity.php` (`:2144`, staleness message at `:2305`).

Do **not** use `php bin/regenerate` / `artisan teleframe:regenerate` for the model layer unless you intend the whole pipeline; `bin/regenerate` (docblock `:7-8`) only touches `--out`/`--schemas` and is the schema-TL runner, whereas the mirror models come from the shape artifact (`SchemaRegenerator.php:92-121`). `--write-models` is the flag the artifact path expects (`bin/generate-mirror-shape.php:371`).

**HAND-EDIT (yours, deliberate):**
- `2026_09_14_200040_...:132` and `:501-505` — **but note the migration's own docblock (`:150-160`) declares this file is in shipped tag v1.3.0 and therefore NOT editable in place.** The 840 file establishes that convention: the add goes in a NEW migration. Your stated plan (new migration) is correct — treat the `200040` hits as **the table's origin record, left alone**, and put the `DROP TABLE` + `ADD COLUMN` in your new file.
- `2026_10_04_000600_...:145` — delete the entry (untagged on `main`, editable per the 840 docblock's own reasoning; still prefer not editing a shipped migration).
- `src/Teleframe/Mirror/Models/TfSavedStarGiftGiftNum.php` — delete; `TfSavedStarGift.php:118` — delete the `hasOne`.
- `tests/Mirror/StarsBusinessMirrorTest.php:65` — delete the entry.
- `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:69` — delete the entry; rename `:169`'s method (`test_all_sixteen_…` → fifteen).
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:154,156` — 16→15.

**LEAVE (mentions only):** `mirror-catalog.json:1354` — leave, and it becomes **true** rather than stale. `PinsDeclaredForeignKeyLegs.php:293`, `EveryRelationConstrainsItsWholeDeclaredKeyTest.php:81`, `2026_10_04_000700_...:65` — leaving these **becomes a lie** (each states a count that drops). `docs/schema/*` graph + audit rows — those two files are regenerated, so they self-heal.

## C. THE STALE-COMMENT LIST (`2026_10_04_000840`)

**The test DOES assert 16, twice, exactly.** From `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php`:

```
154:    private const MEASURED_RELATIONS = 16;
156:    private const MEASURED_CONSTRAINED = 16;
```

```
452:    public function test_the_discovered_family_relations_are_the_measured_ones(): void
453:    {
...
454:        self::assertCount(
455:            self::MEASURED_RELATIONS,
456:            $discovered,
457:            'the number of single-parent relations inside the tf_saved_star_gifts family moved. That is '
458:            .'expected when the family gains or loses a table — but then this constant AND the docblock '
459:            .'in '.self::MIGRATION.'_add_tf_saved_star_gifts_family_foreign_keys.php are both stale. '
460:            .'Re-measure with the command in this class\'s docblock and bump BOTH. Never edit this count '
461:            .'to reach a green run: it is the only thing standing between a deleted mirror table and a '
462:            .'silent green.',
463:        );
464:
465:        self::assertCount(
466:            self::MEASURED_CONSTRAINED,
467:            array_diff(array_column($discovered, 'child'), $this->refused()),
468:            'the number of relations this migration actually constrains is (discovered − refused). …',
469:        );
```

**Expect this to fail until you bump both to 15** — the migration file's own failure message tells you so, and it is the one gate that would have caught the reverted23KB migration.

**Lines of the `000840` docblock that become factually wrong:**

| Line | Current claim | Becomes |
|---|---|---|
| `:20` | "plus one second-level child (`tf_saved_star_gifts_gift_num`) hanging off the gift" | false — there is no such table |
| `:22` | "`MirrorRelationPlan::singleParent()` MEASURED **16** single-parent relations" | 15 |
| `:31` | the reproduction command's output `→ 16` | 15 (command still valid) |
| `:34-35` | "**Fifteen** hang under `tf_saved_star_gifts`; one (`…_gift_num`) hangs under `tf_saved_star_gifts_gift`" | 14 hang under root, **zero** second-level children; the "one root and one prefix cover both parents" narrative loses its reason |
| `:132` | "all **16** relations carry the parent's own `(account_id, id)` leg set" | all 15 |
| `:143-151` | the whole `FAMILY_PREFIX` rationale ("this is what pulls `tf_saved_star_gifts_gift` INTO the family … its own child … has its parent inside the family without a second hand-written list") | **this is the central narrative that collapses.** The prefix still pulls the gift in, but it now buys nothing — there is no grandchild. The honest text is that `FAMILY_PREFIX` is retained for the gift's own sake and currently has no descendant of its own |
| `:176-180` | "`000600` deliberately retyped the **sixteen** children's `id` to BIGINT … all **sixteen** children read identically — **0 of 16** at risk of 3780" | 000600's list drops to 15, so: fifteen |
| `:190` | "these **16** are the same shape" (the ALTER cost) | 15 |

Unaffected and must stay: `:221-224` (the17/14/18 identifier-budget arithmetic — driven by the longest *existing* table name `tf_saved_star_gifts_drop_original_details_stars` at 47 chars, which does not change), and `:233` `CONSTRAINT_SUFFIX` itself.

## D. WHAT VALIDATES `mirror-shape.json` AGAINST THE MIGRATIONS

**Yes — and it is exactly the gate you suspected.** `tests/Schema/ModelGeneratorTest.php` re-executes the shipped dial on SQLite and re-derives the shape, coverage and relation count, rather than trusting the committed artifact. It asserts:

- `:256-258` — `counts['tables']`, `counts['columns']`, `counts['foreign_keys']` all `> 0` (guards against a vacuous pass). **Only lower bounds — no literal 265/269.**
- `:274-278` — `assertSame($counts['tables'], count($files))`: one model per shipped mirror table. **This is the count that binds.** 265 → 264.
- `:311` — `assertSame($shapeTables, $declaredTables)`: the sorted set of `protected $table` values in the emitted models **equals** the reflected table set exactly. "neither short nor padded" — so a stale `mirror-shape.json` that still lists `tf_saved_star_gifts_gift_num`, or a model tree that still holds `TfSavedStarGiftsGiftNum.php`, **fails here**.
- `:338-343` — `assertSame($inLayer * 2, $emitted)`: every in-layer FK must yield an inverse and a forward relation.
- `:345+` — `test_no_relation_exists_without_a_declared_foreign_key`: the anti-fabrication gate; the leftover `hasOne`/`hasMany` on the gift models fails here if you drop the table but not the relations.

Second consumer: `tests/Schema/RegenerateModelCoverageGateTest.php:150-167` asserts `$mirrorTables = count($shape['tables'])` equals `counts['mirror_tables']`, equals `counts['models']`, equals the committed `glob` — three-way equality with `mirror-shape.json` read straight off disk.

**Commands (yours to run; I ran none of them):**
```
# the staleness check — boots BOTH engines, read-only, exits 1 if stale
timeout -k 10 900 php bin/generate-mirror-shape.php --check

# the SQLite re-derivation gate (this is the one that predicts your failure mode)
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/ModelGeneratorTest.php
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/RegenerateModelCoverageGateTest.php

# the family count gate — expect RED at 16 until bumped to 15
timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php
```

**Predicted failure mode, in order:** (1) `TfSavedStarGiftsFamilyForeignKeyTest` red on `assertCount(16)` — the intended alarm, fix by bumping both constants to 15; (2) `ModelGeneratorTest:311` / `RegenerateModelCoverageGateTest:166` red on the model↔table bijection if you edit the DDL without regenerating the artifact **and** the model tree in the same commit; (3) `StarsBusinessMirrorTest` red on `assertTrue(Schema::hasTable)` until you drop its entry. MySQL red is not reachable from a stale artifact — `generate-mirror-shape.php` refuses to write on engine disagreement (exit 2) rather than emitting a shape that only one engine honours.
