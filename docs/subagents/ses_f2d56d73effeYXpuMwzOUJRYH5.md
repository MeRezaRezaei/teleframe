# Subagent report `ses_f2d56d73effeYXpuMwzOUJRYH5`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d57e348ffe41dDxF2QVDgOst`
- title: Scan verbatim 500-1200 for new work (@explore subagent)
- started: 2026-09-24T09:04:56Z
- messages: 6
- tokens in/out/reasoning: 49181/7681/0

---

Research complete. Note: many of your hunt terms actually live OUTSIDE lines 500-1200 — I flag those with their real line numbers.

## In-range (500–1200) findings

- User's own Chrome + its data = "zero bot fingerprint"; user must log in before api/mcp/acp use; keep vision docs updated for other agents → `:534` → Goal: re-archive core as user-Chrome-only, login-first.
- Map listens to site's event-bus chunks, streams answer as AI call; wigolo must expose status/control as API; JS-level predefined site abilities = map core → `:554`/`:559` → Goal: JS-ability map + status API seam.
- "make its dependancies to let us use google search, google search ai mode and gemini usable in my app" → `:539`/`:544` → Goal: wire google-search + AI Mode + gemini.
- Google usage instructions go into the SECOND repo ("use instractions map") → `:549` → Goal: instruction-map repo for google.
- Multiplication proof: real Gemini adds 2 random numbers, compare to computed → `:564`/`:569` → Goal: arithmetic round-trip proof.
- Wigolo must accept configs to run "the same chrome as the user is using" → `:646` → Goal: wigolo config-à-user-Chrome seam.
- No headless; "chrome should not send automation flag"; daemon = brand-new process, attach via chrome-driver/CDP → `:651`/`:656` → Goal: stealth launch+attach, no automation flag.
- Maxun comparison: keep project — "we have the repo of maps for sites that it does not have" → `:673` → Goal: maps-repo-as-moat decision.
- Standby pool: N same-page tabs ready for parallel requests (1→resource max), pool is itself a daemon; sudo OK to "restart chrome", red line = /var/www only → `:749`/`:754`/`:759`/`:764` → Goal: daemonized warm standby pool.
- New window must not kill the last one; fire a window anytime → `:794` → Goal: non-destructive multi-window spawn.
- "find the js functions that is doing the prompt … map them for api" (not DOM pictures) → `:779` → Goal: JS-function index → API map.
- Manage repo: identify + merge all branches, main app working, merge+test → `:991` → Goal: branch hygiene to working main.
- "why my gemini chat history wont get updated" → `:1001` → Goal: real-session persistence (history must update).
- Blockage once-for-all: selenium-style + "copying real profile from chrome or storing profiles and local storage"; full profile ingester from Chrome local DB + cookies into a database → `:1006`/`:1011`/`:1016`/`:1021` → Goal: full profile ingester (DB+cookies→vault).
- New linux user + fresh profile to carry on → `:1108` → Goal: ui2api OS-user isolation.
- Never-ending idle chrome = reckless launch → `:1148` → Goal: Chrome lifecycle management in daemon.

## Hunt terms NOT in 500–1200 (exact locations)

- **ChatGPT**: absent from verbatim.md entirely. Project docs: scaffold caps `chatgpt_chat/conversation_crud/web_search/upload_attach/artifacts/gpts/voice` (`docs/function-api-ui-map.md:220-223`); site walled "decrypt-limited portal v20" (`ONBOARDING.md:60,85`).
- **kimi Extra Long / plans**: not in raw chat; `docs/UNLOCK.md:126-136` — `kimi_long_context` is "plan-gated, NOT a Chrome trick" (Max plan; "An attached Chrome does not unlock a plan gate"). Kimi+hy3 capability asks sit at `verbatim.md:1423`/`:1520`/`:1572`/`:1594`.
- **Map repo / core app / language packages (laravel, php)**: `:549` (in-range, above); the bridge ask "core packages repository… same map package for core and e.g. laravel… function call in any language" = `:1550` (shipped as `langgen --lang php`, `verbatim-coverage.md:36`).
- **Studio**: not in verbatim.md; only "full studio + posting needed" in `ledger.md`/`HANDOFF.md`.
- **Community / plugins / install / open-source placement**: `:336` (plugins vs official vs preview repo) and `:346` ("external commiunity… repo that only lands the results of ai mapings?") — both ~Aug-29, outside range.
- **Npm / 1.0 / credit-as-owner**: `:444-470` npm E404 block; `:475` "before publishing make sure we are in version one… make sure it will work for gemini" (25 lines above range); credit ask `:106`; MIT-package plan `:313`.
- **Stealth "no one must know my trick in omni route"**: `:308` and `:313` (out of range → surfaces: public repo surface must stay grep-clean of "omni", `verbatim-goals.md:325/333`).
- **Crash/restart/token**: crash→handoff ask `:1877`; "i bought unlimited token" `:1832`; bearer gate `UI2API_PROMPTD_TOKEN` only in `AUDIT.md:57`, not user chat.

No files written.
