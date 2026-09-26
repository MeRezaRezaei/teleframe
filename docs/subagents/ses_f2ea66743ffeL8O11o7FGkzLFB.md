# Subagent report `ses_f2ea66743ffeL8O11o7FGkzLFB`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2f009383ffefo04oMuejQgfmP`
- title: Repair Verify+User controllers (@general subagent)
- started: 2026-09-24T02:58:25Z
- messages: 237
- tokens in/out/reasoning: 1438134/387109/7410

---

G40 NextPanel port complete for verify/users surface — all static checks green.

**Files**
- `app/Http/Controllers/NextPanel/VerifyController.php` — written (index/action/acceptAllClashes/hideAll/reload/reloadAll/heart).
- `app/Http/Controllers/NextPanel/UserController.php` — rewritten (userShape/enUsers/index/show/setTrust/setNote/walletAdjust + `ensureNoteStorage`/`storeNote` statics calling from VerifyController).
- `app/Http/Requests/NxPanel/User/UserWalletRequest.php` — revised (`direction in:plus,minus,withdraw_all`, `amount required_unless`).
- `app/Http/Requests/NextPanel/*` (7) — deleted, no lingering refs.
- Verified: `php -l` all clean; 0 Persian string literals (comments only); 0 `->validate(`/`Validator::make`; `ControllerStandardsTest` 2/2 PASS.

**New `nxpanel.*` lang keys (report-only, no lang edits made)** — placeholders in French-brace form:
- `verify.*`: `done`='انجام شد'; `user_not_found`='کاربر پیدا نشد'; `clash_accept_reject_only`='برای آگهی فقط تایید یا رد ممکن است'; `sms_reject_items`='شماره تماس، شماره کارت، کد ملی و تاریخ تولد'; `heart_saved`='ثبت شد'; `accept_all_done`=':count آگهی تایید و به تلگرام ارسال شد'; `hide_all_done`=':count کاربر مخفی شد'; `api_unreachable`='عدم دسترسی به سرویس استعلام'; `api_unknown`='پاسخ نامشخص از سرویس'; `err_card`='کارت: :err'; `err_call`='خطا در استعلام'; `err_iban`='شبا: :err'; `err_match`='تطبیق کارت/کدملی: :err'; `err_shahkar`='شاهکار: :err'; `err_iban_empty`='شبا: پاسخ بدون شبا/بانک'; `reload_done`='استعلام و ذخیره انجام شد'; `reload_saved_partial`='بخشی ذخیره شد — :errors'; `reload_no_change`='چیزی تغییر نکرد — :errors'; `reload_auto_approved`='، کاربر خودکار احراز شد'; `reload_all_unavailable`='سرویس استعلام در دسترس نیست — :err'; `reload_all_no_balance`='موجودی کیف پول ehraz کافی نیست (:balance) — اول شارژ کنید'; `reload_all_batch`=':rows ردیف بهروز شد'; `reload_all_approved`='، :count نفر خودکار احراز شد'; `reload_all_failed`='، :count ردیف خطا'; `reload_all_skipped`='، :count ردیف بدون استعلام'; `reload_all_remaining`=' — باقیمانده: :count'; `reload_all_balance`=' — موجودی: :balance'; `reload_all_last_error`=' — خطا: :err'
- `users.*`: `not_found`='کاربر پیدا نشد'; `wallet_invalid`='موجودی/مبلغ معتبر نیست'; `wallet_done`='موجودی جدید: :balance تومان'; `withdraw_all_done`='برداشت کامل انجام شد — موجودی جدید: :balance تومان'; `wallet_desc_credit`='شارژ توسط ادمین'; `wallet_desc_debit`='کسر توسط ادمین'; `wallet_desc_withdraw`='برداشت از کیف پول'; `note_done`='یادداشت ذخیره شد'; `note_cleared`='یادداشت پاک شد'; `note_failed`='ثبت یادداشت انجام نشد'; `trust_done`='امتیاز اعتماد ثبت شد: :trust/10'; `trust_failed`='ثبت امتیاز انجام نشد'

**Documented deviations**: clash `numberical`=seller username (not serial_number); `statuscard/statusitem/cardstatus/numauth` never persisted (NULL/transient); users `ss` = hidden/yes/wittaaed CASE, so enusers never renders green and ban-state isn't reflected (SearchController keeps status-based CASE); note pill via `UserMeta::forUsernames` stays '' (reads `users.comment`), show/verify notes read `nx_user_meta.note`; wizard note textarea posts to `nxpanel.table.update` (out of scope); verify index orders by `users.id` desc (no statuscard/statusitem cols); `withdraw_all` debits full balance, `tobill` ignored; wallet log paffier via signed `amount` (`deposit_pending`=status 0); payment tab/sums use `sb_payments.amount` (rial).

Remaining per AGENTS: update `SESSION_STATE.md`/`BACKLOG.md`/`CHANGELOG_AI.md`.
