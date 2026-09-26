# Subagent report `ses_f6025eb56ffeZJN0Vf4uG3pLLZ`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Read configs and tests (@general subagent)
- started: 2026-09-14T12:17:44Z
- messages: 3
- tokens in/out/reasoning: 74424/5087/0

---

# Business Rules & Configuration Extraction

## 1. `config/listing.php`

| Key | Default | Env override |
|---|---|---|
| `vip_gate` | `20000000` (toman) | `LISTING_VIP_GATE` |
| `exchange_dollar_toman` | `60000` (toman per USD) | `LISTING_EXCHANGE_DOLLAR_TOMAN` |

**Presoff discount/fee ladder** (`presoff_tiers` — descending first-match, mirrors `PresoffService::calculate()`):
- `>= 20,000,000` → 7%
- `>= 15,000,000` → 6%
- `>= 10,000,000` → 5%
- `>= 5,000,000` → 4%
- `>= 2,000,000` → 3%
- `>= 100,000` → 5% *(legacy duplicate 5% tier — preserved quirk)*
- `>= 0` → 2%

**Games/categories** (`games`): `pubg`, `callof`, `clan`, `othergames`, `channelpage`, `warzone`, `all`

**Sorts** (`sorts`):
- `price`: `hightolow` → DESC, `lowtohigh` → ASC
- `lvl`: `hightolow` → DESC, `lowtohigh` → ASC
- `default`: `id` DESC

Note: there is **no explicit sell-fee key**; the sell fee is the presoff % applied via `applyFee` (see test #5 below). No env override for tiers/games/sorts (business constants, safe to commit).

## 2. `config/telegram.php`

**Channel handles** (env-overridable):
- `pubg`: `jkehnchiugweicuybewoihcniur3526` (`TELEGRAM_CHANNEL_PUBG`)
- `en`: `INFiNiTY_PUBGSELL_EU` (`TELEGRAM_CHANNEL_EN`)
- `vip`: `IRANIPUBGMOBILE` (`TELEGRAM_CHANNEL_VIP`)
- `vip_en`: `IRANIPUBGMOBILE_EN` (`TELEGRAM_CHANNEL_VIP_EN`)
- `callof`: `callof_sell` (`TELEGRAM_CHANNEL_CALLOF`)
- `warzone`: `warzonepubgsell` (`TELEGRAM_CHANNEL_WARZONE`)
- `eitaa_pubg`: `@jkehnchiugweicuybewoihcniur3526` (keeps legacy `@` prefix) (`TELEGRAM_CHANNEL_EITAA_PUBG`)
- `eitaa_callof`: `@callof_sell` (`TELEGRAM_CHANNEL_EITAA_CALLOF`)
- `pubg_default` / `pubg_alt` / `pubg_en`: `...-NOT-SET` placeholders (env-only, no real defaults; used by `TelegramNotifyService` peer resolution)

**Admins**:
- `support_fa`: `wintothegod` (`TELEGRAM_ADMIN_SUPPORT_FA`)
- `support_en`: `pubgselleu` (`TELEGRAM_ADMIN_SUPPORT_EN`)

**Peers**: `admin` → `TELEGRAM-PEER-ADMIN-NOT-SET` (env-only placeholder)

## 3. `config/payment.php`

- **Default driver**: `idpay` (Shetabit Multipay)
- 17 drivers mapped: asanpardakht, behpardakht, idpay, irankish, nextpay, parsian, pasargad, payir, paypal, payping, paystar, poolam, sadad, saman, yekpay, zarinpal, zibal

**Drivers with real env-driven values:**
- **idpay**: `merchantId` = `IDPAY_MERCHANT_ID` (default `test-idpay-merchant-id`), `callbackUrl` = `IDPAY_CALLBACK_URL` (default `http://localhost/payment/callback`), `sandbox` = `IDPAY_SANDBOX` (default **true** — test environments)
- **saman**: `merchantId` = `SEP_MERCHANT_ID` (default `test-sep-merchant-id`), `callbackUrl` = `SEP_CALLBACK_URL` (default `http://localhost/pay/a`)

All other drivers: empty credentials, `http://yoursite.com/path/to` placeholder callbacks. Notable fixed values: payir `merchantId` = `test`; paypal `mode`=normal (+sandbox URLs); zarinpal modes normal/sandbox/zaringate; zibal modes normal/direct; yekpay fixed `fromCurrencyCode`=978 (EUR), `toCurrencyCode`=364 (IRR); pasargad `certificateType`=`xml_file`.

## 4. `config/site.php`

- `uc.maneguc_csv`: env `SITE_UC_MANEGUC_CSV` — **no default** (when unset, UCService falls back to cached `$varInfor['maneguc']` bundle, default `'no'`)
- `backlinks.tokens.main`: `SITE-BACKLINK-TOKEN-MAIN-NOT-SET` (placeholder)
- `backlinks.tokens.uc`: `aU1w32D4wX1U6s7IN6z05502K6fB0F` (`SITE_BACKLINK_TOKEN_UC`) — used by `StorefrontService::backlinkUC()`
- `backlinks.tokens.courses`: `aU1sgkj543U6s7IN6z052502K6fB0F` (`SITE_BACKLINK_TOKEN_COURSES`) — `StorefrontService::backlinkCourses()`
- `contacts.phone`: `SITE-CONTACT-PHONE-NOT-SET`; `contacts.email`: `SITE-CONTACT-EMAIL-NOT-SET`

## 5. `PresoffServiceTest` (Feature)

- **Ladder** validated at exact boundaries: 20M→7, 25M→7, 15M→6, 10M→5, 5M→4, 2M→3, 100K→5, 500K→5, 99999→2, 0→2. Confirms the duplicate-5% quirk at `>=100,000` is real.
- `ListingService::calculatePresoff` delegates to `PresoffService::calculate` (parity across 7 prices).
- **Math**: buyer discount = `ceil(price − price×p/100)`; seller fee = `ceil(price + price×p/100)` (e.g. 1,000,000 @5% → 950,000 discount / 1,050,000 fee). Both cast to int.

## 6. `IpBlockParityTest` (Feature)

- **State machine on P3 (`pubg_sell_clean`)**: legacy `wait→wait2→wait3→wait4→block` = P3 int `4→3→2→1→0`. 5th hit (wait4→block) returns `true` (blocked); hits 1–4 return `false`.
- **`check(true)` (justcheck)**: returns `true` when `status=0` (blocked).
- **Expiry**: `updated_at` older than 86400s (test rewinds 86401s) → unblocks back to `status=4` (wait).
- **`open the block`** description string → unblocks to wait (status 4).
- **Login die preserved**: `UserLoginController` must contain `die('Your IP been block')` and reference `IpBlockService`.
- **apitel**: `TelegramNotifyService::groupApi()` token must equal `config('services.telegram.bot_token')` and must NOT contain legacy hardcoded `1308733859`.

## 7. `ListingCaptionParityTest` (Feature)

- **PUBG caption**: FA gets `#پابجی`, EN gets `#Pubg` + `Global`; channel id = `jkehnchiugweicuybewoihcniur3526`; `vip=false`; `ناموجود` (out-of-stock) shown when `ss=no`. Korean region → `koreie` in EN.
- **000-quirk**: discounted price 1,000,000−5% = 950,000 → `substr(...,0,-3)='950'+1='951'` + `.000` → shown as **951,000** with `<strike>1,000,000</strike>`.
- **Fee branch quirk**: when both buyer-off and seller-off active, the strikethrough flips to the fee'd price `<strike>1,051,000</strike>` (legacy `$changevaribale` swap).
- **Dollar block** (EN): 6,000,000 toman ÷ 60,000 = 100 × `darsadoffen`=1 → `€100 EUR` struck; off = `100 − (100×25%)` = **€75 EUR**.
- **Translation oracle**: FA caption embeds original FA value; EN caption routes the *same field* through translator (e.g. `اسم اکانت تست` → `TEST ACCOUNT NAME`).
- **Eitaa caption**: `#کلن`, `تعداد اعضا` (member count), short-link prefix `pubg-sell.ir/r/`.

## 8. `UcCourseCleanTest` (Unit)

**UC:**
- `getUcPrice` reads from `uc_products` table matching `uc_amount` + `status=0` + `in_stock`; returns price or **0** if no product (9999 UC → 0).
- `calculateUcOrder('60:1')`: totalPrice=150,000, `howmany60uc`=1, formatted `'60'`. `'60:2,300:1'`: total=1,000,000 (2×150K + 700K), `howmany60uc`=2, formatted `'60+60+300'`.
- **Daily limit**: max **2× 60-UC orders/day** per user (adding a 3rd 60-UC → `false`). Limit counts only 60-UC orders; **300-UC orders don't count** (5× 300 still allowed).
- Duplicate guard: `UcOrder::byReferenceNumber('REF_12345')` finds existing; returns null for unknown.

**Courses:**
- `userHasCourse(username, slug)`: `true` only for **active** purchase (`status=0`); **refunded** (`status=1`) → `false`; unknown user → `false`.
- `fulfillCourseOrder(username, slug, price, ref, ?, gateway, trno, ip)` creates `CoursePurchase` with `purchased_at` set.
- `CoursePurchase::byReferenceNumber` lookup; `Course::published()` scope returns only `status=0`.

## 9. `PriceBookParityTest` (Unit)

**Validation:**
- `price()` rejects empty/whitespace/`<3` chars: `['ok'=>false, 'text'=>'', 'error'=>'توضیحِ اکانت خالی است']` — **before any AI call**.
- Images-only request (`'x'` + screenshots) **skips** the text-length gate (legacy branch) and reaches the AI with `تصویر` flags and `توضیحِ اکانت از کاربر: x`.

**AI seam (z.ai, Anthropic-compatible):**
- URL `https://api.z.ai/api/anthropic/v1/messages`; headers `Authorization: Bearer <ZAI_API_KEY>`, `anthropic-version: 2023-06-01`; body `model=glm-5.3-flash`, `max_tokens=8192`, `role=user`, system prompt = expert pricing (`کارشناسِ باتجربهٔ...`, no `مشاورهٔ خرید` in sell mode).
- User prompt sections: `== کتابِ قیمت` (book file embedded), `== اطلاعاتِ امروز و اکانتِ درخواستی` with today's `شمسی` date.
- Response contract `['ok','text','error']`; AI text IS the estimate.
- **Buy-advice mode** (`seller_price` arg): system gains `مشاورهٔ خرید` + `🟢 بخر / 🟡 چانه بزن / 🔴 نخر`; user prompt quotes `قیمتِ پیشنهادیِ فروشنده: 10,000,000 تومان (10M)`.
- **Fail-open**: no `ZAI_API_KEY` → `error='کلیدِ z.ai تنظیم نشده است (ZAI_API_KEY در .env)'`, no HTTP call. HTTP error (503) → ok=false, error echoes message. **Empty AI answer** → `error='پاسخ خالی از مدل'` (not success).

**`smsAnswer()`:**
- Rejects short desc (`اکا`, empty) with same empty-desc error.
- `parseToman` extracts citable sum from AI text (7 میلیون → 7,000,000). **No money in AI text** → `ok=false`, `toman=0`, `error='پاسخِ AI مبلغِ قابلِ استنادی ندارد'` (never sent to customer). Text truncated to exactly **950 chars** (varchar(1000) legacy column).

**`parseToman` branches:** `۴ میلیون`→4,000,000; `2.5 میلیون`→2,500,000; `۴/۵`→4,500,000 (Persian `/` = decimal); `۷۰۰ هزار`→700,000; `۵ میلیارد`→5,000,000,000; raw `12000000`→12,000,000; `1,500,000`→1,500,000; bare 4-digit `۳۵۰۰`→3,500,000 (thousand-shorthand). **Un-citable:** `<500` (۲۵۰→0), too small (۱۲→0), no digits, empty, Arabic thousands separator `۱٬۵۰۰٬۰۰۰` NOT stripped → 0.

**Helpers:** `faDigits` converts both Persian and Arabic digits. `keywords()` drops stopwords+numbers (keeps `سیزن/الایت/یوسی/زیاد`, `لول/گلد`). `comparables()` returns `[]` with no DB query when keywords empty. `rankFamily`: کانکراتور/ایس/دایموند/کرون/crown/گلد/پلاتینیوم/برنز-نقره; unknown→`''`. `looksPricable`: requires ≥15 chars after strip_tags (with or without attrs).

**ZaiClient:** empty prompt → `error='پرامپت خالی است'`; `askWithImages` falls back to text-only when no readable images (exactly 1 request); `parseResponse` 500→`error` from message, 429→`rate_limited=true`.

## 10. `P3PaymentCleanTest` (Unit)

- `generateUniqueResNum` + create → Pending record, amount, IP round-trip; `byReservationNumber` lookup.
- Verify path writes `status=Verified`, `bank`, `reference_number`, JSON `payload` (`TRACENO`, `username`).
- **Duplicate verification**: a `Verified` record stays Verified (reject path).
- Failed → `PaymentStatus::Failed`.
- Reservation numbers unique (distinct ids).
- Scopes: `pending()` returns only status=Pending (2 of 3); `forUser(user_id)` returns user's payments.

## 11. `AuthCleanTest` (Unit)

**P3\User clean-schema defaults:** `gift_status='yes'`, `barcode=0`, `user_type='member'`, `sms_attempts=0`, `status=Active (0)`; **no** legacy columns ip/timesend/key1/getgift/typeuser.
- Auto-register path writes username+password+name+email; password hash verifies.
- Login OTP success: password replaced by OTP hash, `barcode` reset to 0; `updated_at` replaces `timesend`.
- Wrong password: `barcode` increments; `gift_status` untouched.
- First-login branch: `gift_status` flipped (no→yes).
- **AdminLog** write shape: `rowprocess` (int), `cpuprocess` (string), `note` (JSON `{key1,key2,key3}`); has `created_at`; `AdminLog::byUser()` scope.
- **IpBlockService** full state machine re-validated on clean schema: 4→3→2→1 (allowed) → 0 (blocked, `check` returns true); `check(true)` sees blocked; `open the block` unblocks to status 4 and records description (username).

## 12. `ReferralSystemTest` (Feature)

- **`makemf`** (`POST /post/moaref/register`): creates `moarefs` row with `username`, `ss='active'`, auto-generated `codemoaref`; redirects to `moaref`.
- **Cookie** (`GET /mf/REF123`): redirects to `/`, sets cookie `moarefisode=REF123`, increments `clickall` 0→1.
- **Commission chain** (`moarefController::moareflog`): with `benefit_mf_sell=10` (10% from `$request->var_infor`), sale of 100,000 → `rowsell=1`, `pricesell=10,000` (+10% on seller side); item stamped with referrer code `clash.moarefisode='REF123'`; `moareflogs` row records `username`=referrer, `buyer`, `which`=item id. Delegates to `walletController::cpuadmin`.

## 13. `WalletControllerTest` (Unit)

- **Deposit** (`processWalletDeposit(price, desc, payto=true, +balance=true)`): balance +amount; `wallet_transactions` row with `reference_number`, user_id, `amount` (+), `balance_after`, `type='deposit'`, `note`.
- **Sale/subtract** (payto=true, +balance=false): balance −amount; record `amount=-price`, `type='sale'`.
- **Pending**: payto=false → balance unchanged.
- **Settlement** (`processSettlement(refid, payto)`): finalizes pending `type='sale'`, deducts (300 refid → 1000→700), returns `'ok'`.
- **Double-spend guard**: second `processSettlement` on same refid → `'این تراکنش قبلا انجام شده'`, balance deducted only once (900).
- **Ownership guard**: different user settling another's refid → `'شما دسترسی پرداخت فیش را ندارید'`.

**Key cross-cutting rules:** preoff % doubles as both buyer discount and seller fee; VIP posting gate 20M toman; UC daily limit = 2× 60-UC/day; IP block after 5 hits with 24h expiry; wallet settlement is double-spend and ownership protected.
