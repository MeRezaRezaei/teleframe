# Subagent report `ses_fa2d9bce0ffelfQbVKXIZxUTpc`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fa30cef14ffeMhpGsd9jgoD1hI`
- title: Find zen API key fallback logic (@explore subagent)
- started: 2026-09-01T13:26:23Z
- messages: 9
- tokens in/out/reasoning: 52743/5135/0

---

Now I have the complete picture. Here is the full analysis.

---

## 1. How the system decides opencode (free/noauth) vs opencode-zen (API key)

There are **three distinct provider identities** that all hit the same upstream `https://opencode.ai/zen/v1`:

| Provider ID | Type | Auth | File | Line |
|---|---|---|---|---|
| `opencode` | **NOAUTH** (`noAuth: true`) | No key needed | `/opt/OmniRoute/src/shared/constants/providers/noauth.ts` | Line 24-41 |
| `opencode-zen` | **APIKEY gateway** (`anonymousFallback: true`) | Optional API key; falls back to no-auth | `/opt/OmniRoute/src/shared/constants/providers/apikey/gateways.ts` | Line 604-612 |
| `opencode-go` | **APIKEY gateway** (`anonymousFallback: true`) | Required API key (paid tier) | `/opt/OmniRoute/src/shared/constants/providers/apikey/gateways.ts` | Line 613-621 |

### Credential Selection Flow in `getProviderCredentials()`

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, line 1168

The function first resolves the provider ID, then checks if it is a NOAUTH provider:

```typescript
// Line 1184-1218
const resolvedId = resolveProviderId(provider);
const providerMaps: Record<string, { noAuth?: boolean } | undefined>[] = [
  NOAUTH_PROVIDERS as Record<string, { noAuth?: boolean } | undefined>,
  WEB_COOKIE_PROVIDERS as Record<string, { noAuth?: boolean } | undefined>,
];
if (providerMaps.some((map) => map[resolvedId]?.noAuth)) {
  if (await isNoAuthProviderBlockedBySettings(resolvedId)) return null;
  // Try optional real API key first (user may have added one)
  const optionalKey = await loadOptionalNoAuthApiKeyCredentials(resolvedId, excludedForNoAuth);
  if (optionalKey && ...) return optionalKey;
  // Fall through to synthetic no-auth credentials
  if (!allowedConnections || allowedConnections.length === 0) {
    return await maybeSyntheticNoAuthFallback(resolvedId, excludedForNoAuth);
  }
}
```

For `opencode-zen` (the APIKEY gateway), it is **not** in NOAUTH_PROVIDERS, so it goes through the normal connection-selection path (lines 1220+), loading DB rows from `provider_connections` and filtering by active/cooldown/quota status.

### The model-layer alias redirect

When a model string like `opencode/big-pickle` is parsed, the model layer redirects the prefix:

**File:** `/opt/OmniRoute/open-sse/services/model.ts`, line 44-45
```typescript
// opencode/ → opencode-zen (the main free/open tier; opencode-go is a separate paid tier)
ALIAS_TO_PROVIDER_ID["opencode"] = "opencode-zen";
```

So the routing target becomes `opencode-zen` even though the user typed `opencode/`.

---

## 2. Fallback between opencode and opencode-zen (and vice versa)

### YES -- there are TWO fallback mechanisms:

### a) Executor alias routing

**File:** `/opt/OmniRoute/open-sse/executors/index.ts`, lines 123-125
```typescript
"opencode-zen": new OpencodeExecutor("opencode-zen"),
"opencode-go": new OpencodeExecutor("opencode-go"),
opencode: new OpencodeExecutor("opencode-zen"), // Alias for opencode-zen
```

The `opencode` executor entry is explicitly aliased to `new OpencodeExecutor("opencode-zen")`. This means when the "opencode" provider is selected, the executor dispatches to the zen endpoint.

### b) Connection search pool cross-lookup

**File:** `/opt/OmniRoute/src/sse/services/auth.ts`, lines 987-994
```typescript
const PROVIDER_SEARCH_PAIRS: string[][] = [
  ["nvidia", "nvidia_nim"],
  ["kimi-coding", "kimi-coding-apikey"],
  // ...
  // OpenCode connection card stores under `opencode`, but model alias resolves to `opencode-zen`.
  ["opencode", "opencode-zen"],
  // ...
];
```

When searching for DB connections, `getProviderSearchPool("opencode-zen")` returns both `["opencode-zen", "opencode"]` -- so a connection row stored under the `opencode` id will also be found when `opencode-zen` credentials are requested. This is critical because users configure their proxy/fingerprint on the `opencode` (noauth) card, but the model alias routes to `opencode-zen`.

### c) No-auth sibling hydration

**File:** `/opt/OmniRoute/src/sse/services/noAuthProviderSiblings.ts`, lines 1-24
```typescript
const NOAUTH_SIBLING_PROVIDER_IDS: Record<string, string[]> = {
  "opencode-zen": ["opencode"],
  "opencode-go": ["opencode"],
};

export function getNoAuthHydrationProviderIds(providerId: string): string[] {
  return [providerId, ...(NOAUTH_SIBLING_PROVIDER_IDS[providerId] || [])];
}
```

When loading `providerSpecificData` (fingerprints, accountProxies) for `opencode-zen`, it also queries the `opencode` connection row, because that is where the user configured it.

### d) opencode-zen `anonymousFallback: true`

**File:** `/opt/OmniRoute/src/shared/constants/providers/apikey/gateways.ts`, line 611
```typescript
"opencode-zen": {
  // ...
  anonymousFallback: true,
},
```

This means `opencode-zen` has a **synthetic no-auth fallback**. When no real API key connection exists, `maybeSyntheticNoAuthFallback()` (auth.ts line 827-849) creates synthetic credentials so the request can proceed without an API key. The function `providerCanUseSyntheticNoAuthFallback()` (line 788-802) checks for this flag:

```typescript
function providerCanUseSyntheticNoAuthFallback(providerId: string): boolean {
  const providerDef = getProviderById(providerId) as AnonymousFallbackProviderDefinition | undefined;
  // ...
  return (
    providerDef?.anonymousFallback === true ||
    noAuthProviderDef?.noAuth === true ||
    webCookieProviderDef?.noAuth === true
  );
}
```

So `opencode-zen` falls back to anonymous (no-key) when no real API key connection is configured.

### e) opencode-go does NOT have a free tier

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`, lines 117-119
```typescript
export function isPremiumOpencodeModel(model: string, provider: string): boolean {
  // opencode-go has no free tier -- every model requires a key.
  if (provider === "opencode-go") return true;
```

While `opencode-go` also has `anonymousFallback: true`, the executor gates all models as premium. Lines 207-229 show the keyless guard:

```typescript
// Line 212-213
const isKeyless =
  !creds?.apiKey && !creds?.accessToken && !creds?.providerSpecificData?.extraApiKeys;
if (isKeyless && isPremiumOpencodeModel(input.model, this.provider)) {
  // Returns 402 "This model requires an opencode API key"
```

---

## 3. How multiple API keys on opencode-zen work (rotation across zen keys)

### Extra API Keys round-robin

Multiple API keys per connection are stored in `providerSpecificData.extraApiKeys[]`:

**File:** `/opt/OmniRoute/open-sse/services/apiKeyRotator.ts`, lines 1-16
```typescript
/**
 * apiKeyRotator.ts -- T07: API Key Round-Robin with Health Tracking
 *
 * Rotates between a primary API key and extra API keys stored in
 * providerSpecificData.extraApiKeys[]. Uses round-robin by default.
 *
 * Extra keys are stored as plain strings in providerSpecificData.extraApiKeys.
 * Example: { extraApiKeys: ["sk-abc...", "sk-def...", "sk-ghi..."] }
 *
 * Health tracking: monitors per-key authentication failures. Keys that fail
 * 3+ consecutive times are marked as "invalid" and skipped during rotation.
 */
```

The rotation logic (`getValidApiKey`, line 100-143):
```typescript
export function getValidApiKey(
  connectionId: string,
  primaryKey: string,
  extraKeys: string[] = [],
  health?: Record<string, KeyHealth>
): { key: string; keyId: string } | null {
  // Builds allKeys from primary + extras, skipping any with status "invalid"
  // Round-robin among valid keys only:
  const current = _keyIndexes.get(connectionId) ?? 0;
  const idx = current % allKeys.length;
  _keyIndexes.set(connectionId, current + 1);
  return { key: allKeys[idx].key, keyId: allKeys[idx].keyId };
}
```

---

## 4. `resolveEffectiveKey` in `BaseExecutor`

**File:** `/opt/OmniRoute/open-sse/executors/base.ts`, lines 422-445
```typescript
protected resolveEffectiveKey(credentials: ProviderCredentials): string | undefined {
  const extraKeys =
    (credentials.providerSpecificData?.extraApiKeys as string[] | undefined) ?? [];
  const selectedKeyId = (credentials.providerSpecificData as Record<string, unknown> | undefined)
    ?.selectedKeyId as string | undefined;
  const validExtras = extraKeys.filter((k) => typeof k === "string" && k.trim().length > 0);
  let effectiveKey = credentials.apiKey;
  // Rotate whenever extras exist -- including empty primary + populated extras (#8467).
  if (validExtras.length > 0 && credentials.connectionId) {
    const resolved = resolveKeyForRequest(
      credentials.connectionId,
      credentials.apiKey || "",
      validExtras,
      selectedKeyId ?? null
    );
    effectiveKey = resolved?.key ?? credentials.apiKey;
    if (resolved && credentials.providerSpecificData) {
      (credentials.providerSpecificData as Record<string, unknown>).selectedKeyId =
        resolved.keyId;
    }
  }
  return effectiveKey;
}
```

Key behavior:
- If `extraApiKeys` exist and are non-empty, it calls `resolveKeyForRequest()` for round-robin rotation.
- The `selectedKeyId` is persisted back into `providerSpecificData` so subsequent calls continue the rotation.
- Works even when the primary key is empty (issue #8467 fix).

### OpencodeExecutor's custom `buildHeaders` override

**File:** `/opt/OmniRoute/open-sse/executors/opencode.ts`, lines 379-399
```typescript
buildHeaders(...) {
  const headers: Record<string, string> = { "Content-Type": "application/json" };
  // #8467: honor Extra API Keys rotation via BaseExecutor.resolveEffectiveKey.
  // Fall back to accessToken only when no apiKey/extras resolve to a key.
  const key = credentials
    ? this.resolveEffectiveKey(credentials) || credentials.accessToken
    : undefined;

  if (key) {
    if (this._requestFormat === "claude") {
      headers["x-api-key"] = key;
    } else {
      headers["Authorization"] = `Bearer ${key}`;
    }
  }
```

The OpencodeExecutor overrides `buildHeaders` (does NOT call `buildHeadersPreamble`) and explicitly calls `this.resolveEffectiveKey(credentials)`, falling back to `credentials.accessToken`. This was the fix for issue #8467 where an empty primary key + populated extras would result in no Authorization header.

---

## 5. How opencode/zen/go relate as siblings

**File:** `/opt/OmniRoute/src/sse/services/noAuthProviderSiblings.ts` (complete, 24 lines)

```typescript
/**
 * #7993 -- "OpenCode Free" is served by TWO distinct provider identities that
 * are never unified: the no-auth "opencode" provider (NOAUTH_PROVIDERS,
 * alias "oc" -- the id the NoAuthAccountCard UI writes fingerprints +
 * accountProxies onto via a `provider_connections` row) and the
 * "opencode-zen" / "opencode-go" APIKEY_PROVIDERS gateways (which carry
 * `anonymousFallback: true` for the same public endpoint).
 *
 * A model string resolved to the canonical/full prefix ("opencode/<model>")
 * routes to "opencode-zen", not "opencode" (see the #2901 guard in
 * open-sse/services/model.ts). When that happens, credential hydration for
 * "opencode-zen" must still be able to find the user's proxy/fingerprint
 * config, which physically lives on the "opencode" connection row -- this
 * sibling map lets `loadNoAuthProviderSpecificData()` look there too.
 */
const NOAUTH_SIBLING_PROVIDER_IDS: Record<string, string[]> = {
  "opencode-zen": ["opencode"],
  "opencode-go": ["opencode"],
};

export function getNoAuthHydrationProviderIds(providerId: string): string[] {
  return [providerId, ...(NOAUTH_SIBLING_PROVIDER_IDS[providerId] || [])];
}
```

The relationship:

```
opencode (NOAUTH, noAuth:true)          opencode-zen (APIKEY, anonymousFallback:true)
     |                                        |
     |--- user configures proxy/fingerprint here --->
     |         (NoAuthAccountCard UI)           |
     |                                         |--- model alias routes here
     |                                         |--- searches opencode row too (sibling)
     |                                         |--- has anonymous fallback when no key
     |                                         |
     |                           opencode-go (APIKEY, anonymousFallback:true)
     |                                        |
     |--- sibling hydration also queries ---> |--- ALL models gated as premium
                                              |--- requires API key
```

**Three provider identities, one upstream endpoint (`https://opencode.ai/zen/v1`), one executor class (`OpencodeExecutor`).**

- `opencode` is the no-auth entry: users configure fingerprints/proxies here. It returns synthetic credentials.
- `opencode-zen` is the API-key gateway that accepts optional keys. It has `anonymousFallback: true` so it can serve requests without a key. It searches the `opencode` connection row as a sibling.
- `opencode-go` is the paid tier with no free models. Same sibling relationship for proxy hydration, but all models are premium.
- When `opencode/<model>` is resolved by the model parser, it becomes `opencode-zen/<model>` via the alias in `model.ts:45`.
