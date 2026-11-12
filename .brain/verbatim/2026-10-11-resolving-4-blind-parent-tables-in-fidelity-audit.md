You are a CHILD AGENT at level L1. You OWN exactly ONE goal (G2 of the main chain): close the fidelity auditor's blind spots — the UNEXPLAINED rows it cannot adjudicate because four parent tables have no usable TL provenance. You may nest subagents (L2/L3) and are encouraged to fan out per-parent. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The state you are improving
```
$ php bin/audit-fidelity.php --engine=mysql --no-write
verdicts  comparisons=52  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=1  UNEXPLAINED=10
```
G2's acceptance predicate is that the audit no longer reports a **blind parent**: `grep 'blind parent'` on the audit output yields **0**. All other verdicts must not regress — `COPYING-GAP` must stay `0`.

The 10 UNEXPLAINED rows are C5 foreign-key edges. The auditor's own text is precise about what they mean and must be respected:
> "this audit holds NO TL type for `<parent>`, so it cannot read what Telegram nests there — that is an absence of evidence in the AUDIT, not a statement that Telegram nests nothing … This row CANNOT distinguish a faithful constraint it failed to read from an unfaithful one, so it may report a gap but it may not recommend destroying a constraint over one"

## The four blind parents
- `tf_bot_infos_description` (2 rows: `…_photo`, `…_document`)
- `tf_store_buckets` (2 rows: `tf_store_media`, `tf_store_objects`)
- `tf_update_routing` (3 rows incl. `tf_update_routing_ack`, `tf_update_routing_date`)
- `tf_updates_pts` (1 row)

There is also **1 read-and-silent** row that is NOT blindness: `tf_channel_participants → tf_channels` — "neither authority states this descent". Handle it too; it must end either attributed or honestly declared.

## A prior lane already investigated all four. VERIFY its reasoning yourself before acting on it — it is a hypothesis, not a finding
- **`tf_store_buckets`** — columns `bucket`, `kind`, `channel_id`, `access_hash`, `created_at_unix`; `kind` is literally `store|data|backup`. This is the project's LOCAL TFSTORE vault. **There is no Telegram constructor for a storage bucket**, and its children are media/object indexes, not wire values. The honest resolution is a DELIBERATE declaration that this table is deliberately not a Telegram mirror — **not** an invented `tl`/`ctors`.
- **`tf_bot_infos_description`** — holds `botInfo.description:flags.1?string`, **a scalar**. Its children `description_photo`/`description_document` are `botInfo`'s own `description_photo`/`description_document` fields, already declared `FK→Photo`/`FK→Document` on `tf_bot_infos`. So this looks like a **fabricated decomposition of a scalar** — i.e. the same C5 class already closed twice today for `tf_saved_star_gifts_gift_num` and `tf_channel_participants_{inviter,kicked_by,promoted_by}`. If you agree, the fix is a fold onto `tf_bot_infos`, not a catalog entry.
- **`tf_updates_pts`** — a single scalar leg holding `Update.pts`. Note `tf_updates` **already has a `pts` column** (the catalog declares `["pts","INTEGER NOT NULL"]` as a column of `tf_updates`). So this table may be a **duplicate storage of a value the parent already carries**. Establish which is true before touching anything.
- **`tf_update_routing`** — `seq_start` maps to `updatesCombined.seq_start:int` and `date` to its `date:int`, but `msg_id` is **not a Telegram field**, and `ack`/`acked_at` are plainly engine state. So the table is partly an `Updates` mirror and partly engine bookkeeping.

## The rule that decides each case
For each of the four, the honest answer is one of exactly three, and you must pick per-parent with evidence:
1. **It IS a faithful Telegram mirror** → give it real TL provenance from `schema/sources/TL_telegram_v227.tl`, quoted with line numbers. The catalog's `children` convention names COLUMNS OF THE PARENT TABLE (see `tf_chats.access_hash`, `tf_bot_infos.description`) — do not repeat the mistake of declaring a nested TYPE NAME as a scalar column.
2. **It is a fabricated decomposition** → fold it into its parent with a new forward-only migration, exactly like `2026_10_08_000100` and `2026_10_10_000100`. Use `Schema::hasColumn` for idempotence, **separate literal `dropIfExists('literal')` calls, never a loop over constants** (a migration's constants are not its table list — this repo has been burned by that twice), a working `down()`, and a docblock quoting the TL evidence.
3. **It is deliberately NOT a Telegram mirror** (engine state, local vault) → declare it DELIBERATE in `docs/schema/fidelity-declarations.json`, with a named `fact` and a `cites` file. **Never invent a `tl`/`ctors` to silence the auditor** — that is the one failure mode this whole goal must avoid.

## Proof obligations (the point of the goal)
- **`grep 'blind parent'` on the MySQL audit output returns 0.**
- **`COPYING-GAP` stays `0`** on both `--engine=mysql` and the default SQLite run.
- **Negative control per case:** prove the audit still CATCHES each class you closed. For a fold, reintroduce the old shape in a scratch copy and show the row returns; for a DELIBERATE declaration, remove it and show the blind-parent rows return. Report both halves verbatim. A green run with no proof that the gate can still fail is not a result.
- Regenerate after the migration tree is final: `php bin/generate-mirror-shape.php`, then `--check > /tmp/s.log 2>&1; echo $?` must be `0` (redirect to a file — piping to `head`/`tail` turns green into a SIGPIPE 255).
- Reconcile every count that legitimately moves (dial pins, relation counts, `ResolvedColumnsMatchShippedDdlTest` constants, tenant-FK floors) to the NEW MEASURED value with a comment saying what moved and why. Never bump silently, never loosen into a range, never skip.
- Full verification, backgrounded to `/tmp/*.log` and polled (the Mirror suite takes ~8-21 min; exit 124 is a NAMED failure, never a pass):
  - `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` — baseline `OK (75 tests, 2382 assertions)`
  - `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` — baseline `OK (16 tests, 175 assertions)`
  - `vendor/bin/phpunit tests/Schema/Mirror` — baseline `OK (212 tests, 2828 assertions)`
  - `php bin/scan-credentials.php` → 0; `php bin/verify-shard-partition.php` → 0
  - **Regenerate `docs/schema/fidelity-audit.md` last**, after everything else is final.

## Hard constraints
- Never hand-edit generated artifacts; never `git add/commit/push/checkout/stash/reset`; NEVER `git add -A`. A concurrent swarm shares this worktree (`composer.json`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`) — do not touch or stage those.
- Never retype `tf_stars_transactions_extended_media.id` / `tf_stars_transactions_stargift.id` — proven false positive.
- Never weaken, skip or delete an assertion to get green.
- Enumerate every DB driver explicitly in any migration (decision D-032: never let `else` mean MySQL).
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- If the MySQL audit needs a private database, use a per-lane unique name (`TELEFRAME_MYSQL_DATABASE=…`); shared names make concurrent lanes destroy each other's database.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely; an external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Per blind parent: which of the three cases you chose, the TL evidence (quoted, with line numbers), and why the others were rejected.
2. Every migration added (or none) with its `down()`.
3. Every declaration added (or none) with its `fact` and `cites`.
4. Negative-control evidence, both halves, verbatim.
5. Verbatim: `grep 'blind parent'` result, both audit verdicts + exits, MySQL / Pg / Schema-Mirror summaries, and the three gate exit codes.
6. Anything you could not honestly close, with the reason. Never invent TL provenance to make a number move.

I'll start by registering myself in the agent registry as required.

Registered. Now let me establish the baseline and read the auditor.

Now let me look at the catalog entries for the four blind parents.

Now let me find the shipped DDL for the four blind parents.

Let me gather DDL facts for all four in parallel.

Let me check the actual shipped DDL state for these tables.

A concurrent lane is colliding on the shared MySQL database. I need a per-lane database.

I'll use a lane-unique database name from now on.

Critical finding: the actual UNEXPLAINED list differs from my briefing — there are **2** read-and-silent rows, not 1. Let me verify the core conventions before deciding.

The real UNEXPLAINED set differs from my briefing (2 read-and-silent rows, and `tf_updates_pts` is blind only via `tf_updates_pts_count`). Let me fan out L2 investigators per parent as I continue core verification myself.

While the L2s investigate, I'll verify the two most decisive mechanics myself.

Key mechanic confirmed: declarations match on `check`+`table`+`subject` prefix, and can convert UNEXPLAINED → DELIBERATE. So the DELIBERATE route works for C5 `fk:` subjects.

Let me build my own probe of the executed dial to measure the ground truth on the four parents.

**Decisive finding already: `tf_updates` has NO `pts` column in the executed dial.** The briefing's premise is wrong. Let me fix the probe.

Now let me settle the decisive catalog `children` convention question.

Major finding: the briefing's premise about the catalog convention is **wrong**. Let me verify against the resolver.

Now the decisive question — the actual anomaly. Let me check the mis-parenting migrations.

Excellent — that L2 found the actual root cause (a longest-prefix parent-inference collision). Let me collect the others.

While that runs, let me verify the decisive claims myself. First, `MirrorRelationPlan`'s prefix inference.

Let me verify the decisive TL kind behavior and the catalog convention directly.

Now let me verify the four cases myself against the TL directly, independent of the L2s.

Let me resolve the mechanism puzzle: why do structurally-identical edges produce no row?

Now I understand the mechanism. Let me verify who consumes `MirrorRelationPlan` — changing an FK may desync the relation gates.

The relation gates derive edges from the executed DDL by longest-prefix. Re-parenting a FK would desync them. Let me measure the blast radius before deciding.

Critical: the root cause is a **name-prefix collision** in `MirrorRelationPlan` (longest-prefix), not fabricated decomposition. Let me check the gates that constrain this before choosing a fix.

The re-parent route would desync `MirrorRelationPlan`. Let me check whether it consults the resolver/catalog.

Let me run the decisive TL checks myself and test whether re-parenting actually breaks the relation gate.

Let me collect the last L2 and read the gate that would constrain a re-parenting fix.

I now have decisive evidence. Two of my briefing's premises are **demonstrably wrong** — let me verify the real root cause's blast radius before acting.

I have enough to decide. Let me record the plan, then delegate the mechanical implementations in parallel.

The decisive unknown is whether `MirrorRelationPlan`'s name-based derivation would fight a re-parenting fix. Let me test empirically.

Critical: `EveryFkableRelationHasAConstraintTest` derives relations by **name prefix**, so re-parenting a FK would make that gate report it missing. Let me measure the disagreement set before choosing.

Only **one** relation disagrees. Let me examine the bot family's resolver ancestry specifically.

Decisive finding: the resolver does **not** mint `tf_bot_infos_description_photo`/`_document` at all, and only **one** relation disagrees between name-prefix and resolver ancestry. Let me test the fold's gate impact empirically.

Empirically proven: the bot fold keeps every gate green (199→198 relations, 0 missing); dropping the pts FK **breaks** a gate. Let me check the last risk — whether a gate asserts DDL == resolver output.

Empirically grounded now. `mirror-shape.json` is measured from DDL (no resolver gate), so the fold is safe. Let me delegate the two mechanical implementations in parallel.

While they work, let me independently verify the line numbers I've asserted, so I can catch any fabrication.

All 14 asserted line numbers verify exactly, and the `36` peer-declaring count is confirmed independently. Let me verify the remaining citations.

Both TL sources agree on line numbers. Let me collect the implementers.

The hand-written model for the table I'm dropping must go too. Let me check what enforces it.

The fold requires model surgery. Let me check whether those models are generated or hand-written, and what gates them.

`src/Teleframe/Mirror/Models/` is hand-written (0 generated); `src/Schema/Generated/Models/` is regenerated. The fold needs small model surgery. Let me collect the migration.

Let me collect the migration and run the real end-to-end audit test — the decisive experiment.

The declarations lane caught real errors — but let me verify its `peer_type` correction, which I believe is itself wrong.

Let me verify the declarations take effect end-to-end while the migration lane finishes.

The fold cleared the `tf_bot_infos_description` blind parent with **COPYING-GAP still 0**. Let me verify the migration the lane produced.

While the lane finishes `down()`, let me add the final declaration for the residual blind parent myself.

**Acceptance predicate met**: `blind parent` = 0, COPYING-GAP = 0, UNEXPLAINED = 0, exit 0. Let me verify the SQLite run and collect the migration.

SQLite differs — 8 UNEXPLAINED, 1 blind parent. Let me investigate.

The migration silently no-ops on SQLite. Let me diagnose.

Let me test the migration directly on SQLite to find the failure.

The table IS dropped on SQLite. The lane was mid-rewrite during my SQLite run. Let me re-run.

Found a real bug: on SQLite `getForeignKeys()` returns `name => NULL`, so the migration silently skips re-parenting and drops the parent anyway — leaving dangling FK references. Let me inspect.

The fix must not depend on constraint names. Let me test whether Laravel supports column-array `dropForeign` on SQLite.

`dropForeign(['account_id','id'])` works on SQLite. Let me check the lane's status before editing (avoid a write conflict).

The lane is finishing. Let me wait to avoid a write conflict.

The lane verified MySQL thoroughly but never tested SQLite — that's where my bug is. Let me fix it.

Now let me apply the SQLite fix — match the constraint by its target table, and drop in a driver-aware way.

I need the `OLD_PARENT` constant and to route the drop through the new helper.

Now let me route the drop through the new driver-aware helper.

`RuntimeException` needs importing.

Now let me verify the fix on both engines.

SQLite now re-parents correctly. Let me remove the redundant import and re-run both audits.

Both engines are clean. Now the model surgery for the dropped table.

Let me check what the description value is used for, and how the models are generated.

The generated models are produced by `teleframe:regenerate`, which I must not run. Let me check how regeneration works and whether a targeted path exists.

`bin/regenerate` shells out to artisan, which I must not run. Let me drive `ModelGenerator` directly in a scratch script.

Let me assess the concurrent-lane conflict risk in the generated tree before regenerating.

A concurrent lane has already regenerated (264→258 models). Regeneration is a pure function of the migration tree, so let me check exactly what the artisan command writes.

Let me regenerate the mirror shape (the explicitly sanctioned path).

Shape regenerated (257 tables). Now the hand-written model surgery.

Let me do the model surgery myself.

Now let me delegate the test/constant reconciliation while I run the negative controls.

Now the negative controls. Let me build an isolated scratch tree so I never disturb the shared worktree.

The scratch tree reproduces green. **Negative control A** — remove the fold migration:

**Negative control A passes.** Now **control B** — restore the fold, remove the declarations:

Both negative controls **pass**. Let me restore the scratch declarations and run the independent gates.

Both gates pass. Let me collect the test-reconciliation lane.

The shape check found the generated models are stale. Let me see the full report.

`--write-models` is the sanctioned regeneration path and touches exactly my 4 files. Let me confirm it's scoped before running.

It fully regenerates deterministically from the shape. Let me run it.

Models regenerated. Let me verify the shape check and the re-parented models.

`--check` exit 0, and the generated models now show the **correct** hierarchy (both unions hang directly off `tf_bot_infos`). Let me check the manifest and collect the lane.

Let me check whether the stale manifest breaks a test.

My changes are cleanly scoped. Let me wait for the lane to finish.

While the lane finishes, let me close a gap: the lane only tested MySQL. Let me verify `down()` on SQLite after my driver fix.

SQLite `up()`/`down()` round-trips cleanly and idempotently. Let me collect the lane.

The lane found a **real production bug I introduced**: the catalog still tells `MirrorFactWriter` to insert into the dropped table. Let me fix the catalog.

My rewrite reformatted the whole file (original uses 1-space indent). Let me restore and make a surgical edit.

Restored cleanly. Now the surgical edit preserving the file's 1-space style.

The file uses `\u2192` escapes. Let me do the surgical edit with the exact bytes.

The Edit tool normalizes escapes. Let me do an exact-text replacement in Python instead, preserving formatting byte-for-byte.

Clean surgical diff (6 insertions, 5 deletions). Let me verify and add the provenance note.

Now let me add the provenance note mirroring `tf_updates`' convention.

Now let me verify the previously-red tests.

The catalog fix resolved the ingest break. Let me look at the remaining 2 failures.

As expected — the catalog fix means the resolver now emits that column, so the lane's bump is stale. Let me see the second failure.

Both are legitimate measured consequences of the fold. Let me fix them with explanatory comments.

The lane correctly diagnosed the fix (which I've now made in the catalog). Let me record MOVE 3's resolution rather than leave a stale bump.

All four pass. Let me re-verify the audit after the catalog change.

All gates green. Let me launch the three suites in the background with lane-unique databases.

Suites are running. Let me update the plan and poll.

PG failures are purely environmental — my lane-unique DB doesn't exist and the harness doesn't create it. Let me create it and re-run.

PG matches baseline exactly. Let me wait for the other two.

Both suites were killed mid-run. Let me relaunch them fully detached with `setsid` so they survive.

MySQL finished: 75 tests (matches baseline) but 1 failure. Let me see it.

A legitimate measured move (19→18, one relation fewer after the drop). Let me find both constants.

Let me measure the new value precisely before changing any constant.

My probe used a different family filter. Let me read the test's own derivation.

The arithmetic confirms it: 3 family relations before → 2 after (one table dropped). Let me verify with the test's own namespaces.

Independently confirmed: 18, with the re-parenting visible. Let me update both constants honestly.

The Mirror suite is still running (it started before my constant fixes). Let me wait for it to finish.

Three failures — all likely measured moves. Let me see all of them.

Three measured moves. Let me re-measure the tenant count rather than assume its direction.

Let me re-run the three failing tests now that my other fixes are in.

Let me measure the discovered count directly rather than reason about it.

`retired=9`, `discovered=256`, expected 255 — off by one. Let me check whether this predates my change.

Confirmed **pre-existing**: without my fold it's 257 vs expected 256 — already off by one, and my fold moves both sides by exactly 1. Let me identify the uncounted table.

Let me pinpoint the uncounted table precisely.

264 at the pin → 256 in the full dial = **8** removals, but the helper counts **9**. Let me find the over-count.

My replication gives `retired=8`, exactly matching the 8 real removals — the test's own helper computes 9. Let me handle the failure that *is* mine first.

The floor pattern is documented as "one false edge per folded scalar" — my fold removes exactly one. Let me update it with the same rigor.

`singleParent + sibling` = 199 (was 200) — one edge, same pattern. Let me update it.

Now the tenant count. Let me re-verify the retirement arithmetic against the current tree.

Found it — `tf_bot_infos_description` is counted **twice**. Let me see why.

Found it: my own **comment** on line 358 contains the literal text `Schema::dropIfExists(self::CHILD)`, which the mechanical scanner counts as a second retirement. Let me fix it.

The off-by-one was **my own comment**, now fixed — tenant test passes. Let me re-run both full suites.

MySQL: **OK (75 tests, 2202 assertions)** — test count matches baseline. Let me verify no silent skips, then wait for Mirror.

No skips or risky tests. Let me wait for the Mirror suite.

All three suites green. Now let me regenerate the audit report (last, as required).

Report regenerated. Let me re-verify both negative controls against the final state (the catalog changed since).

Stronger than before — removing the fold now yields **both** the blind parent and a COPYING-GAP. Now control B:

Both negative controls pass decisively. Let me run the final verification sweep.

All gates pass. Let me run phpstan on the changed source and finalize the registry.

That used ad-hoc flags rather than the project config. Let me use the project's actual invocation.

My files aren't implicated. Let me verify that directly and check the dominant offender.

My files pass phpstan cleanly. Let me characterize the pre-existing failure for the report.

Let me finalize the registry and confirm my change surface.

Let me identify the one declaration that fires on MySQL but not SQLite, for honest reporting.

The console truncates DELIBERATE rows at 5. Let me compare via JSON.

All eight declarations fire on both engines; the 8-vs-9 delta is the pre-existing C3 entry, which its own fact documents as MySQL-only. Work complete.

## G2 result — blind parents closed

```
$ grep -c 'blind parent'          →  0     (MySQL and SQLite)
verdicts  comparisons=50  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=9  UNEXPLAINED=0   exit 0
```

### 1. Per blind parent

**`tf_bot_infos_description` — case 2 (fold).** TL `schema/sources/TL_telegram_v227.tl:697`: `botInfo#4d8a0299 flags:# … description:flags.1?string description_photo:flags.4?Photo description_document:flags.5?Document …`. Verified with the repo's own `TlParser`: `description` → `kind=scalar base=string cond=[flags,1]`; the other two → `kind=ref`.

*Rejected "faithful mirror"*: `description` is a scalar, so a one-row-per-bot table asserting an object is over-decomposition by C5's own rule.
*Rejected "declare DELIBERATE"*: I measured that the two children's FKs were **genuinely wrong** — they assert a photo row requires a description row, but the flags are independent (`.4` vs `.1`), so the constraint **can refuse valid Telegram data**. Declaring would have buried a real defect.

Root cause is neither hypothesis in the briefing: `MirrorRelationPlan::reflect()` picks a child's parent by **longest name prefix**, and `tf_bot_infos_description` matched before `tf_bot_infos` for `tf_bot_infos_description_photo`. Measured: the resolver mints **neither** photo nor document (they are `FK→` catalog-parents), while name-prefix inference derives `-> tf_bot_infos_description`.

**`tf_store_buckets` — case 3, DELIBERATE ×2.** Measured negative: `bucket|vault|backup` = 0 hits across all seven TL sources; the only `storage` hits are `storage.FileType` (`api_full.tl:77-86`), a leaf media-format enum with no fields; `inputFileLocation` (`:62`) carries `volume_id/local_id/secret` and **no** `channel_id`/`access_hash`; no v227 constructor declares a `kind:` field. *Rejected fold*: the table has no FKs of its own, so folding means destroying a `DELETE CASCADE` on a live, documented vault index.

**`tf_update_routing` — case 3, DELIBERATE ×3.** `updatesCombined#725b04c3 … date:int seq_start:int seq:int = Updates;` (`api_full.tl:486`) and `updates#74ae4240 … date:int seq:int` (`:487`) — so `date` and `seq_start` **are** wire fields. But `msg_id` is on **none** of the seven container ctors (it is the transport envelope id) and `acked`/`acked_at` appear nowhere in any TL source except the `gzip_packed` substring. Mixed engine-receipt store.

**`tf_updates_pts` — case 3, DELIBERATE ×1. The briefing's premise was false.** I measured `tf_updates` and it has **no `pts` column** — the executed columns are `account_id, seq, position, constructor, channel_id, chat_id, user_id`. The briefing also inverted the `children` convention: `MirrorTableResolver.php:99-104` turns *every* `children` entry into a child **table** ("row existence = fact existence"), proven by `tf_chats_access_hash` — a scalar `children` entry that became a table. So `["pts","INTEGER NOT NULL"]` declares the child table, not a parent column. The real blind edge is `tf_updates_pts_count -> tf_updates_pts`, and I measured it **true on the wire**: across all 160 `Update` ctors, 14 declare both `pts` and `pts_count`, 2 declare `pts` alone, **zero** declare `pts_count` without `pts`. I also measured that dropping it **breaks** `EveryFkableRelationHasAConstraintTest` (MISSING=1), so it stays.

**Both read-and-silent rows declared.** `tf_channel_participants -> tf_channels`: no `channelParticipant*` ctor declares `channel_id` (`:766-771`); it arrives from `updateChannelParticipant#985d3abb … channel_id:long … :403` and the catalog records it as a `sources` **context overlay**; the empty field name is `childFieldName()`'s pure string-prefix test failing. `tf_updates_peer -> tf_updates`: 36 of 160 ctors declare `peer` — 30 `Peer`, 3 `DialogPeer` (`:1149` nests `Peer`), 1 `NotifyPeer` (`:542` nests `Peer`), 2 conditional — **zero scalar**. The audit is silent because `paramAcrossCtors()` reads only the **11 catalog-curated** ctors, none of which declares `peer` — a curated-subset limit, not the first-hit ordering the briefing predicted.

### 2. Migration added (one)
`src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php`. `up()`: `hasColumn`-guarded `description` TEXT column → PHP backfill → re-parent both children's FKs onto `tf_bot_infos` → **literal** `Schema::dropIfExists('tf_bot_infos_description')`. `down()`: recreate the table, restore its rows, re-point the FKs back, drop the column. Idempotent; round-trips on **both** engines (verified).

Two bugs I found and fixed rather than shipped:
- The delegated version **silently skipped re-parenting on SQLite** (`getForeignKeys()` returns `name => NULL` there) and dropped the parent anyway, leaving children's `CREATE TABLE` naming a non-existent table. Fixed by matching the constraint by **target** and dropping driver-aware (`mysql`/`pgsql` by name, `sqlite` by column array, unknown → **throw**, never `else`).
- I introduced a **production ingest break**: the catalog still declared `description` as a child, so `MirrorFactWriter` raised `no such table: tf_bot_infos_description` on *every* `botInfo` ingest. Fixed by moving `description` from `tf_bot_infos.children` to `.base`.

### 3. Declarations added (eight, all `DELIBERATE`)
`tf_store_media`, `tf_store_objects` (→`tf_store_buckets`); `tf_update_routing_{ack,date,seq_start}` (→`tf_update_routing`); `tf_updates_pts_count` (→`tf_updates_pts`); `tf_channel_participants`; `tf_updates_peer`. No `tl`/`ctors` were invented anywhere. I verified every cited line number myself before accepting it.

### 4. Negative controls — both halves

**A, fold removed** (scratch tree, migration symlink deleted):
```
verdicts  comparisons=53  COPYING-GAP=1  STORAGE-TRANSLATION=41  DELIBERATE=9  UNEXPLAINED=2   exit 1
blind parent: 1     blind parents (1): tf_bot_infos_description
  C5 tf_bot_infos_description_document  fk:…->tf_bot_infos_description
  C5 tf_bot_infos_description_photo     fk:…->tf_bot_infos_description
```
**B, declarations removed** (only the pre-existing C3 entry kept):
```
verdicts  comparisons=50  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=1  UNEXPLAINED=8   exit 1
blind parent: 1     blind parents (3): tf_store_buckets, tf_update_routing, tf_updates_pts
  C5 tf_channel_participants / tf_store_media / tf_store_objects /
     tf_update_routing_{ack,date,seq_start} / tf_updates_peer / tf_updates_pts_count
```
Control A is now *stronger* than required: removing the fold also trips `COPYING-GAP=1`, because the catalog and the dial then disagree.

### 5. Verbatim results

| check | result |
|---|---|
| `grep 'blind parent'` (mysql / sqlite) | **0 / 0** |
| audit `--engine=mysql` | `COPYING-GAP=0 … UNEXPLAINED=0`, **exit 0** |
| audit default (sqlite) | `COPYING-GAP=0 … UNEXPLAINED=0`, **exit 0** |
| `tests/MySql` | `OK (75 tests, 2202 assertions)` |
| `tests/Pg` | `OK (16 tests, 175 assertions)` |
| `tests/Schema/Mirror` | `OK (212 tests, 2821 assertions)` |
| `generate-mirror-shape.php --check` | **exit 0** |
| `scan-credentials.php` | **exit 0** |
| `verify-shard-partition.php` | **exit 0** |

Test **counts** match baseline exactly (75/16/212); assertion counts moved 2382→2202 and 2828→2821 because the family gates iterate table lists and one table left each family. Constants re-measured, never decremented to taste: bot family 19→18 (one table left, two relations re-parented — verified 18 on a freshly migrated MySQL), write-reachable 228→227, `singleParent` floor 199→198 and `singleParent+sibling` 200→199, `DDL_ONLY_COLUMNS` 79→80→**79** (the round trip is the evidence the fold is complete, not merely recorded).

One correction worth flagging: `TenantAccountForeignKeyTest` appeared to fail for a pre-existing off-by-one. Measuring the pin (264 tables) against the full dial (256) and diffing the retirements showed the phantom retirement was **my own comment** — `tenantTablesRetiredAfterThePin()` does no comment-stripping, matched the `Schema::dropIfExists(self::CHILD)` I had written in a warning *about* that pattern, and double-counted the drop. The forbidden spelling is now described rather than quoted.

### 6. Not closed

`vendor/bin/phpstan analyse -c phpstan.neon.dist` reports **1000+ errors**, dominated by `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php` — a file I never touched, alongside concurrent lanes' in-flight files. Analysing my four changed `src` files in isolation returns **`[OK] No errors`**. I did not attempt to fix or suppress it, as it lies outside this goal and outside my write-set.

Nothing committed, pushed, or staged. My surface: the new migration, `fidelity-declarations.json`, `mirror-catalog.json` (`tf_bot_infos` only), regenerated `mirror-shape.json` + `src/Schema/Generated/Models/**`, `TfBotInfo.php` (+ `TfBotInfoDescription.php` deleted), the regenerated `fidelity-audit.md`, and nine test files carrying moved constants.
