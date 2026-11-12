You are an L4 read-only code-audit subagent. Repo: /home/me/Documents/projects/teleframe (PHP, branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any = total failure):
- NEVER edit/create/write/stage/commit/revert/stash/checkout ANY file.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER touch a database.
- READ ONLY. Only run read commands, each bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE you must report, not a silent retry.

YOUR SLICE: **RELATIONSHIP DEFINITIONS + TENANT ISOLATION (the security-critical part)**.

FILES IN SCOPE:
- src/Teleframe/Mirror/Models/ (252 files) — hand-written, ~340 relations
- src/Schema/Generated/Models/ (258 files) — generated, ~422 relations
- src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php — the ENGINE copy of the tenant-pin trait
- src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php — the CONSUMER copy
- src/Schema/Eloquent/AccountScope.php, AccountContext.php, AccountScoped.php
- src/Schema/Eloquent/TfMirrorModel.php, TfChildModel.php, TlAnchorModel.php

KNOWN CONTEXT (verified by the parent — verify it yourself and report if you disagree):
- The two PinsDeclaredForeignKeyLegs files are **NOT** identical. They differ substantially. The Schema copy is the newer, more general derivation.
- `TfStarsTransaction` uses the Mirror copy AND extends `TfMirrorModel` which uses the Schema copy. PHP trait-method precedence: a trait used in the class body beats an inherited trait method from a parent class — so the Mirror copy should win for classes that `use` it directly.
- `AccountContext::current()` returns `$this->current ?? self::configDefault()`, and `configDefault()` reads `config('teleframe.primary_account_id')`, returning null when unset/`0`/empty. So the scope is NOT unconditionally a no-op — verify whether `teleframe.primary_account_id` is actually published/set anywhere (check `src/Laravel/config/`, `config/` in repo root if present, and any `.env.example`).

YOUR TASKS:

**TASK 1 — Resolve the trait conflict definitively.**
- Read BOTH PinsDeclaredForeignKeyLegs copies in full.
- Which one is actually LIVE for (a) `src/Teleframe/Mirror/Models/TfStarsTransaction.php`, (b) the generated `src/Schema/Generated/Models/*` classes, (c) any hand-written Mirror model that does NOT `use` the Mirror trait but extends TfMirrorModel?
- Are the two derivations SEMANTICALLY equivalent, or does one pin strictly more/less than the other? If a model gets the WEAKER one, that is a finding.
- Enumerate exactly which classes `use` the Mirror trait directly: `grep -rln "use PinsDeclaredForeignKeyLegs" src/`.

**TASK 2 — The operator-precedence bug (I found this, verify and characterize it).**
In `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php`, `tenantLegName()` contains:
    if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
Note the missing parentheses. In PHP, `===` binds TIGHTER than `??`, so this parses as `$declared['foreign_columns'][$index] ?? (null === self::TENANT_KEY)` — i.e. it returns the FOREIGN COLUMN VALUE (a truthy string like `'user_id'`) instead of comparing to `'user_id'`.
- VERIFY the precedence claim (you may use `php -r` with a pure expression).
- Determine the CONSEQUENCE: `tenantLegName()` is documented to return the CHILD's tenant leg. With the bug it returns the first child column of the first declared key leg, whenever that foreign column value is a non-empty string (always true).
- Determine whether this is currently INERT (all 264 tenant FKs are single-column `(account_id) -> (user_id)`, so index 0 IS the tenant leg anyway) or whether ANY tenant FK in the shipped migrations is multi-column, which would make it pick the WRONG column.
- Also check whether the Mirror copy has the CORRECT parenthesized form (the diff suggests it does: `if (($declared['foreign_columns'][$index] ?? null) === self::TENANT_KEY)`).
- Verdict: real defect shipping, or latent/inert?

**TASK 3 — Unpinned relations.** The pin hooks `newHasOne`/`newHasMany`/`newBelongsTo` only. Find:
- Any relation in the layer built through a DIFFERENT seam that the pin therefore never sees: `belongsToMany`, `morphTo`, `morphMany`, `hasOneThrough`, `hasManyThrough`, `hasManyDeep`, or any raw `Relation` construction. grep exhaustively.
- Any `hasMany`/`hasOne`/`belongsTo` in a class that does NOT extend `TfMirrorModel`/`TlAnchorModel`/`TfChildModel` and does not `use` either trait — such a relation has NO pin at all.
- The two-hop-shortcut shape: relations naming a parent table where no declared child→parent constraint exists (the trait falls back to tenant-only). Verify the fallback `tenantOnlyLeg()` covers them and that no relation falls through with NOTHING pinned.
- Also check the EAGER path: the trait only pins when `constraintsAreEnabled()` is true; under `Relation::noConstraints()` (used by `Builder::eagerLoadRelations()`) it does NOT pin. Verify the claim "no `->with(`/`->load(`/`whereHas()` over a mirror relation exists anywhere in src/". Grep for it. If any eager path DOES reach these relations, that is a HIGH severity cross-tenant leak — establish it rigorously.

**TASK 4 — Relation correctness + index coverage.**
- wrong foreign or local key
- a `hasOne` where SEVERAL rows can qualify (Laravel returns the first — nondeterministic without ORDER BY). Enumerate every `hasOne` and check the child table's uniqueness.
- a `belongsToMany` with a duplicated pivot row
- **a relation defined on a column that is NOT indexed.** Check the migration indexes in `src/Laravel/Migrations/` (grep `Schema::create`, `->index(`, `unique(`). An unindexed foreign key = table scan on every relation load. Produce the list.

METHOD — MOST IMPORTANT PART:
Much of this layer is generated. A defect is only REAL if:
(a) REGENERATION PRESERVES IT — find the generator (`grep -rn "class ModelGenerator" src/`, likely `src/Schema/Generator/ModelGenerator.php`) and confirm the defect is baked into generator output, not a hand edit. If the generator emits correct code, the defect is INERT — say so.
(b) THE SHIPPED DIAL EXHIBITS IT — the migration that actually ships creates that index / that key.
For every suspicion, ACTIVELY TRY TO REFUTE IT. State the refutation attempt and its outcome.

Classify each finding as GENERATED-AND-SHIPPING / GENERATED-AND-INERT / HAND-WRITTEN.

RETURN FORMAT (dense, no preamble):
1. Direct answers: which trait copy is live per class category; is the precedence bug real and is it inert; is `account_id` mass-assignable-visible-here; is `AccountContext` ever SET anywhere in src/ (grep `AccountContext::\(set\|for\|reset\)` and the config default).
2. Numbered findings: SEVERITY · file:line · quoted declaration · the concrete trigger · classification · confidence · refutation attempt + outcome.
3. The unindexed-relation list.
4. "RULES OUT" — suspicions chased and killed, one line each.
Be rigorous and honest. A short list of confirmed real defects beats a long list of speculation. Do not pad.

I'll start by orienting in the repo and reading the core files in my slice.

Let me read the core trait files and Eloquent base classes in full.

The Schema copy's `tenantLegName` at line 329 already has **correct** parentheses. Let me read the Mirror copy in full.

**Critical correction to the parent's premise**: the precedence bug is in the **Mirror** copy (line 357), NOT the Schema copy (line 329 is correctly parenthesized). Let me verify the precedence claim empirically.

Precedence **confirmed**: `??` binds looser than `===`, so the buggy line parses as `$declared['foreign_columns'][$index] ?? (null === 'user_id')` — returning the foreign column *value* (a string) not a boolean. But this bug is in the **Mirror** copy (line 357), not Schema (line 329 is correctly parenthesized) — the parent had it backwards. Now let me resolve which copy is live per class.

Trait resolution is clear. Let me verify the precedence empirically with real PHP classes, and check the config/AccountContext wiring.

Precedence confirmed (B wins over inherited A) and `AccountContext` has zero real callers. Now let me diff the two trait copies to find all functional differences.

Only functional difference between the two copies is the precedence bug (Mirror copy) + a cosmetic variable + namespace. Now let me determine if the bug is inert by checking tenant FK shapes in the shipped migrations, and simultaneously survey unpinned relation seams.

Let me examine the tenant-FK-adding migration to confirm the tenant FK shape (single-column vs multi-column), which determines whether the precedence bug is inert.

The tenant FK is single-column `account_id → telegram_accounts.user_id` (via `tenantLink()`). Confirmed. Now TASK 3 — unpinned relations. Let me grep all relation types and the eager-loading claim.

No `belongsToMany`/`morph*`/`*Through` in either model layer — only the trait's own three seams. Let me verify the two `->with('app')` sites target a non-mirror model, whether `AccountScoped` is even booted anywhere, and the relation-kind distribution.

`AccountScoped` is never used by any model — so `AccountScope` is entirely dead (never booted). The eager claim holds (`->with('app')` is on vault `TelegramAccount`, not mirror). Let me recount relations with a broader pattern and find hand-written models that don't `use` the Mirror trait.

`AccountScoped` IS used by many models (my earlier grep over-excluded). `AccountScope` boots but no-ops unless config is set. Critical: the ~59 "NO-TRAIT" hand-written models inherit the **Schema** copy (the correct one). Let me verify the generator emits these base classes (METHOD section) and check the NO-TRAIT models' relations plus the hasOne list.

The Schema copy's claim ("0 relations across NO-TRAIT models") holds on the sample. Let me verify it holds for ALL NO-TRAIT models and confirm the generator's base-class emission.

56 NO-TRAIT hand-written models, **zero** relations — claim verified. Generated layer (258 models) extends Schema bases → gets the **correct** copy; generator emits `extends TlAnchorModel`/`TfMirrorModel`, so regeneration preserves it. Now TASK 4 — enumerate `hasOne` relations for the uniqueness question.

116 `hasOne` (hand-written only; generated layer has none), all targeting 1:1 scalar-fact tables. Let me verify those fact tables carry a unique/PK on the FK (making `hasOne` deterministic) and check index coverage on the FK columns.

Scalar-fact tables are keyed `PRIMARY KEY (account_id, id)` — the FK column is in the PK, so each `hasOne` has at most one qualifying row per `(account_id, parent_id)`. Let me verify a representative parent model's relations and a generated model, then confirm the tenant-pin column is PK-leading everywhere.

Every table's PK leads with `account_id` (so the pin's `where account_id` is always index-covered and `hasOne` FKs sit in the PK → deterministic). Last check: mass-assignment visibility of `account_id` and the raw-Relation-construction sweep.

All 258 generated models use `$guarded = []` (fully mass-assignable). The `new Relation(...)` is a TL-type data record in `DataCore/Declarations/`, not an Eloquent relation. Let me reconcile the relation count (parent said 340/422; I counted 303/408) to ensure no relation kind is missed.

I have everything needed. Let me do a final verification on the two-hop-shortcut fallback claim (that both sides are tenant-scoped) to close Task 3 completely.

I have complete coverage. Here is my audit.

## 1. Direct answers

**Which trait copy is LIVE (TASK 1):** The parent's precedence model is right; the file attribution was backwards.
- `src/Teleframe/Mirror/Models/*` (193 files that `use PinsDeclaredForeignKeyLegs` in their class body, incl. `TfStarsTransaction`, `TfUser`, `TfMessage`) → **Mirror copy** (class-body trait beats inherited trait method — verified with a real `php -r` reproduction: parent-uses-A, child-uses-B → B wins). So `TfStarsTransaction` runs the Mirror copy.
- `src/Schema/Generated/Models/*` (258) → **Schema copy**, via `extends TfMirrorModel`/`TlAnchorModel`.
- 56 hand-written models that extend a Schema base but do **not** `use` the Mirror trait (`TfDialog`, `TfUpdate`, `TfReaction`, `TfMessageSearch`, `TfQuickReply`, `TfTodoList`, `TfBackfillCursor`, …) → **Schema copy**. I verified **all 56 declare ZERO relations**, so their seams are never reached (confirms the Schema copy's docblock claim).
- Enumeration of direct `use PinsDeclaredForeignKeyLegs`: the 193 Mirror model files + `TfMirrorModel` + `TlAnchorModel`; **0 in the Generated tree**.
- **Semantic equivalence:** the two copies are byte-identical except namespace, one cosmetic local var, and the precedence bug. So **neither pins strictly more/less in the shipped schema** — the difference is inert (see Task 2). The Schema copy is strictly more robust (correct under a multi-column key), so the 193 Mirror-trait models run the more fragile copy, with no current effect.

**Is the precedence bug real / is it inert? (TASK 2):** The bug is **real** but it is in the **MIRROR** copy (`Mirror/Models/PinsDeclaredForeignKeyLegs.php:357`), **not** the Schema copy (line 329 is correctly parenthesized) — the parent had this exactly backwards. Precedence confirmed: `??` binds looser than `===`, so it parses as `$declared['foreign_columns'][$index] ?? (null === 'user_id')`, returning the foreign-column string (verified via `php -r`). **It is currently INERT:** every tenant FK is single-column `account_id → telegram_accounts.user_id` (built by `tenantLink()` in `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:386`, and the 6 retargeted ones in `…000200`), so index 0 *is* the tenant leg and `foreign_columns[0]==='user_id'` is truthy — the buggy expression returns `'account_id'`, identical to the correct one. Blast radius is further limited to `tenantOnlyLeg()`, the fallback reached only by the ~9 two-hop-shortcut relations, all of which resolve to the same correct `'account_id'`. **Verdict: latent, not shipping a wrong result.** It would weaponize only if a tenant FK were ever declared multi-column with `user_id` not at index 0 — no shipped migration does.

**Is `account_id` mass-assignable here?** Yes — all 258 generated models declare `protected $guarded = []` (fully mass-assignable, no `$fillable` whitelist), so `account_id` can be set via `create()`/`fill()`. Exploitability depends on an app-layer sink outside this slice (ingest sets it from context). Informational.

**Is `AccountContext` ever SET? (config default):** `AccountContext::set/for/reset` have **zero real callers in `src/`** (only a docblock mention at `Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:54`). The only way `AccountScope` fires is `config('teleframe.primary_account_id')` = `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` (`src/Laravel/config/teleframe.php:96`), which no repo file sets (no `.env.example`; env-driven). **In a default install `AccountScope` is a no-op**, so the relation pin is the *sole* tenant boundary — this is exactly why the trait exists (documented as D-027). Note `AccountScoped`/`AccountScope` *are* applied (all 258 generated + many Mirror models `use AccountScoped`), they just no-op without a context.

## 2. Numbered findings

**F1 · LOW (latent) · `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:357`**
`if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {`
- Trigger: `tenantLegName()` returns the first child column of the first declared tenant-key leg whenever `foreign_columns[index]` is a non-empty string, instead of the leg whose foreign column equals `'user_id'`.
- Currently inert (single-column tenant FK). Live only for the 193 Mirror-trait models (~303 relations), and only on the ~9 two-hop-shortcut relations that reach `tenantOnlyLeg()`.
- Classification: **HAND-WRITTEN · latent**. Confidence: high (parse + inertness both measured).
- Refutation attempt: "Is it masked because the Schema copy is correct and wins for most models?" — only for the generated/NO-TRAIT layers; the 193 Mirror-trait models genuinely run this file. Refutation **failed** → the bug is genuinely live-but-inert, not dead code. Second refutation: "does a multi-column tenant FK exist?" — grep of all `telegram_accounts` FK migrations → all single-column → **inert confirmed**.

**F2 · INFORMATIONAL · `src/Schema/Eloquent/AccountContext.php` + `config:96`**
`return $instance->current ?? self::configDefault();` / `'primary_account_id' => env('TELEFRAME_PRIMARY_ACCOUNT_ID')`
- `AccountContext::set/for/reset` never called in `src/`; config default unset by default ⇒ `AccountScope::apply()` no-ops ⇒ zero global tenant filtering in a default install.
- Classification: **HAND-WRITTEN** (documented design fact D-027, not an accidental bug). Refutation: looked for a publisher of the config — none in repo; env-driven only. Confirmed the pin is the sole boundary.

**F3 · HIGH-if-triggered / currently LATENT · both trait copies, `constraintsAreEnabled()` guards (`Mirror:149`, `Schema:163`)**
- The trait pins only when Eloquent is adding constraints; under `Relation::noConstraints()` (every `eagerLoadRelations()`) the model is blank and it does **not** pin. Any future `->with()/->load()/whereHas()` over a mirror/generated relation silently loses the tenant leg.
- Verified NOT currently triggered: grep of all of `src/` for `->with(|->load(|->loadMissing(|->whereHas(|->withCount(` → only two `->with('app')` sites (`Dashboard/TgController.php:121`, `Dashboard/AccountsController.php:21`), both on vault `TelegramAccount` (via `scopedAccounts()`), **not** mirror/generated. Matches the docblock.
- Classification: **HAND-WRITTEN · documented latent follow-up**. Refutation: "is `AccountScope` a backstop on eager?" — no, it no-ops without a context (F2). So nothing backstops it, but nothing triggers it either.

**F4 · INFORMATIONAL · all 258 `src/Schema/Generated/Models/*.php`**
`protected $guarded = [];`
- `account_id` is mass-assignable (no `$fillable`). Needs an app-layer `create()`/`fill()` sink with user-controlled `account_id` to be exploitable — outside this slice.
- Classification: **HAND-WRITTEN** (by design for ingest). Refutation: no `account_id` appears in any `$fillable`; ingest writes it from context. Not a confirmed defect.

**F5 · NOTE (count reconciliation) · both layers**
- Parent cited 340 mirror / 422 generated relations. I measure (via `return $this->X(`): Mirror 166 belongsTo + 21 hasMany + 116 hasOne = 303; Generated 204 belongsTo + 204 hasMany = 408. Counting all `->X(` calls incl. multi-line/chained: Mirror 342. Discrepancy is counting method (docblocks/chained calls), not a different relation set. **The kind-set is identical and is exactly {belongsTo, hasMany, hasOne}** — every kind is hooked by the trait, so the security conclusion is unaffected.

## 3. Unindexed-relation list

**Empty — none.** Refutation: every mirror/vector/fact table's PRIMARY KEY **leads with `account_id`** (135× `primary(['account_id','id'])`, plus `['account_id','id','position']`, `['account_id','peer_type','peer_id','id',…]`, etc.), and relation FK columns sit inside those composite PKs. Therefore (a) the pin's added `where account_id = ?` is always index-covered (leading PK column), and (b) every relation's FK column is inside its PK. No relation is defined on an unindexed column.

## 4. RULES OUT

1. **`belongsToMany`/`morphTo`/`morphMany`/`*Through`/`hasManyDeep`/raw Eloquent `Relation`** — none in either layer; only the trait's own three seams (`newHasOne`/`newHasMany`/`newBelongsTo`). The one `new Relation(...)` (`DataCore/Declarations/TlMirrorDeclarationFactory.php:117`) is a TL-type data record, not an Eloquent relation.
2. **Generated layer getting the weaker trait** — no; it extends the Schema bases (generator emits `extends TlAnchorModel`/`TfMirrorModel` at `ModelGenerator.php:257`/`baseClassFor()`), so regeneration preserves the correct pin.
3. **`hasOne` nondeterminism (several qualifying rows)** — ruled out; all 116 `hasOne` target scalar-fact tables keyed `PRIMARY KEY (account_id, id)`, FK in the PK ⇒ at most one row per `(account_id, parent_id)`.
4. **Two-hop-shortcut relations falling through with nothing pinned** — ruled out; e.g. `TfMessage::replyMarkupRows()` (`hasMany(TfMessageReplyMarkupRows::class,'id','id')`) matches no direct child→parent FK, but `tenantOnlyLeg()` reads a valid `'account_id'` from **both** tables (both are tenant-scoped `tf_*`), pinning `child.account_id = parent.account_id`. Verified `tf_messages_reply_markup_rows` carries the `account_id→telegram_accounts` tenant FK.
5. **Eager path reaching mirror/generated relations** — ruled out in `src/` (only vault `->with('app')`); kept as a documented latent risk (F3).
6. **`AccountScoped` never applied** — I initially over-excluded and got this wrong; corrected: it **is** applied by all 258 generated + many Mirror models; it merely no-ops without an account context (F2), which is a different claim.

**Bottom line:** the only confirmed code defect is the operator-precedence bug in the **Mirror** trait copy (F1) — real syntax, **currently inert** because all tenant FKs are single-column, latent against a future multi-column tenant FK. Everything else is either design-documented (F2/F3/F4) or a suspicion I actively refuted.
