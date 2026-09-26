# Subagent report `ses_f315a2cbcffetY08DAacQPb0p8`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Reset all users for any sudo (@general subagent)
- started: 2026-09-23T14:22:49Z
- messages: 13
- tokens in/out/reasoning: 170019/4750/9336

---

All verification green. Report:

**RED (recorded)** — on unmodified source, `AssertionError: owned_other / assert 200 == 0` (tests_admin_api_contract.py:949) — other-admin's + ownerless users untouched by the owner-filtered reset.

**FIX** — `app/routers/user.py:296-297`:
```diff
-    dbadmin = crud.get_admin(db, admin.username)
-    crud.reset_all_users_data_usage(db=db, admin=dbadmin)
+    crud.reset_all_users_data_usage(db=db)
```
`admin=None` → no owner filter (crud.py:720-721) → ALL users reset, `admin` stays only as sudo gate (:293). Route body :298-302 + :303 detail unchanged (py_compile clean).

**TESTS** (appended, `tests_admin_api_contract.py`):
- `test_reset_users_data_usage_resets_all_owners` (:878) — seeds sudo + other admin; users: sudo-owned(active, +next_plan), other-owned(limited), ownerless `admin=None`(expired), on_hold, disabled. POST /api/users/reset → 200 `"Users successfully reset."`; asserts all 5 zeroed; limited→active, on_hold/expired/disabled KEPT; next_plan deleted; usage_logs/node_usages cleared. Xray seams (`include_db_users`/`core.restart`/`restart_node`/`nodes`) pinned in `_pin_bulk_reset_xray_seams` (:867) — header :45-46's "happy path skipped" now overridden.
- `test_reset_users_data_usage_empty_returns_200` (:975) — zero users → still 200 detail (contracts the keep-zero-rows-200 ruling).
- Non-sudo 403: skipped — already locked by `test_bulk_users_reset_non_sudo_is_403` (:762-767).

**Other callers**: `reset_all_users_data_usage` has exactly ONE call site (user.py:297); no telegram/admin.py callers — `admin` param now caller-unused but stays (crud untouched). admin.py:143's `disable_all_active_users(db, admin=dbadmin)` is a sibling, out of scope. No test locked the old owner-filtered scope.

**Suite**: contract file `47 passed` (45→47); full `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → **566 passed**, 0 failed (564→566); warnings = 4 site-packages only, no app line.

**Diff counts**: user.py = exactly 2 lines removed/1 added (`diff` vs pre-fix copy); tests file prefix 33634 bytes byte-identical (existing untouched). No git writes.
