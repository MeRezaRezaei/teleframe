READ-ONLY ADVERSARIAL AUDIT. Repo: /home/me/Documents/projects/teleframe, branch main. ABSOLUTE CONSTRAINTS: (1) Do NOT modify, create or delete ANY file. No git command that writes (no add/commit/checkout/stash/reset). Allowed: `git show`, `git diff`, `git log`, grep, read, ls, find. (2) Do NOT run `vendor/bin/phpunit` on the whole suite, no `composer verify`, no `composer install/update`. You MAY run ONE targeted single test file behind a timeout ONLY if you must, and the tree is dirty (two other agents are working) so a full run reports their noise — reason from source and test bodies instead. (3) EVERY command must be bounded with `timeout -k 5 <seconds> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED reportable failure — report it, do not silently retry. (4) Never ask a question you can answer by reading code — find and print the answer yourself.

YOUR SLICE: the ARMING path for schedules. Read these files in full and trace them:
- src/Laravel/Console/TstoreCommand.php (the `schedules --install` and `schedule --install` paths)
- src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php
- src/Teleframe/Store/Backup/BackupScheduleSpec.php
- src/Teleframe/Store/Backup/TemporalBackupScheduler.php
- src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php
- src/Teleframe/Store/Schedules/NullSchedulePublisher.php
- src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php
- src/Teleframe/Store/Schedules/RecurringScheduleClient.php
- src/Teleframe/Store/Schedules/TemporalClientResolver.php
- src/Teleframe/Store/Schedules/TemporalScheduleClient.php
- src/Teleframe/Store/Schedules/SchedulePublisher.php
- src/Teleframe/Notify/NotifyCommand.php (its `schedules --install` path)
- src/Teleframe/App/AppCallSpec.php
- src/Laravel/StoreBackupServiceProvider.php around line 540-570

THE CENTRAL QUESTION: can a host ARM a schedule and then NOTHING HAPPENS, SILENTLY?

Specifically determine and prove with quoted file:line evidence:
1. What EXACTLY does `install()` do at each of the three arming seams? Is the armed thing a real server-side schedule? Does `install()` report success on every path, or can it return silently having armed nothing?
2. `NullSchedulePublisher` — when the driver is `null`, what does install()/describe() do? Is a `null` driver an ARMED schedule or a description only? Is that difference VISIBLE to the host (in the text it prints, in exit codes, in a return value)? Quote the lines.
3. Is there any path where a schedule is described/installed and the operator-facing text says "armed" while nothing was actually created server-side? Look hard at the driver resolution (`teleframe.tstore.schedules` / `teleframe.notify.schedules` / backup equivalent) and what the DEFAULT driver is when the key is absent. If the default is `null` and the null publisher's install() is a no-op that still prints "armed", that is the headline finding.
4. The task_queue: which queue do schedules get armed on, and which queue does `bin/teleframe-worker` poll by default? A mismatch = armed into a void. Quote both.
5. Does the arming path report, per schedule, whether a worker serves that type (WorkflowTypeCatalog disclosure)? Find the call site of `disclosure()`/`verdict()` and prove it is on EVERY install() and describe() path, or find a path that omits it.
6. Does anything actually START a worker (autostart, supervise process, systemd unit, ProcessCatalog entry)? Check ProcessCatalog::SHIPPED and any supervisor. If arming does not start a worker, is that stated to the host in the arming output?

Also read the arming tests: tests/Laravel/TstoreScheduleArmingTest.php, tests/Store/StoreMaintenanceScheduleSpecTest.php, tests/Store/SchedulePublisherDescriptionTest.php, tests/Store/ScheduleWorkerCoverageTest.php, tests/Store/StoreScheduleUpsertDouble.php, tests/Teleframe/StoreVaultDaemonCoverageTest.php. For each claimed behaviour, is there a test that would FAIL if the behaviour regressed? Flag any test that only asserts on a summary/verdict object without ever exercising the real resolution/arming path.

REPORT (be concrete, quote real lines with file:line):
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — quoted evidence — what must change.
- An exhaustive list of every arming call site (file:line) and what it does.
- Direct answer: CAN a host arm a schedule and get silence? If yes the exact path with file:line. If no, name the strongest thing you tried to make it happen.
- The strongest falsification you attempted and its outcome.
- Clean areas: say so explicitly and name what you tried.

Return this as your final message. Do not modify anything.

I'll start by reading the core arming files in parallel.

Now the backup seam, provider wiring, and the notify/app seams.
