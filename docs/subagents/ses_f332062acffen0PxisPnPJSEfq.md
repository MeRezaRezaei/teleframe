# Subagent report `ses_f332062acffen0PxisPnPJSEfq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 after G18 (@general subagent)
- started: 2026-09-23T06:06:42Z
- messages: 15
- tokens in/out/reasoning: 134380/17461/0

---

## VERDICT: **NEW GOAL** — Sanitize raw exception output on user-facing surfaces (11c minor #5 class, ELEVATED)

### (a) Verbatim quotes

- C5 coding doctrine (2025-04-26): *"Explicit, structured error handling — never hide errors; expose cleanly."*
- C26 (2026-09-22): *"this app is big and needs continuous double check and making sure all logics and codes are sound and documented clean coded"* (anchor for every G13-class elevation).
- C27 (2026-09-22): *"you must continue and do its backend for me in full."*

### (b) Verified-reality gap (flag line + live code)

**Flag:** `docs/research/11c_http_audit.md:34` — minor #5 "Exception messages surfaced to the UI… leaks internals (provider errors, paths, API details) into HTML/logs… no test asserts the error-path message is sanitized." **NO RESOLVED/RULED record exists** (wave-54's pass-1 lumped it as "error-display hygiene" without checking reachability; the audit's own four named files are the admin ones only).

**Adversarial live-code check — the class is NOT admin-only.** Laravel `QueryException extends RuntimeException`, so the following **learner-facing** routes flash raw internals (SQL + bindings + `file:line`) or provider/model error bodies to end users whenever an error fires on the exam/lesson path:

- `app/Http/Controllers/DashboardController.php:59-63` — `catch (\RuntimeException)` → `back()->with('error', $e->getMessage())` on auth-gated `POST /dashboard/start-session`. A DB/seam failure (e.g. any strict-mode write anomaly, the G17 class pre-fix) leaks raw SQL + paths.
- `app/Livewire/CourseHub.php:87-90` — `catch (\Throwable)` → `session()->flash('error', $e->getMessage())` on routed `/hq/course/{id}` (G14 fixed this file's argument-order bug but **kept** the raw-message flash).
- `app/Services/Lessons/LessonPacingService.php:131-135` — `'Chunk generation failed: '.$e->getMessage()` returned to the user via `POST /lessons/sessions/{session}/next` (`LessonSessionController::advance:30-34` → `back()->with('lesson_pace')`).
- `app/Services/Lessons/ExamReverseEngineeringService.php:53-55` — raw message persisted into lesson failure state.

If these catches **didn't** exist, `APP_DEBUG=false` would render Laravel's generic 500 (no leak). The blocks *create* the disclosure while trying to degrade gracefully. The codebase's own correct pattern sits beside it ("the AI surfaces already do this correctly" — `report()` + generic text, 11c:34; e.g. `DashboardController:52` already uses a generic message). Zero effective proof: 11c:34 explicit, no error-path test anywhere. Same G13-class shape as G13-G18 (flagged → never ruled → zero proof → live defect on verbatim-named end-user surfaces).

### (c) Minimum success-criteria sketch

1. Every **learner-facing** catch in the family `report()`s the exception and surfaces a generic/honest-but-clean message — never `$e->getMessage()`: `DashboardController::startSession` (catch `\Throwable` incl. QueryException; keep the two intentional honest sentences), `CourseHub::startSession` (G14 went from swallowing to flashing raw — now `report()` + generic, keep truthful 404), `LessonPacingService` error key, `ExamReverseEngineeringService` fail message.
2. Admin-side sites of the same documented class sanitized with the same `report()`+generic pattern: `PreexamGuideController:42`, `ExamController:79`, `PdfUploadController:75`, `BookPdfImportController:60`, `ExamBatchUploadController:84`, `BookOcrController:123`.
3. Tests pin the error path on each touched surface: throw a `RuntimeException`/provider `Throwable` (existing fake seams) → response/state contains **no** raw fragment (SQL, paths, provider bodies) and the exception is still logged (assertLogged/report). Never weaken tests; suite stays green (>= 472 passed / 6 skipped / 3048 at HEAD 7b6a8d0); pint clean; committed in logical chunks.
4. Docs: `11c_http_audit.md` minor #5 → RESOLVED with evidence; COMPLETE_GUIDE touched if wording changes.

---

**For the orchestrator — rest of the adjudication (ruled NOT goals this pass):**

- **minor 2 (sleep(15))** — `PdfUploadController:62-64`, admin-only `sections.upload-pdf.store`; synchronous ~50-min/admin import + transaction hold. Admin-throughput nit, not end-user latency → hygiene (unchanged).
- **minor 3 (page_number gaps)** — `ExamBatchUploadController:166-183` `continue` on missing staging file reachable only after a >24h sweep or a malformed admin request; admin data-integrity nit, no normal-flow reachability → hygiene (unchanged).
- **minors 6-7 (Telescope default-on; dead NoCache/TrustProxies)** — ops hygiene, no verbatim demand → rule (unchanged).
- **Sweep:** COMPLETE_GUIDE §8 four opens (product choices/notes/cadence) previously ruled; 11b doc rows #10/#14 still read UNFIXED but the code is fixed (G16-R2 / R1-B1.5) — doc staleness of resolved code, not a live defect; G17/G18-touched surfaces (ExamSessionType enum, PracticeExamController guard, migration) verified consistent — no residue; C25 learn-about-me still explicitly on-hold awaiting user OAuth, not a goal.

Only **one** new goal: the exception-output sanitization above.
