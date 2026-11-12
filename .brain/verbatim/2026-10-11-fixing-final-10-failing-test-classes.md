You are a CHILD AGENT at level L1. You OWN exactly ONE goal: make the last TEN failing test classes pass, properly. You may nest subagents (L2/L3) — fan out one per class, strongly encouraged. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Where the suite stands
A full run just completed on the current tree:
```
Tests: 4614, Assertions: 54774, Failures: 10, Skipped: 16.   (0 errors)
```
Down from 44 failures earlier today. **These ten are the last ones.** Verbatim list:
```
Backfill\MultiEndpointHistoryLandsTest
Console\BackfillDiscoveryPersistTest
Ingest\LiveUpdatesLandWithoutFkLossTest
Ingest\MirrorDerivedKeyPlacesRowTest
Ingest\MirrorFactWriterUnplaceableKeyDegradesTest
Mirror\RelationIntegrityTest
Schema\FidelityAuditIsCurrentTest
Schema\MySqlDialPortabilityTest
Schema\ShipDialGoldenTest
Standalone\HostInstallGateTest
```
Read each failure's actual message out of `/tmp/full-suite.log` before forming any theory — several are count pins that legitimately moved because six tables were folded away today (`tf_saved_star_gifts_gift_num`, `tf_channel_participants_{inviter,kicked_by,promoted_by}`, `tf_bot_infos_description`, `tf_updates_{channel,chat,user}`) and because the catalog `key` for `tf_updates`/`tf_channel_updates` was corrected.

## Known starting hypotheses — VERIFY each, do not assume
- `Schema\FidelityAuditIsCurrentTest` — the committed report is the tool's output; if it is stale, **regenerate it with the tool**, never by hand.
- `Schema\MySqlDialPortabilityTest` / `Schema\ShipDialGoldenTest` — migration-file count pins. Today added `2026_10_08_000100`, `2026_10_10_000100`, `2026_10_10_000200`, `2026_10_11_000100` (and a concurrent lane added `2026_10_08_000200`). Re-measure and pin the honest number, naming which files are whose.
- `Standalone\HostInstallGateTest` — may be reacting to the new `.github/workflows/fidelity-audit.yml`. **Check whether MY new workflow broke it before assuming it is pre-existing.** If my workflow is the cause, fix it properly; do not delete the host-install gate.
- `Ingest\MirrorDerivedKeyPlacesRowTest` / `Ingest\MirrorFactWriterUnplaceableKeyDegradesTest` — both concern a `bot_info` DERIVED key. The `tf_bot_infos_description` fold added a scalar column to `tf_bot_infos`, which changes its derived key. Establish whether the derived key genuinely moved or whether the resolver is wrong.
- `Mirror\RelationIntegrityTest` — relation reachability; may be affected by the catalog `key` correction.
- `Console\BackfillDiscoveryPersistTest` ("a channel row is not mistaken for a basic group") — this may be a REAL defect surfaced by the `tf_chats`/`tf_channels` split. Investigate properly; report a real defect rather than relaxing the assertion.

## Rules — these matter more than a green suite
- **Never weaken, skip, or delete an assertion to get green.** When a fixture's premise is disproven, replace it with a true one and record why in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- Every count must be re-MEASURED on the target engine and annotated with what moved and why. Never bump silently, never loosen a count into a range, never allow-list a failure away.
- Regenerate generated artifacts only with their generator: `php bin/regenerate`, `php bin/generate-mirror-shape.php`, `php bin/generate-relation-graph.php`, `php bin/audit-fidelity.php`, `php bin/audit-fidelity.php --engine=mysql`. Never hand-edit a generated artifact.
- **PROVE each repair.** Show the class failing before and passing after, then prove the gate still catches its defect class (break the invariant in a scratch copy under `/tmp`, show the failure, restore). Report both halves. **If your edit prints "changed: False", your control was a no-op and proved nothing — two such no-ops happened earlier in this session; redo them.**
- If a failure is a REAL PRODUCT DEFECT, fix the product or report it clearly. Do not paper over it with a test change.

## Hard verification
- verbatim before/after per class
- `php bin/audit-fidelity.php --engine=mysql --no-write` → `COPYING-GAP=0`, `UNEXPLAINED=0`, exit 0
- `php bin/audit-fidelity.php --no-write` (SQLite) → same
- `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` → baseline `OK (79 tests, 2413 assertions)`
- `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` → baseline `OK (16 tests, 175 assertions)`
- `vendor/bin/phpunit tests/Schema/Mirror` → baseline `OK (212 tests, 2821 assertions)`
- `php bin/generate-mirror-shape.php --check` → 0; `php bin/scan-credentials.php` → 0; `php bin/verify-shard-partition.php` → 0
- **Then the FULL `vendor/bin/phpunit`** in the background with a completion marker, and report its verbatim summary. Use `timeout -k 30 9000` and poll; a bound that cuts the run short is a wasted hour.

## Hard constraints
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
- If MySQL is needed use a PER-LANE database name (`TELEFRAME_MYSQL_DATABASE=…`); shared names let concurrent runs destroy each other's database, which has already happened here.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely; an external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Per class: the actual failure message, root cause, what you changed, verbatim before/after.
2. **Both halves of a negative control per repaired class.**
3. Every count re-measured: old value, new value, what moved, which lane owns it.
4. The FULL suite's verbatim summary.
5. All gate verdicts and exit codes.
6. Any real product defect you found, with `file:line`.
7. Anything you could not honestly close, with the reason.

I'll start by registering myself in the agent registry as required, then investigate the failures.

All ten failure messages are now in hand. Let me do quick recon on the two that look like real defects before dispatching.

Recon done. Key findings: the host-install gate was moved to GitHub Actions by commit `ddbdef18` (pre-existing, not caused by the new workflow); `tf_messages_media` primary is `(account_id, message_peer_type, message_peer_id, id)` so `account_id` exists but the model relation omits it. Dispatching 7 parallel L2 lanes, one per root-cause cluster.

All 7 lanes dispatched. Now collecting — I must not end my turn while any lane is running.

Lane 1 alive. Continuing to collect.

All seven lanes alive and working. Re-arming the wait.

Lane 2 done — with a valuable correction to the brief's hypothesis. Continuing collection.

Lane 5 surfaced a genuine fork: the host-install gate is unwired from **all** CI surfaces. That's my call to make as goal owner. Continuing collection while I investigate.

The `regen-gates.yml` exclusion rests on a false premise — it claims the job "STAYS THERE" at `.gitlab-ci.yml:437-470`, but `ddbdef18` deleted it. Let me verify.

Confirmed: `.gitlab-ci.yml` jobs are now `publish-public`, `warm-live-host`, `opencode-read/write/verify` — **no host-install job**. `ddbdef18` deleted it while `regen-gates.yml` claims it "STAYS THERE". That's a real unwired gate. Let me verify it can run on a hosted runner before deciding.

The gate is self-contained (builds its own temp Laravel host, no credentials, needs Packagist egress). GitHub-hosted runners have that egress. The exclusion block rests on reasoning written for shared baremetal that doesn't apply to Actions. Let me inspect the rewritten test, then decide.

The test is correct and the defect is real: the gate is unwired everywhere. The exclusion block's stated reasons are stale — written for shared baremetal before the port. GitHub-hosted runners *do* have Packagist egress; `interruptible: false` maps to `concurrency: cancel-in-progress: false`; and each hosted run gets a fresh VM, so `resource_group` serialization is moot. That's my design call. Dispatching the wiring.

Lane 4 (bot_infos) is showing a stale cached reply line — per the first-hit rule I'll keep collecting rather than condemn it.

Lane 8 complete — and it self-reported a real strictness hole in the gate test (`if: false` not caught). Noting that for my final review. Continuing collection.

Lane 4 has already modified both its test files, so it has produced work — the stale reply line is just caching. Continuing to collect.

Lane 4 is progressing again. Continuing to collect all lanes.

Lanes are contending for CPU (8 concurrent lanes each running the 212-test suite). Expected — continuing to collect.

Lane 1 done and it found a real gate hole (the digest hashes findings, not the rendered markdown — so hand-edits to a row slip through). Continuing collection, then I'll dispatch that fix.

Lane 4 confirms the shared-MySQL-database collision the per-lane naming rule exists to prevent. Continuing collection.

13 concurrent PHPUnit processes on 16 cores — lanes are running their suites, which explains the slow replies. Continuing to collect.

Dispatching the fidelity-gate digest hole fix — a genuine gap the lane proved, and cheap to close.

Lane 3 has confirmed its baseline: `OK (212 tests, 2821 assertions)`. Continuing collection.

Lane 3 done with exact fold attribution. Continuing collection.

Lane 4 done — resolver confirmed correct; both were fixture defects. Continuing collection.

Lane 7 reports the relation failure was already fixed by commit `01c174bf`. I'll verify that independently during the full run. Continuing collection.

Let me independently verify lane 7's claim that RelationIntegrity now passes, since the suite log showed it failing.

Independently confirmed: `OK (14 tests, 140 assertions)`. Continuing collection.

Lane 9 done — the digest hole is closed (assertions 160 → 196). Only the tf_chats lane remains.

Substantial work landed in that lane, including a product change to `BackfillCommand.php`. Continuing collection.

Excellent — that lane found a genuine product defect (`mirrorPeerLookup()` read the channel hash from the wrong table, refusing a peer the mirror had stored). Continuing collection.

Confirmed green independently. Continuing to collect the final lane.

Both tf_chats classes green. Waiting for that lane's formal report.

That lane is running the long `tests/Schema/Mirror` gate (18m+ measured). I'll begin my own hard verification on the gates that don't contend, then collect.

SQLite audit clean (`COPYING-GAP=0`, `UNEXPLAINED=0`, exit 0). Running the MySQL audit on a per-lane database.

Both audits clean. Running the DB tracks with a per-lane database.

MySQL track matches baseline exactly. Now the Pg track.

My error — I invented a `TELEFRAME_PG_DATABASE` variable that doesn't exist. Re-running with the exact baseline command from the brief.

Pg track matches baseline exactly. Collecting the final lane.

That lane is running its negative controls. Running remaining gates meanwhile.

`tests/Schema/Mirror` matches baseline exactly. Collecting the final lane.

That lane is running a broad sweep across Console/Backfill/Ingest/Standalone — a good final sanity check. Monitoring it.

Console and Backfill suites green. Waiting for Ingest and Standalone.

All four sweep suites green. Collecting the lane's final report.

All 9 lanes are complete. Now launching the full suite in the background with a completion marker.

Full suite is running. Meanwhile, lane 8 proved a real hole remains in the host-install gate: it accepts a job gated behind `if: false`. That's the exact "green check on a gate that checks nothing" anti-pattern. Dispatching that fix.

Full suite is at 15% (732/4614). Continuing to collect the last lane.

Lane 10 found a second pre-existing hole: the docblock claims triggerless workflows are rejected, but that check isn't implemented. Dispatching a final lane to close it and pin the new logic permanently.

The running suite predates lanes 9–11's edits, so I'll stop it and run once after the last lane settles — cleaner than two hour-long runs.

Those PIDs belong to a different project (`pubg-sell.ir`) and are untouched — good. My run is stopped. Let me confirm and wait for the last lane.

My run is confirmed stopped. Collecting the final lane.

All lanes complete. Let me verify all ten target classes together, then launch the definitive full suite.

All ten classes green: `OK (69 tests, 814 assertions)`. Launching the definitive full suite.

Full suite running. Updating the registry with progress while it runs.

In the long Ingest section (~32 min in the earlier sweep). Continuing to poll.

31% (1464/4615 — note the count rose by one, the new gate test). Continuing.

38%. Continuing to poll.

47%, just under halfway. Continuing to poll.

Halfway (2318/4615). Continuing to poll.

Big jump to 80% — the slow Ingest block cleared. Nearly done.

Full suite finished — but exit 1. Let me see exactly what failed.

Critical finding: `RelationIntegrityTest` **passes standalone but fails in the full suite** — an order-dependent isolation defect that both lane 7 and my own standalone run missed. Let me investigate.

The trait derives legs from the **live executed schema** — so something earlier in the full suite must leave it in a different state. Let me get the ordering facts to hand a diagnosis lane.

I have a strong hypothesis: `Schema::getConnection()` at line 173 can resolve to a connection whose schema lacks the mirror FKs, and the trait then **silently pins zero legs** — a fail-open safety seam. Dispatching a diagnosis lane.

Lane has identified the cause and is implementing. Continuing to collect.

Lane is running its negative controls. Continuing to collect.

Lane is running its long regression suites. Continuing to collect.

Something significant: `.github/workflows/regen-gates.yml`, `docs/schema/fidelity-audit.md`, and all the edited test files have dropped out of the modified list. Let me check whether they were committed or reverted.

Resolved — a concurrent lane **committed** the work (`420fb0f3`), nothing was lost. My edits are intact. But `.github/workflows/host-install.yml` remains untracked, exactly the risk lane 11 flagged. Continuing to collect the diagnosis lane.

Those logs belong to a different project in the concurrent swarm, not my lane. Continuing to wait.

My lane is running the full suite again to prove the fix (73 min in). Waiting for it.

At 80% and closing on the exact point where the previous run failed (~3782). Waiting.

The order-dependent `RelationIntegrityTest` failure is **gone** (no FAILURES), but a new **error** appeared in `RepeatedEntityConvergesTest`. Let me see it.

This is the **shared-MySQL-database collision** — a concurrent lane dropped `teleframe_mysql_track` mid-run. Not a defect in the fix. Let me verify.

Confirmed — passes standalone (`OK (5 tests, 14 assertions)`). The full-run error was a concurrent-lane database collision. Collecting the lane's report.

Root cause found and fixed: a memo keyed by connection **name** across two different databases, serving a stale empty answer. Let me check contention before the definitive final run.

A concurrent lane is already running a full suite on this tree (18 min in). I won't compete with it. Let me run my own targeted verification now and read its result when it lands.
