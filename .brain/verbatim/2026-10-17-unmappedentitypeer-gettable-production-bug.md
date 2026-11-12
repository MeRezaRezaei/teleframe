ROOT-CAUSE AND FIX one production bug. Repo: /home/codeh/Documents/projects/teleframe

CI run 38764410834 (2026-10-15) fails in THREE shards with the SAME error:
  Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()

The key clue: `src/Teleframe/Mirror/Models/UnmappedEntityPeer.php:45` declares
`final class UnmappedEntityPeer extends RuntimeException`.
So an EXCEPTION instance is reaching code that expects a MODEL CLASS and calls
`getTable()` on it. Somewhere a "resolve the peer model" step either returns the
exception instead of throwing it, or a catch block swallows the exception and lets
the exception object flow on as though it were the resolved value.

AFFECTED TESTS (each failed in its shard):
- tests/Schema/ModelGeneratorTest.php::test_every_declared_foreign_key_becomes_a_relation  (shard-7)
- tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php::test_every_relation_constrains_every_leg_of_its_declared_key (shard-8, "Failed asserting that 267 is equal to 10 or is less than 10")
- tests/Ingest/MirrorRedeliveryTest.php::test_the_same_fact_delivered_twice_raises_nothing_and_does_not_duplicate (shard-7, "Failed asserting that 660 is identical to 406")

FILES TO READ FIRST:
- src/Teleframe/Mirror/Models/ResolvesEntityPeer.php
- src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php
- src/Teleframe/Mirror/Models/UnmappedEntityPeer.php
- src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php

RULES OF ENGAGEMENT (this repo is strict):
1. ROOT CAUSE FIRST, one hypothesis at a time. Do not fix until you can state the exact line where the exception becomes a value. `brain-debug` discipline: three failed guesses means re-architect, not a fourth guess.
2. Reproduce locally BEFORE fixing. Run the named tests and paste the real failure.
3. `preg_*()` is BANNED in src/** — zero regex. Use string functions.
4. Never edit a file with an `@generated` marker. `src/Schema/Generated/**` is generated; fix the GENERATOR, not its output.
5. Do NOT commit. Do NOT touch tests other than the three named above.

GATE (targeted only — never the full suite, never `composer verify`):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/phpunit tests/Schema --stop-on-failure
  timeout -k 5 300 vendor/bin/phpunit tests/Ingest/MirrorRedeliveryTest.php tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php
  timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Mirror
Note tests/Schema is historically slow (~1758s); size your timeout accordingly and report exit 124 honestly rather than falling back to a full-suite run.

REPORT BACK: the exact root cause with file:line, RED evidence pasted, the fix, GREEN evidence pasted, and any test still failing — named.

I'll start by reading the named files and setting the goal.

Reproduced a real failure at HEAD. Let me widen the evidence before theorising.

Live RED confirmed at HEAD. Now let me partition the 660 empirically rather than theorise.

**Decisive partition** — the generator is correct (FK-derived = exactly 406 = 203×2; 254 extra are the deliberately-added HORIZONTAL relations). Now let me settle the reported `getTable()` claim by breaking the guard on purpose.

Exact reported error reproduced at the exact line. Restoring the guard:

Now the fix. The live RED is a **stale gate**: it conflates two relation mechanisms that share one shape.

GREEN — but a gate never observed failing is not a gate. Proving the new partition has teeth by planting a fabrication:

My plant was self-defeating — it still contained the word `HORIZONTAL`. Planting properly:

Trip-wire fires — 417 vs 406, RED. Restoring:

Something else is editing this working tree concurrently. Let me establish exactly what is mine.

Now the gates.

Exit 124 (honest report), but there were 3 errors before the timeout. Locating them:

A fourth, pre-existing failure surfaced — and it is in the peer-pair territory. Investigating before I report anything as fixed.

Passes in isolation — so it is order-dependent pollution. Determining whether my change is implicated:

Reproduced with `ModelGeneratorTest` absent entirely — so this fourth failure is independent of my change. Identifying its polluter so the report is actionable:

Confirmed. Final targeted gate on both named Schema tests together:

Memory server unreachable (`127.0.0.1:14242` refused) — not blocking; findings are below.

## Root cause

**The reported error is real and I reproduced it exactly — but it was already fixed at HEAD. The one live RED in your named tests is a different bug, and it is a stale gate, not a generator defect.**

### 1. `UnmappedEntityPeer::getTable()` — root cause, `src/Laravel/MirrorIngesterFactory.php:616-644`

`modelClassFor()` builds its table→class index by enumerating `src/Teleframe/Mirror/Models/*.php`, turning each *filename* into an FQCN, and reading `getTable()` off an instance. Its only guard was `class_exists($class)`. `class_exists()` is **false for a trait** (which is why the three parked concerns were skipped — false confidence) but **true for an ordinary class**, and `src/Teleframe/Mirror/Models/` deliberately holds one: `UnmappedEntityPeer extends RuntimeException` (`UnmappedEntityPeer.php:45`). So `new UnmappedEntityPeer` happened and `getTable()` fatalled inside the boot of **every mirror write**.

Nothing swallowed anything and no catch block let the exception flow on as a value — the exception was never *returned*, it was *instantiated* by the enumerator's `new $class` and then asked for a method it does not have.

**RED, by deliberately reverting the guard** (`is_subclass_of($class, Model::class)` removed):

```
1) MeRezaRezaei\Teleframe\Tests\Ingest\MirrorRedeliveryTest::test_the_same_fact_delivered_twice_raises_nothing_and_does_not_duplicate
Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()

/home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:636
/home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:147
vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php:35
/home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:118
/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorRedeliveryTest.php:100
```

That is your CI error verbatim, at the exact line. **Fixed already**, at HEAD, by `is_subclass_of($class, Model::class)` — commit `0b52d08a` (2026-10-17). Your CI run 38764410834 is 2026-10-15, eleven days earlier. Prevention gate already exists and passes: `tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php` reports `guard=exists+subclass_of(...) DISCRIMINATING files=250 admitted=246 rejected=4`.

### 2. The live RED — `tests/Schema/ModelGeneratorTest.php:337-342`, a stale gate

```
expected 203 in-layer constraints to yield 203 inverse and 203 forward relations, got 660
Failed asserting that 660 is identical to 406.
tests/Schema/ModelGeneratorTest.php:338
```

The assertion compared `$inLayer * 2` against **every** `hasMany`/`hasOne`/`belongsTo` the models emit. `HorizontalEntityRelations` (commit `9c628c95`, 2026-10-14) added a **second** relation mechanism whose relations share that exact shape, so the matcher could no longer tell "fabricated" from "second mechanism". The gate last changed 2026-10-06 — the feature landed eight days later and nothing revisited it.

Measured partition of the emitted models (docblock marker read off the generated source):

| mechanism | count |
| --- | --- |
| `Declared foreign key` (`hasMany`/`hasOne`/`belongsTo`) | **406** = 203×2 exactly |
| `HORIZONTAL` (`hasMany`/`hasOne`/`belongsTo`) | 254 |
| `entityPeer()` forwards (never counted by the matcher) | 87 |
| unmarked | **0** |

The generator's property is intact — 203 constraints still yield exactly 203 inverse + 203 forward. 660 = 406 + 254.

## The fix

`tests/Schema/ModelGeneratorTest.php::test_every_declared_foreign_key_becomes_a_relation` only. It now partitions the emitted relations on the marker the generator **already stamps into every relation's docblock**, and keeps the *exact* `=== $inLayer * 2` equality on the constraint half — which is where the anti-fabrication teeth were always meant to be. A relation that declares *neither* mechanism is named and fails, so the partition cannot be satisfied by deleting a marker, and the horizontal half is asserted non-zero so it cannot pass by silently deleting 254 accessors.

**The trip-wire, proven by planting a fabrication** (relabelled the tenant-root docblock as `Declared foreign key:`):

```
expected 203 in-layer constraints to yield 203 inverse and 203 forward relations, got 417 constraint-derived relations
Failed asserting that 417 is identical to 406.
```

My first plant was self-defeating and I discarded it — it still contained the word `HORIZONTAL`. Second plant fires. Gate restored.

## GREEN

```
vendor/bin/phpunit tests/Schema/ModelGeneratorTest.php tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php
OK (23 tests, 2822 assertions)

vendor/bin/phpunit tests/Ingest/MirrorRedeliveryTest.php tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php
OK (5 tests, 22 assertions)

vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Mirror
 [OK] No errors
```

`vendor/bin/phpunit tests/Schema --stop-on-failure` → **exit 124** at 900s, 46% (252/543), honestly reported — I did not fall back to a full suite.

## Still failing — named, pre-existing, NOT mine, NOT fixed

**`tests/Schema/Mirror/HorizontalEntityRelationsTest::test_a_dialog_resolves_to_the_entity_its_discriminator_names`**
`QueryException: table tf_dialogs has no column named peer_id`

Root cause: `tests/Schema/Mirror/HorizontalEntityRelationsTest.php:320-322`. `test_the_leg_scan_bites_when_a_column_is_renamed_away` renames `tf_dialogs.peer_id` → `peer_id_renamed` as its control and **never renames it back**. The next test in the class calls `plantDialogs()` (`:1054`) and inserts `peer_id` into a table that no longer has it. Passes in isolation (`--filter` → OK, 15 assertions); fails in any directory run. One-line-class fix is a restore or a transaction rollback in that control — but it is not one of the three you named, so per rule 5 I left it alone. It is plausibly the same root cause behind your shard-8 `267 is equal to 10 or is less than 10`.

Two of your three named tests pass unmodified. `EveryRelationConstrainsItsWholeDeclaredKeyTest` passes standalone **and** alongside `ModelGeneratorTest`; `MirrorRedeliveryTest` passes.

## Two things you should know

**This working tree has a second writer.** During my session, `.github/workflows/{verify-php,db-tracks,regen-gates,fidelity-audit,host-install,opencode-agents}.yml`, `tests/Schema/RegenerationGoldenTest.php` and the indentation of `src/Schema/Generator/HorizontalEntityRelations.php:446-449` were modified by something other than me. My net contribution is **only** `tests/Schema/ModelGeneratorTest.php` (+103/-8); no `@generated` file touched, no `preg_*` added, nothing committed. The `HorizontalEntityRelations.php` hunk is whitespace outside the string literals — semantically inert, and I deliberately did **not** revert it, because clobbering another writer's in-flight edit is worse than leaving it.

**Also worth noting:** my first trip-wire plant passed, which is exactly the "a gate never observed failing is not a gate" trap. Had I stopped there I would have reported a gate that does not bite.

<goal_continuation>
<progress_budget>
turns_remaining: 399
tokens_remaining: 9837187
elapsed_seconds: 1816
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
