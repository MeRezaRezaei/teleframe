# Subagent report `ses_f27baa831ffejByHCCNW14yO0s`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27bdeaf8ffeLmmlMkfddsPuun`
- title: Audit notification report paths (@explore subagent)
- started: 2026-09-25T11:13:38Z
- messages: 38
- tokens in/out/reasoning: 362024/14334/35833

---

Read-only audit complete. I found three distinct, reachable findings. No files were changed, and no tests were run.

## 1. Failed-login notifications expose the attempted password

**Severity:** High privacy/security issue

**Evidence**

- `/home/me/Documents/projects/Marzban/app/routers/admin.py:29-48`
  - Invalid credentials call `report.login(form_data.username, form_data.password, client_ip, False)` at line 40.
- `/home/me/Documents/projects/Marzban/app/utils/report.py:299-318`
  - Passes the raw password to both Telegram and Discord.
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/report.py:16-25,196-211`
  - Sends the formatted message to configured Telegram admins/logger channel, including `<Password>{password}</Password>`.
- `/home/me/Documents/projects/Marzban/app/discord/handlers/report.py:208-228`
  - Embeds the raw password in the Discord payload.
- `/home/me/Documents/projects/Marzban/config.py:86`
  - `NOTIFY_LOGIN` defaults to `True`.
- `/home/me/Documents/projects/Marzban/tests_report_dispatch.py:528-540`
  - Existing tests explicitly confirm that the raw value is sent to both channels.

**Reproduction**

1. Enable `NOTIFY_LOGIN` and configure Telegram or Discord notifications.
2. Submit invalid credentials to `POST /api/admin/token`, including a password value that may be sensitive.
3. Inspect the resulting notification.

**Expected:** Login notifications should contain username, source IP, and status, but not credential material.

**Actual:** The attempted password is sent in plaintext to external notification destinations.

**Novelty:** No corresponding G1–G72 item or report-pool entry was found. This is distinct from existing notification seam/gate work.

---

## 2. Usage reminders survive traffic resets and suppress the next cycle’s alert

**Severity:** Medium notification/data-integrity issue

**Evidence**

- `/home/me/Documents/projects/Marzban/app/jobs/review_users.py:29-48`
  - Usage threshold notification is skipped whenever a matching reminder exists.
- `/home/me/Documents/projects/Marzban/app/utils/report.py:257-277`
  - Creates a `data_usage` reminder with `expires_at=None` for unlimited users.
- `/home/me/Documents/projects/Marzban/app/db/models.py:361-370`
  - `NotificationReminder.expires_at` is nullable, and reminders are linked to users.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:1565-1603`
  - Reminders with `expires_at=None` are returned indefinitely.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:593-663`
  - Single-user usage reset and next-plan reset zero usage but do not delete usage reminders.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:710-748`
  - Bulk usage reset also leaves reminders untouched.
- `/home/me/Documents/projects/Marzban/app/db/crud.py:539-560`
  - Ordinary user updates explicitly delete stale reminders when data limits/expiry change, showing that invalidation is intended elsewhere.
- `/home/me/Documents/projects/Marzban/app/routers/user.py:197-219,291-302,324-355`
  - Provides reachable single-user, bulk, and next-plan reset endpoints.
- `/home/me/Documents/projects/Marzban/app/jobs/reset_user_data_usage.py:16-40`
  - Also invokes the single-user reset automatically.

**Reproduction**

1. Configure a non-empty `WEBHOOK_ADDRESS` and a usage threshold such as 80%.
2. Let a user reach 85% usage. The review job creates a reminder.
3. Reset the user’s usage through `POST /api/user/{username}/reset`, the scheduled reset, or the next-plan reset.
4. Raise usage to 85% again.

**Expected:** A new usage cycle should be eligible to generate a new threshold notification.

**Actual:** The old reminder remains. `get_notification_reminder()` returns it, so `report.data_usage_percent_reached()` is not called again. For unlimited users, `expires_at=None` makes the suppression permanent; for finite users, it lasts until the old reminder expiry.

**Novelty:** Existing work covers reminder threshold tests, notification gates, and reset cadence, but not reminder invalidation across reset paths. No matching prior card was found.

---

## 3. `X-Forwarded-For` can spoof the login-notification whitelist

**Severity:** Medium monitoring-integrity issue

**Evidence**

- `/home/me/Documents/projects/Marzban/app/routers/admin.py:19-26`
  - `get_client_ip()` trusts the first `X-Forwarded-For` value without validating a trusted proxy.
- `/home/me/Documents/projects/Marzban/app/routers/admin.py:36-48`
  - Successful-login notification is suppressed when that client-derived value is in `LOGIN_NOTIFY_WHITE_LIST`.
- `/home/me/Documents/projects/Marzban/config.py:69-70`
  - Parses the whitelist from configuration.
- `/home/me/Documents/projects/Marzban/.env.example:90-91`
  - Documents it as an IP whitelist for disabling login notifications.
- `/home/me/Documents/projects/Marzban/README.md:235-240,273-277`
  - The documented Nginx configuration uses `$proxy_add_x_forwarded_for`, which preserves a client-supplied prefix before appending the actual peer address.

**Reproduction**

1. Configure `LOGIN_NOTIFY_WHITE_LIST=1.1.1.1`.
2. Submit valid admin credentials with:
   ```text
   X-Forwarded-For: 1.1.1.1
   ```
3. Through the documented Nginx setup, the forwarded header can become:
   ```text
   1.1.1.1, <actual-client-ip>
   ```
4. `get_client_ip()` selects the attacker-controlled first value, causing the success notification to be skipped.

**Expected:** Only the actual trusted client/proxy address should determine whether login notifications are suppressed.

**Actual:** A caller-controlled header can impersonate a whitelisted address and suppress a successful-login alert.

**Novelty:** No existing G-card or report-pool item covered this whitelist/IP derivation path.

## Not included

- `UserDataResetByNext`’s model default mismatch was discarded: the production path explicitly sets `data_reset_by_next` in `/home/me/Documents/projects/Marzban/app/utils/report.py`, and the route/tests confirm that behavior.
- The Discord webhook prefix validator in `/home/me/Documents/projects/Marzban/app/models/admin.py:98-122` is weaker than a full URL/host check, but the API path is sudo-gated and it was lower-confidence than the three findings above.
