READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter if you run tests at all. Prefer static reading (read files, grep).

Two commits to verify. For EACH, report: what the defect WAS, whether the fix is REAL (touches production code under src/) or COSMETIC (only a test assertion / comment / doc), the exact file:line of the fix in the CURRENT working tree (not just in the diff), and whether a test now guards it (name the test file).

## Item 1: commit 729452d1 "feat(schedules): ship a real Temporal client, so `temporal` is a door and not a wall"
- Run: `timeout -k 5 30 git show --stat 729452d1`
- The claim: before this commit the seam (TemporalScheduleClient / RecurringScheduleClient / SchedulePublisher) existed but had NO in-tree implementor — the only implementations in the whole tree were two ANONYMOUS CLASSES inside tests. So TELEFRAME_STORE_BACKUP_SCHEDULES=temporal and TELEFRAME_APP_SCHEDULES=temporal could only ever throw.
- VERIFY that pre-condition: check the parent commit (`git show 729452d1^:src/Laravel/StoreBackupServiceProvider.php` and `git show 729452d1^:src/Laravel/AppServiceProvider.php`) for how the temporal driver was handled — did it throw? Then confirm the new production files exist: src/Laravel/Store/Schedules/SdkTemporalScheduleClient.php and src/Laravel/Store/Schedules/TemporalClientResolver.php.
- Read SdkTemporalScheduleClient.php and TemporalClientResolver.php and report concretely: how the resolver resolves (host binding -> SDK -> throw?), whether it ever returns null, what the interval/IntervalSpec logic is, and whether `intervalSeconds <= 0` is refused. Give file:line for: the class declaration of each, the throw site, the upsert/describe call, and the <=0 refusal.
- Confirm the wiring: grep for SdkTemporalScheduleClient / TemporalClientResolver in src/Laravel/StoreBackupServiceProvider.php and src/Laravel/AppServiceProvider.php — report file:line of the resolution seam in each.
- Confirm tests: tests/Store/SdkTemporalScheduleClientTest.php, tests/Laravel/BackupSchedulePublisherTest.php, tests/App/AppScheduleDriverTest.php. State which assertions guard the "arms a real client" path and which pin the "SDK absent -> refuse" path.

## Item 1b: the two TEST-ONLY follow-ups ee21e334 and 97413884
- These are claimed to be COSMETIC/test-only fixes: both Temporal provider tests asserted that `temporal` arms a recurring client, which is only true where temporal/sdk AND ext-grpc are present. CI had no ext-grpc, so the tests errored. The fix: the providers now resolve TemporalClientResolver from the container when the host binds one and construct the default otherwise; the tests bind the resolver explicitly (one with a client, one with a factory returning null).
- VERIFY: `git show --stat ee21e334 97413884` and read the diffs. Confirm whether ee21e334 modified ANY production file (src/) or only tests. Same for 97413884. Report exactly which files each changed.
- Confirm the production seam the tests now exploit: the container-resolve-or-construct branch in StoreBackupServiceProvider.php and AppServiceProvider.php — file:line. Is that seam REAL (a host can now bind its own resolver) or just a test hook?
- Report which test in which file binds a null-returning factory (the "SDK absent" model) for each of the two suites.

## Item 7: commit 8e6b8c9e "feat(schedules): three schedule seams could select a driver and none of them armed"
- Run `timeout -k 5 30 git show --stat 8e6b8c9e` and read the diff/message body fully.
- The question: WHICH THREE seams? Name them precisely (files + what each seam selects). And what does "ARMED" mean concretely — i.e. what was the code doing instead of arming a driver? Give file:line for each of the three seams BEFORE and AFTER the fix.
- Read the production code in those three files now and report the armed path concretely per seam.
- Also read the sibling commit 2350ff61 "feat(schedules): a worker, and an honest verdict for every armed schedule" briefly — only to note whether it changed the same seams, with file:line. Keep it short.
- Which test(s) guard the three seams now? Name test files. Is there a test that would FAIL if one of the three seams regressed to not arming?

Return a compact report: for each item, a block with DEFECT / REAL-or-COSMETIC / file:line (absolute paths under /home/me/Documents/projects/teleframe) / guarded-by-test yes-or-no with test file names. Quote short code snippets (2-6 lines) as evidence for the most important claims. Do not speculate — if something cannot be verified, say so explicitly.

I'll start by gathering the commit data for both items in parallel.

Now let me verify the pre-conditions and read the new production files.

Note: the actual path is `src/Teleframe/Store/Schedules/`, not `src/Laravel/Store/Schedules/`. Reading the production files now.

Now the provider wiring in the current tree.

Now verifying the pre-condition claim (no in-tree implementor before) and reading the follow-up diffs.

Pre-condition confirmed. Now reading the test files.
