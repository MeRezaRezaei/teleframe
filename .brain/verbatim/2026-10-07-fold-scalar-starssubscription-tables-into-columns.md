You are lane `SCALAR-SUB`, **child level L1** in `/home/me/Documents/projects/teleframe`. You own **ONE goal: fold the 3 fabricated scalar tables of the `StarsSubscription` family into correctly-typed COLUMNS on `tf_stars_subscriptions`.**

## THE DEFECT — measured, not guessed
`src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559`:
```php
private static function factKey(Blueprint $table, string $key): void
{
    $table->unsignedBigInteger('account_id');
    $table->string($key, 255);        // ← every scalar became varchar(255)
}
```
42 call sites across three families. Consequence: Postgres raises
`SQLSTATE[42804] column "id" cannot be cast automatically to type bigint` and **MySQL silently
widens, so it never notices.** The audit records this as **C3**.

**The authority is already correct and the migration ignores it.** `mirror-catalog.json`, for `StarsSubscription`:
```
base:  id TEXT NOT NULL | peer peer_type TINYINT+peer_id BIGINT | until_date INTEGER NOT NULL
       | pricing FK→StarsSubscriptionPricing
children (4): chat_invite_hash TEXT | title TEXT | photo FK→WebDocument | invoice_slug TEXT
```

## YOUR EXACT SCOPE — 3 tables FOLD, 1 LEAVES
**Fold into columns on `tf_stars_subscriptions`** (each currently its own
`tf_stars_subscriptions_<field>` table with an `id` column):
`chat_invite_hash` TEXT · `title` TEXT · `invoice_slug` TEXT

**LEAVE ALONE:** `photo` — a real FK→WebDocument, not a scalar.

**DO NOT TOUCH** the `tf_stars_transactions_*` or `tf_saved_star_gifts_*` families — sibling lanes own those.

## NOTE ON SCOPE — your slice is small, so also do this
Three tables is quick. **After your fold is green, take the verification half of the job:**
run `tests/Pg` and `tests/MySql` in full, and report the result. Two sibling lanes are changing
the other two families in the same working tree, so expect transient failures from THEIR
tables — **do not fix those, and do not revert them.** Report exactly which failures belong to
your family and which do not, so the integrator can sequence the merge. That distinction is the
most valuable thing you can produce.

## THE RULE, ONE DIRECTION
A Telegram scalar is a **value**, not an entity. Where the wire declares `field:string` the mirror
gets TEXT. **Never widen, never reinterpret, never keep a narrower type "because it is safer to
write."** Types come from `mirror-catalog.json` / `schema/sources/TL_telegram_v227.tl` — never from
the current column type, a name prefix, or a shape guess. If catalog and shipped DDL disagree, the
CATALOG IS RIGHT and the DDL is the bug.

## HARD CONSTRAINTS
- **Both engines must pass.** `tests/MySql` (real 8.4.11) and `tests/Pg`. A fix that only works because MySQL coerces is NOT fixed — that IS the defect.
- **Every migration must be reversible** — match the `up()`/`down()` convention of sibling migrations in `src/Laravel/Migrations/` exactly.
- **Any FK child pointing at a table you drop must be migrated**, or you leave a dangling constraint. Enumerate them yourself.
- **Do not regenerate a generated artifact from a dirty tree.**
- **Never revert or "fix" a sibling lane's edits.** If their work breaks a test in your area, report it.
- Every published number measured by you, with the command. Never transcribe from this brief.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Size the bound to the slowest member — one 21-minute test file has killed three whole-directory runs here.**
- **Do not run the full suite.** Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Never read `.env`, never print a credential.

## REPORT
1. The migration(s), and what each does.
2. **Postgres AND MySQL results** with commands — both.
3. How you derived each column's type, and evidence none came from a heuristic.
4. Every table dropped, column added, FK migrated.
5. **The verification half:** full `tests/Pg` and `tests/MySql` results, with failures split by OWNING FAMILY vs sibling lane.
6. The control: show your gate red before your change.
7. Anything contradicting the operator's criterion — reported, not worked around.

I'll start by orienting myself in the repo and understanding the defect precisely before touching anything.

Precedent exists: `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php` is exactly this shape of fix. Let me read it as my template.

Now let me establish the authoritative types from the catalog and the TL, and measure the current DDL state.

Catalog confirmed. Now the TL source as the independent second authority:

Two independent authorities agree on types. Now the deepest risk: does `MirrorTableResolver` currently emit these as tables or columns? Tests assert resolver output == shipped DDL.

Now the decisive measurement — does the resolver emit these three as tables or columns? This determines the entire approach.

It's a backed enum — `->sql()`. Fixing the probe:

**Critical finding — the brief's premise needs checking.** The *resolver* also emits these as child tables, not columns. So this is not "migration ignores the catalog" — both sides fabricate. Let me verify against the gate that compares them.

Now I understand the mechanism. Let me read the resolver's rule for `base` vs `children`.

The resolver rule is explicit at lines 86–107: **`base` → parent columns; `children` → always a child table.** Let me verify the catalog placement is the real source, and check the convention for optional scalars.

86 fabricated scalar child entries catalog-wide; my 3 are exactly the `tf_stars_subscriptions` rows. Before writing anything, let me test Option A empirically on a **temp copy** of the catalog.

**Option A confirmed working.** Moving the 3 catalog entries `children` → `base` yields exactly 3 TEXT columns on the parent, and `pricing`/`photo` correctly stay child tables.

Now let me establish the control and understand the FK migration.

Let me establish the control baseline and read the FK migration in parallel.

**Control established: both gates are GREEN before my change** (4/4 and 12/12). The defect is a design infidelity, not a divergence — nothing currently catches it. Now the FK migration:

FK constraints live **on the child tables**, named `<child>_stars_parent_fk` — so dropping a child table takes its own constraint with it. No dangling constraint on the parent. Let me check the gates that will be affected.

Now let me write the gate — RED before, GREEN after.

**CONTROL: RED — 3 failures before any change.** Now the catalog edit. It must be surgical to avoid a whole-file reformat that would collide with sibling lanes.

Surgical edit — the two blocks only, leaving the rest of the file byte-identical:

Indentation is off by one level from the file's 2-space convention. Fixing:

One stray line still has wrong indent. Fixing precisely:

The Read line-number prefix confused me — it's actually 1-space indent. Let me fix the block precisely with Python.
