# Subagent report `ses_f595f5c1effeJ74ygTP1y71Vil`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Refine hunyuan package from inventory (@general subagent)
- started: 2026-09-15T19:52:20Z
- messages: 12
- tokens in/out/reasoning: 19396/10752/0

---

Done. Scope confirmed — only `capabilities/hunyuan/` touched (kimi/claude/etc. changes pre-exist from another process; no commit made, `session.lock.json` untouched at `awaiting-capture`).

**Files changed**
1. `capabilities/hunyuan/profile.json`
2. `capabilities/hunyuan/manifest.json`
3. `capabilities/hunyuan/recipes/hunyuan_chat.json`
4. `capabilities/hunyuan/recipes/hunyuan_document_qa.json`
5. `capabilities/hunyuan/recipes/hunyuan_deep_search.json` (new)

**Inventory-grounding per change**
- **profile.json**: composers grounded in the Quill composer (`quillFocusHold` bundle term → `.ql-editor` first), placeholder/textarea fallbacks kept; loginHint now carries the anti-bot warning (headed-only, `--login`, hy_user/hy_token cookies, `X-webdriver:1` + Turing.js/QIMEI); note explains answers render per `content[].type` so no DOM class is known yet — everything stays flagged UNVERIFIED.
- **manifest.json**: new `transport` section (single SSE-over-XHR `POST /api/chat/`, `event:message/data:<json>` chunk shape, `content[].type` modality list, stream-id headers `x-traceid`/`x-answer-msgid`/`x-query-msgid`, auth-cookie mechanism `hy_user`/`hy_token` + `X-ID`/`X-Token`, anti-bot, model selection via `/api/models` + `modelId=` + fast/deep-think, explicit `toVerify`); per-capability hints grounded in `/api` surface (`/api/convs`, `genUploadInfo→COS→fileParse`, `/api/inputguide/search/create`, `/api/generate/voice_tmpkey`) with honest to-verify where unexecuted; version bumped to `0.2.0-inventory`.
- **hunyuan_chat.json**: schema identical to gemini_chat; rpc grounded in SSE endpoint shape + chunk types; stealth notes anti-bot posture; composer step cites Quill `.ql-editor`.
- **hunyuan_document_qa.json**: upload step now cites real wire (`/api/resource/genUploadInfo`, COS, `/api/resource/fileParse|asyncFileParse`, `/api/resource/check/status`, `doc_percent` stream, one-doc-per-turn types) — no invented payloads, all from inventory and marked TO BE VERIFIED.
- **hunyuan_deep_search.json** (new): scene `ai_search_pro`/`ai_search_pro_fin`/`ai_search_deepseek`, `/api/inputguide/search/create`, `deep_search` CoT chunks + `searchGuid` cards; UI trigger (inputguard/AI-search entry) explicitly marked candidate-to-verify.

**JSON validation**
```
OK: capabilities/hunyuan/profile.json
OK: capabilities/hunyuan/manifest.json
OK: capabilities/hunyuan/recipes/hunyuan_chat.json
OK: capabilities/hunyuan/recipes/hunyuan_document_qa.json
OK: capabilities/hunyuan/recipes/hunyuan_deep_search.json
```
