# Subagent report `ses_f561a19caffe2BPlIdBSHEPxQU`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Kimi+hunyuan recipe closure (@general subagent)
- started: 2026-09-16T11:06:51Z
- messages: 20
- tokens in/out/reasoning: 45451/20479/0

---

Done. Summary:

## Files created
- `capabilities/kimi/recipes/kimi_file_upload.json` — wire-first, mirrors `kimi_list_conversations.json` shape
- `capabilities/kimi/recipes/kimi_long_context.json`
- `capabilities/hunyuan/recipes/hunyuan_list_conversations.json`
- `capabilities/hunyuan/recipes/hunyuan_voice_mode.json` — `scriptable: false`, no `steps` (zero warnings)
- `capabilities/hunyuan/CAPABILITIES.md` — self-contained digest (21 lines), cross-references the legacy inventory

## Files edited
- `capabilities/kimi/manifest.json` — `recipe: null` → `recipes/kimi_file_upload.json` / `recipes/kimi_long_context.json` (+ notes de-staled)
- `capabilities/hunyuan/manifest.json` — added `recipe:` pointers for `hunyuan_list_conversations` / `hunyuan_voice_mode` (venice-style explicit fields)

## Validator verdict
- Before: **71/71 pass**, 4 recipe-gap warnings (`kimi_file_upload`, `kimi_long_context`: `recipe:null`; `hunyuan_list_conversations`, `hunyuan_voice_mode`: no recipe).
- After: **78/78 pass, 0 fail** — the 4 recipe-gap warnings are **gone**. The remaining hunyuan/kimi warnings are only the check-F "non-canonical step action" class, the same documented-variant warnings the repo's own canonical examples emit (gemini_list_conversations `rpc`/`fallback`, venice `api`/`poll`, pre-existing hunyuan_document_qa etc.) — i.e. the tolerated class. `hunyuan_voice_mode` emits no warning at all. The 71→78 count is `capabilities/chatgpt/` — an untracked package created concurrently (mtime 13:13, not by me, left untouched per constraints); stash-test confirmed the pre-existing baseline was exactly 71.

## Wire facts: grounded vs flagged
- **Grounded (bundle inventory):** Kimi `POST /apiv2-files/file/upload` (multipart formData, responseType `text`, returns file id), `x-msh-shield-data` optional TrustDecision header, `GetFileParseProgress`/`ListChatFiles`, parse-error reasons; `ChatRequestOptions.context_length` (`kimi.common.v1.ContextLength`) + `selectContextLength` state key; Hunyuan `GET /api/convs` + `/api/user/agent/conversation/list`, `hy_user`/`hy_token` cookie auth + `X-ID`/`X-Token`; voice surface `voice_recorder` chunks + `GET /api/generate/voice_tmpkey`.
- **Flagged unverified-live:** exact multipart field name & response envelope (kimi), ContextLength enum codes + toggle DOM (kimi long-context), `/api/convs` response shape (hunyuan), mic trigger DOM & temp-key payload (hunyuan voice).
- **Not fabricated:** the brief's claim of `kimi.common.workspace.v1`/`kimi.vision` in the inventory is **not present** in the repo docs — long-context grounds only on `ContextLength`/`selectContextLength`; noted in the recipe's `known` field rather than invented.

## JSON validation
All 6 touched JSON files passed `node -e "JSON.parse(...)"`.
