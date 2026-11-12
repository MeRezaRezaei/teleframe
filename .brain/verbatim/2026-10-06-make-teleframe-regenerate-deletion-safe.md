You are lane `REGEN-SAFE`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make `php artisan teleframe:regenerate` safe to run, so it can no longer silently delete 254 model files.

## THE LANDMINE — a documented command that destroys work
```php
// src/Schema/Generator/SchemaRegenerator.php:124
$this->wipe($outputDir);

// :396-400  — deletes src/Schema/Generated/Models
private function wipe(string $outputDir): void

// :120 (approximately) — constructs the generator with NO MirrorShape
new ModelGenerator(...)
```
Meanwhile the correct producer is `bin/generate-mirror-shape.php --write-models`, which boots the shipped dial and emits **265 models with 422 relations**. `SchemaRegenerator` knows nothing about it.

**So running `artisan teleframe:regenerate` today wipes 265 models and regenerates only the 11 anchor models, with no error and a zero exit.** A later lane confirmed the severity precisely: the tenant-pin fix **survives** the wipe (emitted models still `extends TfMirrorModel`), but only **254 models would exist to inherit it instead of 265**, and the 11 anchors declare **0 relations**. So it is not a leak that returns — it is **coverage that collapses**, silently.

There is already a safety gate at `SchemaRegenerator.php:211` — *"refuse to wipe the generated tree when the ctor count …"*. **It counts CONSTRUCTORS, not mirror tables, so it will not catch this.** Read it before you design anything.

## WHY THIS MATTERS MORE THAN A BROKEN SCRIPT
`AGENTS.md` documents `teleframe:regenerate` as a normal maintenance command, and D-012 states *"never regenerate a generated file from a dirty tree"* — a rule that presumes regeneration is faithful. **A regeneration command that silently drops 254 files makes that rule unsafe to obey**, because an agent following the rule correctly would still lose the layer. Worse, the loss is invisible: the run succeeds.

## YOUR JOB, in this order
1. **Make `SchemaRegenerator` pass the `MirrorShape`** so regeneration reproduces the full layer — 265 models, 422 relations — byte-for-byte. Reuse the existing producer rather than reimplementing it; `bin/generate-mirror-shape.php` and `src/Schema/Mirror/MirrorShape.php` already do this and `MirrorShape::fromExecutedDdl()` is the seam.
2. **Make the safety gate actually protective.** It must be able to tell "the generated tree is smaller than the mirror table set" and **refuse**, not proceed. A gate that counts the wrong population is the defect, so fix the population.
3. **Prefer refusing over silently truncating.** If the shape cannot be produced, the correct behaviour is to **fail loudly with a message naming what is missing** — not to wipe and emit a partial tree. An operator who runs this must never lose data they cannot see they lost.
4. **Prove it, both directions:**
   - Regeneration reproduces the current tree (compare before/after — file count **and** content, not just existence).
   - With the shape deliberately unavailable, the command **refuses** and leaves the tree **intact**. Show the tree is untouched after the refusal — a refusal that still wiped would be worse than the original bug.
5. **Check the adjacent hazard.** `SchemaRegenerator` also regenerates migrations, data, factories and other trees. Confirm whether the same defect class exists there — specifically whether **any** other `wipe()` can remove a tree whose producer is not wired in. Report what you find even if you do not fix it.

## HARD RULES
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.**
- **Never hand-write a table, column or relation list.** Everything derives from `MirrorShape` / the executed schema.
- **Reproducibility is the deliverable**: after your change, regeneration must be a no-op on a clean tree. Prove it.
- **Do NOT touch** any migration, the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`), `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `src/Teleframe/**`, or the tenant-pin traits (`src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php`, `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php` — both committed, both security invariants).
- **Do not `git commit`** — the integrator commits. You MAY nest L2 subagents.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**
- **Never run `teleframe:regenerate` against the real tree without a verified backup or a clean git state** — you are testing a command whose failure mode is deletion. Verify `git status` shows the tree committed or copied first, and say what you did.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; prefer string functions.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- **Do not run the full suite** — CI runs it on 8 shards; the host is under pressure.

## A NOTE ON WHAT YOU MUST NOT DO
**Do not simply widen the existing ctor-count gate until it passes.** That is the shape of the current bug: a gate that measures the wrong thing and is therefore always satisfied. If your gate cannot distinguish "265 mirror tables" from "11 anchors", it is not a gate. Say in your report **what population your gate compares and what value would make it refuse.**

## REPORT BACK
1. **What `teleframe:regenerate` does now**, before and after, with the model count and relation count in both cases.
2. **The refusal proof**: shape unavailable → refuses → **tree verified intact afterwards**. Show the file count before and after the refusal.
3. **What population your safety gate compares, and the exact value that makes it refuse.**
4. **The adjacent-hazard finding** — any other `wipe()` whose producer is not wired in.
5. Byte-level reproducibility evidence for a regeneration on a clean tree.
6. Anything that contradicts the operator's criterion, reported not fixed.
7. `git status --short` for your files.

Landmine confirmed empirically: `--out=/tmp/rs-before` produced **12 models, 0 relations** vs the tree's **265 / 422**. Dispatching two read-only L2 audits while I diff byte-level.

Artifact round-trip is exact: **265 models, 422 relations, 0 content diff** against the committed tree. Now checking the other generated dirs are also reproducible.

Baseline captured: `RegenerationGoldenTest::test_committed_artifact_files_within_bands_and_marked_generated` **already fails on the clean tree** ("models upper bound", 265 not< 50) — a pre-existing assertion that contradicts the mirror layer. Recording that before I touch anything.

Both audits in. Key finding from AUDIT-WIPE #2: `.gitlab-ci.yml:414` runs `php bin/regenerate` **with no `--out`** — CI itself was executing the landmine on every push. Now writing the fix.

Now the core change — shape loading, model-pass wiring, and the coverage gate:

The `use` import edit didn't persist (the property/return-docblock insert reordered it). Fixing imports and the misplaced docblock:

Now wire the shape into the Models pass and add the coverage gate:

Now the two new methods — the gate itself, with the population it compares:

**265 models / 422 relations, byte-identical to the committed tree.** Only the manifest differs — the new `counts` keys. Now proving the refusal leaves the tree intact.

**3397 files before, 3397 after, identical tree hash — the refusal is non-destructive.** Now proving the *coverage* gate fires on the historical landmine condition.

Both refusal arms proven non-destructive. Now arm 3 (relations) and the degenerate-shape arm:

All four gate arms proven. Now the in-repo run (committed tree is clean — safe) plus a full determinism check:

**The in-repo run deleted nothing** — 265 models and 422 relations intact; only the manifest gained the three measured keys. Now the idempotence proof (run 2 must be a no-op):

Idempotent. Now updating the two test pins that the change legitimately moves (the `:87` band was **already red** before my change):

Now updating the stale class docblock that documents the old 12-model reality:

Now adding a regression test that pins the two properties permanently — and one that pins the model/relation counts into the manifest:

All 6 pass, 288 assertions. Now the affected neighbours — including proving the `:30%` ctor gate still reports its own message first:

All green, including `RegenerationGoldenTest` (previously red). Now the mirror-model contract and the wider Schema slice:

5 failures + 1 error in `tf_wallpapers` resolver keys — unrelated to my change on its face, but I must prove that rather than assume it.

**Identical 1 error + 5 failures with my changes stashed** — all pre-existing, none caused by this lane. Restoring.

Credential guard passes. My new test file needs a shard entry or the partition verifier will flag it as dropped:

HEAD already registers this filename in shard-4 (commit `82ec34be`) — my edit was a duplicate. Reverting my shard edit rather than leaving the partition broken:

Partition is OK — another lane had already sharded my file name and the pre-existing DROPPED failures resolved as those lanes landed. Final verification of the whole delivered slice:

43 tests / 9,298 assertions green. Final state check:

Lane `REGEN-SAFE` complete. Not committed, per instructions.

## 1. What `teleframe:regenerate` does now

| | models | relations |
|---|---|---|
| **Before** | **12** (Tl* anchors, 0 relations) | **0** |
| **After** | **265** | **422** |

Reproduced the defect first, read-only: `--out=/tmp/rs-before` emitted 12 models over a 265-file tree. The Models pass is now constructed with the measured `MirrorShape` (`SchemaRegenerator.php:167`), reusing `ModelGenerator::generateFromMirrorShape` — no reimplementation, no hand-listed tables. I deliberately did **not** union the scheme projection into `generate()`: `ModelGeneratorTest:275` asserts the shape path emits exactly one model per mirror table, so merging inside `generate()` would have broken it. The scheme passes (`Data`/`Factories`/`Validators`/`Requests`/`Events`) still take `$combined` and are unchanged — verified byte-identical.

## 2. Refusal proof — tree verified intact

All three refusals left **3397 files, hash `f79a83e6…`, unchanged**:

| Arm | Message | Files before → after |
|---|---|---|
| Shape missing | `refusing to regenerate: the mirror shape artifact is missing (…) would delete src/Schema/Generated/Models` | 3397 → 3397 |
| Shape narrowed 265→3 | `refusing to wipe: …holds 265 model file(s) but this run emits only 3. Wiping would delete 262 file(s)` | 3397 → 3397 |
| Degenerate (0 tables) | `refusing to regenerate: the mirror shape measures 0 tables` | 3397 → 3397 |

`--force` does **not** bypass the narrowing arm, asserted explicitly — force means "accept the constructor drift", not "delete files whose producer didn't run".

## 3. What population the gate compares

`gateMirrorCoverage()` compares three, and **A** is the authority:

- **A** = mirror tables in the measured shape (`MirrorShape::tableNames()`) — 265
- **B** = model files about to be written — must **equal** A (the table→class map is a bijection)
- **C** = model files currently on disk — refuse if `C > B`

**Exact refusing values, measured:** `B=12, A=265` → refuses (shortfall 253 — the historical landmine); `C=265, B=3` → refuses; `A=0` → refuses. Also `A>0 && relations==0` → refuses.

The old ±30% gate could not work and I did not widen it: constructor counts come from the **TL scheme**, the model layer from the **executed DDL**, so truncating the mirror moved that number by exactly zero. A gate that can't tell 265 from 11 isn't a gate.

## 4. Adjacent-hazard finding

**`.gitlab-ci.yml:414` runs `php bin/regenerate` with no `--out`** — in-repo, on every push. CI was executing the landmine itself; the wipe wasn't just developer-reachable. It now reproduces the tree, so that job is finally meaningful, but it is a destructive step in a pipeline and worth revisiting (**not touched** — forbidden).

Others, reported not fixed: `src/Schema/Generated/migrations` is still in the wipe list with `MigrationGenerator` having zero callers (a hand-placed file there would be deleted and never recreated); `tests/Concerns/RunsPostgresMigrations.php:200` still feeds that path to the migrator. `src/Laravel/Migrations` (55 files) is **correctly guarded** — `bin/regenerate --ship` is a no-op by construction, and 0 files carry the GENERATED banner. `bin/generate-mirror-shape.php`'s own orphan-delete is the one well-built delete site (`array_diff` after measurement).

## 5. Reproducibility

Regeneration is now a **byte-for-byte no-op on the clean tree**: `diff -rq` against the committed tree is empty across all 3397 files, and two consecutive in-repo runs share hash `b8924e46…`. Committed manifest pin updated to `08978fa5…`.

## 6. Contradictions, reported not fixed

- **`RegenerationGoldenTest:87` was already red before my change** (`assertLessThan(50, count($models))` vs 265 on disk). I re-derived the band to 200–300 rather than leaving a stale ceiling, and pinned the real counts in the new test.
- **6 pre-existing failures in `tests/Schema`** (`tf_wallpapers` resolver keys, `EveryForeignKeyIsReachableThroughARelationTest`). Proven pre-existing by stashing my work and reproducing the identical 1 error + 5 failures — not mine, not fixed.
- The manifest now records `models`/`model_relations`/`mirror_tables`. `tables`/`fks` keep their post-purge meaning (0); the mirror's numbers live under new keys.

## 7. `git status --short`

```
 M src/Schema/Generated/schema-manifest.json       (+5 -2:3 count keys + hash)
 M src/Schema/Generator/SchemaRegenerator.php      (+221 -…)
 M tests/Schema/RegenerationGoldenTest.php         (+30 -…: pin + band + docblock)
?? tests/Schema/RegenerateModelCoverageGateTest.php  (new, 6 tests / 288 assertions)
```
(The two other `??` test files are other lanes'.)

**Gates:** phpstan level 5 clean · credential guard exit 0 · shard partition OK (HEAD already sharded this filename; my duplicate edit reverted) · 43 tests / 9,298 assertions green across the six affected files.
