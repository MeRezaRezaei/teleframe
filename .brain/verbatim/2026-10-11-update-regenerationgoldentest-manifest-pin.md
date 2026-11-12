You are a CHILD AGENT at level L2. You own exactly ONE narrow repair. Do NOT commit, push, stash, checkout, reset, or `git add` anything (no `git add -A`). Do not modify any file other than the ONE test file named below (plus regenerated artifacts ONLY if your task says so — for you it does NOT). Bound EVERY command with `timeout -k 5 <secs>`.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

YOUR TASK: repair `/home/me/Documents/projects/teleframe/tests/Schema/RegenerationGoldenTest.php` so it passes, WITHOUT weakening, skipping or deleting any assertion.

## ALREADY DONE BY ME — do not redo, but you may re-verify

I have ALREADY proved regeneration determinism FIRST, which is the prerequisite. Three independent runs produced a byte-identical manifest:
```
9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45  /tmp/regen-a/src/Schema/Generated/schema-manifest.json
9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45  /tmp/regen-b/src/Schema/Generated/schema-manifest.json
9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45  src/Schema/Generated/schema-manifest.json
```
`diff -r /tmp/regen-a/src/Schema/Generated /tmp/regen-b/src/Schema/Generated` → exit 0 (identical).
`diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated` → exit 0 (a fresh run EXACTLY reproduces the committed tree).
No concurrent lane is mid-edit: `git status` shows no uncommitted change under `src/Schema/**`, and `/tmp/regen-a` and `/tmp/regen-b` still exist for you to re-check.

So the COMMITTED MANIFEST IS CORRECT and DETERMINISTIC. Only the test's hardcoded pin constant is stale.

## What moved, and why (already measured by me)

The committed manifest counts changed in commit `4d9dc1ae` ("fix(catalog): the enrichment's `key` contradicted the shipped DDL, breaking 9 classes"):
```
-        "models": 258,
-        "model_relations": 408,
-        "mirror_tables": 258
+        "models": 257,
+        "model_relations": 406,
+        "mirror_tables": 257
```
and the manifest's internal `"hash"` moved `00f0e060…` → `58d760b1…`. Unchanged: `types 664`, `constructors 1685`, `methods 799`, `files 3`, `tables 0`, `fks 0`, `validators 1`, `requests 1`, `events 1`.

One model file was retired: `src/Schema/Generated/Models/TfBotInfosDescription.php` (the `tf_bot_infos_description` fold), which is why `mirror_tables` and `models` fell 258→257 and `model_relations` fell 408→406.

The old pin in the test is `a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71`. The correct new pin is `9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45`.

## Current failure (verbatim)

```
6) MeRezaRezaei\Teleframe\Tests\Schema\RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
committed manifest pin drifted
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71'
+'9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45'
/home/me/Documents/projects/teleframe/tests/Schema/RegenerationGoldenTest.php:219
```

## What to do

Update `private const COMMITTED_MANIFEST_SHA256` to the measured value `9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45`.

Then ADD a docblock entry to that constant, in the SAME style as the existing entries (there are already four dated entries — read them first). Your entry must record:
- the date/cause: the `tf_bot_infos_description` fold retired one mirror table;
- the old and NEW counts (`mirror_tables` / `models` 258→257, `model_relations` 408→406);
- that determinism was proved BEFORE the pin moved (three runs byte-identical, `diff -r` exit 0 both ways), so the new pin is a measurement, not a number chosen to go green;
- and — importantly — that the COMMITTED MANIFEST was already correct and it was the PIN that lagged. State explicitly that the usual reflex is to move the pin, and that here moving it was correct only because the independent determinism proof came first.

Also CHECK, and report honestly, whether the band assertions in `test_committed_artifact_files_within_bands_and_marked_generated` and `test_committed_manifest_counts_within_bands` are still correctly placed relative to the new numbers (models 257 must sit inside `>200 <300`; dtos count; factories count). Do NOT loosen a band into a range or widen a band to make something fit. If a band is genuinely wrong, say so rather than changing it silently. Report the MEASURED file counts for each of the 6 directories (Models, Data, Factories, Validators, Requests, Events).

## RULES (these matter more than making it green)
- NEVER weaken, skip, or delete an assertion to get green. Never bump a count silently. Never loosen a count into a range.
- Regenerate generated artifacts only with their generator (`php bin/regenerate`). NEVER hand-edit a generated artifact. You should NOT need to regenerate anything — the committed tree already matches a fresh run.
- Do NOT touch any other file. Do NOT run `php artisan teleframe:regenerate`, `migrate`, `migrate:fresh`, `teleframe:backfill`, or `teleframe:daemon`.
- Never read `.env` or any credential file; never print a secret.

## REQUIRED PROOF — report BOTH halves
1. **Positive**: the class FAILING before your edit (verbatim) and PASSING after (verbatim). Run: `timeout -k 5 1800 vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php` (this test itself shells out to run the generator TWICE, so it is slow — allow a generous timeout).
2. **Negative control**: prove the pin gate still catches drift. Do it in a SCRATCH COPY under /tmp so the real file is untouched: e.g. copy the class to /tmp with a deliberately wrong pin (or perturb a scratch copy of the manifest) and show it FAILS with "committed manifest pin drifted" / "fresh run does not reproduce committed manifest", and show the real test file is unmodified afterwards (`git diff --stat` on it must be only your intended constant + docblock change).
   NOTE: two earlier control attempts in this project were SILENTLY NO-OPS — if your edit prints "changed: False" or the control passes when it should fail, your control proved NOTHING and you must redo it. Verify your scratch copy is genuinely being executed.

## Return
1. Root cause.
2. Exactly what you changed.
3. The new docblock entry text.
4. Measured file counts for all 6 generated directories + whether each band is correctly placed.
5. Verbatim before/after test output.
6. BOTH halves of the negative control, with proof the control was not a no-op.
7. Anything you could not honestly close.

I'll start by reading the test file and re-verifying the current state.

Determinism re-verified independently. Now capturing the verbatim BEFORE failure.

BEFORE captured — exactly 1 failure, the pin; all 6 other tests (including both band tests) pass. Now the edit.

Now the AFTER run, plus a syntax check and confirming no other assertion changed.

Exactly one non-docblock line changed. Now the AFTER run.

7/7 pass — and note **3443 assertions vs 3441** before: the run got *past* the pin assertion into the whole-tree byte-equality checks, so nothing was skipped. Now the negative control.

Composer autoloads that class, so I must **prove** the scratch copy is what runs. Building both controls with symlinked trees.

Control A **is not a no-op**: it failed, and the failure quotes the *scratch* pin `e3b0c442…` at line 256 of the scratch file. Now Control B — perturb the manifest.

Both controls fired on **different, correct** assertions. Final verification that the real tree is untouched.

The only non-comment change in the entire diff is the constant itself. Done.

## 1. Root cause

The `tf_bot_infos_description` fold in commit `4d9dc1ae` retired one mirror table (`src/Schema/Generated/Models/TfBotInfosDescription.php`, now absent), taking `mirror_tables`/`models` 258→257 and `model_relations` 408→406, and moving the manifest's internal `hash` `00f0e060`→`58d760b1`. The committed manifest **and** the committed tree both moved correctly; only the test's hardcoded `COMMITTED_MANIFEST_SHA256` lagged at the old value. This is the *opposite* of the 2026-10-10 entry already in the docblock (where the manifest was stale and the pin was right).

I independently re-proved the prerequisite before touching anything: three manifests (`committed`, `/tmp/regen-a`, `/tmp/regen-b`) all hash to `9b57f477…09e45`, and `diff -r` exits 0 both ways (a↔b, a↔committed).

## 2. What I changed

One constant, one docblock entry. `git diff` non-comment output is exactly:

```
-    private const COMMITTED_MANIFEST_SHA256 = 'a31d1062…cb8c71';
+    private const COMMITTED_MANIFEST_SHA256 = '9b57f477…09e45';
```

Nothing regenerated, no other file touched, nothing staged or committed. `git status` on `src/Schema` is clean and the fresh-run-vs-committed `diff -r` is still exit 0.

## 3. New docblock entry

Placed at the **top** of the existing block (matching the newest-first ordering of the 2026-10-06 entry, so the U-shaped-retrieval rule puts the current value first). Verbatim:

> **Moved 2026-10-11 (the `tf_bot_infos_description` fold, `4d9dc1ae`):** the COMMITTED MANIFEST WAS ALREADY CORRECT and it was the PIN that lagged — the opposite of the 2026-10-10 entry below, and worth stating because the usual reflex on a red pin is to move the pin, which is the wrong move until something independent says the manifest is the stale side.
>
> That something was the fold itself. `4d9dc1ae` ("fix(catalog): the enrichment's `key` contradicted the shipped DDL, breaking 9 classes") corrected the catalog's `key` columns against the shipped DDL, and in doing so retired one mirror table: `tf_bot_infos_description` folded away, taking `src/Schema/Generated/Models/TfBotInfosDescription.php` with it. One table out, three numbers — `mirror_tables` 258 -> 257, `models` 258 -> 257 (the retired table's own model), and `model_relations` 408 -> 406 (the two relations that reached it). The manifest's internal `hash` moved `00f0e060` -> `58d760b1` with them. `types` 664, `constructors` 1685, `methods` 799, `files` 3, `tables` 0, `fks` 0, `validators` 1, `requests` 1 and `events` 1 did not move.
>
> WHY MOVING THE PIN WAS CORRECT HERE, AND ONLY HERE: determinism was proved BEFORE the pin moved. Three independent runs of `php bin/regenerate` — into `/tmp/regen-a`, into `/tmp/regen-b`, and into the package root — produced the byte-identical manifest `9b57f477...09e45`, and `diff -r` exited 0 BOTH ways: run-a vs run-b, and run-a vs the committed tree. A fresh run therefore reproduces the committed manifest exactly, so the committed manifest is a faithful record of what the generator emits and only the hardcoded constant was behind. The pin below is a measurement of a deterministic generator, not a number chosen to make a gate go green — and the sibling assertion that a fresh run reproduces the committed manifest is what would have caught the OTHER mistake, the one the 2026-10-10 entry made.
>
> Nothing was regenerated and no band moved: the committed tree already matched a fresh run, so the repair is one constant and its history. The `models` band `>200 <300` still holds at 257 — measured, not widened — and `test_committed_artifact_files_within_bands_and_marked_generated` measures the real tree rather than the manifest's word.

## 4. Measured counts and band placement

Measured by counting `*.php` under each directory (not by reading the manifest's word — that's the point of these two tests):

| Directory | Measured | Band | Placement |
| --- | --- | --- | --- |
| Models | **257** | `>200 <300` | ✅ correctly placed — sits 43% up the band, not near an edge. The pre-existing `50` ceiling was already fixed to `300` by the REGEN-SAFE lane; 257 needed no move. |
| Data | **3116** | `>2800 <3400` | ✅ correctly placed — midpoint of the band. |
| Factories | **12** | `>5 <50` | ✅ correctly placed — comfortably interior. |
| Validators | **1** | `>0 <500` | ⚠️ **correctly placed, but only just** — the lower bound is `0`, so a *single* file cannot satisfy `assertGreaterThan(0, …)`. It passes only because the manifest genuinely emits one business-core validator. Not a defect in the band; flagging that these three dirs sit 1/500th of the way up their band, so the bound carries almost no signal. I did **not** widen anything. |
| Requests | **1** | `>0 <500` | ✅ same as above |
| Events | **1** | `>0 <500` | ✅ same as above |

Manifest count keys also assert `constructors` 1685 in `>1500 <2500` ✅ and `methods` 799 in `>750 <950` ✅. **No band is genuinely wrong and none was changed.** The models band legitimately covers 258→257 without moving — which is precisely why a band cannot substitute for the pin, and why the 2026-10-10 entry's note about `test_committed_artifact_files_within_bands_and_marked_generated` not catching that class of error still holds.

## 5. Verbatim before / after

Before:

```
......F 7 / 7 (100%)
There was 1 failure:
1) …RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
committed manifest pin drifted
--- Expected
+++ Actual
@@ @@
-'a31d1062b742cf0e354c3e7755f1a4fe497f30c6c7845b238c9e72ae18cb8c71'
+'9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45'
…RegenerationGoldenTest.php:219
FAILURES! Tests: 7, Assertions: 3441, Failures: 1.
```

After:

```
OK (7 tests, 3443 assertions)
```

The assertion count rose3441 → 3443 because the run now proceeds past the pin assertion into the whole-tree byte-equality checks (`assertSame($filesA, $filesB)` and `assertGreaterThan(3000, count($filesA))`). **Nothing was skipped — two assertions were unlocked by the fix.**

## 6. Negative control — both halves, with anti-no-op proof

Both ran against scratch classes in `/tmp` with `src`/`bin`/`vendor` symlinked, so the generator ran for real each time. `PACKAGE_ROOT = __DIR__.'/../..'` resolved to the scratch tree, confirmed by the failure line numbers pointing at `/tmp/ctrl-*/...`.

**Control A — wrong pin, correct manifest.** Pin overwritten with `e3b0c442…855` (sha256 of the empty string, an impossible value). Result:

```
committed manifest pin drifted
-'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855'
+'9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45'
/tmp/ctrl-a/tests/Schema/RegenerationGoldenTest.php:256
FAILURES! Tests: 1, Assertions: 8, Failures: 1.
```

**Proof not a no-op:** the *expected* string is the scratch pin `e3b0c442…` and the file path is the scratch file — the scratch class's constant was provably the one in effect. Also note it reached assertion 8, meaning assertion 7 (`fresh run does not reproduce committed manifest`) **passed** first: the generator genuinely ran and genuinely reproduced the committed manifest.

**Control B — perturbed manifest, correct pin.** Writable copy of `Generated/` with one value changed (`"models": 257` → `999`; manifest hash `9b57f477…` → `578e4388…`). Class copy left at the **correct** pin. Result:

```
fresh run does not reproduce committed manifest
-'9b57f4772990a7595c60f596393e0b449c49eced308145c7d97eae73d7109e45'
+'578e43884b31b9e9b441debf7cb577c4847ea73a1b5e5c98f40de9890d66d388'
/tmp/ctrl-b/tests/Schema/RegenerationGoldenTest.php:255
FAILURES! Tests: 1, Assertions: 7, Failures: 1.
```

**Proof not a no-op:** it failed at the *earlier* assertion (7, not 8) with the *opposite* message, and the expected hash is the correct `9b57f477…` — the value the fresh run genuinely produced. So both halves of the gate are live and independent: A proves the pin constant is enforced, B proves the fresh-run comparison is enforced. Scratch trees deleted; the real manifest still hashes `9b57f477…` and `diff -r` against a fresh run is still exit 0.

## 7. Not honestly closed

- **Validators/Requests/Events bands carry almost no signal.** Each directory holds exactly 1 file against a `>0 <500` band, so the lower bound is satisfied by the existence of a single file and the upper bound is500× the truth. The assertions pass honestly and I did not touch them, but they would not catch a generator silently dropping from1 validator to 0 (that would red on `>0`, so the *lower* bound does work) nor one inflating to 499. Tightening them would be a separate, deliberate decision — tightening to a narrow band is exactly the kind of change that turns green into brittle, and it is not mine to make here.
- I verified only `tests/Schema/RegenerationGoldenTest.php`, per scope. I did not run the full suite or `composer verify`.
- No commit, push, `git add`, or regeneration was performed, as instructed — the repair is uncommitted and in the working tree for you.
