# Subagent report `ses_fa30b8f01ffeUtzbMhlWkH4gzX`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Find OpenCode account generator (@explore subagent)
- started: 2026-09-01T12:31:58Z
- messages: 13
- tokens in/out/reasoning: 434923/5776/0

---

Now I have a comprehensive picture. Let me compile all the findings.

---

Here are my complete findings on everything related to "opencode" accounts, credentials, free tier, and account rotation/regeneration in the OmniRoute codebase:

## Summary

**There is NO automatic opencode account generation, free account creation, or account regeneration logic when hitting limits.** The opencode provider in OmniRoute is a **no-auth (keyless) free tier** that requires no signup and no API key. It uses IP-based rate limiting upstream, not account-based. When rate limits are hit, OmniRoute uses **account rotation** (rotating between multiple configured fingerprint/proxy pairs) and **connection cooldown** -- but never creates new accounts.

---

## Detailed Findings by Category

### 1. OpenCode Provider Configuration (No-Auth / Free Tier)

**`/opt/OmniRoute/src/shared/constants/providers/noauth.ts`** (lines 24-41)
- The `opencode` provider is defined as `noAuth: true`, `hasFree: true`
- Description: "OpenCode Free uses the public OpenCode endpoint (https://opencode.ai/zen/v1). No signup or API key needed. Rate limits apply."
- No account generation or credential creation mechanics

**`/opt/OmniRoute/open-sse/config/providers/registry/opencode/index.ts`** (lines 1-57)
- Registry entry for the noauth `opencode` provider
- Base URL: `https://opencode.ai/zen/v1`
- Lists free models: `big-pickle`, `deepseek-v4-flash-free`, `mimo-v2.5-free`, `hy3-free`, `nemotron-3-ultra-free`, `north-mini-code-free`
- No credential generation logic

**`/opt/OmniRoute/open-sse/config/providers/registry/opencode/zen/index.ts`** (lines 1-92)
- `opencode-zen` provider: the API-key (paid) tier
- Base URL: `https://opencode.ai/zen/v1`
- Contains both premium models (GPT, Claude, Gemini, etc.) and free tier models
- No account creation/regeneration

**`/opt/OmniRoute/open-sse/config/providers/registry/opencode/go/index.ts`** (lines 1-212)
- `opencode-go` provider: a separate paid tier
- Base URL: `https://opencode.ai/zen/go/v1`
- All models require an API key (no free tier on opencode-go)

### 2. OpenCode Executor -- Account Rotation (NOT Generation)

**`/opt/OmniRoute/open-sse/executors/opencode.ts`** (lines 1-576)
- **Lines 37-59**: `OPENCODE_FREE_MODELS` set -- models that work WITHOUT any API key on the free/noauth tier
- **Lines 110-126**: `isPremiumOpencodeModel()` -- determines if a model requires an API key. `opencode-go` = ALL premium; `opencode/opencode-zen` = models NOT in free set are premium
- **Lines 128-355**: `OpencodeExecutor` class with **multi-account rotation** (NOT creation):
  - **Lines 142-144**: Default single anonymous account (fingerprint "")
  - **Lines 160-189**: `syncAccountsFromCredentials()` -- rebuilds account list from **pre-existing** `providerSpecificData.fingerprints` and `providerSpecificData.accountProxies`. Does NOT create new accounts.
  - **Lines 260-338**: Rotation loop -- iterates through configured accounts; on 429, marks cooldown and rotates to next. On exhaustion, surfaces last response. Never creates new accounts.
  - **Lines 207-231**: #8681 gate -- returns 402 for premium models when keyless

### 3. Account Rotation Mechanics (Shared)

**`/opt/OmniRoute/open-sse/executors/accountRotation.ts`** (lines 1-109)
- Shared rotation logic for `OpencodeExecutor` and `MimocodeExecutor`
- **`pickAccount()`** (lines 59-74): Round-robin selection, skipping cooled accounts
- **`markCooldown()`** (lines 77-84): Exponential backoff cooldown
- **`markSuccess()`** (lines 86-88): Clears consecutive fails
- **`isNetworkErrorRotatable()`** (lines 107-108): Only rotates on network errors when account has its own proxy
- **No account creation** -- only rotation among pre-configured accounts

### 4. OpenCode Header Synthesis (CLI Identity, NOT Account Creation)

**`/opt/OmniRoute/open-sse/utils/opencodeHeaders.ts`** (lines 1-146)
- Synthesizes **OpenCode CLI identity headers** (User-Agent, x-opencode-session, x-opencode-request, etc.)
- **Lines 53-54**: Purpose is to prevent `FreeUsageLimitError 429` from Cloudflare by mimicking a CLI client
- **Lines 125-146**: `applyCliDefaults()` -- generates session IDs (UUIDs or deterministic hashes), NOT accounts
- This is about **request identity masking**, not account generation

### 5. Rate Limit / Quota Handling (IP-Bucketed, No Account Regen)

**`/opt/OmniRoute/open-sse/config/providerErrorRules.ts`** (lines 48-117)
- **Lines 56-57**: "the opencode free tier is IP-bucketed, not account-bucketed -- see #9611"
- Three error rules: `opencode-monthly-quota-resets-in`, `opencode-quota-exhausted-headers`, `opencode-quota-exhausted-body`
- All classify as `quota_exhausted` with `scope: "connection"` -- triggers cooldown, NOT new account creation

**`/opt/OmniRoute/src/sse/services/auth.ts`** (lines 2383, 2648)
- **Line 2383**: "budget is per provider (the opencode free tier is IP-bucketed, not account-bucketed"
- **Line 2648**: Same IP-bucket note in the egress-bucketed cooldown logic
- **Lines 2647-2714**: Egress-bucketed sibling cooldown -- when one opencode connection hits 429, all connections sharing the same egress IP are cooled down

### 6. OpenCode Quota Fetching (Monitoring, NOT Account Creation)

**`/opt/OmniRoute/open-sse/services/opencodeQuotaFetcher.ts`** (lines 1-354)
- Fetches quota data from `https://opencode.ai/zen/go/v1/quota` (currently returns 404 -- no public API exists)
- Three quota windows: 5-hour ($12), weekly ($30), monthly ($60)
- Pure monitoring/dashboard feature -- no account creation

**`/opt/OmniRoute/open-sse/services/usage/opencode.ts`** (lines 1-86)
- Shapes quota data for the limits page
- Read-only usage monitoring

**`/opt/OmniRoute/open-sse/services/opencodeOllamaUsage.ts`** (lines 1-578)
- Dashboard scraping for OpenCode Go usage display
- Read-only monitoring, no account creation

### 7. Session Fingerprint (Identity Hashing, NOT Account Generation)

**`/opt/OmniRoute/open-sse/services/conversationTracker.ts`** (line 223)
- "coding-agent CLIs like Claude Code/opencode regenerate it every request" -- referring to **session IDs** (x-opencode-session header), NOT accounts

### 8. Free Model Catalog

**`/opt/OmniRoute/open-sse/config/freeModelCatalog.data.ts`** (lines 308-320)
- Lists opencode free models with `freeType: "keyless"` and `tos: "avoid"`
- Lists opencode-zen free models with `freeType: "recurring-uncapped"` and `tos: "caution"`
- Pure catalog data

### 9. Related: Other Providers WITH Auto-Token Generation (NOT opencode)

**Dahl provider** (`/opt/OmniRoute/open-sse/config/providers/registry/dahl/index.ts`, `/opt/OmniRoute/src/app/api/dahl/tokens/route.ts`)
- Dahl DOES auto-generate tokens via `POST https://inference.dahl.global/tokens`
- This is Dahl-specific, NOT opencode

**TheOldLLM provider** (`/opt/OmniRoute/open-sse/executors/theoldllm.ts`)
- TheOldLLM auto-generates access tokens via an embedded Playwright browser
- This is TheOldLLM-specific, NOT opencode

### 10. OpenCode Plugin / Provider Integration (CLI Setup, NOT Account Creation)

**`/opt/OmniRoute/bin/cli/commands/setup-open-code.mjs`** (lines 1-427+)
- Sets up the OpenCode CLI to use OmniRoute as a backend
- Wires `opencode.json` configuration
- NOT about account generation

**`/opt/OmniRoute/@omniroute/opencode-provider/`** and **`/opt/OmniRoute/@omniroute/opencode-plugin/`**
- NPM packages for OpenCode integration
- Provider/plugin plumbing, not account creation

---

## Key Conclusion

The OmniRoute codebase has **zero logic for automatically generating, creating, or regenerating opencode accounts/keys when hitting rate limits**. The design is:

1. **Free tier**: No-auth, no account, no API key -- just direct HTTP to `opencode.ai/zen/v1`
2. **Rate limiting**: IP-bucketed upstream, handled by connection cooldown and egress-IP sibling cooling
3. **Multi-account rotation**: Pre-configured fingerprints + proxies rotate on 429, but users must manually configure these accounts/proxies
4. **CLI identity headers**: Synthesized to avoid Cloudflare blocks, but this is request metadata injection, not account creation
5. **Other providers** (Dahl, TheOldLLM) DO have auto-token generation, but this is completely separate from opencode
