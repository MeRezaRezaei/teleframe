# Subagent report `ses_f32445d70ffeQBUuAK4ZHpPFp9`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix next_plan partial update (@general subagent)
- started: 2026-09-23T10:07:01Z
- messages: 21
- tokens in/out/reasoning: 81961/7771/0

---

**Fix (crud.py:582):**
- BEFORE: `elif dbuser.next_plan is not None:`
- AFTER: `elif "next_plan" in modify.model_fields_set and dbuser.next_plan is not None:`

`next_plan` stays in `model_fields_set` only for explicit null/replacement (verified via python IDLE check: omit→`{'note'}`, null→`{'next_plan'}`), so explicit null still clears; omitted preserves. py_compile clean.

**Proof (4 tests in tests_user_next_plan_contract.py, all green):**
1. `test_partial_note_edit_preserves_queued_next_plan` — seed `NextPlan(500,123,add=True,fire=True)` → `UserModify(note="tweak")` → next_plan kept with data_limit=500/expire=123/add_remaining_traffic=True/fire_on_either=True, edit_at bumped.
2. `test_omitted_next_plan_in_modify_with_noted_set_only` — omitted → not in fields_set.
3. `test_explicit_next_plan_null_still_clears` — explicit `next_plan=None` → cleared.
4. `test_explicit_next_plan_replace_still_works` — replace → data_limit=777/expire=42, not deleted.

**Reset tests stay green:** tests_user_crud.py `test_reset_user_data_usage` (:285) and `test_reset_user_by_next_with_plan` (:313) use separate crud funcs (`reset_user_data_usage`/`reset_user_by_next`), not `update_user` — unaffected; both pass.

**Suite:** `548 passed, 4 warnings, 35 subtests` (544 + 4 new). Warnings = 4 site-packages only (apscheduler/passlib/lark), no app-code line.

**Diff:** crud.py one-line hunk only (the other ~277/155 lines are pre-existing parallel-agent drift — formatting, utcnow swaps, template/inbound HTTPException, node coefficient — untouched by me); tests_user_next_plan_contract.py untracked; no existing test edited; no git writes.

**Deviations:** none. Router-level (test 4) skipped per brief — tests_user_crud seam is crud-direct; crud contract covers it. Bot flow impact confirmed: admin.py:621-622 `UserModify(note=note)` now preserves queued plans.
