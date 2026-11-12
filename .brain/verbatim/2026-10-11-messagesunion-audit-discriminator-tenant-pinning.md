You are an L3 read-only code-audit agent in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`, DIRTY tree shared with ~25 other agents).

## ABSOLUTE RULES (violating any is a total failure of your task)
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only read commands (ls, cat, sed -n, grep, wc, find, git show, diff). `php -l` is a syntax-only check that writes nothing — allowed.
- BOUND every command: `timeout -k 5 <secs> <cmd>`, secs between 10 and 40. Exit 124 = NAMED FAILURE to report, not silent retry.

## YOUR SLICE — the repository/union layer
Primary target: `src/Teleframe/Repositories/MessagesUnion.php` (5997 bytes) — the ONLY file in that directory.
Secondary: any query builder / repository / union abstraction these models are read through. Search wider with:
- `grep -rln "MessagesUnion" src/ tests/`
- find other unions/query helpers: `grep -rln "unionAll\|->union(\|addSelect\|fromSub" src/` , and any `*Repository*.php`, `*Union*.php`, `*Query*.php` under `src/Teleframe/` and `src/Laravel/`.
- The consumer of the union: `src/Teleframe/Repositories/MessagesUnion.php` is described as a "repository union over message types". Find WHO calls it (grep) and what it feeds.

Also in scope: `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` (179 lines) — a trait that resolves message peer scope and delegates to `PinsDeclaredForeignKeyLegs`. Read it fully.

## WHAT TO HUNT

### 1. THE DISCRIMINATOR
Find the exact discriminator logic in `MessagesUnion`. Quote it with file:line.
- Which column discriminates? (`peer_type`? `type`? a `constructor` column? a `sender_id`?) What is the FULL set of subtype values it branches on, and WHERE does that set come from — a hardcoded list, a DB enum, the schema catalog, or a generated constant?
- **Compare the branch set against the real set of subtypes in the shipped migration.** Find the migration that creates the message table (grep `src/Laravel/Migrations/` and `src/Schema/Generated/` for `tf_messages` and the peer tables). If the discriminator's branch set omits a subtype that exists in the dial, an omitted subtype means rows silently vanish from the union (an under-count that no test would notice, because the query returns rows — just fewer).
- If the discriminator value can be a value the code does not know (a NEW Telegram constructor the catalog has but the union does not), what happens — silently omitted, thrown, or wrong subtype returned? Construct the concrete value.
- Is the discriminator NULLable in the DDL? If so, what does the union do with `peer_type IS NULL` rows — include them (double-count risk), drop them (omission), or mis-attribute them to a default subtype (wrong subtype)?

### 2. WRONG SUBTYPE / OMITTED SUBTYPE / DOUBLE-COUNT
These are three DISTINCT bugs — find each or rule each out:
- **WRONG SUBTYPE**: a row of subtype A can be returned by the branch for subtype B. Check every join predicate: is the join condition actually the discriminator, or only PART of the composite key? The mirror uses composite keys (account_id, peer_type, peer_id, ...) — a join on `peer_id` WITHOUT `peer_type` will cross-join subtypes, because `peer_id` values are only unique WITHIN a peer_type. THIS IS A PRIME SUSPICION: grep every join in MessagesUnion and check whether the peer discriminator is in the ON clause or only in the WHERE.
- **OMITTED SUBTYPE**: a subtype whose table exists and is populated but has no branch in the union.
- **DOUBLE-COUNT**: a row qualifying for MORE THAN ONE branch (e.g. a message that is both a normal message and a service message, or matched by two branches with an OR rather than an exclusive discriminator). If branches are `unionAll` rather than `union`, overlap DUPLICATES rows rather than deduplicating — verify which is used and what the overlap set is. Also: `unionAll` + a `LIMIT`/`ORDER BY` applied to the union is a classic bug (the limit binds to the last SELECT, not the union) — check for `orderBy`/`limit` on a union query.

### 3. N+1 SHAPE
Does resolving N messages of mixed types issue a QUERY PER SUBTYPE PER ROW? That is: N messages × K subtypes queries, instead of K queries.
- Look for a foreach over rows that calls a relation (`->amount()`, `->entities()`, a `hasOne`) inside the loop instead of `with()` / `eagerLoad`.
- Note the KNOWN constraint in this repo: eager loading is deliberately NOT pinned by the `PinsDeclaredForeignKeyLegs` trait because under `Relation::noConstraints()` (which `eagerLoadRelations()` wraps every construction in) the parent model is a blank `newInstance()`, all attributes are null, so pinning emits `account_id is null` and every eager load returns ZERO ROWS. So if MessagesUnion uses `with()`, the tenant leg is dropped AND (per the trait docblock) `pinPeerScope` relations "already returned zero rows eagerly, via IS NULL peer legs". VERIFY this concretely against MessagesUnion: does it eager load? if so, do the relations resolve at all?
- Count the actual queries for a 100-message mixed-type batch. If you cannot run the app, reason it out precisely from the code and say so.

### 4. ACCOUNT SCOPING OF THE UNION
The repo's tenant-isolation story: every mirror relation is pinned to `account_id` by the `PinsDeclaredForeignKeyLegs` trait, and the global `AccountScope` is documented as a NO-OP because `AccountContext::set()`/`::for()` have ZERO callers in `src/`. VERIFY that claim yourself: `grep -rn 'AccountContext::\(set\|for\|current\)' src/`.
- Therefore: does `MessagesUnion` — which presumably builds raw query joins, NOT Eloquent relations — carry an `account_id` predicate AT ALL? A hand-written join/query that bypasses the trait's relation seams gets NO tenant pin. THIS IS THE HIGHEST-VALUE SUSPICION IN YOUR SLICE. If the union's WHERE clause has no `account_id`, or has it only on one side of a join, it reads across tenants.
- Construct the concrete trigger: two `telegram_accounts` rows A and B, one message each with the SAME `peer_id`; a union query with no/partial account predicate returns both.

### 5. `ResolvesMessagePeerScope`
Read `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` fully.
- It is described as a "thin delegate" to `PinsDeclaredForeignKeyLegs`. Verify the delegation is actually equivalent — does it forward ALL the legs it should, or drop one? Compare against the trait's own docblock which says the original hand-written version "pinned the parent's column by name and therefore never constrained the child's own PREFIXED column at all" (e.g. `TfMessageMedia`'s `message_peer_type` vs parent's `peer_type`). Check whether the delegate still has any by-name pinning left.
- Count its call sites: `grep -rn 'pinPeerScope' src/ | wc -l`.

## METHOD — REFUTE EVERYTHING
A "defect" in generated or shared code is only real if you can show (a) the code path is actually reachable in production, and (b) the shipped migration/dial exhibits the condition. Much of this layer is generated — check for a `@generated` marker; `git log`/`git diff` may show other agents' in-flight edits, so do NOT trust the working tree to be stable and do NOT modify it.
For each suspicion: state your refutation attempt and its outcome. Distinguish REACHABLE-AND-SHIPPING from UNREACHABLE-OR-INERT.

You MAY delegate to your own subagents (you are L3 → children are L4, one more level to L5 cap is allowed). Prefer parallel siblings over serial work. If you delegate you MUST collect all their results before finishing.

## RETURN FORMAT (dense, no preamble)
1. **Numbered findings**: SEVERITY (critical/high/med/low) · file:line · quoted code · the concrete data/payload that triggers it · reachable-or-not · confidence · refutation attempt + outcome.
2. A precise answer to: does `MessagesUnion` constrain `account_id`? Quote the exact WHERE/JOIN clauses. If NO or PARTIAL, that is your top finding — give the exact fix shape (do not apply it).
3. **"RULES OUT"** — suspicions chased and killed, each with the one-line reason.
4. Answer explicitly: what is the discriminator column and its complete branch set? Is it exhaustive vs the shipped migration? Is `union` or `unionAll` used? Any `orderBy`/`limit` on the union?

Be rigorous and honest. A few confirmed real defects beat a long list of speculation. Do not pad.

I'll start by reading the primary target and mapping the slice.

Now let me fan out on independent hunts while I keep the primary file.

All three children collected. Here is the synthesis.

---

# AUDIT — `src/Teleframe/Repositories/MessagesUnion.php` + `ResolvesMessagePeerScope`

Slice context: `src/Teleframe/Repositories/` contains **exactly one file** (`MessagesUnion.php`, 142 lines). No `@generated` marker on it — hand-written. Working tree is dirty with other agents' edits (`git status`: 12 modified/untracked paths, incl. `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Schema/schema/mirror-shape.json`); I did not trust or touch it.

---

## 1. FINDINGS

### F1 — MED/HIGH · wrong line citations, self-contradicted30 lines later
`src/Teleframe/Repositories/MessagesUnion.php:23-24`
```
*   (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php,
*   tf_messages at :84, tf_messages_service at :414):
```
Verified against the migration: `sed -n '84p'` → `*` (a docblock line); `sed -n '414p'` → `$table->boolean('comments')->default(false);`. The real sites are **:174** and **:715** — which the file's own Provenance line **:57** states correctly (`...create_tf_messages_tables.php:174,715`). Same drift at **:18/:61** citing `MirrorCtorSplitter.php:31-64` (real `apply()` body is `:27-86`, the intersect at `:41`).
- Trigger: an auditor/agent following `:20-21` lands on a comment and on `tf_messages_replies`'s `comments` column.
- Reachable: yes, it ships as the file's first evidence header.
- Confidence: **high** (verified by line extraction).
- Refutation attempt: looked for a v-offset — no; the two citations in the same file disagree with each other, so one is wrong and the `:57` one is provably right.
- Fix shape (not applied): `:84`→`:174`, `:414`→`:715`, `:31-64`→`:27-86`.

### F2 — MED/HIGH · the "UNION ALL cannot duplicate" argument rests on an unproven premise the repo elsewhere refuses to assert
`MessagesUnion.php:53-55`
```
* Telegram keeps the two id spaces disjoint (a peer message and a service
* message never share an id), so UNION ALL cannot duplicate and the
* `orderByDesc('id')` on the outer query is a true merged timeline.
```
- **For:** echoed at `TfMessage.php:17`, `MirrorCtorSplitter.php:11`, `docs/schema/model-build-order.md:282`.
- **Against / absent:** **no test, fixture, seeder, or catalog statement exhibits a `message` and a `messageService` sharing an id in the same peer.** `MessagesUnionTest.php:54-58` seeds ids `1,5` (messages) and `3` (service) — all distinct, so the test never exercises the property it depends on. There is no discriminator partition in the write path: `UpdateIngestor.php:559` `$id = (int) ($payload['id'] ?? 0);` is one line executed for both kinds; only `$table` (`:556`) varies.
- Two sibling comments in this repo take a *different* position: `SafeDelete.php:127-129` — "`message` and `messageService` are two curated surfaces over **one id space**"; `BackfillCommand.php:58-60` — *"duplicates impossible due to disjoint id spaces guaranteed by Telegram" — no such guarantee exists.*
- **Honest scoping of that rebuttal:** `BackfillCommand` refutes **global** disjointness (`(account_id,id)`), not **per-dialog** disjointness; `SafeDelete` describes delete-reachability, not allocation. So the per-dialog claim is **UNPROVEN but not refuted** — the defect is an unsourced load-bearing assertion, not a demonstrated bug.
- Concrete trigger if it ever fails: peer `(account 7, peer_type 1, peer_id 42)` holds `message#5` and `messageService#5`. `forPeer(7,1,42)` returns **two rows with `id=5`**; a caller doing `$rows->keyBy('id')` (the natural shape for a merged timeline) silently drops one; `orderByDesc('id')` tie-breaks arbitrarily and the merged order is no longer a total order.
- Reachable: **not** via any shipped entry point (see F8) — it is shipped *public API* on a published package.
- Confidence: high that the claim is unproven; low that the premise is false.

### F3 — MED · real operator-precedence bug in the tenant-pin trait (Mirror layer only)
`src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:357`
```php
if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
```
`??` binds **looser** than `===`, so this parses as `$fc[$i] ?? (null === self::TENANT_KEY)` — the condition is `truthy($fc[$i])`, i.e. **any non-null foreign column**, not `=== 'user_id'`. The sibling copy at `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:330` has the correct parenthesised form `(($declared['foreign_columns'][$index] ?? null) === self::TENANT_KEY)`.

Verified empirically (`php -r`, no files written):
```
shipped ordering [account_id,peer_type,peer_id,id] → 'account_id'   (accidentally correct)
NULL-leading [null,peer_type,account_id,id]      → 'peer_type'    (WRONG leg)
```
- Effect: `tenantLegName()` returns the wrong child column, so `tenantOnlyLeg()` (`:334-344`) pins a wrong leg for the ~9 two-hop-shortcut relations named at `:285-305`. A wrong pin is **over-restrictive (empty result set), not a cross-tenant leak** — this fallback can only ever *add* a constraint.
- Reachable: lazy-path relation construction is live, but the fallback only fires when a relation matches **no** declared child→parent constraint, and with the shipped DDL the FKs always lead with `account_id`, so it does not misfire today.
- Confidence: **high** on the defect; **high** that it does not currently misfire.
- **Correcting a sub-agent's report:** it claimed the value "is always a boolean, never a string" and that the fallback is "permanently dead". Both are wrong — the string is returned and the truthiness test succeeds; the fallback is *live and accidentally-correct*, not dead.
- Fix shape (not applied): add the two parentheses at `:357`, matching `:330`.

### F4 — MED · eager loading of every mirror relation is un-keyed (documented, currently inert)
`src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:382-395` (and `:403-416`, `:424-438`) — all three seams early-return:
```php
$relation = new HasOne($query, $parent, $foreignKey, $localKey);
if (! self::constraintsAreEnabled()) { return $relation; }
```
`constraintsAreEnabled()` (`:149-159`) reflects into `Relation::$constraints`, which is `protected static $constraints = true` (`vendor/.../Relation.php:63`) — the reflection is sound. Under `Relation::noConstraints()` (which `Builder::eagerLoadRelations()` wraps construction in) the parent is a blank `newInstance()`, so pinning would emit `account_id is null` and return zero rows.
- Refutation of "reachable": measured — the **only two** `->with(` sites in `src/` are `TgController.php:121` and `AccountsController.php:21`, both `->with('app')` on the vault `TelegramAccount`, not a mirror/generated model. Zero `load(` / `loadMissing` / `whereHas` / `withCount`. → **INERT internally**, latent for the package's public API.
- Confidence: high. Already recorded as a named follow-up in both trait docblocks (`:140-147`, Schema copy `:97-114`), so I am not reporting it as new.

### F5 — LOW · three model docblocks credit `AccountScope` for a leg it provably never supplies
`src/Teleframe/Mirror/Models/TfMessage.php:52` — *"`account_id` is not in the list because it is supplied by the AccountScope global scope on every leg."* Same at `TfMessageEntity.php:56`, `TfMessageReplyMarkupRows.php:66`.
Verified: `AccountScope::apply()` (`src/Schema/Eloquent/AccountScope.php:18-25`) is a no-op unless `AccountContext::current() !== null`; `AccountContext::set()`/`::for()` have **zero callers in `src/`** (only `AccountScope.php:20` calls `current()`); the fallback `configDefault()` (`AccountContext.php:80-96`) reads `teleframe.primary_account_id` = `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` (`src/Laravel/config/teleframe.php:96`) = **null by default**. This directly contradicts `src/Schema/Eloquent/TfMirrorModel.php:24-27`, which says the same thing correctly. Three homes for one fact; two of them are wrong. Confirmed empirically by the repo's own `tests/Schema/AccountScopeFailOpenProofTest.php:104-147`.
- Reachable: doc-only, ships to readers. Confidence: high.

### F6 — LOW · latent trap: `TfMessageMedia` carries two pin methods that are wrong-if-called on it
`ResolvesMessagePeerScope.php:100-101` and `:126-127` read `$this->peer_type` / `$this->peer_id`. On `tf_messages_media` those are the **payload** peer, `->default(0)` (`ResolvesMessagePeerScope.php:138-141`) — precisely the bug the trait's own docblock `:155-161` says made `$media->message` resolve to nothing. `TfMessageMedia.php:115` correctly calls **only** `pinMessagePeerScopeBelongsTo`. But `use ResolvesMessagePeerScope;` at `TfMessageMedia.php:38` imports all three methods into a class where two of them are booby-trapped.
- Reachable: only if a future author calls the wrong one — no current call site. Confidence: high on the asymmetry, no live bug.

### F7 — LOW · `tf_messages_reply_to` / `tf_messages_service_reply_to` default their PK halves, against their own file's rule
`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:371-372` and `:785-786` — `$table->tinyInteger('peer_type')->default(0); $table->bigInteger('peer_id')->default(0);` on columns that are part of the composite PK (`:374`, `:788`), while the same file at `:88-95` says `tf_messages` is deliberately on "the loud side" and names `->default(0)` as "the silent-corruption shape". These two fact tables are on the silent side. Outside my strict slice (fact tables, not union branches) but they are the DDL my `WHERE peer_type` filter sits above. Confidence: medium (I did not trace whether `MirrorFactWriter` always fills both halves).

### F8 — EVIDENCE · the entire read path is production-unreferenced
`grep -rn "MessagesUnion" src/ tests/ docs/` — every hit in `src/` is a **docblock** (`2026_09_14_200010:18,21`; `2026_10_04_001200:87`; `MirrorRelationPlan.php:593`; `TfMessage.php:17`; `TfMessageService.php:16,20`). The only **invocations** are `tests/Schema/Mirror/MessagesUnionTest.php:66,104`. No route, no artisan command, no provider, no dynamic/`class_exists` reference. Same for `MessageQuery`, `MessageSearchQuery`, `UserQuery`, `DialogQuery` — all `tests/`-only.
- Reachability: **not reachable from any shipped entry point.** It *is* shipped public API on a published package (`merezarezaei/teleframe`), which is why I keep the findings above at their real severity rather than dismissing them.

---

## 2. DOES `MessagesUnion` CONSTRAIN `account_id`? — **YES. Complete on both legs. This is NOT the top finding.**

`src/Teleframe/Repositories/MessagesUnion.php:102-116`, verbatim:
```php
public static function forPeer(int $accountId, int $peerType, int $peerId): Builder
{
    $base = fn () => DB::table('tf_messages')
        ->select(self::projection(self::MESSAGE_COLUMNS, self::MESSAGE_COLUMNS, self::SERVICE_COLUMNS))
        ->where('account_id', $accountId)
        ->where('peer_type', $peerType)
        ->where('peer_id', $peerId);
    $service = fn () => DB::table('tf_messages_service')
        ->select(self::projection(self::SERVICE_COLUMNS, self::MESSAGE_COLUMNS, self::SERVICE_COLUMNS))
        ->where('account_id', $accountId)
        ->where('peer_type', $peerType)
        ->where('peer_id', $peerId);

    return $base()->unionAll($service())->orderByDesc('id');
}
```
There are **no joins** — the two legs are independent `DB::table()` selects over disjoint tables, and **each carries all three key legs**: `account_id`, `peer_type`, `peer_id`. The discriminator `peer_type` is inside the `WHERE` of *both* sides, not stranded on one.

The query builder (not Eloquent) bypasses `AccountScope` entirely, but the explicit predicate substitutes for it. `MessagesUnionTest.php:61-64` seeds a cross-tenant noise row (`account_id=8, peer_type=1, peer_id=42, id=10`) with the **same peer tuple** as the tenant under test, and `assertCount(3, $rows)` proves it is excluded. The two-account/same-`peer_id` trigger you asked me to construct is **already a test case and it passes**.

Repo-wide, the hypothesized raw-join hole **has no site to occur at**: `grep` for `->join(` / `->leftJoin(` / `->rightJoin(` / `->crossJoin(` / `fromSub(` over all of `src/` returns a single hit — JavaScript `.join(', ')` in `src/Laravel/resources/views/passport.blade.php:142`. `MessagesUnion.php:115` holds the **only** `unionAll` in the codebase.

The *real* tenant finding is F3 + F5: the tenant leg is carried by `PinsDeclaredForeignKeyLegs` at the relation seam (because `AccountScope` never fires), and the Mirror copy of that trait has an operator-precedence bug at `:357`.

---

## 3. RULES OUT

| Suspicion | Verdict | One-line reason |
|---|---|---|
| `MessagesUnion` reads across tenants | **killed** | `->where('account_id', $accountId)` on both legs (`:106`, `:111`); asserted by `MessagesUnionTest.php:63,68`. |
| A join on `peer_id` without `peer_type` cross-joins subtypes | **killed** | There are no joins in `src/` — the only `unionAll` is `:115`, two independent single-table selects. |
| `orderByDesc('id')` binds to the last SELECT, not the union | **killed** | Laravel 13 `Builder::orderBy()` picks `$this->{$this->unions ? 'unionOrders' : 'orders'}` (`vendor/…/Query/Builder.php`); `unionAll()` runs **before** `orderByDesc` at `:115`, so `unionOrders` is set and `Grammar::compileUnions()` emits it **after** both branches. The docblock at `:92-94` is **correct**. |
| `limit`/`offset` bind to the last SELECT | **killed** | Same mechanism (`unionLimit`/`unionOffset`); and no `limit` is applied here anyway. |
| `peer_type IS NULL` rows are dropped / mis-defaulted | **killed** | `tinyInteger('peer_type')` with **no** default and **no** `->nullable()` on both tables (`:190`, `:718`); `tests/Schema/Mirror/MessageMirrorTest.php:143-160` asserts a `QueryException` for a peer-less write. |
| Omitted subtype — a `message*` constructor lands in a table the union does not read | **killed** | `api.tl:123-125` — the `Message` union has exactly **three** constructors; routing is exclusive and total (`UpdateIngestor.php:102` `MESSAGE_CTORS`, `:196-200` `MESSAGE_TABLES`, `:556` `$table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages'`). The other 34 `tf_messages*` tables are payload/fact tables, keyed on the parent's message id by design (`:12-16`). |
| `select *` arity error (22 vs 13 columns) | **killed** | Explicit projection at `:105,:110` with `NULL AS col` padding (`:135-137`); `MessagesUnionTest.php:115` asserts all 23 keys in order. |
| N+1 — a query per subtype per row | **killed (no N+1 exists)** | `MessagesUnion` returns a raw `Illuminate\Database\Query\Builder`; `.get()` yields `stdClass`, which has no relations — the failure mode would be a loud `Call to undefined method`, not a silent per-row query. No callers, so the question has no live answer. |
| Eager loading makes the tenant leg vanish (`IS NULL` pins) | **killed for reachability** | The eager path is genuinely un-keyed (F4), but no `->with`/`load`/`whereHas` over a mirror relation exists anywhere in `src/`. |
| `ResolvesMessagePeerScope` still has by-name parent pinning | **killed** | All three methods constrain the child/parent by position via the relation query; `pinMessagePeerScopeBelongsTo` (`:174-175`) correctly reads the child's prefixed `message_peer_type`/`message_peer_id` and qualifies the parent's unprefixed columns. Sole caller: `TfMessageMedia.php:115`. |
| A model uses `ResolvesMessagePeerScope` without `PinsDeclaredForeignKeyLegs` | **killed** | All4 (`TfMessage`, `TfMessageMedia`, `TfMessageEntity`, `TfMessageReplyMarkupRows`) carry both; `TfMirrorModel.php:33` and `TfChildModel` inherit it anyway. |
| Generated `TfMessagesService` relations are un-pinned | **killed** | It extends `TfMirrorModel`, which uses the `Schema\Eloquent` copy of the trait — so its bare `hasMany(X,'id','id')` still gets every leg pinned positionally. |
| `PinsDeclaredForeignKeyLegs`'s fallback is permanently dead | **killed (and corrected)** | Sub-agent claimed this; empirically **false** — the `??`/`===` precedence bug at `:357` returns a string whose truthiness passes, so the fallback fires and is accidentally correct for the shipped DDL. See F3. |
| MySQL rejects the projection because of the `NULL AS` padding | **killed** | `unknown`/`NULL` branches unify to the typed branch's type on both MySQL and PostgreSQL; the test executes the query against the real DDL. |

---

## 4. DIRECT ANSWERS

**What is the discriminator?**
Two different things, and conflating them is the trap:
- **The partition key of the union is the TABLE, not a column.** `MessagesUnion` never branches on a discriminator *value*. It reads two physically distinct tables that were mechanically split apart: `MirrorCtorSplitter.php:20-22` (`SPLIT_CTOR = 'messageService'`, `TARGET = 'tf_messages_service'`) intersects the merged catalog entry with the `messageService` constructor's param list, and `:74` removes `messageService` from `tf_messages['ctors']`.
- **The column discriminator** is `constructor` (`TEXT NOT NULL`, `:192` / `:720`), carrying `{message, messageEmpty, messageService}`. Its set comes from `src/Schema/schema/sources/api.tl:123-125`, not from a hardcoded list in `MessagesUnion` and not from a DB enum (no CHECK/enum exists anywhere in `src/Laravel/Migrations/`). It is **projected but never used as a predicate**.
- `peer_type` is a **filter argument**, not a branch selector.

**Complete branch set:** exactly two — `tf_messages` (`message` + `messageEmpty`) and `tf_messages_service` (`messageService`).

**Exhaustive vs the shipped migration?** **Yes, exhaustive.** `grep -c "= Message;"` returns **3** in both `api.tl` and `api_full.tl`. Two of the three land in `tf_messages`, one in `tf_messages_service`. Of the 36 tables the migration creates, only these 2 are message-**row** tables; the other 34 are payload/fact tables (plus `tf_messages_service_action` in `2026_09_14_200012:97` and `tf_messages_rich_message` in `2026_09_29_000200:74`, both children). No constructor's rows land anywhere `MessagesUnion` does not read. → **No omitted subtype.**

**What happens on an unknown constructor value?** The union is **structurally immune** to it. A brand-new `Message` constructor would have to be routed to a table by `UpdateIngestor::MESSAGE_TABLES` first; if it were routed to `tf_messages` (the `?? 'tf_messages'` default at `:556`), its row would be returned with `constructor` = that value and `reactions_are_possible` NULL — i.e. **silently presented as a peer message**, never thrown. So the failure mode for a catalog ahead of the union is *mis-presentation in the left branch*, not omission — but the two-table set is currently complete, so this is a **forward-looking** risk only.

**`union` or `unionAll`?** **`unionAll`** (`MessagesUnion.php:115`, `->unionAll($service())`). Under the shipped per-dialog key `(account_id, peer_type, peer_id, id)` the two tables' id spaces are *intended* to be disjoint, so dedup is unnecessary; but nothing enforces it — see **F2**.

**`orderBy` / `limit` on the union?**
- `orderByDesc('id')` — **yes, and it is correctly bound to the outer union**, not to a leg (Laravel 13 `unionOrders`, verified in `vendor/laravel/framework/src/Illuminate/Database/Query/{Builder,Grammars/Grammar}.php`). The docblock claim at `:92-94` is accurate.
- `limit` / `offset` — **none applied here.** A caller chaining `->limit(50)` would also get it correctly bound to the union (`unionLimit`), so there is no latent trap.

---

**Net read.** The union layer's tenant scoping, discriminator partition, projection arity, and union-level ordering are all **correct and tested against the shipped DDL**. The genuine defects are two doc-level ones (F1 wrong citations self-contradicted within the same file; F2 an unsourced safety claim that the repo's own comments elsewhere refuse to make) and one real code bug in an adjacent trait (F3, operator precedence at `PinsDeclaredForeignKeyLegs.php:357`, which is correct-by-accident today). Nothing here is reachable from a shipped entry point — `MessagesUnion` has zero production callers and ships only as package public API.
