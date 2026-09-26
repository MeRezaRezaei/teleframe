# Subagent report `ses_f31c8ce57ffeGieLEzAnNDhtni`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Bootstrap JWT secret row (@general subagent)
- started: 2026-09-23T12:21:58Z
- messages: 21
- tokens in/out/reasoning: 86539/8664/0

---

**G47 JWT singleton — done.**

**RED fail (unmodified source):**
```
E AttributeError: 'NoneType' object has no attribute 'secret_key'
app/db/crud.py:969: AttributeError
```
(2 failed: bootstraps + auth_roundtrip; seeded-row passed pre-fix)

**Fix (crud.py only):**
```python
    jwt_secret = db.query(JWT).first()
    if jwt_secret is None:
        jwt_secret = JWT(secret_key=os.urandom(32).hex())
        db.add(jwt_secret)
        db.commit()
    return jwt_secret.secret_key
```
(+`import os`; mirrors migration 9d5a518ae432:29 `os.urandom(32).hex()`)

**Tests** (`tests_jwt_singleton_contract.py`, untracked):
- `test_get_jwt_secret_key_bootstraps_on_empty_table` — 64-hex via `re.fullmatch`, row persisted, 2nd call identical, count==1
- `test_get_jwt_secret_key_auth_roundtrip` — patch `app.db.GetDB`→test session + `cache_clear`; real `create_admin_token`/`get_admin_payload` decode to "testuser"/is_sudo
- `test_get_jwt_secret_key_echoes_seeded_row` — known `"b"*64` echoed, no overwrite

**Verify:** file `3 passed`; suite `555 passed` (552+N), 0 failed; warnings=4, all site-packages, no app line; `py_compile` clean.

**crud.py diff counts:** +286/−157 against HEAD — pre-existing parallel-agent drift (reformat + G42/45/46 hunks). My delta = `+import os` + bootstrap hunk (diff hunk `@@ -899,7 +967,12 @@`), nothing else. **Finding (grep):** zero existing suites drive `get_jwt_secret_key`; all 8 pin `jwt.get_secret_key`. **Deviations:** none to spec; noted `record_node_usages`/`safe_execute` pattern from brief is absent in this fork — mirrored file's canonical `db.add`+`db.commit` style instead.
