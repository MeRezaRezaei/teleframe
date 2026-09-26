# Subagent report `ses_f66fd9a94ffe1PKjDp9sOyaZEv`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Code agent: config follow-ups (@general subagent)
- started: 2026-09-13T04:24:26Z
- messages: 45
- tokens in/out/reasoning: 120112/34963/0

---

Done. All queued contract/config follow-ups implemented, verified, and brain docs updated. Nothing committed.

## Changed files
- `config/telegram.php`, `config/listing.php`, `config/app.php`, `config/site.php`
- `app/Services/ListingCaptionService.php`, `app/Services/UCService.php`, `app/Services/StorefrontService.php`
- `tests/Unit/UcServiceConfigTest.php` (new)
- `docs/project_brain/{SESSION_STATE,BACKLOG,CHANGELOG_AI}.md` (protocol requirement)

## Config keys → default → env
| Key | Default | Env |
|---|---|---|
| `telegram.channels.pubg` | `jkehnchiugweicuybewoihcniur3526` | `TELEGRAM_CHANNEL_PUBG` |
| `telegram.channels.en` | `INFiNiTY_PUBGSELL_EU` | `TELEGRAM_CHANNEL_EN` |
| `telegram.channels.vip` | `IRANIPUBGMOBILE` | `TELEGRAM_CHANNEL_VIP` |
| `telegram.channels.vip_en` | `IRANIPUBGMOBILE_EN` | `TELEGRAM_CHANNEL_VIP_EN` |
| `telegram.channels.callof` | `callof_sell` | `TELEGRAM_CHANNEL_CALLOF` |
| `telegram.channels.warzone` | `warzonepubgsell` | `TELEGRAM_CHANNEL_WARZONE` |
| `telegram.channels.eitaa_pubg` | `@jkehnchiugweicuybewoihcniur3526` | `TELEGRAM_CHANNEL_EITAA_PUBG` |
| `telegram.channels.eitaa_callof` | `@callof_sell` | `TELEGRAM_CHANNEL_EITAA_CALLOF` |
| `telegram.admins.support_fa` | `wintothegod` | `TELEGRAM_ADMIN_SUPPORT_FA` |
| `telegram.admins.support_en` | `pubgselleu` | `TELEGRAM_ADMIN_SUPPORT_EN` |
| `app.site_fa` | `https://pubg-sell.ir` | `APP_SITE_FA` |
| `app.site_en` | `https://pubgsell.com` | `APP_SITE_EN` |
| `listing.exchange_dollar_toman` | `60000` | `LISTING_EXCHANGE_DOLLAR_TOMAN` |
| `site.uc.maneguc_csv` | `null` (→ `$varInfor['maneguc']` → `'no'`) | `SITE_UC_MANEGUC_CSV` |
| `site.backlinks.tokens.uc` | `aU1w32D4wX1U6s7IN6z05502K6fB0F` | `SITE_BACKLINK_TOKEN_UC` |
| `site.backlinks.tokens.courses` | `aU1sgkj543U6s7IN6z052502K6fB0F` | `SITE_BACKLINK_TOKEN_COURSES` |

## Tests run
- `php -l` on all 8 touched files: clean
- `php artisan config:clear` then `php artisan test --filter=StorefrontParityTest`: **10 passed**
- `php artisan test --filter=Parity`: **160 passed**
- `php artisan test --filter=ConfigTest` (+`UcServiceConfigTest`): **6 passed** (2+4)
- `tests/Unit/UcServiceConfigTest.php`: **4 passed**

## Deviations
1. **Backlink tokens live in `StorefrontService` (not `PublicController`:422/435)** — this branch is post-D-lane refactor; `PublicController` is a thin dispatcher (`backlinkUC`/`backlinkCourses` delegate at lines 125-133). Updated `StorefrontService::backlinkUC`/`backlinkCourses` instead; same token semantics (session marker set, no value comparison exists anywhere).
2. **`maneguc_csv` default is env-only `null`, not a committed CSV** — `UCService::getUcPrice` already read `config('site.uc.maneguc_csv', ...)`; I added the key and switched to `config(...) ?? $varInfor['maneguc'] ?? 'no'` so a committed `'no'` default wouldn't shadow the live `var_infor` bundle (behavior-preserving per your constraint).
3. **Token/channel defaults committed as literals** — per your explicit instruction ("defaults = exact hardcoded values") this overrides the repo's prior "env-only placeholders" convention in `telegram.php`/`site.php`; the config comments now document that they're env-overridable legacy-mirror defaults.
4. Left the `https://pubg-sell.ir/courses` literal in the FA caption (d-needs marked caption templates "explicitly NOT requested").
