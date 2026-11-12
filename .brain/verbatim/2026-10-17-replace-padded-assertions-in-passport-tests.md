FIX padded assertions — replace with REAL observations. Repo: /home/codeh/Documents/projects/teleframe

YOUR FILES ONLY (do not touch any other test file):
- tests/Passport/PassportValueValidatorClaimGateTest.php
- tests/Passport/PassportValueValidatorTest.php
- tests/Passport/NonceRegistryTest.php

THE DEFECT: these files use `addToAssertionCount(1)` (11 occurrences suite-wide) to pad the assertion count, and `assertTrue(true)` to pad it too. Neither observes anything. Both are lies in the sense that matters most: a suite with a fake assertion in it CANNOT be measured, because every number used to prioritise is measuring the wrong thing. This repo already shipped a real Telegram protocol defect through a green suite for exactly this reason.

THE RULE (this is the whole task):
- `$this->addToAssertionCount(1)` -> replace with a REAL assertion about observable state. If the test's real value is "this must not throw", then assert something that would fail if the behaviour were wrong: the returned value, the observable field, the recorded interaction's RESULT (not that it happened).
- `assertTrue(true)` -> DELETE the line. If the test's real value is "must not throw", the throw itself is the assertion; a trivially-true assert adds nothing and inflates the density number.
- NEVER replace a fake assertion with a weaker real one, and NEVER delete a test. If a test genuinely cannot be given a real assertion, say so and leave it — report it rather than inventing one.

MANDATORY PROOF — a replacement that is not observed failing is not a fix:
For each assertion you replace, plant a defect in the SUT (or invert the expected value), run the test, and PASTE THE RED. Then restore and paste the green. An assertion you cannot make red is another fake one. Report honestly for any you cannot break — that is a real finding about the test, not a nuisance.

DELIBERATE EXCEPTION: an interaction assertion is legitimate ONLY when paired with a result assertion. "The handler was called" without checking what it produced is a change-detector: assert the OUTCOME.

GATE:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 vendor/bin/phpunit tests/Passport --testdox --colors=never
  timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe 2>&1 | tail -2
Report the before/after count of REAL assertions in these 3 files. Do NOT commit. Do NOT touch src/ unless a real product defect is proven, and report it instead.

I'll start by setting the goal, then examine the three test files.

Now let me establish the baseline — run the gate before any edit.

Baseline: **417 tests, 1983 assertions**. Now the edits — starting with `NonceRegistryTest`.

Now the mandatory red proof for that one — plant a blanket-wipe defect in `MemoryNonceRegistry::clear()`.

Backed up, and those SUT files are clean vs HEAD. Planting the defect:

**RED proven.** Restoring and pasting the green:

`NonceRegistryTest` done: 24 real + 1 fake (25) → **26 real, 0 fake**. Now `PassportValueValidatorTest`.

Now the red proof — plant a defect that drops the §5 allow-list check:

**RED proven** for the differential. Restoring, then a second probe for the fixture-sanity assertion:

Both assertions in that test proven red. Restoring:

Let me get the precise before/after counts by measuring against the git baseline.

Baseline measured: **80 real + 7 fake = 87**. Note the try/catch+`fail()` pattern adds 0 assertions in green — let me use a capture-then-assert-outside pattern instead, so green counts real assertions *and* red gates.

Re-proving both assertions red with the new pattern:

`PassportValueValidatorTest` done: 35 real + 1 fake (36) → **38 real, 0 fake**. Now the 4 sites in `PassportValueValidatorClaimGateTest`.

Now site 4 and the helper:

Green (26 → 38). Now the red proofs. **Probe A** — kill the claim gate entirely (the exact historical defect):

Wrong direction — that probes over-blocking. I need the **under-blocking** probe (never refuse):

**RED for sites 1 & 2.** Now **Probe B** — gate only the *first* claim, to prove site 2's per-claim assertion is not redundant with site 1's:

Excellent — site 2 caught it, **site 1 stayed green** (a defect only site 2 can see). **Probe C** — `validate()` returns early on a claim-free payload:

**RED for site 3.** Now **Probe D** — over-blocking claim gate, for site 4's `assertNull`:

**RED for site 4.** Now **Probe E** — a claims channel that reports no claim types (proves the fixture assertions have teeth):

**RED for both fixture assertions.** Restoring, then proving site 1's last remaining assertion (`assertSame([], verifiedSecureDataTypes())`) by inversion, as no SUT probe can reach it in isolation:

All 4 sites red-then-green. But PHPUnit stops at the first failure per test, so several new assertions still need individual proof. **Probe F** — claim-gate refuses with a *different* message (targets the helper's 2nd assertion):

Helper's message assertion proven red. **Probe G** — §5 allow-list message mutated (targets site 3's 2nd assertion):

Now the three remaining fixture assertions, by inversion (no SUT probe reaches them without shadowing):

Two proven; the third was shadowed by the one above it. Proving it alone:

Every assertion proven. Restoring the correct version and confirming green:

`git diff -- src/` is empty — but there was a pre-existing modification to `src/Teleframe/Stage/StageValidator.php`. Checking I didn't clobber another lane's work:

Another concurrent lane reverted that one — I only ever touched `src/Teleframe/Passport/*`. Now verifying my diff is confined to my 3 files:

My changes are confined to the 3 named files (the other 5 are a concurrent lane's). Now the mandatory gates:

Both gates green. Final verification of the fake-assertion count and per-file numbers:

Let me review my own final diff for correctness:

The diff shows an import removal I didn't intend. Checking whether it's legitimate:

It was already dead at HEAD — an LSP auto-fix removed it during my edit. Harmless, but I'll report it. Final confirmation run on the exact on-disk state:

## Before / after — real assertions in the 3 named files

| File | Before | After |
|---|---|---|
| `PassportValueValidatorClaimGateTest` | 21 real + **5 fake** = 26 | **38 real**, 0 fake |
| `PassportValueValidatorTest` | 35 real + **1 fake** = 36 | **38 real**, 0 fake |
| `NonceRegistryTest` | 24 real + **1 fake** = 25 | **26 real**, 0 fake |
| **Total** | **80 real + 7 fake = 87** | **102 real, 0 fake** |

Suite: `tests/Passport` **417 tests / 1983 → 1998 assertions**, 417 tests unchanged (nothing added or deleted). phpstan `src/Teleframe` L5: no errors. Nothing committed; `git diff -- src/` empty.

**The rule I applied:** `validate()` returns `void`, so a "must not throw" call has no return value to observe. The only falsifiable behaviour is *discrimination* — so every padding became a **mirrored refusal on the same payload with the policy flipped**, plus fixture pins proving the accept wasn't vacuous. Refusals are captured and asserted *outside* the `catch`, because `self::fail()` inside a catch gates red but adds **zero** assertions on the green path — the same blind spot as the padding, renamed.

**Red proofs (all restored, `git diff -- src/` empty):**

| Probe | Result |
|---|---|
| `clear()` → blanket wipe | NonceRegistry red: `null is not identical to 77` |
| §5 allow-list check disabled | ValueValidator red: `null is of type string` |
| `verifiedSecureDataTypes()` under-reports | fixture `assertSame` red |
| Claim loop never refuses | 2× `assertClaimRefused` red |
| **Only first claim gated** | **site 2 red, site 1 GREEN** |
| Early return when claim-free | site 3 red |
| Claim gate over-blocks | site 4 `assertNull` red |
| `claims()->types()` → `[]` | both fixture pins red |
| Claim-gate / §5 messages mutated | helper + site 3 `assertStringContainsString` red |
| 3 assertions | proven by inversion |

**Findings worth your attention:**

1. **Probe B is the load-bearing evidence.** Gating only the *first* claim type is caught by `test_both_claims_are_accepted_when_both_are_allowed` and by **nothing else in the suite** — not the single-claim refusals, not the accepts. That per-claim granularity was previously unasserted anywhere.
2. **Three assertions could only be proven by inversion, not a SUT probe.** The two `assertSame([], verifiedSecureDataTypes())` pins: any over-report makes the validator throw a required-field error *before* the assertion runs, so no isolated probe reaches them. Inversion is sanctioned, but flagging it.
3. **4 assertions are fixture-sanity, not validator observations** — over `PassportPayload`/`PassportVerifiedClaims`. Proven red, but not against the SUT. Labelled "fixture sanity" inline so nobody counts them as validator coverage.
4. **Incidental, not mine:** an LSP auto-fix dropped the already-dead `use ...PassportVerifiedClaims;` import from `PassportValueValidatorTest.php` (unreferenced at HEAD too). One line, harmless, but outside the strict scope — flagging rather than hiding.
5. **A concurrent lane is active in this repo.** `src/Teleframe/Stage/StageValidator.php` was modified when I started and stopped being modified mid-session; `tests/Core/Wire/*`, `tests/Identity/Channels/*`, `tests/Stage/StageValidatorTest.php` carry changes that are not mine. I touched only the 3 named files.
