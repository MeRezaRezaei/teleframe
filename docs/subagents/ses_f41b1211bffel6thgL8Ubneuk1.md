# Subagent report `ses_f41b1211bffel6thgL8Ubneuk1`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f42055171ffeB7xz9npFD4Tt0c`
- title: Small controllers lang extraction (@general subagent)
- started: 2026-09-20T10:13:55Z
- messages: 42
- tokens in/out/reasoning: 59949/45228/0

---

DONE.

**Conversions (39 literals → 38 keys in `app.php`):** Home(6: info_already_submitted, invalid_card, invalid_national_code, invalid_submitted_info, already_verified, invalid_sell_data) · moaref(7: listing_registered, account_purchased, uc_purchased, referral_commission, verification_required, already_referral, referral_registered) · pricing(6: login_required, comment_min, comment_max, wallet_payment_note, gateway_not_selected, wallet_tx_already_done) · wallet(5: eid_gift, withdrawal, note_by_admin, refid_invalid, no_receipt_access) · pay(3×2 unique: payment_error, missing_info) · listing(3: submission_success, delete_fee_note, repromote_note) · hamster(3: insufficient_coins, insufficient_codes, code_created) · order(1: purchase_success) · bahamta(2: transaction_not_done, transaction_invalid) · notification(1: seller_fee_note) · uc(1: refund_note) · receipt(1: card_to_card). Only literal→`trans('app.<key>',[],'fa')` swaps; no logic/route/HMAC changes. Rendered bytes verified identical to git HEAD via diff + PHP array comparison. en/app.php mirrors fa.

**Deliberate-remain (wire-outbound / not flash-UI):** NotificationController Madeline/Youtube payloads (`سلام وقت بخیر`, `فروشنده`, `ویدیو اکانت…`, `خرید و فروش اکانت…`, afterbill/`کارمزد کسر`/`برگشتی`/`(برداشت از کیف پول)`) + frozen `Seccess*`/`Invalid action`; Listing telegram `sendMass("آگهی #… نهایی شد")`; Push `endpoint نامعتبر` / `پابجی سل` (SW JSON); CourseUc `سفارش پیدا نشد…`/`اطلاعات ارسالی اشتباه میباشد!`, UserVerification `اطلاعات هویتی…`/`خطا در استعلام کارت` (AJAX/DB); English UI (Pricing/Order/Listing: `Invalid session signature`, `Payment failed`, `Account not found…`); admin guards/logs (`Doesnt work Auth Admin`, `Change Balance…`).

**Verify:** `php -l` clean on 14 controllers + both lang files; grep filters list 17 test files; ran all: **168 passed, 2 pre-existing skips, 0 failed** (13+57+98: wallet/purchase/hamster/listing + AdminParity, ReferralSystem, BahamtaGateway, Bnpl, Storefront, AuthClean, PayLane, Finance, etc.). No commit/push; docs untouched per ownership list.
