# Subagent report `ses_f278f7f9bffeU0t2NnF4kWLY41`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27a64526ffebXEB42vKafGLQS`
- title: Audit notification job paths (@explore subagent)
- started: 2026-09-25T12:00:46Z
- messages: 19
- tokens in/out/reasoning: 55699/3942/34057

---

Static-only audit; no files changed and no tests or Git commands run.

## Confirmed findings

1. **Notification timestamps are frozen at module import — medium**
   - `/home/me/Documents/projects/Marzban/app/utils/notification.py:31-33`
   - `/home/me/Documents/projects/Marzban/tests_notifications.py:433-448`
   - `enqueued_at` and `send_at` are evaluated once when the base class is defined, not per instance. If the process starts at 10:00, events created at 12:00 and 13:00 both carry 10:00 timestamps. A clock rollback below the import time can also leave new events deferred until wall time catches up.

2. **Initial delivery is delayed on hosts east of UTC — medium**
   - `/home/me/Documents/projects/Marzban/app/utils/notification.py:32`
   - `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:29-33,80`
   - `_utcnow()` removes UTC tzinfo and then calls `timestamp()` on a naive datetime, which Python interprets as host-local time. On a UTC+3 host, an event created at 12:00Z has the correct `send_at=12:00Z`, but at 12:05Z the worker compares against `09:05Z` and considers it future until 15:00Z. Retry backoff itself remains 180 seconds because retries compare and update in the same frame.

3. **Unbounded queue plus quadratic finite drain, with overlapping executions — high under backlog**
   - `/home/me/Documents/projects/Marzban/app/utils/notification.py:12,109-111`
   - `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:71-84`
   - `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:140-145`
   - `/home/me/Documents/projects/Marzban/app/__init__.py:46-48`
   - `/home/me/Documents/projects/Marzban/config.py:148`
   - `/home/me/Documents/projects/Marzban/app/jobs/0_xray_core.py:64-70`
   - The deque has no size bound. With `n` future notifications, the `n*(n+1)` budget performs `n+1` complete pop/reappend passes: 10,000 future items cause 100,010,000 dequeue iterations per invocation. A failed batch naturally creates this state by requeueing every notification with a future `send_at`.
   - The notification job inherits `max_instances=20`; unlike the Xray health job, it does not set `max_instances=1`. If a quadratic drain exceeds the 30-second interval, another invocation is allowed to start and repeat the work, multiplying scheduler-thread consumption.

4. **Shutdown neither quiesces nor durably drains notifications — high**
   - `/home/me/Documents/projects/Marzban/app/__init__.py:32-34`
   - `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:68-75,113-120,133-137`
   - Shutdown callbacks run before `scheduler.shutdown()`. Concrete interleaving:
     1. Scheduled run A pops notification N and begins sending it.
     2. Shutdown starts; the hook calls `send_notifications()`, but N is absent from the deque, so the hook can return at line 68.
     3. A fails, increments `tries`, and requeues N at lines 116-120.
     4. The scheduler is then stopped, with no second drain; process exit destroys the in-memory queue and pending map.
   - Even without concurrency, a notification whose retry `send_at` is still future is merely rotated at lines 80-83 during shutdown, then lost when the process exits.

## Rejected speculative concerns

- **Infinite requeue spin:** rejected per exclusion; the current budget is finite. The confirmed issue is its unbounded `Θ(n²)` cost.
- **Retry off-by-one:** not confirmed. `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:77,113-120` produces `N` retries after the initial attempt—four total attempts for `N=3`, matching `/home/me/Documents/projects/Marzban/README.md:318`.
- **Standalone pending-map leak:** not confirmed. Normal success, exhaustion, and over-tried paths remove entries at `/home/me/Documents/projects/Marzban/app/jobs/send_notifications.py:78,110-115`; it scales with the active retry backlog but is not independently leaking. Ordinary scheduler overlap did not yield a confirmed same-object duplicate or map corruption.
- **Xray/`concurrency.py` callback ordering:** no direct notification-delivery dependency was established; `/home/me/Documents/projects/Marzban/app/utils/concurrency.py:7-32` is not used by the notification pipeline.
- Multi-webhook partial delivery and webhook-timeout behavior were excluded as requested.
