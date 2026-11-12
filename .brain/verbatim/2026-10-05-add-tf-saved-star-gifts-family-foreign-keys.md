You are lane `FK-FAMILY-STARGIFTS` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-STARGIFTS | L1 | Phase 4.2 family 4 — tf_saved_star_gifts + gift, ~16 relations | src/Laravel/Migrations/2026_10_04_000840_*.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of **`tf_saved_star_gifts` + `tf_saved_star_gifts_gift`**, proven on SQLite AND real MySQL 8.4. ~15 children keying `(account_id, id)` → `tf_saved_star_gifts`, plus 1 `tf_saved_star_gifts_gift(account_id,id)` → `tf_saved_star_gifts_gift`.

**⚠️ THIS FAMILY HAS A MEASURED TRAP.** `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md` and commit `e3b601ea fix(mirror): the sixteen tf_saved_star_gifts_collection_id key columns are longs, not text` record that these key columns are longs. Two legs are specifically called out: **`tf_saved_star_gifts_message` and `tf_saved_star_gifts_from_id` — check that each is the GIFT's own id and not an unrelated column that merely shares the name.** If either is wrong, LEAVE THAT RELATION OUT and report it. Do not force it.

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_saved_star_gifts" | tee /tmp/fk-stargifts.txt
wc -l /tmp/fk-stargifts.txt
```
Record it — may not be 16.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` and `git show e3b601ea --stat` — the longs-not-text history for THIS family.
- The helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) — **verify by reading, not prose.**

## RULES
1. Hand-written join column lists FORBIDDEN — use the family helper.
2. **Never widen/narrow a PK to fit.** Leave out, record exact string + reason, report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000840`; if taken, next free and say so.
4. **MySQL acceptance MANDATORY — and this family is the one most likely to hit MySQL 3780 (FK column signedness mismatch), because its keys were retyped text→bigint. Check BOTH sides' column types on the real engine; do not assume.**
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php`
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php`
- `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files. Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_stargifts`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_stargifts timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php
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
Derived list + count + command; files; RED/GREEN verbatim; bite proof; **your explicit finding on the `tf_saved_star_gifts_message` and `tf_saved_star_gifts_from_id` legs — gift's own id or not?**; column types measured on BOTH sides of each leg on the real engine (the 3780 check); MySQL verbatim + code/slot; any relation LEFT OUT with exact string + reason; anything contradicting this brief.

I'll start with the registration gate, then derive my relation list.

Registered. Now deriving my relation list from the sweep.

16 relations — matches. Now reading the template, the helpers, and the history in parallel.

16 derived, exactly as briefed. Now checking the two called-out trap legs against the create migration.

Both trap legs verified — but the root's own `id` column type is the real 3780 risk. Checking it.
