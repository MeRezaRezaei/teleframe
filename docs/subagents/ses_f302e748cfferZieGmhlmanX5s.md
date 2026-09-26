# Subagent report `ses_f302e748cfferZieGmhlmanX5s`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T19:50:11Z
- messages: 13
- tokens in/out/reasoning: 123091/16670/0

---

NEXT GOAL: Production-truth docs pass + user-facing unblock playbook — scrub the stale claims the shipped surface still carries from GOALs 14/20's allow-list ("Node 20+" ONBOARDING row, README's "not published to npm yet" banner against the live 0.1.0/0.1.1/0.2.0 publishes, the stale 340+-tests count, package-lock root engines >=18.19.0/0.1.0) and ship ONE consolidated end-user page that turns every attach/plan/login-bound capability (gmail 5 caps, google-ai-search, youtube posting+transcript, gemini_search_toggle, kimi Extra Long, tencent 8 no-UI caps) into a copy-paste "your real Chrome, attached" path.

Verbatim slice (docs/verbatim.md:1986): "ok good lets just continue the porject add this to verbatims and start new phases as the backgorund works and since its a big app i need you to do zero to sell for it go do whatever makes it better and audoit and become rady for production" — reinforced by :534 "storing my vision docs updated to make sure rest of ai working on this will know it too" and the GOAL 20 left-open flag in the index: "docs/ONBOARDING.md:23 'Node 20+' row … flagged here for the next docs pass to change to 'Node 22.13+'".

Why not covered by GOALs 1-20: GOAL 14 audited the README verified-matrix but never touched the "ui2api is not published to npm yet — install from source" banner (verified still live at README.md:83 against the real npmjs 0.2.0 publish) or the "30 hermetic unit-test files (340+ tests)" count (README.md:113; suite is 595/595); GOAL 20 explicitly deferred ONBOARDING:23 "Node 20+" and the package-lock root engines (>=18.19.0, root version 0.1.0) "for the next docs pass"; GOAL 11 wrote the two-step unblock only into per-site capabilities/*/CAPABILITIES.md (gmail:70, youtube, google-ai-search) — no consolidated USER-facing attach playbook exists (docs/ has only AUDIT/ENGINE/ONBOARDING/STEALTH/TROUBLESHOOTING/VISION/function-api-ui-map/verbatim-*; ONBOARDING §8 lists the UI2API_ATTACH_PORT knob, never a "so I can use gmail/YouTube posting/AI Mode" one-page path).

Success criteria in the verbatim's terms:
1. "rady for production" truth — grep over the shipped docs shows zero claims the code/ship-state contradicts: "Node 20+" replaced with the real floor (>=22.13.0, matching engines + CI node 24), the README npm banner replaced with the actual install path (published 0.2.0+ on registry.npmjs.org), test counts accurate (595/595), package-lock root engines aligned or explicitly ruled inert; AGENTS/CHANGELOG consistent; push lands a green GitHub Actions run (the GOAL 20 proof pattern, not box-local).
2. "do whatever makes it better" — a single user-facing unblock playbook (docs/UNLOCK.md, linked from ONBOARDING §8 and README) gives one copy-paste path to attach the user's real Chrome (google-chrome --remote-debugging-port=9222 → UI2API_ATTACH_PORT=9222 promptd) and per-capability unlock steps for gmail / google-ai-search / youtube posting+transcript / gemini_search_toggle / kimi Extra Long / tencent dead-route caps, each matching the MEASURED GOAL 15/19 blocker (never a fabricated unblock); where the user's session is attachable this fold, at least one unblocked round-trip ok:true is recorded with a proof id.
3. Honest matrix + gates — tsc --noEmit, npm run build, npm run test:unit (595+) all green, committed + pushed to origin/main; every site in the playbook carries its true status from the verified matrix (live-verified / honest-BLOCKED with measured reason), zero overclaim, no capability declared unblocked without its live round-trip.
