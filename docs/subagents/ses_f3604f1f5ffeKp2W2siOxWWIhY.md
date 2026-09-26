# Subagent report `ses_f3604f1f5ffeKp2W2siOxWWIhY`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G14 fix CourseHub startSession (@general subagent)
- started: 2026-09-22T16:37:48Z
- messages: 61
- tokens in/out/reasoning: 118987/27260/44

---

**Branch:** FIX (`CourseHub::startSession` restored, mirroring MissionControl's canonical pattern).

**Files changed:**
- `app/Livewire/CourseHub.php` — resolves `Auth::user()` + `Exam::findOrFail($examId)` (missing exam → truthful 404), calls `execute($user, $exam, $mode)` with correct types, `\Throwable` catch flashes truth; redirects to `lab.session` via `session_type`.
- `tests/Feature/CourseHubHttpTest.php` (new) — pins the wired launch.
- Docs: `02_core_engine.md` #2, `PROJECT_MASTER_GUIDE.md` #13, `COMPLETE_GUIDE.md` §5/§8 marked RESOLVED.

**Tests added (4, 14 assertions):**
- `test_arena_launch_starts_a_real_session_and_redirects_to_lab`
- `test_gym_launch_starts_a_real_session_and_redirects_to_lab`
- `test_launch_with_missing_exam_yields_truthful_404_not_type_error`
- `test_launch_with_questionless_exam_surfaces_truthful_failure_not_type_error`

**Final suite:** `php artisan test` → **4 skipped, 442 passed (2870 assertions)** (baseline 438/4/2856; never weakened).

**Pint:** PASS on both touched files.

**Commits:** `27cf8b3` (fix + tests), `4886cf4` (docs). `docs/verbatim-*.md` left uncommitted (main-agent files; updated by the tracker, not me).
