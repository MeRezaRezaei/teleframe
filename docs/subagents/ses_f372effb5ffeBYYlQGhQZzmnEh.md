# Subagent report `ses_f372effb5ffeBYYlQGhQZzmnEh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Write admin API contract tests (@general subagent)
- started: 2026-09-22T11:12:15Z
- messages: 50
- tokens in/out/reasoning: 335809/37321/0

---

Deliverable complete. `tests_admin_api_contract.py` (45 tests, all passing; full suite 440 passed, 4 baseline warnings, no app/ edits, file untracked).

**What it tests — HTTP-layer contract vs the real mounted router** (`api_router` from `app/routers`, `TestClient`, real `Admin.get_current` auth with minted tokens; only seam = `get_db` override + documented globals monkeypatched: `jwt.get_secret_key`, `xray.operations.*` stubs, `xray.hosts={}`).

- Auth: 401s for no/garbage/unknown-admin tokens, real seeded-admin pass (tests_admin_api_contract.py:194-226)
- Create (user.py:25-75): 200+full body, 409 duplicate, 400 disabled-protocol, 422 explicit `proxies:{}`, owner set on row (228-319)
- List/list-one (get_users/user.py:252): filter/sort/pagination/404s (321-476)
- Modify (put): row update, 404, 400/422 validation, disable-status (478-547)
- Delete, reset_usage, revoke_sub (id rotation + sub_revoked_at), set-owner (move/unknown-404/non-sudo-403), active-next, usage (549-746)
- Admin scoping: sudo vs non-sudo isolation, cross-admin 403s (747-825)

**Deviations captured in docstring for the ledger:** POST creates return 200 (no 201); disabled-protocol detail stringifies `ProxyTypes.VMess`; omitted `proxies` bypasses the validator → 500 + committed proxyless row (real bug); `active-next` applies the plan but always 404s (real dead-ended route) — tests lock the DB-effect contract instead.
