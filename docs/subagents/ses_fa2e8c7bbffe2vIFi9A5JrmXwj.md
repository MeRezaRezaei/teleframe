# Subagent report `ses_fa2e8c7bbffe2vIFi9A5JrmXwj`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa2e8f0f4ffetzSOQZfg81SxkI`
- title: Search opencode executor rotation (@explore subagent)
- started: 2026-09-01T13:09:57Z
- messages: 10
- tokens in/out/reasoning: 85775/4993/0

---

I now have a complete picture. Here is the full report.

---

## Search Results: OpenCode Executor & Account Rotation Mechanism

### Files Found

---

### 1. `/opt/OmniRoute/open-sse/executors/opencode.ts`
- **Total lines:** 576
- **Purpose:** The `OpencodeExecutor` class -- handles routing requests to `opencode`, `opencode-zen`, and `opencode-go` providers with multi-account rotation, per-account proxy pinning, effort-tier aliasing, and free/premium model gating.

**Key sections and line numbers:**

| Section | Lines | Description |
|---------|-------|-------------|
| Imports from accountRotation | 10-18 | Imports `pickAccount`, `markCooldown`, `markSuccess`, `maskAccountId`, `isNetworkErrorRotatable`, types `AccountProxyConfig` and `RotatableAccount` |
| `OpencodeAccountState` interface | 29-32 | Extends `RotatableAccount` with a `fingerprint` field |
| Free model catalog (`OPENCODE_FREE_MODELS`) | 52-59 | The 6 known free-tier models that do not require an API key |
| Effort tier aliases (`EFFORT_TIERS`) | 77-89 | Maps base models to supported effort-level suffixes (e.g. `deepseek-v4-pro` supports `none/low/high/max`) |
| `parseEffortLevel()` | 97-107 | Parses a model string like `"deepseek-v4-pro-low"` into `{ baseModel, effort }` |
| `isPremiumOpencodeModel()` | 117-126 | Determines if a model requires an API key; `opencode-go` always requires a key; `-free` suffix or membership in `OPENCODE_FREE_MODELS` exempts |
| **Account state array (`accounts`)** | 142-144 | `private accounts: OpencodeAccountState[]` initialized with one default direct account: `{ fingerprint: "", cooldownUntil: 0, consecutiveFails: 0, proxy: null }` |
| **`nextAccountIdx` cursor** | 148 | Round-robin index passed to `pickAccount()`. Deliberately non-`private` so the shared helper can mutate it |
| **`syncAccountsFromCredentials()`** | 160-189 | Rebuilds the `accounts` array from `providerSpecificData.fingerprints` + `providerSpecificData.accountProxies`. Preserves prior `cooldownUntil`/`consecutiveFails` across rebuilds. Resets `nextAccountIdx` if stale |
| **`pickAccount()` wrapper** | 192-194 | Delegates to the shared `pickRotatableAccount(this.accounts, this)` |
| **`markCooldown()` wrapper** | 196-198 | Delegates to shared `markAccountCooldown(account)` |
| **`markSuccess()` wrapper** | 200-202 | Delegates to shared `markAccountSuccess(account)` |
| **Premium/keyless gate (402 early return)** | 207-231 | Returns HTTP 402 if the connection is keyless and the model is premium |
| **Account rotation loop** | 260-338 | The core retry loop: iterates up to `this.accounts.length` times, picking an account, dispatching via `runWithProxyContext(account.proxy, ...)`, handling 429 (cooldown + rotate), network errors (cooldown + rotate if proxied; throw or mark shared-egress-down if not), and marking success on any other status |
| **429 handling** | 330-334 | On HTTP 429, calls `this.markCooldown(account)`, logs warning with masked account id, and `continue` to next account |
| **Shared egress guard (`sharedEgressDown`)** | 252-270, 304-313, 346-348 | Feature-flagged guard (`NETWORK_ROTATION_SHARED_EGRESS_GUARD`). When a proxy-less account hits a network error, sets `sharedEgressDown = true` and skips subsequent proxy-less accounts without a network call. Proxied accounts are still tried. If all exhausted with no result, rethrows the original error |
| **Network error handling (proxied accounts)** | 296-326 | On a network exception: if `isNetworkErrorRotatable(account)` is true (account has a proxy), applies cooldown and rotates. Otherwise, if the shared egress guard is enabled, marks cooldown, sets `sharedEgressDown`, continues. If guard is disabled, throws immediately |
| **Loop exhaust fallback** | 340-351 | If all accounts 429'd or errored, returns the last result or falls back to `super.execute(input)` |
| `buildUrl()` | 357-377 | Constructs the upstream URL based on request format (`claude`, `openai-responses`, `gemini`, default OpenAI) |
| `buildHeaders()` | 379-456 | Builds request headers; resolves API key via `resolveEffectiveKey`; synthesizes OpenCode CLI identity headers (`x-opencode-*`, `User-Agent`) for Cloudflare bypass; delegates to `forwardOpencodeClientHeaders` |
| `applyDeepSeekJsonSchemaFallback()` | 464-527 | Downgrades `json_schema` response_format to `json_object` for `deepseek-v4-flash-free` on `opencode`/`opencode-zen` |
| `transformRequest()` | 529-575 | Strips `client_metadata`, truncates tools to 128, applies effort-level aliases from `parseEffortLevel`, injects `reasoning_content` placeholders for thinking-mode models |

---

### 2. `/opt/OmniRoute/open-sse/executors/accountRotation.ts`
- **Total lines:** 109
- **Purpose:** Shared, generic multi-account rotation mechanics extracted from `OpencodeExecutor` and `MimocodeExecutor`. Provides the round-robin picker, exponential-backoff cooldown, and network-error rotatability check.

**Key sections and line numbers:**

| Section | Lines | Description |
|---------|-------|-------------|
| Module doc comment | 1-11 | Explains this was extracted after OpenCode and Mimocode independently implemented the same rotation skeleton |
| Cooldown constants import | 18 | `TRANSIENT_COOLDOWN_MS` (5s base) and `COOLDOWN_MS` (from `errorConfig.ts`) |
| **`AccountProxyConfig` interface** | 23-33 | Shape for per-account proxy config: `fingerprint`, `proxy` (with `type`, `host`, `port`, optional `username`/`password`/`relayAuth`), or `null` for direct |
| **`RotatableAccount` interface** | 38-43 | Minimum rotation state: `fingerprint`, `cooldownUntil` (epoch ms), `consecutiveFails` (counter), `proxy` |
| Cooldown base/max constants | 45-46 | `COOLDOWN_BASE_MS = TRANSIENT_COOLDOWN_MS` (5000ms), `COOLDOWN_MAX_MS = COOLDOWN_MS.transientMax` (60000ms) |
| **`isAccountReady()`** | 48-50 | Returns `true` when `account.cooldownUntil <= Date.now()` |
| **`pickAccount()` (round-robin)** | 59-75 | Generic round-robin picker. Iterates accounts starting at `state.nextAccountIdx`, skipping accounts not ready (via `isReady` predicate, defaults to `isAccountReady`). Always returns an account (falls back to next index even if in cooldown). Mutates `state.nextAccountIdx` |
| **`markCooldown()`** | 77-84 | Increments `consecutiveFails`, computes exponential backoff: `min(5000 * 2^(fails-1), 60000) + random(0-1000)ms` jitter, sets `cooldownUntil` |
| **`markSuccess()`** | 86-88 | Resets `consecutiveFails` to 0 |
| **`maskAccountId()`** | 91-94 | Returns `"direct"` for empty fingerprints, otherwise first 8 chars + ellipsis |
| **`isNetworkErrorRotatable()`** | 107-109 | Returns `true` only when `account.proxy !== null` -- a network exception justifies rotation only when the account has its own egress (dedicated proxy). Shared-egress accounts should not all be poisoned for a common network outage |

---

### 3. `/opt/OmniRoute/tests/unit/opencode-proxy-rotation-4954.test.ts`
- **Total lines:** 466
- **Purpose:** Integration test for the per-account proxy + rotation behavior pinned by issue #4954. Verifies proxy dispatch, 429 rotation, network-error rotation, shared-egress guard behavior, info-level logging, and `AppliedProxySink` capture.

**Key test cases and line numbers:**

| Test | Lines | What it verifies |
|------|-------|------------------|
| Dispatches through the selected account's proxy | 121-147 | Egress source = `"context"` (not `"direct"`) |
| Rotates to next account on 429 | 149-176 | Two accounts, first returns 429, second returns 200; different proxy ports observed |
| Rotates on network throw | 178-225 | First account throws `ECONNRESET`, second succeeds; different proxies used |
| Logs network-error rotation at warn level | 227-267 | Verifies a warn-level log with "network error" is emitted |
| `NETWORK_ROTATION_SHARED_EGRESS_GUARD` -- mixed fleet | 282-323 | Proxy-less account A throws, proxied account B succeeds; exactly 2 network calls |
| `NETWORK_ROTATION_SHARED_EGRESS_GUARD` -- no proxies | 325-356 | All proxy-less, first throws; exactly 1 network call (remaining skipped) |
| Guard disabled -- immediate propagation | 358-390 | With `FLAG=false`, throws propagate immediately without retry |
| Logs rotation at info level (#5217) | 396-438 | `"dispatch via account"` log at info, masked account id, rotation index |
| Records applied proxy into `AppliedProxySink` (#5217) | 443-465 | Captured proxy matches configured account proxy |

---

### 4. Additional files mentioning opencode/account/rotation in `open-sse/executors/`

| File | Lines matched | Context |
|------|---------------|---------|
| `/opt/OmniRoute/open-sse/executors/index.ts` (lines 18, 123-125, 308) | Registers `OpencodeExecutor` instances: `opencode-zen`, `opencode-go`, and `opencode` (alias for `opencode-zen`). Re-exports `OpencodeExecutor` |
| `/opt/OmniRoute/open-sse/executors/default.ts` (line 62, 593, 629) | Imports `forwardOpencodeClientHeaders` for allowlist-based header forwarding; references the opencode fix in a comment |
| `/opt/OmniRoute/open-sse/executors/codex.ts` (line 543) | Comment: converts response into a 503 so "account rotation" can pick the next candidate |
| `/opt/OmniRoute/open-sse/executors/cliproxyapi.ts` (line 7) | References "multi-account rotation" in its doc comment |
| `/opt/OmniRoute/open-sse/executors/base/reasoningEffort.ts` (lines 152, 155, 161) | Special handling for `opencode-go`/`opencode-zen` reasoning effort forwarding to the DeepSeek native API contract |

---

### Cooldown Constants (from `/opt/OmniRoute/open-sse/config/errorConfig.ts`, lines 65-88)

These are the values the account rotation uses:

| Constant | Value | Used by |
|----------|-------|---------|
| `TRANSIENT_COOLDOWN_MS` | 5,000 ms (5s) | `COOLDOWN_BASE_MS` in accountRotation |
| `COOLDOWN_MS.transientMax` | 60,000 ms (60s) | `COOLDOWN_MAX_MS` in accountRotation |

The exponential backoff formula in `markCooldown()` (accountRotation.ts line 79-83):
```
backoff = min(5000 * 2^(consecutiveFails - 1), 60000) + random(0..1000)ms
```
This yields: 5s, 10s, 20s, 40s, 60s (cap), 60s... with up to 1s jitter.

---

### Feature Flag

The `NETWORK_ROTATION_SHARED_EGRESS_GUARD` feature flag (defined in `/opt/OmniRoute/src/shared/utils/featureFlags.ts`, line 131-136) defaults to **enabled**. When active, once a proxy-less account encounters a network error, the executor marks the shared egress as down and skips all remaining proxy-less accounts without issuing additional network calls -- but still tries accounts that have their own dedicated proxy.
