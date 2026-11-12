You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: let an operator SEE their backup history. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a large amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
HEAD is `f5a1db08`. Two commits landed just before you: `b0d05c53` (Redis/RabbitMQ/Temporal first-release fixes) and `f5a1db08` (honesty pass — notify target/idempotency, backup staleness, doctor honesty, docs). GitLab pipeline #320 is running against `f5a1db08`. phpstan level 5 is CLEAN, standalone-smoke exit 0 (113 checks).

=== THE GAP, stated by the operator ===
The operator deploying a LARGE application against this package said, verbatim in intent: "checking backups ... needs to work for our first work". Backup staleness is now detected (`teleframe:backup status` fails when the newest manifest is older than `teleframe.backup.max_age_hours`), but there is NO WAY TO SEE THE BACKUP HISTORY. `src/Teleframe/Backup/VaultInterface.php:57` exposes only `getLatestManifest()`. So an operator cannot answer:
- how many backup generations exist?
- how old is the OLDEST one?
- which generation is which, and how large was each?
- is generation N actually restorable, or does it reference chunks a later prune deleted?

That last question is the dangerous one, and right now it is unanswerable.

=== WHAT TO BUILD ===
A manifest listing, minimal and honest:

    VaultInterface::listManifests(int $limit = 10): array

returning `list<array{generation:int, created:string, files:int, chunks:int, bytes:int}>` — NEWEST FIRST, and never more than `$limit` entries. Then make `getLatestManifest()` a one-line wrapper over it so there is exactly ONE place that reads manifests off the wire.

Implementation notes you must verify against the real code, not assume:
- `TelegramVault` must walk its message list (it already has a `listAllEntries()` around `TelegramVault.php:442`), filter the manifest-prefixed messages (the manifest key prefix is used at `BackupRunner.php:204-207` — read the real constant/prefix, do NOT hardcode a guess), and for each one: base64-decode and AEAD-decrypt it with the vault key, using the SAME decrypt path the existing read uses (`TelegramVault.php:358` is a reference — READ it and reuse it; a second decrypt implementation is a bug waiting to happen).
- Order by the SEALED `generation` field, NOT by message id. Say so in a comment: message order is not generation order.
- `InMemoryVault` must expose its message stack too (it walks it privately today, around `InMemoryVault.php:97`).
- ROLLBACK SAFETY, which is the subtle one: a manifest whose `generation` is LOWER than a later one must not be presented as if it were newer. If a manifest fails to decrypt or parse, it must be SKIPPED and REPORTED, never silently dropped and never guessed at. Decide how a corrupt manifest surfaces and state your decision.

=== ALSO IN SCOPE (small, do these) ===
1. `teleframe:backup status` gains a `--list` flag that prints the history: generation, created, files, chunks, bytes, one line each, plus a header and a total. Reuse the existing output style of that command exactly — read it first.
2. A generation is only worth listing if it is RESTORABLE. If a manifest references chunks that a prune has since deleted, that is the single most valuable thing this feature can surface. Check whether the manifest carries enough information to tell (read what `BackupRunner` writes into it) and, if it does, flag such a generation. If it does NOT carry enough, say so plainly in your report rather than guessing.

=== YOUR FILES ===
You own: `src/Teleframe/Backup/VaultInterface.php`, `src/Teleframe/Backup/TelegramVault.php`, `src/Teleframe/Backup/InMemoryVault.php`, `src/Teleframe/Backup/BackupRunner.php`, `src/Laravel/Console/BackupCommand.php`, and any test double implementing `VaultInterface` that you MUST update to satisfy the widened interface.

NOT YOURS: `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/Console/DoctorCommand.php`, every other console command, `src/Laravel/config/**`, `src/Teleframe/Store/**`, `src/Teleframe/Notify/**`, `src/Teleframe/Bus/**`, `src/Core/**`, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, `tests/Config/**`, and every existing test file except a Vault double you must widen. You may create ONE new test file: `tests/Backup/ManifestHistoryTest.php`.

=== A GATE YOU MUST NOT BREAK ===
`tests/Config/DeclaredKeyCoverageTest.php` fails if a config key is declared without classification, and pins exact counts (`assertCount(161, declaredKeys())`, `assertCount(151, READ)`). Prefer adding NO config key — if you think you need one (e.g. a list limit), report the exact registry change and new counts needed instead of guessing.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Backup/ManifestHistoryTest.php` proves, with `InMemoryVault` and NO network: (a) three generations list newest-first with the correct generation/created/files/chunks/bytes; (b) `$limit` is respected; (c) `getLatestManifest()` still returns the newest and now agrees with `listManifests()[0]`; (d) a manifest that fails to decrypt is SKIPPED and REPORTED, not silently dropped; (e) `--list` prints one line per generation with a header. Also assert that ordering is by generation, not by insertion order — construct a case where the two differ and prove the output uses generation.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Backup/ tests/Console/BackupCommandTest.php tests/Config/` green — report the FULL summary lines. If an EXISTING test fails because of a widened interface, that is expected: FIX the double, do not weaken the test, and say which.
5. FALSIFICATION, which is the point: for `listManifests()` ordering, for the `$limit` bound, and for the undecryptable-manifest case, demonstrate your assertion FAILS when the behaviour regresses. Revert your own edit temporarily, run, observe, restore EXACTLY (verify with `git diff --stat`). Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. `tests/Backup/` has a live-gated test (`LiveVaultSmokeTest`); never enable it and never require credentials.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` MAY use regex.
- Session strings and API credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green. A red test honestly reporting an unfixed bug is BETTER than a green test that proves nothing.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. The real manifest prefix/key and decrypt path you reused, as file:line. 2. FIXED / PARTIAL / BLOCKED with file:line. 3. Your decision on undecryptable manifests. 4. Whether a manifest carries enough information to detect prune-deleted chunks — and if not, exactly what field is missing. 5. Your `--list` output shape (paste a real example). 6. phpstan result. 7. Test result lines. 8. Falsification evidence. No praise, no narrative.

I'll start by reading the real code.

Now the implementation. Starting with the interface.

Now `TelegramVault`.

Now `InMemoryVault`.

Need the marker constant on the fake.

Now widen the four test doubles.

Now the `--list` flag on the command.

A concurrent agent is mid-flight in the shared tree (config + provider + ConfigKeyRegistry are dirty, not mine). Isolating my scope:

Now the new test file.

Green. Now phpstan and the full scoped suite.

Now falsification. Backing up copies, mutating, observing, restoring.

**FIXED.** Backup history is visible.

**1. Reused paths** — manifest marker `TBMANIFEST1:` = `TelegramVault::MANIFEST_MARKER` (`src/Teleframe/Backup/TelegramVault.php:47`); no prefix guess, `InMemoryVault::MANIFEST_MARKER` aliases it (`InMemoryVault.php:21`). Decrypt path reused verbatim: `openManifest()` (`TelegramVault.php:499`) — strict base64 → `VaultCrypto::decryptChunk($this->manifestKey(), …)` → `json_decode`. There is now exactly ONE reader off the wire, `readManifests()` (`TelegramVault.php:377`); `getLatestManifest()` (`:289`) and `listManifests()` (`:328`) are both thin wrappers over it, and it keeps the tripwire + `wireChunkMap` for the former. `InMemoryVault` mirrors it at `InMemoryVault.php:107/132/170`. `BackupRunner.php` needed no change.

**2. Ordering** — `usort` by sealed `generation`, tie-broken on newest post, with a comment stating message order is not generation order (`TelegramVault.php:377-430`). `listManifests()` uses the UNCAPPED `listAllEntries()` walk, not the 100-capped search, so a >100-message set cannot report a hole-ridden history. Same walk builds the present-name set (one pagination, not one per generation).

**3. Undecryptable manifests — decision: skip + REPORT, never drop, never guess.** An unreadable post is omitted from the history and its message id is returned through a by-ref `?array &$unreadableIds`; `status --list` prints `WARNING: … could not be read (message ids 1,7)`. One exception, deliberately kept: the NEWEST manifest post fails loud (it *is* the current state — promoting an older generation to "latest" would be a lie). This preserves all three pre-existing loud-failure tests unchanged.

**4. Prune detection — YES, the manifest carries enough.** `BackupRunner.php:222-223` writes `chunk_hashes` (plaintext addresses) **and** `wire_chunks` (the ciphertext→plaintext book). So restorability is a hard assertion: every referenced wire name must still be a vault document. Each row carries `restorable` (bool) + `missing_chunks` (int); `status --list` also emits a `CANNOT be restored` warning naming the generations. Honest limit: this is a name-presence check, not content integrity — `verify` remains the integrity check.

**5. `--list` output** (asserted verbatim, test passes):
```
history set=default {generations:3}
  gen=7 created=2026-09-27T03:00:00+00:00 files=3 chunks=3 bytes=300 restorable=yes missing_chunks=0
  gen=5 created=2026-09-26T02:00:00+00:00 files=2 chunks=2 bytes=200 restorable=yes missing_chunks=0
  gen=2 created=2026-09-25T01:00:00+00:00 files=1 chunks=1 bytes=100 restorable=yes missing_chunks=0
history-total set=default {generations:3, files:6, chunks:6, bytes:600, oldest_generation:2, oldest_created:2026-09-25T01:00:00+00:00}
status set=default {files:3, bytes:300, chunks:3, created:…, age_hours:0, max_age_hours:24}
```
Truncation past 10 rows warns. **No config key added** — `HISTORY_ROWS = 10` is a private literal (`BackupCommand.php:57`); the 161/151 gate is untouched.

**6. phpstan** — `[OK] No errors` (2 `parameterByRef.unusedType` errors found and fixed with `@param-out`, not suppressed).

**7. Tests** — `timeout -k 5 300 vendor/bin/phpunit tests/Backup/ tests/Console/BackupCommandTest.php tests/Config/`:
```
OK, but some tests were skipped!
Tests: 243, Assertions: 1210, Skipped: 1.
```
The skip is the pre-existing live-gated `LiveVaultSmokeTest`; never enabled. `tests/Config/` is green (52/52) — the `teleframe.backup.scheduled` failure I hit mid-run was a concurrent agent's in-flight config edit, not mine. Doubles widened (no assertion weakened): `PrunerTest::SeedableVault`, `BackupStalenessTest` anon class, `VerifierTest::SelectiveVault`, `RestorerTest::CorruptingVault`, `BackupCommandTest::HalfMissingVault`. No existing test failed.

**8. Falsification** (mutated `InMemoryVault.php`, ran, restored from a copy, `git diff --stat` confirms only my intended files):
- ordering → message-id sort: `test_ordering_is_by_generation_and_not_by_insertion_order` FAILED; `get_latest_manifest_agrees…` "Failed asserting that 5 is identical to 7".
- `$limit` → `if (false) break`: "Failed asserting that actual size 3 matches expected size 2".
- undecryptable → `continue` without collecting the id: `test_an_undecryptable_manifest_is_skipped_and_reported_not_silently_dropped` "Failed asserting that actual size 0 matches expected size 1".
Restored → `OK (13 tests, 50 assertions)`.
