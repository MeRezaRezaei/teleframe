# Subagent report `ses_f35354b3dffemRHBSzPooDAXp1`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix silent inbound-tag drop (@general subagent)
- started: 2026-09-22T20:24:37Z
- messages: 25
- tokens in/out/reasoning: 82971/17657/0

---

All green. Done — summary:

**Guard**: pre-existing uncommitted guard verified correct — `app/db/crud.py:1191-1199` (create) / `:1235-1243` (update) raise `HTTPException(400, "Inbound {tag} doesn't exist")` before `db.add`/commit; parity quote = `system.py:96`. No edits needed from me.

**Router**: no translation added — `user_template.py:28-32/:58-62` catch only `IntegrityError`; the crud `HTTPException(400)` reaches FastAPI's handler unchanged → 400. `user_template.py` has zero diff vs HEAD.

**Tests**: `tests_user_template_contract.py` (untracked) — 20 tests, G25 pattern (real `api_router` + `get_db` override + `jwt.get_secret_key` + `xray.hosts={}` + minted admin tokens, ProxyInbound rows seeded):
- A auth: 401 no token, non-sudo write 403, non-sudo read OK, real-path check
- B POST: valid echo 200; unknown tag 400 + parity; **zero-rows proof** (count==0); valid+unknown mix 400 zero-rows; dup 409; 65-char 422
- C GET by id echo / 404; list pagination
- D PUT invalid tag 400 + no mutation (row name/inbounds unchanged); valid 200; 404
- E DELETE 200 + row gone; 404

**Verify**: 461 passed (=441 baseline + 20), 0 failed; warnings = 4 site-packages only, no new app line; `py_compile` clean.

**Diff**: only `tests_user_template_contract.py` untracked; `crud.py` 421-line working-tree diff is pre-existing (guard hunks at :1191-1199/:1235-1243 included); `user_template.py` unchanged.

**Deviations** (documented in test docstring): DELETE 200 bodyless; POST/PUT 200 not 201; 409 detail wording; echo tests use `PG_TS` since response validation drops tags absent from `xray_config.json`.
