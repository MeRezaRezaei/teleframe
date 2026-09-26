# Subagent report `ses_f598ca3c3ffe8eIDGjfzGwdmHH`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Diagnose AI path NPE seams (HOTK) (@explore subagent)
- started: 2026-09-15T19:02:53Z
- messages: 17
- tokens in/out/reasoning: 32427/17575/0

---

All evidence is in. Here is the complete verified report.

---

## 1. DONE — the two fixed files (verified, do not re-report)

Commit `af743d2` diff confirms both were changed `auth()->user()->profile` → `auth()->user()->aiProfile`. Current tree:

- `/home/me/Documents/projects/HAND_OF_THE_KING/app/Services/Ai/Builders/PromptBuilder.php:25` → `$profile = auth()->user()->aiProfile;` (then `$profile->api_key` @28, `$profile->promptModel->name` @32)
- `/home/me/Documents/projects/HAND_OF_THE_KING/app/Services/Ai/Builders/MemoryBuilder.php:47` → `$profile = auth()->user()->aiProfile;` (then `$profile->api_key` @50, `$profile->memoryModel->name` @54)

The old crash was `Call to undefined method User::profile()`; no `->profile(` exists anywhere in `app/` anymore (repo-wide grep including `auth()->user()->profile` → 0 hits outside these two fixed lines). Relation name is now consistent with `User::aiProfile()`.

---

## 2. NPE_SEAMS — REMAINING null-derefs (all funnel through the two builders)

The 5 scoring services never touch `$profile` directly — **all** go through `HandOfKingOpenAI::memory()` → `MemoryBuilder::send()`. The NPE seats are centralized:

- `MemoryBuilder.php:50` — `->withApiKey($profile->api_key)` → **NPE #1**: `$profile` is `null` when `auth()->user()->aiProfile` returns no row → PHP 8 `Error: Attempt to read property "api_key" on null`
- `MemoryBuilder.php:54` — `'model' => $profile->memoryModel->name` → **NPE #2** (second-order): profile row exists but `memory_model_id` is `null` (it is `nullable` in `AiProfileController::update` @26-27) → `null->name`
- `PromptBuilder.php:28` — `->withApiKey($profile->api_key)` → same NPE #1
- `PromptBuilder.php:32` — `'model' => $profile->promptModel->name` → same NPE #2 (`prompt_model_id` nullable)

`User.php` exposes ONLY `aiProfile` (no `profile`, no `profile()` magic):
```php
57:    public function aiProfile(): HasOne
58:    {
59:        return $this->hasOne(UserAiProfile::class);   // App\Models\Auth\UserAiProfile — file exists
60:    }
```

Callers that hit these seams on real flows (each crashes if the acting user lacks a complete aiProfile row):
- `ChatController.php:149,182` (`apiSend`, live route `api.php:13` POST `/api/chats/{chat}/send`) → `PromptBuilder::send()`
- 5 scoring services: `MotivationScoringService.php:33`, `ValueScoringService.php:33`, `EmotionalPatternScoringService.php:33`, `IdentityThemeScoringService.php:33`, `AspectScoringService.php:34` — each `HandOfKingOpenAI::memory()->...->send()`; invoked by 5 live artisan commands `score:*` (ScoreUserCoreMotivations/Values/EmotionalPatterns/IdentityThemes/Character), each doing `auth()->setUser($user)` @26 then calling the service
- `ExtractFactsCommand.php:58-61, 89-92, 125-128` — three `HandOfKingOpenAI::memory()...->send($user)` calls (note: `send()` takes no args — extra `$user` arg is silently ignored, not a crash)
- `AiController.php:18-21` — `MemoryBuilder::send()` — **NO route registered** (dead, see rank)

Secondary non-profile NPE in the same layer: `AspectScoringService.php:36-37` chains `->send()->choices[0]->message->content ?? ''` — if `choices` is empty, `null->message` throws; the other 4 services guard with `isset($response->choices[0])`. `ApiCallLoggerService@19-26` is safe (`??` suppresses null-chains).

---

## 3. DANGLING_IMPORTS

Whole `app/` passes `php -l` (0 failures). Class-existence check over every `use App\...` FQCN found exactly 2 absent classes:

- `App\Actions\Study\UpdateUserNote` — imported `LabController.php:14`, resolved at runtime `LabController.php:62` `app(UpdateUserNote::class)->execute(...)` on the **live** route `web.php:41` POST `/lab/{session}/interact` (only when payload has `noteContent` on a NEXT command) → `ReflectionException`/`BindingResolutionException` "class does not exist". File is genuinely missing (`app/Actions/Study/` contains only `DeferDeadline.php`; the existing `App\Models\Study\UpdateUserNote` is a different class).
- `App\Models\Exam\Session` — imported `ExamEngineService.php:5`. Class absent (`app/Models/Exam/Session.php` missing; sibling `PracticeSession.php` exists). **Dead code**: `ExamEngineService` is referenced nowhere in `app/`, `routes/`, or `tests/` (only its own definition), consistent with commit b002b5d "disprove ghost." Its methods also use unqualified `ExamSession` (also absent in `App\Services`) — all unreachable.

No file anywhere imports the old `App\Ai\Builders` namespace (`app/Ai/` directory does not exist; `composer.json` maps `App\` → `app/`). All builder imports now correctly use `App\Services\Ai\Builders\`.

---

## 4. RANK — blast radius (live flow first)

1. **`PromptBuilder::send()` via `POST /api/chats/{chat}/send`** (`ChatController::apiSend` @149/182) — every chat send by any authenticated user without a saved AI profile (or with null `prompt_model_id`) 500s. Highest frequency, user-facing, no fallback. NPE seats: PromptBuilder.php:28 / :32.
2. **5× `score:*` commands → `MemoryBuilder::send()`** — the scoring/reporting layer's own engine; any run against a profile-less user dies mid-batch after all the DB reads. NPE seats: MemoryBuilder.php:50 / :54.
3. **`facts:extract` → `MemoryBuilder::send()`** ×3 — same seam, same profile-less-user failure.
4. **`LabController.php:62` → absent `App\Actions\Study\UpdateUserNote`** — live exam-lab flow, deterministic crash when note-saving payload present (not profile-related, but a true dangling import on a route).
5. **Dead/non-firing**: `AiController::ask` (no route), `ChatController::send` web variant @222 (no web route), `ExamEngineService::Session` import (unreferenced service), `AspectScoringService.php:36` empty-choices chain (defensive bug only, not profile).

Dependency order for the next fix session: unwire the four builder derefs into a guard/`null` profile check first (PromptBuilder.php:25-32 + MemoryBuilder.php:47-54 cover ranks 1-3), then handle the second-order "profile exists but no model chosen" case (nullable `memory_model_id`/`prompt_model_id`), then repair or delete the `UpdateUserNote` action import, then clean the two dead paths.
