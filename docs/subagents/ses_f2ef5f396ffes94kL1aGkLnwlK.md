# Subagent report `ses_f2ef5f396ffes94kL1aGkLnwlK`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2f009383ffefo04oMuejQgfmP`
- title: Port SystemController to clean (@general subagent)
- started: 2026-09-24T01:31:31Z
- messages: 37
- tokens in/out/reasoning: 70389/35658/0

---

Port complete. All 7 files `php -l` clean; 0 Persian string-tokens and 0 inline-validate in the new controller.

**Files created** (under `W`):
- `app/Http/Controllers/NextPanel/SystemController.php`
- `app/Http/Requests/NxPanel/System/SystemFormRequest.php` (base; JSON 422 / redirect-back, mirrors sibling NX FormRequests) + `AdminStoreRequest`, `AdminUpdateRequest`, `AdminResetPasswordRequest`, `AdminResetKeysRequest`, `AdminDeleteRequest`

**New `nxpanel.system.*` keys** (fa/en — language files NOT touched per constraint; awaiting conductor merge). Methods: `admin_created` «ادمین ساخته شد — این مشخصات را همین حالا ذخیره کنید، دیگر نمایش داده نمی‌شود», `admin_not_found` «ادمین پیدا نشد», `perms_saved` «دسترسی‌های «:admin» ذخیره شد», `password_reset` «رمز جدید «:admin» — همین حالا ذخیره کنید», `cannot_reset_own_keys` «نمی‌توانید نشست خودتان را باطل کنید», `keys_reset` «نشست‌های «:admin» باطل شد», `cannot_delete_self` «نمی‌توانید خودتان را حذف کنید», `admin_deleted` «ادمین «:admin» حذف شد». Perms (45, under `perm.<permkey>`): داشبورد و آمار / پروفایل و جستجوی کاربران / احراز هویت و تایید آگهی‌ها / مشاهده رسیدهای کارت‌به‌کارت / ثبت/حذف رسید و شارژ / سفارش‌های UC (پرشین) / … (علی خلیل) / … (یاسین) / انجام/رد سفارش UC / مدیریت UC و تنظیمات / قیمت‌گذاری اکانت / درخواست‌های درخواستی (سفارش اختصاصی) / کدهای فروش/تخفیف / دوره‌های آموزشی / درخواست‌های خریداران / سیستم معرف / لاگ‌های معرف / اکانت‌های MLGH / پیام‌های کاربران / پرداخت‌های درگاه / گزارش مالی: نمای کلی، درآمد و سود، گردش نقدی، یوسی، مالیات، کنسلی و موفق، خریدها (جزئیات) / معاملات اختصاصی (لیست و جمع مبلغ) / درگاه دوستان: مشاهده تراکنش‌های پارتنر، مدیریت پارتنرها و کلیدها، تسویه حساب پارتنر / درگاه‌های قسطی/اعتباری (BNPL) / تراکنش‌های کیف پول / لاگ عملیات ادمین‌ها / کاربران آنلاین و آمار زنده / پوش‌نوتیفیکیشن (ارسال اعلان) / تورنمنت عادی / تورنمنت عید / کاربران خارجی / آگهی‌های VIP / مدیریت مادلاین (وضعیت و کارهای عقب‌افتاده) / پشتیبانی AI (روشن/خاموش، مدل، مصرف) / تأیید خودکارِ آگهی (AdGuard) / اشراف بر باتِ تلگرام (آمار، چت زنده، سابقه) / مدیریت ادمینها (جدید).

**Mapping/creds**: `admins()`→`Clean\AdminUser` (`pubg_sell_clean`); view `id`/`name` map directly; `permission←role` (no clean column): `*` for SuperAdmin, else fixed operator set — hydrated onto each row via `hydratePermission()` matching NextPanelAuth. Password=`Hash::make(randcode(15,15))` (bcrypt, `Hash::check` login); keys1-3=`randcode(15,15)` stored raw (exact cookie format). `LegacyInputService::randcode` = `createinput` equivalent.

**adminlogs guard**: `Schema::hasTable('adminlogs')` + inner `try/catch(\Throwable)`; absent → empty `LengthAwarePaginator(0,perPage100)`. Counters in `admins()` guarded same + `JalaliService` for today.

**Deviations**: (1) free-form permission→role collapse (documented); (2) bypassed `(int)$enum` (PHP 8.3 warning) — safe `AdminRole` comparison; (3) logAction untouched.
