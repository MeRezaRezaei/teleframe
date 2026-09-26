# Subagent report `ses_f6029a2ceffee8nKQZTqhIAXBE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Search anti-fraud and rules (@general subagent)
- started: 2026-09-14T12:13:41Z
- messages: 7
- tokens in/out/reasoning: 122447/6983/0

---

# Codebase Exploration: Anti-Fraud & Business Rules

## 1. Anti-Fraud Patterns

### Daily limits
- `app/Services/UCService.php:87-106` — `checkDailyLimit($howmany60uc): bool` — max **2× 60-UC packs/day**. Authed users: counts `UcOrder::recentForUser()` filtered by `uc_description === '60'`. Guests: cookie `uc60_guest` (`{start, count}`) with 86400s window.
- `app/Services/UCService.php:114-135` — `updateDailyLimit()` — no-op for authed (DB tracks); guests get a `uc60_guest` cookie with 1440-min lifespan, `SameSite=Lax`.
- `app/Models/P3/UcOrder.php:59-65` — `recentForUser(int $userId, int $windowSeconds = 86400)` scope chain `forUser()->since()`.
- `tests/Unit/UcCourseCleanTest.php:87,93,110` — `test_check_daily_limit_under_limit`, `_at_limit`, `_non_60_uc_always_allowed`.

### Min/max price
- `app/Bnpl/BnplGateway.php:81-82` — BNPL gateway gating:
  ```php
  if ((int)$row->min_price > 0 && $amountToman < (int)$row->min_price) return false;
  if ((int)$row->max_price > 0 && $amountToman > (int)$row->max_price) return false;
  ```
- `app/Bnpl/BnplGateway.php:141-142` — `$min = (int)$row->min_price; $max = (int)$row->max_price;` range logic.
- `database/migrations/2026_09_12_000082_create_bnpl_gateways_table.php:20-21` — `min_price`/`max_price` unsignedBigInteger default 0; seeds for digipay/snapppay/tara/torobpay all `min 0, max 0`.

### Fraud / spam / duplicate
- `app/Services/Ai/AdGuard.php` — AI ad-approval guard: `const VIOLATIONS = ['spam','adult','political','contact_info','irrelevant']` (L21), `DUP_MASKABLE` (L27), Persian duplicate-claim regex `DUP_CLAIM_RE` `/تکرار|کپی|سرقت|دزد|یکسان|...|duplicate|stolen|steal|copy/iu` (L30), `classifyDuplicates()` (L133), prompter forbidding model from reporting duplicates as spam (L332-333).
- `app/Services/Ai/AdDedupe.php:352` — instructs model to mark `duplicate_of` when screenshots/meta genuinely match the same account.
- `app/Console/Commands/AdsAiReview.php:37` — "AI review of the pending ad-approval queue (spam, adult, political, contact info, duplicates)".
- `app/MadeLine/MadeLineProto.php:154-195,859-865` — Telegram spam-bot checks; throws `LogicException` when spam-bot response shape changes.
- `app/Http/Controllers/hamsterkeyController.php:41-48` — duplicate `codes` detection (`DB::table('codes')` grouping, likely by user/ip).
- Payment duplicate guards: `tests/Unit/P3PaymentCleanTest.php:67 test_duplicate_verification_is_rejected`; `app/Services/UCService` + `UCController` via `UcOrder::byReferenceNumber`.

### IP blocking
- `app/Services/IpBlockService.php` — full state machine. States `wait→wait2→wait3→wait4→block` mapped to P3 `ip_blocks.status` ints (`4→wait, 3→wait2, 2→wait3, 1→wait4, 0→blocked`). `BLOCK_EXPIRY = 86400`. Auto-unblock + reset to `wait` after 24h (L48-49, 69-70). `check(true,...)` = justcheck (L45-55), `check(false,...)` advances the ladder 4 repeats → block (L75-84, returns true on final hop).
- `app/Http/Controllers/Auth/UserLoginController.php:35,46,61,142` — `IpBlockService::check()` wired into login/register: `die('Your IP been block')` on login attempts, register attempts, and `'open the block'` unblocks.
- `app/Models/ipblock.php` — legacy IP-block model (table `ipblocks`).
- Tests: `tests/Feature/IpBlockParityTest.php:27-65` (asserts DB status 4→3→2→1→0 ladder), `tests/Unit/AuthCleanTest.php:140-175`, `tests/Unit/RedLineFilterParityTest.php:67`.

### Blacklist / whitelist
- `app/Http/Controllers/ListingController.php:182-183` — blacklist protects P3 fields against mass-assignment via ajax: `['id','row','auth_token','key1','key2','remember_token','image1','created_at','updated_at']` → `'Field is protected'`.
- `app/Bnpl/SnappPayDriver.php:19,230` — server IP must be **whitelisted** by SnappPay.

### Ban / banned (Models/)
- `app/Enums/UserStatus.php:8` — `case Banned = 1`.
- `app/Enums/ListingStatus.php:10` — `case Banned = 3` (listing-level ban).
- `app/Models/P3/User.php:114-116` — `scopeBanned` (`status = UserStatus::Banned`); `scopeActive` L111.
- `app/Models/P3/User.php:142,a` — `topSellers()` orders by `referral_sell_count` DESC **excluding banned** (test: `P3MarketplaceApiTest.php:44-49` — user with 200 sells but `Banned` not in result).
- `app/Enums/BotUserStatus.php` + `app/Models/P3/BotUser.php:57` — bot-user active scope (has banned concept).
- `app/Services/StorefrontService.php:249` — public listings exclude `[ListingStatus::Pending, ListingStatus::Banned]`.
- `app/Services/SitemapService.php:142` — sitemap excludes `Banned` listings.
- `app/MadeLine/MadeLineProto.php:1196-1215` — Telegram `chatBannedRights` enforced for channel members.
- `app/Services/UserService.php:12-26` — `checkUserStatus`: only `auth='true'` users verified; **international `+` phone numbers auto-verified** (fraud bypass risk worth noting).

## 2. Price Validation Rules

- **No explicit `price.*validation` / `validate.*price` FormRequest rules exist.** Only hit is `tests/Unit/PriceBookParityTest.php:105-116` (`test_price_with_only_images_skips_the_text_validation`). Validation is done inline in controllers, not via validation rules.
- `price_en` (USD price, nullable int) — used for EN-site pricing:
  - `app/Services/OrderService.php:20` — base price: `if ($siteName === 'pubgen' && $listing->price_en != 0) ? price_en : price` (EN price overrides toman).
  - `app/Services/ListingCaptionService.php:100-102` — caption: `$pricedoller = price_en == 0 ? price : price_en; / priceofdollor`.
  - Views `resources/views/inc/acount3.blade.php:213-218,228-233`, `acount2.blade.php:175-180,197-202`, `auth/dashboard/viea.blade.php:69-74` — same `price_en == 0` fallback idiom.
  - Present on: `P3/Listing.php:29,57`, `P3/BotOffer.php:23,31`, `P3/UcProduct.php:20`, `clash.php:25,53`.

### priceofdollor / darsadoff (exchange-rate & discount settings, read from `information_settings` — `var_infor`)
- `app/Services/OrderService.php:35` — `$pricedoller = ($priceAfterDiscount / $varInfor['priceofdollor']) * $varInfor['darsadoffen']` (pubgen EN pricing).
- `app/Services/ListingCaptionService.php:99-106` — `priceofdollor` (fallback `config('listing.exchange_dollar_toman')` = 60000), discount multipliers `darsadoff` (FA) and `darsadoffen` (EN).
- `app/Http/Controllers/postformController.php:117-118` — price-range filters: `$price * priceofdollor / darsadoffen` for `pubgen`.
- `app/Services/SiteSettingsService.php:40-41,62,355-356` — defaults `darsadoff=0, darsadoffen=0, priceofdollor=0`; runtime normalized `darsadoffen=1, priceofdollor=60000`.
- `resources/views/inc/paystep.blade.php:4-5` — `$pricedoller = priceofdollor`, then `-= priceofdollor/darsadoff`.
- DB: `information_settings` migration `2026_09_12_000006:43-44` (`priceofdollor` int, `darsadoffen` decimal(5,2)).

## 3. Referral Edge Cases

- **Self-referral guard** — `app/Http/Controllers/moarefController.php:41-44`:
  ```php
  if ($moaref->username == $username) { self::removecoockie(); return 'no'; }
  ```
  Clears the `moarefisode` cookie and aborts commission when the buyer IS the referrer. Recorded in `docs/CONTROLLER_ANALYSIS.md:275` ("prevents self-referral").
- `moarefisode` — the 7-day referral **cookie** + a column stamped on `clashes`, `buys`, `ucs`:
  - Cookie set: `moarefController.php:115-122` (`createcoockie` → `Cookie::queue('moarefisode', $codemoaref, 60*24*7)`, increments `clickall`). Route `web.php:262` `GET /mf/{codemoaref}` (public, no auth).
  - Stamped on records: `moarefController.php:51` (clash on sell), `:63` (buy), `:71` (uc). Also `app/Services/ListingService.php:411-412` (reads `$_COOKIE['moarefisode']` at sell; NOTE: direct `$_COOKIE` access, not `request()->cookie()`), `MadeLine.php:611-612` (buy path).
  - Applied retroactively at payment: `moarefController.php` `moarefset` path (L48-71 area) updates the record's `moarefisode`.
  - Clean-schema rename: `moarefisode → referral_code` (docs/p3-schema-as-used.md:36-37; CHANGELOG_AI.md:415). `P3\UcOrder::fillable` has `referral_code` (UcOrder.php:31).
  - Referral `noe='buy'` edge: commission only paid on `$buyending == true` (L55-64); otherwise only `rowbuy += 1` + stamps cookie. Unknown `noe` → cookie cleared, returns `'no'` (L74-77).
- `benefit_mf` commission config (site settings, %):
  - `benefit_mf_sell` (list fee %) — `moarefController.php:48-50`: `ceil(($pricepay * percent) / 100)`, adds to `pricesell`.
  - `benefit_mf_buy` (share of site profit %) — `:56-59`: `ceil((($pricepay - $pricereg)) * percent / 100)`.
  - `benefit_mf_uc` (UC %) — `:68-70`: `ceil(($pricepay * percent) / 100)`.
  - Auto-credit: `moarefController.php:79-81` — `walletController::cpuadmin($priceend, "سود معرف ...", true, $moaref->username)` for `buy-ending true` or non-`buy`.
  - Defaults `= 0`: `SiteSettingsService.php:35-37`, docs/database/SEEDER_HARVEST.md:47-49.
- **No "same user" guard beyond the direct username equality** — search for `self.*referral|same.*user` only hit a comment in `Admin/NotificationController.php:165` ("same user-hostile noe=true credit" — unrelated). Cookie is also honored for **guest sellers** in `ListingService.php:411`.

## 4. Rate Limiting & Throttling

- Custom named limiter: `app/Providers/RouteServiceProvider.php:45-47` — `RateLimiter::for('public_post', ... Limit::perMinute(10)->by($request->ip()))`.
- Applied: `routes/web.php:279` (`throttle:public_post` on hamster get_code + both loginuser endpoints), `routes/web.php:307` (nested `pubgdomin` group: createcode, receiptprice).
- `routes/web.php:100` — commented-out ajax comment-cleaning route `->middleware('throttle:3,1')` (3/min).
- `app/Http/Controllers/Auth/VerificationController.php:40` — `$this->middleware('throttle:6,1')->only('verify','resend')` (email verification).
- `app/Http/Kernel.php:52` — `'throttle:api'` rate-limiter group; `:72` binds `ThrottleRequests`.
- `config/auth.php:94` — `'throttle' => 60` (login).
- **Notable gap:** the auth-less `/mf/{codemoaref}` cookie-setter (`web.php:262`) and the authless `/mf` flows are NOT throttled — cookie spam / click-inflation on `moarefs.clickall` is unmitigated.

## 5. Listing Creation Rules

### sell_fee
- `app/Services/ListingService.php:51-67` — flat per-listing sell fee `(int) config('listing.sell_fee', 2000)` (default 2000 toman; **key not defined in config/listing.php**, pure fallback). Wallet split payment: full wallet cover (`walletController::cpu($fee,'ثبت آگهی')`), or partial (reserve balance, remainder via gateway, `$feeForGateway = $fee - $cache`).
- Views gate seller surcharge by `feeselleroff` setting: `auth/dashboard/sell.blade.php:93-95,1180,1508,1735,1882,2083`; `admin NotificationController.php:155,226,246` — fee flag toggles whether the 7% (`$user->darsad ?? 7`) deduction applies. `feeselleroff='yes'` → no fee.
- `feeselleroff` default `'no'` (migration 000006:35; SiteSettingsService.php:45,354), supports `'yes'` (migration) vs `0` in snapshot (`__snapshots__/site_settings_defaults.php:25` — type inconsistency).

### vip_gate
- `config/listing.php:16` — `'vip_gate' => (int) env('LISTING_VIP_GATE', 20000000)` (20M toman threshold).
- `app/Services/ListingService.php:32` — `$viprequest = ($ppri >= vip_gate) ? 'yes' : 'no'` (VIP flag set at listing creation).
- `app/Models/clash.php:90-94` — `scopeVip` filter `price >= vip_gate`.
- `app/Services/ListingCaptionService.php:129` — caption marks listing `vip` when `price >= vip_gate`.

### PresoffService (discount/fee ladder — single source of truth)
- `app/Services/PresoffService.php:25-34` — `calculate()` ladder:
  ```
  >= 20000000 → 7%
  >= 15000000 → 6%
  >= 10000000 → 5%
  >= 5000000  → 4%
  >= 2000000  → 3%
  >= 100000   → 5%   (legacy duplicate tier, preserved)
  else        → 2%
  ```
- `applyDiscount()` L45-48 — buyer side: `ceil(price - price*presoff/100)`.
- `applyFee()` L57-60 — seller side: `ceil(price + price*presoff/100)`.
- Consumers: `ListingService.php:167` (`calculatePresoff` delegate), `:393` (`fulfillListing` — stamps `discount_preset`), `OrderService.php:37,43` (both pubgen/fa branches via `applyDiscount`, FA keeps the `substr(…000)` 000-normalization quirk in OrderService, not in the service — doc at ListingCaptionService.php:13-14).
- Mirror config: `config/listing.php:24-32` `presoff_tiers` (duplicate 5% at `min 100000` noted).
- Parity tests: `tests/Feature/PresoffServiceTest.php` (3 tests incl. boundary + `test_apply_fee_ceil` at L51 note).

## Notable Cross-Cutting Observations
- **`$_COOKIE`/`$_SERVER` direct access** (ListingService.php:411, moarefController.php:104,148, IpBlockService.php:37) bypass Laravel middleware-level hardening.
- **`moarefController::moareflog` permits guest-seller referral credit** and never validates that the *referrer* is active/verified — only that buyer ≠ referrer by username (L41). Unverified referrers can collect `benefit_mf_sell` on guest listings (ListingService.php:411-412).
- **UserStatus `auth` auto-verify for `+` prefixed numbers** (UserService.php:21-22) is a verification bypass worth flagging.
- Rate throttling covers login/register/public POSTs, but referral and listing-submission endpoints lack `throttle` usage beyond the `public_post` group (no limit on listing POST itself found).
