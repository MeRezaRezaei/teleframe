# Subagent report `ses_f378dbc2effewKirdmoAjEUBCS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Build functions→API→UI map doc (@general subagent)
- started: 2026-09-22T09:28:46Z
- messages: 15
- tokens in/out/reasoning: 110370/14592/101

---

Written `docs/function-api-ui-map.md` (no code changed).

**Scope mapped:** 32 installed packages / 155 manifest functions, traced across all 3 layers (manifest → runner dispatch → http.ts/openai.ts route → registry.ts `/registry` + `/v1/models`), each with file:line citations + STATUS. Enforced cross-checks read: `test/capability-dispatch.test.ts` (12 runners, manifest↔dispatch gate) and `scripts/validate-registry.mjs`.

**Verified end-to-end (12 sites, 73 functions, 12/12 IN-SYNC):** gemini (4 VERIFIED), kimi (6), deepseek (4), tencent-aistudio (1 verified / 9 scaffold), youtube (1 verified / 1 gated / 5 login-gated), araprat (3 verified / 6 login-gated), + runners hunyuan/venice/claude/chatgpt/copilot/huggingchat (scaffold dispatch).

**Dead / gap branches found:**
1. **82 functions across 20 packages** appear in `/registry` as tools but have **no runner and no `/capability` route** — adapta, blackbox, chatglm, codex, conol, copilot-m365, doubao, duckduckgo, google-ai-search, grok, inner-ai, manus, notion, perplexity, poe, t3chat, tinycms, v0, xiaomimimo, zenmux. Of these, perplexity + google-ai-search are chat-reachable only via `/prompt` (google-ai-search also BLOCKED).
2. **google-ai-search** = the single registry tool with zero dispatch endpoint (id `google_ai_mode_search`).
3. Minor: two stale code comments (deepseek reasoner, youtube scaffold labels) that contradict AGENTS.md/metadata — flagged in §4.4.
4. Login-gated posting surfaces (youtube 6, araprat 6) are dispatch-covered honestly (`ok:false loginGated`), not dead.

No commit made.
