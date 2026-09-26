# Subagent report `ses_f2de72c5bffex2zsxRqTfVYmN7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Fix community-install loop (@general subagent)
- started: 2026-09-24T06:27:17Z
- messages: 108
- tokens in/out/reasoning: 425172/79416/602

---

GOAL 24 is done, verified, and pushed.

**Fixed:** both pinned 404s — `installPackage` now consumes the real registry contract (default branch `master`; `index.json` catalog → modern `packages/<site>/` shape; `action-map.json` never fetched/written; `manifest.id` validated), and `cli.ts` defaults `main`→`master` everywhere (install + hub).

**Shipped:** `ui2api install --catalog` discovery, promptd serve guidance, README + ONBOARDING §12 docs, and a rewritten `test/install.test.ts` that installs from a verbatim copy of the real repo's index.json + duckduckgo package (fixture in-repo), pins branch-correct resolution, and includes an env-gated live-registry test.

**Proof** (`G24-install-muf6hso4`, ledger + verbatim-goals flipped):
- Live: `install --catalog` → real 32-site master catalog; `--registry …/main` → corrective master hint; `install duckduckgo` → materialized the real package.
- Wire: fresh promptd → `/registry` served duckduckgo (33 pkgs, 6 tools) → `POST /capability/duckduckgo duckduckgo_web_search` → **ok:true, ui.toggle, read-back "Remove Web Search chip present"** through a real browser.
- Honest partial: `duckduckgo_chat` → ok:false twice (ERR_CHALLENGE/consent wall) — never fabricated. No `data/` touched.

**Gates:** tsc/build clean, unit 598+1 skip / 0 fail (=599), `INTEGRATION OK`, CI [35967172296](https://github.com/MeRezaRezaei/ui2api/actions/runs/35967172296) **success** on `0465830`.
