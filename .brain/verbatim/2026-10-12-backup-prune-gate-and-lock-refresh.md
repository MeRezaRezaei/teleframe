Implementing the BACKUP PRUNE-GATE + LOCK REFRESH in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. YOU OWN EXACTLY THESE:
  src/Laravel/Console/BackupCommand.php
  src/Teleframe/Backup/BackupRunner.php
  src/Teleframe/Backup/Pruner.php        (read-mostly; edit only if the gate genuinely belongs there)
Touch nothing else. NO new test file (another lane owns tests/). DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-150s); exit 124 is a named failure.

⚠️ THESE TWO ARE ONE CHANGE SET. Ship them together or the failure window is worse than either alone: a lost lock is only survivable once prune is gated.

=== DEFECT 1 — `prune` DESTROYS OLDER GENERATIONS, SILENTLY ===
`Pruner.php` builds its keep-set from the LATEST manifest's `chunk_hashes` (~line 88), then deletes everything chunk-shaped outside it. `BackupCommand.php` (~:265) calls it with no set id, and ~:284 prints a prune line and returns success with NO warning about generations destroyed.
The mechanism IS documented — `BackupCommand.php` ~:387 and the warning text at ~:455-456 say "Only the newest generation is kept by a prune" — but ONLY on the `status --list` path, NEVER on the prune path.

FIX: make prune non-destructive by default WITHOUT widening `VaultInterface`.
- Add `--dry-run` (report what WOULD be pruned) and require an explicit `--force` when `pruned > 0`.
- On a dry run, do the counting pass but skip the `delete()`.
- Print the generations that WOULD be destroyed, by name, in both modes.
- Emit the generations-destroyed warning on the PRUNE path, not only on `status --list`.
DO NOT implement retention-count (keep last N generations): that needs a NEW `VaultInterface` method, and there are EIGHT implementors (3 in src/ across two packages, 5 test fakes including one ANONYMOUS class). That is Phase 4's coordinated step and is explicitly NOT this task. Report the exact interface signature you would need, so the next step has it.
SCOPE HONESTY, which the repo values: this fixes OVER-deletion. It does not fix UNDER-deletion (the `limit=100` in a `messages.search` substring path is a different defect). Say so in your report rather than implying total coverage.

=== DEFECT 2 — THE LOCK EXPIRES MID-BACKUP, AND A CONCURRENT PRUNE THEN DESTROYS IT ===
`BackupRunner.php:58` — `LOCK_TTL_SECONDS = 14400` (4h), acquired as `SET NX EX` (~:313-318) and released by a Lua compare-and-delete (~:350). `Pruner` ALREADY calls `acquireSetLock()` and skips when held, so the lock mechanism is sound and prune respects it.
The defect is the TTL: a backup's chunks are CONTENT-ADDRESSED and uploaded BEFORE the manifest is written at the end, so mid-flight chunks are ORPHANS BY DEFINITION — not in the previous manifest, therefore not in prune's keep-set, therefore DELETABLE. **The lock is the only thing preventing a concurrent prune from destroying an in-flight backup.** (Corrected arithmetic: `teleframe.backup.chunk_size` defaults to 4 MiB and a backup uploads ONE TELEGRAM MESSAGE PER CHUNK, so a 4 GiB source is 1024 sequential round-trips — at 15s each that is ~4.3h, which EXCEEDS the TTL.)

FIX: a periodic compare-and-refresh, driven from the per-chunk loop, at roughly TTL/3.
🚨 TWO THINGS THAT ARE EASY TO GET WRONG, both of which turn a safety mechanism into a hazard:
  1. The refresh MUST be a single atomic Lua compare-and-refresh — read the token, extend only if it matches. A read-then-write has a window where the lock is lost and stolen.
  2. ⚠️ **THE RETURN VALUE MUST BE CHECKED.** A return of 0 means the lock is demonstrably GONE and someone else holds it — THE RUN MUST ABORT. A refresh loop that ignores its own return value converts a lost lock into a silent double-run. This is the single most important line in the change.
  3. A refresh FAILURE that is not an explicit 0 (a transient Redis blip) should WARN AND CONTINUE, not abort — chunks are content-addressed and the next run re-uploads nothing, so aborting on a blip trades a working backup for a noisy one. Only a proven-lost lock aborts. Explain this trade in a comment; it looks like a bug otherwise.
Also raise the TTL modestly as a floor, and say by how much and why. Do NOT delete the TTL — it is what lets a holder that dies without releasing un-wedge the set, and Pruner depends on that.

=== VERIFY (required) ===
1. `php -l` on each file you touched.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse <files> --level=5 --no-progress` — clean.
3. `timeout -k 5 120 php vendor/bin/phpunit tests/Backup/ --no-coverage` — report counts, and attribute any failure to yourself or another lane.
4. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
5. A /tmp probe (NOT in the repo) proving the refresh is ATOMIC: drive the Lua script against the local Redis with (a) the correct token, (b) a WRONG token, and (c) no key at all. Paste verbatim output showing: correct extends, wrong returns 0 WITHOUT extending, missing returns 0. A refresh that extends on a token mismatch is a lock that anyone can extend — that is the failure this probe exists to catch.
6. Prove the prune gate is not vacuous: show that WITHOUT `--force` and with `pruned > 0`, the run refuses and deletes nothing; then show it proceeds with `--force`. Paste both.

=== REPORT ===
- Every hunk, before/after.
- The verbatim Lua probe output (all three cases).
- The prune-gate before/after demonstration.
- The exact `VaultInterface` method signature the retention step will need, and the eight implementors by file.
- Which tests fail and whether you or another lane caused it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the files I own.

Now I have the full picture. Starting with `BackupRunner` (defect 2 — the lock refresh).

Now the refresh machinery, placed beside the existing lock primitives:

Now defect 1 — the prune gate. First the counting pass in `Pruner`:

Now the console gate:

The gate works. One wording fix — "REFUSED" is wrong for an explicit `--dry-run` request:

Found a real bug in my own gate — the no-flag path printed the wrong refusal wording (`$dryRun` is true for both no-flag and `--dry-run`). Fixing:

Done. Both defects are fixed in the three files I own, and verified.

## 1. Hunks, before → after

### `src/Teleframe/Backup/BackupRunner.php`

**a) TTL raised 14400 → 21600 (4 h → 6 h).** Documented as a *floor*, not a budget: the refresh carries the budget; the TTL only has to survive the gap between refreshes and must stay finite so a holder that dies without releasing still un-wedges the set (Pruner skips a held set, so an infinite TTL = a permanently unprunable set). The raise is modest on purpose — the 4.3 h arithmetic that exposed the defect is fixed by the refresh alone; 6 h only has to cover a slow per-chunk upload and a scheduling hiccup while keeping the crash-wedge window bounded at "cleared by morning" for an overnight cron.

```php
- private const LOCK_TTL_SECONDS = 14400;
+ private const LOCK_TTL_SECONDS = 21600;   // +2 h; see the docblock for the arithmetic
+ private const LOCK_REFRESH_DIVISOR = 3;    // refresh every TTL/3 = 7200 s
```

**b) New atomic refresh script** (compare-and-EXPIRE in one Lua round trip — a read-then-write from PHP would let a stale holder extend the *new* holder's lock):

```php
+ private const REFRESH_SCRIPT = <<<'LUA'
+ if redis.call('GET', KEYS[1]) == ARGV[1] then
+   return redis.call('EXPIRE', KEYS[1], ARGV[2])
+ end
+ return 0
+ LUA;
```

**c) Heartbeat in the per-chunk loop** (`run()`, ~:263):

```php
  foreach (Chunker::split($data, $chunkSize) as $chunk) {
+     if ($lockToken !== null && time() >= $refreshDueAt) {
+         self::refreshLockOrAbort($setId, $lockToken);
+         $refreshDueAt = time() + self::lockRefreshIntervalSeconds();
+     }
      $hash = $chunk['hash'];
```

**d) `refreshSetLock(): array{refreshed, lost, unavailable}`** — the two easy-to-get-wrong points, both handled explicitly:

- **Return value checked.** Only an *explicit* `0`/`'0'` sets `lost=true`; `refreshLockOrAbort()` then throws. phpredis surfaces a transport failure as `false` (not `0`), so `false`/`null`/anything-else is classified `unavailable` — treating `false` as "lost" would abort healthy backups on a network blip.
- **A blip warns and continues**, with the trade written out in the docblock: chunks are content-addressed, so a run that dies mid-way re-uploads nothing; aborting on every transient Redis error trades a *working* backup for a noisy one. The TTL is the backstop — if blips persist past it, the next refresh returns `0` and the run aborts then.

**e) `finally` comment** added: on a lost-lock abort, the compare-and-delete release correctly leaves a re-acquired holder's lock alone.

### `src/Teleframe/Backup/Pruner.php`

Gate belongs in the walk, not the console — otherwise a dry run and a real prune are two different code paths that can disagree.

```php
- public static function pruneReportingLock(VaultInterface $vault, array $keepHashes, ?string $setId = null): array
+ public static function pruneReportingLock(VaultInterface $vault, array $keepHashes, ?string $setId = null, bool $dryRun = false): array

- $vault->delete($name);
+ if (! $dryRun) {
+     $vault->delete($name);
+ }
+ $doomed[] = $name;            // new: names travel out beside stats + lock
```

`stats` keeps its pinned `{scanned, pruned}` shape; `doomed` is a sibling key (same principle as the existing `lock` key). Class docblock now names the two keep-set properties the gate exists to expose (one generation wide; blind to in-flight chunks).

### `src/Laravel/Console/BackupCommand.php`

```php
+ {--dry-run : With `prune`, report what WOULD be pruned and delete nothing (this is also the default)}
+ {--force : With `prune`, actually delete the orphaned chunks — required once the prune reports any}
```

`pruneAction()`: `--force`+`--dry-run` → hard error; otherwise `Pruner::pruneReportingLock($vault, $keepHashes, null, $dryRun)` where **no `--force` *is* the counting pass** (one walk per invocation — no double-walk). Then, in both modes: the doomed chunk **names** are printed (`prune-would-delete` / `prune-deleted`), and the generations-destroyed warning is emitted **on the prune path** (previously `status --list` only). Also added the previously-silent "prune was SKIPPED, a backup holds the lock" verdict.

Three new helpers: `reportDoomedChunks()`, `reportDestroyedGenerations()`, `restorableGenerations()`. The destroyed-generation set is **exact after a real prune** (restorable-before ∧ ¬restorable-after) and honestly qualified on a counting pass: `listManifests()` exposes restorability, not per-generation addresses, so it reports *"up to N … any generation that shares EVERY chunk with the newest survives"* rather than a number it cannot compute.

**A bug I introduced and caught before reporting:** `$dryRun = ! $force` was true for *both* the no-flag and `--dry-run` paths, so the bare `prune` printed "DRY RUN:" instead of "REFUSED:". Fixed with a separate `$explicitDryRun`.

## 2. Lua atomicity probe (`/tmp/lockprobe/lock-refresh-probe.php`, private Redis on :6399, now shut down)

Script read out of the class by reflection, so this is the *shipped* script:

```
LOCK_TTL_SECONDS        = 21600
LOCK_REFRESH_DIVISOR    = 3
refresh interval        = 7200s
REFRESH_SCRIPT (verbatim):
if redis.call('GET', KEYS[1]) == ARGV[1] then
  return redis.call('EXPIRE', KEYS[1], ARGV[2])
end
return 0

== (a) CORRECT token ==
  eval() returned      : 1   (1 = extended)
  TTL before / after   : 30s -> 21600s
  key value unchanged  : true
  VERDICT              : PASS — extended

== (b) WRONG token (someone else holds the lock) ==
  key currently holds  : the-REAL-holder-token
  eval() returned      : 0   (0 = token mismatch)
  TTL before / after   : 30s -> 30s
  key value after      : the-REAL-holder-token
  VERDICT              : PASS — refused, and did NOT extend the other holder's lock

== (c) NO key at all (the lock has already expired) ==
  eval() returned      : 0   (0 = nothing to extend)
  key exists after     : 0 (0 = still absent — a refresh must not CREATE a lock)
  VERDICT              : PASS

== BackupRunner::refreshSetLock() on the same three cases ==
  (a) correct token : {"refreshed":true,"lost":false,"unavailable":false}  ttl 30s -> 21600s
  (b) wrong token   : {"refreshed":false,"lost":true,"unavailable":false}  ttl 30s -> 30s (untouched)
      -> lost=true is the signal run() ABORTS on.
  (c) no key        : {"refreshed":false,"lost":true,"unavailable":false}  key exists: 0
  (d) redis blip    : {"refreshed":false,"lost":false,"unavailable":true}  (lost=false => warns and continues)
```

Case (b) is the failure this probe exists to catch and it passes: a token mismatch returns `0` **and leaves the other holder's TTL untouched**.

## 3. Prune gate, before → after (`/tmp/lockprobe/PruneGateProbeTest.php`, real artisan command through Testbench)

Before: `prune` deleted 2 chunk documents and printed one green line. Now:

```
---- $ php artisan teleframe:backup prune   [no --force]
prune set=default {scanned:7, pruned:2}
prune-would-delete set=default {orphaned_chunks:2}
  orphan chunk 8b7afe4a9d42ea4db865dfd3bd6b6550802713870ef8af0320be918c05dc3c97
  orphan chunk 59bed8892b6b5a9a3771b15a13cc46235aaf693fa6a9d699370ce40adbdf7960
WARNING: prune set=default WOULD destroy up to 1 generation(s) (gen 1) — a prune keeps only the NEWEST generation, ...
REFUSED: prune set=default would DELETE 2 orphaned chunk(s) and cost 1 generation(s) their restorability. Nothing was deleted. Re-run with --force ...
[exit code: 1]
[exit code: 1]  chunks present after: 5
ASSERT: exit code != 0  AND vault inventory byte-identical to before  => the gate is NOT vacuous.

---- $ php artisan teleframe:backup prune --dry-run   [--dry-run]
... same report ...
DRY RUN: prune set=default found 2 orphaned chunk(s) and up to 1 generation(s) at risk. Nothing was deleted. Re-run with --force ...
[exit code: 1]  chunks present after: 5 (unchanged)

---- $ php artisan teleframe:backup prune --force   [--force]
prune set=default {scanned:7, pruned:2}
prune-deleted set=default {orphaned_chunks:2}
  orphan chunk 8b7afe4a9d42ea4db865dfd3bd6b6550802713870ef8af0320be918c05dc3c97
  orphan chunk 59bed8892b6b5a9a3771b15a13cc46235aaf693fa6a9d699370ce40adbdf7960
WARNING: prune set=default DESTROYED 1 generation(s) (gen 1) — a prune keeps only the NEWEST generation, so those generations can no longer be restored.
[exit code: 0]
[exit code: 0]  chunks present after: 3 (was 5)
ASSERT: --force deleted 2 chunk documents.

---- $ php artisan teleframe:backup status --list   [the damage, visible afterwards]
  gen=2 ... restorable=yes missing_chunks=0
  gen=1 ... restorable=NO  missing_chunks=2
WARNING: set=default has 1 generation(s) referencing chunks the vault no longer holds (generation 1) ...
```

Probe result: `OK (1 test, 6 assertions)`.

## 4. The `VaultInterface` method the retention step needs

`listManifests()` returns **counts**, not addresses, so a keep-last-N keep-set cannot be built from it, and `getLatestManifest()` gives one generation only. Retention needs exactly one new method (the union then happens in `Pruner::keepSetFor()`, which already duck-types `wireNamesFor()`, so nothing else on the interface changes):

```php
/**
 * The newest $generations manifest generations and their PLAINTEXT chunk
 * addresses, newest generation first. The retention keep-set is the UNION
 * of these rows' chunk_hashes.
 *
 * @param  int  $generations  raised to at least 1
 * @return list<array{generation: int, created: string, chunk_hashes: list<string>}>
 */
public function listManifestChunkHashes(int $generations = 2): array;
```

Plus (non-interface): a `teleframe.backup.keep_generations` config key — which must be classified in `tests/Config/DeclaredKeyCoverageTest.php` — and a `--keep-generations` option. The eight implementors that must gain the method:

| # | File | Class |
|---|---|---|
| 1 | `src/Teleframe/Backup/InMemoryVault.php:18` | `InMemoryVault` |
| 2 | `src/Teleframe/Backup/TelegramVault.php:43` | `TelegramVault` |
| 3 | `src/Laravel/Store/S3DurableVault.php:112` | `S3DurableVault` |
| 4 | `tests/Backup/PrunerTest.php:180` | `SeedableVault` |
| 5 | `tests/Backup/VerifierTest.php:252` | `SelectiveVault` |
| 6 | `tests/Backup/RestorerTest.php:152` | `CorruptingVault` |
| 7 | `tests/Console/BackupCommandTest.php:310` | `HalfMissingVault` |
| 8 | `tests/Backup/BackupStalenessTest.php:83` | **anonymous** `new class($manifest, $chunks, $entries) implements VaultInterface` |

The five test fakes only need a conformant stub, so a trait (e.g. `HasRetainedManifestChunks` returning the newest row only) would keep that half mechanical; the three `src/` vaults must implement it for real.

## 5. Verification + test failures

- `php -l` on all three files: clean.
- `phpstan --level=5` on all three files: **`[OK] No errors`**.
- `php bin/standalone-smoke.php`: **exit 0** (114 checks).
- `tests/Backup/`: **172 tests, 1043 assertions, 2 failures, 1 skipped**.
- `tests/Console/BackupCommandTest.php` + `BackupDurabilityTest.php`: **28 tests, 79 assertions, 1 failure**.

All three failures are **mine**, and all three are the intended behaviour change, not a regression:

1. `tests/Backup/BackupRunnerTest.php:209` — pins `['NX', 'EX' => 14400]`; the TTL is now `21600`. → literal update.
2. `tests/Backup/BackupStalenessTest.php:268` — `test_prune_warns_on_the_console_when_the_lock_is_unavailable` expects exit `0` from a prune with `pruned:1`; the gate now exits `1`. → add `'--force' => true` to the invocation; the expected output strings are unaffected.
3. `tests/Console/BackupCommandTest.php:229` — `test_prune_gcs_chunks_orphaned_by_a_shrinking_set` expects exit `0` on the `pruned:2` prune. → add `'--force' => true` there (the second prune at `:231` has `pruned:0` and needs nothing).

I did not touch `tests/` (owned by another lane), so these three need the tests lane's one-line each.

## 6. What I did not fix

- **Under-deletion.** Untouched, as scoped. The `limit=100` substring-search path in the `messages.search` inventory is a different defect with a different cause; the gate only fixes over-deletion. That limitation is written into `pruneAction()`'s docblock so it does not get read as total coverage.
- **Retention-count.** Deliberately not implemented (interface widening is Phase 4); signature and the eight implementors are above.
- **Exact destroyed-generation count on a counting pass.** Not computable without per-generation addresses — i.e. without the interface method above. The dry run reports "up to N" and names the shared-chunk exception instead of guessing.
- **Cost note.** The `--force` path now makes up to two extra `listManifests()` calls (before/after) for the destruction report; on `TelegramVault` each is a full channel inventory walk. It is a cron maintenance path and the report is the point of the gate, but it is a real increase and it disappears (or gets cheaper) for free once `listManifests()` carries addresses.
- **Wedge window got longer** (4 h → 6 h) by design; a crashed holder now blocks its set for up to 6 h instead of 4 h. That is the price of the floor raise and is argued in the constant's docblock.

Nothing committed, nothing staged, no other lane's files touched. Probe artifacts are in `/tmp/lockprobe/` (repo-clean); the probe Redis on port 6399 is shut down.
