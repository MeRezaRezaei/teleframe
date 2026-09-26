# Subagent report `ses_f65c33fd8ffeGuqMxv4H5u5Bn0`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit test completeness (@general subagent)
- started: 2026-09-13T10:07:47Z
- messages: 25
- tokens in/out/reasoning: 38073/24839/0

---

# Test-Coverage Audit — `refactor/inner-laravel-clean» @ 3724bcf6

## (a) Full-suite totals
```
OK (523 tests, 2510 assertions)   Time: ~75s   Exit code 0
```
The **523 claim is literally true** on this checkout. 68 test files (44 Feature + 24 Unit). Raw-declaration census: 412 `test_*` methods + 117 `@test` docblocks (overlap/duplicates explain ≠523; executed count is authoritative).

## (b) Per-file isolated runs (all via `vendor/bin/phpunit <file>`)

| File | Tests | Result |
|---|---|---|
| tests/Unit/P3WalletCleanTest.php | 8 | PASS |
| tests/Unit/UcCourseCleanTest.php | 15 | PASS |
| tests/Unit/P3PaymentCleanTest.php | 7 | PASS |
| tests/Unit/FakesSmokeTest.php | 14 | PASS |
| tests/Unit/WalletControllerTest.php | 5 | PASS |
| tests/Unit/P3PaymentApiTest.php | 10 | PASS |
| tests/Unit/UcServiceConfigTest.php | 4 | PASS |
| tests/Unit/KycGatewayTest.php | 4 | PASS |
| tests/Feature/AccountPurchaseTest.php | 3 | PASS |
| tests/Feature/FinanceParityTest.php | 13 | PASS |
| tests/Feature/PaymentRouterTest.php | 3 | PASS |
| tests/Feature/SamanProxyParityTest.php | 4 | PASS |
| tests/Feature/StorefrontParityTest.php | 10 | PASS |
| tests/Feature/PgwParityTest.php | 7 | PASS |
| tests/Feature/RubikaCryptoParityTest.php | 6 | PASS |
| tests/Feature/SendSmsJobTest.php | 3 | PASS |
| tests/Feature/BotServiceFullBehaviorTest.php | 36 | PASS |
| tests/Feature/BotSupportServiceTest.php | 36 | PASS |
| tests/Feature/BotInviteRoutingTest.php | 3 | PASS |
| tests/Feature/BotInviteParityTest.php | 3 | PASS |
| tests/Feature/KycSubmissionTest.php | 2 | PASS |
| tests/Feature/BahamtaGatewayTest.php | 3 | **FAIL (2 failures) — order-dependent** |
| tests/Feature/InternationalPaymentTest.php | 2 | PASS |
| tests/Feature/ListingPostParityTest.php | 4 | PASS |
| tests/Feature/ListingCaptionParityTest.php | 4 | PASS |
| tests/Feature/ListingTelegramParityTest.php | 3 | PASS |
| tests/Feature/LivePushParityTest.php | 2 | PASS |
| tests/Feature/ScrapeParityTest.php | 7 | PASS |
| tests/Feature/HamsterParityTest.php | 10 | PASS |
| tests/Feature/HamsterKeyTest.php | 4 | PASS |
| tests/Feature/NotifyParityTest.php | 20 | PASS |
| tests/Feature/PythonLogParityTest.php | 1 | PASS |

**Proof of Bahamta order-dependence** (shared `:memory:` DB): `phpunit FinanceParityTest BahamtaGatewayTest` → both OK; `phpunit BahamtaGatewayTest FinanceParityTest` → 2 failures (`test_verify_handles_success_response`, `test_verify_handles_failure` — `/pay/a` renders the plain HTML page instead of the verify branch). It only passes when a prior suite leaves committed rows (RefreshDatabase only wraps *some* classes; the in-memory DB is shared PID-wide).

## (c) Invariant → test mapping

| # | Invariant | Verdict | Asserting test(s) actually passing |
|---|---|---|---|
| 1 | Wallet reserved@buy, deducted@fulfillment | **PARTIAL** (matrix said COVERED) | `WalletControllerTest::test_kasr_finalizes_pending_transaction` (hold→settle ledger) + `::test_kasr_prevents_double_spending`. **Not covered:** buy-time `WalletGuard::reserve` (no test touches it), and the flow test `AccountPurchaseTest` runs with `$walletPrice=0` — no balance assert. |
| 2 | Lazy fulfillment + FA/EN translations | **PARTIAL-strength** (matrix said COVERED) | `AccountPurchaseTest::test_successful_purchase_fulfillment` (ad→Sold, Purchase row only after callback). **No test** calls `fulfillListing`/`fulfillOrder` or asserts an FA/EN string. Matrix concedes note-3 but keeps COVERED. |
| 3 | 60 UC / 24h | COVERED ✓ | `UcCourseCleanTest::test_check_daily_limit_{under_limit,at_limit,non_60_uc_always_allowed}` |
| 4 | UcStale auto-cancel | GAP ✓ | **No test file.** `tests/Unit/UcStaleTest.php` absent |
| 5 | Phone red line | GAP ✓ | **No test.** `tests/Unit/Ai/RedLineFilterTest.php` absent |
| 6 | AI ad review pipeline | GAP ✓ | **No test**; AdGuard/AdsAiReview absent |
| 7 | PGW HMAC + X-PGW-Key | PARTIAL ✓ | `PgwParityTest` (7 tests) is a **self-contained re-implementation** of the JS contract with frozen vectors — it executes zero app code; `test_pgw_callback_surface_absence_lock_PARITY_GAP` asserts the controller does NOT exist. `P3PaymentApiTest` covers model scopes only. |
| 8 | Saman redirect+cookie+verify | COVERED ✓ | `PaymentRouterTest` (3) + `SamanProxyParityTest` (4) |
| 9 | UC/pricing via UCService/PriceBook | PARTIAL ✓ | `UcServiceConfigTest` (4) + `UcCourseCleanTest::test_get_uc_price_from_product_table`; `PriceBook` absent. |
| 10 | Typa entitlements/Zibal | SKIP ✓ | `typa_root/` exists at `/var/www/pubg-sell.ir/typa_root` (no public symlink on this branch); out of `app/` scope, zero tests. |
| 11 | Bot KYC/escalation/DM | PARTIAL ✓ | Registry/marketing flows (36 `BotServiceFullBehaviorTest` tests) covered; KYC step-machine, `DmIdentity/DmState` absent. 2 parity-bug locks present. |
| 12 | World Cup 2026 | GAP ✓ | **No test**; WcMatch/WcAdminController/seeder absent |

**DOC BUG (missing referenced tests):** `LEGACY_BUSINESS_LOGIC.md` §2 cites `tests/Unit/UserNotifyTest.php::test_wallet_debit_is_worded_as_a_deduction` as evidence for #1 — **not on disk anywhere** (grep). Its §8 #4 `UcStaleTest` and §4 `RedLineFilterTest` are also absent, but the matrix *does* flag those two as GAP, so only the UserNotifyTest reference is un-flagged.

## (d) Matrix-claim vs reality mismatches
1. **BahamtaGatewayTest** (listed COVERED for deposit gateways) is order-dependent — fails standalone, passes only in-suite. Its `/pay/a` assertions are not independently valid.
2. **Invariant #1 COVERED is overstated** — ledger-level hold/settle covered, buy-time reserve not; legacy-cited witness test absent.
3. **Invariant #2 COVERED is overstated** — no FA/EN translation assertion anywhere (matrix itself concedes note-3).
4. **Matrix tally line is internally inconsistent** — "COVERED 5 (…#7-partial), PARTIAL 2 (#7,#9)" double-counts #7. True: **COVERED 4 / PARTIAL 3 (#7,#9,#11) / GAP 4 (#4,#5,#6,#12) / SKIP 1 (#10)**.
5. **COVERAGE_REPORT is stale** — claims 509 tests/2446 assertions; suite is now 523/2510 (+14 tests +64 asserts).
6. No mismatches on the GAP/SKIP rows — every "absent" claim verified correct; every new-test count (§5) matches disk.

## (e) Coverage numbers
Run **fails exactly as COVERAGE_REPORT caveat predicts**: tests pass (523/2510) but PHPUnit fatals on `app/Http/Controllers/visitorContorller.php` — `Trait "Shetabit\Visitor\Traits\Visitor" not found` (only `shetabit/multipay` installed; `shetabit/visitor` is not). `phpunit.xml` has `processUncoveredFiles="true"`. Per instructions I did **not** edit the file, so **current coverage could not be measured**. The claimed 45.60% (lines, 4182/9172) was produced with that toggle set to `false` at 509 tests → **not reproducible on the committed config, and it pre-dates 14 tests**. A whole-`app/` denominator run would be lower than 45.60%.

## (f) Uncovered-areas (real GAPS with entry points)
1. **UcStale auto-cancel** — no test, module absent (legacy `app/Services/UcStale.php`, `UcStaleCancel.php`, `UcCancelStale` command).
2. **Deposit gateway-A callback `/pay/a`** — the *only* test is BahamtaGatewayTest, which **fails standalone** (order-dependent). Entry: `routes/web.php:406` → `PaymentController::callbackA` → `AdminFinancialService::handleGatewayACallback:234` → `DepositService::handleGatewayACallback:71`.
3. **Bnpl drivers** — no test, `app/Bnpl` absent.
4. **FinanceReport math** — no test, `app/Services/Finance/FinanceReport.php` absent.
5. **World Cup 2026** — no test, module absent.
6. **MadeLineProto internals** — no test; `app/MadeLine/MadeLineProto.php` exists, 0% covered (matches report 0/971).
7. **PGW controller write paths** — controller/`/pgw*` routes/NextPanel absent on clean branch; only absence-lock test.
8. **AdGuard/AdsAiReview** — no test, module absent.
9. **NX panel (NextPanel)** — no controllers, no tests, no routes.
10. **typa JWT/ECDSA** — out of `app/` scope (documented SKIP); genuinely zero tests in this checkout.
11. **Rubika raw-curl transport** (`RubikaPHP`) — SKIP, 0/217. On the flip side: **Rubika crypto is COVERED** — `RubikaCryptoParityTest` exists and passes (6 tests).

## (g) Verdict
The "523 tests covering all business logic" claim is **not accurate**. The suite number is real, and the matrix is honest about most of its own gaps — but the headline overstates completeness: **4 of 12 invariants are true GAP, 3 are PARTIAL, and 2 COVERED rows (#1, #2) overreach** (buy-time wallet reserve and FA/EN fulfillment translation are unasserted, and the LEGACY doc's witness test for #1 doesn't exist on disk). Independently: **BahamtaGatewayTest is order-dependent and fails in isolation**, and the reported 45.60% coverage is not reproducible on the committed config.

**Priority-gap list:**
- **P0** UcStale auto-cancel (#4) — stale orders never auto-cancelled, money/audit risk; RedLine privacy (#5); Bot dispatcher bug-1 (webhook fatals on any non-`/start` command — documented, locked but unresolved).
- **P1** World Cup (#12) if live in 2026; AdGuard (#6) ad-publish safety; PGW real write-paths if partners are live; `/pay/a` (Bahamta) — fix the order-dependent test first so the callback actually has a valid guard.
- **P2** FinanceReport, Bnpl, MadeLineProto, NX panel, typa, SendSmsJob dormant body (matrix note-4), Bot lottery winner-always-blocked bug (bug-6).

Bosch is real; "complete" is not. Any "MV P complete" claim should stay blocked until the P0/P1 list lands.
