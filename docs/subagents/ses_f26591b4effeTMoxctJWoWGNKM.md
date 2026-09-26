# Subagent report `ses_f26591b4effeTMoxctJWoWGNKM`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659c641ffeFgN5rCbRZhD2gi`
- title: Audit mapper surface (@explore subagent)
- started: 2026-09-25T17:39:48Z
- messages: 14
- tokens in/out/reasoning: 58893/3812/1726

---

**ACTION MAP TYPE:** `ActionMap` at `src/types.ts:35-42` — fields: `host: string`, `url: string`, `capturedAt: string`, `trusted?: boolean`, `auth: {required: boolean; method?: string}`, `actions: Action[]`. `Action` at `src/types.ts:16-33` (name, description, execution, parameters, recipe{kind,target,argsFrom,network?}, result{mode,extract?,shape?}, verified). Emitted at `src/mapper/build.ts:87-93`.

**RUNTIME VALIDATORS:** 1 real validator — `validateActionMap` `src/schema.ts:3-41`; 8 call sites in src/. `validatePublishedModule` (`src/hub/module-gate.ts:26`) invoked ONLY at `src/hub/api.ts:47,74` (hub upload). **Mapper output validated? NO** — `build.ts` never calls it; `analyse()` (`src/analyzer/explore.ts:192-194`) returns raw.

**PIN TEST:** 3 test files import src/mapper (build.ts×1 `test/security.test.ts:4`, llm.ts×2, **agent.ts×0**). Shape asserted on mapper output? **NO** — only 3 fields, and **0** tests pass mapper output through `validateActionMap` (rg exit=1).

**DOWNSTREAM CONSUMERS:** `src/generator/generate.ts:51` → validated. `src/plugin/loader.ts:34` → validated. `src/registry/package.ts:45,64` → validated. `src/cli.ts:308,318,444` → validated (read-back only). `src/cli.ts:254` `map.actions.length` → **ungated**. `src/cli.ts:448` `map.actions.map` → **ungated, TypeError**. `src/hub/runtime.ts:33` → only `Array.isArray` sniff, then loader validates.

**LLM GATE:** `UI2API_LLM_PROVIDER`/`_KEY`/`_BASE_URL`/`_MODEL` (`src/mapper/llm.ts:7-21`), default-off (needs base+key) — but non-off path is unvalidated: `llm.ts:35` returns `toSnake(purpose)` with **no** snake_case guard, `llm.ts:41` `parsed.description` untyped. Proven: `2fa_verify` and `description:123` both THROW in `validateActionMap`.

**WRITER + GATE:** `src/cli.ts:252-253` (analyse) and `src/cli.ts:451` (remap) → `sites/<host>/action-map.json`. **Gated? NO** — no GOAL 49/50/65-style write gate; only deferred read gates.

**TOP DEFECT:** The sole action-map write seam (`src/cli.ts:253`) is ungated, and `llm.ts:35` emits names that violate the snake_case rule `schema.ts:16` enforces — so a malformed map lands on disk and only fails later at read (`src/cli.ts:308`), breaking the repo's own write-truth-gate doctrine (GOAL 65).
