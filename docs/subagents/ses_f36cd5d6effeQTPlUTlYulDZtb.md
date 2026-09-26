# Subagent report `ses_f36cd5d6effeQTPlUTlYulDZtb`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 27 criteria (@general subagent)
- started: 2026-09-22T12:58:53Z
- messages: 9
- tokens in/out/reasoning: 1309757/34829/268

---

Verification complete. Final report:

## Goal 27 Verification — active-next always-404 fix

**CHECK 1 — Route fix (PASS).** `app/routers/user.py` active-next handler reordered so the 404 check precedes the reset:
- `user.py:335` `if dbuser is None or dbuser.next_plan is None:` → `user.py:338-341` `raise HTTPException(status_code=404, detail=f"User doesn't have next plan")`
- `user.py:343` `dbuser = crud.reset_user_by_next(db=db, dbuser=dbuser)` — only reachable when a plan exists
- Diff confirms: `-` reset-then-check → `+` check-then-reset (the root cause: old code reset/committed, deleting `next_plan`, so the check always 404'd).

**CHECK 2 — Tests (PASS).** `tests_admin_api_contract.py:672` `test_active_next_applies_plan_returns_200` asserts 200 + body (`data_limit == 1400` = 500+(1000−100), `expire`, `used_traffic`, `next_plan is None`) + DB row state; `tests_admin_api_contract.py:702` `test_active_next_without_plan_is_404` asserts `404` + `"User doesn't have next plan"`. Stale `but_404s` name gone from tests (only historical refs in `docs/verbatim-goals.md:556,583`). Deviations marked `[RESOLVED]` at `:65` and `:72`.

**CHECK 3 — Suite (PASS).** `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → **`440 passed, 33 subtests passed, 4 warnings`** in 12.66s. All 4 warnings are third-party deprecations (apscheduler `pkg_resources`, passlib `crypt`, lark `sre_parse`) — none from app code. `py_compile app/routers/user.py` OK.

**CHECK 4 — Scope (PASS).** Only `app/routers/user.py` hunk relevant to the goal; no new untracked source files. Other working-tree changes (incl. `app/db/crud.py`) are pre-existing, unrelated.

**Verdict: GO** — fix verified, tests green, contract locked, no app-level warnings or scope leakage.
