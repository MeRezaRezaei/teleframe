# Subagent report `ses_f2dc6fda1ffeyxbj57XCljzK9T`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dc74a57ffeMtRpRg7jG2OGyR`
- title: Survey ui2api-registry landing (@explore subagent)
- started: 2026-09-24T07:02:26Z
- messages: 13
- tokens in/out/reasoning: 132427/6515/271

---

## Registry public-surface findings (ui2api)

**1. Public surface.** The registry is an external git repo, `https://github.com/MeRezaRezaei/ui2api-registry` (branch `master`; local clone `/tmp/ui2api-registry`, HEAD `57649a9`). Root: `README.md`, `CONTRIBUTING.md`, `NORMALIZED.md`, `index.json` (catalog, 32 sites), `packages/<site>/` (32 packages), `scripts/validate-registry.mjs`, `.github/workflows/validate.yml`. Local machine endpoints are separate: daemon `GET /registry` (`src/prompt/registry.ts`) and self-hosted hub `GET /` = admin page "UI2API Hub" (`src/hub/ui.ts` — packages table, publish/review forms; operator-facing, not outsider-facing).

**2. Landing README exists.** Quotes: "Community **site-as-API packages** for UI2API"; packages are "the map between a site and the functions UI2API exposes for it"; `metadata.json` carries a "machine-checkable `verified` record (`since`, `evidence`, `via`)… absent or `false` means the site is **not** verified". Install: "`ui2api registry` / `ui2api hub pull <site-id>`" — **stale**: no such commands in `src/cli.ts`; real path is `ui2api install <site>` / `install --catalog` (README.md:111-130, ONBOARDING.md:380-400). No site table or verified badges on the landing; `index.json` carries only version+trust (4 reviewed: deepseek/gemini/kimi/tencent-aistudio). Tree says "…30 sites" (now 32).

**3. Generation.** Developer-synced git pushes from local `capabilities/` (ledger.md folds #14/#16), validated by `validate-registry.mjs` + GitHub Actions; not auto-generated (no push job in ui2api CI).

**4. Verdict.** **Partial**: a human landing repo exists and explains package semantics, but install commands are stale, and per-site status lives only inside each `metadata.json` — the landing is a pointer, not an "ai mappings results" showcase.
