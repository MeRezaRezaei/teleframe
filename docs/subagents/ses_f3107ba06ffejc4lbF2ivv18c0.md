# Subagent report `ses_f3107ba06ffejc4lbF2ivv18c0`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: API-parity push gate on bot edit (@general subagent)
- started: 2026-09-23T15:52:52Z
- messages: 32
- tokens in/out/reasoning: 221572/23825/472

---

**RED** (pre-fix, admin.py current gate `if user.status == UserStatus.active:`): `assert [] == ['editoh01']` — on_hold edit pushed **ZERO** `update_user`; disabled/expired/limited pushed zero `remove_user` (no else branch). 4 failed / 17 passed.

**FIX** at admin.py:2067-2070 (file drifted from :1737 — same block):
```python
-            if user.status == UserStatus.active:
+            if user.status in [UserStatus.active, UserStatus.on_hold]:
                 xray.operations.update_user(db_user)
+            else:
+                xray.operations.remove_user(db_user)
```
Exact parity with user.py:150-153, sync in-`GetDB`.

**Tests** (`tests_telegram_edit_push.py`, new untracked — mirror of revoke seam):
- `test_edit_user_on_hold_pushes_update_once` :50 — pushes==[username], removes==[], data_limit edited, status still on_hold
- `test_edit_user_active_pushes_update_once` :70 — one update push
- `test_edit_user_{disabled,expired,limited}_pushes_remove` :82/:104/:125 — NO update, exactly one remove (limited via expire-only — data edit re-activates: crud.py:527)
- `test_edit_user_still_answers_and_edits_message` (x5) :156 — answer "✅ User updated successfully." + HTML edit w/ username

**Verify**: `591 passed (+10), 0 failed`; subsuite 21/21; py_compile OK; warnings = 4 site-packages only; admin.py diff = gate block only (1513-line pre-existing formatter drift attributed; G53 revoke gate pre-existing); no M on tests_*.

**Deviations**: none.
