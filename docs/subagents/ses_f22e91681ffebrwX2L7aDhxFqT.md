# Subagent report `ses_f22e91681ffebrwX2L7aDhxFqT`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22e9c416ffecOOtryUEB88PXA`
- title: Hunt swallowed exceptions core runtime (@explore subagent)
- started: 2026-09-26T09:41:01Z
- messages: 39
- tokens in/out/reasoning: 98060/10512/20046

---

Repo untouched by me (those `M` entries are pre-existing uncommitted work). All probes live in `/tmp/codeg-acp/487264-a847736f/probe/`.

---

# Ranked findings

## 1. DB marks user `limited`/`expired` while xray keeps serving them — permanently, silently
**Classes 1 + 2.** The `try/except` that was supposed to catch this can never fire.

`app/jobs/review_users.py:186-193`
```python
            try:
                xray.operations.remove_user(user)
            except Exception as e:
                # One unreachable xray must not abort the pass: the status write
                # below is the source of truth and xray is reconciled from the
                # DB on the next connect/restart.
                logger.error(f'Failed to remove "{user.username}" from xray: {e}')
            update_user_status(db, user, status)
```

`app/xray/operations.py:144-149`
```python
@threaded_function
def _remove_user_from_inbound(api: XRayAPI, inbound_tag: str, email: str):
    try:
        api.remove_inbound_user(tag=inbound_tag, email=email, timeout=30)
    except (xray.exc.EmailNotFoundError, xray.exc.ConnectionError):
        pass
```

`app/utils/concurrency.py:7-11`
```python
def threaded_function(func):
    def wrapper(*args, **kwargs):
        thread = Thread(target=func, args=args, daemon=True, kwargs=kwargs)
        thread.start()
    return wrapper
```

**Call path:** `scheduler` → `review()` (`review_users.py:155`) → over-quota user → `xray.operations.remove_user` (`operations.py:216`) → `_remove_user_from_inbound(xray.api, ...)` (`operations.py:220`) → spawned daemon thread.

`@threaded_function` is fire-and-forget. A transport failure (`grpc.RpcError`, `TimeoutError`, anything outside the two caught types) dies in the daemon thread and is only printed by `threading.excepthook` to stderr. **Proven** (`/tmp/.../probe/threaded_fn.py`): `remove_user()` returned normally while the real removal raised `grpc.RpcError` in `Thread-1`.

**No retry exists.** `review_users.py:170-175` skips any user already `limited`, and `app/jobs/review_users.py:187` is the *only* `remove_user` call for limit/expire. The comment's claim "xray is reconciled from the DB on the next connect/restart" is false — no such path exists in `review()` or `core_health_check()`.

**Symptom:** user blows their quota → dashboard flips to `limited`, admin believes they're cut off → the proxy is **still installed in xray and keeps working indefinitely**. The only evidence is a stderr line the log pipeline never sees; the `logger.error` at line 192 is dead code for exactly the failures it was written for.

---

## 2. Auto-deleted users keep live credentials forever, with no DB record to revoke them
**Classes 1 + 2.** DB commit strictly precedes the unguarded xray call.

`app/jobs/remove_expired_users.py:13-21`
```python
    with GetDB() as db:
        deleted_users = crud.autodelete_expired_users(db, USER_AUTODELETE_INCLUDE_LIMITED_ACCOUNTS)

        for user in deleted_users:
            xray.operations.remove_user(dbuser=user)
            report.user_deleted(user.username, SYSTEM_ADMIN,
                                user_admin=Admin.model_validate(user.admin) if user.admin else None
                                )
            logger.log(logging.INFO, "Expired user %s deleted." % user.username)
```

`app/db/crud.py:475-477` (inside `autodelete_expired_users` → `remove_users`)
```python
    for dbuser in dbusers:
        db.delete(dbuser)
    db.commit()
```

**Call path:** `scheduler` (every 6h) → `remove_expired_users()` → `crud.autodelete_expired_users` deletes + **commits** → then `xray.operations.remove_user` for each.

The removal goes through the same `@threaded_function` swallow as #1, so it silently no-ops on any xray hiccup — and this time the DB row is already gone.

**Symptom:** an expired/auto-deleted user's VLESS/Proxy credentials **remain installed in xray on the main core and every node, working indefinitely** — free, permanent, untracked access. Because the DB row is deleted, there is no username/id left to revoke, no dashboard entry, and no job that will ever retry. Re-running autodelete finds nothing. The `logger.log(INFO, "Expired user %s deleted.")` prints a success message for a user that is still live on the wire.

---

## 3. Closed + cross-thread SQLAlchemy Session handed to a `BackgroundTask`; client already got 200
**Class 3 (use-after-close *and* across-thread), proven both properties.**

`app/routers/node.py:67-68`
```python
    bg.add_task(xray.operations.connect_node, node_id=dbnode.id)
    bg.add_task(add_host_if_needed, new_node, db)
```

`app/routers/node.py:30-39` (the task body)
```python
def add_host_if_needed(new_node: NodeCreate, db: Session):
    """Add a host if specified in the new node settings."""
    if new_node.add_as_new_host:
        host = ProxyHost(...)
        for inbound_tag in xray.config.inbounds_by_tag:
            crud.add_host(db, inbound_tag, host)
        xray.hosts.update()
```

`app/db/__init__.py:14-23`
```python
    def __exit__(self, exc_type, exc_value, traceback):
        if isinstance(exc_value, SQLAlchemyError):
            self.db.rollback()  # rollback on exception

        self.db.close()


def get_db():  # Dependency
    with GetDB() as db:
        yield db
```

**Call path:** `POST /api/node` with `add_as_new_host=true` → `add_node()` (`node.py:52`) → `crud.create_node` commits the node row → `bg.add_task(add_host_if_needed, new_node, db)` → response serialized → `GetDB.__exit__` calls `db.close()` → **then** the background task runs `crud.add_host` → `db.commit()` / `db.refresh()` on the dead session.

**Proven** (`/tmp/.../probe/bg_session3.py`): `>>> Session.close()` fires in the endpoint thread *before* `BG TASK START`. (`/tmp/.../probe/bg_thread2.py`): **8/8 concurrent requests** created the session on thread A and used it on thread B — `Session` is not thread-safe. SQLAlchemy silently begins a fresh transaction after `close()`, so nothing raises.

**Proven symptom** (`/tmp/.../probe/bg_fail.py`): with `IntegrityError` raised inside the task, the admin still receives **`HTTP 200 {'node': 'created-ok'}`.**

**User-visible:** the node is created, connected to xray, and shown as `connected` in the dashboard, but **no inbound host was ever bound**. Every client using that node's address is rejected by the inbound. The admin got a success response and there is no log line anywhere.

---

## 4. One-way trap: a failed quota reset can never be retried
**Class 2.** Same root cause as #1, but the state change makes it unrecoverable.

`app/jobs/reset_user_data_usage.py:35-40`
```python
            was_limited = user.status == UserStatus.limited

            crud.reset_user_data_usage(db, user)
            # make user active if limited on usage reset
            if was_limited:
                xray.operations.add_user(user)
```

`app/db/crud.py:606-609` (inside `crud.reset_user_data_usage`, which commits at line 616)
```python
    dbuser.used_traffic = 0
    dbuser.node_usages.clear()
    if dbuser.status not in (UserStatus.expired, UserStatus.disabled):
        dbuser.status = UserStatus.active.value
```

**Call path:** hourly `reset_user_data_usage()` → over-quota user with a `day`/`week`/`month` reset strategy → `crud.reset_user_data_usage` sets `status = active` **and commits** → `xray.operations.add_user(user)` silently no-ops via `@threaded_function`.

**Symptom:** user was `limited` (removed from xray). The reset sets them `active` with 0 bytes used, so the dashboard shows a healthy user with full quota — but they were never re-added to any inbound, so **they cannot connect at all**. And because `crud.reset_user_data_usage` already flipped the status, `was_limited` is `False` on every subsequent pass: `xray.operations.add_user` is **never called again**. `review()` won't fix it either (it only acts on over-limit/expired). Permanently bricked account with a green dashboard.

---

## 5. `send_at` / `enqueued_at` frozen at import time on every notification
**Class 4, proven.**

`app/utils/notification.py:31-32`
```python
    enqueued_at: float = dt.now(timezone.utc).timestamp()
    send_at: float = dt.now(timezone.utc).timestamp()
```

These are plain calls in the class body, evaluated **once** when the module is imported, then stored as a Pydantic default.

**Proven** (`/tmp/.../probe/notif_defaults.py`): two notifications created 1.2s apart carry an identical `enqueued_at` (`1790415874.979305`), and the class default is still the process-start value.

**Call path:** any `report.*` (`app/utils/report.py:53`, `:106`, `:144`, …) → `notify()` (`notification.py:109`) → every `UserNotification` inherits the frozen timestamp.

**Symptom:** every webhook payload ever emitted reports the process start time as `enqueued_at`, so downstream consumers cannot compute delivery latency or correlate events, and all notifications look simultaneous. `send_at` is likewise the process start, so the retry gate at `app/jobs/send_notifications.py:80` (`notification.send_at > _utcnow().timestamp()`) is never meaningful for a fresh notification — it only becomes real after line 117 explicitly overwrites it on a failed retry.

---

## Also confirmed (lower rank, but concrete)

- **`app/xray/node.py:484`** — `if logs:` in a `finally`, where `logs` is bound inside the `try` at line 472. If the rpyc node dies mid-handshake, `fetch_logs` raises and the `finally` raises `UnboundLocalError: cannot access local variable 'logs'`, **fully masking the real cause** (proven: chained-cause list is empty). Reached from `app/routers/node.py:118` `with node.get_logs() as logs:` → the websocket handler dies with a confusing error instead of a clean close, and the node-lost reason is lost.
- **`app/xray/node.py:236-249`** — `_bg_fetch_logs` never closes `ws` on the `break` path and does `except Exception: pass` twice. A permanently broken log stream spins silently every 2s with zero log output; the dashboard log panel just shows an empty box. `ws` also leaks a socket per reconnect cycle.
- **`app/utils/helpers.py:11`** — `dt.fromtimestamp(expire, tz=timezone.utc)` is unguarded, and `expire` is an unbounded `Optional[int]` (`app/models/user.py:59`, persisted unchecked at `app/db/crud.py:543`). Proven: `expire=-100000000000` → `ValueError: year -1199 is out of range`, raised from `app/jobs/review_users.py:53` *inside the per-user loop*, which aborts the entire `review()` pass. Every subsequent user in the iteration stops being expired/limited/notified, and it re-aborts every cycle. Two admin API calls are enough to wedge the review job permanently. Note the sibling `app/utils/report.py:272-274` *does* guard the same value with `if expire` — the guard is inconsistent.
- **`app/xray/operations.py:192-196` and `237-241`** — same `try/except KeyError: pass` then `**proxy_settings` shape as finding 5's neighbour: on `KeyError`, `proxy_settings` is unbound and line 196 raises `UnboundLocalError` *after* the except block. In `app/routers/user.py:237` (`bg.add_task(xray.operations.update_user, ...)`) and `:345` (`bg.add_task(xray.operations.add_user, ...)`) this fires **after** the 200 response: subscription revoked / plan activated in the DB, xray never told, user keeps access.
- **`app/jobs/0_xray_core.py:48-51`** — `except Exception: traceback.print_exc()` swallows a failed main-core start and continues on to mark every node `connecting` and register the health check. `print_exc()` bypasses the app logger entirely (stderr, no level/logger name), so the root cause is invisible to log aggregation.
- **`app/routers/core.py:122-127`** — `xray.config = config` is assigned *before* `open(XRAY_JSON, "w")`. `open(...,"w")` truncates first, so a failed write leaves a 0-byte `xray_config.json` while the in-memory config is already swapped and `xray.core.restart()` at line 127 never runs. Next process start loads the corrupt file.
