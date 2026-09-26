# Subagent report `ses_f2695e268ffeWlx0BBqXdt5RFk`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f49914ffeAb4jjeu4mNcmCb`
- title: Extract next goal: data integrity (@general subagent)
- started: 2026-09-25T16:33:25Z
- messages: 37
- tokens in/out/reasoning: 51712/5065/8426

---

Source restored byte-identical. Verified both arms.

STATUS: goal
TITLE: `User.usage_logs` has no `delete-orphan` cascade, so `reset_all_users_data_usage`/`remove_user` NULL `user_id` on reset-history rows instead of deleting them — the `user_usage_logs` table fills with unowned dead rows that nothing ever reclaims.

FILES: app/db/models.py:86-88, app/db/crud.py:732, app/db/crud.py:462, app/db/models.py:53, app/db/models.py:199-206

DEFECT: `app/db/models.py:86-88` declares `usage_logs = relationship("UserUsageResetLogs", back_populates="user")` with **no cascade**, unlike every sibling collection on `User` — `proxies` (:71), `node_usages` (:74-76), `notification_reminders` (:77-79) and `next_plan` (:109-111) all carry `cascade="all, delete-orphan"`. Consequently `dbuser.usage_logs.clear()` at `app/db/crud.py:732` is a *de-associate*, not a delete: SQLAlchemy emits `UPDATE user_usage_logs SET user_id = NULL WHERE user_id = ?`. Because `UserUsageResetLogs.user_id` is nullable (`app/db/models.py:203`, and the migration `d02dcfbf1517` creates it `nullable=True` with no `ON DELETE`), the write commits cleanly and silently. User-visible symptom: after `POST /api/users/reset` (and every subsequent one) the reset-history rows for every user are still physically in `user_usage_logs` but attributed to nobody, so the table grows without bound and no per-user historical usage query can ever account for that traffic; `DELETE /api/user/{username}` (`app/db/crud.py:462`) has the same effect, orphaning the deleted user's remaining history instead of removing it.

PROOF: Read `app/db/models.py:71-111` (cascade present on four collections, absent on `usage_logs`), `app/db/crud.py:604-616` (single-user reset *appends* a log, so history is meant to accumulate), `app/db/crud.py:732-740`, and migration `app/db/migrations/versions/d02dcfbf1517_add_userusageresetlogs_model_and_data_.py` (`ForeignKeyConstraint(['user_id'], ['users.id'])` with `user_id` nullable, no `ondelete`). Ran `.venv/bin/python` against the real `crud` + real `Base.metadata.create_all` on in-memory SQLite, unmodified source: 2 users × 1 single reset, then 3× `reset_all_users_data_usage` → **8 rows total, 6 with `user_id IS NULL`**; then `crud.remove_user` on one user → **7 orphans**. Applied the one-line `cascade="all, delete-orphan"` to `app/db/models.py:87` and re-ran the identical scenario → **2 rows total, 0 orphans** after the 3 bulk resets (Goal 69's one-anchor-log-per-user contract preserved exactly) and **0 orphans** after the delete. File then restored byte-identical (`diff -q` → RESTORED-IDENTICAL). Goal 69's ledger entry explicitly parked this: *"Distinct from report-pool 'orphan usage-log rows' (FK hygiene; not cadence)"* — it deferred the orphan rows and kept the `usage_logs.clear()` call, so the defect is live today and covered by none of the 82 closed goals.

FIX-SHAPE: `app/db/models.py` only — add `cascade="all, delete-orphan"` to `User.usage_logs` (:86-88) and, for the same class of orphan, to `Admin.usage_logs` (:53) so `remove_admin` (`app/db/crud.py:1111`) stops stranding `admin_usage_logs` rows. No migration, no crud change: the existing `usage_logs.clear()` at `crud.py:732` then deletes instead of nullifying, Goal 69's replacement-anchor row and `last_traffic_reset_time` semantics are untouched, and `tests_admin_api_contract.py`'s `len(usage_logs) == 1` anchor assertion keeps passing.

TEST: `tests_usage_log_orphan_cascade.py` (repo-root, house standalone-scenario pattern like `tests_bulk_reset_cadence.py`, run directly with `.venv/bin/python`). RED pre-fix: seed two users with one `reset_user_data_usage` history row each, call `crud.reset_all_users_data_usage` three times, then `crud.remove_user` on one; assert `db.query(UserUsageResetLogs).filter(UserUsageResetLogs.user_id.is_(None)).count() == 0` — fails today with 7 — and assert the anchored user still has exactly `len(usage_logs) == 1` with `used_traffic_at_reset` preserved (Goal 69 regression guard). GREEN post-fix: 0 orphans, anchor row intact. Suite gate `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` stays at ≥705 passed, 0 failed.

NON-GOALS: Not touching `Admin.users` (no cascade on `models.py:46`) — deleting an admin nullifying `users.admin_id` is a separate ownership-semantics question. Not changing `reset_all_users_data_usage`'s decision to clear history (Goal 69 owns that), not the hourly scheduler, not `NodeUserUsage`/`NotificationReminder` (both already correct), and no alembic migration, no `ondelete` backfill against real data, no reformat, no git/remote/node operations.
