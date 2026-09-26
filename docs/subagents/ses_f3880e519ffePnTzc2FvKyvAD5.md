# Subagent report `ses_f3880e519ffePnTzc2FvKyvAD5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f38829468ffeGbQ1H6R6Dry5Ar`
- title: Audit app/user+game blades (@general subagent)
- started: 2026-09-22T05:03:11Z
- messages: 15
- tokens in/out/reasoning: 36384/14614/0

---

All blades, controllers, `routes/web.php` + `routes/api.php`, layouts, `route:list`, and `tests/` cross-checked. Findings below.

## FINDINGS

### MAJOR (latent 500)

**F1 — `_navbar.blade.php:3` — `route('app.dashboard')` does not exist**
- `resources/views/app/partials/_navbar.blade.php:3` — brand link `route('app.dashboard')`. Route registry has `dashboard` (web.php:33), `dashboard.start-session`, `admin.dashboard` (web.php:127) — there is **no** `app.dashboard`. Verified via full read of web.php + `php artisan route:list`. → `RouteNotFoundException` → 500 on **every** render of this partial.
- Reachability today: only via `app/layouts/app.blade.php:21` → `app/dashboard.blade.php` (dead, see F2), so currently a *dead/latent* path, not a live 500.
- Fix: `route('dashboard')` (or `admin.dashboard`).
- Test coverage: none — no test renders `app.layouts.app`/`_navbar` (only chat/game/user pages via `layouts.app.bootstrap` are smoke-tested).

### MINOR

**F2 — `app/dashboard.blade.php` — unreferenced/dead template**
- No controller/Livewire/Inertia renders `view('app.dashboard')` (grep across app/ + routes = zero hits). It extends `app.layouts.app` (the layout with the broken navbar), so wiring it up would 500 (F1). `href="#"` disabled placeholders at lines 41, 54 (nit, but disabled).
- Fix: delete it, or point it at `layouts.app.bootstrap` + `route('dashboard')`.
- Coverage: none.

**F3 — `app/layouts/app.blade.php:21` — inherits the broken navbar**
- Includes `app.partials._navbar`; only consumer is dead F2. Any future page on this layout 500s via F1.
- Coverage: none.

**F4 — `chat/show.blade.php:215` — `innerHTML = md.render(content)` on AI/user content**
- DOM-XSS vector. **Mitigated**: markdown-it configured `html:false` (raw HTML escaped) + linkify only `http/https/ftp/mailto`. Residual low risk → defense-in-depth. Fix: render into an element via `textContent`/append nodes, or keep `html:false` and note it.
- Coverage: `AiChatApiSendHttpTest` / `AiChatTest` hit the API + 200-render, not the injected DOM.

### NIT

**N1 — `chat/index.blade.php:10`** — `$chat->model->name` without eager load (ChatController:23 `latest()->get()`, no `->with('model')`) → N+1. Fix: add `->with('model')`.
**N2 — `chat/show.blade.php:58`** — `href="#"` placeholder navbar brand ("AI Chat"). Fix: `route('chats.index')` or remove link.
**N3 — `layouts/app/bootstrap.blade.php:24`** — user-facing pages (chat/game/ai-profile) render under brand chrome labeled **"Admin Panel"** with `route('admin.dashboard')` link — cosmetic mislabel; game/chat routes are auth-only, **not** admin-gated, no privilege leak but confusing chrome. Fix: separate non-admin layout.
**N4 — `chat/show.blade.php:73`** — `@csrf` hidden input inside a form whose submit is intercepted by fetch→`/api/...` (JWT, api guard, no CSRF middleware) and the form has no `action`. Harmless but dead markup.

## CHECKED OK (vars match controller-passed data)

- **app/chat (3)**: `index` (`$chats` ✓, route `chats.create/show` ✓), `create` (`$models` ✓, `chats.store` ✓, @csrf ✓), `show` (`$chat` ✓; `/token` ✓, `/api/chats/{id}/messages`+`/send` ✓ in routes/api.php as `apiMessages`/`apiSend`).
- **app/user (6)**: `ai_profile` (`$profile`,`$models` ✓), `ai_profile_show` (`$profile` ✓ eager `memoryModel`/`promptModel`), `facts` (`$messageCount`,`$facts` ✓, `facts.ingest` ✓), `ingested_contents_index`+`_show` (`$facts`/`$fact` ✓, `UserFact.fact_text` ✓, `ingested-contents.*` ✓), `psychology_profile` (all 6 vars ✓, `psychology.evaluate` ✓).
- **game (4)**: `activation`/`memory`/`importance`/`role` — vars match index() each; Memory eager-loads role/activation/importance ✓; read()/store() return JSON, not blades ✓.
- **dashboard.blade.php (root, Livewire)**: `$stats`,`$activeSession` ✓; `lab.session`,`mission.control`,`profile.show` (Jetstream `/user/profile` ✓ via route:list),`logout` ✓. Component (`App\Livewire\Dashboard`) is not mounted by any route → dead, but no bug.
- **lessons/index (1)**: `$lessons` ✓ (`Lesson.subject/status/heat_list[array]/book` ✓), `$pace` from session ✓, `lesson.index` ✓, `<x-app-layout>` → `App\View\Components\AppLayout` ✓.
- **partials/_footer** OK. **AiProfileController::show vs ai_profile_show** ✓.

**@csrf**: all blade POST forms have it (chats.create, ai_profile, facts, psychology, logout forms in navbar+dashboard). **No `{!! !!}`** anywhere in checked blades. **No gate/admin bypasses** found.

## Coverage vs findings
Covered by tests (assertOk): chat index/create/show, game ×4, ai-profile, facts/ingestion, ingested-contents, psychology, lessons. **Gap**: nothing exercises `_navbar` / `app.layouts.app` / `app.dashboard.blade.php` — that is exactly where F1–F3 live.
