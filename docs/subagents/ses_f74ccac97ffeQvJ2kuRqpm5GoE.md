# Subagent report `ses_f74ccac97ffeQvJ2kuRqpm5GoE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`
- title: Analyze batch 4 controllers (@general subagent)
- started: 2026-09-10T12:03:11Z
- messages: 3
- tokens in/out/reasoning: 9564/1726/0

---

## Controller Analysis

---

### 1. `loginsController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\User` |
| **Key Columns Read** | `username`, `typeuser`, `id` |
| **Key Columns Written (INSERT)** | `username`, `ip`, `timesend`, `key1`, `getgift`, `name`, `email`, `social_token`, `social_refresh_token`, `social_avatar`, `typeuser` |
| **Key Columns Written (UPDATE)** | `iplogin`, `timesend`, `name`, `email`, `social_token`, `social_refresh_token`, `social_avatar` |
| **Relationships** | None navigated |
| **Business Logic** | OAuth social login (Google, etc.) via Socialite. On callback: looks up user by `username` (social ID) + `typeuser`. If not found → creates new user with random `key1`, social profile data, IP, timestamp. If exists → updates IP, name, email, tokens, avatar. Then auto-logs in via `Auth::loginUsingId` and redirects to `/admin`. |

---

### 2. `mahdiController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\mahdi` |
| **Key Columns Read** | `id`, `data`, `time` |
| **Key Columns Written (INSERT)** | `data`, `time` |
| **Relationships** | None |
| **Business Logic** | Simple message/note storage. `send()` persists a `data`+`time` record. `get()` returns last 100 records as hand-built JSON (not using `->toJson()`). Uses `JalaliService` for Persian-date timezone formatting. Host-based timezone switching (Tehran vs London for pubgsell.com). |

---

### 3. `hamsterkeyController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\User`, `App\Models\hamsterkey\code`, `App\Models\hamsterkey\game`, `App\Models\hamsterkey\UserCode` |
| **Tables (DB::table)** | `codes` (raw query for dedup) |
| **Key Columns Read** | `code.code`, `code.status`, `code.game`, `code.id`, `game.name`, `game.status`, `game.image`, `user.coins`, `user.coins_spent`, `user.id`, `user.username`, `usercodes.game`, `usercodes.created_at` |
| **Key Columns Written** | `code.status` → `'used'` / `'deactive'`, `user.coins`, `user.coins_spent` |
| **Columns Created** | `usercodes.user_id`, `usercodes.game`, `usercodes.code`, `usercodes.created_at` |
| **Relationships** | `Auth::user()->codes()` (User → UserCode relationship) |
| **Business Logic** | Hamster key promo-code system. Constructs switch to `mysqluser_hamster_key` DB. `get_code()`: validates user has enough coins, fetches active codes for a game, marks them used, creates `UserCode` records, deducts coins + increments `coins_spent`. `deactivateDuplicateCodes()`: deduplicates active codes via raw SQL GROUP BY/HAVING. `showData()`: builds game dashboard with available code counts and user's today codes. Many methods delegate to `PromoService` and `ProxyPool` (login, code checking, proxy refresh, UUID generation, etc.). `increment_coins()`: bulk-increments all users' coins by 10. |

---

### 4. `LaravelPayeerCheckoutController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\payeerpay` |
| **Key Columns Written (INSERT)** | `m_orderid`, `m_operation_id`, `m_operation_ps`, `m_operation_date`, `m_operation_pay_date`, `m_shop`, `m_amount`, `m_curr`, `m_status`, `m_sign`, `m_desc`, `lang`, `ip`, `datefa` |
| **Relationships** | None |
| **Business Logic** | Dual payment gateway: **PayPal** and **Payeer**. PayPal flow: `handlePayment()` creates a PayPal order → redirects to PayPal approve URL → callbacks (`paymentSuccess`, `backpaypalsellport`, `backpaypalaport`) capture the order and verify COMPLETED status. Payeer flow: `index()` creates a Payeer checkout redirect with merchant/shop IDs (supports multi-site via `namesite` param). `payeerSuccess()` verifies Payeer SHA-256 signature, then saves full payment record to `payeerpay` table with IP and Jalali timestamp. Session stores price across callbacks. Supports buy/sell/aport route types with different success/cancel redirects. |

---

### 5. `MediaController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\clash` |
| **Key Columns Read** | `clash.id`, `clash.ss`, `clash.imgmap`, `clash.noe`, `clash.video` |
| **Key Columns Written** | `clash.ss` (set to `'yes'`), `clash.video` (set to `null`) |
| **Relationships** | None |
| **Business Logic** | Media asset management for "clash" content. `watrmarkchanger()`: finds images with `ss='no'`, applies watermark overlays (different sizes for `sellclasher` vs other types) using Intervention Image. `imagedel()`: bulk-marks rows as `ss=yes` or deletes orphaned images from `/ott/uploads/map/`. `delvideo()`: nullifies video references in DB and deletes files from `/ott/video/` for a range of IDs. `delImage()`: scans filesystem, cross-references against DB to find orphaned image files (tries multiple suffix stripping lengths), then deletes them. |

---

### 6. `payController`

| Attribute | Details |
|---|---|
| **Models** | `App\Models\payer` |
| **Key Columns Written (INSERT)** | `ip`, `price`, `noe`, `javaz`, `trackcode`, `refid` |
| **Relationships** | None |
| **Business Logic** | Iranian Saman bank payment gateway integration via `Larabookir\Gateway`. `connect()`: receives price + type + permission, initializes Saman gateway with callback URL, stores price/type/permission in cookies (30-day expiry), redirects to bank. `backpay()`: verifies payment with gateway, extracts tracking code + ref ID, saves payment record to `payer` table with IP. Returns JSON success/error. Uses JalaliService for timestamps with timezone switching per host. Handles `RetryException`, `PortNotFoundException`, `InvalidRequestException`, `NotFoundTransactionException`. |
