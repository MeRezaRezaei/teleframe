# Subagent report `ses_f571985b6ffet4fbp5NGdeuT4B`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Implement kimi+hunyuan runners (@general subagent)
- started: 2026-09-16T06:27:52Z
- messages: 18
- tokens in/out/reasoning: 120876/15386/0

---

All done. Summary:

## Files changed
- **`src/capabilities/kimi.ts`** (new) — `KimiCapabilities`
- **`src/capabilities/hunyuan.ts`** (new) — `HunyuanCapabilities`
- **`src/prompt/http.ts`** — added `POST /capability/kimi` + `POST /capability/hunyuan` (mirror the gemini handler: `pool.sharedBrowser()`, `caps.run()`, 200/502 split, `caps.close()` in `finally`)
- **`src/profile/profile.ts`** — added `kimi` and `hunyuan` to `BUILTIN_PROFILES` (selectors copied verbatim from the packaged JSONs; `PROFILE_IDS` derives automatically). git status confirms only those 4 files plus the pre-existing grok/perplexity/poe changes from another agent — gemini files untouched.

## Capability surface
**Kimi** (`kimi.ts`):
- `kimi_chat` — ChatDriver UI path → `{answer, chunkCount, doneReason, url, title}`
- `kimi_list_conversations` — DOM **first** (`a[href^='/chat/']`, nav routes like `/chat/history` excluded, `via: "dom.sidebar"`), rpcNote stating `ChatService.ListChats` over Connect protobuf (notilo.kimi.com/apiv2, Bearer access_token + x-msh-shield-data) is future work pending wire capture
- `kimi_model_list` — best-effort DOM picker read; returns honest `ok:false` ("not straightforward, selectors unverified") when nothing picker-like renders
- `kimi_chat_direct` — **not built**; header comment explains why (Connect/protobuf untested — encoding frames without replaying the UI's payloads would be fabrication)

**Hunyuan** (`hunyuan.ts`):
- `hunyuan_chat` — ChatDriver UI path (Quill composer → `/api/chat/` SSE)
- `hunyuan_list_conversations` — DOM sidebar fallback with rpcNote naming the real `/api/convs` + `/api/user/agent/conversation/*` wire APIs
- Every result (including errors) carries a `stealth` note: **headed/real-profile only, `X-webdriver` flag, hy_user/hy_token cookie session, no synthetic fetch layer**

## Profile resolution
Registry **first**: `idFrom("kimi"/"hunyuan", profilesById)` — succeeds now they're built-in (or when handed in via `--site`). If it throws (server starts with an explicit allow-list excluding them), fallback loads the packaged JSON via existing `resolveProfile("capabilities/kimi/profile.json")` / `"capabilities/hunyuan/profile.json"`.

## Gate
`npx tsc --noEmit` → exit **0**. No live browser/daemon/commit per constraints.
