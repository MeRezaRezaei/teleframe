# Subagent report `ses_f5a299ed9ffeUVASxugWhk3LSi`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Google AI search capability inventory (@general subagent)
- started: 2026-09-15T16:11:25Z
- messages: 58
- tokens in/out/reasoning: 73014/30078/0

---

Deliverable written to `/tmp/opencode/capabilities/google-ai-search.md`. 5-line summary:

1. **Surfaces verified** — google.com/search: every `udm` variant (1,2,3,4,5,14,15,18,21,44,50) returns the ~92KB `emsg=SG_REL` JS-wall shell (no SSR data; `udm` server-validated, 26/99 dropped); gemini.google.com/app: full 840KB shell (200); `_/BardChatUi/data/batchexecute`: reachable, anonymous calls 400 with `af.httprm`; key win: `boq-bard-web` bundles download **unauthenticated** from `gemini.gstatic.com/_/mss/boq-bard-web/_/js/` (115KB + 2.9MB analyzed).
2. **URL patterns** — AI Mode = `/search?q=…&udm=14` (SSR AI answer in `AF_initDataCallback`, no separate RPC); Gemini chat = `batchexecute` + `assistant.lamda.BardFrontendService/StreamGenerate` (tag `RxAFq`), search toggle via `UpdateToolPermission`/`GetAllToolConsentData`/`GetMentionableTools`, StreamGenerate field 2 = `tools`.
3. **Auth notes** — anonymous is reachable everywhere but inert (JS-wall or 400); real renders require user's NID/SID/`__Secure-3PSID` cookies + JS execution; no consent wall from this DE IP.
4. **Recommended first capability** — `google_ai_mode_search`: one logged-in `udm=14` page load parsed to `{answer, citations}[]`; no custom endpoint, maximal legitimacy.
5. **Open questions for live-browser test** — exact `AF_initDataCallback` key shape for the udm=14 block, AI Mode streaming-enrollment degradation, actual tool id string (e.g. `google_search`) in the live proto, authenticated `batchexecute` session-token flow, and whether AI Mode persists threads across `sei`.
