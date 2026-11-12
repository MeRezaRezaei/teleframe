You are child level **L2** of lane `TENANT-LEAK` (L1) in `/home/me/Documents/projects/teleframe`. You do **EXACTLY** the narrow task below: a read-only audit of the TENANCY SEAMS. You must NOT re-plan, MUST NOT widen scope, and you MUST NOT edit any file under `src/`. You produce a MEASURED REPORT only. Scratch under `/tmp/tl-tenancy/` (create it), clean up before finishing.

## CONTEXT (self-contained — you have no other context)
PHP/Laravel Telegram mirror, single package. Mirror models in `src/Teleframe/Mirror/Models/`. A cross-tenant leak was found: relation `TfMessage::entities()` constrains `id` + `peer_type` + `peer_id` but the declared FK is `(account_id, peer_type, peer_id, id)` — the tenant leg `account_id` is never added, so one tenant's message relation returns another tenant's rows.

The relevant tenancy machinery, which you must AUDIT (do not fix):
- `src/Schema/Eloquent/AccountScoped.php` — trait, `bootAccountScoped()` adds a global scope; `forAccount(int $accountId)` returns `static::query()->withoutGlobalScope(AccountScope::class)->where(qualifyColumn('account_id'), $accountId)`.
- `src/Schema/Eloquent/AccountScope.php` — the `Scope`; `apply()` reads `AccountContext::current()`, and **when that is null the scope is a NO-OP** (returns all rows).
- `src/Schema/Eloquent/TfMirrorModel.php` — base class; `primaryKey = 'id'`, `incrementing = false`.
- `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` — the `pinPeerScope*` helpers, currently pinning only the two peer legs.

## YOUR TASK — answer these, empirically, with commands
1. **`AccountContext` — where is it defined, and WHO SETS it?** Find the class (likely `src/Schema/Eloquent/AccountContext.php` or similar). Report every call site that sets/mutates it (a `set()`, `runAs()`, `push()`, closure form, whatever exists), with `file:line`. Then MEASURE the answer to the question that decides the whole fix: **at runtime, in production ingest/polling paths, is an `AccountContext` ever actually active?** Grep the runtime paths — `src/Teleframe/Ingest/**`, `src/Teleframe/Daemon/**`, `src/Laravel/Console/**`, `src/Teleframe/Backfill/**`, `src/Laravel/Services/**` — for `AccountContext` usage. If production code NEVER sets it, say so plainly: the global scope is inert at runtime and `forAccount()` is the only thing that ever applies a tenant filter, and only to the ROOT query.
2. **Does the global scope apply to a RELATION query at all?** Eloquent global scopes DO apply to relations when the related model's scope is registered — establish this from the actual installed Laravel version's source (`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Relations/Relation.php` — look at `getQuery()` / `addConstraints()` / how `newRelatedInstance` builds the query) and MEASURE it with a real two-tenant test: instantiate a mirror model, seed TWO tenants with colliding `(account_id, peer_type, peer_id, id)`, set `AccountContext` (if it has a setter), traverse a relation, and report whether the relation's SQL includes the tenant predicate. Report the ACTUAL SQL string. Then repeat with NO context and report the SQL. This tells us whether the leak is reachable even when a context IS set.
   - Concretely: use `tests/Schema/TestCase.php` (extends `Orchestra\Testbench\TestCase`) plus `tests/Ingest/Concerns/RunsMigrations.php` (sqlite `:memory:`, `foreign_key_constraints => true`, migrates `UpdateIngestor::migrationPaths()`), and `seedIngestTenant(int ...$userIds)` which plants the `telegram_accounts` parent row a tenant FK needs. Declare your tenants via `ingestTenantIds()`.
   - Read `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php` first — it has the bootstrapping machinery. Do not edit it.
3. **`forAccount()` — is it actually USED anywhere?** Grep `forAccount(`, `acrossAccounts(`, `scopeForAccount`, `scopeAcrossAccounts` across `src/` and `tests/`. Report counts by directory with `file:line` for the `src/` hits. This matters: if nothing calls it, the tenancy model is documentation, not a runtime fact.
4. **`telegram_accounts.user_id` is the tenant, not `id`.** Confirm from the executed schema (PRAGMA on the migrated sqlite, or `Schema::getColumns`) and from the shipped migration text that tenant FKs aim at `telegram_accounts.user_id`. Report the count of `tf_*` tables carrying an `account_id` FK to `telegram_accounts` — the parent lane was told "265" and is re-deriving it, so give it the number YOU measure and the command.
5. **Verdict on scope of fix.** Read `AccountScoped`, `AccountScope`, `TfMirrorModel` and state, with reasons: should the tenant leg be enforced (a) in the trait `AccountScoped`, (b) in each relation, (c) in `AccountScope`, or (d) both relation + something else? Argue from the code you read. Consider specifically: a global scope on the related model WOULD apply to relation queries — is that already true, and if so why does the leak still happen (or does it not happen under a set context, per your measurement in #2)? Note explicitly if the honest answer is "the leak requires no AccountContext to be active, which is the default, so it is reachable in production".

## CONSTRAINTS (binding)
- **DO NOT** edit anything under `src/`. Two sibling lanes are live there. **DO NOT** edit `src/Schema/**`, dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `tests/MySql/**`, or `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`.
- DO NOT `git commit`. DO NOT run the full test suite. DO NOT run `teleframe:regenerate`, `migrate:fresh`, `teleframe:backfill`, `teleframe:daemon`.
- Never read `.env`. Never print a session string, access_hash, or DB password.
- Zero regex in this repo's `src/` (`src/Teleframe/**` is STRICTLY zero-regex); use string functions in your scratch too.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Never poll a log waiting for a run — foreground with a bounded timeout, or `nohup` then read the log once.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop: retry the same command about every 10 seconds, then report.
- Do NOT clean up another lane's scratch. Only `/tmp/tl-tenancy/`.

## YOUR LEVEL (L2)
You do exactly this audit and nothing else. You MUST NOT fix anything, MUST NOT edit `src/`, MUST NOT redesign the tenancy model, MUST NOT spawn further subagents. Your output is a REPORT plus scratch files you delete before finishing.

## RETURN (this exact structure — it is the whole deliverable)
1. `ACCOUNT_CONTEXT` — where it lives, every mutator call site `file:line`, and the verdict on whether production ever sets it, with the grep commands.
2. `RELATION_SCOPE_MEASUREMENT` — the actual SQL strings for (a) context set, (b) context unset, traversing `TfMessage::entities()`. Whether the tenant predicate appears. The seeding detail (two tenants, colliding `(account_type, peer_type, peer_id, id)`).
3. `FORACCOUNT_USAGE` — measured call counts by directory, `src/` hits with `file:line`.
4. `TENANT_FK_COUNT` — the number of `tf_*` tables carrying an `account_id` FK to `telegram_accounts`, plus the confirmation that the target column is `user_id`. Give the exact command.
5. `FIX_SCOPE_VERDICT` — trait / relations / AccountScope / both, argued from the code, with the reachability analysis from #2.
6. `METHODOLOGY + LIMITS` — what you measured vs inferred; where you could be wrong.

Every number must come from a command you ran. If you could not measure something, say `NOT MEASURED` and why — never estimate, never transcribe a figure you were told.

I'll start by orienting in the repo and reading the tenancy machinery.

Now let me read the test bootstrapping machinery and the Laravel 13 `Relation` source.

Now let me build the probe.

The lazy path is measured and decisive. Let me pin down the eager path, which returned an unexpected empty.

Now let me get precise `forAccount` accounting, separating the trait's static from the unrelated `RelayFactory::forAccount`/`TeleframeClient::forAccount`.

Scratch cleaned; no `src/` edit, no commit. Report follows.

---

# TENANCY SEAM AUDIT — measured report

Laravel **13.31.0** (`vendor/composer/installed.json`), PHP 8.3.33, sqlite `:memory:` with `foreign_key_constraints => true`, all 55 shipped dial migrations executed via direct `up()`. Scratch deleted.

---

## 1. `ACCOUNT_CONTEXT`

**Defined at** `src/Schema/Eloquent/AccountContext.php:17` (`final class AccountContext`, container singleton). Public API is entirely static: `current()` :24, `for(int, callable)` :41, `set(int)` :56, `reset()` :61. All instance state is private (`$current` :19, `$stack` :22) — nothing outside the class can mutate it except these four.

### Every mutator call site

```
timeout -k 5 60 grep -rn "AccountContext" --include=*.php src/
```

**In `src/` — zero mutator call sites.** The only three `src/` hits are a `use` statement, the container binding, and a config comment:

| file:line | what |
| --- | --- |
| `src/Laravel/Providers/TeleframeServiceProvider.php:81` | `use …\AccountContext;` |
| `src/Laravel/Providers/TeleframeServiceProvider.php:117` | `$this->app->singleton(AccountContext::class, fn () => new AccountContext)` — binds an *empty* instance, sets nothing |
| `src/Laravel/config/teleframe.php:94` | doc comment |
| `src/Schema/Eloquent/AccountScope.php:20` | read-only `AccountContext::current()` |
| `src/Schema/Eloquent/AccountContext.php:17` | the class itself |

Runtime paths, per-directory counts:

```
src/Teleframe/Ingest : 0
src/Teleframe/Daemon : 0
src/Laravel/Console : 0
src/Teleframe/Backfill : 0
src/Laravel/Services : 0
src/Teleframe/Handler : 0
src/Laravel/Http : 0
src/Teleframe/Control : 0
src/Teleframe/Bus : 0
```

Every `set()` / `for()` / `reset()` in the repo is in **tests** — 9 files (`tests/Schema/AccountIsolationTest.php`, `tests/Schema/PeerResolutionTest.php`, `tests/Schema/Mirror/MessageMirrorTest.php`, `tests/Mirror/{Identity,Misc,StarsBusiness,Media}MirrorTest.php`, `tests/Ingest/Queries/MessageQueryTest.php`, `tests/New/CrossAccountQueryTest.php`).

### VERDICT — the scope is INERT at runtime

**Production code never sets an `AccountContext`.** Two independent reasons the global scope never fires in production:

1. No `set`/`for`/`push` call site exists outside tests (above).
2. The only other source of a value is `config('teleframe.primary_account_id')` (`AccountContext::configDefault()` :80-96), i.e. `TELEFRAME_PRIMARY_ACCOUNT_ID` (`src/Laravel/config/teleframe.php:96`). Measured in the probe: `config.primary_account_id: NULL`, `AccountContext::current after reset: NULL`.

So `AccountScope::apply()` takes the `$accountId === null` branch (`AccountScope.php:22`) and returns **all rows**, and `forAccount()` is the only thing that ever applies a tenant filter — **to the ROOT query only** (measured in §2).

**Corroboration that this is a library, not only an internal service:** the one production consumer that documents the tenant rule, `src/Laravel/Http/Controllers/Dashboard/TgController.php:167`, says so itself — *"Every read is account-scoped through `forAccount()`, which drops the ambient `AccountScope` … and re-filters explicitly, so one account's chats can never surface under another's."* That is a workaround for the inert scope, written into the consumer.

---

## 2. `RELATION_SCOPE_MEASUREMENT`

### 2a. Does a global scope apply to a relation query? — YES, measured, and from source

`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasRelationships.php:549-560`:

```php
public function hasMany($related, $foreignKey = null, $localKey = null)
{
    $instance = $this->newRelatedInstance($related);
    …
    return $this->newHasMany($instance->newQuery(), $this, …);
}
```

`$instance->newQuery()` → `Model::newQuery()` (`Model.php:1849`) → `registerGlobalScopes($this->newQueryWithoutScopes())` (`Model.php:1882`). So the related model's scopes are registered on the relation's builder. `Relation::__construct` (`Relation.php:99`) then runs `addConstraints()`, which adds only the parent-key leg (`HasOneOrMany.php:91-99`).

### 2b. The measured SQL — two tenants, colliding `(account_id, peer_type, peer_id, id)`

Seeded: tenant **A=101** and tenant **B=202**, each with `tf_messages (id=55, peer_type=2, peer_id=900)` and `tf_messages_entities (position 0,1)`. Collide exactly on the declared key.

**(a) CONTEXT SET to 101** — `AccountContext::current() = 101`:

```
ROOT     : select * from "tf_messages" where "id" = ? and "tf_messages"."account_id" = ?
RELATION : select * from "tf_messages_entities"
           where "tf_messages_entities"."id" = ?
             and "tf_messages_entities"."id" is not null
             and "peer_type" = ? and "peer_id" = ?
             and "tf_messages_entities"."account_id" = ?
BINDINGS : [55, 2, 900, 101]
LAZY ROWS: ["messageEntityBold","messageEntityItalic"]        ← tenant A only
```

**(b) NO CONTEXT** — `AccountContext::current() = NULL`:

```
ROOT     : select * from "tf_messages" where "peer_type" = ? and "peer_id" = ? and "id" = ?
           → returned 2 rows (account_id 101 and 202)
RELATION : select * from "tf_messages_entities"
           where "tf_messages_entities"."id" = ?
             and "tf_messages_entities"."id" is not null
             and "peer_type" = ? and "peer_id" = ?
BINDINGS : [55, 2, 900]
LAZY ROWS (constructor): ["messageEntityBold","messageEntityItalic","messageEntityBold","messageEntityItalic"]
LAZY ROWS (account_id) : [101, 101, 202, 202]                ← ⬅ THE LEAK, MEASURED
```

Tenant **B**'s message, no context, traverses to the identical 4 rows `[101,101,202,202]`. **The tenant predicate appears in the relation SQL only when a context is active** — and in production none is.

**(c) CONTEXT SET to 202, root *not* hand-filtered** — the scope does the root work and the relation follows:

```
ROOT account_id            : 202
RELATION                   : … and "tf_messages_entities"."account_id" = ?
LAZY account_ids           : [202, 202]
```

**(d) `forAccount()` is ROOT-ONLY** — measured:

```
TfMessage::forAccount(101)->toSql()                    → select * from "tf_messages" where "tf_messages"."account_id" = ?
TfMessage::forAccount(101)->where('id',55)->get()->first()->entities()->toSql()
                                                         → … "peer_type" = ? and "peer_id" = ?      ← NO account_id
```

**So: the leak does NOT happen under a set context, and it DOES happen under the production default (no context).**

### 2c. Two further measured facts that bear on the fix

**The scope is applied at EXECUTION time, not at relation-build time.** The same `Relation` instance re-executed under a different context re-evaluates:

```
relation built under ctx A, executed under ctx A  → [101]
SAME relation instance re-executed under ctx B  → [202]
relation built under ctx A, context reset, then executed → [101, 202]
```

Consequence: **you cannot pin a tenant onto a `Relation` object.** The predicate is re-read from `AccountContext` on every `get()`.

**A second, unrelated defect lives in the same helper — eager loading of every `pinPeerScope` relation returns zero rows, always.** Measured query log:

```
CTX-A eager query[1]: select * from "tf_messages_entities"
    where "peer_type" is null and "peer_id" is null
      and "tf_messages_entities"."id" in (55)
      and "tf_messages_entities"."account_id" = ?       || [101]
CTX-A eager result   : []            ← 2 rows exist
NO-CTX whereHas('entities') → []
CTX-A withCount('entities') → 0
```

Cause: `pinPeerScope()` (`ResolvesMessagePeerScope.php:98-104`) reads `$this->peer_type` off **its declaring parent instance**. On the eager path the relation is built from a *blank* `Builder` model (`HasRelationships::getRelation` → `Relation::noConstraints(...)`), so the values are `null` and the legs become `IS NULL`. This is not a tenancy bug and I did not fix it — flagging it because any fix that adds `$relation->where('account_id', $this->account_id)` in `pinPeerScope()` inherits the same `IS NULL` shape on the eager path (harmless: that path is already dead), and because a `select` that omits `account_id` from the parent would silently produce the same `IS NULL`.

---

## 3. `FORACCOUNT_USAGE`

Measured with fixed-string greps (`grep -F`), separated by form because `forAccount` is also the name of three **unrelated** methods (`RelaySessionResolver::forAccount(RelayContext)`, `RelayFactory::forAccount(RelayContext)`, `TeleframeClient::forAccount(...)`).

| form | `src/` | `tests/` |
| --- | --- | --- |
| `::forAccount(` | **8 lines** | 63 |
| `->forAccount(` | **4** (all Relay, unrelated) | 25 |
| `::acrossAccounts(` | **0** | 27 |
| `->acrossAccounts(` | **0** | 0 |
| `scopeForAccount` | **2** (trait decl + docblock only) | 0 |
| `scopeAcrossAccounts` | **2** (trait decl + docblock only) | 0 |

### The 7 real trait call sites in `src/`

```
timeout -k 5 60 grep -rn "::forAccount(" --include=*.php src/
```

| file:line | call |
| --- | --- |
| `src/Laravel/Http/Controllers/Dashboard/TgController.php:180` | `TfDialog::forAccount($accountId)` |
| `src/Laravel/Http/Controllers/Dashboard/TgController.php:234` | `TfMessage::forAccount($accountId)` |
| `src/Laravel/Http/Controllers/Dashboard/TgController.php:329` | `$model::forAccount($accountId)` (`nameColumn`) |
| `src/Laravel/Http/Controllers/Dashboard/TgController.php:349` | `$model::forAccount($accountId)` (`inlineTitles`) |
| `src/Teleframe/Ingest/UpdateIngestor.php:631` | `$modelClass::forAccount($accountId)` |
| `src/Teleframe/Ingest/UpdateIngestor.php:827` | `TfUpdate::forAccount($accountId)` |
| `src/Teleframe/Mirror/Models/TfUpdateState.php:56` | `self::forAccount($accountId)` |

The 8th matching line is `src/Laravel/Services/RelayVaultTerminalFactory.php:21`, a doc comment. Unrelated same-name calls: `RelayVaultTerminalFactory.php:185`, `RelayFactory.php:35,50,71`.

**`acrossAccounts()` has ZERO call sites in `src/`** (only its own declaration at `AccountScoped.php:60` and docblock :15). **Neither `scopeForAccount` nor `scopeAcrossAccounts` is called anywhere in the repo** — they are declaration-only (`AccountScoped.php:30,40`).

Two more measured facts about the 7 call sites:

- **All 7 immediately re-add the peer legs by hand.** `UpdateIngestor.php:631-634` does `->where('peer_type',…)->where('peer_id',…)->where('id',…)`; `:827` does `->where('seq',…)->where('position',…)`. The trait's `forAccount()` filters `account_id` **only**.
- **None of the 7 traverses a relation afterwards.** Greps for `->with(`, `->load(`, `whereHas(`, `->entities`, `->views`, `->from_id` across `src/Laravel/Http`, `src/Laravel/Services`, `src/Teleframe/{Ingest,Daemon}`, `src/Laravel/Console`, `src/Teleframe/Backfill` returned **zero** hits. The single `->with('app')` in that set is `TgController.php:121` on the vault's `TelegramAccount`, not a mirror model.

**Verdict: the tenancy model is documentation plus seven root-only re-filterings, not a runtime fact.** The 10× test-vs-src ratio (63+25 vs 8+4) is the shape of a feature exercised by its own suite and bypassed by every shipped caller.

---

## 4. `TENANT_FK_COUNT`

### The target column IS `user_id` — confirmed from the executed schema

`PRAGMA foreign_key_list('tf_messages_entities')` on the migrated sqlite:

```
id=0 from=account_id -> telegram_accounts.user_id      ← the TENANT leg
id=1 from=account_id -> tf_messages.account_id
id=1 from=peer_type  -> tf_messages.peer_type
id=1 from=peer_id    -> tf_messages.peer_id
id=1 from=id         -> tf_messages.id
```

`Schema::getColumns('telegram_accounts')` → `id, app_id, label, type, user_id, owner_type, owner_id, session, bot_token, dc_id, created_at, updated_at, revoked_at`. `id` and `user_id` are distinct columns; the FK aims at **`user_id`**.

From the shipped migration text: `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:219` `private const TENANT_KEY = 'user_id';`, `:225` `PARENT_UNIQUE = 'telegram_accounts_user_id_unique'`, `:388-389` `$blueprint->foreign(self::TENANT_LEG, $name)->references(self::TENANT_KEY)`.

### The number is **264**, not 265

Exact command (run inside the probe, against the executed migrated sqlite):

```php
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'
                       AND name NOT LIKE 'sqlite_%' AND name NOT LIKE 'migrations' ORDER BY name")
              ->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    $g = [];
    foreach ($pdo->query("PRAGMA foreign_key_list('$t')")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['table'] !== 'telegram_accounts') continue;
        $g[$r['id']]['to'] = $r['to']; $g[$r['id']]['from'][] = $r['from'];
    }
    foreach ($g as $grp) { if ($grp['to'] === 'user_id') { $hits[$t] = implode(',', $grp['from']); } }
}
count($hits);   // → 264
```

| measurement | value |
| --- | --- |
| total tables | 269 |
| **`tf_*` tables total** | **265** |
| tables with an `account_id` column (any prefix) | 266 |
| **`tf_*` tables with an `account_id` FK → `telegram_accounts.user_id`** | **264** |
| `tf_*` tables with an FK → `telegram_accounts.<any other column>` | **0** |
| non-`tf_*` tables with an `account_id` column | 2 — `tg_update_routing`, `tl_user_bindings` |
| tables with **no** `account_id` column | 3 — `telegram_accounts`, `telegram_apps`, **`tf_accounts`** |

`265 → 264`: the one `tf_*` table with no tenant leg is **`tf_accounts`**. The parent lane's "265" is the `tf_*` table count, not the FK count; **264** is the FK count, and it reconciles with the migration's own docblock at `2026_10_04_000700:66-68` (`tf_with_account_id = 264`).

### Bonus measurement — 39 concrete models carry **no** scope at all

`TfMirrorModel` (`src/Schema/Eloquent/TfMirrorModel.php`) does **not** `use AccountScoped`; neither do `TfChildModel` or `MirrorChildModel`. Reflection walk of `src/Teleframe/Mirror/Models/*` + `src/Laravel/Models/*`:

```
concrete Eloquent model classes                              : 257
WITH AccountScope (traits, whole ancestry)                   : 218
WITHOUT any AccountScope                                     :  39
```

The 39: `TfAccount`, `TfIngestClue`, `UpdateRoutingRule`, `MirrorChildModel`, and 35 hand-authored mirror models — the whole `TfUpdate*` family (`TfUpdatePts`, `TfUpdatePeer`, `TfUpdatePtsCount`, …), the whole `TfChannelUpdate*` family, `TfChannelParticipant*`, `TfTodoList*`, `TfTodoListTitle`. `TfMessageEntity` **does** carry it (verified at runtime: `getGlobalScopes()` → `["…\AccountScope"]`), so this is not the cause of the leak in §2.

---

## 5. `FIX_SCOPE_VERDICT`

### The leak requires no `AccountContext` to be active, which is the production default, so it is reachable

Stated explicitly because it is the load-bearing fact: `AccountScope::apply()` is a **no-op when `AccountContext::current()` is null** (`AccountScope.php:22-24`), and **production never sets one** (§1). Measured proof: with no context, tenant A's message traversed to `[101,101,202,202]`. Any host application that reads a mirror relation gets the other tenant's rows, with no misconfiguration required.

### The options

**(c) `AccountScope`** — **no, insufficient alone.** Measured: under a set context the relation SQL *already* contains `"tf_messages_entities"."account_id" = ?` (binding 101). A global scope on the related model **is** already sufficient *when a context exists*. Changing `AccountScope` cannot help when no context exists — it has nothing to filter by. Making it non-nullable would mean inventing a default tenant, which is a semantics decision (and `AccountContext::configDefault()` already reads `TELEFRAME_PRIMARY_ACCOUNT_ID` for exactly that, which production does not set).

**(a) trait `AccountScoped`** — **no, not on its own.** The trait only boots the scope and offers `forAccount()`. `forAccount()` is measured **root-only** (§2d): `TfMessage::forAccount(101)->…->entities()` emits no `account_id`. The trait has no hook into relation construction — `bootAccountScoped()` never sees a relation. Making the trait stricter would have to be *implemented* in the relation layer anyway.

**(b) each relation** — **necessary but not sufficient alone.** Enforcing the tenant leg in `pinPeerScope*` fixes §2 completely and is self-contained. But it is enforced only on the 218 models whose relations are pinned; the **39 unscoped models** (§4) and any relation not routed through `ResolvesMessagePeerScope` stay unenforced, and nothing stops a new relation from being added without the tenant leg — which is precisely the failure mode `ResolvesMessagePeerScope`'s own docblock (:50-53) says it exists to prevent.

### RECOMMENDATION: **(d) both relation + a gate — not `(c)`**

1. **Add the tenant leg to `pinPeerScope()` / `pinPeerScopeBelongsTo()` / `pinMessagePeerScopeBelongsTo()`.** This is the fix that matters and it is measured-necessary: it is the only change that makes the relation correct with **no** context, which is the production default. It also restores the invariant the declared FK already encodes — the relation query should carry every leg of `(account_id, peer_type, peer_id, id)`, and today it carries three of four. Read `$this->account_id` (qualified for the `belongsTo` half, matching the existing style at `:174-175`). Note the `belongsTo` half must pin on the **parent** table's column, not the child's.

2. **Put `use AccountScoped;` on the missing base classes** (`TfMirrorModel` or `TfChildModel`), not on 39 individual models — that closes the 39-model hole at one rung and stops it reopening. **This is outside my lane's remit and I have not touched it**; it is a sibling-lane decision.

3. **Extend the gate, do not rely on the scope.** `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest::reachability()` (`:836`) matches a relation to a constraint via **one** column — `traverses()` (`:921-930`) does `in_array($fk, $columns, true)` and returns true on the first hit. A relation pinning 3 legs of a 4-leg FK scores the same as one pinning 1. That is why the declared FK is fully satisfied on paper while the relation query is 3/4. **The gate must compare the relation's whole leg set to the constraint's whole leg set**, or it will stay green through this class of defect. This is likely the highest-value item in the whole lane: it converts the finding from "someone noticed" into "the build refuses".

4. **Do not rely on `forAccount()` as defence.** It is root-only, called from 7 places, and `acrossAccounts()` is called from `src/` **zero** times. Production already has to re-add the peer legs by hand at all 7 sites (`UpdateIngestor.php:631-634`, `:827`); making the relation self-sufficient lets those manual legs go, but they must not be removed in the same change as the account leg is added — the relation is the only thing that can be relied on.

5. **The eager-load `IS NULL` defect (§2c) should be fixed in the same pass or filed as its own goal.** It is a separate bug with its own blast radius: every `with()` / `whereHas()` / `withCount()` over a `pinPeerScope` relation currently returns **zero rows**. It is invisible to a gate that inspects `toSql()` under the lazy path. A tenant-leg fix that only ever exercises the lazy path will not detect it.

---

## 6. `METHODOLOGY + LIMITS`

### Measured (every number above came from a command I ran)

- **All §2 SQL strings and row lists** — three throwaway Testbench test classes in `/tmp/tl-tenancy/`, run with `vendor/bin/phpunit --no-configuration --bootstrap tests/bootstrap.php <file>`; each printed to STDERR. `tests/Schema/TestCase.php` as base, the `RunsMigrations` trait's `foreign_key_constraints => true` + `seedIngestTenant()` pattern applied, migrations executed by direct `up()` over `UpdateIngestor::migrationPaths()` (not `artisan migrate` — `EveryForeignKeyIsReachableThroughARelationTest.php:145-147` records that the console kernel does not boot on this worktree). No repo file was created or edited; scratch deleted, `git status` unchanged from lane entry.
- **§1, §3** — `grep` / `grep -F` counts over `src/` and `tests/`.
- **§4** — `PRAGMA foreign_key_list` + `PRAGMA table_info` over `sqlite_master` on the executed schema; `Schema::getColumns('telegram_accounts')`.
- **§4's 39 unscoped models** — a reflection walk over `class_uses_recursive()`.
- **Laravel's relation-scope mechanism** — read from `HasRelationships.php:549-560`, `Model.php:1849/1882`, `Relation.php:99`, `HasOneOrMany.php:91-99` in the installed `vendor/laravel/framework` (v13.31.0), then confirmed by measurement rather than trusted.

### Inferred, not measured

- That **a host application** is the traversing party. I measured that no file under `src/` traverses a mirror relation in any runtime path; this is a Composer package, so the traversal necessarily happens in consumer code. Whether a specific consumer does so is **`NOT MEASURED`** — outside this repo.
- That adding `$relation->where('account_id', $this->account_id)` to `pinPeerScope()` fixes the leak. Sound from the measured SQL, but not executed — I am read-only on `src/`.
- The claim that the eager `IS NULL` shape affects every `pinPeerScope` relation. I measured it on `TfMessage::entities()`. The mechanism is shared by the trait, but I did not enumerate all 30+ call sites.

### Where I could be wrong

- **sqlite, not MySQL/Postgres.** All §2/§4 evidence is sqlite `:memory:` with the shipped dial. The repo's own `2026_10_04_000700` docblock reports its count measured on both MySQL 8.4.11 and sqlite and got 264 on each, which is reassuring but is a transcribed claim, not my measurement. FK enforcement behaviour and `IS NULL` semantics could differ on a real engine.
- **`TELEFRAME_PRIMARY_ACCOUNT_ID` unset in my harness.** If a deployment sets it, `AccountContext::current()` returns that value and §2(a) applies instead of §2(b) — the leak is then confined to the one configured tenant vs all others, not all-pairs. I did not test with the env var set. **`NOT MEASURED`.**
- **Two tenants only.** Collisions were constructed on `(account_id, peer_type, peer_id, id)` with identical peer legs, which is the worst case and matches the declared key. I did not test partial overlaps (e.g. same `id`, different `peer_id`) or N-tenant fan-out.
- **`foreign_key_constraints => true` is load-bearing in my harness.** I copied the `RunsMigrations` doctrine deliberately — SQLite's default is `PRAGMA foreign_keys = 0`, so an unset key would have let my colliding seeds land regardless of tenant correctness and every §2 result would have been about an unchecked database.

### Cross-lane note

`tests/Mirror/TenantBoundaryOnMessageRelationsTest.php` is **untracked** (`??`) — a sibling lane's work, which I did not touch and do not own. Reading it, it independently asserts the same three things I measured: that `entities()` returns only the tenant's own rows, and explicitly `test_the_leak_needs_no_account_context_to_be_reachable()`. It also covers `TfBusinessChatLink::entities()`, the same structural defect on a second table — which corroborates my §5 recommendation that the fix belongs in the trait method rather than in one relation.
