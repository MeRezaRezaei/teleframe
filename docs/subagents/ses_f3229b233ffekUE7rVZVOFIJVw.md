# Subagent report `ses_f3229b233ffekUE7rVZVOFIJVw`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f322cb668ffef7LUmUs5V0xr0R`
- title: Vector B: flag-source cross-check (@explore subagent)
- started: 2026-09-23T10:36:09Z
- messages: 27
- tokens in/out/reasoning: 308009/40905/477

---

All reads complete. Here is the structured findings list.

---

# Flag-source cross-check — structured findings (attack vector B)

**Method:** grepped all `docs/` for unresolved indicators (453 hits) + resolution records (157); pre-excluded `docs/verbatim/` corpus; verified every named suspect against live code at HEAD `8f95b56` (suite 498 passed / 6 skipped / 3131 assertions). Repository untouched — read-only.

## 0. Live-defect verdict
**Zero LIVE-DEFECTs found.** Every flag that looked like a live defect resolves to (a) a doc row that no longer matches code, or (b) a known-adjudicated non-goal. The one code-side residue is cosmetic, documented, and behaviorally silent (`SubmitInteraction` still passes a dead key — see B-9).

---

## A. Named STEP-3 suspects — CONFIRMED `DOC-DRIFT-STALE-LIVE-TENSE`

| # | (file:line) | Quote | Evidence |
|---|---|---|---|
| A-1 | `docs/COMPLETE_GUIDE.md:127` | "S10 — ExamTelemetry (INTERACTION_VECTOR stream), telemetry service, cognitive debt. Proved." | g22 deleted `app/Models/System/ExamTelemetry.php` + table `exam_telemetry` (migration `2026_09_23_000001`); live stream = `LogTelemetry` + polymorphic `System\Telemetry`. Only refs to ExamTelemetry: `tests/Feature/DeadStackRetirementTest.php` + migration. |
| A-2 | `docs/COMPLETE_GUIDE.md:176` | "late-model shift → `System/ExamTelemetry`" (namespace list) | Same deletion. |
| A-3 | `docs/COMPLETE_GUIDE.md:179` | "IntelligenceOfficer, TelemetryService, ReviewQueueService, HandReviewSweepCommand" (architecture-action list) | `TelemetryService`+`ReviewQueueService` deleted (R1); same file `:294` self-records "CLOSED (R1 commit 2053214) — dead services TelemetryService + ReviewQueueService DELETED" → **internal self-contradiction at :179 vs :294**. (IntelligenceOfficer/HandReviewSweepCommand exist and are live.) |
| A-4 | `docs/research/12_cross_product_design.md:23` | P9 row "| LIVE (letter-decode broken) |" with components "ReviewGenerator? (ExamEngineService), ExamTelemetry, TelemetryController" | `ExamEngineService` deleted (wave-2), `ExamTelemetry` deleted (G22). Row describes a live surface with deleted components. |
| A-5 | `docs/research/12_cross_product_design.md:207` | B0.3 R13 DONE row: "`SessionQueueHydrator.php:43`" as a same-table unified reader | `SessionQueueHydrator` deleted (G22 2026-09-23); R13's other cited readers (`ReportController.php:31`, `IntelligenceOfficer.php:20`, `StartExamSession.php:90`, `UpdateExamAggregates.php:68,106`) all exist. |
| A-6 | `docs/RESEARCH_FINDINGS.md:154` | "`SessionQueueHydrator` filters `>= threshold` (`SessionQueueHydrator.php:44`)" — §2.1 two-writers analysis | Same deletion; present-tense. |

**All six share one root cause:** written pre-G22/pre-R1; the G22/R1 retirement passes annotated PMG §6/§7/§8 and 02_core_engine:50, but never touched COMPLETE_GUIDE (S10/§2/§3 lists), 12_cross_product P9/:207, or RESEARCH_FINDINGS §2.1. verbatim-coverage:1117 already catalogued "02_core_engine:51/:210 dead-stacks label stale" as doc-drift for the final report — these COMPLETE_GUIDE/12_doc/RESEARCH_FINDINGS rows are **new instances of the same drift class not yet catalogued**.

---

## B. Beyond-suspect orphans (verified against live code)

| # | (file:line) | Quote | Classification + evidence |
|---|---|---|---|
| B-1 | `docs/PROJECT_MASTER_GUIDE.md:158` | "**Services:** `ExamEngineService` (imports nonexistent `App\Models\ExamSession`), `ReviewCalculatorService` (...), `Exam/ReviewQueueService` (...), `Exam/TelemetryService`, `ExamEngine/ReviewSessionGenerator` (...)" | `DOC-DRIFT-STALE-LIVE-TENSE`. 4 of 5 files deleted (ExamEngineService + ReviewSessionGenerator wave-2; ReviewQueueService + TelemetryService R1); **`ReviewCalculatorService` EXISTS and is LIVE** (`HandReviewSweepCommand:48` → `generateQueueForUser`). The §8 header promises "zero callers — delete or resurrect deliberately"; the Support/Models lines got RETIRED strikethroughs (G22) but this Services line was left unannotated. |
| B-2 | `docs/PROJECT_MASTER_GUIDE.md:160` | "**Models:** … `ReviewQueue` (duplicate of `ExamReviewQueue`), `ExamInteractionLog`" | `DOC-DRIFT`. R13 made `ReviewQueue` the canonical model (ExamReviewQueue = thin alias); M5 made `ExamInteractionLog` the **live** canonical physics table (SubmitInteraction writes every interaction). Both labeled "zero callers" — false today. |
| B-3 | `docs/research/02_core_engine.md:51` | "`app/Services/Exam/ReviewQueueService.php` — **Dead code** (no callers)" | `DOC-DRIFT`. File deleted (R1); no RETIRED annotation on this row (only the sibling :50 SessionQueueHydrator row got the G22 strikethrough). |
| B-4 | `docs/research/02_core_engine.md:52` | "`app/Services/ReviewCalculatorService.php` — **Dead code**." | `DOC-DRIFT-MISMATCHES-CODE`. File exists and is wired: `HandReviewSweepCommand:48` + Dashboard flow (PrioritizationScorer, token-economy ratify per 12_doc:264). 12_cross_product:270 already corrects this ("`ReviewCalculatorService::generateQueueForUser` HAS a caller ✓") — the two research docs contradict each other. |
| B-5 | `docs/research/02_core_engine.md:53-54` | "`ExamEngineService.php` — Dead code…" / "`ReviewSessionGenerator.php` — Dead code." | `DOC-DRIFT`. Both files deleted (wave-2); rows lack RETIRED annotations. |
| B-6 | `docs/research/02_core_engine.md:93` | "text-highlight telemetry has the `ExamEventText` schema + `TelemetryService::record` (dead) but **no writer** in the current path" | `DOC-DRIFT` (light). `ExamEventText` model + `exam_event_texts` table still exist; **the "no writer" fact is still true** (only ref: dead `resources/js/calas/actors/highlighter.js`); only the dead-class parenthetical is stale. Substantive spec-gap #6 unchanged, still among the 11 genuinely-open §8 items. |
| B-7 | `docs/research/12_cross_product_design.md:258` | "11b: **2/2 CRITICAL + 10/12 MAJOR fixed · 2 unfixed** (#10 idempotency guards, #14 dual OCR prompt)" | `DOC-DRIFT`. #14 FIXED (ManagesOcrPrompt + `OcrPromptUnificationTest`); #10 FIXED (G16, COMPLETE_GUIDE:300). Same doc :268/:272 repeats both as unfixed. |
| B-8 | `docs/research/12_cross_product_design.md:259,270,272` | ":259 '1 PARTIAL (#2: … ExamBatchUpload ✗ still `app/public/batch-exams/`)' · :270 'NAMED REMAINING GAP: `TelemetryService` and `ReviewQueueService` are still dead… 129 pre-existing pint-dirty files' · :272 '…dead TelemetryService/ReviewQueueService · 129 pre-existing pint files'" | `DOC-DRIFT` (dated G12-era section superseded). R1 fixes #2 fully (private `app/private/batch-exams/` + sweep, verified `ExamBatchUploadController.php:21,62-69,188,199`); R1 deleted both services; COMPLETE_GUIDE:308 records whole-repo pint PASS (420 files). |
| B-9 | `app/Actions/Exam/SubmitInteraction.php:90,104,126` | writes `'user_exam_session_id' => $session->id` alongside `'exam_session_id'` | **Hygiene residue, NOT a defect** — matches 11a:184 M5 exactly ("legacy dual-write collapses onto it via the fillable": writer still emits both keys, fillable drops the dead one, column dropped by `2026_09_22_000002`). No test impact; documented. |

---

## C. HISTORICAL-BENIGN (dated archives — no action)

- `docs/research/05_intent_history.md:313,324,411` — dated 2026-09-15 "Historical Analysis"; :411's "(`ReviewQueueService.php`)" parenthetical references a deleted file, but the substantive claim (Smart-Bucket not implemented; simpler priority ordering used) remains accurate for `exam_review_queues`.
- `docs/research/10_preexam_guide_intent.md:81-82` — `exam_sessions`/`exam_telemetry` named only as 2025-12 migration-era context ("was born inside").
- `docs/verbatim-coverage.md:180` — Wave-6 ledger entry (dated wave history; Wave-6 already records the R1 deletions).
- `docs/research/01_data_layer.md:128,254,816,855,871,898,962,1075-1102,1134-1135` — permanent raw report per `docs/SESSION_CONTINUITY.md:19-20`; GAP #5 (`exam_sessions` duplicate) and #23 (PracticeSession FK) are superseded by G22 but remain unannotated — archival-by-design, flag as sugested annotation-only.
- Root fish scripts (`find-usage-of-lost-models.fish`, `preform-config-correction.fish`, `refactor-models.fish`, `remaining-model-fixes.fish`) — archive-era (Sep 15–21) one-time migration tools referencing only the pre-migration `App\Book\Models\ExamTelemetry`; targets gone → no-op today. Hazards if run: `preform-config-correction.fish` = `migrate:fresh` (destructive), `remaining-model-fixes.fish` = overwrites `UserFactory.php` + `dump-autoload`. PMG:169 already documents them as evidence, not tooling.

---

## D. RESOLVED-WITH-EVIDENCE (scan confirmations — flags were matched to resolutions)

- **11c #1** FIXED — `TelemetryController.php:30-36` `firstOrCreate` dedicated anonymous user (verified).
- **11c #2** FIXED (R1) — private staging + sweep; verified + pinned by `ExamAdminUploadHttpTest` (:77-80, :131-132).
- **11c #5 + G21** RESOLVED — exception hygiene: `PreexamGuideController:41` report + generic Farsi, `ExamController:79`, `BookPdfImportController:57,137`, `ExamBatchUploadController:195` all verified; pinned by `MissionControlErrorHandlingTest` + `CourseHubHttpTest`.
- **11c #4** FIXED (books.download route name, wave-62); **11c #8** FIXED (B2.6 m8); **11c #9** implemented DECISION (encrypted cast + `2026_09_22_000005`).
- **11a M5 #19** — fillable single `exam_session_id` verified (`ExamInteractionLog.php:15-27,36-43`); **M2** `Semester::questions()` hasManyThrough verified; **01_data_layer #18** `courses.semester_id` migration `2026_09_22_000001` verified.
- **G22** three retirees — only refs are `DeadStackRetirementTest` + migrations `2026_09_22_000002`/`2026_09_23_000001` (verified).
- **11a:70** (SessionQueueHydrator used-by) → R13; **11a:140** (PracticeSession dormant) → G22 — both resolved, rows lack RETIRED annotations (drift-lite, same class as B-3/B-5).

---

## E. KNOWN-OPEN non-goals re-confirmed (unchanged from the audits — flagged, not goals)

- **11c #3** `page_number` gaps: still open in code — `ExamBatchUploadController.php:166-174` still `continue`s on missing `$imagePaths[$pageIndex]`/missing `$path`, silently renumbering. Pre-filtered (admin/ops hygiene).
- **11c #7** dead middleware: `bootstrap/app.php:25` still aliases `no.cache` → `NoCache`, applied to no route; `TrustProxies.php` exists unwired. Pre-filtered (ops hygiene).
- Open spec gaps (unchanged, among the 11 genuinely-open §8 items): highlight-telemetry writer, dwell-time/three-strike, SMART-BUCKET, mastery status, B2.3 per-user gate.

---

## Recommendation for the next-goal extractor
- **No LIVE-DEFECT goal warranted** — nothing in the scan contradicts running behavior.
- The drift is contained and **catalogue-able as one docs-sync goal** (~30 lines across 7 files): retro-annotate COMPLETE_GUIDE :127/:176/:179, 12_cross_product :23/:207/:258-272, RESEARCH_FINDINGS :154, PMG §8 :158/:160, 02_core_engine :51-54/:93/:188, 11a :70/:140, and 01_data_layer GAP #5/#23 — per the verbatim-coverage:1117 precedent ("doc-drift catalogue … for the final report"). This matches how G22's doc pass was executed (commit 7819d80).
- The only code touch-point candidate is B-9 (`SubmitInteraction` dead-key residue) — cosmetic-only, suite-green; safe to leave.
