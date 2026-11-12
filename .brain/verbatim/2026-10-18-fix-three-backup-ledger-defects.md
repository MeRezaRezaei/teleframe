You are one of several parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract: never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN); every command carries `timeout -k 5 <secs>`; **DO NOT COMMIT, DO NOT PUSH**; `php bin/scan-credentials.php` must stay exit 0. Other lanes own OTHER files — touch only what is named below.

# YOUR LANE: THREE DEFECTS IN THE BACKUP LEDGER, ALL FOUND BY ENTERING THE CAPABILITY FOR THE FIRST TIME

Goal 46.87, items 2, 3 and 4. These were measured on 2026-10-18 by the host-install gate, from `bin/prove-v1/v13-laravel-db-backup.php`, which is why they are known at all: that section had never before entered the backup body from a real host.

## The operator's own words — the spec these three violate
`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`:
> *"one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel that we store our backups of pictures and for posting them in our public channel we just pass the hash telegram gives this kind is very important **it helps keeping storage of laravel free** and also using the content as needed this helps archiving data very easy too since we delete something in main laravel storage but **its hash in telegram is still in database** and the file is in the channel we can store big data and keep our hot data and cold data intact."*

## DEFECT 1 — a dump's "hash" is not a media reference
```
✗ no-media-reference-row-is-written-for-a-dump
```
A backup run writes **no `tf_store_media` row**. A dump's "hash" is only the content sha256 recorded in the run ledger. So the operator's central "pure" idea — *the hash Telegram gives us, usable later, no local file* — is not closed for dumps. Investigate `EloquentBackupRunIndex` / `tf_store_backup_runs`, `src/Teleframe/Store/`, and how a normal media upload records its reference. Decide and implement what a DUMP should record so its remote copy is addressable after the local file is gone.

## DEFECT 2 — "keeping storage free" is unreachable for SEALED objects
```
✗ sealed-object-is-correctly-not-reclaimable
```
For **raw** objects it works: local file freed, bytes still readable from the channel. For a **sealed** object it does not: the object is ciphertext in the channel, so the remote's provable hash never equals the local plaintext's, and the reclaim correctly refuses `content-mismatch` and keeps the file. The reclaim is right; the **seal and the reclaim disagree about what "the same bytes" means**. Decide which side should carry the invariant and make them agree — and say plainly, in the code and in `docs/backup.md`, what a host can and cannot expect.

## DEFECT 3 — a failed ledger insert orphans an already-uploaded remote
```
✗ run-ledger-is-bound-to-the-account-registry
```
`tf_store_backup_runs.account_id` is FK-bound to `telegram_accounts.user_id` (ON DELETE CASCADE). A backup pointed at an **unregistered account** fails the ledger insert **after the dump has already been uploaded to the channel** — an orphaned remote copy with no local record and no way to find it. Fix the ORDER or make the failure recoverable, whichever is right, and prove it with a test that fails before and passes after.

## Method — required
For each of the three: **write the failing test FIRST, paste the RED, then fix, then paste the GREEN.** A gate never observed failing is not a gate, and a fix with no red is a fix nobody can check.

## Files you own
- `src/Teleframe/Backup/**` and `src/Teleframe/Store/**` — the code.
- `tests/Backup/**` — your tests.
- `docs/backup.md` — the operator-facing contract, updated to say what is true after your change.
- A NEW hand-authored migration in `src/Laravel/Migrations/` IF a schema change is genuinely required. That directory carries no `@generated` marker and is hand-authored by design — but every earlier FK migration there keeps a `REFUSED` list and refuses rather than guessing on rollback, so follow that shape.
- **NOT** `bin/prove-v1/v13-laravel-db-backup.php` — another lane owns that file and is editing it now. Describe in your return what needs to change there.

## Verification — run and PASTE
```bash
timeout -k 5 60  php -l <each file you changed>
timeout -k 5 300 vendor/bin/phpunit tests/Backup --colors=never
timeout -k 5 300 php bin/scan-credentials.php
timeout -k 5 180 php bin/friction-gate.php --list
```
Never run bare `vendor/bin/phpunit`.

## Rules
- Zero `preg_*()` in `src/Teleframe` — phpstan enforces; use string functions.
- Do not weaken a test to get green. If a check turns out to be asserting something the operator never asked for, say so and leave the check failing with an explanation rather than deleting it.
- Anything you cannot fix, fix nothing and report it precisely — a half-landing that breaks the backup path is worse than a clean report.

# RETURN
Per defect: the RED you observed, what you changed, the GREEN, and the residual limitation if any. Then the list of files touched and what needs to change in `bin/prove-v1/v13-laravel-db-backup.php`.

I'll start by reading the operating contract and orienting myself in the lane's files.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Main session hit upstream 400s and was interrupted; validating whether this lane is still alive or wedged before re-dispatching anything.

Working tree is clean and HEAD has advanced (`9bf0815` → `f2b795d`) — other lanes committed; my lane left nothing on disk. Resuming from the exploration phase.

**RED #1 captured** — 0 media rows after a real sealed dump upload. Now the fix.

Now implementing the DEFECT 1 fix in `StoreService`:

That edit was wrong — I over-engineered a name-matching walk. `putChunk()` already returns the msg_id; let me thread it through properly instead.

Now replacing that block with the clean msg_id-threading version:

Now thread the msg_id out of `uploadOneChunk` and surface the counts in the put result:

Now propagate the new put-result keys through `put()` and `putFromJob()`:

3 green; the4th is my own fixture's fault — `uploadPartCalls` counted the dump's own upload. Fixing the measurement:

**GREEN #1** — 4 tests, 22 assertions. Now DEFECT 2's RED.

**RED #2 captured**: `refused content-mismatch` on a sealed dump whose local file is provably sealed in the channel. Now the fix — first the refusal token, then the reclaim's two bindings.

Now the reclaim's two bindings:

I invented a variable there. Simplifying to a rule that is always accurate and never mislabels:

Now the final comparison, where the fallback decides the token:

A real bug surfaced: `cacheMediaRow` clobbers the seal's bindings with a bare remote row. Let me look.

The bindings now survive; my tamper fixture wasn't reaching `fetchDocument`. Using the fake's real tamper seam:

**GREEN #2** — 5 tests, 35 assertions. Now the schema change for `plain_sha256`.

Now DEFECT 3's RED — the ledger ordering.

Three harness bugs of mine: `DatabaseDumper` is an interface, `spool()` is argless and returns an array. Fixing:

**RED #3 captured**: `1 is identical to 0` — a chunk part was uploaded to the channel *before* the FK refused the ledger insert. That is the orphan. Now the fix.

Now the completion, the status constants, and the failure path:

Now declare `$objectName` outside the `try` so the failure path can consult it:

The unregistered-account arm is green. The remaining failure is my fixture — `failNextUpload` retries and succeeds. Using a failure that fires *after* bytes are already in the channel, which is the stronger case:

`ensureRegistry()` posts a message before any chunk — so my throw fired too early. Making it the *manifest* post specifically:

**GREEN #3** — 5 tests, 16 assertions. Let me clean dead code out of my test file before the full run.
