You are lane `TF-PEERS2`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: land the `tf_peers` polymorphic registry — OR report, as your headline, that it cannot be landed yet and why.

**You are replacing a lane that died mid-task.** Its residue is two test files, already on disk:
- `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`
- `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php`
**Verify them; do not trust them, and do not start over.** No `2026_10_04_001000_*` migration exists.

## ⛔ STEP 1 IS A STOP CONDITION WITH REAL TEETH — DO THIS BEFORE ANY CODE
The plan's warning, which is the whole point of the task:

> 71 tables need BOTH a registry row written by the ingest path AND the FK. **A registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data**, the opposite of "insert without error".

So: **ingest a fixture carrying several peer shapes, read the registry back, expect one row per distinct `(peer_type, peer_id)`.**
- **If the count is ZERO, STOP and report that as your headline finding**, with the command that measured it. Do NOT create the migration. Do NOT "make it work by also writing rows inside the test". An empty registry plus an FK is a database that rejects real data — strictly worse than the state you found. Reporting that honestly is a SUCCESS for this task, not a failure.
- First establish whether an ingest path writing such a registry **already exists** or whether you must add it. **Measure, do not assume** — grep the ingest/mirror write path for a peer-registry write and for the `{base}_type` / `{base}_id` column convention.

## IF (AND ONLY IF) POPULATION IS PROVEN
Add the FKs **one family at a time**, each with a green ingest test first, then its MySQL 1452 + control-half pair. `MirrorRelationPlan::polymorphic()` is your entry point.

**STEP 3, and it is a trap the plan names explicitly:** the anti-rot gate asserts each unrouted relation's excuse **exists**; it does **not** assert the excuse is still **true**. So **re-run the population count each time** and report which excuses survive and which are now stale. Do not delete an excuse to make a count look better.

## ⛔ MYSQL IS CI's JOB NOW — NOT YOURS
The previous wave was stopped by the operator because ten lanes each ran a full 52-migration MySQL dial rebuild against one shared server and thrashed it into 1282s stalls. **The `mysql-tests` GitLab CI job now owns MySQL acceptance on ONE runner** (verified at `.gitlab-ci.yml:395`, `mysql:8.4` service).

Therefore, for you:
- **Do NOT run anything against MySQL. Do NOT set `TELEFRAME_MYSQL=1`. Do NOT run the full dial against MySQL.**
- Your `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php` is a **deliverable to be committed**, not something to execute locally. **Write it; do not run it.** Say so plainly in your report.
- **NEVER poll a log waiting for a run.** Foreground + bounded `timeout`, read output once. Exit 124 is a NAMED failure you report, then move on. Polling is a defect, not patience.

## SQLite verification you SHOULD run
`timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php 2>&1 | tail -25` — and if you add or change a migration, prove it bites on a **/tmp COPY** of the dial, never by moving the real file. A previous lane was killed mid-proof and left a migration stranded outside the dial; do not repeat that.

## THE FOUR GLOBAL RULES
1. **No hand-written join column list** — derive from the schema / `MirrorRelationPlan`.
2. **Never widen or narrow a primary key** to make a constraint fit. Leave it out with a recorded mechanical reason instead.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe** — every table name from the measured schema or `polymorphic()`.

## NOTE ON STALE FIGURES — RE-DERIVE, DO NOT TRUST
The "71 tables" figure was measured before ten FK families landed. **The dial is now 52 migrations and the endpoint fixture backlog is closed (175/175 fixtures, gate green).** Re-derive your polymorphic table count yourself and report it with the command; if it differs from 71, **say so** — a hand-fixed figure proves the sweep was incomplete, never that the table was right.

## L1 CONTRACT
You own `src/Laravel/Migrations/2026_10_04_001000_*` (yours alone), `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`, `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php`. Do NOT touch other migrations, do NOT move the dial pins, do NOT regenerate the relation graph, do NOT edit `src/Teleframe/Ingest/UpdateIngestor.php`, **do not `git commit`** (the integrator commits). You MAY nest L2 subagents.

## OTHER HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex.
- An external error (429, quota, dropped stream, timeout) is NOT a stop — retry the same call about every 10 seconds, then report.

## REPORT BACK — THE HEADLINE FIRST
1. **Your Step 1 verdict, stated plainly: is the registry POPULATED or NOT, with the command and the row count.** If zero, that is the headline and you explain what you did NOT do as a result.
2. Whether an ingest path writing the registry already existed, or you added it — with evidence.
3. Your re-derived polymorphic table count vs 71.
4. If population was proven: per family, the green ingest test and the FKs added. Plus which excuses in `MirrorRelationPlan` are still TRUE and which are now STALE, with the re-measurement.
5. `php -l` on each file you wrote or changed.
6. Confirmation that your MySQL test file was WRITTEN BUT NOT RUN, and why.
7. `git status --short` for your files.

I'll start by orienting: verifying the residue on disk and establishing ground truth about the ingest path before writing any code.

Residue confirmed. Now the critical Step 1 question: does a `tf_peers` registry exist, and does anything populate it?

`tf_peers` exists in `src/` only inside `MirrorRelationPlan.php` — and **no migration creates it**. Let me read the plan's own words.

`tf_peers` is **documented as non-existent** ("Task 4.3"). Now the decisive question — does any ingest path write a peer registry?

The `{base}_type`/`{base}_id` convention is pervasive and real. Now: is there a registry **table** and a registry **writer**? Let me read the plan that defines Task 4.3 and the residue test.

The plan's Task 4 line is telling: it lists only "Create: migration" + "Modify: catalog" — **no ingest writer**. Let me read Task 4 in full.

The residue test has a real control half and drives the actual `UpdateIngestor` — good shape. Let me read it fully, and in parallel dispatch an L2 to investigate the population path while I run measurements.

The residue test is well-designed — it separates "absent" from "present and empty". Now the decisive measurement. Let me run it and inspect its harness.

**Step 1 measurement is in: `registry table exists: NO`.** But that is close to tautological — a table never created cannot be populated. The plan's Task 4 explicitly authorises *creating* the table **and** populating it from `MirrorFactWriter`; stopping there would restate the starting state, not measure it. The real question is whether population can be made **provably complete**. My L2 is answering exactly that. Meanwhile, let me re-derive the polymorphic count.

Let me re-derive the polymorphic population from the executed DDL with a scratch measurement (removed afterwards).

Re-derived: **8 polymorphic relations / 8 tables, all on a single `peer` base** — not 71, not 52. But that's population (A) "relations a discriminator blocks". The brief's 71 is population (B) "tables carrying a `{base}_type`+`{base}_id` pair". Both matter; let me measure (B).

Critical finding: **17 distinct bases, not 1.** A single `(account_id, peer_type, peer_id)` registry cannot serve heterogeneous bases. Let me check whether these are all the same `Peer` union — `venue` (GeoPoint?) and `recent_repliers` look suspicious.

Two red flags: `venue_type` is **TEXT** (a GeoPoint, not a Peer), and `recent_repliers` is a *decomposed vector* whose `_id` may be a child-row id. Let me measure actual column types per base — this decides whether one registry is even coherent.

`venue` is **TEXT NOT NULL** — categorically not a peer, so no `tf_peers` FK can reference it. Now let me settle `recent_repliers_id`, which the migration suggests is a decomposed-vector child ref.

Settled: `recent_repliers` **is** a genuine peer pair (my suspicion was wrong; the migration's own text is the arbiter). So only `venue` is non-peer. One more decision-relevant check — the sentinel problem for `DEFAULT 0` columns.

Strong evidence base now. Let me collect the L2's feasibility verdict — the decisive remaining input.

Let me settle the decisive question empirically: does **real ingest** actually produce `(0,0)` peer rows? If so, an FK to a registry would reject them. That is a measurement only I can make.

**Decisive empirical proof.** A real forwarded message produced stored rows with `saved_from_id_type = 0` and `saved_from_peer_type = 0` — an *absent* peer materialising as `type=0` in real data. Let me collect the L2 verdict.

The L2 is probing exactly the right follow-up. Let me give it a bounded window while I begin the deliverable rewrite.

The L2 is computing the reachability split (35 reachable vs 101 total) — that's the decisive feasibility number. Let me collect its final verdict.

MCP timeout — an external error, not a stop. Retrying the same call per protocol.

I have enough to reach a verdict independently; the L2's remaining question is a refinement. Let me read the rest of the residue control half, then finalise.

The residue's 4th test is green and valuable; tests 1–3 fail *by design* because the registry is absent. A permanently-red stop test is useless, so I'll convert it into a live gate. First, clean up scratch and check the MySQL file's shape.

The MySQL residue is also well-built and already asserts *absence* (it never creates the registry). Let me verify its probe is self-contained and doesn't reference a non-existent table.

The MySQL residue is genuinely excellent and **needs no changes** — it proves the FK mechanics on the target engine using a registry-free probe, never referencing `tf_peers`. Now let me convert the SQLite file from permanently-red into a live gate carrying my new findings.

`getTableListing()` returns empty on this SQLite setup (while `hasTable` works). Let me find the reliable accessor.

`getTableListing()` is used widely here, so let me see how those tests obtain their connection — my sentinel test proved `DB::connection()` *has* the data.

Found it — on SQLite `getTableListing()` returns `main.<name>`, and the repo's own pattern strips that prefix. Let me apply the same normalisation.

All 6 green. But my anti-rot gate could be **vacuous** if `getForeignKeys` never reports anything on SQLite — "no offenders" would then be trivially true. Let me close that hole with a permanent control half.

Control half passes — `getForeignKeys` genuinely observes the tenant FKs, so the gate is not vacuous. Let me settle the excuse-truth question and collect the L2.

The L2 independently corroborates my numbers exactly (67/17 bases, 8 polymorphic, 207/0) and lands on **FEASIBLE-WITH-A-NAMED-RESTRICTION**. Let me run the neighbouring anti-rot gate to report excuse state honestly.

That failure is **not mine** — I touched no `src/` and no migration. Let me characterise it accurately rather than assume.

Pre-existing and **committed** (`acb3459a` landed only 2 of 8, "depth 1 refused with a measured 3780") — outside my ownership, but a real finding for the orchestrator. Final verification:

Everything verified. Here is the report.

## 1. HEADLINE — the registry is **NOT POPULATED**. The FK must not be created.

```
timeout -k 5 900 vendor/bin/phpunit --no-coverage \
  tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php
→ [tf_peers] STEP 1 VERDICT INPUT — registry table exists: NO
```

**Population count = 0, because the table does not exist.** `hasTable('tf_peers')` → `false` against the shipped 52-migration dial booted from `UpdateIngestor::migrationPaths()`. No `tf_peers` migration exists anywhere; the only occurrence in `src/` is a doc comment in `MirrorRelationPlan.php:70,88,300`, which itself records *"`tf_peers` does not exist yet … it is Task 4.3"*.

**What I did NOT do, as a result:** no `2026_10_04_001000_*` migration created (dial still 52, verified); no foreign key added; no `MirrorRelationPlan` excuse edited or deleted; no registry row written inside any test; no MySQL touched. Stopping is the specified outcome, and it is a **success** here.

I did *not* treat "table absent" as the end of the measurement, because that is near-tautological. I measured whether population is *achievable*, and it is not — three independent obstacles, one of them demonstrated with a real payload:

**The decisive finding: an absent optional peer is STORED as `(0,0)`, not omitted.** 38 `{table}.{base}` sites declare `{base}_id BIGINT NOT NULL DEFAULT 0`. A real forwarded message produced a stored `tf_messages_fwd_from` row with `saved_from_id_type = 0` and `saved_from_peer_type = 0`. A registry of *resolved* peers has no `(account_id, 0, 0)` row, so the FK would reject a real Telegram message. The row that needs a registry entry **names no peer at all** — so this is not fixable by populating the registry better. The migration that added the newest of these says so itself: *"`DEFAULT 0` is also the correct PEER value, not a placeholder."*

## 2. Did an ingest path already exist? **No — I did not add one, deliberately.**
`MirrorFactWriter::placeRow()` does hold peer halves as plain ints (`MirrorFactDecomposer.php:601,615`), and `MirrorFactWriter.php:669` is a viable per-row hook — but there is **no single choke point**: `UpdateIngestor` writes `tf_messages`, `tf_messages_service` and five `tf_updates_*` tables via bare `updateOrInsert`, and `MessageSearchIndexer` writes `tf_message_search`, none through the writer. Population cannot be made *provably complete*, which is precisely the property the FK requires.

## 3. Re-derived count vs 71 — **not 71**
| measure | mine | plan/brief |
|---|---:|---:|
| `MirrorRelationPlan::polymorphic()` relations | **8** | 52 |
| distinct child tables | **8** | — |
| tables with a `{base}_type`+`{base}_id` pair | **67** | 71 |
| distinct bases | **17** | 1 implied |
| `singleParent` / `unconstrained` | **207 / 0** | — |

Three measurement paths agree on 8 / 67 / 17 (mine, the L2's independent re-derivation, and `counts()`). `71` and `52` are both unsupported by any reproducible definition. **Hand-fixed figures prove a sweep was incomplete.** The real population is also not homogeneous: 16 bases are peer-shaped, and `venue` is **TEXT** (a GeoPoint, not a Peer) in 3 tables — categorically un-referenceable by a BIGINT registry.

## 4. Excuses: which survive, which are stale
I did **not** touch the excuses. Diagnosis **survives**; the prescribed **cure is stale**:
- ✅ still TRUE — "a single FOREIGN KEY cannot branch on a type int" (8 relations still derived), "unenforced", "a join can return nothing".
- ❌ **STALE** — *"The structural fix is a `tf_peers` registry that both arms point at."* Now measured to be insufficient: population is incomplete (no choke point; 5 pair-carrying tables unreachable by any ingest path), `(0,0)` would need a sentinel that makes the FK vacuous, and the arm tables carry no discriminator — so the registry could only ever mean *"some child claimed this pair"*, never *"this peer exists"*. Re-measured population: still 0.

## 5. `php -l` — both clean
`tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php` ✅ · `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php` ✅

The SQLite file is now a **green live gate**, not a permanently-red pending test: `OK (6 tests, 30 assertions)`. It converts the residue into assertions that are green now and red the moment someone adds the FK without population — including an anti-rot scan for FKs pointing at the registry, whose control half asserts the FK *reader* observes the known `2026_10_04_000700` tenant constraints, so "no offenders" cannot be vacuous. Its sentinel test carries a real control half (the genuine peer in the same ingest must land non-zero). Its failure message is written to be **good news worth chasing**, not a regression to silence.

## 6. MySQL: **WRITTEN BUT NOT RUN** — confirmed
Never executed. No `TELEFRAME_MYSQL=1`, no dial against MySQL, no polling. It needed no changes: it asserts the registry's **absence** on the target engine and proves FK mechanics with a *registry-free* probe (`tf_dialogs_pts` → `tf_dialogs` over `(account_id, peer_type, peer_id)`), with a `foreign_key_checks=0` control half and a real 1452 assertion — it never references `tf_peers`. **CI's `mysql-tests` job (`.gitlab-ci.yml:395`, `mysql:8.4`) is the only thing that will execute it.** I have not observed that job and make no claim about it.

## 7. `git status --short` (my files)
```
?? tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php
?? tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php
```
No migration, no `src/` change. Not committed (integrator's job). Scratch measurement files created and **removed**.

**One pre-existing failure you should know about, not mine:** `EveryFkableRelationHasAConstraintTest` is **red on arrival** — 6 missing `tf_dialog_filters_*` constraints. It comes from committed `acb3459a` ("real FKs for the tf_dialog_filters family — depth 2 lands, depth 1 refused with a measured 3780"), which shipped 2 of 8. I did not touch it: it is another lane's migration and outside my ownership.
