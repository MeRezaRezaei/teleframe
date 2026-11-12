L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM (NOT YET COVERED BY ANY PRIOR LANE): the Eloquent model layer and the schema-facing runtime — `src/Schema/Eloquent/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Repositories/` (incl. MessagesUnion), `src/Laravel/Models/`, and `src/Teleframe/Capability*` / `src/Schema/WireSchemaCoverage.php`.

CONTEXT: the generated mirror has 261 tables and 2032 columns, with ~469 foreign keys. Everything above the wire has been audited; this layer has not.

HUNT:
1. MASS ASSIGNMENT: every `fillable`, `$guarded`, `casts`, and hidden-attribute declaration. Find any model where a column that is attacker-controlled on the wire (a Telegram `long`, a `string`, a `bytes`) is mass-assignable, or where `$guarded = []` / `Model::unguard()` / `preventSilentlyDiscardingAttributes` is absent, so a raw update payload could set an internal column (`constructor`, `position`, `account_id`, a discriminator) it should not control.
2. CAST CORRECTNESS: every `casts` entry. Find a cast that contradicts the column type — a `string` id cast to `int` (destroys an opaque key: `TfStarsTransaction::$id` is `varchar(255)`), an enum cast on a column whose domain is wider than the enum (an unknown Telegram value would throw or silently null), a `datetime` cast on an integer Unix timestamp column, a `json` cast where the writer stores hex, a `boolean` cast on a column that can legitimately hold >1 (e.g. a Telegram `true` flag field that some constructors use as an int).
3. `MessagesUnion` (a repository union over message types): find the discriminator logic, and any query that can return the WRONG subtype, omit a subtype, or double-count across the union. Check the N+1 shape: does resolving N messages of mixed types issue a query per subtype per row?
4. RELATIONSHIP DEFINITIONS on the Eloquent models: a `belongsTo`/`hasMany` with a wrong foreign or local key; a `hasOne` where several rows qualify (Laravel throws or returns the first silently); a `belongsToMany` with a duplicated pivot row; a relation defined on a column that is NOT indexed.
5. `WireSchemaCoverage` / Capability: find what it measures, whether the measurement can be trivially satisfied while a real gap exists (a percentage, a name-match instead of a structural check), and whether any capability it reports as present is actually unreachable.
6. MODEL CONSTRUCTION COST: how many models are instantiated per ingested message? Is there a per-row `new` of a large object graph, a schema-introspection call per model, or a static registry rebuilt per request?
7. `src/Laravel/Models` routing rules: find any model whose routing/table resolution can be influenced by a request (a tenant id from input), and any `resolveRouteBinding` that does not scope by owner.
8. Attributes/accessors that can throw: an accessor doing arithmetic or array access on a column that can be NULL or absent on a partial row — the mirror stores rows written by different constructor variants, so a column can legitimately be missing for a given row.

METHOD: for each finding, quote the model/codec declaration and the concrete payload that triggers it. REFUTE each suspicion — much of this layer is generated, so a "defect" in generated code is only real if regeneration preserves it AND the shipped dial exhibits it. Distinguish generated-but-shipping from generated-and-inert.

You MAY nest children (L3, depth cap 5) to split Eloquent models | repositories/union | capability+coverage. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, trigger, confidence+refutation) PLUS a table of every model with a cast that contradicts its column type. Then "RULES OUT".

I'll start by mapping the actual surface area of my subsystem before dispatching children.

Surface mapped. Let me read the base classes and the hand-written (non-generated) files myself before dispatching children.

Two `PinsDeclaredForeignKeyLegs` copies — one per namespace. Let me check that and dispatch children in parallel.

Important: the two `PinsDeclaredForeignKeyLegs` copies are **near-duplicates but not identical** — and I spotted a PHP operator-precedence divergence between them. Let me dispatch the remaining children and investigate that myself.

Three children running. Now my own thread — the `??` precedence divergence between the two trait copies is the highest-signal thing in hand.

Confirmed a real divergence. Let me verify the PHP semantics and blast radius empirically.

Empirically proven: buggy returns `account_id`, correct returns `other`. Now — is it inert on the shipped schema?

Major lead: the shipped migrations are **inconsistent about whether the tenant FK targets `telegram_accounts.id` or `.user_id`** — and the trait's `TENANT_KEY = 'user_id'`. Let me pin down the final DDL.

There's a reconciler migration. Let me confirm the final DDL state.

Refutation found: the `retarget_tenant_foreign_keys` migration reconciles all six mis-aimed FKs to `user_id`, so the precedence bug is inert on the shipped schema. Let me collect the children.

Critical: `AccountContext::set/for` has **zero callers in `src/`** (tests only), and the ingest writer uses `forceFill`, which bypasses mass-assignment guards entirely. Let me trace that writer.

`forceFill` bypasses `$guarded` entirely, and this path overwrites `account_id` with a trusted value. The docblock mentions a **second** ingest surface (RPC results). Let me check whether that one protects `account_id`.

`??` binds looser than `===`, so the buggy expression short-circuits to "index 0 if truthy" — I proved it returns the wrong column on composite keys, but confirmed all shipped tenant FKs are single-column (`account_id→user_id`), so it's inert on the current DDL. A latent landmine + a genuine two-copy divergence.

Let me collect the children now.

Child 3 still working. Let me pull child 2 (repositories) and keep child 1 collected.

Let me verify the gate claim — the Schema copy's docblock asserts a test scans *both* layers with one predicate. If so, it would catch the divergence.

The gate is genuine: it executes the shipped dial with two tenants and asserts tenant legs structurally — so it validates behavior, but cannot catch the precedence bug (both versions agree on single-column DDL). Now collecting children.

Child 1 is deep in nested collection. Let me verify the specific cast suspicion in the brief — the opaque TL string key in `TfStarsTransaction`'s child tables.

No `id`→int cast on the children — but they inherit `keyType='int'` while `id` is a TL string. Latent unless something calls `find()`. Let me collect the children.

All three are wrapping up. Continuing to collect.

Child 1 delivered a strong report. Let me verify its top finding myself and collect the other two.

F1 confirmed: committed migration drops all three tables unconditionally (`:245-247`), while `TfUpdate` still declares `channel()/chat()/user()` relations to them. Let me collect the remaining two children.

Child 3 shows some scope drift into rate-limiting. Let me keep collecting child 2 (repositories/union), which is the higher-value remaining slice.

Child 2 independently found the same `??` precedence bug — strong corroboration. Now the last child.

All three children collected. Child 3 drifted into `src/Teleframe/Notify/` — outside my slice; I'll report only its in-scope results. Let me verify the two in-slice claims that matter most.

All children collected and verified. Report below.

---

# Audit — Eloquent model layer + schema-facing runtime

**Scope:** `src/Schema/Eloquent/`, `src/Teleframe/Mirror/Models/` (252, all hand-written — zero `@generated`), `src/Schema/Generated/Models/` (258, generated), `src/Teleframe/Repositories/`, `src/Laravel/Models/`, `src/Schema/WireSchemaCoverage.php`.

**Method note:** three L3 children (models / repositories+union / capability+coverage+routing), each nesting L4s. Read-only throughout; no file was modified. I independently re-verified every load-bearing claim below. Child 3 drifted into `src/Teleframe/Notify/` — I report only its in-slice results and have excluded its Notify findings, which belong to a different lane.

## Top line

The cast layer is **clean**: 3,400/3,412 cast entries verified against migration types independently re-derived from the Blueprint DSL — **zero contradictions**. Two of the brief's three highest-likelihood hypotheses (bitmask-collapsing bools, cross-tenant `account_id` injection) were killed with mechanisms, not assertions. Tenant isolation on the union is real and tested.

One **confirmed shipping defect** (F1), one **real code bug that is inert on the shipped DDL** (F2 — independently found by me and by a child), and a cluster of latent defects that are one careless edit from live.

---

## Findings

### F1 · HIGH · `src/Teleframe/Mirror/Models/TfUpdate.php:71,76,81` · HAND-WRITTEN · confidence HIGH — **the only confirmed shipping defect**
```php
public function channel(): Builder { return $this->child(TfUpdateChannel::class); }
public function chat(): Builder    { return $this->child(TfUpdateChat::class); }
public function user(): Builder    { return $this->child(TfUpdateUser::class); }
```
Committed migration `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` **drops all three tables unconditionally** at `:245-247` (`Schema::dropIfExists('tf_updates_channel'|'tf_updates_chat'|'tf_updates_user')`) and folds their columns onto `tf_updates`. The relations were not removed. Verified the migration is committed (`05e1488d`), not another lane's uncommitted work.
**Trigger:** `tests/Mirror/UpdatesMirrorTest.php:215` `$typing->chat()->create([...])` and `:226` `$status->user()->create([...])` → `SQLSTATE[42S02]: no such table`. Test is **not skipped** (no `markTestSkipped`), and assertions at `:229-232` read those relations back.
**Refutation attempted:** is the migration excluded from the test's path? No — `UpdateIngestor::migrationPaths()` returns the whole migrations dir and `RunsMigrations` migrates it into `sqlite :memory:`. Refutation failed; stands.

### F2 · MEDIUM (real bug, currently inert) · `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:357` · HAND-WRITTEN · confidence HIGH — **found by me and independently by a child**
```php
if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
```
`===` binds tighter than `??`, so this parses as `$fc[$i] ?? (null === 'user_id')` — the condition is *truthiness of the foreign-column string*, not equality. Proven by execution (read-only `php -r`):
```
BUGGY returns: account_id (index 0)     CORRECT returns: other (index 1)
```
**The sibling copy is correct** — `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:329` has the parens. The two files are otherwise line-for-line identical in code. This is exactly the "one concern, two homes" hazard: **the buggy copy is the live one** for the 193 Mirror-trait models; the correct one runs for the 258 generated models via the base classes.
**Blast radius:** `tenantLegName()` feeds `tenantOnlyLeg()`, the **two-hop-shortcut fallback** (`TfMessage::replyMarkupRows()`, the `tf_bot_infos_description*` and `tf_dialog_filters_title_entities` families — ~9 relations).
**Refutation → INERT today:** every shipped tenant FK is single-column `(account_id) → telegram_accounts.user_id`, so index 0 *is* the tenant leg and the buggy expression returns `'account_id'` — identical to correct code. I additionally chased and killed the adjacent suspicion that early FKs aimed at `references('id')` would break this: `2026_10_04_000200_retarget_tenant_foreign_keys.php` reconciles all six mis-aimed constraints to `user_id` and is idempotent by effect. **It arms only if a tenant FK is ever declared multi-column with `user_id` not at index 0.**
Note the safety gate `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` genuinely executes the shipped dial with two tenants — but it is a *behavioural* gate, so it cannot see this: both versions agree on single-column DDL.

### F3 · MEDIUM (latent) · `src/Schema/Eloquent/TfMirrorModel.php:37` · generated-and-inert / latent · confidence HIGH
`protected $keyType = 'int'` globally, against **42 `varchar(255)` primary keys**. `Relation::whereInMethod()` takes `whereIntegerInRaw` when `getKeyType()==='int'`, doing `(int)` on the value — a TL opaque id collapses to `0`. Only 12 hand-written *roots* override to `'string'`; the 33 hand-written children and all 258 generated models inherit `'int'`. `ModelGenerator` never emits `keyType`, so regeneration preserves the gap.
**Refutation → latent, three kills:** (1) the write path is `MirrorFactWriter` via `DB::table()->upsert()`, not Eloquent — `$keyType` never consulted; (2) zero non-model references to any string-key class; (3) tests use explicit `where()`, never `whereKey()`/eager-load. **Becomes live the instant anyone writes `TfStarsTransaction::with('amount')` or `find(...)`.** Cheap fix: generator emits `$keyType` when `castFor(PK)==='string'`.

### F4 · MEDIUM · `src/Schema/Mirror/MirrorFactWriter.php:651-656` · HAND-WRITTEN · confidence HIGH
The three DDL caches (`getColumnListing`, `getIndexes`, `getForeignKeys`) are **locals of `write()`**, discarded every call — so the docblock claim *"memoised for the process"* is false. The inline justification (*"write() is re-entrant across batches"*) is correct for the clue lists, wrong for the schema caches, which are pure functions of `(connection, table)` and cannot leak.
**Trigger:** `UpdateIngestor.php:711` calls `write()` once per message; up to ~30 children on `tf_messages` → up to ~90 introspection round trips per message, per batch. Refutation attempted (looking for a process-level cache elsewhere) — none found.

### F5 · MEDIUM · `PinsDeclaredForeignKeyLegs.php:124` (Mirror) · HAND-WRITTEN · confidence HIGH
A `static` array in a **trait** is copied into **each using class** with independent storage (proven by execution). The Mirror layer has **193 classes** each carrying `use PinsDeclaredForeignKeyLegs;` in their own body → **193 separate `$declaredKeyLegs` caches**. A relation on `TfUser` re-introspects `tf_users` after `TfMessage` already read it. The generated layer is the *correct* shape: 0 direct users, reaching the trait via the base classes = **2 caches**.

### F6 · MED/HIGH (docs) · `src/Teleframe/Repositories/MessagesUnion.php:23-24` · HAND-WRITTEN · confidence HIGH
Provenance citations are **wrong and self-contradicted 30 lines later**: `:84` and `:414` are cited for the `tf_messages` / `tf_messages_service` creation sites, but line 84 is a docblock `*` and line 414 is `$table->boolean('comments')`. The real sites are `:174` and `:715`, which the file's own Provenance line `:57` states correctly.

### F7 · MED (unproven premise) · `MessagesUnion.php:53-55` · confidence MED
The "UNION ALL cannot duplicate" safety argument rests on *"Telegram keeps the two id spaces disjoint"* — a load-bearing claim with **no test, fixture, or catalog statement** exhibiting it. `MessagesUnionTest.php:54-58` seeds only distinct ids, so the test never exercises the property it depends on. Two sibling comments in this repo take the opposite position (`SafeDelete.php:127-129`; `BackfillCommand.php:58-60`). If it ever fails: `forPeer(7,1,42)` returns two rows with `id=5`; a `keyBy('id')` caller drops one. **Not refuted, but not demonstrated** — unproven, not proven-false.

### F8 · LOW · `TfMessage.php:52`, `TfMessageEntity.php:56`, `TfMessageReplyMarkupRows.php:66` · confidence HIGH
Three model docblocks credit `AccountScope` for a leg it **provably never supplies**. They say *"account_id … is supplied by the AccountScope global scope"*. `AccountScope::apply()` no-ops unless `AccountContext::current()` is non-null; `AccountContext::set()/::for()` have **zero callers in `src/`** (I verified independently — only a docblock mention and tests); the `configDefault()` fallback reads `TELEFRAME_PRIMARY_ACCOUNT_ID`, unset by default. This directly contradicts `TfMirrorModel.php:24-27`, which states it correctly. Doc-only but ships to readers, and it is load-bearing misdirection about the *sole* tenant boundary.

### F9 · LOW (latent) · `constraintsAreEnabled()` (Mirror `:149` / Schema `:163`) · confidence HIGH
The tenant pin fires only when Eloquent is adding constraints; under `Relation::noConstraints()` — which `eagerLoadRelations()` wraps every relation construction in — it does **not** pin. Any future `->with()`/`->load()` over a mirror relation silently loses the tenant leg. **Verified not currently triggered** (only two `->with()` sites in `src/`, both `->with('app')` on the vault model). Already a named follow-up in both docblocks, so not reported as new.

### F10 · LOW · `PinsDeclaredForeignKeyLegs.php:187` (Mirror) · confidence MEDCache key uses `Schema::getConnection()` (default) rather than `$model->getConnection()`. Would read FKs from the wrong DB on a non-default connection. **Currently impossible** — no `$connection` override anywhere in either model layer.

---

## Cast-vs-column-type table (exhaustive)

3,412 cast entries across 520 model files, joined against migration types independently re-derived from 269 migration files (Blueprint DSL → MySQL `COLUMN_TYPE`). **1,987/2,023 shape columns typed and compared; zero contradictions.**

| model file:line | column | cast | real column type | verdict | conf |
|---|---|---|---|---|---|
| `TfUpdateChannel.php:23` | `account_id`,`seq`,`position`,`channel_id` | `int` | **table dropped** (`2026_10_10_000100:245`) | dead model (see F1) | high |
| `TfUpdateChat.php:23` | `account_id`,`seq`,`position`,`chat_id` | `int` | **table dropped** (`:246`) | dead model (see F1) | high |
| `TfUpdateUser.php:23` | `account_id`,`seq`,`position`,`user_id` | `int` | **table dropped** (`:247`) | dead model (see F1) | high |

**The other 3,400 entries are correct.** The generated tree is byte-equivalent to generator output (replaying `ModelGenerator::castFor()` over all 2,023 columns → 0 mismatches), so there is no hand-edit drift. No `datetime`↔int inversion (7 `datetime` casts ↔ exactly 7 `timestamp` columns). Zero `json` columns, zero enum casts.

**Related `$keyType` census** (not a `casts` entry but the same class of defect): 42 `varchar(255)` PKs; 12 hand-written roots override to `'string'`; **0** generated models override — see F3.

---

## Direct answers to the brief's questions

- **Is `account_id` mass-assignable on any mirror model?** *By declaration, yes — exploitable cross-tenant, no.* 212 models use `$guarded = []` and 258 generated models accept `account_id` via `fill()`. But the ingest writer `MirrorIngesterFactory.php:160` does an **unconditional scalar assignment** `$payload['account_id'] = $accountId` before the `forceFill`, destroying any wire-supplied value; the forceFill'd model is never persisted (it exists only to build the `UpdateStored` event); and `$accountId` originates from the **Redis stream envelope**, not the payload. A fake DC, MITM, or relay cannot inject it.
- **Is `AccountContext` ever set in `src/`?** **No** — verified independently. Only a docblock mention and tests. `AccountScope::apply()` is a permanent no-op in a default install, so the relation pin is the **sole** tenant boundary. That is why F2/F9 rank above their trigger-probability.
- **Are the two `PinsDeclaredForeignKeyLegs` copies identical?** **No.** Code is line-for-line identical except the missing parens at Mirror `:357` vs Schema `:329`; docblocks differ substantially. **The buggy copy is the live one** for 193 models.
- **What does `WireSchemaCoverage` measure — can a gap pass it?** It measures **name presence**, not structural decode: `classify()` returns `CALLABLE` if the identifier appears as a line in a committed `.tl` text file. Verified predicate at `:174-197`. A name-match is theoretically trivially satisfiable, but I could not construct a live counterexample — two indexes built independently are **2442 names each, symmetric difference 0**. The **genuine structural gate exists and holds**: `tests/Schema/CataloguedMethodsAreEncodableTest.php` runs the real encoder over every advertised name. Denominator is "what the catalogue declares" (823), not "what the wire sends" — coverage tracks the repo, never Telegram, since the `.tl` files are static committed snapshots with no network fetch.
- **Any capability reported present but unreachable?** `CapabilityTable`/`CapabilityCheck` are **limit** tables, not presence reporters — there is no `class_exists`/`method_exists` predicate, so the trivially-satisfiable risk is inverted: the danger is a row that exists and is **never consulted**. Confirmed the `caption` and `media_album` rows have zero call sites. (The50-MiB-vs-2-GiB `file_upload_mtproto` selection defect is real but lives in `Notify`, outside this slice — flagged for whichever lane owns it.)
- **Can request input influence model routing/table resolution? Any `resolveRouteBinding` skipping owner scoping?** **No, both — a clean result.** Zero `resolveRouteBinding`/`Route::model`/`setTable()`/dynamic-table anywhere in `src/`; all three `Laravel\Models` pin a literal table and none is referenced from `Http/`. Every `{id}` dashboard route binds to the vault `TelegramAccount`, owner-scoped via `owner_type`/`owner_id`, with the unauthenticated case deliberately resolving to zero rows.
- **Construction cost per message?** The write path is **not Eloquent** — `MirrorFactWriter` uses `upsert`/`insert`, so model instantiation is O(1) per message; the cost is in *statements*, which is F4.

## RULES OUT

- **The 15 `bool` casts on `TfStarsTransaction` collapsing a bitmask** — killed. `api_full.tl:1936`: each is an **individual TL `true` field at a distinct bit index** (`refund:flags.3?true` … `offer:flags.29?true`); the decomposer extracts per-field 0/1, never a raw bitmask. Columns are `tinyint(1)`; `bool` is correct for all 15.
- **Any `flags`-named column cast to `bool`** — killed, vacuous: zero such columns; the bitmask is decomposed at the schema layer.
- **Enum cast wider than its domain** — killed, vacuous: zero `::class` casts; vocabulary is `{int, integer, boolean, bool, string, float, datetime}`.
- **`json` cast over hex / TL bytes** — killed, vacuous: 0 json columns; `bytes` → `text` → `string`. The `varchar(2048)` truncation concern was separately killed by `2026_10_08_000200` widening to `TEXT`.
- **`datetime` on a Unix-int column** — killed: exactly 7 ↔ exactly 7 `timestamp` columns.
- **`tf_saved_star_gifts_*` string key / `tf_dialog_filters.id` int** — killed: `2026_10_04_000600:243` retypes the former to `bigint`; `2026_10_04_001100:257` widens the latter.
- **Accessors that can throw on partial rows** — killed, **the premise is false**: zero `get*Attribute`, zero `Attribute::make()`, zero `set*Attribute` in either layer. Every `getAttribute()` *call* (3 sites) is a `where()` value → null-safe.
- **`hasOne` nondeterminism (several qualifying rows)** — killed: all 116 `hasOne` target scalar-fact tables keyed `PRIMARY KEY (account_id, id)` with the FK inside the PK ⇒ at most one row per `(account_id, parent_id)`.
- **Unindexed relation key** — killed, the list is empty: every mirror PK **leads with `account_id`**, so every relation FK is inside its PK.
- **`belongsToMany` duplicate pivot / `morphTo` / `*Through` bypassing the pin** — killed: none exist in either layer; the only seams are the trait's three.
- **HTTP/webhook reaching a mirror create/update** — killed: the webhook controller imports no mirror model and does no writes; the dashboard controllers' mirror imports are read-only `select()`s.
- **`MessagesUnion` reading across tenants** — killed: `->where('account_id', $accountId)` on **both** legs (`:106`, `:111`), and `MessagesUnionTest.php:63,68` seeds a cross-tenant noise row with the same peer tuple and asserts exclusion. The brief's "raw join omits account_id" hypothesis has **no site to occur at** — the query builder bypasses `AccountScope`, but the explicit predicate substitutes for it, and there are no joins in `src/` at all.
- **Cross-joining subtypes via a join on `peer_id` without `peer_type`** — killed: there are no joins; the union is two independent single-table selects and `peer_type` is in the `WHERE` of both.
- **`orderByDesc('id')` binding to the last SELECT instead of the union** — killed: `unionAll()` runs *before* `orderByDesc` at `:115`, so Laravel's `unionOrders` is used and compiled after both branches. The docblock is correct. Same for `limit`/`offset` (none applied).
- **Omitted subtype** — killed: the `Message` union has exactly **three** constructors (`api.tl:123-125`); routing is exclusive and total; only 2 of the 36 `tf_messages*` tables are message-*row* tables, and the union reads both. An unknown *future* constructor routed by the `?? 'tf_messages'` default would be **mis-presented as a peer message, never thrown** — forward-looking risk only.
- **`peer_type IS NULL` rows dropped or mis-defaulted** — killed: `tinyInteger('peer_type')` with no default and no `->nullable()`; a peer-less write is asserted to throw.
- **N+1 per subtype per row** — killed: `MessagesUnion` returns a raw `Query\Builder`; `.get()` yields `stdClass`, which has no relations — the failure mode would be a loud "undefined method", not a silent per-row query. No N+1 shape exists.
- **Generated layer getting the weaker trait copy** — killed: the generator emits `extends TfMirrorModel`/`TlAnchorModel`, and the trait is reached through the base class, *outside* `SchemaRegenerator::wipe()`. A generated regression here is structurally impossible — this is the D-028 argument, and it holds.
- **Generated method stubs / `NotImplementedException` / `markSkipped`** — killed: `src/Methods/Generated/` does not exist; the real layout has 30 `toRequest()` bodies all `return array_merge(['_'=>…], $this->p)`, and the emitter's only `throw` is a required-argument guard. A stub is structurally unrepresentable.
- **Early tenant FKs aiming at `telegram_accounts.id` breaking the trait** — killed: `2026_10_04_000200_retarget_tenant_foreign_keys.php` reconciles all six to `user_id`, idempotent by effect.
- **The `??`-precedence fallback being "permanently dead"** — killed *and corrected*: one child reported this. Empirically the string is returned and the truthiness test succeeds, so the fallback is **live and accidentally-correct** on the shipped DDL, not dead.

## Recommendation

**Fix now:** F1 (remove the three dead relations, or restore the tables — as committed, the suite is red). **Cheap one-liners:** F2 (add two parens at `:357`, matching the sibling copy), F6 (correct the citations), F8 (correct the three docblocks — they misdescribe the only tenant boundary). **Fix before anyone touches the model layer:** F3 (generator emits `$keyType`), F4 (hoist the schema caches to a per-connection static), F5 (move the trait's cache to a shared holder rather than 193 per-class copies).
