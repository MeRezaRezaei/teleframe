# Subagent report `ses_f3cd59d04ffeYdK7WQzgBO4tAk`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Audit psychology + calendar + chat surfaces (@explore subagent)
- started: 2026-09-21T08:52:10Z
- messages: 24
- tokens in/out/reasoning: 34741/8303/0

---

All research done (read, grepped, ran tests — 19+13 pass). Summary:

## (a) Psychology-from-chats pipeline
- **Source**: `ChatController@send/apiSend` persists to `chats` + `chat_messages` (mega-migration `2025_12_18_113848`, tables at L294/304).
- **Web (PsychologyProfileController)**: `evaluate()` concatenates all user-role messages → runs **5 real LLM calls** sequentially via `MemoryBuilder` (OpenAI `memoryModel`): Aspect/EmotionalPattern/IdentityTheme/Motivation/Value ScoringServices → `updateOrCreate` on the 5 `user_*_scores` tables; `index()` renders with dominant/present/latent labels. Provider-gated via `aiProfile->api_key` + `memory_model_id`.
- **CLI (registered)**: `facts:extract` (FactExtractionService: 3-pass broad→atomic→dedupe vs `user_facts`, `MemoryBuilder::storeFacts`), `score:character/values/motivations/emotions/identity`, `score:all` chains all 5. Scheduled: `hand:daily-pipeline` 03:15 dispatches `facts:extract`+`score:all` for eligible users.
- **Tested scenarios** (`PsychologyFromChatsHttpTest`, 3): ① seeded catalog + mocked MemoryBuilder → 5 tables persisted + indexed rendered; ② cold/no-messages → truthful `awaiting`, 0 rows; ③ no provider → `provider_unconfigured`, no 500. Facts same 3 in `IngestionHttpTest`. ⚠️ `PsychologyScoringHttpTest` is a **misnomer** — it tests `Exam\ScoringController` cognitive-debt, NOT the from-chats scorer.

## (b) Calendar
4 routed views (`calendar.show/month/year/print`) + `JalaliCalendarHttpTest` (3 tests, pass). **Real Jalali date math** (Morilog\Jalali, Asia/Tehran) but **events are hardcoded** in `CalendarHelper::getEvents` — incl. 2 junk entries ("امتحان اقتصاد" 1/18, "تحویل پروژه PHP" 1/25). No DB/user/deadline wiring. Dead duplicate `jalaliToGregorian`/`isLeap` in controller; `getCalendarData()` unrouted.

## (c) Chat
Real AI call confirmed — `PromptBuilder::send()` (`OpenAI::factory()` with `promptModel`), logged via `ApiCallLoggerService`. Web `send()` = generic "helpful assistant"; `apiSend()` = full 5-layer persona + "scores are private…do not reveal" instructions. Tests (5+4+4) mock PromptBuilder at the seam; all pass.

## (d) Routeless controllers
`AiController`, `Api\AuthController`, `BookDownloadController`, `GoogleAuthController`, `Book\ExamUploadController` — zero route/other references.

## (e) Top 3 gaps
1. **Catalog seeders absent from `DatabaseSeeder`** (only `AiModelsSeeder`) → fresh DB has empty aspect/value/motivation/themes catalogs → scoring silently writes nothing.
2. **Calendar not wired to real data** — hardcoded events, no event table, dead duplicate math.
3. **Chat web↔api divergence + costly re-eval**: web `send()` ignores persona scores; `evaluate()` overwrites (not merges) all 5 score tables with 5 sequential LLM calls on raw concatenated text.
