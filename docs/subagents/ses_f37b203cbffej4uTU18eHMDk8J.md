# Subagent report `ses_f37b203cbffej4uTU18eHMDk8J`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G12c review sorter+governance (@general subagent)
- started: 2026-09-22T08:49:09Z
- messages: 42
- tokens in/out/reasoning: 192453/24642/2606

---

## G12c DONE

**Shipped:**
- **B0.3 R11** — `hand:review-sweep {userId?}` (`app/Console/Commands/HandReviewSweepCommand.php:33,48`) WIRES the previously-dead `ReviewCalculatorService::generateQueueForUser`; weights intact (fatal 300 / shock 200 / wrong 100). Rows persist through the same canonical `ReviewQueue` writer `UpdateExamAggregates` uses. Fixed 4 missing-import bugs from the model swap.
- **B0.3 R13** — `ExamReviewQueue` collapsed to a thin alias (`app/Models/Exam/ExamReviewQueue.php:15`); `ReportController:31` + `IntelligenceOfficer:20` (+ 3 readers) all read `ReviewQueue`.
- **B2.6 m8** — admin email single source: `config/auth.php:32`, read by both `AppServiceProvider:27` and `TelescopeServiceProvider:55`.
- **B2.6 m4** — route `admin.books.download` (was `admin.admin.books.download`), call sites updated.
- **B2.6 m9** — AI-profile `api_key` `encrypted` cast (`UserAiProfile.php:26`) + text-widening migration 000005; reads back decrypted.
- **/token** throttled (`routes/web.php:206`, `throttle:20,1`); JWT mechanics untouched.

**Tests (+10):** `HandReviewSweepCommandTest` (6: weights/ordering, all-users sweep, truthful exits, dual-model equality via live writer); `AdminIdentitySingleSourceTest` (2); encrypted-at-rest (AiProfileHttpTest + 3 re-pinned in AiProfileSettingsHttpTest + FrontendAuthSeamRenderTest); throttle (ApiTokenSeamTest). Pint clean on all touched files.

**Suite:** 405 passed / 4 skipped / 2721 assertions (baseline 395/4/2645). Meili flake risk unchanged (pre-existing). G12c marker appended to `docs/research/12_cross_product_design.md`.
