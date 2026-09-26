# Subagent report `ses_f2d33c3e7ffedikAcjIylmGmwt`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Audit harness auth + login (@general subagent)
- started: 2026-09-24T09:43:15Z
- messages: 10
- tokens in/out/reasoning: 10607/3887/0

---

**A) CURRENT-STATE**

Unauth visitor hits `GET /tg` → `Route::telegramWeb()->middleware(['auth'])` (web.php:18) throws `AuthenticationException` → bootstrap renderer (`bootstrap/app.php:29-34`) returns `null` because the request is neither `api/*` nor `expectsJson()` → Laravel's default `Authenticate::redirectTo` → 302 to `route('login')` = `GET /api/login` (api.php:27, named `login`) → returns 401 JSON (`{"message":"Unauthenticated."}`). Exactly the reported 302→401 chain.

Login surface today = **API-only + Angular dev server**. `GET /login` is the named JSON stub; the real form exists only in the Angular SPA (`frontend/src/app/pages/login/login.ts` + `auth.service.ts`), served by `ng serve --proxy-config` (frontend/package.json `start`), and its proxy targets `127.0.0.1:8085` while the app runs on 8765. Laravel never serves the SPA: `public/` holds only `index.php`; `frontend/dist/frontend/browser` is built but unreferenced; vite only builds the `welcome` Blade.

**B) MISSING-LOGIN-PAGE**

For "login with a real page", what's absent: any web-served login page. The Angular login form is usable **as-is on the dev server**, but it posts `/api/login` via bearer token + stores `tf_token` in localStorage (auth.interceptor.ts, auth.service.ts) — the session is set server-side as a side-effect, **not** consumed by the SPA.

Options and requirements:
1. **Blade login page** — new `resources/views/auth/login.blade.php`, a web GET `/login` route (needs to be **non-api**, name `login`, inside web middleware with CSRF+session), POST endpoint that `Auth::login` + regenerate, redirect to `/tg`. Smallest surface; replaces the api.php:27 JSON stub (name collision).
2. **Serve SPA dist via Laravel** — copy/route `frontend/dist/frontend/browser` into the web group with a click-bone fallback; requires the SPA to drive session, not token (drop bearer interceptor or add session/cookie mode + `/sanctum/csrf-cookie`).
3. **Dev-server SPA** (today's setup) — keep `ng serve`; works only on the dev port, needs proxy port reconciled (8085 vs 8765) and same-origin cookies, still token-first.

**C) SESSION-VS-TOKEN**

Backend supports **both, but SPA is token-only.** `config/auth.php` default guard = `web` (session); `SESSION_DRIVER=database`; `api/login`/`api/register` do `Auth::login($user)` + `session()->regenerate()` (AuthController.php:66,96) with the session middleware trio (api.php:14-20) → session cookie does flow. `auth:sanctum` routes order guards `['web']` (sanctum.php), so same-origin cookie auth works **if the browser has the session cookie**. But a fresh browser navigation only gets that cookie by POSTing the API endpoint first — the SPA never does cookie-based auth, and `SANCTUM_STATEFUL_DOMAINS` doesn't include the current host/port, so this is currently cookie-capable-but-token-driven (sanctum guard barely relevant). No Blade login view; `@auth` appears only in `welcome.blade.php:24` linking to `route('login')` (the 401 JSON route).
