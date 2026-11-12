You are a **read-only migration-audit child (L3)** inside a bug-hunt lane auditing `up()`/`down()` symmetry in Laravel migrations. Repo: `/home/me/Documents/projects/teleframe`, branch `main`, DIRTY (many other lanes editing concurrently).

## ABSOLUTE RULES — violating any of these fails your task
- **NEVER edit, create, write, stage, commit, revert, stash, or check out anything.** You are an auditor. Read + static analysis only. No file may be written — including scratch files — use `/tmp/l2mig/` if you truly need a temp artifact.
- **NEVER run `php artisan migrate`, `migrate:rollback`, `migrate:fresh`, or ANY artisan command that touches a DB.** They MUTATE.
- **NEVER write to a DB.** No `php artisan tinker`, no raw PDO, no seeding.
- **Bound EVERY command**: `timeout -k 5 <secs> <cmd>` with 10–40 seconds. **Exit 124 is a NAMED FAILURE you must report**, not something to silently retry.

## YOUR ASSIGNED SLICE (batch A — 12 files, exactly these, nothing else)
All in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`:
```
2026_09_08_000100_create_tl_user_bindings_table.php
2026_09_09_000200_create_telegram_apps_table.php
2026_09_09_000201_create_telegram_accounts_table.php
2026_09_14_000000_add_user_id_to_telegram_accounts_table.php
2026_09_14_000001_create_tg_update_routing_table.php
2026_09_20_000100_create_tf_store_tables.php
2026_09_22_000100_create_tf_accounts_table.php
2026_09_24_000100_create_tf_store_backup_runs_table.php
2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php
2026_09_25_000300_create_tf_backfill_cursors_table.php
2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php
2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php
```
Do NOT audit any other migration — four sibling lanes own those. Reading another file for context is fine; reporting findings on it is not.

## WHAT COUNTS AS A DEFECT
For EVERY file, read the WHOLE file and decide: **can this migration's `down()` restore exactly the state that existed before its `up()` ran?** Hunt these shapes:

1. **Asymmetric guards / provenance.** The subtle one, and the primary bug class in this batch: `up()` guarded by `Schema::hasColumn()` and `down()` ALSO has a matching `hasColumn()` guard still leaves a defect. A guard tests *state* ("does the column exist?"), never *provenance* ("did MY `up()` create it?"). If the same column/table is created by an EARLIER migration too, then on a FRESH install `up()` no-ops (column already there from the create migration) but `down()` sees the column present and **drops a column it never created** — destroying another migration's object and, in a `migrate:rollback --step=N` that spans both, corrupting the earlier migration's state. Enumerate every `Schema::has*` in an `up()` and check the paired `down()` for this.
2. **Constraint/index name mismatch.** An `up()` that ADDS a foreign key / unique index / named constraint whose `down()` drops it **by a different name** — the classic is auto-generated-on-create vs hand-written-on-drop. Also the inverse: `dropConstrained()` or `dropForeign()` emitting a name that never existed.
3. **Data-loss-on-down.** A `down()` dropping a column/table that holds data `up()` migrated INTO a new shape, without restoring the old shape — silently lossy while reporting success.
4. **Ordering hazards.** A `down()` that deletes something a LATER migration's `up()` depends on.
5. **`dropIfExists` hiding failure.** A `down()` using `dropIfExists` for something `up()` definitely created — on a partially-migrated host `down()` silently no-ops and the operator believes the rollback succeeded.
6. **Raw SQL portability.** Any `DB::statement`/`DB::unprepared`/`DB::raw` with MySQL-only syntax that fails on Postgres or SQLite. Note: **SQLite has no `ALTER TABLE … DROP CONSTRAINT`** and Laravel's SQLite grammar has no such form — flag every `down()` that assumes it can drop a named constraint.
7. **Non-idempotent `up()`.** An `up()` that is NOT idempotent — running `migrate` twice, or on a host where a previous run half-completed, leaves a broken state. This repo prides itself on idempotent ALTERs; find the ones that are not.
8. **Column-definition drift.** An `up()` creating a column with a different type / default / nullability than expected, so a later `->change()` or the fidelity audit sees a mismatch.

## TWO PRIOR FINDINGS TO **EXTEND**, NOT REPEAT
- **`2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`** — stated prior claim: "up() no-ops (hasColumn→return) but down() DROPS the column anyway." **Verify this claim against the actual file — it may be imprecise.** On the current code `down()` at line 33 DOES have `if (! Schema::hasColumn(...)) { return; }`. So the defect, if real, is the **provenance** shape (defect #1 above), not guard-absence: the column is ALSO created by `2026_09_09_000201_create_telegram_accounts_table.php` (which is in YOUR slice — check it). Confirm or refute precisely, with line numbers, and state the exact fresh-install rollback sequence that breaks. If you refute the prior claim, say so plainly and give the correct analysis.
- **`2026_10_10_000100_...`** — its `down()` restores 3 tables without their tenant FK. **NOT in your slice**; do not report on it. Just be aware the codebase has this class of bug so you look for siblings.

## METHOD
- Read every file fully — do not sample. Use `Read` on the whole file.
- For each finding: quote BOTH halves of the pair (the `up()` lines and the `down()` lines) verbatim with `file:line`.
- Give the **exact rollback sequence that breaks** — e.g. "fresh install, `php artisan migrate`, then `php artisan migrate:rollback --step=1` → `SQLSTATE …`" or "on an install from before 2026_09_09_000201 was corrected, rollback of 000000 drops a column the model still reads".
- State **confidence** and, for each finding, an explicit **REFUTATION** — the strongest argument that it is NOT a bug, and why you still think it is. This repo is unusually well-documented; some lossy `down()`s may be *knowingly lossy and documented in the file's own docblock*. **Distinguish clearly between "the down() is WRONG" and "the down() is knowingly lossy and documented".** A docblock that says "down() is deliberately irreversible" makes it documented, not a finding — but note it as a residual risk.
- Check whether this repo's migrations are meant to support SQLite/MySQL/Postgres — check `phpunit.xml*`, `tests/MySql/`, `tests/Pg/`, `composer.json`, and any `docs/` notes, so your portability verdicts match the ACTUAL supported matrix rather than a guess.

## RETURN FORMAT (this is the deliverable — be complete and precise)
1. **Numbered findings.** Each: `SEVERITY (critical|high|medium|low)` · `file:line` · one-line defect · quoted up-half + quoted down-half · the exact rollback that breaks · confidence · refutation.
2. **Coverage table — one row per file in your 12, verdict per file**, verdict ∈ `symmetric | asymmetric | lossy-but-documented | unknown`. Every one of your 12 files MUST appear, no gaps. Use a markdown table with columns `file | up-has-guard | down-has-guard | constraints-added / dropped | verdict | note`.
3. **"RULES OUT"** — what you checked and found clean, briefly (this is the proof of negative coverage).

Be skeptical and precise. A false finding costs more than a missed one, but do not soften a real one. Report in markdown.

I'll start by reading my 12 assigned files, plus the portability matrix config.

Note the graphify reminder. Let me use it for structural context on migrations and portability, but I'll read the 12 files directly (I must audit them fully). Let me read all 12 files in parallel.

Now the remaining 6 files.

I've now read all 12 files. Let me establish the portability matrix (which DBs are supported) before finalizing my portability verdicts, and check whether the `user_id` column is referenced elsewhere. Let me batch these queries.

No raw SQL and no explicit constraint drops in my 12 — every table is created and destroyed wholesale. That makes the **provenance** class (defect #1) the only real candidate here, so let me verify provenance for each added column: does any *other* migration create `user_id`, `revoked_at`, `peer_type`, or the passport columns?

Excellent — provenance is exclusive for `passport_fields`/`passport_verified_at` and `peer_type`. Let me confirm `revoked_at` exclusivity and check the blast radius of the one confirmed collision.

One decisive check before I write up: whether the schema catalog could ever regenerate `tf_store_buckets` *with* `peer_type` (which would make the `000101` guard a second instance of the same provenance defect).

`tf_store_buckets` **is** in the schema catalog. That makes the `000101` guard potentially a latent second instance of the same defect. Let me read the catalog definition.

I have everything I need. Every command was read-only (`grep`, `read`, `git status`); no artisan, no DB, no writes, no scratch files needed.

---

# Migration `up()`/`down()` Symmetry Audit — Batch A (12 files)

## 1. Findings

### FINDING 1 — `critical` · `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:33-39` (+ `:22-28`)

**Defect: guard tests *state*, not *provenance*. `down()` drops `telegram_accounts.user_id` on a fresh install — a column this migration never created and that belongs to an earlier migration still recorded as run.**

**Prior claim: PARTLY IMPRECISE — I refute its stated mechanism, confirm its outcome.** The prior finding said *"up() no-ops (hasColumn→return) but down() DROPS the column anyway."* That is wrong about the mechanism: `down()` **does** have a matching guard at line 33. It is right about the outcome. The defect is not guard-absence; it is that a matched pair of `hasColumn()` guards is *still* insufficient, because `hasColumn` asks "does this column exist?", never "did **my** `up()` create it?". The two guards cancel out on the fresh-install path.

**The collision — `user_id` is created by the earlier migration, which is in my slice:**

`2026_09_09_000201_create_telegram_accounts_table.php:28`
```php
$table->bigInteger('user_id')->nullable();
```

**up-half** — `2026_09_14_000000:22-28` (no-ops on fresh install):
```php
public function up(): void
{
    if (Schema::hasColumn('telegram_accounts', 'user_id')) {
        return;
    }

    Schema::table('telegram_accounts', function (Blueprint $table) {
        $table->bigInteger('user_id')->nullable()->after('type');
    });
}
```

**down-half** — `2026_09_14_000000:33-39` (guard passes anyway, drops a foreign migration's column):
```php
public function down(): void
{
    if (! Schema::hasColumn('telegram_accounts', 'user_id')) {
        return;
    }

    Schema::table('telegram_accounts', function (Blueprint $table) {
        $table->dropColumn('user_id');
    });
}
```

**Exact rollback that breaks (silent — no exception):**
1. Fresh install: `php artisan migrate`. `000201` creates `telegram_accounts` **with** `user_id` (line 28). `000000`'s `up()` then hits `hasColumn → true` and **no-ops**.
2. Roll back in reverse until `000000` fires (e.g. repeated `php artisan migrate:rollback --step=1`, or `migrate:reset`). Later migrations (including `2026_10_04_000100`, `2026_10_04_000700`) un-apply first, so no FK is left blocking the drop.
3. `000000.down()`: `hasColumn('telegram_accounts','user_id')` → **true** (from `000201`, not from me) → `$table->dropColumn('user_id')` **succeeds**.
4. Result: `telegram_accounts` still exists (owned by `000201`, still recorded as run) but **has no `user_id`**. Laravel will never re-add it — `migrate` sees `000201` as applied.
5. Next call into `src/Teleframe/Vault/Vault.php:30` (`TelegramAccount::query()->where('user_id', $telegramUserId)->first()`) or any write via the model (`user_id` is in `$fillable` at `src/Teleframe/Vault/TelegramAccount.php:65`) → **`SQLSTATE[42S22]: Column not found: 1054 Unknown column 'user_id' in 'field list'`**.

**Blast radius is larger than one column.** `user_id` is the tenant parent key: `2026_10_04_000100_make_user_id_unsigned_unique.php:116` adds `telegram_accounts_user_id_unique` *precisely because* tenant FKs reference it (`account_tenant_fk`), and `src/Schema/schema/mirror-shape.json:16481-16492` shows the catalog's `tf_store_buckets_acc_tenant_fk` → `telegram_accounts(user_id)`. Losing it orphans the tenant key for every child table.

**Confidence: HIGH.** Code path is unambiguous, both halves quoted, provenance collision directly observed in a file I read.

**Refutation (strongest argument that it is *not* a bug):** For the hosts this migration was *written for* — installs created before `000201` was corrected, where `user_id` genuinely did not exist — `up()` adds the column and `down()` correctly removes exactly what it added. The file's own docblock (lines 9-17) describes precisely that host: *"Existing installs — where 2026_09_09_000201 already ran — get the column here."** Judged against that intent alone, `down()` is correct.

**Why I still call it a defect:** the docblock also says the opposite half — *"fresh installs already have it from the corrected create migration, so this ALTER must stay idempotent (hasColumn guard)."* So the file explicitly contemplates the fresh-install path, and on that path it is **destructive**. The idempotence guard was added to make `up()` safe on fresh installs; it made `up()` safe by making `down()` unsafe. The intent and the effect are inverted for exactly the host class the author named. And nothing in the docblock declares `down()` deliberately irreversible or knowingly lossy — so this is **"the down() is WRONG"**, not documented loss. (Contrast `2026_09_27_000100:31-33`, which *does* reason explicitly about `down()` preserving data.) A correct fix is a provenance marker (e.g. a sentinel comment/ledger column or a batch-aware check), since no schema-state guard can distinguish the two hosts.

---

### FINDING 2 — `medium` (latent) · `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php:38-42` (+ `:29-33`)

**Defect: the same provenance shape as Finding 1, currently dormant because the committed create migration omits `peer_type` — but the schema catalog this migration exists to satisfy *already includes it*, so any regeneration re-arms the bug.**

Both halves look correct and are properly guarded:
```php
// up, lines 29-33
if (Schema::hasTable('tf_store_buckets') && ! Schema::hasColumn('tf_store_buckets', 'peer_type')) {
    Schema::table('tf_store_buckets', function (Blueprint $table) {
        $table->string('peer_type', 16)->nullable(); // channel|group
    });
}

// down, lines 38-42
if (Schema::hasTable('tf_store_buckets') && Schema::hasColumn('tf_store_buckets', 'peer_type')) {
    Schema::table('tf_store_buckets', function (Blueprint $table) {
        $table->dropColumn('peer_type');
    });
}
```

**The evidence that this guard pair is unsafe:** `src/Schema/schema/mirror-shape.json:16470-16475` lists `peer_type` (`varchar(16)`, nullable, ordinal 7) as part of the canonical `tf_store_buckets` column set — i.e. the catalog says `peer_type` belongs to the **create** migration, not to an `ALTER`. The committed create migration `2026_09_20_000100_create_tf_store_tables.php:23-32` does **not** create it. **Catalog and committed migration are already out of sync.** When the curated ship dial regenerates `tf_store_buckets` from this catalog (`php artisan teleframe:regenerate` / `php bin/regenerate`), the emitted create migration gains `peer_type`, and then: fresh install → `000101.up()` no-ops → `000101.down()` drops a column owned by the regenerated create migration. Same mechanism as Finding 1, inverted in time.

**Exact rollback that breaks (after regeneration):** fresh `php artisan migrate` → roll back to just after the regenerated `tf_store_buckets` create → `000101.down()` drops `peer_type` → later `migrate` never restores it; `BackupRun`/bucket wave-2 code reads a missing column → `SQLSTATE 42S22`.

**Confidence: MEDIUM.** The catalog entry and the shipped-migration divergence are directly observed facts; the *trigger* depends on whether the curated ship dial actually emits `tf_store_buckets` (I confirmed `SchemaRegenerator.php` has no explicit exclusion for it, but did not trace the ship-set selection, which is outside my slice). Reported as a latent risk, not an active bug.

**Refutation:** Today the committed `2026_09_20_000100` demonstrably omits `peer_type`, so on the **current** code every fresh install and every rollback behaves correctly — I verified no other migration and no generated create migration touches `tf_store_buckets.peer_type`. Judged against shipped code as-is, this file is correct and this is a maintainability/hazard note rather than a live defect. I report it at `medium` only because the guard is *structurally* incapable of provenance, and this is the one place in my slice where that structural weakness has a plausible trigger.

---

## 2. Coverage table

| file | up-has-guard | down-has-guard | constraints-added / dropped | verdict | note |
|---|---|---|---|---|---|
| `2026_09_08_000100_create_tl_user_bindings_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `unique(tl_user_id,account_id)`, `index(user_type,user_id)` / both die with table | `symmetric` | clean create/drop pair |
| `2026_09_09_000200_create_telegram_apps_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `unique(label)`, `index(owner_type,owner_id)` / die with table | `symmetric` | `000201`'s FK onto it rolls back first |
| `2026_09_09_000201_create_telegram_accounts_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `unique(app_id,label)`, `index(owner_type,owner_id)`, FK `app_id→telegram_apps` / all die with table | `symmetric` | **legitimately owns `user_id`**; the *other half* of Finding 1, not itself defective |
| `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` | yes (`hasColumn`) | yes (`hasColumn`) | none added / none dropped | `asymmetric` | **Finding 1 (critical)** — guards match but test state, not provenance |
| `2026_09_14_000001_create_tg_update_routing_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `unique(account_id,peer_type,peer_id)`, `index(account_id,mode)` / die with table | `symmetric` | no FK on `account_id`, so no cross-table ordering hazard |
| `2026_09_20_000100_create_tf_store_tables.php` | no (`Schema::create` ×3) | no (`dropIfExists` ×3) | 3 composite PKs + 2 composite FKs → `tf_store_buckets` | `symmetric` | `down()` drops child-first (media→objects→buckets) — correct |
| `2026_09_22_000100_create_tf_accounts_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `primary(id)`, `index(enabled)` / die with table | `symmetric` | clean |
| `2026_09_24_000100_create_tf_store_backup_runs_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `index(account_id)`, `index(bucket)`, `unique(account_id,object_name)` / die with table | `symmetric` | FK-free by design (docblock line 18-19) |
| `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` | yes (`hasTable`+`hasColumn`) | yes (`hasTable`+`hasColumn`) | none / none | `symmetric` (dormant risk) | **Finding 2 (medium, latent)** — dormant only because catalog/create-migration drift is unreconciled |
| `2026_09_25_000300_create_tf_backfill_cursors_table.php` | no (`Schema::create`) | no (`dropIfExists`) | `index(account_id)`, `unique(account_id,peer_key)` / die with table | `symmetric` | clean |
| `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` | yes (`hasTable` + per-column `hasColumn`) | yes (`hasTable` + per-column `hasColumn`) | none / none | `symmetric` | provenance **exclusive** — verified these two columns exist in no other migration |
| `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` | yes (`hasTable`+`hasColumn`) | yes (`hasTable`+`hasColumn`) | none / none | `symmetric` | provenance **exclusive**; docblock line 31-33 explicitly reasons that `down()` cannot destroy data |

**12/12 files covered. No gaps.**

---

## 3. RULES OUT — what I checked and found clean

- **Raw SQL / portability (defect #6).** `grep -nE "DB::|->raw|unprepared"` across all 12 files: **zero hits**. No raw SQL anywhere in my slice, so no MySQL-only-syntax risk and no `ALTER TABLE … DROP CONSTRAINT` / SQLite-incompatible construct. My portability verdicts are therefore safe by construction.
- **Constraint/index name mismatch (defect #2), both directions.** `grep -E "dropForeign|dropConstrained|dropIndex|dropUnique"` across all 12: **zero hits**. Every constraint in my slice is created and destroyed by dropping the *whole table*, so no auto-generated-vs-hand-written name can diverge. This entire class is structurally absent from my slice.
- **Portability matrix — established, not guessed.** `phpunit.xml.dist` defines a `MySql` suite over `tests/MySql` (default-skip, forced on by `TELEFRAME_MYSQL=1`, with a `mysql:8.4` CI service); `tests/Pg/` exists (`PgTestCase`, `StoreTfTablesPgTest`, `DeferredFkTest`); SQLite is the Laravel default. Supported matrix = **MySQL + Postgres + SQLite**, so all three matter. The only engine-specific construct in my slice is `->after('type')` (`000000:27`) and `->after('dc_id')` (`000100:76`) — Laravel's SQLite and Postgres grammars silently ignore `modifyAfter`, so this is cosmetic, not a portability defect.
- **Provenance, exhaustively enumerated.** I checked each `Schema::has*` in an `up()` for a same-named creator elsewhere: `passport_fields`/`passport_verified_at` → **only** `2026_09_26_000100` + the model → exclusive. `revoked_at` → **only** `2026_09_27_000100` → exclusive. `peer_type` on `tf_store_buckets` → only `000101` → exclusive today (Finding 2 is about the catalog, not a shipped rival). `user_id` on `telegram_accounts` → **two** creators → the one real collision (Finding 1).
- **Ordering hazards (defect #4).** Laravel applies `down()` in strict reverse-chronological order, so a later migration's `down()` always precedes an earlier one. `tf_store_buckets`' two FK parents are dropped last (children `media`/`objects` first) — correct order. No later migration alters any of my slice's tables in a way that survives past its own rollback.
- **Data-loss-on-down (defect #3).** The only `down()` that removes anything `up()` did not itself add is Finding 1. Everything else either drops a table its own `up()` created, or drops a column of exclusive provenance. `000027` is worth calling out as a *model* of correctness: its docblock (lines 31-33) explicitly declines to blank the session blob *"so down()/rollback cannot destroy data"* — the droppable column is a nullable timestamp carrying no secret.
- **Non-idempotent `up()` (defect #7).** The six `Schema::create` files are non-idempotent by universal Laravel convention, but each is paired with a `dropIfExists` and each `create` throws on an existing table — the standard, correct contract. The four `ALTER` files are all `hasTable`/`hasColumn`-guarded in **both** directions, which is this repo's stated house style (`000101:25-28` says so explicitly). No half-completed-run hazard found.
- **Candidate I considered and deliberately REJECTED.** I nearly filed "`dropIfExists` hides rollback failure" (defect #5) against the six create/drop files. On analysis it does not hold: `dropIfExists` on a *table* drop is idiomatic Laravel, and the alternative (`drop`) would **throw** on a legitimately-absent table. Worse, the scenario requires `up()` to have thrown partway — in which case the migration is never recorded as run and `down()` is never called at all. Filing it would have been a false positive on six files.
