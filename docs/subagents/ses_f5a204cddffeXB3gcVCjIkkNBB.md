# Subagent report `ses_f5a204cddffeXB3gcVCjIkkNBB`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Data layer deep dive (@general subagent)
- started: 2026-09-15T16:21:36Z
- messages: 26
- tokens in/out/reasoning: 242826/26760/0

---

Complete report written to `/tmp/opencode/reports/01_data_layer.md` (1161 lines).

---

**COMPACT SUMMARY**

**79 tables, 68 model files across 8 subdirectories, 18 migrations.**

**Schema highlights:**
- **Exams/Questions**: `exams` → `exam_questions` (options normalized to `exam_options`), 2 session tables (`user_exam_sessions` + `exam_sessions`), `exam_session_queues` for randomized ordering, `exam_question_user_stats` for per-user aggregates (seen/correct/incorrect counts + `cognitive_debt` + `total_duration`)
- **4 overlapping event/sensor systems**: `exam_events` (normalized EAV graph), `exam_interaction_logs` (physics/kinetic data: velocity, confidence, waffle_count, dwell), `exam_telemetry` (JSON payloads), `telemetries` (polymorphic black box)
- **Smart Buckets**: `exam_review_queues.bucket_category` indexed column exists but no seed data populates the bucket names (Growth/Retention/Slip/Stagnant)
- **No `mastery_status` column anywhere** — spec's MASTERED/RECOVERED/HESITANT/STAGNANT must be derived by combining `exam_question_user_stats` + `exam_review_queues` + `user_exam_answers` + `user_question_strategies`
- **AI Book**: `books` → `book_sections` → `book_pages` → `page_content_blocks` (with images, content types). AI-generated content stored in 4 summary systems (chapter, book, season, multi-section). `memory_tricks`, `important_points`, `student_questions` per section/page.
- **Psychology**: 5 reference tables (character_aspects, core_values, core_motivations, emotional_patterns, identity_themes) + 5 score tables + user_facts
- **Strategy**: `user_question_strategies` with strategy_type='PIN' or 'FREEZE' (1 row per user-question)

**Critical gaps found:**
1. `courses.semester_id` column missing from all migrations but declared in `Course` model — relationship broken
2. `BookSeasonSummaryPart` model file does not exist — table does, FK does, runtime error
3. `ExamQuestion` declares `metadata` column/cast that doesn't exist in schema
4. Two incompatible `exam_event_types` seeders with conflicting data, **neither auto-seeded**
5. Spec's `UserActionLog` with act codes (ACT_ELIM, ACT_CHECK, ACT_LUCKY, NAV_SKIP) **never implemented** — closest: `exam_event_types` names differ, `exam_interaction_logs` has similar data with different column names
6. `ExamReviewQueue` + `ReviewQueue` = exact duplicate models mapping to same table
7. `user_exam_answers.is_recovered` exists in DB but not in model fillable; `seconds_taken` in fillable but not in DB
8. `UpdateUserNote.php` is an Action class living in the `Models/` directory with wrong namespace
