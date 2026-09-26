# Subagent report `ses_f3ba9faa4ffe0rSRq1F1oc7U82`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Env recon for live indexed call (@general subagent)
- started: 2026-09-21T14:19:26Z
- messages: 9
- tokens in/out/reasoning: 72213/2865/0

---

**REPORT (recon-17)**

**(a) ONE site: `gemini.google.com`** — vault session `data/sessions/gemini.google.com/merezarezaei@gmail.com/`; page exposes real window roots (`WIZ_global_data`, site RPC handlers) and the fold #6 gemini PONG precedent (gemini-rpc.ts, batchexecute via page) already proved logged-in reachability from that snapshot.

**(b) Attach-port:** NO — `ss` shows nothing on 9222; running Chrome (v152, PID 2446450) lacks `--remote-debug-port`, so no `connectOverCDP` candidate. promptd NOT running (no listener on 9797).

**(c) Incantation (gemini):** `UI2API_CHROME=1 UI2API_HEADED=1 DISPLAY=:20 npx tsx src/cli.ts prompt "…" --site gemini` — Xvfb exists, sockets X0/X10/X20 live, real profile epoch available; snapshot replayed automatically. Must go through `launchBrowser()` (src/runtime/browser.ts:112, only launcher).

**(d) jsIndex:** NOT set anywhere — only the `jsIndex?: {root,method,args}` interface (profile.ts:38) + `probeJsIndex()` driver hook (driver.ts:213) + `execJsFunction` (js-exec.ts:103). Ready to receive a captured `window.<root>.<method>`; none shipped yet.

Status appended: `docs/verbatim/wave-17-status.md` (created with header).
