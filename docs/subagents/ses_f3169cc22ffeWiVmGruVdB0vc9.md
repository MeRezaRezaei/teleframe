# Subagent report `ses_f3169cc22ffeWiVmGruVdB0vc9`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix unlimited-user reset crash (@general subagent)
- started: 2026-09-23T14:05:45Z
- messages: 16
- tokens in/out/reasoning: 92328/5601/108

---

Done. All verified.

**RED** (recorded, unmodified source): `E TypeError: unsupported operand type(s) for -: 'NoneType' and 'int'` at `app/db/crud.py:650` `max(0, dbuser.data_limit - dbuser.used_traffic)` — 2 failed, 1 passed.

**FIX** (one token, crud.py:650):
before: `max(0, dbuser.data_limit - dbuser.used_traffic)`
after: `max(0, (dbuser.data_limit or 0) - dbuser.used_traffic)`

**Tests** (new untracked `tests_reset_user_by_next_unlimited.py`):
- `test_reset_user_by_next_unlimited_no_typeerror` :51 — data_limit=None/used=100/next(500,carry=True) → returns row, `data_limit==500`, `used_traffic==0`
- `test_reset_user_by_next_finite_carryover_unchanged` :80 — 1000/600/next(500,carry=True)→900 (G45 anchor twin)
- `test_active_next_unlimited_user_returns_200` :100 — POST `/api/user/unl-im/active-next` via admin-api-committee seam (TestClient+get_db override+real token) → 200, body/row `data_limit==500`

**Suite**: `564 passed` (561+3), 0 failed; warnings = 4 site-packages only.

**Diff**: crud.py 286+/157− total = pre-existing drift; my delta = 1 line/1 token; py_compile clean. No M on any tests_*; delta +3 tests. No deviations.
