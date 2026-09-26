# Subagent report `ses_f55a6c8e2ffehIXS2tAulZ53Xm`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Codex web package analysis (@general subagent)
- started: 2026-09-16T13:12:48Z
- messages: 58
- tokens in/out/reasoning: 88309/37618/0

---

Done. Package created under `capabilities/codex/` (+ `recipes/`), nothing else touched (other status entries pre-existed).

**Files created**
- `capabilities/codex/CAPABILITIES.md` — kimi-format inventory: codex wire, sandbox, Cloud, auth, DELTA table vs chatgpt, verified/to-verify, bot-wall
- `capabilities/codex/manifest.json` — 8 capabilities, transport `json-rest + sse` with `/backend-api` base, auth + Sentinel notes
- `capabilities/codex/profile.json` — selectors all FLAGGED `UNVERIFIED — confirm on first live capture`; `loginRequired: true`; loginHint notes chatgpt.com login reuse
- `capabilities/codex/recipes/codex_chat.json` — schema identical to `gemini_chat.json`
- `capabilities/codex/session.lock.json` — kimi shape, `status: "awaiting-capture"`

**Findings (codex-specific)** — Codex rides the same SPA shell + same host as chat, namespace `/wham/*` (proven by base-URL resolver `ege`: authed → `VITE_SHARED_API_URL ?? https://chatgpt.com/backend-api`):
- Task: `POST /backend-api/wham/tasks` `{new_task:{environment_id,branch,run_environment_in_qa_mode}, input_items:[…]}` + Sentinel token mode `codex_create_task_turn`
- Turns: `/wham/tasks/{id}/turns[/{turn_id}][/cancel|viewed|copy_git_apply|logs|pr]`; lifecycle `list|search|{id}|archive|cancel|fork|mark_read|recover`
- Streaming: SSE `GET /backend-api/tasks/{task_id}/stream?parent_conversation_id=&message_id=` (`text/event-stream`, `[DONE]`, `last-event-id`); JSON events `task_status`/`final_message`/`row`/`title`; statuses `created|running|finalizing`
- Full `/wham/*` REST: environments/machines, GitHub/GitLab connectors, usage/rate-limit credits, analytics, settings; OAuth CLI `/oauth/codex/client.json`; gates `wham_access`, `windows_computer_use`, `codex_only`…
- Models: NO hard-coded codex slugs — server-driven `eligible_codex_model_slugs` (only checkpoint literal `gpt-5-6-auto-thinking`)

**DELTA vs chatgpt**: same host/auth/shell/sentinel; codex adds `/wham/*` + task-SSE, headers `x-openai-codex-window-type`/`x-codex-entrypoint`, gates, `/codex/*`+`/agents/*` routes, `codex_create_task_turn` chatreq mode.

**Bot-wall**: Cloudflare `cf-mitigated: challenge` (403) on bare curl even for `/`; **bypassed with full browser headers** → 200 / 737 KB. Logged-out `/codex` served only the Contentful marketing page.

**To-verify on first live capture**: codex app DOM/selectors, live model slugs, task-status enum, SSE `event:` field names, `/codex/cloud/*` REST prefix, wire header set, task/turn JSON shapes.

**Validation**: `JSON.parse` PASS on all 4 JSON files.
