# Subagent report `ses_f330da61effe0i2IPiE1wpXZQW`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R40 (@general subagent)
- started: 2026-09-23T06:27:09Z
- messages: 32
- tokens in/out/reasoning: 126120/17833/0

---

---CARD---
TITLE: Fix the `/api/users/expired` range-contract lying — make a lone `expired_before` (and no-params "all expired") actually work
REALITY: GET/DELETE `/users/expired` (user.py:397-457) shove the optional datetimes into `validate_dates` (:413,:434), which defaults omitted start to `now-30d` (dependencies.py:46) and 400s when `end < start` (:49-50) — so `expired_before=2024-01-31` alone (explicitly advertised as valid, user.py:409) returns 400 "Start date must be before end date" today, and no-params silently narrows to 30 days despite the "returns all expired users" docstring (:410). `get_expired_users_list` was built to default full-range (dependencies.py:107), and only these two routes call it (user.py:415,:436). Only test touch is a path-exists assert (tests_admin_api_contract.py:347); zero behavioral coverage.
CRITERIA:
1. New tests drive the REAL routes (G25 TestClient seam): `expired_before` alone with a date >30d past → 200 with users whose `expire <=` that bound (not 400, not 30-day-narrowed); no-params → 200 with all expired+limited users (per dependencies.py:112 — lock as documented deviation); `expired_after` alone → `[after, now]`; both provided with before<after → 400 parity kept; DELETE deletes exactly the returned set. App/ delta minimal (route/dependency default handling only), `py_compile` clean.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (512+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
