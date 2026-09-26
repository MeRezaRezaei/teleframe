# Subagent report `ses_f541fe821ffeNBnKZl6fIwc0Vf`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Inventory full backend domain (HOTK, beyond question loop) (@explore subagent)
- started: 2026-09-16T20:19:45Z
- messages: 21
- tokens in/out/reasoning: 43683/18637/0

---

Inventory complete. Deliverable written to `/tmp/hotk_domain_surface.md` (nothing in the repo was modified).

**Boot**: Laravel 12.10.2 / PHP 8.3.33 / sqlite, 136 routes, all 18 migrations ran. **16 surfaces cataloged: 5 WIRED, 6 PARTIAL, 5 DEAD, 1 MISSING class**.

**Top-5 ranked "full backend" candidates (dependency order):**
1. **Study/notes seam (MISSING)** — `LabController` calls absent `App\Actions\Study\UpdateUserNote`; real copy is misplaced in `app/Models/Study/` → runtime Error on the wired note-save path. Grep `UpdateUserNote` in `app/`.
2. **AI Chat web wiring (PARTIAL)** — only 2 api routes live; blades call `route('chats.show')` which doesn't exist; `AiController` unrouted; delete duplicare `LaravelAi` stack (shadow `AiSession` model, `ai`/`ai:interact` commands).
3. **Summaries→HTTP (PARTIAL)** — chapter/season/multi-summary tables+commands+parts all present, zero web seam; `SummaryCopyController` unrouted.
4. **Psychology scoring→web (PARTIAL)** — 6 tables+models+seeders + 6 score commands + 5 scoring services, all CLI-only, untested.
5. **Game-layer activation (DEAD)** — entire Activation/Memory/Importance/Role/ContextFetcher stack (tables+seeders+controllers) has zero routes/blades — the "way more than a question app".

**Key truths**: new exam loop is Actions+Livewire (`Support\Exam\Modes\{Gym,Arena,Oracle}Strategy`); legacy services (`ExamEngineService`, `ReviewCalculatorService`, `ReviewSessionGenerator`, `ReviewQueueService`, `TelemetryService`) are 0-caller DEAD. No `withSchedule()` — all ~56 commands are manual seams. Only `UserFactory` exists. Tests cover only the exam loop (6 tests); everything else untested. Orphan models: `PracticeSession`→`practice_sessions` (table absent), `ReviewQueue`→`review_queues` (absent), `ExamTelemetry`→table mismatch.
