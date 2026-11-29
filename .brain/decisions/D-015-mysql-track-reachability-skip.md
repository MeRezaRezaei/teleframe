# D-015 — the reachability test skips only when MySQL is ABSENT and UNFORCED; the plan's own Step 1 snippet contradicts its Step 5 and its Global Constraints

**Level:** L1 (`mysql-truth-track`), 2026-10-04
**Lane:** Phase 1 / Task 1.1 Step 5

## The contradiction, as written in the plan

Task 1.1 Step 1 specifies `tests/MySql/MysqlTrackIsReachableTest.php` with an
unconditional:

```php
self::assertTrue(static::mysqlTrackEnabled(), 'the MySQL track must be reachable ... that is a finding, not a skip');
```

Task 1.1 Step 5 then says of the same file:

> **Step 5: Prove the track SKIPS cleanly where MySQL is absent**
> `TELEFRAME_MYSQL_HOST=127.0.0.1 TELEFRAME_MYSQL_PORT=3999 …`
> Expected: skipped with the reason printed.

These cannot both hold. Measured, verbatim:

```
$ TELEFRAME_MYSQL_HOST=127.0.0.1 TELEFRAME_MYSQL_PORT=3999 \
  timeout -k 5 120 vendor/bin/phpunit --no-coverage tests/MySql
1) …MysqlTrackIsReachableTest::test_the_track_connects_to_a_real_mysql_and_reports_its_version
the MySQL track must be reachable in this environment; if it is not, the whole phase cannot be verified and that is a finding, not a skip
Failed asserting that false is true.
FAILURES! Tests: 1, Assertions: 1, Failures: 1.
EXIT=1
```

And the Global Constraints section requires:

> a local `composer verify` on a machine without MySQL must stay green

`composer.json:85-94` makes that binding: `"verify": ["@guard", "@test", "@stan", "@smoke"]` and
`"test": "phpunit"` — the FULL registered testsuite set. The `verify` CI stage has no MySQL
service (only `pg-tests` adds one, and `mysql-tests` does not exist yet). So the literal
snippet **reddens the existing `verify` gate on every push**, from every machine without a
local MySQL. That is not a stale-comment problem; it is a broken gate.

## Alternatives considered

1. **Keep the literal snippet and accept a red `verify`.** Rejected. It makes the repo's
   primary gate depend on whether a developer's laptop happens to run mysqld — the same
   coin-flip the postgres fence comment in `.gitlab-ci.yml` records and was written to kill.
2. **Delete the reachability test and rely on `MySqlTestCase::setUp()`'s skip.** Rejected:
   that skip is precisely the "silently skips, proves nothing" pattern. The one test whose
   job is to say *the track is or is not reachable* must be the one that cannot be silenced.
3. **Unconditionally skip.** Rejected: then `TELEFRAME_MYSQL=1` against a dead server skips
   green, which Step 5's second command exists to forbid.
4. **Skip only when absent AND unforced; fail when forced.** **Chosen.**

## What was decided

`MysqlTrackIsReachableTest` gains a skip guard whose condition is
`! mysqlTrackEnabled() && ! forced`, with `forced` reading the same
`TELEFRAME_MYSQL === '1'` rule the trait already implements. Under the force flag there is no
skip path at all, so an unreachable server surfaces the real PDO connection error.

This satisfies **both** halves of Step 5 simultaneously, which the literal snippet could not:
without the flag → skipped with the reason printed; with the flag → a failure naming the
connection error.

**No assertion was weakened.** `assertTrue(mysqlTrackEnabled())` is retained, and the driver
check plus the `^8\.4\.` version check are untouched — they still fail the test when the server
that answers is not MySQL 8.4. `markTestSkipped` is used here only to express "this machine
has no MySQL", which is the same reason `MySqlTestCase::setUp()` already prints, and which the
force flag converts into a failure.

## What would make this decision wrong

If the intent was for the reachability test to be a hard gate on all machines, then the
`verify` stage would need a MySQL service of its own — which is a bigger change to the cold
lane than Phase 1 authorises ("Modify `.gitlab-ci.yml` — nothing else; do not reorder existing
jobs"). The CI `mysql-tests` job added in Task 1.3 is the gate that must be non-skippable, and
it sets `TELEFRAME_MYSQL: "1"`, so under CI this exact test **fails** rather than skips. The
guarantee the operator asked for is therefore enforced where it matters.