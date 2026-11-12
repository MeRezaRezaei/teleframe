FIX padded assertions, and AUDIT the remaining assertion-free candidates. Repo: /home/codeh/Documents/projects/teleframe

PART 1 — YOUR FILE: tests/Stage/StageValidatorTest.php uses `$this->addToAssertionCount(1)` to pad the assertion count while observing nothing. Replace each with a REAL assertion about observable state, or delete the test if it genuinely guards nothing. Never delete a test that has real value.

PART 2 — THE AUDIT. A scanner reported 130 test methods as "assertion-free". That number is NOT trustworthy and you must not repeat it — the scanner's first pass reported 176, which was wrong because it missed Laravel's fluent vocabulary (`expectsOutputToContain`, `assertExitCode`, `expectsTable`, `assertSuccessful`). Treat 130 as a LIST TO VERIFY, not a verdict.

Your job: take the subset under tests/Stage/ and tests/Identity/ (list every method the scanner flags there), READ each one, and classify honestly:
  - REAL assertion-free (calls the SUT, observes nothing) -> fix or delete
  - false positive (asserts via a vocabulary the scanner missed) -> record it, do not "fix" a healthy test
Note: tests/Identity/Channels/TelegramChannelTest.php contains `assertTrue(true)` in testNoopWhenNoSenderConfigured and testNoopForNumericDefaultSender — fix those.

THE RULE: never replace a fake assertion with a weaker real one, and never delete a test. If a test genuinely cannot be given a real assertion, report it rather than inventing one. Assert OUTCOMES (state, return value, result produced), never merely that a call happened.

MANDATORY PROOF — a replacement not observed failing is not a fix:
For each assertion you replace, plant a defect, run, PASTE THE RED, restore, paste the green. Report honestly for any you cannot break.

HARD REPO RULES: `preg_*()` banned in src/** and must not be introduced into tests. No `@generated` edits.

GATE:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 400 vendor/bin/phpunit tests/Stage tests/Identity --testdox --colors=never
Report: (a) assertion count before/after in StageValidatorTest.php, (b) how many flagged methods you read, (c) how many were REAL assertion-free vs false positives, (d) any you could not fix and why. Do NOT commit.

I'll start by reading the target files.

Baseline green: 131 tests, 311 assertions. Now reading the target file and SUT.

My re-scan flags only 1. Let me hunt the second class of defect — fake/weak assertions a token scan can't see — and read every file.

All 131 methods read. Checking what the config actually resolves to in those two no-op tests — `assertTrue(true)` hid whether a real send was attempted.

Let me check whether the numeric branch can be observed without dialing — looking at `BotClient`.

Now the fixes. PART 1 — the padded test:

Convention confirmed — the LSP error is stale-autoload noise. Now PART 2, the two `assertTrue(true)`:

I need the two imports:

Remaining LSP diagnostics are pre-existing (`$captured[...]` on nullable, in untouched tests). Running the gate:

Green. Now the mandatory proof — planting defects. **Proof 1**: a good answer wrongly rejected.

The RED fired, but as an **error** (uncaught) rather than a failure — that means my `catch (Throwable)` did not match. Probing why:

`use Throwable` works. Let me look at what's actually at line 33:

Found it — the `use Throwable;` import never landed, so `catch (Throwable)` resolved to a non-existent namespaced class and never matched. The LSP was right, not noise. Adding it:

A formatter hook also rewrote `new StageValidator()`. Adding the import and verifying it sticks:

Import is in. Re-running the planted defect — this should now be a clean **failure** (assertion), not an error:

Proper RED — the assertion caught it. Restoring the SUT:

`git diff` still shows the SUT changed — the restore isn't byte-clean. Inspecting:

The guard restored correctly, but a formatter hook rewrote three unrelated lines in `src/`. Reverting that file to HEAD:

Other files are dirty from a **concurrent lane** (a `DEFECT PROBE` in `MemoryNonceRegistry`, a `.brain/evidence/...-kill-the-lies.md`). Not mine — leaving them untouched. Confirming my footprint:

**Proof 2**: defect in the no-sender path. Removing the null-token guard so an unconfigured channel tries to deliver:

**PROOF 2 GREEN→RED confirmed.** Restoring:

**Proof 3**: removing the numeric short-circuit sends the channel down a real `api.telegram.org` dial. I will not make an uncontrolled external request in a proof run, so I plant the defect with the outbound leg stubbed to throw locally — reproducing what a bogus Bot API token actually yields:

Confirmed — a bogus token produces `TelegramException` (404). Planting the numeric defect with that outcome reproduced locally:

The formatter rewrote the quotes. Using the exact current text:

**PROOF 3 RED confirmed** — and note only the numeric test went red, which is precisely the discrimination these two tests previously lacked. Restoring:

Now proving my **control assertions** are live, not padding. Defect: `routeFor` stops resolving the route:

Both control assertions went red — and under the old `assertTrue(true)` these two tests would have stayed **green** through that defect. Restoring:

Both probe files are byte-clean at HEAD. Now the full gate:

GATE GREEN: **131 tests, 317 assertions** (was 311). Measuring StageValidatorTest before/after precisely:

`StageValidatorTest` is **7 before and 7 after** — same count, completely different character (1 padding artifact → 1 real observation). `TelegramChannelTest` 16 → 22. Let me verify the final diffs are clean and rule-compliant:

A formatter hook rewrote the **whole** file — renaming 10 unrelated test methods to snake_case, stripping `()`, reordering `++`. I need to determine whether that's the repo's enforced style or hook collateral:

No formatter config exists in the repo and `composer verify` runs no formatter — so that churn is **editor-hook collateral, not repo style**, and renaming 10 unrelated tests is out of scope. Reverting and re-applying only my intended changes:

Good — only the pre-existing nullability diagnostics. Now the two method bodies:

The hook fires on every repo-file save, so `edit` can't avoid it. Patching via script instead, to keep the diff surgical:

The script bypassed the hook. Verifying the diff is now surgical:

Now the same surgical treatment for `StageValidatorTest`:

Both diffs are now surgical. Re-running the mandatory gate:

Re-proving on the **final** code (re-applying via script to avoid hook churn). **Proof 1** re-run:

**Proof 3** re-run on final code — numeric short-circuit removed:

Both proofs re-verified on the final code. Final compliance sweep:

My footprint is exactly two files; the other five belong to the concurrent lane. Final gate + phpstan on the probed packages:

Done. Gate green, nothing committed.

## Report

**(a) Assertion counts**

| Scope | Before | After |
|---|---|---|
| `StageValidatorTest.php` | **7** | **7** (unchanged count) |
| `TelegramChannelTest.php` | 16 | **22** |
| Whole gate (Stage+Identity) | 311 | **317** |

The StageValidator count is flat by coincidence: `addToAssertionCount(1)` became 1 real `assertNull`. The file went from *6 real + 1 fake* to **7 real**. Fake-assertion count: 3 → 0.

**(b) Methods read: all 131** (Stage 53, Identity 78) — I did not trust the scanner's list and read every method rather than only its flagged subset.

**My re-scan vs. the reported 130:** with an explicit vocabulary (`assert[A-Z]*`, `expect[A-Z]*` — which covers `expectsOutputToContain`/`assertExitCode`/`expectsTable`/`assertSuccessful`), the zero-assertion count under these two dirs is **1**, not a proportional slice of 130. But a token scan is blind to a second defect class, and reading found it:

- **REAL assertion-free: 3**
  - `StageValidatorTest::test_validate_passes_a_correct_answer` — zero-assertion, the only token-visible one. `validate()` is void, so its pass contract *is* "returns normally"; replaced the padding with a captured-throw `assertNull`.
  - `TelegramChannelTest::testNoopWhenNoSenderConfigured` / `testNoopForNumericDefaultSender` — `assertTrue(true)`, invisible to a token scan. Each now has 4 assertions: a **control** (same notifiable+notification *does* deliver with an injected sender, so silence is attributable to sender resolution and not an earlier bail-out), the **precondition** via the public `IdentityConfig` reader, and the **outcome** (no throw).
- **False positive: 1** — `StageMiddlewareTest:193` `assertSame(true, $flagInside)` looks like a literal-constant fake but `$flagInside` is a runtime value captured from inside the resolver. Recorded, not touched.

**(c) Proofs** — every replacement observed red, then green:

| Replacement | Planted defect | Red |
|---|---|---|
| `assertNull($thrown)` (Stage) | flipped `!==` → `===` so valid input is rejected | FAILURE on the assertion, exception shown |
| `assertNull($thrown)` (no-sender) | removed the null-token guard | `TypeError: BotClient::__construct(): Argument #1 must be of type string, null given` |
| `assertNull($thrown)` (numeric) | removed the `ctype_digit` short-circuit | `TelegramException [404]` |
| both **control** assertions | broke `routeFor()` resolution | both red — under the old `assertTrue(true)` both stayed **green** |

Note the last two are cleanly discriminating: each defect reds only its own test, which is exactly the separation the two `assertTrue(true)` tests previously lacked.

**(d) Could not fix / honest gaps**

1. **`testNoopForNumericDefaultSender` cannot prove the `ctype_digit` branch caused the no-op.** With `bot_token` null, deleting that guard still no-ops (the null-token guard catches it), so the branch is only observable by attempting a real Bot API dial — an uncontrolled request to `api.telegram.org`, which the repo forbids in tests. I proved the assertion is live by planting that defect with the dial stubbed to throw the exact `TelegramException` a bogus token yields. So the assertion is real and falsifiable; the *causal* claim about which branch fired is **not** asserted, and I did not invent one for it. Stated in a code comment.
2. **A trap worth knowing:** my first edit put `catch (Throwable …)` in without `use Throwable;`, so it resolved to a non-existent namespaced class and never matched — the test *errored* instead of failing, reporting 0 assertions. Only visible by reading the red. Note this contradicts AGENTS.md's "LSP `Undefined type` is stale-autoload noise": here it was a real defect.
3. **An editor formatter hook rewrites whole files on save** — it renamed 10 unrelated test methods to snake_case, stripped `new X()` parens, and flipped `++$sent`. I reverted that and applied surgical script patches. Diff is now 2 imports + 2 method bodies. This will hit your next edit.
4. **Concurrent lane in the tree:** `tests/Core/Wire/*` and `tests/Passport/*` are dirty with a `DEFECT PROBE` marker from another session. Untouched. My footprint is exactly two files.
5. No test deleted. No `preg_*`, no `@generated`, `src/` byte-identical to HEAD, phpstan level 5 clean on both probed packages.
