# Subagent report `ses_f41ac89e2ffes1IL09pnZ5QHEE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f4204ac5fffeh0R6ATVPy6LxPx`
- title: OCR pipeline intent research (@general subagent)
- started: 2026-09-20T10:18:55Z
- messages: 30
- tokens in/out/reasoning: 80551/12709/0

---

Research complete; wrote `docs/research/09_ocr_pipeline_intent.md`. (The LSP diagnostics are pre-existing, in files I did not touch.)

**Pipeline gist:** `book:process-pdf` → PdfProcessingService converts PDF→base64 images → Gemini OCR text → `book_page` rows; then `ProcessSectionOcr`/`runOcrForPage` ask Gemini for a single ordered JSON block-array (heading/paragraph/formula/list/table/json_table/graph placeholder), graph placeholders trigger a second Gemini call emitting raw JSXGraph JS (`javascript_graph` blocks); `CompletePagePipelineCommand` (`book:complete-page-pipeline`) chains clean→summary→teaching→review→memory-trick on `book:complete-page-pipeline`. On `main` the entire transport survives namespace-repointed (diff is namespaces+formatting only); tables re-created in the Dec-2025 schema migration.

**Doctrine gist:** `exam_learning_prompt.md` + `ai-book-subject-based-summery.md` (both only on `code-state-on-server`) demand: cinematic character-driven درسنامه where each economist/theorist gets a scene + behavioral trait + unique symbolic memory hook; exam reverse-engineering of repeated concepts; explain why the correct option is right and distractors wrong per-book; incremental delivery gated on "بعدی" with terminal "خلاصه به پایان رسید." and per-chunk answer-yield estimate.

**Gaps vs intent:**
- Zero tests for the whole OCR/block pipeline (no `tests/` refs to PdfOcr/runOcrForPage/PageContentBlock/CompletePagePipeline).
- The doctrine layer is entirely missing — no lesson model, pacing state machine, or reverse-engineering service on any branch.
- Lost only: `BookUploadController` image-paste path + mirrored `HttpControllers/` dup.

**Work units (backend-first, mocked `MemoryBuilder`/`PromptBuilder`/`Gemini` seams, zero frontend):**
1. OCR ingest service — success/cold/validation/LLM-failure/idempotency tests (`OcrIngestTest`).
2. Page-structuring service (extracted from `runOcrForPage`) — JSON valid/invalid/type-mapping/idempotent.
3. Graph refinement service — JS ok→`javascript_graph`, fail→`image_placeholder`, board-id sanitize.
4. Lesson upload + exam reverse-engineering — heat list, cold/validation/LLM-failure.
5. Character-driven lesson generation (`DarsnameGenerationService`, `PromptBuilder` extension).
6. "بعدی" pacing state machine — resume-safe, terminal line, mid-sequence LLM-failure doesn't advance.
7. Read seam + full-chain scenario test + `artisan test` green.
