# Subagent report `ses_f3ae7ccc7ffep2TGk0VjDq77xp`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Map LLM-content seam contract (@general subagent)
- started: 2026-09-21T17:51:32Z
- messages: 39
- tokens in/out/reasoning: 80292/19033/0

---

Done. One file written: `docs/research/10_seam_contract.md` (301 lines, verified). No app code touched; `10_preexam_guide_intent.md` untouched.

**Recommended seam** — Seam A: add `generatePreExamGuide(Book $book, array $examIds = []): string` to the existing `App\Book\Services\BookAIService` (server-keyed `OpenAI::chat()->create`), persisted via `PreExamGuide::updateOrCreate(['book_id'...], [...], 'based_on_exam_ids' as CSV)`. Route = admin POST `admin.books.pre-exam-guide.generate` (new `PreexamGuideController`) inside the already-`can:admin-only`-gated admin group. No jobs/Temporal; admin POST is the precedent.

**3 key precedents**:
- `app/Book/Services/BookAIService.php:622` `generateMemoryTrickForBook` (guard→prompt→fake-able→save with `wasChanged` guard→`string`)
- `app/Services/Lessons/ExamReverseEngineeringService.php:80` `courseExamQuestions` (exam-question raw material for the prompt)
- `tests/Feature/StoryLessonPedagogyTest.php:68,130` OpenAI::fake + `assertSent(Chat::class)` prompt-marker + `assertDatabaseHas`

**Suite baseline**: 346 passed, 4 skipped (Jetstream boilerplate), 1743 assertions, 0 failures — `php artisan test`; those 4 files must stay untouched.
