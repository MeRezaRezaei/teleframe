# Subagent report `ses_f602f3347ffeFA86rQr1LbWaLN`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Business: payments + finance + wallet (@general subagent)
- started: 2026-09-14T12:07:36Z
- messages: 18
- tokens in/out/reasoning: 246610/12457/0

---

Now I have everything I need. Here's the structured business-domain report:

---

# pubg-sell.ir — Payment, Finance & Wallet: Business Domain Report

## 1. Payment Methods

The platform supports **three active payment paths**, selected at runtime by CMS config keys (`var_infor['portaway']`, `var_infor['Aportaway']`):

| Gateway | UX Model | Active? | Config Key | Clean Table | Callback Route |
|---|---|---|---|---|---|
| **Saman** | Redirect → `sep.shaparak.ir/Payment.aspx` | **Primary** | `portaway=saman` | `sb_payments` (P3) | `/msg/buyback` (buy), `/msg/sell` (sell fee) |
| **Bahamta** | Redirect (portfare) | Legacy fallback | `portaway=bahamta` | `sbpayments` (legacy) | `/pay/a` |
| **PayPal/Payeer** | Redirect (EUR site) | `pubgen` domain only | auto | `pyerments` / `payeerpays` | `/apaypal/{price}` / `backpaypal` |
| **Card-to-card receipt** | Manual: user sends proof → admin approves | Live | — | `receipts` (P3) | Admin CMS action |

**Saman specifics:**
- Merchant ID: `11584453`
- Amounts in Rial (site prices are Toman; `×10` before submission)
- Proxy: `https://shaparak.pubg-sell.ir/proxy.php` with `x-server-auth` header (`config('secrets.saman_proxy')`)
- `ReservationNumber` is `md5(microtime())` truncated to 20 chars, enforced unique in DB
- **Duplicate-callback guard** (`tekrari`): double-check before and after `lockForUpdate()` — first verification wins
- `SBPayment::create()` writes `Pending` → `verifySamanPayment()` flips to `Verified` + stores `RefNum`, bank card, payload
- **BluePay token variant**: `initiateBluePay()` hits `bluepay_token.php` proxy, returns token for embedded iframe (alternative UX to Saman redirect)

**Bahamta specifics:**
- API key via `config('secrets.bahamta.api_key')` (`webpay:test-key:test-secret` format)
- Writes legacy `sbpayments` table (`date_start` = unix timestamp, `total_amont`, `payment` for verified amount, `numbercard` for card PAN)
- Same `/msg/buyback` callback routes, gated by `var_infor['Aportaway']`

**Gateway A** (`/pay/a`, `PaymentController::callbackA`):
- Generic callback handler that branches on `var_infor['Aportaway']`: either Bahamta verify or Saman verify
- Used for sell-fee, course, and pricing callbacks
- Logs payment + sends Telegram notification to admin (`@merezarezaei`)

---

## 2. BNPL (Buy Now Pay Later)

### Providers

| Provider | Driver | Auth Model | Installment Type | Delivers After? | Cancel/Reverse? |
|---|---|---|---|---|---|
| **Digipay** | `DigipayDriver` | OAuth (`client_id:secret` + `username/password`) | UPG type 11; types 5/13 = credit/installment | Yes (types 5/13) | Yes — reversal API, ≤25 min window |
| **SnappPay** | `SnappPayDriver` | OAuth (`grant_type=password, scope=online-merchant`) | `INSTALLMENT` | Yes — settle by end of day | Yes — revert endpoint |
| **Tara** | `TaraDriver` | Bearer token (`/api/v2/authenticate`) | Credit (IPG) | No explicit deliver | **No** — no cancel API; admin manual |
| **TorobPay** | `TorobPayDriver` (extends SnappPay) | OAuth multipart (no scope) | `ONLINE_CREDIT` | Yes — settle endpoint | Yes — revert |

### Configuration

All gateway config lives in the **`bnpl_gateways` database table** (not config files), managed via the NX admin panel:
- `gkey` (digipay/snapppay/tara/torobpay), `title`, `enabled`, `sort`
- `credentials` (JSON: base_url, client_id/secret, username/password, proxy, etc.)
- `sections` (comma-separated: pubg, callof, uc, other)
- `percent` (surcharge % applied to base amount)
- `add_vat` (flag: whether to add VAT on top of percent)
- `min_price`, `max_price` (Toman range filter)

**Surcharge calculation** (`BnplGateway::applyPercent`):
```
total = base × (1 + percent/100)
if add_vat: total × (1 + vatPercent/100)
surcharge = total − base
```

### BNPL Purchase Flow

1. **Listing buy or UC buy**: OrderController computes gateway portion via BNPL surcharge
2. **`BnplGateway::initiate()`**: inserts `bnpl_orders` row, snapshots session to Cache (`payctx:<orderKey>`), calls driver `pay()` → returns redirect URL
3. **User pays on BNPL gateway page**: selects installment plan (if applicable)
4. **Callback**: `?bnpl=<gkey>&bkey=<order_key>` params appended to standard callback URL
5. **`BnplGateway::verifyCallback()`**: calls driver `verify()`, marks order `paid` or `failed`
6. **`BnplGateway::afterFulfill()`**: signals delivery to BNPL provider (Digipay `Deliver` for credit types, SnappPay settle)
7. **Status lifecycle**: `pending` → `paid` → `settled` | `failed` | `reverted` | `refund_needed`

### Wallet-Based BNPL (Charge Links)

`BnplChargeController` implements a distinct flow:
- Admin creates a charge link (`bnpl_charge_links` table) with amount + target username
- User opens link → sees BNPL payment page → pays → wallet credited by the charged amount
- **Atomic claim**: `WHERE status='pending' → 'paid'` prevents double-charge
- Global `ref_num` uniqueness guard prevents same bank transaction charging two links
- Route: `GET /charge/l/{token}`, `POST /charge/l/{token}/pay`, `ANY /charge/l/back`

### Risk Model

**The platform bears BNPL risk.** The wallet is credited immediately upon verified payment; the BNPL provider reimburses the platform. The `afterFulfill()` call is best-effort — if it fails, the order stays `paid` and requires admin follow-up. If a purchase fails after BNPL payment (e.g., listing already sold), `abortRefund()` attempts automatic reversal; if reversal fails, the status is set to `refund_needed` for manual admin intervention.

---

## 3. Wallet

### Dual-Layer Architecture

| Layer | Balance Field | Ledger Table | Writer |
|---|---|---|---|
| **Clean (P3)** | `users.wallet_balance` (int) | `wallet_transactions` | `WalletService` |
| **Legacy** | `users.cache` (int) | `cachelogs` | `walletController::cpuadmin` directly |

`AdminFinancialService` bridges both: resolves legacy username → P3 user, delegates to `WalletService`.

### Transaction Types (`WalletTransaction.type`)

| Type | Meaning | Signed Amount |
|---|---|---|
| `deposit` | Confirmed credit | Positive |
| `sale` | Debit (purchase/withdrawal) | Negative |
| `deposit_pending` | Awaiting kasr settlement | ± (signed per direction) |

### Deposit Paths

1. **Bank gateway → wallet**: SBPayment verified → `processWalletDeposit()` creates `deposit_pending` row → kasr settles it
2. **Card-to-card receipt → wallet**: Admin reviews screenshot in CMS → `creditUser()` directly (no pending)
3. **BNPL charge link → wallet**: Verified BNPL payment → `walletController::cpuadmin()` credits wallet immediately
4. **Gift-charge-all**: Admin triggers bulk credit (e.g., holiday bonus of 10,000 Toman to all verified users)

### Purchase Deductions

- **Listing purchase**: `OrderService::fulfillOrder` creates `Purchase` row; seller wallet credited later by admin (`billcopy_w` → `AdminFinancialService::creditUser`)
- **UC purchase**: Wallet/gateway split payment; wallet portion deducted at order time
- **Custom request deposit**: 500,000 Toman deducted from wallet (or paid via gateway)
- **Listing creation fee**: Default 2,000 Toman sell fee deducted from wallet or paid via gateway

### Kasr (Refund/Adjustment) Flow

`SettlementService::processSettlement()`:
1. Loads `WalletTransaction` by `reference_number` with `lockForUpdate()`
2. Guard: only `deposit_pending` rows are eligible (prevents double-settlement)
3. Guard: auth user must own the transaction
4. If `$noe = false`: deducts `|amount|` from balance (normal settlement)
5. If `$noe = true`: adds `|amount|` back to balance (reversal/correction)
6. Flips row type from `deposit_pending` → `deposit` or `sale`
7. Updates `balance_after` on both the transaction and user

---

## 4. Settlement Model

### How Sellers Get Paid

Seller wallet credit is **NOT automatic**. The flow is:

1. Buyer pays → platform holds funds
2. Deal completes (listing → Sold)
3. Admin reviews in CMS panel → triggers `billcopy_w` notification
4. `NotificationController::sendPMSell` (9-branch dispatcher): sends Telegram notification, SMS to seller, credits seller wallet via `AdminFinancialService::creditUser`
5. Platform commission (`kindofprice`) is credited to "house wallet" `09223971658`

### Money Flow vs Real Revenue

This is the core accounting principle documented in `FinanceReport`:

> «پولِ ورودی» با «درآمد» یکی نیست. بیشترِ پولی که وارد سایت می‌شود بدهیِ سایت است.

**Layer 1 — Money Flow (گردش پول)**:
- Cash In = bank gateway (`sbpayments.payment ÷ 10`) + approved receipts (`receipts.price`)
- Cash Out = wallet withdrawals (`cachelogs` with `noepay='-'`)
- Wallet movements = **internal transfers** (not counted as cash in/out)
- `FinanceReport::liabilities()`: total wallet balance, pending receipts, house balance

**Layer 2 — Real Revenue (درآمد واقعی)**:
- Dedicated fees (`kindof='PubgSell' AND ss='yes'` → `SUM(kindofprice)`)
- Listing/ad fees (`clashes.payment` text field parsed)
- UC sales (`ucs.charge='yes'` → `SUM(priceend)`)
- Course sales (`courses_buys.price`)
- **VAT = NOT revenue** (debt to government, accumulated from `buys.vatpricepay`)

---

## 5. Revenue Streams

### 1. Dedicated Listing Fees (کارمزد اختصاصی)

The primary revenue stream. When a listing is marked "PubgSell" (dedicated/exclusive):

- **Commission**: `ListingService::calculateFinalPrice($basePrice, $siteName, 13)` — adds **13% markup** to the seller's base price, then rounds down to nearest 1,000 Toman
- **Sell fee**: Default **2,000 Toman** (deducted from wallet at listing time)
- **Presoff ladder** (`config/listing.php`): tiered discount/fee based on listing price:
  - ≥20M: 7%, ≥15M: 6%, ≥10M: 5%, ≥5M: 4%, ≥2M: 3%, ≥100K: 5% (legacy quirk), <100K: 2%
- **VIP gate**: 20,000,000 Toman threshold for VIP/pinned slots
- Commission credited to house wallet `09223971658` on deal completion (`MadeLine::After_Deal`)

### 2. Ad/Listing Revenue

- Listing creation fee (2,000 Toman default)
- `clashes.payment` stores the payment method as free text: numeric amount, `(wallet: N)`, `بات · کیف پول · N`, `رایگان` (free), `نامشخص` (unknown), or discount code reference
- `FinanceReport::adAmountSql()` parses this text field with CASE/REGEX

### 3. UC Sales

- Daily limit: 2 packs of 60 UC each
- Price displayed to user; cost of UC purchase **never stored** → revenue only, no margin tracking
- Channels: `noecharge` field (persian, alikhalil, etc.)
- Revenue = `priceend` column on fulfilled orders

### 4. Course Sales

- Security courses + YouTube courses
- Bank gateway payment with dedicated callbacks
- Revenue = `courses_buys.price`

### 5. Referral Program (moaref)

- Referrer gets percentage from three events:
  - `benefit_mf_sell`: on referred user's listing sale
  - `benefit_mf_buy`: on referred user's purchase
  - `benefit_mf_uc`: on referred user's UC purchase
- Cookie `moarefisode` lasts **7 days**
- Payout credited to referrer's wallet via `walletController::cpuadmin`
- Self-referral guard: cookie deleted when referrer == buyer

### 6. Custom Requests

- Deposit: **500,000 Toman** (`customrequest::PRICE`)
- If found + purchased: deposit credited to wallet (not revenue)
- If found + customer cancels: **deposit forfeited** (becomes revenue)
- If not found within 7 days: fully refunded

### "Dedicated Fee" Defined

When a listing has `kindof='PubgSell'`, the `kindofprice` column stores the platform's commission (13% markup). This is the platform's intermediary fee for brokering the deal. Non-dedicated listings (where seller handles independently) generate no `kindofprice`.

---

## 6. Refund/Cancellation Rules

### Stale UC Orders

`UcStale` + `UcStaleCancel`:
- **20-day cutoff** (`UcStale::DAYS = 20`)
- If order remains `charge='unknown'` for >20 Jalali days → auto-cancel
- **Only applies after** `START_FROM = 1405/05/14` (pre-existing backlog of ~328 orders / ~67M Toman exempted by owner decision)
- Buyer must be verified, OR order created after start date
- On cancel: `charge='unknown' → 'no'`, wallet refunded, SMS sent (template 70127)
- Atomic claim: `WHERE charge='unknown'` update prevents double-refund from concurrent cron + admin click

### Payment Failures

- Gateway callback `State != 'OK'` → no wallet credit, SBPayment stays Pending/Failed
- BNPL: `status='failed'` on explicit rejection; transient errors keep `pending` for retry

### BNPL Refunds

`BnplGateway::abortRefund()`:
1. Only acts on `pending` orders (completed orders are not reversed)
2. Verifies payment first (commits the transaction at provider)
3. Attempts provider-specific cancel:
   - Digipay: `/reverse` API (within 25 minutes)
   - SnappPay/TorobPay: revert endpoint
   - Tara: **no cancel API** → `refund_needed` for admin
4. If auto-reverse fails → `status='refund_needed'`

### Custom Request 7-Day Forfeit

Status machine: `wittaaed` → `found` → `credited | refunded | forfeit`

| Scenario | Result | Revenue? |
|---|---|---|
| Not found within 7 days | `refunded` — full 500K returned | No |
| Found, customer purchases | `credited` — deposit goes to wallet | No (deposit becomes purchase credit) |
| Found, customer cancels | `forfeit` — deposit kept by platform | **Yes** |

### Claim-Gated Refunds

Multiple subsystems use atomic claim patterns to prevent double-processing:
- `SBPayment`: `lockForUpdate()` + status check before bank verify
- `bnpl_charge_links`: `WHERE status='pending' → 'paid'` (atomic update count check)
- UC stale: `WHERE charge='unknown' → 'no'` (atomic update count check)
- BNPL orders: `verifyCallback()` checks `status === 'paid'` before returning existing refnum

---

## 7. PGW (Partner Gateway — درگاه اشتراکی)

### What It Is

PGW is an external partner integration system that allows third-party partners to process payments through pubg-sell's bank gateway infrastructure. The partner sends users to pay; pubg-sell handles the bank transaction; the partner receives a signed callback confirming payment.

### Schema

| Table | Purpose | Key Columns |
|---|---|---|
| `pgw_partners` | Partner registry | `name` (unique), `api_key` (plaintext, HMAC secret), `commission` (tinyint %), `status` |
| `pgw_payments` | Per-payment records | `partner_id` FK, `amount`, `currency` (default IRT), `status` (tinyint), `reference_number`, `payload` (JSON), `user_id` FK |
| `pgw_settlements` | Settlement ledger per payment | `payment_id` FK, `amount`, `status`, `reference_number`, `settled_at` |

**Current status**: Tables exist on clean schema (migrations 000030-000032). The controller (`PartnerGatewayController`) and routes (`/pgw/*`) are **NOT ported to the clean branch yet** — live code runs on the NextPanel controller.

### HMAC Authentication

Callback signature contract (from `PgwParityTest` and `docs/partner-gateway.md §3`):

1. Partner's `api_key` is the HMAC secret
2. Callback params: `pgw_amount`, `pgw_order`, `pgw_paid`, `pgw_ref`, `pgw_status`, `pgw_token`
3. **Signing**: sort params alphabetically → `k=v&...` (raw decoded values, NOT URL-encoded) → `HMAC-SHA256(canonical_qs, api_key)`
4. `pgw_sig` carries the signature; it is **excluded** from the signed string
5. Verification: `hash_equals()` comparison

**Frozen test vectors** in `PgwParityTest`:
```
pgw_amount=250000&pgw_order=ord-123&pgw_paid=250000&pgw_ref=ABC+def/123=x&pgw_status=paid&pgw_token=tok_a1b2c3
→ HMAC-SHA256 with key → 413f7ca80f9cbce05ccd72df97f9dd1b...
```

### Webhook Callback Model

1. Partner initiates payment → pubg-sell creates `pgw_payments` row, returns token
2. User pays on bank page
3. Bank redirects back → pubg-sell verifies → sends signed callback to partner's callback URL
4. Status: `paid` | `failed`
5. `pgw_settlements` tracks settlement state per payment (pending → settled)

---

## 8. Finance Reporting

### FinanceReport Architecture

`app/Services/Finance/FinanceReport.php` — the **single source of truth** for financial queries. Key design principle:

> Each table has its own date column — mixing them up produces silently wrong numbers.

| Table | Date Column | Notes |
|---|---|---|
| `sbpayments` | `date_start` (unix timestamp) | `created_at` is NULL on 232K+ records |
| `ucs` | `datefa` (Jalali string, e.g. `1405/05/21 12:29:48`) | `created_at` has `on-update` → stores edit date |
| All others | `created_at` | MySQL datetime, written in Tehran time |

### Two-Layer Report

**`overview($range)`** returns both layers side-by-side:

**Layer 1 — Money Flow:**
- `gateway`: ok_n, ok_sum, fail_n, fail_sum (÷10 for Rial→Toman)
- `receipts`: ok_n, ok_sum, wait_n, wait_sum
- `wallet`: in_n, in_sum, out_n, out_sum (only `status=1` rows)
- `deals`: ok_n, ok_gmv (GMV), cancel_n, cancel_gmv, open_n
- `cash_in` = gateway ok_sum + receipts ok_sum (real money entering platform)

**Layer 2 — Real Revenue:**
- `revenue.dedicated`: `SUM(kindofprice)` where `kindof='PubgSell' AND ss='yes'`
- `revenue.ads`: parsed from `clashes.payment` text field
- `revenue.uc`: `SUM(priceend)` where `charge='yes'`
- `revenue.courses`: `SUM(price)` from `courses_buys`
- `revenue_total` = dedicated + ads + uc

**VAT (separate bucket):**
- `SUM(vatAmount(vatpricepay))` from `buys WHERE ss='yes'`
- Collected at 6% (historical) or 10% (current) — stored as text, accumulated as-is
- **NOT counted as revenue** — it's a government liability

### Monthly Breakdown

`monthly($count=12)` produces per-Jalali-month rows with real Gregorian boundaries (not approximate). One SQL query per source, CASE expression for month bucketing. Each row: `gateway`, `receipts`, `wallet_in`, `wallet_out`, `dedicated`, `ads`, `uc`, `vat`, `deals_ok`, `deals_cancel`, `revenue`.

### Liabilities Snapshot (point-in-time)

`liabilities()`:
- `wallet_total`: `SUM(GREATEST(cache, 0))` across all users (total platform debt)
- `wallet_users`: count of users with positive balance
- `receipts_waiting`: `SUM(price)` where `ss='waiting'`
- `house_balance`: `users.cache` for username `09223971658`

### Timezone Trap

MySQL runs on `Europe/Berlin`; app writes `created_at` in `Asia/Tehran`. `date_start` (unix) must have its PHP-side boundary calculated in Tehran timezone, not by SQL string comparison — otherwise every monthly bucket shifts by 1.5 hours.
