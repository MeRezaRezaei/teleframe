# Subagent report `ses_f37875768ffeAaMHXuh9D2F5tW`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal after G14 (pass 1) (@explore subagent)
- started: 2026-09-22T09:35:45Z
- messages: 10
- tokens in/out/reasoning: 163079/11964/1157

---

All candidates verified in source. Findings:

- **ipe/smsir-php** — USED: `app/Services/SmsService.php:5` `use Ipe\Sdk\SmsIrService` (+ HttpFakeKit, NotifyParityTest). NOT removable (braintree-like ruling).
- **vielhuber/stringhelper** — USED: `apitranslatelanguageController.php` — 5 real `__::str_to_dom/dom_to_str` calls (lines 51/66/120/161). NOT removable.
- **phabel/phabel** — genuinely dead: only root requires it (`composer why` → "laravel/laravel dev-main", i.e. this repo), ZERO `Phabel\` refs in app/tests/resources, F1 package matrix already voted "drop phabel", vestigial `<extra>.phabel` + `allow-plugins` block.
- **laravel/dusk (dev)** — upstream of senior-tester's `_dusk/*` routes; `routes/` has 0 `_dusk` (auto-registered by DuskServiceProvider), no `browse(` usage anywhere, no DuskTestCase in CI, only stock scaffold `tests/DuskTestCase.php` + `tests/Browser/ExampleTest.php` + `phpunit.dusk.xml` tracked. Removable → kills `_dusk/*` routes.
- **secrets.php defaults** — already env-driven with intentional test-fake fallbacks; NotifyParityTest:85 depends on `'test-sms-ir-api-key'`. KEEP (re-rule with evidence).
- **.env.example vs config** — CLOSED: 180/180 config `env()` keys present (candidate (d) dead).
- graphify MED (not verbatim-backed), Bot/TeleFrame (gated), 09-03/04 (previously swept satisfied) — rejected.

---

**NEXT GOAL: G15 — Close port-guide queue #11: remove genuinely-dead deps (phabel, laravel/dusk + `_dusk` routes) and re-rule the rest with composer-verified evidence**

- **Verbatim slice**: 2026-09-21 15:11 senior-tester order ("act as seinior tester and find out all problems…") + report §mix ("Unused deps (…phabel)… Dead view/Dusk routes registered when app env allows (`_dusk/*`)… Test-placeholder defaults `config/secrets.php:16-50`") + standing 09-21 11:15:17 ("full refactor code clean code… proved by automated tests") + 09-22 north star. G14 explicitly deferred these: "→ leftover dependency-audit queue" (BACKLOG:7, guide #11).
- **Why un-covered by G1–G14**: G14 ruled only braintree; the other queue-#11 items were recorded open with owner "dependency-audit session". G1–G13 never touched composer require-dev or the Dusk scaffold.
- **Success criteria**: (1) `composer remove phabel/phabel` + strip `extra.phabel`/`allow-plugins.phabel/phabel`; (2) `composer remove --dev laravel/dusk` + `git rm` the 3 Dusk scaffold files (`tests/DuskTestCase.php`, `tests/Browser/ExampleTest.php`, `phpunit.dusk.xml`) with proof `php artisan route:list` shows zero `_dusk/*`; (3) re-rulings with file:line evidence — smsir USED, stringhelper USED, secrets.php defaults KEEP (NotifyParityTest:85 contract); (4) `composer validate` + dry-run install + full gate **752 passed / 4 skipped / 0 failures** (upward only), `php -l` clean; (5) guide queue #11 RESOLVED, BACKLOG/SESSION_STATE/CHANGELOG_AI updated; commit + push `main` (RED_LINES 2026-09-22: progress pushes authorized).
