# Subagent report `ses_f277e642dffel1PUmzIm8E9YT9`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f277fc83fffeMo5uJD8r7tlkjJ`
- title: Audit CRUD sessions (@explore subagent)
- started: 2026-09-25T12:19:27Z
- messages: 25
- tokens in/out/reasoning: 78322/7098/40851

---

I completed the audit. Here are the results.

---

# Audit: `app/db/crud.py` lines 52–849 — SQLAlchemy Session semantics

**Scope reviewed:** `add_default_host`, `get_or_create_inbound`, `get_hosts`, `add_host`, `update_hosts`, `get_user_queryset`, `get_user`, `get_user_by_id`, `get_users`, `get_user_usages`, `get_users_count`, `create_user`, `remove_user`, `remove_users`, `update_user`, `reset_user_data_usage`, `reset_user_by_next`, `revoke_user_sub`, `update_user_sub`, `reset_all_users_data_usage`, `disable_all_active_users`, `activate_all_disabled_users`, `autodelete_expired_users`.

**Session facts established (load-bearing for every finding):**
- `/home/me/Documents/projects/Marzban/app/db/base.py:25` — `SessionLocal = sessionmaker(autocommit=False, autoflush=False, bind=engine)`. `expire_on_commit` is therefore SQLAlchemy's default **True**; `autoflush` is **off**.
- `/home/me/Documents/projects/Marzban/app/db/__init__.py:9-17` — `GetDB.__exit__` rolls back **only** on `SQLAlchemyError`; anything else is swallowed by `db.close()`.
- `/home/me/Documents/projects/Marzban/app/db/models.py:226` — `ProxyInbound.tag` is `unique=True, index=True`.

---

## FINDING 1 — `get_or_create_inbound` / `add_default_host`: unguarded check-then-insert against a UNIQUE column, two commits, reachable from a GET read path

**File / lines:** `/home/me/Documents/projects/Marzban/app/db/crud.py:52-66` (`add_default_host`), `:69-87` (`get_or_create_inbound`), consumed by `:90-102` (`get_hosts`), `:105-142` (`add_host`), `:145-194` (`update_hosts`), `:410-415` (`create_user`), `:516-518` (`update_user`).

```python
80:  inbound = db.query(ProxyInbound).filter(ProxyInbound.tag == inbound_tag).first()
81:  if not inbound:
82:      inbound = ProxyInbound(tag=inbound_tag)
83:      db.add(inbound)
84:      db.commit()               # <-- txn boundary #1
85:      add_default_host(db, inbound)   # -> db.add(host); db.commit()   txn boundary #2 (crud.py:66)
86:      db.refresh(inbound)
87:  return inbound
```

**Reachability chain (read path — the surprising one):**
`GET /{XRAY_SUBSCRIPTION_PATH}/{token}` → `/home/me/Documents/projects/Marzban/app/routers/subscription.py:97` `UserResponse.model_validate(dbuser)` → `/home/me/Documents/projects/Marzban/app/models/user.py:321-330` `validate_links` → `generate_v2ray_links` → `/home/me/Documents/projects/Marzban/app/subscription/share.py:361` `for host in xray.hosts.get(tag, []):` → `/home/me/Documents/projects/Marzban/app/utils/store.py:80-84` (`DictStorage.get` fires `update()` when the storage is empty) → `/home/me/Documents/projects/Marzban/app/xray/__init__.py:41-43` opens a `GetDB()` and calls `crud.get_hosts(db, inbound_tag)` for **every** tag in `xray.config.inbounds_by_tag` → `get_or_create_inbound` → `db.commit()` **inside a GET request**.

The `inbounds` table has **no seeding step**: `xray.config.inbounds_by_tag` is built from `XRAY_JSON` (`/home/me/Documents/projects/Marzban/app/xray/config.py:57-61, 143-144, 365-371`), and grep shows the only writer of `ProxyInbound` rows is `get_or_create_inbound` itself. So on a fresh install (or for any tag not yet touched) line 80 returns `None` and a **write + two commits** happen on a pure read.

Concurrent writers to the same tag: two subscription renders after a `xray.hosts` cache invalidation, `GET /api/hosts` (`app/routers/system.py:80`) vs a subscription render, `POST /api/user` (`crud.py:414`) vs `POST /api/user`, `POST /api/node` (`app/routers/node.py:33-38`, which loops `crud.add_host` over every tag inside a `BackgroundTask` that reuses the request session), and `PUT /api/user/{u}` with `inbounds` (`crud.py:517`).

**Concrete impact:**
1. **HTTP 500 on a GET.** The loser of the race gets `IntegrityError` (UNIQUE `inbounds.tag`; MySQL) or `OperationalError: database is locked` (SQLite, DEFERRED isolation). Neither is caught in `get_or_create_inbound`, `get_hosts`, `add_host`, or the `hosts()` storage builder (`app/xray/__init__.py:37-77` has no `try`). It propagates out of `generate_subscription`/`model_validate` to FastAPI → **500 on the subscription render and on `GET /api/hosts`**.
2. **Mislabeled 409.** In `create_user` the same `IntegrityError` is swallowed by `/home/me/Documents/projects/Marzban/app/routers/user.py:85-87` and reported as `409 "User already exists"` — wrong error class for a lock/duplicate-inbound failure (same mislabel family G71 noted for the `next_plan` NOT NULL case, but a different trigger).
3. **Permanently truncated host cache.** `hosts()` does `storage.clear()` (`app/xray/__init__.py:40`) and then loops. A raise at tag *k* leaves tags 1..k-1 in the dict, i.e. **non-empty**. Since `DictStorage.get`/`__getitem__` only reload `if not self` (`app/utils/store.py:50-84`), every later subscription render silently reuses the partial map until someone calls `xray.hosts.update()` — links are then generated **missing those inbounds' hosts** with no error.
4. **Split commit → inbound row with zero hosts.** Line 84 commits the inbound; `add_default_host` commits the host at line 66. If the second commit fails, the `inbounds` row persists with **no hosts** (`ProxyInbound.hosts` is a plain `all, delete-orphan` collection, `app/db/models.py:227-229`, with no server-side default) → that inbound's subscriptions silently lose their default `{SERVER_IP}` host.
5. `create_user` (crud.py:410-415) calls this **once per proxy type per excluded inbound tag**, i.e. `2 × N` commits inside a single `POST /api/user`.

**Test coverage:** zero. `grep -rln "get_or_create_inbound\|add_default_host" tests_*.py test_e2e_samples.py` → no matches.

**Confidence:** HIGH on the mechanism (verified UNIQUE column, absence of any seeding step, no error handling anywhere on the chain, read-path write confirmed through `DictStorage` → `share.py:361`). MEDIUM on how often the *race* actually fires in a given deployment — the window is widest on a fresh install and reopens whenever the `xray.hosts` storage is invalidated while the `inbounds` table is still missing a tag.

---

## FINDING 2 — `update_user` commits the entire session **mid-function** (up to four times), making it non-atomic and rolling the `edit_at` audit marker back while the substantive change persists

**File / lines:** `/home/me/Documents/projects/Marzban/app/db/crud.py:481-590`, specifically the staging at `:494-518` and `:520-534` ahead of commits that can fire at `:535`, `:539`, `:553`, `:560` and `:516-518`. Commit sites are out of range but are the root cause:
- `delete_notification_reminder` — `/home/me/Documents/projects/Marzban/app/db/crud.py:1634-1644` → `db.delete(dbreminder); db.commit()` (called at crud.py:539 and :560).
- `get_notification_reminder` — `/home/me/Documents/projects/Marzban/app/db/crud.py:1565-1602`, expired-reminder branch `:1598-1600` → `db.delete(reminder); db.commit()` (called at crud.py:535 and :553). Note this one fires from a *read* helper, so the first commit can land even when no reminder is being deleted.
- `get_or_create_inbound` — crud.py:84 / :66 (reached at crud.py:516-518, inside a list comprehension inside a loop).

**Reachability:** `PUT /api/user/{username}` (`/home/me/Documents/projects/Marzban/app/routers/user.py:147`), `POST /api/user/{username}/revoke_sub` (`:234` → `revoke_user_sub` at crud.py:683), telegram bot edit (`/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:702`, `:957`).

**Mechanics:** with `expire_on_commit=True` and `autoflush=False`, the `db.commit()` reached at crud.py:535/539 durably flushes **everything staged so far** — the proxy `settings` overwrite (`:502`), newly appended proxies (`:505`), `db.delete(proxy)` for removed proxy types (`:509`), the `excluded_inbounds` secondary-table rewrite (`:516-518`), plus `dbuser.status` (`:521/:528/:542`) and `dbuser.data_limit` (`:524`) — and then **expires every instance in the session**. Execution continues to `:544-586` and commits again at `:588`.

**Concrete impact:**
1. **Non-atomic user edit.** Any exception in crud.py:544-586 leaves the proxy/inbound/status/`data_limit` half **durably committed** while `expire`, `note`, `data_limit_reset_strategy`, `on_hold_timeout`, `on_hold_expire_duration`, `next_plan` — and critically `dbuser.edit_at = utcnow()` (crud.py:586) — are rolled back with the 500. The dashboard's "last modified" marker then *contradicts* the persisted row, and the operator's retry re-applies only the lost half.
2. **`revoke_user_sub` half-revokes.** `dbuser.sub_revoked_at = utcnow()` (crud.py:677) is committed by the `:535`/`:539` commit; if the tail then raises, the subscription is already dead (404 at `/home/me/Documents/projects/Marzban/app/dependencies.py:83-84`) but the proxy settings were never applied and the caller got a 500.
3. **Per-tag transaction boundary inside `update_user`.** `PUT /api/user` introducing a brand-new inbound tag hits `get_or_create_inbound` at crud.py:517, which commits **once per tag** while the proxy mutations are still staged.
4. **Extra round-trips.** After the commit expires the identity map, every subsequent attribute touch in `:544-586` re-issues a `SELECT` — a user with many proxies/inbounds costs N extra queries per `PUT /api/user` on a session that also holds the admin and notification-reminder rows.

**Test coverage:** `delete_notification_reminder` has no test anywhere; `grep -rn "delete_notification_reminder" tests_*.py` → no matches, and it is called only from `update_user`.

**Confidence:** HIGH on the mechanism (verified `expire_on_commit` default, `autoflush=False`, and the four exact commit call sites inside the function body). MEDIUM on blast radius — I could not construct a deterministic exception inside `:544-586` on the current schema (G71 removed the `next_plan.data_limit` NOT NULL case), so the partial write is a real but failure-dependent outcome rather than a single-input repro.

---

## Explicitly examined and REJECTED (no findings)

| Item | Lines | Why rejected |
|---|---|---|
| Identity-map staleness after bulk DML | `crud.py:750-769`, `:772-802` | Both use `synchronize_session=False`, but `expire_on_commit=True` (`app/db/base.py:25`) expires every instance on the trailing `db.commit()`, and the only callers — `/home/me/Documents/projects/Marzban/app/routers/admin.py:156-183` — hold **no `User` objects** (only a persistent `Admin` whose `users` collection is never loaded). The two-query ordering in `activate_all_disabled_users` (on_hold UPDATE runs before the active UPDATE) is correct because `Query.update` re-evaluates its WHERE against the DB at execute time. |
| Partially loaded ORM object used by a direct caller | `crud.py:805-849` | `autodelete_expired_users` joinedloads **only** `User.admin` (`:836`) and returns the objects *after* `remove_users` deletes+commits them, so they are detached. Verified both callers touch only loaded attributes: `/home/me/Documents/projects/Marzban/app/jobs/remove_expired_users.py:16-21` (`user.username`, `user.admin`) and `/home/me/Documents/projects/Marzban/app/xray/operations.py:189-190` (`dbuser.id`, `dbuser.username` only). Same for `/home/me/Documents/projects/Marzban/app/routers/user.py:461-473` (objects come from `get_users`, which eager-loads `admin` + `next_plan`). No `DetachedInstanceError`. |
| `remove_user` returns a detached object | `crud.py:451-464` | Deleted instances are expunged without being expired on commit, so `routers/user.py:183-191` reads `dbuser.username` / `dbuser.admin` (joinedloaded) safely, including in the post-response `BackgroundTask`. |
| `update_user`'s `if modify.inbounds:` gate vs. the `modify.excluded_inbounds` loop | `crud.py:510-518` | `UserModify.excluded_inbounds` is a property whose keys are a **subset of** `self.inbounds` keys (`/home/me/Documents/projects/Marzban/app/models/user.py:260-269`), so the guard is equivalent — no silent drop. |
| `next_plan` reassignment orphaning the old row | `crud.py:576-582` | `User.next_plan` carries `cascade="all, delete-orphan"` (`/home/me/Documents/projects/Marzban/app/db/models.py:109-111`), so the old `NextPlan` is deleted, not orphaned. (Row-identity churn on `revoke_sub` is in the excluded next-plan family anyway.) |
| `autodelete_expired_users` NULL `last_status_change` → `TypeError` killing the 6-hourly job | `crud.py:843` | `coalesce(User.auto_delete_in_days, USERS_AUTODELETE_DAYS)` with `USERS_AUTODELETE_DAYS` defaulting to **-1** (`/home/me/Documents/projects/Marzban/config.py:94`) plus the `auto_delete >= 0` filter (`:833`) excludes NULLs in SQL; the column is backfilled for pre-existing rows by migration `/home/me/Documents/projects/Marzban/app/db/migrations/versions/07f9bbb3db4e_user_last_status_change.py:33-40` and has an ORM `default=utcnow` (`app/db/models.py:107`). |
| `get_user_usages` `KeyError: pass` dropping usage | `crud.py:369-373` | A `node_id` can only dangle if the node was deleted, and `Node.user_usages` has `cascade="all, delete-orphan"` (`app/db/models.py:325-327`) with `remove_node` doing `db.delete` + commit. The guard is defensive only. |
| `get_users` falsy-zero `offset`/`limit` | `crud.py:325-328` | `limit=0` returning all rows is already **locked as intended** by `tests_user_crud.py:153` (`test_get_users_pagination`) and recorded at `.brain/verbatim-goals.md:347` ("pagination limit=0 noop"). |
| `update_hosts` collection replacement orphaning old hosts | `crud.py:190-191` | `delete-orphan` cascade at `app/db/models.py:227-229`; already ruled at `.brain/verbatim-goals.md:810`. Also inside the excluded host-updates family. |
| Orphan `user_usage_logs` rows on user delete | `crud.py:467-478`, `:710-747` | Excluded by instruction (report-pool item), and `.brain/verbatim-goals.md:84-88`. |
| `reset_user_data_usage` / `reset_user_by_next` / `reset_all_users_data_usage` | `crud.py:593-747` | Excluded by instruction (user reset/status/next-plan family; goals G45, G50, G69, G70, G71). |

---

**Summary:** 2 findings in scope. Finding 1 (crud.py:52-87, 90-102, 410-415, 516-518) is the more severe: an unguarded check-then-insert against a UNIQUE column, reached from the subscription **GET** path, producing 500s, a wrong 409, a silently truncated host cache, and split-commit hostless inbounds — with zero test coverage. Finding 2 (crud.py:481-590) is a transaction-boundary violation: `update_user` commits the whole session up to four times mid-function via helpers that were never transaction-neutral, so a failure in its tail leaves a half-applied user edit whose `edit_at` audit marker rolled back.
