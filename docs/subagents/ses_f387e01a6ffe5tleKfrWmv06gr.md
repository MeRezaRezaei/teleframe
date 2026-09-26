# Subagent report `ses_f387e01a6ffe5tleKfrWmv06gr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3882c752ffe1ANNQ0Dm5nXl0W`
- title: Audit Book services + Temporal (@general subagent)
- started: 2026-09-22T05:06:20Z
- messages: 17
- tokens in/out/reasoning: 43968/11143/0

---

# Audit Findings — HAND_OF_THE_KING

## Transactional integrity ("all or nothing")

1. **major | app/Book/Services/PracticeExamService.php:111-160** — `storeAnswer()` writes to 3 tables (`UserExamAnswer`, `ExamQuestionUserStat`, `UserExamSession.status`) with **no** `DB::transaction`. Mid-sequence failure → answer stored but stats/session diverge. Fix: wrap all three writes in one `DB::transaction`. Tested: partial (happy-path HTTP flow only, no failure injection).

2. **minor | app/Book/Services/PracticeExamService.php:162-180** — `storeSkippedAnswerInfo()` = the non-scorable branch of `storeAnswer()` (dup write of `chosen_option=null`, `is_correct=null`) plus a session update, again non-transactional. Fix: delegate to `storeAnswer` or wrap both writes. Tested: partial.

3. **minor | app/Book/Services/PdfProcessingService.php:33-35,62-64** — `File::deleteDirectory($tempDir)` runs only after the loop; a `File::get()` throw hands mid-loop and leaks the temp dir. Fix: `try/finally`. Tested: no (mocked seam only).

## Command idempotency

4. **major | app/Console/Commands/ExtractBookPagesManual.php:32-36** — creates a `BookSection` unconditionally → **re-run = duplicate section** plus full re-OCR into it. The `updateOrCreate` at :72 is safe but scoped to the always-empty new section. Fix: `firstOrCreate` the section by `(book_id, slug)`; make the "already has text" guard (:51-58) consult section by slug first. Tested: no.

5. **major | app/Console/Commands/ExtractBookPagesManual.php:51-58** — the `mb_strlen > 300` skip guard is **dead code**: it queries pages of the just-created section, which is always empty. Tested: no.

6. **major | app/Console/Commands/ProcessPdfOcrCommand.php:49-53** — PDF source is deleted in `finally` even on partial failure; a re-run after a mid-loop failure is impossible (file gone). Page-level dupes are prevented only because `extractAndStorePages` uses `updateOrCreate`. Fix: delete only on full success (track failed-pages count). Tested: partial.

7. **nit | app/Temporal/Workflows/BookIngestionWorkflow.php:14-23 + app/Temporal/Activities/ExtractTextActivity.php:12-15** — the "ingestion" workflow only uppercases the book title; it never touches the book/DB. Every `hand:ingest-book` / post-OCR dispatch is a no-op round-trip (not an idempotency issue, a stub issue — see #14). Tested: yes (BookIngestAppDispatchTest).

**Safe-to-rerun summary:** `ProcessSectionOcrCommand` (yes — resumable, skips pages w/ contentBlocks, delete+recreate inside txn); `CompletePagePipelineCommand` (yes — every step guarded by field presence); `ExtractFactsCommand` (yes — unique `(user_id, fact_text)` + `no_new_facts` dedup); `Book:process-pdf` (page-level only — PDF deleted); `book:extract-pages-manual` (no); `hand:ingest-book` (yes but meaningless).

## Error paths

8. **major | app/Book/Services/PdfOcrService.php:62-69 + app/Console/Commands/ProcessPdfOcrCommand.php:43** — catch–log–`continue` swallows every page failure, then the command prints **"✅ Successfully completed OCR job"** and deletes the PDF. Real data loss mid-loop, misreported. Fix: collect failures, throw/report at end; command exits non-zero and keeps the file. Tested: partial.

9. **minor | app/Console/Commands/CompletePagePipelineCommand.php:31-79** — no try/catch around any `BookAIService` call; one OpenAI exception aborts the whole run (re-run recovers via guards, but no log of where). Fix: per-page try/catch + `Log`. Tested: no.

10. **minor | app/Console/Commands/ExtractBookPagesManual.php:40-41** — uses `exec()` with unescaped `$pdfPath` (shell injection via CLI arg) and unhandled Gemini exceptions kill the loop mid-run. Fix: `Process`/`ProcOpen` with array args; per-page try/catch. Tested: no.

## Pagination / limits / loops

11. **minor | app/Console/Commands/CompletePagePipelineCommand.php:16-22** — `BookPage::...->get()` loads **all** OCR pages + relations in one shot; no chunking. Same pattern in `PracticeExamService::getPrioritizedExamsForUser` (:22, all exams+questions). Fix: `chunkById` (and `paginate`/limit). Tested: no.

12. **minor | app/Console/Commands/ExtractBookPagesManual.php:41** — `mutool draw` renders the **entire PDF** even when only `start..end` are wanted, and `tmp_pages_<uniqid>` (never cleaned) accumulates large images on repeated runs. Fix: `mutool` page-range args + `finally` cleanup. Tested: no.

13. **nit | app/Book/Services/PdfOcrService.php:30** vs `ExtractBookPagesManual.php:44` — two page-numbering conventions (`startPage + 0-based index` vs absolute mutool numbers); `--start-page=1` default hides an off-by-one when a PDF has non-trivial front matter. Fix: single convention + PASS-through start index. Tested: partial.

## Duplicated OCR/prompt logic

14. **major | app/Book/Traits/ManagesOcrPrompt.php:7-44 vs app/Book/Services/PdfOcrService.php:78-86** — **two divergent OCR prompts** for the same pipeline: JSON-blocks (`ManagesOcrPrompt`, used by ProcessSectionOcrCommand, BookOcrController, PdfUploadController, ExtractBookPagesManual) vs plain-text (`PdfOcrService.getOcrPrompt`). Result: pages get structurally different data. The whole block-structuring loop (fence-strip → whitespace-sanitize → `json_decode` → graph-refine → `PageContentBlock::create`) is pasted in **3 places**: `ProcessSectionOcrCommand.php:54-134`, `BookOcrController.php:38-120`, plus the plain variant. Fix: one service method + one trait prompt; make PdfOcrService consume `ManagesOcrPrompt` or drop it. Tested: partial.

15. **nit | app/Console/Commands/ProcessSectionOcrCommand.php:155-158** — `sleepBeforeGraphRefinement()` re-implemented (also in BookOcrController) instead of living in the trait next to `getGraphRefinementPrompt`. Tested: partial.

## Dead methods

16. **nil** — every audited public method has a caller under `app/` (controllers/commands). `selectModelBasedOnLength` is protected, used internally. No dead code found in the audited set.

## Test coverage

| Unit | Tested? |
|---|---|
| PdfOcrService / ProcessPdfOcrCommand | yes (OcrIngestTest) |
| PdfProcessingService | no (mocked at seam only) |
| PracticeExamService | partial (ExamPracticeFlowHttpTest, PracticeAuthorizationPolicyTest) |
| BookAIService | partial (PreExamGuideGenerationTest, StoryLessonPedagogyTest; ~19 of 22 methods unexercised) |
| IngestBookAction / BookIngestWorkflowCommand | yes (BookIngestAppDispatchTest on live Temporal) |
| ProcessSectionOcrCommand | yes (PageStructuringTest incl. resume + re-run-skip) |
| CompletePagePipelineCommand | **no** |
| ExtractBookPagesManual | **no** |
| ExtractFactsCommand | yes (ExtractFactsCommandTest) |
| ManagesOcrPrompt trait | indirect only (via PageStructuringTest) |
| RendersContent trait | **no** (render path untested) |

## Ruled fine

- `ProcessSectionOcrCommand.php:74-134` — correctly wraps BookPage+blocks+clean_text in `DB::transaction`; resumable & tested (one caveat, #17).
- `PracticeExamService::completeSession / completeSessionIfEmpty / getSessionResultsData` — single-table updates, consistent score semantics.
- `RendersContent` — CommonMark converter locked to `html_input=escape`, unsafe links off; `image`/table content HTML-escaped.
- `IngestBookAction` — single-table read + dispatch; fine.
- `ExtractFactsCommand` — ID 0/1 handling and dedup path fine.

**17. (note, minor) | ProcessSectionOcrCommand.php:91,93** — the `DB::transaction` at :74 stays open across the graph-refinement `Gemini::imageToText` API call + `sleep(15)`; on a bulk run this holds connections. Move the API call out of the transaction or shrink it to commit-per-page before the secondary call. Tested: yes.
