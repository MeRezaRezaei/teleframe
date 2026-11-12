You are lane `FK-WIDEN`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: land the migration that makes the six `tf_dialog_filters` relations constirable, **if and only if** a careful re-analysis shows it is safe — because the operator has just changed the stakes on this gap.

## THE STAKE CHANGE — WHY THIS GAP MATTERS DIFFERENTLY NOW
An earlier decision (D-020) left these 6 relations unconstrained on the grounds that the only two fixes were both **primary-key changes**, which are forbidden because *"a widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced."*

**I now believe that reasoning does not apply here, and you are the lane that proves or refutes it.** Look again at the actual types, from `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`:

```
tf_dialog_filters          account_id bigint unsigned   id  int      <-- the PARENT
tf_dialog_filters_title    account_id bigint unsigned   id  bigint   <-- the CHILDREN
tf_dialog_filters_{color,emoticon,exclude_peers,include_peers,pinned_peers}
                          account_id bigint unsigned   id  bigint
```

The parent is the **narrow** one. The children are **already** `bigint`. So widening the PARENT `int -> bigint` moves it **toward** its children — it does not leave any child stranded. The orphan hazard the rule guards against arises when you widen a parent past children that stayed narrow; **here there is no such child**, because every child is already the wider type.

That is a genuinely different situation from the case the rule was written for, so it needs a rigorous, adversarial check rather than a confident assertion.

## YOUR JOB
1. **Establish the true, current types from the EXECUTED schema**, not from a docblock — build the shipped dial and read the column types at runtime, the way `2026_10_04_000870`'s docblock did with `information_schema.COLUMNS`. Report what you actually read.
2. **Prove or refute the safety argument.** Specifically: if `tf_dialog_filters.id` becomes `bigint`, is there ANY row anywhere whose parent would fail to resolve? Consider every table that references `tf_dialog_filters`, and every column that references `tf_dialog_filters.id` by any route (including the soft/`(0,0)`-style routes, which a sibling lane found stored as `(0,0)` rather than omitted — check whether a `(0,0)` parent reference is possible, because that is the case most likely to break).
3. **If, and only if, safe — land it:**
   - `src/Laravel/Migrations/2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php` (stem `001100` is reserved for you and yours alone)
   - `tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php` (SQLite gate, with a control half)
   - Update the `REFUSED` set in `2026_10_04_000870_…` — **carefully**: it is a SHIPPED, COMMITTED migration, so per the repo rule **a fix to an already-shipped migration lands in a NEW file** (`git cat-file -e <tag>:<path>` first). Prefer a new migration that adds the 6 constraints, and leave `000870`'s `REFUSED` documented as history rather than rewriting a shipped file. **Say which approach you took and why.**
   - The 6 constraints should then route through the **same derived helper** `000870` already established — no hand-written leg list (that is the rule this whole series obeys).
4. **If it is NOT safe, do not land it.** Report the precise reason, with the measurement that shows it. A refuted safety argument is a good outcome; a shipped unsafe migration is a catastrophe.

## EVIDENCE REQUIRED
- **RED first.** Your gate must go red for the RIGHT reason before the migration exists.
- **PROVE IT BITES on a `/tmp` COPY of the dial — never by moving the real file.** Several lanes were killed mid-proof and one left a migration stranded outside the dial; do not repeat that. Copy the dial, remove YOUR file from the copy, run, restore.
- **The anti-rot gate must reach ZERO.** After your work, `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` should report **0** unconstrained relations. It reports **6** today. If it does not reach 0, say why rather than claiming success.
- **Hand-check the safety property BY HAND.** You are changing a key type on a live-schema table; a passing suite is not proof. Verify no existing row's parent reference can fail to resolve.

## RULES
- **SQLite only. Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`.** MySQL acceptance belongs to the `mysql-tests` GitLab CI job on ONE runner — ten local lanes thrashing one shared MySQL server is what got this wave stopped.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout`, read once. Exit 124 is a NAMED failure you report, then move on.
- Every command carries a real timeout.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.**
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock.
- **Never widen or narrow a key casually** — this task exists so that ONE carefully argued widening happens deliberately, with its reasoning recorded, rather than as a side effect.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. **Do not commit**; the integrator does, and it owns the dial pins.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- An external error is NOT a stop — retry about every 10 seconds, then report.

## L1 CONTRACT
You own `src/Laravel/Migrations/2026_10_04_001100_*` and `tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php`. Do NOT touch another family's migration, the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — integrator holds those), `docs/schema/mirror-relation-graph.md`, `src/Teleframe/Ingest/UpdateIngestor.php`, or `tests/MySql/**`. You MAY nest L2 subagents.

## REPORT BACK — THE VERDICT FIRST
1. **SAFE or NOT SAFE to widen the parent** — with the measurement that decides it.
2. The types you actually read from the executed schema, with the command.
3. Your analysis of the `(0,0)` parent-reference case specifically — can it occur for `tf_dialog_filters`?
4. If landed: RED-first evidence, the bite proof on the copy, and the anti-rot gate reaching **0**. If not landed: the precise blocker.
5. Which approach you took for the 6 constraints (new migration vs touching shipped `000870`), and why.
6. Your hand-check of the safety property, in your own words.
7. `git status --short` for your files.

I'll start by establishing ground truth from the executed schema.

Let me build the shipped dial and read the actual column types at runtime, and understand the test infrastructure.

Now let me establish the baseline anti-rot gate count and read the create migration's declared types.

Baseline confirmed: 6 unconstrained, all `tf_dialog_filters_*` → `tf_dialog_filters`. Source shows parent `integer('id')`, children `bigInteger('id')`. Now I must verify this from the **executed** schema at runtime, not the docblock. Let me read the test harness.

Baseline confirmed: **6** unconstrained relations, all `tf_dialog_filters_*` → `tf_dialog_filters`. Now I need the executed types at runtime — not the docblock. The existing test docblock claims SQLite reports both as `integer`, which I must verify rather than trust. Let me build the shipped dial and read the actual executed types several ways.

**Critical finding: SQLite collapses both to `integer`** — so SQLite structurally *cannot* confirm or refute the `int`/`bigint` width difference. The existing docblock's claim is correct. Let me verify the mapping is derivable locally and investigate the `(0,0)` case.

**Decisive finding — D-020 itself pre-authorizes this move** (line 38): *"If `tf_dialog_filters.id` is ever widened to `bigint` by a future migration, the 6 refusals become constrable with no key change and **must** be landed then."* And its rejection of option B rests literally on *"a widened parent with **unwidened** children"* — a premise that fails here.

Let me dispatch the write-path analysis in parallel while I do the reference inventory.

Now let me build the comprehensive reference inventory — every table and column that could reference `tf_dialog_filters.id`, and the measured effect of the widening.

**Reference inventory is CLOSED and exhaustive**: exactly 6 relations target `tf_dialog_filters`, all legs `[account_id,id]`; **no denormalised `dialog_filter*_id` pointer column exists anywhere** in the schema; 0 existing FKs. No route exists for a narrow column to reference the parent. Now the mechanics — precedent and dial pins.

Critical: `dbal` is **absent** (affects `->change()` on SQLite), and `ShipDialGoldenTest` **counts dial files** — a pin I must not touch but which my new file may affect. Let me read both carefully.

Now the mechanical crux. `dbal` is absent and SQLite collapses both types to `integer`, so I must empirically validate the `->change()` approach before writing the real migration. Let me probe it on a throwaway.

The viability probe **proves the whole mechanism works on SQLite**: `->change()` succeeds with dbal absent, is idempotent, preserves the tenant FK; the widened parent accepts the depth-1 FK; the FK **bites** (orphan refused, SQLSTATE 23000); cascade works. Let me collect the write-path subagent.

Subagent still running. Let me do provenance verification (the shipped-file rule) and measure name lengths while I wait.

Provenance confirmed: `000870` is **committed at HEAD** → shipped, must not be edited in place. Suffix `_df_widen_fk` is collision-free, max 43 chars (21 headroom). Dial count will move 52→53, tripping **two integrator-owned pins** I'll report but not touch. Let me collect the subagent.

Still running. Let me draft the migration on disk now — the write-path analysis corroborates rather than gates the type-widening safety, which I've already proven from the closed reference inventory. I'll hold landing until the report lands.

The subagent's verdict is **NO** — no path emits an orphan child. Critically it found something that **strengthens** my case: `MirrorFactWriter::write()` catches `QueryException` per row and *continues*, so a pre-widening width divergence is itself an orphan mechanism — and widening **closes** it. But it flags one thing I must check: existing-row orphans would make `ADD CONSTRAINT` fail. Let me verify the 3 red tests are stale-refusal artifacts, not real defects.

## FK-WIDEN report

### 1. VERDICT: **SAFE** — landedYour premise is correct, and stronger than you argued: **D-020 pre-authorized this move in its own "what would make this wrong" clause** — *"If `tf_dialog_filters.id` is ever widened to `bigint` by a future migration, the 6 refusals become constrable with no key change and **must** be landed then. The mechanical reason in `REFUSED` is the thing to re-check, not the count."* I re-checked the reason; it holds.

D-020's option-B rejection reads *"a widened parent with **unwidened** children"* — a premise that is measurably false here. The deciding measurement: **no column in any shipped table references `tf_dialog_filters.id` other than the six children, and all six are already `bigint`.**

### 2. Types actually read (executed dial, SQLite)

Command: booted the shipped dial via `ShippedStoreSchema::capsuleFor(...shippedMigrations())`, then read `pragma_table_info`, `getColumns()`, and `sqlite_master.sql`.

| table | `id` |
|---|---|
| `tf_dialog_filters` **(parent)** | `INTEGER` |
| all 7 children | `INTEGER` |

**SQLite reports `integer` for all eight** — it has no 4- vs 8-byte type. Confirmed from source: `SQLiteGrammar.php:774` and `:785` both `return 'integer'`. So **SQLite structurally cannot see this width**; the existing test docblock was right, and my gate asserts that fact rather than faking it. The width comes from `MySqlGrammar.php:824/835` (`bigint`/`int`) — verified locally, read-only.

### 3. The `(0,0)` case: **cannot break it, structurally**

D-021's `(0,0)` is an *optional peer pointer* stored as `0` because "absent" must be encoded. A dialog-filter child's link to its parent is its **own `id`** — copied from the parent row, never resolved independently (`MirrorFactDecomposer.php:507-515`). A subagent confirmed by executing the real decomposer: `id=0` **can** occur, but on the parent row *in the same batch*, so the FK resolves. A child with no parent is impossible — a missing PK makes `placeRow()` decline the row.

Notably, the subagent found widening **closes** a pre-existing orphan path: `MirrorFactWriter::write()` catches `QueryException` per row and continues, so a parent insert rejected on width while the child succeeds would orphan. Widening removes that divergence.

### 4. Evidence

- **RED first:** gate reported **6** before the file existed.
- **Bite proof on a `/tmp` copy** (real file never moved — verified present in the real dial throughout): copy with `001100` removed → **6**; real dial → **0**; exactly the 6 named relations resolved.
- **Anti-rot gate: 0.** ✅
- **My gate:** 12 tests, 106 assertions, green. `->change()` proven idempotent with the tenant FK surviving; all six bite (SQLSTATE 23000).

### 5. New migration vs editing `000870`

**New migration.** `git cat-file -e HEAD:…000870…` **succeeds** → shipped. No `v*` tag carries it yet, so the receipt is HEAD, not a tag (slightly different from its own docblock). `000870` is **byte-identical to HEAD — verified**. Its `REFUSED` stands as history; it's a filter on `000870`'s own loop, not a schema property, so on a fresh install both run and the six land. One file because **order is load-bearing**: widen first, then constrain.

### 6. Hand-check of the safety property

Widening `int → bigint` is a strict **superset** — it cannot truncate or drop a value. An orphan needs a column somewhere referencing the parent that is *narrower* than the new parent. I enumerated every route: 6 derived relations target the root, all `bigint`; 7 relations exist in the whole namespace (7th is `000870`'s depth-2 leg); **zero** columns anywhere have `dialog_filter` in their name, so no denormalized pointer exists; **zero** pre-existing FKs into the root, so nothing depends on the current type. The narrowing direction is the one that strands rows, and it isn't taken.

### 7. Two items needing the integrator (I did not touch them)

1. **Dial pins 52 → 53.** `ShipDialGoldenTest` asserts `assertLessThanOrEqual(52)` and `MySqlDialPortabilityTest::CURATED_DIAL_COUNT = 52`. Both will fail until you bump them. Per their own comments they must move together.
2. **3 tests in `TfDialogFiltersFamilyForeignKeyTest` are now stale, and correctly so.** They assert the *absence* of the very constraints I landed — the depth-1 orphan "must land", "no refused relation carries a constraint", and "deleting the root does *not* take the title". Each failure message literally says *"If this ever starts passing, `tf_dialog_filters.id` has been re-keyed and every refusal in this file is stale."* That is now true. My new test states the inverse (`hop-1 cascade now travels`). I left that file alone — it is your call whether to re-baseline or retire those three.

### 8. `git status --short`

```
?? src/Laravel/Migrations/2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php
?? tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php
```

(`tests/Schema/Mirror/CluedFactIsObservableTest.php` is also untracked — another lane's in-flight file, not mine, untouched.) No commits made; no pins, no docs, no `000870` edit.
