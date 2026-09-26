# Subagent report `ses_f670356e4ffeSol7X81K9FcoQR`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout B: plans extraction (@explore subagent)
- started: 2026-09-13T04:18:10Z
- messages: 10
- tokens in/out/reasoning: 97917/9524/0

---

I have everything needed. Here is the extracted execution plan.

---

# P3 CLEAN-CONVERSION PROGRAM — EXTRACTION REPORT

**Source of truth:** `docs/project_brain/` (ENTRYPOINT ruling: it is the ONLY project-management system). Branch: `refactor/inner-laravel-clean` @ `cf035993` (80-table unified suite, 451 tests passing).

---

## SECTION 1 — Program goal & REDLINES

**Goal (from plans):** Cut over services/controllers from legacy `App\Models\*` to clean `App\Models\P3\*` on the `pubg_sell_clean` DB. Ruling P3.5b: the clean schema is a **redesign, not a mirror** — zero services have 1:1 column mapping, so *service rewrites MUST happen as part of controller cutover*, never as standalone import swaps. Approach: domain-by-domain, each domain = one commit with a clean-schema test + full suite green.

**REDLINES (non-negotiable):**

1. **Live app untouchable:** `/var/www/pubg-sell.ir` is READ-ONLY. Never touch, never copy `.env`/`.env.bak*`/keys/ssh/vendor/node_modules/storage-logs/backups. Live DBs never touched (`live DBs never touched` — changelog; `php artisan migrate` ran only against `mysql_test`/`pubg_sell_clean`).
2. **Docker-only execution:** All artisan/phpunit MUST run inside the `pubg-sell-dev-app` Docker container (`docker exec pubg-sell-dev-app php vendor/bin/phpunit`). Baremetal execution strictly prohibited to protect production integrity. (Fallback baremetal only with a note — stale-mount precedent 2026-09-08.)
3. **Legacy branch is reference-only:** `legacy/live-2026-09-09 @e603b3c5` is read-only reference; `main`/integration branch is authority.
4. **Behavior-preserving only:** no new architecture, no package adoption as prerequisite.
5. **Data-port VOID (operator ruling 2026-09-12):** `legacy_db → pubg_sell_clean` INSERT...SELECT port REJECTED. Schema is recreated from live code. `scripts/port_legacy_to_clean.sh` does NOT exist in tree. Data port (if ever) = deployment artifact, not code; empty reads on clean schema are expected until deployment port runs.
6. **Never commit machine caches:** `graphify-out*/`, `.graphify/`, `.opencode/goals/`, `.superpowers/` are untracked.
7. **No milestone claims without gate evidence** (ENTRYPOINT Non-negotiable).
8. **Resource Scarcity (non-negotiable):** every plan needs an explicit time window + absolute UTC deadline; if time/quota insufficient, reject the plan. Handoff 2026-09-12: **quota is EXHAUSTED this month — the only authorized runs are the verification gate**; cap any day at 10h 30m.
9. **MVP claim rule:** do not claim MVP complete until `MVP_CHECKLIST_TRACKER.md` items are all `pass` (currently ALL `todo` — tracker is a stub).
10. **Stop conditions:** conflicting requirements affecting safety/business invariants; need to break a locked decision without explicit approval; cannot satisfy blocking tests/invariants.

---

## SECTION 2 — What is ALREADY DONE (complete list)

**P0 foundation/data; P1 lanes A–G; P2 merge + E2E — DONE** (commits `8b4311be`…`f228ec52`, `33cf51b0`).

**P3 database rebuild — DONE:**
- P3.1 domain analysis + P3.2 schema design (`docs/p3-domain-map.md`, `docs/p3-design.md`, commit `42c5a68d`).
- P3.3 migrations + P3.4 models (33→44 clean models under `App\Models\P3\`, 14 enums in `App/Enums/`).
- **P3-N naming + query API — ALL WORKTREES A–E merged + verified** (`3d46a728`): canonical Laravel renames (e.g. `clashes.numberical`→`listings.serial_number`, `users.typeuser`→`user_type`, `sbpayments.res_num`→`reservation_number`), query-API `Model::oneMethod()` on all P3 models. Note: `Nav::childItems()`/`BotSubgroup::childOf()` avoid Eloquent `children()` collision; `composer.json` `platform-check: false`.
- **P3 follow-ups DONE** (`2026-09-11-p3-follow-ups.md`): 11 tables/models, 14 tests (`wallet_transactions`, `discount_codes`, `visitors`, `en_navs`, `en_pages`, `en_sliders`, `en_tags`, `en_zir_navs`, `admin_logs`, `ip_blocks`, `visitor_metrics`). Rulings: `WalletTransaction::latestBalance()` uses `orderBy('id','desc')` (SQLite same-second safety); `IpBlock::blocked()` uses `status = 0` (matches legacy `die`); EN models use `ContentStatus` enum.
- **P3.5a factories DONE** (`4e230da3`): 29 P3 factories prove schema; `P3FactoryTest` 1/1.
- **P3.5b services SCOPED OUT** — see Section 1 goal. `2026-09-11-p3-5-services.md` status header still says IN PROGRESS but body records factories done + scope-out ruling.
- **P3.6 controller cutover — ALL SLICES 1–9 DONE** (commit `cc818dac`, 30 files +893/−496; brain sync `f9d6b610`):
  - Connection wiring (`b193d979`/`d81ce3a2`): all 44 P3 models `protected $connection = 'pubg_sell_clean'`; tests use `CleanTestCase` → file-backed SQLite + `migrate:fresh --database=pubg_sell_clean`.
  - **Slice 1** listing/storefront: `StorefrontService`, `ListingService`, `OfferTranslationService`, `SitemapService`, `ListingAdminService`, `PublicController`, `HomeController`, `ListingController`, `MediaController` → P3 `Listing`/`InformationSetting` (fulfillListing creates `P3\Listing`; `MergeSmokePathsTest` P3\User bridge via `updateOrCreate`).
  - **Slice 2/3/4** wallet/payment/order (`b193d979`, `d81ce3a2`, `cc818dac`): `WalletService` → P3 User/WalletTransaction (`type='deposit_pending'`, `amount=0`, `processWalletDeposit(User $user)` — no `auth()` dependency); `PaymentService` → P3 SBPayment (duplicate-verify guard, res-number uniqueness); `OrderService` → P3 Purchase/Listing/DiscountCode/User (`DiscountCode::valid()`). Gates: `P3WalletCleanTest` 8/8, `P3PaymentCleanTest` 7/7, `P3OrderCleanTest` 11/11.
  - **Slice 5** tournament/UC/course: `TournamentService`, `TournamentController`, `UCController`, `CourseService`, `CourseController` → P3 Tournament/TournamentMatch/TournamentParticipant/UcProduct/Course/CoursePurchase; `TournamentCleanTest` + `UcCourseCleanTest`.
  - **Slice 6** content/CMS: `SiteSettingsService`, `postformController`, `Admin/CourseUcController`, `Admin/NotificationController` → P3 InformationSetting/Comment; `ContentCleanTest`.
  - **Slice 8** auth/user (`AuthCleanTest` 9/9): DepositService, IpBlockService, Auth/RegisterController, Auth/UserLoginController, loginsController, Admin/AuthController, walletController, AdminFinancialService, WalletService, SettlementService → P3 User/AdminLog/IpBlock.
  - **Slice 9** remaining + dead code: `payController` zero `die()` calls (was silently killing PHPUnit runner mid-suite); `return response()->json()` everywhere; PaymentRouterTest route fixed `/backpay`→`/pingpong/backepay`; ProxyPool/PromoService/hamsterkey\* deferred (no P3 leakage).
- **Live-bug fixes (schema-as-used harvest, 2026-09-12):** `/moaref` broken route removed; `/cpuvideo` `clashes.row`→`id`; `payController` rewritten off dead Larabookir `Gateway` onto `PaymentService` (cookie contract + `payers` audit row preserved; `PaymentRouterTest` 3/3); admin arbitrary-table writes reclassified DORMANT.
- **Schema coverage (2026-09-12):** unified single-dir migration suite `database/migrations/` = **80 tables** (commit `cf035993`; migration `000050` = 43 gap columns; `000051` = 6 TABLE-ABSENT tables; `000074`–`000080` = login_tmps/requests/numbersmahds/groups/amars/ry_accs/pythonlogs). `migrations_app/`+`migrations_p3/` removed.
- **GATE (definitive):** `CleanSchemaNamingTest` 5/5; full suite **`Tests: 451 passed, EXIT 0`** (~52 s; `TestCase`/`CleanTestCase` `PRAGMA synchronous=OFF` cut suite from ~35 min); routes delta 0; `php -l` clean. 66/66 as-if-new MySQL suite previously passed (`scripts/check_mysql_schema.sh`, 67 tables, 38 FKs, verifier 8/8 incl. rollback idempotency).

---

## SECTION 3 — What REMAINS to convert to clean P3 code

**Nothing in the P3.6 slice plan is pending** — slices 1–9 are closed. What remains is *post-cutover follow-on work*, exactly two backlog items plus deferred items:

| # | Item | Status | Notes |
|---|------|--------|-------|
| 1 | **Seeders decision** | `[AWAITING]` (operator) | Is a data layer in scope? Options: yes / thin `needs` group / **no**. Default recommendation: **thin seeder `needs` group, NOT a full data pipeline**. Until answered, NO `database/seeders/*` work. This is the top backlog item / exact next step. |
| 2 | **Slice 7 BOT** | DEFERRED (blocked by design) | P3 bot models (`bot_users`, `bot_subgroups`, `bot_offers`) are a **complete product redesign with ZERO legacy columns**. Every legacy bot service reads `score`/`team_leader_id`/`reg_status`/`last_query`/`last_request` + `subgroups` referral table — none exist in P3. Legacy referral/lottery flow inexpressible on P3 schema. Requires **new-service re-implementation as a separate initiative (replaces, not ports)**. Legacy gates must stay green: `BotInviteParity` 3/3, `BotInviteRouting` 3/3, `BotSupportServiceTest` 36/36. |
| 3 | **Kept-on-legacy services** (deferred, no P3 equivalent columns — Slice 8 note) | DEFERRED | `UserService` (only caller = deferred MadeLine bot); `UserCardReloadService` (reads/writes legacy-only `bankname`/`depositNumber`); `walletController::tekrar` (reads legacy `cachelog`). |
| 4 | **ProxyPool / PromoService / hamsterkey\*** | DEFERRED | Verified no P3 leakage. Hamster farm (`games/codes/user_codes`) is an external store — out of `pubg_sell_clean` scope. |
| 5 | **Collapse #38 → single clean DB** | **BLOCKED** | Deleting `database/migrations/` would break parity tests that still exercise legacy controllers writing legacy table names (`clashes`, `buys`, `moarefs`, `ucs`, `cms`, `ipblocks`, `adminlogs`, `sbpayments`). Clean schema becomes the single source ONLY once those controllers move to P3 models (i.e., remaining bot+hamster/MadeLine work). |
| 6 | **Fresh-suite / 5NF** | Deferred by operator directive | 5NF normalization pass deferred until after the MySQL gate was approved (gate passed `ad4d0d94`); not yet scheduled. |

**Repo-state reminders for conversion agents:** migrations live ONLY in `database/migrations/` (unified 80-file suite, `2026_09_12_*` prefix) — `migrations_p3/` no longer exists; FK ordering is strict (`bot_subgroups` before `bot_offers`); clean-layer tests run via rewired `CleanTestCase` against `pubg_sell_clean` — keep the harness split, do NOT run clean tests against legacy migrations.

---

## SECTION 4 — Contract / system-config follow-ups (`contracts/d-needs.md` + plans)

**Backlog/SESSION "Next" contract follow-ups (all open, from `contracts/d-needs.md`):**

1. `config('telegram.channels')` — `telegram.channels.pubg|en|vip|vip_en|callof|warzone`. Source: `ListingCaptionService.php` hardcoded handles (L32-35 `jkehnchiugweicuybewoihcniur3526`, `INFiNiTY_PUBGSELL_EU`, `IRANIPUBGMOBILE`, `IRANIPUBGMOBILE_EN`; L53-54 `callof_sell`; L60 `warzonepubgsell`; L137/L141 eitaa variants). Live handles → env-only placeholders in `config/telegram.php` (`TELEGRAM_CHANNEL_*`).
2. `config('telegram.admins')` — `telegram.admins.support_fa` (`wintothegod`), `support_en` (`pubgselleu`), L148 eitaa. Env vars `TELEGRAM_ADMIN_SUPPORT_FA`/`_EN` already declared.
3. `config('app.site_fa')` / `config('app.site_en')` (or reused `site.php`) — `ListingCaptionService.php` L26-27 (`https://pubg-sell.ir`, `https://pubgsell.com`); also referenced in `StorefrontParityTest` snapshots. Public origins, safe to commit as defaults.
4. `config('listing.exchange_dollar_toman')` — `ListingCaptionService.php` L96 (`60000` fallback / `$varInfor['priceofdollor'] ?? 60000`). Sane committed default; admin var_infor wins at runtime.
5. **Satisfied already (no action):** `config('listing.vip_gate')` (default 20000000, shipped `config/listing.php:16`); `listing.sell_fee` — key NOT yet defined in `config/listing.php`; lane D reads `config('listing.sell_fee', 2000)` (add key + `LISTING_SELL_FEE` env if P0 wants it explicit); `listing.presoff_tiers`, `listing.games`, `listing.sorts` shipped.
6. **Explicitly NOT requested:** caption template strings/emojis (presentation, covered by snapshot parity).

**From `contracts/e-needs.md` (still open):**
7. `config('site.uc.maneguc_csv')` — `UCService::getUcPrice` (line 17, `explode(',', $varInfor['maneguc'])`); flip to config key with `$varInfor` fallback when P0 ships it.
8. **D-owned switch owed at merge:** `PublicController.php:422,435` hardcoded `backlinkuc`/`backlinkcourses` session tokens must switch to existing P0 key `config('site.backlinks.tokens.*')` (env `SITE_BACKLINK_TOKEN_*`) — D must do this at merge; E has no residual hardcode.

**Other deferred system work (BACKLOG Deferred):** Phase D teleproto (waits `merezarezaei/teleproto` package; MadelineProto sidecar `MADELINE_URL`; MadeLine FROZEN/read-only; robating/telgroup stay legacy); Phase E manual paths + staging/prod + live token/DB rotation (user-side); wc2026/ai-bridge/nxpanel live routes deferred with triage.

---

## SECTION 5 — Operational protocol requirements

- **Startup (90 s, ENTRYPOINT):** load persistent memory (MCP graph/vector); read `PROJECT_CONTEXT.md`, `SESSION_STATE.md`, `BACKLOG.md`, `TEST_GATE.md`, `RISK_REGISTER.md`, `ENVIRONMENT_BASELINE.md`, `MVP_CHECKLIST_TRACKER.md`; pick highest unblocked backlog item; define acceptance criteria *before* coding.
- **PEOCAR with Time-Boxed Planning (OPERATING_PROTOCOL):** Plan (scope + estimated window + **absolute UTC deadline** like `YYYY-MM-DDTHH:MM:SSZ`) → Execute → Observe (track elapsed) → Compare → Adjust (if deadline missed, re-evaluate/adjust/reject immediately) → Document. **Resource Scarcity: if time or quota insufficient, REJECT the plan (non-negotiable).**
- **Session end (mandatory, ENTRYPOINT + OPERATING_PROTOCOL):** update ALL of: `SESSION_STATE.md`, `BACKLOG.md` statuses, append `CHANGELOG_AI.md`, `DECISION_LOG.md`/`RISK_REGISTER.md` if changed; archive memory via MCP (`mcp_memory_create_entities`, `mcp_memory_add_observations`, `mcp_vector_memory_experience_record`) ; leave **exact next step + acceptance check**. Never finish a session without those updates (AGENTS.md).
- **Per-domain verification gates (P3.6 plan §Verification Gates):** (1) `php -l` on all changed files; (2) domain clean-schema test extending `CleanTestCase` covering CRUD; (3) `--filter=P3FactoryTest` 1/1; (4) `--filter=CleanSchemaNamingTest` (now 5/5); (5) `--filter=P3` full P3 suite green; (6) full suite EXIT 0 (current baseline 451 passed — there are NO tolerated residuals anymore; all previously-tolerated ones were fixed).
- Monitors: live agent tail via `python3 .agent-data/monitor_agent.py`; logs at `.agent-data/auto-resume-daemon.log` / `.agent-data/auto-resume.log`.

---

## SECTION 6 — Rules about parallel subagents / double-checking

- **Delegation is encouraged** (OPERATING_PROTOCOL Tooling): "For complex investigations, repetitive batch tasks, or high-volume data processing, prioritize invoking sub-agents (e.g., `generalist`, `codebase_investigator`)."
- **Plans mandate skill-driven execution:** every plan header says REQUIRED SUB-SKILL `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans`; steps use `- [ ]` checkbox syntax; one commit per task; never commit graphify cache.
- **Precedent for parallel agents (already executed successfully):** 5 parallel writer agents over disjoint migration number blocks (#1-66) for `migrations_app`; 5 parallel read-only agents (auth, marketplace, payment, content, bot/misc) for the schema-as-used harvest. Disjoint domains = safe parallelism.
- **Double-checking is mandatory for gates:** fresh-suite gate used an *independent verifier* (8/8 PASS incl. rollback→re-migrate→"Nothing to migrate" idempotency) in addition to the scripted gate; harvest used a separate spot-verification agent. The full-suite EXIT-0 gate is the definitive check — mid-suite truncation (the `die()` bug) silently defeated it before, so a genuinely-complete run must be confirmed.
- **Parallel-dispatch precedents in plans:** 2026-09-06 plan recommended Subagent A (Task 1 AdminFinancialService) + Subagent B (Task 2 BotSupportService, independent) + Subagent C (Task 3 parity tests, after 1&2) — parallelism allowed only across independent tasks with no shared state; sequential within dependency chains.
- **Harness discipline:** clean tests must run against `pubg_sell_clean` via `CleanTestCase`; legacy parity tests keep `migrations_p0` mode; do NOT run clean tests against legacy migrations. Live DBs and baremetal runs remain strictly prohibited.

---

**Key ambiguity to flag for the executing program:** `SESSION_STATE.md`/`BACKLOG.md`/`CHANGELOG_AI.md` are mutually consistent (all updated 2026-09-12, 80-table suite, 451 passed, seeders `[AWAITING]` as sole actionable backlog item + slice-7/contract/teleproto/phase-E deferred work). `plans/2026-09-11-p3-5-services.md` still carries a stale "Status: IN PROGRESS" header despite recording the scope-out ruling — treat its *body* (factories done, services scoped out) as authoritative. No `docs/project_brain/contracts/` directory exists — the contract files live at repo root `contracts/` (`d-needs.md`, `e-needs.md`, `a/b/c/f-needs.md`, `smoke-paths.md`, `_template.md`).
