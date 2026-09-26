# Subagent report `ses_f2e0056a0ffeCJNSOFPb0kpoiN`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: omni module coverage map (@general subagent)
- started: 2026-09-24T05:59:48Z
- messages: 3
- tokens in/out/reasoning: 14820/2007/0

---

## Test coverage map — `xray-fleet/omni.py`

**1. Function/behavior → tests**

- `api_key()` omni.py:23 → OmniKeyTests.`test_api_key_reads_key_file_and_env_wins` (:257), `.test_import_auto_loads_key_file_from_env_overridable_path` (:275)
- `_urlopen` seam omni.py:20 → every `FakeOmniHTTP`-driven test (both files)
- `list_proxies()` omni.py:51 → OmniPagingAndRegisterTests.`test_list_proxies_paginates_at_api_page_cap` (:225); indirect via `current_global`, `reprox.sync`
- `find_proxy()` omni.py:67 → indirect via `register_proxy`/`sync` tests
- `register_proxy()` omni.py:79:
  - idempotent return (:89-90) → `test_register_idempotent_per_name_no_write` (:239)
  - PATCH repoint (:91-109) → `test_register_repoints_drifted_entry_with_patch` (:245)
  - POST-create (:110-124) → **UNTESTED** (incl. RuntimeError :122; emulator supports POST but no test triggers it)
- `current_global()` omni.py:127 → `test_current_global_reflects_registry_not_fabrication` (:217)
- `shift_global()` omni.py:145 → `test_shift_uses_exactly_the_persisted_id` (:207, true path), `test_shift_aborts_no_recreate_when_slot_proxy_missing` (:187, validation-fail path :156); fresh-start `test_reset_ledger_is_rebuilt_from_live_registry_no_self_create` (:509)
- `_headers()` auth omni.py:31 → **no assertion anywhere** (emulator records headers, never checked); api_key resolution covered above
- `_request()` omni.py:35 → non-200 branch (:48) **UNTESTED**; `timeout=20` (:44) untested

**2. Emulator-only, never matching real API**
Non-200 error codes (401/404/429/5xx) never returned to omni code — the `FakeResp(404)` fallback is unreachable for omni paths. Non-JSON bodies; missing `items` keys; `success:false` PUT responses never exercised.

**3. Real-network-only paths**
Actual `urllib.request.urlopen` sockets/timeout; non-200 status flow (:46-48); register POST-create + `RuntimeError` :122; JSON-parse failure on 200.
