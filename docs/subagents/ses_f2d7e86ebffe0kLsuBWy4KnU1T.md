# Subagent report `ses_f2d7e86ebffe0kLsuBWy4KnU1T`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: G69-CAP push-analytics parity (@general subagent)
- started: 2026-09-24T08:21:35Z
- messages: 45
- tokens in/out/reasoning: 156650/29815/24

---

Mission G69-CAP complete. Report:

## What was wrong
Legacy `2026_analytics_push.sql` ships campaign-outcome columns (`push_subscriptions.last_sent_at`; `push_campaigns.admin/total/sent_ok/sent_fail`) that no clean migration ever created. The G40 `PushController` guards them with `Schema::hasColumn` → they never exist → the NX panel's campaigns table renders blank cells.

## Landed (base `8721f465`, commit `2a9bb541`, no push, no docs touched)
**Migration** `database/migrations/2026_09_24_000003_add_push_analytics_columns.php` (g64-cap style: guarded/idempotent, additive only, keeps the 60-table contract):
- `push_campaigns` + `admin` string(120) NULL, `total`/`sent_ok`/`sent_fail` int NOT NULL DEFAULT 0
- `push_subscriptions` + `last_sent_at` timestamp NULL

No name mapping needed — main's clean tables are also `push_campaigns`/`push_subscriptions` (migrations 000059/000060).

**Controller** `app/Http/Controllers/NextPanel/PushController.php:95-127,139-142`:
- Un-guarded stats write → direct `PushCampaign::update(['total','sent_ok','sent_fail'])` (legacy `ok / fail+gone / total` math)
- `admin` stamped at campaign insert from the logged-in admin (`$this->admin()->name`)
- `touchLastSent()` now a direct `last_sent_at` update; removed the `Schema` import
- Docblock updated to reflect the guaranteed columns

**Test** `tests/Feature/PushAnalyticsParityTest.php` (3 tests). Note: there's no `campaigns()` method — the campaigns list lives in `index()` (route `nxpanel.push.index`); the test asserts `viewData('campaigns')` + rendered pill cells.

## Verification
- RED: `3 failed` (hasColumns false; `no column named admin`; `admin null`) → GREEN: `3 passed` (schema exists; index renders `pill green">12` / `pill gray">3` / admin; send persists `sent_ok=3 / sent_fail=2 / total=5 / last_sent_at×3`)
- `php -l` clean on all 3 changed files
- Smoke filter (Push|NextPanel|NxPanel|SchemaContract|SchemaAsUsed|CleanSchemaNaming|PgwSchemaParity|AiOpsLane): **49 passed** — incl. `SchemaContractTest` 11/11 and `CleanSchemaNamingTest` (no allowlist needed: `admin/total/sent_ok/sent_fail/last_sent_at` aren't forbidden, table set stays 60)
- `--filter CleanDataLayer` suite: **28 passed**
- `git status` clean; provisioning (vendor/.env/storage) untouched by commit
