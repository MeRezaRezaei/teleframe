You are implementing a FIX in /home/me/Documents/projects/teleframe on branch main.

⚠️ THIS TREE IS SHARED WITH ~23 OTHER CONCURRENT AGENTS. YOU OWN EXACTLY 3 FILES. TOUCHING ANY OTHER FILE CORRUPTS ANOTHER LANE'S WORK.
YOUR FILES, AND ONLY THESE:
  src/Teleframe/Store/TelegramStoreChannel.php
  src/Teleframe/Store/StoreService.php
  tests/Store/  (you may add ONE new test file here)
DO NOT edit, create, or delete any other file. DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, `git restore`. DO NOT touch composer.json, src/Teleframe/Ingest/MessageSearchIndexer.php, src/**/PinsDeclaredForeignKeyLegs.php, src/Schema/Mirror/MirrorNestedSourceWalker.php, src/Laravel/Providers/TeleframeServiceProvider.php — dirty from another lane.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-90s); exit 124 is a named failure to report, never a silent retry.

=== FIX 1 (CRITICAL): object read is 100% broken ===
`TelegramStoreChannel.php:964` declares the entry's `fetch` closure as `fn (string $fetchName): string => self::downloadDocument($scope, $message)` — one REQUIRED parameter whose body never uses it. Both real callers invoke it with ZERO arguments: `StoreService.php:1518` (`$wire = (string) ($entries[0]['fetch'] ?? '')();`) and `TelegramTier.php:273`.
This was DEMONSTRATED with a probe against the real classes: `ArgumentCountError: Too few arguments to function ...{closure}(), 0 passed ... and exactly 1 expected`. Because `ArgumentCountError` is an `Error` and NOT an `Exception`, it **escapes every `catch (RuntimeException)`** in this subsystem — including `verify()`'s per-chunk catch at ~:1038-1040, which was observed to be bypassed.
**FIX: remove the unused `string $fetchName` parameter from `:964` ONLY, so the closure is `fn (): string => self::downloadDocument($scope, $message)`.**
🚨 CRITICAL CONSTRAINT — DO NOT OVER-APPLY: `src/Teleframe/Backup/TelegramVault.php:833` and `:866` have the SAME signature and DO NOT touch them. They are a different subsystem (Backup, not Store) and `tests/Support/FakeVaultApi.php:202` genuinely uses `$name` to index `$this->documents`. Changing them breaks that fake. The Store and Backup subsystems are disjoint; each has its own test double and each double is correct for its own subsystem.
A caller passing 1 arg to a now-0-arg closure is legal in PHP (extra args to a userland closure are tolerated), so `TelegramStoreChannelWireKeyTest.php:288` will still run — but retarget it to pass zero if that is cheap and non-breaking.

=== FIX 2 (HIGH): `delete()` over-deletes via a server-side substring match ===
`StoreService::delete()` (~:368-371) resolves ids through `messageIdsFor()` (~:1766-1776), which takes EVERY entry with `id > 0` and no name filter. The lookup path is `findMessagesByNameIn()` → `UserAccountScope::searchMessages()` which issues a Telegram `messages.search` with `'q' => $query` — a SUBSTRING match, not an exact match. `MetadataMessage::render()` emits the text `"TFSTORE1: foo"`, which is a literal SUBSTRING of `"TFSTORE1: foo-bar"`, so `delete('foo')` can delete `foo-bar`'s metadata message.
**FIX: filter locally inside `messageIdsFor()` against the already-fetched rows** — for metadata entries use `MetadataMessage::nameFromText($entry['name']) === $wantedName`; for chunk entries require `$entry['name'] === $docName` (chunk names are full 64-hex digests). This costs ZERO extra I/O because `findMessagesByNameIn()` has already round-tripped and materialised the rows.
⚠️ Note `messageName()` (~:980-1005) returns the FULL MESSAGE TEXT for non-media rows, so `MetadataMessage::nameFromText()` works directly on `$entry['name']`. Verify that before relying on it.
Scope honesty: this fixes OVER-deletion only. It does NOT fix UNDER-deletion (the `limit=100` truncation means real matches beyond the first 100 are never returned) — do not try to fix that here, just note it.

=== FIX 3: pin the arity so it cannot regress ===
Add ONE test that asserts the PRODUCTION closure's arity — build a real `TelegramStoreChannel` entry and assert `(new ReflectionFunction($entry['fetch']))->getNumberOfRequiredParameters() === 0`. The existing test doubles (`tests/Support/FakeStoreApi.php:386`) declare `fn (): string`, which is why this shipped green; a reflection assertion on the real producer is what catches the next arity change. If `tests/Store/` has a more appropriate existing test class, extend it rather than creating a new file.

=== VERIFY (required) ===
1. `timeout -k 5 150 php vendor/bin/phpunit tests/Store/ --no-coverage` — per-test counts. Some failures may PRE-EXIST from other lanes; identify which.
2. A /tmp probe (NOT in the repo) that builds the real entry and shows the arity error BEFORE your change and the successful invocation AFTER. Paste verbatim output. Prove the backup subsystem's `TelegramVault` closures are still 1-arg after your change — an explicit regression check for the constraint above.
3. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
4. For Fix 2, a /tmp probe or test demonstrating that with objects `foo` and `foo-bar` present, deleting `foo` removes exactly one message, not two.

=== REPORT ===
- Every hunk changed, with the reason.
- Which tests fail now and whether you or another lane caused it.
- Verbatim probe output.
- Explicit confirmation that `TelegramVault.php:833`/`:866` are unchanged.
- Anything you could not fix.
- Any file outside your three that you needed — NAME IT, DO NOT EDIT IT.
Do NOT commit. I will review and commit.

Let me write the probe first (before the fix) to demonstrate the arity error.

The critical error is reproduced. Now find the Backup's closure site name.

Probe is now complete and correct. Baseline captured: Store arity = 1 (broken), Vault arity = 1 (correct). Now FIX 1.

Now the docblock above `searchEntries`/`rowsToEntries` region mentions `fetch()`. Let me check if there's a doc comment describing the closure elsewhere in this file.

Now update the two call sites:

All 571 tests pass (5 skips). Now FIX 3 (the arity test) plus the Fix 2 regression test.

Now add the Fix 2 over-deletion regression test to `StoreServiceTest.php`:

Now prove the Fix 2 test actually catches the bug — temporarily revert just that filter, run the one test, restore.

The Fix2 test fails without the fix. Restoring, then proving the Fix 3 arity test catches its regression:

The arity test passed *with* the regression — because `findMessagesByName` routes through the fake's `searchMessages`, which builds its own `fn (): string` entry. Exactly the gap the task warned about. Fixing the test to reach the production producer directly:

Now verify the corrected arity test FAILS with the regression reintroduced, and PASSES without it.

Both regression tests are now proven to fail without their fix and pass with it. Final verification:

Now confirm the Backup subsystem is untouched and check git status is confined to my files.

All done. Report follows.

## Hunks changed

**`src/Teleframe/Store/TelegramStoreChannel.php`**
1. `:964` — `fn (string $fetchName): string =>` → `fn (): string =>`. The parameter was never read by the body (`self::downloadDocument($scope, $message)` closes over `$message` already), and both real call sites pass zero args. Added an inline note on why it is zero-arg and why the Backup twin differs.
2. `:516-518` docblock — `{id, name, fetch(name)}` → `{id, name, fetch()}` + reflow. The old signature was the written contract that misled the parameter's author.

**`src/Teleframe/Store/StoreService.php`**
3. `:1766` `messageIdsFor()` — added `string $wantedName, bool $isMetadata` params and a local exact-name filter over the already-fetched rows: metadata entries via `MetadataMessage::nameFromText($entry['name']) === $wantedName`, chunk entries via `$entry['name'] === $wantedName`. Also guards non-string `name`. Zero extra I/O. Docblock records both the substring-match hazard and the **unfixed** under-deletion (`limit=100`).
4. `:367-371` — the two call sites now pass the wanted name and the metadata flag; the chunk loop hoists `$docName` into a local.

**`tests/Store/`** — no new file; extended three existing classes.
5. `TelegramStoreChannelTest.php` — new `test_the_production_fetch_closure_takes_no_required_arguments()`.
6. `StoreServiceTest.php` — new `test_delete_does_not_revoke_a_neighbour_whose_name_extends_the_target()`.
7. `TelegramStoreChannelWireKeyTest.php:288` — retargeted to `($entry['fetch'])()` (zero args) with a comment naming the two production call sites.

## Correctness proof for the tests (each fails without its fix)

My first version of the arity test was **wrong and I caught it**: it built its entry via `findMessagesByName()`, which resolves rows through the injected `api['searchMessages']` — i.e. the *fake's* `fn (): string`. It passed green even with `string $fetchName` reinstated. Rewritten to drive the production producer `rowsToEntries()` directly by reflection.

```
=== WITH REGRESSION REINTRODUCED ===
1) ...test_the_production_fetch_closure_takes_no_required_arguments
Failed asserting that 1 is identical to 0.

1) ...test_delete_does_not_revoke_a_neighbour_whose_name_extends_the_target
the neighbour's metadata message must survive
Failed asserting that an array contains 'TFSTORE1: foo-bar'.
```

Both restored and green.

## Verbatim probe output (`/tmp/opencode/probe_fetch_arity.php`, outside the repo)

BEFORE:
```
entry name          : chunkdoc
fetch required arity: 1

-- invoking fetch() with ZERO args (what StoreService:1518 does) --
THREW ArgumentCountError: Too few arguments to function ...TelegramStoreChannel::...{closure}(), 0 passed in /tmp/opencode/probe_fetch_arity.php on line 55 and exactly 1 expected
  instanceof Exception? NO — escapes every catch (RuntimeException)
```
AFTER:
```
entry name          : chunkdoc
fetch required arity: 0

-- invoking fetch() with ZERO args (what StoreService:1518 does) --
OK, bytes: 'abc'

-- Backup subsystem (TelegramVault) must stay 1-arg --
TelegramVault fetch required arity: 1
```

## Backup regression check — explicit

`git status --short src/Teleframe/Backup/TelegramVault.php` is **empty** (file untouched), and both sites are verbatim unchanged:
```
833:  'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
866:  'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
```
The probe asserts this at runtime too (arity 1).

## Gates

| Gate | Result |
|---|---|
| `phpunit tests/Store/ --no-coverage` | **573 tests, 2502 assertions, 5 skipped, 0 failures** (was 571 before my2 new tests) |
| `php bin/standalone-smoke.php` | **exit 0** |
| `phpstan` (level 5, src) | 6 errors, all in `Laravel/Http/Controllers/Dashboard/TgController.php:273-276` — **pre-existing, not mine**; 0 findings in my two source files |

The 5 skips are pre-existing (present in the baseline run before I edited anything).

## Not fixed

- **Under-deletion.** `messageIdsFor()` keeps the hardcoded `limit=100`. A real match ranked beyond the first 100 `messages.search` hits is still never returned and therefore never deleted. Out of scope per instructions; documented in the docblock.
- The deeper issue that made Fix 2 possible — `messages.search` being a substring oracle with no exact-match mode — is unaddressed at the channel layer; the fix is local to `delete()` only.

## Files outside my three

None touched. I read (read-only) `src/Teleframe/Backup/TelegramVault.php`, `src/Teleframe/Store/MetadataMessage.php`, `src/Teleframe/Store/TelegramTier.php`, `src/Teleframe/Store/ObjectManifest.php`, `src/Core/Services/UserAccountScope.php`, `tests/Support/FakeStoreApi.php`, `tests/Support/FakeUserScope.php` — none edited. No `git add`/`commit`/`stash`/`checkout`/`restore` was run; nothing committed.
