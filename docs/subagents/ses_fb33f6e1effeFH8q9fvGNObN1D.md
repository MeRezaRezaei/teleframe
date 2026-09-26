# Subagent report `ses_fb33f6e1effeFH8q9fvGNObN1D`

- agent: `general`
- model: `{"id":"opencode-zen/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fb3791328ffeHE94phc9AdofDD`
- title: Final code review audit (@general subagent)
- started: 2026-08-29T09:01:23Z
- messages: 10
- tokens in/out/reasoning: 63003/1763/5224

---

## UI2API — Final Audit Report

**Build/test status (green):**
- `tsc --noEmit`: clean (exit 0)
- `npm test` (integration): OK
- `npm run test:unit` (acp/agent/session): 3 pass
- extra `generate/llm/trust`: 5 pass

**1. Security**
- **SSRF — HIGH (must-fix).** `browser-session.ts:74-82`: replay uses `net.url` verbatim when it starts with `http`, with no origin pinning to `map.url`. A crafted/compromised map (or any captured absolute URL) makes the server `page.request.fetch` arbitrary origins — `http://localhost`, `169.254.169.254`, internal services — and the fetch runs in the page context, **carrying the page's session cookies**. The `--trust` gate does not stop this (map can set `trusted:true`; legitimately captured maps can be targeted).
- **Path traversal — MEDIUM.** `sessionPath`/`loadCookies` build paths from `map.host` (untrusted JSON) via `resolve(outDir, host, ...)`; `../../` in host escapes the sites dir. Also `loadSession` ignores `outDir` and hardcodes `../../sites/<host>/...` relative to the module, so cookie loading silently breaks on non-default layouts and is traversal-prone.
- **No scheme validation.** `schema.ts` never checks `url` is http(s) or sanitizes `recipe.network.url`. Trust is just a boolean flag, not real assurance.
- Good: no `eval`/`Function` anywhere; cookies written (not logged) plaintext; `launchBrowser()` used everywhere except the documented `--login` headed branch.

**2. Correctness/robustness**
- **DOM `live-js` actions are broken — MEDIUM.** `build.ts` stores a CSS selector in `recipe.target`; `executeRecipe` live-js path does `window["body>div>button"]` → always throws. DOM-only interactions (no network) generate non-functional tools. `result.extract` (the DOM-extract path) is never populated by `build.ts`, so that branch is unreachable.
- `executeRecipe` has **no crash recovery**: a browser disconnect between `start()` and a call throws with no reconnect/retry (contrast `start()` which retries).
- LLM fallback (`llm.ts`/`agent.ts`) is solid: returns `[]`/snake_case on disable/error, fully wrapped.

**3. Code quality**
- ESM/imports correct; `browser.ts` retry is clean. Minor: `result.shape` unused; `schema.ts:24` enforces `recipe.kind` while `build.ts` always sets it.

**4. Verdict: GO-WITH-NITS.** Top 3 must-fix: (1) pin replay origin to `map.url` host / allowlist + drop page cookies on cross-origin fetch; (2) fix DOM-action execution (re-click selector or mark non-functional); (3) sanitize `map.host`/honor `outDir` for cookie paths.
