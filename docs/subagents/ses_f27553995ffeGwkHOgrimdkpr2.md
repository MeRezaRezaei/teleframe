# Subagent report `ses_f27553995ffeGwkHOgrimdkpr2`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27575395ffelsFhhNfLSZo2eP`
- title: Scan environment contract drift (@explore subagent)
- started: 2026-09-25T13:04:25Z
- messages: 42
- tokens in/out/reasoning: 190839/45702/0

---

The evidence sweep is complete and locks the finding down precisely. Here is where things stand and the one decision I need from you before going further.

## Research is complete — verified finding

The typo `SQLIALCHEMY_MAX_OVERFLOW` appears in exactly 4 places, and nowhere uses the correct spelling `SQLALCHEMY_MAX_OVERFLOW`:

| File:Line | Role |
|---|---|
| `/home/me/Documents/projects/Marzban/config.py:9` | Reads env `SQLIALCHEMY_MAX_OVERFLOW` (misspelled), `default=30` |
| `/home/me/Documents/projects/Marzban/.env.example:66` | Documents the same misspelled name (self-consistent typo) |
| `/home/me/Documents/projects/Marzban/app/db/base.py:6` | Imports the misspelled binding |
| `/home/me/Documents/projects/Marzban/app/db/base.py:20` | `engine_kwargs["max_overflow"] = SQLIALCHEMY_MAX_OVERFLOW` |

**Impact:** Operators who correctly set `SQLALCHEMY_MAX_OVERFLOW=NN` (following the SQLAlchemy convention used everywhere else, e.g. `SQLALCHEMY_POOL_SIZE` at `.env.example:65` and `SQLALCHEMY_DATABASE_URL` in README.md:293) are silently ignored — the pool max-overflow stays pinned at 30 on non-SQLite engines. Confirmed reachable via the startup chain (`main.py:19` → `app/__init__.py:58` → `app/jobs/record_usages.py:13` → `app/db/__init__.py:4` → `app/db/base.py`), and `decouple` (`.venv/.../decouple.py`) gives `os.environ` precedence, so the RED scenario stands as delivered.

## The fork in the road

Everything else in my brief was research-only with an explicit "no file modifications" constraint, and I am a search agent — I don't modify repo state without authorization. So the only remaining step is the fix itself, which I have queued and ready:

1. `config.py:9` — rename `SQLIALCHEMY_MAX_OVERFLOW` → `SQLALCHEMY_MAX_OVERFLOW` (binding + env name)
2. `app/db/base.py:6` — update import
3. `app/db/base.py:20` — update `max_overflow=` argument
4. `.env.example:66` — correct the documented name
5. RED verification: a plain-assert `main()` setting `SQLALCHEMY_MAX_OVERFLOW=77` must currently fail (assert sees 30) and pass after the rename

**Question:** do you authorize me to apply those 4 in-place edits to the working tree (no new files, no git operations), or should I stop here with the research deliverable as final?
