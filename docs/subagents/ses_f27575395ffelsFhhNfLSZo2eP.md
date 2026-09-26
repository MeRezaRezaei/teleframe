# Subagent report `ses_f27575395ffelsFhhNfLSZo2eP`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c8ac262ffeSOAx3Kj1zByYd3`
- title: Extraction angle B R89 (@general subagent)
- started: 2026-09-25T13:02:07Z
- messages: 28
- tokens in/out/reasoning: 236272/6878/11241

---

### Goal 74 — Canonical `SQLALCHEMY_MAX_OVERFLOW` is silently ignored by the misspelled runtime/env contract

- **Status:** [ ] *(research-only extraction candidate)*
- **Verbatim slice:** “then we are going to make more things in this project … let’s start” + “add verbatim for the full site goal” (`.brain/verbatim.md:24-40`, `.brain/verbatim.md:152-171`).
- **Reality it faces:**
  - `/home/me/Documents/projects/Marzban/config.py:7-9` reads and exports misspelled `SQLIALCHEMY_MAX_OVERFLOW`.
  - `/home/me/Documents/projects/Marzban/.env.example:64-66` advertises that typo beside correctly spelled `SQLALCHEMY_DATABASE_URL` and `SQLALCHEMY_POOL_SIZE`.
  - `/home/me/Documents/projects/Marzban/app/db/base.py:3-20` passes only the misspelled binding to non-SQLite engines. Setting the conventional `SQLALCHEMY_MAX_OVERFLOW` is silently ignored, leaving `max_overflow=30`.
  - Not a duplicate: G59 mentions the typo only as pool context; its goal and fix are exclusively the closed-session query in `app/xray/operations.py` (`.brain/verbatim-goals.md:1303-1317`).
- **Success criteria:**
  1. Change only `config.py`, `app/db/base.py`, and `.env.example`: export/import/document canonical `SQLALCHEMY_MAX_OVERFLOW`, with precedence **canonical → legacy typo → default `30`** so existing installations remain compatible.
  2. Add root `tests_sqlalchemy_max_overflow_env.py`: standalone plain `assert`, no pytest import/collection, `main()` plus scenario list. Each scenario uses a controlled child-process environment and captures real `app.db.base` engine arguments without connecting to a database:
     - canonical-only `7` → `max_overflow=7` (**RED now: 30**);
     - canonical `7` + legacy `31` → `7` (**RED now: 31**);
     - legacy-only `11` → `11`;
     - neither key → `30`;
     - SQLite URL remains on its existing no-pool-arguments branch;
     - `.env.example` contains the canonical spelling and no longer advertises the typo (**RED now**).
  3. Direct execution passes after the fix and pytest collects zero tests from the standalone file; `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` remains ≥633 passed with zero failures. No node, remote, production, or unrelated changes.
