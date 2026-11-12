You are lane `FK-FAMILY-CHATS` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-CHATS | L1 | Phase 4.2 family 8 — tf_chats, ~5 relations | src/Laravel/Migrations/2026_10_04_000880_*.php + tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php + tests/MySql/TfChatsFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of **`tf_chats`** — 5 children, all `(account_id, id)` → `tf_chats`: `tf_chats_access_hash`, `tf_chats_admin_rights`, `tf_chats_default_banned_rights`, `tf_chats_migrated_to`, `tf_chats_photo`. Small and uniform — cheapest family per relation.

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_chats$" | tee /tmp/fk-chats.txt
wc -l /tmp/fk-chats.txt
```
Record it — may not be 5.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- The helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) — **verify by reading, not prose.**

## RULES
1. Hand-written join column lists FORBIDDEN — use the family helper.
2. **Never widen/narrow a PK to fit.** Leave out, record exact string + reason, report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000880`; if taken, next free and say so.
4. **MySQL acceptance MANDATORY.**
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php`
- `tests/MySql/TfChatsFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files. Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_chats`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_chats timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChatsFamilyFkOnMysqlTest.php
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
Derived list + count + command; files; RED/GREEN verbatim; bite proof; MySQL verbatim + code/slot; any relation LEFT OUT with exact string + measured reason; anything contradicting this brief.

I'll start with my first action: the registry row.

Registry row appended next, then I'll derive my relation list.

Registry row landed. Now deriving the relation list and reading the template in parallel.

Derived exactly 5, matching the brief. Now reading the gate template and verifying the helpers.

Now verifying the helpers and where the `tf_chats` children are created.
