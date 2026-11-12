You are lane `REACH-SWEEP`, **child level L2** of L1 lane `ELOC-TENANT` in the PHP repo `/home/me/Documents/projects/teleframe`. You own ONE narrow read-only measurement task. You must NOT edit any file. You must NOT run the full test suite, `teleframe:regenerate`, `migrate:fresh`, or `teleframe:daemon`. Never read `.env`, never print a session value / access_hash / DB password.

## GOAL
Produce an exact, MEASURED census of the shipped mirror's declared foreign keys, so two conflicting figures can be reconciled:
  - the operator states **476 foreign keys**;
  - `src/Schema/Generator/ModelGenerator.php` docblock states **475** ("475 foreign-key constraints declared BY `tf_*` tables. Of those, 211 have both endpoints inside the mirror and are emitted here as 422 relations. The remaining 264 are `account_id -> telegram_accounts.user_id`");
  - lane `ELOC-REACH` earlier measured **211 of 476 reachable**.
Note 211 + 264 = 475, not 476. Find out where the 476th constraint is, or establish which number is right and why.

## HARD RULES
- **Every number you report, with the exact command that produced it.** Never transcribe a number from a docblock, a plan, another lane, or this prompt. If a docblock says 475 and your measurement says 476, the measurement wins and you say so.
- **Discover, never transcribe.** No hand-written table/column/FK list.
- Every shell command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a NAMED failure you report — never silently retried.
- Never poll a log waiting for a run.

## HOW TO MEASURE (the shape is already proven to work)
Read `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` first. It shows how to execute the shipped dial against an in-memory SQLite connection WITHOUT the console kernel: iterate `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor::migrationPaths()`, `require` each migration file, and call `$migration->up()`. Its `readForeignKeys()` reads `PRAGMA foreign_key_list(<table>)` from every non-`sqlite_%` table in `sqlite_master` and groups rows by constraint `id` (one row per LEG). That grouping is essential: counting raw PRAGMA rows counts COLUMNS, not constraints.

Prefer writing a THROWAWAY measurement script OUTSIDE the repo (e.g. `/tmp/codeg-acp/1887-7e682277/opencode/`), or a PHP script you run via `vendor/bin/phpunit`'s existing bootstrap if a bare script cannot boot the container. Do NOT add files to the repo working tree. If you cannot boot a Laravel container outside phpunit, the acceptable route is to write the script under /tmp and bootstrap the same way the tests do — inspect `tests/Schema/TestCase.php` and the repo's `vendor/autoload.php` to work out how.

## WHAT TO REPORT (this exact structure)
1. **Total declared foreign-key CONSTRAINTS** in the executed schema, counted by constraint id, split by whether the declaring (child) table is a `tf_*` mirror table or not. Give the command.
2. **Of the `tf_*`-declared constraints: how many have BOTH endpoints inside the mirror** (child and parent are both `tf_*` tables) — i.e. the "reachable/in-layer" set. Give the command.
3. **Of the rest: how many are `account_id -> telegram_accounts.<column>`**, and confirm which column of `telegram_accounts` they target. Give the command.
4. **Any constraint that is NEITHER in-layer NOR `account_id -> telegram_accounts`** — this is where the 475-vs-476 discrepancy must live. If you find exactly one, name the child table, parent table, the constraint's declared name if the DDL gives one, and its full leg list in order. This is the single most important item in your report.
5. **Do the numbers 211 and 264 reproduce?** State yes/no per number with the measurement that settles it. If your in-layer count is not 211, say what it is and why you believe your number over the docblock's.
6. **Multi-leg vs single-leg distribution** of the in-layer constraints (how many have 1 leg, how many 2, 3, 4, 5+), because composite keys are the thing the tenant-pin work turns on.

## CONSTRAINTS ON YOUR OUTPUT
- Numbers only where a command backs them. If you could not measure something, say "NOT MEASURED" and say why — an honest gap beats a plausible number.
- Do not speculate about fixes, do not propose code, do not edit anything. Report the census and the discrepancy only.
- End with a one-line verdict: is 476 right, is 475 right, and if neither, what the true total is.

I'll start by reading the test file that shows the proven measurement approach.

Now let me write a throwaway measurement script outside the repo.

Found it. Let me get the exact details of the 476th constraint and refine the leg distribution.

The 476th constraint is found. Let me confirm with a second independent counting method and re-verify determinism.

My measurement is stable across runs. Let me settle the one remaining question — whether the registry's "476 → 475 (−1)" counter was scoped to `tf_*` tables.

Working tree is byte-identical to what I found at start — I edited nothing in the repo.

---

# FK CENSUS — lane `REACH-SWEEP` (L2)

**Method.** Booted a Testbench container outside the console kernel (same providers as `tests/Schema/TestCase.php`), executed all **55** shipped migrations' own `up()` (identical iteration to `EveryRelationConstrainsItsWholeDeclaredKeyTest::migrateSurface()`), then read `PRAGMA foreign_key_list` from every non-`sqlite_%` table, **grouped by constraint `id`** (one PRAGMA row per LEG). Scripts live in `/tmp/codeg-acp/1887-7e682277/opencode/` — nothing added to the repo.

Boot facts (`php fk_census.php`): `migrations executed (up()): 55`, `migration dirs: 1`, `non-sqlite tables: 269`, `driver: sqlite`. **All figures below reproduced identically on a second full run** (`php fk_census.php` re-run → same 476 / 211 / 264 / 0).

## 1. Total declared FK constraints
```
TOTAL constraints = 476
  declared by tf_* child = 475
  declared by NON-tf_* child = 1
    telegram_accounts => 1
```
Command: `timeout -k 5 180 php /tmp/codeg-acp/1887-7e682277/opencode/fk_census.php`

**Cross-check by a second method** (`fk_verify.php`) — raw PRAGMA rows without grouping:
```
METHOD A (grouped by constraint id) : constraints = 476
METHOD B (raw PRAGMA rows)          : rows/LEGS   = 794   <- counts COLUMNS
difference (extra legs, composite keys) = 318
```
794 legs matches the independently recorded MySQL figure "476 FKs over 794 legs" (`docs/agent-registry.md:721`).

Table census (`fk_tables.php`): 269 tables = **265 `tf_*`** + 4 non-`tf_*` (`telegram_accounts`, `telegram_apps`, `tg_update_routing`, `tl_user_bindings`).

## 2. `tf_*`-declared with BOTH endpoints in the mirror
```
in-layer (child tf_* AND parent tf_*) = 211
```
Command: `fk_census.php`. At 2 relations per in-layer constraint: **422 relations** (`fk_detail.php` §F) — exactly the docblock's 422.

## 3. `account_id -> telegram_accounts.<column>`
```
constraints = 264
  parent table(s) targeted : telegram_accounts
  telegram_accounts target columns: user_id => 264
  child columns used              : account_id => 264
  distinct child tables          : 264
```
Command: `fk_census.php`. **Confirmed: every one of the 264 targets `telegram_accounts.user_id` from `account_id`, single-leg.** Independently corroborated by the leg census (`fk_verify.php`): `account_id => 475` legs total = 264 (to `telegram_accounts`) + 211 (in-layer tenant legs).

## 4. NEITHER in-layer NOR `account_id -> telegram_accounts`
```
count = 0
```
**The discrepancy is NOT here.** It is one level up: the 476th constraint is declared by a **non-`tf_*` child**, so it falls outside the docblock's 475-frame entirely.

Full detail (`fk_detail.php` §A):
```
child table : telegram_accounts
parent table: telegram_apps
legs        : app_id -> telegram_apps.id
on_update   : NO ACTION   on_delete: SET NULL
PRAGMA rows : 1
```
Executed DDL read back from `sqlite_master`:
```sql
CREATE TABLE "telegram_accounts" (..., "app_id" integer, ...,  foreign key("app_id") references telegram_apps("id") on delete set null on update no action)
```
- **Child:** `telegram_accounts` · **Parent:** `telegram_apps` · **Declared name:** **none** — the shipped SQLite DDL records no constraint names (confirmed: `PRAGMA table_info('telegram_accounts')` has no name column populated, and the `CREATE TABLE` names no constraint).
- **Leg list in order:** 1 leg — `app_id → telegram_apps.id`.
- Declared by the shipped dial at `src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php` (confirmed as the file naming `telegram_accounts`; 11 shipped migrations reference the table).
- This is an **application-layer** table (it is the parent of the 264 tenant legs), so it is out of scope for a `tf_*`-mirror generator by construction — which is why `ModelGenerator`'s 475 is internally consistent and simply not the total.

## 5. Do 211 and 264 reproduce?
| figure | measured | reproduces? | settled by |
|---|---|---|---|
| **211** in-layer | 211 | **YES** | `fk_census.php` §2, twice |
| **264** `account_id→telegram_accounts.user_id` | 264 | **YES** | `fk_census.php` §3, twice |
| 211 + 264 | 475 | — | equals the `tf_*`-declared count exactly |
| neither-bucket | **0** | — | so 475 is fully accounted for |

Both reproduce, and there is **no unclassified residue**. The docblock's 475 and its 211/264 split are **correct as scoped**; 476 is the **unscoped** total of the same executed schema.

Supporting detail on the registry's "constraints 476 → 475 (−1)" entry (`docs/agent-registry.md:710`): I probed the schema immediately before and after `2026_10_04_001200_drop_false_sibling_foreign_keys` (`fk_scoped.php`):
```
BEFORE 001200: ALL=476  tf_*=475     delta ALL=0  delta tf=0
AFTER  full dial: ALL=476  tf_*=475
```
That drop is a **no-op on this tree's executed SQLite schema** — so the recorded −1 was not reproduced by counting the executed constraint ids. That is a secondary inconsistency between a registry row and the tree; I measured it but did not investigate further (outside my assigned scope).

## 6. In-layer leg distribution
```
legs=2 => 143
legs=3 => 30
legs=4 => 37
legs=5 => 1        (max legs seen = 5)
total in-layer     = 211
total LEGS = 529
```
Command: `fk_detail.php` §D. No single-leg in-layer constraints exist; the minimum composite is2. The one 5-leg constraint (`fk_detail.php` §E):
```
tf_messages_reply_markup_rows_buttons => tf_messages_reply_markup_rows
  leg 1: account_id -> tf_messages_reply_markup_rows.account_id
  leg 2: peer_type  -> tf_messages_reply_markup_rows.peer_type
  leg 3: peer_id    -> tf_messages_reply_markup_rows.peer_id
  leg 4: id         -> tf_messages_reply_markup_rows.id
  leg 5: parent_position -> tf_messages_reply_markup_rows.position
```
Note the asymmetric name on leg 5 (`parent_position` → `position`) — the only in-layer leg where the child column name differs from the parent column name.

**NOT MEASURED:** MySQL-side constraint counts (no MySQL in this task; the 794-leg figure above is SQLite, matched against the registry's MySQL text by comparison only). Named constraints — unmeasurable on SQLite, which records none; the DDL is also unnamed.

---

**VERDICT: 476 is the true total of the shipped executed schema; 475 is correct only as the `tf_*`-declared subset — the 476th is `telegram_accounts.app_id → telegram_apps.id`, a single unnamed constraint declared by an application-layer table that the mirror generator deliberately excludes.**
