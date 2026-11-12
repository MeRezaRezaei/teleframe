L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **schema + migrations + the generated-tree gates**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, sections "LANE 8: Schema gen + Migrations portability (9761eb84)", "LANE F: Migration rollback reversibility (bb0919ee)" and "LANE G: Generation determinism (c4357ad1)". The two CRITICAL migration findings:
  C1 `2026_09_14_299999_create_tf_foreign_keys.php:129,133,137` — `down()` drops three constraints BY NAME; SQLite's grammar throws `RuntimeException('This database driver does not support dropping foreign keys by name.')` (`vendor/.../Schema/Grammars/SQLiteGrammar.php:604-611`), so the rollback is half-completed and the ledger is wedged. Three SIBLING migrations already solve this by reading the name from the live schema and falling back to columns, or by throwing an EXPLANATORY error.
  C2 `2026_10_04_000300/_000400/_000500` — `down()` passes a DROPPER through `eachMissingColumn()`, whose predicate is `if (Schema::hasColumn(...)) continue;` — so it runs the drop ONLY WHEN THE COLUMN IS ABSENT. The columns `up()` added DO exist, so `down()` executes ZERO DDL, returns normally, deletes the migration row, and the rollback is SILENTLY VOID while every signal reports success. The helper's own docblock states the contract that is backwards for this direction.
Also: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` (up() no-ops, down() drops anyway), `2026_10_10_000100` down() restores 3 tables without their tenant FK, `2026_10_04_000700` count pin aborts a rollback, `2026_09_14_200031:244` a 67-char FK identifier, `2026_10_04_000200` `--ship` produces 0 migrations against 60 committed, and the committed `src/Schema/Generated/schema-manifest.json` says 258 models while claiming 264 (the regen gate is RED today).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations (`php artisan migrate` MUTATES). NEVER write to a DB. READ-ONLY. If you test regeneration, write ONLY to `/tmp` via the documented `--out=` flag; NEVER target the committed tree. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. Per finding: (1) 2+ concrete options incl. status quo; (2) feasibility VERIFIED — quote the vendor source or the sibling migration that already does it correctly; (3) cost — files/lines, whether existing installs need a repair migration, coordinated deploy, what breaks half-done; (4) what it makes WORSE; (5) recommendation + early signal that proves it wrong; (6) interactions.

SPECIFIC QUESTIONS:
- **C2 in particular.** The helper is shared by `up()` (adder) and `down()` (dropper) with an INVERTED predicate. Options: (a) add a sibling helper `eachExistingColumn()`; (b) parameterise the predicate (`eachColumnWhere(callable)`); (c) inline the loop in each `down()`. Which is correct given three migrations share the broken `down()`? CRITICAL QUESTION: **the affected columns may have been created by any migration, not just this one** — can `down()` safely drop a column whose provenance it cannot establish? Look at how `2026_09_26_000100_add_passport_provenance` and `2026_09_27_000100_add_revoked_at` handle provenance ("provenance exclusive" was the audit verdict) — is there an established repo pattern for "I created this column" that C2 should adopt instead? Quote it.
- **C1.** What is the CORRECT cross-engine way to drop a named FK constraint in this Laravel version? Verify against `vendor/laravel/framework` 13.31.0 whether `dropForeign(['col_a','col_b'])` is portable, and whether `Schema::getConnection()->getDoctrineSchemaManager()` or a raw `ALTER TABLE ... DROP FOREIGN KEY` per driver is needed. The repo targets MySQL 8, Postgres 17 and SQLite — SQLite genuinely cannot drop a constraint in place; does Laravel 13 rebuild the table? Quote what `SQLiteGrammar` actually does. If a rebuild is the only portable answer, what does that cost (data preservation, foreign keys to OTHER tables)?
- **The generation gates.** Given the regen gate is RED today on a stale manifest, options: (a) regenerate and commit; (b) make the manifest self-healing; (c) delete the manifest and derive it in-test. Also: `--ship` emitting 0 migrations — is that dead code to delete, or a wiring bug to fix? And `Data/` having 3116 of 3389 generated files under NO byte coverage (only a ±300 count band) — what is the cheapest way to get real coverage?
- **F1 from the Eloquent lane** (dead relations on dropped tables) is in another lane's cluster — only mention it if it interacts with a schema decision here.

RETURN: an options brief per finding in the format above, plus a recommended sequence distinguishing "safe to land alone" from "must land with X". Mark UNVERIFIED claims explicitly.

I'll start by reading the ledger sections and the actual migration files.

I need to verify one empirical claim for C1 — whether the columns-form drop actually works on SQLite via rebuild. I'll probe the vendor grammar on a blank throwaway SQLite file in /tmp (no repo migration, no project DB).

The ledger's H3 claim needs correction — let me probe the actual nested-map case.

The ledger's H3 proof is refuted. Let me verify the Data/ coverage claim precisely — CI does byte-compare.

One more probe — the key cost question for C1: do FKs *from other tables into the rebuilt table* survive?

That cascade result is important — let me run the control case to confirm it's caused by the rebuild, not an artifact of my probe.

FK enforcement was off in my probe, so the cascade test proved nothing. Re-running with it on:

The control was run without enforcement. Let me run both arms with enforcement on.

The sed didn't take. Let me build the control properly.

Now the picture is clean and matches expectation. One final cost probe — what the rebuild loses.

A view referencing the table makes the rebuild **hard-fail**. Let me isolate the trigger case too.

Confirmed: the SQLite rebuild **silently destroys triggers** and **hard-fails** on views. I have enough verified evidence to write the brief.

I have verified everything I need. Here is the options brief.

---

# OPTIONS BRIEF — Schema + Migrations + Generation Gates**Lane:** L2 read-only · **Repo state:** `ff8c1461` · **Laravel:** `laravel/framework v13.31.0` (composer-verified) · **Doctrine DBAL: NOT INSTALLED** (`composer show doctrine/dbal` → empty; `grep -rn "getDoctrineSchemaManager" vendor/laravel/` → zero hits)

All probes were run against `/tmp` throwaway SQLite files or `:memory:`. No repo migration was executed, no project DB touched, no tracked file written (`git status --short src/Schema/Generated` empty after every regen).

---

## ⛔ THREE LEDGER FINDINGS ARE WRONG OR STALE — CORRECT THEM BEFORE PLANNING ANY WORK

I could not verify these as written. Acting on them would burn a lane on non-defects.

### ❌ G-C1 "the regen gate is RED today on a stale manifest" — **FALSE at current HEAD**

The ledger (LANE G C1) says the committed manifest asserts 264/264/420 against a 258-file tree and `RegenerationGoldenTest` returns `......F 7/7`. Measured now:

| Check | Ledger says | **Measured** |
|---|---|---|
| Committed manifest sha256 | `9d224887ebef2103…` (drift) | `9b57f4772990a759…` — **equals the pin at `RegenerationGoldenTest.php:127`** |
| Committed `counts` | 264/264/420 | `mirror_tables:257, models:257, model_relations:406` |
| `Models/` files | 258 | **257** |
| `diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated` | exit 1 | **exit 0** |
| `vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php` | 7/7 with an F | **7/7 OK, 3443 assertions** |

The drift was real on 2026-10-10 and was repaired — `RegenerationGoldenTest.php:45-126` carries a four-entry history of it, and `4d9dc1ae` is the commit that folded `tf_bot_infos_description` away (258→257). **This cluster has no manifest-drift work to do.** Any plan premised on "the gate is red today" is planning against a fixed bug.

### ❌ G-H3 "hash() canonicalises only the top level" — **right conclusion, wrong proof, wrong severity**

The ledger proves non-canonicalisation with `h({types,constructors}) ≠ h({constructors,types})`. That is false — `Manifest.php:35` `ksort($manifest)` handles the top level, and it does:

```
order A: eb10c9c65dc647bf   order B: eb10c9c65dc647bf   => SAME (canonical)
```

The defect is real but one level down, and only for **nested maps**. `array_walk_recursive` visits leaves, so `is_array($v)` at `:37` is never true:

```
nested map A: 7d97af421c44a2f1   nested map B: 257d96686fda8774   => DIFFERENT
```

The keys exposed to this are `tables` and `crc_mismatches` — both currently `[]`/`{}` or already-stable, and `tables` is hardcoded `[]` at `SchemaRegenerator.php:224`. So: **latent, defence-in-depth, LOW — not HIGH.** The ledger's own refutation note ("`diff -r` would still catch the byte change") is the correct severity and the ledger then rated it HIGH anyway.

### ❌ G-H4 "`Data/` has ZERO byte coverage" — **FALSE in CI, true only inside PHPUnit**

CI *does* byte-compare `Data/`. `regen-gates.yml:392`:
```
diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated
```
That is the whole tree — all 3389 files including all 3116 DTOs. The ledger's own VERDICT paragraph contradicts its own H4 on this ("the committed tree [is compared] against a fresh run … is correctly reporting C1").

The real, narrower gap: inside **PHPUnit**, `RegenerationGoldenTest.php:254` compares only the manifest file's hash against the committed one. `relativeHashes()` at `:259-260` compares fresh-a to fresh-b — never fresh to committed. So a committed DTO byte-drift is caught by CI and **not** by `composer verify`. That is a 3-line fix, and it is the only real content of H4.

---

## C1 — `2026_09_14_299999` rollback throws on SQLite, wedging the ledger

### Verified feasibility

`vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php:604-611`:
```php
public function compileDropForeign(Blueprint $blueprint, Fluent $command)
{
    if (empty($command->columns)) {
        throw new RuntimeException('This database driver does not support dropping foreign keys by name.');
    }
    // Handled on table alteration...
}
```
`Blueprint::dropIndexCommand` (`:1805-1817`) populates `$columns` **only** for the array form — a string leaves it `[]`. So `:125` succeeds, `:129` throws: **half-completed rollback, migration row never deleted.**

**Does Laravel 13 rebuild the table? YES — and I measured what it costs.** `dropForeign` is in `getAlterCommands()` (`SQLiteGrammar.php:36`), so `Blueprint::addAlterCommands()` (`:287-320`) synthesises an `alter` command, which `compileAlter()` (`:324-371`) turns into: `PRAGMA foreign_keys=0` → `CREATE __temp__` → `INSERT INTO __temp__ SELECT` → `DROP TABLE` → `ALTER TABLE __temp__ RENAME`.

Executed probe (`/tmp/opt-lane8-sqlite-probe2.php`, `:memory:`):

```
A) STRING form  -> THREW: RuntimeException: This database driver does not support dropping foreign keys by name.
B) COLUMNS form -> SUCCEEDED
   media rows: 1 | payload: KEEPME | media cols: account_id,message_peer_type,message_peer_id,id,payload
   media FKs: [] | foreign_key_check: []
```

Data, columns, PK and cross-table FKs all survive. **But the rebuild has two real costs I measured:**

1. **Triggers are silently destroyed.** `compileAlter` recreates only columns + indexes + FKs — nothing reads `sqlite_master` for triggers.
   ```
   trigger before=1 → after=0    (rebuild returned OK, exit 0)
   ```
   No error, no warning. Silent loss.
2. **A view referencing the table makes the rebuild HARD-FAIL**, aborting mid-sequence *after* `DROP TABLE`:
   ```
   PDOException: error in view t_v: no such table: main.t
   ```
   At `Blueprint.php:122` → the migration throws with the table already dropped. That is **worse** than today's throw.

Neither is reachable today (`grep -rn "CREATE TRIGGER|CREATE VIEW" src/ bin/` → the only hit is a throwaway trigger on `tf_messages_edit_date` in a test). But cost-2 makes a naive columns-form port a latent trap.

**Also verified: the naive columns-form port would not even work on MySQL.** `Blueprint::createIndexName` derives `{table}_{cols}_foreign`:

| Table | Derived name length | |
|---|---|---|
| `tf_messages_media` | **73** | over MySQL's 64 cap |
| `tf_messages_entities` | 60 | ok |
| `tf_messages_reply_markup_rows_buttons` | **93** | over MySQL's 64 cap |

So one spelling cannot serve both engines. **The repo already solved this** — `2026_10_04_000700:409-420` and `2026_10_04_000200:244-255`, both named identically:
```php
private static function dropTenantConstraint(Blueprint $blueprint, array $declared): void
{
    $name = $declared['name'] ?? null;
    if (is_string($name) && $name !== '') { $blueprint->dropForeign($name); return; }
    $blueprint->dropForeign([self::TENANT_LEG]);
}
```
with `:396-405` documenting exactly the SQLite-by-name refusal and the measured column-form behaviour. **299999 is the sole holdout.**

### Options

| | Option | Feasibility | Cost | Makes worse |
|---|---|---|---|---|
| **0** | **Status quo** | — | 0 | SQLite rollbacks permanently broken. Ledger C1. |
| **A** | Copy the 000700 pattern into 299999: read name from `$schema->getForeignKeys()`, drop by name if named, else by columns | ✅ **VERIFIED** — sibling at `000700:409-420`; both branches proven by probe | ~15 lines, 1 file, 3 call sites. No repair migration, no coordinated deploy. Existing installs unaffected (the file is only read on rollback) | Inherits the trigger/view cost of the columns branch. Silent trigger loss on SQLite (unreachable today) |
| **B** | Option A + refuse on SQLite instead of rebuilding (house rule of 000700:353-363, 000800:240-254, 001200:236-244) | ✅ **VERIFIED** — three siblings already throw with an explanatory message | ~10 lines | Rejects a rollback that is *mechanically possible*. Trades a broken rollback for a refused one |
| **C** | Rewrite the table from `Schema::create` in `down()` (drop + recreate) | ⚠️ Partly — loses the column list | ~60 lines, data-destroying | Guaranteed data loss on rollback. Rejected |

### Recommendation

**Option A**, for one reason: `000700:396-405` already records the measured fact that on SQLite `dropForeign(['account_id'])` "removes ONLY the single-column tenant leg and leaves the composite one and every column intact." That is a precise, in-repo, measured justification for the columns branch on a table carrying multiple FKs — which is exactly `tf_messages_media`'s situation. Option B is *more* conservative and consistent with the 11-file family's stated philosophy, but it converts a repairable rollback into a refusal on the driver the whole test suite runs.

**Early signal that proves A wrong:** a probe where `tf_messages_media` carries a trigger and the columns branch runs → trigger gone, exit 0. That is the failure mode to watch, and it is currently unreachable.

**Interaction:** the view hard-failure (cost-2) means A must **not** be generalised into a shared helper without a trigger/view guard. 299999's four tables have none (`grep` clean). Keep it local.

---

## C2 — `eachMissingColumn()` has an inverted predicate; `down()` executes zero DDL

### Verified — reproduced by execution, not inferred

`/tmp/opt-lane8-c2-probe.php` loads the **real** shipped file against `:memory:`:
```
before up():   (parent only)
after  up():   account_id,peer_type,peer_id,id,recent_repliers_type,recent_repliers_id
after  down(): account_id,peer_type,peer_id,id,recent_repliers_type,recent_repliers_id
down() removed: []
VERDICT: down() IS A SILENT NO-OP
```

All three files carry the identical inverted helper: `000300:197-210`, `000400:187-199`, `000500:167-…`. Nine columns across three tables.

### The provenance question — **there is NO established repo pattern to adopt**

I checked the two migrations the brief names. Both are **state** guards, not provenance guards:

- `2026_09_26_000100:89-105` — `down()` filters `array_filter([...], fn ($c) => Schema::hasColumn(...))` then `dropColumn($columns)`. It asks *"does the column exist?"*
- `2026_09_27_000100:80-93` — `if (! Schema::hasColumn(...)) return;` then `dropColumn`. Same question.

Their docblocks claim provenance they do not implement. `2026_09_26_000100:64` says *"`down()` removes only what this migration added"* — that is **false on any install where the column was created by another migration**, which is exactly the H3 defect in `2026_09_14_000000`. Searched the whole directory for any ownership/provenance test: `grep -rln "provenance" src/Laravel/Migrations/` → 2 hits, both about Telegram Passport provenance (a product concept), not column ownership. `grep -rn "sole creator\|only creator\|owns the column"` → **zero hits**.

**So adopting "the established pattern" would import the defect, not the fix.** The audit verdict "provenance exclusive" is a statement about today's creator count — not a mechanism.

### Can `down()` drop a column whose provenance it cannot establish? **For these nine, yes — measured**

Provenance is exclusive *today*, and I verified it rather than assuming it:

| Column | Other declaring file? |
|---|---|
| `recent_repliers_type` / `_id` | **none** — `grep -rln` returns only000300. The create migration `2026_09_14_200010:405` does **not** declare them (grep count = 0) |
| `availability_issued`, `host_id_type`, `host_id_id` | **none** — only 000400. Create migration `2026_09_14_200040` does not declare them |
| `tf_todo_lists_title.text` | **none** — `2026_09_14_200050:190-193` declares `account_id, todo_list_id, title` only. `2026_10_10_000200:178-180` only `->change()`s it, never adds |

**But the creator count is a property of the tree, not of the code** — and it is about to change. `src/Schema/schema/mirror-shape.json` (the catalog that drives regeneration) **already lists all nine** as canonical columns of those four tables. The moment the catalog lands in a create migration, `up()` no-ops on `hasColumn`, and the fixed `down()` drops *another migration's* column. That is not hypothetical — it is precisely LANE F's M8 on `2026_09_24_000101`, where "mirror-shape.json:16470-16475 lists peer_type … but the committed create migration OMITS it. When the curated ship dial regenerates from that catalog the create GAINS peer_type => up() no-ops => down() DROPS ANOTHER MIGRATION'S COLUMN. CATALOG AND SHIPPED MIGRATION ARE ALREADY OUT OF SYNC TODAY."

### Options for the helper

| | Option | Feasibility | Cost | Makes worse |
|---|---|---|---|---|
| **0** | Status quo | — | 0 | Silent void rollback. CRITICAL. |
| **a** | Sibling `eachExistingColumn()` | ✅ Trivially — `000300:204` inverted is the whole change | +~14 lines × 3 files; ~40 lines total | The two helpers can drift. Same inverted-predicate bug is now in **two** places |
| **b** | **Parameterise the predicate** — `eachColumnWhere(callable $predicate, callable $work)`, `up()` passes "is missing", `down()` passes "is present" | ✅ VERIFIED — the predicate is already the entire body (`000300:203-209`); there is nothing else in the helper to generalise | ~10 lines × 3 files, net-neutral. **One** place the direction is expressed, so a fourth migration cannot get it backwards | Callers must pass the predicate correctly. A wrong predicate is still silent — unless the signature forces a named argument |
| **c** | Inline the loop in each `down()` | ✅ | ~25 lines × 3 | Exactly the duplication that produced one bug in three copies |

**Recommendation: (b), with the predicate forced by name.** Make it `eachOwnedColumn(string $direction, callable $work)` and `match` on the direction string, throwing on anything else — mirroring `addColumn()`'s existing "an unhandled one is a defect, not a column to skip" pattern (`000300:174-179`). That converts the silent failure into a loud one, which is the only thing that actually protects the four-direction case.

**On the critical question — my answer is neither "safe" nor "unsafe", it is *contingent*, and the repo already has the right instinct:**

`down()` can drop a column whose provenance it cannot establish **only because nothing else could have created it.** That is true today (measured above) and will be false the moment the catalog regenerates. Three sub-options:

- **(i) Drop unconditionally, document the dependency** — cheapest; breaks silently at regeneration time.
- **(ii) Refuse when provenance is ambiguous** — the family house rule (`000700:353-363`), but *undecidable here*: SQLite records no provenance for columns either, so this would refuse on the test-suite driver.
- **(iii) Make the catalog and the shipped migration agree now, and pin it** — the M8 finding says they are **already out of sync**. Fixing the sync removes the future trigger, costs1 file, and turns (i) from a latent trap into a currently-true statement.

**Recommend (i) + (iii): fix the predicate now, reconcile the catalog in the same wave, and add a test that asserts exclusive creators.** The test is the durable half — the sync is a snapshot, the test is the invariant.

---

## Remaining findings — compressed, same format

### `2026_09_14_000000` — `down()` drops a column it did not create (H3)

| | Option | Feasibility | Cost | Makes worse |
|---|---|---|---|---|
| 0 | Status quo | — | 0 | Fresh install + rollback destroys the **tenant parent key**. `2026_10_04_000100:116` adds `telegram_accounts_user_id_unique` *because* tenant FKs reference it. Blast radius exceeds one column |
| **A** | Make `down()` a no-op + document one-way | ✅ `000100:160-164` is the precedent (`ONE-WAY:` comment, documented refusal) | 3 lines | Column can never be removed. Acceptable:000100's `down()` cannot remove it either |
| B | Delete the file from the ship dial | ⚠️ 61 migrations ship; removing one breaks `ShipDialGoldenTest::APP_OWNED_MIGRATIONS` (`:40-59`) and every existing install's ledger | Blast radius across CI + installs | Breaks `migrations` table continuity for 60 installs |

**Recommend A.** `2026_10_04_000100` is the sibling that already made exactly this call, in the same family, three weeks later. **Early signal it is wrong:** a host that genuinely needs the column gone — none exists in-tree. **Safe to land alone.**

### `2026_10_10_000100:359-371` — `down()` restores 3 tables without their tenant FK (M5)

**This is an omission, not a design choice — the sibling proves it.** `2026_10_08_000100:375-381` restores *both* legs:
```php
// 2026_10_04_000700's CONSTRAINT_SUFFIX, restated so no name can drift.
$table->foreign('account_id', $child.'_acc_tenant_fk')->references('user_id')->on('telegram_accounts')->cascadeOnDelete();
```
`2026_10_10_000100:367` has neither. Copy the two lines. ~8 lines, 1 file. **Makes worse:** nothing — it restores the state `up()` destroyed.

⚠️ **Must land WITH the `000700` count-pin fix (H4), not before.** LANE F M5 is explicit: `TenantAccountForeignKeyTest.php:333` computes `$expected = MEASURED_TENANT_TABLES - $retired`, and *"the test's arithmetic only balances if those tables carried a 000700 tenant FK."* Land M5 alone and you change the count the test derives.

### `2026_10_04_000700:264,455` — count pin aborts a legitimate rollback (H4)

| | Option | Feasibility | Cost | Makes worse |
|---|---|---|---|---|
| 0 | Status quo | — | 0 | Reverse rollback restores 3 tables (267 ≠ 264) → `RuntimeException` → install half-rolled-back |
| **A** | **Scope the pin to `up()` only** | ✅ The pin is an anti-drift guard on *forward* discovery; `down()` is the direction it was never measured for | ~5 lines — call `tenantTables()` without the pin in `down()` | Loses the guard where it does not belong. Acceptable |
| B | Make the pin a *set* comparison | ✅ `sort($tables)` already at `:453` | ~10 lines | Over-engineering for3 known tables |
| C | Bump 264 → 267 | ❌ **The docblock forbids it**: `:552` *"Never adjust either number to make a run green"* | 2 lines | Permanently pins a forward count to a rollback state. Rejected |

**Recommend A.** **Early signal it is wrong:** if `down()` discovers 264 in a full rollback, the pin was never the problem. **Must land with M5** (above).

### `2026_09_14_200031:244` — 67-char FK identifier (M7)

**Verified: 67 > MySQL's 64 cap.** `fk_participant_link_` (20) + `tf_channel_participants_subscription_until_date` (47). The file's own `channelUpdateLink` sibling is fine, and `200010` already demonstrates the convention (it names `tf_reply_markup_buttons_pkey` *because* of the cap).

**⚠️ UNVERIFIED, and the contradiction is the finding:** `CuratedDialMigratesOnMysqlTest` runs the whole dial on `mysql:8.4` in CI (`db-tracks.yml:552-556`), so if ERROR 1059 fired the job would be red. Either that lane is failing or **MySQL truncates silently on an FK constraint symbol where it refuses an index name.** I could not settle it — no MySQL reachable from here.

**Recommend: measure first, in CI, with a one-off assertion** — cheapest correct move given the ambiguity. Do not blind-rename on an unverified premise; if MySQL truncates, the *name* is already wrong on every install and the rename is a data-migration problem, not a source edit. **Lowest priority in the cluster** — it is either already-broken-and-visible or already-tolerated, and both are cheap to learn.

### `--ship` emits 0 migrations — **dead code, not a wiring bug**

Verified by execution: `php bin/regenerate --out=/tmp/… --ship` → `shipped: 0 curated migrations`, ship dir has 0 files. Cause is `SchemaRegenerator.php:235`: `shipMigrations($combined, [], $outputDir)` — **a hardcoded empty array**, and `MigrationGenerator` is absent from `$passes` at `:181-187`.

**This is deliberate and twice-documented.** `RegenerationGoldenTest.php:17-22`: *"Post-purge reality (2026-09-15, owner verbatim #3: 'i dont want the auto generation any more')"*. `ShipDialGoldenTest.php:10-22`: *"bin/regenerate --ship is a no-op (no generated migrations to copy)"*. And `ae141cbf` — *"refactor(schema): disable MigrationGenerator in regenerate."*

**So: not a wiring bug. Options:**
- **A (recommended): delete `--ship`, `shipMigrations()`, `RegenerateCommand.php:33`, and the two CI steps at `regen-gates.yml:420-474`.** Removes a gate that can only ever fail and a code path that can only ever no-op. ~200 lines net deletion.
- B | Keep it, fix the CI step | The step at `:436-437` says *"A regeneration that ships nothing is not idempotent, it is empty"* and exits fatal. It is **red on every run** or not running.
- 0 | Status quo | A permanently-red or permanently-skipped gate. |

**Recommend A. Safe to land alone**, *provided* the two CI steps go with it — removing the code and keeping the gate gives a permanently red pipeline.

### Manifest: self-healing vs. pin| | Option | Feasibility | Cost | Makes worse |
|---|---|---|---|---|
| **A** | Status quo (pin + `diff -r`) | **already correct** | 0 | — |
| B | Self-healing manifest | ❌ **Categorically wrong.** The test file's own `:49-52` records the trap: on2026-10-10 a *moved pin* would *"have gone green while the committed manifest continued to misdescribe the committed tree by six models."* Self-healing deletes the property the gate exists to test | 0 | Destroys the only artifact-level drift detector |
| C | Delete the manifest, derive in-test | ⚠️ Loses `crc_mismatches`, `sources`, `layer` — real provenance data no test recomputes | Large | Loses information |

**Recommend: keep A, and fix only the PHPUnit gap** — add `assertSame(self::relativeHashes($outA.'/src/Schema/Generated'), self::relativeHashes(self::PACKAGE_ROOT.'/src/Schema/Generated'))` at `RegenerationGoldenTest.php:260`. **~3 lines, closes the real hole** (committed-vs-fresh inside `composer verify`), and the ledger's3389-file claim becomes true in both gates.

---

## F1 (Eloquent lane) — interaction only

One genuine interaction, and it is with a schema decision here: **fixing `2026_10_10_000100`'s `down()` (M5) makes three more `tf_updates_*` tables come back to life on every rollback.** Any Eloquent relation on a dropped table is dead code today partly *because* rollback never restores it. Once M5 lands, `migrate:fresh` runs will surface relations that have never executed against a live table. Sequence M5 **after** the Eloquent lane's dead-relation sweep, or expect that lane's findings to grow.

---

## Recommended sequence

**Safe to land alone (no coupling, no ordering constraint):**

1. **C2 predicate fix** — option (b), direction-parameterised with a throwing `match`. 3 files, ~30 lines. **Then** the exclusive-creator test, then the catalog/migration sync.
2. **`2026_09_14_000000` down() → one-way** — 3 lines.
3. **`--ship` deletion** — code *and* both CI steps together.
4. **C1** — 299999 gets the 000700 pattern. ~15 lines, 1 file.
5. **Manifest/PHPUnit coverage gap** — 3 lines at `RegenerationGoldenTest.php:260`.
6. **`Manifest::hash()` nested-map canonicalisation** — LOW (corrected severity), fix only if touching the file.

**Must land together, in this order:**

6. **M5** (`2026_10_10_000100` restores the tenant FK) **→ 7. H4** (`000700` count pin scoped to `up()` only). Splitting them breaks `TenantAccountForeignKeyTest`'s arithmetic in whichever order you pick.
8. **`2026_09_14_200031`** — only after a CI measurement resolves the 1059-vs-truncate ambiguity. **Do not guess.**

**Gate before any of it:** the ledger's own **GATE GAP** is the real multiplier — `grep -rn "migrate:rollback" tests/` returns **0**. Nothing in this repo can catch *any* rollback defect, including both criticals. Three tests currently call `->down()` directly (`TfMessagesServiceIsNotAChildTest:429`, `TenantAccountForeignKeyTest:538`, `TfTodoListsTitleTextRequiredTest:316`) — there is a working harness (`ShippedStoreSchema::capsuleFor`, `tests/Store/ShippedStoreSchema.php:92`). **Adding the three rollback tests is cheaper than every fix in this brief and is what stops the next silent void from shipping.** It goes first.
