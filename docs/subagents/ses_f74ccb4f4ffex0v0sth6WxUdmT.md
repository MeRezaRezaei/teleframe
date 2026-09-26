# Subagent report `ses_f74ccb4f4ffex0v0sth6WxUdmT`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`
- title: Analyze batch 3 controllers (@general subagent)
- started: 2026-09-10T12:03:09Z
- messages: 3
- tokens in/out/reasoning: 26550/2852/0

---

Here is the structured analysis for all 6 controllers:

---

## 1. `postformController.php`

**Models Referenced:**
- `App\Models\clash` (Eloquent)
- `App\Models\comment` (Eloquent)

**Key Columns Accessed:**

| Model | Columns Written | Columns Read |
|-------|----------------|--------------|
| `comment` | `ip`, `datatime`, `name`, `numberical`, `email_acc`, `text`, `subject` | — |
| `clash` | — | `comment`, `comment_en`, `sessenelait`, `sessenmax`, `sstem_ch`, `rank`, `rank_en`, `commentclan`, `skinvizhes`, `skinvizhes_en`, `regionpubg`, `account`, `ss`, `lvl`, `price` |
| `clash` (via `->with('user:username,auth')`) | — | `username`, `auth` on related `user` |

**Relationships Navigated:**
- `clash->user` (eager-loaded with `username, auth`)

**Business Logic Summary:**
- `get()`: Validates contact form input, creates a new `comment` record with IP, Jalali timestamp, and form fields, redirects back with success.
- `search()`: Builds a dynamic query on `clash` model — either full-text keyword search across 11 columns (using `orWhere LIKE`) or range-based filtering on `lvl` and `price`. Supports two site contexts (`pubg`/`callof`) with different account-type filtering. Uses session to persist search params. Applies dynamic sorting via `PublicController::getsortvalue()`.

---

## 2. `PricingController.php`

**Models Referenced:**
- `App\Models\User` (via `Auth::user()`)
- `App\Models\ry_acc` (imported but **not directly used** in visible code)

**Key Columns Accessed:**

| Model | Columns Read | Columns Written |
|-------|-------------|-----------------|
| `User` | `id`, `username`, `cache`, `auth` | — |

**Relationships Navigated:** None directly.

**Business Logic Summary:**
- `requestPricing()`: Auth-gated pricing request. Computes a 2000-unit fee. Supports **partial wallet payment** — deducts from `cache` (wallet balance) first, charges remainder via external gateway (Bahamta or Saman). Stores payment state in session with **HMAC signature** for integrity. Delegates to `walletController::cpu()` for wallet deductions.
- `callback()`: Payment callback handler. Verifies HMAC session signature, then verifies external payment (Bahamta or Saman). Processes partial wallet settlement via `walletController::kasr()`. Fail-safe error handling.
- `computeOwnerKey()`: Generates a tamper-proof owner identifier (UID-based or HMAC-based guest key).

**External Services:** `PaymentService`, `SmsService`, `walletController`, `bahamtaController`.

---

## 3. `leaderboardController.php`

**Models Referenced:** None (uses raw `DB::table()` only).

**Tables & Key Columns Accessed:**

| Table | Columns Read | Join |
|-------|-------------|------|
| `clashes` | `id`, `numberical`, `datatime` | JOIN `users` ON `clashes.numberical = users.username` |
| `users` | `name`, `family`, `username`, `cache` | — |
| `buys` | `id`, `numberical`, `datatime` | JOIN `users` ON `buys.numberical = users.username` |
| `ucs` | `id`, `username`, `datefa` | JOIN `users` ON `ucs.username = users.username` |

**Relationships Navigated:** None (manual joins).

**Business Logic Summary:**
- `leaderboard_sellers()`: Top 100 sellers ranked by ad count in `clashes`, filtered by Jalali date range (1m/3m/6m/1y/all).
- `leaderboard_buyers()`: Same pattern for `buys` table.
- `leaderboard_uc()`: Same pattern for `ucs` table.
- `leaderboard_wallet()`: Top 100 users by `cache` (wallet balance), no join needed.
- `filtertimedate()`: Converts relative time filters to Jalali start timestamps.

---

## 4. `PushController.php`

**Models Referenced:** None (uses raw `DB::table()` only).

**Tables & Key Columns Accessed:**

| Table | Columns Read | Columns Written |
|-------|-------------|-----------------|
| `push_subscriptions` | `endpoint_hash`, `endpoint` | `endpoint`, `p256dh`, `auth`, `user_id`, `username`, `ua`, `ip`, `active`, `updated_at`, `created_at`, `endpoint_hash` |
| `push_campaigns` | `title`, `body`, `url`, `icon` | — |

**Relationships Navigated:** None.

**Business Logic Summary:**
- `subscribe()`: Upserts a Web Push subscription. Hashes the endpoint URL (SHA-256) for dedup. Stores encryption keys (`p256dh`, `auth`), user info, and user-agent. Fail-soft (returns 200 on error to not break UX).
- `active()`: Returns the latest push campaign (title, body, url, icon) for the Service Worker to display. Falls back to hardcoded defaults. No-cache headers.

---

## 5. `moarefController.php`

**Models Referenced:**
- `App\Models\moaref` (referral/affiliate)
- `App\Models\moareflog` (referral log)
- `App\Models\clash` (ads)
- `App\Models\buy` (purchases)
- `App\Models\uc` (UC purchases)

**Key Columns Accessed:**

| Model | Columns Read | Columns Written |
|-------|-------------|-----------------|
| `moaref` | `codemoaref`, `username`, `rowsell`, `pricesell`, `rowbuy`, `pricebuy`, `rowuc`, `priceuc`, `clickall` | `rowsell`, `pricesell`, `rowbuy`, `pricebuy`, `rowuc`, `priceuc`, `clickall`, `datetime`, `datetimefa`, `codemoaref`, `ss`, `ip`, `username` |
| `moareflog` | — | `datetime`, `datetimefa`, `refid`, `ss`, `noe`, `which`, `buyer`, `ip`, `username` |
| `clash` | `id`, `pricereg` | `moarefisode` |
| `buy` | `row_sell`, `username` | `moarefisode` |
| `uc` | `id` | `moarefisode` |

**Relationships Navigated:** None.

**Business Logic Summary:**
- `moareflog()` (static): Core referral commission engine. On sell/buy/uc events: looks up referral by code, prevents self-referral, calculates commission using percentage from config (`benefit_mf_sell/buy/uc`), updates referral counters and earnings, stamps `moarefisode` on the relevant ad/purchase record. Auto-deposits commission to referrer's wallet via `walletController::cpuadmin()`.
- `mflogs()` (static): Creates an audit log entry for each commission event.
- `createcoockie()`: Sets a 7-day referral cookie and increments click counter.
- `moarefregister()`: Registers the authenticated user as a new referrer (requires `auth == 'true'`). Generates a random referral code.
- `removecoockie()` (static): Clears the referral cookie.

---

## 6. `MadeLine.php`

**Models Referenced:**
- `App\Models\clash` (ads)
- `App\Models\buy` (purchases)
- `App\Models\robating` (Telegram bot rating/tracking)
- `App\Models\telgroup` (Telegram deal groups)

**Key Columns Accessed:**

| Model | Columns Read | Columns Written |
|-------|-------------|-----------------|
| `clash` | `id`, `noelogin`, `noelogin2`, `link3pubg2`, `link4pubg`, `account`, `price`, `moarefisode` | — |
| `buy` | `row_sell`, `numberical`, `ss`, `kindof`, `kindofprice`, `pricepay`, `account`, `id`, `moarefisode` | `debug_array`, `debug_response`, `ss` |
| `robating` | `text`, `messageId`, `cpu`, `ss` | `cpu`, `ss` |
| `telgroup` | `idgroup`, `coderow`, `ended`, `id` | `ended` |

**Relationships Navigated:** None (manual lookups).

**Business Logic Summary:**
- `getBeforeDealMessage()`: Builds the pre-deal Telegram group instructions (normal vs VIP) with account links (`noelogin`, `noelogin2`, `link3pubg2`, `link4pubg`) and security instructions.
- `UltimateFunction()`: **Core deal group creation.** Authenticates via secret token, normalizes phone numbers to +98 format, checks user status via `UserService`, calls the MadeLine microservice (`/api/beforeDeal`) to create a Telegram group with buyer/seller peers and instructions. Saves group info to `telgroup`. Stores debug data on the `buy` record.
- `After_Deal()`: **Deal completion/cancellation.** Fetches the active `buy` record, processes outcome:
  - *Success*: triggers referral commission, credits PubgSell admin margin for VIP deals, updates buy status to `yes`, sends success message to group.
  - *Cancel*: refunds buyer wallet or sends SMS bill, updates buy status to `mlgh`, notifies admin Telegram channel.
  - Updates `robating` bot status, calls MadeLine `/api/afterDeal` to post result and close group, marks `telgroup` as ended.
- `SendMessage()`: Sends a UC charge notification to a Telegram peer via the MadeLine microservice.
- `splitTelegramMessage()`: Utility to split long messages at Telegram's 4096-char limit.

**External Services:** MadeLine microservice (HTTP), `walletController`, `SmsService`, `TelegramNotifyService`, `UserService`, `AdminPanelController::logsAdmin()`.

---

### Cross-Controller Summary

| Controller | Tables/Models | Core Domain |
|------------|--------------|-------------|
| `postformController` | `clash`, `comment`, `users` (via relation) | Contact form + account search |
| `PricingController` | `users` | Pricing requests with payment gateway + wallet |
| `leaderboardController` | `clashes`, `buys`, `ucs`, `users` | Ranked leaderboards |
| `PushController` | `push_subscriptions`, `push_campaigns` | Web push notification management |
| `moarefController` | `moaref`, `moareflog`, `clash`, `buy`, `uc` | Referral/affiliate commission system |
| `MadeLine` | `clash`, `buy`, `robating`, `telgroup` | Telegram deal group automation |
