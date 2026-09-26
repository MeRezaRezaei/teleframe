# Subagent report `ses_f2e03eaf8ffeJjtPGabGMmnaIZ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07fc79ffeKOWwvNIiw6Z3Bc`
- title: Compare seeders + factories (@general subagent)
- started: 2026-09-24T05:55:53Z
- messages: 10
- tokens in/out/reasoning: 18295/2996/0

---

**Legacy seeds (`DatabaseSeeder.php:16`)** — empty (commented `factory(10)` line), so it creates **nothing**.

**Legacy `WcTeamsAndMatchesSeeder`** — 48 `WcTeam` + 72 `WcMatch` rows hardcoded (`teams` array :22, `$matches` :95, `WcTeam::create` :86, `WcMatch::create` :182).

**Main**
- `DatabaseSeeder.php:28-55` → cms **or** admin_users row (SUDO_ADMIN_EMAIL), then calls `InformationSettingSeeder` (:57).
- `InformationSettingSeeder.php:33-58` → P1 rows (`coursesport`/`portaway`/`Aportaway`) + `SiteSettingsService::defaults()` (updateOrCreate by `setting_key`, section "1").
- `WcTeamsAndMatchesSeeder.php:29-48` → same WC data now sourced from `WorldCupEdition` dataset (per `2026.php:5`: "48 teams + 72 group matches").
- `DemoSeeder` → 30 users (:82), UC products, courses, ~96 listings, purchases, wallet txns, UC orders, bots (settings/offers/chats/subgroups), discount codes, referrals, 5 Pages (:515-519), comments, WC profiles+prediction, SB payments, receipts. **No factories, no gateways.**

**Gaps vs legacy:** none — legacy seeded only WC data, which main preserves. Neither tree seeds Bnpl/Pgw gateways (factories exist: `Clean/BnplGatewayFactory.php`, `PgwPartnerFactory.php`).

**Factories:** legacy `UserFactory` = stock `name/email/password/remember_token`. Main top-level adds `username`, drops `name` (`UserFactory.php:18`); `Clean/UserFactory.php:16-44` = full fields (phone, coins, sms_attempts, wallet_balance).
