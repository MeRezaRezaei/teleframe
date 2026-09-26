# Subagent report `ses_f371667e9ffe4AJI9exQ0yzgD1`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 24 (@general subagent)
- started: 2026-09-22T11:39:07Z
- messages: 9
- tokens in/out/reasoning: 79924/5388/0

---

**Goal 26 — Fix the omitted-`proxies` data-integrity bug (500 + committed proxyless row)**

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by "you must do it all in this server and it is a lab for you."

**Reality it faces:** G25's HTTP contract suite surfaced a genuine bug: `POST /api/user` omitting `proxies` bypasses `UserCreate.validate_proxies` (pydantic-v2 `mode="before"` validator skips absent fields, default `{}` used — user.py:61-70, models/user.py:90-98), so `create_user` commits a proxyless row, then response serialization 500s → broken committed row. Explicit `"proxies": {}` correctly 422s. `test_create_omitted_proxies_500_and_leaves_broken_row` currently locks the buggy contract. Gate is 440/440 green.

**Success criteria:**
1. Omitted `proxies` now rejects exactly like explicit `{}` (422, consistent detail), **zero rows committed** (DB assert), no 500; happy-path proxy create still 200; `USER_ACTIVE` paths untouched.
2. `tests_admin_api_contract.py` updated — the omitted-proxies test flips 500+broken-row → 422+zero-rows; this is the sole existing-test delta (mandated by the fix). Suite: 440+ re-run → 0 failed, 0 app-code warnings.
3. `app/` delta minimal (`app/models/user.py` required-field fix and/or `app/routers/user.py` guard), `py_compile` clean; no node/remote/git ops; Goal 26 `[x]` with evidence; ledger finding marked resolved.

**Justification:** Real production bug — one malformed-but-plausible request leaves an irrecoverable proxyless DB row branded as a normal user; the 440 gate + flipped contract test make the fix provable and lab-local. The co-surfaced active-next 404 stays report-only (design decision), and /api/admin, /api/system, /api/core, /api/user_template HTTP coverage remains for later rounds.
