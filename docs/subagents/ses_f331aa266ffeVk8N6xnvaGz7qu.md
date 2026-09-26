# Subagent report `ses_f331aa266ffeVk8N6xnvaGz7qu`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G19 sanitize exception output (@general subagent)
- started: 2026-09-23T06:12:58Z
- messages: 215
- tokens in/out/reasoning: 668754/130133/835

---

We finished **G19 — exception-message hygiene** and committed it. What was done:

**Learner surfaces** (`d6a0369`): `DashboardController` catch widened to `\Throwable`, now `report()` + a new `StartExamSession::isHonestMessage()` allowlist that keeps the two intentional honest sentences verbatim, else generic. `CourseHub` toasts/flashes the same sanitized-or-honest message. `LessonPacingService` → generic chunk-failure message. `ExamReverseEngineeringService` deliberately kept raw (G11 admin-truth column, never rendered).

**Admin surfaces** (`7791ec7`): `PreexamGuide` (Farsi), `ExamController`, `PdfUpload`, `BookPdfImport`, `ExamBatchUpload`, `BookOcr` — all `report($e)` + generic phrase, `<surface>…Please try again.`; unused `Log` imports removed.

**Tests**: 8+ error-path tests pin the contracts. Key discovery: this Laravel has no `Log::fake()` — used `Log::listen(MessageLogged)` with closures; the Livewire harness re-boots app singletons, so CourseHub asserts the wire-observable half and log-detail is pinned on every non-Livewire surface.

**Docs** (`4845837`): 11c minor #5 RESOLVED with evidence; stale 11b #10/#14 flipped FIXED.

**Suite**: 6 skipped, 477 passed, 3072 assertions (was 472/6/3048). Pint PASS. No COMPLETE_GUIDE changes.

G19 is check-marked (`d634abf`); extraction pass 1 then surfaced **G20** — review-queue determinism in `ReviewCalculatorService` (11b minors #15/#16/#17: unordered `limit(50)` scan, question-scoped physics, boost path dropping bucket/schedule), verified in code, indexed (`52b7ec8`).
