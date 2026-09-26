# Subagent report `ses_f2c575b5dffeW8xizMCAJLTU18`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c585f48ffeRu8xgNiqNZnIHP`
- title: Probe CLI listing subcommands (@explore subagent)
- started: 2026-09-24T13:43:59Z
- messages: 7
- tokens in/out/reasoning: 12111/2280/0

---

- Top-level command list (switch on $1, src/cli.ts:866-938): hub (bare|publish|run), analyse, generate, serve, remap, package, langgen, install (incl. --catalog), plugin serve, profile (capture|ingest|scan|import|add-all|list|capabilities), prompt, promptd, proof, live-proof. Anything else prints inline help (default branch, lines 940-957).

- Sites/models/status listing at CLI level: NO top-level `sites`, `models`, or `status` subcommand exists. The ONLY sites listing is `prompt --sites` (cli.ts:356-362, iterates defaultChatProfiles() with id/padEnd + loginRequired + defaultSiteId()). Closest relatives: `install --catalog` lists registry catalog; `profile list <host>` lists stored sessions (not sites); `profile capabilities <host>` lists a host's capabilities. Daemon status is only reachable via HTTP (GET /status on the running promptd, http.ts), not the CLI. AGENTS.md's "npx tsx src/cli.ts prompt --sites" matches what the help advertises (line 956).

- `shown` derivation (cmdPromptd, cli.ts:436-437): `const shown = profiles ? profiles.map((p) => p.id).join(", ") : defaultChatProfiles().map((p) => p.id).join(", ");` then printed as `sites: ${shown}`. When `--site` given, `profiles` is that single resolved profile (line 427) — banner shows exactly what the daemon serves. When absent, `defaultChatProfiles()` (src/prompt/registry.ts:248-257) is a LIVE fresh merge: builtin catalog (listProfiles) + every installed chat-shaped package (listInstalledPackageIds() reading capabilities/<id>/manifest.json on disk, resolvePackagedProfile + isChatShapedProfile gate, builtin id authoritative), returned as Map values. Verdict: FRESH merged set at daemon start, not stale/hardcoded — same canonical source as GET /sites and /v1/models (registry.ts:238-239); a newly installed chat package appears in the banner on next promptd start.

- Other CLI gap: `langgen`, `proof`/`live-proof`, and profile subcommands scan/import/add-all/list/capabilities are implemented but MISSING from the inline help (cli.ts:940-956), and the help's promptd line advertises only "POST /prompt, GET /sites, GET /health" — omitting GET /status, GET /registry, GET /capabilities/<site>, POST /capability/<site>, GET /accounts that http.ts actually exposes.
