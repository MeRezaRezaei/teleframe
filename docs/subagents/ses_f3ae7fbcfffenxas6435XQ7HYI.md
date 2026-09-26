# Subagent report `ses_f3ae7fbcfffenxas6435XQ7HYI`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Recon PreExamGuide intent (@general subagent)
- started: 2026-09-21T17:51:20Z
- messages: 23
- tokens in/out/reasoning: 71124/17238/0

---

Research done; one file written — no app code touched.

**Ruling:** PreExamGuide = a **generated, book-scoped, exam-derived study guide** (the doctrine's story-درسنامه at exam-set level): one row per `{book, exam set}` whose `content` holds the markdown "راهنمای پیش از آزمون", reverse-engineered from the exams named in `based_on_exam_ids`. Generate via the **existing BookAI seam** (`BookAIService`, per G10's own wording) with the 2025-05-30 pedagogy inlined (SCENE/TRAIT/SYMBOL-hook characters, why-correct vs why-distractor-wrong, answer-yield); trigger = artisan command + admin-only HTTP action; fit the existing table (casts/join-mutator/`exams()` helper), plus one small additive migration for `status/llm_error/generated_at` to honor the repo's truthful-failure doctrine.

**3 key facts**
1. Schema: `pre_exam_guides(id, book_id FK→books CASCADE, title, content LONGTEXT, based_on_exam_ids TEXT nullable comma-separated, timestamps)` — book-scoped only; zero writers/routes/flow (grep-verified).
2. Rival intents: per-user/per-session record is dead on schema (no user_id); high-confidence fit is the Farsi exam prompt (2025-05-30) + the ordering/provenance semantics of the exam cluster.
3. Test rig to clone: `StoryLessonPedagogyTest` (`OpenAI::fake` + `assertLastPromptContains`) and `LessonsSurfaceHttpTest` (guest gates, CSRF-off) — full suite must stay green.

**File:** `docs/research/10_preexam_guide_intent.md`
