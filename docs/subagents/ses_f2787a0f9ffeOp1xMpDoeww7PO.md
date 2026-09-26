# Subagent report `ses_f2787a0f9ffeOp1xMpDoeww7PO`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f278b1123ffeuKDbgBTN6Ddf0w`
- title: Verify audit candidates (@explore subagent)
- started: 2026-09-25T12:09:22Z
- messages: 59
- tokens in/out/reasoning: 174201/11470/9543

---

Completed the remaining log-source check. Both findings are confirmed.

## Finding 1: Unanchored subscription client-type pattern

**Severity:** Low / P3  
**Confidence:** High

- Route: `/home/me/Documents/projects/Marzban/app/routers/subscription.py:256-262`
- Validation pattern: `sing-box|clash-meta|clash|outline|v2ray|v2ray-json`
- FastAPI forwards the pattern unchanged to Pydantic, whose string validation uses regex search rather than full-string matching.
- Starlette’s default path converter accepts any non-slash segment: `[^/]+`.
- Exact dictionary lookup occurs at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:281`, followed by `config["config_format"]` at line 284.

Example reachable inputs:

```text
/sub/<valid-token>/clash-extra
/sub/<valid-token>/foo-v2ray
/sub/<valid-token>/outlinefoo
```

These pass validation because they contain a matching substring, but `client_config.get(client_type)` returns `None`, causing a `TypeError` and HTTP 500.

The tracking write happens first at line 269 and commits in `/home/me/Documents/projects/Marzban/app/db/crud.py:702-706`, so malformed requests can still update the user’s subscription timestamp and user agent.

No authentication bypass was found; a valid subscription token is required. Existing tests at `/home/me/Documents/projects/Marzban/tests_subscription_router.py:778-823` cover exact valid values and one unrelated invalid value, but not partial matches.

Minimal remediation: anchor the expression, for example `^(?:sing-box|clash-meta|clash|outline|v2ray|v2ray-json)$`, or validate against an exact enum/membership set.

---

## Finding 2: WebSocket interval accepts invalid and non-finite values

**Severity:** Medium  
**Confidence:** High  
**Affected routes:**

- `/home/me/Documents/projects/Marzban/app/routers/core.py:33-76`
- `/home/me/Documents/projects/Marzban/app/routers/node.py:101-148`

Both routes reject only conversion failures and values greater than 10. The error text says the interval must be greater than zero, but there is no lower-bound or finite-value check.

| Input | Behavior |
|---|---|
| Missing, empty, `0`, `-0` | Treated as false; logs are sent immediately without batching |
| Negative finite value | Treated as enabled and flushed immediately once cache exists |
| `-inf` | Accepted and behaves like a negative interval |
| `NaN` | Accepted; flush comparisons are always false, so logs accumulate without being sent |
| `+inf` | Rejected by `interval > 10` |

The `NaN` case is the significant availability issue. Both routes append to an uncapped local `cache` string:

- Core: `/home/me/Documents/projects/Marzban/app/routers/core.py:46,69-71`
- Node: `/home/me/Documents/projects/Marzban/app/routers/node.py:114,141-143`

The underlying Xray log buffers are capped at 100 entries, but that does not cap the route-level `cache`:

- `/home/me/Documents/projects/Marzban/app/xray/core.py:24,87-94`
- `/home/me/Documents/projects/Marzban/app/xray/node.py:254-264,462-473`

Therefore, a long-lived authenticated WebSocket with `interval=NaN` and sustained log production can grow per-connection memory without sending data. Negative/zero values primarily disable the intended batching delay and can increase send frequency.

Both endpoints require an authenticated sudo admin:

- Core: `/home/me/Documents/projects/Marzban/app/routers/core.py:20-31`
- Node: `/home/me/Documents/projects/Marzban/app/routers/node.py:82-93`

Existing WebSocket tests at `/home/me/Documents/projects/Marzban/tests_ws_log_streams_session.py:180-217` cover authentication and session lifetime only. The dashboard uses the normal `interval=1` at `/home/me/Documents/projects/Marzban/app/dashboard/src/components/CoreSettingsModal.tsx:85-100`, so this is primarily a manually triggered or malformed-client issue.

Recommended validation:

```python
if not math.isfinite(interval) or not 0 < interval <= 10:
    reject interval
```

## Status

- No files were modified.
- No tests or application/runtime commands were executed.
- The `.brain` records reviewed cover the separate subscription tracking and WebSocket session-lifetime fixes, not either malformed-input case.
