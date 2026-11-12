You are lane `FK-FAMILY-CHANPART` (re-dispatch #1), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| FK-FAMILY-CHANPART | L1 | Phase 4.2 family 6 — tf_channel_participants + tf_channel_updates, ~9 COMPOSITE peer-scoped relations | src/Laravel/Migrations/2026_10_04_000860_*.php + tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php + tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php | <UTC> | running |`

## GOAL
Phase 4 Task 4.2: land a REAL FK for every single-parent relation of **`tf_channel_participants` + `tf_channel_updates`**, proven on SQLite AND real MySQL 8.4.
- `tf_channel_participants_*` (6) key `(account_id, channel_id, user_id)`
- `tf_channel_updates_*` (3) key `(account_id, channel_id, position)`

**BOTH ARE COMPOSITE AND PEER-SCOPED.** `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` flags this family as **the one most likely to have a wrong leg derivation**. Read `participantLink` and `channelUpdateLink` in the mirror-fact migrations BEFORE writing.

**KNOWN FALSE POSITIVE:** the same work-list documents that `MirrorRelationPlan` prefers a parent's *index within* a row over its `parent_position` sibling, which mis-derives `tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows`. A sibling lane `MRP-LEG-FIX` is concurrently fixing that derivation in `src/Schema/Mirror/MirrorRelationPlan.php`. **Do NOT edit that file and do NOT trust its current output: derive YOUR legs yourself from the family's Blueprint helper and the executed DDL, then compare.** If the gate disagrees with your derivation, that is a finding to report, not a reason to copy the gate.

**You do NOT commit.** Leave work in the tree; report exact paths.

## DERIVE YOUR RELATION LIST — NEVER TRANSCRIBE
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_channel_(participants|updates)" | tee /tmp/fk-chanpart.txt
wc -l /tmp/fk-chanpart.txt
```

READ FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — THE TEMPLATE.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — SQLite gate template + control half.
- `2026_09_14_200031_create_tf_channel_participants_tables.php` — your family's own creating migration, and one of `UpdateIngestor::entityMigrationPaths()`'s off-dial anchors.
- The helpers `participantLink` and `channelUpdateLink`.

## RULES
1. Hand-written join column lists FORBIDDEN — use `participantLink`/`channelUpdateLink`.
2. **Never widen/narrow a PK to fit.** For you this is the TOP risk: a composite peer-scoped parent key that doesn't uniquely identify the parent is a KEYING bug. Leave it out and report.
3. Stems `000800`/`000810` taken. Yours `2026_10_04_000860`; if taken, next free and say so.
4. **MySQL acceptance MANDATORY** — composite keys make **1170** (TEXT in PK) and **3780** (signedness) bite harder. Measure both legs' real column types on the engine.
5. D-010 hand-fix ⇒ sweep INCOMPLETE. D-012 never regen the graph. D-013 numbers carry commands.

## FILES YOU OWN (only these)
- `src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php`
- `tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php`
- your registry row

**Nine sibling lanes CONCURRENTLY.** Do NOT touch: the two dial pins, `docs/schema/mirror-relation-graph.md`, **`src/Schema/Mirror/MirrorRelationPlan.php`** (MRP-LEG-FIX owns it), `tests/MySql/MySqlTestCase.php`, `tests/Concerns/**`, `tests/Ingest/**`, another family's files. Do NOT `git add`/`commit`/`stash`/`checkout --`/`clean`.

## MYSQL DATABASE
`dropAndCreateMysqlDatabase()` DROPS the name given; ten lanes share one server. **Use `tf_fk_chanpart`, nobody else.**
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_fk_chanpart timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php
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
Your OWN derived leg sets for each relation (helper + executed DDL) and how they compare to the gate's — disagreement is a headline finding; derived list + count + command; files; RED/GREEN verbatim; bite proof; measured column types for every composite leg (1170/3780); MySQL verbatim + code/slot; any relation LEFT OUT with exact string + measured reason; anything contradicting this brief.

I'll start with the registration row, then derive the relation list.

Now let me write a probe to measure the executed DDL and live FK state for my family.
