# Subagent report `ses_f2dc74a57ffeMtRpRg7jG2OGyR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-24T07:02:07Z
- messages: 14
- tokens in/out/reasoning: 314264/11936/1698

---

NEXT GOAL: Make ui2api-registry's own public landing a real install-on-arrival front door — replace the fabricated `ui2api registry` / `ui2api hub pull` instructions with the real `ui2api install <site>` / `install --catalog` path, fix the 30→32 catalog count, and publish the flagship gmail package GOAL 19 never synced, so the "repo that only lands the results of ai mapings" actually installs for a stranger.

VERBATIM SLICE: "i dont know how to present or manage or do the external people giving my work site specific feutures ... should i make a new repo that only lands the results of ai mapings ? or is there another way i am not aware of?" (:346, 2026-08-29) — plus the standing registry rule :1555 "the registery really becomes the registery first" and :1688 "push to both ui2api and its registratry all the latests changs and updates".

WHY NOT COVERED BY GOALs 1-24 (measured 2026-09-24, git registry HEAD 57649a9): GOAL 23 answered the :346 question on the CONTRIBUTE side (ui2api-repo CONTRIBUTING + PR template), GOAL 24 fixed `ui2api install` in the ui2api repo (cli.ts + README/ONBOARDING §12) — NEITHER touched the registry repo's own README/CONTRIBUTING, which a stranger lands on first. Verified stale in the actual files: README.md "Using the registry" documents `ui2api registry` and `ui2api hub pull <site-id>` — both commands live in cli.ts usage, neither exists (measured `tsx src/cli.ts`: real path is `install <host>` / `install --catalog` / `hub` / `hub publish` / `hub run`); the landing tree claims "…30 sites" when index.json and packages/ both hold 32, and CONTRIBUTING.md:20 repeats the nonexistent `ui2api registry`. GOAL 16 (last registry content sync) predates gmail; GOAL 19 shipped the flagship gmail package locally (full v2 metadata.json, verified:false auth-walled) but its mission-plan step 4 "Sync to ui2api-registry" was never executed — `ui2api install gmail` on the public registry today fails "no package gmail in the registry catalog". This is the one remaining slice of the :336/:346 community thread the task probes, and it is the only outer-repo surface no goal ever wrote to.

SUCCESS CRITERIA (in the verbatim's terms):
1. "a new repo that only lands the results of ai mapings" installs for a stranger — ui2api-registry README "Using the registry" + CONTRIBUTING.md re-point to the REAL commands (`ui2api install <site>`, `ui2api install --catalog`, + honest `ui2api hub` description), zero fabricated commands (grep proof: no `hub pull`, no `ui2api registry`), and the site-count claim matches index.json (32) — verified against actual cli.ts usage, not aspirational.
2. "the registery really becomes the registery" — the gmail package (GOAL 19, the :313 "working with gmail agent without paying for google ai plan" pitch) is pushed into the git registry as packages/gmail/ + an index.json entry (publishedAt 2026-09-23, trust unreviewed, verified:false kept honest), `scripts/validate-registry.mjs` passes 32/32 → 33/33 clean, and `ui2api install gmail` resolves from the public registry into a package the daemon's /registry serves (5 `<site>_<capability>` tools) with no 404/no-package error.
3. Green + honestly proven — a fresh-clone install following the landing's own documented commands (`install --catalog` lists gmail, `install gmail` lands it, promptd /registry emits it) proves a stranger's loop end-to-end against the real repo, local gates (tsc/build/test:unit 599+) stay green on ui2api HEAD, the registry push lands on master (parent 57649a9) with validator green, committed + pushed to BOTH repos per :1688; gmail's verified flag is never flipped without a live round-trip (auth-wall two-step from GOAL 19/UNLOCK.md stays the honest state).

Collision note: read verbatim.md (1989) + verbatim-goals.md (345) in full myself, ran one explore child on the registry landing, then re-verified every claim directly (README/CONTRIBUTING/index.json/packages/validator + `tsx src/cli.ts` help + gmail metadata). No further spawns — children would duplicate already-read material (GOAL 23 ruling #4 precedent). FOLLY-checked the other candidates: duckduckgo_chat ERR_CHALLENGE stays a measured site-side flakiness ruling (GOAL 13 headed proof stands; only re-attempted inside this goal's install round-trip, never a new goal); :1550 per-language packages and :1520 friction-metadata are partially shipped (langgen, measured blockers) and non-blocking.
