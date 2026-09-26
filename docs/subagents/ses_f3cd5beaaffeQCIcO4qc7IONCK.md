# Subagent report `ses_f3cd5beaaffeQCIcO4qc7IONCK`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Audit book/OCR + ingestion surfaces (@explore subagent)
- started: 2026-09-21T08:52:01Z
- messages: 16
- tokens in/out/reasoning: 82856/6424/0

---

# Book/OCR/Ingestion Surface Audit

**(a) Pipeline steps — entry points & coverage** (all 4 suites pass: 31 tests/132 assertions)

| Step | Entry point | Test |
|---|---|---|
| Admin PDF import | `app/Book/Http/Controllers/BookPdfImportController.php:25` upload → `:71` store; route `routes/web.php:124-127` | **NONE** |
| PDF→images | `app/Book/Services/PdfProcessingService.php:12/42` (`pdftoppm`) | NONE |
| Raw OCR (command) | `app/Console/Commands/ProcessPdfOcrCommand.php:17` → `PdfOcrService::extractAndStorePages` `app/Book/Services/PdfOcrService.php:17` → `book_pages.ocr_text` | `OcrIngestTest` (persist/skip/failure/idempotent/cleanup) |
| Structured OCR (command) | `ProcessSectionOcrCommand.php:22` → blocks `:116`, graph `:98` | `PageStructuringTest` (blocks/graph/resume/skip) |
| Structured OCR (HTTP) | `BookOcrController::runOcrForPage:32`, route `web.php:130` | `PageStructuringTest:190-233` |
| Render | `RendersContent::getRenderedPageContent` `app/Book/Traits/RendersContent.php:19` | `FrontendBookSeamRenderTest:119/162` |
| Admin editor | `BookOcrController::editor:123`, route `web.php:131` | `FrontendBookSeamRenderTest:148/174` |
| Public book view | `BookContentController::show:20`, route `web.php:112` | `FrontendBookSeamRenderTest:90/108` |
| Ingested-contents viewer | `app/Http/Controllers/User/IngestedContentsController.php:12/24`, `web.php:66-67` | `IngestedContentViewerHttpTest` (index/show, scoping, empty state) |

Pipeline **is** end-to-end for the command/HTTP-OCR path; the web PDF-import path is untested.

**(b) Models with NO controller/route**: `BookMetadata`, `BookTag`, `PageBlockImage` (relation-only). Also `DarsnameLesson`, `ImportantPoint`, `MemoryTrick`, `PreExamGuide`, `SectionTopic`, `StudentQuestion`, `TopicExplanation` (Lesson/LessonSession reachable via `LessonController`). `Book` uses Scout `Searchable` (Meili) but nothing in `app/Book` references redis/rabbit/temporal/meili/searchable.

**(c) Dead / half-wired paths**
- `BookContentController` section/page branches (`:40-69`) unreachable — route restricts `whereIn('type',['book'])` (`web.php:112`).
- Download dead: `app/Http/Controllers/BookDownloadController.php` never routed; `BookController::downloadText:105` not in resource routes. `BookDownloadController` also reads nonexistent `$book->clean_text`.
- **Missing editor save**: editor blade is read-only (`textarea readonly`), no POST/update route for `PageContentBlock` edits.
- `BookPdfImportController::store` + `BookPageController::store` + `PdfUploadController::store` have no tests.
- Cleanup commands exist (`CleanAllOcrPagesCommand`, `CleanBookOcrPageCommand`).

**(d) Top 3 gaps/tests**
1. Wire + test admin editor **save** (currently read-only; content blocks can only be written by Gemini).
2. Route + test **book download** (fix `clean_text` bug; both download controllers currently unreachable).
3. Add end-to-end test for `BookPdfImportController` upload→preview→store (primary ingest UI, zero coverage).
