You are a CHILD AGENT at level L1. You OWN exactly ONE goal: fold four fabricated single-column child tables onto `tf_updates` as real scalar columns, so `php bin/audit-fidelity.php` returns to `COPYING-GAP=0`. You may nest subagents (L2/L3) — use them to fan out verification. You must NOT commit or push, and must not touch `.opencode-ci/**` or unrelated lanes' files.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## THE DEFECT (auditor output, measured just now — verify then fix)
```
verdicts  comparisons=55  COPYING-GAP=4  STORAGE-TRANSLATION=41  DELIBERATE=0  UNEXPLAINED=10

COPYING-GAP (4)
  C5  tf_updates_channel   fk:tf_updates_channel->tf_updates
      the TL: `Update` declares `channel_id` as a plain `scalar` — a single long value, so the wire nests nothing there
      ours: a live foreign key makes `tf_updates` the parent of a row, so a child TABLE exists where the wire holds a single value
  C5  tf_updates_chat      … `chat_id` … same shape
  C5  tf_updates_from      … `from_id` … same shape
  C5  tf_updates_user      … `user_id` … same shape
```
Each of those four tables carries **exactly one value column** — verified in `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`:

| table | line | sole value column |
|---|---|---|
| `tf_updates_channel` | 152-156 | `bigInteger('channel_id')` |
| `tf_updates_chat`    | 159-163 | `bigInteger('chat_id')` |
| `tf_updates_user`    | 167-170 | `bigInteger('user_id')` |
| `tf_updates_from`    | 183-187 | `bigInteger('peer_id')` |

A single scalar parked in a whole child table is the SAME fabrication class that commit `5cfa93ed` already closed once for `tf_saved_star_gifts_gift_num`, and that the uncommitted migration `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` closes for `tf_channel_participants_{inviter,kicked_by,promoted_by}`. **That migration is your TEMPLATE — read it in full and mirror its structure, including its `down()`.**

**DO NOT touch `tf_updates_peer`, `tf_updates_message`, `tf_updates_messages`.** Those store genuinely nested wire values (`Peer`, `Message`, `Vector<Message>`) and a child table is the correct storage translation for them. Only the four single-scalar ones are wrong.

## What is ALREADY DONE — do not redo it
A prior lane removed fabricated `children` entries from the catalog's `tf_updates` block in `src/Schema/schema/mirror-catalog.json` that named nested TYPES (`channel`, `chat`, `user`, `peer`, `from`, `message`) as if they were scalar columns of `tf_updates`. That edit is CORRECT and must be kept. Removing them is what exposed these 4 real gaps.

## YOUR JOB
1. **Verify** the four rows above against `schema/sources/TL_telegram_v227.tl` and the migrations. Establish, per table, the exact scalar column name the TL declares on `Update` (`channel_id`, `chat_id`, `from_id`, `user_id` — confirm each, and note that `tf_updates_from` currently stores `peer_id`, so decide deliberately whether the folded column is `from_id` or `peer_id` and justify it from the TL). If I am wrong about any of the four, say so and fix the real problem instead.
2. **Add ONE new forward-only migration** that, for each of the four:
   - adds the scalar column to `tf_updates` with the TL's type and nullability, using `Schema::hasColumn` so a re-run is a no-op;
   - drops the child table with an explicit literal `Schema::dropIfExists('tf_updates_channel')` call — **four separate literal calls, NOT a loop over an array or a constant.** This repo has already been burned twice: a loop made a retirement scan count constants instead of `drop` arguments, and a migration's constants are NOT its table list.
   - has a working `down()` that restores the tables.
   - states in its docblock the TL evidence, the before/after shape, and why the child table was wrong.
   - Never edit the historical `2026_09_14_200030` migration — it is shipped history.
3. **Update the catalog** so `tf_updates` records these four as real scalar columns of `tf_updates` (`[["channel_id","BIGINT NOT NULL"], …]` or whatever the TL's nullability is — verify), so the auditor stops reading them as child-table relations.
4. **Regenerate** the model layer and shape artifact AFTER the migration tree is final: `timeout -k 5 400 php bin/generate-mirror-shape.php` (write mode). Then `timeout -k 5 400 php bin/generate-mirror-shape.php --check > /tmp/shape.log 2>&1; echo $?` must print `0` — redirect to a file; piping to `head`/`tail` turns a green gate into a SIGPIPE 255.
5. **Reconcile the counts that legitimately move.** Expect these to move and handle each DELIBERATELY — a gate that scrapes `Schema::create` asserts what the dial once CREATED, not what it PRODUCES:
   - `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` — currently has TWO failing measured constants you must reconcile: the "DDL-only column set" (expected 27 measured on 2026-10-04, now reads 79) and "audited reachable set" (36 vs 40). Re-measure after your fold and update to the NEW MEASURED values, each with a comment saying what changed and why. **Never bump a number silently, never loosen a count into a range, never skip.**
   - `tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php` and `tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php` — already adjusted for the earlier fold; re-check they still hold.
   - `tests/MySql/CuratedDialMigratesOnMysqlTest.php:335-347` — it asserts `tf_channel_participants_inviter|kicked_by|promoted_by` "must exist after the full dial", which is the same anti-pattern; check whether your four tables appear in a similar list and add yours to its RETIRED set rather than its MUST-EXIST set.
   - Any tenant-FK floor or relation-count ratchet that measures the final dial.
6. **Prove the gates still fail when they should.** For each constant you change, demonstrate the test fails when the invariant is broken and that you restored it. If you cannot prove one, say so plainly.

## VERIFICATION (fan out to subagents in parallel)
- `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict"` → must return to **`COPYING-GAP=0`**. `UNEXPLAINED` may settle at 9 or 10; report the number and explain any move.
- `timeout -k 5 900 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` then the full `tests/Schema/Mirror` directory (background it to `/tmp/*.log` and poll — the directory is slow; exit 124 is a NAMED failure, never a pass).
- Postgres track: `TELEFRAME_PG=1 timeout -k 5 1500 vendor/bin/phpunit tests/Pg` — baseline `OK (16 tests, 175 assertions)`.
- Real MySQL track: find the repo's exact invocation from `.gitlab-ci.yml` + `tests/MySql/` (env-gated), run it backgrounded. Baseline `OK (68 tests, 3699 assertions)`.
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0. `timeout -k 5 200 php bin/verify-shard-partition.php` → exit 0.

## HARD CONSTRAINTS
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. Other agents share this worktree. NEVER `git add -A`. The orchestrator stages and commits.
- NEVER read `.env` or any file with credentials, session strings, or access hashes; never print one. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Exit 124 is reported, never hidden.
- On any provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop, narrow scope, or declare a blocker.
- Append a row to `docs/agent-registry.md` (tail) as your first action: level, goal, files you must not touch.

## WHAT TO RETURN
1. TL verification per table with `file:line`, and your decision on `tf_updates_from` (`from_id` vs `peer_id`) with justification.
2. The migration you added and what `down()` does.
3. Every count you reconciled, with the measured new value and why it moved.
4. Negative-control results.
5. Verbatim summary lines: audit verdict, the three-class run, full directory, Pg, MySQL, credential guard, shard partition, `--check` exit code.
6. Anything you could not honestly close, with the reason. Do not claim `COPYING-GAP=0` unless the audit literally prints it.

I'll start by registering myself, then verifying the defect.

Now let me register and verify the TL evidence in parallel.

The TL file named in the brief doesn't exist. Let me find the real declarations.

TL file is `api.tl`, not `TL_telegram_v227.tl`. And `tf_updates_from` has **two** value columns (`peer_type`, `peer_id`), not one. Let me check the auditor's C5 logic.

**Critical finding**: `from_id` is NOT a scalar on `Update`. Let me verify this rigorously before writing anything.

Decisive check — is `from_id` scalar on **every** `Update`-returning constructor?

Let me write a probe using the repo's own TL parser — this settles it definitively.

Found the real TL file: `schema/sources/TL_telegram_v227.tl` (repo root `schema/`, not `src/Schema/schema/`). Let me probe it with the repo's own parser.

Confirmed against the file the auditor actually reads. Let me prove the mechanism with a probe using the repo's own parser.

**Decisive finding — the brief is wrong about the fourth table.** `from_id` is `ref:Peer` on *every* `Update` constructor; it is never a scalar. Let me confirm the mechanism and check the catalog vocabulary.

Definitive. Let me check the blast radius of the catalog `ctors` field before deciding.

**Critical finding**: `from_id` is `ref:Peer` on *every* `Update` ctor — `tf_updates_from` is a *faithful* translation, not a fabrication. Let me verify the auditor's false-positive mechanism.

Now let me verify the blast radius of the catalog `ctors` list before deciding the `from_id` remedy.

**This changes the shape of the task.** Let me measure the blast radius of the `ctors` list before deciding.

Let me read the auditor's C5 gap path precisely.

**The brief is wrong about `tf_updates_from`** — and I have the proof. Let me verify the catalog shape for the already-folded participant columns.

**Proof established.** `from_id` is `ref:Peer` on every `Update` ctor — `tf_updates_from` is *faithful*, not fabricated. Let me verify the FK graph before writing.

Evidence is decisive. Let me check the C4 nullability rule and confirm no filename collision.

**Decisive finding.** Let me measure the blast radius of the `from_id` false positive before deciding.

Contradiction between my probes — let me resolve it rather than guess.

**Contradiction resolved** — my probe3/4 had a key bug (`tlType` vs `tl`). The corrected probe shows the root cause. Let me confirm:

Now I have the root cause. Let me check the two things that determine the task's shape before dispatching.

Root cause established. Let me check the model relations before writing the migration.

I have the root cause. Let me check `TlSchemeAccess` before writing.

I have the root cause proven. Let me write the migration for the three genuine fabrications.

The docblock says 27; actual is 28. Let me correct that before moving on.

Now the catalog. Let me add the three folded columns as base columns.

The note key is safely ignored. Now let me regenerate the shape.

The generator needs a live MySQL. Let me check what the repo expects.

MySQL is up but root is denied. Let me find the credential contract without reading `.env`.

The generator needs MySQL. Let me test the repo's documented default test credentials (from the concern's docblock, not `.env`).

MySQL 8.4.11 is reachable with the repo's documented default. Let me run the generator with those env vars.

Three tables gone, three columns added, `tf_updates_from` correctly survives. But stale model files remain. Let me check.

COPYING-GAP is 4 → 1, with the remaining row being the proven false positive. Let me run `--check` and investigate the DELIBERATE mechanism.

`--check` correctly detects the stale models. The write mode defaults to shape-only; models need an explicit flag.

`--check` exits 0. Now let me reconcile the counts — dispatching verification in parallel.

`tests/Mirror/UpdatesMirrorTest.php` asserts those tables exist. Let me fix the count reconciliations, then dispatch verification.

Now let me measure the two failing constants in `ResolvedColumnsMatchShippedDdlTest`.

COPYING-GAP 4→1, and the test passes. Let me kick off the heavy verification in parallel.
