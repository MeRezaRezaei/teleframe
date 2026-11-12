You are lane `ELOC-TENANT`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: give the **generated** model layer the same tenant-leg guarantee the hand-written layer just received, and prove it.

## WHY YOU EXIST — a security defect in work that was correct five minutes ago
D-026 was a **cross-tenant data leak**: relations constrained 2–4 legs of a 4-leg foreign key and never `account_id`, so a message under tenant 7 returned entity rows belonging to tenant 8. It was fixed in `src/Teleframe/Mirror/Models/` by a new trait:

```php
// src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php
// overrides newHasOne / newHasMany / newBelongsTo — the three seams every relation passes through
// legs come from Schema::getForeignKeys() on the EXECUTED schema, paired POSITIONALLY
//       columns[i] <-> foreign_columns[i]
```
Result there: **340/340 relations now constrain `account_id`**, 0 leaking, verified by a two-tenant fixture (`tests/Mirror/TenantBoundaryOnMessageRelationsTest.php`, OK 5 tests / 10 assertions).

**That fix does not reach this layer.** Measured:
```bash
grep -rlE "PinsDeclaredForeignKeyLegs" src/Schema/Generated/Models/ | wc -l     # → 0
```
So **all 422 relations in `src/Schema/Generated/Models/` still omit the tenant leg**, and the tenant gate scans only `src/Teleframe/Mirror/Models` + `src/Laravel/Models` — so this layer is **ungated** for exactly the leak that was just closed. `ELOC-MODELS` flagged it himself as his defect #2 and correctly did not add a competing pin in a lane he did not own.

## YOUR JOB
1. **Apply the same guarantee to the generated layer**, derived the same way — from the declared foreign key on the executed schema, positionally paired, **never transcribed, never a name prefix**. Do NOT hand-edit the 265 generated files: they are `@generated` and are overwritten. **The fix belongs in the generator or in a base class every generated model extends**, so that regeneration cannot remove the invariant. That is the whole point of D-028: *a security property must not live only in a regenerable tree.*
2. **Extend the tenant gate to cover this directory.** The existing gate does not scan it, which is why the gap was invisible. Widening an existing gate is correct here; adding a competing one is not.
3. **Prove it with two tenants and colliding keys.** One tenant is provably blind: with a single tenant, `account_id = X` is implied by `account_id = X`, so an unscoped relation returns identical rows. **The bug is a function of having two tenants.**
4. **Report the reachability number against the operator's 476 foreign keys** after your change, and reconcile it with `ELOC-REACH`'s earlier measurement of **211 of 476 reachable**. If the two disagree, say which is right and why — a hand-fixed figure proves the sweep was incomplete.

## HARD RULES
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.**
- **Never fabricate a relation to make a number improve.** 264 of the 476 keys are `account_id → telegram_accounts.user_id`, and `telegram_accounts` is the **application-layer credential vault** (encrypted `session`/`bot_token`). Pointing a mirror `belongsTo` at a vault credential class is a cross-layer security-surface decision that is **deliberately unresolved** — see `docs/decisions.md` D-028. **Do not close that gap to make the count look better.** Report it as open.
- **Every number measured by you, with the command.** Never transcribe from a plan or another lane — including 476 / 422 / 211 / 265 / 340 / 264 above.
- **Discover, do not transcribe.** No hand-written table, column or FK list.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/` is inside the allowance; prefer string functions.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**

## BOUNDARY — three lanes touched this area, so read carefully
- **You may edit** the generator path and the shared base classes: `src/Schema/Generator/**`, `src/Schema/Eloquent/**`, `src/Schema/Mirror/MirrorShape.php`, `bin/generate-mirror-shape.php`, `src/Schema/Generated/Models/**`, and the tenant gate.
- **Do NOT edit** `src/Teleframe/Mirror/Models/**` — that lane's work is committed at `01c174bf` and you must not disturb it. If you need to change `PinsDeclaredForeignKeyLegs` itself, say so and make the **minimal** change, keeping both layers working.
- **Do NOT touch** any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `src/Teleframe/**` outside `Mirror/Models`, or `tests/MySql/**`.
- **Do not `git commit`** — the integrator commits. You MAY nest L2 subagents.

## ALSO WORTH KNOWING — two open items you may inform but must not silently absorb
- **`teleframe:regenerate` is currently destructive to your layer.** `SchemaRegenerator::wipe()` deletes `src/Schema/Generated/Models` and constructs `ModelGenerator` with **no** `MirrorShape`, so running it would wipe all 265 models and regenerate only the 11 anchors. **Tell me whether your fix survives that path** — if the pin lives in the generator's input, it survives; if it lives in the emitted files only, it does not. That answer determines whether the regenerate fix is urgent.
- **Eager loading cannot be fixed** with Laravel's `addEagerConstraints()`, which matches one `whereIn` key. Do not attempt it; keep eager behaviour unchanged rather than worsening it, and say so.

## VERIFY BEFORE REPORTING
1. `php -l` everything you touch.
2. Two-tenant proof **before and after**, with the control half.
3. Reproducibility: `php bin/generate-mirror-shape.php --check` must still exit 0, and regenerating must **preserve** your invariant — prove it by regenerating and re-running the two-tenant test.
4. `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/ModelGeneratorTest.php` — must stay green.
5. Report whether your fix survives `teleframe:regenerate`.

## OTHER RULES
- Never read `.env`, never print a session value, an `access_hash`, or a real DB password. Never contact Telegram, never run `teleframe:regenerate` / `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon`.
- **Do not run the full suite** — CI runs it on 8 shards; the host is under pressure.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **Where the pin lives now** — generator input, shared base class, or both — and **whether it survives `teleframe:regenerate`**.
2. **The two-tenant proof**, before and after, with the control half.
3. **How many of the 476 foreign keys are now reachable**, and how that reconciles with the earlier 211 figure.
4. **Proof regeneration preserves the invariant.**
5. Which of the 264 `account_id → telegram_accounts` keys you did NOT close, and why.
6. Anything you found that contradicts the operator's criterion, reported not fixed.
7. `git status --short` for your files.

I'll start by orienting myself in the codebase and measuring the current state myself before changing anything.

Let me measure every number myself and read the relevant machinery.

All four operator numbers confirmed (0 pins in generated, 265 files, 422 relations, 340 control). Now reading the machinery.

Now the generated layer: base class, generator, and a sample emitted model.

Both numbers confirmed. Now the shared base classes and the gate that needs widening.

Now let me fan out two read-only L2 measurements that are independent of my design decision, while I settle the layering question myself.

While those measure, I'll settle the layering question — the deciding fact for where the pin lives.

Layering decided: `src/Schema/**` has **zero** code references to `src/Teleframe` (all 30 hits are skills markdown). Let me confirm the generated shape and the decisive detail about `AccountScope`.

Confirmed: `AccountContext::set()`/`for()` have **zero callers in `src/`** — so the generated docblock's claim "the `account_id` leg is enforced by AccountScope" is false. Let me see the parent side and D-028.

D-028 names the exact fix: the pin belongs in a hand-maintained base class. Let me verify which classes extend those bases, so I don't silently change other layers.

Major finding: **41 hand-written mirror models already extend `TfMirrorModel`** — so a base-class pin reaches both layers at once. Let me map the full inheritance picture before touching anything.

Full picture: `TfMirrorModel` → `TfChildModel` → 212 hand-written mirror models, plus 254 generated. So a base-class pin reaches both layers. One PHP semantic to verify before I commit to it:

PHP semantics confirmed: child trait wins, no fatal — so the committed lane stays untouched. Let me read the test harness and collect my two L2 measurements.

GEN-USAGE delivered: 254 `TfMirrorModel` + 11 `TlAnchorModel`, 211+211 relations, **zero `account_id` in any relation body**, and no production code eager-loads them. Let me establish the baseline gate state and one detail about the hand-written models.

Gate is green on the hand-written layer today. Now one detail — which hand-written models reach the Schema bases *without* the Mirror pin:

The 18 hand-written models on Schema bases have **0 relations** — so a base-class pin cannot change the committed lane's behaviour. One last PHP semantic to rule out a fatal before I write:

That fatal is my probe reading a *private* constant from outside, not a redeclaration. Confirming:

Verified: hand-written lane resolves to the Mirror trait (unchanged), generated lane to the Schema trait, no redeclaration fatal. Now the fix.

Now apply it to the two shared base classes:

`php -l` clean. Now widen the existing gate to cover the generated directory:

Gate passes — but a gate that passes can be vacuous. Let me prove the widening is real by removing the pin and confirming it **fails** (the control), and collect my other L2.

Both L2 measurements in, and the control **failed as required** — the widened gate genuinely covers the generated layer. Let me capture the exact leak count from that control.

Offenders are all `Schema\Generated\Models`. Let me extract the precise counts from that control run:

The control flagged **267** relations, not 422 — I must not report a number I can't explain. Let me measure exactly why, with a throwaway probe.

Precise: **314 → 0**. But the gate named 267 offenders, so let me resolve that discrepancy before reporting.

Let me measure with the gate's *exact* predicate rather than reason about the 267 vs 314 gap:

The gate's own predicate gives **314**, not 267 — the PHPUnit diff was truncated. Let me confirm that artifact so I report it correctly, then delete the probe.

Authoritative: **314** by the gate's own predicate; the PHPUnit diff prints only 267 — a reading artifact I'll flag. Now the real two-tenant proof. Let me confirm the generated class names:

Now the two-tenant proof for the generated layer, with the control half:

6/6 pass. Now the decisive **before** state — remove the pin from both bases and confirm the proof *fails*:

The before-state fails exactly as it should — but one assertion (`belongsTo`) passed even while broken, because a single lookup returns whichever row came first. That test can't detect the defect. Let me strengthen it.

One more assertion surviving the broken state by insertion-order luck. Let me strengthen it the same way:

5 of 6 now fail against the broken code — only the control passes, by design. Now reproducibility and the regeneration-survival proof:

`--check` exits 0 (MySQL available). Now the regeneration-survival proof — regenerate for real and re-run:

Regeneration is byte-identical, and the generator's own output confirms the census. Now re-run the full verification after regeneration:

All green. Let me check I haven't disturbed sibling lanes' relation tests or the scope proofs, and run targeted phpstan:

A sibling lane's untracked test fails. I must determine whether **I** caused it:

Pre-existing failure — identical with pins disabled, and it's another lane's untracked WIP. Not mine to fix. Final verification:

37 errors — but my ad-hoc `--level=5` bypasses the project's phpstan config. Let me use the project's own configuration and compare against the existing Mirror trait as a baseline:

The committed Mirror trait is **clean** under the project config while mine has 37 errors — that's mine to fix. Let me see them all:

Two distinct issues. Let me get the authority — the real `composer verify` phpstan run over `src`:

The whole-`src` gate is already 1000+ errors red. I must determine whether *my* trait adds to it. Decisive comparison — does the committed Mirror trait produce the same errors in context?

21 errors for the committed trait in one context; 37 for mine in two contexts. Let me verify the error *sets* are identical (not just the counts):

`comm` failed on sort order — that comparison is invalid. Let me measure the decision-relevant fact instead: did I make the **whole-`src` gate** worse?

Gate was already 3303 errors red; mine adds 36 — the same generic-variance finding class the committed lane already contributes. Since deviating would create drift risk, let me prove my copy is **logic-equivalent** to the committed one instead:

Exactly three differences, all semantically null (namespace; an inlined local; explicit parens around a `??`/`===`). Final state:

Let me clean up the phpstan cache dir I created and do a closing verification run:

All green: **34 tests / 2153 assertions**. Here is the report.

## 1. Where the pin lives now, and whether it survives `teleframe:regenerate`

**Shared base classes** — the only option that satisfies D-028. New `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php`, `use`d by `TfMirrorModel.php:33` and `TlAnchorModel.php:39`. Those are the **only two bases** the 265 generated models use (254 + 11, measured), so both anchor and non-anchor models are covered.

**It survives.** Proof, not argument: `git status` shows **0 modifications** under `src/Schema/Generated/Models/`. Regenerating (`bin/generate-mirror-shape.php`, *not* `teleframe:regenerate`) reproduced the emitted tree **byte-for-byte** (md5 `25f6f379…` before and after), and the two-tenant test passed again afterwards.

**The `teleframe:regenerate` landmine is still live and my fix does not defuse it.** `SchemaRegenerator` constructs `ModelGenerator` with **no** `MirrorShape`, so it would wipe the 265 models and emit only the 11 anchors. **The pin survives that wipe** — the emitted models still `extends TfMirrorModel` — but only 254 models would exist to inherit it, so the leak would reappear as 11 pinned models instead of 265. **The regenerate fix is urgent, on its own schedule.** I did not touch the regenerator (outside my brief).

I did **not** import the Mirror trait into a Schema base: `src/Schema/` had **zero** code references to `src/Teleframe/` (all 30 hits were `skills/*.md` prose), so that would invert the layering. Instead my copy is provably the same algorithm — executable-code diff shows only 3 deltas, all semantically null (namespace; an inlined local; explicit parens on a `??`/`===`).

**The committed lane is untouched** (`git diff HEAD -- src/Teleframe/Mirror/Models/` empty). Those 195 models `use` the Mirror trait in their own body, and a trait method in the class beats an inherited one — verified by probe (`TfMessage::seam() → MIRROR`, generated → SCHEMA). The 18 hand-written models on these bases declare **0 relations**, so they cannot change. Its own test still passes: 5 tests / 10 assertions.

## 2. Two-tenant proof, before and after, with the control

`tests/Schema/TenantBoundaryOnGeneratedModelRelationsTest.php` — two tenants, colliding `(peer_type, peer_id, id)` and colliding `link`.

- **Before** (both pins commented out): **5 of 6 fail** — `actual size 2 matches expected size 1`.
- **After**: **6 tests / 17 assertions OK**.
- **Control** (`test_the_control_half_…`) queries on exactly the key the generator emits, `hasMany(TfMessagesEntities::class, 'id', 'id')`, and requires it to return **both** tenants. It passes in *both* states — that is its job: it proves the fixture can express the leak.

Two assertions initially **passed against the broken code** and I strengthened them rather than leaving them: the `belongsTo` test and the payload test each checked tenant A only, and `first()` returned A's row because A was inserted first. Both now loop both tenants; a dropped leg makes both traversals return the same row, so the second fails.

## 3. Reachability against the 476

**All three figures are right; they were measuring different things.**

- **476** = every declared constraint in the executed schema. Measured by `PRAGMA foreign_key_list` grouped by constraint id (794 rows = 794 *legs*; cross-checks against the recorded MySQL figure).
- **475** = the `tf_*`-declared subset — `MirrorShape::fromExecutedDdl(…, mirrorOnly: true)` excludes the rest. Confirmed by the generator's own output: `foreign_keys=475 (in-layer 211, cross-layer {"telegram_accounts":264})`.
- **The 476th is `telegram_accounts.app_id → telegram_apps.id`** — one unnamed single-leg constraint declared by an *application-layer* table the mirror generator excludes by construction. That is the entire 475-vs-476 gap; there is **no** unclassified residue.

**`ELOC-REACH`'s 211 is correct** and I reproduce it: 211 in-layer constraints × 2 sides = **422 relations**, matching the emitted layer exactly. **My change moves no number** — it adds no relation, it adds a `where` to existing ones. Reachability was already 211/476; what was missing was that all 422 of those reachable relations reached *across* tenants.

The headline from the gate's own predicate, applied to the generated layer: **314 of 422 constrained no `account_id` before; 422 of 422 do now.** (The other 108 are the `hasMany` built by the 11 `Tl*` anchors, which carry their own base.) `account_id` appeared in 264 relation-bearing files only as a `$casts` entry or prose — **zero** relation bodies.

⚠️ **Do not read the gate's offender count off the PHPUnit diff.** It printed 267, not 314; the array diff truncates. I measured 314 with the gate's predicate directly.

## 4. Gate widening

Extended the **existing** gate (no competing gate): `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` now scans `src/Schema/Generated/Models` and resolves that namespace. One predicate, one population, both layers.

**Proved it can fail**: with the pin removed the gate reports `FAILURES! … Failures: 1`, every offender in `Schema\Generated\Models`. A gate that cannot fail is decoration. 2 tests / 13 assertions green after.

## 5. The 264 keys I did not close

All 264 `account_id → telegram_accounts.user_id`, single-leg, 264 distinct child tables. Pointing a mirror `belongsTo` at the credential vault (encrypted `session`/`bot_token`) is a cross-layer security-surface decision, **still open per D-028**. Closing it would have moved "reachable" from 211 to 475 of 476 — I did not do it to improve the number. **264 of 476 remain unreachable by design.**

## 6. Contradictions found — reported, not fixed

1. **The generator's docblock lies about the tenant leg.** It says the dropped `account_id` leg "is enforced by AccountScope". False: `AccountScope::apply()` no-ops without a context, and `AccountContext::set()`/`::for()` have **0 callers in `src/`**. That is D-027, and every one of the 682 docblock lines in the generated layer defers to it.
2. **The generator's docblock contradicts its own code.** It claims the inverse side "passes the FULL composite column arrays". All 211 `hasMany` pass two scalar strings — `tenantPair()` returns one pair (line 510). The claimed asymmetry does not exist.
3. **Sibling lane's test is already failing** — `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php` (untracked, not mine): 308 unreachable, all `account_id → telegram_accounts`. I confirmed it fails **identically with my pins disabled**, so I did not cause it. It is failing on the deliberately-open D-028 question.
4. **Dangling reference:** `src/Schema/Generated/Factories/TlStoryFactory.php` points at `TlStory::class`; no such model exists.
5. **phpstan is already 3303 errors red** on whole `src`. My copy adds **36** — the same generic-variance finding class the committed Mirror trait already contributes (21 in one context; mine is counted across two using classes). I deliberately did **not** chase these: deviating from the committed canonical copy to shave a count on an already-red gate would create exactly the drift risk the widened gate exists to catch.

## 7. Eager loading — unchanged, as instructed

Pinning is skipped under `Relation::noConstraints()` (the eager path), so eager behaviour is untouched. Safe to leave: `whereHas`/`load`/`loadMissing`/`withCount`/`has` → **0** each across `src/`; the only two real `->with(` sites are `->with('app')` on `Vault\TelegramAccount`. The known limit — `addEagerConstraints()` matches one `whereIn` key, so eager loads stay un-keyed — is named in the trait docblock, not hidden. Half-fixing it would trade a wrong-row leak for a silent empty result set.

## 8. `git status --short` — my files

```
 M src/Schema/Eloquent/TfMirrorModel.php
 M src/Schema/Eloquent/TlAnchorModel.php
 M tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php
?? src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php
?? tests/Schema/TenantBoundaryOnGeneratedModelRelationsTest.php
```

**Verification:** `php -l` clean on all 5; `php bin/generate-mirror-shape.php --check` exit 0; `ModelGeneratorTest` 21 tests / 2113 assertions OK; combined closing run **34 tests / 2153 assertions OK**. Zero regex in the new trait. No commit made. Probe deleted; `.phpstan-tmp` (my phpstan cache) removed. Not committed; integrator's call.

**Two things for you, not for me to absorb:** (a) the design decision to keep a second copy of the derivation rather than invert the layering should be appended to D-028 — `docs/decisions.md` is outside my allowed files, so I left it; (b) the `teleframe:regenerate` wipe needs fixing before anyone runs it.
