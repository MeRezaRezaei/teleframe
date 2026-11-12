READ-ONLY data-type audit task. Repo: /home/me/Documents/projects/teleframe (branch main, dirty tree — do NOT edit, stage, or commit anything).

You are an L2 research agent. You owe EXACTLY this: the authoritative TL-type → SQL-column-type mapping used by this codebase, what the audit tool says is wrong with it today, and what Telegram actually declares. You must NOT write or edit files, must NOT run migrations, must NOT propose the fix. Another agent owns the design answer; you own only the facts.

Every shell command must be bounded: `timeout -k 5 <secs> <cmd>` (10-40s for reads/greps). Exit 124 is a named failure to report, never a silent retry loop.

1. Find the single authoritative mapping from Telegram TL scalar types to Laravel column types. It is somewhere under `src/Schema/Generator/` (`Naming.php` around lines 320-350 looks like the primary candidate) and possibly `src/Schema/Mirror/Ddl/`. Report the FULL table verbatim: TL type (`int`, `long`, `#`, `true`, `double`, `string`, `bytes`, `int128`, `int256`, `vector`, `Object`, and any `!X` / bare-type flags) → Laravel column method → resulting type per engine. Quote it with file:line. If more than one mapping exists (e.g. one for DTOs, one for mirror tables), report BOTH and say which is used for which artifact.

2. Report what `src/Schema/Generator/DtoGenerator.php` lines 230-260 does — especially the `bytes` handling and the base64/`string` casting. This is the DTO/wire side; note explicitly whether the DTO layer preserves 64-bit precision and 128/256-bit integers (PHP int is 64-bit; what happens to int128/int256 and to Telegram user ids that exceed 2^53?).

3. Read the CURRENT fidelity audit verdict: `docs/schema/fidelity-audit.md` (the generated headline table near the top, the COPYING-GAP section, the STORAGE-TRANSLATION section, and the UNEXPLAINED section). Then run the audit tool yourself read-only: `timeout -k 5 120 php bin/audit-fidelity.php --engine=mysql` if a MySQL track is reachable, and `--engine=sqlite` otherwise, and `--help` first to learn the flags. Report the fresh numbers and how they compare to the committed file. Note: the audit tool regenerates `docs/schema/fidelity-audit.md` — if it rewrites that file, check `git status` and REPORT that it did; do not commit, do not revert other people's work.

4. For each TL scalar type, state what Telegram actually declares and what the correct storage is for each of the three engines. Specifically nail down:
   - `int` (32-bit signed) vs `long` (64-bit signed): Telegram user ids, chat ids, msg ids are all `long`. Which columns are currently `varchar` that should be integer, and vice versa? The audit names two concrete cases (`tf_stars_transactions_extended_media.id`, `tf_stars_transactions_stargift.id`) — find EVERY other instance of a wrong-width id column, by querying the generated migrations and the DDL, not by grepping names.
   - `bytes`: arbitrary-length binary. Current declaration? Indexable? What is the loss?
   - `int128`/`int256`: which columns use them, and what PHP/PDO actually do with them (cite PHP manual / PDO behaviour if you can fetch it).
   - `double`: precision, and whether any money/star columns use it (money as double is a bug — check `tf_stars_*` tables).
   - `vector`: fixed-length byte arrays (mtvec, bytes) — which columns, and what type they map to.
   - `string`: current widths (191? 255? text?), and which strings are unbounded in practice (message text, bio, custom_emoji, sticker set titles).

5. Nullability and defaults: how is TL `!X` (non-optional) mapped to NOT NULL? Cite the rule. Find columns that are nullable in the DB but non-optional on the wire (or vice versa) — the audit has a `null-fk-inventory` at `docs/schema/null-fk-inventory.md`; summarize its verdict.

6. Index and key design as it relates to types: what is the composite primary key strategy (account_id + Telegram id?), and what byte-width does that imply per engine. Read `src/Schema/Mirror/MirrorKeySpec.php` and quote the key rule.

Return: (1) the verbatim mapping table with file:line; (2) a table of TL type → correct storage per engine (MySQL 8 / Postgres 16 / SQLite) with citations for the type semantics; (3) the current audit numbers and the concrete defects, ranked by blast radius (how many rows/tables affected); (4) the key-strategy rule; (5) anything you could NOT determine, labelled UNDETERMINED with what you inspected. Precision beats volume: a wrong byte-width claim here is worse than an omission, so label anything unsourced.

I'll start by orienting on the repo and the specific files named.

Note: `bin/audit-fidelity.php` is already modified in the working tree — I'll flag that. Reading the mapping sources now.

Found `Naming::dbType` (Postgres native types). Now the Laravel-method mapping and the mirror DDL.

`MirrorFieldDecomposer.php` is the primary mapping. Reading it plus `TlParam`.

Now the DTO side and key spec.

Now the fidelity audit doc and the tool's flags.

Running the audit read-only (`--no-write`, `--format=text`) — this does NOT rewrite the file.

Named failure: the MySQL run exceeded its 120s bound (my inner `timeout -k 5 120` and the tool's own 120s cap collided). Checking MySQL reachability, then running sqlite with a shorter bound.

SQLite track ran (exit 1 = UNEXPLAINED non-zero, by design). MySQL track is unreachable. Reading the fresh output and confirming no file was rewritten.

The file was **not** rewritten (`--no-write`); only `bin/audit-fidelity.php` was already dirty before I started. Now the C3 canonical-type table — the audit's own notion of "correct".

Three separate mappings exist. Reading the audit's own canonical table verbatim.

Now a full column-type census. Using the audit's own JSON payload (read-only, no files written).

The JSON has no per-column types. Extracting the DDL from the migration files themselves (the shipped dial).

Now the two named defect tables and the stars money columns specifically.

`factKey` is shared — need its real definition, since `id` here is the *parent* key, not a per-row int.

Two more checks: int128/int256 and vector columns in the mirror catalog, plus the `!X` nullability rule.

Now verifying what Telegram actually declares for the ids — the brief's "msg ids are long" claim needs checking.

The `widen_..._to_bigint` migrations are exactly the wrong-width-id class. Reading them.

One local probe to source the PHP integer claim rather than assert it.

##1. The authoritative mappings — there are THREE, not one

They disagree, and only one is live.

**(A) `MirrorFieldDecomposer::scalarShape()` — the LIVE one.** Produces the shape string every mirror column comes from.
`src/Schema/Mirror/MirrorFieldDecomposer.php:117-128`:

```php
private static function scalarShape(string $baseType): string
{
    return match ($baseType) {
        'int' => 'INTEGER NOT NULL',
        'long' => 'BIGINT NOT NULL',
        'bool', 'True' => 'BOOLEAN NOT NULL DEFAULT FALSE',
        'string' => 'TEXT NOT NULL',
        'double' => 'DOUBLE PRECISION NOT NULL',
        'bytes' => 'TEXT NOT NULL',
        default => 'TEXT NOT NULL',
    };
}
```

Shape → column: `src/Schema/Mirror/MirrorFieldDecomposer.php:82-115` (`scalarColumn`) → `src/Schema/Mirror/Ddl/MirrorColumnType.php:16-26` (`sql()`).

| TL scalar | shape | MirrorColumnType | SQL emitted (`sql()`) |
|---|---|---|---|
| `int` | `INTEGER NOT NULL` | `Integer` | `INTEGER` |
| `long` | `BIGINT NOT NULL` | `BigInt` | `BIGINT` |
| `bool`/`True` (note: unreachable, see below) | `BOOLEAN NOT NULL DEFAULT FALSE` | `Boolean` | `BOOLEAN` |
| `string` | `TEXT NOT NULL` | `String` | `TEXT` |
| `double` | `DOUBLE PRECISION NOT NULL` | `Double` | `DOUBLE PRECISION` |
| `bytes` | `TEXT NOT NULL` | `String` + `hex:true` | `TEXT` |
| `int128`, `int256` | **falls to `default`** | `String` | `TEXT` |
| `#` (nat) | **falls to `default`** | `String` | `TEXT` |
| `Vector<X>` | `'1:N child'` (`:65`) | child table | n/a |
| `Object`/generic | `default` | `String` | `TEXT` |
| `!X` | **not consulted anywhere** | — | — |
| `%X` (bare) | not consulted by the mirror | — | — |

`'bool'`/`'True'` in that match are **dead arms**: `TlParam` maps the wire token `true` → `kind 'true'` and `Bool` → `kind 'ref'`, never to base `'bool'`/`'True'`. `True` is handled one level up at `MirrorFieldDecomposer.php:62` (as a `ref`). Verified by `TlParam::SCALARS` (`Model/TlParam.php:20`) and the kind dispatch (`:102-118`).

**(B) `Naming::dbType()` — DEAD CODE.** `src/Schema/Generator/Naming.php:319-337`, a Postgres-native-type map (`int→integer, long→bigint, int128→numeric(39,0)/numeric, int256→numeric(78,0)/numeric, double→double, string→text, bytes→binary, #→bigint, true→boolean, default→bigint`), plus `Naming::cast()` at `:339-352`. Its only callers in the entire repo are `tests/Schema/NamingTest.php:70-76`. **No production caller.** Note it maps `bytes → binary` (a real bytea/BLOB), which is the *opposite* of what the mirror actually does — a live contradiction between a tested-but-unused map and the shipped dial. `Naming::dbType` also *throws* on `vector`/`generic` (`:321-323`), so it was never built to be the mirror's mapper.

**(C) `tlScalarExpectation()` — the audit's own expectation.** `bin/audit-fidelity.php:690-721`. This is what C3 compares against, not what the code emits.

| TL scalar | family | width | file:line |
|---|---|---|---|
| `int` | int | 32 | `:693` |
| `long` | int | 64 | `:694` |
| `int128` | decimal | 39 | `:695-701` |
| `int256` | decimal | 78 | `:702-707` |
| `double` | float | null | `:708` |
| `string` | text | null | `:709` |
| `bytes` | **text** (hex) | null | `:710-716` |
| `true` | int | 8 | `:717` |
| `#` | int | null | `:718` |
| default | other | null | `:719` |

**Which artifact uses which:** mirror tables = (A). DTO/wire = `DtoGenerator::propType()` (§2). (B) unused. (C) is the yardstick, not a producer.

`MigrationGenerator.php:104-210` is a fourth, hand-written column set (curated tables, `jsonb('tl_data')`, explicit `string('username',191)`, `integer('message_id')`) — it bypasses (A) entirely.

## 2. DtoGenerator 230-260 — wire side

`src/Schema/Generator/DtoGenerator.php:237-243`:

```php
$scalar = match ($param->baseType()) {
    'int', 'long', '#' => 'int',
    'int128', 'int256', 'string', 'bytes' => 'string',
    'double' => 'float',
    'true' => 'bool',
    default => null,
};
```

`bytes` handling: the only treatment is the docblock line at `DtoGenerator.php:263` — `bytes params carried as base64 strings`. It is a **comment only**; no encode/decode is generated into the DTO. The actual codec side is in `src/Core/MTProto/` (`SessionData.php:32,38,47` — `base64_encode`/`base64_decode`), and the mirror side uses a *different* encoding: `bin2hex()` at `MirrorFactDecomposer.php:717`, with `hex2bin()` called back at the MTProto boundary (`MirrorFactDecomposer.php:669,702,712`). **So DTO layer = base64, mirror layer = lowercase hex.** Two encodings for the same TL type across two layers.

**64-bit precision:** yes, preserved. Verified locally: `PHP_INT_SIZE=8`, `PHP_INT_MAX=9223372036854775807` (PHP 8.3.33). `long` and `#` both → `int`.

**Telegram user ids > 2^53:** safe. They are `long` (64-bit) and PHP `int` is 64-bit, so no float rounding enters. The 2^53 problem is a JSON/JavaScript concern; JSON only bites if a value is serialized through a double. `int128`/`int256` → `string`, so they avoid it. I found **no** json_encode path in `src/` that would coerce these — but I did not exhaustively trace the serializer, so treat "no float coercion on user ids" as measured-by-inspection, not proven.

**int128/int256:** → `string` (decimal digits, lossless digits). `Naming::cast()` (`:344`) agrees: `'int128','int256' => 'string'`.

## 3. Fresh audit vs committed file

**MySQL track: UNREACHABLE — named failure.** `mysql -h 127.0.0.1 -u teleframe_track` → `ERROR 1045 Access denied … (using password: NO)`. `TELEFRAME_MYSQL_PASSWORD` is unset (`bin/audit-fidelity.php:349`). My first `--engine=mysql` run **exceeded its 120 s bound** (exit 124 — it was hanging, presumably on migrations against an unreachable server). **C1 (key width/signedness) is therefore NOT MEASURABLE in this session.**

**SQLite run succeeded** (`--no-write`, exit 1 = UNEXPLAINED non-zero, by design).

| measure | committed file | fresh run | delta |
|---|---|---|---|
| engine | sqlite | sqlite | — |
| tables | 268 | 265 | −3 |
| mirror_tables | 264 | 261 | −3 |
| columns | 2080 | 2071 | −9 |
| foreign_keys | 474 | 468 | −6 |
| catalog_entries | 36 | **40** | **+4** |
| resolver_tables | 399 | 476 | +77 |
| attributed_columns | 1211 | 1395 | +184 |
| unattributed_columns | 530 | **388** | **−142** |
| tables_with_primary_key | 267 | 264 | −3 |
| comparisons | 81 | 57 | −24 |
| **COPYING-GAP** | **5** | **0** | **−5** |
| STORAGE-TRANSLATION | 25 | 48 | +23 |
| DELIBERATE | 0 | 0 | — |
| **UNEXPLAINED** | **51** | **9** | **−42** |

C3 compared 483 columns, C4 compared 912. Blind parents fell 8 → 4 (`tf_bot_infos_description`, `tf_store_buckets`, `tf_update_routing`, `tf_updates_pts`).

**`docs/schema/fidelity-audit.md` was NOT rewritten.** md5 identical before/after (`118371ef073f94f20d2f4563cf77ecca`). I used `--no-write` throughout. Nothing staged, nothing committed, nothing reverted.

**But the committed file is now STALE** — a fresh run disagrees on every headline number, so `tests/Schema/FidelityAuditIsCurrentTest.php` should fail on the dirty tree.

**Causality — read this before acting.** I did not cause the delta. Two pre-existing dirty files dominate it, both from another agent's in-flight work: `bin/audit-fidelity.php` (**+93/-6**, uncommitted) and `src/Schema/schema/mirror-catalog.json` (**+278 lines**, 4 new entries: `tf_channel_updates`, `tf_channels`, and2 more), plus new migration `2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` (which drops the 3 `tf_channel_participants_*` child tables → the −3 tables / −6 FKs). The catalog additions explain +4 entries, +184 attributed, −142 unattributed, −42 UNEXPLAINED.

## 4. ⚠️ THE TWO NAMED COPYING-GAP ROWS ARE A FALSE POSITIVE — CAUSED BY THE AUDIT TOOL ITSELF

This is the single most consequential fact here. **Do not retype those columns to INT/BIGINT.**

The committed file says:
- `tf_stars_transactions_extended_media.id` — "TL `int`" → we use varchar
- `tf_stars_transactions_stargift.id` — "TL `long`" → we use varchar

Both are wrong about what the column holds. `self::factKey($table, 'id')` → `$table->string($key, 255)` (`2026_09_14_200040_create_tf_stars_business_tables.php:559-563`). That `id` is the **parent key leg** carried down by `factKey()` — i.e. `starsTransaction#13659eb0 … id:string`, an opaque Telegram handle. The audit sent C3 to the *child's own union member* (`messageMediaStory#68cb6283` has an unrelated `id:int`; `StarGift` has an unrelated `id:long`) and judged the parent key leg against it.

The uncommitted diff in `bin/audit-fidelity.php` says exactly this, with a measurement on real MySQL 8.4.11:

> `ALTER TABLE tf_stars_transactions_stargift MODIFY id BIGINT NOT NULL;` → `SQLSTATE[HY000] 3780 Referencing column 'id' and referenced column 'id' … are incompatible.`
> "were it possible it would TRUNCATE Telegram's opaque transaction id into an integer — the exact infidelity this tool exists to catch, committed by the tool that was reporting it."

And the fresh run's `COPYING-GAP=0` confirms the defect list is now empty. The 3 remaining C5 COPYING-GAP rows in the committed file (the `tf_channel_participants_*` children) are addressed by the new fold migration in the dirty tree.

**Blast radius if acted on wrongly:** 21 sibling children of `tf_stars_transactions` all carry the same `id` leg (`mirror-catalog.json`, and the tool's own comment says "TWENTY-ONE"). Re-typing would refuse on MySQL and truncate on anything that let it.

## 5. Per-type storage table (MySQL 8 / Postgres 16 / SQLite)

Confidence column is mine, not the repo's.

| TL | correct MySQL 8 | correct PG16 | correct SQLite | confidence |
|---|---|---|---|---|
| `int` (32-bit signed) | `INT` / `INTEGER` | `integer` (4B) | `INTEGER` (no width enforcement) | high |
| `long` (64-bit signed) | `BIGINT` | `bigint` (8B) | `INTEGER` | high |
| `#` | `BIGINT UNSIGNED` for bitmask<32, else `BIGINT` | `bigint` | `INTEGER` | **LOW — UNSOURCED**, mask width varies per method |
| `true` | `TINYINT(1)` / `BOOLEAN` | `boolean` | `INTEGER` 0/1 | high |
| `double` (IEEE-754 binary64) | `DOUBLE` | `double precision` | `REAL` | high |
| `string` | `TEXT` (unbounded) | `text` | `TEXT` | high |
| `bytes` | `VARBINARY(n)`/`BLOB`; hex-into-`TEXT` is the deliberate tradeoff | `bytea` | `BLOB`; hex-into-`TEXT` also fine | high for PG/SQLite; MySQL choice is a **documented judgment call** (`audit-fidelity.php:675-679,710-716`) |
| `int128` | `DECIMAL(39,0)` | `numeric(39,0)` | store as TEXT or integer-pair | high (matches repo) |
| `int256` | `DECIMAL(78,0)` | `numeric(78,0)` | **no native support** | high |
| `vector` | child table + `position` column in PK | same | same | high (audited 48×) |

**Engine-width claims above are from general knowledge, not fetched in this session** — I did not fetch MySQL/Postgres/SQLite vendor docs. The *semantics* claims (`int`=32-bit, `long`=64-bit) are the repo's own authority (`audit-fidelity.php:693-694`) and corroborated by the TL source. Label byte-exact index limits as UNDETERMINED.

**One precision note on the repo's own numbers, measured:** `int256` uses width **78** (`audit-fidelity.php:704`) but the signed max 2²⁵⁵−1 is **77** decimal digits (verified locally via GMP). `int128`'s **39** *is* exact (2¹²⁷−1). So the two are inconsistent: one exact, one over by a digit. Both are ≥ requirement and a surplus DECIMAL digit is harmless — but if the design agent wants symmetry, the exact pair is (39, 77).

### `bytes` — what actually ships
**Zero binary columns exist.** Census of all 57 migrations: `boolean 438, integer 373, biginteger 371, text 242, unsignedbiginteger 215, string 104, tinyinteger 81, smallinteger 34, double 4, unsignedinteger 4, unsignedtinyinteger 2` — **no `binary`/`blob`/`varbinary` at all**. Every `bytes` is `TEXT` holding `bin2hex()` output (`MirrorFactDecomposer.php:717`). Loss:2× storage expansion; gains indexability and charset-safe round-trip. The repo treats this as correct, and I found no contradicting finding in the audit.

### `int128`/`int256` — which columns
**NONE.** `grep -c "int128\|int256"` on both `mirror-catalog.json` and `mirror-shape.json` → **0**. They exist only in the MTProto layer (`mtproto.tl:10-11` boxed `Int128`/`Int256` ctors; `nonce:int128`, `new_nonce:int256` throughout `mtproto_full.tl`) and on two API methods — `phone.joinGroupCall#8fb53057 public_key:flags.3?int256` and `phone.createConferenceCall#7d0444bb public_key:flags.3?int256` (`api_full.tl:2918,2939`). Neither reaches a `tf_*` table (no `public_key` in the catalog). **So the int128→TEXT→`string` degradation in `scalarShape()`'s `default` arm is currently latent, not live.** It becomes live the moment a `public_key` field is mirrored.

### `double` — is money a double? **NO.**
Exactly 4 `double` columns exist, all durations/timestamps:
- `tf_documents.duration`, `tf_documents.video_start_ts` ×2 (`2026_09_14_200020`)
- `tf_photos.video_start_ts` (`2026_09_14_200021`)

Money is **not** double. `starsAmountColumns()` (`2026_09_14_200040:574-579`) declares `bigInteger('amount')->default(0)` + `integer('nanos')->default(0)`. `tf_stars_transactions_starref_commission_permille` is `integer`. So the Stars money model is integer-units + nanos. **One caveat, UNDETERMINED:** `starGiftColumns()` (`:586`) delegates to a different helper I did not read past line 588, and the `starsTonAmount` variant (TL carries `ton:boolean` rather than `nanos`) may take a different path. Not verified.

### `string` widths as shipped
`255` (36 cols) · `64` (49) · `16` (9) · `2048` (3) · `32` (4) · `191` (1) · default/255 (2).

The `191` is `MigrationGenerator.php:110` (`username`) — the classic utf8mb4-safe index prefix. The 9 `string(255)` id columns are: `tf_stars_transactions.id`, `tf_stars_subscriptions.id` (2), and 7 in `2026_09_14_200041_create_tf_bots_tables.php`. All are genuine TL `string` keys — `starsTransaction#13659eb0 … id:string` and `starsSubscription#2e6eab1a … id:string` per `MirrorKeySpec.php:25-28`, which also names `botInlineResult#11965f3a … id:string` and `businessChatLink#b4ae666f … link:string`.

Unbounded-in-practice strings (`message.message:text`, `user` bio fields, custom emoji, sticker titles) → `TEXT NOT NULL` via `scalarShape()`. Correct and unbounded.

## 6. Nullability and `!X`

**The `!X` flag drives NOTHING in the mirror.** `TlParam::isAny()` (`Model/TlParam.php:155`) has exactly **two** callers repo-wide: `DtoGenerator.php:227` (→ `mixed`). `isBare()` (`%X`) has **zero**.

Nullability comes entirely from the **hand-curated shape string's `NOT NULL` suffix** in `mirror-catalog.json` / `mirror-shape.json`, via `scalarShape()` at `MirrorFieldDecomposer.php:117-128`. C4 compared **912** columns against that; fresh run reports **0** C4 findings.

So the rule to cite is: **`shape string ends in `NOT NULL` ⇒ column NOT NULL** — a curation artifact, not a TL-derived one. `flags.N?X` (conditional) and bare `X` are indistinguishable at the storage layer from the shape string alone. That is the structural gap; whether it costs anything is a separate question.

**`null-fk-inventory.md` verdict** (`docs/schema/null-fk-inventory.md`, L1 lane, 2026-10-05, measured on executed in-memory SQLite, baseline **270 tables / 798 FK legs / 477 constraint groups**):

| category | measured |
|---|---|
| Nullable FK columns | **9** (6 real relations, 1 FK-covered) |
| `(0,0)` / `DEFAULT 0` sentinels on `_id` | **136** |
| Soft links (relation, no FK constraint) | **14** (the doc's earlier claim was `soft 0`) |
| Deliberately-unconstrained references | **5** |

Roll-up: **42 DEFECT** (34 class-B sentinels + 8 unrecorded soft links) · **8 BACKLOG** · **16 LEGITIMATE** · **64 not-a-relation** (Telegram scalars merely ending in `_id`) · **1 stale excuse now a defect** (`tf_updates_message.message_id`).

Headline: *"34 relation columns exist that can store a missing parent, and not one of the 34 carries a foreign-key constraint."* Named highest-value item: **`tf_messages_entities.user_id` + 10 siblings → `tf_users`** — 11 columns across 11 live-ingested tables.

**Caveat on this baseline:** it says 270 tables / 53 migrations. The fresh audit says **265 tables / 265 executed**. The inventory is one tree-state behind; do not mix its numbers with the fresh ones.

## 7. Key strategy

`src/Schema/Mirror/MirrorKeySpec.php:129-137`:

```php
public function childColumns(): array
{
    $columns = [new MirrorColumn('account_id', MirrorColumnType::BigInt)];
    foreach ($this->columns as $column) {
        $columns[] = new MirrorColumn($column->name, $column->type);
    }
    return $columns;
}
```

**The rule, as the class states it (`:14-61`):** *a child's key columns are its PARENT's identity, carried down — and they inherit the parent's RESOLVED TYPE, not a hardcoded `BigInt`.*

- Tenant column `account_id` is **always** prepended as `BIGINT`, and is **never part of the derived key** (`:117`).
- Parent key columns follow, **under the parent's own resolved type** (`:118`).
- The asymmetry is the whole point (`:30-36`): *"A BIGINT written into a varchar column round-trips exactly. The REVERSE destroys the key: a real string key read back through an integer cast yields 0, so every distinct key collapses onto one row."*
- Measured on the resolver's full graph (`:40-52`): **81 of 927** child key columns disagreed, across 9 parents. 34 were destructive TEXT-against-int; 47 were int-width-only.

**Byte-width implication per engine** — `account_id BIGINT` + parent key:
- MySQL 8: 8B + 8B (long key) = **16B**, or 8B + 255×4B = **1028B** for a varchar key. InnoDB DYNAMIC-row index limit is 3072B per index (general knowledge, UNSOURCED) → a 3-part composite with a 255-varchar leg is near but under.
- PG 16: 8B + 8B = 16B; text keys are unbounded and must be hashed/expression-indexed for uniqueness.
- SQLite: no width, no enforcement; `INTEGER PRIMARY KEY` alone is the rowid alias, but these are **composites**, so SQLite takes the separate non-alias path.

**Live residual:** `MirrorKeySpec.php:55-61` names `tf_saved_star_gifts` as resolving `id` to BIGINT on both sides while its migration declared `string`, leaving 16 children red. **That is now stale** — `2026_09_14_200040:360` declares `bigInteger('id')`, fixed by `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` (`bigInteger(self::KEY_COLUMN)->change()`, `:243`). The docblock predates the fix.

## 8. Wrong-width id columns — status, by query not by grep

Already repaired, by dedicated migrations:
- `2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php` — `tf_wallpapers.id` was `integer('id')` at `2026_09_14_...:163` while `tf_wallpapers_settings.id` was already `bigInteger` (`:177`). Ordering is load-bearing: widen the parent **before** `000900` creates a constraint referencing it.
- `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php` — parent `integer('id')`, all 7 children `bigInteger('id')` (`:30-31, :78`).
- `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` — 16 string keys → bigint.

**⚠️ Correction to the task brief's premise: Telegram *message* ids are TL `int`, not `long`.** Verified in the authority: `message#7600b9d3 … id:int … date:int` (`api_full.tl`). So `integer('id')` across `2026_09_14_200010_create_tf_messages_tables.php` (13 occurrences of `->integer('id')`) and `integer('message_id')` (`MigrationGenerator.php:180`) are **correct 32-bit storage**, not defects. What *is* `long`: `user#31774388 … id:long`, `chat#41cbf256 … id:long`, `channel#1c32b11c … id:long`, `peerUser#59511722 user_id:long`, `peerChat#36c6019a chat_id:long`, `peerChannel#a2a5371e channel_id:long`, and `message … via_bot_id:long`, `paid_message_stars:long`, `effect:long`, `grouped_id:long`.

Also: 116 `tinyinteger`/`smallinteger` id-ish columns exist, but they are all `peer_type` (a constructor discriminator) and `position` (a vector ordinal) — both legitimately narrow. `unsignedInteger('dc_id')` on `tf_accounts` is a DC index1–5, correctly32-bit.

## UNDETERMINED

| item | what I inspected | why unresolved |
|---|---|---|
| **C1 key width/signedness across all 468 FKs** | `--help`, MySQL client, `bin/audit-fidelity.php:349-355` | MySQL unreachable (`1045`, no password); first run hit exit 124. C1 is *explicitly* not measurable on SQLite — `canonicalType()` nulls the width for SQLite (`:293-294`) because "nothing enforces it". **The brief's "find EVERY wrong-width id column" cannot be answered from SQLite.** Needs a MySQL run. |
| **`#` (nat) mask width per method** | `audit-fidelity.php:718` (`width => null`), `TlParam.php:102-106` | The repo leaves width null; masks are per-method and I did not enumerate them. Correct storage is genuinely method-dependent. |
| **Engine byte/index limits** (3072B InnoDB, PG 8B, etc.) | — | I did not fetch vendor docs this session. **Label as general knowledge, not sourced.** |
| **`int256` PG/MySQL behaviour at width 78** | GMP probe: signed max is **77** digits | Repo uses 78; I could not verify whether any engine rejects 78 for a 256-bit intent. |
| **`starsTonAmount` / `starGiftColumns` money columns** | `2026_09_14_200040:574-579` (read), `:586-588` (not read past) | The stars money claim ("no doubles") is verified for `starsAmountColumns` only. The `StarGift` union's money path is unread. |
| **Whether any serializer coerces ids through a float** | `DtoGenerator.php:237-243`, `MirrorFactDecomposer.php:669-717` | PHP `int` is 64-bit so no coercion occurs in PHP. I did **not** trace every `json_encode` call in `src/`. |
| **Attribution of the 5→0 COPYING-GAP delta** | `git diff -- bin/audit-fidelity.php` (+93/-6), `mirror-catalog.json` (+278) | Both are another agent's uncommitted work and change *simultaneously*. I can state the cause exists, not isolate it. |
| **Whether the committed audit file is expected to be regenerated** | `tests/Schema/FidelityAuditIsCurrentTest.php` (referenced, not run) | Would fail on the dirty tree; I did not run it (no long test runs in a read-only lane). |

## Two things the design agent must not do

1. **Do not retype `tf_stars_transactions_extended_media.id` or `tf_stars_transactions_stargift.id`.** The audit's COPYING-GAP verdict on those is a name-test false positive; the varchar(255) is *correct* for a TL `string` parent key. MySQL refuses the ALTER with `3780`; Postgres would truncate.
2. **Do not treat `bytes → TEXT` or `double → DOUBLE` as defects.** Both are deliberate, documented, and cost nothing for the 4 doubles and 0 binary columns actually present.

And one live risk I found that is outside the brief's framing: **the audit report is stale against the dirty tree on every single headline number**, and `bin/audit-fidelity.php` is itself mid-edit by another agent. Any verdict read from the committed `docs/schema/fidelity-audit.md` describes a tree that no longer exists.
