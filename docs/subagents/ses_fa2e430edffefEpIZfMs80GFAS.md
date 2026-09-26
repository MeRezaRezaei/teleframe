# Subagent report `ses_fa2e430edffefEpIZfMs80GFAS`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa2e8f0f4ffetzSOQZfg81SxkI`
- title: Search Retry-After and ratelimit headers (@explore subagent)
- started: 2026-09-01T13:14:58Z
- messages: 8
- tokens in/out/reasoning: 69185/7298/0

---

Now I have thoroughly gathered all the relevant data. Let me compile the complete findings.

---

## Complete Findings: Upstream Rate-Limit Header Parsing and Cooldown Logic

### 1. `Retry-After` Header Parsing

The `Retry-After` HTTP header is parsed in **7 distinct source files** across the codebase:

#### 1a. `/opt/OmniRoute/open-sse/utils/error.ts` (lines 468-497)
**Core upstream error parser** -- `parseUpstreamError()`:
```ts
// Line 468: reads the HTTP header
const retryAfterHeader = response.headers?.get?.("retry-after");
if (retryAfterHeader && !retryAfterMs) {
  const retryAfterSec = Number.parseInt(retryAfterHeader, 10);
  if (Number.isFinite(retryAfterSec) && retryAfterSec > 0) {
    retryAfterMs = retryAfterSec * 1000;                    // integer seconds
  } else {
    const retryAfterDate = new Date(retryAfterHeader).getTime();
    if (Number.isFinite(retryAfterDate) && retryAfterDate > Date.now()) {
      retryAfterMs = retryAfterDate - Date.now();            // HTTP date
    }
  }
}
// Lines 482-497: fallback to body-text parsing
if (provider === "antigravity" && response.status === 429) {
  retryAfterMs = parseAntigravityRetryTime(messageStr);   // "reset after 2h7m23s"
}
if (response.status === 429 && !retryAfterMs) {
  retryAfterMs = parseAntigravityRetryTime(messageStr);   // generic fallback
}
if (response.status === 429 && !retryAfterMs) {
  const retryMatch = messageStr.match(/retry\s+after\s+(\d+)\s*s/i);  // "retry after 20s"
  if (retryMatch) retryAfterMs = Number.parseInt(retryMatch[1], 10) * 1000;
}
// Line 500: capped at 24 hours
const MAX_RETRY_MS = 24 * 60 * 60 * 1000;
```

#### 1b. `/opt/OmniRoute/open-sse/utils/error.ts` (lines 396-424)
**`parseAntigravityRetryTime()`** -- Parses "XhYmZs" patterns from error bodies:
```ts
// Matches: "reset after 2h7m23s", "5m30s", "45s", "1h20m"
const match = message.match(/reset after (\d+h)?(\d+m)?(\d+s)?/i);
```

#### 1c. `/opt/OmniRoute/src/shared/utils/classify429.ts` (lines 289-319)
**`parseRetryAfter()`** -- Standalone header parser used by `retryAfterFromResponse()`:
```ts
export function parseRetryAfter(headerValue: string | undefined): number | null {
  // 1. Groq-style relative: "5m", "30s", "2h" (checked BEFORE plain int)
  const relMatch = trimmed.match(/^(\d+)([smh])$/i);
  // 2. Pure integer seconds: "60"
  if (/^\d+$/.test(trimmed)) { ... }
  // 3. HTTP date: "Wed, 08 May 2026 03:00:00 GMT"
  const ts = Date.parse(trimmed);
}
```

#### 1d. `/opt/OmniRoute/open-sse/services/accountFallback.ts` (lines 1549-1597)
**`parseResetFromHeaders()`** and **`getUpstreamRetryHintMs()`** -- The core cooldown decision point inside `checkFallbackError()`:
```ts
function parseResetFromHeaders(headers) {
  // 1. Retry-After header (integer seconds or HTTP date)
  const retryAfter = headers.get("retry-after") || recordHeaders["retry-after"];
  // 2. x-ratelimit-reset header (Unix epoch or seconds)
  const rlReset = headers.get("x-ratelimit-reset") || recordHeaders["X-RateLimit-Reset"];
}

function getUpstreamRetryHintMs() {
  if (!profile?.useUpstreamRetryHints) return null;  // GATED by profile flag
  const resetTime = parseResetFromHeaders(headers);
  // ...also falls back to parseRetryFromErrorText(errorStr)
}
```

#### 1e. `/opt/OmniRoute/open-sse/executors/antigravity.ts` (lines 930-956)
**Antigravity-specific header cascade**:
```ts
const retryAfter = headers.get("retry-after");          // standard
const resetAfter = headers.get("x-ratelimit-reset-after"); // Antigravity-specific
const resetTimestamp = headers.get("x-ratelimit-reset");   // epoch seconds
```

#### 1f. `/opt/OmniRoute/open-sse/services/modelscopePolicy.ts` (line 91)
```ts
const retryAfter = headers["retry-after"] ?? null;
// Parsed as float seconds, fallback to 3000 * (attempt + 1) ms
```

#### 1g. `/opt/OmniRoute/src/domain/providerExpiration.ts` (lines 229-245)
**Provider expiration tracking**:
```ts
const resetHeader =
  headers["x-ratelimit-reset"] || headers["x-ratelimit-reset-tokens"] || headers["retry-after"];
// Interpreted as epoch seconds (>1B) or seconds-from-now
```

---

### 2. `x-ratelimit` Header Parsing

#### 2a. `/opt/OmniRoute/open-sse/services/rateLimitManager/headers.ts` (full file, 94 lines)
**Canonical header name definitions**:
```ts
export const STANDARD_HEADERS = {
  limit: "x-ratelimit-limit-requests",
  remaining: "x-ratelimit-remaining-requests",
  reset: "x-ratelimit-reset-requests",
  limitTokens: "x-ratelimit-limit-tokens",
  remainingTokens: "x-ratelimit-remaining-tokens",
  resetTokens: "x-ratelimit-reset-tokens",
  retryAfter: "retry-after",
  overLimit: "x-ratelimit-over-limit",
};
export const ANTHROPIC_HEADERS = {
  limit: "anthropic-ratelimit-requests-limit",
  remaining: "anthropic-ratelimit-requests-remaining",
  // ...
};
```
**`parseResetTime(value)`** (line 34) parses duration strings ("1s", "500ms", "1m30s"), bare numbers (seconds or Unix timestamps >1700000000), and ISO date strings.

#### 2b. `/opt/OmniRoute/src/lib/quota/quotaAdapters.ts` (lines 86-102)
**Extracts token quota state from headers**:
```ts
const limitTokens = parseNum(getHeader("x-ratelimit-limit-tokens"));
const remainingTokens = parseNum(getHeader("x-ratelimit-remaining-tokens"));
const resetTokens = getHeader("x-ratelimit-reset-tokens");
// Also: x-ratelimit-limit, x-ratelimit-remaining, x-ratelimit-reset
```

#### 2c. `/opt/OmniRoute/src/lib/quota/saturationSignals.ts` (lines 180-224)
**Proactive saturation detection** -- reads request and token headers from multiple providers:
```ts
// Request headers
headers["anthropic-ratelimit-requests-limit"] ??
  headers["x-ratelimit-limit-requests"] ??
  headers["x-ratelimit-limit"];
// Token headers (tried in order: anthropic-tokens, x-ratelimit-*-tokens, anthropic-input/output)
```

#### 2d. `/opt/OmniRoute/open-sse/services/openrouterFreeWindow.ts` (lines 182-206)
**OpenRouter free-tier window tracking**:
```ts
const limit = getHeader(headers, "x-ratelimit-limit");
const remaining = getHeader(headers, "x-ratelimit-remaining");
// reset: x-ratelimit-reset + retry-after
```

#### 2e. `/opt/OmniRoute/open-sse/executors/antigravity.ts` (lines 942-953)
```ts
const resetAfter = headers.get("x-ratelimit-reset-after");   // seconds duration
const resetTimestamp = headers.get("x-ratelimit-reset");       // Unix epoch
```

#### 2f. `/opt/OmniRoute/open-sse/services/accountFallback.ts` (lines 1568-1579)
```ts
const rlReset = headers.get("x-ratelimit-reset") || recordHeaders["X-RateLimit-Reset"];
// Interpreted: >10B = milliseconds, else seconds (multiply by 1000)
```

#### 2g. `/opt/OmniRoute/open-sse/utils/requestLogger.ts` (lines 89-90)
Whitelists `x-ratelimit-` headers from log redaction:
```ts
if (lowerKey.startsWith("x-ratelimit-")) { /* skip redaction */ }
```

---

### 3. `/opt/OmniRoute/open-sse/config/providerErrorRules.ts` (full file, 414 lines)

Already read in full above. Key points related to "opencode":

**Lines 5-7** (doc comment):
```
*   - Opencode: account-wide quota. A 429 with `x-ratelimit-remaining-requests: 0`
*     means the whole organization is out -- we must lock the connection, not
*     a specific model
```

**Lines 48-116** -- Three Opencode-specific rules:
1. **`opencode-monthly-quota-resets-in`** (line 66): Matches 429 + body "monthly usage limit reached" + parses "Resets in N days/hours/minutes" via `parseResetCountdownMs()` to set an explicit cooldown.
2. **`opencode-quota-exhausted-headers`** (line 87): Matches 429 + `x-ratelimit-remaining-requests: 0` OR `x-ratelimit-remaining-tokens: 0` -- classifies as `quota_exhausted` at connection scope.
3. **`opencode-quota-exhausted-body`** (line 102): Matches 429 + body keywords `organization_quota_exceeded`, `account_quota_exceeded`, `plan_limit_reached`.

**Lines 256-264** -- Registration:
```ts
export const providerRuleRegistry = new Map([
  ["opencode", buildOpencodeRules()],
  ["opencode-go", buildOpencodeRules()],
  ["opencode-cli", buildOpencodeRules()],
  ...
]);
```

**Lines 294-298** -- Opencode is also in the `EGRESS_BUCKETED_LOCK_PROVIDERS` set (lines 294):
```ts
const EGRESS_BUCKETED_LOCK_PROVIDERS = new Set(["opencode", "opencode-go", "opencode-cli"]);
```
This means for Opencode, the lock is applied at egress-IP scope (the free tier is IP-bucketed, not account-bucketed).

**Lines 389-413** -- `parseResetCountdownMs()`:
```ts
// Parses "resets in N <unit>" from lowercase body text
// Supports: days, hours, minutes, seconds
```

---

### 4. `/opt/OmniRoute/open-sse/services/quotaTextCooldowns.ts` (full file, 145 lines)

Already read in full above. Three classifiers:

1. **Subscription quota** (5h window, line 46): `SUBSCRIPTION_QUOTA_COOLDOWN_MS = 60 * 60 * 1000` (1 hour). Matches "usage limit reached", "claude pro usage limit", etc. Honors upstream retry hints when the profile enables them.
2. **Weekly usage cap** (Ollama Cloud, line 94): `WEEKLY_QUOTA_COOLDOWN_MS = 24 * 60 * 60 * 1000` (24 hours). Matches "weekly usage limit", "weekly limit reached".
3. **Session usage cap** (Ollama Cloud 5h, line 128): `SESSION_QUOTA_COOLDOWN_MS = 5 * 60 * 60 * 1000` (5 hours). Matches "session usage limit", "session limit reached".

---

### 5. `retryAfterMs` Variable/Function Usage

Key production code locations (excluding i18n/test/dashboard UI):

| File | Line(s) | Context |
|------|---------|---------|
| `/opt/OmniRoute/open-sse/utils/error.ts` | 434, 469-502, 514, 524, 530, 563, 577-591 | `parseUpstreamError()` produces it; `createErrorResult()` consumes it; passthrough response sets `Retry-After` header from it |
| `/opt/OmniRoute/open-sse/config/upstreamStatusRestatement.ts` | 59, 64, 104, 120, 123 | `StatusRestatementInput.retryAfterMs` flows into `StatusRestatementResult.retryAfterMs` |
| `/opt/OmniRoute/open-sse/utils/resourcePressure.ts` | 41, 120, 159 | Used as a refresh-backoff interval in the resource-pressure monitor |
| `/opt/OmniRoute/src/shared/utils/circuitBreaker.ts` | 129, 324, 498-504 | `CircuitBreakerStatus.retryAfterMs`; `CircuitBreakerOpenError.retryAfterMs` |
| `/opt/OmniRoute/open-sse/services/retryAfterJson.ts` | full file (88 lines) | `parseRetryHintFromJsonBody()` extracts `retryAfterMs`/`retry_after_ms`/`retryAfter` from JSON body fields + Google `RetryInfo.retryDelay` |

---

### 6. `resetHeaders` Usage

The grep for `resetHeaders` returned **no matches** in the codebase. This identifier is not used. The related concept is expressed through:
- `STANDARD_HEADERS.reset` / `STANDARD_HEADERS.resetTokens` in `rateLimitManager/headers.ts`
- Direct string literals like `"x-ratelimit-reset"`, `"x-ratelimit-reset-tokens"`, `"x-ratelimit-reset-requests"` throughout the code

---

### 7. "opencode" in `providerErrorRules.ts`

All occurrences in `/opt/OmniRoute/open-sse/config/providerErrorRules.ts`:

| Line | Content |
|------|---------|
| 5 | `*   - Opencode: account-wide quota. A 429 with \`x-ratelimit-remaining-requests: 0\`` |
| 48 | `// ─── Opencode ───────────────────────────────────────────────────────────────────` |
| 49 | `// Opencode Go uses an account-wide quota.` |
| 56 | `// upstream quota is per egress IP for the free tier (the opencode free tier` |
| 66 | `id: "opencode-monthly-quota-resets-in",` |
| 87 | `id: "opencode-quota-exhausted-headers",` |
| 102 | `id: "opencode-quota-exhausted-body",` |
| 257 | `["opencode", buildOpencodeRules()],` |
| 258 | `["opencode-go", buildOpencodeRules()],` |
| 259 | `["opencode-cli", buildOpencodeRules()],` |
| 294 | `const EGRESS_BUCKETED_LOCK_PROVIDERS = new Set(["opencode", "opencode-go", "opencode-cli"]);` |

---

### Summary: How Upstream Rate-Limit Headers Determine Cooldown Duration

The pipeline works as follows:

1. **Fetch response arrives** at an executor or the `parseUpstreamError()` utility.

2. **Headers parsed** in priority order:
   - `retry-after` header (integer seconds, HTTP date, or Groq-style relative like "5m")
   - `x-ratelimit-reset` (Unix timestamp or seconds-from-now)
   - `x-ratelimit-reset-tokens`, `x-ratelimit-reset-requests` (duration strings like "1s", "500ms")
   - `x-ratelimit-remaining-requests: 0` / `x-ratelimit-remaining-tokens: 0` (exhaustion detection, not timing)

3. **Body text parsed** as fallback:
   - Antigravity "reset after 2h7m23s" pattern
   - Google `RetryInfo.retryDelay` in JSON `error.details[]`
   - Generic "retry after 20s" text
   - "Resets in N days/hours/minutes" (for Opencode monthly quota)
   - JSON fields: `retryAfter`, `retry_after_ms`, `retryAfterMs`

4. **Cooldown decision** in `accountFallback.ts`'s `checkFallbackError()`:
   - If `profile.useUpstreamRetryHints` is true, `getUpstreamRetryHintMs()` reads from parsed headers/body and uses the upstream value directly (backoff level reset to 0).
   - If no upstream hint or the profile does not enable hints, exponential backoff is used: `baseCooldownMs * 2^failureIndex`, capped at `profile.maxCooldownMs`.
   - Provider-specific rules (`providerErrorRules.ts`) can override the cooldown entirely (e.g., Opencode's "Resets in 13 days" sets a multi-day cooldown).

5. **Cap**: All `retryAfterMs` values are capped at 24 hours (`MAX_RETRY_MS` in `error.ts`) for the HTTP response, though internal cooldowns like Opencode monthly quota can exceed this via `parseResetCountdownMs()`.
