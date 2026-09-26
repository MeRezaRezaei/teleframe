# Subagent report `ses_f2e106848ffehs8U2hy1QinbR8`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-24T05:42:15Z
- messages: 6
- tokens in/out/reasoning: 63892/8811/0

---

NEXT GOAL: Ship the open-source community/contributor launch — a discoverable, external-facing "add a site package" pathway (CONTRIBUTING.md end-to-end workflow + PR template + README Contributing section + OSS surface polish) so strangers and other AI agents can build site packages and "i can make a place in opensource globally".

Verbatim slice (the standing, never-resolved ask):
- :336 "we should use the work of comminity for making publishing apps that are ones who made it it can have its owne pacakge for each site or set of sites that the tool provide actions of them as api call so the design should let people make these thigns for it and install the thing i dont know is it good to make plugins or make it officilal or make a repository where people can send preview to let me add the app they make"
- :346 "i dont know how to present or manage or do the external people giving my work site specific feutures like what should they do? should i make external commiunity for it should i make a new repo that only lands the results of ai mapings? or is there another way i am not aware of?"
- :313 "i can get the people attention to my package so they want to use it forexample as working with gmail agent without paying for google ai plan they come and install it for themselfes so i can make a place in opensource globally without spending a cent"
- :1970 "i think it was just the begining"

Why not covered by GOALs 1-22: the user asked how external people contribute site packages/features — that question was never answered as a deliverable. GOAL 10/11/12 synced agent-facing docs INSIDE the team's workflow (AGENTS.md "When adding a site"), GOAL 14 shipped release hygiene (LICENSE/SECURITY.md/CHANGELOG/releases), GOAL 21 shipped production-truth + UNLOCK.md, GOAL 19 built ONE extension tile (gmail) but not the mechanism. Measured on the repo today: CONTRIBUTING.md exists (51 lines) but covers only setup/verify/layout/conventions — NO add-a-site workflow, no link to the real how-to (AGENTS.md bullet), no UNLOCK/honesty-matrix mention; README has no Contributing section and no link to CONTRIBUTING.md; no PR template (only bug/feature issue templates), no CODEOWNERS; no npm-version badge, no FUNDING.yml/CODE_OF_CONDUCT.md. GOAL 22 is parked (attach seam, user action) and is NOT re-extracted. OmniRoute stays paused (:1952). Per the :308/:313 stealth constraint, the public surface must never advertise the OmniRoute trick.

Success criteria, in the verbatim's terms ("they come and install it for themselfes" / "is there another way i am not aware of" / "just the begining"):
1. The community pathway is external-discoverable and complete: CONTRIBUTING.md gains a copy-paste "Add a site/package" workflow mirroring the real repo shape (analyze site -> package under capabilities/<id>/ manifest+profile+recipes+session.lock+CAPABILITIES.md+metadata -> runner in src/capabilities/<site>.ts -> /capability/<site> route in http.ts -> builtin profile entry -> capture/lock -> live-verify -> registry sync -> docs), each step mapped to an existing real package's files so it is proven-not-aspirational; README gains a Contributing section linking it; .github/PULL_REQUEST_TEMPLATE.md ships a checklist of the same steps + the honesty red lines (never claim verified without a live round-trip; gate-caps honest loginGated; probe scripts delete-after-use). Meets "i dont know ... is there another way" — yes: a documented in-repo contribution path.
2. OSS-surface polish without spending a cent: README gains the npm-version shield (plus any header/badge polish) so the npm page presents a launcher-grade repo; missing community conventions added where cheap (e.g. FUNDING.yml placeholder or CODE_OF_CONDUCT.md if aligned); the attach-class per-site docs get the UNLOCK.md back-link (closes GOAL 21 ruling #3); grep proof that the public surface (README/CONTRIBUTING/templates/issue text) contains no OmniRoute-coupling disclosure beyond what HEAD already carries (:313/":308 "one should not know about my trick").
3. Verified real + green: the CONTRIBUTING.md flow is walked against an existing package (map every prescribed artifact to an actual file, e.g. gmail or duckduckgo) and where a step cannot be done externally (capture/login-bound) the doc names the honest blocker, exactly like the two-step unblock; gates: npx tsc --noEmit, npm run build, npm run test:unit 595+, a green GitHub Actions run on origin/main (GOAL 20 pattern, not box-local), committed + pushed; zero capability claimed verified without its live round-trip.
