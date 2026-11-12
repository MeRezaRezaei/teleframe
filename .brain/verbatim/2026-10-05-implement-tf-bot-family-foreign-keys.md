You are lane `FK-FAMILY-BOTS` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-BOTS | L1 | Phase 4.2 family 5 — tf_bot_*, ~19 relations across 5 parents | src/Laravel/Migrations/2026_10_04_000850_*.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of the **`tf_bot_*` cluster** — ~19 relations across **FIVE parent tables**, not one:
- `tf_bot_infos` (7)
- `tf_bot_inline_results` (6)
- `tf_bot_infos_description` (2)
- `tf_bot_apps` (2)
- `tf_attach_menu_bots` (2) — **these key `(account_id, bot_id)`, a DIFFERENT join shape.**

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_(bot|attach_menu)" | tee /tmp/fk-bots.txt
wc -l /tmp/fk-bots.txt
```
Record it — may not be 19. Break it down per parent table in your report.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- The helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) — **verify signatures by reading, not prose.**
- `src/Schema/Mirror/MirrorTableResolver.php` names `tf_bot_infos` as an entry with an EMPTY name-derived base that declares an explicit `key`. Read that comment — it bears directly on which column your `tf_bot_infos_*` legs must join on.

## RULES
1. Hand-written join column lists FORBIDDEN. **This matters most for you: TWO join shapes across FIVE parents.** If the helper only covers `(account_id, id)` and cannot express `(account_id, bot_id)`, **LEAVE THOSE OUT, record the exact relation string + reason, and report. Do NOT invent a helper.**
2. **Never widen/narrow a PK to fit.** Leave out, record, report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000850`; if taken, next free and say so.
4. **MySQL acceptance MANDATORY.**
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php`
- `tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php`
- `tests/MySql/TfBotFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files. Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_bots`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_bots timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfBotFamilyFkOnMysqlTest.php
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
Derived list + count + command, per parent table; files; RED/GREEN verbatim; bite proof; **explicit finding on the two `tf_attach_menu_bots_*` relations — could the shared helper express `(account_id, bot_id)`, or did you leave them out, and why?**; MySQL verbatim + code/slot; any relation LEFT OUT with exact string + measured reason; anything contradicting this brief.

I'll start with the registry row, then derive the relation list.

Registry row appended. Now deriving the relation list.

19 relations confirmed. Reading the template + helpers.

Now the key pieces: `MirrorRelationPlan` (leg derivation), the resolver comment, the helpers, and the test base.

Helpers are all hard-coded to one parent table — not reusable. The `messageLink()` pattern (legs from `MirrorRelationPlan`) is the model. Reading the leg derivation to verify it handles `(account_id, bot_id)`.
