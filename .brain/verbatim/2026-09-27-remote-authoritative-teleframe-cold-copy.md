Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## YOUR SLICE: a COLD copy must not depend on the local machine (goal V1.2, scored 84/100)

You own EXACTLY: `src/Teleframe/Store/` — new files are yours, and you MAY edit `StoreService.php` and the reclaim/reference-policy classes if the change stays inside that policy area. **EXCEPTION: `src/Teleframe/Store/Queue/` belongs to another agent working right now — do not touch it at all.** In `tests/Store/` create NEW files with NEW names ONLY; do NOT edit `SdkTemporalScheduleClientTest.php`, `StoreServiceReferenceTest.php`, `StoreServiceReclaimTest.php`, `StoreServiceManifestTrustTest.php` or any other existing file there. Plus ONE new date-prefixed file in `docs/superpowers/specs/`.
DO NOT touch `src/Laravel/`, `src/Teleframe/Notify/`, `src/Teleframe/Passport/`, `src/Teleframe/Store/Schedules/`, `CHANGELOG.md`, `docs/verbatim*`. DO NOT `git add -A`. DO NOT commit. DO NOT push. DO NOT run the full `composer verify` — the full gate runs on GitLab.

## The gap (already verified)
Read the V1.2 row of the `Version One` table in `docs/verbatim-goals.md` and `docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`. The s3/external tier, the DB dump, the run ledger, the restore path, the hash-based re-publish (`StoreService::publishByReference()`) and the reclaim half all ship. The deduction: **a cold copy still depends on the local index AND the local file** until the reclaim policy is switched — `ReferencePolicy` defaults to `retain-local`, so the DEFAULT posture frees nothing, and "delete it locally, it's still in Telegram" is not true out of the box. The user asked for bucket-storage semantics: minio-like, remove what is no longer requested, API intact.

Read first: `src/Teleframe/Store/StoreService.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, the `ReferencePolicy` class, and `src/Laravel/config/store-backup.php` (read-only), plus `tests/Store/StoreServiceReclaimTest.php` and `tests/Store/StoreServiceReferenceTest.php` for the plain-PHP fake patterns — you must require NO real credentials and NO network.

## The goal
Make a **cold copy genuinely cold**: in a reclaiming posture, every byte needed to serve reads and to re-publish by hash must be obtainable from the remote tier (Telegram) alone, with NO dependence on a local index row and NO dependence on the local file surviving.
1. Find every place the read/publish path still short-circuits on a local index hit or a local file; make the remote tier authoritative when the policy says the local copy is disposable.
2. A missing local index row must NOT make a hash-addressed read fail — it must re-resolve from the remote reference.
3. Keep every safety property: manifest ownership/trust checks, hash verification, the existing public bind keys. Never widen an attack surface — a reclaimed local file must not become readable by anything that could not read it before.
4. Decide and RECORD whether `retain-local` stays the shipped default. Changing it needs a loud rationale (a package that silently deletes a host's local files on install is a surprise). Keeping it needs a clearly named opt-in posture plus honest docs.

## The rule this repo just learned the hard way — apply it
GitLab CI (pipeline #206) proved that a test which lets the ENVIRONMENT pick its branch is not a test. Assert through an INJECTED SEAM, never against whatever PHP extensions or services the machine happens to have. Read the messages of commits `ee21e334` and `97413884`.

## Definition of done (run these yourself, report the output)
1. `php -l` clean on everything you add/change.
2. New tests in `tests/Store/`: a cold-copy test that never creates the local file and has no local index row yet still serves a read; a reclaim test proving the local copy is actually released; a tampered/foreign manifest still refused; a no-network/no-credentials test.
3. `vendor/bin/phpunit tests/Store/` green.
4. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/` → `[OK] No errors`.
5. `grep -rn 'preg_' src/Teleframe/Store/` shows no NEW hits.
6. `php bin/standalone-smoke.php` still exits 0.
7. **Falsify your own tests**: break the remote-authoritative branch, confirm the new tests fail, restore, report the count.
8. PHPDoc records the honest limit: fixtures prove our code, not Telegram's behaviour; no live run exists.

If genuinely blocked, say exactly what and why — do not fake green.

Report concisely: files added/changed, the cold-copy path in 3 lines, your default-policy decision and why, test output lines, falsification count, honest remaining limits.

I'll start by reading the required context.

Now the policy extension:

Now wire it into `StoreService`:

Now the StoreService cold paths:

Now `exists`, `size`, `objects` + the new cold listing:

Now add the private helper plus the cold `delete` / `publishByReference` / `reclaimLocal` paths:

Now `delete()`:

Now `publishByReference()`:

Now `reclaimLocal()` and the `remoteMediaRow` helper:

Now falsification — break the remote-authoritative branch and confirm the new tests fail:

## Files

**New (src):** `src/Teleframe/Store/RemoteTierContract.php`, `src/Teleframe/Store/TelegramTier.php`
**Changed (src):** `StoreService.php` (+250/-38: `referencePolicy`+`tier` ctor args, cold arms on `exists`/`size`/`publishByReference`/`delete`/`reclaimLocal`, new `listRemoteObjects()`), `TelegramStoreChannel.php` (+54: `findMessageById()`), `ReferencePolicy.php` (+88: third mode, `trustsRemote()`, `durabilityProof()`)
**New (tests):** `tests/Store/ColdCopy{ReadTest,ReclaimTest,PublishDeleteTest,NoNetworkTest,PolicyTest}.php` — 35 tests / 226 assertions
**New (docs):** `docs/superpowers/specs/2026-09-27-cold-copy-remote-authoritative-posture.md`
Nothing staged, nothing committed, `Store/Queue/` untouched, `src/Laravel/` untouched.

## The cold-copy path in 3 lines
`ReferencePolicy::coldRemoteAuthoritative()` on the service makes a local index miss a *cache miss*, not an answer: `exists()/size()/get()` resolve the manifest from `TelegramTier` (marker search in the ordered read peers), `publishByReference()` resolves the document by message id via the new id-addressed `findMessageById()` history walk, `delete()` revokes from the remote manifest, `reclaimLocal()` proves durability from the remote document — and every resolved answer is written back so the next call is a local hit. `objects()` deliberately stays the cheap local projection; `listRemoteObjects()` is its explicit cold twin.

## Default-policy decision
`retain-local` **stays** the shipped default, recorded with rationale in `ReferencePolicy`'s docblock and pinned by `ColdCopyPolicyTest::test_the_shipped_default_still_frees_nothing_and_trusts_nothing`. Flipping it would make the package delete a host's local files on install with nobody having asked, via a facade/command/reclaim-loop surface. Cost stated plainly: out of the box the store still retains local files, which is why V1.2 is not 100. Cold behaviour is the named opt-in `cold-remote-authoritative`; `trustsRemote()` and `reclaims()` are deliberately separate predicates.

## Test/gate output
- `php -l` clean on all 10 files
- `vendor/bin/phpunit tests/Store/` → `Tests: 415, Assertions: 1404, Skipped: 1` (OK) — the 35 new ones also green standalone; `tests/Schema tests/Standalone tests/Laravel` → 584 tests OK
- `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/` → `[OK] No errors` (full `src` too)
- `grep -rn 'preg_' src/Teleframe/Store/` → 1 hit, the pre-existing prose line in `Backup/PeerTarget.php:32`; **0 new**
- `php bin/standalone-smoke.php` → `exit=0`, 110 ✓
- **Falsification:** 3 breaks, each reverted and re-verified green — (1) `trustsRemote()`→false: **10 of 31** failed; (2) tier answers nothing: **15 of 30** failed; (3) reclaim deleter moved before the proof: **12 of 20** failed (including the pre-existing reclaim suite).

## Honest remaining limits
- Fixtures prove **our** code, not Telegram's: every test runs against `FakeStoreApi` closures. No live run exists, and none of these tests can see Telegram expiring a `file_reference`. First real-world step: reclaim one real file, then re-publish it by hash.
- Laravel wiring is out of my slice, so the posture is reachable only by constructing `StoreService` — the provider still has to read `teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` through `ReferencePolicy::fromString()`. Until then no host can turn it on from config.
- A local truth row still wins a read: the remote manifest never overrides it, because a chat message is attacker-writable and a local row is not — that is what keeps this from widening the surface. A foreign message shadowing the marker is refused loudly, not skipped (documented cost: it can make a name unreadable until removed, which is less than the delete access channel writers already have).
- `findMessageById` pages history: cheap near the top of a channel, not near the bottom; the write-back cache makes it a once-per-object cost.
- Raw-object substitution remains the pre-existing documented limit (no MAC on raw manifests); sealed objects were not made weaker.
