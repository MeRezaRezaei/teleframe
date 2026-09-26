# Subagent report `ses_f2f65457cffeP0582W6mDMfPFb`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 12) (@explore subagent)
- started: 2026-09-23T23:29:56Z
- messages: 18
- tokens in/out/reasoning: 79092/17708/0

---

Extraction pass 12 complete. Sweep evidence below.

**Overlap risk (informational, not goals):** both `.worktrees/g40-nxctrl` and `.worktrees/g41-frontend` modify `walletController.php`, `AdminFinancialService.php`, `WalletService.php`, and `routes/web.php` against main — merge conflicts imminent on those four; `SettlementService.php` is untouched by both lanes.

**Plane 5 honesty:** G51/G52/G53 all merged into main; `public/tour/` has 92 tracked files; parity suites `CommandsSurfaceParityTest`, `AdminPenaltyOverdraftParityTest`, `GiftAuthOnceParityTest` exist; 127 test files total.

**Plane 3 locks:** legacy GET_LOCK `verifyflow_` (HomeController:88) silently dropped on main — info-submit path, no money movement, G50 covers the gift seam. BotKyc/BotPay/AdminAction GET_LOCKs still present. Not a goal.

---

**NEXT GOAL: Restore WalletGuard + signed-amount parity in `SettlementService::processSettlement` (kasr)**

**Verbatim:** legacy `kasr()`: "محاسبه موجودی جدید — بینِ «رزرو» و «مصرف» ممکن است موجودی عوض شده باشد (خریدِ دیگری وسط آمده)؛ اینجا دقیقاً همان‌جایی است که کیف پول بی‌سروصدا منفی می‌شد" + `if (!WalletGuard::allows($balanceNow, $cachelog->pricepay, $noe != false)) return WalletGuard::message(...)`, and `$payevent = Auth::user()->cache - $cachelog->pricepay` (SIGNED). WalletGuard: "مسیرهای خودکار (خرید، مصرفِ رزرو، بات) → هرگز زیرِ صفر نمی‌روند."

**Why uncovered:** G53 fixed only `cpuadmin`/`debitUser` (admin path, arg-order). The audit-user reserve→kasr flow was never diffed: main `processSettlement` (SettlementService:44-47) does `$absolute = abs($tx->amount); $payevent = $wallet_balance - $absolute` — **guard gone** and **sign inverted** for the reachable cache<0 partial-wallet payer (legacy PricingController flow: `$paykasr = Auth::user()->cache` → NEGATIVE reservation price → legacy: −500+500=0; main: −500−500=−1000, doubled debt).

**Reachable (live routes):** PricingController::pay/callback (POST /price, fires on `paywithwallet || cache < 0`, both lines 180-195 and 461-475 legacy-parity), CourseController, UCController, ListingController, CustomRequestController — all `walletController::kasr` → `processSettlement`.

**Success criteria (hermetic, SQLite, push-OK — file untouched by G40/G41):**
1. Pending debit row (amount −2000), balance 1000 → kasr(noe=false) returns `WalletGuard::message` string (not 'ok'), balance unchanged, row stays `deposit_pending` (mirrors legacy rollback).
2. Negative-pricepay case: cpu(−500) → pending +500, balance −500 → kasr 'ok', balance 0 (legacy), NOT −1000.
3. noe=true (refund) bypasses guard (parity `allows()`).
4. Existing suites still pass (AccountPurchaseTest, AdminFinancialServiceTest, AdminPenaltyOverdraftParityTest, GiftAuthOnceParityTest, giftcharge, CommandsSurfaceParityTest).
