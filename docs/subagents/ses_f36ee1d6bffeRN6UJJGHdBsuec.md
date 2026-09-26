# Subagent report `ses_f36ee1d6bffeRN6UJJGHdBsuec`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix omitted-proxies bug (@general subagent)
- started: 2026-09-22T12:23:07Z
- messages: 18
- tokens in/out/reasoning: 145968/8635/13570

---

Fix complete. Summary:

**Fix (chosen: (b) router-level guard, not (a)):** `app/routers/user.py` `add_user` — before any DB work, `if "proxies" not in new_user.model_fields_set:` → re-runs `UserCreate.model_validate({"username", "proxies": {}})` and raises `HTTPException(422)` with `jsonable_encoder` of pydantic's error, loc prefixed `("body",)`, `url` stripped (FastAPI 0.115 strips it) — producing **byte-identical detail** to explicit `{}` (proven `PYTHON-EQUAL: True`). Rejected (a): required-field yields `"Field required"` ≠ explicit-`{}` detail AND breaks `tests_model_validation.py:167` `test_omitted_proxies_allowed` (asserts omission succeeds). Model layer untouched.

**Flipped test:** `test_create_omitted_proxies_422_like_empty_and_leaves_no_row` — asserts 422, `detail == explicit-{} detail`, zero rows (session count before/after both 0). Docstring deviations entry marked `[RESOLVED]`, stale 500+row entry dropped.

**App delta:** ~14 lines, `app/routers/user.py` only; `models/user.py` untouched (pre-existing dirt is unrelated).

**Verify:** admin suite 45 passed; full `440 passed, 0 failed`; warnings = baseline 4 site-packages only, no app-code line; `py_compile` clean; no other file touched, no new files, no git writes.
