# Subagent report `ses_f656842ecffeHJSbsHie0KrLFa`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66f82e6bffeNS49TWdh2ULrk6`
- title: Verify pool daemon + promptd (@explore subagent)
- started: 2026-09-13T11:47:10Z
- messages: 9
- tokens in/out/reasoning: 64790/8356/0

---

# Recovery-Verification Report — ui2api @ 043f889

**Commands**
- `npx tsc --noEmit` → exit 0 (clean). PASS
- `node --import tsx test/integration.ts` → exit 0, printed `INTEGRATION OK — send_prompt: Echo[default]: hello | search(replay): {}`. PASS (took >60s: one browser crash-retry; first 60s run timed out, 300s run passed). Note: this test drives analyse/generate/MCP, not the pool — the promptd pool is covered by `test/prompt.test.ts:107`.

**Point (a) — attach auto-enable: PASS**
- `src/prompt/pool.ts:71` — `this.attach = Boolean(opts.attach || process.env.UI2API_ATTACH_PORT);`

**Point (b) — attach adopts operator's Chrome / never closes it: PARTIAL (one piece MISSING)**
- "Never closes it": PASS — `pool.ts:214-217` `closeBrowser = !this.attach && this.browser`; `driver.ts:203-204` keeps the shared default context alive.
- "Adopts the operator's real Chrome via the browser.js attach path": **MISSING.** Pool's `ensureBrowser()` (`pool.ts:78-83`) calls `spawnChromeAndConnect({headless:true})` directly, which always spawns a FRESH Chrome with temp profile and never checks `UI2API_ATTACH_PORT` (`browser.ts:235-328`). The CDP attach branch exists only in `launchBrowser` step 0 (`browser.ts:120-134`, `connectWithTimeout` `browser.ts:204-216`) — but the pool never calls `launchBrowser` (imports only `spawnChromeAndConnect`, `pool.ts:7`). In attach mode the pool would still spawn its own headless Chrome; `attach` only flips `defaultContext` (`pool.ts:144` → `driver.ts:67-70`, using the spawned browser's own context) and the close guard. This is the lost code: pool→browser connectOverCDP adoption.

**Point (c) — stand-by tabs + sizing: PARTIAL**
- Tabs/workers/close: PASS — `ensureBrowser` `pool.ts:78-83`, `warm` `89-103`, `acquire/spawn/release` `112-162`, `close` `212-233`.
- Sizing: `UI2API_POOL_MAX` wired (`resourceMax` `pool.ts:49-54`); **`UI2API_POOL_MIN` is documented (README.md:132,153) but never read in code** — min defaults to `opts.min ?? 1` (`pool.ts:67`).

**Point (d) — CLI wiring: PARTIAL (two pieces MISSING)**
- `UI2API_ATTACH_PORT`: wired — `cli.ts:341` banner, `pool.ts:71`, `browser.ts:125`.
- `--pool-min`/`--pool-max`: **dead flags** — declared in `Flags` (`cli.ts:39-40`) and passed in `cmdPromptd` (`cli.ts:335-336`), but `parseFlags` (`cli.ts:54-82`) never parses them; `ui2api promptd --pool-min N` is silently ignored.
- `--pool-http`: **does not exist.** HTTP server runs via the `promptd` subcommand (`cli.ts:391-392`, `cmdPromptd` `cli.ts:326-349`).

**Summary:** Daemon core, pool tabs, close semantics, promptd HTTP, and tests are intact. Lost code = (1) pool→launchBrowser CDP attach adoption in `ensureBrowser`; (2) `UI2API_POOL_MIN` env read; (3) `--pool-min`/`--pool-max` flag parsing; (4) no `--pool-http` flag (promptd subcommand instead).
