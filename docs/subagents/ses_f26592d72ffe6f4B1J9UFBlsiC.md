# Subagent report `ses_f26592d72ffe6f4B1J9UFBlsiC`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659c641ffeFgN5rCbRZhD2gi`
- title: Audit analyzer surface (@explore subagent)
- started: 2026-09-25T17:39:43Z
- messages: 13
- tokens in/out/reasoning: 57648/2648/3405

---

## ANALYZER AUDIT (read-only)

**HOOKS** (all via `addInitScript` string form — `explore.ts:94`; typechecks on PW 1.62.1, `tsc --noEmit` EXIT:0)
- fetch — `instrument.ts:14-32`
- XHR `open`+`send` — `instrument.ts:33-40`
- window-root method wrap (js-function/js-return) — `instrument.ts:41-77`
- DOM click/submit/input — `instrument.ts:107-120`
- **WebSocket / sendBeacon / EventSource: 0** (`grep -rn "WebSocket\|sendBeacon\|EventSource" src/analyzer/ | wc -l` → `0`)

**NORMALIZED RECORD** — `MethodCall` `explore.ts:173-181`, `types.ts:44-52`: `target, method, params, sampleArgs, jsFunctionCapture, jsReturnCapture{returnPreview,error}, networkCapture`. Raw rec adds `kind,seq,t,callId,requestBody,responsePreview,domKind,selector,label,fields,value`.

**DEAD FIELDS/BRANCHES** (grep-proven)
- `jsFunctionCapture` — written `explore.ts:178`, declared `types.ts:49`, **0 read sites**
- `responsePreview` — `instrument.ts:24`, **0 reads** (build.ts:33-35 keeps only method/url/requestBody)
- `buildActionMap`'s `llm` param `build.ts:21` — never read in body
- `explore.ts:208` `throw lastErr` — unreachable (loop returns 194 or throws 203)
- `explore.ts:170-172` — null `callId` correlates to *any* uncorrelated bootstrap request

**CLI FLAGS REAL?** `--login` YES (`cli.ts:238-244`) · `--root`/`--max-tasks`/`--cookies` YES · `--llm` **PARTIAL** — real only at `agent.ts:185`; dead in `build.ts:21`; true gate is `llmEnabled()` (`llm.ts:18-22`, needs `UI2API_LLM_BASE_URL`+`KEY`, **off by default**).

**TESTS IMPORTING ANALYZER: 1** (`test/integration.ts:9,49`) — absent from the 57-file `test:unit` list; only `npm test` runs it.

**LAST TOUCHED: 2026-09-22 07:27:12 +0200** (`604dd4f`)

**CHAIN** `cmdAnalyse` `cli.ts:222` → `analyse` `cli.ts:246` → `explore.ts:84` → `buildActionMap` `explore.ts:192` → `build.ts:15`; written to `action-map.json` `cli.ts:253`.

**TOP DEFECT:** docs/ENGINE.md:32 + AGENTS.md:27 promise a **WS hook that does not exist** (0 matches) — the recorded surface is fetch/XHR/DOM-only, so any WS-driven site records nothing.
