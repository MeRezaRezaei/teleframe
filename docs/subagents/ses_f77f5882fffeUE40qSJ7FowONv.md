# Subagent report `ses_f77f5882fffeUE40qSJ7FowONv`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f781189adfferraTZNo2br7ubL`
- title: Lane A i18n + site settings (@general subagent)
- started: 2026-09-09T21:19:42Z
- messages: 110
- tokens in/out/reasoning: 238099/99499/0

---

Branch pushed (`refactor/inner-a-i18n` @ `c9ad0a67`). LANE A complete.

---

**LANE A — i18n + site settings · COMPLETE & PUSHED**

**Commits (base `1f9aa29e` → `c9ad0a67`)**
- `cd2f2a0f` — parity test freezing legacy behavior (`SiteSettingsParityTest` + frozen snapshot)
- `532beef9` — extraction: thin controller + `SiteSettingsService` + dictionaries
- `c9ad0a67` — contract request `contracts/a-needs.md`

**Behaviors**
- `languageController.php`: **1292 lines → 17 lines** (two thin delegates). **A4 gate `<150`: PASS** (17).
- `SiteSettingsService` (new, 498L): `defaults()` frozen snapshot, `fallbackRecord()`, `forSite()` — preserves legacy merge order exactly (defaults → DB merge → host ids → pubgen rollup → chooseoffer discounts → dict) + runtime `:price` substitution for `textsofcourses_youtube['7_3']`.
- Dictionaries: **`resources/lang/fa/site.php`** (466L/283 keys) + **`resources/lang/en/site.php`** (364L/284 keys). L8 resolves from `resources/lang`, so files live there (not root `lang/`) — flagging the path relocation for MERGE.
- `SiteSettingsComposer` mirrors `GlobalViewComposer`; **unwired by design** (swap is a MERGE step).

**Parity & gates**
- `SiteSettingsParityTest`: **7/7** (snapshot, fa/en dict oracles, DB-override+null quirk, chooseoffer, fallback record, runtime price key). Consumers `AccountPurchaseTest` + `LegacyCmsParityTest`: 13/13; targeted sweep **20/20**.
- Full suite (`--filter` excluding die-causing `PaymentRouterTest`): **Errors 1, Failures 6 — byte-identical to pristine baseline** (verified via `git stash` A/B). Madeline diff EMPTY, route count **178**. Working tree clean.

**Flagged for MERGE (pre-existing, out of Lane A ownership)**
- Suite **dies mid-run** at `PaymentRouterTest` (legacy `die()` after backpay echo) with misleading `exit 0`; tests after it never execute in a plain full run.
- Baseline failures: `ReferralSystemTest` error (missing `$var_infor` view prop), `AdminFinancialServiceTest` HMAC, `ListingTelegramParityTest` edit-sold, `TelegramAutomationTest` ×4.

**Contract `contracts/a-needs.md` (→ P0)**: sort option→`label_key` in `config('listing.sorts')`; confirm `config('site.contacts.phone')`/`email`/`backlinks.tokens.main`; new env-only `config('site.telegram.owner_handle'|'channel_id')` — **live telegram handles/channel ids currently inside the dictionaries are flagged env-only (YES)**, never to remain committed values.

**Environment caveat (matters to every lane + MERGE)**: the worktree originally **symlinked `vendor/` → main checkout**, so tests silently ran against the MAIN app (legacy controller!) and the shared vendor keeps being churned by parallel lanes (platform now requires **PHP ≥8.4.1**). I replaced it with a **local vendor copy** + `composer dump-autoload --optimize` so Lane A tests now run against the real refactor. **Use `php8.4` for all artisan/test/composer commands in this worktree.** The `composer.lock` is internally inconsistent for any single PHP (root `^7.4`, phabel `<8.2`, dawson `^7.0`) — do not run full `composer install`/`update` here until P0 reconciles it.
