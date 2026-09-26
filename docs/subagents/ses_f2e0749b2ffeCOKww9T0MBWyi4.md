# Subagent report `ses_f2e0749b2ffeCOKww9T0MBWyi4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0836ecffeSUC1pBaiOLNVRf`
- title: Analyze Services diff legacy vs main (@general subagent)
- started: 2026-09-24T05:52:12Z
- messages: 18
- tokens in/out/reasoning: 24501/12338/0

---

## 1. Counts
Legacy `app/Services` classes: **74** (`find`); Main `app/Services`: **129**. Legacy also has 14 top-level app-root PHP glue files absent in M (`createinput.php`, `sbpayment.php`, `sbpayment2.php`, `sbpayment_sep.php`, `sendsms.php`, `sms.php`, `sms2.php`, `proxy.php`, `nusoap_client.php`, `jdf.php`, `extractor.php`, `Number_TId.php`, `shetabit_visit.php`, `unzip.php`). M absorbed these into `JalaliService`/`SmsService`/`ProxyPool`/`PaymentService`/`DepositService`/`Clean\SbPayment` (grep-verified).

## MISSING
| Legacy path:line | What it does | Main status |
|---|---|---|
| `L/Services/Ai/TgAlbum.php:69` (`collectMedia`) / `:540 put` | Rich media-album posts (photos+video, file-id reuse, thumbs) to fa/en/VIP channels, on behalf of `createinput.php:850` & `AdApply.php:216-230` | **No counterpart** — M has no `sendMediaGroup`/`inputMedia`/`KIND_ALBUM`/`nx_tg_albums` anywhere (grep empty) |
| `L/Services/BillMessenger.php:89` (`sendBill`) / `:118 settleWallet` | Sends sale bill/فیش messages to seller DMs + admin save peer, rebuts on edits | **No counterpart** — no `sendBill`/`settleWallet`/bill code in M |
| `L/Services/WalletGuard.php:41` (`allows`) | Anti-negative wallet rule (auto paths never <0; admin `$allowNegative=true`) | Folded into `M/Services/WalletService.php:44` `debitUser(..., bool $allowNegative=false)` (same rule, DomainException); references remain only as comments |

## REDUCED/DRIFT
| Legacy path:line (public method) | M counterpart status |
|---|---|
| `L/Services/Ai/AdApply.php:37` `ensureSiteVars` | **Dropped** — no match in M |
| `L/Services/Ai/AdApply.php:122` `restore` | **Dropped** |
| `L/Services/Ai/AdApply.php:151` `undo` | **Dropped** |
| `L/Services/Ai/AdApply.php:200` `deleteTelegram` | **Dropped** (M only has unrelated `ListingController.php:502 deleteTelegramMessage`) |
| `L/Services/Ai/AdReviewStore.php:151` `rejectionsFor` | **Dropped** |
| `L/Services/Ai/AdReviewStore.php:198` `lastVerdict` | **Dropped** |
| `L/Services/Ai/AdReviewStore.php:212` `query` | **Dropped** |
| `L/Services/Ai/AdReviewStore.php:244` `todayCounts` | **Dropped** (M has only private `AiController.php:297`) |
| `L/Services/Ai/AdReviewStore.php:262` `markUndone` | **Dropped** |
| `L/Services/Ai/AdReviewStore.php:277` `log` | **Dropped** |
| `L/Services/ZaiClient.php:293` `maskKey` / `:314 verifyKey` | **Dropped entirely** (no refs in M) |
| `L/Services/ZaiClient.php:151/253/260/399` `resolveModel`/`estimateCost`/`looksRateLimited`/`isTransientNetworkError` | **Moved** → `M/Services/ClaudeSubscription.php:112/214/221/296` (ClaudeSubscription is the opposite — expanded 2→14 methods) |

All other DIFF files (BotPay, BotGroupFlow, BotSupport, TgBot, ControlRoom, AdminActionExecutor, AdImageHash, DmFacts, FinanceReport, UcStale*, etc.) keep **identical public method surfaces** — faithful refactors (env→config, `DB::table('sbpayments')`→`Clean\SbPayment`).

## C) New services (confirmed, no legacy origin)
`AdminFinancialService`, `CourseService`, `DepositService`, `PaymentService`, `WalletService`, `UCService`, `OrderService`, `UserService`, `Listing*Service` family, `Bot/*Service` (15 classes) — all present.

## Grep-verified evidence
- **WalletGuard** `L/Services/WalletGuard.php:41-46`: `if ($isCredit || $allowNegative) return true; return self::resulting($balance,$amount,$isCredit) >= 0;` → M `WalletService.php:44` `debitUser(..., bool $allowNegative = false)`.
- **BillMessenger** `L/Services/BillMessenger.php:51`: `'kind' => 'bank' // bank = فیش معمولی، wallet = تسویهٔ کیف پول`.
- **TgAlbum** `L/app/createinput.php:846-850`: `$albumItems = ...TgAlbum::collectMedia($clash->imgmap,$clash->video); ... $faPost = TgAlbum::postTo($telegram,'@'.$idchannel,$albumItems,$tozih,true);`.
- **BotPay (faithful)** `M/Services/Ai/BotPay.php:196-204`: `// G28: sbpayments → Clean\SbPayment ... $q = SbPayment::query()->where('amount', ...)->where('status', PaymentStatus::Verified)`.
- **BotGroupFlow (faithful)** `M/Services/Ai/BotGroupFlow.php:80-81`: `// G30: moved to config() home (config:cache-safe) if (config('ai.ai_assist_dryrun'))`.
