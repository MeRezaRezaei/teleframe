# Subagent report `ses_f324811caffeuzZ1WYx489YHao`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 2 after G21 (@general subagent)
- started: 2026-09-23T10:02:58Z
- messages: 21
- tokens in/out/reasoning: 108198/41092/32

---

All adversarial checks are complete. Item-by-item cross-check of the 02_core_engine:210 dead-stack catalog and every other pass-1 rationalization done in live code.

**Result: "NEW GOAL: Close the remaining dead-stacks catalog" (G22) — pass-1 rationalization #3 was thin.**

## Evidence

**Check 1 — 11c minor #4 (double admin-prefix):** Not a goal. Moreover, pass-1's "test-pinned but ugly" is now stale — it is already **FIXED**: `routes/web.php:150` → `->name('books.download')`; pinning test asserts `Route::has('admin.books.download')` = true and `Route::has('admin.admin.books.download')` = false (`tests/Feature/AdminIdentitySingleSourceTest.php:43-44`), `BookDownloadHttpTest` re-pointed. Ruling documented at `12_cross_product_design.md:209` (B2.6). No broken link; the named route builds.

**Check 2 — 11c minor #9 (at-rest api_key):** The decision IS documented with evidence, and it's now an implementation, not just a ruling: `app/Models/Auth/UserAiProfile.php` has `$casts = ['api_key' => 'encrypted']` + an inline comment citing "11c m9 (B2.6)" and migration `2026_09_22_000005` (widened to text for encrypted payloads). Ruling in `12_api_key_seam_decision.md` + `12_cross_product_design.md:171` (B2.6). Not plaintext at rest; no `.env` commit; no goal.

**Check 3 — dead-stacks (THE finding).** The 10 named items in `02_core_engine.md:210` cross-checked live:
1. `ExamEngineService` — deleted wave-2 (file gone) → ruled
2. `ReviewCalculatorService` — live (G20; `UpdateExamAggregates.php:79`, `HandReviewSweepCommand`) → ruled
3. `Exam/ReviewQueueService` — deleted R1 (file gone) → ruled
4. `Exam/TelemetryService` — deleted R1 (file gone) → ruled
5. `ExamEngine/ReviewSessionGenerator` — deleted wave-2 (file gone) → ruled
6. `app/Support/Exam/SessionQueueHydrator.php` — **STILL PRESENT, still dead (grep: self-only refs), still flagged (`02_core_engine.md:49,210`; `PMG.md:147` §7 row 19 status "Dead weight"; §8), no ruling anywhere, zero tests** → UNRULED REMAINDER
7. legacy `app/Models/Exam/PracticeSession.php` — **STILL PRESENT** (maps dead `exam_sessions`; only a defensive morph-map binding `AppServiceProvider.php:57-58` + a relation comment), no writers/readers/tests, flagged `02_core_engine.md:210` + PMG §8 → UNRULED REMAINDER
8. `ReviewQueue` — canonical since B0.3 (12:207) → ruled
9. `ExamInteractionLog` — live (SubmitInteraction writes; COMPLETE_GUIDE:190) → ruled
10. `exam_telemetry` (`System/ExamTelemetry`) — **STILL PRESENT** (model `app/Models/System/ExamTelemetry.php`, table created in migrations), **zero writers** (`LogTelemetry` writes generic `Telemetry`, not it; only hasMany relations at `ExamQuestion.php:68`/`User.php:83`), flagged `02_core_engine.md:210` + `PMG.md:116 "Dead"` + §8 → UNRULED REMAINDER

Pass-1 ruled the entire catalog "stale" based solely on the three G20 surfaces (checks 2/8/9) — the other three flagged-without-ruling items survive, exactly the G13-family test set by this pass ("STILL genuinely dead-stack AND STILL flagged-without-ruling → new goal").

**Check 4 — 02_core_engine items 1/3/7:** all fixed, surviving sub-items checked.
- Item 1 score-never-written: FIXED — `LabController.php:26-34` writes `score` on completion.
- Item 3 oracle-error-not-aggregated: FIXED — `SubmitInteraction.php:58` gate now includes `'error'`.
- Item 7 two-value session_type: FIXED (G17) — `app/Enums/ExamSessionType` has 9 cases, migration 2026_09_23_000000 + contract test.
- No surviving sub-item in the surrounding doc text.

**Check 5 — PMG §5.2 CALAS row + minor #9 relation:** no user-visible wrongness. PMG:100 §5.2 "only 'learning_failure' ever written" is stale-because-fixed (ReviewCalculatorService now writes growth/retention/slip/stagnant at :122-142, G20) — positive doc-drift, not a defect. Minor #9 encrypted (check 2). No goal.

**Vector C — G21 helper signatures:** all call sites correct. `isHonestMessage(Exam, string)` receives an `Exam` at `MissionControl.php:63` (`findOrFail`), `CourseHub.php:97` (`findOrFail`), `DashboardController.php:68` (`Exam::first()`/`where(...)->first()`, null-guarded at :47). `isHonestCourseMessage(int, string)` receives `$course->id` at `MissionControl.php:90`. No caller broke.

---

## NEW GOAL: G22 — Close the remaining dead-stacks catalog (resurrect-or-rule `SessionQueueHydrator`, legacy `PracticeSession`, `System/ExamTelemetry`/`exam_telemetry`)

**(a) Verbatim quote:** `docs/verbatim.md:388-390` — "store this verbatim and continue. this app is big and needs continuous double check and making sure all logics and codes are sound and documented clean coded"

**(b) Verified-reality gap (flag→never ruled→zero proof):**
- `app/Support/Exam/SessionQueueHydrator.php` — flagged dead at `02_core_engine.md:49,210` and `PROJECT_MASTER_GUIDE.md:147` (§7 row 19, status literally "Dead weight") + §8:155; zero callers (grep self-only); no RESOLVED/RULED annotation anywhere (the "RULED + RETIRED (G13)" note at `02_core_engine.md:210` covers only the season-summary stack it added); zero tests.
- `app/Models/Exam/PracticeSession.php` + dead `exam_sessions` table — flagged at `02_core_engine.md:210` + PMG §8:157; only a defensive morph map (`AppServiceProvider.php:57-58`); no writer, no reader, no test, no ruling.
- `app/Models/System/ExamTelemetry.php` + `exam_telemetry` table — flagged at `02_core_engine.md:210`, `PROJECT_MASTER_GUIDE.md:116` ("**Dead**"), §8:157; zero writers (LogTelemetry→generic `Telemetry`), only orphan hasMany relations (`ExamQuestion.php:68`, `User.php:83`); no ruling, no test.

**(c) Minimum success criteria (in the verbatim's own terms — "sound and documented clean coded"):**
1. Each of the three items receives an explicit disposition — RETIRED (deleted with a retirement pinning test mirroring `SeasonSummaryOneRetirementTest`'s pattern, i.e. file gone + `grep app/ tests/` zero hits + unregistered/unreachable asserted) OR RESURRECTED-with-rule (wired to the live engine with a test that calls it end-to-end) — never left with a naked "Dead weight" flag.
2. The 02_core_engine.md:210 catalog row + PMG §7 row 19 + PMG §8 become fully truthful: every named item either gone or proven-live, each annotated RULED/RESOLVED with file:line evidence like the sibling rows.
3. `exam_telemetry` (if not deleted) has a documented decision; the `ExamQuestion::examTelemetry()`/`User::examTelemetry()` relations are either wired to a real writer/pinned test or removed with the table.
4. Suite stays ≥ 493 passed / 6 skipped / 3117 assertions, pint clean on touched files, committed in logical chunks.

(The finding mouths the G13-family bar the user set; all remaining pass-1 rationalizations — checks 1/2/4/5 + vector C — genuinely hold up.)
