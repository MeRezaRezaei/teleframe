# Subagent report `ses_f32c5bcc6ffeMaf0yH9eywtFnH`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix telegram get_system_info None (@general subagent)
- started: 2026-09-23T07:45:42Z
- messages: 22
- tokens in/out/reasoning: 98647/14755/346

---

All verified. Summary:

**Red proof**: `E AttributeError: 'NoneType' object has no attribute 'uplink'` — `app/telegram/handlers/admin.py:78` (empty system table, unmodified source).

**Fix** (admin.py):
- **Before**: `bandwidth = crud.get_system_usage(db)` → **After**: `bandwidth = crud.get_system_usage(db) or System(uplink=0, downlink=0)` (mirrors system.py:25)
- **+import**: `from app.db.models import System` (was absent) after :18 `from app.db import GetDB, crud`
- format() body byte-identical; py_compile clean.

**Empty-table**: renders full text, no crash, `0 B` ×3 (⬇️/⬆️/↕️ Usage), CPU 8 / 42.5% flow.

**Seeded-row** (uplink=1234, downlink=5678): `⬆️ Upload: 1.21 KB`, `⬇️ Download: 5.54 KB`, `↕️ Total: 6.75 KB`.

**Tests**: `tests_telegram_system.py` untracked — 3 passed (FakeBot-before-import seam via `app.telegram.bot` swap, real crud on in-memory SQLite, utils pinned on `app.telegram.handlers.admin`).

**Suite**: `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → **544 passed** (541+3), 0 failed; 4 warnings, all `.venv/...site-packages`, no app-code line.

**Diff**: admin.py `+2/−1` attributable to me; **pre-existing drift** (5 hunks at :932, :1043, :1126, :1143, :1146 — username-string quote/style rewrites) not mine, left untouched. No other files; no git writes.
