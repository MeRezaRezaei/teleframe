# Subagent report `ses_f265858eaffegYRgUZG0YZEo0k`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659547affelm4lDqA0Fyi7VO`
- title: Measure capabilities docs vs manifests (@general subagent)
- started: 2026-09-25T17:40:38Z
- messages: 19
- tokens in/out/reasoning: 32912/5504/3798

---

## PACKAGE INVENTORY (34 dirs, measured)

| file | present | missing |
|---|---|---|
`manifest.json` | 33 | `hunyuan-yuanbao`
`profile.json` | 33 | `hunyuan-yuanbao`
`session.lock.json` | 33 | `hunyuan-yuanbao`
`recipes/` | 33 | `hunyuan-yuanbao`
`CAPABILITIES.md` | **34** | —
`metadata.json` | 10 | 24 (adapta…venice)

`capabilities/hunyuan-yuanbao/` is a **doc-only dir — CAPABILITIES.md and nothing else.**

## MANIFEST ↔ DISPATCH: zero drift, 33/33
All 33 runners' `case "<id>"` labels exactly equal their manifest ids. GOAL 79's gate only covers **14** (kimi hunyuan venice deepseek tencent-aistudio claude chatgpt gemini huggingchat copilot youtube araprat gmail duckduckgo). **19 ungated**: adapta blackbox chatglm codex conol copilot-m365 doubao google-ai-search grok inner-ai manus notion perplexity poe t3chat tinycms v0 xiaomimimo zenmux — in sync today only because I measured it; no test asserts it.

## CAPABILITY DRIFT (8 sites, 33 prose-only ids, 9 shipped-but-undocumented)
- `gemini/CAPABILITIES.md:219` "Suggested capability list" names 14 ids that **do not exist** in manifest or runner (`gemini_chat_stream@222`, `gemini_deep_research@228`, `gemini_memory@233`, `gemini_daily_brief@236`…), while **4 shipped caps are never named**: `gemini_chat`, `gemini_list_conversations`, `gemini_model_list`, **`gemini_file_upload`** (GOAL 53, wired 2026-09-25 — exists only in README:98).
- `copilot/CAPABILITIES.md:74` — 6 prose-only (`copilot_chat_stream@77`, `copilot_voice_talk@84`, `copilot_share@85`…); shipped `copilot_chat` never named.
- `claude/CAPABILITIES.md:102` — 3 prose-only (`claude_queued_send@105`, `claude_task_control@111`, `claude_tool_approval@113`); shipped `claude_list_conversations`, `claude_artifacts` undocumented.
- `t3chat:50,51,53,54`; `perplexity:38`(×3); `duckduckgo:184` (`duckduckgo_image_generate`); `huggingchat:179`; `venice:44` — shipped `venice_list_conversations`/`venice_model_list` undocumented.
- No suggested-list at all yet manifest-declares caps: `codex` (8 ids, 0 named), `doubao` (12 ids, ~0 named), `conol`, `adapta`, `tinycms`, `google-ai-search`.

## STATUS OVERSTATEMENT
1. `capabilities/README.md:62` — copilot "Composer selectors `#userInput` no longer resolve" **contradicts** `README.md:108` same file — "composer grounded `<textarea id="userInput">`".
2. `README.md:100` — row id `hunyuan-yuanbao` = "✅ inventory + package + runner" + `capabilities/hunyuan-yuanbao` — that dir has **no manifest/profile/lock/recipes**; GOAL 6 record (.brain/verbatim-goals.md:71 item 5) = "HONEST FAIL LIVE … no session ANYWHERE".
3. `README.md:97` — google-ai-search "✅ implemented … session snapshot pending first capture"; record: BLOCKED portal-v20 app-bound, capture-as-written **impossible** without user sign-in. (README:146 hedges; the row does not.)
4. `README.md:167-169` — "9 runners … 10 runners, 20/20"; actual 14.
Honest (no overstatement found): youtube posting/transcript, tencent blocked caps, zenmux/xiaomimimo dormant, poe/grok/perplexity/t3chat/blackbox/adapta, google-ai-search CAPABILITIES.md:3-8 (portal v20 note present), youtube CAPABILITIES.md (5 app-bound hits).

## PINNING
- `test/validate-packages.test.ts:184-197` — the **only** reader of `CAPABILITIES.md`, and only asserts *exists + non-empty*; absence is a tolerated `t.diagnostic` warn.
- `capabilities/README.md`: **0 tests** (`rg -c 'capabilities/README' test/` = 0). Pure prose.
- `test/capability-dispatch.test.ts` (14/33), `test/function-api-ui-closure.test.ts` (manifest↔route↔registry), `test/restriction-markers.test.ts` (profiles) — none read any `.md`.
- `test/function-doc-truth.test.ts` pins only `docs/function-api-ui-map.md` census numbers.
- `rg -ln 'CAPABILITIES.md|capabilities/README' test/ src/ scripts/` = 19 files, but only **1** is a test, only on the filename.

## UNMEASURED
Runtime truth (no browser, per instructions): whether any prose-only id is a *rename* of a shipped cap vs a genuinely unimplemented wish (`gemini_chat_stream` vs `gemini_chat` is ambiguous). `metadata.json` `.verified` fields for the 10 present — not compared. `hunyuan-yuanbao/CAPABILITIES.md` content claims (a doc with no package). Whether README:62 vs :108 is stale-in-which-direction requires the 2026-09-21 live probe log, which I did not read.
