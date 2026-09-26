# Subagent report `ses_f35a5fe5dffeKAUcKo2E4UOsaV`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 34 (@general subagent)
- started: 2026-09-22T18:21:31Z
- messages: 15
- tokens in/out/reasoning: 51368/8486/0

---

Goal 34

Title: Fix silent inbound-tag drop in /api/user_template — reject unknown tags like /api/hosts, and lock the router's HTTP contract (G25-style)

Verbatim slice: "then we are going to make more things in this project … let's start" (bounded by lab-only "you must do it all in this server and it is a lab for you").

Reality:
- crud.create_user_template/update_user_template (crud.py:1177-1246) filters template tags against `ProxyInbound` rows and commits whatever matches — a typo/bogus/stale inbound tag is silently discarded: POST /api/user_template returns 200 with the submitted inbounds absent/empty. The sibling /api/hosts path 400s ("Inbound X doesn't exist", system.py:92-96) for the same input class. No test drives this CRUD or the HTTP router (grep: zero).
- G33 just changed UserTemplate.name — the router's contract is freshly mutable and still has no HTTP coverage; the rest of the pool (modify_core_config no-rollback, loose 3-32 phrasing, admin/system routers) stays report-only per rounds 26-28.

Success criteria:
1. `tests_user_template_contract.py` drives the REAL router via TestClient + get_db/Admin overrides (G25 seam): sudo gating on write vs non-sudo read; POST 200 / 409 duplicate / 422-when-65-char-name (G33 bound); GET-by-id, PUT, DELETE 200 / 404; list pagination; response `inbounds` echo of valid tags.
2. POST/PUT with a non-existent inbound tag → 400 detail "Inbound … doesn't exist" (parity with /api/hosts) with **zero rows committed** (DB assert, no 500, no silent-drop); valid+unknown mix → 400; all-valid → 200 + tags echoed. No test locks the old silent contract. App/ delta minimal (crud guard raising before db.add + router ValueError→400), `py_compile` clean.
3. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (441+N) passed, 0 failed, 0 app-code warnings; no node/remote/git ops; Goal 34 marked [x] with evidence.

Justification:
- Same bug family as the two bugs already fixed this cycle (omitted-proxies silent wrong row; active-next) — operator input silently warped at commit is user-facing, reproducible, not cosmetic.
- The last uncovered HTTP router, whose underlying model just changed (G33) — contract locking is timely, not diminishing coverage.
- Purely local, strongly gated (441-test suite), no nodes/remote.
