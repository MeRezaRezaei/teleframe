# Subagent report `ses_f596e6d0effekQurCPa4juxTxB`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Fix report shuffle-decode seam (HOTK) (@general subagent)
- started: 2026-09-15T19:35:53Z
- messages: 9
- tokens in/out/reasoning: 50070/2747/0

---

Done.

**Old decode block** (ReportController.php:30-38):
```php
$chosenId = null;
if ($answer && $answer->chosen_option) {
    $char = strtolower($answer->chosen_option);
    $index = ord($char) - 97;

    if ($index >= 0 && $index < $question->options->count()) {
        $chosenId = $question->options->values()->get($index)?->id;
    }
}
```

**New decode block** (now lines 30-42, closure `use ($answers, $session)`):
```php
$chosenId = null;
if ($answer && $answer->chosen_option) {
    $char = strtolower($answer->chosen_option);
    $index = ord($char) - 97;

    $frozenMap = $session->strategy_config['frozen_option_map'][$question->id] ?? null;

    if ($frozenMap && isset($frozenMap[$index])) {
        $chosenId = $frozenMap[$index];
    } elseif ($index >= 0 && $index < $question->options->count()) {
        $chosenId = $question->options->values()->get($index)?->id;
    }
}
```

**Map structure found:** `frozen_option_map[question_id][letterIndex]` (list of option ids in served order). Written in `StartExamSession.php:48,59` (`shuffledOptionIds = $question->options->pluck('id')->shuffle()->values()->toArray()`); read as letters via `array_search` in `GymStrategy.php:105-108`. Canonical decode, `app/Actions/Report/GenerateCourseAiReport.php:102-110`:
```php
$shuffleMap = $ans->session->strategy_config['frozen_option_map'] ?? [];
$userPickedOptionId = null;
$userPickedLetter = $ans->chosen_option;
if ($userPickedLetter && isset($shuffleMap[$question->id])) {
    $index = ord($userPickedLetter) - 97; // 'a' => 0
    $userPickedOptionId = $shuffleMap[$question->id][$index] ?? null;
}
```
`chosen_option` is a lowercase letter `a`..`d` (GymStrategy emits `chr(97+$index)`; null when timed out/skipped).

**Verification:**
- `php -l` → No syntax errors detected
- `php artisan about` → boots clean (Laravel 12.10.2 / PHP 8.3.33)

**Commit:** `663e4e74459a184a3a18a8dca4b5e4fd156cff73` — only `app/Http/Controllers/Exam/ReportController.php` touched.
