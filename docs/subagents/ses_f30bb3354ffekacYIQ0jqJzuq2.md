# Subagent report `ses_f30bb3354ffekacYIQ0jqJzuq2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G45 fix FinanceParityTest red (@general subagent)
- started: 2026-09-23T17:16:27Z
- messages: 23
- tokens in/out/reasoning: 131865/6892/0

---

**Reproduced failure:** `FinanceParityTest::get_buyer_username_resolves_guest_input` — "Failed asserting that null is identical to 'guest@example.com'" (FinanceParityTest.php:163).

**Root cause:** G37 (7ef2a984) changed `DepositService::getBuyerUsername` guest branch from `$reg->input('email') ?? $reg->input('username')` to namesite-gated `($reg->input('namesite')=='pubgen') ? email : username`. Since `checkdomainMiddleware` merges `namesite='pubg'` by default, a guest submitting only `email` resolves to null. Legacy truth (**code was wrong, not the test**): `origin/legacy/live-2026-09-09:app/Http/Controllers/OrderController.php:130-133` — namesite narrowing applies only to the authenticated branch; guest is `return $reg->input('email') ?? $reg->input('username');` always.

**Changed (code, not test):** `app/Services/DepositService.php:30` restored the namesite-independent guest fallback; kept the Auth-branch namesite gate (legacy-faithful). Added `// G45:` comment with legacy file:line evidence.

**Smoke:** `php artisan test --filter='FinanceParityTest|PaybuyInitiationParityTest|PayerAttributionParityTest|PayEntryPointParityTest'` → **37 passed, 0 failed** (FinanceParityTest alone 13 passed).

**Push:** commit `6c4b8612` on `g45-financefix` → pushed to `origin/g45-financefix` (PR: github.com/MeRezaRezaei/pubg-sell.ir/pull/new/g45-financefix). `token`/docs untouched.
