# Subagent report `ses_f332f00c4ffe8V4owb2VZq0rRX`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T05:50:44Z
- messages: 39
- tokens in/out/reasoning: 372512/16043/42695

---

Verification is decisive and the orphan pair is code-proven. Final verbatim-backed ruling before I emit the goal:

**The two true orphans (zero external refs, zero test pins, zero route alias, zero registration):**
- `app/Http/Middleware/amarMiddleware.php` — file exists, **ZERO** refs in Kernel / routes / tests / providers / config; not registered; **not** in any middleware group or alias.
- `app/View/Composers/SiteSettingsComposer.php` — file exists, **ZERO** external refs; **not** registered in `AppServiceProvider` (only `GlobalViewComposer` at `:69`); zero blade/views/tests consume it.

**The 6 "unrouted" `Admin/*Controller` are NOT orphans** (proxy-wired via routed `AdminPanelController` + pinned by tests: `AuthController`, `UserVerificationController`, `DiscountController`, `NotificationController`, `ReceiptController`, `CourseUcController` all referenced) → correctly **excluded** from the sweep.

**G1–G23 never touched either file** (verbatim-goals grep: 0 hits) and the senior-tester report (row #23, verbatim) names exactly `amarMiddleware` + `SiteSettingsComposer` in its orphan-debt cluster.

---

## NEXT GOAL: G24 — Orphan-debt sweep: remove `amarMiddleware` + `SiteSettingsComposer` (0-ref true orphans) + dead-code guard

**Verbatim slice**: south-slice from the standing senior-tester demand (corpus row: `2026-09-22-senior-tester-report.md` findings table #23 "Orphan debt — `app/old_Jobs/SendSmsJob.php`, unrouted `Admin/*Controller ×6`, **`SiteSettingsComposer`**, `TranslationService`, **`amarMiddleware`**, 4 Auth stub controllers"); `docs/p3-domain-map.md:241` lists `amar` route counters as middleware-wired (**doc-vs-code contradiction — code proves UNWIRED**); and the standing amber/north-star slice "reduce the mass of codes" + re-verified 2026-09-21 operator order ("find out all problems of our refactored project").

**Extraction trace**: G1–G23 all closed; the only senor-report orphan cluster not yet consumed by G-series is the two code-verified zero-ref files `amarMiddleware` + `SiteSettingsComposer` (explicitly named in report #23). Parity-frozen `SendSmsJob` and TranslationService (USED) are KEEP; the 6 unrouted `Admin/*Controller` are proxy-wired (NOT orphans — removal would break routes).

**Criteria (all verifiable in-source now)**:
1. `git rm app/Http/Middleware/amarMiddleware.php app/View/Composers/SiteSettingsComposer.php` — safe because grep proves zero external refs, zero test pins, zero Kernel/provider registration, zero route alias (nothing references them).
2. NEW guard `tests/Feature/OrphanDebtGuardTest.php` asserting: `class_exists(..., false)` scan shows zero unrouted/orphan classes remain (amarMiddleware + SiteSettingsComposer gone), so debt cannot silently regrow — mirrors the senior `ControllerStandardsTest` pattern.
3. Satisfy the standing senior-tester green contract: full suite **787 passed / 4 skipped / 0 failures** upward-only (i.e. ≥787/4/0, no `getnumbertogather` unbounded-get/N+1 regressions); `php -l` clean; `route:list` gate summary unchanged in route count (no routes removed — only dead non-routed files).
4. Parity: `tests/Feature/AuthCleanLaneTest`, `AdminParityTest`, `SiteSettingsParityTest`, `ControllerStandardsTest` all still green (site-settings/blade composer failure-mode unchanged — Composer was untested at BYTE level but zero-call-path, so deletion is drop-in-safe).
5. Commit + push; update `SESSION_STATE`, `BACKLOG`, `CHANGELOG_AI`, `verbatim-goals.md` (add G24), with the doc-vs-code contradiction (`p3-domain-map.md:241` claiming `amar` ACTIVE) explicitly resolved in the report.

**→ NEXT GOAL: G24 — orphan-debt sweep (amarMiddleware + SiteSettingsComposer, 0-ref true orphans, with dead-code guard) — confirm and proceed.** (Two west-check findings remain operator-owned/blocked: trust-proxies `*` + paystep/BNPL parity legs — out of the code-sweep contract.)</｜DSML｜parameter>
</｜DSML｜invoke>
</｜DSML｜tool_calls>
