# Subagent report `ses_fa21fbd3effergWs3JBRJ5jZ1p`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-low","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa224f4e0ffeTg5nG8ydmrr1wf`
- title: Research fallback/resilience for proxies (@explore subagent)
- started: 2026-09-01T16:49:33Z
- messages: 12
- tokens in/out/reasoning: 218004/6266/0

---

I now have all the data needed. Here is the complete findings report.

---

## Complete Findings Report

### 1. `checkFallbackError()` -- `/opt/OmniRoute/open-sse/services/accountFallback.ts:1484-1958`

**Signature** (line 1484):
```ts
export function checkFallbackError(
  status, errorText, backoffLevel, _model, provider, headers,
  profileOverride, structuredError, rotation
)
```

**Proxy-aware logic**: The function itself contains **no direct proxy-aware logic**. It does not reference proxy state, proxy URLs, or egress IPs. Its role is purely to classify an error (status code + error text + headers + structured error) into a fallback decision with cooldown timing. Proxy awareness is handled upstream in the caller chain (`markAccountUnavailable` in `auth.ts`) and downstream in `applyEgressIpLockout`.

**429 handling** (multiple paths):
- **Gemini-specific 429** (lines 1679-1696): Classifies by metric (RPD=QUOTA_EXHAUSTED, RPM/TPM=RATE_LIMIT_EXCEEDED) using both upstream text and local per-model counters.
- **Credits exhausted** (lines 1698-1706): 1h cooldown, `creditsExhausted: true`.
- **Daily quota exhausted** (lines 1708-1719): Locks until next UTC midnight.
- **Subscription/weekly/session quota** (lines 1721-1744): Delegated to `quotaTextCooldowns.ts`.
- **Provider-specific rule match** (lines 1817-1891): Consults `providerRuleRegistry` -- opencode's header-based rules (`x-ratelimit-remaining-requests: 0`, body patterns like `organization_quota_exceeded`) override the generic 429 classification.
- **`honorsRuleLockScope` pre-check** (lines 1771-1799): For agentrouter-only -- checks rules BEFORE the generic 403 path.

**Cooldown computation** (lines 1599-1615): Uses `getScaledBaseCooldown()` which applies exponential backoff: `baseCooldownMs * 2^(level+1)`, capped by `profile.maxCooldownMs` and `BACKOFF_CONFIG.max`.

**Upstream retry hints** (lines 1583-1597): Honors `Retry-After`, `x-ratelimit-reset` headers and parsed reset text from the error body when `profile.useUpstreamRetryHints` is true.

---

### 2. `markAccountUnavailable()` -- `/opt/OmniRoute/src/sse/services/auth.ts:2437-3066`

**Signature** (line 2437):
```ts
export async function markAccountUnavailable(
  connectionId, status, errorText, provider, model, providerProfile, options
)
```

**Fields it sets** via `updateProviderConnection()`:
- `lastError` (truncated to 100 chars on generic path)
- `lastErrorType` (from `classifyProviderError()`)
- `lastErrorAt` (ISO timestamp)
- `errorCode` (HTTP status)
- `backoffLevel` (incremented per failure)
- `rateLimitedUntil` (ISO timestamp, computed by `getUnavailableUntil(cooldownMs)`)
- `testStatus` (`"unavailable"` for transient cooldowns; or terminal: `"banned"`, `"expired"`, etc.)

**Proxy state tracking**: It does NOT directly track proxy state fields. However, it **indirectly** tracks proxy/egress state through the **egress-bucketed lock mechanism** (lines 2647-2718): when a 429 arrives from an `isEgressBucketedLockScope` provider (opencode, opencode-go, opencode-cli), it:
1. Marks the failing connection itself with `testStatus: "unavailable"` (line 2702)
2. Calls `applyEgressIpLockout()` (line 2711) to cool down ALL sibling connections sharing the same egress IP

**Anti-thundering-herd guard** (lines 2482-2501): Uses `markMutexes` (per-connection Promise mutex, line 978) to prevent concurrent requests from double-incrementing backoff.

**Terminal status protection** (lines 2473-2480): Never overwrites terminal statuses (`banned`, `expired`, `credits_exhausted`).

---

### 3. `clearAccountError()` -- `/opt/OmniRoute/src/sse/services/auth.ts:3072-3098`

**What it clears** (line 3087-3096):
```ts
await updateProviderConnection(connectionId, {
  testStatus: "active",
  lastError: null,
  lastErrorAt: null,
  lastErrorType: null,
  lastErrorSource: null,
  errorCode: null,
  rateLimitedUntil: null,
  backoffLevel: 0,
});
```

It resets **all** error-related fields back to a clean state. The function is optimized to no-op if the connection is already clean (lines 3077-3085: checks `testStatus`, `lastError`, `rateLimitedUntil`, `errorCode`, `lastErrorType`, `lastErrorSource`).

Called from:
- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts:505` -- on successful request completion
- `/opt/OmniRoute/src/lib/quota/connectionRecovery.ts:219` -- from the recovery path

---

### 4. `applyEgressIpLockout()` -- `/opt/OmniRoute/src/sse/services/auth.ts:2365-2434`

**Definition** (line 2365): `async function applyEgressIpLockout(connectionId, provider, cooldownMs, reason)`

**What egress IP lockout is**: When an **egress-bucketed provider** (opencode) returns a 429, the upstream quota is bucketed by the outbound IP address (not the account). So if connection A egresses through IP `203.0.113.7` and gets a 429, then connection B also egressing through `203.0.113.7` shares the same exhausted budget. This function proactively cools down ALL sibling connections sharing that egress IP.

**How it works**:
1. **Looks up the failing connection's last known egress IP** from `proxy_logs` table (line 2373): `getRecentEgressIpForConnection(connectionId, since)` within a 24h window (`EGRESS_IP_LOOKUP_WINDOW_MS` = 86,400,000ms).  
   `/opt/OmniRoute/src/lib/db/proxyLogs.ts:55-68`

2. **Finds sibling connections** (lines 2395-2402): SQL query on `proxy_logs` for all `DISTINCT connection_id` rows where `egress_ip` matches AND `provider` is in the allowlisted family (`egressBucketedLockProviders()` = `["opencode", "opencode-cli", "opencode-go"]`).

3. **Per-sibling safety checks** (lines 2405-2426):
   - Skips terminal connections (`isTerminalConnectionStatus`) -- a banned/expired sibling is never downgraded (line 2411)
   - Skips connections already in cooldown (`cooldownUntilMs > now`) -- never shortens an existing cooldown (line 2416)
   - Writes `testStatus: "unavailable"`, `rateLimitedUntil`, `lastError: "Shared egress IP quota exhausted"`, etc.

4. **Best-effort**: Entire function wrapped in try/catch (line 2431) -- a DB error never crashes the request path.

---

### 5. `isNetworkErrorRotatable()` -- `/opt/OmniRoute/open-sse/executors/accountRotation.ts:107-109`

```ts
export function isNetworkErrorRotatable(account: RotatableAccount): boolean {
  return account.proxy !== null;
}
```

**Logic**: A network error (timeout, connection refused/reset) should trigger rotation to the next account **only when the account has a dedicated proxy** (`proxy !== null`). Accounts without a proxy share the default egress -- rotating there would retry the same failure against every account while poisoning each one's cooldown for a cause that is not theirs (lines 96-106).

Used in the opencode executor (`/opt/OmniRoute/open-sse/executors/opencode.ts:303`): when a network-level exception occurs during `super.execute()`, the executor checks `isNetworkErrorRotatable(account)`. If false (no proxy), it either applies a shared-egress guard cooldown or rethrows.

---

### 6. `providerErrorRules.ts` (opencode-specific rules) -- `/opt/OmniRoute/open-sse/config/providerErrorRules.ts:48-117`

**Three opencode rules** (registered for `"opencode"`, `"opencode-go"`, `"opencode-cli"` at lines 257-259):

1. **`opencode-monthly-quota-resets-in`** (lines 66-85): Matches 429 + body containing `"monthly usage limit reached"`. Parses a "Resets in N days" countdown from the body text (via `parseResetCountdownMs`, lines 389-413) and returns `quota_exhausted` with the parsed cooldown (e.g. 13 days).

2. **`opencode-quota-exhausted-headers`** (lines 87-100): Matches 429 + `x-ratelimit-remaining-requests: "0"` or `x-ratelimit-remaining-tokens: "0"`. Returns `quota_exhausted`, scope `"connection"`.

3. **`opencode-quota-exhausted-body`** (lines 101-116): Matches 429 + body containing `"organization_quota_exceeded"`, `"account_quota_exceeded"`, or `"plan_limit_reached"`. Returns `quota_exhausted`, scope `"connection"`.

**All three use `scope: "connection"`** (not `"model"` or `"provider"`): the opencode free tier is IP-bucketed, and a single OmniRoute provider entry maps to one upstream account.

**How they handle 429**: These rules fire BEFORE the generic 429 classification in `checkFallbackError`. The provider-specific `ProviderErrorRuleMatch` overrides the default `RateLimitReason.RATE_LIMIT_EXCEEDED` classification with `quota_exhausted`, changing the semantics from "transient 5s cooldown" to "true quota exhaustion that needs a real cooldown window."

**403**: Not handled by opencode rules. The 403 pre-check via `honorsRuleLockScope` is exclusive to agentrouter (line 276: `HONORS_RULE_LOCK_SCOPE_PROVIDERS = new Set(["agentrouter"])`).

**Network errors**: Not handled by provider error rules -- these are HTTP-status-based rules. Network errors are handled by `isNetworkErrorRotatable()` in the executor.

---

### 7. Egress-bucketed lock mechanism

**Files involved**:
- `/opt/OmniRoute/open-sse/config/providerErrorRules.ts:294-310` -- `EGRESS_BUCKETED_LOCK_PROVIDERS` set (`opencode`, `opencode-go`, `opencode-cli`) + `isEgressBucketedLockScope()` + `egressBucketedLockProviders()`.
- `/opt/OmniRoute/src/sse/services/auth.ts:2647-2718` -- The gating logic in `markAccountUnavailable`.
- `/opt/OmniRoute/src/sse/services/auth.ts:2365-2434` -- `applyEgressIpLockout()`.
- `/opt/OmniRoute/src/lib/db/proxyLogs.ts:44-68` -- `EGRESS_IP_LOOKUP_WINDOW_MS` (24h) + `getRecentEgressIpForConnection()`.
- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts:875-898` -- Where `egressIp` is resolved from `getCachedEgressIp(proxyUrl)` and logged to `proxy_logs`.

**How the system buckets errors by egress IP**:

1. On every request, `chatHelpers.ts:880` calls `getCachedEgressIp(proxyUrl)` to determine the outbound IP (either the proxy's exit IP or the server's direct IP), and logs it to `proxy_logs.egress_ip` (line 898).

2. When a 429 arrives from an egress-bucketed provider, `markAccountUnavailable` (auth.ts:2683-2718):
   - Gates on: `status === 429 && isEgressBucketedLockScope(provider) && (reason === QUOTA_EXHAUSTED || RATE_LIMIT_EXCEEDED) && !permanent && !creditsExhausted && !disableCooling`
   - Marks the failing connection
   - Calls `applyEgressIpLockout()` which:
     - Queries `proxy_logs` for the connection's recent egress IP
     - Finds all sibling connections (same provider family) that used the same egress IP in the last 24h
     - Applies the same cooldown to each sibling (skipping terminals and already-cooling connections)

3. The entire mechanism is **opt-in**: only providers in `EGRESS_BUCKETED_LOCK_PROVIDERS` are affected. The SQL binding for siblings uses `egressBucketedLockProviders()` so a single source of truth governs both the gate and the sibling lookup.

---

### 8. `opencodePairCooldown.ts` and `buildEgressKey()`

**These do NOT exist in the codebase.** Thorough searches for `opencodePairCooldown`, `pairCooldown`, `pair_cooldown`, `buildEgressKey`, and `egressKey` all returned zero results across the entire repository. The egress-bucketed cooldown mechanism described above (using `applyEgressIpLockout` + `proxy_logs.egress_ip` + `EGRESS_BUCKETED_LOCK_PROVIDERS`) is the actual implementation for what was described. There is no separate "pair cooldown" abstraction or "egress key builder" function.
