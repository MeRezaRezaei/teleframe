You are lane `FK-F9` at **level L1** in the Teleframe repo (`/home/me/Documents/projects/teleframe`, branch `main`). You own ONE goal end to end: Phase 4.2 family 9 — real foreign keys for the `tf_stars_subscriptions` family. Do NOT expand into another lane's files, do NOT re-decide the goal.

**FIRST ACTION, before anything else:** append a row to `docs/agent-registry.md`: agent id `FK-F9`, level L1, rung execute, parent `teleframe-L0`, artifact `src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php + tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php`, start + first-action timestamps.

**OPERATING RULES (non-negotiable):**
1. Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds immediately after the flags.
2. NEVER `git add -A`, NEVER `git commit`. The integrator commits. Do not stage anything.
3. NEVER touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` — HELD by the integrator (both dial pins are 42 and move together after your migration is committed). **The integrator moves both pins. You must not.**
4. NEVER regenerate `docs/schema/mirror-relation-graph.md` — GENERATED, may only be regenerated from a CLEAN tree (D-012).
5. Never read `.env`. Never print a real credential. MySQL scratch: user `teleframe_track`, password `TrackLocal!2026`, host `127.0.0.1`, port `3306`, db `teleframe_mysql_track` — a committed loopback throwaway, already in `tests/Concerns/RunsMysqlMigrations.php`.
6. The layer-227 TL is at `schema/sources/TL_telegram_v227.tl` (REPO ROOT) — NOT `src/Schema/schema/sources/`.
7. Long runs (>5 min) → GitLab CI via `glab` (host `gitlab.pubg-sell.ir`), never a blocking terminal. Background long runs to a log file and poll.
8. TDD: run the failing test and confirm it fails for the RIGHT reason before implementing.
9. Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.
10. On any external error (429, dropped stream, timeout): RETRY the same call about every 10s. Never stop for a transport error.
11. Every number you publish must carry the command that produced it.

## CONTEXT

Phase 4 is finishing the FK build-out. Phase 0 landed 265 **tenant** FKs (every `account_id` → `telegram_accounts.user_id`). What remains are the **intra-mirror** relations. The anti-rot gate `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` is RED ON PURPOSE: it names 129 relations declared by `MirrorCatalog::singleParent()` and mechanically FK-able but carrying no constraint. Your family is 5 of those 129 — the SMALLEST and cheapest family, so it is a good second reference implementation.

**Read these first, in this order — they are your template and they encode the rules:**
- `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` — the dispatchable work-list. Read your family block AND the 7 numbered RULES above the families, plus the "HONEST LIMITS" section.
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the ONE family already landed (38 discovered, 1 refused, 37 constrained). **Copy its shape.**
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template including its control half.
- `tests/MySql/MySqlTestCase.php` — gives you `migratedMysqlConnection()`.

## YOUR FAMILY

**Family 9 — `tf_stars_subscriptions`, 5 relations** → migration stem `2026_10_04_000890`.
All five key `(account_id, id)` → `tf_stars_subscriptions`.

**Derive your own relation list — do NOT transcribe 5 table names from the work-list.** Ask the code:
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_stars_subscriptions"
```
If the measured count differs from 5, **use your measured count and say so** — D-010: a guessed instance proves the sweep was incomplete.

## THE RULES THAT DECIDE WHETHER YOUR FAMILY CAN LAND

1. **A hand-written join column list is FORBIDDEN.** Every constraint must go through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so the join columns and the on-delete rule stay derived from ONE place. **Verify the helper list by reading the migrations that call it — not by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, LEAVE IT OUT, record it with its mechanical reason, and report it. Do not touch a primary key.
3. **Every negative assertion ships with a CONTROL HALF** — the same orphan insert run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template. A negative assertion without a control is vacuous.
4. **Discover, do not transcribe.** Read the executed schema; do not hand-write a table list into the migration.

## VERIFICATION — all of it, with output

a. **SQLite gate green:** `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php 2>&1 | tail -20`

b. **PROVE IT BITES.** Temporarily move your migration out of the directory, re-run your own test — it MUST go red naming the absent constraints. Restore, confirm green. Report both outputs verbatim. A gate that passes without its migration is decoration.

c. **MySQL acceptance is MANDATORY.** SQLite cannot express MySQL error 1452, 3780 (FK column signedness mismatch), 6125 (parent key not unique), 1059 (name >64 chars), or 1170 (TEXT in a PRIMARY KEY).
   `cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   Write that MySQL test yourself: (i) a valid child row LANDS, (ii) an orphan row is REFUSED with **MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never the SQLSTATE slot), (iii) the CONTROL HALF — the same orphan insert with `SET SESSION foreign_key_checks = 0` MUST land, proving the refusal came from the constraint.
   This run exceeds 120s. Background it: `nohup env TELEFRAME_MYSQL=1 php vendor/bin/phpunit --no-coverage tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php > /tmp/fk9-mysql.log 2>&1 &` then poll the log.
   **KNOWN BLOCKER:** lane `MYSQL-HARNESS` is concurrently fixing a measured defect where `UpdateIngestor::migrationPaths()` applies `2026_09_14_200030`/`200031` twice → MySQL `1050 Table already exists`. If your MySQL run fails with **1050**, that is that lane's known defect, NOT your family. Record it, report it, continue — do NOT fix it and do NOT edit `UpdateIngestor.php` (another lane owns it). Re-run your MySQL half once at the end in case they landed their fix.

d. **Re-run the anti-rot gate** for your delta: `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -25`. Report how many relations it names now versus before.

## REPORT BACK
Exact files created; the migration's discovered relation count and the helper used; the SQLite gate summary line; before/after output proving the gate bites; the MySQL 1452 evidence including the control half; the anti-rot gate delta. State any relation you deliberately left unconstrained and the mechanical reason. Do not commit.

I'll start with the registration gate as required.

Registered. Now reading the templates and the work-list.

Now let me derive my own relation list from the code.

Measured: 5 relations. Now let me find the family's existing Blueprint helper and the templates for the test harness.

The family has its own helper: `factKey`. Let me read it and the family's create blocks.

Key finding: the family's create migration defines `factKey()` — `unsignedBigInteger('account_id')` + `string($key, 255)` — and the parent's PK is `(account_id, id)`. Let me read the harness classes.

Now let me check the test autoload namespace and the `299999` migration for existing constraints on my family.
