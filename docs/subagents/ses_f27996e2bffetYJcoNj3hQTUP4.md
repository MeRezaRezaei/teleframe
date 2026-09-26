# Subagent report `ses_f27996e2bffetYJcoNj3hQTUP4`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27af6720ffewyy32NR4IDeXXS`
- title: Audit migration integrity (@explore subagent)
- started: 2026-09-25T11:49:55Z
- messages: 60
- tokens in/out/reasoning: 221459/16252/37462

---

Completed the remaining read-only audit. No files were modified.

## Confirmed migration hazards

### 1. `node_user_usages` is dropped without copying data

- Initial table: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/e4a86bc8ec7b_node_user_usages.py:21-30`
- Destructive replacement: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/fc01b1520e72_add_node_usages.py:37-49`

`fc01b1520e72` executes:

```python
op.drop_table('node_user_usages')
op.create_table('node_user_usages', ...)
```

There is no `INSERT ... SELECT`, rename, or data transformation. Any rows accumulated between `e4a86bc8ec7b` and `fc01b1520e72` are lost. This applies to both SQLite and MySQL; MySQL DDL is especially difficult to recover because the drop may be committed independently.

The downgrade at `/home/me/Documents/projects/Marzban/app/db/migrations/versions/fc01b1520e72_add_node_usages.py:62-73` is also destructive: it drops the current table and recreates the older schema.

### 2. `users.timeout` is dropped without migration or conversion

- Added: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/947ebbd8debe_add_on_hold.py:76-77`
- Dropped: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/e56f1c781e46_fix_on_hold.py:19-22`

`947ebbd8debe` adds:

```python
users.timeout: Integer, nullable=True
```

`e56f1c781e46` adds new on-hold fields and then drops `timeout`. It never copies or converts the old values:

```python
op.add_column('users', sa.Column('on_hold_timeout', sa.DateTime))
op.add_column('users', sa.Column('on_hold_expire_duration', sa.BigInteger(), nullable=True))
batch_op.drop_column('timeout')
```

The old value is an `Integer`; the replacement `on_hold_timeout` is a `DateTime`, so even a value-preserving migration would require an explicit semantic conversion. None exists.

**Impact:** any non-null values written between `947ebbd8debe` and `e56f1c781e46` are lost. The reachable path is:

```text
947ebbd8debe -> 714f227201a7 -> e56f1c781e46
```

The downgrade at `e56f1c781e46:26-29` is also destructive: it creates a fresh nullable `timeout` and drops both new on-hold columns without copying their values.

### 3. `deactive` is renamed to `disabled` without converting existing rows

- Adds `deactive`: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/51e941ed9018_deactive_user_status.py:22-27`
- Removes it: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/e3f0e888a563_rename_deactive_status_to_disabled.py:21-26`
- Upgrade: `e3f0e888a563:42-73`
- Conversion exists only in downgrade: `e3f0e888a563:81-90`

The upgrade changes the allowed enum values from:

```text
deactive, active, limited, expired
```

to:

```text
disabled, active, limited, expired
```

but never executes:

```sql
UPDATE users SET status = 'disabled' WHERE status = 'deactive'
```

Consequences:

- **SQLite:** SQLAlchemy enums are non-native text columns, so `deactive` can remain literally stored even though the application enum no longer recognizes it. Those users become status-stranded.
- **MySQL:** the native enum alteration can fail under strict mode, or coerce/retain an invalid value under permissive settings. The exact outcome depends on MySQL version and SQL mode.

This is a confirmed migration defect if any `deactive` rows existed; the static history cannot establish whether they did.

## Status nullability and dialect risks

- The original `users.status` is nullable at `/home/me/Documents/projects/Marzban/app/db/migrations/versions/94a5cc12c0d6_init_user_table.py:26`.
- `5b84d88804a1_fix.py:29-31` explicitly changes it to `nullable=False` without a backfill or default.
- `existing_nullable=False` in the earlier enum migrations is only an Alembic “current schema” hint; it is not itself a data conversion.

If null status rows exist, the `5b84d88804a1` migration can fail on SQLite or strict MySQL, or coerce values under permissive MySQL settings.

There is also a dialect concern: `/home/me/Documents/projects/Marzban/app/db/migrations/versions/5b84d88804a1_fix.py:29-31` supplies `existing_type=sa.VARCHAR(length=8)` and no explicit `type_`. On SQLite this matches the reflected non-native enum, but on MySQL Alembic’s full-column `MODIFY` path can materialize `VARCHAR(8)`, temporarily removing the native enum constraint. The later `947ebbd8debe` migration attempts to convert the column back to an enum, but only if it reaches that point successfully.

## Explicit answer about pre-`947ebbd8debe` timeout data

The migration history contains no earlier definition, insertion, or update of `users.timeout`.

- First appearance: `947ebbd8debe_add_on_hold.py:76`
- Drop: `e56f1c781e46_fix_on_hold.py:22`

Therefore:

- Migration history does **not** show any pre-`947ebbd8debe` timeout values.
- It does **not** prove that older application code never used the field.
- The only migration-evidenced loss window is after `947ebbd8debe` and before `e56f1c781e46`.

## Reviewed and not classified as row loss

- **Admin status:** no admin status column or enum exists. `/home/me/Documents/projects/Marzban/app/db/migrations/versions/671621870b02_init_admin.py:21-26` creates only identity/password fields. Later admin changes add `is_sudo`, usage, and notification-related metadata.
- **Notification reminders:** `/home/me/Documents/projects/Marzban/app/db/migrations/versions/a6e3fff39291_add_notification_reminders.py:21-28` creates the table; `/home/me/Documents/projects/Marzban/app/db/migrations/versions/21226bc711ac_add_threshold_to_notificationreminder.py:21` adds nullable `threshold`; `/home/me/Documents/projects/Marzban/app/db/migrations/versions/852d951c9c08_drop_extra_index.py:25` drops only an index.
- **Usage logs:** `user_usage_logs` and `admin_usage_logs` are newly created; `admins.users_usage` is added with a zero default. No row-dropping migration was found outside the `node_user_usages` case.
- **Next plans:** `/home/me/Documents/projects/Marzban/app/db/migrations/versions/c3cd674b9bcd_added_next_plan_for_user.py:21-29` creates a new table, so no existing rows need backfilling. There is a non-destructive default-contract issue: `fire_on_either` gets a database default of `0` at line 27, while the current ORM model declares its Python default as `True` at `/home/me/Documents/projects/Marzban/app/db/models.py:181`. This can affect raw/default-based inserts, but it is not historical data loss.

No tests, database queries, or migrations were executed.
