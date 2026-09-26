# Subagent report `ses_f27b82456ffedx5Us6I7eiyX2y`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27baa57bffeSKW2PrE8u65bCv`
- title: Audit Telegram keyboard/filter paths (@explore subagent)
- started: 2026-09-25T11:16:23Z
- messages: 80
- tokens in/out/reasoning: 611495/18405/27651

---

## Static audit report

Read-only review completed. No files were changed and no tests were run.

### 1. High — colon-containing inbound tags break Telegram callbacks

**Evidence**

- Xray accepts `:` in inbound tags; it only rejects commas at `/home/me/Documents/projects/Marzban/app/xray/config.py:134-138`.
- Direct selection emits raw tags at `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:345-352`:
  - Example: `select_inbound:VLESS-TCP:extra:edit`
- `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1700` assumes exactly three colon-separated fields:
  - `_, inbound, action = call.data.split(":")`
  - A tag containing `:` raises `ValueError: too many values to unpack`.
- Bulk add/remove emits the same unescaped value at `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:54-59`.
- The confirmation path is rebuilt at `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:325-333` and `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:2446-2459`.
- The final handler only takes `call.data.split(":")[2]`, reducing `VLESS-TCP:extra` to `VLESS-TCP`.

**Reproduction**

1. Configure valid tags `VLESS-TCP` and `VLESS-TCP:extra`.
2. Use **Edit All Users → Add Inbound** and select `VLESS-TCP:extra`.
3. Confirm the operation.
4. The handler operates on `VLESS-TCP` instead. If that prefix is not configured, the operation raises `KeyError`.

A direct user-create/edit inbound selection fails earlier with the unpacking `ValueError`.

**Expected:** The complete tag is preserved and only the selected inbound is changed.  
**Actual:** Telegram callbacks are ambiguous; selection crashes or bulk operations can modify the wrong inbound.  
**Non-overlap:** This is callback serialization/parsing, not the REST unknown-inbound validation covered by G34.

---

### 2. High — manual activation of an on-hold user bypasses expiration initialization

**Evidence**

- `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:93-104` labels every non-active user as **Activate**, including `on_hold`.
- The confirmation flow is `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:170-178`.
- The final handler directly sets active and adds the user to Xray at `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1841-1846`:
  - `crud.update_user(... status=UserStatusModify.active)`
  - `xray.operations.add_user(db_user)`
- `crud.update_user` only changes the requested fields and commits at `/home/me/Documents/projects/Marzban/app/db/crud.py:481-590`; it does not start the on-hold timer.
- The normal automatic transition calls `start_user_expire` at `/home/me/Documents/projects/Marzban/app/jobs/review_users.py:141-152`.
- `start_user_expire` sets `expire = now + on_hold_expire_duration` and clears the on-hold fields at `/home/me/Documents/projects/Marzban/app/db/crud.py:936-953`.

**Reproduction**

1. Create an `on_hold` user with an on-hold duration.
2. Open the user’s Telegram menu.
3. Press **Activate** and confirm.

**Expected:** Activation should start the duration-based expiry timer and clear the on-hold scheduling fields.  
**Actual:** The user becomes active, but `expire` is not initialized and `on_hold_expire_duration` / `on_hold_timeout` remain set. Since the user is no longer `on_hold`, the review job will not apply the later transition; an active user with null or stale `expire` can remain active indefinitely.  
**Non-overlap:** G66 concerns timezone handling in the automatic transition; this is a distinct manual-path omission.

---

### 3. Medium — editing data limit for an on-hold user crashes while rebuilding the keyboard

**Evidence**

- The initial edit flow correctly stores the integer duration and passes it to the keyboard at `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:350-386`.
- After the user enters a valid data limit, `/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:531-563` passes the integer as `expire_date` but omits `expire_on_hold_duration`.
- `/home/me/Documents/projects/Marzban/app/telegram/utils/keyboard.py:304-335` then takes the ordinary-expiry branch and calls:
  - `expire_date.strftime("%Y-%m-%d")`
- `expire_date` is an integer, not a `datetime`.

**Reproduction**

1. Open an on-hold user’s edit menu.
2. Press **Edit** for Data Limit.
3. Enter a valid value such as `5`.

**Expected:** Return to the edit keyboard with the on-hold duration controls intact.  
**Actual:** Uncaught `AttributeError` occurs before the confirmation handler can persist the edit. The new data limit is only staged in process-local `mem_store`; the old edit message is also deleted before the failure.  
**Non-overlap:** G55 covers the later Xray update during confirmed edits; this is an earlier conversational-keyboard failure.
