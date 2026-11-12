You are lane `FK-FAMILY-MISC` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-MISC | L1 | Phase 4.2 family 10 — tf_update_differences + tf_updates_pts + misc, ~9 relations, MOST HETEROGENEOUS | src/Laravel/Migrations/2026_10_04_000900_*.php + tests/Schema/Mirror/TfUpdateDifferencesMiscFamilyForeignKeyTest.php + tests/MySql/TfUpdateDifferencesMiscFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of the **MOST HETEROGENEOUS family — FIVE join shapes across FOUR parents**:
- `tf_update_differences_*` (4) key `(account_id, position)` → `tf_update_differences`
- `tf_updates_pts_count(account_id,seq,position)` → `tf_updates_pts` (1) — **THREE legs**
- `tf_business_chat_links_*` (2) key `(account_id, link)` → `tf_business_chat_links`
- `tf_saved_reaction_tags_title(account_id,saved_reaction_tag_id)` → `tf_saved_reaction_tags` (1) — **the leg is NOT named `id`**
- `tf_wallpapers_settings(account_id,id)` → `tf_wallpapers` (1) — **the PARENT is `tf_wallpapers`, not `tf_wallpapers_settings`**

**The plan explicitly authorises splitting:** "Split it further if the helpers do not unify." If the shapes genuinely do not share a helper, land MORE THAN ONE migration — each takes the next free stem after `2026_10_04_000900` (000910, 000920, …) and you report every file. **Do NOT invent a helper to force a false unification.**

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ (tf_update_differences|tf_updates_pts|tf_business_chat_links|tf_saved_reaction_tags|tf_wallpapers)" | tee /tmp/fk-misc.txt
wc -l /tmp/fk-misc.txt
```
Record it — may not be 9.

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- The helpers: `linkChild`, `participantLink`, `channelUpdateLink`, **`differenceLink`**, `factKey`. **`differenceLink` likely serves your `tf_update_differences_*` legs — read it.** Verify each signature by reading the migrations, not prose.

## RULES
1. Hand-written join column lists FORBIDDEN — use the matching helper. **If no helper expresses a shape you need, LEAVE THAT RELATION OUT and report it.**
2. **Never widen/narrow a PK to fit.** Leave out, record, report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000900`, plus 000910/000920… if you split.
4. **MySQL acceptance MANDATORY.** The three-leg `tf_updates_pts_count(account_id,seq,position)` is most exposed to **3780** (signedness) and **6125** (parent key not unique over three legs). Measure both sides' real column types on the engine.
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000900_add_tf_update_differences_and_misc_family_foreign_keys.php` (+ 000910/000920… if split)
- `tests/Schema/Mirror/TfUpdateDifferencesMiscFamilyForeignKeyTest.php`
- `tests/MySql/TfUpdateDifferencesMiscFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, `src/Schema/Mirror/**`, `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files — **NOT stems 000810–000890, siblings own those.** Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_misc`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_misc timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfUpdateDifferencesMiscFamilyFkOnMysqlTest.php
```
`sudo mysql` over socket works; MySQL 8.4.11 on 127.0.0.1:3306. **Never read `.env`, never print a credential.**

**KNOWN CONCURRENT HARNESS DEFECT (not yours):** `migrationPaths()` returns the dir PLUS two entity files inside it ⇒ `1050 Table already exists`; scratch grant is database-scoped ⇒ `1142 ALTER command denied`. `MYSQL-HARNESS-REPAIR` is fixing both. If you hit either: record, verify SQLite, **retry MySQL at the end**. Never work around it by editing `tests/MySql/**`/`tests/Concerns/**`.

## TDD — RED STEP NOT OPTIONAL
1. SQLite gate FIRST; confirm **red for the right reason**.
2. Migration(s); green.
3. **Bite proof:** move YOUR migration(s) to `/tmp/`, confirm red, restore. Paste both.
4. MySQL gate needs a **control half PER JOIN SHAPE**: orphan twice — `foreign_key_checks = 0` (LAND) then 1 (RAISE, assert **1452** from `$e->errorInfo[1]`, DRIVER slot).
5. Prove 1452 exists:
```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS fkprobe CHARACTER SET utf8mb4; USE fkprobe; DROP TABLE IF EXISTS child; DROP TABLE IF EXISTS parent; CREATE TABLE parent (id BIGINT UNSIGNED NOT NULL PRIMARY KEY); CREATE TABLE child (id BIGINT UNSIGNED NOT NULL PRIMARY KEY, p BIGINT UNSIGNED NOT NULL, CONSTRAINT c_fk FOREIGN KEY (p) REFERENCES parent(id)); INSERT INTO child (id,p) VALUES (1, 42);"
sudo mysql -e "DROP DATABASE IF EXISTS fkprobe;"
```
Expect `ERROR 1452 (23000)`. Else report blocker.

## GLOBAL
Real timeout per command; exit 124 NAMED FAILURE. No skip-to-green, no weakened assertions, no deleted tests. ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

## REPORT
Derived list + count + command **grouped by join shape**; **whether you split and why**, naming the exact helper signature that forced it (or unified it); **your explicit finding on the `tf_saved_reaction_tags_title(account_id,saved_reaction_tag_id)` leg — which column is it really?**; **your explicit finding on `tf_wallpapers_settings → tf_wallpapers` — confirm the parent**; files; RED/GREEN verbatim; bite proof; measured column types for the three-leg relation; MySQL verbatim + code/slot; any relation LEFT OUT with exact string + reason; anything contradicting this brief.
