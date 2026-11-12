READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5); they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is FOUR of them, the schedule/worker cluster. This is one coherent feature arc, so read it as a sequence.

=== 2350ff61 === `feat(schedules): a worker, and an honest verdict for every armed schedule`
Claim: a previous commit made `temporal` a reachable driver but there was NO worker, NO workflow class and NO activity class anywhere in the package — `grep -rln "WorkerFactory|registerWorkflowTypes|@WorkflowInterface|@ActivityInterface" src/` returned zero files. So a host that set the driver got a green `armed <x> recurring every 900s` for a workflow type nothing implemented, and every tick would have failed to start — replacing a LOUD honest failure with a SILENT one. Now:
 - `bin/teleframe-worker` is the entry point, with `--describe`, `--app`/`--call`, `--task-queue`, `--help`. Deliberately a `bin/` script not an artisan command so it needs no provider edit; `ProcessCatalog::SHIPPED` untouched so `teleframe:supervise` cannot silently change shape.
 - `TemporalWorker` registers FOUR workflow types, verified against the REAL SDK's own `WorkflowReader`/`ActivityReader` on a real `Worker`.
 - `temporal/sdk` stays require-DEV: no SDK class appears in any signature, and both `register()` and `run()` REFUSE BY NAME when it is absent.
 - THE DISCLOSURE IS THE POINT: for every armed schedule, `install()` and `describe()` now state whether a worker in this package serves that type, with a `worker: NOT SERVED by any worker in this package — ... every tick of this schedule will fail to start a workflow.` clause. A known gap gets a `KNOWN GAP:` clause with its reason.

=== 8e6b8c9e === `feat(schedules): three schedule seams could select a driver and none of them armed`
Claim: all three schedule seams were describe-only — `StoreBackupServiceProvider.php:540` built the backup publisher and handed it to `TemporalBackupScheduler`, but `grep -rn 'scheduler->install' src/` returned nothing, so `TemporalBackupScheduler::install()` had NO production caller. Arming is ONE explicit operator action, opt-in behind `--install`, on the command that already owns each seam — deliberately not boot (a provider arming on every request would dial Temporal from a web request) and not every invocation (then `tstore ls` would upsert two schedules). The three arming points: `teleframe:tstore schedules --install` (new `StoreMaintenanceScheduleSpec`, arms `tstore-hot-cache-prune` + `tstore-registry-sweep`), `teleframe:tstore schedule --install`, and `teleframe:notify schedules --install` (already existed). Two jobs deliberately NOT invented, with reasons in the spec: `STRIKES_KEY` self-expires on every write so a periodic prune would delete nothing; the media index is live-indexed by the listener, takes a bucket argument, and is not expressible as one schedule without inventing a bucket-discovery contract. `NullSchedulePublisher` had been WITHHOLDING the tstore and notify keys from the operator text precisely because no armed seam existed — both are now named.

=== 9c44f927 === `feat(worker): serve the tstore maintenance jobs, and make the empty list stronger`
Claim: the two workflow types in `ACKNOWLEDGED_UNSERVED` are now served. `teleframe:tstore prune` -> `StorePruneActivity` -> `StoreService::prune()` (literally `$this->cache->evict()`, the exact call `TstoreCommand::prune()` makes — delegates rather than reimplements). `teleframe:tstore sync` -> `StoreSyncActivity` -> `StoreService::syncRegistry()`. Two decisions documented in the activity: a schedule has no command line so the bucket list comes from the PAYLOAD (same comma-separated string or a list, normalised with the command's own explode/trim/filter; absent -> `[]` = the command's own default; a non-scalar element is REFUSED BY NAME rather than dropped). And `syncRegistry()`'s `LogicException` for a missing dialog lister is deliberately NOT caught — the command lets it through too, and swallowing it would report "walked 0, upserted 0" for a store that was never walked. Also: a gap is now recorded through the catalog's CONSTRUCTOR `$unserved` map so the KNOWN-GAP branch stays reachable and tested while the shipped list is empty; `serves()` now checks the acknowledged reason FIRST, ahead of a fixed type, an alias and the app-call family, and can never promote a stranger to served.

=== c536d77b === `feat(worker): a tick now reaches the real service method the command reaches`
Claim: the worker registered five activities and could run NONE of them — it constructed with the default REFUSING resolver, so every tick failed with "needs the `teleclient.tstore.service` seam and nothing is bound to it". Two explicit, mutually exclusive routes, no auto-discovery: `--bootstrap=PATH` (real Laravel host, mirroring bin/prove-host-install.php:407-412) and `--seam-file=PATH` (non-Laravel host whose PHP file RETURNS a resolver). The DEFAULT STILL REFUSES, and the load-bearing detail is that `LaravelWorkerBindings::resolver()` binds a factory ONLY when the host actually binds that seam — so an unbound seam falls through to the resolver's own NAMED refusal, not a Laravel `BindingResolutionException` about a binding the operator never wrote. Four of five seams were already bound by this package's providers; the fifth, `teleclient.store.backup.target`, is bound by NO provider because its source is the class-keyed `DatabaseTarget::class` at `StoreBackupServiceProvider.php:558` — exactly what `TstoreCommand.php:488` resolves for a manual dump. "A scheduled dump and a manual dump now reach the same target."

WHAT TO VERIFY:

1. THE THREE CLAIMS ABOUT THE CLUSTER'S CURRENT STATE. For each of 2350ff61, 8e6b8c9e, 9c44f927, c536d77b: is the specific factual claim true of the CURRENT code? Read the diffs (`timeout 30 git show <sha>`) and the current source. Verify in particular: does `grep -rn 'scheduler->install\|->install(' src/` now return real production callers for all three arming points? Do the workflow/activity classes actually exist and actually reference real service methods that exist? Does `TemporalWorker` really register the claimed set, and does `WorkflowTypeCatalog` really list every type the tree produces as served?

2. THE `--buckets` PRECEDENCE — verify it is implemented EXACTLY as described. Claimed order: (a) schedule payload wins EVEN WHEN EMPTY ("register nothing extra"), then (b) the `--buckets` CLI flag, then (c) the command's own default. Read `src/Teleframe/Store/Schedules/Worker/StoreSyncActivity.php` and the `--buckets` parsing in `src/Laravel/Console/TstoreCommand.php` and in `bin/teleframe-worker`. Verify the precedence ORDER is real (not, say, an `?:` chain that treats empty payload as absent — which would silently break the "payload wins even when empty" claim). This is a specific falsifiable claim: find the exact conditional expression and state whether it distinguishes "payload absent" from "payload present but empty".

3. `buckets_source` ON EVERY TICK. The claim is that every tick reports which rule applied, because two of the three routes produce the same empty list and an empty `requested_buckets` on a job whose entire output is a count is unreadable. Verify `buckets_source` is set on ALL tick paths, not just the ones the author tested. Enumerate the paths and check each.

4. THE SILENT-NO-OP QUESTION (explicitly asked): **is there still a path where a host arms a schedule and nothing happens, silently?** Think adversarially. Consider: the temporal driver selected but no worker running (is that disclosed at arm time AND at tick time?); a schedule armed against a workflow type nothing serves (the NOT SERVED disclosure); a seam unbound so the tick refuses (is the refusal NAMED and visible to the operator, or does it land in a log nobody reads?); `NullSchedulePublisher` still silently no-oping for a seam; a schedule whose tick throws and is swallowed by Temporal's retry policy; `--install` succeeding but the workflow type being a typo. Enumerate every path you can find where arming succeeds and firing silently does nothing, and for each say whether it is DISCLOSED or SILENT.

5. IS THE TEST ABLE TO FAIL? Read tests/Store/{TemporalWorkerRegistrationTest,ScheduleWorkerCoverageTest,WorkerSeamBindingsTest,WorkerTickReachabilityTest,StoreMaintenanceWorkerActivityTest}.php, tests/Console/WorkerEntryPointTest.php, tests/Laravel/TstoreScheduleArmingTest.php, tests/Store/StoreMaintenanceScheduleSpecTest.php. Note: these are large (577-743 lines each); if you delegate the reading of individual test files to your own subagents, that is appropriate given the volume — but YOU must synthesize the answer. For each claimed behaviour, is there a test that would go RED if the behaviour were removed? Distinguish genuine (real class exercised, real assertion on real state) from self-confirming (asserts a source string, or asserts a fake's own value, or a count with no content — note the project explicitly rejected `count($types) === 6` in favour of naming the exact list).
KNOWN AND ACCEPTED: commit 89262667 (the commit after c536d77b) documents that the phpunit mirror tests/Standalone/PlainPhpLoadTest.php and the smoke check bin/standalone-smoke.php DUPLICATE the served-type list, that they have now drifted TWICE, and that the author DELIBERATELY declined to add a local guard because the guard poisoned itself (a string scan matched the container seam keys, and narrowing the filter made the filter's own comparison strings become literals in the scanned file). Assess: is that reasoning sound, and is the current state consistent (do both files list the same six types)? If you think the duplication is now a live risk worth reporting, say so as a finding with file:line — but recognise the author already disclosed and reasoned about it, so this is at most a LOW/informational point unless you find it is actually broken now.

6. IS THE REMAINING LIMIT STATED WHERE AN OPERATOR WOULD READ IT? The known gaps (`ACKNOWLEDGED_UNSERVED` mechanisms, the two deliberately-uninvented jobs, the require-DEV SDK refusal, the default-refuses posture) — are they in source docblocks, docs/, and CHANGELOG.md where a host operator would read them, rather than only in commit messages?

REPORT BACK in exactly this structure:
- 2350ff61: VERIFIED / PARTLY VERIFIED / NOT VERIFIED — evidence + what must change
- 8e6b8c9e: VERIFIED / PARTLY VERIFIED / NOT VERIFIED — evidence + what must change
- 9c44f927: VERIFIED / PARTLY VERIFIED / NOT VERIFIED — evidence + what must change
- c536d77b: VERIFIED / PARTLY VERIFIED / NOT VERIFIED — evidence + what must change
- `--buckets` precedence: implemented as described / NOT (with the exact conditional and file:line, and specifically whether "payload present but empty" is distinguished from "payload absent")
- `buckets_source` on every tick: yes/no, with the paths you enumerated
- Silent no-op paths: enumerate each, DISCLOSED or SILENT
- Test able to fail: per-claim, genuine or self-confirming, file:line
- Limits documented where an operator reads them: file:line
- 89262667 duplication: sound reasoning / unsound; currently consistent or not

Be specific and proportionate. A MEDIUM finding must be a real inconsistency, not a stylistic preference. If a claim holds, say so briefly in one line and move on — a pass that invents problems is as useless as one that misses them. Reason from source; do not run the test suite.

I'll start by orienting myself in the repo and reading the four commits.

Now I'll fan out test-file reading to subagents while I verify the source claims myself.

Now my own source verification. Starting with the arming call sites:

Found something worth pinning down. Let me verify the backup arming line and check the CHANGELOG.

Found a concrete defect. Let me pin it precisely.

Confirmed a real defect. Let me verify the surrounding test claim and check the app-call disclosure.

Confirmed a real docblock-vs-code contradiction. Let me verify the remaining pieces and collect the other subagents.

Found a second, more serious issue. Let me verify the app-call disclosure claim precisely.

The duplication is currently consistent — six identical types in both files. Let me collect the remaining subagents.

`buckets_source` appears on exactly one return path in production code. Let me confirm there is no other tick path and check the collect.

The precedence is confirmed empirically. Let me collect the remaining subagents.

Note: no test asserts `buckets => []` (payload present but empty) — the exact "wins even when empty" case. Let me collect the remaining subagents.

I have enough on the source side. Let me collect the last two subagents.
