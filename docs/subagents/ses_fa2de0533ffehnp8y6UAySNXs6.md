# Subagent report `ses_fa2de0533ffehnp8y6UAySNXs6`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Research upstream rate-limit headers (@explore subagent)
- started: 2026-09-01T13:21:43Z
- messages: 10
- tokens in/out/reasoning: 139154/6063/0

---

I have thoroughly searched the codebase. Here is the complete report on how OmniRoute's OpenCode upstream parses upstream rate-limit (429) info.

---

## 1. Header parsing for rate-limit info — all files

The search for `x-ratelimit`, `retry-after`, `rateLimit`, `rateLimitReset`, `retryAfterMs`, `resetHeaders` surfaced the key parsing locations:

**Core header→cooldown parsers used by the classification path:**

- **`/opt/OmniRoute/open-sse/services/accountFallback.ts:1549-1581`** — `parseResetFromHeaders()` (inner function of `checkFallbackError`). Reads `Retry-After` and `X-RateLimit-Reset`. This is the primary header parser.
- **`/opt/OmniRoute/src/shared/utils/classify429.ts:289-328`** — `parseRetryAfter()` (parses `Retry-After` header to seconds, incl. Groq-style `60s`/`5m`/`2h` and HTTP dates) and `retryAfterFromResponse()`.
- **`/opt/OmniRoute/src/domain/providerExpiration.ts:229-245`** — reads `x-ratelimit-reset`, `x-ratelimit-reset-tokens`, or `retry-after` to compute a `free_tier_reset` expiry.
- **`/opt/OmniRoute/open-sse/services/rateLimitManager.ts:1006`** — uses `parseRetryAfterFromBody` (body parsing, not header).
- **`/opt/OmniRoute/src/lib/quota/providerQuotaTelemetry.ts:206`** — `parseRateLimitHeaders()` (telemetry/monitoring).
- **`/opt/OmniRoute/open-sse/services/openrouterFreeWindow.ts:158`** — `parseRetryAfterMs()`.
- **`/opt/OmniRoute/open-sse/services/modelscopePolicy.ts:91`** — reads `headers["retry-after"]`.

**Header-based "remaining quota" signals (provider-rule level):**
- **`/opt/OmniRoute/open-sse/config/providerErrorRules.ts:90-97`** — reads `x-ratelimit-remaining-requests` and `x-ratelimit-remaining-tokens` for opencode.

**Tests confirming header behavior:** `tests/unit/account-fallback-service.test.ts:231-255` (Retry-After and x-ratelimit-reset honored).

---

## 2. `checkFallbackError` — `open-sse/services/accountFallback.ts:1484-1958`

This is the central classifier. Signature at line 1484, defined through line 1958.

### How it extracts cooldown duration / which headers it looks at

**Header extraction** — inner helper `parseResetFromHeaders(headers)` at **lines 1549-1581**:

```ts
1549:  function parseResetFromHeaders(headers: Headers | Record<string, string> | null): number | null {
1550:    if (!headers) return null;
1551:    const recordHeaders = headers as Record<string, string>;
1553:    // Retry-After header
1554:    const retryAfter = ... .get("retry-after") : recordHeaders["retry-after"] || recordHeaders["Retry-After"];
1559:    if (retryAfter) {
1560:      const seconds = Number.parseInt(retryAfter, 10);
1561:      if (!Number.isNaN(seconds) && String(seconds) === String(retryAfter).trim()) {
1562:        return Date.now() + seconds * 1000;      // seconds-from-now
1564:      const date = new Date(retryAfter);
1565:      if (!Number.isNaN(date.getTime())) return date.getTime();  // HTTP-date
1568:    // X-RateLimit-Reset
1569:    const rlReset = ... .get("x-ratelimit-reset") : recordHeaders["x-ratelimit-reset"] || recordHeaders["X-RateLimit-Reset"];
1574:    if (rlReset) {
1575:      const ts = Number.parseInt(rlReset, 10);
1576:      if (!Number.isNaN(ts)) return ts > 10000000000 ? ts : ts * 1000;  // epoch-ms vs epoch-s
```

So it looks at exactly **two header names**: `Retry-After` (delta-seconds or HTTP-date) and `X-RateLimit-Reset` (epoch seconds vs milliseconds).

**How the header hint is applied** — `getUpstreamRetryHintMs()` at **lines 1583-1597**:
```ts
1583:  function getUpstreamRetryHintMs() {
1584:    if (!profile?.useUpstreamRetryHints) return null;   // operator gate
1585:    const resetTime = parseResetFromHeaders(headers);
1586:    if (resetTime) {
1587:      const waitMs = Math.max(resetTime - Date.now(), 0);
1588:      if (waitMs > 0) return waitMs;
1590:    const retryFromErrorText = parseRetryFromErrorText(errorStr);  // body-text hint fallback
1592:    if (retryFromErrorText && retryFromErrorText > 0) return retryFromErrorText;
```

This is the gate for the upstream header hint: it only applies if the operator turned on `useUpstreamRetryHints` for the profile (see `buildProviderProfile` at lines 427-458). If honored, it wins and sets `cooldownMs` to exactly the upstream value (`buildRetryableFallback` at lines 1617-1641, `usedUpstreamRetryHint: true`).

**Provider-rule priority** — at lines 1821-1891 `checkFallbackError` consults `getProviderErrorRuleMatch()` before the generic status/text rules, and threads the provider rule's `cooldownMs` through (e.g. opencode's "Resets in N days" rule declares an explicit multi-day cooldown, lines 1849-1864).

**Body-text fallback cooldown parsing** — `parseRetryFromErrorText()` at **lines 1247-1298**, which handles `XhYmZs` ("reset after", "will reset after", "resets in"), ISO timestamps, "please retry in Ns", and day-granularity via `parseDayGranularityResetMs` (quotaResetParsing.ts:38). Note: opencode's "Resets in 13 days" body is matched by the **provider rule** (`parseResetCountdownMs` in providerErrorRules.ts:389), not by `parseRetryFromErrorText`.

**Note on opencode specifically:** opencode's 429 triggering here is *provider-rule-first*, not header-first. The rule at providerErrorRules.ts:66-84 matches the body text `"monthly usage limit reached"` and parses `Resets in N <unit>` into a `cooldownMs`, overriding the default ~60s.

---

## 3. `quotaTextCooldowns.ts` — read in full (145 lines)

`/opt/OmniRoute/open-sse/services/quotaTextCooldowns.ts` — pure text classifiers with **no opencode-specific handling**. The file defines three quota-text fallbacks, all returning `cooldownMs` + `reason: QUOTA_EXHAUSTED`:

- **Subscription quota (5h Anthropic OAuth)** — `isSubscriptionQuotaText()` (lines 31-44) + `buildSubscriptionQuotaFallback()` (lines 60-76). Matches "usage limit reached"/"claude pro usage limit"/"usage limit has been", and provider-scoped for `claude`. Cooldown: `SUBSCRIPTION_QUOTA_COOLDOWN_MS = 1 hour` (line 46), honoring upstream retry hints first.
- **Weekly usage cap (Ollama Cloud)** — `isWeeklyUsageLimitText()` (lines 96-102) + `buildWeeklyQuotaFallback()` (lines 104-111). Matches "weekly usage limit"/"weekly limit reached"/"reached your weekly". Cooldown: `WEEKLY_QUOTA_COOLDOWN_MS = 24 hours` (line 94).
- **5-hour session cap (Ollama Cloud)** — `isSessionUsageLimitText()` (lines 130-136) + `buildSessionQuotaFallback()` (lines 138-145). Matches "session usage limit"/"session limit reached". Cooldown: `SESSION_QUOTA_COOLDOWN_MS = 5 hours` (line 128).

None of these reference `opencode`. **For opencode text-message quota, the actual cooldown comes from `providerErrorRules.ts` (the "Resets in N days" body rule), not from this file.**

---

## 4. `providerErrorRules.ts` — opencode rules read fully

`/opt/OmniRoute/open-sse/config/providerErrorRules.ts`. The opencode rules are `buildOpencodeRules()` at **lines 63-117**, registered in `providerRuleRegistry` at **lines 256-265** for provider names `opencode`, `opencode-go`, `opencode-cli`.

There are **three opencode rules** (all fire only on `status === 429`):

**Rule 1 — `opencode-monthly-quota-resets-in` (lines 66-85):**
```ts
66:  { id: "opencode-monthly-quota-resets-in",
67:    match: ({ status, body }) => {
68:      if (status !== 429) return null;
75:      const text = JSON.stringify(body ?? "").toLowerCase();
76:      if (!text.includes("monthly usage limit reached")) return null;
77:      const cooldownMs = parseResetCountdownMs(text);   // e.g. 13 days
78:      if (cooldownMs === null) return null;
79:      return { reason: "quota_exhausted", scope: "connection", cooldownMs };
```
- Matches body text `"Monthly usage limit reached. Resets in 13 days. ..."`.
- Calls `parseResetCountdownMs()` (lines 389-414) which parses `resets in N <day|hour|minute|second>` → returns milliseconds.
- Result: `reason: "quota_exhausted"`, `scope: "connection"`, explicit `cooldownMs` (e.g. 13 days = `13 * 86_400_000`). This is the rule that fixes the "13-day reset treated as ~60s" bug (Fix C / Issue #2).

**Rule 2 — `opencode-quota-exhausted-headers` (lines 87-100):**
```ts
87:  { id: "opencode-quota-exhausted-headers",
88:    match: ({ status, headers }) => {
89:      if (status !== 429) return null;
90:      const remainingRequests = headers["x-ratelimit-remaining-requests"];
91:      if (remainingRequests === "0") return { reason: "quota_exhausted", scope: "connection" };
94:      const remainingTokens = headers["x-ratelimit-remaining-tokens"];
95:      if (remainingTokens === "0") return { reason: "quota_exhausted", scope: "connection" };
98:      return null;
```
- Reads `x-ratelimit-remaining-requests` and `x-ratelimit-remaining-tokens`; if either is `"0"`, classifies as account-wide `quota_exhausted` with `scope: "connection"`. This is the tell even when the body just says "rate limit reached" (the header proves the whole org is out).
- **No `cooldownMs`** — so it falls back to the engine's per-reason default (the `isEgressBucketedLockScope`/`applyEgressIpLockout` path in `src/sse/services/auth.ts:2365`).

**Rule 3 — `opencode-quota-exhausted-body` (lines 102-115):**
```ts
102:  { id: "opencode-quota-exhausted-body",
103:    match: ({ status, body }) => {
104:      if (status !== 429) return null;
105:      const text = JSON.stringify(body ?? "").toLowerCase();
106:      if (text.includes("organization_quota_exceeded") ||
107:          text.includes("account_quota_exceeded") ||
108:          text.includes("plan_limit_reached"))
109:        return { reason: "quota_exhausted", scope: "connection" };
```
- Matches structured body markers `organization_quota_exceeded` / `account_quota_exceeded` / `plan_limit_reached` → `quota_exhausted`, `scope: "connection"`.

**What the result does downstream:**
- `getProviderErrorRuleMatch()` (lines 345-371) returns the match; `checkFallbackError` reads `reason`, `cooldownMs`, and (for `honorsRuleLockScope` providers only) `scope` as `ruleScope`.
- The `scope: "connection"` is intended to lock the whole connection (not a single model) so the combo router moves to a *different provider*.
- **Egress-IP scoping (opencode-specific):** lines 282-310 define `EGRESS_BUCKETED_LOCK_PROVIDERS = new Set(["opencode", "opencode-go", "opencode-cli"])` — opencode's free tier is IP-bucketed, so `isEgressBucketedLockScope()` drives `applyEgressIpLockout()` in `src/sse/services/auth.ts:2365` to cool sibling connections sharing the same egress IP (see #9611, #10880).
- `scope` is only *consumed* for `agentrouter` (`HONORS_RULE_LOCK_SCOPE_PROVIDERS`, line 276); for opencode the scope field is informational — the actual connection-vs-model decision is made by each call site (`hasPerModelQuota`), and opencode is egress-bucketed.

**`parseResetCountdownMs()` (lines 389-414)** — parses `Resets in 13 days.` / `resets in 2 hours` / `Resets in 30 minutes.` into ms; returns `null` (so the rule doesn't match) if no recognizable phrase.

---

## 5. Timing-extraction functions

- **`parseRetryAfter(headerValue)`** — `src/shared/utils/classify429.ts:289-319`. Header `Retry-After` → seconds. Accepts integer seconds, Groq relative (`60s/5m/2h`, checked before int-parse to avoid `parseInt("5m")===5`), and HTTP-date (clamped to ≥0).
- **`retryAfterFromResponse(response)`** — `classify429.ts:325-329`. Convenience wrapper pulling `retry-after` from a headers record.
- **`parseRetryAfterFromBody(responseBody)`** — `open-sse/services/accountFallback.ts:1194-1241`. JSON body: Gemini `error.details[].retryDelay`, OpenAI `"retry after Ns"` message, Anthropic `rate_limit_error` type. Returns `{ retryAfterMs, reason }`. Used by `rateLimitManager.ts:1006`.
- **`parseRetryFromErrorText(errorText)`** — `accountFallback.ts:1247-1298`. Body-text: `XhYmZs` ("reset after"/"will reset after"/"resets in"), ISO timestamps ("try again at…"), "please retry in Ns", day-granularity. Capped at `MAX_PROVIDER_COOLDOWN_MS = 30 days` (line 1304). Returns ms or `null`.
- **`getRetryAfterMs()`** — `src/shared/utils/circuitBreaker.ts:334` (provider circuit-breaker remaining wait), also used by `accountFallback.ts:1015` and `src/sse/handlers/chatHelpers.ts:378,558`.
- **`parseRetryHintFromJsonBody(body, maxMs)` / `parseDelayString()`** — `open-sse/services/retryAfterJson.ts:66-87, 33-47`. JSON `RetryInfo.retryDelay` ("33s", "26.660853464s", "2m", "1h", "1500ms") and ISO/millisecond retry fields; capped at `MAX_SHORT_RETRY_HINT_MS = 24h` (line 25). `parseDelayString` is shared by both `accountFallback.parseRetryAfterFromBody` and the model-lockout wiring.
- **`parseResetCountdownMs(text)`** — `providerErrorRules.ts:389-414`. The opencode "Resets in N <unit>" body parser (see §4).
- **`parseDayGranularityResetMs(msg, maxMs)`** — `open-sse/services/quotaResetParsing.ts:38-43`. "Resets in N days".
- **`parseRateLimitHeaders`** — `src/lib/quota/providerQuotaTelemetry.ts:206` (telemetry).
- **`parseRetryAfterFromMessage`** — `open-sse/vendor/codex-chatgpt-web/lib/errors.ts:161` (Codex vendor compat; comment at line 138 re "server_is_overloaded" backoff).
- **`parseRetryAfterHeader`** — `src/lib/api/modelTestRunner.ts:275` (model-test tooling).

---

## Summary of the OpenCode 429 path

The opencode upstream 429 flows through `checkFallbackError` (via `combo.ts:2051` / `combo.ts:3524` / `combo/quotaExhaustion.ts:96`), which:
1. First evaluates opencode's **provider rules** (`providerErrorRules.ts:63-117`): body `"monthly usage limit reached"` → explicit multi-day `cooldownMs` via `parseResetCountdownMs`; headers `x-ratelimit-remaining-requests/-tokens: 0` → `quota_exhausted` with no cooldown (falls to egress-IP lockout in `auth.ts:2365`); body markers `organization_quota_exceeded`/`account_quota_exceeded`/`plan_limit_reached` → `quota_exhausted`.
2. Otherwise applies the `Retry-After` and `X-RateLimit-Reset` header hints (`accountFallback.ts:1549-1581`) **only** when the operator enabled `useUpstreamRetryHints` (`accountFallback.ts:1583-1597`).

`quotaTextCooldowns.ts` is **not** involved in opencode processing — it only handles Anthropic-subscription (1h), Ollama-weekly (24h), and Ollama-session (5h) text cooldowns.
