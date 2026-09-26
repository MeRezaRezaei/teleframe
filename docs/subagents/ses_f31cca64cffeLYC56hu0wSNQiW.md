# Subagent report `ses_f31cca64cffeLYC56hu0wSNQiW`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Next-goal extraction pass (@general subagent)
- started: 2026-09-23T12:17:46Z
- messages: 7
- tokens in/out/reasoning: 65846/2290/1170

---

**G32 — Close senior-tester #31: add composer audit + route:list sanity to CI and resolve the 3 live framework advisories (patched floor or documented triage)**

**Verbatim quote:** G19 report #31 — "No composer audit; no CI route:list sanity; .styleci.yml exists but never enforced" + standing 2026-09-21 11:15:17 "…proved by automated tests".

**Ledger state:** `docs/verbatim-goals.md:275-280` — `[ ]` **G32** open, Wave 32 opened 2026-09-23 by subagent `ses_f31d8d360ffeUXOHkEMK4IHfUK`; pass-counter note says two more empty passes needed after this (G32 is the current non-empty). Real commit `29c1ada5` opens it.

**Real-tree evidence:**
- `.github/workflows/ci.yml` — no `composer audit`, no `route:list` step anywhere (grep zero hits). CI has composer validate (ci.yml:30), install (:45), parallel lint (:48), phpunit (:56) only.
- `composer audit --no-interaction` **exits 1** (measured): 3 security advisories on laravel/framework — GHSA-crmm-hgp2-wgrp, GHSA-5vg9-5847-vvmq, GHSA-78fx-h6xr-vch4 (CVE-2025-27515) + 4 abandoned packages. Framework pinned `^8.75` (EOL line). CI is green today while carrying live advisories — exactly the #31 gap.

**Why actionable now:** purely local, in-contract, no RED_LINE touch. Work per the open criteria (verbatim-goals.md:278): (1) ci.yml gains `composer audit` + `route:list` sanity steps; (2) advisories resolved — prefer patched 8.x floor/triage; major bump only if mechanical + suite green, else document triage and gate audit to warn-not-fail with a ticket; (3) suite green via CI, `php -l` clean; (4) commit + push `main`. No deploy/live/MySQL/secrets. Not blocked, not operator-gated, no external-source dependency.

**Collision check vs closed goals:** composer bump touches `composer.json`/`composer.lock` + ci.yml — no overlap with G30 (config/ + app/ env→config homes), G31 (pay tests + tests/ only), G21/G22/G23/G25/G26 (routes/web.php + guards), G28/G29 (app/Services/Ai/). G15 removed deps earlier on different lines (phabel/dusk); no active writer is sitting on composer files.

**Also checked (NOT qualifying, honest record):**
- **G24** — ledger `[ ]` but the real tree already carries the work: both orphans deleted (amarMiddleware.php, SiteSettingsComposer.php absent) and `tests/Feature/OrphanDebtGuardTest.php` exists. Not open in the tree → per the verify rule it does not qualify.
- **G29/G28** `DB::table('(telgroups|buys|clashes|cachelogs|sbpayments|ucs)')` grep across `app/` = zero — closed claims hold.
- **G31 parked delta** — `rememberLinkAPayer()` confirmed real in legacy (legacy/live-2026-09-09:app/Http/Controllers/adminController.php:3563,3593,3619) and absent from current payA; recorded as a pass-2 intent-verification (pgsl not ported → may be intentional), not a ledger-open goal → not returned.
- **Parked P3** `env()` in database/seeders/DatabaseSeeder.php:25-26 (guard scans app/ only) — parked, not a goal.
