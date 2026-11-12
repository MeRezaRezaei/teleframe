You are lane `FK-FAMILY-STARS` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-STARS | L1 | Phase 4.2 family 1 — tf_stars_transactions, ~21 relations | src/Laravel/Migrations/2026_10_04_000810_*.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`: land a REAL foreign key for every single-parent relation of the **`tf_stars_transactions`** family, proven on SQLite AND real MySQL 8.4. ~21 children all keying `(account_id, id)` → `tf_stars_transactions`. Largest family, cheapest per relation.

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_stars_transactions$" | tee /tmp/fk-stars.txt
wc -l /tmp/fk-stars.txt
```
Record that count — your evidence; it may not be 21.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE (this family already landed the same way).
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template incl. its control half.
- The helpers it calls (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **Verify signatures by reading the migrations, not prose.**

## RULES
1. **Hand-written join column lists FORBIDDEN** — every constraint goes through the family's existing Blueprint helper. One shared helper, one join shape for you.
2. **Never widen/narrow a PK to fit a constraint.** If a relation can't be constrained without a keying change, LEAVE IT OUT, record the exact relation string and reason, report it.
3. Stem `2026_10_04_000800` is taken. Yours is `2026_10_04_000810`; if taken, next free stem and say so.
4. **MySQL acceptance MANDATORY** — it cannot express 1452/3780/6125/1059/1170.
5. D-010: a hand-fix proves the sweep was INCOMPLETE. D-012: never regenerate the relation graph. D-013: numbers carry their command.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php`
- `tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php`
- `tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes run CONCURRENTLY in this shared worktree.** Do NOT touch: the two dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — integrator owns them), `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, or another family's files. Do NOT run `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE (disjoint by construction)
`dropAndCreateMysqlDatabase()` DROPS whatever name it is given; ten lanes share one server. **Use `TELEFRAME_MYSQL_DATABASE=tf_fk_stars`, nobody else may.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_stars timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php
```
Account `teleframe_track`@`127.0.0.1`; `sudo mysql` over socket; MySQL 8.4.11 on 127.0.0.1:3306. **Never read `.env`, never print a credential.**

**KNOWN CONCURRENT HARNESS DEFECT (not yours):** `UpdateIngestor::migrationPaths()` returns the migrations dir PLUS two entity files that live inside it, so `tests/MySql` currently raises `1050 Table already exists`; and the scratch grant is database-scoped, so a per-lane DB name raises `1142 ALTER command denied`. A `MYSQL-HARNESS-REPAIR` lane is fixing both. If you hit either: record it, verify your SQLite half, and **retry MySQL at the end**. Never work around it by editing `tests/MySql/**` or `tests/Concerns/**`.

## TDD — RED STEP NOT OPTIONAL
1. Write the SQLite gate FIRST; confirm **red for the right reason** (naming absent constraints). A test that should be red and comes back green guards nothing.
2. Write the migration; re-run green.
3. **Prove it bites:** move YOUR migration to `/tmp/`, confirm red naming the absent constraints, restore. Paste both outputs.
4. MySQL gate needs a **control half**: same orphan insert twice — `SET SESSION foreign_key_checks = 0` (must LAND) then at 1 (must RAISE, assert **1452** from `$e->errorInfo[1]`, the DRIVER slot, never SQLSTATE).
5. Prove 1452 exists at all here:
```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS fkprobe CHARACTER SET utf8mb4; USE fkprobe; DROP TABLE IF EXISTS child; DROP TABLE IF EXISTS parent; CREATE TABLE parent (id BIGINT UNSIGNED NOT NULL PRIMARY KEY); CREATE TABLE child (id BIGINT UNSIGNED NOT NULL PRIMARY KEY, p BIGINT UNSIGNED NOT NULL, CONSTRAINT c_fk FOREIGN KEY (p) REFERENCES parent(id)); INSERT INTO child (id,p) VALUES (1, 42);"
sudo mysql -e "DROP DATABASE IF EXISTS fkprobe;"
```
Expect `ERROR 1452 (23000)`. If not, MySQL isn't enforcing — report as blocker, don't claim verified.

## GLOBAL
Every command carries a real timeout `timeout -k 5 <secs> <cmd>`; exit 124 is a NAMED FAILURE you report. Never `markTestSkipped` to green, never weaken an assertion, never delete a test. ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

## REPORT
Derived list + count + command; files created; RED/GREEN verbatim; bite-proof output; MySQL verbatim line + error code and slot; any relation LEFT OUT with exact string and measured reason; how many of yours the anti-rot gate still names; anything contradicting this brief.

I'll start with the registration gate, then derive my relation list.

Registered. Now deriving the relation list from the sweep.

21 relations, all uniform `(account_id,id)`. Reading the template and probing 1452.
