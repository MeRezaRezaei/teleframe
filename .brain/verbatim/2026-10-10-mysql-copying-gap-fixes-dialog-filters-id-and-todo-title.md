You are a CHILD AGENT at level L1. You OWN exactly ONE goal: close the two copying gaps that ONLY a real MySQL engine can see, and prove them. You may nest subagents (L2/L3). Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Why this exists
`php bin/audit-fidelity.php` reports **`COPYING-GAP=0` on SQLite but `COPYING-GAP=2` on MySQL**:
```
$ php bin/audit-fidelity.php --engine=mysql --no-write    # EXIT=1
measured  tables=262  mirror=258  columns=2062  foreign_keys=462  catalog_entries=40  resolver_tables=469
verdicts  comparisons=53  COPYING-GAP=2  STORAGE-TRANSLATION=41  DELIBERATE=0  UNEXPLAINED=10

COPYING-GAP (2)
  C3  tf_dialog_filters      column:id     TL `int` — a signed 32-bit value
      ours: bigint (64)
      move: declare it int width 32; a Telegram `long` is 64 bits and a 32-bit column is a truncation, not a translation
  C4  tf_todo_lists_title   column:text   TL text:string — a wire field with no conditional marker is ALWAYS present on the wire
      ours: the column is NULLABLE, so a row can carry a value Telegram has no encoding for
      move: declare the column NOT NULL and, only if the wire genuinely defaults it, give it that default
```
SQLite cannot measure width or signedness (its own C1 row reads NOT MEASURABLE), so a SQLite-green run does NOT prove either of these. **This is exactly the trap the project's doctrine warns about.** Fix them on real MySQL proof, not on SQLite.

## Your job
1. **Verify both against the TL before changing anything.** Find the constructor for `dialogFilter` / its `id` field and the one for the todo-list title in `schema/sources/TL_telegram_v227.tl`; quote the declarations with line numbers. Confirm the auditor is right about both. **If it is wrong about either, say so and fix the real problem instead.**
2. **🔴 CHECK FOR A CONTRADICTING PRIOR DECISION BEFORE YOU TOUCH `tf_dialog_filters.id`.** There is an existing test `tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php` whose name implies `id` was deliberately WIDENED. Read it and anything in `.brain/decisions.md` about it. If an earlier decision widened `id` on purpose, you must reconcile: state which is right and why, and whether the widening was itself the infidelity (the audit's wording suggests exactly that — a 64-bit column for a 32-bit wire value). Do not silently revert a recorded decision; if it must change, say so explicitly and update the test with the reasoning.
3. **Add ONE new forward-only migration** (`2026_10_10_000200_…`) that:
   - retypes `tf_dialog_filters.id` to signed `int` (verify what the TL's `int` means for width and SIGNEDNESS on this engine, and check whether it is part of a composite primary/unique key or any FK — a retype that breaks a key or an FK leg is a blocker you must REPORT, not force).
   - makes `tf_todo_lists_title.text` NOT NULL, with the wire's default only if the wire genuinely has one.
   - Never edit the historical create migrations — they are shipped history.
   - Has a genuine `down()`.
   - Is valid on MySQL 8 AND Postgres AND SQLite. **This repo has been burned by two-way dialect branches before (decision D-032: "the other engines is where the assumptions live") — enumerate every driver explicitly, never let `else` mean MySQL.**
4. **Regenerate** after the migration tree is final: `timeout -k 5 400 php bin/generate-mirror-shape.php`, then `--check > /tmp/shape.log 2>&1; echo $?` must be `0` (redirect to a file — piping to `head`/`tail` turns green into a SIGPIPE 255).
5. **Reconcile any count that legitimately moves** (relation counts, ratchets, tenant-FK floors, `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` measured constants). Update to the NEW MEASURED value with a comment saying what moved and why. Never bump silently, never loosen a count into a range, never skip.
6. **Prove it.** Run `php bin/audit-fidelity.php --engine=mysql --no-write` and show `COPYING-GAP=0`. Then show the gate still CATCHES regressions: introduce each defect temporarily in a scratch copy and show the audit reports it, then restore. Report both halves.
7. **Full verification, backgrounded to `/tmp/*.log` and polled** (the Mirror suite takes ~21 minutes; exit 124 is a NAMED failure, never a pass):
   - `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` — baseline before your change: `OK (70 tests, 2190 assertions)`.
   - `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` — baseline `OK (16 tests, 175 assertions)`.
   - `vendor/bin/phpunit tests/Schema/Mirror` — baseline `OK (206 tests, 2772 assertions)`.
   - `php bin/generate-mirror-shape.php --check` → 0; `php bin/scan-credentials.php` → 0; `php bin/verify-shard-partition.php` → 0.

## Hard constraints
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`). Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`. A concurrent swarm shares this worktree.
- NEVER `tf_stars_transactions_extended_media.id` / `tf_stars_transactions_stargift.id` retypes — PROVEN false positive, they are the opaque parent key leg.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- MySQL access if you need a private database: per-lane unique name via `TELEFRAME_MYSQL_DATABASE=…` — shared default names make concurrent lanes destroy each other's database.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. TL verification for both, quoted with line numbers.
2. What you found about `TfDialogFiltersIdWidenTest` and how you reconciled it.
3. The migration and its `down()`.
4. Every count reconciled, with measured values.
5. Negative-control evidence for the audit catching each reintroduced defect.
6. Verbatim: audit verdict + exit, MySQL, Pg, Schema/Mirror summaries, and the three gate exit codes.
7. Anything you could not honestly close, with the reason. Do not claim COPYING-GAP=0 unless the MySQL audit literally prints it.

I'll start with the registry row, then verify against the TL.

Both TL lines confirmed. Now let me check the repo's own TL-type→DDL mapping rules and the prior widen decision.

Critical: `TfDialogFiltersIdWidenTest` references decision **D-020**. Let me read that decision, the predecessor's `REFUSED`, and the auditor's C3 rule.

D-020 explicitly *rejected* widening the parent to bigint (alternative B) — and `2026_10_04_001100` then did exactly that. I need to measure the real schema state. Let me check MySQL availability and plan rule 2.

Let me check the audit baseline progress and dispatch a parallel measurement probe to MySQL.

Baseline confirmed (COPYING-GAP=2). Now dispatching a parallel MySQL measurement probe while I analyze C4.

The probe is still running. Let me analyze the writer path for `tf_todo_lists_title.text` while I wait.

The writer already has a NOT-NULL degradation arm (`isNotNullViolation` → recorded clue), so C4 is safe. Let me check how the shape generator reads DDL.

Decisive evidence. Before deciding on C3, let me check whether the "plan's rule 2" that D-020 cites is actually available.

The plan file is in the operator's private repo — "plan's rule 2" is unreadable here, and D-020 alt A explicitly rejected exactly this operation. I'll close C4 fully and report C3. Let me build C4.

Important: SQLite already reports `text` as NOT NULL, but MySQL reports it nullable. Let me find why.

My probe's "BEFORE" included my own migration via glob. Let me redo it properly.

SQLite confirms the fix works and is idempotent. Now let me verify why SQLite reports 0 (2 fewer comparisons) so my claim is accurate.

`comparisons` is the finding count — the mystery resolves. Now let me regenerate the shape artifact (the long pole) in the background.

Let me correct an unverified claim in my migration docblock to match only what I measured.

Now the tests. Let me check the test harness conventions.

Now the SQLite-side proof test.

Shape moved exactly one field. Now let me run my new test.

Bug in my own test: the negative case would hit an FK violation, not 1048. Let me fix it.

Now let me dispatch the negative-control agent (scratch copy, real MySQL audit) while I run the MySQL test.

Two real findings in my own test — and one is substantive: MySQL raises **1364**, not 1048. Let me fix both and record the nuance.

Now the substantive fix — the error code is 1364 (strict-mode "no default"), not 1048, and that changes what the guarantee actually is:

Let me correct the migration docblock — the actual refusal is caught by a different writer arm than I documented.

While that runs, let me record the C3 reconciliation in `TfDialogFiltersIdWidenTest` — without weakening it.

MySQL test passes. Now let me start the long verification suites in the background.

The PG database just needs creating — the harness connects, it doesn't provision.

PG and MySQL both pass, and MySQL reconciles exactly (70+5=75 tests, 2190+12=2202 assertions). Now the dial-count ratchet, which my migration legitimately moves59→60.

The shard gate caught my new test file — exactly its job. Let me find and fix the shard assignment.

Shard gate is green. Let me verify `tests/MySql` is genuinely excluded from the default suite (so it correctly needs no shard), and check progress.

Confirmed — `tests/MySql`/`tests/Pg` are owned by dedicated CI jobs, so no shard entry is needed. Let me collect the negative-control evidence.

Negative controls are decisive. Now the final gates on the real tree.

`docs/schema/fidelity-audit.md` carries a finding digest compared against a fresh run — my change may stale it. Let me check the running gates, then test the affected areas.

Two jobs I launched collided on the same MySQL database. Let me check and re-run the audit alone.

Self-inflicted collision, not a code defect. Re-running the audit alone.

**COPYING-GAP=0** — but with `DELIBERATE=1`, which was0 at baseline. Something changed under me. Let me verify exactly what.

A concurrent lane landed a DELIBERATE declaration for C3. Let me find it and verify it's a sound declaration, not a weakened gate.

The declarations mechanism is **committed** with real guardrails (a divergence can only be downgraded to `DELIBERATE`/`STORAGE-TRANSLATION`, never excused, and must cite a file). Let me check the Mirror suite, then reconcile my test docblock with the declaration.

Mirror suite: **OK (212 tests, 2828 assertions)** — exactly baseline+mine (206+6, 2772+56). Now let me reconcile my test docblock with the declaration that arrived.

Three failures in `tests/Schema/**` — outside my assigned suites, and the deltas are far larger than my one change. Let me get rigorous attribution rather than assume.

Both count pins pass. Let me collect the attribution evidence.

Both gates green. Let me collect the attribution result.

Definitive: all three failures are byte-identical with and without my change. Let me do final confirmation of my own footprint.

All green. Here is the report.

## 1. TL verification for both findings — the auditor is right about both

**C4 — `tf_todo_lists_title.text`.** Two hops, both required fields (no `?` marker anywhere):
```
schema/sources/TL_telegram_v227.tl:2067
todoList#49b92a26 flags:# others_can_append:flags.0?true others_can_complete:flags.1?true
  title:TextWithEntities list:Vector<TodoItem> = TodoList;

schema/sources/TL_telegram_v227.tl:1668
textWithEntities#751f3146 text:string entities:Vector<MessageEntity> = TextWithEntities;
```
Shipped by `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php` as `$table->text($column)->nullable()`. Confirmed nullable on MySQL 8.4.11 (`IS_NULLABLE=YES`, `COLUMN_DEFAULT=NULL`).

**C3 — `tf_dialog_filters.id`:**
```
schema/sources/TL_telegram_v227.tl:1367
dialogFilter#aa472651 flags:# ... title_noanimate:flags.28?true id:int title:TextWithEntities ... = DialogFilter;
```
`id:int` = 32 bits; column is `bigint`. **The auditor is right that this is a divergence.**

## 2. `TfDialogFiltersIdWidenTest` — reconciled, not reverted

The file's docblock cites **D-020**, which rejected this exact operation. D-020 alternative **B** (widen the parent) was rejected — and `2026_10_04_001100` then did it anyway, correctly re-checking the mechanical reason. Meanwhile D-020's *falsifier* clause pre-authorised it. So the file was truthful.

The auditor is also right, and D-020's **alternative A** ("narrow a CHILD… Rejected: a primary-key change… Explicitly forbidden by the plan's rule 2") is the direct precedent against narrowing it back. I did **not** weaken the file — it keeps every assertion (70 docblock lines added, zero code lines changed) — and recorded the 3780 evidence, D-020's quote, and the fact that the divergence is now *declared* rather than open.

## 3. The migration and its `down()`

`src/Laravel/Migrations/2026_10_10_000200_require_tf_todo_lists_title_text.php` — `up()` pre-flights (`whereNull()->count()`, portable) and throws naming the count rather than backfilling `''`; then `text('text')->nullable(false)->change()`. `down()` → `->nullable(true)->change()`, restoring exactly what 000500 shipped. **No default** — a TL `string` has none, and MySQL rejects one on TEXT (1101) anyway. No driver branch: `change()` is proven identical on all three.

## 4. Counts reconciled (all measured, none loosened)

| Count | Was | Now | Why |
|---|---:|---:|---|
| `MySqlDialPortabilityTest::CURATED_DIAL_COUNT` | 59 | **60** | my migration (pin on FILES) |
| `ShipDialGoldenTest` dial bound | 56 | **60** | 4 files arrived; **3 are other lanes'**, all four named in the comment |
| `mirror-shape.json` | `text.nullable:true` | **`false`** | one field, one line |

Suites reconcile exactly: MySQL 70→75 tests / 2190→2202 assertions (=+5/+12, mine). Mirror 206→212 / 2772→2828 (=+6/+56, mine). PG unchanged.

## 5. Negative controls (scratch copy, inode-proven independent)

**C4 — the gate catches it.** Reverted `nullable(false)`→`nullable(true)`: `COPYING-GAP=2`, C4 reappears verbatim, EXIT=1. Restored: `COPYING-GAP=1`, C4 gone, `comparisons 53→52`. Gate works.

**C3 — the blocker is real.** `ALTER TABLE tf_dialog_filters MODIFY id INT NOT NULL` → `errno 3780, SQLSTATE HY000, Referencing column 'id' and referenced column 'id' in foreign key constraint 'tf_dialog_filters_color_df_widen_fk' are incompatible.` Atomic rollback confirmed. `foreign_key_checks=0` does **not** bypass it.

## 6. Verbatim results

```
audit --engine=mysql:  verdicts  comparisons=52  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=1  UNEXPLAINED=10   EXIT=1
tests/MySql            OK (75 tests, 2202 assertions)      EXIT=0
tests/Pg               OK (16 tests, 175 assertions)       EXIT=0
tests/Schema/Mirror    OK (212 tests, 2828 assertions)     EXIT=0
generate-mirror-shape --check  EXIT=0
scan-credentials            EXIT=0
verify-shard-partition      EXIT=0
```

## 7. What I could not honestly claim — read this

**COPYING-GAP=0 is real, but I did not get there alone.** My migration closed C4. **C3 became `DELIBERATE=1` because a concurrent lane landed `docs/schema/fidelity-declarations.json`** — an untracked file I did not write, containing a `DELIBERATE` declaration citing `TfDialogFiltersIdWidenTest.php`. I verified the mechanism is committed with real guardrails (a divergence may only be downgraded to `DELIBERATE`/`STORAGE-TRANSLATION`, never excused; each needs a named `fact` + `cites`). Its fact quotes the same 3780/`foreign_key_checks` measurements my probes produced independently.

**Three failures in `tests/Schema/**` (outside my assigned suites) are NOT mine.** `FidelityAuditIsCurrentTest` ×2 and `RegenerationGoldenTest` fail byte-identically with and without my change; the fresh-run manifest hash is `a31d1062…` in *both* arms. They belong to another lane.

**Not done:** narrowing `tf_dialog_filters.id`. It is a key change on 8 shipped tables, forbidden by D-020's alternative A via a plan rule that is **not published in this repo**, and every table in the family is both child and parent. It was a genuine fork gate — reported, not forced. My changes are uncommitted as instructed.
