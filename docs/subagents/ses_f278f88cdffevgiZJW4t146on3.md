# Subagent report `ses_f278f88cdffevgiZJW4t146on3`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27a64526ffebXEB42vKafGLQS`
- title: Audit review job paths (@explore subagent)
- started: 2026-09-25T12:00:44Z
- messages: 23
- tokens in/out/reasoning: 45547/7042/20857

---

I have a complete picture. Here are the results.

## Scope confirmed

Read: `app/jobs/review_users.py` (170 lines), `app/utils/report.py`, the six relevant `app/db/crud.py` functions, `app/xray/operations.py`, `app/utils/concurrency.py`, `app/xray/config.py`, plus `app/db/__init__.py`, `app/models/user.py`, `app/db/models.py`, `app/utils/helpers.py`, `app/utils/notification.py`, `app/utils/jwt.py`, `config.py`, and the 5 review test files.

---

# A. Confirmed findings

### F1 — `expire == 0` makes a user permanently exempt from expiry (High)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:85`
```python
expired = user.expire and user.expire <= now_ts
```

Truthiness test, but `0` is *not* the "no expiry" sentinel for `expire` — `None` is. Write-path proof that a raw `0` reaches the column:

| writer | normalization |
|---|---|
| `crud.py:429` `expire=(user.expire or None)` | `0` → `None` ✅ |
| `crud.py:545` `dbuser.expire = modify.expire or None` | `0` → `None` ✅ |
| `crud.py:948` `expire = int(utcnow().timestamp()) + ...` | always positive ✅ |
| **`/home/me/Documents/projects/Marzban/app/db/crud.py:654`** `dbuser.expire = dbuser.next_plan.expire` | **none** ❌ |

`NextPlanModel.expire: Optional[int] = None` at `/home/me/Documents/projects/Marzban/app/models/user.py:59` has **no `ge=0` bound** (unlike the sibling `data_limit: int = Field(ge=0)` at `:58`), so `next_plan.expire = 0` passes API validation (stored raw at `crud.py:438` and `crud.py:579`).

Execution: admin attaches `next_plan={"data_limit": N, "expire": 0}` → plan fires → `reset_user_by_next` commits `dbuser.expire = 0` + `status = active` (`crud.py:647`, `:654`, `:661`) → `review_users.py:85` evaluates `0 and 0 <= now_ts` → `0` (falsy) → `expired` is `False` every cycle, forever. The user has an expiry of 1970-01-01 and proxies indefinitely. `tests_review_fire_on_either_sequential.py:79` already uses `expire=0` for a `NextPlan`, but mocks `reset_user_by_next` (`:145`), so the persisted `0` is never observed.

### F2 — Xray removal is fire-and-forget; failures are unrecoverable and silent (High)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:113` → `xray.operations.remove_user(user)` → `/home/me/Documents/projects/Marzban/app/xray/operations.py:189-196` → `_remove_user_from_inbound` at `operations.py:135-140`, decorated `@threaded_function` (`/home/me/Documents/projects/Marzban/app/utils/concurrency.py:7-11`):

```python
def wrapper(*args, **kwargs):
    thread = Thread(target=func, args=args, daemon=True, kwargs=kwargs)
    thread.start()          # returns None immediately; handle discarded
```

`operations.py:139` catches only `(EmailNotFoundError, ConnectionError)`. Any other failure from `api.remove_inbound_user(..., timeout=30)` (`operations.py:138`) — xray-api `APIError`, `requests` ReadTimeout, decode errors — escapes the thread, hits `threading.excepthook` → stderr only, never reaches `logger`, is never retried, and `review()` cannot observe it (the wrapper returns `None`).

`review_users.py:114` then commits `limited`/`expired` unconditionally. Result: DB says limited, Xray still holds the client in every inbound → **the user keeps proxying**. The only repair is a core/node restart, which rebuilds from `include_db_users()` filtering `User.status.in_([active, on_hold])` at `/home/me/Documents/projects/Marzban/app/xray/config.py:405`. `review()` has no such reconciliation pass.

### F3 — Xray removal precedes the status commit, so a commit failure yields the inverse divergence (High)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:113-114`:
```python
xray.operations.remove_user(user)   # async, thread already spawned
update_user_status(db, user, status)  # db.commit() at crud.py:913, db.refresh() at crud.py:914
```

If `update_user_status` raises — `db.commit()` `OperationalError`, or `db.refresh()` raising when the row was concurrently deleted — the user is **already stripped from Xray** but is still `active` in the DB. On the next pass they are `active`, so `limited`/`expired` are both `False` and control reaches the `else` at `review_users.py:108`, which never re-adds to Xray. A paying user is cut off while the panel shows `active`; only a node restart repairs it. F2 and F3 are the same ordering bug in opposite directions.

### F4 — No exception isolation anywhere in `review()`; one bad user aborts the whole cycle including the on-hold pass (High)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:79-161` contains no `try`/`except`. The single `with GetDB() as db:` at `:82` encloses **both** the active/limited loop (`:83-123`) **and** the on-hold loop (`:125-161`).

Throw sites on the hot path:
- `review_users.py:110` → `report.data_usage_percent_reached` (`/home/me/Documents/projects/Marzban/app/utils/report.py:269-277`) → `create_notification_reminder` → **`db.commit()`** at `/home/me/Documents/projects/Marzban/app/db/crud.py:1560`. `SQLITE_BUSY` is live here: `record_user_usages` writes every 10s (`config.py:146`), `reset_user_data_usage` hourly, plus all API routers, on independent sessions.
- `review_users.py:43` / `:61` → `UserResponse.model_validate(user)` → `validate_subscription_url` (`/home/me/Documents/projects/Marzban/app/models/user.py:332-338`, `mode="after"`, always fires since `subscription_url` defaults to `""` at `:314`) → `create_subscription_token` → `get_secret_key()` → a **nested second `GetDB()`** at `/home/me/Documents/projects/Marzban/app/utils/jwt.py:18`, opened while the review session holds a write lock.

Consequence: an exception at `:110` skips every remaining user in the list *and* the entire on-hold activation pass at `:125`. Because the failing user is deterministic, the abort is deterministic — the job fails at the same user every 10s, permanently, leaving every user after it in query order unreviewed. Note the partial-commit nuance: `GetDB.__exit__` (`/home/me/Documents/projects/Marzban/app/db/__init__.py:14-18`) rolls back **only** for `SQLAlchemyError`; a `TypeError` or pydantic `ValidationError` skips the rollback and just closes. Either way prior users' `db.commit()` calls already landed — the cycle is silently half-applied.

### F5 — `next_plan` reset has a non-atomic remove-then-add inside a fire-and-forget thread (High)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:72` calls `xray.operations.update_user(user)` **after** `crud.reset_user_by_next` has already committed the new `data_limit`/`expire` and `status = active` (`crud.py:647`, `:649-656`, `:661`). `update_user` → `_alter_inbound_user` (`operations.py:143-152`), also `@threaded_function`, performs:

```python
try: api.remove_inbound_user(...)   # operations.py:146
except (EmailNotFoundError, ConnectionError): pass
try: api.add_inbound_user(...)      # operations.py:150
except (EmailExistsError, ConnectionError): pass
```

Two separate `try` blocks, same swallow list, same discarded handle. If `:146` succeeds and `:150` raises anything else, the user is left with **no account in any inbound** while the DB shows `active` on a freshly purchased plan. The failed half is never re-run — `reset_user_by_next` has already consumed `next_plan` (`crud.py:657-658`), so the trigger condition is gone. Same non-recovering fire-and-forget class as F2, with the blast radius of a user who just paid.

### F6 — `break` shadows the non-selected thresholds; reminders are lost when ≥2 thresholds are crossed in one pass (Medium)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:35-48` (usage) and `:53-66` (days) both `break` on the first match, outside the `if not reminder` guard:

- `:35` `sorted(NOTIFY_REACHED_USAGE_PERCENT, reverse=True)` + `:48 break` → only the **highest** crossed percent is ever evaluated. With `NOTIFY_REACHED_USAGE_PERCENT=50,80`, a user at 90% records only `threshold=80`; the 50% webhook is never sent and no dedup row is ever written for it.
- `:53` `sorted(NOTIFY_DAYS_LEFT)` (ASC) + `:66 break` → only the **smallest** `days_left >= expire_days` is evaluated. With `NOTIFY_DAYS_LEFT=1,3`, a user first observed at ≤1 day records only `threshold=1`; the 3-day warning never fires.

Sharpest concrete instance, combining the else-branch reachability: `review_users.py:84` sets `limited = True`, so `:104 if limited:` wins and `:108`'s `else` (the only caller of `add_notification_reminders`) is never reached. A user whose `used_traffic` moves from below the threshold to `>= data_limit` across a single 10s cycle (`config.py:147` review interval, `config.py:146` usage interval) gets **zero** usage reminders — the 80%-warning webhook, the entire purpose of the setting, is never delivered. `tests_review_users.py:361-376` and `:390-410` lock the single-crossing behavior but only ever cross one threshold, so the multi-crossing loss is untested.

### F7 — `notify()` is enqueued before the dedup row commits, so a commit failure re-notifies every cycle (Medium)

`/home/me/Documents/projects/Marzban/app/utils/report.py:266-277` (and identically `:289-296`):
```python
notify(ReachedUsagePercent(...))          # report.py:266 — deque.append, notification.py:109-111
create_notification_reminder(db, ...)     # report.py:269 → crud.py:1560 db.commit()
```

`notify` is an in-memory enqueue drained by `send_notifications`; there is no transactional coupling to the dedup row. If the commit at `crud.py:1560` raises, the webhook is already queued, no dedup row exists, and F4 aborts the cycle so nothing is ever written. Every subsequent 10s pass re-enqueues the same `reached_usage_percent` / `reached_days_left` notification → unbounded duplicate delivery until the DB fault clears. Ordering is inverted: the dedup row should commit before the enqueue.

### F8 — `start_user_expire` raises `TypeError` on a NULL `on_hold_expire_duration`, killing the on-hold pass (Medium, legacy-row conditional)

`/home/me/Documents/projects/Marzban/app/db/crud.py:947`:
```python
expire = int(utcnow().timestamp()) + dbuser.on_hold_expire_duration
```
`on_hold_expire_duration` is `nullable=True, default=None` (`/home/me/Documents/projects/Marzban/app/db/models.py:98`). Reached from `review_users.py:152`.

Reachable for rows predating migration `/home/me/Documents/projects/Marzban/app/db/migrations/versions/e56f1c781e46_fix_on_hold.py:20`, which added the column nullable with no default. All current write paths guard it: `activate_all_disabled_users` filters `on_hold_expire_duration.isnot(None)` (`crud.py:785`), and the API validators reject `0`/`None` for on-hold (`/home/me/Documents/projects/Marzban/app/models/user.py:220-222`, `:298-300`).

Impact: the `TypeError` is **not** a `SQLAlchemyError`, so `GetDB.__exit__` (`app/db/__init__.py:15`) skips the rollback entirely, and per F4 it escapes `review()` and aborts every later on-hold user in the pass.

### F9 — The `now` parameter is dead; reminder expiry math uses a live clock against a snapshotted one (Low)

`/home/me/Documents/projects/Marzban/app/jobs/review_users.py:30` declares `now` and `:110` passes `review()`'s snapshot, but the body (`:29-66`) never references it. `review_users.py:85` compares `expire` against the snapshot `now_ts` (`:81`), while `review_users.py:51` calls `calculate_expiration_days`, which ignores it and reads `dt.now(timezone.utc)` internally (`/home/me/Documents/projects/Marzban/app/utils/helpers.py:11`).

The sub-second divergence makes the practical impact negligible, but it is a confirmed dead parameter and a confirmed frame inconsistency between the expiry *test* and the expiry *report* inside the same function.

---

# B. Candidates rejected — marked

| # | Candidate | Verdict |
|---|---|---|
| R1 | on-hold → active (`:151-152`) never calls `xray.operations.add_user`/`update_user`, so the user stays unprovisioned | **Rejected — covered by the code.** `include_db_users()` includes `UserStatus.on_hold` (`/home/me/Documents/projects/Marzban/app/xray/config.py:405`), and the `User.inbounds` property (`/home/me/Documents/projects/Marzban/app/db/models.py:143-153`) is status-blind, so on-hold users are already provisioned by the live `update_user` path. No add is needed. |
| R2 | Redundant nested `if user.next_plan is not None:` at `:88` | **Rejected — no behavior difference.** Outer guard at `:87` is identical. Explicitly documented as a deviation at `/home/me/Documents/projects/Marzban/tests_review_users.py:59-60`. |
| R3 | `crud.py:649` can write `data_limit = 0` (from `NextPlanModel.data_limit: ge=0`, `user.py:58`), and `0` is falsy so `review_users.py:84` never limits them | **Rejected as a quota bypass; downgraded to a consistency nit.** `crud.py:429` and `crud.py:524` both normalize `0` → `None` (`or None`), establishing that `data_limit == 0` means *unlimited* in this codebase. So the falsy read at `:84` and `:32` is semantically correct. The only real issue is that `reset_user_by_next` stores `0` where every other writer stores `None`. Note the contrast with F1: for `expire`, `0` is **not** the no-expiry sentinel, which is what makes F1 a real bypass. |
| R4 | `now: datetime = datetime.now(timezone.utc)` (`:30`) is a default evaluated once at import time | **Rejected — unreachable.** `review()` always passes `now` explicitly at `:110`; no caller uses the default. Folded into F9. |
| R5 | Unbounded thread fan-out: `remove_user` (`operations.py:192-196`) spawns one thread per inbound per connected node, × every user in the un-limited `get_users` scan (`crud.py:259-333`), every 10s, with 30s per-call timeouts and no join | **Rejected as out of focus.** Real production hazard, but it is a resource/throughput issue, not a correctness failure, and it is not what the fire-and-forget *failure* semantics in F2/F3/F5 turn on. |
| R6 | A user put on hold with `on_hold_timeout = NULL` never auto-activates | **Rejected — intended.** `activate_all_disabled_users` deliberately creates on-hold users without a timeout (`crud.py:781-788` filters only `on_hold_expire_duration.isnot(None)`), and `on_hold_expire_duration` is the post-activation subscription duration, not a hold deadline. "Wait until they connect" is the documented design. |
| R7 | Reminders are never evaluated for limited or expired users (the `else` at `review_users.py:108` is unreachable for them) | **Rejected — excluded by your instruction** (days-left gate), and already test-locked at `/home/me/Documents/projects/Marzban/tests_review_users.py:484-497`. Cited inside F6 only as the reachability constraint that makes it severe. |
| R8 | `limited`→`expired` takes an extra 10s cycle because of the short-circuit at `review_users.py:97-102` | **Rejected — excluded by your instruction** (sequential review transition), and explicitly test-locked at `/home/me/Documents/projects/Marzban/tests_review_fire_on_either_sequential.py` `scenario_a`/`scenario_e`. |
| R9 | `datetime.timestamp(user.edit_at.replace(tzinfo=timezone.utc))` at `review_users.py:127-143` | **Rejected — excluded by your instruction** (host/on-hold timezone), and covered by `/home/me/Documents/projects/Marzban/tests_review_users_tz.py` across `Asia/Tehran`, `UTC`, `Etc/GMT+5`. |
| R10 | `UserResponse.model_validate` runs `generate_v2ray_links` + `create_subscription_token` for every user at `review_users.py:43, 61, 75, 119, 157` | **Rejected as out of focus.** Real per-user cost in the hot loop, but performance, not correctness. The *correctness* half (the nested `GetDB()` at `jwt.py:18`) is reported inside F4. |

---

## Coverage map of the existing tests

- `tests_review_users.py` — locks single-crossing threshold selection (`:361-410`), the limited/expired transitions, the WEBHOOK gate, and the on-hold branches. **No test** covers a multi-threshold jump (F6), a raising report/DB seam (F4/F7), or real Xray behavior (F2/F3/F5 — `xray` is a `SimpleNamespace` of `MagicMock`s at `:132-135`).
- `tests_review_users_tz.py` — covers the on-hold timezone frame (excluded).
- `tests_review_fire_on_either_sequential.py` — covers cross-pass limited→expired `next_plan` firing (excluded); mocks `reset_user_by_next` (`:145`), which is exactly why F1's persisted `expire = 0` is invisible.
- `tests_days_left_notification_gate.py` — covers the `NOTIFY_IF_DAYS_LEFT_REACHED` flag gate (excluded).
- `tests_expired_users_contract.py` — covers the `/api/users/expired` route contract and `remove_user` call counts; its `remove_user` is a synchronous lambda (`:67`), so it never exercises the threaded swallow in F2.

**Highest-value next step:** F1 and F4 are the two with the widest blast radius — F1 is a permanent per-user expiry-enforcement bypass from a single un-normalized assignment, and F4 silently degrades the entire job to "process users before the first bad one, forever." F2/F3/F5 share one root cause: Xray writes are detached threads whose failures are structurally unobservable, so DB and Xray can diverge in either direction with no repair path short of a node restart.
