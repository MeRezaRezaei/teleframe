# Subagent report `ses_f5a29dfa3ffeA90TWE7G226uYI`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Gemini JS capability inventory (@general subagent)
- started: 2026-09-15T16:11:08Z
- messages: 125
- tokens in/out/reasoning: 248486/49762/0

---

Findings written to `/tmp/opencode/capabilities/gemini.md` (pure curl + ripgrep static analysis, nothing executed).

**Completion summary** (5 lines):
- **Bundles analyzed:** 4 — shell HTML (840KB, `WIZ_global_data`) + bootstrap `main.js` + app core `mod_bYMqif.js` (902KB) + shell/features `mod_LQaXg.js` (2.9MB), resolved via the bootstrap's module ids `bYMqif`/`LQaXg`.
- **Top-level capability count found:** 15 (search/GLIC, model/mode, image gen, video/music/likeness, deep research, uploads, skills/MCP, Gems, canvas/artifacts, conversation mgmt, Your Day scheduling, sharing, personalization/health/merchant, Workspace projects, PLUS session/auth + stealth).
- **Biggest surprise:** the entire capability surface is now one protobuf-over-`batchexecute` RPC catalog — 109 explicit `/BardFrontendService.*` descriptors (e.g. `StreamGenerate`, `CreateRemySchedule`, `ListBots`) replace the old named f.req strings; plus a separate gRPC-web agent control plane (`waa-pa.clients6.google.com/$rpc/google.internal.waa.v1.Waa`).
- **Top 5 capability ids to implement first:** `gemini_chat_stream`, `gemini_search_toggle`, `gemini_conversation_crud`, `gemini_model_picker`, `gemini_upload_attach`.
- **Notable detail for ui2api:** the send/upload paths carry a stable `X-Client-Pctx=CgcSBWjK7pYx` + `Push-ID` feed and require `f.sid`/`_reqid`; feature flags are server-driven numeric experiment ids — no client-side enable.
