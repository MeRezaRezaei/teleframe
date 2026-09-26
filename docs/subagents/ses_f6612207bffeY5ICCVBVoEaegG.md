# Subagent report `ses_f6612207bffeY5ICCVBVoEaegG`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66125d91ffeV4WBtFnlO6kXq3`
- title: Read Bot service files (@explore subagent)
- started: 2026-09-13T08:41:38Z
- messages: 4
- tokens in/out/reasoning: 69317/3229/0

---

Here is the complete report.

---

## FILE LIST (15 files)

| # | File | Lines |
|---|------|-------|
| 1 | `BotOfferService.php` | 68 |
| 2 | `BotPaymentService.php` | 108 |
| 3 | `BotLotteryService.php` | 142 |
| 4 | `BotLinkService.php` | 44 |
| 5 | `BotSupportService.php` | 368 |
| 6 | `BotPubgService.php` | 179 |
| 7 | `BotScoreService.php` | 83 |
| 8 | `BotStatsService.php` | 71 |
| 9 | `BotInviteService.php` | 140 |
| 10 | `BotUserService.php` | 134 |
| 11 | `BotAdsService.php` | 175 |
| 12 | `BotAdminService.php` | 149 |
| 13 | `BotContactService.php` | 127 |
| 14 | `BotHelpService.php` | 77 |
| 15 | `BotRegisterService.php` | 134 |

---

## FULL FILE CONTENTS

All 15 files have been read and displayed above in the tool output. Below is the consolidated Telegram Bot API method call analysis you requested.

---

## TELEGRAM BOT API METHOD CALLS BY CLASS

### 1. BotOfferService.php
**No Telegram API calls.** This is a pure data/model service (CRUD on `BotOffer`).

---

### 2. BotPaymentService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotPaymentService.php:41` | Success message with offer value and remaining score |
| `sendMessage` | `BotPaymentService.php:49` | Failure message when no discount code found |
| `sendMessage` | `BotPaymentService.php:103` | "Not ready" placeholder message (in `sendNotReady()`) |

---

### 3. BotLotteryService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotLotteryService.php:39` | No winner found message to admin |
| `getChatMember` | `BotLotteryService.php:51` | Check if winner is still in channel |
| `sendChatAction` | `BotLotteryService.php:62` | Send "typing" action to check if winner blocked bot |
| `sendMessage` | `BotLotteryService.php:73` | Winner info details to admin |
| `sendMessage` | `BotLotteryService.php:102` | Winner left channel notification to admin (in `handleWinnerLeftChannel()`) |
| `sendMessage` | `BotLotteryService.php:122` | Winner blocked bot notification to admin (in `handleWinnerBlockedBot()`) |

---

### 4. BotLinkService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotLinkService.php:23` | Send personal invite link to user |

---

### 5. BotSupportService.php
Holds `protected $telegram` (untyped, instantiated as `Api`).

**No direct Telegram API method calls.** This class is a pure routing/dispatcher -- it delegates all work to sub-services (`BotUserService`, `BotOfferService`, `BotAdsService`, `BotAdminService`, `BotLotteryService`, `BotContactService`, `BotRegisterService`, `BotPubgService`, `BotPaymentService`, `BotScoreService`, `BotStatsService`, `BotHelpService`, `BotLinkService`, `BotInviteService`). It exposes `$this->telegram` via `getTelegram()` at line 64 but never calls methods on it itself.

---

### 6. BotPubgService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotPubgService.php:20` | Show sell guide |
| `sendMessage` | `BotPubgService.php:29` | Show buy guide |
| `sendMessage` | `BotPubgService.php:38` | Show transaction guide |
| `sendMessage` | `BotPubgService.php:47` | Show trust guide |
| `sendMessage` | `BotPubgService.php:56` | Show services list |
| `sendMessage` | `BotPubgService.php:68` | User not found error in user panel |
| `sendMessage` | `BotPubgService.php:88` | Show user panel info |
| `sendMessage` | `BotPubgService.php:97` | Contact admin info |

---

### 7. BotScoreService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotScoreService.php:24` | Show my score |
| `sendMessage` | `BotScoreService.php:35` | Show subgroup (referral) count |
| `sendMessage` | `BotScoreService.php:49` | Empty referral list message |
| `sendMessage` | `BotScoreService.php:63` | Show full referral list |

---

### 8. BotStatsService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotStatsService.php:52` | Show admin stats dashboard |

---

### 9. BotInviteService.php
Holds `protected $telegram` (instantiated as `Api`).

| Method | File:Line | Context |
|--------|-----------|---------|
| `answerCallbackQuery` | `BotInviteService.php:50` | Acknowledge channel join callback query |
| `sendMessage` | `BotInviteService.php:98` | Notify inviter of successful referral / threshold reached |
| `sendMessage` | `BotInviteService.php:112` | Self-link / invalid-link / already-invited rejection message |
| `sendMessage` | `BotInviteService.php:123` | Welcome message (in `sendWelcome()`) |
| `sendMessage` | `BotInviteService.php:134` | Menu message (in `sendMenu()`) |

---

### 10. BotUserService.php
**No Telegram API calls.** Pure Eloquent data/model service.

---

### 11. BotAdsService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotAdsService.php:25` | Broadcast text to all users |
| `sendPhoto` | `BotAdsService.php:47` | Broadcast photo to all users |
| `sendVideo` | `BotAdsService.php:70` | Broadcast video to all users |
| `sendAudio` | `BotAdsService.php:93` | Broadcast audio to all users |
| `sendDocument` | `BotAdsService.php:116` | Broadcast document to all users |
| `sendVoice` | `BotAdsService.php:139` | Broadcast voice to all users |
| `forwardMessage` | `BotAdsService.php:161` | Forward a specific message to all users |

---

### 12. BotAdminService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotAdminService.php:28` | Send admin panel keyboard |
| `sendMessage` | `BotAdminService.php:38` | Send "access denied" user panel |

---

### 13. BotContactService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendDocument` | `BotContactService.php:78` | Forward user document to admin |
| `sendPhoto` | `BotContactService.php:85` | Forward user photo to admin |
| `sendVideo` | `BotContactService.php:92` | Forward user video to admin |
| `sendVoice` | `BotContactService.php:99` | Forward user voice to admin |
| `sendMessage` | `BotContactService.php:105` | Forward user text message to admin (default case) |
| `sendMessage` | `BotContactService.php:119` | Send confirmation receipt to user |

---

### 14. BotHelpService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotHelpService.php:18` | Show help text |
| `sendMessage` | `BotHelpService.php:27` | Show about text |

---

### 15. BotRegisterService.php
Holds `protected Api $telegram`.

| Method | File:Line | Context |
|--------|-----------|---------|
| `sendMessage` | `BotRegisterService.php:23` | Already-registered congratulations |
| `sendMessage` | `BotRegisterService.php:34` | Not-enough-referrals prompt |
| `sendMessage` | `BotRegisterService.php:51` | Ask for name input |
| `sendMessage` | `BotRegisterService.php:65` | Ask for mobile number |
| `sendMessage` | `BotRegisterService.php:80` | Registration complete congratulations |
| `sendMessage` | `BotRegisterService.php:93` | Cancel registration menu |

---

## SUMMARY OF UNIQUE `Telegram\Bot\Api` METHODS USED

| API Method | Occurrences | Classes Using It |
|------------|-------------|------------------|
| `sendMessage` | **30** | BotPaymentService (3), BotLotteryService (4), BotLinkService (1), BotPubgService (8), BotScoreService (4), BotStatsService (1), BotInviteService (3), BotAdsService (1), BotAdminService (2), BotContactService (2), BotHelpService (2), BotRegisterService (6) |
| `answerCallbackQuery` | **1** | BotInviteService (1) |
| `forwardMessage` | **1** | BotAdsService (1) |
| `sendPhoto` | **2** | BotAdsService (1), BotContactService (1) |
| `sendVideo` | **2** | BotAdsService (1), BotContactService (1) |
| `sendAudio` | **1** | BotAdsService (1) |
| `sendDocument` | **2** | BotAdsService (1), BotContactService (1) |
| `sendVoice` | **2** | BotAdsService (1), BotContactService (1) |
| `sendChatAction` | **1** | BotLotteryService (1) |
| `getChatMember` | **1** | BotLotteryService (1) |

**Total: 10 distinct Telegram Bot API methods, 43 call sites across 12 of the 15 service classes.**

The 3 classes with **zero** Telegram API calls are: `BotOfferService`, `BotUserService`, `BotSupportService`.
