# Subagent report `ses_f2e06457fffe397gFEDQcJX09V`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07a4ddffenz4CzRO4RsXfUR`
- title: Composer deps + keyword scan (@general subagent)
- started: 2026-09-24T05:53:19Z
- messages: 12
- tokens in/out/reasoning: 9016/10367/0

---

Analysis complete (all read-only; nothing written).

## Part 1 — Composer deps

**Direct-require diff (arrow):**
- DROPPED: `phabel/phabel`, `shetabit/payment` — only these two
- ADDED: `shetabit/multipay`, `ipe/smsir-php`, `morilog/jalali` (require); `rector/rector` (dev)
- KEPT (18): everything else (braintree, payeer, paypal, telegram-sdk, vcard, youtube, etc.)

**(a) phabel/phabel — dormant, no app reliance.** Legacy app/ shows ~0 PHP 8.x syntax: nullsafe `?->` 0, `match-expression` 0 (the 3 `match(` hits are `$this->match(...)` in `app/Http/Controllers/simple_html_dom.php:813`, a method name), readonly 0, enum 0, `str_contains/starts/ends` 0, ctor promotion 0. Arrow `fn(` (18) is PHP 7.4-legal. phabel 1.0.54.74 itself requires `php >=7.4 <7.5`; its `extra.phabel` + allow-plugins config existed but had nothing to transpile. Legacy `php: ^7.4` → main `^8.1`.

**(b) shetabit/payment→multipay — already migrated in legacy, confirmed.** Legacy lock `shetabit/payment v4.3.0` itself `require: shetabit/multipay ^1.0`; 0 hits of old `Shetabit\Payment` namespace. Legacy `config/payment.php` already uses `Shetabit\Multipay\Drivers\*`; its diff vs main = only idpay/sep values now `env()`-based (line 72-73, 176-177). Main upgrades lib to `v1.58.0`, made it direct.

**Other lock-only drops (no feature loss):** `symfony/polyfill-php72|-81`, `paragonie/random_compat` — obsolete under php^8.1; `webmozart/assert` (transitive; 0 app usage). Ipe-smsir / jalali added in main only; rector added for modernization.

## Part 2 — Keyword matrix

| keyword | leg-files | main-files | leg-matches | main-matches |
|---|---|---|---|---|
| paywith | 7 | 12 | 98 | 89 |
| discount | 7 | 32 | 59 | 182 |
| takhfif | 14 | 20 | 95 | 102 |
| bnpl/aqsat/installment | 18 | 36 | 290 | 419 |
| vaseteh | 3 | 5 | 29 | 44 |
| wallet | 73 | 108 | 755 | 898 |
| kharid | **2** | **0** | **2** | **0** |
| tournament/tornument | 13 | 30 | 37 | 219 |
| telegram/madeline | 72 | 125 | 522 | 935 |
| sms | 23 | 45 | 155 | 251 |
| gift | 16 | 18 | 33 | 49 |
| priceChange | 0 | 0 | 0 | 0 |

**Only `kharid` is 0-on-main while >0-on-legacy** (priceChange is 0 on both → not a drop). Legacy witnesses:
- `routes/web.php:294` → `Route::get('r/{row}', [adminController::class, 'kharid']);`
- `app/Http/Controllers/adminController.php:3059` → `function kharid(Request $reg, $row)` (clash buy/redirect landing that bumps `seenacc`).

Main status: the `r/{row}` route now maps to `PublicController::showListing` (routes/web.php:501); no `kharid` handler anywhere. The `clash` model/data still used in main (`app/Services/ListingPostService.php:27`, `app/Services/Ai/AdPoster.php:396`, `controllers/MadeLine.php:44`) — so the clash data survives, but legacy's dedicated buy-redirect endpoint was repurposed, not renamed. Not asserting a lost feature (no main equivalent found under another name in this scan).
