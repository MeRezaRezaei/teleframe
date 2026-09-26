# Subagent report `ses_f333ad85affeIWQpT6s519N1U6`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix update_admin truthiness (@general subagent)
- started: 2026-09-23T05:37:47Z
- messages: 42
- tokens in/out/reasoning: 84435/21889/0

---

Done.

**Fix (crud.py:1035,:1043,:1045):**
- `if modified_admin.is_sudo:` → `if modified_admin.is_sudo is not None:`
- `if modified_admin.telegram_id:` → `if "telegram_id" in modified_admin.model_fields_set:`
- `if modified_admin.discord_webhook:` → `if "discord_webhook" in modified_admin.model_fields_set:`

**Tests:** `tests_admin_contract.py` — 33 tests, groups A (falsy-valid PUT: demotion/clear/set/password), B (PUT gating: 404/401/403/other-sudoer-403), C (create echo/409/403), D (current + list filter/pagination), E (usage reset/get/404), F (disable/activate w/ neutered xray restart + DB status), G (mounted paths + DELETE).

**Proofs:** is_sudo=false self-PUT → row `False`; telegram_id=12345 → null PUT → row `None`; webhook → null PUT → `None`.

**Suite:** 510 passed (`477+33`), 0 failed; warnings = 4 site-packages only, 0 app-code; py_compile clean; crud diff = 3 guard flips (rest is parallel-agent reformat, pre-existing); test file untracked.

**Deviation** (crud.py:1043,:1045): literal `is not None` can never null-clear — `None is not None` is False, so a null body left `12345` stale (verified empirically). Presence-check `model_fields_set` is the only mechanism distinguishing explicit-null (clears) from omitted (unchanged); doc'd in-`tests_admin_contract.py` header. Demotion of *another* sudoer is API-blocked (admin.py:84-88), so demotion test uses self.
