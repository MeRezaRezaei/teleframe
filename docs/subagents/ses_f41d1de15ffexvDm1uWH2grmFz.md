# Subagent report `ses_f41d1de15ffexvDm1uWH2grmFz`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f4204ac5fffeh0R6ATVPy6LxPx`
- title: Retry: branch archive audit (@general subagent)
- started: 2026-09-20T09:38:09Z
- messages: 21
- tokens in/out/reasoning: 87227/16007/0

---

Done. Wrote `docs/research/06_branch_archive_audit.md` (LSP noise is pre-existing, untouched).

**Apps found per branch:**
- **`code-state-on-server`** (448 files, 325 commits, tip `f6696b9`): exam-taking/practice app (finished — `d560a5f`, `a5a00a8`), chat + 5-axis psychology profiling (finished), half-commented Jalali calendar (`Calender/`+`Calander/`), abandoned AI terminal REPL (`LaravelAi`), Google-PDF translate scaffold, and the branch-unique doctrine `manual/Gemini/exam_learning_prompt.md` (`c670a67`).
- **`origin/master`** (`1523b24`, orphan snapshot, 475 files): superset — full **OCR/PDF → structured → graph content pipeline** (`BookOcrController`, `PdfOcrService`, `PageContentBlock`, `CompletePagePipelineCommand`, graph-renderer blade, 2025-08 migrations), complete calendar (`Calendar/`), book/course exam **report + question exports** (`downloadExamReport`).
- **`main`** re-created OCR, exam modes (Arena/Gym/Oracle), Psychology, Calendar, Summary; doctrine set byte-identical except the two Gemini prompts.

**Verdicts:** OCR book app = *abandoned-on-master, partially recreated-on-main* (image-paste upload, `BookUploadController`, `BookContentController` viewer lost). Exam engine, psychology, calendar, report = *recreated-on-main*. REPL + Google translate = *abandoned*.

**Most important intent the backend must absorb:** the **OCR textbook → structured AI study-content pipeline** from `master` — including `PageContentBlock` rich content and the Gemini reverse-engineered *character-driven story lesson (درسنامه)* workflow that the `exam_learning_prompt.md` explicitly specifies.
