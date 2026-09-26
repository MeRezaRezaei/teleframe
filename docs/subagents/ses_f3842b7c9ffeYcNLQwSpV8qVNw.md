# Subagent report `ses_f3842b7c9ffeYcNLQwSpV8qVNw`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G12 tighten User fillable retry (@general subagent)
- started: 2026-09-22T06:11:05Z
- messages: 48
- tokens in/out/reasoning: 50658/31377/0

---

G12 complete.

**`$fillable`** (app/Models/Clean/User.php:42): `username, password, email, phone, first_name, last_name, referral_code, birth_date, national_code, bank_name, deposit_number, avatar, remember_token, email_verified_at`. Removed: the 14 privileged fields.

**Decision doc**: `docs/project_brain/USER_FILLABLE_TIGHTENING_DECISION.md` (legacy anchor quote, remove/keep + why, blast-radius audit, verification).

**Call sites converted** (→ `firstOrNew()`+`forceFill()`+`save()`, or direct property assignment + `save()`):
- `database/seeders/DemoSeeder.php:120`
- `tests/Unit/MarketplaceApiTest.php:28` (helper `createUser`, 6 sites)
- `tests/Unit/WalletCleanTest.php:23`
- `tests/Unit/WalletControllerTest.php:34`
- `tests/Feature/MergeSmokePathsTest.php:105`
- `tests/Feature/CpuSplitParityTest.php:282,292,309`
- `tests/Feature/FinanceParityTest.php:46`
- `tests/Feature/AdminFinancialServiceTest.php:34,349`
- `tests/Feature/AccountPurchaseTest.php:54,58`
- `tests/Feature/StorefrontParityTest.php:385,496`

**Guard test**: `ModelContractTest::test_clean_user_mass_assignment_rejects_privileged_fields` — `create(['username'=>'foo','wallet_balance'=>999999,'user_type'=>'Admin','card_number'=>'x','coins'=>999])`; asserts `username` set, privileged attributes unset on the instance, and persisted row falls back to schema defaults (0 / `'member'` / null).

**Verification**: `php -l` all 12 files PASS. Full suite **747 passed / 4 skipped / 0 failures** (746 baseline + 1 guard; 197s).

**Deviations**: (1) factories were NOT changed — Laravel 8.75 `Factory::makeInstance()` wraps construction in `Model::unguarded()`, so factory fixtures bypass `$fillable` regardless; only direct `create()`/`updateOrCreate()` needed conversion. (2) `Clean\User::where(...)->update([...])` OTP/gift paths bypass fillable via query builder — unaffected, verified. Tree left dirty, nothing committed.
