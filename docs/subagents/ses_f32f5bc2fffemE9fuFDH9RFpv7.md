# Subagent report `ses_f32f5bc2fffemE9fuFDH9RFpv7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R42 (@general subagent)
- started: 2026-09-23T06:53:17Z
- messages: 23
- tokens in/out/reasoning: 120031/19627/0

---

Sweep complete. `app/telegram/handlers/user.py` — the one telegram handler zero tests touch (grep confirms) — has a genuine crash: its local `statuses` dict (user.py:26-30) omits `on_hold`, and `statuses[user.status]` at :33 KeyErrors for on-hold users, while the sibling surface `app/telegram/utils/shared.py:10-16` maps all five statuses. The bot's own UI creates on-hold users (admin.py:1000-1003), so the crash is reachable in normal operation; no `is_admin` gate (user.py:13); telebot swallows the exception → silent dead command.

---CARD---
TITLE: Fix the /usage telegram command KeyError for on_hold users (missing status emoji)
REALITY: `app/telegram/handlers/user.py:26-30` maps only active/expired/limited/disabled, then :33 does `statuses[user.status]` — for an on_hold user (UserStatus is a str-enum, app/models/user.py:24-29) this is a KeyError, so the command silently dies (telebot swallows it, user gets no reply). The bot's own add-user flow offers On Hold (admin.py:1000-1003) and the sibling surface shared.py:10-16 already maps all five statuses incl. `on_hold: "🔌"` — a plain omission. No test touches this handler (grep: zero hits); importing the module also currently AttributeErrors when `bot is None` (token unset, user.py:10 `bot.add_custom_filter`).
CRITERIA:
1. tests_telegram_usage.py (untracked, root) patches `app.telegram.bot` with a fake (add_custom_filter + reply_to) BEFORE importing `app.telegram.handlers.user`, then drives the real `usage_command` with a seeded on_hold user (in-memory SQLite via patched `GetDB`/`crud`) → `reply_to` receives the status text and NO KeyError; the other four statuses still render. App/ delta = the missing `'on_hold': '🔌'` line in handlers/user.py only (mirror shared.py:15), py_compile clean, no test file other than the new one touched.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (527+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
