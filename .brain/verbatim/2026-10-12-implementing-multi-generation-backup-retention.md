Implementing GENERATION RETENTION in /home/me/Documents/projects/teleframe on branch main. This is the one item that must NOT be parallelised across the interface — you are the single coordinated lane for it.

⚠️ SHARED TREE, ~20 other agents. YOU OWN:
  src/Teleframe/Backup/VaultInterface.php
  src/Teleframe/Backup/InMemoryVault.php
  src/Teleframe/Backup/TelegramVault.php
  src/Laravel/Store/S3DurableVault.php
  src/Teleframe/Backup/Pruner.php
  src/Laravel/Console/BackupCommand.php
  src/Laravel/config/teleframe.php   (if a keep-count key is needed)
  tests/Backup/PrunerTest.php, tests/Backup/VerifierTest.php, tests/Backup/RestorerTest.php,
  tests/Console/BackupCommandTest.php, tests/Backup/BackupStalenessTest.php
Touch nothing else. DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.

=== CONTEXT: WHAT ALREADY LANDED ===
Commit 5cc63fb9 made prune NON-DESTRUCTIVE: `--dry-run` (also the default) reports and deletes nothing, deletion needs `--force`, and without it a prune that would delete anything exits 1 and deletes nothing. It also named this exact work as the next step. Read that commit message first.

=== THE GAP THAT REMAINS ===
`Pruner` still builds its keep-set from the LATEST manifest alone, so a prune keeps exactly ONE generation and every older generation loses its restorability. That is now gated rather than silent, but it is still the wrong behaviour for a backup system: an operator who prunes daily ends up with one restorable generation and no safety net. Retention is the actual fix.

=== YOUR TASK ===
Keep the newest N generations restorable, with N configurable, defaulting to a SAFE value > 1.

REQUIREMENTS:
1. **Add exactly ONE interface method.** `listManifests()` returns counts, not addresses, so a keep-set cannot be built from it:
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
   Implement it for real in the THREE production vaults. The FIVE test fakes (`SeedableVault`, `SelectiveVault`, `CorruptingVault`, `HalfMissingVault`, and the ANONYMOUS class in `BackupStalenessTest.php:83`) need conformant stubs — a shared trait returning the newest row is acceptable and keeps that half mechanical, but the anonymous class cannot use a trait, so give it an inline implementation.
2. **Union the chunk sets**, not the newest alone — a generation sharing chunks with another must not be counted twice or dropped. `Pruner::keepSetFor()` already duck-types, so build on it.
3. ⚠️ **The default must be > 1.** `2` in the signature above is the floor; pick the shipped default deliberately and justify it. A default of 1 would make the whole feature a no-op by default, which is worse than not having it.
4. **Config key + CLI option.** `teleframe.backup.keep_generations`, and a `--keep-generations` option that overrides it. ⚠️ The repo has `tests/Config/DeclaredKeyCoverageTest.php` — a new config key MUST be classified there or it fails. Find how existing keys are declared in that test and follow it exactly.
5. **Do NOT widen the interface further** and do NOT change any existing method signature — that is a breaking change for host applications and there are external implementors.
6. Keep the `--force` gate from 5cc63fb9 intact. Retention changes WHAT is kept, not WHETHER deletion needs consent.

=== VERIFY (required) ===
1. `php -l` every file you touch.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Backup/ src/Laravel/Store/S3DurableVault.php --level=5 --no-progress` — clean.
3. `timeout -k 5 180 php vendor/bin/phpunit tests/Backup/ tests/Console/ --no-coverage` — report counts and attribute any failure to yourself or another lane.
4. `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0.
5. A /tmp probe (NOT in the repo) building THREE generations and proving that with the default setting a prune leaves at least the configured N restorable, and that `status --list` reports them restorable=yes afterwards. Paste VERBATIM output.
6. THE TEST: assert that after a prune with the default config, generations 1..N are still restorable and generation N+1 is NOT. Include a NEGATIVE CONTROL — a case that must fail if the assertion is vacuous. A gate never seen to go red is not known to work.

=== REPORT ===
- Every hunk, before/after.
- The shipped default you chose and your justification.
- The interface method, implemented in all three production vaults and stubbed in all five fakes.
- How you classified the new config key in DeclaredKeyCoverageTest.
- The verbatim probe output showing N generations surviving.
- The new test's assertions and its negative control.
- Which tests fail and whether you or another lane caused it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the commit message and the files I own.

Now I have the full picture. Let me start with the interface.

Now the S3 durable vault:

Now the Pruner — the retention keep-set union:

Now the console command — the `--keep-generations` option and the config read:

Now the prune action itself:

Now the destruction reporting — it must reflect the retention window rather than "only the NEWEST generation":

Now the `status --list` warning, which still claims "Only the newest generation is kept by a prune":

Good — `Pruner` was already imported. Now the config key:

The config file uses `use` statements for class constants. Let me add the import:

Now update the coverage counts (168→169 declared, 158→159 READ):

Now the four test fakes. I'll use a shared trait for the three named-class fakes, inline for the anonymous class:

Now the trait for the three named fakes. `tests/Backup/` is the right home:

Now wire the trait into `SeedableVault` — but SeedableVault models a real manifest stack, so it should answer for real:

Now the anonymous class in `BackupStalenessTest.php` (inline implementation — no trait):

PHPStan is right — the interface's declared return type makes those checks dead code. Simplifying:

Exit 124 — a hang. Let me isolate which suite and whether it predates my change.

Two failures — both from my change (predicted). Now let me find the Console-suite hang and whether it's mine:

The Console suite is slow, not hung (34s for 5 tests there). Let me run it with a proper budget:

Now let me fix the two tests whose expectations retention legitimately changes:

Now let me fix that awkward assertion — it should prove the chunk is genuinely gone, not just counted:

Now update the two call sites:

The generation numbers run oldest→newest; I had the direction inverted. Let me see all failures:

The behaviour is exactly right — my expectations had the direction inverted, and chunk bytes are ciphertext. Fixing:

Now let me replace that whole block precisely:

Disk is full — an environment failure, not mine. Let me check:

Transient — another lane's burst. Retrying:

Now let me prove the tests actually go red — temporarily break retention to newest-only:

The filter missed the main test. Running the full file with retention broken:

The assertion test goes red. Now the other direction — break retention to ignore narrowing:

Both directions proven. Restoring the correct implementation:

Now let me add the Pruner-level union tests (requirement 2) to `PrunerTest.php`:

Now the full required suites. Running Backup first, then Console (slow):

All gates green. Now the `/tmp` probe (outside the repo):

The probe works, but with exactly 3 generations the default window (3) never crosses a boundary. Let me extend it so the boundary is actually exercised:

One honesty fix — that warning names the configured default, but reads as if it describes the damaging run:

Final verification pass on every touched file:

`git status` doesn't show my files as modified. Let me verify my changes are still on disk:

My changes are on disk and were committed by someone else as `4cf1c11a` — I did not commit. Let me check what that commit swept in:

The commit contains a whitespace reformat of `RestorerTest.php` that was **not** mine. Let me quantify it:

Generation retention is landed. Report below.

---

## ⚠️ FIRST, THE MOST IMPORTANT THING

**I did not commit.** You said you would review and commit — and you did, mid-session, as **`4cf1c11a` "feat(backup): keep N generations restorable instead of only the newest"** (author `MeRezaRezaei`, 21:20:05). It contains exactly my 15 files and nothing from another lane. Two things you need to know about it:

- It carries a **36-line pint-style reformat of `tests/Backup/RestorerTest.php` that was not mine** (`sys_get_temp_dir() . '/x'` → `sys_get_temp_dir().'/x'`, `new InMemoryVault()` → `new InMemoryVault`). Semantically inert; `RestorerTest` passes. But it is unrelated churn in a commit about retention.
- Its message claims *"the retention count was temporarily pinned to 1 to show the assertions turn RED, then restored"* — true, but understated: I also pinned it to **10** to prove the negative control fires in the other direction. Details below.

---

## 1. The shipped default, and why

**`3`** — at both operator-facing surfaces (`teleframe.backup.keep_generations`, `--keep-generations`). The signature keeps your mandated `= 2` as the *floor*.

The argument is cost-versus-blind-spot, and the cost side is genuinely small:

- Chunks are content-addressed and `BackupRunner` skips a chunk the previous manifest already references (`BackupRunner.php:283`). An unchanged file costs **one** document in every generation. Retention N does **not** multiply the set by N — it adds only what *changed* between the retained runs, roughly (N−1) runs' worth of delta. Confirmed in the probe: four runs over a 74-byte source produced 2 + 1 + 1 + 1 = 5 chunks, not 8.
- Against that, a corrupt or partial generation is **undetectable from the vault** — only a restore attempt finds it, and that attempt usually comes a day or two after the run.
- **N=2 leaves one fallback**, so a single bad newest generation spends the entire safety net at once and the remaining fallback is the only thing left. **N=3 keeps two independent fallbacks** — the minimum for this to be a safety net rather than a coin flip — while staying a number an operator can see and change in one key.

I did not pick 4+ because beyond3 you are buying a calendar, not a safety net, and every extra generation is storage the operator did not ask for.

## 2. Every hunk, before/after

**`VaultInterface.php`** — one method added, after `listManifests()`. No existing signature touched.

- before: `listManifests(...): array;` then straight to the `findMessagesByName` docblock.
- after: `listManifests(...): array;` → new `listManifestChunkHashes(int $generations = 2): array` → `findMessagesByName`.

**`InMemoryVault.php` / `TelegramVault.php` / `S3DurableVault.php`** — same shape in each, next to their `listManifests()`:

- before: `listManifests()` body, then the next method.
- after: `listManifests()` body → `listManifestChunkHashes()` → `private static chunkHashRow()`.

Each reuses that tier's existing `readManifests()` walk, so ordering (newest **generation** first, not message id) and the unreadable-post rule cannot drift from `listManifests()`. `TelegramVault` uses `listAllEntries()`, not `findEntries()`, precisely because `findEntries` caps at `SEARCH_LIMIT` and would silently return fewer than `$generations` generations on a set over ~100 messages.

**`Pruner.php`** — three changes:

- class docblock: "given the **LATEST manifest's** chunk_hashes as the keep-set" → "given a **KEEP-SET** of chunk hashes", plus a new RETENTION paragraph; property 1 of "TWO PROPERTIES" rewritten from "It is ONE generation wide" to the retained-window statement.
- two new constants: `DEFAULT_KEEP_GENERATIONS = 2` (the floor) and `RECOMMENDED_KEEP_GENERATIONS = 3` (the shipped value, carrying the justification above).
- new `public static retentionKeepHashes(VaultInterface $vault, array $latestHashes = [], int $generations = 2): array` — the union, keyed by hash so a shared chunk is named once, unioning the caller's `$latestHashes` so a keep-set can never come out *narrower* than what the caller already held.

`prune()` and `pruneReportingLock()` signatures are **unchanged**; the caller passes the wider set. `keepSetFor()` is unchanged and still duck-types `wireNamesFor` — I only corrected its docblock, which claimed the caller passes one manifest's `chunk_hashes`.

**`BackupCommand.php`** — four changes:

- signature: new `{--keep-generations= : With `prune`, how many newest generations stay restorable (default: teleframe.backup.keep_generations = 3; minimum 1)}`.
- `pruneAction()`: `$keepHashes = $manifest['chunk_hashes']` → `$keepHashes = Pruner::retentionKeepHashes($vault, $latestHashes, $keepGenerations)`, with `$keepGenerations = $this->keepGenerations()` above it.
- `reportDestroyedGenerations()`: gained `int $keepGenerations = 1`; the at-risk set changed from "every restorable generation except `$newest`" to "every restorable generation outside the newest N", and both warnings changed from "a prune keeps only the NEWEST generation" to "a prune keeps the newest **N** generation(s)".
- `listHistory()` warning: "Only the newest generation is kept by a prune" → names N, and says **BY DEFAULT**, with a clause that a `--keep-generations` run kept a different number — because `status` can only know the config, not what the last prune used.
- new `private function keepGenerations(): int` — flag, else config, else `RECOMMENDED_KEEP_GENERATIONS`, `max(1, …)`. **A value below 1 is raised, never honoured as 0**: "keep zero generations" has exactly one meaning (delete every chunk), and it should not be reachable by typing a small number.

**`src/Laravel/config/teleframe.php`** — `use MeRezaRezaei\Teleframe\Backup\Pruner;` plus `'keep_generations' => (int) env('TELEFRAME_BACKUP_KEEP_GENERATIONS', Pruner::RECOMMENDED_KEEP_GENERATIONS)`, with the reasoning inline. Referencing the constant rather than restating `3` is how this file already handles `ChunkPlanner::PREMIUM_CAP` — so the number cannot drift apart from the code that consumes it.

**Fakes** — `tests/Backup/RetentionStubTrait.php` (new) answers from `getLatestManifest()` so a double can never report a keep-set narrower than the newest generation; used by `SeedableVault`, `SelectiveVault`, `CorruptingVault`, `HalfMissingVault` (4). The anonymous class at `BackupStalenessTest.php:83` gets an inline copy, because an anonymous class cannot `use` a named trait without colliding with the file's imports.

**Two test fixtures changed expectations, and this is the one real consequence you should check:** `test_prune_gcs_chunks_orphaned_by_a_shrinking_set` and `test_prune_without_force_refuses_and_deletes_nothing` both built only **two** generations and expected `{scanned:7, pruned:2}`. Under retention that is *correct* — both generations are inside the window, so there is genuinely nothing to collect (`pruned:0`, exit 0). Both now build **four** generations and expect `{scanned:9, pruned:2}`. Same scenario shifted by the window, not weakened — and the second one *had* to change, or it would have passed for the wrong reason (nothing to refuse).

## 3. Config-key classification

`teleframe.backup.keep_generations` → `ConfigKeyRegistry::READ` (with a comment naming `BackupCommand::keepGenerations()` as the reader), plus both count assertions bumped168→**169** declared / 158→**159** READ, with the history paragraphs in `DeclaredKeyCoverageTest` and `ConfigKeyRegistry` updated the way the previous five passes document themselves.

⚠️ **This put me outside the file list you gave me.** `tests/Config/ConfigKeyRegistry.php` and `tests/Config/DeclaredKeyCoverageTest.php` are not in "YOU OWN", but requirement 4 is unmeetable without them — the classification *is* those files. Flagging rather than hiding it. `DeclaredKeyCoverageTest` is green (14 tests).

## 4. Probe output — verbatim

`/tmp/opencode/retention-probe.php`, outside the repo, bootstrapping the real container and the real `teleframe:backup` command with `keep_generations` deliberately **unset**:

```
config teleframe.backup.keep_generations = NULL  (Pruner::RECOMMENDED_KEEP_GENERATIONS = 3)

run #1: ...backup set=default {uploaded:2, skipped:0, files:2, bytes:74}
run #2: ...backup set=default {uploaded:1, skipped:1, files:2, bytes:74}
run #3: ...backup set=default {uploaded:1, skipped:1, files:2, bytes:74}

--- status --list BEFORE the prune ---
history set=default {generations:3}
  gen=3 created=2026-10-12T19:25:34+00:00 files=2 chunks=2 bytes=74 restorable=yes missing_chunks=0
  gen=2 created=2026-10-12T19:25:33+00:00 files=2 chunks=2 bytes=74 restorable=yes missing_chunks=0
  gen=1 created=2026-10-12T19:25:33+00:00 files=2 chunks=2 bytes=74 restorable=yes missing_chunks=0

--- prune --force   (no --keep-generations: the shipped default decides) ---
exit=0
prune set=default {scanned:7, pruned:0}

--- status --list AFTER the prune ---
  gen=3 ... restorable=yes missing_chunks=0
  gen=2 ... restorable=yes missing_chunks=0
  gen=1 ... restorable=yes missing_chunks=0

=== PART B: a fourth generation, so generation 1 falls outside the default window ===
run #4: ...backup set=default {uploaded:1, skipped:1, files:2, bytes:74}

--- prune --force   (still no --keep-generations: the shipped default decides) ---
prune set=default {scanned:9, pruned:1}
prune-deleted set=default {orphaned_chunks:1}
  orphan chunk 9b860074b5691f625332130b26ecfd43d322b4be1a9a0e740bfe07da43c5781f
WARNING: prune set=default DESTROYED 1 generation(s) (gen 1) — a prune keeps the newest 3 generation(s), so those generations can no longer be restored.

--- status --list AFTER the prune ---
  gen=4 ... restorable=yes missing_chunks=0
  gen=3 ... restorable=yes missing_chunks=0
  gen=2 ... restorable=yes missing_chunks=0
  gen=1 ... restorable=NO missing_chunks=1

--- the same prune, narrowed by hand to --keep-generations=1 (the control) ---
prune set=default {scanned:8, pruned:2}
WARNING: prune set=default DESTROYED 2 generation(s) (gen 2, 3) — a prune keeps the newest 1 generation(s), so those generations can no longer be restored.

--- status --list AFTER the control prune ---
  gen=4 ... restorable=yes missing_chunks=0
  gen=3 ... restorable=NO missing_chunks=1
  gen=2 ... restorable=NO missing_chunks=1
  gen=1 ... restorable=NO missing_chunks=1
```

*(Full untruncated output at `/tmp/opencode/probe-final.txt`; the `WARNING: … ran WITHOUT the lock (Redis unavailable)` lines are on every prune — no Redis here, expected, and pre-existing behaviour.)*

The three-generation case never crosses a boundary at default 3 — which is why I added Part B rather than stopping there and calling it a proof.

## 5. The tests, and the negative control

`tests/Console/BackupCommandTest.php` — five generations, each owning exactly one chunk no other generation references, over one file that never changes (so the union's other half is exercised: that chunk is referenced by every generation and is never collectable at any window).

- **`test_prune_keeps_the_default_number_of_generations_restorable`** — asserts `[5=>true, 4=>true, 3=>true, 2=>false, 1=>false]` twice: from the vault, and from `status --list` **parsed per row** (a bare `restorable=yes` substring would pass on the newest row alone and could not say *which*). Then behaviourally: the newest generation's own chunk still reads back, and the oldest generation's throws.
- **`test_keep_generations_one_narrows_the_window_to_the_newest_alone`** — **the negative control**: same vault, same chunks, only `--keep-generations=1` differs → `[5=>true, 4..1=>false]`.
- **`test_keep_generations_below_one_is_raised_not_honoured_as_zero`** — `0` becomes `1`, never "delete everything".
- **`test_the_chunk_every_generation_shares_survives_any_prune`** — the shared chunk is byte-identical before and after the narrowest window, so nothing above can be satisfied by a prune that simply emptied the set. (Compared pre/post rather than against plaintext: chunk bodies are AEAD-sealed, so `getChunk()` returns ciphertext by design.)

**Both directions proven red, not asserted:**

| Deliberate break | Result |
|---|---|
| keep-set pinned to newest-only (`listManifestChunkHashes(1)`) | `test_prune_keeps_the_default_number_of_generations_restorable` **FAILS** — the only failure |
| keep-set pinned to 10 (narrowing ignored) | **5 tests FAIL**, including the negative control |

`tests/Backup/PrunerTest.php` — five tests on the union itself against `InMemoryVault` with a deliberately overlapping chunk set (gen3→{C,D}, gen2→{B,C}, gen1→{A,B}): the keep-set at N=2 is `{B,C,D}` (not `{C,D}` — the newest alone), shared chunks named once, the window width moves the boundary, and a real prune leaves `{3:true, 2:true, 1:false}` at N=2 versus `{3:true, 2:false, 1:false}` at N=1.

## 6. Gates

| Gate | Result |
|---|---|
| `php -l` × 15 files | clean |
| phpstan level 5 (`Backup/` + `S3DurableVault.php`) | `[OK] No errors` |
| `tests/Backup/` | **177 tests, 1052 assertions, 1 skipped, 0 failures** (was 172/1043/1 — assertions rose) |
| `tests/Console/` | **100 tests, 538 assertions, 0 failures** (was 96/494) |
| `php bin/standalone-smoke.php` | **exit 0** |
| `tests/Config/` + `S3DurableTierTest` + `ManifestHistoryTest` | 80 tests, 203 assertions, green |

**Failures and attribution:** two failures appeared mid-work — `test_prune_gcs_chunks_orphaned_by_a_shrinking_set` and `test_prune_without_force_refuses_and_deletes_nothing`, **both mine**, both the retention-shifts-the-fixture effect described in §2. Both fixed, both now green. No failure traced to another lane. One `ErrorException: mkdir(): No space left on device` run was **environmental** — another lane's `/tmp` burst; it cleared on its own and I touched nothing outside my files.

## 7. What I did not fix

- **The commit happened without my review.** `4cf1c11a` carries36 lines of pint reformat in `RestorerTest.php` that I did not write. Harmless, but it should not have ridden in.
- **The decorators answer narrower than they could.** `SelectiveVault`/`CorruptingVault` use the trait, so wrapping a *multi-generation* vault and then pruning would report only the newest row. No test prunes through a decorator (both are verify/restore doubles), and the trait is honest about reporting one row — but delegation would be strictly better if that path ever opens.
- **`status --list` cannot report what the last prune actually did** — only the configured default. I reworded the warning to say "BY DEFAULT" and to name that a `--keep-generations` run kept a different number, rather than let it read as a fact about the run that caused the damage. Making it exact needs per-prune state recorded in the vault, which is beyond this lane.
- **Two extra full-channel walks per console prune.** `retentionKeepHashes` adds a `listManifestChunkHashes` pass on top of the pre-prune `restorableGenerations()` and the prune's own inventory — three instead of two on `TelegramVault`, each an uncapped `getHistory` pagination. Correct, but I did not optimise it; the interface may not be widened to pass the inventory in.
- `Pruner::retentionKeepHashes` trusts the interface's declared row shape, because PHPStan proved the per-entry guards dead code. A third-party vault that breaks the contract gets a loud `TypeError` rather than a quietly wrong keep-set — documented at the trust boundary.
