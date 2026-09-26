# Subagent report `ses_fa2de15f1ffeR7XbGInfRBQeTK`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Research cooldown and model lockout (@explore subagent)
- started: 2026-09-01T13:21:38Z
- messages: 7
- tokens in/out/reasoning: 146386/8136/0

---

Now I have all the data needed. Here is the comprehensive analysis:

---

## 1. Per-Model Lockout in `src/sse/services/auth.ts`

### `isPerModelQuotaProvider` — the gating predicate

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, line 2599  
**Definition:** `/opt/OmniRoute/open-sse/services/accountFallback.ts`, lines 784-801

```typescript
// open-sse/services/accountFallback.ts:784-801
export function hasPerModelQuota(
  provider: string | null | undefined,
  _model: string | null | undefined = null,
  connectionPassthroughModels?: boolean
): boolean {
  // Connection-level override takes precedence (e.g., user-configured ModelScope)
  if (typeof connectionPassthroughModels === "boolean") {
    return connectionPassthroughModels;
  }
  if (!provider) return false;
  if (getCanonicalLockProvider(provider) === "antigravity") return true;
  if (getCanonicalLockProvider(provider) === "codex") return true;
  if (provider === "gemini" || provider === "github") return true;
  if (provider === "antigravity" || provider === "agy") return true;
  if (getPassthroughProviders().has(provider)) return true;
  if (isCompatibleProvider(provider)) return true;
  return false;
}
```

**Called at:** `auth.ts:2599`
```typescript
const isPerModelQuotaProvider = hasPerModelQuota(provider, model, connectionPassthroughModels);
```

### `recordModelLockoutFailure` — the actual lockout function

**File:** `/opt/OmniRoute/open-sse/services/accountFallback.ts`, lines 666-758

```typescript
// accountFallback.ts:666-758
export function recordModelLockoutFailure(
  provider: string,
  connectionId: string,
  model: string,
  reason: string,
  status: number,
  fallbackCooldownMs: number,
  profile: ProviderProfile | null = null,
  options: {
    exactCooldownMs?: number | null;
    maxCooldownMs?: number;
    scope?: "exact" | "quota_family";
    exactCooldownIsUpstreamReset?: boolean;
  } = {}
) {
  ensureCleanupTimer();
  const key =
    options.scope === "exact"
      ? buildExactKey(getCanonicalLockProvider(provider), connectionId, model)
      : getModelLockKey(provider, connectionId, model, reason, status);
  const now = Date.now();
  cleanupModelLockKey(key, now);

  // For daily quota exhaustion (quota_exhausted), set cooldown until tomorrow 00:00
  if (reason === "quota_exhausted" && typeof options.exactCooldownMs !== "number") {
    options = { ...options, exactCooldownMs: getMsUntilTomorrow() };
  }

  const resetAfterMs = getFailureWindowMs(profile);
  const previous = modelFailureState.get(key);
  const withinWindow =
    previous &&
    now - previous.lastFailureAt <= previous.resetAfterMs + (previous.lastCooldownMs ?? 0);
  const failureCount = withinWindow ? previous.failureCount + 1 : 1;

  const baseCooldownMs = getModelLockBaseCooldown(status, fallbackCooldownMs, profile);
  const maxCooldownMs =
    typeof options.maxCooldownMs === "number" && options.maxCooldownMs > 0
      ? options.maxCooldownMs
      : null;
  const cooldownMs =
    typeof options.exactCooldownMs === "number" && options.exactCooldownMs > 0
      ? maxCooldownMs !== null && !options.exactCooldownIsUpstreamReset
        ? Math.min(options.exactCooldownMs, maxCooldownMs)
        : options.exactCooldownMs   // upstream resets bypass maxCooldownMs
      : Math.min(
          getScaledCooldown(
            baseCooldownMs,
            failureCount,
            profile?.maxBackoffSteps ?? BACKOFF_CONFIG.maxLevel
          ),
          maxCooldownMs ?? BACKOFF_CONFIG.max
        );

  modelFailureState.set(key, {
    failureCount,
    lastFailureAt: now,
    resetAfterMs,
    lastCooldownMs: cooldownMs,
  });

  const lockFn = options.scope === "exact" ? lockExactModel : lockModel;
  lockFn(provider, connectionId, model, reason, cooldownMs, {
    failureCount,
    lastFailureAt: now,
    resetAfterMs,
  });

  return { cooldownMs, failureCount, resetAfterMs };
}
```

### Per-model cooldown duration — the cascade

The per-model lockout duration is determined by this priority chain in `recordModelLockoutFailure`:

1. **`quota_exhausted` without `exactCooldownMs`** (line 702-704): defaults to **`getMsUntilTomorrow()`** (milliseconds until next UTC midnight).
2. **`exactCooldownMs` provided and > 0** (line 726-729): used directly, BUT capped to `maxCooldownMs` (default **30 min** per `modelLockoutSettings.ts`) unless `exactCooldownIsUpstreamReset === true`.
3. **`exactCooldownIsUpstreamReset === true`** (line 727-729): the exact cooldown is used WITHOUT capping at `maxCooldownMs` (for upstream signals like "Resets in 92h").
4. **Otherwise** (line 730-737): exponential backoff `baseCooldownMs * 2^(failureCount-1)`, capped at `BACKOFF_CONFIG.max` = **2 minutes** (or `maxCooldownMs` if configured).

The `auth.ts` call site at line 2768 passes `exactCooldownMs` from two sources:
- `fallbackResult.usedUpstreamRetryHint` (Retry-After header or reset header parsed in `checkFallbackError`)
- `fallbackResult.quotaResetHintMs` (text-parsed reset like "Resets in 13 days")

### Per-model lockout call sites in `auth.ts`

| Line | Status | Reason | Duration logic |
|------|--------|--------|----------------|
| 2768 | 404/429/5xx for passthrough models | not_found/rate_limited/quota_exhausted/server_error | Upstream hint or backoff. 500 specifically gets `cooldownMs: 0` (no lockout, line 2743-2755) |
| 2840 | Alibaba free-tier 403 | free_quota_exhausted | `ALIBABA_FREE_DRAINED_LOCK_MS` (exact) |
| 2862 | Grok-web 403 | forbidden | `profile.baseCooldownMs ?? COOLDOWN_MS.serviceUnavailable` (2s) |
| 2912 | Per-model 403 (non-terminal) | forbidden | Upstream hint or backoff |
| 2950 | Local provider 404 | not_found | `profile.baseCooldownMs ?? COOLDOWN_MS.notFoundLocal` (5s) |

---

## 2. Upstream Cooldown Duration — Timing Info Extraction

### `Retry-After` Header Parsing

**File:** `/opt/OmniRoute/open-sse/services/accountFallback.ts`, lines 1549-1581

```typescript
// accountFallback.ts:1549-1581 (inside checkFallbackError)
function parseResetFromHeaders(headers: Headers | Record<string, string> | null): number | null {
  if (!headers) return null;
  const recordHeaders = headers as Record<string, string>;

  // Retry-After header
  const retryAfter =
    typeof (headers as Headers).get === "function"
      ? (headers as Headers).get("retry-after")
      : recordHeaders["retry-after"] || recordHeaders["Retry-After"];

  if (retryAfter) {
    const seconds = Number.parseInt(retryAfter, 10);
    if (!Number.isNaN(seconds) && String(seconds) === String(retryAfter).trim()) {
      return Date.now() + seconds * 1000;
    }
    const date = new Date(retryAfter);
    if (!Number.isNaN(date.getTime())) return date.getTime();
  }

  // X-RateLimit-Reset
  const rlReset =
    typeof (headers as Headers).get === "function"
      ? (headers as Headers).get("x-ratelimit-reset")
      : recordHeaders["x-ratelimit-reset"] || recordHeaders["X-RateLimit-Reset"];

  if (rlReset) {
    const ts = Number.parseInt(rlReset, 10);
    if (!Number.isNaN(ts)) {
      return ts > 10000000000 ? ts : ts * 1000;
    }
  }
  return null;
}
```

This is consumed by `getUpstreamRetryHintMs()` at lines 1583-1597, which first checks if the provider profile has `useUpstreamRetryHints` enabled, then falls through to text parsing.

### `x-ratelimit-reset-requests` / `x-ratelimit-reset-tokens` Headers

**File:** `/opt/OmniRoute/open-sse/services/rateLimitManager/headers.ts`, lines 9-12

```typescript
// rateLimitManager/headers.ts:9-12
export const RATE_LIMIT_HEADERS = {
  remaining: "x-ratelimit-remaining-requests",
  reset: "x-ratelimit-reset-requests",
  // ...
  resetTokens: "x-ratelimit-reset-tokens",
};
```

These are consumed for the **rate-limit manager** (token bucket per API key), NOT for the fallback cooldown. The provider-specific rules consume them:

**File:** `/opt/OmniRoute/open-sse/config/providerErrorRules.ts`, lines 87-99

```typescript
// providerErrorRules.ts:87-99
{
  id: "opencode-quota-exhausted-headers",
  match: ({ status, headers }) => {
    if (status !== 429) return null;
    const remainingRequests = headers["x-ratelimit-remaining-requests"];
    if (remainingRequests === "0") {
      return { reason: "quota_exhausted", scope: "connection" };
    }
    const remainingTokens = headers["x-ratelimit-remaining-tokens"];
    if (remainingTokens === "0") {
      return { reason: "quota_exhausted", scope: "connection" };
    }
    return null;
  },
},
```

### `quotaTextCooldowns.ts` — Text-Based Cooldown Mapping

**File:** `/opt/OmniRoute/open-sse/services/quotaTextCooldowns.ts` (full file, 145 lines)

Three text classifiers with fixed cooldown durations:

| Function | Text Pattern | Cooldown | Line |
|----------|-------------|----------|------|
| `buildSubscriptionQuotaFallback` | "usage limit reached", "claude pro usage limit", etc. | **1 hour** (60 min) or upstream `Retry-After` | 46, 60-76 |
| `buildWeeklyQuotaFallback` | "weekly usage limit", "weekly limit reached", "reached your weekly" | **24 hours** | 94, 104-111 |
| `buildSessionQuotaFallback` | "session usage limit", "session limit reached" | **5 hours** | 128, 138-145 |

```typescript
// quotaTextCooldowns.ts:46
const SUBSCRIPTION_QUOTA_COOLDOWN_MS = 60 * 60 * 1000; // 1 hour
// quotaTextCooldowns.ts:94
const WEEKLY_QUOTA_COOLDOWN_MS = 24 * 60 * 60 * 1000; // 24 hours
// quotaTextCooldowns.ts:128
const SESSION_QUOTA_COOLDOWN_MS = 5 * 60 * 60 * 1000; // 5 hours
```

### `providerErrorRules.ts` — Opencode-Specific Rules

**File:** `/opt/OmniRoute/open-sse/config/providerErrorRules.ts`, lines 63-117

Three opencode rules (registered for `opencode`, `opencode-go`, `opencode-cli` at line 257-259):

| Rule ID | Trigger | Cooldown | Scope | Lines |
|---------|---------|----------|-------|-------|
| `opencode-monthly-quota-resets-in` | 429 + body contains "monthly usage limit reached" | **Parsed from body** via `parseResetCountdownMs()` (e.g. "Resets in 13 days" = 13 days) | connection | 66-85 |
| `opencode-quota-exhausted-headers` | 429 + `x-ratelimit-remaining-requests: 0` OR `x-ratelimit-remaining-tokens: 0` | None (falls through to engine default backoff) | connection | 87-99 |
| `opencode-quota-exhausted-body` | 429 + body contains "organization_quota_exceeded" / "account_quota_exceeded" / "plan_limit_reached" | None (falls through to engine default backoff) | connection | 101-116 |

The `parseResetCountdownMs` function at lines 389-414:
```typescript
// providerErrorRules.ts:389-414
export function parseResetCountdownMs(text: string): number | null {
  if (typeof text !== "string" || text.length === 0) return null;
  const match = text.match(
    /resets?\s+in\s+(\d+)\s+(day|days|hour|hours|minute|minutes|second|seconds)\b/
  );
  if (!match) return null;
  const n = Number(match[1]);
  if (!Number.isFinite(n) || n <= 0) return null;
  const unit = match[2];
  switch (unit) {
    case "day":  case "days":  return n * 86_400_000;
    case "hour": case "hours": return n * 3_600_000;
    case "minute": case "minutes": return n * 60_000;
    case "second": case "seconds": return n * 1_000;
    default: return null;
  }
}
```

### `errorConfig.ts` — `COOLDOWN_MS` Constants

**File:** `/opt/OmniRoute/open-sse/config/errorConfig.ts`, lines 57-88

```typescript
// errorConfig.ts:57-88
export const BACKOFF_CONFIG = {
  base: 1000,        // 1s
  max: 2 * 60 * 1000, // 2 min cap
  maxLevel: 15,
};

export const TRANSIENT_COOLDOWN_MS = 5 * 1000; // 5s

export const COOLDOWN_MS = {
  unauthorized: 2 * 60 * 1000,        // 2 min
  paymentRequired: 2 * 60 * 1000,     // 2 min
  notFound: 2 * 60 * 1000,            // 2 min
  notFoundLocal: 5 * 1000,            // 5s
  transientInitial: TRANSIENT_COOLDOWN_MS,  // 5s
  transientMax: 60 * 1000,            // 1 min
  transient: TRANSIENT_COOLDOWN_MS,    // 5s
  requestNotAllowed: 5 * 1000,        // 5s
  rateLimit: 2 * 60 * 1000,           // 2 min
  serviceUnavailable: 2 * 1000,       // 2s
  authExpired: 2 * 60 * 1000,         // 2 min
  geoBlocked: 24 * 60 * 60 * 1000,    // 24h
  gcpProjectRequired: 24 * 60 * 60 * 1000, // 24h
};
```

### Text-Based Retry Parsing

**File:** `/opt/OmniRoute/open-sse/services/accountFallback.ts`, lines 1247-1312

```typescript
// accountFallback.ts:1247-1298
export function parseRetryFromErrorText(errorText: unknown): number | null {
  if (!errorText || typeof errorText !== "string") return null;
  const msg: string = String(errorText);

  const bodyHintMs = parseRetryHintFromJsonBody(msg, MAX_PROVIDER_COOLDOWN_MS);
  if (bodyHintMs !== null) return bodyHintMs;

  // "Please retry in 26.660853464s." → capped at MAX_SHORT_RETRY_HINT_MS
  const pleaseRetryMs = parseDelayString(/please retry in\s+([\d.]+\s*s)/i.exec(msg)?.[1]);
  if (pleaseRetryMs !== null && pleaseRetryMs > 0) {
    return Math.min(pleaseRetryMs, MAX_SHORT_RETRY_HINT_MS);
  }

  // Absolute ISO timestamps: "try again at 2026-09-01T12:00:00Z"
  const isoMatch = /\b(?:try again at|wait until|reset(?:s)? at|...)/i.exec(msg);
  // ...

  // "reset after XhYmZs" / "will reset after XhYmZs" / "resets in XhYmZs"
  const match = /reset after (\d+h)?(\d+m)?(\d+s)?/i.exec(msg);
  // ...

  // "Please retry in 54.472178091s" (Gemini fractional seconds)
  const retryInSecMatch = /please retry in (\d+(?:\.\d+)?)\s*s/i.exec(msg);
  // ...

  return parseDayGranularityResetMs(msg, MAX_PROVIDER_COOLDOWN_MS);
}

const MAX_PROVIDER_COOLDOWN_MS = 30 * 24 * 60 * 60 * 1000; // 30 days (line 1304)
```

---

## 3. Egress IP Sibling Scope — `applyEgressIpLockout()`

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, lines 2365-2434

```typescript
// auth.ts:2365-2434
async function applyEgressIpLockout(
  connectionId: string,
  provider: string,
  cooldownMs: number,
  reason: string
): Promise<void> {
  try {
    const since = new Date(Date.now() - EGRESS_IP_LOOKUP_WINDOW_MS).toISOString();
    const recent = getRecentEgressIpForConnection(connectionId, since);
    if (!recent) { /* skip */ return; }

    const db = getDbInstance();
    // Siblings scoped to allowlisted provider FAMILY (same IP + same provider name)
    const family = egressBucketedLockProviders();
    const familyPlaceholders = family.map(() => "?").join(",");
    const siblingIds = db
      .prepare(
        `SELECT DISTINCT connection_id FROM proxy_logs
         WHERE egress_ip = ? AND timestamp >= ? AND connection_id != ?
         AND provider IN (${familyPlaceholders})`
      )
      .all(recent.egressIp, since, connectionId, ...family)
      .map((row: { connection_id: string }) => row.connection_id);

    let cooledCount = 0;
    for (const id of siblingIds) {
      const sibling = (await getProviderConnectionById(id)) as ProviderConnectionView | null;
      if (!sibling) continue;
      if (isTerminalConnectionStatus(sibling)) continue;  // T06: never downgrade terminal
      const existingUntil = cooldownUntilMs(sibling.rateLimitedUntil);
      if (existingUntil > now) continue;  // already cooling — never shorten
      await updateProviderConnection(id, {
        lastErrorType: reason || RateLimitReason.QUOTA_EXHAUSTED,
        lastError: `Shared egress IP quota exhausted (${provider})`,
        lastErrorAt: new Date().toISOString(),
        errorCode: 429,
        rateLimitedUntil: getUnavailableUntil(cooldownMs),
        testStatus: "unavailable",
      });
      cooledCount += 1;
    }
  } catch (err) {
    log.warn("AUTH", `Egress-bucketed lock skipped after DB error: ${(err as Error).message}`);
  }
}
```

### Key answers to your questions:

1. **What determines "same IP sibling"?** The SQL query (line 2397-2401) finds all connections that: (a) have the same `egress_ip`, (b) were seen within `EGRESS_IP_LOOKUP_WINDOW_MS` of now, (c) have a DIFFERENT `connection_id`, and (d) belong to the **same provider family** (from `egressBucketedLockProviders()` — which returns `["opencode", "opencode-go", "opencode-cli"]`, line 294 of `providerErrorRules.ts`).

2. **Does it cool ALL connections with the same IP, or only those with the same model?** It cools all connections sharing the same IP **within the same provider family** — it does NOT filter by model. The SQL has `AND provider IN (${familyPlaceholders})` but no model filter. So if opencode model A exhausts quota on connection C1, ALL opencode-family connections egressing through the same IP get cooled — regardless of which model each connection was using.

3. **Does the cooldown consider which model failed?** No. The same `cooldownMs` value is applied to all siblings. The model is only relevant in determining the reason/scope at the caller level; `applyEgressIpLockout` receives a single `cooldownMs` and applies it uniformly.

4. **Important guard:** The failing connection C itself is marked BEFORE `applyEgressIpLockout` is called (lines 2702-2710 in auth.ts), and the function skips it (`connection_id != ?`). Terminal siblings (banned/expired/credits_exhausted) are never downgraded (line 2411).

---

## 4. Executor Instance Lifecycle

**File:** `/opt/OmniRoute/open-sse/executors/index.ts`

### Opencode executors are singletons, instantiated once at module load:

```typescript
// executors/index.ts:123-125
"opencode-zen": new OpencodeExecutor("opencode-zen"),
"opencode-go": new OpencodeExecutor("opencode-go"),
opencode: new OpencodeExecutor("opencode-zen"), // Alias for opencode-zen
```

There are exactly **3 entries** in the literal, but `opencode` is an alias for `opencode-zen`, so there are **2 distinct `OpencodeExecutor` instances**: one for `opencode-zen`/`opencode` and one for `opencode-go`.

### Registry + lookup:

```typescript
// executors/index.ts:240-242
for (const [alias, executor] of Object.entries(executors) as [string, BaseExecutor][]) {
  registerExecutor(alias, executor);
}
```

```typescript
// executors/index.ts:268-287
export function getExecutor(provider) {
  const registered = getRegisteredExecutor(provider);
  if (registered) return registered;
  // ... error checks ...
  if (!defaultCache.has(provider)) defaultCache.set(provider, new DefaultExecutor(provider));
  return defaultCache.get(provider);
}
```

**There is NO per-request instantiation.** The executor is a process-wide singleton retrieved via `getExecutor(provider)` which looks up the registry. The `OpencodeExecutor` class extends `BaseExecutor` (no `getInstance()` or factory pattern). State that changes per-request (credentials, body, signal) is passed via the `ExecuteInput` parameter to `execute()`.

---

## 5. Combo Routing + Fingerprint Expansion

### Fingerprint Expansion

**File:** `/opt/OmniRoute/open-sse/services/combo/fingerprintExpansion.ts` (full file, 150 lines)

```typescript
// fingerprintExpansion.ts:18
const FINGERPRINT_PROVIDERS: ReadonlySet<string> = new Set(["opencode"]);

// fingerprintExpansion.ts:95-150
export function expandTargetsByFingerprints(
  targets: ResolvedComboTarget[],
  connectionById: Map<string, Record<string, unknown>>,
  getProvider: (target: ResolvedComboTarget) => string
): ResolvedComboTarget[] {
  const result: ResolvedComboTarget[] = [];

  for (const target of targets) {
    const provider = getProvider(target);
    const { connectionId } = target;

    if (!connectionId || !isFingerprintProvider(provider)) {
      result.push(target);  // passthrough for non-fingerprint providers
      continue;
    }

    // Handle pinned fingerprint from combo builder UI
    const pin = splitFingerprintPin(connectionId);
    if (pin) {
      result.push({
        ...target,
        connectionId: pin.realConnectionId,
        pinnedFingerprint: pin.pinnedFingerprint,
        executionKey: buildFingerprintExecutionKey(
          target.executionKey, pin.pinnedFingerprint, false
        ),
      });
      continue;
    }

    const connection = connectionById.get(connectionId);
    const fingerprints = getConnectionFingerprints(connection);

    if (fingerprints.length <= 1) {
      result.push(target);  // single fingerprint = no expansion
      continue;
    }

    // ONE TARGET PER FINGERPRINT
    for (let i = 0; i < fingerprints.length; i++) {
      const isFirst = i === 0;
      result.push({
        ...target,
        executionKey: buildFingerprintExecutionKey(
          target.executionKey, fingerprints[i], isFirst
        ),
      });
    }
  }
  return result;
}
```

Key points:
- Only **opencode** is in `FINGERPRINT_PROVIDERS` (line 18).
- A single connection with N fingerprints becomes N separate combo targets.
- Each target gets a unique `executionKey`: the first keeps the original key, subsequent ones get `@fp:<fingerprint>` appended (line 73-80).
- Expansion runs AFTER connection-based expansion and BEFORE the `candidates` scoring pass in `combo.ts`.

### How combo handles opencode

Combo routing processes opencode exactly like any other provider. The fingerprint expansion splits one opencode connection into N targets (one per fingerprint/device). Each target goes through `handleSingleModel()` independently. The combo engine does NOT have opencode-specific routing logic — it just uses the expanded targets. Per-model lockouts from `recordModelLockoutFailure` use the connection + model key, so fingerprint-expanded targets with the same connection but different execution keys can be independently locked.

---

## Summary of Interaction Between Mechanisms

The three-layer resilience model for opencode works as follows:

1. **Model Lockout** (in-memory, process-local): `recordModelLockoutFailure()` locks a specific `provider+connection+model` tuple for a duration determined by upstream hints, backoff, or quota_exhausted-until-midnight logic. Duration range: 5s (local 404) to 30 days (upstream "Resets in 13 days").

2. **Connection Cooldown** (DB-persisted `rate_limited_until`): For opencode, the egress-IP-bucketed path at auth.ts:2684-2718 marks the failing connection + ALL same-IP opencode-family siblings as `unavailable` with the same cooldown. This prevents the combo rotation from burning guaranteed-failed calls.

3. **Provider Circuit Breaker** (DB-persisted `domain_circuit_breakers`): Only trips on whole-provider failures (status 408/500/502/503/504). NOT triggered by opencode 429s (those go through the egress-IP path instead).

The **provider-specific rules** (`providerErrorRules.ts`) run FIRST in the classification pipeline and can override the generic 429 handling to declare `scope: "connection"` instead of the default model-scope, which is what triggers the egress-IP sibling cooling rather than a single-model lockout.
