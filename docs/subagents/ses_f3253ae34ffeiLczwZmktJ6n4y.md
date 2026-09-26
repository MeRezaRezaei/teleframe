# Subagent report `ses_f3253ae34ffeiLczwZmktJ6n4y`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R45 retry (@general subagent)
- started: 2026-09-23T09:50:17Z
- messages: 7
- tokens in/out/reasoning: 71226/4081/13

---

Confirmed: `update_user` at app/db/crud.py:575-583 deletes an existing queued `next_plan` whenever the field is omitted (defaults to `None`), contradicting the PUT docstring at app/routers/user.py:137 ("Fields set to `null` or omitted will not be modified") — no `model_fields_set` guard, no test covers it.

---CARD---
TITLE: Preserve queued next_plan on partial user updates
REALITY: A user with a scheduled `next_plan` loses it on any routine partial edit. `crud.update_user` (app/db/crud.py:575-583) fires `elif dbuser.next_plan is not None: db.delete(dbuser.next_plan)` whenever `modify.next_plan` is `None` — which is the pydantic default for an omitted field (app/models/user.py:88-90) — so a partial `PUT /api/user/{u}` body like `{"note": "VIP"}` (app/routers/user.py:136-137) and the bot edit-note flow (`UserModify(note=note)` at app/telegram/handlers/admin.py:621-622) silently drop the queued upgrade plan. This violates the PUT contract's own docstring ("Fields set to `null` or omitted will not be modified"); every sibling field uses a pure `is not None` no-op false. Reset endpoints that deliberately drop `next_plan` (tests_user_crud.py:299,331) are separate and unaffected.
CRITERIA:
1. Prove partial update preserves an existing `next_plan`: seed a user via `crud.create_user` with `NextPlanModel(data_limit=..., expire=...)`, call `crud.update_user(db, dbu, UserModify(note="tweak"))` in tests_user_crud.py style (and/or router-level `PUT /api/user/ion` with a partial body), assert `dbu.next_plan is not None` and `GET` echoes `next_plan` non-null; while an explicit `next_plan: null` in the body must still clear it.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (544+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops
---END---
