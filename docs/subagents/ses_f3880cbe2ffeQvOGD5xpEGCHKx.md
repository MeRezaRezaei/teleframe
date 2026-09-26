# Subagent report `ses_f3880cbe2ffeQvOGD5xpEGCHKx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f38829468ffeGbQ1H6R6Dry5Ar`
- title: Audit Vue/JS assets (@general subagent)
- started: 2026-09-22T05:03:17Z
- messages: 24
- tokens in/out/reasoning: 53370/19804/0

---

# Frontend audit — HAND_OF_THE_KING (Vue3 + Inertia, read-only)

## Critical

None. (No `v-html` anywhere in `resources/js` — verified by grep: zero hits. All Inertia page props match what their controllers pass; every hardcoded JS URL resolves to a real route.)

## Minor

| # | file:line | finding | suggested fix |
|---|---|---|---|
| M1 | `resources/js/Pages/Exam/Session.vue:130-135` | `document.body` `touchmove` listener registered with `{passive:false}` on mount, **never removed on unmount** — leaks a preventDefault-scoped listener for the lifetime of the page/document. No `onUnmounted` hook in the file. | Add `onUnmounted(() => document.body.removeEventListener('touchmove', handler))`; lift handler to a named function. |
| M2 | `app/Http/Middleware/HandleInertiaRequests.php` (only `auth.user`+parent `errors` shared); `DashboardController.php:64,68`; `ExamBatchUploadController.php:78,179,191` | Controllers `redirect()->back()->with('error'|'success', …)`, but no `flash` prop is shared and no page reads `$page.props.flash`. Batch-upload failure, "No exam found", and "N exam(s) created" messages are **silently swallowed in the Inertia app**. | Share `'flash' => session('flash')` (or `error`/`success`) in HandleInertiaRequests and render it in the Vue layout. |
| M3 | `resources/js/Pages/Dashboard.vue:177` | `<a href="/telescope">` — no `telescope` route exists in `routes/web.php` or `routes/api.php` → 404. (M4 `exams.batchUpload.preview` path is `GET /exams/batch-preview` but controller uses `->route(...)` correctly; Upload flow matches `web.php:178-181`.) | Drop or wire the link (e.g. point at `/log-viewer`/an existing surface) or add the route. |
| M4 | `resources/js/tactical/**` (12 files), `resources/js/calas/**` (8 files), `resources/js/lab/**` (2 files), `resources/js/exam-physics.js` (1 file) | **Dead code, not even compiled.** `vite.config.js:10` inputs only `app.css`+`app.js`; `app.js` imports none of these (grep of all imports confirms zero references). Further: `resources/views/components/calas/physics-layer.blade.php` calls `x-data="questionActor()"` / `highlighter()` / `optionActor()` whose registrations only exist in these unloaded modules — if that component is ever `@include`d it breaks. | Delete the orphan trees (git history preserves them) or wire one up via `Alpine.data()` in `app.js` if it's actually meant to ship. |

Nits:
- `Session.vue:2-3` imports `watch` and `usePage` — both unused.
- `OptionCard.vue:2` imports `onUnmounted` but never calls it (VectorEngine listeners live on the card node, GC'd with it — not a true leak, just dead import). Also VectorEngine (`app.js:23-151`) has no `destroy()` API if cleanup is ever wanted.
- `Session.vue:26,123,153` + `Header.vue:46` — `@toggle-menu` flips `isNoteOpen`, but no note UI is rendered anywhere; `noteContent` is always the empty string in the POST payload. Dead affordance.
- `Report.vue:136-167` — 6 stat cards in a `md:grid-cols-5` grid: "Avg. Duration" wraps to the second row (cosmetic).
- `resources/js/bootstrap.js` — no explicit `X-CSRF-TOKEN` header line (the default Laravel app.js sets one). Currently safe only because axios ^1.13's default `withXSRFToken` pulls the `XSRF-TOKEN` cookie automatically; fragile if axios/config changes. `bootstrap/app.php` CSRF-exempts `/telemetry/report` only — correct.

## Checked OK

- **Props ↔ controller payloads, all matched** (including prop names):
  - `Dashboard.vue` (user, courses, painLoad) ← `DashboardController::index` ✓
  - `Session.vue` (examSession, initialQuestion, questionsCount, mode) ← `LabController::dispatch` ✓ — note back-end `session_type` is the strategy source; `mode` prop is the URL/legacy value, so `v-else` default branch (mode not gym/arena/oracle) is expected design.
  - `Report.vue` (session, reviewList, metrics) ← `ReportController::show` ✓ (metrics incl. `rank.{grade,title,color}` all present)
  - `Create.vue` (courses) ← `create()` ✓; `Preview.vue` (course, semesters, imagePaths) ← `preview()` ✓
- **Component contracts match** — Header(props mode/currentIndex/totalQuestions; emits `toggle-menu`), Controls(locked/feedbackState/mode; emits `interact`), OptionCard(all 7 props; emits `select/eliminate/swipe-left/swipe-right/hover` — all 5 listened in Session.vue:197-201), ImprinterView(currentQuestion; emits `interact` → backend treats `NEXT_QUESTION` as advance). Kebab-vs-camel (`:current-question`) correct.
- **Endpoints match routes**: `/lab/{session}/interact` (`web.php:48`), `/dashboard/start-session` (`web.php:34`), `/telemetry/report` (`web.php:20`), `/admin/exams/batch-upload` GET+POST (`web.php:178-179`), `/admin/exams/batch-store` (`web.php:181`), report redirect target `exam.report` (`web.php:39`), `/logout` (Jetstream). No route exists in neither file. `routes/api.php` has no relevant endpoints. `SubmitInteraction` keys consumed (`option_id`, `type`, `duration`, `cognitive_debt`, `noteContent`, `waffle`) all match what `Session.vue:79-84` sends.
- **XSS**: zero `v-html` occurrences; all user content interpolated (`{{ }}` — escaped).
- **CSS/Tailwind/tailwind.config.js**: `app.css` correctly imports `@fontsource/roboto-mono`, `bootstrap-icons/font/bootstrap-icons.css` (so the `bi` icons used across Header/OptionCard/Report render), `katex`, `swiper/css`, then standard `@tailwind` directives — no unknown directives. Content globs include `./resources/js/**/*.{js,vue}`, so every dynamic-class *literal* in the Vue components is scanned. No stripping risk.
- **Boot order**: `Kernel.boot()` (registered first at `app.js:324-331`) sets `window.VectorEngine` before the Inertia DOMContentLoaded handler mounts Vue — OptionCard's `window.VectorEngine.init` is safe.

## Test coverage (all PHP feature-level; no JS test runner exists — package.json has no vitest)

- `ExamLabPageHttpTest.php` — Session render + prop structure + `interact` physics stream + stranger 404. ✓
- `ReportSurfaceHttpTest.php` + `ReportDecodeTest.php` — Report component, metrics/rank/reviewList, owner-403 guard. ✓
- `DashboardSurfaceHttpTest.php` — Dashboard render with `courses` + `painLoad` (incl. zero-activity "honest zeros"). ✓
- `DashboardAndHubHttpTest.php:114,129` — start-session POST (arena redirect + oracle error back-redirect). ✓
- `ExamAdminUploadHttpTest.php` + `AdminUploadSurfacesHttpTest.php` — batch create/upload/preview/store + session-expiry guards + temp-file cleanup. ✓
- `TelemetryHttpTest.php` — `/telemetry/report`. ✓
- **Gap**: none of the minor findings above (listener leak, flash surfacing, `/telescope`, dead trees) has any test — expected, since none are caught by the PHP suite.
