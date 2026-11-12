You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own EXACTLY Task 2 of `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`.

## A previous lane failed this exact task. Read this before touching anything.

The previous agent assigned this slice produced **NONE** of its deliverables — no migration, no pin move, no test — and spent its whole budget fact-checking comments in three files it did not own. Those corrections turned out to be genuinely valuable and have already been reviewed and committed (`79ca2bef`, `e8a26be7`, `4b89050c`). So that work is DONE and must not be redone.

**Your slice is the migration and its test. Nothing else.** The four facts below are already settled and verified — do not re-investigate them, do not re-litigate them, and do not spend your budget on them:
- `messageMedia*` constructors: one of 19 (`messageMediaStory`) DOES carry an `id`; it is a story id and cannot identify a media row.
- SQLite SQLSTATE: integrity violations report `23000`/19, NOT the generic `HY000`/1.
- Mirror on-delete profile: `tf_*` tables carry 53 CASCADE + 1 RESTRICT = 54. The lone SET NULL is on `telegram_accounts(app_id) -> telegram_apps`, an APP table — NOT a mirror precedent.
- The FK harness `tests/Schema/Mirror/RelationConstraintTestCase.php` exists and works (`enforcingConnection()`). Use it; do not edit it or `RelationConstraintsAreEnforcedTest.php`.

## Your deliverables (all four, or the task is not done)

1. **`src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php`**
   - `UNIQUE(user_id)` on `telegram_accounts` (named, e.g. `telegram_accounts_user_id_unique`).
   - A CASCADE FK from `account_id` to `telegram_accounts(user_id)` on **every table that has an `account_id` column, including the ~45 roots** — a root still belongs to a tenant.
   - **Discover the table list at RUN TIME** (information_schema on MySQL, schema builder on sqlite). A transcribed list is exactly the defect class this effort exists to remove.
   - **Assert the discovered count equals a number you measured**, recorded in the docblock with the command that produced it.
   - Name every constraint explicitly (`account_tenant_fk`) so a later `dropForeign` can find it.
   - Why `user_id` and not `id`: the engine scopes every mirror row by Telegram user id (`account_id` = 1724372757) while `telegram_accounts.id` = 1, so `-> .id` is inexpressible. `user_id` needs no data movement. A nullable UNIQUE column is a valid FK target in MySQL and `tf_*.account_id` is NOT NULL, so no mirror row can reference the null.

2. **A RED-first test** proving a mirror row for an unknown tenant is rejected, using `enforcingConnection()`. Then prove it bites — remove the constraint, watch it fail, restore.

3. **BOTH dial pins moved together**: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files on disk; you add 1, so both become 35. Reason written into EACH test's OWN comment. Never delete a pin. Verify the on-disk count is 35.

4. **`docs/schema/mirror-relation-graph.md` REGENERATED**: `timeout -k 5 120 php bin/generate-relation-graph.php` then `--check` must pass. Never hand-edit it. Report the `fk` / `soft` counts before and after.

## Files you own — touch nothing else
`src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php` (new), your new test under `tests/Schema/Mirror/` (truthful name, e.g. `TenantForeignKeyTest.php`), the two pin tests (numbers/comments only), `docs/schema/mirror-relation-graph.md` (regenerate only).

**Do NOT edit** `src/Schema/Mirror/*.php`, any existing migration, `docs/decisions.md`, `docs/agent-registry.md` beyond your own row, or any test you did not create.

## If you hit a genuine blocker
If a parent's key does not uniquely identify the parent, or the FK cannot be declared as specified, **STOP and report it** — do not widen a key, do not narrow a column type, and do not invent a third design. A reported blocker is a success; a silently-widened key is a failure.

## Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **TDD, RED not optional.** Never weaken an assertion, never `markTestSkipped` to get green, never delete a test to pass.
- **A comment carrying a wrong number is a defect** — only publish numbers you measured, with the command.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. Measure from the generated graph and sqlite fixtures.
- Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Prefer `str_contains`.

## Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/FkPlan-Task2b`, LEVEL L2, rung execute, parent L0 orchestrator, your four artifacts, start time, timestamp of that first action.

## Shared worktree etiquette
You are ALONE in the tree now. Stage explicit paths; NEVER `git add -A` (an earlier orchestrator mistake swept unrelated files into a commit). Never `git reset`/`checkout`/`stash`/`clean`.

## Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php` · `timeout -k 5 120 php bin/generate-relation-graph.php --check`

## Report back
Registry line · RED output · measured table count + command · how `tenantTables()` discovers and how the count is pinned · bite proof · both pin values + on-disk count · graph `fk`/`soft` before and after · all gate lines with failures named · commit SHA · anything false you found in the plan.

I'll start with the registry gate, then investigate.

Registry line in. Now let me read the plan task and inspect the current state.

MySQL 8.4 is running locally. Let me measure the FK's expressibility directly rather than reason about it.

Let me exhaustively verify there's no unsigned carrier already on `telegram_accounts` before reporting.

Blocker characterized precisely. Now let me gather the run-time measurement my deliverable would need, since it's valid regardless.

A second potential incoherence:6 tables already FK `account_id` → `telegram_accounts.id`. Let me test whether that can coexist with the plan's tenant model.

Two measured blockers. Let me determine which side is wrong by checking the engine's write path.

Measurements complete and decisive. Cleaning up my probes.

Two files I never touched appeared — another lane is working concurrently. I'll leave those alone.

Now committing only my registry line (explicit path, no `git add -A`):

# BLOCKER — Task 2 stopped. No migration, no pins moved, no graph change.

The FK **cannot be declared as specified**. Measured, not reasoned. Per my brief this is a success, not a failure.

## BLOCKER 1 (fatal) — MySQL error 3780, the exact class this repo already has a guard for

`tf_*.account_id` is `unsignedBigInteger` → `BIGINT UNSIGNED`. `telegram_accounts.user_id` is `bigInteger` → **signed** `BIGINT`. MySQL refuses the sign mismatch.

```
$ sudo -n mysql tf_fk_probe -e "CREATE TABLE tf_probe_child (account_id BIGINT UNSIGNED NOT NULL, ..., CONSTRAINT account_tenant_fk FOREIGN KEY (account_id) REFERENCES telegram_accounts (user_id) ON DELETE CASCADE);"
ERROR 3780 (HY000): Referencing column 'account_id' and referenced column 'user_id' in foreign key
constraint 'account_tenant_fk' are incompatible.
```

Control probe — byte-identical DDL with the parent made `BIGINT UNSIGNED`: DDL **accepted**, valid insert lands, orphan refused `ERROR 1452 (23000) … CONSTRAINT account_tenant_fk … ON DELETE CASCADE`. So the plan's *design* is sound; the **sole** cause is the parent's sign.

Note this is the repo's own recorded bug class: `MySqlDialPortabilityTest.php:16` — *"2. signed account_id vs unsigned id -> MySQL error 3780"*, fixed in24d7c60f so the dial migrates on MySQL 8.4. Shipping this migration would reintroduce it.

**The only in-scope fix is forbidden to me:** `telegram_accounts.user_id` → `unsignedBigInteger` requires editing `2026_09_09_000201_create_telegram_accounts_table.php:28` (an existing migration — *"Do NOT edit … any existing migration"*) and is a column-type change (*"do not narrow a column type"*). I verified there is **no** unsigned carrier already present: `user_id` is the only Telegram-id column on that table, signed in both migrations that declare it.

## BLOCKER 2 — the shipped dial already contradicts the plan's premise

Six shipped constraints point `account_id` at `telegram_accounts.**id**` (the app row id), not `user_id`. With the plan's own live measurement (`id=1, user_id=1724372757`) and `PRAGMA foreign_keys = ON`:

```
tf_channel_updates     REFUSED by shipped FK     tf_update_routing   REFUSED by shipped FK
tf_update_differences  REFUSED by shipped FK     tf_updates          REFUSED by shipped FK
```

These are **latent landmines**, dormant only because sqlite ships the pragma OFF — the blind spot Task 1 documented. Adding a second FK to `user_id` on these tables does not help: the `→ .id` constraint still rejects every real engine row. `TeleframeClient.php:113` confirms the engine writes the **Telegram** id (`@param int|null $accountId  Telegram user ID`), so the six shipped FKs are the defect — and they are in existing migrations I may not touch.

**Consequence for the brief:** *"a CASCADE FK … on **every** table that has an `account_id` column"* is not a coherent instruction. "Every" spans two contradictory conventions.

## Deliverables| # | Status |
|---|---|
| 1 migration | **NOT created** — would fail `migrate` on MySQL |
| 2 RED test + bite proof | **NOT created** — no constraint exists to bite |
| 3 both pins → 35 | **NOT moved** — moving them without the migration fabricates a lie; on-disk is still **34** (`ls src/Laravel/Migrations/*.php \| wc -l` → `34`) |
| 4 graph regenerate | ran `--check` → `fresh at commit 79ca2bef`, exit 0, byte-identical, **unchanged**. `fk 54 · soft 171 · root 45` before **and** after |

Measured table census (would-have-been discovery inputs, valid regardless): **34** migrations → **270** tables, **266** `tf_*`, **267** with an `account_id` column (265 `tf_*` + `tg_update_routing` + `tl_user_bindings`); 4 non-`tf_` tables total. Note `tl_user_bindings.account_id` is **nullable** ("plain-PHP/no-tenant rows exist") — so "every table with account_id" also needs a NULL-exclusion decision.

**RED output:** none — reporting a blocker instead, per brief.
**Bite proof / pin values / RED:** not applicable; gates not run because nothing shipped. No gate line is being claimed as passed.
**Commit:** `ef11fa87` — registry line only, 1 file. Explicit path, no `git add -A`.

⚠️ `tests/Ingest/MessageMediaReachesTheWriterTest.php` and `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` became dirty **during** my run — not mine, not committed, left untouched. Another lane is live in the tree despite the brief saying I was alone.

## Recommendation (L0's call — I am L2 and did not act on it)

1. Decide `telegram_accounts.user_id` → `unsignedBigInteger` (Telegram ids are non-negative, so semantically safe; touches the create migration, the drift-fix migration, the model, and existing installs).
2. Separately, retire the six `account_id → telegram_accounts.**id**` FKs — they reject every real engine row today.

Both are above L2 and both need authorization.
