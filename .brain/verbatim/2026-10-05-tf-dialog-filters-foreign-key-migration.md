You are lane `FK-FAMILY-DIALFILT` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-DIALFILT | L1 | Phase 4.2 family 7 — tf_dialog_filters + title, ~7 relations, TWO-LEVEL chain | src/Laravel/Migrations/2026_10_04_000870_*.php + tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php + tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of **`tf_dialog_filters` + `tf_dialog_filters_title`**, proven on SQLite AND real MySQL 8.4. ~7 relations:
- 6 on `(account_id, id)` → `tf_dialog_filters`
- 1 `tf_dialog_filters_title_entities(account_id,id)` → `tf_dialog_filters_title` — a **GRANDCHILD**.

**YOUR FAMILY'S SPECIFIC HAZARD:** the grandchild's parent (`tf_dialog_filters_title`) must be constrained FIRST, or the grandchild's leg set is ambiguous — you would constrain a child to an unconstrained parent and MySQL raises 1452 on legitimate data. Order the constraints so the parent is added before the grandchild **inside the same migration, with `down()` removing them in reverse order.**

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_dialog_filters" | tee /tmp/fk-dialfilt.txt
wc -l /tmp/fk-dialfilt.txt
```
Record it — may not be 7.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- The helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) — **verify by reading, not prose.**
- `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php` — a sibling "title" table gained a `text` column; check whether `tf_dialog_filters_title` has a TEXT key column, because MySQL **1170** refuses TEXT/BLOB in a PRIMARY KEY and would refuse your whole family.

## RULES
1. Hand-written join column lists FORBIDDEN — use the family helper.
2. **Never widen/narrow a PK to fit.** Leave out, record exact string + reason, report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000870`; if taken, next free and say so.
4. **MySQL acceptance MANDATORY** — a `title` table makes **1170** a live risk. Measure real column types on the engine; don't assume.
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`
- `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php`
- `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files. Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_dialfilt`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_dialfilt timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php
```
`sudo mysql` over socket works; MySQL 8.4.11 on 127.0.0.1:3306. **Never read `.env`, never print a credential.**

**KNOWN CONCURRENT HARNESS DEFECT (not yours):** `migrationPaths()` returns the dir PLUS two entity files inside it ⇒ `1050 Table already exists`; scratch grant is database-scoped ⇒ `1142 ALTER command denied`. `MYSQL-HARNESS-REPAIR` is fixing both. If you hit either: record, verify SQLite, **retry MySQL at the end**. Never work around it by editing `tests/MySql/**`/`tests/Concerns/**`.

## TDD — RED STEP NOT OPTIONAL
1. SQLite gate FIRST; confirm **red for the right reason**.
2. Migration; green.
3. **Bite proof:** move YOUR migration to `/tmp/`, confirm red, restore. Paste both.
4. MySQL gate **control half**: orphan twice — `foreign_key_checks = 0` (LAND) then 1 (RAISE, assert **1452** from `$e->errorInfo[1]`, DRIVER slot).
5. Prove 1452 exists:
```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS fkprobe CHARACTER SET utf8mb4; USE fkprobe; DROP TABLE IF EXISTS child; DROP TABLE IF EXISTS parent; CREATE TABLE parent (id BIGINT UNSIGNED NOT NULL PRIMARY KEY); CREATE TABLE child (id BIGINT UNSIGNED NOT NULL PRIMARY KEY, p BIGINT UNSIGNED NOT NULL, CONSTRAINT c_fk FOREIGN KEY (p) REFERENCES parent(id)); INSERT INTO child (id,p) VALUES (1, 42);"
sudo mysql -e "DROP DATABASE IF EXISTS fkprobe;"
```
Expect `ERROR 1452 (23000)`. Else report blocker.

## GLOBAL
Real timeout per command; exit 124 NAMED FAILURE. No skip-to-green, no weakened assertions, no deleted tests. ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

## REPORT
Derived list + count + command, separating the 6 first-level from the 1 grandchild; **explicit statement of your constraint order and the reverse `down()` order** (this is your family's whole hazard); files; RED/GREEN verbatim; bite proof; measured column types for the title legs (1170); MySQL verbatim + code/slot; any relation LEFT OUT with exact string + reason; anything contradicting this brief.

I'll start with the registration gate — appending my registry row before any other work.

Registered. Now deriving my relation list and reading the template in parallel.

7 relations derived: 6 first-level + 1 grandchild. Now reading the test template and checking the 1170 risk.

`000870` is free. Now reading the create migration for my family — this is where the 1170 TEXT risk lives.

**Key finding already:** `tf_dialog_filters.id` is `integer` (INT) while every child uses `bigInteger` (BIGINT) — MySQL permits INT→BIGINT FK pairs but **not** across signedness. And `tf_dialog_filters_title.text` is TEXT but *not* in the PK, so 1170 looks unlikely. Both must be measured, not assumed.

The MySQL template doesn't exist yet (sibling lane still writing it). Let me find the actual MySQL lane template.
