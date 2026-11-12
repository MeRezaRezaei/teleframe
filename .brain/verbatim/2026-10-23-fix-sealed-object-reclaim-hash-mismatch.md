You are lane A of a parallel wave in the Teleframe repo at /home/codeh/Documents/projects/teleframe. Work directly in that repo. Read /home/codeh/Documents/projects/teleframe/AGENTS.md first (hard rules: zero regex in src/Core and src/Teleframe/Handler, session strings are credentials, never run the full suite, every command `timeout -k 5 <secs> <cmd>`, never run composer install, never edit a running script).

GOAL (ledger item 46.87 item 3): the sealed-object reclaim in StoreService can never succeed. `src/Teleframe/Store/StoreService.php` compares the REMOTE ciphertext hash (`$contentHash = $live['content_sha256']`, ~:819) against the LOCAL plaintext hash (`self::hashLocalFile($path)`, ~:876) and refuses CONTENT_MISMATCH (~:885). `hash_equals(ciphertext, plaintext)` is never true, so "free Laravel storage" is unreachable for every sealed object. The ledger records the intended fix shape: record the PLAINTEXT sha256 at seal time into `tf_store_media.content_sha256` (it is currently written null in the index path at ~:455), then let reclaim use it as the expected proof WITHOUT weakening any refusal (remote row disagreement, reference drift, caller-binding conflict, no-proof, unreadable, dry-run must all still refuse as before).

YOUR TASK:
1. Read the seal/put path, the store_media schema/index upsert, and reclaimLocal end to end. Establish exactly where the plaintext sha256 is already computed at seal time and where it is lost.
2. Implement the narrowest correct fix that makes a SEALED object reclaimable with a real proof, and that still refuses a tampered local file. If a schema change is strictly required, DO NOT create a migration and DO NOT edit src/Laravel/Migrations — instead report the exact migration you need and stop that part; prefer a fix that works with existing columns.
3. Add/extend tests under tests/Store/ only. Prove the fix is load-bearing: temporarily revert your production change (or plant the old comparison) and paste the test FAILING, restore, paste it PASSING. This red→green evidence is mandatory.
4. Run only targeted tests, e.g. `timeout -k 5 115 vendor/bin/phpunit tests/Store/<YourTestFile>.php` and then `timeout -k 5 115 vendor/bin/phpunit tests/Store` if it is fast. Run `timeout -k 5 100 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Store`.

FILE OWNERSHIP: you may edit ONLY src/Teleframe/Store/** and tests/Store/**. Do NOT touch src/Teleframe/Backup/**, src/Teleframe/Handler/**, src/Laravel/Migrations/**, ci/**, bin/**, .brain/**, or any other lane's files. Do NOT commit or push.

RETURN: (a) files changed, (b) the exact red→green evidence text, (c) the test/phpstan output, (d) any premise of the ledger that your reading falsified, with file:line. If you cannot finish, leave the tree NOT half-edited: revert your own edits (git checkout -- only your files) and report what you learned.

Files changed: `src/Teleframe/Store/StoreService.php`, `tests/Store/SealedReclaimFixTest.php`.

Red→green evidence: reverted `StoreService.php` → test failed `refused content-mismatch` (expected `reclaimed`); restored → `OK (2 tests, 4 assertions)`.

phpstan: `No errors`. tests/Store: `602 tests, 2893 assertions, OK (5 skipped)`.

Falsified premise: the ledger's "put() currently writes null at :455" is inaccurate — line 455 is `indexDataChannel`, an attacker-writable data-channel indexer, not `put()`; the host's `put()` never writes a media row. `archiveMessageMedia`'s null at :992 is load-bearing and untouched. The fix uses a recorded seal-time plaintext sha in the media row as the expected proof instead.
