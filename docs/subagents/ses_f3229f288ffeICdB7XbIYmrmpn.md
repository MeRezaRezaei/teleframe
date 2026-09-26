# Subagent report `ses_f3229f288ffeICdB7XbIYmrmpn`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f322cb668ffef7LUmUs5V0xr0R`
- title: Vector A: verbatim-demand sweep (@explore subagent)
- started: 2026-09-23T10:35:52Z
- messages: 46
- tokens in/out/reasoning: 235296/24445/221

---

All research complete. Here are the findings from attack vector A (verbatim-demand sweep against LIVE code).

---

# 1. Three Farsi exam-learning demands (C10/C11)

## (a) Review mode / review of wrong answers — "it shows review when we click any kind of exams" (verbatim.md:294)

**VERIFIED LIVE + ROUTED + TEST-PINNED.**

- Routes: `routes/web.php:119` `practice.session.review` (`/practice/sessions/{session}/review/{type}`), `:120` `practice.course.review`, `:114-118` practice flow, `:115` session types via URL.
- Controllers: `PracticeExamController.php:214-236` (`reviewSessionQuestions` — incorrect|skipped), `:198-212` (`reviewIncorrectCourseQuestions`).
- Filtering: `app/Book/Services/PracticeExamService.php:59-69` (`RetryIncorrect`/`ReviewIncorrectAllTime`/`ReviewSkipped` session scopes), `:348-373` (session-review query).
- Wrong answers surface to the learner: `resources/views/admin/books/practice/review/session_questions.blade.php:19-27` (question text + "Correct answer: X" + "Your answer" + option texts); entry links on `results.blade.php:9-10`.
- Test pin: `tests/Feature/ExamPracticeFlowHttpTest.php:95-132` (session types filter), `:192-227` (wrong → review renders question, asserts `'Correct answer: a'`), `:403-427` (course review), `:455-472` (cross-user guard).

## (b) Wrong answers remain visible + WHY the correct option is right vs why the distractor is wrong (verbatim.md:264 — چرا یک گزینه صحیح است و چرا گزینه‌های دیگر … غلط هستند)

**PART 1 (wrong questions + correct answer remain visible in review): VERIFIED + PINNED.**
- `session_questions.blade.php:19-37`; pin `ExamPracticeFlowHttpTest:215-218`.

**PART 2 (the why-correct / why-distractor-wrong rationale): served by the Lessons/درسنامه family, NOT by the review surface itself.**
- The review blade has no rationale field, and the schema has none: `exam_questions` migration `2025_12_18_113848:387-399` has only `question_text/option_*/correct_option`; `app/Models/Exam/ExamQuestion.php:19-25` fillable has no explanation column.
- The why-content is real and live in the درسنامه/lessons family: `app/Services/Lessons/ExamReverseEngineeringService.php:131-134` (prompt contract: `why_correct` + `distractors[].why_wrong` — "چرا گزینه صحیح درست است طبق کتاب" / "چرا طبق منطق کتاب غلط است"), same contract in `LessonPacingService` and `DarsnameGenerationService.php`. Routed: `routes/web.php:209-213` (`/lessons`, `/lessons/sessions/{session}/next`). Test-pinned: `ExamReverseEngineeringTest.php:105-132` (heat_list with why_correct/distractors), `LessonsSurfaceHttpTest.php:57-60`, `LessonPacingTest.php:115-118`.

**Verdict:** covered as a system (replay of wrongs in review + rationale inside دراسة lessons). Nuance worth recording, not a hard gap: the per-question rationale never appears next to the wrong answer in the review blade itself.

## (c) Spaced repetition / spaced review queue — material reappears at spaced intervals

**MECHANICS: VERIFIED LIVE + TEST-PINNED. PRODUCER WIRING FOR THE PRACTICE FLOW: GENUINE GAP.**

- Queue/spacing: `app/Services/ReviewCalculatorService.php:193-233` (`addToQueue` upsert), `:185-188` (`nextReviewAtFor` — the single schedule formula), `:109-143` (`deriveBucket` — stagnant/retention/slip/growth), `:48-49` (`orderByDesc('id')` deterministic cut).
- Consumer gate: `app/Actions/Exam/StartExamSession.php:92-97` — Oracle/review session only serves `ReviewQueue` rows with `next_review_at <= now()`, ordered by priority.
- Pins: `ReviewCalculatorDeterminismTest.php:87-117, 119-144, 146-166, 168-195, 197-231` (5 tests); `SmartBucketsTest.php:76-161`; `ExamLabPageHttpTest.php:151-185` (physics-delayed queue through the real `lab.interact` path), `:188-212` (healthy pace stays immediate); `HandReviewSweepCommandTest`.

**GAP — the spaced queue is never auto-built for the practice flow.** The only producers of `review_queues` rows are (i) `UpdateExamAggregates::scheduleForReview` (`:67-92`, lab flow only, `next_review_at = now()` — immediate) and (ii) `ReviewCalculatorService` via the **manual** `hand:review-sweep` command (`app/Console/Commands/HandReviewSweepCommand.php:33-60`). The live /practice answer path (`PracticeExamService::storeAnswer:127-184`) never touches ReviewQueue, and `routes/console.php:24` schedules **only** `hand:daily-pipeline` (03:15) — `grep hand:review-sweep routes/console.php app/Console/Kernel.php bootstrap/app.php` = 0 hits. So on a live deploy where learners only use the routed practice flow, the queue stays empty and Oracle/review truthfully says "No review items pending for this exam! Great job." (`StartExamSession.php:38`) until an operator manually runs the sweep. The demand "reappears at spaced intervals" is code-complete + test-pinned but not wired into any automatic cycle.

---

# 2. C5 coding-doctrine violations found in live code

## VIOLATION A — transactional integrity (verbatim.md:116 "Guarantee transactional integrity — all or nothing, rollback failures")

**The lab interact composite is a multi-write that is NOT all-or-nothing — unflagged by any prior goal.**

- `UserExamAnswer::create` runs OUTSIDE any `DB::transaction` in: `app/Support/Exam/Modes/GymStrategy.php:24-31` (fatal), `:57-63` (surrender), `:82-88` (select); `ArenaStrategy.php:54-61`; `OracleStrategy.php:25-31, 53-59`.
- `SubmitInteraction.php:25-117` orchestrates: strategy answer write → `UpdateExamAggregates::execute` (its **own** nested txn, `UpdateExamAggregates.php:18`, incl. `lockForUpdate` at `:34`) → `LogExamEvent` (own txn, `LogExamEvent.php:29`) → physics/fatal/shock inserts (`SubmitInteraction.php:85-113`). None share a wrapping transaction.
- Failure mode: aggregator throws after the strategy already autocommitted the answer row (e.g. lock timeout, deriveBucket query failure) → answered question with NO stats/queue, silently. No post-action verification either (`LabController::interact:70-125` just advances on `$result`).
- Not already flagged: `11b_logic_audit.md:86-90` + `:253` flagged and FIXED **only** `PracticeExamService::storeAnswer` (the practice flow, `:155` now wrapped); no audit row names the strategies/SubmitInteraction composite; no test injects a mid-flow failure (`ExamLabStrategiesTest`, `ExamEngineTest` = happy-path only).

## VIOLATION B — "never hide errors" (verbatim.md:110)

**`PracticeExamController::destroySession:275-278` swallows with zero record.** The `catch (\Exception $e)` has its only logging commented out (`// Optional: Log::error(...)`), returns a generic redirect message, and **never calls `report()`**. Learner-facing route (DELETE `/practice/sessions/{session}`, `routes/web.php:121`, `auth:sanctum`+`verified` group `:26-30`, no admin gate). Not in G19's named surface set (G19 covered Dashboard/CourseHub/LessonPacing/ExamReverseEngineering + 6 admin controllers — destroySession absent from all of them).

## VIOLATION C — post-action verification (verbatim.md:118)

No new instance found beyond the already-ruled/pinned exemplar (delete-PDF-only-on-success, `12_cross_product_design.md` B1.5, `OcrIngestTest`). The lab path's missing verification is part of Violation A (aggregator result is never verified before the frontend advances).

---

# 3. C19 four core surfaces (verbatim.md:338)

All four **verify LIVE + routed + test-pinned** — none is verbatim-only:

| Verbatim surface | Live code (file:line) | Route | Test pin |
|---|---|---|---|
| a. tokenization / ingestion of contexts | `app/Services/Ai/FactExtractionService.php` (broad→refine→dedupe), `app/Console/Commands/ExtractFactsCommand.php`, `app/Jobs/ExtractUserFactsJob.php:63` on `rabbitmq`; `/token` JWT seam `routes/web.php:195-206` | `facts:extract`, `hand:daily-pipeline`, `GET /token` | `ExtractFactsCommandTest`, `ApiTokenSeamTest`, `InfraRabbitMqTest` |
| b. shows the ingested contents | `app/Http/Controllers/User/IngestedContentsController.php:14-29` (UserFact), `BookContentController.php` show | `ingested-contents.index/show` (`web.php:71-72`), `book-content.show` (`:123`) | `IngestedContentViewerHttpTest`, `FrontendBookSeamRenderTest`, `MiscHttpSeamsTest` |
| c. ingesting/extracting contents (OCR) | `app/Book/Services/PdfOcrService.php` (→`ocr_text` at `:66`), `ProcessPdfOcrCommand.php:15` (`book:process-pdf`), `app/Models/Content/PageContentBlock.php`; `BookOcrController.php:58,168` + `PdfUploadController.php:40` are `DB::transaction`-wrapped | `book:process-pdf`, admin OCR upload/save | `OcrIngestTest`, `OcrPromptUnificationTest`, `CoreSurfaceScenarioGapsTest` |
| d. evaluates user psychology from its chats | `PsychologyProfileController.php` (ChatMessage → 5 score families via `AspectScoringService`/`EmotionalPatternScoringService`/etc.), `evaluate():24-40` | `psychology.index` / `psychology.evaluate` (`web.php:59-60`), `score:all` | `PsychologyFromChatsHttpTest`, `PsychologyCatalogSeederTest`, `ExtractFactsCommandTest` |

---

# 4. Global C1-C29 sweep — no further live gaps

- Verbatim.md:182 "Read HAND_OF_THE_KING/initialization-guide.md" — the file exists (`manual/Memory Categories/Meta Prompts/initialization-guide.md`) and the boot protocol is embodied by `AGENTS.md`/`docs/verbatim.md` (G2). Not a gap.
- 2025-05-07 book-summary rewrite prompt (lines 226-240) — a ChatGPT meta-prompt (usage instruction), not an app feature; no surface claim in it. Ruled-not-a-demand.
- C14 "We have Oracle fixed and working" (line 306) — verified: `OracleStrategy`, `ExamSessionType::Oracle`, oracle mode in `StartExamSession:26-34`. Covered.
- C25 learn-about-me, C21 codeg upgrade, COMPLETE_GUIDE §8 — explicitly excluded per instructions; not re-adopted.

---

# Bottom line — the strongest candidate for a new goal

**GAP 1 (most defensible, C5 doctrine, verbatim.md:116):** Make the lab interact composite atomic — wrap GymStrategy/ArenaStrategy/OracleStrategy answer writes + aggregator + event/physics stream in one `DB::transaction` (or add a failure-injection test pinning rollback), mirroring the 11b #8 pattern already applied to `PracticeExamService::storeAnswer` (`:155`). Currently un-flagged, un-ruled, zero tests.

**GAP 2 (wiring, verbatim.md:264/294 spaced review):** `hand:review-sweep` is the only producer of spaced queue rows for practice-flow wrong answers and is **not scheduled** (`routes/console.php:24` schedules only `hand:daily-pipeline`); nothing in the live practice answer path feeds `ReviewQueue`. Wire the sweep into the daily pipeline (or schedule it) so spaced review actually refreshes on a live deployment.

**Minor (fold into either):** `PracticeExamController::destroySession` error-swallow (no `report()`) — G19-class hygiene on a learner surface.
