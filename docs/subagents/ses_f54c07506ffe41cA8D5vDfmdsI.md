# Subagent report `ses_f54c07506ffe41cA8D5vDfmdsI`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Fix real-app backend seams: scoring/gym (HOTK) (@general subagent)
- started: 2026-09-16T17:24:23Z
- messages: 64
- tokens in/out/reasoning: 145091/48979/3199

---

## Report

**Root seam** — `app/Http/Controllers/LabController.php:22` (`completeSessionWithScore`): scorable gate used `$answer->question->correct_option !== null`, but the normalize migration (`2025_12_19_080302_normalize_exam_questions`) **drops that column** and the real importer (`ExtractExamQuestions`) never writes it — verified live: sqlite `PRAGMA table_info(exam_questions)` has no `correct_option`, 7/7 questions carry the key only in `exam_options.is_correct`. So every gym/retry completion wrote `score = 0` while report/dashboard read `session.score` → 0/blank. (Ledger seam 3ccb813/663e4e7 already present in tree but the score it persisted was always 0 against live data.)

**Fix** — gate on the normalized source of truth (question has an option with `is_correct=true`), mirroring the strategies + report decode:
- before: `if ($answer->question && $answer->question->correct_option !== null) {` with `load('answers.question')`
- after: `if ($answer->question && $answer->question->options->contains('is_correct', true)) {` with `load('answers.question.options')`

**Files** — `app/Http/Controllers/LabController.php` (2 lines), `tests/Feature/ExamEngineTest.php` (+1 multi-question completion/decode test using `ReportController`'s shuffle-map decode seam untouched).

**Verification** — `php -l` clean both; `php artisan about` boots; `ExamEngineTest`: before 3 passed → after **4 passed (53 assertions)**, including new test asserting `session.score=50` persisted on gym completion + `reviewList[].chosen_id` decoded through shuffle map. Report decode was already correct (663e4e7) and confirmed by the new test.

**Commit** — `ceecccb` (`fix: persist session.score on gym/retry completion (close real-app scoring/report gap)`)

Note: `app/Book/Services/PracticeExamService::completeSession` uses the same dead `correct_option` gate (out of my bucket) — same risk if practice data lacks that column; flagged, untouched.
