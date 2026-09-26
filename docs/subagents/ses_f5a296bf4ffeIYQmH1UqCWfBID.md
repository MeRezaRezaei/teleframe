# Subagent report `ses_f5a296bf4ffeIYQmH1UqCWfBID`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Kimi JS capability inventory (@general subagent)
- started: 2026-09-15T16:11:38Z
- messages: 51
- tokens in/out/reasoning: 269404/31605/0

---

Deliverable written. 5-line completion summary:

1. **Bundles analyzed:** 99 JS bundles (~12MB) from www.kimi.com; decoded all 152 embedded protobuf descriptors → recovered 411 RPC methods across ~45 services.
2. **API host + key RPCs:** `https://notilo.kimi.com` under `/apiv2` (Connect/protobuf). Core: `kimi.gateway.chat.v1.ChatService.{Chat, ContinueChat, SubscribeMessageStream}`, `ConfigService.GetAvailableModels`; auth via `AuthService.RefreshToken`; files via `POST /apiv2-files/file/upload`; search via `search.v2.SearchService` + `Tool.Search{force}`.
3. **Capability count:** 7 report sections + 12 suggested ui2api capabilities; distinct product surfaces counted: chat/think (models,k3,reasoning,context), web search, deep research, files(PPT/Excel/PDF), threads/share, slides, voice/TTS, memory vault, artifacts, skills, plugins, MCP, swarm, claw coding agent, projects, scheduled tasks, goals, IM, remote control, membership/B2B.
4. **Top 5 capability ids:** `chat_core`, `web_search`, `deep_research`, `thread_management`, `file_upload`.
5. **Blockers:** none (no bot wall on plain curl; raw endpoints unverified per constraints). Auth facts: localStorage `access_token`/`refresh_token`/`msh_user_id`, Bearer header + `x-msh-shield-data` TrustDecision blackbox + VolcanoEngine WebID headers; quota errors `QUOTA_EXCEEDED_WINDOW_5H/7D`.
