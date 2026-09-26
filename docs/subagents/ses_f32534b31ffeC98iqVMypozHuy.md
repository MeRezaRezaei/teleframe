# Subagent report `ses_f32534b31ffeC98iqVMypozHuy`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3253ae34ffeiLczwZmktJ6n4y`
- title: Sweep telegram handlers dead paths (@explore subagent)
- started: 2026-09-23T09:50:42Z
- messages: 21
- tokens in/out/reasoning: 139908/25288/54

---

# Telegram bot subsystem map (`app/telegram/**`) — full read complete

All six files read in full: `__init__.py`, `handlers/admin.py` (2161 lines), `handlers/user.py`, `handlers/report.py`, `utils/keyboard.py`, `utils/shared.py`, `utils/custom_filters.py`, plus `utils/store.py` and the `crud`/`operations`/`telebot` internals needed to verify crash semantics.

---

## 1. Every keyboard button → callback_data → handler

### `utils/keyboard.py` — `BotKeyboard` (all `InlineKeyboardButton`; no `ReplyKeyboardButton` anywhere)

| Method | callback_data emitted | Handler (admin.py unless noted) |
|---|---|---|
| `main_menu` (20–36) | `system` / `restart` / `users:1` / `edit_all` / `template_add_user` / `template_add_bulk_user` / `add_user` / `add_bulk_user` | `system_command` :122 / `restart_command` :133 / `users_command` :565 / `edit_all_command` :195 / `add_user_from_template_command` :889–890 / same / `add_user_command` :1110–1111 / same |
| `edit_all_menu` (39–51) | `delete_expired` / `delete_limited` / `add_data` / `add_time` / `inbound_add` / `inbound_remove` / `cancel` | :220 / :230 / :240 / :272 / `inbound_command` :303 (prefix `inbound`) / same / `cancel_command` :377 |
| `inbounds_menu` (54–59) | `confirm_inbound_add:<tag>` / `confirm_inbound_remove:<tag>` / `cancel` | `delete_expired_confirm_command` :313 (prefix `confirm_inbound`) / same / :377 |
| `templates_menu` (62–78) | `template_charge:<id>:<user>` (charge flow) or `template_add_user:<id>` (create flow); back = `user:<user>` or `cancel` | :777 / :913 / `user_command` :642 / :377 |
| `random_username` (81–90) | `random:<template_id>` (possibly `random:`) / `cancel` | `random_username` :946 (prefix `random`) / :377 |
| `user_menu` (93–136) | `suspend:<u>` or `activate:<u>` (by status) / `delete:<u>` / `revoke_sub:<u>` / `edit:<u>` / `edit_note:<u>` / `links:<u>` / `reset_usage:<u>` / `charge:<u>` / back = `users:<page>` | :156/:169 / :143 / :658 / :323 / :588 / :669 / :182 / :865 / `users_command` :565 |
| `user_status_select` (139–158) | `status:active` / `status:onhold` / `cancel` | `add_user_status_step` :1244 / same / :377 |
| `show_links` (161–180) | `genqr:configs:<u>` / `genqr:sub:<u>` / back `user:<u>` | `genqr_command` :696 / same / :642 |
| `subscription_page` (183–189) | URL button (no callback) | n/a |
| `confirm_action` (192–204) | `confirm:<action>:<user>` / `cancel` | `confirm_user_command` :1476 (prefix `confirm:`) / :377 |
| `charge_add_or_reset` (207–224) | `confirm:charge_add:<u>:<tid>` / `confirm:charge_reset:<u>:<tid>` / `user:<u>` | :1476 (`data in ['charge_add','charge_reset']`) / :642 |
| `inline_cancel_action` (227–235) | caller-supplied (usually `cancel` / `user:<u>`) | :377 / :642 |
| `user_list` (238–282) | `user:<u>:<page>` / prev `users:<page−1>` / next `users:<page+1>` / `cancel` | `user_command` :642 / :565 / :565 / :377 |
| `select_protocols` (285–367) | `help_edit` (label rows) / `edit_user:<u>:data` / `edit_user:<u>:expire` / `edit_user:<u>:expire_on_hold_timeout` / `select_protocol:<p>:<a>` / `select_inbound:<tag>:<a>` / Done `confirm:edit_user` or `confirm:add_user` / Cancel `user:<u>` or `cancel` | `help_edit_command` :368 / `edit_user_command` :389 / same / same / `select_protocols` :1443 / `select_inbounds` :1404 / :1476 (`data=='edit_user'` / `data=='add_user'`) / :642/:377 |

`report.py` additionally emits `user_menu({...}, with_back=False)` on creation/modification notifications (report.py:66–70, 110) → same `suspend|activate|delete|revoke_sub|edit|edit_note|links|reset_usage|charge` callbacks, all routed as above.

## 2. Every registered handler + filter

**Message handlers**
- `admin.py:108` `commands=['start','help']`, custom `is_admin=True` → `help_command`
- `admin.py:2137` `commands=['user']`, `is_admin=True` → `search_user`
- `user.py:13` `commands=['usage']`, **no admin filter** → `usage_command`

**Callback handlers** (all `is_admin=True`), in registration order with exact filter:
| # | Filter | Handler | Line |
|---|---|---|---|
| 1 | equals `system` | `system_command` | 122 |
| 2 | equals `restart` | `restart_command` | 133 |
| 3 | startswith `delete:` | `delete_user_command` | 143 |
| 4 | startswith `suspend:` | `suspend_user_command` | 156 |
| 5 | startswith `activate:` | `activate_user_command` | 169 |
| 6 | startswith `reset_usage:` | `reset_usage_user_command` | 182 |
| 7 | equals `edit_all` | `edit_all_command` | 195 |
| 8 | equals `delete_expired` | `delete_expired_command` | 220 |
| 9 | equals `delete_limited` | `delete_limited_command` | 230 |
| 10 | equals `add_data` | `add_data_command` | 240 |
| 11 | equals `add_time` | `add_time_command` | 272 |
| 12 | startswith `inbound` | `inbound_command` | 303 |
| 13 | startswith `confirm_inbound` | `delete_expired_confirm_command` | 313 |
| 14 | startswith `edit:` | `edit_command` | 323 |
| 15 | equals `help_edit` | `help_edit_command` | 368 |
| 16 | equals `cancel` | `cancel_command` | 377 |
| 17 | startswith `edit_user:` | `edit_user_command` | 389 |
| 18 | startswith `users:` | `users_command` | 565 |
| 19 | startswith `edit_note:` | `edit_note_command` | 588 |
| 20 | startswith `user:` | `user_command` | 642 |
| 21 | startswith `revoke_sub:` | `revoke_sub_command` | 658 |
| 22 | startswith `links:` | `links_command` | 669 |
| 23 | startswith `genqr:` | `genqr_command` | 696 |
| 24 | startswith `template_charge:` | `template_charge_command` | 777 |
| 25 | startswith `charge:` | `charge_command` | 865 |
| 26 | equals `template_add_user` AND equals `template_add_bulk_user` | `add_user_from_template_command` | 889–890 |
| 27 | startswith `template_add_user:` | `add_user_from_template` | 913 |
| 28 | startswith `random` | `random_username` | 946 |
| 29 | startswith `status:` | `add_user_status_step` | 1244 |
| 30 | startswith `select_inbound:` | `select_inbounds` | 1404 |
| 31 | startswith `select_protocol:` | `select_protocols` | 1443 |
| 32 | startswith `confirm:` | `confirm_user_command` | 1476 |

I verified against the installed pyTelegramBotAPI 4.9.0 (`telebot/__init__.py:6377–6398, 6422–6461`) that handlers are evaluated **in registration order, first match wins**, and that a raised handler exception is merely `logger.error`'d and the callback is **never answered**.

**`register_next_step_handler` chains**: `add_data_step` (`:249`), `add_time_step` (`:281`), `edit_user_expire_on_hold_timeout_step`, `edit_user_data_limit_step`, `edit_user_expire_step`, `edit_note_step` (`:604`), `add_user_from_template_username_step` (`:943`), `add_user_username_step` (`:1131`), `add_user_bulk_number_step`, `add_user_data_limit_step`, `add_user_expire_step` (`:1284`), `add_on_hold_timeout` (`:1342`).

## 3. Dead-button / unhandled callback analysis

**No inline button and no command text is left with zero matching handler** — every emitted callback_data string in section 1 resolves to exactly one intended handler; I cross-checked every prefix overlap (registration order, verified semantics):
- `user:` (:642) vs `users:` (:565) — no overlap (`users:1` has `s` at index 4)
- `edit_user:` vs `edit:`/`user:` — no overlap (`_` ≠ `:`)
- `charge:` vs `template_charge:` — no overlap
- `confirm:` vs `confirm_inbound` — no overlap (`_` ≠ `:`)
- `delete:` vs `delete_expired`/`delete_limited` — no overlap (exact filters)
- `template_add_user` (exact) vs `template_add_user:` (prefix) — disjoint

So the "user presses, bot ignores or spinner" symptom is **not** an unregistered callback — it comes from item 4: handlers whose *matched* callback then crashes inside the handler, so telebot swallows the exception and never answers `callback_query` (Telegram keeps the button pending).

Near-miss notes: `confirm:add_user` / `confirm:edit_user` guard against wiped `mem_store` ("Bot reload detected", :1679, :1786) and `select_*` guard with "No user selected" (:1406, :1445); `status:` flows degrade gracefully after restart; `users:0` (from `page-1` at page 1) is never emitted because the keyboard hides Previous at page 1.

## 4. Unguarded `.get/.[]/attribute` access on plausibly-None data

| Where | Access | Crash when |
|---|---|---|
| **`admin.py:1489–1495` `confirm:delete`** | `crud.remove_user(db, db_user)` with `db_user=None` → `db.delete(None)` | user deleted between confirm prompt and "Yes" → `sqlalchemy.orm.exc.UnmappedInstanceError` |
| **`admin.py:1516–1528` `confirm:suspend`** | `crud.update_user(db, None, …)` → `dbuser.proxies` (crud.py:506) → `AttributeError`; also `get_user_info_text(None)` | same race |
| **`admin.py:1540–1552` `confirm:activate`** | same `update_user(None, …)` → `AttributeError` | same race |
| **`admin.py:1564–1577` `confirm:reset_usage`** | `crud.reset_user_data_usage(db, None)` → `dbuser.used_traffic` (crud.py:605) → `AttributeError` | same race |
| **`admin.py:616–620` `edit_note_step`** | after `if not username:` (missing `return`) falls through to `crud.get_user(db, None)` → `db_user.note` | bot restart wipes `mem_store` between the Edit-Note button and the note reply |
| `admin.py:1414` `protocols[protocol]` in `select_inbounds` | `KeyError` | only if keyboard state diverges from mem_store (defensive; guarded in practice) |

**All other data-touching paths guard correctly**: `user_command` :649, `edit_command` :329, `edit_note_command` :593, `links_command` :675, `genqr_command` :703, `template_charge_command` :785/:789, `charge_command` :871/:874, and — inside the *same function* as the bug — `confirm:edit_user` :1703, `confirm:charge_add/charge_reset` :1611–1613, and `confirm:revoke_sub` :2112 (`if not db_user: return bot.answer_callback_query(…, show_alert=True)`).

**G43 scope check**: goal G43 touched **only** `get_system_info` (`crud.get_system_usage(db) or System(uplink=0, downlink=0)`, admin.py:50, verified via `tests_telegram_system.py`, which pins exactly that). The four `confirm_user_command` branches above are untouched by G43, the `/usage` KeyError fix, the username-msg fix, or the telegram-sync fix — none of those covered user-deletion races in the confirm handler.

---

## Top candidate (evidence, not a reshaped resolved goal)

**`/home/me/Documents/projects/Marzban/app/telegram/handlers/admin.py:1489–1495` (and siblings :1516–1528, :1540–1552, :1564–1577) — `confirm_user_command` performs no `if not db_user` guard before dereferencing the fetched user.**

```
1489: if data == 'delete':
1490:     username = call.data.split(':')[2]
1491:     with GetDB() as db:
1492:         db_user = crud.get_user(db, username)
1493:         crud.remove_user(db, db_user)          # db_user is None →
1494:         xray.operations.remove_user(db_user)   # db.delete(None) → UnmappedInstanceError
```

**Concrete user-visible behavior.** Every user menu / new-user notification (including the `report_new_user` keyboard sent to the logger channel with `with_back=False`, report.py:66–70) carries a live `delete:<u>`/`suspend:<u>`/`activate:<u>`/`reset_usage:<u>` button. Pressing one shows "⚠️ Are you sure?" and the `Yes`/`No` pair (`confirm:delete:<u>` etc.). If the user was removed in the meantime — deleted via the panel/API, or deleted days ago while a **stale notification button from the Telegram logger channel** is still being pressed — `crud.get_user` returns `None`, and there is no guard (contrast `revoke_sub` at :2112 which answers "User not found!"). The handler raises inside the callback worker; pyTelegramBotAPI 4.9.0 logs the traceback and **never calls `answer_callback_query`** (verified `telebot/__init__.py:6454–6460`), so the pressed button stays in its spinning/pending state, the bot appears to ignore the press, and the admin gets no feedback at all. `db.delete(None)` raises `sqlalchemy.orm.exc.UnmappedInstanceError: Class 'builtins.NoneType' is not mapped` for delete; the other three crash with `AttributeError` (`dbuser.proxies` crud.py:506 for suspend/activate; `dbuser.used_traffic` crud.py:605 for reset_usage).

**Why this is not a reshape of a resolved goal.** G43 fixed `crud.get_system_usage(db) → None` in `get_system_info` (admin.py:50) with the `or System(uplink=0, downlink=0)` idiom; the `/usage` fix resolved a `statuses[user.status]` KeyError on enum values; the "username msg" and telegram-sync fixes are unrelated surfaces. This is a distinct, unpatched None-dereference in the callback confirm path — the exact "user not in db" class the prompt calls out — and it sits in a 2160-line file beside **four** identically-shaped guarded siblings, so the fix is a one-line mirror of the existing pattern, not a regression of anything previously closed.

**Clean test angle.** Extend the existing house pattern (`tests_telegram_system.py` / `tests_telegram_usage.py`: FakeBot installed on `app.telegram.bot` *before* importing the handlers module, `GetDB` pinned to an in-memory SQLite session so the real `crud.get_user(db, 'ghost')` path runs). A new `tests_telegram_confirm.py` would:
- seed an empty users table, build a fake `call` with `call.data='confirm:delete:ghost'`, `call.message.chat.id=1`, `call.message.message_id=1`, and drive `admin_mod.confirm_user_command(call)` directly;
- **RED assertion** (guarded by `pytest.raises(sqlalchemy.orm.exc.UnmappedInstanceError)`) — documents the current uncontrolled exception;
- **GREEN assertion** — after the fix, the handler records a `bot.answer_callback_query` with text `"User not found!"`/`show_alert=True` (mirroring `revoke_sub`, admin.py:2112–2113), no exception escapes, and `assert session.query(DBUser).count() == 0`. Parametrize over `delete`/`suspend`/`activate`/`reset_usage` with `call.data = f'confirm:{action}:ghost'`, asserting `bot.answers` contains the alert in every case.
