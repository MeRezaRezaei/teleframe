# Subagent report `ses_f3882e1fcffex6gM4o8ag2k2Dx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Audit models+schema (@general subagent)
- started: 2026-09-22T05:01:00Z
- messages: 44
- tokens in/out/reasoning: 128655/33747/0

---

Audit complete. Report written to `docs/research/11a_models_schema_audit.md`.

**Counts:** 0 critical · 5 major · 18 minor · 6 nit.

**Major:** M1 `courses` lacks `semester_id`/`image_url`/`credit_hours`/`color_hex` yet `Course::semester()` + MissionControl dashboard read them (silent no-op, live path). M2 `Semester::questions()` hasManyThrough hits nonexistent columns (latent 500). M3 `ExamQuestion::toSearchableArray()` reads `option_a..d` dropped by 2025-12-19 normalization → search index fills nulls. M4 `DatabaseSeeder` never wires `SemesterSeeder`/`ExamEventTypeSeeder` → fresh DB can't upload exams and drops every `exam_event` silently (only tests seed event types). M5 `exam_interaction_logs` carries two FKs to `user_exam_sessions` (`user_exam_session_id` + `exam_session_id`), both written, one read.

**Highlights (minor):** phantom fillables (`seconds_taken`, ExamQuestion `metadata`); dual models per table (`ReviewQueue`/`ExamReviewQueue`, duplicate `App\LaravelAi\Models\AiSession`); six dead content tables (student_questions, memory_tricks, user_question_strategies, topic_explanations, book_metadata, book_tags); un-indexed FK columns; dual divergent migration definitions (guarded); `pint --test` red on 51 files.

**Verdicts:** (1) fresh-install schema coherent; risk lives in backup-upgrade duplicate migrations and the dual-FK wart. (2) models clean where schema exists, but phantom columns and coexisting duplicates need consolidation. (3) highest-value fix is wiring the two seeders (M4), then pint across the domain.
