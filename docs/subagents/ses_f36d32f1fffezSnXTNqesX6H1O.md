# Subagent report `ses_f36d32f1fffezSnXTNqesX6H1O`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix active-next 404 bug (@general subagent)
- started: 2026-09-22T12:52:32Z
- messages: 17
- tokens in/out/reasoning: 88009/6046/1346

---

Active-next fixed and verified.

**Reorder** `app/routers/user.py:337-343` — the `dbuser is None or dbuser.next_plan is None` 404 check now runs BEFORE `crud.reset_user_by_next`; the reset call follows only when a plan exists.

**Why the pre-check matches reset semantics**: `reset_user_by_next` early-returns `None` with zero mutation iff `next_plan is None` (crud.py:635-636), else it applies plan, sets `next_plan=None`, commits (crud.py:655-659). Same predicate — plan-absence is detectable pre-mutation on the ORM row `get_validated_user` returns.

**Test flip**: `test_active_next_applies_plan_but_404s` → `test_active_next_applies_plan_returns_200` (tests_admin_api_contract.py:670) — asserts 200, body (`username`, `data_limit==1400`, `expire==998`, `used_traffic==0`, `next_plan is None`), plus the same DB effects via session query; no-plan 404 test untouched. Docstring deviations marked active-next `[RESOLVED]`.

**App delta**: 1 hunk, 6 lines reordered in the active-next handler only. **Suite**: 440 passed, 0 failed. **Warnings**: 4, all site-packages (apscheduler/passlib/lark); 0 app-code lines. `py_compile` clean. No other file touched; pre-existing dirty tree untouched.
