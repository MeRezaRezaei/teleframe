# Subagent report `ses_f27ac3bc6ffe4Eve45sJPPsoWl`

- agent: `Code Reviewer`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27aff8b5ffeI8O9WSV1UacMzF`
- title: Audit subscription dependency paths (@Code Reviewer subagent)
- started: 2026-09-25T11:29:23Z
- messages: 70
- tokens in/out/reasoning: 563330/20115/30726

---

## Review summary

Found **two novel, reachable issues** outside G1–G72 and the standing report pool. No files were changed; this was a static-only review.

### 🔴 Subscription revocation can be bypassed by same-second timestamp rounding

**Locations:**
- `app/models/user.py:332-339`
- `app/utils/jwt.py:60-70`, `:115-120`
- `app/db/crud.py:666-687`
- `app/dependencies.py:71-86`

**Call chain:**

1. `UserResponse.validate_subscription_url()` mints a legacy token with `create_subscription_token()`.
2. Token issuance stores `ceil(time.time())` at `jwt.py:61`, potentially placing the token timestamp up to one second in the future.
3. Revocation stores a microsecond-precision `utcnow()` at `crud.py:677`.
4. `get_validated_sub()` rejects only when `sub_revoked_at > token_created_at` at `dependencies.py:83-84`.

Example timeline:

```text
12:00:00.100  token created; stored created_at = 12:00:01
12:00:00.200  subscription revoked; sub_revoked_at = 12:00:00.200
comparison: 12:00:00.200 > 12:00:01 == False
```

The previously issued token remains accepted. The subscription route can then return the user’s current, rotated proxy settings, undermining the intended revocation boundary.

**Suggestion:** use a stable token/revocation version or preserve sub-second issuance ordering. A naïve `floor()` change alone can break the `_from_7` fallback because a newly created user may have a more precise `created_at` than the token. Add a regression test with frozen sub-second timestamps; current tests only cover hour-separated cases (`tests_subscription_router.py:300-324`).

---

### 🟡 `client_type` validation accepts suffix matches and causes a committed 500

**Locations:**
- `app/routers/subscription.py:24-61`, `:256-290`
- `app/db/crud.py:690-706`
- `tests_subscription_router.py:816-823`

`Path(pattern="sing-box|clash-meta|clash|outline|v2ray|v2ray-json")` is not anchored. A value such as `clash-bogus` satisfies the `clash` alternative under Pydantic regex validation.

The route then:

1. Commits `sub_updated_at` and `sub_last_user_agent` at `subscription.py:269` / `crud.py:702-705`.
2. Calls `client_config.get(client_type)` at `subscription.py:281`.
3. Receives `None` for `clash-bogus`.
4. Raises an unhandled exception while indexing `config["config_format"]` at `:284`.

The existing test only covers `bogus-client`, which is fully rejected as 422.

**Suggestion:** use an exact `Literal`/enum or anchor the pattern, and ideally resolve/validate the configuration before committing tracking state. Add a test asserting `clash-bogus` returns 422 and does not modify subscription tracking.

Malformed-token parsing remains excluded because it is signature-gated and covered by the standing static-secret finding.

`nmem-skill-used: brain`
