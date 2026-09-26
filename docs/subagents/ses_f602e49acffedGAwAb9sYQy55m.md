# Subagent report `ses_f602e49acffedGAwAb9sYQy55m`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Business: users + content + products (@general subagent)
- started: 2026-09-14T12:08:36Z
- messages: 19
- tokens in/out/reasoning: 114896/11747/0

---

# pubg-sell.ir — Business-Domain Report

*Focus: user system, content management, products (UC, courses, WC2026), and admin capabilities. Business logic only — no architecture.*

---

## 1. User System

### Registration
- **Fields collected on registration** (Laravel `Auth::routes()` — `app/Http/Controllers/Auth/RegisterController.php`): `username` + `password` only.
  - `username` must be **numeric**, max 14 digits, unique on the `users` table.
  - `password` must be a string, **min 6 characters** (validator declares both `min:5` and `min:6`; the stricter minimum applies).
- Defaults are filled server-side, not by the user: `gift_status='yes'`, `user_type='member'`, `barcode=0`.
- Practical model: **username = Iranian mobile phone** (`09xxxxxxxxx` pattern). The OTP-login path relies entirely on this.

### Login methods
1. **Password login** (standard Laravel login form, `Auth::routes()`).
2. **OTP login by phone** (`authuserMiddleware`-era `loginuser` / `loginusersep2` flow, now `App\Http\Controllers\Auth\UserLoginController`):
   - Step 1: send a 6-digit code as an **SMS OTP** to the phone (`templateID 28971`, param `VerificationCode`). New users are **auto-registered** at this point (`gift_status='no'` initially).
   - **20-second resend cooldown** per phone.
   - Step 2: verify the code (it's stored as the bcrypt-hashed password). **More than 3 wrong attempts (`barcode > 3`) kills the session** — user must restart. `gift_status` flips to `'yes'` on first successful login.
   - Guest/checkout uses the same path: a buyer phone typed at checkout is treated as a username.
3. **One-click login link** (`/loginkey`): login via `username + id + raw password` query string — used for admin support "login as user" and Telegram delivery of login links. Note the flow leaks the raw stored password in the URL (a preserved legacy quirk).
4. **Social login** (`loginsController`, Google) — `loginwithsocial/{noe}` / `backloginwithsocial/{noe}`.
5. **Telegram bot login/registration** (`POST /bot/webhook` → `BotSupportService`): phone-based registration driven through Telegram menus, with `/start` referral-chain handling.

### User types
- **Regular member** (`user_type='member'`) — site customers.
- **Verified/"auth" users** (`users.auth == 'true'`) — users who completed identity KYC (`ss='wittaaed'`). Many business gates key off the legacy `auth` flag (e.g., UC orders only enter the charge queue once the buyer is authenticated; bulk-SMS targets `auth='yes'`).
- **Admin / CMS admin** — a separate `cms` table (`P3\CmsAdmin`), not the `users` table (see §7).

### Business-critical user fields
- **`cache`** — the legacy integer wallet balance (Toman), still the live runtime wallet read/write target.
- **`wallet_balance`** — clean-schema wallet on `P3\User` (int, immutable ledger via `WalletTransaction`); both are carried in parallel during migration.
- **`barcode`** — wrong-OTP counter (limit 3).
- **`gift_status`** — "first login gift consumed" flag (`yes`/`no`).
- **`auth`, `ss`, `hidden`** — KYC identity status machine: `ss` in `wittaaed` (pending unlock) / `reject` / `yes`; `auth` `true`/`false`.
- **`statusitem`, `statuscard`, `bankname`, `depositNumber`, `iban`, `cardNumber`, `nationalCode`, `birthDate`, `cardstatus`, `numauth`** — identity/card verification state and results from the `ehraz` gateway.
- **`darsad` / `discount_percent`** — per-user fee/payout discount percentage (used when `feeselleroff='no'`, default 7).
- **`smsblackfri03`** — dedupe flag so promotional bulk-SMS campaigns hit each user only once (set to 1 after the eid/sale SMS is sent).
- **`referral_*`** counters (`referral_sell_count`, `referral_buy_count`, `referral_uc_count`), **`referral_code`**, `coins` / `coins_spent` (loyalty), `heart` (ehraz polling heartbeat).

---

## 2. UC (Unknown Cash) Top-Up Products

**What UC is:** PUBG MOBILE's in-game currency ("Unknown Cash"), used to buy cosmetics/skins/upgrades in-game. pubg-sell.ir recharges UC into a customer's PUBG account ID.

### Pricing
- Prices come from the **`uc_products` table** (`P3\UcProduct`, `uc_amount` + `price`, `UcProductStatus` Active/Disabled) — an active product row always wins.
- **Fallback CSV** (`site.uc.maneguc_csv` config, env `SITE_UC_MANEGUC_CSV`): format `UCAmount:Price,...` (e.g. `60:xxx,325:xxx`). When the config is unset, it falls back to the cached `var_infor['maneguc']` settings bundle (legacy precedence preserved; default `'no'` = prices from settings).
- An order is a list of `UCAmount:Quantity` pairs; unit prices × quantity sum into the total, and the form is flattened into a `60+60+...` description.

### Daily purchase limit
- **Max 2 of the 60-UC pack per 24 hours = 120 UC/day maximum.**
- Enforced with a sliding 86,400-second window against **recent `UcOrder` rows** for logged-in users (`uc_description='60'` counts).
- **Guests** are tracked with a `uc60_guest` cookie (start-timestamp + count, 1,440-min lifetime) — same 2-pack ceiling.
- Violation message: "you can only buy 2 sixty-packs a day".

### Payment
- **Wallet/gateway split**: a customer can pay any part from wallet balance (`users.cache`) and the remainder via bank gateway (Saman or Bahamta, chosen per site settings `portaway`/`ucportaway`/`portfarei`). Wallet-only purchase when balance covers it fully.
- Session is HMAC-signed (`pgsl_sig`) against tampering; duplicate gateway `RefNum`s are rejected (`UcOrder::byReferenceNumber`).

### Order lifecycle (fulfillment)
1. **Created `successful`** at payment callback (P3 `UcOrder`; `charge_type` = `gateway` or `wallet_only`; Jalali `jalali_date`, `tracking_code`, unique `reference_number`). The special player ID `5274493449` is written as `charge_status='no'` (a test/known-blocked account quirk).
2. Enter the **pending-UC charge queue**: legacy `ucs.charge` rows sit at `'unknown'`, `ss='unknown'`, `new='yes'` — visible in the admin "pending UC" dashboard for the admin to fulfill manually (an admin/SMS/Telegram-driven step).
3. Admin marks **`success` → `charge='yes'`** (User gets SMS `70128`) → **"fulfilled"**: UC should arrive in the player's account in-game. Admin marks **`reject` → `charge='no'`** (SMS `70127`) and **the order price is refunded to the buyer's wallet** (`AdminFinancialService::creditUser`, note "برگشتی سفارش یوسی با…").
4. Orders whose payment was via wallet have the wallet debit consumed at purchase; refunds re-credit.

### Stale orders (auto-cancel)
- **`UcStale` rule (business decision dated 2026-08-05): any UC order pending > 20 days must NOT be charged.** Rationale: UC price changes, so the old order is cancelled and the money returned so the user re-orders at today's price.
- Details:
  - **Age basis is the Jalali `datefa` column**, not `created_at` (which is rewritten by `ON UPDATE CURRENT_TIMESTAMP`).
  - Applies only to rows `charge='unknown'` AND `ss='unknown'` AND `new='yes'` (never to admin-manually-sent rows, never to pre-flag legacy rows), not hidden/archived, and readable date.
  - **Grandfathering**: only orders created after `START_FROM = 1405/05/14 00:00:00` are cancelled, **unless the buyer is already KYC-verified** (a 328-order / ~67M Toman backlog was deliberately left uncancelled per owner decision).
  - `UcStaleCancel` executes it and refunds via the wallet, clears the admin pending-count cache.

---

## 3. Courses

**What they are:** paid PUBG training/coaching products — two variants:
- **Security course** (`/courses`, slug `security`) — account-security course.
- **YouTube course** (`/earn_money_youtube`, slug `youtube`) — "earn money with YouTube" course.

### Pricing & purchase
- Prices are **site settings**, not DB rows: `price_courses_security` and `price_courses_security_youtube` (reg via cached `var_infor`, editable in the admin CMS).
- Purchase reuses the **same flow as UC**: wallet/gateway split (Saman or Bahamta per `coursesport`), HMAC-signed session, duplicate `RefNum` protection, bank callback.
- **Ownership guard:** an authenticated user who already bought the course type cannot buy it again ("شما قبلا این دوره را خریداری کردید!").

### Fulfillment
- `CourseService::fulfillCourseOrder` creates the `P3\CoursePurchase` row (`Active` status) keyed to `user_id + course_id` — the purchase effectively **unlocks access** for that user.
- Media is protected and streamed via `GET /courses/{course}/{noe}/{file}` with HTTP Range support (video streaming), 1-year cache headers; access is gated by `userHasCourse()`.
- Course page view counters (`really_view_courses*`, `allrowview_courses*`) are incremented into `information_settings` per session (deduped per-session).

---

## 4. WC2026 (World Cup 2026 Prediction Game)

**What it is:** a free-to-play prediction competition for the 2026 FIFA World Cup (48 teams → 12 groups → 72 group matches + knockout rounds), run natively on the site as an engagement feature.

### Onboarding & profile
- Requires login (redirects to `login`).
- Setup (`/world_cup_2026/setup`): pick a **nickname** (3–30 chars, letters/digits/`-_`/space, globally unique — "این نیک‌نیم قبلاً انتخاب شده") and **champion team**. Creates `wc_user_profile` with `total_points=0`. One profile per user; nickname availability via AJAX (`check-nickname`).
- **Champion choice is LOCKED**: the profile screen redirects to a "غيرفعال" (disabled) message once the first match starts; admin awards champion points.

### Predictions
- Users predict the exact score (`home_score`, `away_score`, 0–20) for each match.
- **Prediction lock (business-critical):** once `time() >= match_datetime` (`WcMatch::isLocked()`), the match is **locked and predictions can no longer be changed or created** — 422 error "بازی شروع شده، پیش‌بینی بسته است."
- Predictions are upserted per user+match (predictions are editable until the match starts).
- Group matches and knockout brackets are shown separately, grouped by Jalali match day / stage.

### Scoring (per match)
| Accuracy level | Points |
|---|---|
| Exact score (both sides) | **10** |
| Correct goal difference (and correct winner/draw direction) | **7** |
| Correct outcome (winner or draw predicted) | **5** |
| Anything else (a submission) | **2** |

- **Champion bonus: +20 points** once, to every user who picked the champion (`awardChampionPoints`).
- Points are awarded to `wc_prediction.points_awarded` and summed into `wc_user_profile.total_points` when the admin **sets a match result** (scores 0–20 validated).

### Leaderboards & admin integrity features
- Public top-100 leaderboard + per-user rank (rank = count of profiles with higher `total_points` + 1; neighbors shown if outside top 100).
- Admin-only **bot users**: the admin can generate simulated users (1–200, phone `91…`, all future matches predicted randomly), **detect suspicious predictions** (created `> match_datetime` = after lock), and bulk-delete them (points reverted).
- **Suspicious-prediction cleanup** reverses awarded points when deleting post-kickoff predictions.

### Admin match management (`WcAdminController`, gated by `WC_ADMIN_ID` env)
- Manage **teams** (name/EN name/flag/group), **matches** (home/away/date/venue/stage), set **results** and award points, award **champion** points.
- **Knockout generators**: pre-loaded fixtures & results (from official FIFA / varzesh3, all times Asia/Tehran) with preview → apply (idempotent) for rounds of 32/16, quarters, semis, third place, final; penalty games recorded as the 90-minute score.
- Per-match **bot prediction editor**, bot backfill (numeric non-`0`-prefixed usernames = bots), and bot prediction generation for not-yet-started matches.

---

## 5. Content Management (CMS)

### What the CMS admin does
The admin panel (reachable via **obfuscated URLs**, e.g. CMS login `/login/pnl/cms/148pubR3E608...`) is a **key/value content-control surface** built on the `information_settings` table (`P3\InformationSetting`), which drives almost every rendered string on the site.

Key content-management capabilities:
- **Site settings** — the big `site.php` dictionary (≈300 keys): titles, footer texts, menu labels, banner texts, counters. Admin edits cells that write straight to `information_settings` (`changeCoursesUC` → `InformationSetting::updateOrCreate`).
- **Promotional campaigns** — seasonal "discount offer" modes (`chooseoffer`: `summer` / `eid` / `black` / `none`) which swap in themed banners, texts, and TV-station messages site-wide.
- **Per-domain sections** — section `1` = FA (pubg-sell.ir family), section `2` = EN (pubgsell.com / pubgsell.shop); some settings (e.g. `feeselleroff`, `chooseoffer`) are inherited from FA for EN sites.
- **Counters/metrics** — view counters for courses, listings, video views, and analytics data are stored as settings keys too.
- **Static content rows**: clean-schema `P3\Page`, `P3\Nav`, `P3\Slider` (+ `En*` English variants), `P3\Tag`, `ContentStatus` — managed content for pages, navigation, and sliders; **lists/tags** are used for listing categorization and search text (`searchtorowtext`).
- **Telegram channel props**: channel handle (`channeltelegrami`), channel id, listing-post targeting.
- **General admin edit** (`changeAdminEdit`) writes any column on any table by name (`tablename` / `id` / `field` / `value`), refreshing the Telegram listing post and cache after `clash` edits.

### Settings managed (examples with business impact)
- Site identity: `namesite`, `titlesite`, `subjectsite`, `logo`, `keywords`, `themecolor`, `dir` (rtl/ltr).
- Contact & social: `textcontactpubgsell`, `instagram`, `rubika`, `idtelegram`, `txtsupporttelegram`.
- Pricing/economy: `priceofdollor` (dollar→Toman for EN listings, default 60,000), `priceofvaseteh` (mediator/VAT fee), `maneguc` (UC price bundle), `price_courses_security*`, `feeselleroff`, `darsadoff`, `vatpricepay`, `abortaway`/`portaway`/`ucportaway`/`courseportaway` (payment gateway selection).
- Referral payouts: `benefit_mf_sell`, `benefit_mf_buy`, `benefit_mf_uc`.

### Admin panel routes (surface)
Obfuscated but present: CMS login + register, audit log (`logsAdmin`), UC-cell editor (`changeadminedituc`), UC status (`upuuc`), course-cell editor (`changecoursesuc`), generic edit (`changeAdminEdit`), KYC gateways (`verifyRowCMS` / `manageUserVerification` / `heartUserEhraz` / `changeusernameuser`), discount codes (`createcode`), receipts (`receiptprice`), password reset (`post/getpwd`), login-link generator (`getlinklogin`), online-user CMS (`ifreamUserCMS`), wallet admin (`adminchange` / `adminchangeloyalty` / `giftchargeall`), and bulk-SMS triggers.

---

## 6. Translation / i18n

- **Two storefront languages: FA (Farsi) and EN (English).**
  - FA is default (`lang='fa'`, `dir='rtl'`), served on `pubg-sell.ir`, `pubg-sell2.ir`, `callof-sell.ir`, `new-state.ir`.
  - EN is `en-us` with `dir='ltr'`, served on **`pubgsell.com`** and **`pubgsell.shop`** (`namesite='pubgen'`) — an English-branded international storefront.
- **How translations work:** `varibaleInformationMiddleware` loads the full `var_infor` settings bundle each request; `SiteSettingsService` merges **defaults → DB `information_settings` overrides → host mapping → EN cross-domain overrides → language dictionary** (`lang/{fa,en}/site.php`). The `lang` setting alone decides which dictionary array-final overrides the DB text. Pure defaults live in a 303-key frozen snapshot.
- **Admin-managed content per language:** both FA and EN can be edited via the CMS (per-domain sections); the "which language wins" is a setting, not a router rule.
- **Automated translation for listings:** `translateController` (RapidAPI NLP + legacy Targoman + a Google-scrape translator in `apitranslatelanguageController`) translates **FA ad captions → EN** for the English storefront (used by listing caption services; failures fall back to the original text). EN captions price conversions use `priceofdollor`.
- **Jalali dates everywhere** (`JalaliService`): Persian calendar formatting with Persian/English digits for match days, order dates, admin views; EN storefront uses Europe/London timezone, FA uses Asia/Tehran.

---

## 7. Admin Capabilities

### Admin authentication
- **Two admin layers**:
  1. **CMS admins** (`cms` table) log in at the obfuscated CMS login with plaintext username/password, receiving **3 auth cookies (`key1/key2/key3`, 30 days)**; used to protect legacy raw PHP dashboard pages and SSO.
  2. **Site admins** are normal `users` rows with `auth='true'` (checked by `getuserauth`) plus cashier-level staff — the `informationpost`/admin wallet routes assume an authenticated `auth` user. WC2026 admin is gated separately by `WC_ADMIN_ID`.
- Admin roles (clean schema enum `AdminRole`): **SuperAdmin / Operator / Finance**.
- All admin mutations are written to an **audit log** (`admin_logs` / `adminlog`): admin, IP, target row, action text, JSON note.

### What admins can do (consolidated)
- **Listings**: approve/reject (`verifyRowCMS`, `setssyes`), edit any field inline, mark sold, hard-delete, refresh the Telegram channel post, add video, delete images, AI-assisted ad review queue (`AdsAiReview`).
- **Users**: view/inspect, force password reset (`forceResetPassword`), change username (propagated to listings & purchases), auto-create by phone, generate one-click login links, balance adjustment (`adminchange`, `adminchangeloyalty`), KYC reload.
- **Payments/finance**: approve card-to-card receipts → credit wallets (`manageReceipt` → `AdminFinancialService::creditUser`), manage discount codes (percent, sell/buy, time-window), pay seller bills (bill receipt messages to financial admin Telegram channels), settlement records, financial reports.
- **UC**: edit per-pack prices in `information_settings`, change order status (success → charge / reject → refund).
- **Courses**: edit course prices/text cells.
- **Bot/Telegram**: broadcast, per-user selling, Madeline group actions (`triggerMadeline`, recreate group), send-listing-to-channel.
- **Notifications**: 9-branch dispatcher (`sendPMSell`) — Telegram listing post, 4 SMS templates (`rowaccount` 38118, `rowaccountonline` 40212, `rowaccountvideo` 38229, video-reminder 38229), bills to pay, wallet credit, "save & send hi", YouTube upload.
- **Financial reports**: `FinanceReport` (revenue, pending, channels), visitor metrics, IP blocking (`P3\IpBlock`).

---

## 8. KYC — Identity Verification (detailed)

**Context:** KYC is mandatory-ish for receiving payments (sellers must be identity-verified to have the site pay them; UC charge queue also requires `auth='yes'`). The external verification engine is **ehraz.io** — "KYC proxy" = the site routes ehraz calls through an **internal proxy** (`http://100.100.7.100:10449/proxy.php` with `Host: ehraz.pubg-sell.ir`) so ehraz sees a stable domain, via `KycGatewayService` (one client for both the proxy-first transport and a direct JSON transport; same ehraz API token).

### The checks exposed (`authuserController`)
- `GetCardInfo` (bank card lookup), `CardToIban` / `CardToDeposit` / `GetIbanInfo`, `DepositToIban`, `MatchIbanWithNational`, `MatchIbanWithName`, `MatchCardWithName`, `MatchDepositNumberWithName`, **`MatchCardWithNational`** (card number + national code + birth date), **`MatchNationalWithMobile`** (national code vs phone), IdentityInfo / IdentitySimilarity, `BankSymbolsInfo`, `AddressInfo`.

### User-facing flow (from the code — the exact submission is identity data, not a card photo upload per se)
1. **Submit identity data** (`informationpost`): national code, **card number**, birth date (Jalali yyyy/mm/dd). Validated locally (national-code checksum `checkNationalCode`, Luhn `validateCardNumber`).
2. **Background verification runs immediately** against ehraz (via the proxy): `CardToIban` (derives bank name, deposit number, IBAN, owner name), `MatchNationalWithMobile`, and `MatchCardWithNational`. Results land as `statuscard` / `statusitem` (1 = matched, 0 = mismatch, `'unknown'` = pending) plus `bankname`, `depositNumber`, `iban`, `cardstatus`, `name/family`.
3. User row set to `ss='wittaaed'` ("awaiting") with `numauth` incremented and `datatime` = Jalali timestamp. Duplicate submission with identical data is rejected.
4. **Admin review step**: the CMS reloads/verifies rows — `manageUserVerification` re-runs the ehraz checks per user or in bulk (`reloadall`), and writes `statusitem`/`statuscard` back. `verifyRowCMS` flips `ss` to `yes` (approved) or `reject`; `auth` becomes `'true'`.
5. If admin mass-rejects (`authrecetall`, `ss='reject'`): the standard rejection note is **"اطلاعات هویتی باید به نام یک شخص باشد"** (identity data must belong to a real person) — i.e., mismatched-owner detection.
6. **Verification heartbeat**: ballots poll `heartUserEhraz` which decrements the user's `heart` field while checks are in flight.

### What happens if KYC fails
- `statusitem`/`statuscard` = `0` (no match) or an ehraz error message is recorded; the user stays `ss='reject'` / non-`auth`.
- Consequence: the account **cannot be paid out** (wallet→card credits are gated on verified identity / `creditUser` targets verified users), and **won't enter the pending-UC charge queue** until `auth='yes'`.

---

## 9. Push Notifications

- **Type:** browser push (service-worker based), not SMS or Telegram.
- **Flow:** the storefront asks the user's browser for a subscription → `POST /push/subscribe` stores it (endpoint SHA-256-hashed as `endpoint_hash`, with `p256dh`, `auth`, user id/username, UA, IP, `active=1`) into `push_subscriptions`. Fail-soft: any error still returns 200 so UX never breaks.
- **Serving:** the service worker periodically requests `GET /push/active`, which returns the **latest active row from `push_campaigns`** (`title`, `body`, `url`, `icon`) with defaults (`پابجی سل`, logo). Response is `no-store`.
- **When they're sent:** the current implementation **delivers the newest campaign** to all subscribed browsers (a "recent promo banner push"); campaigns are authored on the admin side in the `push_campaigns` table. This complements — not replaces — SMS and Telegram notification channels which cover transactional events (UC charge result, course purchase, listing approval, wallet credits).

---

## 10. Key Site Settings (Business-Knob Cheat-Sheet)

From `information_settings` defaults + config + runtime overrides:

| Setting | Meaning / default |
|---|---|
| `namesite` / `titlesite` / `subjectsite` / `logo` / `keywords` / `themecolor` / `dir` | Site identity & brand (FA `rtl`, EN `ltr`) |
| `site` | canonical URL (default `https://pubg-sell.ir`) |
| `textcontactpubgsell`, `instagram`, `rubika`, `idtelegram`, `channeltelegrami`, `idchanneltelgrami` | Contact info + Telegram channel props (host-mapped; `callof_sell` for callof-sell.ir) |
| `priceofdollor` | USD→Toman rate for EN captions (default 60,000; override via `LISTING_EXCHANGE_DOLLAR_TOMAN`) |
| `maneguc` + `config('site.uc.maneguc_csv')` | UC price table (products table wins first) |
| `portaway` / `Aportaway` / `ucportaway` / `courseportaway` / `portfarei` | Per-product payment gateway: `saman` or `bahamta` |
| `price_courses_security` / `price_courses_security_youtube` | Course prices |
| `feeselleroff` / `darsadoff` / `darsadoffen` / `vatpricepay` / `priceofvaseteh` | Commission/VAT knobs (seller fee default 7% when `feeselleroff='no'`) |
| `chooseoffer` | Promo season: `none` / `summer` / `eid` / `black` — swaps banners + "no fee" messaging |
| `benefit_mf_sell/buy/uc` | Referral share percentages |
| `noechargeuc` | UC notification mode (`persian` triggers Madeline Persian charge message) |
| `offercodetoall` / `darsadoff` / `crash` codes | Global discount-code injection |
| secret/env configs | `WC_ADMIN_ID` (WC2026 admin user ids), `secrets.admin_telegram_id` (admin Telegram notify), `secrets.madeline_auth` / `MADELINE_URL`, `config('listing.vip_gate')` = 20,000,000 Toman VIP posting gate, `presoff_tiers` commission ladder (7% ≥ 20M … 2% base, legacy 5% duplicate tier), `config('site.backlinks.*')` verification tokens |
| Legacy `smsblackfri03` | Once-per-user bulk SMS dedupe ('auth' users only) |
