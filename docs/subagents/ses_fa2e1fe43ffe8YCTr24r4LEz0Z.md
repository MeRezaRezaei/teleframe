# Subagent report `ses_fa2e1fe43ffe8YCTr24r4LEz0Z`

- agent: `explore`
- model: `{"id":"antigravity/claude-opus-4-6-thinking-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fa2e8f0f4ffetzSOQZfg81SxkI`
- title: Search opencode-zen credentials and executor lifecycle (@explore subagent)
- started: 2026-09-01T13:17:22Z
- messages: 13
- tokens in/out/reasoning: 63485/5916/0

---

Now I have all the information needed. Let me compile the comprehensive findings.

---

## Findings Report

### TOPIC A: opencode-zen Credential Selection and Free-Tier Fallback

#### A1. Provider Definitions: Three Separate Provider Identities

There are **three distinct provider identities** for the "OpenCode" family, registered in separate provider catalogs:

**True no-auth provider (`opencode`):**
- **File:** `/opt/OmniRoute/src/shared/constants/providers/noauth.ts`, lines 24-41
- Registered in `NOAUTH_PROVIDERS` with `noAuth: true`, alias `"oc"`, name `"OpenCode Free"`
- No API key required -- uses the public free endpoint at `opencode.ai/zen/v1`

**API-key gateway providers (`opencode-zen` and `opencode-go`):**
- **File:** `/opt/OmniRoute/src/shared/constants/providers/apikey/gateways.ts`, lines 604-621
- Both have `anonymousFallback: true` -- meaning they can fall back to a synthetic noauth credential when no API key is configured
- `opencode-zen`: website `https://opencode.ai/zen`
- `opencode-go`: website `https://opencode.ai/go`

#### A2. Credential Selection Flow (`getProviderCredentials`)

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, line 1168

The flow is:

1. **No-auth short-circuit (lines 1182-1218):** If the resolved provider id is in `NOAUTH_PROVIDERS` (which `opencode` is), the function short-circuits:
   - First checks if the provider is blocked by settings (line 1190)
   - Then tries to load an optional API key credential (`loadOptionalNoAuthApiKeyCredentials`, line 1201) -- this supports cases where a user has added an API key for a normally no-auth provider 
   - If no optional key, returns a synthetic noauth credential via `maybeSyntheticNoAuthFallback` (line 1216)

2. **For `opencode-zen` / `opencode-go` (which are NOT in NOAUTH_PROVIDERS):** The no-auth short-circuit does NOT fire. Instead, it goes through the normal DB connection search path. The function searches for connections using `PROVIDER_SEARCH_PAIRS`:
   - **File:** `/opt/OmniRoute/src/sse/services/auth.ts`, lines 993-994
   - The pair `["opencode", "opencode-zen"]` means a search for `opencode-zen` credentials will ALSO look for `opencode` connection rows.

3. **Anonymous fallback path (lines 1381-1407):** If no real DB connections are found (or all are terminal/excluded), `maybeSyntheticNoAuthFallback` is called as a last resort. This works because `opencode-zen` and `opencode-go` both have `anonymousFallback: true`.

#### A3. `maybeSyntheticNoAuthFallback` (lines 827-849)

This function:
1. Checks `providerCanUseSyntheticNoAuthFallback` -- returns true for providers with `anonymousFallback: true` in their definition OR `noAuth: true` in NOAUTH_PROVIDERS/WEB_COOKIE_PROVIDERS
2. Checks the operator-settable `noAuthFallbackDisabledProviders` (lines 840-844) -- for `opencode-zen`/`opencode-go` (which are `isAnonymousFallbackOnlyProvider`), this setting can disable the fallback
3. Calls `loadNoAuthProviderSpecificData(providerId)` to hydrate fingerprints and account proxies

#### A4. Sibling Provider Data Hydration

**File:** `/opt/OmniRoute/src/sse/services/noAuthProviderSiblings.ts`, lines 16-23

When hydrating `providerSpecificData` for `opencode-zen`, the system also queries the `opencode` connection rows via the sibling map:
```typescript
const NOAUTH_SIBLING_PROVIDER_IDS: Record<string, string[]> = {
  "opencode-zen": ["opencode"],
  "opencode-go": ["opencode"],
};
```
This ensures that fingerprint/proxy config stored under the `opencode` no-auth connection card is visible to `opencode-zen` when it synthesizes noauth credentials.

#### A5. `buildSyntheticNoAuthCredentials` (lines 698-740)

Creates a synthetic credential object with `authType: "none"`, no apiKey/accessToken, `connectionId: "noauth"`, and the hydrated `providerSpecificData` (fingerprints + accountProxies).

#### A6. `OPENCODE_FREE_MODELS` and the Premium Gate

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`, lines 52-59, 117-126

```typescript
const OPENCODE_FREE_MODELS = new Set([
  "big-pickle",
  "deepseek-v4-flash-free",
  "mimo-v2.5-free",
  "hy3-free",
  "nemotron-3-ultra-free",
  "north-mini-code-free",
]);
```

The `isPremiumOpencodeModel()` function (lines 117-126) works as follows:
- `opencode-go`: ALL models are premium (no free tier at all) -- line 119
- `opencode` / `opencode-zen`: a model is free if it ends in `-free` (line 122) OR is in the `OPENCODE_FREE_MODELS` set (line 125). Otherwise it is premium.

**Premium gate enforcement (lines 207-231 in `execute()`):** When the connection is keyless (no apiKey, no accessToken, no extraApiKeys) AND the model is premium, the executor returns a 402 error with `"This model requires an opencode API key"` instead of proxying to upstream.

---

### TOPIC B: OpencodeExecutor Instance Lifecycle

#### B1. Executor Instantiation: ONE Singleton Per Provider Alias (NOT per request)

**File:** `/opt/OmniRoute/open-sse/executors/index.ts`, lines 90-242

Executors are instantiated **once at module load time** as singletons in the `executors` object literal:

```typescript
const executors = {
  // ... many other executors ...
  "opencode-zen": new OpencodeExecutor("opencode-zen"),   // line 123
  "opencode-go": new OpencodeExecutor("opencode-go"),     // line 124
  opencode: new OpencodeExecutor("opencode-zen"),         // line 125 — Alias for opencode-zen
  // ...
};
```

At module load, every entry is registered into the `ExecutorRegistry` (lines 240-242):
```typescript
for (const [alias, executor] of Object.entries(executors) as [string, BaseExecutor][]) {
  registerExecutor(alias, executor);
}
```

#### B2. The ExecutorRegistry (Singleton Map)

**File:** `/opt/OmniRoute/open-sse/executors/registry.ts`, lines 13-29

The registry is a simple `Map<string, BaseExecutor>` at module scope:
```typescript
const registry = new Map<string, BaseExecutor>();
```

Registration throws on duplicate aliases (line 21-22), ensuring uniqueness. `getRegisteredExecutor()` just does `registry.get(alias)`.

#### B3. `getExecutor()` Returns the Singleton

**File:** `/opt/OmniRoute/open-sse/executors/index.ts`, lines 268-287

```typescript
export function getExecutor(provider) {
  const registered = getRegisteredExecutor(provider);
  if (registered) return registered;
  // ... cloud agent / search provider guards ...
  if (!defaultCache.has(provider)) defaultCache.set(provider, new DefaultExecutor(provider));
  return defaultCache.get(provider);
}
```

For registered executors (like `opencode-zen`, `opencode-go`, `opencode`), this **always returns the same singleton instance** that was created at module load. Only for unregistered/unknown providers does it lazily create and cache a `DefaultExecutor` (also a singleton via `defaultCache`).

No `new OpencodeExecutor()` is ever called per request in production.

#### B4. How the Singleton Handles Per-Request Account State

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`, lines 142-148, 160-189, 204-234

The singleton `OpencodeExecutor` has instance-level mutable state:

```typescript
private accounts: OpencodeAccountState[] = [
  { fingerprint: "", cooldownUntil: 0, consecutiveFails: 0, proxy: null },
];
nextAccountIdx = 0;
```

**Crucially, this state persists across requests because it is on the singleton.** On each request, the `execute()` method calls `syncAccountsFromCredentials(input.credentials)` (line 234) which:

1. Reads the `providerSpecificData.fingerprints` and `providerSpecificData.accountProxies` from the credentials passed for THIS request (line 162-166)
2. **Preserves cooldown state from previous requests** by copying `cooldownUntil` and `consecutiveFails` from matching accounts (lines 178-188):
   ```typescript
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
   ```
3. Only resets the `nextAccountIdx` cursor if it would be out of bounds (line 188)

#### B5. Important Consequence: `accounts[]` and `nextAccountIdx` Are NOT Reset Per Request

Because the executor is a **singleton** (not created per request), the `accounts[]` array and `nextAccountIdx` cursor **persist across requests**. This means:

- **Account rotation state survives across requests** -- if account #1 gets a 429 and is put in cooldown, the next request will skip it
- **`nextAccountIdx` advances round-robin across requests** -- each request picks up where the previous one left off
- **Cooldown state is cumulative** -- `consecutiveFails` and the exponential backoff in `markCooldown()` (in `accountRotation.ts` lines 77-84) accumulate over time, with cooldown backing off as `COOLDOWN_BASE_MS * 2^(consecutiveFails - 1)` up to `COOLDOWN_MAX_MS`

The `opencode` alias at line 125 (`new OpencodeExecutor("opencode-zen")`) is a **separate** OpencodeExecutor instance from the `opencode-zen` one at line 123, but both point to the same provider config (`"opencode-zen"`). These two instances maintain independent rotation/cooldown state.

#### B6. Request-Time Executor Resolution

**File:** `/opt/OmniRoute/open-sse/handlers/chatCore.ts`, line 2920
**File:** `/opt/OmniRoute/open-sse/handlers/chatCore/executorProxy.ts`, line 122

At request time, `handleChatCore` calls:
```typescript
const executor = await resolveExecutorWithProxy(provider);
```

Which, in the default case (`native` mode), simply calls:
```typescript
return getExecutor(prov);  // returns the singleton from the registry
```

The singleton is then used directly to call `executor.execute(input)`.

---

### Summary Table

| Question | Answer |
|---|---|
| How many OpencodeExecutor instances exist? | **3 singletons**: one for `"opencode-zen"` (line 123), one for `"opencode-go"` (line 124), one for the `"opencode"` alias (line 125, configured as `"opencode-zen"`) |
| Are they created per request? | **No.** Created once at module load, reused for every request via the registry. |
| Does `accounts[]` reset per request? | **No.** It persists on the singleton. `syncAccountsFromCredentials` rebuilds it but preserves cooldown/fail state from the previous rebuild. |
| Does `nextAccountIdx` reset per request? | **No.** It only resets when it exceeds the new accounts array length (line 188). |
| How do noauth credentials reach `opencode-zen`? | Via `anonymousFallback: true` on the static definition + `maybeSyntheticNoAuthFallback()` + sibling hydration from the `opencode` connection row. |
| How is free vs premium gated? | `isPremiumOpencodeModel()`: opencode-go = all premium; opencode/opencode-zen = free if model ends in `-free` or is in `OPENCODE_FREE_MODELS` set; otherwise premium (requires API key). Enforced at executor `execute()` with a 402 response. |
