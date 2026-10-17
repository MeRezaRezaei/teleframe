# Step 2 — Make failures readable — tests/Backfill + tests/Backup

Run 2026-10-17, `brain-test-smells` §2 step 2. Lane scope: `tests/Backfill` and
`tests/Backup` only. Steps 0 and 1 were already done
(`.brain/evidence/2026-10-17-step0-kill-the-lies.md`); this records step 2.

Gate: `timeout -k 5 400 vendor/bin/phpunit tests/Backfill tests/Backup`
**264 tests, 1419 assertions, OK** (baseline before this pass: 258 / 1413).

## The grep number was wrong by 3x, and reading the file is what caught it

The corpus's step-2 grep pass reports **162** control-structure hits in these two
directories. A token-level scan that attributes each `if`/`for`/`while`/`foreach`
to its **enclosing function** and separates a *test body* from a *test double or
helper* finds **58**, and reading the last one by hand showed **one of those 58
was itself a misattribution** — `VerifierTest.php:283` is inside
`CorruptingVault::getChunk()`, a double, not a test body. **The true test-body
count is 57.** The other 104 are inside doubles and helpers, which is where they
belong: `PaginatedHistoryScope::getHistory()` models MTProto pagination,
`seedChunk()` is a fixture builder. None of them is a Conditional Test Logic
finding.

This is the same lesson as step 0, three times in one session: **a grep-shaped
number presented as a finding**. Both scanners were themselves buggy before they
were right — the first matched `T_IF` against a *line number*, the second
mis-attributed closures — so the numbers below are the reconciled output of a
corrected scan, cross-checked by reading every candidate method.

## Classification of the 57 test-body control-flow tokens

| case | tokens | what was done |
| --- | --- | --- |
| **1** `if` steering to `fail` | 1 | `BackupChunkSizeTest` — converted to a data provider (also case 4) |
| **2** loop computing the expected value | **0** | 1 candidate investigated and **rejected on evidence** — see below |
| **3** loop searching a collection | 10 | 5 named finders extracted (9 of these tokens); the rest already named |
| **4** loop over input/expected pairs | 20 | 1 converted to a data provider; the rest left, with reasons |
| fixture / setup loop | 20 | left — no assertion inside, they build the scenario |
| **driver loop** (a 5th shape the four cases do not name) | 5 | left — with the argument below |
| simulated-fault `if` inside a stub closure | 1 | left — it is the SUT's *input*, not test logic |

### Case 2 — the dangerous one — investigated and deliberately NOT "fixed"

`BackupRunnerTest::test_streamed_chunk_boundaries_match_the_reference_chunker_hash_for_hash`
computes its expectation with `Chunker::split(file_get_contents($file), $chunkSize)`.
That is Production Logic in Test's exact shape, and the operator named it as the
trap that once hid a shipped Telegram `rtrim` defect.

It is **not** that. Measured, not assumed:

```
$ rg -n 'new Chunker|Chunker::' src/Teleframe/Backup/BackupRunner.php
(no code hits — every hit is a comment)
```

`BackupRunner` never calls `Chunker::split`. It has its own `streamChunks()`
generator (`BackupRunner.php:469`). The test is therefore a **differential test
against an independent implementation of the same boundary rule**, which is the
strongest available form here — and the test's own docblock already argues why a
whole-file hash cannot substitute (a 1-byte boundary shift preserves the
whole-file hash and changes every content address).

"Enumerating pre-calculated expected values" here would mean hardcoding the
chunk hashes for 3000003 / 1000001 / 7 / PREMIUM_CAP. That would replace a real
cross-check with four magic constants and make the boundary rule unmaintainable.
**Left as written.** Flagging it so the decision is on the record rather than
inherited by whoever reads the loop next.

### Case 1 — the only one

`BackupChunkSizeTest::test_non_positive_chunk_size_is_still_rejected` was a
hand-rolled `foreach ([0,-1]) { try { …; self::fail(…); } catch { … } }`. That is a
case-4 loop built on a case-1 `fail`, so it carried both defects. It is now a
`#[DataProvider]` with two named cases, matching the idiom `ChunkerTest` in this
same area already uses. Proof of why it mattered, with `chunk_size` acceptance
lowered so **both** sizes are wrongly accepted:

```
✘ Non positive chunk size is still rejected with data set "zero"
✘ Non positive chunk size is still rejected with data set "negative"
Tests: 2, Assertions: 2, Failures: 2.
```

Under the old loop, `self::fail` on iteration 1 aborted the rest: **one** red
naming **one** size.

Two other `try { …; self::fail(…); } catch` sites were **left**
(`BackupRunnerTest::test_run_fails_loud_when_the_set_lock_is_held`,
`PrunerTest::test_a_prune_aborts_when_it_loses_the_lock_mid_walk`). Both make
**two** claims about the caught exception's message, which `expectExceptionMessage`
cannot express, and neither contains a loop. `self::fail()` throws
`AssertionFailedError extends \AssertionError`, which `catch (RuntimeException)`
does not catch — verified by reading the hierarchy, so the guard really does fail
the test rather than being swallowed.

## Case 3 — five named finders, and the honest before/after

| file | finder | replaces |
| --- | --- | --- |
| `VaultManifestTrustTest` | `sentManifestText()` | inline `foreach`+`if` over `$api->calls`, twice |
| `TelegramVaultPeerKindTest` | `callsOf()` / `callsOfMethod()` / `argumentOfEach()` / `flagOfEach()` | inline `foreach`+`if`, twice |
| `TelegramVaultUploadKeyTest` | `tlDeclaration()` / `fieldNamesOf()` | inline line-search loop **and** the `=`-strip `if` |
| `BackupRunnerTest` | `manifestFileNamed()` | `$byPath['empty.txt']` index build + unchecked access |

`manifestFileNamed` is the one where the old form actively misled. Same defect
(a zero-byte file recorded under a mangled path), before and after:

```
BEFORE: Failed asserting that null is identical to Array &0 [].
        …BackupRunnerTest.php:226     Failures: 1, Warnings: 2

AFTER:  the posted manifest carries no file named empty.txt
        …BackupRunnerTest.php:247 / :222
```

The "before" was obtained by reverting only that hunk with the defect still
planted, rather than asserting what it would have printed.

## Assertion Roulette — the finding is narrower than "no message"

`assertSame`, `assertCount`, `assertNotContains`, `assertArrayHasKey` and
`assertFileExists` all print the **actual value or the needle** in the diff, so a
message-less assertion of that kind is only roulette when siblings share an
*identical* expected value, or when it is boolean/null-family and prints no value
at all. A message was added only where the printed output cannot name the check:

- **in a loop, where no index is printed** — 11 methods (`attempt {$i}`,
  `chunk {$i}`, `key {$i}`, `entry {$name}`, `part {$index}`, `wire name {$name}`)
- **identical expected value across siblings** — `quotaSlice` (`5`,`0`), salt
  length (`16`), manifest key (`32`), lock count (`1`), dir mode (`0700`),
  reported bytes (`$fileSize`)
- **boolean/null-family with no printed value** — `assertNull`, `assertIsString`,
  `assertIsCallable`, `assertNotNull`

Both detectors now report zero:

```
METHODS with message-less assertion inside a loop: 0
ROULETTE GROUPS (>=2 same-kind, identical expected, no message): 0
```

## The Eager Test split

`BackupRunnerTest::test_run_uploads_unique_chunks_and_posts_manifest_last` held 21
assertions in one method. Split into six, each name stating its responsibility.
**No assertion was deleted**; five `assertNotNull($manifest, …)` guards were added,
one per split test, so each precondition is observed where it is used
(21 → 25 assertions, 13 → 18 tests in that file).

Proof that this is what a step-2 fix buys — one defect, one named red test:

```
$ plant: manifest salt is base64 instead of 32 hex chars
 ✔ Run reports uploaded skipped files and bytes
 ✔ Run writes a manifest header carrying version set and creation time
 ✘ Run writes a fresh hex salt into every manifest
   │ the salt is 16 random bytes rendered as hex
 ✔ Run lists every file with its size and relative path
 ✔ Files sharing content share a chunk and distinct files do not
 ✔ The manifest publishes each unique chunk hash exactly once
```

**A finding for the operator, not acted on:** the original name claimed "posts
manifest last" and the body asserted **nothing about ordering** — it only read
the manifest's contents. Splitting dropped that claim rather than inventing a test
for it. Claiming "last" is a real behaviour worth pinning, but deriving that
claim is a step-0/step-1 question (is it true, and where is it enforced), not a
readability fix.

## Could NOT be made red — reported, not papered over

Three assertions are **dominated** by an assertion above them and can never be the
first red. Per the step-0 rule these are not fixed here; each got a message anyway
(harmless), but the honest verdict is that they are redundant guards:

| assertion | dominated by | attempted defect |
| --- | --- | --- |
| `ChunkerTest.php:74-75` hash length + hex | `:71-72`, which assert the same two chunks' hash **values** | raw-binary digest → stopped at `:71` |
| `RestorerTest.php:45` `assertFileExists` | `Restorer.php:172`, which throws `cannot move restored file into place` | skip the write → threw there instead |
| `TelegramVaultUploadKeyTest.php:210` `assertArrayNotHasKey('file_total_parts')` | `:206` `assertContains($key, $declared)` — the key is not declared by `saveFilePart` | leak the key → stopped at `:206` |

`TelegramVaultUploadKeyTest.php:153` (the constructor round-trip) *was* made red,
but only by corrupting `TLRegistry::id()`. The test supplies the constructor name
to the encoder and asserts the same literal back, so no **vault** defect can reach
it; it is a registry round-trip check, and the message now names which part failed.

## Honest limitation of the proof

The extracted reshapers (`callsOf`, `flagOfEach`, `argumentOfEach`,
`tlDeclaration`, `fieldNamesOf`, `sentManifestText`) are pure — a defect in
*production* cannot make the finder's own line red, because they contain no
production call. They were proved two other ways: `sentManifestText` by planting
`putManifest` to post nothing (red at both call sites, messages shown), and the
rest by direct observation:

```
callsOf('sendDocument') -> 2 match(es)      callsOf('nope') -> 0 match(es)
callsOf('sendText')     -> 1 match(es)      fieldNamesOf(body) -> [...4 names...]
                         also with and without a '=Vector<int>' annotation
```

`0` for an absent match is the case the old inline loop silently sailed past, and
is what each caller's `assertCount`/`assertNotSame('', …)` now guards.