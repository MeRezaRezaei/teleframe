# Subagent report `ses_f40c29cb0ffelxTxCnnltCatmE`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f42048478ffePNLKQuqPqMNwNd`
- title: Live-verify aparat selectors (@general subagent)
- started: 2026-09-20T14:34:26Z
- messages: 49
- tokens in/out/reasoning: 39345/23702/0

---

**VERDICT: all 3 capabilities LIVE-VERIFIED** (attached real Chrome 152 via `launchBrowser()` + CDP :9222; own tab only; no walls, no blocks, 3+ round-trips each).

- **araprat_search** — input is `input[name="search"]` (NOT `sarch-input`); `/search/<q>` grid `a[href*='/v/']` (each video double-anchored: thumbnail `img.alt`=duration + title anchor → dedupe by id, strip `?discovery/?refererRef`). Typing+Enter verified live.
- **araprat_trending** — homepage→`/home`, 52 `a[href*='/v/']`; cards are hashed styled-components (`thumb-wrapper`/`poster`) — `/v/` anchor is the stable selector.
- **araprat_video_detail** — title `h1`, description `div.description`, related `a[href*='/v/']`. **og:/twitter: metas are DEAD on this SPA** (only `og:site_name` site-wide).

Proof: search 'موزیک' → 60 `/v/` anchors (E2E ok:true, 30 deduped); trending 52→26 ok:true; `/v/mindkye` h1+desc+related ok:true. Hydration gate: `waitForSelector(a[href*='/v/'])`, h1 lands ~3.5s before desc/related — settle wait added.

Files changed (only owned ones): `src/capabilities/araprat.ts` (real implementations), `capabilities/araprat/{manifest.json,profile.json,CAPABILITIES.md,recipes/*.json}` (verified-2026-09-20). `tsc --noEmit` exit 0; `validate-registry.mjs capabilities/araprat` OK; all JSON parses; probes deleted; nothing committed.
