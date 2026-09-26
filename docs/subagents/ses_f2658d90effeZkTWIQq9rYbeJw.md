# Subagent report `ses_f2658d90effeZkTWIQq9rYbeJw`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659c641ffeFgN5rCbRZhD2gi`
- title: Audit E2E contract and sites gitignore (@explore subagent)
- started: 2026-09-25T17:40:05Z
- messages: 11
- tokens in/out/reasoning: 10208/3778/3764

---

## (A) END-TO-END CONTRACT

- **TEST FILES / CASES: 58 files / 494 static call sites** (`ls test/*.test.ts`=58; `test:unit` lists only **56** — `test/attach-gate.test.ts` + `test/vault-integrity.test.ts` are on disk, **untracked (`??`) and never run**). 31 `describe` blocks. Static ≠ AGENTS.md's "863 tests/44 suites".
- **STAGE TEST COUNTS: analyzer=1, mapper=4, generator=6** (`grep -rl`; only 1 import line each — `test/integration.ts:9,10`, `security.test.ts:4`, `generate.test.ts:1`).
- **CROSS-STAGE FIXTURE TEST: `test/integration.ts`** (analyzer+generator) — the *only* one. It is browser-gated (`analyse()` at :49) and **absent from `test:unit`**. Mapper imports with neither other stage: **0**.
- **CONSUMED FIXTURE DIRS: `test/fixtures/registry`** (install.test.ts:22), `test/fixtures/sample-plugin.ts` (plugin.test.ts:33,47), `fixture/` (integration.ts:16). All *consumed*. No analyzed/mapped artifact fixture exists.
- **No generator test consumes mapper output** — generate.test.ts:8,17 and acp.test.ts:14 hand-write the map inline.

## (B) sites/ ARTIFACT STATE

- **ON DISK: 0 per-site dirs** (2 entries, 6 files) — **COMMITTED: 6 files, ignored: 0** (`git check-ignore` → "NOT IGNORED" for all six; `git diff HEAD -- sites/` empty).
- These are `test/generate.test.ts:11`'s own output (`generate(map, resolve("sites"))`, host `example.test`) — committed build output from a unit test.

- **DOC LINE vs REALITY: `.gitignore` `sites/*/server/` / `AGENTS.md:290` "Never commit … `sites/*/server/`" — CONTRADICTION.** Pattern needs `sites/<x>/server/`; the only output is `sites/server/` (generate.ts:53 takes `outDir` verbatim), so 6 generated files are tracked. `docs/ENGINE.md:33` (`sites/<host>/server/`) is **UNSTATED** — no `<host>` dir exists.

- **TOP DEFECT:** `generate.ts:53` + `test/generate.test.ts:11` — the generator's `outDir` branch skips the per-site nesting the ignore pattern assumes, so every `test:unit` run rewrites tracked `sites/server/*`; the red line in AGENTS.md:290 is unenforceable and currently violated.
