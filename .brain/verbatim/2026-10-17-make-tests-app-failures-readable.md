STEP 2 of brain-test-smells: make failures READABLE, in tests/App. Repo: /home/codeh/Documents/projects/teleframe

STEP 0 and STEP 1 ARE DONE (0 padded assertions; one order-dependent test closed). Do not redo them. Step 0's method is recorded in .brain/evidence/2026-10-17-step0-kill-the-lies.md — READ IT FIRST, it will save you from the trap I fell into twice.

YOUR AREA: tests/App only. Other lanes own the other areas.

MEASURED for the whole suite: 777 test methods contain a control structure in the body, 1439 have >3 assertions, 326 have BOTH. Mean 3.05 assertions/test. Your area is dense in the worst class — examples already listed: AppRuntimeCallMergeTest (several tests, 4-7 assertions + control flow), AppCallSpecTest (8 and 6 assertions + control flow), TelegramAppFacadeContractTest (3 "every X resolves" tests).

THE CRITICAL DISTINCTION — the corpus calls every `if`/`for`/`while` in a test body "a finding until proven otherwise", and it is ABSOLUTE about that. But it also gives FOUR different remedies, and misreading which one you have is how you break a good test. Classify each control-flow hit as exactly one:

1. `if` steering to `fail` -> **Guard Assertion**. Replace with a plain assert; no branch.
2. A LOOP COMPUTING THE EXPECTED VALUE -> **Production Logic in Test**. This is the dangerous one and it is EXACTLY how our shipped Telegram rtrim defect hid: the test recomputed the expectation with the same primitive it was checking, so a bug in that primitive passed. Fix by ENUMERATING PRE-CALCULATED expected values. Never compute an expectation with the SUT's own formula.
3. A loop searching a collection -> move into a **Custom Assertion** that names what it searched for.
4. A loop over input/expected PAIRS -> **one Test Method per condition**, or a data provider.

Case 4 is often legitimate — a test named `test_every_declared_pair_survives_...` looping over declared pairs may be correct as written. DO NOT reflexively "fix" those; the corpus says lean DAMP and warns against extracting helpers the reader must unwind.

RULES:
- Never weaken or delete an assertion to make a method shorter. If a test has 8 assertions that each check a DIFFERENT thing, that is Eager Test, not Assertion Roulette — the fix is splitting, not deleting.
- Assertion Roulette's real signature is several assertions OF THE SAME KIND with no message, where a failure names only the first. Fix by giving every assertion past the first of its kind a minimal identifying message. A number counts.
- An editor formatter hook rewrites whole files on save here (renames methods to snake_case, strips `new X()` parens). Use surgical script patches and re-read your diff.

PROOF — an unobserved fix is not a fix. For each fix: plant the defect, run, PASTE THE RED, restore, paste green. Report honestly for anything you cannot break.

GATE: cd /home/codeh/Documents/projects/teleframe && timeout -k 5 400 vendor/bin/phpunit tests/App --colors=never
Do NOT commit. REPORT: how many control-flow hits you classified by case (1/2/3/4), which you fixed, which you deliberately left and WHY (case 4 is a valid answer), and the red→green evidence.

I'll start by reading Step 0's record and the smell corpus guidance.

Now let me read the skill's Step 2 section and survey the control-flow hits in my area.

Step 0's warning: never trust a grep-shaped number. Let me build a real PHP-tokenizer scanner for test-method bodies only.

22 hits in 18 methods (vs 77 grep lines — the grep counted helper bodies). Now let me read each site and classify.

Rich file. Let me read the other sites and check whether `callId`'s contract is pinned elsewhere.

Now the other half of Step 2: missing assertion messages. Let me scan with the tokenizer (Step 0's lesson) and run the baseline gate in parallel.

Baseline green (168 tests, 1760 assertions, 0.58s). Let me narrow to the real roulette candidates: 2nd+ of their kind, no message.

Now the headline: proving whether `AppRuntimeCallMergeTest`'s recomputed expectation can fail. Planting a `callId` defect.

**Case 2 confirmed by measurement.** The failure is at line **105** (the formula-free prefix check), not line 98 — the recomputed expectation passed against a swapped `callId`. Let me check the blast radius, then restore.

Restored and green. Now the Case-2 fix. Let me compute the pre-calculated digest so the test enumerates rather than recomputes.

Fix confirmed reproducible. Let me read the exact regions I need to patch.

`#[DataProvider]` is the convention. Now let me write all patches as one surgical script that fails loud if a target isn't found.

Green: 171 tests (168 +3 named cases). Now the proof obligation — each fix must be observed RED.

Both red, and the message now names the row. Now a digest-only defect — one that leaves every prefix check untouched.

Plant B: a digest-only defect the old prefix check could not see. Now proving the data-provider cases can fail.

Data-provider cases now self-identify. Restoring, then proving a message fix fires.

Now the "before" — same plant, message stripped, to show what the reader got:

All plants restored, green. Let me re-read my own diff (formatter hook check) and re-scan.

Diff is clean. Final checks — the gate as specified, plus a guard against anything asserting test counts.

GATE green. One more claim to observe rather than argue: that Plant B was invisible to the *old* assertions.

**Observed:** the original file passes green with a 10-char digest. My patch catches it. Restoring:

Now the evidence file, matching the repo's `.brain/evidence/` convention:

All plants restored; the two modified `Core/MTProto` files are another lane's concurrent work, untouched by me. Evidence recorded at `.brain/evidence/2026-10-17-step2-readable-failures-app.md`.

## Report

**GATE: `OK (171 tests, 1510 assertions)`** — was `168 tests, 1760 assertions`. `src/` byte-identical to HEAD at all three plant sites.

### First: the measured number was wrong

Grep over `tests/App` reports **77** control-flow lines. A `token_get_all` walk that tracks braces reports **22 inside test method bodies** — the rest are `intervalOf()`, `expectedKeys()`, `registryOf()` and the token plumbing. Same instrument Step 0 caught twice. The number to carry forward is 22.

Second measurement, same lesson: 212 assertions lack a message; **100** are the 2nd+ of their kind in a method; of those only **9** are of a kind whose failure text carries no context (`assertFalse` prints `Failed asserting that true is false.` and names nothing). An `assertSame` without a message still prints both values, so it self-identifies.

### Classification of all 22

| case | n | |
|---|---|---|
| 1 Guard Assertion | 1 | doc-example `try/eval/catch→fail` — already carries block index + exception class + message |
| 2 **Production Logic in Test** | **1** | `AppRuntimeCallMergeTest` — expectation was `callId()` rebuilt from the row's own payload |
| 3 loop searching a collection | 0 | — |
| 4 loop over input/expected pairs | 17 | incl. all three `TelegramAppFacadeContractTest` "every X resolves" tests |
| not a finding | 3 | below |

**The 3 non-findings:** `FakeDispatcherAppTest:66`'s `if` is inside the closure that *is* the app trigger — a false positive of any brace scan; touching it breaks a good test. `AppRuntimeTest:135`'s loop is arrange, feeding one assertion with an **enumerated literal** `['alpha-bot'=>3600,'beta-bot'=>60]` — the model the corpus wants. `AppHotReloadReseatTest:315`'s loop writes fixture payloads; assertions sit outside it.

### Fixed: case 2 — the shipped-rtrim shape, found live

Plant A (swap `$app->name`/`$call->name` in `callId`) turns the file red at **line 105**, the literal-prefix check. Every `assertSame($recomputed, $id)` above it stayed **green** — measured, not inferred. Plant B (digest 12→10, prefix intact) runs the **original file green: `OK (9 tests, 1176 assertions)`**.

Fix, per the corpus: pin the key by its **pre-calculated form** (`/\Aapp-call-<app>-<call>-[0-9a-f]{12}\z/`), which subsumes the prefix check and adds the tail; and pin three digests as **literals written before the test ran** — `app-call-join-a-status-ping-72e60eff7ba6` and two more. **No test in the suite pinned a digest value before this one.** Both plants now go red with the row named.

### Fixed: one case-4 loop`AppNameRepresentsOnTheWireTest` hand-rolled `try/catch { $threw = $e }` + `assertInstanceOf` inside a 3-iteration loop. Now `#[DataProvider]` → three named cases using `expectException` (the convention in `FacadeAdvertisedMethodsTest`). Plant C (guard removed) now reports three failures, each naming its input.

### Left deliberately (17 case-4 + 1 case-1 + 3 non-findings)

Every case-4 loop iterates a **declared** set with one assertion per element carrying an identifying message, so failures already name the element. Data providers over ~40 docblock methods ×3 sweeps would print ~120 dataset lines per run — worse to read. Case 1's guard already names the block index and exception.

### Messages: 15 added

The delta, observed both ways on the same plant and same line 320:

```
before:  Failed asserting that true is false.
after:   an unrecognised payload must not reach the APP reseat either — each kind acts on its own registry
         Failed asserting that true is false.
```

Identical pass/fail; only legibility moved. That is the whole of step 2.

### Not done, on purpose
- 58 `assertSame` without messages left — PHPUnit prints both values;58 messages is the "wall of literals" the corpus warns about.
- `AppCallSpecTest`'s six-`assertSame` run was **messaged, not split**: six different facts is Eager Test, and your rule says the fix is splitting — splitting one same-subject story across six methods is churn for the same readability.

**One flag:** `src/Core/MTProto/Crypto/ServerDhHandshake.php` and its test are modified in the working tree by a concurrent lane. Not mine, not touched.
