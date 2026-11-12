L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **the Eloquent model layer + the generated-model pipeline**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, section "LANE: Eloquent model layer + schema-facing runtime (3d0cc873)". The findings:
  F1 HIGH CONFIRMED SHIPPING — `src/Teleframe/Mirror/Models/TfUpdate.php:71,76,81` defines `channel()`, `chat()`, `user()` relations onto `TfUpdateChannel`/`TfUpdateChat`/`TfUpdateUser`, but committed migration `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:245-247` DROPS ALL THREE TABLES. The relations were not removed. `tests/Mirror/UpdatesMirrorTest.php:215,226` exercise them and hit `SQLSTATE[42S02]: no such table`. **The suite is red on a pristine checkout.**
  F2 MED (inert) — `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:357` reads `if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {`. `===` binds tighter than `??`, so this parses as `$fc[$i] ?? (null === 'user_id')` — the condition is TRUTHINESS of the foreign-column string, not equality. Proven by execution. **The sibling copy `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:329` is CORRECT (has the parens) and the two files are otherwise line-for-line identical.** The buggy copy is the LIVE one for 193 models. Inert only because every shipped tenant FK is single-column `(account_id)`.
  F3 MED (latent) — `TfMirrorModel.php:37` sets `protected $keyType = 'int'` globally against 42 `varchar(255)` PKs. `Relation::whereIntegerInRaw` would `(int)` an opaque Telegram id to 0. `ModelGenerator` NEVER EMITS `$keyType`, so regeneration preserves the gap. Live the instant anyone writes `TfStarsTransaction::with(...)` or `->find()`.
  F4 MED — `MirrorFactWriter.php:651-656`: the three DDL caches are LOCALS of `write()`, discarded every call, though the docblock claims "memoised for the process". Up to ~90 `information_schema` round trips per message.
  F5 MED — a `static` array in a TRAIT is copied per using class: 193 separate caches in the Mirror layer vs 2 in the generated layer.
  F6/F7/F8 — wrong provenance citations; an unproven "UNION ALL cannot duplicate" premise; three docblocks crediting `AccountScope` for a leg it never supplies (`AccountContext` has ZERO callers in `src/`, so the relation pin is the SOLE tenant boundary).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. Per finding: (1) 2+ concrete options incl. status quo; (2) feasibility VERIFIED against the code/generator — quote the line; (3) cost — files/lines, whether regeneration is needed (and whether the generator is the thing that must change so the fix SURVIVES), coordinated deploy, what breaks half-done; (4) what it makes WORSE; (5) recommendation + early signal; (6) interactions.

SPECIFIC QUESTIONS YOU MUST ANSWER WITH EVIDENCE:
- **F1 is the urgent one (the suite is red).** Options: (a) delete the three relations; (b) restore the three tables; (c) point the relations at the folded parent columns. Which is CORRECT given the migration's stated intent ("fold six fabricated scalar child tables")? Check whether anything in `src/` (not just tests) still calls `$update->channel()` etc. — if nothing does, deletion is the honest fix. Then: should the generator also stop emitting those models, so regeneration does not restore them? Verify how the model list is derived and quote it.
- **F2 is a "one concern, two homes" hazard** and there are TWO copies of this file. Options: (a) add the two parens at `:357`; (b) DELETE the Mirror copy and have the Mirror models use the Schema/Eloquent one via a shared trait/base; (c) make the base classes shared so there is exactly one implementation. Which is correct, and does (b)/(c) require touching the generator? Note the doctrine's concern-separation rule: two homes for one concern is a contradiction risk, not redundancy.
- **F3's real question:** should `$keyType` be derived automatically by the generator from `castFor(PK)`, or should the models stop using Eloquent relationships on string-keyed tables altogether (since the write path is `DB::table()->upsert()` and never consults `$keyType`)? Which is cheaper and which is safer? What is the cheapest way to make the bug IMPOSSIBLE rather than merely fixed — e.g. a test that asserts no model with a `varchar` PK declares `keyType='int'`? Verify such a test is not already pinned.
- **F4/F5 are performance.** Are these worth fixing given the write path already does `upsert()` rather than per-row Eloquent? Argue the case for and against fixing them now, and say which would show up first at scale.

RETURN: an options brief per finding in the format above, plus a recommended sequence distinguishing "safe to land alone" from "must land with X". Explicitly state which of F1-F8 are worth doing this week and which are latent traps for the next person. Mark UNVERIFIED claims explicitly.

I'll start by reading the ledger section for my lane, then verify each finding against the actual code.

Ledger read. Now verifying F1 — the urgent one.

No `src/` caller touches `TfUpdate`'s relations. Verifying by class reference instead of method name:

Confirmed: `TfUpdateChannel/Chat/User` are referenced **only** from `TfUpdate.php`. Now the generator question — is the Mirror layer emitted or hand-authored?

The test appears to have been re-pointed already. Checking git history — F1 may be stale:

F1's trigger claim looks stale — the test was re-pointed in the *same* commit. Verifying the full picture:

**F1 is stale** — the fold commit re-pointed the test and deleted the *generated* models in the same breath. Now F2:

**F2 confirmed** at a *different line* than the ledger says (413, not 357). Verifying precedence and trait reach:

Precedence **confirmed by execution**: buggy returns truthy for any non-empty string, not just `user_id`. Reading the function to pin the exact effect:

F2's true effect pinned. Now F3 — the `$keyType` question:

Now F4/F5 — the performance findings:

F3's vendor mechanism confirmed (`Relation.php:509-510`). Finding the real writer path:

`whereIntegerInRaw` does `(int)` — F3's mechanism fully confirmed. Now F4 at the real path (`src/Schema/Mirror/`, not `src/Teleframe/Mirror/` — the ledger's path is wrong):

F5 confirmed (separate WeakMap per class). Now F3's blast radius + F8:

F8 confirmed: only a `singleton()` binding, **zero `set()`/`for()` callers**. Verifying the exact counts and F6/F7:

The shape query missed composite keys — redoing (composite PKs are where `id` is picked as the scalar):

Final check — is the F2 file already red under phpstan (affects "safe to land alone")?

All verifications complete. Here is the brief.

---

# OPTIONS BRIEF — Eloquent model layer + generated-model pipeline

## HEADLINE CORRECTION FIRST

**F1 is stale. The suite is not red.** The fold commit `05e1488d` re-pointed the test *in the same commit* that dropped the tables. Ledger line 432 cites `tests/Mirror/UpdatesMirrorTest.php:215,226` — those lines are from the **pre-fix** blob.

```
$ git show 05e1488d^:tests/Mirror/UpdatesMirrorTest.php | sed -n '215,226p'
        $status->user()->create([...$status->childKey(), 'user_id' => 501558149]);
        self::assertSame(22, (int) $typing->chat()->sole()->getAttribute('chat_id'));

$ grep -n '\->chat(\|\->user(\|\->channel(' tests/Mirror/UpdatesMirrorTest.php   # HEAD
grep-exit:1
```

`05e1488d` also **deleted the generated models** (`TfUpdatesChannel.php`, `TfUpdatesChat.php`, `TfUpdatesUser.php`) and updated `mirror-catalog.json` + `mirror-shape.json` — both now contain **0** occurrences of the three table names. **The generator will not restore them.** That half of the question is already answered.

What survives is **narrower and still real**: the *hand-written* layer was half-cleaned. For the `participants` family the commit deleted both the generated *and* the hand-written models (`TfChannelParticipantInviter/KickedBy/PromotedBy`). For the `updates` family it deleted only the generated ones.

| Residual | Evidence |
|---|---|
| 3 dead classes, `$table` = dropped tables | `TfUpdateChannel.php:17`, `TfUpdateChat.php:17`, `TfUpdateUser.php:17` |
| 3 dead relations | `TfUpdate.php:73,78,83` → `return $this->child(TfUpdate{Channel,Chat,User}::class)` |
| 0 production callers | `TfUpdateChannel` appears in `src/` **only** at `TfUpdate.php:73` + its own declaration. Same for Chat/User. |
| 0 test callers | grep above returns nothing |
| Write path is correct | `mirror-shape.json` → `tf_updates` columns = `account_id,seq,position,constructor,channel_id,chat_id,user_id` — the fold landed |
| **No gate can see it** | `ResolvedColumnsMatchShippedDdlTest:501` enumerates via `MirrorCatalog::load(...)`, not the filesystem. No `glob`/`classmap`/`get_declared_classes` over any Models dir exists in `tests/` or `bin/`. |

**Severity: HIGH → MED.** It is dead code pointing at a dropped table, not a shipping failure.

---

## F1 — three dead relations + three dead models

**(a) Delete the three relations and the three model classes.**
Feasibility VERIFIED: zero callers in `src/`, zero in `tests/`, zero in `bin/`, zero in `docs/`. The migration's stated intent — *"the wire nests no object there"* — makes deletion the honest answer; option (b) would resurrect a fabrication the migration exists to remove.
Cost: 3 files deleted, ~31 lines, plus 9 lines removed from `TfUpdate.php`. **No regeneration needed** — and critically, **nothing to make the generator stop emitting**, because the catalog already emits nothing. Mirrors the exact shape of the `participants` half of the same commit, so it is the *consistent* completion of work already done.
Half-done leaves: nothing breaks; the classes are unreachable.
Worse: none. It removes a trap.

**(b) Restore the three tables.**
Feasibility: technically possible (revert the fold), but it **contradicts the committed migration's stated audit row C5** and would need a new migration + the two MySQL reconciliations updated (`CuratedDialMigratesOnMysqlTest.php:362-364` pins them as created-then-dropped). It reinstates a fidelity defect the repo deliberately fixed and audited to `COPYING-GAP=0`.
Cost: new migration, 2 test files, a re-opened audit failure.
Worse: **strictly.** Regresses a committed, audited correctness decision to make dead code keep compiling.

**(c) Point the relations at the folded parent columns.**
Feasibility: the columns exist (`channel_id/chat_id/user_id` on `tf_updates`, verified in shape + DDL). But this is **not a relation** — a scalar is not a `hasOne`. You would be replacing a `child()` builder-returning method with something returning a scalar attribute, which changes the signature for every hypothetical caller and re-introduces the naming lie (`channel()` implying a child row).
Cost: 3 rewritten methods + 3 classes become unused anyway.
Worse: **yes** — it preserves the false mental model ("there is a child row") that caused the drift in the first place.

**Recommendation: (a), and it is the cheapest and the only one that leaves no lie behind.**
Early signal: if anyone adds `$update->channel()` back, that is the signal the mental model survived. A cheap guard — the **test that already exists in spirit**: `ResolvedColumnsMatchShippedDdlTest` proves catalog↔DDL agreement but nothing proves *model files* agree with the catalog. **Asserting "every `Tf*` class in `Mirror/Models/` names a table that exists in the shipped DDL" would make this class of drift IMPOSSIBLE**, and would also have caught the original half-clean. That gate is the real prize, not the deletion.

**Does the generator need to change?** No — and that is worth stating explicitly because it is the question that determines whether the fix survives regeneration: `mirror-catalog.json` and `mirror-shape.json` have 0 occurrences, and `wipe()` (`SchemaRegenerator.php`) only deletes `src/Schema/Generated/{migrations,Models,Data,Factories,Validators,Requests,Events}`. Nothing regenerates `src/Teleframe/Mirror/Models/`.

---

## F2 — `??`/`===` precedence, two homes

**Line numbers in the ledger are stale.** The bug is at **`PinsDeclaredForeignKeyLegs.php:413`** (Mirror) / **`:377`** (Schema), not 357/329.

Precedence **proven by execution**:
```
$fc = ["account_id"];  buggy: $fc[0] ?? null === 'user_id'  → string(10) "account_id"   (truthy)
                                            correct: (…)    → bool(false)
$fc = ["account_id","user_id"]; index 1:    buggy → "user_id"   correct → bool(true)
```
The condition is **truthiness of any non-empty foreign-column string**, not equality.

Reach: **192** classes in `Mirror/Models/` use the buggy trait; **2** base classes (`TfMirrorModel`, `TlAnchorModel`) use the correct copy. Both files are **phpstan-clean** at level 5 (verified), so the tree is not already red here.

**(a) Add the two parens at `:413`.**
Feasibility VERIFIED — this is the *only* code difference between the two files:
```
$ diff <(strip comments from Mirror) <(strip comments from Schema)
160,156c160,156
<   if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
>   if (($declared['foreign_columns'][$index] ?? null) === self::TENANT_KEY) {
```
Cost: 2 characters. No regeneration. Lands alone; nothing depends on the wrong behaviour.
Worse: nothing — but it leaves two homes.

**(b) Delete the Mirror copy; reach the Schema one via a shared base.**
Feasibility: **structurally sound but larger than it looks.** `Mirror/Models` classes do not share a base *among themselves* — 169 extend `TfChildModel`, 41 extend `TfMirrorModel`, 38 extend `MirrorChildModel` (which extends `TfChildModel`). All three chains already bottom out at `TfMirrorModel`, so you would `use` the Schema trait there and strip `use PinsDeclaredForeignKeyLegs;` from 192 files.
Cost: **1 trait deletion + 192 `use` line removals + a docs update** (`TfMirrorModel:17-21` argues the pin lives on the base because `wipe()` deletes generated trees — the same argument extends cleanly). **No generator change** — the generator only emits `extends TfMirrorModel`, which is already its obligation.
Half-done = the worst state: 192 files edited, trait still present, nothing gained.
Worse: a 192-file mechanical diff for a 2-character bug, in a lane that must not write. The churn/risk ratio is poor **as a bug fix**.

**(c) Make the base classes shared so there is exactly one implementation.**
This is (b) done for the right reason: it collapses 2 implementations → 1, which is the doctrine's concern-separation rule applied literally — two homes for one concern is a contradiction risk, and it *has already produced a contradiction* (the two copies disagree at exactly the line that matters). The bug is the **proof**, not a hypothetical.
Cost: same as (b).

**Recommendation — a two-step, deliberately sequenced:**
1. **This week: (a).** Two characters, phpstan-clean file, lands alone, restores correctness.
2. **Then (c), as its own goal**, because the deletion of a copy is a structural change that deserves its own review and its own verification — not a rider on a one-character fix.

The honest counter-argument to step 2: **a two-line fix that makes both copies correct is not a *contradicting* pair of homes — it is two correct homes.** The hazard is real but it is dormant while they agree. So (c) is worth doing for *drift-resistance*, not for correctness.

**Early signal for F2:** the condition arms only if a tenant FK is ever declared multi-column with `user_id` **not at index 0**. A test that declares such an FK is the tripwire that never fires today.

---

## F3 — `$keyType` against `varchar` primary keys

**Corrected counts** (ledger says 42 / 258; measured):
- **246** generated models extend `TfMirrorModel`.
- **38** generated models have a `varchar(255)` `id` as their Eloquent scalar PK and **inherit `keyType='int'`** — `TfBotInlineResults*` (7), `TfBusinessChatLinks{,Title}` (2), `TfStarsSubscriptions*` (5), `TfStarsTransactions*` (22), `TfStoreBuckets`, `TfStoreObjects`. All composite `(account_id, id)`, where the generator picks the **last** leg (`ModelGenerator.php:591-593`).
- **0** generated models emit `keyType` — `grep keyType ModelGenerator.php` returns nothing; it emits only `$incrementing` (`:589`), `$primaryKey` (`:596`/`:604`), `$timestamps`, `$casts`.
- The **12 hand-written Mirror roots already declare `keyType = 'string'`** — so the pattern was recognised and applied *only* in the hand-written layer. That is the drift.

**Mechanism VERIFIED end to end:**
```
vendor/.../Eloquent/Relations/Relation.php:509-510
    && in_array($model->getKeyType(), ['int', 'integer'])  ? 'whereIntegerInRaw' : 'whereIn'
vendor/.../Query/Builder.php  whereIntegerInRaw():  foreach ($values as &$value) { $value = (int) enum_value($value); }
```
An opaque Telegram id casts to `0`. It is **latent, not live**: the write path is `MirrorFactWriter` via `DB::table()->upsert()`, which never consults `$keyType`.

**No test pins this.** `grep -rn "keyType\|getKeyType\|whereIntegerInRaw" tests/ bin/` returns exactly one hit — `tests/Laravel/Models/TfAccountTest.php:65`, asserting `'int'` for a Laravel model whose PK genuinely is int. **The mirror `$keyType` is unpinned by anything.**

### The three options

**(a) Generator emits `$keyType` when `castFor($pkType) === 'string'`.**
Feasibility VERIFIED: `ModelGenerator::renderModel()` already computes `$scalar` at `:591-593` and already calls `self::castFor((string) $shape->columnType($table, $scalar))` for casts at `:615-617`. The value is *already in hand* — this is a 3-line emission.
Cost: generator edit → **all 258 generated files change** → the committed tree must be regenerated in the same commit, or the idempotence gate fails. Regeneration is therefore **mandatory and must ship together**.

**(b) Override `getKeyType()` once on `TfMirrorModel` to read the model's own cast.**
Feasibility VERIFIED, and this is the strongest option:
```php
// TfMirrorModel.php — $casts is ALREADY generated correctly per column
public function getKeyType(): string {
    return ($this->casts[$this->getKeyName()] ?? null) === 'string' ? 'string' : 'int';
}
```
- `Model::getKeyType()` is at `Model.php:2352`, **not final** — and Laravel's own `HasUniqueStringIds:72` overrides it the same way, so this is a supported vendor idiom, not a hack.
- It covers **all** 246 generated models *and* every hand-written descendant, because `TfChildModel extends TfMirrorModel` and `MirrorChildModel extends TfChildModel`.
- The 12 hand-written `'string'` overrides become redundant but harmless (they'd be shadowed — worth a note, not a blocker).
- **It survives regeneration by construction**, and for the *same documented reason* the tenant pin lives there: `wipe()` touches only `src/Schema/Generated/*`, and `TfMirrorModel`'s own docblock (`:17-21`) states exactly this argument. Option (a) puts a security-shaped property in the generated tree; option (b) puts it on the base, where the generator's only obligation is `extends TfMirrorModel`.
- Cost: **one method, one file.**

**(c) Stop using Eloquent relations on string-keyed tables.**
Feasibility: the premise is weak — the relations are what carry the **tenant pin**, which `TfMirrorModel:22-27` and `AccountContext`'s zero-callers establish as the **sole** tenant boundary. Removing relations removes the boundary.
Cost: a security regression.
Worse: **catastrophically.** Rejected.

### Recommendation: **(b), plus (a) as a follow-on gate — not as the fix.**

(b) is cheaper *and* safer: one file, zero regeneration, zero generated-tree churn, structurally impossible to regress. (a) is the right *shape* but costs a full regeneration and puts the property in the tree that `wipe()` deletes.

**Cheapest way to make it IMPOSSIBLE, which is the question actually asked:** (b) *is* it — deriving from the model's own generated `$casts` means there is no second place to get out of sync. Add the test as a **second, independent** belt:
> assert that for every mirror model, `getKeyType()` equals `ModelGenerator::castFor($shape->columnType($table, scalarPK))`.

This is buildable today: `mirror-shape.json` carries per-column `type` + `primary` + `ordinal` (verified), and `ModelGenerator::castFor()` is a public static. It pins **both** the base override and any future per-model drift. Nothing equivalent exists (verified above).

**Early signal:** the first `->with(...)` or `->find()` on any of the 38. Cheaper early signal available *today* — a static check that no `Tf*` class with a `varchar` scalar PK inherits `keyType='int'`, which would have fired at commit time.

---

## F4 / F5 — performance

**Path correction:** the writer is `src/Schema/Mirror/MirrorFactWriter.php`, **not** `src/Teleframe/Mirror/` as the ledger states.

**F4.** `$columns`, `$keys`, `$graph` are method locals at `:654-658`, discarded each call. `write()` is invoked **once per update** (`MirrorUpdateIngester::ingest()` takes a single `$payload`, `:64`). Each call re-introspects every distinct table in that update — 3 queries (`getColumnListing`, `getIndexes`/`getForeignKeys`, PK listing) per table.

**One ledger claim does not survive:** there is no docblock asserting *"memoised for the process."* The docblocks say **"per-table cache, by reference"** (`:976`, `:1158`, `:1348`), which is **accurate**. The inline re-entrancy note at `:648` is about the *clue* buckets, not the DDL caches. So F4 is a real inefficiency with **no false documentation** — smaller than reported, and correctly stated.

**F5.** `static ?\WeakMap $declaredKeyLegs` in a trait is copied per using class — **proven by execution**:
```
A::poke($o,'A-only');  A has: true    B has: false    same WeakMap instance? false
```
192 Mirror classes vs 2 base classes.

### Case for fixing now
- F4 is on the **hot ingest path**, and its cost scales with **message complexity**, not traffic — a photo message with an album touches far more tables than a `updateUserStatus`.
- Both caches are **pure functions of `(connection, table)`** — no row data, nothing that can leak across batches. The re-entrancy hazard that justifies the locals applies to the *clue* buckets (`:646-649` explains this precisely), **not** to DDL.
- Hoisting them is mechanical and low-risk: a per-connection static keyed the way `PinsDeclaredForeignKeyLegs` already keys its own memo (`$connection->getName().'|'.$table`).

### Case against fixing now
- The write path is already `upsert()`, not per-row Eloquent — the ledger and I agree construction is O(1) per message. F4/F5 do not make that worse.
- F5's real cost is **introspection queries on relation construction**, not on write. It is bounded by how many relations the ingest path actually builds — and the ingest path is `MirrorFactWriter`, which **never builds Eloquent relations at all**. F5's 193-vs-2 asymmetry is currently costing **zero** production round-trips, because nothing in `src/` traverses a mirror relation on the hot path.
- Both fixes touch code that other lanes may be in.

### Which shows up first at scale
**F4, clearly.** It is per-message and unconditional; it fires on every single update whether or not any relation is ever touched. F5 only fires when a relation is constructed, and on the ingest path that is never.

**Recommendation:** fix **F4**, skip **F5**. F4 is on the hot path with a clear trigger. F5 is a latent inefficiency that a hoist would fix *for free* if it ever rode along with F2's option (c) — because collapsing to one base class automatically collapses 192 caches to 2. **That is the cheapest possible fix for F5 and it is a by-product of a change worth making anyway.** Do not do it as standalone work.

---

## F6 / F7 / F8 — docs and premises

**F6 — CONFIRMED, and worse than reported.** `MessagesUnion.php` is **142 lines**, so the "correct" Provenance at `:57` citing `:174,715` refers to the *migration*. So do `:84` and `:414`:
```
migration :84  →  " *"                              ← a docblock line
migration :414 →  "$table->boolean('comments')..."  ← a real column, not a creation site
real sites    →  migration :174 (tf_messages), :715 (tf_messages_service)
```
The file therefore carries **two contradictory citations for the same fact ~30 lines apart**, and the measured counts it asserts (**22/13**) I verified **correct** by parsing the blueprint blocks. Fix: one citation pair. ~2 lines.

**F7 — UNPROVEN, correctly characterised.** The premise at `:52-55` rests on *"Telegram keeps the two id spaces disjoint"*. `MessagesUnionTest.php` seeds ids `1,5` / `3` / `9` / `10` — **all distinct**, so the property is never exercised. `SafeDelete.php:127-129` takes the **opposite** position explicitly. I did not attempt to settle the Telegram question and it should not be settled by assertion. Cheapest honest fix: either seed a **shared id** across both tables and assert the current behaviour, or downgrade the comment to state the assumption and name it as an assumption.

**F8 — CONFIRMED.** Three docblocks (`TfMessage.php:51`, `TfMessageEntity.php:55`, `TfMessageReplyMarkupRows.php:64,79`) credit `AccountScope` with a leg it never supplies. `AccountContext::set()`/`for()` have **zero `src/` callers** — only `tests/` and a bare `singleton()` binding at `TeleframeServiceProvider.php:118`. `TfMirrorModel.php:24-27` already states this correctly, so **the correct statement already exists in the repo** — the fix is to point three docblocks at it. Doc-only, ~6 lines, zero risk.

---

## Recommended sequence

### Safe to land alone (no dependency on anything else)

| # | Fix | Files | Why standalone |
|---|---|---|---|
| 1 | **F2(a)** — two parens at `:413` | 1 file, 2 chars | phpstan-clean file; nothing depends on the wrong behaviour; matches the sibling copy exactly |
| 2 | **F6** — correct the `:84`/`:414` citations | 1 file, 2 lines | pure comment; counts already verified correct |
| 3 | **F8** — repoint three docblocks at `TfMirrorModel:24-27` | 3 files, ~6 lines | the correct text already exists; pure comment |
| 4 | **F1(a)** — delete 3 dead relations + 3 dead classes | 4 files, ~40 lines | zero callers anywhere; no regeneration; completes the mirror-half of an already-committed cleanup |

### Must land with X

| # | Fix | Coupled to |
|---|---|---|
| 5 | **F3(b)** — `getKeyType()` on `TfMirrorModel` | **+ the new keyType-vs-cast gate test.** The override alone is right but unpinned; the gate alone would be a test describing an unfixed bug. They are one change. **No regeneration.** |
| 6 | **F2(c)** — collapse the two trait copies | 192-file mechanical diff. Its own goal, own review, own verification. **F5's fix is a free by-product** — do not do F5 separately. |

### Defer

| # | Finding | Why |
|---|---|---|
| 7 | **F4** — hoist the DDL caches | Real, hot-path, no false docs. But it is a **performance** change with no correctness claim, and the surrounding tree has other lanes in it. Do it when the model layer is otherwise quiet. |
| 8 | **F7** — the disjointness premise | Settling it needs a Telegram-side answer this repo does not have. Either pin the assumption with a shared-id test or relabel it. **Do not** assert it either way. |

---

## Worth doing this week

**F1(a), F2(a), F3(b)+gate, F6, F8.** All five are small, all five land independently or in one paired unit, none requires regeneration, and none has been touched by another lane.

## Latent traps for the next person

1. **The generated tree can never see F1.** Every gate enumerates from `mirror-catalog.json` / `mirror-shape.json`, not the filesystem. A model file pointing at a table that does not exist is *structurally invisible*. **The gate that would close this — "every `Tf*` class names a table present in the shipped DDL" — is worth more than any single fix in this brief.**
2. **The hand-written layer is hand-maintained and drifts.** 12 `'string'` keyTypes there, 0 in the generated layer, for the same 38 tables. Two layers, one concern, one already wrong.
3. **`TenantOnlyLeg` is inert only by accident.** Every shipped tenant FK is single-column, so the buggy precedence at `:413` happens to return the right answer. The first multi-column tenant FK arms it — and `tenantOnlyLeg()` is on the **sole** tenant boundary (`AccountContext` has no `src/` callers).
4. **`MirrorFactWriter` builds no Eloquent relations at all.** The write path is `upsert()`. That is why `$keyType` is inert today *and* why F5 costs nothing in production — both disappear the moment someone introduces a relation on the hot path.

## Claims marked UNVERIFIED

- **"The suite is green"** — I did **not** run PHPUnit (the lane forbids running migrations). I established F1's trigger statically: the test no longer calls the three relations, the generator emits nothing for them, and no gate enumerates the model directory. I did not execute the suite. **F1's residual being dead code is VERIFIED; the suite's overall state is not.**
- **"38 models" and "the 12 overrides"** — measured by parsing `$casts`/`$primaryKey` in generated files and the `keyType` grep. The ledger's 42/258 figures did not reproduce; I did not chase the delta.
- **F7's Telegram-side claim** — not investigated. Correctly left as unproven by the ledger; I am not upgrading it either way.
- **F4's "~90 round trips per message"** — directionally right, magnitude unverified. The realistic figure is `3 × (tables touched by that update)`, which I did not sample across real update shapes.
