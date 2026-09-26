# Subagent report `ses_fa2d9cf51ffe05slcq93Lpt48I`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Find markAccountUnavailable callers (@explore subagent)
- started: 2026-09-01T13:26:19Z
- messages: 9
- tokens in/out/reasoning: 50108/4023/0

---

Here is the complete analysis.

---

## 1. Full Signature of `markAccountUnavailable`

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, line 2437

```typescript
export async function markAccountUnavailable(
  connectionId: string,
  status: number,
  errorText: string,
  provider: string | null = null,
  model: string | null = null,
  providerProfile = null,
  options: {
    persistUnavailableState?: boolean;
    /** Caller is the combo engine — it records its own model-level lockouts. */
    isCombo?: boolean;
  } = {}
): Promise<{ shouldFallback: boolean; cooldownMs: number; reason?: string }>
```

**Parameters:**
- `connectionId` — the connection ID to mark
- `status` — HTTP status code from the upstream failure
- `errorText` — the error text/message from the upstream response
- `provider` — provider string (e.g. `"opencode"`, `"antigravity"`, `"codex"`)
- `model` — model ID (drives per-model lockout for passthroughModels providers)
- `providerProfile` — optional pre-resolved provider resilience profile; falls back to `getRuntimeProviderProfile(provider)` when null
- `options.persistUnavailableState` — when `false` (combo sets this for 429 rate-limit/transient), the DB connection record is kept clean; only an in-memory `lockModel()` is recorded. Default `true`.
- `options.isCombo` — signals the caller is the combo engine so the combo layer records its own model-level lockouts

**Return value:** `{ shouldFallback: boolean, cooldownMs: number, reason?: string }` — `shouldFallback` drives whether the caller tries another connection/provider; `cooldownMs` is the duration the connection should be skipped.

**Internal guard:** Uses a per-connection mutex (`markMutexes` Map, line 978) to prevent thundering-herd double-marks on the same connection within the mutex window.

---

## 2. All Production Call Sites (4 files)

### Call Site A: `src/sse/handlers/chat.ts` — Main chat request pipeline

This is the primary call site, in the retry loop of `handleSingleModelChat`. Three distinct invocations:

**A1. Antigravity stream readiness failure** — line 1986
```typescript
const { shouldFallback, cooldownMs } = await markAccountUnavailable(
  credentials.connectionId,
  result.status || HTTP_STATUS.BAD_GATEWAY,
  classificationError,       // from resolveStreamReadinessClassificationError()
  provider,
  model,
  providerProfile,
  { isCombo }
);
```
- **Context:** Called when Antigravity returns HTTP 200 but produces no useful stream content (STREAM_EARLY_EOF). If `shouldFallback && !hasForcedConnection`, the connection is added to `excludedConnectionIds` and the retry loop `continue`s.

**A2. Antigravity pre-response timeout** — line 2035
```typescript
const { shouldFallback, cooldownMs } = await markAccountUnavailable(
  credentials.connectionId,
  result.status,             // HTTP_STATUS.GATEWAY_TIMEOUT (504)
  result.error || ANTIGRAVITY_PRE_RESPONSE_TIMEOUT_CODE,
  provider,
  model,
  providerProfile,
  { isCombo }
);
```
- **Context:** Called when Antigravity times out before even returning response headers (504 + `ANTIGRAVITY_PRE_RESPONSE_TIMEOUT`). Same fallback-then-continue pattern as A1.

**A3. Main fallback path** — line 2279
```typescript
const { shouldFallback, cooldownMs } = skipConnectionDisable
  ? { shouldFallback: false, cooldownMs: 0 }
  : await markAccountUnavailable(
      credentials.connectionId,
      result.status,
      errorStr,               // full un-sanitized upstream text
      provider,
      model,
      providerProfile,
      {
        persistUnavailableState: !(
          isCombo &&
          result.status === 429 &&
          (failureKind === "rate_limit" || failureKind === "transient")
        ),
        isCombo,
      }
    );
```
- **Context:** This is the **general-purpose fallback** at the end of the retry loop (line 2267, after daily quota check and transport retry). It is the most important call site. When `skipConnectionDisable` is true (401 with extra API keys via A3 guard), it short-circuits to no-op. The `persistUnavailableState` option is set to `false` for combo 429 rate-limit/transient failures so the DB connection record stays clean while only an in-memory model lock is recorded.
- **After:** If `shouldFallback`, the connection is added to `excludedConnectionIds`, session affinity is evicted, error state is captured, and the loop `continue`s to try another account.

---

### Call Site B: `src/sse/handlers/chatHelpers.ts` — Stream failure callback

**File:** `/opt/OmniRoute/src/sse/handlers/chatHelpers.ts`, line 533

```typescript
await markAccountUnavailable(
  credentials.connectionId,
  Number(failure?.status || HTTP_STATUS.BAD_GATEWAY),
  String(failure?.message || failure?.code || "stream failure"),
  provider,
  model,
  providerProfile,
  { isCombo }
);
```
- **Context:** This is called inside a **stream error callback** (fires when a streaming response fails mid-stream). It runs inside a `catch`-safe wrapper (line 510) that first checks for client disconnect (499 / `client_disconnected` / local stream lifecycle errors) and returns early for those. It also applies the **A3 guard** (line 518-531): if the status is 401 and the connection has extra API keys, it skips `markAccountUnavailable` because the key-level failure was already recorded in `chatCore.ts` via the T07 path.
- **Import:** Line 2 — `import { clearAccountError, markAccountUnavailable } from "../services/auth";`

---

### Call Site C: `open-sse/handlers/embeddings.ts` — Embedding request failure

**File:** `/opt/OmniRoute/open-sse/handlers/embeddings.ts`, line 465

```typescript
if (connectionId) {
  try {
    await markAccountUnavailable(
      connectionId,
      response.status,
      errorText,
      provider,
      model
    );
  } catch {
    // swallow — the upstream error response takes priority
  }
}
```
- **Context:** Called on hard upstream failures (any non-2xx) for embedding requests. The comment at line 455-462 explains: a 402 becomes terminal `credits_exhausted`; benign 4xx are no-ops; terminal statuses are never overwritten. Only 5 positional args (no providerProfile, no options). Best-effort — errors are swallowed because the upstream error response takes priority.
- **Import:** Line 39 — `import { markAccountUnavailable } from "../../src/sse/services/auth.ts";`

---

### Call Site D: `src/lib/embeddings/service.ts` — Embedding service failure

**File:** `/opt/OmniRoute/src/lib/embeddings/service.ts`, line 357

```typescript
markAccountUnavailable(
  credentials.connectionId,
  result.status,
  result.error || "Embedding provider error",
  provider,
  resolvedModel || null
).catch((err) => {
  log.debug(
    "EMBED",
    `Cooldown write failed for ${provider}/${credentials.connectionId?.slice(0, 8)}: ${err}`
  );
});
```
- **Context:** Fire-and-forget (no `await`). Called for hard error statuses `{401, 402, 403, 404, 429, 500, 502, 503, 504}` on embedding provider responses. Skips 400 (bad request). Only 5 positional args, no options. Errors are caught and logged at debug level.
- **Import:** Line 16 — `import { markAccountUnavailable, ... } from "@omniroute/open-sse/services/auth";`

---

### Test Call Sites (3 test files)

| File | Line(s) |
|---|---|
| `/opt/OmniRoute/tests/unit/account-fallback-service.test.ts` | 1625, 1657, 1670, 1687, 1704, 1716, 1739, 1753, 1785, 1813, 1840, 1863, 1914 |
| `/opt/OmniRoute/tests/unit/embedding-account-cooldown-10347.test.ts` | 41, 65, 83 |
| `/opt/OmniRoute/tests/unit/model-lockout-max-cooldown.test.ts` | 206, 212 |

---

## 3. `useUpstreamRetryHints` for opencode providers

**opencode uses the `apikey` profile.** All three opencode provider variants register with `authType: "apikey"`:

| Provider | File | Line |
|---|---|---|
| `opencode` | `/opt/OmniRoute/open-sse/config/providers/registry/opencode/index.ts` | 10 |
| `opencode-go` | `/opt/OmniRoute/open-sse/config/providers/registry/opencode/go/index.ts` | 11 |
| `opencode-zen` | `/opt/OmniRoute/open-sse/config/providers/registry/opencode/zen/index.ts` | 10 |

In `open-sse/config/constants.ts`, `PROVIDER_PROFILES.apikey` (line 258-271):
```typescript
apikey: {
  transientCooldown: 3000,       // 3s
  rateLimitCooldown: 0,          // 0 = respect retry-after header from provider
  ...
}
```

In `src/lib/resilience/settings.ts` (line 71-72), the default is derived as:
```typescript
apikey: {
  baseCooldownMs: PROVIDER_PROFILES.apikey.transientCooldown,      // 3000
  useUpstreamRetryHints: PROVIDER_PROFILES.apikey.rateLimitCooldown === 0,  // true (0 === 0)
  maxBackoffSteps: PROVIDER_PROFILES.apikey.maxBackoffLevel,       // 5
},
```

**Answer: Yes, `useUpstreamRetryHints` is enabled (`true`) by default for all opencode providers.** Because `apikey.rateLimitCooldown === 0` evaluates to `true`, the apikey profile (and thus opencode) defers to upstream `Retry-After` / reset headers rather than using a synthetic cooldown. When `useUpstreamRetryHints` is true, `rateLimitCooldown` becomes `0`, meaning the connection cooldown is 0s unless the upstream provider sends a retry-after hint — the connection skips the fixed cooldown and relies entirely on whatever the upstream signals.

The `useUpstreamRetryHints` field is consumed in:
- `/opt/OmniRoute/open-sse/services/accountFallback.ts:1584` — `checkFallbackError` reads it to decide whether to extract and honor upstream retry-after headers
- `/opt/OmniRoute/open-sse/services/accountFallback.ts:437,444` — passed into the connection cooldown calculation
- `/opt/OmniRoute/src/lib/resilience/settings/normalize.ts:204-213` — when `useUpstreamRetryHints` is true, `baseCooldownMs` is forced to `0` (upstream signals only)
