# Subagent report `ses_f602eff1dffeAmXFfZYxNSR5tj`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602f5c56ffe3zAYMEOR0EOvXz`
- title: Explore orders, wallet, referrals (@explore subagent)
- started: 2026-09-14T12:07:49Z
- messages: 21
- tokens in/out/reasoning: 365602/16930/0

---

All exploration tasks are now complete. Here is the final comprehensive summary of everything we have extracted from the pubg-sell.ir codebase.

---

# COMPLETE CODEBASE BUSINESS DOMAIN EXTRACTION — pubg-sell.ir

## Architecture Overview

- **Dual-schema Laravel project**: Legacy `default` MySQL connection (clash, buy, moaref, moareflog, pyerment, cachelog, etc.) + Clean P3 `pubg_sell_clean` connection (Listing, Purchase, UcOrder, WalletTransaction, Referral, User, etc.)
- **"clash" = legacy listing**: The `clashes` table is the original listing/account-for-sale table. `clash` model used by OrderController to find accounts for purchase. `Listing` is the P3 replacement.
- **Domain routing**: `pubg-sell.ir` / `pubgsell.com` → `pubg`/`pubgen` namesite; `callof-sell.ir` → `callof`; `hamsterkey.shop` → `hamsterkey`; `new-state.ir` → `state`. The `pubgdomin` middleware gates ~80% of business routes.
- **Payment gateway**: IDPay (default), Saman Bank, Payeer (for pubgen). Config in `config/payment.php`. Saman amount is in Rials (IRR x10).

---

## 1. PRICING & FEES

### Presoff Discount/Fee Tadder (single source of truth: `PresoffService::calculate()`)
| Price Threshold (Toman) | Percentage |
|---|---|
| >= 20,000,000 | 7% |
| >= 15,000,000 | 6% |
| >= 10,000,000 | 5% |
| >= 5,000,000 | 4% |
| >= 2,000,000 | 3% |
| >= 100,000 | **5%** (legacy duplicate quirk, preserved) |
| < 100,000 | 2% |

- **Buyer discount**: `ceil(price - price * tier% / 100)`
- **Seller fee**: `ceil(price + price * tier% / 100)`

### VIP Gate
- Threshold: `config('listing.vip_gate')` = **20,000,000 Toman**
- Listings priced >= 20M get VIP status, posted to VIP Telegram channels, displayed in VIP slice (33 items for Buy/Clan pages)

### Sell Fee
- Fixed **2,000 Toman** per listing (`config('listing.sell_fee')`)
- Deducted from wallet at listing creation or via payment gateway
- Partial payment supported: if wallet balance < fee, wallet is reserved and remainder goes to gateway

### 000-Normalization Quirk
Applied inconsistently by design (legacy parity):
- **OrderService (IRR)**: truncates last 3 digits, appends '000' (floor-to-thousand)
- **ListingService**: truncates + appends '000' after commission add
- **ListingCaptionService**: adds 1 to truncated thousands, then appends '000' (display only)
- **EN/pubgen paths**: no normalization

### EN/EUR Pricing
- `price_en` field on listings; when 0, falls back to `price`
- USD conversion: `price / priceofdollor * darsadoffen` (default `priceofdollor` = 60,000 Toman)
- EN caption adds hardcoded **+20% extra discount** on top of stored tier

### VAT & Intermediary Fee (domestic IRR path only)
- VAT: `finalPrice * vatPercent / 100` (included, not added on top)
- Vaseteh (intermediary): flat add AFTER VAT: `finalPrice += priceofvaseteh`

### Seller Payout (Admin NotificationController)
- Fee = `user.darsad ?? 7%` (user-specific or default 7%)
- When `feeselleroff == 'yes'`: fee = 0%
- Formula: `pricereg - (pricereg * fee% / 100)`, then 000-normalization

---

## 2. LISTING LIFECYCLE

### Statuses (ListingStatus enum)
| Status | Value | Meaning |
|---|---|---|
| Active | 0 | Live, visible in storefront |
| Sold | 1 | Terminal, sold to buyer |
| Pending | 2 | Awaiting finalization (image upload) |
| Banned | 3 | Removed by admin, excluded from all public views |

### Legacy Statuses (clash.ss)
- `'no'` = Active, `'yes'` = Sold
- `'mlgh'`/`'ntverify'` = Pending variants

### State Machine
`Pending(2) → Active(0) → Sold(1)` + `Banned(3)`
- Pending→Active only after first image upload at finalization (`finalizeWithImages`)
- Sold is terminal (enforced in fulfillOrder guard)
- Banned excluded from all public views and sitemap

### Listing Creation Flow
1. User submits price, game sessions, images
2. `ListingService::calculateFinalPrice()` adds 13% commission markup, then 000-normalizes
3. VIP check against 20M threshold
4. Game sessions processed (up to 19 dynamic sessions)
5. Payment staging row written immediately
6. Sell fee (2000T) deducted from wallet or sent to gateway
7. P3 Listing created with status=Pending
8. Referral cookie stamped if `moarefisode` cookie present
9. Admin finalizes with image upload → status=Active → posted to Telegram

### Listing Display Rules (StorefrontService)
- Landing page: 33 items per page (pinned + non-pinned slices)
- Category pages: 36 items per page (VIP slice: 33 for Buy/Clan, 36 others)
- Sort: price (high-to-low/low-to-high), level, or default (id DESC)
- Cache: 600s (10 min) for listing counts
- View count: `seen_count += 3` per view (hardcoded increment)
- Admin viewing: hardcoded secret key allows viewing Pending/Sold listings

---

## 3. PURCHASE / BUY FLOW

### Order Flow (OrderController)
1. `paybuy()`: finds listing by ID, calculates price via `OrderService::calculatePurchasePrice()`
2. Computes HMAC owner key + signature for tamper protection
3. Stores everything in session under `pgsl_*` keys
4. Redirects to payment gateway
5. `paybuyback()`: verifies callback via `SettlementService::verifyPaymentCallbackFull()` (HMAC-SHA256 verification)
6. Inside DB transaction: creates Purchase (status=Paid), marks listing Sold, clears cache, sends Telegram notification

### Price Calculation (OrderService)
**Domestic (IRR) path:**
1. Base price = listing.price
2. Discount code applied (floor of `basePrice * percent / 100`)
3. Presoff discount applied when `feebuyereroff=='yes'` AND `feeselleroff!='yes'`
4. 000-normalization
5. VAT applied (if configured)
6. Vaseteh/intermediary fee added (if enabled)

**EN/EUR path:**
1. Base price = price_en (if non-zero) else price
2. Discount code applied
3. Convert to EUR: `priceAfterDiscount / priceofdollor * darsadoffen`
4. Presoff discount applied if configured
5. No 000-normalization

### Double-Sell Race Condition
- `fulfillOrder()` checks `status === Sold` BEFORE the transaction
- No `lockForUpdate()` on the listing row inside the transaction
- **Potential vulnerability**: concurrent buys could both pass the pre-check

---

## 4. WALLET SYSTEM

### Wallet Operations (WalletService, SettlementService)
- **Credit**: adds amount, writes `WalletTransaction` with type='deposit', `balance_after`
- **Debit**: subtracts amount, type='sale'
- **Settlement (kasr)**: `deposit_pending` → final state via `processSettlement()` with `lockForUpdate()` on the transaction row
- **Double-spend protection**: type check (`deposit_pending` only) + row lock
- **Ownership protection**: username match required
- Reference format: `wlt_<20-char-random>_<timestamp>`

### Admin Wallet Operations (walletController)
- Hardcoded admin auth tokens (not proper auth):
  - Loyalty change: `z3fQQ9d3S15Jsjkitelktjhpiuh4985ty9uh5t5`
  - Balance change: `z3fQQ9d3S15Jsjkit921s6go6rUR0M0tA827`
- Raw password comparison (not Hash::check)
- Operations: credit, debit, full-balance withdrawal

### Holiday Gift
- `giftchargeall()`: 10,000 Toman credited to verified users with `gifttoall == 'no'` and `cache >= 0`

---

## 5. REFERRAL SYSTEM

### Dual Implementation
- **P3**: `Referral` model (code, sell/buy/uc_count, price_sell/buy/uc, status)
- **Legacy**: `moaref` model (codemoaref, rowsell, pricesell, rowbuy, pricebuy, rowuc, priceuc)

### Commission Rates (from `var_infor` site settings)
- `benefit_mf_sell`: % of listing creation price
- `benefit_mf_buy`: % of **margin** (sale price - seller's registered price), NOT full price
- `benefit_mf_uc`: % of UC purchase price
- Defaults = 0

### Self-Referral Guard
- If referrer username == buyer username → cookie removed, commission aborted
- No validation that referrer is active/verified

### Cookie & Attribution
- Cookie `moarefisode` set for **7 days** (`60 * 24 * 7` minutes)
- Stamped on listings, buys, and UC orders
- Guest sellers can have referral cookies honored
- No throttle on the cookie-setter endpoint (`/mf/{codemoaref}`) — click inflation unmitigated

### Referrer Registration
- Requires `auth == 'true'` (verified/KYC'd)
- One registration per user
- 5-character random code

---

## 6. UC (IN-GAME CURRENCY) ORDERS

### Pricing
- Reads from `uc_products` table matching `uc_amount` + `status=Active` + `in_stock`
- Multi-item support: `'60:2,300:1'` = 2x 60-UC + 1x 300-UC

### Daily Limit
- Max **2x 60-UC packs per day** per user
- Authed users: DB-tracked via `UcOrder::recentForUser()` (24h window)
- Guests: cookie `uc60_guest` with 86400s window
- 300-UC orders do NOT count toward the limit

### UC Charge State Machine (admin)
| State | Meaning |
|---|---|
| `unknown` | Pending admin review |
| `yes` | Success — SMS to user |
| `no` | Reject — full refund to wallet + SMS to user |

---

## 7. PAYMENT GATEWAYS

### Saman Bank
- Merchant ID: `11584453` (hardcoded)
- Proxy: `https://shaparak.pubg-sell.ir/proxy.php`
- **Dual replay guard**: status check before + `lockForUpdate()` inside transaction
- **Amount integrity**: verified amount must >= transaction amount
- TLS verification disabled (`withoutVerifying()`)

### BNPL (Buy Now Pay Later) — 4 Gateways
- **Digipay**, **SnappPay**, **Tara**, **TorobPay**
- Percent-based surcharge on base price (configurable per gateway)
- Optional VAT addition
- **Session-bound anti-fraud**: order type/amount/row_ref must match session
- Status machine: `pending → paid → settled` (+ `failed`, `reverted`, `refund_needed`)
- SnappPay settle must happen before end of day or auto-reverses
- Tara: no documented IPG refund → cancel stays `refund_needed`

### Payment Context Restoration (RestorePayContext middleware)
- Gateway callbacks with empty sessions restore `pgsl_*` from Cache
- Prevents "invalid transaction" in in-app browsers (Telegram, Instagram, Safari)

---

## 8. ANTI-FRAUD & SECURITY

### AI Ad Review (AdGuard)
- **Verdicts**: approve, reject, hold
- **Violations**: spam, adult, political, contact_info, irrelevant
- **Cardinal rule**: any error/timeout/quota-exhaustion → hold (stays in queue for admin)
- Processing: cheapest-first (rules → image hash dedupe → Claude Sonnet model)
- Image-hash dedup: requires strong match + corroboration + model agreement for rejection
- Production incident documented: 64-bit aHash unreliable for game screenshots → high bar for dup rejection
- Phone regex scan → immediate reject if contact info found
- One-time ack key verification prevents untrusted model output from being acted upon

### IP Blocking (IpBlockService)
- State machine: `wait(4) → wait2(3) → wait3(2) → wait4(1) → block(0)`
- Block after 5 hits, expiry: 86400s (24h)
- Applied on login/register attempts
- `die('Your IP been block')` on blocked access

### Rate Limiting
- `throttle:public_post` = 10/min per IP on POST routes
- Login throttle = 60 attempts
- Email verification = 6/min
- **Notable gaps**: referral cookie-setter unthrottled; listing POST not independently throttled

### HMAC Order Integrity
- Session-bound HMAC-SHA256 signature covers: `ownerKey|price|paykasr|accountId|username`
- Prevents price tampering between initiation and callback
- Owner key binding: authenticated → `UID:<id>`; guest → `GUEST:<hmac>`

### KYC Verification
- Card ↔ National ID match (`statusitem`: 1/0/unknown)
- National ID ↔ Mobile match (`statuscard`: 1/0/unknown)
- Bulk rejection of pending non-person verifications

### Admin Security
- All admin routes gated by obfuscated URLs + `pubgdomin` middleware only
- `AdminPanelPolicy::authorize()` always returns `true`
- Hardcoded admin tokens for wallet operations
- Raw password comparison (not Hash::check)

---

## 9. DISCOUNT CODES

### P3 DiscountCode Model
- Fields: code, percent, max_uses, uses, user_id, expires_at, status, account, agahi
- Validation: status=0, not expired, uses < max_uses
- Applied as `floor(basePrice * percent / 100)`

### Legacy ry_acc Model
- `pwd` field (code), `darsad` (percentage), `account` (target type), `ss`/`agahi`
- Time-window validation in Jalali 'Ymd' format
- Account type matching with exception for `channelothergames`

---

## 10. CUSTOM REQUESTS (IN-DEMAND ORDERS)

- **Deposit**: 500,000 Toman (hardcoded `customrequest::PRICE`)
- **Deadline**: 7 days (`DEADLINE_DAYS`)
- **Statuses**: `wittaaed → found → credited | refunded | forfeit`
- **Contract**: deposit returned if no match in 7 days; credited on purchase; kept if customer cancels after match
- **Types**: pubg, callofduty, page (Instagram), telegram, other
- Race condition protection: RefNum uniqueness check

---

## 11. TELEGRAM CHANNELS

| Channel | Handle | Use |
|---|---|---|
| pubg | `jkehnchiugweicuybewoihcniur3526` | PUBG listings |
| en | `INFiNiTY_PUBGSELL_EU` | English listings |
| vip | `IRANIPUBGMOBILE` | VIP listings (>= 20M) |
| vip_en | `IRANIPUBGMOBILE_EN` | English VIP |
| callof | `callof_sell` | Call of Duty |
| warzone | `warzonepubgsell` | Warzone |
| eitaa_pubg | `@jkehnchiugweicuybewoihcniur3526` | Eitaa PUBG |
| eitaa_callof | `@callof_sell` | Eitaa CoD |

- Admin support: `wintothegod` (FA), `pubgselleu` (EN)
- Timezone dual-format: Iran domain → London timezone for Jalali dates

---

## 12. GAME CATEGORIES

| Category | Slug | VIP Slice | Page Items | Account Mapping |
|---|---|---|---|---|
| Buy | buy | 33 | 36 | Namesite-dependent (pubg→'pubg', callof→'callof') |
| Clan | clan | 33 | 36 | 'clan' |
| Call of Duty | callof | 36 | 36 | 'callof' |
| Other Games | othergames | 36 | 36 | 'othergames' |
| Warzone | warzone | 36 | 36 | 'warzone' |

---

## 13. NOTABLE EDGE CASES & ISSUES FOUND

1. **Double-sell race condition**: `fulfillOrder()` has no `lockForUpdate()` on the listing row
2. **Negative wallet balance**: `debitUser()` has no overdraft guard
3. **Admin raw passwords**: `adminchange`/`adminchangeloyalty` compare plaintext via `where()`
4. **Hardcoded admin tokens**: Static strings instead of proper session/role checks
5. **Saman form XSS**: Payment form fields interpolated without escaping
6. **`$_SERVER['REMOTE_ADDR']` / `$_COOKIE` direct access**: Bypasses Laravel middleware hardening
7. **Missing `$buyer` variable**: `OrderController::paybuy()` references undefined `$buyer` at one scope
8. **Password hash in URL**: `getLoginLink()` leaks hashed password in magic login URL
9. **SQL injection surface**: `verifyRowCMS` takes table name from client input (admin-only)
10. **No self-referral active-status check**: Unverified referrers can collect sell commissions
11. **Duplicate 5% tier**: Presoff ladder has 5% at both >=10M and >=100K thresholds (legacy quirk preserved)
12. **TLS verification disabled**: Both Saman proxy and BluePay calls use `withoutVerifying()`

---

## 14. FILE INVENTORY

### Core Models
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/clash.php` — Legacy listing
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Listing.php` — P3 listing
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Purchase.php` — P3 purchase
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/UcOrder.php` — UC order
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/WalletTransaction.php` — Wallet ledger
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Referral.php` — P3 referral
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/ReferralLog.php` — Referral log
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/User.php` — P3 user
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/IpBlock.php` — IP blocklist
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/DiscountCode.php` — Discount codes
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/SBPayment.php` — Saman Bank payment
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/UcProduct.php` — UC products
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/InformationSetting.php` — Site settings
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/customrequest.php` — Custom requests
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/moaref.php` — Legacy referral
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/buy.php` — Legacy purchase
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/ry_acc.php` — Legacy discount codes

### Core Services
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/OrderService.php` — Purchase price calculation
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/WalletService.php` — Credit/debit wallet
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/SettlementService.php` — Deposit settlement
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingService.php` — Listing creation
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingAdminService.php` — Admin listing ops
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingCaptionService.php` — Telegram captions
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/PresoffService.php` — Discount/fee tadder
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/StorefrontService.php` — Listing display
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/UCService.php` — UC orders
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/PaymentService.php` — Gateway integration
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/AdminFinancialService.php` — Financial facade
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/IpBlockService.php` — IP blocking
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/Ai/AdGuard.php` — AI ad review
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/DepositService.php` — Guest registration
- `/home/me/Documents/projects/pubg-sell.ir/app/Services/LegacyInputService.php` — Legacy helpers

### Core Controllers
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/OrderController.php` — Buy flow
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/ListingController.php` — Listing creation
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/walletController.php` — Wallet operations
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/moarefController.php` — Referral system
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/PricingController.php` — Pricing requests
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/CustomRequestController.php` — Custom orders
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/postformController.php` — Search/contact
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/AdminPanelController.php` — Admin dispatcher
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/AuthController.php` — Admin auth
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/ReceiptController.php` — Receipt mgmt
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/CourseUcController.php` — UC admin
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/NotificationController.php` — Notifications
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/UserVerificationController.php` — KYC
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/Admin/DiscountController.php` — Discount CRUD

### BNPL Module
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/BnplGateway.php` — BNPL orchestrator
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/BaseDriver.php` — Abstract driver
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/DigipayDriver.php` — Digipay
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/SnappPayDriver.php` — SnappPay
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/TorobPayDriver.php` — TorobPay
- `/home/me/Documents/projects/pubg-sell.ir/app/Bnpl/TaraDriver.php` — Tara

### Enums
- `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ListingStatus.php` — Active=0, Sold=1, Pending=2, Banned=3
- `/home/me/Documents/projects/pubg-sell.ir/app/Enums/PurchaseStatus.php` — Pending=0, Paid=1, Refunded=2, Failed=3
- `/home/me/Documents/projects/pubg-sell.ir/app/Enums/PaymentStatus.php` — Pending=0, Verified=1, Failed=2, Refunded=3, Expired=4
- `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ReferralStatus.php` — Active=0, Inactive=1
- `/home/me/Documents/projects/pubg-sell.ir/app/Enums/Game.php` — Buy/Clan/Callof/Othergames/Warzone

### Config
- `/home/me/Documents/projects/pubg-sell.ir/config/listing.php` — VIP gate, exchange rate, presoff tiers, games, sorts
- `/home/me/Documents/projects/pubg-sell.ir/config/site.php` — UC CSV, backlink tokens
- `/home/me/Documents/projects/pubg-sell.ir/config/payment.php` — Gateway drivers
- `/home/me/Documents/projects/pubg-sell.ir/config/telegram.php` — Channel handles

### Middleware
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Middleware/checkdomainMiddleware.php` — Domain resolver
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Middleware/varibaleInformationMiddleware.php` — Site config loader
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Middleware/RestorePayContext.php` — Payment session recovery
- `/home/me/Documents/projects/pubg-sell.ir/app/Http/Middleware/TrackVisitor.php` — Visitor analytics

---

That is the complete extraction. Every business domain, pricing rule, anti-fraud mechanism, status transition, referral edge case, payment flow, and notable security concern in the codebase has been documented. What would you like to do with this information?
