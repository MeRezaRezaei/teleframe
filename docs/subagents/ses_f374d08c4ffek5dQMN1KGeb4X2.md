# Subagent report `ses_f374d08c4ffek5dQMN1KGeb4X2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Fix requeue spin + tests (@general subagent)
- started: 2026-09-22T10:39:27Z
- messages: 21
- tokens in/out/reasoning: 190329/15283/12103

---

Done. Summary:

**Loop change** (`app/jobs/send_notifications.py:68-73`) — bounded drain:
- Add before loop: `remaining = len(queue) * (len(queue) + 1)` (entry snapshot; ≤ len(queue)+1 full passes).
- Replace `while notification := queue.popleft():` → `while remaining > 0:` + `notification = queue.popleft()` + `remaining -= 1`.
- Everything downstream (tries check, send_at requeue, `continue`s, `except IndexError`) and the failure/backoff block untouched. All-future queue now exhausts the budget and returns with each item still queued once; due items still POST. Strict-once was empirically rejected: G13's `TestDeferredSendAt` (scripted advancing clock) needs bounded re-collection, so budget = len×(len+1), matching their popleft ordering exactly.

**New tests** (`tests_send_notifications_fix.py`, 10): (a) all-future ×3, ×1, ×5 → terminates, 0 POSTs, all queued once, tries/send_at unchanged, order kept; (b) mixed due+future → due POSTed, future requeued exactly once; 2-due order; future never churned by a failed due send; advancing-clock re-collect regression; (c) over-tried future dropped not requeued (solo + mixed); (d) empty queue no-op.

**Suite**: `395 passed, 0 failed, 33 subtests in 5.12s` (385+10). Warnings: baseline 4 site-packages only (apscheduler/passlib/lark), no app-code line; fix file alone same. `py_compile` clean.

**Delta**: `send_notifications.py` only — 1 added line + 3 changed loop lines vs Goal-4 state, no reformatting, no comments added; `git diff --name-only | grep tests?_` empty; `tests_send_notifications_fix.py` untracked. `tests_notifications.py` needed **zero changes** — passes unchanged (21/21).
