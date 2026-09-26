# Subagent report `ses_f3880f66effehBoeHTHuT8uXds`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f38829468ffeGbQ1H6R6Dry5Ar`
- title: Audit admin book blades (@general subagent)
- started: 2026-09-22T05:03:06Z
- messages: 30
- tokens in/out/reasoning: 72862/19198/0

---

Report complete. All 23 blades × controllers, routes/web.php, services, and migrations cross-checked. Every var in every **live** blade is passed by its controller — the HIGH "blade references unpassed var" bug class does **not** occur; the structural issues below are the real findings.

## CRITICAL

**1. Six routed GET endpoints render views that don't exist (500) — plus 3 real blades that are rendered by nobody**
- `resources/views/admin/books/index.blade.php` (route `admin.books.index`) — `BookController.php:21` returns `view('admin.books.books.index')`; no `admin/books/books/` dir exists. The real `admin/books/index.blade.php` is **orphaned** (nothing renders it).
- `resources/views/admin/books/create.blade.php` — `BookController.php:44` returns `admin.books.books.create` (DNE); blade orphaned.
- `resources/views/admin/books/manage-sections.blade.php` — `BookController.php:73` returns `admin.books.books.manage-sections` (DNE); blade orphaned.
- `BookSectionController.php:15,35` → `admin.books.sections.create/edit` — neither blade exists.
- `BookPageController.php:15` → `admin.books.pages.upload` — blade doesn't exist (`pages/` dir absent); route `admin.pages.upload` is a 500.
- **Covered:** `tests/Feature/AdminBookCrudHttpTest.php:298-361` asserts each GET returns 500 and `view()->exists(...) = false` (documented gap, *won't* fail CI).
- **Fix:** either create the `books/books/`, `sections/create|edit`, `pages/upload` blades, or correct the view names to `admin.books.index/create/manage-sections` so the existing blades render.

**2. Orphaned blade referencing routes that don't exist**
- `resources/views/admin/books/import/index.blade.php:9,10,24` — `route('books.import.create')`, `route('books.create')`, `route('books.show', $book)`. None exist in `routes/web.php` (only `admin.books.*` / `book-content.show`). No controller renders `admin.books.import.index`. If ever wired, it 500s.
- **Covered:** no test touches this blade.
- **Fix:** delete the file, or rename to a live route + wire a controller passing `$books` with `sections_count`.

## MINOR

**3. Wrong model attribute → count always blank**
- `resources/views/admin/books/practice/review/incorrect_course.blade.php:19` — `{{ $stat->incorrect_attempts_count }}`. Column was renamed to `incorrect_count` (`database/migrations/2025_12_20_124024_fix_merge_exam_user_stats_with_statistics.php:17`; model `ExamQuestionUserStat.php:19` fillable = `incorrect_count`; service writes `PracticeExamService.php:152`). Blade renders empty string silently.
- **Covered:** `ExamPracticeFlowHttpTest.php:236-250` asserts 200 + "Incorrect attempts" text only — never the number, so this slips by.
- **Fix:** change to `$stat->incorrect_count`.

**4. Unescaped raw AI content**
- `resources/views/admin/books/editor.blade.php:53` — `{!! $parsedContent !!}`. `RendersContent::getRenderedPageContent()` (`app/Book/Traits/RendersContent.php`) injects **unescaped** `$content` for `formula` (`'$$'.$content.'$$'`) and `image` (raw base64 data-URI), and emits `javascript_graph` as an inline `<script>` — all from OCR/AI output. Stored-XSS vector (admin-only audience).
- **Covered:** `BookEditorSaveHttpTest.php` exercises the flow; no XSS assertion.
- **Fix:** `htmlspecialchars()` the formula content; validate `image` base64 with a strict `data:image/png;...` prefix + allowlist; keep `javascript_graph` sandboxed/disabled or content-hashed.

**5. Dead `$type` branches**
- `resources/views/admin/books/show.blade.php:25,31,53` — `$type === 'book' ? … : 'View Pages'` alternate never renders: all routed renderers pass `'book'` (`BookController.php:59`, `BookContentController.php:25`), and the non-book types are unreachable because the route constrains `->whereIn('type', ['book'])` (`routes/web.php:123`). `isset($section)` at :38 references a var no routed controller passes (guarded, so harmless).
- **Fix:** drop the `:else` branches or render `section`/`page` types.

**6. Placeholder link**
- `resources/views/admin/books/show.blade.php:39` — `<a href="#">📂 {{ $sec->title }}</a>` — section navigation goes nowhere.
- **Fix:** route to `admin.books.sections.*` or `admin.books.ocr.show` per section.

## NIT

**7.** `ExamUploadController.php:22` renders `admin.books.show` **without** `type`; blade `:25/31/53` would `$type`-500 it — dead code (no route), but if routed it breaks. Fix: pass `'type' => 'book'`.
**8.** `CourseController.php:82` (`show()`, unrouted) passes `availableExams`, `takenExams`, `userCourseStats` which `courses/show.blade.php` never uses.

## Checked OK (17 blades, no findings)

| Directory | OK |
|---|---|
| `books/` (root) | edit, show (minors 5/6) — orphaned: index, create, manage-sections |
| `courses/` | 4/4 (index, create, edit, show) |
| `exams/` | 2/2 (create, show) |
| `import/` | 2/3 (create, preview) — orphaned: index |
| `ocr/` | 1/1 (manage) |
| `practice/` | 4/5 (exams/index, session/question, session/results, review/session_questions) |
| `pre-exam-guide/` | 1/1 (show) |
| `sections/` | 1/1 (upload-pdf) |

Clean sweep confirmed: every `{{ $var }}` in all 17 live blades is passed by the rendering controller, all blade `route()` names used by live blades exist, every form has `@csrf` (OCR fetch uses `meta[name=csrf-token]` present in `layouts/app/bootstrap.blade.php`), and admin routes carry `auth`+`verified`+`can:admin-only`. No missing-gate, no missing-token, no unpassed-var findings.
