# Subagent report `ses_f561a81bfffe1iYs3SyGC61LKc`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Copilot package analysis (@general subagent)
- started: 2026-09-16T11:06:24Z
- messages: 57
- tokens in/out/reasoning: 112070/29085/0

---

Package created at `capabilities/copilot/`. No browser, no commit, nothing touched outside the package (`/tmp/opencode/` holds debug files).

## Files created
- `CAPABILITIES.md` — bundle-analysis inventory (8 sections, verified/to-verify split)
- `manifest.json` — 5 capabilities, `transport` honestly marked, auth = anonymous temp-session + optional MSAL
- `profile.json` — selectors copied verbatim from the builtin (profile.ts:122-135), flagged `"unverified — confirm on first live capture"`
- `recipes/copilot_chat.json` — schema identical to gemini_chat.json (validated: `capability,flow,output,rpc,sessionLock,site,stealth,steps`)
- `session.lock.json` — kimi shape, `status: "awaiting-capture"`

All 4 JSON files pass `node -e "JSON.parse(...)"`.

## Key findings (static; 4 bundles, ~2.8MB)
- **Transport is WebSocket, not SSE** (SSE never appears): `wss://copilot.microsoft.com/c/api/chat?api-version=2&clientSessionId=…`. Out: `{event:"send", conversationId, content:[…], mode:"chat"|"research"}` + `ping/stop/regenerate/audio/challengeResponse`. In: full event map incl. `startMessage/appendText/replaceText` → `done`, `chainOfThought`, `citation` (Bing grounding), `titleUpdate`, `challenge`.
- **REST** at `/c/api`: `POST /user/sessions/temporary → {sessionKey}` (6h, anonymous), `/conversations[/{id}/history/messages/autosuggest/react/feedback/shares]`, `/attachments/onedrive`.
- **Fraud stack**: Cloudflare Turnstile (`challenge` event, method `cloudflare`) + **hashcash SHA-256 PoW** worker (method `hashcash`/`webworker`) + `copilot` method.
- **Auth**: MSAL (`consumers/organizations`), `accessToken` in WS query + `Authorization` header; anonymous works via temp session key. Provider catalog's `copilot-web: access_token` matches.
- **Modes**: `cs`→Search (Bing), `td`→Think deeper, `st`→Study, `ac`→computerUse; image gen is in-band WS events (`generatingImage→imageGenerated`).
- **Composer DOM confirmed live**: `<textarea id="userInput" placeholder="Message Copilot">` + `data-testid="composer-input"` / `"composer-create-button"`, new-chat `aria-label="New chat"`.

## Bot-wall outcome
**No bot wall.** `copilot.microsoft.com` (38KB SSR) and `copilot.cloud.microsoft` (969KB) both HTTP 200 with full HTML under a Chrome UA. Only the socket handshake may still trip Turnstile — flagged to-verify.

## Could not verify
1. Exact `send` frame envelope for a plain turn (partId/messageId field names — minified zod schema)
2. Whether clean-IP headless actually gets Turnstile/PoW before first `send`
3. Answer-message **DOM selectors** for the current React UI (SSR only shows composer; builtin answer/dismiss selectors don't appear in current bundles) — this is the main live-capture fix
4. Chat-mode request fields on the wire and anonymous REST CRUD header requirements
