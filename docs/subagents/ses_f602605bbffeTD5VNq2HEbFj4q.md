# Subagent report `ses_f602605bbffeTD5VNq2HEbFj4q`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Read admin controllers (@general subagent)
- started: 2026-09-14T12:17:37Z
- messages: 6
- tokens in/out/reasoning: 23132/4441/0

---

Here is the full detailed summary of all six admin controllers.

---

## 1. `AuthController.php` — Admin Authentication & User Management

**File:** `app/Http/Controllers/Admin/AuthController.php` (209 lines)

### Authorization / Guard
All admin Form Requests extend `AdminRequest`, which delegates to `AdminPanelPolicy::authorize()` — **always returns `true`**. The admin panel is gated only by obfuscated URLs + `pubgdomin` middleware (Host header check), not by real auth/session checks.

### Methods

#### `logsAdmin($rowagahi, $cputext, $key1, $key2, $key3)` — Static Audit Logger
- Resolves the admin identity from `Auth::user()->username`, falling back to CMS cookie-based lookup (`$_COOKIE['key1']` → `cms` model).
- Creates `AdminLog` row with: `user_id` (resolved via P3User username lookup), `ip`, `rowprocess` (action description), `cpuprocess` (detail text), `note` (JSON-encoded legacy `key1/key2/key3`).
- Called by virtually every other admin action across the codebase.

#### `loginCMS(LoginCMSRequest)` — CMS Panel Login
- **Validation:** `username`, `password`, `redirect_to` — all `sometimes` (no required constraint).
- Matches `cms` model by raw `username + password` (no hashing).
- On success: sets 3 cookies (`key1`, `key2`, `key3`) for 30 days on `/`, redirects to obfuscated dashboard path (`CMS_DASHBOARD_PATH` env, defaults to a 60-char hash path). Falls back to `/admin` if the dashboard file doesn't exist.
- On failure: redirects back with validation error.

#### `heartUserEhraz(Request)` — User Heartbeat/Verification
- Decrements the `heart` counter on a `User` row. Used for session liveness/verification tracking.

#### `changeUsername(Request)` — Bulk Username Rename
- Updates `numberical` (phone/username field) on both `clash` (listings) and `buy` (purchases) tables from old → new.
- Logs the change. No validation beyond `isset` checks.

#### `forgetMe(Request)` — Password Reset via Row Match
- Finds a `clash` row by `numberical` (username) + `id` (row id from form).
- If no match: redirects to `login?error2=nomach`.
- If match: updates `P3User.password` with `Hash::make($reg->password)` → redirects `login?mach=ok`.
- Accepts both `id` and `row` input keys (legacy compat).

#### `getLoginLink(Request)` — Generate Magic Login URL
- Takes `getlinklogin` (username), looks up `P3User`.
- Returns a full URL: `https://pubg-sell.ir/loginkey?username=...&id=...&password=...` — **leaks the hashed password** in the URL (legacy quirk preserved).
- Returns `'NULL'` if user not found.

#### `autoRegisterUser($numbersub)` — Auto-Create User by Phone
- Looks up `P3User` by `username = $numbersub`.
- If not found: creates one with `password = Hash::make(randcode(0,6))`, `name = $numbersub`, `email = $numbersub@auto.local`.
- Always returns `'ok'` regardless of whether user already existed.

#### `ifreamUserCMS()` — CMS Online Users View
- Simply renders `cms.onlineuser` Blade view.

#### `forceResetPassword(ForceResetPasswordRequest)` — Admin Force Password Reset
- **Validation:** `sendacctg` (target username), `pwsdaf` (new password) — both `sometimes`.
- Converts the username via `LegacyInputService::convertToInit()`, then updates `P3User.password`.
- Logs the action.

---

## 2. `ReceiptController.php` — Card-to-Card Receipt/Deposit Management

**File:** `app/Http/Controllers/Admin/ReceiptController.php` (67 lines)

### Business Logic

#### `manageReceipt(ManageReceiptRequest)` — Dual-Action Endpoint
**Branch 1: Create Receipt** (when `receiptprice` is set)
- Generates a 50-char random `key1` token.
- Records Jalali datetime (`JalaliService::jdate`).
- Stores `price` (converted via `LegacyInputService::convertToInit()`), sets `ss = 'waiting'`.
- This is a manual Card-to-Card deposit request created by admin on behalf of a user.

**Branch 2: Approve Receipt / Credit Wallet** (when `noecpu == 'charge'`)
- Finds receipt by `valuege` (receipt ID).
- Updates: `username` = target user, `ss = 'yes'` (approved), `admin` = current admin name.
- **Credits the user's wallet** via `AdminFinancialService::creditUser(user, price, 'کارت به کارت')`.
- Logs the approval with amount.

**Status transitions for receipts:**
- `ss: 'waiting'` → `ss: 'yes'` (approved + credited)

**Validation:** All fields `sometimes` — no required constraints, semantic logic is `isset`-guarded inline.

---

## 3. `CourseUcController.php` — UC Pricing & Charge State Machine

**File:** `app/Http/Controllers/Admin/CourseUcController.php` (128 lines)

### Methods

#### `changeCoursesUC(ChangeAdminEditRequest)` — Generic Setting Update
- `InformationSetting::updateOrCreate()` by `setting_key + section` → `value`.
- Used for updating any cell in the information_setting table (UC course parameters).

#### `changeAdminEditUC(ChangeAdminEditRequest)` — UC Price Cell Update
- Same `InformationSetting::updateOrCreate()` as above.
- Additionally: finds the `clash` row by `namepost` (listing ID), then **refreshes the Telegram listing** via `ListingTelegramService::post()`.
- Logs "Change Price UC" with the new value.

#### `updateUCStatus(UpdateUCStatusRequest)` — UC Charge State Machine

**Requires:** `noe`, `key1`, `idrow` all present.

**State machine guard:** Only processes rows where `charge = 'unknown'` (prevents double-processing).

**Branch `noauth`** (unauthorized check):
- If `status == 'yes'`: sets `ss = 'yes'` on the UC order.

**Branch `senduc`** (the main charge flow):
- Finds UC order matching `id + key1 + charge=unknown`. Returns Persian error if not found or already processed.

| Admin Action | `charge` New Value | Side Effects |
|---|---|---|
| `status == 'success'` | `'yes'` | SMS to user (template 70128), logs "Charge Success UC To" |
| `status == 'reject'` | `'no'` | SMS to user (template 70127), **refunds** `priceend` to user wallet, logs "Reject Charge UC For" |

**Refund logic on reject:**
- `AdminFinancialService::creditUser(user, priceend, 'برگشتی سفارش یوسی با شماره: {id}')`.
- Only credits if user found (silent no-op otherwise — legacy behavior).

**Telegram integration:** If `var_infor.noechargeuc == 'persian'`, sends a MadeLine message with UC account details.

**Validation:** All fields `sometimes`.

---

## 4. `NotificationController.php` — Multi-Channel Notifications

**File:** `app/Http/Controllers/Admin/NotificationController.php` (263 lines)

### Constants
`NOEVALSEND_BRANCHES` documents the 9 notification channel values (8 unique branches, `billsell` and `billbuy` share one).

### Methods

#### `triggerMadeline(Request)` — **FROZEN** Madeline Group Action
- **Byte-identical to fixture file** — cannot be modified.
- Only accepts `noevalsend == 'creategroup'`: calls `MadeLine::UltimateFunction()` with buyer/seller numbers + listing ID + auth token.
- Returns `'Invalid action'` for anything else.

#### `recreateGroup(Request)` — Recreate Madeline Group
- Same as `triggerMadeline` but adds `kindof` parameter.

#### `sendVideoReminderSMS($num1, $num2)` — Bulk Video Reminder
- Queries `clash` rows between `$num1..$num2` where `ss = 'no'` and `video IS NULL`.
- Sends SMS template `38229` to each via `SmsService::sendVerificationCode()`.
- Returns count of SMS sent.

#### `sendPMSell(SendPMSellRequest)` — 8-Branch Notification Dispatcher

| Branch | Action | Channel |
|---|---|---|
| `rowbuytel` | Refresh Telegram listing | `ListingTelegramService::post()` |
| `rowaccount` | Send PM to seller | SMS template `38118` |
| `rowaccountonline` | Send online notification | SMS template `40212` |
| `rowaccountvideo` | Send video notification | SMS template `38229` |
| `billsell` / `billbuy` | Send bill receipt | → `pmBillToPay()` |
| `billcopy_w` | **Credit seller wallet** (payout) | Direct wallet credit |
| `saveandsendhi` | Send Telegram "Hi" message | MadeLine HTTP API |
| `sendyoutube` | Upload video to YouTube | `Dawson\Youtube` facade |

**`billcopy_w` (seller payout) pricing logic:**
- Starts with `pricereg` (listing price).
- If `var_infor.feeselleroff == 'yes'`: fee = 0%. Otherwise: fee = 7%.
- `price = pricereg - (pricereg × fee% / 100)`
- **000-quirk:** Truncates last 3 digits, appends `'000'` (rounds down to nearest 1000).
- Credits via `AdminFinancialService::creditUser(user, price, 'بابت فروشنده آگهی {id}')`.

#### `pmBillToPay($noe, $id, $numberphone)` — Static Bill Receipt Message
- **3 sub-branches:** `billsell`, `billbuy`, `wallettobill`.
- `billsell`: Gets `pricereg` from clash, applies same fee formula (uses `user.darsad` if set, else 7%), same 000-quirk. Sends message with card number + name + family + amount to the seller via MadeLine API + to a Telegram channel (`@wintothegod`).
- `billbuy`: Gets `pricepay` from `buy` row, sends to buyer via different channel (`@greegrv4esg...`).
- `wallettobill`: Sends wallet deduction receipt.
- Messages include a 24-hour payment promise in Persian.
- If `feeselleroff == 'yes'`: appends "کارمزد کسر نمی شود" (no commission deducted).

---

## 5. `UserVerificationController.php` — CMS Row Verification & KYC

**File:** `app/Http/Controllers/Admin/UserVerificationController.php` (192 lines)

### Methods

#### `verifyRowCMS(Request)` — Generic Row Status Change
**Branch 1: Bulk KYC Reject** (when `authrecetall == true`)
- Updates **all** users with `auth=false, hidden=false, ss=wittaaed` → sets `ss='reject'`, `authcomment="اطلاعات هویتی باید به نام یک شخص باشد"`.
- Bulk rejection of pending verifications that aren't from a real person.

**Branch 2: Generic Status Change** (when `tablename + namepost + valudeg`)
- Raw `DB::table($tablename)->where('id', $namepost)->update(['ss' => $valudeg'])`.
- **SQL injection risk surface** — table name comes from client, though admin-only.
- Logs the change.

#### `changeAdminEdit(ChangeAdminEditRequest)` — Admin Column Edit
- **Default table:** `clash` (listings).
- Updates the specified field via `LegacyInputService::convertToInit()`.
- If new value is `'del'`: calls `ListingController::deleteTelegramMessage()` to remove from Telegram.
- Always clears listing cache and refreshes the Telegram listing.
- For non-clash tables: generic `DB::table()->update()`.
- Logs the change.

#### `manageUserVerification(ManageUserVerificationRequest)` — KYC Reload

**Branch 1: Bulk Reload** (`reloadall == 'yes'`)
- Iterates users where `statusitem=unknown, statuscard=1`.
- For each user: calls `authuserController::MatchCardWithNational(cardNumber, nationalCode, birthDate)`.
- Sets `statusitem` to `1` (matched), `0` (not matched), or `'unknown'`.
- Returns count of rows processed + successes.

**Branch 2: Single User Reload** (`valuege + valuegetable + noereload`)
- `noereload == 'true'`: Calls `GetCardInfo(cardNumber)` → populates `bankname`, `depositNumber`, `name`.
- `noereload == 'false'`: Full KYC pipeline:
  1. `CardToIban()` → populates `bankname`, `depositNumber`, `iban`, `cardstatus`, `name`, `family`.
  2. `MatchCardWithNational()` → sets `statusitem` (1/0/unknown).
  3. `MatchNationalWithMobile()` → sets `statuscard` (1/0/unknown).
- All three API calls are try/caught independently — partial failures are tolerated.

**KYC status fields:**
- `statusitem`: Card ↔ National ID match (`1`=match, `0`=mismatch, `unknown`)
- `statuscard`: National ID ↔ Mobile match (`1`=match, `0`=mismatch, `unknown`)

---

## 6. `DiscountController.php` — Discount Code CRUD

**File:** `app/Http/Controllers/Admin/DiscountController.php` (41 lines)

### `manageDiscountCode(ManageDiscountCodeRequest)`

**Branch 1: Delete** (`removecode` set)
- `ry_acc::where('id', $removecode)->delete()`.
- Logs deletion.

**Branch 2: Create**
- `pwd` = user-provided code or random 4-5 char code.
- `time` + `timeend` = `coderow` (target listing/account).
- `account` = `radiocode` (target user/account type).
- `darsad` = `offrow` (discount percentage).
- `agahi = 'buy'`, `ss = 'buy'` (defaults).
- Logs creation with code, percentage, and target.

**Validation:** All fields `sometimes` — no constraints.

---

## Cross-Cutting Summary

### Financial Flow Summary
All wallet operations route through `AdminFinancialService` → `WalletService` (P3 clean schema):
- **`creditUser()`**: Resolves legacy user → P3 user (auto-creates if needed), writes wallet credit, returns reference `wlt_{random20}_{timestamp}`.
- **`debitUser()`**: Same bridge pattern, wallet debit.
- **Fee formula (seller payout):** `price = pricereg - (pricereg × darsad% / 100)`, then 000-quirk truncation.
- **UC refund on reject:** Full `priceend` credited back to buyer.

### Authorization
**All admin routes have zero auth.** `AdminPanelPolicy::authorize()` always returns `true`. Security relies on obfuscated URLs + Host header middleware only. All Form Request rules are `sometimes` (field-shape only, never reject).

### Status Transitions
| Domain | State Flow |
|---|---|
| Receipts | `waiting` → `yes` (approved, wallet credited) |
| UC Orders | `charge: unknown` → `yes` (success) or `no` (reject + refund) |
| Listings | `ss` field can be any string via `verifyRowCMS` or `changeAdminEdit` |
| KYC | `statusitem`: `unknown` → `1`/`0`; `statuscard`: `unknown` → `1`/`0` |
| Bulk KYC | `ss=wittaaed` → `ss=reject` (all pending non-person verifications) |
