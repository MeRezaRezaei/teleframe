# Subagent report `ses_f598d1503ffefuvMjlpTPTuyrv`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Diagnose report shuffle decode bug (HOTK) (@explore subagent)
- started: 2026-09-15T19:02:24Z
- messages: 12
- tokens in/out/reasoning: 23017/11138/0

---

All evidence gathered. Here is the verification report.

---

## 1. `REPORT_DECODE`

`app/Http/Controllers/Exam/ReportController.php` — the `chosen_option` → option decode (verbatim):

```
21:         $questions = $session->questions()
22:             ->with(['options' => fn($q) => $q->orderBy('sort_order', 'asc')])
23:             ->orderByPivot('sort_order', 'asc')
24:             ->get();
...
30:             $chosenId = null;
31:             if ($answer && $answer->chosen_option) {
32:                 $char = strtolower($answer->chosen_option);
33:                 $index = ord($char) - 97;
34: 
35:                 if ($index >= 0 && $index < $question->options->count()) {
36:                     $chosenId = $question->options->values()->get($index)?->id;
37:                 }
38:             }
```

Line 36 is the decode: letter → ordinal index → `$question->options` (which is in the **canonical** `exam_options.sort_order` order from line 21). It never touches the session's shuffle map.

## 2. `SERVE_ORDER`

| Step | File:line | Ordering used |
|---|---|---|
| Shuffle created | `app/Actions/Exam/StartExamSession.php:47-48` | `$question->options->pluck('id')->shuffle()` → stored as `frozen_option_map` (`StartExamSession.php:59`). No seed; `Collection::shuffle()` |
| Question order pivot (per-session) | `app/Models/Exam/UserExamSession.php:48-58` | `exam_session_queues.sort_order` — **questions only**, `withPivot(['sort_order','status'])`. Options have NO per-session pivot |
| Serve (dispatch) | `app/Http/Controllers/LabController.php:30-33` | `$session->questions()->with(['options','sourceImage'])` — options via `ExamQuestion::options()` |
| Serve (interact/NEXT) | `app/Http/Controllers/LabController.php:66-68, 89-92` | same `with(['options'])` |
| Options relation | `app/Models/Exam/ExamQuestion.php:36` | `hasMany(...)->orderBy('sort_order')` → **canonical** order |
| Option rendering | `resources/js/Pages/Exam/Session.vue:187` | `v-for="option in currentQuestion.options"` — renders server order as-is (no client shuffle) |
| Letter written at submit (gym) | `app/Support/Exam/Modes/GymStrategy.php:103-114` | `array_search($optionId, $frozenMap)` — index in the **shuffled** map |
| Letter written (arena/oracle) | `app/Support/Exam/Modes/ArenaStrategy.php:75-79`, `OracleStrategy.php:66-70` | `$question->options->search(...)` — **canonical** index |
| Report decode | `app/Http/Controllers/Exam/ReportController.php:36` | canonical index (see §1) |
| Reference correct decode (uses map) | `app/Actions/Report/GenerateCourseAiReport.php:102-110` | `$shuffleMap[$question->id][ord($letter)-97]` |
| Course sessions (no shuffle) | `app/Actions/Exam/StartCourseSession.php:57` | `frozen_option_map => []` → GymStrategy falls back to canonical (`GymStrategy.php:109-110`) |

Serve and report both use the **same canonical** `exam_options.sort_order`. The letter, however, was written at submit time **relative to the shuffled map** (gym mode only), and nothing re-orders options to the map anywhere in the serve path.

## 3. `BUG?`

**YES** — but the precise mismatch is *write-time vs read-time index spaces*, not serve-vs-report ordering:

- `GymStrategy::getOptionLetter` writes `chosen_option` as the position in the **shuffled** `frozen_option_map` — `app/Support/Exam/Modes/GymStrategy.php:108` (`array_search($optionId, $frozenMap)`).
- `ReportController` reads that letter as a position in the **canonical** options array — `app/Http/Controllers/Exam/ReportController.php:33-37` (`ord($char)-97` → `$question->options->values()->get($index)` loaded at line 21 by canonical `sort_order`).
- Because `frozen_option_map[$question->id]` is a random permutation (`StartExamSession.php:47`), the two index spaces disagree for (typically) most options, so `chosen_id` highlights a different option than the one the user selected. Example: user clicks O2 (2nd card on screen), GymStrategy records 'd' if O2 sits at shuffled index 3; report decodes 'd' → canonical 4th option = O4. Wrong highlight.
- The single correct decode in the codebase proves the intended seam: `GenerateCourseAiReport.php:102-110` (+ its comment at line 31: "We need the answer AND the session it came from to decode the shuffle").
- Notes: (a) arena/oracle letters are canonical (`ArenaStrategy.php:77`, `OracleStrategy.php:68`), so those reports decode consistently — the bug is practice/gym sessions started via `StartExamSession`; (b) course sessions set `frozen_option_map=[]`, so they fall back to canonical and are also consistent; (c) the serve path never re-orders options to the map, so even a map-based decode only matches the "intended" shuffled display, not today's actual screen order; (d) retries: `ReportController.php:25` `$session->answers->keyBy('exam_question_id')` keeps only the last attempt per question, decoded by the same broken code path.

## 4. `FIX_LOCATION`

`app/Http/Controllers/Exam/ReportController.php` — `show()` (lines 30-38, decode block). Replace the canonical-index lookup at **line 36** with a lookup through the session's shuffle map, mirroring the existing correct implementation at `GenerateCourseAiReport.php:102-110`:

```php
$map = $session->strategy_config['frozen_option_map'][$question->id] ?? null;
$chosenId = $map[$index] ?? null;
```

(`$session->strategy_config` is already cast to array — `UserExamSession.php:30`.) Caveat: to fully render what the user "saw," the serve path (`LabController.php:30-33/66-68/89-92` + `Session.vue:187`) must also re-order options to `frozen_option_map`; without that, the map-based decode matches the shuffle intent but not the current on-screen canonical order. The single seam requested — where decode and submit-letter mapping become consistent — is `ReportController::show` lines 30-38.

No files were modified.
