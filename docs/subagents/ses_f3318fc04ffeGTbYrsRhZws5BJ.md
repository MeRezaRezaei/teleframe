# Subagent report `ses_f3318fc04ffeGTbYrsRhZws5BJ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R39 (@general subagent)
- started: 2026-09-23T06:14:47Z
- messages: 25
- tokens in/out/reasoning: 106038/11132/0

---

---CARD---
TITLE: Make the periodic reset job re-add limited users to xray (kill the dead `add_user`)
REALITY: `reset_user_data_usage()` (app/jobs/reset_user_data_usage.py:35-38) calls `crud.reset_user_data_usage` first, which flips limited→active and commits/refreshes (app/db/crud.py:611-619), so `if user.status == UserStatus.limited` at :37 is always False — `xray.operations.add_user(user)` is unreachable. A limited user whose data auto-resets leaves DB active but never re-enters xray (review() only calls `remove_user`, record_usages reads only), so they stay blocked until a core restart/admin touch — while the manual reset endpoint correctly re-adds for the same outcome (app/routers/user.py:210-211). tests_usage_jobs.py:573-582 locks the dead branch with `add_user.assert_not_called()` (G21-ledged "genuine unreachable residue").

CRITERIA:
1. Capture `was_limited = user.status == UserStatus.limited` BEFORE the crud call; call `xray.operations.add_user(user)` when `was_limited` (mirrors user.py:210-211; DB-active path and cooldown-skip unchanged); `py_compile` clean; python file I/O only, no reformat. New/updated tests in tests_usage_jobs.py (untracked): limited+due-reset → DB active AND `add_user` called exactly once; active+due-reset → `add_user` not called; cooldown-skip limited user → untouched + not called — no test may lock the dead branch.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (511+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
