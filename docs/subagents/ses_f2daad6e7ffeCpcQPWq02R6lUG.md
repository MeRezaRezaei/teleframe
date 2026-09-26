# Subagent report `ses_f2daad6e7ffeCpcQPWq02R6lUG`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dac8e85ffeh6YOu95LNcYwWh`
- title: Phantom command grep both repos (@explore subagent)
- started: 2026-09-24T07:33:11Z
- messages: 18
- tokens in/out/reasoning: 54643/11678/774

---

## Verification basis
Real CLI set extracted from `src/cli.ts` switch (lines 843–940) + usage block + `src/registry/install.ts`: `analyse`, `generate`, `serve`, `remap`, `langgen`, `package`, `install`(+`--catalog`), `plugin serve`, `hub`(+`publish|run`), `profile capture|ingest|scan|import|add-all|list|capabilities`, `prompt`, `promptd`, `proof|live-proof`. Default registry branch = `master` (`install.ts:20`), confirmed against `/tmp/ui2api-registry` (on master).

## Findings

| File | Quoted command | Verdict | Note |
|---|---|---|---|
| docs/UNLOCK.md:49 | `ui2api profile capture "https://<site>" --login` | **MISMATCH** | `--login` never read by `cmdProfileCapture` (only `cmdAnalyse`). Real flags: `--assist/--identity/--data-dir`. |
| capabilities/README.md:124 | `ui2api profile capture "https://www.google.com" --login` | **MISMATCH** | same phantom flag |
| /tmp/ui2api-registry/packages/adapta/CAPABILITIES.md:51 | `ui2api profile capture "https://<resolved-domain>" --login` | **MISMATCH** | same |
| /tmp/ui2api-registry/packages/araprat/CAPABILITIES.md:75,93 | `ui2api profile capture https://www.aparat.com --login` | **MISMATCH** | same |
| /tmp/ui2api-registry/README.md:20-40 | `install --catalog`, `install <site-id>`, `promptd`, `hub`, `hub run/publish` | REAL | GOAL 25 scrub holds |
| /tmp/ui2api-registry/CONTRIBUTING.md:20 | `ui2api install --catalog` | REAL | |
| /tmp/ui2api-registry packages deepseek/kimi/grok/gmail/youtube/google-ai-search | `proof --site X`, `analyse grok --login`, `add-all --known` | REAL | |
| README.md | `analyse/generate/serve`, `install --catalog`+`install duckduckgo`, `hub --port 8787`, `hub publish --mirror`, `hub run --acp`, `profile capture --assist [--identity]`, `profile capabilities <host> [--account email]` | REAL | |
| docs/ONBOARDING.md:277,380–392 | `plugin serve`, `install <site>` (+ "master" branch claim) | REAL | usage arg is `<host>` — naming variance only |
| docs/AUDIT.md:75 / verbatim-goals.md:36,88 | `profile list <host>`, `langgen --lang php` | REAL | |
| verbatim-goals.md:347–350 | `ui2api registry`, `ui2api hub pull` | defused | quoted ONLY as falsified records inside GOAL 25's why-not-covered — not live claims |
| Env vars (both repos) | `UI2API_ATTACH_PORT/REGISTRY_URL/PROMPTD_TOKEN/HUB_TOKEN/CHROME/HEADED/USER_DATA_DIR/CDP_URL/AUTH_STATE_PATH/AI_SITE/LLM_*/WIGOLO_*` | REAL | every documented var exists in `browser.ts`/`wigolo.ts`/`profile.ts`/`cli.ts` |

## Count & candidate
**Remaining phantoms: 1** (the `--login` flag on `profile capture` — 4 occurrences across both repos; silently swallowed by `parseFlags`). No phantom commands.

Strongest next hygiene goal: **make `profile capture --login` real or scrub it** — UNLOCK.md presents it as the portable-capture path, so either wire `flags.login` into `cmdProfileCapture` (alias for the default headed flow) or delete `--login` from UNLOCK.md + both CAPABILITIES.md files. Runner-up: `langgen`/`proof` are real commands absent from `--help`/landing surfaces.
