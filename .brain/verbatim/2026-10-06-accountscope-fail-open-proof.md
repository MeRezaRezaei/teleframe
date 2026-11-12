You are child level L2, working inside /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto library, namespace `MeRezaRezaei\Teleframe\`). You are a child of L1 lane SCOPE-BLAST. Your duties: produce ONE artifact — an EXECUTED proof that `AccountScope` is fail-open (returns cross-tenant rows when no context is active), with the control half. You MUST NOT re-plan, MUST NOT widen scope, MUST NOT spawn further subagents, MUST NOT run `git commit`, and you MUST NOT edit any file under `src/` (you own ONE new test file plus scratch files only).

## WHAT IS BEING PROVEN

`src/Schema/Eloquent/AccountScope.php`:
```php
public function apply(Builder $builder, Model $model): void {
    $accountId = AccountContext::current();
    if ($accountId !== null) { $builder->where($model->qualifyColumn('account_id'), $accountId); }
}
```
`src/Schema/Eloquent/AccountContext.php`:
```php
public static function current(): ?int { $i = self::getInstance(); return $i->current ?? self::configDefault(); }
public static function for(int $accountId, callable $cb): mixed  // scoped, restores previous
public static function set(int $accountId): void                  // permanent for the process
public static function reset(): void
private static function configDefault(): ?int {
    $c = Container::getInstance();
    if (! $c->bound('config')) { return null; }
    $value = config('teleframe.primary_account_id');
    if ($value === null || $value === '' || $value === 0 || $value === '0') { return null; }
    return (int) $value;
}
```
`AccountScoped` is a trait adding `AccountScope` as a global scope to generated tenant models, plus `forAccount(int)` and `acrossAccounts()`.

The shipped config is `src/Laravel/config/teleframe.php` whose line 96 reads:
`'primary_account_id' => env('TELEFRAME_PRIMARY_ACCOUNT_ID'),`
i.e. the shipped default is `null` unless the env var is set. **So the default deployment has NO context and the scope is OPEN.** You must verify that claim against the real file and the real test bootstrap, not trust my transcription.

## YOUR DELIVERABLE — an EXECUTED test, not an argument

Write ONE new PHPUnit test file at `tests/Schema/AccountScopeFailOpenProofTest.php` that proves, by EXECUTING, three things and reports the observed output:

1. **THE FAIL-OPEN HALF (the proof).** With **no** `AccountContext` set and no `primary_account_id` config: two tenants' rows exist in a tenant-scoped model's table; a plain `Model::query()->get()` (or the real query pattern the repo uses) returns **rows belonging to BOTH tenants**. Assert that the returned set contains a row whose `account_id` is the *other* tenant. That is the direct demonstration that the boundary is silently off.
2. **THE CONTROL HALF (the other half of the control).** Same fixtures, but with `AccountContext::for($tenantA, fn () => Model::query()->get())` (or `set()` then `reset()`) — the result contains ONLY tenant A's rows and no tenant B row. This shows the mechanism is not simply always-on or always-off; it is context-dependent.
3. **THE DEFAULT-CONFIG HALF.** Prove what `configDefault()` actually returns in the test harness: report the value of `config('teleframe.primary_account_id')` as loaded, and assert that `AccountContext::current()` is `null` out of the box. If instead the test bootstrap sets a value, REPORT THAT AS A FINDING — it would mean your "no context" premise is not reproducible in tests and you must construct the null state explicitly (e.g. `config(['teleframe.primary_account_id' => null])` AND `AccountContext::reset()`) and say so.

Also prove `configDefault()`'s null-reachability by exercising the reachable null forms and recording which ones you could execute: unset/absent config binding, `null`, `''`, `0`, `'0'`.

### Non-vacuity is mandatory
A green test that would ALSO be green if the scope did nothing is worthless — that is precisely the failure mode this measurement exists to avoid. So include a **negative control**: a second assertion that the plain query's row count / tenant spread is DIFFERENT from the scoped query's, and specifically that the plain query returns STRICTLY MORE rows. If the two halves return the same thing, your proof is vacuous and you must say so loudly.

### How to run it
- Find how this repo boots tests (look at `phpunit.xml`, `phpunit.xml.dist`, `tests/TestCase.php`, and any existing `tests/Schema/AccountIsolationTest.php` — that file already exercises this area and is your best starting point for fixtures/migration setup). **Reuse the existing harness conventions rather than inventing your own.** Read `tests/Schema/AccountIsolationTest.php` FIRST.
- Use SQLite in-memory unless the existing harness says otherwise. **Do NOT touch MySQL, do NOT touch Postgres, do NOT read or write any `.env`.**
- Run ONLY your new test file. Never the full suite — the host is under pressure with three concurrent lanes.
- Command form (every command needs a real timeout): `timeout -k 5 180 vendor/bin/phpunit tests/Schema/AccountScopeFailOpenProofTest.php`. Report the exit code and the exact PHPUnit summary line (tests / assertions / failures). **Exit 124 is a NAMED FAILURE you report, never retried silently.**
- If it does not pass, FIX IT — do not weaken an assertion, do not `markTestSkipped` to reach green, do not delete an assertion. If a test encodes a genuine defect in the code under test, keep the assertion that exposes it and report the defect.
- Report the ACTUAL observed output, quoted. Never report what you expect the test to say.

## HARD RULES
- DO NOT edit ANY file under `src/`. Not `AccountScope.php`, not `AccountContext.php`, not `AccountScoped.php`, not anything. You are measuring; a sibling lane owns those.
- DO NOT edit any existing `tests/` file. You own only the one new file `tests/Schema/AccountScopeFailOpenProofTest.php` (create it; if a file already exists at that path, pick `tests/Schema/AccountScopeFailOpenProofTest2.php` and say so).
- DO NOT touch `src/Teleframe/Mirror/Models/**` (live sibling lane), `src/Schema/Generator/**` or `src/Schema/Generated/**` (live sibling lane), migrations, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `tests/MySql/**`, `tests/Pg/**`.
- Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any artisan migration command.
- DISCOVER, never transcribe: verify the config default and the scope behaviour from the real files and the real run. Do not copy a claim from any `docs/` plan or spec.
- Scratch files go in `/tmp/codeg-acp/2691333-d38f4e96/opencode/` (create it if needed).

## WHAT TO RETURN TO ME
- the exact command you ran and its EXACT exit code
- the exact PHPUnit summary line, quoted verbatim
- the observed tenant-spread in each of the three halves (how many rows, which tenants), quoted from real output
- whether `AccountContext::current()` was null in the default test bootstrap (with evidence)
- which `configDefault()` null forms you actually exercised and each one's observed result
- your explicit non-vacuity argument: what would this test look like if the scope were fail-CLOSED, and how does your test distinguish that from the fail-open state
- anything that surprised you, especially anything contradicting the premise "default deployment has no context"
- your test file path

I'll start by reading the real files before writing anything.

Now let me verify the config default, the scope, and the bootstrap from real files.

Config default confirmed at line 96. Now a harness sanity probe on the existing test before I write mine.

Harness is green (sqlite in-memory). Now writing my one new test file.

Two mechanical errors in my own file (PHPUnit 12 dropped `@dataProvider` annotations; plus one closure). Fixing, not weakening.

My assertion was wrong (`first()` without `orderBy` lands on row 1, not 3). Fixing the assertion to what the code actually does.

Correct again — 101 < 202, so A sorts first. Using `orderByDesc` to actually land on the other tenant.

Green. My only addition is the one new test file; the `src/` changes in `git status` are the two sibling lanes' work (none of `src/Schema/Eloquent/**` is listed — untouched by me).

## Command and exit code

```
timeout -k 5 180 vendor/bin/phpunit tests/Schema/AccountScopeFailOpenProofTest.php
```
**EXIT=0**

Exact PHPUnit summary line, verbatim:
```
OK (11 tests, 38 assertions)
```

## Observed tenant-spread, quoted from the real run

**Half 1 — FAIL-OPEN (no context, `primary_account_id` forced null):**
```
[HALF 1 fail-open] sql=select * from "scope_blast_anchors"
[HALF 1 fail-open] rows=3 tenants=[101,202]
[HALF 1 fail-open] row ids=[1,2,3]
```
The emitted SQL has **no `account_id` predicate at all** — that is the fail-open mechanism observed directly, not inferred from a count. Tenant B's real row (`peer_id=2001`) is returned.

**Half 2 — CONTROL (`AccountContext::for(101, …)`):**
```
[HALF 2 control] current=101 sql=select * from "scope_blast_anchors" where "scope_blast_anchors"."account_id" = ?
[HALF 2 control] rows=2 ids=[1,2] tenants=[101]
```
```
[HALF 2b set/reset] scoped_to_B=[3] after_reset=[1,2,3]
```
Restores to null after `for()`; `reset()` re-opens the boundary.

**Half 3 — DEFAULT CONFIG:**
```
[HALF 3 default] config('teleframe.primary_account_id')=NULL
[HALF 3 default] teleframe config key present=YES bound(config)=YES AccountContext::current()=NULL
[HALF 3 default] env TELEFRAME_PRIMARY_ACCOUNT_ID=NULL
```

## Was `current()` null in the default bootstrap?

**Yes.** `AccountContext::current()` was `NULL` out of the box, and the `teleframe` config *is* actually loaded (key `present=YES`, `bound(config)=YES`) — so the null comes from the shipped default, not from an absent config. Verified in the file too: `src/Laravel/config/teleframe.php:96` = `'primary_account_id' => env('TELEFRAME_PRIMARY_ACCOUNT_ID'),`. **The premise holds; no explicit null-state construction was needed** (I still construct it in `setUp`/`tearDown` for isolation between tests).

## `configDefault()` null forms — all six executed

```
[configDefault absent                ] AccountContext::current()=NULL
[configDefault null                  ] AccountContext::current()=NULL
[configDefault empty string          ] AccountContext::current()=NULL
[configDefault int zero              ] AccountContext::current()=NULL
[configDefault string zero           ] AccountContext::current()=NULL
[configDefault no config binding] bound('config') after forgetInstance=NO AccountContext::current()=NULL
```
All reachable, including the unbound-`config` early return (`forgetInstance('config')` does detach it in this harness). Control precondition in that test: with `primary_account_id=101` and config bound, `current()` is `101` — so the nulls are the guard firing, not a dead code path.

## Non-vacuity argument

```
[NON-VACUITY] open ids=[1,2,3] tenants=[101,202]
[NON-VACUITY] closed ids=[1,2] tenants=[101]
[NON-VACUITY] open count=3 closed count=2
```
If the scope were **fail-CLOSED**, half 1 would return **0 rows and zero tenants** (or throw). The test asserts `assertNotSame(0, count($openIds))` and `assertNotSame([], $openTenants)` — those two are the assertions that break first under a fixed implementation. It also asserts strict inequality in the other direction (`assertGreaterThan(count($closedIds), count($openIds))`) and that tenant spread differs (`assertNotSame($openTenants, $closedTenants)`), so a "scope does nothing at all" mutation cannot make it green — that mutation makes half 2 fail. A "scope always on" mutation fails half 1. Only the current context-dependent behaviour passes both. The SQL assertion (`assertStringNotContainsString('account_id', $sql)`) pins the mechanism itself, not just the count.

## Surprises

1. **`config()` cannot distinguish "key present and null" from "teleframe config absent"** — both return `NULL`. I had to add an explicit `array_key_exists` probe to tell "shipped default is null" from "config never loaded". A reviewer reading only `config('teleframe.primary_account_id')` cannot tell those apart.
2. **My own two wrong assertions, fixed rather than weakened** (flagging so nobody mistakes them for defects): `first()` returns row id `1` (tenant A, the natural first row), and `orderBy('account_id')->first()` also returns `1` because 101 < 202. Neither is evidence of a leak by itself — only `count()===3` and the missing SQL predicate are. The other tenant is reachable via `orderByDesc` or a direct `where`.
3. The existing `tests/Schema/AccountIsolationTest.php` never tests the no-context read path with an assertion — it only tests that context *filters*. Its `test_for_account_combined_with_across` asserts `acrossAccounts()` returns 2 rows, which would also pass if the scope were a permanent no-op. So the fail-open behaviour was untested, not merely undocumented.

## Artifact

`tests/Schema/AccountScopeFailOpenProofTest.php` (new; no pre-existing file at that path). No `src/` file edited, no existing `tests/` file edited, no commit, no `.env` read, no MySQL/Postgres/artisan contact.
