# Subagent report `ses_fb2a303d1ffer9xSgqXQ1wfpL5`

- agent: `general`
- model: `{"id":"oc/hy3-free","providerID":"opencode-omniroute","variant":"low"}`
- parent session: `ses_fb3791328ffeHE94phc9AdofDD`
- title: Hub SP3: runtime (@general subagent)
- started: 2026-08-29T11:52:14Z
- messages: 52
- tokens in/out/reasoning: 83153/9308/15602

---

All green on `main`. Done — not pushed.

## Summary

Implemented sub-project 3 (Hub Runtime) on branch `task/hub-sp3-runtime`, merged into `main` (not pushed).

**Commit hashes (Tasks 1–4):**
- Task 1 — `c1555e0` `feat(hub): managed plugin instance runtime`
- Task 2 — `fcec9b5` `feat(hub): serve managed instance over stdio MCP / ACP + hub run`
- Task 3 — `4445867` `test(hub): verify allow-listed context at runtime`
- Task 4 — `7c44356` `chore(hub): include hub-runtime tests in npm run test:unit` (verification + merge)

**Verification on `main`:** `tsc --noEmit` 0 errors · `npm run test:unit` all pass (18) · `npx tsx test/hub-runtime.test.ts` 2/2 pass · `npm test` integration `INTEGRATION OK`. All prior tests (serve, package, install, plugin, hub-registry, validate-registry) remain green.

**Key adaptations from the plan** (the plan assumed a slightly different codebase shape):
- `loadPluginModule` already existed with `(path, config, baseUrl)`; I added the plan's `(moduleText, context)` form as a **type overload** (data-URL import + `setup(context)`), keeping `test/plugin.test.ts` green.
- `createContext` takes `(config, { baseUrl, dataDir })` — adapted `HubRuntime` accordingly; the per-host context (which owns the host-scoped browser) is built by the Hub, never handed `launchBrowser`/`generate`/fs.
- No `src/agent/acp.ts` existed, so I created it with `runServer({ plugin, port })` exposing `initialize`/`list_tools`/`call_tool` over HTTP JSON-RPC; `serveInstanceAcp` wraps it.
- `RegistryStore.get` was extended to expose the stored `module` text (plan's test relied on `pkg.module`).
- Two plan-test assertions referencing `tools` as an array were corrected to the actual `Map<string,{def,handler}>` shape (`t.def.name`).
