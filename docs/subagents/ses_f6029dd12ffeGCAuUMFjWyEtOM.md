# Subagent report `ses_f6029dd12ffeGCAuUMFjWyEtOM`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Read truncated controllers (@general subagent)
- started: 2026-09-14T12:13:26Z
- messages: 5
- tokens in/out/reasoning: 24131/5579/0

---

Here is the complete detailed summary of all business logic across the three controllers and their underlying services.

---

## 1. `OrderController.php` — Purchase/Buy Flow

### `paybuy()` — Initiate Account Purchase

**Flow:**

1. Looks up the listing (account) by `row` ID from the `clash` model.
2. Gets the buyer username — works for both guest and authenticated users via `DepositService::getBuyerUsername()`:
   - Authenticated: returns `email` if site is `pubgen`, otherwise `username`.
   - Guest: reads `email` or `username` from request input.
3. If not logged in and site is not `pubgen`, auto-creates a guest user with a random 6-digit password (`DepositService::ensureGuestExists()`).
4. Calculates the final price via `OrderService::calculatePurchasePrice()` (see pricing section below).
5. Computes an HMAC owner key and signature via `SettlementService::processOrderPayment()`.
6. Stores everything in the session under `pgsl_*` keys, including the HMAC signature, owner key, price, listing ID, buyer username, and a timestamp (`pgsl_buy_started_at`).
7. Redirects to the payment gateway.

**Session keys set:**
- `pgsl_e575e8ys` — final price
- `pgsl_rowbuy` — listing ID
- `pgsl_jvhesrlh` — buyer username
- `pgsl_LinkAPriceWallet` — wallet deduction amount (`paykasr`)
- `pgsl_buy_owner` — owner key (either `UID:<id>` or `GUEST:<hmac>`)
- `pgsl_buy_sig` — HMAC-SHA256 signature
- `pgsl_buy_started_at` — unix timestamp

### `paybuyback()` — Payment Callback / Fulfillment

**Flow:**

1. Calls `SettlementService::verifyPaymentCallbackFull()` which:
   - Reads `pgsl_rowbuy` from session to find the Listing.
   - Reconstructs the HMAC signature base: `ownerKey|price|paykasr|accountId|username`.
   - Uses `hash_equals()` to compare the session-stored signature against a freshly computed HMAC-SHA256.
   - Verifies the bank callback has `State === 'OK'` and a non-empty `RefNum`.
   - Returns the account ID, price, buyer username, and ref number.
2. If verification fails, clears the session and shows an error.
3. If the listing was already `Sold`, throws `"آگهی قبلاً فروخته شده است"` (already sold).
4. If the buyer user is not found, throws an exception.
5. Inside a **DB transaction**:
   - Creates a `Purchase` record with status `PurchaseStatus::Paid`.
   - Updates listing status to `ListingStatus::Sold`.
   - Clears listing cache.
   - Sends a Telegram notification to the admin.
6. Clears all session keys via `clearOrderSession()`.

**Race condition protection:** `fulfillOrder()` checks `ListingStatus::Sold` before entering the transaction, and the DB transaction itself provides atomicity. However, there is **no `lockForUpdate()`** on the listing row, so concurrent buys on the same listing could theoretically both pass the status check before either commits — a potential double-sell race condition.

---

## 2. `OrderService.php` — Price Calculation & Fulfillment

### `calculatePurchasePrice()`

**Two pricing paths based on `$siteName`:**

#### Path A: `pubgen` (international/English site)

1. Base price = `listing->price_en` if non-zero, otherwise `listing->price`.
2. If a discount code is provided and valid: `discountAmount = floor((basePrice * percent) / 100)`.
3. `priceAfterDiscount = basePrice - discountAmount`.
4. Convert to dollar-equivalent: `pricedoller = (priceAfterDiscount / var_infor['priceofdollor']) * var_infor['darsadoffen']`.
5. If listing has a `discount_preset` and `feebuyereroffen == 'yes'`: applies `PresoffService::applyDiscount()`.
6. Otherwise: `ceil(pricedoller)`.

#### Path B: `pubg` (domestic Iranian site, default)

1. Base price = `listing->price`.
2. Discount code: same `floor()` formula as above.
3. `priceAfterDiscount = basePrice - discountAmount`.
4. Preset discount: if `discount_preset != 0` AND `feebuyereroff == 'yes'` AND `feeselleroff != 'yes'`:
   - Applies `PresoffService::applyDiscount()`.
   - **Hardcoded truncation:** strips the last 3 digits and appends `'000'` — effectively rounding down to the nearest thousand: `(int)(substr((string)$discounted, 0, -3) . '000')`.
5. VAT: `taxAmount = finalPrice * var_infor['vatpricepay'] / 100`. Then `finalPrice *= (1 + vatPercent / 100)`.
6. If `useVaseteh` (intermediary/middleman fee): `finalPrice += var_infor['priceofvaseteh']`.

**Returns:** `['finalPrice', 'taxAmount', 'discountAmount']`.

### `fulfillOrder()`

- Guard: listing must not already be `Sold`.
- Guard: buyer user must exist.
- DB transaction: create Purchase (status=Paid), mark listing Sold, clear cache, notify admin via Telegram.

### `clearOrderSession()`

Forgets 15 specific `pgsl_*` session keys — the complete list of all state set during the purchase flow.

---

## 3. `moarefController.php` — Referral Commission System

### `moareflog()` — Core Referral Logic (static method)

**Parameters:** `$reg` (request), `$codemoaref` (referral code), `$id` (listing ID), `$username` (buyer), `$noe` (type: sell/buy/uc), `$account`, `$price`, `$buyending`.

**Flow:**

1. **Price resolution:**
   - If `$price == 'noneprice'` (default): sums `session('pgsl_LinkAPrice') + session('pgsl_LinkAPriceWallet')`.
   - Otherwise: uses the passed `$price`.

2. **Self-referral guard:** If the referral code owner's username matches the buyer's username → removes cookie and returns `'no'`. No self-commission.

3. **Three transaction types:**

   #### `sell` — Listing Creation
   - Increments `$moaref->rowsell`.
   - Commission: `ceil(($pricepay * var_infor['benefit_mf_sell']) / 100)`.
   - Updates `clash.moarefisode` to store the referral code on the listing.
   - Description: `'ثبت آگهی'` (listing registration).

   #### `buy` — Account Purchase
   - If `$buyending == true` (purchase finalized):
     - Commission: `ceil(((pricepay - pricereg) * var_infor['benefit_mf_buy']) / 100)`. **Important:** the commission is based on the margin (price minus seller's registered/minimum price), not the full price.
     - Increments `pricebuy` on the moaref record.
     - Description: `'خرید اکانت'`.
   - If `$buyending == false` (initial visit/cookie set):
     - Only increments `$moaref->rowbuy`.
     - Links the buy record to the referral code via `buy.moarefisode`.

   #### `uc` — UC Purchase
   - Increments `$moaref->rowuc`.
   - Commission: `ceil(($pricepay * var_infor['benefit_mf_uc']) / 100)`.
   - Updates `uc.moarefisode`.
   - Description: `'خرید یوسی'` (UC purchase).

4. **Commission payment:** For finalized buys and all non-buy types, calls `walletController::cpuadmin($priceend, ..., true, $moaref->username)` — which credits the referrer's wallet.
5. **Logging:** Calls `mflogs()` to create a `moareflog` entry.
6. **Cookie cleanup:** Always calls `removecoockie()` — forgets the `moarefisode` cookie.

### `mflogs()` — Referral Log Entry

- Creates a `moareflog` record with:
  - Dual timestamps: Gregorian (`datetime`) and Jalali/Solar Hijri (`datetimefa`).
  - Timezone logic: `Asia/Tehran` by default, but `Europe/London` if the host is `pubgsell.com` or `www.pubgsell.com`.
  - Random 50-char ref ID via `LegacyInputService::randcode(50, 50)`.
  - Status: `'active'`.
  - Records: buyer username, IP address, referral code, listing ID, and type description.

### `createcoockie()` — Referral Click Tracking

- Sets a cookie `moarefisode` with the referral code, valid for `60 * 24 * 7` minutes = **7 days**.
- Increments `moaref.clickall` (total click counter).
- No auth required (public endpoint).

### `moarefregister()` — Referrer Registration

- Requires authentication.
- Guard: user must have `auth == 'true'` (verified/KYC'd).
- Guard: user must not already be registered as a referrer (checked via `moaref::where(['username'])`).
- Generates a 5-character random referral code.
- Sets status `'active'`, records IP and Jalali timestamp.
- Timezone logic: same `pubgsell.com → Europe/London` switch.

### `removecoockie()`

- Forgets the `moarefisode` cookie via `Cookie::queue(Cookie::forget(...))`.

---

## 4. `walletController.php` — Wallet Operations

### `giftchargeall()` — Holiday Bonus Distribution

- Targets: users where `auth == 'true'`, `gifttoall == 'no'`, and `cache >= 0`.
- Credits **10,000 Toman** to each eligible user.
- Description: `'عیدی مجموعه پابجی سل'` (New Year's gift from PUBG Sell).
- Uses `AdminFinancialService::creditUser()` with `gifttoall = true`.
- Returns the count of users credited.

### `cpu()` — User-Initiated Wallet Credit

- Delegates to `AdminFinancialService::processWalletDeposit()`.
- The `$noe` parameter controls credit vs. debit: if non-false, it's a credit.
- Under the hood: creates a `WalletTransaction` record. If `$payto` is true, immediately updates `wallet_balance`. If false, records as `deposit_pending` (awaiting settlement via `kasr`).

### `cpuadmin()` — Admin Wallet Operations

- Resolves user by username (accepts User model or string).
- If `$noe != false`: credits the user. If false: debits the user.
- Both delegate to `AdminFinancialService` which bridges to `WalletService`.
- All operations go through DB transactions.
- Reference number format: `wlt_<20-char-random>_<timestamp>`.

### `check()` — Transaction Verification

- Simply looks up a `WalletTransaction` by `reference_number`.

### `kasr()` — Settlement/Reversal

Delegates to `SettlementService::processSettlement()` which has the most complex business logic:

**Settlement flow (DB transaction with `lockForUpdate()`):**

1. Finds the wallet transaction by refid with **SELECT ... FOR UPDATE** (row-level lock).
2. **Guard:** Transaction must exist.
3. **Guard:** Transaction type must be `deposit_pending` — otherwise returns `'این تراکنش قبلا انجام شده'` (already settled). **This is the idempotency guard** — flipping the type prevents double-settlement.
4. **Guard:** Authenticated user must own the transaction (username match via clean-schema user).
5. **Settlement logic (when `$noe == false`):**
   - `balanceAfter = wallet_balance - abs(amount)` → **deducts** from the user's wallet.
   - If `amount >= 0`: type becomes `'deposit'`. If negative: type becomes `'sale'`.
6. **Reversal logic (when `$noe != false`):**
   - `balanceAfter = wallet_balance + abs(amount)` → **adds back** to the wallet.
   - Same type-flip logic.
7. Updates both the transaction record and user's wallet balance.
8. On any exception: rolls back and returns error message.

**Race condition protection:** `lockForUpdate()` on the transaction row prevents concurrent settlement of the same pending transaction.

### `tekrar()` — Resubmit Receipt for Verification

- Looks up `cachelog` by refid.
- **Guard:** Transaction must exist.
- **Guard:** Authenticated user must match `cachelog.username`.
- **Guard:** `tekrar` field must be `'no'` (not already resubmitted).
- If all pass: sets `tekrar = 'yes'` and returns `'ok'`.
- If already resubmitted: returns `'tekrar'`.

### `belongsToUser()` — Static Ownership Check

- Checks if a wallet transaction belongs to a given user ID.
- Compares by **username** (not user ID directly — cross-schema bridge).
- If `$allowConsumed = false`: only returns true for `deposit_pending` transactions.
- If `$allowConsumed = true`: returns true for any transaction status.

### `refStatus()` — Transaction Status Lookup

- Returns: `exists`, `username`, `status` (0 = pending, 1 = consumed), `noepay` (+/-), `price`, `rest` (balance after).

### `adminchangeloyalty()` — Loyalty Score Management

- **Hardcoded admin auth token:** `z3fQQ9d3S15Jsjkitelktjhpiuh4985ty9uh5t5` (not a session — sent as a request param).
- Requires user's `username` AND `password` (raw comparison, not `Hash::check()`).
- Two operations:
  - `afzayesh-gesjh456`: **decrements** `darsad` by 1 (increases loyalty — note the inverted naming).
  - `kahesh-gti7435`: **increments** `darsad` by 1 (decreases loyalty).
- Returns `(10 - darsad) / 10` — implying a 0-10 scale where 10 is worst loyalty.
- Logs the change via `AdminPanelController::logsAdmin()`.

### `adminchange()` — Admin Balance Adjustment

- **Different hardcoded admin auth token:** `z3fQQ9d3S15Jsjkit921s6go6rUR0M0tA827` (separate from loyalty).
- Requires user's `username` AND `password` (raw comparison).
- Three operation codes:
  - `afzayesh-7g78tt`: Credit — adds amount to balance.
  - `kahesh-87n9gt`: Debit — subtracts amount from balance. Optionally sends SMS notification if `noecheckedbill == 'true'`.
  - `kahesh-g94whb4w`: Full-balance withdrawal — sets `$walletnoeprice = userinf->cache` (withdraws entire balance). Also optionally sends SMS.
- Creates a `cachelog` entry with: refid (50-char random), username, price, remaining balance, description + `' | توسط ادمین'`, IP = `'BY ADMIN'`, Jalali timestamp.
- Logs the change.

---

## 5. `PaymentService.php` — Payment Gateway

### Saman Bank Integration

- **Merchant ID:** `11584453` (hardcoded).
- **Password:** `6104320` (hardcoded).
- **Proxy URL:** `https://shaparak.pubg-sell.ir/proxy.php`.
- **BluePay URL:** `https://shaparak.pubg-sell.ir/bluepay_token.php`.
- Payment form posts to `https://sep.shaparak.ir/Payment.aspx`.

### `verifySamanPayment()`

1. Checks `State === 'OK'` and non-empty `ResNum` + `RefNum`.
2. Looks up `SBPayment` by reservation number.
3. **Idempotency guard:** If already `Verified`, returns `['tekrari', amount]` — prevents double-verification.
4. Calls bank verify proxy with `refNum` + `merchantID`, authenticated via `x-server-auth` header from `config('secrets.saman_proxy')`.
5. **Inside a DB transaction with `lockForUpdate()`:**
   - Double-checks status is not already `Verified` (second idempotency guard after acquiring the lock).
   - Updates status to `Verified`, stores bank info, reference number, payload.
   - **Amount guard:** If `verifiedAmount < transaction.amount`, returns failure — prevents underpayment acceptance.
6. **Unique ResNum generation:** MD5 of `microtime()`, truncated to 20 chars, with a loop to ensure uniqueness against the DB.

### BluePay Token Flow

- Posts to BluePay proxy endpoint with terminal ID, amount, ResNum, callback URL.
- If response status is 1 and token is present, creates a pending `SBPayment` record.
- Returns the token data for redirect.

---

## 6. Cross-Cutting Business Rules Summary

| Rule | Location | Detail |
|---|---|---|
| **Self-referral blocked** | `moarefController:41` | Referrer cannot earn commission on their own purchases |
| **Cookie TTL = 7 days** | `moarefController:117` | Referral attribution window is 7 days |
| **No double-settlement** | `SettlementService:32` | `deposit_pending` type check + `lockForUpdate()` |
| **No double-verification** | `PaymentService:84,97` | Two-tier idempotency check (before and after lock) |
| **Underpayment rejected** | `PaymentService:113` | Bank-verified amount must >= required amount |
| **No double-sell** | `OrderService:83` | Status check against `Sold` (but no row lock) |
| **Self-purchase blocked** | `moarefController:41` | Same username check |
| **Referrer must be KYC'd** | `moarefController:129` | `auth == 'true'` required |
| **Referrer must be unique** | `moarefController:133` | Cannot register twice |
| **Admin auth hardcoded** | `walletController:67,99` | Two different static tokens for loyalty vs balance ops |
| **Raw password comparison** | `walletController:70,103` | Admin wallet ops use `where(['password'])` not `Hash::check()` |
| **Wallet balance can go negative** | `WalletService:39` | `debitUser` does `-= $amount` with no floor check |
| **Holiday gift = 10,000** | `walletController:27` | Hardcoded amount, one-time per user via `gifttoall` flag |
| **VAT and intermediary fee** | `OrderService:47-52` | Applied on domestic path only |
| **Price truncation to nearest 1000** | `OrderService:44` | Domestic preset discount rounds down to thousands |
| **Guest auto-registration** | `DepositService:37-46` | Random 6-digit password, no email verification |
| **HMAC integrity** | `SettlementService:70-73,134` | Session-bound signature prevents price tampering between initiation and callback |
| **Owner key binding** | `SettlementService:113-120` | Authenticated: UID; Guest: IP+UA+session HMAC |
| **Timezone dual-format** | `moarefController:95-97` | Iran domain → London timezone for Jalali dates |
| **Referral commission on margin only** | `moarefController:58` | Buy commission = `(salePrice - sellerMinPrice) * percent / 100` |

### Hardcoded Secrets / Config Values

| Value | Location | Purpose |
|---|---|---|
| `11584453` | `PaymentService:14` | Saman Bank merchant ID |
| `6104320` | `PaymentService:15` | Saman Bank password |
| `z3fQQ9d3S15Jsjkitelktjhpiuh4985ty9uh5t5` | `walletController:67` | Admin loyalty change auth token |
| `z3fQQ9d3S15Jsjkit921s6go6rUR0M0tA827` | `walletController:99` | Admin balance change auth token |
| `afzayesh-gesjh456` / `kahesh-gti7435` | `walletController:76-80` | Loyalty operation codes |
| `afzayesh-7g78tt` / `kahesh-87n9gt` / `kahesh-g94whb4w` | `walletController:117-129` | Balance operation codes |
| `10000` | `walletController:27` | Holiday gift amount (Toman) |
| `config('secrets.saman_proxy')` | `PaymentService:179` | Bank proxy auth header |
| `config('app.key')` | `SettlementService:72,119,134` | HMAC signing key |

### Potential Issues / Edge Cases

1. **Double-sell race condition:** `fulfillOrder()` checks status but doesn't `lockForUpdate()` the listing row — concurrent purchases could both pass.
2. **Negative wallet balance:** `debitUser()` has no guard against overdraft.
3. **Admin raw password:** `adminchange`/`adminchangeloyalty` compare plaintext passwords via `where()`, not `Hash::check()`.
4. **Hardcoded admin tokens:** Static strings for admin auth instead of proper session/role checks.
5. **Saman form XSS:** `$amount`, `$resNum`, `$callbackUrl` are interpolated directly into HTML without escaping in `generateSamanForm()`.
6. **`$_SERVER['REMOTE_ADDR']` direct access:** Used in `moarefController:104,148` instead of `$request->ip()`.
7. **Missing `$buyer` variable:** `OrderController:69` references `$buyer` which is never defined in `paybuy()` — the method receives `$reg` but `$buyer` is undefined at that scope (likely a bug or the code was partially refactored).
