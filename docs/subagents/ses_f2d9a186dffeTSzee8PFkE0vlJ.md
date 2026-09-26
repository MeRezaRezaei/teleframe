# Subagent report `ses_f2d9a186dffeTSzee8PFkE0vlJ`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d9e2d44ffeMkGPUVQNQat7LO`
- title: Audit registry repo docs (@explore subagent)
- started: 2026-09-24T07:51:28Z
- messages: 8
- tokens in/out/reasoning: 71504/8644/0

---

All checks complete. Compiling the report.

---

## Registry audit report — /tmp/ui2api-registry (master @ 17290e6)

**PHANTOM_COMMANDS**: none at verb level — every `ui2api <verb>` seen (profile, analyse, proof, install, promptd, hub, add-all) is real. Only phantom *flag*: `profile capture ... --login` (the one being rewired), 7 occurrences (below). No `hub pull`, no `ui2api registry`, no unknown verbs.

**LOGIN_SITES**
- `profile capture ... --login` (7, 5 files): adapta/CAPABILITIES.md:51 · google-ai-search:23 · gmail:87 (`npx tsx src/cli.ts profile capture ... --login`) · araprat:75 · araprat:93 · araprat:103 · youtube:111-112 (multi-line backtick). Plus abbreviated youtube:138 "portable `capture --login`".
- `analyse ... --login` (1): grok/CAPABILITIES.md:24. (No landing doc mentions `analyse --login`.)

**REGRESSION_CHECK**: `hub pull|ui2api registry|\.\.\.30` → **0 hits** repo-wide (rg exit 1). README says "…33 sites" — consistent with index.json.

**LANDING_FILES**: 3 — README.md, CONTRIBUTING.md, NORMALIZED.md. `packages/*/CAPABILITIES.md` = **33**; 5 mention `profile capture ... --login` (adapta, araprat, gmail, google-ai-search, youtube), 1 mentions `analyse ... --login` (grok).

**OTHER_STALE**
- CONTRIBUTING.md:36 `node scripts/migrate-local.mts` — `.mts` won't run under plain `node` (needs loader/tsx). Script exists but invocation suspicious.
- NORMALIZED.md:46 "validate-registry.mjs untouched (32/32 unchanged)" — stale count vs 33 packages; header says "Fold #16 (GOAL 16, 2026-09-23)" while HEAD is GOAL 25.
- gmail:87 leaks dev-repo `npx tsx src/cli.ts` invocation form into registry docs.
- No `main`-branch or `action-map.json` mentions anywhere. README install/catalog/hub/promptd claims all match the real CLI (`install --catalog`, `hub run|publish`, bare `hub` = server).
- Out-of-scope note: `--login` saturates JSON package files (manifest/profile/session.lock across ~30 packages, e.g. chatgpt, claude, kimi, venice, zenmux, codex) — relevant to parent's scrub-vs-keep decision, not counted above.

**index.json site count**: **33** entries (matches 33 package dirs, 33 CAPABILITIES.md).
