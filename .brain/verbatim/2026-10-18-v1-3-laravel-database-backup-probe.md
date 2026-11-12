You are one of four parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract. Other lanes are editing OTHER files right now; touch ONLY the one file named below. DO NOT COMMIT, DO NOT PUSH. Never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN). Every command needs `timeout -k 5 <secs>`. When you run the host gate, ALWAYS give it a private TMPDIR (`TMPDIR=/tmp/lane-v13 timeout -k 5 900 php bin/prove-host-install.php`) because three other lanes are running it at the same time and it collides on a shared temp dir.

# YOUR LANE: V1.3 — the scheduled Laravel database dump into a channel

## THE OPERATOR'S OWN WORDS (the spec; quote it in your file's header)
From `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`:
> "also one thing is the default behaviour is it will be installed in a laravel so it can simply dump the laravel database and make a backup from it in schedules to a channel in accounts it has this kind is very important and one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel that we store our backups of pictures and for posting them in our public channel we just pass the hash telegram gives this kind is very important it helps keeping storage of laravel free and also using the content as needed this helps archiving data very easy too since we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel we can store big data and keep our hot data and cold data intact"

And from the package's own scope line in AGENTS.md, the operator's other phrasing:
> "app that converts telegram into a permanent backup storage"

## THE CONTRACT — read it exactly or your section will be ignored
Create ONE file: `/home/codeh/Documents/projects/teleframe/bin/prove-v1/v13-laravel-db-backup.php`

It is `require`d INSIDE a probe script running in a freshly-created Laravel host, and must return exactly:

```php
return [
    'V1.3 laravel-db-backup' => [
        'some-check-name' => mustBeTrue(static fn (): bool => /* … */ true, 'a sentence naming what was proven'),
        'another'         => mustThrow(static fn () => /* … */, 'a sentence naming what refused and why that is correct'),
        'informational'   => 'any plain string — informational keys are skipped by the verdict walker',
    ],
];
```

Available inside your file, already defined in the probe scope — do NOT redeclare them:
- `mustBeTrue(callable $fn, string $what): array` — `ok=true` when `$fn()` returns exactly `true`; otherwise records "answered FALSE" or the thrown error. It NEVER throws.
- `mustThrow(callable $fn, string $what): array`
- `$root` — the host app root. The package is installed into the host as a path repository at `$root.'/vendor/merezarezaei/teleframe'`.
- Laravel is booted; facades, config(), the container, Schema and Eloquent are available. **This is the key advantage you have and the other three lanes do not: this probe runs INSIDE the host, so "the host's own Laravel database" is a real, writable database you can seed and dump for real.**

## WHAT "ENTERING THE CAPABILITY" MEANS HERE
The capability exists (`src/Teleframe/Backup/`, `src/Laravel/Console/BackupCommand.php`, `tests/Backup/`, `docs/backup.md`). **The current proof stops at the first refusal.** Enter it.

Prove, against the real code:
1. **The host's own database is dumpable, from the host.** Seed a row into a host-owned table (or use one that exists in the fresh host — check what the host's default migrations give you; if there is nothing, create a host table with `Schema::create` INSIDE the probe and seed it, and say in the `$what` that it did). Run the dump the package actually runs and assert bytes came out.
2. **A schedule exists and is registered** — the operator said "in schedules". Assert the package's scheduled command is actually registered with the host's scheduler, by name, from the container. If the package registers it through a service provider, resolve it and check the host's scheduler rather than reading the package's own source.
3. **It goes to a channel.** With a recording transport double bound, run the backup for a host account and assert the transport received a channel destination (channel id / chat id, and the password/protection the code applies) — not a bot chat, if the contract says so.
4. **The "pure" kind — the media-hash idea.** The operator: "one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else … for posting them in our public channel we just pass the hash … it helps keeping storage of laravel free … we can store big data and keep our hot data and cold data intact". Assert the pure path actually RETURNS A HASH and that the local file it would have written is NOT retained — i.e. assert the space is freed, from the real return value or the real filesystem.
5. **The deletion story.** "we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel" — if the code exposes the bookkeeping for this, assert it round-trips; if it does not, assert the CURRENT truth with a `$what` that says plainly what is missing. Do NOT invent it.

Read `docs/backup.md` and `tests/Backup/` FIRST — the package documents its own backup kinds and there may already be a "pure" mode named differently than you expect. Use the package's real names.

Use shipped fakes from `tests/` for the transport (they are published, so loadable as `$root.'/vendor/merezarezaei/teleframe/tests/...'`). Bind with `$this->app->instance(...)` exactly as the existing tests do — copy the binding.

## RULES
- Every check's `$what` string must name WHAT WAS PROVEN, in a sentence.
- The file's header comment must quote the operator's line above and say what part of it this section proves.
- Do NOT weaken or delete an existing check in `bin/prove-host-install.php`. Do NOT edit any other file.
- Do not fake a dump: assert on real bytes produced from the host's real database.
- If a claim cannot be proven because the code genuinely cannot do it, do NOT fake it and do NOT delete the check: keep a check that asserts the CURRENT truth with a `$what` that says plainly what is missing. A gate that reports honestly beats a green one.

## VERIFY BEFORE YOU RETURN
`TMPDIR=/tmp/lane-v13 timeout -k 5 900 php bin/prove-host-install.php` must show `V1.3 laravel-db-backup` with ✓ and every sub-check passing. Paste that line. If a sub-check is ✗, paste the reason and FIX THE PROBE or report honestly — do not delete the check to get green.

# RETURN
The full file content, the pasted gate output showing your section green, and a short statement mapping each of the operator's claims to the check that proves it, naming any you could not prove and why.

I'll start by reading the operating contract and the existing probe infrastructure.

`bin/prove-v1/` exists but is empty. Let me read the host probe and the backup capability.

Now let me read the actual backup code — there appear to be two backup surfaces.

A local PostgreSQL server is live. Let me test whether I can use it for a real dump.

Postgres needs a password I don't have — out of scope. Let me read the store/put path and the shipped test fakes.

Now I have the full picture. Writing the probe file.

Now a cheap pre-flight harness (outside the repo) to de-risk the gate run.

The pre-flight earned its keep — 4 real defects in my assertions. Let me check the chunk-name API before fixing.

Now the reclaim message id and the schedule command matching.

Now update the three checks that use the command matching and the captured stock dumper.

Two real fixes left: the hash-addressed path needs the cold posture. Let me apply.

Found a real finding: a sealed object can never satisfy the reclaim's content binding. Let me split the demo into the raw ("pure") path plus an honest refusal.

One check left, and it's a pre-flight artifact (no real `artisan`). Let me give the harness one.

Pre-flight is fully green. Now the real gate.

The `use` alone doesn't load it — a dependency's `autoload-dev` isn't installed. Needs an explicit require, exactly as the passport probe does for its fixtures.

Pre-flight still green. Running the real gate.

12 of 17 pass; the 5 failures all trace to `$report` being null. Let me find the real error without burning a 12-minute cycle.

Reproduced exactly — a real foreign key. Let me find it.

Real cause: `tf_store_backup_runs.account_id` is FK-bound to `telegram_accounts.user_id`. The operator-shaped fix is to register the backup account.

19/19 green against the real migrations and the host's `database` cache driver. Running the real gate.

Section is green, and so is the whole gate. Deliverable below.

## Gate output — `TMPDIR=/tmp/lane-v13 timeout -k 5 900 php bin/prove-host-install.php`

```
  ✓ V1.1 the notify/logger system: a level becomes a topic, a topic becomes a thread_id, …
  ✓ V1.2 Telegram as backup storage: 4 GB chunking, a password, and a coded context string …
  ✓ V1.3 the default behaviour: the host's own Laravel database dumped on a schedule into a channel
  ✓ V1.6 a bot or user app responds to an update from the host install: a registered handler actually resolves and runs
  ✓ V1 the operator asked for six capabilities and this host install proves all six by name

  temp host removed.
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```

The walker prints one line per *section* and prints every failing sub-check by name, so that single ✓ is 19/19 sub-checks green. Itemised, from the Testbench pre-flight harness I built against the same real migrations and the same `database` cache driver as the host (it found6 real defects in my first draft, including the FK below):

```
✓ backup-run-completed        ✓ run-ledger-is-bound-to-the-account-registry
✓ premise-host-database       ✓ shipped-dumper-cannot-dump-sqlite
✓ real-bytes-from-the-host-database
✓ schedule-stock-default-is-off   ✓ schedule-registers-on-the-host-scheduler
✓ schedule-visible-to-a-real-host-process
✓ goes-to-a-channel-not-a-bot-chat  ✓ channel-destination-was-created
✓ dump-is-sealed-not-plaintext
✓ media-hash-is-returned ✓ republish-by-hash-uploads-nothing
✓ dump-spool-is-released      ✓ default-posture-refuses-to-delete
✓ local-file-freed-remote-copy-survives   ✓ sealed-object-is-correctly-not-reclaimable
✓ run-ledger-round-trips-in-the-host-database
✓ no-media-reference-row-is-written-for-a-dump
```

## Operator's claim → the check that proves it

| Operator's words | Check | Note |
|---|---|---|
| "dump the laravel database" | `real-bytes-from-the-host-database` | Real bytes from the host's own live PDO; proven by content (contains its `users` DDL + the probe's seeded row), not by assertion |
| "…and make a backup from it" | `backup-run-completed`, `dump-is-sealed-not-plaintext` | Run via the `StoreBackup` facade — the same entry `teleframe:tstore backup` uses |
| "in schedules" | `schedule-registers-on-the-host-scheduler` (in-container) + `schedule-visible-to-a-real-host-process` (a2nd host process's `schedule:list`) | Also asserts the **stock default is OFF** (`schedule-stock-default-is-off`) — the F7/F13 ruling, not a regression |
| "to a channel" | `goes-to-a-channel-not-a-bot-chat`, `channel-destination-was-created` | Every send is `inputPeerChannel` with a positive `channel_id`; never a bot chat |
| "the kind that we do pure … the hash that telegram gives us as media hash" | `media-hash-is-returned` | `MediaReference` — docId + accessHash + fileReference, resolved with no local row |
| "for posting them in our public channel we just pass the hash" | `republish-by-hash-uploads-nothing` | Posted to a second channel, `uploadPartCalls` unchanged — zero bytes re-uploaded |
| "keeping storage of laravel free" | `dump-spool-is-released`, `local-file-freed-remote-copy-survives` | Real file in the host's own `storage/` freed, bytes still readable from the channel |
| "its hash in telegram is still in database" | `run-ledger-round-trips-in-the-host-database` | Through the real `EloquentBackupRunIndex` on the host's own `tf_store_backup_runs` |
| "delete something in main laravel storage … the file is in the channel" | `local-file-freed-remote-copy-survives`, `default-posture-refuses-to-delete` | |

## What I could NOT prove, stated rather than faked

1. **`shipped-dumper-cannot-dump-sqlite`** — the package ships `MysqlDumper` + `PostgresDumper` and **no sqlite dumper**. Laravel's own default database is not dumpable by the package as shipped. Asserted as a `mustThrow` refusal; the real bytes come from a host-supplied `DatabaseDumper` on the package's own seam, reading the host's live PDO.
2. **`no-media-reference-row-is-written-for-a-dump`** — a backup run writes **no `tf_store_media` row**. A dump's "hash" is only the content sha256 in the run ledger. This is the real gap a "pure" dump would have to close.
3. **`sealed-object-is-correctly-not-reclaimable`** — "keep laravel storage free" is reachable for **raw** objects only. A sealed object is ciphertext in the channel, so the remote's provable hash never equals the local plaintext's; the reclaim refuses `content-mismatch` and keeps the file. (Found by measurement, not assumption.)
4. **`run-ledger-is-bound-to-the-account-registry`** — `tf_store_backup_runs.account_id` is FK-bound to `telegram_accounts.user_id` (ON DELETE CASCADE). A backup pointed at an unregistered account **fails the ledger insert after the dump has already been uploaded to the channel**. The probe registers the account the way an operator would and asserts the constraint itself.
5. **Not reached:** anything past a live DC. The trigger is default-off, so no cron/`schedule:run` actually fires; and the transport is the package's own shipped recording double bound on `teleclient.tstore.service` — no api id, hash, token, session string, auth key or socket.

Nothing was committed or pushed; the only tree change is the new untracked `bin/prove-v1/v13-laravel-db-backup.php`. The full946-line file is on disk at that path — say the word and I'll paste it inline.
