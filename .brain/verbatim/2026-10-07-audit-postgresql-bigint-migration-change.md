You are a read-only L2 analysis agent in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel Telegram MTProto package). Report findings as text. DO NOT edit, create, or delete ANY file. DO NOT run any migration, and never run: teleframe:backfill, migrate:fresh, teleframe:daemon, teleframe:regenerate. Never read or print .env or any credential. Every command you run MUST be wrapped in `timeout -k 5 <seconds> <cmd>` with a realistic bound (e.g. `timeout -k 5 60 grep ...`). Do NOT commit anything.

## CONTEXT
I am fixing the migration `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php`. It currently does:

```php
Schema::table($table, function (Blueprint $blueprint): void {
    $blueprint->bigInteger('id')->change();
});
```

That compiles to `alter table "X" alter column "id" type bigint` on Postgres, which FAILS with SQLSTATE 42804 "column \"id\" cannot be cast automatically to type bigint". Postgres demands an explicit `USING "id"::bigint`.

I have verified that `Illuminate\Database\Schema\Grammars\PostgresGrammar::compileChange()` (vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/PostgresGrammar.php:289) natively honors a `using` attribute on the column definition, so calling `$blueprint->bigInteger('id')->using('"id"::bigint')->change()` emits the legal Postgres DDL. I also verified the compiled SQL is BYTE-IDENTICAL with and without `using` on MySQLGrammar (i.e. MySqlGrammar ignores `using`), so it is a no-op on MySQL.

My planned change is to set that `using` clause ONLY when the connection driver is pgsql, so MySQL's emitted SQL is provably unchanged.

## WHAT I NEED YOU TO DETERMINE (read-only, report facts + file:line citations)
1. Does ANY test in `tests/` assert on the exact SQL text emitted by this migration, or pin the SQL of `2026_10_04_000600`? Search broadly: grep for the migration name, for `000600`, for `alter column`, for `bigint`, `USING`, `using(` across `tests/`, `bin/`, `src/Schema/`, and `docs/`. Note especially `tests/Schema/ShipDialGoldenTest.php` (see around line 225) and `tests/Schema/MySqlDialPortabilityTest.php`.
2. Does any test, golden file, or scanner read the SOURCE TEXT of migration files in `src/Laravel/Migrations/` and constrain what may appear inside them (e.g. banning `DB::statement`, requiring `Schema::` facade usage, counting `Schema::table` calls, banning raw SQL, enforcing zero-regex, or a whitelist of allowed functions)? If so, would adding a `getDriverName()` branch or an `if` statement inside the migration violate it? `tests/Schema/MySqlDialPortabilityTest.php` is the most likely candidate (read it fully).
3. `phpstan` runs at level 5 on `src/` only. Report the phpstan config (phpstan.neon / phpstan.neon.dist) and confirm whether `src/Laravel/Migrations/**` is analysed, and whether calling `$column->using(...)` on a `ColumnDefinition` would trip a phpstan error (check if there is a stub/annotation, or whether `using` is an undefined magic property on Fluent). Report the exact phpstan command from composer.json.
4. Confirm whether `getDriverName()` is the correct public API on the Laravel connection version in `vendor/` (check `vendor/laravel/framework/src/Illuminate/Database/Connection.php`), and whether `Schema::getConnection()` exists as a public facade path in this version. Cite the methods.
5. Report whether any docs (e.g. AGENTS.md, docs/verbatim*, .brain/) contain a rule that would forbid editing an unreleased migration in place, or require a NEW migration file for any change to a shipped migration. Quote the rule and cite the file:line.
6. Check `git log --oneline -5` and `git status --short` and report the current branch plus any uncommitted files, so I know the shared worktree state.

## DELIVERABLE
A concise markdown report, max ~400 words, with sections matching the 6 numbered questions. Each finding MUST carry a `file:line` citation and, where relevant, a short verbatim quote of the enforcing code/rule. If a question has NO enforcing code, say so explicitly ("no such gate found") rather than speculating. Do not propose a fix; I only want the facts about what constrains my edit.

I'll investigate systematically. Starting with parallel searches.

Key finds located. Reading the constraining files.

## Report

### 1. Tests asserting exact SQL of this migration — **none**
No test pins the emitted SQL of `000600`. Both files mentioning it do so only in **comments**:
- `tests/Schema/MySqlDialPortabilityTest.php:226` — docblock explaining the 39→40 pin.
- `tests/Schema/ShipDialGoldenTest.php:225` — docblock, same rationale.

Grep for `alter column` / `USING` / `->using(` across `tests/`, `bin/`, `src/Schema/`, `docs/` returned **zero hits on emitted SQL**; the only `alter column` strings are in prose (`docs/plans/2026-10-06-d031-scalar-keys.md:30`, `docs/decisions.md:535`). **No such gate found.**

### 2. Source-text scanners over `src/Laravel/Migrations/` — **one exists, your edit does not trip it**
`PortabilityScanner::violations()` in `tests/Schema/MySqlDialPortabilityTest.php:534` reads each migration as a **string** (`:458`). Its four rules are line-scoped:
- **MySQL-1101** `:581` — fires only on `->text(` + `->default(` without `DB::raw(`.
- **MySQL-3780** `:589` — fires only on `biginteger('account_id'` not `unsignedbiginteger('account_id'`.
- **MySQL-1059** `:594` — fires only on lines containing `->foreign(`.
- **MySQL-1170** `:561`/`:599` — PRIMARY KEY analysis is **gated on `$inCreateBlock`** (set only by `Schema::create`, `:552`).

There is **no** `DB::statement` ban, no `Schema::` facade whitelist, no zero-regex scan, no function whitelist, and no count of `Schema::table` calls. An `if (… getDriverName() …)` line and a `->using(…)` call contain none of the four trigger substrings. **Safe.**
`ShipDialGoldenTest.php:355-375` reads source only to assert absence of `@generated`.

### 3. phpstan — `src/Laravel/Migrations/**` is **excluded**
`phpstan.neon.dist:13` excludes that path verbatim. Command: `"stan": "phpstan.phar analyse -c phpstan.neon.dist"` (`composer.json`), level 5, `paths: [src]`. Also moot: `ColumnDefinition.php:34` declares `@method $this using(string|Expression $expression)`.

### 4. APIs confirmed
- `Connection::getDriverName()` — `vendor/.../Database/Connection.php:1540`, returns `getConfig('driver')`.
- `Schema::getConnection()` — facade `@method static \Illuminate\Database\Connection getConnection()` at `vendor/.../Facades/Schema.php:51`; builder impl `vendor/.../Schema/Builder.php:779`.

### 5. In-place-edit rule — exists, but **does not bind here**
`docs/decisions.md:183`: *"Every such change must be a NEW migration … never an in-place edit to a shipped file, because an in-place edit leaves every install that already ran the original with a schema nobody can reconcile."* Scope is **shipped** files. `000600` is in **no tag** (checked all8: `v0.1.0`…`v1.3.2`) — unreleased. `AGENTS.md` carries no such rule.

### 6. Worktree
Branch `main`. HEAD `d492a3aa`. Uncommitted: **your `000600` already carries `->using(self::KEY_COLUMN.'::bigint')` unconditionally at line 199**, plus `docs/schema/fidelity-audit.md`, `src/Schema/schema/mirror-catalog.json`, 6 untracked plan/decision files, `tests/Schema/Mirror/StarsSubscriptionScalarsFoldIntoColumnsTest.php`.

**Note:** your current on-disk edit is ungated — it contradicts your stated plan to branch on driver.
