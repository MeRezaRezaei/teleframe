You are child level **L2** in the repo `/home/me/Documents/projects/teleframe` (branch `main`). You are the SOLE owner of your slice. Do exactly this task; do not widen scope, do not fix anything else, do not edit any file outside the ones named. You MAY NOT spawn further subagents (you are at L2).

# GOAL
I am folding the fabricated mirror table `tf_saved_star_gifts_gift_num` up into a plain INTEGER column `gift_num` on the parent fact table `tf_saved_star_gifts`, and dropping the child table + its FK. I own the catalog, the migration, and the gates. **You own the WRITE-PATH investigation only: read-only plus, if you want, ONE throwaway probe script under /tmp. Do NOT edit anything in the repo.**

I need to know exactly what it takes for `tf_saved_star_gifts.gift_num` to actually be POPULATED by the real mirror write path — not merely to exist as a column. A column nothing writes is decoration.

# ESTABLISHED FACTS (do not re-derive, but do sanity-check)
- TL: `src/Schema/schema/sources/api.tl:2028` — `savedStarGift#41df43fc flags:# ... gift_num:flags.19?int can_craft_at:flags.20?int = SavedStarGift;`
- Catalog `src/Schema/schema/mirror-catalog.json`, entry `tf_saved_star_gifts`: `key:["id"]`, `base:[["date","INTEGER NOT NULL"],["gift","FK→StarGift"]]`, and `children` includes BOTH `["gift_num","INTEGER NOT NULL"]` and `["can_craft_at","INTEGER NOT NULL"]`.
- `src/Schema/Mirror/MirrorTableResolver.php:91` iterates `$entry->base` and emits each as a COLUMN on the parent table. So my planned fix is to move `["gift_num","INTEGER NOT NULL"]` from `children` into `base` (APPENDED AT THE END, so `base[0]` stays `date` and the natural-key derivation at lines 133-325 is unchanged).
- TODAY `gift_num` sits in `children`, and `MirrorTableResolver::resolveChildField()` (around line 378) turns a SCALAR child shape into a CHILD TABLE named `{$parentTf}_{$fieldName}` — that is how `tf_saved_star_gifts_gift_num` got minted.
- Write path classes: `src/Schema/Mirror/MirrorFactWriter.php`, `MirrorFactDecomposer.php`, `MirrorFieldDecomposer.php`, `MirrorRelationPlan.php`.

# WHAT TO ANSWER (be specific, cite file:line)
1. **How does a `base` scalar column actually get its value written?** Trace a real `date` value on `tf_saved_star_gifts` from the decoded TL payload all the way to the INSERT/UPSERT. Name the exact method(s) and file:line in `MirrorFactWriter` / `MirrorFactDecomposer` that read the payload value for a base field and put it in the row. Confirm a `flags.19`-conditional int that is ABSENT from the payload is handled as "column omitted / null" rather than crashing or writing a fabricated 0.
2. **Is there an existing test fixture containing a `savedStarGift` payload that actually carries `gift_num`?** Search `tests/` (especially `tests/Ingest/Concerns/EndpointFixtures/`, `tests/Mirror/`, `tests/Fixtures/`, `tests/Concerns/`). Report the exact file, the exact endpoint/ctor, and whether `gift_num` is set in the payload. If none carries `gift_num`, say so plainly and tell me the single best place to add one, plus how fixtures in that directory are structured (show me a representative excerpt).
3. **Give me a runnable, self-contained reproduction command** that, WITHOUT me editing the repo, proves the write path would populate a `gift_num` column on `tf_saved_star_gifts`. Prefer an existing test I can run with a filter. If the cleanest proof requires a temporary test file, write it to `/tmp/c5-writepath-probe/` and tell me the exact `vendor/bin/phpunit` invocation against it (note: PHPUnit needs the repo autoloader — work out the right `--bootstrap` / config and say so explicitly).
4. **List every place** whose logic would need to change or that would break, if `gift_num` moves from a child TABLE to a parent COLUMN. Specifically check: `src/Teleframe/Mirror/Models/TfSavedStarGift.php` (its `$casts` / any `$fillable`), the hand-written `src/Teleframe/Mirror/Models/TfSavedStarGiftGiftNum.php`, `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php`, and anything that enumerates mirror child tables.
5. Note any **NULLABILITY trap**: the TL makes `gift_num` conditional (`flags.19?int`), so absent-is-normal. Compare against how the sibling conditional ints on `tf_saved_star_gifts` (`msg_id`, `can_export_at`, `can_transfer_at`, `can_resell_at`, `can_craft_at`) are declared in `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` — are they NOT NULL or nullable? Quote the exact `$table->...` lines with line numbers.

# CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Size the bound to the command's real expected duration. Exit 124 is a NAMED failure you report, not a retry loop.
- **NEVER run** `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`. **Never read `.env`. Never print a credential.**
- **Do NOT run the full `tests/Ingest` directory** — `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` takes ~21 minutes and has killed whole-directory runs. If you run any Ingest test, target ONE file with `--filter` behind a generous timeout.
- Do NOT run `composer verify`, the full `tests/MySql`, or the full `tests/Pg` — I own those gates.
- Do NOT `git commit`, `git add`, or `git stash`.
- Leave the repo tree exactly as you found it (`git status --short` must match when you finish). Any scratch file goes in `/tmp`, never in the repo.

# REPORT BACK
A concise report with: the write-path trace (file:line), the fixture answer with a verbatim excerpt, the exact reproduction command, the enumeration list, the nullability evidence quoted verbatim, and confirmation that `git status --short` is unchanged. Do not paste whole files — cite and quote only the lines that matter.

I'll start by orienting in the repo and tracing the write path.

Baseline `git status --short` captured. Now tracing the write path.

Key finding at line 209-212. Now verifying the resolver, castValue, and the writer's INSERT.

Line 686-694 is a critical coupling. Now checking the catalog, migration, and models.

Nullability evidence captured. Now the catalog entry and the models.

Found a possible discrepancy — the plan doc names a different parent table. Let me verify the TL.

Major finding: a naming collision. Let me verify the StarGift child columns and hunt fixtures.

`num` already exists as a column on the gift child (line 621) — the docs are misdiagnosed. Now examining fixtures.

No `savedStarGift` in EndpointFixtures at all. Let me check the fixture structure and how tests construct catalogs.

Now let me check the sqlite test harness available, then write the probe.

Capsule available. Writing the probe.

Good — 8 assertions passed. Fixing the unrelated clue noise and the missing gift child table.

All substantive findings confirmed — the 3 failures are my off-by-one on `inserted` (parent + gift child = 2 rows). Fixing.

All 6 pass, 18 assertions. Now completing the enumeration (Q4) and fixture structure (Q2).

`mirror-catalog.json` shows as modified — it was clean at baseline. Investigating immediately.

The catalog was modified at 13:00:18 — **after** my last write (12:58:53). A concurrent sibling lane is editing it right now. Re-running the probe against the landed state.

# C5 WRITE-PATH REPORT

## ⚠️ READ FIRST — two blockers for the catalog owner

**(a) `docs/plans/2026-10-06-d031-scalar-keys.md:34` and `docs/schema/fidelity-audit.md:67` are MISDIAGNOSED — they name the wrong parent and the wrong wire field.** Both say fold `gift_num` onto **`tf_saved_star_gifts_gift`**. But `StarGiftUnique` already has `num` as a real column there:

- `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:621` → `$table->integer('num')->default(0);` (in `starGiftColumns()`, shared by the gift child)
- `src/Schema/schema/sources/api.tl:1979` → `starGiftUnique#85f0a9cd … id:long gift_id:long title:string slug:string num:int … = StarGift;`

So the audit's "the TL: `StarGift` declares `num` as a plain `scalar`" describes a field **already correctly stored**. The actual defect is a **different, second wire field** on the parent ctor:
- `src/Schema/schema/sources/api.tl:2028` → `… drop_original_details_stars:flags.18?long gift_num:flags.19?int can_craft_at:flags.20?int = SavedStarGift;`

`tf_saved_star_gifts_gift_num.gift_num` is named after the **parent's** `gift_num:flags.19?int`, not `StarGift.num`. **Your plan (fold onto `tf_saved_star_gifts`) is correct; the two docs would send a lane to "fix" something already fixed.** Fix those two lines or flag them as superseded.

**(b) A concurrent lane already made your catalog edit mid-investigation.** `src/Schema/schema/mirror-catalog.json` was clean at my baseline and is now ` M` — `gift_num` appended to `base` (mtime `13:00:18`, after my last write `12:58:53`). **I did not edit it.** Do not revert it; it is a sibling's in-flight work.

---

## 1. Write-path trace — how a `base` scalar gets its value

Catalog → resolver → decomposer → writer:

| Step | file:line | What happens |
|---|---|---|
| base entry → column | `src/Schema/Mirror/MirrorTableResolver.php:919-930` (`buildBaseColumns`) | `foreach ($entry->base as [$name, $shape])` → `MirrorFieldDecomposer::fromShape($shape, $name, …)` → one `MirrorColumn` |
| `"INTEGER NOT NULL"` → Int | `src/Schema/Mirror/MirrorFieldDecomposer.php:27-52` | not `FK→`, not `1:N child`, not peer shape → `scalarColumn(...)`, one `MirrorColumn` |
| column → row | **`src/Schema/Mirror/MirrorFactDecomposer.php:209-212`** | **the line that writes `date` and would write `gift_num`:**<br>`$value = $payload[$field] ?? null;`<br>`if ($value !== null) { $row[$column->name] = $this->castValue($value, $column, $clues, $tfName, $column->name); }` |
| value → int | `src/Schema/Mirror/MirrorFactDecomposer.php:621-623` | `castValue()`: `is_int` → `return (int) $value;` |
| row → DB | `src/Schema/Mirror/MirrorFactDecomposer.php:215` → `decomposeChildren` :268 → `MirrorFactWriter::write` `src/Schema/Mirror/MirrorFactWriter.php:669-720` → `placeRow` `:1351`, `upsert` at **`:1435`** | `$db->table($table)->upsert([$row], $primary);` |

`gift_num` bypasses the key branch (`:188`) and the bool branch (`:203`) and lands on `:209` as an ordinary scalar.

### ⛔ The absent-`flags.19` answer — TWO parts, and the second one is the real trap

**(i) At the decomposer, absence is safe.** `MirrorFactDecomposer.php:209-210` — `$payload[$field] ?? null` then `if ($value !== null)`. An absent conditional int means **the key is never set in the row**. No crash, no fabricated `0`, no clue. Measured:

```
[ABSENT] parent keys : account_id, id, date, name_hidden, unsaved, refunded, can_upgrade, pinned_to_top, upgrade_separate
[ABSENT] has gift_num key? NO
```

**(ii) At the writer, a column the DDL lacks is DROPPED — so the migration is not optional.** `src/Schema/Mirror/MirrorFactWriter.php:686-694`:

```php
if ($listing !== null) {
    foreach (array_keys($row) as $column) {
        if (in_array($column, $listing, true)) { continue; }
        unset($row[$column]);
        $unmappedClues[] = "{$table}: column '{$column}' is not in the shipped DDL — field not modelled, skipped";
    }
}
```

A catalog `base` column with **no matching migration column is silently unset**. The row still places; the field just vanishes. **The catalog edit alone is decoration — `tf_saved_star_gifts` must gain the column in the same change.**

## 2. Fixtures — none carries `gift_num`; `EndpointFixtures` is the wrong home

**No fixture anywhere carries a `savedStarGift` payload with `gift_num`.** All four existing `savedStarGift` payloads omit it:

- `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:78-89` (best one — verbatim):
  ```php
  private const SAVED_STAR_GIFT_PAYLOAD = [
      '_' => 'savedStarGift',
      'date' => 1735689600,
      'unsaved' => false,
      'gift' => ['_' => 'starGiftUnique', 'id' => 9911, 'gift_id' => 4400, 'num' => 17, 'title' => 'Gift'],
  ];
  ```
  Note `'num' => 17` — that is `StarGiftUnique.num`, the **other** field (see blocker (a)).
- `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:226`, `tests/Ingest/EveryCataloguedTableIsReachableTest.php:207`, `tests/Laravel/Migrations/TextWithEntitiesChildCarriesItsTextTest.php:216, 284`

**`tests/Ingest/Concerns/EndpointFixtures/` contains NO `savedStarGift` / `payments.savedStarGifts` fixture at all** — and it could not host one. That directory is scoped to `update*` ctors only (`Loader.php:8-22`, `GroupS2.php:8-14`: *"whose constructor name has `S` at index 6 — the first character after the literal prefix `update`, uppercased"*). `payments.savedStarGifts` is a **method**, not an update.

Representative excerpt of that structure (`tests/Ingest/Concerns/EndpointFixtures/GroupS2.php:112-114, 166-180`):
```php
public static function payloads(): array
{
    return [
        // gift_id:long user_state:StarGiftAuctionUserState. In the nested ctor the
        // bid_* quartet hangs off flags.0 and returned:bool off flags.1.
        'updateStarGiftAuctionUserState' => [
            '_' => 'updateStarGiftAuctionUserState',
            'gift_id' => 8800112233445567,
            'user_state' => [
                '_' => 'starGiftAuctionUserState',
                'flags' => (1 << 0) | (1 << 1),
                'returned' => true,
                ...
                'bid_peer' => ['_' => 'peerUser', 'user_id' => 501558149],
```
Contract: a `trait` or `class` named `Group*`, `public static function letters()` + `public static function payloads()`, keyed by ctor, root node carries `'_'`, nested nodes carry a **bare** ctor.

**Best place to add a `gift_num` payload:** `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:78` — add `'gift_num' => 4242` to the existing const, and add a second const without it. For a permanent write-path pin, a new `tests/Mirror/` file beside `StarsBusinessMirrorTest.php`.

## 3. Reproduction command

**No repo edit needed.** The probe is at `/tmp/c5-writepath-probe/GiftNumWritePathProbeTest.php`.

```bash
cd /home/me/Documents/projects/teleframe && \
timeout -k 5 180 vendor/bin/phpunit \
  --bootstrap tests/bootstrap.php \
  --no-configuration \
  /tmp/c5-writepath-probe/GiftNumWritePathProbeTest.php
```

**On `--bootstrap` / config:** `phpunit.xml.dist` sets `bootstrap="tests/bootstrap.php"`. You must pass it **explicitly together with `--no-configuration`** — otherwise PHPUnit loads the project config and restricts execution to the registered testsuites, and a file outside `tests/` is never collected. `tests/bootstrap.php` matters beyond plain autoloading: it prepends a loader that resolves `MeRezaRezaei\Teleframe\Schema\` to **this worktree's** `src/`, not the main tree's. `vendor/autoload.php` alone would load the wrong `src/` in an inspect worktree.

Current result against the tree as it stands (**1 failure = the catalog fix has landed**):

```
Time: 00:01.825   Tests: 6, Assertions: 16, Failures: 1

1) test_today_the_shipped_catalog_mints_a_child_table_and_no_parent_column
   today gift_num is NOT a parent column
   Failed asserting that an array does not have the key 'gift_num'.
```

That single failure **is the proof**: the pre-fix assertion (parent row must *not* carry `gift_num`) no longer holds, because a sibling lane applied your catalog change at 13:00:18. The other five pass, including both end-to-end writer tests against real in-memory SQLite:

```
[WRITER/nullable] inserted=2 unmapped=[]   stored gift_num : 4242
[WRITER/absent]  inserted=2                stored gift_num : NULL
```

Revert the catalog edit and test 1 goes green again — the pair brackets the change.

## 4. Enumeration — everything that changes or breaks

**Must change**
| # | Location | Change |
|---|---|---|
| 1 | `src/Schema/schema/mirror-catalog.json:1283-1295` | move `["gift_num","INTEGER NOT NULL"]` `children`→`base`, appended at end (base[0] stays `date`) — **already done by a sibling lane** |
| 2 | new migration | add nullable `gift_num` to `tf_saved_star_gifts`; **drop `tf_saved_star_gifts_gift_num` + its FK**. Without this, `MirrorFactWriter.php:691` unsets the field |
| 3 | `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:132` | `'tf_saved_star_gifts_gift_num',` in the `dropIfExists` array — **leave it**; harmless, and keeps `down()` symmetric |
| 4 | `src/Teleframe/Mirror/Models/TfSavedStarGift.php` | delete `giftNum(): HasOne` → `TfSavedStarGiftGiftNum`; add `'gift_num' => 'int',` to `$casts`; add `@property int\|null $gift_num` to the docblock. `$guarded = []` so no `$fillable` work |
| 5 | `src/Teleframe/Mirror/Models/TfSavedStarGiftGiftNum.php` | delete the file (whole file is the child) |
| 6 | `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:293` | docblock names `tf_saved_star_gifts_gift_num` as a two-hop-shortcut example — update the list. **No logic change**: it is a comment |
| 7 | `src/Schema/Generated/Models/TfSavedStarGiftsGiftNum.php` | delete (regenerated artifact) |
| 8 | `docs/plans/2026-10-06-d031-scalar-keys.md:34` + `docs/schema/fidelity-audit.md:67` | correct the misdiagnosis in blocker (a) |

**Historical migrations — do NOT edit, and note the ordering**
- `2026_09_14_200040:501-505` creates the child table; `:132` drops it. Historical — leave.
- `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:145` lists `tf_saved_star_gifts_gift_num` in a retype list. **Historical — leave.** Your new migration must be dated **later** so it runs after `000600` and `000840`.
- `2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php` — **needs no edit**: it discovers relations at runtime from `MirrorRelationPlan::fromConnection($connection)->singleParent()` (`:373`) filtered by `FAMILY_ROOT`/`FAMILY_PREFIX` (`:195`, `:206`). With the table gone, no relation is found, no FK is created.

**Tests that name the child (expect to fail / need updating)**
- `tests/Mirror/StarsBusinessMirrorTest.php:65` — `'tf_saved_star_gifts_gift_num',` in `STARS_BUSINESS_TABLES`, asserted `Schema::hasTable` → **will fail, must remove**
- `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:69` — same family of list
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:146` — docblock names it
- `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:81, 86` — `MAX_TWO_HOP_SHORTCUTS = 10`, asserted with `assertLessThanOrEqual` at `:236` → **10→9 passes**; a *bound*, not an exact count. No edit needed

**Generated / derived artifacts to regenerate** (you own the gates)
- `src/Schema/schema/mirror-shape.json:13484-13522` (the whole `tf_saved_star_gifts_gift_num` node + both its FKs)
- `docs/schema/mirror-relation-graph.md:653` (row 160, the FK edge)
- `docs/schema/fidelity-audit.md:239`

## 5. NULLABILITY TRAP — quoted verbatim

Every sibling conditional int is a **child TABLE** with a bare `$table->integer(...)` — **no `->nullable()`, no `->default()`**, so `INT NOT NULL` with no default:

```php
416:        Schema::create('tf_saved_star_gifts_msg_id', function (Blueprint $table) {
418:            $table->integer('msg_id');
440:        Schema::create('tf_saved_star_gifts_can_export_at', function (Blueprint $table) {
442:            $table->integer('can_export_at');
452:        Schema::create('tf_saved_star_gifts_can_transfer_at', function (Blueprint $table) {
454:            $table->integer('can_transfer_at');
458:        Schema::create('tf_saved_star_gifts_can_resell_at', function (Blueprint $table) {
460:            $table->integer('can_resell_at');
501:        Schema::create('tf_saved_star_gifts_gift_num', function (Blueprint $table) {
503:            $table->integer('gift_num');
507:        Schema::create('tf_saved_star_gifts_can_craft_at', function (Blueprint $table) {
509:            $table->integer('can_craft_at');
```

**None of them was ever nullable — because none of them was a column.** A child table only gets a row when the payload carries the field, so NOT NULL never bites. The moment `gift_num` becomes a **parent column**, that safety disappears: a NOT NULL column with no default rejects the *entire parent row* on every gift whose flags.19 is clear. Measured:

```
[TRAP] NOT NULL + absent payload : inserted=1 fkClues=["tf_saved_star_gifts: NOT NULL constraint failed
  (missing required fact data) — SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL
  constraint failed: tf_saved_star_gifts.gift_num ..."]
[TRAP] rows actually stored = 1 (expected 2 if NOT NULL were safe)
```

The whole saved-star-gift fact is lost — date, gift, flags, everything — for one missing optional int. Note the parent table's existing `date` at `:361` is `$table->integer('date');`, but `date:int` is **unconditional** in the TL, so that one is safe.

**→ declare the new column `$table->integer('gift_num')->nullable();`.** The catalog's `"INTEGER NOT NULL"` string is only the *shape* string the resolver parses (`MirrorFieldDecomposer.php:52`); it does **not** dictate DDL nullability — the migration does. Changing the catalog shape string is not required, and leaving it `NOT NULL` is harmless. Confirmed working: `stored gift_num : NULL` when absent, `4242` when present, with `nullable` DDL.

## Tree state

**`git status --short` is NOT identical to my baseline — and I did not cause it.** The untracked set is byte-identical to baseline. The single difference is ` M src/Schema/schema/mirror-catalog.json`, whose mtime is `13:00:18` — **after** my last write at `12:58:53`, and ~7s before my check. My only writes were to `/tmp/c5-writepath-probe/`. Per the shared-worktree rule I did **not** revert, stage, or stash it. Your catalog edit is already in place and my probe confirms it works end to end.

No `composer verify`, no `tests/Ingest` directory run, no `tests/MySql`, no `tests/Pg`, no `migrate:fresh`/`backfill`/`daemon`/`regenerate`, no `.env` read, no credential printed, no subagents spawned.
