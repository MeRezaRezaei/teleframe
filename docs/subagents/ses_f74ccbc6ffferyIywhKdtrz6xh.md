# Subagent report `ses_f74ccbc6ffferyIywhKdtrz6xh`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`
- title: Analyze batch 2 controllers (@general subagent)
- started: 2026-09-10T12:03:07Z
- messages: 3
- tokens in/out/reasoning: 12246/1612/0

---

## Controller Analysis Summary

---

### 1. TournamentController

| Attribute | Details |
|-----------|---------|
| **Models** | `tourmanga`, `tornument`, `tournomentinstagramis` |
| **Key Columns** | `tourmanga`: `id`, `rowscoad`, `endscoad`, `price` |
| | `tornument`: `leader_id`, `leader_name`, `leader_phone`, `player_2`, `player_3`, `player_4`, `price`, `gateway`, `trackingCode`, `datetime` |
| | `tournomentinstagramis`: `numberphone`, `ss`, `code`, `key1`, `rowsend`, `timesend`, `codemosabeshe`, `id` |
| **Relationships** | None (flat queries only) |
| **Business Logic** | 1. **Tournament settings** - Reads `tourmanga::find(1)` for registration limits (`rowscoad >= endscoad` closes reg) and price |
| | 2. **Instagram contest flow** - Phone validation (Iranian `09...`), rate-limiting (20s cooldown), SMS verification code, 3-attempt lockout, sequential contest codes |
| | 3. **Team registration** - Stores 4-player team data in session, computes HMAC signature for session integrity, free vs paid tournament branching |
| | 4. **Payment callback** - Verifies HMAC session signature, creates `tornument` row on success, increments `rowscoad` counter |

---

### 2. HomeController

| Attribute | Details |
|-----------|---------|
| **Models** | `User`, `clash` |
| **Key Columns** | `User`: `id`, `ss`, `auth`, `birthDate`, `nationalCode`, `cardNumber`, `numauth`, `bankname`, `depositNumber`, `iban`, `cardstatus`, `name`, `family`, `statuscard`, `statusitem`, `ip`, `datatime`, `username` |
| | `clash`: `id`, `keyconvart`, `ss` |
| **Relationships** | None navigated (direct `Auth::user()` and `User::find()`) |
| **Business Logic** | 1. **Identity verification** - Luhn card validation, Iranian national code checksum, birth date formatting |
| | 2. **KYC flow** - Matches card→IBAN via external API (`CardToIban`), matches national→mobile (`MatchNationalWithMobile`), matches card→national (`MatchCardWithNational`) |
| | 3. **User update** - Writes bank info, auth status (`ss = 'wittaaed'`), IP, Jalali timestamp, increments `numauth` |
| | 4. **Sell edit** - Queries `clash` by `id` + `keyconvart` + `ss='no'` to gate listing edits |

---

### 3. BotController

| Attribute | Details |
|-----------|---------|
| **Models** | None (delegates to services) |
| **Key Columns** | None |
| **Relationships** | None |
| **Business Logic** | Pure Telegram webhook handler. All DB logic delegated to `BotSupportService`. Actions: `webhook` (receive updates), `setWebhook`, `removeWebhook`, `getWebhookInfo`. No direct model access. |

---

### 4. walletController

| Attribute | Details |
|-----------|---------|
| **Models** | `User`, `cachelog` |
| **Key Columns** | `User`: `username`, `password`, `auth`, `gifttoall`, `cache`, `darsad` |
| | `cachelog`: `username`, `pricepay`, `pricerest`, `description`, `noepay`, `status`, `refid`, `ip`, `datetime`, `tekrar` |
| **Relationships** | None (manual `User::where(['username' => ...])`) |
| **Business Logic** | 1. **Bulk gift** - Credits all authenticated users (`auth='true'`, `gifttoall='no'`, `cache>=0`) with 10,000 units |
| | 2. **Admin balance adjust** - Hardcoded admin auth tokens, increment/decrement `cache`, logs to `cachelog` |
| | 3. **Loyalty score** - Adjusts `darsad` ±1 with separate hardcoded admin token |
| | 4. **Transaction verification** - Delegates to `AdminFinancialService::verifyTransaction` |
| | 5. **Refund check** - `belongsToUser()` verifies `cachelog.refid` ownership; `refStatus()` returns transaction state |
| | 6. **Payment retry** - Toggles `tekrar` from `no`→`yes` on verified user-owned transactions |

---

### 5. cpuController

| Attribute | Details |
|-----------|---------|
| **Models** | None (pure delegation) |
| **Key Columns** | None |
| **Relationships** | None |
| **Business Logic** | Facade/proxy controller — every method delegates to another controller/service: `MediaController`, `SitemapController`, `UserLoginController`, `SmsBulkController`, `UserCardReloadService`, `ListingAdminService`, `OfferTranslationService`. No direct DB access. Acts as a legacy routing surface. |

---

### 6. PublicController

| Attribute | Details |
|-----------|---------|
| **Models** | None (fully delegated to `StorefrontService`) |
| **Key Columns** | None |
| **Relationships** | None |
| **Business Logic** | Thin route-handler layer. Delegates all rendering/querying to `StorefrontService`. Routes: landing page, 5 game categories (`Game` enum: Buy/Clan/Callof/Othergames/Warzone), channel page, sold items, listing detail, media serving, video analytics, backlinks, loyalty points. Static helpers: `getsortvalue()` for sort params, `convertAccountTypeToPersian()`. |
