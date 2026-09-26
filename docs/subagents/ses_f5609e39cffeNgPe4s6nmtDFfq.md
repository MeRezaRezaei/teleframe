# Subagent report `ses_f5609e39cffeNgPe4s6nmtDFfq`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f560a1a40ffeGMWNRav3wd1V4p`
- title: Explore ui2api repo structure (@explore subagent)
- started: 2026-09-16T11:24:33Z
- messages: 5
- tokens in/out/reasoning: 64407/2179/0

---

Now I have all the information needed. Here is the complete research report.

---

## 1. Project Structure

**Top-level files/directories:**
```
.agents/  .git/  .github/  .gitignore  .opencode/  .plans/
capabilities/  CONTRIBUTING.md  data/  dist/  docs/  fixture/
LICENSE  node_modules/  package-lock.json  package.json
README.md  scripts/  sites/  skills-lock.json  src/  test/  tsconfig.json
```

**`src/` contents (15 entries):**
```
agent/  analyzer/  capabilities/  cli.ts  generator/  hub/
mapper/  plugin/  plugins/  profile/  prompt/  registry/
runtime/  schema.ts  types.ts
```

---

## 2. Full Content of `src/capabilities/gemini.ts`

**(424 lines -- returned in full above.)**

### Pure helpers

| Helper | Defined/Exported in this file? | Where it comes from |
|---|---|---|
| `mapListConversations` | **Yes** -- defined at line 97, exported | Local to this file |
| `isModelEntry` | **Yes** -- defined at line 114, exported | Local to this file |

Note: The user asked about `PAGE_RPC` and `parseBatchFrames`. Those are **not** imported or defined in `gemini.ts`. They likely live in `./gemini-rpc.ts` (the RPC layer), which is imported at line 62:
```ts
import { callGeminiRpc } from "./gemini-rpc.js";
```

### Other imports

| Import | Source |
|---|---|
| `launchBrowser`, `loadCookies`, `sessionPath`, `usingUserChrome` | `../runtime/browser.js` |
| `injectSnapshot`, `loadSnapshot`, `snapshotPath` | `../runtime/session-store.js` |
| `ChatDriver` | `../prompt/driver.js` |
| `ChatSiteProfile` (type) | `../profile/profile.js` |
| `Browser`, `Page` (types) | `playwright` |
| `callGeminiRpc` | `./gemini-rpc.js` |

### Exports from `gemini.ts`

| Export | Kind | Signature / Shape |
|---|---|---|
| `GeminiCapabilityOptions` | interface | `{ browser?: Browser; dataDir?: string; headless?: boolean }` |
| `GeminiCapabilityResult` | interface | `{ capability: string; ok: boolean; data: unknown; method?: string; latencyMs?: number; error?: string }` |
| `ListConversationsShape` | interface | `{ hasMore?: boolean; totalCount?: number; conversations: unknown[]; raw: unknown }` |
| `mapListConversations` | function | `(d: unknown) => ListConversationsShape` |
| `isModelEntry` | function (type guard) | `(obj: unknown) => obj is readonly [string, string, string, ...unknown[]]` |
| `GeminiCapabilities` | class | Constructor: `(profile: ChatSiteProfile, opts?: GeminiCapabilityOptions)` -- exposes `run(capability, args)`, `close()` |

---

## 3. `src/cli.ts` -- the `promptd` subcommand

The relevant code is the `cmdPromptd` function (lines 353-376):

```ts
async function cmdPromptd(flags: Flags): Promise<void> {
  const port = Number(flags.port ?? process.env.UI2API_PROMPTD_PORT ?? 9797);
  const dataDir = flags.dataDir ?? resolve(process.cwd(), "data");
  const profiles = flags.site ? [resolveProfile(flags.site)] : undefined;
  const svc = await startPromptd({
    port,
    dataDir,
    token: process.env.UI2API_PROMPTD_TOKEN ?? "",
    profiles,
    min: flags.poolMin,
    max: flags.poolMax,
  });
  // ...logging and SIGINT/SIGTERM handlers...
}
```

**Flag details:**
- `--port` (line 69): `f.port = Number(argv[++i]) || undefined` -- parsed from CLI, passed to `startPromptd`. Falls back to `UI2API_PROMPTD_PORT` env var, then `9797`.
- `--site` (line 75): `f.site = argv[++i]` -- when set, `resolveProfile(flags.site)` is called and the promptd server is restricted to that single profile (instead of all built-in profiles).
- `--pool-min` / `--pool-max`: control the page pool sizing.

The dispatch is at line 457-458:
```ts
case "promptd":
  return cmdPromptd(flags);
```

---

## 4. HTTP Route Definitions (`src/prompt/http.ts`)

The server is created via `createServer()` (Node `http` module, no Express). All routes are matched inside the single request handler (lines 111-285):

| Method | URL | Handler logic |
|---|---|---|
| `GET` | `/sites` | Returns the list of available chat-site profiles |
| `GET` | `/status` | Returns pool health (warm/idle/busy pages) |
| `GET` | `/health` or `/` | Returns `{ ok, defaultSite, sites, pool }` |
| **`POST`** | **`/prompt`** | Reads `{"prompt", "site", "newChat"}`, resolves profile, acquires a worker from the pool, calls `worker.driver.ask(prompt, {newChat})`, returns the result |
| **`POST`** | **`/capability/gemini`** | Reads `{"capability", "args"}`, resolves the "gemini" profile, gets the pool's shared browser, creates a `GeminiCapabilities` instance, calls `caps.run(capability, args)`, returns the result |
| `POST` | `/capability/kimi` | Same pattern for KimiCapabilities |
| `POST` | `/capability/hunyuan` | Same pattern for HunyuanCapabilities |
| `POST` | `/capability/venice` | Same pattern for VeniceCapabilities |
| `POST` | `/capability/deepseek` | Same pattern for DeepSeekCapabilities |
| `POST` | `/capability/claude` | Same pattern for ClaudeCapabilities |
| everything else | * | Returns 404 |

**Key detail for `/capability/gemini`** (lines 143-161): The endpoint always resolves the "gemini" profile via `idFrom("gemini", profilesById)` -- the site is hardcoded. It grabs the pool's **shared browser** (`pool.sharedBrowser()`) so the logged-in session is reused, then instantiates `GeminiCapabilities` with that browser.

Bearer-token auth guard is at line 113 -- every request passes through it first.

The server binds to `127.0.0.1` by default (line 287).

---

## 5. `state.json` existence

**Yes, it exists** at:
```
/home/me/Documents/projects/ui2api/data/gemini.google.com/.session/state.json
```
