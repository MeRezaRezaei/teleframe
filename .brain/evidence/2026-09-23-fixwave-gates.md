# Evidence — fixwave gates (`composer verify`)

Date: 2026-09-23 · Repo: teleframe · Branch: main

## Command

```
composer verify
```

(phpunit, then phpstan level 5 on src/)

## Result

- Exit code: **1**
- Verdict: **FAIL** (phpunit green; phpstan found 1 error)

## PHPUnit

- Tests: **1758**
- Assertions: **29493**
- Failures: **0**
- Errors: **0**
- Skipped: **11**
- Runtime: 02:17.279 · Memory: 215.00 MB
- Line: `OK, but some tests were skipped!  Tests: 1758, Assertions: 29493, Skipped: 11.`

(Non-fatal noise during run: PostgreSQL collation-version mismatch warnings on
`teleproto_night_test` and `[teleframe][W-04]` migration sweep warnings.)

## PHPStan (FAIL)

Result line:

```
[ERROR] Found 1 error
```

Exact failing output:

```
 ------ ----------------------------------------------------------
   Line   Schema/Mirror/MirrorCatalog.php
 ------ ----------------------------------------------------------
  21     PHPDoc tag @param references unknown parameter: $entries
         🪪  parameter.notFound
 ------ ----------------------------------------------------------
```

Root cause summary: the `@param $entries` PHPDoc tag on `MirrorCatalog.php:21`
names a parameter that does not exist in the function signature — remove the
orphan tag (or rename it to the real parameter). Identifier docs:
https://phpstan.org/error-identifiers/parameter.notFound

PHPUnit passed in the same run; re-running phpstan alone after fixing the
`@param` tag should flip the gate green.