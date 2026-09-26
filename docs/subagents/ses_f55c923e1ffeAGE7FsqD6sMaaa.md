# Subagent report `ses_f55c923e1ffeAGE7FsqD6sMaaa`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: ChatGLM package analysis (@general subagent)
- started: 2026-09-16T12:35:17Z
- messages: 40
- tokens in/out/reasoning: 326084/27941/0

---

Done. Package built, all 4 JSON files parse clean.

## Files created (`capabilities/chatglm/`)
- `CAPABILITIES.md` — gold-standard bundle-analysis inventory (kimi format)
- `manifest.json` — 2 hosts (zh `chatglm.cn` + intl `chat.z.ai`), 8 capabilities, dual transport/auth
- `profile.json` — all selectors flagged UNVERIFIED, `loginRequired: true`
- `session.lock.json` — kimi shape, `status: "awaiting-capture"`
- `recipes/chatglm_chat.json` — gemini recipe schema

## Findings (verified — static, no browser)
- **chatglm.cn (zh):** cookie auth `chatglm_token`/`chatglm_refresh_token`/`chatglm_user_id` (SameSite=None/Secure, 30/180d); refresh `POST /chatglm/user-api/user/refresh`; send `POST /chatglm/backend-api/v1/stream_context?__requestid=` (EventSource-style, `isEventSourceaOpen` flag, wire format TBD); `manualstop`, conversation CRUD, model list via `/chatglm/agent-api/operation/detail?tag=available_models`; model literal `glm-4.7`; CogView drawing tools; `App-Name: chatglm` header; Vue/Vuex.
- **chat.z.ai (intl):** Open WebUI-derived; JWT in `localStorage.token` from `GET /api/v1/auths/`; send `POST /api/chat/completions` (SSE `text/event-stream`, OpenAI body `{stream,model,messages,params}`); `GET /api/models`; chats CRUD `/api/v1/chats/*`; `X-FE-Version: prod-fe-1.1.95`; models GLM-4.5/4.6/4.7/5/5.2/5.3-Flash/Pony/Ox Alpha.

## Bot-wall outcome
- **No bot wall** on either host (200s, bundles served normally). No TrustDecision/Cloudflare challenge. Both rely on server-side 401/guest gating.

## Could not verify (listed in CAPABILITIES.md §7)
zh `stream_context` wire format + payload fields; Z.ai SSE chunk shape/`[DONE]` sentinel; Z.ai login POST path (/api/v1/auths/signin unproven); all DOM selectors; full server model lists; `X-Signature` purpose. `z.ai` →301→ `chat.z.ai` confirmed.

## JSON validation
`manifest.json`, `profile.json`, `session.lock.json`, `recipes/chatglm_chat.json` — all `VALID` via `node -e JSON.parse`. Debug artifacts confined to `/tmp/opencode/cg/`. No commit, no daemon, no pkill used. Only `capabilities/chatglm/` touched (other git-status entries pre-existed).
