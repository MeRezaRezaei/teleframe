READ-ONLY task in the PHP repo /home/me/Documents/projects/teleframe (branch main). You MUST NOT modify, create or delete ANY file, and must not run any git command that writes (no add/commit/checkout/stash). `git show`/`git log`/`git diff` and file reads are fine. Do NOT run the test suite, vendor/bin/phpunit, or composer verify — reason from source only. Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.

TASK: Establish the DEFINITIVE test coverage of the refusal token `REASON_CONTENT_CHANGED` (its string value is `content-changed-before-delete`), defined in /home/me/Documents/projects/teleframe/src/Teleframe/Store/ReclaimOutcome.php:86 and returned by StoreService::reclaimLocal at src/Teleframe/Store/StoreService.php:880-886.

Do ALL of this:
1. Grep the ENTIRE tests/ tree (recursively) for: `REASON_CONTENT_CHANGED`, `content-changed-before-delete`, and also `content_changed` / `CONTENT_CHANGED` case-insensitively. Report every hit with file:line and the enclosing test method name.
2. Do the same grep over src/ to confirm where the token is produced.
3. If ZERO test references exist, say so unambiguously — that is the expected and important answer: the token is UNTESTED, not tested-and-passing. Do not soften it into "partially covered".
4. If references DO exist, quote the full test method(s) and judge whether the test is GENUINE (it drives the real `StoreService::reclaimLocal` through a fake collaborator such as a fake `RemoteTierContract`, a fake index, a real temp file, and asserts the returned outcome's reason token) or SELF-CONFIRMING (it merely asserts the source file contains a string, or asserts a fake's own return value, or re-asserts the value of a constant against itself). Give your verdict with file:line evidence.
5. Additionally report: is there any test anywhere in tests/ that covers the equivalent PRE-unlink re-hash step (StoreService.php:880) by other means — e.g. a test that swaps the file on disk mid-proof and asserts a refusal? If so, name the test method and the token it asserts (note it may assert `content-mismatch` from line 859-864 rather than `content-changed-before-delete` — that distinction matters, report which).

Report back concisely: the verdict (untested / tested-genuine / tested-self-confirming), every file:line of any hit, and the evidence for your genuineness judgement. Be factual and do not speculate beyond the source.

I'll start by reading the source definitions, then grep.

Now the greps across tests/ and src/.

Zero hits in tests/. Let me sanity-check the grep and hunt for the pre-unlink re-hash coverage.

Grep verified working. Now reading the closest candidates — the TOCTOU tests.

Now verifying whether the pre-unlink re-hash (line 880) is test-reachable at all.

## VERDICT: **UNTESTED**

`REASON_CONTENT_CHANGED` / `content-changed-before-delete` has **ZERO** references in the entire `tests/` tree (495 PHP files). It is not "partially covered", not "indirectly covered" — no test file mentions the constant, the string, or any case variant.

### 1. Grep results — `tests/` (recursive, case-insensitive)

Patterns: `REASON_CONTENT_CHANGED` | `content-changed-before-delete` | `content_changed` | `CONTENT_CHANGED`

**exit 1 — no matches. No file:line, no enclosing test method, because none exists.**

Sanity check that the grep was live: the sibling tokens in the same const block **do** match — `REASON_CONTENT_MISMATCH` at `tests/Store/ReclaimDurabilityAttackTest.php:601,680,874`, `tests/Store/ColdCopyConfigWiringTest.php:459`, `tests/Store/StoreServiceReclaimTest.php:631`, `tests/Store/ColdCopyReclaimTest.php:297`; `REASON_NO_CONTENT_PROOF` at `ReclaimDurabilityAttackTest.php:734`, `StoreServiceReclaimTest.php:601`. So the absence of `REASON_CONTENT_CHANGED` is real, not a broken pattern.

### 2. Grep results — `src/` (where the token is produced)

- `src/Teleframe/Store/ReclaimOutcome.php:86` — the constant definition
- `src/Teleframe/Store/StoreService.php:884` — the only producer (returned from the branch at `:880-886`)

**No other production or consumer site anywhere in `src/`.**

### 3–4. Judgement

N/A — there is no test to quote or classify. Nothing in `tests/` is self-confirming either: the only tests that read source text are `tests/Store/TelegramStoreChannelWireKeyTest.php:92,132` (`api.tl`) and `tests/Store/SchedulePublisherDescriptionTest.php:120,123` (command descriptions), none of which touch `ReclaimOutcome` or `StoreService`.

### 5. Is the pre-unlink re-hash (`StoreService.php:880`) covered by other means?

**No.** The nearest test is a *different* check:

`tests/Store/ReclaimDurabilityAttackTest.php:846` — `test_a_file_replaced_while_the_remote_proof_is_gathered_is_not_the_file_that_gets_deleted()`

It swaps the file mid-remote-proof (`:858`) and asserts, at `:874`:

```php
self::assertSame(ReclaimOutcome::REASON_CONTENT_MISMATCH, $outcome->reason());
```

That is **`content-mismatch`**, firing at the **first** hash comparison (`StoreService.php:859-864`), *before* the deleter is ever resolved. It is genuine coverage, but of the narrow that precedes line 880, not of line 880 itself.

The two adjacent tests cover the *post*-re-hash seam, not the re-hash:
- `:896` `test_a_swap_made_inside_the_deleter_is_the_seam_this_method_cannot_see()` — asserts `freedBytes()` (i.e. `reclaimed`/`deleted`)
- `:930` `test_a_deleter_that_adopts_the_verified_hash_contract_closes_the_last_hop()` — asserts `REASON_DELTER_DECLINED` (`:965`)

### Why the branch is untestable as written (factual, from source)

`hashLocalFile` is `private static` (`StoreService.php:1122`), so it cannot be overridden. Between the first comparison (`:859-864`) and the re-hash (`:880`) the only code is the `$dryRun` early-return (`:866-868`) and the `$unlink === null` `LogicException` (`:870-874`) — **no caller-supplied hook**. The only test-reachable way in would be a genuine race (a concurrent writer, or a custom stream wrapper on `$path` returning different bytes on the second read; the sole wrapper registered in `tests/`, `ColdCopyNoNetworkTest.php:81`, covers network dial schemes only, not local file paths).

The token was introduced by commit `eb623778` ("fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it"), alongside the three sibling content tokens — of which three got tests and this one did not.
