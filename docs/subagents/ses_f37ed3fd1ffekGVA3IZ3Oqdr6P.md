# Subagent report `ses_f37ed3fd1ffekGVA3IZ3Oqdr6P`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G12a book-exam spine+personalization (@general subagent)
- started: 2026-09-22T07:44:27Z
- messages: 75
- tokens in/out/reasoning: 2248627/143238/8125

---

## G12a (B1.1 Book→Exam spine + B1.2 prioritization/token-economy) — complete

**Shipped**
- `database/migrations/2026_09_22_000004_add_book_id_to_exams.php` — nullable `exams.book_id` FK + index, backfilled from `book_course`→courses
- `Book::exams()` builder (direct FK OR pivot fallback) + `Exam::book()` / `book_id` (`app/Models/Content/Book.php:75`, `Exam.php`)
- Consumers re-pointed off first-course heuristics: `ExamReverseEngineeringService.php:80`, `PreexamGuideController.php:20`, `BookAIService.php:771`
- `app/Services/Exam/PrioritizationScorer.php` (recovery Σ incl/seen/debt/unresolved × anchor boost) wired into `PracticeExamService::getPrioritizedExamsForUser`; no signals → stable id order
- `docs/research/12_token_economy_decision.md` — no-currency ratified, exam start ungated

**Tests** (+15): two-course both-exams coverage in reverse-engineering + pre-exam-guide; `ExamPrioritizationTest` (3); `ExamTokenEconomyTest` (2)

**Verify**: `vendor/bin/pint` clean on all changed files; `php artisan test` → **395 passed / 4 skipped / 2645 assertions** (baseline 380/2588). Design doc §4 + goals ledger updated with the G12a DONE record.

Next per backlog: P2 hygiene items (B2.1–B2.6) — say the word and I'll continue.
