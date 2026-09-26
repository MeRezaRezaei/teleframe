# Subagent report `ses_f670353ecffezqb60xb78XyucL`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout C: docs+diagram gaps (@explore subagent)
- started: 2026-09-13T04:18:11Z
- messages: 13
- tokens in/out/reasoning: 57577/12238/0

---

I have everything needed for a complete report. Here is the structured inventory.

---

# Documentation & Diagram-Gap Inventory — `refactor/inner-laravel-clean`

## SECTION A — Existing docs (path → what it covers)

**Root README.md** — Default Laravel boilerplate (badges, "About Laravel", contributing). Zero app-specific content. No "what is pubg-sell.ir" or architecture info.

**docs/ top level (4 active + 1 archive):**

| Path | Covers |
|---|---|
| `docs/CONTROLLER_ANALYSIS.md` (743 L) | Auto-analysis of all 54 controllers: per-controller domain role, data touched, cross-cutting patterns, security findings. Controller-centric, not flow-centric. |
| `docs/p3-design.md` (270 L) | Clean-schema design per worktree A–E (Marketplace/Payment/Content/Bot/Tournament-UC): per-table column specs, enum design, Jalali casting rules, migration order. Design target, not current-state doc. |
| `docs/p3-domain-map.md` (271 L) | Prod domain map: 108 legacy tables → 7 domains, route→controller→table map, ACTIVE vs DEAD tables, deviations, security notes. Table-centric. |
| `docs/p3-schema-as-used.md` (103 L) | Code-driven harvest: which legacy columns live routed code actually touches, clean-schema verdicts, 4 live bugs, missing-column backlog. |
| `docs/archive/` | Retired indexes (`PROJECT_FILES_*`), legacy-merge reports, package decisions. Reference only, per ENTRYPOINT. |

**docs/p3-verify/ (per-domain schema verdicts, all 2026-09-12):**

| Path | Covers |
|---|---|
| `docs/p3-verify/MASTER-INVENTORY.md` (168 L) | The 66-table fresh-suite definition with exact source mappings + FK dependency map + cross-domain decisions. **This is the closest thing to an ERD text spec that exists.** |
| `docs/p3-verify/auth-user-wallet.md` (247 L) | Per-column verdict users/wallet/referral tables. |
| `docs/p3-verify/marketplace-order.md` (225 L) | Listings/purchases/comments/UC/courses/tournaments verdict. |
| `docs/p3-verify/payment-gateway.md` (194 L) | sb_payments/gateway/pgw/receipts verdict; documents the **split clean-vs-legacy gateway** finding. |
| `docs/p3-verify/content-cms.md` (335 L) | CMS/visitors verdict. |
| `docs/p3-verify/bot-misc.md` (176 L) | Bot/legacy-leftover verdict (subgroups vs bot_subgroups clash). |
| `docs/p3-verify/framework-plumbing.md` (120 L) | INCLUDE/EXCLUDE of framework tables (L8 semantics; no dispatches exist today). |

**docs/project_brain/ (management system, per ENTRYPOINT "single source of truth"):** `BACKLOG`, `SESSION_STATE`, `CHANGELOG_AI`, `DECISION_LOG`, `RISK_REGISTER`, `ENTRYPOINT`, `OPERATING_PROTOCOL`, `PROJECT_CONTEXT` (7 L — one-line product summary), `ROADMAP` (13 L), `ENVIRONMENT_BASELINE`, `TEST_GATE`, `TEST_STANDARDS`, `MVP_CHECKLIST_TRACKER`, `ANALYSIS_*`, `DOC_MAINTENANCE`, `SERVICE_CALL_DOCS`, `ARCHITECTURE_SYNTHESIS` (46 L, prose-only modernization roadmap), `HANDOFF-*` (4), `plans/` (8 plans), `PROMPT_LIBRARY*`, `mvp/`. — **These are process docs, not "how the app works" docs.**

**docs/analysis/** — 78+ legacy per-file analysis docs (`app/*`, `public/js/*`, `server.php.md`) + `investigate_site.js`. Historical artifact store (Phase-1 call docs); describes the pre-refactor legacy code, not the current P3 code.

**plans/ (repo root)** — `2026-09-09-inner-laravel-clean-{MASTER,P0,P1,P2,PACKAGES}.md`, `p3-database-rebuild`, `p3-naming-data-layer`, `fresh-schema-mysql`, `fresh-suite-conventions`, `schema-as-used-extraction`, `backend-readiness`. Planning artifacts.

**`docs/database/` — DOES NOT EXIST.** There is no dedicated database-docs directory (schema docs live in p3-design/p3-verify).

## SECTION B — Existing mermaid diagrams

**ZERO.** Repo-wide grep for `mermaid` across all `*.md` (including docs/, plans/, ai-brain/, root): **no matches in any file**. No ```` ```mermaid ```` fences exist. No diagrams of any kind appear in ARCHITECTURE_SYNTHESIS or elsewhere. *Nothing to reuse; every diagram is net-new.*

## SECTION C — Inferred domain map

Routes: `routes/web.php` (546 L) — flat + `pubgdomin` middleware group + `throttle:public_post` group + `authuserMiddleware` group + obfuscated admin URLs + `Auth::routes()` + bot webhook + `bot` prefix admin group. `routes/api.php` (19 L) — **effectively empty** (single Sanctum `/user` stub). No API surface.

| Domain | Controllers | Services | P3 Models | Migrated tables |
|---|---|---|---|---|
| **Storefront / Marketplace** | PublicController, ListingController, PricingController, postformController | ListingService, ListingAdminService, ListingCaptionService, ListingPostService, ListingTelegramService, PresoffService, StorefrontService | Listing, Purchase, Comment, RegPrice, DiscountCode | listings, purchases, comments, reg_prices, discount_codes |
| **Order flow** | OrderController, bahamtaController | OrderService | Purchase | purchases (legacy recreates: buys, clashes, ucs for leaderboard) |
| **Payment & Wallet** | PaymentController, payController, walletController, cpuController, LaravelPayeerCheckoutController | PaymentService, WalletService, SettlementService, DepositService, AdminFinancialService, UserCardReloadService | SBPayment, GatewayTransaction, GatewayTransactionLog, PgwPartner, PgwPayment, PgwSettlement, Receipt, WalletTransaction | sb_payments, gateway_transactions, gateway_transaction_logs, receipts, pgw_partners, pgw_payments, pgw_settlements, wallet_transactions (+ legacy sbpayments, cachelogs, payers, pyerments, robatings, telgroups, mahdis) |
| **Auth & Users (incl. KYC)** | Auth/* (7), authuserController, loginsController, Auth\LoginController | UserService, KycGatewayService, IpBlockService | User, CmsAdmin, AdminLog, IpBlock, Visitor | users, cms_admins, admin_logs, ip_blocks, visitors, password_resets, personal_access_tokens |
| **Referral** | moarefController | (logic inside ListingService/OrderService) | Referral, ReferralLog | referrals, referral_logs, moarefs, moareflogs |
| **Content / CMS / i18n** | MediaController, SitemapController, languageController, translateController, apitranslatelanguageController | SiteSettingsService, SitemapService, TranslationService, OfferTranslationService, LegacyFormService, LegacyInputService, GoogleTranslateTokenGenerator | Page, Nav, Slider, Tag, EnNav, EnPage, EnSlider, EnTag, EnZirNav, InformationSetting | information_settings, pages, navs, sliders, tags, en_*, cms (legacy) |
| **Bot / Telegram AI** | BotController, MadeLine, rubikaController, SmsBulkController | Bot/* 15 services (Admin, Ads, Contact, Help, Invite, Link, Lottery, Offer, Payment, Pubg, Register, Score, Stats, Support, User), TelegramNotifyService, MahdScrapeService, SmsService | BotUser, BotSubgroup, BotOffer, BotMessage, BotDmState, BotGroupChat, BotSetting | bot_users, bot_subgroups, bot_offers, bot_messages, bot_dm_states, bot_group_chats, bot_settings (+ legacy offer, subgroups) |
| **Tournament** | TournamentController | TournamentService | Tournament, TournamentMatch, TournamentParticipant, VisitorMetric | tournaments, tournament_matches, tournament_participants, visitor_metrics |
| **UC & Courses** | UCController, CourseController, Admin\CourseUcController | CourseService, UCService | UcProduct, UcOrder, Course, CoursePurchase | uc_products, uc_orders, courses, course_purchases |
| **Admin / Finance** | Admin/* (6: Auth, CourseUc, Discount, Notification, Receipt, UserVerification), AdminPanelController, HomeController | AdminFinancialService | CmsAdmin, AdminLog, DiscountCode, Receipt | admin_logs, cms_admins |
| **Push / Promo** | PushController | PromoService, ProxyPool | — | push_campaigns, push_subscriptions, promo_codes, promo_logs, proxy_pool |
| **Hamster (dormant)** | hamsterkeyController | HamsterResponseService | (legacy hamsterkey/*) | codes, games, login_tmps, user_codes |
| **Legacy integration & misc** | mahdiController, pythonController, getnumbertogatherController, leaderboardController, analizController, threejsController, styleController, changeinormationController, visitorContorller | JalaliService, GamePromoClient | — | mahdis, pythonlogs, numbersmahds, amars, ipblocks (legacy), requests, groups |
| **Infrastructure** | (framework) | — | — | jobs, failed_jobs (+ sessions/cache drivers = file, no tables) |

Enums (16) exist under `app/Enums/` (UserStatus, ListingStatus, PurchaseStatus, PaymentStatus, Game, Region, Tournament*, Bot*, etc.) — already encode the state machines. Legacy org models (`app/Models/*.php` root, e.g. `clash`, `buy`, `uc`) still coexist with `app/Models/P3/*` (45 models) — **dual model layer is current state.**

## SECTION D — Table list (80 migration files → 80 tables)

`database/migrations/` (80 files, all `2026_09_12_0000NN_create_*_table.php`):

admin_logs, amars, bot_dm_states, bot_group_chats, bot_messages, bot_offers, bot_settings, bot_subgroups, bot_users, buys, cachelogs, clashes, cms, cms_admins, codes, comments, course_purchases, courses, discount_codes, en_navs, en_pages, en_sliders, en_tags, en_zir_navs, failed_jobs, games, gateway_transaction_logs, gateway_transactions, groups, information_settings, ipblocks, ip_blocks, jobs, listings, login_tmps, mahdis, moareflogs, moarefs, navs, numbersmahds, offer, pages, password_resets, payers, personal_access_tokens, pgw_partners, pgw_payments, pgw_settlements, promo_codes, promo_logs, proxy_pool, purchases, push_campaigns, push_subscriptions, pyerments, pythonlogs, receipts, referral_logs, referrals, reg_prices, requests, robatings, ry_accs, sbpayments, sb_payments, sliders, subgroups, tags, telgroups, tournament_matches, tournament_participants, tournaments, uc_orders, uc_products, ucs, user_codes, users, visitor_metrics, visitors, wallet_transactions

Notable: dual-schema pairs coexist (`sb_payments`+`sbpayments`, `ip_blocks`+`ipblocks`, clean `users`/`bot_users` vs legacy `subgroups`/`offer` recreates). The two migrations dirs referenced in p3-verify docs (`database/migrations_p3/`, `database/migrations_app/`) **do not exist on this branch** — suite was consolidated into `database/migrations/`.

## SECTION E — Recommended missing docs & diagrams (gap analysis)

### "How the app works" prose docs (all missing)

1. **`docs/app-overview.md` (README replacement)** — What pubg-sell.ir actually is (PUBG account marketplace, UC top-up, courses, tournaments, referral program, wallet, Telegram bot) + the 3-layer stack: `routes/web.php` → controllers → services → `app/Models/P3`. README is boilerplate; nothing currently explains the product to a newcomer. `PROJECT_CONTEXT.md` is a 7-line stub.
2. **`docs/route-map.md`** — None exists. web.php's 546 lines (with unnamed `pubgdomin` middleware group, throttle groups, obfuscated admin URLs, live vs commented routes) has no consolidated route→controller→service→model inventory. CONTROLLER_ANALYSIS is controller-centric; p3-domain-map is table-centric.
3. **Per-domain flow walkthroughs** — Order/purchase flow, payment callback flow (incl. the **clean `sb_payments` vs legacy `sbpayments` gateway split**), wallet balance flow, referral flow, Telegram bot webhook pipeline (BotController → BotSupportService → 14 Bot*Services), tournament registration, UC/course purchase. Zero flow docs exist.
4. **`docs/architecture-current.md`** — `ARCHITECTURE_SYNTHESIS.md` (46 L) is stale/aspirational (references phases 4–8 and a Dual-Agent architecture); no current-state layered-architecture doc covers: thin controllers + service layer, dual model layer (legacy org models vs `Models/P3`), MadeLine FROZEN read-only boundary, dual-schema runtime.
5. **`docs/glossary.md`** — Legacy↔clean naming drift is pervasive (`clashes`→`listing`, `buys`→`purchase`, `ry_accs`→`discount_code`, `cache`→`wallet_balance`, `ss`→`status`); mapping exists scattered across p3-design/domain-map/verify docs, never as one table.

### Mermaid diagrams (zero exist — all net-new)

6. **ERD — core marketplace** (`erDiagram`): users → listings → purchases → comments → reg_prices → discount_codes → referrals → referral_logs → wallet_transactions. FK map already exists in MASTER-INVENTORY §"FK dependency map" — direct conversion.
7. **ERD — payment**: sb_payments, gateway_transactions(+logs), pgw_* chain, receipts + the legacy sbpayments/cachelogs/payers/pyerments side (show the split explicitly).
8. **ERD — bot**: bot_users, bot_subgroups (category tree) vs legacy subgroups (referral tree), bot_offers, bot_messages, bot_dm_states, bot_group_chats, bot_settings + legacy offer.
9. **ERD — tournament/UC/courses**: tournaments ← tournament_matches ← tournament_participants; uc_products → uc_orders; courses → course_purchases.
10. **Sequence diagram — buyer purchase flow**: `POST /post/buy/acc` → OrderController@paybuy → OrderService → PaymentService (Saman) → callback `/pay/a` → wallet/purchase write.
11. **Sequence diagram — Telegram bot webhook**: `POST /bot/webhook` → BotController → BotSupportService → 14 Bot*Services → bot_users/nx_* state machine.
12. **Sequence diagram — referral flow**: `/mf/{codemoaref}` cookie → purchase → rowsell/rowbuy/rowuc increment → referral_logs write.
13. **State diagram** — Listing lifecycle (post → images → telegram promote → sold) using existing `ListingStatus`/`PurchaseStatus`/`PaymentStatus` enums (enum files already encode transitions).
14. **C4 context diagram (level 1)** — browsers/admin CMS, Telegram users/bot, Saman + PGW partners, MadeLine sidecar (FROZEN), MySQL `pubg_sell_clean`, Redis (pma-sso), external scrapers (mahdi/numbers), translate APIs.

**Highest-value first:** #1 (app-overview.md), #6 (core ERD — FK map already written), #10 (order sequence — the money path), and #3 (payment flow doc covering the dual-schema split).
