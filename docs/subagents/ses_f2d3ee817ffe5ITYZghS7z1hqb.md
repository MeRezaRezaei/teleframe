# Subagent report `ses_f2d3ee817ffe5ITYZghS7z1hqb`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d41d3ddffe6r2bcXsjWg3Evc`
- title: HTTP-surface route table check (@explore subagent)
- started: 2026-09-24T09:31:05Z
- messages: 13
- tokens in/out/reasoning: 80010/6931/0

---

Verification complete. All advertised routes found in code. One documented behavior mismatch identified.

## Routes found

| Route | Location | Present? |
|---|---|---|
| GET /health | `src/prompt/http.ts:299` (also `/`) | YES |
| GET /status | `src/prompt/http.ts:296` | YES |
| GET /sites | `src/prompt/http.ts:216` | YES |
| GET /registry | `src/prompt/http.ts:223` (builder `src/prompt/registry.ts:235`) | YES |
| GET /accounts?site= | `src/prompt/http.ts:233` | YES |
| GET /capabilities/<site> | `src/prompt/http.ts:247` (regex, `accounts: pkg.accounts ?? []` at :269) | YES |
| POST /capability/<site> | guard `http.ts:194` + 32 explicit handlers (`http.ts:324`–`:1258`) | YES |
| POST /prompt | `src/prompt/http.ts:302` | YES |
| GET /v1/models | `src/prompt/openai.ts:90` (dispatch `http.ts:213`) | YES |
| POST /v1/chat/completions | `src/prompt/openai.ts:106` (SSE replay `:144`-`:160`) | YES |

## Documented-but-missing route
**NONE** — all 11 advertised routes exist. All 33 installed packages with `manifest.json` map 1:1 to explicit `POST /capability/<site>` handlers (no orphan packages → hidden 404).

## Documented-shape mismatch (the key finding)
**POST /prompt does NOT validate `account` before browser launch.** AGENTS.md (GOAL 8) claims `/prompt` rejects unknown accounts with 400 `no stored account "<acct>" for "<host>"; available: [...]`. In code, the only producer of that error is `resolveCapabilityAccount` (`http.ts:140-149`), called ONLY by `/capability/<site>` handlers — never in the `/prompt` path (`http.ts:302-321`). `/prompt` → `pool.acquire` (`pool.ts:132`) → `ChatDriver.start` → `loadAccountSnapshot` (session-store.ts:280, explicitly "Never throws", returns null) → silently falls back to legacy cookies (`driver.ts:141-150`). Unknown account on `/prompt` = anonymous/default session, not a 400.

Minor nit: unknown `/v1/*` URLs (e.g. `/v1/foo`) reach `handleOpenAIRoutes` (`http.ts:213`) which returns without responding → request hangs instead of 404.

## Shape verification
Registry (`registry.ts:290-303`): id/name/url/status/verified/chat.model:siteId/tools[] with `name: <site>_<capability>` + inputSchema + `accounts[]` — matches docs exactly. `/capabilities/<site>` returns `accounts` ✓; unknown capability → 400 with `available:` list (`http.ts:202-208`, guard covers any packaged site pre-dispatch); capability error → `result.ok ? 200 : 502` ✓; `/v1/models` → `{object:"list",data:[]}` ✓; stream:true → SSE chunks + `[DONE]` ✓.

**Method**: read `http.ts` (all 1303 lines, route branches + catch at :1285 mapping `no stored account` → 400), `openai.ts`, `registry.ts`, `pool.ts` acquire/spawn, `driver.ts` start, `session-store.ts` listAccounts/loadAccountSnapshot; cross-referenced the 34 package dirs vs. the 32 explicit POST handlers.
