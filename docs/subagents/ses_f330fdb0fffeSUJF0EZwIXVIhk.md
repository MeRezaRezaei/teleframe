# Subagent report `ses_f330fdb0fffeSUJF0EZwIXVIhk`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 38 claims (@general subagent)
- started: 2026-09-23T06:24:45Z
- messages: 6
- tokens in/out/reasoning: 59126/1729/0

---

All warning sources are `.venv/lib/python3.12/site-packages/` — zero local files. Verified.

## Verdict

**CLAIM 1 — PASS:** `was_limited` captured before flip. Quoted verbatim from reset_user_data_usage.py:35-40:
```
35: was_limited = user.status == UserStatus.limited
37: crud.reset_user_data_usage(db, user)
38: # make user active if limited on usage reset
39: if was_limited:
40:     xray.operations.add_user(user)
```
Cooldown-skip (`:32-33`) and log line (`:42`) untouched; old post-flip `if user.status == UserStatus.limited` is gone.

**CLAIM 2 — PASS:** crud.py:611-612 `if dbuser.status not in (UserStatus.expired, UserStatus.disabled): dbuser.status = UserStatus.active.value`; :619 `db.commit()`, :620 `db.refresh(dbuser)` → post-call status always active. Manual parity confirmed: user.py:210-211 `if dbuser.status in [UserStatus.active, UserStatus.on_hold]: bg.add_task(xray.operations.add_user, ...)`.

**CLAIM 3 — PASS (tests_usage_jobs.py, untracked):** flipped test `test_reset_limited_due_user_freed_and_readded_to_xray` (:573) asserts `add_user.assert_called_once()`, limited_week, row active+0 traffic; new `test_reset_active_due_user_not_readded_to_xray` (:611) asserts `assert_not_called()`; cooldown-skip `test_reset_invokes_add_user_not_even_for_limited_below_cooldown` (:594) is scoped (`all(... != "day_recent" ...)`, :607) — not blanket. 24 tests total, prior ones intact.

**CLAIM 4 — PASS:** exact line `512 passed, 4 warnings, 35 subtests passed in 19.86s`. All 4 warnings from site-packages (apscheduler, passlib, lark). Net +1 vs baseline 511.

**GO.** Caveat: none (ran clean; single run, no interference observed).
