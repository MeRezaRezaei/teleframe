# Subagent report `ses_fa2f220acffezH94r9q12FrBAO`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Find egress-bucketed cooldown logic (@explore subagent)
- started: 2026-09-01T12:59:45Z
- messages: 8
- tokens in/out/reasoning: 290188/5864/0

---

I now have all the information needed. Here is the comprehensive report:

---

## Search Results

### 1. Egress-Bucketed Sibling Cooldown Logic in `src/sse/services/auth.ts`

#### Line 2383 -- IP-bucketed comment in `applyEgressIpLockout()`

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, lines 2370-2434

This function is called when an egress-bucketed provider (like opencode) hits a 429. It looks up ALL sibling connection IDs that share the same egress IP via the `proxy_logs` table, then applies the same cooldown to each sibling:

```typescript
// Line 2382-2386:
// Siblings are scoped to the allowlisted provider family: the egress IP
// budget is per provider (the opencode free tier is IP-bucketed, not
// account-bucketed — see #9611), so a 429 from one provider must never
// cool an unrelated provider sharing the same host IP (the default
// no-proxy deployment egresses everything through one IP).
```

Key logic (lines 2393-2430):
- Queries `proxy_logs` for all `connection_id` entries sharing the same `egress_ip` within the `EGRESS_IP_LOOKUP_WINDOW_MS` window, filtered to the allowlisted provider family via `egressBucketedLockProviders()`.
- Iterates sibling connection IDs, re-reads each via `getProviderConnectionById()`, and applies cooldown via `updateProviderConnection()` with `testStatus: "unavailable"` and `rateLimitedUntil` set to `getUnavailableUntil(cooldownMs)`.
- Skips siblings already in cooldown (never shortens) and those in terminal states.

#### Lines 2647-2718 -- Egress-bucketed cooldown branch in `markAccountUnavailable()`

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, lines 2647-2718

This is the decision branch that detects when the egress-bucketed cooldown should fire:

```typescript
// Line 2647-2648:
// #10880 — egress-bucketed providers: the upstream quota is per EGRESS IP,
// not per account (the opencode free tier is IP-bucketed, not
// account-bucketed — see #9611).
```

Conditions (lines 2683-2691):
```typescript
const egressBucketed = isEgressBucketedLockScope(provider);
if (
  status === 429 &&
  egressBucketed &&
  (fallbackResult.reason === RateLimitReason.QUOTA_EXHAUSTED ||
    fallbackResult.reason === RateLimitReason.RATE_LIMIT_EXCEEDED) &&
  !fallbackResult.permanent &&
  !fallbackResult.creditsExhausted &&
  !disableCooling
)
```

When triggered (lines 2702-2717):
1. Marks the failing connection itself with `updateProviderConnection()` (lines 2702-2710).
2. Calls `applyEgressIpLockout()` to cool all provider-family siblings sharing the same egress IP (lines 2711-2716).
3. Returns `{ shouldFallback: true, cooldownMs }` (line 2717).

---

### 2. How `providerSpecificData.fingerprints` and `providerSpecificData.accountProxies` Are Persisted/Saved

#### UI Component: `NoAuthAccountCard`

**File:** `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx` (628 lines)

This is the primary UI component that manages fingerprints and per-account proxies. It persists data via REST API calls:

**Adding a new fingerprint (lines 182-219):**
- If no connection exists, `POST /api/providers` with `providerSpecificData: { [dataKey]: [accountId] }` (dataKey defaults to `"fingerprints"`, line 97).
- If a connection exists, `PUT /api/providers/${conn.id}` with `providerSpecificData: { [dataKey]: updatedArray }`.

**Removing a fingerprint (lines 238-257):**
- `PUT /api/providers/${conn.id}` with both the updated `fingerprints` array (minus the removed ID) and the updated `accountProxies` array (minus the matching entry).

**Saving per-account proxy (lines 285-330):**
- `PUT /api/providers/${conn.id}` with `providerSpecificData: { accountProxies: updatedProxies }`.
- Two proxy storage modes:
  - **By-id reference** (Proxy Pool dropdown): `{ fingerprint, proxyId }` (line 294).
  - **Custom inline proxy**: `{ fingerprint, proxy: { type, host, port, username?, password? } }` (lines 298-309).

**Distributing proxies (lines 332-360):**
- Round-robins `savedProxies` across all accounts: `{ fingerprint, proxyId }` (lines 345-348).
- `PUT /api/providers/${conn.id}` with `providerSpecificData: { accountProxies: updatedProxies }`.

#### API Route Persistence

**File:** `/opt/OmniRoute/src/app/api/providers/[id]/route.ts`, lines 239-261

The PUT handler performs a **partial merge** of `providerSpecificData`:
```typescript
// Line 239-245:
// Merge providerSpecificData (partial update — preserve existing keys not sent by caller)
if (incomingPsd !== undefined && incomingPsd !== null && typeof incomingPsd === "object") {
  const existingPsd =
    existing.providerSpecificData && typeof existing.providerSpecificData === "object"
      ? existing.providerSpecificData
      : {};
  const mergedPsd = { ...existingPsd, ...incomingPsd };
```

This then calls `normalizeProviderSpecificData()` and passes to `updateProviderConnection()` in the DB layer.

#### DB Layer

**File:** `/opt/OmniRoute/src/lib/db/providers.ts`, lines 767-768, 805, 843-847

The `providerSpecificData` is stored as a JSON-serialized TEXT column (`provider_specific_data`) in the `provider_connections` table:
```typescript
providerSpecificData: conn.providerSpecificData
  ? JSON.stringify(conn.providerSpecificData)
```

On read, the `caseMapping.ts` module (line 46) parses it back:
```typescript
} else if (camelKey === "providerSpecificData" && typeof v === "string") {
```

---

### 3. `NoAuthAccountCard` Component and Related Controls

**File:** `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx` -- full component (92-628)

Exported from: `/opt/OmniRoute/src/shared/components/index.tsx`, line 44:
```typescript
export { default as NoAuthAccountCard } from "./NoAuthAccountCard";
```

**Used in:** `/opt/OmniRoute/src/app/(dashboard)/dashboard/providers/[id]/components/NoAuthProviderControls.tsx` (lines 5, 146)

The `NoAuthProviderControls` wrapper (lines 22-183) adds:
- Provider enable/disable toggle via `blockedProviders` settings (lines 60-94).
- Provider-level proxy control button (lines 128-142).
- Conditional rendering of `NoAuthAccountCard` for providers in the `ACCOUNT_PROVIDER_NAMES` map (currently `opencode` and `dahl`, line 10-13).
- For `dahl` provider: generates API keys via `POST /api/dahl/tokens` and supports manual key input (lines 96-124).

---

### 4. The `syncAccountsFromCredentials` Flow

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`, lines 155-189 and 234

#### Definition (lines 160-189):

```typescript
private syncAccountsFromCredentials(credentials: ProviderCredentials): void {
  const psd = credentials?.providerSpecificData;
  const fingerprints = Array.isArray(psd?.fingerprints)
    ? (psd!.fingerprints as unknown[]).filter((f): f is string => typeof f === "string")
    : [];

  const accountProxies = psd?.accountProxies as OpencodeAccountProxyConfig[] | undefined;
  const proxyMap = Array.isArray(accountProxies)
    ? new Map(accountProxies.map((ap) => [ap.fingerprint, ap.proxy ?? null] as const))
    : null;

  if (fingerprints.length === 0) {
    // No configured accounts — keep a single direct account.
    this.accounts = [{ fingerprint: "", cooldownUntil: 0, consecutiveFails: 0, proxy: null }];
    this.nextAccountIdx = 0;
    return;
  }

  const previous = new Map(this.accounts.map((a) => [a.fingerprint, a] as const));
  this.accounts = fingerprints.map((fp) => {
    const prior = previous.get(fp);
    return {
      fingerprint: fp,
      cooldownUntil: prior?.cooldownUntil ?? 0,
      consecutiveFails: prior?.consecutiveFails ?? 0,
      proxy: proxyMap ? (proxyMap.get(fp) ?? null) : null,
    };
  });
  if (this.nextAccountIdx >= this.accounts.length) this.nextAccountIdx = 0;
}
```

#### Invocation (line 234 in `execute()`):

```typescript
this.syncAccountsFromCredentials(input.credentials);
```

#### How credentials reach the executor -- the full data flow:

1. **UI (NoAuthAccountCard)** writes `fingerprints` + `accountProxies` → `PUT /api/providers/${id}` → merged into `provider_connections.provider_specific_data` (JSON TEXT column in SQLite).

2. **Credential hydration** at request time in `src/sse/services/auth.ts`:
   - `loadNoAuthProviderSpecificData()` (lines 769-787) reads provider connection rows, merges fingerprints/accountProxies via `mergeNoAuthProviderSpecificData()` (lines 742-756), and resolves by-id proxy references via `resolveAccountProxiesFromRegistry()` (lines 780-781).
   - Sibling resolution via `getNoAuthHydrationProviderIds()` from `noAuthProviderSiblings.ts` ensures that `opencode-zen` and `opencode-go` find fingerprints saved under the `opencode` connection row.

3. **Proxy resolution** in `src/sse/services/noAuthProxyResolution.ts` (lines 78-118):
   - `resolveAccountProxies()` converts `proxyId` references into live `{ type, host, port, ... }` objects by looking up the Proxy Pool registry (`getProxyById()`).
   - Custom inline proxies pass through unchanged.
   - Unknown/deleted `proxyId` degrades to `proxy: null` (direct egress).

4. **Executor receives** `input.credentials.providerSpecificData` which now contains resolved `fingerprints[]` and `accountProxies[]`. The executor's `syncAccountsFromCredentials()` maps each fingerprint to a rotation slot with its resolved proxy, preserving in-memory cooldown state from previous requests.

5. **Account rotation** occurs in `open-sse/executors/accountRotation.ts`:
   - `pickAccount()` (lines 59-75): Round-robin across accounts, skipping those in cooldown.
   - `markCooldown()` (lines 77-84): Exponential backoff on failure.
   - `markSuccess()` (lines 86-88): Resets consecutive fail counter.
   - `isNetworkErrorRotatable()` (lines 107-108): Only rotates on network errors if the account has its own proxy (not shared egress).

6. **Combo routing fingerprint expansion** in `open-sse/services/combo/fingerprintExpansion.ts` (lines 95-150) and `src/lib/combos/builderOptions.ts` (lines 233-261):
   - For combo routing, each fingerprint in a single connection row is expanded into a separate target for round-robin distribution.
   - Pinned accounts use `${rowId}|fp|${fingerprint}` encoding, split back by `splitFingerprintPin()`.

---

### Summary of All Key Files

| Topic | File | Lines |
|-------|------|-------|
| IP-bucketed comment | `/opt/OmniRoute/src/sse/services/auth.ts` | 2382-2386 |
| Egress-bucketed cooldown branch | `/opt/OmniRoute/src/sse/services/auth.ts` | 2647-2718 |
| `applyEgressIpLockout()` sibling cooldown | `/opt/OmniRoute/src/sse/services/auth.ts` | 2370-2434 |
| Fingerprint/accountProxy merge on hydration | `/opt/OmniRoute/src/sse/services/auth.ts` | 742-787 |
| `NoAuthAccountCard` component | `/opt/OmniRoute/src/shared/components/NoAuthAccountCard.tsx` | 1-628 |
| `NoAuthProviderControls` wrapper | `/opt/OmniRoute/src/app/(dashboard)/dashboard/providers/[id]/components/NoAuthProviderControls.tsx` | 1-183 |
| `syncAccountsFromCredentials()` | `/opt/OmniRoute/open-sse/executors/opencode.ts` | 160-189 |
| `syncAccountsFromCredentials()` invocation | `/opt/OmniRoute/open-sse/executors/opencode.ts` | 234 |
| Account rotation shared module | `/opt/OmniRoute/open-sse/executors/accountRotation.ts` | 1-109 |
| Sibling provider ID resolution | `/opt/OmniRoute/src/sse/services/noAuthProviderSiblings.ts` | 1-24 |
| Proxy Pool reference resolution | `/opt/OmniRoute/src/sse/services/noAuthProxyResolution.ts` | 1-119 |
| Combo fingerprint expansion | `/opt/OmniRoute/open-sse/services/combo/fingerprintExpansion.ts` | 1-150 |
| Combo builder fingerprint expansion | `/opt/OmniRoute/src/lib/combos/builderOptions.ts` | 222-261 |
| Provider error rules (IP-bucketed context) | `/opt/OmniRoute/open-sse/config/providerErrorRules.ts` | 50-62 |
| API PUT route (providerSpecificData merge) | `/opt/OmniRoute/src/app/api/providers/[id]/route.ts` | 239-261 |
