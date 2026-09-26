# Subagent report `ses_f278b1123ffeuKDbgBTN6Ddf0w`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f278e08b8ffeXbcYMNvNCa1bHK`
- title: Audit subscription core models (@explore subagent)
- started: 2026-09-25T12:05:37Z
- messages: 44
- tokens in/out/reasoning: 337013/10387/10417

---

No clarification is needed. The remaining step was the final read-only audit report.

## Confirmed findings

### 1. Unanchored subscription client-type regex can produce a committed 500

**Path:** `/home/me/Documents/projects/Marzban/app/routers/subscription.py:256-286`

`client_type` is declared with:

```python
pattern="sing-box|clash-meta|clash|outline|v2ray|v2ray-json"
```

Under the pinned Pydantic/FastAPI behavior, string `pattern` validation uses regex-search semantics rather than requiring the entire path segment to match. Values such as:

- `clash-extra`
- `foo-v2ray`
- `outlinefoo`

can therefore pass validation.

The route then:

1. Commits subscription tracking metadata at `/home/me/Documents/projects/Marzban/app/routers/subscription.py:269`.
2. Looks up the exact key with `client_config.get(client_type)` at line 281, receiving `None`.
3. Subscripts the result at lines 284-286, causing a `TypeError` and HTTP 500.

The tracking write is committed by `/home/me/Documents/projects/Marzban/app/db/crud.py:702-706`, so a malformed request can still update `sub_updated_at` and `sub_last_user_agent` before the failure.

- **Severity:** Low / P3
- **Confidence:** High
- **Authentication:** A valid subscription token is still required; this is not an authentication bypass.
- **Suggested fix:** Require a full-string match, such as an anchored alternation, or use a `Literal`/explicit membership check. Validate the configuration before mutating subscription metadata.
- **Test gap:** Existing tests cover the six valid values and `bogus-client`, but not partial matches.

### 2. WebSocket log-stream interval accepts invalid values; `NaN` can grow the cache indefinitely

**Paths:**

- `/home/me/Documents/projects/Marzban/app/routers/core.py:33-76`
- `/home/me/Documents/projects/Marzban/app/routers/node.py:101-148`

Both routes parse `interval` with `float()` but only reject values greater than 10:

```python
if interval > 10:
    ...
```

The error message claims the interval must be positive, but the code also accepts:

- `interval=0`, which is treated as if no interval was supplied because zero is falsey.
- Negative values, which enter batching mode but make the elapsed-time comparison immediately true.
- `interval=nan`, because `nan > 10` is false.

For `nan`, the flush condition at lines 50-56 / 122-128 is always false, while the append branch at lines 69-71 / 141-143 continues accumulating every log in `cache`. A sufficiently active log source can therefore cause unbounded memory growth in the WebSocket coroutine.

- **Severity:** Medium
- **Confidence:** High
- **Suggested fix:** Require finite values and enforce `0 < interval <= 10`, for example with `math.isfinite()` plus a lower-bound check. Treat omitted and empty intervals separately.
- **Test gap:** The inspected WebSocket stream test focuses on releasing the database session; it does not cover invalid interval values.

## Audit status

- No other findings passed the novelty and prior-goal exclusion filters.
- Finding 1 is distinct from the completed subscription-tracking change: that change added the metadata write, while this finding identifies the write being committed before an unhandled lookup failure.
- Finding 2 is distinct from the completed WebSocket session-lifetime fix: that addressed database connection retention, not interval validation.
- No files were modified.
- No tests or runtime services were executed under the read-only constraint.
