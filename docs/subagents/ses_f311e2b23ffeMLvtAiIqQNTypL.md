# Subagent report `ses_f311e2b23ffeMLvtAiIqQNTypL`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R56 (@general subagent)
- started: 2026-09-23T15:28:21Z
- messages: 15
- tokens in/out/reasoning: 93314/8516/404

---

---CARD---
TITLE: Push xray removal for users deleted via DELETE /users/expired and the autodelete job
REALITY: user.py:435-474 `delete_expired_users` DB-deletes matches (crud.remove_users :461) and only schedules report.user_deleted — never `xray.operations.remove_user`, unlike the single-user route (user.py:183-184). jobs/remove_expired_users.py:12-20 `autodelete_expired_users` also only reports. Deleted expired/limited users keep a live account in the running core (operations.remove_user :189 uses id.username), so they keep connecting and burning traffic the panel can no longer attribute — a real missing-call misbalance on a user-visible write path.
CRITERIA:
1. Fix both full-site call sites (route + job) to push `xray.operations.remove_user` once per removed user with the identical `f"{id}.{username}"` identity used by the single-user route; hermetically prove (seam of tests_expired_users_contract.py:63-68, recorder on ops.remove_user) that DELETE /users/expired schedules exactly one push per removed user (no push for non-removed), the job pushes likewise, and DELETE /user/{username} still pushes exactly once — no double-call.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (578+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
