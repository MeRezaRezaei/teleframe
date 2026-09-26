# Subagent report `ses_f2658f136ffeDFTkGXQFP0h0D3`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659c641ffeFgN5rCbRZhD2gi`
- title: Audit hub/registry write seams (@explore subagent)
- started: 2026-09-25T17:39:59Z
- messages: 13
- tokens in/out/reasoning: 20679/3116/4492

---

**Measurements** (repo `/home/me/Documents/projects/ui2api`, 12 write call sites in 7 files, `rg` verified):

- **UNGATED WRITERS:**
  - `src/hub/mirror.ts:31` — `writeFileSync(<work>/<name>/<version>.json)` then `git push` to a **remote public repo** (`:37`). Zero validators in the file; `rg validatePublishedModule src/hub/mirror.ts` → NONE. Only preconditions are `existsSync(.git)` (`:26`) and the doc comment "only ever WRITES a vetted, already-published package" — a claim, not a gate.
  - `src/hub/mirror.ts:30` mkdirSync, `:27` `git clone` (whole-repo disk write), `:40` `rmSync` — same unvalidated path.
  - `src/hub/store.ts:8` mkdirSync `<dataDir>/pkgs` — constructor, ungated (benign, empty dir).
- **GATED WRITERS: 8 of 12** — `install.ts:215,216` (gate at `:178-210`: JSON parse, `validManifestCapability`, `validatePackagedProfileShape`, id agreement); `package.ts:47,57,58` (`validateActionMap` at `:45`); `store.ts:25,26,11` (caller-gated).
- **MIRROR/STORE GATE: NO** for mirror (`mirror.ts:31`). Store: **partial** — publish path double-gated (`api.ts:45` `validateManifest` + `:47` `validatePublishedModule`); uplink path (`api.ts:74`) gates the **module only**, `data.manifest` is written unvalidated at `:75`, so a remote can cache a manifest missing `authorizedUse/license/…` and even land `undefined.json` when `manifest.version` is absent. `test/hub-mirror.test.ts:21` proves it: a manifest with only `{name,version}` is written happily.
- **RUNTIME REVALIDATES ON SERVE?: Partial.** `runtime.ts:33-36` → `plugin/loader.ts:34` re-runs `validateActionMap` (action-maps are safe), but the JS branch `loader.ts:44` does `import("data:text/javascript,"+encodeURIComponent(a))` and **executes** it; only `plugin.setup` is checked (`:46`). A module that skipped every write gate is **served and run**. The gate is load-bearing for JSON action-maps, decorative for JS modules.
- **DIRECT-IMPORT BYPASS: YES** — `src/cli.ts:11` imports `buildPackage` from `registry/package.js`, called at `src/cli.ts:480`, never touching `installPackage`. It has its own gate, but writes the artifact `install.ts:11-14` declares dead; the only backstop is the remote PUT's `r.ok` (`cli.ts:492`) — set `UI2API_HUB_URL` to anything answering 200 and the mirror write proceeds unvalidated.
- **REFUSAL (NEGATIVE) TESTS: 18** across `install.test.ts` (GOAL 65 a–d), `hub.test.ts` (GOAL 69 a–d, f, g + 401), `validate-registry.test.ts` (4), `package.test.ts` (1). **Zero** for `hub-mirror.test.ts` (1 happy-path test) and zero for the uplink-manifest gap.
- **TOP DEFECT:** `src/hub/mirror.ts:31` — the only artifact write in scope with no validator at all, and the one that reaches a *remote* registry via `git push` (`:37`), guarded only by a remote server's `r.ok` (`src/cli.ts:492`); a module reaching `plugin/loader.ts:44` is then imported and executed.
