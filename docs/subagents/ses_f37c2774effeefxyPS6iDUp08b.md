# Subagent report `ses_f37c2774effeefxyPS6iDUp08b`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Verify Goal 19 criteria (@general subagent)
- started: 2026-09-22T08:31:11Z
- messages: 8
- tokens in/out/reasoning: 7920/4583/0

---

All checks verified. Here is the report.

---

## VERIFICATION REPORT — Goal 19 (subscription contract tests)

### CHECK 1 — File, coverage, real-code wiring: **PASS**

**(a)** File exists, untracked, root:
> `-rw-r--r-- 1 me me 32230 Sep 22 10:27 tests_subscription_router.py` (present in `git status` as `?? tests_subscription_router.py`)

**(b)** Count + groups: 38 `def test_` + 1 parametrize (:787) → **43 collected**. Groups A–F all present:
> A `:253-369` — `test_valid_legacy_token_resolves_user`, `test_jwt_token_with_past_exp_is_404`, `test_sub_revoked_at_after_token_is_404` / `...before...still_resolves`, `test_missing_user_and_valid_fallback_used`; B `:378-621` — `test_ua_clash_yaml_branch`, `test_ua_singbox_json_branch`, `test_ua_v2rayn_6_40_and_above_gets_json` / `...just_below..._gets_v2ray`, `test_ua_v2rayng_1_8_29_and_above_reverse_false` / `...between_thresholds_reverse_true` / `...below_1_8_18_gets_v2ray`, `test_ua_streisand_...`, `test_ua_happ_1_63_1_and_above_gets_json`; C `:642` `test_html_accept_renders_template_not_config`; D `:671` `test_info_route_shape`; E `:719-773` `test_usage_...` + 400s; F `:798` `test_client_type_routes` (content-type/disposition) + `...unknown_is_422`.

**(c)** Real wiring: 28 refs to `get_validated_sub|TestClient|app.routers.subscription`; docstring `:4` "token-decode auth get_validated_sub app/dependencies.py:67-86", direct calls `deps.get_validated_sub(token, db_session)`, deps patched on module globals via `monkeypatch.setattr(sub_mod, "USE_CUSTOM_JSON_FOR_V2RAYN", True)` / `dependency_overrides[deps.get_validated_sub]` (:244).

**(d)** `git status --porcelain | grep -iE "test"` = exactly 8 prior test files + `tests_subscription_router.py` (9 untracked) + 2 docs notes (`docs/test-run-2026-09-21.md`, `.log.bak`). Nothing else.

### CHECK 2 — No app/ or existing test touched: **PASS**
> `git diff --name-only | grep -E "tests?_"` → empty (exit 1). app/ diff = 21 files, all Goal-4(14) + G16 db/ `crud.py models.py` + G17 `utils/helpers.py` + G18 `record_usages.py reset_user_data_usage.py jwt.py templates/__init__.py`; no NEW app file, no existing test in diff.

### CHECK 3 — Suite green canonical + warnings: **PASS**
**(a)**
> `313 passed, 64 warnings, 33 subtests passed in 3.11s` (0 failed).

**(b)** Warning comparison — summary contains only **baseline** lines (apscheduler, passlib, lark site-packages, tests_user_crud→proxy.py:63 = 60); total 60+3 = **64 = baseline**. No `jwt.py` utcfromtimestamp, `subscription.py` LooseVersion, or distutils lines appear → filterwarnings effective, zero new app-code warning lines.
**(c)**
> `:110 pytestmark = pytest.mark.filterwarnings` with `:106-109` comment: "two PRE-EXISTING deprecation sites inside app code (distutils LooseVersion at subscription.py:139/158/165/200, datetime.utcfromtimestamp at jwt.py:88/117)".

### CHECK 4 — Deviations honestly documented: **PASS**
> `:56` "Subscription tokens carry NO exp claim"; `:60` "created_at resolution uses datetime.utcfromtimestamp (naive UTC … no tz conversion)"; `:63` "v2rayN 'just below' threshold is LooseVersion("6.40")"; `:66` "v2rayNG has a THREE-way gate"; `:76-79` + `:106-109` filterwarnings rationale (8 distinct deviations ≫ 3).

---

**FINAL VERDICT: GO** — All 4 checks PASS with quoted evidence; residual note for next goal: driving the real handlers surfaced two pre-existing app-code deprecated sites (`jwt.py` utcfromtimestamp, `subscription.py` LooseVersion) which are suppressed in-test via filterwarnings and should be migrated in a subsequent goal.
