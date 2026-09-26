# Subagent report `ses_f2df16418ffeCWcYR81zlmf52Q`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-24T06:16:07Z
- messages: 19
- tokens in/out/reasoning: 130215/13305/0

---

NEXT GOAL: Make the community-install loop real — "they come and install it for themselfes": a working, documented, live-verified end-user `ui2api install <site>` path against the real public ui2api-registry, with discovery via its index.json catalog, the pinned 404 pair fixed, and an honest install→serve→dispatch round-trip proof.

Verbatim slice (docs/verbatim.md):
- :313 "i can get the people attention to my package so they want to use it forexample as working with gmail agent without paying for google ai plan they come and install it for themselfes so i can make a place in opensource globally without spending a cent"
- :336 "it can have its owne pacakge for each site or set of sites that the tool provide actions of them as api call so the design should let people make these thigns for it and install the thing"
- :346 "should i make external community for it should i make a new repo that only lands the results of ai mapings ? or is there another way i am not aware of?"

Why not covered by GOALs 1-23: GOAL 5/18 installed THE PLATFORM (npm i -g ui2api), not a community site package. GOAL 16 synced records INTO the registry repo (supply side). GOAL 23 answered the :336/:346 mechanism question only with the CONTRIBUTE half (CONTRIBUTING.md + PR template + "they build packages") — its criteria never touch the install command, an end-user install-from-community UX, or proving a contributed package actually installs; it recorded hub/mirror as an operator seam. Measured 2026-09-24, the demand side is BROKEN and suite-invisible: `ui2api install <host>` (cli.ts:235 + http.ts:824, hard-coded branch `main`) → metadata.json 404 (repo default branch is master); even on master, `action-map.json` 404s (the registry carries the modern per-site layout metadata/manifest/profile/recipes/session.lock/CAPABILITIES — no action-map). test/install.test.ts mocks only its own fixture http server in the exact shape install.ts expects, so the real-registry drift passes 595/595 unnoticed. No end-user-facing doc describes install-from-community anywhere.

Success criteria:
1. "come and install it for themselfes" — `ui2api install <site>` truly works against the real registry: installPackage re-pointed to the actual layout (default branch master; consume the modern package shape instead of the 404-fabricating metadata+action-map pair), landing a package `ui2api serve <site>` actually serves. A mechanical test installs from the REAL repo's shape and one test pins a live fetch of index.json/metadata resolving (branch-correct), so the 404 drift can never hide behind green suites again.
2. "new repo that only lands the results of ai mapings" becomes end-user discoverable + documented — README + ONBOARDING gain a copy-paste "install a community site package" section (`ui2api install <site>` + `--registry`/UI2API_REGISTRY_URL) with the registry's index.json catalog (installable sites + trust before install); `install` added to `ui2api --help`/usage like add-all was in GOAL 10.
3. Verified + honest + green — a real end-to-end proof without fabricated traffic: install a real registry package (e.g. duckduckgo, anonymous, no vault) from the public mirror into a clean temp data-dir, boot the installed artifact, dispatch a capability round-trip ok:true (or honest login-gated/measured reason) with proof id; gates tsc/build/test:unit green + a green GitHub Actions run on origin/main; committed + pushed; nothing claimed installed/verified without its live round-trip (honesty red line).
