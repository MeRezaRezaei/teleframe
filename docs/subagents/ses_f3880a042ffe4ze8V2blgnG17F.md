# Subagent report `ses_f3880a042ffe4ze8V2blgnG17F`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f38829468ffeGbQ1H6R6Dry5Ar`
- title: Audit layouts+calendar+components (@general subagent)
- started: 2026-09-22T05:03:28Z
- messages: 49
- tokens in/out/reasoning: 78410/38552/0

---

Audit done. Rendered Livewire probes, matched every var, grepped routes/tests. Compact findings below.

## CRITICAL (0)
None. The one suspect (`@livewire('navigation-menu')` in `layouts/app.blade.php:23`) resolves via Jetstream's alias (`vendor/laravel/jetstream/src/JetstreamServiceProvider.php:85`) → `Jetstream\Http\Livewire\NavigationMenu` → `view('navigation-menu')`. Verified end-to-end: probe of `GET /hq/course/{id}` returns 200 with `<nav wire:id name="navigation-menu">` + full nav HTML.

## MAJOR (5)
1. **`resources/views/lab/session.blade.php:22` dead + broken** — route `lab.session` → `LabController::dispatch` returns `Inertia::render('Exam/Session')` (LabController.php:62). Blade needs `$component`/`$sessionId` no controller ever passes; no `view('lab.session')` anywhere in app/routes. Route is covered by `ExamLabPageHttpTest` (asserts Inertia `Exam/Session`), so the blade is pure dead weight. Fix: delete (or keep only as documented fallback).
2. **Unsanitized raw-HTML/JS sink — `components/display-section.blade.php:16` `{!! $content !!}` + `app/Book/Traits/RendersContent.php`** — markdown paths are safe (`html_input=>'escape'`, allow_unsafe_links=false, line 16), but three branches push raw DB content: `formula` l.34, `image` l.37 (unvalidated base64 into `data:` URI), `javascript_graph` l.39-46 (fences stripped, content emitted verbatim as `<script>`). No HTML sanitizer in the project (no HTMLPurifier in composer.json). Reachable by every authed user via `book-content.show` → `admin/books/show.blade.php` renders `renderedContent` through `x-display-section`. Coverage **pins the raw-JS behavior** (`FrontendBookSeamRenderTest.php:157-158` asserts `JXG.JSXGraph.initBoard`), so fixes must update tests. Fix: escape formula/image; sandbox/allowlist the graph scripts; sanitize at save (BookOcrController.saveContent only validates `type`, BookOcrController.php:232-236).
3. **`resources/views/livewire/mission-control.blade.php` dead + would fatal** — `MissionControl::render` returns `livewire.mission-control.dashboard` (MissionControl.php:101); nothing renders the top-level file. It uses `$combatReadiness`/`$deadlines`/`$reviewMatrix`/`$filterPriority` and calls `startSession('learning'|'assessment'|'review')`, `deferDeadline()`, `startQuickPractice`, `$set('filterPriority',…)` — none exist (component's `startSession(int $examId, …)`). No test renders it. Fix: delete, or port with matching vars/methods.
4. **`resources/views/livewire/dashboard.blade.php` dead + would fatal** — `App\Livewire\Dashboard` renders root `view('dashboard')` (Dashboard.php:35), not this file. Blade needs `$user` + `$stats['sessions'/'accuracy'/'deadlines']` + computed `recentActivity/availableCourses/upcomingDeadlines` (lines 25,49,54,61,73,115,142); component provides none (only `activeSession` + `rank/completed/xp/color`). No test renders it. Fix: delete or align component.
5. **Duplicate/unrouted old HQ surface** — `App\Livewire\Dashboard.php`, root `resources/views/dashboard.blade.php`, `App\Livewire\LandingPage.php`, `livewire/landing-page.blade.php` are not referenced anywhere (routes only wire `CourseHub`/`MissionControl` at web.php:37-38; `/dashboard`→Inertia `DashboardController`, `/`→`view('welcome')`). Two competing dashboards; the blade/Livewire pair is dead. Covered by `DashboardSurfaceHttpTest`/`DashboardAndHubHttpTest` which pin the Inertia one. Fix: delete the Livewire pair.

## MINOR (8)
6. **`CalendarHelper::generateMonth()` ignores its `$year/$month` args** for grid math — `$startWeekday`/`$daysInMonth` come from `now()` (CalendarHelper.php:26-28); `getCalendarView()` always passes now (CalendarController.php:61), so OK today, but calling it for any other month renders a misaligned grid, and `/calendar` == `/calendar/month` gives no month navigation. Fix: derive weekday/days from the requested Jalali month. Tests only cover the current month.
7. **`pdf_translation/index.blade.php` never surfaces `pdf_translation_status`** — translate() flashes `provider_unconfigured`/`translation_failed` (PdfTranslationController.php:32-33,42-43), test asserts session value (`PdfTranslationHttpTest.php:78`) but the view shows nothing → silent fail. Fix: add session alert.
8. **pdf-translation routes public** (web.php:23-24) — guarded only by in-controller `auth()->guest()` redirect (line 23). Works (tested), but inconsistent; move into the auth group.
9. **DOM XSS in `search/index.blade.php:49`** — `innerHTML` built from `row[label]` (book title / question_text) unescaped. Fix: escape via textContent/DOM APIs. `SearchHttpTest` only covers JSON endpoints.
10. **`layouts/app/bootstrap.blade.php:24` unconditionally links Admin Panel** — non-admin pages (game/user/chat/pdf blades) extend this layout, so all authed users get the admin URL (403 on click). Fix: wrap in `@can('admin-only')`.
11. **Dead post-Inertia layouts** — `layouts/app-tailwind.blade.php`, `layouts/exam.blade.php`, `layouts/exam-cockpit.blade.php`: zero references (lab moved to Inertia `app.blade.php`). Delete.
12. **`calendar/layouts/app.blade.php` dead** — `calendar/month.blade.php:1` uses `<x-layouts.app>` → `components/layouts/app.blade.php` (not this bootstrap `@yield` one). Delete.
13. **`terms.blade.php`/`policy.blade.php` dead** — Jetstream `Features::termsAndPrivacyPolicy()` disabled (`config/jetstream.php:60-61`), no routes register them; the `{!! $terms !!}`/`{!! $policy !!}` raw output (lines 10) is unreachable today. Delete or document as dormant.

## NIT (3)
14. **Admin gate registered in `register()` not `boot()`** + hardcoded email (`app/Providers/AppServiceProvider.php:23-25`); any provider touching the Gate pre-boot can break. Move to `boot()`, derive admin from config/settings.
15. **Stale comment** `routes/web.php:36` "These components use #[Layout('layouts.app')]" — only CourseHub has the attribute; MissionControl uses livewire config default layout.
16. Root `dashboard.blade.php:1` declares a `header` slot; `layouts/app.blade.php:25` reads `isset($header)` without a named slot declaration — only reachable via the dead Livewire Dashboard (item 5).

## Checked OK (10)
- Layouts: `app.blade.php` (Inertia root, `@inertia`+`@inertiaHead`; Pages exist: Dashboard.vue, Exam/Session.vue, Exam/Report.vue), `guest.blade.php` (used by auth pages via `x-guest-layout`), `app/bootstrap.blade.php` (used by pdf/game/admin/user/chat blades, `@yield` matches), `layouts/app.blade.php` nav (verified live, item CRITICAL note).
- Calendar var contract: `getCalendarView`→`persianMonth/year/gregorianMonth/calendar` (month), `showYearView`→`year` (year), `show`→`year/month/monthName/daysInMonth/firstWeekday/weekdays/chunks` (print). All matched; tested (`JalaliCalendarHttpTest`, `CalendarRealEventsTest`).
- Search: `index()` passes nothing; blade is self-contained JS; `books()`/`questions()` JSON keys match consumers (`title`, `question_text`).
- PDF translation: `index`→`hasProviderKey` ✓; `translate()` exists, guest-gated, renders `result` with escaped `{{ $translatedText }}` ✓; route has `@csrf` (index:24). Covered (`PdfTranslationHttpTest`).
- Lab: dispatch/interact owner-guarded; Inertia `Exam/Session` contract correct per routing + tests.
- CSRF: every POST form in the listed blades carries `@csrf` (navigation-menu:45, dashboard.blade:103, components/layouts/app:31, pdf index:24); repo-wide scan found zero POST-form files lacking `@csrf`.
- Admin authz: `routes/web.php:126` gates all `admin.*` with `can:admin-only` (gate defined; testable only as a policy).
- MissionControl `livewire.mission-control.dashboard` + atoms: props passed match partial props (`course/semesterCode/urgencyColor/deadlineText/examCount`; `mode/label/active`; `session`); covered by `GenerateCourseAiReportTest` (200 + "Ops Center").
- `FrontendBookSeamRenderTest`/`MiscHttpSeamsTest` pin book-content render + admin editor block rendering.
- All `@include`/`@extends` targets verified to exist (no missing-partial errors beyond the dead items 3/4/11/12/13).

Severity tally: 0 critical / 5 major / 8 minor / 3 nit. Biggest real risks: item 2 (raw script/HTML sink, pinned by tests) and items 3-4 (dead templates that would fatal if ever rewired).
