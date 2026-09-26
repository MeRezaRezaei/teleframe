# Subagent report `ses_f319e0e1fffedxJrS6ViyVgC7R`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Extract next goal card R51 (@general subagent)
- started: 2026-09-23T13:08:40Z
- messages: 40
- tokens in/out/reasoning: 304326/32681/4849

---

## Objective
- Complete the read-only full-site sweep of the Marzban repo and emit EXACTLY ONE card per the strict output rule, finding a next genuine, repo-local, testable behavioral goal not already solved/ruled. Chains of deductions performed; the notification WEBHOOK surface was the named un-contracted focus.

## Important Details
- Lab constraints held throughout: read-only, never node/Server Seven/HAProxy/tunnels//var/www, no git writes, no test runs, no file creation/edits. Full-site directive is the active cycle scope; suite baseline 558 passed; extraction counter 0/3; `.venv/bin/python` is the interpreter.
- Ruled/probed (do NOT re-propose): partial_update_admin null-clear (unreachable); DELETE /users/expired stale-ORM (empirically no ObjectDeletedError; covered by tests_expired_users_contract.py); modify_node same-object return; webhook any-ok→drop partial-delivery (upstream-parity, design-ambiguous); reset deleting next_plan (contracted tests_user_crud.py:300/:332, crud.py:612-614); review_users on_hold logic (designed feature); user/user_template inbound-tag guards (already raise for unknown tags); deletes-after-commit attribute access in remove_expired_users/router (cached attrs, no error); QoS points already covered by own tests.
- CRITICAL FACT MISTAKE AVOIDED: `send_req` already wraps `session.post` in try/except returning False (:39-44), so I did NOT card the "exception propagates" candidate. The real gap is that the POST is issued with **no `timeout`** (send_notifications.py:41) and `requests` imposes none — a webhook that accepts TCP and stays silent blocks the interval tick unboundedly (the except cannot fire without an exception). No test asserts any bound on the post call.

## Work State
### Completed
- Swept app/routers/{admin,core,home,node,subscription,system,user,user_template}.py, app/db/crud.py (create/modify/remove user/admin, reset_all_users_data_usage, node update path, get_or_create_inbound/update_hosts), app/jobs/{send_notifications,review_users,record_usages,reset_user_data_usage,remove_expired_users}.py, app/utils/{notification,jwt}.py, app/models/{user,admin}.py, and telegram handler blocks (confirm flows, add_data/add_time/charge).
- Verified tests_notifications.py contracts groups A-I (empty-queue, tries>N strict-drop, send_at-future requeue, all-fail backoff, any-ok→True, x-webhook-secret header, payload json, notify WEBHOOK_ADDRESS gate). Notably: patched `post` never raises in any test, and `post` kwargs are only asserted for `json` — the `timeout` kwarg and the exception path of send_req are both un-covered.

### Active
- Findings consolidated; exactly one clean, unambiguous, un-contracted defect remains (the unbounded webhook POST). No other surface yielded a distinct concrete defect after verification.

### Blocked
- None.

## Next Move
- Emit the card below exactly one time and stop. Nothing before/after the card.

## Relevant Files
- app/jobs/send_notifications.py: send_req try/except (:39-44) but no timeout at :41 — unbounded hang; interval job wedges.
- tests_notifications.py: covers queue/backoff/header/payload but never asserts `timeout` and never drives the post-raise path.
- tests_send_notifications_fix.py: queue-drain seam; no timeout assertion.
- app/utils/notification.py: WEBHOOK_ADDRESS gate at enqueue time (report/notify paths).

---CARD---
TITLE: Bind webhook deliveries with a finite HTTP timeout so a hung WEBHOOK_ADDRESS cannot stall the notification pipeline forever
REALITY: app/jobs/send_notifications.py:41 issues `session.post(w_address, json=data, headers=headers)` with NO `timeout`. requests/urllib imposes no default: an endpoint that accepts the TCP connection and then stays silent (or a blackhole peer) blocks the call with no app-side bound. The try/except at :39-44 only fires on an exception — a non-raising hang produces none, so the single interval tick wedges indefinitely and every due batch stays in the deque; all webhook notification delivery halts with zero app-level ceiling. Nothing in tests_notifications.py or tests_send_notifications_fix.py asserts any bound on the post call (patched `post` is only ever checked for the `json` kwarg, and no test drives the post-raise path).
CRITERIA:
1. Contract tests (module-seam style of tests_notifications.py): (a) every `sj.session.post` made by send_req carries a finite, non-None `timeout` with positive connect/read members (the app caps the hang); (b) a mocked `post` that RAISES (e.g. requests-level failure) leaves send_req returning False and the notification backoff-requeued — pipeline keeps running (this exception path is currently un-covered); (c) branch-E semantics unchanged (r.ok → True, else False). App-code change confined to app/jobs/send_notifications.py; no node, remote, or git operations.
2. .venv/bin/pytest -q tests_*.py test_e2e_samples.py → (558+N) passed, 0 failed, 0 app-code warnings; no node, remote, or git operations.
---END---
