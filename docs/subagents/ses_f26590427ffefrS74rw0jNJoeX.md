# Subagent report `ses_f26590427ffefrS74rw0jNJoeX`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659c641ffeFgN5rCbRZhD2gi`
- title: Audit generator surface (@explore subagent)
- started: 2026-09-25T17:39:54Z
- messages: 17
- tokens in/out/reasoning: 27678/4134/3237

---

All counts verified with real commands.

## Findings

**HARDCODED LITERALS** (per `src/generator/*.ts`):

| file | site-id literals | invented capability literals | refusal codes |
|---|---|---|---|
| `generate.ts` | **0** | 0 | 0 |
| `lang-php.ts` | **0** | **4** | **7** |
| `acp-template.ts` | **0** | 0 | 0 |
| `skill-template.ts` | **0** | 0 | 0 |

Zero site/package literals anywhere (`rg -w` over all 34 real package ids → 0). The 4 invented ones are unguarded by `pkg.tools`, emitted into **every** package README: `lang-php.ts:575` + `:586` `$map->chat('hello', true)`, `:578` `listConversations(20)`, `:579` `webSearch(true)` — a `gmail`/`youtube` README documents methods its class does not have. 7 refusal codes in the `$named` table `lang-php.ts:165-171`. Plus a hardcoded `chat` name heuristic at `:453` and hardcoded `false` stream arg at `:461`.

**TOOL LIST SOURCE:** two different paths.
- **PHP** = **registry**: `cli.ts:429,431` `buildRegistryPackages()` → `generatePhpMaps` (`cli.ts:435`). Builder reads disk: `registry.ts:385` `listInstalledPackageIds()` → `registry.ts:194-197` `readdirSync(capabilities)` filtered by `manifest.json`. **New package auto-appears: YES.**
- **MCP/ACP/skill** = **static per-host action map**: `cli.ts:307-309` requires a pre-existing `sites/<host>/action-map.json` from `analyse`; templates read `map.actions` (`acp-template.ts:50`, `skill-template.ts:18`). Never touches `capabilities/` or the registry. **New package auto-appears: NO** (and no status/chat/accounts gate exists on this path at all).

**REGISTRY SHAPE** — `http.ts:532-537` → `{packages[], generatedAt}`; each package `registry.ts:80-128`: `id, name, url, description, version, site, authRequired, status, verified{since,evidence,via,scope}, chat?{model,streaming}, tools[], accounts?, accountsSummary?`; each tool `registry.ts:45-73`: `name, id, description, workType, reloadAfterSuccess, method, inputSchema{type,properties,required}`.

Carried by PHP output: `id, name, url, version, chat.model, tools[].{name,id,description,method,inputSchema}`. **Dropped (all 0 hits in `lang-php.ts`):** `site`, `authRequired`, `status`, `verified`, `accounts`, `accountsSummary`, `tools[].workType`, `tools[].reloadAfterSuccess`, `chat.streaming`, `inputSchema.properties[].default`, `generatedAt`.

**DRIFT MEASUREMENT:** `ls capabilities | wc -l` = **37** (34 dirs + 3 `.md`); `ls capabilities/*/manifest.json | wc -l` = **33** (dir `capabilities/hunyuan-yuanbao/` has none) vs generator site literals = **0**. No hardcoded-list drift — the drift is the *inverse*: 33 real packages, `status`/`verified`/`accounts` silently absent from every generated package.

**GENERATOR VALIDATES INPUT?:** **yes** for MCP/ACP — `generate.ts:51` `validateActionMap(map)`, plus `cli.ts:308` and `:444`. **No** for PHP — `generatePhpMap` (`lang-php.ts:611`) takes a bare `RegistryPackage` and interpolates `pkg.id` into namespace/class/composer name (`:502,616-621`) with zero validation. `install`/registry do gate shape, but the generator itself trusts the object.

**GENERATOR TESTS:** **6** files import/run it — `test/generate.test.ts` (2 `d()`), `test/lang-php.test.ts` (71 asserts; executes real PHP when present, `:274-281`), `test/acp.test.ts` (1), `test/disclaimer.test.ts` (2), `test/browser-session-account.test.ts` (2), `test/integration.ts` (1). **No golden file** — `test/fixtures/registry` is used only by `test/install.test.ts`; output is asserted via substring `includes()`, never compared.

**Git dates:** `generate.ts` 2026-08-29 · `skill-template.ts` 2026-08-29 · `lang-php.ts` + `acp-template.ts` 2026-09-25.

**TOP DEFECT:** `lang-php.ts:461` emits `$newChat ?? false` in every generated chat method, but the declared param is `bool $new_chat` (`:79`, pinned by `test/lang-php.test.ts:92`) — the body references an **undefined variable** in every generated chat package, and the substring-only assertions check each half separately so it ships green.
