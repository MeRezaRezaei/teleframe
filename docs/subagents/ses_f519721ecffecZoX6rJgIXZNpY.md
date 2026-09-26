# Subagent report `ses_f519721ecffecZoX6rJgIXZNpY`

- agent: `explore`
- model: `{"id":"big-pickle","providerID":"opencode","variant":"default"}`
- parent session: `ses_f519dc8c6ffesydefOPwY64dmO`
- title: Search OmniRoute for detection patterns (@explore subagent)
- started: 2026-09-17T08:08:23Z
- messages: 27
- tokens in/out/reasoning: 235567/26528/0

---

## Findings: client-identification mechanisms for official OpenCode vs third-party clients

Investigation of `omni-route` (root `/home/me/Documents/projects/opencode/omni-route`) is complete across `src/`, `open-sse/`, `.env.example`, and `docs/`. Full report below. **Bottom line: there is no request-signature scheme that separates "official OpenCode client" from "third-party client."** There is (a) one direct header/UA detector (`isOpencodeClient`) used to grant OpenCode clients a behavior, (b) a large family of UA/header detectors for *other* clients (Codex, Copilot, Claude Code, Cursor, gemini-cli), (c) a verified-client auth stack that identifies *OmniRoute's own users* (JWT / `oma_` / machine-ID HMAC / peer stamp), and (d) a substantial outbound "stealth" subsystem that *forges* the exact client signatures upstream servers use to decide genuineness (`cch=`, `cc_version` fingerprint, TLS profiles, CLI fingerprints, `x-opencode-*` synthesis).

---

### 1. Direct OpenCode-client detection (the only one)

**`open-sse/handlers/chatCore/requestFormat.ts`** — `isOpencodeClient`, L43-74. UA contains `"opencode"` **or** any header key starts with `x-opencode-`:
```ts
const matchesUserAgent = (value: unknown) => typeof value === "string" && value.toLowerCase().includes("opencode");
const matchesHeaderKey = (key: string) => key.toLowerCase().startsWith("x-opencode-");
// headers iterated: any header KEY starting with x-opencode-, or key==="user-agent" whose value contains "opencode"
```
Resolved at L106, returned in `resolveChatCoreRequestFormat` (L119). **Direct.**
- Consumed at **`open-sse/handlers/chatCore.ts:2703`** → `bypassDefaultToolLimit: isOpencodeClient` → **`open-sse/handlers/chatCore/upstreamBody.ts:75`** `truncateToolList()`: for providers with no known tool limit, OpenCode clients keep their full tool list while all third-party clients get truncated to `getEffectiveToolLimit(provider)`. **Indirect/behavioral consequence of identification.**

**`open-sse/utils/opencodeHeaders.ts`** — the header contract itself: `OPENCODE_HEADER_KEYS = ["x-opencode-session", "x-opencode-request", "x-opencode-project", "x-opencode-client"]` (L8-13, case-insensitively forwarded L36-37). This is the canonical list of the client-identity headers that identify an official OpenCode client. It is also where **CLI identity gets *fabricated***: `cliDefaults` fill `x-opencode-client: cli`, `x-opencode-project: default`, UUIDs, and map `x-session-affinity` → `x-opencode-session` (L83-90, L113-116).

**Gap worth flagging:** `src/mitm/inspector/kindDetector.ts:58` classifies traffic as `llm|app` with `LLM_UA_PATTERN = /codex|claude|gemini|antigravity|kiro|copilot|cursor/i` — **`opencode` is missing**, so official OpenCode chat traffic may be misclassified as `app` there.

---

### 2. Other client-type detectors (same interception layer, same pattern)

| Detection | File:Lines | Signal | Direct/Indirect |
|---|---|---|---|
| Codex client | `src/app/api/v1/models/catalogRequest.ts:57-67` | `originator` header: `codex_exec`/`codex_cli_rs` | Direct — gates `/v1/models` response shape for Codex |
| Codex client | `src/sse/handlers/chatHelpers.ts:79-99` `isCodexNativeResponsesRequest` | UA contains `codex` OR `x-codex-session-id` OR `x-codex-window-id` OR `x-codex-turn-metadata` OR body `metadata.source` contains `codex` | Direct |
| Codex originator | `open-sse/config/codexIdentity.ts` (~L99-100); `src/shared/constants/codexClient.ts` (`CODEX_CLI_RS_ORIGINATOR="codex_cli_rs"`, UA `codex_cli_rs/0.146.0`) | `originator` starts with `codex`, or UA starts with `codex` | Direct |
| Copilot | `open-sse/handlers/chatCore/requestFormat.ts:21-41` `isCopilotClient` | UA or any header key/value contains `copilot` (used for `copilotCompatibleReasoning`) | Direct |
| Droid CLI | `requestFormat.ts:103-104` | UA contains `droid` or `codex-cli` | Direct |
| Claude Code | `open-sse/utils/cacheControlPolicy.ts` (~L195, L249) `isClaudeCodeClient` | UA patterns `claude-code`, `claude_code`, `claude-cli/`, `sdk-cli`, `anthropic+cli` → preserves prompt-cache headers | Indirect/behavioral |
| Claude CLI | `open-sse/utils/bypassHandler.ts:22` `handleBypassRequest` (invoked `chatCore.ts:654`) | UA contains `claude-cli` + 4 Claude-internal body patterns (title extraction, warmup, count) → returns fake responses | Indirect/behavioral |
| Claude (semantic passthrough) | `open-sse/handlers/chatCore/passthroughHelpers.ts:235-263` `isClaudeCodeSemanticPassthroughRequest` | UA `claude-code`/`claude-cli`, or header `x-app: cli`, or `x-claude-code-session-id` present | Direct |
| Claude-code provider | `open-sse/services/claudeCodeCompatible.ts:101,233` `isClaudeCodeCompatibleProvider` + `x-claude-code-session-id` | provider id + session header | Direct |
| Anthropic-family auth | `src/sse/services/auth.ts:2423-2439` | `x-api-key` fallback only honored when `anthropic-version` header present (UA also checked); `x-codex-session-id`→`x-session-id` affinity L198-199 | Indirect (auth scoping by client family) |
| gemini-cli | `src/server/authz/policies/clientApi.ts:42-47` | `x-goog-api-key` accepted unconditionally (#7034) | Indirect (auth by client key channel) |
| Cursor | `open-sse/utils/cursorChecksum.ts:120-124`, `open-sse/executors/cursor.ts:711-723` | `x-cursor-checksum`, `x-cursor-client-version`, `x-cursor-user-agent`; codegen'd identity for the Cursor API | Outbound identity + checksum |
| Kiro | `open-sse/services/kiroModels.ts:265` `buildKiroFingerprintHeaders` | provider-specific identity headers | Outbound |

**Session-affinity/identity extraction (client-typed):** `src/sse/services/auth.ts:193-218` `extractSessionAffinityKey` reads `x-codex-session-id` → `x-session-id` → `x-omniroute-session` → body `metadata.session_id`/`conversation_id`/`prompt_cache_key` → SHA-256 of first-4096 input chars (used by codex failover `chatCore.ts:2724`, combo auto-strategy pinning). `open-sse/services/sessionManager.ts:332-346` `extractExternalSessionId` reads `x-session-id`/`x_session_id`/`x-omniroute-session`/`session-id` → prefix `ext:` (64-char cap).

---

### 3. Verified-identity (true authentication) — but of OmniRoute's own users, not the AI client

- **`src/server/authz/pipeline.ts`** — `runAuthzPipeline(request, {enforce:true})`, jose `jwtVerify`/`SignJWT`; route classification → policies `public.ts` (allow-all), `clientApi.ts` (Bearer→`validateApiKey`, dashboard-session, `x-goog-api-key`, `extractApiKey`; L21-50), `management.ts` (dashboard + scoped `oma_` access tokens, `src/server/authz/accessTokenAuth.ts:18-67` `ACCESS_TOKEN_PREFIX="oma_"` + scope inference).
- **`src/lib/machineToken.ts`** — CLI machine-ID token: `HMAC-SHA256(machineId, salt)` (`OMNIROUTE_CLI_SALT`, default `"omniroute-cli-auth-v1"`), sent as `x-omniroute-cli-token` (`src/server/authz/headers.ts:25`) so the OmniRoute CLI can hit management APIs without login. This identifies a *device running OmniRoute's own CLI*, not OpenCode.
- **`src/server/authz/peerStamp.ts`** — token-stamped `<token>|<ip>` `x-omniroute-peer*` headers, `timingSafeEqual` verified (L18-99); **`src/server/origin/publicOrigin.ts:252-270`** `validateBrowserMutationOrigin` (Origin + `sec-fetch-site`). Protects loopback-only tiers; client-agnostic but a genuine request-authenticity mechanism.
- **`src/middleware/promptInjectionGuard.ts`** — client-agnostic (delegates to guardrails; no client detection).

These verify *OmniRoute users/tokens*, not whether the caller is the official OpenCode CLI. No signature in the inbound path proves "genuine OpenCode client."

---

### 4. The outbound side — signatures that upstreams use to detect genuine clients (forged here)

This is where "genuine client" verification actually lives in this codebase — OmniRoute reverse-engineers and re-emits the exact integrity tokens upstreams compute from genuine CLIs (documented in `docs/security/STEALTH_GUIDE.md`):

- **`open-sse/services/claudeCodeCCH.ts`** — `signRequestBody` (L41-47): replaces `cch=00000;` with a 5-hex `xxHash64(body, seed 0x6e52736ac806831e) & 0xFFFFF`. Doc (L4-6): "The server verifies this to confirm the request came from a genuine Claude Code client."
- **`open-sse/services/claudeCodeFingerprint.ts`** — `computeFingerprint` (L15-21): `SHA256("59cf53e54c78" + msg[4] + msg[7] + msg[20] + version)[:3]`, embedded in the `cc_version` billing header.
- **`open-sse/services/claudeCodeObfuscation.ts`** — zero-width-joiner obfuscation of rival-client names so upstream filters cannot detect them; default list includes **`"opencode"`**, `"open-code"`, `cline`, `cursor`, `windsurf`, `aider`, `continue.dev`, `copilot`, etc. (L12-25).
- **`open-sse/executors/claudeIdentity.ts`** — full Claude Code OAuth identity fabrication: `generateCliUserID` (64-hex device id, L103), `resolveAccountUUID` (bootstrap fetch + deterministic UUIDv4 L224-248), `getSessionId` (same UUID in both `X-Claude-Code-Session-Id` and `metadata.user_id.session_id`, L92), `buildUserIdJson` (exact key order `device_id, account_uuid, session_id`, L253), `selectBetaFlags` (mimics real CLI beta negotiation; "Sending the full set on every shape is itself a fingerprint", L343-424), `passthroughUpstreamSessionId` (L76-85, UUID-validated).
- **`open-sse/config/cliFingerprints.ts`** — per-provider exact header ordering + JSON body field ordering captured via mitmproxy ("indistinguishable from the real CLI binary, reducing account flagging risk"); ciphertext constants for GitHub Copilot / qwen / kiro in **`open-sse/config/providerHeaderProfiles.ts`**.
- **`open-sse/utils/tlsClient.ts`** (Chrome 124 JA3/JA4) + **`open-sse/services/chatgptTlsClient.ts`** (Firefox 148) — TLS-level impersonation (STEALTH_GUIDE L21-43).
- **OpenCode-specific outbound synthesis:** **`open-sse/executors/opencode.ts:365-395`** — `OPENCODE_SYNTHESIZE_CLI_HEADERS=true` fabricates `x-opencode-client: cli`, `x-opencode-project: default`, UA `opencode-cli/1.0.0` because "Cloudflare in front of opencode.ai/zen/go 403s server-side (VPS) requests lacking CLI identity" (#5997, `.env.example` L568-598). Also `transformRequest` L414-421 strips the `client_metadata` passthrough field (9router#1442). **This is the mirror-image finding: upstream *opencode.ai itself* verifies client identity via `x-opencode-*` headers + UA, and OmniRoute duplicates/fabricates them.**
- **`src/shared/constants/claudeCodeClient.ts`** — wire versions "captured from the signed Claude Code binary" (`2.1.220`, `0.94.0`, `v26.3.0`), shared by executors, compat bridges, and identity presets.

---

### 5. Sanitization / allowlisting (containment of client identity, both directions)

- **`src/shared/constants/upstreamHeaders.ts`** — denylist of hop-by-hop + auth headers stripped from inbound (host, connection, authorization, x-api-key, cookie, content-length, etc.).
- **`src/server/authz/headers.ts:10-13`** — all trusted `x-omniroute-*` stamps are stripped from inbound requests "to prevent impersonation" (the one explicit anti-spoofing statement in the codebase).
- **`open-sse/executors/default.ts:588`** — "Allowlist-based: only specific `x-opencode-*` headers and User-Agent are forwarded" upstream; `anthropic-version` defaulted (L551-556); bearer vs `x-api-key` vs `x-goog-api-key` per provider (L566-571).
- **`open-sse/handlers/chatCore/executorClientHeaders.ts:13-31`** — forwards user agent into executor `user-agent` unless already set.
- **`src/mitm/sanitizeHeaders.ts`** + `open-sse/utils/requestLogger.ts:74` — secret-value masking for logs (no client-behavior telemetry exists that distinguishes OpenCode vs third-party).

---

### 6. License/subscription gating

Only provider-side detection found: **`src/domain/providerExpiration.ts`** (`detectExpirationFromResponse`, L207; 402 → `subscription` expiry). Client-side, the only key-vs-free gating is model-tier: **`open-sse/executors/opencode.ts:122-131`** `isPremiumOpencodeModel` → 402 `premium_model_requires_key` (L241-259). No mechanism licenses *which client may call*. The business rule in `chatCore.ts:2703` (`bypassDefaultToolLimit: isOpencodeClient`) is the closest thing to client-gated behavior.

---

### 7. Secondary provider-specific client-identity files (checked)

`src/lib/oauth/constants/oauth.ts:62,250` (`originator: codex_cli_rs` / `openai_native`), `src/app/api/providers/[id]/models/discovery/codex.ts:467`, `src/app/api/providers/[id]/test/oauthTestConfig.ts:50` (`codex-cli`), `src/lib/oauth/services/cursor.ts:56-62` (cursor OAuth identity), `open-sse/utils/cursorChecksum.ts`, `open-sse/utils/antigravityHeaderScrub.ts` (strips `x-stainless-*` SDK markers, STEALTH_GUIDE L112-114), `src/mitm/` (Antigravity CLI interception), `open-sse/handlers/responseSanitizer.ts:699` + `responseSanitizer/reasoning.ts:136` (call out `opencode`/`cline`/`opencode-zen`/`codebuddy-cn` provider families).

---

### 8. Docs confirming the architecture

**`docs/security/STEALTH_GUIDE.md`** (275 lines) is the authoritative statement: "OmniRoute integrates with providers whose edges actively fingerprint non-official clients (TLS JA3/JA4, header ordering, JSON body shape, integrity tokens)" (L13); documents the Claude Code bundle (`claudeCodeCCH`/`claudeCodeFingerprint`/`claudeCodeObfuscation`, L46-104), CLI fingerprint registry (L146-160), UA overrides table (L211-223), and `CLI_COMPAT_*` toggles (L225-240). `.env.example` L1141-1159 ("CLI FINGERPRINT COMPATIBILITY (Anti-Detection)") and L568-598 (OpenCode quota/CLI-header synthesis) mirror it.

---

**Summary of what identifies an official OpenCode client versus a third-party one:**
- Official OpenCode is detected **only** by UA substring `opencode` or `x-opencode-*` header keys (`requestFormat.ts:43-74`), with the sole behavioral difference being tool-limit bypass (`chatCore.ts:2703`). It is **forward-only**: OmniRoute trusts the presented header, there is no verification, and it even fabricates those headers for `opencode.ai/zen/go` upstream.
- Everything else is (a) detection of *other* official clients (Codex/Copilot/Claude/Cursor/gemini) driving per-provider behaviors, (b) OmniRoute-user authentication (JWT/`oma_`/machine-ID/peer-stamp), or (c) outbound forging of "genuine client" integrity tokens (`cch=`, `cc_version`, TLS/CLI fingerprints, obfuscation) so upstream relays accept OmniRoute traffic.
