# Subagent report `ses_f5a1facb2ffek38J1Sna7i572K`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Frontend and UX layer dive (@general subagent)
- started: 2026-09-15T16:22:17Z
- messages: 28
- tokens in/out/reasoning: 244974/18231/0

---

Report written: `/tmp/opencode/reports/04_frontend.md`. Summary:

## STACK SPLIT (which stack renders what)
- **Inertia/Vue** (5 pages): `/dashboard`→`Dashboard.vue`, `/lab/{mode}/{session}`→`Exam/Session.vue`, `/debrief/{session}`→`Exam/Report.vue`, `/admin/exams/batch-upload`→`Admin/ExamBatchUpload/{Create,Preview}.vue`. Root template `views/app.blade.php`.
- **Blade/Livewire** (2 components live): `/mission-control`→`MissionControl.php`+`livewire/mission-control/dashboard.blade.php`, `/hq/course/{id}`→`CourseHub.php`+`livewire/course-hub.blade.php` (forced stray from Inertia per commit 88ee8d8).
- **Blade legacy**: `/`→`welcome.blade.php` (custom CRT boot screen), all `admin/*`→Bootstrap RTL (`layouts/app/bootstrap.blade.php`, `lang="fa" dir="rtl"`), auth/Jetstream profile, chat/ai_profile (no routes → dead).

## UX MECHANICS
- **Swipe-to-resume** (LIVE): mission-control x-init `bindTacticalVectors` — `VectorEngine` on `[data-vector-row]`; right-swipe velocity>0.3 → fly-out 600px→`$wire.resumeSession()`; left-swipe → snap -80px revealing delete action layer.
- **Sensors**: dwell mapped to `duration` (Session.vue), velocity+waffle via VectorEngine telemetry → `/telemetry/report`; `onHold` long-press (500ms) is **stubbed, unwired**; text-highlight hook (`highlighter.js`) **dead**.
- **Spec hooks**: Spark ❌ / Liquid hold ❌ / Focus Pin ❌ / Ice Freeze ❌ (only as dead CALAS runes) / Ghost=partial (OptionCard eliminated opacity .3 grayscale) / green glow ✅`.pulse-success` / red pulse ✅`.glitch-active`.

## DEAD / BROKEN
- `tactical/`, `calas/`, `lab/`, `exam-physics.js` modules: **no importers** (some import `chart.js` not in package.json).
- Stale `livewire/mission-control.blade.php` references removed props → would crash.
- Dead Livewire classes: `Dashboard`, `LandingPage`; dead import `App\Livewire\ExamReport`.
- Telemetry endpoint mismatch (`/telemetry/log` vs real `/telemetry/report`); `/telescope` link 404s; chat UI dead; `public/vendor/telescope` is stale Mix artifact.
- One `app.js` bundle boots Alpine+VectorEngine+anime+swiper+**and** Inertia/Vue on every page, with loud console fanfare and no debug guard.

No files were modified.
