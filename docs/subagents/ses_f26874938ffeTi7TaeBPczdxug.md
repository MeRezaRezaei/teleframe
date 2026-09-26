# Subagent report `ses_f26874938ffeTi7TaeBPczdxug`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract goal: data integrity (@general subagent)
- started: 2026-09-25T16:49:22Z
- messages: 57
- tokens in/out/reasoning: 67107/10348/19814

---

All verified. Here is the goal.

STATUS: goal
TITLE: Make `crud.update_user` atomic — a read-time reminder cleanup commits the half-applied user update, so a failed `PUT /api/user/{username}` still rewrites proxies and data limit on disk

FILES:
- `app/db/crud.py:1592-1603` (`get_notification_reminder` — `db.delete(reminder)` at :1599, `db.commit()` at :1600 inside a *read*)
- `app/db/crud.py:1642-1643` (`delete_notification_reminder` — `db.delete()` + `db.commit()`)
- `app/db/crud.py:535-539` and `app/db/crud.py:553-560` (both call sites inside `update_user`, before its single real `db.commit()` at `app/db/crud.py:588`)
- downstream raiser: `app/db/crud.py:551` → `app/utils/helpers.py:11`; unbounded input type at `app/models/user.py:67`; the missed field's consumer at `app/jobs/review_users.py:126-128`

DEFECT: `crud.update_user` builds its whole change set in one uncommitted unit and publishes it with the single `db.commit()` at `app/db/crud.py:588`. But it calls `get_notification_reminder` (:535, :553) — a *reader* that, when the matched reminder is already expired, does `db.delete(reminder); db.commit()` at `app/db/crud.py:1599-1600` — and `delete_notification_reminder` (:539, :560), which commits at `app/db/crud.py:1643`. So `update_user` contains hidden commits that autoflush and **durably persist a half-built update** (new proxy rows/settings, deleted proxies, rewritten `excluded_inbounds`, derived `status`, new `data_limit`) before the `expire` block, the note/reset-strategy/on_hold blocks, the `next_plan` handling and `dbuser.edit_at = utcnow()` (:586) have run. Verified: `update_user` commits **2** times on the happy path instead of 1. User-visible symptom: `PUT /api/user/{username}` returns HTTP 500 (an unhandled `ValueError` from `calculate_expiration_days` at `app/utils/helpers.py:11`, reachable with a type-legal unbounded `expire` per `app/models/user.py:67`) while the user's proxy credentials and data limit are **already replaced on disk** — the client is told the change was rejected, but it landed; and `edit_at` stayed `NULL`, which `app/jobs/review_users.py:126-128` uses as the on-hold activation base time. The same hidden commit also publishes a stale intermediate `status` to any concurrent reader in the gap.

PROOF: On real `crud` + real `Base.metadata.create_all`, first on `create_engine("sqlite://")`, then re-run on a **file-backed** SQLite so a second session cannot observe uncommitted state (the in-memory engine's shared connection gave a false positive and was discarded). Fixture: one user (`used_traffic=500`, `data_limit=1000`) with one `vless` proxy, one queued `NextPlan`, and one `data_usage` reminder at `threshold=80` whose `expires_at` is in the past. Call `crud.update_user(db, u, UserModify(proxies={"vless": {new uuid}}, data_limit=2000, expire=253402300800))`.

Unmodified source: raises `ValueError: year 10000 is out of range` (the 500), and yet a *fresh* session on a *fresh* connection reads `users.data_limit == 2000`, `proxies.settings` rewritten to the new UUID, `notification_reminders` emptied, `users.edit_at IS NULL` — **1 commit landed before the failure**. Commit-count instrumentation: 2 commits on the happy path today.

Dry-run of the fix (lookups/deletes with their `db.commit()` removed, call sites unchanged): same `ValueError`, and the DB is **completely untouched** — `data_limit` still `1000`, proxy settings unchanged, reminder still present, **0 commits**. Happy path is behaviour-identical: `(2 commits, [('active', 2000, edit_at set)], 0 reminders)` before vs `(1 commit, [('active', 2000, edit_at set)], 0 reminders)` after, for both an expired and a non-expired reminder.

FIX-SHAPE: `app/db/crud.py` only. Add one module-private helper `_take_notification_reminder(db, user_id, reminder_type, threshold)` that does the same lookup + `db.delete(...)` as `get_notification_reminder` but never commits, and use it at the two `update_user` sites in place of the `get_notification_reminder(...)` / `if reminder: delete_notification_reminder(...)` pair — so the cleanup is published by the single existing `db.commit()` at :588 and only by it. Net stored effect is unchanged (absent → no-op; present → deleted; expired → deleted), because `update_user` only ever deletes the reminder in both cases. Net: `update_user` goes from 2 commits to 1 and becomes all-or-nothing.

TEST: new `tests_update_user_atomicity.py` (house pattern of `tests_bulk_reset_cadence.py`: private in-memory SQLite, real `Base.metadata.create_all`, real crud; plus a `commit`-counting session wrapper).
- RED-1 `test_update_user_commits_exactly_once`: seed user + proxy + `threshold=80` data_usage reminder (expired and non-expired variants), call `crud.update_user` with `proxies` + `data_limit`; assert commits `== 1` — fails today with 2.
- RED-2 `test_failed_update_user_writes_nothing`: same fixture, `modify.expire = 253402300800`; wrap in `pytest.raises(ValueError)`; assert on a **fresh session/engine** that `data_limit` is still `1000`, `proxies.settings` is the pre-call UUID, the reminder row still exists, and `edit_at IS NULL` — fails today on all four.
- GREEN/non-regression: happy-path update still applies `data_limit == 2000`, still deletes the reminder, and still sets `edit_at`; and a user with **no** reminder row is byte-identical before/after.

NON-GOALS: not bounding or type-tightening `expire` on `UserModify` (`app/models/user.py:67`) — the out-of-range timestamp is only the cheapest deterministic downstream failure used to expose the atomicity break, and the `calculate_expiration_days` overflow is its own validation concern; not changing `get_notification_reminder` / `delete_notification_reminder` public behaviour for their other callers (`app/jobs/review_users.py:37,:55`, `app/jobs/send_notifications.py:123`); not touching the reminder-deletion *semantics*, `NOTIFY_REACHED_USAGE_PERCENT` ordering, or the `break` in the percent loop; not `Admin.users` ownership/cascade (parked by Goal 80), not `app/db/models.py` cascades, not migrations, not the other commit-per-crud-function convention elsewhere in `crud.py` (only the ones reached from inside `update_user`'s uncommitted unit).
