# Subagent report `ses_f310f0552ffeiQDuK0BIs1KitP`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R57 (@general subagent)
- started: 2026-09-23T15:44:54Z
- messages: 36
- tokens in/out/reasoning: 96543/22421/193

---

---CARD---
TITLE: Push xray update_user on telegram edit of on_hold users (API-parity push gate)
REALITY: `confirm_user_command` `edit_user` branch (app/telegram/handlers/admin.py:1732-1738) pushes `xray.operations.update_user` ONLY when the edited user's status is `active`. An on_hold user is already in the live core (create pushes add_user unconditionally: admin.py:1858, user.py:89, and nothing removes on_hold), and `crud.update_user` keeps an on_hold user on_hold through the edit (data_limit/expire gates skip on_hold, user.py:527/:546 in crud.py:523-562) — so a bot edit of proxies/inbounds/data for an on_hold user lands ZERO core push. The API route does the opposite (user.py:150-153 pushes update_user for `[active, on_hold]`, else remove_user), and the same telegram module's revoke_sub already mirrors that gate (admin.py:2115, G53). When review_users.py:118-147 later activates the on_hold user it never re-pushes either, so the user runs the core's pre-edit settings while their subscription links show the new ones — silent stale-config break.
CRITERIA:
1. Add a red-now/green-after contract test in house style (tests_telegram_revoke.py FakeBot-before-import seam + in-memory SQLite GetDB + pre-seeded admin_mod.mem_store `{username,protocols,data_limit,expire_date}` + recorder on xray.operations.update_user/remove_user) that drives admin_mod.confirm_user_command(SimpleNamespace(data="confirm:edit_user", from_user.id=chat_id, message.chat.id=chat_id)) for an on_hold seeded user and asserts EXACTLY ONE update_user push; fix admin.py:1732-1738 to the API-parity gate (`status in [active, on_hold]` → update_user, else remove_user) so active edits still push once, on_hold edits push once, and disabled/expired/limited edits push no update_user.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (581+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
