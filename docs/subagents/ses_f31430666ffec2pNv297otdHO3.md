# Subagent report `ses_f31430666ffec2pNv297otdHO3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R54 (@general subagent)
- started: 2026-09-23T14:48:06Z
- messages: 18
- tokens in/out/reasoning: 405606/15302/5247

---

**TITLE:** Guard last-sudo self-demotion on PUT /api/admin/{username}

**REALITY:** `AdminModify.is_sudo` is REQUIRED (models/admin.py:108), so every self-edit via `PUT /api/admin/{self}` carries is_sudo. G36 made `is_sudo=false` actually persist (crud.py:1041-1042, `is not None`). `modify_admin`'s only guard is "can't edit ANOTHER sudoer" (admin.py:84-88) — self-edit is always allowed, so a sole DB sudo (no second is_sudo=True row; SUDOERS env rescue, models/admin.py:54, typically unset) submits `is_sudo=false` and demotes itself. `Admin.get_current` re-derives is_sudo from the DB row on every request (models/admin.py:40-52), so the next `check_sudo_admin` 403s ALL sudo-gated routes — `create_admin` (admin.py:57-61, the only API path to mint a new sudo), all node routes (node.py:43/55/76/152/164/180/191/206), hosts (system.py:77/90), core config (core.py:29/89/102/112), user_template (user_template.py:18/47/68), global users/reset (user.py:293) — permanently bricking the panel with zero API-side recovery. Asymmetric with `remove_admin`, which refuses to delete ANY sudo account ("You're not allowed to delete sudo accounts. Use marzban-cli instead.", admin.py:105-109): DELETE protects sudo, PUT does not. The current suite LOCKS the lockout in: tests_admin_contract.py:152-164 `test_put_is_sudo_false_demotes_sudoer` seeds a single sudo `root1` and asserts self-demotion → 200 + is_sudo False (lock-flip required).

**Fix:** in `modify_admin` (admin.py:88-90 seam, before the `crud.update_admin` call): if `dbadmin.username == current_admin.username` AND `dbadmin.is_sudo` AND `modified_admin.is_sudo is False` AND no other DB row has `is_sudo=True` → 403 ("You're the last sudo admin. Promote/keep another sudo or use marzban-cli instead."). Multi-sudo self-demotion (resignation) stays 200. Optional one small crud helper for the other-sudo count or an inline query; minimal diff; py_compile clean; python file I/O; no reformat; dashboard untouched. Update tests_admin_contract.py:152-164 to seed a second sudo (`root2`), and add the new 403 test.

**CRITERIA-1 (fail-first red→green):** New `test_put_is_sudo_false_last_sudo_403` — sole sudo `root1`, `PUT /api/admin/root1 {is_sudo:false}` → run BEFORE fix: 200 (red, proves currently reachable); after fix: 403 + row.is_sudo stays True + subsequent sudo-gated `GET /api/admins` as `root1` still 200. Updated `test_put_is_sudo_false_demotes_sudoer` — seed `root2` (sudo) + `root1` (sudo), self-demote `root1` → 200 + is_sudo False both rows consistent; stays green BEFORE and AFTER (proves multi-sudo resignation preserved; no other sole-sudo self-demote expectation elsewhere per grep).

**CRITERIA-2:** `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → **(566+N) passed, 0 failed, 0 app-code warnings**; no node/check /var/www / write-anywhere / git-write operations outside python file I/O; no dashboard, no cli, no env/DB-adjacent mutations beyond the two files (admin.py + tests_admin_contract.py).
