You are a FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix TWO data-integrity defects in the BACKUP subsystem.

## YOU OWN EXACTLY THESE FILES — touch nothing else
- `src/Teleframe/Backup/Restorer.php`
- `src/Teleframe/Backup/Pruner.php`
- tests under `tests/Backup/` — ONLY `RestorerTest.php` and `PrunerTest.php`

A SHARED WORKTREE has ~5 other concurrent agents on OTHER subsystems, plus one agent editing `src/Laravel/Console/BackupCommand.php` and the dumpers. NEVER `git add -A`, `git commit`, `git stash`, `git checkout`/`git restore`. Scratch files in `/tmp` only.

## DEFECT-1 (DATA-LOSS — the highest-value fix you can make)
**Restore performs NO content verification. Silently-wrong bytes are restored, with no exception and no warning.**

`src/Teleframe/Backup/Restorer.php:55-63`:
```php
foreach ($entry['chunks'] as $hash) {
    if (! is_string($hash)) { throw new RuntimeException(...); }
    $parts[] = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));
}
$content = Chunker::reassemble($parts);
```
The decrypted plaintext is NEVER compared to `$hash`, and the reassembled content is NEVER compared to the manifest's declared `size` (`BackupRunner.php:299`). `TelegramVault::getChunk():222-235` and `S3DurableVault::getChunk():174-183` likewise return fetched bytes unverified.

**Proven empirically** (a probe served chunk 1's legitimate ciphertext at chunk 0's address):
```
=== RESTORE RETURNED NORMALLY ===
expected: AAAAAAAABBBBBBBB
actual  : BBBBBBBBBBBBBBBB
RESULT: *** SILENTLY WRONG BYTES RESTORED — no exception, no warning ***
control — Verifier::verifyWithKey would say: CORRUPT
```
So `Verifier` catches the substitution and **`Restorer` does not** — and `restore` is a separate action, never chained to `verify` (`BackupCommand.php:214` vs `:229`).

Why it matters: this module's stated threat model is a semi-trusted channel. An attacker who can post in the backup channel downloads any existing chunk's ciphertext, re-uploads it under another chunk's document name, and the AEAD decrypts CLEANLY — the bytes are authentic, just not the bytes asked for. On a legacy manifest (no `wire_chunks`, `TelegramVault.php:224` uses `?? $hash`) document names ARE the plaintext addresses and are visible to any channel member, making the substitution trivial.

Aggravating: `TelegramVault.php:585` asserts "a mislabelled document still fails its hash" — TRUE in `Verifier`, FALSE on the restore path. Correct that comment so a future reader is not misled.

**Fix (verify each chunk's plaintext against its content address before it is used):**
```php
$plain = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));
if (! hash_equals($hash, hash('sha256', $plain))) {
    throw new RuntimeException("chunk {$hash} does not match its content address");
}
$parts[] = $plain;
```
Use `hash_equals` (constant-time). Also compare the reassembled content against the manifest's declared `size` if the manifest carries one — read `BackupRunner.php:299` and the manifest writer first and confirm the field exists before relying on it. If the size is not in the manifest, do NOT invent it; say so.

**DEFECT-1b (same defect class, close it too):** `Restorer.php:71` writes each file INSIDE the fetch loop. Paths are all validated up-front (`:43-48`) so no write happens for the traversal case, but a decryption/content failure on file 5 of 10 leaves files 1-4 written. The CLI returns non-zero (`BackupCommand.php:110`) but the target now holds a plausible-looking PARTIAL tree with nothing marking it incomplete. Fix: restore into a staging directory (e.g. `$targetDir/.teleframe-staging/`) and move it into place ONLY after the whole set verifies — atomically enough that a failure leaves the target untouched.

## DEFECT-2
**The Pruner takes the runner's lock but NEVER refreshes it.**

`BackupRunner` refreshes from its per-chunk loop (`BackupRunner.php:274-277`, `LOCK_TTL_SECONDS = 21600`, refreshed every 7200s). `Pruner::pruneReportingLock()` acquires the SAME key (`:195`) and walks + DELETES (`:212-225`) with **no refresh call anywhere in the file**. A prune exceeding 6h loses exactly the protection that justifies its deletions — after which a concurrent backup's freshly-uploaded chunks (NOT in the keep-set, because the keep-set is built from published manifests at `:203`) become deletable.

**Fix:** call `BackupRunner::refreshSetLock()` inside the prune loop and ABORT on `lost`, mirroring the existing `refreshLockOrAbort()` pattern. Read how `BackupRunner` does it and match it exactly.

**Also consider (report, low priority):** `Pruner.php:202-225` will delete every chunk-shaped entry when the keep-set is empty, and `tests/Backup/PrunerTest.php:97` ASSERTS this. At the CLI it is contained by a manifest precondition plus the `--force` gate. Add a guard only if it does not break that existing assertion — if it would, REPORT rather than change the test's meaning.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Do NOT hand-edit generated artifacts.
- Every fix MUST come with a test that FAILS if you restore the defect (falsifiable).
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/Backup/RestorerTest.php tests/Backup/PrunerTest.php` — green INCLUDING your new tests
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) Each defect: change + file:line + the falsifiable test; (2) for DEFECT-1, quote the probe output BEFORE and AFTER proving the substitution is now caught; (3) a NEGATIVE CONTROL (revert, show the test red); (4) whether the manifest carries a `size` field and what you did about it; (5) every command with exit code; (6) anything UNDETERMINED. Confirm you did NOT commit and did NOT touch files outside your list.

I'll start by reading the files I own and the surrounding context.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

Assessment: I had only read files before the interrupt — no edits made yet. Continuing from there.

Full context gathered. Manifest **does** carry per-file `size` (`BackupRunner.php:299`). Now the fixes.

Now the Pruner lock refresh (DEFECT-2).

Now the probe. I'll reconstruct the pre-fix `Restorer` from git HEAD under a renamed class in `/tmp` (repo untouched) so I can measure BEFORE and AFTER with the same probe.

Control now confirms the brief. Writing the tests.

Now the fixtures/helper methods:

I need to add the `SubstitutingVault` class to the test file and import `Verifier`.

Now append the `SubstitutingVault` class at the end of the test file (after `CorruptingVault`):

All 14 Restorer tests green. Now the Pruner tests.

I must not modify `LockRedisConnection.php` (outside my file list), and it's `final`. Writing a dedicated fake inside `PrunerTest.php` instead.

Now append the fake class at the end of PrunerTest.php:

My fake's eval wire shape is wrong — the arguments are all in `$parameters[1]` with numKeys at `[2]` (as the existing fake shows), not split across `[1]`/`[3]`.

All 15 Pruner tests green. Now the NEGATIVE CONTROL — revert each defect and confirm the tests go red.

Negative control 1 confirmed. Now control 1b — restore the chunk check but revert *only* the staging, to prove that test detects the partial-write defect specifically.
