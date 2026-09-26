# Subagent report `ses_f378d8820ffei9Q7b5833XjKze`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Mechanical 3-layer closure check (@general subagent)
- started: 2026-09-22T09:29:00Z
- messages: 33
- tokens in/out/reasoning: 108092/30923/0

---

**Summary**

Built `test/function-api-ui-closure.test.ts` (GOAL 7): for every `capabilities/<site>/manifest.json`, asserts 3-layer closure — FUNCTION: every manifest cap id is a `case` label in `src/capabilities/<site>.ts` (so the `unknown <site> capability` default can't fire); API: `req.url === "/capability/<site>"` dispatcher exists in `src/prompt/http.ts`; REGISTRY: `buildRegistryPackages()` emits a `tool.name = <site>_<capability>` + object inputSchema. Plus guards: 20 user-data-less sites listed as login-gated-by-design must have a `loginGated` branch, and a live behavior guard runs each gated runner per cap asserting `ok:false loginGated:true` (no browser) and unknown-cap rejection.

**Gap fixed** (20 sites with manifest but zero runner/route — the 12 existing runners were already in-sync): added `src/capabilities/gated.ts` shared helper + 20 per-site login-gated runners (adapta, blackbox, chatglm, codex, conol, copilot-m365, doubao, duckduckgo, google-ai-search, grok, inner-ai, manus, notion, perplexity, poe, t3chat, tinycms, v0, xiaomimimo, zenmux), mirroring araprat's posting-cap pattern, and wired 20 `/capability/<site>` routes in `http.ts` (registry-first profile resolution, no browser). Manifest↔dispatch kept in-sync. Added test to `test:unit` list in `package.json`.

**Gates (all green)**: `npx tsc --noEmit` 0 errors; `npm run build` ok; `npm run test:unit` **561/561** (prior 430 + 131 new). Not committed.

Run the new test alone:
```
node --import tsx --test test/function-api-ui-closure.test.ts
```
