# Subagent report `ses_fa224f4e0ffeTg5nG8ydmrr1wf`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-low","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Research proxy types and fallback (@explore subagent)
- started: 2026-09-01T16:43:51Z
- messages: 9
- tokens in/out/reasoning: 98013/8180/0

---

Now I have comprehensive data from all four research threads. Let me compile the complete findings.

---

## Complete Research Report: Proxy Infrastructure and Resilience/Fallback System

---

### 1. Proxy Types -- Static vs Dynamic/Rotating Distinction

**Finding: The codebase does NOT distinguish between "static" and "dynamic/rotating" proxy types at any schema or type level.**

The `type` field across all proxy-related types is strictly a **transport protocol** discriminator, not a proxy category/class field:

**`AccountProxyConfig`** -- `/opt/OmniRoute/open-sse/executors/accountRotation.ts:23-33`
```typescript
export interface AccountProxyConfig {
  fingerprint: string;
  proxy: {
    type: string;   // Transport protocol ONLY: "http" | "https" | "socks5"
    host: string;
    port: number;
    username?: string;
    password?: string;
    relayAuth?: string;
  } | null;
}
```

**Proxy Registry schema** -- `/opt/OmniRoute/src/shared/validation/schemas/proxy.ts:109,140`
- Accepted `type` values: `z.enum(["http", "https", "socks5", "vercel", "deno", "cloudflare"])`
- The three extra types (`vercel`, `deno`, `cloudflare`) are **edge-relay** proxy types, not residential/rotating categories.

**`ProxyRegistryRecord`** -- `/opt/OmniRoute/src/lib/db/proxies/types.ts:17-34`
- `type: string` -- transport protocol only
- `status: string` -- operational state (`"active" | "inactive" | "dead"`)
- `source: string` -- how added: `"manual" | "oneproxy" | "dashboard-custom" | "vercel-relay" | "deno-relay" | "cloudflare-relay"`
- `family: string` -- IP address family: `"auto" | "ipv4" | "ipv6"`
- **No** `proxyKind`, `proxyMode`, `proxyCategory`, `isResidential`, `isDynamic`, `isStatic`, or `isRotating` field exists

**Relay types** -- `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts:25`
```typescript
export const RELAY_TYPES: ReadonlySet<string> = new Set(["vercel", "deno", "cloudflare"]);
```

**Terms like "residential" appear only in error messages/comments**, not as proxy type discriminators:
- `/opt/OmniRoute/open-sse/executors/grok-web.ts:689` -- error message: "Probe from a residential IP"
- `/opt/OmniRoute/open-sse/executors/perplexity-web.ts:500` -- "route perplexity-web through a residential proxy"
- `/opt/OmniRoute/src/lib/db/proxies.ts:330` -- comment about "Rotating residential/gateway proxies"

**No "windscribe" or "vpn"** references exist in the proxy system.

---

### 2. Proxy Infrastructure: Configuration and Per-Request Application

#### 2a. `runWithProxyContext()` -- `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:563-711`

This is the central mechanism. It works via **`AsyncLocalStorage`** to make proxies available to all downstream `fetch()` calls:

- **`proxyContext`** (`AsyncLocalStorage<unknown>`) is a process-global singleton stored on `globalThis[Symbol.for("omniroute.proxyFetch.state")].proxyContext` -- `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:375,392,404`
- **`globalThis.fetch`** is **patched** to a `patchedFetch()` at `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:1158` -- every `fetch()` call in the process reads the `AsyncLocalStorage` context automatically.
- **`resolveProxyForRequest()`** at `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:512-543` reads `proxyContext.getStore()` to determine proxy/direct routing.

`runWithProxyContext()` step by step:
1. **Validates callback** (line 568)
2. **Resolves effective proxy config** (lines 574-578): inherits existing `AsyncLocalStorage` context if no config provided; a `DIRECT_PROXY_CONTEXT` sentinel is preserved
3. **Converts to proxy URL** (line 580): via `proxyConfigToUrl(effectiveProxyConfig)`
4. **Reachability probe** (lines 590-624): TCP reachability check against proxy -- non-blocking fast-fail
5. **Family pre-check** (lines 632-651): DNS family assertion for `?family=ipv6|ipv4`
6. **Runs `fn()` inside `proxyContext.run()`** (line 654): making the proxy available to all nested `fetch()`
7. **Records applied proxy** (lines 669-672): to a telemetry sink for egress logging
8. **Non-blocking race** (lines 683-710): races unreachability probe against the request; throws `PROXY_UNREACHABLE (503)` if probe wins

#### 2b. `runWithDirectFetchContext()` -- **Does NOT exist**

The closest equivalent is an inner closure `runDirect()` at `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:588`:
```typescript
const runDirect = () => proxyContext.run(DIRECT_PROXY_CONTEXT, fn);
```
which runs `fn` with `DIRECT_PROXY_CONTEXT` (`Symbol.for("omniroute.proxyFetch.direct-context")`, line 382), causing `resolveProxyForRequest()` to return `{ source: "direct", proxyUrl: null }` (line 526-528).

There is also `runWithProxyContextOrDirect()` at `/opt/OmniRoute/open-sse/utils/proxyFetch.ts:726-728` -- a wrapper calling `runWithProxyContext(proxyConfig, fn, { directFallbackOnUnreachable: true })`, used for control-plane flows (OAuth, connection tests) where a dead proxy should not block upstream access.

#### 2c. `AccountProxyConfig` shape

Canonical definition at `/opt/OmniRoute/open-sse/executors/accountRotation.ts:23-33`:
- `fingerprint: string` -- account identifier
- `proxy: { type, host, port, username?, password?, relayAuth? } | null` -- inline proxy or direct

UI variant at `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx:45-49` adds:
- `proxyId?: string | null` -- reference to a Proxy Pool entry (lines 42-44 explain: "an account proxy is now stored as EITHER a Proxy Pool reference (proxyId, resolved server-side) OR a one-off inline proxy")

#### 2d. How `account.proxy` gets used in the rotation loop

`/opt/OmniRoute/open-sse/executors/opencode.ts`:

**Account sync** (lines 160-189):
- Reads `credentials.providerSpecificData.fingerprints` and `.accountProxies`
- Builds a `Map<fingerprint, proxy | null>` and creates `OpencodeAccountState` objects

**Execute method** (lines 204-355):
1. Fast path (lines 236-240): single account, no proxies -- delegates directly to `super.execute()`
2. Multi-account rotation (lines 260-338): `pickAccount()` round-robins, then wraps via:
   ```typescript
   result = (await runWithProxyContext(account.proxy, () =>
     super.execute({ ...input, skipUpstreamRetry: true })
   )) as HttpExecuteResult;
   ```
   at lines 292-294.

#### 2e. Proxy Pool rotation -- yes, the system rotates proxy endpoints

**`ProxyRotationStrategy`** -- `/opt/OmniRoute/src/lib/db/proxies/types.ts:8`:
```typescript
export type ProxyRotationStrategy = "round-robin" | "random" | "sticky" | "latency";
```

Implemented in `/opt/OmniRoute/src/lib/db/proxies/rotation.ts`:
- **`round-robin`** (default): monotonic persisted cursor
- **`random`**: `crypto.randomInt` (not `Math.random`)
- **`sticky`**: holds same proxy for a configurable time window
- **`latency`**: picks by measured latency from `proxy_logs`

Resolution cascade (lines 240-274 `resolveProxyForConnectionFromRegistry`):
1. Account scope pool -> 2. Provider scope pool -> 3. Global scope pool

#### 2f. Proxy Dispatcher -- `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts`

**`createProxyDispatcher(proxyUrl)`** (lines 497-515): creates and caches undici dispatchers.

**SOCKS5** (lines 456-474): uses `SocksClient.createConnection()` from `fetch-socks`, with family pinning via custom connector in `/opt/OmniRoute/open-sse/utils/socksConnectorWithFamily.ts:77-89`.

**HTTP/HTTPS** (lines 482-495): `undici.ProxyAgent` with `proxyTunnel: true` (CONNECT tunneling for all traffic).

Connection pool: 32 connections default, `keepAliveTimeout >= 30s`, `pipelining: 4` (lines 98-122).

Cache: `MAX_DISPATCHER_CACHE_ENTRIES = 512`, oldest evicted first.

---

### 3. Existing Fallback/Resilience for Proxies

#### 3a. `checkFallbackError()` -- `/opt/OmniRoute/open-sse/services/accountFallback.ts:1484-1958`

This function **contains no direct proxy-aware logic**. It classifies errors (status code + error text + headers) into cooldown decisions. Proxy awareness is handled upstream by callers (`markAccountUnavailable`) and downstream by `applyEgressIpLockout()`.

Key 429 paths:
- **Provider-specific rules** (lines 1817-1891): consults `providerRuleRegistry` -- opencode's rules override generic 429 classification
- **Cooldown computation** (lines 1599-1615): `baseCooldownMs * 2^(level+1)`, capped by `profile.maxCooldownMs`
- **Upstream retry hints** (lines 1583-1597): honors `Retry-After` and `x-ratelimit-reset` headers

#### 3b. `markAccountUnavailable()` -- `/opt/OmniRoute/src/sse/services/auth.ts:2437-3066`

Sets on `provider_connections`:
- `lastError`, `lastErrorType`, `lastErrorAt`, `errorCode`, `backoffLevel`, `rateLimitedUntil`, `testStatus`

**Egress-bucketed lock path** (lines 2647-2718): when a 429 arrives from an egress-bucketed provider (opencode):
1. Marks the failing connection with `testStatus: "unavailable"` (line 2702)
2. Calls `applyEgressIpLockout()` (line 2711) to cool down ALL sibling connections sharing the same egress IP

**Anti-thundering-herd guard** (lines 2482-2501): per-connection `Promise` mutex prevents concurrent double-increment of backoff.

**Terminal status protection** (lines 2473-2480): never overwrites `banned`, `expired`, `credits_exhausted`.

#### 3c. `clearAccountError()` -- `/opt/OmniRoute/src/sse/services/auth.ts:3072-3098`

Resets all error fields back to clean state:
```typescript
{ testStatus: "active", lastError: null, lastErrorAt: null, lastErrorType: null,
  lastErrorSource: null, errorCode: null, rateLimitedUntil: null, backoffLevel: 0 }
```

Called from:
- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts:505` -- on successful request
- `/opt/OmniRoute/src/lib/quota/connectionRecovery.ts:219` -- recovery path

#### 3d. `applyEgressIpLockout()` -- `/opt/OmniRoute/src/sse/services/auth.ts:2365-2434`

The core egress-IP-aware resilience mechanism:

1. **Looks up failing connection's egress IP** from `proxy_logs` (line 2373): `getRecentEgressIpForConnection(connectionId, since)` within 24h window
2. **Finds sibling connections** sharing that egress IP (lines 2395-2402): SQL query on `proxy_logs` for `DISTINCT connection_id` with same `egress_ip`
3. **Applies cooldown to each sibling** (lines 2405-2426): sets `rateLimitedUntil`, `testStatus: "unavailable"`, `lastError: "Shared egress IP quota exhausted"` -- skips terminals and already-cooling connections

#### 3e. `isNetworkErrorRotatable()` -- `/opt/OmniRoute/open-sse/executors/accountRotation.ts:107-109`

```typescript
export function isNetworkErrorRotatable(account: RotatableAccount): boolean {
  return account.proxy !== null;
}
```

A network error triggers rotation **only when the account has a dedicated proxy**. Accounts on shared egress (no proxy) do not rotate -- rotating would just retry the same failure and poison every account's cooldown.

Used at `/opt/OmniRoute/open-sse/executors/opencode.ts:303`.

#### 3f. Opencode Error Rules -- `/opt/OmniRoute/open-sse/config/providerErrorRules.ts:48-117`

Three rules registered for `"opencode"`, `"opencode-go"`, `"opencode-cli"` (lines 257-259):

1. **`opencode-monthly-quota-resets-in`** (lines 66-85): 429 + `"monthly usage limit reached"` -> `quota_exhausted` with parsed cooldown
2. **`opencode-quota-exhausted-headers`** (lines 87-100): 429 + `x-ratelimit-remaining-requests: "0"` or `x-ratelimit-remaining-tokens: "0"` -> `quota_exhausted`
3. **`opencode-quota-exhausted-body`** (lines 101-116): 429 + body containing `"organization_quota_exceeded"` / `"account_quota_exceeded"` / `"plan_limit_reached"` -> `quota_exhausted`

All use `scope: "connection"` -- the opencode free tier is IP-bucketed (lines 55-62, comment on #9611).

#### 3g. Egress-bucketed lock providers -- `/opt/OmniRoute/open-sse/config/providerErrorRules.ts:294-310`

```typescript
const EGRESS_BUCKETED_LOCK_PROVIDERS = new Set(["opencode", "opencode-go", "opencode-cli"]);
```

This is an **exclusive allowlist** -- only these providers trigger egress-IP-scoped lockout. The `egressBucketedLockProviders()` function (line 308) returns a sorted array for SQL `IN (...)` binding.

---

### 4. Egress IP Tracking

#### 4a. `proxy_logs` table

**Base schema** -- `/opt/OmniRoute/src/lib/db/core.ts:391-412` (17 columns):
`id`, `timestamp`, `status`, `proxy_type`, `proxy_host`, `proxy_port`, `level`, `level_id`, `provider`, `target_url`, `public_ip` (inbound/client IP), `latency_ms`, `error`, `connection_id`, `combo_id`, `account`, `tls_fingerprint`

**Migration 134 adds `egress_ip`** -- `/opt/OmniRoute/src/lib/db/migrations/134_proxy_logs_egress_ip.sql:1-2`:
```sql
ALTER TABLE proxy_logs ADD COLUMN egress_ip TEXT;
```

**Schema reconciler** -- `/opt/OmniRoute/src/lib/db/schemaColumns.ts:269-283`: `ensureProxyLogsColumns()` self-heals if `egress_ip` is missing.

#### 4b. Egress IP resolution and caching

**`getCachedEgressIp()`** -- `/opt/OmniRoute/src/lib/proxyEgress.ts:90-99`:
- Synchronous read from in-memory `Map<string, { ip, at }>` (`egressCache`, line 34)
- Key: proxy URL string or `"__direct__"` for no-proxy
- TTL: `EGRESS_CACHE_TTL_MS = 5 * 60 * 1000` (5 minutes, line 24)

**`warmEgressIp()`** -- `/opt/OmniRoute/src/lib/proxyEgress.ts:107-114`:
- Fire-and-forget background cache population, deduped per URL

**`resolveEgressIp()`** -- `/opt/OmniRoute/src/lib/proxyEgress.ts:120-133`:
- Async probe via echo-IP services through the proxy's dispatcher

**Echo-IP services** -- `/opt/OmniRoute/src/lib/proxyEchoTarget.ts:23,26`:
1. `https://api64.ipify.org?format=json` (IPv6-first)
2. `https://api4.ipify.org?format=json` (IPv4-only fallback)
- Override via env `OMNIROUTE_PROXY_ECHO_URL` (line 29)

**`defaultEgressProbe()`** -- `/opt/OmniRoute/src/lib/proxyEgress.ts:36-72`:
- Uses `undici.request()` through `createProxyDispatcher(proxyUrl)` to call echo-IP services
- Parses JSON `{ ip: "..." }` response

#### 4c. Egress IP recording in request hot path

**`safeLogEvents()`** -- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts:850-906`:
1. Resolves egress IP from cache (lines 872-884):
   ```typescript
   const proxyUrl = proxyInfo?.proxy ? proxyConfigToUrl(proxyInfo.proxy) : null;
   egressIp = getCachedEgressIp(proxyUrl);
   warmEgressIp(proxyUrl);
   ```
   Non-blocking: reads cache synchronously; if empty, `warmEgressIp()` fires background probe
2. Calls `logProxyEvent()` with `egressIp` (lines 886-905)

**`logProxyEvent()`** -- `/opt/OmniRoute/src/lib/proxyLogger.ts:154-233`:
- Records to in-memory ring buffer (max 200 entries, lines 192-194)
- Persists to SQLite with `INSERT INTO proxy_logs` including `@egressIp` (lines 198-231)

#### 4d. `getRecentEgressIpForConnection()` -- `/opt/OmniRoute/src/lib/db/proxyLogs.ts:55-68`

```sql
SELECT egress_ip, timestamp FROM proxy_logs
WHERE connection_id = ? AND egress_ip IS NOT NULL AND timestamp >= ?
ORDER BY timestamp DESC LIMIT 1
```
Returns `{ egressIp: string; at: string } | null`. Lookup window: `EGRESS_IP_LOOKUP_WINDOW_MS = 24h` (line 44).

Consumed in `applyEgressIpLockout()` at `/opt/OmniRoute/src/sse/services/auth.ts:2373` when a 429 triggers sibling cooldown.

#### 4e. `opencodePairCooldown.ts` and `buildEgressKey()`

**These do NOT exist** in the codebase. The egress-bucketed cooldown mechanism is implemented entirely through `applyEgressIpLockout()` + `proxy_logs.egress_ip` + `EGRESS_BUCKETED_LOCK_PROVIDERS`. There is no separate "pair cooldown" abstraction or "egress key builder" function.

---

### Summary of Key Architecture Insights

| Aspect | Implementation |
|--------|---------------|
| **Static vs dynamic proxy distinction** | Does NOT exist. `type` field is transport protocol only (`http/https/socks5/vercel/deno/cloudflare`) |
| **Proxy injection mechanism** | `AsyncLocalStorage` + patched `globalThis.fetch` -- all `fetch()` calls automatically route through proxy when inside `runWithProxyContext()` |
| **Per-request proxy selection** | Account rotation round-robin with `pickAccount()`, each account may have a dedicated proxy or share default egress |
| **Proxy pool rotation** | 4 strategies: `round-robin`, `random`, `sticky`, `latency` across global/provider/account scope pools |
| **Network error handling** | Only rotate accounts when the failing account has its own proxy (`isNetworkErrorRotatable()`) |
| **429 handling for opencode** | 3 provider-specific error rules classify as `quota_exhausted` (not transient), triggering longer cooldowns |
| **Egress-IP-scoped lockout** | When an IP-bucketed provider returns 429, ALL sibling connections sharing that egress IP are cooled down via `applyEgressIpLockout()` |
| **Egress IP tracking** | Cached in-memory (5 min TTL), resolved via ipify.org echo services, persisted in `proxy_logs.egress_ip` column |
