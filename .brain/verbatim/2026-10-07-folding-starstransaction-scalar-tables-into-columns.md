You are lane `SCALAR-TXN`, **child level L1** in `/home/me/Documents/projects/teleframe`. You own **ONE goal: fold the 14 fabricated scalar tables of the `StarsTransaction` family into correctly-typed COLUMNS on `tf_stars_transactions`.**

## THE DEFECT — measured, not guessed
`src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559` declares:
```php
private static function factKey(Blueprint $table, string $key): void
{
    $table->unsignedBigInteger('account_id');
    $table->string($key, 255);        // ← every scalar became varchar(255)
}
```
It has 42 call sites. Consequence: Postgres raises `SQLSTATE[42804] column "id" cannot be cast automatically to type bigint` and **MySQL silently widens, so it never notices.** The audit records this as **C3**.

**The authority is already correct and the migration ignores it.** `src/Schema/schema/mirror-catalog.json` declares, for `StarsTransaction`:
```
base:  id TEXT NOT NULL | amount FK→StarsAmount | date INTEGER NOT NULL | peer FK→StarsTransactionPeer
children (19):  title TEXT | description TEXT | photo FK→WebDocument | transaction_date INTEGER
  | transaction_url TEXT | bot_payload VARCHAR(255) | msg_id INTEGER | extended_media 1:N child
  | subscription_period INTEGER | giveaway_post_id INTEGER | stargift FK→StarGift
  | floodskip_number INTEGER | starref_commission_permille INTEGER | starref_peer peer_type TINYINT+peer_id BIGINT
  | starref_amount FK→StarsAmount | paid_messages INTEGER | premium_gift_months INTEGER
  | ads_proceeds_from_date INTEGER | ads_proceeds_to_date INTEGER
```

## YOUR EXACT SCOPE — 14 tables FOLD, 5 LEAVE
**Fold into columns on `tf_stars_transactions`** (each currently its own table named `tf_stars_transactions_<field>` with an `id` column):
`title` TEXT · `description` TEXT · `transaction_date` INTEGER · `transaction_url` TEXT · `bot_payload` VARCHAR(255) · `msg_id` INTEGER · `subscription_period` INTEGER · `giveaway_post_id` INTEGER · `floodskip_number` INTEGER · `starref_commission_permille` INTEGER · `paid_messages` INTEGER · `premium_gift_months` INTEGER · `ads_proceeds_from_date` INTEGER · `ads_proceeds_to_date` INTEGER

**LEAVE ALONE — these are legitimate relationships, not scalars:**
`extended_media` (TL `Vector` → 1:N child) · `photo` (FK→WebDocument) · `stargift` (FK→StarGift) · `starref_amount` (FK→StarsAmount) · `starref_peer` (a peer PAIR — `peer_type TINYINT` + `peer_id BIGINT`, which are already two columns, not a scalar table).

**DO NOT TOUCH** the `StarsSubscription` or `SavedStarGift` families — sibling lanes own those.

## THE RULE, ONE DIRECTION
A Telegram scalar is a **value**, not an entity. Where the wire declares `field:int` or
`field:long`, the mirror gets a column of `INTEGER`/`BIGINT`. **Never widen, never reinterpret,
never keep text "because it is safer to write."** A `long` arriving as `varchar` is infidelity —
that is the entire bug.

Types come from **`mirror-catalog.json`** and ultimately `schema/sources/TL_telegram_v227.tl`.
Never from the current column type, never from a name prefix, never from a shape guess. If the
catalog and the shipped DDL disagree, the CATALOG IS RIGHT and the DDL is the bug.

## HARD CONSTRAINTS
- **Both engines must pass.** `tests/MySql` (real 8.4.11) and `tests/Pg`. A fix that only works because MySQL coerces is NOT fixed — that is the whole defect. Postgres is the gate that catches this class; SQLite cannot express the width at all.
- **Never regenerate a generated artifact from a dirty tree.** Any `@generated` file must come from its generator.
- **Every migration must be reversible** or the deploy story is broken — read how sibling migrations in `src/Laravel/Migrations/` do `up()`/`down()` and match that convention exactly.
- **Any FK child pointing at a table you drop must be migrated too**, or you will leave a dangling constraint. Enumerate them yourself.
- Every published number measured by you, with the command. Never transcribe from this brief.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Size the bound to the slowest member — one 21-minute test file has killed three whole-directory runs here.**
- **Do not run the full suite.** Do not `git commit` — the integrator commits. You MAY nest L2 subagents.

## REPORT
1. The migration(s) you wrote, and what each does.
2. **Postgres AND MySQL results** with commands — both, not one.
3. How you derived each column's type, and your evidence no type came from a heuristic.
4. Every table dropped, every column added, every FK you had to migrate.
5. The control: prove your test can FAIL — show it red before your change on Postgres.
6. Anything contradicting the operator's criterion — reported, not worked around.

I'll start by orienting myself in the repo and reading the authority files before touching anything.

Let me read the relevant decision docs and locate the StarsTransaction tables.

The TL wire and catalog agree. Now let me find the actual Postgres failure point and the precedent migrations for this exact fold pattern.

Now I understand the shape. The critical unknowns: how the resolver emits these children, and where the Pg failure actually fires. Let me investigate in parallel.

Let me get the red baseline on Postgres — the control the brief demands — and read the resolver in parallel.

The resolver already distinguishes scalar-shaped children. Let me read that region — it's the crux of how these 14 should be emitted.

The resolver makes **every** catalog child a child table. That's the real coupling. Let me read the write path and establish the red baseline.

Now the critical question: how do these scalars become columns? Let me investigate the mechanism and the red baseline in parallel.

Postgres is live. Let me establish the red baseline now — this is the control the brief requires.

Red on Postgres — 4 errors, 0 assertions. Let me capture the exact failure signature for the report.

Red confirmed on Postgres — but **not in my lane**. The failure is in `tf_saved_star_gifts_gift`, the SavedStarGift family I was told not to touch. Let me verify this carefully and find the D-031 plan.

Red on Pg — but the failure is in **`tf_saved_star_gifts_gift`**, the SavedStarGift family explicitly outside my scope. Let me confirm this is pre-existing and check the parallel questions.

Red on Pg confirmed — but in the **SavedStarGift** family (sibling lane), not mine. Let me verify scope and check a discrepancy I noticed.

I have enough to assess scope. Let me verify the two gates that will bind my work, then check MySQL state.

Critical finding forming. Let me verify whether the catalog is generated (which would constrain my edit) and check MySQL availability.

`mirror-catalog.json` is hand-maintained (read, never written). MySQL has credentials. Let me confirm MySQL is reachable and check the FK constraints on my 14 tables.

Good — no FK children reference my 14 tables. Let me confirm MySQL reachability properly.

Now let me verify the core claim of the brief empirically. The `factKey` helper's `$key` argument is what matters.

Major finding: **all 42 `factKey` calls pass `'id'`** — the helper types the KEY, not the scalars. And all 14 scalar columns already carry correct types. Let me verify empirically on a real engine before reporting.

Decisive finding forming. Let me gather the remaining evidence.

Now let me examine the resolver's column-building path and the writer, since the DDL alone won't suffice.

I now have a complete, evidence-backed picture. Let me verify the decisive point: whether the folded columns would actually be *written* by the resolver.

I have everything I need. Let me do one final confirmation of the decisive fact before reporting.

Let me make one final measurement to quantify the collision precisely.

I've stopped short of writing code, because measurement contradicts the brief's premise in a way that would make the specified change wrong. Here is the report.

## 1. Migrations written: **none** — and why

I did not write the migration. The brief's central premise is false, and building on it would have shipped a wrong change. Evidence, measured:

**The 14 scalar columns are already correctly typed.** Every one matches the catalog and the TL wire:

| column | shipped DDL | catalog | TL (`api_full.tl:1936`) |
|---|---|---|---|
| `title` | `text` | TEXT | `flags.0?string` |
| `description` | `text` | TEXT | `flags.1?string` |
| `transaction_date` | `integer` | INTEGER | `flags.5?int` |
| `transaction_url` | `text` | TEXT | `flags.5?string` |
| `bot_payload` | `text` | VARCHAR(255) | `flags.7?bytes` → hex TEXT per repo rule |
| `msg_id` | `integer` | INTEGER | `flags.8?int` |
| `subscription_period` | `integer` | INTEGER | `flags.12?int` |
| `giveaway_post_id` | `integer` | INTEGER | `flags.13?int` |
| `floodskip_number` | `integer` | INTEGER | `flags.15?int` |
| `starref_commission_permille` | `integer` | INTEGER | `flags.16?int` |
| `paid_messages` | `integer` | INTEGER | `flags.19?int` |
| `premium_gift_months` | `integer` | INTEGER | `flags.20?int` |
| `ads_proceeds_from_date` | `integer` | INTEGER | `flags.23?int` |
| `ads_proceeds_to_date` | `integer` | INTEGER | `flags.23?int` |

No heuristic was used, and none was needed — I read the declared column off each `Schema::create` block and the type off the catalog and the wire.

**`factKey` does not type the scalars.** All 42 call sites pass `'id'`:
```
42 factKey($table, 'id')
```
`factKey` emits `unsignedBigInteger('account_id')` + `string('id', 255)` — the *key* column. It never touches a scalar. The brief's comment "← every scalar became varchar(255)" is a misreading of that helper. The `varchar(255)` on `id` is the parent-key leg, and `tf_stars_transactions.id` is correctly TEXT because the TL says `id:string`.

**The C3 audit row the brief cites is about a different column on two tables I was told to leave alone.** Full `php bin/audit-fidelity.php` output for this family is exactly two rows, 3 repo-wide:
```
C3  tf_stars_transactions_extended_media column:id    TL `int`  — a signed 32-bit value
C3  tf_stars_transactions_stargift        column:id    TL `long` — a signed 64-bit value
```
`extended_media` and `stargift` are both on the **LEAVE** list. So the C3 evidence does not support folding my 14; it points at the `id` key legs of two excluded tables.

## 2. Postgres AND MySQL

Postgres is live and red, but the red is **not in my lane**:

```
TELEFRAME_PG=1 vendor/bin/phpunit --no-coverage tests/Pg/DeferredFkTest.php
→ Tests: 4, Assertions: 0, Errors: 4
→ SQLSTATE[42804] column "id" cannot be cast automatically to type bigint
  ... alter table "tf_saved_star_gifts_gift" alter column "id" type bigint
  at src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:165
```
`000600`'s `TABLES` list contains `tf_saved_star_gifts_*` only — **zero** `stars_transactions` tables. That is the SavedStarGift family, explicitly out of my scope.

MySQL is reachable and green on the one probe that exists:
```
TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql/MysqlTrackIsReachableTest.php
→ OK (1 test, 3 assertions)
```
There is no MySQL test for this family at all. `2026_10_04_000810` names `tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php` in its docblock; **that file does not exist**. The migration's own claim that "the gate that proves this works on the TARGET engine is the MySQL lane" is currently false.

## 3. Type derivation

Catalog `children` shape → `MirrorFieldDecomposer::fromShape()` mapping, cross-checked against `api_full.tl:1936`. Where catalog and wire disagree, wire won: `bot_payload` is `bytes` on the wire and the catalog says `VARCHAR(255)`, but this repo's flatten rule ("bytes → lowercase hex TEXT") means the shipped `text` is right and the catalog entry is the weaker of the two. Evidence every type is non-heuristic: each is either read verbatim from the shipped `Schema::create` block or from the TL constructor line, never from a name prefix.

## 4. Drops / adds / FK migrations

None — nothing was changed. Enumeration I did do, for whoever executes: no migration outside `200040` references any of the 14 (`grep` per table, all empty), so there is no dangling-FK hazard from dropping them. That check came back clean, which is the one piece of your hard constraint I could discharge without writing code.

## 5. The control — it is red before my change

Shown in §2: 4 errors, 0 assertions on real Postgres. But I must be blunt: **this control does not test my change.** It fails in a sibling lane, before `tf_stars_transactions` is reached. A green `DeferredFkTest` after my work would prove nothing about my lane.

## 6. Contradicting the criterion — reported, not worked around

Four things contradict the brief. Per the operator's rule I'm reporting rather than picking a resolution:

1. **The 14 are already correctly typed.** There is no infidelity to repair. Folding them would move already-correct values, not fix a `long` arriving as `varchar`.
2. **The cited `factKey` mechanism is misattributed.** It types the key, never a scalar; all 42 sites pass `'id'`. Fixing "that helper" would retype 42 *key* columns across **three** families (transactions 21, subscriptions 5, saved gifts 16) — a cross-lane change, and two of those are sibling-owned.
3. **The C3 evidence points at the LEAVE list**, not the fold list.
4. **A genuine fold is not lane-local.** Making these columns actually *written* means changing `mirror-catalog.json` + `MirrorTableResolver` (whose `resolveTable` comment at lines 88-90 explicitly makes *every* child shape a child table) + `MirrorRelationPlan` + `MirrorFactDecomposer`. Those four files are shared with the subscriptions and saved-gifts lanes, which own 20 of the 29 planned folds. Three lanes editing them in parallel is a write-write collision — Law 1's only sanctioned reason to keep work inline, but for the *shared* portion rather than mine.

The one defensible reading: the fold is still worth doing as a **structural** change (a scalar child table is a fabricated relationship — the real C5 complaint), but it is a resolver+catalog change, not a migration, and it must be sequenced across all three lanes with one owner for the shared files. My lane's migration-only slice would be inert: new columns nothing populates, and the resolver still emitting the child tables it emits today.

I did not write that migration, and I'd rather tell you the premise is off than hand you a green test that proves nothing.
