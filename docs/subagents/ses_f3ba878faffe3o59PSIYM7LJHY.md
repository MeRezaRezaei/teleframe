# Subagent report `ses_f3ba878faffe3o59PSIYM7LJHY`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Lift ir-150002 official text (@general subagent)
- started: 2026-09-21T14:21:05Z
- messages: 39
- tokens in/out/reasoning: 76231/34724/0

---

Done — lift complete. `docs/verbatim-goals.md` shows untracked pre-existing state; I never wrote to it or any forbidden doc, and ran no git mutations.

## Report

**YEAR pinned:** **۱۳۹۵**. Evidence: garbled title reads «قانون بودجه سال 150/9 1 کل کشور» (= OCR of «۱۳۹۵», the same slot where ir-150022's identity OCR'd as «1336» for ۱۳۹۶); bigram-dice vs clean captures: 0.608 (۱۳۹۵) vs 0.521 (۱۳۹۶); chunk 2 now reads «در سال 1395 سهم شرکت دولتی ... مصوب 4/12/1393».

**ARCHIVED URL (id_ mode):** `https://web.archive.org/web/2018id_/http://rc.majlis.ir/fa/law/show/967556` (Wayback capture 20190101210330, HTTP 200, title confirmed).

**LAW map entry:** `ir-150002` → url above, title «قانون بودجه سال ۱۳۹۵ کل کشور», `'split' => 'تبصره'` (ماده واحده + ۳۴ تبصره verified in capture).

**Ingest:** `law:ingest ir-150002 --flush --index` → **38 articles, 236 chunks**; `laws.source = webarchive`; garble `کشوور`/`1336` = **0**; year intact; store parity **truth 236 = qdrant 236 = meili 236**.

**Gates:** `php artisan test` 134/134 passed (993 assertions); `pint --test` passed; `phpstan` 0 errors. (WebArchiveSource subset 5/5.)

**Files changed:** `app/Domain/Law/Sources/WebArchiveSource.php`, `tests/Feature/WebArchiveSourceTest.php`, `tests/Fixtures/majlis-ir-150002-1395.html`, `database/database.sqlite`. No commits, no docs touched.
