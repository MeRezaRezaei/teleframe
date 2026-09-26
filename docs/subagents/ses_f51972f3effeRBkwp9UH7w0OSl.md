# Subagent report `ses_f51972f3effeRBkwp9UH7w0OSl`

- agent: `explore`
- model: `{"id":"big-pickle","providerID":"opencode","variant":"default"}`
- parent session: `ses_f519dc8c6ffesydefOPwY64dmO`
- title: Search OpenCode for detection patterns (@explore subagent)
- started: 2026-09-17T08:08:19Z
- messages: 38
- tokens in/out/reasoning: 309136/28834/0

---

Now I have the complete picture. Let me verify one last piece — the `Flag` module to see all OPENCODE environment flags and confirm the full list:

---

Here is the **complete search report** of all behavioral/direct client identification mechanisms found in the OpenCode repository.

---

## Comprehensive Findings: Official OpenCode Client Detection Mechanisms

### 1. `packages/protocol/` — PTY Connect Ticket Protocol (DIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/protocol/src/groups/pty.ts`

- **`PTY_CONNECT_TICKET_QUERY = "ticket"`** (line 10) — query param required on PTY connect
- **`PTY_CONNECT_TOKEN_HEADER = "x-opencode-ticket"`** (line 12) — custom header, value `"1"` (line 13)
- **`hasPtyConnectTicketURL(url)`** (line 18) — path regex `/^\/api\/pty\/[^/]+\/connect$/` (line 17)
- Purpose: The custom header forces a CORS preflight so no third-party browser/origin can silently mint tickets — this is a direct behavioral defense that distinguishes the official client.

### 2. `packages/server/` — CORS Origin Allowlist + Auth (DIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/server/src/cors.ts`

- **`opencodeOrigin = /^https:\/\/([a-z0-9-]+\.)*opencode\.ai$/`** (line 11) — hard-coded regex allowlist for `opencode.ai` and all subdomains
- Allowed origins: `http://localhost:*`, `http://127.0.0.1:*`, `oc://renderer` (Tauri webview), `tauri://localhost`, `http://tauri.localhost`, `https://tauri.localhost`
- `isAllowedCorsOrigin()`, `isAllowedRequestOrigin()` — enforce origin checks on server

**File:** `/home/me/Documents/projects/opencode/opencode/packages/server/src/handlers/pty.ts`

- Lines 123, 153: `isAllowedRequestOrigin(request.headers.origin, request.headers.host, cors)` — blocks WebSocket PTY connect unless origin passes

**File:** `/home/me/Documents/projects/opencode/opencode/packages/server/src/middleware/authorization.ts`

- Basic auth via `auth_token` query param or `Authorization: Basic ...` header (line 28)
- **`hasPtyConnectTicketURL` skips credential checks** — the ticket serves as auth substitute for PTY

**File:** `/home/me/Documents/projects/opencode/opencode/packages/server/src/auth.ts`

- **`OPENCODE_SERVER_USERNAME`** default `"opencode"`, **`OPENCODE_SERVER_PASSWORD`** env vars (lines 27-35)
- `authorized()` function requires password match (line 46-50)

### 3. `packages/llm/` — LLM Auth Abstraction (INDIRECT — provider-level, not client)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/llm/src/route/auth.ts`

- `Credential.bearer()` / `Credential.header(name)` / `MissingCredentialError`
- Provider-level auth only, not used to detect spoofed client identity

**File:** `/home/me/Documents/projects/opencode/opencode/packages/llm/src/route/executor.ts`

- Sensitive-name redaction (lines 20-26): `authorization`, `api-key`, `token`, `x-api-key`, `cookie`, etc. — logging safety, not client detection
- `BODY_LIMIT = 16_384` (line 37)

### 4. `packages/identity/` — Ruled Out

- Only PNG/SVG brand assets (OpenCode mark, favicon, etc.) — no code logic at all.

### 5. `packages/core/` — OTEL Telemetry Resource + Models-Dev User-Agent + Installation Identity (INDIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/core/src/observability/otlp.ts`

- `resource()` (line 36-47) returns OTEL resource attributes:
  - `"opencode.client": Flag.OPENCODE_CLIENT` — **baked into every OTLP log/span** — values: `"cli"`, `"desktop"`, `"app"`, `"acp"`
  - `"deployment.environment.name": InstallationChannel`
  - `"opencode.run": runID`, `"service.instance.id": runID`
  - Plus `serviceName: "opencode"`, `serviceVersion: InstallationVersion`

**File:** `/home/me/Documents/projects/opencode/opencode/packages/core/src/models-dev.ts`

- **`const USER_AGENT = \`opencode/${InstallationChannel}/${InstallationVersion}/${Flag.OPENCODE_CLIENT}\``** (line 23)
  - Sent as `User-Agent` header to `https://models.opencode.ai/api.json` (line 177)
  - Format: e.g. `opencode/stable/1.2.3/cli` — full identification of channel, version, client type
  - Source: `Flag.OPENCODE_CLIENT` from env var `OPENCODE_CLIENT` (default `"cli"`)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/core/src/flag/flag.ts`

- `OPENCODE_CLIENT` env var read at line 75-76, default `"cli"`

**File:** `/home/me/Documents/projects/opencode/opencode/packages/core/src/installation/version.ts`

- `InstallationVersion` / `InstallationChannel` — baked at compile time via `OPENCODE_VERSION` / `OPENCODE_CHANNEL` environment variables
- `InstallationInfo = { version, latest }` — carries the latest release version for update checking

**File:** `/home/me/Documents/projects/opencode/opencode/packages/core/src/config.ts`

- Line 58: Username `"used for telemetry identity"` — username field is explicitly for telemetry

### 6. `packages/opencode/` — All Client Behavioral Signatures

#### 6a. Zen Gateway Headers (INDIRECT — spoofable, sent only for opencode/cloudflare providers)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/session/llm/request.ts`

- **`const USER_AGENT = \`opencode/${InstallationVersion}\``** (line 18)
- For opencode/cloudflare providers (`providerID.startsWith("opencode")`, lines 187-204):
  - `x-opencode-project` (project.id) — identifies the workspace
  - `x-opencode-session` (sessionID) — identifies the session
  - `x-opencode-request` (`input.flags.client`) — the client name/ID
  - `x-opencode-client` (`input.flags.client`) — the client type
  - `User-Agent: USER_AGENT` = `opencode/${InstallationVersion}`
- For non-opencode providers: only `x-session-affinity`, `X-Session-Id`
- **These headers are unauthenticated/spoofable — they are behavioral telemetry, not hard gate.**

#### 6b. Client Type Runtime Flags (BEHAVIORAL — determines which features load)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/effect/runtime-flags.ts`

- **`client: Config.string("OPENCODE_CLIENT").pipe(Config.withDefault("cli"))`** (line 56)
- Controls: tool registry gates, auto-share behavior, embedded web UI, question tool

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/cli/cmd/acp.ts`

- Line 23: `process.env.OPENCODE_CLIENT = "acp"` — ACP sets client type

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/tool/registry.ts`

- Line 207: `["app", "cli", "desktop"].includes(flags.client)` — question tool only enabled for these client types; third-party ACP clients get different tool set

**File:** `/home/me/Documents/projects/opencode/opencode/packages/desktop/src/main/wsl/sidecar.ts`

- Line 34: `"export OPENCODE_CLIENT=desktop"` — desktop app identifies itself to sidecar

#### 6c. Provider HTTP-Referer Header (INDIRECT — provider-level identifier)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/provider/provider.ts`

- Lines 472, 483, 493, 504, 609, 899: `"HTTP-Referer": "https://opencode.ai/"` — set on requests to certain providers (Hugging Face Inference, OpenRouter-style); identifies official client to third-party AI providers.

#### 6d. Zen "public" Anonymous API Key (INDIRECT — fallback for unauthenticated opencode.ai)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/provider/provider.ts`

- Line 205: `options: ok ? {} : { apiKey: "public" }` — when user has no Zen API key, falls back to `"public"` as the key

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/app/src/routes/zen/v1/models.ts`

- Lines 15-16: `if (apiKey && apiKey !== "public")` — `"public"` key triggers anonymous/free-tier access to Zen

#### 6e. Share Mechanism to opencode.ai (DIRECT — official only)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/share/share-next.ts`

- Lines 206-222: The `request()` function builds share API requests:
  - **No account → unauthenticated legacy API at `https://opncd.ai`** — accepts shares without auth from official clients only (no `x-opencode-*` headers needed — the share endpoint itself is the identification)
  - **With account → `account.url` + Bearer token + `x-org-id` header** — authenticated
  - Legacy API: `/api/share` endpoints
  - Console API: `/api/shares` endpoints
- Line 23: `OPENCODE_DISABLE_SHARE` env var disables share uploads

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/cli/cmd/import.ts`

- Line 27: Share URL pattern `https://opncd.ai/share/abc123`

#### 6f. Version Check to opencode.ai (INDIRECT — informational)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/installation/index.ts`

- Line 147: `https://opencode.ai/install` — fetches latest version info
- `getReleaseType()` — semver comparison, determines patch/minor/major updates

#### 6g. Hardcoded OAuth Dummy Key (BEHAVIORAL)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/auth/index.ts`

- Line 8: `OAUTH_DUMMY_KEY = "opencode-oauth-dummy-key"` — OAuth placeholder key

#### 6h. Server Health Endpoint — Server Self-Identification (DIRECT — server side)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/server/routes/instance/httpapi/groups/global.ts`

- Line 79: `/global/health` returns `{ healthy: true, version: InstallationVersion }` — the app probes this to detect an OpenCode server
- The app calls `/api/health` or `/global/health` to determine server version (v1 vs v2 protocol)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/app/src/utils/server-protocol.ts`

- `detectServerProtocol()` — probes `/global/health` then `/api/health`, returns `"v1"` or `"v2"` — protocol identification

#### 6i. Account Client ID for Device Auth (DIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/account/account.ts`

- Line 137: `const clientId = "opencode-cli"` — hardcoded OAuth device flow client ID
- Used in token refresh (line 226), device auth polling (line 421), and login (line 392)

#### 6j. HTTP-Referer on Installation Check (INDIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/installation/index.ts`

- Line 147: Fetches from `https://opencode.ai/install` — standard user agent, but the URL itself identifies the client to opencode.ai servers

#### 6k. Config Schema Validation Points (INDIRECT)

- `https://opencode.ai/config.json` — schema URL baked into `opencode.json` (lines 246-283 in config.ts, line 397 in tui-migrate)
- `https://opencode.ai/tui.json` — TUI config schema

### 7. `packages/sdk/js/` — Custom Headers (INDIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/sdk/js/src/client.ts`

- `x-opencode-directory` header — sent on requests, rewritten to `directory` query param for GET/HEAD; deleted from outgoing request

**File:** `/home/me/Documents/projects/opencode/opencode/packages/sdk/js/src/v2/client.ts`

- `x-opencode-directory` and `x-opencode-workspace` headers — rewritten to query params (`directory`, `workspace` for v2 paths; `location[directory]`, `location[workspace]` for `/api/` paths); deleted after rewrite
- These are SDK-level identification headers that distinguish official SDK callers

### 8. `packages/console/function/` — OAuth Client Allowlist (DIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/function/src/auth.ts`

- `/authorize` route rejects with `"Unauthorized client"` HTTP 400 (lines 121-123) — blocks non-approved `client_id` values

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/function/src/auth-redirect.ts`

- **`isAllowedAuthorizationRedirect`**: only `clientID === "app"` is allowed; redirect must be `localhost`/`127.0.0.1` (http/https) or `https://opencode.ai` / `*.opencode.ai` (lines 3-44)
- This is a hard server-side gate — third-party clients are blocked at the OAuth level

### 9. `packages/console/app/` — Zen Backend Consumption (INDIRECT — behavioral telemetry)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/app/src/routes/zen/util/handler.ts`

- Lines 124-127: Reads `x-opencode-session`, `x-opencode-request`, `x-opencode-client`, `x-opencode-project`
- Lines 261-264: Deletes headers before forwarding to upstream provider
- Usage: metrics, sticky provider selection (last 4 chars of session ID), `$client/$session/$request/$project/$workspace` header modifiers for usage DB tracking
- **Authentication is via Zen API key (KeyTable), NOT header validation** — headers are purely telemetry/behavioral, spoofable

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/app/src/lib/inference-proxy.ts`

- Lines 84-85: Reads `x-opencode-request-id`/`x-opencode-request`, sets `x-opencode-request-id` on forwarded request
- Path map for all zen routes → upstream providers

**File:** `/home/me/Documents/projects/opencode/opencode/packages/console/function/src/log-processor.ts`

- Zen paths (`/zen/v1/*`, `/zen/go/*`) routed to AI log processing — downstream uses session/client/request telemetry for analytics

### 10. Root / Build Configs — User-Agent Strings (INDIRECT)

**File:** `/home/me/Documents/projects/opencode/opencode/packages/cli/script/build.ts`

- Line 12: Binary name is `lildax` (internal)
- Line 81: `--user-agent=lildax/${Script.version}` — baked into CLI binary

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/script/build.ts`

- Lines 194-199: Bakes `OPENCODE_VERSION`, `OPENCODE_CHANNEL`, `OPENCODE_LIBC` into the binary at compile time

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/tool/webfetch.ts`

- Line 70: `"User-Agent": "opencode"` — sent on web fetch tool requests
- Line 88: Same user-agent for web search

**File:** `/home/me/Documents/projects/opencode/opencode/packages/opencode/src/tool/websearch.ts`

- Line 55: `User-Agent: opencode/${InstallationVersion}` — sent on web search tool requests

### 11. `packages/app/` (Desktop/Web UI) — Server Connection Layer

**File:** `/home/me/Documents/projects/opencode/opencode/packages/app/src/utils/server.ts`

- `authTokenFromCredentials()` — base64 encodes `username:password` for Basic auth
- `createSdkForServer()` / `createApiForServer()` — creates SDK/API clients with Basic auth headers
- No custom client identification header sent by the web/desktop app to the opencode server — relies solely on Basic auth

**File:** `/home/me/Documents/projects/opencode/opencode/packages/app/src/utils/server-protocol.ts`

- `detectServerProtocol()` — probes health endpoints to determine server version; purely informational

**File:** `/home/me/Documents/projects/opencode/opencode/packages/app/src/utils/session-route.ts`

- `requireServerKey()` (line 14-17) — base64 encode/decode round-trip validation; fails with `"Invalid server route"` if tampered — routes the app to specific servers

### 12. `packages/opencode/src/server/routes/instance/httpapi/middleware/workspace-routing.ts`

- `WorkspaceRoutingQueryFields = { directory, workspace }` — query params used for routing requests to remote workspace instances; not a hard client gate

---

## Summary Classification

| Finding | Mechanism | Type | Spoofable? |
|---------|-----------|------|------------|
| CORS origin allowlist (`opencode.ai` regex) | Server blocks unknown origins | **Direct** | No (server-side enforcement) |
| PTY ticket + `x-opencode-ticket` header | Single-use 60s ticket, forces preflight | **Direct** | No (server validates) |
| Basic auth (OPENCODE_SERVER_PASSWORD) | Server password gate | **Direct** | No |
| OAuth `client_id` allowlist (console) | Only `"app"` allowed on `/authorize` | **Direct** | No (server-side) |
| Account device auth `clientId = "opencode-cli"` | OAuth device flow identification | **Direct** | No (OAuth server) |
| Zen `x-opencode-*` headers | Telemetry to zen gateway | **Indirect** | Yes (unauthenticated) |
| `User-Agent: opencode/${version}` | Provider identification | **Indirect** | Yes (header spoofable) |
| `User-Agent: opencode/${channel}/${version}/${client}` (models-dev) | Full identification to opencode.ai | **Indirect** | Yes |
| `HTTP-Referer: https://opencode.ai/` | Provider-level referral | **Indirect** | Yes |
| `OPENCODE_CLIENT` env → `opencode.client` OTEL attribute | Telemetry resource attribute | **Indirect** | Yes |
| Share API to `https://opncd.ai` (unauth) | Legacy share upload | **Indirect** | Partially (unauthenticated path exists) |
| SDK `x-opencode-directory`/`x-opencode-workspace` headers | SDK-level identification | **Indirect** | Yes (spoofable) |
| `apiKey: "public"` fallback to Zen | Anonymous access path | **Indirect** | Yes |
| Version check to `opencode.ai/install` | Update check, informational | **Indirect** | Yes |
