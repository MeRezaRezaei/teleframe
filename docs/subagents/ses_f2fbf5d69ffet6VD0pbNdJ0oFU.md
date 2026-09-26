# Subagent report `ses_f2fbf5d69ffet6VD0pbNdJ0oFU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Restore giftauthonce (G50) (@general subagent)
- started: 2026-09-23T21:51:31Z
- messages: 68
- tokens in/out/reasoning: 381604/46703/0

---

G50 complete. Both commits on `g50-giftauthonce`:

- `8629121f` `feat(g50): restore walletController::giftauthonce one-time 10k KYC gift`
- `3c967db0` `docs(brain): close G50 giftauthonce one-time KYC gift restore (gate 936/4/0)`

The bug: `giftauthonce` was deleted in the refactor but still called statically at `app/Services/VerifyAutoApprove.php:72` inside `catch (Exception)` — an undefined-method call throws `\Error` (not `\Exception`), so every wrapper (`BotController::webhook` → `BotSupportService` → `BotKyc::run`) crashed, stranding users in `await_kyc_card`. Restored with legacy-parity logic, key deviations:

- Lock: `Cache::lock('authgift_'.$username, 5)` instead of `GET_LOCK` (AdsAiReview idiom; sqlite has no GET_LOCK)
- Dedupe: `Clean\WalletTransaction` `note='بابت احراز هویت' ∧ amount>0` (G28 cachelog map, `noepay='+'`⇔credit)
- `cpuadmin` routed via `app(self::class)` because main's is instance-only; `is_string($res)` semantics kept
- `VerifyAutoApprove` untouched (comment-only); ControllerStandardsTest exclusion + baseline 213→215

Verification: new `GiftAuthOnceParityTest` 5/5 (incl. the original `\Error` frame — `reward()` no longer throws, gifts exactly once) — **full suite 936 passed / 4 skipped / 0 failures @232s**. Not pushed; root `token`, `called-methods.txt`, `defined-methods.txt`, and `world_cup_2026.blade.php` left unstaged.
