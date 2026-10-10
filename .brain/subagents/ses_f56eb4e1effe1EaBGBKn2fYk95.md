# Subagent report `ses_f56eb4e1effe1EaBGBKn2fYk95`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: MySQL portability regression guard test (@general subagent)
- started: 2026-09-16T07:18:20Z
- messages: 31
- tokens in/out/reasoning: 128001/39058/0

---

Done. Worktree merged to `601169cb`, test authored in `tests/Schema/MySqlDialPortabilityTest.php`, committed as `70588ec8`.

## Report

**Scanner design** — `PortabilityScanner::violations(string $source): array` (in-file class, same namespace) walks the migration source line-by-line with a line-numbered violation list. Rules:
- **1101 (bare TEXT default):** line-scoped — a line with `->text(` **and** `->default(` is flagged unless the segment after `->default(` contains `DB::raw(`. (Verified all 216 `->text(` lines in the dial are either defaultless or `DB::raw`-expression defaults; all 119 defaults inline, so line-scoping is sound.)
- **3780 (signed account_id):** a line containing `bigInteger('account_id'` (case-insensitive) without `unsignedBigInteger('account_id'` is flagged; the unsigned form contains the signed substring so the check reduces to "uses the unsigned verb".
- **1059 (FK names > 64):** tracks current table from `Schema::create('X'` / `Schema::table('X'`; for each `->foreign(...)` statement (gathered to its `;`) computes the auto name `{table}_{col}…_foreign` unless an explicit `->name(...)` is present — that arg is evaluated statically (quoted literals + `$table->getTable()` → current table) and checked for ≤ 64. Unresolvable dynamic exprs are skipped best-effort (never a violation).
- **1170 (TEXT in PK):** per `Schema::create` block, collects `text`/`string(len)` type map + `->primary([...])` columns, flushed at `});`. Text cols in PK flagged; string PK cols must be `string('id', 255)`.
- **Dial count:** exactly 22 (16 curated tf_* + 5 app-owned + 1 cross-domain FK wiring at `299999`), documented constant.

**Negative-test fake shapes** — one in-memory heredoc with: `->text('note')->default('')` (literal default), `->bigInteger('account_id')` (signed), a 44-char table name with a 5-col FK auto-name well past 64, a separate `->name('fk_really_long…')` explicit name past 64, and `body`/`note` TEXT columns inside `->primary([...])`. Asserts all four `MySQL-*` markers are returned.

**Evidence**
- `php -l` — `No syntax errors detected`
- `vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php` — `OK (6 tests, 13 assertions)`, 25 ms
- `vendor/bin/phpunit tests/Schema/` — `OK, but some tests were skipped! Tests: 140, Assertions: 10411, Skipped: 1` (golden tests intact; the 1 skip pre-exists)
- `vendor/bin/phpstan analyse --no-progress` — `[OK] No errors`
- Extra proof: mutation probe against the real `tf_messages` file text (signed `account_id` + text-in-PK injections) → scanner raises 38 violations; pristine file → 0.

**Rulings**
1. **Base class:** extends `PHPUnit\Framework\TestCase`, not `tests/Schema/TestCase.php` — the two existing source-analysis golden tests (`RegenerationGoldenTest`, `ShipDialGoldenTest`) set that convention; no Laravel app/DB is needed for source scanning.
2. **Regex:** allowed — tests are outside phpstan `paths: [src]`, and `ShipDialGoldenTest` already uses `preg_replace`. String funcs remain primary; regex only for column/PK/pattern extraction on Pint-consistent shapes.
3. **Note:** phpstan does not analyze `tests/` at all, so no phpstan errors are possible from this file (no new errors, by construction).
4. **`PortabilityScanner` is file-local by design**: it autoloads only when the test file loads; it's an in-file helper per the task constraint, with no other consumers.

**Caveat:** explicit helper-defined FKs (`participantLink` etc. in `tf_channel_participants`) are evaluated with the last-tracked table rather than the true call-site table — Length-check tolerant since all evaluated names stay well below 64 in the current dial.
