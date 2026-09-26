# Subagent report `ses_f560918c9ffe3sSf5oqAgpCBQF`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f560a1a40ffeGMWNRav3wd1V4p`
- title: Check promptd auth and prompt format (@explore subagent)
- started: 2026-09-16T11:25:25Z
- messages: 7
- tokens in/out/reasoning: 66597/4666/0

---

All findings below. Every claim is sourced from the actual files.

---

## 1. `src/prompt/http.ts` (read fully, 301 lines)

### Bearer token auth guard (line 113)
```ts
const token = opts.token ?? process.env.UI2API_PROMPTD_TOKEN ?? "";   // line 79
...
if (token && req.headers.authorization !== `Bearer ${token}`) {       // line 113
  return send(res, 401, { error: "unauthorized" });
}
```
- The guard compares the **full `authorization` header, case-sensitively**, against the literal string `Bearer <token>`.
- **How to disable it:** simply don't set the token. If `UI2API_PROMPTD_TOKEN` is unset (and no `token` option is passed), `token` is `""`, which is falsy, so the `&&` short-circuits and **auth is entirely skipped** — the server answers any request on 127.0.0.1 without credentials.
- **Env var that sets it:** `UI2API_PROMPTD_TOKEN` (also accepts `opts.token` programmatically). Sourced at `src/prompt/http.ts:79` and wired in the CLI at `src/cli.ts:360`.
- The server binds to `127.0.0.1` by default (`host = opts.host ?? "127.0.0.1"`, line 287); port defaults to `9797` via `UI2API_PROMPTD_PORT` (`src/cli.ts:354`).
- Docs confirm this in `README.md:121` (`UI2API_PROMPTD_TOKEN=op-secret npx tsx src/cli.ts promptd`) and `capabilities/CAPTURE-RUNBOOK.md:90` ("daemon auth / port").

### JSON body for `POST /prompt`
Fields consumed (lines 126–133):
```json
{
  "prompt": "your question text",     // REQUIRED, non-empty string: body.prompt
  "site": "gemini",                   // optional; defaults to defaultSiteId(); must be a built-in id or a profile handed to the server
  "newChat": true                     // optional boolean, defaults false
}
```
- **The field is `prompt`, NOT `text`.** `body.text` is ignored; an empty/missing `prompt` returns `400 {error: "prompt is required"}`.
- `newChat` is coerced with `Boolean(body.newChat)` — a literal JSON string `"false"` would be truthy; use a real boolean.
- Response on success: `200 {ok: true, answer, chunkCount, doneReason, url, title[, citations]}` (whatever `driver.ask()` returns).
- `site` is resolved by `idFrom()` (line 71): it rejects any value not in the server's profile map with `400 unknown site "..."`. If `--site X` was passed to the CLI, **only that profile is served**; otherwise the full built-in catalog is served.

### JSON body for `POST /capability/gemini`
Fields consumed (lines 143–155):
```json
{
  "capability": "gemini_list_conversations",   // REQUIRED, non-empty string
  "args": { ... }                               // optional object, passed to the runner; default {}
}
```
- Valid `capability` values (from the switch at `src/capabilities/gemini.ts:177-188`): `gemini_chat`, `gemini_list_conversations`, `gemini_model_list`, `gemini_search_toggle`. Anything else → `200` with `{capability, ok:false, error:"unknown gemini capability: ..."}`.
- Site is hard-coded to `"gemini"` via `idFrom("gemini", profilesById)` — you can't pick a different site on this endpoint.
- It reuses the pool's shared logged-in browser (`pool.sharedBrowser()`), runs `GeminiCapabilities.run(capability, body.args ?? {})`, and returns `200` when `result.ok`, `502` when `ok:false`.
- Sibling endpoints with the same shape exist for `/capability/kimi`, `/capability/hunyuan`, `/capability/venice`, `/capability/deepseek`, `/capability/claude` — same `{capability, args}` contract, each with its own capability names (e.g. `kimi_chat`, `kimi_web_search`, `kimi_file_upload`, `kimi_long_context`, `kimi_list_conversations`, `kimi_model_list`; `hunyuan_chat`, `hunyuan_list_conversations`; `claude_chat`, `claude_list_conversations`, `claude_extended_thinking`, `claude_artifacts`, `claude_web_search`, etc.).
- Also: `GET /sites`, `GET /status`, `GET /health` (and `/`), all returning JSON.

---

## 2. `src/prompt/pool.ts` — `ChatPool` options (260 lines)

`startPromptd` lives in `http.ts:78`; it constructs `new ChatPool(...)`. The pool's `PoolOptions` (`src/prompt/pool.ts:13-24`):

```ts
export interface PoolOptions {
  profiles: ChatSiteProfile[];   // required — profiles the pool may spawn pages for
  min?: number;                  // pages warmed up front (default 1; env UI2API_POOL_MIN)
  max?: number;                  // hard ceiling; default auto from memory (env UI2API_POOL_MAX)
  defaultProfile?: string;       // the site that gets pre-warmed at boot
  dataDir?: string;              // default: UI2API_DATA_DIR || UI2API_DATA_DIR_OVERRIDE || "data"
  attach?: boolean;              // attach to operator's own Chrome via UI2API_ATTACH_PORT
}
```

And the full `PromptdOptions` for `startPromptd` (`http.ts:28-36`):

```ts
export interface PromptdOptions {
  port: number;
  host?: string;                 // default "127.0.0.1"
  dataDir?: string;
  token?: string;                // default: UI2API_PROMPTD_TOKEN
  profiles?: ChatSiteProfile[] | { [id: string]: ChatSiteProfile };  // if given, ONLY these are served
  min?: number;
  max?: number;
}
```

Notable pool behaviors:
- `min` resolution: `opts.min ?? UI2API_POOL_MIN ?? 1`, floored to `>= 1` (lines 67–69). `max` is `max(min, opts.max ?? resourceMax())` (line 70).
- `resourceMax()` (lines 49–54): `UI2API_POOL_MAX` if valid `>= 1`, else `max(1, min(4, floor(freeGB / 2)))`.
- `warm()` (line 103): pre-warms `min` idle pages for the default profile at boot, **fails softly** — a down site won't kill the daemon; pages open on demand.
- `acquire()` (line 125): reuses idle worker for the site, else spawns up to `max`, else queues as a waiter (wrong-site releases are re-enqueued).
- `release()` (line 166): returns page to pool; unusable pages (browser died) are discarded and respawned lazily.
- `ensureBrowser()` (line 80): spawns one headless Chromium unless `UI2API_HEADED=1` (line 88: `headless: process.env.UI2API_HEADED !== "1"`), or attaches to your Chrome when `UI2API_ATTACH_PORT` is set (line 87).
- `sharedBrowser()` (line 95): the capability runners' reused logged-in browser handle.
- `close()` (line 226): in attach mode the operator's Chrome is never closed, only the pool's tabs.

---

## 3. Env vars: yes, all three exist

- **`UI2API_PROMPTD_TOKEN`** — promptd bearer token. `src/prompt/http.ts:79`, `src/cli.ts:360`. Unset ⇒ auth disabled.
- **`UI2API_HEADED`** — `"1"` ⇒ headed browser. Used in `src/runtime/browser.ts:246` (`process.env.UI2API_HEADED !== "1"`), `src/prompt/pool.ts:88`, `src/prompt/driver.ts:349`, and every capability runner (`gemini.ts:84`, `claude.ts:80`, `hunyuan.ts:58`, `venice.ts:78`, `deepseek.ts:88`, `kimi.ts:59`). Documented in `README.md:143-146` ("Headed pool"), `docs/TROUBLESHOOTING.md:84,101`, `docs/STEALTH.md:41`, `capabilities/CAPTURE-RUNBOOK.md:88,333`.
- **`UI2API_POOL_MIN`** — warm page floor; **`UI2API_POOL_MAX`** — hard page ceiling. `src/prompt/pool.ts:67,50`; echoed in `src/cli.ts:368`. Documented `README.md:132-135`.
- Related vars found: `UI2API_PROMPTD_PORT` (port, `cli.ts:354`), `UI2API_DATA_DIR` / `UI2API_DATA_DIR_OVERRIDE` (data dir, `pool.ts:43`), `UI2API_ATTACH_PORT` (attach mode, `pool.ts:87,73`), `UI2API_AI_SITE` (default site env override in `resolveProfile`, `profile.ts:220`), `UI2API_AI_PROFILE` (mentioned in profile.ts header comment), `UI2API_USER_DATA_DIR` (real-Chrome reuse, in login hints).
- There is **no `.env` file** in the repo (glob found none); all these are real environment variables, not dotenv.

---

## 4. `resolveProfile` and `--site gemini`

`resolveProfile(idOrPath?: string): ChatSiteProfile` at `src/profile/profile.ts:219-237`:

```ts
const value = idOrPath?.trim() || process.env.UI2API_AI_SITE?.trim() || "";
if (!value) return { ...BUILTIN_PROFILES[defaultSiteId()] };
if (BUILTIN_PROFILES[value]) return { ...BUILTIN_PROFILES[value] };
if (value.endsWith(".json")) { /* parse JSON, merge over built-in of same id */ }
throw new Error(`unknown AI site "${value}" ...`);
```

So `--site gemini` flows through `cli.ts:303` (`resolveProfile(flags.site ?? flags.profile)`) and hits the `BUILTIN_PROFILES["gemini"]` branch — a **direct key lookup into the built-in catalog** (`profile.ts:52-64`): id `gemini`, URL `https://gemini.google.com`, `loginRequired: true`, composer `div[contenteditable="true"][role="textbox"]` / `.ql-editor` / `textarea`, send via Enter, answer selectors `.model-response-text` etc., `captureMs: 40000`, `stableMs: 2000`. No file I/O; it's a shallow copy of the built-in object. The same lookup path is used by promptd's profile allow-list (`cli.ts:356`: `flags.site ? [resolveProfile(flags.site)] : undefined`). A `.json` path (e.g. `--profile gemini.json`) merges a thin override over the built-in of the same `id`. `defaultSiteId()` (`profile.ts:211`) returns `"gemini"` when the user's own Chrome profile is being used, else `"copilot"`.

---

## 5. Recent git log (last 10 commits)

```
c4a6ec1 Merge task/runners-r3: venice/deepseek/claude runners + wire tests + validator + runbook
59c121f feat: venice/deepseek/claude capability runners + wire tests + package validator + capture runbook
19caa73 Merge task/runners-and-grounded: kimi+hunyuan runners + 6 provider groundings
22cfa3f feat: kimi+hunyuan capability runners; ground poe/venice/deepseek/grok/claude/perplexity via static bundle analysis
f4b9209 Merge task/provider-scaffolds: gemini RPC decode + kimi/hunyuan grounding + 6 provider scaffolds
a97af10 feat(capabilities): gemini RPC decode + search-toggle verdict; ground kimi/hunyuan packages in inventory; scaffold poe/venice/deepseek/grok/claude/perplexity
7419c96 Merge task/gemini-surface: live-verified gemini capability surface + kimi/hunyuan scaffolds
9351c1b feat(gemini+scaffolds): live-verified gemini capability surface + kimi/hunyuan package scaffolds
43bcc96 Merge task/stealth-google-ai-search: stealth quick-wins + google-ai-search capability package
bac964a feat(stealth+capabilities): stealth quick-wins + first capability package (google-ai-search)
```

**Summary of the "recent refactor":** the last 10 commits are the **capability-runners rollout** — the work that added the `/capability/*` HTTP surface (`http.ts` lines 143–280) and `src/capabilities/` runners (`gemini.ts`, `kimi.ts`, `hunyuan.ts`, `venice.ts`, `deepseek.ts`, `claude.ts`) on top of the promptd pool. The arc: stealth quick-wins + first capability package (google-ai-search) → live-verified Gemini capability surface (RPC decode via batchexecute, model list, search-toggle) → gemini RPC decode + kimi/hunyuan grounding + 6 provider scaffolds → kimi+hunyuan capability runners + grounding poe/venice/deepseek/grok/claude/perplexity via static bundle analysis → venice/deepseek/claude capability runners + wire tests + package validator + capture runbook. Each step is a feat commit merged via its own `task/*` branch. There is no unrelated refactor in this window — it's all the capability surface + multi-provider runners work, which is exactly what the `/capability/gemini` endpoint serializes.

---

**Key files** (absolute paths):
- `/home/me/Documents/projects/ui2api/src/prompt/http.ts` — startPromptd, all HTTP routes, auth guard
- `/home/me/Documents/projects/ui2api/src/prompt/pool.ts` — ChatPool + PoolOptions
- `/home/me/Documents/projects/ui2api/src/prompt/driver.ts` — ChatDriver (per-page driver)
- `/home/me/Documents/projects/ui2api/src/profile/profile.ts` — BUILTIN_PROFILES, resolveProfile, defaultSiteId
- `/home/me/Documents/projects/ui2api/src/cli.ts` — CLI wiring (lines 290–376: prompt/liveproof/promptd commands)
- `/home/me/Documents/projects/ui2api/src/capabilities/gemini.ts` — GeminiCapabilities.run switch (lines 177–188)
