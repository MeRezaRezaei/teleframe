# Subagent report `ses_f55a555a4ffeQqwCuXTOInN21r`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: inner-ai package analysis (@general subagent)
- started: 2026-09-16T13:14:23Z
- messages: 52
- tokens in/out/reasoning: 95349/28933/0

---

Done. All deliverables are under `capabilities/inner-ai/` only — the other untracked files in `git status` pre-existed.

## Deliverables created
- `capabilities/inner-ai/manifest.json`
- `capabilities/inner-ai/profile.json`
- `capabilities/inner-ai/CAPABILITIES.md`
- `capabilities/inner-ai/session.lock.json`
- `capabilities/inner-ai/recipes/inner_ai_chat.json` (schema keys byte-identical to gemini's)

## Domain resolution
- `inner-ai.com` (hyphen, from the provider id) → **200 but a GoDaddy parked lander** (`LANDER_SYSTEM="PW"`, `ap:"parking"`) — a documented dead end. `app.inner-ai.com`/`inner.ai` HTTPS: no service; `inner.ai` HTTP 301s to **www.innerai.com**.
- Real product: **Inner AI** (Brazilian PT-BR multi-model chat). Canonical SPA = `https://app.innerai.com`, API = `https://platformapi.innerai.com/api/`, realtime WS = `wss://chat-api-v3-ws.innerai.com/connection/websocket`, login = `platform.innerai.com/login.html` (#email/#password + socials).

## Findings (not a dead end — a live product)
- **Auth confirms the catalog exactly**: kind=cookie, credential `token + email` → the app's axios interceptor reads cookies `token`,`email`,`deviceId` and injects headers `USER-TOKEN`/`USER-EMAIL`/`DEVICE-ID` on every API call.
- **Chat (v3 agentic)**: `POST /api/v1/chat/messages` `{session_id,message}` → `{turn_id, assistant_message_id}`; streaming via bundled **Centrifuge** WS (tokens from `/api/v1/realtime/tokens`), seq-paginated turn-events REST fallback; legacy SSE v2 on `chatapi.innerai.com/v2/`.
- Full `AgentChatAPI` CRUD/feedback/uploads/artifacts/jurisprudence/workspace inventory recovered (endpoints + payload shapes).
- **Live-verified public endpoint**: `GET /api/v1/ai_models/index_unauthenticated` (bundled `PRIVATE_KEY` literal) → **200 with 27 models** — gpt-5.6 family, claude-4.5/5, gemini-3.x, grok-4.x, deepseek-4, kimi-k3, llama-4, glm-5.3, sabia-4, qwen, o3, funel `inner-ai-assistant`, guest `gemini-2.5-flash`. Bundles: main `index-CNSyHRWx.js` (16.0 MB, fetched in 4 ≤4 MB chunks) + `login.*.js` (1.05 MB).

## Bot-wall outcome
None at the static layer — plain Chrome-UA curl pulled the SPA shell (CloudFront/S3), all bundles, and the public JSON endpoint; `platformapi` only 401s anonymous calls.

## JSON validation
`PASS` on all four JSON files via `node -e` (manifest, profile, session.lock, recipe).

Honesty notes recorded in CAPABILITIES.md: hyphenated `inner-ai.com` = parked; profile selectors all **UNVERIFIED** (hashed CSS-modules SPA); Centrifuge channel names + turn-event schema + cookie-set materialization flagged to-verify on first live capture.
