# Subagent report `ses_f319bbbb0ffeDNYVbOOs0NFtrn`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G34 fix paybuy $buyer (@general subagent)
- started: 2026-09-23T13:11:12Z
- messages: 15
- tokens in/out/reasoning: 112987/15082/1393

---

Done. 

**RED proof:** `ErrorException: Undefined variable $buyer in app/Http/Controllers/OrderController.php:72` → response 500 (`assertStatus(200)` vs 500 at PaybuyInitiationParityTest.php:96). 3 failed / 1 passed before fix.

**Bind decision:** `app/Services/SettlementService.php:66,72,82` — `processOrderPayment($account, User $buyer, ...)` reads **only `$buyer->username`** (HMAC base + `buyerUsername`), never `->id`, never saves. It's the sole caller (grep = 1 call site). Legere's `paybuy` used the `$username` string in pgsl_jvhesrlh + initiatePayment. Bind = `new User(['username' => $username])` — always equal to `$username` (auth/guest/pubgen-email), zero DB writes, so the guest auto-register adds exactly one row. Mirrors `UcStaleCancel`'s existing ephemeral-User bridge pattern.

**Change:** 3-line bind + `// G34: resurrect $buyer binding (legacy used $username string)` at OrderController.php:51-53. Lines 72/81/88 (`processOrderPayment`, `pgsl_jvhesrlh => $buyer->username`, `initiatePayment($pricepay, $buyer->username, $reg)`) now resolve.

**Guard:** `tests/Feature/PaybuyInitiationParityTest.php` — 4 hermetic tests (Http::fake, clean sqlite, `actingAs` for auth):
- `test_guest_paybuy_sets_legacy_session_and_renders_gateway_form`
- `test_authenticated_paybuy_uses_auth_username`
- `test_missing_username_redirects_back_with_errors_unchanged`
- `test_guest_paybuy_registers_guest_exactly_once`

**Results:** guard `4 passed`; smoke `21 passed / 0 failed` (PaybuyInitiationParityTest|PayEntryPointParityTest|PayerAttributionParityTest).

**git status:** `M app/Http/Controllers/OrderController.php`, `?? tests/Feature/PaybuyInitiationParityTest.php` (mine); `M docs/verbatim-report.md` + `?? token` pre-existing, untouched. Not committed.

**Deviations:** (1) RED surfaced as ErrorException (Laravel handler converts the undefined-var warning) rather than a bare `TypeError` — same root cause, 500 proof captured. (2) Test (d) uses a count-delta vs. absolute 1 because the Listing factory auto-creates a CleanUser. `php -l` clean on both files.
