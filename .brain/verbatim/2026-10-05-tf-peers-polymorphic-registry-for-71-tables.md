You are lane `TF-PEERS`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land the `tf_peers` polymorphic registry so the 71 tables carrying a `{base}_type` + `{base}_id` pair can resolve their parent through a registry both arms point at.

**L1 contract — what you owe and what you must NOT do.** You owe exactly this task, end to end. You must NOT expand into the single-parent FK-family migrations (sibling lanes own the `0008xx` stems), must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php`, must NOT edit the fixture-group files. You MAY nest subagents (L2); their level is one rung below yours.

## ⛔ READ THIS BEFORE YOU WRITE ANY CODE — IT IS THE WHOLE POINT OF THIS TASK
The plan warns:

> **This is the task most likely to be wrong if attempted as one pass.** 71 tables need BOTH a registry row written by the ingest path AND the FK. **A registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data**, the opposite of "insert without error".

So **Step 1 below is not a formality — it is a STOP CONDITION with real teeth.** If the population count comes back zero, **STOP and report that.** Do not create the FK. Do not "make it work by also writing rows in the test". An empty registry plus an FK is a database that rejects real data, and that is strictly worse than the state you found.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php` (does not exist yet)
- `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`
- `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php`

The stem `001000` is reserved for you and is yours alone.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — "Task 6 — Phase 4.3: `tf_peers`, the polymorphic registry", in full.
2. `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` — the measured work-list; it carries the 71-table / `{base}_type` + `{base}_id` measurement.
3. `src/Schema/Mirror/MirrorRelationPlan.php` — supplies `fromConnection()`, `singleParent()`, `polymorphic()`, `unconstrained()`, `counts()`. **`polymorphic()` is your entry point.** Note the plan's warning in Step 3 below about the excuses it holds.
4. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE** for a derived-helper migration (no hand-written leg lists).
5. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the gate template with the mandatory control half.
6. `tests/MySql/MySqlTestCase.php` — `migratedMysqlConnection()`; and `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` for the 1452 + control-half pattern.

## STEP 1 — PROVE THE REGISTRY IS POPULATED BEFORE CONSTRAINING ANYTHING AGAINST IT
Ingest a fixture carrying several peer shapes, read the registry back, expect **one row per distinct `(peer_type, peer_id)`**.
- **If the count is ZERO, STOP.** Report it as the finding, with the command that measured it. That is a legitimate, valuable outcome for this task — it is NOT a failure to report as blocked, and it is NOT something to paper over.
- Establish first whether an ingest path that writes such a registry **already exists** in the codebase, or whether you must add it. Measure, do not assume: grep the ingest/mirror write path for an existing peer-registry write, and for the `{base}_type` / `{base}_id` column convention on the 71 tables.

## STEP 2 — ADD THE FKS ONE FAMILY AT A TIME, each with a green ingest test first
Not one bulk pass. Each family: green ingest test → then its FKs → then the MySQL 1452 + control-half pair. Report per family.

## STEP 3 — KEEP EVERY STILL-UNROUTED RELATION'S EXCUSE CURRENT
The plan is precise about a trap here:
> The anti-rot gate asserts the excuse **exists**; it does not assert it is still **true** — so **re-run the population count each time.**

So an excuse in `MirrorRelationPlan` that is stale is invisible to the gate. **Re-measure and report which excuses are still true and which are not.** Do not delete an excuse to make a count look better.

## THE FOUR GLOBAL RULES (they bind you too)
1. **A hand-written join column list is FORBIDDEN.** Derive legs from the schema / `MirrorRelationPlan`, never transcribe them.
2. **Never widen or narrow a primary key to make a constraint fit.** If a relation cannot be constrained without a key change, leave it out, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half** — the same operation where the constraint is absent, required to behave differently.
4. **Discover, do not transcribe.** Every table name comes from the measured schema or `polymorphic()`.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
Confirm each test fails for the RIGHT reason before implementing. A test that was supposed to be red and came back green guards nothing.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
- **Long runs belong in GitLab CI** via `glab` (host `gitlab.pubg-sell.ir`). Background long work; do not sit on a terminal.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- **A fix to an already-shipped migration lands in a NEW file.** Check `git cat-file -e <tag>:<path>` first.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock.
- **Stage nothing, commit nothing.** Never `git add -A`, never `git commit`, never `git stash`, never force-push, never rebase. Sibling lanes' in-flight files are in the tree right now.
- **Never read `.env`, never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Never print a session value, a real `access_hash`, or a real DB password.
- **A new `tests/` directory must be registered in `phpunit.xml.dist`** or `tests/Concerns/TestSuiteRegistrationTest.php` fails. You are adding to the EXISTING `tests/MySql/`, which is registered — verify rather than assume.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you.

## REPORT BACK
- **Your Step 1 verdict, stated first and plainly**: is the registry populated or not, with the command that measured it and the row count. If it is zero, say so as your headline and explain what you did NOT do as a result.
- Whether an ingest path writing the registry already existed, or you added it — with the evidence.
- Your measured table count for the `{base}_type` + `{base}_id` shape, with the command. **Re-derive it; a previous dispatch produced counts that did not reconcile.**
- Per family: the green ingest test, the FKs added, and the MySQL 1452 (`$e->errorInfo[1]`, the DRIVER slot) plus control half.
- **Which excuses in `MirrorRelationPlan` are still TRUE and which are now STALE**, with the re-measurement that shows it.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your files, and confirmation you touched nothing else.

I'll start by reading the required context in order.

Now let me dispatch the two independent Step-1 measurements in parallel (L2 lanes).

Three measurements in. The Step1 verdict is taking shape. Let me verify the decisive structural blocker myself while dispatching the Step3 excuse re-measurement.

The `tf_channels` finding is decisive. Let me measure it hard, and write the RED test in parallel.

Now let me write the RED test while that runs.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. No artifact of yours landed yet (no 2026_10_04_001000_* migration, no Polymorphic* tests). Pick your ORIGINAL task back up where you stopped. Reminder of the stop condition: STEP 1 is to prove the registry is POPULATED before constraining anything — if the population count is ZERO, stop and report that as your headline finding; do not create the FK against an empty registry. Also: the tree now has 52 migrations (many FK families landed), and the endpoint fixture backlog is complete, so re-derive your 71-table polymorphic measurement rather than trusting the earlier figure.

Both lanes were killed by the parent-turn400. Resuming the same task_ids rather than re-dispatching.

Decisive: `tf_chats.ctors` includes `channel`+`channelForbidden`, and `tf_channels` is absent from the catalog entirely. Let me check the resumed lanes and then write the RED test.

Both resumed lanes are alive. Now the RED test — the Step-1 stop condition.

RED for the right reason. Now let me measure the decisive question — whether a registry can be derived from the arms at all.

Two lanes converge on a critical finding. Let me re-derive the table count myself on the current dial and measure the tautology.

71 re-derived independently. Now fix the tautology probe — SQLite needs Laravel's Blueprint rebuild, as the real migrations do.

Decisive result: the FK is **not** a tautology — it fires on an absent registry row. Let me independently verify the bigger claim — that the 8 polymorphic relations don't need the registry at all.

Independently confirmed: **0 of 8** polymorphic relations need `tf_peers`. Now the MySQL half — SQLite is not the target engine.

Clean — only my test file plus two sibling-lane probes. Now the MySQL test.

Parse errors are gone; only the missing `Connection` import remains.

I defined `seedParentPeer()` but never call it — the cascade half would fail for the wrong reason. Let me fix.

The scratch database doesn't exist — the track user needs its grant. Let me provision it as the work-list instructs.

The scratch DB is shared across lanes — a sibling dropped it mid-run. Let me use a lane-private database.

Each test re-migrates the whole 52-file dial on InnoDB — slow but progressing (2 errors shown, 3rd running). Let me check the SQLite half meanwhile.

A sibling lane's `000900` migration was mid-rewrite during my run (it had a real3780 signedness defect and was then removed). Let me re-run on the settled tree.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your two test files landed (tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php, tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php) but NO 2026_10_04_001000_* migration exists — consistent with your Step 1 stop condition, which is correct behaviour. Pick your ORIGINAL task back up and give me the Step 1 verdict as your headline: IS THE REGISTRY POPULATED OR NOT, with the command that measured it and the row count. If it is zero, say so plainly and explain what you did NOT do as a result (no FK against an empty registry). Also: the tree now has 52 migrations and the fixture backlog is complete, so re-derive your polymorphic table measurement rather than trusting the earlier 71 figure. If population is proven, continue with the FKs one family at a time.

A run is still going. Let me re-derive the polymorphic count on the current 52-migration dial — the key number the parent asked me to re-verify.

71 re-derived independently on the 52-migration dial — reconciles with both earlier lanes.
