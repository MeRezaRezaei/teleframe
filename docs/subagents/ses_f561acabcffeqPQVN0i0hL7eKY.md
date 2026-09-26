# Subagent report `ses_f561acabcffeqPQVN0i0hL7eKY`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: ChatGPT package analysis (@general subagent)
- started: 2026-09-16T11:06:06Z
- messages: 41
- tokens in/out/reasoning: 92372/16628/0

---

Package complete and selectors match the builtin profile exactly.

**Files created** — all under `capabilities/chatgpt/`:
- `CAPABILITIES.md` — full inventory with verified vs to-verify split
- `manifest.json` — siteVersion `prod-5b8d5dfe2eea…` (data-build), 7 capabilities, auth from provider-catalog + bundles
- `profile.json` — selectors copied verbatim from `src/profile/profile.ts:96-108`, flagged unverified
- `recipes/chatgpt_chat.json` — schema identical to gemini's recipe
- `session.lock.json` — kimi shape, `status: "awaiting-capture"`

**Findings (static only, no browser):**
- **Transport**: SSE (`text/event-stream`) over same-origin `/backend-api/*`. Send = `POST /backend-api/f/conversation` (this build's literal); resume = `/backend-api/conversation/resume`; events `stream_start`, `status_message`, `conversation_id`, `turn_complete` (answer-chunk delta literal composed dynamically, not plain-string).
- **Endpoints**: conversation CRUD (`/conversation/{id}`, `…/rename`, `…/lock`, `…/stream_status`, `…/async-status`, `…/messages/{mid}/existence`, `message_feedback`, `textdocs`), Estuary upload (`/backend-api/estuary/content`, `…/upload_content_bytes`, azure/aws-direct strategies), `/backend-api/accounts/check/{version}`, `/backend-api/transcribe`, `/api/auth/session`.
- **Models**: literals `gpt-4(-1/-1-mini/-4-5/-4o)`, `o4-mini`, `gpt-5-2`, `gpt-5-3`, `gpt-5-mini`, `gpt-5-thinking`, `gpt-5-t-mini`; request fields `model_slug`, `model_slug_advanced`, `chatreq_token`, `client_tools`, `conversation_mode` (`PrimaryAssistant`/`GizmoInteraction`+`gizmo_id`).
- **Auth**: `Authorization: Bearer <accessToken>` sourced from `/api/auth/session`; refresh via BroadcastChannel `auth-session` (`access-token-refreshed-v1`); cookies `__Secure-oai-is`, `__Secure-oai-employee-device`; catalog kind = cookie.

**Bot wall**: none — direct 200, full 572 KB SSR + 15 bundles, no Cloudflare challenge. `chat.openai.com` is a static placeholder page.

**Could not verify**: SSE delta-event literal, exact session-token cookie/localStorage key (no `__Secure-next-auth.*` in bundles), selectors against live DOM, `web_search`/artifact tool shapes in a real request, `chatreq_token` mandatory boundaries.

**Validation**: all 4 JSON files pass `node -e JSON.parse(...)` (OK each).
