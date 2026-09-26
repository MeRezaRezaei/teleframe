# Subagent report `ses_f373fc625ffeHrGwnUaI4oq7kF`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 23 (@general subagent)
- started: 2026-09-22T10:53:56Z
- messages: 5
- tokens in/out/reasoning: 163464/3450/51

---

**Goal 25 — Admin user HTTP API contract tests (TestClient, app/routers/user.py front door — the last uncovered layer)**

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by lab-only: "you must do it all in this server and it is a lab for you."

**Reality:**
- Suite = 395 green over 19 files, but zero test touches `app/routers/user.py` (grep empty) — the admin API has NO HTTP-layer coverage; every goal so far is seam/unit level. `tests_subscription_router.py:87/236/365` already proves the TestClient+dependency_overrides pattern, so the mechanism exists.
- Ledger fix candidates (username error text user.py:105 vs `\w` regex :16, omitted-`proxies` default bypass, `UserTemplate.name` unbounded, `get_x25519 {}` KeyError, dead `add_user`) are cosmetic or behavior-changing-for-marginal-value — not worth app-code risk under the 395 gate; keep for the report.

**Success criteria:**
1. New `tests_admin_api_contract.py` (untracked, root) drives the REAL router via TestClient over the app with `get_db`/`Admin.get_current` overridden: auth guard 401/403 without valid admin; POST /api/user 200 + 409 duplicate + 400 disabled protocol; GET/PUT/DELETE /api/user/{u} 200/404; invalid sort → 400; admin-vs-sudo user scoping; reset/revoke/set-owner/active-next/usage + /api/users pagination shape.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (395+N) passed, 0 failed, 0 new app-code warnings; no `app/` or existing test file touched; no git/node/remote ops.
3. Goal 25 marked `[x]` with evidence; deviations documented in-file.

**Justification:** closes the one genuine remaining gap (HTTP-layer admin contract) with zero behavior risk — the safest high-value move under the 395-test gate; ledger fixes stay report findings.
