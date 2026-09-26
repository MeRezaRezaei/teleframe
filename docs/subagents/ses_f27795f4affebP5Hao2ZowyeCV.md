# Subagent report `ses_f27795f4affebP5Hao2ZowyeCV`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f277dc11bffem4n0WdQTcp2WFk`
- title: Audit subscription route tests (@explore subagent)
- started: 2026-09-25T12:24:56Z
- messages: 6
- tokens in/out/reasoning: 28515/10474/26600

---

# Read-only audit report

Scope: only the four requested root test files were audited, with the six requested application files used for current source mapping. No files were edited or created; no tests, Git, or network commands were run; `.brain` was not read.

All line ranges below refer to the current files.

## 1. Collection characteristics

| Test file | Top-level test functions | Expanded pytest cases | Collection behavior |
|---|---:|---:|---|
| `/home/me/Documents/projects/Marzban/tests_subscription_router.py` | 39 | 44 | Pytest fixtures, `monkeypatch`, `pytest.raises`, and one six-case `parametrize` block |
| `/home/me/Documents/projects/Marzban/tests_subscription_forgery.py` | 7 | 7 | Pytest fixtures, `monkeypatch`, and `pytest.raises` |
| `/home/me/Documents/projects/Marzban/tests_subscription_tz.py` | 2 | 2 | Plain test functions/asserts; no Pytest import or fixtures |
| `/home/me/Documents/projects/Marzban/tests_subscription_page_tz.py` | 3 | 3 | Plain test functions/asserts; no Pytest import or fixtures; direct script entry point |
| **Total** | **51** | **56** | — |

- None of the four filenames matches Pytest’s default `test_*.py` or `*_test.py` discovery patterns because they begin with `tests_`. They are collectible when passed explicitly or when project configuration includes `tests_*.py`.
- No `@pytest.mark.skip`, `skipif`, `xfail`, or `pytestmark` appears in any of the four files.
- The only marker is `/home/me/Documents/projects/Marzban/tests_subscription_router.py:L778-L788`, `@pytest.mark.parametrize`.
- `/home/me/Documents/projects/Marzban/tests_subscription_page_tz.py:L105-L109` is the only direct-execution main block. Direct execution calls all three page tests. The other three files have no main block.

## 2. Helpers, fixtures, scenario blocks, and main blocks

### `/home/me/Documents/projects/Marzban/tests_subscription_router.py`

- `L1-L77` — module contract/branch-map prose; non-executable context.
- `L78-L108` — imports, module constants, `SECRET`, `_REAL`, `_DAY`.
- `L111-L112` — `_dts(ts)`: converts epoch time to naive UTC.
- `L115-L121` — `CUSTOM_JSON_FLAGS`: the five route configuration flags patched by tests.
- `L129-L140` — `db_session` fixture: real in-memory SQLite, `Base.metadata.create_all`, cleanup/disposal.
- `L143-L147` — `fixed_jwt_secret`: patches `app.utils.jwt.get_secret_key` to return `SECRET`.
- `L150-L153` — `custom_json_off`: sets all five subscription-router JSON flags to `False`.
- `L156-L158` — `gen_calls`: list fixture.
- `L161-L175` — `fake_generate`: patches `sub_mod.generate_subscription`, records `user`, `config_format`, `as_base64`, and `reverse`, returns `CONF:<format>`.
- `L178-L196` — `_FakeUserResponse`: carrier whose `model_validate` returns only `username`, `used_traffic`, `data_limit`, and `expire`.
- `L199-L201` — `fake_user_response`: patches `sub_mod.UserResponse` to `_FakeUserResponse`.
- `L204-L217` — `_make_user`: creates and commits an active ORM `User`.
- `L220-L221` — `_legacy_token`: calls the real imported `create_subscription_token`.
- `L224-L228` — `_jwt_token`: directly encodes an HS256 JWT with optional `exp`.
- `L231-L236` — `_make_client`: creates `FastAPI`, includes the real router, overrides `get_db` with the real session, and overrides `deps.get_validated_sub` with the supplied object.
- Scenario labels:
  - Group A: `L239-L242`
  - Group B: `L364-L366`
  - Group C: `L628-L630`
  - Group D: `L657-L659`
  - Group E: `L705-L707`
  - Group F: `L773-L775`

The `get_validated_sub` override in `_make_client` means router tests using `_make_client` do not decode the path token or exercise token-to-user resolution. The token string only selects the route.

### `/home/me/Documents/projects/Marzban/tests_subscription_forgery.py`

- `L1-L45` — security/regression prose; non-executable context.
- `L46-L80` — imports, `SECRET`, `CONSTANT`, `_REAL`, `_DAY`.
- `L83-L84` — `_dts(ts)`.
- `L87-L98` — `_legacy_forge(username, ts)`: independently constructs a legacy token signed with `CONSTANT`; it does not call the source token factory.
- `L101-L108` — `_jwt_forge(username, iat)`: independently constructs an HS256 JWT signed with `CONSTANT`.
- `L111-L124` — `_make_user`.
- `L127-L138` — `db_session` fixture.
- `L141-L143` — `fixed_jwt_secret`.
- Group A label: `L146-L148`.
- `L229-L237` — `_FakeUserResponse` carrier.
- `L240-L252` — `_route_client`: includes the real router, overrides only `get_db`, and patches `UserResponse` and `generate_subscription`; it records generator calls in `gen_rows`.
- Group B label: `L222-L226`.

### `/home/me/Documents/projects/Marzban/tests_subscription_tz.py`

- `L1-L21` — regression prose; non-executable context.
- `L23-L27` — imports.
- `L29-L31` — import-time `NOW_UTC_TS` and `EXPIRE_25H`.
- `L34-L48` — `_run_with_tz(tz)`: temporarily changes `TZ`, calls `time.tzset()`, invokes `setup_format_variables`, and restores the previous environment in `finally`.

### `/home/me/Documents/projects/Marzban/tests_subscription_page_tz.py`

- `L1-L34` — regression prose; non-executable context.
- `L36-L42` — imports, including the real `app.templates.render_template`.
- `L44-L47` — import-time `NOW_UTC_TS`, `EXPIRE_49H`, and `EXPIRE_UNDER_24H`.
- `L50-L58` — `_make_user(expire)`: minimal `SimpleNamespace` user.
- `L61-L76` — `_days_remaining_with_tz(tz, expire)`: renders the real template, extracts `N days remaining` by regex, and restores `TZ`.
- `L105-L109` — direct-execution main block.

## 3. Current source symbols used for mapping

| Absolute source file and symbol | Current range | Test relationship |
|---|---:|---|
| `/home/me/Documents/projects/Marzban/app/dependencies.py::validate_dates` | `L39-L56` | Exercised indirectly by real `/usage` route tests |
| `/home/me/Documents/projects/Marzban/app/dependencies.py::get_validated_sub` | `L67-L86` | Direct unit coverage in auth/forgery tests; bypassed by router tests using `_make_client` |
| `/home/me/Documents/projects/Marzban/app/utils/jwt.py::get_secret_key` | `L14-L19` | Reached indirectly, but its body is patched by every token fixture |
| `/home/me/Documents/projects/Marzban/app/utils/jwt.py::create_subscription_token` | `L60-L70` | Real factory used by legacy-token tests |
| `/home/me/Documents/projects/Marzban/app/utils/jwt.py::get_subscription_payload` | `L73-L124` | Real decoder exercised by auth and forgery tests |
| `/home/me/Documents/projects/Marzban/app/utils/jwt.py` legacy branch | `L94-L122` | Valid and malformed legacy-token scenarios |
| `/home/me/Documents/projects/Marzban/app/utils/jwt.py` JWT branch | `L80-L93` | Valid, expired, and wrong-access JWT scenarios |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::client_config` | `L24-L61` | Explicit client-type route cases |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::_cmp_ver` | `L66-L75` | Version-gate tests |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::get_subscription_user_info` | `L78-L85` | Response-header construction; explicitly asserted in one UA test |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::user_subscription` | `L88-L230` | UA, HTML, and default-dispatch route tests |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::user_subscription_info` | `L233-L238` | `/info` route test |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::user_get_usage` | `L241-L253` | `/usage` route tests |
| `/home/me/Documents/projects/Marzban/app/routers/subscription.py::user_subscription_with_client_type` | `L256-L291` | Six known client cases plus unknown-path validation |
| `/home/me/Documents/projects/Marzban/app/subscription/share.py::generate_subscription` | `L114-L147` | Not called for real in these tests; router tests replace the imported symbol |
| `/home/me/Documents/projects/Marzban/app/subscription/share.py::setup_format_variables` | `L183-L259` | Direct timezone regression coverage |
| `/home/me/Documents/projects/Marzban/app/templates/__init__.py` environment/global | `L10-L17` | Real `now` global used by page tests |
| `/home/me/Documents/projects/Marzban/app/templates/__init__.py::render_template` | `L20-L21` | Real renderer in page tests; router HTML test patches the router-local alias |
| `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html` expiry calculation | `L84-L92` | Directly rendered and parsed by page tests |
| `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html` links block | `L94-L111` | Skipped by the test’s `SimpleNamespace` status object |

Current source reconciliation: `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L78` currently contains `keys = [get_secret_key()]`; the static constant described in the test-file prose is not present in the current decoder. The timezone-related source lines are also already UTC-aware at `/home/me/Documents/projects/Marzban/app/subscription/share.py:L197` and `/home/me/Documents/projects/Marzban/app/templates/__init__.py:L17`.

---

# 4. `/home/me/Documents/projects/Marzban/tests_subscription_router.py`

## Group A — direct `get_validated_sub` tests

All tests in this group call `/home/me/Documents/projects/Marzban/app/dependencies.py:L67-L86` directly with a real SQLite session. The JWT secret is patched, but token decoding, legacy hashing, PyJWT verification, and real `crud.get_user` calls are not mocked.

- **`test_valid_legacy_token_resolves_user` — `L244-L253`**
  - Parameters/data: active `alice`, `created_at = _REAL - _DAY`, `data_limit=10`; token created through `_legacy_token`.
  - Direct target: `get_validated_sub` plus legacy creation/decode in `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L60-L70,L94-L122`.
  - Expected: `HTTPException` is not raised and the exact same ORM `User` object is returned.
  - Mocking: only `jwt_mod.get_secret_key`; database and CRUD are real.

- **`test_valid_jwt_token_resolves_user` — `L256-L261`**
  - Parameters/data: active `alice`, `created_at = _REAL - _DAY`; JWT with `access="subscription"` and `iat=_REAL-100`.
  - Direct target: JWT branch `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L80-L93`.
  - Expected: exact same ORM user is returned.
  - Mocking: only the secret; real decoder and database lookup.

- **`test_token_shorter_than_15_chars_is_404` — `L264-L268`**
  - Parameter: token `"short_token"`.
  - Direct target: length guard `/home/me/Documents/projects/Mzr/app/utils/jwt.py:L75-L76`, followed by dependency rejection `/home/me/Documents/projects/Marzban/app/dependencies.py:L71-L73`.
  - Expected: `HTTPException.status_code == 404`.

- **`test_garbage_token_is_404` — `L271-L275`**
  - Parameter: token `"garbage!!garbage!!x"`.
  - Direct target: strict base64 decode failure in `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L95-L108`.
  - Expected: `HTTPException.status_code == 404`.

- **`test_jwt_token_with_past_exp_is_404` — `L278-L288`**
  - Parameters/data: active user created one day earlier; JWT `iat = _REAL-200`, `exp = _REAL-300`.
  - Direct target: PyJWT expiration rejection in `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L80-L93`.
  - Expected: `HTTPException.status_code == 404`.
  - The test covers signed JWT expiration only; legacy tokens have no `exp` claim.

- **`test_jwt_token_without_subscription_access_is_404` — `L291-L297`**
  - Parameter: JWT with `access="admin"`, `iat=_REAL-100`.
  - Direct target: access-value check at `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L83-L93`.
  - Expected: `HTTPException.status_code == 404`; no user lookup is needed.

- **`test_sub_revoked_at_after_token_is_404` — `L300-L312`**
  - Parameters/data: token `iat=_REAL-100`; user `sub_revoked_at = now + 1 hour`.
  - Direct target: revocation comparison `/home/me/Documents/projects/Marzban/app/dependencies.py:L83-L84`.
  - Expected: `HTTPException.status_code == 404`.

- **`test_sub_revoked_at_before_token_still_resolves` — `L315-L324`**
  - Parameters/data: user created two days earlier; token `iat=_REAL-100`; `sub_revoked_at = now - 2 hours`.
  - Direct target: non-revoked path at `/home/me/Documents/projects/Marzban/app/dependencies.py:L83-L86`.
  - Expected: exact same ORM user is returned.

- **`test_missing_user_and_valid_fallback_used` — `L327-L332`**
  - Parameters/data: no `alice`; `alice_from_7` created two days earlier; token subject `alice`.
  - Direct target: fallback lookup `/home/me/Documents/projects/Marzban/app/dependencies.py:L75-L79`.
  - Expected: the `_from_7` user is returned.

- **`test_newer_user_and_valid_fallback_used` — `L335-L342`**
  - Parameters/data: `alice` created at `_REAL+10`; `alice_from_7` created two days earlier; token `iat=_REAL-100`.
  - Direct target: `dbuser.created_at > sub["created_at"]` fallback path at `/home/me/Documents/projects/Marzban/app/dependencies.py:L75-L79`.
  - Expected: the older fallback user is returned.

- **`test_fallback_newer_than_token_is_404` — `L345-L353`**
  - Parameters/data: both `alice` and `alice_from_7` created at `_REAL+10`; token `iat=_REAL-100`.
  - Direct target: fallback failure path `/home/me/Documents/projects/Marzban/app/dependencies.py:L77-L81`.
  - Expected: `HTTPException.status_code == 404`.

- **`test_no_user_and_no_fallback_is_404` — `L356-L361`**
  - Parameter: token subject `"ghost"`, `iat=_REAL-100`; no users created.
  - Direct target: missing-user/missing-fallback path `/home/me/Documents/projects/Marzban/app/dependencies.py:L75-L81`.
  - Expected: `HTTPException.status_code == 404`.

## Group B — real route dispatch

All tests in this group invoke the real `user_subscription` route at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L88-L230` through `TestClient`.

Common indirect boundary:

- `_make_client` overrides `deps.get_validated_sub`, so authentication/token decoding is not exercised.
- `UserResponse` is replaced by `_FakeUserResponse`.
- `generate_subscription` is replaced by `fake_generate`.
- `get_db` is real, so `crud.update_user_sub` executes, but most tests do not assert that side effect.
- `custom_json_off` sets all custom JSON flags to `False` unless a row explicitly enables one.

- **`test_ua_clash_meta_yaml_branch` — `L369-L387`**
  - Parameters: user `alice`; `data_limit=888`, `used_traffic=77`, `expire=999`; `User-Agent: Clash.Meta`.
  - Route/source: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L115-L122`; header source `L103-L113` and info helper `L78-L85`.
  - Expected:
    - status `200`;
    - content type starts with `text/yaml`;
    - `content-disposition == 'attachment; filename="alice"'`;
    - exact `subscription-userinfo` value `upload=0; download=77; total=888; expire=999`;
    - one generator call with `config_format="clash-meta"`, `as_base64=False`, `reverse=False`.
  - This is the only UA test that explicitly asserts the complete `subscription-userinfo` header.

- **`test_ua_clash_yaml_branch` — `L390-L403`**
  - Parameter: `User-Agent: Clash`.
  - Route/source: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L124-L128`.
  - Expected: `200`, YAML content type, `config_format="clash"`, `as_base64=False`, `reverse=False`.

- **`test_ua_singbox_json_branch` — `L405-L417`**
  - Subcases, in order: `SFI`, `karing`, `HiddifyNext`, `SFA`.
  - Route/source: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L130-L136`.
  - For every subcase: `200`, JSON content type, `config_format="sing-box"`, `as_base64=False`; generator list is cleared before each request.
  - No `reverse` or content-disposition assertion.

- **`test_ua_outline_json_branch` — `L420-L431`**
  - Parameter: `User-Agent: Shadowsocks`.
  - Route/source: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L138-L144`.
  - Expected: `200`, JSON content type, `config_format="outline"`, `as_base64=False`.

- **`test_ua_default_agent_gets_v2ray_base64` — `L434-L446`**
  - Parameter: no `User-Agent` header.
  - Route/source: default branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L226-L230`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`, `reverse=False`.

- **`test_ua_v2rayn_6_40_and_above_gets_json` — `L449-L462`**
  - Parameters: `USE_CUSTOM_JSON_FOR_V2RAYN=True`; `User-Agent: v2rayN/6.40`.
  - Route/source: v2rayN gate `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L146-L156`; comparator `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L66-L75`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`, `as_base64=False`.

- **`test_ua_v2rayn_just_below_threshold_gets_v2ray` — `L464-L476`**
  - Parameters: custom flag enabled; `v2rayN/6.39`.
  - Route/source: v2rayN lower branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L146-L163`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`.

- **`test_ua_v2rayn_flag_off_falls_through` — `L479-L491`**
  - Parameters: all custom flags off; `v2rayN/6.40`.
  - Route/source: false gate falls through to `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L226-L230`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`.

- **`test_ua_v2rayng_1_8_29_and_above_reverse_false` — `L494-L506`**
  - Parameters: `USE_CUSTOM_JSON_FOR_V2RAYNG=True`; `v2rayNG/1.8.29`.
  - Route/source: first v2rayNG branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L165-L175`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`, `reverse=False`.

- **`test_ua_v2rayng_between_thresholds_reverse_true` — `L509-L521`**
  - Parameters: custom flag enabled; `v2rayNG/1.8.28`.
  - Route/source: second v2rayNG branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L176-L182`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`, `reverse=True`.

- **`test_ua_v2rayng_below_1_8_18_gets_v2ray` — `L524-L536`**
  - Parameters: custom flag enabled; `v2rayNG/1.8.17`.
  - Route/source: v2ray fallback `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L183-L189`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`.

- **`test_ua_streisand_default_flags_emit_v2ray` — `L539-L551`**
  - Parameter: `User-Agent: Streisand`; both relevant custom flags off.
  - Route/source: Streisand default branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L191-L205`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`.

- **`test_ua_streisand_custom_flag_emits_json` — `L554-L566`**
  - Parameters: `USE_CUSTOM_JSON_FOR_STREISAND=True`; `User-Agent: Streisand`.
  - Route/source: Streisand custom-JSON branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L191-L198`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`, `as_base64=False`.

- **`test_ua_happ_1_63_1_and_above_gets_json` — `L569-L581`**
  - Parameters: `USE_CUSTOM_JSON_FOR_HAPP=True`; `User-Agent: Happ/1.63.1`.
  - Route/source: Happ upper branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L207-L217`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`, `as_base64=False`.

- **`test_ua_happ_just_below_threshold_gets_v2ray` — `L584-L596`**
  - Parameters: custom flag enabled; `Happ/1.63.0`.
  - Route/source: Happ lower branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L218-L224`.
  - Expected: `200`, text/plain, `config_format="v2ray"`, `as_base64=True`.

- **`test_ua_happ_flag_off_falls_through` — `L599-L609`**
  - Parameters: all custom flags off; `User-Agent: Happ/1.70.0`.
  - Route/source: false Happ gate falls through to `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L226-L230`.
  - Expected: `200`, text/plain, `config_format="v2ray"`.
  - It does not assert `as_base64` or `reverse`.

- **`test_ua_custom_json_default_flag_opens_all_gates` — `L612-L625`**
  - Parameters: `USE_CUSTOM_JSON_DEFAULT=True`; `User-Agent: v2rayN/6.40`.
  - Route/source: default-flag OR gate `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L146-L156`.
  - Expected: `200`, JSON, `config_format="v2ray-json"`.
  - It does not assert base64 or reverse.

## Group C — HTML Accept branch

- **`test_html_accept_renders_template_not_config` — `L633-L654`**
  - Parameters: `Accept: text/html`, `User-Agent: Clash`; local `fake_render` records `(template, context)` and returns fixed HTML.
  - Direct target: early HTML branch `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L99-L101`.
  - Expected: `200`; mocked HTML appears in response; template argument equals `sub_mod.SUBSCRIPTION_PAGE_TEMPLATE`; context `user.username == "alice"`; `fake_generate == []`.
  - The actual `/home/me/Documents/projects/Marzban/app/templates/__init__.py::render_template` and subscription template are not called because the router-local `render_template` alias is patched.

## Group D — `/info`

- **`test_info_route_shape` — `L662-L703`**
  - Parameters/data: a real `default_user` is created in the database, but `_make_client` receives a separate `info` dictionary containing `username`, `status`, traffic fields, `created_at`, `proxies`, and `inbounds`.
  - Request: `GET /sub/alice-token/info`.
  - Direct target: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L233-L238` and the real `SubscriptionUserResponse` response model referenced there.
  - Expected:
    - status `200`;
    - excluded keys absent: `admin`, `excluded_inbounds`, `note`, `inbounds`, `auto_delete_in_days`;
    - `username == "alice"`;
    - `status == "active"`;
    - traffic and data-limit values preserved;
    - `expire` is still in the future;
    - `subscription_url` present;
    - `links == []`;
    - proxy keys exactly `{"vless"}`.
  - `_make_client` bypasses `get_validated_sub`; `fixed_jwt_secret` and `custom_json_off` do not affect the route. The `default_user` row is setup incidental to the returned dictionary.

## Group E — `/usage`

All five tests invoke the real route and real `validate_dates`; `_make_client` bypasses token validation but supplies a real session for `crud.get_user_usages`.

- **`test_usage_valid_range` — `L710-L725`**
  - Query: `start=2026-09-01T00:00:00`, `end=2026-09-30T00:00:00`.
  - Direct target: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L241-L253`, especially the call at `L249-L251`; date parsing in `/home/me/Documents/projects/Marzban/app/dependencies.py:L39-L56`.
  - Expected: `200`; username `alice`; exactly one usage; `node_name == "Master"`, `node_id is None`, `used_traffic == 0`.

- **`test_usage_missing_dates_defaults` — `L728-L736`**
  - Query: no `start` or `end`.
  - Direct target: default-date logic `/home/me/Documents/projects/Marzban/app/dependencies.py:L45-L52`.
  - Expected: `200` and username `alice`; the test does not inspect returned usage details.

- **`test_usage_invalid_date_format_is_400` — `L739-L748`**
  - Query: `start=not-a-date`, `end=also-bad`.
  - Direct target: `ValueError` handling `/home/me/Documents/projects/Marzban/app/dependencies.py:L41-L56`.
  - Expected: `400` and exact detail `"Invalid date range or format"`.

- **`test_usage_end_before_start_is_400` — `L751-L761`**
  - Query: `start=2026-09-30T00:00:00`, `end=2026-09-01T00:00:00`.
  - Direct target: ordering check `/home/me/Documents/projects/Marzban/app/dependencies.py:L49-L50`.
  - Expected: `400` and exact detail `"Start date must be before end date"`.

- **`test_usage_partial_dates_ok` — `L764-L770`**
  - Query: only `start=2026-09-01T00:00:00`.
  - Direct target: conditional date defaulting `/home/me/Documents/projects/Marzban/app/dependencies.py:L47-L52`.
  - Expected: `200`; no response-body assertion.

## Group F — explicit client type

- **`test_client_type_routes` — decorated block `L778-L814`**
  - Parameterization at `L778-L788`:
    - `("sing-box", "sing-box", "application/json", False)`
    - `("clash-meta", "clash-meta", "text/yaml", False)`
    - `("clash", "clash", "text/yaml", False)`
    - `("outline", "outline", "application/json", False)`
    - `("v2ray", "v2ray", "text/plain", True)`
    - `("v2ray-json", "v2ray-json", "application/json", False)`
  - Request: `GET /sub/tok/{client_type}`.
  - Direct target: map `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L24-L61`, route/path validation and lookup `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L256-L291`, especially `L260-L262` and `L281-L290`.
  - For every subcase: `200`; expected media type; `content-disposition == 'attachment; filename="user_<client_type>"'`; exactly one generator call; expected `config_format`; expected `as_base64`; `reverse is False`.
  - `UserResponse` and `generate_subscription` remain mocked; actual config generation is not covered.

- **`test_client_type_unknown_is_422` — `L816-L823`**
  - Request: `GET /sub/tok/bogus-client`.
  - Direct target: FastAPI `Path(pattern=...)` validation at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L260-L262`.
  - Expected: `422`; `fake_generate == []`.
  - The test does not inspect the validation response body or run real generation.

- **`test_ua_and_client_type_requests_record_fetch` — `L826-L849`**
  - Scenario, in order:
    1. `GET /sub/alice-token/`, `User-Agent: UA-A`; targets the trailing-slash route at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L88-L103`.
    2. `GET /sub/alice-token/v2ray`, `User-Agent: UA-B`; targets the explicit route at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L256-L269`.
  - Expected for both: `200`; `user.sub_last_user_agent` becomes the corresponding UA; `sub_updated_at` is non-null after the first request; after the second, it remains non-null and is `>= first_updated_at`.
  - `crud.update_user_sub` is real through the session. The fake generator and fake `UserResponse` are incidental to the assertions.

---

# 5. `/home/me/Documents/projects/Marzban/tests_subscription_forgery.py`

The test data at `L77` contains the public 64-hex value, but the current decoder at `/home/me/Documents/projects/Mrz/app/utils/jwt.py:L78` accepts only `get_secret_key()`. The test assertions therefore exercise rejection of that literal as the current execution path; the prose’s pre-change constant-fallback scenario is not present in the current source.

## Group A — direct dependency tests

- **`test_legacy_token_forged_with_static_key_is_404` — `L150-L160`**
  - Parameters: active `alice` created 30 days earlier; legacy token built by `_legacy_forge("alice", _REAL-100)` using `CONSTANT`.
  - Direct target: `deps.get_validated_sub` `/home/me/Documents/projects/Marzban/app/dependencies.py:L67-L86`; legacy decoder `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L94-L122`.
  - Expected: `HTTPException.status_code == 404`.
  - Real database/CRUD; only secret lookup is patched.

- **`test_jwt_token_forged_with_static_key_is_404` — `L163-L173`**
  - Parameters: active `alice`; forged JWT with `access="subscription"` and `iat=_REAL-100`, signed with `CONSTANT`.
  - Direct target: JWT decoder `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L80-L93`.
  - Expected: `HTTPException.status_code == 404`.

- **`test_forged_token_past_revoked_at_is_404` — `L176-L190`**
  - Parameters: `alice` created 30 days earlier; `sub_revoked_at=now`; forged legacy token timestamp `_REAL+3600`.
  - Direct source relationships: legacy decoder `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L94-L122`; intended revocation comparison `/home/me/Documents/projects/Marzban/app/dependencies.py:L83-L84`.
  - Expected: `HTTPException.status_code == 404`.
  - The asserted current outcome is the same 404 as the static-key rejection; the test does not independently prove that a validly signed future token reaches the revocation branch.

- **`test_valid_db_secret_token_still_resolves` — `L193-L201`**
  - Parameters: active `alice` created one day earlier; token from the real `create_subscription_token("alice")`.
  - Direct target: factory `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L60-L70`, decoder `L94-L122`, and dependency `/home/me/Documents/projects/Marzban/app/dependencies.py:L67-L86`.
  - Expected: exact same ORM user is returned.
  - The factory is real; only its secret provider is patched.

- **`test_legacy_token_forged_with_unknown_key_is_404` — `L204-L219`**
  - Parameter: legacy token signed with `"f" * 64`; no user setup.
  - Direct target: legacy signature comparison `/home/me/Documents/projects/Marzban/app/utils/jwt.py:L109-L122`.
  - Expected: `HTTPException.status_code == 404`.

## Group B — real route path

`_route_client` at `L240-L252` does not override `get_validated_sub`; the real dependency and database lookup run. It patches only the model and generator surfaces.

- **`test_route_rejects_forged_legacy_token` — `L255-L267`**
  - Parameters: active `alice`; forged legacy token with static `CONSTANT`.
  - Request: `GET /sub/{forged_token}`.
  - Direct target: route `/home/me/Documents/projects/Marzban/app/routers/subscription.py:L88-L230` and real dependency path.
  - Expected: `404`; `gen_rows == []`.
  - `UserResponse.model_validate` and `generate_subscription` would be indirect seams, but rejection occurs before them.

- **`test_route_rejects_forged_jwt_token` — `L269-L277`**
  - Parameters: active `alice`; forged HS256 JWT signed with `CONSTANT`.
  - Request: `GET /sub/{forged_token}`.
  - Direct target: real JWT decode/dependency/route path.
  - Expected: `404`; `gen_rows == []`.
  - No actual template, model conversion, or config generation is reached.

---

# 6. `/home/me/Documents/projects/Marzban/tests_subscription_tz.py`

These are plain functions and can be collected by Pytest when selected, but they do not use Pytest fixtures, markers, or imports.

- **`test_days_left_is_tz_invariant` — `L51-L55`**
  - Scenario: `_run_with_tz("UTC")` followed by `_run_with_tz("Etc/GMT+5")` using the same `EXPIRE_25H` and subscription data.
  - Direct target: `/home/me/Documents/projects/Marzban/app/subscription/share.py:L183-L259`, specifically active expiry logic `L192-L205`.
  - Expected: `str(utc["DAYS_LEFT"]) == str(gmt5["DAYS_LEFT"])`.
  - The test changes host timezone with `time.tzset()` and restores it in `finally`; timezone setup is real, not mocked.

- **`test_days_left_utc_anchor` — `L58-L61`**
  - Scenario: same `EXPIRE_25H` under `TZ=UTC`.
  - Direct target: active expiry branch `/home/me/Documents/projects/Marzban/app/subscription/share.py:L192-L205`.
  - Expected: `int(utc["DAYS_LEFT"]) == 2`.
  - `format_time_left` at `/home/me/Documents/projects/Marzban/app/subscription/share.py:L150-L170` runs as an indirect dependency, but `TIME_LEFT` is not asserted.

Both tests pass `status="active"`, so they exercise the non-`on_hold` branch. They do not assert expiration date, Jalali date, data-limit variables, status text, or on-hold behavior.

---

# 7. `/home/me/Documents/projects/Marzban/tests_subscription_page_tz.py`

These tests call the real Jinja renderer and real subscription template. They do not invoke the subscription HTTP route.

- **`test_remaining_days_tz_invariant_2_days` — `L79-L86`**
  - Scenario: render with `EXPIRE_49H` under `UTC`, then `Etc/GMT+5`.
  - Direct target: template expiry calculation `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html:L84-L92`, using the global `now` defined at `/home/me/Documents/projects/Marzban/app/templates/__init__.py:L17`.
  - Expected: parsed remaining-day values are equal; the assertion message includes both zone results.

- **`test_remaining_days_utc_anchor_2_days` — `L89-L92`**
  - Scenario: render `EXPIRE_49H` under `UTC`.
  - Expected: parsed `remaining_days == 2`.

- **`test_remaining_days_day_boundary_under_24h` — `L95-L102`**
  - Scenario: render `EXPIRE_UNDER_24H`, defined as `NOW_UTC_TS + int(23.9 * 3600)`, under both `UTC` and `Etc/GMT+5`.
  - Expected: the two parsed values are equal.
  - It does not assert the exact numeric value for this boundary case.

Common direct/indirect details:

- `_days_remaining_with_tz` at `L61-L76` extracts the first regex match matching `N days remaining`.
- `_make_user` at `L50-L58` supplies the fields used by the template: `username`, `status.value`, `data_limit`, `used_traffic`, `data_limit_reset_strategy`, and `expire`.
- Because `user.status` is a `SimpleNamespace`, the comparison `user.status == 'active'` at `/home/me/Documents/projects/Marzban/app/templates/subscription/index.html:L94` is false; the link block `L94-L111` is skipped and no links list is required.
- The test renders the actual template and environment; it does not patch `now` or `render_template`.
- Only the days-remaining text is asserted. Other rendered fields and scripts at `L77-L83,L113-L149` are incidental output.

## 8. Direct coverage versus incidental setup

### Directly exercised

- `get_validated_sub`, including:
  - legacy token creation and decoding;
  - JWT decoding;
  - expiration and access checks;
  - missing-user and `_from_7` fallback behavior;
  - revocation timing.
- `validate_dates` through the real `/usage` route.
- `user_subscription` dispatch, HTML Accept precedence, response media types, and selected headers.
- `user_subscription_info` and the real `SubscriptionUserResponse` serialization.
- `user_subscription_with_client_type`, its path pattern, `client_config` lookup, and response construction.
- `setup_format_variables`’ active-expiry `DAYS_LEFT` calculation.
- The real `render_template` environment and `subscription/index.html` remaining-days expression.

### Mocked or indirect only

- The body of `get_secret_key` is never real; `get_secret_key` is patched in all token tests.
- All router tests using `_make_client` bypass real `get_validated_sub` token resolution.
- Router tests replace the real `UserResponse`; the real `UserResponse` validators and model side effects are not exercised.
- Router and forgery route tests replace `generate_subscription`; real `/home/me/Documents/projects/Marzban/app/subscription/share.py:L114-L147` is not called.
- Router HTML tests replace `sub_mod.render_template`; only the page-timezone file renders the actual template.
- `crud.update_user_sub` runs in route tests, but only the final record-fetch test asserts its persisted effects.
- `default_user` creation in `/info` is not the object returned by the route.
- Response headers other than those explicitly asserted are constructed but not verified.
- Timezone environment changes in the two timezone files are controlled setup/teardown around real code, not mocked behavior.
