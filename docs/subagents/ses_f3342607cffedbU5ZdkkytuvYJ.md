# Subagent report `ses_f3342607cffedbU5ZdkkytuvYJ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R36 (@general subagent)
- started: 2026-09-23T05:29:34Z
- messages: 22
- tokens in/out/reasoning: 87061/14412/0

---

---CARD---
TITLE: Fix silent falsy-valid drops in PUT /api/admin/{username} (crud.update_admin truthiness) and lock the admin router HTTP contract
REALITY: `crud.update_admin` (app/db/crud.py:1035-1046) drops every falsy-but-valid value: `if modified_admin.is_sudo:` skips a real `is_sudo=false` (demotion), and `if modified_admin.telegram_id:` / `:1045` skip `null` clears — yet `AdminModify` (app/models/admin.py:106-110) explicitly permits both (required `is_sudo: bool`, `telegram_id/discord_webhook: Optional ... = None`). PUT /api/admin (app/routers/admin.py:72-92) commits nothing and the `response_model=Admin` echoes the stale value — an API that lies, same silent-drop class as G35. The house pattern (`is not None`, cf. crud.py:519-575, :1463-1476, and the sister `partial_update_admin` :1067-1078) is not followed. No test anywhere drives `update_admin` or the /api/admin router (grep: zero).

CRITERIA:
1. `crud.update_admin` truthiness guards → `is not None` (house pattern), enabling demotion + telegram_id/discord_webhook clearing; app/ delta = crud.py only (python file I/O, no reformat), `py_compile` clean. New untracked `tests_admin_contract.py` drives the REAL router via TestClient + get_db/jwt overrides + seeded Admin rows (G25/G34/G35 seam): PUT `is_sudo:false` → 200 + response AND row show false; PUT `telegram_id/discord_webhook` null → row cleared; PUT unknown username 404; non-sudo 403; edit-another-sudoer 403; POST create echo/409dup/403; GET current + admins list/pagination/username filter; usage reset + get; disable/activate via the standard xray isolate seam. No test locks the old silent-drop.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (477+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
