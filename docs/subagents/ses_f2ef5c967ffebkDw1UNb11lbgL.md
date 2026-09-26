# Subagent report `ses_f2ef5c967ffebkDw1UNb11lbgL`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2f009383ffefo04oMuejQgfmP`
- title: Compliance fix 7 NX controllers (@general subagent)
- started: 2026-09-24T01:31:42Z
- messages: 40
- tokens in/out/reasoning: 68075/49456/0

---

Both mechanical tests pass. Here is the report.

## REPORT

**Files changed (7):** `NextPanel/PartnerGwController.php`, `PanelController.php`, `ReceiptController.php`, `FinanceController.php`, `CodeController.php`, `PrefsController.php`, `AuthController.php`.

**FormRequests created (10):** `NxPanel/PartnerGw/PartnerGwFormRequest` (abstract base; also hosts `STATUS_LABELS` const so the frozen view `partnergw/index.blade.php:40/56/111` still resolves `PartnerGwController::STATUS_LABELS` — controller now does `const STATUS_LABELS = PartnerGwFormRequest::STATUS_LABELS;`), `StorePartnerRequest`, `SettleStoreRequest`; `NxPanel/Receipt/ReceiptFormRequest`, `ReceiptStoreRequest`, `ReceiptActionRequest`; `NxPanel/Code/CodeFormRequest`, `CodeStoreRequest`, `CodeDestroyRequest`; `NxPanel/Auth/AuthLoginRequest`. All extend `PreservingRedirectFormRequest` (422-JSON/redirect-back parity with legacy `$request->validate()`).

**Literals extracted (Σ80→0):** PartnerGw 33→0, Panel 21→0, Receipt 13→0, Finance 6→0, Code 4→0, Prefs 2→0, Auth 1→0. **Inline validations moved (7):** PartnerGw 2 (storePartner, settleStore), Receipt 2 (store, action), Code 2 (store, destroy), Auth 1 (login). `FinanceController::DEAL_STATUSES` const→`dealStatuses()` (no external refs).

**New keys (value, placeholders):**
- `nxpanel.panel.digit_0..9` = ۰۱۲۳۴۵۶۷۸۹; `adigit_0..9` = ٠١٢٣٤٥٦٧٨٩.
- `nxpanel.partner_gw.` status_pending در انتظار, status_paid موفق, status_canceled کنسل شده, status_failed ناموفق, status_expired منقضی, status_mismatch عدم تطابق, status_verify_pending در انتظار بررسی, added_log «پارتنر درگاه «:name» افزوده شد (#:id)» [name,id], added_success پارتنر با موفقیت اضافه شد., active فعال, inactive غیرفعال, toggle_log «پارتنر «:name» :label شد» [name,label], toggle_success وضعیت پارتنر به «:label» تغییر یافت. [label], regen_log کلید API پارتنر «:name» بازسازی شد [name], regen_success کلید API جدید صادر شد., field مدل, no_settle_payments تراکنش قابل تسویه‌ای برای این پارتنر انتخاب نشده است., net_exceeds مبلغ خالص تسویه از جمع تراکنش‌های انتخاب‌شده بیشتر است., settle_log تسویهٔ پارتنر «:name» انجام شد (:count تراکنش) [name,count], settle_success تسویهٔ :name با موفقیت ثبت شد (:count تراکنش). مبلغ خالص: :net تومان. [name,count,net], settle_delete_log تسویهٔ تسویه شده پارتنر «:name» حذف شد [name], settle_delete_success تسویه حذف شد؛ :count تراکنش به حالت تسویه‌نشده برگشت. [count].
- `nxpanel.receipts.` stored رسید :amount تومانی ثبت شد [amount], not_found رسید پیدا نشد, no_delete_access دسترسی حذف ندارید, deleted رسید حذف شد, no_hide_access دسترسی مخفی‌کردن ندارید, hidden رسید مخفی شد, invalid_mobile شماره موبایل معتبر وارد کنید (مثلاً 09123456789 یا +98 912 345 6789), already_charged این رسید قبلاً شارژ شده است, card_to_card کارت به کارت, wallet_charged کیف پول :username به مبلغ :amount شارژ شد [username,amount].
- `nxpanel.finance.` like_refund %برگشت%, like_cancel %کنسل%, status_yes ✅ موفق, status_canceled ❌ کنسل, status_open ⏳ باز, status_all همه.
- `nxpanel.codes.` percent_required برای کد خریدار درصد تخفیف الزامی است, created کد «:code» ساخته شد [code], deleted کد حذف شد.
- `nxpanel.prefs.` admin_not_found ادمین شناسایی نشد, saved تنظیمات شخصی شما ذخیره شد.
- `nxpanel.auth.bad_credentials` نام کاربری یا رمز عبور اشتباه است.
- Reused existing: `nxpanel.dashboard.no_access` شما به این بخش دسترسی ندارید.

**Verify:** 17 files `php -l` clean; `artisan test --filter ControllerStandardsTest` → **2 passed** (form request exhaustiveness ✓, persian literals ✓, total=220). No in-flight failures observed.
