# Subagent report `ses_f22e90986ffezdDKKe3JFAB0W1`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22e9c416ffecOOtryUEB88PXA`
- title: Audit admin/user ownership cascades (@explore subagent)
- started: 2026-09-26T09:41:04Z
- messages: 27
- tokens in/out/reasoning: 43693/9514/7874

---

Repo verified untouched: `xray_config.json` mtime still `Aug 31 18:00`, `db.sqlite3` still `Aug 29 21:54`. No git commands run, no network, no `importlib.reload`, no test modified. Only file created: `/tmp/marzban_admin_delete_probe.py`.

---

# TASK A — what happens today when an admin is deleted

## A1. The two entry points (both funnel into one function)

**HTTP route** — `/home/me/Documents/projects/Marzban/app/routers/admin.py:114-131`
```python
@router.delete(
    "/admin/{username}",
    responses={403: responses._403},
)
def remove_admin(
    dbadmin: Admin = Depends(get_admin_by_username),
    db: Session = Depends(get_db),
    current_admin: Admin = Depends(Admin.check_sudo_admin),
):
    """Remove an admin from the database."""
    if dbadmin.is_sudo:
        raise HTTPException(
            status_code=403,
            detail="You're not allowed to delete sudo accounts. Use marzban-cli instead.",
        )

    crud.remove_admin(db, dbadmin)
    return {"detail": "Admin removed successfully"}
```

**CLI** — `/home/me/Documents/projects/Marzban/cli/admin.py:87-96`
```python
    with GetDB() as db:
        admin: Union[Admin, None] = crud.get_admin(db, username=username)
        if not admin:
            utils.error(f"There's no admin with username \"{username}\"!")

        if yes_to_all or typer.confirm(f'Are you sure about deleting "{username}"?', default=False):
            crud.remove_admin(db, admin)
            utils.success(f'"{username}" deleted successfully.')
```

`app/node/node.py` has **no** admin-deletion path (grep for `remove_admin` across `app/` returns only `routers/admin.py:118,130` and `db/crud.py:1096`). Single choke point: `/home/me/Documents/projects/Marzban/app/db/crud.py:1096-1109`
```python
def remove_admin(db: Session, dbadmin: Admin) -> Admin:
    ...
    db.delete(dbadmin)
    db.commit()
    return dbadmin
```

## A2. The relationship — `app/db/models.py:46`

```python
    users = relationship("User", back_populates="admin")
```

Runtime introspection (not inferred, measured):
```
Admin.users       cascade = CascadeOptions('merge,save-update')
Admin.usage_logs cascade = CascadeOptions('delete,delete-orphan,expunge,merge,refresh-expire,save-update')
User.usage_logs  cascade = CascadeOptions('delete,delete-orphan,expunge,merge,refresh-expire,save-update')
```
`Admin.users` is the **only** collection in the file without `delete`. The previous goal's fix (`models.py:53-55`, `models.py:88-92`) is confirmed live.

## A3. Does the FK get NULLed? Yes.

`app/db/models.py:94-95`
```python
    admin_id = Column(Integer, ForeignKey("admins.id"))
    admin = relationship("Admin", back_populates="users")
```
`admin_id` is **nullable** (no `nullable=False`). Migration `/home/me/Documents/projects/Marzban/app/db/migrations/versions/671621870b02_init_admin.py:30-32`:
```python
    with op.batch_alter_table('users') as batch_op:
        batch_op.add_column(sa.Column('admin_id', sa.Integer(), nullable=True))
        batch_op.create_foreign_key('fk_users_admin_id_admins', 'admins', ['admin_id'], ['id'])
```
No `ondelete`. Repo-wide grep for `ondelete|ON DELETE|on_delete` in `app/db/migrations` → **zero hits**. So there is no DB-level `ON DELETE CASCADE` or `SET NULL` on MySQL/Postgres either.

## A4. Does SQLite `PRAGMA foreign_keys` apply? No.

`app/db/base.py:9-14` is the only engine creation in the repo:
```python
IS_SQLITE = SQLALCHEMY_DATABASE_URL.startswith("sqlite")

if IS_SQLITE:
    engine = create_engine(
        SQLALCHEMY_DATABASE_URL, connect_args={"check_same_thread": False}
    )
```
No `PRAGMA` in `connect_args`, and grep for `listens_for|sqlalchemy.event|from sqlalchemy import event` in `app/` → **no files found**. Measured: `PRAGMA foreign_keys=0` on the real `app.db.base.engine` and on a fresh engine. FK enforcement is off, so the DB never vetoes the delete — though it is moot, because SQLAlchemy NULLs the column itself first, which is FK-legal either way.

## A5. Measured behaviour

`[('alice', 1), ('bob', 1)]` → `[('alice', None), ('bob', None)]`; 2 users survive, 0 admin rows. Exact statements emitted:

```
SELECT admin_usage_logs.id AS admin_usage_logs_id, admin_usage_logs.admin_id AS admin_usage_logs...
SELECT users.id AS users_id, users.username AS users_username, users.status AS users_status, use...
UPDATE users SET admin_id=? WHERE users.id = ?        <- params (None, 1)
DELETE FROM admin_usage_logs WHERE admin_usage_logs.id = ?   <- previous goal's fix works
DELETE FROM admins WHERE admins.id = ?
```

Two things beyond the FK:
- The ORM **loads the whole `users` collection** (`SELECT users ... WHERE ? = users.admin_id`) and then issues **one UPDATE per user**. Deleting an admin with N users is an N-row load plus N round trips, not a single `UPDATE ... WHERE admin_id = ?`.
- `admin_usage_logs` rows *are* deleted (cascade fix confirmed); `users` rows are **not** — they are only NULL-ed.

## A6. `set_owner` / reassign path — READ, and it is **not wired in**

`/home/me/Documents/projects/Marzban/app/db/crud.py:914-929`
```python
def set_owner(db: Session, dbuser: User, admin: Admin) -> User:
    """
    Sets the owner (admin) of a user.
    ...
    """
    dbuser.admin = admin
    db.commit()
    db.refresh(dbuser)
    return dbuser
```

Route — `/home/me/Documents/projects/Marzban/app/routers/user.py:376-393`
```python
@router.put("/user/{username}/set-owner", response_model=UserResponse)
def set_owner(
    admin_username: str,
    dbuser: UserResponse = Depends(get_validated_user),
    db: Session = Depends(get_db),
    admin: Admin = Depends(Admin.check_sudo_admin),
):
    """Set a new owner (admin) for a user."""
    new_admin = crud.get_admin(db, username=admin_username)
    if not new_admin:
        raise HTTPException(status_code=404, detail="Admin not found")

    dbuser = crud.user_set_owner(db, dbuser, new_admin)   # actual: crud.set_owner(db, dbuser, new_admin) at :388
```

**`remove_admin` never calls it.** There is no owner reassignment and no refusal-to-delete-while-owning-users guard. Worse, the repair route is sudo-only in practice — `/home/me/Documents/projects/Marzban/app/dependencies.py:119-122`:
```python
    if not (
        admin.is_sudo or (dbuser.admin and dbuser.admin.username == admin.username)
    ):
        raise HTTPException(status_code=403, detail="You're not allowed")
```
For an orphan `dbuser.admin is None` → falsy → every non-sudo admin gets 403. Re-adoption is possible, one user at a time, only by a sudo admin who knows to do it.

## A7. User-visible symptoms

| # | Anchor | Symptom |
|---|---|---|
| 1 | `app/routers/user.py:284` `admins=owner if admin.is_sudo else [admin.username]` → `crud.py:316-317` `query.filter(User.admin.has(Admin.username.in_(admins)))` | **Every non-sudo admin's user list shows 0 of them.** Measured: `get_users(admins=['victim']) -> 0 users` vs `get_users(no filter) -> 2 users`. A NULL `admin_id` never matches `Admin.username IN (...)`. |
| 2 | `app/dependencies.py:119-122` | **Silent 403** on `GET/PUT/PATCH/DELETE /api/user/{username}` for every non-sudo admin. |
| 3 | `app/routers/system.py:28-43` → `crud.py:390-392` `query.filter(User.admin == admin)` | **Dashboard counts drop.** `total_user/active/disabled/on_hold/expired/limited` exclude orphans for any non-sudo admin; only sudo's `None` (unfiltered) count still includes them. Measured: `get_users_count(admin=<other admin>) -> 0`. |
| 4 | `app/models/user.py:334` `admin: Optional[Admin] = None` | Sudo's `GET /api/users` returns the orphans with `"admin": null` — no crash, but no record of who used to own them. |
| 5 | `app/jobs/record_usages.py:194-200` | **Permanent usage drift.** `if admin_id:` skips `None`. `User.used_traffic` is still incremented at `:204-213`, but the `Admin.users_usage` update at `:220-225` never receives that traffic. `sum(Admin.users_usage) < sum(User.used_traffic)` grows without bound and is never reconciled. `Admin.users_usage` is what `GET /api/admin/usage/{username}` (`app/routers/admin.py:205-210`) and `cli/admin.py:67` report, and `crud.reset_admin_usage` (`crud.py:1168-1186`) resets against that under-count. |
| 6 | `app/routers/admin.py:131`, `cli/admin.py:94` | **Nothing warns.** Both return/print success. |

**Precise statement of the defect:** `app/db/models.py:46` — `Admin.users` lacks `cascade="all, delete-orphan"`, while the reverse side `app/db/models.py:95` is a plain many-to-one. SQLAlchemy's default `save-update, merge` means `db.delete(dbadmin)` in `crud.remove_admin` (`app/db/crud.py:1107`) **de-associates instead of deleting**: it NULLs `users.admin_id` for every user the admin owned. Because `User.admin_id` is nullable (`models.py:94`, migration `671621870b02:31`) and no `ondelete`/cascade exists at the DB level, the write commits silently and no layer raises. The users survive, keep serving traffic, but become invisible to every non-sudo admin, unmanageable (403), excluded from every non-sudo dashboard count, and permanently excluded from `Admin.users_usage` accounting. There is no `set_owner` reassignment in the delete path and no guard refusing to delete an admin who still owns users.

---

# TASK B — other relationships missing `delete-orphan`

`app/db/base.py:27` is the **only** `Base` in the repo (grep `DeclarativeBase` in `app/` → only `base.py`), so `app/db/models.py` is the whole ORM surface. All 22 `relationship()` calls swept.

**Live defect (one-to-many, child FK NULLed on parent delete):**

1. `/home/me/Documents/projects/Marzban/app/db/models.py:46` — `Admin.users = relationship("User", back_populates="admin")` — the Task A defect. Triggered by `app/routers/admin.py:130` and `cli/admin.py:93`.

That is the only one. Every other one-to-many collection already carries the cascade: `models.py:53-55`, `73`, `76-78`, `79-81`, `88-92`, `113-115`, `231-233`, `329-331`, `332-334`. The many-to-one back-references (`models.py:63, 95, 187, 208, 218, 271, 347, 349, 360, 370`) are the child side of those already-cascaded collections and correctly need none of their own.

**Latent (secondary / MANYTOMANY, no `delete-orphan`) — measured to clean up correctly today, so not defects, but the remaining gaps:**

2. `/home/me/Documents/projects/Marzban/app/db/models.py:200` — `UserTemplate.inbounds = relationship("ProxyInbound", secondary=template_inbounds_association)` — cascade `merge,save-update`, direction `MANYTOMANY`. Measured: `crud.remove_user_template` (`crud.py:1287`) takes `template_inbounds_association` from **1 → 0**. SQLAlchemy's many-to-many handler deletes the association rows; the missing cascade is harmless. **Latent strand:** `template_inbounds_association` (`models.py:167-172`) has no PK, no unique constraint and no `ondelete`, so deleting a `ProxyInbound` would strand its rows with a dangling `inbound_tag`.
3. `/home/me/Documents/projects/Marzban/app/db/models.py:221-223` — `Proxy.excluded_inbounds = relationship("ProxyInbound", secondary=excluded_inbounds_association)` — cascade `merge,save-update`, direction `MANYTOMANY`. Measured: `db.delete(proxy)` — the path at `crud.py:509` inside `update_user`, and via the `User.proxies` cascade at `models.py:73` — takes `exclude_inbounds_association` from **1 → 0**. Clean today. Same latent `ProxyInbound` strand; `exclude_inbounds_association` (`models.py:160-165`) likewise has no PK, no unique constraint, no `ondelete`, so duplicate `(proxy_id, inbound_tag)` pairs are representable.

No code path deletes a `ProxyInbound`: repo-wide `db.delete(` grep returns only `crud.py:462, 476, 509, 580, 612, 653, 739, 1107, 1287, 1457, 1598, 1636, 1679` and `app/jobs/review_users.py:102, 112` — all on `User`, `Proxy`, `NextPlan`, `Admin`, `UserTemplate`, `Node`, `NotificationReminder`, `UserUsageResetLogs`.

`crud.py:1457 db.delete(dbnode)` (`remove_node`) is **safe**: `Node.user_usages` (`models.py:329-331`) and `Node.usages` (`models.py:332-334`) both carry `cascade="all, delete-orphan"`.

---

# TASK C — runtime verification

**Command** (run with working directory = repo root, because `app/xray/__init__.py:24` reads `./xray_config.json` relative to cwd at import time; the file is only *read*, never written):

```
cd /home/me/Documents/projects/Marzban
SQLALCHEMY_DATABASE_URL="sqlite:////tmp/codeg-acp/487264-a847736f/opencode/probe.db" \
  .venv/bin/python /tmp/marzban_admin_delete_probe.py
```

**Exact output:**

```
==========================================================================
0. PRAGMA foreign_keys -- real app engine and a fresh one
==========================================================================
  app.db.base.engine   PRAGMA foreign_keys=0
  fresh create_engine  PRAGMA foreign_keys=0

==========================================================================
1. crud.remove_admin(db, admin)  -- admin owns 2 users + 1 usage log
==========================================================================
  BEFORE: [('alice', 1), ('bob', 1)]
  AFTER : [('alice', None), ('bob', None)]
  users surviving            : 2
  users with admin_id IS NULL: 2
  Admin rows left            : 0
  admin_usage_logs left      : 0 (cascade fix from previous goal works)

==========================================================================
2. Exact SQLAlchemy statements emitted by remove_admin
==========================================================================
  SELECT admin_usage_logs.id AS admin_usage_logs_id, admin_usage_logs.admin_id AS admin_usage_logs...
  SELECT users.id AS users_id, users.username AS users_username, users.status AS users_status, use...
  UPDATE users SET admin_id=? WHERE users.id = ?
  DELETE FROM admin_usage_logs WHERE admin_usage_logs.id = ?
  DELETE FROM admins WHERE admins.id = ?

==========================================================================
3. Consequence at the read paths
==========================================================================
  crud.get_users(admins=['victim'])  -> 0 users  (orphans invisible to every non-sudo admin)
  crud.get_users(no filter)          -> 2 users  (only a sudo admin sees these)
  crud.get_users(admins=['survivor-admin']) -> 0 users
  crud.get_users_count(admin=survivor-admin) -> 0
  record_usages.py:198-200 `if admin_id:` -> NULL admin_id is falsy, so
     those users' traffic is NEVER added to any Admin.users_usage.

==========================================================================
4. Task B probes: secondary association tables without cascade
==========================================================================
  UserTemplate.inbounds      cascade=CascadeOptions('merge,save-update') direction=MANYTOMANY
  Proxy.excluded_inbounds    cascade=CascadeOptions('merge,save-update') direction=MANYTOMANY

  crud.remove_user_template -> template_inbounds_association: 1 before
  crud.remove_user_template -> template_inbounds_association: 0 after
  db.delete(proxy)          -> exclude_inbounds_association: 1 before
  db.delete(proxy)          -> exclude_inbounds_association: 0 after
```

Environment: SQLAlchemy 2.0.36, Python 3.12.3, sqlite3 3.46.1. Private `create_engine("sqlite://")` + real `Base.metadata.create_all`; `app.db.base.engine` never used for writes; no `importlib.reload(app.db)`; no existing test touched.
