# Subagent report `ses_fa22253beffeiTNWi1BO51wdRQ`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-low","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa224f4e0ffeTg5nG8ydmrr1wf`
- title: Research proxy context functions (@explore subagent)
- started: 2026-09-01T16:46:43Z
- messages: 6
- tokens in/out/reasoning: 250784/6257/0

---

Now I have a comprehensive picture. Here is the full analysis:

---

## Proxy Infrastructure Analysis -- Complete Findings

### 1. `runWithProxyContext()` -- Definition and Full Analysis

**File:** `/opt/OmniRoute/open-sse/utils/proxyFetch.ts`, lines 563-711

**Signature:**
```ts
export async function runWithProxyContext(
  proxyConfig,
  fn,
  opts?: { directFallbackOnUnreachable?: boolean }
)
```

**What it does -- step by step:**

1. **Validates callback** (line 568-569): Throws `TypeError` if `fn` is not a function.

2. **Resolves effective proxy** (lines 574-578): Inherits existing `AsyncLocalStorage` context if no `proxyConfig` is provided. A `DIRECT_PROXY_CONTEXT` sentinel is preserved. Otherwise, uses `proxyConfig`, or falls back to the current context.

3. **Converts to URL** (line 580): Calls `proxyConfigToUrl(effectiveProxyConfig)` to get a normalized proxy URL string.

4. **Reachability probe (non-blocking fast-fail)** (lines 590-624):
   - For non-relay, non-nested contexts: fires a TCP reachability check (`isProxyReachable()`) against the proxy URL.
   - If `directFallbackOnUnreachable` is enabled (control-plane flows), the probe is BLOCKING -- if unreachable, falls back to `runDirect()` (a `proxyContext.run(DIRECT_PROXY_CONTEXT, fn)` call).
   - Otherwise, the probe runs in the background (`unreachableProbe`) without blocking.

5. **Family pre-check** (lines 632-651): If the proxy URL carries `?family=ipv6` or `?family=ipv4`, runs `assertHostnameSupportsFamily()` to verify DNS records exist for that family. Fail-closed unless `directFallbackOnUnreachable` is on.

6. **Runs inside `proxyContext.run()`** (line 654): Executes `fn()` inside an `AsyncLocalStorage` context, making the proxy config available to any nested `fetch()` call.

7. **Records applied proxy to sink** (lines 669-672): If an `appliedProxyContext` sink exists (set by `runWithAppliedProxyCapture`), records the effective proxy config for post-execution egress logging.

8. **Non-blocking fast-fail race** (lines 683-710): Races the background unreachability probe against the actual request. If the probe says "unreachable" while the request is still in flight, throws `PROXY_UNREACHABLE (503)`. Otherwise, returns the request result.

**How it uses `AsyncLocalStorage`:** The core mechanism is at `/opt/OmniRoute/open-sse/utils/proxyFetch.ts`:

- **Line 3:** `import { AsyncLocalStorage } from "node:async_hooks";`
- **Line 375/392:** `PatchState.proxyContext` is an `AsyncLocalStorage<unknown>` stored as a process-global singleton under `Symbol.for("omniroute.proxyFetch.state")` (lines 381, 384-398).
- **Line 404:** `const proxyContext = patchState.proxyContext;` -- the module-level reference.
- **Line 654:** `proxyContext.run(contextValue, async () => { ... })` -- every downstream `fetch()` call inside `fn` can read the proxy context.

---

### 2. `runWithDirectFetchContext()` -- Does NOT exist

**Finding:** There is NO function named `runWithDirectFetchContext` anywhere in the codebase. The grep returned zero results. The closest equivalent is:

- **`runDirect()`** (line 588 of `proxyFetch.ts`): An inner closure `const runDirect = () => proxyContext.run(DIRECT_PROXY_CONTEXT, fn);` that runs `fn` with the sentinel `DIRECT_PROXY_CONTEXT` (`Symbol.for("omniroute.proxyFetch.direct-context")`). This ensures `resolveProxyForRequest()` returns `{ source: "direct", proxyUrl: null }` (line 526-528) and no proxy is applied.

- **`runWithProxyContextOrDirect()`** (`proxyFetch.ts`, lines 726-728): A wrapper that calls `runWithProxyContext(proxyConfig, fn, { directFallbackOnUnreachable: true })`. Used for control-plane flows (OAuth, connection tests, token refresh) where a dead pinned proxy should NOT block reaching the upstream. Remains disabled unless the feature flag `OMNIROUTE_CONTROL_PLANE_PROXY_DIRECT_FALLBACK` is enabled.

---

### 3. Proxy Dispatcher -- `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts`

**File:** `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` (565 lines total)

#### How it creates HTTP agents:

**`createProxyDispatcher(proxyUrl)`** (lines 497-515):
1. Normalizes the URL via `normalizeProxyUrl()`.
2. Checks a global dispatcher cache (`getDispatcherCache()`, stored on `globalThis` via `Symbol.for`).
3. If not cached, calls `buildProxyDispatcher()` (lines 445-495).
4. Concurrent de-duplication: if another caller cached the same URL during buildout, the duplicate is `.close()`d and the cached winner is returned.
5. Caches via `setDispatcherCacheEntry()` (capacity-bounded at 512 entries).

**`buildProxyDispatcher(normalizedUrl, options)`** (lines 445-495):
- Parses the URL, resolves family (`resolveDispatcherFamily()` -- lines 405-416, which checks `?family=ipv6|ipv4` query params vs IP literal family).
- Strips the `?family=` marker from the URL.

**For SOCKS5 proxies** (lines 456-474):
- If `parsed.protocol === "socks5:"`, builds `SocksDispatcherOptions` with type 5, host (brackets stripped), port, optional userId/password.
- If no family pin: uses `fetch-socks`'s `socksDispatcher()`.
- If family pin: uses `createSocksDispatcherWithFamily()` from `/opt/OmniRoute/open-sse/utils/socksConnectorWithFamily.ts` (lines 77-89), which creates a custom undici `Agent` with a custom connector that calls `SocksClient.createConnection()` with `socket_options` for family pinning. The handshake timeout is tunable via `SOCKS_HANDSHAKE_TIMEOUT_MS`.

**For HTTP/HTTPS proxies** (lines 482-495):
- Creates an undici `ProxyAgent` with `proxyTunnel: true` (forces CONNECT tunneling for all traffic, both HTTP and HTTPS, since undici 8.6+ would otherwise use plain origin requests for HTTP).
- If family pin: sets `proxyTls: { family, autoSelectFamily: false }`.

**Connection pool options** (lines 98-122 `getProxyDispatcherOptions()`):
- `connections`: configurable via `OMNIROUTE_PROXY_DISPATCHER_CONNECTIONS` (default 32, max 256).
- `keepAliveTimeout`: at least 30s (restored from previous 1ms).
- `keepAliveMaxTimeout`: at least 60s.
- `pipelining: 4`: concurrent SSE streams multiplex.
- Headers/body/connect timeouts from `getUpstreamTimeoutConfig()`.

**SOCKS5 support** (lines 263-266 `isSocks5ProxyEnabled()`):
- SOCKS5 is ON by default (opt-OUT). Only explicit `ENABLE_SOCKS5_PROXY=false|0|no|off` disables it.

**Relay types** (line 25): `"vercel"`, `"deno"`, `"cloudflare"` -- these do NOT use dispatchers. They use `buildVercelRelayHeaders()` (lines 332-342) to wrap the upstream URL with `x-relay-target`/`x-relay-path`/`x-relay-auth` headers and fetch the relay endpoint directly through a pooled `RELAY_POOL_AGENT` in `proxyFetch.ts` (lines 41-48).

#### Dispatcher cache (`proxyDispatcherCache.ts`, lines 1-146):
- Global `Map<string, Dispatcher>` stored on `globalThis[Symbol.for("omniroute.proxyDispatcher.cache")]`.
- `RoundRobinDispatcher` class (lines 27-67): wraps N one-connection Agents, round-robins `dispatch()` calls. Used for the default direct dispatcher to avoid one SSE stream monopolizing a socket.
- `getDefaultDispatcher()` (proxyDispatcher.ts line 166-173): lazy-creates a `RoundRobinDispatcher` of N single-connection Agents (N = `OMNIROUTE_DIRECT_DISPATCHER_CONNECTIONS`, default 32).
- `getRetryDispatcher()` (proxyDispatcher.ts lines 188-200): A no-keep-alive Agent for retrying socket failures.
- `getProxyRetryDispatcher(proxyUrl)` (proxyDispatcher.ts lines 524-548): Same for the proxy path.
- Cache is capacity-bounded: `MAX_DISPATCHER_CACHE_ENTRIES = 512`, oldest evicted first. `clearDispatcherCache()` closes all dispatchers.

---

### 4. `account.proxy` in `open-sse/executors/opencode.ts`

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`

#### How `account.proxy` is resolved:

**`syncAccountsFromCredentials(credentials)`** (lines 160-189):
1. Reads `credentials.providerSpecificData.fingerprints` (array of account ID strings).
2. Reads `credentials.providerSpecificData.accountProxies` (array of `AccountProxyConfig`, defined in `/opt/OmniRoute/open-sse/executors/accountRotation.ts` lines 23-33):
   ```ts
   { fingerprint: string; proxy: { type: string; host: string; port: number; username?: string; password?: string; relayAuth?: string; } | null; }
   ```
3. Builds a `Map<fingerprint, proxy | null>` from accountProxies.
4. Maps fingerprints to `OpencodeAccountState` objects, preserving prior cooldown/fail state and resolving proxy from the map.
5. If no fingerprints configured, keeps a single default direct account (`proxy: null`).

#### How `account.proxy` is used in `execute()` (lines 204-355):

1. **Fast path** (lines 236-240): If only one account and no proxies configured, delegates directly to `super.execute(input)` (no proxy context wrapping).

2. **Multi-account rotation loop** (lines 260-338):
   - `pickAccount()` selects the next available account via round-robin (skipping cooled-down accounts).
   - **Line 292-294 -- the key proxy wrapping:**
     ```ts
     result = (await runWithProxyContext(account.proxy, () =>
       super.execute({ ...input, skipUpstreamRetry: true })
     )) as HttpExecuteResult;
     ```
     This wraps the entire BaseExecutor dispatch (including intra-URL 429 retries) inside a `runWithProxyContext()` call. The `account.proxy` (which is the structured object `{ type, host, port, ... }` or `null`) is passed directly. `proxyConfigToUrl()` inside `runWithProxyContext` converts it to a URL string.
   
3. **Error handling** (lines 295-326):
   - Network errors (`catch` block): Only rotate to the next account if `isNetworkErrorRotatable(account)` returns true (i.e., the account has its own proxy -- line 107-108 of `accountRotation.ts`).
   - If no dedicated proxy (shared egress) and `sharedEgressGuardEnabled`: marks cooldown, sets `sharedEgressDown = true`, and skips subsequent proxy-less accounts (lines 264-270).
   - If no dedicated proxy and guard disabled: throws immediately (does not rotate).

4. **429 handling** (lines 330-334): Marks cooldown, logs, continues to next account.

5. **Success** (lines 336-337): Clears consecutive fails, returns result.

---

### 5. AsyncLocalStorage / Context-Based Proxy Injection Mechanisms

**Primary mechanism -- `/opt/OmniRoute/open-sse/utils/proxyFetch.ts`:**

1. **`proxyContext`** (`AsyncLocalStorage<unknown>`, line 375/392/404):
   - Process-global singleton stored on `globalThis[Symbol.for("omniroute.proxyFetch.state")].proxyContext`.
   - Written by `runWithProxyContext()` via `proxyContext.run(contextValue, fn)` at line 654.
   - Read by `resolveProxyForRequest()` via `proxyContext.getStore()` at line 525.
   - Read by `patchedFetch()` via `resolveProxyForRequest()` at line 747 -- this is the PATCHED `globalThis.fetch` (line 1158), so ANY `fetch()` call within a `runWithProxyContext` scope automatically routes through the proxy.

2. **`appliedProxyContext`** (`AsyncLocalStorage<AppliedProxySink>`, line 174):
   - Separate telemetry-only ALS for recording which proxy was actually applied (lines 163-185).
   - Written by `runWithAppliedProxyCapture()` at line 183.
   - Read inside `runWithProxyContext()` at lines 670-671 to record the applied proxy.

3. **`tlsFingerprintContext`** (`AsyncLocalStorage<TlsFingerprintStore>`, line 401/405):
   - Separate ALS for per-account TLS fingerprint tracking (lines 157-161, 1172-1208).
   - Written by `runWithTlsTracking()` at line 1206.
   - Read by `patchedFetch()` at lines 758, 1042 to decide if TLS fingerprint spoofing should be applied.

4. **`DIRECT_PROXY_CONTEXT`** sentinel (`Symbol.for("omniroute.proxyFetch.direct-context")`, line 382):
   - A special value stored in `proxyContext` to indicate "direct connection, bypass all proxies including env vars".
   - Set by `runDirect()` at line 588.
   - Checked by `resolveProxyForRequest()` at line 526.

5. **Global fetch patching** (lines 1157-1160):
   - `globalThis.fetch = patchedFetch;` -- replaces the native `fetch` with the proxy-aware version.
   - `patchedFetch()` calls `resolveProxyForRequest()` which reads the `AsyncLocalStorage` context to determine whether to proxy, go direct, or use env vars.
   - This means ALL `fetch()` calls in the process automatically participate in proxy routing when inside a `runWithProxyContext()` scope -- no explicit dispatcher passing needed.

---

### Summary of all file:line citations

| Item | File | Lines |
|------|------|-------|
| `runWithProxyContext()` definition | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 563-711 |
| `runWithProxyContextOrDirect()` definition | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 726-728 |
| `proxyContext` (AsyncLocalStorage) creation | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 375, 392, 404 |
| `proxyContext.run()` call | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 654 |
| `proxyContext.getStore()` reads | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 525, 574, 935 |
| `appliedProxyContext` (telemetry ALS) | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 174 |
| `runWithAppliedProxyCapture()` | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 183-185 |
| `resolveProxyForRequest()` | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 512-543 |
| `patchedFetch()` (globalThis.fetch replacement) | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 730-1142 |
| `globalThis.fetch = patchedFetch` | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 1158 |
| `DIRECT_PROXY_CONTEXT` sentinel | `/opt/OmniRoute/open-sse/utils/proxyFetch.ts` | 382, 526, 588 |
| `createProxyDispatcher()` | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 497-515 |
| `buildProxyDispatcher()` (core agent creation) | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 445-495 |
| SOCKS5 dispatcher branch | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 456-474 |
| HTTP/HTTPS ProxyAgent branch | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 482-495 |
| `isSocks5ProxyEnabled()` | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 263-266 |
| `proxyConfigToUrl()` | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 349-402 |
| `normalizeProxyUrl()` | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 275-330 |
| Relay types (`vercel`, `deno`, `cloudflare`) | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 25 |
| `getDefaultDispatcher()` (round-robin) | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 166-173 |
| `getProxyRetryDispatcher()` | `/opt/OmniRoute/open-sse/utils/proxyDispatcher.ts` | 524-548 |
| Dispatcher cache management | `/opt/OmniRoute/open-sse/utils/proxyDispatcherCache.ts` | 1-146 |
| `RoundRobinDispatcher` class | `/opt/OmniRoute/open-sse/utils/proxyDispatcherCache.ts` | 27-67 |
| `createSocksDispatcherWithFamily()` | `/opt/OmniRoute/open-sse/utils/socksConnectorWithFamily.ts` | 77-89 |
| SOCKS5 connector with family pin | `/opt/OmniRoute/open-sse/utils/socksConnectorWithFamily.ts` | 42-74 |
| Proxy fallback (auto-select) | `/opt/OmniRoute/open-sse/utils/proxyFallback.ts` | 1-439 |
| `AccountProxyConfig` type | `/opt/OmniRoute/open-sse/executors/accountRotation.ts` | 23-33 |
| `isNetworkErrorRotatable()` | `/opt/OmniRoute/open-sse/executors/accountRotation.ts` | 107-108 |
| `OpencodeExecutor.syncAccountsFromCredentials()` | `/opt/OmniRoute/open-sse/executors/opencode.ts` | 160-189 |
| `OpencodeExecutor.execute()` | `/opt/OmniRoute/open-sse/executors/opencode.ts` | 204-355 |
| Proxy wrapping in account rotation loop | `/opt/OmniRoute/open-sse/executors/opencode.ts` | 292-294 |
| `directFetchWithBoundedResponseStart()` | `/opt/OmniRoute/open-sse/utils/directResponseStartTimeout.ts` | 56-77 |
