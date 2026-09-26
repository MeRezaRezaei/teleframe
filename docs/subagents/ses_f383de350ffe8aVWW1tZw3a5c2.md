# Subagent report `ses_f383de350ffe8aVWW1tZw3a5c2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Live-verify Google AI Mode (@general subagent)
- started: 2026-09-22T06:16:22Z
- messages: 43
- tokens in/out/reasoning: 106660/32711/0

---

**GOAL 4 verdict: AUTH-WALLED** (signed-in feature gate, not the `emsg=SG_REL` JS-wall). Evidence → `/ott/ui2api-work/google-ai-mode-verdict.json` (66 KB, includes raw per-query runs). No repo files touched (`git status` clean apart from pre-existing `docs/verbatim-goals.md`).

**Session reality**: gemini vault cookies (.google.com SID/NID/3PSIDTX/HSID, captured 2026-09-16) ARE sent and read — consent wall disappears vs anonymous control — but Google does **not** treat the request as signed-in: homepage `/search` and `myaccount.google.com` (→ redirects to `accounts.google.com/v3/signin/identifier`) all render unsigned-in. No account chip, top-right "Sign in".

**Per-query** (attach 9222, fresh context, `injectSnapshot` of gemini snapshot, profile's own urlTemplate+selectors):
- control (anonymous): consent wall, no answer, 0 citations, 35 s stable.
- `open-source license 2026`, `state of AI agents`, `probability of heatwave 2026` (+60 s deep-dive): AI Mode tab chrome + organic Web results render; **AI answer `[data-attrid="ai_web_answer"]`/`.Ants3c`/#via-container never appears**; no "Generative AI is experimental", no "View sources", no interesting jsname, placeholder = generic "Search" (not "Ask anything…"), 0 citations, fully stable to 60 s.

**Session fix**: the gemini snapshot does **not** suffice — aliasing/copying it as `www.google.com` is proven wrong. Google gates AI Mode answers to genuinely signed-in sessions. Required: a fresh `ui2api profile capture "https://www.google.com" --login` from a browser where the account is really signed in (homepage shows the account chip), placed at `data/sessions/www.google.com/<slug>/state.json` (driver resolves by host `www.google.com`; no code change). The attached Chrome's own profile is also signed out — no capturable session on this box yet. `UI2API_ATTACH_PORT` on a signed-in Chrome yields a default-context session, not a portable snapshot.

**metadata.json recommendation**: keep `verified:false`, `session.lock.json locked:false`; update `siteVersion` note to "AI Mode answers are signed-in-only" and don't claim selectors verified until a signed-in live round-trip exists.
