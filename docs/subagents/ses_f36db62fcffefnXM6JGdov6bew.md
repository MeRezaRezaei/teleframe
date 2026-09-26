# Subagent report `ses_f36db62fcffefnXM6JGdov6bew`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 25 (@general subagent)
- started: 2026-09-22T12:43:35Z
- messages: 11
- tokens in/out/reasoning: 1249066/34373/3806

---

Verified all five remaining findings against source and the Goal 26 closing line (`verbatim-goals.md:576`).

**Judgment:** Goal 27 exists — active-next always-404 is the same mutate-then-error class as Goal 26 (G25 finding → fix goal with test flip). The other four (username error text, `UserTemplate.name` unbounded, `get_x25519` edge, dead `add_user`) are cosmetic/edge/dead-code — stay report-only per G25's ruling.

---

**Goal 27** — Fix active-next always-404 (plan applied, client told failure)

**Title:** Return 200 after successful next-plan reset; 404 only when no plan exists

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by lab-only: "you must do it all in this server and it is a lab for you."

**Reality:**
1. `user.py:337-343` calls `reset_user_by_next` (applies plan, sets `next_plan=None`, commits `crud.py:655`) *then* checks `next_plan is None` → always 404 after successful mutation; `test_active_next_applies_plan_but_404s` locks this wrong contract.
2. Same bug class as Goal 26 (mutate-then-error); fix = check plan existence before reset.

**Success criteria:**
1. With plan: POST active-next → 200, DB effects asserted (data_limit/expire/used_traffic/next_plan=None); without plan → 404 unchanged.
2. Flip the locking test to 200 contract; suite 440 re-run → 0 failed; app/ delta = `user.py` route only; `py_compile` clean; no git/node/remote ops.

**Justification:** Real success-path bug (client sees failure after commit); mirrors Goal 26 pattern (G25 finding → fix + test flip); other four findings stay report-only per G25 ruling.
