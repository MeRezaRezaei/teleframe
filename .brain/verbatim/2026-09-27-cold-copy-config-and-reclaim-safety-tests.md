Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; the pipeline is created automatically; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, and SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: prove the cold-copy posture is reachable END TO END from config, and that reclaim can never delete a file whose durability is unproven
You own EXACTLY: `tests/Store/` — NEW test files with NEW names only (do NOT edit `SdkTemporalScheduleClientTest.php`, `SchedulePublisherDescriptionTest.php`, `ColdCopy*.php`, `StoreService*Test.php` or any other existing file there), plus `src/Laravel/config/teleframe.php` ONLY if a key is genuinely missing.
DO NOT touch `src/Teleframe/Store/` (another agent is in `Store/Schedules/`; the rest of Store is settled and reviewed — read it, do not edit it), `src/Laravel/Providers/`, `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/Console/`, `src/Teleframe/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## Context
`f5628079` shipped `ReferencePolicy::coldRemoteAuthoritative()` and 35 tests. `ab1961bc` then wired `teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` through `ReferencePolicy::fromString()` into the `StoreService` constructor, so a host can select the posture from config. The agent that did the wiring reported, honestly, that it could only test the pieces — the wiring itself was proven by 11 injected faults, not by a test that boots a provider, reads config, and reaches a store.

## The two things to prove
1. **Reachable end to end from config.** A test that starts from a config value and ends at the cold behaviour: config → provider → `StoreService` → a read served with no local index row and no local file. If the provider path cannot be exercised without a container, say so and get as close as the repo's existing fakes allow — `tests/Laravel/` has the pattern. The gap being closed is "the posture exists and is wired but nothing proves the two halves meet".
2. **Reclaim can never delete a file whose durability is unproven.** This is the security-critical half and it deserves the harder look. `reclaimLocal()` is supposed to prove durability from the REMOTE document before deleting anything local. Attack it:
   - What if the remote tier answers but the manifest is a FOREIGN one (someone else's channel)? The wiring agent recorded that a local truth row wins a read *because a chat message is attacker-writable* — is that still true for the reclaim path, or can a foreign manifest induce a delete?
   - What if durability is proven for a DIFFERENT hash than the local file being deleted?
   - What if the remote proves durability, then the local file is replaced between proof and delete (TOCTOU)?
   - What if the remote is reachable but STALE — it proves a version that no longer matches?
   - What if the hash the reclaim path trusts is attacker-supplied rather than derived from the manifest?
   For each: does it fail CLOSED (refuse, delete nothing) or fail OPEN (delete something unproven)? **A fail-open here deletes a host's data, so every one of these must fail closed, and each needs a test that would fail if it did not.**

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Store/ tests/Laravel/` green (focused, allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Laravel/config/` → `[OK] No errors` (or state the path is outside phpstan's configured `paths`).
4. **Falsify every security case you find**: for each reclaim scenario, break the guard and confirm your test FAILS, then restore. Report the counts. A guard you have not watched fail is a guess.
5. If you find a fail-open case, fix it in `src/Teleframe/Store/` ONLY IF the fix is confined to the reclaim/durability path and touches no file another agent owns — otherwise report it precisely with file:line and let the next cycle take it. Say which you did.

## Non-negotiables
- Never widen an attack surface: a reclaimed local file must not become readable by anything that could not read it before, and no existing hash/manifest trust check may be relaxed.
- `retain-local` stays the shipped default. Do not relitigate that ruling; it is recorded with its rationale.
- No live Telegram run exists in this repo. Every test is against fakes. Say so in the limits rather than implying otherwise.

Report concisely: what the end-to-end test reaches (and what it cannot), the per-scenario fail-closed verdicts with evidence, the falsification counts, anything you fixed vs reported, and the honest limits.

I'll start by reading AGENTS.md and the relevant source files.

Now I have the picture. Writing the end-to-end config→provider test first.

The provider-built service reads `account_id` from config (0), so it keys the index under a different account than my seed. Fixing the fixture to configure it.

End-to-end wiring is proven. Now the security half — attacking the reclaim/durability path.

Confirmed one fail-open already. Let me probe the rest systematically.

Confirmed several probes. Two more checks before writing the suite.

All five scenarios probed. Now the security suite.

All 15 green. Now the falsification pass — break each guard, watch the test go red, restore.

Four mutations reported GREEN with no summary line — that's a broken run, not a pass. Debugging.

Anchor collided (two `if ($fetched === null)`). Redoing with unique anchors and full output on anomaly.

PHPUnit normalizes `LIMIT` → `limi_t` in test names, so my filter missed. Re-running with the normalized names.

Falsification complete. Updating the one docblock whose claim the evidence contradicted.

Done. Two new files, no `src/` edits, nothing committed or pushed.

## 1. End-to-end reachability — `tests/Store/ColdCopyConfigWiringTest.php` (7 tests)

Starts at the value an operator sets and walks shipped links only: `Tests\Schema\TestCase` (Testbench) boots the real `TeleframeServiceProvider`; **`TstoreCommand::SERVICE_KEY` is deliberately left unbound**, so the service under test is the one the provider's own closure builds — the only place `ReferencePolicy::fromString()` is called in the package. Bind that key and the file would assert nothing, which is the gap it closes.

- env `TELEFRAME_REFERENCE_POLICY` → the merged config file's `tstore.reference_policy` key
- config → `referencePolicy()` = `cold-remote-authoritative`, `trustsRemote`, `PROOF_REMOTE_DOCUMENT`
- a **typo refuses loudly by name at resolve time** (`InvalidArgumentException`, never a silent fall back to retain-local)
- a read served with **no local index row and no local file anywhere** (`$index` is empty, the temp file is unlinked first) returns the exact bytes; `exists()` agrees
- the **default config really unlinks nothing**, then the opt-in config value (no policy argument) **really unlinks a real temp file** and re-publishes by hash with `uploadPartCalls === 0`

**Cannot reach:** the provider's own `CHANNEL_FACTORY_KEY`, which needs a live `UserAccountScope` (session, network, account). Only that one port is faked. Also found and fixed inside the fixture: the provider hands the ctor `teleframe.tstore.account_id`; left at `0` the container service indexes under a different account than the assertions read — a green test for the wrong reason. No config key was missing, so `src/Laravel/config/teleframe.php` is untouched.

## 2. Reclaim attacks — `tests/Store/ReclaimDurabilityAttackTest.php` (15 tests)

Root cause, stated once: **the proof is reference-shaped, not content-shaped.** `content_sha256` is *written* as `null` at `StoreService.php:447` and `:690` and **never read anywhere in the class**. The proof is `file_reference` non-empty + `doc_id > 0` (`:607-621`) — "document 777 is addressable", not "these bytes are document 777".

| scenario | verdict | evidence |
|---|---|---|
| Foreign **manifest** | **FAIL CLOSED** | reclaim never reads manifests; a planted `TFSTORE1:` message carries no document → throws, deleter unreachable, file on disk |
| Document that **cannot address Telegram** (`access_hash` 0 / empty ref / `doc_id` 0) | **FAIL CLOSED** | `TelegramTier::mediaFor` `:117-125` refuses → "only copy" throw |
| No proof / empty ref / bad `doc_id` / dry run / no deleter / deleter says "still there" | **FAIL CLOSED** ×6 | each asserts bytes on disk |
| **Different hash** than the file deleted | **FAIL OPEN** | row declares a sha256, local file holds unrelated bytes, delete proceeds — no hash in the proof |
| **Stale remote** | **FAIL OPEN** | `StoreService.php:588-591`: `findMedia()` short-circuits `remoteMediaRow()`. After one cold resolve caches the row, revoking the document and reclaiming a *different* file succeeds with **zero wire calls** — while `durabilityProof()` advertises `PROOF_REMOTE_DOCUMENT` |
| **TOCTOU** | **FAIL OPEN, structurally unclosable here** | proof, then injected deleter. The strongest in-place guard (hash on entry, re-hash before unlink) was applied and the test **stayed green** — the swap happens *inside* the deleter, the last call. Guard must live in the injected deleter |
| **Attacker-supplied row** | **FAIL OPEN** | `archiveMessageMedia` (`:655-695`) writes `tf_store_media` straight from a live update. A stranger's document in a declared data channel authors a row, and the host's file is freed against it. So "a local row wins *because a chat message is attacker-writable*" (`TelegramTier.php:42`) is true for `tf_store_objects` and **false** for `tf_store_media` |
| Caller-supplied `$expect` row (`:580`) | **trust root** | used verbatim, no lookup, no wire |

**Fixed: nothing.** Every fix is a trust-ordering/provenance change in reviewed, settled `src/Teleframe/Store/` (which my slice forbids editing, and another agent is live in that subtree) with a wire-cost tradeoff — the owner's call, not this slice's. Reported instead with file:line: `StoreService.php:588-591`, `:607-621`, `:655-695`; `TelegramTier.php:42`, `:117-125`; `manifestSourceFor` `:1250-1270`.

## 3. Falsification counts (break guard → watch red → restore)

**9 distinct guards, 11 RED observations, 0 unexplained** — posture gate; no-proof throw (×3 tests); media addressability; manifest-is-not-media; empty `file_reference`; `doc_id`; dry run; no deleter; freed-bytes truth.
**4 of 5 tripwires RED** (caller row; content hash required; remote re-consult; only-our-own-documents indexed). **1 honestly not falsifiable** — the TOCTOU, reported as such in the test docblock rather than counted.

Two of my own methodology errors, caught and re-run: a colliding anchor (two `if ($fetched === null)`) made G2 falsely GREEN, and PHPUnit normalizes `test_LIMIT_` → `test_limi_t_` so the tripwire filters matched nothing.

## 4. Gates

`php -l` clean · `vendor/bin/phpunit tests/Store/ tests/Laravel/` → **809 tests, 3129 assertions, OK** (2 skips are the pre-existing `TELEFRAME_LIVE_*` opt-in gates) · `phpstan --level=5 src/Laravel/config/` → **[OK] No errors** (path is inside the configured `paths: [src]`).

## Limits

No live Telegram run exists in this repo; every test is against `FakeStoreApi` + `MemoryStoreIndex` + real temp files. The four port fakes mean the "provider" half proven here is config→closure→ctor, not the channel factory. The TOCTOU limit cannot be closed at this seam by any change to `reclaimLocal`. The five fail-opens are characterizations, not guarantees — a fix turns them red **on purpose**, which is the intent.
