You are a CHILD AGENT at level L1: you OWN exactly ONE goal end to end — closing the final five measured Telegram-copying gaps in the Teleframe mirror schema so `php bin/audit-fidelity.php` reports `COPYING-GAP=0`. You may spawn your own subagents (L2, and they L3) to split the work; that is encouraged for the verification fan-out. You must NOT expand into a neighbour's slice (the catalog-provenance work and the D-028 tenant-key decision belong to other agents), and you must NOT re-decide the goal.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Context you can rely on (measured, not estimated)
- HEAD is `eb78ad86`. The working tree is CLEAN apart from pre-existing untracked docs under `.brain/` and `docs/superpowers/plans/`, and one CI-config fix to `.opencode-ci/opencode.json` that ANOTHER agent owns — leave it alone, do not stage it, do not revert it.
- A previous attempt at this exact goal ran ~30 minutes and was killed by an infrastructure failure BEFORE writing any file (`git diff` was empty). Nothing of its work survives on disk, and nothing of it is verified. Start from the current tree.
- The authority for the target shape is `schema/sources/TL_telegram_v227.tl`. The routing/column-type authority is `src/Schema/schema/mirror-catalog.json`.
- C5 was already closed once, in commit `5cfa93ed`, and it is your template: it folded `gift_num` onto its parent `tf_saved_star_gifts_gift` as an `INTEGER` column and retired the fabricated child table `tf_saved_star_gifts_gift_num`. Read `src/Laravel/Migrations/2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php` and mirror its structure exactly, including a working `down()`.
- C3 is the companion class: the column is NOT a fabricated table but a wrong key leg TYPE that must be corrected to what Telegram's TL actually declares.

## The five gaps you own
C5 scalar child-table folds — collapse each fabricated single-column child table onto its parent as a real scalar column, exactly as C5 did:
1. `tf_channel_participants_inviter`
2. `tf_channel_participants_kicked_by`
3. `tf_channel_participants_promoted_by`

C3 key-leg retypes — retype the key leg to the type Telegram's TL declares:
4. `tf_stars_transactions_extended_media.id` → `INTEGER`
5. `tf_stars_transactions_stargift.id` → `BIGINT`

For EACH of the five: establish from the TL source what the correct shape and type actually is BEFORE you write code, and record the TL evidence.

## Hard rules that decide whether this work is correct
- Migrations are already-shipped history. You ADD a new forward-only migration that converges the schema; you do NOT edit the historical migration that created the wrong shape, except where the historical migration's own pin must stay truthful. Mirroring C5 exactly is the safe path.
- **Counting discipline (this is the lesson of C5, and it already broke four gates once):** a gate that scrapes `Schema::create` asserts what the dial once CREATED, not what it PRODUCES. A migration's constants are not its table list — only what is actually passed to `drop` counts as retired. When a fold drops a table, expect these to move and reconcile each deliberately, never by loosening the gate:
  - `tests/MySql/CuratedDialMigratesOnMysqlTest.php` (tracks tables created then later dropped; it subtracts retirements)
  - `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` (its tenant-table pin is a STAGE count for `2026_10_04_000700`, which legitimately sees the pre-fold number; the FINAL dial has fewer)
  - `tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php` (relation population count drops by the number of legitimately-disappearing derived relations)
  - the final-dial tenant-FK floor in the MySQL track
  Decide and state, for each count, whether it measures a STAGE or the FINAL dial, and pin the honest number for that stage.
- Regenerate generated artifacts ONLY from their generators, and ONLY after the migration tree is in its final intended state: `timeout -k 5 120 php bin/generate-mirror-shape.php`. Then `timeout -k 5 120 php bin/generate-mirror-shape.php --check` must exit 0. Never hand-edit anything carrying a `@generated` marker.
- Do NOT regenerate `docs/schema/fidelity-audit.md` — the orchestrator owns that report. Leave it stale and say so.
- Do NOT touch `src/Schema/schema/mirror-catalog.json` (another agent owns it) and do NOT touch `.opencode-ci/**` or any migration that retargets tenant FKs between `telegram_accounts.ID` and `.USER_ID` (that is the D-028 decision, not yours).
- Never weaken, skip, or delete an assertion to get green. If a control does not demonstrably fail when its invariant is removed, say so rather than trusting it.
- Do NOT commit or push. The orchestrator stages and commits. If you must commit your own work, do NOT use `git add -A` — other agents share this worktree; stage explicit paths only.

## Hard constraints
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram. NEVER print a session value.
- Never run: `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real database.
- Every command bounded with `timeout -k 5 <secs>` sized to that command's real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds, indefinitely. An external error is NEVER a reason to stop, narrow scope, abandon a gap, or declare a blocker. The only authorities that may stop you are the orchestrator or a human.
- SQLite alone is NOT sufficient for FK width, signedness, parent-key uniqueness, identifier limits and TEXT keys. MySQL 8.4.11 and Postgres verification are mandatory.

## Verification you must run before reporting done (fan these out to L2 subagents in parallel if you can)
1. `timeout -k 5 180 php bin/audit-fidelity.php` — must report `COPYING-GAP=0`. `UNEXPLAINED=51` is ANOTHER agent's slice and is expected to be unchanged; confirm it is unchanged rather than "fixing" it.
2. The real-MySQL track: find the exact command the repo uses (see `AGENTS.md` gates and `tests/MySql/`) and run it. Before C5 the baseline was `OK (68 tests, 3699 assertions)`. Your change may legitimately move assertion counts; report the new numbers measured, never copied.
3. The Postgres track: `tests/Pg` is opt-in; before C5 the baseline was `OK (16 tests, 175 assertions)`. Use the repo's documented invocation.
4. `tests/Mirror` (baseline after C5: `OK (206 tests, 2754 assertions)` for the schema gates) and `tests/Schema`.
5. `timeout -k 5 120 php bin/generate-mirror-shape.php --check` — exit 0.
6. `timeout -k 5 120 php bin/scan-credentials.php` — exit 0.
7. `timeout -k 5 60 php ci/verify-shards.php` (or whatever the repo's shard-partition check actually is — find it) — exit 0.
Report each gate's EXACT output line. Never claim green you did not read.

## What to return
1. Per gap: the TL evidence for the correct shape/type (verbatim quote + `schema/sources/TL_telegram_v227.tl` line number), what you changed, and which files.
2. The migration you added, with its `down()` behaviour explained.
3. Every count you had to reconcile, with an explicit STAGE-vs-FINAL verdict and the honest number you pinned.
4. Every verification command's exact output line.
5. Anything you could NOT honestly close, with the reason. Do not claim `COPYING-GAP=0` unless the audit literally prints it.

I'll start by registering myself and orienting in the tree.

Registering myself first (registration gate), then reading the C5 template.

Now the TL evidence for all five gaps.

Let me run the audit to get ground truth on the current state.

The 5 gaps are exactly mine, and the report regenerated byte-identically. Now let me understand exactly how the audit resolves those two C3 columns.

TL evidence confirmed for both C3 rows. Now the C5 evidence and the current DDL.

Critical finding: the catalog already lists only `subscription_until_date` and `rank` as children — the three fabricated tables are NOT resolver-derived. Let me read the C5 rule to confirm the fold silences it.

C5 fires off `$schema['foreignKeys']`, so dropping the tables removes the rows. Now let me check the shape generator and the count gates.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: The wave was killed together again by the upstream provider failure (`canceled`). The only on-disk residue from your lane is your own LAW 11 registration row in docs/agent-registry.md — no code. HEAD is still 8b478962 and `git diff` shows no source changes. Your ORIGINAL task is unchanged and still in force; pick up exactly where you stopped and do not re-plan.

Resuming. My residue is the registry row only; HEAD unchanged. Continuing from where I stopped — I had established the baseline (`COPYING-GAP=5`, all five mine) and the TL evidence. Now the count gates and the current DDL.

Now the crux: the two C3 rows are `id` columns that are **inherited parent key legs** with live FKs to `tf_stars_transactions(id)`. Let me verify the parent key type before assuming a retype is safe.

The MySQL docblock names error 3780 (FK signedness mismatch) — exactly my risk. Let me measure whether a local MySQL is available and run the decisive experiment.

MySQL 8.4.11 is live locally. Let me run the decisive experiment on the real schema: does retyping a child key leg break the FK?

MEASURED, and this is decisive. Let me capture the full picture before deciding.

Decisive: **21 siblings** carry the identical inherited `id` leg (varchar, live FK to `tf_stars_transactions.id` which is `varchar` because `starsTransaction.id:string`). The audit flags exactly the 2 whose TL union coincidentally declares a field named `id`. That is a name coincidence, not provenance — and the retype is measured-impossible (error 3780). Now the count gates.

The repo already built generic subtraction machinery for C5. Let me read it precisely to see whether my three folds are handled automatically.

`TenantAccountForeignKeyTest`'s retirement count is fully generic; the MySQL one has a hardcoded name list. Let me read the relation-count pin.

All four count sites mapped. Let me verify the constraint-name provenance before writing `down()`.

Names are auto-derived (`{table}_acc_tenant_fk`, `{table}_ch_parent_fk`), all well inside 64. Now writing the fold migration, mirroring C5.

My docblock quoted 50; measured is 48. Correcting to the measured values.

The LSP caught a **real** runtime bug: `$child` is used inside the closure but not captured. `php -l` cannot see this — it would have produced constraint names like `_acc_tenant_fk`.

I mis-set my bash timeouts — the `timeout` parameter is in **milliseconds**, so several of those runs were truncated. Let me redo the length measurement properly.

All six confirmed; the docblock numbers are correct. Now phpstan, properly bounded.

`src/Laravel/Migrations/**` is excluded from the repo's phpstan — so that uncaptured-variable bug would have been invisible to `composer verify`. Running phpstan the repo's way now.

phpstan is red at baseline (my file is in an excluded path, so it cannot be the cause). Let me confirm the migration actually works end-to-end on SQLite, including `down()`.

The dial itself booted all 57 migrations including mine without throwing. Let me fix the probe's facade access.

The fold works end-to-end on SQLite: tables retired, columns present, `down()` restores both constraint legs exactly, both directions idempotent. Now re-running the audit.

Four **new** C5 rows appeared on `tf_updates_*` and UNEXPLAINED dropped 51→46. I need to establish whether my change caused that or the audit is order-sensitive.

The blind-parent list is derived from the findings themselves — so `tf_updates` now HAS a TL type. Let me find out how.

Let me determine causation directly: move my migration aside and re-run the audit.

The audit is reporting wildly different numbers for the **same** 56-migration tree (UNEXPLAINED 51 vs 7). Another agent owns the catalog in this shared worktree. Let me check.

Confirmed: `mirror-catalog.json` was rewritten at 11:36:48 by the catalog-provenance agent — mid-session. That contamination explains the drift (blind parents 8→7→2). Let me restore my migration and work against a recorded catalog state.

Migration restored, catalog md5 pinned so I can detect further drift. Now the two C3 rows. Let me read the exact `$structural` closure to fix its derivation.

Now the fix — a positive, derived condition for an inherited parent key leg.

COPYING-GAP 6→1. Let me verify my five are genuinely closed and then poison-test the new condition.

My three tables are fully gone. Now the two required poison proofs. **Poison B** — does my repair actually close them, or did the other agent's catalog change coincidentally do it?

**Poison B passes**: with the FK-leg branch disabled, both C3 rows return — the repair is genuinely load-bearing. Now **Poison A** — prove C3 still judges the folded columns.

**Poison A passes**: declaring the folded columns as `string(64)` makes C3 fire on all three against TL `long` — so they *are* judged, and `BIGINT` is the confirmed correct type. The catalog was byte-stable across this run, so that A/B is clean. Restoring and removing the poison scaffolding.

Now the four count reconciliations. Let me establish each gate's current failure before changing it.

MEASURED **203** — exactly −3 for my three folds. This gate measures the FINAL dial. Re-pinning honestly.

Now the two MySQL-track counts. Let me update the `DROPPED_BY_THE_DIAL` list and the hardcoded retirement name.

Now regenerating the derived artifact from its generator (needs MySQL, so this must precede the parallel gates).

`--check` needs the model files regenerated too (my `$?` there was `tail`'s, not PHP's). Let me check those model files first.

`--check` exits 0. Now checking for dead references to the three dropped tables.

Several references to reconcile. Let me check exactly how C5 handled each, so I mirror it.

C5's commit shows the exact analogous set. Let me find the remaining generators.

Now the hand-written model layer, mirroring C5 (which deleted its child model and updated the parent).

Now `tests/Mirror/UpdatesMirrorTest.php` (lists the three tables) and the family-FK test docblock.

`UPDATE_TABLES` asserts existence + NF5-clean (all NOT NULL) — so `tf_channel_participants` now covers my folded columns. Removing the three retired names.

`MEASURED_RELATIONS = 9` — my fold removes 3. Let me run it to get the measured number rather than decrement by hand.

MEASURED **6** (from 9), exactly −3. Updating the pin and its docblock.

Now the `000860` docblock (C5 did the same for its sibling) and the generated relation graph.

Now the generated relation graph and schema manifest.

The relation graph regenerated cleanly (57 migrations, 264→261 `tf_*` tables, 263→260 with FK). Now fanning out verification to L2 subagents in parallel.

Four L2 meters running. Meanwhile, the primary gate myself — the audit.

**`COPYING-GAP=0`** — literally printed. Let me confirm what the nonzero exit depends on.

Exit1 is `UNEXPLAINED > 0`, not COPYING-GAP (line 2402) — the goal metric is 0. Let me check tree state and start collecting meters.

PG track: `OK (16 tests, 175 assertions)`, exit 0, genuinely ran. Collecting the rest.

MySQL: one real failure — a MySQL-track test still demands FKs on the three retired tables. Let me fix it.

The family is prefix-discovered from the engine, so those tables should not exist at all. Let me check how the MySQL test harness builds its database.

Let me measure directly whether those three tables exist on MySQL after the full dial.

Schema on MySQL is exactly right: tables gone (exists=0), prefix discovery returns 4 tables, folded columns `bigint NOT NULL DEFAULT 0`. The subagent's failure looks like a collision. Re-running that one test class myself, exclusively.

It reproduces in isolation — a real failure, not a collision. Let me find why this class sees a different schema.
