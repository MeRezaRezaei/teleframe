# Subagent report `ses_f312e9e38ffeqCb0JBxWxYT277`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Push revoke_sub to xray in bot (@general subagent)
- started: 2026-09-23T15:10:23Z
- messages: 18
- tokens in/out/reasoning: 153876/24091/114

---

**FIX+TEST G53 complete.**

**RED** (pre-fix, `tests_telegram_revoke.py`, active + on_hold):
```
assert [] == ['revoker01']      # active  -> ZERO pushes, DB sub_revoked_at already set
assert [] == ['holdrev01']
2 failed, 9 passed
```

**Fix** (`app/telegram/handlers/admin.py:2114`, python I/O, py_compile clean):
```python
db_user = crud.revoke_user_sub(db, db_user)
if db_user.status in [UserStatus.active, UserStatus.on_hold]:   # +2 lines, only delta
    xray.operations.update_user(db_user)
user = UserResponse.model_validate(db_user)
```
`git diff` hunk is exactly the one guarded if-block; other 6 hunks/`+7-6` lines are pre-existing drift (untouched).

**Sibling convention finding**: branches call `xray.operations.*` **synchronously inside the `GetDB` block, passing the plain `db_user`**; the guarded precedent is :1569-70 (`reset_usage`: `if db_user.status in [UserStatus.active, UserStatus.on_hold]: add_user`), :2083 (`inbound` → `update_user`). Mirrored with `update_user` for parity with `user.py:236-237`.

**Tests** (`tests_telegram_revoke.py`, 11, hermetic own-user/session, monkeypatch-restored recorder):
- `test_revoke_sub_active_pushes_update_once` :190 — active → `pushes == [username]`, `sub_revoked_at` set, status preserved
- `test_revoke_sub_on_hold_pushes_update_once` :202 — on_hold → 1 push
- `test_revoke_sub_inactive_statuses_do_not_push` :214 (param disabled/expired/limited) — `pushes == []`, DB still revoked (mirrors user.py:236)
- `test_revoke_sub_still_answers_and_edits_message` :229 (all 5 statuses) — one answer + one edit, HTML, menu/username/subscription block unchanged
- seam: G43 fake-bot-before-import + in-memory SQLite + `get_secret_key`/`generate_v2ray_links` stubs

**Suite**: `578 passed, 0 failed, 35 subtests` (567 baseline + 11). Warnings 4, site-packages only, no app line. `git status` tests_*: all `??`, no M; `tests_telegram_revoke.py` untracked-new.

**Deviation** (`tests_telegram_revoke.py` fixture seam only): collected alphabetically before G43's file, a naive own-fake session import broke `tests_telegram_system.py::test_fakebot_patched_before_admin_import` (cached module, empty `registered_handlers`). My session fixture therefore does the **first** import under G43's shared `tsys.FAKE_BOT` (already in `sys.modules`), while runtime recording rebinds `admin_mod.bot` per-test via monkeypatch — G43 file untouched.
