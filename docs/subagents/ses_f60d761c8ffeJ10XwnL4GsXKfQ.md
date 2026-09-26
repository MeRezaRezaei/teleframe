# Subagent report `ses_f60d761c8ffeJ10XwnL4GsXKfQ`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Inventory branch purposes (@general subagent)
- started: 2026-09-14T09:03:54Z
- messages: 11
- tokens in/out/reasoning: 37655/9134/0

---

Here is the exhaustive structured report.

---

## 1. MERGED-INTO-refactor/inner-laravel-clean (verified via `git merge-base --is-ancestor`)

| Branch | Purpose | Tip Commit | Ancestor? |
|---|---|---|---|
| main | Authority branch (legacy merge triage + brain docs) | `5a9d9f3c` docs: legacy merge triage | YES |
| origin/main | Remote mirror of main | same | YES (via main) |
| refactor/inner-a-i18n | Lane A: SiteSettings/i18n extract | `c9ad0a67` | YES |
| refactor/inner-b-cpu | Lane B: CPU/login/SMS/media/sitemap extract | `f6ff38ab` | YES |
| refactor/inner-c-notify | Lane C: Notifications/SMS/translate extract | `b7c93a56` | YES |
| refactor/inner-d-storefront | Lane D: Storefront/sellpost/game extract | `de418b39` | YES |
| refactor/inner-e-finance | Lane E: Gateway/KYC/finance extract | `86c16f50` | YES |
| refactor/inner-f-admin | Lane F: Admin panel thin dispatch | `5a247630` | YES |
| refactor/inner-g-hamster | Lane G: Hamster/promo/proxy extract | `58eff238` | YES |
| refactor/inner-p0-data | P0-data: migrations/factories/seeders | `016a04d7` | YES |
| refactor/inner-p0-foundation | P0-foundation: config/packages/test harness | `0222b3d9` | YES |
| refactor/legacy-clean-v2 | L0-L7 legacy cleanup (jdf, proxy, scrape) | `63b9d5c4` | YES |
| wave-a-seeders | Seeder extraction from live defaults | `1d098fb0` | YES |
| wave-b-madeline | Madeline sidecar fake parity 4→18 endpoints | `d326f863` | YES |
| wave-m1-ucstale | Port UcStale+UcStaleCancel (invariant #4) | `18f7f489` | YES |
| wave-m2-redline | Port Ai/RedLineFilter (invariant #5) | `c18c6d13` | YES |
| wave-m3-adguard | Port Ai/AdGuard+AdsAiReview (invariant #6) | `a26cdac5` | YES |
| wave-m4-pricebook | Port Ai/PriceBook (#9-half) | `1c18af67` | YES |
| wave-m5-wc2026 | Port WC2026 module (invariant #12) | `23433b5e` | YES |
| wave-m6-finance | Port Finance/FinanceReport (§6-#4) | `61c9233d` | YES |
| wave-m7-bot | Fix bot dispatcher+drawWinner+SMS ruling | `9983535c` | YES |
| agents/clean-routes-refactor-multi-files | Agent tooling (early, now obsolete) | `0258a360` | YES |
| agents/self-installation-tools | Agent tooling (early, now obsolete) | `0258a360` | YES |
| agents/vscode-copilot-setup-fix | Agent tooling (early, now obsolete) | `0258a360` | YES |

---

## 2. LANDED-VIA-EQUIVALENT-COMMIT (re-committed with different SHA, content matched by grep)

| Branch | Unique Commits vs inner-laravel-clean | Content-Equivalent SHAs on inner-laravel-clean | Notes |
|---|---|---|---|
| refactor/parity-docs | 1 (`b2a9ad81` docs: graphify findings+business-logic) | `266b74bf` (confirmed ancestor of inner-laravel-clean) | Same message, different SHA — squashed/re-committed onto clean |
| refactor/parity-mocks | 1 (`a359af12` test: reusable Fakes mock infra) | `4e3d0ab7` (confirmed ancestor of inner-laravel-clean) | Same — MOC lane landed |
| refactor/parity-tests | 2 (`d607c112` test: full-logic coverage, `e9556b9e` docs: close lane) | `82410bd7` for d607c112 (confirmed ancestor); e9556b9e is a brain status doc, not code — never needed to land | Parity D work landed |
| refactor/legacy-clean | 12 (see §4 below) | `36f948d9` (squashed: "legacy cleanup + structural extraction") — confirmed ancestor of inner-laravel-clean | All 12 commits were squashed into 36f948d9 then carried forward |

---

## 3. FUTURE-MATERIAL (intentionally unmerged per PROJECT_CONTEXT.md + LEGACY_MERGE_FAST_REPORT.md)

| Branch | Purpose (top 5 recent commits) | Unique vs inner-laravel-clean | Doc Statement |
|---|---|---|---|
| dev | Laravel 9→10 upgrade, WalletAction/AdminOrder services, Pint, Vite, early test suites | 11 | PROJECT_CONTEXT L7: "future material, intentionally unmerged" |
| feature/laravel-11-upgrade | Laravel 11 upgrade, Pint, GitHub Actions, early domain scaffolding | 31 | Same upgrade lineage as dev — superseded by L13 on clean |
| feature/laravel-13-phpunit-fixes | Laravel 13 upgrade, PHPUnit 11 deprecation elimination, node bumps | 37 | Work re-done via L13 foundation on clean |
| feature/laravel-9-upgrade (origin only) | Laravel 9 upgrade, Pint, GitHub Actions, AdminService scaffolding | 27 | Origin-only; earliest upgrade branch; superseded |
| feature/db-driven-ddd-refactor | 5NF schema normalization, FK enforcement, bigint money, mermaid charts, agent wiring | 90 | Experimental DDD/schema path; not the lane-based refactor approach |
| feature/e2e-readiness | PaymentSettlement migration, e2e buy-flow tests, schema/model mapping, refactoring waves | 131 | Planned but never executed — work happened via A-G lanes + waves instead |
| feature/legacy-coverage-tests | Legacy parity tests, payment/wallet refactoring, Vite port, graph reports | 122 | Superseded by parity-tests/parity-mocks lanes |
| feature/port-legacy-public-app | Legacy public/ port plan, Bridge seams A-F, payment adapters, Vite, graphify | 121 | Plan-heavy branch; execution happened via inner-laravel-clean lanes |

---

## 4. UNMERGED-UNEXPLAINED (not ancestor, no doc explains it)

| Branch | Purpose | Unique Commits | Top Unique Subjects |
|---|---|---|---|
| hybrid-gemma-integration | Docker+Ollama Gemma 4 31B sub-agent, Technitium DoT, agent entrypoint refactoring | 19 | `aa5e612c` docs: BRANCH-GUIDE.md, `4d7087f8` merge: production fixes, `8d031ccb` feat: major update, `7eed37c5` Technitium DoT stabilization, `01377e32` docs: reconcile hallucinations, Docker/Ollama/MCP integration |
| legacy/live-2026-09-09 | Snapshot of live /var/www/pubg-sell.ir at 2026-09-09 + graphify extraction | 2 | `72a717e9` feat(graph): graphify extraction of legacy live app, `e603b3c5` legacy: snapshot live /var/www/pubg-sell.ir |
| legacy/madeline-sidecar | Read-only capture of live Madeline sidecar app | 1 | `f7c03180` chore(legacy): capture live Madeline sidecar app |
| origin/production | Original production state (controllers/views/routes) — 1 commit ahead of common ancestor | 1 | `8d031ccb` feat: major update across controllers, views, routes |
| sync/live-production | Sync uncommitted production changes from live server | 2 | `97de4fdb` chore(sync): synchronize uncommitted production changes, `8d031ccb` feat: major update |
| agents/add-opencode-agent | Old dev tree history + schema docs/mermaid at tip (same lineage as feature/db-driven-ddd-refactor) | 86 | All 86 are old dev tree history. Tip 5 commits are schema mermaid charts (also on db-driven-ddd-refactor). **Zero unique code work.** |
| origin/feature/laravel-9-upgrade | (origin-only) Earliest Laravel 9 upgrade + Pint + AdminService scaffolding | 27 | `364c3a4a` chore: setup GitHub Actions + Pint, `9c412d47` refactor: adminController→domain services, `84abf542` chore: upgrade to Laravel 11 |

**Assessment of UNMERGED-UNEXPLAINED:**

| Branch | Contains unique code work? | Risk if not pushed | Recommendation |
|---|---|---|---|
| hybrid-gemma-integration | Yes (Docker/Ollama/DoT infra) | Low — experimental, not part of refactor strategy | Archive or delete |
| legacy/live-2026-09-09 | No — read-only snapshot | None — already captured as reference | Leave as-is |
| legacy/madeline-sidecar | No — read-only capture | None — used as parity reference by wave-b | Leave as-is |
| origin/production | No — is the original production base | Already on origin; nothing new | Leave as-is |
| sync/live-production | Marginal — uncommitted production sync | Low — was a one-time sync | Delete |
| agents/add-opencode-agent | No — 0 unique code commits (all old dev tree) | None | Delete |
| origin/feature/laravel-9-upgrade | No — superseded by L10→L11→L13 on dev/clean | None — entirely historical | Delete |

---

## 5. STASHES

| Stash | Stashed On | Content (files changed) | Belongs to Unmerged Branch? |
|---|---|---|---|
| stash@{0} | refactor/inner-laravel-clean | **P3n tournament model temp copies**: `Course.php`, `CoursePurchase.php`, `Tournament.php`, `TournamentMatch.php`, `TournamentParticipant.php`, `UcProduct.php` (guarded→fillable, Collection import) + 2 migration tweaks. 8 files, 192 insertions. | **NO** — this is temporary WIP on inner-laravel-clean itself. Models already exist on clean; stash is stale temp work. Safe to drop. |
| stash@{1} | feature/e2e-readiness | **Laravel 13 WIP**: `checkdomainMiddleware.php` (isset guard), `bootstrap/app.php`, `composer.json`/`composer.lock` (L13 bump). 4 files, 1154 insertions. | **YES** — belongs to feature/e2e-readiness (FUTURE-MATERIAL). The composer bump is the L13 upgrade already landed on clean. Safe to drop. |
| stash@{2} | feature/port-legacy-public-app | **Leftovers**: `.ai/rules/index.md` (walletController rule), `languageController.php` (formatting 1206 lines), `MadeLineProto.php`, `legacy-laravel-bridge.md`, `routes/web.php`. 5 files, 741 insertions. | **YES** — belongs to feature/port-legacy-public-app (FUTURE-MATERIAL). LanguageController formatting + routes FQCN WIP. Work already superseded. Safe to drop. |

---

## 6. COMMITS ON inner-laravel-clean NOT ON origin/refactor/inner-laravel-clean

These are the 30 commits an eventual push would carry:

| # | SHA | Subject |
|---|---|---|
| 1 | `75f44ed0` | docs: commit module-ports final wave plan |
| 2 | `b2b1ed08` | docs: sync brain docs + gap matrix for module-ports final wave M1-M7 (677 tests / 4172 assertions EXIT 0) |
| 3 | `4397019c` | merge: fix(bot) dispatcher handlers + drawWinner + SMS ruling |
| 4 | `9983535c` | fix(bot): dispatcher routed handlers + drawWinner bool + SMS job dormant ruling (bugs 1,2,4) |
| 5 | `8dd29bee` | merge: port Ai/AdGuard core + AdsAiReview (invariant #6) |
| 6 | `e2bb625a` | merge: port Finance/FinanceReport (§6-#4) |
| 7 | `ed7ed976` | merge: port WC2026 module (invariant #12) |
| 8 | `b08c0f7f` | merge: port Ai/PriceBook (#9-half) |
| 9 | `e77aaa1e` | merge: port Ai/RedLineFilter (invariant #5) |
| 10 | `84030485` | merge: port UcStale+UcStaleCancel (invariant #4) |
| 11 | `a26cdac5` | port(services,console): Ai/AdGuard core + AdsAiReview to clean (invariant #6) |
| 12 | `61c9233d` | port(services): Finance/FinanceReport to clean (§6-#4) |
| 13 | `23433b5e` | feat(wc2026): port World Cup 2026 module to clean (invariant #12) |
| 14 | `18f7f489` | port(services): UcStale + UcStaleCancel to clean (invariant #4) |
| 15 | `1c18af67` | port(services): Ai/PriceBook to clean (#9-half PriceBook::price) |
| 16 | `c18c6d13` | port(services): Ai/RedLineFilter to clean (invariant #5) |
| 17 | `8fc0cd9a` | merge gate: sync brain docs for 2026-09-14 waves + seeder hardenings |
| 18 | `55fada42` | merge: wave-b fakeMadeline parity 4→18 endpoints |
| 19 | `760c76a8` | merge: wave-a seeders (thin needs InformationSettingSeeder on clean) |
| 20 | `d326f863` | test(moc): fakeMadeline() parity with legacy/madeline-sidecar routes/api.php (4→18 endpoints) |
| 21 | `1d098fb0` | feat(seeders): thin needs InformationSettingSeeder on clean |
| 22 | `71311494` | docs: plan 2026-09-14 seeders extraction + madeline sidecar fake parity |
| 23 | `d59ac8df` | docs: record operator rulings (seeders YES, TeleFrame lane) + Madeline sidecar capture |
| 24 | `90a1ea90` | test: FA/EN translation-oracle caption closure for invariant #2 (563→564) |
| 25 | `f2f10b45` | test(feature): buy-time wallet reserve closure for invariant #1 (562→563) |
| 26 | `f7dbb2cb` | test(moc): fakeWebshare() named preset + 2 FakesSmokeTest cases (560→562) |
| 27 | `8ceb84e7` | test(moc): S14 YouTube upload fake — YoutubeUploadFake + 2 AdminParityTest (558→560) |
| 28 | `076cd941` | docs: sync brain docs for CustomRequest A6 completion (558 tests / 2659 assertions) |
| 29 | `4d9837b7` | feat(customrequests): complete CustomRequest A6 port — controller, routes, CSRF, view fix, 9 tests |

*(origin/refactor/inner-laravel-clean is at `4d9837b7` — the 30 commits above it up to `75f44ed0` are all wave/module work from the 2026-09-14 session.)*

---

## SUMMARY

| Category | Count | Branches |
|---|---|---|
| **MERGED (ancestor verified)** | 24 | main, origin/main, 9 inner-* lanes, legacy-clean-v2, wave-a/b, wave-m1–m7, 3 agents/* |
| **LANDED-VIA-EQUIVALENT** | 4 | parity-docs, parity-mocks, parity-tests, legacy-clean |
| **FUTURE-MATERIAL** | 8 | dev, feature/{laravel-9-upgrade, laravel-11-upgrade, laravel-13-phpunit-fixes, db-driven-ddd-refactor, e2e-readiness, legacy-coverage-tests, port-legacy-public-app}, (origin/feature/laravel-9-upgrade in FUTURE) |
| **UNMERGED-UNEXPLAINED** | 7 | hybrid-gemma-integration, legacy/live-2026-09-09, legacy/madeline-sidecar, origin/production, sync/live-production, agents/add-opencode-agent, origin/feature/laravel-9-upgrade |
| **DANGEROUS-UNMERGED** | 0 | No branch carries unique code work that is accidentally missing from inner-laravel-clean |
| **STASHES (safe to drop)** | 3 | All 3 stashes are stale — content belongs to already-landed or future-material branches |
