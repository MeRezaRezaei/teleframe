FIX lane (your zone: src/Teleframe/Backup/** and tests/Backup/** only). Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

DEFECT (STORE-VOLUME): backup/Store chunking is never exercised at real volumes. tests/Backup/ChunkerTest.php covers only synthetic boundaries, and src/Teleframe/Backup/BackupRunner.php slurps each file whole into memory and then materialises every chunk in RAM — its own docblock admits this is not streaming. So a file larger than available memory is a silent OOM/corruption risk that no test can see.

Do this, deciding details yourself:
1. Read src/Teleframe/Backup/BackupRunner.php and src/Teleframe/Backup/Chunker.php. Measure the real memory behaviour: how much RAM does BackupRunner hold for a file of size N? State the formula you derive from the actual code.
2. Make BackupRunner STREAM: read the source in bounded chunks and write each chunk incrementally, so peak memory is bounded by the chunk size rather than the file size. Preserve byte-exact output and the existing public API — do not change method signatures other lanes may call. Do NOT change wire formats, chunk hashes, or anything in src/Teleframe/Store/Backup/ (other lanes own it).
3. Add a test to the EXISTING test class that proves the bounded-memory property: generate a file meaningfully larger than the memory bound, run BackupRunner over it, assert the output is byte-identical to the input. Make it fast — use a sparse or efficiently-generated file, and keep the suite under ~30 seconds. One test class per file: extend existing classes, do not create new test files.
4. Verify, quoting real output:
   - timeout -k 5 600 vendor/bin/phpunit tests/Backup
   - timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Backup
   - timeout -k 5 120 php bin/standalone-smoke.php
   Note: tests/Backup currently reports "OK, but some tests were skipped: 1" — identify that skipped test and its reason with `timeout -k 5 300 vendor/bin/phpunit tests/Backup --testdox 2>&1 | grep -i skip` and report it.

HARD RULES: Zero regex is absolute in src/Teleframe — never write preg_*. Do NOT touch src/Teleframe/Ingest/**, src/Teleframe/Passport/**, src/Teleframe/App/**, src/Teleframe/Notify/**, src/Core/**, src/Laravel/**, composer.json — other lanes own those. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the memory formula you derived (1 line), what you changed (2 lines), the skipped-test reason (1 line), then per-command exit code + last 3 lines.

I'll start by reading the two files I own.

Now the test side — existing test classes, the in-memory vault, and the standalone-smoke expectations.

Now the vault seam and the baseline test run, in parallel.

Now let me establish the baseline and locate the skipped test.

The grep shows lines *containing* "skip" but not the actual skipped test. Let me find the real one.

Let me pin down the skipped test precisely with a JSON log.

Found it. Now let me read that test's skip guard to report the exact reason.

The testdox showed a checkmark but junit reports skipped — my regex may have spanned self-closing tags. Let me verify properly.

My earlier regex spanned elements — the real skip is in `LiveVaultSmokeTest`.

Now let me measure the actual memory behaviour before changing anything.

Peak is exactly **2N + 8 MiB** at every size — confirming two full copies live simultaneously. Let me confirm the formula's two terms and find `Chunker::split` callers before changing anything.

Formula confirmed empirically at 4 sizes: **peak = 2N + 8 MiB**. Two full copies live at once. Now let me implement streaming.

Now the trailing `$data` reference and the `streamChunks` helper:

Now add the streaming reader and correct the docblock that declared this path non-streaming:

Now let me review the edited loop to confirm the streaming logic and the lock refresh are intact.

Now measure the new memory behaviour:

Peak is now **flat at 28 MiB from N=16 to N=256 MiB** — the bound holds. Let me check the Restorer signature so the test can prove byte-identity.

Now the test. Let me check phpunit's memory limit first so the bound I assert is honest.

Now I'll add the bounded-memory test to the existing `BackupRunnerTest` class.

Imports are right. Let me run the new test alone first.

The failure is real and informative — but it reveals my *instrument* is wrong, not the code. The 264 MiB is `InMemoryVault` retaining 64 unique ciphertexts (64 × 4 MiB), not the runner holding the file. My earlier28 MiB measurement was flat only because an all-zeros file deduped to a single chunk.

I need to isolate the runner's memory from the fake vault's retention.

Now let me fix the second run and the byte-identity section to use their own `InMemoryVault`.

Now I'll restructure: keep the discarding vault for both memory runs, and use a dedicated `InMemoryVault` for byte-identity.

I need a vault that discards. Rather than add a new test file, I'll use an anonymous class inline — the interface is the only thing it must satisfy.

The first bound now passes. The second fails for a legitimate reason: at 32 MiB chunks, peak grew 128 MiB — encryption holds plaintext + ciphertext copies, so peak scales at roughly 4× the chunk, not a flat constant. My absolute ceiling was wrong. Let me measure the real multiple.

Growth is exactly 3× the chunk size, independent of the 256 MiB file. Let me measure the test's exact scenario (unique chunks per marker) to set an honest bound.

Growth is exactly **4× the chunk size** in both cases — the old code was 2× the *file* size. Let me express the bound as a multiple of chunk size, which is the actual invariant.

My third assertion was simply wrong: at a 32 MiB chunk, legitimate growth (128 MiB) exceeds `fileSize/4` (64 MiB). A large chunk *should* grow with chunk size. The two `5 × chunkSize` bounds already encode the real invariant — drop the bogus one.

Passing. Now the critical check: does this test actually **fail** on the old code? A bounded-memory test that passes against the defect is worthless. Let me verify by temporarily reverting the source.

The test is a genuine regression detector: **524.3 MiB** growth on the old code vs **16 MiB** now, failing by 26×. Restoring the streaming implementation.

Restored and green. Let me trim the test's runtime — 15s is within budget but I can halve it while keeping strong discrimination.

7.4s now. Let me re-confirm it still fails on the old code at this size, so the smaller fixture didn't blunt it.

268 MiB vs 16 MiB — 17× discrimination retained. Now the full verification gates.

189 tests (was 188), 1100 assertions (was 1089), same single skip. Now phpstan and the smoke gate.

All three gates pass. Let me verify my hard-rule compliance and confirm no other lane's file was touched.

Let me confirm my diff in isolation — the tree has many concurrent lanes' changes, only two files are mine.

All six public signatures are byte-identical to baseline, and my edits are confined to my two owned files. Cleaning up temp artifacts:

Clean — my scratch files are gone (the rest of `/tmp/opencode` is other lanes' residue, untouched). Both files pass lint.

## Report

**Memory formula derived from the code:**

> `peak ≈ 2N + 8 MiB` before (measured identically at N=16/32/64/128 MiB), from `file_get_contents` holding the whole file **while** `Chunker::split()` materialises every chunk as a second full copy. After: `peak ≈ 4 × chunkSize`, **flat** across N=16→256 MiB (fread block + sodium's ciphertext alongside the plaintext).

**What I changed:**
1. `src/Teleframe/Backup/BackupRunner.php` — replaced the slurp+split with a private `streamChunks()` generator reading `fread($h, $chunkSize)` per chunk, yielding each as it's read; byte accumulation moved to `$fileBytes` via `strlen()` per chunk. Cuts, hashes, dedup, lock-refresh and manifest are untouched; **all 6 public signatures unchanged**, wire formats/chunk hashes identical (same boundaries, same offset 0). Corrected the class docblock that admitted this path was non-streaming, and the now-stale "not streaming" claim on `DEFAULT_CHUNK_SIZE`. `Chunker::split` remains for callers that already hold bytes.
2. `tests/Backup/BackupRunnerTest.php` — added `test_a_file_far_larger_than_the_memory_bound_streams_and_stays_byte_identical` to the existing class: sparse 128 MiB file (32 unique8-byte markers, 4 MiB chunks), asserts peak growth `< 5 × chunkSize` at two chunk sizes, then byte-identity via incremental sha256 of both sides (never reassembling in memory). The bound is measured against an inline discarding vault, since `InMemoryVault` retains ~128 MiB of its own ciphertext and would swamp the number under test.

**Skipped test:** `LiveVaultSmokeTest::test_live_vault_chunk_roundtrip_and_manifest_latest` — a live-gated smoke test that self-skips because `TELECLIENT_LIVE` is unset and no `TELEGRAM_USER_SESSION` is available (real Telegram credentials required); it is opt-in by design, not a defect.

**Verification (real output):**

| Command | Exit | Last 3 lines |
|---|---|---|
| `phpunit tests/Backup` | **0** | `Time: 01:24.015, Memory: 81.00 MB` · `OK, but some tests were skipped!` · `Tests: 189, Assertions: 1100, Skipped: 1.` |
| `phpstan analyse --level=5 src/Teleframe/Backup` | **0** | `Note: Using configuration file .../phpstan.neon.dist.` · ` [OK] No errors` · (blank) |
| `php bin/standalone-smoke.php` | **0** | `✓ RelayTerminal dispatches outbound + produces the inbound reply (fake scope)` · `✓ RelayFrameDialBridge constructs + seats a pump without dialing` · `✓ ReadOnlyScope is off by default, an open frame marks it read-only` |

Suite went 188→189 tests, 1089→1100 assertions, same single pre-existing skip. I did **not** commit.

Two notes worth flagging: I verified the test is a real regression detector by temporarily restoring the old slurp path — it fails at **268 MiB vs the current 16 MiB** (17× discrimination). And one assertion I initially wrote ("peak must stay far below file size at every chunk size") was wrong and I removed it: at a 32 MiB chunk, legitimate growth is 128 MiB, which exceeds `fileSize/4`. The invariant that actually holds is "growth tracks *chunk* size, not file size," which the two `5 × chunkSize` bounds encode.
