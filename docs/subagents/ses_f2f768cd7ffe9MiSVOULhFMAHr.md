# Subagent report `ses_f2f768cd7ffe9MiSVOULhFMAHr`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 11) (@explore subagent)
- started: 2026-09-23T23:11:03Z
- messages: 34
- tokens in/out/reasoning: 32794/23760/0

---

**NEXT GOAL: G53 restore admin-penalty `allowNegative` wallet debits (bot lane byte-parity)**

**Verbatim slice** — employer requirement, `app/Services/WalletGuard.php` (legacy, live):
> «کیف پولِ مشتری نباید منفی بشه؛ اختلافِ قیمت را باید پرداخت کند. ولی یه زمانی هست که کاربر جریمه می‌شود یا اتفاقی می‌افتد که ما باید منفی کنیم.» … «اقدامِ دستیِ ادمین (جریمه، تسویهٔ بدهی) → با `$allowNegative=true` مجاز است.»

Main's own intent, `app/Services/Ai/AdminActionExecutor.php:206-209`:
> `// allowNegative=true چون این دستورِ صریحِ ادمین است (جریمه/تسویهٔ بدهی).` → `$r = walletController::cpuadmin($amount, $desc, $credit, $phone, false, null, false, true);`

**The drift (byte-proven)**: Legacy `walletController::cpuadmin` signature is 8 params `($price,$description,$noe,$username,$gifttoall=false,$receipt=null,$notifyUser=true,$allowNegative=false)`; legacy `AdminActionExecutor.php:197` passed `…false,null,false,true` → WalletGuard allowed the admin debit to drive balance negative, transaction logged. **Main** `walletController.php:42` shrunk cpuadmin to 6 params (dropped `$notifyUser`, `$allowNegative`) and `execWallet` runs a pre-guard (`walletGuard` lines 173-174) that rejects `debit > balance` with «موجودیِ کاربر کمتر از مبلغِ کسره؛ کسرِ بیش از موجودی رد شد». The trailing `false,true` in main's identical-looking 8-arg call are silently ignored by PHP, so the documented admin جریمه/تسویه بدهی path can never execute. `grep WalletGuard app/` = 0 — the rule lives nowhere on main.

**Why uncovered**: Passes 6-10 swept controllers/methods/session/columns; G45b "finance regression" covered only EnvContract/telegram guards — `git log -S allowNegative` shows no fix since G18 port; zero tests exercise execWallet debit-over-balance (`grep "کسرِ بیش از" tests/` = none). Planes 1-3 clean (TrackVisitor byte-pair OK incl. nx_online writes; 9 legacy ctors moot — 6 scaffold 1:1, hamsterkey preserved, moaref main-side relaxation; headers byte-identical — `streamMedia` is `writevideoimage` verbatim, `getMedia` matches `getimagevedio` incl. 404/206). Plane 4's other named paths (MadeLine refund, UC refund, BnplCharge) verified arg-order-identical.

**Success criteria** (hermetic, push-OK, no live/MySQL/secrets):
1. RED: `AiControlRoom*`-style test — bot admin wallet debit `amount > balance` currently returns «کسرِ بیش از موجودی رد شد»; assert it must succeed legacy-parity.
2. GREEN: `walletController::cpuadmin` regains `$allowNegative` (restore 8-param signature or pass-through flag); `execWallet` honors it for explicit admin penalty — negative `wallet_balance` on `Clean\User` + `wallet_transactions` row + `ok:true` + `user_msg`.
3. No regression: automatic lanes (cpu/kasr/auto-refund) still refuse overdraft.
4. Gate: full suite green; grep-zero for the «کسرِ بیش از» dead-end on the admin lane.

Plane 5 sanity: `grep '^-' | grep -c 'function '` = 728 removed controller functions (matches 542-method sweep + ruled-dead); legacy 250 `Route::` vs main 252 live (superset; G40 nxpanel routes held on branch, 0 in HEAD — explained).
