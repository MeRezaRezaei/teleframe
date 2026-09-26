# Subagent report `ses_f32e06277ffedXkrLX6ioYdKuw`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G27 rewire UC lane to uc_orders (@general subagent)
- started: 2026-09-23T07:16:36Z
- messages: 65
- tokens in/out/reasoning: 404217/54027/688

---

## REPORT BACK — G27 complete

**RED proof (− old code):** `php artisan test --filter=AiControlRoomUcRewireTest` → `3 failed, 2 passed`: happy-path `refund_uc` preview resolved nothing (`ucs` dropped), AdminLookup returned `…پیدا نشد`, DmFacts had no UC section. Unknown-id + pending-charge tests already passed (structural, not discriminators).

**Per-file (all in `app/`):**
- `AdminActionExecutor.php` — added shared `ucOrder(): ?UcOrder` (with `user`) + private `ucBuyerUsername()`; `previewRefundUc`/`execRefundUc` now resolve `Clean\UcOrder`, map `priceend→amount_paid`, atomic claim `charge_status Unknown→Failed` (matches `UcStaleCancel`), revert Failed→Unknown on failed refund. Persian messages byte-identical to legacy.
- `AdminGroupCommand.php` — `refund_uc` resolve reuses `AdminActionExecutor::ucOrder()`; buyer from `->user->username`.
- `AdminLookup.php` — UC order section reads `Clean\UcOrder` (`charge_status` via `getRawOriginal`, `idacc→account_id`).
- `DmFacts.php` — UC section queries `UcOrder` by `Clean\User::username`; status labels `charged→شارژ شد ✅`, `failed→رد/برگشت شد`, else در انتظارِ شارژ. Same labels as legacy.

**refundWallet:** `BotPay::refundWallet($phone, $amount, $marker)` → bool — signature unchanged; the internal `walletController::cpuadmin()` static call (PHP 8 Fatal that made every refund return false) is now an `app(...)->cpuadmin()` instance call.

**Guard:** 5/5 GREEN. **grep `DB::table('ucs')` in app/:** 0. **G18 lane `AiSupportControlRoomTest`:** 12 passed. **Full suite:** `801 passed, 4 skipped, 0 failures` (796 + 5 new). `php -l` clean on all touched files.

**Deviations:** none. Nothing committed; tree left dirty (only my 5 app files + new test; `docs/verbatim-goals.md`/`report.md` dirty are the other lane's — untouched).
