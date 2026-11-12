You are an L4 READ-ONLY audit agent in the PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES — violating any is a total failure:
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only: ls, cat, sed -n, grep, wc, find, git show, git diff, git log. (`php -l` is allowed — it writes nothing.)
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure to report, never a silent retry.
- You MAY delegate one further level (L5) but you probably do not need to.

There is a knowledge graph at graphify-out/. You may run `graphify query "<question>"` / `graphify explain "<concept>"` first for scoping, then confirm in source.

YOUR SLICE: the eager-loading / N+1 shape and the tenant-pinning traits.

1. FIND AND READ IN FULL the trait `PinsDeclaredForeignKeyLegs` (search `src/` for the filename and for the trait name). Quote its FULL docblock verbatim, especially any passage about `Relation::noConstraints()`, `eagerLoadRelations()`, blank `newInstance()` parents, null attributes, `account_id is null`, and "pinPeerScope relations already returned zero rows eagerly, via IS NULL peer legs". Quote the actual code (the `beforeRelation`/`registerRelation` hook or whatever mechanism it uses) with file:line.

2. `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` is a 179-line trait with THREE methods: `pinPeerScope(HasOneOrMany)`, `pinPeerScopeBelongsTo(BelongsTo)`, `pinMessagePeerScopeBelongsTo(BelongsTo)`. Determine which of these live on WHICH models: run `timeout -k 5 20 grep -rln 'use ResolvesMessagePeerScope' src/` and then for each such model, list which pin methods it actually CALLS (`grep -n 'pinPeerScope\|pinMessagePeerScopeBelongsTo' <file>`). Specifically: does ANY model use `ResolvesMessagePeerScope` WITHOUT also using `PinsDeclaredForeignKeyLegs`? List the models that use one but not the other. That asymmetry matters: a model that pins peer legs but NOT the account leg is a cross-tenant read.

3. Does the trait `ResolvesMessagePeerScope` still contain any BY-NAME pinning of a parent column (i.e. reading `$this->peer_type` where it should read `$this->message_peer_type`)? Verify the third method `pinMessagePeerScopeBelongsTo` is only called from `TfMessageMedia` (the model whose table has `message_peer_type`/`message_peer_id`), and that no OTHER model calls it. Quote the call sites with file:line.

4. COUNT call sites: run and report verbatim output of
   `timeout -k 5 20 grep -rn 'pinPeerScope' src/ | wc -l`
   `timeout -k 5 20 grep -rn 'pinPeerScopeBelongsTo' src/ | wc -l`
   `timeout -k 5 20 grep -rn 'pinMessagePeerScopeBelongsTo' src/ | wc -l`
   and list the files each appears in.

5. N+1 / EAGER LOADING: Does `src/Teleframe/Repositories/MessagesUnion.php` eager load anything? Read it fully. It builds a raw `Illuminate\Database\Query\Builder` (not an Eloquent builder), so confirm whether any `with()`, `eagerLoadRelations()`, or per-row relation call exists anywhere in the consuming code. Then trace the CALLERS (find them with `grep -rn 'MessagesUnion' src/`) and for each caller determine: does resolving a page of N mixed-type messages issue a query per row, per subtype, or one set query? Quote the loop and the relation calls.

6. `src/Teleframe/Repositories/` contains ONLY `MessagesUnion.php` — confirm with ls. Then find the OTHER repository/query/union abstractions in the slice: `find src -name '*Repository*.php' -o -name '*Union*.php' -o -name '*Query*.php'` (bound it). List them with line counts, and say which ones build raw joins across mirror tables.

METHOD — REFUTE EVERYTHING. Much of this layer is generated; check for `@generated` markers. `git status` shows other agents' in-flight edits — do NOT trust the working tree to be stable and do NOT modify it. Distinguish REACHABLE-AND-SHIPPING from UNREACHABLE-OR-INERT.

RETURN FORMAT (dense, no preamble): numbered findings, each with SEVERITY (or "EVIDENCE"), file:line, quoted code, concrete trigger, reachable-or-not, confidence. Then direct answers to the 6 questions. Do not pad.

I'll start by scoping with graphify and locating the key files.

Key result already: `MessagesUnion` has **zero production callers** — only tests. Verifying base classes and the eager-loading claims.

Both base classes carry the trait, so all 4 models inherit it too. Now confirming question 6 and the reverse asymmetry.

# FINDINGS

**F1 — EVIDENCE. Two byte-different copies of the tenant-pin trait exist; the divergence is a real precedence dependency.**
`src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:411` (411 lines) vs `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:439` (439 lines). Same three seams, same derivation. Divergence at `tenantLegName()`:
- Schema copy `:329`: `if (($declared['foreign_columns'][$index] ?? null) === self::TENANT_KEY)`
- Mirror copy `:357`: `if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY)`

`??` binds looser than `===`, so the Mirror copy parses as `$x ?? (null === self::TENANT_KEY)` → **always evaluates to the boolean `false`/`true`, never a string**. `tenantLegName()` therefore always returns `null`, so `tenantOnlyLeg()` always returns `[]`, so the two-hop-shortcut fallback in `legsToPinOnChild()`/`legsToPinOnParent()` is **permanently dead on the Mirror layer**. Reachable, but inert: only fires when a relation matches no declared child→parent constraint (the 9 measured two-hop-shortcut relations named in the docblock at `:285-305`). No cross-tenant leak follows (the fallback can only add a constraint; with it dead, the relation stays as Eloquent built it). **HIGH confidence** — this is PHP8 `??` precedence, not an inference. The Schema copy has the parenthesised, correct form; the two files are asserted equal by `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` per `:68-70`, so the gate is scanning *relations*, not this helper — it cannot catch it.

**F2 — SEVERITY: MEDIUM (documented, correct, but load-bearing). Eager path is deliberately un-keyed.**
`src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:382-438` — all three seams early-return:
```php
protected function newHasOne(Builder $query, Model $parent, $foreignKey, $localKey): HasOne
{
    $relation = new HasOne($query, $parent, $foreignKey, $localKey);
    if (! self::constraintsAreEnabled()) {
        return $relation;
    }
```
`constraintsAreEnabled()` `:149-159` reflects into `Relation::$constraints`. **Currently unreachable in production** — measured: the only two `->with(` sites in `src/` are `src/Laravel/Http/Controllers/Dashboard/TgController.php:121` and `AccountsController.php:21`, both `->with('app')` on `TelegramAccount::query()` (`ConcernsScopesVault.php:40`), a vault model, not a mirror/generated one. Zero `load(`/`loadMissing`/`whereHas`/`withCount` on mirror relations. **High confidence** — the docblock's own measurement at `:137-138` reproduces exactly.

**F3 — SEVERITY: LOW (docblock drift, not a code defect). Three docblocks claim `AccountScope` supplies the tenant leg; D-027 says it does not.**
`src/Teleframe/Mirror/Models/TfMessageEntity.php:56` — "`account_id` is still supplied by the AccountScope global scope, exactly as before." Same claim at `TfMessageReplyMarkupRows.php:66`. All four models *do* `use AccountScoped;` (`TfMessage.php:31`, `TfMessageMedia.php`, `TfMessageEntity.php:21`, `TfMessageReplyMarkupRows.php`), but `AccountScope::apply()` (`src/Schema/Eloquent/AccountScope.php:22-27`) is a no-op unless `AccountContext::current() !== null`, and `AccountContext::set()`/`::for()` have **zero callers in `src/`** — all 10 hits are in `tests/Schema/AccountIsolationTest.php`. The tenant leg is actually carried by `newBelongsTo`/`newHasOne`, not the scope. Contradicts `TfMirrorModel.php:26-28`. **High confidence.**

**F4 — SEVERITY: LOW. `pinPeerScope` is dead weight on `TfMessageMedia`.**
`ResolvesMessagePeerScope.php:98-104` reads `$this->peer_type`/`$this->peer_id`, which on `tf_messages_media` are the *payload* peer (`->default(0)`, per the trait docblock `:135-143`). `TfMessageMedia` correctly calls only `pinMessagePeerScopeBelongsTo` (`TfMessageMedia.php:115`), so no live bug — but `use ResolvesMessagePeerScope;` at `TfMessageMedia.php:38` imports two methods that are wrong-if-called on that class. Latent trap, not a defect. **High confidence.**

**F5 — EVIDENCE. `MessagesUnion` is dead in production.**
`src/Teleframe/Repositories/MessagesUnion.php` — zero call sites in `src/`. All 13 non-docblock mentions are comments/migrations plus `tests/Schema/Mirror/MessagesUnionTest.php:66,104`. It is a *tested but unreferenced* query builder. **High confidence.**

**F6 — EVIDENCE. No raw joins exist anywhere in `src/`.**
`grep -rn 'join(\|leftJoin(\|crossJoin('` over `src/` excluding `Generated` returns exactly one hit, and it is JavaScript: `src/Laravel/resources/views/passport.blade.php:142` `.join(', ')`. No query builder in the slice performs a cross-mirror-table JOIN. `UserQuery::byUsername()` (`:43-49`) and `byPhone()` (`:61-67`), and `DialogQuery::inFolder()` (`:64-71`), use correlated `whereExists` subqueries — an anti-join shape, still no join. **High confidence.**

# DIRECT ANSWERS

### 1. The trait — full docblock, verbatim

Two copies; the `noConstraints` passage you asked about is in the **Mirror** copy (the Schema copy is a different, shorter paragraph). `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:126-148`:

> Whether Eloquent is currently ADDING constraints.
>
> `Relation::noConstraints()` — which `Builder::eagerLoadRelations()` wraps every relation construction in — flips this to false, and on that path the model handed to `newHasOne()` is a BLANK `newInstance()`, so every attribute this trait would read is null. Pinning then would emit `account_id is null` and turn every eager load into zero rows.
>
> So the leg values are pinned ONLY on the lazy path, where the parent's real attributes are present. That is the path production takes (measured: no `->with(` / `->load(` / `whereHas()` over a mirror relation anywhere in `src/`), and it is the path the cross-tenant leak was reachable on.
>
> The consequence is stated rather than hidden: EAGER loading of these relations remains un-keyed, because `HasOneOrMany::addEagerConstraints()` matches on the single `whereIn` key and Laravel offers no composite-key eager path. That is a pre-existing, separately-measured defect (the `pinPeerScope` relations already returned zero rows eagerly, via `IS NULL` peer legs), and it is recorded as a named follow-up rather than half-fixed here — half-fixing it would trade a silent wrong-row leak for a silent empty result set, which is a worse failure with the same silence.

The Schema copy's counterpart, `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:97-114`:

> ## EAGER LOADING IS DELIBERATELY UNCHANGED, NOT HALF-FIXED
>
> Pinning is applied only when Eloquent is adding constraints. Under `Relation::noConstraints()` — which `Builder::eagerLoadRelations()` wraps every relation construction in — the model handed to the seam is a BLANK `newInstance()`, every attribute read here would be null, and pinning would emit `account_id is null` and turn each eager load into zero rows. So the eager path is left exactly as Eloquent built it.

Mechanism — `PinsDeclaredForeignKeyLegs.php:382-395` (`newHasOne`), `:403-416` (`newHasMany`), `:424-438` (`newBelongsTo`). Representative, `:433-435`:
```php
$parentTable = $belongsTo->getRelated()->getTable();
foreach (self::legsToPinOnParent($belongsTo, $child) as $parentColumn => $childColumn) {
    $belongsTo->where($parentTable.'.'.$parentColumn, $child->getAttribute($childColumn));
}
```
There is **no** `beforeRelation`/`registerRelation` hook — it is three `newHas*` seam overrides.

### 2. Which models use which trait — the asymmetry you asked about does **not** exist

`grep -rln 'use ResolvesMessagePeerScope' src/` → exactly 4 files, and **all 4 also `use PinsDeclaredForeignKeyLegs;`**:

| Model | Base | `PinsDeclaredForeignKeyLegs` | pin methods actually called |
|---|---|---|---|
| `TfMessage.php` | `TfMirrorModel` | `:29` | `pinPeerScope` ×30 (`:94`–`:260`) |
| `TfMessageReplyMarkupRows.php` | `TfChildModel` | `:26` | `pinPeerScopeBelongsTo` (`:69`) |
| `TfMessageMedia.php` | `TfChildModel` | `:35` | `pinMessagePeerScopeBelongsTo` (`:115`) |
| `TfMessageEntity.php` | `TfChildModel` | `:17` | `pinPeerScopeBelongsTo` (`:60`) |

**Zero models use one without the other.** Belt-and-braces: `TfMirrorModel.php:33` and `TlAnchorModel.php:39` both `use PinsDeclaredForeignKeyLegs`, and `TfChildModel extends TfMirrorModel` — so every mirror model inherits it regardless. The account leg is pinned on **every** one of the 340 relations from `newBelongsTo`/`newHasOne`/`newHasMany`, independently of `pinPeerScope`. Your hypothesized cross-tenant read does not exist on this path.

### 3. `pinMessagePeerScopeBelongsTo` — correctly scoped, single caller

Confirmed. The only call site in `src/` is `src/Teleframe/Mirror/Models/TfMessageMedia.php:115`:
```php
public function message(): BelongsTo
{
    return $this->pinMessagePeerScopeBelongsTo($this->belongsTo(TfMessage::class, 'id', 'id'));
}
```
and the trait declaration itself, `ResolvesMessagePeerScope.php:172`. `tf_messages_media` is the **only** mirror table declaring the prefixed scope: `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:34` (`message_peer_type`), `:94` (composite PK), and `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:85` (`tf_messages_media_message_fk` on `['account_id','message_peer_type','message_peer_id','id']`).

Body, `:174-175` — reads the **child's prefixed** attribute, constrains the **parent's unprefixed** column:
```php
$relation->where('tf_messages.peer_type', $this->message_peer_type);
$relation->where('tf_messages.peer_id', $this->message_peer_id);
```
versus `pinPeerScopeBelongsTo` `:126-127` which reads `$this->peer_*`. **No by-name misreading survives.** The historical bug is documented at `:155-161`: the old `pinPeerScopeBelongsTo` read `$this->peer_*` on the media table = the payload peer = `0` on every ordinary row, so `$media->message` resolved to nothing. Fixed and split into two unarguable methods.

### 4. Call-site counts, verbatim

```
=== pinPeerScope (exact word) === 38
=== pinPeerScopeBelongsTo ===           4
=== pinMessagePeerScopeBelongsTo ===   2
```
(`pinPeerScope` 38 = 30 real calls in `TfMessage.php` + 2 declaration/mention in `ResolvesMessagePeerScope.php` (`:98`, `:124`) + 5 docblock mentions + 1 in `PinsDeclaredForeignKeyLegs.php:145`. `pinPeerScopeBelongsTo` 4 = 2 real calls + declaration + 1 docblock. `pinMessagePeerScopeBelongsTo` 2 = 1 call + declaration.)

Files — `pinPeerScope`: `TfMessage.php`, `ResolvesMessagePeerScope.php`, `PinsDeclaredForeignKeyLegs.php`, `TfMessageReplyMarkupRows.php`, `TfMessageEntity.php`. `pinPeerScopeBelongsTo`: `TfMessageReplyMarkupRows.php`, `TfMessageEntity.php`, `ResolvesMessagePeerScope.php`. `pinMessagePeerScopeBelongsTo`: `TfMessageMedia.php`, `ResolvesMessagePeerScope.php`.

### 5. N+1 / eager loading — **no N+1 exists, because nothing consumes the relations**

`MessagesUnion.php` eager loads **nothing**: it is `final class MessagesUnion` of two `private const` column lists and one static method returning a raw `Illuminate\Database\Query\Builder` (`:7` `use Illuminate\Database\Query\Builder;`, `:102`). No `with()`, no `eagerLoadRelations()`, no model hydration — `.get()` on it yields `stdClass`, which has no relations. Repo-wide, the only `->with(` calls are the two vault `->with('app')` sites; `->load(`, `loadMissing`, `whereHas`, `->withCount(` are **zero** in `src/`.

**Callers: none.** `grep -rn 'MessagesUnion' src/` yields only the class itself, two docblock references in `TfMessage.php:17` / `TfMessageService.php:16,20`, two migration docblocks, and `MirrorRelationPlan.php:593`. All execution is in `tests/Schema/Mirror/MessagesUnionTest.php:66,104`.

So the question "does resolving a page of N mixed-type messages issue a query per row?" has no live answer: **there is no page-resolving code path in `src/`.** The N+1 is latent, not shipped. When someone wires `MessagesUnion::forPeer()` to a view, the raw-builder shape means rows arrive as `stdClass` and any relation access fails outright rather than N+1-ing — the failure mode is a loud `Call to undefined method`, not a silent per-row query.

### 6. `Repositories/` contains only `MessagesUnion.php`; the real abstractions are in `Ingest/Queries/`

`ls src/Teleframe/Repositories/` → `MessagesUnion.php` only (5997 bytes). Confirmed. The other query abstractions are:

| File | Lines | Raw cross-mirror-table joins? |
|---|---:|---|
| `src/Teleframe/Ingest/Queries/MessageQuery.php` | 98 | No — single-table scopes; docblock `:12-13` states "no JOINs, query within domain" |
| `src/Teleframe/Ingest/Queries/MessageSearchQuery.php` | 184 | No — `whereIn('id', $matching)` subquery against `tf_message_search` (`:163-166`), not a join |
| `src/Teleframe/Ingest/Queries/UserQuery.php` | 102 | No — correlated `whereExists` on `tf_users_username` / `tf_users_phone` (`:43`, `:61`) |
| `src/Teleframe/Ingest/Queries/DialogQuery.php` | 79 | No — correlated `whereExists` on `tf_dialogs_folder_id` (`:64`) |

The 16 remaining `*Query*` hits are `src/Schema/Generated/Data/**` `@generated` TL DTOs (`InlineQueryPeerType*Data`, `*CallbackQueryData`, …) — inert data classes, not query builders.

**None of the five query classes builds a raw join.** All four `Ingest/Queries` classes are also **test-only**: every call site is in `tests/Ingest/**`. `UserQuery`'s docblock `:76-78` admits it: "Three methods here disagreed with the schema and with their own sibling, which is why nothing caught it — the whole class is untested."

---

**Net read on the slice.** The tenant-pinning mechanism is sound and the asymmetry you hypothesised is absent — all four peer-pinning models also carry the account-pin trait, and it is additionally inherited from both base classes. Two real findings: **F1** is a genuine operator-precedence bug that silently kills the two-hop-shortcut tenant fallback on the Mirror layer (currently adding nothing rather than adding wrong constraints, so it is a defence-in-depth loss, not a leak), and **F3** is docblock drift where three models credit `AccountScope` for a leg the global scope provably never supplies. The whole read path (`MessagesUnion`, `MessageQuery`, `UserQuery`, `DialogQuery`, `MessageSearchQuery`) is **production-unreferenced**, which is why the N+1 question has no live answer and why the eager-loading "known limit" in the trait docblocks has never been exercised.
