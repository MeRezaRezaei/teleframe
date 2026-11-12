ROOT-CAUSE AND FIX one CI failure. Repo: /home/codeh/Documents/projects/teleframe

CI run 38764410834 (2026-10-15) — shard-3 fails:
  MeRezaRezaei\Teleframe\Tests\Schema\RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
  Failed asserting that two strings are identical.

SEPARATELY, the `regen-gates` GitHub Actions workflow ALSO failed in that same run (36m9s).

READ FIRST: AGENTS.md section "Generated artifacts — never hand-edit", which documents the committed regeneration-idempotence gate:
  php bin/regenerate --out=/tmp/regen-a && php bin/regenerate --out=/tmp/regen-b && diff -r /tmp/regen-a /tmp/regen-b
and its committed-tree form:
  diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated
"any non-zero exit means the committed generated tree drifted, and the fix is to run php bin/regenerate and commit the result."

YOUR JOB — determine WHICH of these it is, and fix it:
(a) NON-DETERMINISM: two consecutive regenerations differ from each other. This is a real generator bug — some generator emits unordered output (map/set iteration, timestamp, float formatting, or unsorted glob). Fix the GENERATOR so output is byte-deterministic. Never fix by sorting the diff output.
(b) DRIFT: regen-a == regen-b, but they differ from the committed tree. Fix by running `php bin/regenerate` and committing the result — BUT first confirm the regenerated content is CORRECT, not a regression someone hand-wrote into the committed tree. Compare the actual differing lines and say which direction the truth lies.
(c) Something else entirely, including the possibility the test itself has a stale expected-value fixture.

FILE SCOPE: the generator sources under src/Schema/ (NOT any file carrying `@generated`), the test `tests/Schema/RegenerationGoldenTest.php`, and `.github/workflows/regen-gates.yml` if the workflow itself is at fault. Do NOT hand-edit anything under `src/Schema/Generated/**` or any `@generated` file.

HARD RULES: `preg_*()` is BANNED outside src/Laravel, src/Schema, src/Bot — so it IS allowed in src/Schema, but prefer none. Do not commit.

GATE:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 php bin/regenerate --out=/tmp/regen-a && timeout -k 5 900 php bin/regenerate --out=/tmp/regen-b && timeout -k 5 120 diff -r /tmp/regen-a /tmp/regen-b; echo "idempotence exit=$?"
  timeout -k 5 120 diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated; echo "committed-drift exit=$?"
  timeout -k 5 600 vendor/bin/phpunit tests/Schema/RegenerationGoldenTest.php --testdox
tests/Schema is historically slow; size timeouts, report exit 124 honestly.

REPORT BACK: which of (a)/(b)/(c) it is with evidence, the root cause with file:line, what you changed, the three exit codes above after your fix, and — if (b) — whether the committed tree was wrong or the generator was.

I'll start by orienting on the repo and the failing gate.

Both gates pass. So the failing assertion is the **hardcoded pin**, not the generator. Let me verify the pin's provenance and check the second failing workflow.

Both diff gates are green and the committed tree reproduces exactly. The pin is the stale side. Let me prove it a third time and independently measure the `model_relations` number.

Confirmed: the failure is at **`RegenerationGoldenTest.php:256`** — the pin assertion. Lines 252 and 255 passed, which is itself the determinism proof. Now the second failure:

Three failures in regen-gates, not one — all three point at the same commit. Let me read the other two fixtures.

The CI run's sha isn't in local history (public mirror re-exports a sanitised tree). Let me check whether the two *other* regen-gates failures are still red at HEAD.

All other assertions in the file are satisfied — only the pin is stale. Applying the fix:

`EveryRelationConstrainsItsWholeDeclaredKeyTest` is green at HEAD (repaired later by `7d67b976`); `ModelGeneratorTest` is still red. Now running the full gate as specified:

All three gates pass. Final state check:

## Verdict: **(c)** — the test's hardcoded pin was the stale side. Not (a), not (b).

### Evidence it is neither (a) nor (b)

Both diff gates were green **before I changed anything** (regen is fast here — 0.24s, not minutes):

```
idempotence exit=0          # diff -r /tmp/regen-a /tmp/regen-b
committed-drift exit=0      # diff -r /tmp/regen-a/src/Schema/Generated src/Schema/Generated
```
Three independent runs (a, b, and a third I added) all wrote manifest `564c7bfb…9e392`, and `diff -r a-vs-c` was also clean. The CI failure was at **`RegenerationGoldenTest.php:256`** — the *third* assertion in that method:

- `:252` `assertSame($hashA, $hashB)` — **passed** ⇒ determinism holds ⇒ not (a)
- `:255` `assertSame($hashA, $committed)` — **passed** ⇒ fresh run reproduces the committed manifest ⇒ not (b)
- `:256` `assertSame(self::COMMITTED_MANIFEST_SHA256, $committed)` — **failed** ⇒ the constant was behind

Those two passing siblings are what make this diagnosis mechanical rather than a guess.

### Root cause — `tests/Schema/RegenerationGoldenTest.php:127`

Commit **`9c628c95`** ("horizontal relations, …", 2026-10-14) added `src/Schema/Generator/HorizontalEntityRelations.php`, regenerated the tree, and updated the committed manifest — `counts.model_relations` `406 → 660`, internal `hash` `58d760b1 → 33dcdbbb` — **without touching the test file**. The pin kept naming the *previous* manifest's hash (`9b57f477…`, the value the manifest had at `4d9dc1ae`).

### Direction of truth: the **committed tree was right**, the pin was wrong

Not merely "regenerate and commit" (the file's own docblock warns that reflex is unsafe) — the `660` is independently **accurate**:

- `SchemaRegenerator::countRelations()` counts relation returns in the in-memory bucket; counting the same predicate over the **committed files on disk** gives `209` `belongsTo` + `451` `hasMany` = **660**, matching exactly.
- **Zero** duplicate relation accessors within any of the 257 models ⇒ the 254 new edges are distinct named relations, not the emitter double-writing one.
- 73 models carry a `HORIZONTAL, not a foreign key` edge and 66 carry `ResolvesEntityPeer` — consistent with what `9c628c95` claims it generated.

Nothing was regenerated; no `@generated` file was touched.

### What I changed

One file, one constant: `COMMITTED_MANIFEST_SHA256` → `564c7bfb4f7d60d5a03877b671c048871f1a2730c4490593b293c238a151e392`, plus a dated docblock entry recording what moved, the three-run determinism proof, the independent count, and the remaining out-of-scope red. **Not committed**, per instructions.

### Gate after the fix

```
idempotence exit=0
committed-drift exit=0
phpunit exit=0            # 7 tests, 3443 assertions — all ✔, incl. "Regeneration is deterministic and matches committed pin"
```
No exit 124s. Sizing note: a full `bin/regenerate` is **0.24s** and the whole golden file runs in 0.77s, so these three commands need ~10s total, not 900s.

### The second failure: `regen-gates` is **not** a workflow fault

Run 38764410696, job `regen-idempotence` (36m4s). Steps 9–14 — every regeneration gate — all **passed**:

| step | result |
|---|---|
| Regenerate twice into two temp trees | ✅ |
| Two temp runs byte-identical | ✅ |
| Committed tree = fresh generation (drift gate) | ✅ |
| Ship run (+`--ship`) matches committed tree | ✅ |
| No STALE generated migration | ✅ |
| Schema sources are READ-ONLY inputs | ✅ |
| **PHPUnit — Schema and DataCore suites** | ❌ |

Step 15 carries the same `RegenerationGoldenTest`. It logged **three** failures, all from that one commit — the shard partition just split them across lanes:

1. `RegenerationGoldenTest` pin — **fixed here**.
2. `EveryRelationConstrainsItsWholeDeclaredKeyTest` (`267 is less than 10`) — **already green at HEAD**; repaired later by `7d67b976` (2026-10-17) which split the single total bound into three class bounds. Verified locally: green.
3. `ModelGeneratorTest::test_every_declared_foreign_key_becomes_a_relation` — **still red at HEAD**, verified locally (32s, `Tests: 23, Failures: 1`). Root cause is the same `660/406` shape: `tests/Schema/ModelGeneratorTest.php:338` asserts `assertSame($inLayer * 2, $emitted)` — an **equality where the test's own name states a floor** ("every declared foreign key *becomes* a relation"). `9c628c95` deliberately added 254 relations that have no FK, so `emitted` is 660 against a ceiling of 406. The fix is `assertGreaterThanOrEqual` (or subtract the horizontal edges first).

**That file is outside the scope you gave me**, so I left it alone — flagging it rather than silently widening scope. Note `.brain/agent-registry.md` already has a sibling lane registered as `ci-isolation-1` → "MirrorRedeliveryTest 660/406 + RoutingCache 267/10 isolation", which is the same assertion family.

One working-tree caveat: `git status` also shows all six `.github/workflows/*.yml` modified. **I did not touch them** — that is the concurrent `ci-network-1` lane (composer-network resiliency, per its own comments) editing the same checkout.
