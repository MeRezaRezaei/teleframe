# Subagent report `ses_f32002d00ffe6F8uN0WS7cq5Qq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Guard TLS singleton deref (@general subagent)
- started: 2026-09-23T11:21:30Z
- messages: 9
- tokens in/out/reasoning: 93656/4312/404

---

**Fix** (app/routers/node.py:46-47):
```python
- tls = crud.get_tls_certificate(db)
- return NodeSettings(certificate=tls.certificate)
+ tls = crud.get_tls_certificate(db)
+ return NodeSettings(certificate=(tls.certificate if tls else ""))
```

**Tests appended** (Group E):
- `test_get_node_settings_empty_tls_returns_200_with_empty_certificate` — fresh empty `tls`, sudo token → 200, `certificate == ""`
- `test_get_node_settings_seeded_tls_echoes_certificate` — TLSRow(id=1, key, cert="known-test-cert") → 200, echoed
- `test_get_node_settings_non_sudo_is_forbidden` — non-sudo token, **empty TLS** → 403 "You're not allowed"

**Verify**: suite `552 passed` (549+3), 0 failed; warnings 4× site-packages only (apscheduler/passlib/lark), no app-code; py_compile clean; node.py diff = 1 insertion/1 deletion (expression only).

**Tests count**: 16 → 19. Deviations: tests_node_contract.py:66 adds `TLS` import line (needed to seed; no existing test modified).
