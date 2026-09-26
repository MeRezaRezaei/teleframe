# Subagent report `ses_f60d7f378ffezcWdMofxdwCFRU`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Inventory brain-doc purposes (@general subagent)
- started: 2026-09-14T09:03:17Z
- messages: 6
- tokens in/out/reasoning: 125705/23281/0

---

# Structured Inventory — pubg-sell.ir project brain (READ-ONLY)

---

## 1. DECLARED PURPOSES / COMMITMENTS

### HANDOFF-2026-09-07.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-01 | Phase 1 Security P0s (purge `public/python/html_dom/`, remove MTProxy secret) | HANDOFF-2026-09-07.md:11 | "### Phase 1: Security P0s (Complete)" | done |
| BRAIN-02 | Phase 2 Test Isolation (`.env.testing`, remove live fallbacks) | :18 | "(Complete)" | done |
| BRAIN-03 | Phase 3 Legacy Cleanup (remove telapibot2, fix tests, generator.php) | :26 | "(Complete)" | done |
| BRAIN-04 | Phase 4 Latent Fatals (reverseTrans, check_code dedupe) | :35 | "(Complete)" | done |
| BRAIN-05 | Phase 5 Package Swap `shetabit/payment`→`shetabit/multipay` | :42 | "(Complete)" | done |
| BRAIN-06 | Phase 6 Structural Extraction (AdminFinancialService + BotSupportService) | :48 | "(Complete - This Session)" | done |
| BRAIN-07 | Priority 1: inject `AdminFinancialService` into `OrderController`/`PaymentController`, delegate `paybuy/paybuyback/verifyPayment`, run parity tests | :193-197 | "Next Steps (After Merge to Main)" — later: "Full Delegation: OrderController & PaymentController fully delegate" :331 | open→done (Session 3) |
| BRAIN-08 | Priority 2a: Jalali spike `morilog/jalali` vs `verta`, migrate `jdf.php` usage | :201 | "Package Swaps (When Ready)" — later "Jalali Migration: 16 files → JalaliService" :281,345 | open→done (Session 2) |
| BRAIN-09 | Priority 2b: SMS verify `cryptommer/smsir` L8 compat, migrate `SmsService` | :202 | deferred "until after merge" — later "SMS Migration: SmsService → ipe/smsir-php with fallbacks" :280 | open→done |
| BRAIN-10 | Priority 2c: Teleproto — integrate user-provided replacement | :185,203,316,355 | "Deferred (user building)" / "⏸️ Deferred (user building)" | deferred |
| BRAIN-11 | Presoff ladder consolidation (7 files) | :352 | "🟡 Medium ... works but could be unified" | open (later done as Phase A, see SESSION-4) |
| BRAIN-12 | `shetabit_payments` table rename (prod verification needed) | :353 | "🟡 Medium" | open/wont-do (see D-2026-09-07-phase-b-wont-do) |
| BRAIN-13 | adminController cleanup (serialization hotspot) | :354 | "🟢 Low" | open (later done as Phase C, see SESSION-4) |
| BRAIN-14 | Merge-to-main gate: "don't claim MVP complete until merged" | :267 | "1. **Merge first** …" | done via `f353b5bd` (see 09-09 handoff) |
| BRAIN-15 | Ready-for-merge claim | :319-321, 361 | "All planned refactoring complete. Branch ready for merge to main via PR." + PR link | done (merged 09-09) |

### HANDOFF-2026-09-07-SESSION4.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-16 | Phase A: `PresoffService::calculate()` reproduces legacy ladder exactly (incl. duplicate 5% tier) | SESSION4:13-16 | "Phase A DONE as behavior-preserving extraction" | done |
| BRAIN-17 | Phase C: delete `adminController.php` stub + remove import | SESSION4:19-21 | "Phase C DONE as deletion" | done |
| BRAIN-18 | Phase B: rename `sbpayments`→`shetabit_payments` | SESSION4:22-26 | "Phase B NOT executed — blocked on B.1 prod confirmation" | open/blocked |
| BRAIN-19 | Next exact 1: ask user B.1 confirm prod table name, then rename migration | SESSION4:74-79 | "Ask user B.1… If `shetabit_payments`: … commit `refactor: rename sbpayments to shetabit_payments (5NF)`" | open |
| BRAIN-20 | Next exact 2: Phase E validation + manual paths + merge + staging/prod deploy | SESSION4:80-83 | "Phase E validation: `php artisan test`, webhook… then merge … staging deploy, prod deploy." | open (user-side) |
| BRAIN-21 | Phase D stays deferred (user builds teleproto replacement) | SESSION4:84 | "Phase D stays deferred (user builds teleproto replacement)." | deferred |

### HANDOFF-2026-09-09-teleproto.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-22 | public_html elimination L0–L7 done and merged to main | teleproto:6 | "public_html elimination L0–L7 is DONE and merged to `main`: `f353b5bd`" | done |
| BRAIN-23 | Phase D resume checklist D.1–D.6 (add package, configure sidecar, update BotSupportService KYC, integration tests, docs sync, commit-per-slice) | teleproto:25-32 | "Phase D stays `[ ]` Deferred, waits for user package" :13 | deferred |
| BRAIN-24 | Guards: no sbpayments rename, no Revolution Slider rework, no live token/DB rotation in task | teleproto:34-39 | "Out of scope / do NOT do in Phase D" | deferred/forbidden |

### HANDOFF-2026-09-10.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-25 | P0 foundation + P0-data (skeleton, isolation branches, data snapshot tooling, model/factories) | 09-10:7,42 | "are DONE, merged, verified" | done |
| BRAIN-26 | P1 lanes A–G / P2 (parallel legacy→thin-controller refactor + parity tests, "233 tests at P2") | 09-10:7,43 | "DONE, merged, verified" | done |
| BRAIN-27 | P3 migrations+models (33 migrations, 33 clean models, 15 enums) + P3-N canonical renames + query API | 09-10:7,44-49 | "DONE, merged, verified" | done |
| BRAIN-28 | P3.5 services (refactor service layer to `App\Models\P3\*`, update factories) | 09-10:66 | "PENDING" | open |
| BRAIN-29 | P3.6 integration (cut controllers to clean schema, data port, full E2E) | 09-10:67 | "PENDING (largest/riskiest slice)" | open |
| BRAIN-30 | P3 follow-ups (wallet_transaction, discount_code, en_nav/en_page/en_slider/en_tag/en_zir_nav, tornument→tournament, information_settings, visitor/admin_log/ip_block) | 09-10:68 | listed as remaining | open |
| BRAIN-31 | Legacy residual failures: `PaymentRouterTest` (die at payController:67), `TelegramAutomationTest` (4 fails), `ReferralSystemTest` (1 fail) | 09-10:69 | listed as remaining | open |
| BRAIN-32 | Contract follow-ups (`telegram.channels.*`, `telegram.admins.*`, `app.site_fa/en`, `listing.exchange_dollar_toman`, `listing.sell_fee`) | 09-10:70 | "Contract follow-ups" remaining | open |
| BRAIN-33 | Push branch only when user asks | 09-10:9,96 | "NOT pushed — user has not asked; push only when told" | open (contradicts 09-12, see §6) |

### HANDOFF-2026-09-12.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-34 | Everything from 09-10 "remaining scope": P3 follow-ups (11 tables), P3.5 (29 factories), P3.6 (44 models→`pubg_sell_clean`), legacy residual GREEN "449/449", unified 73-file migration suite | 09-12:7 | "all 13 backlog workstreams from the 09-10 handoff are closed. … **Code-complete**" :17 | done |
| BRAIN-35 | Coverage gate: recreate 7 live table gaps (login_tmps, requests, numbersmahds, groups, amars, ry_accs, pythonlogs) | 09-12:52 | "**Coverage gate~~ DONE (2026-09-12)** … recreated in migrations `000074`–`000080` … full suite 451 passed" | done |
| BRAIN-36 | Seeders decision — "is a data layer in scope for the clean cutover?" | 09-12:49-51,90 | "**No seeders exist** … Machine: `[AWAITING]`" | open/awaiting user |
| BRAIN-37 | Rulings that must persist (migrations only in `database/migrations/`, models in `App\Models\P3\`, conventional plurals, FK order, harness split, groups stays dropped) | 09-12:54-61 | "Rulings that must persist" | locked |

### DECISION_LOG.md (decision commitments)

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-38 | D-2026-09-07-phase-b-wont-do: Phase B closed wont-do "until prod evidence provided"; rename re-opens only on user prod confirm | DECISION_LOG:12-18 | ""BACKLOG Phase B checked as closed-wont-do; rename re-opens only on user prod confirm." | done (closed) |
| BRAIN-39 | D-2026-09-07-docs-single-source: `project_brain` sole PM system; plans moved, root indexes archived, 1653 cache files untracked, ENTRYPOINT+.gitignore updated | DECISION_LOG:20-26 | "Impact: Plans moved … ENTRYPOINT + .gitignore updated; handoff refs fixed." | done |
| BRAIN-40 | D-2026-09-09-merge-noop: no full merge of dev/port/coverage/e2e; keep main authority; branches unmerged; full report archived | DECISION_LOG:28-34 | "Impact: Branches left unmerged … Full report archived." | done |
| BRAIN-41 | D-2026-09-09-docs-lean: archive long history; keep lean just-enough context on main | DECISION_LOG:36-41 | "Impact: Pre-trim snapshots + FULL/FAST reports in docs/archive/…; BACKLOG/SESSION trimmed." | done |

### ARCHITECTURE_SYNTHESIS.md

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-42 | "100% of business logic migrated out of `adminController.php`" | ARCH:25 | "**Monolith Decommissioning**: 100% …" | done |
| BRAIN-43 | "Removal of 13+ procedural PHP files that previously handled SMS and Payments" | ARCH:26 | done-style | done |
| BRAIN-44 | "30 Feature tests implemented and verified in Docker, covering the full request-response lifecycle" | ARCH:27 | done-style | done |
| BRAIN-45 | Model standardisation: `HasFactory` + `Unguarded` across "all 40+ models" | ARCH:28 | done-style | done |
| BRAIN-46 | Phase 6 Performance Optimization (N+1, caching Madeline calls) | ARCH:32-34 | "## 4. Modernization Roadmap (**Remaining** Phases)" | open |
| BRAIN-47 | Phase 7 Security Hardening (unified rate limiting, HMAC callback verification) | ARCH:36-38 | "Remaining" | open (contradicted by BACKLOG pre-trim, see §6) |
| BRAIN-48 | Phase 8 Frontend Evolution (decouple inline PHP, vanilla CSS) | ARCH:40-42 | "Remaining" | open (contradicted by BACKLOG pre-trim, see §6) |

### ENTRYPOINT.md / OPERATING_PROTOCOL.md / README.md (procedure commitments)

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-49 | Mandatory startup: read MCP memory, PROJECT_CONTEXT, SESSION_STATE, BACKLOG, TEST_GATE+RISK_REGISTER, ENVIRONMENT_BASELINE, MVP_CHECKLIST_TRACKER | ENTRYPOINT:11-19 | Mandatory | standing rule |
| BRAIN-50 | Session-end: write decisions, update SESSION_STATE/BACKLOG/CHANGELOG, "Leave exact next step and acceptance check" | ENTRYPOINT:29-34 | Mandatory | standing rule |
| BRAIN-51 | PEOCAR + time-boxed planning with absolute UTC deadlines + Resource Scarcity (reject plan if time/quota insufficient) | OPERATING_PROTOCOL:9-15 | rule | standing rule |
| BRAIN-52 | Baremetal artisan/phpunit strictly prohibited; all ops inside `pubg-sell-dev-app` Docker container | OPERATING_PROTOCOL:24 | "## Mandatory Rules" | standing rule (violated — see §6) |
| BRAIN-53 | Read order for every new AI session | README:6-13 | rule | standing rule |

### MVP files

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-54 | "Only declare MVP complete when all required items are checked." | MVP_CHECKLIST_TEMPLATE:18 | Go/No-Go rule | open (no item checked) |
| BRAIN-55 | Tracker: "Define MVP checklist items" with evidence | MVP_CHECKLIST_TRACKER:17 | "todo" (single row, not populated) | open |

### ANALYSIS_LEDGER / archive docs

| purpose_id | Commitment | doc:line | Status as stated | Claimed |
|---|---|---|---|---|
| BRAIN-56 | Ledger counts: 420 total / 190 pending / 230 mapped / 40 abstracted / 13 tests generated / 9 tests verified | ANALYSIS_LEDGER:2-9 | stale summary (June) | done at snapshot time |
| BRAIN-57 | "Feature tests requiring a database are currently blocked by the absence of the `pdo_sqlite` driver" | ANALYSIS_LEDGER:12,15 | blocked | blocked (contradicts ARCH, see §6) |
| BRAIN-58 | FULL REPORT authority: backend public_html migration complete; keep main authority; keep legacy/live read-only; dev/port/coverage/e2e unmerged | FULL_REPORT:8-17, 50-69 | "Decision: keep `main` authority" | done |
| BRAIN-59 | FAST REPORT next branch `refactor/inner-laravel-clean`; targets fat files | FAST_REPORT:8-9 | "Next branch … Targets: MadeLineProto 1378L, languageController 1292L, cpu 997L, MadeLine 870L, AdminPanel 707L." | open at the time (later = the P3 program) |
| BRAIN-60 | Backend snapshot "Next": cut `refactor/inner-laravel-clean` from main | snapshot:78-79 | "New branch from `main`: `refactor/inner-laravel-clean`" | done |

---

## 2. HANDOFFS — "NEXT STEPS" VERBATIM

### HANDOFF-2026-09-07.md (":191 Next Steps (After Merge to Main)")
> **Priority 1: Complete AdminFinancialService Integration**
> 1. Inject `AdminFinancialService` into `OrderController` and `PaymentController`
> 2. Delegate payment processing (`paybuy`, `paybuyback`, `verifyPayment`)
> 3. Run parity tests
>
> **Priority 2: Package Swaps (When Ready)**
> 1. **Jalali**: Spike `morilog/jalali` vs `hekmatinasser/verta`, pick winner, migrate `jdf.php` usage (27 files)
> 2. **SMS**: Verify `cryptommer/smsir` Laravel 8 compat, migrate `SmsService`
> 3. **Teleproto**: Integrate user-provided replacement
>
> **Priority 3: Remaining Extractions**
> - Any remaining `adminController` stub methods (already empty per `adminController.php`)
> - `AdminFinancialService` already created and tested

**:265-270 Notes for Next Session**
> 1. **Merge first** - Per approach preferences: "don't claim MVP complete until merged"
> 2. Then continue with remaining extractions and package swaps
> 3. Bot webhook is live and working - no changes needed there
> 4. All security P0s addressed - no live credentials exposed

### HANDOFF-2026-09-07-SESSION4.md (":74 Next (exact)")
> 1. Ask user B.1: confirm prod table name (`sbpayments` vs `shetabit_payments`).
>     - If `shetabit_payments`: `php artisan make:migration rename_sbpayments_to_shetabit_payments`,
>       update `sbpayment.php:14` + migrations `2026_06_11`/`2026_06_12`, run `php artisan test`,
>       commit `refactor: rename sbpayments to shetabit_payments (5NF)`.
> 2. Phase E validation: `php artisan test`, webhook
>    `curl -X POST https://pubg-sell.ir/bot/webhook`, manual critical paths
>    (purchase / wallet / bot / admin / callbacks), then merge `refactor/legacy-clean-v2` → main,
>    staging deploy, prod deploy.
> 3. Phase D stays deferred (user builds teleproto replacement).
> - Acceptance check: `git status` clean, `php artisan test` exit 0, `git log --oneline -5` shows the 5 commits above, `grep -rn "20000000" app/ --include="*.php"` shows only `PresoffService.php`, `ListingService.php:346` (delegate), `ListingController.php:187` (delegate caller), `createinput.php:813` (VIP routing, intentional).

### HANDOFF-2026-09-09-teleproto.md (":41 Next exact step")
> - Command (user, when package ready): provide teleproto package source + version, then agent runs D.1–D.6 above.
> - Until then: user-side manual E.3–E.9 (purchase/wallet/bot/admin/callbacks → staging/prod) + live rotation; agent idle on clean `main`.
> - Acceptance check: `php artisan test` EXIT 0 + `php artisan route:list` loads + `BACKLOG.md` Phase D ticked only after D.1–D.6 green + push OK.

### HANDOFF-2026-09-10.md (":92 Next exact step")
> - Plan + execute the remaining slices using the established MASTER worktree protocol: write non-colliding lane plans in `plans/`, dispatch parallel subagents (one worktree per lane), merge A→E, run verification gates, brain-sync (`SESSION_STATE.md`, `BACKLOG.md`, `CHANGELOG_AI.md`).
> - Suggested ordering: **P3 follow-ups** (data-layer only, lowest risk, unblocks P3.5 tests) → **P3.5 services** → **P3.6 integration** (largest; data port needs its own plan) → **residual legacy failures** → **contract follow-ups**.
> - Acceptance check for closing a slice: naming guard 4/4 + P3N API suites 75/75 + clean DB rebuild 33/33 + full suite vs baseline + routes zero delta + brain docs committed. Push only when user asks.

### HANDOFF-2026-09-12.md (":88 Next exact step")
> Backlog top: **Seeders decision** (`[AWAITING]`). Concrete ask: "is a data layer in scope for the clean cutover?" Machine: `[AWAITING]` share your flag on seeders (yes/upgrade/no) and I'll take item 1 to done; item 2 (7 live tables + assertion raise) is accepted as the close-out slice.

### HANDOFF_TEMPLATE.md
Fields only (empty): Summary, Current status, "Next exact step – Command / Acceptance check", "Risks/decisions changed". No commitments.

---

## 3. RISKS / MITIGATIONS (RISK_REGISTER.md)

| Risk ID | Risk | Severity | Probability | Mitigation | Owner | Status |
|---|---|---|---|---|---|---|
| R-000 | **CRITICAL: Baremetal Live App Interference** — "Any MCP server, script, or AI agent executing against host ports instead of Docker." | CRITICAL | low | "**ABSOLUTE ISOLATION:** All DBs (MySQL/Redis) must connect _only_ to local Docker ports (3310, 6381). Never touch the host's live baremetal environment." | AI/Controller | **open** |
| R-001 | Template risk ("-") | medium | medium | "-" | AI | **open** |
| R-002 | Full merge of e2e/port/coverage/dev breaks gate (Laravel 13 + frontend + Bnpl scope) | high | low | "Keep main authority; future refactor material only" | AI | mitigated |
| R-003 | Live snapshot drift (legacy/live read-only) | medium | low | "Triage with parity tests; main authority" | AI | **open** |

---

## 4. DECISIONS (DECISION_LOG.md)

| Decision ID | Date | Gist |
|---|---|---|
| D-2026-09-07-phase-b-wont-do | 2026-09-07 | Phase B (`sbpayments`→`shetabit_payments`) closed wont-do until prod evidence; rename re-opens only on user prod confirm. "Supersedes: Phase B blocked status." |
| D-2026-09-07-docs-single-source | 2026-09-07T18:25Z | `docs/project_brain/` is the sole project-management system; `docs/analysis/` = governed artifact store; `docs/archive/` = retired indexes; machine caches untracked. "Supersedes: implicit multi-system practice." |
| D-2026-09-09-merge-noop | 2026-09-09 | No full merge of dev/port-legacy-public-app/legacy-coverage-tests/e2e-readiness; main @cf89fa68 already contains the public_html backend migration. "Supersedes: backend-readiness branch-triage wording (route count clarified to 178 lines / ~174 rows)." |
| D-2026-09-09-docs-lean | 2026-09-09 | Archive long history; keep lean just-enough context on main. "Supersedes: prior long-form session accumulation practice." |

*(DECISION_LOG.pre-trim.md contains only D-2026-09-07-phase-b-wont-do and D-2026-09-07-docs-single-source — the two 09-09 decisions are additions.)*

---

## 5. MVP CHECKLIST — TEMPLATE ITEMS + TRACKER STATUS

| Item | Section | Template box | Tracker status |
|---|---|---|---|
| Runtime states canonical and mapped end-to-end | Blocking | `[ ]` unchecked (MVP_CHECKLIST_TEMPLATE:4) | todo (tracker not populated) |
| Strategy schema canonicalized and validated | Blocking | `[ ]` unchecked (:5) | todo |
| Event/channel contracts fixed and versioned | Blocking | `[ ]` unchecked (:6) | todo |
| Determinism rules locked and tested | Blocking | `[ ]` unchecked (:7) | todo |
| Contract test suite exists | Blocking | `[ ]` unchecked (:8) | todo |
| MVP out-of-scope boundaries enforced | Blocking | `[ ]` unchecked (:9) | todo |
| Risk guard minimum rules implemented | High | `[ ]` unchecked (:12) | todo |
| Error recovery idempotency tested | High | `[ ]` unchecked (:13) | todo |
| Performance benchmark recorded | High | `[ ]` unchecked (:14) | todo |
| Gap-recovery behavior defined and tested | High | `[ ]` unchecked (:15) | todo |
| Go/No-Go: "Only declare MVP complete when all required items are checked." | Go/No-Go | rule (:18) | NOT reached |
| Tracker row | — | — | "Define MVP checklist items \| todo \| -" (MVP_CHECKLIST_TRACKER:17); legend pass/partial/todo; no items marked `pass` |

**Conclusion stated by tracker:** MVP incomplete; the tracker itself has never been populated with the checklist items.

---

## 6. DOC-TO-DOC CONTRADICTIONS

### C-1 — Test count "449/449" vs "451 passed", within HANDOFF-2026-09-12.md itself
- HANDOFF-2026-09-12.md:7 — "legacy residual (total suite is GREEN **449/449**)"
- HANDOFF-2026-09-12.md:52 — "full suite **451 passed**"
- HANDOFF-2026-09-12.md:78 — "php artisan test --testsuite=Unit && php artisan test --testsuite=Feature   # **449 passing**"

### C-2 — "7 live tables remain unmigrated" vs "6 of the 7 recreated; groups dropped" vs "7 … recreated in migrations 000074–000080", within HANDOFF-2026-09-12.md
- :44 — "**6 of the 7** live gaps were recreated (`8e0b9d14`) that day; `groups` … was optionally dropped. Full coverage therefore is NOT yet true."
- :47 — "…but **7 live tables remain unmigrated** and no data seeders exist."
- :52 — "**~~Coverage gate~~ DONE (2026-09-12):** **7 live table gaps** (login_tmps, requests, numbersmahds, groups, amars, ry_accs, pythonlogs) recreated in migrations `000074`–`000080`; `CleanSchemaNamingTest` >73≈>80 (73→80) assertion raised; full suite 451 passed."

### C-3 — Route count: 172 vs 174 vs 178 on the same branch/day (2026-09-09) and "clarified" diverging from snapshots
- HANDOFF-2026-09-09-teleproto.md:11 — "`route:list` **172 method rows**"
- backend-readiness.snapshot.md:11 — "Full suite green, **174 routes**.", :18 — "`php artisan route:list` **174 method rows**."
- LEGACY_MERGE_FULL_REPORT.md:26 — "`php artisan route:list --columns=method,uri` = **178 output lines (~174 method rows**; +2 push routes from 965e4d9e)."
- DECISION_LOG.md D-2026-09-09-merge-noop — "route count **clarified to 178 lines / ~174 rows**" (declares the snapshot wording superseded, but snapshot still shows "174 routes"/"174 method rows")
- SESSION_STATE.pre-trim.md:158 — "route:list **172 method rows** ROUTE_EXIT=0" (2026-09-09 double-check)

### C-4 — Phases 6–8: "Remaining" roadmap vs "Completed" backlog
- ARCHITECTURE_SYNTHESIS.md:30 — "## 4. Modernization Roadmap (**Remaining** Phases)"; :32 "Phase 6: Performance Optimization"; :36 "Phase 7: Security Hardening"; :40 "Phase 8: Frontend Evolution"
- BACKLOG.pre-trim.md:13 — "### Phase 6: Performance Optimization (**Completed**)"; :23-25 Phase 7 items all "[x]" (Rate Limiting, HMAC Validation, Audit Trail); :29-31 Phase 8 items all "[x]" ("Blade Refactoring", "Vanilla CSS Migration … (Completed for simple cases, Revolution Slider files deferred)", "Global View Data")
- SESSION_STATE.pre-trim.md:19 — "Current Focus: **Phase 8: Frontend Standardisation**: Vanilla CSS migration." (older state)
- (Also ARCHITECTURE_SYNTHESIS.md:24 labels the completed work "Improvements Made (**Phase 4 & 5**)", skipping Phase 6–8 claimed done elsewhere.)

### C-5 — Baremetal execution: prohibited rule vs recorded practice
- OPERATING_PROTOCOL.md:24 — "Baremetal execution of artisan or phpunit is **strictly prohibited** to protect production integrity."
- SESSION_STATE.pre-trim.md:139 — "`docker exec laravel-app` runs stale mount … so it is **NOT the workspace authority right now; baremetal used for evidence as in prior sessions**. ENVIRONMENT_BASELINE Docker rule needs re-alignment when dev container is rebuilt."
- SESSION_STATE.pre-trim.md:136-138 — the 2026-09-08 "Gate re-validation" records "tests EXIT 0 green (**baremetal workspace suite**)". Backend snapshot + teleproto handoff also record `php artisan test` run for post-merge gates.

### C-6 — Test verification blocked vs verified
- ANALYSIS_LEDGER.md:12,15 — "Feature tests requiring a database are currently blocked by the absence of the `pdo_sqlite` driver on the host system."
- ARCHITECTURE_SYNTHESIS.md:27 — "**30 Feature tests implemented and verified in Docker**, covering the full request-response lifecycle of modernized domains."

### C-7 — Clean-schema domain count and scale: 8 domains/33 tables vs 14 domains/73 tables
- HANDOFF-2026-09-10.md:44 — "**P3 …**: **108 prod legacy tables → 8-domain clean schema**"; :46 "**33 migrations** in `database/migrations_p3/`"; :56 "Clean DB `pubg_sell_clean` dropped+rebuilt: **33/33 migrations green**, 0 legacy column names, **34 tables** (33 + migrations ledger)"
- HANDOFF-2026-09-12.md:42 — "**73 tables** in the unified migration suite (CleanSchemaNamingTest asserts exactly 73)."; :66 — "docs/p3-design.md — clean schema design (**14 domains, 73 tables**)"; :21 "collapse to unified **73-file** migration suite"; :22 "**66/66** as-if-new-app migration suite"
- (The migration-path move 09-10 `migrations_p3/` → 09-12 `database/migrations/` is deliberately declared as a superseding ruling at 09-12:56; the domain count 8 vs 14 and 33 vs 73 table counts are NOT reconciled in any single doc.)

### C-8 — adminController identity: "5000+ line monolith" / "6465+" vs "19-line docblock-only stub"
- HANDOFF-2026-09-07-SESSION4.md:19 — "`adminController.php` **was a 19-line docblock-only stub**, zero active route/DI references"
- SESSION_STATE.pre-trim.md:213 — "`adminController` **6465+** stays deleted." (live-diff figure)
- CHANGELOG_AI.pre-trim.md:472 — "`adminController.php`. **All 5000+ lines of logic** have been redistributed to domain-specific controllers and services."; :501 — "`adminController.php`: **Fully decommissioned and emptied** (business logic migrated)."
- (Sequential states are reconcilable — emptied, then stub deleted — but no single doc explains 5000+/6465+ → 19; the live-diff "6465+" vs the 19-line deleted file are presented as the same object.)

### C-9 — Same-day "merge merged" vs "merge blocked / do NOT force-merge"
- SESSION_STATE.pre-trim.md:161-164 — "Session 2026-09-09 - **L7.3 MERGE DONE**: refactor/legacy-clean-v2 -> main (**f353b5bd**, pushed) … `git merge --allow-unrelated-histories` … resolved all 78 add/add conflicts"
- SESSION_STATE.pre-trim.md:191-192 (also 09-09) — "**L7 MERGE BLOCKED**: branch roots unrelated (36f948d9 vs 7594f351, `merge-base` empty …). **Do NOT force-merge**; user decides (rebase onto main vs PR with --allow-unrelated-histories vs keep branch)"
- (Recorded as blocked-then-executed; the earlier "Do NOT force-merge" instruction was overridden by the exact action taken.)

### C-10 — Push policy: "push only when user asks" vs branch already pushed
- HANDOFF-2026-09-10.md:9 — "**14 commits ahead of `origin`** (NOT pushed — user has not asked; push only when told)."; :96 — "Push only when user asks."
- HANDOFF-2026-09-12.md:14 — "0 commits ahead of `origin/refactor/inner-laravel-clean` (**pushed**)."
- (No record in either doc of the user authorizing the push.)

### C-11 — Route-count drift "172/174/178/286/335/338" across SESSION_STATE.pre-trim.md session entries
- :115 "route:list **286 routes**"; :151 "route:list **338 lines** loads"; :185 "route:list **338 loads**"; :191 "route:list **335 loads**"; :158 "route:list **172 method rows**"; :222 "route:list **178 rows** (was 172 +2 push routes + header lines)"; :230 "route:list **178 rows**"; :246 "route:list **174 rows**"
- (Partly branch/date-dependent, but 172 vs 174/178 on the same final-main state is never reconciled in a single authority; DECISION_LOG's "clarified" claim is not reflected in the archive snapshot.)

### C-12 — Internal pre-trim inconsistency in "68/72 rows" and merge counts (CHANGELOG vs SESSION_STATE)
- SESSION_STATE.pre-trim.md:222 — "route:list **178 rows** (was 172 +2 push routes + header lines)" and CHANGELOG_AI.pre-trim.md:620 — "route:list **178 rows**"; both describe the same 09-09 Push port, but teleproto.md:11 (same day, same main) records "172 method rows" — the +2 is never separately confirmed in the teleproto handoff.
- (Same lineage as C-3; listed for completeness.)

### C-13 — "No seeders exist" vs factory/seed history
- HANDOFF-2026-09-12.md:45 — "**No seeders exist** (`database/seeders/` holds only the stock stub) — the data half … unaddressed."; :51 — "Decide whether P3 gets a data layer at all"
- SESSION_STATE.pre-trim.md:32 — "**Reran the database seeders** within the isolated Docker-in-Docker container (`pubg-sell-dev-app`) to propagate the updated credentials into the `cms` database table."
- (2026-era seeders were executed against the legacy/dev DB; the 09-12 "no seeders" claim concerns the clean-schema suite. Two different objects, but no doc disambiguates them; stated flatly side-by-side.)

### C-14 — MVP tracker never references the code-completion claims; checklist items never populated
- MVP_CHECKLIST_TRACKER.md:17 — "| Define MVP checklist items | todo | - |"
- MVP_CHECKLIST_TRACKER.md:19-20 — "MVP is complete only when all required items are `pass` with evidence."
- No handoff, decision, or changelog references the 10 template items (runtime states / strategy schema / event contracts / determinism / contract tests / risk guards / idempotency / perf benchmark / gap-recovery). The ARCHITECTURE_SYNTHESIS.md "Improvements Made" and all HANDOFF completion claims are not expressed in the template's vocabulary, so the "MVP gate" (README:26 "MVP acceptance gate"; BACKLOG "don't claim MVP complete until merged" HANDOFF-2026-09-07.md:267) has not been exercised with any item — the checklist appears to belong to a different (contracts/strategy) domain than the code work every other doc reports.

### C-15 — Risk register "mitigated" vs decisions claiming resolution
- RISK_REGISTER.md:7 — R-002 Status "mitigated" ("Keep main authority; future refactor material only")
- RISK_REGISTER.md:8 — R-003 Status "open"
- RISK_REGISTER.md:6 — R-001 "Template risk" has empty Trigger/Detection/Mitigation and no date — an unfilled template row standing as an "open" risk; no decision ever closes/defines R-001.

### C-16 — "Total files 420" ledger vs actual ledger contents
- ANALYSIS_LEDGER.md:4 — "| **Total Files | 420" (malformed row, no closing `|`); :5 "| **Pending Analysis | 190"; :6 "| **Mapped (Call Doc)** | 230" → 190 + 230 = 420 consistent, but the detailed ledger lists only ~230 rows with a table marked "…" (elided), and later rows (app/Services/* added 2026-06-12, :296-305) are never reflected in the summary counts; "Tests Generated 13 / Tests Verified 9" (:8-9) conflicts with every later doc's suite counts (32, 88, 91, 233, 449) without an update note.

### C-17 — `sbpayments` rename: only legacy DB is "protected"; clean schema renamed columns anyway
- DECISION_LOG.md:15-17 — Phase B closed wont-do "until prod evidence provided … Renaming blind would break prod parity."
- HANDOFF-2026-09-10.md:48 — P3-N canonical renames **did** rename `sbpayments` columns in the clean layer: "sbpayments `res_num`→`reservation_number`, `ref_num`→`reference_number`; gateway_transactions `ref_num`; gateway_transaction_logs `method`→`request_method`; …" (09-12 confirms clean models/44 wired to `pubg_sell_clean`). The wont-do protected the legacy DB only; the same table name got renamed in the clean schema — no doc notes the asymmetry or that the user's "prod confirm" condition was later bypassed for the clean-schema copy.
