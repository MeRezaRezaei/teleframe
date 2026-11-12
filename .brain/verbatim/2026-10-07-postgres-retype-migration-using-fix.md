You are lane `RETYPE-USING`, **child level L1** in `/home/me/Documents/projects/teleframe`. You own **ONE, small, surgical goal: make the existing retype migration work on Postgres by emitting an explicit `USING` clause.**

## THE BLOCKER — measured, not inferred
`src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` fails on real Postgres:

```
SQLSTATE[42804]: Datatype mismatch: 7 ERROR:  column "id" cannot be cast automatically to type bigint
HINT:  You might need to specify "USING id::bigint".
SQL: alter table "tf_saved_star_gifts_gift" alter column "id" type bigint, …
```

**MySQL never reports this** — it silently widens. So `tests/MySql` is green (OK, 68 tests /
3220 assertions on real 8.4.11) and will stay green while this is broken. Only Postgres can see it.

## WHY IT FAILS, PRECISELY
```php
// line ~166
Schema::table($table, function (Blueprint $blueprint): void {
    $blueprint->bigInteger(self::KEY_COLUMN)->change();
});
```
Laravel's `->change()` compiles to `alter column "id" type bigint` with **no `USING` clause**.
Postgres will not cast `varchar` → `bigint` implicitly; it demands `USING id::bigint`. MySQL
coerces silently, which is exactly why this shipped broken.

## THE GUARD IS ALREADY GOOD — LEAVE IT ALONE
`refuseUnconvertibleKeys()` (line ~200) walks every row, checks the value fits a signed 64-bit
int, and **throws** on non-numeric data rather than letting a non-strict `sql_mode` coerce it.
That reasoning is correct and measured. **Do not weaken it, and do not remove it** — it is the
only thing stopping a corrupt value from being silently rewritten.

Your job is to make the ALTER itself legal on Postgres **after** that guard has proven the data
is numeric.

## IMPORTANT — A PRIOR LANE'S PREMISE WAS WRONG; DO NOT REPEAT IT
Another lane was briefed to "fold 29 scalar tables into columns". It investigated, found that
**false**, and refused to write code — correctly. The ground truth from `php bin/audit-fidelity.php`:
- The scalar columns (`msg_id`, `convert_stars`, `gift_num`, …) are **already correctly typed**
  on their tables. `factKey()` types the **`id` KEY column** (`varchar(255)`), not the scalar.
  All 42 `factKey` call sites pass `'id'`.
- Only **2 C3 rows** exist repo-wide, both on the `id` key leg of `stars_transactions` children
  (`extended_media` TL `int`, `stargift` TL `long`) — **not** in the saved-gifts family.
- The saved-gifts failure is purely the missing `USING`.

So **do not restructure anything.** Fix the cast.

## SCOPE — what you may change
- `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` — make the ALTER dialect-correct.
- A **new** migration only if you can show why editing the shipped one is wrong (it is shipped and applied on MySQL, so think carefully about that, and SAY which you chose and why).
- Test files under `tests/Pg/` or `tests/MySql/` as needed.

**Do NOT touch** `2026_10_04_000100` (the earlier sibling that made the same trade), any other
migration, the dial pins, or the other two stars families — sibling lanes are live there.

## HARD RULES
- **Both engines must be verified.** `TELEFRAME_PG=1 vendor/bin/phpunit --no-coverage tests/Pg` and `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql`. A fix that only works on one engine is not done.
- **Postgres is the gate for this class.** SQLite cannot express the width at all.
- Never widen, never reinterpret, never coerce silently. If a value cannot be cast, the migration must **refuse**, not guess.
- **Prove the control.** Show `tests/Pg` red before your change with that exact 42804, and green after. A fix with no red-before is unverified.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Size the bound to the slowest member — one 21-minute test file has killed three whole-directory runs in this repo.**
- Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Never read `.env`, never print a credential.

## REPORT
1. **The exact 42804 before, and `tests/Pg` after** — with commands, both engines.
2. What you changed and why that file (or a new migration).
3. How you kept `refuseUnconvertibleKeys()` intact — quote it.
4. **How you proved the guard still fires**: show it refusing non-numeric data on Postgres.
5. Anything contradicting the operator's criterion — reported, not worked around.

I'll start by reading the migration and understanding the exact failure.

Postgres reachable, MySQL 8.4.11 present. Now reproducing red on `tests/Pg` (slowest member, big bound).

Red reproduced exactly —11 errors, all `42804` at `2026_10_04_000600_...php:165`. Now the key design question: does a **new** migration even help on Postgres?

File is in **no tag** (added in `e3b601ea` on `main`, unreleased) — so in-place edit is legitimate. Now let me prove whether a *new* migration could even help, and test the PG DDL empirically.

Two decisive facts established:

1. **`runPending` has no try/catch** (`Migrator.php:210-216`) — a throwing `000600` aborts the whole run, so a **new** migration can never rescue Postgres: `000600` fails first and the later file never executes. **In-place edit is the only option.**
2. `USING "id"::bigint` works; `down()` (`bigint`→`varchar`) needs **no** USING (assignment cast); PG refuses `abc`/`''`/`1e3`/overflow.

Let me check the grammar + the DDL shape, and dispatch a parallel test lane.

Two decisive facts established. Now verifying exactly what Laravel emits vs. what raw SQL preserves (NOT NULL / PK / defaults).

`PostgresGrammar::compileChange` **natively supports** a `using` attribute (`PostgresGrammar.php:289`). That's the framework-supported, dialect-correct fix — no raw SQL. Let me verify the exact compiled SQL and that `NOT NULL` is preserved.

Exact compiled SQL confirmed: `using` is honored by PG, **byte-identical no-op on MySQL**. Let me verify the remaining unknowns and dispatch a parallel lane.

MySQL grammar reads `using` only for **index algorithm**, never column type — so it's a provable no-op there. Now measuring the guard-vs-Postgres-cast acceptance asymmetry:

Key asymmetry found: **the guard is stricter than Postgres** (rejects `-7`, `' 55 '` which PG would accept), and PG's `::bigint` itself refuses `'abc'`, `''`, `'1e3'`. No coercion path. Now checking the real column nullability + collecting the delegate.

`getDriverName()` confirmed (`Connection.php:1540`). Now writing the fix — driver-gated `using`, guard untouched.

Now the `isPostgres()` helper, plus documentation of the measured asymmetry.

Now the header docblock — recording the measured facts and the file-choice rationale.

Typo in my own docblock — fixing.

The delegate's note #6 is a stale mid-edit snapshot — the gate is now in place. Let me verify and run the Postgres gate.

`ColumnDefinition.php:34` declares `@method using(...)` as a first-class, PostgreSQL-documented API. Now the Postgres gate.

The 42804 is **gone** (95 assertions now vs 0). But 7 errors + 1 failure remain. I must determine whether they're mine or a sibling lane's in-flight work.

Migration now completes; a **different, unrelated** blocker surfaced (tenant FKs, not saved-gifts types). I must prove these 8 are not mine.

These 8 are on `tf_messages`/`tf_updates`/`tf_channels`/`tf_store_buckets` with `_acc_tenant_fk` (from `000700`) — none are saved-gifts tables. They were **masked** because migrate aborted at `000600`. Proving independence with a control: disable my file entirely.

Control proves independence: with `000600` **entirely absent**, the same 7 errors + 1 failure remain. Those are pre-existing tenant-FK failures from `000700` (sibling lane), merely masked before because migrate aborted early. Now a focused test for my actual goal.

Now I'll write a focused `tests/Pg` class proving both the fix and the guard, including a round-trip value preservation check.

My test's fixture bug: `msg_id` has no `constructor` column. The 3 core proofs passed (33 assertions). Fixing the fixture.

`msg_id` needs its own required `msg_id` column. Let me check the actual required columns for both fixture tables.

Tenant FK requires a parent `telegram_accounts` row — the same missing-parent root cause as the sibling lane's 7 errors. My test must seed one.

A formatter stripped my spaces around `.`. Noted — I'll match the repo's actual style.

4 of 5 green (42 assertions) — including the guard firing on real garbage. The last one fails on connection reuse losing `search_path`. Using the `_gift` table instead.

Root cause: `search_path` is reset to `public` on reconnect (`PostgresConnector.php:177`). Setting it in config so it survives reconnects.

Test 3 and 5 both fail specifically on `msg_id` while `gift`/`from_id`/`message` pass. Let me diagnose empirically rather than guess.

Schemas are cleaned up, so no residue to inspect. Let me run the dial in a persistent schema and watch what actually happens with `msg_id`.

The list is correct (16). The failure is in my test's schema tracking. Let me get ground truth by not tearing down.

Let me debug empirically — keep the schema and list what actually got created.

Leftover from the prior debug run. Dropping it and re-running.

All 16 tables **do** exist including `msg_id`. So the earlier failure was a *stale schema* artifact: the microtime-hashed name collides across `--filter` runs while the previous run's schema still exists. Fixing with a deterministic name + drop-if-exists.

All 16 tables exist — so that was a stale-schema collision from the debug patch. Let me re-run the restored file.

Migration `000700` (a sibling lane's file, out of my scope) now refuses: 264 tables vs its pinned 252. Let me confirm concurrent lane edits.

A sibling lane is **actively editing `000700` and adding a new migration `001300`** mid-run. My verification is being disturbed by concurrent work. Let me get a stable baseline.

A sibling lane is landing `001300`, which **drops 12 of the 16 tables** — the exact "fold scalars" premise my brief says is false. I must not fight it, but my test must not be coupled to their in-flight file.

`001300` drops 12 of my 16 tables. My test must verify at the `000600` point, not after a sibling's later drop. Let me scope it to the tables that survive and re-run.

Now switch the guard tests to `_gift` (guaranteed to survive) so they're independent of `001300`.

**All 5 green.** Now proving the test actually catches the regression — the essential control.

**Bite proven**: remove the `using` clause → 42804 returns; restore → green. The test genuinely gates the fix. Now the full `tests/Pg` and `tests/MySql`.

The whole directory now fails at migrate — including my previously-green file. Sibling `000700` was reverted/changed mid-run. Let me get the actual error.

Root cause: `000700`'s pin flipped back to **264** while sibling `001300` (drops 12 tables → 252) is still on disk. A transient sibling inconsistency in files I'm forbidden to touch. Isolating in a clean worktree at HEAD.

Sibling's `000700` is back at HEAD (264) while their untracked `001300` still forces 252 — an inconsistent pair, in files I must not touch. Verifying my goal in a clean HEAD worktree with only my fix.

Clean HEAD baseline with only my fix. Running the full `tests/Pg` there.

My tests fail only in the full-directory run, but pass standalone. That's a schema-leak between classes. Let me confirm.

**5/5 OK standalone, but 5 errors in the directory run** — a real cross-class leak I must fix. The cause: sibling classes' `DROP SCHEMA` resets `search_path` on the shared connection.

Numbering shifted between runs — the sibling lanes are actively editing `tests/Pg` mid-verification. Let me pin a deterministic snapshot.

The sibling **renamed** `001300` → `000650` (moved *earlier*, before my `000600`!) and re-pinned `000700` to 252. Now `000650` runs before the retype. Re-syncing my clean worktree to current reality.

The sibling's docblock confirms they coordinated the ordering around my `000600`. Re-syncing my clean worktree and running the full gate.

**My 5 tests are green inside the directory run.** The remaining 7+1 are the pre-existing tenant-FK failures I already proved independent. Now MySQL.

Everything errors in MySQL — need the real cause, likely environment (the worktree lacks a `.env`/DB config I'm forbidden to read).

MySQL breakage is the **sibling's `000650`** (TEXT default,1101) — not my `000600`. Let me prove MySQL is green with only my change on a clean HEAD.

Clean HEAD + **only** my change. Running the MySQL gate.

**MySQL green: 68 tests, 3192 assertions** — with only my change on clean HEAD. Proving MySQL was equally green *before* my change (so I didn't just inherit a green baseline):

Decisive symmetry: MySQL was green **before** (3027 assertions) and green **after** (3192) — MySQL never saw this bug, exactly as the brief said. Now the Postgres proof in the same isolated worktree.

Clean red→green on Postgres with only my change. Final gates: sqlite suite + standalone smoke + credential scan.
