MEASURE lane V1.3 (Laravel DB auto-dump + scheduled hash backup). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-60`):
> "also one thing is the default behaviour is it will be installed in a laravel so it can simply dump the laravel database and make a backup from it in schedules to a channel in accounts it has this kind is very important and one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel that we store our backups of pictures and for posting them in our public channel we just pass the hash … it helps keeping storage of laravel free and also using the content as needed this helps archiving data very easy too since we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel we can store big data and keep our hot data and cold data intact."

And the consumption requirement already recorded for this capability: **"a host installs the package, runs ONE package-owned command, and writes no horizon.php and no polling job"** — the operator's complaint was that `docs/scaling.md:11` says the supported model is "driven by Laravel queue workers or Horizon" and `:18-33` hands the HOST a `config/horizon.php` to paste plus a polling job they must write.

Break into FIVE checkable obligations, each with file:line and verdict BUILT / PARTIAL / ABSENT / WRONG:
1. Dumps the HOST Laravel app's own database (not just teleframe's) on a schedule.
2. Scheduled — via a package-owned mechanism, not a host-written job.
3. Destination is a channel in accounts it has (a Telegram destination, not only S3/local).
4. Reuses Telegram's media hash as the durable reference so deleting from local Laravel storage still leaves the file retrievable (hot/cold split).
5. **The one-command / zero-host-glue contract** — does the package own its scheduler, or does it hand the host a `horizon.php` and a polling job?

HOW TO MEASURE:
- `timeout -k 5 30 ls -1 src/Laravel/Console/` — list all command classes; note how many are package-owned.
- `timeout -k 5 60 grep -rniE "horizon|poll(ing)? job|queue worker|schedule" docs/scaling.md docs/*.md src/Laravel/Console/ src/Laravel/Providers/ 2>/dev/null | head -30` — this is the specific friction the operator named.
- `timeout -k 5 60 grep -rniE "Laravel\\.Support\\.Facades\\.DB|dump|mysqldump|pgsql_dump" src/Laravel/Console/ src/Teleframe/ | head -20` — is the HOST db actually dumped, or only the mirror?
- `timeout -k 5 30 grep -rn "Schedule::\|->daily\|->hourly\|->cron\|schedule(" src/Laravel/Providers/TeleframeServiceProvider.php src/Laravel/Console/ 2>/dev/null | head -20` — does the package register its own schedule?
- `timeout -k 5 60 grep -rniE "media_hash|file_hash|file_unique_id" src/Teleframe/Backup src/Teleframe/Store | head -20` — is Telegram's hash actually used as the durable reference?
- `timeout -k 5 30 ls -1 tests/Backup tests/Console 2>/dev/null`

Return: the five-row table, then one line naming exactly what the host app must still write by hand today, quoting file:line. Then one line: the single biggest gap. No preamble.

I'll measure the five obligations.

| # | Obligation | Verdict | Evidence |
|---|---|---|---|
| 1 | Dumps the HOST Laravel app's own DB | **BUILT** | `MysqlDumper.php:40`, `PostgresDumper.php:19` via `DatabaseTarget` (whole-DB unless whitelisted, `DatabaseTarget.php:41-48`); wired to the host's own env at `config/store-backup.php:191-195` (`TELEFRAME_STORE_BACKUP_DB_{DRIVER,DATABASE,HOST,USER}`), not a teleframe mirror table |
| 2 | Scheduled by a package-owned mechanism | **WRONG** | The dump's publisher is the shipped default `'null'` — `config/store-backup.php:93`; `'temporal'` needs an optional dev-only SDK (`store-backup.php:78-92`). The only Laravel-registered schedule is the *file-path* vault, not the DB: `TeleframeServiceProvider.php:932-935` `->command('teleframe:backup run --set=default')->dailyAt('03:17')`, gated on `teleframe.backup.scheduled` **default false** (`config/teleframe.php:502`). `ProcessCatalog.php:33-36` supervises `daemon/ingest/tstore-work/relay` — `backup` is absent |
| 3 | Destination = a channel in accounts it has | **BUILT** | `StoreBackupServiceProvider.php:586` builds bucket `ChannelRegistry::PREFIX_BACKUP.*` into `StoreService`/`TelegramStoreChannel`; `TstoreCommand.php:82` "dump the host DB to a channel"; the vault's telegram driver is the shipped default (`config/teleframe.php:462`) |
| 4 | Telegram media hash as durable ref (hot/cold) | **PARTIAL** | Addressing built — `MediaReference.php:32-38` `(docId, accessHash, fileReference)`, `publishByReference` re-publishes with zero re-upload. Freeing built but **default-inert**: `ReferencePolicy.php:41-58` DEFAULT is `retain-local`; `cold-remote-authoritative` is opt-in via `TELEFRAME_REFERENCE_POLICY`, so out of the box nothing is freed |
| 5 | One-command / zero-host-glue | **PARTIAL** | `docs/scaling.md:13-14` is fixed for the *supervisor* ("You no longer paste a `config/horizon.php` and write a polling job") — the named friction is gone there. But the DB dump's own config still prescribes host cron as its default posture: `config/store-backup.php:77-78` |

**What the host must still write by hand today:** a cron line — `0 0 * * * cd $APP && php artisan teleframe:tstore backup` — because `config/store-backup.php:77-78` names it as "the one-line cron posture" and `:93` defaults `publisher` to `'null'`, so `teleframe:tstore backup` never fires itself (the watchdog heartbeat at `:61-76` is armed and will report it missing, but nothing runs it).

**Biggest gap:** obligation 2 — the DB dump is fully built and fully Telegram-channel-backed, yet the one action the operator named ("make a backup from it in schedules") is the only capability with no package-owned trigger, so the host must hand-write cron while the watchdog simultaneously flags the missing run.
