# Subagent report `ses_f598d7a37ffetfAioGUewHWLwD`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Diagnose session score seam (HOTK) (@explore subagent)
- started: 2026-09-15T19:01:58Z
- messages: 16
- tokens in/out/reasoning: 116975/8328/0

---

All evidence gathered and verified. Report follows.

---

## 1. `SEAMS` — every `status=completed` write in the LIVE retry/gym call chain

Live chain confirmed: `routes/web.php:40-41` → `LabController::dispatch` / `LabController::interact` → `SubmitInteraction` → `Gym/Arena/Oracle` strategies → `Exam/ReportController::show`. The ONLY DB writes of `status=completed` in this chain are in `app/Http/Controllers/LabController.php` — **3 writes, ZERO include `score`**.

| # | file:line | writes score? | context (3 lines before/after) |
|---|---|---|---|
| 1 | `app/Http/Controllers/LabController.php:36` | **NO** | `35: if (!$currentQuestion && $examSession->status !== 'completed') {` / `36: $examSession->update(['status' => 'completed', 'completed_at' => now()]);` / `37: return redirect()->route('exam.report', ['session' => $examSession->id]);` / `38: }` (in `dispatch()`, the "no questions at all" seam) |
| 2 | `app/Http/Controllers/LabController.php:72` | **NO** | `71: if (!$newQuestion) {` / `72: $session->update(['status' => 'completed', 'completed_at' => now()]);` / `73: return response()->json([` / `74: 'status' => 'completed',` (in `interact()`, NEXT/ADVANCE command exhausted queue) |
| 3 | `app/Http/Controllers/LabController.php:95` | **NO** | `94: if (!$newQuestion) {` / `95: $session->update(['status' => 'completed', 'completed_at' => now()]);` / `96: return response()->json([` / `97: 'status' => 'completed',` (in `interact()`, `SubmitInteraction` returned `command=NEXT_QUESTION` and queue exhausted) |

Note: `LabController.php:74` and `:97` are JSON response-payload echoes (`'status' => 'completed'` in the `return response()->json([...])` array), **not** DB writes — but they make the count smell like 5; only 3 touch the DB.

Grep confirmations:
- Whole-`app/` grep for `status.*=>.*'completed'` → 7 matches: LabController x5 (3 writes + 2 echoes) + `PracticeExamService.php:161,171` (the canonical path). Nothing else in the entire app writes `status=completed`.
- `SubmitInteraction` (the action actually called by `interact()`), `GymStrategy`, `ArenaStrategy`, `OracleStrategy`, `ResumeExamSession`, `StartExamSession` — none write `completed`, none write `score`.

## 2. `CANONICAL` — the practice-path score computation + persistence

Real paths (the ones in your prompt do NOT exist — see §4): `app/Book/Services/PracticeExamService.php` + `app/Book/Http/Controllers/PracticeExamController.php`.

`PracticeExamService::completeSession()` — **lines 138–165**, quoted verbatim:

```php
    public function completeSession(UserExamSession $session): void
    {
        if ($session->status === 'completed') {
            return;
        }

        $totalScorableQuestions = 0;
        $correctAnswers = 0;

        $session->load('answers.question'); // Eager load related questions

        foreach ($session->answers as $answer) {
            if ($answer->question && $answer->question->correct_option !== null) { // Check if question is scorable
                $totalScorableQuestions++;
                if ($answer->is_correct) {
                    $correctAnswers++;
                }
            }
        }

        $score = $totalScorableQuestions > 0 ? ($correctAnswers / $totalScorableQuestions) * 100 : 0;

        $session->update([
            'status' => 'completed',
            'score' => $score,
            'completed_at' => now(),
        ]);
    }
```

Also canonical: `completeSessionIfEmpty()` — lines 167–176 persists `'score' => 0` for empty sessions. Call-site: `PracticeExamController.php:149` (`$this->practiceExamService->completeSession($session);`).

Who reads `session->score` (the broken consumers for retries):
- `app/Support/Study/IntelligenceOfficer.php:41` — `avg(score)`, `sum(score)` for rank/XP (null → 0 skew)
- `app/Livewire/CourseHub.php:66` — `round($lastSession->score)` → `null` → `'0%'` via round
- `app/Book/Http/Controllers/AnswerController.php:112` — `number_format($session->score, 2)`
- `app/Book/Services/PracticeExamService.php:207` — `'score' => $session->score`
- `app/Livewire/Dashboard.php:20` — `whereNull('score')` misclassifies completed-but-unscored retries as "unfinished" (resume candidate)
- `Exam/ReportController::calculateMetrics` (line 63) recomputes score from answers, so the report page itself is not the failing reader.

## 3. `GAP` — for each live seam, the missing statement

All 3 seams (`LabController.php:36`, `:72`, `:95`) are identical in shape: `$session->update(['status' => 'completed', 'completed_at' => now()]);`. The canonical `completeSession` computes first, then writes `'score' => $score` in the same update. Missing in each seam:

```php
// BEFORE the update — compute score from recorded answers (same math as canonical):
$totalScorableQuestions = 0; $correctAnswers = 0;
$session->load('answers.question');
foreach ($session->answers as $answer) {
    if ($answer->question && $answer->question->correct_option !== null) {
        $totalScorableQuestions++;
        if ($answer->is_correct) { $correctAnswers++; }
    }
}
$score = $totalScorableQuestions > 0 ? ($correctAnswers / $totalScorableQuestions) * 100 : 0;

// THEN the single missing persistence statement — add this key to the update array:
'score' => $score,
```

i.e. the updated call becomes `$session->update(['status' => 'completed', 'score' => $score, 'completed_at' => now()]);`. This works in all 3 seams because the Gym/Arena/Oracle strategies have already written `UserExamAnswer` rows before the advance (answers exist at completion time, exactly like the practice flow). Empty-session case (`dispatch()` L35-37) should mirror `completeSessionIfEmpty` with `'score' => 0`.

## 4. `deadcode` — zero-caller files and ghost paths

**Path correction (your prompt's paths are ghosts):**
- `app/Services/Exam/PracticeExamService.php` — DOES NOT EXIST. Real: `app/Book/Services/PracticeExamService.php`
- `app/Http/Controllers/PracticeExamController.php` — DOES NOT EXIST. Real: `app/Book/Http/Controllers/PracticeExamController.php`

**Zero-caller engine services (repo-wide PHP grep: only their own `class` declaration lines matched; docs/SESSION_CONTINUITY.md independently confirms):**
- `app/Services/ExamEngineService.php` — zero callers; imports nonexistent `App\Models\Exam\Session` and type-hints `ExamSession` (undefined class) — would not even load. Confirmed dead by prior research docs.
- `app/Services/Exam/ReviewQueueService.php` — zero callers
- `app/Services/Exam/TelemetryService.php` — zero callers
- `app/Services/ExamEngine/ReviewSessionGenerator.php` — zero callers
- `app/Services/ReviewCalculatorService.php` — zero callers
- `app/Support/Exam/SessionQueueHydrator.php` — zero callers

**In-scope but LIVE (not dead — do not delete):** `GymStrategy`, `ArenaStrategy`, `OracleStrategy` are all instantiated by `SubmitInteraction::getStrategy()` (match arms at `SubmitInteraction.php:80-84`) — reachable through `LabController::interact`. The strategy imports in `SubmitInteraction.php:9-11` are all referenced.

**Nothing else writes `status=completed` anywhere in the codebase.** The Gym/Oracle retry session is created `status=started` (`StartExamSession.php:68`), advanced through `LabController::interact`, and completed ONLY by the 3 unscored seams above.
