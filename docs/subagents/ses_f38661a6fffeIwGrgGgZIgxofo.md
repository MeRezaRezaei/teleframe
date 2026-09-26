# Subagent report `ses_f38661a6fffeIwGrgGgZIgxofo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 10 criteria (@general subagent)
- started: 2026-09-22T05:32:26Z
- messages: 7
- tokens in/out/reasoning: 63363/6927/0

---

# VERIFICATION REPORT — Goal 10 `tests_review_users.py`

## CHECK 1 — File, coverage, real-function wiring — **PASS** (1c flagged)

**(a) PASS** — `ls -la tests_review_users.py` → `-rw-r--r-- 1 me me 23289 Sep 22 07:31 tests_review_users.py`; untracked in `git status --porcelain` (`?? tests_review_users.py`), repo root.

**(b) PASS — 21 tests, all groups present.** Count via `grep -nE "def test_"`: 21 definitions (lines 205, 225, 238, 263, 285, 307, 329, 356, 373, 385, 407, 422, 439, 460, 479, 501, 524, 540, 557, 572, 590). Group mapping:
- A (206): `test_used_traffic_at_data_limit_goes_limited` → asserts `update_user_status(self.fake_db, user, UserStatus.limited)`
- B (238): `test_past_expiry_goes_expired_without_start_expire` → "expire <= now" → `UserStatus.expired`
- C (263): `test_limited_and_expired_resets_when_fire_on_either` → `self.mock_reset.assert_called_once_with(self.fake_db, user)`
- D (307/329): `test_limited_only_not_fire_on_either_no_reset` / `test_expired_only_not_fire_on_either_no_reset` → `self.mock_reset.assert_not_called()` + status update
- E (356–479): usage% thresholds, days-left, dedup via `self.mock_get_reminder.assert_called_once_with(..., threshold=80)` + `reminder_storage` short-circuit, `rv.WEBHOOK_ADDRESS = []` → `mock_get_reminder.assert_not_called()`
- F (501–572): on_hold→active, `edit_at` base (:505-509), `created_at` fallback (:524), timeout (:540)
- G (590): `test_active_user_under_limits_never_touched` → `self.mock_update_status.assert_not_called()`

**(c) PASS (with flag)** — Import is module-style, not `from ... import`: `import app.jobs.review_users as rv` (tests_review_users.py:70). `review()` invoked by name via `rv.review()` (:172). `add_notification_reminders(` does **not** appear by literal name — only in comments (:4, :36) — it executes inside the real `review()` (`app/jobs/review_users.py:103` calls it; the real function spans :29-66), so the E-group tests drive both real functions through the single `rv.review()` driver. Functionally both real functions run: `test_usage_reminder_fires_at_highest_reached_percent` (asserting `mock_get_reminder(...threshold=80)` + `report.data_usage_percent_reached` with computed `85.0`) can only pass if the real `add_notification_reminders` executed.

**(d) PASS** — `git status --porcelain | grep -iE "test"` returns exactly: `?? docs/test-run-2026-09-21.log.bak`, `?? docs/test-run-2026-09-21.md`, `?? tests_compose_xhttp_host.py`, `?? tests_pinning_seam.py`, `?? tests_review_users.py`. No other test-adjacent entries.

## CHECK 2 — No app/ or existing test file touched — **PASS**

`git diff --name-only` app/ entries = exactly the Goal-4 14: `app/__init__.py`, `app/dashboard/__init__.py`, `app/db/crud.py`, `app/jobs/{0_xray_core,review_users,send_notifications}.py`, `app/models/{node,proxy,user,user_template}.py`, `app/routers/{subscription,user}.py`, `app/telegram/__init__.py`, `app/utils/notification.py`. No `tests_*.py` of any kind in the diff (the 8 existing + `tests_pinning_seam.py`/`tests_compose_xhttp_host.py` appear only as `??` untracked), no new app/ file, no modified existing test file. (Diff also shows pre-existing Goal-5 `patch_operations.py` deletion, `requirements.txt`, `.brain/*`, docs — out of scope.)

## CHECK 3 — Suite green canonical — **PASS**

`.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → `99 passed, 7 warnings in 1.71s`. All 7 warnings from site-packages only (apscheduler `pkg_resources is deprecated`, passlib `'crypt' is deprecated`); no project-file warnings.

## CHECK 4 — Deviations honestly documented — **PASS** (all four discoverable)

- **start_user_expire on_hold-only**: "start_user_expire is NOT invoked for active -> expired; review() only calls it in the on_hold branch (review_users.py:138). Tests B assert it is NOT called." (tests_review_users.py:46-47; confirmed in real source — `start_user_expire` at app/jobs/review_users.py:138 only)
- **fire_on_either resets on either**: "fire_on_either resets when EITHER limited OR expired is true, not only when both are (review_users.py:89-91)" (:48-50; confirmed in source)
- **on_hold_expire_duration in crud**: "on_hold_expire_duration is never read in this module -- it is consumed by crud.start_user_expire (app/db/crud.py:935), which is mocked." (:51-53)
- **UserResponse stubbed / jwt path**: "broken by pre-existing module-level `app.db.GetDB = MockGetDB` stubbing in tests_hosts_seam.py:26 / tests_cert_extract.py:12 that is never restored... create_subscription_token/get_secret_key (app/utils/jwt.py:14-18, :47-57)" (:22-25)

---

## VERDICT: **GO**

Independent run confirms `99 passed, 0 failed`, the test file is untracked with exactly 21 tests covering groups A–G driving the real `review()`/`add_notification_reminders`, no pre-existing tests or new app/ files were touched, and all four claimed deviations are documented in the file and match the actual source.

Note (non-blocking): CHECK 1c's literal `from app.jobs.review_users import` pattern is not used — the module import `as rv` + `rv.review()` driver is the seam pattern here, with `add_notification_reminders` reached through the real `review()` rather than a direct call in the test.
