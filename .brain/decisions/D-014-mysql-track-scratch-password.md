# D-014 — the MySQL track's scratch password departs from the plan, because this server has `validate_password` MEDIUM on

**Level:** L1 (`mysql-truth-track`), 2026-10-04
**Lane:** Phase 1 / Tasks 1.1–1.3 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`

## What the plan specified

Task 1.1 Step 2 created the scratch user with:

```sql
CREATE USER IF NOT EXISTS 'teleframe_track'@'127.0.0.1' IDENTIFIED BY 'tracklocalonly';
```

and `RunsMysqlMigrations::mysqlConnectionConfig()` defaults `TELEFRAME_MYSQL_PASSWORD` to
the same string.

## What this server actually does

Measured, 2026-10-04:

```
$ sudo mysql -e "CREATE DATABASE IF NOT EXISTS teleframe_mysql_track ...;
    CREATE USER IF NOT EXISTS 'teleframe_track'@'127.0.0.1' IDENTIFIED BY 'tracklocalonly'; ..."
ERROR 1819 (HY000) at line 4: Your password does not satisfy the current policy requirements
EXIT=1

$ sudo mysql -e "SHOW VARIABLES LIKE 'validate_password%';"
validate_password.length            8
validate_password.mixed_case_count   1
validate_password.number_count      1
validate_password.special_char_count 1
validate_password.policy            MEDIUM
```

The plan's literal password is all-lowercase, digit-free and special-char-free, so
`validate_password` MEDIUM refuses it. **The plan is wrong about this machine**, not the
other way round — and no other lane's work is implicated.

## Alternatives considered

1. **Disable or relax `validate_password` on the host.** Rejected. It is a server-wide
   security control, the worktree is shared by lanes that are not mine, and dropping a
   security control to make a test fixture convenient is the wrong trade in both
   directions.
2. **Create the user as `teleframe_proof` (the credential `bin/prove-mysql-curated-dial.php`
   already uses, `nf5prooflocal`).** Rejected: that user pre-dates the plugin's presence on
   this box and I cannot create a new account with the same shape — the password would be
   rejected too. Reusing another lane's live credential would also couple my lane's fate to
   theirs.
3. **Keep the plan's default in code and require an env var everywhere.** Rejected: a test
   track whose green run depends on an env var nobody sets is exactly the "reads as a safety
   net and is not one" decoration `tests/Concerns/TestSuiteRegistrationTest.php` exists to
   stop. The whole point of the trait's defaults is that a bare `vendor/bin/phpunit
   tests/MySql` reaches MySQL.
4. **Use a policy-compliant loopback throwaway as the default.** **Chosen.**

## What was decided

The scratch user `teleframe_track`@`127.0.0.1` is created with password
`TrackLocal!2026` — a throwaway on a loopback socket, in the same category as the plan's
own `tracklocalonly` and the already-committed `nf5prooflocal`, and `RunsMysqlMigrations`
defaults `TELEFRAME_MYSQL_PASSWORD` to it. It remains env-overridable, so CI keeps using
`root` with an empty password and nothing depends on this string except a developer's own
box.

**No real credential is committed.** This is a scratch account with no privileges beyond
`teleframe_mysql_track.*` plus `CREATE, DROP ON *.*` (the latter is required because
Task 1.2 drops and recreates the database per test class), bound to `127.0.0.1` only.

## What would make this decision wrong

If `validate_password` is removed from this host (some CI images do not install it), the
plan's original password would work and this deviation becomes cosmetic — the env var still
overrides it, so no test changes behaviour either way. If the plugin is ever tightened
beyond MEDIUM, the default must move again; the failure mode is loud, because a
`mysqlTrackEnabled()` that cannot authenticate returns false and the track **skips**,
which is why `TELEFRAME_MYSQL=1` is the only way CI runs this lane.