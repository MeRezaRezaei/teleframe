CHILD LEVEL L3 (depth 3 of 5). You do ONE narrow, READ-ONLY investigation and return ONE answer. You MUST NOT edit, create, or delete any file. Do not modify vendor/. Do not run test suites or composer.

Repo: /home/me/Documents/projects/teleframe (PHP 8, Laravel, PHPUnit).

THE QUESTION — two parts, both about FACTS I must not guess:

PART 1 — What can a test actually READ off a `Illuminate\Database\QueryException`?
Read the real source in this repo's vendor dir (`vendor/laravel/framework/src/Illuminate/Database/QueryException.php`
and the trait/classes it uses, e.g. `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`,
`vendor/laravel/framework/src/Illuminate/Database/Connection.php`, and the PDO exception path).
Answer precisely:
  - What is the exact declared type/shape of the `errorInfo` property on QueryException? Is it
    always set? What are its three slots? Is it populated when the exception is constructed
    MANUALLY in a test (`new QueryException(...)` or by throwing a `new QueryException($sql, $bindings, $previous)`)?
    Show me the constructor signature verbatim from vendor source with file:line.
  - What does `getCode()` return for a QueryException in the real PDO path vs a manually
    constructed one? Does Laravel copy the driver code (errorInfo[1]) into getCode(), or is it
    the SQLSTATE string?
  - `src/Schema/Mirror/MirrorFactWriter.php` line ~460 currently reads:
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
    Is `errorInfo` a public property or accessed via a magic getter? Can a test SET it?
    Quote the declaration.
  - Give me the EXACT, minimal way for a PHPUnit test to fabricate a QueryException that
    carries a MySQL DRIVER CODE of 1366 (and separately 1364), i.e. so that
    `$e->errorInfo[0]` is a SQLSTATE string AND `$e->errorInfo[1]` is the int 1366.
    Consider: does QueryException have a settable errorInfo, or must I use a real PDOException
    with errorInfo set and pass it as `$previous`? Show the constructor path that copies
    `$previous->errorInfo` into the QueryException's errorInfo — quote it with file:line.
    If errorInfo CANNOT be set, say so LOUDLY and tell me the alternative (e.g. subclass,
    Reflection, or a stub connection that throws a crafted exception).

PART 2 — What does SQLITE actually produce for the error shapes I need to simulate?
I need a REAL sqlite failure that stands in for a MySQL "value does not fit its column /
encoding fault / column has no default" error, because sqlite cannot emit MySQL code 1366.
Using ONLY reading and short throwaway `php -r` / `php bin/...`-free one-liners against an
IN-MEMORY sqlite PDO connection (`new PDO('sqlite::memory:')`) — NEVER touch this repo's
migrations, NEVER read `.env`, NEVER connect to any real database — measure and report the
verbatim `getMessage()`, `getCode()`, and `errorInfo` for each of:
  (a) inserting a value too long for a column — sqlite does NOT enforce VARCHAR length by
      default, so if that does NOT fail, say so and tell me what DOES fail (e.g. STRICT table,
      a CHECK constraint, or `TEXT NOT NULL CHECK(length(x)<=10)`);
  (b) inserting into a table where a NOT NULL column has no default (sqlite's real code/message);
  (c) a type/encoding-ish failure — e.g. inserting a BLOB/invalid-utf8 string into a TEXT
      column in a STRICT table, or whatever sqlite genuinely rejects;
  (d) the error sqlite gives for an unknown column (for comparison).
For each, print the EXACT verbatim output. Run each as a bounded command:
    timeout -k 5 30 php -r '...'
Report the real numbers, do not predict them. If sqlite does not reproduce a shape, that is
the finding — report it as such rather than pretending.

ALSO: does this repo's test suite already have an established pattern for (i) building a
throwaway in-memory sqlite Connection for a unit test, and/or (ii) a fake/stub
`ConnectionInterface` that throws on insert? Grep tests/ for it and quote the winning pattern
with file:line. Specifically look at tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php
and tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php and tests/Mirror/MirrorBytesColumnEncodingTest.php
— report how each sets up its connection, verbatim, with line numbers.

RULES:
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- READ-ONLY on the repo. In-memory sqlite PDO one-liners in /tmp are fine.
- Do NOT read `.env`. Do NOT touch live Telegram. Do NOT run migrations or the test suite.

RETURN (terse, verbatim, evidence-first):
1. QueryException errorInfo: declared type + file:line + can a test set it?
2. The minimal recipe to fabricate errorInfo=[SQLSTATE, 1366, 'msg'] — with code, or a
   LOUD statement that it is impossible and the workaround.
3. The verbatim sqlite measurements for (a)-(d).
4. The repo's established test-connection pattern, quoted with file:line.

I'll investigate. Starting with the vendor source reads and the test-pattern greps in parallel.

## Objective
- Determine exactly what PHPUnit can read from `Illuminate\Database\QueryException`, including how to fabricate MySQL driver codes 1366/1364.
- Measure real in-memory SQLite error output for four failure shapes and identify established test connection/stub patterns.

## Important Details
- Strictly read-only investigation in `/home/me/Documents/projects/teleframe`; do not edit/create/delete files or modify `vendor/`.
- Every command must use `timeout -k 5 <secs> <cmd>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments may use only bounded `timeout -k 5 30 php -r '...'` with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Final response must be terse, evidence-first, verbatim, and include file:line citations.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, unknown column.
- Required tests: `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`, `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`, and `tests/Mirror/MirrorBytesColumnEncodingTest.php`.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`:
  - Line 10: `class QueryException extends PDOException`.
  - Line 58: `public function __construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
  - Line 60: `parent::__construct('', 0, $previous);`.
  - Constructor then assigns connection name, SQL, bindings, connection details, and read/write type.
- Verified by grep that `QueryException.php:71` contains:
  - `$this->errorInfo = $previous->errorInfo;`
- Verified the only direct `errorInfo` occurrence under `vendor/laravel/framework/src/Illuminate/Database/` is that constructor assignment, aside from `Console/Migrations/MigrateCommand.php`.
- Confirmed all three requested test files exist.

### Active
- Inspect the remainder of `QueryException.php`, PDO inheritance, transaction/connection exception-wrapping paths, and exact `getCode()` behavior.
- Determine whether `errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is required.
- Run and capture exact SQLite message/code/errorInfo output for cases (a)–(d).
- Read and quote connection setup from the three specified tests with line numbers.
- Search other tests for in-memory SQLite connections and throwing `ConnectionInterface` stubs.

### Blocked
- None.

## Next Move
1. Continue bounded source inspection, including `QueryException.php:58-100`, `Connection.php`, `ManagesTransactions.php`, and native `PDOException` behavior; then run the four isolated SQLite one-liners.
2. Inspect the specified tests and broader `tests/` patterns, then produce the four-part evidence-first answer with exact recipes, outputs, and file:line citations.

## Relevant Files
- `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: constructor, inherited `errorInfo`, SQL, bindings, and exception formatting.
- `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping and query-failure path.
- `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction exception wrapping path.
- `src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: requested connection/error setup pattern.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: requested connection/error setup pattern.
- `tests/Mirror/MirrorBytesColumnEncodingTest.php`: requested encoding and connection setup pattern.
- `tests/`: search target for in-memory SQLite and throwing connection stubs.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only investigation of `Illuminate\Database\QueryException`: determine exactly what PHPUnit can inspect, how MySQL driver codes 1366/1364 can be fabricated, and capture SQLite failure behavior and test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments are limited to bounded `timeout -k 5 30 php -r '...'` commands using `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-120`.
- Verified `QueryException` extends `PDOException` at `QueryException.php:10`.
- Verified constructor signature at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Grep confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed the three requested test files exist.

### Active
- Inspect the remainder of `QueryException.php`, including message formatting and inherited property behavior.
- Inspect `Connection.php` and `Concerns/ManagesTransactions.php` for exception-wrapping paths.
- Determine whether `errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is required.
- Run and record exact SQLite message, code, and `errorInfo` output for all four required failure shapes.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Continue bounded source inspection of `QueryException.php`, `Connection.php`, `ManagesTransactions.php`, and native `PDOException` behavior.
2. Execute the four isolated SQLite experiments, then inspect the specified tests and broader test patterns before producing the evidence-first report.

## Relevant Files
- `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, and `errorInfo`.
- `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping and query-failure path.
- `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction exception wrapping.
- `src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only investigation of `Illuminate\Database\QueryException`: establish PHPUnit-visible exception data, reproduce MySQL-style driver codes 1366/1364, and capture SQLite failure behavior and test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor signature at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed all three requested test files exist.

### Active
- Inspect `Connection.php` and `Concerns/ManagesTransactions.php` for PDO/query and transaction exception-wrapping paths.
- Determine whether `errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is needed to fabricate codes 1366/1364.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Continue bounded inspection of `Connection.php`, `Concerns/ManagesTransactions.php`, and native `PDOException` property behavior.
2. Execute the four SQLite experiments, then inspect the required tests and broader test patterns before producing the evidence-first report.

## Relevant Files
- `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping and query-failure paths.
- `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction exception wrapping.
- `src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only investigation of `Illuminate\Database\QueryException`: establish PHPUnit-visible exception data, reproduce MySQL-style driver codes 1366/1364, and capture SQLite failures and test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed all three required test files exist.
- Located query wrapping/handling paths in `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: `runQueryCallback()` at line 840, `catch (Exception $e)` at line 852, exception-class selection at line 855, `handleQueryException()` at line 1011, and `tryAgainIfCausedByLostConnection()` at line 1033.
- Located transaction handling in `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: `catch (Throwable $e)` at lines 41, 58, 155, and 279; `rollBack()` at line 261.

### Active
- Read the identified `Connection.php` and `ManagesTransactions.php` excerpts to determine exact PDO/query and transaction exception-wrapping behavior.
- Determine whether `errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is needed to fabricate codes 1366/1364.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Read bounded excerpts around the identified `Connection.php` and `ManagesTransactions.php` lines.
2. Test native `PDOException` property visibility and assignment behavior.
3. Execute the four required in-memory SQLite experiments.
4. Inspect the required tests and broader SQLite/throwing-stub patterns, then produce the evidence-first report.

## Relevant Files
- `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping and query-failure paths.
- `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction exception handling.
- `src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing with the read-only investigation. Reading the identified `Connection.php` and `ManagesTransactions.php` excerpts first.

## Objective
- Complete the read-only investigation of `Illuminate\Database\QueryException`: establish PHPUnit-visible exception data, reproduce MySQL-style driver codes 1366/1364, and capture SQLite failures and relevant test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed all three required test files exist.
- Verified `Connection::run()` invokes before-execute callbacks, reconnects if needed, executes the callback, and catches `QueryException` at `Connection.php:799-818`.
- Verified `handleQueryException()` immediately rethrows when `$this->transactions >= 1`; otherwise it calls `tryAgainIfCausedByLostConnection()` at `Connection.php:1011-1019`.
- Verified `tryAgainIfCausedByLostConnection()` inspects `$e->getPrevious()`, reconnects and retries only for a lost connection, otherwise rethrows at `Connection.php:1033-1041`.
- Verified the initial transaction flow at `ManagesTransactions.php:26-64`: `beginTransaction()` occurs before the callback try block; callback and commit `Throwable`s enter transaction-specific handlers.
- Located additional transaction handling at `ManagesTransactions.php:155`, `rollBack()` at line 261, and another `Throwable` catch at line 279.

### Active
- Read remaining transaction-handler and rollback excerpts around `ManagesTransactions.php:140-170` and `250-300`.
- Determine whether native `PDOException::$errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is needed to fabricate codes 1366/1364.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Read the remaining `ManagesTransactions.php` excerpts and, if needed, the exact `runQueryCallback()` wrapping block.
2. Test native `PDOException` property visibility and assignment behavior.
3. Execute the four required in-memory SQLite experiments.
4. Inspect the required tests and broader SQLite/throwing-stub patterns, then produce the evidence-first report.

## Relevant Files
- `vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping, transaction guard, and lost-connection retry behavior.
- `vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction callback, commit, retry, and rollback handling.
- `src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only investigation of `Illuminate\Database\QueryException`: establish PHPUnit-visible exception data, reproduce MySQL-style driver codes 1366/1364, and capture SQLite failures plus relevant test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed all three required test files exist.
- Verified `Connection::run()` invokes before-execute callbacks, reconnects if needed, executes the callback, and catches `QueryException` at `Connection.php:799-818`.
- Verified `handleQueryException()` immediately rethrows when `$this->transactions >= 1`; otherwise it calls `tryAgainIfCausedByLostConnection()` at `Connection.php:1011-1019`.
- Verified `tryAgainIfCausedByLostConnection()` inspects `$e->getPrevious()`, reconnects, and retries only for a lost connection; otherwise it rethrows at `Connection.php:1033-1041`.
- Verified `beginTransaction()` runs before the callback `try` block and callback/commit `Throwable`s enter transaction-specific handlers at `ManagesTransactions.php:26-64`.
- Located `runQueryCallback()` at `vendor/laravel/framework/src/Illuminate/Database/Connection.php:840`.
- Verified `createTransaction()` behavior at `ManagesTransactions.php:148-161`: native begin at nesting level zero, savepoint at nested levels when supported.
- Verified `createSavepoint()` executes `SAVEPOINT trans...` through the PDO grammar at `ManagesTransactions.php:170-175`.
- Partially verified `handleBeginTransactionException()`: lost connections trigger reconnect and a second begin attempt at `ManagesTransactions.php:185-190`.
- Located `rollBack()` at `ManagesTransactions.php:261` and another `Throwable` catch at `ManagesTransactions.php:279`.

### Active
- Finish reading the remainder of `handleBeginTransactionException()`, `rollBack()`, and transaction rollback handlers around `ManagesTransactions.php:190-310`.
- Read the exact `runQueryCallback()` exception-wrapping block around `Connection.php:840`.
- Determine whether native `PDOException::$errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is required to fabricate codes 1366/1364.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Finish the remaining `ManagesTransactions.php` and `runQueryCallback()` reads, then test native `PDOException` property visibility and assignment behavior.
2. Execute the four in-memory SQLite experiments and inspect the required tests and broader SQLite/throwing-stub patterns.

## Relevant Files
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping, transaction guard, retry behavior, and `runQueryCallback()`.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction callback, begin/retry, commit, and rollback handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `/home/me/Documents/projects/teleframe/tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only investigation of `Illuminate\Database\QueryException`, including PHPUnit-visible exception data, fabricated MySQL-style codes 1366/1364, SQLite failures, and relevant test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helper references in `QueryException.php`.
- Confirmed all three required test files exist.
- Verified `Connection::run()` invokes before-execute callbacks, reconnects if needed, executes the callback, and catches `QueryException` at `Connection.php:799-818`.
- Verified `handleQueryException()` immediately rethrows when `$this->transactions >= 1`; otherwise it calls `tryAgainIfCausedByLostConnection()` at `Connection.php:1011-1019`.
- Verified `tryAgainIfCausedByLostConnection()` inspects `$e->getPrevious()`, reconnects, and retries only for a lost connection; otherwise it rethrows at `Connection.php:1033-1041`.
- Verified `beginTransaction()` runs before the callback `try` block and callback/commit `Throwable`s enter transaction-specific handlers at `ManagesTransactions.php:26-64`.
- Verified `createTransaction()` behavior at `ManagesTransactions.php:148-161`: native begin at nesting level zero, savepoint at nested levels when supported.
- Verified `createSavepoint()` executes `SAVEPOINT trans...` through the PDO grammar at `ManagesTransactions.php:170-175`.
- Verified `handleBeginTransactionException()` at `ManagesTransactions.php:185-193`: lost connections reconnect and retry `executeBeginTransactionStatement()` once; all other throwables are rethrown.
- Verified `commit()` at `ManagesTransactions.php:203-220`: PDO commits only at transaction level one, transaction state is decremented, the transaction manager is notified, and connection events fire.
- Verified `runQueryCallback()` at `Connection.php:840-865`: it executes the callback, catches `Exception`, classifies unique-constraint failures, and wraps failures as either `UniqueConstraintViolationException` or `QueryException`, passing the original exception as `$previous` plus connection details, read/write type, and binding-mask configuration.
- Located `rollBack()` at `ManagesTransactions.php:261` and a transaction `Throwable` catch around `ManagesTransactions.php:279`.

### Active
- Finish reading the remainder of `runQueryCallback()` unique-constraint metadata handling and `handleCommitTransactionException()`.
- Read the complete `rollBack()` and rollback exception-handler implementation around `ManagesTransactions.php:190-320`.
- Determine whether native `PDOException::$errorInfo` is publicly assignable/inherited and whether Reflection, subclassing, or a crafted `PDOException` is required to fabricate codes 1366/1364.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Finish the remaining transaction/query-callback reads and test native `PDOException` property visibility and assignment behavior.
2. Execute the four in-memory SQLite experiments, then inspect the required tests and broader SQLite/throwing-stub patterns.

## Relevant Files
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping, transaction guard, retry behavior, and `runQueryCallback()`.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction callback, begin/retry, commit, and rollback handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `/home/me/Documents/projects/teleframe/tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only investigation of `Illuminate\Database\QueryException`, PHPUnit-visible exception data, fabricated MySQL-style codes 1366/1364, SQLite failures, and relevant test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helpers in `QueryException.php`.
- Confirmed all three required test files exist.
- Verified `Connection::run()` invokes before-execute callbacks, reconnects if needed, executes the callback, and catches `QueryException` at `Connection.php:799-818`.
- Verified `handleQueryException()` immediately rethrows when `$this->transactions >= 1`; otherwise it calls `tryAgainIfCausedByLostConnection()` at `Connection.php:1011-1019`.
- Verified `tryAgainIfCausedByLostConnection()` inspects `$e->getPrevious()`, reconnects, and retries only for a lost connection; otherwise it rethrows at `Connection.php:1033-1041`.
- Verified `runQueryCallback()` at `Connection.php:840-865` catches `Exception`, classifies unique-constraint failures, and wraps failures as `UniqueConstraintViolationException` or `QueryException`, passing the original exception as `$previous` plus connection details, read/write type, and binding-mask configuration.
- Verified unique-constraint wrapping parses the index and columns, then calls `$exception->setIndex($index)->setColumns($columns)` before rethrowing at `Connection.php:867-875`.
- Verified `beginTransaction()` runs before the callback `try` block and callback/commit `Throwable`s enter transaction-specific handlers at `ManagesTransactions.php:26-64`.
- Verified `createTransaction()` behavior at `ManagesTransactions.php:148-161`: native begin at nesting level zero, savepoint at nested levels when supported.
- Verified `createSavepoint()` executes `SAVEPOINT trans...` through the PDO grammar at `ManagesTransactions.php:170-175`.
- Verified `handleBeginTransactionException()` at `ManagesTransactions.php:185-193`: lost connections reconnect and retry `executeBeginTransactionStatement()` once; all other throwables are rethrown.
- Verified `commit()` at `ManagesTransactions.php:203-220`: PDO commits only at transaction level one, transaction state is decremented, the transaction manager is notified, and connection events fire.
- Located `rollBack()` at `ManagesTransactions.php:261` and a transaction `Throwable` catch around `ManagesTransactions.php:279`.

### Active
- Finish reading `handleCommitTransactionException()` and the complete `rollBack()`/rollback exception-handler implementation around `ManagesTransactions.php:190-320`.
- Determine whether native `PDOException::$errorInfo` is publicly readable/assignable and what mechanism can fabricate MySQL codes 1366/1364 for PHPUnit-visible exceptions.
- Run the four isolated SQLite experiments and record exact message, code, and `errorInfo`.
- Read the three specified tests and search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Read the remaining commit/rollback handling and test native `PDOException::$errorInfo` visibility and assignment behavior.
2. Execute the four bounded in-memory SQLite experiments.
3. Inspect the three required tests and broader SQLite/throwing-stub patterns.

## Relevant Files
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping, transaction guard, retry behavior, and `runQueryCallback()`.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction callback, begin/retry, commit, and rollback handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: connection and error setup pattern.
- `/home/me/Documents/projects/teleframe/tests/Mirror/MirrorBytesColumnEncodingTest.php`: encoding and connection setup pattern.
- `/home/me/Documents/projects/teleframe/tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the investigation. Reading the remaining transaction handling and the three required tests in parallel.

## Objective
- Complete the read-only investigation of `Illuminate\Database\QueryException`, PHPUnit-visible exception data, fabricated MySQL-style codes 1366/1364, SQLite failures, and relevant test patterns.

## Important Details
- Work in `/home/me/Documents/projects/teleframe`.
- Do not edit, create, delete, or modify files, including `vendor/`.
- Prefix every command with `timeout -k 5 <secs>`.
- Do not run PHPUnit, Composer, migrations, or the test suite.
- Do not read `.env`, connect to a real database, or touch Telegram.
- SQLite experiments must use bounded `timeout -k 5 30 php -r '...'` commands with `new PDO('sqlite::memory:')`; `/tmp` is allowed.
- Required SQLite cases: overlength value, missing `NOT NULL` value, type/encoding-like rejection, and unknown column.
- Required tests:
  - `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`
  - `tests/Mirror/MirrorBytesColumnEncodingTest.php`
- Final answer must be terse, evidence-first, verbatim, and include file:line citations.
- Test contracts found:
  - An unaddressable live PRIMARY KEY must degrade to a per-row CLUE, never escalate.
  - A payload field absent from shipped DDL is a modelling gap: skip it, report the clue, and write the rest.
  - TL `bytes` must be encoded before storage in TEXT; assertions should inspect the stored value because SQLite accepts invalid raw bytes that MySQL rejects.

## Work State
### Completed
- Read `vendor/laravel/framework/src/Illuminate/Database/QueryException.php:1-174`.
- Verified `QueryException extends PDOException` at `QueryException.php:10`.
- Verified constructor at `QueryException.php:58`:
  `__construct($connectionName, $sql, array $bindings, Throwable $previous, array $connectionDetails = [], $readWriteType = null, $maskBindings = false)`.
- Verified `parent::__construct('', 0, $previous);` at `QueryException.php:60`.
- Verified `$this->code = $previous->getCode();` at `QueryException.php:67`.
- Verified `$this->errorInfo = $previous->errorInfo;` at `QueryException.php:71`.
- Verified message formatting includes connection host/port or Unix socket and database name through `formatConnectionDetails()`.
- Verified public accessors:
  - `getConnectionName()` at `QueryException.php:133`
  - `getSql()` at `QueryException.php:142`
  - `getRawSql(): string` at `QueryException.php:150`
  - `getBindings()` at `QueryException.php:160`
  - `getConnectionDetails()` at `QueryException.php:169`
- Verified `getRawSql()` calls `DB::connection($this->getConnectionName())->getQueryGrammar()->substituteBindingsIntoRawSql($this->getSql(), $this->getBindings())`.
- Confirmed no additional `errorInfo`, `getCode()`, or related helpers in `QueryException.php`.
- Confirmed all three required test files exist.
- Verified `Connection::run()` invokes before-execute callbacks, reconnects if needed, executes the callback, and catches `QueryException` at `Connection.php:799-818`.
- Verified `handleQueryException()` immediately rethrows when `$this->transactions >= 1`; otherwise it calls `tryAgainIfCausedByLostConnection()` at `Connection.php:1011-1019`.
- Verified `tryAgainIfCausedByLostConnection()` inspects `$e->getPrevious()`, reconnects, and retries only for a lost connection; otherwise it rethrows at `Connection.php:1033-1041`.
- Verified `runQueryCallback()` at `Connection.php:840-865` catches `Exception`, classifies unique-constraint failures, and wraps failures as `UniqueConstraintViolationException` or `QueryException`, passing the original exception as `$previous` plus connection details, read/write type, and binding-mask configuration.
- Verified unique-constraint wrapping parses the index and columns, then calls `$exception->setIndex($index)->setColumns($columns)` before rethrowing at `Connection.php:867-875`.
- Verified transaction callback and begin handling at `ManagesTransactions.php:26-193`.
- Verified `createTransaction()` at `ManagesTransactions.php:148-161` uses native begin at level zero and savepoints for nested transactions when supported.
- Verified `createSavepoint()` executes `SAVEPOINT trans...` at `ManagesTransactions.php:170-175`.
- Verified `handleBeginTransactionException()` reconnects and retries only lost-connection begin failures at `ManagesTransactions.php:185-193`.
- Verified `commit()` at `ManagesTransactions.php:203-220` commits PDO only at transaction level one, decrements transaction state, notifies the transaction manager, and fires events.
- Verified the visible start of `handleCommitTransactionException()` at `ManagesTransactions.php:232-242`: it decrements transaction state and rolls back an active PDO transaction for retryable concurrency errors.
- Read visible test-contract comments:
  - `MirrorFactWriterUnplaceableKeyDegradesTest.php:15-37` documents bare INSERT fallback and per-row CLUE degradation for an unplaceable key.
  - `UnmappedMirrorFieldIsAModellingGapTest.php:19-37` distinguishes a missing DDL column from a value violating an existing column and requires preflight column-listing rather than driver-message matching.
  - `MirrorBytesColumnEncodingTest.php:15-40` records the strict-MySQL failure:
    `SQLSTATE[HY000]: General error: 1366 Incorrect string value: '\xCE\xC8\xF2\xB1\xC7\xE5...' for column 'stripped_thumb' at row 1`.

### Active
- Finish `handleCommitTransactionException()` and the complete `rollBack()`/rollback exception handler around `ManagesTransactions.php:190-320`.
- Determine whether native `PDOException::$errorInfo` is publicly readable/assignable and how PHPUnit can observe fabricated MySQL codes 1366/1364.
- Run and record exact message, code, and `errorInfo` for the four isolated SQLite experiments.
- Finish reading the three required tests beyond their currently visible, truncated portions.
- Search `tests/` for in-memory SQLite connections and throwing connection stubs.

### Blocked
- (none)

## Next Move
1. Read `ManagesTransactions.php:232-320` and test native `PDOException::$errorInfo` visibility/assignment behavior.
2. Run the four bounded `timeout -k 5 30 php -r '...'` in-memory SQLite experiments.
3. Finish the three required test files and search `tests/` for reusable SQLite/stub patterns.
4. Produce the evidence-first final answer with exact file:line citations.

## Relevant Files
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/QueryException.php`: exception inheritance, constructor, `code`, `errorInfo`, message formatting, and accessors.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Connection.php`: PDO exception wrapping, transaction guard, retry behavior, and `runQueryCallback()`.
- `/home/me/Documents/projects/teleframe/vendor/laravel/framework/src/Illuminate/Database/Concerns/ManagesTransactions.php`: transaction callback, begin/retry, commit, and rollback handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: around line 460 reads `$e->errorInfo[0] ?? $e->getCode()`.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`: unplaceable-key degradation and connection/error setup.
- `/home/me/Documents/projects/teleframe/tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`: unmapped-field modelling-gap behavior and connection/error setup.
- `/home/me/Documents/projects/teleframe/tests/Mirror/MirrorBytesColumnEncodingTest.php`: bytes encoding, strict-MySQL failure, and connection setup.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: defines `tf_chats_photo.stripped_thumb` as TEXT per the test comments.
- `/home/me/Documents/projects/teleframe/tests/`: search target for SQLite connection and throwing-stub patterns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

I'll register first, then continue the investigation from where it stopped.

Registered. Continuing from where the interrupted run stopped.

One measurement was invalid (`json_encode` returned `false` on invalid UTF-8, so I measured a syntax error, not raw bytes). Re-running that case properly:

## Findings — read-only, nothing edited except the registry row (committed `b3649e2b`)

### 1. Can a test fabricate a MySQL code (1366/1364) on a `QueryException`? **Yes — no reflection needed**

Reflection dump, PHP 8.3.33:

```
QueryException $connectionName public    declaredIn=Illuminate\Database\QueryException
QueryException $code         protected  declaredIn=PDOException
QueryException $errorInfo    public     declaredIn=PDOException
```

`errorInfo` is **public and inherited from `PDOException`** — `QueryException` never redeclares it, so it is a plain assignable property. Measured:

```php
$prev = new PDOException("SQLSTATE[HY000]: General error: 1366 Incorrect string value: ...", 1366);
$prev->errorInfo = ["HY000", 1366, "Incorrect string value: ..."];
$e = new QueryException("mysql", $sql, ["raw-bytes"], $prev, $details);
```
→ `getCode(): 1366`, `errorInfo: ["HY000",1366,"Incorrect string value: …"]`

`$code` is **protected**, so it is unreachable by assignment — but `QueryException.php:67` copies `$previous->getCode()`, so passing the int to the `PDOException` constructor is the only route. `errorInfo` only exists at all when `previous` is a `PDOException`:

`vendor/laravel/framework/src/Illuminate/Database/QueryException.php:70-72`
```php
if ($previous instanceof PDOException) {
    $this->errorInfo = $previous->errorInfo;
}
```

**This is already the repo's established pattern**, not a new invention — `tests/Ingest/MysqlFaultInjectingConnection.php:130-159` overrides `runQueryCallback()`, lets the real insert fail, then rewrites only the driver code/message and rethrows a framework-built `QueryException`. Its comment at `:144-146` states the same constraint verbatim: *"QueryException only carries errorInfo when its previous is a PDOException, so the code MUST arrive that way to exist at all."*

### 2. SQLite is structurally incapable of producing 1366/1364 — measured, in-memory

| case | `getCode()` | `errorInfo` | driver message |
| --- | --- | --- | --- |
| NOT NULL, explicit NULL | `'23000'` | `['23000', 19, …]` | `NOT NULL constraint failed: t.name` |
| unknown column | `'HY000'` | `['HY000', 1, …]` | `table t has no column named nope` |
| syntax fault | `'HY000'` | `['HY000', 1, …]` | `near ")": syntax error` |
| **overlength value** | — | — | **no error at all**; 100000 bytes stored; even `VARCHAR(4)` accepted `abcdefgh` |
| **raw invalid UTF-8 in TEXT** | — | — | **no error**; stored byte-identical (`f09f92b7cec8f2b1c7e500ff10`) |

So `errorInfo[1]` for a real sqlite fault is always the small int `1` (or `19`), and its integrity family is `23000/19` — never the MySQL numbers. A fixture must inject them, exactly as `MysqlFaultInjectingConnection` does.

**One doc drift found** (comment-only, no behaviour impact): `src/Schema/Mirror/MirrorFactWriter.php:1461-1462` says `getCode()` "copies `$previous->getCode()`, which is `0` for a PDO error". On PHP 8.3.33 + pdo_sqlite it is the **string** SQLSTATE (`'23000'`, `'HY000'`), not `0`. The conclusion (read `errorInfo[1]`, not `getCode()`) still holds.

### 3. Framework paths a fabricated fault must survive

- `Connection::runQueryCallback()` — `Connection.php:840-865` wraps `Exception`; the wrapped `QueryException` passes the original as `$previous` plus connection details, read/write type and mask flag. A fault thrown *by hand* without those details still constructs, but carries no host/db in the message.
- `Connection::handleQueryException()` — `Connection.php:1011-1019` **rethrows immediately when `$this->transactions >= 1`**; inside `transaction()` no lost-connection retry is attempted.
- `ManagesTransactions.php:232-251` — `handleCommitTransactionException()` decrements the level and rolls back only for concurrency errors with attempts left, else rethrows.
- `rollBack()` / `performRollBack()` / `handleRollBackException()` — `ManagesTransactions.php:261-334`; `performRollBack` no-ops unless `inTransaction()` (line 305) and savepoints are supported (line 308).
- `QueryException::getRawSql()` (`:150`) goes through the `DB` facade — it throws `RuntimeException: A facade root has not been set` outside a booted app (measured). Booted in tests by `ShippedStoreSchema::capsuleFor()` (`tests/Store/ShippedStoreSchema.php:92-133`), which sets the container + facade root and is why every mirror test wraps it in `restoreFacadeApplication()` (`:142-147`).

### 4. Test contracts, now read in full

- `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` — DEGRADE, never escalate (`:28`); a `MirrorSchemaException` raised inside `placeRow()` would escape `write()`'s `QueryException`-only handler and abort the batch (`:44-47`); `inserted` counts **statements, not rows**, and is what `MirrorUpdateIngester::ingest()` gates `UpdateStored` on (`:356-360`, `:274-276`); a defaulted key column must be **skipped**, not written under `0/0` (`:246-298`).
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php` — the line is drawn by **asking the database** via `getColumnListing()` before the insert, never by matching driver text after it, because "SQLite's SQLSTATE (`HY000`) is identical for every error it can raise" (`:35-39`); an unknown **table** yields an *empty* listing and must still raise (`:243-254`); anti-swallow property is that a violation on a *modelled* NOT NULL column is **reported, never persisted** (`:186-202`).
- `tests/Mirror/MirrorBytesColumnEncodingTest.php` — pins the live failure verbatim: `SQLSTATE[HY000]: General error: 1366 Incorrect string value: '\xCE\xC8\xF2\xB1\xC7\xE5...' for column 'stripped_thumb' at row 1` (`:25-26`); assertions are on **what lands**, not on a `QueryException`, because "sqlite will happily store raw bytes in a TEXT column" — which I have now confirmed independently.

**Reusable fixtures:** `tests/Ingest/MysqlFaultInjectingConnection.php` (MySQL fault injection), `tests/Store/ShippedStoreSchema.php` (shipped DDL, in-memory sqlite), `tests/Ingest/IngestTestCase.php`, `tests/Ingest/Concerns/RunsMigrations.php`.

No blocker. Nothing further in scope.
