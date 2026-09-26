# Subagent report `ses_f317ee437ffeTDBe36fmdvzZmp`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R52 (@general subagent)
- started: 2026-09-23T13:42:42Z
- messages: 51
- tokens in/out/reasoning: 389637/61354/2357

---

The unlock question resolved: `reset_user_by_next` crashes on unlimited users. All existing tests set `data_limit=1000`; none cover `data_limit=None` + `add_remaining_traffic=True`. Confirmed reachable via `/api/user/{username}/active-next` (user.py:343) and the periodic review job (review_users.py:87-90), and cross-field validation does not block the combo (UserCreate/UserModify leave `data_limit` optional).

---

---CARD---
TITLE: Fix reset_user_by_next TypeError on unlimited user with a carry-over next plan
REALITY:
- `crud.reset_user_by_next` (app/db/crud.py:649-653) computes `max(0, dbuser.data_limit - dbuser.used_traffic)` when `next_plan.add_remaining_traffic=True`; for an UNLIMITED user (`data_limit` is NULL, crud.py:428/524 store `or None`) this evaluates `None - int` → `TypeError: unsupported operand type(s) for -: 'NoneType' and 'int'`.
- Reachable two ways: `POST /api/user/{username}/active-next` (app/routers/user.py:343) → unhandled 500, and the periodic `review()` job (app/jobs/review_users.py:87-90 → reset_user_by_next_report → reset_user_by_next) → exception aborts the loop so remaining users are not reviewed.
- No guard prevents the combination: `UserCreate`/`UserModify` leave `data_limit` optional (app/models/user.py:62-64) with no cross-field validation against `next_plan.add_remaining_traffic`; no existing test hits it (all next_plan tests in tests_user_crud.py:314-386 and tests_admin_api_contract.py:672-703 set data_limit=1000; tests_review_users.py:101/153 mocks reset_user_by_next).
CRITERIA:
1. Fix-agent proof + new tests: the deepest direct evidence, e.g. new `git untracked` test file (or test added to tests_user_crud.py) covering recalcitrant case: user with `data_limit=None`, `used_traffic=100`, `next_plan=NextPlanModel(data_limit=500, add_remaining_traffic=True)` → `crud.reset_user_by_next(db, dbu)` returns the updated row, no TypeError, `dbu.data_limit == 500` (unlimited ⇒ no leftover carried). Route-level corollary: `POST /api/user/<name>/active-next` on that user returns 200 with `data_limit == 500`. G45 carryover semantics for FINITE users unchanged (existing `test_reset_user_by_next_keep_remaining_traffic` still passes).
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (561+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops; Evidence shows real `file:line` refs + clean run output.
---END---
