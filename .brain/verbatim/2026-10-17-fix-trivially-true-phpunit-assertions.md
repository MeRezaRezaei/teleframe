FIX the last trivially-true assertions. Repo: /home/codeh/Documents/projects/teleframe

Seven `assertTrue(true)` remain suite-wide. An earlier pass removed 11 `addToAssertionCount(1)` calls (now 0). Yours are the remainder. Your files ONLY:
- tests/Standalone/PlainPhpLoadTest.php
- tests/Schema/Mirror/MirrorCoreCoverageTest.php
- tests/Core/MtprotoCryptoAndTlTest.php
- tests/Core/Wire/AuthKeyFactoryOfflineTest.php   (2 sites)
- tests/Teleframe/Realtime/PresenceFeedTest.php
- tests/Realtime/UpdateStoredCentrifugoListenerTest.php

THE DEFECT: `assertTrue(true)` cannot fail. It raises the assertion count while observing nothing, so it makes the suite report coverage it never had. This repo shipped a real Telegram protocol defect through a green suite, so this class is not cosmetic here.

DISPOSITION — and it is NOT uniformly "delete". Classify each by what the test's real value is:
1. If the real value is "this must not throw", then the throw IS the assertion. DELETE `assertTrue(true)` and capture the throw into a real assertion (`$thrown = null; try { ... } catch (Throwable $e) { $thrown = $e; } self::assertNull($thrown);`). ⚠ CRITICAL TRAP ALREADY HIT TWICE IN THIS REPO: `self::fail()` inside a `catch` gates red but adds ZERO assertions on the green path — that is the same blind spot renamed. And `catch (Throwable $e)` without `use Throwable;` resolves to a NON-EXISTENT namespaced class, never matches, and the test ERRORS reporting 0 assertions instead of failing. Only reading the red catches that.
2. If the test can observe a real result (return value, state, emitted frame, published payload), assert THAT instead — assert the OUTCOME, never merely that a call happened.
3. If the assertion is a genuine placeholder for something unwritten, report it as a Neverfail Test and do NOT invent an assertion to fill the gap.

MANDATORY PROOF — a replacement not observed failing is not a fix. Plant the defect, run, PASTE THE RED, restore, paste the green. Report honestly for any you cannot break; that is a finding about the test, not a nuisance.

HARD REPO RULES: `preg_*()` banned in src/** and must not be introduced into tests. No `@generated` edits. Do not touch src/ unless a real product defect is proven — report it instead. An editor formatter hook in this environment rewrites whole files on save (renames methods to snake_case, strips `new X()` parens); use surgical script patches, not full-file writes, and re-read the diff before finishing.

GATE (targeted only — never the full suite, never `composer verify`):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Standalone tests/Schema/Mirror/MirrorCoreCoverageTest.php tests/Core/MtprotoCryptoAndTlTest.php tests/Core/Wire/AuthKeyFactoryOfflineTest.php tests/Teleframe/Realtime tests/Realtime --colors=never
  timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Core src/Teleframe/Realtime 2>&1 | tail -2

REPORT: per file, what the assertion's real value was, which disposition applied, the red→green evidence, and any you could not fix. Do NOT commit.

I'll start by finding the actual sites and reading them in context.

Seven sites confirmed. Reading each in context.

Now let me verify the source signatures — whether these methods return anything observable (disposition 2) or are void (disposition 1).

All seven are void methods whose value is "must not throw" → **disposition 1** for all. None import `Throwable`, so I'll use the `\Throwable` FQN to sidestep the exact trap the task warns about.

All 8 anchors matched exactly once. Verifying the sweep is actually clean:

Zero `assertTrue(true)`, zero `addToAssertionCount`, all lint clean. Now the baseline gate:

Green baseline: 142 tests, 642 assertions. Now — sites 6 and 7 need scrutiny, because if the source catches `Throwable` around the publish, a non-propagation assertion is structurally unfalsifiable (the same blind spot renamed).

Confirmed — both wrap the publish in `catch (Throwable)`, so a non-propagation assertion is structurally unfalsifiable there: that would be `assertTrue(true)` renamed. But both expose the failure as a **logged error** via the optional PSR-3 logger — a real, falsifiable outcome. Checking for an existing logger double to reuse:

There's an established repo idiom (`RecordingLogSpy extends AbstractLogger`). Let me match it exactly:

Let me check how existing spies reference `Stringable` — inside a namespace an unimported `Stringable` is exactly the trap class:

Confirmed convention: `use Stringable;` is imported explicitly. Let me read the current post-patch state of the two methods I'm upgrading:

Now upgrading sites 6 and 7 from disposition 1 to **disposition 2** — asserting the logged outcome, which is genuinely falsifiable:

Green at 650 assertions (up from 642). Now the mandatory proof — plant each defect, capture RED, restore, capture GREEN.

**Site 1** — must-throw assertion. Plant: drop the `start()` call so nothing throws:

Site 1 proven. **Site 2** — plant a *real* product throw (the adversarial catalog that the sibling test proves `fromEntries` rejects):

Site 2 proven — and the real `MirrorSchemaException` was caught by `catch (\Throwable)`, which proves the FQN resolves and matches (the trap avoided). **Sites 3, 4, 5** — planting real product violations, each proven to throw by its sibling test:

Sites 1–5 proven. Now sites 6 and 7 — proving the logged-outcome assertion is genuinely bound to the product's log call requires planting in `src/` (restored immediately, verified byte-identical):

All 7 proven red→green (9 distinct RED observations), and `git diff src/` is empty — src restored byte-identical. Final gate + phpstan:

`assertTrue(true)` count moved from 0 to 2 — investigating before I report anything:

Those two are prose inside the docblocks I wrote — the literal string would trip any grep-based sweep (and any such gate would cry wolf on a mention in prose). Rewording so the suite-wide sweep stays genuinely zero:

Now the final diff review, in full, to check for formatter collateral damage:

Diff is clean — tests/ only, no formatter collateral (no snake_case renames, `new TlUser;` and `new InMemoryCache` parens intact). Final confirmation run after the comment rewording:

Done. 7/7 fixed, all 7 observed failing. Not committed.

## Report

**Gate:** `OK (142 tests, 650 assertions)` — was 642. PHPStan level 5 `src/Core src/Teleframe/Realtime`: `[OK] No errors`. `git status`: tests/ only, `src/` byte-identical.

### Dispositions — not uniform

**5× disposition 1** (must-not-throw is the value; `void` returns nothing to observe):

| File:line | Value | Red proof (planted) |
|---|---|---|
| `Standalone/PlainPhpLoadTest.php:683` | `start()` MUST throw | dropped the `start()` call → `Failed asserting that null is not null` |
| `Schema/Mirror/MirrorCoreCoverageTest.php:135` | `assertInvariants()` must not throw | real `MirrorCatalog::fromEntries()` adversarial entry → real `MirrorSchemaException` caught |
| `Core/MtprotoCryptoAndTlTest.php:385` | valid SRP scalars accepted | `u = 0` (sibling test proves it throws) → real throw caught |
| `Core/Wire/AuthKeyFactoryOfflineTest.php:160` | prime accepted for g=2..7 | `g = 8` (sibling test proves it throws) → real throw caught, message names g=8 |
| `Core/Wire/AuthKeyFactoryOfflineTest.php:220` | exact nonce echo accepted | flipped the nonce → real `RuntimeException` caught |

**2× disposition 2, after I found disposition 1 would have been a lie here.** `PresenceFeed::announce()` and `UpdateStoredCentrifugoListener::__invoke()` both wrap the publish in `catch (Throwable)` — so **no bridge can ever propagate**. A capture-the-throw assertion there is unfalsifiable: `assertTrue(true)` renamed, exactly the blind spot I was sent to remove. Their real observable is the **recorded failure** via the optional PSR-3 logger, so both now inject a recording `AbstractLogger` (repo's existing convention, `use Stringable;` imported explicitly) and assert the outcome — count, level, message, `account_id`, `exception`:

- `Teleframe/Realtime/PresenceFeedTest.php:100` — red twice: dropping the log call in src → `actual size 0 matches expected size 1`; tampering logged `account_id` → `Failed asserting that 0 is identical to 1`
- `Realtime/UpdateStoredCentrifugoListenerTest.php:76` — red twice: dropping the log call → `actual size 0…`; redacting the exception → `-'centrifugo offline' / +'redacted'`

Each src plant was restored and `git diff src/` confirmed empty after every restore.

### Both named traps avoided
- **No `self::fail()` inside a `catch`** anywhere in the replacements — every red is a real assertion failure, never a zero-assertion gate.
- **No `catch (Throwable)` bare** — 0 matches in all six files. All files are namespaced (`MeRezaRezaei\Teleframe\…`) and none imported `Throwable`, so I used the `\Throwable` FQN. Proven live, not assumed: sites 2/3/4/5 went red by *catching real product exceptions*, which can only happen if the FQN resolves. Site 1 catches the imported `PassportLoginException`, so a wrong-typed refusal also errors red.

### Findings you should know about

1. **Site 2 is a weak-but-live smoke test, and I can't make it stronger.** `MirrorCatalog::fromEntries()` enforces the first-base-column invariant *before returning* (that's what the sibling rejection test proves), so no adversarial catalog is reachable through the public API and `assertInvariants()` on any `fromEntries`-built catalog cannot throw. My assertion is proven live, but the committed-catalog green path is structurally unfalsifiable. Real coverage of the invariant lives in `test_assert_invariants_rejects_empty_first_base_column`. Not reported as Neverfail — the check is written and the assertion bites; it's a defensive regression guard, not a placeholder.
2. **My own docblocks reintroduced the literal token.** I wrote `` `assertTrue(true)` `` in the prose of the two disposition-2 comments, which pushed the suite-wide sweep to 2 and would have cried wolf on any grep gate. Reworded to "constant-true assertion"; sweep is back to a true 0.
3. **No product defect found.** Nothing to report against `src/` — the two Realtime classes behave as documented.

Still 0 `addToAssertionCount`; no `preg_*` introduced; no `@generated` paths touched.
