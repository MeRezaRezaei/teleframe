# Subagent report `ses_f323658dfffeMsJTHzTlBIi25z`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R46 retry (@general subagent)
- started: 2026-09-23T10:22:19Z
- messages: 42
- tokens in/out/reasoning: 607168/33464/1339

---

The evidence is complete: the carryover ternary in `reset_user_by_next` is inverted relative to the flag's own name, it's repo-local, it's reachable (review job + manual reset endpoint), and no existing test covers the arithmetic (the next-plan contract test only covers `update_user`; the review-users test mocks the function). This is a genuine, testable, uncovered defect.

---

**TITLE: Fix inverted `add_remaining_traffic` carryover in `reset_user_by_next`**

**REALITY:** `app/db/crud.py:648-652` computes the next plan's data limit as
`dbuser.next_plan.data_limit + (0 if dbuser.next_plan.add_remaining_traffic else dbuser.data_limit - dbuser.used_traffic)` — i.e. the leftover `data_limit - used_traffic` is added exactly when the flag is **False**, and **suppressed when the flag is True**, the opposite of what `add_remaining_traffic: bool` (`app/models/user.py:54`, default False) declares. So a user with `next_plan.add_remaining_traffic=True`, old limit 100 GB, 40 GB used, and a 50 GB next plan gets 50 GB (leftover 60 GB discarded), while the same user with the flag False gets 110 GB (bonus granted). The defect is repo-local (inherited from upstream b51afe7a, working tree only reformats the same expression) and reachable via the `review` job (`app/jobs/review_users.py:70`) and the manual reset endpoint (`app/routers/user.py:343`). No existing test covers this arithmetic: `tests_user_next_plan_contract.py` exercises only `crud.update_user`, and `tests_review_users.py:153` stubs `reset_user_by_next` with `mock_reset`, so the real formula is never executed.

**CRITERIA:**
1. `crud.reset_user_by_next` sets `dbuser.data_limit == next_plan.data_limit + (old_data_limit - used_traffic)` when `add_remaining_traffic=True`, and `== next_plan.data_limit` when `False`, proven by a new test that invokes the real function on an in-memory sqlite session mirroring the `tests_user_crud.py` seam (seed a user, set `used_traffic`, attach a `NextPlan`, call `reset_user_by_next`, assert both branches). 
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → `(548+N) passed, 0 failed, 0 app-code warnings`.
