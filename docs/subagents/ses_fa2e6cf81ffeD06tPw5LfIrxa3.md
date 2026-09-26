# Subagent report `ses_fa2e6cf81ffeD06tPw5LfIrxa3`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa2e8f0f4ffetzSOQZfg81SxkI`
- title: Search auth.ts markAccountUnavailable (@explore subagent)
- started: 2026-09-01T13:12:07Z
- messages: 11
- tokens in/out/reasoning: 107497/7269/0

---

I now have a comprehensive understanding of the entire system. Here is my full report:

---

## Comprehensive Report: Connection Cooldown, Credential Selection, and Account Marking in OmniRoute

---

### 1. `markAccountUnavailable` -- All Files That Define or Call It

**Definition:**
- `/opt/OmniRoute/src/sse/services/auth.ts` -- line **2437** (export declaration)

**Call Sites (production code):**
- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` -- lines 2, 533 (imported and called for 401 fallback)
- `/opt/OmniRoute/src/sse/handlers/chat.ts` -- lines 14, 1986, 2035, 2279 (imported and called in the chat request fallback loop)
- `/opt/OmniRoute/open-sse/handlers/embeddings.ts` -- lines 39, 465 (imported and called for embedding hard failures)

**Test Files Calling It:**
- `/opt/OmniRoute/tests/unit/embedding-account-cooldown-10347.test.ts` -- lines 37, 41, 61, 65, 83
- `/opt/OmniRoute/tests/unit/account-fallback-service.test.ts` -- lines 1625, 1657, 1670, 1687, 1704, 1716, 1739, 1753, 1785, 1813, 1840, 1863, 1914
- `/opt/OmniRoute/tests/unit/model-lockout-max-cooldown.test.ts` -- lines 183, 206, 212
- `/opt/OmniRoute/tests/unit/mark-account-unavailable-numeric-epoch-guard.test.ts` -- lines 30, 50, 72
- `/opt/OmniRoute/tests/unit/egress-ip-lock-10880.test.ts` -- lines 108, 166, 294, 348, 410, 444, 489, 546, 571, 602, 631, 680, 715, 759, 808
- `/opt/OmniRoute/tests/unit/sse-auth-exclusive-leases.test.ts` -- line 491
- `/opt/OmniRoute/tests/unit/chatcore-translation-paths.test.ts` -- line 2588
- `/opt/OmniRoute/tests/unit/auth-antigravity-account-retry-v2.test.ts` -- line 136

**Referenced in comments/docs (not call sites):**
- `/opt/OmniRoute/open-sse/config/providerErrorRules.ts` -- lines 208, 238, 269, 286, 289
- `/opt/OmniRoute/open-sse/services/combo/targetExhaustion.ts` -- lines 31, 101, 110, 137
- `/opt/OmniRoute/open-sse/services/combo/comboPredicates.ts` -- line 265
- `/opt/OmniRoute/src/sse/services/sessionAffinityPin.ts` -- line 194
- `/opt/OmniRoute/src/sse/services/vertexErrorClassifier.ts` -- line 21
- `/opt/OmniRoute/src/sse/services/autoDisableBannedAccount.ts` -- line 2
- `/opt/OmniRoute/src/lib/usage/providerLimits.ts` -- line 540
- `/opt/OmniRoute/src/lib/quota/connectionRecovery.ts` -- lines 5, 28
- `/opt/OmniRoute/src/lib/api/modelTestRunner.ts` -- line 578

---

### 2. `markAccountUnavailable` -- Full Function Body

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`
**Lines:** 2437-3066 (approximately 630 lines)

**Signature:**
```ts
export async function markAccountUnavailable(
  connectionId: string,
  status: number,
  errorText: string,
  provider: string | null = null,
  model: string | null = null,
  providerProfile = null,
  options: {
    persistUnavailableState?: boolean;
    isCombo?: boolean;
  } = {}
)
```

**Key flow:**
1. **Mutex lock** (line 2450): Acquires a per-connection mutex (`markMutexes`) to prevent concurrent marks on the same connection.
2. **Resource-404 bypass** (line 2462): Skips marking for resource-level 404s.
3. **Reads current connection** (line 2466): Fetches all provider connections, finds the target, reads `backoffLevel`.
4. **Terminal status guard** (line 2473-2480): If connection is already in a terminal state (`banned`/`expired`/`credits_exhausted`), returns `shouldFallback: true` without overwriting.
5. **Anti-thundering-herd guard** (line 2482-2501): If `rateLimitedUntil` is still in the future (connection already cooled down), skips the duplicate mark. Uses `cooldownUntilMs()` for safe numeric-epoch parsing.
6. **Codex scope guard** (line 2503-2516): For Codex provider, checks if a scope-specific cooldown already exists.
7. **Model-unsupported 400** (line 2518-2536): For provider-wide unsupported model 400s, returns `shouldFallback: false` to let combo advance.
8. **Calls `checkFallbackError()`** (line 2545-2553): Classifies the error via `checkFallbackError()` from accountFallback.ts.
9. **Probe isolation** (line 2561-2580): If the failure comes from a model test (not a real request), records the error but does NOT alter routing state (no cooldown, no terminal status).
10. **Connection-scope rule** (lines 2601-2644, agentrouter branch): For providers with `honorsRuleLockScope`, applies connection-wide cooldown via `updateProviderConnection` setting `rateLimitedUntil`.
11. **Egress-IP bucketed lockout** (lines 2647-2718): For egress-bucketed providers (like opencode free tier), cools down ALL sibling connections sharing the same egress IP.
12. **Per-model quota lockout** (lines 2722-2810): For `hasPerModelQuota` providers, uses `recordModelLockoutFailure()` for model-level lockout (connection stays active).
13. **Alibaba free-tier drain** (lines 2816-2858): Special handling for Alibaba free quota.
14. **Grok-web 403** (lines 2861-2883): Per-model lockout for Grok mode/model permission failures.
15. **Terminal status resolution** (lines 2885-2901): `resolveTerminalConnectionStatus()` determines if the error warrants a permanent status change.
16. **Per-model 403** (lines 2903-2940): Per-model subscription/permission 403 model-only lockout.
17. **Local provider 404** (lines 2942-2973): Model-only lockout (connection stays active for other models).
18. **Codex per-scope lockout** (lines 2977-3011): Codex-specific scope-aware cooldown.
19. **Generic persistence** (lines 3013-3045): For all other cases, writes `rateLimitedUntil` and `testStatus: "unavailable"` (when `persistUnavailableState` is true and `disableCooling` is false).
20. **Auto-disable** (line 3048): Calls `maybeAutoDisableBannedAccount` for permanently banned accounts.

---

### 3. `getProviderCredentials` -- Full Function Body

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`
**Lines:** 1168-~2050 (approximately 880 lines)

**Signature:**
```ts
export async function getProviderCredentials(
  provider: string,
  excludeConnectionId: string | null = null,
  allowedConnections: string[] | null = null,
  requestedModel: string | null = null,
  options: CredentialSelectionOptions = {}
)
```

**Key flow:**
1. **Selection mutex** (line 1175): Acquires a per-provider selection lock.
2. **No-auth providers** (lines 1182-1218): Returns synthetic credentials for providers like opencode.
3. **Fetch connections** (lines 1239-1256): Loads all active connections from DB (cached read).
4. **Session affinity** (lines 1275-1292): Applies session-affinity pin from previous requests.
5. **Forced/pool connection resolution** (lines 1294-1309): Resolves forced connections for credential pools.
6. **Auto-decay backoff** (lines 1431-1444): For connections whose `rateLimitedUntil` has passed and `backoffLevel > 0`, resets backoff to 0 (lazy recovery).
7. **Filter unavailable connections** (lines 1450-1496): Filters out:
   - Excluded connections
   - Model-excluded connections (per-connection model rules)
   - Rate-limited connections: `isAccountUnavailable(c.rateLimitedUntil)` -- see line 1460
   - Terminal connections: `isTerminalConnectionStatusForModel()`
   - Codex scope-limited connections
   - Per-model locked connections: `isModelLocked(provider, c.id, requestedModel)`
8. **Quota policy filtering** (lines 1659-1727): Quota-aware partitioning.
9. **Selection strategy** (lines 1806-1970): Supports `fill-first`, `round-robin`, `p2c`, `strict-random` strategies.

**`getProviderCredentialsWithQuotaPreflight`** (line 2072): A wrapper that adds upstream quota preflight checking before calling `getProviderCredentials`.

---

### 4. `clearAccountError` -- Full Function Body

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`
**Lines:** 3072-3098

```ts
export async function clearAccountError(
  connectionId: string,
  currentConnection: Partial<RecoverableConnectionState>
) {
  // Only update if currently has error status
  const hasError =
    (currentConnection.testStatus && currentConnection.testStatus !== "active") ||
    currentConnection.lastError ||
    currentConnection.rateLimitedUntil ||
    currentConnection.errorCode ||
    currentConnection.lastErrorType ||
    currentConnection.lastErrorSource;

  if (!hasError) return; // Skip if already clean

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
  log.info("AUTH", `Account ${connectionId.slice(0, 8)} error cleared`);
}
```

**Call sites:**
- `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` -- line 505 (called on successful request)
- `/opt/OmniRoute/src/sse/services/auth.ts` -- line 3129 (called from `clearRecoveredProviderState`)
- `/opt/OmniRoute/src/lib/quota/connectionRecovery.ts` -- line 219 (proactive recovery scheduler)

There is also `clearRecoveredProviderState` (lines 3112-3131) which adds CAS (Compare-And-Swap) semantics for concurrent-safe clearing.

---

### 5. How `rateLimitedUntil` Is Set and Read

**Set (written) in:**
- `/opt/OmniRoute/src/sse/services/auth.ts`:
  - Line 923/934: During preflight quota blocking
  - Line 2422: Egress-IP sibling cooldown (`applyEgressIpLockout`)
  - Line 2637: Connection-scope cooldown (agentrouter branch)
  - Line 2708: Egress-bucketed lockout of the failing connection
  - Line 3036: Generic persistence path (`getUnavailableUntil(cooldownMs)`)
  - Line 3042: When cooldownMs is 0 or `disableCooling` is true, set to `null`
  - Line 3094: Cleared to `null` by `clearAccountError`

**Read (checked) in:**
- `/opt/OmniRoute/src/sse/services/auth.ts`:
  - Line 1154: Copied into credential result object
  - Line 1368: Debug logging
  - Line 1439: Auto-decay gate: `!isAccountUnavailable(c.rateLimitedUntil)` resets backoff
  - Line 1460: **Primary filtering**: `isAccountUnavailable(c.rateLimitedUntil)` excludes connection from selection
  - Line 1527: Debug logging of rate-limited status
  - Line 1562: `parseFutureDateMs(connection.rateLimitedUntil)` for cooldown inspection
  - Line 1700: Building mixed-availability retry-after
  - Line 2415: Egress-IP sibling cooldown guard (never shorten existing)
  - Line 2489-2495: Anti-thundering-herd guard: `cooldownUntilMs(conn.rateLimitedUntil)`

**How `isAccountUnavailable` works** (accountFallback.ts line 1983):
```ts
export function isAccountUnavailable(unavailableUntil: string | Date | null | undefined): boolean {
  if (!unavailableUntil) return false;
  const ms = cooldownUntilMs(unavailableUntil);
  return Number.isFinite(ms) && ms > Date.now();
}
```
It is a simple timestamp check. When `rateLimitedUntil` is in the past, the connection becomes eligible again (lazy recovery).

**How `cooldownUntilMs` works** (accountFallback.ts line 1971):
```ts
export function cooldownUntilMs(value: string | number | Date | null | undefined): number {
  if (value === null || value === undefined || value === "") return NaN;
  if (value instanceof Date) return value.getTime();
  if (typeof value === "number") return value;
  const raw = value.trim();
  if (/^\d+(\.\d+)?$/.test(raw)) return Number(raw);
  return new Date(raw).getTime();
}
```
It handles ISO timestamps, numeric epochs, and Date objects.

---

### 6. Account + Proxy Pair Tracking in the Cooldown Logic

**There is NO (account + proxy) pair tracking in the cooldown logic.**

The cooldown system operates at three granularities:

1. **Connection scope** (`rateLimitedUntil` on the connection row): One key/account is cooled down. The cooldown is keyed solely by `connectionId`.

2. **Model scope** (in-memory `modelLockout` map keyed by `provider + connectionId + model`): A specific model on a specific connection is locked out. The connection stays active for other models.

3. **Egress-IP scope** (line 2365, `applyEgressIpLockout`): This is the closest thing to proxy-aware tracking. When an egress-bucketed provider (e.g., the opencode free tier) returns 429, the function looks up the failing connection's last known egress IP from the `proxy_logs` table and cools down ALL sibling connections that share the same egress IP. However, this is an **egress-IP-family** scope, not an (account + proxy) pair scope. The cooldown is still written individually to each sibling's `rateLimitedUntil` field.

There is proxy resolution for per-account proxy assignment (via `/opt/OmniRoute/src/sse/services/noAuthProxyResolution.ts`), where no-auth providers store a `proxyId` or inline `proxy` per account. But this is for routing (which proxy to use for which account), not for cooldown tracking. The cooldown system does not differentiate by which proxy was used for a given connection -- it cools down the entire connection regardless of its proxy configuration.

**Summary of proxy-related behavior in cooldown:**
- `/opt/OmniRoute/src/sse/services/auth.ts` line 2365-2434 (`applyEgressIpLockout`): Reads `proxy_logs.egress_ip` to find siblings sharing the same exit IP. This is a best-effort IP-family lockout, not an (account, proxy) pair.
- No structure tracks "connection X failed via proxy Y, so cool down (X, Y) but leave (X, Z) active."
- The `rateLimitedUntil` field is a single scalar per connection row, with no proxy dimension.

---

### Summary of All Relevant Source Files

| File | Role |
|---|---|
| `/opt/OmniRoute/src/sse/services/auth.ts` | **Primary**: defines `markAccountUnavailable` (line 2437), `getProviderCredentials` (line 1168), `getProviderCredentialsWithQuotaPreflight` (line 2072), `clearAccountError` (line 3072), `clearRecoveredProviderState` (line 3112), `applyEgressIpLockout` (line 2365), anti-thundering-herd mutex (line 975) |
| `/opt/OmniRoute/open-sse/services/accountFallback.ts` | **Error classification**: defines `checkFallbackError` (line 1484), `isAccountUnavailable` (line 1983), `getUnavailableUntil` (line 1992), `cooldownUntilMs` (line 1971), `getEarliestRateLimitedUntil` (line 1999), `recordModelLockoutFailure`, `isModelLocked`, provider profile resolution |
| `/opt/OmniRoute/src/sse/handlers/chat.ts` | **Caller**: imports and calls `markAccountUnavailable` (lines 1986, 2035, 2279) and `getProviderCredentialsWithQuotaPreflight` (lines 984, 1569) |
| `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts` | **Caller**: imports and calls `markAccountUnavailable` (line 533) and `clearAccountError` (line 505) |
| `/opt/OmniRoute/open-sse/handlers/embeddings.ts` | **Caller**: imports and calls `markAccountUnavailable` (line 465) |
| `/opt/OmniRoute/src/lib/quota/connectionRecovery.ts` | **Proactive recovery**: dynamically imports and calls `clearAccountError` (line 219) |
| `/opt/OmniRoute/src/sse/services/autoDisableBannedAccount.ts` | **Terminal handler**: called from `markAccountUnavailable` for permanent bans |
| `/opt/OmniRoute/src/sse/services/noAuthProxyResolution.ts` | **Proxy resolution**: resolves per-account proxy references (not cooldown related) |
