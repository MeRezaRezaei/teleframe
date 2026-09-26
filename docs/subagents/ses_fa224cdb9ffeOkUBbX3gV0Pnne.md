# Subagent report `ses_fa224cdb9ffeOkUBbX3gV0Pnne`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-low","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa224f4e0ffeTg5nG8ydmrr1wf`
- title: Research proxy types and config (@explore subagent)
- started: 2026-09-01T16:44:01Z
- messages: 12
- tokens in/out/reasoning: 314701/7004/0

---

Now I have a comprehensive picture. Let me compile all findings.

---

Here are all findings, organized by topic:

---

## 1. `AccountProxyConfig` Type Definition

There are **two definitions** of `AccountProxyConfig` -- one canonical server-side one and one local UI-side one:

### Canonical (server/executor) definition

**File:** `/opt/OmniRoute/open-sse/executors/accountRotation.ts` **Lines 23-33**

```typescript
export interface AccountProxyConfig {
  fingerprint: string;
  proxy: {
    type: string;
    host: string;
    port: number;
    username?: string;
    password?: string;
    relayAuth?: string;
  } | null;
}
```

Fields:
- `fingerprint` -- the account identifier (stored as `providerSpecificData.fingerprints[i]` in the DB)
- `proxy` -- either an inline proxy config object or `null` (direct egress). The proxy object has:
  - `type` -- protocol string (e.g. `"http"`, `"https"`, `"socks5"`)
  - `host` -- proxy hostname/IP
  - `port` -- proxy port number
  - `username` -- optional auth username
  - `password` -- optional auth password
  - `relayAuth` -- optional edge-relay authentication token

### UI/frontend definition (extends the canonical shape)

**File:** `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx` **Lines 45-49**

```typescript
interface AccountProxyConfig {
  fingerprint: string;
  proxy?: InlineProxy | null;
  proxyId?: string | null;
}
```

This version adds a `proxyId` field (reference to a Proxy Pool entry) alongside the inline `proxy` object. At line 42-44, the comment explains:
> `#5217 (Gap 1): an account proxy is now stored as EITHER a Proxy Pool reference (proxyId, resolved server-side so a pool edit propagates to every account) OR a one-off inline proxy (the "custom" escape hatch / legacy entries).`

The `InlineProxy` type (lines 34-40):
```typescript
interface InlineProxy {
  type: string;
  host: string;
  port: number;
  username?: string;
  password?: string;
}
```

### Re-export alias in opencode executor

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts` **Line 26**

```typescript
export type OpencodeAccountProxyConfig = AccountProxyConfig;
```

---

## 2. Proxy Type/Protocol -- No "Static" vs "Dynamic/Rotating" Discriminator

The codebase has **no field** that distinguishes between "static" (fixed IP) proxies and "dynamic/rotating" (VPN/residential) proxies at the proxy record level. The `type` field in all proxy types is strictly a **transport protocol** discriminator, not a proxy category:

### Accepted `type` values

**File:** `/opt/OmniRoute/src/shared/validation/schemas/proxy.ts`

- **Legacy proxy config schema** (line 22): `z.enum(["http", "https", "socks5"])`
- **Proxy Registry schema** (lines 109, 140): `z.enum(["http", "https", "socks5", "vercel", "deno", "cloudflare"])`

The three additional types (`vercel`, `deno`, `cloudflare`) are **edge-relay proxy types** -- they do not use an HTTP/SOCKS dispatcher but instead route via `x-relay-*` headers.

**File:** `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` **Line 25**
```typescript
export const RELAY_TYPES: ReadonlySet<string> = new Set(["vercel", "deno", "cloudflare"]);
```

**File:** `/opt/OmniRoute/src/lib/db/proxies/mappers.ts` **Line 53**
```typescript
const RELAY_PROXY_TYPES = new Set(["vercel", "deno", "cloudflare"]);
```

### Other proxy-related fields (none for static/dynamic)

**`ProxyRegistryRecord`** (`/opt/OmniRoute/src/lib/db/proxies/types.ts`, lines 17-34):
- `type: string` -- transport protocol only
- `status: string` -- `"active" | "inactive" | "dead"` (operational state, not proxy category)
- `source: string` -- how the proxy was added: `"manual" | "oneproxy" | "dashboard-custom" | "vercel-relay" | "deno-relay" | "cloudflare-relay"` (lines 119-128 of proxy.ts)
- `family: string` -- IP address family: `"auto" | "ipv4" | "ipv6"` (line 131)
- `region: string | null` -- geographic region (informational)
- `subscriptionId: string | null` -- link to a proxy subscription record

**`FreeProxyItem`** (`/opt/OmniRoute/src/lib/freeProxyProviders/types.ts`, lines 3-13):
- `type: "http" | "https" | "socks4" | "socks5"` -- protocol only
- `anonymity: string | null` -- `"elite" | "anonymous" | "transparent"` -- closest thing to a proxy category, but only for free proxies, indicating anonymity level rather than residential/datacenter distinction

There are **no** fields named `proxyKind`, `proxyMode`, `proxyCategory`, `isResidential`, `isDynamic`, `isStatic`, or `isRotating` anywhere in the proxy type system.

---

## 3. Provider Schema Definition (PSD) -- Proxy-Related Fields

**File:** `/opt/OmniRoute/src/shared/validation/schemas/provider.ts`

The `updateProviderSchema` (around line 430) includes these proxy-related boolean toggles:

- **Line 483:** `proxyEnabled: z.boolean().optional()` -- per-connection toggle to enable/disable proxy routing
- **Line 484:** `perKeyProxyEnabled: z.boolean().optional()` -- per-API-key proxy toggle

The `providerSpecificData` field (line 487) is a `z.record(z.string(), z.unknown())` -- an open-ended object. It carries `accountProxies` (an array of `AccountProxyConfig`) and `fingerprints` (an array of account IDs), but these are validated via `validateProviderSpecificData()`, not by the PSD schema directly.

The `providersBatchTestSchema` (lines 504-546) includes `"upstream-proxy"` as one of the test modes (line 518), meaning you can batch-test all upstream-proxy connections.

---

## 4. How Proxies Are Used in `open-sse/executors/opencode.ts`

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`

**Account sync (lines 160-189):** The `syncAccountsFromCredentials()` method reads:
- `credentials.providerSpecificData.fingerprints` -- array of account IDs
- `credentials.providerSpecificData.accountProxies` -- array of `OpencodeAccountProxyConfig`

It builds a map of fingerprint-to-proxy and creates `OpencodeAccountState` objects with the proxy from the map.

**Proxy dispatch (lines 233-338):** The `execute()` method:
1. Calls `syncAccountsFromCredentials()` (line 234)
2. Checks if any accounts have proxies (`this.accounts.some(a => a.proxy !== null)`) (line 236)
3. Fast-path: single account, no proxies -- delegates directly to `super.execute()` (lines 238-240)
4. Multi-account path: round-robin picks an account, logs which proxy it is using (lines 276-282), then wraps the dispatch:
   ```typescript
   result = (await runWithProxyContext(account.proxy, () =>
     super.execute({ ...input, skipUpstreamRetry: true })
   )) as HttpExecuteResult;
   ```
   (line 292-294)
5. On network errors: only rotates if the account has its own proxy (`isNetworkErrorRotatable(account)`) (line 303) -- accounts sharing default egress (no proxy) are NOT rotated on network failure
6. On 429: marks cooldown and rotates to next account (lines 330-334)

---

## 5. Proxy Rotation Logic -- System-Level Pool Rotation

The system **does** rotate proxy endpoints through a **Proxy Pool** mechanism:

**File:** `/opt/OmniRoute/src/lib/db/proxies/types.ts` **Line 8**
```typescript
export type ProxyRotationStrategy = "round-robin" | "random" | "sticky" | "latency";
```

**File:** `/opt/OmniRoute/src/lib/db/proxies/rotation.ts`

The system maintains a `proxy_scope_rotation` table with:
- A persisted cursor for round-robin
- A strategy per scope (default: `round-robin`)
- A `stickyWindowMinutes` for the `sticky` strategy

**Rotation strategies** (lines 138-185):
- **`round-robin`** -- monotonic persisted cursor across the alive pool members
- **`random`** -- `crypto.randomInt` for uniform selection (not `Math.random` -- CodeQL compliance)
- **`sticky`** -- holds the same proxy until a configurable time window elapses, then advances
- **`latency`** -- picks by measured latency (`pickByLatency()`)

**Resolution cascade** (lines 240-274 `resolveProxyForConnectionFromRegistry`):
1. Check **account** scope pool (per-connection)
2. Fall through to **provider** scope pool
3. Fall through to **global** scope pool

Only "alive" proxies are considered -- `PROXY_ALIVE_PREDICATE` at line 216-217 excludes statuses `inactive`, `error`, `disabled`, `dead`, `down`.

**Schema for setting rotation strategy:**

**File:** `/opt/OmniRoute/src/shared/validation/schemas/proxy.ts` **Lines 233-249**
```typescript
export const proxyRotationStrategySchema = z.object({
  scope: z.enum(["global", "provider", "account", "combo", "key"]),
  scopeId: z.string().trim().nullable().optional(),
  strategy: z.enum(["round-robin", "random", "sticky", "latency"]),
  stickyWindowMinutes: z.number().int().min(1).max(1440).optional(),
});
```

**Additionally**, at the executor level, the `accountRotation.ts` module (`/opt/OmniRoute/open-sse/executors/accountRotation.ts`) provides a separate per-account round-robin rotation with exponential backoff cooldown. This is not proxy rotation per se -- it is **account** rotation where each account may have its own dedicated proxy.

---

## 6. Proxy Subscriptions

**File:** `/opt/OmniRoute/src/lib/proxySubscription/subscriptionService.ts` **Lines 1-21**

Proxy subscriptions allow an operator to paste a URL that is fetched and parsed into proxy nodes. These nodes are synced into `proxy_registry` (with `source='subscription'` and `subscription_id` set). Modes:
- `"global"` -- pool bound to the global scope
- `"rule"` -- pool bound only to selected provider scopes

Supported protocols include `http/https/socks5` (used directly) and `ss/vmess/vless/trojan/tuic/hysteria/wireguard` (need a local proxy core like sing-box/clash exposing a SOCKS5/HTTP endpoint via `localCoreEndpoint`).

---

## 7. "Residential" / "VPN" / "Windscribe" References

These terms appear only in **error messages and documentation comments**, not as proxy type discriminators:

- `/opt/OmniRoute/open-sse/executors/grok-web.ts` line 689: error message suggesting "Probe from a residential IP"
- `/opt/OmniRoute/open-sse/executors/theoldllm.ts` line 276: "Configure a residential provider proxy"
- `/opt/OmniRoute/open-sse/executors/perplexity-web.ts` line 500: "route perplexity-web through a residential proxy"
- `/opt/OmniRoute/open-sse/executors/lmarena/response.ts` line 63: "Use a residential/browser-grade network"
- `/opt/OmniRoute/src/lib/db/proxies.ts` line 330: comment about "Rotating residential/gateway proxies"
- `/opt/OmniRoute/open-sse/utils/socksConnectorWithFamily.ts` line 10: comment about "handshake to a residential gateway"

**No "windscribe" or "vpn" references** exist in the proxy system -- the `vpn_key`/`vpn_lock` hits are Material Icons used for dashboard sidebar items, unrelated to proxy configuration.

---

## Summary

| Aspect | Finding |
|---|---|
| **`AccountProxyConfig` canonical** | Defined at `/opt/OmniRoute/open-sse/executors/accountRotation.ts:23-33`. Fields: `fingerprint`, `proxy: { type, host, port, username?, password?, relayAuth? } \| null` |
| **`AccountProxyConfig` UI variant** | Defined at `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx:45-49`. Adds `proxyId?: string \| null` for Proxy Pool references |
| **Static vs Dynamic/Residential discriminator** | **Does not exist** anywhere in the codebase. The `type` field is strictly a transport protocol (`http \| https \| socks5 \| vercel \| deno \| cloudflare`). No `proxyKind`, `proxyMode`, `proxyCategory`, `isResidential`, or `isDynamic` field exists |
| **PSD proxy fields** | `proxyEnabled` and `perKeyProxyEnabled` booleans on `updateProviderSchema` (lines 483-484). `accountProxies` array in `providerSpecificData` unstructured record |
| **Proxy usage in opencode executor** | Per-account proxy injected via `runWithProxyContext(account.proxy, ...)` at line 292. Round-robin account rotation with proxy-aware network error handling |
| **Proxy pool rotation** | Yes, the system rotates proxy endpoints. Four strategies: `round-robin` (default), `random`, `sticky`, `latency`. Defined in `/opt/OmniRoute/src/lib/db/proxies/types.ts:8` and implemented in `/opt/OmniRoute/src/lib/db/proxies/rotation.ts` |
