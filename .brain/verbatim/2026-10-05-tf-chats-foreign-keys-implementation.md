You are lane `FK-F8` (re-dispatch #2) at **level L1** in the Teleframe repo (`/home/me/Documents/projects/teleframe`, branch `main`). You own ONE goal end to end: Phase 4.2 family 8 — real foreign keys for the `tf_chats` family. Do NOT expand into another lane's files, do NOT re-decide the goal.

A previous dispatch of this exact lane DIED SILENTLY at first response (0 messages produced). So: **your absolute FIRST action is the registry row below — before any reading, any thinking out loud, any analysis.** Do it immediately, then work.

**FIRST ACTION, before anything else:** append a row to `docs/agent-registry.md`: agent id `FK-F8`, level L1, rung execute, parent `teleframe-L0`, artifact `src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php + tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php + tests/MySql/TfChatsFamilyFkOnMysqlTest.php`, start + first-action timestamps. Verify it landed with `grep -n "FK-F8" docs/agent-registry.md | tail -3`.

**OPERATING RULES (non-negotiable):**
1. Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds immediately after the flags.
2. NEVER `git add -A`, NEVER `git commit`. The integrator commits. Do not stage anything.
3. NEVER touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` — HELD by the integrator (both dial pins are 42, moving together after your migration is committed). **The integrator moves both pins. You must not.**
4. NEVER regenerate `docs/schema/mirror-relation-graph.md` — GENERATED, CLEAN tree only (D-012).
5. Never read `.env`. Never print a real credential. MySQL scratch: user `teleframe_track`, password `TrackLocal!2026`, host `127.0.0.1`, port `3306`, db `teleframe_mysql_track` — a committed loopback throwaway, already in `tests/Concerns/RunsMysqlMigrations.php`.
6. The layer-227 TL is at `schema/sources/TL_telegram_v227.tl` (REPO ROOT) — NOT `src/Schema/schema/sources/`.
7. Long runs (>5 min) → GitLab CI via `glab` (host `gitlab.pubg-sell.ir`), never a blocking terminal. Background long runs to a log file and poll: `nohup … > /tmp/fk8.log 2>&1 &`.
8. TDD: confirm the failing test fails for the RIGHT reason before implementing.
9. Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.
10. On any external error (429, dropped stream, timeout): RETRY the same call about every 10s. Never stop for a transport error.
11. Every number you publish must carry the command that produced it.

## CONTEXT

Phase 4 is finishing the FK build-out. Phase 0 landed 265 **tenant** FKs (every `account_id` → `telegram_accounts.user_id`). What remains are the **intra-mirror** relations. The anti-rot gate `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` is RED ON PURPOSE: it names the relations that are declared by `MirrorCatalog::singleParent()` and mechanically FK-able but carry no constraint. Your family is ~5 of them.

**Read these first, in this order — they are your template and they encode the rules:**
- `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` — read your family block AND the 7 numbered RULES above the families, plus "HONEST LIMITS".
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the ONE family already landed (38 discovered, 1 refused, 37 constrained). **Copy its shape.**
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template including its control half.
- `tests/MySql/MySqlTestCase.php` — gives you `migratedMysqlConnection()`.

## YOUR FAMILY

**Family 8 — `tf_chats`, ~5 relations** → migration stem `2026_10_04_000880`.
Expected children: `tf_chats_access_hash`, `tf_chats_admin_rights`, `tf_chats_default_banned_rights`, `tf_chats_migrated_to`, `tf_chats_photo` — all keying `(account_id, id)` → `tf_chats`.

**Derive your own relation list — do NOT transcribe those 5 names.** Ask the code:
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_chats$"
```
**CONCURRENCY WARNING:** lane `MRP-VERIFY` is concurrently changing `src/Schema/Mirror/MirrorRelationPlan.php`, which computes this gate's relation list — it removes a false positive, so the expected total moves from 129 to **128**. Your count may differ from 5 because of that. Re-derive, use YOUR count, and say so. D-010: a guessed instance proves the sweep was incomplete.

## THE RULES THAT DECIDE WHETHER YOUR FAMILY CAN LAND

1. **A hand-written join column list is FORBIDDEN.** Every constraint must go through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so the join columns and the on-delete rule stay derived from ONE place. **Verify the helper list by reading the migrations that call it — not by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason, report it. Do not touch a primary key.
3. **Every negative assertion ships with a CONTROL HALF** — the same orphan insert run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template. A negative assertion without a control is vacuous.
4. **Discover, do not transcribe.** Read the executed schema; never hand-write a table list into the migration.

## VERIFICATION — all of it, with output

a. **SQLite gate green:** `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php 2>&1 | tail -20`

b. **PROVE IT BITES.** Temporarily move your migration out of the directory, re-run your own test — it MUST go red naming the absent constraints. Restore, confirm green. Report both outputs verbatim.

c. **MySQL acceptance is MANDATORY.** SQLite cannot express MySQL error 1452, 3780 (FK column signedness mismatch), 6125 (parent key not unique), 1059 (name >64 chars), or 1170 (TEXT in a PRIMARY KEY).
   `cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChatsFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   Write that MySQL test yourself: (i) a valid child row LANDS, (ii) an orphan row is REFUSED with **MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never the SQLSTATE slot), (iii) the CONTROL HALF — the same orphan insert with `SET SESSION foreign_key_checks = 0` MUST land, proving the refusal came from the constraint and not from something else.
   Exceeds 120s. Background it: `nohup env TELEFRAME_MYSQL=1 php vendor/bin/phpunit --no-coverage tests/MySql/TfChatsFamilyFkOnMysqlTest.php > /tmp/fk8-mysql.log 2>&1 &` then poll.
   **KNOWN BLOCKER:** lane `MYSQL-HARNESS` is concurrently fixing a measured defect where `UpdateIngestor::migrationPaths()` applies `2026_09_14_200030`/`200031` twice → MySQL `1050 Table already exists`. If your MySQL run fails with **1050**, that is that lane's known defect, NOT your family. Record it, report it, continue — do NOT fix it and do NOT edit `UpdateIngestor.php` (another lane owns it). Re-run your MySQL half once at the end in case they landed their fix.

d. **Re-run the anti-rot gate** for your delta: `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -25`. Report how many relations it names now versus before.

## REPORT BACK
Exact files created; the discovered relation count and the helper used; the SQLite gate summary line; before/after output proving the gate bites; the MySQL 1452 evidence including the control half; the anti-rot gate delta. State any relation you deliberately left unconstrained and the mechanical reason. Do not commit.

I'll start with the registry row — my absolute first action.

Registry row landed (line 434). Now reading the plan and template.
