# Subagent report `ses_f3c8d12a2ffeHOSvblIonweaRX`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Test lessons surface (@general subagent)
- started: 2026-09-21T10:11:24Z
- messages: 16
- tokens in/out/reasoning: 34079/16059/0

---

Model/table/advance map: `Lesson`→`lessons` (fillable: book_id, subject, source, content, status, heat_list, llm_error, reverse_engineered_at). `LessonSession`→`lesson_sessions` (next_chunk_index, is_complete, delivered_chunks). `DarsnameLesson`→`darsname_lessons` (chunks array = ordered plan). `advance()`: POST→`LessonPacingService::next()` (index+1, append delivered_chunks, terminal at end), GET→`current()`; both `back()->with('lesson_pace', …)`, owner mismatch→403.

Added `tests/Feature/LessonsSurfaceHttpTest.php` (5 tests, all green). Existing files already pin upload-persist/validation (LessonUploadTest) and service transitions (LessonPacingTest), so I extended, not duplicated:
- guest→login: GET index, POST upload, GET+POST session (state untouched)
- upload `generate_heat_list=1` + content on exam-less book → `lesson_status=no_exam_questions`, stays `content_ready`, heat_list null
- 2 seeded chunks over HTTP: POST→chunk 0 (مزیت نسبی), POST→chunk 1 (هزینه فرصت), index 0→1→2, third POST→terminal, `is_complete`, 2 LLM calls only

`--filter=LessonsSurfaceHttpTest` 5 passed; `--filter=*Lesson*` 23 passed (152 assertions).
