# Subagent report `ses_f374fe048ffexb1szEXGsSGWr4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal round 22 (@general subagent)
- started: 2026-09-22T10:36:20Z
- messages: 7
- tokens in/out/reasoning: 76727/5036/0

---

**Goal 24** | Fix `send_notifications()` infinite-requeue spin on all-future queue

**Verbatim slice:** "then we are going to make more things in this project … let's start" (bounded by "you must do it all in this server and it is a lab for you").

**Reality:** Ledger-flagged twice (G13 dev-note, G21): the drain loop `app/jobs/send_notifications.py:70-77` `popleft()`s, and for any `send_at` in the future `queue.append()`s it back — so an all-future queue never raises `IndexError`: infinite tight spin inside `send_notifications()`, wedging the APScheduler thread and silently stopping all dispatch. Existing G13 tests only advance the fake clock, so they never trip it. Other ledged findings (username error text, `proxies` default, dead `add_user`, `get_x25519 {}`) are report-worthy or trivial; this one is a real, user-impacting bug.

**Success criteria:**
1. Drain loop becomes a single bounded pass (headers-length snapshot at entry): each item send/**drop**/requeue-once; no item re-appended indefinitely within one run; `py_compile` clean.
2. New `tests_send_notifications_fix.py` (fake-clock + mocked `session.post`): (a) all-future queue → run terminates, zero POSTs, all N items remain queued once, `tries`/`send_at` unchanged; (b) mixed due+future → due POSTed, future requeued exactly once; (c) over-tried future → dropped, not requeued; (d) empty queue → no-op.
3. `.venv/bin/pytest -q tests_*.py test_e2e_samples.py` → (385+N) passed, 0 failed, 0 app-code warnings (delivery semantics of G13 preserved); app/ delta = `send_notifications.py` only, no existing test file touched; no git/node/remote ops.

**Justification:** Smallest highest-severity fix in the ledger, one 123-line job file, fully lab-safe, and its verification reuses Goal 13's established fake-clock seam under the 385-test gate. Concretely "makes more things" — a real production bug dies, behavior otherwise identical.
