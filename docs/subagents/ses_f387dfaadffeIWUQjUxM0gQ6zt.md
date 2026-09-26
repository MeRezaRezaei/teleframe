# Subagent report `ses_f387dfaadffeIWUQjUxM0gQ6zt`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3882c752ffe1ANNQ0Dm5nXl0W`
- title: Audit commands + jobs idempotency (@general subagent)
- started: 2026-09-22T05:06:22Z
- messages: 22
- tokens in/out/reasoning: 42172/17524/0

---

# Business-Logic Audit — Console Commands (+ 2 Jobs)

## 1. Idempotency per command

| Command | Safe to re-run | Why |
|---|---|---|
| `book:clean-all-ocr` | **YES** | `whereNull('clean_text')` guard (CleanAllOcrPagesCommand.php:16) |
| `book:clean-ocr` (single) | **NO** | no guard; re-runs LLM + overwrites `clean_text` (CleanBookOcrPageCommand.php:25) |
| `book:summarize-one` | **NO** | no `summary_text` guard; re-runs LLM + overwrite (SummarizeOneBookPage.php:24) |
| `book:summarize-all-clean-pages` | **YES** | `whereNull('summary_text')` guard (:17) |
| `book:section-summarize` | **NO** | no guard; overwrites section summary (SummarizeOneSectionCommand.php:31) |
| `book:summarize-sections` | **YES** | `whereNull('summary_text')` guard (:18) |
| `book:review-one/one-page/review-section/…` (3 singles) | **NO** | no `review_text` guard; re-runs LLM + overwrite |
| `book:review-all` | **NO — broken** | calls the wrong command (see §3, critical) |
| `book:review-sections` | **YES** | `whereNull('review_text')` guard (:17) |
| `book:memory-one/trick-section/memory-trick-one` (3 singles) | **NO** | no `memory_trick_text` guard; re-runs LLM |
| `book:memory-all` / `book:trick-sections` | **YES** | `whereNull('memory_trick_text')` guards (:16/:17) |
| `book:teach-one/teach-section/teach-book` | **NO** | no guard; overwrite |
| `book:teach-all` / `book:teach-sections` | **YES** | `whereNull('teaching_text')` guards (:18/:18) |
| `book:stream-summary` | **YES/partial** | resumes from existing parts; at target it only re-merges `full_summary` via `updateOrCreate` (StreamSectionSummaryCommand.php:57) |
| `book:multi-summary` | **YES** | parts counted + `updateOrCreate` per page (BookAIService.php:950); but retry loop never gives up |
| `book:generate-chapter-summary` | **YES** | `status===2` early-exit (GenerateChapterSummaryCommand.php:29) |
| `exam:extract-questions` | **NO** | re-run inserts a fresh `ExamQuestion`+options set per page, no "already extracted" check (ExtractExamQuestions.php:84) |
| `exam:batch-extract` | **NO** | blind re-run of whole ID range every time (BatchExtractExamQuestions.php:22) |
| `score:*` (all 6) | **YES (rows) / NO (cost)** | services use `updateOrCreate`/`updateOrCreateScore` → no dup rows, but every run re-calls the LLM over all messages |
| `hand:daily-pipeline` | **NO** | re-run re-dispatches `ExtractUserFactsJob` + `score:all` for every eligible user; no "ran today" guard |
| `test:exam-relations` | **NO** | re-run hits unique constraints (slug `islamic-banking`, code `ECON-104`) mid-way with no transaction |

`fact` ingestion itself is de-duped only *by prompt* (FactExtractionService.php:88-115, LLM-judged), then one guarded save — duplicates are not structurally prevented.

## 2. Exit codes / swallowed failures

- **MAJOR** | BatchExtractExamQuestions.php:19 | `return;` (no value) after `$this->error()` on `start>end` → exit **0**; success path (:34) also returns nothing → 0 even if every exam failed | `return 1;` | no test for class
- **MAJOR** | BatchExtractExamQuestions.php:27 vs :28 | says "Sleeping 60 seconds…" but `sleep(1)`; not idempotent | `sleep(60)` | no test
- **major** | All "All-*" loopers swallow per-item errors and always `return 0`: GenerateReviewTextForAllSectionsCommand.php:34-42, SummarizeAllBookSectionsCommand.php:48-56, SummarizeAllCleanPages.php:37-46, GenerateMemoryTrickForAllSectionsCommand.php:37-45, GenerateTeachingTextForAllSectionsCommand.php:40-47, CleanAllOcrPages.php:30, GenerateTeachingTextForAllPages.php:33, GenerateMemoryTrickForAllPages.php:28 | even if every item failed, cron sees success | track failures, return 1 if any | none
- **minor** | generateExplanationForAllTopicsCommand.php:39 | ignores sub-command exit code | check + `return 1` | none
- **minor** | GenerateSectionTopicsCommand.php:32, generateExplanationForTopicCommand.php:32 | `handle()` returns void → always 0 regardless of outcome | track + return | none
- **minor** | geminiCommand.php:27-40 | no return, `dump()`, dead commented code | return 0/remove | none

Good exceptions (correctly propagate failures): HandDailyPipelineCommand.php:54, ScoreAllCommand.php:41, all Review/Teaching/Memory singles, StreamSectionSummary, ScoreUser*.

## 3. Duplicate families

**GenerateReviewTextFor\* (5 cmds)** — near-identical 3×40-line boilerplate singles delegating to `BookAIService::generateReviewText/generateSectionReviewText/generateBookReviewText`; the two "All" commands re-implement the loop differently (one `$this->call`, one `Artisan::call`).
- **CRITICAL** | GenerateReviewTextForAllPagesCommand.php:29 | calls `book:review-one` (the **book** command, signature `{bookId}`, while `book:review-one-page {pageId}` exists) passing `'pageId'` — undefined arg / missing `bookId` → every iteration fails; `book:review-all` can never generate page reviews | `$this->call('book:review-one-page', ['pageId' => $page->id]);` | no test for class

**GenerateMemoryTrickFor\* (5)** — same 40-line boilerplate; `book:memory-all` delegates correctly to `book:memory-one`; `book:trick-sections` re-implements the loop in-command. Shares service.

**GenerateTeachingTextFor\* (5)** — same pattern; `teach-all` delegates to `book:teach-one`, `teach-sections` re-implements loop directly. Shares service.

**Summarize / Stream / Chapter (9 cmds)** — four overlapping storage paths for "long-form summary of a section/book":
- `book:section-summarize` + `book:summarize-sections` → `generateSectionSummary` → `BookSection.summary_text`
- `book:stream-summary` → `BookSummaryPart`/`BookSeasonSummary.full_summary`
- `book:multi-summary` + `book:create-multi-summary` → `BookMultiSectionSummary[Part]`
- `book:generate-chapter-summary` → `ChapterSummary`/`ChapterSummaryPart`
`book:season-summary-one` → `generateSeasonSummary` (5th path). 6 "All" loops each inline `foreach + sleep(x)` with no shared rate-limit/loop helper. Deduped singles vs All: SummarizeOneSectionCommand vs SummarizeAllBookSectionsCommand both wrap `generateSectionSummary`; single re-implements summary.

**ScoreAll vs Score\* (6)** — **well structured**: ScoreAllCommand orchestrates the 5 topics via `Artisan::call` and fails on any 1. The 5 per-topic commands are ~90% copy-paste (identical 64-line scaffold, only service class + table differ). Shares `AspectScoringService/MotivationScoringService/…`, all `updateOrCreateScore`. Issue is duplication, not divergence.

## 4. Jobs

- **minor** | ExtractUserFactsJob.php:22-37 | no `$tries`, `$timeout`, `$backoff`, or `failed()`; default Redis timeout (60s) can kill the 3-sequential-LLM-call pipeline midway → fact run silently lost (no `failed_jobs` handling) | add `public $timeout=300;` + `$tries`/`failed()` | tested via QueueRabbitMqAppUsageTest/ExtractFactsCommandTest (service path)
- **nit** | BaremetalProofJob.php:22 | empty `handle()`, no failures — intentional proof job, fine | leave; add `$timeout` | YES (QueueRabbitMqAppUsageTest)
- Queues are configured: default `QUEUE_CONNECTION=redis` (.env:38), `rabbitmq` driver wired (config/queue.php:75), jobs dispatch on `rabbitmq` (HandDailyPipelineCommand.php:45). No scheduler-less job loops.

## 5. GuardsAiProfile (Concerns/GuardsAiProfile.php)

Guards on `aiProfile !== null && api_key non-empty && memoryModel non-null` (:9-16). Solid. Queue: `cliNeutral`/`cliSuccess` both return 0 (redundant). Ordering smell: ScoreUser* commands fetch all messages *before* the profile guard (ScoreUserCharacterCommand.php:33-49) — wasteful, harmless. Trait itself fine (used by ScoreAll; rule-fine).

## 6. The big-smell trio

- **HandDailyPipelineCommand** — clean loop, correct exit codes, real eligible-user filter; tested (CommandSchedulingTest.php). Only smell: scheduled `15 3 * * *` with **no last-run guard** → every manual re-run re-extracts + re-scores ALL eligible users (5 LLM calls/user/day) | **major** | HandDailyPipelineCommand.php:42-50 | add a `hand_daily_pipeline_runs` marker (user_id + date) and skip already-processed users | tested YES
- **VendorLearnCommand** — **minor** | :56 | `base_path($this->option('output'))` allows arbitrary path/overwrite (no `is_dir` check on parent); also `mustRun()` output parsing via `end($parts)` OK | constrain output to a whitelisted dir | no test
- **geminiCommand** — **major leftover debug** | geminiCommand.php:29-39 | dead commented code, hardcoded `storage/app/private/p.jpg`, `dump($r)`, description "Command description"; always exits 0 | delete or gate behind env/debug | no test

## Ruled-fine (spot-checked, no action)

GenerateBookSummaryCommand, GeneratePreExamGuideCommand (DB-idempotent via `PreExamGuide::updateOrCreate`, covered by PreExamGuideGenerationTest.php), GenerateOneSeasonSummaryCommand, GenerateChapterSummaryCommand (**except** §below), StreamSectionSummary, CreateMultiSectionSummary, ClearSectionTextCommand (confirm-gated), ScoreAll + ScoreUser\* (row-idempotent), GuardsAiProfile trait.

## Open loops that run without a limit

- **major** | StreamMultiSectionSummaryCommand.php:41-50 | on repeated LLM failure: `continue` → waits 15-25s and retries *forever*, unbounded cost, never exits non-zero | `$retries` cap (e.g., 3) → `return 1` | no test
- **major** | GenerateChapterSummaryCommand.php:36-53 | `while(true)` with no max-page guard; termination depends solely on the AI emitting `<<END>>` (status→2); a model that never does runs 12-20s/iter forever | cap `$summary->page_count` (or iterations, e.g. 50), die non-zero | no test

## Job sleep/loop nits

- **minor** | BookAIService.php:817 / :891 | next page = `count()+1` not `max(page_number)+1`; deleting a part or parallel run renumbers/re-generates pages | use `max('page_number')+1` | no test
- **minor** | BookAIService.php:1169,1172,1206 | `dump()` leftovers in `generateSectionTopics`/`generateExplanationForTopic` | remove | no test
- **minor** | TestExamModelRelations.php:23-78 | hardcoded seeds, no transaction, crashes messy on 2nd run | wrap in `DB::transaction` + unique-safe lookups | no test
- **nit** | ExportProjectCommand.php:73,108 | output file can sit inside the scanned tree (self-inclusion on `--all-files`); `.gitignore` patterns passed to `Finder::exclude` still carry `\n` | exclude the output path; trim patterns | no test

**Bottom scale:** 1 critical (book:review-all misdelegation), ~6 major (batch/exam duplicate extraction, 2 unbounded loops, daily-pipeline no run-guard, swallowed-failure All-* exit codes, gemini leftover debug), ~10 minor, ~5 nit.
