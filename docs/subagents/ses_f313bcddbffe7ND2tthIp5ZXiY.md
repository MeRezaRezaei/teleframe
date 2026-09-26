# Subagent report `ses_f313bcddbffe7ND2tthIp5ZXiY`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Guard last-sudo self-demotion (@general subagent)
- started: 2026-09-23T14:55:59Z
- messages: 13
- tokens in/out/reasoning: 132112/4173/5122

---

**RED**: `tests_admin_contract.py:190: assert 200 == 403` — sole-sudo root1 self-demote → **200** on unmodified source (lock-FLIP live).

**Fix** (app/routers/admin.py:88-105, between edit-sudoer guard and `crud.update_admin`):
```python
# Guard the SOLE sudo row: self-demoting it would 403 every sudo-gated
# route (including create_admin) on the next request -- permanent lockout.
if (dbadmin.username == current_admin.username
        and dbadmin.is_sudo and modified_admin.is_sudo is False):
    other_sudos = (db.query(AdminRow)
        .filter(AdminRow.is_sudo.is_(True), AdminRow.username != dbadmin.username)
        .count())
    if other_sudos == 0:
        raise HTTPException(status_code=403,
            detail="You're the last sudo admin. Promote/keep another sudo or use marzban-cli instead.")
```
(page = 403, row stays sudo; multi-sudo self-demote passes → 200).

**Tests**:
- NEW `test_put_is_sudo_false_last_sudo_403` (tests_admin_contract.py:175) — sole-sudo → 403 + exact detail + `admin_row("root1").is_sudo is True` + sudo-gated GET /api/admins still 200.
- UPDATED `test_put_is_sudo_false_demotes_sudoer` (tests_admin_contract.py:152-173) — DEVIATION (Goal 52) header :152-159, seeds root2+root1, self-demote→200/False + `admin_row("root2").is_sudo is True`; green pre- AND post-fix (verified).

**Grep**: only tests_admin_contract.py:152-164 expected sole-sudo demote→200 (now updated); tests_notifications.py:323/:377 + tests_report_dispatch.py:87 are `is_sudo=False` call/construct defaults — no demotion assertion; test_e2e_samples.py: none.

**Verify**: `566 → 567 passed`, 35 subtests, **4 warnings** (apscheduler/passlib/lark — site-packages only, 0 app-code lines); `34 passed` admin contract; py_compile clean; admin.py diff = guard + 1 import (git showed no pre-existing drift vs HEAD — deviation from the stated "file carries drift", attributed); tests delta **+33 -0**, header identical, only the 2 test regions changed.
