# Subagent report `ses_f59953f5fffeHfaz2g1BJeOupO`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Fix ReferralSystemTest (@general subagent)
- started: 2026-09-15T18:53:29Z
- messages: 21
- tokens in/out/reasoning: 39282/13824/0

---

Done.

**Root cause**
`moarefregister()` still guarded on `Auth::user()->auth != 'true'` (moarefController.php:136). The L12 migration swap dropped the legacy `users.auth` column from the canonical schema, so the attribute is always `null` → the route always redirected to `affiliate` instead of `moaref`. The old (pre-port) test set `'auth' => 'true'` on the factory user; that column no longer exists, so the new test couldn't set it.

**Change**
`app/Http/Controllers/moarefController.php:131-138` — replaced the dropped-column guard with the documented clean mapping (`docs/p3-verify/auth-user-wallet.md`: legacy `ss='yes'/auth='true'` → `users.status == Active` on the clean mirror):

```php
if (!\App\Models\Clean\User::active()->whereKey(Auth::id())->exists()) {
    return redirect('affiliate')->withErrors('شما احراز هویت کردید')->withInput();
}
```

Uses `Clean\User::active()` (scope `status == UserStatus::Active`) on `pubg_sell_clean`, matching the mirror row the harness creates. No test files touched.

**Verification**
```
PASS  Tests\Feature\ReferralSystemTest
✓ moaref registration creates code
✓ moaref cookie creation
✓ moaref commission and user association
Tests:  3 passed
```
Sibling `ReferralLaneParityTest` also stays green (6 passed); `php -l` clean.
