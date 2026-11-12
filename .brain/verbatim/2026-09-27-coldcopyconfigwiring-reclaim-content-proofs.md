You are updating ONE test file in the PHP repo /home/me/Documents/projects/teleframe (branch main; other agents work in the SAME worktree concurrently).

## YOU OWN EXACTLY ONE FILE
`tests/Store/ColdCopyConfigWiringTest.php`

Do NOT edit any other file. Do NOT edit anything under `src/`. If you believe `src/` has a bug, STOP and report it in your final message instead of changing it.

## HARD RULES (from the repo's AGENTS.md)
- Zero `preg_*` in `src/` (and by house style, avoid regex in tests too).
- One test class per file.
- DO NOT run the full `vendor/bin/phpunit` or `composer verify` locally. Long runs go to GitLab CI. Run ONLY your own file.
- DO NOT `git commit`. DO NOT `git push`. DO NOT `git add`. Leave changes in the working tree.
- EVERY command must carry a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reported failure, not a silent retry.

## THE PRODUCTION CHANGE YOU ARE TESTING (already made, do not re-do)
`src/Teleframe/Store/StoreService.php::reclaimLocal()` had a REFERENCE-shaped durability proof ("document 777 is addressable") that never mentioned the local file. It is now CONTENT-shaped and FRESH. The exact new contract:

0. `$path` empty -> `InvalidArgumentException('path must not be empty')`.
1. `! $policy->reclaims()` -> `ReclaimOutcome(RETAINED, REASON_POLICY_RETAINS)` — no lookup at all.
2. **IDENTITY**: `$expect['bucket']` and `$expect['msg_id']` (both required) — a bare row throws `InvalidArgumentException`.
3. Row resolution: local index first; under `trustsRemote()` and only when the local row is absent, the remote tier is asked. Still null -> `RuntimeException` containing `the local file is the only copy`.
4. **ADDRESSABILITY** on the resolved row: empty `file_reference` -> `REASON_EMPTY_FILE_REFERENCE`; `doc_id <= 0` -> `REASON_INVALID_DOC_ID`; `access_hash <= 0` -> `REASON_INVALID_ACCESS_HASH`.
5. **FRESHNESS** (only under `trustsRemote()`): the remote tier is asked about this exact message id on THIS call through the new `RemoteTierContract::durableMediaFor($channel, $msgId)`, which returns `array{row: array, content_sha256: string}|null` — it does one bounded history walk AND downloads the whole document to hash it. null -> `REASON_REMOTE_DOCUMENT_GONE`. Identity mismatch vs the resolved row -> `REASON_REFERENCE_DRIFT`.
6. **CONTENT**: the local file's real sha256 is computed and compared against the sha256 of the document bytes Telegram actually holds. Mismatch -> `REASON_CONTENT_MISMATCH`. If `! is_file($path)` -> `REASON_ALREADY_GONE` **and the deleter is NOT called**. Unhashable file -> `REASON_CONTENT_UNREADABLE`.
7. `dryRun` -> `REASON_DRY_RUN`.
8. `$unlink === null` -> `LogicException('reclaimLocal needs an $unlink callable in the drop-local-after-index policy; src/Teleframe/ never reaches a disk directly')`.
9. The file is hashed AGAIN immediately before the deleter; changed/unreadable -> `REASON_CONTENT_CHANGED`.
10. `$unlink($disk, $path, $expectedHash)` — now called with a THIRD argument (the verified sha256). Two-parameter closures still work (PHP ignores extra args). `false` -> `REFUSED / REASON_ALREADY_GONE`; `true` -> `RECLAIMED / REASON_DELETED`.

Relevant `ReclaimOutcome` tokens: `REASON_POLICY_RETAINS`, `REASON_EMPTY_FILE_REFERENCE`, `REASON_INVALID_DOC_ID`, `REASON_INVALID_ACCESS_HASH`, `REASON_ALREADY_GONE`, `REASON_DRY_RUN`, `REASON_DELETED`, `REASON_NO_CONTENT_PROOF`, `REASON_CONTENT_MISMATCH`, `REASON_CONTENT_UNREADABLE`, `REASON_CONTENT_CHANGED`, `REASON_REMOTE_DOCUMENT_GONE`, `REASON_REFERENCE_DRIFT`, `REASON_BINDING_CONFLICT`.

## TEST FIXTURE FACTS (read `tests/Support/FakeStoreApi.php` to confirm)
- `FakeStoreApi::uploadDocument(string $name, string $bytes): int` seeds a downloadable document message; the bytes are served back verbatim, so `TelegramStoreChannel::fetchDocument()` returns exactly `$bytes`.
- `$api->seedPeerId` must be set to the bucket channel's id (the file already does this).
- `$api->uploadPartCalls`, `$api->referenceSends`, `$api->messages`, `$api->searches` are public and recordable.

## YOUR JOB
This file proves the WIRING end to end: env/config -> `ReferencePolicy::fromString()` -> the provider's own singleton closure -> the `StoreService` the container hands out. Its reclaim tests currently pair a remote document seeded with `'jpeg bytes'` against a local temp file holding unrelated bytes — under the new contract that pairing correctly fails with `content-mismatch`, because the local file's bytes must BE the document's bytes for a reclaim to be safe.

Rework so that:
- The reclaim fixtures seed a remote document whose bytes are exactly the local file's contents. Make that pairing honest and obvious rather than weakening assertions.
- `test_a_config_cold_service_really_frees_a_local_file_and_the_default_one_never_does` is the file's centrepiece: the default (`retain-local`) must still retain and never reach the deleter, and the config-driven cold posture must really unlink. Keep both arms, adapted. The `uploadPartCalls === 0` assertion remains correct (the content proof DOWNLOADS the document via `getFile`, it does not upload) — re-check it rather than assuming.
- `test_the_provider_built_service_publishes_by_hash_after_a_config_driven_reclaim` is the load-bearing "reclaim then re-publish" test. Keep it, adapted.
- ADD one test at this level, with a docblock saying what it pins and how it was falsified: under the config-driven cold posture, a local file whose bytes are NOT the document's bytes must be refused with `REASON_CONTENT_MISMATCH`, the deleter must never be called, and the bytes must still be on the host disk. This is the property an operator meets — the wiring must not be able to free a file on a proof that never mentioned it.
- KEEP every existing wiring assertion that is not about the reclaim proof (config reading, the container-built service, the published-by-hash path, the default arm).
- Do NOT weaken any assertion to make something pass.

## STYLE
This repo is unusually verbose in docblocks: every test carries a docblock explaining what it pins, the threat, and that it was falsified by breaking the guard. Match that density and honesty. Do not add comments claiming a property the test does not actually prove.

## VERIFY
```
cd /home/me/Documents/projects/teleframe && timeout 300 vendor/bin/phpunit tests/Store/ColdCopyConfigWiringTest.php --no-coverage
```
Must be fully green. Then `timeout 30 php -l tests/Store/ColdCopyConfigWiringTest.php`.

## REPORT BACK
- The list of tests you changed/added and why.
- Your falsification log: for the new guard, what you broke to see it go red, and the exact red output.
- Any place where you believe the new production contract is wrong or leaves a hole (be blunt).

I'll start by reading the test file and the production code.

Now I understand the contract. Let me rework the file.

Now the centrepiece test:

Green (8 tests, 61 assertions). Now the falsification — first, in-file: break the mismatch premise and see the guard go red.

The precondition caught it first. Let me drop the fixture preconditions too so the reclaim actually runs and the *guard's* output is what goes red.

Confirmed: `reclaimed / deleted` when the bytes match. Restoring the real file:

Only my one file was edited by me (the other dirty entries are concurrent agents' work, untouched). Zero `preg_` occurrences.

## What I changed

**`tests/Store/ColdCopyConfigWiringTest.php` only** — 8 tests, 63 assertions, green. `php -l` clean.

**New fixtures** (all private helpers, zero new `preg_`):
- `seedDocumentsInTheBucketChannel()` — extracted the `seedPeerId` wiring that three tests each inlined.
- `localFileBytes()` — the bytes on disk right now.
- `seedTheLocalFileAsADocument()` — seeds the wire document **read off the local file**, so the pairing is *derived*, not retyped. This is the core fix: the old fixtures paired `'jpeg bytes'` against an unrelated temp file and called it a durability proof.
- `seedAStrangerDocument()` — the negative twin.
- `wireBytesFor($msgId)` — reads the bytes back **out of the wire log** (what `getFile` will serve), not the argument that seeded them, so the precondition asserts the served bytes.

**`…really_frees_a_local_file_and_the_default_one_never_does`** (centrepiece, both arms kept): document seeded from the file, with explicit preconditions (bytes match, **no local media row** so the cold path must resolve the reference itself). Default arm additionally asserts the deleter was never called, got no hash, and **paid no wire search**. Cold arm additionally asserts `reason === deleted` and that the deleter received `[hash('sha256', $localBytes)]` — the third argument, i.e. the verified hash, captured by a deliberately three-parameter closure. `uploadPartCalls === 0` re-checked and still correct: the proof *downloads*, it never uploads.

**`…publishes_by_hash_after_a_config_driven_reclaim`** (kept): seeded from the file; keeps a **two-parameter** closure on purpose, so PHP's tolerance of the extra third argument is pinned from the other side. Added: the index row the publish consumed was written back **by the reclaim's own freshness consult** (index was emptied at fixture time), and `referenceSends[0].media.document.id` equals that row's `doc_id` — the re-publish hands Telegram a hash, not a new upload.

**`…refuses_to_free_a_file_the_document_never_held`** (NEW): same config, same provider closure, same container-built service, same bucket, same message id — only the bytes differ. Asserts `REFUSED` **and** the `content-mismatch` token (the token, not just the state, because `refused` alone is also what an unreachable document returns), the deleter was never called, the file is still on disk **with its original bytes** (not truncated/rewritten), and `uploadPartCalls === 0`.

## Falsification log

I could not falsify by mutating `src/` (other agents are running in this worktree; a one-second window of a patched `StoreService.php` would have poisoned *their* runs). I falsified the **byte-binding claim** from inside my own file instead, which is the honest version of it: *is the refusal caused by the bytes, or by the posture / config / message id?*

**Break applied:** `file_put_contents($this->path, $strangerBytes)` + the two byte-identity preconditions dropped, so the reclaim actually runs on a matched pair. Nothing else changed — same config value, same container-built service, same `msgId`.

First run (preconditions intact) — the fixture caught it, which is itself worth recording:
```
precondition: the pairing really is a mismatch
Failed asserting that two strings are not identical.
tests/Store/ColdCopyConfigWiringTest.php:422
```

With preconditions dropped — the guard's own output:
```
1) …::test_a_config_cold_service_refuses_to_free_a_file_the_document_never_held
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'refused'
+'reclaimed'
tests/Store/ColdCopyConfigWiringTest.php:448
```
and, dropping the state assertion to reach the token:
```
-'<<TOKENS>>'
+'deleted'
tests/Store/ColdCopyConfigWiringTest.php:449
```

So: flip **only** the bytes and the outcome flips from `refused / content-mismatch` to `reclaimed / deleted` — the deleter is reached and the operator's file is gone. The refusal is bound to the content, not to the wiring, the policy or the message id. File restored from backup and re-verified green.

I did **not** prove the negative direction (guard absent → file freed while mismatched), because that needs a `src/` mutation. So the "guard exists" claim rests on `StoreService.php:801` (`hash_equals($expected, $actual)`), which I read and did not touch.

## Blunt assessment of the production contract

1. **The `dryRun` check is after the content proof, so a dry run costs a full document download.** `dryRun` returns `REASON_DRY_RUN` at `StoreService.php:808`, which is *after* `durableMediaFor()` has downloaded and hashed the whole file. A dry run is supposed to be the cheap "what would you do" call; today it is the most expensive branch in the method. Every `teleframe:reclaim --dry-run` over a multi-GB file pays a multi-GB download. This is defensible (a dry run that skipped the proof could report `dry-run` for a mismatch) but it is a real cost and the docblock does not mention it.

2. **Clause (d) reads `$path` before checking `$dryRun`, so the ordering comment at `:748` ("CONTENT") and the `dryRun` doc at `:608` are in tension.** Documented, not a bug, but a caller reading the param docs would not expect the proof to run first.

3. **A genuine hole, and the biggest one:** the freshness consult is memoised in `$live` (`:662`, `:720`) but `$contentHash` is taken from that single snapshot, while the **local** file is hashed twice (`:793` and `:822`). If the *remote* document is swapped between the download and the unlink — i.e. someone with write access to the data channel posts a new document at that message id and the host's `durableMediaFor` result is now stale — the TOCTOU recheck only re-reads the local file. The recheck closes the local swap; it does **not** close a remote swap. Worse, a remote swap is the attack that matters: the stranger nominates their document, and the content proof binds *their* bytes to *your* file only if the bytes match — so a remote swap cannot make a mismatched file pass. Conclusion: the remote swap is a *liveness* hazard, not a data-loss one, and the current design is sound for deletion. Worth writing down though, because the docblock claims the recheck "closes every swap that happens in between", and that is true of the local path only.

4. **A stranger-authored row can still nominate a message id and reach clause (c).** That is by design and correctly bounded, but note the asymmetry: `durableMediaFor()` returns the **remote** row (`$live['row']`) when the local row is absent, and `sameReference($row, $live['row'])` is then comparing the remote row to itself — a tautology. When the local row is *present* the drift check is real; when it is absent there is nothing to drift from. That is fine (an absent row cannot be tampered with), but the drift check reads as stronger than it is in the cold, row-less path.

5. **`uploadPartCalls` is the only upload counter in the fake, and the new tests would not catch a re-upload through a different door** (e.g. a `sendDocument` with a stale `uploadId`). The proof path cannot upload — `durableMediaFor` only reads — so I believe it, but the assertion is narrower than its message suggests.
