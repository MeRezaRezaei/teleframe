# Subagent report `ses_f74cca4f9ffeiZfXOm8zSUf6kx`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`
- title: Analyze batch 5 controllers (@general subagent)
- started: 2026-09-10T12:03:13Z
- messages: 3
- tokens in/out/reasoning: 13347/2163/0

---

Here is the structured analysis for all 6 controllers:

---

## 1. NotificationController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/NotificationController.php` |
| **Models** | `clash`, `buy`, `User` |
| **Services** | `AdminFinancialService`, `SmsService`, `ListingTelegramService`, `MadeLine`, `JalaliService` |
| **Key Columns** | `clash.id, numberical, pricereg, ss, video, account, comment`; `buy.row_sell, numberical, price, pricepay`; `User.username, name, family, cardNumber, darsad` |
| **Business Logic** | **9-branch notification dispatcher (`sendPMSell`)**: routes by `noevalsend` flag to Telegram posting (`rowbuytel`), SMS sends with 3 different templates (`rowaccount/online/video`), bill receipts via Madeline HTTP (`billsell/billbuy/billcopy_w`), wallet-credit on `billcopy_w` (calculates net price with 7% fee, truncates to nearest 1000, calls `AdminFinancialService::creditUser`), Madeline greeting message (`saveandsendhi`), YouTube upload (`sendyoutube`). **`pmBillToPay`**: builds an HTML bill message with card number + name/family, sends to user via Madeline PM + to a Telegram channel. **`triggerMadeline/recreateGroup`**: delegates to `MadeLine::UltimateFunction` for group creation. **`sendVideoReminderSMS`**: bulk-SMS loop over `clash` rows where `ss=no` and `video=null`. |

---

## 2. CourseUcController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/CourseUcController.php` |
| **Models** | `information_setting`, `clash`, `uc`, `User` |
| **Services** | `AdminFinancialService`, `ListingTelegramService`, `SmsService`, `MadeLine` |
| **Key Columns** | `information_setting.id` + dynamic column (`noepost`); `uc.id, key1, charge, ss, username, ucrow, nameacc, idacc, priceend`; `clash.id`; `User.username` |
| **Business Logic** | **`changeCoursesUC`**: generic column update on `information_setting` by id. **`changeAdminEditUC`**: same cell update + Telegram listing refresh + audit log. **`updateUCStatus`**: UC charge state machine with two modes — `noauth` (set `ss=yes` for a specific order) and `senduc` (process charge result). On `success`: sets `charge=yes`, sends success SMS (template 70128). On `reject`: sets `charge=no`, sends rejection SMS (template 70127), refunds user via `AdminFinancialService::creditUser`. Logs every state change. Optionally sends a Persian Madeline message with UC account details. |

---

## 3. AuthController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/AuthController.php` |
| **Models** | `User`, `adminlog`, `clash`, `buy`, `cms` |
| **Services** | `JalaliService`, `LegacyInputService` |
| **Key Columns** | `User.username, password, name, email, ip, timesend, key1, heart`; `adminlog.username, user, ip, rowagahi, rowprocess, cputext, cpuprocess, datetime, key1, key2, key3`; `clash.numberical, id`; `buy.numberical`; `cms.username, password, key1, key2, key3` |
| **Business Logic** | **`logsAdmin`** (static): centralized audit logger — writes to `adminlog` with Jalali timestamp, dual legacy+QS columns, CMS cookie fallback for username. **`loginCMS`**: authenticates CMS admin by plaintext username+password match on `cms` table, sets 3 cookies (key1/2/3), redirects to obfuscated dashboard path. **`heartUserEhraz`**: decrements `heart` column on `User` (heartbeat/verification check). **`changeUsername`**: atomically renames a user across both `clash` and `buy` tables by `numberical`. **`forgetMe`**: password reset via `clash` row match (numberical + id), then `User::update password`. **`getLoginLink`**: returns a login-key URL containing username+id+password hash (leak quirk preserved). **`autoRegisterUser`**: auto-creates a `User` row with random code password + generated key1 if not found. **`forceResetPassword`**: admin-forces a user password hash update. |

---

## 4. DiscountController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/DiscountController.php` |
| **Models** | `ry_acc` |
| **Services** | `LegacyInputService` |
| **Key Columns** | `ry_acc.id, pwd, time, timeend, account, darsad, agahi, ss` |
| **Business Logic** | **`manageDiscountCode`**: two branches — **delete**: removes `ry_acc` by id and logs. **create**: builds a new discount code with random or user-supplied password (`pwd`), sets time range from `coderow`, target account from `radiocode`, percentage off from `offrow`, hardcodes `agahi=buy` and `ss=buy`, saves, and logs creation with code+discount%+target. |

---

## 5. UserVerificationController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/UserVerificationController.php` |
| **Models** | `User`, `clash` (via Eloquent + `DB::table` dynamic) |
| **Services** | `LegacyInputService`, `ListingService`, `ListingTelegramService`, `ListingController`, `authuserController` (instantiated inline) |
| **Key Columns** | `User.auth, hidden, ss, authcomment, id, cardNumber, nationalCode, birthDate, bankname, depositNumber, name, family, iban, cardstatus, statusitem, statuscard, username`; `clash.id` (generic field update via `noepost`); dynamic `DB::table($tablename)` columns |
| **Business Logic** | **`verifyRowCMS`**: bulk-rejects all users with `auth=false, hidden=false, ss=wittaaed` (sets `ss=reject` with rejection comment). Otherwise, does a **raw `DB::table` update** on any table by id (SQL-injection risk via `$reg->tablename`). **`changeAdminEdit`**: generic field editor — for `clash` table loads with relationship, updates field, optionally deletes Telegram message (when value=`del`), clears listing cache, re-posts to Telegram. For other tables falls back to raw `DB::table` update. **`manageUserVerification`**: KYC verification engine — `reloadall` batch-reloads all pending users through `authuserController::MatchCardWithNational` (card-to-national-code matching). Single-user reload has two sub-modes: `true` reload (card info lookup via `GetCardInfo`, populates bank name/deposit/owner name) and `false` reload (full IBAN conversion via `CardToIban`, card-to-national match, national-to-mobile match). Updates `statusitem`, `statuscard`, `bankname`, `depositNumber`, `name`, `family`, `iban`, `cardstatus` on `User`. |

---

## 6. ReceiptController

| Attribute | Details |
|---|---|
| **File** | `app/Http/Controllers/Admin/ReceiptController.php` |
| **Models** | `receipt`, `User` |
| **Services** | `AdminFinancialService`, `JalaliService`, `LegacyInputService` |
| **Key Columns** | `receipt.id, key1, datetimefa, price, ss, username, admin`; `User.username` |
| **Business Logic** | **`manageReceipt`**: two branches — **create receipt**: builds a new `receipt` row with a 50-char random key, Jalali timestamp, sanitized price, `ss=waiting`, saves. **approve receipt** (`noecpu=charge`): finds receipt by id, updates `ss=yes` with username and admin name, logs approval, then credits the user's wallet via `AdminFinancialService::creditUser` with the receipt price and description "Card to Card". |
