# Subagent report `ses_f3133c96cffeDDQmkbzKo7cyxL`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R55 (@general subagent)
- started: 2026-09-23T15:04:44Z
- messages: 28
- tokens in/out/reasoning: 70607/10996/443

---

Sweep complete. Verified candidate: the telegram `revoke_sub` confirm path performs the DB revocation but never pushes it to the running core, unlike the API route and every sibling telegram write branch.

---CARD---
TITLE: Push revoke_sub to xray in the telegram confirm path (mirror the API route)
REALITY: Telegram revoke via the user-menu confirm (`confirm_user_command`, app/telegram/handlers/admin.py:1477, branch `elif data == 'revoke_sub'` :2108-2114) commits `crud.revoke_user_sub` but never calls `xray.operations.update_user` — every sibling write branch does (:1494 remove_user delete, :1522 suspend, :1546 activate, :1570 reset_usage, :1646 charge, :2083 inbound). The API route `revoke_user_subscription` (app/routers/user.py:234-237) schedules `xray.operations.update_user` for active/on_hold. Consequence: a bot-revoked user keeps their working config in the live core until the next config regeneration — revocation silently doesn't take effect.
CRITERIA:
1. New untracked `tests_telegram_revoke.py` drives the REAL `confirm_user_command` (G41/G43 fake-bot-before-import + in-memory SQLite + patched `get_secret_key`/`generate_v2ray_links` seam) with `call.data="confirm:revoke_sub:<u>"`: RED-first on current source — patched `xray.operations.update_user` recorder sees ZERO calls for an active user while DB row has `sub_revoked_at` set; other statuses (disabled/expired/limited) also stay no-op, mirroring user.py:236. Fix = one guarded `xray.operations.update_user(db_user)` call under active/on_hold in the :2108 branch only (mirror sibling branches), py_compile clean, python file I/O, no reformat, dashboard untouched.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (567+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
