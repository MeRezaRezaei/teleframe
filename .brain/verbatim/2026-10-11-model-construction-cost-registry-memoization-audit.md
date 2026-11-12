You are an L4 read-only code-audit subagent. Repo: /home/me/Documents/projects/teleframe (PHP, branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any = total failure):
- NEVER edit/create/write/stage/commit/revert/stash/checkout ANY file.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER touch a database.
- READ ONLY. Only run read commands, each bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE you must report, not a silent retry.

YOUR SLICE: **MODEL CONSTRUCTION COST / HOT PATH / REGISTRY MEMOIZATION** — the performance dimension of the Eloquent model layer.

FILES IN SCOPE:
- src/Schema/Eloquent/ (base classes, incl. PinsDeclaredForeignKeyLegs.php which does schema introspection)
- src/Teleframe/Mirror/Models/ (252 files)
- src/Schema/Generated/Models/ (258 files)
- the ingest/writer path: src/Teleframe/Ingest/, src/Laravel/MirrorIngesterFactory.php, src/Teleframe/Mirror/, src/Laravel/Media/

CONTEXT: this mirror projects 261 tables / 2032 columns / ~469 declared foreign keys. `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php` has a static `$foreignKeyCache` keyed by connection+child+parent+column, described in its docblock as "memoised for the process" because "Schema introspection is a round trip per relation, and relations are built in loops". VERIFY that memoization is real and correct — check the cache key for COLLISIONS and for unbounded growth.

TASKS:

**TASK 1 — Models instantiated per ingested message.**
- Find the actual ingest writer path. Start at `src/Laravel/MirrorIngesterFactory.php` (note `build()`, `buildResultRoute()`, `resultPolicy()`) and `src/Teleframe/Ingest/UpdateIngestor.php`.
- COUNT how many Eloquent model instances get instantiated (new / create / firstOrCreate / upsert / findOrFail / first) per single ingested Telegram update/message.
- Is it O(1), O(#relations), or O(#tables)?
- `UpdateIngestor.php` is large — map its fan-out. Quote the counts you derive and show the arithmetic.

**TASK 2 — Schema introspection on a hot path.**
- Does anything call `Schema::getColumnListing`, `Schema::getForeignKeys`, `Schema::hasColumn`, `SHOW COLUMNS`, `PRAGMA`, `information_schema`, or `getDoctrineColumn` on a path that runs PER ROW or PER REQUEST? grep exhaustively across src/.
- `PinsDeclaredForeignKeyLegs::declaredKeyLegs()` calls `Schema::getForeignKeys()` — trace whether that is memoized on EVERY path (including the lazy and the fallback `tenantOnlyLeg()` path), or whether some branch misses the cache.
- CRITICAL: check the cache key. If the key omits something that varies (e.g. connection identity is claimed in the key — verify; or the table name is normalized differently between call sites), two different constraints could collide and return the WRONG legs for a relation. That is a correctness bug, not just perf.
- Check for cache unbounded growth (per-process memory) — is it a static that lives forever?

**TASK 3 — Static registries rebuilt instead of memoized.**
- Look for a method registry, TL schema registry, relation registry, catalog, or metadata map that is rebuilt per request or per row rather than memoized. Candidates: `src/Schema/Mirror/MirrorCatalog.php`, `src/Schema/MethodRegistry.php`, `src/Core/Methods/`, `src/Schema/schema/*`.
- Specifically check `MirrorCatalog` and any `SchemaArtifacts` / `WireSchemaCoverage` class — is the JSON loaded and decoded per call or once?
- Check the `@method` / fluent-group resolution (`Methods::__callStatic`) — memoized?

**TASK 4 — N+1.**
- Any relation access inside a loop over rows without eager loading (`$row->relation` inside a `foreach`). Note: the codebase claims no `->with(` / `->load(` / `whereHas()` over mirror relations exists at all — VERIFY that and report any counterexample, because it means every relation access is a query per row.

METHOD:
A defect in generated code is only REAL if (a) REGENERATION PRESERVES IT (find the generator: `grep -rn "class ModelGenerator" src/`, likely `src/Schema/Generator/ModelGenerator.php`) and (b) THE SHIPPED DIAL EXHIBITS IT. For every suspicion, ACTIVELY TRY TO REFUTE IT — state the attempt and its outcome.

Classify each finding as GENERATED-AND-SHIPPING / GENERATED-AND-INERT / HAND-WRITTEN.

RETURN FORMAT (dense, no preamble):
1. The construction-cost arithmetic: models instantiated per ingested message, with the derivation shown.
2. Numbered findings: SEVERITY · file:line · quoted declaration · the concrete trigger · classification · confidence · refutation attempt + outcome.
3. The hot-path introspection inventory.
4. "RULES OUT" — suspicions chased and killed, one line each.
Be rigorous and honest. A short list of confirmed real defects beats a long list of speculation. Do not pad.

I'll start by mapping the ingest path and the key files.

Cache key confirmed at line 188. Note `Schema::getConnection()` is the **default** connection, not the model's. Let me trace the ingest path.

`MirrorFactWriter` does the per-table introspection on the write path. Let me check whether it's memoized.

**`MirrorFactWriter` has zero static caches.** `primaryKeyColumns()`/`columnListing()` introspect on every call. Let me find the call sites and whether they run per row.

Key: `MirrorFactWriter` writes via `$db->table($table)->upsert()` — query builder, no Eloquent. Let me map the rest of the factory closure and `UpdateIngestor`.

Now the critical cache-key questions. Let me check connection identity and cross-connection models.

Critical PHP semantics check: a `static` in a **trait** is per-using-class. Let me verify who uses it.

**Found it: `$this->app->bind(...)`, not `singleton`.** Let me measure how often that resolves.

**Divergence found between the two trait copies.** Let me confirm precisely.

# 1. Construction-cost arithmetic — models per ingested message

**The write path is not Eloquent.** Both ingest surfaces place rows through `MirrorFactWriter`, which writes via the query builder:

- `src/Schema/Mirror/MirrorFactWriter.php:1439` — `$db->table($table)->upsert([$row], $primary);`
- `src/Schema/Mirror/MirrorFactWriter.php:1361` — `$db->table($table)->insert($row);`

**Path A — bus (`MirrorIngesterFactory::build` closure, `src/Laravel/MirrorIngesterFactory.php:52-177`):**

| step | Eloquent instances |
|---|---|
| `ingestNestedSources(...)` (`MirrorIngesterFactory.php:124`) | 1 hydration model per nested fact |
| top-level `(new $modelClass)->forceFill($payload)` (`:168`) | **1** — `new`, never `save()`'d; purely the `UpdateStored` payload |
| `$ingester->ingest(...)` → `MirrorUpdateIngester:64` → `$this->writer->write(...)` | 0 |

= **1 + N_nested** Eloquent instances. The nested sources come from `$walker->collect($update)`, so an update carrying no nested facts costs exactly **1**.

**Path B — public/backfill (`UpdateIngestor::writeMessage`, `src/Teleframe/Ingest/UpdateIngestor.php:554`):**

| step | Eloquent instances |
|---|---|
| `DB::table($table)->updateOrInsert(...)` (`:615`) | 0 (query builder) |
| `searchIndex()->index(...)` (`:629`) | 0 |
| `writeChildrenFromCatalog(...)` → `new MirrorFactWriter` (`:711`) | 0 |
| re-read `$modelClass::forAccount(...)->first()` (`:638`) | **1** |

= **1** Eloquent instance per message, unconditionally — and it is a `SELECT *` re-read of the row that was *just written in the same transaction*, purely to hand an Eloquent model to `UpdateStored`.

`writeUpdate` (`:819`) is the same shape: `updateOrInsert` + `->first()` = 1 model, plus `writeMessage` for a nested `message` = 1 more.

**O(1) in relations, O(#rows) in DB statements, O(0) in Eloquent.** The scale is in *statements*, not model objects:

- `write()` is called **1×** per message (`UpdateIngestor:711`) and `1 + N_nested`× on the bus path.
- Inside each `write()`, statements = `(children rows)` upserts + `3 × (distinct tables)`.
- `src/Schema/schema/mirror-catalog.json`: 39 top-level entries, **171 total declared children**, max on one parent **30 (`tf_messages`)** (measured).

So a single `tf_messages` message ≈ 1 `updateOrInsert` + up to 30 child upserts + up to 30 re-reads of DDL + 1 model re-read. The Eloquent cost is genuinely O(1). The introspection cost is O(distinct tables) *per batch* — see F1.

# 2. Findings

**F1 — HIGH · `src/Teleframe/Ingest/UpdateIngestor.php:711` · `(new MirrorFactWriter)->write(DB::connection(), $rows);`**

`MirrorFactWriter` has **zero static state** (`grep -n "static" src/Schema/Mirror/MirrorFactWriter.php` → no property declarations). Its three DDL caches are **locals of `write()`**, declared at `:651-656`:

```
/** @var array<string, list<string>|null> table => primary key columns, one query per table */
$keys = [];
```

Consumed at `:671` (`columnListing`), `:1354` (`primaryKeyColumns`), `:1171` (`parentTables`). Each = one round trip: `getColumnListing` (`:1483`), `getIndexes` (`:1454`), `getForeignKeys` (`:1171`). All three caches die at the end of `write()`. The comment at `:653` states the reason explicitly: *"write() is re-entrant across batches ... a stored clue list would leak one batch's failures into the next batch's return."* That reasoning is correct for `$unmappedClues` and **wrong for the schema caches**, which are pure functions of `(connection, table)` and cannot leak between batches.

**Trigger:** one `tf_messages` message. `writeChildrenFromCatalog` yields up to 30 rows across up to 30 distinct tables → **up to 90 schema-introspection round trips per message**, repeated for every message in the run, forever. On the bus path the writer is constructed once (`MirrorIngesterFactory.php:63`) but that buys nothing — the caches are still `write()`-locals.

- **Classification: HAND-WRITTEN.** Not generated; `src/Schema/Mirror/` is not in `SchemaRegenerator::wipe()`'s target (`src/Schema/Generated/Models`).
- **Confidence: HIGH** on the mechanism (read directly); **MEDIUM** on the "30 distinct tables" figure — the catalog declares 30 *children*; how many land on 30 distinct tables vs. collapsing onto `tf_messages` depends on `MirrorFactDecomposer::decomposeChildren`, which I did not execute. The 3× multiplier and the per-batch (not per-row) cadence are certain; the 90 is an upper bound.
- **Refutation attempt:** looked for a process-level cache elsewhere — none; confirmed `MirrorChunkSync:36` and `MirrorResultIngester:66` take the writer by *constructor injection* and hold it across calls, which would have made the cache sticky, but the cache is `write()`-local so injection changes nothing. Looked for the `AccountScoped`/`AccountContext` side-channel as an alternative key — none. **Not refuted.**

**F2 — MEDIUM · `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:124` and `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:155` · `private static array $declaredKeyLegs = [];`**

The docblock at `:148` claims legs are *"memoised for the process"*. In PHP a `static` declared in a **trait** is copied into **each using class** with independent storage. Proven on this PHP build:

```
trait T { private static array $s = []; ... }  class A { use T; }  class B { use T; }
A::bump(); A::bump();   →   A sees 2, B sees 0
```

`src/Teleframe/Mirror/Models/` contains **193 classes** that each `use PinsDeclaredForeignKeyLegs` (measured: `grep -rln` → 193). So the Mirror layer holds **193 separate caches**, not one — a relation on `TfUser` re-introspects `tf_users` even after `TfMessage` already read it. The Schema layer is the good case: `grep -rl "use PinsDeclaredForeignKeyLegs" src/Schema/Generated/Models/` → **0**; all 257 generated models reach the trait through `TfMirrorModel`/`TlAnchorModel`, which is 1 cache. The generated layer is correct; only the hand-written layer is fragmented.

- **Classification: HAND-WRITTEN** (both files). **Confidence: HIGH** — the semantics are proven by execution and the 193/0 split is measured.
- **Refutation attempt:** checked whether the 193 models share a base class that `use`s the trait once — no; `TfUser.php:58` and `TfMessage.php:29` each carry their own `use`. **Not refuted.**

**F3 — LOW · `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:187-188` and `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:173`**

```php
$connection = Schema::getConnection();
$cacheKey = $connection->getName().'|'.$childTable.'|'.$parentTable.'|'.$foreignKeyColumn;
```

**Cache-key collision: CHECKED AND CLEARED.** The four components are each genuinely varying and correctly separated:
- **connection identity is claimed and true** — `getName()` is the config name; it cannot change under a fixed name.
- **table-name normalization**: both call sites pass `Model::getTable()` (verbatim), never a normalized form. `bareColumn()` (`:339`) strips a `.` qualifier but runs *before* the key is built, and only for the FK column. No two spellings of one table can reach the same key from different sources.
- **separator collision**: `|` cannot appear in a Laravel table or column name.
- **the fallback path is memoized too** — `tenantOnlyLeg()` (`:306`) → `tenantLegName()` (`:325`) → `declaredKeyLegs()` (`:327`) hits the *same* `$declaredKeyLegs` array with key `conn|<table>|telegram_accounts|account_id`. No branch bypasses the cache.
- **no misses**: the `catch (\Throwable)` arm at `:203` writes `[]` into the cache, so a missing table is memoized negative rather than re-thrown every relation.

**The real weakness is different and narrower:** `Schema::getConnection()` resolves the **default** connection, not `$model->getConnection()`. If a host ever moved mirror tables to a non-default connection, the trait would read FKs from the wrong database. Currently impossible: `grep -rn "protected \$connection" src/Teleframe/Mirror/Models/ src/Schema/Generated/Models/ src/Schema/Eloquent/` → **0 matches** (all models are default-connection), and `grep -rn "database.connections\|DB::purge\|setDatabaseName" src/` → **0 matches** (no runtime re-pointing). So the docblock's own test-suite justification ("this suite runs several sqlite databases in one process") does not describe a same-name collision either: `grep -rn "database.connections\.\w*\.database" tests/ src/` → **0 matches**.

- **Classification: HAND-WRITTEN.** **Confidence: HIGH** that it is currently correct; **LOW** severity (latent, single-connection deployments).

**F4 — LOW · `src/Laravel/Providers/TeleframeServiceProvider.php:362` · `$this->app->bind(DaemonCommand::MIRROR_INGESTER_KEY, ...)`**

`bind`, not `singleton`. Each `app()` re-runs `MirrorIngesterFactory::build()`, which does `TlParser::parseFile($tl)` on a **273,713-byte** TL scheme plus `MirrorCatalog::load()` (`MirrorCatalog.php:273`: `file_get_contents` + `json_decode` + `MirrorCtorSplitter::apply` + `fromEntriesInto` over 39 entries) on a 31,786-byte JSON — `MirrorCatalog` has **no static cache** (`grep -n "private static\|protected static"` → only `load()` and `readSources()`).

**Refutation attempt — SUCCEEDED, downgraded to LOW.** Traced both resolution sites: `DaemonCommand.php:301` sits inside `buildBusDrain()`, which is memoized at `:281` as `$this->busDrain ??= ...`; `DaemonCommand.php:863` sits in `runIngestLoop()`, called once at `:168`. Neither is per-message. Also traced the backfill side: `BackfillCommand.php:1368` `buildResultRoute()` is once-per-run (comment at `:1365` says so), and `buildResultMirror()` at `:989` is reached from `:238` inside the single-account `handleAccount` — **one** account per backfill run. Not per-row, not per-page, not per-account. It survives only because every caller happens to be cold-path; `bind` makes that incidental rather than enforced.

**F5 — LOW · `src/Laravel/Console/BackfillCommand.php:989` · `$mirror = MirrorIngesterFactory::buildResultMirror();`**

`buildResultMirror()` → `buildResultRoute()` (`:218`) → full 273KB TL re-parse + catalog load, **per invocation**. Only one call site, once per run. Reported for completeness; folded into F4's remedy (make it `singleton`, or memoize `MirrorCatalog::load` by mtime).

**F6 — INFORMATIONAL · `src/Schema/Eloquent/AccountScope.php:19-25`**

```php
$accountId = AccountContext::current();
if ($accountId !== null) { $builder->where(...); }
```

D-027 **verified by command**: `grep -rn "AccountContext::\(set\|for\)" src/` → **0 outside `AccountScope.php` itself and the trait docblock**; every hit in `tests/Schema/AccountIsolationTest.php` is a test. The global scope is a permanent no-op in production. Already recorded as D-027/D-028 and not a performance defect; noted because it is the reason the relation-level pin carries the tenant boundary alone.

# 3. Hot-path introspection inventory

Exhaustive across `src/` (`grep -rn "getColumnListing\|getForeignKeys\|hasColumn\|SHOW COLUMNS\|PRAGMA\|information_schema\|getDoctrineColumn\|getColumns(\|getTableListing\|getIndexes(" src/ --include=*.php`, minus `src/Laravel/Migrations/`):

| call site | cadence | memoized? |
|---|---|---|
| `MirrorFactWriter.php:1483` `getColumnListing` | **per `write()` per table** | no — `write()`-local `:651` |
| `MirrorFactWriter.php:1454` `getIndexes` | **per `write()` per table** | no — `write()`-local `:652` |
| `MirrorFactWriter.php:1171` `getForeignKeys` | **per `write()` per table** | no — `write()`-local `:656` |
| `Schema\Eloquent/PinsDeclaredForeignKeyLegs.php:197` `getForeignKeys` | per relation construction | **yes** — `:155`, keyed `conn\|child\|parent\|column` |
| `Mirror/Models/PinsDeclaredForeignKeyLegs.php:183` `getForeignKeys` | per relation construction | **yes** — `:124`, but **193 independent caches** (F2) |
| `MirrorRelationPlan.php:442` `getColumns`, `:453` `getIndexes`, `:501` `information_schema` | gate/migration-time only | n/a |
| `MirrorShape.php:107,137,191,211,227` `PRAGMA` / `information_schema` | DDL-capture, `fromExecutedDdl()` | n/a |
| `VaultListCommand.php:38` `hasColumn` | one console command | n/a |

**No `Schema::getColumnListing` / `hasColumn` / `getDoctrineColumn` / `SHOW COLUMNS` executes per row or per request anywhere in `src/`.** The three `MirrorFactWriter` calls are the only introspection on a per-ingest cadence, and they are **per batch, not per row** (caches break at table granularity inside `write()`).

`Methods::__callStatic` (`src/Core/Methods/Methods.php:261`) returns `new $class` — a stateless `final class` of static methods; `MethodRegistry` (`src/Core/Schema/MethodRegistry.php:48-51`) memoizes its JSON behind `private static ?array $methods` / `$unsupported`. **Fluent-group resolution is memoized at the registry and stateless at the group. Clean.**

# 4. RULES OUT

- **N+1 via un-eager-loaded relations — claim VERIFIED, zero counterexamples.** `->with(` → 6 hits, only **2 real call sites**, both `->with('app')` on `Vault\TelegramAccount` (`TgController.php:121`, `AccountsController.php:21`); the other 4 are prose. `->load(` → 1, a docblock. `loadMissing` → 1, docblock. `whereHas` → 4, **all docblocks** (`ResolvesMessagePeerScope.php:46`, plus the two trait docblocks). `withCount` → 1, docblock. **No mirror or generated relation is ever eager-loaded — the claim is accurate.**
- **The pin trait is a live hot path — REFUTED.** 711 relation definitions exist (`belongsTo` 370, `hasMany` 225, `hasOne` 116 across both model layers) but `grep` across `src/Teleframe/Ingest/`, `src/Laravel/`, `src/Schema/Mirror/` finds **no call site** reaching any of them; `UserQuery.php:45,63` and `DialogQuery.php:70` use the query builder's `->from('tf_users_username')`, not relations. Both `PinsDeclaredForeignKeyLegs` copies — and the 90 `getForeignKeys` round trips they represent — are exercised only by tests and host application code. **Classification: GENERATED-AND-INERT.**
- **Drift between the two `PinsDeclaredForeignKeyLegs` copies — REFUTED.** A `diff` of the two bodies appeared to show the Mirror copy missing the `tenantOnlyLeg()` fallback. **Outcome: my `sed` windows were misaligned by 25 lines, producing a false positive.** Both copies carry the fallback at both sites (`:243,275` vs `:253,285`) and both define `tenantOnlyLeg`/`tenantLegName`/`TENANT_PARENT_TABLE`. Logic is identical; only comments differ.
- **Regeneration can remove the tenant pin — REFUTED.** `ModelGenerator.php:257` emits `'final class '.$class.' extends TlAnchorModel'`; the trait is reached through `TfMirrorModel:33` / `TlAnchorModel:39`, outside `SchemaRegenerator::wipe()`'s target. 0 generated models carry the trait directly. **A generated defect here is structurally impossible.**
- **Same-name/different-database cache collision — REFUTED.** `grep -rn "database.connections\.\w*\.database" tests/ src/` → 0; no model declares `$connection`; no `DB::purge`/`setDatabaseName` in `src/`.
- **`MirrorFactWriter` rebuilt per row — REFUTED.** `(new MirrorFactWriter)` appears once, at `UpdateIngestor.php:711`, on the children path — one construction per message, not per row. The writer holds no state, so construction cost is nil; the per-batch cache discard (F1) is the real cost, not the `new`.
- **`MirrorCatalog` decoded per call — HALF REFUTED.** It genuinely has no static cache (confirmed), but every caller is cold-path: `UpdateIngestor.php:759` sits behind `self::$decomposer` memoization, `MirrorIngesterFactory:60/223` once per process/run, `IngestGateCommand:82` a console command. Not per-request, not per-row.
