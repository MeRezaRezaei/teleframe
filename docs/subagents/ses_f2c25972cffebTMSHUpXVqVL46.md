# Subagent report `ses_f2c25972cffebTMSHUpXVqVL46`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c26476affetLbIEnnM8WYNoo`
- title: Probe a: cli.ts help truth (@explore subagent)
- started: 2026-09-24T14:38:21Z
- messages: 6
- tokens in/out/reasoning: 121432/1352/454

---

**Verdict: BELOW threshold** — the core claim is false; the help text already documents every promptd route.

(1) **Help subcommands** (`src/cli.ts:943-959`): lists analyse, generate, serve, remap, package, install/--catalog, hub(+publish/run), plugin serve, profile capture/ingest, prompt, promptd, prompt --sites. MISSING from help: `profile add-all/scan/import/list`, `langgen`, `proof`/`live-proof` (all real, `cli.ts:870-940`).

(2) **Promptd routes**: help line 958 names **all 10** (`POST /prompt, POST /capability/<site>, GET /sites, GET /registry, GET /accounts?site=, GET /capabilities/<site>, GET /v1/models, POST /v1/chat/completions, GET /status, GET /health`). Banner (`cli.ts:440-442`) names 8 — omits `/capabilities/<site>` and `/health`.

(3) **README**: has analyse/generate/serve/install/hub/plugin/profile/prompt/promptd (`README.md:96-491`) but **omits `remap`, `package`, `langgen`, `proof`**.

Fix = tiny help/banner/README text addition, not a mission.
