# Subagent report `ses_f3b8e7327ffeCjH3SOMnCd0UQm`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b91722cffeNTQUBlGZOXE8Si`
- title: Data layer audit (@general subagent)
- started: 2026-09-21T14:49:31Z
- messages: 61
- tokens in/out/reasoning: 90436/19611/0

---

Report: `/tmp/pubg-g5/data.md`. No repo files changed.

**P1** `DemoSeeder.php:345` (HEAD) writes `'completed'` to enum-cast `uc_orders.charge_status` (`UcOrder.php:40`, `UcChargeStatus` has no such case) → `ValueError` crash; working-tree fix `'charged'` uncommitted.

**P2**
- `DemoSeeder.php:33+` no APP_ENV gate; seeds 30 users w/ hardcoded `demo1234` + `demo-token-…` creds (:60,122,229,255) → prod `db:seed` fabricates data.
- `WcTeamsAndMatchesSeeder.php:20` truncates `wc_teams`/`wc_matches`; called by DemoSeeder (:22).
- `DemoSeeder.php:417` positional `array_search(Game::cases())` mislabels `bot_offers.game` (clan→PubgEn, othergames→Clan).
- `DatabaseSeeder.php:26` default `admin_secure_password` plaintext admin (:32,:45).

**P3**
- N+1: `hamsterkeyController.php:113-122` (`/show/data/hamster`): count+codes query per game; legacy `get_code_old` :66-79.
- `referral_logs.status` string vs `referrals.status` int-enum drift (`000013…:20` vs `000012…:17`).

Clean: 60 migrations == 60 contract tables, no conditional/guard anomalies in migrations; all model fillable/casts match live schema; storefront/WC indices properly eager-loaded.
