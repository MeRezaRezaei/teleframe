# Subagent report `ses_f32d5f5cdffeYD7oBgWVFTGM7R`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R44 (@general subagent)
- started: 2026-09-23T07:27:59Z
- messages: 18
- tokens in/out/reasoning: 166560/19191/16

---

---CARD---
TITLE: Tolerate a missing System row in the telegram bot's `get_system_info()` (kill the silent AttributeError on the System/Cancel buttons)
REALITY: `get_system_info()` (app/telegram/handlers/admin.py:45-88) reads `bandwidth = crud.get_system_usage(db)` at :49 — and crud returns `db.query(System).first()` (crud.py:946-956), i.e. **None** on an empty `system` table (the exact canonical shape G42 locked). It then dereferences `bandwidth.uplink`/`.downlink` at :78-80 with no None-guard → AttributeError → telebot swallows it → the "System" button (`system_command`, admin.py:121-127) and "Cancel" button (`cancel_command`, :378-386) silently die. G42 fixed the identical None at system.py:25 (`or System(uplink=0, downlink=0)`) but explicitly carved this telegram caller out; grep confirms zero test imports handlers/admin today.
CRITERIA:
1. Fix mirrors system.py:25 — `bandwidth = crud.get_system_usage(db) or System(uplink=0, downlink=0)` + the `System` import in admin.py only; new `tests_telegram_system.py` drives the REAL `get_system_info()` (G41 fake-bot-before-import seam — fake bot exposing `message_handler`/`callback_query_handler`/`add_custom_filter`; patched `cpu_usage`/`memory_usage`/`realtime_bandwidth`/`GetDB`/`crud.get_system_usage`): empty table → text with 0 B bandwidth, NO AttributeError; seeded row → echoed values; RED-first on unmodified source (≥1 fail) recorded in the report.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (541+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
