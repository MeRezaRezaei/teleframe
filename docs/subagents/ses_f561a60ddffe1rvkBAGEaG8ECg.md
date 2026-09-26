# Subagent report `ses_f561a60ddffe1rvkBAGEaG8ECg`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: HuggingChat package analysis (@general subagent)
- started: 2026-09-16T11:06:33Z
- messages: 78
- tokens in/out/reasoning: 201360/39853/0

---

## Files created (all under `capabilities/huggingchat/` only)
- `CAPABILITIES.md` — full wire pinned (deep-dive site, ~10 sections)
- `manifest.json` — 5 capabilities, transport + auth sections
- `profile.json` — builtin selectors copied verbatim, flagged unverified, + grounded v0.20 selectors
- `recipes/huggingchat_chat.json` — gemini_chat schema + `wire`/`wireVerified` grounded notes
- `session.lock.json` — kimi-shape, `awaiting-capture`

## Findings — full chat wire pinned statically (not Next.js: it's SvelteKit v0.20.0, base `/chat`, commit `5f34e1f`)
- **Create**: `POST /chat/conversation` `{model,preprompt,mlAssistant}` → `{conversationId}`
- **Send**: `POST /chat/conversation/{id}` multipart (`files=<mime;name>`, `data=<JSON {inputs,id,is_retry,is_continue,generationId,selectedMcpServerNames,selectedMcpServers,timezone}>`) → **NDJSON** stream (not SSE for send): one JSON event per line via `TextDecoderStream`. Events: `status(started|error|finished|keepAlive)`, `stream{token}`, `finalAnswer{text,interrupted}`, `title`, `tool`, `file{sha,mime,name}`, `reasoning`, `routerMetadata{route,model}`, `elicitation`, `plan{steps}`, `budget{totalMicroUsd,…}`, `turnState{serverNow}`
- **Resume**: `GET /chat/conversation/{id}/stream?messageId=&fromSeq=` via EventSource (`update`/`end` events)
- **Stop**: `POST /chat/conversation/{id}/stop-generating`; **Share**: `POST /chat/conversation/{id}/share` → `/chat/r/{shareId}`
- **Management**: `/chat/api/v2/{conversations(?p=), conversations/{id}, conversations/{id}/message/{messageId}, conversations/import-share, models, models/{id}, models/old, user, user/settings, feature-flags, public-config, export, spaces/deploy}` + `GET /chat/api/mcp/servers` (Exa + HF) + `POST /chat/settings` (debounced upsert)
- **Live payloads**: 140 models + `omni` router default; feature-flags (`enableAssistants:false` server-side); settings shape; anonymous user (`null`)
- **Auth**: cookie same-origin, no bearer/CSRF in client at all; anonymous works.

## Could not verify (statically unverifiable)
- Exact cookie names (`hf-chat` family) — server-set, absent from client bundles → mark for first live capture
- `textarea[placeholder*='Ask']`, `.ChatInput`, `.message.overflow-y-auto`, `[data-testid="message"]` — the builtin selectors; none exist in v0.20 bundles (grounded replacements provided: `textarea[role="combobox"]`, `[aria-label="Conversation messages"]`, `button[name="submit"][aria-label="Send message"]`)
- New Chat button aria-label, per-conversation rename/share UI (endpoints proven from the API factory; UI handlers in a sidebar chunk not pulled)

## JSON validation
All 4 JSON files pass `node -e JSON.parse`. No browser launched, no daemon, no commit; debug downloads confined to `/tmp/opencode/`. Pre-existing dirty files (chatgpt/copilot/hunyuan/kimi/test) were left untouched.
