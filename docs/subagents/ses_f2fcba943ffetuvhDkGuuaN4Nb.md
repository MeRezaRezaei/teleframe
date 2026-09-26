# Subagent report `ses_f2fcba943ffetuvhDkGuuaN4Nb`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 5) (@explore subagent)
- started: 2026-09-23T21:38:06Z
- messages: 90
- tokens in/out/reasoning: 272869/58811/0

---

All verification complete. Final answer:

---

**NEXT GOAL: Restore `walletController::giftauthonce` — one-time 10,000-toman KYC gift (breaks bot approval flow on main)**

**Verbatim:** «the goal this time is the full app working the same using new codes refactored both front and back» (`docs/verbatim/2026-09-23-final-round-mission.md`).

**Why uncovered (extraction rule 2 — behavior drift on shared controllers):**
- Legacy `walletController::giftauthonce($username)` (GET_LOCK `'authgift_'.$username` → cachelog dedupe `'بابت احراز هویت'`/`+` → `cpuadmin(10000, 'بابت احراز هویت', true, $username)`) was **deleted on main** — `git diff origin/legacy…HEAD` shows `-static function reserve` and `-static function giftauthonce`.
- But the call survives: `app/Services/VerifyAutoApprove.php:72` (`walletController::giftauthonce($user->username)`) inside `catch (Exception $error)` — which **cannot catch it**: undefined-method calls throw PHP `\Error` (verified: "NOT-caught-by-Exception; Error: Call to undefined method"). Every wrapper in the chain (`BotController::webhook` :44, `BotSupportService::handleUpdate` :94, `BotKyc::run`) catches only `\Exception` → the `Error` escapes raw.
- Live reach: `POST /bot/webhook` (web.php:628) → `BotSupport::handleCustomer` → `kycCardStep` (BotSupport.php:1555) → `BotKyc::run` (autoApprove → `reward($user)` :190). Result on main: crash before `DmState::clear($userId)` and before the "✅ هدیهٔ ۱۰هزار تومانی…" reply → **user stuck in `await_kyc_card`, no gift, no confirmation**. Legacy: full success. Same input, different output — real drift.
- **Unassigned:** not closed-G items (G37/G44 closed; G45 finance closed). Not G40 (NX ctrl; its inventory flags VerifyAutoApprove.php as GAP but lane scope = panel controllers). Not G41 (frontend/public). Both worktrees' walletController lack `giftauthonce` too (`grep -c` = 0) — no lane is porting it.

**Success criteria (hermetic, no live/MySQL/secrets):**
1. `walletController::giftauthonce()` restored on main matching legacy semantics (lock + one-per-life dedupe + 10k gift).
2. Test: `VerifyAutoApprove::reward($user)` with DemoSeeder user → exactly one `cachelog` row `+10000`/`'بابت احراز هویت'`, no throw; second call → no double-gift.
3. Bot-KYC path (reward→reply) completes and clears DmState. Run suite green.

**Ruled-dead along the way (all legacy-dead, do not propose):** all 10 route orphans (MadeLine stubs, sendaccount/findnamekhoob/postraisi — methods never existed in legacy controllers; Braintree `payment/process`+testpay — facade never registered in legacy either); cross-lane `/charge`, `verification.resend`, `/f061…delete-request` (commented/stub). No other called-but-missing methods (sweep of all static `X::method` calls vs defined functions = only `giftauthonce`).
