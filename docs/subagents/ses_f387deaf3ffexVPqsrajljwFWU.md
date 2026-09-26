# Subagent report `ses_f387deaf3ffexVPqsrajljwFWU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3882c752ffe1ANNQ0Dm5nXl0W`
- title: Audit tests + controllers wiring (@general subagent)
- started: 2026-09-22T05:06:26Z
- messages: 31
- tokens in/out/reasoning: 61590/19889/0

---

## Part 1 — Test coverage of the business-logic pipeline

| Pipeline unit | Test file(s) | Interesting branch asserted? |
|---|---|---|
| **ReviewCalculatorService** (queue gen, buckets, physics delay) | SmartBucketsTest, ExamLabPageHttpTest:140-215, ExamLabStrategiesTest:71-105, ReportDecodeTest:193-237, DashboardAndHubHttpTest:73-111 | YES. All 4 buckets (stagnant/retention/slip/growth) + no `learning_failure` (SmartBucketsTest); physics delay — slow hover → `next_review_at` future (ExamLabPageHttpTest:151-186), healthy/no-physics → immediate (188-215); lucky-guess wrong → immediate `wrong_answer_guessed` (ExamLabStrategiesTest:99-104); fatal +300→350 boost + shock +200 (ExamLabPageHttpTest:122-148). |
| **UpdateExamAggregates** (debt, recovery loop, scheduling) | RecoveryLoopTest (5 tests), ExamEngineTest:151-180, ExamLabPageHttpTest:76-99 | YES. Queue create / boost 10→20 / decay→retire; `is_recovered` stamp; debt +10 / -5; per-user isolation (RecoveryLoopTest:69-140,142-187,189-234). |
| **SubmitInteraction** | Indirect via RecoveryLoopTest, ExamLabStrategiesTest, ExamEngineTest, ExamLabPageHttpTest | YES for: HOVER short-circuit (ExamEngineTest:64), strategy dispatch by `session_type` (ExamLabStrategiesTest:19-22), SYS_FATAL_ERROR log (ExamLabPageHttpTest:122-136), REACTION_SHOCK flag (103-118), physics-log labels (107-112). |
| **GymStrategy** | ExamEngineTest:111-149, ReportDecodeTest, ExamLabPageHttpTest | YES for SELECT correct/incorrect, ELIMINATE fatal, letter encode via map round-trip. **NO test covers the SURRENDER branch** (GymStrategy.php:47-65). |
| **ArenaStrategy** | ExamLabStrategiesTest:50-124, RecoveryLoopTest:142-187 | YES: SWIPE_LEFT lucky-guess (semantics + `is_lucky_guess=true`), SWIPE_LEFT wrong → immediate review + STRATEGY_GUESS event, SWIPE_RIGHT confident, auto-advance/aggregates. **NO test asserts the stored `chosen_option` LETTER** (ArenaStrategy.php:90-95). |
| **OracleStrategy** | ExamLabStrategiesTest:126-145 | PARTIAL: only SURRENDER (neutral, `chosen_option` null). **NO test covers Oracle SELECT / `error` feedback** (OracleStrategy.php:34-61) and none asserts its letter encode. |
| **StartExamSession** | ExamEngineTest, ReportDecodeTest, SmartBucketsTest, RecoveryLoopTest, DashboardAndHubHttpTest:108-132 | YES for gym/arena + empty-oracle error path. **NO test of oracle WITH pending queue / historical-failure ordering or `preview`→imprinter mapping.** |
| **StartCourseSession** | — | **NO test at all** (only ref: app/Livewire/MissionControl.php:11,52). |
| **ResumeExamSession** | — | **NO test at all** (only ref: app/Livewire/MissionControl.php:12,64). |
| **LessonPacingService** | LessonPacingTest (312 ln), LessonsSurfaceHttpTest, FrontendBookSeamRenderTest | YES — terminal lines, resume, per-user isolation, real HTTP seam. |
| **ExamReverseEngineeringService** | ExamReverseEngineeringTest (5 tests) | YES — persist ranked heat list, no-content wait, no-exam trutful, LLM failure, garbage rejection. |

**Arrow on the decode question:** ReportDecodeTest.php:82-84 simulates ONLY map-consistent (Gym) encoding — it locates the correct option's slot *inside the map* with `array_search`. It does not and cannot catch the Arena/Oracle mismatch below.

## Part 2 — Controller wiring & the frozen-map encode/decode seam

**The key question:** Arena/Oracle letters are stored in NATURAL order; reports decode through the SHUFFLED map. This is a real mismatch.

```
HIGH | app/Support/Exam/Modes/ArenaStrategy.php:90-95  (encode: $question->options->search → natural index, chr(97+index))
HIGH | app/Support/Exam/Modes/OracleStrategy.php:66-70 (encode: same natural index)
HIGH | app/Http/Controllers/Exam/ReportController.php:42-45   (decode: letter → ord-97 → frozen_option_map[q][index])
HIGH | app/Actions/Report/GenerateCourseAiReport.php:107-110  (decode: letter → ord-97 → frozen_option_map[q][index], NO fallback)
```

- `StartExamSession.php:47` builds the map as a **random permutation** (`->shuffle()->values()`). `StartExamSession.php:59` stores it; it is then **never applied to the option order the frontend receives**.
- LabController has no `show()`; the option-bearing responders are `dispatch` (LabController.php:51-54) and `interact` (LabController.php:108, 112-115), which return `session->questions()->with(['options'])` — options in natural `sort_order` (ExamQuestion.php:35-37 `orderBy('sort_order')`). Frontend `resources/js/Pages/Exam/Session.vue:187` renders them in arrival order, no shuffle.
- Result for **arena/oracle**: user picks the natural-order card; letter = natural index N; report maps N into the random map → **wrong option id**. ReportController's natural-order fallback (ReportController.php:46-48) only fires when the map is absent or the index is out of range — never for full-length maps, so it's dead for arena/oracle. GenerateCourseAiReport has no fallback at all. `is_correct` is stored independently, so correctness stays right; the rendered "what you picked" label is wrong.
- **Gym** is self-consistent (encode via map GymStrategy.php:105-108 ↔ decode via map), but its stored letter does **not** match the on-screen card position (display is natural, encode is shuffled); invisible today because Report.vue:38 resolves by `chosen_id`→option id, not letter.
- Book practice flow (PracticeExamController.php:127 `in:a,b,c,d` + ExamQuestion.php:50-58 natural `correct_option`) uses natural letters end-to-end — **ruled fine**, unaffected by the map.

## Part 3 — UserExamSession->events() relation

```
OK | app/Models/Exam/UserExamSession.php:65-68
```
It is a plain **HasMany → ExamEvent** (not hasManyThrough), and that is sufficient for the waffle fallback (SubmitInteraction.php:63-68): `ExamEvent.php:19-24` has `question_id` fillable, `ExamEvent.php:43-46` `eventType()` BelongsTo `ExamEventType` (`name` column, ExamEventType.php:15), and `LogExamEvent.php:29-34` writes `question_id` + `event_type_id` (HOVER name resolved via seeder). Same query shape is proven working in ScoringController.php:28-30 and ReportController.php:92-94.

## Coverage gap list (pipeline step → missing test)

1. ArenaStrategy/OracleStrategy letter → report decode → **no test; the bug lives exactly there** (ReportDecodeTest only exercises map-consistent gym encoding).
2. GymStrategy SURRENDER → no test.
3. OracleStrategy SELECT / `error` feedbackState → no test.
4. SubmitInteraction server-side waffle fallback with >0 HOVER count (`waffleCount*2`) → fallback runs only when debt absent and returns 0 in every test; nonzero never asserted.
5. `recoverFromReviewQueue` lucky-guess-correct skip (UpdateExamAggregates.php:120) → no test.
6. StartExamSession oracle with existing queue / historical-failure ordering + sortBy-queue order, and `preview`→imprinter → no test.
7. StartCourseSession → no test at all.
8. ResumeExamSession → no test at all.
9. SubmitInteraction `semantic === 'REACTION_SHOCK'` string variant (line 100) → only the `reaction_shock` flag variant tested.

## Ruled fine

- ReviewCalculator buckets + physics-delay + lucky-guess immediate (SmartBucketsTest, ExamLabPageHttpTest, ExamLabStrategiesTest).
- UpdateExamAggregates debt/recovery/scheduling (RecoveryLoopTest).
- Gym SELECT/ELIMINATE/fatal/next/completion (ExamEngineTest, ReportDecodeTest).
- Arena swipe semantics + aggregates (ExamLabStrategiesTest, RecoveryLoopTest).
- Oracle SURRENDER (ExamLabStrategiesTest:126).
- StartExamSession gym/arena + empty-oracle error (DashboardAndHubHttpTest:122).
- LessonPacingService, ExamReverseEngineeringService (dedicated suites).
- ScoringController (PsychologyScoringHttpTest:123; ExamPracticeFlowHttpTest:271/296 authz).
- PracticeExam/PreexamGuide book seams (ExamPracticeFlowHttpTest, PreExamGuideGenerationTest).
- `events()` + waffle fallback wiring (Part 3, structurally correct).
