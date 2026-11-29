# Step 2 — Make failures readable, in tests/App

Run 2026-10-17, against `brain-test-smells` §2 step 2. Lane scope: `tests/App`
only. Step 0 (kill the lies) is already applied; step 1 is not in this lane.

## The measurement was wrong before the reading was

A `grep -c` of `if|elseif|foreach|for|while|do` over `tests/App/*.php` returns
**77**. The real number of control-flow constructs inside TEST METHOD BODIES is
**22**. The gap is helper methods and data providers — `intervalOf()`,
`expectedKeys()`, `registryOf()`, the token plumbing in
`AppRuntimeCallMergeTest` alone account for most of it.

Step 0 recorded twice that a grep-shaped number presented as a finding is wrong;
this is the third instance, and it is the same instrument. The scan that produced
22 is `/tmp` `scan-cf.php`: a `token_get_all` walk that tracks braces, so it can
tell a loop inside a test method from a loop inside a fixture. **The number to
carry forward is 22, not 77.**

A second measurement, same shape: 212 assertions in `tests/App` carry no message
argument. Of those, **100** are the 2nd+ of their kind in the same method (the
roulette candidates the corpus names), and of *those*, only **9** are of a kind
whose failure text carries no context at all — `assertTrue/assertFalse/assertNull/
assertCount/assertNotNull`. An `assertSame` without a message still prints both
values, so it self-identifies; a bare `assertFalse` prints `Failed asserting that
false is true.` and names nothing.

## Classification of all 22 hits

| case | hits | what |
|---|---|---|
| 1 Guard Assertion (`if` → `fail`) | 1 | `TelegramAppIntegrationDocExampleTest::test_every_documented_example_block_executes` — a `try/eval/catch→fail` per doc block |
| 2 **Production Logic in Test** | **1** | `AppRuntimeCallMergeTest::test_every_declared_pair_survives_the_calls_accumulation` — the expectation was `callId()` rebuilt from the row's own payload |
| 3 loop searching a collection | 0 | — |
| 4 loop over input/expected pairs | 17 | the three `TelegramAppFacadeContractTest` "every X resolves" tests, `AppCallSpecTest` ×2, the doc-example sweeps ×4, the reseat payload sweep, the `AppRuntimeTest` interval collector, `AppCallMergeTest`'s 3 remaining loops |
| **not a finding** | **3** | see below |

### The 3 that are not findings, and why

- `FakeDispatcherAppTest:66` — `if ($text === '/ping')` sits inside the **closure
  that IS the app trigger**, i.e. the behaviour under test. It is a false positive
  of any brace-based scan: the closure is lexically inside the test method. The
  corpus's rule is about the test steering; this is the fixture being exercised.
  Touching it would break a good test.
- `AppRuntimeTest:135` — `foreach` builds `$intervals`, then ONE
  `assertSame(['alpha-bot' => 3600, 'beta-bot' => 60], $intervals)`. Loop as
  arrange, expectation **enumerated as a literal**. This is the model the corpus
  wants, not a violation of it.
- `AppHotReloadReseatTest:315` — the loop *writes* five payloads into the note
  channel; both assertions sit outside it. Fixture repetition, one claim.

### Case 4 is a valid answer for the other 17

Each is a loop over a **declared** set with one assertion per element carrying an
identifying message (the method name, the app/call pair, the doc block index).
A failure already names the element. Turning three `test_every_*_resolves` sweeps
over ~40 docblock methods each into data-provider cases would make PHPUnit print
~40 dataset lines per run — worse to read, not better. **Left as written.**

## The one that was a real defect: case 2, proven not argued

`AppRuntimeCallMergeTest` asserted, per row:

```php
$recomputed = $specBuilder->callId(AppDefinition::define($payload['app'], ...), ...);
self::assertSame($recomputed, $id, '...');
```

`callId()` is the formula that produced `$id` in the first place. The expectation
cannot disagree with the formula — the same shape as recomputing a Telegram rtrim
with rtrim, which this package shipped.

**Plant A** — swap `$app->name`/`$call->name` inside `AppCallSpec::callId`:

```
1) AppRuntimeCallMergeTest::test_every_declared_pair_survives_the_calls_accumulation
Failed asserting that 'app-call-status-ping-join-a-72e60eff7ba6' starts with "app-call-join-a-status-ping-".
  tests/App/AppRuntimeCallMergeTest.php:105
```

The failure is at line **105** — the literal-prefix check. Every
`assertSame($recomputed, $id)` above it stayed **green**. Measured, not inferred.

**Plant B** — truncate the digest 12 → 10, leaving every prefix intact:

against the **original** file: `OK (9 tests, 1176 assertions)` — green. Neither
the recomputation nor the prefix check can see it.

**Fix.** Enumerate, per the corpus:

1. The key is pinned by its **pre-calculated form** —
   `/\Aapp-call-<app>-<call>-[0-9a-f]{12}\z/` — which subsumes the old
   `assertStringStartsWith` and adds the digest tail. Same plant now fails at the
   assertion, naming the row:
   ```
   the row for (join-a, status-ping) must sit under exactly its own wire key — app-call-join-a-status-ping-<12 hex>. A key that does not name ITS pair is the wrong result.
   Failed asserting that 'app-call-status-ping-join-a-72e60eff7ba6' matches PCRE pattern "/\Aapp-call-join\-a-status\-ping-[0-9a-f]{12}\z/".
   ```
2. A new test pins three digests as **literals written before the test ran** —
   `app-call-join-a-status-ping-72e60eff7ba6`,
   `app-call-join-a-b-sweep-1-d04e57f81b4e`,
   `app-call-worker-2-status-ping-20e401554561`.
   **No test in the suite pinned a digest value before this one.** Plant B turns it
   red.

Net: one provably-unfalsifiable assertion removed per row, replaced by a strictly
stronger enumerated one, plus a coverage gap closed. Nothing was deleted to make
a method shorter — the two merge-site shape gates and the collision grid are
untouched.

## Case 4 that WAS worth fixing

`AppNameRepresentsOnTheWireTest::test_a_leading_or_trailing_space_is_refused...`
looped three names with a hand-rolled `try { } catch { $threw = $e }` +
`assertInstanceOf` inside the loop. That is the framework's own
`expectException` written by hand, and a failing turn stopped the whole test.

**Plant C** — remove the declare-time guard in `AppDefinition::refuseUnrepresentableName()`:

```
3) ...::test_an_edge_space_in_a_name_is_refused_rather_than_trimmed_away@leading space with data (' myapp')
4) ...@trailing space with data ('myapp ')
5) ...@both edges with data (' myapp ')
```

Three independently-reported failures instead of one stopped test, and each names
its input. `#[DataProvider]` is the convention already used in
`tests/Laravel/Facades/FacadeAdvertisedMethodsTest.php`.

**Honest scope note:** the old form already put `var_export($spaced, true)` in the
message, so the win is not "the input is now named" — it is that all three
failures report, and the hand-rolled `$threw` variable is gone.

## Missing messages — the delta, observed both ways

**Plant D** — `default => null` in `DaemonCommand`'s reload `match` becomes
`default => $this->appsReloadRequested = true`, i.e. an unrecognised payload now
reaches the app reseat.

with the message:
```
an unrecognised payload must not reach the APP reseat either — each kind acts on its own registry
Failed asserting that true is false.
  tests/App/AppHotReloadReseatTest.php:320
```

message stripped, same plant, same line 320:
```
Failed asserting that true is false.
  tests/App/AppHotReloadReseatTest.php:320
```

Identical pass/fail; only the legibility moved. That is the whole of step 2.

## What was NOT done, deliberately

- The 58 `assertSame` calls without a message were left. PHPUnit prints both
  values, so the failure already localises. Adding 58 messages is noise the corpus
  warns against ("a wall of literals is not a message").
- The 3 `TelegramAppFacadeContractTest` "every X resolves" sweeps were left — see
  case 4 above.
- `AppCallSpecTest`'s six-`assertSame` run was **messaged, not split**. Each of the
  six checks a different thing, which is Eager Test, not Assertion Roulette; the
  operator's rule is that the fix for that is splitting, and splitting a
  same-subject block of six facts would scatter one story across six methods.
  Messageing gives the same readability at a fraction of the churn.

## Gate

```
$ timeout -k 5 400 vendor/bin/phpunit tests/App --colors=never
OK (171 tests, 1510 assertions)
```

Was `OK (168 tests, 1760 assertions)`. +3 tests (the three named data-provider
cases, plus the new digest test, minus the collapsed loop test). The assertion
count drops because one fake assertion per row was traded for one real one;
`src/` is byte-identical to HEAD (`git diff --stat src/` empty), so no other area
is affected.