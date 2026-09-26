# Subagent report `ses_f3cd5e235ffevzDtix7iNKnlHR`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Audit full app surfaces vs tests (@explore subagent)
- started: 2026-09-21T08:51:52Z
- messages: 9
- tokens in/out/reasoning: 68073/6996/0

---

# Gap Map — HAND_OF_THE_KING (2026-09-21)

## 1. Routed surfaces (routes/web.php + api.php + console)
- **Home** `/`; **telemetry.report** POST → `TelemetryController::store`; **pdf-translation.index** → `PdfTranslationController::index` (translate flow unrouted/unproven)
- **Auth'd group**: dashboard + start-session → `DashboardController`; mission.control → Livewire `MissionControl`; course.hub → Livewire `CourseHub`; debrief → `Exam\ReportController::show`; summaries.copy → `SummaryCopyController`; lab → `LabController::dispatch/interact` (Inertia `Exam/Session`); exam.scoring → `Exam\ScoringController`; ai-profile show/edit/update → `User\AiProfileController`; psychology index/evaluate → `User\PsychologyProfileController`; facts index/ingest → `User\FactsController`; ingested-contents → `User\IngestedContentsController`; chats CRUD → `ChatController` (+`apiSend/apiMessages` under `auth:api` in api.php); game activation/memory/importance/role + context → `Activation/Memory/Importance/Role/ContextFetcher` controllers; calendar → `Calendar\Http\CalendarController`; practice (8) → `Book\PracticeExamController`; book-content.show → `Book\BookContentController`; **admin** group (15) → `AdminDashboard/Book/BookPdfImport/BookOcr/BookSection/BookPage/PdfUpload/Course/Answer/ExamBatchUpload/Exam` controllers; **token** closure (JWTFactory mint); lessons index/upload + sessions.next → `Lessons\LessonController/LessonSessionController`. console.php: `hand:daily-pipeline` @03:15 (CommandSchedulingTest proves). **Unrouted controllers**: `AiController`, `GoogleAuthController`, `BookDownloadController`.

## 2–3. TODOs/stubs (file:line)
- `app/Book/Http/Controllers/PracticeExamController.php:112,160,203` — "TODO: Implement UserExamSessionPolicy and uncomment for proper authorization" (inline `abort(403)` substitutes)
- `app/Services/Gemini/GeminiService.php:103` — returns `['error' => 'Audio processing not implemented yet.']`
- `app/LaravelAi/Console/Commands/LaravelAiCommand.php:50` — "Stub: Replace this with actual OpenAI call later"; `:56` — "Stub: store this in DB later"
- `app/Book/Services/BookAIService.php:832` — commented-out dead throw block

## 4. Live services in app/
- **Temporal**: `App\Temporal\Workflows\BookIngestionWorkflow` + `ExtractTextActivity` + `TemporalServiceProvider` registration — real types exist, nothing dispatches them in app code (InfraTemporalTest only).
- **Scout**: `Book` + `ExamQuestion` use `Searchable`+`searchableAs()`; zero `->search()` callers anywhere.
- **Redis/RabbitMQ**: none in app code; `Cache::remember` in `LogExamEvent:17`/`TelemetryService:24` (default driver). Infra*Test files are config-only.

## 5. Tests: 51 Feature files. Groups: Jetstream/auth (13), JWT seam (1), chat/lab/exam engine+strategies+practice+admin+reverse (8), psychology/facts/ingested/extract (5), ai-profile (2), dashboard/hub (1), frontend seams+book+http misc (3), lessons/pacing/darsname/pedagogy (4), calendar (1), game layer (1), OCR/structuring (2), summary/report/course-report (3), study-note (1), infra (4), scheduling (1), core-gaps (1).

## (a) Surfaces with NO test coverage
- **POST /telemetry/report** (`TelemetryController::store`) — zero tests
- **game.context full/filtered** (`ContextFetcherController`) — zero tests
- **pdf-translation translate flow** — only GET render asserted
- Unrouted dead controllers: AiController, GoogleAuthController, BookDownloadController

## (b) (c) (d) — see structure above

## Top 5 suspicious/unproven areas
1. **PracticeExam authorization** — policy TODO×3; ownership guarded only by inline aborts; the exact "exam surface" the directive says is not the whole picture.
2. **Telemetry write-path** — totally untested endpoint; likely silent-failure risk feeding the "full picture" data.
3. **Scout search** — Searchable declared, never called; dead Meilisearch feature.
4. **Temporal workflow/activity** — registered but executed nowhere.
5. **PdfTranslation bulk pipeline** — pdftohtml+GPT-4 flow never exercised; creds-gated stub-ish seam.
