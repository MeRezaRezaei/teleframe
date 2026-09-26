# Subagent report `ses_f2ef6ac01ffeoKqmrhFJT2v4DO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2f009383ffefo04oMuejQgfmP`
- title: Port BnplController to clean (@general subagent)
- started: 2026-09-24T01:30:44Z
- messages: 19
- tokens in/out/reasoning: 112688/26438/0

---

All files pass `php -l`; token scan confirms 0 Persian literals and no inline validation.

## Files created
- `app/Http/Controllers/NextPanel/BnplController.php`
- `app/Http/Requests/NxPanel/Bnpl/BnplFormRequest.php`
- `app/Http/Requests/NxPanel/Bnpl/GateSaveRequest.php`
- `app/Http/Requests/NxPanel/Bnpl/GateTestRequest.php`
- `app/Http/Requests/NxPanel/Bnpl/LinkCreateRequest.php`
- `app/Http/Requests/NxPanel/Bnpl/LinkCancelRequest.php`

## New `nxpanel.bnpl.*` keys (trans(…, [], 'fa'))
- `gateway_unknown` → `درگاه ناشناخته`
- `gateway_row_missing_sql` → `ردیف درگاه پیدا نشد — فایل SQL اجرا شده است؟`
- `percent_invalid` → `درصد باید عددی بین ۰ تا ۹۹ باشد`
- `price_range_invalid` → `رنج قیمت معتبر نیست`
- `min_max_conflict` → `حداقل قیمت نمی‌تواند از حداکثر بیشتر باشد`
- `saved` → `ذخیره شد`
- `gateway_row_not_found` → `ردیف درگاه پیدا نشد`
- `test_error` → `خطا: :error` (placeholder `:error`)
- `gateway_not_enabled` → `درگاه انتخاب‌شده فعال نیست`
- `amount_too_small` → `مبلغ باید حداقل ۱۰۰۰ تومان باشد`
- `amount_too_large` → `مبلغ خیلی بزرگ است`
- `target_invalid` → `شمارهٔ کاربر هدف معتبر نیست (۰۹...)`
- `token_error` → `خطا در ساخت توکن یکتا — دوباره تلاش کنید`
- `link_created` → `لینک ساخته شد`
- `link_not_found` → `لینک یافت نشد`
- `link_not_cancelable` → `فقط لینک‌های در انتظار قابل لغو هستند`
- `link_canceled` → `لینک لغو شد`

## Design decisions / guards / deviations
- **Credentials synthesis (view-shape)**: legacy `bnpl_gateways.credentials` JSON moved to child table `bnpl_gateway_credentials`. `index()` rehydrates `$gw->credentials` (= the exact legacy JSON string) via `pluck(credential_value, credential_key)` + `json_encode(JSON_UNESCAPED_UNICODE|SLASHES)` — same flags legacy writ with — so the frozen view decodes unchanged. Wrapped in try/catch (child table missing ⇒ `[]`).
- **Credentials write**: `save()` upserts only request-sent allowed keys (`updateOrCreate` per `credential_key`); keys absent from request and keys not in `credFields()` are preserved/ignored exactly as legacy (`$current` merge semantics).
- **No dead-table tenant**: all four bnpl_* tables are clean-homed on `pubg_sell_clean`; no `Schema::hasTable` guards needed. Missing-table parity (view's SQL card) preserved via model-query try/catch.
- FormRequests mirror only the legacy `validate()` blocks (`gkey/enabled/add_vat/note`, `gkey`, `gateway/note`, `id`). percent/min/max/amount/target stay as soft `fail()` guards because legacy pre-normalized fa-digits/commas before its own checks — moving them would change responses. Body uses `$request->validated()`; raw numeric fields read via `$request->input()` like legacy.
- `test()` keeps driver+`testConnection()` inside try/catch (returns soft fail on both unknown-driver and connection errors); `logAction` texts stay ASCII.
- 0 Persian literals / 0 inline validation across all new files → `ControllerStandardsTest` baseline (220) and exclusion list untouched.
