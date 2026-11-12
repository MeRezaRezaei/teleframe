You are updating ONE test file in the PHP repo /home/me/Documents/projects/teleframe (branch main; other agents work in the SAME worktree concurrently).

## YOU OWN EXACTLY ONE FILE
`tests/Store/StoreServiceReclaimTest.php`

Do NOT edit any other file. Do NOT edit anything under `src/`. If you believe `src/` has a bug, STOP and report it in your final message instead of changing it.

## HARD RULES (from the repo's AGENTS.md)
- Zero `preg_*` in `src/` (and by house style, avoid regex in tests too).
- One test class per file.
- Modules stay plain-PHP constructible.
- DO NOT run the full `vendor/bin/phpunit` or `composer verify` locally. Long runs go to GitLab CI. Run ONLY your own file.
- DO NOT `git commit`. DO NOT `git push`. DO NOT `git add`. Leave changes in the working tree.
- EVERY command must carry a real timeout: use `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reported failure, not a silent retry.

## THE PRODUCTION CHANGE YOU ARE TESTING (already made, do not re-do)
`src/Teleframe/Store/StoreService.php::reclaimLocal()` had a REFERENCE-shaped durability proof ("document 777 is addressable") that never mentioned the local file. It is now CONTENT-shaped and FRESH. The exact new contract:

```php
reclaimLocal(string $disk, string $path, array $expect = [], ?ReferencePolicy $policy = null, ?callable $unlink = null, bool $dryRun = false): ReclaimOutcome
```

Order of checks, all BEFORE the `$unlink` deleter is reachable:

0. `$path` empty -> `InvalidArgumentException('path must not be empty')`.
1. `! $policy->reclaims()` -> `ReclaimOutcome(RETAINED, REASON_POLICY_RETAINS)` — no lookup at all.
2. **IDENTITY**: `$expect['bucket']` (non-empty after trim) and `$expect['msg_id']` (> 0) are BOTH required. A bare row without them now throws `InvalidArgumentException` with message starting `reclaimLocal needs $expect[bucket] and $expect[msg_id] naming the object`. A caller-supplied `doc_id` / `file_reference` in `$expect` is **IGNORED** — the row is always resolved by the store.
3. Row resolution: `$this->index->findMedia($accountId, $bucket, $msgId)`; under a remote-trusting policy and only when the local row is absent, the remote tier is asked. If still null -> `RuntimeException` with message containing `the local file is the only copy`.
4. **ADDRESSABILITY** on the resolved row: empty `file_reference` -> `REASON_EMPTY_FILE_REFERENCE`; `doc_id <= 0` -> `REASON_INVALID_DOC_ID`; `access_hash <= 0` -> `REASON_INVALID_ACCESS_HASH` (new token).
5. **FRESHNESS** (only when the policy `trustsRemote()`, i.e. `cold-remote-authoritative`): the remote tier is asked about this exact message id on THIS call via the new `RemoteTierContract::durableMediaFor()`. null -> `REASON_REMOTE_DOCUMENT_GONE`. Identity mismatch vs the resolved row (doc_id / access_hash / file_reference) -> `REASON_REFERENCE_DRIFT`. On success the live row is written back as a cache, and `content_sha256` comes from the download.
6. **CONTENT**: expected hash = remote hash (cold) ?? row's `content_sha256` ?? `$expect['content_sha256']`. Caller binding conflicting with row binding -> `REASON_BINDING_CONFLICT`. Nothing available -> `REASON_NO_CONTENT_PROOF`. Then: if `! is_file($path)` -> `REASON_ALREADY_GONE` **and the deleter is NOT called**. If the file cannot be hashed -> `REASON_CONTENT_UNREADABLE`. If the file's actual sha256 != expected -> `REASON_CONTENT_MISMATCH`.
7. `dryRun` -> `REASON_DRY_RUN`.
8. `$unlink === null` -> `LogicException('reclaimLocal needs an $unlink callable in the drop-local-after-index policy; src/Teleframe/ never reaches a disk directly')`.
9. The file is hashed AGAIN immediately before the deleter; unreadable or changed -> `REASON_CONTENT_CHANGED`.
10. `$unlink($disk, $path, $expectedHash)` is called — **a third argument** (the verified sha256). Two-parameter closures still work (PHP ignores extra args). `false` -> `REFUSED / REASON_ALREADY_GONE`; `true` -> `RECLAIMED / REASON_DELETED`.

Relevant `ReclaimOutcome` tokens now available: `REASON_POLICY_RETAINS`, `REASON_NO_INDEX_ROW`, `REASON_EMPTY_FILE_REFERENCE`, `REASON_INVALID_DOC_ID`, `REASON_INVALID_ACCESS_HASH`, `REASON_ALREADY_GONE`, `REASON_DRY_RUN`, `REASON_DELETED`, `REASON_NO_CONTENT_PROOF`, `REASON_CONTENT_MISMATCH`, `REASON_CONTENT_UNREADABLE`, `REASON_CONTENT_CHANGED`, `REASON_REMOTE_DOCUMENT_GONE`, `REASON_REFERENCE_DRIFT`, `REASON_BINDING_CONFLICT`.

## WHAT THIS FILE COVERS
This file exercises the LOCAL posture only: `ReferencePolicy::dropLocalAfterIndex()` (which does NOT consult the wire) and the shipped `retainLocal()` default. It uses `MemoryStoreIndex` and an injected recording deleter, and the paths it reclaims (`/storage/app/pics/42.jpg`) do not exist on disk.

## YOUR JOB
Rewrite the file so every test reflects the new contract, honestly. Specifically:

- Because the store now hashes the local file, a reclaim that is expected to SUCCEED needs a REAL temp file whose bytes hash to the value the proof expects. Create temp files in `setUp()` with `tempnam()` and remove them in `tearDown()` (follow the pattern already used in `tests/Store/ColdCopyReclaimTest.php`).
- The default-posture test and the empty-path test must stay exactly as strict as they are.
- The tests that assert a successful reclaim now need (a) a real file, and (b) a `content_sha256` on the indexed media row equal to that file's sha256. Make that explicit and obvious in the fixture, not hidden.
- `test_caller_supplied_row_is_used_without_a_second_lookup` currently asserts a HOLE (a bare invented row frees a file with no lookup and no wire). Replace it with a test that asserts the closed behaviour: a bare `$expect` row with no `bucket`/`msg_id` throws `InvalidArgumentException`, and the deleter is never called. Rename it to say what it now pins.
- `test_expect_without_a_resolvable_row_is_rejected` asserts part of the old message; update the expected message to the new one.
- ADD coverage for the new local-posture refusals, each with a docblock saying which guard it is and HOW it was falsified (restore the old behaviour, watch it go red, restore the fix). At minimum:
  * a row with NO `content_sha256` and no caller binding -> `REASON_NO_CONTENT_PROOF`, deleter never called, file still on disk;
  * a row whose `content_sha256` does not match the local file's bytes -> `REASON_CONTENT_MISMATCH`, deleter never called, file still on disk (this is the "a different hash than the file being deleted" hole);
  * a caller `content_sha256` that disagrees with the row's -> `REASON_BINDING_CONFLICT`;
  * a row with `access_hash => 0` -> `REASON_INVALID_ACCESS_HASH`.
- KEEP the existing guard properties intact: default posture retains and never reaches the deleter; missing index row throws loudly; empty `file_reference` and non-positive `doc_id` are refused; dry run deletes nothing; a deleter returning false is never reported as freed; a missing deleter is loud.
- `test_republish_still_works_after_the_local_file_is_freed` is the load-bearing test for the whole feature — keep it, adapted to the new fixture.
- Do NOT weaken any assertion to make something pass. If a test cannot be made honest under the new contract, delete it and say so in your report rather than leaving a test that asserts nothing.

## STYLE
This repo is unusually verbose in docblocks: every test carries a docblock explaining the guard, the threat it pins, and that it was falsified by breaking the guard. Match that density and honesty. Do not add comments claiming a property the test does not actually prove.

## VERIFY
```
cd /home/me/Documents/projects/teleframe && timeout 300 vendor/bin/phpunit tests/Store/StoreServiceReclaimTest.php --no-coverage
```
Must be fully green. Then run `timeout 30 php -l tests/Store/StoreServiceReclaimTest.php`.

## REPORT BACK
- The list of tests you changed/added/removed and why.
- Your falsification log: for each NEW guard, what you broke to see it go red, and the exact red output.
- Any place where you believe the new production contract is wrong or leaves a hole (be blunt; do not paper over it).

I'll start by reading the target file and the reference test.

Now let me read the production code to pin the exact contract.

Now I'll write the rewritten test file.

Green first run. Now I need an honest falsification log — I'll mutate a **copy** of the class via a prepended autoloader so `src/` is never touched (other agents are in this worktree).

First: prove the harness is clean (no mutant) — otherwise every "red" is noise.

/tmp writes aren't persisting; switching to the sanctioned temp dir.

Now the mutation builder in the same place:

The mtime shows another agent is **actively editing `src/Teleframe/Store/StoreService.php` right now** (12:18:36) — that explains the old-contract output. Re-verifying:

Green. The earlier red was a mid-edit snapshot of `src/` by a concurrent agent. Now baseline the harness:

Harness baseline is clean. Now the falsification wave — one mutation at a time:

Found it: PHP strips the closing-marker indentation from heredoc bodies, so my multi-line needles lost their indent. Fixing the builder:

All four go red on exactly the intended test. Full red text plus the remaining four mutants:

The `local-walks-wire` mutant fails too early (on `freedBytes`), so it doesn't isolate the history-count assertion. Let me add a mutant that consults the wire *while still succeeding*:

All nine guards falsified. Final verification of the real suite:

`tests/Store/StoreServiceReclaimTest.php` — 20 tests, 84 assertions, green. `php -l` clean. Only my file touched; no commit, no `git add`.

## Fixture change (the enabler)

`setUp()` now writes a **real temp file** (`tempnam` + `file_put_contents`), `tearDown()` removes it, and `indexMedia()` gained a `$contentSha256` param that **defaults to that file's actual sha256** via a named sentinel `self::SELF_HASH` — so "the row is genuinely proven against the bytes on disk" is the default and any departure (`contentSha256: null`, `contentSha256: self::FOREIGN_HASH`) is visible at the call site. A `store(array $overrides)` helper allows the wire to be replaced call-for-call. The deleter is still a **recorder**, and the success test now *asserts* the file is still on disk afterwards with a message saying why — that boundary belongs to `ColdCopyReclaimTest`, not this file.

## Tests changed / added / removed

| test | what |
| --- | --- |
| `test_default_policy_never_touches_the_filesystem` | **unchanged, byte for byte** |
| `test_empty_path_is_rejected` | **unchanged, byte for byte** |
| `test_drop_local_frees_the_file_once_the_row_is_durable` → `..._once_the_bytes_are_proven` | real file + proven row; now also asserts `REASON_DELETED` and that the deleter was handed the verified sha256 |
| `test_republish_still_works_after_the_local_file_is_freed` | kept, adapted to the real file |
| `test_empty_file_reference_…`, `test_non_positive_doc_id_…` | kept, real path + `is_file` assertions added |
| `test_missing_index_row_fails_loudly_…` | kept; switched from `expectException` to try/catch so the post-state (deleter unreachable, file on disk) is actually asserted |
| `test_dry_run_decides_without_deleting` | kept; now reaches `DRY_RUN` through a *real* proof, so only the flag separates it from `RECLAIMED` |
| `test_already_deleted_path_is_reported_not_fatal` → split into two | `test_a_path_that_is_already_gone_is_refused_without_asking_the_deleter` (deleter **not** reached) + `test_a_deleter_that_refuses_is_never_reported_as_freed` (asked, said no) — the old single test asserted the *old* shape where the deleter was asked about a non-existent file |
| `test_caller_supplied_row_is_used_without_a_second_lookup` | **deleted as a hole-assertion.** Replaced by `test_a_bare_row_shaped_expect_is_rejected_and_never_frees_the_file` (throws, deleter unreachable, file on disk) **and** `test_a_caller_supplied_row_is_ignored_and_the_indexed_row_decides` — the positive inverse: the caller asserts a *perfect* row, the indexed row is unusable, and the indexed row must win |
| `test_expect_without_a_resolvable_row_is_rejected` → `test_an_empty_expect_is_rejected_before_any_lookup` | message updated to the new text |
| **added** `test_a_zero_access_hash_is_refused_and_nothing_is_deleted` | `REASON_INVALID_ACCESS_HASH` |
| **added** `test_a_row_with_no_content_hash_keeps_the_file` | `REASON_NO_CONTENT_PROOF` |
| **added** `test_a_row_whose_hash_is_not_the_hash_of_the_file_being_deleted_keeps_the_file` | `REASON_CONTENT_MISMATCH` |
| **added** `test_a_caller_hash_that_disagrees_with_the_row_is_a_binding_conflict` | `REASON_BINDING_CONFLICT` |
| **added** `test_a_two_parameter_deleter_still_reclaims` | the third arg is additive |
| **added** `test_the_local_posture_never_consults_the_wire` | `historyPage` replaced with a counter; a `drop-local-after-index` reclaim must walk the channel 0 times |

**Not added, deliberately:** `REASON_CONTENT_UNREADABLE` and `REASON_CONTENT_CHANGED` are unreachable from this suite without a seam or root-defeating `chmod` — a test for them would have to assert nothing. `REASON_REMOTE_DOCUMENT_GONE` / `REASON_REFERENCE_DRIFT` are the cold posture's arms and belong to `ColdCopyReclaimTest`.

## Falsification log

`src/` was **never written to** — other agents share this worktree. I served mutated *copies* of `StoreService` from `/tmp/codeg-acp/…/tf-falsify/` through a prepended autoloader (`--bootstrap`). Builder hard-errors if a needle is absent, so a guard that had moved could not pass as a clean run. Harness baseline (no mutant) verified green first.

| guard | what I broke | red output |
| --- | --- | --- |
| identity | accept a bare row again | `RuntimeException: no durable reference for bucket  message 0 …` (test error) + `Failed asserting that exception of type "RuntimeException" matches expected exception "InvalidArgumentException"` |
| access-hash | deleted the `accessHash <= 0` arm | `Failed asserting that false is true.` (:374) |
| no-content-proof | absent hash treated as proof | `-'no-content-proof'` / `+'content-mismatch'` (:601) |
| content-mismatch | removed `hash_equals($expected, $actual)` | `-'content-mismatch'` / `+'content-changed-before-delete'` (:631) — lands on the re-hash arm, so the file still isn't freed, but the *reason* is the wrong diagnosis |
| binding-conflict | removed the cross-check | `Failed asserting that false is true.` (:661) — becomes `RECLAIMED` |
| already-gone | ask the deleter about a missing path | `-Array &0 []` / `+Array &0 [ 0 => Array &1 [ 0 => 'local', 1 => '/tmp/…/tfstore-local-bTK8J3' ] ]` (:459) |
| third argument | `$unlink($disk, $path)` | `-    0 => '41727c77…4c8'` / `+    0 => ''` on both deleter tests (:245, :483) |
| local posture / wire | `trustsRemote() \|\| $row !== null` (still succeeds) | `drop-local-after-index must be satisfiable without walking the channel` / `Failed asserting that 1 is identical to 0.` (:706) — reclaim **passed**, only the counter caught it |

A first harness run came back 10-red with the *pre-hardening* message text. That was not my harness: `src/Teleframe/Store/StoreService.php`'s mtime moved under me (12:18:36, then 12:20:13) — a peer agent is editing that exact file concurrently. Re-verified green after each settle. **If CI runs while that peer is mid-edit, expect noise unrelated to this file.**

## Where the production contract is wrong or leaky — blunt

1. **`is_file()` → `ALREADY_GONE` makes the existing `test_already_deleted_path_is_reported_not_fatal` semantically obsolete, and it is a *lie of a different kind*.** Under the new order, "file already gone" is discovered *after* the identity/addressability/content proof, so a caller that calls `reclaimLocal` on an already-freed path must still supply a valid `(bucket, msg_id)`, a resolvable row, and a matching hash — otherwise it gets `no-content-proof` or a `RuntimeException` instead of the idempotent `ALREADY_GONE` it is clearly asking for. A second `reclaimLocal` for the same object after a successful reclaim is exactly the "crash between hash and unlink" replay case, and it is the case that *should* be trivially idempotent. It is not.

2. **The `ALREADY_GONE` token is now overloaded** across two different situations: "there was nothing on disk to verify" (deleter never asked) and "the deleter said the bytes were still there" (deleter asked, reported no). Same token, opposite meanings, and only the `unlinked` count distinguishes them. An operator reading a log cannot tell whether the delete was attempted.

3. **`REASON_CONTENT_MISMATCH` is reachable for two unrelated faults** — a stale *binding* (the file is fine, the row is wrong) and a stale *file* (the row is fine, the file is wrong) — and in both cases the file is kept, which is right, but the diagnosis does not say which side is lying. The docblock's own argument ("they are separate tokens because they are separate DIAGNOSES") is not honoured here.

4. **The `expected === null` arm is unreachable-by-design in exactly the case the docblock calls "the normal shape".** `archiveMessageMedia` writes `content_sha256 = null` and can never do otherwise, so under `dropLocalAfterIndex` *no message-authored row can ever authorise a delete*. That is stated as load-bearing in `archiveMessageMedia`'s docblock and it is the right security posture — but it means the reclaiming posture is only usable for rows written by a writer that saw the bytes, and I can find no shipped writer that does that for the local posture. In practice `dropLocalAfterIndex` may currently free nothing at all. Worth checking that some path actually populates a local `content_sha256`, or the posture is a no-op with extra steps.

5. **TOCTOU is narrowed, not closed**, and the docblock says so: the re-hash is immediately before the deleter, but a replacement made *by the deleter* is invisible. The third argument lets a careful deleter close it; nothing enforces that. A deleter that ignores the hash is silently accepted (my `test_a_two_parameter_deleter_still_reclaims` pins that this keeps working — which is also exactly how the hole stays open).

6. **The `$expect` row-shaped keys are now ignored but still accepted in the signature.** Silently dropping `doc_id`/`file_reference` a caller passed is defensible (better than honouring them), but a caller migrating from the old API gets *no* signal that its proof was thrown away — it just gets a `REASON_NO_CONTENT_PROOF`. A deprecation warning or a rejected-unknown-keys error would be kinder.

7. Minor: `test_the_local_posture_never_consults_the_wire` proves the *channel walk* is skipped. It does not prove the *tier* is skipped, only that `historyPage` was not called.
