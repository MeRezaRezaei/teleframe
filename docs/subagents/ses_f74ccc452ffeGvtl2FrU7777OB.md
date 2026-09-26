# Subagent report `ses_f74ccc452ffeGvtl2FrU7777OB`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`
- title: Analyze batch 1 controllers (@general subagent)
- started: 2026-09-10T12:03:05Z
- messages: 3
- tokens in/out/reasoning: 19092/1902/0

---

## Controller Analysis

---

### 1. AdminPanelController (`AdminPanelController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | None directly — delegates entirely to sub-controllers |
| **Key Columns** | None |
| **Relationships** | None |
| **Business Logic** | **Pure dispatcher/facade.** 20+ methods each delegate 1:1 to `Admin\AuthController`, `Admin\UserVerificationController`, `Admin\ReceiptController`, `Admin\DiscountController`, `Admin\NotificationController`, `Admin\CourseUcController`. Two static methods (`logsAdmin`, `pmBillToPay`) exist for frozen callers. Contains zero business logic itself. |

---

### 2. ListingController (`ListingController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | `clash` (primary), `User` (via Auth) |
| **Key Columns Read** | `clash.id`, `clash.keyconvart`, `clash.user` (relationship), `clash.imgmap`, `clash.ss`, `clash.account`, `clash.numberical`, `clash.priceend`, `clash.attr`, `clash.rowsendtel`, `clash.price`, `clash.pricereg`, `clash.presoff`, `clash.messageId`, `clash.messageIden`, `clash.refidwallet`, `clash.video`, `clash.ip`; `user.username`, `user.auth`, `user.email` |
| **Key Columns Written** | `clash.imgmap`, `clash.ss`, `clash.price`, `clash.pricereg`, `clash.presoff`, `clash.video`, `clash.rowsendtel` (increment); full `clash->delete()` |
| **Relationships** | `clash->user` (eager-loads `username, auth`) |
| **Business Logic** | **Sell listing lifecycle:** (1) Create listing via `ListingService`, (2) redirect to payment (wallet/Bahamta/Saman gateway), (3) HMAC-signed session for payment verification, (4) `finalizeWithImages` — upload images, update status, post to Telegram channel, send SMS verification, register wallet row, (5) AJAX mutation handler — delete listing (charges wallet, deletes TG message), promote to Telegram (rate-limited), inline field update with blacklisted columns, (6) video upload, (7) `payback` — verify payment callback with HMAC integrity check. |

---

### 3. OrderController (`OrderController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | `clash` (via `find`), `User` (via Auth/financialService) |
| **Key Columns Read** | `clash.id` (lookup key); user-related columns delegated to services |
| **Key Columns Written** | None directly — delegated to `OrderService::fulfillOrder()` |
| **Relationships** | `clash` looked up by primary key only |
| **Business Logic** | **Account purchase flow:** (1) `paybuy` — finds listing by ID, resolves buyer username (auto-registers guests), calculates discounted price via `OrderService`, computes HMAC owner key, stores payment session, initiates payment gateway, (2) `paybuyback` — verifies callback via `AdminFinancialService`, finds account again, calls `OrderService::fulfillOrder()` to create order record, clears session. Clean separation — all wallet/financial logic lives in injected services. |

---

### 4. UCController (`UCController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | `uc` (primary), `User` (via Auth) |
| **Key Columns Read** | `User.cache` (wallet balance), `User.username`, `User.auth`, `uc.RefNum` (duplicate check) |
| **Key Columns Written** | New `uc` row: `ip`, `datefa`, `key1`, `username`, `idacc`, `nameacc`, `ucrow`, `pricepay`, `numbercard`, `noecharge`, `priceend`, `charge`, `new`, `RefNum` |
| **Relationships** | None navigated |
| **Business Logic** | **UC (in-game currency) purchase flow:** (1) `ucbuy` — validates buyer, calculates UC package order, enforces daily limit (2x 60-UC packs/day), handles wallet deduction (full/partial/split with gateway), computes HMAC signature, routes to Bahamta or Saman gateway, (2) `ucbuyback` — verifies HMAC session integrity, processes wallet-only or gateway+wallet payment, checks `uc.RefNum` for duplicate transactions, creates `uc` record with Jalali date, updates daily limit counter, sends Telegram notification. Special-cased account `5274493449` gets `charge='no'`. |

---

### 5. CourseController (`CourseController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | `course`, `User`, `courses_buy` |
| **Key Columns Read** | `course.ss`, `User.username`, `User.cache`, `User.courses_security`, `User.courses_youtube`, `courses_buy.RefNum` (duplicate check) |
| **Key Columns Written** | New `courses_buy` row (via `CourseService::fulfillCourseOrder`) |
| **Relationships** | None navigated |
| **Business Logic** | **Course purchase flow (2 variants: security/youtube):** (1) `index`/`youtube` — list active courses (`ss='no'`), increment view counters, (2) `processPurchase` — checks if user already bought course (`courses_security`/`courses_youtube` = 'yes'), handles wallet split (full/partial/gateway), HMAC-signed session, routes to Bahamta or Saman, (3) `processCallback` — HMAC session verification, wallet or gateway verification, duplicate `RefNum` check on `courses_buy`, fulfills order via service, Telegram admin notification, (4) `getMedia` — streams course files from `/opt/courses/`. |

---

### 6. PaymentController (`PaymentController.php`)

| Attribute | Detail |
|---|---|
| **Models Referenced** | None directly |
| **Key Columns** | None |
| **Relationships** | None |
| **Business Logic** | **Thin legacy gateway proxy.** `payA` — accepts price, routes to Bahamta or Saman gateway, stores `pgsl_LinkAPrice` in session. `callbackA` — delegates entirely to `AdminFinancialService::handleGatewayACallback()`. Only 49 lines total. |

---

### Cross-Cutting Patterns

- **Payment gateways**: All controllers use Bahamta + Saman Bank, routed via `var_infor['portaway']`
- **HMAC session integrity**: Listing, UC, and Course controllers all use `hash_hmac('sha256', ...)` signed session data to prevent tampering between payment initiation and callback
- **Wallet system**: `walletController::cpu()` (debit) and `walletController::kasr()` (settle) used across UC and Course for split payments
- **Admin notifications**: Telegram bot messages sent after successful orders/UC purchases
- **Deduplication**: `uc.RefNum` and `courses_buy.RefNum` checked before creating records to prevent double-spend
- **Owner key pattern**: `UID:<id>` for authenticated users, `GUEST:<hmac>` for guests — used in session signatures
