# Subagent report `ses_f2e0d4232ffe4yQR1Oq57yRTxk`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0d7f2bffeOos6TowVOlYfgc`
- title: Audit views and head (@explore subagent)
- started: 2026-09-24T05:45:41Z
- messages: 6
- tokens in/out/reasoning: 68223/2526/0

---

**Audit findings (read-only)**

**1. Head** (`layouts/app.blade.php`): static; no CSP meta, no OG tags. Has charset utf-8, viewport, `<title>@yield('title','قانون ایران')`, static Persian meta description, `@vite` CSS + inline `<style>`. Only per-page override = `@yield('title')` (+`content`); no `@stack`/composer.

**2. Landing**: `GET /` → `LawWebController::home` → `resources/views/home.blade.php` (Laravel default `welcome.blade.php` exists but is unused). Persian/RTL via layout: `<html lang="fa" dir="rtl">`; text nodes fa. Headline: «جستجوی معنایی در قوانین ایران»; CTA button «جستجو».

**3. Pricing** (`pricing.blade.php`): h1 «قیمتگذاری ساده و شفاف»; prices from DB (IRR rial ÷10 → toman): Free → «رایگان»; Pro → ۴۰۰٬۰۰۰ تومان/ماه; Enterprise → ۲٬۰۰۰٬۰۰۰ تومان/ماه. CTA label «انتخاب و ادامه». Trial line: «هر حساب جدید ۱۴ روز آزمایشی رایگان پلن Pro میگیرد» → register link.

**4. Route names**: `home, laws.index, prices:index, console, login, register, logout` (nav); `search` (home form); `checkout.intent/checkout.show` (pricing). Pricing matches seeder exactly (pro 4,000,000 rial; enterprise 20,000,000; free 0; USD refs $99/$500).

**5. Trial exists**: `TrialProvisioner` — 14 days (`LAWSEARCH_TRIAL_DAYS`), trial plan `pro`, fields `trial_ends_at` on User+Subscription, `law:expire-trials` daily, QuotaService enforces.

**6. Zarinpal**: no UI notice in views (grep: zero `resources/views` matches). Pending state only in docs/CHANGELOG: «Live Zarinpal is pending the merchant: LAWSEARCH_ZARINPAL_MERCHANT_ID»; driver defaults to mock.
