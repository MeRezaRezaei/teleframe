# Subagent report `ses_f31627410ffeYXC33u85naQnYj`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R53 (@general subagent)
- started: 2026-09-23T14:13:46Z
- messages: 13
- tokens in/out/reasoning: 94751/2382/20168

---

---CARD---
TITLE: Make POST /api/users/reset actually reset ALL users for any sudo
REALITY: app/routers/user.py:295-297 documents "Reset all users data usage" but passes `admin=dbadmin` into crud.reset_all_users_data_usage, which at app/db/crud.py:720-721 filters `User.admin == admin` — so a DB-backed sudo only zeroes users they own (other admins' users AND admin_id-NULL users untouched), while an env-SUDOERS admin with no DB row (get_admin→None) resets everything: same endpoint, two scopes, and user.py:303 still returns 200 "Users successfully reset." even when zero rows changed (dashboard's global reset button posts /users/reset, app/dashboard/src/contexts/DashboardContext.tsx:130). tests_admin_api_contract.py:45-46/:765 locked only the non-sudo 403 gate — the happy path was skipped, and no test or doc locks the owner-filtered behavior.
CRITERIA:
1. Prove via a hermetic TestClient test (reuse the tests_admin_contract.py:86-94 seam pattern: patch include_db_users/core.restart/restart_node/nodes) that POST /api/users/reset as a DB-backed sudo returns 200 "Users successfully reset." AND zeroes used_traffic for every seeded user across owners — another admin's user, and an admin_id-NULL user — while preserving the contracted crud status rule (limited/active→active; on_hold/expired/disabled kept), still deleting next_plan rows, keeping non-sudo→403; the test must FAIL against current user.py:296-297 scoping and PASS after the fix, with no test locking the old owner-filtered behavior
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (564+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
