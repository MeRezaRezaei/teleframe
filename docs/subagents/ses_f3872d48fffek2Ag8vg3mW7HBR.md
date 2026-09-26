# Subagent report `ses_f3872d48fffek2Ag8vg3mW7HBR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 9 criteria (@general subagent)
- started: 2026-09-22T05:18:32Z
- messages: 7
- tokens in/out/reasoning: 56141/8086/0

---

## Independent Verification Report — Goal 9 (`compose_xhttp_host` tests)

### CHECK 1 — File, coverage, real-function wiring
**(a) File exists** — **PASS**
> `-rw-r--r-- 1 me me 12715 Sep 22 07:17 tests_compose_xhttp_host.py`; `git status` shows `?? tests_compose_xhttp_host.py` (untracked, root).

**(b) 27 tests, all groups covered** — **PASS**
- Total `grep -nE "def test_" | wc -l` → **27**.
- A: `test_str_alpn_comma_split_flatten` (:69), `test_list_alpn_nested_commas_flatten` (:76) — string AND list forms.
- B: `test_cert_pem_without_newline` (:101) → `assertEqual(tls_settings["certificates"], [{"usage": "verify", "certificate": [CERT_PEM_N]}])` and `assertIs(tls_settings["disableSystemRoot"], True)`; `test_cert_pem_with_newline_identical` (:114).
- C: `test_none_security_no_tls_settings` (:142), `test_reality_security_no_tls_settings` (:146) — `assertNotIn("tlsSettings", dl)`.
- D: `test_tls_settings_none_skipped` (:151), `test_tls_settings_string_skipped` (:162).
- E: `test_slash_path_filled` (:177), `test_empty_path_filled` (:187), `test_none_path_filled` (:196), `test_missing_mode_filled_from_out` (:224), `test_empty_mode_filled` (:229).
- F: `test_extra_omitted_inherits_minus_download_settings` (:251), `test_extra_explicit_preserved` (:260).
- G: `test_mode_resolution_host_override` (:277) + `test_alpn_and_cert_combined` (:313).

**(c) Imported + called** — **FAIL** (see quote)
> Import: `from app.subscription.share import compose_xhttp_host` (:36) ✓. But `grep -c "compose_xhttp_host("` → **1**: the only call site is :59 inside helper `compose()` (`return compose_xhttp_host(inbound, host or {}, path=path, ...)`), which all 27 tests route through. Grep matching `compose_xhttp_host` yields only 4 lines (2 docstring, 1 import, 1 call) — **fails the ">= 5 call sites" requirement**. Functional intent is met (every test executes the real function), but the stated textual contract is not.

**(d) Test-tree cleanliness** — **PASS** (with caveat)
> `git status --porcelain | grep -iE "test"` → `?? docs/test-run-2026-09-21.log.bak`, `?? docs/test-run-2026-09-21.md`, `?? tests_compose_xhttp_host.py`, `?? tests_pinning_seam.py`. The two test files are exactly the expected ones; the two `docs/` matches are pre-existing Goal 6/7 run documentation (explicitly excluded in scope), not test files.

### CHECK 2 — No app/ or existing test file touched — **PASS**
> `git diff --name-only` app/ entries are exactly the 14 Goal-4 files (app/__init__.py, app/dashboard/__init__.py, app/db/crud.py, app/jobs/{0_xray_core,review_users,send_notifications}.py, app/models/{node,proxy,user,user_template}.py, app/routers/{subscription,user}.py, app/telegram/__init__.py, app/utils/notification.py). None of tests_xhttp.py / tests_xhttp_merge.py / tests_hosts_model.py / tests_hosts_seam.py / tests_cert_extract.py / tests_cert_json.py / tests_cert_link.py / test_e2e_samples.py appear in the diff. Remaining diff entries (`.brain/`, `docs/`, `patch_operations.py`, `requirements.txt`, goal-state json) are pre-existing other-goal changes.

### CHECK 3 — Suite green, canonical command — **PASS**
> `.venv/bin/pytest -q tests_*.py test_e2e_samples.py 2>&1 | tail -2` → `78 passed, 4 warnings in 1.97s`. Warning sources are site-packages only (apscheduler `pkg_resources`, passlib `crypt`, lark `sre_parse`) — none reference app/ code.

### CHECK 4 — Deviations honestly documented — **PASS**
> Whitespace path: `test_whitespace_path_preserved` (:205); docstring `# Deviation: "  " is truthy and != "/", so it is NOT back-filled.` (:206). tlsSettings None→{}: `assertEqual(dl["tlsSettings"], {})` (:158). Reality: `test_reality_security_no_tls_settings` (:146) + docstring `# There is no reality/none-specific hostname/port handling in this function` (:25) and `:253 (setdefault gated)` (:14).

### Cross-check against real seam (`app/subscription/share.py:242-293`)
Verified source at :242: `compose_xhttp_host` matches every asserted branch (resolve_xhttp_mode, merge_xhttp_extra, `security=="tls"` gate, str/list alpn flatten, cert trailing-newline + verify/disableSystemRoot, falsy-or-"/" path backfill, mode backfill, extra-minus-downloadSettings inheritance).

---

**VERDICT: NO-GO** — Suite is green (78 passed), no unrelated files touched, deviations fully documented, and the real function is genuinely driven by all 27 tests; however Check 1(c)'s agreed ">= 5 call sites" contract is unmet (exactly one textual call site at tests_compose_xhttp_host.py:59, via the `compose()` helper), so the deliverable deviates from the stated spec and needs either the criterion waived or the call sites spread across tests.
