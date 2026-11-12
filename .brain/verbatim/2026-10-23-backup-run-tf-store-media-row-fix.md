You are lane B of a parallel wave in the Teleframe repo at /home/codeh/Documents/projects/teleframe. Work directly in that repo. Read /home/codeh/Documents/projects/teleframe/AGENTS.md first (hard rules: zero regex in src/Core and src/Teleframe/Handler, never run the full suite, every command `timeout -k 5 <secs> <cmd>`, never run composer install).

GOAL (ledger item 46.87 item 2): a backup run writes NO `tf_store_media` row. A dump's "hash" is only a content sha256 in the backup run ledger, so nothing can be re-posted by hash — while the operator's verbatim says *"we want to use the hash that telegram gives us as media hash"* and *"for posting them in our public channel we just pass the hash telegram gives"*. Find the backup/dump write path, the store media index, and determine the smallest honest fix that records the material a re-post needs (a `tf_store_media` row, or an equivalent documented reference) for a dump, without pretending a content sha256 is a Telegram hash.

YOUR TASK:
1. Read src/Teleframe/Backup/**, src/Teleframe/Store/Backup/**, the backup ledger tables, and StoreService::indexDataChannel / upsertMedia / repost-by-hash. Establish what a dump actually produces (object name, bytes, sha256, channel message id) and which of those is a re-postable reference.
2. If the premise is falsified (a row IS written by a newer commit), stop and report the file:line that writes it and the test that proves it — do not change code.
3. Otherwise implement the narrowest correct change and add/extend tests under tests/Backup/ or tests/Store/ (whichever owns the behaviour). Prove it is load-bearing: temporarily revert your production change, paste the test FAILING, restore, paste it PASSING. Red→green evidence is mandatory.
4. Run only targeted tests with `timeout -k 5 <secs>`, plus `timeout -k 5 100 vendor/bin/phpstan analyse --level=5 --no-progress <the package you changed>`.

FILE OWNERSHIP: you may edit ONLY src/Teleframe/Backup/**, src/Teleframe/Store/Backup/**, tests/Backup/**, docs/backup.md. Do NOT touch src/Teleframe/Store/StoreService.php (lane A owns it), src/Teleframe/Handler/**, src/Laravel/Migrations/**, ci/**, bin/**, .brain/**. Do NOT commit or push.

RETURN: (a) files changed or "premise falsified", (b) red→green evidence text, (c) test/phpstan output, (d) any ledger assumption your reading corrected, with file:line. If you cannot finish, revert your own edits (git checkout -- only your files) and report what you learned.

(a) Changed: `src/Teleframe/Store/Backup/DatabaseBackupService.php`, `tests/Store/Backup/DatabaseBackupServiceTest.php`.

(b) Red→green: with production change reverted, `test_full_chain_sealed_put_run_row_and_heartbeat` failed `Failed asserting that actual size 0 matches expected size 1` (0 media rows); after restore, `.... 4/4 (100%)`.

(c) Tests: `vendor/bin/phpunit tests/Store/Backup/DatabaseBackupServiceTest.php` → `OK (4 tests, 37 assertions)`; phpstan level 5 on `src/Teleframe/Store/Backup` → `[OK] No errors`; smoke exit 0.

(d) Corrected assumption: a dump's ledger `sha256` is content identity only (`BackupRunReport`/`DatabaseBackupService`), not a Telegram hash; re-post material is the uploaded chunk documents' Telegram identity, now indexed into `tf_store_media` via `StoreService::indexDataChannel()` (`content_sha256` stays null).
