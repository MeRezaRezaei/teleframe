# Subagent report `ses_fa21cb527ffevLzTv7en0UWGl8`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-low","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa224f4e0ffeTg5nG8ydmrr1wf`
- title: Research egress IP tracking and proxy_logs (@explore subagent)
- started: 2026-09-01T16:52:52Z
- messages: 9
- tokens in/out/reasoning: 53772/7205/0

---

I now have all the information needed. Here is the complete report.

---

## Egress IP Tracking and `proxy_logs` Table -- Complete Findings

---

### 1. `proxy_logs` Table -- Schema (Creation)

**File:** `/opt/OmniRoute/src/lib/db/core.ts` -- lines 391-412

The base table is created in the `SCHEMA_SQL` constant:

```sql
CREATE TABLE IF NOT EXISTS proxy_logs (
  id TEXT PRIMARY KEY,
  timestamp TEXT NOT NULL,
  status TEXT,
  proxy_type TEXT,
  proxy_host TEXT,
  proxy_port INTEGER,
  level TEXT,
  level_id TEXT,
  provider TEXT,
  target_url TEXT,
  public_ip TEXT,
  latency_ms INTEGER DEFAULT 0,
  error TEXT,
  connection_id TEXT,
  combo_id TEXT,
  account TEXT,
  tls_fingerprint INTEGER DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_pl_timestamp ON proxy_logs(timestamp);
CREATE INDEX IF NOT EXISTS idx_pl_status ON proxy_logs(status);
CREATE INDEX IF NOT EXISTS idx_pl_provider ON proxy_logs(provider);
```

**Columns (base schema -- 17 columns):**
`id`, `timestamp`, `status`, `proxy_type`, `proxy_host`, `proxy_port`, `level`, `level_id`, `provider`, `target_url`, `public_ip` (inbound/client IP), `latency_ms`, `error`, `connection_id`, `combo_id`, `account`, `tls_fingerprint`.

**Migration 134 adds `egress_ip`:**

**File:** `/opt/OmniRoute/src/lib/db/migrations/134_proxy_logs_egress_ip.sql` -- lines 1-2

```sql
-- egress_ip: no index by design (not a query dimension) -- YAGNI
ALTER TABLE proxy_logs ADD COLUMN egress_ip TEXT;
```

So the full table has 18 columns after migration 134.

**Schema reconciler (self-heal):**

**File:** `/opt/OmniRoute/src/lib/db/schemaColumns.ts` -- lines 269-283

The function `ensureProxyLogsColumns()` checks via `PRAGMA table_info(proxy_logs)` whether `egress_ip` exists, and adds it if missing. This is called at startup from `proxyLogger.ts` (line 70) as a defensive self-heal for restored/odd database states.

---

### 2. `proxy_logs` DB Module -- `src/lib/db/proxyLogs.ts`

**File:** `/opt/OmniRoute/src/lib/db/proxyLogs.ts` -- all 69 lines

Two exported functions:

**a) `exportProxyLogsSince(since: string)`** -- line 29
- Returns all `proxy_logs` rows with `timestamp >= since`, ordered by timestamp descending.
- Uses `SELECT * FROM proxy_logs WHERE timestamp >= @since ORDER BY timestamp DESC`.
- Returns `Record<string, unknown>[]`.

**b) `getRecentEgressIpForConnection(connectionId, since)`** -- lines 55-68
- Returns the most recent non-null `egress_ip` for a given `connection_id` within a time window.
- Query: `SELECT egress_ip, timestamp FROM proxy_logs WHERE connection_id = ? AND egress_ip IS NOT NULL AND timestamp >= ? ORDER BY timestamp DESC LIMIT 1`
- Returns `{ egressIp: string; at: string } | null`.
- No index on `connection_id` by design (YAGNI); scanned via `idx_pl_timestamp` and bounded by window.
- Only runs at 429 frequency -- not per request.

**Exported constant:** `EGRESS_IP_LOOKUP_WINDOW_MS = 24 * 60 * 60 * 1000` (24 hours) -- line 44.

**Re-exported from:** `/opt/OmniRoute/src/lib/localDb.ts` -- line 806: `export { exportProxyLogsSince } from "./db/proxyLogs";`

---

### 3. `getCachedEgressIp()` -- Definition and Caching

**File:** `/opt/OmniRoute/src/lib/proxyEgress.ts` -- lines 90-99

```typescript
export function getCachedEgressIp(proxyUrl: string | null): string | null {
  const key = proxyUrl ?? "__direct__";
  const cached = egressCache.get(key);
  if (!cached) return null;
  if (Date.now() - cached.at >= EGRESS_CACHE_TTL_MS) {
    egressCache.delete(key);
    return null;
  }
  return cached.ip;
}
```

**How it works:**
- Synchronous, non-blocking read from an in-memory `Map<string, { ip: string | null; at: number }>` called `egressCache` (line 34).
- Key is the proxy URL string, or `"__direct__"` for no-proxy (direct egress).
- Cache TTL is `EGRESS_CACHE_TTL_MS = 5 * 60 * 1000` (5 minutes) -- line 24.
- Returns `null` if not yet probed or cache expired.

**`warmEgressIp(proxyUrl)`** -- lines 107-114:
- Fire-and-forget background population of the egress cache.
- Deduped per URL via `warmingInFlight` Set.
- Calls `resolveEgressIp()` asynchronously.

**`resolveEgressIp(proxyUrl, opts?)`** -- lines 120-133:
- Async function that actually probes for the egress IP.
- Checks cache first (unless `force: true`).
- Delegates to the `probe` function (default: `defaultEgressProbe`).
- `defaultEgressProbe` (lines 36-72) uses `undici.request()` to call echo-IP services (via `probeEchoTargets()`), optionally through a proxy dispatcher (`createProxyDispatcher(proxyUrl)`).
- Parses JSON response for `{ ip: "..." }`.
- Caches result in `egressCache`.

**For direct (no-proxy) egress:** the same mechanism applies -- `proxyUrl` is `null`, the key becomes `"__direct__"`, and `undici.request()` is called without a dispatcher, so the host's own egress IP is returned.

---

### 4. Echo-IP Service (External IP Resolution)

**File:** `/opt/OmniRoute/src/lib/proxyEchoTarget.ts` -- all 90 lines

**Echo targets (in order):**
1. `EGRESS_ECHO_URL_DUAL = "https://api64.ipify.org?format=json"` -- IPv6-first (line 23)
2. `EGRESS_ECHO_URL_V4 = "https://api4.ipify.org?format=json"` -- IPv4-only fallback (line 26)

**Override:** env var `OMNIROUTE_PROXY_ECHO_URL` (line 29) pins a single custom target (e.g., `https://echo.internal/ip`).

**`resolveEgressEchoUrls(env?)`** -- lines 39-45:
Returns the override as a single-element array if set; otherwise returns `[api64.ipify.org, api4.ipify.org]`.

**`probeEchoTargets(run, totalMs, env?)`** -- lines 71-89:
Tries each echo target in order, splitting the total timeout budget between attempts. Returns the first success; throws the last error if all fail.

**Budget splitting:** `splitEchoAttemptBudget(totalMs, attempts)` on lines 53-59 -- evenly divides the budget, but if an even split would be under `MIN_ECHO_ATTEMPT_MS = 2000ms`, gives the entire budget to the first target only.

**Probe timeout:** `EGRESS_PROBE_TIMEOUT_MS = 6000` (line 23 of proxyEgress.ts).

---

### 5. Where Egress IP Is Recorded During a Request

**File:** `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` -- lines 850-906

The function `safeLogEvents()` (line 850) is called as fire-and-forget after each proxy request. It:

1. **Extracts client IP** (lines 864-870): from `x-forwarded-for`, `x-real-ip`, or `cf-connecting-ip` headers.

2. **Resolves egress IP from cache** (lines 872-884):
   ```typescript
   const { getCachedEgressIp, warmEgressIp } = await import("../../lib/proxyEgress");
   const { proxyConfigToUrl } = await import("@omniroute/open-sse/utils/proxyDispatcher.ts");
   const proxyUrl = proxyInfo?.proxy ? proxyConfigToUrl(proxyInfo.proxy) : null;
   egressIp = getCachedEgressIp(proxyUrl);
   warmEgressIp(proxyUrl);
   ```
   - Non-blocking: reads from cache synchronously. If cache empty, `warmEgressIp()` fires a background probe for next time. Current request may log `egressIp = null`.

3. **Calls `logProxyEvent()`** (lines 886-905):
   ```typescript
   logProxyEvent({
     status: result.success ? "success" : ...,
     proxy: proxyInfo?.proxy || null,
     level: proxyInfo?.level || "direct",
     levelId: proxyInfo?.levelId || null,
     provider,
     targetUrl: `${provider}/${model}`,
     clientIp,
     egressIp,
     latencyMs: proxyLatency,
     error: result.success ? null : result.error || null,
     connectionId: credentials.connectionId,
     comboId: comboName || null,
     account: credentials.connectionId?.slice(0, 8) || null,
     tlsFingerprint: tlsFingerprintUsed,
   });
   ```

---

### 6. Proxy Log Insertion -- `logProxyEvent()`

**File:** `/opt/OmniRoute/src/lib/proxyLogger.ts` -- lines 154-233

`logProxyEvent(entry: ProxyLogInput)` does:

1. **Constructs the in-memory log entry** (lines 155-172), setting `egressIp: entry.egressIp ?? null` at line 165.

2. **Logs to console** (lines 176-189) via `formatProxyEgressConsoleLine()` -- by default IP-redacted (`PROXY_LOG_INCLUDE_IPS` opt-in only).

3. **Pushes to in-memory ring buffer** (lines 192-194): `proxyLogs.unshift(log)`, capped at `MAX_IN_MEMORY_ENTRIES = 200`.

4. **Persists to SQLite** (lines 198-231):
   ```sql
   INSERT INTO proxy_logs (id, timestamp, status, proxy_type, proxy_host, proxy_port,
     level, level_id, provider, target_url, public_ip, egress_ip, latency_ms, error,
     connection_id, combo_id, account, tls_fingerprint)
   VALUES (@id, @timestamp, @status, @proxyType, @proxyHost, @proxyPort,
     @level, @levelId, @provider, @targetUrl, @clientIp, @egressIp, @latencyMs, @error,
     @connectionId, @comboId, @account, @tlsFingerprint)
   ```
   The `@egressIp` parameter is bound to `log.egressIp` (line 220). Persistence is guarded by `shouldPersistToDisk` (not cloud, not build phase).

**Data recorded per request (18 fields):**
`id` (UUID), `timestamp` (ISO-8601), `status` (success/timeout/error), `proxy_type`, `proxy_host`, `proxy_port`, `level` (direct/account/etc), `level_id`, `provider`, `target_url` (provider/model), `public_ip` (client inbound IP), `egress_ip` (outbound IP as seen by upstream), `latency_ms`, `error`, `connection_id`, `combo_id`, `account` (first 8 chars of connectionId), `tls_fingerprint` (0/1).

---

### 7. `getRecentEgressIpForConnection()` -- Usage in Egress-Bucketed Lockout

**File:** `/opt/OmniRoute/src/lib/db/proxyLogs.ts` -- lines 55-68 (definition, described above in section 2b).

**Consumed by:** `/opt/OmniRoute/src/sse/services/auth.ts` -- lines 18, 2373

**Import:** line 18:
```typescript
import { getRecentEgressIpForConnection, EGRESS_IP_LOOKUP_WINDOW_MS } from "@/lib/db/proxyLogs";
```

**Usage in `applyEgressIpLockout()`** -- lines 2365-2434:
This function is called when a 429 is received from an egress-IP-bucketed provider. It:

1. Looks up the last known egress IP for the failing connection (line 2373):
   ```typescript
   const since = new Date(Date.now() - EGRESS_IP_LOOKUP_WINDOW_MS).toISOString();
   const recent = getRecentEgressIpForConnection(connectionId, since);
   ```

2. If an egress IP is found, queries `proxy_logs` for **sibling connections** that share the same egress IP (lines 2395-2402):
   ```sql
   SELECT DISTINCT connection_id FROM proxy_logs
   WHERE egress_ip = ? AND timestamp >= ? AND connection_id != ?
   AND provider IN (?,?,...)
   ```
   The provider family is scoped by `egressBucketedLockProviders()`.

3. **Cools down all sibling connections** sharing that egress IP (lines 2404-2425): sets their `rateLimitedUntil`, `lastErrorType`, `testStatus = "unavailable"`, and `errorCode = 429`.

This is the mechanism that prevents IP-bucketed quota exhaustion from one connection from silently burning through all other connections sharing the same egress IP.

---

### 8. Additional `proxy_logs` Consumers

**a) Proxy latency-based rotation:**
**File:** `/opt/OmniRoute/src/lib/db/proxyLatency.ts` -- lines 17-36
Computes `AVG(latency_ms)` per `proxy_host:proxy_port` from `proxy_logs` over a trailing window (`PROXY_LATENCY_WINDOW_HOURS`, default 3 hours).

**b) Egress-sharing summary (persisted logs):**
**File:** `/opt/OmniRoute/src/lib/proxyEgress.ts` -- lines 287-301
`getRecentEgressSharingSummary()` imports `exportProxyLogsSince()` and maps rows to `EgressLogRow` format for anonymous egress-IP sharing analysis over a 24h window.

**c) Proxy health scheduler:**
**File:** `/opt/OmniRoute/src/lib/proxyHealth/scheduler.ts` -- line 191
References `proxy_logs` for egress-sharing signal computation.

**d) Cleanup:**
**File:** `/opt/OmniRoute/src/lib/db/cleanup.ts` -- lines 660-681
`cleanupProxyLogs()` deletes rows older than retention:
```sql
DELETE FROM proxy_logs WHERE timestamp < ?
```

**e) Compliance row-cap trimming:**
**File:** `/opt/OmniRoute/src/lib/compliance/index.ts` -- lines 579-585
Row-cap trimming based on `PROXY_LOGS_TABLE_MAX_ROWS` (default `100000`).

**f) Proxy assignment JOIN:**
**File:** `/opt/OmniRoute/src/lib/db/proxies.ts` -- line 781
A `LEFT JOIN proxy_logs` for per-proxy usage statistics.

---

### Summary of Files and Line Citations

| Item | File | Lines |
|------|------|-------|
| Base `proxy_logs` table creation | `/opt/OmniRoute/src/lib/db/core.ts` | 391-412 |
| Migration 134 (add `egress_ip`) | `/opt/OmniRoute/src/lib/db/migrations/134_proxy_logs_egress_ip.sql` | 1-2 |
| Schema reconciler (`ensureProxyLogsColumns`) | `/opt/OmniRoute/src/lib/db/schemaColumns.ts` | 269-283 |
| DB module (`proxyLogs.ts`) | `/opt/OmniRoute/src/lib/db/proxyLogs.ts` | 1-69 |
| `exportProxyLogsSince()` | `/opt/OmniRoute/src/lib/db/proxyLogs.ts` | 29-35 |
| `getRecentEgressIpForConnection()` | `/opt/OmniRoute/src/lib/db/proxyLogs.ts` | 55-68 |
| `EGRESS_IP_LOOKUP_WINDOW_MS` | `/opt/OmniRoute/src/lib/db/proxyLogs.ts` | 44 |
| `getCachedEgressIp()` | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 90-99 |
| `warmEgressIp()` | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 107-114 |
| `resolveEgressIp()` | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 120-133 |
| `defaultEgressProbe()` (network call) | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 36-72 |
| Egress cache (`egressCache` Map) | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 34 |
| Cache TTL (5 min) | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 24 |
| Echo-IP targets (`api64.ipify.org`, `api4.ipify.org`) | `/opt/OmniRoute/src/lib/proxyEchoTarget.ts` | 23, 26 |
| `probeEchoTargets()` | `/opt/OmniRoute/src/lib/proxyEchoTarget.ts` | 71-89 |
| Echo URL override env var | `/opt/OmniRoute/src/lib/proxyEchoTarget.ts` | 29 |
| `safeLogEvents()` (request hot path) | `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` | 850-906 |
| Egress IP read + warm in hot path | `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` | 872-884 |
| `logProxyEvent()` call with `egressIp` | `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` | 886-905 |
| `logProxyEvent()` definition | `/opt/OmniRoute/src/lib/proxyLogger.ts` | 154-233 |
| INSERT INTO `proxy_logs` (with `egress_ip`) | `/opt/OmniRoute/src/lib/proxyLogger.ts` | 202-227 |
| In-memory ring buffer | `/opt/OmniRoute/src/lib/proxyLogger.ts` | 58, 192-194 |
| `applyEgressIpLockout()` (sibling cooldown) | `/opt/OmniRoute/src/sse/services/auth.ts` | 2365-2434 |
| `getRecentEgressIpForConnection` import | `/opt/OmniRoute/src/sse/services/auth.ts` | 18 |
| Sibling query on `proxy_logs` by `egress_ip` | `/opt/OmniRoute/src/sse/services/auth.ts` | 2395-2402 |
| Proxy latency from `proxy_logs` | `/opt/OmniRoute/src/lib/db/proxyLatency.ts` | 15-36 |
| Egress-sharing summary from `proxy_logs` | `/opt/OmniRoute/src/lib/proxyEgress.ts` | 287-301 |
| Cleanup of `proxy_logs` | `/opt/OmniRoute/src/lib/db/cleanup.ts` | 660-681 |
| Row-cap compliance trim | `/opt/OmniRoute/src/lib/compliance/index.ts` | 579-585 |
| Re-export from `localDb.ts` | `/opt/OmniRoute/src/lib/localDb.ts` | 806 |
