You are an L4 read-only code-audit subagent. Repo: /home/me/Documents/projects/teleframe (PHP, branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any = total failure):
- NEVER edit/create/write/stage/commit/revert/stash/checkout ANY file.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER touch a database.
- READ ONLY. Only run read commands, each bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE you must report, not a silent retry.

YOUR SLICE: **MASS ASSIGNMENT + ATTRIBUTES/ACCESSORS THAT CAN THROW**.

FILES IN SCOPE:
- src/Schema/Eloquent/ (base classes)
- src/Teleframe/Mirror/Models/ (252 hand-written files)
- src/Schema/Generated/Models/ (258 generated files)
- plus whatever writer/ingest path you need to trace

ESTABLISHED FACTS (verify, don't just trust):
- EVERY mirror model uses `protected $guarded = [];` — ~250 files in Mirror/Models and ~258 in Generated/Models, emitted by `src/Schema/Generator/ModelGenerator.php:263` and `:584`. No model uses `$fillable`.
- A subset of hand-written models DO declare `$fillable` including `'account_id'` — e.g. TfUpdateState, TfUpdateRouting, TfUpdateMessage, TfChannelUpdate, TfChannelParticipant*, TfTodoList*, TfUpdateDifference*, TfUpdateDate, TfUpdatePeer, TfUpdateFrom, TfUpdateAction, TfUpdateRoutingDate, TfUpdateRoutingSeqStart, TfUpdateRoutingAck, TfUpdatePts, TfUpdateQts, TfUpdatePtsCount, TfUpdateMaxId, TfUpdateFolderId, TfUpdateChat, TfUpdateChannel, TfUpdateStillUnreadCount, TfUpdateStatus, TfUpdateMessages, TfUpdateTopMsgId, TfUpdateDifferenceDate/Pts/Seq/State, TfChannelUpdateDialog/Timeout/Pts.
- `Model::preventSilentlyDiscardingAttributes()` — grep the whole `src/`. I found ZERO call sites. Confirm.
- `Model::unguard()` — grep. I found ZERO call sites. Confirm.
- The apparent writer is `src/Laravel/MirrorIngesterFactory.php:170`: `return (new $modelClass)->forceFill($payload);` — `forceFill` BYPASSES mass-assignment guarding entirely.

TASK A — MASS ASSIGNMENT. Establish the real call graph, rigorously:
1. Read `src/Laravel/MirrorIngesterFactory.php` in full, especially around line 170 and its `build()` / `buildResultRoute()` entry points.
2. What is `$payload`? Trace it back to its origin. Is it a TL-decoded, schema-validated array, or can it carry attacker-controlled keys? Follow it back through `src/Teleframe/Ingest/` (UpdateIngestor.php, MirrorChunkSync.php, MirrorResultIngester.php).
3. CAN A RAW WIRE PAYLOAD REACH `forceFill` WITH AN ATTACKER-CONTROLLED KEY SET? Specifically: **is `account_id` in that payload controllable?** If a Telegram server (or a MITM, or a malicious/fake Telegram DC, or an obfuscated2 relay — note this repo has a `Control` relay module that "sits in the middle") can inject an `account_id` key into a mirror row, that writes a row into ANOTHER TENANT's account — the single most severe possible finding here. Establish it with the actual call path, quoting each hop.
4. Is `$payload` filtered/whitelisted anywhere before `forceFill`? Look for a chunk decomposer, a route table, a column projection. Quote what you find.
5. SEPARATELY: for the models that declare `$fillable` containing `account_id` — grep who calls `create()`/`update()`/`fill()` on THOSE specific classes. If nothing writes them via mass assignment, the `$fillable` is inert (note: `$fillable` and `$guarded` are mutually exclusive per-model, so a model with `$fillable` is NOT `$guarded = []` — verify this for e.g. TfUpdateState, which had BOTH listed? resolve any conflict).
6. Does any HTTP request / controller / webhook path reach a mirror model create/update? Check `src/Laravel/Http/`, `Route::telegramWebhook`, any form request. Trace it.

TASK B — ACCESSORS / ATTRIBUTES THAT CAN THROW.
The mirror stores rows written by DIFFERENT TL constructor variants, so a column can legitimately be NULL or ABSENT for a given row.
1. Enumerate EVERY `getXAttribute` and `Attribute::make()` in the layer:
   `grep -rn "get[A-Za-z]*Attribute\|Attribute::make" src/Teleframe/Mirror/Models/ src/Schema/Eloquent/ src/Schema/Generated/Models/`
2. For each, look for: arithmetic on a nullable column, array access `[]` on a nullable, `json_decode` of a possibly-null column, string offset/`substr` on a nullable, `explode` on a nullable, division by a possibly-zero column, reading a relation property that may be null.
3. CONSTRUCT THE CONCRETE PARTIAL ROW that triggers it. E.g.: a message row written by the `messageEmpty` TL constructor has no `message` text column set; a peer row written by `peerUser` vs `peerChat`; a `messageService` row landing in `tf_messages_service` (13 columns) while `tf_messages` (22 columns) is the wider table — the codebase mentions `MessagesUnion` UNION ALLs them with explicit projection padding missing columns with NULL. That padding is EXACTLY the kind of thing that hands an accessor a NULL where it expects a value. Investigate `MessagesUnion` and any UNION projection hard.
4. Any `casts` entry whose READER throws on a malformed stored value (e.g. `'json'` cast on a column holding hex, `'array'` cast on NULL).

METHOD — MOST IMPORTANT PART:
A defect in generated code is only REAL if (a) REGENERATION PRESERVES IT (find the generator: `grep -rn "class ModelGenerator" src/`, likely `src/Schema/Generator/ModelGenerator.php`) and (b) THE SHIPPED DIAL EXHIBITS IT. For every suspicion, ACTIVELY TRY TO REFUTE IT — state the attempt and its outcome.

Classify each finding as GENERATED-AND-SHIPPING / GENERATED-AND-INERT / HAND-WRITTEN.
Note: `src/Teleframe/Mirror/Models/*` has NO `@generated` marker — all 252 are hand-written. `src/Schema/Generated/Models/*` carries the header `// GENERATED — do not edit`.

RETURN FORMAT (dense, no preamble):
1. **The definitive answer: is `account_id` mass-assignable on any mirror model, and can an attacker-controlled payload reach it?** Quote the full call path hop by hop.
2. Whether `preventSilentlyDiscardingAttributes()` / `unguard()` are ever called, and whether any caller depends on that error being thrown.
3. Numbered findings: SEVERITY · file:line · quoted declaration · the concrete payload/partial row that triggers it · classification · confidence · refutation attempt + outcome.
4. The complete accessor inventory with per-accessor verdict.
5. "RULES OUT" — suspicions chased and killed, one line each.
Be rigorous and honest. A short list of confirmed real defects beats a long list of speculation. Do not pad.

I'll start by reading the key files in scope.

Zero call sites in `src/`. Let me read the rest of the factory and trace the call graph.

The key line is 160 — `account_id` is **overwritten**, not merged. Let me verify the exact ordering and the nested path at 504.

Critical finding: line 160 **overwrites** `account_id`. Let me verify the decomposer and writer don't reintroduce it, and fix my comm command.

`account_id` is overwritten at line 160. Let me verify the nested path and the writer's column pre-filter, plus the model→row conversion.

Critical distinction: the DB write uses `$fact['rows']` from the decomposer, not the model. Let me verify the decomposer's filtering and `account_id` handling.

The DB write is DDL-filtered and `account_id` is set by the caller. Now let me trace `$accountId`'s origin and whether the model is ever persisted.

Accessor inventory is essentially empty. Let me verify casts, mutators, and the MessagesUnion padding hypothesis.

No JSON/array casts in scope. Let me inspect MessagesUnion for the NULL-padding hypothesis.

MessagesUnion pads with NULL. Let me check its consumers and whether any cast can throw on that NULL.

MessagesUnion uses raw `DB::table` — no Eloquent, no casts, no accessors. Let me check base classes and HTTP reachability.

Let me confirm TgController is read-only, and check the webhook controller.

TgController is read-only (all SELECT queries). Now let me verify the webhook controller's path and check the `$fillable` models' actual write path.

The model is only dispatched as an event, never saved. Let me check `UpdateStored` consumers and `PeerResolution`.

Let me verify the two listeners don't persist, and check the Relay account-id path.

The generator DOES emit `'json' => 'array'`. Let me check whether any shipped model has it and whether the DDL can hold non-JSON.

Audit complete. All facts verified against the live tree.

---

## 1. THE DEFINITIVE ANSWER: **`account_id` is NOT mass-assignable by an attacker, and cannot be hijacked cross-tenant.**

The premise that `forceFill` is the writer is **wrong**, and the difference is the whole finding.

**Two independent layers both pin `account_id` to a server-side integer.**

**Hop1 — the closure overwrites, it does not merge.** `src/Laravel/MirrorIngesterFactory.php:157-170`:
```php
static function (array $payload) use ($modelClass, $accountId, $table) {
    unset($payload['_']); // ctor marker is not a column
    $payload['account_id'] = $accountId;   // ← unconditional ASSIGNMENT, line 160
    $payload = self::expandPeers($payload, $table->peerColumns);
    return (new $modelClass)->forceFill($payload);   // line 170
}
```
`$payload['account_id'] = $accountId` is a **scalar assignment**, not `$payload += ` and not a conditional. Any wire-supplied `account_id` key is destroyed here unconditionally, *before* `forceFill` ever sees the array. This holds even for the pathological key `account_id` nested inside an object — `forceFill` only reads top-level keys.

**Hop 2 — the hydrate closure receives the RAW payload, but the DB write never touches it.** `MirrorUpdateIngester::ingest()` (`src/Teleframe/Ingest/MirrorUpdateIngester.php:56-66`):
```php
$fact = $this->decomposer->decompose($table, $accountId, $payload);
$write = $this->writer->write($db, $fact['rows']);   // ← DB WRITE uses $fact['rows'], NOT $payload
if ($write['inserted'] > 0) {
    $model = $hydrate($payload); // ← forceFill happens HERE, post-write
```
The `forceFill`'d model is **never persisted**. It is passed to `RoutingEventGateway::emit()` → `new UpdateStored($model, $accountId)` → dispatched as an event and read-only by three listeners. Verified zero `save()`/`create()`/`update()`/`fill()` in `UpdateStoredCentrifugoListener`, `UpdateStoredTstoreListener`, `UpdateDispatcher`, `HandlerSink`. The only `forceFill` calls in `src/` that *do* persist are in `src/Teleframe/Identity/TlUserBinding.php:101,133,228` — out of scope, and each takes a literal array, not wire data.

**Hop 3 — the decomposer independently seeds and protects `account_id`.** `src/Schema/Mirror/MirrorFactDecomposer.php:165` and `:184`:
```php
$row = ['account_id' => $accountId];          // line 165 — seeded first
...
if ($column->name === 'account_id') {
    continue; // scoping key, set by the caller    ← line 184-185, payload can NEVER overwrite
}
```

**Hop 4 — the writer DDL-filters.** `MirrorFactWriter::write()` (:671-693) drops any column not in the live `getColumnListing()`.

**Hop 5 — `$accountId` origin.** `IngestConsumer.php:469`: `($this->mirrorIngester)($entry['update'], (int) $entry['account_id'])`. The account comes from the **Redis stream envelope**, produced by `StreamSchema::decode()` (:88-99) from the account's own daemon, not from the wire payload. The wire payload is `$entry['update']` — a separate field.

**Verdict: a fake DC, a MITM, or the `Control` relay cannot inject `account_id`.** Refutation attempt: I searched for a path where the wire payload *is* the envelope, or where the decomposer is bypassed. `MirrorResultIngester` (the RPC-result route) never uses `forceFill` at all — it goes decomposer→writer only. The `Control` relay (`RelayTerminal.php`) contains **zero** references to `mirrorIngester`/`ingest(` — the relay does not write the mirror. **Cross-tenant injection is not reachable.**

## 2. `preventSilentlyDiscardingAttributes()` / `unguard()`

**Both are called ZERO times in `src/`.** Confirmed by grep across `src/ bin/`. The only `unguard()` calls are 14 in `tests/Store/` and `tests/Teleframe/`, all against `TfStoreBucket`/`TfStoreObject`/`TfStoreMedia` — the `Store` module, not Mirror.

**No caller depends on the error being thrown.** Nothing catches `MassAssignmentException`, `MassAssignmentResponseException`, or `DiscardedAttributeException`. Grep found zero. Confirmed no test asserts on either exception class.

## 3. NUMBERED FINDINGS

### F1 — INFORMATIONAL / NOT-A-DEFECT · `MirrorIngesterFactory.php:160` + `MirrorFactDecomposer.php:184`
The double-pin of `account_id` is **correct and load-bearing**, not redundant. Removing either one would be safe (the other remains), which is why the code survives. Classification: **HAND-WRITTEN**. Confidence: high. Refutation: verified both layers are reachable on both ingest surfaces (`build()` and `buildResultRoute()`); neither can be bypassed.

### F2 — LOW · `src/Schema/Generator/ModelGenerator.php:153` — dead cast mapping
```php
'json' => 'array',
```
**The generator maps SQL `json` columns to Laravel's `'array'` cast — which THROWS `JsonEncodingException` on a malformed stored value — but no shipped generated model has a json column.** Measured: `grep -rhoP "=>\s*'[a-z_]+'" src/Schema/Generated/Models/ | sort | uniq -c` returns **only** `int` (1183), `boolean` (449), `string` (380), `datetime` (7), `float` (4). `grep -rln "=> 'array'" src/Schema/Generated/Models/` → **0 files**.
Classification: **GENERATED-AND-INERT**. Confidence: high. Refutation attempt: I checked whether the mirror DDL declares any `json` column that the generator would have picked up — it does not; no shipped mirror table has one. **Would become real the day a `json` mirror column is added to the shipped DDL**, at which point a `byte`-decoded TL field aimed at it would throw on read. Latent, not shipping.

### F3 — INFORMATIONAL · `$fillable` vs `$guarded` mutual-exclusivity, RESOLVED
Your flagged conflict does not exist. Verified empirically: of the 37 `Mirror/Models` files declaring `$fillable`, **zero** also declare `$guarded`. `TfUpdateState` declares `$fillable` only (`grep -c 'guarded'` → `0`). Breakdown of all 252: **212** `$guarded = []` (the only distinct value present), **37** `$fillable`, **3** with neither (`MirrorChildModel`, `PinsDeclaredForeignKeyLegs`, `ResolvesMessagePeerScope` — trait/base files, correctly skipped by `modelClassFor()`'s `class_exists` filter).

**The 37 `$fillable` models are `$fillable`-only, and Laravel's default `protected $guarded = ['*']` applies** (verified at `vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/GuardsAttributes.php:25`). So they are **more** restricted than the `$guarded = []` majority, not less.

**They are inert.** I grepped every file importing `Mirror\Models` in `src/` for `::create(`/`->fill(`/`->update(`/`forceCreate` → **zero hits**. `TfUpdateState::syncSnapshot()` is called only from `tests/Mirror/UpdatesMirrorTest.php:237-238`. No `$fillable` model has any production writer. `'account_id'` in those lists is unreachable by construction.

### F4 — INFORMATIONAL · HTTP reachability: NEGATIVE
Traced both entry points:
- **`Route::telegramWebhook`** (`TeleframeServiceProvider.php:963`) → `TelegramWebhookController::__invoke()` (:20) → `TelegramUpdateReceived::dispatch($payload, $botToken)` (:69). It imports **no Mirror model** and performs **no** `create`/`fill`/`update` on any Eloquent model.
- **`src/Laravel/Http/Controllers/Dashboard/TgController.php`** imports 7 Mirror models (`TfChannel`, `TfChat`, `TfDialog`, `TfMessage`, `TfUsers*`) — all **read-only**. Every method (`chats`, `previews`, `titles`, `userNames`, `nameColumn`, `inlineTitles`) is a `select()`; the only `create` hit in the file is `Carbon::createFromTimestamp` (:387).

**No HTTP request, controller, webhook, or form request reaches a mirror model create/update anywhere in `src/`.**

## 4. COMPLETE ACCESSOR INVENTORY

The premise of a large accessor surface is **false**. Full enumeration:

| # | Location | Kind | Verdict |
|---|---|---|---|
| 1 | `PinsDeclaredForeignKeyLegs.php:391,412,434` (both copies) | `getAttribute()` **calls** inside a relation builder, not a definition | **SAFE.** Returns `null` on a NULL column; passed as a `where()` value, producing `IS NULL`. No arithmetic, no array access, no throw. |
| 2 | `PeerResolution.php:64` | `getAttribute()` call, explicitly null-guarded | **SAFE.** `if ($long === null \|\| $long === 0) return null;` — the null case is handled before `PeerIdTool::decode((int) $long)`. |
| 3 | `TfMessageReplyMarkupRows.php:101` | `getAttribute()` call in `buttons()` | **SAFE.** Same as #1 — `where($leg, null)` → `IS NULL`. |

**`get[A-Za-z]*Attribute` definitions: ZERO. `Attribute::make()`: ZERO. `setXAttribute` mutators: ZERO** (the single `setAttribute` at `TfUpdateState.php:61` is a *call*, inside `syncSnapshot`, iterating a hardcoded `POINTS_FIELDS` const).

**No `casts` reader can throw on a malformed stored value.** Measured cast vocabulary in `Mirror/Models`: `integer` (501), `int` (438), `boolean` (316), `bool` (126), `string` (4), `float` (4). None of these throws on any input — `int`/`string`/`bool`/`float` casts are total functions. No `'json'`, `'array'`, `'object'`, `'collection'`, or `'encrypted*'` cast exists anywhere in scope.

### MessagesUnion NULL-padding — RULES OUT
`MessagesUnion::forPeer()` (`src/Teleframe/Repositories/MessagesUnion.php:102-114`) builds `DB::table('tf_messages')->select(...)->unionAll(DB::table('tf_messages_service')->select(...))`, padding missing columns with `DB::raw('NULL AS '.$column)` (:137). Your hypothesis that this hands a NULL to a throwing accessor is **well-founded in principle but has no landing site**: `DB::table()` returns a **Query\Builder**, which hydrates `stdClass` — there is **no Eloquent model, no `$casts`, and no accessor** in the read path. The padding reaches `stdClass` properties only. Consumers are `tests/Schema/Mirror/MessagesUnionTest.php`. **SAFE.**

## 5. RULES OUT

- **Cross-tenant `account_id` injection via fake DC / MITM / relay** — killed at `MirrorIngesterFactory.php:160` (assignment, not merge) *and* independently at `MirrorFactDecomposer.php:184` (payload `account_id` explicitly skipped).
- **`forceFill` as the DB writer** — killed: `MirrorUpdateIngester.php:57` writes `$fact['rows']`; the `forceFill`'d model at :66 is post-write and event-only.
- **`Control` relay writing the mirror** — killed: `grep` for `mirrorIngester|ingest(` in `RelayTerminal.php` → zero hits.
- **Reflection-generated / `TlUserBinding` forceFill as a wire path** — killed: all three sites take literal arrays.
- **The `$fillable` models being writable** — killed: zero mass-assignment callers in `src/`; only test callers.
- **`$fillable` + `$guarded` coexisting on one model** — killed: empirically zero of 37.
- **`AccountScope` silently not filtering** — **true but pre-existing and documented.** `AccountContext::set()`/`::for()` have **zero callers in `src/`**, so the global scope is a no-op. `TfMirrorModel.php:22-24` documents this explicitly and mitigates it correctly: the tenant leg is pinned on **every relation** via `PinsDeclaredForeignKeyLegs`, placed on the **base class** specifically so `SchemaRegenerator::wipe()` cannot erase it. Not a finding in my slice — flagging as context only, and it is a *read*-side gap with an intentional mitigation.
- **`json` cast throwing on malformed value** — killed as not shipping (0 shipped json columns); retained as F2 latent.

## BOTTOM LINE

**No confirmed real defects.** The single highest-severity hypothesis (cross-tenant row injection) is **architecturally prevented by two independent layers**, and I traced the full hop chain to establish it rather than infer it from `$guarded`. The mass-assignment surface is entirely inert: `$guarded = []` on 212 models is not reachable by any HTTP, webhook, or relay path, and the 37 `$fillable` models have no writer at all. The accessor surface is effectively empty — **zero** accessors or mutators exist in scope, and every `getAttribute()` call site is null-safe. The one real (latent, non-shipping) item is **F2**: the generator maps SQL `json` → Laravel `'array'`, a throwing reader, but no shipped column triggers it.
