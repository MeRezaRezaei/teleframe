URGENT REGRESSION FIX. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive files: `src/Teleframe/Backup/BackupRunner.php` and files under `tests/Backup/`. Touch NOTHING else.

THIS IS A REGRESSION I SHIPPED. CI killed the entire shard-8 process with it:

```
Fatal error: Allowed memory size of 1073741824 bytes exhausted
(tried to allocate 4194304032 bytes)
in src/Teleframe/Backup/BackupRunner.php on line 417
Fatal error: Premature end of PHP process when running
  Tests\Backup\BackupChunkSizeTest::test_chunk_size_at_the_premium_cap_is_accepted
```

ROOT CAUSE, already diagnosed — confirm it, then fix it.

`BackupRunner::streamChunks()` (line 408-440) does `$block = fread($handle, $chunkSize);` at line 417. **`fread` pre-allocates the REQUESTED length**, not the bytes actually available. The test `BackupChunkSizeTest::test_chunk_size_at_the_premium_cap_is_accepted` sets `chunk_size => ChunkPlanner::PREMIUM_CAP` (≈4 GiB, the owner's "4 gig chunks" verbatim) against a 5-byte fixture — so PHP tries to allocate 4 GiB and dies at the 1 GiB limit.

Before my change the runner did `file_get_contents($path)` then `Chunker::split($contents, $chunkSize)`, so a tiny file never allocated anything near the cap. The claim that peak memory is "flat 4 x chunkSize from 16MiB to 256MiB" was measured only inside that band and was never measured AT the cap. That is the error, and it is mine.

THE FIX — accumulate in BOUNDED blocks, never request more than is useful:
- Read in blocks of `min($chunkSize, <a bounded block you choose, e.g. 1 MiB>)`.
- Accumulate into a buffer until it reaches exactly `$chunkSize` bytes, then yield `['hash' => hash('sha256', $buffer), 'data' => $buffer]`.
- Do NOT yield partial data at EOF — carry the remainder into the next chunk, and only emit a short chunk when the source is exhausted.

THE INVARIANT YOU MUST NOT BREAK — this is why the change was made: chunks must stay BYTE-IDENTICAL to `Chunker::split($contents, $chunkSize)`, cut at the same `$chunkSize` boundaries from offset 0, so every content address — and therefore the manifest, the dedup index and every wire name — is unchanged. Read `src/Teleframe/Backup/Chunker.php` first and confirm your accumulator reproduces its boundaries exactly. If you cannot make it byte-identical, STOP and report rather than shipping a near-miss.

ALSO PRESERVE (they are deliberate and tested):
- the `finally { fclose($handle); }` on every exit path, including the generator being abandoned mid-iteration by a throwing consumer
- `$block === ''` semantics: short-read-without-EOF is a read failure and must throw `RuntimeException("unreadable file: {$absolute}")`, never be archived as if it were whole
- an empty FILE yields no chunks at all (same contract as `Chunker::split('', $size)`)
- the public API and every chunk hash

PROVE IT — this is the part that matters:
1. Reproduce the OOM first: `timeout -k 5 300 php -d memory_limit=1G vendor/bin/phpunit --colors=never --no-coverage tests/Backup/BackupChunkSizeTest.php 2>&1 | tail -20`. Watch it die.
2. Fix.
3. Prove the same command is now green — and CRUCIALLY with a memory ceiling far below 4 GiB, e.g. `timeout -k 5 300 php -d memory_limit=64M vendor/bin/phpunit --colors=never --no-coverage tests/Backup/BackupChunkSizeTest.php`. That is the real proof: the cap no longer implies the allocation.
4. Prove byte-identity is preserved. Run `tests/Backup/BackupRunnerTest.php` and `tests/Backup/ChunkerTest.php`. If either has a chunk-boundary or hash assertion, quote the passing line. If they do NOT cover it, add a test to the EXISTING test class (one test class per file — extend, do not create a file) that asserts streaming chunks equal `Chunker::split(file_get_contents($f), $size)` hash-for-hash across a multi-block file with a chunk size that is NOT a multiple of the block size.
5. `timeout -k 5 600 vendor/bin/phpunit --colors=never --no-coverage tests/Backup/BackupChunkSizeTest.php tests/Backup/BackupRunnerTest.php tests/Backup/ChunkerTest.php` (single command, file list, bounded — do NOT run the whole tests/Backup directory).
6. `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Backup`

HARD RULES: Zero regex is absolute in src/Teleframe. Never hand-edit @generated artifacts. Do NOT touch bin/**, .github/**, .gitlab-ci.yml, ci/**, or any other package — a sibling lane owns the exporter. Every command needs `timeout -k 5 <secs>`. Do NOT commit.

Return: the pre-fix OOM line (proves you reproduced it), the memory bound you now prove green, the byte-identity verdict with its evidence, and per-command exit code + last 3 lines.

I'll start by reproducing the OOM, then read the relevant source.

OOM reproduced (exit 2, fatal at the premium-cap test). Now the runner.

Root cause confirmed: line 417 `fread($handle, $chunkSize)` — pre-allocates the request. Now let me see the existing tests.

Let me read the existing streaming tests to see what byte-identity coverage already exists.

Root cause confirmed. Applying the fix — bounded read blocks, exact `$chunkSize` accumulation.

Now the read-block constant and the generator itself.

Now prove green under a 64M ceiling — far below 4 GiB.

Existing tests assert reassembly byte-identity but never compare streamed chunk hashes to `Chunker::split` with a chunk size that isn't a multiple of the read block — the exact case the fix changes. Adding that to the existing class.

The `7` case would encrypt 1M chunks into a retaining vault — that OOMs the test itself. Scoping the tiny chunk size to its own small source.

Test exceeded the tool's 120s cap. Let me find where it actually spends time.

Found it — my content generator was O(n²): `hash('sha256', $c, true)` re-hashes the whole accumulator each iteration (~765 GB of hashing). That's my test's fault, not the code's. Fixing the generator.

Byte-identity green. Now proving the test actually *discriminates* — a green test that can't fail proves nothing. I'll mutate the boundary off-by-one and confirm it goes red, then restore.

Good thing I checked — that mutation was a no-op (`$want` is already clamped to `$pending`, so `pending` can never land on 1). It proved nothing. Let me mutate the actual boundary rule: yield at read-block boundaries instead of chunk boundaries.

The test discriminates decisively (3 expected chunks vs 1 streamed, wrong hashes) — and the source is restored. Now the full verification set.

Fixed and proven. The sibling-lane files (`bin/export-public-repo.sh`, `tests/Credentials/RepositoryGuardTest.php`, `.credential-guard-baseline`) were already dirty when I arrived — I did not touch them.

## Pre-fix OOM (reproduced)

```
timeout -k 5 300 php -d memory_limit=1G vendor/bin/phpunit ... tests/Backup/BackupChunkSizeTest.php
....Fatal error: Premature end of PHP process when running
  MeRezaRezaei\Teleframe\Tests\Backup\BackupChunkSizeTest::test_chunk_size_at_the_premium_cap_is_accepted
```
Exit 2. Root cause confirmed at `BackupRunner.php:417` — `fread($handle, $chunkSize)` pre-allocates the *requested* length, so the 5-byte `a.txt` fixture at `PREMIUM_CAP` (4194304000) asked for ~4 GiB. Your diagnosis was exact.

## The fix

`fread` now requests `min($remaining-to-complete-a-chunk, READ_BLOCK_SIZE)` with `READ_BLOCK_SIZE = 1 MiB`, and the buffer accumulates across blocks until it is **exactly** `$chunkSize` before yielding. Peak is now `min($chunkSize, fileSize) + READ_BLOCK_SIZE`. Preserved: `finally { fclose }` on all paths including mid-iteration abandonment, `$block === ''`-without-EOF → `RuntimeException("unreadable file: ...")`, empty file → zero chunks, public API, every hash.

## Memory bound proven```
php -d memory_limit=64M vendor/bin/phpunit ... tests/Backup/BackupChunkSizeTest.php
OK (9 tests, 20 assertions)    Memory: 34.50 MB    exit 0
```
Green at **64M** — 64× below the 4 GiB cap that previously killed the process. That is the real proof: the cap no longer implies the allocation.

## Byte-identity verdict: PRESERVED

Confirmed `streamChunks` reproduces `Chunker::split`'s boundaries — cut at the same `$chunkSize` from offset 0, `substr($data, $offset, $size)` semantics exactly. `READ_BLOCK_SIZE` divides nothing; it is invisible on output.

Existing coverage was **insufficient**: `BackupRunnerTest` only asserted whole-file reassembly, which a boundary shift still satisfies. I added one test to the existing class (`test_streamed_chunk_boundaries_match_the_reference_chunker_hash_for_hash`) comparing against `Chunker::split(file_get_contents($f), $size)` hash-for-hash at chunk sizes 3000003, 1000001, 7 and `PREMIUM_CAP` (straddling and not multiples of the block), plus the empty-file contract.

**I mutation-tested it**, because a green test that cannot fail proves nothing. My first mutation (`pending <= 1`) was a semantic no-op and passed — a real signal I nearly mis-read as coverage. The second, cutting chunks at read-block boundaries, went red exactly as it should:

```
streamed chunk boundaries must be byte-identical to Chunker::split at chunk_size 3000003 (3 expected chunks, 1 streamed)
Failed asserting that two arrays are identical.  Tests: 1, Failures: 1.
```
Source restored and diff-verified. During this I also found and fixed an O(n²) content generator *in my own test* that hashed the whole accumulator per round — the runaway cost was mine, not the fix's.

## Per-command results

| Command | Exit | Last lines |
|---|---|---|
| pre-fix, 1G, ChunkSizeTest | **2** | `....Fatal error: Premature end of PHP process…premium_cap_is_accepted` |
| 64M, ChunkSizeTest | **0** | `OK (9 tests, 20 assertions)` / `Memory: 34.50 MB` |
| 3-file suite | **0** | `OK (41 tests, 155 assertions)` / `Time: 00:24.335` |
| phpstan level=5 `src/Teleframe/Backup` | **0** | `[OK] No errors` |
| mutation test (block-boundary cut) | **1** | `3 expected chunks, 1 streamed` — proves discrimination |

Zero regex confirmed, `php -l` clean both files, no `@generated` artifacts touched, nothing committed.
