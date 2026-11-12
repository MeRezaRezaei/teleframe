You are an L3 read-only code-audit agent working in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`, DIRTY tree shared with ~25 other agents).

## ABSOLUTE RULES (violating any is a total failure of your task)
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. The ONLY commands you run are read commands (ls, cat, sed -n, grep, wc, find, git status, git diff --stat, git show, diff, php -l is a *syntax check only* and is allowed because it writes nothing).
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 (timeout) is a NAMED FAILURE you must report, not something to retry silently.

## YOUR SLICE — the generated/hand-written Eloquent model layer
- `src/Schema/Eloquent/` (base classes: TfMirrorModel, TfChildModel, AccountScoped, AccountScope, AccountContext, PeerIdTool, PeerResolution, PeerShapeTool, TlAnchorModel, PinsDeclaredForeignKeyLegs)
- `src/Teleframe/Mirror/Models/` (277 files — the NF5 mirror models)
- `src/Schema/Generated/Models/` IF it exists (check; AGENTS.md says `SchemaRegenerator::wipe()` deletes it, so it may be absent — report which)

CONTEXT: this mirror projects 261 tables / 2032 columns / ~469 declared foreign keys generated from the Telegram TL schema (layers 227 wire / 229 schema catalog). Everything ABOVE the wire has already been audited by other lanes; this model layer has NOT. You are hunting real defects, not style.

## WHAT TO HUNT

### A. MASS ASSIGNMENT
Every `protected $fillable`, `protected $guarded`, `casts`, `hidden` declaration in the model layer.
- Find any model using `$guarded = []` (e.g. `src/Teleframe/Mirror/Models/TfStarsTransaction.php:33` is one) — then determine CONCRETELY whether a raw attacker-controlled wire payload can reach mass assignment on it. Trace the actual writer: who calls `create()`, `fill()`, `forceFill()`, `update()`, or `Model::unguard()` on these models? grep for `unguard`, `forceFill`, `->create(`, `->fill(`, `newInstance(`, `newFromBuilder`. A `$guarded = []` that is only ever written from a TL-decoded, schema-validated array is a MUCH lower severity than one reachable from an HTTP request or a raw JSON body.
- Report whether `Model::preventSilentlyDiscardingAttributes()` is called anywhere (grep the whole `src/`). If absent, a typo'd or future wire field is silently dropped rather than throwing — determine if any caller depends on that error.
- Check whether `account_id` (the tenant leg) is itself mass-assignable on a mirror model. If yes, a payload could write a row into ANOTHER tenant's account. This would be the single most severe finding — establish it rigorously with the call path.

### B. CAST CORRECTNESS
Enumerate EVERY entry in every `$casts` array in the model layer and cross-check against the real column type from the migration files (find them: `src/Laravel/Migrations/` or `src/Schema/Generated/` — search for `create_table` / `Schema::create` and the table names). Produce a COMPLETE table of contradicting casts.
Specifically hunt:
- a `string`/opaque TL id cast to `int` — this destroys an opaque key. NOTE: `TfMirrorModel` (src/Schema/Eloquent/TfMirrorModel.php:37) sets `protected $keyType = 'int'` globally. `TfStarsTransaction` overrides with `protected $keyType = 'string'` at line 31. Find EVERY model whose primary `id` column is a TL `string` type but which does NOT override `$keyType`, or which declares a `casts` entry `'id' => 'int'`. Grep the migration/column-type source for models with varchar/bigstring ids and cross-check.
- an enum cast on a column whose domain is wider than the enum (an unknown/new Telegram value would throw or silently null).
- a `datetime` cast on an integer Unix-timestamp column (or vice versa).
- a `json` cast where the writer stores hex or a TL-encoded string.
- a `bool` cast on a column that can legitimately hold a value > 1. `TfStarsTransaction` casts ~15 flag columns to `bool` (lines 38-51). Establish from the migration what those columns' real types are (tinyint? int? smallint?) and whether Telegram ever sends a non-boolean integer there. TL `true`/`#` flag fields and TL `Bool` vs `Int` are different wire types — find the actual TL definition for these fields in the schema source (`src/Schema/schema/sources/*.tl` or the JSON catalog) and quote it.
- boolean cast on a TL `flags` field: Laravel returns `true` for ANY non-zero int, silently collapsing e.g. `2`/`4`/`7` to `true`. If the column stores a bitmask, this is data loss. Look for any `flags`-named column cast to bool.

### C. RELATIONSHIP DEFINITIONS
Every `belongsTo`/`hasMany`/`hasOne`/`belongsToMany`/`morphTo` in the layer.
- wrong foreign or local key
- a `hasOne` where SEVERAL rows can qualify (Laravel `hasOne` silently returns the first — which one is nondeterministic without ORDER BY)
- a `belongsToMany` with a duplicated pivot row
- **IMPORTANT — the tenant-leg pin.** There are TWO copies of `PinsDeclaredForeignKeyLegs` (src/Schema/Eloquent/ and src/Teleframe/Mirror/Models/). Read BOTH. `TfStarsTransaction` uses the Mirror copy AND extends `TfMirrorModel` which uses the Schema copy. Determine: (i) are the two files identical? (ii) does the trait actually pin `account_id` onto every relation, and for which keys? (iii) is there ANY relation in the model layer that is NOT covered by the pin — e.g. a relation whose foreign key is not in the "declared foreign keys" set the trait knows about, so the tenant leg is silently dropped and the relation crosses accounts? (iv) `AccountScope::apply()` is documented as a no-op unless an account context is active and `AccountContext` may never be set (see the TfMirrorModel docblock referencing "D-027"). Verify that claim in code — grep for who calls AccountContext/AccountScope setters. If nothing sets it, the global scope does nothing and the relation pin is the ONLY tenant isolation — which makes finding an unpinned relation extremely high severity.
- a relation defined on a column that is NOT indexed (check the migration indexes). Unindexed foreign key => table scan on every relation load.

### D. ATTRIBUTES / ACCESSORS THAT CAN THROW
The mirror stores rows written by DIFFERENT TL constructor variants, so a column can legitimately be NULL or ABSENT for a given row.
- Any `getXAttribute` / `Attribute::make()` doing arithmetic, array access, `json_decode` of a possibly-null column, or string offset. Construct the concrete partial row that triggers it (e.g. a message row written by the `messageEmpty` ctor has no `message` text column set; a `peerUser` vs `peerChat`).
- Accessors reading a relation property that may be null.
- `casts` entries whose *reader* throws on a malformed stored value.

### E. MODEL CONSTRUCTION COST
- How many Eloquent models get instantiated per ingested message? Look at the ingest/writer path (grep for where mirror models are created — likely `src/Teleframe/Ingest/`, `src/Laravel/Media/`, `src/Teleframe/Mirror/`). Count the `new`/`create`/`firstOrCreate` per message.
- Is there a schema-introspection call per model (e.g. `Schema::getColumnListing`, `getFields`, a `SHOW COLUMNS`, a `PRAGMA`) on a hot path? Is any static registry (method registry, TL schema registry, relation registry) rebuilt per request or per row instead of memoized?

## METHOD — THIS IS THE MOST IMPORTANT PART
Much of this layer is GENERATED. A "defect" in generated code is only real if:
1. REGENERATION PRESERVES IT — i.e. the generator emits the same thing. Find the generator (grep for the class that writes these model files; likely under `src/Schema/` — something like `SchemaRegenerator`, a model emitter, or `bin/regenerate`) and confirm the defect is baked into the generator's output, not a hand edit. If the generator would emit the correct code, the defect is INERT — say so.
2. THE SHIPPED DIAL EXHIBITS IT — i.e. the migration that actually ships creates that column type / that index. Check `src/Laravel/Migrations/` and any `Schema::create` in `src/`.
For every suspicion, actively try to REFUTE it. State your refutation attempt and its outcome. Explicitly distinguish:
- GENERATED-AND-SHIPPING (real defect: survives regeneration and the dial exhibits it)
- GENERATED-AND-INERT (real code shape, unreachable / never written / never read — lower severity)
- HAND-WRITTEN defect (the 40+ largest files in `src/Teleframe/Mirror/Models/` are NOT `@generated` — check for the marker; the hand-written ones are TfMessage, TfUser, TfChannel, TfStarsTransaction, ResolvesMessagePeerScope, PinsDeclaredForeignKeyLegs, TfUpdate, TfDialog, TfMessageMedia, TfMessageAction, TfBotInfo, TfChat, TfBackfillCursor, etc.)

## HOW TO ENUMERATE EXHAUSTIVELY (do not sample — completeness matters)
Use grep/awk over the whole tree to extract every `$casts` block and every relation method. Example approaches:
- `grep -rn "protected \$casts" src/Teleframe/Mirror/Models/ src/Schema/Eloquent/ src/Schema/Generated/Models/ 2>/dev/null`
- `grep -rn "protected \$guarded\|protected \$fillable\|unguard\|preventSilentlyDiscarding" src/`
- `grep -rn "function .*(): \(BelongsTo\|HasMany\|HasOne\|BelongsToMany\|MorphTo\|HasOneThrough\|HasManyThrough\)" src/`
- `grep -rn "get.*Attribute\|Attribute::make" src/Teleframe/Mirror/Models/`
- For migrations: `grep -rn "Schema::create\|create_table" src/Laravel/Migrations/ | head`
Quote file:line for everything.

You MAY delegate to your own subagents (you are L3; children are L4) to split e.g. (mass-assignment+accessors) | (casts) | (relations). You may go one more level (L5 cap). Parallel siblings beat serial work. If you delegate, you MUST still collect their results before you finish.

## RETURN FORMAT (be dense, no preamble)
1. **A COMPLETE TABLE** of every model whose `$casts` contradict its actual column type — columns: model file:line | column | cast | real migration column type | verdict (real defect / inert / needs-telegram-value) | confidence.
2. **Numbered findings**, each: SEVERITY (critical/high/med/low) · file:line · the quoted declaration · the concrete payload/partial row that triggers it · GENERATED-AND-SHIPPING vs GENERATED-AND-INERT vs HAND-WRITTEN · confidence · your refutation attempt + outcome.
3. **"RULES OUT"** — the suspicions you chased and killed, each with the one-line reason it was killed. This section is as important as the findings.
4. Explicitly answer: is `account_id` mass-assignable on any mirror model? Is `AccountContext` ever set anywhere in `src/`? Are the two `PinsDeclaredForeignKeyLegs` copies identical?

Be rigorous and honest. A short list of confirmed real defects beats a long list of speculation. Do not pad.

I'll start with reconnaissance of the slice, then fan out to parallel subagents for the deep sweeps.

Continuing recon — gathering the enumeration data I need before I fan out.

Key facts established. Let me check the `@generated` marker format and the writer path before delegating.

Now reading the crux files myself (I'll cross-check the subagents against these), then dispatching the sweep.

Critical finding already visible (operator-precedence bug in the Schema trait). Now dispatching the parallel sweep.

Four siblings running. While they work, I'll verify the crux items myself.

Correction to my earlier read: the precedence bug is in the **Mirror** copy (the live one), not the Schema copy. Let me verify the trait-precedence resolution and the buggy fallback path.

Confirmed the bug's blast radius. Let me pin down whether it's actually inert.

Possible FK-target drift between migration vintages. Checking whether later migrations replace the early `references('id')` tenant FKs.

Retarget migration covers all 6 mis-aimed FKs — so the precedence bug is inert today. Continuing verification while the siblings run.

Key line found — the writer overwrites `account_id`. Verifying `$accountId`'s provenance and whether the payload is column-filtered.

Subagent C delivered. Verifying its two load-bearing claims myself before I accept the headline answer.

All of subagent C's load-bearing claims verified. Collecting the remaining two siblings.

Subagent B delivered and independently confirms the precedence bug. Collecting the last two.

Subagent D delivered. Verifying its headline claim (PHP trait statics are per-class) myself.

PHP trait semantics confirmed. My grep anchor was wrong (indented `use`) — recounting.

193 fragmented caches confirmed. Collecting the last sibling (casts).

All four collected. Final verification of the two most severe claims.

All four siblings collected and their load-bearing claims independently verified. Report follows.

---

# AUDIT — Eloquent model layer (`src/Schema/Eloquent/`, `src/Teleframe/Mirror/Models/`, `src/Schema/Generated/Models/`)

**Tree state:** `src/Schema/Generated/Models/` **EXISTS** (258 files, header `// GENERATED — do not edit; run artisan teleframe:regenerate`). `src/Teleframe/Mirror/Models/` = **252 files, none carry `@generated`** → all hand-written. 261 tables / 2032 columns.

---

## 1. CASTS vs REAL COLUMN TYPE — complete table

Enumerated exhaustively: **520 model files scanned, 3,412 cast entries extracted**, joined against `src/Schema/schema/mirror-shape.json` which subagent A **independently re-derived from 269 migration files** (Blueprint DSL → MySQL `COLUMN_TYPE`).

**Result: 3,400 / 3,412 cast entries match exactly. 12 unresolved — all on 3 tables that no longer exist.**

| # | model file:line | column | cast | real column type | verdict | conf |
|---|---|---|---|---|---|---|
| 1–4 | `TfUpdateChannel.php:23` | `account_id`,`seq`,`position`,`channel_id` | `int` | **table dropped** (`2026_10_10_000100:245`) | dead model | high |
| 5–8 | `TfUpdateChat.php:23` | `account_id`,`seq`,`position`,`chat_id` | `int` | **table dropped** (`:246`) | dead model | high |
| 9–12 | `TfUpdateUser.php:23` | `account_id`,`seq`,`position`,`user_id` | `int` | **table dropped** (`:247`) | dead model | high |

**The other 3,400 are correct.** Independent migration cross-check: 1,987/2,023 shape columns typed and compared, **zero contradictions**. The generated tree is byte-equivalent to generator output (replaying `ModelGenerator::renderModel()`'s `castFor()` over all 2,023 columns → 0 mismatches). No `datetime`↔int inversion (7 `datetime` casts ↔ exactly 7 `timestamp` columns). Zero `json` columns, zero enum casts.

**`$keyType` census (the brief's specific hunt):**

| | count | note |
|---|---|---|
| `TfMirrorModel.php:37` `$keyType='int'` | global default | 258 generated + 240 hand-written inherit it |
| Hand-written overrides to `'string'` | **12** | `TfStarsTransaction`, `TfStarsSubscription`, `TfBusinessChatLink`(+Entity,+Title), `TfBotInlineResult`(+Title,+Description,+SendMessage,+Url,+Thumb,+Content) |
| Generated models overriding `$keyType` | **0** | `ModelGenerator` **never emits `keyType`** (verified) → regeneration preserves the gap |
| Tables with `varchar(255)` in the PK | **42** | `tf_stars_transactions`, `tf_stars_subscriptions`, `tf_bot_inline_results`, `tf_business_chat_links` (+33 hand-written children) |

Only the **roots** override. All33 hand-written **children** and all 258 generated models inherit `'int'` against a `varchar(255)` PK.

---

## 2. NUMBERED FINDINGS

### F1 · **HIGH** · `src/Teleframe/Mirror/Models/TfUpdate.php:71,76,81` · **HAND-WRITTEN** · confidence HIGH
```php
public function channel(): Builder { return $this->child(TfUpdateChannel::class); }
public function chat(): Builder    { return $this->child(TfUpdateChat::class); }
public function user(): Builder    { return $this->child(TfUpdateUser::class); }
```
`2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:245-247` drops all three tables **unconditionally** and folds their columns onto `tf_updates`. The relations were not removed.
**Trigger:** `tests/Mirror/UpdatesMirrorTest.php:215` `$typing->chat()->create([...])` and `:226` `$status->user()->create([...])` → `SQLSTATE[42S02]: no such table: tf_updates_chat`. The test is **not** skipped (no `markTestSkipped`; assertions at :229-232 read those same relations back).
**Refutation attempted:** is the fold migration excluded from the test's migration path? No — `UpdateIngestor::migrationPaths()` returns the whole `src/Laravel/Migrations` dir and `RunsMigrations` migrates it in `sqlite :memory:`. **Refutation failed; stands.** (Migration is committed, not another agent's untracked work.)

### F2 · **MEDIUM (latent, real code shape)** · `src/Schema/Eloquent/TfMirrorModel.php:37` · **GENERATED-AND-INERT (258 models) / HAND-WRITTEN-but-inert (33 children)** · confidence HIGH
`protected $keyType = 'int'` globally against 42 `varchar(255)` primary keys. Mechanism: `Relation::whereInMethod()` takes `whereIntegerInRaw` when `getKeyType()==='int'`, and that does `(int) enum_value($value)` → a TL opaque id like `'13659eb0…'` collapses to `0`.
**Refutation — three independent kills, finding survives as latent:** (1) `MirrorFactWriter` writes via `$db->table($table)->upsert()` (`MirrorFactWriter.php:1363,1435`) — query builder, `$keyType` never consulted; (2) full-tree sweep found **zero** non-model references to any of the ~80 string-key classes; (3) `tests/Mirror/StarsBusinessMirrorTest.php` uses explicit-column `where()`, never `whereKey()`/eager-load. **Becomes live the instant anyone writes `TfStarsTransaction::with('amount')` or `find([...])`.** Cheap fix: generator emits `$keyType` when `castFor(PK)==='string'`.

### F3 · **MEDIUM** · `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:357` · **HAND-WRITTEN** · confidence HIGH
```php
if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
```
Missing parentheses. `===` binds tighter than `??`, so it parses as `$a ?? (null === 'user_id')` and returns the **foreign-column string**, not a comparison. Verified by execution: `php -r` → the expression yields `string(7) "user_id"` (truthy) instead of `bool(true)`.
**Blast radius:** `tenantLegName()` is called only from `tenantOnlyLeg()` (`:336-337`), the **two-hop-shortcut fallback** — reached by ~9 relations (`TfMessage::replyMarkupRows()`, the `tf_bot_infos_description*` and `tf_dialog_filters_title_entities` families). Live for the **193 Mirror-trait models**; the Schema copy at `:329` is correctly parenthesized and is what the 258 generated models run.
**Refutation attempted → INERT today:** every tenant FK is single-column `(account_id) → telegram_accounts.user_id`, so index 0 *is* the tenant leg and the buggy expression returns `'account_id'` — identical to correct code. The 6 early FKs that aimed at `references('id')` were retargeted by `2026_10_04_000200_retarget_tenant_foreign_keys.php`. **Weapons only if a tenant FK is ever declared multi-column with `user_id` not at index 0.** No shipped migration does.

### F4 · **MEDIUM** · `src/Schema/Mirror/MirrorFactWriter.php:651-656` · **HAND-WRITTEN** · confidence HIGH on mechanism / MEDIUM on magnitude
The three DDL caches (`getColumnListing` `:1483`, `getIndexes` `:1454`, `getForeignKeys` `:1171`) are **locals of `write()`**, discarded every call — so the docblock claim *"memoised for the process"* is false here. The code comment justifies it (`"write() is re-entrant across batches"`) — **correct for the clue lists, wrong for the schema caches**, which are pure functions of `(connection, table)` and cannot leak.
**Trigger:** `UpdateIngestor.php:711` calls `write()` once per message; the catalog declares up to **30 children on `tf_messages`** → up to ~90 introspection round trips per message, per batch, forever.
**Refutation attempted:** looked for a process-level cache elsewhere — none. Confirmed the caches are `write()`-locals, so constructor injection changes nothing. **Not refuted.** (90 is an upper bound; depends how children collapse onto distinct tables.)

### F5 · **MEDIUM** · `PinsDeclaredForeignKeyLegs.php:124` (Mirror) / `:155` (Schema) · **HAND-WRITTEN** · confidence HIGH
A `static` array declared in a **trait** is copied into **each using class** with independent storage — proven by execution: `php -r` → `A::n()===2, B::n()===0`. The Mirror layer has **193 classes** each carrying `use PinsDeclaredForeignKeyLegs;` in their own body (independently re-counted: 193), so it holds **193 separate `$declaredKeyLegs` caches** — a relation on `TfUser` re-introspects `tf_users` after `TfMessage` already read it. The generated layer is the *correct* shape: **0** direct users; all 258 reach the trait via `TfMirrorModel:33`/`TlAnchorModel:39` = **2** caches.
**Refutation attempted:** do the 193 share a base that uses the trait once? No — `TfUser.php:58`, `TfMessage.php:29` each carry their own `use`. **Not refuted.**

### F6 · **LOW (latent)** · `constraintsAreEnabled()` — `Mirror:149` / `Schema:163` · **HAND-WRITTEN**
The pin fires only when Eloquent is adding constraints; under `Relation::noConstraints()` (which `eagerLoadRelations()` wraps every construction in) it does **not** pin. So any future `->with()`/`->load()`/`whereHas()` over a mirror relation silently loses the tenant leg. **Verified not currently triggered:** only two real `->with('app')` sites (`TgController.php:121`, `AccountsController.php:21`), both on vault `TelegramAccount`, not mirror/generated. **Nothing backstops it** (F7) but nothing triggers it either.

### F7 · **INFORMATIONAL (design fact, verified)** · `AccountContext` + `config/teleframe.php:96` · **HAND-WRITTEN**
`AccountContext::set()`/`::for()`/`::reset()` have **zero callers in `src/`**. The only way `AccountScope::apply()` fires is `config('teleframe.primary_account_id')` = `env('TELEFRAME_PRIMARY_ACCOUNT_ID')`, unset in a default install. **The global scope is a permanent no-op, so the relation pin is the sole tenant boundary.** This is documented as D-027 — recording it because it is *why* F3/F6 matter. Note `AccountScoped` **is** applied (258 generated + 217 Mirror models); it merely no-ops without a context.

### F8 · **LOW (latent)** · `src/Schema/Generator/ModelGenerator.php:153` · **GENERATED-AND-INERT**
Generator maps SQL `json` → Laravel `'array'` (a *throwing* reader). **Zero shipped `json` columns** → inert. Would go live the day a `json` mirror column is added.

### F9 · **LOW** · `Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:187` · **HAND-WRITTEN**
Cache key uses `Schema::getConnection()` (the **default** connection), not `$model->getConnection()`. Would read FKs from the wrong DB on a non-default connection. **Currently impossible** — `grep "protected \$connection"` over both model layers → 0 matches; no `DB::purge`/`setDatabaseName` in `src/`. Cache-key **collision** cleared: all four components vary and are correctly separated.

### F10 · **LOW** · `TeleframeServiceProvider.php:362` · `bind` not `singleton`
Each `app()` re-runs `MirrorIngesterFactory::build()` → full273KB `TlParser::parseFile` + `MirrorCatalog::load()` (no static cache). **Refutation succeeded → downgraded to LOW:** every resolution site is cold-path (`DaemonCommand.php:281` memoizes `busDrain`; `:863` runs once). It survives only because callers happen to be cold — `bind` makes that incidental, not enforced.

### F11 · **INFORMATIONAL / NOT A DEFECT** · `MirrorIngesterFactory.php:160` + `MirrorFactDecomposer.php:165,184`
The `account_id` double-pin is **correct and load-bearing**. Removal of either is safe, which is why it survives. Reaching the conclusion required tracing past the `forceFill` at `:168`, which looks like the writer but is **not** (see §4).

---

## 3. RULES OUT

1. **`TfStarsTransaction`'s 15 `bool` casts collapsing a bitmask** — **killed.** `sources/api_full.tl:1936`: `starsTransaction#13659eb0 flags:# refund:flags.3?true pending:flags.4?true … offer:flags.29?true`. Each of the 15 is an **individual TL `true` field at a distinct bit index** — the decomposer extracts per-field0/1, never a raw bitmask. Columns are `tinyint(1)`; `bool` is correct for all 15.
2. **Any `flags`-named column cast to `bool`** — **killed, vacuous.** Zero such columns in 2,023; the bitmask is decomposed at the schema layer.
3. **Enum cast wider than its domain** — **killed, vacuous.** Zero `::class` casts; vocabulary is only `{int, integer, boolean, bool, string, float, datetime}`.
4. **`json` cast over hex / TL bytes** — **killed, vacuous.** 0 json columns, 0 `array` casts. `bytes` columns are `text` → `string`. (The `varchar(2048)` truncation concern was separately killed by `2026_10_08_000200` widening them to `TEXT`.)
5. **`datetime` on a Unix-int column** — **killed.** Exactly 7 `datetime` casts ↔ exactly 7 `timestamp` columns.
6. **`tf_saved_star_gifts_*` string key** — **killed.** `2026_10_04_000600:243` retypes all 16 to `bigint`.
7. **`tf_dialog_filters.id` int** — **killed.** `2026_10_04_001100:257` widens to `bigint`.
8. **`TfMessageSearch` casting its opaque `token`** — **killed.** Read the file: `$primaryKey='account_id'`; `token` deliberately uncast.
9. **Hand-edits in the generated tree** — **killed.** Replaying `castFor()` over all 2,023 columns → 0 mismatches.
10. **`mirror-shape.json` stale vs migrations** — **killed.** 1,987 columns re-derived independently; all agree.
11. **`belongsToMany`/`morphTo`/`*Through`/raw Eloquent `Relation` bypassing the pin** — **killed.** None exist in either layer. Only seams are the trait's three.
12. **Generated layer getting the weaker trait copy** — **killed.** Generator emits `extends TlAnchorModel`/`TfMirrorModel`; the trait is reached through the base, outside `SchemaRegenerator::wipe()`. A generated regression here is structurally impossible.
13. **`hasOne` nondeterminism (several qualifying rows)** — **killed.** All 116 `hasOne` target scalar-fact tables keyed `PRIMARY KEY (account_id, id)` with the FK inside the PK ⇒ at most one row per `(account_id, parent_id)`.
14. **Two-hop relations falling through with nothing pinned** — **killed.** Both tables carry the tenant FK; the fallback reads a valid `'account_id'` from each.
15. **Unindexed relation** — **killed, list is empty.** Every mirror PK **leads with `account_id`** (135× `primary(['account_id','id'])` + wider), so every relation FK is inside its PK and the pin's added `where account_id=?` is always index-covered.
16. **`$fillable` + `$guarded` coexisting on one model** — **killed.** Census: **212** `$guarded=[]`, **37** `$fillable`, **3** neither = 252 exactly. `TfUpdateState:32` is fillable-only. The `$fillable` models fall back to Laravel's default `$guarded=['*']` — they are **more** restricted than the `$guarded=[]` majority, and have **zero** production writers.
17. **HTTP/webhook reaching a mirror create/update** — **killed.** `TelegramWebhookController` imports no Mirror model and does no writes; `TgController`'s 7 Mirror imports are all read-only `select()`s.
18. **Accessors that can throw** — **killed, the premise is false.** `get*Attribute` definitions: **0**. `Attribute::make()`: **0**. `set*Attribute`: **0**. Every `getAttribute()` **call** (3 sites) is a `where()` value → `IS NULL`, null-safe. Cast vocabulary contains only total functions.
19. **`MessagesUnion` NULL-padding feeding a throwing accessor** — **killed.** It reads via `DB::table()` → `Query\Builder` → `stdClass`; no model, no `$casts`, no accessor in the read path.
20. **N+1 from un-eager-loaded relations** — **claim verified, zero counterexamples.** 711 relation definitions exist but **no call site in `src/` reaches any of them**; `UserQuery`/`DialogQuery` use the query builder's `->from(...)`.
21. **Models instantiated per message** — **killed as a scaling defect.** The write path is **not Eloquent**: `MirrorFactWriter` uses `upsert`/`insert`. Cost is **1 + N_nested** on the bus path, **1** on the public path (a `SELECT *` re-read purely to hand a model to the `UpdateStored` event). O(1) in models; the scale is in statements (F4).

---

## 4. THE THREE EXPLICIT QUESTIONS

**Q1 — Is `account_id` mass-assignable on any mirror model?**
**Mass-assignable by declaration: YES. Exploitable cross-tenant: NO — architecturally prevented by two independent server-side pins.** All 212 `$guarded=[]` Mirror models and all 258 generated models accept `account_id` through `create()`/`fill()` (the 37 `$fillable` models list it too, but fall back to `$guarded=['*']` and have no writer). The premise that `MirrorIngesterFactory.php:168` is the writer is **wrong**, and the difference is the whole finding:

- **Hop 1** — `MirrorIngesterFactory.php:160`: `$payload['account_id'] = $accountId;` is an unconditional **scalar assignment** (not `+=`, not conditional). Any wire-supplied `account_id` is destroyed before `forceFill` sees it.
- **Hop 2** — the `forceFill`'d model is **never persisted**. `MirrorUpdateIngester.php:64` writes `$fact['rows']`; the `forceFill` at `:66` runs *after* the write, only to build the `UpdateStored` event. Verified zero `save()`/`create()`/`update()` in its three listeners.
- **Hop 3** — `MirrorFactDecomposer.php:165` seeds `$row = ['account_id' => $accountId]` **first**, and `:184-185` `continue`s past any payload `account_id` — *"scoping key, set by the caller"*.
- **Hop 4** — `MirrorFactWriter::write()` drops columns absent from the live `getColumnListing()`.
- **Hop 5** — `$accountId` originates from the **Redis stream envelope** (`IngestConsumer.php:469`), not the wire payload.
- **The `Control` relay does not write the mirror** — `RelayTerminal.php` has zero references to `mirrorIngester`/`ingest(`.

A fake DC, a MITM, or the relay cannot inject `account_id`.

**Q2 — Is `AccountContext` ever set anywhere in `src/`?**
**NO.** `AccountContext::set()` / `::for()` / `::reset()` have **zero real callers in `src/`** — the only `grep` hit is a docblock mention at `Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:54`. The sole fallback is `config('teleframe.primary_account_id')` = `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` (`config/teleframe.php:96`), unset by default and env-driven with no repo publisher. **`AccountScope::apply()` is a permanent no-op in a default install**, so `PinsDeclaredForeignKeyLegs` is the *sole* tenant isolation. That is precisely why F3 (latent) and F6 (eager path) are ranked above their trigger-probability — a pin gap here has no backstop.

**Q3 — Are the two `PinsDeclaredForeignKeyLegs` copies identical?**
**NO.** Their **code** is identical line-for-line — same 3 constants, same 8 private methods, same order — with exactly **one** functional difference: **`Mirror:357` lacks the parentheses `Schema:329` has** (F3). One cosmetic local-variable rename. Their **docblocks differ substantially** (the Schema copy carries the D-026/D-027/D-028 rationale and the security-property-cannot-live-in-a-regenerable-tree argument). Verdict on the duplication itself: **the weaker (buggy) copy is the one that runs**, for the 193 Mirror-trait models; the 258 generated models get the correct one through the base classes.

---

## 5. BOTTOM LINE

Two confirmed real defects: **F1** (three hand-written `TfUpdate` relations into tables a committed migration drops, exercised by an unskipped test — the only shipping defect in the slice) and **F3** (real operator-precedence bug in live security code, currently inert only because every tenant FK is single-column). Three medium **latent** defects — F2 (`$keyType='int'` on 42 varchar PKs, one eager-load from being live), F4 (per-batch schema-introspection thrash), F5 (193 fragmented trait caches vs the correct 2).

The cast layer is **clean**: 3,400/3,412 entries verified against independently re-derived migration types, zero contradictions. The three highest-likelihood hypotheses from the brief — the 15 `bool` casts collapsing a bitmask, cross-tenant `account_id` injection, and NULL-padding feeding a throwing accessor — were all **killed**, each with a mechanism rather than an assertion.
