# Subagent report `ses_f3870d579ffee6VB4C1o5Uhq64`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 8 (@general subagent)
- started: 2026-09-22T05:20:43Z
- messages: 7
- tokens in/out/reasoning: 20801/2600/0

---

**Goal 10 — User status-transition engine tests for `review()` + `add_notification_reminders` (app/jobs/review_users.py)**

**Verbatim slice:** "then we are going to make more things in this project … let's start", bounded by "you must do it all in this server and it is a lab for you."

**Reality it faces:**
- Suite covers the share/build/model seams but **zero** tests drive `review()` or `add_notification_reminders` (grep across tests*.py: no hits) — the active→limited/expired, `next_plan.fire_on_either`/limited-and-expired, WEBHOOK_ADDRESS-gated reminders, and on_hold→active (edit_at/created_at base time, online_at, on_hold_timeout) transitions are all untested real logic.
- Imports only mocked db (`get_users`, `update_user_status`, `start_user_expire`, `reset_user_by_next`), `xray.operations`, `report`, and pure helpers — fully lab-safe, no node/DB/telegram needed.
- Module import registers an APScheduler job (line 150) — harmless side effect, already exercised by the app import chain the 78-test suite runs.

**Success criteria:**
1. New `tests_review_users.py` imports the real functions and drives, with mocked db/operations/report: (a) limited, (b) expired, (c) limited+expired+next_plan fire_on_either, (d) limited+expired→no reset when fire_on_either False and only one true, (e) WEBHOOK_ADDRESS-gated reminder thresholds (usage%/days-left, no-duplicate via `get_notification_reminder`), (f) on_hold→active via online_at≥base vs on_hold_timeout, (g) no status change otherwise.
2. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (78+N) passed, 0 failed, 0 app-code warnings; no app/ or existing test file touched.
3. Goal 10 marked `[x]` with evidence in docs/verbatim-goals.md.

**Justification:** Picks candidate (i) — deterministic status-transition logic is the next-largest untested real seam, being a famous bug surface (Marzban's core user lifecycle). 100% lab-local, purely mock-driven, disjoint from the two forbidden server phases.
